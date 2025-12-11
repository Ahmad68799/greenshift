<?php
include '../private_greenshift/connection.php';
try {
    $stmt = $pdo->query("SELECT * FROM users WHERE role = 3");
    $instructors = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $instructors = [];
    echo '<div class="alert"><p>Fout bij het laden van instructeurs.</p></div>';
}
?>

<style>
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background-color: #f4f7f6;
        margin: 0;
        padding: 0;
    }
    html, body {
        height: 100%;
        width: 100%;
        overflow-x: hidden;
    }
    .instructor-card-wrapper { max-width: 100%; box-shadow: none; border-radius: 12px; }
    .instructor-card { background-color: #ffffff; padding: 0; border-radius: 12px; }
    .inst-header { display: flex; align-items: center; gap: 20px; padding: 20px 0; border-bottom: 1px solid #eee; margin-bottom: 20px; }
    .inst-avatar { width: 70px; height: 70px; border-radius: 50%; background-color: #007bff; color: #ffffff; display: flex; justify-content: center; align-items: center; font-size: 24px; font-weight: 600; flex-shrink: 0; }
    .inst-name { margin: 0; font-size: 28px; font-weight: 700; color: #333; line-height: 1.2; }
    .inst-details, .inst-contact { margin-bottom: 25px; padding: 0 10px; }
    .inst-contact h3 { font-size: 18px; color: #007bff; margin-top: 0; margin-bottom: 15px; padding-bottom: 5px; border-bottom: 2px solid #e9ecef; }
    .detail-item { display: flex; align-items: center; gap: 15px; padding: 10px 0; color: #555; font-size: 16px; border-bottom: 1px dashed #f1f1f1; }
    .detail-item:last-child { border-bottom: none; }
    .icon { font-size: 18px; color: #007bff; width: 20px; text-align: center; flex-shrink: 0; }
    .detail-item span strong { font-weight: 600; }
    .contact-link { color: #007bff; text-decoration: none; font-weight: 500; word-break: break-all; }
    .alert { background-color: #f8d7da; color: #721c24; padding: 15px; margin: 10px auto; border: 1px solid #f5c6cb; border-radius: 5px; max-width: 90%; text-align: center; }
    .modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100vw;
        height: 100vh;
        background-color: rgba(0, 0, 0, 0.7);
        display: none;
        z-index: 1000;
        opacity: 0;
        transition: opacity 0.3s ease;
    }

    .modal-overlay.active {
        opacity: 1;
        display: block;
    }

    .modal-content {
        background: #ffffff;
        border-radius: 12px;
        padding: 25px;
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%) scale(0.9);
        max-width: 450px;
        width: 90%;
        z-index: 1001;
        box-shadow: 0 15px 40px rgba(0, 0, 0, 0.3);
        opacity: 0;
        transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
    }

    .modal-overlay.active .modal-content {
        transform: translate(-50%, -50%) scale(1);
        opacity: 1;
    }

    .modal-close {
        position: absolute; top: 10px; right: 15px; font-size: 35px; cursor: pointer;
        color: #aaa; line-height: 1; text-decoration: none; transition: color 0.2s; font-weight: lighter;
    }
    .modal-close:hover { color: #000; }
</style>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<div class="container33">
    <header class="header33">
        <div>
            <h1>Rijinstructeurs — Voorregistratie</h1>
            <p>Kies een instructeur en meld je aan. Wij nemen contact op om je les te bevestigen.</p>
        </div>
        <div style="text-align:right;color:#64748b">
            Online aanmeldingen: <strong>Gratis</strong>
        </div>
    </header>

    <main class="grid33" id="instructor-list">
        <?php foreach ($instructors as $instructor): ?>
            <article class="card33">
                <div class="meta33">
                    <div class="avatar33">
                        <?php
                        $first_letter = strtoupper(substr($instructor['nickname'], 0, 1));
                        $last_letter = strtoupper(substr($instructor['lastname'], 0, 1));
                        echo htmlspecialchars($first_letter . $last_letter);
                        ?>
                    </div>
                    <div class="name33">
                        <h3><?= htmlspecialchars($instructor['nickname']) ?> <?= htmlspecialchars($instructor['infix']) ?>  <?= htmlspecialchars($instructor['lastname']) ?></h3>
                    </div>
                    <div class="rating33">
                        ★ <?= htmlspecialchars(number_format((float)$instructor['rating'], 1)) ?>
                    </div>
                </div>

                <div class="info33">
                    <div class="chip33">🚗 <?= htmlspecialchars($instructor['auto_model'] ?? 'Onbekend') ?></div>
                    <div class="chip33">🏷️ <?= htmlspecialchars($instructor['plate'] ?? 'N.V.T.') ?></div>
                    <div class="chip33">⏱️ <?= htmlspecialchars($instructor['years_experience'] ?? '?') ?> jaar ervaring</div>
                </div>

                <div class="actions33">
                    <a class="btn33 btn33-primary show-instructor-modal"
                       data-instructor-id="<?= (int)$instructor['user_id'] ?>">Meer info</a>
                </div>
            </article>
        <?php endforeach; ?>
    </main>
</div>

<div id="instructorModal" class="modal-overlay">
    <div class="modal-content">
        <a href="#" class="modal-close">&times;</a>
        <div id="modal-body-content">
            <p style="text-align:center; padding-top: 30px; color: #555;">Laden...</p>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        var modal = $('#instructorModal');
        var modalBody = $('#modal-body-content');

        function closeModal() {
            modal.removeClass('active');
            setTimeout(function() {
                if (!modal.hasClass('active')) {
                    modal.hide();
                }
            }, 400);
        }

        $('.show-instructor-modal').on('click', function(e) {
            e.preventDefault();

            var instructorId = $(this).data('instructor-id');
            modalBody.html('<p style="text-align:center; padding-top: 30px; color: #555;">Even geduld, instructeur wordt geladen...</p>');
            modal.show().addClass('active');
            $.ajax({
                url: 'inc/rijinstructeurs_calendar.inc.php',
                type: 'GET',
                data: { instructor_id: instructorId },
                success: function(response) {
                    modalBody.html(response);
                },
                error: function() {
                    modalBody.html('<div class="alert"><p>Fout bij het laden van instructeur informatie. Controleer de URL van de AJAX-call.</p></div>');
                }
            });
        });

        $('.modal-close').on('click', function(e) {
            e.preventDefault();
            closeModal();
        });

        modal.on('click', function(e) {
            if (e.target.id === 'instructorModal') {
                closeModal();
            }
        });

        $(document).on('keydown', function(e) {
            if (e.key === "Escape" && modal.hasClass('active')) {
                closeModal();
            }
        });
        modal.hide();
    });
</script>