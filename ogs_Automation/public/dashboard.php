<?php
// public/dashboard.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/auth.php';
require_login();

$user = $_SESSION['user'];
$role = $user['role'];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>OGS Automation — Dashboard</title>
  <link rel="stylesheet" href="style.css">
</head>

<body>

<!-- ========================= HEADER ========================= -->
<header class="dashboard-header">
  <div class="header-left">
    <img src="/photos/OGS_Logo.png" class="header-logo" alt="OGS">
    <div class="header-text">
      <h1>Office of the Government Spokesperson</h1>
      <span>OGS Integrated Automation System</span>
    </div>
  </div>

  <div class="header-right">
    <img src="/photos/flag.png" class="header-flag" alt="Flag">
    <div class="user-info">
      <strong><?= htmlspecialchars($user['full_name']) ?></strong><br>
      <small><?= htmlspecialchars(ucwords(str_replace('_',' ', $user['role']))) ?></small>
    </div>

    <a href="/logout.php" class="logout-btn">Logout</a>
  </div>
</header>

<!-- ========================= MAIN NAV ========================= -->
<nav class="main-nav">
  <a href="/dashboard.php" class="active">Dashboard</a>

  <?php if (in_array($role, ['writer','script_writer'])): ?>
    <a href="/writer_new.php">Create Content</a>
    <a href="/writer_submissions.php">My Submissions</a>
    <a href="/calendar.php" class="card">
  <h3>📅 Calendar</h3>
  <p>View upcoming events and editorial deadlines.</p>
</a>

  <?php endif; ?>

  <?php if ($role === 'editor'): ?>
    <a href="/editor_queue.php">Editing Queue</a>
    <a href="/editor_approved.php">Approved Content</a>
  <?php endif; ?>

  <?php if ($role === 'dept_admin'): ?>
    <a href="/dept_overview.php">Department Dashboard</a>
  <?php endif; ?>

  <?php if ($role === 'records_manager'): ?>
    <a href="/records_all.php">Manage Records</a>
    <a href="/records_archive.php">Archive</a>
  <?php endif; ?>

  <?php if ($role === 'spokesperson'): ?>
    <a href="/spk_pending.php">Pending Briefs</a>
    <a href="/spk_approved.php">Final Approvals</a>
  <?php endif; ?>

  <?php if ($role === 'ict'): ?>
    <a href="/admin_users.php">User Management</a>
    <a href="/admin_logs.php">Access Logs</a>
    <a href="/admin_settings.php">System Settings</a>
  <?php endif; ?>
</nav>

<!-- ========================= MAIN CONTENT ========================= -->
<main class="dashboard-container">

  <h2>Welcome back, <?= htmlspecialchars($user['full_name']) ?>.</h2>
  <p class="subtext">Here is a quick overview of your tasks and system status.</p>

  <div class="grid">

    <!-- ----------------------- WRITER/EDITOR CARD ----------------------- -->
    <?php if (in_array($role, ['writer','script_writer','editor'])): ?>

    <section class="card">
      <h3>Content Workflow</h3>
      <p>This is your primary content creation and editing workspace.</p>
      <ul>
        <?php if (in_array($role, ['writer','script_writer'])): ?>
        <li><a href="/writer_new.php">✏️ Create new content</a></li>
        <li><a href="/writer_submissions.php">📄 View your submissions</a></li>
        <?php endif; ?>

        <?php if ($role === 'editor'): ?>
        <li><a href="/editor_queue.php">🔍 Review pending content</a></li>
        <li><a href="/editor_approved.php">✔ Approved materials</a></li>
        <?php endif; ?>

        <?php if (!empty($_GET['success'])): ?>
    <div class="alert alert-success">
        <?= htmlspecialchars($_GET['success']) ?>
    </div>
<?php endif; ?>

<?php if (!empty($_GET['error'])): ?>
    <div class="alert alert-error">
        <?= htmlspecialchars($_GET['error']) ?>
    </div>
<?php endif; ?>

      </ul>
    </section>
  
    <?php endif; ?>

    <!-- ----------------------- DEPT ADMIN CARD ----------------------- -->
    <?php if ($role === 'dept_admin'): ?>
    <section class="card">
      <h3>Department Overview</h3>
      <p>Monitor content activity within your department.</p>
      <ul>
        <li><a href="/dept_overview.php">📊 Department Dashboard</a></li>
      </ul>
    </section>
    <?php endif; ?>

    <!-- ----------------------- RECORDS MANAGER CARD ----------------------- -->
    <?php if ($role === 'records_manager'): ?>
    <section class="card">
      <h3>Records Management</h3>
      <p>Manage, secure, and archive official records.</p>
      <ul>
        <li><a href="/records_all.php">📁 All Records</a></li>
        <li><a href="/records_archive.php">📦 Archive</a></li>
      </ul>
    </section>
    <?php endif; ?>

    <!-- ----------------------- SPOKESPERSON CARD ----------------------- -->
    <?php if ($role === 'spokesperson'): ?>
    <section class="card">
      <h3>Spokesperson Briefing</h3>
      <p>Review and approve finalized communication content.</p>
      <ul>
        <li><a href="/spk_pending.php">🕓 Pending Briefs</a></li>
        <li><a href="/spk_approved.php">✔ Approved Briefs</a></li>
      </ul>
    </section>
    <?php endif; ?>

    <!-- ----------------------- ICT ADMIN CARD ----------------------- -->
    <?php if ($role === 'ict'): ?>
    <section class="card">
      <h3>System Administration</h3>
      <p>Manage system users, policies, and audit logs.</p>
      <ul>
        <li><a href="/admin_users.php">👥 User Management</a></li>
        <li><a href="/admin_logs.php">📜 Access Logs</a></li>
        <li><a href="/admin_settings.php">⚙ System Settings</a></li>
      </ul>
    </section>
    <?php endif; ?>

  </div>
</main>

</body>
</html>
