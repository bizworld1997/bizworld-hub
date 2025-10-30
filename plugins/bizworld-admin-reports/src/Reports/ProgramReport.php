<?php
declare(strict_types=1);

namespace BizWorld\AdminReports\Reports;

if (!defined('ABSPATH')) {
    exit;
}

use BizWorld\AdminReports\Groups\ProgramGroupReporter;
use BizWorld\AdminReports\Core\AssetsManager;

/**
 * Program Report
 *
 * Handles the Program report functionality, including:
 * - Program overview display
 * - Program data export to CSV
 * - Assessment tracking and calculation
 * - Student and educator management
 *
 * @package    BizWorld_Admin_Reports
 * @subpackage BizWorld_Admin_Reports/Reports
 * @since      1.0.0
 * @updated    2.0.0
 */
class ProgramReport {
    /**
     * Instance of this class
     *
     * @var self|null
     */
    private static ?self $instance = null;

    /**
     * Program Group Reporter instance
     *
     * @var ProgramGroupReporter
     */
    private ProgramGroupReporter $program_reporter;

    /**
     * Assets Manager instance
     *
     * @var AssetsManager
     */
    private AssetsManager $assets_manager;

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
        $this->program_reporter = ProgramGroupReporter::get_instance();
        $this->assets_manager = AssetsManager::get_instance();
        
        add_filter('bizworld_admin_reports_tabs', [$this, 'add_program_tab'], 20, 1);
        add_action('bizworld_admin_reports_content_programs', [$this, 'render_programs_report']);
        
        // Register AJAX action for selected program data export
        add_action('wp_ajax_export_selected_program_data', [$this, 'ajax_export_selected_program_data']);
    }

    /**
     * Add program tab to tabs
     *
     * @param array $tabs Existing tabs.
     * @return array Modified tabs.
     */
    public function add_program_tab(array $tabs): array {
        $tabs['programs'] = [
            'id' => 'programs',
            'label' => __('Programs', 'bizworld-admin-reports'),
            'icon' => 'dashicons-portfolio',
            'order' => 20,
        ];

        return $tabs;
    }

    /**
     * Render programs report
     *
     * @return void
     */
    public function render_programs_report(): void {
        // Enqueue assets specific to programs report
        $this->assets_manager->enqueue_public_assets();
        
        // Include the programs report template
        include BIZWORLD_ADMIN_REPORTS_PATH . 'public/partials/reports/programs-report.php';
    }
    
    /**
     * AJAX handler for exporting selected program data
     * 
     * @return void
     */
    public function ajax_export_selected_program_data(): void {
        // Log request for debugging
        error_log('Selected program export request received');
        
        // Verify nonce
        check_ajax_referer('bizworld_admin_reports_nonce', 'security');
        
        // Check user permissions
        if (!current_user_can('manage_options')) {
            error_log('Permission denied for program export');
            wp_send_json_error(['message' => 'Permission denied']);
            return;
        }
        
        // Get program ID from request
        $program_id = isset($_POST['program_id']) ? intval($_POST['program_id']) : 0;
        
        if (empty($program_id)) {
            error_log('No program ID provided for export');
            wp_send_json_error(['message' => 'No program ID provided']);
            return;
        }
        
        // Set a sensible time limit for export (5 minutes)
        @set_time_limit(300);
        
        // Disable output buffering
        if (ob_get_level()) {
            ob_end_clean();
        }
        
        // Enable error reporting for debugging
        $original_error_level = error_reporting();
        error_reporting(E_ALL);
        
        try {
            error_log("Exporting data for program ID: $program_id");
        
        global $wpdb;
        
        // Get program data
        $program = $wpdb->get_row($wpdb->prepare(
            "SELECT g.id, g.name, g.description, g.status 
            FROM {$wpdb->prefix}bp_groups g
            WHERE g.id = %d",
            $program_id
        ));
        
        if (!$program) {
            error_log("Program ID $program_id not found");
            wp_send_json_error(['message' => 'Program not found']);
            return;
        }
        
        // Get classrooms for this program with more details
        $classrooms = $wpdb->get_results($wpdb->prepare(
            "SELECT g.id, g.name, g.description, g.status, g.date_created
            FROM {$wpdb->prefix}bp_groups g
            WHERE g.parent_id = %d
            ORDER BY g.name ASC",
            $program_id
        ));
        
        if (empty($classrooms)) {
            error_log("No classrooms found for program ID $program_id");
            wp_send_json_error(['message' => 'No classrooms found for this program']);
            return;
        }
        
        // Create CSV header with more detailed fields
        $csv_data = "Classroom ID,Classroom Name,Students Count,Teachers Count,District,";
        $csv_data .= "Membership End Date,Classroom Created,Classroom Status,";
        $csv_data .= "Pre-Assessment Completions,Post-Assessment Completions,";
        $csv_data .= "Program ID,Program Name\n";
        
        // Loop through classrooms
        foreach ($classrooms as $classroom) {
            $classroom_id = $classroom->id;
            $classroom_name = $classroom->name;
            
            // Get LearnDash group ID
            $ld_group_id = groups_get_groupmeta($classroom_id, '_sync_group_id', true);
            
            // Get classroom meta data
            $classroom_meta = groups_get_groupmeta($classroom_id);
            
            // Get district - check multiple possible keys
            $district = '';
            $district_keys = ['district', 'school_district', 'classroom_district'];
            foreach ($district_keys as $key) {
                if (!empty($classroom_meta[$key])) {
                    $district = $classroom_meta[$key][0];
                    break;
                }
            }
            
            // If still empty, try to get from program
            if (empty($district)) {
                $program_meta = groups_get_groupmeta($program_id);
                $program_district_keys = ['program_district', 'district', 'school_district'];
                foreach ($program_district_keys as $key) {
                    if (!empty($program_meta[$key])) {
                        $district = $program_meta[$key][0];
                        break;
                    }
                }
            }
            
            if (empty($district)) {
                $district = 'N/A';
            }
            
            // Get membership end date - check multiple possible keys
            $membership_end_date = '';
            $membership_keys = ['membership_end_date', 'subscription_end', 'end_date'];
            foreach ($membership_keys as $key) {
                if (!empty($classroom_meta[$key])) {
                    $membership_end_date = $classroom_meta[$key][0];
                    break;
                }
            }
            
            // If still empty, try to get from program
            if (empty($membership_end_date)) {
                $program_meta = isset($program_meta) ? $program_meta : groups_get_groupmeta($program_id);
                foreach ($membership_keys as $key) {
                    if (!empty($program_meta[$key])) {
                        $membership_end_date = $program_meta[$key][0];
                        break;
                    }
                }
            }
            
            if (empty($membership_end_date)) {
                $membership_end_date = 'N/A';
            } else {
                // Format date if it's a timestamp or date string
                if (is_numeric($membership_end_date)) {
                    $membership_end_date = date('Y-m-d', (int)$membership_end_date);
                } elseif (strtotime($membership_end_date)) {
                    $membership_end_date = date('Y-m-d', strtotime($membership_end_date));
                }
            }
            
            // Get students
            $students = groups_get_group_members([
                'group_id' => $classroom_id,
                'per_page' => false,
                'group_role' => ['member']
            ]);
            $student_count = isset($students['count']) ? intval($students['count']) : 0;
            
            // Get educators (mods and admins)
            $educators = groups_get_group_members([
                'group_id' => $classroom_id,
                'per_page' => false,
                'group_role' => ['mod', 'admin']
            ]);
            $teacher_count = isset($educators['count']) ? intval($educators['count']) : 0;
            
            // We're not collecting creator information anymore - skipping directly to assessment counts
            
            // Get assessment completions using our helper method
            // Save student count to classroom object for later statistics
            $classroom->student_count = $student_count;
            
            $assessment_counts = $this->count_student_assessments((object)[
                'id' => $classroom_id, 
                'name' => $classroom_name
            ], $students, $ld_group_id);
            
            $pre_assessment_count = isset($assessment_counts['pre_assessment_count']) ? (int)$assessment_counts['pre_assessment_count'] : 0;
            $post_assessment_count = isset($assessment_counts['post_assessment_count']) ? (int)$assessment_counts['post_assessment_count'] : 0;
            
            error_log("Raw assessment counts for classroom $classroom_id: Pre: $pre_assessment_count, Post: $post_assessment_count");
            
            // Calculate assessment percentages
            $pre_assessment_percentage = $student_count > 0 ? round(($pre_assessment_count / $student_count) * 100, 1) : 0;
            $post_assessment_percentage = $student_count > 0 ? round(($post_assessment_count / $student_count) * 100, 1) : 0;
            
            // Format date created
            $date_created = !empty($classroom->date_created) ? date('Y-m-d', strtotime($classroom->date_created)) : 'N/A';
            // Format status
            $status = !empty($classroom->status) ? ucfirst($classroom->status) : 'Active';
            
            // Create one row per classroom (no creator info)
            $csv_data .= '"' . $classroom_id . '",';
            $csv_data .= '"' . str_replace('"', '""', $classroom_name) . '",';
            $csv_data .= $student_count . ',';
            $csv_data .= $teacher_count . ',';
            $csv_data .= '"' . str_replace('"', '""', $district) . '",';
            $csv_data .= '"' . str_replace('"', '""', $membership_end_date) . '",';
            $csv_data .= '"' . $date_created . '",';
            $csv_data .= '"' . $status . '",';
            // Log assessment counts for debugging
            error_log("Classroom $classroom_id ($classroom_name): Pre count: $pre_assessment_count, Post count: $post_assessment_count");
            
            // Make sure we're using integers for the counts
            $pre_assessment_count = (int)$pre_assessment_count;
            $post_assessment_count = (int)$post_assessment_count;
            
            $csv_data .= $pre_assessment_count . ',';
            $csv_data .= $post_assessment_count . ',';
            $csv_data .= '"' . $program_id . '",';
            $csv_data .= '"' . str_replace('"', '""', $program->name) . '"' . "\n";
        }
        
        // Log successful export
        $data_size = strlen($csv_data);
        error_log("Program export successful. Generated CSV data size: {$data_size} bytes");
        
        // Check if CSV data is valid
        if (empty($csv_data) || $data_size < 100) {
            error_log("WARNING: CSV data appears empty or very small");
            // Continue anyway - it might be a small program
        }
        
        // Sanitize filename
        $filename = 'program-' . sanitize_title($program->name) . '-data-' . date('Y-m-d') . '.csv';
        
        // Add BOM for Excel compatibility with UTF-8
        $csv_data = "\xEF\xBB\xBF" . $csv_data;
        
        // Calculate total students for statistics
        $total_students = 0;
        foreach ($classrooms as $classroom) {
            if (isset($classroom->student_count)) {
                $total_students += intval($classroom->student_count);
            }
        }
            
        // Send the CSV data back to the client
        wp_send_json_success([
            'filename' => $filename,
            'content' => $csv_data,
            'stats' => [
                'classrooms' => count($classrooms),
                'students' => $total_students,
                'size' => $data_size
            ]
        ]);
        } catch (\Exception $e) {
            // Log the error
            error_log('Program export error: ' . $e->getMessage());
            error_log('Stack trace: ' . $e->getTraceAsString());
            
            // Send error response to client
            wp_send_json_error([
                'message' => 'An error occurred while generating the export.',
                'error' => $e->getMessage()
            ]);
        } finally {
            // Restore original error reporting level
            error_reporting($original_error_level);
        }
    }
    
    /**
     * Count student assessments for a classroom
     * 
     * This method provides a comprehensive assessment of student completion rates
     * for both pre and post assessments in a classroom. It tries multiple approaches
     * to gather the most accurate data.
     * 
     * @param object $classroom The classroom data object
     * @param array $students Array of student data
     * @param int $ld_group_id LearnDash group ID
     * @return array Array with pre and post assessment counts
     */
    private function count_student_assessments($classroom, $students, $ld_group_id) {
        $pre_assessment_count = 0;
        $post_assessment_count = 0;
        $classroom_id = isset($classroom->id) ? $classroom->id : 0;
        $classroom_name = isset($classroom->name) ? $classroom->name : 'Unknown Classroom';
        
        // Helpful for debugging
        $debug = true;
        
        if ($debug) {
            error_log("Counting assessments for classroom: $classroom_name (ID: $classroom_id, LD Group ID: $ld_group_id)");
        }
        
        try {
            // Try to use the Reporting_Data_Handler method first (most accurate)
            if ($ld_group_id && class_exists('Reporting_Data_Handler') && !empty($students['members'])) {
                // Track unique users who completed assessments
                $completed_pre_users = [];
                $completed_post_users = [];
                
                error_log("Starting to count assessments for classroom $classroom_id using Reporting_Data_Handler");
                
                // Get LearnDash courses for this group
                if (function_exists('learndash_group_enrolled_courses')) {
                    $courses = learndash_group_enrolled_courses($ld_group_id);
                    
                    if ($debug) {
                        error_log("Found " . count($courses) . " courses for group ID: $ld_group_id");
                    }
                    
                    if (!empty($courses)) {
                        foreach ($courses as $course_id) {
                            try {
                                // Get pre-assessments and post-assessments
                                $pre_assessments = \Reporting_Data_Handler::get_assessments_for_group($course_id, 'pre_assessment', $classroom_id);
                                $post_assessments = \Reporting_Data_Handler::get_assessments_for_group($course_id, 'post_assessment', $classroom_id);
                                
                                if ($debug) {
                                    error_log("Course $course_id - Pre-assessments: " . count($pre_assessments) . ", Post-assessments: " . count($post_assessments));
                                }
                                
                                // Process pre-assessments
                                if (!empty($pre_assessments)) {
                                    foreach ($pre_assessments as $assessment) {
                                        // Check if $assessment is an object or an array
                                        $users = is_object($assessment) ? (isset($assessment->users) ? $assessment->users : []) : 
                                               (isset($assessment['users']) ? $assessment['users'] : []);
                                        
                                        foreach ($users as $user) {
                                            $user_id = is_object($user) ? (isset($user->user_id) ? $user->user_id : 0) : 
                                                    (isset($user['user_id']) ? $user['user_id'] : 0);
                                            
                                            $progress_status = is_object($user) ? 
                                                (isset($user->progress) && is_object($user->progress) && isset($user->progress->status) ? $user->progress->status : '') : 
                                                (isset($user['progress']['status']) ? $user['progress']['status'] : '');
                                            
                                            if ($user_id && $progress_status === 'completed') {
                                                if (!in_array($user_id, $completed_pre_users)) {
                                                    $completed_pre_users[] = $user_id;
                                                    $pre_assessment_count++;
                                                    error_log("Found completed pre-assessment for user $user_id, total now: $pre_assessment_count");
                                                }
                                            }
                                        }
                                    }
                                }
                                
                                // Process post-assessments
                                if (!empty($post_assessments)) {
                                    foreach ($post_assessments as $assessment) {
                                        // Check if $assessment is an object or an array
                                        $users = is_object($assessment) ? (isset($assessment->users) ? $assessment->users : []) : 
                                               (isset($assessment['users']) ? $assessment['users'] : []);
                                        
                                        foreach ($users as $user) {
                                            $user_id = is_object($user) ? (isset($user->user_id) ? $user->user_id : 0) : 
                                                    (isset($user['user_id']) ? $user['user_id'] : 0);
                                            
                                            $progress_status = is_object($user) ? 
                                                (isset($user->progress) && is_object($user->progress) && isset($user->progress->status) ? $user->progress->status : '') : 
                                                (isset($user['progress']['status']) ? $user['progress']['status'] : '');
                                            
                                            if ($user_id && $progress_status === 'completed') {
                                                if (!in_array($user_id, $completed_post_users)) {
                                                    $completed_post_users[] = $user_id;
                                                    $post_assessment_count++;
                                                    error_log("Found completed post-assessment for user $user_id, total now: $post_assessment_count");
                                                }
                                            }
                                        }
                                    }
                                }
                            } catch (\Exception $e) {
                                if ($debug) {
                                    error_log("Error processing course $course_id: " . $e->getMessage());
                                }
                                // Continue with next course if there's an error
                                continue;
                            }
                        }
                    }
                } else if ($debug) {
                    error_log("learndash_group_enrolled_courses function not available");
                }
                
                if ($debug) {
                    error_log("Using Reporting_Data_Handler method - Pre: $pre_assessment_count, Post: $post_assessment_count");
                }
            } else if ($debug) {
                if (!$ld_group_id) {
                    error_log("No LearnDash group ID found for classroom $classroom_id");
                }
                if (!class_exists('Reporting_Data_Handler')) {
                    error_log("Reporting_Data_Handler class not found");
                }
                if (empty($students['members'])) {
                    error_log("No students found for classroom $classroom_id");
                }
            }
            
            // Always check user meta method as well to ensure we catch all completions
            if (!empty($ld_group_id) && !empty($students['members'])) {
                if ($debug) {
                    error_log("Falling back to user meta method for classroom $classroom_id");
                }
                
                foreach ($students['members'] as $student) {
                    // Check for pre-assessment completions
                    $pre_quiz_complete = get_user_meta($student->ID, 'bizworld_pre_assessment_complete_' . $ld_group_id, true);
                    if (!empty($pre_quiz_complete)) {
                        $pre_assessment_count++;
                        error_log("User meta method: Found pre-assessment completion for user {$student->ID}, total now: $pre_assessment_count");
                    }
                    
                    // Check for post-assessment completions
                    $post_quiz_complete = get_user_meta($student->ID, 'bizworld_post_assessment_complete_' . $ld_group_id, true);
                    if (!empty($post_quiz_complete)) {
                        $post_assessment_count++;
                        error_log("User meta method: Found post-assessment completion for user {$student->ID}, total now: $post_assessment_count");
                    }
                    
                    // Also check alternative meta keys
                    $alt_keys = [
                        'quiz_progress_',
                        'course_progress_',
                        'ld_quiz_progress_',
                        'learndash_course_progress_',
                        'completed_assessment_'
                    ];
                    
                    foreach ($alt_keys as $key_prefix) {
                        // Try with group ID
                        $pre_progress = get_user_meta($student->ID, $key_prefix . 'pre_' . $ld_group_id, true);
                        $post_progress = get_user_meta($student->ID, $key_prefix . 'post_' . $ld_group_id, true);
                        
                        if (!empty($pre_progress) && is_string($pre_progress) && strpos($pre_progress, 'complete') !== false) {
                            $pre_assessment_count++;
                            error_log("Found pre-assessment via alt key $key_prefix for user {$student->ID}");
                        }
                        
                        if (!empty($post_progress) && is_string($post_progress) && strpos($post_progress, 'complete') !== false) {
                            $post_assessment_count++;
                            error_log("Found post-assessment via alt key $key_prefix for user {$student->ID}");
                        }
                    }
                }
                
                if ($debug) {
                    error_log("Using user meta method - Pre: $pre_assessment_count, Post: $post_assessment_count");
                }
            }
        } catch (\Exception $e) {
            error_log("Error in count_student_assessments for classroom $classroom_id: " . $e->getMessage());
            // Return 0 counts on error to avoid breaking the export
        }
        
        return [
            'pre_assessment_count' => $pre_assessment_count,
            'post_assessment_count' => $post_assessment_count
        ];
    }
}
