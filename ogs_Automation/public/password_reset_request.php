<?php
// public/password_reset_request.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/csrf.php';

$err = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['_csrf'] ?? '')) { $err = "Invalid CSRF token."; }
    else {
        $email = trim($_POST['email'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $err = "Enter a valid government email.";
        } else {
            $stmt = $pdo->prepare("SELECT id, full_name FROM users WHERE gov_email = :email LIMIT 1");
            $stmt->execute(['email'=>$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$user) {
                // avoid revealing existence
                $success = "If the email exists in the system, a password reset link will be sent.";
            } else {
                // generate token
                $token = bin2hex(random_bytes(32)); // 64 chars
                $expires = (new DateTime('+60 minutes'))->format('Y-m-d H:i:s');
                $pdo->prepare("INSERT INTO password_resets (user_id, token, expires_at) VALUES (:uid, :t, :exp)")
                    ->execute(['uid'=>$user['id'],'t'=>$token,'exp'=>$expires]);

                // build reset link
                $host = $_SERVER['HTTP_HOST'];
                $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                $link = $scheme . '://' . $host . '/password_reset.php?token=' . $token;

                // send email - adjust headers/smtp as required
                $subject = "OGS Password Reset Request";
                $message = "Hello {$user['full_name']},\n\nA password reset was requested for your OGS account. To reset your password click the link below (valid for 60 minutes):\n\n{$link}\n\nIf you did not request this, ignore this message or contact ICT.\n\n— OGS ICT";
                $headers = "From: no-reply@{$host}\r\nReply-To: no-reply@{$host}\r\n";

                // Use mail(); in production replace with authenticated SMTP (recommended)
                @mail($email, $subject, $message, $headers);

                $success = "If the email exists in the system, a password reset link will be sent.";
            }
        }
    }
}
?>
<!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Password Reset Request</title><link rel="stylesheet" href="style.css"></head>
<body>
<?php include __DIR__ . '/_navmini.php'; ?>
<main class="container">
  <h2>Request Password Reset</h2>
  <?php if ($err): ?><div class="alert"><?=$err?></div><?php endif; ?>
  <?php if ($success): ?><div class="success"><?=$success?></div><?php endif; ?>

  <form method="post">
    <input type="hidden" name="_csrf" value="<?=htmlspecialchars(csrf_token())?>">
    <label>Government Email</label>
    <input type="email" name="email" value="<?=htmlspecialchars($_GET['email'] ?? '')?>" required>
    <div class="muted">A secure reset link will be emailed if the account exists.</div>
    <button class="btn-primary" type="submit">Send Reset Link</button>
  </form>
</main>
</body></html>
