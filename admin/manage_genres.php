<?php
require_once 'auth_check.php';

$message = "";
$form_genre_name = "";
$edit_genre = null; // null = mode add, array = mode edit

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (isset($_POST['add_genre'])) {
        $genre_name = trim($_POST['genre_name'] ?? '');
        $form_genre_name = $genre_name;

        if (empty($genre_name)) {
            $message = "Genre name cannot be empty.";
        } else if (strlen($genre_name) > 30) {
            $message = "Genre name cannot exceed 30 characters.";
        } else {
            $check = mysqli_prepare($scann, "SELECT id FROM Genre WHERE name = ?");
            mysqli_stmt_bind_param($check, "s", $genre_name);
            mysqli_stmt_execute($check);
            $result_check = mysqli_stmt_get_result($check);

            if (mysqli_num_rows($result_check) > 0) {
                $message = "Genre name already exists.";
            } else {
                $query = mysqli_prepare($scann, "INSERT INTO Genre (name) VALUES (?)");
                mysqli_stmt_bind_param($query, "s", $genre_name);
                mysqli_stmt_execute($query);
                mysqli_stmt_close($query);

                header("Location: manage_genres.php");
                exit();
            }
            mysqli_stmt_close($check);
        }

    } else if (isset($_POST['update_genre'])) {
        $genre_id = filter_input(INPUT_POST, 'genre_id', FILTER_VALIDATE_INT);
        $genre_name = trim($_POST['genre_name'] ?? '');
        $form_genre_name = $genre_name;
        $edit_genre = [
            'id' => $genre_id,
            'name' => $genre_name
        ];

        if (!$genre_id) {
            $message = "Invalid genre ID.";
        } else if (empty($genre_name)) {
            $message = "Genre name cannot be empty.";
        } else if (strlen($genre_name) > 30) {
            $message = "Genre name cannot exceed 30 characters.";
        } else {
            $check = mysqli_prepare($scann, "SELECT id FROM Genre WHERE name = ? AND id != ?");
            mysqli_stmt_bind_param($check, "si", $genre_name, $genre_id);
            mysqli_stmt_execute($check);
            $result_check = mysqli_stmt_get_result($check);

            if (mysqli_num_rows($result_check) > 0) {
                $message = "Genre name already exists.";
            } else {
                $query = mysqli_prepare($scann, "UPDATE Genre SET name = ? WHERE id = ?");
                mysqli_stmt_bind_param($query, "si", $genre_name, $genre_id);
                mysqli_stmt_execute($query);
                mysqli_stmt_close($query);

                header("Location: manage_genres.php");
                exit();
            }
            mysqli_stmt_close($check);
        }

    } else if (isset($_POST['delete_genre']) && isset($_POST['genre_id'])) {
        $genre_id = filter_input(INPUT_POST, 'genre_id', FILTER_VALIDATE_INT);

        if ($genre_id) {
            $check = mysqli_prepare($scann, "SELECT id FROM Films WHERE genreId = ?");
            mysqli_stmt_bind_param($check, "i", $genre_id);
            mysqli_stmt_execute($check);
            $result_check = mysqli_stmt_get_result($check);

            if (mysqli_num_rows($result_check) > 0) {
                $message = "Cannot delete genre because it is being used by a film.";
            } else {
                $query = mysqli_prepare($scann, "DELETE FROM Genre WHERE id = ?");
                mysqli_stmt_bind_param($query, "i", $genre_id);
                mysqli_stmt_execute($query);
                mysqli_stmt_close($query);

                header("Location: manage_genres.php");
                exit();
            }
            mysqli_stmt_close($check);
        }
    }
}

if (isset($_GET['edit']) && $edit_genre === null) {
    $genre_id = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
    if ($genre_id) {
        $query_edit = mysqli_prepare($scann, "SELECT id, name FROM Genre WHERE id = ?");
        mysqli_stmt_bind_param($query_edit, "i", $genre_id);
        mysqli_stmt_execute($query_edit);
        $result_edit = mysqli_stmt_get_result($query_edit);
        $edit_genre = mysqli_fetch_assoc($result_edit);
        mysqli_stmt_close($query_edit);
    }

    if ($edit_genre === null) {
        header("Location: manage_genres.php");
        exit();
    }
    $form_genre_name = $edit_genre['name'];
}

$query = "SELECT Genre.id, Genre.name, COUNT(Films.id) AS total_films 
        FROM Genre
        LEFT JOIN Films ON Genre.id = Films.genreId
        GROUP BY Genre.id, Genre.name
        ORDER BY Genre.id";
$result = mysqli_query($scann, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Genres - CineRent</title>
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
                <h1>Manage Genres</h1>
            </div>
            <a href="dashboard.php" class="secondary-button">&larr; Dashboard</a>
        </div>

        <?php if (!empty($message)) { ?>
            <div class="admin-error"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php } ?>

        <div class="genres-layout">
            <div class="genres-form-col">
                <form method="POST" class="admin-form-card">
                    <h2><?php echo $edit_genre !== null ? 'Edit Genre' : 'Add Genre'; ?></h2>
                    <div class="admin-form-group">
                        <label>Genre Name</label>
                        <input type="text" name="genre_name" placeholder="Max 30 characters" maxlength="30" value="<?php echo htmlspecialchars($form_genre_name, ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="admin-form-actions">
                        <?php if ($edit_genre !== null) { ?>
                            <input type="hidden" name="genre_id" value="<?php echo (int) $edit_genre['id']; ?>">
                            <button type="submit" name="update_genre" class="primary-button">Update Genre</button>
                            <a href="manage_genres.php" class="third-button">Cancel</a>
                        <?php } else { ?>
                            <button type="submit" name="add_genre" class="primary-button">Add Genre</button>
                        <?php } ?>
                    </div>
                </form>
            </div>

            <div class="genres-table-col">
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <tr>
                            <th>#</th>
                            <th>Genre Name</th>
                            <th>Films</th>
                            <th>Actions</th>
                        </tr>

                        <?php while ($row = mysqli_fetch_assoc($result)) { ?>
                            <tr>
                                <td><?php echo (int) $row['id']; ?></td>
                                <td><?php echo htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="cell-subtext"><?php echo (int) $row['total_films']; ?> films</td>
                                <td>
                                    <div class="actions-cell">
                                        <a href="manage_genres.php?edit=<?php echo (int) $row['id']; ?>" class="edit-button">Edit</a>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="genre_id" value="<?php echo (int) $row['id']; ?>">
                                            <button type="submit" name="delete_genre" class="delete-button" onclick="return confirm('Are you sure you want to delete this genre?');">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php } ?>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <?php include '../includes/footer.php'; ?>
</body>
</html>