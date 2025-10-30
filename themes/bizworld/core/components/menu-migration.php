<?php
/**
 * Migration script for BuddyPanel Menu Refactor
 * Run this script after deploying the new menu system to ensure proper setup
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class BZW_Menu_Migration {
    
    public function __construct() {
        add_action('admin_init', array($this, 'maybe_run_migration'));
        add_action('wp_ajax_bzw_clear_menu_cache', array($this, 'clear_menu_cache'));
        add_action('admin_notices', array($this, 'show_migration_notice'));
    }
    
    /**
     * Check if migration needs to run
     */
    public function maybe_run_migration() {
        $migration_version = get_option('bzw_menu_migration_version', '0');
        
        if (version_compare($migration_version, '1.0', '<')) {
            $this->run_migration();
            update_option('bzw_menu_migration_version', '1.0');
        }
    }
    
    /**
     * Run the actual migration
     */
    private function run_migration() {
        // Clear any existing menu caches
        $this->clear_all_menu_caches();
        
        // Pre-warm cache for active users
        $this->prewarm_menu_caches();
        
        // Log the migration
        error_log('BZW Menu Migration completed successfully');
    }
    
    /**
     * Clear all menu caches
     */
    public function clear_all_menu_caches() {
        global $wpdb;
        
        // Get all user IDs
        $user_ids = $wpdb->get_col("SELECT ID FROM {$wpdb->users}");
        
        foreach ($user_ids as $user_id) {
            wp_cache_delete('menu_' . $user_id, 'bzw_menus');
        }
        
        // Also clear any persistent object cache
        if (function_exists('wp_cache_flush_group')) {
            wp_cache_flush_group('bzw_menus');
        }
    }
    
    /**
     * Pre-warm caches for recently active users
     */
    private function prewarm_menu_caches() {
        global $wpdb;
        
        // Get users active in the last 7 days
        $recent_users = $wpdb->get_results("
            SELECT DISTINCT user_id 
            FROM {$wpdb->usermeta} 
            WHERE meta_key = 'last_activity' 
            AND meta_value > DATE_SUB(NOW(), INTERVAL 7 DAY)
            LIMIT 100
        ");
        
        foreach ($recent_users as $user_data) {
            $original_user = wp_get_current_user();
            wp_set_current_user($user_data->user_id);
            
            // Build menu to populate cache
            if (class_exists('BZW_Menu_Builder')) {
                $menu_builder = new BZW_Menu_Builder();
                $menu_builder->build_menu();
            }
            
            // Restore original user
            wp_set_current_user($original_user->ID);
        }
    }
    
    /**
     * AJAX handler to clear menu cache
     */
    public function clear_menu_cache() {
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }
        
        check_ajax_referer('bzw_clear_cache', 'nonce');
        
        $this->clear_all_menu_caches();
        
        wp_send_json_success(array('message' => 'Menu cache cleared successfully'));
    }
    
    /**
     * Show admin notice about the migration
     */
    public function show_migration_notice() {
        if (!current_user_can('manage_options')) {
            return;
        }
        
        $migration_version = get_option('bzw_menu_migration_version', '0');
        
        if (version_compare($migration_version, '1.0', '>=')) {
            // Show success notice for 7 days after migration
            $migration_time = get_option('bzw_menu_migration_time', 0);
            if (time() - $migration_time < 7 * DAY_IN_SECONDS) {
                ?>
                <div class="notice notice-success is-dismissible">
                    <p>
                        <strong>BuddyPanel Menu Refactor Complete!</strong> 
                        The navigation system has been successfully updated to use server-side rendering.
                        <a href="#" onclick="bzwClearMenuCache(); return false;">Clear Menu Cache</a>
                    </p>
                </div>
                <script>
                function bzwClearMenuCache() {
                    if (confirm('Are you sure you want to clear all menu caches?')) {
                        jQuery.post(ajaxurl, {
                            action: 'bzw_clear_menu_cache',
                            nonce: '<?php echo wp_create_nonce('bzw_clear_cache'); ?>'
                        }, function(response) {
                            if (response.success) {
                                alert('Menu cache cleared successfully!');
                                location.reload();
                            }
                        });
                    }
                }
                </script>
                <?php
            }
        }
    }
}

// Initialize migration
new BZW_Menu_Migration();

/**
 * Helper function to manually clear menu cache for a specific user
 */
function bzw_clear_user_menu_cache($user_id) {
    wp_cache_delete('menu_' . $user_id, 'bzw_menus');
}

/**
 * Helper function to clear all menu caches (for use in other code)
 */
function bzw_clear_all_menu_caches() {
    $migration = new BZW_Menu_Migration();
    $migration->clear_all_menu_caches();
}
