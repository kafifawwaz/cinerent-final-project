<?php
$basePath = $basePath ?? ((strpos($_SERVER['SCRIPT_NAME'], '/admin/') !== false) ? '../' : '');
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
          <li><a href="<?php echo $basePath; ?>index.php">Home</a></li>
          <li><a href="<?php echo $basePath; ?>catalog.php">Film Catalog</a></li>
          <li><a href="<?php echo $basePath; ?>login.php">Login</a></li>
          <li><a href="<?php echo $basePath; ?>register.php">Register</a></li>
        </ul>
      </div>
      <div>
        <h3>CONTACT US</h3>
        <a href="mailto:support@cinerent.com">support@cinerent.com</a>
        <p>+62 21 1234-5678</p>
        <address>Jakarta, Indonesia</address>
      </div>
    </footer>