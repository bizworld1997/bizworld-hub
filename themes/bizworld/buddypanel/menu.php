<?php
/**
 * BuddyPanel Menu Template
 * Handles the actual menu rendering for the BuddyPanel
 */

// Security check
if (!defined('ABSPATH')) {
    exit;
}

// Include our menu builder
require_once get_template_directory() . '/core/components/menu-builder.php';

// Get the menu data
$menu_builder = new BZW_Menu_Builder();
$menu_data = $menu_builder->build_menu();

// Output the menu HTML
echo $menu_builder->render_menu_html($menu_data);
?>
