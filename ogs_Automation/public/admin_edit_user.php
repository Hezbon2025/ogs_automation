<?php
// public/admin_edit_user.php
require_once __DIR__ . '/../helpers/auth.php';
require_role(['ict']);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/csrf.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) { header('Location: /admin_users.php'); exit; }

$stmt = $pdo->prepare("SELECT id, full_name, gov_email, id_number, job_title, department, role, phone, must_change_password FROM users WHERE id = :id LIMIT 1");
$stmt->execute(['id'=>$id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) { header('Location: /admin_users.php'); exit; }

$err = $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['_csrf'] ?? '')) { $err = "Invalid CSRF token."; }
    else {
        $full_name = trim($_POST['full_name'] ?? '');
        $job_title = trim($_POST['job_title'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $department = trim($_POST['department'] ?? '');
        $role = trim($_POST['role'] ?? '');

        if (!$full_name || !$department || !$role) { $err = "Required fields missing."; }
        else {
            $stmt = $pdo->prepare("UPDATE users SET full_name=:full, job_title=:job, phone=:phone, department=:dept, role=:role WHERE id=:id");
            $stmt->execute(['full'=>$full_name,'job'=>$job_title,'phone'=>$phone,'dept'=>$department,'role'=>$role,'id'=>$id]);
            $success = "User updated.";
            // refresh user
            $stmt = $pdo->prepare("SELECT id, full_name, gov_email, id_number, job_title, department, role, phone, must_change_password FROM users WHERE id = :id LIMIT 1");
            $stmt->execute(['id'=>$id]); $user = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    }
}
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Edit User</title><link rel="stylesheet" href="/style.css"></head>
<body>
<?php include __DIR__ . '/_navmini.php'; ?>
<main class="container">
  <h2>Edit User — <?=htmlspecialchars($user['full_name'])?></h2>
  <?php if ($err): ?><div class="alert"><?=$err?></div><?php endif; ?>
  <?php if ($success): ?><div class="success"><?=$success?></div><?php endif; ?>

  <form method="post">
    <input type="hidden" name="_csrf" value="<?=htmlspecialchars(csrf_token())?>">
    <label>Full name</label><input name="full_name" value="<?=htmlspecialchars($user['full_name'])?>" required>
    <label>Job title</label><input name="job_title" value="<?=htmlspecialchars($user['job_title'])?>">
    <label>Phone</label><input name="phone" value="<?=htmlspecialchars($user['phone'])?>">
    <label>Department</label>
    <select name="department" required>
      <option <?= $user['department']==='Media'?'selected':'' ?>>Media</option>
      <option <?= $user['department']==='Research'?'selected':'' ?>>Research</option>
      <option <?= $user['department']==='Digital & Social Media'?'selected':'' ?>>Digital & Social Media</option>
      <option <?= $user['department']==='Public Communications'?'selected':'' ?>>Public Communications</option>
      <option <?= $user['department']==='Records'?'selected':'' ?>>Records</option>
      <option <?= $user['department']==='Administration'?'selected':'' ?>>Administration</option>
    </select>

    <label>Role</label>
    <select name="role" required>
      <option value="writer" <?= $user['role']==='writer'?'selected':'' ?>>Writer</option>
      <option value="script_writer" <?= $user['role']==='script_writer'?'selected':'' ?>>Script Writer</option>
      <option value="editor" <?= $user['role']==='editor'?'selected':'' ?>>Editor</option>
      <option value="dept_admin" <?= $user['role']==='dept_admin'?'selected':'' ?>>Department Admin</option>
      <option value="records_manager" <?= $user['role']==='records_manager'?'selected':'' ?>>Records Manager</option>
      <option value="spokesperson" <?= $user['role']==='spokesperson'?'selected':'' ?>>Spokesperson</option>
      <option value="ict" <?= $user['role']==='ict'?'selected':'' ?>>ICT Officer</option>
    </select>

    <div style="margin-top:12px">
      <button class="btn-primary" type="submit">Save changes</button>
      <a class="btn-outline" href="/admin_users.php">Back</a>
    </div>
  </form>
</main>
</body>
</html>
