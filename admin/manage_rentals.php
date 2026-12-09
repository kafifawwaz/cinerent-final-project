<?php

require_once 'auth_check.php';

$query = "SELECT Rentals.id, Users.username, Users.email, Rentals.borrowDate, Rentals.dueDate, Rentals.returnDate, 
        Rentals.status, GROUP_CONCAT(Films.title SEPARATOR '||') AS film_list
        FROM Rentals
        JOIN Users
        ON Rentals.userId = Users.id
        LEFT JOIN RentalDetails
        ON Rentals.id = RentalDetails.rentalId
        LEFT JOIN Films
        ON RentalDetails.filmId = Films.id
        GROUP BY Rentals.id, Users.username, Users.email, Rentals.borrowDate, Rentals.dueDate, Rentals.returnDate, Rentals.status
        ORDER BY Rentals.id";

$result = mysqli_query($scann, $query);
if (!$result) {
    die("Query Failed: " . mysqli_error($scann));       
}
$total_rentals = mysqli_num_rows($result);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Rentals - CineRent</title>
    <link rel="stylesheet" href="../assets/css/header.css">
    <link rel="stylesheet" href="../assets/css/footer.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <main class="admin-container">
        <div class="admin-header">
            <div class="admin-header-text">
                <h1>Manage Rentals</h1>
                <p><?php echo $total_rentals; ?> total transactions</p>
            </div>
            <a href="dashboard.php" class="secondary-button">&larr; Dashboard</a>
        </div>

        <div class="admin-table-wrap">
            <table class="admin-table">
                <tr>
                    <th>ID</th>
                    <th>Member</th>
                    <th>Films</th>
                    <th>Borrow Date</th>
                    <th>Due Date</th>
                    <th>Return Date</th>
                    <th>Status</th>
                </tr>

                <?php if ($total_rentals > 0) { ?>
                    <?php while ($row = mysqli_fetch_assoc($result)) { ?>
                        <?php
                            $isReturned = strtolower($row['status']) === 'returned';
                            $films = !empty($row['film_list']) ? explode('||', $row['film_list']) : [];
                        ?>
                        <tr>
                            <td><?php echo (int) $row['id']; ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($row['username']); ?></strong>
                                <div class="cell-subtext"><?php echo htmlspecialchars($row['email']); ?></div>
                            </td>
                            <td>
                                <div class="film-chips">
                                    <?php foreach ($films as $filmTitle) { ?>
                                        <span class="film-chip"><?php echo htmlspecialchars($filmTitle); ?></span>
                                    <?php } ?>
                                </div>
                            </td>
                            <td><?php echo $row['borrowDate'] ? date('d M Y', strtotime($row['borrowDate'])) : '-'; ?></td>
                            <td><?php echo $row['dueDate'] ? date('d M Y', strtotime($row['dueDate'])) : '-'; ?></td>
                            <td><?php echo $row['returnDate'] ? date('d M Y', strtotime($row['returnDate'])) : '-'; ?></td>
                            <td>
                                <span class="<?php echo $isReturned ? 'badge-returned' : 'badge-active'; ?>">
                                    <?php echo $isReturned ? 'Returned' : 'Active'; ?>
                                </span>
                            </td>
                        </tr>
                    <?php } ?>
                <?php } else { ?>
                    <tr>
                        <td colspan="7" style="text-align: center;">No rental transactions found.</td>
                    </tr>
                <?php } ?>
            </table>
        </div>
    </main>

    <?php include '../includes/footer.php'; ?>
</body>
</html>