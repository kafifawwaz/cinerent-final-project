<?php

include './Config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if (($_SESSION['role'] ?? '') === 'admin') {
    header("Location: admin/dashboard.php");
    exit;
}

$userId = (int) $_SESSION['user_id'];

$query = "SELECT Rentals.id, Rentals.borrowDate, Rentals.dueDate, Rentals.returnDate, Rentals.status,
        GROUP_CONCAT(Films.title SEPARATOR '||') AS filmList
        FROM Rentals
        JOIN RentalDetails ON Rentals.id = RentalDetails.rentalId
        JOIN Films ON RentalDetails.filmId = Films.id
        WHERE Rentals.userId = ?
        GROUP BY Rentals.id, Rentals.borrowDate, Rentals.dueDate,
        Rentals.returnDate, Rentals.status
        ORDER BY Rentals.id DESC";

$stmt = mysqli_prepare($scann, $query);
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$rentals = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Rentals - CineRent</title>
    <link rel="stylesheet" href="./assets/css/header.css">
    <link rel="stylesheet" href="./assets/css/footer.css">
    <link rel="stylesheet" href="./assets/css/style.css">
    <link rel="stylesheet" href="./assets/css/my_rentals.css">
</head>
<body>
    <?php include './includes/header.php'; ?>
    <main class="rentals-container">
        <div class="rentals-header">
            <h1>My Rentals</h1>
            <p>Your full rental history</p>
        </div>

        <?php if (count($rentals) > 0) { ?>
            <div class="rentals-list">
                <?php foreach ($rentals as $rental) { ?>
                    <?php
                        $isReturned = strtolower($rental['status']) === 'returned';
                        $films = !empty($rental['filmList']) ? explode('||', $rental['filmList']) : [];
                    ?>
                    <div class="rental-card">
                        <div class="rental-meta">
                            <span class="rental-id">RENTAL #<?php echo $rental['id']; ?></span>
                            <p class="rental-dates">
                                Borrowed: <strong><?php echo date('d M Y', strtotime($rental['borrowDate'])); ?></strong>
                                &middot; Due: <strong><?php echo date('d M Y', strtotime($rental['dueDate'])); ?></strong>
                                &middot; Returned: <strong><?php echo !empty($rental['returnDate']) ? date('d M Y', strtotime($rental['returnDate'])) : '-'; ?></strong>
                            </p>
                            <?php if ($isReturned) { ?>
                                <span class="rental-status status-returned">&#10003; Returned</span>
                            <?php } else { ?>
                                <span class="rental-status status-active">&#9654; Active</span>
                            <?php } ?>
                        </div>

                        <div class="rental-films">
                            <?php foreach ($films as $filmTitle) { ?>
                                <div class="rental-film-item"><?php echo htmlspecialchars($filmTitle); ?></div>
                            <?php } ?>
                        </div>
                    </div>
                <?php } ?>
            </div>
        <?php } else { ?>
            <div class="empty-rentals">
                <p>You haven't rented anything yet.</p>
                <a href="catalog.php" class="browse-button">Browse Films</a>
            </div>
        <?php } ?>
    </main>
    <?php include './includes/footer.php'; ?>
</body>
</html>
