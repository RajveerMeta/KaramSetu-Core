
<?php
require_once __DIR__ . "/../../../includes/functions.php";
require_once __DIR__ . "/../../db_config.php";
require_once __DIR__ . "/../../../includes/mailer.php";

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

    $sql = "SELECT id FROM users WHERE email = '$email'";
    $result = mysqli_query($con, $sql);

    if (mysqli_num_rows($result) > 0) {
        $_SESSION["register_error"] = "Email already registered.";
        header("Location: " . baseUrl('auth/register.php'));
        exit();
    }

    mysqli_begin_transaction($con);

    $sql = "INSERT INTO users (name, email, phone, password_hash, role, status)
            VALUES ('$name', '$email', '$phone', '$password', 'user', 'inactive')";

    if (mysqli_query($con, $sql)) {

        $userId = mysqli_insert_id($con);

        $sql = "INSERT INTO user_profiles (user_id) VALUES ('$userId')";

        if (mysqli_query($con, $sql)) {
            mysqli_commit($con);

            mysqli_query($con, "CREATE TABLE IF NOT EXISTS email_verifications (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                token VARCHAR(64) NOT NULL UNIQUE,
                expires_at DATETIME NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_user_id (user_id)
            )");

            $token = bin2hex(random_bytes(32));
            $expiresAt = date("Y-m-d H:i:s", strtotime("+24 hours"));

            $tokenStmt = mysqli_prepare($con, "INSERT INTO email_verifications (user_id, token, expires_at) VALUES (?, ?, ?)");
            if ($tokenStmt) {
                mysqli_stmt_bind_param($tokenStmt, "iss", $userId, $token, $expiresAt);
                mysqli_stmt_execute($tokenStmt);
                mysqli_stmt_close($tokenStmt);
            }

            $scheme = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") ? "https" : "http";
            $host = $_SERVER["HTTP_HOST"] ?? "localhost";
            $verifyUrl = $scheme . "://" . $host . baseUrl("Database/User/auth/verify_email.php?token=" . urlencode($token));

            $safeName = htmlspecialchars($name, ENT_QUOTES, "UTF-8");
            $safeUrl = htmlspecialchars($verifyUrl, ENT_QUOTES, "UTF-8");
            $subject = "Verify Your KarmaSetu Account";
            $body = '
                <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 24px; border: 1px solid #e5e7eb; border-radius: 12px; background-color: #ffffff;">
                    <h2 style="color: #1f4d3a; margin-top: 0;">Welcome to KarmaSetu, ' . $safeName . '!</h2>
                    <p style="color: #374151; font-size: 15px; line-height: 1.6;">
                        Thank you for registering. Please click the button below to verify your email address and activate your account:
                    </p>
                    <div style="text-align: center; margin: 28px 0;">
                        <a href="' . $safeUrl . '" style="display: inline-block; padding: 12px 28px; background-color: #1f4d3a; color: #ffffff; text-decoration: none; font-weight: bold; border-radius: 9999px; font-size: 15px;">
                            Verify Email &amp; Activate Account
                        </a>
                    </div>
                    <p style="color: #6b7280; font-size: 13px; line-height: 1.5;">
                        This link will expire in 24 hours. If the button does not work, copy and paste this link into your browser:<br>
                        <a href="' . $safeUrl . '" style="color: #1f4d3a; word-break: break-all;">' . $safeUrl . '</a>
                    </p>
                </div>
            ';

            if (sendEmail($email, $subject, $body)) {
                $_SESSION["register_success"] = "Account created! Please check your email and click the verification button to activate your account.";
            } else {
                $_SESSION["register_success"] = "Account created, but we could not send the verification email. Please contact support.";
            }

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
