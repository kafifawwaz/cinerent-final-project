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
    <h1><a href="<?php echo $basePath; ?>index.php">CineRent</a></h1>
    <ul>
      <li><a href="<?php echo $basePath; ?>index.php" class="nav-link">Home</a></li>
      <li><a href="<?php echo $basePath; ?>catalog.php" class="nav-link">Film Catalog</a></li>
      <?php 
        if (isset($_SESSION['user_id']) && isset($navUser)) {
          if ($navUser['role'] === 'admin') {
            echo <<<HTML
              <li><a href="{$basePath}admin/dashboard.php" class="nav-link">Dashboard</a></li>
            HTML;
          } else {
            echo <<<HTML
              <li><a href="{$basePath}cart.php" class="nav-link">Cart</a></li>
              <li><a href="{$basePath}my_rentals.php" class="nav-link">My Rentals</a></li>
            HTML;
          }
        }
      ?>
    </ul>
  </div>
  <ul>
    <?php 
      if (isset($_SESSION['user_id']) && isset($navUser)) {
        $navUsername = htmlspecialchars($navUser['username']);
        $navRole = htmlspecialchars($navUser['role']);
        echo <<<HTML
          <li><a href="{$basePath}profile.php">$navUsername</a> ($navRole)</li>
          <li><a href="{$basePath}logout.php" class="secondary-button">Logout</a></li>
        HTML;
      } else {
        echo <<<HTML
          <li><a href="{$basePath}login.php" class="secondary-button">Login</a></li>
          <li><a href="{$basePath}register.php" class="primary-button">Register</a></li>
        HTML;
      }
    ?>
  </ul>
</nav>