<?php
require_once __DIR__ . '/../Config/database.php';

// cek login n mastiin role itu admin
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$userId = (int) $_SESSION['user_id'];
$role = mysqli_prepare($scann, "SELECT username, role FROM Users WHERE id = ?");
mysqli_stmt_bind_param($role, "i", $userId);
mysqli_stmt_execute($role);
$userSekarang = mysqli_fetch_assoc(mysqli_stmt_get_result($role));
mysqli_stmt_close($role);

if (!$userSekarang || $userSekarang['role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

$message = '';

// buat hapus film
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_film'])) {
    $hapusId = filter_input(INPUT_POST, 'film_id', FILTER_VALIDATE_INT);
    if ($hapusId) {
        $hapus = mysqli_prepare($scann, "DELETE FROM Films WHERE id = ?");
        mysqli_stmt_bind_param($hapus, "i", $hapusId);
        if (mysqli_stmt_execute($hapus)) {
            $message = "Film berhasil di hapus";
        } else {
            $message = "Gagal menghapus film";
        }
        mysqli_stmt_close($hapus);
    }
}

// ringkasan data yang ada
$totalFilms = mysqli_fetch_assoc(mysqli_query($scann, "SELECT COUNT(*) AS total FROM Films"))['total'];
$totalStok = mysqli_fetch_assoc(mysqli_query($scann, "SELECT COALESCE(SUM(stock), 0) AS total FROM Films"))['total'];
$rentalAktif = mysqli_fetch_assoc(mysqli_query($scann, "SELECT COUNT(*) AS total FROM Rentals WHERE status = 'borrowed'"))['total'];

// ambil semua film + nama genre
$filmQuery = "SELECT Films.*, Genre.name AS genreName
            FROM Films
            JOIN Genre ON Films.genreId = Genre.id
            ORDER BY Films.id DESC"; 
$filmResult = mysqli_query($scann, $filmQuery);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Cinerent</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    
</body>
</html>