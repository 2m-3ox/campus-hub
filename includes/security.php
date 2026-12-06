<?php
/**
 * Login lockout and admin activity log.
 * Tables are created on first use, so an existing database needs no manual upgrade.
 */
const LOGIN_MAX_FAILS_PER_EMAIL = 5;   // per 15 minutes
const LOGIN_MAX_FAILS_PER_IP    = 20;  // per 15 minutes
const LOGIN_LOCK_MINUTES        = 15;

function sec_ensure_tables(mysqli $conn): void {
    static $done = false;
    if ($done) { return; }
    $done = true;
    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS login_attempts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(190) NOT NULL,
        ip VARCHAR(45) NOT NULL,
        attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_email_time (email, attempted_at),
        INDEX idx_ip_time (ip, attempted_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS activity_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NULL,
        action VARCHAR(50) NOT NULL,
        details VARCHAR(255) NOT NULL DEFAULT '',
        ip VARCHAR(45) NOT NULL DEFAULT '',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_created (created_at),
        INDEX idx_action (action)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function client_ip(): string {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

function log_activity(mysqli $conn, ?int $user_id, string $action, string $details = ''): void {
    sec_ensure_tables($conn);
    db_exec($conn, "INSERT INTO activity_log (user_id, action, details, ip) VALUES (?, ?, ?, ?)",
        'isss', $user_id, substr($action, 0, 50), mb_substr($details, 0, 255), client_ip());
    if (random_int(1, 100) === 1) { // light housekeeping: keep 180 days
        mysqli_query($conn, "DELETE FROM activity_log WHERE created_at < NOW() - INTERVAL 180 DAY");
    }
}

/** Seconds until the account/IP may try again, or 0 if not locked. */
function login_lock_remaining(mysqli $conn, string $email, string $ip): int {
    sec_ensure_tables($conn);
    $window = LOGIN_LOCK_MINUTES;
    foreach ([['email', strtolower($email), LOGIN_MAX_FAILS_PER_EMAIL], ['ip', $ip, LOGIN_MAX_FAILS_PER_IP]] as [$col, $val, $max]) {
        $row = db_one($conn,
            "SELECT COUNT(*) AS n, TIMESTAMPDIFF(SECOND, MAX(attempted_at), NOW()) AS since_last
             FROM login_attempts WHERE $col = ? AND attempted_at > NOW() - INTERVAL $window MINUTE", 's', $val);
        if ($row && (int) $row['n'] >= $max) {
            return max(1, $window * 60 - (int) $row['since_last']);
        }
    }
    return 0;
}

function record_failed_login(mysqli $conn, string $email, string $ip): void {
    sec_ensure_tables($conn);
    db_exec($conn, "INSERT INTO login_attempts (email, ip) VALUES (?, ?)", 'ss', strtolower(substr($email, 0, 190)), $ip);
    mysqli_query($conn, "DELETE FROM login_attempts WHERE attempted_at < NOW() - INTERVAL 1 DAY");
}

function clear_failed_logins(mysqli $conn, string $email): void {
    sec_ensure_tables($conn);
    db_exec($conn, "DELETE FROM login_attempts WHERE email = ?", 's', strtolower($email));
}
