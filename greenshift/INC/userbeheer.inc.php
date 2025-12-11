<?php
include '../private_greenshift/connection.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 2) {
    header("Location: index.php?page=home");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id     = (int)($_POST['user_id'] ?? 0);
    $nickname    = trim($_POST['nickname'] ?? '');
    $infix       = trim($_POST['infix'] ?? '');
    $lastname    = trim($_POST['lastname'] ?? '');
    $tele        = trim($_POST['tele'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $postcode    = strtoupper(str_replace(' ', '', $_POST['postcode'] ?? ''));
    $housenumber = trim($_POST['housenumber'] ?? '');
    $role        = (int)($_POST['role'] ?? 1);

    if ($user_id > 0 && $nickname !== '' && $email !== '') {
        $sql = "UPDATE users
                SET nickname=:n, infix=:i, lastname=:l, tele=:t, email=:e,
                    postcode=:p, housenumber=:h, role=:r
                WHERE user_id=:id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
                ':n'=>$nickname, ':i'=>$infix, ':l'=>$lastname,
                ':t'=>$tele, ':e'=>$email, ':p'=>$postcode,
                ':h'=>$housenumber, ':r'=>$role, ':id'=>$user_id
        ]);
        $_SESSION['flash'] = 'Gebruiker bijgewerkt ✅';
    } else {
        $_SESSION['flash'] = 'Fout bij het bewerken 🚫';
    }
    header('Location: index.php?page=userbeheer');
    exit;
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM users WHERE user_id = :id")->execute([':id'=>$id]);
    $_SESSION['flash'] = 'Gebruiker verwijderd 🗑️';
    header('Location: index.php?page=userbeheer');
    exit;
}

$rows = $pdo->query("
    SELECT user_id,nickname,infix,lastname,tele,email,postcode,housenumber,role
    FROM users
    ORDER BY user_id
")->fetchAll(PDO::FETCH_ASSOC);
?>

<?php if(!empty($_SESSION['flash'])): ?>
    <div class="badge"><?=htmlspecialchars($_SESSION['flash']); unset($_SESSION['flash']);?></div>
<?php endif; ?>

<h2>Gebruikersbeheer</h2>
<table>
    <thead>
    <tr>
        <th>Naam</th>
        <th>Telefoon</th>
        <th>E-mail</th>
        <th>Postcode</th>
        <th>Huisnr</th>
        <th>Rol</th>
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
            <td><?= htmlspecialchars($r['postcode']) ?></td>
            <td><?= htmlspecialchars($r['housenumber']) ?></td>
            <td>
                <?php
                switch($r['role']) {
                    case 1: echo 'Gebruiker'; break;
                    case 2: echo 'Admin'; break;
                    case 3: echo 'Instructeur'; break;
                    case 4: echo 'Pending instructeur'; break;
                    default: echo 'Onbekend';
                }
                ?>
            </td>
            <td>
                <a class="cta-btn edit" href="#"
                   data-user='<?=json_encode($r, JSON_HEX_APOS | JSON_HEX_QUOT)?>'>Bewerken</a>
                <a class="cta-btn delete" href="index.php?page=userbeheer&delete=<?=$r['user_id']?>"
                   onclick="return confirm('Weet je het zeker?')">Verwijderen</a>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<!-- MODAL -->
<div id="editModal" class="modal33">
    <div class="modal-content33">
        <h3>Gebruiker bewerken</h3>
        <form method="POST">
            <input type="hidden" name="user_id" id="edit_user_id">

            <div class="name-row">
                <div class="field">
                    <label>Voornaam</label>
                    <input type="text" name="nickname" id="edit_nickname" required>
                </div>
                <div class="field small">
                    <label>Tussenvoegsel</label>
                    <input type="text" name="infix" id="edit_infix">
                </div>
                <div class="field">
                    <label>Achternaam</label>
                    <input type="text" name="lastname" id="edit_lastname" required>
                </div>
            </div>


            <label>Telefoon</label>
            <input type="text" name="tele" id="edit_tele">

            <label>E-mail</label>
            <input type="email" name="email" id="edit_email" required>

            <label>Postcode</label>
            <input type="text" name="postcode" id="edit_postcode">

            <label>Huisnummer</label>
            <input type="text" name="housenumber" id="edit_housenumber">

            <label>Rol</label>
            <select name="role" id="edit_role">
                <option value="1">Gebruiker</option>
                <option value="2">Admin</option>
                <option value="3">Instructeur</option>
                <option value="4">Pending instructeur</option>
            </select>

            <div class="modal-actions33">
                <button type="submit" class="btn33 btn33-primary">Opslaan</button>
                <button type="button" class="btn33 btn33-outline" id="closeModal">Annuleren</button>
            </div>
        </form>
    </div>
</div>

<style>
    body {
        background: #151d31;
    }
    .name-row {
        display: flex;
        gap: 3px;
        margin-bottom: 12px;
    }
    .name-row .field {
        flex: 1;
        display: flex;
        flex-direction: column;
        min-width: 0;
    }
    .name-row .field.small {
        flex: 1;
    }
    .name-row label {
        font-size: 13px;
        margin-bottom: 4px;
    }

    .name-row input {
        width: 100%;
        padding: 8px 10px;
        border-radius: 6px;
        border: 1px solid #374151;
        background: #1f2937;
        color: white;
        font-size: 13px;
        box-sizing: border-box;
    }

    .name-row input:focus {
        border-color: #22c55e;
    }

    @media (max-width: 600px) {
        .name-row {
            flex-direction: column;
        }
    }


    h2 {
        color: white;
        margin-bottom: 20px;
    }

    table {
        width: 100%;
        margin: 0 auto 25px;
        border-collapse: collapse;
        background: #10182c;
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 3px 10px rgba(0,0,0,0.2);
    }

    th, td {
        border-bottom: 1px solid #2b3551;
        text-align: left;
        vertical-align: middle;
    }
    th {
        color: #22c55e;
        font-size: 10px;
        text-transform: uppercase;
    }
    tr:nth-child(even) {
        background: #151d31;
    }
    tbody tr:hover {
        background: #1e293b;
        transition: 0.2s ease;
    }
    td:last-child {
        text-align: right;
    }

    .cta-btn {
        display: inline-block;
        background: linear-gradient(135deg, #22c55e, #16a34a);
        color: #fff;
        padding: 8px 14px;
        border-radius: 8px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.3s ease;
        box-shadow: 0 4px 10px rgba(34, 197, 94, 0.3);
        cursor: pointer;
        margin-right: 5px;
        font-size: 13px;
    }
    .cta-btn:hover {
        background: linear-gradient(135deg, #16a34a, #15803d);
        transform: scale(1.05);
    }
    .cta-btn.delete {
        background: #ef4444;
    }
    .cta-btn.delete:hover {
        background: #dc2626;
    }

    .modal33 {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0,0,0,0.6);
        backdrop-filter: blur(3px);
        justify-content: center;
        align-items: center;
        z-index: 9999;
    }
    .modal33.show {
        display: flex;
    }
    .modal-content33 {
        background: #10182c;
        border-radius: 12px;
        padding: 25px 30px;
        width: 380px;
        color: white;
        box-shadow: 0 6px 20px rgba(0,0,0,0.3);
        animation: fadeIn 0.25s ease-out;
    }
    @keyframes fadeIn {
        from { transform: scale(0.9); opacity: 0; }
        to { transform: scale(1); opacity: 1; }
    }
    .modal-actions33 {
        display: flex;
        justify-content: space-between;
        margin-top: 15px;
    }
    .btn33 {
        border: none;
        padding: 10px 15px;
        border-radius: 8px;
        cursor: pointer;
        font-weight: 600;
    }
    .btn33-primary {
        background: #22c55e;
        color: white;
    }
    .btn33-primary:hover {
        background: #16a34a;
    }
    .btn33-outline {
        background: transparent;
        border: 1px solid #22c55e;
        color: #22c55e;
    }
    .btn33-outline:hover {
        background: #22c55e;
        color: white;
    }
    .modal-content33 input, .modal-content33 select {
        width: 90%;
        margin-bottom: 12px;
        padding: 10px;
        border-radius: 8px;
        border: 1px solid #374151;
        background: #1f2937;
        color: white;
        font-size: 14px;
    }
    .modal-content33 input:focus, .modal-content33 select:focus {
        border-color: #22c55e;
        outline: none;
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

</style>

<script>
    const modal = document.getElementById('editModal');
    const closeBtn = document.getElementById('closeModal');

    document.querySelectorAll('.cta-btn.edit').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const user = JSON.parse(this.dataset.user);
            document.getElementById('edit_user_id').value = user.user_id;
            document.getElementById('edit_nickname').value = user.nickname || '';
            document.getElementById('edit_infix').value = user.infix || '';
            document.getElementById('edit_lastname').value = user.lastname || '';
            document.getElementById('edit_tele').value = user.tele || '';
            document.getElementById('edit_email').value = user.email || '';
            document.getElementById('edit_postcode').value = user.postcode || '';
            document.getElementById('edit_housenumber').value = user.housenumber || '';
            document.getElementById('edit_role').value = user.role;
            modal.classList.add('show');
        });
    });

    closeBtn.addEventListener('click', () => modal.classList.remove('show'));
    window.addEventListener('click', e => { if(e.target === modal) modal.classList.remove('show'); });
</script>
