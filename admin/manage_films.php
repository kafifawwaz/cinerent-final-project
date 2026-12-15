<?php 
require_once 'auth_check.php';

$message = $_SESSION['admin_film_message'] ?? '';
unset($_SESSION['admin_film_message']);

// Hapus Film
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_film'])) {
    $hapusId = filter_input(INPUT_POST, 'film_id', FILTER_VALIDATE_INT);
    if ($hapusId) {
        try {
            // cek apa film pernah disewa (gunakan kolom filmId, bukan id)
            $cekSewa = mysqli_prepare($scann, "SELECT filmId FROM RentalDetails WHERE filmId = ? LIMIT 1");
            mysqli_stmt_bind_param($cekSewa, "i", $hapusId);
            mysqli_stmt_execute($cekSewa);
            $pernahDisewa = mysqli_num_rows(mysqli_stmt_get_result($cekSewa)) > 0;
            mysqli_stmt_close($cekSewa);

            if ($pernahDisewa) {
                $_SESSION['admin_film_message'] = "Cannot delete film because it has existing rental records.";
            } else {
                // clear dari keranjang user (kalau ada) biar gak kena Foreign Key error
                $hapusCart = mysqli_prepare($scann, "DELETE FROM CartItems WHERE filmId = ?");
                mysqli_stmt_bind_param($hapusCart, "i", $hapusId);
                mysqli_stmt_execute($hapusCart);
                mysqli_stmt_close($hapusCart);

                // Hapus film dari tabel Films
                $hapusStatement = mysqli_prepare($scann, "DELETE FROM Films WHERE id = ?");
                mysqli_stmt_bind_param($hapusStatement, "i", $hapusId);
                mysqli_stmt_execute($hapusStatement);
                mysqli_stmt_close($hapusStatement);

                $_SESSION['admin_film_message'] = "Film deleted successfully.";
            }
        } catch (mysqli_sql_exception $e) {
            $_SESSION['admin_film_message'] = "Failed to delete film: " . $e->getMessage();
        }
    }
    header("Location: manage_films.php");
    exit;
}

// Logika Filter Search & Genre
$search = trim($_GET['search'] ?? '');
$genreFilter = filter_input(INPUT_GET, 'genre', FILTER_VALIDATE_INT);

$kondisi = [];
$nilai = [];
$tipe = '';

if ($search !== '') {
    $kondisi[] = "(Films.title LIKE ? OR Films.director LIKE ?)";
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

$query = "SELECT Films.*, Genre.name AS genreName
        FROM Films
        JOIN Genre ON Films.genreId = Genre.id";

if (count($kondisi) > 0) {
    $query .= " WHERE " . implode(" AND ", $kondisi);
}
$query .= " ORDER BY Films.id ASC";

$statement = mysqli_prepare($scann, $query);
if (count($nilai) > 0) {
    mysqli_stmt_bind_param($statement, $tipe, ...$nilai);
}

mysqli_stmt_execute($statement);
$films = mysqli_fetch_all(mysqli_stmt_get_result($statement), MYSQLI_ASSOC);
mysqli_stmt_close($statement);

$genres = mysqli_fetch_all(
    mysqli_query($scann, "SELECT id, name FROM Genre ORDER BY name ASC"),
    MYSQLI_ASSOC
);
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

    <main class="admin-container">
        <div class="admin-header">
            <div class="admin-header-text">
                <h1>Manage Films</h1>
                <p><?= count($films) ?> films found</p>
            </div>
            <div class="actions-cell">
                <a href="dashboard.php" class="third-button">&larr; Dashboard</a>
                <a href="add_film.php" class="primary-button">+ Add New Film</a>
            </div>
        </div>

        <?php if (!empty($message)) { ?>
            <div class="admin-message"><?= htmlspecialchars($message) ?></div>
        <?php } ?>

        <form method="GET" action="manage_films.php" class="admin-filter">
            <input type="text" name="search" placeholder="Search by title or director..." value="<?= htmlspecialchars($search) ?>">
            <select name="genre">
                <option value="">All Genres</option>
                <?php foreach ($genres as $g) { ?>
                    <option value="<?= (int) $g['id'] ?>" <?= ($genreFilter == $g['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($g['name']) ?>
                    </option>
                <?php } ?>
            </select>
            <button type="submit" class="primary-button">Search</button>
            <a href="manage_films.php" class="third-button">Reset</a>
        </form>

        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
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
                                <td><?= (int) $film['id'] ?></td>
                                <td><img class="admin-poster" src="<?= htmlspecialchars($film['imageURL'] ?? '') ?>" alt="<?= htmlspecialchars($film['title']) ?>"></td>
                                <td><strong><?= htmlspecialchars($film['title']) ?></strong></td>
                                <td><?= htmlspecialchars($film['genreName']) ?></td>
                                <td><?= htmlspecialchars($film['director']) ?></td>
                                <td><?= htmlspecialchars((string) $film['releaseYear']) ?></td>
                                <td><?= htmlspecialchars((string) $film['stock']) ?></td>
                                <td>
                                    <div class="actions-cell">
                                        <a href="edit_film.php?id=<?= (int) $film['id'] ?>" class="edit-button">Edit</a>
                                        <form method="POST" action="manage_films.php" style="display: inline;" onsubmit="return confirm('Delete this film permanently?');">
                                            <input type="hidden" name="film_id" value="<?= (int) $film['id'] ?>">
                                            <button type="submit" name="delete_film" class="delete-button">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php } ?>
                    <?php } else { ?>
                        <tr>
                            <td colspan="8" style="text-align: center;">No films found.</td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </main>

    <?php include '../includes/footer.php'; ?>
</body>
</html>
