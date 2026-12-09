<?php
require_once __DIR__ . '/../Config/database.php';

$isAdminDir = (strpos($_SERVER['SCRIPT_NAME'], '/admin/') !== false);
$basePath = $isAdminDir ? '../' : '';
$currentPage = basename($_SERVER['SCRIPT_NAME']);
$navCartCount = 0;

if (isset($_SESSION['user_id'])) {
  $navUserId = (int) $_SESSION['user_id'];
  $navStmt = mysqli_prepare($scann, "SELECT username, role FROM Users WHERE id = ?");
  mysqli_stmt_bind_param($navStmt, "i", $navUserId);
  mysqli_stmt_execute($navStmt);
  $navUser = mysqli_fetch_assoc(mysqli_stmt_get_result($navStmt));
  mysqli_stmt_close($navStmt);

  if ($navUser && $navUser['role'] === 'member') {
    $navCartStmt = mysqli_prepare($scann, "SELECT COUNT(*) AS cart_count FROM CartItems WHERE userId = ?");
    mysqli_stmt_bind_param($navCartStmt, "i", $navUserId);
    mysqli_stmt_execute($navCartStmt);
    $navCartRow = mysqli_fetch_assoc(mysqli_stmt_get_result($navCartStmt));
    $navCartCount = (int) ($navCartRow['cart_count'] ?? 0);
    mysqli_stmt_close($navCartStmt);
  }
}
?>

<nav class="navbar">
  <div class="navbar-inner">
    <h1><a href="<?php echo $basePath; ?>index.php">CineRent</a></h1>
    <ul>
      <li><a href="<?php echo $basePath; ?>index.php" class="nav-link <?php echo (!$isAdminDir && $currentPage === 'index.php') ? 'active' : ''; ?>">Home</a></li>
      <li><a href="<?php echo $basePath; ?>catalog.php" class="nav-link <?php echo (!$isAdminDir && ($currentPage === 'catalog.php' || $currentPage === 'film_detail.php')) ? 'active' : ''; ?>">Film Catalog</a></li>
      <?php 
        if (isset($_SESSION['user_id']) && isset($navUser)) {
          if ($navUser['role'] === 'admin') {
            $dashActive = $isAdminDir ? 'active' : '';
            echo <<<HTML
              <li><a href="{$basePath}admin/dashboard.php" class="nav-link $dashActive">Dashboard</a></li>
            HTML;
          } else {
            $cartActive = (!$isAdminDir && $currentPage === 'cart.php') ? 'active' : '';
            $rentalsActive = (!$isAdminDir && $currentPage === 'my_rentals.php') ? 'active' : '';
            $navCartBadge = $navCartCount > 0 ? "<span class=\"cart-count\">$navCartCount</span>" : "";
            echo <<<HTML
              <li><a href="{$basePath}cart.php" class="nav-link $cartActive">Cart $navCartBadge</a></li>
              <li><a href="{$basePath}my_rentals.php" class="nav-link $rentalsActive">My Rentals</a></li>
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
        $profileActive = (!$isAdminDir && $currentPage === 'profile.php') ? 'active' : '';
        echo <<<HTML
          <li><a href="{$basePath}profile.php" class="$profileActive">&#128100; $navUsername</a> <span class="role">$navRole</span></li>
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