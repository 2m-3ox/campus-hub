<?php
session_start();
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/auth_check.php';
header('Location: ../dashboard.php');
exit();
?>