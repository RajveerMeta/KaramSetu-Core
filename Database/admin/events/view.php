
<?php
require_once __DIR__ . '/../../../includes/functions.php';
requireAdmin();
require_once __DIR__ . '/../../db_config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$eventId = 0;

if (isset($_GET['id'])) {
    $eventId = (int) $_GET['id'];
}

if ($eventId <= 0) {
    header('Location: ' . baseUrl('admin/events/index.php'));
    exit;
}

/* Flash messages */
$message = '';
$messageType = '';

if (isset($_SESSION['event_message'])) {
    $message = $_SESSION['event_message'];
}

if (isset($_SESSION['event_message_type'])) {
    $messageType = $_SESSION['event_message_type'];
}

unset($_SESSION['event_message'], $_SESSION['event_message_type']);

/* Fetch event and NGO details */
$sql = "SELECT e.*,
               n.id AS ngo_id,
               n.name AS ngo_name,
               n.ngo_type,
               n.city AS ngo_city,
               n.state AS ngo_state,
               n.verification_status
        FROM events e
        INNER JOIN ngos n ON e.ngo_id = n.id
        WHERE e.id = ?
        LIMIT 1";

$stmt = mysqli_prepare($con, $sql);

if (!$stmt) {
    die('Unable to load event details.');
}

mysqli_stmt_bind_param($stmt, 'i', $eventId);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$event = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$event) {
    header('Location: ' . baseUrl('admin/events/index.php'));
    exit;
}

/* Update event status */
if (isset($_POST['update_status'])) {
    $action = '';

    if (isset($_POST['action'])) {
        $action = $_POST['action'];
    }

    $newStatus = '';

    if ($action === 'cancel') {
        $newStatus = 'cancelled';
    } elseif ($action === 'activate') {
        $newStatus = 'upcoming';
    }

    if ($newStatus === '') {
        $_SESSION['event_message'] = 'Invalid status action.';
        $_SESSION['event_message_type'] = 'error';
    } else {
        $sql = "UPDATE events
                SET status = ?
                WHERE id = ? AND status = ?";

        $expectedStatus = '';

        if ($action === 'cancel') {
            $expectedStatus = 'upcoming';
        } else {
            $expectedStatus = 'cancelled';
        }

        $stmt = mysqli_prepare($con, $sql);

        if (!$stmt) {
            $_SESSION['event_message'] = 'Unable to prepare event status update.';
            $_SESSION['event_message_type'] = 'error';
        } else {
            mysqli_stmt_bind_param(
                $stmt,
                'sis',
                $newStatus,
                $eventId,
                $expectedStatus
            );

            if (mysqli_stmt_execute($stmt)) {
                if (mysqli_stmt_affected_rows($stmt) === 1) {
                    if ($action === 'cancel') {
                        $_SESSION['event_message'] = 'Event cancelled successfully.';
                    } else {
                        $_SESSION['event_message'] = 'Event activated successfully.';
                    }

                    $_SESSION['event_message_type'] = 'success';
                } else {
                    $_SESSION['event_message'] = 'Unable to update event status. Please check its current status.';
                    $_SESSION['event_message_type'] = 'error';
                }
            } else {
                $_SESSION['event_message'] = 'Unable to update event status.';
                $_SESSION['event_message_type'] = 'error';
            }

            mysqli_stmt_close($stmt);
        }
    }

    header('Location: ' . baseUrl('admin/events/view.php?id=' . $eventId));
    exit;
}

/* Update event details (admin can edit any event) */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['update_event'])) {
    $editTitle = trim((string) ($_POST['title'] ?? ''));
    $editCategory = trim((string) ($_POST['category'] ?? ''));
    $editLocation = trim((string) ($_POST['location'] ?? ''));
    $editEventDate = trim((string) ($_POST['event_date'] ?? ''));
    $editStartTimeRaw = trim((string) ($_POST['start_time'] ?? ''));
    $editEndTimeRaw = trim((string) ($_POST['end_time'] ?? ''));
    $editEntryFeeRaw = trim((string) ($_POST['entry_fee'] ?? ''));
    $editMaxPartRaw = trim((string) ($_POST['max_participants'] ?? ''));
    $editStatus = strtolower(trim((string) ($_POST['status'] ?? '')));
    $editShortDesc = trim((string) ($_POST['short_description'] ?? ''));
    $editDetailedDesc = trim((string) ($_POST['detailed_description'] ?? ''));

    $editError = '';
    $startTimeParam = null;
    $endTimeParam = null;

    if ($editTitle === '' || mb_strlen($editTitle, 'UTF-8') > 200) {
        $editError = 'Event title is required and must be 200 characters or fewer.';
    } elseif ($editCategory === '' || mb_strlen($editCategory, 'UTF-8') > 100) {
        $editError = 'Category is required and must be 100 characters or fewer.';
    } elseif ($editLocation === '' || mb_strlen($editLocation, 'UTF-8') > 255) {
        $editError = 'Location is required and must be 255 characters or fewer.';
    } elseif (!in_array($editStatus, ['upcoming', 'completed', 'cancelled'], true)) {
        $editError = 'Invalid event status selected.';
    } elseif ($editShortDesc === '') {
        $editError = 'Short description is required.';
    } else {
        $dateObj = DateTime::createFromFormat('Y-m-d', $editEventDate);
        if (!$dateObj || $dateObj->format('Y-m-d') !== $editEventDate) {
            $editError = 'Please enter a valid event date (YYYY-MM-DD).';
        }
    }

    if ($editError === '' && $editStartTimeRaw !== '') {
        $stObj = DateTime::createFromFormat('H:i', $editStartTimeRaw) ?: DateTime::createFromFormat('H:i:s', $editStartTimeRaw);
        if (!$stObj) {
            $editError = 'Please enter a valid start time.';
        } else {
            $startTimeParam = $stObj->format('H:i:s');
        }
    }

    if ($editError === '' && $editEndTimeRaw !== '') {
        $etObj = DateTime::createFromFormat('H:i', $editEndTimeRaw) ?: DateTime::createFromFormat('H:i:s', $editEndTimeRaw);
        if (!$etObj) {
            $editError = 'Please enter a valid end time.';
        } else {
            $endTimeParam = $etObj->format('H:i:s');
        }
    }

    if ($editError === '' && $startTimeParam !== null && $endTimeParam !== null && $endTimeParam < $startTimeParam) {
        $editError = 'End time cannot be earlier than start time.';
    }

    $entryFeeVal = 0.0;
    if ($editError === '' && $editEntryFeeRaw !== '') {
        if (!is_numeric($editEntryFeeRaw) || (float) $editEntryFeeRaw < 0) {
            $editError = 'Entry fee must be a valid non-negative number.';
        } else {
            $entryFeeVal = (float) $editEntryFeeRaw;
        }
    }

    $maxPartParam = null;
    if ($editError === '' && $editMaxPartRaw !== '') {
        if (!ctype_digit($editMaxPartRaw) || (int) $editMaxPartRaw <= 0) {
            $editError = 'Max participants must be a positive whole number.';
        } else {
            $maxPartParam = (int) $editMaxPartRaw;
        }
    }

    $newImagePath = $event['event_image'] ?? null;
    $uploadedNewDiskPath = null;

    if ($editError === '' && isset($_FILES['event_image']) && $_FILES['event_image']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['event_image']['error'] !== UPLOAD_ERR_OK) {
            $editError = 'Image upload failed. Please try again.';
        } else {
            $imgName = (string) ($_FILES['event_image']['name'] ?? '');
            $imgTmp = (string) ($_FILES['event_image']['tmp_name'] ?? '');
            $imgSize = (int) ($_FILES['event_image']['size'] ?? 0);
            $imgExt = strtolower(pathinfo($imgName, PATHINFO_EXTENSION));
            $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
            $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = $finfo ? finfo_file($finfo, $imgTmp) : '';
            if ($finfo) {
                finfo_close($finfo);
            }

            if (!in_array($imgExt, $allowedExts, true) || !in_array($mimeType, $allowedMimes, true)) {
                $editError = 'Only valid JPG, JPEG, PNG, and WEBP images are allowed.';
            } elseif ($imgSize > 2 * 1024 * 1024) {
                $editError = 'Image size must be less than 2MB.';
            } else {
                $uploadDir = __DIR__ . '/../../../uploads/events/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $generatedName = 'event_' . $eventId . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $imgExt;
                if (move_uploaded_file($imgTmp, $uploadDir . $generatedName)) {
                    $newImagePath = 'uploads/events/' . $generatedName;
                    $uploadedNewDiskPath = $uploadDir . $generatedName;
                } else {
                    $editError = 'Failed to save the uploaded image.';
                }
            }
        }
    }

    if ($editError !== '') {
        $_SESSION['event_edit_error'] = $editError;
        $_SESSION['event_edit_old'] = [
            'title' => $editTitle,
            'category' => $editCategory,
            'location' => $editLocation,
            'event_date' => $editEventDate,
            'start_time' => $editStartTimeRaw,
            'end_time' => $editEndTimeRaw,
            'entry_fee' => $editEntryFeeRaw,
            'max_participants' => $editMaxPartRaw,
            'status' => $editStatus,
            'short_description' => $editShortDesc,
            'detailed_description' => $editDetailedDesc,
        ];
        header('Location: ' . baseUrl('admin/events/view.php?id=' . $eventId . '&edit=1'));
        exit;
    }

    $detailedDescParam = $editDetailedDesc !== '' ? $editDetailedDesc : null;

    $upStmt = mysqli_prepare(
        $con,
        'UPDATE events
         SET title = ?, category = ?, location = ?, event_date = ?, start_time = ?, end_time = ?, entry_fee = ?, max_participants = ?, status = ?, short_description = ?, detailed_description = ?, event_image = ?, updated_at = NOW()
         WHERE id = ?'
    );

    if ($upStmt) {
        mysqli_stmt_bind_param(
            $upStmt,
            'ssssssdissssi',
            $editTitle,
            $editCategory,
            $editLocation,
            $editEventDate,
            $startTimeParam,
            $endTimeParam,
            $entryFeeVal,
            $maxPartParam,
            $editStatus,
            $editShortDesc,
            $detailedDescParam,
            $newImagePath,
            $eventId
        );

        if (mysqli_stmt_execute($upStmt)) {
            mysqli_stmt_close($upStmt);

            $oldImageRel = (string) ($event['event_image'] ?? '');
            if ($uploadedNewDiskPath !== null && $oldImageRel !== '' && $oldImageRel !== $newImagePath) {
                $refStmt = mysqli_prepare($con, 'SELECT COUNT(*) AS cnt FROM events WHERE event_image = ? AND id != ?');
                $otherRefs = 1;
                if ($refStmt) {
                    mysqli_stmt_bind_param($refStmt, 'si', $oldImageRel, $eventId);
                    mysqli_stmt_execute($refStmt);
                    $refRes = mysqli_stmt_get_result($refStmt);
                    $otherRefs = $refRes ? (int) (mysqli_fetch_assoc($refRes)['cnt'] ?? 1) : 1;
                    mysqli_stmt_close($refStmt);
                }
                if ($otherRefs === 0) {
                    $oldImageDisk = __DIR__ . '/../../../uploads/events/' . basename($oldImageRel);
                    if (is_file($oldImageDisk)) {
                        @unlink($oldImageDisk);
                    }
                }
            }

            $_SESSION['event_message'] = 'Event details updated successfully.';
            $_SESSION['event_message_type'] = 'success';
            header('Location: ' . baseUrl('admin/events/view.php?id=' . $eventId));
            exit;
        }
        mysqli_stmt_close($upStmt);
    }

    if ($uploadedNewDiskPath !== null && is_file($uploadedNewDiskPath)) {
        @unlink($uploadedNewDiskPath);
    }

    $_SESSION['event_edit_error'] = 'Unable to update event details. Please try again.';
    $_SESSION['event_edit_old'] = [
        'title' => $editTitle,
        'category' => $editCategory,
        'location' => $editLocation,
        'event_date' => $editEventDate,
        'start_time' => $editStartTimeRaw,
        'end_time' => $editEndTimeRaw,
        'entry_fee' => $editEntryFeeRaw,
        'max_participants' => $editMaxPartRaw,
        'status' => $editStatus,
        'short_description' => $editShortDesc,
        'detailed_description' => $editDetailedDesc,
    ];
    header('Location: ' . baseUrl('admin/events/view.php?id=' . $eventId . '&edit=1'));
    exit;
}

/* Mark attendee as attended */
if (isset($_POST['mark_attended_booking_id'])) {
    $bookingId = (int)$_POST['mark_attended_booking_id'];
    $chkStmt = mysqli_prepare($con, "SELECT eb.*, u.name AS attendee_name FROM event_bookings eb INNER JOIN users u ON eb.user_id = u.id WHERE eb.id = ? AND eb.event_id = ? AND eb.booking_status = 'confirmed' LIMIT 1");
    if ($chkStmt) {
        mysqli_stmt_bind_param($chkStmt, 'ii', $bookingId, $eventId);
        mysqli_stmt_execute($chkStmt);
        $chkRes = mysqli_stmt_get_result($chkStmt);
        if ($chkRes && mysqli_num_rows($chkRes) > 0) {
            $bData = mysqli_fetch_assoc($chkRes);
            $attendeeUserId = (int)$bData['user_id'];
            $eventTitle = $event['title'] ?? 'Event';

            mysqli_begin_transaction($con);

            $upStmt = mysqli_prepare($con, "UPDATE event_bookings SET booking_status = 'attended', updated_at = NOW() WHERE id = ?");
            mysqli_stmt_bind_param($upStmt, 'i', $bookingId);
            $upOk = mysqli_stmt_execute($upStmt);
            mysqli_stmt_close($upStmt);

            $tx = awardKarmaPoints($attendeeUserId, 50, 'event_attendance', $bookingId, "Karma points for attending event: " . $eventTitle);

            if ($upOk && $tx) {
                mysqli_commit($con);
                $_SESSION['event_message'] = "Attendance verified for " . $bData['attendee_name'] . "! Awarded 50 Karma points.";
                $_SESSION['event_message_type'] = 'success';
            } else {
                mysqli_rollback($con);
                $_SESSION['event_message'] = "Failed to verify attendance. Please try again.";
                $_SESSION['event_message_type'] = 'error';
            }
        } else {
            $_SESSION['event_message'] = "Booking not found or already verified.";
            $_SESSION['event_message_type'] = 'error';
        }
        mysqli_stmt_close($chkStmt);
    }
    header('Location: ' . baseUrl('admin/events/view.php?id=' . $eventId));
    exit;
}

/* Count registered participants */
$sql = "SELECT COALESCE(SUM(quantity), 0) AS registered
        FROM event_bookings
        WHERE event_id = ?
        AND booking_status IN ('confirmed', 'attended')";

$stmt = mysqli_prepare($con, $sql);

if (!$stmt) {
    die('Unable to count event participants.');
}

mysqli_stmt_bind_param($stmt, 'i', $eventId);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$registrationData = mysqli_fetch_assoc($result);

$registered = (int) $registrationData['registered'];

mysqli_stmt_close($stmt);

/* Participation capacity */
$capacity = 0;

if ($event['max_participants'] !== null) {
    $capacity = (int) $event['max_participants'];
}

$progress = 0;

if ($capacity > 0) {
    $progress = round(($registered / $capacity) * 100);
}

if ($progress > 100) {
    $progress = 100;
}

/* Fetch recent participants */
$sql = "SELECT eb.id,
               eb.booking_reference,
               eb.quantity,
               eb.booking_status,
               eb.created_at,
               u.name AS participant_name,
               u.email AS participant_email
        FROM event_bookings eb
        INNER JOIN users u ON eb.user_id = u.id
        WHERE eb.event_id = ?
        ORDER BY eb.created_at DESC
        LIMIT 10";

$stmt = mysqli_prepare($con, $sql);

if (!$stmt) {
    die('Unable to load event participants.');
}

mysqli_stmt_bind_param($stmt, 'i', $eventId);
mysqli_stmt_execute($stmt);

$participantsResult = mysqli_stmt_get_result($stmt);

/* Store participants so both desktop and mobile layouts can use them */
$participants = [];

while ($participant = mysqli_fetch_assoc($participantsResult)) {
    $participants[] = $participant;
}

mysqli_stmt_close($stmt);

/* Format event status */
$status = ucfirst($event['status']);

$statusClass = 'bg-green-100 text-green-800 border-green-200';

if ($event['status'] === 'cancelled') {
    $statusClass = 'bg-red-100 text-red-800 border-red-200';
} elseif ($event['status'] === 'completed') {
    $statusClass = 'bg-gray-100 text-gray-800 border-gray-200';
}

$statusDescription = 'This event is scheduled and currently accepting participants.';

if ($event['status'] === 'cancelled') {
    $statusDescription = 'This event has been cancelled and should not accept new participants.';
} elseif ($event['status'] === 'completed') {
    $statusDescription = 'This event has been marked as completed.';
}

/* Format event time */
$eventTime = 'Not specified';

if (!empty($event['start_time']) && !empty($event['end_time'])) {
    $eventTime = date('h:i A', strtotime($event['start_time']))
               . ' - '
               . date('h:i A', strtotime($event['end_time']));
} elseif (!empty($event['start_time'])) {
    $eventTime = date('h:i A', strtotime($event['start_time']));
} elseif (!empty($event['end_time'])) {
    $eventTime = date('h:i A', strtotime($event['end_time']));
}

/* Format NGO location */
$ngoLocation = $event['ngo_city'];

if (!empty($event['ngo_state'])) {
    if (!empty($ngoLocation)) {
        $ngoLocation .= ', ';
    }

    $ngoLocation .= $event['ngo_state'];
}

if (empty($ngoLocation)) {
    $ngoLocation = 'Not specified';
}

/* Edit form state & category options */
$eventEditError = trim((string) ($_SESSION['event_edit_error'] ?? ''));
$eventEditOld = $_SESSION['event_edit_old'] ?? null;
unset($_SESSION['event_edit_error'], $_SESSION['event_edit_old']);

$showEditForm = (isset($_GET['edit']) && $_GET['edit'] === '1') || $eventEditError !== '';
$editEventValues = is_array($eventEditOld) ? $eventEditOld : [
    'title' => (string) ($event['title'] ?? ''),
    'category' => (string) ($event['category'] ?? ''),
    'location' => (string) ($event['location'] ?? ''),
    'event_date' => (string) ($event['event_date'] ?? ''),
    'start_time' => !empty($event['start_time']) ? substr((string) $event['start_time'], 0, 5) : '',
    'end_time' => !empty($event['end_time']) ? substr((string) $event['end_time'], 0, 5) : '',
    'entry_fee' => (string) ($event['entry_fee'] ?? '0'),
    'max_participants' => $event['max_participants'] !== null ? (string) $event['max_participants'] : '',
    'status' => (string) ($event['status'] ?? 'upcoming'),
    'short_description' => (string) ($event['short_description'] ?? ''),
    'detailed_description' => (string) ($event['detailed_description'] ?? ''),
];

$eventCategoryOptions = [
    'workshop' => 'Workshop / Skill Building',
    'education' => 'Education',
    'fundraising' => 'Fundraising',
    'fundraiser' => 'Fundraiser',
    'health' => 'Health Camp',
    'environment' => 'Environment',
    'community' => 'Community Gathering',
];
if (($editEventValues['category'] ?? '') !== '' && !array_key_exists($editEventValues['category'], $eventCategoryOptions)) {
    $eventCategoryOptions[$editEventValues['category']] = ucwords(str_replace('_', ' ', $editEventValues['category']));
}
?>
