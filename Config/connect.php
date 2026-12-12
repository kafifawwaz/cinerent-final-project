<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$dbName = 'cinerent';

$scann = mysqli_connect($host,$user,$pass);

if (!$scann) {
    die("Database connection failed: " . mysqli_connect_error());
}

mysqli_query($scann, "CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
mysqli_select_db($scann, $dbName);
