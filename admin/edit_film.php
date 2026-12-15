<?php
require_once 'auth_check.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header("Location: manage_films.php");
    exit;
}

$filmStatement = mysqli_prepare(
    $scann,
    "SELECT * FROM Films WHERE id = ?"
);
mysqli_stmt_bind_param($filmStatement, "i", $id);
mysqli_stmt_execute($filmStatement);
$film = mysqli_fetch_assoc(mysqli_stmt_get_result($filmStatement));
mysqli_stmt_close($filmStatement);

if (!$film) {
    header("Location: manage_films.php");
    exit;
}

$error = '';
$genres = mysqli_fetch_all(
    mysqli_query($scann, "SELECT id, name FROM Genre ORDER BY name ASC"),
    MYSQLI_ASSOC
);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_film'])) {
    $title = trim($_POST['title'] ?? '');
    $genreId = filter_input(INPUT_POST, 'genreId', FILTER_VALIDATE_INT);
    $director = trim($_POST['director'] ?? '');
    $releaseYear = filter_input(INPUT_POST, 'releaseYear', FILTER_VALIDATE_INT);
    $stock = filter_input(INPUT_POST, 'stock', FILTER_VALIDATE_INT);
    $description = trim($_POST['description'] ?? '');
    $imageURL = trim($_POST['imageURL'] ?? '');
    $currentYear = (int) date('Y');
    $urlPath = parse_url($imageURL, PHP_URL_PATH) ?: '';
    $ext = strtolower(pathinfo($urlPath, PATHINFO_EXTENSION));

    // pastikan genreId ada di tabel Genre
    $genreValid = false;
    if ($genreId) {
        $cekGenre = mysqli_prepare($scann, "SELECT id FROM Genre WHERE id = ?");
        mysqli_stmt_bind_param($cekGenre, "i", $genreId);
        mysqli_stmt_execute($cekGenre);
        $genreValid = mysqli_num_rows(mysqli_stmt_get_result($cekGenre)) > 0;
        mysqli_stmt_close($cekGenre);
    }

    if (strlen($title) < 3 || strlen($title) > 50) {
        $error = "Title must be between 3 and 50 characters.";
    } else if (!$genreValid) {
        $error = "Please select a valid genre.";
        // director di buat > 50 
        // karna kalau minimum 50, nama tidak mungkin di panjang panjangin
    } else if (empty($director) || strlen($director) > 50) {
        $error = "Director is required.";
    } else if (!$releaseYear || $releaseYear < 1888 || $releaseYear > $currentYear) {
        $error = "Release year must be a valid year up to $currentYear.";
    } else if ($stock === false || $stock < 0) {
        $error = "Stock must be 0 or greater.";
    } else if (empty($description) || strlen($description) > 300) {
        $error = "Description is required (max 300 characters).";
    } else if (empty($imageURL)) {
        $error = "Poster Image URL is required.";
    } else if (!filter_var($imageURL, FILTER_VALIDATE_URL)) {
        $error = "Please enter a valid Poster Image URL.";
    } else if (!in_array($ext, ['png', 'jpg'], true)) {
        $error = "Image URL must be in a .png or .jpg format.";
    } else {
        $updateStatement = mysqli_prepare(
            $scann,
            "UPDATE Films 
            SET genreId = ?, 
            title = ?,
            description = ?,
            director = ?,
            releaseYear = ?,
            stock = ?,
            imageURL = ? 
            WHERE id = ?"
        );
        mysqli_stmt_bind_param(
            $updateStatement,
            "isssiisi",
            $genreId,
            $title,
            $description,
            $director,
            $releaseYear,
            $stock,
            $imageURL,
            $id
        );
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

    // Checkpoint data sementara kalo validasi gagal
    $film['title']       = $title;
    $film['genreId']     = $genreId;
    $film['director']    = $director;
    $film['releaseYear'] = $releaseYear;
    $film['stock']       = $stock;
    $film['description'] = $description;
    $film['imageURL']    = $imageURL;
}
?>
<!DOCTYPE html>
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

    <main class="admin-container">
        <div class="admin-header">
            <div class="admin-header-text">
                <h1>Edit Film</h1>
                <a href="manage_films.php" class="secondary-button" style="padding: 0; align-self: flex-start;">&larr; Back to Manage Films</a>
            </div>
        </div>

        <?php if (!empty($error)) { ?>
            <div class="admin-error"><?= htmlspecialchars($error) ?></div>
        <?php } ?>

        <form action="edit_film.php?id=<?= (int) $film['id'] ?>" method="POST" class="admin-form-card">
            <div class="admin-form-group">
                <label for="title">Film Title *</label>
                <input type="text" id="title" name="title" maxlength="50" value="<?= htmlspecialchars($film['title']) ?>" required>
            </div>

            <div class="admin-form-group">
                <label for="description">Description *</label>
                <textarea id="description" name="description" rows="4" maxlength="300" required><?= htmlspecialchars($film['description'] ?? '') ?></textarea>
            </div>

            <div class="admin-form-row">
                <div class="admin-form-group">
                    <label for="director">Director *</label>
                    <input type="text" id="director" name="director" maxlength="50" value="<?= htmlspecialchars($film['director']) ?>" required>
                </div>

                <div class="admin-form-group">
                    <label for="releaseYear">Release Year *</label>
                    <input type="number" id="releaseYear" name="releaseYear" min="1888" max="<?= date('Y') ?>" value="<?= htmlspecialchars((string) $film['releaseYear']) ?>" required>
                </div>
            </div>

            <div class="admin-form-row">
                <div class="admin-form-group">
                    <label for="stock">Stock *</label>
                    <input type="number" id="stock" name="stock" min="0" value="<?= htmlspecialchars((string) $film['stock']) ?>" required>
                </div>

                <div class="admin-form-group">
                    <label for="genreId">Genre *</label>
                    <select id="genreId" name="genreId" required>
                        <?php foreach ($genres as $g) { ?>
                            <option value="<?= (int) $g['id'] ?>" <?= ($g['id'] == $film['genreId']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($g['name']) ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>
            </div>

            <div class="admin-form-group">
                <label>Current Poster Preview</label>
                <img class="admin-poster" src="<?= htmlspecialchars($film['imageURL']) ?>" alt="Current Poster">
            </div>

            <div class="admin-form-group">
                <label for="imageURL">Poster Image URL *</label>
                <input type="url" id="imageURL" name="imageURL" value="<?= htmlspecialchars($film['imageURL']) ?>" required>
            </div>

            <div class="admin-form-actions">
                <button type="submit" name="update_film" class="primary-button">&#10003; Save Changes</button>
                <a href="manage_films.php" class="third-button">Cancel</a>
            </div>
        </form>
    </main>

    <?php include '../includes/footer.php'; ?>
</body>
</html>