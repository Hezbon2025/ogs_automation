<?php
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../config/db.php';

require_login();
require_role(['writer', 'script_writer']);

$user = current_user();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

$action    = $_POST['action'] ?? '';
$contentId = (int)($_POST['content_id'] ?? 0);

if (!$contentId || !in_array($action, ['accept', 'reject'])) {
    die('Invalid request');
}

/*
|--------------------------------------------------------------------------
| VERIFY ASSIGNMENT OWNERSHIP
|--------------------------------------------------------------------------
*/
$stmt = $pdo->prepare("
    SELECT id, status 
    FROM task_assignments
    WHERE content_id = :c
      AND writer_id = :w
");
$stmt->execute([
    'c' => $contentId,
    'w' => $user['id']
]);

$assignment = $stmt->fetch();

if (!$assignment || $assignment['status'] !== 'assigned') {
    die('Unauthorized or already processed');
}

/*
|--------------------------------------------------------------------------
| PROCESS ACTION
|--------------------------------------------------------------------------
*/
if ($action === 'accept') {

    // Update assignment
    $pdo->prepare("
        UPDATE task_assignments
        SET status = 'accepted'
        WHERE id = :id
    ")->execute(['id' => $assignment['id']]);

    // Update content status
    $pdo->prepare("
        UPDATE content
        SET status = 'in_progress'
        WHERE id = :c
    ")->execute(['c' => $contentId]);
}

if ($action === 'reject') {

    // Mark rejected
    $pdo->prepare("
        UPDATE task_assignments
        SET status = 'rejected'
        WHERE id = :id
    ")->execute(['id' => $assignment['id']]);

    // Unassign content
    $pdo->prepare("
        UPDATE content
        SET author_id = NULL, assigned_at = NULL
        WHERE id = :c
    ")->execute(['c' => $contentId]);

    // Find editor email
    $stmt = $pdo->prepare("
        SELECT u.email
        FROM users u
        JOIN task_assignments t ON t.assigned_by = u.id
        WHERE t.id = :id
    ");
    $stmt->execute(['id' => $assignment['id']]);
    $editorEmail = $stmt->fetchColumn();

    if ($editorEmail && function_exists('sendEmail')) {
        sendEmail(
            $editorEmail,
            'Task Rejected by Writer',
            'A writer has rejected an assigned task. Please reassign.'
        );
    }
}


    // Mark rejected
    $pdo->prepare("
        UPDATE task_assignments
        SET status = 'rejected'
        WHERE id = :id
    ")->execute(['id' => $assignment['id']]);

    // Remove ownership (task goes back to pool)
    $pdo->prepare("
        UPDATE content
        SET author_id = NULL, assigned_at = NULL
        WHERE id = :c
    ")->execute(['c' => $contentId]);
}


header('Location: /writer_submission.php');
exit;
