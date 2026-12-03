
<?php
require_once __DIR__ . '/../../includes/functions.php';
requireAdmin();
require_once __DIR__ . '/../../DataBase/admin/events/view.php';

ob_start();
?>


<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    <!-- Page Header -->
    <div class="mb-6">
        <a href="<?= baseUrl('admin/events/index.php') ?>"
           class="inline-flex items-center text-sm font-medium text-forest hover:text-gold transition-colors mb-4">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            Back to Events
        </a>

        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="max-w-3xl">
                <h1 class="text-3xl font-serif font-bold text-forest mb-2">
                    <?= e($event['title']) ?>
                </h1>
                <p class="text-charcoal-light">
                    Review event information, organizer details, participation, and current status.
                </p>
            </div>

            <div class="mt-4 md:mt-0 flex items-center gap-3 ml-auto flex-shrink-0">
                <span class="inline-flex items-center px-4 py-1.5 rounded-full text-sm font-medium border <?= $statusClass ?>">
                    <?= e($status) ?>
                </span>
                <button type="button"
                    onclick="document.getElementById('editEventFormCard').classList.toggle('hidden')"
                    class="inline-flex items-center justify-center px-5 py-2.5 bg-forest text-white hover:bg-forest-dark rounded-md text-sm font-medium transition-colors shadow-sm whitespace-nowrap cursor-pointer">
                    Edit Event
                </button>
            </div>
        </div>
    </div>

    <!-- Success and Error Messages -->
    <?php if (!empty($eventEditError)): ?>
        <div class="mb-6 p-4 rounded-lg border bg-red-50 border-red-200 text-red-800">
            <p class="text-sm font-medium"><?= e($eventEditError) ?></p>
        </div>
    <?php elseif (!empty($message)): ?>
        <div class="mb-6 p-4 rounded-lg border <?= $messageType == 'success' ? 'bg-green-50 border-green-200 text-green-800' : 'bg-red-50 border-red-200 text-red-800' ?>">
            <p class="text-sm font-medium"><?= e($message) ?></p>
        </div>
    <?php endif; ?>

    <!-- Edit Event Form -->
    <div id="editEventFormCard" class="<?= $showEditForm ? '' : 'hidden' ?> bg-white rounded-xl border border-charcoal/10 shadow-sm p-6 mb-8">
        <div class="flex items-center justify-between mb-4 pb-3 border-b border-charcoal/10">
            <div>
                <h3 class="text-lg font-serif font-bold text-forest">Edit Event Details</h3>
                <p class="text-xs text-charcoal-light mt-0.5">Update event details, schedule, fee, capacity, status, or image.</p>
            </div>
            <button type="button"
                onclick="document.getElementById('editEventFormCard').classList.add('hidden')"
                class="text-sm text-charcoal-light hover:text-charcoal cursor-pointer">
                Close
            </button>
        </div>

        <form method="POST" action="<?= e(baseUrl('admin/events/view.php?id=' . (int) $eventId)) ?>" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="md:col-span-2">
                <label for="edit_event_title" class="block text-xs font-medium text-charcoal-light mb-1">Event Title *</label>
                <input type="text" name="title" id="edit_event_title" required maxlength="200"
                    value="<?= e((string) ($editEventValues['title'] ?? '')) ?>"
                    class="w-full px-3.5 py-2 border border-charcoal/20 rounded-md focus:outline-none focus:ring-1 focus:ring-forest text-sm">
            </div>

            <div>
                <label for="edit_event_category" class="block text-xs font-medium text-charcoal-light mb-1">Category *</label>
                <select name="category" id="edit_event_category" required
                    class="w-full px-3.5 py-2 border border-charcoal/20 rounded-md text-sm bg-white focus:outline-none focus:ring-1 focus:ring-forest">
                    <?php foreach ($eventCategoryOptions as $catKey => $catLabel): ?>
                        <option value="<?= e($catKey) ?>" <?= (($editEventValues['category'] ?? '') === $catKey) ? 'selected' : '' ?>>
                            <?= e($catLabel) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="edit_event_status" class="block text-xs font-medium text-charcoal-light mb-1">Status *</label>
                <select name="status" id="edit_event_status"
                    class="w-full px-3.5 py-2 border border-charcoal/20 rounded-md text-sm bg-white focus:outline-none focus:ring-1 focus:ring-forest">
                    <?php foreach (['upcoming' => 'Upcoming', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $stKey => $stLabel): ?>
                        <option value="<?= e($stKey) ?>" <?= (($editEventValues['status'] ?? '') === $stKey) ? 'selected' : '' ?>>
                            <?= e($stLabel) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="edit_event_location" class="block text-xs font-medium text-charcoal-light mb-1">Location *</label>
                <input type="text" name="location" id="edit_event_location" required maxlength="255"
                    value="<?= e((string) ($editEventValues['location'] ?? '')) ?>"
                    class="w-full px-3.5 py-2 border border-charcoal/20 rounded-md focus:outline-none focus:ring-1 focus:ring-forest text-sm">
            </div>

            <div>
                <label for="edit_event_date" class="block text-xs font-medium text-charcoal-light mb-1">Event Date *</label>
                <input type="date" name="event_date" id="edit_event_date" required
                    value="<?= e((string) ($editEventValues['event_date'] ?? '')) ?>"
                    class="w-full px-3.5 py-2 border border-charcoal/20 rounded-md focus:outline-none focus:ring-1 focus:ring-forest text-sm">
            </div>

            <div>
                <label for="edit_event_image" class="block text-xs font-medium text-charcoal-light mb-1">Event Image (Optional)</label>
                <input type="file" name="event_image" id="edit_event_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                    class="w-full px-3 py-1.5 border border-charcoal/20 rounded-md text-xs bg-white focus:outline-none focus:ring-1 focus:ring-forest">
                <?php if (!empty($event['event_image'])): ?>
                    <p class="text-xs text-charcoal-light mt-1 truncate">Current: <?= e((string) $event['event_image']) ?></p>
                <?php endif; ?>
            </div>

            <div>
                <label for="edit_start_time" class="block text-xs font-medium text-charcoal-light mb-1">Start Time</label>
                <input type="time" name="start_time" id="edit_start_time"
                    value="<?= e((string) ($editEventValues['start_time'] ?? '')) ?>"
                    class="w-full px-3.5 py-2 border border-charcoal/20 rounded-md focus:outline-none focus:ring-1 focus:ring-forest text-sm">
            </div>

            <div>
                <label for="edit_end_time" class="block text-xs font-medium text-charcoal-light mb-1">End Time</label>
                <input type="time" name="end_time" id="edit_end_time"
                    value="<?= e((string) ($editEventValues['end_time'] ?? '')) ?>"
                    class="w-full px-3.5 py-2 border border-charcoal/20 rounded-md focus:outline-none focus:ring-1 focus:ring-forest text-sm">
            </div>

            <div>
                <label for="edit_entry_fee" class="block text-xs font-medium text-charcoal-light mb-1">Entry Fee (₹)</label>
                <input type="number" name="entry_fee" id="edit_entry_fee" min="0" step="0.01"
                    value="<?= e((string) ($editEventValues['entry_fee'] ?? '0')) ?>"
                    class="w-full px-3.5 py-2 border border-charcoal/20 rounded-md focus:outline-none focus:ring-1 focus:ring-forest text-sm">
            </div>

            <div>
                <label for="edit_max_participants" class="block text-xs font-medium text-charcoal-light mb-1">Max Participants (Blank = Unlimited)</label>
                <input type="number" name="max_participants" id="edit_max_participants" min="1" step="1"
                    value="<?= e((string) ($editEventValues['max_participants'] ?? '')) ?>"
                    placeholder="No limit"
                    class="w-full px-3.5 py-2 border border-charcoal/20 rounded-md focus:outline-none focus:ring-1 focus:ring-forest text-sm">
            </div>

            <div class="md:col-span-2">
                <label for="edit_event_short_description" class="block text-xs font-medium text-charcoal-light mb-1">Short Description *</label>
                <textarea name="short_description" id="edit_event_short_description" rows="2" required
                    class="w-full px-3.5 py-2 border border-charcoal/20 rounded-md focus:outline-none focus:ring-1 focus:ring-forest text-sm"><?= e((string) ($editEventValues['short_description'] ?? '')) ?></textarea>
            </div>

            <div class="md:col-span-2">
                <label for="edit_event_detailed_description" class="block text-xs font-medium text-charcoal-light mb-1">Detailed Description</label>
                <textarea name="detailed_description" id="edit_event_detailed_description" rows="4"
                    class="w-full px-3.5 py-2 border border-charcoal/20 rounded-md focus:outline-none focus:ring-1 focus:ring-forest text-sm"><?= e((string) ($editEventValues['detailed_description'] ?? '')) ?></textarea>
            </div>

            <div class="md:col-span-2 flex justify-end gap-3 pt-2">
                <button type="button"
                    onclick="document.getElementById('editEventFormCard').classList.add('hidden')"
                    class="inline-flex items-center justify-center px-5 py-2.5 bg-ivory-dark text-charcoal text-sm font-medium rounded-md hover:bg-gold/20 border border-charcoal/10 transition-colors whitespace-nowrap cursor-pointer">
                    Cancel
                </button>
                <button type="submit" name="update_event" value="1"
                    class="inline-flex items-center justify-center px-5 py-2.5 bg-forest text-white text-sm font-medium rounded-md hover:bg-forest-dark transition-colors shadow-sm whitespace-nowrap cursor-pointer">
                    Save Changes
                </button>
            </div>
        </form>
    </div>

    <!-- Main Content -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8 items-start">

        <!-- Left Column -->
        <div class="lg:col-span-2 flex flex-col gap-6">

            <!-- Event Overview -->
            <div class="bg-white rounded-xl border border-charcoal/10 shadow-sm overflow-hidden">
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-y-6 gap-x-8">

                        <div>
                            <p class="text-xs font-medium text-charcoal-light uppercase tracking-wider mb-1">Category</p>
                            <p class="text-base font-medium text-forest"><?= e($event['category']) ?></p>
                        </div>

                        <div>
                            <p class="text-xs font-medium text-charcoal-light uppercase tracking-wider mb-1">Date</p>
                            <p class="text-base font-medium text-charcoal">
                                <?= e(date('d M Y', strtotime($event['event_date']))) ?>
                            </p>
                        </div>

                        <div>
                            <p class="text-xs font-medium text-charcoal-light uppercase tracking-wider mb-1">Time</p>
                            <p class="text-base font-medium text-charcoal"><?= e($eventTime) ?></p>
                        </div>

                        <div>
                            <p class="text-xs font-medium text-charcoal-light uppercase tracking-wider mb-1">Location</p>
                            <p class="text-base font-medium text-charcoal"><?= e($event['location']) ?></p>
                        </div>

                        <div>
                            <p class="text-xs font-medium text-charcoal-light uppercase tracking-wider mb-1">Participants</p>
                            <p class="text-base font-medium text-charcoal">
                                <?= e($registered) ?>

                                <?php if ($capacity > 0): ?>
                                    / <?= e($capacity) ?>
                                <?php else: ?>
                                    / No limit
                                <?php endif; ?>
                            </p>
                        </div>

                        <div>
                            <p class="text-xs font-medium text-charcoal-light uppercase tracking-wider mb-1">Entry Fee</p>
                            <p class="text-base font-medium text-charcoal">
                                <?php if ((float) $event['entry_fee'] > 0): ?>
                                    ₹<?= e(number_format((float) $event['entry_fee'], 2)) ?>
                                <?php else: ?>
                                    Free
                                <?php endif; ?>
                            </p>
                        </div>

                    </div>
                </div>
            </div>

            <!-- About Event -->
            <div class="bg-white rounded-xl border border-charcoal/10 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-charcoal/10 bg-ivory/30">
                    <h3 class="text-lg font-serif font-bold text-forest">About This Event</h3>
                </div>

                <div class="p-6">
                    <p class="text-charcoal leading-relaxed mb-6">
                        <?php if (!empty($event['detailed_description'])): ?>
                            <?= nl2br(e($event['detailed_description'])) ?>
                        <?php elseif (!empty($event['short_description'])): ?>
                            <?= nl2br(e($event['short_description'])) ?>
                        <?php else: ?>
                            No event description available.
                        <?php endif; ?>
                    </p>

                    <h4 class="text-sm font-bold text-forest uppercase tracking-wider mb-2">Event Summary</h4>
                    <p class="text-charcoal leading-relaxed">
                        <?php if (!empty($event['short_description'])): ?>
                            <?= nl2br(e($event['short_description'])) ?>
                        <?php else: ?>
                            No summary available.
                        <?php endif; ?>
                    </p>
                </div>
            </div>

            <!-- Recent Participants -->
            <div class="bg-white rounded-xl border border-charcoal/10 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-charcoal/10 bg-ivory/30 flex justify-between items-center">
                    <h3 class="text-lg font-serif font-bold text-forest">Recent Participants</h3>
                </div>

                <!-- Desktop Table -->
                <div class="hidden sm:block overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-ivory/10 text-charcoal-light text-sm border-b border-charcoal/10">
                                <th class="px-6 py-3 font-medium">Participant</th>
                                <th class="px-6 py-3 font-medium">Email</th>
                                <th class="px-6 py-3 font-medium">Registered On</th>
                                <th class="px-6 py-3 font-medium">Status</th>
                                <th class="px-6 py-3 font-medium text-right">Action</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-charcoal/5">
                            <?php if ($participantsResult && mysqli_num_rows($participantsResult) > 0): ?>
                                <?php while ($p = mysqli_fetch_assoc($participantsResult)): ?>
                                    <?php
                                    $participantStatusClass = 'bg-green-50 text-green-700';

                                    if ($p['booking_status'] == 'cancelled') {
                                        $participantStatusClass = 'bg-red-50 text-red-700';
                                    } elseif ($p['booking_status'] == 'attended') {
                                        $participantStatusClass = 'bg-blue-50 text-blue-700';
                                    }
                                    ?>
                                    <tr class="hover:bg-ivory/30 transition-colors">
                                        <td class="px-6 py-4 text-sm font-medium text-charcoal">
                                            <?= e($p['participant_name']) ?>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-charcoal-light">
                                            <?= e($p['participant_email']) ?>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-charcoal-light">
                                            <?= e(date('d M Y', strtotime($p['created_at']))) ?>
                                        </td>
                                        <td class="px-6 py-4 text-sm">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium <?= $participantStatusClass ?>">
                                                <?= e(ucfirst($p['booking_status'])) ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-right">
                                            <?php if ($p['booking_status'] === 'confirmed'): ?>
                                                <form method="POST" class="inline">
                                                    <input type="hidden" name="mark_attended_booking_id" value="<?= (int)$p['id'] ?>">
                                                    <button type="submit" class="px-2.5 py-1 bg-forest text-white hover:bg-forest-dark text-xs font-bold rounded-lg transition-colors shadow-sm whitespace-nowrap">
                                                        Mark Attended
                                                    </button>
                                                </form>
                                            <?php elseif ($p['booking_status'] === 'attended'): ?>
                                                <span class="text-xs text-forest font-bold">+50 Karma</span>
                                            <?php else: ?>
                                                <span class="text-xs text-charcoal-light">—</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="px-6 py-8 text-center text-sm text-charcoal-light">
                                        No participants have registered for this event.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Mobile Layout -->
                <?php
                mysqli_data_seek($participantsResult, 0);
                ?>

                <div class="block sm:hidden divide-y divide-charcoal/10">
                    <?php if ($participantsResult && mysqli_num_rows($participantsResult) > 0): ?>
                        <?php while ($p = mysqli_fetch_assoc($participantsResult)): ?>
                            <div class="p-4 space-y-2">
                                <div class="flex justify-between items-start gap-3">
                                    <span class="text-sm font-medium text-charcoal">
                                        <?= e($p['participant_name']) ?>
                                    </span>

                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium <?= $p['booking_status'] == 'cancelled' ? 'bg-red-50 text-red-700' : ($p['booking_status'] == 'attended' ? 'bg-blue-50 text-blue-700' : 'bg-green-50 text-green-700') ?>">
                                        <?= e(ucfirst($p['booking_status'])) ?>
                                    </span>
                                </div>

                                <div class="text-xs text-charcoal-light"><?= e($p['participant_email']) ?></div>

                                <div class="text-xs text-charcoal-light">
                                    Registered: <?= e(date('d M Y', strtotime($p['created_at']))) ?>
                                </div>

                                <?php if ($p['booking_status'] === 'confirmed'): ?>
                                    <div class="pt-1">
                                        <form method="POST">
                                            <input type="hidden" name="mark_attended_booking_id" value="<?= (int)$p['id'] ?>">
                                            <button type="submit" class="px-2.5 py-1 bg-forest text-white hover:bg-forest-dark text-xs font-bold rounded-lg transition-colors shadow-sm">
                                                Mark Attended
                                            </button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="p-6 text-center text-sm text-charcoal-light">
                            No participants have registered for this event.
                        </div>
                    <?php endif; ?>
                </div>

                <div class="px-6 py-4 bg-ivory/10 border-t border-charcoal/10">
                    <p class="text-sm text-charcoal-light text-center sm:text-left">
                        Showing recent participants. Total registered participants: <?= e($registered) ?>
                    </p>
                </div>
            </div>

        </div>

        <!-- Right Sidebar -->
        <div class="flex flex-col gap-6">

            <!-- Participation Overview -->
            <div class="bg-white rounded-xl border border-charcoal/10 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-charcoal/10 bg-ivory/30">
                    <h3 class="text-lg font-serif font-bold text-forest">Participation Overview</h3>
                </div>

                <div class="p-6">
                    <div class="flex justify-between items-end mb-6 gap-2">
                        <div class="text-center">
                            <p class="text-3xl font-bold text-forest"><?= e($registered) ?></p>
                            <p class="text-xs font-medium text-charcoal-light uppercase mt-1">Registered</p>
                        </div>

                        <div class="text-center">
                            <p class="text-2xl font-bold text-charcoal">
                                <?= $capacity > 0 ? e($capacity) : '—' ?>
                            </p>
                            <p class="text-xs font-medium text-charcoal-light uppercase mt-1">Capacity</p>
                        </div>

                        <div class="text-center">
                            <p class="text-2xl font-bold text-gold">
                                <?= $capacity > 0 ? e($progress) . '%' : '—' ?>
                            </p>
                            <p class="text-xs font-medium text-charcoal-light uppercase mt-1">Filled</p>
                        </div>
                    </div>

                    <?php if ($capacity > 0): ?>
                        <div class="mb-3">
                            <div class="w-full bg-ivory rounded-full h-2.5 border border-charcoal/10">
                                <div class="bg-forest h-2.5 rounded-full" style="width: <?= $progress ?>%"></div>
                            </div>
                        </div>

                        <p class="text-sm text-charcoal-light text-center">
                            <span class="font-medium text-charcoal"><?= e($registered) ?></span>
                            of
                            <span class="font-medium text-charcoal"><?= e($capacity) ?></span>
                            participant spots are registered.
                        </p>
                    <?php else: ?>
                        <p class="text-sm text-charcoal-light text-center">
                            This event has no participant capacity limit.
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Organized By -->
            <div class="bg-white rounded-xl border border-charcoal/10 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-charcoal/10 bg-ivory/30">
                    <h3 class="text-lg font-serif font-bold text-forest">Organized By</h3>
                </div>

                <div class="p-6">
                    <h4 class="text-lg font-bold text-charcoal mb-4">
                        <?= e($event['ngo_name']) ?>
                    </h4>

                    <dl class="space-y-3 mb-6">
                        <div>
                            <dt class="text-xs font-medium text-charcoal-light">Category</dt>
                            <dd class="text-sm text-charcoal">
                                <?= !empty($event['ngo_type']) ? e($event['ngo_type']) : 'Not specified' ?>
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium text-charcoal-light">Location</dt>
                            <dd class="text-sm text-charcoal"><?= e($ngoLocation) ?></dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium text-charcoal-light">Status</dt>
                            <dd class="text-sm font-medium <?= $event['verification_status'] == 'approved' ? 'text-green-700' : 'text-amber-700' ?>">
                                <?= e(ucfirst($event['verification_status'])) ?>
                            </dd>
                        </div>
                    </dl>

                    <a href="<?= baseUrl('admin/ngos/view.php?id=' . (int) $event['ngo_id']) ?>"
                       class="w-full inline-flex justify-center items-center px-4 py-2 border border-forest text-forest hover:bg-forest hover:text-white text-sm font-medium rounded-md transition-colors">
                        View NGO
                    </a>
                </div>
            </div>

            <!-- Event Status -->
            <div class="bg-white rounded-xl border border-charcoal/10 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-charcoal/10 bg-ivory/30">
                    <h3 class="text-lg font-serif font-bold text-forest">Event Status</h3>
                </div>

                <div class="p-6">
                    <div class="mb-4">
                        <p class="text-xs font-medium text-charcoal-light uppercase mb-1">Current Status</p>
                        <p class="text-lg font-bold text-charcoal"><?= e($status) ?></p>
                    </div>

                    <p class="text-sm text-charcoal leading-relaxed mb-6">
                        <?= e($statusDescription) ?>
                    </p>

                    <?php if ($event['status'] == 'upcoming'): ?>
                        <form method="POST">
                            <input type="hidden" name="event_id" value="<?= e($eventId) ?>">
                            <input type="hidden" name="action" value="cancel">

                            <button type="submit" name="update_status"
                                    class="w-full px-4 py-2 bg-white border border-red-200 text-red-600 hover:bg-red-50 font-medium rounded-md transition-colors text-sm">
                                Cancel Event
                            </button>
                        </form>
                    <?php elseif ($event['status'] == 'cancelled'): ?>
                        <form method="POST">
                            <input type="hidden" name="event_id" value="<?= e($eventId) ?>">
                            <input type="hidden" name="action" value="activate">

                            <button type="submit" name="update_status"
                                    class="w-full px-4 py-2 bg-white border border-green-200 text-green-700 hover:bg-green-50 font-medium rounded-md transition-colors text-sm">
                                Activate Event
                            </button>
                        </form>
                    <?php else: ?>
                        <p class="text-sm text-charcoal-light">
                            Completed events cannot be activated or cancelled from this page.
                        </p>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../includes/layouts/admin.php';
?>
