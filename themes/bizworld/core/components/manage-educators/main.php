<?php 

/* Define Co        wp_enqueue_script("jquery-effects-core");
        //wp_enqueue_style('jquery-ui-style', BZW_CSS_PATH .'jquery-ui.css' );
        //manage-educators global style
        wp_enqueue_style('manage-educators-style', BZW_CSS_PATH .'manage-educators.css' );
       //Enqueue create educator
        wp_enqueue_script('create-educator-script', MTE_JS_DIR . 'create-educator.js', array( 'jquery', 'jquery-effects-core' , 'jquery-ui-tabs' , 'bzw-bp-groups-js' ), '1.0.9', true );
        wp_enqueue_script('manage-educator-script', MTE_JS_DIR . 'manage-educator.js', array( 'jquery', 'jquery-effects-core' , 'jquery-ui-tabs' , 'bzw-bp-groups-js' ), BZW_THEME_VERSION, true );
        wp_enqueue_style('create-educator-style', BZW_CSS_PATH .'create-educator.css' );*/

define('MTE_URL_PATH', get_stylesheet_directory_uri() . '/core/components/manage-educators/' );

define('MTE_DIR', BZW_COMPONENT . 'manage-educators/' );

define('MTE_JS_DIR', MTE_URL_PATH . 'js/' );
define('MTE_CSS_DIR', MTE_URL_PATH . 'css/' );
define('MTE_INCLUDES_DIR', MTE_DIR . 'includes/' );
define('MTE_TEMPLATE_DIR', MTE_DIR . 'templates/' );

add_action('wp_enqueue_scripts', 'manage_educators_scripts');

/* Enqueue Scripts and styles for subgroups */

// Enqueue picture password scripts and styles
function manage_educators_scripts() {
	if( function_exists('is_educators_page') && is_educators_page() ){	
        wp_enqueue_script("jquery-effects-core");
        //wp_enqueue_style('jquery-ui-style', BZW_CSS_PATH .'jquery-ui.css' );
        //manage-educators global style
        wp_enqueue_style('manage-educators-style', BZW_CSS_PATH .'manage-educators.css' );
       //Enqueue create educator
        wp_enqueue_script('create-educator-script', MTE_JS_DIR . 'create-educator.js', array( 'jquery', 'jquery-effects-core' , 'jquery-ui-tabs' , 'bzw-bp-groups-js' ), '1.2.9', true );
        wp_enqueue_script('manage-educator-script', MTE_JS_DIR . 'manage-educator.js', array( 'jquery', 'jquery-effects-core' , 'jquery-ui-tabs' , 'bzw-bp-groups-js' ), '1.0.1', true );
        wp_enqueue_style('create-educator-style', BZW_CSS_PATH .'create-educator.css' );

        $creating_classrrom_header = __('CREATING Educator', 'bzw-theme');
        $educator_being_created_message = __('The Educator is being created...', 'bzw-theme');
        
        $MTE_data = array(
            'assign_classroom' => __('Set as educator for this Classroom', 'bzw-theme' ),
            'assign_all_classrooms' => __('Set as educator for All Classrooms', 'bzw-theme' ),
            'remove_classroom' => __('Remove the educator from this classroom', 'bzw-theme' ),
            'remove_all_classrooms' => __('Remove the educator from All Classrooms', 'bzw-theme' ),
            'no_classroom_selected' => __('You did not select any classroom to assign to the educator. Please select at least one educator and confirm your selection by pressing the ❝ <strong>Confirm Educator Selection</strong> ❞ button', 'bzw-theme' ),
            'classroom_selected' => __('The selected classrooms have been successfully assigned to the educator', 'bzw-theme' ),
            'missing_school_id' => __('School ID is missing', 'bzw-theme' ),
            'missing_educator_first_name' => __('Educator First name is missing. Please provide a valid Educator First name', 'bzw-theme' ),
            'missing_educator_last_name' => __('Educator Last name is missing. Please provide a valid Educator First name', 'bzw-theme' ),
            'missing_educator_email' => __('Educator Email is missing. Please provide a valid Educator Email', 'bzw-theme' ),
            'educator_email_placeholder' => esc_attr__( 'Ex. educator@bizworld.org', 'bzw-theme' ),
            'missing_educator_password' => __('Educator Password is missing. Please Generate a valid Password', 'bzw-theme' ),
            'weak_educator_password' => __('Weak password. Please Generate a stronger Password', 'bzw-theme' ),
            'strong_educator_password' => __('Strong password', 'bzw-theme' ),
        
            'unconfirmed_selection' => __('You have selected one or more classrooms but have not yet confirmed your choices. Please click the ❝ <strong>Confirm Classroom Selection</strong> ❞ button to finalize your selection', 'bzw-theme' ),          
            //creating educator
            'creating_educator_header' => __('CREATING Educator', 'bzw-theme'),
            'error_creating_educator' => __('ERROR', 'bzw-theme'),
            'educator_being_created_message' => __('The educator is being created...', 'bzw-theme'),
            //error
            'choose_different_educator_name' => __('Please Back and Choose a different educator Name', 'bzw-theme'),
            //success
            'educator_created_title' => __('Educator created', 'bzw-theme'),
            'educator_created_subtitle' => __('Done', 'bzw-theme'),
            'educator_created_body' => __('The educator CE1 has been created successfully. You can access it via the following button', 'bzw-theme'),
            'create_new_educator' => __('Create New educator', 'bzw-theme'),

            'classrooms_setup_title' => __('Classrooms Setup.', 'bzw-theme'),
            'classrooms_setup_subtitle' => __('Assign Classroom(s) to the educator:', 'bzw-theme'),

            'previous_btn' => __('⮘ Previous', 'bzw-theme'),
            'back_btn' => __('⮘ Back', 'bzw-theme'),

          );
          // Localize the script with translated strings
          wp_localize_script( 'manage-educator-script', 'MTE_data', $MTE_data );  
          wp_localize_script( 'create-educator-script', 'MTE_data', $MTE_data );  
        
	    }
}


// Load Manage Classes component Hooks

$includes_files = array('front', 'create', 'functions', 'manage-classrooms');

foreach($includes_files as $includes_file){
    require_once MTE_INCLUDES_DIR . $includes_file . '.php';
}
