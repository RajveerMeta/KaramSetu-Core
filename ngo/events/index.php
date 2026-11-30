<?php
require_once __DIR__ . '/../../includes/functions.php';
requireNgo();
require_once __DIR__ . '/../../Database/db_config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$user_id = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;

$ngo_id = 0;
$upcomingEvents = [];
$pastEvents = [];

$eventActionMsg = $_SESSION['ngo_event_msg'] ?? '';
$eventActionType = $_SESSION['ngo_event_type'] ?? '';
unset($_SESSION['ngo_event_msg'], $_SESSION['ngo_event_type']);

if ($user_id > 0) {

    // Get NGO ID
    $ngoQuery = "SELECT id FROM ngos WHERE user_id = $user_id";
    $ngoResult = mysqli_query($con, $ngoQuery);

    if ($ngoResult && mysqli_num_rows($ngoResult) > 0) {
        $ngoData = mysqli_fetch_assoc($ngoResult);
        $ngo_id = (int) $ngoData['id'];
    }

    if ($ngo_id > 0) {

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['delete_event_id'])) {
            $deleteEventId = (int) $_POST['delete_event_id'];

            if ($deleteEventId > 0) {
                $chkStmt = mysqli_prepare($con, "SELECT id, event_image FROM events WHERE id = ? AND ngo_id = ? LIMIT 1");
                mysqli_stmt_bind_param($chkStmt, 'ii', $deleteEventId, $ngo_id);
                mysqli_stmt_execute($chkStmt);
                $chkRes = mysqli_stmt_get_result($chkStmt);
                $eventRow = $chkRes ? mysqli_fetch_assoc($chkRes) : null;
                mysqli_stmt_close($chkStmt);

                if (!$eventRow) {
                    $_SESSION['ngo_event_msg'] = 'Event not found or access denied.';
                    $_SESSION['ngo_event_type'] = 'error';
                } else {
                    $bkStmt = mysqli_prepare($con, "SELECT COUNT(*) AS total FROM event_bookings WHERE event_id = ? AND booking_status IN ('confirmed', 'attended')");
                    mysqli_stmt_bind_param($bkStmt, 'i', $deleteEventId);
                    mysqli_stmt_execute($bkStmt);
                    $activeBookings = (int) (mysqli_fetch_assoc(mysqli_stmt_get_result($bkStmt))['total'] ?? 0);
                    mysqli_stmt_close($bkStmt);

                    $volStmt = mysqli_prepare($con, "SELECT COUNT(*) AS total FROM volunteer_activities WHERE event_id = ? AND status != 'cancelled'");
                    mysqli_stmt_bind_param($volStmt, 'i', $deleteEventId);
                    mysqli_stmt_execute($volStmt);
                    $activeVolunteers = (int) (mysqli_fetch_assoc(mysqli_stmt_get_result($volStmt))['total'] ?? 0);
                    mysqli_stmt_close($volStmt);

                    if ($activeBookings > 0 || $activeVolunteers > 0) {
                        $_SESSION['ngo_event_msg'] = 'Cannot delete an event with active ticket bookings or registered volunteers.';
                        $_SESSION['ngo_event_type'] = 'error';
                    } else {
                        mysqli_begin_transaction($con);
                        try {
                            $delBk = mysqli_prepare($con, "DELETE FROM event_bookings WHERE event_id = ?");
                            mysqli_stmt_bind_param($delBk, 'i', $deleteEventId);
                            mysqli_stmt_execute($delBk);
                            mysqli_stmt_close($delBk);

                            $delVol = mysqli_prepare($con, "DELETE FROM volunteer_activities WHERE event_id = ?");
                            mysqli_stmt_bind_param($delVol, 'i', $deleteEventId);
                            mysqli_stmt_execute($delVol);
                            mysqli_stmt_close($delVol);

                            $delEv = mysqli_prepare($con, "DELETE FROM events WHERE id = ? AND ngo_id = ? LIMIT 1");
                            mysqli_stmt_bind_param($delEv, 'ii', $deleteEventId, $ngo_id);
                            $deleted = mysqli_stmt_execute($delEv) && mysqli_stmt_affected_rows($delEv) === 1;
                            mysqli_stmt_close($delEv);

                            if (!$deleted) {
                                throw new Exception('Delete failed.');
                            }

                            mysqli_commit($con);

                            if (!empty($eventRow['event_image']) && strpos($eventRow['event_image'], 'uploads/events/') === 0) {
                                $imgPath = __DIR__ . '/../../' . $eventRow['event_image'];
                                if (is_file($imgPath)) {
                                    @unlink($imgPath);
                                }
                            }

                            $_SESSION['ngo_event_msg'] = 'Event deleted successfully.';
                            $_SESSION['ngo_event_type'] = 'success';
                        } catch (Throwable $e) {
                            mysqli_rollback($con);
                            $_SESSION['ngo_event_msg'] = 'Unable to delete event. Please try again.';
                            $_SESSION['ngo_event_type'] = 'error';
                        }
                    }
                }
            }

            header('Location: ' . baseUrl('ngo/events/index.php'));
            exit;
        }

        // Get upcoming events
        $upcomingQuery = "
            SELECT events.*,
                   (SELECT COUNT(*) FROM volunteer_activities va WHERE va.event_id = events.id) AS volunteer_count
            FROM events
            WHERE ngo_id = $ngo_id
            AND status = 'upcoming'
            AND event_date >= CURDATE()
            ORDER BY event_date ASC
        ";

        $upcomingResult = mysqli_query($con, $upcomingQuery);

        if ($upcomingResult) {
            while ($event = mysqli_fetch_assoc($upcomingResult)) {
                $upcomingEvents[] = $event;
            }
        }

        // Get past events
        $pastQuery = "
            SELECT events.*,
                   (SELECT COUNT(*) FROM volunteer_activities va WHERE va.event_id = events.id) AS volunteer_count
            FROM events
            WHERE ngo_id = $ngo_id
            AND (
                status = 'completed'
                OR event_date < CURDATE()
            )
            ORDER BY event_date DESC
        ";

        $pastResult = mysqli_query($con, $pastQuery);

        if ($pastResult) {
            while ($event = mysqli_fetch_assoc($pastResult)) {
                $pastEvents[] = $event;
            }
        }
    }
}

ob_start();
?>

<div class="min-h-screen bg-ivory py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-7xl mx-auto w-full min-w-0">

        <!-- HEADER -->
        <div class="mb-10 flex flex-wrap items-end justify-between gap-4">

            <div class="min-w-0">
                <h1 class="text-2xl md:text-4xl font-serif font-bold text-forest mb-2">
                    Events
                </h1>

                <p class="text-charcoal-light">
                    Manage your organization's upcoming and past events.
                </p>
            </div>

            <div class="flex flex-wrap gap-3">
                <a href="<?= baseUrl('ngo/events/create.php') ?>"
                   class="inline-block bg-forest text-white font-bold py-2.5 px-6 rounded-full hover:bg-forest-dark transition-colors shadow-sm">
                    + Create New Event
                </a>
            </div>

        </div>

        <?php if ($eventActionMsg !== ''): ?>
            <div class="mb-6 p-4 rounded-xl <?= $eventActionType === 'success' ? 'bg-green-50 border border-green-200 text-green-700' : 'bg-red-50 border border-red-200 text-red-700' ?>">
                <?= e($eventActionMsg) ?>
            </div>
        <?php endif; ?>

        <!-- UPCOMING EVENTS -->
        <h2 class="text-xl md:text-2xl font-serif font-bold text-forest mb-6">
            Upcoming Events
        </h2>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 w-full min-w-0 mb-12">

            <?php if (!empty($upcomingEvents)) { ?>

                <?php foreach ($upcomingEvents as $event) { ?>

                    <!-- UPCOMING EVENT CARD -->
                    <div class="w-full min-w-0 overflow-hidden bg-white rounded-3xl p-4 md:p-6 shadow-sm border border-gold/20 flex flex-col justify-between">

                        <div class="w-full min-w-0">

                            <div class="flex flex-wrap justify-between items-center gap-2 mb-3">

                                <span class="inline-block px-2.5 py-1 bg-forest/10 text-forest text-xs font-bold uppercase tracking-wider rounded-md">
                                    Upcoming
                                </span>

                                <?php if (!empty($event['volunteer_count']) && (int)$event['volunteer_count'] > 0): ?>
                                    <span class="inline-block px-2 py-0.5 bg-gold/15 text-forest text-[11px] font-bold rounded-md">
                                        <?= (int)$event['volunteer_count'] ?> <?= (int)$event['volunteer_count'] === 1 ? 'Volunteer' : 'Volunteers' ?>
                                    </span>
                                <?php endif; ?>

                            </div>

                            <!-- EVENT TITLE -->
                            <h2 class="w-full min-w-0 text-xl font-serif font-bold text-forest mb-2 break-words">
                                <?= $event['title'] ?>
                            </h2>

                            <!-- EVENT INFORMATION -->
                            <div class="space-y-2 mb-4 w-full min-w-0">

                                <!-- DATE -->
                                <div class="flex items-start min-w-0 text-sm text-charcoal">

                                    <svg class="w-4 h-4 mr-2 mt-0.5 shrink-0 text-gold"
                                         fill="none"
                                         stroke="currentColor"
                                         viewBox="0 0 24 24">

                                        <path stroke-linecap="round"
                                              stroke-linejoin="round"
                                              stroke-width="2"
                                              d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z">
                                        </path>

                                    </svg>

                                    <span class="min-w-0 break-words">
                                        <?= $event['event_date'] ?>
                                    </span>

                                </div>

                                <!-- LOCATION -->
                                <div class="flex items-start min-w-0 text-sm text-charcoal">

                                    <svg class="w-4 h-4 mr-2 mt-0.5 shrink-0 text-gold"
                                         fill="none"
                                         stroke="currentColor"
                                         viewBox="0 0 24 24">

                                        <path stroke-linecap="round"
                                              stroke-linejoin="round"
                                              stroke-width="2"
                                              d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z">
                                        </path>

                                        <path stroke-linecap="round"
                                              stroke-linejoin="round"
                                              stroke-width="2"
                                              d="M15 11a3 3 0 11-6 0 3 3 0 016 0z">
                                        </path>

                                    </svg>

                                    <span class="min-w-0 break-words">
                                        <?= $event['location'] ?>
                                    </span>

                                </div>

                            </div>

                            <!-- DESCRIPTION -->
                            <p class="w-full min-w-0 text-sm text-charcoal-light mb-6 line-clamp-2 break-words">
                                <?= $event['short_description'] ?>
                            </p>

                        </div>


                        <!-- ACTION BUTTONS -->
                        <div class="flex flex-col sm:flex-row gap-3 mt-4 pt-4 border-t border-charcoal/10 w-full min-w-0">

                            <a href="<?= baseUrl('ngo/events/details.php?id=' . $event['id']) ?>"
                               class="w-full sm:flex-1 min-w-0 text-center bg-ivory text-forest font-bold py-2 px-3 rounded-xl hover:bg-forest/5 transition-colors border border-charcoal/10 text-sm">
                                View Details
                            </a>

                            <a href="<?= baseUrl('ngo/events/edit.php?id=' . $event['id']) ?>"
                               class="w-full sm:flex-1 min-w-0 text-center bg-white text-gold font-bold py-2 px-3 rounded-xl hover:bg-gold/5 transition-colors border border-gold/30 text-sm">
                                Edit
                            </a>

                            <form method="POST" action="<?= baseUrl('ngo/events/index.php') ?>" onsubmit="return confirm('Are you sure you want to delete this event?');" class="w-full sm:flex-1 min-w-0">
                                <input type="hidden" name="delete_event_id" value="<?= (int) $event['id'] ?>">
                                <button type="submit"
                                        class="w-full text-center bg-red-50 text-red-600 font-bold py-2 px-3 rounded-xl hover:bg-red-100 transition-colors border border-red-200 text-sm cursor-pointer">
                                    Delete
                                </button>
                            </form>

                        </div>

                    </div>

                <?php } ?>

            <?php } else { ?>

                <!-- NO UPCOMING EVENTS -->
                <div class="col-span-full bg-white rounded-3xl p-8 text-center border border-gold/20">

                    <h3 class="text-lg font-bold text-forest mb-2">
                        No Upcoming Events
                    </h3>

                    <p class="text-charcoal-light text-sm">
                        You haven't created any upcoming events yet.
                    </p>

                </div>

            <?php } ?>

        </div>


        <!-- PAST EVENTS -->
        <h2 class="text-xl md:text-2xl font-serif font-bold text-forest mb-6 opacity-75">
            Past Events
        </h2>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 w-full min-w-0 opacity-75">

            <?php if (!empty($pastEvents)) { ?>

                <?php foreach ($pastEvents as $event) { ?>

                    <!-- PAST EVENT CARD -->
                    <div class="w-full min-w-0 overflow-hidden bg-white rounded-3xl p-4 md:p-6 shadow-sm border border-charcoal/10 flex flex-col justify-between">

                        <div class="w-full min-w-0">

                            <div class="flex justify-between items-start mb-3">

                                <span class="inline-block px-2.5 py-1 bg-charcoal/10 text-charcoal text-xs font-bold uppercase tracking-wider rounded-md">
                                    <?= $event['status'] == 'completed' ? 'Completed' : 'Past Event' ?>
                                </span>

                            </div>

                            <!-- EVENT TITLE -->
                            <h2 class="w-full min-w-0 text-xl font-serif font-bold text-charcoal mb-2 break-words">
                                <?= $event['title'] ?>
                            </h2>

                            <!-- EVENT INFORMATION -->
                            <div class="space-y-2 mb-4 w-full min-w-0">

                                <!-- DATE -->
                                <div class="flex items-start min-w-0 text-sm text-charcoal">

                                    <svg class="w-4 h-4 mr-2 mt-0.5 shrink-0 text-charcoal-light"
                                         fill="none"
                                         stroke="currentColor"
                                         viewBox="0 0 24 24">

                                        <path stroke-linecap="round"
                                              stroke-linejoin="round"
                                              stroke-width="2"
                                              d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z">
                                        </path>

                                    </svg>

                                    <span class="min-w-0 break-words">
                                        <?= $event['event_date'] ?>
                                    </span>

                                </div>

                                <!-- LOCATION -->
                                <div class="flex items-start min-w-0 text-sm text-charcoal">

                                    <svg class="w-4 h-4 mr-2 mt-0.5 shrink-0 text-charcoal-light"
                                         fill="none"
                                         stroke="currentColor"
                                         viewBox="0 0 24 24">

                                        <path stroke-linecap="round"
                                              stroke-linejoin="round"
                                              stroke-width="2"
                                              d="M17.657 16.657L13.414 20.9a1.998 1.998 0 00-2.827 0l-4.244-4.243a8 8 0 1111.314 0z">
                                        </path>

                                        <path stroke-linecap="round"
                                              stroke-linejoin="round"
                                              stroke-width="2"
                                              d="M15 11a3 3 0 11-6 0 3 3 0 016 0z">
                                        </path>

                                    </svg>

                                    <span class="min-w-0 break-words">
                                        <?= $event['location'] ?>
                                    </span>

                                </div>

                            </div>

                            <!-- DESCRIPTION -->
                            <p class="w-full min-w-0 text-sm text-charcoal-light mb-6 line-clamp-2 break-words">
                                <?= $event['short_description'] ?>
                            </p>

                        </div>


                        <!-- ACTION BUTTON -->
                        <div class="flex flex-col sm:flex-row gap-3 mt-4 pt-4 border-t border-charcoal/10 w-full min-w-0">

                            <a href="<?= baseUrl('ngo/events/details.php?id=' . $event['id']) ?>"
                               class="w-full sm:flex-1 min-w-0 text-center bg-ivory text-charcoal font-bold py-2 px-3 rounded-xl hover:bg-charcoal/5 transition-colors border border-charcoal/10 text-sm">
                                View Details
                            </a>

                            <form method="POST" action="<?= baseUrl('ngo/events/index.php') ?>" onsubmit="return confirm('Are you sure you want to delete this event?');" class="w-full sm:flex-1 min-w-0">
                                <input type="hidden" name="delete_event_id" value="<?= (int) $event['id'] ?>">
                                <button type="submit"
                                        class="w-full text-center bg-red-50 text-red-600 font-bold py-2 px-3 rounded-xl hover:bg-red-100 transition-colors border border-red-200 text-sm cursor-pointer">
                                    Delete
                                </button>
                            </form>

                        </div>

                    </div>

                <?php } ?>

            <?php } else { ?>

                <!-- NO PAST EVENTS -->
                <div class="col-span-full bg-white rounded-3xl p-8 text-center border border-charcoal/10">

                    <h3 class="text-lg font-bold text-charcoal mb-2">
                        No Past Events
                    </h3>

                    <p class="text-charcoal-light text-sm">
                        Your completed events will appear here.
                    </p>

                </div>

            <?php } ?>

        </div>

    </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../includes/layouts/ngo.php';
?>
