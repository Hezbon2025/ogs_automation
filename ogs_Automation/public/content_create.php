<?php
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../config/db.php';

require_login();
require_role(['editor', 'dept_admin', 'ict']);

$user = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create New Content | OGS</title>

    <link rel="stylesheet" href="/style.css">

    <style>
        :root {
            --green: #006600;
            --red: #bb0000;
            --black: #111;
        }

        .form-container {
            max-width: 720px;
            margin: 40px auto;
            background: #fff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }

        h2 {
            color: var(--green);
            margin-bottom: 5px;
        }

        label {
            display: block;
            margin-top: 15px;
            font-weight: 600;
        }

        input, textarea, select {
            width: 100%;
            padding: 10px;
            margin-top: 6px;
            border-radius: 6px;
            border: 1px solid #ccc;
        }

        textarea {
            min-height: 120px;
        }

        .btn-primary {
            background: var(--green);
            color: #fff;
            border: none;
            padding: 12px 20px;
            margin-top: 25px;
            border-radius: 6px;
            cursor: pointer;
        }

        .btn-secondary {
            background: var(--black);
            color: #fff;
            padding: 10px 14px;
            border-radius: 6px;
            text-decoration: none;
        }

        .form-footer {
            margin-top: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .hint {
            font-size: 0.85em;
            color: #555;
        }
    </style>
</head>
<body>

<div class="form-container">

    <h2>📝 Create New Content</h2>
    <p class="hint">Office of the Government Spokesperson</p>

    <form method="post" action="/content_actions.php">

        <!-- Action identifier -->
        <input type="hidden" name="action" value="create_content">

        <!-- Creator -->
        <input type="hidden" name="created_by" value="<?= $user['id'] ?>">

        <label>Title</label>
        <input type="text" name="title" required>

        <label>Brief Description</label>
        <textarea name="summary"></textarea>

        <label>Department</label>
        <input type="text" name="department"
               value="<?= htmlspecialchars($user['department']) ?>" required>

        <label>Content Type</label>
        <select name="content_type">
            <option value="press_release">Press Release</option>
            <option value="speech">Speech</option>
            <option value="statement">Statement</option>
            <option value="editorial">Editorial</option>
        </select>

        <!-- 🔴 NEW: DEADLINE -->
        <label>Submission Deadline</label>
        <input type="datetime-local" name="deadline">
        <small class="hint">
            Set the latest date & time the writer must submit.
        </small>

        <label>Assignment Mode</label>
        <select name="assignment_mode">
            <option value="auto">Auto-Assign (Recommended)</option>
            <option value="recommend">Recommend Only</option>
            <option value="manual">Manual Assignment</option>
        </select>

        <div class="form-footer">
            <a href="/dashboard.php" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary">Create Content</button>
        </div>

    </form>

</div>

</body>
</html>
