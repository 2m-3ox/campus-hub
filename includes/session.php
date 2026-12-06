<?php
/**
 * Starts the session with safe cookie settings and signs users out after
 * 30 minutes without activity. Include this instead of calling session_start().
 */
if (!defined('SESSION_IDLE_LIMIT')) {
    define('SESSION_IDLE_LIMIT', (int) (getenv('CH_SESSION_IDLE') ?: 30 * 60)); // seconds
}

if (session_status() === PHP_SESSION_NONE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

if (isset($_SESSION['user_id'])) {
    $last = (int) ($_SESSION['last_activity'] ?? time());
    if (time() - $last > SESSION_IDLE_LIMIT) {
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['flash_timeout'] = 1;
    } else {
        $_SESSION['last_activity'] = time();
    }
}
