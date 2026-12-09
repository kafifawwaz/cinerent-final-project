<?php
include './Config/database.php';

// ini kalo udh login lgsg ke home
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// variable dummy
$error = '';
$email = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    // validate klo input kosong
    if (empty($email) || empty($password)) {
        $error = "Email and Password must be filled"; 
    } else {
        $loginStatement = mysqli_prepare($scann, "SELECT id, username, password, role FROM Users WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($loginStatement, "s", $email);
        mysqli_stmt_execute($loginStatement);
        $hasil = mysqli_stmt_get_result($loginStatement);
        $user = $hasil ? mysqli_fetch_assoc($hasil) : null;
        mysqli_stmt_close($loginStatement);

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            // save cookies 7 hari kalau remember me
            if ($remember) {
                setcookie('user_id', (string) $user['id'], time() + (86400 * 7), "/");
                // 86400 = detik dalam hari x 7 hari 
            }
            header("Location: index.php");
            exit;
        } else {
            $error = "Wrong email or password";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CineRent - Login</title>
    <link rel="stylesheet" href="./assets/css/header.css">
    <link rel="stylesheet" href="./assets/css/footer.css">
    <link rel="stylesheet" href="./assets/css/style.css">
    <link rel="stylesheet" href="./assets/css/login.css">
</head>
<body>
    <?php include './includes/header.php'; ?>

    <form action="login.php" method="POST" class="signin-form">
        <div class="header">
            <h1 class="login-h2">CineRent</h1>
            <h2 class="login-h3">Sign In</h2>
            <p class="login-p">Access your CineRent account</p>
        </div>

        <?php if (!empty($error)) { ?>
            <p class="error-message"><?php echo htmlspecialchars($error); ?></p>
        <?php } ?>

        <div class="input-wrap">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" placeholder="your@gmail.com" value="<?php echo htmlspecialchars($email); ?>" required>
        </div>
        <div class="input-wrap">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required placeholder="********">
        </div>

        <div class="input-wrap">
            <label>
                <input type="checkbox" name="remember"> Remember me for 7 days
            </label>
        </div>

        <button type="submit" class="primary-button">Sign In</button>
        <p>Don't have an account? <a href="register.php">Register here</a></p>
    </form>

    <?php include './includes/footer.php'; ?>
</body>
</html>
