<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';

$error = '';
$success = '';

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = 'student';

    if ($name === '' || $email === '' || $password === '' || $confirm_password === '') {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        $check_stmt = mysqli_prepare(
            $conn,
            "SELECT id FROM users WHERE email = ? LIMIT 1"
        );

        if (!$check_stmt) {
            $error = 'Registration is temporarily unavailable. Please try again.';
        } else {
            mysqli_stmt_bind_param($check_stmt, 's', $email);
            mysqli_stmt_execute($check_stmt);
            mysqli_stmt_store_result($check_stmt);

            if (mysqli_stmt_num_rows($check_stmt) > 0) {
                $error = 'An account with this email already exists.';
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                $insert_stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO users (name, email, password, role)
                     VALUES (?, ?, ?, ?)"
                );

                if (!$insert_stmt) {
                    $error = 'Registration failed. Please try again.';
                } else {
                    mysqli_stmt_bind_param(
                        $insert_stmt,
                        'ssss',
                        $name,
                        $email,
                        $hashed_password,
                        $role
                    );

                    if (mysqli_stmt_execute($insert_stmt)) {
                        log_activity($conn, (int) mysqli_insert_id($conn), 'register', $email);
                        $success = 'Account created successfully! You can now sign in.';
                        $name = '';
                        $email = '';
                    } else {
                        $error = 'Registration failed. Please try again.';
                    }

                    mysqli_stmt_close($insert_stmt);
                }
            }

            mysqli_stmt_close($check_stmt);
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

<title>Register - Campus Hub</title>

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

.card {
    width: 100%;
    max-width: 455px;
    padding: 42px 40px 28px;
    border: 1px solid rgba(127, 119, 221, 0.14);
    border-radius: 24px;
    background: #ffffff;
    box-shadow: 0 20px 60px rgba(83, 74, 183, 0.13);
}

.logo {
    display: block;
    width: 120px;
    margin: 0 auto 18px;
}

h1 {
    margin-bottom: 4px;
    color: #3c3489;
    font-size: 26px;
    font-weight: 700;
    text-align: center;
}

.subtitle {
    margin-bottom: 24px;
    color: #9490b8;
    font-size: 13px;
    text-align: center;
}

.alert {
    margin-bottom: 16px;
    padding: 12px 14px;
    border-radius: 10px;
    font-size: 13px;
    line-height: 1.5;
}

.alert-error {
    border: 1px solid #f5c6c6;
    background: #fff0f0;
    color: #c0392b;
}

.alert-success {
    border: 1px solid #9fe1cb;
    background: #e1f5ee;
    color: #0f6e56;
}

.form-group {
    margin-bottom: 15px;
}

label {
    display: block;
    margin-bottom: 6px;
    color: #5a5380;
    font-size: 12px;
    font-weight: 600;
}

input {
    width: 100%;
    min-height: 48px;
    padding: 13px 16px;
    border: 1.5px solid #e0ddf5;
    border-radius: 12px;
    outline: none;
    background: #faf9ff;
    color: #3c3489;
    font-size: 14px;
    transition: all 0.2s ease;
}

input:focus {
    border-color: #7f77dd;
    background: #ffffff;
    box-shadow: 0 0 0 3px rgba(127, 119, 221, 0.12);
}

input.input-error {
    border-color: #e05252;
    background: #fff5f5;
}

.field-error {
    display: block;
    margin-top: 5px;
    color: #e05252;
    font-size: 12px;
}

.btn {
    width: 100%;
    min-height: 49px;
    margin-top: 6px;
    border: none;
    border-radius: 12px;
    background: #4a3fb5;
    color: #ffffff;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
}

.btn:hover {
    background: #3c3489;
    transform: translateY(-1px);
    box-shadow: 0 6px 20px rgba(74, 63, 181, 0.3);
}

.signin-link {
    margin-top: 20px;
    color: #9490b8;
    font-size: 13px;
    text-align: center;
}

.signin-link a {
    color: #4a3fb5;
    font-weight: 600;
    text-decoration: none;
}

.signin-link a:hover {
    text-decoration: underline;
}

.auth-footer {
    margin-top: 24px;
    padding-top: 17px;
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

    .card {
        padding: 34px 24px 24px;
        border-radius: 20px;
    }
}
</style>
</head>

<body>

<div class="card">
    <img
        src="../assets/logo.png"
        alt="Campus Hub"
        class="logo"
    >

    <h1>Create Account</h1>

    <p class="subtitle">
        Join Campus Hub — University of Cyberjaya
    </p>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($success) ?>
            <a href="login.php"> Sign in here.</a>
        </div>
    <?php endif; ?>

    <form
        id="registerForm"
        method="POST"
        action="register.php"
        novalidate
    >
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="name">Full Name</label>
            <input
                type="text"
                id="name"
                name="name"
                placeholder="Your full name"
                value="<?= htmlspecialchars($name) ?>"
            >
            <span class="field-error" id="nameError"></span>
        </div>

        <div class="form-group">
            <label for="email">Email Address</label>
            <input
                type="email"
                id="email"
                name="email"
                placeholder="your@email.com"
                value="<?= htmlspecialchars($email) ?>"
            >
            <span class="field-error" id="emailError"></span>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                placeholder="Create a password (min 8 chars)"
            >
            <span class="field-error" id="passwordError"></span>
        </div>

        <div class="form-group">
            <label for="confirm_password">Confirm Password</label>
            <input
                type="password"
                id="confirm_password"
                name="confirm_password"
                placeholder="Re-enter your password"
            >
            <span class="field-error" id="confirmError"></span>
        </div>

        <button
            type="submit"
            name="register"
            class="btn"
        >
            Create Account
        </button>
    </form>

    <p class="signin-link">
        Already have an account?
        <a href="login.php">Sign in</a>
    </p>

    <div class="auth-footer">
        &copy; 2026 Campus Hub | University of Cyberjaya<br>
        Student access for campus services and room booking.
    </div>
</div>

<script>
document.getElementById('registerForm').addEventListener('submit', function (e) {
    let valid = true;

    const errorIds = [
        'nameError',
        'emailError',
        'passwordError',
        'confirmError'
    ];

    const inputIds = [
        'name',
        'email',
        'password',
        'confirm_password'
    ];

    errorIds.forEach(function (id) {
        document.getElementById(id).textContent = '';
    });

    inputIds.forEach(function (id) {
        document.getElementById(id).classList.remove('input-error');
    });

    const name = document.getElementById('name').value.trim();
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;

    if (name === '') {
        document.getElementById('nameError').textContent = 'Full name is required.';
        document.getElementById('name').classList.add('input-error');
        valid = false;
    }

    if (email === '') {
        document.getElementById('emailError').textContent = 'Email address is required.';
        document.getElementById('email').classList.add('input-error');
        valid = false;
    }

    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (email !== '' && !emailRegex.test(email)) {
        document.getElementById('emailError').textContent = 'Please enter a valid email address.';
        document.getElementById('email').classList.add('input-error');
        valid = false;
    }

    if (password === '') {
        document.getElementById('passwordError').textContent = 'Password is required.';
        document.getElementById('password').classList.add('input-error');
        valid = false;
    } else if (password.length < 8) {
        document.getElementById('passwordError').textContent = 'Password must be at least 8 characters.';
        document.getElementById('password').classList.add('input-error');
        valid = false;
    }

    if (confirmPassword === '') {
        document.getElementById('confirmError').textContent = 'Please confirm your password.';
        document.getElementById('confirm_password').classList.add('input-error');
        valid = false;
    } else if (password !== '' && password !== confirmPassword) {
        document.getElementById('confirmError').textContent = 'Passwords do not match.';
        document.getElementById('confirm_password').classList.add('input-error');
        valid = false;
    }

    if (!valid) {
        e.preventDefault();
    }
});
</script>

</body>
</html>
