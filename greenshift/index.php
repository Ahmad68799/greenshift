<?php
session_start();
if(isset($_GET['page'])){
$page = $_GET['page'];
}else{
$page = 'home';
}
?>
<!doctype html>
<html lang="en">
<head>
    <style>
        html {
            scroll-behavior: smooth;
        }
    </style>
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/main.global.min.js"></script>

    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>GreenShift</title>
    <link rel="icon" type="image/svg+xml" href="image/logo.svg">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/boxicons@latest/css/boxicons.min.css">
</head>
<?PHP

include 'inc/navbar.inc.php';

if (isset($_SESSION['alert'])): ?>
    <div class="alert">
        <span onclick="this.parentElement.style.display='none'" class="close-btn">&times;</span>
        <p><?php echo $_SESSION['alert']; ?></p>
    </div>
    <?php unset($_SESSION['alert']); ?>
<?php endif;

if (isset($_SESSION['success'])): ?>
    <div class="success">
        <span onclick="this.parentElement.style.display='none'" class="close-btn">&times;</span>
        <p><?php echo $_SESSION['success']; ?></p>
    </div>
    <?php unset($_SESSION['success']); ?>
<?php endif;



include 'inc/' . htmlspecialchars($page) . '.inc.php';
?>
<?php
