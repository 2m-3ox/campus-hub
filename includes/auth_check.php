<?php
// includes/auth_check.php — Protect pages from unauthenticated access
if(!isset($_SESSION['user_id'])){
    header("Location: auth/login.php");
    exit();
}
?>
