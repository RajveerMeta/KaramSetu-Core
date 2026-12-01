<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
require_once __DIR__ . '/../Database/db_config.php';

$pageTitle = 'Site Settings';
$successMsg = '';
$errorMsg = '';

$settingGroups = [
    'General' => [
        'site_logo' => ['label' => 'Site Logo URL / Path', 'type' => 'text'],
    ],
    'Home Page' => [
        'home_hero_title' => ['label' => 'Hero Title', 'type' => 'text'],
        'home_hero_accent' => ['label' => 'Hero Accent Text', 'type' => 'text'],
        'home_hero_subtitle' => ['label' => 'Hero Subtitle', 'type' => 'textarea'],
        'home_hero_image' => ['label' => 'Hero Image URL', 'type' => 'text'],
    ],
    'About Page' => [
        'about_hero_badge' => ['label' => 'Hero Badge', 'type' => 'text'],
        'about_hero_title' => ['label' => 'Hero Title', 'type' => 'text'],
        'about_hero_subtitle' => ['label' => 'Hero Subtitle', 'type' => 'textarea'],
        'about_hero_quote' => ['label' => 'Hero Quote', 'type' => 'text'],
        'about_hero_image' => ['label' => 'Hero Image URL', 'type' => 'text'],
        'about_story_badge' => ['label' => 'Story Badge', 'type' => 'text'],
        'about_story_title' => ['label' => 'Story Title', 'type' => 'text'],
        'about_story_subtitle' => ['label' => 'Story Subtitle', 'type' => 'text'],
        'about_story_p1' => ['label' => 'Story Paragraph 1', 'type' => 'textarea'],
        'about_story_p2' => ['label' => 'Story Paragraph 2', 'type' => 'textarea'],
        'about_story_image' => ['label' => 'Story Image URL', 'type' => 'text'],
    ],
    'Contact Page' => [
        'contact_email' => ['label' => 'Support Email', 'type' => 'text'],
        'contact_email_note' => ['label' => 'Email Note', 'type' => 'text'],
        'contact_phone' => ['label' => 'Phone Number', 'type' => 'text'],
        'contact_hours' => ['label' => 'Office Hours', 'type' => 'text'],
        'contact_address' => ['label' => 'Office Address', 'type' => 'textarea'],
    ],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    $upsertStmt = mysqli_prepare(
        $con,
        "INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
    );
    if ($upsertStmt) {
        foreach ($settingGroups as $fields) {
            foreach ($fields as $key => $meta) {
                $val = trim((string)($_POST['settings'][$key] ?? ''));
                mysqli_stmt_bind_param($upsertStmt, "ss", $key, $val);
                mysqli_stmt_execute($upsertStmt);
            }
        }
        mysqli_stmt_close($upsertStmt);
        $successMsg = 'Site settings updated successfully.';
    } else {
        $errorMsg = 'Failed to save settings. Please try again.';
    }
}

$currentSettings = [];
$res = mysqli_query($con, "SELECT setting_key, setting_value FROM site_settings");
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $currentSettings[$row['setting_key']] = $row['setting_value'];
    }
    mysqli_free_result($res);
}

ob_start();
?>

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
        <div>
            <h1 class="text-3xl font-serif font-bold text-forest">Site Settings</h1>
            <p class="text-sm text-charcoal-light mt-1">Manage dynamic content, images, and contact details across KarmaSetu.</p>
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

    <form method="POST" class="space-y-8">
        <?php foreach ($settingGroups as $groupTitle => $fields): ?>
            <div class="bg-white rounded-xl border border-charcoal/10 shadow-sm p-6 sm:p-8">
                <h2 class="text-lg font-serif font-bold text-forest mb-5 pb-3 border-b border-charcoal/10">
                    <?= htmlspecialchars($groupTitle) ?>
                </h2>
                <div class="grid grid-cols-1 gap-5">
                    <?php foreach ($fields as $key => $meta): ?>
                        <div>
                            <label for="setting_<?= htmlspecialchars($key) ?>" class="block text-xs font-bold uppercase tracking-wider text-charcoal-light mb-2">
                                <?= htmlspecialchars($meta['label']) ?>
                            </label>
                            <?php if ($meta['type'] === 'textarea'): ?>
                                <textarea
                                    id="setting_<?= htmlspecialchars($key) ?>"
                                    name="settings[<?= htmlspecialchars($key) ?>]"
                                    rows="3"
                                    class="w-full px-4 py-2.5 rounded-lg border border-charcoal/15 text-sm text-charcoal focus:outline-none focus:border-forest"
                                ><?= htmlspecialchars($currentSettings[$key] ?? '') ?></textarea>
                            <?php else: ?>
                                <input
                                    type="text"
                                    id="setting_<?= htmlspecialchars($key) ?>"
                                    name="settings[<?= htmlspecialchars($key) ?>]"
                                    value="<?= htmlspecialchars($currentSettings[$key] ?? '') ?>"
                                    class="w-full px-4 py-2.5 rounded-lg border border-charcoal/15 text-sm text-charcoal focus:outline-none focus:border-forest"
                                >
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>

        <div class="flex justify-end">
            <button
                type="submit"
                name="save_settings"
                value="1"
                class="bg-forest hover:bg-forest-dark text-ivory font-medium text-sm px-8 py-3 rounded-full shadow-sm transition-colors cursor-pointer"
            >
                Save Site Settings
            </button>
        </div>
    </form>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../includes/layouts/admin.php';
