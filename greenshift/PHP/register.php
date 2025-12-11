<?php
session_start();
require_once '../../private_greenshift/connection.php';
function back_with($message, $old = []) {
    $_SESSION['notification'] = $message;
    $_SESSION['old'] = $old;

    $type = $_POST['account_type'] ?? 'user';
    $page = ($type === 'instructor') ? 'i-register' : 'register';
    header('Location: ../index.php?page=' . $page);
    exit;
}
$accountType = $_POST['account_type'] ?? 'user'; // user of instructor
$nickname     = trim($_POST['nickname'] ?? '');
$infix        = trim($_POST['infix'] ?? '');
$lastname     = trim($_POST['lastname'] ?? '');
$tele         = trim($_POST['tele'] ?? '');
$email        = trim($_POST['email'] ?? '');
$postcodeRaw  = trim($_POST['postcode'] ?? '');
$housenumber  = trim($_POST['housenumber'] ?? '');
$password     = $_POST['password'] ?? '';
$passwordConf = $_POST['passwordconfrim'] ?? ''; // veldnaam bevat een typefout in de form, dus hier volgen
$plateRaw    = trim($_POST['plate'] ?? '');
$auto_model  = trim($_POST['auto_model'] ?? '');
$tele = preg_replace('/\s+/', '', $tele);
$postcode = strtoupper(str_replace(' ', '', $postcodeRaw));
$plate = strtoupper(str_replace(' ', '', $plateRaw));
$old = [
    'nickname'     => $nickname,
    'infix'        => $infix,
    'lastname'     => $lastname,
    'tele'         => $tele,
    'email'        => $email,
    'postcode'     => $postcodeRaw,
    'housenumber'  => $housenumber,
    'plate'        => $plateRaw,
    'auto_model'   => $auto_model,
    'rating'       => $_POST['rating'] ?? '',
    'years_experience' => $_POST['years_experience'] ?? '',
];

if ($nickname === '' || $lastname === '' || $email === '' || $password === '' || $passwordConf === '' || $postcode === '' || $housenumber === '' || $tele === '') {
    back_with('Vul alle verplichte velden in.', $old);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    back_with('Vul een geldig e mailadres in.', $old);
}

if ($password !== $passwordConf) {
    back_with('Wachtwoorden komen niet overeen.', $old);
}

if (!preg_match('/^\+?[0-9]{8,15}$/', $tele)) {
    back_with('Telefoonnummer mag alleen cijfers en eventueel een plus teken bevatten, 8 tot 15 cijfers.', $old);
}

if (!preg_match('/^[1-9][0-9]{3}[A-Z]{2}$/', $postcode)) {
    back_with('Postcode ongeldig. Gebruik het formaat 1234AB.', $old);
}
$role = ($accountType === 'instructor') ? 4 : 1;
if ($accountType === 'instructor') {
    if ($plate === '' || $auto_model === '') {
        back_with('Vul een kenteken en automodel in.', $old);
    }
    if (!preg_match('/^[A-Z0-9-]{1,8}$/', $plate)) {
        back_with('Ongeldig kenteken. Gebruik alleen letters, cijfers en eventueel streepjes, max 8 tekens.', $old);
    }
} else {
    $plate = '';
    $auto_model = '';
}

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = :email');
    $stmt->execute([':email' => $email]);
    if ($stmt->fetchColumn() > 0) {
        $pdo->rollBack();
        back_with('Dit e mailadres is al geregistreerd.', $old);
    }
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $sql = "INSERT INTO users 
        (nickname, infix, lastname, tele, email, password, role, postcode, housenumber, plate, auto_model)
        VALUES (:nickname, :infix, :lastname, :tele, :email, :password, :role, :postcode, :housenumber, :plate, :auto_model)";
    $stmt = $pdo->prepare($sql);

    $stmt->bindParam(':nickname', $nickname, PDO::PARAM_STR);
    $stmt->bindParam(':infix', $infix, PDO::PARAM_STR);
    $stmt->bindParam(':lastname', $lastname, PDO::PARAM_STR);
    $stmt->bindParam(':tele', $tele, PDO::PARAM_STR);
    $stmt->bindParam(':email', $email, PDO::PARAM_STR);
    $stmt->bindParam(':password', $hashedPassword, PDO::PARAM_STR);
    $stmt->bindParam(':role', $role, PDO::PARAM_INT);
    $stmt->bindParam(':postcode', $postcode, PDO::PARAM_STR);
    $stmt->bindParam(':housenumber', $housenumber, PDO::PARAM_STR);
    $stmt->bindParam(':plate', $plate, PDO::PARAM_STR);
    $stmt->bindParam(':auto_model', $auto_model, PDO::PARAM_STR);

    $stmt->execute();

    $pdo->commit();

    unset($_SESSION['old']);
    $_SESSION['success'] = ($accountType === 'instructor')
        ? 'Instructeur account is succesvol aangemaakt. Je kunt nu inloggen.'
        : 'Account is succesvol aangemaakt. Je kunt nu inloggen.';

    header('Location: ../index.php?page=login');
    exit;
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    back_with('Er ging iets mis bij het aanmaken van je account. Probeer het later opnieuw.', $old);
}
