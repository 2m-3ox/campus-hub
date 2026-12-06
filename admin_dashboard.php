<?php
require_once __DIR__ . '/includes/session.php';
require_once 'includes/db.php';
require_once 'includes/auth_check.php';
require_once 'includes/csrf.php';
require_once 'includes/security.php';
if(($_SESSION['role'] ?? '') !== 'admin'){ header('Location: dashboard.php'); exit(); }

// Approve / reject a pending booking (POST + CSRF token only)
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_id'], $_POST['decision'])){
    csrf_verify();
    $decision = $_POST['decision'] === 'approve' ? 'approved' : 'rejected';
    if (db_exec($conn, "UPDATE bookings SET status = ?, seen = 0 WHERE id = ? AND status = 'pending'", 'si', $decision, (int)$_POST['booking_id']) > 0) {
        log_activity($conn, (int) $_SESSION['user_id'], 'booking_' . $decision, 'Booking #' . (int) $_POST['booking_id']);
    }
    header('Location: admin_dashboard.php'); exit();
}

$total    = (int) db_value($conn, "SELECT COUNT(*) FROM bookings");
$approved = (int) db_value($conn, "SELECT COUNT(*) FROM bookings WHERE status = 'approved'");
$pending  = (int) db_value($conn, "SELECT COUNT(*) FROM bookings WHERE status = 'pending'");
$rejected = (int) db_value($conn, "SELECT COUNT(*) FROM bookings WHERE status = 'rejected'");
$open_rep = (int) db_value($conn, "SELECT COUNT(*) FROM reports WHERE status = 'open'");
$users_c  = (int) db_value($conn, "SELECT COUNT(*) FROM users WHERE role = 'student'");
$recent   = db_all($conn, "SELECT b.*, u.name AS uname, r.name AS rname FROM bookings b LEFT JOIN users u ON b.user_id = u.id LEFT JOIN rooms r ON b.room_id = r.id ORDER BY b.id DESC LIMIT 10");
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Admin Dashboard - Campus Hub</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css?v=9">


</head>
<body><script>if(localStorage.getItem("darkMode")==="1"){document.documentElement.classList.add("dark-mode");document.addEventListener("DOMContentLoaded",function(){document.body.classList.add("dark-mode");});}</script>
<?php include 'includes/sidebar.php'; ?>
<div class="main-content">
  <div class="topbar">
    <div class="topbar-left"><h2>Admin Dashboard</h2><p><?php echo date('l, d F Y'); ?></p></div>
    <div class="topbar-right">
      <div class="topbar-user">
        <div class="topbar-avatar"><?php echo e(strtoupper(substr($_SESSION['user_name'],0,1))); ?></div>
        <?php echo htmlspecialchars($_SESSION['user_name']); ?>
      </div>
    </div>
  </div>
  
    <!-- Welcome Banner - matches student dashboard style -->
    <div class="welcome-banner" style="background:linear-gradient(135deg,#3b2f8f 0%,#5a4bd1 50%,#6c3fc5 100%);border-radius:16px;padding:40px;margin-bottom:24px;text-align:center;position:relative;overflow:hidden;">
        <div style="position:absolute;top:0;left:0;right:0;bottom:0;background-image:repeating-linear-gradient(45deg,rgba(255,255,255,0.03) 0,rgba(255,255,255,0.03) 1px,transparent 0,transparent 50%);background-size:20px 20px;pointer-events:none;"></div>
        <img src="assets/images/uoc-logo.png" style="height:55px;margin-bottom:16px;position:relative;z-index:1;" onerror="this.style.display='none'">
        <p style="color:rgba(255,255,255,0.8);font-size:14px;margin-bottom:6px;position:relative;z-index:1;">Welcome back,</p>
        <h2 style="color:#fff;font-size:30px;font-weight:700;margin-bottom:8px;position:relative;z-index:1;"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?></h2>
        <p style="color:rgba(255,255,255,0.7);font-size:13px;position:relative;z-index:1;">Manage bookings, reports, and campus services from here.</p>
    </div>

    <div class="stats-grid">
    <div class="stat-card"><div class="stat-icon purple">&#128197;</div><div class="stat-info"><h3><?php echo $total; ?></h3><p>Total Bookings</p></div></div>
    <div class="stat-card"><div class="stat-icon green">&#10003;</div><div class="stat-info"><h3><?php echo $approved; ?></h3><p>Approved</p></div></div>
    <div class="stat-card"><div class="stat-icon orange">&#8987;</div><div class="stat-info"><h3><?php echo $pending; ?></h3><p>Pending</p></div></div>
    <div class="stat-card"><div class="stat-icon red">&#10007;</div><div class="stat-info"><h3><?php echo $rejected; ?></h3><p>Rejected</p></div></div>
    <div class="stat-card"><div class="stat-icon red">&#9873;</div><div class="stat-info"><h3><?php echo $open_rep; ?></h3><p>Open Reports</p></div></div>
    <div class="stat-card"><div class="stat-icon purple">&#128100;</div><div class="stat-info"><h3><?php echo $users_c; ?></h3><p>Students</p></div></div>
  </div>
  <?php include 'includes/analytics.php'; ?>

  <div class="card">
    <div class="card-title">All Bookings</div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>#</th><th>Student</th><th>Room</th><th>Date</th><th>Time</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php if($recent): foreach($recent as $b): ?>
        <tr>
          <td>#<?php echo (int)$b['id']; ?></td>
          <td><?php echo htmlspecialchars($b['uname'] ?? '-'); ?></td>
          <td><?php echo htmlspecialchars($b['rname'] ?? '-'); ?></td>
          <td><?php echo date('d M Y',strtotime($b['date'])); ?></td>
          <td><?php echo e($b['start_time'].' - '.$b['end_time']); ?></td>
          <td><span class="badge badge-<?php echo e($b['status']); ?>"><?php echo e(ucfirst($b['status'])); ?></span></td>
          <td style="display:flex;gap:6px;">
            <?php if($b['status']==='pending'): ?>
            <form method="post" style="display:inline;margin:0;">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="booking_id" value="<?php echo (int)$b['id']; ?>">
              <button type="submit" name="decision" value="approve" class="btn btn-success btn-sm">Approve</button>
              <button type="submit" name="decision" value="reject" class="btn btn-danger btn-sm">Reject</button>
            </form>
            <?php else: ?><span style="font-size:12px;color:#bbb;">Done</span><?php endif; ?>
          </td>
        </tr>
        <?php endforeach; else: ?>
        <tr><td colspan="7" style="text-align:center;padding:24px;color:#9490b8;">No bookings yet.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include_once 'includes/chatbot.php'; ?>
</body></html>
