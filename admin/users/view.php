<?php
require_once __DIR__ . '/../../includes/functions.php';
requireAdmin();
require_once __DIR__ . '/../../Database/admin/users/view.php';

ob_start();
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    <!-- Page Header -->
    <div class="mb-6">
        <a href="<?= e(baseUrl('admin/users/index.php')) ?>"
           class="inline-flex items-center text-sm font-medium text-forest hover:text-gold transition-colors mb-4">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor"
                 viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                      stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Back to Users
        </a>

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h1 class="text-3xl font-serif font-bold text-forest mb-1">
                    User Details
                </h1>
                <p class="text-charcoal-light">
                    View account information, contributions, bookings, volunteering, and Karma activity.
                </p>
            </div>
            <span class="text-xs font-medium text-charcoal-light bg-ivory px-3 py-1.5 rounded-lg border border-charcoal/10 self-start sm:self-auto">
                User ID: #<?= (int) $userId ?>
            </span>
        </div>
    </div>

    <!-- Status Messages -->
    <?php if ($userEditSuccess !== ''): ?>
        <div class="mb-6 p-4 rounded-lg bg-green-50 border border-green-200 text-sm font-medium text-green-800">
            <?= e($userEditSuccess) ?>
        </div>
    <?php elseif ($userEditError !== ''): ?>
        <div class="mb-6 p-4 rounded-lg bg-red-50 border border-red-200 text-sm font-medium text-red-800">
            <?= e($userEditError) ?>
        </div>
    <?php elseif ($message === 'updated'): ?>
        <div class="mb-6 p-4 rounded-lg bg-green-50 border border-green-200 text-sm font-medium text-green-800">
            Account status updated successfully.
        </div>
    <?php elseif ($message === 'error'): ?>
        <div class="mb-6 p-4 rounded-lg bg-red-50 border border-red-200 text-sm font-medium text-red-800">
            Unable to update account status. Please try again.
        </div>
    <?php endif; ?>

    <!-- User Profile Header -->
    <div class="bg-white rounded-xl border border-charcoal/10 shadow-sm mb-8 p-6 flex flex-col md:flex-row items-center md:items-start justify-between gap-6">
        <div class="flex flex-col md:flex-row items-center md:items-start gap-6">
            <div class="flex-shrink-0 h-24 w-24 rounded-full bg-forest text-white flex items-center justify-center font-serif font-bold text-3xl shadow-sm">
                <?= e($initials) ?>
            </div>

            <div class="flex-grow text-center md:text-left">
                <div class="flex flex-col md:flex-row md:items-center md:gap-3 mb-2">
                    <h2 class="text-2xl font-serif font-bold text-charcoal">
                        <?= e($userName) ?>
                    </h2>

                    <span class="mt-2 md:mt-0 inline-flex items-center px-3 py-1 rounded-full text-xs font-medium border self-center md:self-auto <?= e($statusClass) ?>">
                        <?= e($statusText) ?>
                    </span>
                </div>

                <p class="text-charcoal-light font-medium mb-1">
                    <?= e($userEmail) ?>
                </p>

                <p class="text-sm text-charcoal-light">
                    Member since <?= e($registered) ?> &middot; <?= e($userLocation) ?>
                </p>
            </div>
        </div>

        <div class="flex items-center gap-3 self-center md:self-start">
            <button type="button"
                onclick="document.getElementById('editUserFormCard').classList.toggle('hidden')"
                class="px-4 py-2 bg-forest text-white hover:bg-forest-dark rounded-md text-sm font-medium transition-colors cursor-pointer">
                Edit User
            </button>
            <a href="mailto:<?= e($userEmail) ?>"
               class="px-4 py-2 bg-ivory text-forest border border-charcoal/15 hover:bg-forest hover:text-white rounded-md text-sm font-medium transition-colors">
                Email User
            </a>
        </div>
    </div>

    <!-- Edit User Data Form -->
    <div id="editUserFormCard" class="<?= $showEditForm ? '' : 'hidden' ?> bg-white rounded-xl border border-charcoal/10 shadow-sm p-6 mb-8">
        <div class="flex items-center justify-between mb-4 pb-3 border-b border-charcoal/10">
            <div>
                <h3 class="text-lg font-serif font-bold text-forest">Edit User Details</h3>
                <p class="text-xs text-charcoal-light mt-0.5">Update account and profile information for this user.</p>
            </div>
            <button type="button"
                onclick="document.getElementById('editUserFormCard').classList.add('hidden')"
                class="text-sm text-charcoal-light hover:text-charcoal cursor-pointer">
                Close
            </button>
        </div>

        <form method="POST" action="<?= e(baseUrl('admin/users/view.php?id=' . (int) $userId)) ?>" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label for="edit_name" class="block text-xs font-medium text-charcoal-light mb-1">Full Name *</label>
                <input type="text" name="name" id="edit_name" required maxlength="150"
                    value="<?= e((string) ($editFormValues['name'] ?? '')) ?>"
                    class="w-full px-3.5 py-2 border border-charcoal/20 rounded-md focus:outline-none focus:ring-1 focus:ring-forest text-sm">
            </div>

            <div>
                <label for="edit_email" class="block text-xs font-medium text-charcoal-light mb-1">Email Address *</label>
                <input type="email" name="email" id="edit_email" required maxlength="191"
                    value="<?= e((string) ($editFormValues['email'] ?? '')) ?>"
                    class="w-full px-3.5 py-2 border border-charcoal/20 rounded-md focus:outline-none focus:ring-1 focus:ring-forest text-sm">
            </div>

            <div>
                <label for="edit_phone" class="block text-xs font-medium text-charcoal-light mb-1">Phone</label>
                <input type="text" name="phone" id="edit_phone" maxlength="20"
                    value="<?= e((string) ($editFormValues['phone'] ?? '')) ?>"
                    placeholder="e.g. +91 9876543210"
                    class="w-full px-3.5 py-2 border border-charcoal/20 rounded-md focus:outline-none focus:ring-1 focus:ring-forest text-sm">
            </div>

            <div>
                <label for="edit_status" class="block text-xs font-medium text-charcoal-light mb-1">Account Status *</label>
                <select name="status" id="edit_status"
                    class="w-full px-3.5 py-2 border border-charcoal/20 rounded-md text-sm bg-white focus:outline-none focus:ring-1 focus:ring-forest">
                    <?php foreach (['active' => 'Active', 'inactive' => 'Inactive', 'pending' => 'Pending', 'suspended' => 'Suspended'] as $stKey => $stLabel): ?>
                        <option value="<?= e($stKey) ?>" <?= (($editFormValues['status'] ?? '') === $stKey) ? 'selected' : '' ?>>
                            <?= e($stLabel) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="edit_dob" class="block text-xs font-medium text-charcoal-light mb-1">Date of Birth</label>
                <input type="date" name="dob" id="edit_dob"
                    value="<?= e((string) ($editFormValues['dob'] ?? '')) ?>"
                    class="w-full px-3.5 py-2 border border-charcoal/20 rounded-md focus:outline-none focus:ring-1 focus:ring-forest text-sm">
            </div>

            <div>
                <label for="edit_city" class="block text-xs font-medium text-charcoal-light mb-1">City</label>
                <input type="text" name="city" id="edit_city" maxlength="100"
                    value="<?= e((string) ($editFormValues['city'] ?? '')) ?>"
                    placeholder="Enter city"
                    class="w-full px-3.5 py-2 border border-charcoal/20 rounded-md focus:outline-none focus:ring-1 focus:ring-forest text-sm">
            </div>

            <div>
                <label for="edit_state" class="block text-xs font-medium text-charcoal-light mb-1">State</label>
                <input type="text" name="state" id="edit_state" maxlength="100"
                    value="<?= e((string) ($editFormValues['state'] ?? '')) ?>"
                    placeholder="Enter state"
                    class="w-full px-3.5 py-2 border border-charcoal/20 rounded-md focus:outline-none focus:ring-1 focus:ring-forest text-sm">
            </div>

            <div>
                <label for="edit_new_password" class="block text-xs font-medium text-charcoal-light mb-1">New Password (Optional)</label>
                <input type="password" name="new_password" id="edit_new_password" autocomplete="new-password"
                    placeholder="Leave blank to keep current"
                    class="w-full px-3.5 py-2 border border-charcoal/20 rounded-md focus:outline-none focus:ring-1 focus:ring-forest text-sm">
            </div>

            <div class="md:col-span-2 lg:col-span-4 flex justify-end gap-2 pt-2">
                <button type="button"
                    onclick="document.getElementById('editUserFormCard').classList.add('hidden')"
                    class="px-4 py-2 bg-ivory-dark text-charcoal text-sm font-medium rounded-md hover:bg-gold/20 border border-charcoal/10 cursor-pointer">
                    Cancel
                </button>
                <button type="submit" name="update_user" value="1"
                    class="px-5 py-2 bg-forest text-white text-sm font-medium rounded-md hover:bg-forest-dark cursor-pointer">
                    Save Changes
                </button>
            </div>
        </form>
    </div>

    <!-- Personal Information and Karma Overview -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">

        <!-- Personal Information -->
        <div class="bg-white rounded-xl border border-charcoal/10 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-charcoal/10 bg-ivory/30">
                <h3 class="text-lg font-serif font-bold text-forest">
                    Personal Information
                </h3>
            </div>

            <div class="p-6">
                <dl class="space-y-4">

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-1">
                        <dt class="text-sm font-medium text-charcoal-light">
                            Full Name
                        </dt>
                        <dd class="text-sm font-medium text-charcoal sm:col-span-2">
                            <?= e($userName) ?>
                        </dd>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-1">
                        <dt class="text-sm font-medium text-charcoal-light">
                            Email
                        </dt>
                        <dd class="text-sm text-charcoal sm:col-span-2 break-words">
                            <a href="mailto:<?= e($userEmail) ?>"
                               class="text-forest hover:text-gold transition-colors">
                                <?= e($userEmail) ?>
                            </a>
                        </dd>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-1">
                        <dt class="text-sm font-medium text-charcoal-light">
                            Phone
                        </dt>
                        <dd class="text-sm text-charcoal sm:col-span-2">
                            <?= e($userPhone) ?>
                        </dd>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-1">
                        <dt class="text-sm font-medium text-charcoal-light">
                            Location
                        </dt>
                        <dd class="text-sm text-charcoal sm:col-span-2">
                            <?= e($userLocation) ?>
                        </dd>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-1">
                        <dt class="text-sm font-medium text-charcoal-light">
                            Date of Birth
                        </dt>
                        <dd class="text-sm text-charcoal sm:col-span-2">
                            <?= e($userDob) ?>
                        </dd>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-1">
                        <dt class="text-sm font-medium text-charcoal-light">
                            Member Since
                        </dt>
                        <dd class="text-sm text-charcoal sm:col-span-2">
                            <?= e($registered) ?>
                        </dd>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-1">
                        <dt class="text-sm font-medium text-charcoal-light">
                            Account Status
                        </dt>
                        <dd class="text-sm font-medium text-charcoal sm:col-span-2">
                            <?= e($statusText) ?>
                        </dd>
                    </div>

                </dl>
            </div>
        </div>

        <!-- Karma Overview -->
        <div class="bg-white rounded-xl border border-charcoal/10 shadow-sm overflow-hidden flex flex-col">
            <div class="px-6 py-4 border-b border-charcoal/10 bg-ivory/30">
                <h3 class="text-lg font-serif font-bold text-forest">
                    Karma Overview
                </h3>
            </div>

            <div class="p-6 flex-1 flex flex-col justify-between">
                <div class="flex items-center justify-between gap-4 mb-6">
                    <div>
                        <p class="text-sm font-medium text-charcoal-light">
                            Current Karma Balance
                        </p>
                        <p class="text-3xl font-bold text-forest mt-1">
                            <?= number_format($karmaPoints) ?>
                        </p>
                    </div>

                    <div class="text-right">
                        <p class="text-sm font-medium text-charcoal-light">
                            Leaderboard Rank
                        </p>
                        <p class="text-2xl font-bold text-gold mt-1">
                            <?= e($leaderboardRankDisplay) ?>
                        </p>
                        <?php if ($activeRankedUsers > 0 && $leaderboardRankDisplay !== 'Unranked'): ?>
                            <p class="text-xs text-charcoal-light mt-0.5">
                                of <?= number_format($activeRankedUsers) ?> active users
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-3 pt-4 border-t border-charcoal/10">
                    <div class="bg-ivory/50 rounded-lg p-3 text-center">
                        <p class="text-xs text-charcoal-light">Total Earned</p>
                        <p class="text-base font-bold text-forest mt-0.5">+<?= number_format($karmaEarned) ?></p>
                    </div>
                    <div class="bg-ivory/50 rounded-lg p-3 text-center">
                        <p class="text-xs text-charcoal-light">Reversed</p>
                        <p class="text-base font-bold text-red-600 mt-0.5">-<?= number_format($karmaReversed) ?></p>
                    </div>
                    <div class="bg-ivory/50 rounded-lg p-3 text-center">
                        <p class="text-xs text-charcoal-light">Transactions</p>
                        <p class="text-base font-bold text-charcoal mt-0.5"><?= number_format($karmaTxCount) ?></p>
                    </div>
                </div>

                <div class="pt-4 mt-4 border-t border-charcoal/10">
                    <p class="text-xs font-medium text-charcoal-light uppercase tracking-wider mb-2">
                        Notification Preferences
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <?php foreach ($notificationPrefs as $prefLabel => $prefEnabled): ?>
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium border <?= $prefEnabled ? 'bg-green-50 text-green-800 border-green-200' : 'bg-ivory text-charcoal-light border-charcoal/10' ?>">
                                <?= e($prefLabel) ?>: <?= $prefEnabled ? 'On' : 'Off' ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Contribution & Participation Statistics -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">

        <div class="bg-white rounded-xl border border-charcoal/10 shadow-sm p-5">
            <p class="text-sm font-medium text-charcoal-light">
                Total Contributions
            </p>
            <p class="text-2xl font-bold text-charcoal mt-1">
                <?= number_format($totalContributions) ?>
            </p>
            <p class="text-xs text-charcoal-light mt-1">
                <?= number_format($completedContributions) ?> completed &middot; <?= number_format($pendingContributions) ?> pending
            </p>
        </div>

        <div class="bg-white rounded-xl border border-charcoal/10 shadow-sm p-5">
            <p class="text-sm font-medium text-charcoal-light">
                Total Contributed
            </p>
            <p class="text-2xl font-bold text-forest mt-1">
                ₹<?= number_format($totalContributed, 2) ?>
            </p>
            <p class="text-xs text-charcoal-light mt-1">
                + <?= number_format($resourceContributionsCount) ?> resource <?= $resourceContributionsCount === 1 ? 'donation' : 'donations' ?>
            </p>
        </div>

        <div class="bg-white rounded-xl border border-charcoal/10 shadow-sm p-5">
            <p class="text-sm font-medium text-charcoal-light">
                Karma Points
            </p>
            <p class="text-2xl font-bold text-gold mt-1">
                <?= number_format($karmaPoints) ?>
            </p>
            <p class="text-xs text-charcoal-light mt-1">
                Rank: <?= e($leaderboardRankDisplay) ?>
            </p>
        </div>

        <div class="bg-white rounded-xl border border-charcoal/10 shadow-sm p-5">
            <p class="text-sm font-medium text-charcoal-light">
                Events &amp; Volunteering
            </p>
            <p class="text-2xl font-bold text-charcoal mt-1">
                <?= number_format($eventsJoined) ?>
            </p>
            <p class="text-xs text-charcoal-light mt-1">
                <?= number_format($totalTicketsBooked) ?> tickets &middot; <?= number_format($volunteerHoursTotal, 1) ?> volunteer hrs (<?= number_format($volunteerCompletedCount) ?>)
            </p>
        </div>
    </div>

    <!-- Contributions and Activities -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">

        <!-- Recent Contributions -->
        <div class="bg-white rounded-xl border border-charcoal/10 shadow-sm overflow-hidden lg:col-span-2">
            <div class="px-6 py-4 border-b border-charcoal/10 bg-ivory/30 flex items-center justify-between">
                <h3 class="text-lg font-serif font-bold text-forest">
                    Recent Contributions
                </h3>
                <span class="text-xs font-medium text-charcoal-light">
                    Showing latest <?= count($contributions) ?>
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-ivory/10 text-charcoal-light text-sm border-b border-charcoal/10">
                            <th class="px-6 py-3 font-medium">Cause / NGO</th>
                            <th class="px-6 py-3 font-medium">Type</th>
                            <th class="px-6 py-3 font-medium">Amount / Items</th>
                            <th class="px-6 py-3 font-medium">Date</th>
                            <th class="px-6 py-3 font-medium">Status</th>
                            <th class="px-6 py-3 font-medium text-right">Action</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-charcoal/5">
                        <?php if (empty($contributions)): ?>
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center">
                                    <p class="text-sm font-medium text-charcoal">
                                        No contribution records available.
                                    </p>
                                    <p class="text-xs text-charcoal-light mt-1">
                                        This user has not submitted any contributions yet.
                                    </p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($contributions as $contrib): ?>
                                <?php
                                $cStatus = $contrib['status'];
                                $cBadge = 'bg-ivory text-charcoal border-charcoal/20';
                                if ($cStatus === 'completed') {
                                    $cBadge = 'bg-green-100 text-green-800 border-green-200';
                                } elseif ($cStatus === 'received') {
                                    $cBadge = 'bg-blue-100 text-blue-800 border-blue-200';
                                } elseif ($cStatus === 'pending') {
                                    $cBadge = 'bg-yellow-100 text-yellow-800 border-yellow-200';
                                } elseif ($cStatus === 'cancelled' || $cStatus === 'failed') {
                                    $cBadge = 'bg-red-100 text-red-800 border-red-200';
                                }
                                ?>
                                <tr class="hover:bg-ivory/30 transition-colors">
                                    <td class="px-6 py-4 text-sm font-medium text-charcoal">
                                        <div><?= e($contrib['cause']) ?></div>
                                        <?php if ($contrib['reference'] !== ''): ?>
                                            <div class="text-xs text-charcoal-light mt-0.5">
                                                Ref: <?= e($contrib['reference']) ?>
                                                <?php if ($contrib['is_anonymous']): ?>
                                                    &middot; Anonymous
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-charcoal-light">
                                        <?= e($contrib['type']) ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm font-medium text-forest">
                                        <?= e($contrib['amount']) ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-charcoal-light whitespace-nowrap">
                                        <?= e($contrib['date']) ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border <?= e($cBadge) ?>">
                                            <?= e(ucfirst($cStatus)) ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-right whitespace-nowrap">
                                        <a href="<?= e(baseUrl('admin/contributions/view.php?id=' . (int) $contrib['id'])) ?>"
                                           class="text-forest hover:text-gold font-medium transition-colors">
                                            View
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Activity Timeline -->
        <div class="bg-white rounded-xl border border-charcoal/10 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-charcoal/10 bg-ivory/30">
                <h3 class="text-lg font-serif font-bold text-forest">
                    Recent Activity
                </h3>
            </div>

            <div class="p-6">
                <?php if (empty($activities)): ?>
                    <p class="text-sm text-charcoal-light">
                        No recent activity records available for this user.
                    </p>
                <?php else: ?>
                    <div class="flex flex-col">
                        <?php foreach ($activities as $index => $activity): ?>
                            <?php
                            $dotClass = 'bg-gold';
                            if (($activity['tone'] ?? '') === 'karma') {
                                $dotClass = 'bg-forest';
                            } elseif (($activity['tone'] ?? '') === 'warning') {
                                $dotClass = 'bg-red-500';
                            }
                            ?>
                            <div class="relative flex gap-4 <?= $index < count($activities) - 1 ? 'pb-6' : '' ?>">
                                <div class="relative flex flex-col items-center w-3 min-w-[0.75rem]">
                                    <div class="w-2 h-2 rounded-full <?= e($dotClass) ?> relative z-10 mt-1.5"></div>
                                    <?php if ($index < count($activities) - 1): ?>
                                        <div class="absolute top-3 -bottom-6 w-px bg-gold/30"></div>
                                    <?php endif; ?>
                                </div>

                                <div class="flex-1 min-w-0">
                                    <p class="text-xs font-medium text-charcoal-light mb-1">
                                        <?= e($activity['date']) ?>
                                    </p>
                                    <p class="text-sm text-charcoal leading-snug break-words">
                                        <?= e($activity['description']) ?>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Event Bookings and Volunteer Activities -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">

        <!-- Event Bookings -->
        <div class="bg-white rounded-xl border border-charcoal/10 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-charcoal/10 bg-ivory/30 flex items-center justify-between">
                <h3 class="text-lg font-serif font-bold text-forest">
                    Event Bookings
                </h3>
                <span class="text-xs font-medium text-charcoal-light">
                    <?= number_format($totalBookingsCount) ?> active bookings
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-ivory/10 text-charcoal-light text-sm border-b border-charcoal/10">
                            <th class="px-6 py-3 font-medium">Event</th>
                            <th class="px-6 py-3 font-medium">Tickets</th>
                            <th class="px-6 py-3 font-medium">Total</th>
                            <th class="px-6 py-3 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-charcoal/5">
                        <?php if (empty($eventBookings)): ?>
                            <tr>
                                <td colspan="4" class="px-6 py-8 text-center text-sm text-charcoal-light">
                                    No event bookings recorded yet.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($eventBookings as $booking): ?>
                                <?php
                                $bStatus = $booking['status'];
                                $bBadge = 'bg-ivory text-charcoal border-charcoal/20';
                                if ($bStatus === 'attended') {
                                    $bBadge = 'bg-green-100 text-green-800 border-green-200';
                                } elseif ($bStatus === 'confirmed') {
                                    $bBadge = 'bg-blue-100 text-blue-800 border-blue-200';
                                } elseif ($bStatus === 'cancelled') {
                                    $bBadge = 'bg-red-100 text-red-800 border-red-200';
                                }
                                ?>
                                <tr class="hover:bg-ivory/30 transition-colors">
                                    <td class="px-6 py-4 text-sm">
                                        <a href="<?= e(baseUrl('admin/events/view.php?id=' . (int) $booking['event_id'])) ?>"
                                           class="font-medium text-forest hover:text-gold transition-colors">
                                            <?= e($booking['event_title']) ?>
                                        </a>
                                        <div class="text-xs text-charcoal-light mt-0.5">
                                            <?= e($booking['event_date']) ?> &middot; Ref: <?= e($booking['reference']) ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-charcoal">
                                        <?= (int) $booking['quantity'] ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm font-medium text-forest whitespace-nowrap">
                                        <?= $booking['total_amount'] > 0 ? '₹' . number_format($booking['total_amount'], 2) : 'Free' ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border <?= e($bBadge) ?>">
                                            <?= e(ucfirst($bStatus)) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Volunteer Activities -->
        <div class="bg-white rounded-xl border border-charcoal/10 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-charcoal/10 bg-ivory/30 flex items-center justify-between">
                <h3 class="text-lg font-serif font-bold text-forest">
                    Volunteer Activities
                </h3>
                <span class="text-xs font-medium text-charcoal-light">
                    <?= number_format($volunteerHoursTotal, 1) ?> hrs completed
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-ivory/10 text-charcoal-light text-sm border-b border-charcoal/10">
                            <th class="px-6 py-3 font-medium">Activity / Role</th>
                            <th class="px-6 py-3 font-medium">Hours</th>
                            <th class="px-6 py-3 font-medium">Karma</th>
                            <th class="px-6 py-3 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-charcoal/5">
                        <?php if (empty($volunteerActivities)): ?>
                            <tr>
                                <td colspan="4" class="px-6 py-8 text-center text-sm text-charcoal-light">
                                    No volunteer activities recorded yet.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($volunteerActivities as $vol): ?>
                                <?php
                                $vStatus = $vol['status'];
                                $vBadge = 'bg-ivory text-charcoal border-charcoal/20';
                                if ($vStatus === 'completed') {
                                    $vBadge = 'bg-green-100 text-green-800 border-green-200';
                                } elseif ($vStatus === 'registered') {
                                    $vBadge = 'bg-yellow-100 text-yellow-800 border-yellow-200';
                                } elseif ($vStatus === 'cancelled') {
                                    $vBadge = 'bg-red-100 text-red-800 border-red-200';
                                }
                                ?>
                                <tr class="hover:bg-ivory/30 transition-colors">
                                    <td class="px-6 py-4 text-sm">
                                        <?php if (!empty($vol['event_id'])): ?>
                                            <a href="<?= e(baseUrl('admin/events/view.php?id=' . (int) $vol['event_id'])) ?>"
                                               class="font-medium text-forest hover:text-gold transition-colors">
                                                <?= e($vol['title']) ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="font-medium text-charcoal"><?= e($vol['title']) ?></span>
                                        <?php endif; ?>
                                        <div class="text-xs text-charcoal-light mt-0.5">
                                            <?= e($vol['role']) ?> &middot; <?= e($vol['date']) ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-charcoal whitespace-nowrap">
                                        <?= number_format($vol['hours'], 1) ?>h
                                    </td>
                                    <td class="px-6 py-4 text-sm font-medium text-gold whitespace-nowrap">
                                        <?= $vol['karma'] > 0 ? '+' . number_format($vol['karma']) : '0' ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border <?= e($vBadge) ?>">
                                            <?= e(ucfirst($vStatus)) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- Account Status and Admin Actions -->
    <div class="bg-white rounded-xl border border-charcoal/10 shadow-sm p-6 flex flex-col md:flex-row md:items-center justify-between gap-5">

        <div class="max-w-2xl">
            <h3 class="text-lg font-serif font-bold text-forest mb-2">
                Account Status
            </h3>

            <p class="text-sm text-charcoal leading-relaxed">
                Administrators can suspend or activate user accounts here.
                Suspending a user prevents them from logging in or continuing active sessions across the platform.
            </p>
        </div>

        <form method="POST" action="<?= e(baseUrl('admin/users/view.php?id=' . $userId)) ?>"
              class="flex-shrink-0 flex flex-wrap gap-3">
            <?php if ($userStatus === 'active'): ?>
                <input type="hidden" name="new_status" value="suspended">

                <button type="submit" name="update_status"
                        onclick="return confirm('Are you sure you want to suspend this user account?');"
                        class="px-6 py-2.5 bg-white border border-red-200 text-red-600 hover:bg-red-50 hover:border-red-300 font-medium rounded-md transition-colors shadow-sm text-sm cursor-pointer">
                    Suspend User
                </button>
            <?php else: ?>
                <input type="hidden" name="new_status" value="active">

                <button type="submit" name="update_status"
                        onclick="return confirm('Activate this user account?');"
                        class="px-6 py-2.5 bg-white border border-green-200 text-green-700 hover:bg-green-50 hover:border-green-300 font-medium rounded-md transition-colors shadow-sm text-sm cursor-pointer">
                    Activate User
                </button>
            <?php endif; ?>

        </form>
    </div>

</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../includes/layouts/admin.php';
?>
