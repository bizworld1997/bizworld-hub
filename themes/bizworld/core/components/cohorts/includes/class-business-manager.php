<?php
/**
 * Business Manager Class
 * Handles business group navigation and functionality
 *
 * @package BizWorld
 */
if (!defined('ABSPATH')) {
    exit;
}
class BZW_Business_Manager {
    private static $instance = null;
    // Configuration arrays to reduce repetition
    private $nav_items = [
        // Removed custom 'Feed' tab
        // ['name' => 'Feed', 'slug' => 'business-feed', 'screen' => 'activity'],
        ['name' => 'Business Coaches', 'slug' => 'mentors', 'screen' => 'mentors'],
    ];
    // Define the desired order of sub-navigation tabs for business groups
    private $business_group_subnav_order = [
        'activity', 
        'business-checkin',
        'mentors',          // Business Coaches
    ];
    // Add unwanted nav items to remove
    private $unwanted_nav = [ 'students', 'invite', 'admin', 'manage', 'assessment', 'feed', 'educators'];
    public static function get_instance() {
        return self::$instance ?: (self::$instance = new self());
    }
    public function __construct() {
        // Debug initialization
        if (bp_is_group()) {
            $group_id = bp_get_current_group_id();
            $group_type = function_exists('bp_groups_get_group_type') ? bp_groups_get_group_type($group_id) : 'unknown';
        }
        $this->init_hooks();

        // Add TinyMCE initialization
        add_action('wp_enqueue_scripts', function() {
            if (!$this->is_business_group()) return;
            wp_enqueue_editor();
        });

        add_action('wp_head', function() {
            if (!$this->is_business_group()) return;
            ?>
            <style>
            .bzw-business-checkin-content,
            .bzw-business-mentors-content,
            .bzw-community-content {
                margin: 20px 0;
                padding: 20px;
                background: #fff;
                border-radius: 8px;
                box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            }
            .bzw-community-content .activity-list {
                margin: 0;
                padding: 0;
                list-style: none;
            }
            .bzw-community-content .activity-item {
                padding: 15px;
                border-bottom: 1px solid #eee;
            }
            .bzw-community-content .activity-item:last-child {
                border-bottom: none;
            }
            .bzw-community-content .activity-avatar {
                float: left;
                margin-right: 15px;
            }
            .bzw-community-content .activity-content {
                margin-left: 60px;
            }
            .bzw-community-content .activity-header {
                margin-bottom: 10px;
            }
            .bzw-community-content .activity-meta {
                margin-top: 10px;
                color: #666;
            }
            .bzw-community-content .activity-comments {
                margin-top: 15px;
                padding-top: 15px;
                border-top: 1px solid #eee;
            }
            .bzw-community-content .ac-form {
                margin-top: 20px;
                padding: 15px;
                background: #f9f9f9;
                border-radius: 4px;
            }
            .bzw-community-content .ac-textarea {
                width: 100%;
                min-height: 100px;
                margin-bottom: 10px;
                padding: 10px;
                border: 1px solid #ddd;
                border-radius: 4px;
            }
            .bzw-community-content .ac-submit {
                float: right;
            }
            .bzw-community-content .load-more {
                text-align: center;
                margin-top: 20px;
            }
            .bzw-community-content .load-more a {
                display: inline-block;
                padding: 8px 16px;
                background: #f5f5f5;
                border-radius: 4px;
                text-decoration: none;
                color: #333;
            }
            .bzw-community-content .load-more a:hover {
                background: #eee;
            }
            </style>
            <?php
        }, 100);
    }
    private function init_hooks() {
        // Setup business group navigation - use earlier priority
        add_action('bp_setup_nav', [$this, 'setup_business_navigation'], 5);
        // Customize business group navigation
        add_action('template_redirect', [$this, 'customize_business_nav'], 20);
        // Add hook for renaming assessment tab
        add_action('bp_actions', [$this, 'rename_assessment_tab'], 5);
        // Late hook to ensure assessment tab is renamed after it's created
        add_action('bp_setup_nav', [$this, 'rename_assessment_tab'], 100);
        // Register business group type
        add_action('bp_groups_register_group_types', [$this, 'register_business_group_type']);
        // Ensure business groups have the correct group type
        add_action('groups_created_group', [$this, 'ensure_business_group_type']);
        // Listen for group creation to assign courses
        add_action('groups_group_create_complete', [$this, 'check_assign_course_to_business_group'], 10, 1);
    }
    public function rename_assessment_tab() {
        if (!$this->is_business_group()) {
            return;
        }
        $group = groups_get_current_group();
        if (!$group) {
            return;
        }
        global $bp;
        // Method 1: Try to edit existing nav item
        if (isset($bp->groups->nav) && is_object($bp->groups->nav)) {
            $result = $bp->groups->nav->edit_nav(
                array('name' => __('Check-in', 'bzw-theme')),
                'assessment',
                $group->slug
            );
        }
        // Method 2: Filter approach for more reliability
        add_filter('bp_get_options_nav_' . $group->slug, [$this, 'filter_assessment_nav'], 10, 1);
    }
    /**
     * Setup business group navigation
     */
    public function setup_business_navigation() {
        if (!$this->is_business_group()) {
            return;
        }
        $group = groups_get_current_group();
        if (!$group) {
            return;
        }
        
        // Remove unwanted tabs first (including default activity and home)
        // Exclude 'activity' from the list of unwanted tabs to keep it enabled
        $unwanted_tabs_to_remove = array_diff($this->unwanted_nav, ['activity']);

        foreach ($unwanted_tabs_to_remove as $item) {
            bp_core_remove_subnav_item($group->slug, $item);
        }
        // Remove the home tab completely
        bp_core_remove_subnav_item($group->slug, 'home');
        
        // Add custom tabs based on the desired order
        $position = 10; // Starting position, adjust if needed
        foreach ($this->business_group_subnav_order as $slug) {
            $item = null;
            $screen_function = null;

            // Find the corresponding item configuration or handle default tabs
            if ($slug === 'activity') {
                // Default BuddyPress activity tab
                $name = __('Feed', 'bzw-theme');
                // No screen function needed here, BuddyPress handles it
                $screen_function = function() { 
                     $this->display_screen('activity'); // Still call display_screen for consistency
                 };
            } else {
                 // Custom tabs defined in $nav_items
                 foreach($this->nav_items as $nav_item) {
                     if ($nav_item['slug'] === $slug) {
                         $item = $nav_item;
                         break;
                     }
                 }

                 if ($item) {
                     $name = __($item['name'], 'bzw-theme');
                      $screen_function = function() use ($item) { 
                         $this->display_screen($item['screen']); 
                     };
                 } else if ($slug === 'business-checkin') {
                      // Handle the Check-in tab specifically if not in $nav_items
                      $name = __('Check-in', 'bzw-theme');
                      $screen_function = function() { 
                          $this->display_screen('business-checkin'); 
                      };
                 }
            }

            // Add the subnav item if name and screen_function are determined
            if ($name && $screen_function) {
                 bp_core_new_subnav_item([
                    'name' => $name,
                    'slug' => $slug,
                    'parent_url' => bp_get_group_permalink($group),
                    'parent_slug' => bp_get_current_group_slug(),
                    'screen_function' => $screen_function,
                    'position' => $position,
                    'user_has_access' => true,
                    'site_admin_only' => false,
                    'item_css_id' => $slug
                 ]);
                 $position += 10; // Increment position for the next tab
            }
        }
    }
    

    
    /**
     * Customize business group navigation
     */
    public function customize_business_nav() {
        if (!$this->is_business_group()) {
            return;
        }
        // Remove unwanted nav items (additional cleanup)
        $this->remove_unwanted_nav();
        // Add JavaScript cleanup
        $this->add_nav_cleanup_script();
        // Handle content for different screens
        $screen_map = [
            'mentors' => 'mentors',
            'business-students' => 'business-students',
            'business-checkin' => 'business-checkin',
        ];
        $current_action = bp_current_action();
    }
    /**
     * Remove unwanted navigation items
     */
    private function remove_unwanted_nav() {
        $slug = bp_get_current_group_slug();
        foreach ($this->unwanted_nav as $item) {
            bp_core_remove_subnav_item($slug, $item);
        }
        // Also remove home tab
        bp_core_remove_subnav_item($slug, 'home');
    }
    private function add_nav_cleanup_script() {
        add_action('wp_footer', function() {
            ?>
            <script>
            jQuery(document).ready(function($) {
                // Hide unwanted nav items (including default activity and home)
                var unwanted = <?php echo json_encode(array_merge($this->unwanted_nav, ['home'])); ?>;
                $.each(unwanted, function(i, slug) {
                    $('#subnav li[id*="' + slug + '"], #subnav a[href*="/' + slug + '/"]').parent().hide();
                });
                // Rename assessment tab as backup method
                $('#subnav a[href*="/assessment/"]').text('Check-in');
                // More specific targeting for assessment tab
                $('#subnav li').each(function() {
                    var $link = $(this).find('a');
                    if ($link.attr('href') && $link.attr('href').indexOf('/assessment/') !== -1) {
                        $link.text('Check-in');
                    }
                });
            });
            </script>
            <?php
        }, 1);
    }
    private function is_business_group() {
        $is_group = bp_is_group();
        $group_id = bp_get_current_group_id();
        $group_type = function_exists('bp_groups_get_group_type') ? bp_groups_get_group_type($group_id) : '';
        $is_business = $group_type === 'business';
        // Check parent relation as backup method
        $parent_id = groups_get_groupmeta($group_id, 'parent_id');
        // Check meta values as another backup
        $school_type = groups_get_groupmeta($group_id, 'school_type');
        $collection_type = groups_get_groupmeta($group_id, 'collection_type');
        // Use multiple checks to determine if this is a business group
        return $is_group && (
            $is_business || 
            $school_type === 'business' || 
            $collection_type === 'business'
        );
    }
    public function filter_assessment_nav($nav_items) {
        if (isset($nav_items['assessment'])) {
            $nav_items['assessment']['name'] = __('Check-in', 'bzw-theme');
        }
        return $nav_items;
    }
    public function display_screen($screen_type) {
        $titles = [
            'mentors' => 'Business Coaches',
            'business-students' => 'Business Students',
            'business-checkin' => 'Check-in',
            // Removed custom 'Feed' title
            // 'activity' => 'Feed'
        ];
        add_action('bp_template_title', function() use ($titles, $screen_type) {
            echo esc_html(__($titles[$screen_type] ?? 'Content', 'bzw-theme'));
        });
        add_action('bp_template_content', function() use ($screen_type) {
            $method = 'render_' . str_replace('-', '_', $screen_type) . '_screen';
            if (method_exists($this, $method)) {
                $this->$method();
            } else {
                do_action("bzw_business_{$screen_type}_screen");
            }
        });
        bp_core_load_template(apply_filters('bp_core_template_plugin', 'groups/single/plugins'));
    }
    public function render_mentors_screen() {
        // Include the mentors template file using output buffering to control output
        $template_path = dirname(__DIR__) . '/templates/business-mentors.php';
        if (file_exists($template_path)) {
            // Start output buffering
            ob_start();
            include $template_path;
            $content = ob_get_clean();
            // Output the content
            echo $content;
        } else {
            echo '<div class="bzw-business-mentors-content">';
            echo '<h3>' . __('Business Coaches', 'bzw-theme') . '</h3>';
            echo '<p>' . __('Business Coaches template file not found. Path checked: ' . $template_path, 'bzw-theme') . '</p>';
            echo '</div>';
        }
    }
    public function render_business_students_screen() {
        $template_path = dirname(__DIR__) . '/templates/business-students.php';
        
        if (file_exists($template_path)) {
            include $template_path;
        } else {
            echo '<div class="bzw-business-students-content">';
            echo '<p>' . __('Template not found.', 'bzw-theme') . '</p>';
            echo '</div>';
        }
    }
    /**
     * Render business check-in screen
     */
    public function render_business_checkin_screen() {
        echo '<div class="bzw-business-checkin-content">';
        $template_path = COHORT_TEMPLATE_DIR . 'business-checkin.php';
        if (file_exists($template_path)) {
            include $template_path;
        } else {
            echo '<p>' . __('Check-in template not found.', 'bzw-theme') . '</p>';
        }
        echo '</div>';
    }
    /**
     * Register business group type
     */
    public function register_business_group_type() {
        bp_groups_register_group_type('business', array(
            'labels' => array(
                'name' => __('Businesses', 'bzw-theme'),
                'singular_name' => __('Business', 'bzw-theme')
            ),
            'has_directory' => true,
            'show_in_create_screen' => false,
            'show_in_list' => true,
            'description' => __('Business groups for students', 'bzw-theme'),
            'create_screen_checked' => false
        ));
    }

    /**
     * Ensure business groups have the correct group type
     */
    public function ensure_business_group_type($group_id) {
        $group = groups_get_group($group_id);
        if ($group && $group->parent_id && groups_get_groupmeta($group->parent_id, 'is_cohort')) {
            bp_groups_set_group_type($group_id, 'business');
        }
    }

    /**
     * Create a new business
     */
    public function create_business($cohort_id, $business_name, $student_id = 0) {
        // Create the business group
        $business_id = $this->create_business_group($cohort_id, $business_name);
        
        if (!$business_id) {
            return new WP_Error('business_creation_failed', __('Failed to create business group', 'bzw-theme'));
        }
        
        // Create associated LearnDash group
        $ld_group_id = $this->create_learndash_group($business_id, $business_name, groups_get_group($cohort_id)->name);
        
        if ($ld_group_id) {
            // Assign business courses to the LearnDash group
            $this->assign_business_courses($ld_group_id);
        }
        
        // Add student if selected
        if ($student_id) {
            $this->add_student_to_business($student_id, $business_id, $cohort_id, $ld_group_id);
        }
        
        // Add creator as admin
        $creator_id = get_current_user_id();
        $this->add_creator_to_business($creator_id, $business_id, $ld_group_id);
        
        // Clear caches
        $this->clear_business_caches($business_id, $cohort_id, $ld_group_id);

        return $business_id;
    }

    /**
     * Delete a business
     */
    public function delete_business($business_id, $cohort_id, $student_id = 0) {
        global $wpdb;
        
        $log_file = WP_CONTENT_DIR . '/bizchaos.log';
        $response = array(
            'success' => false,
            'message' => '',
            'cohort_ld_group_id' => null,
            'deleted_items' => array()
        );
        
        file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Starting BuddyBoss business deletion process\n", FILE_APPEND);
        file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Input parameters - business_id: {$business_id}, cohort_id: {$cohort_id}, student_id: {$student_id}\n", FILE_APPEND);
        
        // Validate input parameters
        if (!$business_id || !$cohort_id) {
            $response['message'] = 'Invalid business or cohort ID';
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Validation failed: " . $response['message'] . "\n", FILE_APPEND);
            return $response;
        }
        
        try {
            // Initialize BuddyBoss/BuddyPress Group object
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Initializing BuddyBoss Group object\n", FILE_APPEND);
            
            // Load the group using BP_Groups_Group class
            $business_group = new BP_Groups_Group($business_id);
            
            // Check if group exists and was loaded successfully
            if (!$business_group->id) {
                $response['message'] = 'Business group not found';
                file_put_contents($log_file, date('[Y-m-d H:i:s] ') . $response['message'] . "\n", FILE_APPEND);
                return $response;
            }
            
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Business group loaded successfully. Name: {$business_group->name}, ID: {$business_group->id}\n", FILE_APPEND);
            
            // Get LearnDash group IDs using BuddyPress group meta functions
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Getting LearnDash group IDs using BP group meta functions\n", FILE_APPEND);
            
            $ld_group_id = groups_get_groupmeta($business_id, 'ld_group_id');
            $cohort_ld_group_id = groups_get_groupmeta($cohort_id, 'ld_group_id');
            
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Retrieved IDs - Business LD Group: " . ($ld_group_id ? $ld_group_id : 'none') . ", Cohort LD: " . ($cohort_ld_group_id ? $cohort_ld_group_id : 'none') . "\n", FILE_APPEND);
            
            // Step 1: Delete LearnDash group if exists
            if ($ld_group_id && is_numeric($ld_group_id)) {
                file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Attempting to delete LearnDash group {$ld_group_id}\n", FILE_APPEND);
                
                // Use LearnDash function if available, otherwise use wp_delete_post
                if (function_exists('ld_delete_group')) {
                    $ld_deleted = ld_delete_group($ld_group_id);
                } else {
                    $ld_deleted = wp_delete_post($ld_group_id, true);
                }
                
                if ($ld_deleted) {
                    $response['deleted_items'][] = "LearnDash group {$ld_group_id}";
                    file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "LearnDash group deleted successfully\n", FILE_APPEND);
                    
                    // Clear related caches
                    wp_cache_delete($ld_group_id, 'posts');
                    wp_cache_delete($ld_group_id, 'post_meta');
                    clean_post_cache($ld_group_id);
                } else {
                    file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "WARNING: LearnDash group deletion may have failed\n", FILE_APPEND);
                }
            }
            
            // Step 2: Delete business group using BuddyBoss/BuddyPress Group object
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Attempting to delete business group using BP_Groups_Group object\n", FILE_APPEND);
            
            // Use the object's delete method
            $business_deleted = $business_group->delete();
            
            if ($business_deleted) {
                $response['deleted_items'][] = "Business group {$business_id}";
                file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Business group deleted successfully using BP_Groups_Group->delete()\n", FILE_APPEND);
            } else {
                file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "BP_Groups_Group->delete() failed, trying groups_delete_group function\n", FILE_APPEND);
                
                // Fallback to groups_delete_group function
                if (function_exists('groups_delete_group')) {
                    $business_deleted = groups_delete_group($business_id);
                    
                    if ($business_deleted) {
                        $response['deleted_items'][] = "Business group {$business_id}";
                        file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Business group deleted successfully using groups_delete_group()\n", FILE_APPEND);
                    } else {
                        // Last resort - direct database deletion with proper cleanup
                        file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Standard functions failed, attempting comprehensive cleanup\n", FILE_APPEND);
                        
                        // Get group members for notification before deletion
                        $group_members = groups_get_group_members($business_id);
                        file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Group has " . $group_members['count'] . " members\n", FILE_APPEND);
                        
                        // Remove all members first
                        if ($group_members['count'] > 0) {
                            foreach ($group_members['members'] as $member) {
                                groups_remove_member($member->user_id, $business_id);
                            }
                            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Removed all group members\n", FILE_APPEND);
                        }
                        
                        // Delete group activities
                        if (function_exists('bp_activity_delete')) {
                            bp_activity_delete(array(
                                'component' => 'groups',
                                'item_id' => $business_id
                            ));
                            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Deleted group activities\n", FILE_APPEND);
                        }
                        
                        // Delete group meta
                        groups_delete_groupmeta($business_id, '');
                        
                        // Now try to delete the main group record
                        file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Attempting to delete main group record\n", FILE_APPEND);
                        
                        $deleted_group = $wpdb->delete(
                            $wpdb->prefix . 'bp_groups',
                            array('id' => $business_id),
                            array('%d')
                        );

                        file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "DELETE query executed. Result: " . ($deleted_group === false ? 'Failed' : ($deleted_group > 0 ? 'Rows deleted: ' . $deleted_group : 'No rows deleted')) . "\n", FILE_APPEND);
                        if ($wpdb->last_error) {
                             file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "MySQL error after DELETE: " . $wpdb->last_error . "\n", FILE_APPEND);
                             file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Last query after DELETE: " . $wpdb->last_query . "\n", FILE_APPEND);
                        }

                        // Re-check if the group still exists immediately after the delete attempt
                        file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Checking if group {$business_id} still exists after DELETE query\n", FILE_APPEND);
                        $still_exists = $wpdb->get_var($wpdb->prepare(
                            "SELECT id FROM {$wpdb->prefix}bp_groups WHERE id = %d",
                            $business_id
                        ));
                        file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Group {$business_id} still exists after DELETE query: " . ($still_exists ? 'Yes' : 'No') . "\n", FILE_APPEND);
                        
                        if ($deleted_group && !$still_exists) { // Check both delete result and if it still exists
                            $response['deleted_items'][] = "Business group {$business_id} (direct DB)";
                            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Business group deleted via direct database deletion and verified not to exist.\n", FILE_APPEND);
                            // Set success to true if manual deletion succeeded and verified
                            $response['success'] = true;
                            $response['message'] = 'Business deleted successfully (manual fallback)';
                        } else if (!$deleted_group && !$still_exists) { // Deleted successfully despite false return and verified
                             $response['deleted_items'][] = "Business group {$business_id} (direct DB - verified)";
                             file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Business group deleted via direct database deletion (false return) and verified not to exist.\n", FILE_APPEND);
                              // Set success to true if manual deletion verified
                             $response['success'] = true;
                             $response['message'] = 'Business deleted successfully (manual fallback - verified)';
                         } else {
                             // If we still can't delete or it still exists, throw an exception
                             $db_error_detail = $wpdb->last_error ? '. DB Error: ' . $wpdb->last_error : '. No specific DB error reported.';
                             throw new Exception("Failed to delete business group {$business_id} after dependency cleanup and direct DB query. Group still exists." . $db_error_detail);
                           }
                    }
                } else {
                    throw new Exception("BuddyPress groups_delete_group function not available");
                }
            }
            
            // Step 3: Clear all related caches
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Clearing BuddyBoss/BuddyPress caches\n", FILE_APPEND);
            
            // Clear BP group caches
            // wp_cache_delete($business_id, 'bp_groups');
            // wp_cache_delete($cohort_id, 'bp_groups');
            // wp_cache_delete("bp_groups_group_{$business_id}", 'bp');
            // wp_cache_delete("group_meta_{$business_id}", 'bp');
            
            // // Clear group members cache
            // wp_cache_delete("group_members_{$business_id}", 'bp');
            // wp_cache_delete("group_admins_{$business_id}", 'bp');
            // wp_cache_delete("group_mods_{$business_id}", 'bp');
            
            // Clear BuddyBoss specific caches if they exist
            if (function_exists('bb_clear_group_cache')) {
                bb_clear_group_cache($business_id);
            }
            
            // Trigger BuddyPress action hooks for cleanup
            // do_action('bp_groups_delete_group', $business_id);
            
            // Step 4: Success response
            $response['success'] = true;
            $response['message'] = 'Business deleted successfully using BuddyBoss methods';
            $response['cohort_ld_group_id'] = $cohort_ld_group_id;
            
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Business deletion completed successfully. Deleted items: " . implode(', ', $response['deleted_items']) . "\n", FILE_APPEND);
            
        } catch (Exception $e) {
            $response['message'] = 'Error during business deletion: ' . $e->getMessage();
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . $response['message'] . "\n", FILE_APPEND);
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Stack trace: " . $e->getTraceAsString() . "\n", FILE_APPEND);
            wp_send_json_error( [
                'message' => 'error exception',
                'error' => [
                    'tt' => $e->getmessage(),
                ]
            ] );
        }catch(Error $error) {
            wp_send_json_error( [
                'message' => 'error exception',
                'error' => [
                    'tt' => $error->getmessage(),
                ]
            ] );
        } 

        file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Returning response: " . json_encode($response) . "\n", FILE_APPEND);
        return $response;
    }

    /**
     * Create a business group
     */
    private function create_business_group($cohort_id, $business_name) {
        // Get cohort details to create the custom slug
        $cohort = groups_get_group($cohort_id);
        $cohort_name = $cohort ? $cohort->name : '';
        // Create a custom slug in the format: business-name-cohort-name
        $business_slug = sanitize_title($business_name);
        $cohort_slug = sanitize_title($cohort_name);
        $custom_slug = $business_slug . '-' . $cohort_slug;
        
        // Log the business creation attempt
        error_log('BZW: Creating business group - ' . json_encode([
            'business_name' => $business_name,
            'cohort_id' => $cohort_id,
            'slug' => $custom_slug,
        ]));
        
        $business_id = groups_create_group([
            'name' => $business_name,
            'description' => sprintf(__('Business group for %s', 'bzw-theme'), $business_name),
            'status' => 'hidden',
            'parent_id' => $cohort_id,
            'group_type' => ['business'],
            'slug' => $custom_slug
        ]);
        
        if (!$business_id) {
            error_log('BZW: Failed to create business group - ' . json_encode([
                'business_name' => $business_name,
                'cohort_id' => $cohort_id,
            ]));
            throw new Exception('Failed to create business group');
        }
        // Ensure the group type is set properly
        bp_groups_set_group_type($business_id, 'business');
        // Set meta and store reference
        groups_update_groupmeta($business_id, 'max_members', 1);
        groups_update_groupmeta($business_id, 'collection_type', 'business');
        groups_update_groupmeta($business_id, 'school_type', 'business');
        // groups_update_groupmeta($cohort_id, "business_group_{$business_id}", $business_id);
        // Update business groups list
        $business_groups = groups_get_groupmeta($cohort_id, 'business_groups') ?: [];
        $business_groups[] = $business_id;
        groups_update_groupmeta($cohort_id, 'business_groups', $business_groups);
        return $business_id;
    }

    /**
     * Create a LearnDash group for a business
     */
    private function create_learndash_group($business_id, $business_name, $cohort_name) {
        $business_slug = sanitize_title($business_name);
        $cohort_slug = sanitize_title($cohort_name);
        $custom_slug = $business_slug . '-' . $cohort_slug;
        
        $ld_group_data = array(
            'post_title' => $business_name . ' - LearnDash Group',
            'post_type' => 'sfwd-groups',
            'post_status' => 'publish',
            'post_content' => sprintf(__('LearnDash group for %s business', 'bzw-theme'), $business_name),
            'post_name' => $custom_slug . '-ld-group'
        );
        
        $ld_group_id = wp_insert_post($ld_group_data);
        
        if ($ld_group_id) {
            // Link the LearnDash group to the BuddyPress business group
            groups_update_groupmeta($business_id, 'learndash_group_id', $ld_group_id);
            
            // Store the BP group reference in the LD group
            update_post_meta($ld_group_id, 'buddypress_group_id', $business_id);
            
            // Configure LearnDash group settings
            $ld_group_settings = array(
                'group_price_type' => 'free',
                'group_price' => '',
                'group_trial_price' => '',
                'group_trial_duration_t1' => '',
                'group_trial_duration_p1' => '',
                'group_materials' => ''
            );
            
            foreach ($ld_group_settings as $key => $value) {
                update_post_meta($ld_group_id, '_' . $key, $value);
            }
        }
        
        return $ld_group_id;
    }

    /**
     * Assign business courses to a LearnDash group
     */
    private function assign_business_courses($ld_group_id) {
        // Get all courses with 'business-courses' category
        $business_courses = get_posts(array(
            'post_type' => 'sfwd-courses',
            'posts_per_page' => -1,
            'tax_query' => array(
                array(
                    'taxonomy' => 'ld_course_category',
                    'field' => 'slug',
                    'terms' => 'business-courses'
                )
            ),
            'fields' => 'ids'
        ));
        
        if (!empty($business_courses)) {
            foreach ($business_courses as $course_id) {
                // Add to group's courses list
                $group_courses = get_post_meta($ld_group_id, 'learndash_group_courses', true);
                if (!is_array($group_courses)) {
                    $group_courses = array();
                }
                if (!in_array($course_id, $group_courses)) {
                    $group_courses[] = $course_id;
                    update_post_meta($ld_group_id, 'learndash_group_courses', $group_courses);
                }
                
                // Add to enrolled courses list
                $enrolled_courses = get_post_meta($ld_group_id, 'learndash_group_enrolled_courses', true);
                if (!is_array($enrolled_courses)) {
                    $enrolled_courses = array();
                }
                if (!in_array($course_id, $enrolled_courses)) {
                    $enrolled_courses[] = $course_id;
                    update_post_meta($ld_group_id, 'learndash_group_enrolled_courses', $enrolled_courses);
                }
                
                // Add group to course's groups list
                $course_groups = get_post_meta($course_id, 'learndash_course_groups', true);
                if (!is_array($course_groups)) {
                    $course_groups = array();
                }
                if (!in_array($ld_group_id, $course_groups)) {
                    $course_groups[] = $ld_group_id;
                    update_post_meta($course_id, 'learndash_course_groups', $course_groups);
                }
            }
            
            // Clear caches
            wp_cache_delete('learndash_group_courses_' . $ld_group_id);
            wp_cache_delete('learndash_group_enrolled_courses_' . $ld_group_id);
        }
    }

    /**
     * Add a student to a business
     */
    private function add_student_to_business($student_id, $business_id, $cohort_id, $ld_group_id) {
        // First check if student exists
        $student = get_user_by('id', $student_id);
        if (!$student) {
            throw new Exception(__('Selected student not found.', 'bzw-theme'));
        }
        
        // Add student to BuddyPress group
        $join_result = groups_join_group($business_id, $student_id);
        if (!$join_result) {
            throw new Exception(__('Failed to add student to business.', 'bzw-theme'));
        }
        
        // Set student role in BuddyPress group and add cohort_student role
        groups_update_membermeta($business_id, $student_id, 'role', 'cohort_student');
        groups_update_membermeta($business_id, $student_id, 'profile_type', 'Cohort Student');
        if (function_exists('bp_set_member_type')) {
            bp_set_member_type($student_id, 'cohort-student');
        }
        groups_promote_member($business_id, $student_id, 'mod');
        
        // Add cohort_student role if not already assigned
        if (!$student->has_role('cohort_student')) {
            $student->add_role('cohort_student');
        }
        
        // Add student to parent cohort if not already a member
        if (!groups_is_user_member($student_id, $cohort_id)) {
            groups_join_group($cohort_id, $student_id);
        }
        
        // Enroll student in LearnDash group if it exists
        if ($ld_group_id) {
            // Add to LearnDash group users
            update_user_meta($student_id, 'learndash_group_users_' . $ld_group_id, time());
            
            // Add to group's users list
            $group_users = get_post_meta($ld_group_id, 'learndash_group_users', true);
            if (!is_array($group_users)) {
                $group_users = array();
            }
            if (!in_array($student_id, $group_users)) {
                $group_users[] = $student_id;
                update_post_meta($ld_group_id, 'learndash_group_users', $group_users);
            }
        }
    }

    /**
     * Add creator to a business
     */
    private function add_creator_to_business($creator_id, $business_id, $ld_group_id) {
        // Add creator as admin to BuddyPress group
        groups_join_group($business_id, $creator_id);
        groups_promote_member($business_id, $creator_id, 'admin');
        
        // Trigger the custom action for mentor assignment if creator is a mentor
        if (in_array('mentor', get_userdata($creator_id)->roles)) {
            groups_update_membermeta($business_id, $creator_id, 'profile_type', 'Business Coach');
            if (function_exists('bp_set_member_type')) {
                bp_set_member_type($creator_id, 'business-coach');
            }
            do_action('bzw_mentor_assigned_to_business', $creator_id, $business_id);
        }
        
        // Add creator as admin to LearnDash group if it exists
        if ($ld_group_id) {
            // Add to LearnDash group leaders
            update_user_meta($creator_id, 'learndash_group_leaders_' . $ld_group_id, time());
            
            // Add to group's leaders list
            $group_leaders = get_post_meta($ld_group_id, 'learndash_group_leaders', true);
            if (!is_array($group_leaders)) {
                $group_leaders = array();
            }
            if (!in_array($creator_id, $group_leaders)) {
                $group_leaders[] = $creator_id;
                update_post_meta($ld_group_id, 'learndash_group_leaders', $group_leaders);
            }
        }
    }

    /**
     * Clear business-related caches
     */
    private function clear_business_caches($business_id, $cohort_id, $ld_group_id) {
        wp_cache_delete($business_id, 'bp_groups');
        wp_cache_delete($cohort_id, 'bp_groups');
        if ($ld_group_id) {
            wp_cache_delete($ld_group_id, 'posts');
            wp_cache_delete($ld_group_id, 'post_meta');
        }
    }

    /**
     * Listen for group creation and automatically assign course to business groups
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
                                        // Log error silently
                                    }
                                }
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
                    $courses = $this->get_courses_for_business('business-courses');
                    if (!empty($courses)) {
                        foreach ($courses as $course_id) {
                            update_post_meta($course_id, 'learndash_group_enrolled_' . $ld_group_id, time());
                        }
                        groups_update_groupmeta($group_id, 'ld_group_id', $ld_group_id);
                        groups_update_groupmeta($group_id, 'business_courses', $courses);
                    }
                } else {
                    // Fallback to direct member enrollment if LearnDash group not found
                    $members = groups_get_group_members(['group_id' => $group_id, 'per_page' => 50]);
                    if (!empty($members['members'])) {
                        $courses = $this->get_courses_for_business('business-courses');
                        if (!empty($courses)) {
                            foreach ($members['members'] as $member) {
                                foreach ($courses as $course_id) {
                                    try {
                                        $this->enroll_user_in_course($member->ID, $course_id);
                                    } catch (Exception $e) {
                                        // Log error silently
                                    }
                                }
                            }
                        }
                    }
                }
            }
        } catch (Exception $e) {
            // Log error silently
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
                }
            }
            
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Remove a member from a business group and clear their profile type
     */
    public function remove_member_from_business($user_id, $business_id) {
        // Remove user from BuddyPress group
        groups_remove_member($user_id, $business_id);
        // Remove profile_type meta for this group
        groups_delete_membermeta($business_id, $user_id, 'profile_type');
    }
}
// Initialize the class
BZW_Business_Manager::get_instance();