<?php
require_once __DIR__ . '/../helpers/auth.php';
require_login();
require_once __DIR__ . '/../config/db.php';

$user = current_user();

// Department filtering (writers/editors see their department)
$sql = "SELECT * FROM events";
$params = [];

if (!in_array($user['role'], ['ict','spokesperson'])) {
    $sql .= " WHERE department = :dept OR department IS NULL";
    $params['dept'] = $user['department'];
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$events = [];

while ($row = $stmt->fetch()) {
    $events[] = [
        'id' => $row['id'],
        'title' => $row['title'],
        'start' => $row['start_datetime'],
        'end' => $row['end_datetime'],
        'color' => $row['event_type'] === 'internal' ? '#006600' : '#0033cc'
    ];
}

header('Content-Type: application/json');
echo json_encode($events);
