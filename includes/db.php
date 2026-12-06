<?php
/**
 * Database connection and small prepared-statement helpers.
 *
 * Credentials are read, in this order, from:
 *   1. the MYSQL_URL environment variable (Railway, Docker), e.g.
 *      mysql://user:pass@host:3306/dbname
 *   2. includes/db.local.php (shared hosting such as InfinityFree; this file
 *      is git-ignored, copy includes/db.local.example.php to create it)
 *   3. local XAMPP defaults (root, no password, database campus_system)
 */

$host = 'localhost';
$port = 3306;
$user = 'root';
$pass = '';
$db   = 'campus_system';

$url = getenv('MYSQL_URL');
if ($url) {
    $parts = parse_url($url);
    $host  = $parts['host'] ?? $host;
    $port  = $parts['port'] ?? $port;
    $user  = isset($parts['user']) ? urldecode($parts['user']) : $user;
    $pass  = isset($parts['pass']) ? urldecode($parts['pass']) : $pass;
    $db    = isset($parts['path']) ? ltrim($parts['path'], '/') : $db;
} elseif (is_file(__DIR__ . '/db.local.php')) {
    require __DIR__ . '/db.local.php';
}

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @mysqli_connect($host, $user, $pass, $db, (int) $port);

if (!$conn) {
    error_log('Campus Hub DB connection failed: ' . mysqli_connect_error());
    http_response_code(500);
    die('The service is temporarily unavailable. Please try again later.');
}
mysqli_set_charset($conn, 'utf8mb4');

/**
 * Run a prepared statement. $types uses mysqli letters (i, s, d).
 * Returns the mysqli_stmt after execution, or false on failure.
 */
function db_run(mysqli $conn, string $sql, string $types = '', ...$params)
{
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        error_log('Campus Hub SQL prepare failed: ' . mysqli_error($conn));
        return false;
    }
    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    if (!mysqli_stmt_execute($stmt)) {
        error_log('Campus Hub SQL execute failed: ' . mysqli_stmt_error($stmt));
        mysqli_stmt_close($stmt);
        return false;
    }
    return $stmt;
}

/** All rows of a SELECT as associative arrays. */
function db_all(mysqli $conn, string $sql, string $types = '', ...$params): array
{
    $stmt = db_run($conn, $sql, $types, ...$params);
    if (!$stmt) {
        return [];
    }
    $res  = mysqli_stmt_get_result($stmt);
    $rows = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
    mysqli_stmt_close($stmt);
    return $rows;
}

/** First row of a SELECT, or null. */
function db_one(mysqli $conn, string $sql, string $types = '', ...$params): ?array
{
    $rows = db_all($conn, $sql, $types, ...$params);
    return $rows[0] ?? null;
}

/** A single value (first column of the first row), or $default. */
function db_value(mysqli $conn, string $sql, string $types = '', ...$params)
{
    $row = db_one($conn, $sql, $types, ...$params);
    return $row ? reset($row) : null;
}

/** INSERT / UPDATE / DELETE. Returns the number of affected rows, or -1 on failure. */
function db_exec(mysqli $conn, string $sql, string $types = '', ...$params): int
{
    $stmt = db_run($conn, $sql, $types, ...$params);
    if (!$stmt) {
        return -1;
    }
    $n = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    return $n;
}

/** Escape a value for HTML output. */
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

require_once __DIR__ . '/security.php';
