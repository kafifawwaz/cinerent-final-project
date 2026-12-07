<?php

require_once __DIR__ . '/../Config/database.php';

if (isset($_SESSION['user_id'])) {
  $navUserId = (int) $_SESSION['user_id'];
  $navStmt = mysqli_prepare($scann, "SELECT username, role FROM Users WHERE id = ?");
  mysqli_stmt_bind_param($navStmt, "i", $navUserId);
  mysqli_stmt_execute($navStmt);
  $navUser = mysqli_fetch_assoc(mysqli_stmt_get_result($navStmt));
  mysqli_stmt_close($navStmt);
}

?>

<footer class="footer">
  <div>
    <h1>CineRent</h1>
    <p>
      Your premier destination for DVD & Blu-ray rentals. Thousands of
      titles, one platform.
    </p>
  </div>
  <div>
    <h3>QUICK LINKS</h3>
    <ul>
      <li><a href="index.php">Home</a></li>
      <li><a href="catalog.php">Film Catalog</a></li>
      <?php 
        if (empty($_SESSION['user_id'])) {
      ?>
      <li><a href="login.php">Login</a></li>
      <li><a href="register.php">Register</a></li>
      <?php } ?>
    </ul>
  </div>
  <div>
    <h3>CONTACT US</h3>
    <a href="mailto:support@cinerent.com">support@cinerent.com</a>
    <p>+62 21 1234-5678</p>
    <address>Jakarta, Indonesia</address>
  </div>
</footer>