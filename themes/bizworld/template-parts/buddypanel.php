<?php
/**
 * BuddyPanel Template for BuddyBoss Theme Child Theme
 * This file overrides the default BuddyBoss panel functionality
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Only show for logged-in users
if (!is_user_logged_in()) {
    return;
}

// Initialize menu builder
try {
    $menu_builder = new BZW_Menu_Builder();
    $menu_data = $menu_builder->build_menu();
} catch (Exception $e) {
    error_log('BuddyPanel Menu Builder Error: ' . $e->getMessage());
    // Fallback to empty menu data
    $menu_data = [
        'user_access' => 'guest',
        'exception' => $e->getMessage(),
        'collections' => [
            'schools' => [],
            'programs' => [],
            'cohorts' => [],
            'classrooms' => []
        ],
        'components' => [],
        'ui_mode' => [
            'single_group' => false, 
            'total_groups' => 0,
            'is_admin' => current_user_can('administrator'),
            'primary_group' => null
        ]
    ];
}
?>

<aside class="buddypanel <?php echo esc_attr( buddyboss_theme_get_option( 'buddypanel_toggle' ) ? 'buddypanel--toggle-on' : 'buddypanel--toggle-off' ); ?>">
    <div class="buddypanel-inner">
        
        <div class="buddypanel-content">
            <?php if (defined('WP_DEBUG') ): ?>
                <div class="debug-info" style="background: #333; color: #fff; padding: 10px; font-size: 11px; margin-bottom: 10px;">
                    <strong>Debug Info:</strong><br>
                    User Access: <?php echo esc_html($menu_data['user_access']); ?><br>
                    Is Admin: <?php echo $menu_data['ui_mode']['is_admin'] ? 'Yes' : 'No'; ?><br>
                    Total Groups: <?php echo esc_html($menu_data['ui_mode']['total_groups']); ?><br>
                    Schools: <?php echo count($menu_data['collections']['schools'] ?? []); ?><br>
                    Programs: <?php echo count($menu_data['collections']['programs'] ?? []); ?><br>
                    Cohorts: <?php echo count($menu_data['collections']['cohorts'] ?? []); ?><br>
                    Classrooms: <?php echo count($menu_data['collections']['classrooms'] ?? []); ?><br>
                </div>
                
            <?php endif; ?>
            
            <?php
            // Render the menu using the menu builder
            if (method_exists($menu_builder, 'render_menu_html')) {
                echo $menu_builder->render_menu_html($menu_data);
            } else {
                // Fallback content
                echo '<div class="fallback-menu">';
                echo '<p>Menu system initializing...</p>';
                echo '</div>';
            }
            
            ?>
        </div>
    </div>
</aside>