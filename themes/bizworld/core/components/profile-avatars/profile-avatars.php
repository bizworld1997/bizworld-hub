<?php
/**
 * BuddyBoss Predefined Avatar Selector - Main Controller
 * 
 * Modular avatar selection system for BuddyBoss/BuddyPress
 * Shows avatar selector in a modal when user clicks on profile icon
 */

if (!defined('ABSPATH')) {
    exit;
}

// Include all module classes
require_once __DIR__ . '/includes/class-avatar-core.php';
require_once __DIR__ . '/includes/class-avatar-frontend.php';
require_once __DIR__ . '/includes/class-avatar-ajax.php';
require_once __DIR__ . '/includes/class-avatar-admin.php';
require_once __DIR__ . '/includes/class-avatar-display.php';

/**
 * Main Avatar Selector Controller
 */
class BZW_BuddyBoss_Avatar_Selector {
    private $core;
    private $frontend;
    private $ajax;
    private $admin;
    private $display;

    public function __construct() {
        // Initialize core first
        $this->core = new BZW_Avatar_Core();
        
        // Initialize other modules with core dependency
        $this->frontend = new BZW_Avatar_Frontend($this->core);
        $this->ajax = new BZW_Avatar_Ajax($this->core);
        $this->admin = new BZW_Avatar_Admin($this->core);
        $this->display = new BZW_Avatar_Display($this->core);
        
        // Initialize compatibility hooks
        $this->init_compatibility();
    }

    /**
     * Initialize WordPress/BuddyPress compatibility hooks
     */
    private function init_compatibility() {
        // Override WordPress core get_avatar functions for maximum compatibility
        add_filter('get_avatar_url', array($this, 'filter_get_avatar_url'), 10, 3);
        add_filter('get_avatar', array($this, 'filter_get_avatar'), 10, 6);
        
        // Inject avatar change button into BuddyBoss profile header
        add_action('wp_footer', array($this, 'inject_profile_button'));
        add_action('wp_head', array($this, 'add_profile_button_styles'));
    }

    /**
     * Filter get_avatar_url for WordPress compatibility
     */
    public function filter_get_avatar_url($url, $id_or_email, $args) {
        $user_id = $this->extract_user_id($id_or_email);
        
        if ($user_id) {
            $avatar_data = $this->core->get_user_avatar($user_id);
            if ($avatar_data && !empty($avatar_data['url'])) {
                return $avatar_data['url'];
            }
        }
        
        return $url;
    }

    /**
     * Filter get_avatar for WordPress compatibility
     */
    public function filter_get_avatar($avatar, $id_or_email, $size, $default, $alt, $args = array()) {
        $user_id = $this->extract_user_id($id_or_email);
        
        if ($user_id) {
            $avatar_data = $this->core->get_user_avatar($user_id);
            if ($avatar_data && !empty($avatar_data['url'])) {
                $alt_attr = esc_attr($alt ? $alt : $avatar_data['name']);
                $size_attr = intval($size);
                $class = isset($args['class']) ? esc_attr($args['class']) : 'avatar';
                
                return sprintf(
                    '<img src="%s" alt="%s" width="%d" height="%d" class="%s" />',
                    esc_url($avatar_data['url']),
                    $alt_attr,
                    $size_attr,
                    $size_attr,
                    $class
                );
            }
        }
        
        return $avatar;
    }

    /**
     * Extract user ID from various input types
     */
    private function extract_user_id($id_or_email) {
        $user_id = 0;
        
        if (is_numeric($id_or_email)) {
            $user_id = $id_or_email;
        } elseif (is_object($id_or_email) && isset($id_or_email->user_id)) {
            $user_id = $id_or_email->user_id;
        } elseif (is_string($id_or_email)) {
            $user = get_user_by('email', $id_or_email);
            if ($user) {
                $user_id = $user->ID;
            }
        }
        
        return $user_id;
    }

    /**
     * Get core instance (for external access if needed)
     */
    public function get_core() {
        return $this->core;
    }

    /**
     * Inject avatar change button into BuddyBoss profile header
     */
    public function inject_profile_button() {
        // Only on profile pages and for logged-in users viewing their own profile
        if (!bp_is_user() || !is_user_logged_in() || bp_displayed_user_id() !== get_current_user_id()) {
            return;
        }
        ?>
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            // Target the BuddyBoss profile header
            var profileHeader = $('.profile-loop-header.profile-header h1.bb-profile-title');
            
            if (profileHeader.length) {
                // Create the avatar change button
                var avatarButton = $('<button class="bb-change-avatar-btn" style="margin-left: 15px; padding: 8px 16px; background: #007cba; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 13px; font-weight: 500;">Changer Avatar</button>');
                
                // Add click handler
                avatarButton.on('click', function(e) {
                    e.preventDefault();
                    // Trigger the existing modal
                    if (typeof window.bbAvatarModal !== 'undefined') {
                        window.bbAvatarModal.show();
                    } else {
                        // Fallback: trigger existing modal code
                        $('#bb-avatar-modal').show();
                    }
                });
                
                // Inject button after the title
                profileHeader.after(avatarButton);
            }
        });
        </script>
        <?php
    }

    /**
     * Add profile button styles
     */
    public function add_profile_button_styles() {
        // Only on profile pages
        if (!bp_is_user()) {
            return;
        }
        ?>
        <style type="text/css">
        .bb-change-avatar-btn {
            transition: all 0.2s ease;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .bb-change-avatar-btn:hover {
            background: #005a87 !important;
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        .profile-loop-header.profile-header {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }
        </style>
        <?php
    }
}

// Initialize the avatar selector when BuddyPress is available
if (class_exists('BuddyPress') || function_exists('buddypress')) {
    new BZW_BuddyBoss_Avatar_Selector();
}

/**
 * Helper function to get user's selected avatar (for external use)
 */
function bb_get_user_selected_avatar($user_id) {
    static $instance = null;
    if ($instance === null) {
        $instance = new BZW_Avatar_Core();
    }
    return $instance->get_user_avatar($user_id);
}

