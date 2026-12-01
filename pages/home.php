<?php
require_once __DIR__ . '/../Database/db_config.php';

$homeInfo = [
    'home_hero_title' => 'Every good intention',
    'home_hero_accent' => 'needs a bridge.',
    'home_hero_subtitle' => 'KarmaSetu connects people willing to help with causes, NGOs, and communities that need support.',
    'home_hero_image' => 'https://images.pexels.com/photos/6591154/pexels-photo-6591154.jpeg?auto=compress&cs=tinysrgb&w=1000'
];

if (isset($con) && $con) {
    try {
        $homeRes = mysqli_query($con, "SELECT setting_key, setting_value FROM site_settings WHERE setting_key LIKE 'home_%'");
        if ($homeRes) {
            while ($row = mysqli_fetch_assoc($homeRes)) {
                $homeInfo[$row['setting_key']] = $row['setting_value'];
            }
            mysqli_free_result($homeRes);
        }
    } catch (Throwable $e) {
        // Fallback to defaults if table is unavailable
    }
}
?>

<?php include __DIR__ . '/../includes/components/common/hero.php'; ?>
    
<?php include __DIR__ . '/../includes/components/common/contribution-paths.php'; ?>

<?php include __DIR__ . '/../includes/components/common/impact-bridge.php'; ?>

<?php include __DIR__ . '/../includes/components/common/impact-visualization.php'; ?>

<?php include __DIR__ . '/../includes/components/common/stories.php'; ?>

<?php include __DIR__ . '/../includes/components/common/ngos-preview.php'; ?>

<?php include __DIR__ . '/../includes/components/common/events-preview.php'; ?>

<?php include __DIR__ . '/../includes/components/common/karma-section.php'; ?>

<?php include __DIR__ . '/../includes/components/common/brand-section.php'; ?>

<?php include __DIR__ . '/../includes/components/common/final-cta.php'; ?>
