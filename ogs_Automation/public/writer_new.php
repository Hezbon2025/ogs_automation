<?php
// public/writer_new.php
require_once __DIR__ . '/../helpers/auth.php';
require_role(['writer','script_writer','dept_admin']);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/csrf.php';

$user = current_user();
$err = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['_csrf'] ?? '')) { $err = 'Invalid CSRF token.'; }
    else {
        $title = trim($_POST['title'] ?? '');
        $body = trim($_POST['body'] ?? '');
        $type = $_POST['type'] ?? 'press_release';
        $action = $_POST['action'] ?? 'save'; // 'save' or 'submit'

        if (!$title) $err = 'Title required.';
        else {
            $status = ($action === 'submit') ? 'with_editor' : 'draft';
            $stmt = $pdo->prepare("INSERT INTO content (title, body, type, author_id, department, status, version, created_at) VALUES
                                   (:title, :body, :type, :aid, :dept, :status, 1, NOW())");
            $stmt->execute([
                'title'=>$title,
                'body'=>$body,
                'type'=>$type,
                'aid'=>$user['id'],
                'dept'=>$user['department'],
                'status'=>$status
            ]);
            $id = $pdo->lastInsertId();
            // log
            $pdo->prepare("INSERT INTO access_logs (user_id, action, ip) VALUES (:uid, :action, :ip)")
                ->execute(['uid'=>$user['id'],'action'=>($action==='submit'?'submit_content':'save_draft_'.$id),'ip'=>$_SERVER['REMOTE_ADDR']??'unknown']);
            $success = ($action === 'submit') ? 'Submitted to editor.' : 'Saved as draft.';
        }
    }
}
?>
<!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Create Content</title><link rel="stylesheet" href="/style.css"></head>
<body>
<?php include __DIR__ . '/_navmini.php'; ?>
<main class="container">
  <h2>Create Content</h2>
  <?php if ($err): ?><div class="alert"><?=$err?></div><?php endif; ?>
  <?php if ($success): ?><div class="success"><?=$success?></div><?php endif; ?>

  <form method="post">
    <input type="hidden" name="_csrf" value="<?=htmlspecialchars(csrf_token())?>">
    <label>Title</label><input name="title" required>
    <label>Type</label>
    <select name="type">
      <option value="press_release">Press Release</option>
      <option value="speech">Speech</option>
      <option value="media_asset">Media Asset</option>
      <option value="report">Report</option>
    </select>
    <label>Body</label>
    <textarea name="body" rows="10"></textarea>

    <div style="display:flex;gap:10px">
      <button class="btn-outline" name="action" value="save" type="submit">Save Draft</button>
      <button class="btn-primary" name="action" value="submit" type="submit">Submit to Editor</button>
    </div>
  </form>
</main>
</body>
</html>
