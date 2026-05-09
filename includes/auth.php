<?php
// Include config which handles session start
include('config.php');

// Admin login check
function requireAdminLogin() {
    if (!isset($_SESSION['admin_id'])) {
        redirect("admin/index.php");
    }
}

// User login check  
function requireUserLogin() {
    if (!isset($_SESSION['user_id'])) {
        redirect("login.php");
    }
}

// Check if user is logged in (for user pages)
if (strpos($_SERVER['PHP_SELF'], '/user/') !== false && !isset($_SESSION['user_id'])) {
    redirect("../login.php");
}

// Check if admin is logged in (for admin pages)
if (strpos($_SERVER['PHP_SELF'], '/admin/') !== false && !isset($_SESSION['admin_id'])) {
    redirect("index.php");
}
?>