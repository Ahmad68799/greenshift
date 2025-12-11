<?php
if (session_status() === PHP_SESSION_NONE) session_start();
date_default_timezone_set('Europe/Amsterdam');
include '../private_greenshift/connection.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$role    = (int)($_SESSION['role'] ?? 0);

$lesson_id = isset($_GET['lesson_id']) ? (int)$_GET['lesson_id'] : (int)($_POST['lesson_id'] ?? 0);
$package_id = isset($_GET['pakket']) ? (int)$_GET['pakket'] : (int)($_POST['pakket'] ?? 0);

$flow = $lesson_id > 0 ? 'lesson' : ($package_id > 0 ? 'package' : null);
if ($flow === null) {
    header('Location: index.php?page=geplande-lessen');
    exit;
}

$stmt = $pdo->prepare("SELECT nickname, lastname, email FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['nickname' => '', 'lastname' => '', 'email' => ''];

$lesson = null;
if ($flow === 'lesson') {
    $stmt = $pdo->prepare("
        SELECT availability_id, date, hour, paid, student_id, instructor_id
        FROM availability
        WHERE availability_id = :id
        LIMIT 1
    ");
    $stmt->execute(['id' => $lesson_id]);
    $lesson = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$lesson) {
        header('Location: index.php?page=geplande-lessen');
        exit;
    }

    $isStudentOwner    = ((int)$lesson['student_id'] === $user_id);
    $isInstructorOwner = ((int)$lesson['instructor_id'] === $user_id);

    if (!($isStudentOwner || $isInstructorOwner)) {
        header('Location: index.php?page=geplande-lessen&status=forbidden');
        exit;
    }
}

$package = null;
if ($flow === 'package') {
    $stmt = $pdo->prepare("SELECT package_id, package_name, package_cost, package_quantity FROM packages WHERE package_id = :pid LIMIT 1");
    $stmt->execute(['pid' => $package_id]);
    $package = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$package) {
        header('Location: index.php?page=paketten&status=not_found');
        exit;
    }

    if ($role !== 1) {
        header('Location: index.php?page=paketten&status=forbidden');
        exit;
    }

    $pkgQty  = (int)$package['package_quantity'];
    $pkgCost = (int)$package['package_cost'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_method = $_POST['payment_method'] ?? (isset($_POST['ideal_issuer']) ? 'ideal' : 'card');

    if ($payment_method === 'ideal') {
        $issuer = trim($_POST['ideal_issuer'] ?? '');
        if ($issuer === '') {
            $qs = $flow === 'lesson' ? "lesson_id={$lesson_id}" : "pakket={$package_id}";
            header("Location: index.php?page=betalen&{$qs}&status=Kies%20je%20bank%20(iDEAL).");
            exit;
        }

        usleep(400000);

        if ($flow === 'lesson') {
            $isStudentOwner    = ((int)$lesson['student_id'] === $user_id);
            $isInstructorOwner = ((int)$lesson['instructor_id'] === $user_id);
            if (!($isStudentOwner || ($role === 3 && $isInstructorOwner))) {
                header("Location: index.php?page=betalen&lesson_id={$lesson_id}&status=forbidden");
                exit;
            }

            if ($lesson['paid'] !== 'ja') {
                $up = $pdo->prepare("UPDATE availability SET paid = 'ja' WHERE availability_id = :id");
                $up->execute(['id' => $lesson_id]);
            }

            header('Location: index.php?page=geplande-lessen&status=success');
            exit;
        }

        $pdo->beginTransaction();
        try {
            $sel = $pdo->prepare("SELECT package_quantity FROM package_user WHERE user_id = :uid AND package_id = :pid LIMIT 1");
            $sel->execute(['uid' => $user_id, 'pid' => $package_id]);
            $row = $sel->fetch(PDO::FETCH_ASSOC);

            if ($row) {
                $currentQty = (int)$row['package_quantity'];
                $newQty = $currentQty + $pkgQty;
                $upd = $pdo->prepare("UPDATE package_user SET package_quantity = :q WHERE user_id = :uid AND package_id = :pid");
                $upd->execute(['q' => (string)$newQty, 'uid' => $user_id, 'pid' => $package_id]);
            } else {
                $ins = $pdo->prepare("INSERT INTO package_user (user_id, package_id, package_quantity) VALUES (:uid, :pid, :q)");
                $ins->execute(['uid' => $user_id, 'pid' => $package_id, 'q' => (string)$pkgQty]);
            }

            $pdo->commit();
            header('Location: index.php?page=home#instructeurs');
            exit;
        } catch (Throwable $e) {
            $pdo->rollBack();
            $qs = "pakket={$package_id}";
            header("Location: index.php?page=betalen&{$qs}&status=failed");
            exit;
        }
    }

    $card_number = preg_replace('/\D/', '', $_POST['card_number'] ?? '');
    $cvc         = $_POST['cvc'] ?? '';
    $first_name  = trim($_POST['first_name'] ?? '');
    $last_name   = trim($_POST['last_name'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $exp_month   = trim($_POST['exp_month'] ?? '');
    $exp_year    = trim((string)($_POST['exp_year'] ?? ''));

    $valid = (
            strlen($card_number) >= 13 && strlen($card_number) <= 19 &&
            strlen($cvc) >= 3 && strlen($cvc) <= 4 &&
            $first_name !== '' && $last_name !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) &&
            $exp_month !== '' && ctype_digit($exp_year)
    );

    if (!$valid) {
        $qs = $flow === 'lesson' ? "lesson_id={$lesson_id}" : "pakket={$package_id}";
        header("Location: index.php?page=betalen&{$qs}&status=failed");
        exit;
    }

    usleep(500000);

    if ($flow === 'lesson') {
        $isStudentOwner    = ((int)$lesson['student_id'] === $user_id);
        $isInstructorOwner = ((int)$lesson['instructor_id'] === $user_id);
        if (!($isStudentOwner || ($role === 3 && $isInstructorOwner))) {
            header("Location: index.php?page=betalen&lesson_id={$lesson_id}&status=forbidden");
            exit;
        }

        if ($lesson['paid'] !== 'ja') {
            $up = $pdo->prepare("UPDATE availability SET paid = 'ja' WHERE availability_id = :id");
            $up->execute(['id' => $lesson_id]);
        }

        header('Location: index.php?page=geplande-lessen&status=success');
        exit;
    }

    if ($role !== 1) {
        header("Location: index.php?page=betalen&pakket={$package_id}&status=forbidden");
        exit;
    }

    $pdo->beginTransaction();
    try {
        $sel = $pdo->prepare("SELECT package_quantity FROM package_user WHERE user_id = :uid AND package_id = :pid LIMIT 1");
        $sel->execute(['uid' => $user_id, 'pid' => $package_id]);
        $row = $sel->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $currentQty = (int)$row['package_quantity'];
            $newQty = $currentQty + $pkgQty;
            $upd = $pdo->prepare("UPDATE package_user SET package_quantity = :q WHERE user_id = :uid AND package_id = :pid");
            $upd->execute(['q' => (string)$newQty, 'uid' => $user_id, 'pid' => $package_id]);
        } else {
            $ins = $pdo->prepare("INSERT INTO package_user (user_id, package_id, package_quantity) VALUES (:uid, :pid, :q)");
            $ins->execute(['uid' => $user_id, 'pid' => $package_id, 'q' => (string)$pkgQty]);
        }

        $pdo->commit();
        header('Location: index.php?page=home#instructeurs');
        exit;
    } catch (Throwable $e) {
        $pdo->rollBack();
        header("Location: index.php?page=betalen&pakket={$package_id}&status=failed");
        exit;
    }
}
?>
<link rel="stylesheet" href="style.css">

<div class="container33" style="max-width:880px;margin:40px auto;">
    <div class="header33">
        <h1>Betalen</h1>
        <?php if ($flow === 'lesson'): ?>
            <p>Lesdatum: <strong><?= htmlspecialchars($lesson['date'].' '.$lesson['hour']) ?></strong>.</p>
        <?php else: ?>
            <p>Pakket: <strong><?= htmlspecialchars($package['package_name']) ?></strong> —
                <strong><?= (int)$package['package_quantity'] ?></strong> lessen —
                €<?= number_format((int)$package['package_cost'], 0, ',', '.') ?>.
            </p>
        <?php endif; ?>
    </div>

    <?php if (isset($_GET['status']) && $_GET['status'] !== 'success' && $_GET['status'] !== ''): ?>
        <div class="alert">
            <p>❌ Betaling mislukt. <?= htmlspecialchars($_GET['status']) === 'failed' ? 'Controleer je gegevens.' : htmlspecialchars($_GET['status']) ?></p>
            <span class="close-btn" onclick="this.parentElement.remove()">×</span>
        </div>
    <?php endif; ?>

    <div style="display:flex;gap:14px;margin-bottom:16px;">
        <button type="button" id="btnCard"  class="cta-btn1" style="border:none;">Creditcard</button>
        <button type="button" id="btnIdeal" class="cta-btn1" style="border:none;background:#0ea5e9;">iDEAL</button>
    </div>

    <form id="idealForm" action="index.php?page=betalen&<?= $flow==='lesson' ? 'lesson_id='.(int)$lesson_id : 'pakket='.(int)$package_id ?>" method="post" class="form" style="background:#10182c;display:none;">
        <?php if ($flow==='lesson'): ?>
            <input type="hidden" name="lesson_id" value="<?= (int)$lesson_id ?>">
        <?php else: ?>
            <input type="hidden" name="pakket" value="<?= (int)$package_id ?>">
        <?php endif; ?>
        <input type="hidden" name="payment_method" value="ideal">

        <h3 style="color:#22c55e;">iDEAL</h3>
        <div>
            <label style="color:white;">Kies je bank</label>
            <select name="ideal_issuer" required style="width:100%;padding:10px;border-radius:6px;border:1px solid #374151;background:#151d31;color:#fff;">
                <option value="">-- Selecteer bank --</option>
                <option value="ABN_AMRO">ABN AMRO</option>
                <option value="ING">ING</option>
                <option value="RABOBANK">Rabobank</option>
                <option value="BUNQ">bunq</option>
                <option value="SNS">SNS</option>
                <option value="ASN">ASN Bank</option>
                <option value="REGIOBANK">RegioBank</option>
                <option value="TRIODOS">Triodos Bank</option>
                <option value="KNAB">Knab</option>
            </select>
        </div>

        <div style="text-align:right;margin-top:20px;">
            <button type="submit" class="cta-btn1" style="border:none;">
                <?= $flow==='lesson' ? 'Afrekenen met iDEAL' : 'Pakket afrekenen' ?>
            </button>
        </div>
    </form>

    <form id="paymentForm" action="index.php?page=betalen&<?= $flow==='lesson' ? 'lesson_id='.(int)$lesson_id : 'pakket='.(int)$package_id ?>" method="post" class="form" style="background:#10182c;">
        <?php if ($flow==='lesson'): ?>
            <input type="hidden" name="lesson_id" value="<?= (int)$lesson_id ?>">
        <?php else: ?>
            <input type="hidden" name="pakket" value="<?= (int)$package_id ?>">
        <?php endif; ?>
        <input type="hidden" name="payment_method" value="card">

        <h3 style="color:#22c55e;">Factuurgegevens</h3>
        <div style="display:flex;gap:10px;">
            <div style="flex:1;">
                <label style="color:white;">Voornaam</label>
                <input type="text" name="first_name" value="<?= htmlspecialchars($user['nickname'] ?? '') ?>" required>
            </div>
            <div style="flex:1;">
                <label style="color:white;">Achternaam</label>
                <input type="text" name="last_name" value="<?= htmlspecialchars($user['lastname'] ?? '') ?>" required>
            </div>
        </div>

        <div>
            <label style="color:white;">E-mailadres</label>
            <input type="email" name="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" required>
        </div>

        <h3 style="color:#22c55e;margin-top:25px;">Creditcardgegevens</h3>
        <div>
            <label style="color:white;">Naam op kaart</label>
            <input type="text" name="card_name" placeholder="Naam op kaart" required>
        </div>

        <div>
            <label style="color:white;">Kaartnummer</label>
            <input type="text" name="card_number" maxlength="19" placeholder="1111-2222-3333-4444" required>
        </div>

        <div style="display:flex;gap:10px;">
            <div style="flex:1;">
                <label style="color:white;">Vervalmaand</label>
                <input type="text" name="exp_month" maxlength="9" placeholder="januari" required>
            </div>
            <div style="flex:1;">
                <label style="color:white;">Vervaljaar</label>
                <input type="number" name="exp_year" placeholder="2026" required>
            </div>
            <div style="flex:1;">
                <label style="color:white;">CVC</label>
                <input type="text" name="cvc" pattern="\d{3,4}" inputmode="numeric" maxlength="4" placeholder="123" required>
            </div>
        </div>

        <div style="text-align:right;margin-top:20px;">
            <button type="submit" class="cta-btn1" style="border:none;">
                <?= $flow==='lesson' ? 'Betalen' : 'Pakket betalen' ?>
            </button>
        </div>
    </form>
</div>

<div id="popup" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.6);backdrop-filter:blur(3px);justify-content:center;align-items:center;z-index:10000;">
    <div id="popupBox" style="background:#10182c;padding:30px;border-radius:12px;color:white;text-align:center;box-shadow:0 0 20px rgba(0,0,0,0.4);width:300px;">
        <h2 id="popupText" style="color:#22c55e;">💳 Betaling wordt verwerkt...</h2>
        <p>Even geduld a.u.b.</p>
    </div>
</div>

<script>
    const btnCard  = document.getElementById('btnCard');
    const btnIdeal = document.getElementById('btnIdeal');
    const cardForm = document.getElementById('paymentForm');
    const idealForm= document.getElementById('idealForm');
    const popup    = document.getElementById('popup');
    const popupText= document.getElementById('popupText');

    toggleMethod('ideal');

    btnCard.addEventListener('click', () => toggleMethod('card'));
    btnIdeal.addEventListener('click', () => toggleMethod('ideal'));

    function toggleMethod(m) {
        if (m === 'ideal') {
            idealForm.style.display = 'block';
            cardForm.style.display  = 'none';
            btnIdeal.style.filter = 'brightness(1)';
            btnCard.style.filter  = 'brightness(0.85)';
        } else {
            idealForm.style.display = 'none';
            cardForm.style.display  = 'block';
            btnIdeal.style.filter = 'brightness(0.85)';
            btnCard.style.filter  = 'brightness(1)';
        }
    }

    cardForm.addEventListener('submit', function (e) {
        e.preventDefault();
        popup.style.display = 'flex';
        setTimeout(() => { popupText.innerHTML = "✅ Betaling gelukt!"; }, 1200);
        setTimeout(() => { cardForm.submit(); }, 2200);
    });

    idealForm.addEventListener('submit', function (e) {
        e.preventDefault();
        popup.style.display = 'flex';
        popupText.innerHTML = "🏦 iDEAL bankomgeving...";
        setTimeout(() => { popupText.innerHTML = "✅ Betaling gelukt!"; }, 1400);
        setTimeout(() => { idealForm.submit(); }, 2400);
    });
</script>
