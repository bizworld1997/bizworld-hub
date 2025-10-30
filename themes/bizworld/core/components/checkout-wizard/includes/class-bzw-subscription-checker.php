<?php
/**
 * Subscription Checker Class
 * 
 * Handles subscription status checking and redirection
 * 
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class BZW_Subscription_Checker {
    /**
     * Instance of this class
     * 
     * @var BZW_Subscription_Checker
     */
    private static $instance = null;

    /**
     * Constructor
     */
    private function __construct() {
        $this->init_hooks();
    }

    /**
     * Get instance of this class
     * 
     * @return BZW_Subscription_Checker
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // Check subscription status before allowing access to group content
        add_action('bp_before_group_body', array($this, 'check_group_subscription_status'));
    }

    /**
     * Check subscription status for a group
     * If expired, redirect to my-subscriptions page
     */
    public function check_group_subscription_status() {
        // Only run on group pages
        if (!bp_is_group()) {
            return;
        }
        
        // Get current group
        $group_id = bp_get_current_group_id();
        if (empty($group_id)) {
            return;
        }
        
        // Get collection type to determine if this is a school or classroom
        $collection_type = groups_get_groupmeta($group_id, 'collection_type', true);
        
        // If this is a classroom, check its subscription status
        if ($collection_type === 'school_classroom' || $collection_type === 'classroom') {
            $subscription_status = BZW_Commons::get_subscription_status($group_id);
            
            if ($subscription_status['is_expired']) {
                // Classroom subscription is expired, redirect to my-subscriptions page
                wp_redirect(home_url('/my-subscriptions/?expired=1&group_id=' . $group_id . '&group_type=classroom'));
                exit;
            }
        }
        // Schools no longer have subscription checks - they are always accessible
        // Individual classroom access is controlled by their own subscriptions
    }
}

// Initialize the class
BZW_Subscription_Checker::get_instance();
