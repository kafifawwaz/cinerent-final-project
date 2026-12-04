<?php
include './Config/database.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$error = '';

$cartQuery = "SELECT Films.id, Films.title, Films. director, Films.releaseYear, Films.stock, Films.imageURL
            FROM CartItems
            JOIN Films ON CartItems.filmId = Films.id
            WHERE CartItems.userId = ?";

$stmt = mysqli_prepare($scann, $cartQuery);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$cartItems = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['confirm_checkout'])) {
    $duration = filter_input(INPUT_POST, 'duration', FILTER_VALIDATE_INT);
    $allowedDurations = [3, 7, 14];

    if (!$duration || !in_array($duration, $allowedDurations, true)) {
        $error = "Please select a valid rental duration";
    } else if (count($cartItems) === 0) {
        $error = "Your cart is empty";
    } else {
        mysqli_begin_transaction($scann);

        try {
            // lock dan validate stok terbaru tiap film di cart 
            $lockStmt = mysqli_prepare($scann, "SELECT title, stock FROM Films WHERE id = ? FOR UPDATE");
            foreach ($cartItems as $item) {
                mysqli_stmt_bind_param($lockStmt, "i", $item['id']);
                mysqli_stmt_execute($lockStmt);
                $latestFilm = mysqli_fetch_assoc(mysqli_stmt_get_result($lockStmt));

                if (!$latestFilm || $latestFilm['stock'] <= 0) {
                    throw new Exception("Sorry, '". $item['title'] . "' is out of stock.");
                }
            }
            mysqli_stmt_close($lockStmt);

            // calculate : tanggal pinjam n jatuh tempo nya
            $borrowedDate = date('Y-m-d');
            $dueDate = date('Y-m-d', strtotime("+$duration days"));
            $status = 'borrowed';

            $rentalStmt = mysqli_prepare($scann, "INSERT INTO Rentals (userId, borrowDate, dueDate, status) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($rentalStmt, "isss", $user_id, $borrowedDate, $dueDate, $status);
            mysqli_stmt_execute($rentalStmt);
            $rentalId = mysqli_insert_id($scann);
            mysqli_stmt_close($rentalStmt);

            // Simpen ke rentalDetails dan bakal kurangi stock di Films nya
            $detailStmt = mysqli_prepare($scann, "INSERT INTO RentalDetails (rentalId, filmId) VALUES (?, ?)");
            $updateStockStmt = mysqli_prepare($scann, "UPDATE Films SET stock = stock - 1 WHERE id = ?");

            foreach ($cartItems as $item) {
                mysqli_stmt_bind_param($detailStmt, "ii", $rentalId, $item['id']);
                mysqli_stmt_execute($detailStmt);

                mysqli_stmt_bind_param($updateStockStmt, "i", $item['id']);
                mysqli_stmt_execute($updateStockStmt);
            }
            mysqli_stmt_close($detailStmt);
            mysqli_stmt_close($updateStockStmt);

            // logik buat kosongin cartItems si user
            $clearCartStmt = mysqli_prepare($scann, "DELETE FROM CartItems WHERE userId = ?");
            mysqli_stmt_bind_param($clearCartStmt, "i", $user_id);
            mysqli_stmt_execute($clearCartStmt);
            mysqli_stmt_close($clearCartStmt);

            mysqli_commit($scann);

            header("Location: my_rentals.php");
            exit;
        } catch (Exception $e) {
            mysqli_rollback($scann);
            $error = $e->getMessage();
        }
    }    
} 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - CineRent</title>
    <link rel="stylesheet" href="./assets/css/header.css">
    <link rel="stylesheet" href="./assets/css/footer.css">
    <link rel="stylesheet" href="./assets/css/style.css">
    <link rel="stylesheet" href="./assets/css/checkout.css">
</head>
<body>
    <?php include './includes/header.php'; ?>
    <main class="checkout-container">
        <div class="checkout-header">
            <h1>Checkout Confirmation</h1>
            <a href="cart.php" class="back-link">&larr; Back to Cart</a>
        </div>

        <?php if (!empty($error)) { ?>
            <div class="checkout-error"><?php echo htmlspecialchars($error); ?></div>
        <?php } ?>

        <?php if (count($cartItems) > 0) { ?>
            <h3 class="checkout-section-title">Films to Rent (<?php echo count($cartItems); ?>)</h3>
            <div class="checkout-list">
                <?php foreach ($cartItems as $item) { ?>
                    <div class="checkout-item">
                        <img class="checkout-item-poster" src="<?php echo htmlspecialchars($item['imageURL'] ?? ''); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>">
                        <div class="checkout-item-info">
                            <h3 class="checkout-item-title"><?php echo htmlspecialchars($item['title']); ?></h3>
                            <p class="checkout-item-meta"><?php echo htmlspecialchars($item['director']); ?> &middot; <?php echo $item['releaseYear']; ?></p>
                        </div>
                    </div>
                <?php } ?>
            </div>

            <form action="checkout.php" method="POST" class="checkout-form">
                <label for="duration">Select Rental Duration</label>
                <select name="duration" id="duration" required>
                    <option value="3">3 Days (Due: <?php echo date('d M Y', strtotime('+3 days')); ?>)</option>
                    <option value="7" selected>7 Days (Due: <?php echo date('d M Y', strtotime('+7 days')); ?>)</option>
                    <option value="14">14 Days (Due: <?php echo date('d M Y', strtotime('+14 days')); ?>)</option>
                </select>
                <button type="submit" name="confirm_checkout" class="confirm-button">&#10003; Confirm &amp; Rent Now</button>
            </form>
        <?php } else { ?>
            <div class="empty-checkout">
                <p>No items to checkout.</p>
                <a href="catalog.php" class="primary-button">Browse Catalog</a>
            </div>
        <?php } ?>
    </main>
    <?php include './includes/footer.php'; ?>
</body>
</html>

