<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = 'localhost';
$user = 'root';
$pass = "";
$db = 'cinerent';

$scann = mysqli_connect($host,$user,$pass,$db);

if (!$scann) {
    die("Connection Failed: ". mysqli_connect_error());
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) && isset9($_COOKIE['user_id'])) {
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