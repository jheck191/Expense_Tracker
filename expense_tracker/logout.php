<?php
require_once 'includes/auth.php';

// Destroy session
$_SESSION = array();
session_destroy();

header("Location: login.php");
exit();
?>
