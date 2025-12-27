<?php
// public/spk_approved.php
require_once __DIR__ . '/../helpers/auth.php';
require_role(['spokesperson']);
require_once __DIR__ . '/../config/db.php';

$page = max(1,intval($_GET['page'] ?? 1)); $per=20; $offset=($page-1)*$per;
$stmt = $pdo->prepare("SELECT id,title,status,department,author_id,created_at FROM content WHERE status IN ('approved','published') ORDER BY created_at DESC LIMIT :lim OFFSET :off");
$stmt->bindValue(':lim',$per,PDO::PARAM_INT); $stmt->bindValue(':off',$offset,PDO::PARAM_INT); $stmt->execute();
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Approved Content</title><link rel="stylesheet" href="style.css"></head>
<body>
<?php include __DIR__ . '/_navmini.php'; ?>
<main class="container">
  <h2>Approved / Published</h2>
  <table class="records-table">
    <thead><tr><th>Title</th><th>Status</th><th>Dept</th><th>Date</th><th>Action</th></tr></thead>
    <tbody>
      <?php foreach($items as $it): ?>
      <tr>
        <td><?=htmlspecialchars($it['title'])?></td>
        <td><?=htmlspecialchars($it['status'])?></td>
        <td><?=htmlspecialchars($it['department'])?></td>
        <td><?=htmlspecialchars($it['created_at'])?></td>
        <td><a class="btn-outline" href="/repository.php?id=<?=urlencode($it['id'])?>">View</a></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</main>
</body></html>
