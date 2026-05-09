<?php
// Start output buffering to prevent any output issues
ob_start();

// Include config - suppress warnings for session start
include('../includes/config.php');

// Destroy all session data
@session_unset();
@session_destroy();

// Clear output buffer
ob_end_clean();

// Redirect to login page
header("Location: index.php");
exit();
?>