<?php 

/**
 * Helper function to check if a group is of type 'business'
 * 
 * @param int $group_id The group ID to check
 * @return bool True if group type is 'business', false otherwise
 */
function is_business_group($group_id) {
    if (!$group_id) {
        return false;
    }
    
    $group_type = bp_groups_get_group_type($group_id);
    return $group_type === 'business';
}

/**
 * Change labels for educators and assessments.
 *
 * @param string $label The current label.
 * @param string $key   The label key (e.g., 'button_mark_complete').
 *
 * @return string The modified label.
 */
function change_labels_for_educators_and_assessments( $label, $key ) {
    // Check if the key is 'button_mark_complete' and the user is an educator or group organizer
    
    if ( 'quiz' === $key && is_pre_assessment_quiz() ) {
        $label = __( 'Pre-Assessment', 'bzw-theme' );
    }

    if ( 'quiz' === $key && is_post_assessment_quiz() ) {
        $label = __( 'Post-Assessment', 'bzw-theme' );
    }

    return $label;
}
add_filter( 'learndash_get_label', 'change_labels_for_educators_and_assessments', 10, 2 );

/**
 * Check if current user can mark complete for classroom.
 * 
 * @return bool True if user is educator or group organizer, false otherwise.
 */
function can_mark_complete_for_classroom() {
    // Check if we're dealing with a business group - if so, skip all functionality
    $group_id = 0;
    
    // Try to get group_id from URL first
    if (isset($_GET['group_id'])) {
        $group_id = intval($_GET['group_id']);
    } elseif (isset($_POST['group_id'])) {
        $group_id = intval($_POST['group_id']);
    }
    
    // If we have a group_id and it's a business group, return false
    if ($group_id && is_business_group($group_id)) {
        return false;
    }
    
    $user_id = get_current_user_id();
    if (!$user_id) {
        return false;
    }
    
    $user = get_userdata($user_id);
    
    // Check if user is an educator
    if (function_exists('is_educator') && is_educator()) {
        return true;
    }
    
    // Check if user is a group organizer
    if ($user && in_array('group_leader', (array) $user->roles)) {
        return true;
    }
    
    return false;
}

function full_group_member_link( $link ) {
	global $members_template;

	// Get the user's first name and last name from the user meta
	$first_name = get_user_meta( $members_template->member->user_id, 'first_name', true );
	$last_name = get_user_meta( $members_template->member->user_id, 'last_name', true );
	$full_name = trim($first_name . ' ' . $last_name);

	// If full_name is empty, fall back to the display name
	if ( empty( $full_name ) ) {
		$full_name = bp_core_get_user_displayname( $members_template->member->user_id );
	}

	// Replace the link text with the full name
	$link = '<a href="' . bp_core_get_user_domain( $members_template->member->user_id, $members_template->member->user_nicename, $members_template->member->user_login ) . '">' . esc_html( $full_name ) . '</a>';

	return $link;
}
add_filter( 'bp_get_group_member_link', 'full_group_member_link' );


/* Delete record from students_credentials when user deleted */

function delete_student_credentials_on_user_delete($user_id) {
    global $wpdb;

    // Get the username of the user being deleted
    $user = get_userdata($user_id);
    $username = $user->user_login;

    // Define the students_credentials table name
    $std_cred_tbl = $wpdb->prefix . "students_credentials";

    // Delete the record from the students_credentials table
    $wpdb->delete($std_cred_tbl, array('username' => $username));
}

add_action('delete_user', 'delete_student_credentials_on_user_delete');


function get_educator_classrooms_count($educator_id) {
    if (!$educator_id) {
        return new WP_Error('missing_educator_id', __('Educator ID is required', 'bzw-theme'));
    }

    // Check if the user has the 'educator' role
    $user = get_userdata($educator_id);
    if (!$user || !in_array('educator', (array) $user->roles)) {
        return new WP_Error('not_a_educator', __('User is not a educator', 'bzw-theme'));
    }

    // Get the current school year
    $this_year = get_option('school_year');

    // Get groups where the user is an admin
    $groups = get_bzw_user_groups($educator_id);
    $admin_groups_count = 0;

    foreach ($groups as $group_id) {
        // Check if the user is an admin in this group
        $is_admin = groups_is_user_admin($educator_id, $group_id);
        
        // Get group details
        $group = groups_get_group($group_id);
        $group_type = bp_groups_get_group_type($group_id);
        $group_year = groups_get_groupmeta($group_id, 'school_year');

        // Exclude parent groups of type 'bzw-school' and include only groups for the current year
        if ($is_admin && 
            ($group_type !== 'bzw-school' || $group->parent_id != 0) && 
            $group_year == $this_year) {
            $admin_groups_count++;
        }
    }

    return $admin_groups_count;
}

function get_educator_classrooms_seats_count($educator_id) {
    
    if (!$educator_id) {
        return new WP_Error('missing_educator_id', __('Educator ID is required', 'bzw-theme'));
    }

    // Check if the user has the 'educator' role
    $user = get_userdata($educator_id);
    if (!$user || !in_array('educator', (array) $user->roles)) {
        return new WP_Error('not_a_educator', __('User is not a educator', 'bzw-theme'));
    }

    // Get the current school year
    $this_year = get_option('school_year');

    // Get groups where the user is an admin
    $groups = get_bzw_user_groups($educator_id);
    
    $all_classrooms_seats = array(
        'all_classrooms_available_seats' => 0,
        'all_classrooms_global_seats' => 0,
        'all_classrooms_students_count' => 0,
        //'classrooms' => array() // Add this to store individual classroom data if needed
    );

    foreach ($groups as $group_id) {
        // Check if the user is an admin in this group
        $is_admin = groups_is_user_admin($educator_id, $group_id);
        
        // Get group details
        $group = groups_get_group($group_id);
        $group_type = bp_groups_get_group_type($group_id);
        $group_year = groups_get_groupmeta($group_id, 'school_year');
        $classroom_available_seats = (int)groups_get_groupmeta($group_id, 'classroom_available_seats');
        $classroom_global_seats = (int)groups_get_groupmeta($group_id, 'classroom_global_seats');
        $classroom_students_count = count(get_classroom_students($group_id));

        // Exclude parent groups of type 'bzw-school' and include only groups for the current year
        if ($is_admin && 
            ($group_type !== 'bzw-school' || $group->parent_id != 0) && 
            $group_year == $this_year) {
            
            // Update the array values directly
            $all_classrooms_seats['all_classrooms_available_seats'] += $classroom_available_seats;
            $all_classrooms_seats['all_classrooms_global_seats'] += $classroom_global_seats;
            $all_classrooms_seats['all_classrooms_students_count'] += $classroom_students_count;
            
            // // Optionally store individual classroom data
            // $all_classrooms_seats['classrooms'][$group_id] = array(
            //     'available_seats' => $classroom_available_seats,
            //     'global_seats' => $classroom_global_seats,
            //     'students_count' => $classroom_students_count
            // );
        }
    }

    return $all_classrooms_seats;
}

function get_manager_all_students_count($manager_id) {
    // Get all groups (classrooms) for this manager
    $groups = groups_get_groups(array(
        'user_id' => $manager_id,
        'show_hidden' => true,
        'per_page' => -1
    ));

    // Initialize the count
    $classroom_students_count = 0;

    if (!empty($groups['groups'])) {
        foreach ($groups['groups'] as $group) {
            // Get all members of this group
            $members = groups_get_group_members(array(
                'group_id' => $group->id,
                'per_page' => -1
            ));

            if (!empty($members['members'])) {
                foreach ($members['members'] as $member) {
                    // Get user data to check roles
                    $user = get_userdata($member->user_id);
                    if ($user && (in_array('student', (array)$user->roles) || in_array('bzw-student', (array)$user->roles))) {
                        $classroom_students_count++;
                    }
                }
            }
        }
    }

    return $classroom_students_count;
}

/**
 * Display full user name.
 *
 * @param string $display_name The current display name.
 * @param int    $user_id      ID of the user.
 * @param int    $current_user_id Optional. ID of the user viewing the profile.
 * @return string The full name of the user.
 */
function display_full_user_name( $display_name, $user_id, $current_user_id ) {
    // Get user first name and last name
    $first_name = get_user_meta($user_id, 'first_name', true);
    $last_name = get_user_meta($user_id, 'last_name', true);
    
    // If either name is missing, fall back to the display name
    if (empty($first_name) || empty($last_name)) {
        return $display_name;
    }

    // Concatenate the full name
    $full_name = $first_name . ' ' . $last_name;

    return $full_name;
}

add_filter( 'bp_core_get_user_displayname', 'display_full_user_name', 100, 3 );


function edit_educator() {
    // Check nonce for security
    if (!isset($_POST['security']) ) {
        wp_send_json_error(['message' => __('Invalid security token', 'bzw-theme')]);
    }

    // Check if required parameters are set
    if (!isset($_POST['educator_id']) || !isset($_POST['educator_name'])) {
        wp_send_json_error(['message' => __('Missing required parameters', 'bzw-theme')]);
    }

    $educator_id = intval($_POST['educator_id']);
    $educator_name = sanitize_text_field($_POST['educator_name']);
    $first_name = isset($_POST['first_name']) ? sanitize_text_field($_POST['first_name']) : '';
    $last_name = isset($_POST['last_name']) ? sanitize_text_field($_POST['last_name']) : '';
    $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    // Get current user data
    $user = get_user_by('id', $educator_id);
    if (!$user) {
        wp_send_json_error(['message' => __('User not found', 'bzw-theme')]);
    }

    // Prepare user data for update
    $userdata = [
        'ID' => $educator_id,
        'user_email' => $email,
        'first_name' => $first_name,
        'last_name' => $last_name,
    ];

    // Update the user data
    $user_id = wp_update_user($userdata);

    // Check if there was an error updating the user
    if (is_wp_error($user_id)) {
        wp_send_json_error(['message' => $user_id->get_error_message()]);
    }

    // Update the password if provided
    if (!empty($password)) {
        wp_set_password($password, $educator_id);
    }

    wp_send_json_success(['message' => __('Educator details updated successfully', 'bzw-theme')]);
}


// Register AJAX action for logged-in users
add_action('wp_ajax_edit_educator', 'edit_educator');
// Register AJAX action for logged-out users (if needed)
add_action('wp_ajax_nopriv_edit_educator', 'edit_educator');

/**
 * Handle mark complete for classroom AJAX request.
 */
function mark_complete_for_classroom_ajax() {
    // Verify nonce for security
    if (!isset($_POST['security']) || !wp_verify_nonce($_POST['security'], 'mark_complete_nonce')) {
        wp_send_json_error(['message' => __('Security check failed', 'bzw-theme')]);
    }
    
    // Get group_id early to check if it's a business group
    $group_id = isset($_POST['group_id']) ? intval($_POST['group_id']) : 0;
    
    // If group_id is missing, try to get from stored session/cookie
    if (!$group_id && function_exists('get_stored_classroom_group_id')) {
        $course_id = isset($_POST['course_id']) ? intval($_POST['course_id']) : 0;
        if ($course_id) {
            $group_id = get_stored_classroom_group_id($course_id);
        }
    }
    
    // Check if this is a business group - if so, skip all functionality
    if ($group_id && is_business_group($group_id)) {
        wp_send_json_error(['message' => __('This functionality is not available for business groups', 'bzw-theme')]);
    }
    
    // Check if user has permission
    if (!can_mark_complete_for_classroom()) {
        wp_send_json_error(['message' => __('You do not have permission to mark lessons complete for a classroom', 'bzw-theme')]);
    }
    
    // Get required data
    $course_id = isset($_POST['course_id']) ? intval($_POST['course_id']) : 0;
    $lesson_id = isset($_POST['lesson_id']) ? intval($_POST['lesson_id']) : 0;
    $ld_group_id = isset($_POST['ld_group_id']) ? intval($_POST['ld_group_id']) : 0;
    $content_type = isset($_POST['content_type']) ? sanitize_text_field($_POST['content_type']) : 'lesson';
    
    // If group_id is missing, try to get from stored session/cookie
    if (!$group_id && function_exists('get_stored_classroom_group_id') && $course_id) {
        $group_id = get_stored_classroom_group_id($course_id);
    }
    
    if (!$course_id || !$lesson_id || !$group_id) {
        wp_send_json_error(['message' => __('Missing required data', 'bzw-theme')]);
    }
    
    // Create a unique meta key based on the content type
    $meta_key = "group_{$group_id}_course_{$course_id}_{$content_type}_{$lesson_id}_complete";
    
    // Save completion status in group meta
    groups_update_groupmeta($group_id, $meta_key, 'yes');
    
    // Get timestamp for tracking when the lesson was completed
    $timestamp = current_time('timestamp');
    groups_update_groupmeta($group_id, $meta_key . '_timestamp', $timestamp);
    
    // Also store the user who marked it complete
    $user_id = get_current_user_id();
    groups_update_groupmeta($group_id, $meta_key . '_marked_by', $user_id);
    
    wp_send_json_success([
        'message' => __('Content marked as complete for the entire classroom', 'bzw-theme'),
        'group_id' => $group_id,
        'lesson_id' => $lesson_id,
        'content_type' => $content_type,
        'course_id' => $course_id,
        'ld_group_id' => $ld_group_id,
        'timestamp' => $timestamp,
        'marked_by' => $user_id
    ]);
}
add_action('wp_ajax_mark_complete_for_classroom', 'mark_complete_for_classroom_ajax');

/**
 * Handle unmark complete for classroom AJAX request.
 */
function unmark_complete_for_classroom_ajax() {
    // Verify nonce for security
    if (!isset($_POST['security']) || !wp_verify_nonce($_POST['security'], 'mark_complete_nonce')) {
        wp_send_json_error(['message' => __('Security check failed', 'bzw-theme')]);
    }
    
    // Get group_id early to check if it's a business group
    $group_id = isset($_POST['group_id']) ? intval($_POST['group_id']) : 0;
    
    // If group_id is missing, try to get from stored session/cookie
    if (!$group_id && function_exists('get_stored_classroom_group_id')) {
        $course_id = isset($_POST['course_id']) ? intval($_POST['course_id']) : 0;
        if ($course_id) {
            $group_id = get_stored_classroom_group_id($course_id);
        }
    }
    
    // Check if this is a business group - if so, skip all functionality
    if ($group_id && is_business_group($group_id)) {
        wp_send_json_error(['message' => __('This functionality is not available for business groups', 'bzw-theme')]);
    }
    
    // Check if user has permission
    if (!can_mark_complete_for_classroom()) {
        wp_send_json_error(['message' => __('You do not have permission to unmark lessons for a classroom', 'bzw-theme')]);
    }
    
    // Get required data
    $course_id = isset($_POST['course_id']) ? intval($_POST['course_id']) : 0;
    $lesson_id = isset($_POST['lesson_id']) ? intval($_POST['lesson_id']) : 0;
    $ld_group_id = isset($_POST['ld_group_id']) ? intval($_POST['ld_group_id']) : 0;
    $content_type = isset($_POST['content_type']) ? sanitize_text_field($_POST['content_type']) : 'lesson';
    
    // If group_id is missing, try to get from stored session/cookie
    if (!$group_id && function_exists('get_stored_classroom_group_id') && $course_id) {
        $group_id = get_stored_classroom_group_id($course_id);
    }
    
    if (!$course_id || !$lesson_id || !$group_id) {
        wp_send_json_error(['message' => __('Missing required data', 'bzw-theme')]);
    }
    
    // Create a unique meta key based on the content type
    $meta_key = "group_{$group_id}_course_{$course_id}_{$content_type}_{$lesson_id}_complete";
    
    // Remove completion status from group meta
    groups_delete_groupmeta($group_id, $meta_key);
    groups_delete_groupmeta($group_id, $meta_key . '_timestamp');
    groups_delete_groupmeta($group_id, $meta_key . '_marked_by');
    
    wp_send_json_success([
        'message' => __('Content unmarked as complete for the classroom', 'bzw-theme'),
        'group_id' => $group_id,
        'lesson_id' => $lesson_id,
        'content_type' => $content_type,
        'course_id' => $course_id,
        'ld_group_id' => $ld_group_id
    ]);
}
add_action('wp_ajax_unmark_complete_for_classroom', 'unmark_complete_for_classroom_ajax');

/**
 * Check if a content item is marked as complete for a classroom.
 *
 * @param int    $group_id     The group ID.
 * @param int    $course_id    The course ID.
 * @param int    $content_id   The content ID (lesson, topic, quiz).
 * @param string $content_type The content type (lesson, step, topic, quiz).
 * @return bool True if content is complete for classroom, false otherwise.
 */
function is_lesson_complete_for_classroom($group_id, $course_id, $content_id, $content_type = 'lesson') {
    $meta_key = "group_{$group_id}_course_{$course_id}_{$content_type}_{$content_id}_complete";
    $complete = groups_get_groupmeta($group_id, $meta_key, true);
    return $complete === 'yes';
}

/**
 * Enqueue scripts for mark complete functionality.
 */
function enqueue_mark_complete_classroom_scripts() {
    // Only enqueue if user can mark complete for classroom
    if (can_mark_complete_for_classroom()) {
        // Enqueue the JavaScript
        wp_enqueue_script(
            'mark-complete-classroom', 
            get_stylesheet_directory_uri() . '/core/components/manage-educators/js/mark-complete-classroom.js', 
            ['jquery'], 
            '1.0.9', 
            true
        );
        
        // Enqueue the CSS
        wp_enqueue_style(
            'mark-complete-classroom-style',
            get_stylesheet_directory_uri() . '/core/components/manage-educators/css/mark-complete-classroom.css',
            [],
            '1.0.1'
        );
        
        // Enqueue the enhanced indicator JavaScript
        wp_enqueue_script(
            'classroom-complete-indicator',
            get_stylesheet_directory_uri() . '/core/components/manage-educators/js/classroom-complete-indicator.js',
            ['jquery'],
            '1.0.0',
            true
        );
        
        // Get URL group_id if available
        $url_group_id = isset($_GET['group_id']) ? intval($_GET['group_id']) : 0;
        
        wp_localize_script('mark-complete-classroom', 'MarkCompleteData', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('mark_complete_nonce'),
            'confirm_message' => __('Marking this lesson as complete will apply to the entire classroom. This is only for reporting and comparison purposes and will not affect individual student progress. You can also mark it as incomplete anytime. Do you want to continue?', 'bzw-theme'),
            'unmark_confirm_message' => __('Are you sure you want to unmark this lesson as complete for the entire classroom?', 'bzw-theme'),
            'success_message' => __('Lesson marked as complete for the entire classroom', 'bzw-theme'),
            'unmark_success_message' => __('Lesson unmarked as complete for the entire classroom', 'bzw-theme'),
            'error_message' => __('Error marking lesson as complete', 'bzw-theme'),
            'unmark_error_message' => __('Error unmarking lesson as complete', 'bzw-theme'),
            'user_id' => get_current_user_id(),
            'url_group_id' => $url_group_id
        ]);
    }
}
add_action('wp_enqueue_scripts', 'enqueue_mark_complete_classroom_scripts');

/**
 * Add course and group ID data attributes to mark complete button.
 *
 * @param string $button The mark complete button HTML.
 * @param array $args Button arguments.
 * @return string Modified button HTML.
 */
function add_mark_complete_classroom_data($button, $args) {
    if (!can_mark_complete_for_classroom()) {
        return $button;
    }
    
    // Get current course ID
    $course_id = learndash_get_course_id();
    if (!$course_id) {
        return $button;
    }
    
    // Get LearnDash group ID - this assumes the course is associated with a group
    $ld_group_id = 0;
    $user_id = get_current_user_id();
    $user_groups = learndash_get_users_group_ids($user_id);
    
    foreach ($user_groups as $user_group) {
        $group_courses = learndash_group_enrolled_courses($user_group);
        if (in_array($course_id, $group_courses)) {
            $ld_group_id = $user_group;
            break;
        }
    }
    
    if (!$ld_group_id) {
        return $button;
    }
    
    // Get the BuddyBoss group ID from the _sync_group_id meta
    $buddyboss_group_id = get_post_meta($ld_group_id, '_sync_group_id', true);
    
    // If BuddyBoss group ID not found, fallback to LearnDash group ID
    $group_id = !empty($buddyboss_group_id) ? $buddyboss_group_id : $ld_group_id;

    
    // Determine content type based on post type (if available)
    $content_type = 'lesson'; // Default
    global $post;
    if ($post && isset($post->post_type)) {
        if ($post->post_type === 'sfwd-topic') {
            $content_type = 'topic';
        } elseif ($post->post_type === 'sfwd-quiz') {
            $content_type = 'quiz';
        }
    }
    
    // Add data attributes to the button
    $button = str_replace(
        'class="learndash_mark_complete_button"', 
        'class="learndash_mark_complete_button mark-complete-classroom-button" data-course-id="' . esc_attr($course_id) . '" data-group-id="' . esc_attr($group_id) . '" data-ld-group-id="' . esc_attr($ld_group_id) . '" data-content-type="' . esc_attr($content_type) . '"', 
        $button
    );
    
    return $button;
}
// add_filter('learndash_mark_complete', 'add_mark_complete_classroom_data', 10, 2);

/**
 * Add the classroom completion button to lessons, topics and other content types
 * 
 * @return void
 */
function add_classroom_completion_button() {
    if (!can_mark_complete_for_classroom()) {
        return;
    }
    
    global $post;
    if (!$post) {
        return;
    }
    
    // Check if group_id was passed in URL and if it's a business group
    $url_group_id = isset($_GET['group_id']) ? intval($_GET['group_id']) : 0;
    
    // If not in URL, try to get from stored session/cookie (if function exists)
    if (!$url_group_id && function_exists('get_stored_classroom_group_id')) {
        $course_id = learndash_get_course_id($post->ID);
        if ($course_id) {
            $url_group_id = get_stored_classroom_group_id($course_id);
        }
    }
    
    // If we have a group_id and it's a business group, don't show the button
    if ($url_group_id && is_business_group($url_group_id)) {
        return;
    }
    
    // Only show on lessons, topics, and other LearnDash content types
    $supported_post_types = array('sfwd-lessons', 'sfwd-topic', 'sfwd-quiz');
    if (!in_array($post->post_type, $supported_post_types)) {
        return;
    }
    
    // Get course ID
    $course_id = learndash_get_course_id($post->ID);
    if (!$course_id) {
        return;
    }
    
    // Get LearnDash group ID
    $ld_group_id = 0;
    $user_id = get_current_user_id();
    
    if ($url_group_id) {
        // If we have a group ID from URL or storage, use that directly
        $buddyboss_group_id = $url_group_id;
        
        // Find corresponding LearnDash group ID
        $ld_group_id = get_post_meta($buddyboss_group_id, '_sync_group_id', true);
        if (!$ld_group_id) {
            // Maybe the URL provided group_id is the LearnDash group ID
            $ld_group_id = $url_group_id;
        }
    } else {
        // Otherwise use the traditional method
        $user_groups = learndash_get_users_group_ids($user_id);
        
        foreach ($user_groups as $user_group) {
            $group_courses = learndash_group_enrolled_courses($user_group);
            if (in_array($course_id, $group_courses)) {
                $ld_group_id = $user_group;
                break;
            }
        }
        
        if (!$ld_group_id) {
            return;
        }
        
        // Get the BuddyBoss group ID from the _sync_group_id meta
        $buddyboss_group_id = get_post_meta($ld_group_id, '_sync_group_id', true);
    }
    
    // If BuddyBoss group ID not found, fallback to LearnDash group ID
    $group_id = !empty($buddyboss_group_id) ? $buddyboss_group_id : $ld_group_id;
    
    // Determine content type based on post type
    $content_type = 'lesson';
    if ($post->post_type === 'sfwd-topic') {
        $content_type = 'topic';
    } elseif ($post->post_type === 'sfwd-quiz') {
        $content_type = 'quiz';
    }
    
    // Also get URL group_id if available (from query parameter)
    $url_group_id = isset($_GET['group_id']) ? intval($_GET['group_id']) : 0;
    
    // Use URL group_id if available, otherwise use the one we found
    $final_group_id = $url_group_id ? $url_group_id : $group_id;
    
    // Check if the lesson is already marked as complete for the classroom
    $is_complete = is_lesson_complete_for_classroom($final_group_id, $course_id, $post->ID, $content_type);
    
    // Output the button
    ?>
    <div class="classroom-complete-button-container" style="margin: 20px 0;">
        <button type="button" class="learndash_mark_complete_button <?php echo $is_complete ? 'unmark-complete-classroom-button' : 'mark-complete-classroom-button'; ?>" 
                data-course-id="<?php echo esc_attr($course_id); ?>" 
                data-group-id="<?php echo esc_attr($final_group_id); ?>" 
                data-ld-group-id="<?php echo esc_attr($ld_group_id); ?>"
                data-lesson-id="<?php echo esc_attr($post->ID); ?>"
                data-content-type="<?php echo esc_attr($content_type); ?>"
                data-url-group-id="<?php echo esc_attr($url_group_id); ?>"
                data-is-complete="<?php echo $is_complete ? 'true' : 'false'; ?>">
            <?php echo $is_complete ? esc_html__('mark as Uncomplete for Classroom', 'bzw-theme') : esc_html__('Mark Complete for Classroom', 'bzw-theme'); ?>
        </button>
    </div>
    <?php
}
add_action('learndash-content-tabs-after', 'add_classroom_completion_button');
add_action('learndash_content_after', 'add_classroom_completion_button');

/**
 * Override lesson access for educators and group organizers.
 * Allow them to mark any lesson as complete regardless of completion requirements.
 * 
 * @param bool    $complete    Whether the lesson is complete.
 * @param int     $user_id     The user ID.
 * @param int     $course_id   The course ID.
 * @param int     $lesson_id   The lesson ID.
 * @return bool   True if user can access/complete the lesson, false otherwise.
 */
function override_lesson_access_for_educators($complete, $user_id, $course_id, $lesson_id) {
    // If the lesson is already complete, return true
    if ($complete) {
        return true;
    }
    
    // If user can mark complete for classroom (educator or group organizer), allow access
    if (can_mark_complete_for_classroom()) {
        return true;
    }
    
    // For non-educators, return the original completion status
    return $complete;
}
add_filter('learndash_lesson_complete', 'override_lesson_access_for_educators', 10, 4);

/**
 * Force enabling mark complete button for educators and group organizers.
 * This ensures educators can mark any lesson as complete regardless of prerequisites.
 * 
 * @param bool  $can_complete  Whether the button should be enabled.
 * @param int   $user_id       The user ID.
 * @param int   $lesson_id     The lesson ID.
 * @return bool True if user can complete the lesson, false otherwise.
 */
function enable_mark_complete_for_educators($can_complete, $user_id, $lesson_id) {
    // If already can complete, return true
    if ($can_complete) {
        return true;
    }
    
    // If user is educator or group organizer, allow completing
    if (can_mark_complete_for_classroom()) {
        return true;
    }
    
    // For non-educators, return the original status
    return $can_complete;
}
add_filter('learndash_lesson_can_complete', 'enable_mark_complete_for_educators', 99, 3);

/**
 * Add "MC" indicator to lesson titles when marked as complete for classroom
 */
function add_classroom_complete_indicator_to_lesson_list($title, $post_id = null) {
    if (!can_mark_complete_for_classroom()) {
        return $title;
    }
    
    if (!$post_id) {
        global $post;
        if (!$post) {
            return $title;
        }
        $post_id = $post->ID;
    }
    
    // Only apply to LearnDash content types
    $post_type = get_post_type($post_id);
    $supported_post_types = array('sfwd-lessons', 'sfwd-topic', 'sfwd-quiz');
    if (!in_array($post_type, $supported_post_types)) {
        return $title;
    }
    
    // Get course ID
    $course_id = learndash_get_course_id($post_id);
    if (!$course_id) {
        return $title;
    }
    
    // Get group ID from URL or session
    $url_group_id = isset($_GET['group_id']) ? intval($_GET['group_id']) : 0;
    if (!$url_group_id && function_exists('get_stored_classroom_group_id')) {
        $url_group_id = get_stored_classroom_group_id($course_id);
    }
    
    // If this is a business group, don't add the indicator
    if ($url_group_id && is_business_group($url_group_id)) {
        return $title;
    }
    
    if (!$url_group_id) {
        return $title;
    }
    
    // Determine content type
    $content_type = 'lesson';
    if ($post_type === 'sfwd-topic') {
        $content_type = 'topic';
    } elseif ($post_type === 'sfwd-quiz') {
        $content_type = 'quiz';
    }
    
    // Check if marked as complete for classroom
    $is_complete = is_lesson_complete_for_classroom($url_group_id, $course_id, $post_id, $content_type);
    
    if ($is_complete) {
        $title .= ' <span class="classroom-complete-indicator" title="' . esc_attr__('Marked as Complete for Classroom', 'bzw-theme') . '">MC</span>';
    }
    
    return $title;
}

// Hook into various title filters for lesson lists - ONLY in course lesson lists
add_filter('learndash_lesson_list_title', 'add_classroom_complete_indicator_to_lesson_list', 10, 2);

// Remove other hooks to limit MC indicators to course lesson lists only
// add_filter('the_title', 'add_classroom_complete_indicator_to_lesson_list', 10, 2);
// add_filter('learndash_topic_list_title', 'add_classroom_complete_indicator_to_lesson_list', 10, 2);
// add_filter('learndash_quiz_list_title', 'add_classroom_complete_indicator_to_lesson_list', 10, 2);
// add_filter('learndash_course_navigation_lesson_title', 'add_classroom_complete_indicator_to_lesson_list', 10, 2);
// add_filter('learndash_course_navigation_topic_title', 'add_classroom_complete_indicator_to_lesson_list', 10, 2);
// add_filter('learndash_course_navigation_quiz_title', 'add_classroom_complete_indicator_to_lesson_list', 10, 2);

/**
 * Add MC indicator to LearnDash table of contents via content filter
 */
function add_classroom_complete_indicator_to_toc($content) {
    if (!can_mark_complete_for_classroom()) {
        return $content;
    }

    // Retrieve the global post object
    global $post;
    if (!is_a($post, 'WP_Post') || $post->post_type !== 'sfwd-courses') {
        return $content;
    }

    // Get course ID
    $course_id = $post->ID;

    // Get group ID from URL or session
    $url_group_id = isset($_GET['group_id']) ? intval($_GET['group_id']) : 0;
    if (!$url_group_id && function_exists('get_stored_classroom_group_id')) {
        $url_group_id = get_stored_classroom_group_id($course_id);
    }

    if (!$url_group_id) {
        return $content;
    }
    
    // If this is a business group, don't add indicators
    if (is_business_group($url_group_id)) {
        return $content;
    }

    // Get all lessons, topics, and quizzes for this course
    $course_lessons = learndash_get_course_lessons_list($course_id);
    $content_to_check = array();

    // Add lessons
    if (!empty($course_lessons)) {
        foreach ($course_lessons as $lesson) {
            $content_to_check[] = array(
                'id' => $lesson['post']->ID,
                'type' => 'lesson'
            );
            
            // Add topics for each lesson
            $lesson_topics = learndash_get_topic_list($lesson['post']->ID, $course_id);
            if (!empty($lesson_topics)) {
                foreach ($lesson_topics as $topic) {
                    $content_to_check[] = array(
                        'id' => $topic->ID,
                        'type' => 'topic'
                    );
                }
            }
            
            // Add quizzes for each lesson
            $lesson_quizzes = learndash_get_lesson_quiz_list($lesson['post']->ID, null, $course_id);
            if (!empty($lesson_quizzes)) {
                foreach ($lesson_quizzes as $quiz) {
                    $content_to_check[] = array(
                        'id' => $quiz['post']->ID,
                        'type' => 'quiz'
                    );
                }
            }
        }
    }
    
    // Add course-level quizzes
    $course_quizzes = learndash_get_course_quiz_list($course_id);
    if (!empty($course_quizzes)) {
        foreach ($course_quizzes as $quiz) {
            $content_to_check[] = array(
                'id' => $quiz['post']->ID,
                'type' => 'quiz'
            );
        }
    }
    
    // Add MC indicators to titles in the content
    foreach ($content_to_check as $item) {
        $is_complete = is_lesson_complete_for_classroom($url_group_id, $course_id, $item['id'], $item['type']);
        
        if ($is_complete) {
            $title = get_the_title($item['id']);
            $title_with_indicator = $title . ' <span class="classroom-complete-indicator" title="' . esc_attr__('Marked as Complete for Classroom', 'bzw-theme') . '">MC</span>';
            
            // Replace the title in the content
            $content = str_replace('>' . esc_html($title) . '<', '>' . $title_with_indicator . '<', $content);
            $content = str_replace('">' . esc_html($title) . '</a>', '">' . $title_with_indicator . '</a>', $content);
        }
    }
    
    return $content;
}
add_filter('the_content', 'add_classroom_complete_indicator_to_toc', 10, 2);

/**
 * Add debug information for testing (remove in production)
 */
function debug_classroom_complete_status() {
    if (!can_mark_complete_for_classroom() || !isset($_GET['debug_mc'])) {
        return;
    }
    
    echo '<div style="background: #f0f0f0; padding: 10px; margin: 10px 0; border: 1px solid #ccc;">';
    echo '<h4>Debug: Classroom Complete Status</h4>';
    
    $course_id = get_queried_object_id();
    $url_group_id = isset($_GET['group_id']) ? intval($_GET['group_id']) : 0;
    
    echo '<p><strong>Course ID:</strong> ' . $course_id . '</p>';
    echo '<p><strong>Group ID:</strong> ' . $url_group_id . '</p>';
    echo '<p><strong>User can mark complete:</strong> ' . (can_mark_complete_for_classroom() ? 'Yes' : 'No') . '</p>';
    
    if ($course_id && $url_group_id) {
        $lessons = learndash_get_course_lessons_list($course_id);
        if (!empty($lessons)) {
            echo '<p><strong>Lesson completion status:</strong></p>';
            echo '<ul>';
            foreach ($lessons as $lesson) {
                $is_complete = is_lesson_complete_for_classroom($url_group_id, $course_id, $lesson['post']->ID, 'lesson');
                echo '<li>' . esc_html($lesson['post']->post_title) . ': ' . ($is_complete ? 'Complete' : 'Not Complete') . '</li>';
            }
            echo '</ul>';
        }
    }
    
    echo '</div>';
}
add_action('wp_footer', 'debug_classroom_complete_status');

function register_lesson_status_endpoint() {
    register_rest_route('lesson-status/v1', '/check', array(
        'methods' => 'GET',
        'callback' => 'check_lesson_status',
        'permission_callback' => '__return_true',
    ));
}
add_action('rest_api_init', 'register_lesson_status_endpoint');

function check_lesson_status($request) {
    $lesson_id = $request->get_param('lesson_id');
    $group_id = isset($_GET['group_id']) ? intval($_GET['group_id']) : 0;

    if (!$lesson_id || !$group_id) {
        return new WP_Error('missing_params', 'Missing required parameters', array('status' => 400));
    }

    $course_id = learndash_get_course_id($lesson_id);
    if (!$course_id) {
        return new WP_Error('invalid_lesson', 'Invalid lesson ID', array('status' => 400));
    }

    // Check custom group meta for completion status
    $meta_key = "group_{$group_id}_course_{$course_id}_lesson_{$lesson_id}_complete";
    $is_complete = groups_get_groupmeta($group_id, $meta_key, true) === 'yes';

    return rest_ensure_response(array('is_complete' => $is_complete));
}

/**
 * Enqueue the script to dynamically add the "MC" indicator to lesson titles
 */
function enqueue_add_mc_indicator_script() {
    // Check if this is a business group - if so, don't enqueue scripts
    $url_group_id = isset($_GET['group_id']) ? intval($_GET['group_id']) : 0;
    
    if ($url_group_id && is_business_group($url_group_id)) {
        return;
    }
    
    // We want this script to run on any page that has the course lessons list
    
    global $post;
    
    // We'll pass course ID, but the group ID will be determined by the JS 
    // from the Mark Complete/Uncomplete button that's already on the page
    $course_id = 0;
    if ($post && $post->ID) {
        $course_id = learndash_get_course_id($post->ID);
        if (!$course_id && $post->post_type === 'sfwd-courses') {
            $course_id = $post->ID;
        }
    }
    
    // We'll get completed lessons via AJAX in the JS after finding the group ID from buttons
    $completed_lessons = [];
    
    wp_enqueue_style(
        'mc-indicator-style',
        get_stylesheet_directory_uri() . '/core/components/manage-educators/css/mc-indicator.css',
        [],
        '1.0.0'
    );
    
    wp_enqueue_script(
        'add-mc-indicator',
        get_stylesheet_directory_uri() . '/core/components/manage-educators/js/add-mc-indicator.js',
        ['jquery'],
        '1.0.1',
        true
    );

    wp_localize_script('add-mc-indicator', 'MCData', [
        'courseId' => $course_id,
    ]);
}
add_action('wp_enqueue_scripts', 'enqueue_add_mc_indicator_script');

/**
 * AJAX handler to get completed lessons for a specific group and course
 */
function get_completed_lessons_ajax() {
    $course_id = isset($_POST['course_id']) ? intval($_POST['course_id']) : 0;
    $group_id = isset($_POST['group_id']) ? intval($_POST['group_id']) : 0;
    
    if (!$course_id || !$group_id) {
        wp_send_json_error(['message' => __('Missing required data', 'bzw-theme')]);
    }
    
    // Check if this is a business group - if so, return empty result
    if (is_business_group($group_id)) {
        wp_send_json_success([]);
    }
    
    // Get all lessons for this course
    $course_lessons = learndash_get_course_lessons_list($course_id);
    $completed_lessons = [];
    
    if (!empty($course_lessons)) {
        foreach ($course_lessons as $lesson) {
            $lesson_id = $lesson['post']->ID;
            $meta_key = "group_{$group_id}_course_{$course_id}_lesson_{$lesson_id}_complete";
            
            if (groups_get_groupmeta($group_id, $meta_key, true) === 'yes') {
                $completed_lessons[] = [
                    'id' => $lesson_id,
                    'title' => $lesson['post']->post_title,
                    'slug' => $lesson['post']->post_name
                ];
            }
        }
    }
    
    wp_send_json_success($completed_lessons);
}
add_action('wp_ajax_get_completed_lessons', 'get_completed_lessons_ajax');
add_action('wp_ajax_nopriv_get_completed_lessons', 'get_completed_lessons_ajax');

/**
 * Hide the original "Mark Complete" button for educators who are not admins
 * This will apply a CSS rule to hide the regular LearnDash Mark Complete button
 * but keep the "Mark Complete for Classroom" button visible
 */
function hide_regular_mark_complete_for_educators() {
    // Only apply this to users who have the educator role but not administrator role
    if (!is_user_logged_in()) {
        return;
    }
    
    $user = wp_get_current_user();
    
    // If user is an admin, don't hide anything
    if (in_array('administrator', (array) $user->roles)) {
        return;
    }
    
    // Check if user is an educator or group leader
    $is_educator = in_array('educator', (array) $user->roles) || 
                  (function_exists('is_educator') && is_educator()) || 
                  in_array('group_leader', (array) $user->roles);
    
    if ($is_educator) {
        // Add inline CSS to hide the default LearnDash Mark Complete button
        $css = '
            /* Hide the default LearnDash Mark Complete button for educators */
            .learndash_mark_complete_button:not(.mark-complete-classroom-button):not(.unmark-complete-classroom-button) {
                display: none !important;
            }
            .ld-file-upload{
            display: none !important;
            }
        ';
        
        wp_add_inline_style('mark-complete-classroom-style', $css);
    }
}
add_action('wp_enqueue_scripts', 'hide_regular_mark_complete_for_educators', 20); // Priority 20 to ensure it runs after the main styles are loaded
