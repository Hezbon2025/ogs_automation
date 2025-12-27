<?php
// public/password_reset.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/csrf.php';

$err = $success = '';
$token = $_GET['token'] ?? ($_POST['token'] ?? '');
$valid = false;
$user = null;

if ($token) {
    // fetch token
    $stmt = $pdo->prepare("SELECT pr.id, pr.user_id, pr.expires_at, pr.used, u.full_name, u.gov_email FROM password_resets pr
                           JOIN users u ON u.id = pr.user_id
                           WHERE pr.token = :t LIMIT 1");
    $stmt->execute(['t'=>$token]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        if ($row['used']) $err = "This reset link has already been used.";
        elseif (new DateTime($row['expires_at']) < new DateTime()) $err = "This reset link has expired.";
        else { $valid = true; $user = $row; }
    } else {
        $err = "Invalid reset token.";
    }
} else {
    $err = "No token provided.";
}

// handle POST (set new password)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid) {
    if (!csrf_check($_POST['_csrf'] ?? '')) { $err = "Invalid CSRF token."; $valid = false; }
    else {
        $pw = $_POST['password'] ?? '';
        $pw2 = $_POST['password2'] ?? '';
        if ($pw !== $pw2) $err = "Passwords do not match.";
        elseif (strlen($pw) < 8) $err = "Password too short (minimum 8 characters).";
        else {
            // update user's password and mark token used
            $hash = password_hash($pw, PASSWORD_DEFAULT);
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE users SET password_hash = :h, must_change_password = 0 WHERE id = :id")
                ->execute(['h'=>$hash,'id'=>$user['user_id']]);
            $pdo->prepare("UPDATE password_resets SET used = 1 WHERE token = :t")
                ->execute(['t'=>$token]);
            // log
            $pdo->prepare("INSERT INTO access_logs (user_id, action, ip) VALUES (:uid, :action, :ip)")
                ->execute(['uid'=>$user['user_id'],'action'=>'password_reset_via_token','ip'=>$_SERVER['REMOTE_ADDR'] ?? 'unknown']);
            $pdo->commit();
            $success = "Password changed. You can now <a href='/index.php'>login</a>.";
            $valid = false;
        }
    }
}
?>
<!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Reset Password</title><link rel="stylesheet" href="style.css"></head>
<body>
<?php include __DIR__ . '/_navmini.php'; ?>
<main class="container">
  <h2>Reset Password</h2>
  <?php if ($err): ?><div class="alert"><?=$err?></div><?php endif; ?>
  <?php if ($success): ?><div class="success"><?=$success?></div><?php endif; ?>

  <?php if ($valid && $user): ?>
  <div class="muted">Resetting password for <?=htmlspecialchars($user['gov_email'])?></div>
  <form method="post">
    <input type="hidden" name="token" value="<?=htmlspecialchars($token)?>">
    <input type="hidden" name="_csrf" value="<?=htmlspecialchars(csrf_token())?>">
    <label>New password</label><input type="password" name="password" required>
    <label>Confirm password</label><input type="password" name="password2" required>
    <div class="muted">Use at least 8 characters. Follow your organization's password policy.</div>
    <button class="btn-primary" type="submit">Set new password</button>
  </form>
  <?php endif; ?>
</main>
</body></html>
