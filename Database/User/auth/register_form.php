
<?php
require_once __DIR__ . "/../../../includes/functions.php";
require_once __DIR__ . "/../../db_config.php";
require_once __DIR__ . "/../../../includes/notifications.php";

if (isset($_POST["register"])) {

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["password_confirmation"] ?? "";

    if ($name == "" || $email == "" || $phone == "" || $password == "") {
        $_SESSION["register_error"] = "All fields are required.";
        header("Location: " . baseUrl('auth/register.php'));
        exit();
    }

    if ($password != $confirmPassword) {
        $_SESSION["register_error"] = "Passwords do not match.";
        header("Location: " . baseUrl('auth/register.php'));
        exit();
    }

    if (!isset($_POST["terms"])) {
        $_SESSION["register_error"] = "Please accept the Terms and Conditions.";
        header("Location: " . baseUrl('auth/register.php'));
        exit();
    }

    $dupStmt = mysqli_prepare($con, "SELECT id FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1");
    $emailExists = false;
    if ($dupStmt) {
        mysqli_stmt_bind_param($dupStmt, "s", $email);
        mysqli_stmt_execute($dupStmt);
        $result = mysqli_stmt_get_result($dupStmt);
        $emailExists = $result && mysqli_num_rows($result) > 0;
        mysqli_stmt_close($dupStmt);
    }

    if ($emailExists) {
        $_SESSION["register_error"] = "Email already registered.";
        header("Location: " . baseUrl('auth/register.php'));
        exit();
    }

    $passwordHash = hashPassword($password);

    mysqli_begin_transaction($con);

    $insStmt = mysqli_prepare($con, "INSERT INTO users (name, email, phone, password_hash, role, status) VALUES (?, ?, ?, ?, 'user', 'active')");
    $inserted = false;
    $userId = 0;
    if ($insStmt) {
        mysqli_stmt_bind_param($insStmt, "ssss", $name, $email, $phone, $passwordHash);
        $inserted = mysqli_stmt_execute($insStmt);
        if ($inserted) {
            $userId = (int) mysqli_insert_id($con);
        }
        mysqli_stmt_close($insStmt);
    }

    if ($inserted && $userId > 0) {
        $profStmt = mysqli_prepare($con, "INSERT INTO user_profiles (user_id) VALUES (?)");
        $profOk = false;
        if ($profStmt) {
            mysqli_stmt_bind_param($profStmt, "i", $userId);
            $profOk = mysqli_stmt_execute($profStmt);
            mysqli_stmt_close($profStmt);
        }

        if ($profOk) {
            mysqli_commit($con);

            notifyAccountRegistered($email, $name);

            $_SESSION["register_success"] = "Account created successfully! Please login.";

            header("Location: " . baseUrl('auth/login.php'));
            exit();
        }
    }

    mysqli_rollback($con);
    $_SESSION["register_error"] = "Registration failed.";
    header("Location: " . baseUrl('auth/register.php'));
    exit();

} else {
    header("Location: " . baseUrl('auth/register.php'));
    exit();
}
?>
