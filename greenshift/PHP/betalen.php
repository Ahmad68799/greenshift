<?php
if (session_status() === PHP_SESSION_NONE) session_start();
include '../private_greenshift/connection.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $card_number = preg_replace('/\D/', '', $_POST['card_number']);
    $cvc = $_POST['cvc'] ?? '';

    if (strlen($card_number) >= 13 && strlen($card_number) <= 19 && strlen($cvc) >= 3 && strlen($cvc) <= 4) {
        header('Location: index.php?page=geplande-lessen&status=success');
        exit;
    } else {
        header('Location: index.php?page=betalen&status=failed');
        exit;
    }
}

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

$stmt = $pdo->prepare("SELECT nickname, infix, lastname, email FROM users WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
?>
