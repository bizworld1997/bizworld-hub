<?php
/**
 * MenuData class - Handles all data-related logic for menu building
 */
class MenuData {
    private $user_id;
    private $user_roles;
    private $log_file;
    
    // Collection types constants
    const COLLECTION_TYPES = [
        'REGULAR_SCHOOL' => 'regular_school',
        'COHORT' => 'cohort', 
        'PROGRAM' => 'program',
        'CLASSROOM' => 'classroom'
    ];
    
    // Access levels constants
    const ACCESS_LEVELS = [
        'ADMIN' => 'admin',
        'ORGANIZATIONAL_ADMIN' => 'organizational_admin',
        'MENTOR' => 'mentor',
        'EDUCATOR' => 'educator',
        'SINGLE_CLASSROOM_EDUCATOR' => 'single_classroom_educator',
        'SPECIAL_EDUCATOR' => 'special_educator', // NEW: Multi classroom educator with no schools
        'COHORT_STUDENT' => 'cohort_student',
        'STUDENT' => 'student',
        'GUEST' => 'guest'
    ];
    
    public function __construct($user_id = null, $user_roles = null, $log_file = null) {
        $this->user_id = get_current_user_id();
        $this->user_roles = wp_get_current_user()->roles;
        $this->log_file = $log_file ?: get_template_directory() . '/core/components/testing.log';
    }
    
    /**
     * Log helper method
     */
    private function log($message) {
        $timestamp = date('Y-m-d H:i:s');
        $log_entry = "[{$timestamp}] MenuData: {$message}\n";
        file_put_contents($this->log_file, $log_entry, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Get user access level
     */
    public function get_user_access_level() {
        $this->log("Determining user access level for user {$this->user_id}");
        
        // Admin check
        if (current_user_can('administrator')) {
            return self::ACCESS_LEVELS['ADMIN'];
        }
        
        // Organizational admin check
        if ($this->hasOrganizationalAdminAccess()) {
            return self::ACCESS_LEVELS['ORGANIZATIONAL_ADMIN'];
        }
        
        // Check for single_class_educator role directly
        if (in_array('single_class_educator', $this->user_roles)) {
            $this->log("User has single_class_educator role");
            return self::ACCESS_LEVELS['SINGLE_CLASSROOM_EDUCATOR'];
        }
        
        // Role-based checks
        $role_mappings = [
            'mentor' => self::ACCESS_LEVELS['MENTOR'],
            'educator' => $this->getEducatorAccessLevel(),
            'student' => $this->getStudentAccessLevel()
        ];
        
        foreach ($role_mappings as $role => $access_level) {
            if (in_array($role, $this->user_roles)) {
                return is_callable($access_level) ? $access_level() : $access_level;
            }
        }
        
        return self::ACCESS_LEVELS['GUEST'];
    }
    /**
     * Check if user has organizational admin access
     */
    private function hasOrganizationalAdminAccess() {
        // If user has educator role, they should remain an educator, not organizational admin
        if (in_array('educator', $this->user_roles)) {
            return false;
        }
        
        return current_user_can('organizational_admin') || 
               in_array('organizational_admin', $this->user_roles) || 
               $this->is_organizational_admin();
    }
    
    /**
     * Get educator access level - UPDATED to handle special educator case
     */
    private function getEducatorAccessLevel() {
        global $wpdb;
        $schools = $this->get_schools_data($wpdb);
        $classrooms = $this->get_classrooms_data($wpdb);
        
        $this->log("Educator access check - Schools: " . count($schools) . ", Classrooms: " . count($classrooms));
        
        // If user is a member of a regular school, return basic educator access
        // No schools, single classroom = single classroom educator
        // if (empty($schools) && count($classrooms) === 1) {
        //     return self::ACCESS_LEVELS['SINGLE_CLASSROOM_EDUCATOR'];
        // }

        if ( $this->getUserGroupCount('regular_school') > 0 ) {
            return self::ACCESS_LEVELS['EDUCATOR'];
        }

        // No schools, multiple classrooms = special educator
        if (empty($schools) && count($classrooms) > 1) {
            if (in_array('single_class_educator', (array) wp_get_current_user()->roles, true)) {
                return self::ACCESS_LEVELS['SPECIAL_EDUCATOR'];
            }
        }
        
        // Has schools or other combinations = regular educator
        return self::ACCESS_LEVELS['EDUCATOR'];
    }
    /**
     * Get student access level
     */
    private function getStudentAccessLevel() {
        return $this->is_cohort_student() 
            ? self::ACCESS_LEVELS['COHORT_STUDENT'] 
            : self::ACCESS_LEVELS['STUDENT'];
    }
    
    /**
     * Get all user collections
     */
    public function get_user_collections() {
        global $wpdb;
        
        $collection_methods = [
            'schools' => 'get_schools_data',
            'programs' => 'get_programs_data', 
            'cohorts' => 'get_cohorts_data',
            'classrooms' => 'get_classrooms_data'
        ];
        
        $collections = array_fill_keys(array_keys($collection_methods), []);
        $collections['businesses'] = []; // Add businesses as empty for now
        
        foreach ($collection_methods as $type => $method) {
            $data = $this->$method($wpdb);
            $collections[$type] = $this->formatCollectionData($data);
        }
        
        return $collections;
    }
    
    /**
     * Format collection data into standardized format
     */
    private function formatCollectionData($data) {
        $formatted = [];
        foreach ($data as $item) {
            $formatted[] = [
                'id' => $item->id,
                'name' => $item->name,
                'slug' => $this->get_group_slug($item->id),
                'url' => home_url('/collections/' . $this->get_group_slug($item->id) . '/'),
                'is_mod' => property_exists($item, 'is_mod') ? (bool) $item->is_mod : false,
                'parent_id' => property_exists($item, 'parent_id') ? $item->parent_id : 0
            ];
        }
        return $formatted;
    }
    
    /**
     * Get menu components for user collections
     */
    public function get_user_components() {
        $collections = $this->get_user_collections();
        $components = [];
        
        foreach ($collections as $type => $groups) {
            foreach ($groups as $group) {
                $components[$group['id']] = $this->build_components_for_group($group, $type);
            }
        }
        
        return $components;
    }
    
    /**
     * Build components for a specific group
     */
    private function build_components_for_group($group, $type) {
        $access_level = $this->get_user_access_level();
        $component_builders = [
            'cohorts' => 'get_cohort_components',
            'businesses' => 'get_business_components', 
            'schools' => 'get_school_components',
            'programs' => 'get_program_components',
            'classrooms' => 'get_classroom_components'
        ];
        
        if (!isset($component_builders[$type])) {
            return [];
        }
        
        $method = $component_builders[$type];
        return $this->$method($group, $access_level);
    }
    
    // Component builders - simplified signatures
    private function get_cohort_components($group, $access_level) {
        $base_url = $group['url'];
        
        if ($access_level === self::ACCESS_LEVELS['COHORT_STUDENT']) {
            return $this->getCohortStudentComponents($group);
        }
        
        return $this->getCohortAdminComponents($base_url);
    }
    
    private function getCohortStudentComponents($group) {
        $business_info = $this->get_student_business_info($group['id']);
        
        if ($business_info['url'] !== '#') {
            return $this->getGroupedCohortComponents($group, $business_info);
        }
        
        return $this->getSimpleCohortComponents($group, $business_info);
    }
    
    private function getGroupedCohortComponents($group, $business_info) {
        $parent_group = groups_get_group($group['id']);
        $cohort_url = home_url('/collections/' . $parent_group->slug . '/');
        
        return [
            $business_info['name'] => [
                ['label' => 'Resources & Templates', 'url' => $business_info['url'] . 'courses/'],
                ['label' => 'Feed', 'url' => $business_info['url'] . 'activity/'],
                ['label' => 'Check-in', 'url' => $business_info['url'] . 'business-checkin/'],
                ['label' => 'Business Coaches', 'url' => $business_info['url'] . 'mentors/'],
                ['label' => 'Library', 'url' => $business_info['url'] . 'documentation-course-page/']
            ],
            "My Cohort" => [
                ['label' => 'Materials', 'url' => $cohort_url . 'courses/'],
                ['label' => 'Community', 'url' => $cohort_url . 'activity/'],
                ['label' => 'Library', 'url' => $cohort_url . 'documentation-course-page/']
            ],
            '_business_name' => $business_info['name']
        ];
    }
    
    private function getSimpleCohortComponents($group, $business_info) {
        return [
            ['label' => 'My Business', 'url' => $business_info['url']],
            ['label' => 'Cohort', 'url' => $group['url']],
            ['label' => 'Materials', 'url' => $group['url'] . 'courses/'],
            ['label' => 'Check-in', 'url' => $group['url'] . 'assessment/'],
            ['label' => 'Library', 'url' => $group['url'] . 'documentation-course-page/']
        ];
    }
    
    private function getCohortAdminComponents($base_url) {
        $group = groups_get_group( [ 'group_id' => 1129 ] );
        $community_slug = $group->slug;

        return [
            ['label' => 'Businesses', 'url' => $base_url . 'businesses/'],
            ['label' => 'Materials', 'url' => $base_url . 'courses/'],
            ['label' => 'Community', 'url' => $base_url . 'activity/'],
            ['label' => 'Students', 'url' => $base_url . 'business-students/'],
            ['label' => 'Business Coaches', 'url' => $base_url . 'mentors/'],
            ['label' => 'Coaches Community', 'url' => home_url('collections/' . $community_slug .'/activity/')],
            ['label' => 'Library', 'url' => $base_url . 'documentation-course-page/'],
            ['label' => 'Support', 'url' => '/fluent-support/'],
        ];
    }
    
    private function get_business_components($group, $access_level) {
        $parent_group = groups_get_group($group['parent_id']);
        $cohort_url = home_url('/collections/' . $parent_group->slug . '/');
        
        return [
            "My Business" => [
                ['label' => 'Resources & Templates', 'url' => $group['url'] . 'courses/'],
                ['label' => 'Feed', 'url' => $group['url'] . 'activity/'],
                ['label' => 'Check-in', 'url' => $group['url'] . 'business-checkin/'],
                ['label' => 'Business Coaches', 'url' => $group['url'] . 'mentors/'],
                ['label' => 'Library', 'url' => $group['url'] . 'documentation-course-page/']
            ],
            "My Cohort" => [
                ['label' => 'Materials', 'url' => $cohort_url . 'courses/'],
                ['label' => 'Community', 'url' => $cohort_url . 'activity/'],
                ['label' => 'Library', 'url' => $cohort_url . 'documentation-course-page/']
            ]
        ];
    }
    
    private function get_school_components($group, $access_level) {
        if ($access_level === self::ACCESS_LEVELS['STUDENT']) {
            return $this->getStudentSchoolComponents($group);
        }
        
        return $this->getAdminSchoolComponents($group, $access_level);
    }
    
    private function getStudentSchoolComponents($group) {
        // Find the classroom group that has this school as parent and collection_type = 'school_classroom'
        $classroom_group = $this->findClassroomUnderSchool($group['id']);
        
        // Use classroom group if found, otherwise fallback to school group
        $target_group = $classroom_group ? $classroom_group : $group;
        
        return [
            ['label' => 'Classroom', 'url' => $target_group['url'] . 'courses/'],
            ['label' => 'Reports', 'url' => $target_group['url'] . 'reports/'],
            ['label' => 'Library', 'url' => home_url('/documentation-course-page/')]
        ];
    }
    
    private function findClassroomUnderSchool($school_group_id) {
        $classrooms = groups_get_groups([
            'meta_query' => [
                [
                    'key' => 'collection_type',
                    'value' => 'school_classroom',
                    'compare' => '='
                ]
            ],
            'per_page' => -1,
            'show_hidden' => true,
            'user_id' => $this->user_id
        ]);
        
        if (!empty($classrooms['groups'])) {
            $classroom = $classrooms['groups'][0]; // Get first classroom user is member of
            
            return [
                'id' => $classroom->id,
                'slug' => $classroom->slug,
                'name' => $classroom->name,
                'url' => bp_get_group_permalink($classroom)
            ];
        }
        
        return null;
    }
    
private function getAdminSchoolComponents($group, $access_level) {
    $edu_group = groups_get_group(['group_id' => 1722]);
    $edu_community_slug = $edu_group->slug . '/activity/';

    $components = [];

    // Dashboard link only for administrators
    if ( current_user_can('administrator') ) {
        $components[] = ['label' => 'Dashboard', 'url' => home_url('/dashboard/')];
    }

    // Common links
    $components[] = ['label' => 'Community', 'url' => home_url('collections/' . $edu_community_slug)];
    $components[] = ['label' => 'Classrooms', 'url' => $group['url']];

    // Get user roles
    $user = wp_get_current_user();
    $roles = (array) $user->roles;

    // Add Educators only for Admins or Organizational Administrators
    if ( in_array('organizational_admin', $roles, true) ) {
        $components[] = ['label' => 'Educators', 'url' => $group['url'] . 'educators/'];
        $components[] = ['label' => 'Students', 'url' => $group['url'] . 'students/'];
    }

    $components[] = ['label' => 'Library', 'url' => home_url('/documentation-course-page/')];
    $components[] = ['label' => 'Support', 'url' => '/fluent-support/'];

    return $components;
}


    
    private function get_program_components($group, $access_level) {
        return [
            ['label' => 'Feed', 'url' => $group['url'] . 'activity/'],
            ['label' => 'Classrooms', 'url' => $group['url']],
            ['label' => 'Educators', 'url' => $group['url'] . 'educators/'],
            ['label' => 'Students', 'url' => $group['url'] . 'students/'],
            ['label' => 'Library', 'url' => home_url('/documentation-course-page/')]
        ];
    }
    
    /**
     * Get classroom components - UPDATED to handle special educator case
     */
private function get_classroom_components($group, $access_level) {
    if ($access_level === self::ACCESS_LEVELS['STUDENT']) {
        return [
            ['label' => 'Classroom', 'url' => $group['url'] . 'courses/'],
            ['label' => 'Reports', 'url' => $group['url'] . 'reports/'],
            ['label' => 'Library', 'url' => home_url('/documentation-course-page/')]
        ];
    }
    
    if ($access_level === self::ACCESS_LEVELS['SINGLE_CLASSROOM_EDUCATOR']) {
        return $this->getSpecialEducatorClassroomComponents($group);
    }
    
    $edu_group = groups_get_group( [ 'group_id' => 1722 ] );
    $edu_community_slug =   'collections/' . $edu_group->slug . '/activity/';

    // Default classroom components for educators
    return [
        ['label' => 'Community', 'url' => home_url($edu_community_slug)],
        ['label' => 'Classroom', 'url' => $group['url'] . 'courses/'],
        ['label' => 'Assessments', 'url' => $group['url'] . 'assessment/'],
        ['label' => 'Students', 'url' => $group['url'] . 'students/'],
        ['label' => 'Assignments', 'url' => $group['url'] . 'assignments/'],
        ['label' => 'Reports', 'url' => $group['url'] . 'reports/'],
        ['label' => 'Library', 'url' => home_url('/documentation-course-page/')],
        ['label' => 'Support', 'url' => '/fluent-support/'],
    ];
}
    private function getSpecialEducatorClassroomComponents($group) {
        $parent_group = groups_get_group(['group_id' => $group['id']]);
        $parent_url = '#';
        
        if (!empty($parent_group->parent_id)) {
            $parent = groups_get_group(['group_id' => $parent_group->parent_id]);
            if (!empty($parent->slug)) {
                $parent_url = home_url('/collections/' . $parent->slug . '/');
            }
        }
        
        return [
            ['label' => 'Classrooms', 'url' => $parent_url],
            // ['label' => 'Program', 'url' => $group['url'] . 'courses/'],
            // ['label' => 'Assessments', 'url' => $group['url'] . 'assessment/'],
            // ['label' => 'Students', 'url' => $group['url'] . 'students/'],
            // ['label' => 'Assignments', 'url' => $group['url'] . 'assignments/'],
            // ['label' => 'Reports', 'url' => $group['url'] . 'reports/'],
            ['label' => 'Library', 'url' => home_url('/documentation-course-page/')],
            ['label' => 'Support', 'url' => '/fluent-support/'],
        ];
        }
    /**
     * Determine UI mode based on collections - UPDATED for special educator
     */
    public function determine_ui_mode() {
        $collections = $this->get_user_collections();
        $total_groups = array_sum(array_map('count', $collections));
        $access_level = $this->get_user_access_level();
        
        return [
            'single_group' => $total_groups === 1,
            'total_groups' => $total_groups,
            'is_admin' => current_user_can('administrator'),
            'is_organizational_admin' => $access_level === self::ACCESS_LEVELS['ORGANIZATIONAL_ADMIN'],
            'is_special_educator' => $access_level === self::ACCESS_LEVELS['SPECIAL_EDUCATOR'],
            'is_single_class_educator' => $access_level === self::ACCESS_LEVELS['SINGLE_CLASSROOM_EDUCATOR'], // NEW flag for single class educators
            'primary_group' => $this->get_primary_group($collections),
            'classroom_count' => count($collections['classrooms'])
        ];
    }
    
    /**
     * Get primary group from collections
     */
    private function get_primary_group($collections) {
        $priority_order = ['schools', 'cohorts', 'programs', 'businesses', 'classrooms'];
        
        foreach ($priority_order as $type) {
            if (!empty($collections[$type])) {
                return $collections[$type][0];
            }
        }
        
        return null;
    }
    
    /**
     * Check if user is organizational admin
     */
    private function is_organizational_admin() {
        return $this->getUserGroupCount('regular_school', true) > 0;
    }
    
    /**
     * Check if user is a cohort student
     */
    private function is_cohort_student() {
        return $this->getUserGroupCount('cohort') > 0;
    }
    
    /**
     * Get count of user groups by type
     */
    private function getUserGroupCount($collection_type, $is_mod = false) {
        global $wpdb;
        
        $mod_condition = $is_mod ? 'AND m.is_mod = 1' : '';
        
        $sql = $wpdb->prepare("
            SELECT COUNT(DISTINCT g.id) as group_count
            FROM {$wpdb->prefix}bp_groups g
            LEFT JOIN {$wpdb->prefix}bp_groups_members m ON g.id = m.group_id AND m.user_id = %d
            LEFT JOIN {$wpdb->prefix}bp_groups_groupmeta gm ON g.id = gm.group_id 
            WHERE (
                (gm.meta_key = 'collection_type' AND gm.meta_value = %s) OR
                (gm.meta_key = 'school_type' AND gm.meta_value = %s) OR
                g.id IN (
                    SELECT child.id FROM {$wpdb->prefix}bp_groups child
                    LEFT JOIN {$wpdb->prefix}bp_groups_groupmeta parent_gm ON child.parent_id = parent_gm.group_id
                    WHERE (parent_gm.meta_key = 'collection_type' AND parent_gm.meta_value = %s) OR
                          (parent_gm.meta_key = 'school_type' AND parent_gm.meta_value = %s)
                )
            )
            AND m.user_id IS NOT NULL 
            AND m.is_confirmed = 1 
            AND m.is_banned = 0
            {$mod_condition}
        ", $this->user_id, $collection_type, $collection_type, $collection_type, $collection_type);
        
        return (int) $wpdb->get_var($sql);
    }
    
    // Keep existing database methods as they are working
    private function get_group_slug($group_id) {
        $group_obj = function_exists('groups_get_group') ? groups_get_group($group_id) : null;
        return ($group_obj && !empty($group_obj->slug)) ? $group_obj->slug : 'group-' . $group_id;
    }
    
    private function get_schools_data($wpdb) {
        $sql = $wpdb->prepare("
            SELECT DISTINCT g.id, g.name, m.is_mod
            FROM {$wpdb->prefix}bp_groups g
            INNER JOIN {$wpdb->prefix}bp_groups_groupmeta gm ON g.id = gm.group_id AND (
                (gm.meta_key = 'school_type' AND gm.meta_value = 'regular_school') OR
                (gm.meta_key = 'collection_type' AND gm.meta_value = 'regular_school')
            )
            LEFT JOIN {$wpdb->prefix}bp_groups_members m ON g.id = m.group_id AND m.user_id = %d
            WHERE g.id NOT IN (
                SELECT object_id FROM {$wpdb->prefix}term_relationships tr
                JOIN {$wpdb->prefix}term_taxonomy tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
                JOIN {$wpdb->prefix}terms t ON tt.term_id = t.term_id
                WHERE tt.taxonomy = 'bp_group_type' AND t.slug = 'community'
            )
            AND (
                (m.user_id IS NOT NULL AND m.is_confirmed = 1 AND m.is_banned = 0)
                OR g.status = 'public'
                OR %d IN (
                    SELECT user_id FROM {$wpdb->usermeta} 
                    WHERE meta_key = '{$wpdb->prefix}capabilities' 
                    AND meta_value LIKE '%%administrator%%'
                )
            )
        ", $this->user_id, $this->user_id);
        
        return $wpdb->get_results($sql);
    }
    
    private function get_programs_data($wpdb) {
        if (!current_user_can('manage_options') && !current_user_can('administrator')) {
            return [];
        }
        
        // For administrators, show all programs without requiring membership
        if (current_user_can('administrator')) {
            $sql = "
                SELECT DISTINCT g.id, g.name
                FROM {$wpdb->prefix}bp_groups g
                INNER JOIN {$wpdb->prefix}bp_groups_groupmeta gm ON g.id = gm.group_id AND (
                    (gm.meta_key = 'school_type' AND gm.meta_value = 'program') OR
                    (gm.meta_key = 'collection_type' AND gm.meta_value = 'program')
                )
                WHERE g.id NOT IN (
                    SELECT object_id FROM {$wpdb->prefix}term_relationships tr
                    JOIN {$wpdb->prefix}term_taxonomy tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
                    JOIN {$wpdb->prefix}terms t ON tt.term_id = t.term_id
                    WHERE tt.taxonomy = 'bp_group_type' AND t.slug = 'community'
                )
                ORDER BY g.name ASC
            ";
            
            return $wpdb->get_results($sql);
        } 
        // For non-admins with manage_options, only show programs they're a member of
        else {
            $sql = $wpdb->prepare("
                SELECT DISTINCT g.id, g.name
                FROM {$wpdb->prefix}bp_groups g
                INNER JOIN {$wpdb->prefix}bp_groups_groupmeta gm ON g.id = gm.group_id AND (
                    (gm.meta_key = 'school_type' AND gm.meta_value = 'program') OR
                    (gm.meta_key = 'collection_type' AND gm.meta_value = 'program')
                )
                INNER JOIN {$wpdb->prefix}bp_groups_members m ON g.id = m.group_id AND m.user_id = %d
                WHERE g.id NOT IN (
                    SELECT object_id FROM {$wpdb->prefix}term_relationships tr
                    JOIN {$wpdb->prefix}term_taxonomy tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
                    JOIN {$wpdb->prefix}terms t ON tt.term_id = t.term_id
                    WHERE tt.taxonomy = 'bp_group_type' AND t.slug = 'community'
                )
                AND m.is_confirmed = 1 AND m.is_banned = 0
            ", $this->user_id);
            
            return $wpdb->get_results($sql);
        }
    }
    
    private function get_cohorts_data($wpdb) {
        $sql = $wpdb->prepare("
            SELECT DISTINCT g.id, g.name
            FROM {$wpdb->prefix}bp_groups g
            LEFT JOIN {$wpdb->prefix}bp_groups_members m ON g.id = m.group_id AND m.user_id = %d
            WHERE g.id IN (
                SELECT group_id FROM {$wpdb->prefix}bp_groups_groupmeta
                WHERE (meta_key = 'collection_type' AND meta_value = 'cohort')
                   OR (meta_key = 'school_type' AND meta_value = 'cohort')
            )
            AND (
                (m.user_id IS NOT NULL AND m.is_confirmed = 1 AND m.is_banned = 0)
                OR g.status = 'public'
                OR %d IN (
                    SELECT user_id FROM {$wpdb->usermeta} 
                    WHERE meta_key = '{$wpdb->prefix}capabilities' 
                    AND meta_value LIKE '%%administrator%%'
                )
            )
        ", $this->user_id, $this->user_id);
        
        return $wpdb->get_results($sql);
    }
    
    private function get_classrooms_data($wpdb) {
        $sql = $wpdb->prepare("
            SELECT DISTINCT g.id, g.name
            FROM {$wpdb->prefix}bp_groups g
            INNER JOIN {$wpdb->prefix}bp_groups_groupmeta gm ON g.id = gm.group_id AND (
                gm.meta_key = 'collection_type' AND gm.meta_value = 'school_classroom'
            )
            INNER JOIN {$wpdb->prefix}bp_groups_members m ON g.id = m.group_id AND m.user_id = %d
            WHERE m.is_confirmed = 1 AND m.is_banned = 0
        ", $this->user_id);
        
        return $wpdb->get_results($sql);
    }
    
    private function get_student_business_info($cohort_id) {
        global $wpdb;
        
        $business = $wpdb->get_row($wpdb->prepare("
            SELECT g.slug, g.name 
            FROM {$wpdb->prefix}bp_groups g
            INNER JOIN {$wpdb->prefix}bp_groups_members m ON g.id = m.group_id
            WHERE g.parent_id = %d AND m.user_id = %d AND m.is_confirmed = 1
            LIMIT 1
        ", $cohort_id, $this->user_id));
        
        if ($business) {
            return [
                'url' => home_url('/collections/' . $business->slug . '/'),
                'name' => $business->name
            ];
        }
        
        return ['url' => '#', 'name' => 'My Business'];
    }
}
