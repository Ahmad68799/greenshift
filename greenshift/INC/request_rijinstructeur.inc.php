<?php
include '../private_greenshift/connection.php';
if($_SESSION['role'] !== 3){
    die("Toegang geweigerd.");
}

$instructor_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT p.pending_customers_id, u.nickname, u.infix, u.lastname, u.tele, u.email, s.status_position
    FROM pending_customers p
    JOIN users u ON p.user_id = u.user_id
    JOIN status s ON p.status = s.status_id
    WHERE p.instructor_id = :instructor_id
");
$stmt->bindParam(':instructor_id', $instructor_id);
$stmt->execute();

?>

<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <title>Mijn Aanvragen</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #1a1a2e;
            color: #e0e0e0;
            padding: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: #162447;
            color: #e0e0e0;
            box-shadow: 0 0 10px rgba(0,0,0,0.5);
        }
        th, td {
            border: 1px solid #1f4068;
            padding: 10px;
            text-align: left;
        }
        th {
            background: #1f4068;
            color: #f0f0f0;
        }
        button {
            padding: 5px 10px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
        }
        .accept {
            background: #1b5e20;
            color: white;
        }
        .accept:hover {
            background: #388e3c;
        }
        .reject {
            background: #b71c1c;
            color: white;
        }
        .reject:hover {
            background: #f44336;
        }
        h1 {
            color: #f0f0f0;
        }
    </style>
</head>
<body>
<h1>Inschrijvingsaanvragen</h1>

<table>
    <tr>
        <th>Klant</th>
        <th>Email</th>
        <th>Tel</th>
        <th>Status</th>
        <th>Actie</th>
    </tr>
<?php foreach ($stmt as $req): ?>
    <tr>
        <td><?= htmlspecialchars($req['nickname'] . ' ' . $req['lastname']); ?></td>
        <td><?= htmlspecialchars($req['email']); ?></td>
        <td><?= htmlspecialchars($req['tele']); ?></td>
        <td><?= htmlspecialchars($req['status_position']); ?></td>
        <td>
            <form action="PHP/update_request_status.php" method="POST" style="display:inline;">
                <input type="hidden" name="pending_customers_id" value="<?= $req['pending_customers_id']; ?>">
                <input type="hidden" name="new_status" value="approved">
                <button class="accept">Accepteren</button>
            </form>
            <form action="PHP/update_request_status.php" method="POST" style="display:inline;">
                <input type="hidden" name="pending_customers_id" value="<?= $req['pending_customers_id']; ?>">
                <input type="hidden" name="new_status"  value="rejected">
                <button class="reject">Weigeren</button>
            </form>
        </td>
    </tr>
<?php endforeach; ?>
</table>
</body>
</html>