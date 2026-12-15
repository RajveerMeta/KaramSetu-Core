<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!function_exists('asset')) {
    function asset($path) {
        return '/KaramSetu-Core/public/' . ltrim($path, '/');
    }
}

if (!function_exists('baseUrl')) {
    function baseUrl($path = '') {
        return '/KaramSetu-Core/' . ltrim($path, '/');
    }
}

if (!function_exists('e')) {
    function e($value) {
        return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('getSiteLogo')) {
    function getSiteLogo() {
        global $con;
        static $cachedLogo = null;
        if ($cachedLogo !== null) {
            return $cachedLogo;
        }
        $defaultLogo = '/KaramSetu-Core/uploads/Logo.png';
        if (isset($con) && $con) {
            try {
                $res = mysqli_query($con, "SELECT setting_value FROM site_settings WHERE setting_key = 'site_logo' LIMIT 1");
                if ($res && ($row = mysqli_fetch_assoc($res))) {
                    $val = trim((string)($row['setting_value'] ?? ''));
                    mysqli_free_result($res);
                    if ($val !== '') {
                        $cachedLogo = $val;
                        return $cachedLogo;
                    }
                }
            } catch (Throwable $e) {
                // Fallback to default logo
            }
        }
        $cachedLogo = $defaultLogo;
        return $cachedLogo;
    }
}

if (!function_exists('getUserAccountStatus')) {
    function getUserAccountStatus($userId) {
        global $con;
        if (!isset($con) || !$con) {
            @require_once __DIR__ . '/../Database/db_config.php';
        }
        $userId = (int)$userId;
        if ($userId <= 0 || !isset($con) || !$con) {
            return null;
        }
        $res = mysqli_query($con, "SELECT id, status, role FROM users WHERE id = $userId LIMIT 1");
        if ($res && $row = mysqli_fetch_assoc($res)) {
            return $row;
        }
        return null;
    }
}

if (!function_exists('getNgoRecordForUser')) {
    function getNgoRecordForUser($userId) {
        global $con;
        if (!isset($con) || !$con) {
            @require_once __DIR__ . '/../Database/db_config.php';
        }
        $userId = (int)$userId;
        if ($userId <= 0 || !isset($con) || !$con) {
            return null;
        }
        $res = mysqli_query($con, "SELECT * FROM ngos WHERE user_id = $userId LIMIT 1");
        if ($res && $row = mysqli_fetch_assoc($res)) {
            return $row;
        }
        return null;
    }
}

if (!function_exists('redirectUserToHomeDashboard')) {
    function redirectUserToHomeDashboard($role = null) {
        if ($role === null) {
            $role = strtolower(trim($_SESSION['user_role'] ?? ''));
        }
        if ($role === 'admin') {
            header('Location: ' . baseUrl('admin/dashboard.php'));
        } elseif ($role === 'ngo') {
            $userId = (int)($_SESSION['user_id'] ?? 0);
            $userStatus = getUserAccountStatus($userId);
            $ngo = getNgoRecordForUser($userId);
            $userStat = strtolower(trim($userStatus['status'] ?? ''));
            $ngoStat = strtolower(trim($ngo['verification_status'] ?? ''));

            if (!$userStatus || !$ngo || $userStat === 'suspended' || $ngoStat === 'suspended') {
                header('Location: ' . baseUrl('auth/logout.php'));
            } elseif ($userStat === 'active' && $ngoStat === 'approved') {
                header('Location: ' . baseUrl('ngo/dashboard.php'));
            } else {
                header('Location: ' . baseUrl('ngo/application-status.php'));
            }
        } elseif ($role === 'user') {
            header('Location: ' . baseUrl('user/dashboard.php'));
        } else {
            header('Location: ' . baseUrl('auth/login.php'));
        }
        exit;
    }
}

if (!function_exists('requireAdmin')) {
    function requireAdmin() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['user_id'])) {
            header('Location: ' . baseUrl('auth/login.php'));
            exit;
        }
        $role = strtolower(trim($_SESSION['user_role'] ?? ''));
        if ($role !== 'admin') {
            redirectUserToHomeDashboard($role);
            exit;
        }
        $userStatus = getUserAccountStatus((int)$_SESSION['user_id']);
        if (!$userStatus || $userStatus['status'] !== 'active' || $userStatus['role'] !== 'admin') {
            header('Location: ' . baseUrl('auth/logout.php'));
            exit;
        }
    }
}

if (!function_exists('requireUser')) {
    function requireUser() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['user_id'])) {
            header('Location: ' . baseUrl('auth/login.php'));
            exit;
        }
        $role = strtolower(trim($_SESSION['user_role'] ?? ''));
        if ($role !== 'user') {
            redirectUserToHomeDashboard($role);
            exit;
        }
        $userStatus = getUserAccountStatus((int)$_SESSION['user_id']);
        if (!$userStatus || $userStatus['status'] !== 'active' || $userStatus['role'] !== 'user') {
            header('Location: ' . baseUrl('auth/logout.php'));
            exit;
        }
    }
}

if (!function_exists('requireNgo')) {
    function requireNgo($allowPending = false) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['user_id'])) {
            header('Location: ' . baseUrl('auth/login.php'));
            exit;
        }
        $role = strtolower(trim($_SESSION['user_role'] ?? ''));
        if ($role !== 'ngo') {
            redirectUserToHomeDashboard($role);
            exit;
        }
        $userId = (int)$_SESSION['user_id'];
        $userStatus = getUserAccountStatus($userId);
        $ngo = getNgoRecordForUser($userId);

        if (!$userStatus || !$ngo) {
            header('Location: ' . baseUrl('auth/logout.php'));
            exit;
        }

        $userStat = strtolower(trim($userStatus['status'] ?? ''));
        $ngoStat = strtolower(trim($ngo['verification_status'] ?? ''));

        if ($userStat === 'suspended' || $ngoStat === 'suspended') {
            header('Location: ' . baseUrl('auth/logout.php'));
            exit;
        }

        $isPending = ($userStat === 'pending' || $ngoStat === 'pending');
        if ($isPending) {
            if ($allowPending) {
                return $ngo;
            } else {
                header('Location: ' . baseUrl('ngo/application-status.php'));
                exit;
            }
        }

        if ($userStat !== 'active' || $ngoStat !== 'approved') {
            if ($allowPending) {
                return $ngo;
            }
            header('Location: ' . baseUrl('ngo/application-status.php'));
            exit;
        }

        return $ngo;
    }
}

if (!function_exists('calculateMoneyKarmaPoints')) {
    /**
     * Calculate Karma points for a monetary contribution:
     * 1 point per complete ₹10 donated, capped at 250 points per contribution.
     */
    function calculateMoneyKarmaPoints($amount) {
        if (!is_numeric($amount)) {
            return 0;
        }
        $amount = (float)$amount;
        if (!is_finite($amount) || $amount < 10) {
            return 0;
        }
        $points = (int)floor($amount / 10.0);
        return min(250, max(0, $points));
    }
}

if (!function_exists('awardKarmaPoints')) {
    function awardKarmaPoints($userId, $points, $sourceType, $sourceId, $description = '') {
        global $con;
        if (!isset($con) || !$con) {
            @require_once __DIR__ . '/../Database/db_config.php';
        }
        $userId = (int)$userId;
        $points = (int)$points;
        $sourceId = (int)$sourceId;
        if ($userId <= 0 || $points <= 0 || !isset($con) || !$con) {
            return false;
        }

        $validSources = ['donation_money', 'donation_resource', 'volunteering', 'event_attendance', 'admin_adjustment'];
        if (!in_array($sourceType, $validSources, true)) {
            return false;
        }

        // Prevent duplicate award for the same activity
        $chkStmt = mysqli_prepare($con, "SELECT id FROM karma_transactions WHERE user_id = ? AND source_type = ? AND source_id = ? AND points > 0 LIMIT 1");
        if (!$chkStmt) {
            return false;
        }
        mysqli_stmt_bind_param($chkStmt, "isi", $userId, $sourceType, $sourceId);
        mysqli_stmt_execute($chkStmt);
        $chkRes = mysqli_stmt_get_result($chkStmt);
        if ($chkRes && mysqli_num_rows($chkRes) > 0) {
            mysqli_stmt_close($chkStmt);
            return false;
        }
        mysqli_stmt_close($chkStmt);

        if (empty($description)) {
            $description = "Awarded " . $points . " Karma points for " . str_replace('_', ' ', $sourceType);
        }

        // Insert into karma_transactions
        $insStmt = mysqli_prepare($con, "INSERT INTO karma_transactions (user_id, points, source_type, source_id, description, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        if (!$insStmt) {
            return false;
        }
        mysqli_stmt_bind_param($insStmt, "iisis", $userId, $points, $sourceType, $sourceId, $description);
        $insOk = mysqli_stmt_execute($insStmt);
        $txId = mysqli_insert_id($con);
        mysqli_stmt_close($insStmt);

        if (!$insOk) {
            return false;
        }

        // Update user_profiles karma_points
        $upProf = mysqli_prepare($con, "INSERT INTO user_profiles (user_id, karma_points, created_at, updated_at) VALUES (?, ?, NOW(), NOW()) ON DUPLICATE KEY UPDATE karma_points = karma_points + ?, updated_at = NOW()");
        if ($upProf) {
            mysqli_stmt_bind_param($upProf, "iii", $userId, $points, $points);
            mysqli_stmt_execute($upProf);
            mysqli_stmt_close($upProf);
        }

        // Synchronize source table if applicable
        if ($sourceType === 'donation_money' || $sourceType === 'donation_resource') {
            $upCont = mysqli_prepare($con, "UPDATE contributions SET karma_points_awarded = ?, updated_at = NOW() WHERE id = ?");
            if ($upCont) {
                mysqli_stmt_bind_param($upCont, "ii", $points, $sourceId);
                mysqli_stmt_execute($upCont);
                mysqli_stmt_close($upCont);
            }
        } elseif ($sourceType === 'volunteering') {
            $upVol = mysqli_prepare($con, "UPDATE volunteer_activities SET karma_points_awarded = ?, updated_at = NOW() WHERE id = ?");
            if ($upVol) {
                mysqli_stmt_bind_param($upVol, "ii", $points, $sourceId);
                mysqli_stmt_execute($upVol);
                mysqli_stmt_close($upVol);
            }
        }

        return $txId;
    }
}

if (!function_exists('reverseKarmaPoints')) {
    function reverseKarmaPoints($userId, $sourceType, $sourceId, $reason = '') {
        global $con;
        if (!isset($con) || !$con) {
            @require_once __DIR__ . '/../Database/db_config.php';
        }
        $userId = (int)$userId;
        $sourceId = (int)$sourceId;
        if ($userId <= 0 || $sourceId <= 0 || !isset($con) || !$con) {
            return false;
        }

        $validSources = ['donation_money', 'donation_resource', 'volunteering', 'event_attendance', 'admin_adjustment'];
        if (!in_array($sourceType, $validSources, true)) {
            return false;
        }

        // 1. Locate original positive earning transaction
        $chkStmt = mysqli_prepare($con, "SELECT id, points FROM karma_transactions WHERE user_id = ? AND source_type = ? AND source_id = ? AND points > 0 ORDER BY id DESC LIMIT 1");
        if (!$chkStmt) {
            return false;
        }
        mysqli_stmt_bind_param($chkStmt, "isi", $userId, $sourceType, $sourceId);
        mysqli_stmt_execute($chkStmt);
        $chkRes = mysqli_stmt_get_result($chkStmt);
        if (!$chkRes || mysqli_num_rows($chkRes) === 0) {
            mysqli_stmt_close($chkStmt);
            return false; // Never reverse unrewarded contributions
        }
        $origRow = mysqli_fetch_assoc($chkRes);
        $originalPoints = (int)$origRow['points'];
        mysqli_stmt_close($chkStmt);

        if ($originalPoints <= 0) {
            return false;
        }

        // 2. Prevent duplicate reversals
        $revChk = mysqli_prepare($con, "SELECT id FROM karma_transactions WHERE user_id = ? AND source_type = ? AND source_id = ? AND points < 0 LIMIT 1");
        if (!$revChk) {
            return false;
        }
        mysqli_stmt_bind_param($revChk, "isi", $userId, $sourceType, $sourceId);
        mysqli_stmt_execute($revChk);
        $revRes = mysqli_stmt_get_result($revChk);
        if ($revRes && mysqli_num_rows($revRes) > 0) {
            mysqli_stmt_close($revChk);
            return false; // Already reversed
        }
        mysqli_stmt_close($revChk);

        // 3. Record negative transaction preserving the original record
        $reversalPoints = -$originalPoints;
        if (empty($reason)) {
            $reason = "Reversal of " . $originalPoints . " Karma points for " . str_replace('_', ' ', $sourceType);
        }

        $insStmt = mysqli_prepare($con, "INSERT INTO karma_transactions (user_id, points, source_type, source_id, description, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        if (!$insStmt) {
            return false;
        }
        mysqli_stmt_bind_param($insStmt, "iisis", $userId, $reversalPoints, $sourceType, $sourceId, $reason);
        $insOk = mysqli_stmt_execute($insStmt);
        $txId = mysqli_insert_id($con);
        mysqli_stmt_close($insStmt);

        if (!$insOk) {
            return false;
        }

        // 4. Adjust user_profiles karma_points, never allowing negative balance
        $upProf = mysqli_prepare($con, "UPDATE user_profiles SET karma_points = GREATEST(0, CAST(karma_points AS SIGNED) - ?), updated_at = NOW() WHERE user_id = ?");
        if ($upProf) {
            mysqli_stmt_bind_param($upProf, "ii", $originalPoints, $userId);
            mysqli_stmt_execute($upProf);
            mysqli_stmt_close($upProf);
        }

        // 5. Update contributions if applicable
        if ($sourceType === 'donation_money' || $sourceType === 'donation_resource') {
            $upCont = mysqli_prepare($con, "UPDATE contributions SET karma_points_awarded = 0, updated_at = NOW() WHERE id = ?");
            if ($upCont) {
                mysqli_stmt_bind_param($upCont, "i", $sourceId);
                mysqli_stmt_execute($upCont);
                mysqli_stmt_close($upCont);
            }
        }

        return $txId;
    }
}

if (!function_exists('getUserKarmaSummary')) {
    function getUserKarmaSummary($userId) {
        global $con;
        if (!isset($con) || !$con) {
            @require_once __DIR__ . '/../Database/db_config.php';
        }
        $userId = (int)$userId;
        $summary = [
            'balance' => 0,
            'total_earned' => 0,
            'total_reversed' => 0,
            'transaction_count' => 0,
            'profile_karma' => 0
        ];
        if ($userId <= 0 || !isset($con) || !$con) {
            return $summary;
        }

        $stmt = mysqli_prepare($con, "SELECT 
            COALESCE(SUM(points), 0) AS balance,
            COALESCE(SUM(CASE WHEN points > 0 THEN points ELSE 0 END), 0) AS total_earned,
            COALESCE(SUM(CASE WHEN points < 0 THEN ABS(points) ELSE 0 END), 0) AS total_reversed,
            COUNT(*) AS transaction_count
        FROM karma_transactions WHERE user_id = ?");

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $userId);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            if ($res && $row = mysqli_fetch_assoc($res)) {
                $summary['balance'] = (int)$row['balance'];
                $summary['total_earned'] = (int)$row['total_earned'];
                $summary['total_reversed'] = (int)$row['total_reversed'];
                $summary['transaction_count'] = (int)$row['transaction_count'];
            }
            mysqli_stmt_close($stmt);
        }

        $pStmt = mysqli_prepare($con, "SELECT karma_points FROM user_profiles WHERE user_id = ? LIMIT 1");
        if ($pStmt) {
            mysqli_stmt_bind_param($pStmt, "i", $userId);
            mysqli_stmt_execute($pStmt);
            $pRes = mysqli_stmt_get_result($pStmt);
            if ($pRes && $pRow = mysqli_fetch_assoc($pRes)) {
                $summary['profile_karma'] = (int)$pRow['karma_points'];
            }
            mysqli_stmt_close($pStmt);
        }

        return $summary;
    }
}

if (!function_exists('getUserRecentKarmaTransactions')) {
    function getUserRecentKarmaTransactions($userId, $limit = 10) {
        global $con;
        if (!isset($con) || !$con) {
            @require_once __DIR__ . '/../Database/db_config.php';
        }
        $userId = (int)$userId;
        $limit = (int)$limit;
        if ($limit <= 0) {
            $limit = 10;
        }
        $transactions = [];
        if ($userId <= 0 || !isset($con) || !$con) {
            return $transactions;
        }

        $stmt = mysqli_prepare($con, "SELECT id, points, source_type, source_id, description, created_at FROM karma_transactions WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT ?");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "ii", $userId, $limit);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            if ($res) {
                while ($row = mysqli_fetch_assoc($res)) {
                    $transactions[] = $row;
                }
            }
            mysqli_stmt_close($stmt);
        }
        return $transactions;
    }
}

if (!function_exists('getNgoDocuments')) {
    function getNgoDocuments($ngoId) {
        global $con;
        if (!isset($con) || !$con) {
            @require_once __DIR__ . '/../Database/db_config.php';
        }
        $ngoId = (int)$ngoId;
        $documents = [];
        if ($ngoId <= 0 || !isset($con) || !$con) {
            return $documents;
        }
        $stmt = mysqli_prepare($con, "SELECT id, ngo_id, document_type, document_number, file_path, file_name, file_size, mime_type, created_at FROM ngo_documents WHERE ngo_id = ? ORDER BY created_at DESC, id DESC");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $ngoId);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            if ($res) {
                while ($row = mysqli_fetch_assoc($res)) {
                    $documents[] = $row;
                }
            }
            mysqli_stmt_close($stmt);
        }
        return $documents;
    }
}

if (!function_exists('syncUserKarmaBalance')) {
    function syncUserKarmaBalance($userId) {
        global $con;
        if (!isset($con) || !$con) {
            @require_once __DIR__ . '/../Database/db_config.php';
        }
        $userId = (int)$userId;
        if ($userId <= 0 || !isset($con) || !$con) {
            return 0;
        }

        $summary = getUserKarmaSummary($userId);
        $balance = max(0, (int)$summary['balance']);

        $stmt = mysqli_prepare($con, "INSERT INTO user_profiles (user_id, karma_points, created_at, updated_at) VALUES (?, ?, NOW(), NOW()) ON DUPLICATE KEY UPDATE karma_points = ?, updated_at = NOW()");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "iii", $userId, $balance, $balance);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
        return $balance;
    }
}

if (!function_exists('handleNgoDonationAction')) {
    function handleNgoDonationAction($con, $ngo_id, $contribId, $action) {
        $ngo_id = (int)$ngo_id;
        $contribId = (int)$contribId;
        if ($contribId <= 0 || $ngo_id <= 0) {
            return ['msg' => 'Contribution not found or access denied.', 'type' => 'error'];
        }

        mysqli_begin_transaction($con);
        $cCheck = mysqli_query($con, "SELECT c.*, n.name AS ngo_name FROM contributions c INNER JOIN ngos n ON n.id = c.ngo_id WHERE c.id = $contribId AND c.ngo_id = $ngo_id LIMIT 1 FOR UPDATE");
        if (!$cCheck || mysqli_num_rows($cCheck) === 0) {
            mysqli_rollback($con);
            return ['msg' => 'Contribution not found or access denied.', 'type' => 'error'];
        }

        $cRow = mysqli_fetch_assoc($cCheck);
        $donorUserId = !empty($cRow['user_id']) ? (int)$cRow['user_id'] : 0;
        $cType = $cRow['contribution_type'];

        if ($cType === 'money') {
            mysqli_rollback($con);
            return ['msg' => 'Payment status cannot be modified manually. Monetary donations are reconciled automatically.', 'type' => 'error'];
        }

        if ($action === 'mark_received') {
            if ($cRow['fulfillment_status'] !== 'pending') {
                mysqli_rollback($con);
                return ['msg' => 'Invalid status transition. Only pending contributions can be marked as received.', 'type' => 'error'];
            }
            $up = mysqli_query($con, "UPDATE contributions SET fulfillment_status = 'received', updated_at = NOW() WHERE id = $contribId");
            if (!$up) {
                mysqli_rollback($con);
                return ['msg' => 'Failed to update contribution status.', 'type' => 'error'];
            }
            $awarded = 0;
            if ($donorUserId > 0) {
                $pts = 50;
                if (awardKarmaPoints($donorUserId, $pts, 'donation_resource', $contribId, "Karma points for " . ucfirst($cType) . " donation to " . ($cRow['ngo_name'] ?? 'NGO'))) {
                    $awarded = $pts;
                }
            }
            mysqli_commit($con);
            @require_once __DIR__ . '/notifications.php';
            if (function_exists('notifyContributionStatusUpdated')) {
                notifyContributionStatusUpdated($con, $contribId, 'Received', $awarded);
            }
            return ['msg' => ucfirst($cType) . " contribution marked as received!" . ($awarded > 0 ? " Awarded $awarded Karma points to contributor." : ""), 'type' => 'success'];
        }

        if ($action === 'mark_completed' || $action === 'verify_resource') {
            if (!in_array($cRow['fulfillment_status'], ['pending', 'received'], true)) {
                mysqli_rollback($con);
                return ['msg' => 'Invalid status transition. Completed or cancelled contributions cannot be modified.', 'type' => 'error'];
            }
            $up = mysqli_query($con, "UPDATE contributions SET fulfillment_status = 'completed', updated_at = NOW() WHERE id = $contribId");
            if (!$up) {
                mysqli_rollback($con);
                return ['msg' => 'Failed to update contribution status.', 'type' => 'error'];
            }
            $awarded = 0;
            if ($donorUserId > 0) {
                $pts = 50;
                if (awardKarmaPoints($donorUserId, $pts, 'donation_resource', $contribId, "Karma points for " . ucfirst($cType) . " donation to " . ($cRow['ngo_name'] ?? 'NGO'))) {
                    $awarded = $pts;
                }
            }
            mysqli_commit($con);
            @require_once __DIR__ . '/notifications.php';
            if (function_exists('notifyContributionStatusUpdated')) {
                notifyContributionStatusUpdated($con, $contribId, 'Completed', $awarded);
            }
            return ['msg' => ucfirst($cType) . " contribution marked as completed!" . ($awarded > 0 ? " Awarded $awarded Karma points to contributor." : ""), 'type' => 'success'];
        }

        if ($action === 'cancel_resource' || $action === 'cancel_contribution') {
            if ($cRow['fulfillment_status'] === 'cancelled') {
                mysqli_rollback($con);
                return ['msg' => 'Contribution is already cancelled.', 'type' => 'error'];
            }
            $up = mysqli_query($con, "UPDATE contributions SET fulfillment_status = 'cancelled', updated_at = NOW() WHERE id = $contribId");
            if (!$up) {
                mysqli_rollback($con);
                return ['msg' => 'Failed to cancel contribution.', 'type' => 'error'];
            }
            $reversed = false;
            if ($donorUserId > 0 && reverseKarmaPoints($donorUserId, 'donation_resource', $contribId, "Points reversed due to cancellation of contribution #" . $cRow['contribution_reference'])) {
                $reversed = true;
            }
            mysqli_commit($con);
            @require_once __DIR__ . '/notifications.php';
            if (function_exists('notifyContributionStatusUpdated')) {
                notifyContributionStatusUpdated($con, $contribId, 'Cancelled', $reversed ? -(int)($cRow['karma_points_awarded'] ?? 0) : 0);
            }
            return ['msg' => "Contribution has been cancelled." . ($reversed ? " Awarded Karma points have been reversed." : ""), 'type' => 'success'];
        }

        mysqli_rollback($con);
        return ['msg' => 'Unrecognized action requested.', 'type' => 'error'];
    }
}

if (!function_exists('getPasswordResetEligibleAccount')) {
    /**
     * Fetch an account by email and evaluate whether it is eligible for password reset.
     * Returns null on statement preparation failure, otherwise ['account' => ?array, 'eligible' => bool, 'reason' => string].
     */
    function getPasswordResetEligibleAccount($con, $email) {
        $email = strtolower(trim((string) $email));
        if (!$con || $email === '') {
            return [
                'account' => null,
                'eligible' => false,
                'reason' => 'Please enter a valid email address.',
            ];
        }

        $stmt = mysqli_prepare(
            $con,
            "SELECT u.id, u.name, u.email, u.role, u.status,
                    n.id AS ngo_id, n.name AS ngo_name, n.verification_status
             FROM users u
             LEFT JOIN ngos n ON n.user_id = u.id
             WHERE LOWER(u.email) = ?
             LIMIT 1"
        );
        if (!$stmt) {
            return null;
        }

        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $account = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);

        if (!$account) {
            return [
                'account' => null,
                'eligible' => false,
                'reason' => 'No account is registered with this email address.',
            ];
        }

        $role = strtolower(trim((string) ($account['role'] ?? '')));
        $userStatus = strtolower(trim((string) ($account['status'] ?? '')));
        $ngoStatus = strtolower(trim((string) ($account['verification_status'] ?? '')));

        if ($userStatus === 'suspended') {
            return [
                'account' => $account,
                'eligible' => false,
                'reason' => 'Your account has been suspended. Please contact support for assistance.',
            ];
        }

        if ($userStatus === 'inactive') {
            return [
                'account' => $account,
                'eligible' => false,
                'reason' => 'Your account is currently inactive. Please contact support to reactivate it.',
            ];
        }

        if ($role === 'user') {
            if ($userStatus === 'pending') {
                return [
                    'account' => $account,
                    'eligible' => false,
                    'reason' => 'Your account is not active yet. Please verify your email address first.',
                ];
            }
            if ($userStatus !== 'active') {
                return [
                    'account' => $account,
                    'eligible' => false,
                    'reason' => 'Your user account status is not active.',
                ];
            }
            return [
                'account' => $account,
                'eligible' => true,
                'reason' => '',
            ];
        }

        if ($role === 'admin') {
            if ($userStatus !== 'active') {
                return [
                    'account' => $account,
                    'eligible' => false,
                    'reason' => 'Your administrator account status is not active.',
                ];
            }
            return [
                'account' => $account,
                'eligible' => true,
                'reason' => '',
            ];
        }

        if ($role === 'ngo') {
            if (empty($account['ngo_id'])) {
                return [
                    'account' => $account,
                    'eligible' => false,
                    'reason' => 'No NGO application profile is linked to this email. Please complete NGO registration or contact support.',
                ];
            }
            if ($ngoStatus === 'suspended') {
                return [
                    'account' => $account,
                    'eligible' => false,
                    'reason' => 'Your NGO account has been suspended. Please contact support for assistance.',
                ];
            }
            if (!in_array($userStatus, ['active', 'pending'], true)) {
                return [
                    'account' => $account,
                    'eligible' => false,
                    'reason' => 'Your NGO account status is not eligible for password reset.',
                ];
            }
            if (!in_array($ngoStatus, ['approved', 'pending', 'rejected'], true)) {
                return [
                    'account' => $account,
                    'eligible' => false,
                    'reason' => 'Your NGO verification status is not eligible for password reset.',
                ];
            }
            return [
                'account' => $account,
                'eligible' => true,
                'reason' => '',
            ];
        }

        return [
            'account' => $account,
            'eligible' => false,
            'reason' => 'This account role is not eligible for password reset.',
        ];
    }
}

if (!function_exists('validateStrongPasswordInput')) {
    /**
     * Validate password & confirmation against KarmaSetu's password policy.
     * Returns an empty string when valid, or a user-facing error message.
     */
    function validateStrongPasswordInput($password, $confirmPassword) {
        $password = (string) $password;
        $confirmPassword = (string) $confirmPassword;

        if ($password === '' || $confirmPassword === '') {
            return 'Both password fields are required.';
        }
        if (strlen($password) < 8 || strlen($password) > 25) {
            return 'Password must be between 8 and 25 characters.';
        }
        if (!preg_match('/[A-Z]/', $password)) {
            return 'Password must include at least one uppercase letter.';
        }
        if (!preg_match('/[a-z]/', $password)) {
            return 'Password must include at least one lowercase letter.';
        }
        if (!preg_match('/\d/', $password)) {
            return 'Password must include at least one number.';
        }
        if (!preg_match('/[@$!%*?&]/', $password)) {
            return 'Password must include at least one special character (@$!%*?&).';
        }
        if (!preg_match('/^[A-Za-z\d@$!%*?&]{8,25}$/', $password)) {
            return 'Password contains invalid characters. Only letters, numbers, and @$!%*?& are allowed.';
        }
        if (!hash_equals($password, $confirmPassword)) {
            return 'Passwords do not match.';
        }

        return '';
    }
}

if (!function_exists('hashPassword')) {
    /**
     * Hash a plaintext password using PHP's standard password_hash (bcrypt/default).
     */
    function hashPassword($plainPassword) {
        return password_hash((string) $plainPassword, PASSWORD_DEFAULT);
    }
}

if (!function_exists('verifyUserPassword')) {
    /**
     * Verify a plaintext password against a stored password hash.
     * Supports transparent rehash/upgrade of legacy plaintext rows if encountered.
     */
    function verifyUserPassword($plainPassword, $storedHash, $userId = 0) {
        global $con;

        $plainPassword = (string) $plainPassword;
        $storedHash = (string) $storedHash;
        $userId = (int) $userId;

        if ($plainPassword === '' || $storedHash === '') {
            return false;
        }

        $info = password_get_info($storedHash);
        $isHashed = ($info['algo'] ?? null) !== null;

        if ($isHashed) {
            if (!password_verify($plainPassword, $storedHash)) {
                return false;
            }
            $needsUpgrade = password_needs_rehash($storedHash, PASSWORD_DEFAULT);
        } else {
            if (!hash_equals($storedHash, $plainPassword)) {
                return false;
            }
            $needsUpgrade = true;
        }

        if ($needsUpgrade && $userId > 0) {
            if (!isset($con) || !$con) {
                @require_once __DIR__ . '/../Database/db_config.php';
            }
            if (isset($con) && $con) {
                $newHash = hashPassword($plainPassword);
                $upStmt = mysqli_prepare($con, "UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?");
                if ($upStmt) {
                    mysqli_stmt_bind_param($upStmt, "si", $newHash, $userId);
                    mysqli_stmt_execute($upStmt);
                    mysqli_stmt_close($upStmt);
                }
            }
        }

        return true;
    }
}


