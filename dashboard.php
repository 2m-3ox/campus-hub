<?php
require_once __DIR__ . '/includes/session.php';
require_once 'includes/db.php';
require_once 'includes/auth_check.php';
$user_id   = (int) $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$total    = (int) db_value($conn, "SELECT COUNT(*) FROM bookings WHERE user_id = ?", 'i', $user_id);
$approved = (int) db_value($conn, "SELECT COUNT(*) FROM bookings WHERE user_id = ? AND status = 'approved'", 'i', $user_id);
$pending  = (int) db_value($conn, "SELECT COUNT(*) FROM bookings WHERE user_id = ? AND status = 'pending'", 'i', $user_id);
$rejected = (int) db_value($conn, "SELECT COUNT(*) FROM bookings WHERE user_id = ? AND status = 'rejected'", 'i', $user_id);
$recent   = db_all($conn, "SELECT b.*, r.name AS room_name FROM bookings b LEFT JOIN rooms r ON b.room_id = r.id WHERE b.user_id = ? ORDER BY b.id DESC LIMIT 5", 'i', $user_id);
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Dashboard - Campus Hub</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css?v=9">


</head>
<body><script>if(localStorage.getItem("darkMode")==="1"){document.documentElement.classList.add("dark-mode");document.addEventListener("DOMContentLoaded",function(){document.body.classList.add("dark-mode");});}</script>
<?php include 'includes/sidebar.php'; ?>
<div class="main-content">

  <div class="topbar">
    <div class="topbar-left"><h2>Dashboard</h2><p><?php echo date('l, d F Y'); ?></p></div>
    <div class="topbar-right">
      <div class="topbar-user">
        <div class="topbar-avatar"><?php echo e(strtoupper(substr($user_name,0,1))); ?></div>
        <?php echo htmlspecialchars($user_name); ?>
      </div>
    </div>
  </div>

  <!-- Big UoC Logo Center Banner -->
  <div style="background:linear-gradient(135deg,#2d2460 0%,#4a3fb5 50%,#7F77DD 100%);border-radius:18px;padding:40px 36px;margin-bottom:28px;text-align:center;position:relative;overflow:hidden;">
    <div style="position:absolute;top:0;left:0;right:0;bottom:0;opacity:0.05;background:repeating-linear-gradient(45deg,#fff,#fff 2px,transparent 2px,transparent 12px);"></div>
    <img src="assets/logo.png" alt="University of Cyberjaya" style="width:160px;margin-bottom:16px;filter:brightness(0) invert(1);position:relative;z-index:1;">
    <div style="color:#fff;font-size:13px;opacity:0.8;margin-bottom:6px;position:relative;z-index:1;">Welcome back,</div>
    <div style="color:#fff;font-size:28px;font-weight:700;margin-bottom:6px;position:relative;z-index:1;"><?php echo htmlspecialchars($user_name); ?></div>
    <div style="color:#fff;font-size:13px;opacity:0.75;position:relative;z-index:1;">Manage your bookings and campus services from here.</div>
  </div>

  <!-- Stats -->
  <div class="stats-grid">
    <div class="stat-card"><div class="stat-icon purple">&#128197;</div><div class="stat-info"><h3><?php echo $total; ?></h3><p>Total Bookings</p></div></div>
    <div class="stat-card"><div class="stat-icon green">&#10003;</div><div class="stat-info"><h3><?php echo $approved; ?></h3><p>Approved</p></div></div>
    <div class="stat-card"><div class="stat-icon orange">&#8987;</div><div class="stat-info"><h3><?php echo $pending; ?></h3><p>Pending</p></div></div>
    <div class="stat-card"><div class="stat-icon red">&#10007;</div><div class="stat-info"><h3><?php echo $rejected; ?></h3><p>Rejected</p></div></div>
  </div>

  <!-- Recent Bookings -->
  <div class="card">
    <div class="card-title">Recent Bookings</div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Room</th><th>Date</th><th>Time</th><th>Status</th></tr></thead>
        <tbody>
        <?php if($recent): foreach($recent as $row): ?>
        <tr>
          <td><?php echo htmlspecialchars($row['room_name'] ?? '-'); ?></td>
          <td><?php echo date('d M Y',strtotime($row['date'])); ?></td>
          <td><?php echo e($row['start_time'].' - '.$row['end_time']); ?></td>
          <td><span class="badge badge-<?php echo e($row['status']); ?>"><?php echo e(ucfirst($row['status'])); ?></span></td>
        </tr>
        <?php endforeach; else: ?>
        <tr><td colspan="4" style="text-align:center;padding:24px;color:#9490b8;">No bookings yet. <a href="booking.php" style="color:#4a3fb5;font-weight:600;">Book a room now</a></td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Quick Actions -->
  <div class="card">
    <div class="card-title">Quick Actions</div>
    <div style="display:flex;gap:12px;flex-wrap:wrap;">
      <a href="booking.php"      class="btn btn-primary">&#128197; Book a Room</a>
      <a href="my_bookings.php"  class="btn btn-secondary">&#128203; My Bookings</a>
      <a href="report_issue.php" class="btn btn-secondary">&#9888; Report Issue</a>
      <a href="feedback.php"     class="btn btn-secondary">&#128172; Feedback</a>
    </div>
  </div>

</div>
<script>if(localStorage.getItem('darkMode')==='1') document.body.classList.add('dark-mode');</script>
<?php include_once 'includes/chatbot.php'; ?>
</body></html>
