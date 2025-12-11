<?php
include '../private_greenshift/connection.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 2) {
    header("Location: index.php?page=home");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $instructor_id = (int)($_POST['instructor_id'] ?? 0);
    $plate         = trim($_POST['plate'] ?? '');
    $auto_model    = trim($_POST['auto_model'] ?? '');

    if ($instructor_id && $plate !== '' && $auto_model !== '') {
        $sql = "UPDATE users
                SET plate = :plate,
                    auto_model = :model,
                    role = 3
                WHERE user_id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id'=>$instructor_id, ':plate'=>$plate, ':model'=>$auto_model]);

        $_SESSION['flash'] = 'Opgeslagen ✅';
    } else {
        $_SESSION['flash'] = 'Er is een fout 🚫';
    }
    header('Location: index.php?page=Rijinstructeurbeheer'); exit;
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $sql = "UPDATE users
            SET role = 1,
                plate = NULL,
                auto_model = NULL
            WHERE user_id = :id";
    $pdo->prepare($sql)->execute([':id'=>$id]);

    $_SESSION['flash'] = 'Instructeur teruggezet naar gebruiker; kenteken en automodel verwijderd. 🗑️';
    header('Location: index.php?page=Rijinstructeurbeheer'); exit;
}

if (isset($_GET['activate'])) {
    $id = (int)$_GET['activate'];
    $sql = "UPDATE users
            SET role = 3
            WHERE user_id = :id";
    $pdo->prepare($sql)->execute([':id'=>$id]);

    $_SESSION['flash'] = 'Instructeur geactiveerd ✅';
    header('Location: index.php?page=Rijinstructeurbeheer'); exit;
}

$edit = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $q  = "SELECT user_id, nickname, infix, lastname, tele, email, plate, auto_model
           FROM users
           WHERE user_id = :id";
    $st = $pdo->prepare($q); $st->execute([':id'=>$id]);
    $edit = $st->fetch(PDO::FETCH_ASSOC);
}

$rows = $pdo->query("
    SELECT user_id, nickname, infix, lastname, tele, email, plate, auto_model
    FROM users
    WHERE role = 3
    ORDER BY user_id
")->fetchAll(PDO::FETCH_ASSOC);

$pendingRows = $pdo->query("
    SELECT user_id, nickname, infix, lastname, tele, email, plate, auto_model
    FROM users
    WHERE role = 4
    ORDER BY user_id
")->fetchAll(PDO::FETCH_ASSOC);

$usersSel = $pdo->query("
    SELECT user_id, nickname, infix, lastname, tele, email
    FROM users
    WHERE role IN (1,4)
    ORDER BY nickname
")->fetchAll(PDO::FETCH_ASSOC);
?>

<?php if(!empty($_SESSION['flash'])): ?>
    <div class="badge"><?=htmlspecialchars($_SESSION['flash']); unset($_SESSION['flash']);?></div>
<?php endif; ?>

<style>
    body{
        background: #151d31;
    }

    td:last-child {
        text-align: right;
        white-space: nowrap;
        width: 150px;
    }

    .cta-btn {
        display: inline-block;
        background: linear-gradient(135deg, #22c55e, #16a34a);
        color: #fff;
        padding: 5px 10px;
        border-radius: 6px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.2s ease;
        box-shadow: 0 2px 5px rgba(34, 197, 94, 0.25);
        cursor: pointer;
        margin: 2px;
        font-size: 12px;
        line-height: 1.2;
        vertical-align: middle;
    }
    .cta-btn:hover {
        background: linear-gradient(135deg, #16a34a, #15803d);
        transform: scale(1.03);
    }
    .cta-btn.delete {
        background: #ef4444;
    }
    .cta-btn.delete:hover {
        background: #dc2626;
    }

    @media (max-width: 600px) {
        td:last-child {
            text-align: center;
            white-space: normal;
        }

        .cta-btn {
            display: block;
            margin: 4px auto;
            width: 100px;
        }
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

<h2>Actieve instructeurs</h2>
<table>
    <thead>
    <tr>
        <th>Naam</th>
        <th>Telefoon</th>
        <th>E-mail</th>
        <th>Kenteken</th>
        <th>Automodel</th>
        <th>Acties</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach($rows as $r): ?>
        <?php $naam = trim($r['nickname'].' '.($r['infix'] ?? '').' '.$r['lastname']); ?>
        <tr>
            <td><?= htmlspecialchars($naam) ?></td>
            <td><?= htmlspecialchars($r['tele']) ?></td>
            <td><?= htmlspecialchars($r['email']) ?></td>
            <td><?= htmlspecialchars($r['plate']) ?></td>
            <td><?= htmlspecialchars($r['auto_model']) ?></td>
            <td>
                <a class="cta-btn edit" href="index.php?page=Rijinstructeur_edit&id=<?=$r['user_id']?>">Bewerken</a>
                <a class="cta-btn delete" href="index.php?page=Rijinstructeurbeheer&delete=<?=$r['user_id']?>" onclick="return confirm('Weet je het zeker?')">Verwijderen</a>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<h2>Pending instructeurs</h2>
<table>
    <thead>
    <tr>
        <th>Naam</th>
        <th>Telefoon</th>
        <th>E-mail</th>
        <th>Kenteken</th>
        <th>Automodel</th>
        <th>Actie</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach($pendingRows as $p): ?>
        <?php $naam = trim($p['nickname'].' '.($p['infix'] ?? '').' '.$p['lastname']); ?>
        <tr>
            <td><?= htmlspecialchars($naam) ?></td>
            <td><?= htmlspecialchars($p['tele']) ?></td>
            <td><?= htmlspecialchars($p['email']) ?></td>
            <td><?= htmlspecialchars($p['plate']) ?></td>
            <td><?= htmlspecialchars($p['auto_model']) ?></td>
            <td>
                <a class="cta-btn activate" href="index.php?page=Rijinstructeurbeheer&activate=<?=$p['user_id']?>">
                    Activeer
                </a>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>


<h3><?= $edit ? 'Instructeur bewerken' : 'Instructeur toevoegen' ?></h3>
<form method="POST" class="form" id="insForm">
    <label for="instructor_id">Naam (gebruikers → instructeurs)</label>
    <select id="instructor_id" name="instructor_id" required>
        <option value="">Kies...</option>
        <?php foreach($usersSel as $u): ?>
            <?php $naam = trim($u['nickname'].' '.($u['infix'] ?? '').' '.$u['lastname']); ?>
            <option
                data-tele="<?=htmlspecialchars($u['tele'])?>"
                data-email="<?=htmlspecialchars($u['email'])?>"
                value="<?=$u['user_id']?>"
                <?= $edit && (int)$edit['user_id']===(int)$u['user_id'] ? 'selected' : '' ?>
            >
                <?= htmlspecialchars($naam).' (ID:'.$u['user_id'].')' ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label>Telefoon</label>
    <input type="text" id="tele" value="<?= $edit ? htmlspecialchars($edit['tele']) : '' ?>" readonly>

    <label>E-mail</label>
    <input type="text" id="email" value="<?= $edit ? htmlspecialchars($edit['email']) : '' ?>" readonly>

    <label for="plate">Kenteken</label>
    <input type="text" id="plate" name="plate" placeholder="EV-123-K" required
           value="<?= $edit ? htmlspecialchars($edit['plate']) : '' ?>">

    <label for="auto_model">Automodel</label>
    <input type="text" id="auto_model" name="auto_model" placeholder="Tesla Model 3" required
           value="<?= $edit ? htmlspecialchars($edit['auto_model']) : '' ?>">

    <button class="cta-btn edit" type="submit">
        <?= $edit ? 'Bijwerken' : 'Toevoegen' ?>
    </button>
    <?php if($edit): ?>
        <button class="cta-btn cancel" type="button" onclick="window.location.href='index.php?page=Rijinstructeurbeheer'" style="margin-left:8px">
            Annuleren
        </button>
    <?php endif; ?>

</form>

<script>
    const sel = document.getElementById('instructor_id');
    const tele = document.getElementById('tele');
    const email = document.getElementById('email');

    sel.addEventListener('change', () => {
        const opt = sel.options[sel.selectedIndex];
        tele.value  = opt.getAttribute('data-tele')  || '';
        email.value = opt.getAttribute('data-email') || '';
    });
</script>