<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// buat running database connection & auto-migration + seeding
require_once __DIR__ . '/migration.php';

// Auto-login kalo cookie Remember Me (user_id) masih aktif
if (!isset($_SESSION['user_id']) && isset($_COOKIE['user_id'])) {
    $cookieUserId = (int) $_COOKIE['user_id'];
    if ($cookieUserId > 0) {
        $cookieStatement = mysqli_prepare($scann, "SELECT id, username, role FROM Users WHERE id = ?");
        mysqli_stmt_bind_param($cookieStatement, "i", $cookieUserId);
        mysqli_stmt_execute($cookieStatement);
        $cookieUser = mysqli_fetch_assoc(mysqli_stmt_get_result($cookieStatement));
        mysqli_stmt_close($cookieStatement);

        if ($cookieUser) {
            $_SESSION['user_id'] = (int) $cookieUser['id'];
            $_SESSION['username'] = $cookieUser['username'];
            $_SESSION['role'] = $cookieUser['role'];
        }
    }
}
?>