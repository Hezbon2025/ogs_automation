<?php
// public/upload.php
require_once __DIR__ . '/../auth.php';
require_login();
$user = current_user();
// Allowed roles to upload
if (!in_array($user['role'], ['writer','script_writer','dept_admin','editor','ict'])) {
    http_response_code(403); echo "Forbidden"; exit;
}
require_once __DIR__ . '/../db.php';

$err = $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $type = $_POST['type'] ?? 'press_release';
    $body = $_POST['body'] ?? '';
    $department = $user['department'];
    // file
    if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        $u = $_FILES['file'];
        $ext = pathinfo($u['name'], PATHINFO_EXTENSION);
        $allowed = ['pdf','docx','doc','pptx','png','jpg','jpeg','mp4','mp3'];
        if (!in_array(strtolower($ext), $allowed)) {
            $err = 'Unsupported file type.';
        } else {
            $dir = __DIR__ . '/../uploads';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $filename = time() . '_' . preg_replace('/[^a-z0-9_\-\.]/i','_', $u['name']);
            $dest = $dir . '/' . $filename;
            move_uploaded_file($u['tmp_name'], $dest);
            // insert content record
            $stmt = $pdo->prepare("INSERT INTO content (title, body, type, file_path, author_id, department, status, version, metadata) VALUES
                (:title,:body,:type,:file,:author,:dept,'draft',1, :meta)");
            $meta = json_encode(['original_filename'=>$u['name'],'uploaded_by'=>$user['id'] ?? null]);
            $stmt->execute([
                'title'=>$title,
                'body'=>$body,
                'type'=>$type,
                'file'=>$filename,
                'author'=>$user['id'] ?? null,
                'dept'=>$department,
                'meta'=>$meta
            ]);
            $success = 'Uploaded and saved as draft.';
        }
    } else {
        $err = 'Please choose a file to upload.';
    }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Upload Content</title>
  <link rel="stylesheet" href="/style.css">
</head>
<body>
  <?php include __DIR__ . '/_navmini.php'; /* small nav file pointer - or include the same nav as dashboard */ ?>

  <main class="container">
    <h2>Upload Content / Media</h2>
    <?php if ($err): ?><div class="alert"><?=$err?></div><?php endif; ?>
    <?php if ($success): ?><div class="success"><?=$success?></div><?php endif; ?>

    <form method="post" enctype="multipart/form-data">
      <label>Title</label>
      <input name="title" required>
      <label>Type</label>
      <select name="type">
        <option value="press_release">Press Release</option>
        <option value="speech">Speech</option>
        <option value="media_asset">Media Asset</option>
        <option value="report">Report</option>
      </select>
      <label>Body / Notes</label>
      <textarea name="body" rows="6"></textarea>
      <label>File</label>
      <input type="file" name="file" accept=".pdf,.doc,.docx,.pptx,.png,.jpg,.jpeg,.mp4,.mp3">
      <div class="muted">Uploaded file will be stored in an 'uploads' folder. Records Manager and Editor will receive a notification in the workflow.</div>
      <button class="btn-primary" type="submit">Upload</button>
    </form>
  </main>

  <script src="/app.js"></script>
</body>
</html>
