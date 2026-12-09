<?php
include './Config/database.php';    
$query = "SELECT Films.*, Genre.name AS genreName
          FROM Films
          JOIN Genre ON Films.genreId = Genre.id
          ORDER BY RAND() LIMIT 6";
$result = mysqli_query($scann, $query);

$films = [];
if ($result) {
    $films = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_free_result($result);
} else {
    error_log("Database query failed: " . mysqli_error($scann));
}
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Cinerent</title>
    <link rel="stylesheet" href="./assets/css/style.css" />
    <link rel="stylesheet" href="./assets/css/header.css">
    <link rel="stylesheet" href="./assets/css/footer.css">
  </head>
  <body>
    <?php include './includes/header.php'; ?>
    <section class="hero">
      <h1>Welcome to <span>CineRent</span></h1>
      <div class="hero-inner">
        <p class="hero-description">
          Browse thousands of DVD & Blu-ray titles - rent, enjoy, return
        </p>
        <div class="button-wrapper">
          <a class="primary-button" href="catalog.php">Browse Catalog</a>
          <?php if (!isset($_SESSION['user_id'])) { ?>
            <a class="third-button" href="register.php">Join Free</a>
          <?php } ?>
        </div>
      </div>
    </section>

    <main class="main">
      <header class="main-header">
        <p class="main-featured">FEATURED TONIGHT</p>
        <h2 class="main-title">Randomly Picked For You</h2>
        <div class="border"></div>
      </header>

      <div class="movie-list">

        <?php
            foreach ($films as $film) {
              $stockClass = 'stock-available';
              $stockText = '&#10003; Available (' . (int) $film['stock'] . ')';
              if ($film['stock'] <= 0) {
                  $stockClass = 'stock-out';
                  $stockText = 'Out of stock';
              } else if ($film['stock'] <= 3) {
                  $stockClass = 'stock-low';
                  $stockText = '&#9888; Low stock (' . (int) $film['stock'] . ')';
              }
        ?>
            <div class="movie">
                <img src="<?php echo htmlspecialchars($film['imageURL'] ?? ''); ?>" alt="<?php echo htmlspecialchars($film['title']); ?>">
                <div class="movie-details">
                    <div class="genre-list">
                        <span class="genre"><?php echo htmlspecialchars($film['genreName']); ?></span>
                    </div>
                    <div class="movie-title-wrapper">
                        <h3 class="movie-title"><?php echo htmlspecialchars($film['title']); ?></h3>
                        <span class="movie-year"><?php echo htmlspecialchars((string) $film['releaseYear']); ?></span>
                    </div>

                    <div class="movie-info">
                        <div class="movie-stock <?php echo $stockClass; ?>">
                            <?php echo $stockText; ?>
                        </div>
                        <a class="view-detail-button" href="film_detail.php?id=<?php echo (int) $film['id']; ?>">View Detail</a>
                    </div>
                </div>
            </div>
        <?php } ?>

      </div>
      <div class="button-wrapper">
        <a class="third-button" href="catalog.php">View Full Catalog &rarr;</a>
      </div>
    </main>

    <?php include './includes/footer.php'; ?>
  </body>
</html>
