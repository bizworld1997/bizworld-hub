<?php
/**
 * Mentor-Student Connections
 * Handles automatic friendship connections between mentors and business students
 *
 * @package BizWorld
 */

if (!defined('ABSPATH')) {
    exit;
}

class BZW_Mentor_Student_Connections {
    private static $instance = null;
    private static $initialized = false; // Changed to static
    private static $hooks_registered = false;
    
    /**
     * Get singleton instance
     */
    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor - Private to enforce singleton
     */
    private function __construct() {
        // Prevent multiple initializations using static property
        if (self::$initialized) {
            return;
        }
        
        error_log("BZW_Mentor_Student_Connections: Constructor called - initializing once");
        
        // Only run if the Friends component is active
        if (!function_exists('bp_is_active') || !bp_is_active('friends')) {
            error_log('BZW: Friends component not active. Auto-friending feature disabled.');
            self::$initialized = true; // Mark as initialized even if disabled
            return;
        }
        
        // Register hooks only once
        if (!self::$hooks_registered) {
            $this->register_hooks();
            self::$hooks_registered = true;
            error_log("BZW: Hooks registered successfully");
        }

        self::$initialized = true;
        error_log('BZW_Mentor_Student_Connections: Initialized successfully');
    }

    /**
     * Prevent cloning
     */
    private function __clone() {}

    /**
     * Prevent unserialization
     */
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }

    /**
     * Register all hooks in one place
     */
    private function register_hooks() {
        // Hook into mentor assignment and business student assignment events
        add_action('groups_join_group', array($this, 'handle_group_join'), 10, 2);
        add_action('groups_membership_accepted', array($this, 'handle_membership_accepted'), 10, 3);
        add_action('groups_member_after_save', array($this, 'process_group_member_save'), 10, 1);
        add_action('groups_remove_member', array($this, 'handle_mentor_removal'), 10, 2);

        // Add custom action for mentor updates
        add_action('bzw_mentor_assigned_to_business', array($this, 'handle_mentor_assignment'), 10, 2);
        
        // Register notification format callback
        add_filter('bp_notifications_get_notifications_for_user', array($this, 'format_notifications'), 10, 8);
    }
    
    /**
     * Process member save to detect role changes
     */
    public function process_group_member_save($group_member) {
        if (empty($group_member->group_id) || empty($group_member->user_id)) {
            return;
        }
        
        $group_id = $group_member->group_id;
        $user_id = $group_member->user_id;
        
        // Check if this is a business group
        $group_type = bp_groups_get_group_type($group_id);
        if ($group_type !== 'business') {
            return;
        }
        
        error_log("BZW: Processing group member save for group $group_id, user $user_id");
        
        // Check if user is a mentor (admin in business groups)
        if (groups_is_user_admin($user_id, $group_id)) {
            $this->process_mentor_assignment($user_id, $group_id);
        }
        
        // Check if user is a student (moderator in business groups)
        if (groups_is_user_mod($user_id, $group_id)) {
            $this->process_student_assignment($user_id, $group_id);
        }
    }
    
    /**
     * Handle group join events
     */
    public function handle_group_join($group_id, $user_id) {
        // Check if this is a business group
        $group_type = bp_groups_get_group_type($group_id);
        if ($group_type !== 'business') {
            return;
        }
        
        error_log("BZW: User $user_id joined business group $group_id");
        
        // Wait a moment to allow role assignments to be processed
        add_action('shutdown', function() use ($group_id, $user_id) {
            // Check if user is a mentor (admin in business groups)
            if (groups_is_user_admin($user_id, $group_id)) {
                $this->process_mentor_assignment($user_id, $group_id);
            }
            
            // Check if user is a student (moderator in business groups)
            if (groups_is_user_mod($user_id, $group_id)) {
                $this->process_student_assignment($user_id, $group_id);
            }
        });
    }
    
    /**
     * Handle group membership acceptance
     */
    public function handle_membership_accepted($user_id, $group_id, $inviter_id) {
        // Check if this is a business group
        $group_type = bp_groups_get_group_type($group_id);
        if ($group_type !== 'business') {
            return;
        }
        
        error_log("BZW: User $user_id accepted membership to business group $group_id");
        
        // Wait a moment to allow role assignments to be processed
        add_action('shutdown', function() use ($group_id, $user_id) {
            // Check if user is a mentor (admin in business groups)
            if (groups_is_user_admin($user_id, $group_id)) {
                $this->process_mentor_assignment($user_id, $group_id);
            }
            
            // Check if user is a student (moderator in business groups)
            if (groups_is_user_mod($user_id, $group_id)) {
                $this->process_student_assignment($user_id, $group_id);
            }
        });
    }
    
    /**
     * Process mentor assignment (legacy method, now calls handle_mentor_assignment)
     */
    public function process_mentor_assignment($mentor_id, $business_id) {
        return $this->handle_mentor_assignment($mentor_id, $business_id);
    }

    /**
     * Handle mentor assignment from custom action
     */
    public function handle_mentor_assignment($mentor_id, $business_id) {
        error_log("BZW: Handling mentor assignment - Mentor: $mentor_id, Business: $business_id");
        
        try {
            // Verify mentor exists and has mentor role
            $mentor = get_user_by('id', $mentor_id);
            if (!$mentor) {
                error_log("BZW: Mentor $mentor_id not found");
                return false;
            }
            
            if (!in_array('mentor', $mentor->roles)) {
                error_log("BZW: User $mentor_id is not a mentor");
                return false;
            }
            
            // Verify business group exists
            $group = groups_get_group($business_id);
            if (!$group) {
                error_log("BZW: Business group $business_id not found");
                return false;
            }

            // Get students in this business group
            $members = groups_get_group_members([
                'group_id' => $business_id,
                'exclude_banned' => true,
                'per_page' => 50
            ]);
            
            $students = [];
            if (!empty($members['members'])) {
                foreach ($members['members'] as $member) {
                    $user = get_user_by('id', $member->ID);
                    if ($user && in_array('student', (array)$user->roles)) {
                        $students[] = $member;
                    }
                }
            }
            
            if (empty($students)) {
                error_log("BZW: No students found in business group $business_id");
                return true; // Return true as this is not an error condition
            }
            
            error_log("BZW: Found " . count($students) . " students in business group $business_id");
            
            $success_count = 0;
            $error_count = 0;
            
            // Create friendships with each student
            foreach ($students as $student) {
                try {
                    $result = $this->create_friendship($mentor_id, $student->ID);
                    if ($result) {
                        $success_count++;
                    } else {
                        $error_count++;
                    }
                } catch (Exception $e) {
                    error_log("BZW: Error creating friendship with student {$student->ID}: " . $e->getMessage());
                    $error_count++;
                }
            }
            
            error_log("BZW: Friendship creation complete. Success: $success_count, Errors: $error_count");
            
            // Return true if at least one friendship was created successfully
            return $success_count > 0;
            
        } catch (Exception $e) {
            error_log("BZW: Critical error in handle_mentor_assignment: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Process student assignment
     */
    public function process_student_assignment($student_id, $business_id) {
        error_log("BZW_Mentor_Student_Connections: Processing student assignment for student $student_id in business $business_id");
        
        // Get mentors in this business group (admins in business groups)
        $members = groups_get_group_members([
            'group_id' => $business_id,
            'group_role' => ['admin'], // Mentors are admins in business groups
            'exclude_banned' => true,
            'per_page' => 50
        ]);
        
        $mentors = !empty($members['members']) ? $members['members'] : [];
        
        if (empty($mentors)) {
            error_log("BZW: No mentors found in business group $business_id");
            return;
        }
        
        error_log("BZW: Found " . count($mentors) . " mentors in business group $business_id");
        
        // Create friendships with each mentor
        foreach ($mentors as $mentor) {
            $this->create_friendship($mentor->ID, $student_id);
        }
    }
    
    /**
     * Create friendship between mentor and student - automatically approved
     */
    public function create_friendship($mentor_id, $student_id) {
        // Don't create friendship with self
        if ($mentor_id == $student_id) {
            error_log("BZW: Cannot create friendship with self");
            return false;
        }
        
        error_log("BZW: Checking friendship status between mentor $mentor_id and student $student_id");
        
        // Check if already friends
        $friendship_status = friends_check_friendship_status($mentor_id, $student_id);
        
        if ($friendship_status == 'is_friend') {
            error_log("BZW: Mentor $mentor_id and student $student_id are already friends");
            return true;
        }
        
        if ($friendship_status == 'pending') {
            error_log("BZW: Friendship request between mentor $mentor_id and student $student_id already pending - auto-accepting");
            
            // Get and auto-accept the pending request
            global $wpdb;
            $bp = buddypress();
            
            $pending_request = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$bp->friends->table_name} 
                WHERE (initiator_user_id = %d AND friend_user_id = %d) OR (initiator_user_id = %d AND friend_user_id = %d)
                AND is_confirmed = 0",
                $mentor_id, $student_id, $student_id, $mentor_id
            ));
            
            if ($pending_request) {
                // Auto-accept the pending request
                friends_accept_friendship($pending_request->id);
                error_log("BZW: Auto-accepted pending friendship request between mentor $mentor_id and student $student_id");
                
                // Add notification
                $this->add_friendship_notification($mentor_id, $student_id);
                
                // Add activity announcement
                $this->add_friendship_activity($mentor_id, $student_id);
                
                return true;
            }
            
            return false;
        }
        
        // Create and immediately confirm the friendship
        error_log("BZW: Creating auto-approved friendship between mentor $mentor_id and student $student_id");
        
        global $wpdb;
        $bp = buddypress();
        
        // Insert directly as confirmed friendship
        $result = $wpdb->insert(
            $bp->friends->table_name,
            array(
                'initiator_user_id' => $mentor_id,
                'friend_user_id' => $student_id,
                'is_confirmed' => 1,
                'is_limited' => 0,
                'date_created' => bp_core_current_time()
            ),
            array('%d', '%d', '%d', '%d', '%s')
        );
        
        if ($result) {
            error_log("BZW: Successfully created auto-approved friendship between mentor $mentor_id and student $student_id");
            
            // Add notification
            $this->add_friendship_notification($mentor_id, $student_id);
            
            // Add activity announcement
            $this->add_friendship_activity($mentor_id, $student_id);
            
            return true;
        } else {
            error_log("BZW: Failed to create auto-approved friendship between mentor $mentor_id and student $student_id");
            return false;
        }
    }

    /**
     * Add an activity announcement for the mentor-student friendship
     */
    private function add_friendship_activity($mentor_id, $student_id) {
        if (!bp_is_active('activity')) {
            return;
        }

        $mentor_name = bp_core_get_user_displayname($mentor_id);
        $student_name = bp_core_get_user_displayname($student_id);
        
        // Create activity for mentor
        bp_activity_add(array(
            'user_id' => $mentor_id,
            'component' => 'bzw_mentor',
            'type' => 'bzw_mentor_student_connected',
            'action' => sprintf(
                __('%s is now connected with student %s', 'bzw-theme'),
                bp_core_get_userlink($mentor_id),
                bp_core_get_userlink($student_id)
            ),
            'content' => sprintf(
                __('A new mentoring connection has been established between %s and %s.', 'bzw-theme'),
                $mentor_name,
                $student_name
            ),
            'primary_link' => bp_core_get_user_domain($student_id),
            'item_id' => $student_id,
            'secondary_item_id' => 0,
            'hide_sitewide' => false
        ));

        // Create activity for student
        bp_activity_add(array(
            'user_id' => $student_id,
            'component' => 'bzw_mentor',
            'type' => 'bzw_student_mentor_connected',
            'action' => sprintf(
                __('%s is now connected with mentor %s', 'bzw-theme'),
                bp_core_get_userlink($student_id),
                bp_core_get_userlink($mentor_id)
            ),
            'content' => sprintf(
                __('A new mentoring connection has been established between %s and %s.', 'bzw-theme'),
                $student_name,
                $mentor_name
            ),
            'primary_link' => bp_core_get_user_domain($mentor_id),
            'item_id' => $mentor_id,
            'secondary_item_id' => 0,
            'hide_sitewide' => false
        ));
    }

    /**
     * Add a notification about the auto-friending
     */
    private function add_friendship_notification($mentor_id, $student_id) {
        if (bp_is_active('notifications')) {
            // Notify student
            bp_notifications_add_notification(array(
                'user_id'           => $student_id,
                'item_id'           => $mentor_id,
                'secondary_item_id' => 0,
                'component_name'    => 'bzw_mentor',
                'component_action'  => 'bzw_auto_friend_mentor',
                'date_notified'     => bp_core_current_time(),
                'is_new'            => 1,
            ));
            
            // Notify mentor
            bp_notifications_add_notification(array(
                'user_id'           => $mentor_id,
                'item_id'           => $student_id,
                'secondary_item_id' => 0,
                'component_name'    => 'bzw_mentor',
                'component_action'  => 'bzw_auto_friend_student',
                'date_notified'     => bp_core_current_time(),
                'is_new'            => 1,
            ));
        }
    }
    
    /**
     * Format the notifications for our custom notifications
     */
    public function format_notifications($action, $item_id, $secondary_item_id, $total_items, $component_action_name, $component_name, $id, $format = 'string') {
        // Only handle our custom notifications
        if ($component_name !== 'bzw_mentor') {
            return $action;
        }
        
        // Format the notification based on the component action
        switch ($component_action_name) {
            case 'bzw_auto_friend_mentor':
                $mentor_name = bp_core_get_user_displayname($item_id);
                $mentor_link = bp_core_get_userlink($item_id);
                
                if ($format === 'string') {
                    return sprintf(__('You have been automatically connected with your mentor %s.', 'bzw-theme'), $mentor_link);
                } else {
                    return array(
                        'text' => sprintf(__('You have been automatically connected with your mentor %s.', 'bzw-theme'), $mentor_name),
                        'link' => bp_core_get_user_domain($item_id)
                    );
                }
                break;
                
            case 'bzw_auto_friend_student':
                $student_name = bp_core_get_user_displayname($item_id);
                $student_link = bp_core_get_userlink($item_id);
                
                if ($format === 'string') {
                    return sprintf(__('You have been automatically connected with your student %s.', 'bzw-theme'), $student_link);
                } else {
                    return array(
                        'text' => sprintf(__('You have been automatically connected with your student %s.', 'bzw-theme'), $student_name),
                        'link' => bp_core_get_user_domain($item_id)
                    );
                }
                break;

            case 'bzw_mentor_removed':
                $mentor_name = bp_core_get_user_displayname($item_id);
                $mentor_link = bp_core_get_userlink($item_id);
                
                if ($format === 'string') {
                    return sprintf(__('Your connection with mentor %s has been removed.', 'bzw-theme'), $mentor_link);
                } else {
                    return array(
                        'text' => sprintf(__('Your connection with mentor %s has been removed.', 'bzw-theme'), $mentor_name),
                        'link' => bp_core_get_user_domain($item_id)
                    );
                }
                break;

            case 'bzw_student_removed':
                $student_name = bp_core_get_user_displayname($item_id);
                $student_link = bp_core_get_userlink($item_id);
                
                if ($format === 'string') {
                    return sprintf(__('Your connection with student %s has been removed.', 'bzw-theme'), $student_link);
                } else {
                    return array(
                        'text' => sprintf(__('Your connection with student %s has been removed.', 'bzw-theme'), $student_name),
                        'link' => bp_core_get_user_domain($item_id)
                    );
                }
                break;
        }
        
        return $action;
    }

    /**
     * Handle mentor removal - FIXED VERSION
     */
    public function handle_mentor_removal($user_id, $group_id) {
        error_log("=== MENTOR REMOVAL HANDLER START ===");
        error_log("User ID: {$user_id}, Group ID: {$group_id}");
        
        // Check user's role BEFORE processing removal
        $user = get_user_by('id', $user_id);
        if (!$user || !in_array('mentor', (array)$user->roles)) {
            error_log("User {$user_id} is not a mentor, skipping removal handler");
            error_log("=== MENTOR REMOVAL HANDLER END (SKIPPED) ===");
            return;
        }
        
        // Safely check if the group exists and is a business group
        $group = groups_get_group($group_id);
        if (empty($group)) {
            error_log("Group {$group_id} does not exist, skipping mentor removal handler.");
            error_log("=== MENTOR REMOVAL HANDLER END (SKIPPED) ===");
            return;
        }
        
        if (!function_exists('bp_groups_get_group_type')) {
            error_log("bp_groups_get_group_type function not available");
            error_log("=== MENTOR REMOVAL HANDLER END (SKIPPED) ===");
            return;
        }
        
        $group_type = bp_groups_get_group_type($group_id);
        error_log("Group type: " . $group_type);
        
        if ($group_type !== 'business') {
            error_log("Group {$group_id} is not a business group, skipping mentor removal handler.");
            error_log("=== MENTOR REMOVAL HANDLER END (SKIPPED) ===");
            return;
        }
        
        error_log("Processing mentor removal for business group: " . $group->name);

        // Get all members in the group
        $members = groups_get_group_members([
            'group_id' => $group_id,
            'exclude_banned' => true,
            'per_page' => 50
        ]);
        
        error_log("Found " . (!empty($members['members']) ? count($members['members']) : 0) . " total members");
        
        $students = [];
        if (!empty($members['members'])) {
            foreach ($members['members'] as $member) {
                $member_user = get_user_by('id', $member->ID);
                if ($member_user && in_array('student', (array)$member_user->roles)) {
                    $students[] = $member;
                    error_log("Found student: {$member->ID}");
                }
            }
        }
        
        if (empty($students)) {
            error_log("No students found in business group $group_id");
            error_log("=== MENTOR REMOVAL HANDLER END ===");
            return;
        }
        
        error_log("Found " . count($students) . " students to remove friendships with");
        
        // Remove friendships with each student
        foreach ($students as $student) {
            error_log("Removing friendship with student {$student->ID}");
            $this->remove_friendship($user_id, $student->ID);
        }
        
        error_log("=== MENTOR REMOVAL HANDLER END ===");
    }

    /**
     * Add an activity announcement for the mentor-student friendship removal
     */
    private function add_friendship_removal_activity($mentor_id, $student_id) {
        if (!bp_is_active('activity')) {
            return;
        }

        $mentor_name = bp_core_get_user_displayname($mentor_id);
        $student_name = bp_core_get_user_displayname($student_id);
        
        // Create activity for mentor
        bp_activity_add(array(
            'user_id' => $mentor_id,
            'component' => 'bzw_mentor',
            'type' => 'bzw_mentor_student_disconnected',
            'action' => sprintf(
                __('%s is no longer connected with student %s', 'bzw-theme'),
                bp_core_get_userlink($mentor_id),
                bp_core_get_userlink($student_id)
            ),
            'content' => sprintf(
                __('The mentoring connection between %s and %s has been removed.', 'bzw-theme'),
                $mentor_name,
                $student_name
            ),
            'primary_link' => bp_core_get_user_domain($student_id),
            'item_id' => $student_id,
            'secondary_item_id' => 0,
            'hide_sitewide' => false
        ));

        // Create activity for student
        bp_activity_add(array(
            'user_id' => $student_id,
            'component' => 'bzw_mentor',
            'type' => 'bzw_student_mentor_disconnected',
            'action' => sprintf(
                __('%s is no longer connected with mentor %s', 'bzw-theme'),
                bp_core_get_userlink($student_id),
                bp_core_get_userlink($mentor_id)
            ),
            'content' => sprintf(
                __('The mentoring connection between %s and %s has been removed.', 'bzw-theme'),
                $student_name,
                $mentor_name
            ),
            'primary_link' => bp_core_get_user_domain($mentor_id),
            'item_id' => $mentor_id,
            'secondary_item_id' => 0,
            'hide_sitewide' => false
        ));
    }

    /**
     * Remove friendship between mentor and student - FIXED VERSION
     */
    private function remove_friendship($mentor_id, $student_id) {
        error_log("=== FRIENDSHIP REMOVAL START ===");
        error_log("Mentor ID: {$mentor_id}, Student ID: {$student_id}");
        
        // Don't process if users are the same
        if ($mentor_id == $student_id) {
            error_log("Same user, skipping");
            error_log("=== FRIENDSHIP REMOVAL END ===");
            return;
        }
        
        error_log("Checking friendship status");
        
        // Check if they are friends
        $friendship_status = friends_check_friendship_status($mentor_id, $student_id);
        error_log("Friendship status: " . $friendship_status);
        
        if ($friendship_status != 'is_friend') {
            error_log("No friendship exists");
            error_log("=== FRIENDSHIP REMOVAL END ===");
            return;
        }
        
        // Get the friendship ID first
        global $wpdb;
        $bp = buddypress();
        
        $friendship_id = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$bp->friends->table_name} 
            WHERE ((initiator_user_id = %d AND friend_user_id = %d) OR (initiator_user_id = %d AND friend_user_id = %d))
            AND is_confirmed = 1",
            $mentor_id, $student_id, $student_id, $mentor_id
        ));
        
        if (!$friendship_id) {
            error_log("No friendship ID found in database");
            error_log("=== FRIENDSHIP REMOVAL END ===");
            return;
        }
        
        error_log("Found friendship ID: " . $friendship_id);
        
        // Remove the friendship using BuddyPress function
        if (function_exists('friends_remove_friend')) {
            error_log("Removing friendship using friends_remove_friend");
            $result = friends_remove_friend($mentor_id, $student_id);
            error_log("friends_remove_friend result: " . ($result ? 'success' : 'failed'));
        } else {
            // Fallback: Delete directly from database
            error_log("friends_remove_friend not available, removing directly from database");
            $result = $wpdb->delete(
                $bp->friends->table_name,
                array('id' => $friendship_id),
                array('%d')
            );
            error_log("Direct database deletion result: " . ($result ? 'success' : 'failed'));
        }
        
        if ($result) {
            error_log("Successfully removed friendship");
            
            // Add notification about friendship removal
            error_log("Adding removal notification");
            $this->add_friendship_removal_notification($mentor_id, $student_id);
            error_log("Notification added");

            // Add activity about friendship removal
            error_log("Adding removal activity");
            $this->add_friendship_removal_activity($mentor_id, $student_id);
            error_log("Activity added");
        } else {
            error_log("Failed to remove friendship");
        }
        
        error_log("=== FRIENDSHIP REMOVAL END ===");
    }

    /**
     * Add a notification about the friendship removal
     */
    private function add_friendship_removal_notification($mentor_id, $student_id) {
        if (bp_is_active('notifications')) {
            // Notify student
            bp_notifications_add_notification(array(
                'user_id'           => $student_id,
                'item_id'           => $mentor_id,
                'secondary_item_id' => 0,
                'component_name'    => 'bzw_mentor',
                'component_action'  => 'bzw_mentor_removed',
                'date_notified'     => bp_core_current_time(),
                'is_new'            => 1,
            ));
            
            // Notify mentor
            bp_notifications_add_notification(array(
                'user_id'           => $mentor_id,
                'item_id'           => $student_id,
                'secondary_item_id' => 0,
                'component_name'    => 'bzw_mentor',
                'component_action'  => 'bzw_student_removed',
                'date_notified'     => bp_core_current_time(),
                'is_new'            => 1,
            ));
        }
    }
}