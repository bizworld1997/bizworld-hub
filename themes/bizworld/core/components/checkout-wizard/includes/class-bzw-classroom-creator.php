<?php
/**
 * Classroom Creator Class
 * 
 * Handles the creation and setup of classroom groups in BuddyPress.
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
 * Classroom class for creating and managing classrooms
 * 
 * @since 1.0.0
 */
class BZW_Classroom_Creator {
    /**
     * The classroom ID after creation
     * 
     * @var int
     */
    private $classroom_id;
    
    /**
     * The name of the classroom
     * 
     * @var string
     */
    private $classroom_name;
    
    /**
     * The sanitized slug for the classroom
     * 
     * @var string
     */
    private $classroom_slug;
    
    /**
     * The parent school ID
     * 
     * @var int
     */
    private $school_id;
    
    /**
     * The parent school slug
     * 
     * @var string
     */
    private $school_slug;
    
    /**
     * The parent school name
     * 
     * @var string
     */
    private $school_name;
    
    /**
     * School trigram (3-letter code)
     * 
     * @var string
     */
    private $school_trigram;
    
    /**
     * Current school year
     * 
     * @var string
     */
    private $this_year;
    
    /**
     * Program SKU
     * 
     * @var string
     */
    private $program;
    
    /**
     * The educator user ID
     * 
     * @var int|null
     */
    private $educator_id;
    
    /**
     * Number of students for this classroom
     * 
     * @var int
     */
    private $students_count = 36;
    
    /**
     * Whether this classroom has a supply pack
     * 
     * @var bool
     */
    private $has_supply_pack = false;
    
    /**
     * Number of supply packs for this classroom
     * 
     * @var int
     */
    private $supply_pack_num = 0;

    /**
     * Whether this classroom has a supply book
     * 
     * @var bool
     */
    private $has_supply_book = false;

    /**
     * Number of supply books for this classroom
     * 
     * @var int
     */
    private $supply_books_num = 0;

    /**
     * The access type
     * 
     * @var string
     */
    private $access_type = 'school_access';
    
    /**
     * The state (US state or region)
     * 
     * @var string
     */
    private $state = '';
    
    /**
     * Constructor
     * 
     * @since 1.0.0
     * @param string $classroom_name The name of the classroom
     * @param int $school_id The school ID
     * @param string $school_name The name of the school
     * @param string $school_slug The school slug
     * @param string $school_trigram The school trigram
     * @param string $program The program SKU
     * @param int|null $educator_id The educator user ID
     * @param int $students_count Number of students for this classroom
     * @param bool $has_supply_pack Whether this classroom has a supply pack
     * @param bool $has_supply_book Whether this classroom has a supply book
     * @param int $supply_packs_num Number of supply packs for this classroom
     * @param int $supply_books_num Number of supply books for this classroom
     * @param string $access_type The access type: 'school_access' or 'classroom_access'
     * @param string $state The state (US state or region) from the order
     */
    public function __construct($classroom_name, 
    $school_id, 
    $school_name, 
    $school_slug, 
    $school_trigram, 
    $program, 
    $educator_id = null, 
    $students_count = 36, 
    $has_supply_pack = false, 
    $has_supply_book = false,
    $supply_packs_num = 0,
    $supply_books_num = 0,
    $access_type = 'school_access',
    $state = '') 
    {
        $this->classroom_name = $classroom_name;
        $this->school_id = $school_id;
        $this->school_name = $school_name;
        $this->school_slug = $school_slug;
        $this->school_trigram = $school_trigram;
        $this->program = $program;
        $this->educator_id = $educator_id;
        $this->students_count = max(36, intval($students_count)); // Ensure minimum of 36 students
        $this->has_supply_pack = (bool)$has_supply_pack;
        $this->has_supply_book = (bool)$has_supply_book;
        $this->supply_pack_num = intval($supply_packs_num);
        $this->supply_books_num = intval($supply_books_num);
        $this->access_type = $access_type;
        $this->state = $state;
        $this->this_year = get_option('school_year');
        
        // Generate the classroom slug based on access type and admin status
        if (isset($this->access_type) && $this->access_type === 'classroom_access') {
            // Check if the educator is an admin - if so, use school name even in classroom access mode
            if (!empty($educator_id) && user_can($educator_id, 'administrator')) {
                // For admin creating classroom: classroom-name-school-name
                $this->classroom_slug = sanitize_title_with_dashes($classroom_name . '-' . $school_name);
                error_log("Creating classroom slug for admin in classroom access: {$this->classroom_slug}");
            } else {
                // For regular classroom access: classroom-name-program
                $this->classroom_slug = sanitize_title_with_dashes($classroom_name . '-' . $program);
                error_log("Creating classroom slug for classroom access: {$this->classroom_slug}");
            }
        } else {
            // For school access: classroom-name-school-name
            $this->classroom_slug = sanitize_title_with_dashes($classroom_name . '-' . $school_name);
            error_log("Creating classroom slug for school access: {$this->classroom_slug}");
        }
        
        // Ensure slug is not too long (max 200 chars to be safe)
        if (strlen($this->classroom_slug) > 200) {
            $this->classroom_slug = substr($this->classroom_slug, 0, 180) . '-' . uniqid();
            error_log("Slug was too long, truncated to: {$this->classroom_slug}");
        }
    }
    
    /**
     * Create the classroom
     * 
     * @since 1.0.0
     * @return int|false The classroom ID or false if creation failed
     */
    public function create() {
        // Skip if classroom name is empty
        if (empty($this->classroom_name)) {
            file_put_contents(ABSPATH . 'wp-content/themes/bizworld/core/components/checkout-wizard/checkout-debug.log', 
                date('Y-m-d H:i:s') . " | ERROR: Cannot create classroom with empty name\n", FILE_APPEND);
            return false;
        }

        // Debug variables
        $logfile = ABSPATH . 'wp-content/themes/bizworld/core/components/checkout-wizard/checkout-debug.log';
        $current_user_id = get_current_user_id();
        $user_data = get_userdata($current_user_id);
        $user_roles = $user_data ? $user_data->roles : [];
        $user_info = "User ID: $current_user_id, Roles: " . implode(', ', $user_roles);
        
        // Log pre-creation info with all relevant parameters
        $log_params = "School ID: {$this->school_id}, School Name: {$this->school_name}, " .
                      "Program: {$this->program}, Educator ID: " . ($this->educator_id ?: 'none') . ", " .
                      "Students: {$this->students_count}, Supply Pack: " . ($this->has_supply_pack ? 'Yes' : 'No') . ", " .
                      "Supply Book: " . ($this->has_supply_book ? 'Yes' : 'No') . ", Access Type: {$this->access_type}, " .
                      "Supply Packs Num: {$this->supply_pack_num}, Supply Books Num: {$this->supply_books_num}, " .
                      "State: " . ($this->state ?: 'not specified');
        file_put_contents($logfile, date('Y-m-d H:i:s') . " | Attempting to create classroom '{$this->classroom_name}' | $log_params | $user_info\n", FILE_APPEND);

        // Create the classroom
        try {
            $group_args = [
                'name' => $this->classroom_name,
                'slug' => groups_check_slug($this->classroom_slug),
                'status' => 'hidden',
                'parent_id' => $this->school_id,
            ];
            
            file_put_contents($logfile, date('Y-m-d H:i:s') . " | Creating group with args: " . print_r($group_args, true) . "\n", FILE_APPEND);
            
            $this->classroom_id = groups_create_group($group_args);
            
            // Log classroom creation result
            if ($this->classroom_id) {
                $logmsg = date('Y-m-d H:i:s') . " | SUCCESS: Created classroom '{$this->classroom_name}' (ID: {$this->classroom_id}) with parent school ID: {$this->school_id}\n";
            } else {
                $logmsg = date('Y-m-d H:i:s') . " | ERROR: Failed to create classroom '{$this->classroom_name}'. groups_create_group returned: " . print_r($this->classroom_id, true) . "\n";
            }
            file_put_contents($logfile, $logmsg, FILE_APPEND);
        } catch (Exception $e) {
            $error_msg = date('Y-m-d H:i:s') . " | EXCEPTION: Error creating classroom: " . $e->getMessage() . "\n";
            file_put_contents($logfile, $error_msg, FILE_APPEND);
            error_log("Exception creating classroom: " . $e->getMessage());
            return false;
        }

        if (!$this->classroom_id) {
            error_log("Failed to create classroom '{$this->classroom_name}'");
            file_put_contents($logfile, date('Y-m-d H:i:s') . " | Failed to create classroom '{$this->classroom_name}'\n", FILE_APPEND);
            return false;
        }

        $this->setup_classroom_metadata();
        $this->enroll_educator();

        error_log("Classroom '{$this->classroom_name}' created successfully with ID: {$this->classroom_id}");
        file_put_contents($logfile, date('Y-m-d H:i:s') . " | Classroom '{$this->classroom_name}' setup complete.\n", FILE_APPEND);
        return $this->classroom_id;
    }
    
    /**
     * Setup classroom metadata
     *
     * @since 1.0.0
     * @return void
     */
    private function setup_classroom_metadata() {
        global $wpdb;
        
        $args = array(
            'meta_query' => array(
                array(
                    'key' => '_sync_group_id',
                    'value' => $this->classroom_id,
                )
            ),
            'post_type' => 'groups',
            'post_status' => 'publish',
            'posts_per_page' => -1,
        );
        $bp_group_id = get_posts($args);

        if (!empty($bp_group_id)) {
            $ld_group_id = $bp_group_id[0]->ID;
            
            // Modify the post's "guid" to match classroom_slug
            $classroom_link = bp_get_groups_directory_permalink() . $this->classroom_slug . '/';
            
            // Setup group type (program)
            if (!empty($this->program)) {
                // Log before setting up group type
                $log_file = ABSPATH . 'wp-content/themes/bizworld/core/components/checkout-wizard/checkout-wizard.log';
                $log_msg = date('Y-m-d H:i:s') . " | About to setup classroom type for classroom ID: {$this->classroom_id}, Program: {$this->program}, Access Type: {$this->access_type}\n";
                file_put_contents($log_file, $log_msg, FILE_APPEND);
                
                $this->setup_classroom_type();
            } else {
                // Log missing program
                $log_file = ABSPATH . 'wp-content/themes/bizworld/core/components/checkout-wizard/checkout-wizard.log';
                $log_msg = date('Y-m-d H:i:s') . " | No program specified for classroom ID: {$this->classroom_id}, skipping group type setup\n";
                file_put_contents($log_file, $log_msg, FILE_APPEND);
            }
            
            // Update parent ID in database
            if (!empty($this->school_id)) {
                $wpdb->update(
                    $wpdb->prefix . 'bp_groups',
                    array('parent_id' => $this->school_id),
                    array('id' => $this->classroom_id)
                );
            }
            
            // Set default classroom metadata
            if (function_exists('groups_update_groupmeta')) {
                // Set school name in classroom metadata
                groups_update_groupmeta($this->classroom_id, 'school_name', $this->school_name);
                
                // Set current school year
                $current_year = date('Y');
                $next_year = $current_year + 1;
                $school_year = "$current_year-$next_year";
                groups_update_groupmeta($this->classroom_id, 'school_year', $school_year);
                
                // Default classroom settings
                $classroom_code = substr(md5(uniqid(rand(), true)), 0, 10);
                groups_update_groupmeta($this->classroom_id, 'invite_status', 'admins');
                groups_update_groupmeta($this->classroom_id, 'classroom_code', $classroom_code);
                groups_update_groupmeta($this->classroom_id, 'collection_type', 'school_classroom');
                groups_update_groupmeta($this->classroom_id, 'school_type', 'school_classroom');
                groups_update_groupmeta($this->classroom_id, 'class_program', $this->program);
                
                // Get student count from instance property if available, or use default
                $base_seats = 36;
                $students_count = isset($this->students_count) ? $this->students_count : $base_seats;
                $extra_seats = max(0, $students_count - $base_seats);
                
                // Update seat settings
                groups_update_groupmeta($this->classroom_id, 'classroom_global_seats', $students_count);
                groups_update_groupmeta($this->classroom_id, 'classroom_available_seats', $students_count);
                groups_update_groupmeta($this->classroom_id, 'classroom_purchased_seats', $extra_seats);
                groups_update_groupmeta($this->classroom_id, 'available_seats', $students_count);
                
                // Save state information if provided
                if (!empty($this->state)) {
                    groups_update_groupmeta($this->classroom_id, 'state', $this->state);
                    groups_update_groupmeta($this->classroom_id, 'classroom_state', $this->state);
                    
                    // Log state information
                    $log_file = ABSPATH . 'wp-content/themes/bizworld/core/components/checkout-wizard/checkout-wizard.log';
                    $log_msg = date('Y-m-d H:i:s') . " | Saved state '{$this->state}' for classroom ID: {$this->classroom_id}\n";
                    file_put_contents($log_file, $log_msg, FILE_APPEND);
                }
                
                // Set supply pack status from instance property if available
                $has_supply_pack = isset($this->has_supply_pack) ? ($this->has_supply_pack ? 1 : 0) : 0;
                groups_update_groupmeta($this->classroom_id, 'has_supply_pack', $has_supply_pack);

                $has_supply_book = isset($this->has_supply_book) ? ($this->has_supply_book ? 1 : 0) : 0;
                groups_update_groupmeta($this->classroom_id, 'has_supply_book', $has_supply_book);

                // Set supply pack numbers
                groups_update_groupmeta($this->classroom_id, 'supply_pack_num', $this->supply_pack_num);
                groups_update_groupmeta($this->classroom_id, 'supply_books_num', $this->supply_books_num);
                
                // Add subscription information to all classrooms
                // All classrooms now have their own subscription, regardless of access type
                $subscription_start = current_time('mysql');
                $subscription_end = date('Y-m-d H:i:s', strtotime('+1 year'));
                groups_update_groupmeta($this->classroom_id, 'subscription_start', $subscription_start);
                groups_update_groupmeta($this->classroom_id, 'subscription_end', $subscription_end);
                groups_update_groupmeta($this->classroom_id, 'subscription_status', 'active');
                
                groups_update_groupmeta($this->classroom_id, 'purchase_date', date('Y-m-d H:i:s'));
                
                // Save the state to both district and state fields for better compatibility with reports
                if (!empty($this->state)) {
                    groups_update_groupmeta($this->classroom_id, 'state', $this->state);
                    groups_update_groupmeta($this->classroom_id, 'district', $this->state);
                    groups_update_groupmeta($this->classroom_id, 'classroom_state', $this->state);
                    groups_update_groupmeta($this->classroom_id, 'school_district', $this->state);
                }
                
                // Log with better information for debugging
                $log_message = "Classroom {$this->classroom_id} ({$this->classroom_name}) seats configured:";
                $log_message .= " Access Type: {$this->access_type},";
                $log_message .= " Students: $students_count,";
                $log_message .= " Base: $base_seats,";
                $log_message .= " Extra: $extra_seats,";
                $log_message .= " Supply Pack: " . ($has_supply_pack ? "Yes" : "No");
                $log_message .= " State: " . ($this->state ? $this->state : "Not specified");
                
                if (function_exists('bzw_log')) {
                    bzw_log($log_message, "CLASSROOM_SEATS");
                } else {
                    error_log($log_message);
                }
            }
            
            // Enroll courses for this classroom
            // Check if there's a specific program for this classroom
            $program_to_use = isset($this->program) ? $this->program : null; 
            
            // Override with specific classroom program if provided
            if (property_exists($this, 'classroom_program')) {
                $program_to_use = $this->classroom_program;
            }
            
            $courses = get_courses_from_program($program_to_use);
            foreach ($courses as $course) {
                update_post_meta($course, 'learndash_group_enrolled_' . $ld_group_id, time());
            }
            
            // Update LearnDash group post
            wp_update_post(array(
                'ID' => $ld_group_id,
                'guid' => $classroom_link,
                'post_name' => $this->classroom_slug,
            ));
            
            // Generate classroom code
            $base_code = $this->school_trigram . $ld_group_id . $this->classroom_slug;
            $classroom_code = substr(md5($base_code), 0, 10);
            
            // Update classroom metadata
            groups_update_groupmeta($this->classroom_id, 'invite_status', 'admins');
            groups_update_groupmeta($this->classroom_id, 'school_name', $this->school_name);
            groups_update_groupmeta($this->classroom_id, 'school_year', $this->this_year);
            groups_update_groupmeta($this->classroom_id, 'classroom_code', $classroom_code);
            groups_update_groupmeta($this->classroom_id, 'collection_type', 'school_classroom');
            groups_update_groupmeta($this->classroom_id, 'school_type', 'school_classroom');
            
            // Setup classroom seats - only if not already set above
            if (!groups_get_groupmeta($this->classroom_id, 'classroom_global_seats', true)) {
                $purchased_seats = 0;
                $global_seats = CLASSROOM_BASE_SEATS + $purchased_seats;
                $student_count = function_exists('get_classroom_students') ? count(get_classroom_students($this->classroom_id)) : 0;
                $available_seats = $global_seats - $student_count;
                
                groups_update_groupmeta($this->classroom_id, 'classroom_global_seats', $global_seats);
                groups_update_groupmeta($this->classroom_id, 'classroom_available_seats', $available_seats);
                groups_update_groupmeta($this->classroom_id, 'classroom_purchased_seats', $purchased_seats);
            }
        }
    }
    
    /**
     * Setup classroom type (program)
     *
     * @since 1.0.0
     * @return void
     */
    private function setup_classroom_type() {
        // Log starting point
        $log_file = ABSPATH . 'wp-content/themes/bizworld/core/components/checkout-wizard/checkout-wizard.log';
        $log_msg = date('Y-m-d H:i:s') . " | Setting up classroom type for classroom ID: {$this->classroom_id}, Program: {$this->program}\n";
        file_put_contents($log_file, $log_msg, FILE_APPEND);
        
        $group_type_args = array(
            'meta_query' => array(
                array(
                    'key' => '_bp_group_type_key',
                    'value' => $this->program,
                ),
            ),
            'post_type' => 'bp-group-type',
            'post_status' => 'publish',
            'posts_per_page' => -1,
        );

        $group_type_post = get_posts($group_type_args);
        
        // Log query results
        $log_msg = date('Y-m-d H:i:s') . " | Group type query found " . count($group_type_post) . " posts for program: {$this->program}\n";
        file_put_contents($log_file, $log_msg, FILE_APPEND);

        if (!empty($group_type_post)) {
            $group_type_post_id = $group_type_post[0]->ID;
            $group_type_slug = get_post_meta($group_type_post_id, '_bp_group_type_key', true);
            
            // Log the group type slug being used
            $log_msg = date('Y-m-d H:i:s') . " | Setting group type to: {$group_type_slug} for classroom ID: {$this->classroom_id}\n";
            file_put_contents($log_file, $log_msg, FILE_APPEND);
            
            bp_groups_set_group_type($this->classroom_id, $group_type_slug);
            
            // Log success
            $log_msg = date('Y-m-d H:i:s') . " | Successfully set group type for classroom ID: {$this->classroom_id}\n";
            file_put_contents($log_file, $log_msg, FILE_APPEND);
        } else {
            // Log failure
            $log_msg = date('Y-m-d H:i:s') . " | Failed to find group type post for program: {$this->program}\n";
            file_put_contents($log_file, $log_msg, FILE_APPEND);
        }
    }
    
    /**
     * @return void
     */
    private function enroll_educator() {
        // First add the educator if specified
        if (!empty($this->educator_id)) {
            // Check if the educator is an admin - if so, don't enroll them as educator
            if (user_can($this->educator_id, 'administrator')) {
                // Admin is creating classroom - just enroll school organizers, don't add admin as educator
                $this->enroll_school_organizers();
                return;
            }
            
            // For non-admin users, proceed with normal educator enrollment
            // Add the user to the classroom group
            $classroom_result = groups_join_group($this->classroom_id, $this->educator_id);
            if ($classroom_result) {
                groups_promote_member($this->educator_id, $this->classroom_id, 'admin');
            }
            
            // Add the user to the school group
            $school_result = groups_join_group($this->school_id, $this->educator_id);
            if ($school_result) {
                groups_promote_member($this->educator_id, $this->school_id, 'admin');
            }
            
            // Auto-enroll educator into the main BuddyBoss group (ID: 1395)
            groups_join_group(1395, $this->educator_id);
        }
        
        // Now add all administrators to the groups
        // $this->enroll_administrators();
    }

    /**
     * Enroll all administrators to classroom and school groups
     * Uses both LearnDash and BuddyBoss methods for comprehensive enrollment
     * 
     * @return void
     */
    private function enroll_administrators() {
        // Get all administrators (users with administrator role)
        $administrators = get_users(array(
            'role' => 'administrator',
            'fields' => 'ID'
        ));
        
        // Log function for consistent logging
        $log_function = function_exists('bzw_log') ? 'bzw_log' : 'error_log';
        
        foreach ($administrators as $admin_id) {
            // Add to classroom group (BuddyBoss)
            $this->add_admin_to_group($admin_id, $this->classroom_id, 'classroom', $log_function);
            
            // Add to school group (BuddyBoss)  
            $this->add_admin_to_group($admin_id, $this->school_id, 'school', $log_function);
            
            // LearnDash enrollment - Get the corresponding LearnDash group
            $ld_group_id = $this->get_learndash_group_id($this->classroom_id);
            
            if ($ld_group_id) {
                // Method 1: Use LearnDash function if available
                if (function_exists('learndash_set_group_leader_user')) {
                    $ld_result = learndash_set_group_leader_user($ld_group_id, $admin_id);
                    if ($ld_result) {
                        $log_function("Added admin ID {$admin_id} as LearnDash group leader to group {$ld_group_id}", "LEARNDASH_ACCESS");
                    } else {
                        $log_function("Failed to add admin ID {$admin_id} as LearnDash group leader to group {$ld_group_id}", "LEARNDASH_ACCESS");
                    }
                }
                
                // Method 2: Direct postmeta update for learndash_group_leaders
                $current_leaders = get_post_meta($ld_group_id, 'learndash_group_leaders', true);
                if (!is_array($current_leaders)) {
                    $current_leaders = array();
                }
                
                // Add admin if not already a leader
                if (!in_array($admin_id, $current_leaders)) {
                    $current_leaders[] = $admin_id;
                    update_post_meta($ld_group_id, 'learndash_group_leaders', $current_leaders);
                    $log_function("Added admin ID {$admin_id} to learndash_group_leaders meta for group {$ld_group_id}", "LEARNDASH_META");
                }
                
                // Also update the reverse relationship - user's group leader meta
                $user_group_leaders = get_user_meta($admin_id, 'learndash_group_leaders', true);
                if (!is_array($user_group_leaders)) {
                    $user_group_leaders = array();
                }
                
                if (!in_array($ld_group_id, $user_group_leaders)) {
                    $user_group_leaders[] = $ld_group_id;
                    update_user_meta($admin_id, 'learndash_group_leaders', $user_group_leaders);
                    $log_function("Updated user {$admin_id} learndash_group_leaders meta to include group {$ld_group_id}", "LEARNDASH_USER_META");
                }
            }
        }
        
        $log_function("Completed administrator enrollment for classroom {$this->classroom_id} and school {$this->school_id}", "ADMIN_ENROLLMENT");
    }

    /**
     * Get the LearnDash group ID that corresponds to a BuddyPress group ID
     * 
     * @param int $bp_group_id BuddyPress group ID
     * @return int|false LearnDash group ID or false if not found
     */
    private function get_learndash_group_id($bp_group_id) {
        $args = array(
            'meta_query' => array(
                array(
                    'key' => '_sync_group_id',
                    'value' => $bp_group_id,
                )
            ),
            'post_type' => 'groups',
            'post_status' => 'publish',
            'posts_per_page' => 1,
            'fields' => 'ids'
        );
        
        $ld_groups = get_posts($args);
        
        return !empty($ld_groups) ? $ld_groups[0] : false;
    }

    /**
     * Add an administrator to a specific group
     * 
     * @param int $admin_id Administrator user ID
     * @param int $group_id Group ID to add admin to
     * @param string $group_type Type of group for logging (classroom, school, etc.)
     * @param callable $log_function Logging function to use
     * @return void
     */
    private function add_admin_to_group($admin_id, $group_id, $group_type, $log_function) {
        if (!groups_is_user_member($admin_id, $group_id)) {
            $result = groups_join_group($group_id, $admin_id);
            if ($result) {
                groups_promote_member($admin_id, $group_id, 'admin');
                $log_function("Added admin ID {$admin_id} to {$group_type} {$group_id}", "GROUP_ACCESS");
            } else {
                $log_function("Failed to add admin ID {$admin_id} to {$group_type} {$group_id}", "GROUP_ACCESS");
            }
        } else {
            // If they're already a member but not an admin, make sure they are an admin
            if (!groups_is_user_admin($admin_id, $group_id)) {
                groups_promote_member($admin_id, $group_id, 'admin');
                $log_function("Promoted existing admin ID {$admin_id} to admin of {$group_type} {$group_id}", "GROUP_ACCESS");
            }
        }
    }
    
    /**
     * Get the classroom ID
     *
     * @since 1.0.0
     * @return int The classroom ID
     */
    public function get_id() {
        return $this->classroom_id;
    }
    
    /**
     * Enroll school organizers to the classroom when an admin creates it
     * This automatically adds all admins/organizers of the selected school to the new classroom
     * 
     * @return void
     */
    private function enroll_school_organizers() {
        // Log function for consistent logging
        $log_function = function_exists('bzw_log') ? 'bzw_log' : 'error_log';
        
        $log_function("Starting to enroll school organizers for classroom {$this->classroom_id} from school {$this->school_id}", "SCHOOL_ORGANIZERS");
        
        // Get all admins of the school group
        $school_admins = groups_get_group_members(array(
            'group_id' => $this->school_id,
            'group_role' => array('admin'),
            'per_page' => -1,
            'exclude_admins_mods' => false
        ));
        
        if (!empty($school_admins['members'])) {
            $log_function("Found " . count($school_admins['members']) . " school organizers to enroll", "SCHOOL_ORGANIZERS");
            
            foreach ($school_admins['members'] as $organizer) {
                $organizer_id = $organizer->ID;
                
                // Skip if this is already the educator who created the classroom
                if ($organizer_id == $this->educator_id) {
                    continue;
                }
                
                // Add organizer to the classroom
                if (!groups_is_user_member($organizer_id, $this->classroom_id)) {
                    $result = groups_join_group($this->classroom_id, $organizer_id);
                    if ($result) {
                        // Make them an admin of the classroom too
                        groups_promote_member($organizer_id, $this->classroom_id, 'admin');
                        $log_function("Added school organizer {$organizer_id} as admin to classroom {$this->classroom_id}", "SCHOOL_ORGANIZERS");
                        
                        // Also add them to LearnDash group if it exists
                        $ld_group_id = $this->get_learndash_group_id($this->classroom_id);
                        if ($ld_group_id) {
                            // Add as LearnDash group leader
                            $current_leaders = get_post_meta($ld_group_id, 'learndash_group_leaders', true);
                            if (!is_array($current_leaders)) {
                                $current_leaders = array();
                            }
                            
                            if (!in_array($organizer_id, $current_leaders)) {
                                $current_leaders[] = $organizer_id;
                                update_post_meta($ld_group_id, 'learndash_group_leaders', $current_leaders);
                                
                                // Update user's group leader meta
                                $user_group_leaders = get_user_meta($organizer_id, 'learndash_group_leaders', true);
                                if (!is_array($user_group_leaders)) {
                                    $user_group_leaders = array();
                                }
                                if (!in_array($ld_group_id, $user_group_leaders)) {
                                    $user_group_leaders[] = $ld_group_id;
                                    update_user_meta($organizer_id, 'learndash_group_leaders', $user_group_leaders);
                                }
                                
                                $log_function("Added school organizer {$organizer_id} as LearnDash group leader for classroom {$this->classroom_id}", "SCHOOL_ORGANIZERS");
                            }
                        }
                    } else {
                        $log_function("Failed to add school organizer {$organizer_id} to classroom {$this->classroom_id}", "SCHOOL_ORGANIZERS");
                    }
                } else {
                    // If they're already a member, make sure they're an admin
                    if (!groups_is_user_admin($organizer_id, $this->classroom_id)) {
                        groups_promote_member($organizer_id, $this->classroom_id, 'admin');
                        $log_function("Promoted existing school organizer {$organizer_id} to admin of classroom {$this->classroom_id}", "SCHOOL_ORGANIZERS");
                    }
                }
            }
        } else {
            $log_function("No school organizers found for school {$this->school_id}", "SCHOOL_ORGANIZERS");
        }
        
        $log_function("Completed enrolling school organizers for classroom {$this->classroom_id}", "SCHOOL_ORGANIZERS");
    }
}
