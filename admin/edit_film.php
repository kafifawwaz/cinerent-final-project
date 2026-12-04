<?php
require_once __DIR__ . '/../Config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$userId = (int) $_SESSION['user_id'];
$role = mysqli_prepare($scann, "SELECT role FROM Users WHERE id = ?");
mysqli_stmt_bind_param($role, "i", $userId);
mysqli_stmt_execute($role);
$userSekarang = mysqli_fetch_assoc(mysqli_stmt_get_result($role));
mysqli_stmt_close($role);

if (!$userSekarang || $userSekarang['role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header("Location: dashboard.php");
    exit;
}

$filmStatement = mysqli_prepare($scann, "SELECT * FROM Films WHERE id = ?");
mysqli_stmt_bind_param($filmStatement, "i", $id);
mysqli_stmt_execute($filmStatement);
$film = mysqli_fetch_assoc(mysqli_stmt_get_result($filmStatement));
mysqli_stmt_close($filmStatement);

if (!$film) {
    header("Location: dashboard.php");
    exit;
}

$error = '';
$genre = mysqli_fetch_all(mysqli_query($scann,
        "SELECT id, name
        FROM Genre
        ORDER BY name ASC"), MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_film'])) {
    $title = trim($_POST['title'] ?? '');
    $genreId = filter_input(INPUT_POST, 'genreId', FILTER_VALIDATE_INT);
    $director = trim($_POST['director'] ?? '');
    $releaseYear = filter_input(INPUT_POST, 'releaseYear', FILTER_VALIDATE_INT);
    $stock = filter_input(INPUT_POST, 'stock',
    FILTER_VALIDATE_INT);
    $description = trim($_POST['description'] ?? '');
    $imageURL = trim($_POST['imageURL'] ?? '');

    if (empty($title) || !$genreId || empty($director) || !$releaseYear || $stock === false || $stock < 0 || empty($imageURL)) {
        $error = "All fields must be filled in";
    } else {
        $updateStmt = mysqli_prepare($scann, "UPDATE Films SET genreId = ?, title = ?, description = ?, director = ?, releaseYear = ?, stock = ?, imageURL = ? WHERE id = ?");
        mysqli_stmt_bind_param($updateStmt, "isssiisi", $genreId, $title, $description, $director, $releaseYear, $stock, $imageURL, $id);

        if (mysqli_stmt_execute($updateStmt)) {
            mysqli_stmt_close($updateStmt);
            header("Location: manage_films.php");
            exit;
        } else {
            $error = "Gagal mengupdate film: " . mysqli_error($scann);
            mysqli_stmt_close($updateStmt);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Film - CineRent Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    
</body>
</html>

