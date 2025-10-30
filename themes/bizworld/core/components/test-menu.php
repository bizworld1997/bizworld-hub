<?php
/**
 * Standalone test for menu builder
 * Access this file directly to test the menu builder without affecting the main site
 */

// Simulate WordPress environment
define('ABSPATH', dirname(__FILE__) . '/../../../');
require_once ABSPATH . 'wp-config.php';
require_once ABSPATH . 'wp-load.php';

// Clear any existing log
$log_file = __DIR__ . '/testing.log';
file_put_contents($log_file, "=== STANDALONE TEST STARTED ===\n");

echo "<h1>Menu Builder Test</h1>";
echo "<p>Testing the menu builder functionality...</p>";

try {
    // Check if user is logged in
    if (!is_user_logged_in()) {
        echo "<p style='color: red;'>ERROR: No user logged in. Please log in first.</p>";
        exit;
    }
    
    echo "<p>User logged in: " . wp_get_current_user()->display_name . " (ID: " . get_current_user_id() . ")</p>";
    
    // Include the menu builder
    require_once __DIR__ . '/menu-builder.php';
    
    echo "<p>Menu builder included successfully.</p>";
    
    // Test the class
    if (!class_exists('BZW_Menu_Builder')) {
        echo "<p style='color: red;'>ERROR: BZW_Menu_Builder class not found!</p>";
        exit;
    }
    
    echo "<p>BZW_Menu_Builder class found.</p>";
    
    // Create instance
    $menu_builder = new BZW_Menu_Builder();
    echo "<p>Menu builder instance created.</p>";
    
    // Build menu
    $menu_data = $menu_builder->build_menu();
    echo "<p>Menu data built successfully.</p>";
    
    echo "<h2>Menu Data:</h2>";
    echo "<pre>" . print_r($menu_data, true) . "</pre>";
    
    // Test HTML rendering
    $html = $menu_builder->render_menu_html($menu_data);
    echo "<h2>Generated HTML:</h2>";
    echo "<div style='background: #f0f0f0; padding: 10px; border: 1px solid #ccc;'>";
    echo "<p>HTML Length: " . strlen($html) . " characters</p>";
    echo "<p>Preview:</p>";
    echo "<textarea style='width: 100%; height: 200px;'>" . htmlspecialchars($html) . "</textarea>";
    echo "</div>";
    
    echo "<h2>Rendered Output:</h2>";
    echo "<div style='background: #0e0f53; color: white; padding: 20px; max-height: 400px; overflow-y: scroll;'>";
    echo $html;
    echo "</div>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>EXCEPTION: " . $e->getMessage() . "</p>";
    echo "<p style='color: red;'>File: " . $e->getFile() . " Line: " . $e->getLine() . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
} catch (Error $e) {
    echo "<p style='color: red;'>FATAL ERROR: " . $e->getMessage() . "</p>";
    echo "<p style='color: red;'>File: " . $e->getFile() . " Line: " . $e->getLine() . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}

echo "<h2>Debug Log:</h2>";
if (file_exists($log_file)) {
    echo "<pre>" . file_get_contents($log_file) . "</pre>";
} else {
    echo "<p>No log file found.</p>";
}
?>
