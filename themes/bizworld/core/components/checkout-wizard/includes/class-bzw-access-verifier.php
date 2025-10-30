<?php
/**
 * Access Verifier Class
 * 
 * Checks if users have valid access to schools and classrooms.
 * 
 * @package BizWorld
 * @subpackage Checkout_Wizard
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Access Verifier class for checking subscription status
 * 
 * @since 1.0.0
 */
class BZW_Access_Verifier {
    /**
     * Instance of this class
     *
     * @var object
     */
    private static $instance = null;
    
    /**
     * Constructor
     */
    private function __construct() {
        // Initialize hooks
        $this->init_hooks();
    }
    
    /**
     * Get the instance of this class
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
        // Check access before displaying a group
        add_action('bp_before_group_body', array($this, 'verify_group_access'));
        
        // Filter to check if a user has access to a group
        add_filter('bp_user_can_access_group', array($this, 'filter_group_access'), 10, 3);
        
        // Add an admin notice for upcoming subscription expirations
        add_action('admin_notices', array($this, 'show_subscription_expiration_notice'));
        
        // Add a user-facing notice about subscription expiration
        add_action('bp_before_group_header', array($this, 'show_user_subscription_notice'));
    }
    
    /**
     * Verify access to a group (school or classroom)
     */
    public function verify_group_access() {
        // If not logged in, no need to check
        if (!is_user_logged_in()) {
            return;
        }
        
        $group_id = bp_get_current_group_id();
        if (!$group_id) {
            return;
        }
        
        $user_id = get_current_user_id();
        
        // Skip for site administrators
        if (current_user_can('administrator')) {
            return;
        }
        
        // Check if this is a regular school or classroom
        $collection_type = groups_get_groupmeta($group_id, 'collection_type', true);
        if ($collection_type !== 'regular_school' && $collection_type !== 'school_classroom') {
            return;
        }
        
        // Check subscription status
        $has_access = $this->user_has_valid_subscription($user_id, $group_id);
        
        if (!$has_access) {
            // Redirect to a subscription expired page
            $redirect_url = home_url('/my-subscriptions/');
            wp_redirect($redirect_url);
            exit;
        }
    }
    
    /**
     * Filter to check if a user has access to a group
     * 
     * @param bool $can_access Whether the user can access the group
     * @param int $user_id The user ID
     * @param BP_Groups_Group $group The group object
     * @return bool Modified access status
     */
    public function filter_group_access($can_access, $user_id, $group) {
        // If already denied access or is admin, don't change
        if (!$can_access || current_user_can('administrator')) {
            return $can_access;
        }
        
        // Check if this is a regular school or classroom
        $collection_type = groups_get_groupmeta($group->id, 'collection_type', true);
        if ($collection_type !== 'regular_school' && $collection_type !== 'school_classroom') {
            return $can_access;
        }
        
        // Check subscription status
        return $this->user_has_valid_subscription($user_id, $group->id);
    }
    
    /**
     * Check if a user has a valid subscription for a group
     * 
     * @param int $user_id The user ID
     * @param int $group_id The group ID
     * @return bool Whether the user has a valid subscription
     */
    public function user_has_valid_subscription($user_id, $group_id) {
        // Log function for debugging
        $log_function = function_exists('bzw_log') ? 'bzw_log' : function($message, $title = '') {
            error_log(($title ? "[$title] " : '') . $message);
        };
        
        // Check if user is a member of the group
        if (!groups_is_user_member($user_id, $group_id)) {
            $log_function("User $user_id is not a member of group $group_id", "SUBSCRIPTION");
            return false;
        }
        
        // Get subscription end date
        $subscription_end = groups_get_groupmeta($group_id, 'subscription_end', true);
        $subscription_status = groups_get_groupmeta($group_id, 'subscription_status', true);
        
        // If no subscription data or status is not active, default to checking if user is a member
        if (empty($subscription_end) || $subscription_status !== 'active') {
            $log_function("No subscription data or inactive status for group $group_id", "SUBSCRIPTION");
            return true;
        }
        
        // Check if subscription is still valid
        $now = current_time('mysql');
        $is_valid = strtotime($subscription_end) > strtotime($now);
        
        $log_function("Subscription for group $group_id " . ($is_valid ? "is valid" : "has expired") . 
            " (ends: $subscription_end, now: $now)", "SUBSCRIPTION");
        
        return $is_valid;
    }
    
    /**
     * Show a notice to admins about upcoming subscription expirations
     */
    public function show_subscription_expiration_notice() {
        // Only show to administrators
        if (!current_user_can('administrator')) {
            return;
        }
        
        // Get groups with subscriptions expiring in the next 30 days
        global $wpdb;
        $meta_table = $wpdb->prefix . 'bp_groups_groupmeta';
        
        $thirty_days_from_now = date('Y-m-d H:i:s', strtotime('+30 days'));
        $now = current_time('mysql');
        
        $query = $wpdb->prepare(
            "SELECT group_id, meta_value FROM $meta_table 
            WHERE meta_key = 'subscription_end' 
            AND meta_value > %s 
            AND meta_value < %s 
            LIMIT 10",
            $now,
            $thirty_days_from_now
        );
        
        $expiring_groups = $wpdb->get_results($query);
        
        if (!empty($expiring_groups)) {
            echo '<div class="notice notice-warning is-dismissible">';
            echo '<p><strong>BizWorld Subscription Alert:</strong> The following schools/classrooms have subscriptions expiring soon:</p>';
            echo '<ul>';
            
            foreach ($expiring_groups as $group) {
                $group_obj = groups_get_group($group->group_id);
                $days_left = ceil((strtotime($group->meta_value) - current_time('timestamp')) / (60 * 60 * 24));
                
                echo '<li>';
                echo '<a href="' . bp_get_group_permalink($group_obj) . '">' . $group_obj->name . '</a> - ';
                echo 'Expires in ' . $days_left . ' days (' . date('F j, Y', strtotime($group->meta_value)) . ')';
                echo '</li>';
            }
            
            echo '</ul>';
            echo '<p>Please contact these customers about renewal options.</p>';
            echo '</div>';
        }
    }
    
    /**
     * Show a notice to users about their subscription status
     */
    public function show_user_subscription_notice() {
        // Only show to group members
        if (!is_user_logged_in() || !bp_is_group()) {
            return;
        }
        
        $group_id = bp_get_current_group_id();
        $user_id = get_current_user_id();
        
        // Skip for administrators
        if (current_user_can('administrator')) {
            return;
        }
        
        // Only show for members
        if (!groups_is_user_member($user_id, $group_id)) {
            return;
        }
        
        // Check if subscription is expiring soon
        $subscription_end = groups_get_groupmeta($group_id, 'subscription_end', true);
        
        if (empty($subscription_end)) {
            return;
        }
        
        $days_left = ceil((strtotime($subscription_end) - current_time('timestamp')) / (60 * 60 * 24));
        
        // Show warning if less than 30 days remain
        if ($days_left > 0 && $days_left <= 30) {
            echo '<div class="subscription-notice subscription-expiring" style="background:#fff3cd;padding:10px;border-left:5px solid #ffecb5;margin:10px 0;border-radius:4px;">';
            echo '<p style="margin:0;color:#856404;"><strong>Subscription Notice:</strong> Your access to this ' . 
                (groups_get_groupmeta($group_id, 'collection_type', true) === 'regular_school' ? 'school' : 'classroom') . 
                ' will expire in ' . $days_left . ' days. You can renew it from my subscription page.</p>';
            echo '</div>';
        }
        // Show expired notice if subscription has ended
        elseif ($days_left <= 0) {
            echo '<div class="subscription-notice subscription-expired" style="background:#f8d7da;padding:10px;border-left:5px solid #f5c2c7;margin:10px 0;border-radius:4px;">';
            echo '<p style="margin:0;color:#842029;"><strong>Subscription Expired:</strong> Your access to this ' . 
                (groups_get_groupmeta($group_id, 'collection_type', true) === 'regular_school' ? 'school' : 'classroom') . 
                ' has expired. You can renew it from my subscription page.</p>';
            echo '</div>';
        }

    }
    
    /**
     * Extend a group's subscription
     * 
     * @param int $group_id The group ID
     * @param int $days Number of days to extend (default: 365 for 1 year)
     * @return bool Whether the extension was successful
     */
    public function extend_subscription($group_id, $days = 365) {
        // Get current subscription end date
        $subscription_end = groups_get_groupmeta($group_id, 'subscription_end', true);
        
        // If no end date exists, set it from current time
        if (empty($subscription_end)) {
            $new_end = date('Y-m-d H:i:s', strtotime("+$days days"));
        } else {
            // Add days to existing end date
            $new_end = date('Y-m-d H:i:s', strtotime($subscription_end . " +$days days"));
        }
        
        // Update subscription metadata
        groups_update_groupmeta($group_id, 'subscription_end', $new_end);
        groups_update_groupmeta($group_id, 'subscription_status', 'active');
        
        // Log the extension
        $log_function = function_exists('bzw_log') ? 'bzw_log' : function($message, $title = '') {
            error_log(($title ? "[$title] " : '') . $message);
        };
        
        $log_function("Extended subscription for group $group_id by $days days. New end date: $new_end", "SUBSCRIPTION");
        
        return true;
    }
    
    /**
     * Get days remaining in subscription
     * 
     * @param int $group_id The group ID
     * @return int|false Number of days remaining or false if no subscription
     */
    public function get_subscription_days_remaining($group_id) {
        // Get subscription end date
        $subscription_end = groups_get_groupmeta($group_id, 'subscription_end', true);
        
        if (empty($subscription_end)) {
            return false;
        }
        
        $now = current_time('timestamp');
        $end = strtotime($subscription_end);
        
        // Calculate days remaining
        $days_remaining = ceil(($end - $now) / (60 * 60 * 24));
        
        return max(0, $days_remaining);
    }
}

// Initialize the class
BZW_Access_Verifier::get_instance();
