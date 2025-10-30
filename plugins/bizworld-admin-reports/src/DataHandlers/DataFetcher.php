<?php
declare(strict_types=1);

namespace BizWorld\AdminReports\DataHandlers;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Data Fetcher
 *
 * Handles fetching data from BuddyBoss and LearnDash.
 *
 * @package    BizWorld_Admin_Reports
 * @subpackage BizWorld_Admin_Reports/DataHandlers
 */
class DataFetcher {
    /**
     * Instance of this class
     *
     * @var self|null
     */
    private static ?self $instance = null;

    /**
     * Get class instance | singleton pattern
     *
     * @return self
     */
    public static function get_instance(): self {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Initialize the class
     *
     * @return void
     */
    public function init(): void {
        // Initialize any required functionality
    }

    /**
     * Get all school groups
     *
     * @param string $order_by Field to order by.
     * @param string $order    Order direction (asc or desc).
     * @param int|null $user_id Optional. User ID to filter groups by permissions. Default is current user.
     * @return array School groups.
     */
    public function get_school_groups(string $order_by = 'name', string $order = 'asc', ?int $user_id = null): array {
        global $wpdb;
        
        // Get group IDs first using more efficient SQL
        $group_ids = $this->get_groups_by_collection_type('regular_school', $user_id);
        
        if (empty($group_ids)) {
            return [];
        }
        
        // Convert array to comma-separated list for SQL
        $group_ids_string = implode(',', $group_ids);
        
        // Get full group objects with ordering
        $order_by_sql = sanitize_sql_orderby($order_by . ' ' . strtoupper($order)) ?: 'name ASC';
        
        $groups = $wpdb->get_results(
            "SELECT g.* FROM {$wpdb->prefix}bp_groups g
            WHERE g.id IN ({$group_ids_string})
            ORDER BY {$order_by_sql}
            LIMIT 100"
        );
        
        // Convert to proper group objects
        $group_objects = [];
        foreach ($groups as $group) {
            $group_objects[] = groups_get_group((int) $group->id);
        }
        
        return $group_objects;
    }

    /**
     * Get all program groups
     *
     * @param string $order_by Field to order by.
     * @param string $order    Order direction (asc or desc).
     * @param int|null $user_id Optional. User ID to filter groups by permissions. Default is current user.
     * @return array Program groups.
     */
    public function get_program_groups(string $order_by = 'name', string $order = 'asc', ?int $user_id = null): array {
        global $wpdb;
        
        // Get group IDs first using more efficient SQL
        $group_ids = $this->get_groups_by_collection_type('program', $user_id);
        
        if (empty($group_ids)) {
            return [];
        }
        
        // Convert array to comma-separated list for SQL
        $group_ids_string = implode(',', $group_ids);
        
        // Get full group objects with ordering
        $order_by_sql = sanitize_sql_orderby($order_by . ' ' . strtoupper($order)) ?: 'name ASC';
        
        $groups = $wpdb->get_results(
            "SELECT g.* FROM {$wpdb->prefix}bp_groups g
            WHERE g.id IN ({$group_ids_string})
            ORDER BY {$order_by_sql}
            LIMIT 100"
        );
        
        // Convert to proper group objects
        $group_objects = [];
        foreach ($groups as $group) {
            $group_objects[] = groups_get_group((int) $group->id);
        }
        
        return $group_objects;
    }
    
    /**
     * Get child groups (classrooms) for a given parent group (program)
     *
     * @param int $parent_id Parent group ID.
     * @param string $order_by Field to order by.
     * @param string $order    Order direction (asc or desc).
     * @return array Child groups.
     */
    public function get_child_groups(int $parent_id, string $order_by = 'name', string $order = 'asc'): array {
        global $wpdb;
        
        // Get classroom groups that belong to this program using collection_type and parent_id
        $order_by_sql = sanitize_sql_orderby($order_by . ' ' . strtoupper($order)) ?: 'name ASC';
        
        $groups = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT g.* 
                FROM {$wpdb->prefix}bp_groups g
                INNER JOIN {$wpdb->prefix}bp_groups_groupmeta gm ON g.id = gm.group_id
                INNER JOIN {$wpdb->prefix}bp_groups_groupmeta parent_gm ON g.parent_id = parent_gm.group_id
                WHERE gm.meta_key = 'collection_type'
                  AND gm.meta_value = 'school_classroom'
                  AND parent_gm.meta_key = 'collection_type'
                  AND parent_gm.meta_value = 'program'
                  AND g.parent_id = %d
                ORDER BY {$order_by_sql}
                LIMIT 100",
                $parent_id
            )
        );
        
        // Debug info
        error_log("[BizWorld Debug] Searching for classrooms of program ID: {$parent_id}");
        error_log("[BizWorld Debug] SQL Query: " . $wpdb->last_query);
        error_log("[BizWorld Debug] Found " . count($groups) . " classrooms");
        
        if (empty($groups)) {
            return [];
        }
        
        // Convert to proper group objects
        $group_objects = [];
        foreach ($groups as $group) {
            $group_objects[] = groups_get_group((int) $group->id);
        }
        
        return $group_objects;
    }

    /**
     * Get group members count by profile type
     *
     * @param int $group_id Group ID.
     * @return array Members count by profile type.
     */
    public function get_group_members_by_profile_type(int $group_id): array {
        $result = [];
        $member_ids = $this->get_group_users($group_id);
        
        if (empty($member_ids)) {
            return $result;
        }
        
        // Get profile types
        $profile_types = bp_get_member_types([], 'objects');
        
        foreach ($profile_types as $type_key => $type_obj) {
            $users_with_type = $this->get_users_with_member_type($member_ids, $type_key);
            $result[$type_key] = [
                'name' => $type_obj->labels['singular_name'] ?? $type_key,
                'count' => count($users_with_type),
                'users' => $users_with_type,
            ];
        }
        
        return $result;
    }
    
    /**
     * Get all users in a group including members, moderators, and admins
     *
     * @param int $group_id BuddyBoss group ID
     * @return array Array of user IDs
     */
    public function get_group_users(int $group_id): array {
        $user_ids = [];

        // Get all group members (all roles)
        $all_members = groups_get_group_members([
            'group_id' => $group_id,
            'per_page' => 999,
            'group_role' => ['member', 'mod', 'admin']
        ]);

        if (!empty($all_members['members'])) {
            $user_ids = wp_list_pluck($all_members['members'], 'ID');
        }

        return array_unique(array_map('intval', $user_ids));
    }
    
    /**
     * Get users with specific member type
     *
     * @param array  $user_ids User IDs to check.
     * @param string $type     Member type to check.
     * @return array User IDs with the specified member type.
     */
    private function get_users_with_member_type(array $user_ids, string $type): array {
        if (empty($user_ids)) {
            return [];
        }
        
        $result = [];
        
        foreach ($user_ids as $user_id) {
            $user_member_type = bp_get_member_type($user_id);
            if ($user_member_type === $type) {
                $result[] = $user_id;
            }
        }
        
        return $result;
    }
    
    /**
     * Get user progress for a specific course in LearnDash.
     *
     * @param int $user_id User ID
     * @param int $course_id Course ID
     * @return array Progress data
     */
    public function get_user_course_progress(int $user_id, int $course_id): array {
        if (!function_exists('learndash_user_get_course_progress')) {
            return [];
        }
        
        $progress = learndash_user_get_course_progress($user_id, $course_id);
        return $progress ? $progress : [];
    }
    
    /**
     * Get detailed lesson progress for a group and course
     *
     * @param int $group_id BuddyBoss group ID
     * @param int $course_id LearnDash course ID
     * @return array|WP_Error Lesson progress data or error
     */
    public function get_group_lesson_progress(int $group_id, int $course_id) {
        $current_user_id = get_current_user_id();
        $ld_group_id = $this->get_learndash_group_id($group_id);
        
        if (!$ld_group_id) {
            return new \WP_Error('no_ld_group', 'No LearnDash group associated with this BuddyBoss group.');
        }
        
        // Check if current user can access all users' progress
        $can_access_all = user_can($current_user_id, 'manage_options');
        
        if (!$can_access_all) {
            // Check if user is group admin or mod
            $admin_mods = groups_get_group_members([
                'group_id' => $group_id,
                'group_role' => ['admin', 'mod'],
                'per_page' => 999,
            ]);
            
            if (!empty($admin_mods['members'])) {
                $admin_mod_ids = wp_list_pluck($admin_mods['members'], 'ID');
                $can_access_all = in_array($current_user_id, $admin_mod_ids);
            }
        }
        
        // Get user IDs based on permissions
        if ($can_access_all) {
            $user_ids = $this->get_group_users($group_id);
        } else {
            $user_ids = [$current_user_id];
        }
        
        if (empty($user_ids)) {
            return new \WP_Error('no_users', 'No users found in this group.');
        }
        
        // Get lessons for the course
        $lessons = [];
        
        if (function_exists('learndash_course_get_steps_by_type')) {
            $lessons = learndash_course_get_steps_by_type($course_id, 'lesson');
        }
        
        if (empty($lessons) && function_exists('learndash_get_lesson_list')) {
            $lessons = learndash_get_lesson_list($course_id);
            // Convert to IDs
            if (!empty($lessons)) {
                $lessons = array_map(function($lesson) {
                    return $lesson->ID;
                }, $lessons);
            }
        }
        
        if (empty($lessons)) {
            return new \WP_Error('no_lessons', 'No lessons found for this course.');
        }
        
        // Get lesson titles
        $lesson_titles = [];
        foreach ($lessons as $lesson_id) {
            $lesson_titles[$lesson_id] = get_the_title($lesson_id);
        }
        
        // Build progress data
        $progress_data = [];
        $lesson_headers = [];
        
        // Create headers
        $i = 1;
        foreach ($lessons as $lesson_id) {
            $lesson_headers[] = [
                'lesson_id' => $lesson_id,
                'label' => 'Session-' . $i,
                'lesson_name' => $lesson_titles[$lesson_id] ?? '',
            ];
            $i++;
        }
        
        // Create progress data for each user
        foreach ($user_ids as $user_id) {
            $user_data = get_userdata($user_id);
            $first_name = get_user_meta($user_id, 'first_name', true);
            $last_name = get_user_meta($user_id, 'last_name', true);
            $user_name = trim($first_name . ' ' . $last_name);
            
            if (empty($user_name)) {
                $user_name = $user_data->display_name ?? $user_data->user_login;
            }
            
            $user_row = [
                'user_id' => $user_id,
                'user_name' => $user_name,
                'lessons' => [],
            ];
            
            $completed_count = 0;
            
            foreach ($lessons as $lesson_id) {
                $completed = false;
                $percent = 0;
                
                if (function_exists('learndash_is_lesson_complete')) {
                    $completed = learndash_is_lesson_complete($user_id, $lesson_id, $course_id);
                    $percent = $completed ? 100 : 0;
                }
                
                if ($completed) {
                    $completed_count++;
                }
                
                $user_row['lessons'][] = [
                    'lesson_id' => $lesson_id,
                    'completed' => (bool)$completed,
                    'lesson_name' => $lesson_titles[$lesson_id] ?? '',
                    'percent' => $percent,
                ];
            }
            
            $user_row['percent'] = count($lessons) ? round(($completed_count/count($lessons))*100) : 0;
            $progress_data[] = $user_row;
        }
        
        return [
            'headers' => $lesson_headers,
            'progress' => $progress_data,
            'debug' => [
                'course_id' => $course_id,
                'lessons_found' => count($lessons),
                'lesson_ids' => $lessons,
            ],
        ];
    }
    
    /**
     * Check if a group is a regular school
     *
     * @param int $group_id Group ID to check.
     * @return bool True if group is a regular school, false otherwise.
     */
    private function is_regular_school(int $group_id): bool {
        $collection_type = groups_get_groupmeta($group_id, 'collection_type', true);
        return $collection_type === 'regular_school';
    }

    /**
     * Get BuddyBoss groups filtered by collection_type groupmeta.
     * Returns only groups where user is member/mod/admin unless user is site admin.
     *
     * @param string $collection_type Collection type to filter by (e.g. 'regular_school').
     * @param int|null $user_id User ID to filter by. Default is current user.
     * @return array Array of group IDs.
     */
    public function get_groups_by_collection_type(string $collection_type, ?int $user_id = null): array {
        global $wpdb;
        
        // Get current user if not provided
        if (null === $user_id) {
            $user_id = get_current_user_id();
        }
        
        // If user is site admin, return all groups with matching collection_type
        if (user_can($user_id, 'manage_options')) {
            $query = $wpdb->prepare(
                "SELECT g.id FROM {$wpdb->prefix}bp_groups g
                INNER JOIN {$wpdb->prefix}bp_groups_groupmeta gm ON g.id = gm.group_id
                WHERE gm.meta_key = 'collection_type' AND gm.meta_value = %s",
                $collection_type
            );
            
            $groups = $wpdb->get_results($query);
            return array_map('intval', wp_list_pluck($groups, 'id'));
        }
        
        // For non-admin users, only return groups where they are member/mod/admin
        $query = $wpdb->prepare(
            "SELECT DISTINCT g.id FROM {$wpdb->prefix}bp_groups g
            INNER JOIN {$wpdb->prefix}bp_groups_groupmeta gm ON g.id = gm.group_id
            INNER JOIN {$wpdb->prefix}bp_groups_members m ON g.id = m.group_id
            WHERE gm.meta_key = 'collection_type' 
            AND gm.meta_value = %s
            AND m.user_id = %d
            AND m.is_confirmed = 1
            AND m.is_banned = 0",
            $collection_type,
            $user_id
        );
        
        $groups = $wpdb->get_results($query);
        return array_map('intval', wp_list_pluck($groups, 'id'));
    }

    /**
     * Get total number of school groups
     *
     * @return int Total number of school groups.
     */
    public function get_total_school_groups(): int {
        global $wpdb;
        
        // Get all regular school groups for current user
        $group_ids = $this->get_groups_by_collection_type('regular_school');
        
        return count($group_ids);
    }

    /**
     * Get total number of members in school groups
     *
     * @return int Total number of members in school groups.
     */
    public function get_total_school_members(): int {
        $school_groups = $this->get_school_groups('name', 'asc');
        $total_members = 0;
        
        foreach ($school_groups as $group) {
            $total_members += (int) $group->total_member_count;
        }
        
        return $total_members;
    }
    
    /**
     * Get all school groups with additional data
     *
     * @param string $order_by Field to order by.
     * @param string $order    Order direction (asc or desc).
     * @param int    $limit    Number of groups to return.
     * @return array School groups with additional data.
     */
    public function get_school_groups_with_data(string $order_by = 'name', string $order = 'asc', int $limit = 100): array {
        $groups = $this->get_school_groups($order_by, $order);
        $result = [];
        
        $count = 0;
        foreach ($groups as $group) {
            if ($count >= $limit) {
                break;
            }
            
            $profile_type_data = $this->get_group_members_by_profile_type((int) $group->id);
            
            // Get LearnDash data if available
            $ld_group_id = $this->get_learndash_group_id((int) $group->id);
            $learndash_data = [];
            
            if ($ld_group_id) {
                $learndash_data = [
                    'ld_group_id' => $ld_group_id,
                    'courses' => $this->get_group_courses((int) $group->id),
                ];
            }
            
            $result[] = [
                'id' => (int) $group->id,
                'name' => $group->name,
                'description' => $group->description,
                'total_members' => (int) $group->total_member_count,
                'date_created' => $group->date_created,
                'profile_types' => $profile_type_data,
                'learndash' => $learndash_data,
            ];
            
            $count++;
        }
        
        return $result;
    }
    
    /**
     * Get associated LearnDash group ID for a BuddyBoss group.
     *
     * @param int $buddyboss_group_id BuddyBoss group ID
     * @return int|null LearnDash group ID or null if not found
     */
    public function get_learndash_group_id(int $buddyboss_group_id): ?int {
        // Assuming groupmeta '_sync_group_id' holds the mapping
        $ld_group_id = groups_get_groupmeta($buddyboss_group_id, '_sync_group_id', true);
        return $ld_group_id ? (int)$ld_group_id : null;
    }
    
    /**
     * Get courses assigned to the LearnDash group associated with a BuddyBoss group.
     *
     * @param int $buddyboss_group_id BuddyBoss group ID
     * @return array Array of course IDs
     */
    public function get_group_courses(int $buddyboss_group_id): array {
        $ld_group_id = $this->get_learndash_group_id($buddyboss_group_id);
        if (!$ld_group_id) {
            return [];
        }
        
        $courses = learndash_group_enrolled_courses($ld_group_id);
        return $courses ? $courses : [];
    }
    
    /**
     * Get course completion data for a LearnDash group.
     *
     * @param int $learndash_group_id LearnDash group ID
     * @return array Course completion data by user and course
     */
    public function get_course_completion(int $learndash_group_id): array {
        if (!function_exists('learndash_get_groups_user_ids') || !function_exists('learndash_group_enrolled_courses')) {
            return [];
        }
        
        $user_ids = learndash_get_groups_user_ids($learndash_group_id);
        $course_ids = learndash_group_enrolled_courses($learndash_group_id);
        $data = [];
        
        foreach ($user_ids as $user_id) {
            foreach ($course_ids as $course_id) {
                $completed = learndash_course_completed($user_id, $course_id);
                $data[$user_id][$course_id] = $completed;
            }
        }
        
        return $data;
    }
    
    /**
     * Get classrooms for a school
     *
     * @param int $school_id School ID.
     * @return array Classroom groups.
     */
    public function get_school_classrooms(int $school_id): array {
        global $wpdb;
        
        // Get classroom group IDs with collection_type='school_classroom' and parent_id matching the school_id
        $query = $wpdb->prepare(
            "SELECT g.id FROM {$wpdb->prefix}bp_groups g
            INNER JOIN {$wpdb->prefix}bp_groups_groupmeta gm ON g.id = gm.group_id
            WHERE gm.meta_key = 'collection_type' 
            AND gm.meta_value = %s
            AND g.parent_id = %d",
            'school_classroom',
            $school_id
        );
        
        $groups = $wpdb->get_results($query);
        $group_ids = array_map('intval', wp_list_pluck($groups, 'id'));
        
        if (empty($group_ids)) {
            return [];
        }
        
        // Get full group objects
        $group_objects = [];
        foreach ($group_ids as $group_id) {
            $group_objects[] = groups_get_group($group_id);
        }
        
        return $group_objects;
    }

    /**
     * Get teacher count for a school (users with Educator profile type)
     *
     * @param int $school_id School ID.
     * @return int Teacher count.
     */
    public function get_school_teachers_count(int $school_id): int {
        $profile_types = $this->get_group_members_by_profile_type($school_id);
        
        // Check for the Educator profile type
        if (isset($profile_types['educator'])) {
            return $profile_types['educator']['count'];
        }
        
        return 0;
    }

    /**
     * Get student count for a school (users with student profile type)
     *
     * @param int $school_id School ID.
     * @return int Student count.
     */
    public function get_school_students_count(int $school_id): int {
        $profile_types = $this->get_group_members_by_profile_type($school_id);
        
        // Check for the student profile type
        if (isset($profile_types['student'])) {
            return $profile_types['student']['count'];
        }
        
        return 0;
    }
    
    /**
     * Get average students per classroom for a school
     *
     * @param int $school_id School ID.
     * @return float Average students per classroom.
     */
    public function get_avg_students_per_classroom(int $school_id): float {
        $classrooms = $this->get_school_classrooms($school_id);
        $total_classrooms = count($classrooms);
        
        if ($total_classrooms === 0) {
            return 0;
        }
        
        $total_students = 0;
        foreach ($classrooms as $classroom) {
            $classroom_id = (int) $classroom->id;
            $profile_types = $this->get_group_members_by_profile_type($classroom_id);
            $total_students += isset($profile_types['student']) ? $profile_types['student']['count'] : 0;
        }
        
        return $total_students / $total_classrooms;
    }
    
    /**
     * Get average educators per classroom for a school
     *
     * @param int $school_id School ID.
     * @return float Average educators per classroom.
     */
    public function get_avg_educators_per_classroom(int $school_id): float {
        $classrooms = $this->get_school_classrooms($school_id);
        $total_classrooms = count($classrooms);
        
        if ($total_classrooms === 0) {
            return 0;
        }
        
        $total_educators = 0;
        foreach ($classrooms as $classroom) {
            $classroom_id = (int) $classroom->id;
            $profile_types = $this->get_group_members_by_profile_type($classroom_id);
            $total_educators += isset($profile_types['educator']) ? $profile_types['educator']['count'] : 0;
        }
        
        return $total_educators / $total_classrooms;
    }
}
