<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__.'/../includes/csrf.php';
$error = $success = '';
/*
 * Self-service reset is turned off on purpose: the old version reset any
 * account by email alone and showed the new password on screen, so anyone
 * could take over an account. Without a working mail service, resets are
 * handled by the Campus Hub administrator after checking the student's ID.
 * The response is the same whether or not the email exists.
 */
if(isset($_POST['reset'])){
    csrf_verify();
    $success = 'Request noted. For security, passwords are reset by the Campus Hub administrator. '
             . 'Please contact the IT help desk with your student ID and they will reset it for you.';
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Forgot Password - Campus Hub</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Poppins',sans-serif}
body{min-height:100vh;background:linear-gradient(135deg,#f0eeff,#e8e4f8,#ede9ff);display:flex;align-items:center;justify-content:center;padding:20px}
.card{background:#fff;border-radius:24px;padding:44px 40px;width:100%;max-width:420px;box-shadow:0 20px 60px rgba(83,74,183,0.12)}
.logo{display:block;margin:0 auto 18px;width:110px}
h2{font-size:24px;font-weight:700;color:#3C3489;text-align:center;margin-bottom:4px}
.sub{font-size:13px;color:#9490b8;text-align:center;margin-bottom:26px;line-height:1.6}
.error-msg{background:#fff0f0;border:1px solid #f5c6c6;color:#c0392b;padding:12px 16px;border-radius:10px;font-size:13px;margin-bottom:16px;text-align:center}
.success-msg{background:#e1f5ee;border:1px solid #9fe1cb;color:#0f6e56;padding:14px 16px;border-radius:10px;font-size:13px;margin-bottom:16px;line-height:1.6}
.form-group{margin-bottom:16px}
.form-group label{display:block;font-size:12px;font-weight:600;color:#5a5380;margin-bottom:6px}
.form-group input{width:100%;padding:13px 16px;border:1.5px solid #e0ddf5;border-radius:12px;font-size:14px;font-family:'Poppins',sans-serif;color:#3C3489;background:#faf9ff;transition:all 0.2s;outline:none}
.form-group input:focus{border-color:#7F77DD;background:#fff;box-shadow:0 0 0 3px rgba(127,119,221,0.12)}
.btn{width:100%;padding:14px;background:#4a3fb5;color:#fff;border:none;border-radius:12px;font-size:15px;font-weight:600;font-family:'Poppins',sans-serif;cursor:pointer;transition:all 0.2s}
.btn:hover{background:#3C3489;transform:translateY(-1px)}
.back-row{text-align:center;margin-top:20px;font-size:13px;color:#9490b8}
.back-row a{color:#4a3fb5;font-weight:600;text-decoration:none}
</style>
</head>
<body>
<div class="card">
  <img src="../assets/logo.png" class="logo" alt="Campus Hub">
  <h2>Reset Password</h2>
  <p class="sub">Enter your email to request a password reset from the Campus Hub administrator.</p>
  <?php if($error):   ?><div class="error-msg"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
  <?php if($success): ?><div class="success-msg"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
  <?php if(!$success): ?>
  <form method="POST">
    <?php echo csrf_field(); ?>
    <div class="form-group"><label>Email Address</label><input type="email" name="email" placeholder="your@email.com" required></div>
    <button type="submit" name="reset" class="btn">Reset Password</button>
  </form>
  <?php endif; ?>
  <div class="back-row"><a href="login.php">&#8592; Back to Login</a></div>
</div>
</body></html>
