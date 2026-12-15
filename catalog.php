<?php
include './Config/database.php';

$search = trim($_GET['search'] ?? '');
$genreFilter = filter_input(INPUT_GET, 'genre', FILTER_VALIDATE_INT);
$sort = $_GET['sort'] ?? 'titleAscending';

$kondisiFilter = [];
$nilaiFilter = [];
$tipeData = '';

if ($search !== '') {
    $kondisiFilter[] = "(Films.title LIKE ? OR Films.director LIKE ?)";
    $searchFilter = '%' . $search . '%';
    $nilaiFilter[] = $searchFilter;
    $nilaiFilter[] = $searchFilter;
    $tipeData .= 'ss';
}

if ($genreFilter) {
    $kondisiFilter[] = "Films.genreId = ?";
    $nilaiFilter[] = $genreFilter;
    $tipeData .= 'i';
}

$orderByMap = [
    'titleAscending'  => 'Films.title ASC',
    'titleDescending' => 'Films.title DESC',
    'yearNewest'      => 'Films.releaseYear DESC, Films.title ASC',
    'yearOldest'      => 'Films.releaseYear ASC, Films.title ASC'
];
$orderBy = $orderByMap[$sort] ?? 'Films.title ASC';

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
$hasil = mysqli_stmt_get_result($statement);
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
    <title>CineRent</title>
    <link rel="stylesheet" href="./assets/css/style.css">
    <link rel="stylesheet" href="./assets/css/footer.css">
    <link rel="stylesheet" href="./assets/css/header.css">
    <link rel="stylesheet" href="./assets/css/catalog.css">
</head>
<body>
    <?php include './includes/header.php'; ?>

    <main class="page-container">
        <div class="header">
            <h1>Film Catalog</h1>
            <p><?php echo htmlspecialchars((string) $totalJudul); ?> titles found</p>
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
                    <?php while ($genre = mysqli_fetch_assoc($hasilGenre)) { ?>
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
                    <option value="yearNewest" <?php echo ($sort === 'yearNewest') ? 'selected' : ''; ?>>Newest Year</option>
                    <option value="yearOldest" <?php echo ($sort === 'yearOldest') ? 'selected' : ''; ?>>Oldest Year</option>
                </select>
            </div>
            <button type="submit" class="primary-button">Filter</button>
            <a href="catalog.php" class="third-button">Reset</a>
        </form>
    
        <?php if (count($films) > 0) { ?>
            <div class="movie-list">
                <?php foreach ($films as $film) { ?>
                    <?php
                        $stockClass = 'stock-available';
                        $stockText = '&#10003; Available';
                        if ($film['stock'] <= 0) {
                            $stockClass = 'stock-out';
                            $stockText = 'Out of stock';
                        } else if ($film['stock'] <= 3) {
                            $stockClass = 'stock-low';
                            $stockText = '&#9888; Low (' . (int) $film['stock'] . ')';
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
                                <span class="movie-year"><?php echo htmlspecialchars((string) $film['releaseYear']) . " &middot; " . htmlspecialchars($film["director"]); ?></span>
                            </div>

                            <div class="movie-info">
                                <div class="movie-stock <?php echo $stockClass; ?>">
                                    <?php echo $stockText; ?>
                                </div>

                                <!-- Description kami bingung seharusnya ada atau tidak, di PDF nya di text bilang ada,
                                 tetapi di contoh gambar nya tidak ada. Jadi saya tambahkan saja, jika sebaiknya tidak ada,
                                 tinggal di comment out saja -->
                                <p class="movie-description">
                                    <?php echo htmlspecialchars($film['description'])?>
                                </p>
                                <a class="view-detail-button" href="film_detail.php?id=<?php echo (int) $film['id']; ?>">View Detail</a>
                            </div>
                        </div>
                    </div>
                <?php } ?>
            </div>
        <?php } else { ?>
            <p class="empty-catalog">No films matched your filter criteria.</p>
        <?php } ?>
    </main>
    <?php include './includes/footer.php'; ?>
</body>
</html>