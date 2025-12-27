<?php
// public/admin_actions.php
require_once __DIR__ . '/../helpers/auth.php';
require_role(['ict']);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/csrf.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /admin_users.php'); exit;
}
if (!csrf_check($_POST['_csrf'] ?? '')) {
    $_SESSION['admin_msg_err'] = "CSRF validation failed.";
    header('Location: /admin_users.php'); exit;
}

$action = $_POST['action'] ?? '';
$id = intval($_POST['id'] ?? 0);

if (!$id) {
    $_SESSION['admin_msg_err'] = "Invalid user id.";
    header('Location: /admin_users.php'); exit;
}

switch ($action) {
    case 'reset_password':
        $temp_password = "Reset@" . rand(10000,99999);
        $hash = password_hash($temp_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password_hash = :h, must_change_password = 1 WHERE id = :id");
        $stmt->execute(['h'=>$hash,'id'=>$id]);
        // log
        $pdo->prepare("INSERT INTO access_logs (user_id, action, ip) VALUES (:uid, :action, :ip)")
            ->execute(['uid'=>$_SESSION['user']['id'],'action'=>"reset_password_for_{$id}", 'ip'=>$_SERVER['REMOTE_ADDR'] ?? 'unknown']);
        $_SESSION['admin_msg_success'] = "Password reset. Temporary password: $temp_password (share securely).";
        break;

    case 'toggle_active':
        // Proper deactivate / reactivate using 'active' column
        $u = $pdo->prepare("SELECT active FROM users WHERE id = :id LIMIT 1");
        $u->execute(['id'=>$id]);
        $r = $u->fetch(PDO::FETCH_ASSOC);
        if ($r !== false) {
            $new = $r['active'] ? 0 : 1;
            $pdo->prepare("UPDATE users SET active = :a WHERE id = :id")->execute(['a'=>$new,'id'=>$id]);
            $msg = $new ? "User reactivated." : "User deactivated.";
            $_SESSION['admin_msg_success'] = $msg;
            $pdo->prepare("INSERT INTO access_logs (user_id, action, ip) VALUES (:uid, :action, :ip)")
                ->execute(['uid'=>$_SESSION['user']['id'],'action'=>"toggle_active_{$id}_to_{$new}", 'ip'=>$_SERVER['REMOTE_ADDR'] ?? 'unknown']);
        } else {
            $_SESSION['admin_msg_err'] = "User not found.";
        }
        break;

    default:
        $_SESSION['admin_msg_err'] = "Unknown action.";
}

header('Location: /admin_users.php');
exit;
