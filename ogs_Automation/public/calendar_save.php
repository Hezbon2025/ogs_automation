<?php
require_once __DIR__ . '/../helpers/auth.php';
require_login();
require_role(['ict','dept_admin','editor','spokesperson']);
require_once __DIR__ . '/../config/db.php';

$stmt = $pdo->prepare("
    INSERT INTO events 
    (title, description, event_type, content_id, department, start_datetime, end_datetime, created_by)
    VALUES
    (:t, :d, :e, :c, :dept, :s, :end, :u)
");

$stmt->execute([
    't' => $_POST['title'],
    'd' => $_POST['description'],
    'e' => $_POST['event_type'],
    'c' => $_POST['content_id'] ?: null,
    'dept' => $_POST['department'],
    's' => $_POST['start_datetime'],
    'end' => $_POST['end_datetime'] ?: null,
    'u' => current_user()['id']
]);

header('Location: /calendar.php');
exit;
