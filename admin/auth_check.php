<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../Config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$authUserId = (int) $_SESSION['user_id'];
$authStatement = mysqli_prepare($scann, 
                "SELECT username, role FROM Users WHERE id = ?");
mysqli_stmt_bind_param($authStatement, "i", $authUserId);
mysqli_stmt_execute($authStatement);
$authUser = mysqli_fetch_assoc(mysqli_stmt_get_result($authStatement));
mysqli_stmt_close($authStatement);

if (!$authUser || $authUser['role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

$_SESSION['username'] = $authUser['username'];
$_SESSION['role'] = $authUser['role'];