<?php
include './Config/database.php';
$query = "SELECT Films.*, Genre.name AS genreName
        FROM Films
        JOIN Genre ON Films.genreId = Genre.id";
$result = mysqli_query($scann, $query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cinerent</title>
</head>
<body>
    <h1> Film Catalog</h1>

    <div class="main">
        <?php while($film = mysqli_fetch_assoc($result)) { ?>
            <div class="movie">
                <img
                  src="<?php echo htmlspecialchars($film['imageURL']); ?>" alt="<?php echo htmlspecialchars($film['title']); ?>">
                  
                  <h3> <?php echo htmlspecialchars($film['title']); ?></h3>
                  <p>Director: <?php echo htmlspecialchars($film['director']); ?> </p>
                  <p>Relase Year: <?php echo $film['releaseYear']; ?> </p>
                  <p>Stock: <?php echo $film['stock']; ?> </p>
                  <a href= "film_detail.php?id=<?php echo $film['id']; ?>">
                    View Detail
                </a>
            </div>
        <?php } ?>
    </div>
</body>
</html>

