<?php
/**
 * BuddyPress Groups Collections Manager
 *
 * Handles retrieving and managing BuddyPress groups as collections with caching support.
 *
 * @package BZW
 * @since 1.0.0
 */

class BZW_Collections_Manager {
    /**
     * @var string Cache group for storing groups data
     */
    private $groups_cache_group = 'bzw_groups';
    
    /**
     * @var string Cache group for storing components data
     */
    private $components_cache_group = 'bzw_components';
    
    /**
     * @var int Cache expiration time in seconds (1 hour)
     */
    private $cache_expiration = HOUR_IN_SECONDS;
    
    /**
     * Class constructor - registers WordPress hooks
     */
    public function __construct() {
        // Register AJAX actions
        add_action('wp_ajax_get_bp_groups', array($this, 'ajax_get_bp_groups'));
        // add_action('wp_ajax_nopriv_get_bp_groups', array($this, 'ajax_get_bp_groups'));
        
        add_action('wp_ajax_get_group_components', array($this, 'ajax_get_group_components'));
        // add_action('wp_ajax_nopriv_get_group_components', array($this, 'ajax_get_group_components'));
        
        add_action('wp_ajax_get_collections_by_type', array($this, 'ajax_get_collections_by_type'));
        // add_action('wp_ajax_nopriv_get_collections_by_type', array($this, 'ajax_get_collections_by_type'));
        
        add_action('wp_ajax_get_menu_items', array($this, 'ajax_get_menu_items'));
        // add_action('wp_ajax_nopriv_get_menu_items', array($this, 'ajax_get_menu_items'));
        
        // Register script enqueuing 
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        
        // Register cache clearing hooks
        $this->register_cache_clearing_hooks();
    }
    
    /**
     * Register hooks for clearing cache when relevant data changes
     */
    private function register_cache_clearing_hooks() {
        // Clear cache when a group is updated or deleted
        add_action('groups_update_group', array($this, 'clear_cache'));
        add_action('groups_delete_group', array($this, 'clear_cache'));
        
        // Clear cache when LearnDash course is updated
        add_action('save_post_sfwd-courses', array($this, 'clear_cache'));
        
        // Clear cache when a LearnDash course is deleted
        add_action('before_delete_post', function($post_id) {
            if (get_post_type($post_id) === 'sfwd-courses') {
                $this->clear_cache();
            }
        });
        
        // Clear cache when BuddyBoss group meta is updated
        add_action('groups_update_groupmeta', function($group_id, $meta_key, $meta_value) {
            if (in_array($meta_key, ['school_type', 'bp_group_type'])) {
                $this->clear_cache($group_id);
            }
        }, 10, 3);
        
        // Clear cache when group membership changes
        add_action('groups_member_after_save', function($member) {
            $this->clear_cache($member->group_id);
        });
        
        add_action('groups_member_after_remove', function($member) {
            $this->clear_cache($member->group_id);
        });
    }
    
    /**
     * Clear the collections cache
     *
     * @param int|null $group_id Optional. The group ID to clear cache for. If null, clears all caches.
     */
    public function clear_cache($group_id = null) {
        if ($group_id) {
            wp_cache_delete('bzw_components_' . $group_id, $this->components_cache_group);
        } else {
            // Clear all caches
            wp_cache_flush();
        }
        wp_cache_delete('bzw_groups_school', $this->groups_cache_group);
        wp_cache_delete('bzw_groups_program', $this->groups_cache_group);
        wp_cache_delete('bzw_groups_cohort', $this->groups_cache_group);
    }
    
    /**
     * Enqueue necessary scripts and localize data
     */
    public function enqueue_scripts() {
        wp_enqueue_script('jquery');
        wp_localize_script('jquery', 'collections_ajax', array(
            'nonce' => wp_create_nonce('collections_nonce'),
            'ajaxurl' => admin_url('admin-ajax.php')
        ));
    }
    
    /**
     * AJAX handler to get BP groups based on menu type
     */
    public function ajax_get_bp_groups() {
        check_ajax_referer('collections_nonce', 'nonce');
        
        // Special case: if menu is 'cohort' and user is only a classroom member, return a flag
        if ($this->is_classroom_only_member()) {
            $user_id = get_current_user_id();
            $user_groups = groups_get_user_groups($user_id);
            $classroom_links = [];
            if (!empty($user_groups['groups'])) {
                foreach ($user_groups['groups'] as $group_id) {
                    $collection_type = groups_get_groupmeta($group_id, 'collection_type');
                    if ($collection_type === 'classroom') {
                        $group = groups_get_group($group_id);
                        $base_url = home_url('/collections/' . $group->slug . '/');
                        $classroom_links[] = [
                            'title' => $group->name,
                            'links' => [
                                [ 'label' => 'Courses', 'url' => $base_url . 'courses/' ],
                                [ 'label' => 'Assessments', 'url' => $base_url . 'assessment/' ],
                                [ 'label' => 'Reports', 'url' => home_url('/reports/') ],
                                [ 'label' => 'Program', 'url' => $base_url ]
                            ]
                        ];
                    }
                }
            }
            wp_send_json_success([
                'groups' => [],
                'total_groups_count' => count($classroom_links),
                'classroom_only' => true,
                'classroom_links' => $classroom_links
            ]);
            return;
        }
        
        $menu = isset($_GET['menu']) ? sanitize_text_field($_GET['menu']) : '';
        $cache_key = 'bzw_groups_' . $menu;


        // Try to get cached data first
        $cached_groups = wp_cache_get($cache_key, $this->groups_cache_group);
        if ($cached_groups !== false) {
            // Check total groups count for UI changes
            $total_groups_count = $this->get_total_accessible_groups_count();
            wp_send_json_success([
                'groups' => $cached_groups,
                'total_groups_count' => $total_groups_count
            ]);
            return;
        }

        $groups = $this->get_groups_by_type($menu);
        
        // Cache the results
        wp_cache_set($cache_key, $groups, $this->groups_cache_group, $this->cache_expiration);
        
        // Check total groups count for UI changes
        $total_groups_count = $this->get_total_accessible_groups_count();
        wp_send_json_success([
            'groups' => $groups,
            'total_groups_count' => $total_groups_count
        ]);
    }
    
    /**
     * Get the total count of groups the user has access to across all types
     * 
     * @return int Total count of accessible groups
     */
    private function get_total_accessible_groups_count() {
        global $wpdb;
        $user_id = get_current_user_id();
        
        // If user is admin, return a large number to never trigger single-school UI
        if (current_user_can('administrator')) {
            return 999;
        }
        
        // Count schools
        $schools = $this->get_schools($user_id, $wpdb);
        $school_count = count($schools);
        
        // Count programs
        $programs = $this->get_programs($user_id, $wpdb);
        $program_count = count($programs);
        
        // Count cohorts
        $cohorts = $this->get_cohorts($user_id, $wpdb);
        $cohort_count = count($cohorts);
        
        // Return total count
        return $school_count + $program_count + $cohort_count;
    }
    
    /**
     * AJAX handler to get group components
     */
    public function ajax_get_group_components() {
        $group_id = isset($_GET['group_id']) ? intval($_GET['group_id']) : 0;
        if (!$group_id) {
            wp_send_json_error(['components' => []]);
            return;
        }

        $user = wp_get_current_user();
        $roles = (array) $user->roles;
        $is_mentor = in_array('mentor', $roles);

        if ($is_mentor) {
            $components = $this->get_components_for_mentor($group_id);
            wp_send_json_success([
                'components' => $components,
                'role_type' => 'mentor'
            ]);
            return;
        }

        $user_id = get_current_user_id();
        $is_admin = current_user_can('manage_options') || in_array('administrator', $roles);
        $is_mod = function_exists('groups_is_user_mod') ? groups_is_user_mod($user_id, $group_id) : false;
        
        // Build debug info
        $debug_info = [
            'user_id' => $user_id,
            'roles' => $roles,
            'is_admin' => $is_admin ? 'yes' : 'no',
            'is_mod' => $is_mod ? 'yes' : 'no',
            'group_id' => $group_id,
        ];
        
        // Debug info if WP_DEBUG is enabled
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('BZW: ajax_get_group_components called for group ' . $group_id);
            error_log('BZW: User ID: ' . $user_id);
            error_log('BZW: User roles: ' . print_r($roles, true));
            error_log('BZW: Is admin: ' . ($is_admin ? 'yes' : 'no'));
            error_log('BZW: Is moderator of this group: ' . ($is_mod ? 'yes' : 'no'));
            error_log('BZW: groups_is_user_mod function exists: ' . (function_exists('groups_is_user_mod') ? 'yes' : 'no'));
        }

        $cache_key = 'bzw_components_' . $group_id;
        
        // Try to get cached data first
        $cached_components = wp_cache_get($cache_key, $this->components_cache_group);
        if ($cached_components !== false) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('BZW: Returning CACHED components: ' . print_r($cached_components, true));
            }
            wp_send_json_success([
                'components' => $cached_components,
                // 'debug' => $debug_info,
                'from_cache' => true,
                'role_type' => $this->determine_role_type($user_id, $group_id, $roles, $is_admin, $is_mod)
            ]);
            return;
        }

        $components = $this->get_group_components($group_id);
        
        // Add more debug info after components are generated
        global $wpdb;
        $is_student_by_role = in_array('student', $roles) || in_array('bzw-student', $roles);
        $is_member = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}bp_groups_members 
             WHERE user_id = %d AND group_id = %d AND is_confirmed = 1 AND is_banned = 0",
            $user_id, $group_id
        ));
        
        // Check for any business in this cohort
        $has_business_query = $wpdb->prepare("
            SELECT g.id, g.name 
            FROM {$wpdb->prefix}bp_groups g
            INNER JOIN {$wpdb->prefix}bp_groups_members m ON g.id = m.group_id
            LEFT JOIN {$wpdb->prefix}bp_groups_groupmeta gm ON g.id = gm.group_id AND gm.meta_key = 'school_type'
            WHERE g.parent_id = %d 
            AND m.user_id = %d
            AND m.is_confirmed = 1 
            AND m.is_banned = 0
            LIMIT 1
        ", $group_id, $user_id);
        
        $has_business = $wpdb->get_row($has_business_query);
        
        // Check if user is a mod of any business in this cohort
        $is_business_mod_query = $wpdb->prepare("
            SELECT g.id, g.name, m.is_mod 
            FROM {$wpdb->prefix}bp_groups g
            INNER JOIN {$wpdb->prefix}bp_groups_members m ON g.id = m.group_id
            LEFT JOIN {$wpdb->prefix}bp_groups_groupmeta gm ON g.id = gm.group_id AND gm.meta_key = 'school_type'
            WHERE g.parent_id = %d 
            AND m.user_id = %d
            AND m.is_confirmed = 1 
            AND m.is_banned = 0
            AND m.is_mod = 1
            AND (gm.meta_value = 'business' OR gm.meta_value IS NULL)
        ", $group_id, $user_id);
        
        $business_mod_data = $wpdb->get_row($is_business_mod_query);
        $is_business_mod = $business_mod_data ? true : false;
        
        // Add extra raw queries for debugging
        $debug_raw_queries = [
            'has_business_query' => $has_business_query,
            'is_business_mod_query' => $is_business_mod_query,
            'business_mod_data' => $business_mod_data ? 
                ['id' => $business_mod_data->id, 'name' => $business_mod_data->name, 'is_mod' => $business_mod_data->is_mod] : 
                'No business mod found'
        ];
        
        // Add direct query to check BP groups membership
        $direct_query = $wpdb->prepare("
            SELECT m.is_mod, m.is_admin, m.is_banned, m.is_confirmed, g.name
            FROM {$wpdb->prefix}bp_groups_members m
            JOIN {$wpdb->prefix}bp_groups g ON m.group_id = g.id
            WHERE m.user_id = %d AND g.parent_id = %d
        ", $user_id, $group_id);
        
        $direct_query_results = $wpdb->get_results($direct_query);
        $debug_raw_queries['direct_membership_query'] = $direct_query;
        $debug_raw_queries['direct_membership_results'] = $direct_query_results;
        
        // Get all groups the user is a member of
        $all_groups_query = $wpdb->prepare("
            SELECT g.id, g.name, g.parent_id, m.is_mod, m.is_admin
            FROM {$wpdb->prefix}bp_groups g
            JOIN {$wpdb->prefix}bp_groups_members m ON g.id = m.group_id
            WHERE m.user_id = %d AND m.is_confirmed = 1 AND m.is_banned = 0
            LIMIT 10
        ", $user_id);
        
        $all_groups = $wpdb->get_results($all_groups_query);
        $debug_raw_queries['all_user_groups'] = $all_groups;
        
        // Add to debug info
        $debug_info['is_student_by_role'] = $is_student_by_role ? 'yes' : 'no';
        $debug_info['is_member'] = $is_member ? 'yes' : 'no';
        $debug_info['has_business'] = $has_business ? $has_business->name : 'no';
        $debug_info['is_business_mod'] = $is_business_mod ? 'yes' : 'no';
        $debug_info['component_count'] = count($components);
        $debug_info['raw_queries'] = $debug_raw_queries;
        $debug_info['table_prefix'] = $wpdb->prefix;
        
        // Cache the results
        wp_cache_set($cache_key, $components, $this->components_cache_group, $this->cache_expiration);

        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('BZW: Returning NEW components: ' . print_r($components, true));
        }
        wp_send_json_success([
            'components' => $components,
            // 'debug' => $debug_info,
            'from_cache' => false,
            'role_type' => $this->determine_role_type($user_id, $group_id, $roles, $is_admin, $is_mod)
        ]);
    }
    
    /**
     * Determine the role type for the user in this group context
     * 
     * @param int $user_id The user ID
     * @param int $group_id The group ID
     * @param array $roles User roles
     * @param bool $is_admin Whether user is admin
     * @param bool $is_mod Whether user is mod
     * @return string The role type
     */
    private function determine_role_type($user_id, $group_id, $roles, $is_admin, $is_mod) {
        // Get BuddyPress profile type (member type)
        $profile_type = function_exists('bp_get_member_type') ? bp_get_member_type($user_id) : '';
        // Map valid profile types to role keys
        $valid_profile_types = [
            'business-coach' => 'mentor',
            'cohort-student' => 'cohort_student',
            'student' => 'student',
            'educator' => 'educator',
        ];
        // Map profile type to role
        $profile_role = '';
        foreach ($valid_profile_types as $ptype => $role_key) {
            if ($profile_type === $ptype) {
                $profile_role = $role_key;
                break;
            }
        }
        // Check if user is a student
        $is_student = in_array('cohort_student', $roles);
        // Check if user is a mentor
        $is_mentor = in_array('mentor', $roles);
        // Check if user is an educator
        $is_educator = in_array('educator', $roles);
        // Get group info
        $group = groups_get_group($group_id);
        $group_type = function_exists('bp_groups_get_group_type') ? bp_groups_get_group_type($group_id) : '';
        // Check if this is a business group (has parent)
        $is_business = $group->parent_id > 0;
        // For business groups, check parent group type
        if ($is_business) {
            $parent_group_type = function_exists('bp_groups_get_group_type') ? bp_groups_get_group_type($group->parent_id) : '';
            $is_cohort = ($parent_group_type === 'cohort' || $parent_group_type === 'cohorts');
        } else {
            $is_cohort = ($group_type === 'cohort' || $group_type === 'cohorts');
        }
        // Check if user is a member of this group
        global $wpdb;
        $is_member = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}bp_groups_members 
             WHERE user_id = %d AND group_id = %d AND is_confirmed = 1 AND is_banned = 0",
            $user_id, $group_id
        ));
        // Determine role type (prefer profile type, fallback to WP role)
        if ($is_admin) {
            return 'admin';
        } else if ($profile_role === 'mentor') {
            return 'mentor';
        } else if ($profile_role === 'educator') {
            return 'educator';
        } else if ($profile_role === 'cohort_student' && ($is_cohort || $is_business) && $is_member) {
            return 'cohort_student';
        } else if ($profile_role === 'student') {
            return 'student';
        } else if ($is_mentor) {
            return 'mentor';
        } else if ($is_educator) {
            return 'educator';
        } else if ($is_student && ($is_cohort || $is_business) && $is_member) {
            return 'cohort_student';
        } else if ($is_student) {
            return 'student';
        } else {
            return '';
        }
    }
    
    /**
     * AJAX handler to get collections by type
     */
    public function ajax_get_collections_by_type() {
        check_ajax_referer('collections_nonce', 'nonce');
        
        $type = isset($_POST['type']) ? sanitize_text_field($_POST['type']) : 'school';
        $groups = $this->get_groups_by_type($type);
        
        wp_send_json_success(['groups' => $groups]);
    }
    
    /**
     * AJAX handler to get menu items based on user role
     */
    public function ajax_get_menu_items() {
        check_ajax_referer('collections_nonce', 'nonce');
        
        $menu_items = $this->get_filtered_menu_items();
        
        wp_send_json_success(['items' => $menu_items]);
    }
    
    /**
     * Get groups by type with appropriate SQL queries
     *
     * @param string $type The group type ('school', 'program', or 'cohort')
     * @return array Array of groups with id, name and URL
     */
    private function get_groups_by_type($type) {
        global $wpdb;
        $groups = array();
        $user_id = get_current_user_id();
        $results = array();
        
        // Debug query for cohort access if needed
        if ($type === 'cohort' && defined('WP_DEBUG') && WP_DEBUG) {
            $this->debug_cohort_access($user_id, $wpdb);
        }
        
        if ($type === 'cohort') {
            $user = wp_get_current_user();
            $roles = (array) $user->roles;
            $is_student = in_array('student', $roles) || in_array('bzw-student', $roles);
            if ($is_student) {
                // Only return the business group the student is a member of
                $sql = $wpdb->prepare("
                    SELECT g.id, g.name
                    FROM {$wpdb->prefix}bp_groups g
                    INNER JOIN {$wpdb->prefix}bp_groups_groupmeta gm ON g.id = gm.group_id AND gm.meta_key = 'school_type' AND gm.meta_value = 'business'
                    INNER JOIN {$wpdb->prefix}bp_groups_members m ON g.id = m.group_id AND m.user_id = %d AND m.is_confirmed = 1 AND m.is_banned = 0
                    LIMIT 1
                ", $user_id);
                $business_group = $wpdb->get_row($sql);
                $groups = array();
                if ($business_group) {
                    $group_obj = function_exists('groups_get_group') ? groups_get_group($business_group->id) : null;
                    $slug = ($group_obj && !empty($group_obj->slug)) ? $group_obj->slug : sanitize_title_with_dashes($business_group->name);
                    $url = home_url('/collections/' . $slug . '/');
                    $groups[] = array(
                        'id' => $business_group->id,
                        'name' => $business_group->name,
                        'url' => $url
                    );
                }
                return $groups;
            }
        }
        
        switch ($type) {
            case 'school':
                $results = $this->get_schools($user_id, $wpdb);
                break;
                
            case 'program':
                $results = $this->get_programs($user_id, $wpdb);
                break;
                
            case 'cohort':
                $results = $this->get_cohorts($user_id, $wpdb);
                break;
        }
        
        foreach ($results as $group) {
            $group_obj = function_exists('groups_get_group') ? groups_get_group($group->id) : null;
            $slug = ($group_obj && !empty($group_obj->slug)) ? $group_obj->slug : sanitize_title_with_dashes($group->name);
            $url = home_url('/collections/' . $slug . '/');
            $group_data = array(
                'id' => $group->id,
                'name' => $group->name,
                'url' => $url
            );
            // If cohort, and user is a student, add business_url
            if ($type === 'cohort') {
                $user = wp_get_current_user();
                $roles = (array) $user->roles;
                $is_student = in_array('student', $roles) || in_array('bzw-student', $roles);
                if ($is_student && method_exists($this, 'get_student_business_url')) {
                    $business_url = $this->get_student_business_url($group->id);
                    if ($business_url) {
                        $group_data['business_url'] = $business_url;
                    }
                }
            }
            $groups[] = $group_data;
        }
        
        return $groups;
    }
    
    /**
     * Get school groups
     * 
     * @param int $user_id Current user ID
     * @param object $wpdb WordPress database object
     * @return array Array of database results
     */
    private function get_schools($user_id, $wpdb) {
        $sql = $wpdb->prepare("
            SELECT DISTINCT g.id, g.name
            FROM {$wpdb->prefix}bp_groups g
            INNER JOIN {$wpdb->prefix}bp_groups_groupmeta gm ON g.id = gm.group_id AND (
                (gm.meta_key = 'school_type' AND gm.meta_value = 'regular_school') OR
                (gm.meta_key = 'collection_type' AND gm.meta_value = 'regular_school')
            )
            LEFT JOIN {$wpdb->prefix}bp_groups_members m ON g.id = m.group_id AND m.user_id = %d
            WHERE g.id NOT IN (
                SELECT object_id
                FROM {$wpdb->prefix}term_relationships tr
                JOIN {$wpdb->prefix}term_taxonomy tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
                JOIN {$wpdb->prefix}terms t ON tt.term_id = t.term_id
                WHERE tt.taxonomy = 'bp_group_type' AND t.slug = 'community'
              )
              AND (
                m.user_id IS NOT NULL 
                AND m.is_confirmed = 1 
                AND m.is_banned = 0
                OR g.status = 'public'
                OR %d IN (
                    SELECT user_id 
                    FROM {$wpdb->usermeta} 
                    WHERE meta_key = '{$wpdb->prefix}capabilities' 
                    AND meta_value LIKE '%administrator%'
                )
              )
        ", $user_id, $user_id);
        
        return $wpdb->get_results($sql);
    }
    
    /**
     * Get program groups
     * 
     * @param int $user_id Current user ID
     * @param object $wpdb WordPress database object
     * @return array Array of database results
     */
    private function get_programs($user_id, $wpdb) {
        // Only return programs to website admins
        if (!current_user_can('manage_options') && !current_user_can('administrator')) {
            return array();
        }
        $sql = $wpdb->prepare("
            SELECT DISTINCT g.id, g.name
            FROM {$wpdb->prefix}bp_groups g
            INNER JOIN {$wpdb->prefix}bp_groups_groupmeta gm ON g.id = gm.group_id AND (
                (gm.meta_key = 'school_type' AND gm.meta_value = 'program') OR
                (gm.meta_key = 'collection_type' AND gm.meta_value = 'program')
            )
            INNER JOIN {$wpdb->prefix}bp_groups_members m ON g.id = m.group_id AND m.user_id = %d
            WHERE g.id NOT IN (
                SELECT object_id
                FROM {$wpdb->prefix}term_relationships tr
                JOIN {$wpdb->prefix}term_taxonomy tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
                JOIN {$wpdb->prefix}terms t ON tt.term_id = t.term_id
                WHERE tt.taxonomy = 'bp_group_type' AND t.slug = 'community'
              )
              AND m.is_confirmed = 1 
              AND m.is_banned = 0
        ", $user_id);
        
        return $wpdb->get_results($sql);
    }
    
    /**
     * Get cohort groups
     * 
     * @param int $user_id Current user ID
     * @param object $wpdb WordPress database object
     * @return array Array of database results
     */
    private function get_cohorts($user_id, $wpdb) {
        $sql = $wpdb->prepare("
            SELECT DISTINCT g.id, g.name
            FROM {$wpdb->prefix}bp_groups g
            LEFT JOIN {$wpdb->prefix}bp_groups_members m ON g.id = m.group_id AND m.user_id = %d
            WHERE g.id IN (
                SELECT group_id
                FROM {$wpdb->prefix}bp_groups_groupmeta
                WHERE (meta_key = 'collection_type' AND meta_value = 'cohort')
                   OR (meta_key = 'school_type' AND meta_value = 'cohort')
            )
            AND (
                (m.user_id IS NOT NULL AND m.is_confirmed = 1 AND m.is_banned = 0)
                OR g.status = 'public'
                OR %d IN (
                    SELECT user_id 
                    FROM {$wpdb->usermeta} 
                    WHERE meta_key = '{$wpdb->prefix}capabilities' 
                    AND meta_value LIKE '%administrator%'
                )
            )
        ", $user_id, $user_id);
        
        return $wpdb->get_results($sql);
    }
    
    /**
     * Debug cohort access issues
     * 
     * @param int $user_id Current user ID
     * @param object $wpdb WordPress database object
     */
    private function debug_cohort_access($user_id, $wpdb) {
        $debug_sql = $wpdb->prepare("
            SELECT 
                g.id, 
                g.name, 
                g.status,
                m.user_id,
                m.is_confirmed,
                m.is_banned,
                gm.meta_value as school_type
            FROM {$wpdb->prefix}bp_groups g
            LEFT JOIN {$wpdb->prefix}bp_groups_members m ON g.id = m.group_id AND m.user_id = %d
            LEFT JOIN {$wpdb->prefix}bp_groups_groupmeta gm ON g.id = gm.group_id AND gm.meta_key = 'school_type'
            WHERE g.name LIKE '%Cohort 01%'
            OR g.slug LIKE '%cohort-01%'
        ", $user_id);
        
        $debug_results = $wpdb->get_results($debug_sql);
        error_log('Debug Cohort Access: ' . print_r($debug_results, true));
    }
    
    /**
     * Get components for a specific group
     * 
     * @param int $group_id The group ID
     * @return array Array of components with label and URL
     */
    private function get_group_components($group_id) {
        $user = wp_get_current_user();
        $roles = (array) $user->roles;
        $user_id = get_current_user_id();

        // Check if user is an admin by role or capability
        $is_admin = current_user_can('manage_options') || in_array('administrator', $roles);
        
        // Check if user is a student by role
        $is_student = in_array('cohort_student', $roles);
        
        // Get group info to determine if it's a cohort
        $group = groups_get_group($group_id);
        if (empty($group)) {
            return [];
        }
        
        // Debug logging
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('BZW: Checking group type for group ' . $group_id);
            error_log('BZW: Group type function exists: ' . (function_exists('bp_groups_get_group_type') ? 'yes' : 'no'));
            if (function_exists('bp_groups_get_group_type')) {
                error_log('BZW: Group type: ' . bp_groups_get_group_type($group_id));
            }
            error_log('BZW: User ID: ' . get_current_user_id());
            error_log('BZW: User roles: ' . print_r($roles, true));
            error_log('BZW: Is admin: ' . ($is_admin ? 'yes' : 'no'));
            error_log('BZW: Is student by role: ' . ($is_student ? 'yes' : 'no'));
        }
        
        // Check if this is a cohort group using group type
        $group_type = function_exists('bp_groups_get_group_type') ? bp_groups_get_group_type($group_id) : '';
        $is_cohort = ($group_type === 'cohort' || $group_type === 'cohorts');
        
        // NEW: Determine if this is a business group (child of a cohort)
        global $wpdb;
        $parent_id = $group->parent_id;
        $is_business = false;
        
        if ($parent_id > 0) {
            $parent_group_type = $wpdb->get_var($wpdb->prepare(
                "SELECT t.slug FROM {$wpdb->prefix}terms t
                 JOIN {$wpdb->prefix}term_taxonomy tt ON t.term_id = tt.term_id
                 JOIN {$wpdb->prefix}term_relationships tr ON tt.term_taxonomy_id = tr.term_taxonomy_id
                 WHERE tt.taxonomy = 'bp_group_type' AND tr.object_id = %d",
                $parent_id
            ));
            
            $is_business = $group->parent_id > 0;
            $parent_is_cohort = ($parent_group_type === 'cohort' || $parent_group_type === 'cohorts');
            
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('BZW: Group parent ID: ' . $parent_id);
                error_log('BZW: Parent group type: ' . $parent_group_type);
                error_log('BZW: Is business (has parent): ' . ($is_business ? 'yes' : 'no'));
                error_log('BZW: Parent is cohort: ' . ($parent_is_cohort ? 'yes' : 'no'));
            }
        }
        
        // Always check if user is a member of this group (even if they're not a student by role)
        $is_member = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}bp_groups_members 
             WHERE user_id = %d AND group_id = %d AND is_confirmed = 1 AND is_banned = 0",
            $user_id, $group_id
        ));
        
        // Check if user is a mod of this group or if they are a mod/admin in any related group
        $is_mod = function_exists('groups_is_user_mod') ? groups_is_user_mod($user_id, $group_id) : false;
        $is_admin_of_group = function_exists('groups_is_user_admin') ? groups_is_user_admin($user_id, $group_id) : false;
        
        // Check if user is a moderator in either this group, parent, or children groups
        $mod_status = $wpdb->get_var($wpdb->prepare(
            "SELECT 
                CASE 
                    WHEN EXISTS (
                        SELECT 1 FROM {$wpdb->prefix}bp_groups_members 
                        WHERE user_id = %d AND group_id = %d AND is_mod = 1
                    ) THEN 'this'
                    WHEN EXISTS (
                        SELECT 1 FROM {$wpdb->prefix}bp_groups_members 
                        WHERE user_id = %d AND group_id = %d AND is_mod = 1
                    ) THEN 'parent'
                    WHEN EXISTS (
                        SELECT 1 FROM {$wpdb->prefix}bp_groups_members g
                        JOIN {$wpdb->prefix}bp_groups_members m ON g.id = m.group_id
                        WHERE g.parent_id = %d AND m.user_id = %d AND m.is_mod = 1
                    ) THEN 'child'
                    ELSE 'none'
                END as mod_status",
            $user_id, $group_id, 
            $user_id, $parent_id,
            $group_id, $user_id
        ));
        
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('BZW: User is member of this group: ' . ($is_member ? 'yes' : 'no'));
            error_log('BZW: User is moderator of this group: ' . ($is_mod ? 'yes' : 'no'));
            error_log('BZW: User is admin of this group: ' . ($is_admin_of_group ? 'yes' : 'no'));
            error_log('BZW: Mod status: ' . $mod_status);
        }
        
        // For cohort groups, check if user has a business subgroup regardless of role
        if ($is_cohort) {
            // Check if user is a student based on group membership
            if ($is_member && !$is_admin) {
                $is_student = true;
                if (defined('WP_DEBUG') && WP_DEBUG) {
                    error_log('BZW: User is direct member of cohort - treating as student');
                }
            }
        } 
        // For business groups (children of cohorts)
        else if ($is_business && $parent_id > 0) {
            // If user is a mod of this business group, treat as moderator for the parent cohort view
            if ($is_mod || $is_admin_of_group) {
                if (defined('WP_DEBUG') && WP_DEBUG) {
                    error_log('BZW: User is mod/admin of business group - treating as moderator for cohort');
                }
            }
            
            // If user is a member of this business group, treat as student
            if ($is_member && !$is_admin) {
                $is_student = true;
                if (defined('WP_DEBUG') && WP_DEBUG) {
                    error_log('BZW: User is member of business group - treating as student');
                }
            }
        }

        // Special case for cohort: let mod status in business groups affect cohort component access
        if ($is_cohort) {
            // Use cohort-specific components
            return $this->get_cohort_components($group_id, $group, $is_student, $roles, $mod_status !== 'none');
        } 
        // Special case for business groups: get components for business view
        else if ($is_business && $parent_id > 0) {
            // Use business-specific components
            return $this->get_business_components($group_id, $group, $parent_id, $is_student, $roles, $is_mod);
        }
        // Default case: regular school/program
        else {
            // Use regular components
            return $this->get_regular_components($group_id, $group, $is_student, $roles);
        }
    }

    /**
     * Get components for business groups (children of cohorts)
     * 
     * @param int $group_id The group ID
     * @param object $group The group object
     * @param int $parent_id The parent cohort ID
     * @param bool $is_student Whether user is a student
     * @param array $roles User roles
     * @param bool $is_mod Whether user is a mod of this business
     * @return array Array of components
     */
    private function get_business_components($group_id, $group, $parent_id, $is_student, $roles, $is_mod) {
        $slug = $group->slug;
        $base_url = home_url('/collections/' . $slug . '/');
        $user_id = get_current_user_id();
        
        // Get parent cohort info
        $parent_group = groups_get_group($parent_id);
        $cohort_slug = $parent_group->slug;
        $cohort_url = home_url('/collections/' . $cohort_slug . '/');

        // Debug what's happening
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('BZW: Getting business components for group ' . $group_id);
            error_log('BZW: Parent cohort: ' . $parent_id . ' (' . $cohort_slug . ')');
            error_log('BZW: Is student flag: ' . ($is_student ? 'yes' : 'no'));
            error_log('BZW: Is mod flag: ' . ($is_mod ? 'yes' : 'no'));
            error_log('BZW: User roles: ' . print_r($roles, true));
        }

        // Students Components (same for all users)
        $components = [
            "My Business" => [
                [ 'label' => 'Resources & Templates', 'url' => $base_url . 'courses/' ],
                [ 'label' => 'Feed', 'url' => $base_url . 'activity/'],
                [ 'label' => 'Check-in', 'url' => $base_url . 'business-checkin/' ],
                [ 'label' => 'Business Coaches', 'url' => $base_url . 'mentors/']
            ],
            "My Cohort" => [
                [ 'label' => 'Materials', 'url' => $cohort_url . 'courses/' ],
                // [ 'label' => 'Chat', 'url' => $cohort_url. 'messages/' ],
                [ 'label' => 'Community', 'url' => $cohort_url . 'activity/' ],
            ]
        ];
        
        // Add mod-specific components
        // if ($is_mod || in_array('administrator', $roles) || in_array('group_leader', $roles)) {
        //     $components[] = [ 'label' => 'Manage', 'url' => $base_url . 'admin/' ];
        // }
        
        return $components;
    }

    /**
     * Get components for cohort groups
     * 
     * @param int $group_id The group ID
     * @param object $group The group object
     * @param bool $is_student Whether user is a student
     * @param array $roles User roles
     * @param bool $is_business_mod Whether user is a mod of a business in this cohort
     * @return array Array of components
     */
    private function get_cohort_components($group_id, $group, $is_student, $roles, $is_business_mod = false) {
        $slug = $group->slug;
        $base_url = home_url('/collections/' . $slug . '/');
        $user_id = get_current_user_id();

        // Debug what's happening
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('BZW: Getting cohort components for group ' . $group_id);
            error_log('BZW: Is student flag: ' . ($is_student ? 'yes' : 'no'));
            error_log('BZW: User roles: ' . print_r($roles, true));
            error_log('BZW: Is business mod: ' . ($is_business_mod ? 'yes' : 'no'));
        }

        // Check if user is an admin or a moderator of this specific cohort
        $is_admin = current_user_can('manage_options') || in_array('administrator', $roles);
        $is_mod = false;
        
        // Check if user is a moderator of this specific cohort
        if (!$is_admin && function_exists('groups_is_user_mod')) {
            $is_mod = groups_is_user_mod($user_id, $group_id);
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('BZW: User is moderator of cohort: ' . ($is_mod ? 'yes' : 'no'));
            }
        }
        
        // Create the component arrays outside the conditionals
        $admin_components = [
            [ 'label' => 'Businesses', 'url' => $base_url . 'businesses/' ],
            [ 'label' => 'Materials', 'url' => $base_url . 'courses/' ],
            [ 'label' => 'Community', 'url' => $base_url . 'activity/' ],
            [ 'label' => 'Chat', 'url' => $base_url . 'messages/' ],
            [ 'label' => 'Students', 'url' => $base_url . 'business-students/' ],
            [ 'label' => 'Business Coaches', 'url' => $base_url . 'mentors/' ]
        ];
        
        // Get businesses user is a member of
        global $wpdb;
        $businesses = $wpdb->get_results($wpdb->prepare("
            SELECT g.id, g.name, g.slug
            FROM {$wpdb->prefix}bp_groups g
            INNER JOIN {$wpdb->prefix}bp_groups_members m ON g.id = m.group_id
            WHERE g.parent_id = %d 
            AND m.user_id = %d
            AND m.is_confirmed = 1 
            AND m.is_banned = 0
            LIMIT 5
        ", $group_id, $user_id));
        
        // Determine business URL - use first business if multiple, or link to subgroups page
        $business_url = $base_url . 'subgroups/'; // Default fallback
        if (!empty($businesses) && isset($businesses[0])) {
            $business = $businesses[0];
            $business_url = home_url('/collections/' . $business->slug . '/');
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('BZW: Found user business for cohort: ' . $business->name);
            }
        }
        
        $student_components = [
            [ 'label' => 'My Business', 'url' => $business_url ],
            [ 'label' => 'Cohort', 'url' => $base_url ],
            [ 'label' => 'Materials', 'url' => $base_url . 'courses/' ],
            [ 'label' => 'Check-in', 'url' => $base_url . 'assessment/' ]
        ];
        
        // Determine which components to use, with priority logic
        $components = [];
        
        // First priority: Admin/mod gets admin components
        if ($is_admin || $is_mod || $is_business_mod || in_array('group_leader', $roles)) {
            $components = $admin_components;
            
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('BZW: Returning admin components for admin/mod/business_mod/group_leader');
            }
        }
        // Second priority: Student gets student components
        else if ($is_student) {
            $components = $student_components;
            
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('BZW: Returning student components');
            }
        }
        // Third priority: Other roles get filtered components
        else {
            $components = $this->filter_cohort_components_by_role($admin_components, $roles);
            
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('BZW: Returning filtered components for other roles');
            }
        }
        
        // Special case: If the user is both a mod and a student, let them see both sets of components
        // This is common for teacher accounts that need access to both views
        if (($is_mod || $is_business_mod || in_array('group_leader', $roles)) && $is_student) {
            // Add unique components from student view to admin view
            foreach ($student_components as $student_comp) {
                $found = false;
                foreach ($components as $comp) {
                    if ($comp['label'] === $student_comp['label']) {
                        $found = true;
                        break;
                    }
                }
                if (!$found) {
                    $components[] = $student_comp;
                }
            }
            
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('BZW: Added student components for mod+student user');
            }
        }
        
        // Failsafe: Always return at least basic components
        if (empty($components)) {
            if ($is_student) {
                $components = $student_components;
                error_log('BZW: ERROR - Empty components detected for student, using fallback');
            } else {
                $components = $admin_components;
                error_log('BZW: ERROR - Empty components detected for non-student, using fallback');
            }
        }
        
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('BZW: Final components count: ' . count($components));
            error_log('BZW: Final components: ' . print_r($components, true));
        }

        return $components;
    }

    /**
     * Get components for regular (non-cohort) groups
     * 
     * @param int $group_id The group ID
     * @param object $group The group object
     * @param bool $is_student Whether user is a student
     * @param array $roles User roles
     * @return array Array of components
     */
    private function get_regular_components($group_id, $group, $is_student, $roles) {
        if ($is_student) {
            global $wpdb;
            
            // Get the classroom slug for the current school
            $sql = $wpdb->prepare("
                SELECT g.slug 
                FROM {$wpdb->prefix}bp_groups g
                INNER JOIN {$wpdb->prefix}bp_groups_members m ON g.id = m.group_id
                WHERE g.parent_id = %d 
                AND m.user_id = %d
                AND m.is_confirmed = 1 
                AND m.is_banned = 0
                LIMIT 1
            ", $group_id, get_current_user_id());
            
            $classroom_slug = $wpdb->get_var($sql);
            
            if (empty($classroom_slug)) {
                return [];
            }

            $base_url = home_url('/collections/' . $classroom_slug . '/');

            // Components for students using the classroom slug
            return [
                [ 'label' => 'Courses', 'url' => $base_url . 'courses/' ],
                [ 'label' => 'Assessments', 'url' => $base_url . 'assessment/' ],
                [ 'label' => 'Reports', 'url' => home_url('/reports/') ],
                [ 'label' => 'Program', 'url' => $base_url . '' ]
            ];
        } else {
            // Original logic for non-students in regular groups
            $slug = $group->slug;
            $base_url = home_url('/collections/' . $slug . '/');

            // Default components for non-students
            $components = [
                [ 'label' => 'Feed', 'url' => $base_url . 'activity/' ],
                [ 'label' => 'Classrooms', 'url' => $base_url ],
                [ 'label' => 'Educators', 'url' => $base_url . 'educators/' ],
                [ 'label' => 'Students', 'url' => $base_url . 'students/' ],
                [ 'label' => 'Manage', 'url' => $base_url . 'admin/edit-details/' ],
            ];
            return $this->filter_components_by_role($components, $roles);
        }
    }

    /**
     * Get the URL for student's business (cohort subgroup)
     * 
     * @param int $cohort_id The cohort group ID
     * @return string The business URL or fallback URL
     */
    private function get_student_business_url($cohort_id) {
        global $wpdb;
        $user_id = get_current_user_id();
        
        // Debug logging
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('BZW: Finding business for cohort ' . $cohort_id . ' and user ' . $user_id);
        }
        
        // Find the student's business (subgroup of the cohort they're a member of)
        // Also check for business school_type
        $sql = $wpdb->prepare("
            SELECT g.slug, g.id, g.name 
            FROM {$wpdb->prefix}bp_groups g
            INNER JOIN {$wpdb->prefix}bp_groups_members m ON g.id = m.group_id
            LEFT JOIN {$wpdb->prefix}bp_groups_groupmeta gm ON g.id = gm.group_id AND gm.meta_key = 'school_type'
            WHERE g.parent_id = %d 
            AND m.user_id = %d
            AND m.is_confirmed = 1 
            AND m.is_banned = 0
            AND (gm.meta_value = 'business' OR gm.meta_value IS NULL)
            LIMIT 1
        ", $cohort_id, $user_id);
        
        $business = $wpdb->get_row($sql);
        
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('BZW: Business query results: ' . print_r($business, true));
        }
        
        if ($business && !empty($business->slug)) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('BZW: Found business: ' . $business->name . ' (' . $business->id . ')');
            }
            return home_url('/collections/' . $business->slug . '/');
        }
        
        // If no business found, try a broader query without the school_type constraint
        $sql = $wpdb->prepare("
            SELECT g.slug, g.id, g.name 
            FROM {$wpdb->prefix}bp_groups g
            INNER JOIN {$wpdb->prefix}bp_groups_members m ON g.id = m.group_id
            WHERE g.parent_id = %d 
            AND m.user_id = %d
            AND m.is_confirmed = 1 
            AND m.is_banned = 0
            LIMIT 1
        ", $cohort_id, $user_id);
        
        $business = $wpdb->get_row($sql);
        
        if ($business && !empty($business->slug)) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('BZW: Found business (broader search): ' . $business->name . ' (' . $business->id . ')');
            }
            return home_url('/collections/' . $business->slug . '/');
        }
        
        // Fallback to cohort subgroups page
        $cohort = groups_get_group($cohort_id);
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('BZW: No business found, falling back to cohort subgroups page');
        }
        return home_url('/collections/' . $cohort->slug . '/subgroups/');
    }

    /**
     * Filter cohort components based on user role
     * 
     * @param array $components Array of components
     * @param array $roles User roles
     * @return array Filtered components
     */
    private function filter_cohort_components_by_role($components, $roles) {
        // For administrators (with manage_options capability), return all components
        if (current_user_can('manage_options') || in_array('administrator', $roles)) {
            return $components;
        }
        
        // Note: Moderators now handled directly in get_cohort_components() method
        // which checks if a user is a moderator of the specific cohort
        
        // For mentors/educators, return specific components
        if (in_array('educator', $roles) || in_array('mentor', $roles)) {
            $mentor_components = [];
            $allowed_labels = ['Businesses', 'Materials', 'Community', 'Students'];
            
            foreach ($components as $component) {
                if (in_array($component['label'], $allowed_labels)) {
                    $mentor_components[] = $component;
                }
            }
            
            return $mentor_components;
        }
        
        // For students, the components are already set in get_cohort_components()
        // This function should only be called for non-students, but including this for safety
        if (in_array('student', $roles) || in_array('bzw-student', $roles)) {
            return $components;
        }
        
        // Default return (for other roles)
        return $components;
    }
    
    /**
     * Filter components based on user role
     * 
     * @param array $components Array of components
     * @param array $roles User roles
     * @return array Filtered components
     */
    private function filter_components_by_role($components, $roles) {
        $filtered_components = [];
        
        foreach ($components as $component) {
            // Only show Manage component for administrators
            if ($component['label'] === 'Manage') {
                if (current_user_can('manage_options') || in_array('administrator', $roles)) {
                    $filtered_components[] = $component;
                }
                continue;
            }
            
            // Default: include the component
            $filtered_components[] = $component;
        }
        
        return $filtered_components;
    }
    
    /**
     * Get menu items filtered by user role
     * 
     * @return array Filtered menu items
     */
    private function get_filtered_menu_items() {
        $user = wp_get_current_user();
        $roles = (array) $user->roles;

        // Check if user is only a member of a classroom (not school, cohort, or program)
        if ($this->is_classroom_only_member()) {
            // Return only classroom tabs
            return [
                [ 'id' => 'courses', 'label' => 'Courses', 'url' => '/courses/' ],
                [ 'id' => 'assessments', 'label' => 'Assessments', 'url' => '/assessment/' ],
                [ 'id' => 'reports', 'label' => 'Reports', 'url' => '/reports/' ],
                [ 'id' => 'program', 'label' => 'Program', 'url' => '/' ],
            ];
        }

        // Define menu items (English only for now)
        $menu_items = [
            [
                'id' => 'courses',
                'label' => 'Courses',
                'url' => '/courses/'
            ],
            [
                'id' => 'student_textbook',
                'label' => 'Student Textbook',
                'url' => '/student-textbook/'
            ],
            [
                'id' => 'classroom',
                'label' => 'Classroom',
                'url' => '/classroom/'
            ],
            [
                'id' => 'need_help',
                'label' => 'Need Help',
                'url' => '/need-help/'
            ],
        ];

        // Role-based filtering
        $filtered_items = [];
        foreach ($menu_items as $item) {
            // Educator: hide 'courses' and 'student_textbook'
            if (in_array('educator', $roles) && in_array($item['id'], ['courses', 'student_textbook'])) {
                continue;
            }
            // Student: hide 'classroom' and 'need_help'
            if ((in_array('student', $roles) || in_array('bzw-student', $roles)) && 
                in_array($item['id'], ['classroom', 'need_help'])) {
                continue;
            }
            $filtered_items[] = $item;
        }
        return $filtered_items;
    }

    /**
     * Get all cohorts a student has access to, their components, and the business subgroup (if any) for each cohort
     *
     * @param int $user_id
     * @return array
     */
    public function get_student_cohorts_and_businesses($user_id) {
        global $wpdb;
        $result = [];
        // 1. Get all cohort groups the student is a member of
        $cohorts = $wpdb->get_results($wpdb->prepare("
            SELECT g.id, g.name, g.slug
            FROM {$wpdb->prefix}bp_groups g
            JOIN {$wpdb->prefix}bp_groups_members m ON g.id = m.group_id
            LEFT JOIN {$wpdb->prefix}bp_groups_groupmeta gm ON g.id = gm.group_id AND gm.meta_key = 'school_type'
            WHERE m.user_id = %d
              AND m.is_confirmed = 1
              AND m.is_banned = 0
              AND gm.meta_value = 'cohort'
        ", $user_id));
        foreach ($cohorts as $cohort) {
            // 2. Get components for this cohort
            $components = $this->get_group_components($cohort->id);
            // 3. Find the business subgroup for this cohort that the student is a member of
            $business = $wpdb->get_row($wpdb->prepare("
                SELECT g.id, g.name, g.slug
                FROM {$wpdb->prefix}bp_groups g
                JOIN {$wpdb->prefix}bp_groups_members m ON g.id = m.group_id
                LEFT JOIN {$wpdb->prefix}bp_groups_groupmeta gm ON g.id = gm.group_id AND gm.meta_key = 'school_type'
                WHERE m.user_id = %d
                  AND m.is_confirmed = 1
                  AND m.is_banned = 0
                  AND gm.meta_value = 'business'
                  AND g.parent_id = %d
                LIMIT 1
            ", $user_id, $cohort->id));
            $business_info = null;
            if ($business) {
                $business_url = home_url('/collections/' . $business->slug . '/');
                $business_info = [
                    'id' => $business->id,
                    'name' => $business->name,
                    'url' => $business_url,
                    // Example business links (customize as needed):
                    'links' => [
                        [ 'label' => 'Business Home', 'url' => $business_url ],
                        [ 'label' => 'Resources & Templates', 'url' => $business_url . 'courses/' ],
                        [ 'label' => 'Check-in', 'url' => $business_url . 'assessment/' ],
                        [ 'label' => 'Reports', 'url' => home_url('/reports/') ],
                    ]
                ];
            }
            $result[] = [
                'cohort' => [
                    'id' => $cohort->id,
                    'name' => $cohort->name,
                    'slug' => $cohort->slug,
                ],
                'components' => $components,
                'business' => $business_info
            ];
        }
        return $result;
    }

    /**
     * Get components for mentor users
     * 
     * @param int $group_id The group ID
     * @return array Array of components
     */
    private function get_components_for_mentor($group_id) {
        $group = groups_get_group($group_id);
        if (empty($group)) {
            return [];
        }
        $base_url = home_url('/collections/' . $group->slug . '/');
        return $this->get_mentor_components($base_url);
    }

    private function get_mentor_components($base_url) {
        return [
            [ 'label' => 'Businesses', 'url' => $base_url . 'businesses/' ],
            [ 'label' => 'Materials', 'url' => $base_url . 'courses/'],
            [ 'label' => 'Community', 'url' => $base_url . 'activity/' ],
            // [ 'label' => 'Chat', 'url' => $base_url . 'messages/' ],
            [ 'label' => 'Students', 'url' => $base_url . 'business-students/' ],
            [ 'label' => 'Business Coaches', 'url' => $base_url . 'mentors/' ],
        ];
    }

    private function is_classroom_only_member() {
        global $wpdb;
        $user_id = get_current_user_id();
        
        // Check if user is a member of any school, program, or cohort
        $schools = $this->get_schools($user_id, $wpdb);
        $programs = $this->get_programs($user_id, $wpdb);
        $cohorts = $this->get_cohorts($user_id, $wpdb);
        
        if (count($schools) > 0 || count($programs) > 0 || count($cohorts) > 0) {
            return false;
        }
        
        // Get all groups the user is a member of
        $user_groups = groups_get_user_groups($user_id);
        
        if (empty($user_groups['groups'])) {
            return false;
        }
        
        // Check if any of the user's groups are classrooms
        $is_classroom_member = false;
        
        foreach ($user_groups['groups'] as $group_id) {
            // Check if this group has collection_type meta set to 'classroom'
            $collection_type = groups_get_groupmeta($group_id, 'collection_type');
            
            if ($collection_type === 'classroom') {
                $is_classroom_member = true;
                break;
            }
        }
        
        // User is only a member of classroom(s), not any school, program, or cohort
        return $is_classroom_member;
    }
}

// Initialize the class
$bzw_collections_manager = new BZW_Collections_Manager();