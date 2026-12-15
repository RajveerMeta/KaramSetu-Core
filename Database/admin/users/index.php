
<?php
require_once __DIR__ . '/../../../includes/functions.php';
requireAdmin();
require_once __DIR__ . '/../../db_config.php';

// Add new user (any role)
if (isset($_POST['add_user'])) {
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $role = strtolower(trim((string) ($_POST['role'] ?? 'user')));
    $status = strtolower(trim((string) ($_POST['status'] ?? 'active')));

    if ($name === '' || $email === '' || $phone === '' || $password === '') {
        $_SESSION['user_message'] = 'All fields are required to add a user.';
        $_SESSION['user_message_type'] = 'error';
        header('Location: ' . baseUrl('admin/users/index.php'));
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['user_message'] = 'Please enter a valid email address.';
        $_SESSION['user_message_type'] = 'error';
        header('Location: ' . baseUrl('admin/users/index.php'));
        exit;
    }

    if (!in_array($role, ['user', 'ngo', 'admin'], true)) {
        $_SESSION['user_message'] = 'Invalid role selected.';
        $_SESSION['user_message_type'] = 'error';
        header('Location: ' . baseUrl('admin/users/index.php'));
        exit;
    }

    if (!in_array($status, ['active', 'inactive', 'pending'], true)) {
        $_SESSION['user_message'] = 'Invalid status selected.';
        $_SESSION['user_message_type'] = 'error';
        header('Location: ' . baseUrl('admin/users/index.php'));
        exit;
    }

    $checkStmt = mysqli_prepare($con, 'SELECT id FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1');
    if ($checkStmt) {
        mysqli_stmt_bind_param($checkStmt, 's', $email);
        mysqli_stmt_execute($checkStmt);
        $checkRes = mysqli_stmt_get_result($checkStmt);
        $exists = $checkRes && mysqli_num_rows($checkRes) > 0;
        mysqli_stmt_close($checkStmt);

        if ($exists) {
            $_SESSION['user_message'] = 'Email is already registered.';
            $_SESSION['user_message_type'] = 'error';
            header('Location: ' . baseUrl('admin/users/index.php'));
            exit;
        }
    }

    $passwordHash = hashPassword($password);

    mysqli_begin_transaction($con);

    $insertStmt = mysqli_prepare(
        $con,
        'INSERT INTO users (name, email, phone, password_hash, role, status) VALUES (?, ?, ?, ?, ?, ?)'
    );

    if ($insertStmt) {
        mysqli_stmt_bind_param($insertStmt, 'ssssss', $name, $email, $phone, $passwordHash, $role, $status);
        $inserted = mysqli_stmt_execute($insertStmt);
        $newUserId = mysqli_insert_id($con);
        mysqli_stmt_close($insertStmt);

        if ($inserted && $newUserId > 0) {
            $profileOk = true;
            if ($role === 'user') {
                $profStmt = mysqli_prepare($con, 'INSERT INTO user_profiles (user_id) VALUES (?)');
                if ($profStmt) {
                    mysqli_stmt_bind_param($profStmt, 'i', $newUserId);
                    $profileOk = mysqli_stmt_execute($profStmt);
                    mysqli_stmt_close($profStmt);
                } else {
                    $profileOk = false;
                }
            }

            if ($profileOk) {
                mysqli_commit($con);
                $_SESSION['user_message'] = 'User added successfully with role "' . $role . '".';
                $_SESSION['user_message_type'] = 'success';
                header('Location: ' . baseUrl('admin/users/index.php'));
                exit;
            }
        }
    }

    mysqli_rollback($con);
    $_SESSION['user_message'] = 'Unable to add user. Please try again.';
    $_SESSION['user_message_type'] = 'error';
    header('Location: ' . baseUrl('admin/users/index.php'));
    exit;
}

// Update user status
if (isset($_POST['update_status'])) {
    $userId = (int) $_POST['user_id'];
    $newStatus = $_POST['new_status'];

    if ($userId > 0 && in_array($newStatus, ['active', 'suspended'], true)) {
        $sql = "UPDATE users
                SET status = '$newStatus'
                WHERE id = $userId AND role = 'user'";

        if (mysqli_query($con, $sql)) {
            $_SESSION['user_message'] = 'User status updated successfully.';
            $_SESSION['user_message_type'] = 'success';
        } else {
            $_SESSION['user_message'] = 'Unable to update user status.';
            $_SESSION['user_message_type'] = 'error';
        }
    } else {
        $_SESSION['user_message'] = 'Invalid user or status.';
        $_SESSION['user_message_type'] = 'error';
    }

    header('Location: ' . baseUrl('admin/users/index.php'));
    exit;
}

// Search and filters
$search = '';
if (isset($_GET['search'])) {
    $search = trim($_GET['search']);
}

$statusFilter = '';
if (isset($_GET['status'])) {
    $statusFilter = $_GET['status'];
}

$registrationFilter = '';
if (isset($_GET['registration'])) {
    $registrationFilter = $_GET['registration'];
}

$where = " WHERE role = 'user' ";

$searchValue = mysqli_real_escape_string($con, $search);

if ($search !== '') {
    $where .= " AND (name LIKE '%$searchValue%'
                 OR email LIKE '%$searchValue%')";
}

if (in_array($statusFilter, ['active', 'suspended'], true)) {
    $where .= " AND status = '$statusFilter'";
}

if ($registrationFilter === 'month') {
    $where .= " AND created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
                AND created_at < DATE_FORMAT(CURDATE() + INTERVAL 1 MONTH, '%Y-%m-01')";
} elseif ($registrationFilter === 'three_months') {
    $where .= " AND created_at >= DATE_SUB(CURDATE(), INTERVAL 3 MONTH)
                AND created_at <= NOW()";
} elseif ($registrationFilter === 'year') {
    $where .= " AND YEAR(created_at) = YEAR(CURDATE())";
}

// Summary cards
$totalResult = mysqli_query(
    $con,
    "SELECT
        COUNT(*) AS total_users,
        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active_users,
        SUM(CASE WHEN status = 'suspended' THEN 1 ELSE 0 END) AS suspended_users,
        SUM(CASE
            WHEN created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
             AND created_at < DATE_FORMAT(CURDATE() + INTERVAL 1 MONTH, '%Y-%m-01')
            THEN 1 ELSE 0
        END) AS new_users
     FROM users
     WHERE role = 'user'"
);

$summary = mysqli_fetch_assoc($totalResult);

$totalUsers = (int) $summary['total_users'];
$activeUsers = (int) $summary['active_users'];
$suspendedUsers = (int) $summary['suspended_users'];
$newUsers = (int) $summary['new_users'];

// Fetch filtered users
$sql = "SELECT users.id,
               users.name,
               users.email,
               users.created_at,
               users.status,
               COALESCE((
                   SELECT COUNT(*)
                   FROM contributions c
                   WHERE c.user_id = users.id
                     AND c.fulfillment_status != 'cancelled'
               ), 0) AS total_contributions,
               COALESCE((
                   SELECT up.karma_points
                   FROM user_profiles up
                   WHERE up.user_id = users.id
                   LIMIT 1
               ), 0) AS karma_points
        FROM users
        $where
        ORDER BY users.id DESC";

$result = mysqli_query($con, $sql);

$users = [];

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $users[] = $row;
    }
}

// Flash message
$alertMessage = '';
if (isset($_SESSION['user_message'])) {
    $alertMessage = $_SESSION['user_message'];
}

$alertType = 'success';
if (isset($_SESSION['user_message_type'])) {
    $alertType = $_SESSION['user_message_type'];
}

unset($_SESSION['user_message'], $_SESSION['user_message_type']);
?>
