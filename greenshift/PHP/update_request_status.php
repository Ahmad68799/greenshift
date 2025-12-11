<?php
session_start();
require '../../private_greenshift/connection.php';

if ($_SESSION['role'] != 3) {
    $_SESSION['alert'] = 'Toegang geweigerd.';
    header('Location: ../index.php?page=request_rijinstructeur');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['pending_customers_id'] ?? null;
    $new_status_name = $_POST['new_status'] ?? null;

    if (!$id || !$new_status_name) {
        $_SESSION['alert'] = 'Ongeldige invoer.';
        header('Location: ../index.php?page=request_rijinstructeur');
        exit;
    }

    $stmt = $pdo->prepare("
        SELECT s.status_position 
        FROM pending_customers p 
        JOIN status s ON p.status = s.status_id 
        WHERE p.pending_customers_id = :id
    ");
    $stmt->execute([':id' => $id]);
    $req = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$req) {
        $_SESSION['alert'] = 'Aanvraag niet gevonden.';
        header('Location: ../index.php?page=request_rijinstructeur');
        exit;
    }

    if (in_array(strtolower($req['status_position']), ['approved', 'rejected'])) {
        $_SESSION['alert'] = 'Aanvraag is al afgehandeld.';
        header('Location: ../index.php?page=request_rijinstructeur');
        exit;
    }

    $statusStmt = $pdo->prepare("SELECT status_id FROM status WHERE LOWER(status_position) = :status");
    $statusStmt->execute([':status' => strtolower($new_status_name)]);
    $status = $statusStmt->fetch(PDO::FETCH_ASSOC);

    if (!$status) {
        $_SESSION['alert'] = 'Ongeldige status.';
        header('Location: ../index.php?page=request_rijinstructeur');
        exit;
    }

    $update = $pdo->prepare("UPDATE pending_customers SET status = :status WHERE pending_customers_id = :id");
    $update->execute([':status' => $status['status_id'], ':id' => $id]);

    $_SESSION['success'] = ($new_status_name === 'approved')
        ? 'Aanvraag succesvol goedgekeurd!'
        : 'Aanvraag succesvol geweigerd!';

    header('Location: ../index.php?page=request_rijinstructeur');
    exit;
}
?>