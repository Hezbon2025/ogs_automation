<?php
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../config/db.php';

require_login();
require_role(['writer', 'script_writer']);

$user = current_user();

/*
|--------------------------------------------------------------------------
| 1. FETCH ASSIGNED TASKS (AUTO / RECOMMENDED)
|--------------------------------------------------------------------------
*/
$stmt = $pdo->prepare("
    SELECT 
        c.id,
        c.title,
        c.status,
        c.content_type,
        t.assigned_at
    FROM content c
    JOIN task_assignments t ON t.content_id = c.id
    WHERE 
        t.writer_id = :uid
        AND t.status IN ('assigned','in_progress')
    ORDER BY t.assigned_at DESC
");
$stmt->execute(['uid' => $user['id']]);
$assignedTasks = $stmt->fetchAll();

<?php
$stmt = $pdo->prepare("
    SELECT cf.*, u.full_name
    FROM content_files cf
    JOIN users u ON cf.uploaded_by = u.id
    WHERE cf.content_id = :c
    ORDER BY version DESC
");
$stmt->execute(['c' => $contentId]);
$files = $stmt->fetchAll();
?>

<table class="table">
<tr>
    <th>Version</th>
    <th>Type</th>
    <th>Uploaded By</th>
    <th>Date</th>
    <th>Action</th>
</tr>

<?php foreach ($files as $f): ?>
<tr>
    <td>v<?= $f['version'] ?></td>
    <td><?= ucfirst($f['file_role']) ?></td>
    <td><?= htmlspecialchars($f['full_name']) ?></td>
    <td><?= $f['uploaded_at'] ?></td>
    <td>
        <a href="/download.php?file_id=<?= $f['id'] ?>" class="btn btn-sm">
            Download
        </a>
    </td>
</tr>
<?php endforeach; ?>
</table>

/*
|--------------------------------------------------------------------------
| 2. FETCH WRITER SUBMISSIONS (HISTORY)
|--------------------------------------------------------------------------
*/
$stmt2 = $pdo->prepare("
    SELECT 
        id,
        title,
        status,
        updated_at
    FROM content
    WHERE author_id = :uid
    ORDER BY updated_at DESC
");
$stmt2->execute(['uid' => $user['id']]);
$submissions = $stmt2->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Work | OGS</title>

    <link rel="stylesheet" href="style.css">

    <style>
        :root {
            --green: #006600;
            --red: #bb0000;
            --black: #111;
            --light: #f5f5f5;
        }

        .container {
            max-width: 1100px;
            margin: 30px auto;
            padding: 20px;
        }

        h2 {
            color: var(--green);
            margin-bottom: 10px;
        }

        .section {
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.08);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: var(--light);
        }

        .btn {
            padding: 6px 12px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9em;
        }

        .btn-primary {
            background: var(--green);
            color: #fff;
        }

        .btn-outline {
            border: 1px solid var(--green);
            color: var(--green);
        }

        .status {
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 0.85em;
            font-weight: 600;
        }

        .status-assigned {
            background: #fff3cd;
            color: #856404;
        }

        .status-in_progress {
            background: #cce5ff;
            color: #004085;
        }

        .status-draft {
            background: #e2e3e5;
            color: #383d41;
        }

        .status-with_editor {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status-approved {
            background: #d4edda;
            color: #155724;
        }

        .muted {
            color: #777;
        }

        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

<div class="container">

    <div class="top-bar">
        <h2>🧑‍💻 My Work</h2>
        <a href="/dashboard.php" class="btn btn-outline">Back to Dashboard</a>
    </div>

    <!-- ================= ASSIGNED TASKS ================= -->
    <div class="section">
        <h3>🆕 Assigned to You</h3>

        <?php if ($assignedTasks): ?>
            <table>
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Assigned On</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($assignedTasks as $task): ?>
                    <tr>
                        <td><?= htmlspecialchars($task['title']) ?></td>
                        <td><?= ucfirst(str_replace('_',' ', $task['content_type'])) ?></td>
                        <td>
                            <span class="status status-<?= $task['status'] ?>">
                                <?= ucfirst(str_replace('_',' ', $task['status'])) ?>
                            </span>
                        </td>
                        <td><?= date('d M Y, H:i', strtotime($task['assigned_at'])) ?></td>
                        <td>
<?php if ($task['status'] === 'assigned'): ?>
    <form method="post" action="/assignment_action.php" style="display:inline;">
        <input type="hidden" name="action" value="accept">
        <input type="hidden" name="content_id" value="<?= $task['id'] ?>">
        <button class="btn btn-primary">Accept</button>
    </form>

    <form method="post" action="/assignment_action.php" style="display:inline;">
        <input type="hidden" name="action" value="reject">
        <input type="hidden" name="content_id" value="<?= $task['id'] ?>">
        <button class="btn btn-outline">Reject</button>
    </form>
<?php else: ?>
    <a href="/writer_new.php?id=<?= $task['id'] ?>" class="btn btn-primary">
        Continue
    </a>
    <?php if (!empty($_GET['success'])): ?>
<div class="alert alert-success">
    <?= htmlspecialchars($_GET['success']) ?>
</div>
<?php endif; ?>

<?php endif; ?>
</td>
<?php if ($task['deadline'] && strtotime($task['deadline']) < time()): ?>
    <span class="status status-overdue">Overdue</span>
<?php endif; ?>

                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="muted">You currently have no assigned tasks.</p>
        <?php endif; ?>
    </div>

    <!-- ================= SUBMISSION HISTORY ================= -->
    <div class="section">
        <h3>📄 My Submissions</h3>

        <?php if ($submissions): ?>
            <table>
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Status</th>
                        <th>Last Updated</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($submissions as $sub): ?>
                    <tr>
                        <td><?= htmlspecialchars($sub['title']) ?></td>
                        <td>
                            <span class="status status-<?= $sub['status'] ?>">
                                <?= ucfirst(str_replace('_',' ', $sub['status'])) ?>
                            </span>
                        </td>
                        <td><?= date('d M Y, H:i', strtotime($sub['updated_at'])) ?></td>
                        <td>
                            <a href="/writer_new.php?id=<?= $sub['id'] ?>" class="btn btn-outline">
                                View / Edit
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="muted">You have not submitted any content yet.</p>
        <?php endif; ?>
    </div>

</div>

</body>
</html>
