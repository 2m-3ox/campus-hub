<?php
$current_page = basename($_SERVER['PHP_SELF']);
$user_name = $_SESSION['user_name'] ?? 'User';
$role = $_SESSION['role'] ?? 'student';
$user_id = (int) ($_SESSION['user_id'] ?? 0);

$notif_count = 0;
if(isset($conn) && $role === 'student'){
    $notif_count = (int) db_value($conn, "SELECT COUNT(*) FROM bookings WHERE user_id = ? AND status IN ('approved','rejected') AND (seen = 0 OR seen IS NULL)", 'i', $user_id);
}

$initials = strtoupper(substr($user_name, 0, 1));
if(strpos($user_name, ' ') !== false) {
    $parts = explode(' ', $user_name);
    $initials = strtoupper(substr($parts[0], 0, 1) . substr(end($parts), 0, 1));
}
?>
<button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Open navigation menu" aria-expanded="false">&#9776;</button>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<div class="sidebar" id="mainSidebar">
    <div class="sidebar-logo">
        <div style="font-size: 28px; margin-bottom: 4px;">&#127891;</div>
        <div style="font-size: 13px; font-weight: 700; color: #c8c4f0; letter-spacing: 0.5px; line-height: 1.3;">CAMPUS<br>HUB</div>
    </div>
    <nav class="sidebar-nav">
        <?php if($role === 'student'): ?>
        <a href="dashboard.php" class="<?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
            <span class="nav-icon">&#127968;</span> Dashboard
        </a>
        <a href="booking.php" class="<?php echo $current_page == 'booking.php' ? 'active' : ''; ?>">
            <span class="nav-icon">&#128197;</span> Book a Room
        </a>
        <a href="room_calendar.php" class="<?php echo $current_page == 'room_calendar.php' ? 'active' : ''; ?>">
            <span class="nav-icon">&#128467;</span> Room Calendar
        </a>
        <a href="my_bookings.php" class="<?php echo $current_page == 'my_bookings.php' ? 'active' : ''; ?>">
            <span class="nav-icon">&#128203;</span> My Bookings
        </a>
        <a href="report_issue.php" class="<?php echo $current_page == 'report_issue.php' ? 'active' : ''; ?>">
            <span class="nav-icon">&#128295;</span> Report Issue
        </a>
        <a href="feedback.php" class="<?php echo $current_page == 'feedback.php' ? 'active' : ''; ?>">
            <span class="nav-icon">&#11088;</span> Feedback
        </a>
        <a href="notifications.php" class="<?php echo $current_page == 'notifications.php' ? 'active' : ''; ?>" style="display:flex; align-items:center; gap:8px;">
            <span class="nav-icon">&#128276;</span> <span style="flex:1;">Notifications</span>
            <?php if($notif_count > 0): ?>
            <span style="background:#ef4444; color:#fff; font-size:10px; font-weight:700; padding:2px 7px; border-radius:10px;"><?php echo $notif_count; ?></span>
            <?php endif; ?>
        </a>
        <a href="contact.php" class="<?php echo $current_page == 'contact.php' ? 'active' : ''; ?>">
            <span class="nav-icon">&#128222;</span> Contact Us
        </a>
        <a href="settings.php" class="<?php echo $current_page == 'settings.php' ? 'active' : ''; ?>">
            <span class="nav-icon">&#9881;</span> Settings
        </a>
        <?php else: ?>
        <a href="admin_dashboard.php" class="<?php echo $current_page == 'admin_dashboard.php' ? 'active' : ''; ?>">
            <span class="nav-icon">&#127968;</span> Dashboard
        </a>
        <a href="room_calendar.php" class="<?php echo $current_page == 'room_calendar.php' ? 'active' : ''; ?>">
            <span class="nav-icon">&#128467;</span> Room Calendar
        </a>
        <a href="admin_reports.php" class="<?php echo $current_page == 'admin_reports.php' ? 'active' : ''; ?>">
            <span class="nav-icon">&#128295;</span> Reports
        </a>
        <a href="admin_feedback.php" class="<?php echo $current_page == 'admin_feedback.php' ? 'active' : ''; ?>">
            <span class="nav-icon">&#11088;</span> Feedback
        </a>
        <a href="admin_activity.php" class="<?php echo $current_page == 'admin_activity.php' ? 'active' : ''; ?>">
            <span class="nav-icon">&#128737;</span> Activity Log
        </a>
        <a href="settings.php" class="<?php echo $current_page == 'settings.php' ? 'active' : ''; ?>">
            <span class="nav-icon">&#9881;</span> Settings
        </a>
        <?php endif; ?>
    </nav>
    <div class="sidebar-footer">
        <button type="button" class="theme-toggle" id="themeToggle" aria-label="Switch between light and dark mode">
            <span class="tt-light">&#127769; Dark mode</span><span class="tt-dark">&#9728;&#65039; Light mode</span>
        </button>
        <div style="display:flex; align-items:center; gap:10px; margin-bottom:10px;">
            <div style="width:36px; height:36px; border-radius:50%; background:linear-gradient(135deg, #6c3fc5, #8b5cf6); display:flex; align-items:center; justify-content:center; color:#fff; font-weight:600; font-size:14px; border:2px solid rgba(255,255,255,0.2);">
                <?php echo e($initials); ?>
            </div>
            <div style="flex:1;">
                <div style="color:#fff; font-size:13px; font-weight:600;"><?php echo htmlspecialchars($user_name); ?></div>
                <div style="color:#9490b8; font-size:11px; text-transform:capitalize;"><?php echo htmlspecialchars($role); ?></div>
            </div>
        </div>
        <a href="auth/logout.php" style="display:flex; align-items:center; gap:8px; color:#e74c3c; text-decoration:none; font-size:13px; font-weight:500; padding:8px 0;">
            <span>&#128682;</span> Logout
        </a>
    </div>
</div>
<script>
(function() {
    var btn = document.getElementById('mobileMenuBtn');
    var sidebar = document.getElementById('mainSidebar');
    var overlay = document.getElementById('sidebarOverlay');
    if (!btn || !sidebar || !overlay) return;
    function openMenu() {
        sidebar.classList.add('open');
        overlay.classList.add('show');
        document.body.classList.add('menu-open');
        btn.setAttribute('aria-expanded', 'true');
    }
    function closeMenu() {
        sidebar.classList.remove('open');
        overlay.classList.remove('show');
        document.body.classList.remove('menu-open');
        btn.setAttribute('aria-expanded', 'false');
    }
    btn.addEventListener('click', function() {
        if (sidebar.classList.contains('open')) { closeMenu(); } else { openMenu(); }
    });
    overlay.addEventListener('click', closeMenu);
})();
(function() {
    var t = document.getElementById('themeToggle');
    if (!t) return;
    t.addEventListener('click', function() {
        var on = !document.body.classList.contains('dark-mode');
        document.body.classList.toggle('dark-mode', on);
        document.documentElement.classList.toggle('dark-mode', on);
        try { localStorage.setItem('darkMode', on ? '1' : '0'); } catch (e) {}
        var box = document.getElementById('dark-toggle');
        if (box) box.checked = on;
    });
})();
</script>
