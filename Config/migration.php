<?php
require_once __DIR__ . '/connect.php';

// Migration 
$create_users_table = 
    "CREATE TABLE IF NOT EXISTS Users (
    id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    gender VARCHAR(10) NULL,
    dateOfBirth DATE NOT NULL,
    role VARCHAR(10) NOT NULL DEFAULT 'member',
    createdAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
)";

$create_genre_table = 
    "CREATE TABLE IF NOT EXISTS Genre (
    id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(30) NOT NULL,
    PRIMARY KEY (id)
)";

$create_films_table = 
    "CREATE TABLE IF NOT EXISTS Films (
    id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
    genreId INT(10) UNSIGNED NOT NULL,
    title VARCHAR(50) NOT NULL,
    description VARCHAR(300) NULL,
    director VARCHAR(50) NOT NULL,
    releaseYear INT(10) NOT NULL,
    stock INT(10) NOT NULL DEFAULT 0,
    imageURL VARCHAR(255) NOT NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_films_genre
        FOREIGN KEY (genreId) REFERENCES Genre(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
)";

$create_rentals_table = 
    "CREATE TABLE IF NOT EXISTS Rentals (
    id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
    userId INT(10) UNSIGNED NOT NULL,
    borrowDate DATE NOT NULL,
    dueDate DATE NOT NULL,
    returnDate DATE NULL,
    status VARCHAR(15) NOT NULL DEFAULT 'borrowed',
    createdAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_rentals_user
        FOREIGN KEY (userId) REFERENCES Users(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE
)";

$create_cartitems_table = 
    "CREATE TABLE IF NOT EXISTS CartItems (
    filmId INT(10) UNSIGNED NOT NULL,
    userId INT(10) UNSIGNED NOT NULL,
    addedDate DATE DEFAULT (CURRENT_DATE),
    PRIMARY KEY (userId, filmId),
    CONSTRAINT fk_cartitems_user
        FOREIGN KEY (userId) REFERENCES Users(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT fk_cartitems_film
        FOREIGN KEY (filmId) REFERENCES Films(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE
)";

$create_rentaldetails_table = 
    "CREATE TABLE IF NOT EXISTS RentalDetails (
    rentalId INT(10) UNSIGNED NOT NULL,
    filmId INT(10) UNSIGNED NOT NULL,
    PRIMARY KEY (rentalId, filmId),
    CONSTRAINT fk_rd_rental
        FOREIGN KEY (rentalId) REFERENCES Rentals(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT fk_rd_film
        FOREIGN KEY (filmId) REFERENCES Films(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE
)";

mysqli_query($scann, $create_users_table);
mysqli_query($scann, $create_genre_table);
mysqli_query($scann, $create_films_table);
mysqli_query($scann, $create_rentals_table);
mysqli_query($scann, $create_cartitems_table);
mysqli_query($scann, $create_rentaldetails_table);

// Seeder 

// Seed Admin Account | Default 
// [email: admin@gmail.com | pw: Admin@1234]
$cekUsers = mysqli_query($scann, "SELECT id FROM Users LIMIT 1");
if (mysqli_num_rows($cekUsers) == 0) {
    $statementUsers = mysqli_prepare(
        $scann,
        "INSERT INTO Users (username, email, password, gender, dateOfBirth, role)
        VALUES (?,?,?,?,?,?)"
    );
    $username = 'admin';
    $email = 'admin@gmail.com';
    $password = '$2a$12$WbQEZ4ok5VMe6/evcnKowOr6mp2DotJHkz3v90EbDFWFZnO/Mqzxq';
    $gender = 'Male';
    $dateOfBirth = '2005-05-05';
    $role = 'admin';

    mysqli_stmt_bind_param($statementUsers, "ssssss", $username, $email, $password, $gender, $dateOfBirth, $role);
    mysqli_stmt_execute($statementUsers);
    mysqli_stmt_close($statementUsers);
}

// Seed Genre Film (10 Genre)
$cekGenre = mysqli_query($scann, "SELECT id FROM Genre LIMIT 1");
if (mysqli_num_rows($cekGenre) == 0) {
    $genre = [
        'Action',
        'Drama',
        'Horror',
        'Comedy',
        'Science Fiction',
        'Romance',
        'Thriller',
        'Musical',
        'Crime',
        'Animation'
    ];

    $statementGenre = mysqli_prepare($scann, "INSERT INTO Genre (name) VALUES (?)");
    foreach ($genre as $genreName) {
        mysqli_stmt_bind_param($statementGenre, 's', $genreName);
        mysqli_stmt_execute($statementGenre);
    }
    mysqli_stmt_close($statementGenre);
}

// Seed Data Film (18 Film)
$cekFilms = mysqli_query($scann, "SELECT id FROM Films LIMIT 1");
if (mysqli_num_rows($cekFilms) == 0) {
    $films = [
        ['Forrest Gump', 'The presidencies of Kennedy and Johnson, the Vietnam War, and other historical events unfold from the perspective of an Alabama man with an IQ of 75.', 'Robert Zemeckis', 1994, 5, 2, 'https://upload.wikimedia.org/wikipedia/en/6/67/Forrest_Gump_poster.jpg'],
        ['Get Out', 'A young African-American visits his white girlfriend\'s parents for the weekend, where his uneasiness about their reception eventually reaches a boiling point.', 'Jordan Peele', 2017, 3, 3, 'https://thumb.wikimedia.org/wikipedia/en/thumb/a/a3/Get_Out_poster.png/250px-Get_Out_poster.png'],
        ['Hereditary', 'A grieving family is haunted by tragic and disturbing occurrences after the death of their secretive grandmother.', 'Ari Aster', 2018, 4, 3, 'https://thumb.wikimedia.org/wikipedia/en/thumb/d/d9/Hereditary.png/250px-Hereditary.png'],
        ['Home Alone', 'An eight-year-old troublemaker must protect his house from a pair of burglars when he is accidentally left home alone by his family during Christmas vacation.', 'Chris Columbus', 1990, 6, 4, 'https://upload.wikimedia.org/wikipedia/en/7/76/Home_alone_poster.jpg'],
        ['Inception', 'A thief who steals corporate secrets through the use of dream-sharing technology is given the inverse task of planting an idea into the mind of a C.E.O.', 'Christopher Nolan', 2010, 5, 5, 'https://upload.wikimedia.org/wikipedia/en/2/2e/Inception_%282010%29_theatrical_poster.jpg'],
        ['Interstellar', 'When Earth becomes uninhabitable in the future, a farmer and ex-NASA pilot is tasked to pilot a spacecraft to find a new planet for humans.', 'Christopher Nolan', 2014, 4, 5, 'https://upload.wikimedia.org/wikipedia/en/b/bc/Interstellar_film_poster.jpg'],
        ['La La Land', 'While navigating their careers in Los Angeles, a pianist and an actress fall in love while attempting to reconcile their aspirations for the future.', 'Damien Chazelle', 2016, 5, 8, 'https://thumb.wikimedia.org/wikipedia/en/thumb/a/ab/La_La_Land_%28film%29.png/250px-La_La_Land_%28film%29.png'],
        ['Mad Max: Fury Road', 'In a post-apocalyptic wasteland, a woman rebels against a tyrannical ruler in search for her homeland with the aid of a drifter named Max.', 'George Miller', 2015, 4, 1, 'https://thumb.wikimedia.org/wikipedia/en/thumb/6/6e/Mad_Max_Fury_Road.jpg/250px-Mad_Max_Fury_Road.jpg'],
        ['Parasite', 'Greed and class discrimination threaten the newly formed symbiotic relationship between the wealthy Park family and the destitute Kim clan.', 'Bong Joon-ho', 2019, 5, 7, 'https://thumb.wikimedia.org/wikipedia/en/thumb/5/53/Parasite_%282019_film%29.png/250px-Parasite_%282019_film%29.png'],
        ['Pulp Fiction', 'The lives of two mob hitmen, a boxer, a gangster and his wife, and a pair of diner bandits intertwine in four tales of violence and redemption.', 'Quentin Tarantino', 1994, 3, 9, 'https://thumb.wikimedia.org/wikipedia/en/thumb/0/06/Pulp_Fiction_%28Soundtrack%29.png/250px-Pulp_Fiction_%28Soundtrack%29.png'],
        ['Spirited Away', 'During her family\'s move to the suburbs, a sullen 10-year-old girl wanders into a world ruled by gods, witches and spirits.', 'Hayao Miyazaki', 2001, 5, 10, 'https://thumb.wikimedia.org/wikipedia/en/thumb/d/db/Spirited_Away_Japanese_poster.png/250px-Spirited_Away_Japanese_poster.png'],
        ['The Avengers', 'Earth\'s mightiest heroes must come together and learn to fight as a team if they are going to stop Loki and his alien army from enslaving humanity.', 'Joss Whedon', 2012, 6, 1, 'https://thumb.wikimedia.org/wikipedia/en/thumb/8/8a/The_Avengers_%282012_film%29_poster.jpg/250px-The_Avengers_%282012_film%29_poster.jpg'],
        ['The Dark Knight', 'When the menace known as the Joker wreaks havoc on Gotham, Batman must accept one of the greatest psychological tests of his ability to fight injustice.', 'Christopher Nolan', 2008, 5, 1, 'https://thumb.wikimedia.org/wikipedia/en/thumb/1/1c/The_Dark_Knight_%282008_film%29.jpg/250px-The_Dark_Knight_%282008_film%29.jpg'],
        ['The Grand Budapest Hotel', 'A writer encounters the owner of an aging high-class hotel, who tells him of his early years serving as a lobby boy under an exceptional concierge.', 'Wes Anderson', 2014, 4, 4, 'https://upload.wikimedia.org/wikipedia/en/1/1c/The_Grand_Budapest_Hotel.png'],
        ['The Notebook', 'An epic love story centered around an older man who reads aloud to a woman from a faded notebook that contains the story of their youth.', 'Nick Cassavetes', 2004, 5, 6, 'https://upload.wikimedia.org/wikipedia/en/8/86/Posternotebook.jpg'],
        ['The Shawshank Redemption', 'A banker convicted of murder forms a friendship over a number of years with an incarcerated contraband smuggling inmate while finding redemption.', 'Frank Darabont', 1994, 5, 2, 'https://upload.wikimedia.org/wikipedia/en/8/81/ShawshankRedemptionMoviePoster.jpg'],
        ['The Silence of the Lambs', 'A young F.B.I. cadet must receive the help of an incarcerated cannibalistic killer to help catch another serial killer who skins his victims.', 'Jonathan Demme', 1991, 3, 7, 'https://upload.wikimedia.org/wikipedia/en/8/86/The_Silence_of_the_Lambs_poster.jpg'],
        ['Toy Story', 'A cowboy doll is profoundly threatened and jealous when a new spaceman action figure supplants him as top toy in a boy\'s bedroom.', 'John Lasseter', 1995, 6, 10, 'https://upload.wikimedia.org/wikipedia/en/1/13/Toy_Story.jpg?']
    ];

    $statementFilm = mysqli_prepare(
        $scann,
        "INSERT INTO Films (title, description, director, releaseYear, stock, genreId, imageURL) 
        VALUES (?,?,?,?,?,?,?)"
    );

    foreach($films as $f) {
        mysqli_stmt_bind_param($statementFilm, "sssiiis", $f[0], $f[1], $f[2], $f[3], $f[4], $f[5], $f[6]);
        mysqli_stmt_execute($statementFilm);
    }
    mysqli_stmt_close($statementFilm);
}