<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
require_once __DIR__ . '/../Database/db_config.php';

$pageTitle = 'Contact Messages';
$successMsg = '';
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['message_id'])) {
    $msgId = (int)$_POST['message_id'];
    $action = (string)$_POST['action'];

    if ($msgId > 0) {
        if ($action === 'mark_read' || $action === 'mark_replied') {
            $newStatus = $action === 'mark_replied' ? 'replied' : 'read';
            $stmt = mysqli_prepare($con, "UPDATE contact_messages SET status = ? WHERE id = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "si", $newStatus, $msgId);
                if (mysqli_stmt_execute($stmt)) {
                    $successMsg = "Message #{$msgId} marked as " . ucfirst($newStatus) . ".";
                } else {
                    $errorMsg = "Failed to update message status.";
                }
                mysqli_stmt_close($stmt);
            }
        } elseif ($action === 'delete') {
            $stmt = mysqli_prepare($con, "DELETE FROM contact_messages WHERE id = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "i", $msgId);
                if (mysqli_stmt_execute($stmt)) {
                    $successMsg = "Message #{$msgId} deleted.";
                } else {
                    $errorMsg = "Failed to delete message.";
                }
                mysqli_stmt_close($stmt);
            }
        }
    }
}

$filterStatus = $_GET['status'] ?? 'all';
$allowedFilters = ['all', 'new', 'read', 'replied'];
if (!in_array($filterStatus, $allowedFilters, true)) {
    $filterStatus = 'all';
}

$messages = [];
if ($filterStatus === 'all') {
    $res = mysqli_query($con, "SELECT * FROM contact_messages ORDER BY created_at DESC, id DESC");
} else {
    $stmt = mysqli_prepare($con, "SELECT * FROM contact_messages WHERE status = ? ORDER BY created_at DESC, id DESC");
    mysqli_stmt_bind_param($stmt, "s", $filterStatus);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
}

if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $messages[] = $row;
    }
    mysqli_free_result($res);
}

ob_start();
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
        <div>
            <h1 class="text-3xl font-serif font-bold text-forest">Contact Messages</h1>
            <p class="text-sm text-charcoal-light mt-1">Review and manage inquiries submitted through the Contact Us page.</p>
        </div>
        <a href="<?= baseUrl('admin/dashboard.php') ?>" class="inline-flex items-center px-4 py-2 rounded-lg border border-charcoal/15 text-sm font-medium text-charcoal hover:bg-ivory transition-colors">
            ← Back to Dashboard
        </a>
    </div>

    <?php if ($successMsg !== ''): ?>
        <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm">
            <?= htmlspecialchars($successMsg) ?>
        </div>
    <?php endif; ?>

    <?php if ($errorMsg !== ''): ?>
        <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm">
            <?= htmlspecialchars($errorMsg) ?>
        </div>
    <?php endif; ?>

    <!-- Filter Tabs -->
    <div class="flex flex-wrap gap-2 mb-6">
        <?php foreach ($allowedFilters as $st): ?>
            <a href="<?= baseUrl('admin/contact-messages.php?status=' . urlencode($st)) ?>"
               class="px-4 py-2 rounded-full text-xs font-bold uppercase tracking-wider transition-colors <?= $filterStatus === $st ? 'bg-forest text-ivory' : 'bg-white border border-charcoal/15 text-charcoal hover:bg-ivory' ?>">
                <?= htmlspecialchars(ucfirst($st)) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="bg-white rounded-xl border border-charcoal/10 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-ivory/50 text-charcoal-light text-xs uppercase tracking-wider">
                        <th class="px-6 py-3 font-semibold">Sender</th>
                        <th class="px-6 py-3 font-semibold">Category & Subject</th>
                        <th class="px-6 py-3 font-semibold">Message</th>
                        <th class="px-6 py-3 font-semibold">Date</th>
                        <th class="px-6 py-3 font-semibold">Status</th>
                        <th class="px-6 py-3 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-charcoal/5">
                    <?php if (!empty($messages)): ?>
                        <?php foreach ($messages as $msg):
                            $st = strtolower((string)($msg['status'] ?? 'new'));
                            $badgeClass = match ($st) {
                                'replied' => 'bg-emerald-100 text-emerald-800',
                                'read' => 'bg-blue-100 text-blue-800',
                                default => 'bg-amber-100 text-amber-800',
                            };
                        ?>
                            <tr class="hover:bg-ivory/20 transition-colors align-top">
                                <td class="px-6 py-4 text-sm">
                                    <div class="font-semibold text-charcoal"><?= htmlspecialchars($msg['name']) ?></div>
                                    <div class="text-xs text-charcoal-light"><?= htmlspecialchars($msg['email']) ?></div>
                                    <?php if (!empty($msg['phone'])): ?>
                                        <div class="text-xs text-charcoal-light"><?= htmlspecialchars($msg['phone']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    <span class="inline-block text-[11px] font-bold uppercase tracking-wider text-gold mb-1">
                                        <?= htmlspecialchars(str_replace('_', ' ', $msg['category'])) ?>
                                    </span>
                                    <div class="font-medium text-charcoal"><?= htmlspecialchars($msg['subject']) ?></div>
                                </td>
                                <td class="px-6 py-4 text-sm text-charcoal-light max-w-md">
                                    <?= nl2br(htmlspecialchars($msg['message'])) ?>
                                </td>
                                <td class="px-6 py-4 text-xs text-charcoal-light whitespace-nowrap">
                                    <?= !empty($msg['created_at']) ? date('d M Y, h:i A', strtotime($msg['created_at'])) : '—' ?>
                                </td>
                                <td class="px-6 py-4 text-sm whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?= $badgeClass ?>">
                                        <?= htmlspecialchars(ucfirst($st)) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <?php if ($st === 'new'): ?>
                                            <form method="POST" class="inline">
                                                <input type="hidden" name="message_id" value="<?= (int)$msg['id'] ?>">
                                                <button type="submit" name="action" value="mark_read" class="text-xs px-2.5 py-1 rounded bg-blue-50 text-blue-700 hover:bg-blue-100 cursor-pointer">
                                                    Mark Read
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($st !== 'replied'): ?>
                                            <form method="POST" class="inline">
                                                <input type="hidden" name="message_id" value="<?= (int)$msg['id'] ?>">
                                                <button type="submit" name="action" value="mark_replied" class="text-xs px-2.5 py-1 rounded bg-emerald-50 text-emerald-700 hover:bg-emerald-100 cursor-pointer">
                                                    Mark Replied
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <form method="POST" class="inline" onsubmit="return confirm('Delete this message?');">
                                            <input type="hidden" name="message_id" value="<?= (int)$msg['id'] ?>">
                                            <button type="submit" name="action" value="delete" class="text-xs px-2.5 py-1 rounded bg-red-50 text-red-700 hover:bg-red-100 cursor-pointer">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-sm text-charcoal-light">
                                No contact messages found.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../includes/layouts/admin.php';
