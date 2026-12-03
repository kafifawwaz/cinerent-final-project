<?php

session_start();
include '../Config/database.php';

$message = "";
$form_genre_name = "";
$edit_genre = null;              //masih agak bingung

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (isset($_POST['add_genre'])) {

        $genre_name = trim($_POST['genre_name']);
        $form_genre_name = $genre_name;

        if (empty($genre_name)) {
            $message = "Genre name cannot be empty.";
        }

        elseif (strlen($genre_name) > 30) {
            $message = "Genre name cannot exceed 30 characters.";
        }

        else {
            $check = mysqli_prepare($scann, "SELECT id FROM Genre WHERE name = ?");
            mysqli_stmt_bind_param($check, "s", $genre_name);
            mysqli_stmt_execute($check);
            $result_check = mysqli_stmt_get_result($check);

            if (mysqli_num_rows($result_check) > 0) {
                $message = "Genre name already exists.";
            }

            else {
                $query = mysqli_prepare($scann, "INSERT INTO Genre (name) VALUES (?)");
                mysqli_stmt_bind_param($query, "s", $genre_name);
                mysqli_stmt_execute($query);

                header("Location: manage_genres.php");
                exit();
            }
        }
            
    }

    elseif (isset($_POST['update_genre'])) {

        $genre_id = $_POST['genre_id'];
        $genre_name = trim($_POST['genre_name']);
        $form_genre_name = $genre_name;
        $edit_genre = [
            'id' => $genre_id,
            'name' => $genre_name
        ];

        if (empty($genre_name)) {
            $message = "Genre name cannot be empty.";
        }

        elseif (strlen($genre_name) > 30) {
            $message = "Genre name cannot exceed 30 characters.";
        }

        else {
            $check = mysqli_prepare($scann, "SELECT id FROM Genre WHERE name = ? AND id != ?");
            mysqli_stmt_bind_param($check, "si", $genre_name, $genre_id);
            mysqli_stmt_execute($check);
            $result_check = mysqli_stmt_get_result($check);

            if (mysqli_num_rows($result_check) > 0) {
                $message = "Genre name already exists.";
            }

            else {
                $query = mysqli_prepare($scann, "UPDATE Genre SET name = ? WHERE id = ?");
                mysqli_stmt_bind_param($query, "si", $genre_name, $genre_id);
                mysqli_stmt_execute($query);

                header("Location: manage_genres.php");
                exit();
            }
        }

    }

    elseif (isset($_POST['genre_id'])) {

        $genre_id = $_POST['genre_id'];
        $check = mysqli_prepare($scann, "SELECT id FROM Films WHERE genreId = ?");
        mysqli_stmt_bind_param($check, "i", $genre_id);
        mysqli_stmt_execute($check);
        $result_check = mysqli_stmt_get_result($check);

        if (mysqli_num_rows($result_check) > 0) {
            $message = "Cannot delete genre because it is being used by a film.";
        }

        else {
            $query = mysqli_prepare($scann, "DELETE FROM Genre WHERE id = ?");
            mysqli_stmt_bind_param($query, "i", $genre_id);
            mysqli_stmt_execute($query);

            header("Location: manage_genres.php");
            exit();
        }

    }

}


if (isset($_GET['edit']) && $edit_genre === null) {

    $genre_id = $_GET['edit'];
    $query_edit = mysqli_prepare($scann, "SELECT id, name FROM Genre WHERE id = ?");
    mysqli_stmt_bind_param($query_edit, "i", $genre_id);
    mysqli_stmt_execute($query_edit);
    $result_edit = mysqli_stmt_get_result($query_edit);
    $edit_genre = mysqli_fetch_assoc($result_edit);

    if ($edit_genre === null) {
        header("Location: manage_genres.php");
        exit();
    }

    $form_genre_name = $edit_genre['name'];

}


$query = "SELECT Genre.id, Genre.name, COUNT(Films.id)
AS total_films 
FROM Genre
LEFT JOIN Films
ON Genre.id = Films.genreId
GROUP BY Genre.id, Genre.name
ORDER BY Genre.id";

$result = mysqli_query($scann, $query);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Genres</title>
</head>
<body>
    
    <h1>Manage Genres</h1>

    <?php if ($edit_genre !== null) { ?>
        
        <h2>Edit Genre</h2>
        
    <?php } else { ?>

       <h2>Add Genre</h2>

    <?php } ?>

    
    <form method="POST">

        <label>Genre Name</label>
        <input type="text" name="genre_name" Placeholder="Enter genre name" maxlength="30" value="<?php echo htmlspecialchars($form_genre_name, ENT_QUOTES, 'UTF-8'); ?>">
        
        <?php if ($edit_genre !== null) { ?>

            <input type="hidden" name="genre_id" value="<?php echo $edit_genre['id']; ?>">
            <button type="submit" name="update_genre">Update Genre</button>
            <a href="manage_genres.php">Cancel</a>

        <?php } else { ?>

            <button type="submit" name="add_genre">Add Genre</button>

        <?php } ?>

    </form>

    <p>
        <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
    </p>

    <h2>Genres List</h2>
    <table border="1">

        <tr>
            <th>ID</th>
            <th>Genre Name</th>
            <th>Total Films</th>
            <th>Actions</th>
        </tr>

        <?php while ($row = mysqli_fetch_assoc($result)) { ?>
            <tr>
                <td><?php echo $row['id']; ?></td>
                <td><?php echo htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo $row['total_films']; ?></td>

                <td>
                    <a href="manage_genres.php?edit=<?php echo $row['id']; ?>">Edit</a>
                    
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="genre_id" value="<?php echo $row['id']; ?>">
                        <button type="submit" name="delete_genre" onclick="return confirm('Are you sure you want to delete this genre?');">Delete</button>
                    </form>

                </td>
            </tr>
        <?php } ?>
            
    </table>

</body>
</html>