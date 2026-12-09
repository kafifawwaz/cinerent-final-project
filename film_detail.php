<?php
include './Config/database.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$film = null;

if ($id) {
    $query = "SELECT Films.*, Genre.name AS genreName
            FROM Films
            JOIN Genre ON Films.genreId = Genre.id
            WHERE Films.id = ?";
    $statement = mysqli_prepare($scann, $query);
    mysqli_stmt_bind_param($statement, "i", $id);
    mysqli_stmt_execute($statement);
    $hasil = mysqli_stmt_get_result($statement);
    $film = mysqli_fetch_assoc($hasil);
    mysqli_stmt_close($statement);
}

$isAdmin = isset($_SESSION['user_id']) && (($_SESSION['role'] ?? '') === 'admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $film ? htmlspecialchars($film['title']) : 'Film Not Found'; ?> - CineRent</title>
    <link rel="stylesheet" href="./assets/css/style.css">
    <link rel="stylesheet" href="./assets/css/header.css">
    <link rel="stylesheet" href="./assets/css/footer.css">
    <link rel="stylesheet" href="./assets/css/film_detail.css">
</head>
<body>
    <?php include './includes/header.php'; ?>
    <main class="page-container">
        <div class="link-wrap">
            <a href="catalog.php" class="link-catalog">Catalog</a>
            <div class="name-wrap">
                <p class="slash">/</p><?php echo $film ? htmlspecialchars($film['title']) : 'Not Found'; ?>
            </div>
        </div>
        <?php if ($film) { ?>
            <div class="film-detail">
                <img class="film-img" src="<?php echo htmlspecialchars($film['imageURL'] ?? ''); ?>" alt="<?php echo htmlspecialchars($film['title']); ?>" width="300">
                <div class="details">
                    <div class="genre">
                        <p><?php echo htmlspecialchars($film['genreName']); ?></p>
                    </div>
                    <h1><?php echo htmlspecialchars($film['title']); ?></h1>
                    <div class="detailsText">
                        <p><strong>Director</strong> <?php echo htmlspecialchars($film['director']); ?></p>
                        <p><strong>Release Year</strong> <?php echo htmlspecialchars((string) $film['releaseYear']); ?></p>
                        <p><strong>Stock</strong>
                            <?php 
                                if ($film['stock'] <= 0) {
                                    echo '<span class="stock-out">Out of stock</span>';
                                } else if ($film['stock'] <= 3) {
                                    echo '<span class="stock-low">&#9888; Low Stock (' . (int) $film['stock'] . ' copies)</span>';
                                } else {
                                    echo '<span class="stock-available">&#10003; Available (' . (int) $film['stock'] . ' copies)</span>';
                                }
                            ?>
                        </p>
                    </div>
                    <div class="description-wrap">
                        <strong>DESCRIPTION</strong>
                        <p><?php echo htmlspecialchars($film['description'] ?? 'No description available.'); ?></p>
                    </div>
                        
                    <?php if (!$isAdmin) { ?>
                        <?php if ($film['stock'] > 0) { ?>
                            <form action="cart.php" method="POST">
                                <input type="hidden" name="filmId" value="<?php echo (int) $film['id']; ?>">
                                <button type="submit" name="add_to_cart" class="add-to-cart">+ Add to Cart</button>
                            </form>
                        <?php } else { ?>
                            <p class="stock-out"><em>Out of stock</em></p>
                        <?php } ?>
                    <?php } ?>
                </div>
            </div>
        <?php } else { ?>
            <p>Film not found.</p>
        <?php } ?>
    </main>
    <?php include './includes/footer.php'; ?>
</body>
</html>