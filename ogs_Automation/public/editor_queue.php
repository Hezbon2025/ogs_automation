<?php
// public/editor_queue.php
require_once __DIR__ . '/../helpers/auth.php';
require_role(['editor']);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/csrf.php';

$page = max(1,intval($_GET['page'] ?? 1));
$per = 20; $offset = ($page-1)*$per;

$q = trim($_GET['q'] ?? '');

// show items in statuses relevant to editor
$where = "status IN ('with_editor','editor_changes')";
$params = [];
if ($q !== '') {
    $where .= " AND (title LIKE :q OR department LIKE :q)";
    $params[':q'] = "%$q%";
}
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
<?php if (!empty($_GET['success'])): ?>
<div class="alert alert-success">
    <?= htmlspecialchars($_GET['success']) ?>
</div>
<?php endif; ?>

<?php endforeach; ?>
</table>


$totalStmt = $pdo->prepare("SELECT COUNT(*) FROM content WHERE $where");
$totalStmt->execute($params);
$total = (int)$totalStmt->fetchColumn();
$pages = max(1, ceil($total/$per));

$stmt = $pdo->prepare("SELECT c.id,c.title, c.deadline, c.status,c.department,c.author_id,c.created_at,u.full_name AS author
                       FROM content c LEFT JOIN users u ON u.id = c.author_id
                       WHERE $where ORDER BY created_at ASC LIMIT :lim OFFSET :off");
foreach ($params as $k=>$v) $stmt->bindValue($k,$v);
$stmt->bindValue(':lim',$per,PDO::PARAM_INT);
$stmt->bindValue(':off',$offset,PDO::PARAM_INT);
$stmt->execute();
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);
$stmt = $pdo->prepare("
    SELECT 
        c.id,
        c.title,
        c.department,
        u.full_name AS rejected_by
    FROM content c
    JOIN task_assignments t ON t.content_id = c.id
    JOIN users u ON u.id = t.writer_id
    WHERE t.status = 'rejected'
    ORDER BY t.assigned_at DESC
");
$stmt->execute();
$rejectedTasks = $stmt->fetchAll();

?>
<!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Editor Queue</title><link rel="stylesheet" href="style.css"></head>
<body>
<?php include __DIR__ . '/_navmini.php'; ?>
<main class="container">
  <h2>Editorial Queue</h2>
  <form method="get" style="margin-bottom:10px;display:flex;gap:8px">
    <input name="q" placeholder="Search title or department" value="<?=htmlspecialchars($q)?>">
    <button class="btn-outline" type="submit">Search</button>
    <a class="btn-outline" href="/editor_queue.php">Clear</a>
    <h3>⚠️ Rejected Tasks</h3>

<?php foreach ($rejectedTasks as $task): ?>
<div class="card">
    <strong><?= htmlspecialchars($task['title']) ?></strong><br>
    <small>Rejected by: <?= htmlspecialchars($task['rejected_by']) ?></small>

    <form method="post" action="/content_actions.php">
        <input type="hidden" name="action" value="reassign_task">
        <input type="hidden" name="content_id" value="<?= $task['id'] ?>">
        <button class="btn btn-primary">Reassign</button>
    </form>
</div>
<?php endforeach; ?>

  </form>

  <table class="records-table">
    <thead><tr><th>Title</th><th>Author</th><th>Dept</th><th>Submitted</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach($items as $it): ?>
      <tr>
        <td><?=htmlspecialchars($it['title'])?></td>
        <td><?=htmlspecialchars($it['author'] ?? '—')?></td>
        <td><?=htmlspecialchars($it['department'])?></td>
        <td><?=htmlspecialchars($it['created_at'])?></td>
        <td>
          <a class="btn-outline" href="/repository.php?id=<?=urlencode($it['id'])?>">Open</a>

          <form method="post" action="/content_actions.php" style="display:inline">
            <input type="hidden" name="_csrf" value="<?=htmlspecialchars(csrf_token())?>">
            <input type="hidden" name="id" value="<?=htmlspecialchars($it['id'])?>">
            <input type="hidden" name="action" value="editor_approve">
            <button class="btn-primary" type="submit">Approve</button>
          </form>

          <form method="post" action="/content_actions.php" style="display:inline">
            <input type="hidden" name="_csrf" value="<?=htmlspecialchars(csrf_token())?>">
            <input type="hidden" name="id" value="<?=htmlspecialchars($it['id'])?>">
            <input type="hidden" name="action" value="editor_request_changes">
            <button class="btn-outline" type="submit">Request changes</button>
          </form>

          <form method="post" action="/content_actions.php" style="display:inline">
            <input type="hidden" name="_csrf" value="<?=htmlspecialchars(csrf_token())?>">
            <input type="hidden" name="id" value="<?=htmlspecialchars($it['id'])?>">
            <input type="hidden" name="action" value="send_to_spokesperson">
            <button class="btn-outline" type="submit">Send to Spokesperson</button>
          </form>

          <form method="post" action="/content_actions.php" class="inline-form">
    <input type="hidden" name="action" value="extend_deadline">
    <input type="hidden" name="content_id" value="<?= $task['id'] ?>">

    <label>Deadline</label>
    <input type="datetime-local"
           name="deadline"
           value="<?= $task['deadline'] ? date('Y-m-d\TH:i', strtotime($task['deadline'])) : '' ?>">

    <button class="btn btn-outline">Update</button>
</form>

        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <div style="margin-top:12px">
    <?php if ($page>1): ?><a class="btn-outline" href="?page=<?=$page-1?>&q=<?=urlencode($q)?>">Previous</a><?php endif; ?>
    <?php if ($page<$pages): ?><a class="btn-outline" href="?page=<?=$page+1?>&q=<?=urlencode($q)?>">Next</a><?php endif; ?>
    <span class="muted"> Page <?=$page?> of <?=$pages?></span>
  </div>
</main>
</body>
</html>
