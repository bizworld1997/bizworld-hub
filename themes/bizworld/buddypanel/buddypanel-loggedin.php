<?php
/**
 * BuddyPanel Logged-in Menu Template
 * Specific template for the logged-in user menu section
 */

// Security check
if (!defined('ABSPATH')) {
    exit;
}

// Only show for logged-in users
if (!is_user_logged_in()) {
    return;
}

// Include our menu builder
require_once get_template_directory() . '/core/components/menu-builder.php';

try {
    // Build the menu
    $menu_builder = new BZW_Menu_Builder();
    $menu_data = $menu_builder->build_menu();
    
    // Render the menu
    echo $menu_builder->render_menu_html($menu_data);
    
} catch (Exception $e) {
    // In case of error, show a fallback
    echo '<div class="menu-error">Menu temporarily unavailable</div>';
    
    // Log the error
    error_log('BuddyPanel Menu Error: ' . $e->getMessage());
}
?>
