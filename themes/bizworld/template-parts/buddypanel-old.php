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

?>
<div class="bb-buddypanel" style="width:350px; background: #0e0f53; color: white; padding: 20px; min-height: 100vh;">
    
    <div style="background: rgba(255,255,255,0.1); padding: 15px; border-radius: 8px; margin-bottom: 20px;">
        <h3>Debug Information:</h3>
        <p><strong>User:</strong> <?php echo esc_html(wp_get_current_user()->display_name); ?></p>
        <p><strong>User ID:</strong> <?php echo get_current_user_id(); ?></p>
        <p><strong>Template:</strong> /template-parts/buddypanel.php</p>
        <p><strong>Time:</strong> <?php echo date('Y-m-d H:i:s'); ?></p>
        <p><strong>Theme:</strong> <?php echo get_template(); ?></p>
    </div>
    
    <div style="background: rgba(0,255,0,0.1); padding: 15px; border-radius: 8px;">
        <h3>Next Steps:</h3>
        <p>✅ Template override is working</p>
        <p>⏳ Now we can implement the menu builder</p>
        <p>⏳ Add proper styling</p>
        <p>⏳ Test with different user roles</p>
    </div>
</div>
