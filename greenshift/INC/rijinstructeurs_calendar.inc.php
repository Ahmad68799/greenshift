<?php
include '../../private_greenshift/connection.php';
$instructorId = isset($_GET['instructor_id']) ? (int)$_GET['instructor_id'] : 0;
if ($instructorId <= 0) {
    echo '<div class="alert"><p>Geen geldige instructeur gekozen.</p></div>';
    return;
}

try {
    $stmtUser = $pdo->prepare("SELECT * FROM users WHERE user_id = :id AND role = 3");
    $stmtUser->execute([':id' => $instructorId]);
    $instructor = $stmtUser->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    echo '<div class="alert"><p>Er is een technische fout opgetreden.</p></div>';
    return;
}

if (!$instructor) {
    echo '<div class="alert"><p>Instructeur niet gevonden.</p></div>';
    return;
}

$autoModel = $instructor['car_model'] ?? $instructor['auto_model'] ?? null;
$licensePlate = $instructor['car_plate'] ?? $instructor['plate'] ?? null;
$first = $instructor['nickname'] ?? ($instructor['firstname'] ?? '');
$last  = $instructor['lastname'] ?? '';
$infix = $instructor['infix'] ?? '';
$fullName = trim($first . ' ' . $infix . ' ' . $last);
$voorletters = strtoupper(substr(trim($first),0,1) . substr(trim($last),0,1));
?>
<div class="instructor-card-wrapper">
    <div class="instructor-card">
        <div class="inst-header">
            <div class="inst-avatar"><?= htmlspecialchars($voorletters ?: 'I') ?></div>
            <div class="inst-meta">
                <h1 class="inst-name"><?= htmlspecialchars($fullName ?: 'Onbekende instructeur') ?></h1>
            </div>
        </div>

        <div class="inst-details">
            <?php if (!empty($instructor['rating'])): ?>
                <div class="detail-item inst-rating">
                    <span class="icon">⭐</span>
                    <span>Beoordeling: <strong><?= htmlspecialchars(number_format((float)$instructor['rating'], 1)) ?></strong></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($autoModel)): ?>
                <div class="detail-item inst-car">
                    <span class="icon">🚗</span>
                    <span>Auto: <strong><?= htmlspecialchars($autoModel) ?></strong></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($licensePlate)): ?>
                <div class="detail-item inst-plate">
                    <span class="icon">🏷️</span>
                    <span>Kenteken: <strong><?= htmlspecialchars($licensePlate) ?></strong></span>
                </div>
            <?php endif; ?>
        </div>

        <div class="inst-contact">
            <h3>Contact</h3>
            <?php if (!empty($instructor['email'])): ?>
                <div class="detail-item inst-email">
                    <span class="icon">📧</span>
                    <a href="mailto:<?= htmlspecialchars($instructor['email']) ?>" class="contact-link"><?= htmlspecialchars($instructor['email']) ?></a>
                </div>
            <?php endif; ?>

            <?php if (!empty($instructor['tele'])): ?>
                <div class="detail-item inst-phone">
                    <span class="icon">📞</span>
                    <a href="tel:<?= htmlspecialchars($instructor['tele']) ?>" class="contact-link"><?= htmlspecialchars($instructor['tele']) ?></a>
                </div>
            <?php endif; ?>
        </div>
        <button type="button" class="btn-inschrijven" data-id="<?= $instructor['user_id'] ?>">
            Inschrijven
        </button>
        <div class="inschrijvings-result"></div>
        <div class="inschrijvings-result"></div>

            <a href="?page=availability&instructor_id=<?= $instructor['user_id'] ?>" class="btn-calendar">
                📅
            </a>
        </div>
    </div>
</div>
<script>
    document.querySelectorAll('.btn-inschrijven').forEach(btn => {
        btn.addEventListener('click', function() {
            const instructorId = this.dataset.id;
            const resultDiv = this.nextElementSibling;

            fetch('PHP/request_rijinstructeur.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: 'instructor_id=' + encodeURIComponent(instructorId) + '&inschrijven=1'
            })
                .then(response => response.text())
                .then(data => {
                    resultDiv.innerHTML = data;
                })
                .catch(err => {
                    console.error(err);
                    resultDiv.innerHTML = 'Er is een fout opgetreden.';
                });
        });
    });
</script>


