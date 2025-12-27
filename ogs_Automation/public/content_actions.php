<?php
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/recommend_writer.php';
require_once __DIR__ . '/../helpers/mailer.php';

require_login();

$user = current_user();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

$action = $_POST['action'] ?? '';

/*
|--------------------------------------------------------------------------
| CREATE CONTENT
|--------------------------------------------------------------------------
*/
if ($action === 'create_content') {

    require_role(['editor', 'dept_admin', 'ict']);

    $title          = trim($_POST['title'] ?? '');
    $summary        = trim($_POST['summary'] ?? '');
    $department     = trim($_POST['department'] ?? '');
    $content_type   = $_POST['content_type'] ?? 'press_release';
    $assignmentMode = $_POST['assignment_mode'] ?? 'auto';
    $deadline       = !empty($_POST['deadline']) ? $_POST['deadline'] : null;

    if ($title === '' || $department === '') {
        header('Location: /content_create.php?error=missing_fields');
        exit;
    }

    // Insert content
    $stmt = $pdo->prepare("
        INSERT INTO content
        (title, summary, department, content_type, deadline, status, created_by, created_at)
        VALUES
        (:t, :s, :d, :ct, :dl, 'draft', :cb, NOW())
    ");
    $stmt->execute([
        't'  => $title,
        's'  => $summary,
        'd'  => $department,
        'ct' => $content_type,
        'dl' => $deadline,
        'cb' => $user['id']
    ]);

    $contentId = $pdo->lastInsertId();

    // Assignment logic
    if (in_array($assignmentMode, ['auto', 'recommend'])) {

        $recommended = recommend_writer($pdo, $department);

        if ($recommended && $assignmentMode === 'auto') {

            $pdo->prepare("
                INSERT INTO task_assignments
                (content_id, writer_id, assigned_by)
                VALUES (:c, :w, :a)
            ")->execute([
                'c' => $contentId,
                'w' => $recommended['id'],
                'a' => $user['id']
            ]);

            $pdo->prepare("
                UPDATE content
                SET author_id = :w, assigned_at = NOW()
                WHERE id = :c
            ")->execute([
                'w' => $recommended['id'],
                'c' => $contentId
            ]);

            // Email writer
            if (function_exists('sendAssignmentEmail')) {
                sendAssignmentEmail(
                    $recommended['id'],
                    $recommended['full_name'],
                    $title
                );
            }
        }
    }

    header('Location: /dashboard.php?success=content_created');
    exit;
}

/*
|--------------------------------------------------------------------------
| EXTEND / UPDATE DEADLINE (WITH AUDIT + EMAIL)
|--------------------------------------------------------------------------
*/
if ($action === 'extend_deadline') {

    require_role(['editor', 'dept_admin', 'ict']);

    $contentId = (int)($_POST['content_id'] ?? 0);
    $newDeadline = $_POST['deadline'] ?? null;

    if (!$contentId) {
        header('Location: ' . $_SERVER['HTTP_REFERER'] . '?error=invalid_content');
        exit;
    }

    // Get old deadline + assigned writer
    $stmt = $pdo->prepare("
        SELECT deadline, author_id, title
        FROM content
        WHERE id = :id
    ");
    $stmt->execute(['id' => $contentId]);
    $content = $stmt->fetch();

    if (!$content) {
        header('Location: ' . $_SERVER['HTTP_REFERER'] . '?error=not_found');
        exit;
    }

    $oldDeadline = $content['deadline'];

    // Update deadline
    $pdo->prepare("
        UPDATE content
        SET deadline = :dl
        WHERE id = :id
    ")->execute([
        'dl' => $newDeadline ?: null,
        'id' => $contentId
    ]);

    // Audit log
    $pdo->prepare("
        INSERT INTO deadline_changes
        (content_id, old_deadline, new_deadline, changed_by)
        VALUES (:c, :o, :n, :u)
    ")->execute([
        'c' => $contentId,
        'o' => $oldDeadline,
        'n' => $newDeadline ?: null,
        'u' => $user['id']
    ]);

    // Notify writer if assigned
    if ($content['author_id']) {
        $stmt = $pdo->prepare("SELECT email, full_name FROM users WHERE id = :id");
        $stmt->execute(['id' => $content['author_id']]);
        $writer = $stmt->fetch();

        if ($writer && function_exists('sendEmail')) {
            sendEmail(
                $writer['email'],
                'Deadline Updated – OGS',
                "
                <p>Dear <strong>{$writer['full_name']}</strong>,</p>
                <p>The deadline for the following task has been updated:</p>
                <p><strong>{$content['title']}</strong></p>
                <p>New deadline: <strong>{$newDeadline}</strong></p>
                <p>Please log in to the system for details.</p>
                <br>
                <p>Office of the Government Spokesperson</p>
                "
            );
        }
    }

    header('Location: ' . $_SERVER['HTTP_REFERER'] . '?success=deadline_updated');
    exit;
}

/*
|--------------------------------------------------------------------------
| REASSIGN TASK (AFTER REJECTION)
|--------------------------------------------------------------------------
*/
if ($action === 'reassign_task') {

    require_role(['editor', 'dept_admin', 'ict']);

    $contentId = (int)($_POST['content_id'] ?? 0);

    if (!$contentId) {
        header('Location: /editor_queue.php?error=invalid_content');
        exit;
    }

    // Get department
    $stmt = $pdo->prepare("SELECT department, title FROM content WHERE id = :id");
    $stmt->execute(['id' => $contentId]);
    $content = $stmt->fetch();

    if (!$content) {
        header('Location: /editor_queue.php?error=not_found');
        exit;
    }

    // Recommend new writer
    $recommended = recommend_writer($pdo, $content['department']);

    if (!$recommended) {
        header('Location: /editor_queue.php?error=no_writer_available');
        exit;
    }

    // Create new assignment
    $pdo->prepare("
        INSERT INTO task_assignments
        (content_id, writer_id, assigned_by)
        VALUES (:c, :w, :a)
    ")->execute([
        'c' => $contentId,
        'w' => $recommended['id'],
        'a' => $user['id']
    ]);

    // Update content
    $pdo->prepare("
        UPDATE content
        SET author_id = :w, assigned_at = NOW(), status = 'draft'
        WHERE id = :c
    ")->execute([
        'w' => $recommended['id'],
        'c' => $contentId
    ]);

    // Email new writer
    if (function_exists('sendAssignmentEmail')) {
        sendAssignmentEmail(
            $recommended['id'],
            $recommended['full_name'],
            $content['title']
        );
    }

    header('Location: /editor_queue.php?success=task_reassigned');
    exit;
}

/*
|--------------------------------------------------------------------------
| FALLBACK
|--------------------------------------------------------------------------
*/
header('Location: /dashboard.php?error=invalid_action');
exit;
