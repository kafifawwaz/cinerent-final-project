<?php

include './Config/database.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId = (int) $_SESSION['user_id'];

$usernameError = "";
$emailError = "";
$genderError = "";
$dobError = "";
$profileSuccess = "";

$currentPasswordError = "";
$newPasswordError = "";
$confirmPasswordError = "";
$passwordSuccess = "";

$deletePasswordError = "";

// Ambil data user terbaru
$userStatement = mysqli_prepare($scann, "SELECT * FROM Users WHERE id = ?");
mysqli_stmt_bind_param($userStatement, "i", $userId);
mysqli_stmt_execute($userStatement);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($userStatement));
mysqli_stmt_close($userStatement);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // update profile info
    if (isset($_POST['update_profile'])) {
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $gender = $_POST['gender'] ?? '';
        $dateOfBirth = trim($_POST['dateOfBirth'] ?? '');

        if (empty($username)) {
            $usernameError = "Username is required."; 
        } else if (strlen($username) < 4 || strlen($username) > 20) {
            $usernameError = "Username must be 4 - 20 charaters.";
        } else {
            $checkUsername = mysqli_prepare($scann, "SELECT id FROM Users WHERE username = ? AND id != ?");
            mysqli_stmt_bind_param($checkUsername, "si", $username, $userId);
            mysqli_stmt_execute($checkUsername);
            if (mysqli_num_rows(mysqli_stmt_get_result($checkUsername)) > 0) {
                $usernameError = "Username already exists.";
            }
            mysqli_stmt_close($checkUsername);
        }
        if (empty($gender)) {
            $genderError = "Gender is required.";
        } else if ($gender !== 'Male' && $gender !== 'Female') {
            $genderError = "Please selec a valid gender.";
        }
        if (empty($dateOfBirth)) {
            $dobError = "Date of birth is required.";
        } else {
            $today = date('Y-m-d');
            if ($dateOfBirth >= $today) {
                $dobError = "Please enter a valid date of birth.";
            }
        }
        if (empty($usernameError) && empty($emailError) && empty($genderError) && empty($dobError)) {
            $updateStmt = mysqli_prepare($scann, "UPDATE Users SET username = ?, email = ?, gender = ?, dateOfBirth = ? WHERE id = ?");
            mysqli_stmt_bind_param($updateStmt, "ssssi", $username, $email, $gender, $dateOfBirth, $userId);
            if (mysqli_stmt_execute($updateStmt)) {
                $_SESSION['username'] = $username;
                $profileSuccess = "Profile updated successfully.";
                $user['username'] = $username;
                $user['email'] = $email;
                $user['gender'] = $gender;
                $user['dateOfBirth'] = $dateOfBirth;
            }
            mysqli_stmt_close($updateStmt);
        }
    }
    if (empty($username)) {
        $usernameError = "Username is required.";
    } else if (strlen($username) < 4 || strlen($username) > 20){
        $usernameError = "Username must be 4 - 20 characters. ";
    } else {
        $checkUsernameQuery = "SELECT id FROM Users WHERE username = ? AND id !=?";
        $checkUsername = mysqli_prepare($scann, $checkUsernameQuery);

        mysqli_stmt_bind_param($checkUsername, "si", $username, $userId);
        mysqli_stmt_execute($checkUsername);

        $checkUsernameResult = mysqli_stmt_get_result($checkUsername);

        if (mysqli_num_rows($checkUsernameResult) > 0){
            $usernameError = "Username already exists";
        }
    }
    if (empty($email)) {
        $emailError = "Email is required";
    } else if (substr($email, -10) != '@gmail.com') {
        $emailError = "Email must end with @gmail.com";
    } else {
        $checkEmailQuery = "SELECT id FROM Users WHERE email = ? AND id != ?";

        $checkEmail = mysqli_prepare($scann, $checkEmailQuery);

        mysqli_stmt_bind_param($checkEmail, "si", $email, $userId);
        mysqli_stmt_execute($checkEmail);

        $checkEmailResult = mysqli_stmt_get_result($checkEmail);

        if(mysqli_num_rows($checkEmailResult) > 0) {
            $emailError = "Email already exists";
        }
    }
    if (empty($gender)){
        $genderError = "Gender is required.";
    } elseif($gender != 'Male' && $gender != 'Female'){
        $genderError = "Please select a valid gender";
    }
    if(empty($dateOfBirth)){
        $dobError = "Date of birth is required";
    } else {
        $today = date('Y-m-d');
        if($dateOfBirth >= $today){
            $dobError = "Please enter a valid date of birth.";
        }
    }
    if (empty($usernameError) && empty($emailError) && empty($genderError) && empty($dobError)) {
        $updateStatement = mysqli_prepare($scann, "UPDATE Users SET username = ? , email = ?, gender = ?, dateOfBirth = ? WHERE id = ?");
        mysqli_stmt_bind_param($updateStatement, "ssssi", $username, $email, $gender, $dateOfBirth, $userId);
        if (mysqli_stmt_execute($updateStatement)) {
            $_SESSION['username'] = $username;
            $profileSuccess = "Profile updated successfully";
            $user['username'] = $username;
            $user['email'] = $email;
            $user['gender'] = $gender;
            $user['dateOfBirth'] = $dateOfBirth;
        }
        mysqli_stmt_close($updateStatement);
    }
}

// update password user
if (isset($_POST['update_password'])) {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    //
    if (empty($currentPassword)) {
        $currentPasswordError = "Current password is required.";
    } elseif (!password_verify($currentPassword, $user['password'])) {
        $currentPasswordError = "Current password is incorrect.";
    }
    if (empty($newPassword)) {
        $newPasswordError = "New password is required.";
    } elseif (strlen($newPassword) < 8) {
        $newPasswordError = "New password must be at least 8 characters.";
    }
    if ($newPassword !== $confirmPassword) {
        $confirmPasswordError = "Passwords do not match.";
    }
}

$query = "SELECT * FROM Users WHERE id = '$userId'";
$result = mysqli_query($scann, $query);

$user = mysqli_fetch_assoc($result);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cinerent</title>
    <link rel="stylesheet" href="./assets/css/header.css">
    <link rel="stylesheet" href="./assets/css/footer.css">
    <link rel="stylesheet" href="./assets/css/style.css">
    <link rel="stylesheet" href="./assets/css/profile.css">
</head>
<body>
    <?php include './includes/header.php'; ?>
    <main class="page-container">
        <h1>My Profile</h1>
        <p>Manage your account information</p>

        <h2>Update Profile Info</h2>
        <?php if (!empty($profileSuccess)) { ?>
            <p style="color: #22c55e; margin-bottom: 12px;"><?php echo htmlspecialchars($profileSuccess); ?></p>
        <?php } ?>

        <form method="POST">
            <div>
                <label for="username">Username</label>
                <input type="text" name="username" id="username"
                value="<?php echo htmlspecialchars($user['username']); ?>">
                <p class="username-error-message">
                    <?php echo htmlspecialchars($usernameError); ?>
                </p>
            </div>

            <div>
                <label for="email">Email</label>
                <input type="email" name="email" id="email"
                value="<?php echo htmlspecialchars($user['email']); ?>">
                <p class="email-error-message">
                    <?php echo htmlspecialchars($emailError); ?>
                </p>
            </div>

            <div>
                <label>Gender</label>
                <div class="radio-group">
                    <input type="radio" name="gender" id="male" value="Male"
                    <?php if ($user['gender'] == 'Male') echo 'checked'; ?>>
                    <label for="male">Male</label>

                    <input type="radio" name="gender" id="female" value="Female"
                    <?php if ($user['gender'] == 'Female') echo 'checked'; ?>>
                    <label for="female">Female</label>
                </div>
                <p class="error-message" id="gender-error">
                    <?php echo htmlspecialchars($genderError); ?>
                </p>
            </div>

            <div>
                <label for="dateOfBirth">Date Of Birth</label>
                <input type="date" id="dateOfBirth" name="dateOfBirth"
                value="<?php echo htmlspecialchars($user['dateOfBirth']); ?>">
                <p class="error-message" id="DOB-error">
                    <?php echo htmlspecialchars($dobError); ?>
                </p>
            </div>

            <button type="submit" name="update_profile">Update Profile</button>
        </form>

        <hr style="margin: 32px 0; border-color: rgba(255,255,255,0.1);">

        <h2>Update Password</h2>
        <?php if (!empty($passwordSuccess)) { ?>
            <p style="color: #22c55e; margin-bottom: 12px;"><?php echo htmlspecialchars($passwordSuccess); ?></p>
        <?php } ?>

        <form method="POST">
            <div>
                <label for="current_password">Current Password</label>
                <input type="password" name="current_password" id="current_password" required>
                <p class="error-message">
                    <?php echo htmlspecialchars($currentPasswordError); ?>
                </p>
            </div>

            <div>
                <label for="new_password">New Password (min. 8 characters)</label>
                <input type="password" name="new_password" id="new_password" required>
                <p class="error-message">
                    <?php echo htmlspecialchars($newPasswordError); ?>
                </p>
            </div>

            <div>
                <label for="confirm_password">Confirm New Password</label>
                <input type="password" name="confirm_password" id="confirm_password" required>
                <p class="error-message">
                    <?php echo htmlspecialchars($confirmPasswordError); ?>
                </p>
            </div>

            <button type="submit" name="update_password">Update Password</button>
        </form>

        <hr style="margin: 32px 0; border-color: rgba(255,255,255,0.1);">

        <h2>Delete Account</h2>
        <p>Once you delete your account, all your data and rental history will be permanently removed.</p>

        <form method="POST" onsubmit="return confirm('Are you sure you want to permanently delete your account?');">
            <div>
                <label for="delete_password">Confirm Password</label>
                <input type="password" name="delete_password" id="delete_password" required>
                <p class="error-message">
                    <?php echo htmlspecialchars($deletePasswordError); ?>
                </p>
            </div>

            <button type="submit" name="delete_account" style="background-color: #ef4444;">Delete My Account</button>
        </form>
    </main>
    <?php include './includes/footer.php'; ?>
</body>
</html>