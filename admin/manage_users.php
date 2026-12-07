<?php
require_once __DIR__ . '/../Config/database.php';

$message = "";

if (isset($_POST['delete_user'])) {

    $user_id = $_POST['user_id'];
    $query_delete = mysqli_prepare($scann, "DELETE FROM Users WHERE id = ?");
    mysqli_stmt_bind_param($query_delete, "i", $user_id);

    if (mysqli_stmt_execute($query_delete)) {
        header("Location: manage_users.php");
        exit();
    } 
    
    else {
        $message = "Failed to delete user.";
    }

}

$query = "SELECT id, username, email, gender, dateOfBirth, role
FROM Users
ORDER BY id";

$result = mysqli_query($scann, $query);
if (!$result) {
    die("Query Failed: " . mysqli_error($scann));
}

$total_users = mysqli_num_rows($result);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - CineRent</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <main class="admin-container">
        <div class="admin-header">
            <div class="admin-header-text">
                <h1>👥 Manage Users</h1>
                <p><?php echo $total_users; ?> users registered</p>
            </div>
        </div>
    </main>
</body>
</html>