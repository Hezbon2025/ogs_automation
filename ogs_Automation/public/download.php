<?php
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../config/db.php';

require_login();
$user = current_user();

$fileId = (int)($_GET['file_id'] ?? 0);
if (!$fileId) exit('Invalid request');

$stmt = $pdo->prepare("
    SELECT cf.*, c.author_id
    FROM content_files cf
    JOIN content c ON cf.content_id = c.id
    WHERE cf.id = :id
");
$stmt->execute(['id' => $fileId]);
$file = $stmt->fetch();

if (!$file) exit('File not found');

/* Permission checks */
$allowed = false;

if ($user['role'] === 'ict' || $user['role'] === 'records_manager') {
    $allowed = true;
}
if ($user['role'] === 'editor') {
    $allowed = true;
}
if ($user['role'] === 'writer' && $file['author_id'] == $user['id']) {
    $allowed = true;
}
if ($user['role'] === 'spokesperson' && $file['file_role'] === 'final') {
    $allowed = true;
}

if (!$allowed) {
    http_response_code(403);
    exit('Access denied');
}

/* Serve file */
if (!file_exists($file['file_path'])) {
    exit('File missing');
}

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($file['file_name']) . '"');
header('Content-Length: ' . filesize($file['file_path']));

readfile($file['file_path']);
exit;
