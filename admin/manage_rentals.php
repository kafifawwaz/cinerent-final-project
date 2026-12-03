<?php

session_start();
include '../Config/database.php';

$query = "SELECT Rentals.id, Users.username, Users.email, Rentals.borrowDate, Rentals.dueDate, Rentals.returnDate, Rentals.status, GROUP_CONCAT(Films.title SEPARATOR ', ') AS film_list
FROM Rentals

JOIN Users
ON Rentals.userId = Users.id
          
LEFT JOIN RentalDetails
ON Rentals.id = RentalDetails.rentalId

LEFT JOIN Films
ON RentalDetails.filmId = Films.id

GROUP BY Rentals.id, Users.username, Users.email, Rentals.borrowDate, Rentals.dueDate, Rentals.returnDate, Rentals.status

ORDER BY Rentals.id";

$result = mysqli_query($scann, $query);
if (!$result) {
    die("Query Failed: " . mysqli_error($scann));       
}
$total_rentals = mysqli_num_rows($result);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Rentals</title>
</head>
<body>
    
    <h1>Manage Rentals</h1>
    <p><?php echo $total_rentals; ?> total transactions</p>
    <table border="1">

        <tr>
            <th>ID</th>
            <th>Member</th>
            <th>Films</th>
            <th>Borrow Date</th>
            <th>Due Date</th>
            <th>Return Date</th>
            <th>Status</th>
        </tr>

        <?php while ($row = mysqli_fetch_assoc($result)) { ?>

            <tr>
                <td><?php echo $row['id']; ?></td>
                <td>
                    <?php echo htmlspecialchars($row['username'], ENT_QUOTES, 'UTF-8'); ?>
                    <br>
                    <?php echo htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8'); ?>
                </td>
                <td><?php echo htmlspecialchars($row['film_list'] ?? '' , ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo $row['borrowDate'] ? date('d M Y', strtotime($row['borrowDate'])) : '-'; ?></td>
                <td><?php echo $row['dueDate'] ? date('d M Y', strtotime($row['dueDate'])) : '-'; ?></td>
                <td><?php echo $row['returnDate'] ? date('d M Y', strtotime($row['returnDate'])) : '-'; ?></td>
                <td><?php echo htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8'); ?></td>
            </tr>

        <?php } ?>

    </table>

</body>
</html>