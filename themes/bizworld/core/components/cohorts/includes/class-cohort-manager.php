<?php
/**
 * Cohort Manager Class - Refactored
 * Handles all cohort-related operations and integrations
 *
 * @package BizWorld
 */
if (!defined('ABSPATH')) {
    exit;
}
class BZW_Cohort_Manager {
    private static $instance = null;
    // Configuration arrays to reduce repetition
    private $nav_items = [
        ['name' => 'Businesses', 'slug' => 'businesses', 'screen' => 'businesses', 'position' => 1],
        ['name' => 'Chat', 'slug' => 'messages', 'screen' => 'chat', 'position' => 2],
        ['name' => 'Business Coaches', 'slug' => 'mentors', 'screen' => 'mentors', 'position' => 5],
        ['name' => 'Students', 'slug' => 'business-students', 'screen' => 'business-students', 'position' => 4],
    ];
    private $unwanted_nav = ['courses', 'assessment', 'students', 'invite', 'admin', 'educators', 'subgroups'];
    private $ajax_actions = [
        'create_business' => 'handle_create_business',
        'delete_business' => 'handle_delete_business',
        'create_cohort' => 'handle_create_cohort',
    ];
    public static function get_instance() {
        return self::$instance ?: (self::$instance = new self());
    }
    private function __construct() {
        $this->init_hooks();
    }
    private function init_hooks() {
        // Navigation setup
        add_action('bp_setup_nav', [$this, 'setup_navigation'], 100);
        add_action('template_redirect', [$this, 'customize_cohort_nav'], 1);
        // AJAX handlers
        foreach ($this->ajax_actions as $action => $method) {
            add_action("wp_ajax_bzw_{$action}", [$this, $method]);
        }
        // Member management
        add_action('groups_join_group', [$this, 'check_cohort_member_limit'], 10, 2);
        // Rename default tab to 'Materials' for cohort groups only
        add_action('bp_setup_nav', 'customize_default_nav', 100);
        // Sort nav_items based on position
        usort($this->nav_items, function($a, $b) {
            $result = $a['position'] - $b['position'];
            return $result;
        });
    }
    public function register_business_group_type() {
        bp_groups_register_group_type('business', [
            'labels' => [
                'name' => __('Businesses', 'bzw-theme'),
                'singular_name' => __('Business', 'bzw-theme'),
            ],
            'has_directory' => true,
            'show_in_create_screen' => false,
            'show_in_list' => true,
            'description' => __('Business groups created within cohorts', 'bzw-theme'),
        ]);
    }
    public function setup_navigation() {
        if (!$this->is_cohort_group()) return;
        // Legacy business tab for compatibility
        if (groups_get_groupmeta(bp_get_current_group_id(), 'yes_program')) {
            bp_core_new_subnav_item([
                'name' => __('Business', 'bzw-theme'),
                'slug' => 'business',
                'parent_url' => bp_get_group_permalink(groups_get_current_group()),
                'parent_slug' => bp_get_current_group_slug(),
                'screen_function' => [$this, 'display_business_tab'],
                'position' => 30,
            ]);
        }
    }
    public function customize_cohort_nav() {
        if (!$this->is_cohort_group()) return;
        $this->remove_unwanted_nav();
        $this->add_custom_nav();
        $this->add_nav_cleanup_script();
    }
    private function is_cohort_group() {
        return bp_is_group() && 
               function_exists('bp_groups_get_group_type') && 
               bp_groups_get_group_type(bp_get_current_group_id()) === 'cohort';
    }
    private function remove_unwanted_nav() {
        $slug = bp_get_current_group_slug();
        foreach ($this->unwanted_nav as $item) {
            bp_core_remove_subnav_item($slug, $item);
        }
    }
    private function is_business_student($user) {
        $roles = (array) $user->roles;
        return in_array('cohort_student', $roles);
    }
    private function add_custom_nav() {
        $group = groups_get_current_group();
        if (!$group) return;
        $user = wp_get_current_user();
        $is_student = $this->is_business_student($user);
        $is_mentor = $this->is_mentor($user->ID);
        $is_admin = current_user_can('manage_options');
        // Remove existing 'activity' item
        $this->nav_items = array_filter($this->nav_items, function($item) {
            return $item['slug'] !== 'activity';
        });
        foreach ($this->nav_items as $i => $item) {
            // Skip 'Business Students', 'Mentors', and 'Businesses' for students, but allow for mentors
            if ($is_student && !$is_mentor && in_array($item['screen'], ['business-students', 'mentors', 'businesses'])) {
                continue;
            }
            // Skip chat tab for non-admins
            if ($item['screen'] === 'chat' && !$is_admin) {
                continue;
            }
            // Determine the screen function: use built-in for activity, custom otherwise
            if ($item['screen'] === 'activity') {
                // Use the correct BuddyPress activity screen function
                if (function_exists('bp_groups_screen_activity')) {
                    $screen_function = 'bp_groups_screen_activity';
                } elseif (function_exists('groups_screen_activity')) {
                    $screen_function = 'groups_screen_activity';
                } else {
                    // Fallback: create custom activity display function
                    $screen_function = function() use ($group) {
                        // Ensure we're in the right context
                        if (!bp_is_group()) {
                            return;
                        }
                        // Load activity template
                        add_action('bp_template_content', function() {
                            // Display group activity stream
                            if (bp_is_active('activity')) {
                                ?>
                                <div class="activity single-group">
                                    <?php bp_get_template_part('activity/activity-loop'); ?>
                                </div>
                                <?php
                            } else {
                                echo '<p>Activity component is not enabled.</p>';
                            }
                        });
                        // Load the template
                        bp_core_load_template('groups/single/home');
                    };
                }
            } else {
                $screen_function = function() use ($item) {
                    $this->display_screen($item['screen']);
                };
            }
            bp_core_new_subnav_item([
                'name' => __($item['name'], 'bzw-theme'),
                'slug' => $item['slug'],
                'parent_url' => bp_get_group_permalink($group),
                'parent_slug' => bp_get_current_group_slug(),
                'screen_function' => $screen_function,
                'position' => 10 + ($i * 10),
                'user_has_access' => true, // Ensure access is granted
                'site_admin_only' => false,
                'item_css_id' => $item['slug'] // Add CSS ID for styling
            ]);
        }
    }
    private function add_nav_cleanup_script() {
        add_action('wp_footer', function() {
            ?>
            <script>
            jQuery(document).ready(function($) {
                var unwanted = <?php echo json_encode($this->unwanted_nav); ?>;
                $.each(unwanted, function(i, slug) {
                    $('#subnav li[id*="' + slug + '"], #subnav a[href*="/' + slug + '/"]').parent().hide();
                });
            });
            </script>
            <?php
        }, 1);
    }
    public function display_screen($screen_type) {
        $titles = [
            'materials' => 'Materials',
            'businesses' => 'Businesses 2.0', 
            'chat' => 'Chat',
            'mentors' => 'Cohort Mentors',
            'business-students' => 'Business Students'
        ];
        add_action('bp_template_title', function() use ($titles, $screen_type) {
            echo esc_html(__($titles[$screen_type] ?? 'Content', 'bzw-theme'));
        });
        add_action('bp_template_content', function() use ($screen_type) {
            $this->render_screen_content($screen_type);
        });
        bp_core_load_template(apply_filters('bp_core_template_plugin', 'groups/single/plugins'));
    }
    private function render_screen_content($screen_type) {
        switch ($screen_type) {
            case 'businesses':
                include BZW_THEME_PATH . 'core/components/cohorts/templates/businesses.php';
                break;
            case 'mentors':
                include COHORT_TEMPLATE_DIR . 'mentors.php';
                break;
            case 'mentor-businesses':
                include COHORT_TEMPLATE_DIR . 'mentor-businesses.php';
                break;
            case 'business-students':
                include COHORT_TEMPLATE_DIR . 'business-students.php';
                break;
            default:
                do_action("bzw_group_{$screen_type}_screen");
                break;
        }
    }
    public function display_business_tab() {
        add_action('bp_template_title', function() { 
            echo '<div class="business-group-title">' . __('Business Group', 'bzw-theme') . '</div>'; 
        });
        add_action('bp_template_content', [$this, 'business_tab_content']);
        bp_core_load_template(apply_filters('bp_core_template_plugin', 'members/single/plugins'));
    }
    public function business_tab_content() {
        $cohort_id = bp_get_current_group_id();
        $business_id = groups_get_groupmeta($cohort_id, 'business_group_id');
        if (!$business_id || !($business = groups_get_group($business_id))) {
            echo '<p>' . __('Business group not found.', 'bzw-theme') . '</p>';
            return;
        }
        $members = groups_get_group_members(['group_id' => $business_id, 'per_page' => 50]);
        include BZW_THEME_PATH . 'core/components/cohorts/templates/business-group-content.php';
    }
    // AJAX Handlers - Simplified with common validation
    private function validate_ajax_request($nonce_action, $required_fields = []) {
        if (!check_ajax_referer($nonce_action, 'security', false)) {
            wp_send_json_error(__('Invalid security token.', 'bzw-theme'));
        }
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                wp_send_json_error(sprintf(__('Missing required field: %s', 'bzw-theme'), $field));
            }
        }
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Insufficient permissions.', 'bzw-theme'));
        }
    }
    public function handle_create_business() {
        // Verify nonce
        if (!isset($_POST['security'])) {
            wp_send_json_error(__('Security token missing.', 'bzw-theme'));
            return;
        }
        if (!wp_verify_nonce($_POST['security'], 'bzw_create_business_nonce')) {
            wp_send_json_error(__('Invalid security token.', 'bzw-theme'));
            return;
        }
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('You do not have permission to create businesses.', 'bzw-theme'));
            return;
        }
        
        // Get and validate required fields
        $business_name = isset($_POST['business_name']) ? sanitize_text_field($_POST['business_name']) : '';
        $cohort_id = isset($_POST['cohort_id']) ? intval($_POST['cohort_id']) : 0;
        
        // If cohort_id is not provided, try to get it from current group
        if (empty($cohort_id) && function_exists('bp_get_current_group_id')) {
            $cohort_id = bp_get_current_group_id();
        }
        
        // Check for student_id or business_student parameter
        $student_id = 0;
        if (isset($_POST['student_id']) && !empty($_POST['student_id'])) {
            $student_id = intval($_POST['student_id']);
        } elseif (isset($_POST['business_student']) && !empty($_POST['business_student'])) {
            $student_id = intval($_POST['business_student']);
        }
        
        $is_admin_request = isset($_POST['is_admin']) && $_POST['is_admin'] === 'true';
        
        // Log the incoming data for debugging
        error_log('BZW: Create Business Request - ' . json_encode([
            'business_name' => $business_name,
            'cohort_id' => $cohort_id,
            'student_id' => $student_id,
            'post_data' => $_POST,
        ]));
        
        if (empty($business_name) || empty($cohort_id)) {
            wp_send_json_error(array(
                'message' => __('Please fill in all required fields.', 'bzw-theme'),
                'debug' => array(
                    'business_name' => $business_name,
                    'cohort_id' => $cohort_id,
                    'post_data' => $_POST,
                    'current_group_id' => function_exists('bp_get_current_group_id') ? bp_get_current_group_id() : 'function_not_available'
                )
            ));
            return;
        }
        
        // Verify cohort exists
        $cohort = groups_get_group($cohort_id);
        if (!$cohort) {
            wp_send_json_error(__('Cohort not found.', 'bzw-theme'));
            return;
        }
        
        try {
            // Delegate business creation to BusinessManager
            $business_manager = BZW_Business_Manager::get_instance();
            $business_id = $business_manager->create_business($cohort_id, $business_name, $student_id);
            
            if (is_wp_error($business_id)) {
                throw new Exception($business_id->get_error_message());
            }
            
            // CRITICAL FIX: Handle role assignment after business creation
            if ($student_id && $business_id) {
                // Ensure the user has the "student" WordPress role
                $user = get_user_by('id', $student_id);
                // if ($user && !$user->has_role('cohort_student')) {
                //     $user->add_role('cohort_student');
                // }
                
                // Ensure the student is added to the business group with correct roles
                if (!groups_is_user_member($student_id, $business_id)) {
                    // Add student to the business group first
                    $join_result = groups_join_group($business_id, $student_id);
                    if (!$join_result) {
                        error_log("Failed to add user {$student_id} to business group {$business_id}");
                    }
                }
                
                // Set the correct roles for the student in the business group
                $this->set_business_group_roles($student_id, $business_id, 'cohort_student');
                
                // Ensure business group type is set correctly
                $this->ensure_business_group_type($business_id);
                
                // Assign courses to business group if not already done
                $this->check_assign_course_to_business_group($business_id);
            }
            
            wp_send_json_success(array(
                'message' => __('Business created successfully.', 'bzw-theme'),
                'business_id' => $business_id,
                'student_roles_set' => $student_id ? true : false
            ));
            
        } catch (Exception $e) {
            wp_send_json_error($e->getMessage());
        }
    }
    
    public function handle_delete_business() {
        // Start output buffering to catch any unwanted output
        ob_start();
    
        $log_file = WP_CONTENT_DIR . '/bizchaos.log';
        file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Starting handle_delete_business AJAX handler\n", FILE_APPEND);
    
        // Register shutdown function to catch fatal errors
        register_shutdown_function(function () use ($log_file) {
            $error = error_get_last();
            if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
                file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Fatal error caught in shutdown handler: {$error['message']} in {$error['file']} on line {$error['line']}\n", FILE_APPEND);
                header('Content-Type: application/json');
                wp_send_json_error(['message' => 'A fatal error occurred. Please check logs.']);
            }
        });
    
        try {
            // Security checks
            if (!isset($_POST['security'])) {
                file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Security token missing in delete business request\n", FILE_APPEND);
                ob_clean();
                wp_send_json_error(['message' => 'Security token missing.']);
                return;
            }
    
            if (!wp_verify_nonce($_POST['security'], 'bzw_delete_business_nonce')) {
                file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Invalid security token in delete business request\n", FILE_APPEND);
                ob_clean();
                wp_send_json_error(['message' => 'Invalid security token.']);
                return;
            }
    
            if (!current_user_can('manage_options')) {
                file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "User does not have permission to delete businesses\n", FILE_APPEND);
                ob_clean();
                wp_send_json_error(['message' => 'You do not have permission to delete businesses.']);
                return;
            }
    
            $business_id = isset($_POST['business_id']) ? intval($_POST['business_id']) : 0;
            $cohort_id = isset($_POST['cohort_id']) ? intval($_POST['cohort_id']) : 0;
            $student_id = isset($_POST['student_id']) ? intval($_POST['student_id']) : 0;
    
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Delete business request parameters - business_id: {$business_id}, cohort_id: {$cohort_id}, student_id: {$student_id}\n", FILE_APPEND);
    
            if (empty($business_id) || empty($cohort_id)) {
                file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Missing required fields in delete business request\n", FILE_APPEND);
                ob_clean();
                wp_send_json_error(['message' => 'Missing required fields.']);
                return;
            }
    
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Attempting to delete business through BusinessManager\n", FILE_APPEND);
    
            $business_manager = BZW_Business_Manager::get_instance();
            $deletion_result = $business_manager->delete_business($business_id, $cohort_id, $student_id);
    
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Deletion result received: " . json_encode($deletion_result) . "\n", FILE_APPEND);
    
            if (!$deletion_result['success']) {
                file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Business deletion failed: " . $deletion_result['message'] . "\n", FILE_APPEND);
                ob_clean();
                wp_send_json_error(['message' => $deletion_result['message']]);
                return;
            }
    
            // Get cohort_ld_group_id - handle both string and empty cases
            $cohort_ld_group_id = isset($deletion_result['cohort_ld_group_id']) ? $deletion_result['cohort_ld_group_id'] : '';
            
            // Convert empty string to null for cleaner logging
            $cohort_ld_group_id_for_action = empty($cohort_ld_group_id) ? null : $cohort_ld_group_id;
    
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "About to trigger action: bzw_business_deleted with parameters - student_id: {$student_id}, cohort_id: {$cohort_id}, cohort_ld_group_id: " . ($cohort_ld_group_id_for_action ?? 'null') . "\n", FILE_APPEND);
            
            // Fire the action with detailed logging
            try {
                // Check if there are any hooks registered for this action
                $has_hooks = has_action('bzw_business_deleted');
                file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Hooks registered for bzw_business_deleted: " . ($has_hooks ? 'Yes' : 'No') . "\n", FILE_APPEND);
                
                // Fire the action
                file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Executing do_action now...\n", FILE_APPEND);
                do_action('bzw_business_deleted', $student_id, $cohort_id);
                file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "do_action completed without throwing exception\n", FILE_APPEND);
                
                // Additional success logging
                file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Action completed successfully. Student ID: {$student_id}, Cohort ID: {$cohort_id}, Group ID: " . ($cohort_ld_group_id_for_action ?? 'null') . "\n", FILE_APPEND);
                
            } catch (Exception $action_error) {
                file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Exception during action: " . $action_error->getMessage() . "\n", FILE_APPEND);
                file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Exception trace: " . $action_error->getTraceAsString() . "\n", FILE_APPEND);
            } catch (Error $action_error) {
                file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Fatal error during action: " . $action_error->getMessage() . "\n", FILE_APPEND);
                file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Fatal error trace: " . $action_error->getTraceAsString() . "\n", FILE_APPEND);
            } catch (Throwable $action_error) {
                file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Throwable during action: " . $action_error->getMessage() . "\n", FILE_APPEND);
                file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Throwable trace: " . $action_error->getTraceAsString() . "\n", FILE_APPEND);
            }
    
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Starting cleanup_deleted_business_data\n", FILE_APPEND);
            try {
                if (method_exists($business_manager, 'cleanup_deleted_business_data')) {
                    $business_manager->cleanup_deleted_business_data($business_id);
                    file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Cleanup completed successfully\n", FILE_APPEND);
                } else {
                    file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Cleanup method does not exist, skipping\n", FILE_APPEND);
                }
            } catch (Exception $cleanup_error) {
                file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Cleanup failed: " . $cleanup_error->getMessage() . "\n", FILE_APPEND);
            }
    
            $output = ob_get_contents();
            if ($output) {
                file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Unexpected output captured before final clean: " . $output . "\n", FILE_APPEND);
            }
    
            ob_clean();
    
            header('Content-Type: application/json');
            wp_send_json_success([
                'message' => $deletion_result['message'],
                'deleted_items' => $deletion_result['deleted_items'],
                'cohort_ld_group_id' => $cohort_ld_group_id
            ]);
    
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Final JSON response sent\n", FILE_APPEND);
    
        } catch (Exception $e) {
            ob_clean();
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Exception caught in handle_delete_business: " . $e->getMessage() . "\n", FILE_APPEND);
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Stack trace: " . $e->getTraceAsString() . "\n", FILE_APPEND);
            header('Content-Type: application/json');
            wp_send_json_error(['message' => 'An unexpected error occurred while deleting the business: ' . $e->getMessage()]);
        } catch (Error $e) {
            ob_clean();
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Error caught in handle_delete_business: " . $e->getMessage() . "\n", FILE_APPEND);
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Stack trace: " . $e->getTraceAsString() . "\n", FILE_APPEND);
            header('Content-Type: application/json');
            wp_send_json_error(['message' => 'An unexpected error occurred while deleting the business: ' . $e->getMessage()]);
        } finally {
            ob_end_clean();
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Output buffering ended\n", FILE_APPEND);
        }
    }
    

    // Utility methods
    public function check_cohort_member_limit($group_id, $user_id) {
        if (!$this->is_cohort_group()) return;
        $members = groups_get_group_members(['group_id' => $group_id, 'per_page' => 50]);
        $student_count = count(array_filter($members['members'], function($member) {
            return in_array('cohort_student', $member->roles ?? []);
        }));
        if ($student_count >= 1) {
            groups_remove_member($user_id, $group_id);
        }
    }
    private function is_mentor($user_id) {
        $user = get_user_by('id', $user_id);
        return $user && in_array('mentor', $user->roles ?? []);
    }
    /**
     * Set appropriate roles when a user is added to a business group
     * Mentors: organizer in BP group, leader in LD group
     * Students: mod in BP group, user in LD group
     */
    private function set_business_group_roles($user_id, $group_id, $role) {
        try {
            // Check if this is a business group
            $collection_type = groups_get_groupmeta($group_id, 'collection_type', true);
            $school_type = groups_get_groupmeta($group_id, 'school_type', true);
            $group_type = function_exists('bp_groups_get_group_type') ? bp_groups_get_group_type($group_id) : '';
            if ($collection_type !== 'business' && $school_type !== 'business' && $group_type !== 'business') {
                return; // Not a business group
            }

            // Get the LearnDash group ID
            $ld_group_id = groups_get_groupmeta($group_id, 'ld_group_id', true);
            if (!$ld_group_id) {
                // Try to find the LD group ID if not stored
                $args = array(
                    'meta_query' => array(
                        array(
                            'key' => '_sync_group_id',
                            'value' => $group_id,
                        )
                    ),
                    'post_type' => 'groups',
                    'post_status' => 'publish',
                    'posts_per_page' => -1,
                );
                $ld_groups = get_posts($args);
                if (!empty($ld_groups)) {
                    $ld_group_id = $ld_groups[0]->ID;
                    groups_update_groupmeta($group_id, 'ld_group_id', $ld_group_id);
                }
            }

            if (!$ld_group_id) {
                return;
            }

            $user = get_user_by('id', $user_id);
            if (!$user) {
                return;
            }

            if ($role === 'mentor') {
                // First, ensure we're not in the users list
                $this->remove_from_learndash_users($user_id, $ld_group_id);
                
                // Set BuddyPress role to admin
                groups_promote_member($user_id, $group_id, 'admin');
                
                // Ensure user has group_leader role
                if (!$user->has_role('group_leader')) {
                    $user->add_role('group_leader');
                }

                // Clear any existing LearnDash meta
                delete_user_meta($user_id, 'learndash_group_leaders_' . $ld_group_id);
                delete_user_meta($user_id, 'learndash_group_users_' . $ld_group_id);

                // Add to leaders list in user meta
                update_user_meta($user_id, 'learndash_group_leaders_' . $ld_group_id, time());

                // Update group leaders list in post meta
                $group_leaders = get_post_meta($ld_group_id, 'learndash_group_leaders', true);
                if (!is_array($group_leaders)) {
                    $group_leaders = array();
                }
                if (!in_array($user_id, $group_leaders)) {
                    $group_leaders[] = $user_id;
                    update_post_meta($ld_group_id, 'learndash_group_leaders', $group_leaders);
                }

                // Direct database update to ensure consistency
                global $wpdb;
                
                // Update leaders list
                $leaders_meta_id = $wpdb->get_var($wpdb->prepare(
                    "SELECT meta_id FROM {$wpdb->postmeta} 
                    WHERE post_id = %d AND meta_key = %s",
                    $ld_group_id, 'learndash_group_leaders'
                ));

                if ($leaders_meta_id) {
                    $wpdb->query($wpdb->prepare(
                        "UPDATE {$wpdb->postmeta} SET meta_value = %s WHERE meta_id = %d",
                        maybe_serialize($group_leaders), $leaders_meta_id
                    ));
                } else {
                    $wpdb->insert(
                        $wpdb->postmeta,
                        array(
                            'post_id' => $ld_group_id,
                            'meta_key' => 'learndash_group_leaders',
                            'meta_value' => maybe_serialize(array($user_id))
                        )
                    );
                }

                // Remove from users list in DB
                $users_meta_id = $wpdb->get_var($wpdb->prepare(
                    "SELECT meta_id FROM {$wpdb->postmeta} 
                    WHERE post_id = %d AND meta_key = %s",
                    $ld_group_id, 'learndash_group_users'
                ));

                if ($users_meta_id) {
                    $wpdb->query($wpdb->prepare(
                        "UPDATE {$wpdb->postmeta} SET meta_value = %s WHERE meta_id = %d",
                        maybe_serialize(array()), $users_meta_id
                    ));
                }

                // Final verification
                $this->verify_mentor_roles($user_id, $group_id, $ld_group_id);
            } 
            else if ($role === 'cohort_student') {
                // Set BuddyPress role to mod (moderator) in business group
                $bp_result = groups_promote_member($user_id, $group_id, 'mod');
                
                // Add cohort_student role
                $user = get_user_by('id', $user_id);
                if ($user && !$user->has_role('cohort_student')) {
                    $user->add_role('cohort_student');
                }

                // Find the parent cohort ID
                $group = groups_get_group($group_id);
                $cohort_id = $group ? $group->parent_id : 0;
                if ($cohort_id) {
                    // Make sure student is just a member of cohort (not mod)
                    if (groups_is_user_member($user_id, $cohort_id)) {
                        // Remove any higher roles in cohort
                        groups_demote_member($user_id, $cohort_id, 'member');
                    } else {
                        // Add as member to cohort if not already
                        groups_join_group($cohort_id, $user_id);
                    }
                }
                // Add user to LearnDash group as regular user
                $user_group_ids = get_user_meta($user_id, 'learndash_group_users_' . $ld_group_id, true);
                if (!$user_group_ids) {
                    update_user_meta($user_id, 'learndash_group_users_' . $ld_group_id, time());
                }
                // Add to the group's users list
                $group_users = get_post_meta($ld_group_id, 'learndash_group_users', true);
                if (!is_array($group_users)) {
                    $group_users = array();
                }
                if (!in_array($user_id, $group_users)) {
                    $group_users[] = $user_id;
                    update_post_meta($ld_group_id, 'learndash_group_users', $group_users);
                } else {
                }
                // IMPORTANT: Make sure student is NOT in leaders list to avoid role confusion
                $this->remove_from_learndash_leaders($user_id, $ld_group_id);
                // Ensure student is enrolled in all business courses
                $courses = groups_get_groupmeta($group_id, 'business_courses', true);
                if (!empty($courses)) {
                    $enrollment_count = 0;
                    foreach ($courses as $course_id) {
                        $result = $this->enroll_user_in_course($user_id, $course_id);
                        if ($result) $enrollment_count++;
                    }
                } else {
                }
            }
        } catch (Exception $e) {
            
        }
    }
    /**
     * Ensure user is removed from LearnDash users list to avoid role confusion
     */
    private function remove_from_learndash_users($user_id, $ld_group_id) {
        // Remove from user meta
        delete_user_meta($user_id, 'learndash_group_users_' . $ld_group_id);
        // Remove from group users list
        $group_users = get_post_meta($ld_group_id, 'learndash_group_users', true);
        if (is_array($group_users) && in_array($user_id, $group_users)) {
            $group_users = array_diff($group_users, [$user_id]);
            update_post_meta($ld_group_id, 'learndash_group_users', $group_users);
        }
    }
    /**
     * Ensure user is removed from LearnDash leaders list to avoid role confusion
     */
    private function remove_from_learndash_leaders($user_id, $ld_group_id) {
        // Remove from user meta
        delete_user_meta($user_id, 'learndash_group_leaders_' . $ld_group_id);
        // Remove from group leaders list
        $group_leaders = get_post_meta($ld_group_id, 'learndash_group_leaders', true);
        if (is_array($group_leaders) && in_array($user_id, $group_leaders)) {
            $group_leaders = array_diff($group_leaders, [$user_id]);
            update_post_meta($ld_group_id, 'learndash_group_leaders', $group_leaders);
        }
    }
    /**
     * Verify that all mentor roles were correctly assigned
     */
    public function verify_mentor_roles($user_id, $group_id, $ld_group_id) {
        // Check BuddyPress admin role
        $is_admin = groups_is_user_admin($user_id, $group_id);
        // Check if still a member
        $is_member = groups_is_user_member($user_id, $group_id);
        // Check if mod
        $is_mod = groups_is_user_mod($user_id, $group_id);
        // Check LearnDash group leader role
        $user = get_user_by('id', $user_id);
        $has_group_leader = $user && $user->has_role('group_leader');
        // Check LearnDash group leaders meta
        $has_leader_meta = get_user_meta($user_id, 'learndash_group_leaders_' . $ld_group_id, true);
        // Check group leaders list
        $group_leaders = get_post_meta($ld_group_id, 'learndash_group_leaders', true);
        $in_leaders_list = is_array($group_leaders) && in_array($user_id, $group_leaders);
        // Check NOT in users list
        $group_users = get_post_meta($ld_group_id, 'learndash_group_users', true);
        $in_users_list = is_array($group_users) && in_array($user_id, $group_users);
        // Direct database query to check roles
        global $wpdb;
        $bp_admin = $wpdb->get_var($wpdb->prepare(
            "SELECT is_admin FROM {$wpdb->prefix}bp_groups_members 
            WHERE user_id = %d AND group_id = %d",
            $user_id, $group_id
        ));
        // Direct check of leaders list in DB
        $leaders_meta = $wpdb->get_var($wpdb->prepare(
            "SELECT meta_value FROM {$wpdb->postmeta} 
            WHERE post_id = %d AND meta_key = %s",
            $ld_group_id, 'learndash_group_leaders'
        ));
        // Try to correct any issues found
        if (!$is_admin) {
            groups_promote_member($user_id, $group_id, 'admin');
        }
        if (!$has_group_leader && $user) {
            $user->add_role('group_leader');
        }
        if (!$has_leader_meta) {
            update_user_meta($user_id, 'learndash_group_leaders_' . $ld_group_id, time());
        }
        if (!$in_leaders_list) {
            if (!is_array($group_leaders)) {
                $group_leaders = array();
            }
            $group_leaders[] = $user_id;
            update_post_meta($ld_group_id, 'learndash_group_leaders', $group_leaders);
        }
        if ($in_users_list) {
            $this->remove_from_learndash_users($user_id, $ld_group_id);
        }
    }
    /**
     * Ensure that business groups have the correct group type
     * This catches any groups that might have been created without the group type being set
     */
    public function ensure_business_group_type($group_id) {
        // Check if this is a business group (has a parent group)
        $parent_id = groups_get_groupmeta($group_id, 'parent_id');
        if ($parent_id) {
            // Verify that the parent is a cohort group
            $parent_is_cohort = false;
            // Method 1: Check parent group type if function exists
            if (function_exists('bp_groups_get_group_type')) {
                $parent_type = bp_groups_get_group_type($parent_id);
                if ($parent_type === 'cohort') {
                    $parent_is_cohort = true;
                }
            }
            // Method 2: Check parent metadata if group type check failed
            if (!$parent_is_cohort) {
                $collection_type = groups_get_groupmeta($parent_id, 'collection_type', true);
                $school_type = groups_get_groupmeta($parent_id, 'school_type', true);
                $yes_program = groups_get_groupmeta($parent_id, 'yes_program', true);
                if ($collection_type === 'cohort' || $school_type === 'cohort' || $yes_program === 'yes') {
                    $parent_is_cohort = true;
                }
            }
            // Only proceed if parent is confirmed to be a cohort
            if ($parent_is_cohort) {
                $current_type = bp_groups_get_group_type($group_id);
                if ($current_type !== 'business') {
                    bp_groups_set_group_type($group_id, 'business');
                }
            } else {
            }
        }
    }
    /**
     * Listen for group creation and automatically assign course to business groups
     * This is triggered by the groups_group_create_complete hook
     */
    public function check_assign_course_to_business_group($group_id) {
        
        
        try {
            // Check if group exists
            $group = groups_get_group($group_id);
            if (!$group || empty($group->id)) {
                
                return;
            }
            
            // Check group identifiers using multiple methods
            $collection_type = groups_get_groupmeta($group_id, 'collection_type', true);
            $school_type = groups_get_groupmeta($group_id, 'school_type', true);
            $group_type = function_exists('bp_groups_get_group_type') ? bp_groups_get_group_type($group_id) : '';
            
            // Check if this is a business group by ANY identifier
            if ($collection_type === 'business' || $school_type === 'business' || $group_type === 'business') {
                
                
                // Get courses from business-courses category
                $courses = $this->get_courses_for_business('business-courses');
                
                if (!empty($courses)) {
                    
                    
                    // Find the LearnDash group ID that corresponds to this BP group
                    $args = array(
                        'meta_query' => array(
                            array(
                                'key' => '_sync_group_id',
                                'value' => $group_id,
                            )
                        ),
                        'post_type' => 'groups',
                        'post_status' => 'publish',
                        'posts_per_page' => -1,
                    );
                    
                    $ld_groups = get_posts($args);
                    
                    if (!empty($ld_groups)) {
                        $ld_group_id = $ld_groups[0]->ID;
                        
                        
                        // Assign each course to this LearnDash group
                        foreach ($courses as $course_id) {
                            // Check if course exists
                            $course = get_post($course_id);
                            if (!$course || $course->post_type !== 'sfwd-courses') {
                                
                                continue;
                            }
                            
                            // Method 1: Set the enrolled timestamp
                            update_post_meta($course_id, 'learndash_group_enrolled_' . $ld_group_id, time());
                            
                            // Method 2: Add to group's enrolled courses list
                            $group_enrolled_courses = get_post_meta($ld_group_id, 'learndash_group_enrolled_courses', true);
                            if (!is_array($group_enrolled_courses)) {
                                $group_enrolled_courses = array();
                            }
                            if (!in_array($course_id, $group_enrolled_courses)) {
                                $group_enrolled_courses[] = $course_id;
                                update_post_meta($ld_group_id, 'learndash_group_enrolled_courses', $group_enrolled_courses);
                            }
                            
                            // Method 3: Add to group's courses list
                            $group_courses = get_post_meta($ld_group_id, 'learndash_group_courses', true);
                            if (!is_array($group_courses)) {
                                $group_courses = array();
                            }
                            if (!in_array($course_id, $group_courses)) {
                                $group_courses[] = $course_id;
                                update_post_meta($ld_group_id, 'learndash_group_courses', $group_courses);
                            }
                            
                            // Method 4: Add group to course's groups list
                            $course_groups = get_post_meta($course_id, 'learndash_course_groups', true);
                            if (!is_array($course_groups)) {
                                $course_groups = array();
                            }
                            if (!in_array($ld_group_id, $course_groups)) {
                                $course_groups[] = $ld_group_id;
                                update_post_meta($course_id, 'learndash_course_groups', $course_groups);
                            }
                            
                            // Method 5: Direct database update for course access
                            global $wpdb;
                            $wpdb->insert(
                                $wpdb->prefix . 'learndash_group_courses',
                                array(
                                    'group_id' => $ld_group_id,
                                    'course_id' => $course_id,
                                    'date_created' => current_time('mysql')
                                ),
                                array('%d', '%d', '%s')
                            );
                            
                            
                        }
                        
                        // Force clear LearnDash caches
                        if (function_exists('learndash_cache_clear')) {
                            learndash_cache_clear();
                        }
                        
                        // Clear specific caches
                        wp_cache_delete('learndash_group_courses_' . $ld_group_id);
                        wp_cache_delete('learndash_group_enrolled_courses_' . $ld_group_id);
                        
                        // Store references in group meta
                        groups_update_groupmeta($group_id, 'ld_group_id', $ld_group_id);
                        groups_update_groupmeta($group_id, 'business_courses', $courses);
                        
                        
                        
                        // Also enroll individual members in the courses
                        $members = groups_get_group_members(['group_id' => $group_id, 'per_page' => 50]);
                        
                        if (!empty($members['members'])) {
                            foreach ($members['members'] as $member) {
                                foreach ($courses as $course_id) {
                                    try {
                                        $this->enroll_user_in_course($member->ID, $course_id);
                                    } catch (Exception $e) {
                                        
                                    }
                                }
                            }
                            
                        }
                    } else {
                        
                        
                        // Try alternative method to find the LearnDash group
                        global $wpdb;
                        $ld_group_id = $wpdb->get_var($wpdb->prepare(
                            "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value = %s LIMIT 1",
                            '_sync_group_id', $group_id
                        ));
                        
                        if ($ld_group_id) {
                            
                            
                            // Process courses for this group
                            foreach ($courses as $course_id) {
                                update_post_meta($course_id, 'learndash_group_enrolled_' . $ld_group_id, time());
                            }
                            
                            groups_update_groupmeta($group_id, 'ld_group_id', $ld_group_id);
                            groups_update_groupmeta($group_id, 'business_courses', $courses);
                        } else {
                            
                            
                            // Fallback to direct member enrollment if LearnDash group not found
                            $members = groups_get_group_members(['group_id' => $group_id, 'per_page' => 50]);
                            if (!empty($members['members'])) {
                                foreach ($members['members'] as $member) {
                                    foreach ($courses as $course_id) {
                                        try {
                                            $this->enroll_user_in_course($member->ID, $course_id);
                                        } catch (Exception $e) {
                                            
                                        }
                                    }
                                }
                            }
                        }
                    }
                } else {
                    
                }
            }
        } catch (Exception $e) {
            
        }
    }

    /**
     * Get courses for business groups
     */
    private function get_courses_for_business($category_slug = 'business-courses') {
        // Create a custom query to get all courses with the specified category
        $args = array(
            'post_type' => 'sfwd-courses',
            'post_status' => 'publish',
            'numberposts' => -1,
            'suppress_filters' => false,
            'tax_query' => array(
                array(
                    'taxonomy' => 'ld_course_category',
                    'field' => 'slug',
                    'terms' => $category_slug,
                ),
            ),
        );

        // Retrieve courses
        $courses = get_posts($args);
        $courses_ids = array();

        // Extract course IDs
        if (!empty($courses)) {
            foreach ($courses as $course) {
                // Directly use the course ID
                $courses_ids[] = $course->ID;
            }
        }

        return $courses_ids;
    }

    /**
     * Direct enrollment of user in a LearnDash course
     */
    private function enroll_user_in_course($user_id, $course_id) {
        try {
            
            
            // Verify the course exists
            $course = get_post($course_id);
            if (!$course || $course->post_type != 'sfwd-courses') {
                
                return false;
            }
            
            // Verify the user exists
            $user = get_user_by('id', $user_id);
            if (!$user) {
                
                return false;
            }
            
            
            
            // Method 1: Update the course progress meta
            $course_progress = get_user_meta($user_id, '_sfwd-course_progress', true);
            if (!is_array($course_progress)) {
                $course_progress = array();
            }
            
            if (!isset($course_progress[$course_id])) {
                $course_progress[$course_id] = array(
                    'last_id' => 0,
                    'lessons' => array(),
                    'topics' => array(),
                    'total' => 0
                );
                update_user_meta($user_id, '_sfwd-course_progress', $course_progress);
                
            } else {
                
            }
            
            // Method 2: Add access from timestamp
            update_user_meta($user_id, 'course_' . $course_id . '_access_from', time());
            
            
            // Method 3: Add to the course users list
            $course_users = get_post_meta($course_id, '_sfwd-courses_users', true);
            if (!is_array($course_users)) {
                $course_users = array();
            }
            
            if (!in_array($user_id, $course_users)) {
                $course_users[] = $user_id;
                update_post_meta($course_id, '_sfwd-courses_users', $course_users);
                
            } else {
                
            }
            
            // Method 4: If "Courses" user meta exists, add this course
            $user_courses = get_user_meta($user_id, 'courses', true);
            if (is_array($user_courses) && !in_array($course_id, $user_courses)) {
                $user_courses[] = $course_id;
                update_user_meta($user_id, 'courses', $user_courses);
                
            }
            
            // Method 5: If LD has an activity table, add entry there
            global $wpdb;
            $activity_table = $wpdb->prefix . 'learndash_user_activity';
            if ($wpdb->get_var("SHOW TABLES LIKE '$activity_table'") == $activity_table) {
                $existing = $wpdb->get_var($wpdb->prepare(
                    "SELECT activity_id FROM $activity_table 
                    WHERE user_id = %d AND course_id = %d AND activity_type = %s",
                    $user_id, $course_id, 'course'
                ));
                
                if (!$existing) {
                    $wpdb->insert(
                        $activity_table,
                        array(
                            'user_id' => $user_id,
                            'course_id' => $course_id,
                            'activity_type' => 'course',
                            'activity_status' => 0,
                            'activity_started' => time(),
                            'activity_updated' => time()
                        ),
                        array('%d', '%d', '%s', '%d', '%d', '%d')
                    );
                    
                } else {
                    
                }
            }
            
            
            return true;
        } catch (Exception $e) {
            
            return false;
        }
    }
    
    /**
     * Handle AJAX request to create a new cohort
     */
    public function handle_create_cohort() {
        // Verify nonce
        if (!isset($_POST['security']) || !wp_verify_nonce($_POST['security'], 'bzw_create_cohort_nonce')) {
            wp_send_json_error(__('Invalid security token.', 'bzw-theme'));
            return;
        }
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('You do not have permission to create cohorts.', 'bzw-theme'));
            return;
        }
        
        // Get and validate required fields
        $cohort_name = isset($_POST['cohort_name']) ? sanitize_text_field($_POST['cohort_name']) : '';
        $cohort_description = isset($_POST['cohort_description']) ? sanitize_textarea_field($_POST['cohort_description']) : '';
        
        if (empty($cohort_name)) {
            wp_send_json_error(__('Please provide a cohort name.', 'bzw-theme'));
            return;
        }
        
        try {
            // Create the BP group
            $group_args = array(
                'name' => $cohort_name,
                'description' => $cohort_description,
                'status' => 'private',
                'enable_forum' => false,
                'date_created' => bp_core_current_time()
            );
            
            $cohort_id = groups_create_group($group_args);
            
            if (!$cohort_id) {
                wp_send_json_error(__('Failed to create cohort group.', 'bzw-theme'));
                return;
            }
            
            // Set group type to cohort
            if (function_exists('bp_groups_set_group_type')) {
                bp_groups_set_group_type($cohort_id, 'cohort');
            }
            
            // Set additional meta fields to identify as cohort
            groups_update_groupmeta($cohort_id, 'collection_type', 'cohort');
            
            // Add current user as admin
            groups_join_group($cohort_id, get_current_user_id());
            groups_promote_member(get_current_user_id(), $cohort_id, 'admin');
            
            // Create a corresponding LearnDash group if LearnDash is active
            if (function_exists('ld_update_group_access')) {
                $ld_group_args = array(
                    'post_title' => $cohort_name,
                    'post_content' => $cohort_description,
                    'post_status' => 'publish',
                    'post_type' => 'groups'
                );
                
                $ld_group_id = wp_insert_post($ld_group_args);
                
                if (!is_wp_error($ld_group_id)) {
                    // Store the BP group ID in the LearnDash group meta
                    update_post_meta($ld_group_id, '_sync_group_id', $cohort_id);
                    
                    // Store the LearnDash group ID in the BP group meta
                    groups_update_groupmeta($cohort_id, 'ld_group_id', $ld_group_id);
                }
            }
            
            wp_send_json_success(sprintf(
                __('Cohort "%s" created successfully. <a href="%s">View cohort</a>', 'bzw-theme'),
                $cohort_name,
                bp_get_group_permalink(groups_get_group($cohort_id))
            ));
            
        } catch (Exception $e) {
            wp_send_json_error($e->getMessage());
        }
    }
}
// Initialize
BZW_Cohort_Manager::get_instance();
// Load mentor manager
require_once __DIR__ . '/class-mentor-manager.php';
// Register the AJAX action for manage_mentor_businesses
add_action('wp_ajax_manage_mentor_businesses', [BZW_Cohort_Manager::get_instance(), 'handle_manage_mentor_businesses']);
function customize_default_nav() {
    add_filter('bp_get_options_nav', function($nav, $group_id = null) {
        if (!$group_id) $group_id = bp_get_current_group_id();
        if (function_exists('bp_groups_get_group_type') && bp_groups_get_group_type($group_id) === 'cohort') {
            foreach ($nav as $parent_slug => &$items) {
                foreach ($items as &$item) {
                    if ($item['slug'] === '') { // default tab, no slug
                        $item['name'] = __('Materials', 'bzw-theme');
                    }
                }
            }
        }
        return $nav;
    }, 10, 2);
}
function change_default_tab_name($title, $nav_item, $displayed_nav) {
    if ($displayed_nav === 'groups' && $title === 'Program') { // Check for 'Courses' instead of 'Default'
        $new_title = 'Materials';
        return $new_title;
    }
    return $title;
}
add_filter('bp_get_options_nav', 'change_default_tab_name', 10, 3);