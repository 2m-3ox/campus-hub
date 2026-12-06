<?php
/**
 * CSRF protection helper for Campus Hub.
 * Drop-in replacement for: campus_system/includes/csrf.php
 *
 * Defines every common function name so whatever booking.php (or any
 * other page) calls, it exists. PHP 8 safe. Never throws, never fatals.
 */

// CSRF tokens live in the session, so make sure one is running.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ---- token generator (single source of truth) ---- */
if (!function_exists('csrf_get_token')) {
    function csrf_get_token(): string {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

/* ---- aliases that RETURN the token string ---- */
if (!function_exists('generate_csrf_token')) {
    function generate_csrf_token(): string { return csrf_get_token(); }
}
if (!function_exists('csrf_token')) {
    function csrf_token(): string { return csrf_get_token(); }
}
if (!function_exists('get_csrf_token')) {
    function get_csrf_token(): string { return csrf_get_token(); }
}

/* ---- hidden form field (prints the <input>) ---- */
if (!function_exists('csrf_field')) {
    function csrf_field(): string {
        return '<input type="hidden" name="csrf_token" value="'
            . htmlspecialchars(csrf_get_token(), ENT_QUOTES, 'UTF-8') . '">';
    }
}
if (!function_exists('csrf_input')) {
    function csrf_input(): string { return csrf_field(); }
}

/* ---- verification (returns bool, never throws) ---- */
if (!function_exists('csrf_check')) {
    function csrf_check(?string $token = null): bool {
        if ($token === null) {
            $token = $_POST['csrf_token'] ?? '';
        }
        return !empty($_SESSION['csrf_token'])
            && is_string($token)
            && hash_equals($_SESSION['csrf_token'], $token);
    }
}
if (!function_exists('verify_csrf_token')) {
    function verify_csrf_token(?string $token = null): bool { return csrf_check($token); }
}
if (!function_exists('validate_csrf_token')) {
    function validate_csrf_token(?string $token = null): bool { return csrf_check($token); }
}
if (!function_exists('check_csrf')) {
    function check_csrf(?string $token = null): bool { return csrf_check($token); }
}

/* ---- enforcing variant: stops the request on a bad/missing token ---- */
/* booking.php calls this bare:  csrf_verify();  */
if (!function_exists('csrf_verify')) {
    function csrf_verify(?string $token = null): void {
        if (!csrf_check($token)) {
            http_response_code(419);
            die('Invalid or missing security token. Please go back, refresh the page, and try again.');
        }
    }
}
if (!function_exists('require_csrf')) {
    function require_csrf(?string $token = null): void { csrf_verify($token); }
}
