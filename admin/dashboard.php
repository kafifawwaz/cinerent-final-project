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
$totalMembers = 11; // logika blm ada
$totalGenre = 18; // logika blm ada
$totalRentals = 4; //logika blm ada


// ambil semua film + nama genre
$filmQuery = "SELECT Films.*, Genre.name AS genreName
            FROM Films
            JOIN Genre ON Films.genreId = Genre.id
            ORDER BY Films.id DESC"; 
$filmResult = mysqli_query($scann, $filmQuery);


$showToast = true;
$username = $userSekarang['username']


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
    <?php include '../includes/header.php' ?>

    <main class="page-container">
        <?php 
        if($showToast === true) {
            echo <<<HTML
            <div class="toast">
                <p>
                    Welcome back, $username!
                </p>
                <button>
                    &#x2715
                </button>
            </div>
            HTML;
        }
        ?>

        <h1>Welcome back, <span class="username"><?= $username ?></span></h1>
        <p class="overview">Here's an overview of the CineRent system.</p>

        <div class="stats-container">
            <div class="stat">
                <h2>
                    <?= $totalFilms ?>
                </h2>
                <h3>Total Films</h3>
            </div>
            <div class="stat">
                <h2>
                    <?= $totalMembers ?>
                </h2>
                <h3>
                    Members
                </h3>
            </div>
            <div class="stat">
                <h2>
                    <?= $totalRentals ?>
                </h2>
                <h3>
                    Total Rentals
                </h3>
            </div>
            <div class="stat">
                <h2>
                    <?= $rentalAktif ?>
                </h2>
                <h3>
                    Active Rentals
                </h3>
            </div>
            <div class="stat">
                <h2>
                    <?= $totalGenre ?>
                </h2>
                <h3>
                    Genres
                </h3>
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

    <?php include '../includes/footer.php' ?>
</body>
</html>