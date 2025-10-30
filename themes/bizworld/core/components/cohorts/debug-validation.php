<?php
/**
 * Debug and Test Activity Validation
 * Add this to your functions.php temporarily for testing
 */

// Test if the system is loading
add_action('init', function() {
    if (current_user_can('manage_options')) {
        error_log('BB Activity Validation Debug: System check at init');
        error_log('BB Activity Validation Debug: BB_Activity_Validation_System exists: ' . (class_exists('BB_Activity_Validation_System') ? 'YES' : 'NO'));
        error_log('BB Activity Validation Debug: BB_Activity_Validator exists: ' . (class_exists('BB_Activity_Validator') ? 'YES' : 'NO'));
        error_log('BB Activity Validation Debug: BuddyPress Activity exists: ' . (class_exists('BP_Activity_Activity') ? 'YES' : 'NO'));
    }
});

// Test validation logic
add_action('bp_loaded', function() {
    if (current_user_can('manage_options')) {
        error_log('BB Activity Validation Debug: BuddyPress loaded, testing validation');
        
        // Check if our hooks are attached
        global $wp_filter;
        if (isset($wp_filter['bp_activity_before_save'])) {
            error_log('BB Activity Validation Debug: bp_activity_before_save hooks: ' . print_r(array_keys($wp_filter['bp_activity_before_save']->callbacks), true));
        }
    }
});

// Hook to see all activity saves
add_action('bp_activity_before_save', function($activity) {
    error_log('BB Activity Validation Debug: Activity save detected - User: ' . ($activity->user_id ?? 'unknown') . ', Component: ' . ($activity->component ?? 'unknown') . ', Group: ' . ($activity->item_id ?? 'unknown'));
}, 999);

// Test function to manually trigger validation
function bb_test_manual_validation() {
    if (!current_user_can('manage_options')) {
        return 'Unauthorized';
    }
    
    // Create a fake activity object
    $activity = new stdClass();
    $activity->component = 'groups';
    $activity->user_id = get_current_user_id();
    $activity->item_id = 1; // Replace with actual group ID
    $activity->content = 'Test validation content';
    $activity->type = 'activity_update';
    
    $validator = new BB_Activity_Validator();
    $validator->check_and_hold_activity($activity);
    
    return 'Test completed - check error logs';
}

// Add admin action to test
add_action('wp_ajax_bb_test_validation', function() {
    $result = bb_test_manual_validation();
    wp_die($result);
});
