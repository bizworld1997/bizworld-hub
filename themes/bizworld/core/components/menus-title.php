<?php 
/**
 * BizWorld Theme Functions
 * 
 * This file contains two main sections:
 * 1. Title Handling Functions - For hiding post titles via meta box
 * 2. Navigation Menu Functions - For customizing menus based on user roles
 */

/**
 * =============================================
 * 1. TITLE HANDLING FUNCTIONS
 * =============================================
 */

// Add filter and actions for title handling
add_filter('the_title', 'bzw_suppress_title', 10, 2);
add_action('load-post.php', 'bzw_post_meta_boxes_setup');
add_action('load-post-new.php', 'bzw_post_meta_boxes_setup');

/**
 * Filter the title and return empty string if necessary.
 *
 * @param string $title The old title
 * @param int $post_id The post ID
 * @return string Old title or empty string.
 */
function bzw_suppress_title($title, $post_id = 0) {
    if (!$post_id) {
        return $title;
    }

    $hide_title = get_post_meta($post_id, 'bzw_hide_title', true);
    if (!is_admin() && is_singular() && intval($hide_title) && in_the_loop()) {
        return '';
    }

    return $title;
}

/**
 * Setup meta boxes for post editing
 */
function bzw_post_meta_boxes_setup() {
    /* Add meta boxes on the 'add_meta_boxes' hook. */
    add_action('add_meta_boxes', 'bzw_add_post_meta_boxes');

    /* Save post meta on the 'save_post' hook. */
    add_action('save_post', 'bzw_save_meta', 10, 2);
}

/**
 * Add meta box for hiding title
 */
function bzw_add_post_meta_boxes() {
    add_meta_box(
        'bzw-hide-title',
        esc_html__('Hide Title ?', 'bzw-theme'),
        'bzw_render_metabox',
        null,
        'side',
        'core'
    );
}

/**
 * Render the meta box for hiding title
 */
function bzw_render_metabox($post) {
    $curr_value = get_post_meta($post->ID, 'bzw_hide_title', true);
    wp_nonce_field(basename(__FILE__), 'bzw_meta_nonce');
    ?>
    <input type="hidden" name="bzw-hide-title-checkbox" value="0"/>
    <input type="checkbox" name="bzw-hide-title-checkbox" id="bzw-hide-title-checkbox"
           value="1" <?php checked($curr_value, '1'); ?> />
    <label for="bzw-hide-title-checkbox"><?php esc_html_e('Hide the title for this item', 'bzw-theme'); ?></label>
    <?php
}

/**
 * Save meta data for hiding title
 */
function bzw_save_meta($post_id, $post) {
    /* Verify the nonce before proceeding. */
    if (!isset($_POST['bzw_meta_nonce']) || !wp_verify_nonce($_POST['bzw_meta_nonce'], basename(__FILE__))) {
        return;
    }

    /* Get the post type object. */
    $post_type = get_post_type_object($post->post_type);

    /* Check if the current user has permission to edit the post. */
    if (!current_user_can($post_type->cap->edit_post, $post_id)) {
        return;
    }

    /* Get the posted data and sanitize it for use as an HTML class. */
    $form_data = (isset($_POST['bzw-hide-title-checkbox']) ? $_POST['bzw-hide-title-checkbox'] : '0');
    update_post_meta($post_id, 'bzw_hide_title', $form_data);
}

/**
 * =============================================
 * 2. NAVIGATION MENU FUNCTIONS
 * =============================================
 */

// Add filter for navigation menu
add_filter('wp_nav_menu_items', 'bzw_nav_menu', 10, 2);

// Enable debug mode by setting this to true
define('BZW_MENU_DEBUG', true);

/**
 * Customize navigation menu based on user role
 *
 * @param string $items Menu items HTML
 * @param object $args Menu arguments
 * @return string Modified menu items HTML
 */
function bzw_nav_menu($items, $args) {
    // Only log if debug mode is enabled
    $debug_mode = true;
    $log_file = get_template_directory() . '/core/components/testing.log';
    
    // Helper function to log with timestamp
    $log_message = function($message) use ($log_file, $debug_mode) {
        if (!$debug_mode) return;
        $timestamp = date('Y-m-d H:i:s');
        $log_entry = "[{$timestamp}] {$message}\n";
        file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
    };
    
    // Also enable PHP error reporting for this function if debug mode
    if ($debug_mode) {
        error_reporting(E_ALL);
        ini_set('display_errors', 1);
        ini_set('log_errors', 1);
        ini_set('error_log', $log_file);
    }
    
    try {
        $log_message("=== bzw_nav_menu() called ===");
        $log_message("Args theme_location: " . (isset($args->theme_location) ? $args->theme_location : 'not set'));
        $log_message("User logged in: " . (is_user_logged_in() ? 'yes' : 'no'));
        
        // Check if this is the right menu location
        if ($args->theme_location != 'buddypanel-loggedin' || !is_user_logged_in()) {
            $log_message("Returning original items - wrong location or not logged in");
            return $items;
        }
        
        $log_message("Processing buddypanel-loggedin menu for user: " . get_current_user_id());
        
        // Check if menu builder file exists
        $menu_builder_file = get_template_directory() . '/core/components/menu-builder.php';
        if (!file_exists($menu_builder_file)) {
            $log_message("ERROR: menu-builder.php not found at: " . $menu_builder_file);
            return $items;
        }
        
        $log_message("Including menu-builder.php");
        require_once $menu_builder_file;
        
        // Check if class exists
        if (!class_exists('BZW_Menu_Builder')) {
            $log_message("ERROR: BZW_Menu_Builder class not found after including file");
            return $items;
        }
        
        $log_message("Creating BZW_Menu_Builder instance");
        $menu_builder = new BZW_Menu_Builder();
        
        $log_message("Building menu data");
        $menu_data = $menu_builder->build_menu();
        
        $log_message("Menu data structure: " . print_r($menu_data, true));
        
        $log_message("Rendering menu HTML");
        $html = $menu_builder->render_menu_html($menu_data);
        
        $log_message("Generated HTML length: " . strlen($html) . " characters");
        $log_message("HTML preview: " . substr($html, 0, 200) . "...");
        
        $log_message("=== bzw_nav_menu() completed successfully ===");
        
        return $html;
        
    } catch (Exception $e) {
        $log_message("EXCEPTION in bzw_nav_menu(): " . $e->getMessage());
        $log_message("Exception trace: " . $e->getTraceAsString());
        
        // In debug mode, show the error on screen
        if ($debug_mode) {
            return "<div style='color: red; background: white; padding: 10px; margin: 10px;'>
                    <h3>Menu Error:</h3>
                    <p>" . htmlspecialchars($e->getMessage()) . "</p>
                    <p>Check: " . $log_file . "</p>
                    </div>" . $items;
        }
        
        return $items; // Return original items on error
    } catch (Error $e) {
        $log_message("FATAL ERROR in bzw_nav_menu(): " . $e->getMessage());
        $log_message("Error trace: " . $e->getTraceAsString());
        
        // In debug mode, show the error on screen
        if ($debug_mode) {
            return "<div style='color: red; background: white; padding: 10px; margin: 10px;'>
                    <h3>Fatal Menu Error:</h3>
                    <p>" . htmlspecialchars($e->getMessage()) . "</p>
                    <p>Check: " . $log_file . "</p>
                    </div>" . $items;
        }
        
        return $items; // Return original items on fatal error
    }
}