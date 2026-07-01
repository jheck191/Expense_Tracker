<?php
/**
 * Database Connection
 * Update these values if your MySQL setup is different.
 * Default XAMPP settings: host=localhost, user=root, password=""
 */

$host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "expense_tracker";

$conn = new mysqli($host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Use UTF-8
$conn->set_charset("utf8mb4");
?>
