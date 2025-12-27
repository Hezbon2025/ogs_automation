<?php
// public/_navmini.php
if (session_status() === PHP_SESSION_NONE) session_start();
$user = $_SESSION['user'] ?? null;
?>
<nav class="nav">
  <div class="brand">
    <img src="/photos/OGS_Logo.png" alt="OGS" class="logo-sm"> OGS Admin
  </div>
  <ul class="nav-links">
    <li><a href="/dashboard.php">Dashboard</a></li>
    <li><a href="/admin_users.php">Users</a></li>
    <li><a href="/admin_logs.php">Access Logs</a></li>
    <li><a href="/admin_settings.php">System Settings</a></li>
    <li><a href="/logout.php">Logout <?= $user ? '('.htmlspecialchars($user['full_name']).')' : '' ?></a></li>
  </ul>
</nav>
