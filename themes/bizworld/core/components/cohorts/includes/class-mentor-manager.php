<?php
/**
 * MentorManager Class - Fixed Version with Proper LearnDash Integration
 * Handles mentor creation, deletion, and business assignment
 *
 * @package BizWorld
 */

if (!defined('ABSPATH')) {
    exit;
}

class MentorManager {
    private $wpdb;

    public function __construct() {
        global $wpdb;
        $this->wpdb = $wpdb;
        
        // Add error handling and debugging
        add_action('wp_ajax_create_mentor', array($this, 'create_mentor'));
        add_action('wp_ajax_delete_mentor', array($this, 'delete_mentor'));
        add_action('wp_ajax_assign_mentor_to_business', array($this, 'assign_mentor_to_business'));
        add_action('wp_ajax_remove_mentor_from_business', array($this, 'remove_mentor_from_business'));
        add_action('wp_ajax_bzw_get_business_mentors', array($this, 'get_business_mentors'));
        add_action('wp_ajax_bzw_search_users', array($this, 'search_users'));
    }

        /**
     * Create a new mentor - makes them MOD in cohort and USER in cohort's LearnDash group
     */
    public function create_mentor() {
        try {
            $this->log_to_bizchaos("=== Starting create_mentor process ===\n");
            
            if (!$this->validate_mentor_creation_request()) {
                $this->log_to_bizchaos("ERROR: Mentor creation request validation failed\n");
                wp_send_json_error(['message' => 'Failed to create the mentor.']);
                return;
            }
            $this->log_to_bizchaos("SUCCESS: Mentor creation request validation passed\n");

            $mentor_data = $this->prepare_mentor_data();
            $this->log_to_bizchaos("PREPARED DATA: cohort_id={$mentor_data['cohort_id']}, username={$mentor_data['username']}, email={$mentor_data['email']}\n");
            
            $mentor_id = $this->create_mentor_user($mentor_data);

            if (is_wp_error($mentor_id)) {
                $this->log_to_bizchaos("ERROR: Failed to create mentor user - " . $mentor_id->get_error_message() . "\n");
                wp_send_json_error(['message' => 'Failed to create mentor. ' . $mentor_id->get_error_message()]);
                return;
            }
            $this->log_to_bizchaos("SUCCESS: Mentor user created with ID: {$mentor_id}\n");

            $this->setup_mentor_in_cohort($mentor_id, $mentor_data['cohort_id']);
            $this->send_creation_success_response($mentor_id, $mentor_data);
            
            $this->log_to_bizchaos("=== create_mentor process COMPLETED SUCCESSFULLY ===\n\n");
            
        } catch (Exception $e) {
            $this->log_to_bizchaos("EXCEPTION in create_mentor: " . $e->getMessage() . "\n");
            $this->log_to_bizchaos("=== create_mentor process FAILED WITH EXCEPTION ===\n\n");
            error_log('MentorManager create_mentor error: ' . $e->getMessage());
            wp_send_json_error(['message' => 'An error occurred while creating the mentor.']);
        } catch (Error $e) {
            $this->log_to_bizchaos("EXCEPTION in create_mentor: " . $e->getMessage() . "\n");
            $this->log_to_bizchaos("=== create_mentor process FAILED WITH EXCEPTION ===\n\n");
            error_log('MentorManager create_mentor error: ' . $e->getMessage());
            wp_send_json_error([
                'message'   => 'An error occurred while creating the mentor.',
                'Error'     => [
                    'msg'   => $e->getMessage()
                ]
            ]);
        }
    }
/**
 * Delete a mentor - removes from ALL groups and deletes user completely
 */
public function delete_mentor() {
    try {
        if (!check_ajax_referer('delete_mentor', 'nonce', false)) {
            wp_send_json_error(__('Invalid nonce', 'bzw-theme'));
            return;
        }

        $mentor_id = intval($_POST['mentor_id'] ?? 0);
        
        if (!$mentor_id || !$this->is_mentor($mentor_id)) {
            wp_send_json_error(__('Invalid mentor', 'bzw-theme'));
            return;
        }
        $cohort_id = intval($_POST['cohort_id'] ?? 0);

        if(!$cohort_id || $cohort_id == 0){
            wp_send_json_error(__('Invalid Cohort Number', 'bzw_theme'));
            return;
        }

        // Remove from all BP groups first
        if (function_exists('groups_get_user_groups')) {
            $groups = groups_get_user_groups($mentor_id);
            if ($groups && isset($groups['groups'])) {
                foreach ($groups['groups'] as $group_id) {
                    groups_remove_member($mentor_id, $group_id);
                }
            }
        }

        // THIS is where we remove from ALL LearnDash groups (because we're deleting the user)
        $this->remove_from_all_learndash_groups_properly($mentor_id);

        // Delete the user completely
        if (wp_delete_user($mentor_id)) {
            do_action('bzw_mentor_removed_from_cohort', $mentor_id, $cohort_id);
            wp_send_json_success(__('Mentor deleted successfully', 'bzw-theme'));
        } else {
            wp_send_json_error(__('Failed to delete mentor', 'bzw-theme'));
        }
        
    } catch (Exception $e) {
        error_log('MentorManager delete_mentor error: ' . $e->getMessage());
        wp_send_json_error(__('An error occurred while deleting the mentor.', 'bzw-theme'));
    } catch (Error $e) {
        error_log('MentorManager delete_mentor error: ' . $e->getMessage());
        wp_send_json_error([
            'message'   => __('An error occurred while deleting the mentor.', 'bzw-theme'),
            'Error'     => [
                'msg'   => $e->getMessage()
            ]
        ]);
    } catch (Throwable $e) {
        error_log('MentorManager delete_mentor error: ' . $e->getMessage());
        wp_send_json_error([
            'message'   => __('An error occurred while deleting the mentor.', 'bzw-theme'),
            'Error'     => [
                'msg'   => $e->getMessage()
            ]
        ]);
    }
}

    /**
     * Assign mentor to business - makes them ORGANIZER in business and LEADER in business's LearnDash group
     */
    public function assign_mentor_to_business() {
        try {
            if (!check_ajax_referer('manage_mentor_businesses', 'nonce', false)) {
                wp_send_json_error(__('Invalid nonce', 'bzw-theme'));
                return;
            }

            $mentor_id = intval($_POST['mentor_id'] ?? 0);
            $business_id = intval($_POST['business_id'] ?? 0);

            if (!$mentor_id || !$business_id || !$this->is_mentor($mentor_id)) {
                wp_send_json_error(__('Invalid parameters', 'bzw-theme'));
                return;
            }

            // Remove mentor from business first to reset roles
            if (function_exists('groups_is_user_member') && groups_is_user_member($mentor_id, $business_id)) {
                groups_remove_member($mentor_id, $business_id);
            }

            // Add mentor to business group
            if (!groups_join_group($business_id, $mentor_id)) {
                wp_send_json_error(__('Failed to add mentor to business', 'bzw-theme'));
                return;
            }

            // Make them ORGANIZER (admin) in the business
            if (function_exists('groups_promote_member')) {
                groups_promote_member($mentor_id, $business_id, 'admin');
            }
            bp_set_member_type($mentor_id, 'business-coach');
            // Make them LEADER in the associated LearnDash group
            $result = $this->make_learndash_group_leader_properly($mentor_id, $business_id);
            
            if (!$result) {
                error_log("Failed to make user {$mentor_id} leader of LearnDash group for business {$business_id}");
            }

            wp_send_json_success([
                'message' => __('Mentor assigned to business successfully', 'bzw-theme'),
                'learndash_result' => $result
            ]);
            
        } catch (Exception $e) {
            error_log('MentorManager assign_mentor_to_business error: ' . $e->getMessage());
            wp_send_json_error(__('An error occurred while assigning the mentor.', 'bzw-theme'));
        }
    }

/**
 * Remove mentor from business - ONLY removes from THIS business and its LearnDash group
 * Enhanced version with detailed error logging to custom log file
 */
public function remove_mentor_from_business() {
    // Ensure we can send JSON responses
    if (!wp_doing_ajax()) {
        $this->log_to_bizchaos("ERROR: remove_mentor_from_business called outside AJAX context\n");
        return;
    }
    
    try {
        $this->log_to_bizchaos("=== Starting remove_mentor_from_business process ===\n");
        
        // Validate nonce
        if (!check_ajax_referer('manage_mentor_businesses', 'nonce', false)) {
            $this->log_to_bizchaos("ERROR: Invalid nonce validation failed\n");
            wp_send_json_error(__('Invalid nonce', 'bzw-theme'));
            return;
        }
        $this->log_to_bizchaos("SUCCESS: Nonce validation passed\n");

        // Get and validate parameters
        $mentor_id = intval($_POST['mentor_id'] ?? 0);
        $business_id = intval($_POST['business_id'] ?? 0);
        
        $this->log_to_bizchaos("PARAMS: mentor_id={$mentor_id}, business_id={$business_id}\n");

        if (!$mentor_id || !$business_id) {
            $this->log_to_bizchaos("ERROR: Invalid parameters - mentor_id or business_id is empty\n");
            wp_send_json_error(__('Invalid parameters', 'bzw-theme'));
            return;
        }

        // Verify mentor exists and is actually a mentor
        $mentor_user = get_user_by('id', $mentor_id);
        if (!$mentor_user) {
            $this->log_to_bizchaos("ERROR: Mentor user {$mentor_id} does not exist\n");
            wp_send_json_error(__('Mentor user does not exist', 'bzw-theme'));
            return;
        }
        
        if (!$this->is_mentor($mentor_id)) {
            $this->log_to_bizchaos("WARNING: User {$mentor_id} is not a mentor role\n");
        }
        $this->log_to_bizchaos("SUCCESS: Mentor user {$mentor_id} exists and verified\n");

        // Verify business group exists
        if (function_exists('groups_get_group')) {
            $business_group = groups_get_group(array('group_id' => $business_id));
            if (!$business_group) {
                $this->log_to_bizchaos("ERROR: Business group {$business_id} does not exist\n");
                wp_send_json_error(__('Business group does not exist', 'bzw-theme'));
                return;
            }
            $this->log_to_bizchaos("SUCCESS: Business group {$business_id} exists - Name: {$business_group->name}\n");
        }

        // Check if mentor is currently in the business group
        $is_member_before = false;
        if (function_exists('groups_is_user_member')) {
            $is_member_before = groups_is_user_member($mentor_id, $business_id);
            $this->log_to_bizchaos("STATUS: Mentor {$mentor_id} membership in business {$business_id} BEFORE removal: " . ($is_member_before ? 'YES' : 'NO') . "\n");
        }

        $results = array(
            'bp_result' => false,
            'ld_result' => false,
            'ld_verified' => false,
            'member_before' => $is_member_before,
            'member_after' => false
        );

        // Get LearnDash group info before removal
        $ld_group_id = null;
        if (function_exists('groups_get_groupmeta')) {
            $ld_group_id = groups_get_groupmeta($business_id, 'ld_group_id', true);
            $this->log_to_bizchaos("LearnDash group ID for business {$business_id}: " . ($ld_group_id ? $ld_group_id : 'NOT FOUND') . "\n");
        }

        // Check current LearnDash leadership status
        if ($ld_group_id) {
            $group_leaders_before = get_post_meta($ld_group_id, 'learndash_group_leaders', true);
            $is_leader_before = is_array($group_leaders_before) && in_array($mentor_id, $group_leaders_before);
            $this->log_to_bizchaos("LearnDash leadership status BEFORE removal: " . ($is_leader_before ? 'YES' : 'NO') . "\n");
            if (is_array($group_leaders_before)) {
                $this->log_to_bizchaos("Current LearnDash group leaders: " . implode(', ', $group_leaders_before) . "\n");
            }
        }

        // STEP 1: Remove from LearnDash group leadership FIRST
        $this->log_to_bizchaos("STEP 1: Removing from LearnDash group leadership...\n");
        $results['ld_result'] = $this->remove_learndash_group_leader_properly($mentor_id, $business_id);
        $this->log_to_bizchaos("LearnDash removal result: " . ($results['ld_result'] ? 'SUCCESS' : 'FAILED') . "\n");
        
        // === NEW: Check if mentor is a member/mod/admin of any other business group (type: business) ===
        $other_business_groups = array();
        if (function_exists('groups_get_user_groups')) {
            $user_groups = groups_get_user_groups($mentor_id);
            if ($user_groups && isset($user_groups['groups'])) {
                foreach ($user_groups['groups'] as $gid) {
                    if ($gid != $business_id) {
                        // Only include if group type is 'business'
                        if (function_exists('bp_groups_get_group_type')) {
                            $group_type = bp_groups_get_group_type($gid);
                            if ($group_type === 'business') {
                                $other_business_groups[] = $gid;
                            }
                        }
                    }
                }
            }
        }
        $has_other_business = count($other_business_groups) > 0;
        $this->log_to_bizchaos("Mentor {$mentor_id} is member/mod/admin of other business groups (type=business): " . ($has_other_business ? implode(',', $other_business_groups) : 'NO') . "\n");

        // STEP 1.5: Remove BuddyPress member type 'business-coach'
        if (function_exists('bp_get_member_type') && function_exists('bp_set_member_type')) {
            $current_type = bp_get_member_type($mentor_id);
            if ($current_type === 'business-coach') {
                // Only remove member type if not in any other business group
                if (!$has_other_business) {
                    bp_set_member_type($mentor_id, ''); // Remove member type
                    $this->log_to_bizchaos("Removed BuddyPress member type 'business-coach' from mentor {$mentor_id} (no other businesses)\n");
                } else {
                    $this->log_to_bizchaos("Mentor {$mentor_id} still in other businesses, not removing member type\n");
                }
            }
        }

        // STEP 2: Remove from BuddyPress business group
        $this->log_to_bizchaos("STEP 2: Removing from BuddyPress business group...\n");
        $bp_function_result = false;
        $bp_debug_info = array();
        
        if (function_exists('groups_remove_member')) {
            // Capture any PHP errors during removal
            $old_error_handler = set_error_handler(function($errno, $errstr, $errfile, $errline) use (&$bp_debug_info) {
                $bp_debug_info['php_errors'][] = "Error {$errno}: {$errstr} in {$errfile}:{$errline}";
                return false; // Let PHP handle the error normally
            });
            
            try {
                $bp_function_result = groups_remove_member($mentor_id, $business_id);
                $bp_debug_info['function_return'] = $bp_function_result;
                $this->log_to_bizchaos("groups_remove_member() returned: " . ($bp_function_result ? 'TRUE' : 'FALSE') . "\n");
                
                // Check if removal actually worked regardless of return value
                if (function_exists('groups_is_user_member')) {
                    $still_member_immediate = groups_is_user_member($mentor_id, $business_id);
                    $bp_debug_info['still_member_immediate'] = $still_member_immediate;
                    $this->log_to_bizchaos("User still member immediately after removal: " . ($still_member_immediate ? 'YES' : 'NO') . "\n");
                    
                    // If user is no longer a member, the removal actually worked
                    if (!$still_member_immediate) {
                        $this->log_to_bizchaos("OVERRIDE: BP removal actually succeeded despite function returning false\n");
                        $results['bp_result'] = true; // Override the false return
                        $bp_debug_info['actual_result'] = 'success_despite_false_return';
                    } else {
                        $results['bp_result'] = false;
                        $bp_debug_info['actual_result'] = 'genuine_failure';
                    }
                } else {
                    $results['bp_result'] = $bp_function_result;
                    $bp_debug_info['actual_result'] = 'cannot_verify_no_membership_function';
                }
                
            } catch (Exception $e) {
                $bp_debug_info['exception'] = $e->getMessage();
                $this->log_to_bizchaos("Exception during BP removal: " . $e->getMessage() . "\n");
                $results['bp_result'] = false;
            } catch (Error $e) {
                $bp_debug_info['fatal_error'] = $e->getMessage();
                $this->log_to_bizchaos("Fatal error during BP removal: " . $e->getMessage() . "\n");
                $results['bp_result'] = false;
            }
            
            // Restore error handler
            if ($old_error_handler) {
                set_error_handler($old_error_handler);
            } else {
                restore_error_handler();
            }
            
        } else {
            $this->log_to_bizchaos("WARNING: groups_remove_member function not available\n");
            $results['bp_result'] = true; // No BP function available
            $bp_debug_info['function_available'] = false;
        }
        
        $results['bp_debug_info'] = $bp_debug_info;

        // STEP 3: Verifying removal status
        $this->log_to_bizchaos("STEP 3: Verifying removal status...\n");
        
        // Check BP membership after removal
        if (function_exists('groups_is_user_member')) {
            $results['member_after'] = groups_is_user_member($mentor_id, $business_id);
            $this->log_to_bizchaos("BP membership AFTER removal: " . ($results['member_after'] ? 'STILL MEMBER' : 'REMOVED') . "\n");
        }

        // Verify LearnDash removal
        if ($ld_group_id) {
            $group_leaders_after = get_post_meta($ld_group_id, 'learndash_group_leaders', true);
            $results['ld_verified'] = !is_array($group_leaders_after) || !in_array($mentor_id, $group_leaders_after);
            $this->log_to_bizchaos("LearnDash leadership AFTER removal: " . ($results['ld_verified'] ? 'REMOVED' : 'STILL LEADER') . "\n");
            if (is_array($group_leaders_after)) {
                $this->log_to_bizchaos("LearnDash group leaders after removal: " . implode(', ', $group_leaders_after) . "\n");
            }
        } else {
            $results['ld_verified'] = true; // No LD group to check
            $this->log_to_bizchaos("No LearnDash group to verify\n");
        }

        // STEP 4: Determine overall success
        $this->log_to_bizchaos("STEP 4: Determining overall success...\n");
        
        // Success criteria: BP removal worked AND LD removal worked (if LD group exists)
        $bp_success = $results['bp_result'] && !$results['member_after'];
        $ld_success = $results['ld_verified'];
        $overall_success = $bp_success && $ld_success;
        
        $this->log_to_bizchaos("BP removal success: " . ($bp_success ? 'YES' : 'NO') . "\n");
        $this->log_to_bizchaos("LD removal success: " . ($ld_success ? 'YES' : 'NO') . "\n");
        $this->log_to_bizchaos("Overall success: " . ($overall_success ? 'YES' : 'NO') . "\n");

        // Log detailed results
        $this->log_to_bizchaos("FINAL RESULTS:\n");
        foreach ($results as $key => $value) {
            if ($key === 'bp_debug_info') {
                $this->log_to_bizchaos("  {$key}: " . json_encode($value) . "\n");
            } else {
                $this->log_to_bizchaos("  {$key}: " . (is_bool($value) ? ($value ? 'true' : 'false') : $value) . "\n");
            }
        }

        // Send appropriate response
        if (!$overall_success) {
            $error_details = array();
            if (!$bp_success) {
                $error_details[] = 'BuddyPress removal failed';
            }
            if (!$ld_success) {
                $error_details[] = 'LearnDash removal failed';
            }
            
            $error_message = 'Failed to remove mentor: ' . implode(', ', $error_details);
            $this->log_to_bizchaos("ERROR: {$error_message}\n");
            $this->log_to_bizchaos("=== remove_mentor_from_business process FAILED ===\n\n");
            
            wp_send_json_error(array(
                'message' => __('Failed to remove mentor from business', 'bzw-theme'),
                'details' => $results,
                'error_details' => $error_details,
                'debug_info' => array(
                    'mentor_id' => $mentor_id,
                    'business_id' => $business_id,
                    'bp_debug' => $bp_debug_info ?? null,
                    'function_results' => array(
                        'bp_function_return' => $bp_function_result ?? null,
                        'member_before' => $results['member_before'],
                        'member_after' => $results['member_after'],
                        'ld_result' => $results['ld_result'],
                        'ld_verified' => $results['ld_verified']
                    ),
                    'success_criteria' => array(
                        'bp_success' => $bp_success,
                        'ld_success' => $ld_success,
                        'overall_success' => $overall_success
                    )
                )
            ));
            return;
        }

        // Success response
        $this->log_to_bizchaos("SUCCESS: Mentor {$mentor_id} successfully removed from business {$business_id}\n");
        $this->log_to_bizchaos("=== remove_mentor_from_business process COMPLETED SUCCESSFULLY ===\n\n");

        wp_send_json_success(array(
            'message' => __('Mentor removed from business successfully', 'bzw-theme'),
            'details' => $results
        ));

    } catch (Exception $e) {
        $this->log_to_bizchaos("EXCEPTION in remove_mentor_from_business: " . $e->getMessage() . "\n");
        $this->log_to_bizchaos("Exception trace: " . $e->getTraceAsString() . "\n");
        $this->log_to_bizchaos("=== remove_mentor_from_business process FAILED WITH EXCEPTION ===\n\n");
        wp_send_json_error(__('An error occurred while removing the mentor.', 'bzw-theme'));
    } catch (Error $e) {
        $this->log_to_bizchaos("FATAL ERROR in remove_mentor_from_business: " . $e->getMessage() . "\n");
        $this->log_to_bizchaos("Error trace: " . $e->getTraceAsString() . "\n");
        $this->log_to_bizchaos("=== remove_mentor_from_business process FAILED WITH FATAL ERROR ===\n\n");
        wp_send_json_error(__('A fatal error occurred while removing the mentor.', 'bzw-theme'));
    }
    
    // Ensure we exit after sending response
    wp_die();
}

/**
 * Custom logging function to write to wp-content/bizchaos.log
 */
private function log_to_bizchaos($message) {
    $log_file = WP_CONTENT_DIR . '/bizchaos.log';
    $timestamp = date('Y-m-d H:i:s');
    $log_entry = "[{$timestamp}] {$message}";
    
    // Ensure the message ends with newline if not already
    if (substr($log_entry, -1) !== "\n") {
        $log_entry .= "\n";
    }
    
    file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
}



    /**
     * Search users for mentor assignment
     */
    public function search_users() {
        try {
            $term = isset($_POST['term']) ? sanitize_text_field($_POST['term']) : '';
            if (strlen($term) < 3) {
                wp_send_json_success([]);
                return;
            }

            $args = array(
                'search' => '*' . esc_attr($term) . '*',
                'search_columns' => array('user_login', 'user_email', 'display_name'),
                'number' => 10,
            );

            $users = get_users($args);
            $results = array();
            foreach ($users as $user) {
                $results[] = array(
                    'ID' => $user->ID,
                    'display_name' => $user->display_name,
                    'user_email' => $user->user_email
                );
            }

            wp_send_json_success($results);
            
        } catch (Exception $e) {
            error_log('MentorManager search_users error: ' . $e->getMessage());
            wp_send_json_error(__('An error occurred while searching users.', 'bzw-theme'));
        }
    }

    // PRIVATE HELPER METHODS

    private function validate_mentor_creation_request() {
        return isset($_POST['payload']) && $_POST['payload'] == 'create_mentor_payload' &&
               !empty($_POST['cohort_id']) && !empty($_POST['MentorFirstName']) &&
               !empty($_POST['MentorLastName']) && !empty($_POST['MentorEmail']) &&
               !empty($_POST['MentorPassword']) && isset($_POST['security']) &&
               wp_verify_nonce($_POST['security'], 'bzw_create_mentor_nonce');
    }

    private function prepare_mentor_data() {
        return array(
            'cohort_id' => intval($_POST['cohort_id']),
            'first_name' => sanitize_text_field($_POST['MentorFirstName']),
            'last_name' => sanitize_text_field($_POST['MentorLastName']),
            'email' => sanitize_email($_POST['MentorEmail']),
            'password' => sanitize_text_field($_POST['MentorPassword']),
            'username' => $this->generate_unique_username($_POST['MentorFirstName'], $_POST['MentorLastName'])
        );
    }

    private function generate_unique_username($first_name, $last_name) {
        $username = strtolower(substr($first_name, 0, 1) . '.' . $last_name);
        if (username_exists($username)) {
            $suffix = 1;
            while (username_exists($username . $suffix)) {
                $suffix++;
            }
            $username .= $suffix;
        }
        return $username;
    }

    private function create_mentor_user($data) {
        $userdata = array(
            'user_login' => $data['username'],
            'user_pass' => $data['password'],
            'user_email' => $data['email'],
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'role' => 'mentor'
        );
        return wp_insert_user($userdata);
    }

    private function setup_mentor_in_cohort($mentor_id, $cohort_id) {
    $this->log_to_bizchaos("=== Starting setup_mentor_in_cohort for mentor {$mentor_id} in cohort {$cohort_id} ===\n");
    
    // Add mentor role
    $user = new WP_User($mentor_id);
    $user->add_role('mentor');
    $this->log_to_bizchaos("SUCCESS: Added mentor role to user {$mentor_id}\n");
    
    // Set BuddyPress member type to Business Coach
    if (function_exists('bp_set_member_type')) {
        bp_set_member_type($mentor_id, 'business-coach');
        $this->log_to_bizchaos("SUCCESS: Set member type 'business-coach' for user {$mentor_id}\n");
    } else {
        $this->log_to_bizchaos("WARNING: bp_set_member_type function not available\n");
    };

    // First, ensure BuddyPress functions are available
    if (!function_exists('groups_join_group')) {
        $this->log_to_bizchaos("ERROR: BuddyPress group functions not available\n");
        return false;
    }

    // Join cohort group first
    $this->log_to_bizchaos("Attempting to join mentor {$mentor_id} to cohort {$cohort_id}...\n");
    $join_result = groups_join_group($cohort_id, $mentor_id);
    
    if (!$join_result) {
        $this->log_to_bizchaos("ERROR: Failed to join mentor {$mentor_id} to cohort {$cohort_id}\n");
        error_log("Failed to join mentor {$mentor_id} to cohort {$cohort_id}");
        return false;
    } else {
        $this->log_to_bizchaos("SUCCESS: Mentor {$mentor_id} joined cohort {$cohort_id}\n");
    }

    // IMMEDIATE PROMOTION TO MODERATOR - RIGHT AFTER JOINING
    $this->log_to_bizchaos("=== IMMEDIATE MODERATOR PROMOTION START ===\n");
    
    // Small delay to ensure database consistency
    usleep(250000); // 0.25 seconds

    // Verify membership before attempting promotion
    if (!groups_is_user_member($mentor_id, $cohort_id)) {
        $this->log_to_bizchaos("ERROR: User {$mentor_id} is not a member of cohort {$cohort_id} after join attempt\n");
        return false;
    }
    $this->log_to_bizchaos("VERIFIED: User {$mentor_id} is confirmed member of cohort {$cohort_id}\n");

    // Promote to moderator with multiple attempts - IMMEDIATELY
    $promotion_attempts = 0;
    $max_attempts = 5;
    $promotion_successful = false;
    
    $this->log_to_bizchaos("Starting IMMEDIATE promotion attempts (max {$max_attempts})...\n");
    
    while ($promotion_attempts < $max_attempts && !$promotion_successful) {
        $promotion_attempts++;
        $this->log_to_bizchaos("IMMEDIATE promotion attempt {$promotion_attempts}...\n");
        
        // Double-check membership status before each attempt
        if (!groups_is_user_member($mentor_id, $cohort_id)) {
            $this->log_to_bizchaos("ERROR: User {$mentor_id} is no longer a member of cohort {$cohort_id}\n");
            break;
        }
        
        $promote_result = groups_promote_member($mentor_id, $cohort_id, 'mod');
        
        if ($promote_result) {
            // Verify the promotion actually worked
            usleep(100000); // 0.1 second delay for database consistency
            // $current_role = groups_get_user_role($mentor_id, $cohort_id);
            if ($current_role === 'mod') {
                $promotion_successful = true;
                $this->log_to_bizchaos("SUCCESS: IMMEDIATELY promoted mentor {$mentor_id} to moderator in cohort {$cohort_id} (verified role: {$current_role})\n");
                error_log("Successfully promoted mentor {$mentor_id} to moderator in cohort {$cohort_id}");
                break; // Exit the loop immediately on success
            } else {
                $this->log_to_bizchaos("WARNING: Promotion function returned true but role is still: {$current_role}\n");
                // Short delay before retry
                usleep(200000); // 0.2 seconds
            }
        } else {
            $this->log_to_bizchaos("FAILED: IMMEDIATE attempt {$promotion_attempts} to promote mentor {$mentor_id} to moderator in cohort {$cohort_id}\n");
            error_log("Immediate attempt {$promotion_attempts} failed to promote mentor {$mentor_id} to moderator in cohort {$cohort_id}");
            // Short delay before retry
            usleep(200000); // 0.2 seconds
        }
    }
    
    // If promotion failed, try alternative approach IMMEDIATELY
    if (!$promotion_successful) {
        $this->log_to_bizchaos("ATTEMPTING IMMEDIATE ALTERNATIVE PROMOTION METHOD...\n");
        
        // Try direct database update as last resort
        global $wpdb;
        $table_name = $wpdb->prefix . 'bp_groups_members';
        
        $update_result = $wpdb->update(
            $table_name,
            array('is_mod' => 1, 'is_admin' => 0), // Set as moderator, not admin
            array('user_id' => $mentor_id, 'group_id' => $cohort_id),
            array('%d', '%d'),
            array('%d', '%d')
        );
        
        if ($update_result !== false) {
            usleep(100000); // 0.1 second delay for database consistency
            // $final_role = groups_get_user_role($mentor_id, $cohort_id);
            if ($final_role === 'mod') {
                $promotion_successful = true;
                $this->log_to_bizchaos("SUCCESS: IMMEDIATE alternative method promoted mentor {$mentor_id} to moderator (role: {$final_role})\n");
                error_log("Immediate alternative method successfully promoted mentor {$mentor_id} to moderator");
            } else {
                $this->log_to_bizchaos("FAILED: IMMEDIATE alternative method failed, final role: {$final_role}\n");
            }
        } else {
            $this->log_to_bizchaos("FAILED: IMMEDIATE database update failed\n");
        }
    }
    
    // Check final promotion status before proceeding
    if (!$promotion_successful) {
        $this->log_to_bizchaos("CRITICAL ERROR: Failed to promote mentor {$mentor_id} to moderator in cohort {$cohort_id} after all IMMEDIATE attempts\n");
        error_log("CRITICAL: Failed to promote mentor {$mentor_id} to moderator in cohort {$cohort_id} after all immediate attempts");
        // You might want to return false here if moderator promotion is critical
        // return false;
    } else {
        $this->log_to_bizchaos("=== IMMEDIATE MODERATOR PROMOTION SUCCESSFUL ===\n");
    }
    
    // Continue with rest of setup only after promotion is complete
    $this->log_to_bizchaos("=== Continuing with remaining setup tasks ===\n");
    
    // Set cohort meta
    update_user_meta($mentor_id, 'cohort', $cohort_id);
    $this->log_to_bizchaos("SUCCESS: Set cohort meta for user {$mentor_id}\n");
    
    // Set language meta
    global $blog_id;
    $lang_meta = $this->wpdb->get_blog_prefix($blog_id) . 'lang';
    $cohort_language = '';
    if (function_exists('groups_get_groupmeta')) {
        $cohort_language = groups_get_groupmeta($cohort_id, 'cohort_lang');
        $this->log_to_bizchaos("Retrieved cohort language: " . ($cohort_language ? $cohort_language : 'none') . "\n");
    }
    if ($cohort_language) {
        update_user_meta($mentor_id, $lang_meta, $cohort_language);
        $this->log_to_bizchaos("SUCCESS: Set language meta '{$lang_meta}' = '{$cohort_language}' for user {$mentor_id}\n");
    }

    // Add as USER (not leader) to cohort's LearnDash group
    $this->log_to_bizchaos("Adding mentor to LearnDash group as USER...\n");
    $ld_result = $this->make_learndash_group_user_properly($mentor_id, $cohort_id);
    
    if (!$ld_result) {
        $this->log_to_bizchaos("ERROR: Failed to add mentor {$mentor_id} to LearnDash group for cohort {$cohort_id}\n");
        error_log("Failed to add mentor {$mentor_id} to LearnDash group for cohort {$cohort_id}");
    } else {
        $this->log_to_bizchaos("SUCCESS: Added mentor {$mentor_id} to LearnDash group for cohort {$cohort_id}\n");
    }
    
    // Log final status for debugging
    // if (function_exists('groups_get_user_role')) {
    //     $final_role = groups_get_user_role($mentor_id, $cohort_id);
    //     $this->log_to_bizchaos("FINAL STATUS: Cohort role for mentor {$mentor_id} in cohort {$cohort_id}: {$final_role}\n");
    //     error_log("Final cohort role for mentor {$mentor_id} in cohort {$cohort_id}: {$final_role}");
    // }
    
    $this->log_to_bizchaos("=== Completed setup_mentor_in_cohort ===\n");
    
    return $promotion_successful;
}

    /**
     * Properly add user to LearnDash group using official functions
     */
    private function make_learndash_group_user_properly($user_id, $cohort_id) {
        if (!function_exists('groups_get_groupmeta')) {
            return false;
        }
        
        $ld_group_id = groups_get_groupmeta($cohort_id, 'ld_group_id', true);
        if (!$ld_group_id) {
            return false;
        }

        // Use LearnDash's official function if available
        if (function_exists('ld_update_group_access')) {
            return ld_update_group_access($user_id, $ld_group_id, false);
        }

        // Fallback to manual method
        return $this->add_user_to_learndash_group_manual($user_id, $ld_group_id, false);
    }

    /**
     * Properly make user a LearnDash group leader using official functions
     */
    private function make_learndash_group_leader_properly($user_id, $business_id) {
        if (!function_exists('groups_get_groupmeta')) {
            return false;
        }
        
        $ld_group_id = groups_get_groupmeta($business_id, 'ld_group_id', true);
        
        // Try to find LD group if not stored
        if (!$ld_group_id) {
            $ld_groups = get_posts(array(
                'meta_query' => array(array('key' => '_sync_group_id', 'value' => $business_id)),
                'post_type' => 'groups',
                'post_status' => 'publish',
                'posts_per_page' => 1,
            ));
            if (!empty($ld_groups)) {
                $ld_group_id = $ld_groups[0]->ID;
                groups_update_groupmeta($business_id, 'ld_group_id', $ld_group_id);
            }
        }

        if (!$ld_group_id) {
            error_log("No LearnDash group found for business {$business_id}");
            return false;
        }

        $user = get_user_by('id', $user_id);
        if (!$user) {
            return false;
        }

        // Add group_leader role if needed
        if (!$user->has_role('group_leader')) {
            $user->add_role('group_leader');
        }

        // First remove from users list if exists
        delete_user_meta($user_id, 'learndash_group_users_' . $ld_group_id);
        $group_users = get_post_meta($ld_group_id, 'learndash_group_users', true);
        if (is_array($group_users) && in_array($user_id, $group_users)) {
            $group_users = array_diff($group_users, array($user_id));
            update_post_meta($ld_group_id, 'learndash_group_users', $group_users);
        }

        // Use LearnDash's official function if available
        if (function_exists('ld_update_leader_group_access')) {
            $result = ld_update_leader_group_access($user_id, $ld_group_id, false);
            error_log("ld_update_leader_group_access result: " . ($result ? 'success' : 'failed'));
            return $result;
        }

        // Fallback to manual method
        return $this->add_user_to_learndash_group_manual($user_id, $ld_group_id, true);
    }

/**
 * Simplified LearnDash group leader removal with better error handling
 */
private function remove_learndash_group_leader_properly($user_id, $business_id) {
    try {
        if (!function_exists('groups_get_groupmeta')) {
            return false;
        }
        
        $ld_group_id = groups_get_groupmeta($business_id, 'ld_group_id', true);
        if (!$ld_group_id) {
            error_log("No LearnDash group ID found for business {$business_id}");
            return false;
        }

        $success = false;

        // Method 1: Use LearnDash's official function if available
        if (function_exists('ld_update_leader_group_access')) {
            $success = ld_update_leader_group_access($user_id, $ld_group_id, false);
        }

        // Method 2: Manual removal as fallback
        if (!$success) {
            $success = $this->remove_user_from_learndash_group_manual($user_id, $ld_group_id, true);
        }

        // Always check if user should keep group_leader role
        $this->maybe_remove_group_leader_role($user_id);

        return $success;

    } catch (Exception $e) {
        error_log('Error in remove_learndash_group_leader_properly: ' . $e->getMessage());
        return false;
    }
}

    /**
     * Manual method to add user to LearnDash group
     */
    private function add_user_to_learndash_group_manual($user_id, $ld_group_id, $is_leader = false) {
        try {
            if ($is_leader) {
                // Remove from users list first if exists
                delete_user_meta($user_id, 'learndash_group_users_' . $ld_group_id);
                $group_users = get_post_meta($ld_group_id, 'learndash_group_users', true);
                if (is_array($group_users) && in_array($user_id, $group_users)) {
                    $group_users = array_diff($group_users, array($user_id));
                    update_post_meta($ld_group_id, 'learndash_group_users', $group_users);
                }

                // Add to leaders list
                update_user_meta($user_id, 'learndash_group_leaders_' . $ld_group_id, time());
                $group_leaders = get_post_meta($ld_group_id, 'learndash_group_leaders', true);
                if (!is_array($group_leaders)) {
                    $group_leaders = array();
                }
                if (!in_array($user_id, $group_leaders)) {
                    $group_leaders[] = $user_id;
                    update_post_meta($ld_group_id, 'learndash_group_leaders', $group_leaders);
                }
            } else {
                // Add to users list
                update_user_meta($user_id, 'learndash_group_users_' . $ld_group_id, time());
                $group_users = get_post_meta($ld_group_id, 'learndash_group_users', true);
                if (!is_array($group_users)) {
                    $group_users = array();
                }
                if (!in_array($user_id, $group_users)) {
                    $group_users[] = $user_id;
                    update_post_meta($ld_group_id, 'learndash_group_users', $group_users);
                }
            }
            
            return true;
        } catch (Exception $e) {
            error_log('Error in add_user_to_learndash_group_manual: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Manual method to remove user from LearnDash group
     */
    private function remove_user_from_learndash_group_manual($user_id, $ld_group_id, $is_leader = false) {
        try {
            if ($is_leader) {
                // Remove from leaders list
                delete_user_meta($user_id, 'learndash_group_leaders_' . $ld_group_id);
                $group_leaders = get_post_meta($ld_group_id, 'learndash_group_leaders', true);
                if (is_array($group_leaders) && in_array($user_id, $group_leaders)) {
                    $group_leaders = array_diff($group_leaders, array($user_id));
                    update_post_meta($ld_group_id, 'learndash_group_leaders', $group_leaders);
                }
            } else {
                // Remove from users list
                delete_user_meta($user_id, 'learndash_group_users_' . $ld_group_id);
                $group_users = get_post_meta($ld_group_id, 'learndash_group_users', true);
                if (is_array($group_users) && in_array($user_id, $group_users)) {
                    $group_users = array_diff($group_users, array($user_id));
                    update_post_meta($ld_group_id, 'learndash_group_users', $group_users);
                }
            }
            
            return true;
        } catch (Exception $e) {
            error_log('Error in remove_user_from_learndash_group_manual: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Remove user from all LearnDash groups properly
     */
    private function remove_from_all_learndash_groups_properly($user_id) {
        try {
            $user_meta = get_user_meta($user_id, '', true);
            
            // Remove from all LearnDash groups
            foreach ($user_meta as $key => $value) {
                if (strpos($key, 'learndash_group_') === 0) {
                    delete_user_meta($user_id, $key);
                    
                    // Extract group ID and remove from post meta
                    if (preg_match('/learndash_group_(leaders|users)_(\d+)/', $key, $matches)) {
                        $ld_group_id = $matches[2];
                        $meta_key = 'learndash_group_' . $matches[1];
                        
                        $group_list = get_post_meta($ld_group_id, $meta_key, true);
                        if (is_array($group_list) && in_array($user_id, $group_list)) {
                            $group_list = array_diff($group_list, array($user_id));
                            update_post_meta($ld_group_id, $meta_key, $group_list);
                        }
                    }
                }
            }
            
            // Use LearnDash's official function if available
            if (function_exists('ld_update_group_access')) {
                $all_groups = get_posts(array(
                    'post_type' => 'groups',
                    'post_status' => 'publish',
                    'posts_per_page' => -1,
                ));
                
                foreach ($all_groups as $group) {
                    ld_update_group_access($user_id, $group->ID, true);
                }
            }
            
            return true;
        } catch (Exception $e) {
            error_log('Error in remove_from_all_learndash_groups_properly: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Check if user should keep group_leader role
     */
    private function maybe_remove_group_leader_role($user_id) {
        try {
            $user_leader_groups = get_user_meta($user_id, '', true);
            $has_other_leader_groups = false;
            
            foreach ($user_leader_groups as $key => $value) {
                if (strpos($key, 'learndash_group_leaders_') === 0) {
                    $has_other_leader_groups = true;
                    break;
                }
            }

            if (!$has_other_leader_groups) {
                $user = get_user_by('id', $user_id);
                if ($user && $user->has_role('group_leader')) {
                    $user->remove_role('group_leader');
                }
            }
        } catch (Exception $e) {
            error_log('Error in maybe_remove_group_leader_role: ' . $e->getMessage());
        }
    }

public function get_business_mentors() {
    try {
        if (!check_ajax_referer('manage_mentor_businesses', 'nonce', false)) {
            wp_send_json_error(__('Invalid security token.', 'bzw-theme'));
            return;
        }

        $business_id = isset($_POST['business_id']) ? intval($_POST['business_id']) : 0;
        
        if (empty($business_id)) {
            wp_send_json_error(__('Business ID is required.', 'bzw-theme'));
            return;
        }

        global $wpdb;
        
        // Get mentors who are ASSIGNED to this specific business (members of the business group)
        $assigned_mentors = $wpdb->get_col($wpdb->prepare(
            "SELECT DISTINCT gm.user_id
            FROM {$wpdb->prefix}bp_groups_members gm
            JOIN {$wpdb->usermeta} m ON gm.user_id = m.user_id
            WHERE gm.group_id = %d
            AND m.meta_key = %s
            AND m.meta_value LIKE %s",
            $business_id,
            $wpdb->prefix . 'capabilities',
            '%"mentor"%'
        ));
        
        wp_send_json_success(array_values($assigned_mentors));
        
    } catch (Exception $e) {
        error_log('MentorManager get_business_mentors error: ' . $e->getMessage());
        wp_send_json_error(__('An error occurred while fetching mentors.', 'bzw-theme'));
    }
}
    
    private function is_mentor($user_id) {
        $user = get_user_by('id', $user_id);
        return $user && in_array('mentor', $user->roles ?? []);
    }

    private function send_creation_success_response($mentor_id, $data) {
        $mentor_link = '';
        if (function_exists('bp_core_get_user_domain')) {
            $mentor_link = bp_core_get_user_domain($mentor_id);
        }
        
        wp_send_json_success(array(
            'mentor_name' => $data['first_name'] . ' ' . $data['last_name'],
            'mentor_link' => $mentor_link,
            'mentor_created_success_message' => __('Mentor created successfully.', 'bzw-theme')
        ));
    }
}

// Initialize MentorManager
new MentorManager();