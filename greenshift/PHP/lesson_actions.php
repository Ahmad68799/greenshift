<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
if (session_status() === PHP_SESSION_NONE) session_start();

require '../../private_greenshift/connection.php';

$user_id = (int)($_SESSION['user_id'] ?? 0);
$role    = (int)($_SESSION['role'] ?? 0);

$id     = (int)($_POST['lesson_id'] ?? 0);
$action = (string)($_POST['action'] ?? '');

if (!$user_id) {
    echo json_encode(['status' => 'error', 'msg' => 'Sessie verlopen. Log opnieuw in.']);
    if (defined('LESSON_INTERNAL')) return;
    exit;
}

if ($id <= 0 || $action === '') {
    echo json_encode(['status' => 'error', 'msg' => 'Ongeldige parameters.']);
    if (defined('LESSON_INTERNAL')) return;
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT 
            a.availability_id,
            a.date,
            a.hour,
            a.paid,
            a.student_id,
            a.instructor_id
        FROM availability a
        WHERE a.availability_id = :id
        LIMIT 1
    ");
    $stmt->execute(['id' => $id]);
    $lesson = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$lesson) {
        echo json_encode(['status' => 'error', 'msg' => 'Les niet gevonden.']);
        if (defined('LESSON_INTERNAL')) return;
        exit;
    }

    $isStudentOwner    = ((int)$lesson['student_id'] === $user_id);
    $isInstructorOwner = ((int)$lesson['instructor_id'] === $user_id);

    switch ($action) {
        case 'annuleer':
            if (!($isStudentOwner || ($role === 3 && $isInstructorOwner))) {
                echo json_encode(['status' => 'error', 'msg' => 'Je hebt geen toestemming om deze les te annuleren.']);
                break;
            }

            $stmt = $pdo->prepare("
                SELECT TIMESTAMP(a.date, a.hour) >= (NOW() + INTERVAL 24 HOUR) AS mag_annuleren
                FROM availability a WHERE a.availability_id = :id
            ");
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row || !(bool)$row['mag_annuleren']) {
                echo json_encode(['status' => 'error', 'msg' => 'Annuleren kan tot 24 uur voor aanvang.']);
                break;
            }

            $stmt = $pdo->prepare("UPDATE availability SET student_id = NULL, paid = 'nee' WHERE availability_id = :id");
            $stmt->execute(['id' => $id]);
            echo json_encode(['status' => 'ok', 'msg' => 'Les geannuleerd ✅']);
            break;

        case 'betalen':
            if ($role !== 3 || !$isInstructorOwner) {
                echo json_encode(['status' => 'error', 'msg' => 'Alleen de instructeur van deze les kan deze als betaald markeren.']);
                break;
            }
            if ($lesson['paid'] === 'ja') {
                echo json_encode(['status' => 'ok', 'msg' => 'Deze les is al als betaald gemarkeerd.']);
                break;
            }
            $stmt = $pdo->prepare("UPDATE availability SET paid = 'ja' WHERE availability_id = :id");
            $stmt->execute(['id' => $id]);
            echo json_encode(['status' => 'ok', 'msg' => 'Les gemarkeerd als betaald ✅']);
            break;

        case 'betaal_succes':
            if (!$isStudentOwner) {
                echo json_encode(['status' => 'error', 'msg' => 'Je hebt geen toestemming voor deze betaling.']);
                break;
            }
            if ($lesson['paid'] === 'ja') {
                echo json_encode(['status' => 'ok', 'msg' => 'Deze les is al als betaald gemarkeerd.']);
                break;
            }
            $stmt = $pdo->prepare("UPDATE availability SET paid = 'ja' WHERE availability_id = :id");
            $stmt->execute(['id' => $id]);
            echo json_encode(['status' => 'ok', 'msg' => 'Betaling geregistreerd ✅']);
            break;

        default:
            echo json_encode(['status' => 'error', 'msg' => 'Onbekende actie.']);
    }
} catch (Throwable $e) {
    error_log('[lesson_actions] ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'msg' => 'Er is iets misgegaan. Probeer het later opnieuw.']);
}

if (defined('LESSON_INTERNAL')) return;
exit;
