<?php
require_once __DIR__ . "/../../../includes/functions.php";

$_SESSION["login_error"] = "Email verification is no longer required. Please login.";
header("Location: " . baseUrl("auth/login.php"));
exit();
