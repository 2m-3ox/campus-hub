<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/security.php';

$error = '';
$notice = '';
if (!empty($_SESSION['flash_timeout'])) {
    unset($_SESSION['flash_timeout']);
    $notice = 'You were signed out after 30 minutes of inactivity. Please sign in again.';
}

/* Redirect already logged-in users */
if (isset($_SESSION['user_id'])) {
    $role = strtolower(trim(
        $_SESSION['role']
        ?? $_SESSION['user_role']
        ?? ''
    ));

    header(
        'Location: '
        . ($role === 'admin'
            ? '../admin_dashboard.php'
            : '../dashboard.php')
    );
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Email and password are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (($wait = login_lock_remaining($conn, $email, client_ip())) > 0) {
        $error = 'Too many failed sign-in attempts. Please try again in ' . (int) ceil($wait / 60) . ' minute' . ($wait > 60 ? 's' : '') . '.';
        $locked_id = db_value($conn, "SELECT id FROM users WHERE email = ?", 's', $email);
        log_activity($conn, $locked_id ? (int) $locked_id : null, 'login_locked', $email);
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT id, name, password, role
             FROM users
             WHERE email = ?
             LIMIT 1"
        );

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $email);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);
            $user = $result ? mysqli_fetch_assoc($result) : null;

            mysqli_stmt_close($stmt);

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                clear_failed_logins($conn, $email);
                log_activity($conn, (int) $user['id'], 'login', $email);
                $_SESSION['last_activity'] = time();

                $role = strtolower(trim($user['role']));

                $_SESSION['user_id'] = (int) $user['id'];

                /* Both key styles are used across the pages */
                $_SESSION['name'] = $user['name'];
                $_SESSION['user_name'] = $user['name'];

                $_SESSION['role'] = $role;
                $_SESSION['user_role'] = $role;

                header(
                    'Location: '
                    . ($role === 'admin'
                        ? '../admin_dashboard.php'
                        : '../dashboard.php')
                );
                exit;
            }

            record_failed_login($conn, $email, client_ip());
            log_activity($conn, $user ? (int) $user['id'] : null, 'login_failed', $email);
            $error = 'Invalid email or password.';
        } else {
            $error = 'Login is temporarily unavailable. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>Login - Campus Hub</title>

<link rel="stylesheet" href="../assets/style.css?v=9">

<link
    href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
    rel="stylesheet"
>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Poppins', sans-serif;
}

body {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background:
        radial-gradient(circle at top left, rgba(127, 119, 221, 0.18), transparent 35%),
        linear-gradient(135deg, #f0eeff 0%, #e8e4f8 50%, #ede9ff 100%);
    padding: 24px;
}

.login-wrapper {
    width: 100%;
    max-width: 1050px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 70px;
}

.login-branding {
    display: none;
    text-align: center;
}

@media (min-width: 900px) {
    .login-branding {
        display: block;
    }
}

.login-branding img {
    width: 230px;
    margin-bottom: 22px;
}

.login-branding h1 {
    color: #3c3489;
    font-size: 34px;
    line-height: 1.2;
    font-weight: 700;
}

.login-branding p {
    margin-top: 9px;
    color: #7f77dd;
    font-size: 14px;
}

.login-card {
    width: 100%;
    max-width: 430px;
    padding: 46px 40px 28px;
    border: 1px solid rgba(127, 119, 221, 0.14);
    border-radius: 24px;
    background: rgba(255, 255, 255, 0.96);
    box-shadow: 0 20px 60px rgba(83, 74, 183, 0.13);
}

.logo-mobile {
    display: block;
    width: 135px;
    margin: 0 auto 18px;
}

@media (min-width: 900px) {
    .logo-mobile {
        display: none;
    }
}

.login-card h2 {
    margin-bottom: 6px;
    color: #3c3489;
    font-size: 26px;
    font-weight: 700;
    text-align: center;
}

.subtitle {
    margin-bottom: 26px;
    color: #9490b8;
    font-size: 13px;
    text-align: center;
}

.error-msg {
    display: flex;
    align-items: center;
    gap: 9px;
    margin-bottom: 18px;
    padding: 12px 14px;
    border: 1px solid #f5c6c6;
    border-radius: 10px;
    background: #fff0f0;
    color: #c0392b;
    font-size: 13px;
    line-height: 1.5;
}

.input-group {
    margin-bottom: 16px;
}

.input-group label {
    display: block;
    margin-bottom: 6px;
    color: #5a5380;
    font-size: 12px;
    font-weight: 600;
}

.input-group input {
    width: 100%;
    min-height: 48px;
    padding: 13px 16px;
    border: 1.5px solid #e0ddf5;
    border-radius: 12px;
    outline: none;
    background: #faf9ff;
    color: #3c3489;
    font-size: 14px;
    transition:
        border-color 0.2s ease,
        background 0.2s ease,
        box-shadow 0.2s ease;
}

.input-group input:focus {
    border-color: #7f77dd;
    background: #ffffff;
    box-shadow: 0 0 0 3px rgba(127, 119, 221, 0.12);
}

.input-group input::placeholder {
    color: #bbb8d4;
}

.password-wrap {
    position: relative;
}

.password-wrap input {
    padding-right: 82px;
}

.toggle-password {
    position: absolute;
    top: 50%;
    right: 10px;
    transform: translateY(-50%);
    border: 0;
    background: transparent;
    color: #7f77dd;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    padding: 7px 8px;
}

.toggle-password:hover {
    color: #3c3489;
}

.forgot-row {
    margin-top: -6px;
    margin-bottom: 20px;
    text-align: right;
}

.forgot-row a {
    color: #7f77dd;
    font-size: 12px;
    font-weight: 500;
    text-decoration: none;
}

.forgot-row a:hover {
    color: #3c3489;
    text-decoration: underline;
}

.btn-login {
    width: 100%;
    min-height: 49px;
    border: none;
    border-radius: 12px;
    background: #4a3fb5;
    color: #ffffff;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    transition:
        background 0.2s ease,
        transform 0.2s ease,
        box-shadow 0.2s ease,
        opacity 0.2s ease;
}

.btn-login:hover {
    background: #3c3489;
    transform: translateY(-1px);
    box-shadow: 0 6px 20px rgba(74, 63, 181, 0.3);
}

.btn-login.loading {
    opacity: 0.75;
    cursor: wait;
    transform: none;
}

.register-row {
    margin-top: 22px;
    color: #9490b8;
    font-size: 13px;
    text-align: center;
}

.register-row a {
    color: #4a3fb5;
    font-weight: 600;
    text-decoration: none;
}

.register-row a:hover {
    text-decoration: underline;
}

.auth-footer {
    margin-top: 26px;
    padding-top: 18px;
    border-top: 1px solid #eeeafd;
    color: #aaa6c4;
    font-size: 11px;
    line-height: 1.6;
    text-align: center;
}

@media (max-width: 520px) {
    body {
        padding: 16px;
    }

    .login-card {
        padding: 36px 24px 24px;
        border-radius: 20px;
    }

    .login-card h2 {
        font-size: 24px;
    }
}
</style>
</head>

<body>

<div class="login-wrapper">

    <div class="login-branding">
        <img src="../assets/logo.png" alt="Campus Hub Logo">

        <h1>Campus Hub</h1>

        <p>
            Your campus services, simplified.
        </p>
    </div>

    <div class="login-card">
        <img
            src="../assets/logo.png"
            alt="Campus Hub"
            class="logo-mobile"
        >

        <h2>Welcome Back</h2>

        <p class="subtitle">
            Sign in to your Campus Hub account
        </p>

        <?php if ($notice !== ''): ?>
            <div class="error-msg" style="background:#eeedfe;border-color:#afa9ec;color:#3c3489;" role="status">
                <span>&#9201;</span>
                <span><?= htmlspecialchars($notice) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="error-msg">
                <span>⚠️</span>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" id="loginForm">
            <?= csrf_field() ?>
            <div class="input-group">
                <label for="email">
                    Email Address
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your email"
                    required
                    autocomplete="email"
                    value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                >
            </div>

            <div class="input-group">
                <label for="password">
                    Password
                </label>

                <div class="password-wrap">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        required
                        autocomplete="current-password"
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        onclick="togglePassword()"
                    >
                        Show
                    </button>
                </div>
            </div>

            <div class="forgot-row">
                <a href="forgot_password.php">
                    Forgot password?
                </a>
            </div>

            <button
                type="submit"
                class="btn-login"
                id="loginButton"
            >
                Sign In
            </button>
        </form>

        <div class="register-row">
            Don't have an account?
            <a href="register.php">Register here</a>
        </div>

        <div class="auth-footer">
            © 2026 Campus Hub | University of Cyberjaya<br>
            For campus service support and room booking assistance.
        </div>
    </div>

</div>

<script>
function togglePassword() {
    const passwordInput = document.getElementById('password');
    const toggleButton = document.querySelector('.toggle-password');

    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        toggleButton.textContent = 'Hide';
    } else {
        passwordInput.type = 'password';
        toggleButton.textContent = 'Show';
    }
}

document.getElementById('loginForm').addEventListener('submit', function () {
    const button = document.getElementById('loginButton');

    button.classList.add('loading');
    button.textContent = 'Signing in...';
});
</script>

</body>
</html>
