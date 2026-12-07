<?php

include './Config/database.php';

$_SESSION = [];
session_destroy();

if (isset($_COOKIE['user_id'])) {
    setcookie('user_id', '', time() - 3600, "/");
}

header("Location: login.php");
exit;
?>