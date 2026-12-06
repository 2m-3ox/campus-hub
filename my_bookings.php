<?php
require_once __DIR__ . '/includes/session.php';
require_once 'includes/db.php';
require_once 'includes/auth_check.php';
require_once 'includes/csrf.php';
$user_id = (int) $_SESSION['user_id'];

// Cancel one of your own pending bookings (POST + CSRF token only)
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_id'])){
    csrf_verify();
    db_exec($conn, "DELETE FROM bookings WHERE id = ? AND user_id = ? AND status = 'pending'", 'ii', (int)$_POST['cancel_id'], $user_id);
    header('Location: my_bookings.php'); exit();
}

// Handle calendar download
if(isset($_GET['cal']) && is_numeric($_GET['cal'])){
    $bid = intval($_GET['cal']);
    $b   = db_one($conn, "SELECT b.*, r.name AS room_name FROM bookings b LEFT JOIN rooms r ON b.room_id = r.id WHERE b.id = ? AND b.user_id = ?", 'ii', $bid, $user_id);
    if($b){
        $ds = date('Ymd',strtotime($b['date'])).'T'.str_replace(':','',$b['start_time']).'00';
        $de = date('Ymd',strtotime($b['date'])).'T'.str_replace(':','',$b['end_time']).'00';
        $ics = "BEGIN:VCALENDAR
VERSION:2.0
PRODID:-//Campus Hub//EN
BEGIN:VEVENT
UID:booking-{$b['id']}@campushub
DTSTART:$ds
DTEND:$de
SUMMARY:Room Booking - {$b['room_name']}
DESCRIPTION:Campus Hub room booking
LOCATION:University of Cyberjaya
END:VEVENT
END:VCALENDAR";
        header('Content-Type: text/calendar; charset=utf-8');
        header('Content-Disposition: attachment; filename="booking-'.$bid.'.ics"');
        echo $ics; exit();
    }
}

$bookings = db_all($conn, "SELECT b.*, r.name AS room_name FROM bookings b LEFT JOIN rooms r ON b.room_id = r.id WHERE b.user_id = ? ORDER BY b.id DESC", 'i', $user_id);
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>My Bookings - Campus Hub</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css?v=9">
<style>
.booking-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:20px;}
.booking-card{background:#fff;border-radius:14px;box-shadow:0 4px 20px rgba(74,63,181,0.08);overflow:hidden;transition:transform 0.2s;}
.booking-card:hover{transform:translateY(-3px);}
.booking-banner{height:110px;background:linear-gradient(135deg,#4a3fb5,#7F77DD);display:flex;align-items:center;justify-content:center;font-size:44px;}
.booking-body{padding:16px 18px;}
.booking-body h4{font-size:15px;font-weight:600;color:#2d2460;margin-bottom:8px;}
.booking-meta{font-size:12px;color:#9490b8;margin-bottom:4px;display:flex;align-items:center;gap:6px;}
.booking-footer{padding:12px 18px;border-top:1px solid #f0eeff;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:6px;}
.btn-cal{display:inline-flex;align-items:center;gap:5px;padding:5px 11px;border-radius:8px;font-size:11px;font-weight:600;background:#f0eeff;color:#4a3fb5;text-decoration:none;border:1px solid #ddd8f8;transition:all 0.2s;}
.btn-cal:hover{background:#4a3fb5;color:#fff;border-color:#4a3fb5;}
</style>


</head>
<body><script>if(localStorage.getItem("darkMode")==="1"){document.documentElement.classList.add("dark-mode");document.addEventListener("DOMContentLoaded",function(){document.body.classList.add("dark-mode");});}</script>
<?php include 'includes/sidebar.php'; ?>
<div class="main-content">
  <div class="topbar">
    <div class="topbar-left"><h2>My Bookings</h2><p>Track all your room reservations</p></div>
    <div class="topbar-right"><a href="booking.php" class="btn btn-primary">+ New Booking</a></div>
  </div>
  <?php if($bookings): ?>
  <div class="booking-grid">
    <?php foreach($bookings as $b): ?>
    <div class="booking-card">
      <div class="booking-banner">&#127970;</div>
      <div class="booking-body">
        <h4><?php echo htmlspecialchars($b['room_name']??'Room'); ?></h4>
        <div class="booking-meta">&#128197; <?php echo date('d M Y',strtotime($b['date'])); ?></div>
        <div class="booking-meta">&#128336; <?php echo e($b['start_time']).' &mdash; '.e($b['end_time']); ?></div>
      </div>
      <div class="booking-footer">
        <span class="badge badge-<?php echo e($b['status']); ?>"><?php echo e(ucfirst($b['status'])); ?></span>
        <div style="display:flex;align-items:center;gap:6px;">
          <?php if($b['status']==='approved'): ?>
          <a href="?cal=<?php echo (int)$b['id']; ?>" class="btn-cal">&#128197; Add to Calendar</a>
          <?php endif; ?>
          <?php if($b['status']==='pending'): ?>
          <form method="post" style="display:inline;margin:0;" onsubmit="return confirm('Cancel this booking?')">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="cancel_id" value="<?php echo (int)$b['id']; ?>">
            <button type="submit" class="btn btn-danger btn-sm">Cancel</button>
          </form>
          <?php endif; ?>
          <span style="font-size:11px;color:#bbb8d4;">#<?php echo (int)$b['id']; ?></span>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php else: ?>
  <div class="card" style="text-align:center;padding:60px 20px;">
    <div style="font-size:52px;margin-bottom:16px;">&#128197;</div>
    <div style="font-size:18px;font-weight:600;color:#2d2460;margin-bottom:8px;">No bookings yet</div>
    <div style="font-size:14px;color:#9490b8;margin-bottom:24px;">Start by booking a room below.</div>
    <a href="booking.php" class="btn btn-primary">Book a Room Now</a>
  </div>
  <?php endif; ?>
</div>
<script>if(localStorage.getItem('darkMode')==='1') document.body.classList.add('dark-mode');</script>

<?php include_once 'includes/chatbot.php'; ?>
</body></html>
