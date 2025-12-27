<?php
// public/spk_pending.php
require_once __DIR__ . '/../helpers/auth.php';
require_role(['spokesperson']);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/csrf.php';

$page = max(1,intval($_GET['page'] ?? 1)); $per=20; $offset=($page-1)*$per;
$q = trim($_GET['q'] ?? '');

$where = "status IN ('with_spokesperson','approved_by_editor')";
$params=[];
if ($q!=='') { $where .= " AND (title LIKE :q OR department LIKE :q)"; $params[':q']="%$q%"; }

$totalStmt = $pdo->prepare("SELECT COUNT(*) FROM content WHERE $where");
$totalStmt->execute($params); $total=(int)$totalStmt->fetchColumn();
$pages = max(1,ceil($total/$per));

$stmt = $pdo->prepare("SELECT c.id,c.title,c.status,c.department,c.author_id,c.created_at,u.full_name AS author
                       FROM content c LEFT JOIN users u ON u.id = c.author_id
                       WHERE $where ORDER BY created_at ASC LIMIT :lim OFFSET :off");
foreach($params as $k=>$v) $stmt->bindValue($k,$v);
$stmt->bindValue(':lim',$per,PDO::PARAM_INT); $stmt->bindValue(':off',$offset,PDO::PARAM_INT);
$stmt->execute(); $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Spokesperson Approvals</title><link rel="stylesheet" href="style.css"></head>
<body>
<?php include __DIR__ . '/_navmini.php'; ?>
<main class="container">
  <h2>Pending Approvals</h2>
  <form method="get" style="margin-bottom:12px;display:flex;gap:8px">
    <input name="q" placeholder="Search title or department" value="<?=htmlspecialchars($q)?>">
    <button class="btn-outline" type="submit">Search</button>
    <a class="btn-outline" href="/spk_pending.php">Clear</a>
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
            <input type="hidden" name="action" value="spokesperson_approve">
            <button class="btn-primary" type="submit">Approve</button>
          </form>

          <form method="post" action="/content_actions.php" style="display:inline">
            <input type="hidden" name="_csrf" value="<?=htmlspecialchars(csrf_token())?>">
            <input type="hidden" name="id" value="<?=htmlspecialchars($it['id'])?>">
            <input type="hidden" name="action" value="spokesperson_reject">
            <button class="btn-outline" type="submit">Reject</button>
          </form>

          <form method="post" action="/content_actions.php" style="display:inline">
            <input type="hidden" name="_csrf" value="<?=htmlspecialchars(csrf_token())?>">
            <input type="hidden" name="id" value="<?=htmlspecialchars($it['id'])?>">
            <input type="hidden" name="action" value="publish">
            <button class="btn-outline" type="submit">Publish</button>
          </form>
        </td>
      </tr>
      <?php endforeach;?>
    </tbody>
  </table>

  <div style="margin-top:12px">
    <?php if ($page>1): ?><a class="btn-outline" href="?page=<?=$page-1?>&q=<?=urlencode($q)?>">Previous</a><?php endif; ?>
    <?php if ($page<$pages): ?><a class="btn-outline" href="?page=<?=$page+1?>&q=<?=urlencode($q)?>">Next</a><?php endif; ?>
    <span class="muted"> Page <?=$page?> of <?=$pages?></span>
  </div>
</main>
</body></html>
