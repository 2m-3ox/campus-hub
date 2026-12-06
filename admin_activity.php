<?php
require_once __DIR__ . '/includes/session.php';
require_once 'includes/db.php';
require_once 'includes/auth_check.php';
if (($_SESSION['role'] ?? '') !== 'admin') { header('Location: dashboard.php'); exit(); }

sec_ensure_tables($conn);

$labels = [
    'login'             => ['Signed in', 'approved'],
    'logout'            => ['Signed out', 'open'],
    'login_failed'      => ['Failed sign-in', 'rejected'],
    'login_locked'      => ['Blocked (too many tries)', 'rejected'],
    'register'          => ['New account', 'approved'],
    'password_changed'  => ['Password changed', 'pending'],
    'booking_requested' => ['Booking requested', 'pending'],
    'booking_approved'  => ['Booking approved', 'approved'],
    'booking_rejected'  => ['Booking rejected', 'rejected'],
    'report_resolved'   => ['Report resolved', 'resolved'],
];

$action = is_string($_GET['action'] ?? null) ? $_GET['action'] : '';
if ($action !== '' && !isset($labels[$action])) { $action = ''; }

$sql = "SELECT a.created_at, a.action, a.details, a.ip, u.name, u.email
        FROM activity_log a LEFT JOIN users u ON u.id = a.user_id";
$rows = $action === ''
    ? db_all($conn, $sql . " ORDER BY a.id DESC LIMIT 200")
    : db_all($conn, $sql . " WHERE a.action = ? ORDER BY a.id DESC LIMIT 200", 's', $action);

$failed_24h  = (int) db_value($conn, "SELECT COUNT(*) FROM activity_log WHERE action IN ('login_failed','login_locked') AND created_at > NOW() - INTERVAL 1 DAY");
$logins_24h  = (int) db_value($conn, "SELECT COUNT(*) FROM activity_log WHERE action = 'login' AND created_at > NOW() - INTERVAL 1 DAY");
$locked_now  = (int) db_value($conn, "SELECT COUNT(*) FROM (SELECT email FROM login_attempts WHERE attempted_at > NOW() - INTERVAL " . LOGIN_LOCK_MINUTES . " MINUTE GROUP BY email HAVING COUNT(*) >= " . LOGIN_MAX_FAILS_PER_EMAIL . ") t");
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Activity Log - Campus Hub</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css?v=9">
<style>
.log-filter{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:14px}
.log-filter select{padding:9px 14px;border:1.5px solid var(--gray-200);border-radius:10px;font:500 13px 'Poppins',sans-serif;color:var(--text);background:var(--gray-100)}
.log-ip{font-family:ui-monospace,Consolas,monospace;font-size:12px}
.log-when{white-space:nowrap;font-size:13px}
.log-note{font-size:12px;color:var(--gray-500);margin-top:12px}
body.dark-mode .log-filter select{background:#2d2460;border-color:#3d3580;color:#e0ddf5}
</style>
</head>
<body><script>if(localStorage.getItem("darkMode")==="1"){document.documentElement.classList.add("dark-mode");document.addEventListener("DOMContentLoaded",function(){document.body.classList.add("dark-mode");});}</script>
<?php include 'includes/sidebar.php'; ?>
<div class="main-content">
  <div class="topbar">
    <div class="topbar-left"><h2>Activity Log</h2><p>Sign-ins, blocked attempts and admin actions</p></div>
    <div class="topbar-right"><div class="topbar-user"><div class="topbar-avatar"><?php echo e(strtoupper(substr($_SESSION['user_name'],0,1))); ?></div><?php echo e($_SESSION['user_name']); ?></div></div>
  </div>

  <div class="stats-grid">
    <div class="stat-card"><div class="stat-icon green">&#10003;</div><div class="stat-info"><h3><?php echo $logins_24h; ?></h3><p>Sign-ins (24h)</p></div></div>
    <div class="stat-card"><div class="stat-icon orange">&#9888;</div><div class="stat-info"><h3><?php echo $failed_24h; ?></h3><p>Failed / blocked (24h)</p></div></div>
    <div class="stat-card"><div class="stat-icon red">&#128274;</div><div class="stat-info"><h3><?php echo $locked_now; ?></h3><p>Accounts locked now</p></div></div>
  </div>

  <div class="card">
    <form class="log-filter" method="GET">
      <label for="action" style="font-size:13px;color:var(--gray-500);">Show</label>
      <select name="action" id="action" onchange="this.form.submit()">
        <option value="">All activity</option>
        <?php foreach ($labels as $k => [$label]): ?>
        <option value="<?php echo e($k); ?>" <?php echo $k === $action ? 'selected' : ''; ?>><?php echo e($label); ?></option>
        <?php endforeach; ?>
      </select>
      <noscript><button class="btn btn-primary btn-sm">Filter</button></noscript>
    </form>
    <div class="table-wrap">
      <table>
        <thead><tr><th>When</th><th>User</th><th>Action</th><th>Details</th><th>IP</th></tr></thead>
        <tbody>
        <?php if (!$rows): ?>
          <tr><td colspan="5" style="text-align:center;padding:24px;color:#9490b8;">No activity recorded yet.</td></tr>
        <?php else: foreach ($rows as $r): [$label, $badge] = $labels[$r['action']] ?? [$r['action'], 'open']; ?>
          <tr>
            <td class="log-when"><?php echo e(date('d M Y, H:i', strtotime($r['created_at']))); ?></td>
            <td><?php echo $r['name'] ? e($r['name']) : '<span style="color:#9490b8;">Unknown</span>'; ?></td>
            <td><span class="badge badge-<?php echo e($badge); ?>"><?php echo e($label); ?></span></td>
            <td><?php echo e($r['details']); ?></td>
            <td class="log-ip"><?php echo e($r['ip']); ?></td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
    <p class="log-note">Showing the latest 200 entries. Entries older than 180 days are removed automatically. After <?php echo LOGIN_MAX_FAILS_PER_EMAIL; ?> wrong passwords in <?php echo LOGIN_LOCK_MINUTES; ?> minutes an account is locked for <?php echo LOGIN_LOCK_MINUTES; ?> minutes.</p>
  </div>
</div>
<?php include_once 'includes/chatbot.php'; ?>
</body></html>
