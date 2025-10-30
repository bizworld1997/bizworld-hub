<?php 

/* Quiz Progress */

/**
 * Check if any student in a specific group has started a quiz
 *
 * @param int $quiz_id The Quiz ID to check
 * @param int $group_id The Group ID to check
 * @return bool Whether any student has started the quiz
 */
function assessment_has_progress_in_group($quiz_id, $group_id) {
    global $wpdb;
    
    // Get all students in the group
    $group_users = learndash_get_groups_user_ids($group_id);
    
    // If no users in group, return false
    if (empty($group_users)) {
        return false;
    }
    
    // Filter out non-students
    $student_ids = array();
    foreach ($group_users as $user_id) {
        if (learndash_is_group_leader_user($user_id) || user_can($user_id, 'administrator')) {
            continue;
        }
        $student_ids[] = $user_id;
    }
    
    // If no students in group, return false
    if (empty($student_ids)) {
        return false;
    }
    
    // Convert array of user IDs to comma-separated string for the SQL query
    $student_ids_string = implode(',', $student_ids);
    
    // Check the user meta table for quiz progress
    $progress_exists = $wpdb->get_var($wpdb->prepare("
        SELECT EXISTS (
            SELECT 1 
            FROM {$wpdb->prefix}learndash_user_activity
            WHERE user_id IN ({$student_ids_string})
            AND post_id = %d
            AND activity_type = 'quiz'
            LIMIT 1
        )
    ", $quiz_id));
    
    return (bool) $progress_exists;
}

/**
 * Check if the final quiz is enabled for a specific group
 *
 * @param int $quiz_id The Quiz ID to check
 * @param int $group_id The Group ID to check
 * @return bool Whether the quiz is enabled for the specified group
 */
function is_final_assessment_enabled_for_specific_classroom($quiz_id, $group_id) {
    $user_id = get_current_user_id();
    $ld_group_id = bp_ld_sync( 'buddypress' )->helpers->getLearndashGroupId( $group_id );
    
    // Check if user has access to this group
    if (is_educator() || is_bzw_admin() || learndash_is_user_in_group($user_id, $ld_group_id)) {
        // Simply check if the quiz is enabled via meta value
        $quiz_enabled = get_post_meta($quiz_id, 'final_quiz_enable_' . $group_id, true);
        return $quiz_enabled === 'yes';
    }
    
    return false;
}
/* $quiz_id = 77736;
$group_id = 731;
$ld_group_id = bp_ld_sync( 'buddypress' )->helpers->getLearndashGroupId( $group_id );
echo '<pre>';
echo $ld_group_id;
var_dump( is_final_assessment_enabled_for_specific_classroom($quiz_id, $group_id) );
echo '</pre>'; */

$user = wp_get_current_user();
$user_roles = $user->roles;

// if (!in_array('cohort_student', $user_roles) && !in_array('mentor', $user_roles)) {
//     run_the_filter();
// }

function run_the_filter(){
    add_filter('buddyboss_learndash_content', 'final_assessment_template_content', 50, 2);
}
/**
 * Display Quiz not accessible content on quiz single page
 *
 * @since V2
 */
function final_assessment_template_content($content, $post) {
    if (empty($post->post_type)) {
        return $content;
    }

    $quiz_enabled_for_user = false;

    if(current_user_can('administrator')) $quiz_enabled_for_user = true;

    // Check if we're inside the main loop in a single post page.
    if ($post->post_type == 'sfwd-quiz') {
        $quiz_id = get_the_ID();
        $user_id = get_current_user_id();
        $is_assessment = is_assessment_quiz($quiz_id);       
        
        if ($is_assessment && is_student()) {
            $assessment_id = $quiz_id;
            $quiz_enabled = is_assessment_accessible_for_user($assessment_id, $user_id);

            if ($quiz_enabled) {
                $quiz_enabled_for_user = true;
            }
        }
            
        // If quiz is not enabled for any of user's groups, show message
        if (!$quiz_enabled_for_user) {
            if (!defined('ABSPATH')) {
                exit; // Exit if accessed directly.
            }

            // Generate the message
            $message = sprintf('<span class="ld-display-label">%s</span>', 
                __('Final Assessment not yet available', 'bzw-theme')
            );

            $button = false;
            if ((!isset($course_id)) || (empty($course_id))) {
                $course_id = learndash_get_course_id($quiz_id);
            }
            
            if (!empty($course_id)) {
                $button = array(
                    'url' => get_permalink($course_id),
                    'label' => learndash_get_label_course_step_back(
                        learndash_get_post_type_slug('course')
                    ),
                    'icon' => 'arrow-left',
                    'icon-location' => 'left',
                );
            }

            ob_start(); // Start output buffering
            ?>
            <div class="learndash-wrapper">
                <?php
                learndash_get_template_part(
                    'modules/alert.php',
                    array(
                        'type' => 'info',
                        'icon' => 'calendar',
                        'button' => $button,
                        'message' => $message,
                    ),
                    true
                );
                ?>
            </div>
            <?php
            $content = ob_get_clean(); // Store buffer in variable and clean it
        }
        
    }

    return $content;
}

function update_final_assessment_meta(){
	check_ajax_referer('assessment_enable_nonce', 'security'); 
	
	$quiz_id = intval($_POST['assessment_id']);
	$group_id = intval($_POST['group_id']);
	$meta_value = sanitize_text_field($_POST['meta_value']);
	$meta_boolean_value = intval($_POST['meta_boolean_value']);
	
	// Update the meta value
	update_post_meta($quiz_id, 'final_quiz_enable_' . $group_id, $meta_value);
    update_post_meta($quiz_id, 'quiz_enabled', $meta_boolean_value);

	// Retrieve assessment and classroom names
	$assessment_name = get_the_title($quiz_id);
	$classroom_name = get_the_title($group_id);

    //error_log('$quiz_id : ' . $quiz_id);
    //error_log('$group_id : ' . $group_id);
    //error_log('$meta_value : ' . $meta_value);
    //error_log('meta_boolean_value : ' . $meta_boolean_value);
	// Create messages based on the action
	$message = $meta_value === 'yes' 
		? sprintf(__('%s has been enabled successfully for the %s Classroom', 'bzw-theme'), $assessment_name, $classroom_name)
		: sprintf(__('%s has been disabled successfully for the %s Classroom', 'bzw-theme'), $assessment_name, $classroom_name);

	wp_send_json_success(array('message' => $message));
}

add_action('wp_ajax_update_final_assessment_meta', 'update_final_assessment_meta');


/**
 * Handle quiz deletion from admin area and update group meta
 * 
 * @param int $post_id The ID of the post being deleted
 */
function update_group_meta_on_quiz_deletion($post_id) {
    // Check if the post being deleted is a LearnDash quiz
    if (get_post_type($post_id) !== 'sfwd-quiz') {
        return;
    }

    delete_post_meta($post_id, 'assessment_classrooms', true);

    // Find groups that have this quiz in their final_quiz_group meta
    $args = array(
        'post_type' => 'groups', // Adjust this to match your group post type
        'meta_key' => 'final_quiz_group',
        'meta_compare' => 'EXISTS'
    );

    $group_query = new WP_Query($args);

    if ($group_query->have_posts()) {
        while ($group_query->have_posts()) {
            $group_query->the_post();
            $group_id = get_the_ID();

            // Get existing quiz IDs
            $existing_quiz_ids = get_post_meta($group_id, 'final_quiz_group', true);

            // Ensure $existing_quiz_ids is an array
            if (!is_array($existing_quiz_ids)) {
                $existing_quiz_ids = [];
            }

            // Remove the deleted quiz ID from the array
            $existing_quiz_ids = array_filter($existing_quiz_ids, function($id) use ($post_id) {
                return $id !== $post_id;
            });

            // Update the meta with the filtered array
            update_post_meta($group_id, 'final_quiz_group', array_values($existing_quiz_ids));
        }

        // Reset post data
        wp_reset_postdata();
    }
}

add_action('delete_post', 'update_group_meta_on_quiz_deletion', 10, 1);

/**
 * Additional hook to catch bulk deletions in admin
 * 
 * @param string $post_type The type of post being deleted
 * @param array $post_ids Array of post IDs being deleted
 */
function update_group_meta_on_bulk_quiz_deletion($post_type, $post_ids) {
    if ($post_type !== 'sfwd-quiz') {
        return;
    }

    // Process each deleted quiz
    foreach ($post_ids as $post_id) {
        update_group_meta_on_quiz_deletion($post_id);
    }
}

add_action('bulk_delete_post', 'update_group_meta_on_bulk_quiz_deletion', 10, 2);

//add_action('bp_init', 'asses');

function asses(){
    $user_id = get_current_user_id();
    $classroom_id = get_student_classroom_for_year($user_id);

    $post_assessments = get_post_assessments($classroom_id);
    if (!empty($post_assessments)) {

        $ld_group_id = bp_ld_sync( 'buddypress' )->helpers->getLearndashGroupId( $classroom_id );
        $group_courses = learndash_group_enrolled_courses($ld_group_id);
    
        $all_courses_completed = false;
        foreach ($group_courses as $course_id) {

            if (learndash_course_completed($user_id, $course_id)) {
                $all_courses_completed = true;
                //echo 'completed';
                break;
            }else{
                //echo 'not completed';
            }
        }
        if ($all_courses_completed) {
            $assessment = $post_assessments[0];
            echo '<pre>';
            var_dump( $assessment["permalink"] );
            echo '</pre>';
            echo 'should be redireted to post assessment';
        }
    }

}

function debug_assessment_redirection() {
    $user_id = get_current_user_id();
    $classroom_id = get_student_classroom_for_year($user_id);
    $pre_assessments = get_pre_assessments($classroom_id);

    foreach ($pre_assessments as $assessment) {
        $quiz_id = $assessment['id'];

        echo 'Pre Assessment : <br>' ;
        // Alternative methods to check quiz completion
        try {

    /*             // Method 2: Global wpdb query
            global $wpdb;
            $activity = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT * FROM {$wpdb->prefix}learndash_user_activity 
                    WHERE user_id = %d 
                    AND post_id = %d 
                    AND activity_type = 'quiz'",
                    $user_id,
                    $quizz
                )
            );
            echo 'Quiz Activity: <pre>';
            print_r($activity);
            echo '</pre>';

            // Method 3: LearnDash built-in function
            $completed = learndash_user_quiz_has_completed($user_id, $quizz);
            echo 'learndash_user_quiz_has_completed: <pre>';
            var_dump($completed);
            echo '</pre>';

            $check_user_proggress = check_user_quiz_progress($user_id, $quiz_id);

            echo 'check_user_proggress : ';
            echo '<pre>';
            var_dump( $check_user_proggress );
            echo '</pre>';

            // Method 4: Manually check progress
            $quiz_progress = learndash_user_quiz_progress($user_id, $quizz);
            echo 'Quiz Progress: <pre>';
            print_r($quiz_progress);
            echo '</pre>';
 */
            echo '<pre>';
            var_dump( user_has_completed_quiz($user_id, $quiz_id) );
            echo '</pre>';

        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    echo 'Post Assessment : <br>' ;

    $post_assessments = get_post_assessments($classroom_id);
    foreach ($post_assessments as $assessment) {
        $quiz_id = $assessment['id'];

        // Alternative methods to check quiz completion
        try {
           
            /* // Method 2: Global wpdb query
            global $wpdb;
            $activity = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT * FROM {$wpdb->prefix}learndash_user_activity 
                    WHERE user_id = %d 
                    AND post_id = %d 
                    AND activity_type = 'quiz'",
                    $user_id,
                    $quizz
                )
            );
            echo 'Quiz Activity: <pre>';
            print_r($activity);
            echo '</pre>';

            // Method 3: LearnDash built-in function
            $completed = learndash_user_quiz_has_completed($user_id, $quizz);
            echo 'learndash_user_quiz_has_completed: <pre>';
            var_dump($completed);
            echo '</pre>';

            $check_user_proggress = check_user_quiz_progress($user_id, $quiz_id);

            echo 'check_user_proggress : ';
            echo '<pre>';
            var_dump( $check_user_proggress );
            echo '</pre>';

            // Method 4: Manually check progress
            $quiz_progress = learndash_user_quiz_progress($user_id, $quizz);
            echo 'Quiz Progress: <pre>';
            print_r($quiz_progress);
            echo '</pre>'; */

            // Method 5: Manually check progress
            /* $quiz_progress_user = learndash_user_get_quiz_progress($user_id, $quizz);
            echo 'User Quiz Progress: <pre>';
            print_r($quiz_progress_user);
            echo '</pre>'; */
            echo '<pre>';
            var_dump( user_has_completed_quiz($user_id, $quiz_id) );
            echo '</pre>';
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }
}

function check_user_quiz_progress($user_id, $quiz_id) {
    $quiz_data = LDLMS_User_Quiz_Resume::get_user_quiz_resume_activity($user_id, $quiz_id, 0, 0, true);
    
    if (!empty($quiz_data) && isset($quiz_data->activity_meta['reviewBox'])) {
        return !empty($quiz_data->activity_meta['reviewBox']);
    }
    
    return false;
}

function user_has_completed_quiz($user_id, $quiz_id){
    $quiz_progress_user = learndash_user_get_quiz_progress($user_id, $quiz_id);
    if(!empty($quiz_progress_user)){
        return true;
    }

    return false;

}

//add_action('bp_init', 'debug_assessment_redirection');

/* Redirection */

function redirect_to_assessment1() {
    // Check if we're on a quiz page to avoid redirection
    if (is_singular('sfwd-quiz')) {
        return;
    }

    $user_id = get_current_user_id();

    // Check if user is a student
    if (!is_student()) {
        return;
    }

    // Get student's classroom for the current year
    $classroom_id = get_student_classroom_for_year($user_id);
    
    if (!$classroom_id) {
        return;
    }

    // Check pre-assessments
    $pre_assessments = get_pre_assessments($classroom_id);
    
    if (!empty($pre_assessments)) {
        foreach ($pre_assessments as $assessment) {
            $pre_assessment_id = $assessment['id'];           
            // If pre-assessment is not completed, redirect to it
            if (!user_has_completed_quiz($user_id, $pre_assessment_id)) {
                wp_redirect(get_permalink($pre_assessment_id));
                exit;
            }
        }
    }

    // Handle post-assessment redirection
   /*  $post_assessments = get_post_assessments($classroom_id);
    if (!empty($post_assessments)) {
        $ld_group_id = bp_ld_sync('buddypress')->helpers->getLearndashGroupId($classroom_id);
        $group_courses = learndash_group_enrolled_courses($ld_group_id);
        
        // Track if all courses are completed
        $all_courses_completed = true;
        foreach ($group_courses as $course_id) {
            if (!learndash_course_completed($user_id, $course_id)) {
                $all_courses_completed = false;
                break;
            }
        }

        // If all courses are completed and post-assessment is not taken
        if ($all_courses_completed) {
            $post_assessment = $post_assessments[0];
            $post_assessment_id = $post_assessment['id'];
            
            // Get the direct URL of the post-assessment, not tied to any specific course
            $post_assessment_url = $post_assessment["permalink"]; 
            
            // Check if current page is NOT the post-assessment page
            if (!user_has_completed_quiz($user_id, $post_assessment_id)) {
                wp_redirect($post_assessment_url);
                exit;
            }
        }
    } */
   // Handle post-assessments
   $post_assessments = get_post_assessments($classroom_id);
   if (!empty($post_assessments)) {
       // Get the first post-assessment
       $post_assessment = $post_assessments[0];
       $post_assessment_id = $post_assessment['id'];

       // Check if the post-assessment is enabled for the classroom
       if (is_final_assessment_enabled_for_specific_classroom($post_assessment_id, $classroom_id)) {
           // Check if the post-assessment is not already completed
           if (!user_has_completed_quiz($user_id, $post_assessment_id)) {
               wp_redirect(get_permalink($post_assessment_id));
               exit;
           }
       }
   }
}

add_action('template_redirect', 'redirect_to_assessment1');

function redirect_to_assessment() {
    // Avoid redirection on quiz pages
    if (is_singular('sfwd-quiz')) {
        return;
    }

    $user_id = get_current_user_id();

    // Check if the user is a student
    if (!is_student()) {
        return;
    }

    // Get the student's classroom for the current year
    $classroom_id = get_student_classroom_for_year($user_id);
    if (!$classroom_id) {
        return;
    }

    // Handle pre-assessments first
    $pre_assessments = get_pre_assessments($classroom_id);
    if (!empty($pre_assessments)) {
        foreach ($pre_assessments as $assessment) {
            $pre_assessment_id = $assessment['id'];

            // If pre-assessment is not completed, redirect to it (this takes priority)
            if (!user_has_completed_quiz($user_id, $pre_assessment_id)) {
                error_log("[BZW] Redirecting user {$user_id} to pre-assessment {$pre_assessment_id}");
                wp_redirect(get_permalink($pre_assessment_id));
                exit;
            }
        }
    }

    // Once pre-assessments are completed, handle post-assessments
    $post_assessments = get_post_assessments($classroom_id);
    if (!empty($post_assessments)) {
        // Get the first post-assessment
        $post_assessment = $post_assessments[0];
        $post_assessment_id = $post_assessment['id'];

        // Check if the post-assessment is enabled for this classroom
        $is_enabled = is_final_assessment_enabled_for_specific_classroom($post_assessment_id, $classroom_id);
        error_log("[BZW] Post-assessment {$post_assessment_id} enabled for classroom {$classroom_id}: " . ($is_enabled ? 'YES' : 'NO'));
        
        if ($is_enabled) {
            // Get meta value for debugging
            $meta_value = get_post_meta($post_assessment_id, 'final_quiz_enable_' . $classroom_id, true);
            error_log("[BZW] Meta value 'final_quiz_enable_{$classroom_id}' for quiz {$post_assessment_id}: {$meta_value}");
            
            // Check if the post-assessment is not already completed
            $is_completed = user_has_completed_quiz($user_id, $post_assessment_id);
            error_log("[BZW] User {$user_id} has completed post-assessment {$post_assessment_id}: " . ($is_completed ? 'YES' : 'NO'));
            
            if (!$is_completed) {
                error_log("[BZW] Redirecting user {$user_id} to post-assessment {$post_assessment_id}");
                wp_redirect(get_permalink($post_assessment_id));
                exit;
            }
        }
    }
}

add_action('template_redirect', 'redirect_to_assessment');


add_action('learndash_course_completed', function($args) {
    //error_log('------- START Course Completed Redirect Check -------');
    
    // Check if args is set and contains user
    if (!isset($args['user']) || !$args['user']) {
        //error_log('ERROR: No user found in args');
        return;
    }

    $user_id = $args['user']->ID;
    //error_log("User ID: $user_id");

    // Check if user is a student
    if (!function_exists('is_student')) {
        //error_log('ERROR: is_student() function does not exist');
        return;
    }

    if (!is_student()) {
        //error_log('User is not a student');
        return;
    }

    if (!is_active_student($user_id)) {
        //error_log('User is not an active student');
        return;
    }

    // Get student's classroom for the current year
    $classroom_id = get_student_classroom_for_year($user_id);
    
    if (!$classroom_id) {
        //error_log('No classroom ID found');
        return;
    }
    //error_log("Classroom ID: $classroom_id");

    // Get post-assessments for the classroom
    $post_assessments = get_post_assessments($classroom_id);
    
    if (empty($post_assessments)) {
        //error_log('No post-assessments found');
        return;
    }
    //error_log('Post Assessments found: ' . print_r($post_assessments, true));

    // Get the LearnDash group for this classroom
    try {
        $ld_group_id = bp_ld_sync('buddypress')->helpers->getLearndashGroupId($classroom_id);
        //error_log("LearnDash Group ID: $ld_group_id");
    } catch (Exception $e) {
        //error_log('ERROR getting LearnDash Group ID: ' . $e->getMessage());
        return;
    }

    $group_courses = learndash_group_enrolled_courses($ld_group_id);
    //error_log('Group Courses: ' . print_r($group_courses, true));

    // Track if all courses are completed
    $all_courses_completed = true;
    foreach ($group_courses as $group_course_id) {
        $course_status = learndash_course_status($group_course_id, $user_id);
        //error_log("Course $group_course_id Status: $course_status");
        
        if ($course_status !== __('Completed', 'learndash')) {
            $all_courses_completed = false;
            //error_log("Course $group_course_id is NOT completed");
            break;
        }
    }

    // If all courses are completed
    if ($all_courses_completed) {
        //error_log('All courses are completed');
        
        $post_assessment = $post_assessments[0];
        $post_assessment_id = $post_assessment['id'];
        //error_log("Post Assessment ID: $post_assessment_id");
        
        // Manually construct the direct URL
        $correct_assessment_url = home_url('/quizzes/' . get_post_field('post_name', $post_assessment_id));
        //error_log("Manually Constructed Assessment URL: $correct_assessment_url");
        
        // Check if post-assessment is not completed
        $is_quiz_completed = user_has_completed_quiz($user_id, $post_assessment_id);
        //error_log("Is Quiz Completed: " . ($is_quiz_completed ? 'Yes' : 'No'));
        
        if (!$is_quiz_completed) {
            // Store the redirection in a transient to prevent multiple redirects
            $transient_key = 'post_assessment_redirect_' . $user_id;
            
            if (!get_transient($transient_key)) {
                // Set a transient to prevent repeated redirects
                set_transient($transient_key, true, 60); // Expire after 60 seconds
                
                //error_log('Attempting to redirect to: ' . $correct_assessment_url);
                
                // Redirect to the post-assessment
                wp_redirect($correct_assessment_url);
                exit;
            } else {
                //error_log('Redirection prevented by transient');
            }
        }
    } else {
        //error_log('Not all courses are completed');
    }

    //error_log('------- END Course Completed Redirect Check -------');
});


function get_assessment_classrooms($assessment_id) {
    // Retrieve the assessment_classrooms meta field for the given assessment
    $classroom_ids = get_post_meta($assessment_id, 'assessment_classrooms', true);

    // Ensure the result is always an array
    return is_array($classroom_ids) ? $classroom_ids : array();
}

function get_classroom_assessments($group_id) {
    // Get the group type and grade
    $group_type = bp_groups_get_group_type($group_id);
    $group_grade = groups_get_groupmeta($group_id, 'classroom_grade');

    // Pre-Assessment Query
    $pre_assessment_args = array(
        'post_type' => 'sfwd-quiz',
        'posts_per_page' => -1,
        'tax_query' => array(
            array(
                'taxonomy' => 'pre_assessment_program',
                'field' => 'slug',
                'terms' => $group_type
            )
        )
    );

    $pre_assessment_query = new WP_Query($pre_assessment_args);
    $pre_assessments = array();

    if ($pre_assessment_query->have_posts()) {
        while ($pre_assessment_query->have_posts()) {
            $pre_assessment_query->the_post();
            $assessment_id = get_the_ID();
            $questions = learndash_get_quiz_questions($assessment_id);

            $pre_assessments[] = array(
                'id' => $assessment_id,
                'title' => get_the_title(),
                'permalink' => get_permalink($assessment_id),
                'grade' => $group_grade,
                'program' => $group_type,
                'total_questions' => count($questions),
                'assessment_type' => 'pre'
            );
        }
        wp_reset_postdata();
    }

    // Post-Assessment Query
    $post_assessment_args = array(
        'post_type' => 'sfwd-quiz',
        'posts_per_page' => -1,
        'tax_query' => array(
            array(
                'taxonomy' => 'post_assessment_program',
                'field' => 'slug',
                'terms' => $group_type
            )
        )
    );

    $post_assessment_query = new WP_Query($post_assessment_args);
    $post_assessments = array();

    if ($post_assessment_query->have_posts()) {
        while ($post_assessment_query->have_posts()) {
            $post_assessment_query->the_post();
            $assessment_id = get_the_ID();
            $questions = learndash_get_quiz_questions($assessment_id);

            $post_assessments[] = array(
                'id' => $assessment_id,
                'title' => get_the_title(),
                'permalink' => get_permalink($assessment_id),
                'grade' => $group_grade,
                'program' => $group_type,
                'total_questions' => count($questions),
                'assessment_type' => 'post'
            );
        }
        wp_reset_postdata();
    }

    // Combine and return both pre and post assessments
    return array(
        'pre_assessments' => $pre_assessments,
        'post_assessments' => $post_assessments
    );
}

function get_pre_assessments($group_id) {
    // Get the group type
    $group_type = bp_groups_get_group_type($group_id);
    $group_grade = groups_get_groupmeta($group_id, 'classroom_grade');

    // Pre-Assessment Query
    $pre_assessment_args = array(
        'post_type' => 'sfwd-quiz',
        'posts_per_page' => -1,
        'tax_query' => array(
            array(
                'taxonomy' => 'pre_assessment_program',
                'field' => 'slug',
                'terms' => $group_type
            )
        )
    );

    $pre_assessment_query = new WP_Query($pre_assessment_args);
    $pre_assessments = array();

    if ($pre_assessment_query->have_posts()) {
        while ($pre_assessment_query->have_posts()) {
            $pre_assessment_query->the_post();
            $assessment_id = get_the_ID();
            $questions = learndash_get_quiz_questions($assessment_id);

            $pre_assessments[] = array(
                'id' => $assessment_id,
                'title' => get_the_title(),
                'permalink' => get_permalink($assessment_id),
                'grade' => $group_grade,
                'program' => $group_type,
                'total_questions' => count($questions)
            );
        }
        wp_reset_postdata();
    }

    return $pre_assessments;
}

function get_post_assessments($group_id) {
    // Get the group type
    $group_type = bp_groups_get_group_type($group_id);
    $group_grade = groups_get_groupmeta($group_id, 'classroom_grade');

    // Post-Assessment Query
    $post_assessment_args = array(
        'post_type' => 'sfwd-quiz',
        'posts_per_page' => -1,
        'tax_query' => array(
            array(
                'taxonomy' => 'post_assessment_program',
                'field' => 'slug',
                'terms' => $group_type
            )
        )
    );

    $post_assessment_query = new WP_Query($post_assessment_args);
    $post_assessments = array();

    if ($post_assessment_query->have_posts()) {
        while ($post_assessment_query->have_posts()) {
            $post_assessment_query->the_post();
            $assessment_id = get_the_ID();
            $questions = learndash_get_quiz_questions($assessment_id);

            $post_assessments[] = array(
                'id' => $assessment_id,
                'title' => get_the_title(),
                'permalink' => get_permalink($assessment_id),
                'grade' => $group_grade,
                'program' => $group_type,
                'total_questions' => count($questions)
            );
        }
        wp_reset_postdata();
    }

    return $post_assessments;
}


//Print
add_action('wp_ajax_print_final_quiz', 'bzw_ajax_print_final_quiz');
add_action('wp_ajax_delete_pdf_file', 'delete_quiz_pdf_file');
add_action('wp_ajax_nopriv_delete_pdf_file', 'delete_quiz_pdf_file');
/**
 * Print the final quiz ajax request
 *
 * @since V2
 */
function bzw_ajax_print_final_quiz() {

	global $wpdb;
   
    if (isset($_POST['payload']) && $_POST['payload'] == 'print_final_quiz' && $_POST['final_quiz']) {

        check_ajax_referer('bzw_nonce', 'security');

        require_once BZW_DEP . 'BZWpdf.php';

		ob_start(); // Start output buffering

        $final_quiz = intval($_POST['final_quiz']);

        $final_quiz_questions = learndash_get_quiz_questions($final_quiz);

		echo '<header id="quiz-title" 
		style="color: #fff;
		font-weight: bolder;
		background-color: #0e0f53;
		text-align: center;
		line-height: 24px;
		margin: -30px -30px 30px;
		padding: 17px 30px;
		"> '. esc_html(get_the_title($final_quiz)) . '</header>';

        foreach ($final_quiz_questions as $final_quiz_question) {

            $question_id = learndash_get_question_post_by_pro_id($final_quiz_question);

            $question_post = get_post($question_id);

            if ($question_post) {
                $question_title = esc_html($question_post->post_title);
                $question_content = apply_filters('the_content', $question_post->post_content);

                echo '<div class="question-container">';
                echo '<h2 style="color: #0e0f53;">' . $question_title . '</h2>';
                // echo '<div style="color: #f7941d; font-weight: bolder;" class="question_title">' . $question_content . '</div>';

                echo '<ul>';

                $question_data = $wpdb->get_row(
                    $wpdb->prepare(
                        "
                        SELECT *
                        FROM {$wpdb->prefix}learndash_pro_quiz_question
                        WHERE id = %d
                        ",
                        $final_quiz_question
                    ),
                    ARRAY_A
                );

                $question_answers = array();

                if (empty($question_data)) {
                    return;
                }

                $answer_data = maybe_unserialize($question_data['answer_data']);

                if (!empty($answer_data)) {
                    foreach ($answer_data as $answer_object) {
                        if (!$answer_object instanceof WpProQuiz_Model_AnswerTypes) {
                            continue;
                        }

                        $question_answer = $answer_object->getAnswer();

                        if ($answer_object->isCorrect()) { ?>
                            <li style="color: #55c21b; font-weight: bold;" class="correct_answer">
                                <?php echo $question_answer; ?>
                            </li>
                        <?php } else { ?>
                            <li>
                                <?php echo $question_answer; ?>
                            </li>
                        <?php
                        }
                    }
                }
                echo '</ul>';
                echo '</div>';
            }
        }

        $quiz_content = ob_get_clean(); // Get the buffered content and clean the buffer

		$quiz_name = esc_html(get_the_title($final_quiz));

		$quiz_printed_message = sprintf(__('The Final Assessment <ins>%s</ins> has been successfully printed.', 'bzw-theme'), $quiz_name);

		$pdf_style = array(
			'margin_top' => 40,
		);

		/* $arrContextOptions = array(
			"ssl"=>array(
				"verify_peer"=>false,
				"verify_peer_name"=>false,
			),
		);
	
		$quiz_style =  file_get_contents( BZW_CSS_PATH . 'final_quiz.css' ,false, stream_context_create($arrContextOptions)); */

		$mpdf = new BZWpdf($pdf_style);

		$mpdf->SetHTMLHeader('<img width="150" height="33" src="' . bzw_icon . '"/>');
		$mpdf->WriteHTML($quiz_content);
		//$mpdf->OutputHttpDownload($quiz_name . '.pdf');

		// Get the WordPress upload directory path
		$upload_dir = wp_upload_dir();
		
		// Sanitize the filename to remove special characters and ensure safe file naming
		$sanitized_name = sanitize_title($quiz_name); // This handles dashes, spaces, and special chars
		$filename = $sanitized_name . '.pdf';
	
		$pdf_file_path = $upload_dir['basedir'] . '/' . $filename;

		$download_link = esc_url($upload_dir['baseurl'] . '/' . $filename);

		// Save the PDF file to the upload directory
		$mpdf->OutputFile($pdf_file_path);

		// Return both the download link and the file path in the response

		echo json_encode(array(
			'download_link' => $download_link,
			'pdf_file_path' => $pdf_file_path,
            'quiz_printed_message' => $quiz_printed_message
        ));
	

        wp_die();
    }
}

/**
 *  Delete The Printed PDF file after being downloaded
 *
 * @since V2
 */

function delete_quiz_pdf_file() {
    // Get the path of the file to be deleted from the AJAX request
    $pdf_file_path = sanitize_text_field($_POST['pdf_file_path']);

    // Log the file path for debugging
    error_log('Attempting to delete file php: ' . $pdf_file_path);

    // Check if the file exists and delete it
    if (file_exists($pdf_file_path)) {
        unlink($pdf_file_path);
        //error_log('File deleted from the server.');
        //echo 'File deleted from the server.';
    } else {
        //error_log('File not found on the server.');
        //echo 'File not found on the server.';
    }

    // Always exit to prevent further output
    exit();
}

// Register Custom Taxonomy for LearnDash Quiz
function register_pre_assessment_program_taxonomy() {
    $labels = array(
        'name'              => _x('Pre Assessment Programs', 'taxonomy general name'),
        'singular_name'     => _x('Pre Assessment Program', 'taxonomy singular name'),
        'search_items'      => __('Search Pre Assessment Programs'),
        'all_items'        => __('All Pre Assessment Programs'),
        'parent_item'      => __('Parent Pre Assessment Program'),
        'parent_item_colon' => __('Parent Pre Assessment Program:'),
        'edit_item'        => __('Edit Pre Assessment Program'),
        'update_item'      => __('Update Pre Assessment Program'),
        'add_new_item'     => __('Add New Pre Assessment Program'),
        'new_item_name'    => __('New Pre Assessment Program Name'),
        'menu_name'        => __('Pre Assessment Programs'),
    );

    $args = array(
        'hierarchical'      => true, // Set to true for category-like behavior, false for tag-like behavior
        'labels'           => $labels,
        'show_ui'          => true,
        'show_admin_column' => true,
        'query_var'        => true,
        'rewrite'          => array('slug' => 'pre-assessment-program'),
        'show_in_rest'     => true, // Enable Gutenberg editor support
    );

    register_taxonomy(
        'pre_assessment_program', // Taxonomy name
        array('sfwd-quiz'),      // Post type (LearnDash quiz post type)
        $args
    );
}

// Hook into WordPress init action
add_action('init', 'register_pre_assessment_program_taxonomy', 0);

function register_post_assessment_program_taxonomy() {
    $labels = array(
        'name'              => _x('Post Assessment Programs', 'taxonomy general name'),
        'singular_name'     => _x('Post Assessment Program', 'taxonomy singular name'),
        'search_items'      => __('Search Post Assessment Programs'),
        'all_items'        => __('All Post Assessment Programs'),
        'parent_item'      => __('Parent Post Assessment Program'),
        'parent_item_colon' => __('Parent Post Assessment Program:'),
        'edit_item'        => __('Edit Post Assessment Program'),
        'update_item'      => __('Update Post Assessment Program'),
        'add_new_item'     => __('Add New Post Assessment Program'),
        'new_item_name'    => __('New Post Assessment Program Name'),
        'menu_name'        => __('Post Assessment Programs'),
    );

    $args = array(
        'hierarchical'      => true,
        'labels'           => $labels,
        'show_ui'          => true,
        'show_admin_column' => true,
        'query_var'        => true,
        'rewrite'          => array('slug' => 'post-assessment-program'),
        'show_in_rest'     => true,
    );

    register_taxonomy(
        'post_assessment_program', 
        array('sfwd-quiz'),
        $args
    );
}

add_action('init', 'register_post_assessment_program_taxonomy', 0);

/**
 * Add the assessment quiz meta box
 */
function add_assessment_quiz_meta_box() {
    add_meta_box(
        'assessment_quiz_meta_box', // id
        'Assessment Type', // title
        'show_assessment_quiz_meta_box', // callback
        'sfwd-quiz', // screen
        'side', // context
        'high' // priority
    );
}

/**
 * Show the meta box with radio buttons
 */
function show_assessment_quiz_meta_box($post) {
    $assessment_type = get_post_meta($post->ID, 'assessment_type', true); ?>
    <div>
        <label>
            <input type="radio" name="assessment_type" value="pre_assessment" 
                <?php checked($assessment_type, 'pre_assessment', true); ?>>
            <?php _e('Pre Assessment', 'bzw-theme'); ?>
        </label>
        <br>
        <label>
            <input type="radio" name="assessment_type" value="post_assessment" 
                <?php checked($assessment_type, 'post_assessment', true); ?>>
            <?php _e('Post Assessment', 'bzw-theme'); ?>
        </label>
    </div>
    <?php
}

/**
 * Save the meta box
 */
function save_assessment_quiz_meta_box($post_id) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;

    if (isset($_POST['assessment_type'])) {
        update_post_meta($post_id, 'assessment_type', sanitize_text_field($_POST['assessment_type']));
    } else {
        delete_post_meta($post_id, 'assessment_type');
    }
}

/**
 * Add a post state for assessment quizzes 
 */
function add_assessment_quiz_post_state($post_states, $post) {
    $assessment_type = get_post_meta($post->ID, 'assessment_type', true);
    if ($assessment_type == 'pre_assessment') {
        $post_states['pre_assessment'] = __('Pre Assessment', 'bzw-theme');
    } elseif ($assessment_type == 'post_assessment') {
        $post_states['post_assessment'] = __('Post Assessment', 'bzw-theme');
    }
    return $post_states;
}

/**
 * Add a filter dropdown for assessment quizzes
 */
function add_assessment_quiz_filter_dropdown() {
    global $typenow;
    if ($typenow == 'sfwd-quiz') {
        ?>
        <select name="assessment_type" id="assessment_type">
            <option value=""><?php _e('All Quizzes', 'bzw-theme'); ?></option>
            <option value="pre_assessment" <?php echo isset($_GET['assessment_type']) && $_GET['assessment_type'] == 'pre_assessment' ? 'selected' : ''; ?>><?php _e('Pre-Assessment Quizzes', 'bzw-theme'); ?></option>
            <option value="post_assessment" <?php echo isset($_GET['assessment_type']) && $_GET['assessment_type'] == 'post_assessment' ? 'selected' : ''; ?>><?php _e('Post-Assessment Quizzes', 'bzw-theme'); ?></option>
        </select>
        <?php
    }
}

/**
 * Filter quizzes based on the selection
 */
function filter_assessment_quizzes($query) {
    global $pagenow;
    $type = 'sfwd-quiz';
    if (isset($_GET['post_type'])) {
        $type = $_GET['post_type'];
    }
    if ('sfwd-quiz' == $type && is_admin() && $pagenow=='edit.php' && isset($_GET['assessment_type']) && $_GET['assessment_type'] != '') {
        $query->query_vars['meta_key'] = 'assessment_type';
        $query->query_vars['meta_value'] = $_GET['assessment_type'];
    }
}

/**
 * Check if a quiz is a pre-assessment or post-assessment quiz
 *
 * @param int $quiz_id Quiz post ID
 * @param string $assessment_type Optional. Specify 'pre' or 'post'. If not provided, checks for either.
 * @return bool True if quiz is a pre-assessment or post-assessment, false otherwise
 */
function is_assessment_quiz($quiz_id = null, $assessment_type = null) {
    // Use current post ID if no quiz ID is provided
    if ($quiz_id === null) {
        $quiz_id = get_the_ID();
    }

    // Validate assessment type
    if ($assessment_type !== null) {
        $assessment_type = strtolower(trim($assessment_type));
        if (!in_array($assessment_type, ['pre', 'post'])) {
            return false;
        }
    }

    // Check for pre-assessment terms
    if ($assessment_type === null || $assessment_type === 'pre') {
        $pre_terms = wp_get_post_terms($quiz_id, 'pre_assessment_program');
        if (!empty($pre_terms)) {
            return true;
        }
    }

    // Check for post-assessment terms
    if ($assessment_type === null || $assessment_type === 'post') {
        $post_terms = wp_get_post_terms($quiz_id, 'post_assessment_program');
        if (!empty($post_terms)) {
            return true;
        }
    }

    return false;
}

/**
 * Check if a quiz is a pre-assessment quiz
 * 
 * @param int $quiz_id Quiz post ID
 * @return bool True if quiz is a pre-assessment, false otherwise
 */
function is_pre_assessment_quiz($quiz_id = null) {
    if ($quiz_id === null) {
        $quiz_id = get_the_ID();
    }
    
    $pre_terms = wp_get_post_terms($quiz_id, 'pre_assessment_program');
    return !empty($pre_terms);
}

/**
 * Check if a quiz is a post-assessment quiz
 * 
 * @param int $quiz_id Quiz post ID
 * @return bool True if quiz is a post-assessment, false otherwise
 */
function is_post_assessment_quiz($quiz_id = null) {
    if ($quiz_id === null) {
        $quiz_id = get_the_ID();
    }
    
    $post_terms = wp_get_post_terms($quiz_id, 'post_assessment_program');
    return !empty($post_terms);
}

// Hook these functions
add_action('add_meta_boxes_sfwd-quiz', 'add_assessment_quiz_meta_box');
add_action('save_post', 'save_assessment_quiz_meta_box');
add_action('display_post_states', 'add_assessment_quiz_post_state', 10, 2);
add_action('restrict_manage_posts', 'add_assessment_quiz_filter_dropdown');
add_action('parse_query', 'filter_assessment_quizzes');

/**
 * Check if a specific assessment is accessible for a user
 *
 * @param int $assessment_id The Assessment (Quiz) ID to check
 * @param int $user_id The User ID to check
 * @return bool Whether the assessment is accessible for the specified user
 */
function is_assessment_accessible_for_user($assessment_id, $user_id) {
    // Get student's classroom for the current year
    $classroom_id = get_student_classroom_for_year($user_id);
    
    if (!$classroom_id) {
        return false;
    }

    // For pre-assessment
    if (is_pre_assessment_quiz($assessment_id)) {
        return !learndash_user_quiz_has_completed($user_id, $assessment_id);
    }

    // For post-assessment
    if (is_post_assessment_quiz($assessment_id) && 
    is_final_assessment_enabled_for_specific_classroom($assessment_id, $classroom_id)) {
        /* $ld_group_id = bp_ld_sync( 'buddypress' )->helpers->getLearndashGroupId( $classroom_id );
        $group_courses = learndash_group_enrolled_courses($ld_group_id);
        
        if (empty($group_courses)) {
            return false;
        }

        // Check if user has completed ALL group courses
        foreach ($group_courses as $course_id) {
            if (!learndash_course_completed($user_id, $course_id)) {
                return false;
            }
        } */

        return true;
    }

    return false;
}