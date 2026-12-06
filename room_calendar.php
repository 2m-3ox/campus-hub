<?php
require_once __DIR__ . '/includes/session.php';
require_once 'includes/db.php';
require_once 'includes/auth_check.php';

$user_id   = (int) $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$is_admin  = ($_SESSION['role'] ?? '') === 'admin';

$rooms = db_all($conn, "SELECT id, name, location, capacity FROM rooms ORDER BY id");
$room_ids = array_map(fn($r) => (int) $r['id'], $rooms);

$room_id = (int) ($_GET['room_id'] ?? 0);
if (!in_array($room_id, $room_ids, true)) {
    $room_id = $room_ids[0] ?? 0;
}

// Week starts on Monday. ?week=YYYY-MM-DD picks any day in the wanted week.
$week_param = $_GET['week'] ?? '';
$base = preg_match('/^\d{4}-\d{2}-\d{2}$/', $week_param) ? strtotime($week_param) : time();
if ($base === false) { $base = time(); }
$monday = strtotime('monday this week', $base);
$days = [];
for ($i = 0; $i < 7; $i++) { $days[] = date('Y-m-d', strtotime("+$i day", $monday)); }
$prev_week = date('Y-m-d', strtotime('-7 day', $monday));
$next_week = date('Y-m-d', strtotime('+7 day', $monday));

$open_hour  = 8;   // first slot 08:00
$close_hour = 20;  // last slot ends 20:00

$bookings = $room_id ? db_all($conn,
    "SELECT user_id, date, start_time, end_time, status, purpose FROM bookings
     WHERE room_id = ? AND date BETWEEN ? AND ? AND status IN ('pending','approved')
     ORDER BY date, start_time",
    'iss', $room_id, $days[0], $days[6]) : [];

// cell[date][hour] = booking that overlaps that hour
$cell = [];
foreach ($bookings as $b) {
    $s = (int) substr($b['start_time'], 0, 2) * 60 + (int) substr($b['start_time'], 3, 2);
    $e = (int) substr($b['end_time'], 0, 2) * 60 + (int) substr($b['end_time'], 3, 2);
    for ($h = $open_hour; $h < $close_hour; $h++) {
        if ($s < ($h + 1) * 60 && $e > $h * 60 && !isset($cell[$b['date']][$h])) {
            $cell[$b['date']][$h] = $b + ['first' => ($s >= $h * 60 || $h === $open_hour)];
        }
    }
}

$current_room = null;
foreach ($rooms as $r) { if ((int) $r['id'] === $room_id) { $current_room = $r; } }
$today = date('Y-m-d');
$now_hour = (int) date('G');
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Room Calendar - Campus Hub</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css?v=9">
<style>
.cal-controls{display:flex;flex-wrap:wrap;gap:12px;align-items:center;justify-content:space-between;margin-bottom:16px}
.cal-controls form{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
.cal-controls select{padding:10px 14px;border:1.5px solid var(--gray-200);border-radius:10px;font:500 14px 'Poppins',sans-serif;color:var(--text);background:var(--gray-100);min-width:240px}
.week-nav{display:flex;gap:8px;align-items:center;font-size:14px;font-weight:600}
.legend{display:flex;gap:16px;flex-wrap:wrap;font-size:12px;color:var(--gray-700);margin-bottom:14px}
.legend span{display:inline-flex;align-items:center;gap:6px}
.legend i{width:14px;height:14px;border-radius:4px;display:inline-block}
.cal-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch}
.cal{width:100%;min-width:760px;border-collapse:separate;border-spacing:4px;table-layout:fixed}
.cal th{background:none;padding:6px 4px;text-align:center;font-size:12px;color:var(--gray-700);text-transform:none;letter-spacing:0}
.cal th.today{color:var(--primary)}
.cal th small{display:block;font-weight:500;color:var(--gray-500)}
.cal td{padding:0;border:none;height:44px}
.cal tr:hover td{background:none}
.cal td.hour{width:60px;font-size:12px;color:var(--gray-500);text-align:right;padding-right:6px;vertical-align:top}
.slot{display:flex;align-items:center;justify-content:center;height:100%;border-radius:8px;font-size:11px;font-weight:600;text-decoration:none;line-height:1.2;padding:2px 4px;text-align:center;overflow:hidden}
.slot.free{background:#eef9f4;color:#1D9E75;border:1px dashed #9fe1cb}
.slot.free:hover{background:#1D9E75;color:#fff}
.slot.past{background:#f1f0f7;color:#c3c0d8}
.slot.busy{background:#fdecea;color:#a32d2d}
.slot.pending{background:#fef3e2;color:#b07d0a}
.slot.mine{background:#e8e6ff;color:#3C3489;border:1.5px solid #7F77DD}
.legend .l-free{background:#eef9f4;border:1px dashed #9fe1cb}.legend .l-busy{background:#fdecea}.legend .l-pending{background:#fef3e2}.legend .l-mine{background:#e8e6ff;border:1.5px solid #7F77DD}.legend .l-past{background:#f1f0f7}
.room-meta{font-size:13px;color:var(--gray-500)}
body.dark-mode .cal-controls select{background:#2d2460;border-color:#3d3580;color:#e0ddf5}
body.dark-mode .slot.free{background:rgba(29,158,117,.14);border-color:rgba(29,158,117,.5);color:#5fd3a9}
body.dark-mode .slot.past{background:#1f1b3a;color:#4d4775}
body.dark-mode .slot.busy{background:rgba(231,76,60,.18);color:#ff9b8f}
body.dark-mode .slot.pending{background:rgba(243,156,18,.18);color:#ffd36f}
body.dark-mode .slot.mine{background:rgba(127,119,221,.25);color:#e0ddf5}
body.dark-mode .cal th,body.dark-mode .legend{color:#b9b4dc}
@media (max-width:768px){
  .cal{min-width:560px;border-spacing:3px}
  .cal td.hour{width:42px;font-size:11px}
  .cal td{height:40px}
  .slot{font-size:10px}
  .cal-controls form,.cal-controls select{width:100%;min-width:0}
  .week-nav{width:100%;flex-wrap:wrap;justify-content:space-between}
  .week-nav span{order:-1;width:100%;text-align:center}
}
</style>
</head>
<body><script>if(localStorage.getItem("darkMode")==="1"){document.documentElement.classList.add("dark-mode");document.addEventListener("DOMContentLoaded",function(){document.body.classList.add("dark-mode");});}</script>
<?php include 'includes/sidebar.php'; ?>
<div class="main-content">
  <div class="topbar">
    <div class="topbar-left"><h2>Room Calendar</h2><p>See when a room is free, then click a slot to book it</p></div>
    <div class="topbar-right"><div class="topbar-user"><div class="topbar-avatar"><?php echo e(strtoupper(substr($user_name,0,1))); ?></div><?php echo e($user_name); ?></div></div>
  </div>

  <div class="card">
    <div class="cal-controls">
      <form method="GET" action="room_calendar.php">
        <input type="hidden" name="week" value="<?php echo e($days[0]); ?>">
        <label for="room_id" class="room-meta">Room</label>
        <select name="room_id" id="room_id" onchange="this.form.submit()">
          <?php foreach ($rooms as $r): ?>
          <option value="<?php echo (int) $r['id']; ?>" <?php echo (int) $r['id'] === $room_id ? 'selected' : ''; ?>><?php echo e($r['name']); ?></option>
          <?php endforeach; ?>
        </select>
        <noscript><button class="btn btn-primary btn-sm">Show</button></noscript>
      </form>
      <div class="week-nav">
        <a class="btn btn-secondary btn-sm" href="?room_id=<?php echo $room_id; ?>&amp;week=<?php echo e($prev_week); ?>" aria-label="Previous week">&#8249; Prev</a>
        <span><?php echo date('d M', strtotime($days[0])) . ' &ndash; ' . date('d M Y', strtotime($days[6])); ?></span>
        <a class="btn btn-secondary btn-sm" href="?room_id=<?php echo $room_id; ?>&amp;week=<?php echo e($next_week); ?>" aria-label="Next week">Next &#8250;</a>
        <a class="btn btn-secondary btn-sm" href="?room_id=<?php echo $room_id; ?>">This week</a>
      </div>
    </div>
    <?php if ($current_room): ?>
    <p class="room-meta" style="margin-bottom:12px;">&#128205; <?php echo e($current_room['location']); ?> &middot; Capacity <?php echo (int) $current_room['capacity']; ?></p>
    <?php endif; ?>
    <div class="legend">
      <span><i class="l-free"></i>Free (click to book)</span>
      <span><i class="l-busy"></i>Booked</span>
      <span><i class="l-pending"></i>Awaiting approval</span>
      <span><i class="l-mine"></i>Your booking</span>
      <span><i class="l-past"></i>Past</span>
    </div>
    <div class="cal-wrap">
      <table class="cal" aria-label="Weekly bookings for the selected room">
        <thead><tr><th></th>
          <?php foreach ($days as $d): ?>
          <th class="<?php echo $d === $today ? 'today' : ''; ?>"><?php echo date('D', strtotime($d)); ?><small><?php echo date('d M', strtotime($d)); ?></small></th>
          <?php endforeach; ?>
        </tr></thead>
        <tbody>
        <?php for ($h = $open_hour; $h < $close_hour; $h++):
            $from = sprintf('%02d:00', $h); $to = sprintf('%02d:00', $h + 1); ?>
          <tr>
            <td class="hour"><?php echo $from; ?></td>
            <?php foreach ($days as $d):
                $b = $cell[$d][$h] ?? null;
                $past = $d < $today || ($d === $today && $h <= $now_hour);
                if ($b):
                    $mine = (int) $b['user_id'] === $user_id;
                    $cls = $mine ? 'mine' : ($b['status'] === 'pending' ? 'pending' : 'busy');
                    $label = $mine ? 'Yours (' . $b['status'] . ')' : ($b['status'] === 'pending' ? 'Awaiting approval' : 'Booked');
                    $title = substr($b['start_time'],0,5) . '–' . substr($b['end_time'],0,5) . ' ' . $label . ($mine || $is_admin ? ': ' . $b['purpose'] : ''); ?>
              <td><div class="slot <?php echo $cls; ?>" title="<?php echo e($title); ?>"><?php echo $b['first'] ? e($label) : '&nbsp;'; ?></div></td>
            <?php elseif ($past): ?>
              <td><div class="slot past" aria-hidden="true"></div></td>
            <?php elseif ($is_admin): ?>
              <td><div class="slot free" title="Free">Free</div></td>
            <?php else: ?>
              <td><a class="slot free" href="booking.php?room_id=<?php echo $room_id; ?>&amp;date=<?php echo $d; ?>&amp;start_time=<?php echo $from; ?>&amp;end_time=<?php echo $to; ?>" title="Book <?php echo $from . '–' . $to . ' on ' . date('D d M', strtotime($d)); ?>">+ Book</a></td>
            <?php endif; ?>
            <?php endforeach; ?>
          </tr>
        <?php endfor; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include_once 'includes/chatbot.php'; ?>
</body></html>
