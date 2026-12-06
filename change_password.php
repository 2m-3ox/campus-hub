<?php
session_start();
require_once 'includes/auth_check.php';
header('Location: settings.php');
exit();
?>
