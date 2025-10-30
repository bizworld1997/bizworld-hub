<?php 

/* Define Constants */

define('MCL_URL_PATH', get_stylesheet_directory_uri() . '/core/components/manage-classrooms/' );

define('MCL_DIR', BZW_COMPONENT . 'manage-classrooms/' );
if (!defined('CLASSROOM_BASE_SEATS')) {
    define('CLASSROOM_BASE_SEATS', 36);
}
define('MCL_JS_DIR', MCL_URL_PATH . 'js/' );
define('MCL_CSS_DIR', MCL_URL_PATH . 'css/' );
define('MCL_INCLUDES_DIR', MCL_DIR . 'includes/' );
define('MCL_TEMPLATE_DIR', MCL_DIR . 'templates/' );

add_action('wp_enqueue_scripts', 'manage_classrooms_scripts');

/* Enqueue Scripts and styles for subgroups */

// Enqueue picture password scripts and styles
function manage_classrooms_scripts() {
    // Check if we're on a group page and get the group type
    $group_id = bp_get_current_group_id();
    $group_type = '';
    if ($group_id) {
        $group_type = groups_get_groupmeta($group_id, 'group_type');
    }

    // Only load on school/classroom pages, not on cohort pages
    if (($group_type === 'school' || $group_type === 'classroom') || 
        (function_exists('bp_is_group_subgroups') && bp_is_group_subgroups() && $group_type !== 'cohort') || 
        (function_exists('bp_is_groups_directory') && bp_is_groups_directory())) {
        
        wp_enqueue_script("jquery-effects-core");

        global $bp;
        $group_link = $bp->root_domain . '/' . bp_get_groups_root_slug() . '/' . $bp->groups->current_group->slug . '/';
        $students_tab = $group_link . 'students';
        
        //Enqueue create classroom
        wp_enqueue_script('create-classroom-script', MCL_JS_DIR . 'create-classroom.js', array( 'jquery', 'jquery-effects-core' , 'jquery-ui-tabs' , 'bzw-bp-groups-js' ), BZW_THEME_VERSION, true );
        wp_enqueue_style('create-classroom-style', BZW_CSS_PATH .'create-classroom.css' );

        //Enqueue manage classroom
        wp_enqueue_style('manage-classrooms-style', BZW_CSS_PATH .'manage-classrooms.css', array(), '1.0.5' );        
        wp_enqueue_script('manage-classroom-script', MCL_JS_DIR . 'manage-classroom.js', array( 'jquery', 'jquery-effects-core' , 'jquery-ui-tabs' , 'bzw-bp-groups-js' ), BZW_THEME_VERSION, true );

        //Duplicate Structure
        wp_enqueue_script('duplicate-structure-script', MCL_JS_DIR . 'duplicate-structure.js', array( 'bzw-nprogress-script','jquery' ), BZW_THEME_VERSION, true );
        wp_enqueue_style('duplicate-structure-style', BZW_CSS_PATH .'duplicate-structure.css' );

        $creating_classrrom_header = __('CREATING CLASSROOM', 'bzw-theme');
        $classroom_being_created_message = __('The classroom is being created...', 'bzw-theme');
        $this_year = get_option('school_year');
        
        $MCL_data = array(
            'add_educator' => __('Add this educator to the Classroom', 'bzw-theme'),
            'remove_educator' => __('Remove this educator from the Classroom', 'bzw-theme'),
            'no_educator_selected' => __('You did not select any educator to assign to the Classroom. Please select at least one educator and confirm your selection by pressing the ❝ <strong>Confirm Educator Selection</strong> ❞ button', 'bzw-theme'),
            'educator_selected' => __('The selected educators have been successfully assigned to the Classroom', 'bzw-theme'),
            'missing_school_id' => __('School ID is missing', 'bzw-theme'),
            'missing_classroom_name' => __('Classroom name is missing. Please provide a valid classroom name', 'bzw-theme'),
            'missing_group_type' => __('Program is not generated! Classroom program is missing. Please select a valid classroom program', 'bzw-theme'),
            'unconfirmed_selection' => __('You have selected one or more educators but have not yet confirmed your choices. Please click the ❝ <strong>Confirm Educator Selection</strong> ❞ button to finalize your selection', 'bzw-theme'),
            'choose_classroom_program' => __('Choose a Program for the classroom', 'bzw-theme'),
            'choose_classroom_program_to_generate_program' => esc_attr__('Choose a classroom program to see the Selected Program', 'bzw-theme'),
        
            // creating class
            'creating_classroom_header' => __('CREATING CLASSROOM', 'bzw-theme'),
            'error_creating_classroom' => __('ERROR', 'bzw-theme'),
            'classroom_being_created_message' => __('The classroom is being created...', 'bzw-theme'),
        
            // error
            'choose_different_classroom_name' => __('Please go back and choose a different Classroom Name', 'bzw-theme'),
        
            // success
            'classroom_created_title' => __('Classroom created', 'bzw-theme'),
            'classroom_created_subtitle' => __('Done', 'bzw-theme'),
            'classroom_created_body' => __('The classroom CE1 has been created successfully. You can access it via the following button', 'bzw-theme'),
            'create_new_classroom' => __('Create New Classroom', 'bzw-theme'),
        
            'educators_setup_title' => __('Educators Setup.', 'bzw-theme'),
            'educators_setup_subtitle' => __('Add a Educator(s) to the Classroom:', 'bzw-theme'),
        
            'previous_btn' => __('⮘ Previous', 'bzw-theme'),
            'back_btn' => __('⮘ Back', 'bzw-theme'),
        
            // promote
            'promote_this_student' => sprintf(esc_attr__('Promote this student to %s', 'bzw-theme'), $this_year),
            'promote_all_students' => sprintf(esc_attr__('Promote All students to %s', 'bzw-theme'), $this_year),
            'demote_this_student' => sprintf(esc_attr__('Demote this student to %s', 'bzw-theme'), $this_year),
            'demote_all_students' => sprintf(esc_attr__('Demote All students to %s', 'bzw-theme'), $this_year),
            'choose_classroom' => __('Choose a classroom', 'bzw-theme'),
            'error_promoting_students' => __('Promoting Students Failed, Classroom or Students are not valid', 'bzw-theme'),
            'no_students_selected' => __('No students selected or missing classroom ID', 'bzw-theme'),
            'promoting_students_in_progress' => __('Promoting Students in Progress...', 'bzw-theme'),
            'promoting_students_success' => __('Students promoted successfully.', 'bzw-theme'),
            'no_classroom_selected_to_promote' => sprintf(
                __('Please select a classroom to promote students from or create new student(s) from <a target="_blank" href="%s">here</a>.', 'bzw-theme'),
                $students_tab
            ),
            'error_occurred' => __('An error occurred. Please try again', 'bzw-theme'),
        
            // assign
            'choose_classroom' => __('Choose a classroom', 'bzw-theme'),
            'error_assigning_students' => __('Assigning Students Failed, Classroom or Students are not valid', 'bzw-theme'),
            'no_students_selected' => __('No students selected or missing classroom ID', 'bzw-theme'),
            'assigning_students_in_progress' => __('Assigning Students in Progress...', 'bzw-theme'),
            'assigning_students_success' => __('Students assigned successfully.', 'bzw-theme'),
            'no_classroom_selected_to_assign' => sprintf(
                __('Please select a classroom to assign students from or create new student(s) from <a target="_blank" href="%s">here</a>.', 'bzw-theme'),
                $students_tab
            ),
        
            // duplicate structure
            'error_duplicating_structure' => __('ERROR', 'bzw-theme'),
            'duplicating_structure_in_progress' => __('Creating Classrooms in Progress...', 'bzw-theme'),
            'duplicating_structure_success' => __('Classrooms have been created successfully.', 'bzw-theme'),
        );
        
        // Localize the script with translated strings
        wp_localize_script( 'create-classroom-script', 'MCL_data', $MCL_data );
        wp_localize_script( 'duplicate-structure-script', 'MCL_data', $MCL_data );
    }

    //Assessment - only for classrooms
    // if(is_group_assessment_page() && $group_type === 'classroom'){
        //Enqueue create Assessment 
        wp_enqueue_script('assessment-script', MCL_JS_DIR . 'assessment.js', array( 'jquery', 'jquery-effects-core' , 'jquery-ui-tabs' , 'bzw-bp-groups-js' ), BZW_THEME_VERSION, true );
        wp_enqueue_style('assessment-style', BZW_CSS_PATH .'assessment.css' );

        $MCL_data = array(
            'no_courses_found' => __('No courses were found for this Classroom', 'bzw-theme'),
            'no_questions_found' => __('No Questions were found', 'bzw-theme'),
            'no_lesson_selected' => __('No lessons have been Selected', 'bzw-theme'),
            'no_question_selected' => __('No questions have been Selected', 'bzw-theme'),
            'lesson_selected' => __('lessons have been Selected for the Assessment', 'bzw-theme'),
            // creating assessment
            'creating_assessment_header' => __('CREATING Final Assessment', 'bzw-theme'),
            'error_creating_assessment' => __('ERROR', 'bzw-theme'),
            'assessment_being_created_message' => __('The Final Assessment is being created...', 'bzw-theme'),
            // success
            'assessment_created_title' => __('Final Assessment created', 'bzw-theme'),
            'assessment_created_subtitle' => __('Done', 'bzw-theme'),
            'create_new_assessment' => __('Create New assessment', 'bzw-theme'),

            //Edit Final Assessment
            'back_to_lessons' => __('Back to lessons', 'bzw-theme'),
            'confirm_lessons' => __('Confirm Lessons Selection', 'bzw-theme'),
            'confirm_questions' => __('Confirm Questions Selection', 'bzw-theme'),
            'confirmed_questions_success' => __('Questions Selection has been Confirmed, You can Update the Assessment Now', 'bzw-theme'),
        
            'questions_setup_title' => __('Questions Setup', 'bzw-theme'),
            'questions_setup_subtitle' => __('Assign Questions to the assessment:', 'bzw-theme'),
        
            'previous_btn' => __('⮘ Previous', 'bzw-theme'),
            'back_btn' => __('⮘ Back', 'bzw-theme'),
        );

        // Localize the script with translated strings
        wp_localize_script( 'assessment-script', 'MCL_data', $MCL_data );
    // }
}


// Load Manage Classes component Hooks

$includes_files = array('school', 'classroom', 'admin', 'front', 'assessment', 'create', 'duplicate-structure', 'assign', 'assignments');

foreach($includes_files as $includes_file){
    require_once MCL_INCLUDES_DIR . $includes_file . '.php';
}

// Assignment functions moved to assignments.php
        //Assignments
        // Enqueue SweetAlert2
        wp_enqueue_script('sweetalert2', 'https://cdn.jsdelivr.net/npm/sweetalert2@11', array(), '11.0.0', true);
        wp_enqueue_style('sweetalert2', 'https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css', array(), '11.0.0');
        
        // Enqueue our assignments scripts
        wp_enqueue_script('assignments-script', MCL_JS_DIR . 'assignments.js', array('jquery', 'sweetalert2'), BZW_THEME_VERSION . '4.9.9', true );
        wp_enqueue_style('assignments-style', BZW_CSS_PATH .'assignments.css');

        // Add assignments translations
        wp_localize_script('assignments-script', 'BZWAssignments', array(
            'i18n' => array(
                'viewAssignment' => __('View Assignment', 'bzw-theme'),
                'approve' => __('Approve', 'bzw-theme'),
                'reject' => __('Reject', 'bzw-theme'),
                'approved' => __('Approved', 'bzw-theme'),
                'rejected' => __('Rejected', 'bzw-theme'),
                'confirmApprove' => __('Are you sure you want to approve this assignment?', 'bzw-theme'),
                'confirmReject' => __('Are you sure you want to reject this assignment?', 'bzw-theme'),
                'processing' => __('Processing...', 'bzw-theme'),
                'success' => __('Success!', 'bzw-theme'),
                'error' => __('Error', 'bzw-theme'),
                'errorMessage' => __('There was an error processing your request. Please try again.', 'bzw-theme'),
                'close' => __('Close', 'bzw-theme'),
                'cancel' => __('Cancel', 'bzw-theme'),
                'studentName' => __('Student Name', 'bzw-theme'),
                'course' => __('Course', 'bzw-theme'),
                'lesson' => __('Lesson', 'bzw-theme'),
                'status' => __('Status', 'bzw-theme'),
                'submittedOn' => __('Submitted on', 'bzw-theme'),
            ),
            'ajaxurl' => admin_url('admin-ajax.php'),
            'ajaxNonce' => wp_create_nonce('bzw-assignments-nonce')
        ));

        