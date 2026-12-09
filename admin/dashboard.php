<?php
require_once 'auth_check.php';

// fetch data dari database langsung
$totalFilms   = mysqli_fetch_assoc(mysqli_query($scann, "SELECT COUNT(*) AS total FROM Films"))['total'];
$rentalAktif  = mysqli_fetch_assoc(mysqli_query($scann, "SELECT COUNT(*) AS total FROM Rentals WHERE LOWER(status) != 'returned'"))['total'];
$totalMembers = mysqli_fetch_assoc(mysqli_query($scann, "SELECT COUNT(*) AS total FROM Users WHERE role = 'member'"))['total'];
$totalGenre   = mysqli_fetch_assoc(mysqli_query($scann, "SELECT COUNT(*) AS total FROM Genre"))['total'];
$totalRentals = mysqli_fetch_assoc(mysqli_query($scann, "SELECT COUNT(*) AS total FROM Rentals"))['total'];

$showToast = true;
$username = htmlspecialchars($_SESSION['username']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Cinerent</title>
    <link rel="stylesheet" href="../assets/css/header.css">
    <link rel="stylesheet" href="../assets/css/footer.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <main class="page-container">
        <?php if ($showToast === true) { ?>
            <div class="toast" id="welcome-toast">
                <p>Welcome back, <?= $username ?>!</p>
                <button type="button" onclick="document.getElementById('welcome-toast').style.display='none'">&#x2715;</button>
            </div>
        <?php } ?>

        <h1>Welcome back, <span class="username"><?= $username ?></span></h1>
        <p class="overview">Here's an overview of the CineRent system.</p>

        <div class="stats-container">
            <div class="stat">
                <h2><?= $totalFilms ?></h2>
                <h3>Total Films</h3>
            </div>
            <div class="stat">
                <h2><?= $totalMembers ?></h2>
                <h3>Members</h3>
            </div>
            <div class="stat">
                <h2><?= $totalRentals ?></h2>
                <h3>Total Rentals</h3>
            </div>
            <div class="stat">
                <h2><?= $rentalAktif ?></h2>
                <h3>Active Rentals</h3>
            </div>
            <div class="stat">
                <h2><?= $totalGenre ?></h2>
                <h3>Genres</h3>
            </div>
        </div>

        <div class="quick-access">
            <div class="quick-access-header">
                <span>MANAGEMENT</span>
                <h2>Quick Access</h2>
                <div class="decoration"></div>
            </div>
            <div class="quick-access-links">
                <a href="manage_films.php" class="links"><h3>Manage Films</h3> <?= $totalFilms ?> titles</a>
                <a href="manage_genres.php" class="links"><h3>Manage Genres</h3> <?= $totalGenre ?> categories</a>
                <a href="manage_users.php" class="links"><h3>Manage Users</h3> <?= $totalMembers ?> members</a>
                <a href="manage_rentals.php" class="links"><h3>Manage Rentals</h3> <?= $rentalAktif ?> active</a>
            </div>
        </div>
    </main>

    <?php include '../includes/footer.php'; ?>
</body>
</html>