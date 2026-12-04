<?php
include './Config/database.php';
$query = "SELECT Films.*, Genre.name AS genreName
        FROM Films
        JOIN Genre ON Films.genreId = Genre.id";
$result = mysqli_query($scann, $query);

$totalTitles = $result ? mysqli_num_rows($result) : 0;

$queryGenre = "SELECT * FROM Genre";
$resultGenre = mysqli_query($scann, $queryGenre);


?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cinerent</title>
    <link rel="stylesheet" href="./assets/css/style.css">
    <link rel="stylesheet" href="./assets/css/footer.css">
    <link rel="stylesheet" href="./assets/css/header.css">
    <link rel="stylesheet" href="./assets/css/catalog.css">
</head>
<body>
    <?php include './includes/header.php'; ?>

    <main class="page-container">
        <div class="header">
            <h1> Film Catalog</h1>
            <p><?php echo htmlspecialchars($totalTitles) ?> titles found</p>
        </div>
    
        <form class="filter">
            <div class="input-group">
                <label for="search">Search</label>
                <input type="text" placeholder="Title or director" name="search" id="search">
            </div>
            <div class="input-group">
                <label for="genre">Genre</label>
                <select name="genre" id="genre">
                    <option value="">All Genres</option>
                    <?php while ($genre = mysqli_fetch_assoc($resultGenre)) { ?>
                        <option value="<?php echo $genre['id']; ?>">
                            <?php echo htmlspecialchars($genre['name']); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>
            <div class="input-group">
                <label for="sort">Sort By</label>
                <select name="sort" id="sort">
                    <option value="titleAscending">Title A-Z</option>
                    <option value="titleDescending">Title Z-A</option>
                </select>
            </div>
            <button class="primary-button">Filter</button>
            <button class="third-button">Reset</button>
        </form>
    
        <div class="movie-list">
            <?php
                while($film = mysqli_fetch_assoc($result)) {
            ?>
                <div class="movie">
                    <img src="<?php echo htmlspecialchars($film['imageURL'] ?? ''); ?>" alt="<?php echo htmlspecialchars($film['title']); ?>">                <div class="movie-details">
                    <div class="genre-list">
                        <span class="genre"><?php echo htmlspecialchars($film['genreName']); ?></span>
                    </div>
                    <div class="movie-title-wrapper">
                        <h3 class="movie-title"><?php echo htmlspecialchars($film['title'])?></h3>
                        <span class="movie-year"><?php echo htmlspecialchars($film['releaseYear']) . " - " . htmlspecialchars($film["director"])?></span>
                    </div>

                    <div class="movie-info">
                        <div class="movie-stock">
                            <?php 
                                if ($film['stock'] <= 0) {
                                    echo htmlspecialchars('Not available');
                                } else if ($film['stock'] <= 3) {
                                    echo htmlspecialchars("Low Stock (" . $film['stock'] . ")");
                                } else {
                                    echo htmlspecialchars("Available (" . $film['stock'] . ")");
                                }
                            ?>
                        </div>
                        <a class="view-detail-button" href="film_detail.php?id=<?php echo $film['id']; ?>">View Detail</a>
                    </div>
                </div>
            </div>
            <?php } ?>
        </div>
    </main>
    <?php include './includes/footer.php'; ?>
</body>
</html>

