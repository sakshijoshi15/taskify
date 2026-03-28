<?php
session_start();
session_destroy();

session_start();
$_SESSION['flash_message'] = "You have been logged out successfully.";
$_SESSION['flash_type'] = "info";
header("Location: login.php");
exit;
?>
