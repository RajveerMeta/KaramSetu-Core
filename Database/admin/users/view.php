
<?php
require_once __DIR__ . '/../../../includes/functions.php';
requireAdmin();
require_once __DIR__ . '/../../db_config.php';

// Get user ID
$userId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($userId <= 0) {
    header('Location: ' . baseUrl('admin/users/index.php'));
    exit;
}

// Handle account status update (prepared statement)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['update_status'])) {
    $newStatus = trim((string) ($_POST['new_status'] ?? ''));

    if (in_array($newStatus, ['active', 'suspended'], true)) {
        $upStmt = mysqli_prepare(
            $con,
            "UPDATE users SET status = ?, updated_at = NOW() WHERE id = ? AND role = 'user'"
        );

        if ($upStmt) {
            mysqli_stmt_bind_param($upStmt, "si", $newStatus, $userId);
            $execOk = mysqli_stmt_execute($upStmt);
            mysqli_stmt_close($upStmt);

            if ($execOk) {
                header('Location: ' . baseUrl('admin/users/view.php?id=' . $userId . '&message=updated'));
                exit;
            }
        }
    }

    header('Location: ' . baseUrl('admin/users/view.php?id=' . $userId . '&message=error'));
    exit;
}

// Handle user profile & account data update (role = 'user' only)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['update_user'])) {
    $targetStmt = mysqli_prepare($con, "SELECT id FROM users WHERE id = ? AND role = 'user' LIMIT 1");
    $targetExists = false;
    if ($targetStmt) {
        mysqli_stmt_bind_param($targetStmt, 'i', $userId);
        mysqli_stmt_execute($targetStmt);
        $targetRes = mysqli_stmt_get_result($targetStmt);
        $targetExists = $targetRes && mysqli_num_rows($targetRes) > 0;
        mysqli_stmt_close($targetStmt);
    }

    if (!$targetExists) {
        header('Location: ' . baseUrl('admin/users/index.php'));
        exit;
    }

    $editName = trim((string) ($_POST['name'] ?? ''));
    $editEmail = trim((string) ($_POST['email'] ?? ''));
    $editPhone = trim((string) ($_POST['phone'] ?? ''));
    $editStatus = strtolower(trim((string) ($_POST['status'] ?? '')));
    $editDob = trim((string) ($_POST['dob'] ?? ''));
    $editCity = trim((string) ($_POST['city'] ?? ''));
    $editState = trim((string) ($_POST['state'] ?? ''));
    $newPassword = (string) ($_POST['new_password'] ?? '');

    $editError = '';

    if ($editName === '' || mb_strlen($editName, 'UTF-8') > 150) {
        $editError = 'Full name is required and must be 150 characters or fewer.';
    } elseif ($editEmail === '' || !filter_var($editEmail, FILTER_VALIDATE_EMAIL) || mb_strlen($editEmail, 'UTF-8') > 191) {
        $editError = 'Please enter a valid email address.';
    } elseif (!in_array($editStatus, ['active', 'inactive', 'suspended', 'pending'], true)) {
        $editError = 'Invalid account status selected.';
    }

    if ($editError === '' && $editPhone !== '') {
        $digitsOnly = preg_replace('/[^0-9]/', '', $editPhone);
        if (strlen($editPhone) > 20 || strlen($digitsOnly) < 10 || strlen($digitsOnly) > 15 || !preg_match('/^[\+]?[0-9\s\-]+$/', $editPhone)) {
            $editError = 'Please enter a valid phone number (10–15 digits).';
        }
    }

    if ($editError === '' && $editDob !== '') {
        $dobObj = DateTime::createFromFormat('Y-m-d', $editDob);
        if (!$dobObj || $dobObj->format('Y-m-d') !== $editDob) {
            $editError = 'Please enter a valid date of birth (YYYY-MM-DD).';
        } elseif ($dobObj > new DateTime('today')) {
            $editError = 'Date of birth cannot be in the future.';
        } elseif ($dobObj < new DateTime('1900-01-01')) {
            $editError = 'Date of birth must be after 1900.';
        }
    }

    if ($editError === '' && $editCity !== '' && mb_strlen($editCity, 'UTF-8') > 100) {
        $editError = 'City must be 100 characters or fewer.';
    }

    if ($editError === '' && $editState !== '' && mb_strlen($editState, 'UTF-8') > 100) {
        $editError = 'State must be 100 characters or fewer.';
    }

    if ($editError === '' && $newPassword !== '') {
        $pwErr = validateStrongPasswordInput($newPassword, $newPassword);
        if ($pwErr !== '') {
            $editError = $pwErr;
        }
    }

    if ($editError === '') {
        $dupStmt = mysqli_prepare($con, 'SELECT id FROM users WHERE LOWER(email) = LOWER(?) AND id != ? LIMIT 1');
        if ($dupStmt) {
            mysqli_stmt_bind_param($dupStmt, 'si', $editEmail, $userId);
            mysqli_stmt_execute($dupStmt);
            $dupRes = mysqli_stmt_get_result($dupStmt);
            if ($dupRes && mysqli_num_rows($dupRes) > 0) {
                $editError = 'This email address is already registered to another account.';
            }
            mysqli_stmt_close($dupStmt);
        } else {
            $editError = 'Unable to verify email uniqueness right now.';
        }
    }

    if ($editError !== '') {
        $_SESSION['user_edit_error'] = $editError;
        $_SESSION['user_edit_old'] = [
            'name' => $editName,
            'email' => $editEmail,
            'phone' => $editPhone,
            'status' => $editStatus,
            'dob' => $editDob,
            'city' => $editCity,
            'state' => $editState,
        ];
        header('Location: ' . baseUrl('admin/users/view.php?id=' . $userId . '&edit=1'));
        exit;
    }

    $phoneParam = $editPhone !== '' ? $editPhone : null;
    $dobParam = $editDob !== '' ? $editDob : null;
    $cityParam = $editCity !== '' ? $editCity : null;
    $stateParam = $editState !== '' ? $editState : null;

    mysqli_begin_transaction($con);

    try {
        if ($newPassword !== '') {
            $newPasswordHash = hashPassword($newPassword);
            $uStmt = mysqli_prepare(
                $con,
                "UPDATE users SET name = ?, email = ?, phone = ?, status = ?, password_hash = ?, updated_at = NOW() WHERE id = ? AND role = 'user'"
            );
            if (!$uStmt) {
                throw new Exception('Unable to prepare user update.');
            }
            mysqli_stmt_bind_param($uStmt, 'sssssi', $editName, $editEmail, $phoneParam, $editStatus, $newPasswordHash, $userId);
        } else {
            $uStmt = mysqli_prepare(
                $con,
                "UPDATE users SET name = ?, email = ?, phone = ?, status = ?, updated_at = NOW() WHERE id = ? AND role = 'user'"
            );
            if (!$uStmt) {
                throw new Exception('Unable to prepare user update.');
            }
            mysqli_stmt_bind_param($uStmt, 'ssssi', $editName, $editEmail, $phoneParam, $editStatus, $userId);
        }

        if (!mysqli_stmt_execute($uStmt)) {
            mysqli_stmt_close($uStmt);
            throw new Exception('Failed to update user record.');
        }
        mysqli_stmt_close($uStmt);

        $profCheckStmt = mysqli_prepare($con, 'SELECT id FROM user_profiles WHERE user_id = ? LIMIT 1');
        if (!$profCheckStmt) {
            throw new Exception('Unable to verify user profile record.');
        }
        mysqli_stmt_bind_param($profCheckStmt, 'i', $userId);
        mysqli_stmt_execute($profCheckStmt);
        $profCheckRes = mysqli_stmt_get_result($profCheckStmt);
        $hasProfileRow = $profCheckRes && mysqli_num_rows($profCheckRes) > 0;
        mysqli_stmt_close($profCheckStmt);

        if ($hasProfileRow) {
            $pStmt = mysqli_prepare(
                $con,
                'UPDATE user_profiles SET dob = ?, city = ?, state = ?, updated_at = NOW() WHERE user_id = ?'
            );
            if (!$pStmt) {
                throw new Exception('Unable to prepare profile update.');
            }
            mysqli_stmt_bind_param($pStmt, 'sssi', $dobParam, $cityParam, $stateParam, $userId);
        } else {
            $pStmt = mysqli_prepare(
                $con,
                'INSERT INTO user_profiles (user_id, dob, city, state, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())'
            );
            if (!$pStmt) {
                throw new Exception('Unable to prepare profile insert.');
            }
            mysqli_stmt_bind_param($pStmt, 'isss', $userId, $dobParam, $cityParam, $stateParam);
        }

        if (!mysqli_stmt_execute($pStmt)) {
            mysqli_stmt_close($pStmt);
            throw new Exception('Failed to update user profile.');
        }
        mysqli_stmt_close($pStmt);

        mysqli_commit($con);
        $_SESSION['user_edit_success'] = 'User details updated successfully.';
        header('Location: ' . baseUrl('admin/users/view.php?id=' . $userId));
        exit;
    } catch (Exception $e) {
        mysqli_rollback($con);
        $_SESSION['user_edit_error'] = 'Unable to update user details. Please try again.';
        $_SESSION['user_edit_old'] = [
            'name' => $editName,
            'email' => $editEmail,
            'phone' => $editPhone,
            'status' => $editStatus,
            'dob' => $editDob,
            'city' => $editCity,
            'state' => $editState,
        ];
        header('Location: ' . baseUrl('admin/users/view.php?id=' . $userId . '&edit=1'));
        exit;
    }
}

// Fetch user and profile details
$user = null;
$userStmt = mysqli_prepare(
    $con,
    "SELECT u.*,
            up.dob,
            up.city,
            up.state,
            up.karma_points AS profile_karma_points,
            up.email_notifications,
            up.donation_updates,
            up.event_notifications,
            up.ngo_activity_updates
     FROM users u
     LEFT JOIN user_profiles up ON up.user_id = u.id
     WHERE u.id = ? AND u.role = 'user'
     LIMIT 1"
);

if ($userStmt) {
    mysqli_stmt_bind_param($userStmt, "i", $userId);
    mysqli_stmt_execute($userStmt);
    $userRes = mysqli_stmt_get_result($userStmt);
    if ($userRes && mysqli_num_rows($userRes) > 0) {
        $user = mysqli_fetch_assoc($userRes);
    }
    mysqli_stmt_close($userStmt);
}

if (!$user) {
    header('Location: ' . baseUrl('admin/users/index.php'));
    exit;
}

// Prepare basic profile display values
$userName = trim((string) ($user['name'] ?? ''));
$userEmail = trim((string) ($user['email'] ?? ''));
$userPhone = trim((string) ($user['phone'] ?? ''));
$userPhone = $userPhone !== '' ? $userPhone : '—';

$city = trim((string) ($user['city'] ?? ''));
$state = trim((string) ($user['state'] ?? ''));
$locationParts = array_filter([$city, $state], static function ($v) {
    return $v !== '';
});
$userLocation = !empty($locationParts) ? implode(', ', $locationParts) : '—';

$userDob = !empty($user['dob']) ? date('d M Y', strtotime($user['dob'])) : '—';

$userStatus = strtolower(trim((string) ($user['status'] ?? 'active')));
if (!in_array($userStatus, ['active', 'inactive', 'suspended', 'pending'], true)) {
    $userStatus = 'active';
}

$registered = !empty($user['created_at']) ? date('d M Y', strtotime($user['created_at'])) : '—';

// Generate avatar initials
$nameParts = preg_split('/\s+/', $userName) ?: [];
$initials = '';
foreach ($nameParts as $part) {
    if ($part !== '') {
        $initials .= strtoupper(substr($part, 0, 1));
    }
    if (strlen($initials) >= 2) {
        break;
    }
}
if ($initials === '') {
    $initials = 'U';
}

$statusBadgeMap = [
    'active' => 'bg-green-100 text-green-800 border-green-200',
    'pending' => 'bg-yellow-100 text-yellow-800 border-yellow-200',
    'inactive' => 'bg-charcoal/10 text-charcoal border-charcoal/20',
    'suspended' => 'bg-red-100 text-red-800 border-red-200',
];
$statusClass = $statusBadgeMap[$userStatus] ?? $statusBadgeMap['active'];
$statusText = ucfirst($userStatus);

// Karma summary & leaderboard rank
$karmaSummary = getUserKarmaSummary($userId);
$karmaPoints = $user['profile_karma_points'] !== null
    ? (int) $user['profile_karma_points']
    : (int) $karmaSummary['balance'];
$karmaEarned = (int) ($karmaSummary['total_earned'] ?? 0);
$karmaReversed = (int) ($karmaSummary['total_reversed'] ?? 0);
$karmaTxCount = (int) ($karmaSummary['transaction_count'] ?? 0);

$leaderboardRankDisplay = 'Unranked';
$activeRankedUsers = 0;

$totalRankedRes = mysqli_query(
    $con,
    "SELECT COUNT(*) AS cnt FROM users WHERE role = 'user' AND status = 'active'"
);
if ($totalRankedRes && $rRow = mysqli_fetch_assoc($totalRankedRes)) {
    $activeRankedUsers = (int) $rRow['cnt'];
}

if ($userStatus === 'active' && $karmaPoints > 0) {
    $rankStmt = mysqli_prepare(
        $con,
        "SELECT 1 + COUNT(*) AS user_rank
         FROM users u
         LEFT JOIN user_profiles up ON up.user_id = u.id
         WHERE u.role = 'user'
           AND u.status = 'active'
           AND (
               COALESCE(up.karma_points, 0) > ?
               OR (COALESCE(up.karma_points, 0) = ? AND u.id < ?)
           )"
    );
    if ($rankStmt) {
        mysqli_stmt_bind_param($rankStmt, "iii", $karmaPoints, $karmaPoints, $userId);
        mysqli_stmt_execute($rankStmt);
        $rankRes = mysqli_stmt_get_result($rankStmt);
        if ($rankRes && $rankRow = mysqli_fetch_assoc($rankRes)) {
            $leaderboardRankDisplay = '#' . (int) $rankRow['user_rank'];
        }
        mysqli_stmt_close($rankStmt);
    }
}

// Aggregate contribution statistics
$totalContributions = 0;
$completedContributions = 0;
$pendingContributions = 0;
$totalContributed = 0.0;
$resourceContributionsCount = 0;

$contribStatStmt = mysqli_prepare(
    $con,
    "SELECT
        COUNT(CASE WHEN fulfillment_status != 'cancelled' THEN 1 END) AS active_count,
        COUNT(CASE WHEN (contribution_type = 'money' AND payment_status = 'completed' AND fulfillment_status != 'cancelled')
                     OR (contribution_type != 'money' AND fulfillment_status = 'completed') THEN 1 END) AS completed_count,
        COUNT(CASE WHEN fulfillment_status IN ('pending', 'received') THEN 1 END) AS pending_count,
        COUNT(CASE WHEN contribution_type != 'money' AND fulfillment_status != 'cancelled' THEN 1 END) AS resource_count,
        COALESCE(SUM(CASE WHEN contribution_type = 'money' AND payment_status = 'completed' AND fulfillment_status != 'cancelled' THEN monetary_amount ELSE 0 END), 0) AS total_money
     FROM contributions
     WHERE user_id = ?"
);
if ($contribStatStmt) {
    mysqli_stmt_bind_param($contribStatStmt, "i", $userId);
    mysqli_stmt_execute($contribStatStmt);
    $csRes = mysqli_stmt_get_result($contribStatStmt);
    if ($csRes && $csRow = mysqli_fetch_assoc($csRes)) {
        $totalContributions = (int) ($csRow['active_count'] ?? 0);
        $completedContributions = (int) ($csRow['completed_count'] ?? 0);
        $pendingContributions = (int) ($csRow['pending_count'] ?? 0);
        $resourceContributionsCount = (int) ($csRow['resource_count'] ?? 0);
        $totalContributed = (float) ($csRow['total_money'] ?? 0);
    }
    mysqli_stmt_close($contribStatStmt);
}

// Aggregate event booking & volunteer statistics
$eventsJoined = 0;
$totalBookingsCount = 0;
$totalTicketsBooked = 0;

$bookingStatStmt = mysqli_prepare(
    $con,
    "SELECT
        COUNT(DISTINCT CASE WHEN booking_status != 'cancelled' THEN event_id END) AS distinct_events,
        COUNT(CASE WHEN booking_status != 'cancelled' THEN 1 END) AS active_bookings,
        COALESCE(SUM(CASE WHEN booking_status != 'cancelled' THEN quantity ELSE 0 END), 0) AS total_tickets
     FROM event_bookings
     WHERE user_id = ?"
);
if ($bookingStatStmt) {
    mysqli_stmt_bind_param($bookingStatStmt, "i", $userId);
    mysqli_stmt_execute($bookingStatStmt);
    $bsRes = mysqli_stmt_get_result($bookingStatStmt);
    if ($bsRes && $bsRow = mysqli_fetch_assoc($bsRes)) {
        $eventsJoined = (int) ($bsRow['distinct_events'] ?? 0);
        $totalBookingsCount = (int) ($bsRow['active_bookings'] ?? 0);
        $totalTicketsBooked = (int) ($bsRow['total_tickets'] ?? 0);
    }
    mysqli_stmt_close($bookingStatStmt);
}

$volunteerCompletedCount = 0;
$volunteerHoursTotal = 0.0;

$volStatStmt = mysqli_prepare(
    $con,
    "SELECT
        COUNT(CASE WHEN status = 'completed' THEN 1 END) AS completed_cnt,
        COALESCE(SUM(CASE WHEN status = 'completed' THEN hours_completed ELSE 0 END), 0) AS total_hours
     FROM volunteer_activities
     WHERE user_id = ?"
);
if ($volStatStmt) {
    mysqli_stmt_bind_param($volStatStmt, "i", $userId);
    mysqli_stmt_execute($volStatStmt);
    $vsRes = mysqli_stmt_get_result($volStatStmt);
    if ($vsRes && $vsRow = mysqli_fetch_assoc($vsRes)) {
        $volunteerCompletedCount = (int) ($vsRow['completed_cnt'] ?? 0);
        $volunteerHoursTotal = (float) ($vsRow['total_hours'] ?? 0);
    }
    mysqli_stmt_close($volStatStmt);
}

// Fetch recent contributions (max 10)
$contributions = [];
$contribListStmt = mysqli_prepare(
    $con,
    "SELECT
        c.id,
        c.contribution_reference,
        c.contribution_type,
        c.monetary_amount,
        c.payment_status,
        c.fulfillment_status,
        c.karma_points_awarded,
        c.is_anonymous,
        c.created_at,
        ca.id AS cause_id,
        ca.title AS cause_title,
        n.name AS ngo_name,
        (SELECT COALESCE(SUM(ci.quantity), 0) FROM contribution_items ci WHERE ci.contribution_id = c.id) AS total_item_qty,
        (SELECT GROUP_CONCAT(
            CONCAT(
                COALESCE(NULLIF(ci.item_name, ''), NULLIF(ci.sub_type, ''), ci.category),
                ' (',
                ci.quantity,
                CASE WHEN ci.unit IS NOT NULL AND ci.unit != '' THEN CONCAT(' ', ci.unit) ELSE '' END,
                ')'
            ) SEPARATOR ', '
        ) FROM contribution_items ci WHERE ci.contribution_id = c.id) AS item_summary
     FROM contributions c
     LEFT JOIN causes ca ON ca.id = c.cause_id
     LEFT JOIN ngos n ON n.id = c.ngo_id
     WHERE c.user_id = ?
     ORDER BY c.created_at DESC, c.id DESC
     LIMIT 10"
);

if ($contribListStmt) {
    mysqli_stmt_bind_param($contribListStmt, "i", $userId);
    mysqli_stmt_execute($contribListStmt);
    $clRes = mysqli_stmt_get_result($contribListStmt);
    if ($clRes) {
        while ($row = mysqli_fetch_assoc($clRes)) {
            $type = $row['contribution_type'];
            if ($type === 'money') {
                $amountDisplay = '₹' . number_format((float) ($row['monetary_amount'] ?? 0), 2);
                $statusVal = $row['fulfillment_status'] === 'cancelled'
                    ? 'cancelled'
                    : ($row['payment_status'] ?? 'pending');
            } else {
                $qty = (int) ($row['total_item_qty'] ?? 0);
                $summary = trim((string) ($row['item_summary'] ?? ''));
                $amountDisplay = $summary !== ''
                    ? $summary
                    : ($qty > 0 ? $qty . ' ' . ($qty === 1 ? 'item' : 'items') : '—');
                $statusVal = $row['fulfillment_status'] ?? 'pending';
            }

            $causeDisplay = !empty($row['cause_title'])
                ? $row['cause_title']
                : (!empty($row['ngo_name']) ? 'Direct Support — ' . $row['ngo_name'] : 'General Contribution');

            $contributions[] = [
                'id' => (int) $row['id'],
                'reference' => $row['contribution_reference'] ?? '',
                'cause' => $causeDisplay,
                'ngo_name' => $row['ngo_name'] ?? '',
                'type' => ucfirst($type === 'items' ? 'Useful Items' : $type),
                'amount' => $amountDisplay,
                'date' => !empty($row['created_at']) ? date('d M Y', strtotime($row['created_at'])) : '—',
                'status' => strtolower($statusVal),
                'karma' => (int) ($row['karma_points_awarded'] ?? 0),
                'is_anonymous' => !empty($row['is_anonymous']),
            ];
        }
    }
    mysqli_stmt_close($contribListStmt);
}

// Fetch recent event bookings (max 10)
$eventBookings = [];
$bookingListStmt = mysqli_prepare(
    $con,
    "SELECT
        eb.id,
        eb.booking_reference,
        eb.quantity,
        eb.total_amount,
        eb.booking_status,
        eb.created_at,
        e.id AS event_id,
        e.title AS event_title,
        e.event_date,
        n.name AS ngo_name
     FROM event_bookings eb
     INNER JOIN events e ON e.id = eb.event_id
     LEFT JOIN ngos n ON n.id = e.ngo_id
     WHERE eb.user_id = ?
     ORDER BY eb.created_at DESC, eb.id DESC
     LIMIT 10"
);

if ($bookingListStmt) {
    mysqli_stmt_bind_param($bookingListStmt, "i", $userId);
    mysqli_stmt_execute($bookingListStmt);
    $blRes = mysqli_stmt_get_result($bookingListStmt);
    if ($blRes) {
        while ($row = mysqli_fetch_assoc($blRes)) {
            $eventBookings[] = [
                'id' => (int) $row['id'],
                'event_id' => (int) $row['event_id'],
                'reference' => $row['booking_reference'] ?? '',
                'event_title' => $row['event_title'] ?? 'Event',
                'ngo_name' => $row['ngo_name'] ?? '—',
                'event_date' => !empty($row['event_date']) ? date('d M Y', strtotime($row['event_date'])) : '—',
                'quantity' => (int) ($row['quantity'] ?? 1),
                'total_amount' => (float) ($row['total_amount'] ?? 0),
                'status' => strtolower($row['booking_status'] ?? 'confirmed'),
                'booked_at' => !empty($row['created_at']) ? date('d M Y', strtotime($row['created_at'])) : '—',
            ];
        }
    }
    mysqli_stmt_close($bookingListStmt);
}

// Fetch volunteer activities (max 10)
$volunteerActivities = [];
$volListStmt = mysqli_prepare(
    $con,
    "SELECT
        va.id,
        va.event_id,
        va.title,
        va.volunteer_role,
        va.activity_date,
        va.hours_completed,
        va.status,
        va.karma_points_awarded,
        n.name AS ngo_name
     FROM volunteer_activities va
     LEFT JOIN ngos n ON n.id = va.ngo_id
     WHERE va.user_id = ?
     ORDER BY va.activity_date DESC, va.id DESC
     LIMIT 10"
);

if ($volListStmt) {
    mysqli_stmt_bind_param($volListStmt, "i", $userId);
    mysqli_stmt_execute($volListStmt);
    $vlRes = mysqli_stmt_get_result($volListStmt);
    if ($vlRes) {
        while ($row = mysqli_fetch_assoc($vlRes)) {
            $volunteerActivities[] = [
                'id' => (int) $row['id'],
                'event_id' => $row['event_id'] !== null ? (int) $row['event_id'] : null,
                'title' => $row['title'] ?? 'Volunteer Activity',
                'role' => $row['volunteer_role'] ?? 'Volunteer',
                'ngo_name' => $row['ngo_name'] ?? '—',
                'date' => !empty($row['activity_date']) ? date('d M Y', strtotime($row['activity_date'])) : '—',
                'hours' => (float) ($row['hours_completed'] ?? 0),
                'status' => strtolower($row['status'] ?? 'registered'),
                'karma' => (int) ($row['karma_points_awarded'] ?? 0),
            ];
        }
    }
    mysqli_stmt_close($volListStmt);
}

// Build dynamic chronological activity timeline (Contributions, Bookings, Volunteering, Karma)
$activities = [];

$karmaTransactions = getUserRecentKarmaTransactions($userId, 8);
foreach ($karmaTransactions as $tx) {
    $pts = (int) ($tx['points'] ?? 0);
    $prefix = $pts >= 0 ? ('+' . $pts . ' Karma: ') : ($pts . ' Karma: ');
    $ts = !empty($tx['created_at']) ? strtotime($tx['created_at']) : 0;
    $activities[] = [
        'timestamp' => $ts,
        'date' => $ts ? date('d M Y, h:i A', $ts) : '—',
        'description' => $prefix . ($tx['description'] ?? str_replace('_', ' ', (string) ($tx['source_type'] ?? 'Karma update'))),
        'tone' => $pts >= 0 ? 'karma' : 'warning',
    ];
}

// Supplement with recent contributions / bookings / volunteering if they aren't already mirrored as karma entries
$recentRawStmt = mysqli_prepare(
    $con,
    "(SELECT 'contribution' AS kind, c.created_at AS act_time,
             CONCAT(UPPER(LEFT(c.contribution_type, 1)), SUBSTRING(c.contribution_type, 2), ' contribution (', c.contribution_reference, ') — ', c.fulfillment_status) AS msg
      FROM contributions c WHERE c.user_id = ? ORDER BY c.created_at DESC LIMIT 5)
     UNION ALL
     (SELECT 'booking' AS kind, eb.created_at AS act_time,
             CONCAT('Booked ', eb.quantity, ' ticket(s) for ', e.title, ' — ', eb.booking_status) AS msg
      FROM event_bookings eb INNER JOIN events e ON e.id = eb.event_id WHERE eb.user_id = ? ORDER BY eb.created_at DESC LIMIT 5)
     UNION ALL
     (SELECT 'volunteer' AS kind, va.created_at AS act_time,
             CONCAT('Volunteered as ', va.volunteer_role, ' for ', va.title, ' — ', va.status) AS msg
      FROM volunteer_activities va WHERE va.user_id = ? ORDER BY va.created_at DESC LIMIT 5)
     ORDER BY act_time DESC
     LIMIT 8"
);

if ($recentRawStmt) {
    mysqli_stmt_bind_param($recentRawStmt, "iii", $userId, $userId, $userId);
    mysqli_stmt_execute($recentRawStmt);
    $rrRes = mysqli_stmt_get_result($recentRawStmt);
    if ($rrRes) {
        while ($row = mysqli_fetch_assoc($rrRes)) {
            $ts = !empty($row['act_time']) ? strtotime($row['act_time']) : 0;
            $activities[] = [
                'timestamp' => $ts,
                'date' => $ts ? date('d M Y, h:i A', $ts) : '—',
                'description' => $row['msg'] ?? '',
                'tone' => 'activity',
            ];
        }
    }
    mysqli_stmt_close($recentRawStmt);
}

usort($activities, static function ($a, $b) {
    return ($b['timestamp'] ?? 0) <=> ($a['timestamp'] ?? 0);
});
$activities = array_slice($activities, 0, 8);

// Notification preferences summary
$notificationPrefs = [
    'Email Notifications' => !empty($user['email_notifications']),
    'Donation Updates' => !empty($user['donation_updates']),
    'Event Notifications' => !empty($user['event_notifications']),
    'NGO Activity Updates' => !empty($user['ngo_activity_updates']),
];

// Status & edit flash messages
$message = trim((string) ($_GET['message'] ?? ''));
$userEditSuccess = trim((string) ($_SESSION['user_edit_success'] ?? ''));
$userEditError = trim((string) ($_SESSION['user_edit_error'] ?? ''));
$userEditOld = $_SESSION['user_edit_old'] ?? null;
unset($_SESSION['user_edit_success'], $_SESSION['user_edit_error'], $_SESSION['user_edit_old']);

$showEditForm = (isset($_GET['edit']) && $_GET['edit'] === '1') || $userEditError !== '';
$editFormValues = is_array($userEditOld) ? $userEditOld : [
    'name' => $userName,
    'email' => $userEmail,
    'phone' => trim((string) ($user['phone'] ?? '')),
    'status' => $userStatus,
    'dob' => trim((string) ($user['dob'] ?? '')),
    'city' => $city,
    'state' => $state,
];
?>
