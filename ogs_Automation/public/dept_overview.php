<?php
// public/dept_overview.php
require_once __DIR__ . '/../helpers/auth.php';
require_login();
$user = current_user();
require_once __DIR__ . '/../config/db.php';

// counts for department
$dept = $user['department'];
$countsStmt = $pdo->prepare("SELECT status, COUNT(*) as cnt FROM content WHERE department = :dept GROUP BY status");
$countsStmt->execute(['dept'=>$dept]);
$counts = $countsStmt->fetchAll(PDO::FETCH_KEY_PAIR);

// latest items
$latestStmt = $pdo->prepare("SELECT id,title,status,author_id,created_at FROM content WHERE department = :dept ORDER BY created_at DESC LIMIT 12");
$latestStmt->execute(['dept'=>$dept]);
$latest = $latestStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Department Overview</title><link rel="stylesheet" href="style.css"></head>
<body>
<?php include __DIR__ . '/_navmini.php'; ?>
<main class="container">
  <h2>Department Dashboard — <?=htmlspecialchars($dept)?></h2>
  <p class="muted">Quick stats and recent items for your department.</p>

  <div class="grid" style="margin-top:12px">
    <div class="card">
      <h3>Totals</h3>
      <p>Drafts: <?= intval($counts['draft'] ?? 0) ?></p>
      <p>With Editor: <?= intval($counts['with_editor'] ?? 0) ?></p>
      <p>Editor Changes: <?= intval($counts['editor_changes'] ?? 0) ?></p>
      <p>With Spokesperson: <?= intval($counts['with_spokesperson'] ?? 0) ?></p>
      <p>Approved: <?= intval($counts['approved'] ?? 0) ?> / Published: <?= intval($counts['published'] ?? 0) ?></p>
      <a class="btn-outline" href="/repository.php">Open Repository</a>
    </div>

    <div class="card" style="grid-column: span 2;">
      <h3>Latest content</h3>
      <table class="records-table">
        <thead><tr><th>Title</th><th>Status</th><th>Date</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach($latest as $item): ?>
            <tr>
              <td><?=htmlspecialchars($item['title'])?></td>
              <td><?=htmlspecialchars($item['status'])?></td>
              <td><?=htmlspecialchars($item['created_at'])?></td>
              <td><a class="btn-outline" href="/repository.php?id=<?=urlencode($item['id'])?>">Open</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

</main>
</body>
</html>
