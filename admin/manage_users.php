<?php
require_once 'auth_check.php';

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
    $user_id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);

    if (!$user_id) {
        $message = "Invalid user ID.";
    } else if ((int) $user_id === (int) $_SESSION['user_id']) {
        $message = "You cannot delete your own account.";
    } else {
        $query_delete = mysqli_prepare($scann, "DELETE FROM Users WHERE id = ?");
        mysqli_stmt_bind_param($query_delete, "i", $user_id);

        if (mysqli_stmt_execute($query_delete)) {
            mysqli_stmt_close($query_delete);
            header("Location: manage_users.php");
            exit();
        } else {
            $message = "Failed to delete user.";
        }
        mysqli_stmt_close($query_delete);
    }
}

$query = "SELECT id, username, email, gender, dateOfBirth, role, createdAt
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
                <h1>Manage Users</h1>
                <p><?php echo $total_users; ?> users registered</p>
            </div>
            <a href="dashboard.php" class="secondary-button">&larr; Dashboard</a>
        </div>

        <?php if (!empty($message)) { ?>
            <div class="admin-error"><?php echo htmlspecialchars($message); ?></div>
        <?php } ?>

        <div class="admin-table-wrap">
            <table class="admin-table">
                <tr>
                    <th>#</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Gender</th>
                    <th>Date of Birth</th>
                    <th>Role</th>
                    <th>Joined</th>
                    <th>Action</th>
                </tr>

                <?php while ($row = mysqli_fetch_assoc($result)) { ?>
                    <?php $isSelf = ((int) $row['id'] === (int) $_SESSION['user_id']); ?>
                    <tr>
                        <td><?php echo (int) $row['id']; ?></td>
                        <td><strong><?php echo htmlspecialchars($row['username']); ?></strong></td>
                        <td><?php echo htmlspecialchars($row['email']); ?></td>
                        <td><?php echo htmlspecialchars($row['gender'] ?? '-'); ?></td>
                        <td><?php echo $row['dateOfBirth'] ? date('d M Y', strtotime($row['dateOfBirth'])) : '-'; ?></td>
                        <td>
                            <span class="badge <?php echo $row['role'] === 'admin' ? 'badge-admin' : 'badge-member'; ?>">
                                <?php echo htmlspecialchars(ucfirst($row['role'])); ?>
                            </span>
                        </td>
                        <td><?php echo !empty($row['createdAt']) ? date('d M Y', strtotime($row['createdAt'])) : '-'; ?></td>
                        <td>
                            <?php if ($isSelf) { ?>
                                <span class="cell-subtext">You</span>
                            <?php } else { ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="user_id" value="<?php echo (int) $row['id']; ?>">
                                    <button type="submit" name="delete_user" class="delete-button" onclick="return confirm('Are you sure you want to delete this user?');">Delete</button>
                                </form>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        </div>
    </main>

    <?php include '../includes/footer.php'; ?>
</body>
</html>