<?php
// public/admin_users.php
require_once __DIR__ . '/../helpers/auth.php';
require_role(['ict']);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/csrf.php';

$err = $success = '';

// Create user handling (same as before)...
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    if (!csrf_check($_POST['_csrf'] ?? '')) { $err = "Invalid CSRF token."; }
    else {
        $full_name   = trim($_POST['full_name'] ?? '');
        $email       = trim($_POST['gov_email'] ?? '');
        $id_no       = trim($_POST['id_number'] ?? '');
        $job_title   = trim($_POST['job_title'] ?? '');
        $department  = trim($_POST['department'] ?? '');
        $role        = trim($_POST['role'] ?? '');
        $phone       = trim($_POST['phone'] ?? '');

        if (!$full_name || !$email || !$id_no || !$department || !$role) {
            $err = "All required fields must be filled.";
        } else {
            // ensure unique email
            $s = $pdo->prepare("SELECT id FROM users WHERE gov_email = :email LIMIT 1");
            $s->execute(['email'=>$email]);
            if ($s->fetch()) { $err = "A user with that email already exists."; }
            else {
                $temp_password = "Temp@" . rand(10000,99999);
                $hash = password_hash($temp_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users 
                    (full_name, gov_email, id_number, job_title, department, role, phone, password_hash, must_change_password, active)
                    VALUES (:full, :email, :idno, :job, :dept, :role, :phone, :pass, 1, 1)");
                try {
                    $stmt->execute([
                        'full'  => $full_name,
                        'email' => $email,
                        'idno'  => $id_no,
                        'job'   => $job_title,
                        'dept'  => $department,
                        'role'  => $role,
                        'phone' => $phone,
                        'pass'  => $hash
                    ]);
                    $success = "User created. Temporary password: <strong>$temp_password</strong> (Share securely).";
                } catch (Exception $e) {
                    $err = "Error creating user: " . htmlspecialchars($e->getMessage());
                }
            }
        }
    }
}

// --- Pagination & Search ---
$q = trim($_GET['q'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$per = 20;
$offset = ($page - 1) * $per;

$where = "1=1";
$params = [];

if ($q !== '') {
    $where = "(full_name LIKE :q OR gov_email LIKE :q OR role LIKE :q OR department LIKE :q)";
    $params['q'] = "%$q%";
}

// total
$totalStmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE $where");
$totalStmt->execute($params);
$total = (int)$totalStmt->fetchColumn();
$pages = max(1, ceil($total / $per));

// fetch page
$stmt = $pdo->prepare("SELECT id, full_name, gov_email, id_number, role, department, must_change_password, active, created_at, phone
                       FROM users WHERE $where ORDER BY created_at DESC LIMIT :lim OFFSET :off");
foreach ($params as $k=>$v) { /* noop: will bind later */ }
$stmt->bindValue(':lim', $per, PDO::PARAM_INT);
$stmt->bindValue(':off', $offset, PDO::PARAM_INT);
if ($q !== '') $stmt->bindValue(':q', "%$q%");
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!doctype html>
<html>
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>ICT — User Management</title>
<link rel="stylesheet" href="/style.css">
</head>
<body>
<?php include __DIR__ . '/_navmini.php'; ?>

<main class="container">
  <h2>ICT — User Management</h2>
  <p class="muted">Create, edit, reset passwords and activate/deactivate user accounts.</p>

  <?php if ($err): ?><div class="alert"><?=$err?></div><?php endif; ?>
  <?php if ($success): ?><div class="success"><?=$success?></div><?php endif; ?>
  <?php
    if (!empty($_SESSION['admin_msg_err'])) { echo '<div class="alert">'.htmlspecialchars($_SESSION['admin_msg_err']).'</div>'; unset($_SESSION['admin_msg_err']); }
    if (!empty($_SESSION['admin_msg_success'])) { echo '<div class="success">'.$_SESSION['admin_msg_success'].'</div>'; unset($_SESSION['admin_msg_success']); }
  ?>

  <section class="card">
    <h3>Create New User</h3>
    <form method="post" autocomplete="off">
      <input type="hidden" name="action" value="create">
      <input type="hidden" name="_csrf" value="<?=htmlspecialchars(csrf_token())?>">
      <label>Full Name *</label><input name="full_name" required>
      <label>Government Email *</label><input type="email" name="gov_email" required placeholder="name@government.go.ke">
      <label>ID Number *</label><input name="id_number" required>
      <label>Job Title</label><input name="job_title">
      <label>Phone</label><input name="phone">
      <label>Department *</label>
      <select name="department" required>
        <option value="">-- Select Department --</option>
        <option>Media</option><option>Research</option><option>Digital & Social Media</option>
        <option>Public Communications</option><option>Records</option><option>Administration</option>
      </select>
      <label>User Role *</label>
      <select name="role" required>
        <option value="">-- Select Role --</option>
        <option value="writer">Writer</option><option value="script_writer">Script Writer</option>
        <option value="editor">Editor</option><option value="dept_admin">Department Admin</option>
        <option value="records_manager">Records Manager</option><option value="spokesperson">Spokesperson</option>
        <option value="ict">ICT Officer</option>
      </select>
      <button class="btn-primary">Create User</button>
    </form>
  </section>

  <section style="margin-top:18px">
    <h3>Existing Users</h3>

    <form method="get" style="margin-bottom:12px;display:flex;gap:8px;align-items:center">
      <input name="q" placeholder="Search name, email, role or department" value="<?=htmlspecialchars($q)?>">
      <button class="btn-outline" type="submit">Search</button>
      <a class="btn-outline" href="/admin_users.php">Clear</a>
    </form>

    <table class="records-table">
      <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Dept</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($users as $u): ?>
        <tr>
          <td><?=htmlspecialchars($u['full_name'])?></td>
          <td><?=htmlspecialchars($u['gov_email'])?></td>
          <td><?=htmlspecialchars($u['phone'])?></td>
          <td><?=htmlspecialchars($u['role'])?></td>
          <td><?=htmlspecialchars($u['department'])?></td>
          <td>
            <?php
              if (!$u['active']) echo '<span style="color:#b00"><strong>Deactivated</strong></span>';
              elseif ($u['must_change_password']) echo '<strong>Must change password</strong>';
              else echo 'Active';
            ?>
          </td>
          <td><?=htmlspecialchars($u['created_at'])?></td>
          <td>
            <a class="btn-outline" href="/admin_edit_user.php?id=<?=urlencode($u['id'])?>">Edit</a>

            <form method="post" action="/admin_actions.php" style="display:inline">
              <input type="hidden" name="_csrf" value="<?=htmlspecialchars(csrf_token())?>">
              <input type="hidden" name="id" value="<?=htmlspecialchars($u['id'])?>">
              <input type="hidden" name="action" value="reset_password">
              <button class="btn-outline" type="submit">Reset PW</button>
            </form>

            <form method="post" action="/admin_actions.php" style="display:inline">
              <input type="hidden" name="_csrf" value="<?=htmlspecialchars(csrf_token())?>">
              <input type="hidden" name="id" value="<?=htmlspecialchars($u['id'])?>">
              <input type="hidden" name="action" value="toggle_active">
              <button class="btn-outline" type="submit">
                <?= $u['active'] ? 'Deactivate' : 'Reactivate' ?>
              </button>
            </form>

            <a class="btn-outline" href="/password_reset_request.php?email=<?=urlencode($u['gov_email'])?>">Send reset link</a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <div style="margin-top:12px">
      <?php if ($page > 1): ?>
        <a class="btn-outline" href="?q=<?=urlencode($q)?>&page=<?=$page-1?>">Previous</a>
      <?php endif; ?>
      <?php if ($page < $pages): ?>
        <a class="btn-outline" href="?q=<?=urlencode($q)?>&page=<?=$page+1?>">Next</a>
      <?php endif; ?>
      <span class="muted"> Page <?=$page?> of <?=$pages?> — <?=$total?> users</span>
    </div>
  </section>
</main>
</body>
</html>
