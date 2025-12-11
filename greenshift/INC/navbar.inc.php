<?php
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] == '1') {
        ?>
        <div class="navbar">
            <a href="?page=home">
                <img class="logo" src="image/logo.png" alt="Logo" width="80">
            </a>
            <div class="nav-links">
                <a href="?page=home#packages">Pakketten</a>
                <a href="?page=home#instructeurs">Rijinstructeurs</a>
                <a href="?page=geplande-lessen">Geplande lessen</a>
                <a href="?page=availability&instructor_id=2">Mijn rijinstructeur</a>
                <br>
                <a href="PHP/logout.php">Uitloggen</a>
            </div>
        </div>
        <?php
    } elseif ($_SESSION['role'] == '3') {
        ?>
        <div class="navbar">
            <a href="?page=home">
                <img class="logo" src="image/logo.png" alt="Logo" width="80">
            </a>
            <div class="nav-links">
                <a href="?page=geplande-lessen">Geplande lessen</a>
                <a href="?page=availability">Les plannen</a>
                <a href="?page=request_rijinstructeur">Bevestigingen</a>
                <a href="PHP/logout.php">Uitloggen</a>
            </div>
        </div>
        <?php
    } elseif ($_SESSION['role'] == '2') {
        ?>
        <div class="navbar">
            <a href="?page=home">
                <img class="logo" src="image/logo.png" alt="Logo" width="80">
            </a>
            <div class="nav-links">
                <a href="?page=rijinstructeurbeheer">Rijinstructeurbeheer</a>
                <a href="?page=userbeheer">Gebruikersbeheer</a>
                <br>
                <a href="PHP/logout.php">Uitloggen</a>
            </div>
        </div>
        <?php
    }
} else {
    ?>
    <div class="navbar">
        <a href="?page=home">
            <img class="logo" src="image/logo.png" alt="Logo" width="80">
        </a>
        <div class="nav-links">
            <a href="?page=home#packages">Pakketten</a>
            <a href="?page=home#instructeurs">Rijinstructeurs</a>
            <a href="?page=home#about">Over ons</a>
            <a href="?page=login">Login / Registreren</a>
        </div>
    </div>
    <?php
}
?>
