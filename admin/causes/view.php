
<?php
require_once __DIR__ . '/../../includes/functions.php';
requireAdmin();
require_once __DIR__ . '/../../DataBase/db_config.php';
require_once __DIR__ . '/../../includes/notifications.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$causeId = (int) $_GET['id'];

if ($causeId <= 0) {
    header('Location: ' . baseUrl('admin/causes/index.php'));
    exit;
}

/* Update cause status */
if (isset($_POST['update_status'])) {
    $newStatus = $_POST['new_status'];

    if (in_array($newStatus, ['active', 'suspended'], true)) {
        $statusSql = mysqli_real_escape_string($con, $newStatus);

        $updateSql = "UPDATE causes
                      SET status = '$statusSql'
                      WHERE id = $causeId
                      AND status IN ('active', 'suspended')";

        if (mysqli_query($con, $updateSql) && mysqli_affected_rows($con) > 0) {
            notifyCauseStatusChanged($con, $causeId, $newStatus);
        }
    }

    header('Location: ' . baseUrl('admin/causes/view.php?id=' . $causeId));
    exit;
}

/* Update cause details (admin can edit any cause) */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['update_cause'])) {
    $existsStmt = mysqli_prepare($con, 'SELECT id, cause_image FROM causes WHERE id = ? LIMIT 1');
    $existingCauseRow = null;
    if ($existsStmt) {
        mysqli_stmt_bind_param($existsStmt, 'i', $causeId);
        mysqli_stmt_execute($existsStmt);
        $existsRes = mysqli_stmt_get_result($existsStmt);
        $existingCauseRow = $existsRes ? mysqli_fetch_assoc($existsRes) : null;
        mysqli_stmt_close($existsStmt);
    }

    if (!$existingCauseRow) {
        header('Location: ' . baseUrl('admin/causes/index.php'));
        exit;
    }

    $editTitle = trim((string) ($_POST['title'] ?? ''));
    $editCategory = trim((string) ($_POST['category'] ?? ''));
    $editTargetRaw = trim((string) ($_POST['target_amount'] ?? ''));
    $editStatus = strtolower(trim((string) ($_POST['status'] ?? '')));
    $editStartDate = trim((string) ($_POST['start_date'] ?? ''));
    $editEndDate = trim((string) ($_POST['end_date'] ?? ''));
    $editShortDesc = trim((string) ($_POST['short_description'] ?? ''));
    $editDetailedDesc = trim((string) ($_POST['detailed_description'] ?? ''));
    $rawAcceptedTypes = isset($_POST['accepted_types']) && is_array($_POST['accepted_types']) ? $_POST['accepted_types'] : [];

    $allowedContributionTypes = ['money', 'food', 'clothes', 'items', 'time'];
    $cleanAcceptedTypes = [];
    foreach ($rawAcceptedTypes as $tVal) {
        $tClean = strtolower(trim((string) $tVal));
        if (in_array($tClean, $allowedContributionTypes, true) && !in_array($tClean, $cleanAcceptedTypes, true)) {
            $cleanAcceptedTypes[] = $tClean;
        }
    }

    $editError = '';

    if ($editTitle === '' || mb_strlen($editTitle, 'UTF-8') > 200) {
        $editError = 'Cause title is required and must be 200 characters or fewer.';
    } elseif ($editCategory === '' || mb_strlen($editCategory, 'UTF-8') > 100) {
        $editError = 'Category is required and must be 100 characters or fewer.';
    } elseif ($editTargetRaw === '' || !is_numeric($editTargetRaw) || (float) $editTargetRaw <= 0) {
        $editError = 'Target amount must be a valid number greater than zero.';
    } elseif (!in_array($editStatus, ['active', 'completed', 'suspended'], true)) {
        $editError = 'Invalid cause status selected.';
    } elseif ($editShortDesc === '') {
        $editError = 'Short description is required.';
    } elseif (empty($cleanAcceptedTypes)) {
        $editError = 'Please select at least one accepted contribution type.';
    } else {
        $startObj = DateTime::createFromFormat('Y-m-d', $editStartDate);
        $endObj = DateTime::createFromFormat('Y-m-d', $editEndDate);
        if (!$startObj || $startObj->format('Y-m-d') !== $editStartDate || !$endObj || $endObj->format('Y-m-d') !== $editEndDate) {
            $editError = 'Please enter valid start and end dates (YYYY-MM-DD).';
        } elseif ($endObj < $startObj) {
            $editError = 'End date cannot be earlier than start date.';
        }
    }

    $newImageName = $existingCauseRow['cause_image'] ?? null;
    $uploadedNewImagePath = null;

    if ($editError === '' && isset($_FILES['cause_image']) && $_FILES['cause_image']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['cause_image']['error'] !== UPLOAD_ERR_OK) {
            $editError = 'Image upload failed. Please try again.';
        } else {
            $imgName = (string) ($_FILES['cause_image']['name'] ?? '');
            $imgTmp = (string) ($_FILES['cause_image']['tmp_name'] ?? '');
            $imgSize = (int) ($_FILES['cause_image']['size'] ?? 0);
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
                $uploadDir = __DIR__ . '/../../uploads/causes/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $generatedName = 'cause_' . $causeId . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $imgExt;
                if (move_uploaded_file($imgTmp, $uploadDir . $generatedName)) {
                    $newImageName = $generatedName;
                    $uploadedNewImagePath = $uploadDir . $generatedName;
                } else {
                    $editError = 'Failed to save the uploaded image.';
                }
            }
        }
    }

    if ($editError !== '') {
        $_SESSION['cause_edit_error'] = $editError;
        $_SESSION['cause_edit_old'] = [
            'title' => $editTitle,
            'category' => $editCategory,
            'target_amount' => $editTargetRaw,
            'status' => $editStatus,
            'start_date' => $editStartDate,
            'end_date' => $editEndDate,
            'short_description' => $editShortDesc,
            'detailed_description' => $editDetailedDesc,
            'accepted_types' => $cleanAcceptedTypes,
        ];
        header('Location: ' . baseUrl('admin/causes/view.php?id=' . $causeId . '&edit=1'));
        exit;
    }

    $targetAmountVal = (float) $editTargetRaw;
    $detailedDescParam = $editDetailedDesc !== '' ? $editDetailedDesc : null;

    mysqli_begin_transaction($con);

    try {
        $uStmt = mysqli_prepare(
            $con,
            'UPDATE causes
             SET title = ?, category = ?, target_amount = ?, short_description = ?, detailed_description = ?, cause_image = ?, start_date = ?, end_date = ?, status = ?, updated_at = NOW()
             WHERE id = ?'
        );
        if (!$uStmt) {
            throw new Exception('Unable to prepare cause update.');
        }

        mysqli_stmt_bind_param(
            $uStmt,
            'ssdssssssi',
            $editTitle,
            $editCategory,
            $targetAmountVal,
            $editShortDesc,
            $detailedDescParam,
            $newImageName,
            $editStartDate,
            $editEndDate,
            $editStatus,
            $causeId
        );

        if (!mysqli_stmt_execute($uStmt)) {
            mysqli_stmt_close($uStmt);
            throw new Exception('Failed to update cause record.');
        }
        mysqli_stmt_close($uStmt);

        $delTypesStmt = mysqli_prepare($con, 'DELETE FROM cause_accepted_types WHERE cause_id = ?');
        if (!$delTypesStmt) {
            throw new Exception('Unable to clear accepted contribution types.');
        }
        mysqli_stmt_bind_param($delTypesStmt, 'i', $causeId);
        if (!mysqli_stmt_execute($delTypesStmt)) {
            mysqli_stmt_close($delTypesStmt);
            throw new Exception('Failed to update accepted contribution types.');
        }
        mysqli_stmt_close($delTypesStmt);

        $insTypeStmt = mysqli_prepare($con, 'INSERT INTO cause_accepted_types (cause_id, contribution_type, created_at) VALUES (?, ?, NOW())');
        if (!$insTypeStmt) {
            throw new Exception('Unable to prepare accepted contribution type insert.');
        }
        foreach ($cleanAcceptedTypes as $typeItem) {
            mysqli_stmt_bind_param($insTypeStmt, 'is', $causeId, $typeItem);
            if (!mysqli_stmt_execute($insTypeStmt)) {
                mysqli_stmt_close($insTypeStmt);
                throw new Exception('Failed to save accepted contribution type.');
            }
        }
        mysqli_stmt_close($insTypeStmt);

        mysqli_commit($con);

        $oldImageName = $existingCauseRow['cause_image'] ?? '';
        if ($uploadedNewImagePath !== null && $oldImageName !== '' && $oldImageName !== $newImageName) {
            $oldImagePath = __DIR__ . '/../../uploads/causes/' . basename($oldImageName);
            if (is_file($oldImagePath)) {
                @unlink($oldImagePath);
            }
        }

        $_SESSION['cause_edit_success'] = 'Cause details updated successfully.';
        header('Location: ' . baseUrl('admin/causes/view.php?id=' . $causeId));
        exit;
    } catch (Exception $e) {
        mysqli_rollback($con);

        if ($uploadedNewImagePath !== null && is_file($uploadedNewImagePath)) {
            @unlink($uploadedNewImagePath);
        }

        $_SESSION['cause_edit_error'] = 'Unable to update cause details. Please try again.';
        $_SESSION['cause_edit_old'] = [
            'title' => $editTitle,
            'category' => $editCategory,
            'target_amount' => $editTargetRaw,
            'status' => $editStatus,
            'start_date' => $editStartDate,
            'end_date' => $editEndDate,
            'short_description' => $editShortDesc,
            'detailed_description' => $editDetailedDesc,
            'accepted_types' => $cleanAcceptedTypes,
        ];
        header('Location: ' . baseUrl('admin/causes/view.php?id=' . $causeId . '&edit=1'));
        exit;
    }
}

/* Get cause and NGO details */
$sql = "SELECT
            c.id,
            c.title,
            c.category,
            c.target_amount,
            c.short_description,
            c.detailed_description,
            c.cause_image,
            c.start_date,
            c.end_date,
            c.status,
            c.created_at,
            n.id AS ngo_id,
            n.name AS ngo_name,
            n.registration_number,
            n.official_email,
            n.city,
            n.state,
            n.verification_status
        FROM causes c
        INNER JOIN ngos n ON n.id = c.ngo_id
        WHERE c.id = $causeId
        LIMIT 1";

$result = mysqli_query($con, $sql);

if (!$result || mysqli_num_rows($result) === 0) {
    header('Location: ' . baseUrl('admin/causes/index.php'));
    exit;
}

$cause = mysqli_fetch_assoc($result);

$description = $cause['detailed_description'];

$ngoName = $cause['ngo_name'];
$ngoCity = $cause['city'];
$ngoState = $cause['state'];
$location = $ngoCity . ', ' . $ngoState;
$ngoStatus = ucfirst($cause['verification_status']);

/* Fundraising and contribution statistics */
$statsSql = "SELECT
                COUNT(*) AS total_contributions,
                COUNT(DISTINCT user_id) AS registered_contributors,
                COALESCE(SUM(
                    CASE
                        WHEN contribution_type = 'money'
                         AND payment_status = 'completed'
                        THEN monetary_amount
                        ELSE 0
                    END
                ), 0) AS money_raised,
                SUM(
                    CASE
                        WHEN contribution_type IN ('food', 'clothes', 'items')
                         AND fulfillment_status IN ('received', 'completed')
                        THEN 1
                        ELSE 0
                    END
                ) AS resource_contributions
             FROM contributions
             WHERE cause_id = $causeId";

$statsResult = mysqli_query($con, $statsSql);
$stats = mysqli_fetch_assoc($statsResult);

$raised = (float) $stats['money_raised'];
$target = (float) $cause['target_amount'];
$remaining = max(0, $target - $raised);

$progress = $target > 0
    ? min(100, round(($raised / $target) * 100))
    : 0;

/* Recent contributions */
$contributionsSql = "SELECT
                        donor_name,
                        is_anonymous,
                        contribution_type,
                        monetary_amount,
                        payment_status,
                        fulfillment_status,
                        created_at
                     FROM contributions
                     WHERE cause_id = $causeId
                     ORDER BY created_at DESC
                     LIMIT 10";

$contributionsResult = mysqli_query($con, $contributionsSql);

$contributions = [];

while ($row = mysqli_fetch_assoc($contributionsResult)) {
    $typeLabels = [
        'money' => 'Money',
        'food' => 'Food',
        'clothes' => 'Clothes',
        'items' => 'Items'
    ];

    $contributionStatus = $row['contribution_type'] === 'money'
        ? ucfirst($row['payment_status'])
        : ucfirst($row['fulfillment_status']);

    if ((int) $row['is_anonymous'] === 1) {
        $contributor = 'Anonymous';
    } else {
        $contributor = $row['donor_name'];
    }

    if ($row['contribution_type'] === 'money') {
        $amount = '₹' . number_format((float) $row['monetary_amount'], 2);
    } else {
        $amount = '—';
    }

    $contributions[] = [
        'contributor' => $contributor,
        'type' => $typeLabels[$row['contribution_type']],
        'amount' => $amount,
        'date' => date('d M Y', strtotime($row['created_at'])),
        'status' => $contributionStatus
    ];
}

/* Accepted contribution types */
$acceptedTypes = [];
$typesStmt = mysqli_prepare($con, 'SELECT contribution_type FROM cause_accepted_types WHERE cause_id = ? ORDER BY id ASC');
if ($typesStmt) {
    mysqli_stmt_bind_param($typesStmt, 'i', $causeId);
    mysqli_stmt_execute($typesStmt);
    $typesRes = mysqli_stmt_get_result($typesStmt);
    if ($typesRes) {
        while ($tRow = mysqli_fetch_assoc($typesRes)) {
            $acceptedTypes[] = $tRow['contribution_type'];
        }
    }
    mysqli_stmt_close($typesStmt);
}

/* Raw dates & edit form state */
$rawStartDate = (string) ($cause['start_date'] ?? '');
$rawEndDate = (string) ($cause['end_date'] ?? '');

$causeEditSuccess = trim((string) ($_SESSION['cause_edit_success'] ?? ''));
$causeEditError = trim((string) ($_SESSION['cause_edit_error'] ?? ''));
$causeEditOld = $_SESSION['cause_edit_old'] ?? null;
unset($_SESSION['cause_edit_success'], $_SESSION['cause_edit_error'], $_SESSION['cause_edit_old']);

$showEditForm = (isset($_GET['edit']) && $_GET['edit'] === '1') || $causeEditError !== '';
$editCauseValues = is_array($causeEditOld) ? $causeEditOld : [
    'title' => (string) ($cause['title'] ?? ''),
    'category' => (string) ($cause['category'] ?? ''),
    'target_amount' => (string) ($cause['target_amount'] ?? ''),
    'status' => (string) ($cause['status'] ?? 'active'),
    'start_date' => $rawStartDate,
    'end_date' => $rawEndDate,
    'short_description' => (string) ($cause['short_description'] ?? ''),
    'detailed_description' => (string) ($cause['detailed_description'] ?? ''),
    'accepted_types' => $acceptedTypes,
];

$causeCategoryOptions = [
    'education' => 'Education',
    'health' => 'Health & Nutrition',
    'environment' => 'Environment',
    'community' => 'Community Development',
    'food' => 'Food Support',
    'clothing' => 'Clothing',
];
if (($editCauseValues['category'] ?? '') !== '' && !array_key_exists($editCauseValues['category'], $causeCategoryOptions)) {
    $causeCategoryOptions[$editCauseValues['category']] = ucwords(str_replace('_', ' ', $editCauseValues['category']));
}

/* Values used by the existing page */
$cause['name'] = $cause['title'];
$cause['ngo'] = $ngoName;
$cause['created_date'] = date('d M Y', strtotime($cause['created_at']));
$cause['start_date'] = date('d M Y', strtotime($cause['start_date']));
$cause['end_date'] = date('d M Y', strtotime($cause['end_date']));
$cause['location'] = $location;
$cause['target'] = $target;
$cause['raised'] = $raised;
$cause['ngo_reg'] = $cause['registration_number'];
$cause['ngo_email'] = $cause['official_email'];
$cause['ngo_status'] = $ngoStatus;

ob_start();
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    <!-- Page Header -->
    <div class="mb-6">
        <a href="<?= e(baseUrl('admin/causes/index.php')) ?>"
           class="inline-flex items-center text-sm font-medium text-forest hover:text-gold transition-colors mb-4">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            Back to Causes
        </a>

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h1 class="text-3xl font-serif font-bold text-forest mb-1">
                    Cause Details
                </h1>

                <p class="text-charcoal-light">
                    Review cause information, fundraising progress, and contribution activity.
                </p>
            </div>
            <span class="text-xs font-medium text-charcoal-light bg-ivory px-3 py-1.5 rounded-lg border border-charcoal/10 self-start sm:self-auto">
                Cause ID: #<?= (int) $cause['id'] ?>
            </span>
        </div>
    </div>

    <!-- Edit Flash Messages -->
    <?php if ($causeEditSuccess !== ''): ?>
        <div class="mb-6 p-4 rounded-lg bg-green-50 border border-green-200 text-sm font-medium text-green-800">
            <?= e($causeEditSuccess) ?>
        </div>
    <?php elseif ($causeEditError !== ''): ?>
        <div class="mb-6 p-4 rounded-lg bg-red-50 border border-red-200 text-sm font-medium text-red-800">
            <?= e($causeEditError) ?>
        </div>
    <?php endif; ?>

    <!-- Cause Header -->
    <div class="bg-white rounded-xl border border-charcoal/10 shadow-sm mb-8 p-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">

            <div>
                <div class="flex flex-col sm:flex-row sm:items-center gap-2 mb-2">
                    <h2 class="text-2xl font-serif font-bold text-charcoal">
                        <?= e($cause['name']) ?>
                    </h2>

                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium
                        <?= $cause['status'] === 'active'
                            ? 'bg-green-100 text-green-800 border border-green-200'
                            : ($cause['status'] === 'completed'
                                ? 'bg-blue-100 text-blue-800 border border-blue-200'
                                : 'bg-red-100 text-red-800 border border-red-200') ?>">
                        <?= e(ucfirst($cause['status'])) ?>
                    </span>
                </div>

                <p class="text-charcoal-light font-medium text-sm mb-1">
                    <?= e($cause['ngo']) ?>
                </p>

                <p class="text-sm text-forest font-medium">
                    <?= e($cause['category']) ?>
                </p>
            </div>

            <div class="flex items-center gap-3 ml-auto flex-shrink-0">
                <button type="button"
                    onclick="document.getElementById('editCauseFormCard').classList.toggle('hidden')"
                    class="inline-flex items-center justify-center px-5 py-2.5 bg-forest text-white hover:bg-forest-dark rounded-md text-sm font-medium transition-colors shadow-sm whitespace-nowrap cursor-pointer">
                    Edit Cause
                </button>
            </div>

        </div>
    </div>

    <!-- Edit Cause Form -->
    <div id="editCauseFormCard" class="<?= $showEditForm ? '' : 'hidden' ?> bg-white rounded-xl border border-charcoal/10 shadow-sm p-6 mb-8">
        <div class="flex items-center justify-between mb-4 pb-3 border-b border-charcoal/10">
            <div>
                <h3 class="text-lg font-serif font-bold text-forest">Edit Cause Details</h3>
                <p class="text-xs text-charcoal-light mt-0.5">Update campaign details, dates, accepted contribution types, status, or image.</p>
            </div>
            <button type="button"
                onclick="document.getElementById('editCauseFormCard').classList.add('hidden')"
                class="text-sm text-charcoal-light hover:text-charcoal cursor-pointer">
                Close
            </button>
        </div>

        <form method="POST" action="<?= e(baseUrl('admin/causes/view.php?id=' . (int) $causeId)) ?>" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="md:col-span-2">
                <label for="edit_cause_title" class="block text-xs font-medium text-charcoal-light mb-1">Cause Title *</label>
                <input type="text" name="title" id="edit_cause_title" required maxlength="200"
                    value="<?= e((string) ($editCauseValues['title'] ?? '')) ?>"
                    class="w-full px-3.5 py-2 border border-charcoal/20 rounded-md focus:outline-none focus:ring-1 focus:ring-forest text-sm">
            </div>

            <div>
                <label for="edit_cause_category" class="block text-xs font-medium text-charcoal-light mb-1">Category *</label>
                <select name="category" id="edit_cause_category" required
                    class="w-full px-3.5 py-2 border border-charcoal/20 rounded-md text-sm bg-white focus:outline-none focus:ring-1 focus:ring-forest">
                    <?php foreach ($causeCategoryOptions as $catKey => $catLabel): ?>
                        <option value="<?= e($catKey) ?>" <?= (($editCauseValues['category'] ?? '') === $catKey) ? 'selected' : '' ?>>
                            <?= e($catLabel) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="edit_cause_status" class="block text-xs font-medium text-charcoal-light mb-1">Status *</label>
                <select name="status" id="edit_cause_status"
                    class="w-full px-3.5 py-2 border border-charcoal/20 rounded-md text-sm bg-white focus:outline-none focus:ring-1 focus:ring-forest">
                    <?php foreach (['active' => 'Active', 'completed' => 'Completed', 'suspended' => 'Suspended'] as $stKey => $stLabel): ?>
                        <option value="<?= e($stKey) ?>" <?= (($editCauseValues['status'] ?? '') === $stKey) ? 'selected' : '' ?>>
                            <?= e($stLabel) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="edit_cause_target" class="block text-xs font-medium text-charcoal-light mb-1">Target Amount (₹) *</label>
                <input type="number" name="target_amount" id="edit_cause_target" required min="1" step="0.01"
                    value="<?= e((string) ($editCauseValues['target_amount'] ?? '')) ?>"
                    class="w-full px-3.5 py-2 border border-charcoal/20 rounded-md focus:outline-none focus:ring-1 focus:ring-forest text-sm">
            </div>

            <div>
                <label for="edit_cause_image" class="block text-xs font-medium text-charcoal-light mb-1">Cause Image (Optional)</label>
                <input type="file" name="cause_image" id="edit_cause_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                    class="w-full px-3 py-1.5 border border-charcoal/20 rounded-md text-xs bg-white focus:outline-none focus:ring-1 focus:ring-forest">
                <?php if (!empty($cause['cause_image'])): ?>
                    <p class="text-xs text-charcoal-light mt-1 truncate">Current: <?= e((string) $cause['cause_image']) ?></p>
                <?php endif; ?>
            </div>

            <div>
                <label for="edit_cause_start_date" class="block text-xs font-medium text-charcoal-light mb-1">Start Date *</label>
                <input type="date" name="start_date" id="edit_cause_start_date" required
                    value="<?= e((string) ($editCauseValues['start_date'] ?? '')) ?>"
                    class="w-full px-3.5 py-2 border border-charcoal/20 rounded-md focus:outline-none focus:ring-1 focus:ring-forest text-sm">
            </div>

            <div>
                <label for="edit_cause_end_date" class="block text-xs font-medium text-charcoal-light mb-1">End Date *</label>
                <input type="date" name="end_date" id="edit_cause_end_date" required
                    value="<?= e((string) ($editCauseValues['end_date'] ?? '')) ?>"
                    class="w-full px-3.5 py-2 border border-charcoal/20 rounded-md focus:outline-none focus:ring-1 focus:ring-forest text-sm">
            </div>

            <div class="md:col-span-2">
                <span class="block text-xs font-medium text-charcoal-light mb-2">Accepted Contribution Types *</span>
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                    <?php
                    $typeDisplayMap = [
                        'money' => 'Money',
                        'food' => 'Food',
                        'clothes' => 'Clothes',
                        'items' => 'Useful Items',
                        'time' => 'Volunteer Time',
                    ];
                    $selectedEditTypes = is_array($editCauseValues['accepted_types'] ?? null) ? $editCauseValues['accepted_types'] : [];
                    foreach ($typeDisplayMap as $typeKey => $typeLabel):
                    ?>
                        <label class="flex items-center gap-2 p-2.5 border border-charcoal/20 rounded-md bg-ivory hover:bg-gold/10 cursor-pointer text-sm">
                            <input type="checkbox" name="accepted_types[]" value="<?= e($typeKey) ?>"
                                <?= in_array($typeKey, $selectedEditTypes, true) ? 'checked' : '' ?>
                                class="h-4 w-4 text-forest rounded border-charcoal/30 accent-forest">
                            <span class="text-charcoal font-medium text-xs"><?= e($typeLabel) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="md:col-span-2">
                <label for="edit_short_description" class="block text-xs font-medium text-charcoal-light mb-1">Short Description *</label>
                <textarea name="short_description" id="edit_short_description" rows="2" required
                    class="w-full px-3.5 py-2 border border-charcoal/20 rounded-md focus:outline-none focus:ring-1 focus:ring-forest text-sm"><?= e((string) ($editCauseValues['short_description'] ?? '')) ?></textarea>
            </div>

            <div class="md:col-span-2">
                <label for="edit_detailed_description" class="block text-xs font-medium text-charcoal-light mb-1">Detailed Description</label>
                <textarea name="detailed_description" id="edit_detailed_description" rows="4"
                    class="w-full px-3.5 py-2 border border-charcoal/20 rounded-md focus:outline-none focus:ring-1 focus:ring-forest text-sm"><?= e((string) ($editCauseValues['detailed_description'] ?? '')) ?></textarea>
            </div>

            <div class="md:col-span-2 flex justify-end gap-3 pt-2">
                <button type="button"
                    onclick="document.getElementById('editCauseFormCard').classList.add('hidden')"
                    class="inline-flex items-center justify-center px-5 py-2.5 bg-ivory-dark text-charcoal text-sm font-medium rounded-md hover:bg-gold/20 border border-charcoal/10 transition-colors whitespace-nowrap cursor-pointer">
                    Cancel
                </button>
                <button type="submit" name="update_cause" value="1"
                    class="inline-flex items-center justify-center px-5 py-2.5 bg-forest text-white text-sm font-medium rounded-md hover:bg-forest-dark transition-colors shadow-sm whitespace-nowrap cursor-pointer">
                    Save Changes
                </button>
            </div>
        </form>
    </div>

    <!-- Cause Information and Managing NGO -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">

        <!-- Cause Information -->
        <div class="bg-white rounded-xl border border-charcoal/10 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-charcoal/10 bg-ivory/30">
                <h3 class="text-lg font-serif font-bold text-forest">
                    Cause Information
                </h3>
            </div>

            <div class="p-6">
                <dl class="space-y-5">

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-1">
                        <dt class="text-sm font-medium text-charcoal-light">Cause Name</dt>
                        <dd class="text-sm font-medium text-charcoal sm:col-span-2">
                            <?= e($cause['name']) ?>
                        </dd>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-1">
                        <dt class="text-sm font-medium text-charcoal-light">Category</dt>
                        <dd class="text-sm text-charcoal sm:col-span-2">
                            <?= e($cause['category']) ?>
                        </dd>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-1">
                        <dt class="text-sm font-medium text-charcoal-light">Created By</dt>
                        <dd class="text-sm text-charcoal sm:col-span-2">
                            <?= e($cause['ngo']) ?>
                        </dd>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-1">
                        <dt class="text-sm font-medium text-charcoal-light">Created Date</dt>
                        <dd class="text-sm text-charcoal sm:col-span-2">
                            <?= e($cause['created_date']) ?>
                        </dd>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-1">
                        <dt class="text-sm font-medium text-charcoal-light">Start Date</dt>
                        <dd class="text-sm text-charcoal sm:col-span-2">
                            <?= e($cause['start_date']) ?>
                        </dd>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-1">
                        <dt class="text-sm font-medium text-charcoal-light">End Date</dt>
                        <dd class="text-sm text-charcoal sm:col-span-2">
                            <?= e($cause['end_date']) ?>
                        </dd>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-1">
                        <dt class="text-sm font-medium text-charcoal-light">Location</dt>
                        <dd class="text-sm text-charcoal sm:col-span-2">
                            <?= e($cause['location']) ?>
                        </dd>
                    </div>

                </dl>
            </div>
        </div>

        <!-- Managing NGO -->
        <div class="bg-white rounded-xl border border-charcoal/10 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-charcoal/10 bg-ivory/30">
                <h3 class="text-lg font-serif font-bold text-forest">
                    Managing NGO
                </h3>
            </div>

            <div class="p-6 flex flex-col justify-between h-full">
                <div>
                    <h4 class="text-lg font-bold text-charcoal mb-1">
                        <?= e($cause['ngo']) ?>
                    </h4>

                    <p class="text-sm text-charcoal-light mb-5">
                        <?= e($location) ?>
                    </p>

                    <dl class="space-y-5">

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-1">
                            <dt class="text-sm font-medium text-charcoal-light">
                                Registration Number
                            </dt>
                            <dd class="text-sm font-medium text-charcoal sm:col-span-2 break-words">
                                <?= e($cause['ngo_reg']) ?>
                            </dd>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-1">
                            <dt class="text-sm font-medium text-charcoal-light">Email</dt>
                            <dd class="text-sm sm:col-span-2 break-words">
                                <a href="mailto:<?= e($cause['ngo_email']) ?>"
                                   class="text-forest hover:text-gold transition-colors">
                                    <?= e($cause['ngo_email']) ?>
                                </a>
                            </dd>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-1">
                            <dt class="text-sm font-medium text-charcoal-light">Verification</dt>
                            <dd class="text-sm font-medium sm:col-span-2
                                <?= $cause['ngo_status'] === 'Approved' ? 'text-green-700' : 'text-red-700' ?>">
                                <?= e($cause['ngo_status']) ?>
                            </dd>
                        </div>

                    </dl>
                </div>

                <div class="mt-6 pt-4 border-t border-charcoal/5">
                    <a href="<?= e(baseUrl('admin/ngos/view.php?id=' . (int) $cause['ngo_id'])) ?>"
                       class="inline-flex justify-center items-center px-4 py-2 border border-forest text-forest hover:bg-forest hover:text-white text-sm font-medium rounded-md transition-colors">
                        View NGO
                    </a>
                </div>
            </div>
        </div>

    </div>

    <!-- About This Cause -->
    <div class="bg-white rounded-xl border border-charcoal/10 shadow-sm overflow-hidden mb-8">
        <div class="px-6 py-4 border-b border-charcoal/10 bg-ivory/30">
            <h3 class="text-lg font-serif font-bold text-forest">
                About This Cause
            </h3>
        </div>

        <div class="p-6">
            <div class="text-sm leading-7 text-charcoal">
                <?= nl2br(e($description)) ?>
            </div>
        </div>
    </div>

    <!-- Fundraising Overview -->
    <div class="bg-white rounded-xl border border-charcoal/10 shadow-sm overflow-hidden mb-8">
        <div class="px-6 py-4 border-b border-charcoal/10 bg-ivory/30">
            <h3 class="text-lg font-serif font-bold text-forest">
                Fundraising Overview
            </h3>
        </div>

        <div class="p-6">

            <div class="flex flex-col md:flex-row md:items-end md:justify-between mb-5 gap-4">

                <div>
                    <p class="text-sm font-medium text-charcoal-light">Raised</p>
                    <p class="text-3xl font-bold text-forest mt-1">
                        ₹<?= number_format($raised, 2) ?>
                    </p>
                    <p class="text-sm text-charcoal-light mt-1">
                        Target: ₹<?= number_format($target, 2) ?>
                    </p>
                </div>

                <div class="md:text-right">
                    <p class="text-sm font-medium text-charcoal-light">Remaining</p>
                    <p class="text-xl font-bold text-charcoal mt-1">
                        ₹<?= number_format($remaining, 2) ?>
                    </p>
                </div>

            </div>

            <div>
                <div class="flex justify-between text-sm font-medium mb-2">
                    <span class="text-charcoal-light">Fundraising Progress</span>
                    <span class="text-forest font-bold"><?= $progress ?>%</span>
                </div>

                <div class="w-full bg-ivory rounded-full h-3 border border-charcoal/10 overflow-hidden">
                    <div class="bg-forest h-full rounded-full"
                         style="width: <?= $progress ?>%;"></div>
                </div>
            </div>

        </div>
    </div>

    <!-- Contribution Statistics -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">

        <div class="bg-white rounded-xl border border-charcoal/10 shadow-sm p-5">
            <p class="text-sm font-medium text-charcoal-light">Total Contributions</p>
            <p class="text-2xl font-bold text-charcoal mt-1">
                <?= (int) $stats['total_contributions'] ?>
            </p>
        </div>

        <div class="bg-white rounded-xl border border-charcoal/10 shadow-sm p-5">
            <p class="text-sm font-medium text-charcoal-light">Money Raised</p>
            <p class="text-2xl font-bold text-forest mt-1">
                ₹<?= number_format($raised, 2) ?>
            </p>
        </div>

        <div class="bg-white rounded-xl border border-charcoal/10 shadow-sm p-5">
            <p class="text-sm font-medium text-charcoal-light">Resource Contributions</p>
            <p class="text-2xl font-bold text-gold mt-1">
                <?= (int) $stats['resource_contributions'] ?>
            </p>
        </div>

        <div class="bg-white rounded-xl border border-charcoal/10 shadow-sm p-5">
            <p class="text-sm font-medium text-charcoal-light">Registered Contributors</p>
            <p class="text-2xl font-bold text-charcoal mt-1">
                <?= (int) $stats['registered_contributors'] ?>
            </p>
        </div>

    </div>

    <!-- Recent Contributions -->
    <div class="bg-white rounded-xl border border-charcoal/10 shadow-sm overflow-hidden mb-8">

        <div class="px-6 py-4 border-b border-charcoal/10 bg-ivory/30">
            <h3 class="text-lg font-serif font-bold text-forest">
                Recent Contributions
            </h3>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px] table-fixed text-left border-collapse">

                <colgroup>
                    <col class="w-[25%]">
                    <col class="w-[17%]">
                    <col class="w-[20%]">
                    <col class="w-[18%]">
                    <col class="w-[20%]">
                </colgroup>

                <thead>
                    <tr class="bg-ivory/30 text-charcoal-light text-xs uppercase tracking-wide border-b border-charcoal/10">
                        <th class="px-6 py-4 font-semibold">Contributor</th>
                        <th class="px-6 py-4 font-semibold">Type</th>
                        <th class="px-6 py-4 font-semibold text-right">Amount</th>
                        <th class="px-6 py-4 font-semibold">Date</th>
                        <th class="px-6 py-4 font-semibold">Status</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-charcoal/5">

                    <?php if (count($contributions) > 0): ?>

                        <?php foreach ($contributions as $contrib): ?>
                            <tr class="hover:bg-ivory/30 transition-colors">

                                <td class="px-6 py-4 text-sm font-medium text-charcoal break-words">
                                    <?= e($contrib['contributor']) ?>
                                </td>

                                <td class="px-6 py-4 text-sm text-charcoal-light">
                                    <?= e($contrib['type']) ?>
                                </td>

                                <td class="px-6 py-4 text-sm font-medium text-right whitespace-nowrap
                                    <?= $contrib['amount'] === '—' ? 'text-charcoal-light' : 'text-forest' ?>">
                                    <?= e($contrib['amount']) ?>
                                </td>

                                <td class="px-6 py-4 text-sm text-charcoal-light whitespace-nowrap">
                                    <?= e($contrib['date']) ?>
                                </td>

                                <td class="px-6 py-4 text-sm">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium
                                        <?= in_array(strtolower($contrib['status']), ['completed', 'received'], true)
                                            ? 'bg-green-50 text-green-700 border border-green-200'
                                            : (strtolower($contrib['status']) === 'failed'
                                                || strtolower($contrib['status']) === 'cancelled'
                                                ? 'bg-red-50 text-red-700 border border-red-200'
                                                : 'bg-amber-50 text-amber-700 border border-amber-200') ?>">
                                        <?= e($contrib['status']) ?>
                                    </span>
                                </td>

                            </tr>
                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center">
                                <p class="text-sm font-semibold text-charcoal">
                                    No contributions found
                                </p>
                                <p class="text-sm text-charcoal-light mt-1">
                                    Contributions for this cause will appear here.
                                </p>
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>
            </table>
        </div>
    </div>

    <!-- Cause Status and Admin Actions -->
    <div class="bg-white rounded-xl border border-charcoal/10 shadow-sm p-6 flex flex-col md:flex-row md:items-center justify-between gap-4">

        <div class="max-w-2xl">
            <h3 class="text-lg font-serif font-bold text-forest mb-2">
                Cause Status
            </h3>

            <p class="text-sm text-charcoal leading-relaxed">
                <?php if ($cause['status'] === 'active'): ?>
                    This cause is currently active and accepting contributions.
                <?php elseif ($cause['status'] === 'suspended'): ?>
                    This cause is currently suspended.
                <?php else: ?>
                    This cause has been completed.
                <?php endif; ?>
            </p>
        </div>

        <?php if (in_array($cause['status'], ['active', 'suspended'], true)): ?>

            <form method="POST"
                  action="<?= e(baseUrl('admin/causes/view.php?id=' . (int) $cause['id'])) ?>">

                <input type="hidden"
                       name="new_status"
                       value="<?= $cause['status'] === 'active' ? 'suspended' : 'active' ?>">

                <button type="submit"
                        name="update_status"
                        value="1"
                        class="px-6 py-2.5 bg-white border <?= $cause['status'] === 'active'
                            ? 'border-red-200 text-red-600 hover:bg-red-50'
                            : 'border-green-200 text-green-700 hover:bg-green-50' ?> font-medium rounded-md transition-colors shadow-sm text-sm">
                    <?= $cause['status'] === 'active' ? 'Suspend Cause' : 'Activate Cause' ?>
                </button>

            </form>

        <?php endif; ?>

    </div>

</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../includes/layouts/admin.php';
?>
