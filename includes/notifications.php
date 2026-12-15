<?php
require_once __DIR__ . '/mailer.php';

if (!function_exists('ksEsc')) {
    function ksEsc($value)
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('ksBuildSiteUrl')) {
    function ksBuildSiteUrl($path = '')
    {
        $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $scheme = $isHttps ? 'https' : 'http';
        $host = trim((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        $host = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', $host);
        if ($host === '') {
            $host = 'localhost';
        }
        $cleanPath = ltrim((string) $path, '/');
        return $scheme . '://' . $host . '/KaramSetu-Core/' . $cleanPath;
    }
}

if (!function_exists('ksRenderEmail')) {
    function ksRenderEmail($title, $subtitle, $greeting, $introHtml, $detailsRows = [], $ctaLabel = '', $ctaUrl = '', $footerNote = '')
    {
        $rowsHtml = '';
        if (!empty($detailsRows)) {
            $rowsHtml .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin: 20px 0; border-collapse: collapse; border: 1px solid #EAE4D3; border-radius: 8px; overflow: hidden;">';
            foreach ($detailsRows as $label => $value) {
                $rowsHtml .= '<tr>'
                    . '<td style="padding: 10px 14px; background-color: #FAF8F3; border-bottom: 1px solid #EAE4D3; color: #5C5C56; font-size: 13px; font-weight: bold; width: 38%; vertical-align: top;">' . ksEsc($label) . '</td>'
                    . '<td style="padding: 10px 14px; background-color: #FFFFFF; border-bottom: 1px solid #EAE4D3; color: #2D2D2A; font-size: 13px; vertical-align: top;">' . ksEsc($value) . '</td>'
                    . '</tr>';
            }
            $rowsHtml .= '</table>';
        }

        $ctaHtml = '';
        if ($ctaLabel !== '' && $ctaUrl !== '') {
            $ctaHtml = '<div style="text-align: center; margin: 26px 0;">'
                . '<a href="' . ksEsc($ctaUrl) . '" style="display: inline-block; background-color: #173D29; color: #FFFFFF; text-decoration: none; padding: 12px 28px; border-radius: 999px; font-weight: bold; font-size: 14px;">' . ksEsc($ctaLabel) . '</a>'
                . '</div>';
        }

        $subtitleHtml = $subtitle !== ''
            ? '<p style="margin: 4px 0 0 0; color: #E2D5B5; font-size: 13px;">' . ksEsc($subtitle) . '</p>'
            : '';

        $footerHtml = $footerNote !== ''
            ? ksEsc($footerNote)
            : 'Thank you for being part of KarmaSetu — turning good intentions into real impact.';

        return '<div style="font-family: Arial, sans-serif; background-color: #F7F5EF; padding: 24px;">'
            . '<div style="max-width: 620px; margin: 0 auto; background-color: #FFFFFF; border: 1px solid #E2D5B5; border-radius: 12px; overflow: hidden;">'
            . '<div style="background-color: #173D29; padding: 22px 24px;">'
            . '<h2 style="margin: 0; color: #FFFFFF; font-size: 21px;">' . ksEsc($title) . '</h2>'
            . $subtitleHtml
            . '</div>'
            . '<div style="padding: 24px; color: #2D2D2A; font-size: 15px; line-height: 1.6;">'
            . '<p style="margin-top: 0;">' . ksEsc($greeting) . '</p>'
            . $introHtml
            . $rowsHtml
            . $ctaHtml
            . '<hr style="border: none; border-top: 1px solid #EAE6DC; margin: 22px 0;">'
            . '<p style="font-size: 12px; color: #7A7A72; margin-bottom: 0;">' . $footerHtml . '</p>'
            . '</div></div></div>';
    }
}

if (!function_exists('ksCanNotifyUser')) {
    function ksCanNotifyUser($con, $userId, $prefColumn = 'email_notifications')
    {
        $userId = (int) $userId;
        if ($userId <= 0 || !$con) {
            return true;
        }
        $allowedCols = ['email_notifications', 'donation_updates', 'event_notifications', 'ngo_activity_updates'];
        if (!in_array($prefColumn, $allowedCols, true)) {
            $prefColumn = 'email_notifications';
        }
        try {
            $stmt = mysqli_prepare($con, "SELECT email_notifications, $prefColumn AS specific_pref FROM user_profiles WHERE user_id = ? LIMIT 1");
            if (!$stmt) {
                return true;
            }
            mysqli_stmt_bind_param($stmt, 'i', $userId);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $row = $res ? mysqli_fetch_assoc($res) : null;
            mysqli_stmt_close($stmt);
            if (!$row) {
                return true;
            }
            if ((int) ($row['email_notifications'] ?? 1) !== 1) {
                return false;
            }
            return (int) ($row['specific_pref'] ?? 1) === 1;
        } catch (\Throwable $e) {
            return true;
        }
    }
}

if (!function_exists('ksGetOptedInUserEmails')) {
    function ksGetOptedInUserEmails($con, $prefColumn, $excludeEmails = [])
    {
        if (!$con) {
            return [];
        }
        $allowedCols = ['email_notifications', 'donation_updates', 'event_notifications', 'ngo_activity_updates'];
        if (!in_array($prefColumn, $allowedCols, true)) {
            $prefColumn = 'email_notifications';
        }
        $excluded = [];
        foreach ($excludeEmails as $ex) {
            $clean = strtolower(trim((string) $ex));
            if ($clean !== '') {
                $excluded[$clean] = true;
            }
        }
        $emails = [];
        try {
            $sql = "SELECT u.email
                    FROM users u
                    LEFT JOIN user_profiles up ON up.user_id = u.id
                    WHERE u.role = 'user'
                    AND u.status = 'active'
                    AND COALESCE(up.email_notifications, 1) = 1
                    AND COALESCE(up.$prefColumn, 1) = 1";
            $res = mysqli_query($con, $sql);
            if ($res) {
                while ($row = mysqli_fetch_assoc($res)) {
                    $em = strtolower(trim((string) ($row['email'] ?? '')));
                    if ($em !== '' && !isset($excluded[$em]) && filter_var($em, FILTER_VALIDATE_EMAIL)) {
                        $emails[$em] = $em;
                    }
                }
                mysqli_free_result($res);
            }
        } catch (\Throwable $e) {
            error_log('KarmaSetu Notification recipient lookup failed: ' . $e->getMessage());
        }
        return array_values($emails);
    }
}

if (!function_exists('ksResolveNgoRecipients')) {
    function ksResolveNgoRecipients($ngoRow)
    {
        $list = [];
        foreach (['official_email', 'account_email'] as $k) {
            $em = strtolower(trim((string) ($ngoRow[$k] ?? '')));
            if ($em !== '' && filter_var($em, FILTER_VALIDATE_EMAIL)) {
                $list[$em] = $em;
            }
        }
        return array_values($list);
    }
}

if (!function_exists('notifyCauseUploaded')) {
    function notifyCauseUploaded($con, $causeId)
    {
        $causeId = (int) $causeId;
        if ($causeId <= 0 || !$con) {
            return;
        }
        try {
            $stmt = mysqli_prepare(
                $con,
                "SELECT c.*, n.name AS ngo_name, n.official_email, u.email AS account_email,
                        (SELECT GROUP_CONCAT(DISTINCT cat.contribution_type ORDER BY cat.contribution_type SEPARATOR ', ')
                         FROM cause_accepted_types cat WHERE cat.cause_id = c.id) AS accepted_types
                 FROM causes c
                 INNER JOIN ngos n ON n.id = c.ngo_id
                 LEFT JOIN users u ON u.id = n.user_id
                 WHERE c.id = ? LIMIT 1"
            );
            if (!$stmt) {
                return;
            }
            mysqli_stmt_bind_param($stmt, 'i', $causeId);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $cause = $res ? mysqli_fetch_assoc($res) : null;
            mysqli_stmt_close($stmt);
            if (!$cause) {
                return;
            }

            $acceptedTypes = !empty($cause['accepted_types']) ? ucwords($cause['accepted_types']) : 'Money';
            $targetFormatted = '₹' . number_format((float) $cause['target_amount'], 2);
            $causeUrl = ksBuildSiteUrl('?page=contribute&id=' . $causeId);
            $ngoManageUrl = ksBuildSiteUrl('ngo/cause-details.php?id=' . $causeId);

            // 1. Confirmation to NGO
            $ngoRecipients = ksResolveNgoRecipients($cause);
            if (!empty($ngoRecipients)) {
                $ngoBody = ksRenderEmail(
                    'Cause Uploaded Successfully',
                    $cause['ngo_name'],
                    'Hello ' . $cause['ngo_name'] . ',',
                    '<p>Your new fundraising cause has been uploaded and published on KarmaSetu.</p>',
                    [
                        'Cause Title' => $cause['title'],
                        'Category' => ucfirst((string) $cause['category']),
                        'Target Amount' => $targetFormatted,
                        'Accepted Support' => $acceptedTypes,
                        'Campaign Duration' => date('d M Y', strtotime($cause['start_date'])) . ' to ' . date('d M Y', strtotime($cause['end_date'])),
                        'Status' => ucfirst((string) $cause['status']),
                    ],
                    'View Cause Details',
                    $ngoManageUrl
                );
                sendBatchEmail($ngoRecipients, '[KarmaSetu] Cause Published: ' . $cause['title'], $ngoBody);
            }

            // 2. Broadcast to opted-in users
            $userRecipients = ksGetOptedInUserEmails($con, 'ngo_activity_updates', $ngoRecipients);
            if (!empty($userRecipients)) {
                $userBody = ksRenderEmail(
                    'New Cause Needs Your Support',
                    'Launched by ' . $cause['ngo_name'],
                    'Hello KarmaSetu Supporter,',
                    '<p><strong>' . ksEsc($cause['ngo_name']) . '</strong> just launched a new cause on KarmaSetu: <strong>' . ksEsc($cause['title']) . '</strong>.</p>'
                    . '<p>' . nl2br(ksEsc($cause['short_description'])) . '</p>',
                    [
                        'NGO' => $cause['ngo_name'],
                        'Category' => ucfirst((string) $cause['category']),
                        'Goal' => $targetFormatted,
                        'Ways to Help' => $acceptedTypes,
                    ],
                    'Support This Cause',
                    $causeUrl,
                    'You received this update because NGO Activity Updates are enabled in your KarmaSetu profile.'
                );
                sendBatchEmail($userRecipients, '[KarmaSetu] New Cause: ' . $cause['title'], $userBody);
            }
        } catch (\Throwable $e) {
            error_log('KarmaSetu notifyCauseUploaded error: ' . $e->getMessage());
        }
    }
}

if (!function_exists('notifyCauseStatusChanged')) {
    function notifyCauseStatusChanged($con, $causeId, $newStatus)
    {
        $causeId = (int) $causeId;
        if ($causeId <= 0 || !$con) {
            return;
        }
        try {
            $stmt = mysqli_prepare(
                $con,
                "SELECT c.id, c.title, n.name AS ngo_name, n.official_email, u.email AS account_email
                 FROM causes c
                 INNER JOIN ngos n ON n.id = c.ngo_id
                 LEFT JOIN users u ON u.id = n.user_id
                 WHERE c.id = ? LIMIT 1"
            );
            if (!$stmt) {
                return;
            }
            mysqli_stmt_bind_param($stmt, 'i', $causeId);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $cause = $res ? mysqli_fetch_assoc($res) : null;
            mysqli_stmt_close($stmt);
            if (!$cause) {
                return;
            }
            $recipients = ksResolveNgoRecipients($cause);
            if (empty($recipients)) {
                return;
            }
            $statusLabel = ucfirst((string) $newStatus);
            $body = ksRenderEmail(
                'Cause Status Updated',
                $cause['ngo_name'],
                'Hello ' . $cause['ngo_name'] . ',',
                '<p>An administrator has updated the status of your cause <strong>' . ksEsc($cause['title']) . '</strong> to <strong>' . ksEsc($statusLabel) . '</strong>.</p>',
                [
                    'Cause' => $cause['title'],
                    'New Status' => $statusLabel,
                ],
                'Manage Cause',
                ksBuildSiteUrl('ngo/cause-details.php?id=' . $causeId)
            );
            sendBatchEmail($recipients, '[KarmaSetu] Cause Status ' . $statusLabel . ': ' . $cause['title'], $body);
        } catch (\Throwable $e) {
            error_log('KarmaSetu notifyCauseStatusChanged error: ' . $e->getMessage());
        }
    }
}

if (!function_exists('notifyEventCreated')) {
    function notifyEventCreated($con, $eventId)
    {
        $eventId = (int) $eventId;
        if ($eventId <= 0 || !$con) {
            return;
        }
        try {
            $stmt = mysqli_prepare(
                $con,
                "SELECT e.*, n.name AS ngo_name, n.official_email, u.email AS account_email
                 FROM events e
                 INNER JOIN ngos n ON n.id = e.ngo_id
                 LEFT JOIN users u ON u.id = n.user_id
                 WHERE e.id = ? LIMIT 1"
            );
            if (!$stmt) {
                return;
            }
            mysqli_stmt_bind_param($stmt, 'i', $eventId);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $event = $res ? mysqli_fetch_assoc($res) : null;
            mysqli_stmt_close($stmt);
            if (!$event) {
                return;
            }

            $feeLabel = ((float) $event['entry_fee'] > 0) ? '₹' . number_format((float) $event['entry_fee'], 2) : 'Free Entry';
            $timeLabel = !empty($event['start_time']) ? date('h:i A', strtotime($event['start_time'])) : 'TBD';
            if (!empty($event['end_time'])) {
                $timeLabel .= ' - ' . date('h:i A', strtotime($event['end_time']));
            }
            $dateLabel = date('d M Y', strtotime($event['event_date']));
            $eventUrl = ksBuildSiteUrl('?page=event-details&id=' . $eventId);

            // 1. Confirmation to NGO
            $ngoRecipients = ksResolveNgoRecipients($event);
            if (!empty($ngoRecipients)) {
                $ngoBody = ksRenderEmail(
                    'Event Published Successfully',
                    $event['ngo_name'],
                    'Hello ' . $event['ngo_name'] . ',',
                    '<p>Your event has been created and is now live on KarmaSetu for bookings and volunteers.</p>',
                    [
                        'Event Title' => $event['title'],
                        'Category' => ucfirst((string) $event['category']),
                        'Date' => $dateLabel,
                        'Time' => $timeLabel,
                        'Location' => $event['location'],
                        'Entry Fee' => $feeLabel,
                    ],
                    'View Event Dashboard',
                    ksBuildSiteUrl('ngo/events/details.php?id=' . $eventId)
                );
                sendBatchEmail($ngoRecipients, '[KarmaSetu] Event Published: ' . $event['title'], $ngoBody);
            }

            // 2. Broadcast to opted-in users
            $userRecipients = ksGetOptedInUserEmails($con, 'event_notifications', $ngoRecipients);
            if (!empty($userRecipients)) {
                $userBody = ksRenderEmail(
                    'New Fundraising Event Near You',
                    'Hosted by ' . $event['ngo_name'],
                    'Hello KarmaSetu Supporter,',
                    '<p><strong>' . ksEsc($event['ngo_name']) . '</strong> is hosting an upcoming event: <strong>' . ksEsc($event['title']) . '</strong>.</p>'
                    . (!empty($event['short_description']) ? '<p>' . nl2br(ksEsc($event['short_description'])) . '</p>' : ''),
                    [
                        'Host NGO' => $event['ngo_name'],
                        'Date' => $dateLabel,
                        'Time' => $timeLabel,
                        'Location' => $event['location'],
                        'Entry Fee' => $feeLabel,
                    ],
                    'Book Tickets / Volunteer',
                    $eventUrl,
                    'You received this update because Event Notifications are enabled in your KarmaSetu profile.'
                );
                sendBatchEmail($userRecipients, '[KarmaSetu] Upcoming Event: ' . $event['title'], $userBody);
            }
        } catch (\Throwable $e) {
            error_log('KarmaSetu notifyEventCreated error: ' . $e->getMessage());
        }
    }
}

if (!function_exists('notifyTicketBooked')) {
    function notifyTicketBooked($con, $bookingReference)
    {
        $bookingReference = trim((string) $bookingReference);
        if ($bookingReference === '' || !$con) {
            return;
        }
        try {
            $stmt = mysqli_prepare(
                $con,
                "SELECT eb.*, e.title AS event_title, e.event_date, e.start_time, e.end_time, e.location,
                        n.name AS ngo_name, n.official_email,
                        u.name AS user_name, u.email AS user_email
                 FROM event_bookings eb
                 INNER JOIN events e ON e.id = eb.event_id
                 INNER JOIN ngos n ON n.id = e.ngo_id
                 INNER JOIN users u ON u.id = eb.user_id
                 WHERE eb.booking_reference = ? LIMIT 1"
            );
            if (!$stmt) {
                return;
            }
            mysqli_stmt_bind_param($stmt, 's', $bookingReference);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $booking = $res ? mysqli_fetch_assoc($res) : null;
            mysqli_stmt_close($stmt);
            if (!$booking) {
                return;
            }

            $dateLabel = date('d M Y', strtotime($booking['event_date']));
            $timeLabel = !empty($booking['start_time']) ? date('h:i A', strtotime($booking['start_time'])) : 'TBD';
            if (!empty($booking['end_time'])) {
                $timeLabel .= ' - ' . date('h:i A', strtotime($booking['end_time']));
            }
            $totalLabel = ((float) $booking['total_amount'] > 0)
                ? '₹' . number_format((float) $booking['total_amount'], 2)
                : 'Free';

            $details = [
                'Booking Reference' => $booking['booking_reference'],
                'Event' => $booking['event_title'],
                'Organized By' => $booking['ngo_name'],
                'Date' => $dateLabel,
                'Time' => $timeLabel,
                'Venue' => $booking['location'],
                'Tickets Booked' => (string) $booking['quantity'],
                'Total Amount' => $totalLabel,
                'Booking Status' => ucfirst((string) $booking['booking_status']),
            ];

            // 1. Ticket confirmation email to User
            if (ksCanNotifyUser($con, (int) $booking['user_id'], 'event_notifications')) {
                $userBody = ksRenderEmail(
                    'Event Ticket Confirmation',
                    'Booking Reference: ' . $booking['booking_reference'],
                    'Hello ' . $booking['user_name'] . ',',
                    '<p>Your event ticket booking on KarmaSetu is <strong>confirmed</strong>. Keep this booking reference handy at the venue:</p>',
                    $details,
                    'View My Bookings',
                    ksBuildSiteUrl('user/bookings.php')
                );
                sendEmail($booking['user_email'], '[KarmaSetu] Ticket Confirmed: ' . $booking['event_title'] . ' (' . $booking['booking_reference'] . ')', $userBody);
            }

            // 2. Notification to NGO
            $ngoEmail = trim((string) ($booking['official_email'] ?? ''));
            if ($ngoEmail !== '' && filter_var($ngoEmail, FILTER_VALIDATE_EMAIL)) {
                $ngoBody = ksRenderEmail(
                    'New Event Ticket Booking',
                    $booking['event_title'],
                    'Hello ' . $booking['ngo_name'] . ',',
                    '<p><strong>' . ksEsc($booking['user_name']) . '</strong> just booked ' . (int) $booking['quantity'] . ' ticket(s) for your event.</p>',
                    [
                        'Booking Reference' => $booking['booking_reference'],
                        'Attendee' => $booking['user_name'] . ' (' . $booking['user_email'] . ')',
                        'Event' => $booking['event_title'],
                        'Tickets' => (string) $booking['quantity'],
                        'Total Amount' => $totalLabel,
                    ],
                    'View Event Bookings',
                    ksBuildSiteUrl('ngo/events/details.php?id=' . (int) $booking['event_id'])
                );
                sendEmail($ngoEmail, '[KarmaSetu] New Ticket Booking: ' . $booking['event_title'], $ngoBody);
            }
        } catch (\Throwable $e) {
            error_log('KarmaSetu notifyTicketBooked error: ' . $e->getMessage());
        }
    }
}

if (!function_exists('notifyVolunteerRegistered')) {
    function notifyVolunteerRegistered($con, $userId, $eventId)
    {
        $userId = (int) $userId;
        $eventId = (int) $eventId;
        if ($userId <= 0 || $eventId <= 0 || !$con) {
            return;
        }
        try {
            $stmt = mysqli_prepare(
                $con,
                "SELECT va.*, u.name AS user_name, u.email AS user_email, n.name AS ngo_name, n.official_email
                 FROM volunteer_activities va
                 INNER JOIN users u ON u.id = va.user_id
                 INNER JOIN ngos n ON n.id = va.ngo_id
                 WHERE va.user_id = ? AND va.event_id = ? AND va.status != 'cancelled'
                 ORDER BY va.id DESC LIMIT 1"
            );
            if (!$stmt) {
                return;
            }
            mysqli_stmt_bind_param($stmt, 'ii', $userId, $eventId);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $vol = $res ? mysqli_fetch_assoc($res) : null;
            mysqli_stmt_close($stmt);
            if (!$vol) {
                return;
            }

            $dateLabel = date('d M Y', strtotime($vol['activity_date']));
            $timeLabel = !empty($vol['start_time']) ? date('h:i A', strtotime($vol['start_time'])) : 'TBD';
            if (!empty($vol['end_time'])) {
                $timeLabel .= ' - ' . date('h:i A', strtotime($vol['end_time']));
            }

            if (ksCanNotifyUser($con, $userId, 'event_notifications')) {
                $body = ksRenderEmail(
                    'Volunteer Registration Confirmed',
                    $vol['title'],
                    'Hello ' . $vol['user_name'] . ',',
                    '<p>Thank you for stepping forward! You are registered as a volunteer for <strong>' . ksEsc($vol['title']) . '</strong>.</p>',
                    [
                        'Event' => $vol['title'],
                        'NGO' => $vol['ngo_name'],
                        'Volunteer Role' => $vol['volunteer_role'],
                        'Date' => $dateLabel,
                        'Time' => $timeLabel,
                        'Location' => $vol['location'],
                    ],
                    'View My Volunteer Activities',
                    ksBuildSiteUrl('user/volunteer-activities.php')
                );
                sendEmail($vol['user_email'], '[KarmaSetu] Volunteer Registration Confirmed: ' . $vol['title'], $body);
            }

            $ngoEmail = trim((string) ($vol['official_email'] ?? ''));
            if ($ngoEmail !== '' && filter_var($ngoEmail, FILTER_VALIDATE_EMAIL)) {
                $ngoBody = ksRenderEmail(
                    'New Volunteer Registered',
                    $vol['title'],
                    'Hello ' . $vol['ngo_name'] . ',',
                    '<p><strong>' . ksEsc($vol['user_name']) . '</strong> registered to volunteer for your event.</p>',
                    [
                        'Volunteer' => $vol['user_name'] . ' (' . $vol['user_email'] . ')',
                        'Role' => $vol['volunteer_role'],
                        'Event' => $vol['title'],
                        'Date' => $dateLabel,
                    ],
                    'Manage Volunteers',
                    ksBuildSiteUrl('ngo/events/details.php?id=' . $eventId)
                );
                sendEmail($ngoEmail, '[KarmaSetu] New Volunteer: ' . $vol['title'], $ngoBody);
            }
        } catch (\Throwable $e) {
            error_log('KarmaSetu notifyVolunteerRegistered error: ' . $e->getMessage());
        }
    }
}

if (!function_exists('notifyVolunteerStatusUpdated')) {
    function notifyVolunteerStatusUpdated($con, $volId, $status, $hours = 0, $karmaDelta = 0)
    {
        $volId = (int) $volId;
        if ($volId <= 0 || !$con) {
            return;
        }
        try {
            $stmt = mysqli_prepare(
                $con,
                "SELECT va.*, u.name AS user_name, u.email AS user_email, n.name AS ngo_name
                 FROM volunteer_activities va
                 INNER JOIN users u ON u.id = va.user_id
                 INNER JOIN ngos n ON n.id = va.ngo_id
                 WHERE va.id = ? LIMIT 1"
            );
            if (!$stmt) {
                return;
            }
            mysqli_stmt_bind_param($stmt, 'i', $volId);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $vol = $res ? mysqli_fetch_assoc($res) : null;
            mysqli_stmt_close($stmt);
            if (!$vol || !ksCanNotifyUser($con, (int) $vol['user_id'], 'event_notifications')) {
                return;
            }

            $statusLabel = ucfirst((string) $status);
            $details = [
                'Event' => $vol['title'],
                'NGO' => $vol['ngo_name'],
                'Role' => $vol['volunteer_role'],
                'Status' => $statusLabel,
            ];
            if ($status === 'completed') {
                $details['Hours Completed'] = number_format((float) $hours, 1) . ' hrs';
                if ($karmaDelta > 0) {
                    $details['Karma Points Awarded'] = '+' . (int) $karmaDelta . ' pts';
                }
            } elseif ($status === 'cancelled' && $karmaDelta < 0) {
                $details['Karma Points Adjusted'] = (string) (int) $karmaDelta . ' pts';
            }

            $body = ksRenderEmail(
                'Volunteer Activity ' . $statusLabel,
                $vol['title'],
                'Hello ' . $vol['user_name'] . ',',
                '<p>Your volunteer activity status for <strong>' . ksEsc($vol['title']) . '</strong> has been updated to <strong>' . ksEsc($statusLabel) . '</strong>.</p>',
                $details,
                'View Volunteer History',
                ksBuildSiteUrl('user/volunteer-activities.php')
            );
            sendEmail($vol['user_email'], '[KarmaSetu] Volunteer Activity ' . $statusLabel . ': ' . $vol['title'], $body);
        } catch (\Throwable $e) {
            error_log('KarmaSetu notifyVolunteerStatusUpdated error: ' . $e->getMessage());
        }
    }
}

if (!function_exists('notifyContributionReceipt')) {
    function notifyContributionReceipt($con, $contributionId, $awardedPoints = 0)
    {
        $contributionId = (int) $contributionId;
        if ($contributionId <= 0 || !$con) {
            return;
        }
        try {
            $stmt = mysqli_prepare(
                $con,
                "SELECT c.*, n.name AS ngo_name, n.official_email, ca.title AS cause_title
                 FROM contributions c
                 INNER JOIN ngos n ON n.id = c.ngo_id
                 LEFT JOIN causes ca ON ca.id = c.cause_id
                 WHERE c.id = ? LIMIT 1"
            );
            if (!$stmt) {
                return;
            }
            mysqli_stmt_bind_param($stmt, 'i', $contributionId);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $c = $res ? mysqli_fetch_assoc($res) : null;
            mysqli_stmt_close($stmt);
            if (!$c) {
                return;
            }

            $itemRow = null;
            if ($c['contribution_type'] !== 'money') {
                $iStmt = mysqli_prepare($con, "SELECT * FROM contribution_items WHERE contribution_id = ? LIMIT 1");
                if ($iStmt) {
                    mysqli_stmt_bind_param($iStmt, 'i', $contributionId);
                    mysqli_stmt_execute($iStmt);
                    $iRes = mysqli_stmt_get_result($iStmt);
                    $itemRow = $iRes ? mysqli_fetch_assoc($iRes) : null;
                    mysqli_stmt_close($iStmt);
                }
            }

            $causeTitle = !empty($c['cause_title']) ? $c['cause_title'] : 'General NGO Support';
            $receiptDate = date('d M Y, h:i A', strtotime($c['created_at']));
            $details = [
                'Receipt Reference' => $c['contribution_reference'],
                'Date' => $receiptDate,
                'Cause' => $causeTitle,
                'Recipient NGO' => $c['ngo_name'],
                'Contribution Type' => ucfirst((string) $c['contribution_type']),
            ];

            if ($c['contribution_type'] === 'money') {
                $details['Amount'] = '₹' . number_format((float) $c['monetary_amount'], 2);
                $details['Payment Status'] = ucfirst((string) $c['payment_status']);
            } else {
                if ($itemRow) {
                    $itemSummary = trim((string) ($itemRow['item_name'] ?: $itemRow['sub_type'] ?: ucfirst($c['contribution_type'])));
                    $qtyUnit = (int) $itemRow['quantity'] . (!empty($itemRow['unit']) ? ' ' . $itemRow['unit'] : '');
                    $details['Item Details'] = $itemSummary . ' (' . $qtyUnit . ')';
                    if (!empty($itemRow['condition_state'])) {
                        $details['Condition'] = ucfirst(str_replace('_', ' ', (string) $itemRow['condition_state']));
                    }
                    if (!empty($itemRow['delivery_method'])) {
                        $details['Delivery Method'] = ucfirst(str_replace('_', ' ', (string) $itemRow['delivery_method']));
                    }
                }
                $details['Fulfillment Status'] = ucfirst((string) $c['fulfillment_status']);
            }

            if ((int) $awardedPoints > 0) {
                $details['Karma Points Earned'] = '+' . (int) $awardedPoints . ' pts';
            }
            if (!empty($c['message'])) {
                $details['Message'] = $c['message'];
            }

            // 1. Send Donation Receipt to Donor
            $donorUserId = !empty($c['user_id']) ? (int) $c['user_id'] : 0;
            $canNotifyDonor = ($donorUserId <= 0) || ksCanNotifyUser($con, $donorUserId, 'donation_updates');
            $donorEmail = trim((string) ($c['donor_email'] ?? ''));

            if ($canNotifyDonor && $donorEmail !== '' && filter_var($donorEmail, FILTER_VALIDATE_EMAIL)) {
                $donorCtaUrl = $donorUserId > 0
                    ? ksBuildSiteUrl('user/contribution-details.php?id=' . $contributionId)
                    : ksBuildSiteUrl('?page=contribute&id=' . (int) $c['cause_id']);
                $donorCtaLabel = $donorUserId > 0 ? 'View Contribution Receipt' : 'View Cause';

                $donorBody = ksRenderEmail(
                    'Official Contribution Receipt',
                    'Reference: ' . $c['contribution_reference'],
                    'Hello ' . $c['donor_name'] . ',',
                    '<p>Thank you for your generous contribution through KarmaSetu! Here is your official contribution receipt:</p>',
                    $details,
                    $donorCtaLabel,
                    $donorCtaUrl
                );
                sendEmail($donorEmail, '[KarmaSetu] Donation Receipt #' . $c['contribution_reference'] . ' — ' . $causeTitle, $donorBody);
            }

            // 2. Notify NGO about the new contribution
            $ngoEmail = trim((string) ($c['official_email'] ?? ''));
            if ($ngoEmail !== '' && filter_var($ngoEmail, FILTER_VALIDATE_EMAIL)) {
                $ngoViewDetails = $details;
                $ngoViewDetails['Donor'] = !empty($c['is_anonymous']) ? 'Anonymous Contributor' : $c['donor_name'];
                $ngoBody = ksRenderEmail(
                    'New Contribution Received',
                    $causeTitle,
                    'Hello ' . $c['ngo_name'] . ',',
                    '<p>A new <strong>' . ksEsc($c['contribution_type']) . '</strong> contribution has been submitted for your cause.</p>',
                    $ngoViewDetails,
                    'View Donation Details',
                    ksBuildSiteUrl('ngo/donation-details.php?id=' . $contributionId)
                );
                sendEmail($ngoEmail, '[KarmaSetu] New Contribution #' . $c['contribution_reference'], $ngoBody);
            }
        } catch (\Throwable $e) {
            error_log('KarmaSetu notifyContributionReceipt error: ' . $e->getMessage());
        }
    }
}

if (!function_exists('notifyContributionStatusUpdated')) {
    function notifyContributionStatusUpdated($con, $contributionId, $newStatusLabel, $karmaDelta = 0)
    {
        $contributionId = (int) $contributionId;
        if ($contributionId <= 0 || !$con) {
            return;
        }
        try {
            $stmt = mysqli_prepare(
                $con,
                "SELECT c.*, n.name AS ngo_name, ca.title AS cause_title
                 FROM contributions c
                 INNER JOIN ngos n ON n.id = c.ngo_id
                 LEFT JOIN causes ca ON ca.id = c.cause_id
                 WHERE c.id = ? LIMIT 1"
            );
            if (!$stmt) {
                return;
            }
            mysqli_stmt_bind_param($stmt, 'i', $contributionId);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $c = $res ? mysqli_fetch_assoc($res) : null;
            mysqli_stmt_close($stmt);
            if (!$c) {
                return;
            }

            $donorUserId = !empty($c['user_id']) ? (int) $c['user_id'] : 0;
            if ($donorUserId > 0 && !ksCanNotifyUser($con, $donorUserId, 'donation_updates')) {
                return;
            }
            $donorEmail = trim((string) ($c['donor_email'] ?? ''));
            if ($donorEmail === '' || !filter_var($donorEmail, FILTER_VALIDATE_EMAIL)) {
                return;
            }

            $causeTitle = !empty($c['cause_title']) ? $c['cause_title'] : 'General NGO Support';
            $details = [
                'Reference' => $c['contribution_reference'],
                'Cause' => $causeTitle,
                'NGO' => $c['ngo_name'],
                'Type' => ucfirst((string) $c['contribution_type']),
                'Updated Status' => (string) $newStatusLabel,
            ];
            if ($c['contribution_type'] === 'money' && $c['monetary_amount'] !== null) {
                $details['Amount'] = '₹' . number_format((float) $c['monetary_amount'], 2);
            }
            if ((int) $karmaDelta > 0) {
                $details['Karma Points Awarded'] = '+' . (int) $karmaDelta . ' pts';
            } elseif ((int) $karmaDelta < 0) {
                $details['Karma Points Adjusted'] = (string) (int) $karmaDelta . ' pts';
            }

            $ctaUrl = $donorUserId > 0
                ? ksBuildSiteUrl('user/contribution-details.php?id=' . $contributionId)
                : ksBuildSiteUrl('?page=causes');

            $body = ksRenderEmail(
                'Contribution Status Update',
                'Reference: ' . $c['contribution_reference'],
                'Hello ' . $c['donor_name'] . ',',
                '<p>There is an update on your contribution to <strong>' . ksEsc($c['ngo_name']) . '</strong>. Its status is now <strong>' . ksEsc($newStatusLabel) . '</strong>.</p>',
                $details,
                'View Details',
                $ctaUrl
            );
            sendEmail($donorEmail, '[KarmaSetu] Contribution ' . $newStatusLabel . ' #' . $c['contribution_reference'], $body);
        } catch (\Throwable $e) {
            error_log('KarmaSetu notifyContributionStatusUpdated error: ' . $e->getMessage());
        }
    }
}

if (!function_exists('notifyNgoApplicationSubmitted')) {
    function notifyNgoApplicationSubmitted($email, $ngoName, $contactPerson)
    {
        try {
            $body = ksRenderEmail(
                'NGO Application Received',
                $ngoName,
                'Hello ' . ($contactPerson !== '' ? $contactPerson : $ngoName) . ',',
                '<p>We have received the partnership application for <strong>' . ksEsc($ngoName) . '</strong> on KarmaSetu. Our verification team will review your documents shortly.</p>',
                [
                    'Organization' => $ngoName,
                    'Application Status' => 'Pending Review',
                ],
                'Check Application Status',
                ksBuildSiteUrl('auth/login.php')
            );
            sendEmail($email, '[KarmaSetu] NGO Application Received: ' . $ngoName, $body);
        } catch (\Throwable $e) {
            error_log('KarmaSetu notifyNgoApplicationSubmitted error: ' . $e->getMessage());
        }
    }
}

if (!function_exists('notifyNgoVerificationDecision')) {
    function notifyNgoVerificationDecision($con, $ngoId, $decision, $reason = '')
    {
        $ngoId = (int) $ngoId;
        if ($ngoId <= 0 || !$con) {
            return;
        }
        try {
            $stmt = mysqli_prepare(
                $con,
                "SELECT n.id, n.name, n.official_email, n.contact_person, u.email AS account_email
                 FROM ngos n
                 LEFT JOIN users u ON u.id = n.user_id
                 WHERE n.id = ? LIMIT 1"
            );
            if (!$stmt) {
                return;
            }
            mysqli_stmt_bind_param($stmt, 'i', $ngoId);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $ngo = $res ? mysqli_fetch_assoc($res) : null;
            mysqli_stmt_close($stmt);
            if (!$ngo) {
                return;
            }

            $recipients = ksResolveNgoRecipients($ngo);
            if (empty($recipients)) {
                return;
            }

            if ($decision === 'approved') {
                $body = ksRenderEmail(
                    'NGO Verification Approved',
                    $ngo['name'],
                    'Hello ' . ($ngo['contact_person'] ?: $ngo['name']) . ',',
                    '<p>Congratulations! <strong>' . ksEsc($ngo['name']) . '</strong> has been verified and approved on KarmaSetu. You can now upload causes, create events, and receive contributions.</p>',
                    [
                        'Organization' => $ngo['name'],
                        'Verification Status' => 'Approved',
                    ],
                    'Go to NGO Dashboard',
                    ksBuildSiteUrl('ngo/dashboard.php')
                );
                sendBatchEmail($recipients, '[KarmaSetu] NGO Approved: ' . $ngo['name'], $body);
            } else {
                $details = [
                    'Organization' => $ngo['name'],
                    'Verification Status' => 'Rejected',
                ];
                if ($reason !== '') {
                    $details['Reason'] = $reason;
                }
                $body = ksRenderEmail(
                    'NGO Application Update',
                    $ngo['name'],
                    'Hello ' . ($ngo['contact_person'] ?: $ngo['name']) . ',',
                    '<p>Your NGO verification application for <strong>' . ksEsc($ngo['name']) . '</strong> was not approved at this time.</p>',
                    $details,
                    'View Application Status',
                    ksBuildSiteUrl('ngo/application-status.php')
                );
                sendBatchEmail($recipients, '[KarmaSetu] NGO Application Decision: ' . $ngo['name'], $body);
            }
        } catch (\Throwable $e) {
            error_log('KarmaSetu notifyNgoVerificationDecision error: ' . $e->getMessage());
        }
    }
}

if (!function_exists('notifyAccountRegistered')) {
    function notifyAccountRegistered($email, $name)
    {
        try {
            $body = ksRenderEmail(
                'Welcome to KarmaSetu',
                'Your account is ready',
                'Hello ' . ($name !== '' ? $name : 'Friend') . ',',
                '<p>Welcome to KarmaSetu! Your account has been created successfully. You can now support verified causes, donate resources, book event tickets, and earn Karma points.</p>',
                [
                    'Registered Email' => $email,
                    'Account Status' => 'Active',
                ],
                'Explore Causes',
                ksBuildSiteUrl('?page=causes')
            );
            sendEmail($email, 'Welcome to KarmaSetu!', $body);
        } catch (\Throwable $e) {
            error_log('KarmaSetu notifyAccountRegistered error: ' . $e->getMessage());
        }
    }
}
