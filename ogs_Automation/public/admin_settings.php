<?php
// public/admin_settings.php
require_once __DIR__ . '/../helpers/auth.php';
require_role(['ict']);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/csrf.php';

$err = $success = '';

function get_setting($pdo,$k,$default='') {
    $s = $pdo->prepare("SELECT value FROM system_settings WHERE `key` = :k LIMIT 1");
    $s->execute(['k'=>$k]);
    $r = $s->fetchColumn();
    return $r ?? $default;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['_csrf'] ?? '')) { $err = "Invalid CSRF token."; }
    else {
        $min_len = intval($_POST['password_min_length'] ?? 8);
        $require_upper = isset($_POST['password_require_upper']) ? '1' : '0';
        $require_number = isset($_POST['password_require_number']) ? '1' : '0';
        $require_special = isset($_POST['password_require_special']) ? '1' : '0';
        $mfa = isset($_POST['mfa_enabled']) ? '1' : '0';
        $backup_cmd = trim($_POST['backup_command'] ?? '');
        $retention = intval($_POST['retention_months'] ?? 36);

        $pairs = [
            'password_min_length'=>$min_len,
            'password_require_upper'=>$require_upper,
            'password_require_number'=>$require_number,
            'password_require_special'=>$require_special,
            'mfa_enabled'=>$mfa,
            'backup_command'=>$backup_cmd,
            'retention_months'=>$retention
        ];
        $stmt = $pdo->prepare("INSERT INTO system_settings (`key`,`value`) VALUES (:k,:v) ON DUPLICATE KEY UPDATE value = :v2");
        foreach ($pairs as $k=>$v) {
            $stmt->execute(['k'=>$k,'v'=>$v,'v2'=>$v]);
        }
        $success = "Settings saved.";
        $pdo->prepare("INSERT INTO access_logs (user_id, action, ip) VALUES (:uid, :action, :ip)")
            ->execute(['uid'=>$_SESSION['user']['id'],'action'=>"update_system_settings", 'ip'=>$_SERVER['REMOTE_ADDR'] ?? 'unknown']);
    }
}

$settings = [
    'password_min_length'=>get_setting($pdo,'password_min_length','8'),
    'password_require_upper'=>get_setting($pdo,'password_require_upper','1'),
    'password_require_number'=>get_setting($pdo,'password_require_number','1'),
    'password_require_special'=>get_setting($pdo,'password_require_special','1'),
    'mfa_enabled'=>get_setting($pdo,'mfa_enabled','0'),
    'backup_command'=>get_setting($pdo,'backup_command',''),
    'retention_months'=>get_setting($pdo,'retention_months','36'),
];
?>
<!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>System Settings</title><link rel="stylesheet" href="/style.css"></head>
<body>
<?php include __DIR__ . '/_navmini.php'; ?>
<main class="container">
  <h2>System Settings</h2>
  <?php if ($err): ?><div class="alert"><?=$err?></div><?php endif; ?>
  <?php if ($success): ?><div class="success"><?=$success?></div><?php endif; ?>

  <form method="post">
    <input type="hidden" name="_csrf" value="<?=htmlspecialchars(csrf_token())?>">
    <section class="card">
      <h3>Password Policy</h3>
      <label>Minimum length</label>
      <input name="password_min_length" value="<?=htmlspecialchars($settings['password_min_length'])?>">
      <label><input type="checkbox" name="password_require_upper" <?= $settings['password_require_upper'] === '1' ? 'checked' : '' ?>> Require uppercase</label><br>
      <label><input type="checkbox" name="password_require_number" <?= $settings['password_require_number'] === '1' ? 'checked' : '' ?>> Require number</label><br>
      <label><input type="checkbox" name="password_require_special" <?= $settings['password_require_special'] === '1' ? 'checked' : '' ?>> Require special character</label>
    </section>

    <section class="card" style="margin-top:12px">
      <h3>MFA & Backups</h3>
      <label><input type="checkbox" name="mfa_enabled" <?= $settings['mfa_enabled'] === '1' ? 'checked' : '' ?>> Enable MFA (placeholder)</label>
      <label>Backup command / instructions (cron):</label>
      <input name="backup_command" value="<?=htmlspecialchars($settings['backup_command'])?>" placeholder="e.g. /usr/bin/mysqldump ...">
      <label>Records retention (months)</label>
      <input name="retention_months" value="<?=htmlspecialchars($settings['retention_months'])?>">
      <div class="muted">Note: MFA and backups are placeholders — implement with production-grade tools/services (Auth provider, cloud backups).</div>
    </section>

    <div style="margin-top:12px"><button class="btn-primary" type="submit">Save Settings</button></div>
  </form>
</main>
</body></html>
