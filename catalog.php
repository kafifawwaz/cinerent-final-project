<?php
include './Config/database.php';

// fitur search filter (judul / sutradara, genre dan sorting -> pake titleAscending dan titleDescending
// pake method GET

$search = trim($_GET['search'] ?? '');
$genreFilter = filter_input(INPUT_GET, 'genre', FILTER_VALIDATE_INT);
$sort = $_GET['sort'] ?? 'titleAscending';

// Variable nampung syarat dari WHERE
$kondisiFilter = [];
// Variable nampung nilai asli 
$nilaiFilter = [];
// nampung tipe data
$tipeData = '';

if ($search != '') {
    $kondisiFilter[] = "(Films.title LIKE ? OR Films.director LIKE? ?)";
    $searchFilter = '%' . $search . '%';
    $nilaiFilter[] = $searchFilter;
    $nilaiFilter[] = $searchFilter;
    $tipeData .= 'ss';
}

if ($genreFilter) {
    $kondisiFilter[] = "Films.genreId = ?";
    $nilaiFilter[] = $searchFilter;
    $tipeData .= 'i';
}

$orderBy = ($sort === 'titleDescending') ? "Films.title DESC" : "Films.title ASC";

$query = "SELECT Films.*, Genre.name AS genreName
        FROM Films
        JOIN Genre ON Films.genreId = Genre.id";
if (count($kondisiFilter) > 0) {
    $query .= " WHERE " . implode(" AND ", $kondisiFilter);
}
$query .= " ORDER BY " . $orderBy;

$statement = mysqli_prepare($scann, $query);
if (count($nilaiFilter) > 0) {
    mysqli_stmt_bind_param($statement, $tipeData, ...$nilaiFilter);
}
mysqli_stmt_execute($statement);
$hasil = mysqli_stmt_get_result($stmt);
$films = $hasil ? mysqli_fetch_all($hasil, MYSQLI_ASSOC) : [];
mysqli_stmt_close($statement);

$totalJudul = count($films);

$queryGenre = "SELECT * FROM Genre ORDER BY name ASC";
$hasilGenre = mysqli_query($scann, $queryGenre);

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
            <p><?php echo htmlspecialchars((string) $totalTitles); ?> titles found</p>
        </div>
    
        <form method="GET" action="catalog.php" class="filter">
            <div class="input-group">
                <label for="search">Search</label>
                <input type="text" placeholder="Title or director" name="search" id="search" value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="input-group">
                <label for="genre">Genre</label>
                <select name="genre" id="genre">
                    <option value="">All Genres</option>
                    <?php while ($genre = mysqli_fetch_assoc($resultGenre)) { ?>
                        <option value="<?php echo $genre['id']; ?>" <?php echo ($genreFilter == $genre['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($genre['name']); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>
            <div class="input-group">
                <label for="sort">Sort By</label>
                <select name="sort" id="sort">
                    <option value="titleAscending" <?php echo ($sort === 'titleAscending') ? 'selected' : ''; ?>>Title A-Z</option>
                    <option value="titleDescending" <?php echo ($sort === 'titleDescending') ? 'selected' : ''; ?>>Title Z-A</option>
                </select>
            </div>
            <button type="submit" class="primary-button">Filter</button>
            <button type="button" class="third-button" onclick="window.location.href='catalog.php'">Reset</button>
        </form>
    
        <div class="movie-list">
            <?php
                foreach ($films as $film) {
            ?>
                <div class="movie">
                    <img src="<?php echo htmlspecialchars($film['imageURL'] ?? ''); ?>" alt="<?php echo htmlspecialchars($film['title']); ?>">
                    <div class="movie-details">
                        <div class="genre-list">
                            <span class="genre"><?php echo htmlspecialchars($film['genreName']); ?></span>
                        </div>
                        <div class="movie-title-wrapper">
                            <h3 class="movie-title"><?php echo htmlspecialchars($film['title']); ?></h3>
                            <span class="movie-year"><?php echo htmlspecialchars($film['releaseYear']) . " - " . htmlspecialchars($film["director"]); ?></span>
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

