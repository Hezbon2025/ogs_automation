<?php
// public/records_all.php
require_once __DIR__ . '/../auth.php';
require_role(['records_manager']);
require_once __DIR__ . '/../db.php';

$page = max(1,intval($_GET['page'] ?? 1)); $per=30; $offset=($page-1)*$per;
$q = trim($_GET['q'] ?? '');

$where = "1=1"; $params=[];
if ($q!=='') { $where .= " AND (title LIKE :q OR department LIKE :q OR type LIKE :q)"; $params[':q']="%$q%"; }

$totalStmt = $pdo->prepare("SELECT COUNT(*) FROM content WHERE $where");
$totalStmt->execute($params); $total = (int)$totalStmt->fetchColumn();
$pages = max(1,ceil($total/$per));

$stmt = $pdo->prepare("SELECT id,title,type,status,department,version,file_path,created_at FROM content WHERE $where ORDER BY created_at DESC LIMIT :lim OFFSET :off");
foreach($params as $k=>$v) $stmt->bindValue($k,$v);
$stmt->bindValue(':lim',$per,PDO::PARAM_INT); $stmt->bindValue(':off',$offset,PDO::PARAM_INT);
$stmt->execute(); $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Records Manager</title><link rel="stylesheet" href="/style.css"></head>
<body>
<?php include __DIR__ . '/_navmini.php'; ?>
<main class="container">
  <h2>Records & Archive</h2>
  <form method="get" style="margin-bottom:12px;display:flex;gap:10px">
    <input name="q" placeholder="Search title, dept or type" value="<?=htmlspecialchars($q)?>">
    <button class="btn-outline">Search</button>
    <a class="btn-outline" href="/records_all.php">Clear</a>
  </form>

  <table class="records-table">
    <thead><tr><th>#</th><th>Title</th><th>Type</th><th>Dept</th><th>Version</th><th>File</th><th>Created</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach($items as $r): ?>
      <tr>
        <td><?=htmlspecialchars($r['id'])?></td>
        <td><?=htmlspecialchars($r['title'])?></td>
        <td><?=htmlspecialchars($r['type'])?></td>
        <td><?=htmlspecialchars($r['department'])?></td>
        <td><?=htmlspecialchars($r['version'])?></td>
        <td><?php if ($r['file_path']): ?><a target="_blank" href="/uploads/<?=urlencode($r['file_path'])?>">Download</a><?php else: ?>—<?php endif;?></td>
        <td><?=htmlspecialchars($r['created_at'])?></td>
        <td>
          <a class="btn-outline" href="/repository.php?id=<?=urlencode($r['id'])?>">View</a>
          <a class="btn-outline" href="/records_history.php?id=<?=urlencode($r['id'])?>">History</a>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <div style="margin-top:10px">
    <?php if ($page>1): ?><a class="btn-outline" href="?q=<?=urlencode($q)?>&page=<?=$page-1?>">Previous</a><?php endif; ?>
    <?php if ($page<$pages): ?><a class="btn-outline" href="?q=<?=urlencode($q)?>&page=<?=$page+1?>">Next</a><?php endif; ?>
    <span class="muted"> Page <?=$page?> of <?=$pages?></span>
  </div>
</main>
</body></html>
