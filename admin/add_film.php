<?php
require_once __DIR__ . '/../Config/database.php';

if(!isset($_SESSION['user_id'])) {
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

$error = '';
$genres = mysqli_fetch_all(mysqli_query($scann, 
        "SELECT id, name 
        FROM Genre 
        ORDER BY name ASC"), MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_film'])) {
    $title = trim($_POST['title'] ?? '');
    $genreId = filter_input(INPUT_POST, 'genreId', FILTER_VALIDATE_INT);
    $director = trim($_POST['director'] ?? '');
    $releaseYear = filter_input(INPUT_POST, 'releaseYear', FILTER_VALIDATE_INT);
    $stock = filter_input(INPUT_POST, 'stock', FILTER_VALIDATE_INT);
    $description = trim($_POST['description'] ?? '');
    $imageURL = trim($_POST['imageURL'] ?? '');

    if (empty($title) || !$genreId || empty($director) || !$releaseYear || $stock === false || $stock < 0 || empty($imageURL)) {
        $error = "All fields must be filled in";
    } else {
        $statement = mysqli_prepare($scann, "INSERT INTO Films (genreId, title, description, director, releaseYear, stock,imageURL) VALUES (?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($statement, "isssiis", $genreId, $title, $description, $director, $releaseYear, $stock, $imageURL);

        if (mysqli_stmt_execute($statement)) {
            mysqli_stmt_close($statement);
            header("Location: manage_films.php");
            exit;
        } else {
            $error = "Failed to save file: " . mysqli_error($scann);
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
    <title>Add Film - Cinerent Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    
</body>
</html>