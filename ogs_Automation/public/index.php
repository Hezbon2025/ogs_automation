<?php
// public/index.php
require_once __DIR__ . '/../helpers/auth.php';

// If already logged in, redirect to dashboard
if (!empty($_SESSION['user'])) {
    header('Location: /dashboard.php');
    exit;
}

$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (filter_var($email, FILTER_VALIDATE_EMAIL) && $password) {
        require_once __DIR__ . '/../config/db.php';

        $res = login_user($pdo, $email, $password);

        if ($res === true) {
            header('Location: /dashboard.php');
            exit;

        } elseif ($res === 'inactive') {
            $err = 'Your account has been deactivated. Contact ICT for assistance.';

        } else {
            $err = 'Invalid credentials. Please try again.';
        }

    } else {
        $err = 'Please enter a valid government email and password.';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>OGS Automation — Login</title>
  <link rel="stylesheet" href="style.css">
</head>

<body class="login-body">
  <header class="topbar">
    <img src="/photos/OGS_Logo.png" alt="OGS Logo" class="logo">
    <div class="title">
      <h1>Office of the Government Spokesperson</h1>
      <small>OGS Integrated Automation System</small>
    </div>
    <img src="/photos/flag.png" alt="Flag" class="flag">
  </header>

  <main class="login-card">
    <h2>Sign in</h2>

    <?php if ($err): ?>
      <div class="alert"><?= htmlspecialchars($err) ?></div>
    <?php endif; ?>

    <form method="post" novalidate>
      <label>Official Government Email</label>
      <input type="email" name="email" placeholder="name@government.go.ke" required>

      <label>Password</label>
      <input type="password" name="password" placeholder="••••••••" required>

      <div class="hint">
        Use your OGS system credentials.  
        Accounts are created and managed by ICT.
      </div>

      <button class="btn-primary" type="submit">Login</button>
    </form>

    <footer class="login-footer">
      <small>
        Forgotten your password? <a href="/password_reset_request.php">Reset here</a>
      </small>
    </footer>
  </main>

  <script src="/assets/js/app.js"></script>
</body>
</html>
