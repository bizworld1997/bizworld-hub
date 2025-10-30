<?php
/**
 * Commons Class
 * 
 * Contains common utility functions for the checkout wizard component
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
 * Class for common utility functions
 */
class BZW_Commons {
    /**
     * Log message to a file in the project folder
     * 
     * @param string|array $message The message to log
     * @param string $context Optional context identifier
     * @param string $log_file Optional log file path
     */
    public static function log_message($message, $context = '', $log_file = '') {
        // Skip logging - we're disabling logs as requested
        return;
        
        if (empty($log_file)) {
            $log_file = dirname(__DIR__) . '/checkout-wizard.log';
        }
        
        $date = date('Y-m-d H:i:s');
        $entry = "[$date]" . ($context ? " [$context]" : "") . " " . (is_array($message) || is_object($message) ? print_r($message, true) : $message) . "\n";
        file_put_contents($log_file, $entry, FILE_APPEND);
    }
    
    /**
     * Log purchase info to a dedicated log file
     * Logs access type, user ID, email, and purchase details
     * 
     * @param array $info Key-value info to log
     */
    public static function log_purchase_info($info) {
        $log_dir = dirname(__DIR__);
        $log_file = $log_dir . '/purchase-debug.log';
        $timestamp = date('Y-m-d H:i:s');
        $log_entry = "[$timestamp] " . json_encode($info) . "\n";
        file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
    }

    

    /**
     * Get subscription status for a group
     * 
     * @param int $group_id The group ID
     * @return array Subscription status information
     */
    public static function get_subscription_status($group_id) {
        $subscription_start = groups_get_groupmeta($group_id, 'subscription_start', true);
        $subscription_end = groups_get_groupmeta($group_id, 'subscription_end', true);
        $subscription_status = groups_get_groupmeta($group_id, 'subscription_status', true);
        
        $now = current_time('timestamp');
        $end = !empty($subscription_end) ? strtotime($subscription_end) : 0;
        
        // Calculate days remaining
        $days_remaining = 0;
        if ($end > 0) {
            $days_remaining = max(0, ceil(($end - $now) / (60 * 60 * 24)));
        }
        
        // Determine status if not explicitly set
        if (empty($subscription_status)) {
            if (empty($subscription_end) || $end === 0) {
                $subscription_status = 'unlimited';
            } elseif ($days_remaining > 0) {
                $subscription_status = 'active';
            } else {
                $subscription_status = 'expired';
            }
        }
        
        return array(
            'start' => $subscription_start,
            'end' => $subscription_end,
            'status' => $subscription_status,
            'days_remaining' => $days_remaining,
            'is_expired' => ($days_remaining === 0 && !empty($subscription_end)),
            'is_expiring_soon' => ($days_remaining > 0 && $days_remaining <= 30),
        );
    }
}
