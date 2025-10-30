<?php
declare(strict_types=1);

namespace BizWorld\AdminReports\Core;

if (!defined('ABSPATH')) {
    exit;
}

use BizWorld\AdminReports\DataHandlers\DataFetcher;
use BizWorld\AdminReports\DataHandlers\DataFormatter;
use BizWorld\AdminReports\Groups\SchoolGroupReporter;
use BizWorld\AdminReports\Groups\ProgramGroupReporter;

/**
 * Ajax Handler
 *
 * Handles all AJAX requests for the plugin.
 *
 * @package    BizWorld_Admin_Reports
 * @subpackage BizWorld_Admin_Reports/Core
 */
class AjaxHandler {
    /**
     * Instance of this class
     *
     * @var self|null
     */
    private static ?self $instance = null;

    /**
     * Data Fetcher instance
     *
     * @var DataFetcher
     */
    private DataFetcher $data_fetcher;

    /**
     * Data Formatter instance
     *
     * @var DataFormatter
     */
    private DataFormatter $data_formatter;

    /**
     * School Group Reporter instance
     *
     * @var SchoolGroupReporter
     */
    private SchoolGroupReporter $school_reporter;

    /**
     * Program Group Reporter instance
     *
     * @var ProgramGroupReporter
     */
    private ProgramGroupReporter $program_reporter;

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
        $this->data_fetcher = DataFetcher::get_instance();
        $this->data_formatter = DataFormatter::get_instance();
        $this->school_reporter = SchoolGroupReporter::get_instance();
        $this->program_reporter = ProgramGroupReporter::get_instance();
        
        // Register AJAX actions for schools
        add_action('wp_ajax_get_school_groups_data', [$this, 'get_school_groups_data']);
        add_action('wp_ajax_nopriv_get_school_groups_data', [$this, 'ajax_not_authorized']);
        
        add_action('wp_ajax_get_school_profile_types', [$this, 'get_school_profile_types']);
        add_action('wp_ajax_nopriv_get_school_profile_types', [$this, 'ajax_not_authorized']);
        
        // Register AJAX actions for programs
        add_action('wp_ajax_get_program_groups_data', [$this, 'get_program_groups_data']);
        add_action('wp_ajax_nopriv_get_program_groups_data', [$this, 'ajax_not_authorized']);
        
        add_action('wp_ajax_get_program_classrooms_data', [$this, 'get_program_classrooms_data']);
        add_action('wp_ajax_nopriv_get_program_classrooms_data', [$this, 'ajax_not_authorized']);
        
        add_action('wp_ajax_get_single_program_stats', [$this, 'get_single_program_stats']);
        add_action('wp_ajax_nopriv_get_single_program_stats', [$this, 'ajax_not_authorized']);
        
        add_action('wp_ajax_get_program_profile_types', [$this, 'get_program_profile_types']);
        add_action('wp_ajax_nopriv_get_program_profile_types', [$this, 'ajax_not_authorized']);
        
        // New endpoints for LearnDash integration
        add_action('wp_ajax_get_school_lesson_progress', [$this, 'get_school_lesson_progress']);
        add_action('wp_ajax_nopriv_get_school_lesson_progress', [$this, 'ajax_not_authorized']);
        
        add_action('wp_ajax_get_school_course_list', [$this, 'get_school_course_list']);
        add_action('wp_ajax_nopriv_get_school_course_list', [$this, 'ajax_not_authorized']);
    }

    /**
     * Get school groups data
     *
     * @return void
     */
    public function get_school_groups_data(): void {
        try{
            // Check nonce
            if (!check_ajax_referer('bizworld_admin_reports_nonce', 'nonce', false)) {
                wp_send_json_error(['message' => 'Invalid security token.']);
            }

            // Get parameters
            $order_by = sanitize_text_field($_POST['orderBy'] ?? 'name');
            $order = sanitize_text_field($_POST['order'] ?? 'asc');
            
            // Debug logging
            error_log('[BizWorld Debug] get_school_groups_data called with orderBy: ' . $order_by . ', order: ' . $order);
            
            // Get all school groups
            $schools = $this->school_reporter->get_school_groups($order_by, $order);
            error_log('[BizWorld Debug] Found ' . count($schools) . ' schools from get_school_groups');
            
            // Get detailed data for each school
            $detailed_schools = [];
            foreach ($schools as $school) {
                $school_report = $this->school_reporter->get_school_report((int) $school->id);
                if ($school_report) {
                    $detailed_schools[] = $school_report;
                }
            }
            
            error_log('[BizWorld Debug] Generated ' . count($detailed_schools) . ' detailed school reports');
            
            // Get stats
            $stats = $this->school_reporter->get_school_stats();
            error_log('[BizWorld Debug] Stats total_schools: ' . ($stats['total_schools'] ?? 'not set'));
            
            // Send response with all data
            wp_send_json_success([
                'schools' => $detailed_schools,
                'stats' => $stats,
                'timestamp' => current_time('mysql')
            ]);
        } catch (\Exception $e) {
            error_log('[BizWorld Debug] Exception in get_school_groups_data: ' . $e->getMessage());
            wp_send_json_error([
                'message' => $e->getMessage(),
                'code' => $e->getCode(),
            ]);
        } catch (\Throwable $e) {
            error_log('[BizWorld Debug] Throwable in get_school_groups_data: ' . $e->getMessage());
            wp_send_json_error([
                'message' => 'An unexpected error occurred.' . $e->getMessage(),
                'code' => $e->getCode(),
            ]);
        }
    }

    /**
     * Get school profile types
     *
     * @return void
     */
    public function get_school_profile_types(): void {
        // Check nonce
        if (!check_ajax_referer('bizworld_admin_reports_nonce', 'nonce', false)) {
            wp_send_json_error(['message' => 'Invalid security token.']);
        }

        // Get parameters
        $school_id = intval($_POST['schoolId'] ?? 0);
        
        if (!$school_id) {
            wp_send_json_error(['message' => 'Invalid school ID.']);
        }
        
        // Get data
        $profile_types = $this->school_reporter->get_school_profile_types($school_id);
        
        // Send response
        wp_send_json_success([
            'profileTypes' => $profile_types,
        ]);
    }

    /**
     * AJAX not authorized
     *
     * @return void
     */
    public function ajax_not_authorized(): void {
        wp_send_json_error(['message' => 'You are not authorized to perform this action.']);
    }
    
    /**
     * Get school lesson progress
     *
     * @return void
     */
    public function get_school_lesson_progress(): void {
        // Check nonce
        if (!check_ajax_referer('bizworld_admin_reports_nonce', 'nonce', false)) {
            wp_send_json_error(['message' => 'Invalid security token.']);
        }

        // Get parameters
        $school_id = intval($_POST['schoolId'] ?? 0);
        $course_id = intval($_POST['courseId'] ?? 0);
        
        if (!$school_id || !$course_id) {
            wp_send_json_error(['message' => 'Invalid school or course ID.']);
        }
        
        // Get data
        $progress_data = $this->data_fetcher->get_group_lesson_progress($school_id, $course_id);
        
        if (is_wp_error($progress_data)) {
            wp_send_json_error([
                'message' => $progress_data->get_error_message(),
                'code' => $progress_data->get_error_code(),
            ]);
        }
        
        // Send response
        wp_send_json_success([
            'progress' => $progress_data,
        ]);
    }
    
    /**
     * Get school course list
     *
     * @return void
     */
    public function get_school_course_list(): void {
        // Check nonce
        if (!check_ajax_referer('bizworld_admin_reports_nonce', 'nonce', false)) {
            wp_send_json_error(['message' => 'Invalid security token.']);
        }

        // Get parameters
        $school_id = intval($_POST['schoolId'] ?? 0);
        
        if (!$school_id) {
            wp_send_json_error(['message' => 'Invalid school ID.']);
        }
        
        // Get data
        $course_ids = $this->data_fetcher->get_group_courses($school_id);
        
        $courses = [];
        foreach ($course_ids as $course_id) {
            $courses[] = [
                'id' => $course_id,
                'title' => get_the_title($course_id),
                'permalink' => get_permalink($course_id),
            ];
        }
        
        // Send response
        wp_send_json_success([
            'courses' => $courses,
        ]);
    }

    /**
     * Get program groups data
     *
     * @return void
     */
    public function get_program_groups_data(): void {
        try {
            // Check nonce
            if (!check_ajax_referer('bizworld_admin_reports_nonce', 'nonce', false)) {
                wp_send_json_error(['message' => 'Invalid security token.']);
            }

            // Get parameters
            $order_by = sanitize_text_field($_POST['orderBy'] ?? 'name');
            $order = sanitize_text_field($_POST['order'] ?? 'asc');
            
            // Debug logging
            error_log('[BizWorld Debug] get_program_groups_data called with orderBy: ' . $order_by . ', order: ' . $order);
            
            // Get all program groups
            $programs = $this->program_reporter->get_program_groups($order_by, $order);
            error_log('[BizWorld Debug] Found ' . count($programs) . ' programs from get_program_groups');
            
            // Get stats
            $stats = $this->program_reporter->get_program_stats();
            error_log('[BizWorld Debug] Program Stats total_programs: ' . ($stats['total_programs'] ?? 'not set'));
            
            // Convert programs to simple array for dropdown
            $program_list = [];
            foreach ($programs as $program) {
                $program_list[] = [
                    'id' => $program->id,
                    'name' => $program->name,
                    'description' => $program->description
                ];
            }
            
            // Send response with all data
            wp_send_json_success([
                'programs' => $program_list,
                'stats' => $stats,
                'timestamp' => current_time('mysql'),
                'debug' => [
                    'programs_count' => count($programs),
                    'order_by' => $order_by,
                    'order' => $order
                ]
            ]);
        } catch (\Exception $e) {
            error_log('[BizWorld Debug] Exception in get_program_groups_data: ' . $e->getMessage());
            wp_send_json_error([
                'message' => $e->getMessage(),
                'code' => $e->getCode(),
            ]);
        } catch (\Throwable $e) {
            error_log('[BizWorld Debug] Throwable in get_program_groups_data: ' . $e->getMessage());
            wp_send_json_error([
                'message' => 'An unexpected error occurred.' . $e->getMessage(),
                'code' => $e->getCode(),
            ]);
        }
    }

    /**
     * Get program classrooms data
     *
     * @return void
     */
    public function get_program_classrooms_data(): void {
        try {
            // Check nonce
            if (!check_ajax_referer('bizworld_admin_reports_nonce', 'nonce', false)) {
                wp_send_json_error(['message' => 'Invalid security token.']);
            }

            // Get parameters
            $program_id = intval($_POST['programId'] ?? 0);
            
            if (!$program_id) {
                wp_send_json_error(['message' => 'Invalid program ID.']);
            }
            
            // Debug logging
            error_log('[BizWorld Debug] get_program_classrooms_data called for program ID: ' . $program_id);
            
            // Get program object
            $program = groups_get_group($program_id);
            if (!$program) {
                error_log('[BizWorld Debug] Program not found with ID: ' . $program_id);
                wp_send_json_error(['message' => 'Program not found.']);
            }
            
            error_log('[BizWorld Debug] Program found: ' . $program->name);
            
            // Get group meta
            $all_meta = groups_get_groupmeta($program_id);
            error_log('[BizWorld Debug] Program meta keys: ' . print_r(array_keys($all_meta), true));
            
            // Get program report
            $program_report = $this->program_reporter->get_program_report($program_id);
            
            if (!$program_report) {
                error_log('[BizWorld Debug] Program report not found for ID: ' . $program_id);
                wp_send_json_error(['message' => 'Program report not found.']);
            }
            
            // Log classroom count
            $classroom_count = count($program_report['classrooms'] ?? []);
            error_log('[BizWorld Debug] Found ' . $classroom_count . ' classrooms for program ID: ' . $program_id);
            
            if ($classroom_count === 0) {
                // Check directly with DataFetcher
                $classrooms = $this->data_fetcher->get_child_groups($program_id);
                error_log('[BizWorld Debug] Direct DataFetcher call found ' . count($classrooms) . ' classrooms');
                
                // Get classrooms directly from database
                global $wpdb;
                $direct_classrooms = $wpdb->get_results($wpdb->prepare(
                    "SELECT g.* FROM {$wpdb->prefix}bp_groups g
                    JOIN {$wpdb->prefix}bp_groups_groupmeta gm ON g.id = gm.group_id
                    WHERE (gm.meta_key = 'parent_id' OR gm.meta_key = 'parent_group_id') 
                    AND gm.meta_value = %d",
                    $program_id
                ));
                error_log('[BizWorld Debug] Direct DB query found ' . count($direct_classrooms) . ' classrooms');
            }
            
            // Get single program stats
            $single_program_stats = $this->program_reporter->get_single_program_stats($program_id);
            
            // Enhanced classroom data with educator information
            if (!empty($program_report['classrooms'])) {
                foreach ($program_report['classrooms'] as $key => $classroom) {
                    // Get classroom members by profile type
                    $members_by_type = $this->data_fetcher->get_group_members_by_profile_type($classroom['id']);
                    
                    // Store all profile types for debugging
                    $program_report['classrooms'][$key]['profile_types'] = $members_by_type;
                    
                    // Get educator members specifically
                    $educators = [];
                    
                    // Get all moderators and admins of the classroom - they are considered educators regardless of profile type
                    $admin_mods = groups_get_group_members([
                        'group_id' => $classroom['id'],
                        'group_role' => ['admin', 'mod'],
                        'per_page' => 999
                    ]);
                    
                    if (!empty($admin_mods['members'])) {
                        foreach ($admin_mods['members'] as $member) {
                            $user_id = $member->ID;
                            $user = get_userdata($user_id);
                            if ($user) {
                                $educators[] = [
                                    'id' => $user_id,
                                    'name' => $user->display_name,
                                    'email' => $user->user_email,
                                    'profile_url' => bp_core_get_user_domain($user_id),
                                    'role' => $member->is_admin ? 'admin' : 'moderator'
                                ];
                            }
                        }
                    }
                    
                    // Also check for members with educator profile type
                    if (isset($members_by_type['educator'])) {
                        foreach ($members_by_type['educator']['users'] as $user_id) {
                            // Skip if already added as admin/mod
                            $already_added = false;
                            foreach ($educators as $existing) {
                                if ($existing['id'] == $user_id) {
                                    $already_added = true;
                                    break;
                                }
                            }
                            
                            if (!$already_added) {
                                $user = get_userdata($user_id);
                                if ($user) {
                                    $educators[] = [
                                        'id' => $user_id,
                                        'name' => $user->display_name,
                                        'email' => $user->user_email,
                                        'profile_url' => bp_core_get_user_domain($user_id),
                                        'role' => 'member'
                                    ];
                                }
                            }
                        }
                    }
                    
                    // Also check for teacher type as it might be used instead of educator
                    if (isset($members_by_type['teacher'])) {
                        foreach ($members_by_type['teacher']['users'] as $user_id) {
                            // Skip if already added as admin/mod or educator
                            $already_added = false;
                            foreach ($educators as $existing) {
                                if ($existing['id'] == $user_id) {
                                    $already_added = true;
                                    break;
                                }
                            }
                            
                            if (!$already_added) {
                                $user = get_userdata($user_id);
                                if ($user) {
                                    $educators[] = [
                                        'id' => $user_id,
                                        'name' => $user->display_name,
                                        'email' => $user->user_email,
                                        'profile_url' => bp_core_get_user_domain($user_id),
                                        'role' => 'member'
                                    ];
                                }
                            }
                        }
                    }
                    
                    // Add educators to classroom data
                    $program_report['classrooms'][$key]['educators'] = $educators;
                    $program_report['classrooms'][$key]['educator_count'] = count($educators);
                    
                    // Update teacher_count to include all educators (admins, mods, and users with educator/teacher profile)
                    $program_report['classrooms'][$key]['teacher_count'] = count($educators);
                }
            }
            
            // Get all program profile types for debugging
            $program_profile_types = $this->data_fetcher->get_group_members_by_profile_type($program_id);
            
            // Send response
            wp_send_json_success([
                'program' => $program_report,
                'classrooms' => $program_report['classrooms'],
                'stats' => $single_program_stats,
                'timestamp' => current_time('mysql')
            ]);
        } catch (\Exception $e) {
            error_log('[BizWorld Debug] Exception in get_program_classrooms_data: ' . $e->getMessage());
            wp_send_json_error([
                'message' => $e->getMessage(),
                'code' => $e->getCode(),
            ]);
        } catch (\Throwable $e) {
            error_log('[BizWorld Debug] Throwable in get_program_classrooms_data: ' . $e->getMessage());
            wp_send_json_error([
                'message' => 'An unexpected error occurred.' . $e->getMessage(),
                'code' => $e->getCode(),
            ]);
        }
    }

    /**
     * Get single program stats
     *
     * @return void
     */
    public function get_single_program_stats(): void {
        try {
            // Check nonce
            if (!check_ajax_referer('bizworld_admin_reports_nonce', 'nonce', false)) {
                wp_send_json_error(['message' => 'Invalid security token.']);
            }

            // Get parameters
            $program_id = intval($_POST['programId'] ?? 0);
            
            if (!$program_id) {
                wp_send_json_error(['message' => 'Invalid program ID.']);
            }
            
            // Get single program stats
            $stats = $this->program_reporter->get_single_program_stats($program_id);
            
            // Send response
            wp_send_json_success([
                'stats' => $stats,
                'timestamp' => current_time('mysql')
            ]);
        } catch (\Exception $e) {
            wp_send_json_error([
                'message' => $e->getMessage(),
                'code' => $e->getCode(),
            ]);
        }
    }

    /**
     * Get program profile types
     *
     * @return void
     */
    public function get_program_profile_types(): void {
        // Check nonce
        if (!check_ajax_referer('bizworld_admin_reports_nonce', 'nonce', false)) {
            wp_send_json_error(['message' => 'Invalid security token.']);
        }

        // Get parameters
        $program_id = intval($_POST['programId'] ?? 0);
        
        if (!$program_id) {
            wp_send_json_error(['message' => 'Invalid program ID.']);
        }
        
        // Get data
        $profile_types = $this->program_reporter->get_program_profile_types($program_id);
        
        // Send response
        wp_send_json_success([
            'profileTypes' => $profile_types,
        ]);
    }
}
