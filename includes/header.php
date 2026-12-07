<?php
require_once __DIR__ . '/../Config/database.php';

$basePath = (strpos($_SERVER['SCRIPT_NAME'], '/admin/') !== false) ? '../' : '';

if (isset($_SESSION['user_id'])) {
  $navUserId = (int) $_SESSION['user_id'];
  $navStmt = mysqli_prepare($scann, "SELECT username, role FROM Users WHERE id = ?");
  mysqli_stmt_bind_param($navStmt, "i", $navUserId);
  mysqli_stmt_execute($navStmt);
  $navUser = mysqli_fetch_assoc(mysqli_stmt_get_result($navStmt));
  mysqli_stmt_close($navStmt);
}

?>

<nav class="navbar">
  <div class="navbar-inner">
    <h1><a href="index.php"></a>CineRent</h1>
    <ul>
      <li><a href="index.php" class="nav-link">Home</a></li>
      <li><a href="catalog.php" class="nav-link">Film Catalog</a></li>
      <?php 
        if (isset($_SESSION['user_id'])) {
          echo <<<HTML
            <li><a href="cart.php">Cart</a></li>
            <li><a href="my_rentals.php">My Rentals</a></li>
          HTML;
        }
      ?>
    </ul>
  </div>
  <ul>
    <?php 
      if (isset($_SESSION['user_id']) && isset($navUser)) {
        $navUsername = $navUser['username'];
        $navRole = $navUser['role'];
        echo <<<HTML
          <li><a href="profile.php">$navUsername</a> $navRole</li>
        HTML;
      } else {
        echo <<<HTML
          <li><a href="login.php" class="secondary-button">Login</a></li>
          <li><a href="register.php" class="primary-button">Register</a></li>
        HTML;
      }
    ?>

  </ul>
</nav>