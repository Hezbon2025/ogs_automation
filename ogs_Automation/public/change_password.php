<?php
require_once __DIR__ . '/../helpers/auth.php';
require_login();
require_once __DIR__ . '/../config/db.php';
$user = current_user();

$err = $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pw = $_POST['password'] ?? '';
    $pw2 = $_POST['password2'] ?? '';
    if ($pw !== $pw2) $err = "Passwords don't match.";
    elseif (strlen($pw) < 8) $err = "Password too short.";
    else {
        $hash = password_hash($pw, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password_hash = :h, must_change_password = 0 WHERE id = :id");
        $stmt->execute(['h'=>$hash,'id'=>$user['id']]);
        // update session flag
        $_SESSION['user']['must_change_password'] = false;
        $success = "Password changed successfully.";
    }
}
?>
<!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Change Password</title><link rel="stylesheet" href="/style.css"></head>
<body>
  <?php include __DIR__ . '/_navmini.php'; ?>
  <main class="container">
    <h2>Change Temporary Password</h2>
    <?php if ($err): ?><div class="alert"><?=$err?></div><?php endif; ?>
    <?php if ($success): ?><div class="success"><?=$success?></div><?php endif; ?>
    <form method="post">
      <label>New password</label>
      <input type="password" name="password" required>
      <label>Confirm password</label>
      <input type="password" name="password2" required>
      <button class="btn-primary">Change password</button>
    </form>
  </main>
</body></html>
