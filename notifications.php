<?php
require_once __DIR__ . '/includes/session.php';
require_once 'includes/db.php';
require_once 'includes/auth_check.php';

require_once 'includes/csrf.php';

$user_id   = (int) $_SESSION['user_id'];
$user_role = $_SESSION['user_role'] ?? 'student';
$page      = 'notifications';

// Mark all as read (POST + CSRF token only)
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_read'])){
    csrf_verify();
    db_exec($conn, "UPDATE bookings SET seen = 1 WHERE user_id = ? AND (seen = 0 OR seen IS NULL)", 'i', $user_id);
    header("Location: notifications.php");
    exit();
}

// Notifications = your approved / rejected bookings
$notifications = db_all($conn, "
    SELECT b.*, r.name AS room_name
    FROM bookings b
    LEFT JOIN rooms r ON b.room_id = r.id
    WHERE b.user_id = ?
    AND b.status IN ('approved','rejected')
    ORDER BY b.id DESC
    LIMIT 50", 'i', $user_id);

$unread = (int) db_value($conn, "SELECT COUNT(*) FROM bookings WHERE user_id = ? AND status IN ('approved','rejected') AND (seen = 0 OR seen IS NULL)", 'i', $user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Notifications - Campus Hub</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css?v=9">
<style>
.notif-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:24px; flex-wrap:wrap; gap:12px; }
.notif-header h2 { font-size:24px; font-weight:700; color:var(--text, #1e1b4b); }
.notif-badge { background:#ef4444; color:#fff; font-size:11px; font-weight:700; padding:3px 10px; border-radius:20px; margin-left:10px; }
.mark-read-btn { background:linear-gradient(135deg,#6c3fc5,#8b5cf6); color:#fff; border:none; padding:9px 22px; border-radius:10px; font-size:13px; font-weight:500; cursor:pointer; font-family:'Poppins',sans-serif; transition:transform .2s,box-shadow .2s; text-decoration:none; }
.mark-read-btn:hover { transform:translateY(-2px); box-shadow:0 4px 16px rgba(108,63,197,.35); }

.notif-list { display:flex; flex-direction:column; gap:12px; }
.notif-card { background:var(--card-bg, #fff); border-radius:14px; padding:18px 22px; display:flex; align-items:flex-start; gap:16px; box-shadow:0 2px 12px rgba(0,0,0,.06); border-left:4px solid #d1d5db; transition:transform .2s,box-shadow .2s; }
.notif-card:hover { transform:translateY(-2px); box-shadow:0 6px 20px rgba(0,0,0,.1); }
.notif-card.unread { background:var(--card-bg, #faf8ff); border-left-color:#6c3fc5; }
.notif-card.approved { border-left-color:#22c55e; }
.notif-card.rejected { border-left-color:#ef4444; }

.notif-icon { width:44px; height:44px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:20px; flex-shrink:0; }
.notif-icon.approved { background:#dcfce7; }
.notif-icon.rejected { background:#fee2e2; }

.notif-body { flex:1; }
.notif-title { font-size:14px; font-weight:600; color:var(--text, #1e1b4b); margin-bottom:4px; }
.notif-desc { font-size:13px; color:var(--text-light, #6b7280); line-height:1.5; }
.notif-meta { display:flex; gap:16px; margin-top:8px; font-size:12px; color:var(--text-lighter, #9ca3af); flex-wrap:wrap; }
.notif-meta span { display:flex; align-items:center; gap:4px; }

.notif-empty { text-align:center; padding:60px 20px; color:#9ca3af; }
.notif-empty .empty-icon { font-size:56px; margin-bottom:16px; }
.notif-empty h3 { font-size:18px; font-weight:600; color:var(--text, #1e1b4b); margin-bottom:6px; }
.notif-empty p { font-size:14px; }
</style>


</head>
<body><script>if(localStorage.getItem("darkMode")==="1"){document.documentElement.classList.add("dark-mode");document.addEventListener("DOMContentLoaded",function(){document.body.classList.add("dark-mode");});}</script>

<?php include 'includes/sidebar.php'; ?>

<div class="main-content">

    <div class="notif-header">
        <div style="display:flex; align-items:center;">
            <h2>🔔 Notifications</h2>
            <?php if($unread > 0): ?>
                <span class="notif-badge"><?php echo $unread; ?> new</span>
            <?php endif; ?>
        </div>
        <?php if($unread > 0): ?>
            <form method="post" style="display:inline;margin:0;"><?php echo csrf_field(); ?><button type="submit" name="mark_read" value="1" class="mark-read-btn" style="border:none;cursor:pointer;font-family:inherit;">✓ Mark all as read</button></form>
        <?php endif; ?>
    </div>

    <?php if(empty($notifications)): ?>
        <div class="notif-empty">
            <div class="empty-icon">🔔</div>
            <h3>No notifications yet</h3>
            <p>When your booking requests are approved or rejected, you'll see them here.</p>
        </div>
    <?php else: ?>
        <div class="notif-list">
        <?php foreach($notifications as $n):
            $is_approved  = ($n['status'] === 'approved');
            $is_unread    = (!isset($n['seen']) || $n['seen'] == 0);
            $status_class = $is_approved ? 'approved' : 'rejected';
            $icon         = $is_approved ? '✅' : '❌';
            $status_text  = $is_approved ? 'Approved' : 'Rejected';
            $room         = htmlspecialchars($n['room_name'] ?? 'Room #'.$n['room_id']);
            $date         = date('M d, Y', strtotime($n['date']));
            $start        = date('g:i A', strtotime($n['start_time']));
            $end          = date('g:i A', strtotime($n['end_time']));
        ?>
            <div class="notif-card <?php echo $status_class; ?> <?php echo $is_unread ? 'unread' : ''; ?>">
                <div class="notif-icon <?php echo $status_class; ?>"><?php echo $icon; ?></div>
                <div class="notif-body">
                    <div class="notif-title">Booking <?php echo $status_text; ?></div>
                    <div class="notif-desc">
                        Your booking for <strong><?php echo $room; ?></strong> on 
                        <strong><?php echo $date; ?></strong> from <?php echo $start; ?> to <?php echo $end; ?>
                        has been <strong><?php echo strtolower($status_text); ?></strong> by admin.
                    </div>
                    <div class="notif-meta">
                        <span>📅 <?php echo $date; ?></span>
                        <span>🕐 <?php echo $start; ?> – <?php echo $end; ?></span>
                        <span>🏷️ <?php echo $status_text; ?></span>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>

<?php include_once 'includes/chatbot.php'; ?>
</body>
</html>
