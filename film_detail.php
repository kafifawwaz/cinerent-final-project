<?php
include './Config/database.php';

$id = filter_input(INPUT_GET,'id', FILTER_VALIDATE_INT);
$film = null;

if($id) {
    $query = "SELECT Films.*, Genre.name AS genreName
            FROM Films
            JOIN Genre ON Film.genreId = Genre.id
            WHERE Films.id = ?";
    $stmt = mysqli_prepare($scann, $query);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $qresult = mysqli_stmt_get_result($stmt);
    $film = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

} else {
    $film = null;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> <?php echo $film ? htmlspecialchars($film['title']) : 'Film Not Found'; ?> - CineRent</title>
</head>
<body>
    <a href="catalog.php">&larr; Back to Catalog</a>
    <?php if ($film) { ?>
        <div class="film-detail">
            <img src="<?php echo htmlspecialchars($film['imageURL']); ?>" alt="<?php echo htmlspecialchars($film['title']); ?>" width="220">
            <h1><?php echo htmlspecialchars($film['title']); ?> (<?php echo $film['releaseYear']; ?>)</h1>
            <p><strong>Genre:</strong> <?php echo htmlspecialchars($film['genreName']); ?></p>
            <p><strong>Director:</strong> <?php echo htmlspecialchars($film['director']); ?></p>
            <p><strong>Description:</strong> <?php echo htmlspecialchars($film['description'] ?? 'No description available.'); ?></p>
            <p><strong>Stock Available:</strong> <?php echo $film['stock']; ?></p>
            <?php if ($film['stock'] > 0) { ?>
                <form action="cart.php" method="POST">
                    <input type="hidden" name="filmId" value="<?php echo $film['id']; ?>">
                    <button type="submit" name="add_to_cart">Add to Cart</button>
                </form>
            <?php } else { ?>
                <p><em>Out of stock</em></p>
            <?php } ?>
        </div>
    <?php } else { ?>
        <p>Film not found.</p>
    <?php } ?>
</body>
</html>