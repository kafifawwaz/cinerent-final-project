<?php

require_once 'auth_check.php';

// Handler untuk proses pengembalian film (Mark as Returned)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_returned'])) {
    $rentalId = filter_input(INPUT_POST, 'rental_id', FILTER_VALIDATE_INT);

    if ($rentalId) {
        mysqli_begin_transaction($scann);

        try {
            // lock baris rental & mastiin belum berstatus 'returned' (biar ga stok bertambah 2x)
            $checkStmt = mysqli_prepare($scann, "SELECT status FROM Rentals WHERE id = ? FOR UPDATE");
            mysqli_stmt_bind_param($checkStmt, "i", $rentalId);
            mysqli_stmt_execute($checkStmt);
            $rentalData = mysqli_fetch_assoc(mysqli_stmt_get_result($checkStmt));
            mysqli_stmt_close($checkStmt);
            if (!$rentalData) {
                throw new Exception("Rental transaction not found.");
            }
            if (strtolower($rentalData['status']) === 'returned') {
                throw new Exception("This rental has already been marked as returned.");
            }
            // Ubah status jadi 'returned' dan isi returnDate dengan tanggal hari ini
            $updateRental = mysqli_prepare(
                $scann,
                "UPDATE Rentals SET status = 'returned', returnDate = CURDATE() WHERE id = ?"
            );
            mysqli_stmt_bind_param($updateRental, "i", $rentalId);
            mysqli_stmt_execute($updateRental);
            mysqli_stmt_close($updateRental);

            // balikin stok (+1) buat semua film dalam transaksi rental ini
            $restoreStock = mysqli_prepare(
                $scann,
                "UPDATE Films f
                INNER JOIN RentalDetails rd ON f.id = rd.filmId
                SET f.stock = f.stock + 1
                WHERE rd.rentalId = ?"
            );
            mysqli_stmt_bind_param($restoreStock, "i", $rentalId);
            mysqli_stmt_execute($restoreStock);
            mysqli_stmt_close($restoreStock);
            mysqli_commit($scann);
            $_SESSION['admin_rental_message'] = "Rental #$rentalId marked as returned and film stock restored.";
        } catch (Exception $e) {
            mysqli_rollback($scann);
            $_SESSION['admin_rental_error'] = $e->getMessage();
        }
    }
    header("Location: manage_rentals.php");
    exit;
}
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

        <?php if (!empty($_SESSION['admin_rental_message'])) { ?>
            <div class="admin-success" style="background-color: #dcfce7; color: #166534; border: 1px solid #86efac; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px;">
                <?= htmlspecialchars($_SESSION['admin_rental_message']) ?>
            </div>
            <?php unset($_SESSION['admin_rental_message']); ?>
        <?php } ?>

        <?php if (!empty($_SESSION['admin_rental_error'])) { ?>
            <div class="admin-error">
                <?= htmlspecialchars($_SESSION['admin_rental_error']) ?>
            </div>
            <?php unset($_SESSION['admin_rental_error']); ?>
        <?php } ?>

        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Member</th>
                        <th>Films</th>
                        <th>Borrow Date</th>
                        <th>Due Date</th>
                        <th>Return Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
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
                                <td>
                                    <?php if (!$isReturned) { ?>
                                        <form action="manage_rentals.php" method="POST" style="display: inline;" onsubmit="return confirm('Mark rental #<?php echo (int) $row['id']; ?> as returned?');">
                                            <input type="hidden" name="rental_id" value="<?php echo (int) $row['id']; ?>">
                                            <button type="submit" name="mark_returned" class="primary-button" style="padding: 6px 12px; font-size: 0.85rem;">
                                                &#10003; Mark as Returned
                                            </button>
                                        </form>
                                    <?php } else { ?>
                                        <span class="cell-subtext">Completed</span>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php } ?>
                    <?php } else { ?>
                        <tr>
                            <td colspan="8" style="text-align: center;">No rental transactions found.</td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </main>

    <?php include '../includes/footer.php'; ?>
</body>
</html>
