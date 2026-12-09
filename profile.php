<?php
include './Config/database.php';

if (!isset($_SESSION['user_id'])) {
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

if (!$user) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $gender = $_POST['gender'] ?? '';
        $dateOfBirth = trim($_POST['dateOfBirth'] ?? '');

        if (empty($username)) {
            $usernameError = "Username is required.";
        } else if (strlen($username) < 4 || strlen($username) > 20) {
            $usernameError = "Username must be 4 - 20 characters.";
        } else {
            $checkUsername = mysqli_prepare($scann, "SELECT id FROM Users WHERE username = ? AND id != ?");
            mysqli_stmt_bind_param($checkUsername, "si", $username, $userId);
            mysqli_stmt_execute($checkUsername);
            if (mysqli_num_rows(mysqli_stmt_get_result($checkUsername)) > 0) {
                $usernameError = "Username already exists.";
            }
            mysqli_stmt_close($checkUsername);
        }

        if (empty($email)) {
            $emailError = "Email is required.";
        } else if (!filter_var($email, FILTER_VALIDATE_EMAIL) || substr($email, -10) !== '@gmail.com') {
            $emailError = "Email must end with @gmail.com.";
        } else {
            $checkEmail = mysqli_prepare($scann, "SELECT id FROM Users WHERE email = ? AND id != ?");
            mysqli_stmt_bind_param($checkEmail, "si", $email, $userId);
            mysqli_stmt_execute($checkEmail);
            if (mysqli_num_rows(mysqli_stmt_get_result($checkEmail)) > 0) {
                $emailError = "Email already exists.";
            }
            mysqli_stmt_close($checkEmail);
        }

        if (empty($gender)) {
            $genderError = "Gender is required.";
        } else if ($gender !== 'Male' && $gender !== 'Female') {
            $genderError = "Please select a valid gender.";
        }

        if (empty($dateOfBirth)) {
            $dobError = "Date of birth is required.";
        } else if (strtotime($dateOfBirth) === false || strtotime($dateOfBirth) >= strtotime(date('Y-m-d'))) {
            $dobError = "Please enter a valid date of birth in the past.";
        }

        if (empty($usernameError) && empty($emailError) && empty($genderError) && empty($dobError)) {
            $updateStmt = mysqli_prepare($scann, "UPDATE Users SET username = ?, email = ?, gender = ?, dateOfBirth = ? WHERE id = ?");
            mysqli_stmt_bind_param($updateStmt, "ssssi", $username, $email, $gender, $dateOfBirth, $userId);
            if (mysqli_stmt_execute($updateStmt)) {
                $_SESSION['username'] = $username;
                $profileSuccess = "Profile updated successfully.";
            }
            mysqli_stmt_close($updateStmt);
        }

        // Pertahankan input terbaru di form
        $user['username'] = $username;
        $user['email'] = $email;
        $user['gender'] = $gender;
        $user['dateOfBirth'] = $dateOfBirth;
    }


    if (isset($_POST['update_password'])) {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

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

        if (empty($currentPasswordError) && empty($newPasswordError) && empty($confirmPasswordError)) {
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $passStmt = mysqli_prepare($scann, "UPDATE Users SET password = ? WHERE id = ?");
            mysqli_stmt_bind_param($passStmt, "si", $hashedPassword, $userId);
            if (mysqli_stmt_execute($passStmt)) {
                $passwordSuccess = "Password updated successfully.";
                $user['password'] = $hashedPassword;
            }
            mysqli_stmt_close($passStmt);
        }
    }


    if (isset($_POST['delete_account'])) {
        $deletePassword = $_POST['delete_password'] ?? '';

        if (empty($deletePassword)) {
            $deletePasswordError = "Password confirmation is required.";
        } elseif (!password_verify($deletePassword, $user['password'])) {
            $deletePasswordError = "Incorrect password. Account deletion cancelled.";
        } else {
            $cekAktif = mysqli_prepare($scann, "SELECT id FROM Rentals WHERE userId = ? AND LOWER(status) != 'returned' LIMIT 1");
            mysqli_stmt_bind_param($cekAktif, "i", $userId);
            mysqli_stmt_execute($cekAktif);
            $masihPinjam = mysqli_num_rows(mysqli_stmt_get_result($cekAktif)) > 0;
            mysqli_stmt_close($cekAktif);

            if ($masihPinjam) {
                $deletePasswordError = "Cannot delete account while you still have active rentals.";
            } else {
                try {
                    $delCart = mysqli_prepare($scann, "DELETE FROM CartItems WHERE userId = ?");
                    mysqli_stmt_bind_param($delCart, "i", $userId);
                    mysqli_stmt_execute($delCart);
                    mysqli_stmt_close($delCart);

                    $delDetails = mysqli_prepare(
                        $scann,
                        "DELETE rd FROM RentalDetails rd
                        JOIN Rentals r ON rd.rentalId = r.id
                        WHERE r.userId = ?"
                    );
                    mysqli_stmt_bind_param($delDetails, "i", $userId);
                    mysqli_stmt_execute($delDetails);
                    mysqli_stmt_close($delDetails);

                    $delRentals = mysqli_prepare($scann, "DELETE FROM Rentals WHERE userId = ?");
                    mysqli_stmt_bind_param($delRentals, "i", $userId);
                    mysqli_stmt_execute($delRentals);
                    mysqli_stmt_close($delRentals);

                    $delUser = mysqli_prepare($scann, "DELETE FROM Users WHERE id = ?");
                    mysqli_stmt_bind_param($delUser, "i", $userId);
                    mysqli_stmt_execute($delUser);
                    mysqli_stmt_close($delUser);

                    session_unset();
                    session_destroy();
                    if (isset($_COOKIE['user_id'])) {
                        setcookie('user_id', '', time() - 3600, '/');
                    }

                    header("Location: index.php");
                    exit;
                } catch (mysqli_sql_exception $e) {
                    $deletePasswordError = "Failed to delete account: " . $e->getMessage();
                }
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
    <title>Cinerent</title>
    <link rel="stylesheet" href="./assets/css/header.css">
    <link rel="stylesheet" href="./assets/css/footer.css">
    <link rel="stylesheet" href="./assets/css/style.css">
    <link rel="stylesheet" href="./assets/css/profile.css">
</head>
<body>
    <?php include './includes/header.php'; ?>
    <main class="page-container">
        <div class="profile-header">
            <h1>My Profile</h1>
            <p>Manage your account information</p>
        </div>

        <section class="profile-card">
            <h2>Update Profile Info</h2>
            <?php if (!empty($profileSuccess)) { ?>
                <div class="profile-success"><?php echo htmlspecialchars($profileSuccess); ?></div>
            <?php } ?>

            <form method="POST" class="profile-form">
                <div class="profile-form-row">
                    <div class="profile-field">
                        <label for="username">Username</label>
                        <input type="text" name="username" id="username" value="<?php echo htmlspecialchars($user['username']); ?>">
                        <?php if (!empty($usernameError)) { ?>
                            <p class="username-error-message"><?php echo htmlspecialchars($usernameError); ?></p>
                        <?php } ?>
                    </div>

                    <div class="profile-field">
                        <label for="email">Email</label>
                        <input type="email" name="email" id="email" value="<?php echo htmlspecialchars($user['email']); ?>">
                        <?php if (!empty($emailError)) { ?>
                            <p class="email-error-message"><?php echo htmlspecialchars($emailError); ?></p>
                        <?php } ?>
                    </div>
                </div>

                <div class="profile-form-row">
                    <div class="profile-field">
                        <label for="gender">Gender</label>
                        <select name="gender" id="gender">
                            <option value="">-- Select --</option>
                            <option value="Male" <?php echo ($user['gender'] === 'Male') ? 'selected' : ''; ?>>Male</option>
                            <option value="Female" <?php echo ($user['gender'] === 'Female') ? 'selected' : ''; ?>>Female</option>
                        </select>
                        <?php if (!empty($genderError)) { ?>
                            <p class="error-message" id="gender-error"><?php echo htmlspecialchars($genderError); ?></p>
                        <?php } ?>
                    </div>

                    <div class="profile-field">
                        <label for="dateOfBirth">Date of Birth</label>
                        <input type="date" id="dateOfBirth" name="dateOfBirth" value="<?php echo htmlspecialchars($user['dateOfBirth']); ?>">
                        <?php if (!empty($dobError)) { ?>
                            <p class="error-message" id="DOB-error"><?php echo htmlspecialchars($dobError); ?></p>
                        <?php } ?>
                    </div>
                </div>

                <button type="submit" name="update_profile">Save Changes</button>
            </form>
        </section>

        <section class="profile-card">
            <h2>Change Password</h2>
            <?php if (!empty($passwordSuccess)) { ?>
                <div class="profile-success"><?php echo htmlspecialchars($passwordSuccess); ?></div>
            <?php } ?>

            <form method="POST" class="profile-form">
                <div class="profile-field">
                    <label for="current_password">Current Password</label>
                    <input type="password" name="current_password" id="current_password" placeholder="********" required>
                    <?php if (!empty($currentPasswordError)) { ?>
                        <p class="error-message"><?php echo htmlspecialchars($currentPasswordError); ?></p>
                    <?php } ?>
                </div>

                <div class="profile-form-row">
                    <div class="profile-field">
                        <label for="new_password">New Password</label>
                        <input type="password" name="new_password" id="new_password" placeholder="Min. 8 characters" required>
                        <?php if (!empty($newPasswordError)) { ?>
                            <p class="error-message"><?php echo htmlspecialchars($newPasswordError); ?></p>
                        <?php } ?>
                    </div>

                    <div class="profile-field">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" name="confirm_password" id="confirm_password" placeholder="Repeat new password" required>
                        <?php if (!empty($confirmPasswordError)) { ?>
                            <p class="error-message"><?php echo htmlspecialchars($confirmPasswordError); ?></p>
                        <?php } ?>
                    </div>
                </div>

                <button type="submit" name="update_password">Update Password</button>
            </form>
        </section>

        <section class="profile-card">
            <h2>Account Details</h2>
            <div class="account-details-row">
                <div class="account-detail-item">
                    <span>Role:</span>
                    <span class="role-badge"><?php echo htmlspecialchars(ucfirst($user['role'])); ?></span>
                </div>
                <div class="account-detail-item">
                    <span>Member since:</span>
                    <strong><?php echo !empty($user['createdAt']) ? date('d M Y', strtotime($user['createdAt'])) : '-'; ?></strong>
                </div>
            </div>
        </section>

        <section class="profile-card danger-card">
            <h2>Delete Account</h2>
            <p class="danger-text">Once you delete your account, all your data and rental history will be permanently removed.</p>

            <form method="POST" class="profile-form" onsubmit="return confirm('Are you sure you want to permanently delete your account?');">
                <div class="profile-field">
                    <label for="delete_password">Confirm Password</label>
                    <input type="password" name="delete_password" id="delete_password" placeholder="Enter your password to confirm" required>
                    <?php if (!empty($deletePasswordError)) { ?>
                        <p class="error-message"><?php echo htmlspecialchars($deletePasswordError); ?></p>
                    <?php } ?>
                </div>

                <button type="submit" name="delete_account" class="danger-button">Delete Account</button>
            </form>
        </section>
    </main>
    <?php include './includes/footer.php'; ?>
</body>
</html>