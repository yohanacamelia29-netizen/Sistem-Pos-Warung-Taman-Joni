<?php
require_once __DIR__ . '/helpers.php';

function attempt_login($username, $password)
{
    $username = trim((string) $username);
    if ($username === '' || $password === '') {
        return array('ok' => false, 'message' => 'Username dan password wajib diisi.');
    }

    $stmt = db()->prepare('SELECT * FROM users WHERE LOWER(username) = LOWER(?) LIMIT 1');
    $stmt->execute(array($username));
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        return array('ok' => false, 'message' => 'Username atau password salah.');
    }

    if (defined('WTJ_STATELESS_SESSION') && WTJ_STATELESS_SESSION) {
        // Sesi cookie tidak punya ID server; cukup rotasi token CSRF.
        $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
    } else {
        session_regenerate_id(true);
    }
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['last_activity'] = time();

    return array('ok' => true, 'user' => array(
        'id' => (int) $user['id'],
        'username' => $user['username'],
        'name' => $user['name'],
        'role' => $user['role'],
    ));
}

function logout_user()
{
    $_SESSION = array();
    if (defined('WTJ_STATELESS_SESSION') && WTJ_STATELESS_SESSION) {
        // Cookie sesi dihapus otomatis oleh shutdown handler saat sesi kosong.
        return;
    }
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
