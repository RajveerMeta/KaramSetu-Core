<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
require_once __DIR__ . '/../Database/db_config.php';

$pageTitle = 'Site Settings';
$successMsg = '';
$errorMsg = '';

$settingGroups = [
    'General' => [
        'site_logo' => ['label' => 'Site Logo', 'type' => 'image'],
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

function handleSiteLogoUpload(array $file, string $uploadDir, string &$errorMsg): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $errorMsg = 'Failed to upload logo image. Please try again.';
        return null;
    }

    $size = (int)($file['size'] ?? 0);
    if ($size <= 0 || $size > 2 * 1024 * 1024) {
        $errorMsg = 'Logo image must be 2 MB or smaller.';
        return null;
    }

    $extension = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
    $allowedMimeTypes = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
    ];

    if (!isset($allowedMimeTypes[$extension])) {
        $errorMsg = 'Only PNG, JPG, JPEG, and WEBP logo images are allowed.';
        return null;
    }

    $tmpName = (string)($file['tmp_name'] ?? '');
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = $finfo ? finfo_file($finfo, $tmpName) : false;
    if ($finfo) {
        finfo_close($finfo);
    }

    if ($mimeType !== $allowedMimeTypes[$extension] || @getimagesize($tmpName) === false) {
        $errorMsg = 'Uploaded file is not a valid PNG, JPG, JPEG, or WEBP image.';
        return null;
    }

    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        $errorMsg = 'Upload directory is unavailable.';
        return null;
    }

    $originalBase = basename((string)($file['name'] ?? ''));
    $rawName = (string)pathinfo($originalBase, PATHINFO_FILENAME);
    $safeName = trim((string)preg_replace('/[^A-Za-z0-9._-]/', '_', $rawName), '.');
    if ($safeName === '') {
        $safeName = 'logo';
    }

    $targetFileName = $safeName . '.' . $extension;
    $destination = rtrim($uploadDir, '/\\') . DIRECTORY_SEPARATOR . $targetFileName;

    if (!move_uploaded_file($tmpName, $destination)) {
        $errorMsg = 'Unable to save uploaded logo image.';
        return null;
    }

    return baseUrl('uploads/' . rawurlencode($targetFileName));
}

$currentSettings = [];
$res = mysqli_query($con, "SELECT setting_key, setting_value FROM site_settings");
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $currentSettings[$row['setting_key']] = $row['setting_value'];
    }
    mysqli_free_result($res);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    $uploadDir = __DIR__ . '/../uploads/';
    $uploadedLogoUrl = null;

    if (isset($_FILES['site_logo_file']) && ($_FILES['site_logo_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $uploadedLogoUrl = handleSiteLogoUpload($_FILES['site_logo_file'], $uploadDir, $errorMsg);
    }

    if ($errorMsg === '') {
        $upsertStmt = mysqli_prepare(
            $con,
            "INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
        );
        if ($upsertStmt) {
            $newSettings = [];
            $allSaved = true;

            foreach ($settingGroups as $fields) {
                foreach ($fields as $key => $meta) {
                    $val = trim((string)($_POST['settings'][$key] ?? ''));
                    if ($key === 'site_logo' && $uploadedLogoUrl !== null) {
                        $val = $uploadedLogoUrl;
                    }
                    mysqli_stmt_bind_param($upsertStmt, "ss", $key, $val);
                    if (!mysqli_stmt_execute($upsertStmt)) {
                        $allSaved = false;
                        break 2;
                    }
                    $newSettings[$key] = $val;
                }
            }
            mysqli_stmt_close($upsertStmt);

            if ($allSaved) {
                $currentSettings = array_merge($currentSettings, $newSettings);
                $successMsg = 'Site settings updated successfully.';
            } else {
                $errorMsg = 'Failed to save settings. Please try again.';
            }
        } else {
            $errorMsg = 'Failed to save settings. Please try again.';
        }
    }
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

    <form method="POST" enctype="multipart/form-data" class="space-y-8">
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
                            <?php elseif ($meta['type'] === 'image'): ?>
                                <?php $logoVal = (string)($currentSettings[$key] ?? ''); ?>
                                <div class="space-y-3">
                                    <div class="flex flex-col sm:flex-row sm:items-center gap-4 p-4 rounded-lg border border-charcoal/10 bg-ivory/40">
                                        <div class="h-16 w-32 flex items-center justify-center bg-white rounded-lg border border-charcoal/10 p-2 overflow-hidden flex-shrink-0">
                                            <img
                                                id="siteLogoPreview"
                                                src="<?= htmlspecialchars($logoVal !== '' ? $logoVal : getSiteLogo()) ?>"
                                                alt="Site Logo Preview"
                                                class="max-h-12 w-auto object-contain"
                                            >
                                        </div>
                                        <div class="flex-1 space-y-1.5">
                                            <input
                                                type="file"
                                                id="site_logo_file"
                                                name="site_logo_file"
                                                accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp"
                                                class="block w-full text-sm text-charcoal file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-forest file:text-ivory hover:file:bg-forest-dark file:cursor-pointer cursor-pointer"
                                            >
                                            <p class="text-xs text-charcoal-light">
                                                Upload a PNG, JPG, JPEG, or WEBP image (max 2 MB). Saved in the <code>uploads/</code> folder.
                                            </p>
                                        </div>
                                    </div>
                                    <div>
                                        <label for="setting_<?= htmlspecialchars($key) ?>" class="block text-[11px] font-semibold uppercase tracking-wider text-charcoal-light mb-1">
                                            Or Logo URL / Path
                                        </label>
                                        <input
                                            type="text"
                                            id="setting_<?= htmlspecialchars($key) ?>"
                                            name="settings[<?= htmlspecialchars($key) ?>]"
                                            value="<?= htmlspecialchars($logoVal) ?>"
                                            class="w-full px-4 py-2.5 rounded-lg border border-charcoal/15 text-sm text-charcoal focus:outline-none focus:border-forest"
                                        >
                                    </div>
                                </div>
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

<script>
document.addEventListener('DOMContentLoaded', function () {
    var fileInput = document.getElementById('site_logo_file');
    var previewImg = document.getElementById('siteLogoPreview');
    if (!fileInput || !previewImg) return;

    fileInput.addEventListener('change', function () {
        var file = fileInput.files && fileInput.files[0];
        if (!file) return;
        var reader = new FileReader();
        reader.onload = function (e) {
            if (e.target && e.target.result) {
                previewImg.src = e.target.result;
            }
        };
        reader.readAsDataURL(file);
    });
});
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../includes/layouts/admin.php';
