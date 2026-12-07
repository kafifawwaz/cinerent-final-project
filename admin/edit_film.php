<?php
require_once 'auth_check.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header("Location: menage_films.php");
    exit;
}

$filmStatement = mysqli_prepare
                ($scann,
                "SELECT * 
                FROM Films
                WHERE id = ?");
mysqli_stmt_bind_param($filmStatement, "i", $id);
mysqli_stmt_execute($filmStatement);
$film = mysqli_fetch_assoc(mysqli_stmt_get_result($filmStatement));
mysqli_stmt_close($filmStatement);

if (!$film) {
    header("Location: menage_films.php");
    exit;
}

$error= '';
$genres = mysqli_fetch_all(mysqli_query
        ($scann,
        "SELECT id, name
        FROM Genre
        ORDERY BY name ASC"), MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_film'])) {
    $title = trim($_POST['title'] ?? '');
    $genreId = filter_input(INPUT_POST, 'genreId', FILTER_VALIDATE_INT);
    $director = trim($_POST['director'] ?? '');
    $releaseYear = filter_input(INPUT_POST, 'releaseYear', FILTER_VALIDATE_INT);
    $stock = filter_input(INPUT_POST, 'stock',
    FILTER_VALIDATE_INT);
    $description = trim($_POST['description'] ?? '');
    $imageURL = trim($_POST['imageURL'] ?? '');
    $currentYear = (int) date('Y');

    if (strlen($title) < 3 || strlen($title) > 50) {
        $error = "Title must be between 3 and 50 characters.";
    } else if (!$genreId) {
        $error = "Please select a valid genre.";
    } else if (empty($director) || strlen($director) > 50) {
        $error = "Director is required (max 50 characters).";
    } else if (!$releaseYear || $releaseYear < 1888 || $releaseYear > $currentYear) {
        $error = "Release year must be a valid year up to $currentYear.";
    } else if ($stock === false || $stock < 0) {
        $error = "Stock must be 0 or greater.";
    } else if (empty($description) || strlen($description) > 300) {
        $error = "Description is required (max 300 characters).";
    } else if (empty($imageURL)) {
        $error = "Poster Image URL is required.";
    } else {
        $updateStatement = mysqli_prepare
                        ($scann,
                        "UPDATE Films 
                        SET genreId = ?, 
                        title = ? ,
                        description = ?,
                        director = ?,
                        releaseYear = ?,
                        stock = ?,
                        imageURL = ? 
                        WHERE id = ?");
        mysqli_stmt_bind_param
                        ($updateStatement, "isssiisi",
                        $genreId, 
                        $title, 
                        $description, 
                        $director, 
                        $releaseYear, 
                        $stock, 
                        $imageURL, 
                        $id);    
        if (mysqli_stmt_execute($updateStatement)) {
            mysqli_stmt_close($updateStatement);
            $_SESSION['admin_film_message'] = "Film updated successfully.";
            header("Location: manage_films.php");
            exit;
        } else {
            $error = "Failed to update film: " . mysqli_error($scann);
            mysqli_stmt_close($updateStatement);
        }      
    }

    // pertahanin data yang udh di input, ibarat checkpoint 
    // kalau terjadi invalid input admin gak perlu isi ulang 
    // dari data lama, tapi tinggal lanjutin yang belum 
    // berubah aja
    $film['title']       = $title;
    $film['genreId']     = $genreId;
    $film['director']    = $director;
    $film['releaseYear'] = $releaseYear;
    $film['stock']       = $stock;
    $film['description'] = $description;
    $film['imageURL']    = $imageURL;

}
?>
<DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Film - CineRent Admin</title>
    <link rel="stylesheet" href="../assets/css/header.css">
    <link rel="stylesheet" href="../assets/css/footer.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <main class="page-container">
        <div class="admin-header">
            <h1>Edit Film: <?= htmlspecialchars($film['title']) ?></h1>
            <a href="manage_films.php" class="secondary-button">&larr; Back to Manage Films</a>
        </div>

        <?php if (!empty($error)) { ?>
            <p style="color: #ef4444; margin: 12px 0;"><strong><?= htmlspecialchars($error) ?></strong></p>
        <?php } ?>

        <form action="edit_film.php?id=<?= $film['id'] ?>" method="POST" class="admin-form">
            <div class="input-group">
                <label for="title">Title (3–50 chars)</label>
                <input type="text" id="title" name="title" maxlength="50" value="<?= htmlspecialchars($film['title']) ?>" required>
            </div>

            <div class="input-group">
                <label for="genreId">Genre</label>
                <select id="genreId" name="genreId" required>
                    <?php foreach ($genres as $g) { ?>
                        <option value="<?= $g['id'] ?>" <?= ($g['id'] == $film['genreId']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($g['name']) ?>
                        </option>
                    <?php } ?>
                </select>
            </div>

            <div class="input-group">
                <label for="director">Director</label>
                <input type="text" id="director" name="director" maxlength="50" value="<?= htmlspecialchars($film['director']) ?>" required>
            </div>

            <div class="input-group">
                <label for="releaseYear">Release Year</label>
                <input type="number" id="releaseYear" name="releaseYear" min="1888" max="<?= date('Y') ?>" value="<?= htmlspecialchars((string) $film['releaseYear']) ?>" required>
            </div>

            <div class="input-group">
                <label for="stock">Stock</label>
                <input type="number" id="stock" name="stock" min="0" value="<?= htmlspecialchars((string) $film['stock']) ?>" required>
            </div>

            <div class="input-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="4" maxlength="300" required><?= htmlspecialchars($film['description'] ?? '') ?></textarea>
            </div>

            <div class="input-group">
                <label>Current Poster Preview</label><br>
                <img src="<?= htmlspecialchars($film['imageURL']) ?>" alt="Current Poster" width="100" style="margin: 8px 0;">
            </div>

            <div class="input-group">
                <label for="imageURL">Poster Image URL</label>
                <input type="url" id="imageURL" name="imageURL" value="<?= htmlspecialchars($film['imageURL']) ?>" required>
            </div>

            <button type="submit" name="update_film" class="primary-button">Update Film</button>
        </form>
    </main>

    <?php include '../includes/footer.php'; ?>
</body>
</html>