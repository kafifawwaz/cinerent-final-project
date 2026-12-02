<?php

session_start();
include './Config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id =(int)$_SESSION['user_id'];
$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $filmId = filter_input(INPUT_POST, 'filmId', FILTER_VALIDATE_INT);

    if(isset($_POST['add_to_cart']) && $filmId) {
        $stockStmt = mysqli_prepare($scann, "SELECT stock FROM Films WHERE id = ?");
        mysqli_stmt_bind_param($stockStmt, "i", $filmId);
        mysqli_stmt_execute($stockStmt);
        $filmData = mysqli_fetch_assoc(mysqli_stmt_get_result($stockStmt));
        mysqli_stmt_close($stockStmt);

        if ($filmData && $filmData['stock'] > 0) {
            $checkStmt = mysqli_prepare($scann, "SELECT filmdId FROM CartItems WHERE userId = ?");
            mysqli_stmt_bind_param($checkStmt, "ii", $user_id, $filmId);
            mysqli_stmt_execute($checkStmt);
            $cartResult = mysqli_stmt_get_result($checkStmt);

            if (mysqli_num_rows($cartResult) == 0) {
                $insertStmt = mysqli_prepare($scann, "INSERT INTO CartItems (userId, filmId) VALUES (?, ?)");
                mysqli_stmt_execute($insertStmt);
                mysqli_stmt_execute($insertStmt);
                mysqli_stmt_close($insertStmt);
                $message = "FIlm added to cart.";
            } else {
                $message = "Film is already in your cart.";
            }
            mysqli_stmt_close($checkStmt);
        } else {
            $message = "Film is out of stock";
        }
    }

    if (isset($_POST['remove_from_cart']) && $filmId) {
        $delStmt = mysqli_prepare($scann, "DELETE FROM CartItems WHERE userId = ? AND filmId = ?");
        mysqli_stmt_bind_param($delStmt, "ii", $user_id, $filmId);
        mysqli_stmt_execute($delStmt);
        mysqli_stmt_close($delStmt);
        $message = "Film removed from cart.";
    }
}

$cartQuery = "SELECT Films.id, Films.title, Films.director, Films.releaseYear, Films.stock, Films.imageURL, Genre.name AS genreName, CartItems.addedDate
            FROM CartItems
            JOIN Fims ON CartItems.filmId = Films.id
            JOIN Genre ON Films.genreId = Genre.id
            WHERE CartItems.userId = ?";
$stmt = mysqli_prepare($scann, $cartQuery);
mysqli_stmt_bind_param($stmt, "i", $user_id);
$cartItems = mysqli_fetch_all(mysqli_stmt_get_result($stmt, MYSQLI_ASSOC));
mysqli_stmt_close($stmt);
?> 
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Cart - CineRent</title>
</head>
<body>
    <h1>My Cart</h1>
    <a href="catalog.php">&larr; Continue Browsing</a>

    <?php if (!empty($message)) { ?>
        <p><strong><?php echo htmlspecialchars($message); ?> </strong></p>
    <?php } ?>

    <?php if (count($cartItems) > 0) { ?>
        <table border = "1" cellpadding = "8">
            <tr>
                <th>Poster</th>
                <th>Title</th>
                <th>Genre</th>
                <th>Release Year</th>
                <th>Stock</th>
                <th>Action</th>
            </tr>
            <?php foreach ($cartItems as $item) { ?>
                <tr>
                    <td><img src="<?php echo htmlspecialchars($item['imageURL']); ?>" alt="" width="60"></td>
                    <td><?php echo htmlspecialchars($item['title']); ?></td>
                    <td><?php echo htmlspecialchars($item['genreName']); ?></td>
                    <td><?php echo $item['releaseYear']; ?></td>
                    <td><?php echo $item['stock']; ?></td>
                    <td>
                        <form action="cart.php" method="POST">
                            <input type="hidden" name="filmId" value="<?php echo $item['id']; ?>">
                            <button type="submit" name="remove_from_cart">Remove</button>
                        </form>
                    </td>
                </tr>
            <?php } ?>
        </table>

        <br>
        <a href="checkout.php"><button type="button">Proceed to Checkout</button></a>
    <?php } else { ?>
        <p>Your cart is empty.</p>
    <?php } ?>
</body>
</html>