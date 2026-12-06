<?php
require_once __DIR__ . '/includes/session.php';
require_once 'includes/auth_check.php';
header('Location: ' . (($_SESSION['role'] ?? '') === 'admin' ? 'admin_dashboard.php' : 'dashboard.php'));
exit();
