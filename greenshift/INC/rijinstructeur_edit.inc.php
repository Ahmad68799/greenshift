<?php
include '../private_greenshift/connection.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 2) {
    header("Location: index.php?page=home");
    exit;
}
$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header("Location: index.php?page=Rijinstructeurbeheer");
    exit;
}

$q  = "SELECT user_id, nickname, infix, lastname, tele, email, plate, auto_model
       FROM users
       WHERE user_id = :id";
$st = $pdo->prepare($q);
$st->execute([':id'=>$id]);
$edit = $st->fetch(PDO::FETCH_ASSOC);

if (!$edit) {
    $_SESSION['flash'] = 'Instructeur niet gevonden 🚫';
    header("Location: index.php?page=Rijinstructeurbeheer");
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plate      = trim($_POST['plate'] ?? '');
    $auto_model = trim($_POST['auto_model'] ?? '');

    if ($plate !== '' && $auto_model !== '') {
        $sql = "UPDATE users
                SET plate = :plate,
                    auto_model = :model,
                    role = 3
                WHERE user_id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id'=>$id, ':plate'=>$plate, ':model'=>$auto_model]);

        $_SESSION['flash'] = 'Instructeur bijgewerkt ✅';
        header('Location: index.php?page=Rijinstructeurbeheer');
        exit;
    } else {
        $_SESSION['flash'] = 'Er is een fout 🚫';
    }
}
?>

<style>
    body{
        background: #151d31;
    }
    h2,h3{
        color: white;
    }
    input, select {
        padding: 10px;
        border-radius: 6px;
        border: 1px solid #2c3e50;
        background: #151d31;
        color: #fff;
        font-size: 14px;
        transition: border 0.2s ease;
    }
    label {
        font-size: 14px;
        margin-bottom: 6px;
        color: #ccc;
    }
</style>

<h2>Instructeur bewerken</h2>
<form method="POST">
    <label>Naam</label>
    <input type="text" value="<?=htmlspecialchars($edit['nickname'].' '.($edit['infix'] ?? '').' '.$edit['lastname'])?>" readonly>

    <label>Telefoon</label>
    <input type="text" value="<?=htmlspecialchars($edit['tele'])?>" readonly>

    <label>E-mail</label>
    <input type="text" value="<?=htmlspecialchars($edit['email'])?>" readonly>

    <label for="plate">Kenteken</label>
    <input type="text" id="plate" name="plate" required value="<?=htmlspecialchars($edit['plate'])?>">

    <label for="auto_model">Automodel</label>
    <input type="text" id="auto_model" name="auto_model" required value="<?=htmlspecialchars($edit['auto_model'])?>">

    <button class="cta-btn" type="submit">Opslaan</button>
    <a class="cta-btn cancel" href="index.php?page=Rijinstructeurbeheer">Annuleren</a>
</form>
