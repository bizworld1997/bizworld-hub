<?php
/**
 * Testing functions for the new BuddyPanel Menu system
 * Add these to functions.php temporarily to test the refactor
 */

// Only load in development/testing
if (defined('WP_DEBUG') && WP_DEBUG) {
    
    /**
     * Test the menu builder directly
     * Usage: Visit /wp-admin/admin-ajax.php?action=test_menu_builder
     */
    add_action('wp_ajax_test_menu_builder', 'bzw_test_menu_builder');
    add_action('wp_ajax_nopriv_test_menu_builder', 'bzw_test_menu_builder');
    
    function bzw_test_menu_builder() {
        if (!current_user_can('manage_options')) {
            wp_die('Access denied');
        }
        
        require_once get_template_directory() . '/core/components/menu-builder.php';
        
        $menu_builder = new BZW_Menu_Builder();
        $menu_data = $menu_builder->build_menu();
        
        echo '<h2>Menu Data for Current User</h2>';
        echo '<pre>';
        print_r($menu_data);
        echo '</pre>';
        
        echo '<h2>Rendered HTML</h2>';
        echo '<div style="background: #0e0f53; padding: 20px; color: white;">';
        echo $menu_builder->render_menu_html($menu_data);
        echo '</div>';
        
        die();
    }
    
    /**
     * Compare old vs new menu performance
     */
    add_action('wp_ajax_compare_menu_performance', 'bzw_compare_menu_performance');
    
    function bzw_compare_menu_performance() {
        if (!current_user_can('manage_options')) {
            wp_die('Access denied');
        }
        
        // Test new system
        $start_time = microtime(true);
        $start_queries = get_num_queries();
        
        require_once get_template_directory() . '/core/components/menu-builder.php';
        $menu_builder = new BZW_Menu_Builder();
        $menu_data = $menu_builder->build_menu();
        $html = $menu_builder->render_menu_html($menu_data);
        
        $new_time = microtime(true) - $start_time;
        $new_queries = get_num_queries() - $start_queries;
        
        echo '<h2>Menu Performance Comparison</h2>';
        echo '<h3>New System (Server-rendered)</h3>';
        echo '<p>Time: ' . round($new_time * 1000, 2) . 'ms</p>';
        echo '<p>Database Queries: ' . $new_queries . '</p>';
        echo '<p>HTML Length: ' . strlen($html) . ' characters</p>';
        
        // Test cache hit
        $start_time = microtime(true);
        $start_queries = get_num_queries();
        
        $menu_data_cached = $menu_builder->build_menu();
        
        $cached_time = microtime(true) - $start_time;
        $cached_queries = get_num_queries() - $start_queries;
        
        echo '<h3>Cached Request</h3>';
        echo '<p>Time: ' . round($cached_time * 1000, 2) . 'ms</p>';
        echo '<p>Database Queries: ' . $cached_queries . '</p>';
        
        die();
    }
    
    /**
     * Test role switching
     */
    add_action('wp_ajax_test_role_menus', 'bzw_test_role_menus');
    
    function bzw_test_role_menus() {
        if (!current_user_can('manage_options')) {
            wp_die('Access denied');
        }
        
        require_once get_template_directory() . '/core/components/menu-builder.php';
        
        $roles_to_test = array('administrator', 'educator', 'student');
        
        foreach ($roles_to_test as $role) {
            echo '<h2>Menu for ' . ucfirst($role) . '</h2>';
            
            // Create temporary user with specific role
            $temp_user = new WP_User();
            $temp_user->roles = array($role);
            
            // Override current user temporarily
            $original_user = wp_get_current_user();
            global $current_user;
            $current_user = $temp_user;
            
            $menu_builder = new BZW_Menu_Builder();
            $menu_data = $menu_builder->build_menu();
            
            echo '<h3>Collections:</h3>';
            echo '<pre>' . print_r($menu_data['collections'], true) . '</pre>';
            
            echo '<h3>UI Mode:</h3>';
            echo '<pre>' . print_r($menu_data['ui_mode'], true) . '</pre>';
            
            // Restore original user
            $current_user = $original_user;
        }
        
        die();
    }
    
    /**
     * Add admin menu for testing
     */
    add_action('admin_menu', 'bzw_add_menu_test_page');
    
    function bzw_add_menu_test_page() {
        add_submenu_page(
            'themes.php',
            'Test BuddyPanel Menu',
            'Test Menu System',
            'manage_options',
            'test-buddy-menu',
            'bzw_render_menu_test_page'
        );
    }
    
    function bzw_render_menu_test_page() {
        ?>
        <div class="wrap">
            <h1>BuddyPanel Menu Testing</h1>
            
            <div class="card">
                <h2>Quick Tests</h2>
                <p>
                    <a href="<?php echo admin_url('admin-ajax.php?action=test_menu_builder'); ?>" 
                       class="button button-primary" target="_blank">
                        Test Menu Builder
                    </a>
                    
                    <a href="<?php echo admin_url('admin-ajax.php?action=compare_menu_performance'); ?>" 
                       class="button button-secondary" target="_blank">
                        Performance Test
                    </a>
                    
                    <a href="<?php echo admin_url('admin-ajax.php?action=test_role_menus'); ?>" 
                       class="button button-secondary" target="_blank">
                        Test Different Roles
                    </a>
                </p>
            </div>
            
            <div class="card">
                <h2>Manual Testing Checklist</h2>
                <ul>
                    <li>✓ Admin users see all collections</li>
                    <li>✓ Educators see management tools</li>
                    <li>✓ Students see simplified interface</li>
                    <li>✓ Multi-group users get dropdown</li>
                    <li>✓ Single-group users get streamlined view</li>
                    <li>✓ Menu caching works</li>
                    <li>✓ JavaScript interactions work</li>
                    <li>✓ User preferences are saved</li>
                </ul>
            </div>
            
            <div class="card">
                <h2>Clear Caches</h2>
                <p>
                    <button onclick="clearMenuCache()" class="button">Clear All Menu Caches</button>
                </p>
            </div>
        </div>
        
        <script>
        function clearMenuCache() {
            if (confirm('Clear all menu caches?')) {
                jQuery.post(ajaxurl, {
                    action: 'bzw_clear_menu_cache',
                    nonce: '<?php echo wp_create_nonce('bzw_clear_cache'); ?>'
                }, function(response) {
                    if (response.success) {
                        alert('Caches cleared!');
                    } else {
                        alert('Error clearing caches');
                    }
                });
            }
        }
        </script>
        <?php
    }
}
