<?php
require '../private_greenshift/connection.php';
$sql = "SELECT 
            availability_id AS id,
            instructor_id,
            student_id,
            date,
            hour,
            paid
        FROM availability";

$stmt = $pdo->prepare($sql);
$stmt->execute();
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);
$result = [];

foreach ($events as $row) {
    $instructor_id = $row['instructor_id'];
    $stmt2 = $pdo->prepare("SELECT nickname, lastname FROM users WHERE user_id = ?");
    $stmt2->execute([$instructor_id]);
    $user = $stmt2->fetch(PDO::FETCH_ASSOC);

    $title = $user ? $user['nickname'] . ' ' . $user['lastname'] : 'Onbekend';

    $result[] = [
        'id' => $row['id'],
        'title' => $title,
        'start' => $row['date'] . 'T' . $row['hour'],
        'paid' => $row['paid'],
        'student_id' => $row['student_id']
    ];
}
header('Content-Type: application/json');
echo json_encode($result);
