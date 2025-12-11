<?php
session_start();
require "../../private_greenshift/connection.php";

$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";

if ($email === "" || $password === "") {
    $_SESSION['alert'] = 'Email and password are required.';
    header('Location: ../index.php?page=login');
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
    $stmt->bindParam(':email', $email, PDO::PARAM_STR); // <-- iki nokta önemli
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    var_dump($user);
}
catch (PDOException $e) {
    $_SESSION['alert'] = 'Server error. Please try again later.';
    header('Location: ../index.php?page=login');
    exit;
}
if (!$user) {
    $_SESSION['alert'] = 'Incorrect E-mail or Password! Please try again';
    header('Location: ../index.php?page=login');
    exit;
}

$stored = $user['password'];

$looksHashed = false;
if (is_string($stored)) {
    $looksHashed = preg_match('/^\$(2y|2a|argon2i|argon2id)\$/', $stored) === 1;
}

$verified = false;

if ($looksHashed) {

    $verified = password_verify($password, $stored);

    if ($verified && password_needs_rehash($stored, PASSWORD_DEFAULT)) {
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $up = $pdo->prepare("UPDATE users SET password = :p WHERE user_id = :id");
        $up->execute([':p' => $newHash, ':id' => $user['user_id']]);
    }
} else {

    if (hash_equals($stored, $password)) {
        $verified = true;

        if (strlen($stored) < 60) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            try {
                $up = $pdo->prepare("UPDATE users SET password = :p WHERE user_id = :id");
                $up->execute([':p' => $newHash, ':id' => $user['user_id']]);
            } catch (PDOException $e) {
            }
        }
    }
}

if ($verified) {

    session_regenerate_id(true);

    $_SESSION['role'] = (int)$user['role'];
    $_SESSION['user_id'] = (int)$user['user_id'];


    switch ($_SESSION['role']) {
        case 1:
            header('Location: ../index.php?page=home');
            $_SESSION['success'] = 'inloggen succesvol';
            break;
        case 2:
            header('Location: ../index.php?page=home');
            $_SESSION['success'] = 'inloggen succesvol';
            break;
        case 3:
            header('Location: ../index.php?page=home');
            $_SESSION['success'] = 'inloggen succesvol';
            break;
        default:
            header('Location: ../index.php?page=home');
            $_SESSION['success'] = 'inloggen succesvol';
            break;

    }
    exit;
} else {
    $_SESSION['alert'] = 'E-mailadres of wachtwoord onjuist! Probeer het opnieuw.';
    header('Location: ../index.php?page=login');
    exit;
}