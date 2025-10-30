<?php
/**
 * Custom BuddyPanel Template
 * Overrides the default BuddyBoss BuddyPanel with our server-rendered menu system
 * 
 * This template is automatically loaded by BuddyBoss when the BuddyPanel is displayed
 */

// Security check
if (!defined('ABSPATH')) {
    exit;
}

// Include our menu builder
// require_once get_template_directory() . '/core/components/menu-builder.php';

// Get current user info
$current_user = wp_get_current_user();
if (!$current_user->ID) {
    return; // Don't show panel for non-logged-in users
}

// Build the menu
$menu_builder = new BZW_Menu_Builder();
$menu_data = $menu_builder->build_menu();

// Add some custom CSS for our panel
?>
<style>
.bb-buddypanel-menu {
    background: #0e0f53;
    min-height: 100vh;
    color: #fff;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
}

.bb-buddypanel-menu ul {
    list-style: none;
    padding: 0;
    margin: 0;
}

.bb-buddypanel-menu .custom-sidebar {
    overflow-x: scroll;
    list-style: none;
    padding: 0;
    margin: 0;
    background: #0e0f53;
    min-height: 100vh;
}

/* Include existing sidebar styles */
<?php 
$sidebar_css = get_template_directory() . '/assets/css/sidebar.css';
if (file_exists($sidebar_css)) {
    echo file_get_contents($sidebar_css);
}
?>
</style>

<div class="bb-buddypanel-menu" id="bb-buddypanel-menu">
    <h2 style="color: white; padding: 20px; text-align: center;">
        🎉 CUSTOM BUDDYPANEL WORKING! 🎉
    </h2>
    <div style="color: white; padding: 20px; background: rgba(255,255,255,0.1); margin: 20px;">
        <p><strong>Template Override Success!</strong></p>
        <p>User: <?php echo esc_html(wp_get_current_user()->display_name); ?></p>
        <p>File: /buddypanel/buddypanel.php</p>
        <p>Time: <?php echo date('Y-m-d H:i:s'); ?></p>
    </div>
</div>

