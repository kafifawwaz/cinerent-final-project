<?php 
require_once 'auth_check.php';

$messsge = $_SESSION['admin_film_message'] ?? '';
unset($_SESSION['admin_film_message']);

// Hapus Film
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_film'])) {
    $hapusId = filter_input(INPUT_POST, 'film_id', FILTER_VALIDATE_INT);
    if ($hapusId) {
        $hapusStatement = mysqli_prepare($scann, "DELETE FROM Films WHERE id = ?");
        mysqli_stmt_bind_param($hapusStatement, "i", $hapusId);
        if (mysqli_stmt_execute($hapusStatement)) {
            $_SESSION['admin_film_message'] = "Film deleted successfully.";
        } else {
            $_SESSION['admin_film_msg'] = "Cannot delete film";
        }
        mysqli_stmt_close($hapusStatement);
    }
    header("Location: menage_films.php");
    exit;
}

// logika Filter Search & Genre
$search = trim($_GET['search']?? '');
$genreFilter = filter_input(INPUT_GET, 'genre', FILTER_VALIDATE_INT);

$kondisi = [];
$nilai = [];
$tipe = '';

if ($search !== '') {
    $kondisi[] = "(Films.title LIKE ? OR Films.direcotr LIKE ?)";
    $kataKunci = '%' . $search . '%';
    $nilai[] = $kataKunci;
    $nilai[] = $kataKunci;
    $tipe .= 'ss';
}

if ($genreFilter) {
    $kondisi[] = "Films.genreId = ?";
    $nilai[] = $genreFilter;
    $tipe .= 'i';
}

$query = "SELECT Films.* Genre.name AS genreName
        FROM Films
        JOIN Genre ON Films.genreId = Genre.id";

if (count($kondisi) > 0) {
    $query .= " WHERE " .implode(" AND ", $kondisi);
}
$query .= " ORDER BY Films.id DESC";

$statement = mysqli_prepare($scann, $query);
if (count($nilai) > 0) {
    mysqli_stmt_bind_param($statement, $tipe, ...$nilai);
}

mysqli_stmt_execute($statement);
$films = mysqli_fetch_all(mysqli_stmt_get_result($statement), MYSQLI_ASSOC);
mysqli_stmt_close($statement);

$genres = mysqli_fetch_all(mysqli_query
        ($scann, 
        "SELECT id, name 
        FROM Genre ORDER BY name ASC"),
        MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Films - CineRent Admin</title>
    <link rel="stylesheet" href="../assets/css/header.css">
    <link rel="stylesheet" href="../assets/css/footer.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <main class="page-container">
        <div class="admin-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <div>
                <h1>Manage Films</h1>
                <p><?= count($films) ?> titles found</p>
            </div>
            <div>
                <a href="dashboard.php" class="secondary-button">&larr; Dashboard</a>
                <a href="add_film.php" class="primary-button">+ Add New Film</a>
            </div>
        </div>

        <?php if (!empty($message)) { ?>
            <p class="message" style="margin-bottom: 16px;"><strong><?= htmlspecialchars($message) ?></strong></p>
        <?php } ?>

        <form method="GET" action="manage_films.php" class="filter" style="display: flex; gap: 12px; margin-bottom: 20px; flex-wrap: wrap;">
            <input type="text" name="search" placeholder="Search title or director..." value="<?= htmlspecialchars($search) ?>">
            <select name="genre">
                <option value="">All Genres</option>
                <?php foreach ($genres as $g) { ?>
                    <option value="<?= $g['id'] ?>" <?= ($genreFilter == $g['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($g['name']) ?>
                    </option>
                <?php } ?>
            </select>
            <button type="submit" class="primary-button">Filter</button>
            <a href="manage_films.php" class="secondary-button">Reset</a>
        </form>

        <div class="table-wrapper">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Poster</th>
                        <th>Title</th>
                        <th>Genre</th>
                        <th>Director</th>
                        <th>Year</th>
                        <th>Stock</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($films) > 0) { ?>
                        <?php foreach ($films as $film) { ?>
                            <tr>
                                <td><img src="<?= htmlspecialchars($film['imageURL']) ?>" alt="<?= htmlspecialchars($film['title']) ?>" width="50"></td>
                                <td><?= htmlspecialchars($film['title']) ?></td>
                                <td><?= htmlspecialchars($film['genreName']) ?></td>
                                <td><?= htmlspecialchars($film['director']) ?></td>
                                <td><?= htmlspecialchars((string) $film['releaseYear']) ?></td>
                                <td><?= htmlspecialchars((string) $film['stock']) ?></td>
                                <td>
                                    <a href="edit_film.php?id=<?= $film['id'] ?>" class="secondary-button">Edit</a>
                                    <form method="POST" action="manage_films.php" style="display: inline;" onsubmit="return confirm('Delete this film permanently?');">
                                        <input type="hidden" name="film_id" value="<?= $film['id'] ?>">
                                        <button type="submit" name="delete_film" class="primary-button" style="background-color: #ef4444;">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php } ?>
                    <?php } else { ?>
                        <tr>
                            <td colspan="7" style="text-align: center;">No films found.</td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </main>

    <?php include '../includes/footer.php'; ?>
</body>
</html>