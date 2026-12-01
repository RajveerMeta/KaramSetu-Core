<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
require_once __DIR__ . '/../Database/db_config.php';

$pageTitle = 'Stories Manager';
$successMsg = '';
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_story'])) {
        $quote = trim((string)($_POST['quote'] ?? ''));
        $authorName = trim((string)($_POST['author_name'] ?? ''));
        $authorRole = trim((string)($_POST['author_role'] ?? 'KarmaSetu Contributor'));
        $contributorShort = trim((string)($_POST['contributor_short'] ?? ''));
        $ngoName = trim((string)($_POST['ngo_name'] ?? ''));
        $communityName = trim((string)($_POST['community_name'] ?? ''));
        $imageUrl = trim((string)($_POST['image_url'] ?? ''));
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($quote === '' || $authorName === '' || $contributorShort === '' || $ngoName === '' || $communityName === '' || $imageUrl === '') {
            $errorMsg = 'Please fill in all required fields.';
        } else {
            $stmt = mysqli_prepare(
                $con,
                "INSERT INTO stories (quote, author_name, author_role, contributor_short, ngo_name, community_name, image_url, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "sssssssi", $quote, $authorName, $authorRole, $contributorShort, $ngoName, $communityName, $imageUrl, $isActive);
                if (mysqli_stmt_execute($stmt)) {
                    $successMsg = 'Story added successfully.';
                } else {
                    $errorMsg = 'Failed to add story.';
                }
                mysqli_stmt_close($stmt);
            }
        }
    } elseif (isset($_POST['action'], $_POST['story_id'])) {
        $storyId = (int)$_POST['story_id'];
        $action = (string)$_POST['action'];
        if ($storyId > 0) {
            if ($action === 'toggle') {
                $stmt = mysqli_prepare($con, "UPDATE stories SET is_active = 1 - is_active WHERE id = ?");
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, "i", $storyId);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                    $successMsg = "Story #{$storyId} visibility updated.";
                }
            } elseif ($action === 'delete') {
                $stmt = mysqli_prepare($con, "DELETE FROM stories WHERE id = ?");
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, "i", $storyId);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                    $successMsg = "Story #{$storyId} deleted.";
                }
            }
        }
    }
}

$stories = [];
$res = mysqli_query($con, "SELECT * FROM stories ORDER BY id DESC");
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $stories[] = $row;
    }
    mysqli_free_result($res);
}

ob_start();
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
        <div>
            <h1 class="text-3xl font-serif font-bold text-forest">Stories Manager</h1>
            <p class="text-sm text-charcoal-light mt-1">Manage community impact stories displayed on the Home page.</p>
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

    <!-- Add Story Form -->
    <div class="bg-white rounded-xl border border-charcoal/10 shadow-sm p-6 sm:p-8 mb-8">
        <h2 class="text-lg font-serif font-bold text-forest mb-4">Add New Story</h2>
        <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div class="md:col-span-2">
                <label class="block text-xs font-bold uppercase tracking-wider text-charcoal-light mb-1.5">Quote *</label>
                <textarea name="quote" rows="3" required placeholder="Share the impact story quote..." class="w-full px-4 py-2.5 rounded-lg border border-charcoal/15 text-sm text-charcoal focus:outline-none focus:border-forest"></textarea>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-charcoal-light mb-1.5">Author Name *</label>
                <input type="text" name="author_name" required placeholder="e.g., Priya Sharma" class="w-full px-4 py-2.5 rounded-lg border border-charcoal/15 text-sm text-charcoal focus:outline-none focus:border-forest">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-charcoal-light mb-1.5">Author Role</label>
                <input type="text" name="author_role" value="KarmaSetu Contributor" class="w-full px-4 py-2.5 rounded-lg border border-charcoal/15 text-sm text-charcoal focus:outline-none focus:border-forest">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-charcoal-light mb-1.5">Contributor Short Name *</label>
                <input type="text" name="contributor_short" required placeholder="e.g., Priya" class="w-full px-4 py-2.5 rounded-lg border border-charcoal/15 text-sm text-charcoal focus:outline-none focus:border-forest">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-charcoal-light mb-1.5">NGO Name *</label>
                <input type="text" name="ngo_name" required placeholder="e.g., Warmth India" class="w-full px-4 py-2.5 rounded-lg border border-charcoal/15 text-sm text-charcoal focus:outline-none focus:border-forest">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-charcoal-light mb-1.5">Community / Location *</label>
                <input type="text" name="community_name" required placeholder="e.g., Himachal" class="w-full px-4 py-2.5 rounded-lg border border-charcoal/15 text-sm text-charcoal focus:outline-none focus:border-forest">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-charcoal-light mb-1.5">Image URL *</label>
                <input type="text" name="image_url" required placeholder="https://..." class="w-full px-4 py-2.5 rounded-lg border border-charcoal/15 text-sm text-charcoal focus:outline-none focus:border-forest">
            </div>
            <div class="md:col-span-2 flex items-center justify-between pt-2">
                <label class="inline-flex items-center gap-2 text-sm text-charcoal cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" checked class="rounded border-charcoal/30 text-forest focus:ring-forest">
                    Active (visible on Home page)
                </label>
                <button type="submit" name="add_story" value="1" class="bg-forest hover:bg-forest-dark text-ivory font-medium text-sm px-6 py-2.5 rounded-full transition-colors cursor-pointer">
                    Add Story
                </button>
            </div>
        </form>
    </div>

    <!-- Existing Stories -->
    <div class="bg-white rounded-xl border border-charcoal/10 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-ivory/50 text-charcoal-light text-xs uppercase tracking-wider">
                        <th class="px-6 py-3 font-semibold">Author</th>
                        <th class="px-6 py-3 font-semibold">Journey</th>
                        <th class="px-6 py-3 font-semibold">Quote</th>
                        <th class="px-6 py-3 font-semibold">Status</th>
                        <th class="px-6 py-3 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-charcoal/5">
                    <?php if (!empty($stories)): ?>
                        <?php foreach ($stories as $st): ?>
                            <tr class="hover:bg-ivory/20 transition-colors align-top">
                                <td class="px-6 py-4 text-sm">
                                    <div class="font-semibold text-charcoal"><?= htmlspecialchars($st['author_name']) ?></div>
                                    <div class="text-xs text-charcoal-light"><?= htmlspecialchars($st['author_role']) ?></div>
                                </td>
                                <td class="px-6 py-4 text-xs text-charcoal-light whitespace-nowrap">
                                    <?= htmlspecialchars($st['contributor_short']) ?> → <?= htmlspecialchars($st['ngo_name']) ?> → <?= htmlspecialchars($st['community_name']) ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-charcoal-light max-w-md">
                                    "<?= htmlspecialchars($st['quote']) ?>"
                                </td>
                                <td class="px-6 py-4 text-sm whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?= !empty($st['is_active']) ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-700' ?>">
                                        <?= !empty($st['is_active']) ? 'Active' : 'Hidden' ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <form method="POST" class="inline">
                                            <input type="hidden" name="story_id" value="<?= (int)$st['id'] ?>">
                                            <button type="submit" name="action" value="toggle" class="text-xs px-2.5 py-1 rounded bg-ivory text-forest hover:bg-gold/20 cursor-pointer">
                                                <?= !empty($st['is_active']) ? 'Hide' : 'Show' ?>
                                            </button>
                                        </form>
                                        <form method="POST" class="inline" onsubmit="return confirm('Delete this story?');">
                                            <input type="hidden" name="story_id" value="<?= (int)$st['id'] ?>">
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
                            <td colspan="5" class="px-6 py-10 text-center text-sm text-charcoal-light">No stories found.</td>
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
