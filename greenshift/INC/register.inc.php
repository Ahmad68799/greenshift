<?php
$old = $_SESSION['old'] ?? [];
function old($key) { return htmlspecialchars($GLOBALS['old'][$key] ?? '', ENT_QUOTES, 'UTF-8'); }
?>

<div class="login-content">
    <form action="PHP/register.php" method="post" novalidate>
        <input type="hidden" name="account_type" value="user">

        <div class="login">
            <label>Voornaam</label>
            <input type="text" name="nickname" value="<?= old('nickname') ?>" required>

            <label>Tussenvoegsel</label>
            <input type="text" name="infix" value="<?= old('infix') ?>">

            <label>Achternaam</label>
            <input type="text" name="lastname" value="<?= old('lastname') ?>" required>

            <label>Postcode</label>
            <input name="postcode" type="text" value="<?= old('postcode') ?>" required>

            <label>Huis Nummer</label>
            <input name="housenumber" type="text" value="<?= old('housenumber') ?>" required>

            <label>Telefoonnummer</label>
            <input name="tele" type="text" value="<?= old('tele') ?>" required>

            <label>Email</label>
            <input name="email" type="email" value="<?= old('email') ?>" required>

            <label>Wachtwoord</label>
            <input name="password" type="password" required>

            <label>Herhaal Wachtwoord</label>
            <input name="passwordconfrim" type="password" required>


            <p>aanmelden als rij-instructeur?
                <a href="index.php?page=i-register" class="register-button">Registreer hier</a>
            </p>

            <?php if(isset($_SESSION['notification'])): ?>
                <div class="alert">
                    <?= htmlspecialchars($_SESSION['notification'], ENT_QUOTES, 'UTF-8'); ?>
                </div>
                <?php unset($_SESSION['notification']); endif; ?>

            <button type="submit">Aanmelden</button>
        </div>
    </form>
</div>
<?php unset($_SESSION['old']); ?>
