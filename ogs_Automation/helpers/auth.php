<?php
// auth.php
session_start();
require_once __DIR__ . '/../config/db.php';

function login_user($pdo, $email, $password) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE gov_email = :email LIMIT 1");
    $stmt->execute(['email'=>$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) return false;

    // check active flag
    if (isset($user['active']) && $user['active'] == 0) {
        // log failed attempt
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $l = $pdo->prepare("INSERT INTO access_logs (user_id, action, ip) VALUES (:uid, :action, :ip)");
        $l->execute(['uid'=>$user['id'],'action'=>'login_attempt_inactive','ip'=>$ip]);
        return 'inactive';
    }

    if (password_verify($password, $user['password_hash'])) {
        // store minimal data in session
        $_SESSION['user'] = [
            'id' => $user['id'],
            'full_name' => $user['full_name'],
            'gov_email' => $user['gov_email'],
            'role' => $user['role'],
            'department' => $user['department'],
            'must_change_password' => (bool)$user['must_change_password']
        ];
        // log access
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $l = $pdo->prepare("INSERT INTO access_logs (user_id, action, ip) VALUES (:uid, 'login', :ip)");
        $l->execute(['uid'=>$user['id'], 'ip'=>$ip]);
        return true;
    }
    return false;
}

function require_login() {
    if (empty($_SESSION['user'])) {
        header('Location: /index.php');
        exit;
    }
}

function require_role($roles = []) {
    require_login();
    if (!in_array($_SESSION['user']['role'], (array)$roles, true)) {
        http_response_code(403);
        echo "Forbidden - insufficient privileges.";
        exit;
    }
}

function current_user() {
    return $_SESSION['user'] ?? null;
}
