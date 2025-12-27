<?php
// public/admin_logs.php
require_once __DIR__ . '/../helpers/auth.php';
require_role(['ict']);
require_once __DIR__ . '/../config/db.php';

$page = max(1, intval($_GET['page'] ?? 1));
$per = 30;
$offset = ($page - 1) * $per;

$totalStmt = $pdo->query("SELECT COUNT(*) FROM access_logs");
$total = (int)$totalStmt->fetchColumn();

$stmt = $pdo->prepare("SELECT a.id, a.user_id, a.action, a.ip, a.created_at, u.full_name, u.gov_email
                      FROM access_logs a
                      LEFT JOIN users u ON u.id = a.user_id
                      ORDER BY a.created_at DESC
                      LIMIT :lim OFFSET :off");
$stmt->bindValue(':lim', $per, PDO::PARAM_INT);
$stmt->bindValue(':off', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pages = ceil($total / $per);
?>
<!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Access Logs</title><link rel="stylesheet" href="/style.css"></head>
<body>
<?php include __DIR__ . '/_navmini.php'; ?>
<main class="container">
  <h2>Access Logs</h2>
  <p class="muted">Recent login and admin actions. Useful for audits.</p>

  <table class="records-table">
    <thead><tr><th>#</th><th>User</th><th>Email</th><th>Action</th><th>IP</th><th>When</th></tr></thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
      <tr>
        <td><?=htmlspecialchars($r['id'])?></td>
        <td><?=htmlspecialchars($r['full_name'] ?? '—')?></td>
        <td><?=htmlspecialchars($r['gov_email'] ?? '—')?></td>
        <td><?=htmlspecialchars($r['action'])?></td>
        <td><?=htmlspecialchars($r['ip'])?></td>
        <td><?=htmlspecialchars($r['created_at'])?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <div style="margin-top:12px">
    <?php if ($page > 1): ?><a href="?page=<?=$page-1?>" class="btn-outline">Previous</a><?php endif; ?>
    <?php if ($page < $pages): ?><a href="?page=<?=$page+1?>" class="btn-outline">Next</a><?php endif; ?>
    <span class="muted"> Page <?=$page?> of <?=$pages?> </span>
  </div>
</main>
</body>
</html>
