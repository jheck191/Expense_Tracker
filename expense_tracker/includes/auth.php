<?php
/**
 * Auth helper functions
 * Include this at the top of any page that needs login protection.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
}

function currentUserId() {
    return $_SESSION['user_id'] ?? null;
}

function currentUserName() {
    return $_SESSION['full_name'] ?? '';
}

function sanitize($conn, $value) {
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}
?>
