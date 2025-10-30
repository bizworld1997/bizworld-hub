<?php
/**
 * Check required files for BizWorld Admin Reports plugin
 * This is a utility script to check if all required files exist
 */

// Define the base path
$base_path = dirname(__FILE__);

// List of required files
$required_files = [
    'src/Core/Loader.php',
    'src/Core/AssetsManager.php',
    'src/Core/ShortcodeManager.php',
    'src/Core/AjaxHandler.php',
    'src/DataHandlers/DataFetcher.php',
    'src/DataHandlers/DataFormatter.php',
    'src/Groups/SchoolGroupReporter.php',
    'src/Reports/SchoolReport.php',
    'public/partials/shortcode-display.php',
    'public/partials/reports/schools-report.php',
    'admin/js/admin-main.js',
    'admin/js/modules/school-groups.js',
    'admin/js/modules/charts.js',
    'admin/js/modules/filters.js',
    'admin/css/admin.css',
    'public/css/public.css',
    'public/js/public-main.js',
    'public/js/modules/school-groups-report.js',
    'public/js/modules/data-visualization.js'
];

// Check each file
$missing_files = [];
foreach ($required_files as $file) {
    $file_path = $base_path . '/' . $file;
    if (!file_exists($file_path)) {
        $missing_files[] = $file;
    }
}

// Display results
if (empty($missing_files)) {
    echo "All required files exist!\n";
} else {
    echo "Missing files:\n";
    foreach ($missing_files as $file) {
        echo "- $file\n";
    }
}

// Check component classes
$classes = [
    'BizWorld\\AdminReports\\Core\\Loader',
    'BizWorld\\AdminReports\\Core\\AssetsManager',
    'BizWorld\\AdminReports\\Core\\ShortcodeManager',
    'BizWorld\\AdminReports\\Core\\AjaxHandler',
    'BizWorld\\AdminReports\\DataHandlers\\DataFetcher',
    'BizWorld\\AdminReports\\DataHandlers\\DataFormatter',
    'BizWorld\\AdminReports\\Groups\\SchoolGroupReporter',
    'BizWorld\\AdminReports\\Reports\\SchoolReport'
];

// Manually include required files to check if classes can be loaded
require_once $base_path . '/src/Core/Loader.php';
require_once $base_path . '/src/Core/AssetsManager.php';
require_once $base_path . '/src/Core/ShortcodeManager.php';
require_once $base_path . '/src/Core/AjaxHandler.php';
require_once $base_path . '/src/DataHandlers/DataFetcher.php';
require_once $base_path . '/src/DataHandlers/DataFormatter.php';
require_once $base_path . '/src/Groups/SchoolGroupReporter.php';
require_once $base_path . '/src/Reports/SchoolReport.php';

// Check each class
$missing_classes = [];
foreach ($classes as $class) {
    if (!class_exists($class)) {
        $missing_classes[] = $class;
    }
}

// Display results
if (empty($missing_classes)) {
    echo "\nAll required classes can be loaded!\n";
} else {
    echo "\nMissing classes:\n";
    foreach ($missing_classes as $class) {
        echo "- $class\n";
    }
}
