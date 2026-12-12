<?php 
include './Config/database.php';

if (isset($_SESSION['user_id'])) {
  header("Location: index.php");
  exit;
}

$error = '';
$succsess = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $username = trim($_POST['username'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $password = $_POST['password'] ?? '';
  $confirmPassword = $_POST['confirmPassword'] ?? '';
  $gender = $_POST['gender'] ?? '';
  $dateOfBirth = trim($_POST['dob'] ?? '');

  if (empty($username) || empty($email) || empty($password) || empty($confirmPassword) || empty($gender) || empty($dateOfBirth)) {
    $error = "All fields are required";
  } else if (strlen($username) < 4 || strlen($username) > 20) {
    $error = "Username must be between 4 and 20 characters";
  } else if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !str_ends_with($email, '@gmail.com')) {
    $error = "Email must end with '@gmail.com'";
  } else if (strlen($password) < 8) {
    $error = "Password must be at least 8 characters";
  } else if ($password !== $confirmPassword) {
    $error = "The password does not match";
  } else if ($gender !== 'Male' && $gender !== 'Female') {
    $error = "Choose gender";
  } else if (strtotime($dateOfBirth) === false || strtotime($dateOfBirth) >= strtotime(date('Y-m-d'))) {
    $error = "Date of birth must be a valid date in the past";
  } else {
    // cek username atau email sudah dipakai atau belum
    $checkStmt = mysqli_prepare($scann, "SELECT username, email FROM Users WHERE username = ? OR email = ?");
    mysqli_stmt_bind_param($checkStmt, "ss", $username, $email);
    mysqli_stmt_execute($checkStmt);
    $checkResult = mysqli_stmt_get_result($checkStmt);

    $usernameTaken = false;
    $emailTaken = false;

    while ($row = mysqli_fetch_assoc($checkResult)) {
        if (strcasecmp($row['username'], $username) === 0) {
            $usernameTaken = true;
        }
        if (strcasecmp($row['email'], $email) === 0) {
            $emailTaken = true;
        }
    }
    mysqli_stmt_close($checkStmt);

    if ($usernameTaken && $emailTaken) {
        $error = "Username and Email are already in use";
    } else if ($usernameTaken) {
        $error = "Username is already taken";
    } else if ($emailTaken) {
        $error = "Email is already registered";
    } else {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $role = 'member';
        $insertStmt = mysqli_prepare($scann, "INSERT INTO Users (username, email, password, gender, dateOfBirth, role) VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($insertStmt, "ssssss", $username, $email, $hashedPassword, $gender, $dateOfBirth, $role);

      if (mysqli_stmt_execute($insertStmt)) {
        $_SESSION['user_id'] = (int) mysqli_insert_id($scann);
        $_SESSION['username'] = $username;
        $_SESSION['role'] = 'member';
        mysqli_stmt_close($insertStmt);
        header("Location: catalog.php");
        exit;
        
      } else {
        $error = "Something went wrong: " . mysqli_error($scann);
        mysqli_stmt_close($insertStmt);
      }
    }
  }
}            
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register - Cinerent</title>
  <link rel="stylesheet" href="./assets/css/style.css">
  <link rel="stylesheet" href="./assets/css/register.css">
  <link rel="stylesheet" href="./assets/css/header.css">
  <link rel="stylesheet" href="./assets/css/footer.css">
</head>
<body>
  <?php include './includes/header.php'; ?>

  <div class="register-wrap">
    <form action="register.php" method="POST" class="registerForm">
      <h1>Cinerent</h1>
      <h2>Create Account</h2>
      <p class="join">Join CineRent and start renting today</p>

      <!-- error message nya nih -->
      <?php if (!empty($error)): ?>
        <p class="error-message"><?php echo $error;?></p>
      <?php endif;?>  

      <div class="input-wrap">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" placeholder="4-20 characters" value="<?php echo htmlspecialchars($username ?? ''); ?>">
      </div>

      <div class="input-wrap">
        <label for="email">Email</label>
        <input type="email" name="email" id="email" placeholder="example@gmail.com" value="<?php echo htmlspecialchars($email ?? ''); ?>">
      </div>

      <div class="wrap">
        <div class="input-wrap">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" placeholder="Min. 8 characters" >
        </div>
        <div class="input-wrap">
          <label for="confirmPassword">Confirm Password</label>
          <input type="password" id="confirmPassword" name="confirmPassword" placeholder="Repeat password"> 
        </div>
      </div>

      <div class="wrap">
        <div class="input-wrap">
          <label for="gender">Gender</label>
          <select name="gender" id="gender">
            <option value="">-- Select --</option>
            <option value="Male" <?php echo (($gender ?? '') === 'Male') ? 'selected' : ''; ?>>Male</option>
            <option value="Female" <?php echo (($gender ?? '') === 'Female') ? 'selected' : ''; ?>>Female</option>
          </select>
        </div>

        <div class="input-wrap">
          <label for="dob">Date of Birth</label>
          <input type="date" name="dob" id="dob" value="<?php echo htmlspecialchars($dateOfBirth ?? ''); ?>">
        </div>
      </div>  

      <button type="submit" class="primary-button">Create Account</button>

      <p class="login-redirect">
        Already have an account? <a href="login.php">Sign in</a>
      </p>
    </form>  
  </div>

  <?php include './includes/footer.php'; ?>
</body>
</html>