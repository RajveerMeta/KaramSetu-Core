<?php
require_once __DIR__ . "/../../../includes/functions.php";
require_once __DIR__ . "/../../db_config.php";

$token = trim((string) ($_GET["token"] ?? ""));

if ($token === "") {
    $_SESSION["login_error"] = "Invalid verification link.";
    header("Location: " . baseUrl("auth/login.php"));
    exit();
}

mysqli_query($con, "CREATE TABLE IF NOT EXISTS email_verifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token VARCHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id)
)");

$stmt = mysqli_prepare($con, "SELECT id, user_id, expires_at FROM email_verifications WHERE token = ? LIMIT 1");
if (!$stmt) {
    $_SESSION["login_error"] = "Unable to verify email right now. Please try again.";
    header("Location: " . baseUrl("auth/login.php"));
    exit();
}

mysqli_stmt_bind_param($stmt, "s", $token);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);

if (!$row) {
    $_SESSION["login_error"] = "Invalid or already used verification link.";
    header("Location: " . baseUrl("auth/login.php"));
    exit();
}

$userId = (int) $row["user_id"];

if (strtotime((string) $row["expires_at"]) < time()) {
    $delStmt = mysqli_prepare($con, "DELETE FROM email_verifications WHERE user_id = ?");
    if ($delStmt) {
        mysqli_stmt_bind_param($delStmt, "i", $userId);
        mysqli_stmt_execute($delStmt);
        mysqli_stmt_close($delStmt);
    }
    $_SESSION["login_error"] = "Verification link has expired. Please register again or contact support.";
    header("Location: " . baseUrl("auth/login.php"));
    exit();
}

$updateStmt = mysqli_prepare($con, "UPDATE users SET status = 'active' WHERE id = ?");
if ($updateStmt) {
    mysqli_stmt_bind_param($updateStmt, "i", $userId);
    $updated = mysqli_stmt_execute($updateStmt);
    mysqli_stmt_close($updateStmt);

    if ($updated) {
        $delStmt = mysqli_prepare($con, "DELETE FROM email_verifications WHERE user_id = ?");
        if ($delStmt) {
            mysqli_stmt_bind_param($delStmt, "i", $userId);
            mysqli_stmt_execute($delStmt);
            mysqli_stmt_close($delStmt);
        }

        $_SESSION["register_success"] = "Email verified successfully! Your account is now active. Please login.";
        header("Location: " . baseUrl("auth/login.php"));
        exit();
    }
}

$_SESSION["login_error"] = "Unable to activate your account. Please try again.";
header("Location: " . baseUrl("auth/login.php"));
exit();
