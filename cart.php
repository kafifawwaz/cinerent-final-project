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

$user_id = (int) $_SESSION['user_id'];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $filmId = filter_input(INPUT_POST, 'filmId', FILTER_VALIDATE_INT);

    if (isset($_POST['add_to_cart']) && $filmId) {
        $stockStatement = mysqli_prepare($scann, "SELECT stock FROM Films WHERE id = ?");
        mysqli_stmt_bind_param($stockStatement, "i", $filmId);
        mysqli_stmt_execute($stockStatement);
        $filmData = mysqli_fetch_assoc(mysqli_stmt_get_result($stockStatement));
        mysqli_stmt_close($stockStatement);

        if ($filmData && $filmData['stock'] > 0) {
            $checkStatement = mysqli_prepare($scann, "SELECT filmId FROM CartItems WHERE userId = ? AND filmId = ?");
            mysqli_stmt_bind_param($checkStatement, "ii", $user_id, $filmId);
            mysqli_stmt_execute($checkStatement);
            $cartResult = mysqli_stmt_get_result($checkStatement);

            if (mysqli_num_rows($cartResult) == 0) {
                $insertStatement = mysqli_prepare($scann, "INSERT INTO CartItems (userId, filmId) VALUES (?, ?)");
                mysqli_stmt_bind_param($insertStatement, "ii", $user_id, $filmId);
                mysqli_stmt_execute($insertStatement);
                mysqli_stmt_close($insertStatement);
                $_SESSION['cart_message'] = "Film added to cart.";
            } else {
                $_SESSION['cart_message'] = "Film is already in your cart.";
            }
            mysqli_stmt_close($checkStatement);
        } else {
            $_SESSION['cart_error'] = "Film is out of stock.";
        }

        header("Location: cart.php");
        exit;
    }

    if (isset($_POST['remove_from_cart']) && $filmId) {
        $delStatement = mysqli_prepare($scann, "DELETE FROM CartItems WHERE userId = ? AND filmId = ?");
        mysqli_stmt_bind_param($delStatement, "ii", $user_id, $filmId);
        mysqli_stmt_execute($delStatement);
        mysqli_stmt_close($delStatement);
        $_SESSION['cart_message'] = "Film removed from cart.";

        header("Location: cart.php");
        exit;
    }

    if (isset($_POST['confirm_checkout'])) {
        mysqli_begin_transaction($scann);

        try {
            $lockQuery = "SELECT Films.id, Films.title, Films.stock
                          FROM CartItems
                          JOIN Films ON CartItems.filmId = Films.id
                          WHERE CartItems.userId = ?
                          FOR UPDATE";
            $lockStmt = mysqli_prepare($scann, $lockQuery);
            mysqli_stmt_bind_param($lockStmt, "i", $user_id);
            mysqli_stmt_execute($lockStmt);
            $checkoutItems = mysqli_fetch_all(mysqli_stmt_get_result($lockStmt), MYSQLI_ASSOC);
            mysqli_stmt_close($lockStmt);

            if (count($checkoutItems) === 0) {
                throw new Exception("Your cart is empty.");
            }

            foreach ($checkoutItems as $item) {
                if ((int) $item['stock'] <= 0) {
                    throw new Exception("Sorry, '" . $item['title'] . "' is out of stock. Please remove it before checkout.");
                }
            }

            $borrowedDate = date('Y-m-d');
            $dueDate = date('Y-m-d', strtotime('+7 days'));
            $status = 'borrowed';

            $rentalStmt = mysqli_prepare($scann, "INSERT INTO Rentals (userId, borrowDate, dueDate, status) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($rentalStmt, "isss", $user_id, $borrowedDate, $dueDate, $status);
            mysqli_stmt_execute($rentalStmt);
            $rentalId = mysqli_insert_id($scann);
            mysqli_stmt_close($rentalStmt);

            $detailStmt = mysqli_prepare($scann, "INSERT INTO RentalDetails (rentalId, filmId) VALUES (?, ?)");
            $updateStockStmt = mysqli_prepare($scann, "UPDATE Films SET stock = stock - 1 WHERE id = ?");

            foreach ($checkoutItems as $item) {
                $checkoutFilmId = (int) $item['id'];
                mysqli_stmt_bind_param($detailStmt, "ii", $rentalId, $checkoutFilmId);
                mysqli_stmt_execute($detailStmt);

                mysqli_stmt_bind_param($updateStockStmt, "i", $checkoutFilmId);
                mysqli_stmt_execute($updateStockStmt);
            }
            mysqli_stmt_close($detailStmt);
            mysqli_stmt_close($updateStockStmt);

            $clearCartStmt = mysqli_prepare($scann, "DELETE FROM CartItems WHERE userId = ?");
            mysqli_stmt_bind_param($clearCartStmt, "i", $user_id);
            mysqli_stmt_execute($clearCartStmt);
            mysqli_stmt_close($clearCartStmt);

            mysqli_commit($scann);

            header("Location: my_rentals.php");
            exit;
        } catch (Exception $e) {
            mysqli_rollback($scann);
            $_SESSION['cart_error'] = $e->getMessage();
            header("Location: cart.php");
            exit;
        }
    }

    header("Location: cart.php");
    exit;
}

$message = $_SESSION['cart_message'] ?? '';
$error = $_SESSION['cart_error'] ?? '';
unset($_SESSION['cart_message'], $_SESSION['cart_error']);

$cartQuery = "SELECT Films.id, Films.title, 
            Films.director, Films.releaseYear, Films.stock, Films.imageURL, Genre.name AS genreName, CartItems.addedDate
            FROM CartItems
            JOIN Films ON CartItems.filmId = Films.id
            JOIN Genre ON Films.genreId = Genre.id
            WHERE CartItems.userId = ?";
$stmt = mysqli_prepare($scann, $cartQuery);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$cartItems = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

$hasOutOfStock = false;
foreach ($cartItems as $item) {
    if ((int) $item['stock'] <= 0) {
        $hasOutOfStock = true;
        break;
    }
}
?> 
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Cart - CineRent</title>
    <link rel="stylesheet" href="./assets/css/header.css">
    <link rel="stylesheet" href="./assets/css/footer.css">
    <link rel="stylesheet" href="./assets/css/style.css">
    <link rel="stylesheet" href="./assets/css/cart.css">
</head>
<body>
    <?php include './includes/header.php'; ?>
    <main class="cart-container">
        <div class="cart-header">
            <h1>My Cart</h1>
            <p><?php echo count($cartItems); ?> <?php echo count($cartItems) === 1 ? 'film' : 'films'; ?> ready to rent</p>
        </div>

        <?php if (!empty($message)) { ?>
            <div class="cart-message"><?php echo htmlspecialchars($message); ?></div>
        <?php } ?>

        <?php if (!empty($error)) { ?>
            <div class="cart-error"><?php echo htmlspecialchars($error); ?></div>
        <?php } ?>

        <?php if (count($cartItems) > 0) { ?>
            <div class="cart-list">
                <?php foreach ($cartItems as $item) { ?>
                    <div class="cart-item">
                        <div class="cart-item-left">
                            <img class="cart-item-poster" src="<?php echo htmlspecialchars($item['imageURL'] ?? ''); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>">
                            <div class="cart-item-info">
                                <h3 class="cart-item-title"><?php echo htmlspecialchars($item['title']); ?></h3>
                                <p class="cart-item-meta"><?php echo htmlspecialchars($item['genreName']); ?> &middot; <?php echo htmlspecialchars($item['director']); ?></p>
                                <?php if ($item['stock'] <= 0) { ?>
                                    <span class="cart-item-stock stock-out">Out of stock</span>
                                <?php } else if ($item['stock'] <= 3) { ?>
                                    <span class="cart-item-stock stock-low">Low stock (<?php echo (int) $item['stock']; ?>)</span>
                                <?php } else { ?>
                                    <span class="cart-item-stock stock-available">&#10003; Available</span>
                                <?php } ?>
                            </div>
                        </div>
                        <form action="cart.php" method="POST">
                            <input type="hidden" name="filmId" value="<?php echo (int) $item['id']; ?>">
                            <button type="submit" name="remove_from_cart" class="remove-button">Remove</button>
                        </form>
                    </div>
                <?php } ?>
            </div>

            <div class="cart-summary">
                <div class="summary-row">
                    <span class="summary-label">Items in cart</span>
                    <span class="summary-value"><?php echo count($cartItems); ?></span>
                </div>
                <div class="summary-row">
                    <span class="summary-label">Rental period</span>
                    <span class="summary-value">7 days</span>
                </div>
                <div class="summary-row">
                    <span class="summary-label">Due date</span>
                    <span class="summary-value"><?php echo date('d M Y', strtotime('+7 days')); ?></span>
                </div>
                <?php if ($hasOutOfStock) { ?>
                    <div class="cart-error">
                        One or more films in your cart are out of stock. Please remove them before proceeding to checkout.
                    </div>
                <?php } else { ?>
                    <form action="cart.php" method="POST">
                        <button type="submit" name="confirm_checkout" class="checkout-button">&#10003; Checkout &mdash; Confirm Rental</button>
                    </form>
                <?php } ?>
            </div>
        <?php } else { ?>
            <div class="empty-cart">
                <p>Your cart is empty.</p>
                <a href="catalog.php" class="browse-button">Browse Films</a>
            </div>
        <?php } ?>
    </main>
    <?php include './includes/footer.php'; ?>
</body>
</html>