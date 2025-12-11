<?php
include __DIR__ . '/../../private_greenshift/connection.php';

date_default_timezone_set('Europe/Amsterdam');

$user_id = $_SESSION['user_id'] ?? null;
$role    = $_SESSION['role']    ?? null;

if (!$user_id || !$role) {
    echo "<p style='color:#f87171'>Sessie verlopen. Log opnieuw in.</p>";
    return;
}

if ((int)$role === 1) {
    $sql = "
        SELECT 
            a.availability_id,
            a.date,
            a.hour,
            a.paid,
            i.nickname AS instructor_name,
            s.nickname AS student_name
        FROM availability a
        JOIN users i ON a.instructor_id = i.user_id
        LEFT JOIN users s ON a.student_id = s.user_id
        WHERE 
            a.student_id = :user_id
            AND a.student_id IS NOT NULL
            AND (
                a.paid = 'nee'
                OR (a.paid = 'ja' AND TIMESTAMP(a.date, a.hour) >= NOW())
            )
        ORDER BY a.date, a.hour
    ";
} elseif ((int)$role === 3) {
    $sql = "
        SELECT 
            a.availability_id,
            a.date,
            a.hour,
            a.paid,
            i.nickname AS instructor_name,
            s.nickname AS student_name
        FROM availability a
        JOIN users i ON a.instructor_id = i.user_id
        LEFT JOIN users s ON a.student_id = s.user_id
        WHERE 
            a.instructor_id = :user_id
            AND a.student_id IS NOT NULL
            AND (
                a.paid = 'nee'
                OR (a.paid = 'ja' AND TIMESTAMP(a.date, a.hour) >= NOW())
            )
        ORDER BY a.date, a.hour
    ";
} else {
    $sql = "SELECT * FROM availability WHERE 1=0";
}

$stmt = $pdo->prepare($sql);
$stmt->execute(['user_id' => $user_id]);
$lessons = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
    body { background: #151d31; font-family: 'Segoe UI', sans-serif; color: white; padding: 25px; }
    table { width: 100%; border-collapse: collapse; background: #10182c; border-radius: 8px; overflow: hidden; box-shadow: 0 3px 10px rgba(0,0,0,0.3);}
    th, td { padding: 10px; border-bottom: 1px solid #2b3551; text-align: left; }
    th { color: #22c55e; text-transform: uppercase; font-size: 13px; }
    tr:nth-child(even) { background: #151d31; }
    .cta-btn { background: #22c55e; color: #fff; padding: 5px 10px; border-radius: 6px; border: none; font-size: 12px; cursor: pointer; margin: 2px; transition: all 0.2s ease; }
    .cta-btn:hover { background: #16a34a; transform: scale(1.03); }
    .cta-btn.delete { background: #ef4444; }
    .cta-btn.delete:hover { background: #dc2626; }
    .fade-out { opacity: 0.3; transition: opacity 0.4s ease; }
</style>

<h2>Mijn geplande lessen</h2>

<table>
    <thead>
    <tr>
        <th>Datum</th>
        <th>Tijd</th>
        <th>Student</th>
        <th>Status</th>
        <th>Acties</th>
    </tr>
    </thead>
    <tbody>
    <?php if (count($lessons) > 0): ?>
        <?php foreach ($lessons as $row): ?>
            <?php
            $lessonDateTime = strtotime($row['date'] . ' ' . $row['hour']);
            $now = time();
            $hoursDiff = ($lessonDateTime - $now) / 3600;
            $isFuture = $lessonDateTime >= $now;
            ?>
            <tr id="lesson-<?= (int)$row['availability_id'] ?>">
                <td><?= htmlspecialchars($row['date']) ?></td>
                <td><?= htmlspecialchars(substr($row['hour'], 0, 5)) ?></td>
                <td><?= $row['student_name'] ? htmlspecialchars($row['student_name']) : '-' ?></td>
                <td class="status-cell"><?= $row['paid'] === 'ja' ? 'Betaald' : 'Niet betaald' ?></td>
                <td>
                    <?php if ($row['paid'] !== 'ja'): ?>
                        <?php if ((int)$role === 3): ?>
                            <button class="cta-btn actie-btn"
                                    data-action="betalen"
                                    data-id="<?= (int)$row['availability_id'] ?>">
                                Betalen
                            </button>
                        <?php else: ?>
                            <button class="cta-btn"
                                    onclick="window.location.href='?page=betalen&lesson_id=<?= (int)$row['availability_id'] ?>'">
                                Betalen
                            </button>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if ($hoursDiff >= 24): ?>
                        <button class="cta-btn delete actie-btn"
                                data-action="annuleer"
                                data-id="<?= (int)$row['availability_id'] ?>">
                            Annuleren
                        </button>
                    <?php endif; ?>

                    <?php if (!$isFuture && $row['paid'] === 'ja'): ?>
                        -
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    <?php else: ?>
        <tr><td colspan="5">Geen geplande lessen gevonden.</td></tr>
    <?php endif; ?>
    </tbody>
</table>

<script>
    document.querySelectorAll('.actie-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const action = this.dataset.action;
            const id = this.dataset.id;

            if (action === 'annuleer' && !confirm('Weet je zeker dat je deze les wilt annuleren?')) return;

            handleAction(action, id);
        });
    });

    function handleAction(action, id) {
        const params = new URLSearchParams({ action, lesson_id: id });

        fetch('PHP/lesson_actions.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: params.toString(),
            credentials: 'include'
        })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'ok') {
                    const row = document.getElementById(`lesson-${id}`);

                    if (action === 'betalen') {
                        const statusCell = row.querySelector('.status-cell');
                        if (statusCell) statusCell.textContent = 'Betaald';
                        row.querySelectorAll('button.cta-btn').forEach(btn => {
                            if (btn.textContent.trim().toLowerCase() === 'betalen') btn.remove();
                        });
                        alert(data.msg);
                        return;
                    }

                    if (action === 'annuleer') {
                        row.classList.add('fade-out');
                        setTimeout(() => row.remove(), 400);
                        alert(data.msg);
                        return;
                    }

                    alert(data.msg);
                } else {
                    alert('Fout: ' + data.msg);
                }
            })
            .catch(err => alert('Verbindingsfout: ' + err.message));
    }
</script>
