<?php
// public/records_manager.php
require_once __DIR__ . '/../helpers/auth.php';
require_role(['records_manager','ict']);
require_once __DIR__ . '/../config/db.php';

$stmt = $pdo->query("SELECT id,title,type,file_path,author_id,department,version,created_at FROM content ORDER BY created_at DESC LIMIT 100");
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Records Manager</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <?php include __DIR__ . '/_navmini.php'; ?>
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


  <main class="container">
    <h2>Records & Archive</h2>
    <p class="muted">As Records Manager you can view metadata, restore versions and flag items for archive/disposal.</p>

    <table class="records-table">
      <thead><tr>
        <th>#</th><th>Title</th><th>Type</th><th>Department</th><th>Version</th><th>File</th><th>Uploaded</th>
      </tr></thead>
      <tbody>
        <?php foreach($items as $r): ?>
        <tr>
          <td><?=htmlspecialchars($r['id'])?></td>
          <td><?=htmlspecialchars($r['title'])?></td>
          <td><?=htmlspecialchars($r['type'])?></td>
          <td><?=htmlspecialchars($r['department'])?></td>
          <td><?=htmlspecialchars($r['version'])?></td>
          <td><?php if ($r['file_path']): ?><a href="/uploads/<?=urlencode($r['file_path'])?>" target="_blank">Download</a><?php else: ?>—<?php endif; ?></td>
          <td><?=htmlspecialchars($r['created_at'])?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </main>

</body>
</html>
