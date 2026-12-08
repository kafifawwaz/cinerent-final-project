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

    if (strlen($title) < 3 || strlen($title) > 50) {
        $error = "Title must be between 3 and 50 characters.";
    } elseif (!$genreId) {
        $error = "Please select a valid genre.";
    } elseif (empty($director) || strlen($director) > 50) {
        $error = "Director is required (max 50 characters).";
    } elseif (!$releaseYear || $releaseYear < 1888 || $releaseYear > $currentYear) {
        $error = "Release year must be a valid year up to $currentYear.";
    } elseif ($stock === false || $stock < 0) {
        $error = "Stock must be 0 or greater.";
    } elseif (empty($description) || strlen($description) > 300) {
        $error = "Description is required (max 300 characters).";
    } elseif (empty($imageURL)) {
        $error = "Poster Image URL is required.";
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

    <main class="page-container">
        <div class="admin-header">
            <h1>Add New Film</h1>
            <a href="manage_films.php" class="secondary-button">&larr; Back to Manage Films</a>
        </div>

        <?php if (!empty($error)) { ?>
            <p style="color: #ef4444; margin: 12px 0;"><strong><?= htmlspecialchars($error) ?></strong></p>
        <?php } ?>

        <form action="add_film.php" method="POST" class="admin-form">
            <div class="input-group">
                <label for="title">Title (3–50 chars)</label>
                <input type="text" id="title" name="title" maxlength="50" value="<?= htmlspecialchars($title) ?>" required>
            </div>

            <div class="input-group">
                <label for="genreId">Genre</label>
                <select id="genreId" name="genreId" required>
                    <option value="">-- Select Genre --</option>
                    <?php foreach ($genres as $g) { ?>
                        <option value="<?= (int) $g['id'] ?>" <?= ($genreId == $g['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($g['name']) ?>
                        </option>
                    <?php } ?>
                </select>
            </div>

            <div class="input-group">
                <label for="director">Director</label>
                <input type="text" id="director" name="director" maxlength="50" value="<?= htmlspecialchars($director) ?>" required>
            </div>

            <div class="input-group">
                <label for="releaseYear">Release Year</label>
                <input type="number" id="releaseYear" name="releaseYear" min="1888" max="<?= date('Y') ?>" value="<?= htmlspecialchars((string) $releaseYear) ?>" required>
            </div>

            <div class="input-group">
                <label for="stock">Stock</label>
                <input type="number" id="stock" name="stock" min="0" value="<?= htmlspecialchars((string) $stock) ?>" required>
            </div>

            <div class="input-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="4" maxlength="300" required><?= htmlspecialchars($description) ?></textarea>
            </div>

            <div class="input-group">
                <label for="imageURL">Poster Image URL</label>
                <input type="url" id="imageURL" name="imageURL" placeholder="https://..." value="<?= htmlspecialchars($imageURL) ?>" required>
            </div>

            <button type="submit" name="add_film" class="primary-button">Save Film</button>
        </form>
    </main>

    <?php include '../includes/footer.php'; ?>
</body>
</html>