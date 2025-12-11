<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require '../../private_greenshift/connection.php';

try { if ($pdo instanceof PDO) $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); } catch (Throwable $e) {}

$user_id = $_SESSION['user_id'] ?? 0;
$role_id = $_SESSION['role'] ?? 0;

if (!$user_id) {
    echo json_encode(['status' => 'error', 'message' => 'Niet ingelogd.']);
    exit;
}

if ($role_id == 3) {
    $instructor_id = $user_id;
} elseif ($role_id == 1) {
    $instructor_id = $_GET['instructor_id'] ?? $_POST['instructor_id'] ?? ($_SESSION['view_instructor_id'] ?? 0);

    if (!empty($_GET['instructor_id'])) {
        $_SESSION['view_instructor_id'] = $_GET['instructor_id'];
    }

    if (!$instructor_id) {
        echo json_encode(['status' => 'error', 'message' => 'Geen instructeur opgegeven.']);
        exit;
    }

    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM pending_customers
        WHERE instructor_id = ? AND user_id = ? AND status = 1
    ");
    $stmt->execute([$instructor_id, $user_id]);
    $is_verified = $stmt->fetchColumn();

    if (!$is_verified) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Je account is nog niet geverifieerd door de instructeur.'
        ]);
        exit;
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Onbekende rol.']);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    if ($action === 'fetch') {
        $stmt = $pdo->prepare("
            SELECT availability_id, date, hour, student_id
            FROM availability
            WHERE instructor_id = ?
            ORDER BY date, hour
        ");
        $stmt->execute([$instructor_id]);

        $events = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if (!empty($row['student_id']) && $row['student_id'] != 0) {
                $color = ($row['student_id'] == $user_id) ? '#3b82f6' : '#ef4444';
            } else {
                $color = '#16a34a';
            }

            $events[] = [
                'id'    => (int)$row['availability_id'],
                'title' => substr($row['hour'], 0, 5),
                'start' => $row['date'],
                'color' => $color,
            ];
        }

        echo json_encode($events);
        exit;
    }

    /* ---------------- SAVE ---------------- */
    if ($action === 'save' && $role_id == 3) {
        $date  = $_POST['date'] ?? '';
        $start = $_POST['start_time'] ?? '';
        $end   = $_POST['end_time'] ?? '';

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date))  exit(json_encode(['status' => 'error', 'message' => 'Ongeldige datum.']));
        if (!preg_match('/^\d{2}:\d{2}$/', $start) || !preg_match('/^\d{2}:\d{2}$/', $end)) exit(json_encode(['status' => 'error', 'message' => 'Ongeldige tijd.']));

        $startHour = (int)substr($start, 0, 2);
        $endHour   = (int)substr($end,   0, 2);
        if ($startHour < 8 || $endHour > 20 || $endHour <= $startHour)
            exit(json_encode(['status' => 'error', 'message' => 'Tijdbereik moet tussen 08:00 en 20:00 liggen en eindtijd moet later zijn dan starttijd.']));

        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT IGNORE INTO availability (instructor_id, date, hour, paid) VALUES (?, ?, ?, 'nee')");
        for ($h = $startHour; $h < $endHour; $h++) {
            $time = sprintf('%02d:00:00', $h);
            $stmt->execute([$instructor_id, $date, $time]);
        }
        $pdo->commit();

        echo json_encode(['status' => 'success', 'message' => 'Beschikbaarheid toegevoegd!']);
        exit;
    }

    /* ---------------- DELETE ---------------- */
    if ($action === 'delete' && $role_id == 3) {
        $id = $_POST['id'] ?? 0;
        $stmt = $pdo->prepare("SELECT student_id FROM availability WHERE availability_id = ? AND instructor_id = ?");
        $stmt->execute([$id, $instructor_id]);
        $rec = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$rec)               exit(json_encode(['status' => 'error', 'message' => 'Tijdslot niet gevonden.']));
        if ($rec['student_id'])  exit(json_encode(['status' => 'error', 'message' => 'Dit tijdslot is al toegewezen.']));

        $pdo->prepare("DELETE FROM availability WHERE availability_id = ? AND instructor_id = ?")
            ->execute([$id, $instructor_id]);

        echo json_encode(['status' => 'success', 'message' => 'Beschikbaarheid verwijderd.']);
        exit;
    }

    /* ---------------- RESERVE ---------------- */
    if ($action === 'reserve' && $role_id == 1) {
        $id = (int)($_POST['id'] ?? 0);

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT availability_id, student_id, paid FROM availability WHERE availability_id = ? FOR UPDATE");
            $stmt->execute([$id]);
            $slot = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$slot) {
                $pdo->rollBack();
                exit(json_encode(['status' => 'error', 'message' => 'Tijdslot niet gevonden.']));
            }
            if (!empty($slot['student_id'])) {
                $pdo->rollBack();
                exit(json_encode(['status' => 'error', 'message' => 'Dit tijdslot is al bezet.']));
            }

            $stmtPkg = $pdo->prepare("
                SELECT user_id, package_id, package_quantity
                FROM package_user
                WHERE user_id = :uid AND CAST(package_quantity AS SIGNED) > 0
                ORDER BY package_id
                LIMIT 1
                FOR UPDATE
            ");
            $stmtPkg->execute(['uid' => $user_id]);
            $pkg = $stmtPkg->fetch(PDO::FETCH_ASSOC);

            if ($pkg) {
                $newQty = (string)((int)$pkg['package_quantity'] - 1);

                $updPkg = $pdo->prepare("
                    UPDATE package_user
                    SET package_quantity = :q
                    WHERE user_id = :uid AND package_id = :pid
                ");
                $updPkg->execute([
                    'q'   => $newQty,
                    'uid' => $user_id,
                    'pid' => $pkg['package_id']
                ]);

                $updSlot = $pdo->prepare("UPDATE availability SET student_id = ?, paid = 'ja' WHERE availability_id = ?");
                $updSlot->execute([$user_id, $id]);

                $pdo->commit();
                echo json_encode(['status' => 'success', 'message' => 'Tijdslot gereserveerd. 1 les uit je pakket is gebruikt (betaald).']);
                exit;
            } else {
                $updSlot = $pdo->prepare("UPDATE availability SET student_id = ?, paid = 'nee' WHERE availability_id = ?");
                $updSlot->execute([$user_id, $id]);

                $pdo->commit();
                echo json_encode(['status' => 'success', 'message' => 'Tijdslot succesvol gereserveerd! Reken dit later af via Betalen.']);
                exit;
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'Serverfout bij reserveren.']);
            exit;
        }
    }

    echo json_encode(['status' => 'error', 'message' => 'Ongeldige actie.']);
    exit;

} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['status' => 'error', 'message' => 'Serverfout: '.$e->getMessage()]);
    exit;
}
