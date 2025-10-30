<?php 

/* Define Constants */

define('MST_URL_PATH', get_stylesheet_directory_uri() . '/core/components/manage-students/' );

define('MST_DIR', BZW_COMPONENT . 'manage-students/' );
define('CLASSROOM_BASE_SEATS', 36 );
define('MST_JS_DIR', MST_URL_PATH . 'js/' );
define('MST_CSS_DIR', MST_URL_PATH . 'css/' );
define('MST_INCLUDES_DIR', MST_DIR . 'includes/' );
define('MST_TEMPLATE_DIR', MST_DIR . 'templates/' );

add_action('wp_enqueue_scripts', 'manage_students_scripts');

/* Enqueue Scripts and styles for subgroups */

// Enqueue picture password scripts and styles
function manage_students_scripts() {

    if( function_exists('is_students_page') && is_students_page() ){ 
            
        wp_enqueue_style('manage-students-style', BZW_CSS_PATH .'manage-students.css' );
        wp_enqueue_script('jquery-effects-core');
        wp_enqueue_script('manage-students-script', MST_JS_DIR . 'manage-students.js', array( 'jquery', 'jquery-effects-core' , 'jquery-ui-tabs' , 'bzw-bp-groups-js' ), BZW_THEME_VERSION, true );

        /* include styles and script for creating students only in school */
        if( is_school(bp_get_current_group_id()) ){
            if( is_bzw_manager() ) :
                wp_enqueue_script('bulk-create-student-script', MST_JS_DIR . 'bulk-create-student.js', array( 'jquery', 'jquery-effects-core' , 'jquery-ui-tabs' , 'bzw-bp-groups-js' ), '5.4.3', true );       
                wp_enqueue_style('bulk-create-student-style', BZW_CSS_PATH .'bulk-create-student.css' );
            endif;
        }

        wp_enqueue_script('bzw_stdcred', MST_JS_DIR . 'students-credentials.js' , array('jquery'), BZW_THEME_VERSION, true);
        wp_enqueue_script('bzw_jspdf', BZW_JS_PATH . 'jspdf.umd.min.js' );
        wp_enqueue_script('bzw_jspdf_autotable', BZW_JS_PATH . 'jspdf.plugin.autotable.js');
        wp_enqueue_script('bzw_jspdf_nunito_font', BZW_JS_PATH . 'Nunito-Regular-normal.js');

        $MST_data = array(
            'credentials_copied' => __('Credentials copied to clipboard !', 'bzw-theme' ),
            'select_classroom' => __('Select a classroom', 'bzw-theme' ),
            'choose_password_type' => __('Choose a password type', 'bzw-theme' ),
            'success_print' => __('You have successfully generated the students credentials file for this classroom, please check out your download folder.', 'bzw-theme' ),
            'assign_classroom' => __('Assign the student to this Classroom', 'bzw-theme' ),
            'remove_classroom' => __('Remove the student from this classroom', 'bzw-theme' ),
            'no_classroom_selected' => __('You did not select any classroom to assign to the student. Please select one Classroom and confirm your selection by pressing the ❝ <strong>Confirm Classroom Selection</strong> ❞ button', 'bzw-theme' ),
            'no_classroom_selected_for_import' => __('You did not select any classroom where to import the students.', 'bzw-theme' ),
            'no_file_selected_to_import' => __('Please select a file to import before proceeding.', 'bzw-theme'),
            'classroom_selected' => __('The selected classroom has been successfully assigned to the student', 'bzw-theme' ),
            'missing_school_id' => __('School ID is missing', 'bzw-theme' ),
            'missing_student_first_name' => __('Student First name is missing. Please provide a valid Student First name', 'bzw-theme' ),
            'missing_student_last_name' => __('Student Last name is missing. Please provide a valid Student Last name', 'bzw-theme' ),         
            'missing_student_password' => __('Student Password is missing. Please Generate a valid Password or choose a Picture Password', 'bzw-theme' ),
            'weak_student_password' => __('Weak password. Password must start with ks followed by 4 digits or more. Please Generate a stronger Password', 'bzw-theme' ),
            'strong_student_password' => __('Strong password', 'bzw-theme' ),    
            'unconfirmed_selection' => __('You have selected one or more classrooms but have not yet confirmed your choices. Please click the ❝ <strong>Confirm Classroom Selection</strong> ❞ button to finalize your selection', 'bzw-theme' ),          
            'no_picture_selected' => __('You have choosen Picture Password Type and You did not select any picture. Please select one Picture and confirm your selection by pressing the ❝ <strong>Confirm Picture Selection</strong> ❞ button to finalize your selection ', 'bzw-theme' ),          
            'file_uploaded' => __('You have Uploaded the file : ', 'bzw-theme' ),
            //creating student
            'creating_student_header' => __('Creating Student', 'bzw-theme'),
            'error_creating_student' => __('ERROR', 'bzw-theme'),
            'student_being_created_message' => __('The Student is being created...', 'bzw-theme'),
            //suspending student
            'student_being_suspended_message' => __('The Student is being suspended...', 'bzw-theme'),
            //deleting student
            'student_being_deleted_message' => __('The Student is being deleted...', 'bzw-theme'),
            //updating student classrooms
            'updating_student_classrooms_message' => __('Updating Classrooms for', 'bzw-theme'),
            //bulk creating students
            'creating_students_header' => __('Creating Students', 'bzw-theme'),
            'submiting_students_file' => __('Submiting Students File', 'bzw-theme'),
            'error_creating_student_from_file' => __('ERROR', 'bzw-theme'),
            'students_being_created_message' => __('The Students are being created...', 'bzw-theme'),
            'uploading_analyzing_excel_file' => __('Uploading and analyzing Excel File...', 'bzw-theme'),
            'submitting_file' => __('Submitting File', 'bzw-theme'),
            //error
            'choose_different_student_name' => __('Please Back and Choose a different student Name', 'bzw-theme'),
            //bulk error
            'error_submiting_students_file' => __('There is an error with your Excel File, Please ensure the format is correct and upload the file again', 'bzw-theme'),
            //success
            'student_created_title' => __('Student created', 'bzw-theme'),
            'student_created_subtitle' => __('Done', 'bzw-theme'),
            'student_created_body' => __('The Student has been created successfully. You can access it via the following button', 'bzw-theme'),
            'create_new_student' => __('Create New student', 'bzw-theme'),
            //bulk success
            'bulk_student_created_subtitle' => __('Done', 'bzw-theme'),
            'bulk_student_created_body' => __('The Students have been created successfully. You can see them by pressing the following button', 'bzw-theme'),
            'bulk_student_created_title' => __('Students created', 'bzw-theme'),
            'bulk_create_new_student' => __('Submit New Students File', 'bzw-theme'),
            'processed_students' => __('Students have been Processed', 'bzw-theme'),
            'skipped_students' => __('Students Ignored', 'bzw-theme'),
            'active' => __('Active', 'bzw-theme'),

            'classrooms_setup_title' => __('Classroom Setup.', 'bzw-theme'),
            'classrooms_setup_subtitle' => __('Assign Classroom to the student:', 'bzw-theme'),       

            'previous_btn' => __('⮘ Previous', 'bzw-theme'),
            'back_btn' => __('⮘ Back', 'bzw-theme'),

        );
        // Localize the script with translated strings
        wp_localize_script( 'manage-students-script', 'MST_data', $MST_data );
        wp_localize_script( 'create-student-script', 'MST_data', $MST_data );
        wp_localize_script( 'bulk-create-student-script', 'MST_data', $MST_data );
        wp_localize_script( 'bzw_stdcred', 'bzw_stdcred', $MST_data );
        
	}

}

// Load Manage Classes component Hooks

$includes_files = array('front', 'activate', 'create', 'assign', 'bulk-import', 'functions', 'students-credentials');

foreach($includes_files as $includes_file){
    require_once MST_INCLUDES_DIR . $includes_file . '.php';
}
