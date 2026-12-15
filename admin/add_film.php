<?php
require_once 'auth_check.php';

$error = '';
$genres = mysqli_fetch_all(
    mysqli_query($scann, "SELECT id, name FROM Genre ORDER BY name ASC"),
    MYSQLI_ASSOC
);

$title = '';
$genreId = '';
$director = '';
$releaseYear = '';
$stock = 1;
$description = '';
$imageURL = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_film'])) {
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
        $statement = mysqli_prepare(
            $scann,
            "INSERT INTO Films (genreId, title, description, director, releaseYear, stock, imageURL) 
            VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param(
            $statement,
            "isssiis",
            $genreId,
            $title,
            $description,
            $director,
            $releaseYear,
            $stock,
            $imageURL
        );

        if (mysqli_stmt_execute($statement)) {
            mysqli_stmt_close($statement);
            $_SESSION['admin_film_message'] = "New film added successfully.";
            header("Location: manage_films.php");
            exit;
        } else {
            $error = "Failed to save film: " . mysqli_error($scann);
            mysqli_stmt_close($statement);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Film - CineRent Admin</title>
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
                <h1>+ Add New Film</h1>
                <a href="manage_films.php" class="secondary-button" style="padding: 0; align-self: flex-start;">&larr; Back to Manage Films</a>
            </div>
        </div>

        <?php if (!empty($error)) { ?>
            <div class="admin-error"><?= htmlspecialchars($error) ?></div>
        <?php } ?>

        <form action="add_film.php" method="POST" class="admin-form-card">
            <div class="admin-form-group">
                <label for="title">Film Title *</label>
                <input type="text" id="title" name="title" placeholder="3-50 characters" maxlength="50" value="<?= htmlspecialchars($title) ?>" required>
            </div>

            <div class="admin-form-group">
                <label for="description">Description *</label>
                <textarea id="description" name="description" rows="4" placeholder="Film synopsis..." maxlength="300" required><?= htmlspecialchars($description) ?></textarea>
            </div>

            <div class="admin-form-row">
                <div class="admin-form-group">
                    <label for="director">Director *</label>
                    <input type="text" id="director" name="director" placeholder="Max 50 characters" maxlength="50" value="<?= htmlspecialchars($director) ?>" required>
                </div>

                <div class="admin-form-group">
                    <label for="releaseYear">Release Year *</label>
                    <input type="number" id="releaseYear" name="releaseYear" placeholder="e.g. 2024" min="1888" max="<?= date('Y') ?>" value="<?= htmlspecialchars((string) $releaseYear) ?>" required>
                </div>
            </div>

            <div class="admin-form-row">
                <div class="admin-form-group">
                    <label for="stock">Stock *</label>
                    <input type="number" id="stock" name="stock" placeholder="0+" min="0" value="<?= htmlspecialchars((string) $stock) ?>" required>
                </div>

                <div class="admin-form-group">
                    <label for="genreId">Genre *</label>
                    <select id="genreId" name="genreId" required>
                        <option value="">-- Select Genre --</option>
                        <?php foreach ($genres as $g) { ?>
                            <option value="<?= (int) $g['id'] ?>" <?= ($genreId == $g['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($g['name']) ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>
            </div>

            <div class="admin-form-group">
                <label for="imageURL">Poster Image URL *</label>
                <input type="url" id="imageURL" name="imageURL" placeholder="https://..." value="<?= htmlspecialchars($imageURL) ?>" required>
            </div>

            <div class="admin-form-actions">
                <button type="submit" name="add_film" class="primary-button">+ Add Film</button>
                <a href="manage_films.php" class="third-button">Cancel</a>
            </div>
        </form>
    </main>

    <?php include '../includes/footer.php'; ?>
</body>
</html>