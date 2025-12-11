<?php
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Niet ingelogd']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'GET' && isset($_GET['action']) && $_GET['action'] === 'fetch') {
    $instructor_id = intval($_GET['instructor_id'] ?? 0);
    if ($instructor_id <= 0) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Ongeldige instructeur.']);
        exit;
    }


    $sql = "SELECT availability_id, date, hour
            FROM availability
            WHERE instructor_id = :instructor_id
              AND student_id IS NULL
            ORDER BY date, hour";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['instructor_id' => $instructor_id]);

    $events = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $events[] = [
            'id'    => $row['availability_id'],
            'title' => 'Beschikbaar — ' . $row['hour'],
            'start' => $row['date'] . 'T' . $row['hour']
        ];
    }

    echo json_encode($events);
    exit;
}

if ($method === 'POST' && isset($_POST['action']) && $_POST['action'] === 'book') {
    $user_id = intval($_SESSION['user_id']);
    $availability_id = intval($_POST['id'] ?? 0);

    if ($availability_id <= 0) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Ongeldig tijdslot.']);
        exit;
    }


    try {
        $pdo->beginTransaction();
        $check = $pdo->prepare("SELECT availability_id, instructor_id, date, hour, student_id FROM availability WHERE availability_id = :id FOR UPDATE");
        $check->execute(['id' => $availability_id]);
        $row = $check->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            $pdo->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'Tijdslot bestaat niet.']);
            exit;
        }

        if (!is_null($row['student_id'])) {
            $pdo->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'Dit tijdslot is al geboekt.']);
            exit;
        }

        $upd = $pdo->prepare("UPDATE availability SET student_id = :student WHERE availability_id = :id");
        $upd->execute(['student' => $user_id, 'id' => $availability_id]);

        $pdo->commit();

        echo json_encode(['status' => 'success', 'message' => 'Afspraak succesvol geboekt.']);
        exit;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Serverfout: ' . $e->getMessage()]);
        exit;
    }
}

http_response_code(400);
echo json_encode(['status' => 'error', 'message' => 'Ongeldige actie of methode.']);
exit;