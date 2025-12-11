<?php
session_start();
require '../../private_greenshift/connection.php';

if (isset($_POST['inschrijven'])) {

    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 1) {
        echo "Toegang geweigerd, Om je in te schrijven, moet je eerst inloggen als klant.";
        exit;
    }

    $user_id = $_SESSION['user_id'];
    $rijinstructeur_id = $_POST['instructor_id'];

    $_stmt = $pdo->prepare('SELECT * FROM pending_customers WHERE user_id = :user_id AND instructor_id = :instructor_id');
    $_stmt->bindParam(':user_id', $user_id);
    $_stmt->bindParam(':instructor_id', $rijinstructeur_id);
    $_stmt->execute();

    if ($_stmt->rowCount() > 0) {
        echo 'Je hebt al een aanvraag gestuurd naar deze instructeur.';
    } else {
        $stmt = $pdo->prepare('INSERT INTO pending_customers (instructor_id, user_id) VALUES (:instructor_id, :user_id)');
        $stmt->bindParam(':instructor_id', $rijinstructeur_id);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();

        echo '✅ Aanvraag succesvol verzonden!';
    }
}
?>