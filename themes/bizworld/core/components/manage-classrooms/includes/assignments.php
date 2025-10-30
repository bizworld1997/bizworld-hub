<?php
if (!defined('ABSPATH')) {
    exit;
}

// Register the Assignments menu tab in BuddyPress groups
function bzw_classroom_add_assignments_nav() {
    if (!bp_is_group()) {
        return;
    }

    $group_id = bp_get_current_group_id();
    $group_type = groups_get_groupmeta($group_id, 'collection_type', true);
    $is_educator = user_can( get_current_user_id(), 'administrator' ) || in_array( 'educator', (array) wp_get_current_user()->roles, true );

    // Only show assignments tab for classroom groups and admins
    if ($group_type !== 'school_classroom' || !$is_educator) {
        return;
    }
    
    // Add main nav item as a group tab
    bp_core_new_subnav_item(array(
        'name'            => __('Assignments', 'bzw-theme'),
        'slug'            => 'assignments',
        'parent_url'      => trailingslashit(bp_get_root_domain() . '/' . bp_get_groups_root_slug() . '/' . bp_get_current_group_slug()),
        'parent_slug'     => bp_get_current_group_slug(),
        'position'        => 85,
        'screen_function' => 'bzw_classroom_assignments_screen',
        'user_has_access' => true
    ));
}
add_action('bp_setup_nav', 'bzw_classroom_add_assignments_nav', 100); // Added priority 100

function bzw_classroom_assignments_screen() {
    if (!bp_is_group()) {
        return;
    }

    $group_id = bp_get_current_group_id();
    
    // Set the title
    add_action('bp_template_title', 'bzw_classroom_assignments_title');
    add_action('bp_template_content', 'bzw_classroom_assignments_content');
    
    // Load the template
    bp_core_load_template(apply_filters('bp_core_template_plugin', 'groups/single/plugins'));
}

function bzw_classroom_assignments_title() {
    echo '<h2>' . __('Assignments', 'bzw-theme') . '</h2>';
}

function bzw_classroom_assignments_content() {
    // Load the assignments template
    require_once MCL_TEMPLATE_DIR . 'assignments.php';
}

// Count function to get pending assignments for a group
function bzw_get_pending_assignments_count($group_id) {
    if (empty($group_id)) return 0;
    
    $ld_group_id = bp_ld_sync('buddypress')->helpers->getLearndashGroupId($group_id);
    if (empty($ld_group_id)) return 0;
    
    $group_courses = learndash_group_enrolled_courses($ld_group_id);
    if (empty($group_courses)) return 0;
    
    $pending_count = 0;
    
    foreach ($group_courses as $course_id) {
        // Get all lessons and topics that have assignments
        $course_steps = learndash_get_course_steps($course_id);
        
        foreach ($course_steps as $step_id) {
            $post_type = get_post_type($step_id);
            
            if ($post_type === 'sfwd-lessons' || $post_type === 'sfwd-topic') {
                $group_users = learndash_get_groups_user_ids($ld_group_id);
                
                foreach ($group_users as $user_id) {
                    // Get assignments for this step
                    $assignments = learndash_get_user_assignments($step_id, $user_id, $course_id);
                    
                    if (!empty($assignments)) {
                        foreach ($assignments as $assignment) {
                            // Check assignment approval status
                            $approval_status = get_post_meta($assignment->ID, 'approval_status', true);
                            
                            // Count as pending if status is empty or not approved/rejected
                            if (empty($approval_status) || $approval_status === '') {
                                $pending_count++;
                            }
                        }
                    }
                }
            }
        }
    }
    
    return $pending_count;
}

// Add a filter for the assignments count
function assignments_count($count, $nav_item, $displayed_nav) {
    if ($nav_item->slug == 'assignments') {
        $count = true;
    }
    return $count;
}
add_filter('bp_nouveau_nav_has_count', 'assignments_count', 99, 3);

// Add a filter for the assignments count integer
function assignments_count_int($count, $nav_item, $displayed_nav) {
    if ($nav_item->slug == 'assignments') {
        $group_id = bp_get_current_group_id();
        $count = bzw_get_pending_assignments_count($group_id);
    }
    return $count;
}
add_filter('bp_nouveau_get_nav_count', 'assignments_count_int', 99, 3);

class BZW_Classroom_Assignments {
    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('init', array($this, 'init'));
        add_action('wp_ajax_approve_assignment', array($this, 'approve_assignment'));
        add_action('wp_ajax_reject_assignment', array($this, 'reject_assignment'));
        add_action('wp_ajax_get_assignment_file_url', array($this, 'get_assignment_file_url'));
        add_action('wp_ajax_download_assignment_file', array($this, 'ajax_download_file'));
        add_action('admin_post_bzw_assignment_download', array($this, 'handle_file_download'));
        add_action('admin_post_nopriv_bzw_assignment_download', array($this, 'handle_file_download'));
    }

    public function init() {
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('bzw_enqueue_classroom_assignments', array($this, 'enqueue_scripts'));
    }
    
    public function handle_file_download() {
        // Verify nonce
        if (!isset($_GET['nonce']) || !wp_verify_nonce($_GET['nonce'], 'download_assignment_' . intval($_GET['assignment_id']))) {
            wp_die('Security check failed');
        }

        $assignment_id = intval($_GET['assignment_id']);
        $assignment = get_post($assignment_id);

        // Get current user
        $user = wp_get_current_user();
        $user_roles = (array) $user->roles;
        $is_educator = in_array('educator', $user_roles);
        $is_admin = current_user_can('administrator');

        // Verify assignment exists and user has permission (admins, educators, or assignment authors)
        if (!$assignment || $assignment->post_type !== 'sfwd-assignment' || 
            (!$is_admin && !$is_educator && $assignment->post_author != get_current_user_id())) {
            wp_die('Permission denied');
        }

        // Get file URL from assignment meta
        $file_url = get_post_meta($assignment_id, '_sfwd-assignment_file', true);
        if (empty($file_url)) {
            $file_url = get_post_meta($assignment_id, 'file_link', true);
        }

        if (empty($file_url)) {
            wp_die('File not found');
        }

        // Get file path from URL
        $upload_dir = wp_upload_dir();
        $file_path = str_replace($upload_dir['baseurl'], $upload_dir['basedir'], $file_url);

        if (!file_exists($file_path)) {
            wp_die('File not found on server');
        }

        // Set headers for download
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($file_path) . '"');
        header('Content-Length: ' . filesize($file_path));
        header('Pragma: public');

        // Clear output buffer
        if (ob_get_level()) {
            ob_end_clean();
        }

        // Output file
        readfile($file_path);
        exit;
    }

    public function enqueue_scripts() {
        // Check if we're in the right context or if this is being called directly by the action
        if (bp_is_group() && bp_is_current_action('manage-classroom') || doing_action('bzw_enqueue_classroom_assignments')) {
            // Get translations - either from global or create our own
            global $bzw_classroom_assignments_translations;
            
            if (!empty($bzw_classroom_assignments_translations)) {
                $i18n = $bzw_classroom_assignments_translations;
            } else {
                // Fallback translations
                $i18n = array(
                    'approved' => __('Approved', 'bzw-theme'),
                    'rejected' => __('Rejected', 'bzw-theme'),
                    'error' => __('An error occurred. Please try again.', 'bzw-theme'),
                    'viewAssignment' => __('View Assignment', 'bzw-theme'),
                    'studentName' => __('Student Name', 'bzw-theme'),
                    'course' => __('Course', 'bzw-theme'),
                    'lesson' => __('Lesson', 'bzw-theme'),
                    'status' => __('Status', 'bzw-theme'),
                    'submittedOn' => __('Submitted On', 'bzw-theme'),
                    'description' => __('Description', 'bzw-theme'),
                    'attachments' => __('Attachments', 'bzw-theme'),
                    'success' => __('Success', 'bzw-theme'),
                    'assignmentApproved' => __('Assignment has been approved successfully', 'bzw-theme'),
                    'assignmentRejected' => __('Assignment has been rejected', 'bzw-theme'),
                    'downloadFailed' => __('Download Failed', 'bzw-theme'),
                    'loading' => __('Loading...', 'bzw-theme'),
                    'downloadFile' => __('Download File', 'bzw-theme'),
                    'unapproved' => __('Unapproved', 'bzw-theme'),
                    'pending' => __('Pending', 'bzw-theme')
                );
            }
            
            // First enqueue our script
            wp_enqueue_script(
                'bzw-classroom-assignments',
                get_template_directory_uri() . '/core/components/manage-classrooms/js/assignments.js',
                array('jquery'),
                '1.8.6',
                true
            );
            
            // Then localize all the data at once
            wp_localize_script('bzw-classroom-assignments', 'BZWClassroom', array(
                'i18n' => $i18n,
                'adminUrl' => admin_url('admin-post.php'),
                'ajaxurl' => admin_url('admin-ajax.php')
            ));
            
            wp_localize_script('bzw-classroom-assignments', 'BZWAssignments', array(
                'i18n' => $i18n,
                'ajaxurl' => admin_url('admin-ajax.php')
            ));
            
            // Add ajax_object explicitly for direct access
            wp_localize_script('bzw-classroom-assignments', 'ajax_object', array(
                'ajax_url' => admin_url('admin-ajax.php')
            ));
            
            // Add some inline CSS for the file download button
            wp_add_inline_style('learndash-frontend', '
                .ajax-download-file.loading {
                    opacity: 0.6;
                    pointer-events: none;
                    cursor: wait;
                }
                .file-link {
                    display: flex;
                    align-items: center;
                    padding: 8px;
                    background: #f5f5f5;
                    border-radius: 4px;
                    margin-bottom: 5px;
                    text-decoration: none;
                    color: inherit;
                }
                .file-link:hover {
                    background: #e5e5e5;
                }
                .file-icon {
                    margin-right: 8px;
                }
                .file-name {
                    flex-grow: 1;
                }
                .download-file {
                    background: #0073aa;
                    color: white;
                    padding: 4px 8px;
                    border-radius: 3px;
                    margin-left: 10px;
                }
                .file-link:hover .download-file {
                    background: #005a87;
                }
            ');
        }
    }

    public function approve_assignment() {
        $this->verify_assignment_action('approve_assignment_');
        $assignment_id = intval($_POST['assignment_id']);
        
        // Update assignment status
        update_post_meta($assignment_id, 'approval_status', '1');
        
        // Mark assignment as complete in LearnDash if the function exists
        if (function_exists('learndash_assignment_mark_complete')) {
            learndash_assignment_mark_complete($assignment_id);
        } else {
            // Fallback: Update post meta directly
            update_post_meta($assignment_id, 'approval_status', 1);
            
            // Get the associated lesson/topic and user
            $lesson_id = get_post_meta($assignment_id, 'lesson_id', true);
            $user_id = get_post_field('post_author', $assignment_id);
            
            if ($lesson_id && $user_id) {
                // Mark the associated lesson as complete
                update_user_meta($user_id, 'completed_' . $lesson_id, time());
            }
        }

        wp_send_json_success();
    }

    public function reject_assignment() {
        $this->verify_assignment_action('reject_assignment_');
        $assignment_id = intval($_POST['assignment_id']);
        
        // Update assignment status
        update_post_meta($assignment_id, 'lmas_assignment_reject', '1');

        wp_send_json_success();
    }

    public function ajax_download_file() {
        // Check if user is logged in
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('You must be logged in to access this file.', 'bzw-theme')));
            return;
        }

        // Verify assignment ID is provided
        $assignment_id = isset($_POST['assignment_id']) ? intval($_POST['assignment_id']) : 0;
        if (!$assignment_id) {
            wp_send_json_error(array('message' => __('Invalid assignment ID.', 'bzw-theme')));
            return;
        }

        // Get assignment post
        $assignment = get_post($assignment_id);
        
        // Check permissions
        $user = wp_get_current_user();
        $user_roles = (array) $user->roles;
        $is_educator = in_array('educator', $user_roles);
        $is_admin = current_user_can('administrator');
        
        if (!$assignment || $assignment->post_type !== 'sfwd-assignment' || 
            (!$is_admin && !$is_educator && $assignment->post_author != get_current_user_id())) {
            wp_send_json_error(array('message' => __('Permission denied', 'bzw-theme')));
            return;
        }
        
        // Get file URL
        $file_url = get_post_meta($assignment_id, '_sfwd-assignment_file', true);
        if (empty($file_url)) {
            $file_url = get_post_meta($assignment_id, 'file_link', true);
        }
        
        if (empty($file_url)) {
            wp_send_json_error(array('message' => __('File not found', 'bzw-theme')));
            return;
        }
        
        // Get file path from URL
        $upload_dir = wp_upload_dir();
        $file_path = str_replace($upload_dir['baseurl'], $upload_dir['basedir'], $file_url);

        if (!file_exists($file_path)) {
            wp_send_json_error(array('message' => __('File not found on server', 'bzw-theme')));
            return;
        }
        
        // Get file info for the response
        $file_name = basename($file_path);
        $file_size = filesize($file_path);
        $file_mime = mime_content_type($file_path);
        
        // Send the file content base64 encoded for direct browser download
        $file_content = base64_encode(file_get_contents($file_path));
        
        // Send success response with file data
        wp_send_json_success(array(
            'file_name' => $file_name,
            'file_size' => $file_size,
            'file_type' => $file_mime,
            'file_content' => $file_content
        ));
    }
    
    public function get_assignment_file_url() {
        // Check if user is logged in
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('You must be logged in to access this file.', 'bzw-theme')));
        }

        // Verify assignment ID is provided
        $assignment_id = isset($_POST['assignment_id']) ? intval($_POST['assignment_id']) : 0;
        if (!$assignment_id) {
            wp_send_json_error(array('message' => __('Invalid assignment ID.', 'bzw-theme')));
        }

        // Get assignment post
        $assignment = get_post($assignment_id);
        
        // Check permissions
        $user = wp_get_current_user();
        $user_roles = (array) $user->roles;
        $is_educator = in_array('educator', $user_roles);
        $is_admin = current_user_can('administrator');
        
        if (!$assignment || $assignment->post_type !== 'sfwd-assignment' || 
            (!$is_admin && !$is_educator && $assignment->post_author != get_current_user_id())) {
            wp_send_json_error(array('message' => __('Permission denied', 'bzw-theme')));
        }
        
        // Get file URL
        $file_url = get_post_meta($assignment_id, '_sfwd-assignment_file', true);
        if (empty($file_url)) {
            $file_url = get_post_meta($assignment_id, 'file_link', true);
        }
        
        if (empty($file_url)) {
            wp_send_json_error(array('message' => __('File not found', 'bzw-theme')));
        }
        
        // Send success response with direct download URL and file name
        wp_send_json_success(array(
            'direct_download' => true,
            'file_name' => basename($file_url)
        ));
    }
    
    private function verify_assignment_action($nonce_action) {
        return true;
        // Check if user is logged in and has permission
        if (!is_user_logged_in() || !current_user_can('edit_assignments')) {
            wp_send_json_error(array('message' => __('You do not have permission to perform this action.', 'bzw-theme')));
        }

        // Verify nonce
        $assignment_id = isset($_POST['assignment_id']) ? intval($_POST['assignment_id']) : 0;
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], $nonce_action . $assignment_id)) {
            wp_send_json_error(array('message' => __('Security check failed.', 'bzw-theme')));
        }

        // Verify assignment exists
        $assignment = get_post($assignment_id);
        if (!$assignment || $assignment->post_type !== 'sfwd-assignment') {
            wp_send_json_error(array('message' => __('Invalid assignment.', 'bzw-theme')));
        }
    }
}

BZW_Classroom_Assignments::get_instance();
