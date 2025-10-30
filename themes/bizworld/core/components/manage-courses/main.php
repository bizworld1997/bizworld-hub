<?php 

/* Define Constants */

define('MC_URL_PATH', get_stylesheet_directory_uri() . '/core/components/manage-courses/' );

define('MC_PATH', BZW_COMPONENT . 'manage-courses/' );

define('MC_JS_PATH', MC_URL_PATH . 'js/' );

/* Enqueue Scripts and styles */

add_action('wp_enqueue_scripts', 'manage_courses_front' );

function manage_courses_front(){
    // group default page (courses) or courses profile page 
    if( (function_exists('bp_is_group') && bp_is_group()) || is_global_courses_page() ){
        wp_enqueue_script('bzw-manage-courses-script', MC_JS_PATH . 'front.js' , array('jquery'), BZW_THEME_VERSION, true);
        wp_enqueue_script('jquery-dragsort.min', BZW_JS_PATH . 'dragsort.min.js' , array('jquery'), BZW_THEME_VERSION, true);
        wp_enqueue_style('bzw-manage-courses-style', BZW_CSS_PATH .'manage-courses.css' );
        $translation_array = array(
          'course_selected' => __('You have selected the following Course : ', 'bzw-theme' ),
          'no_course_selected' => __('No Course has been Selected', 'bzw-theme' ),
          'no_course_selected_alert' => __('No Course has been Selected, Please <strong>Select a course before confirm</strong> or <strong>Cancel</strong> to close', 'bzw-theme' ),
          'unlock_order' => __('Unlock Order', 'bzw-theme' ),
          'lock_order' => __('Lock Order', 'bzw-theme' ),
          'order_locked_notice' => __('Courses order is <strong>disabled</strong>. To enable it, please press the <strong>Lock Order</strong> button.', 'bzw-theme'),
          'order_unlocked_notice' => __('Courses order is <strong>enabled</strong>. You can drag and drop any course to any position at which you would like the course to appear inside this classroom. Once you are done, Kindly press the <strong>Lock Order</strong> button', 'bzw-theme'),
          'order_locked_notice_title' => __('<strong>Order Locked</strong>', 'bzw-theme'),
          'order_unlocked_notice_title' => __('<strong>Order Unlocked</strong>', 'bzw-theme'),
          'order_locked_info' => __('The course order is currently <strong>disabled</strong>. To enable it, please press the <strong>Unlock Order</strong> button to start ordering the courses.', 'bzw-theme'),
          'order_unlocked_info' => __('The course order is currently <strong>enabled</strong>. Once you\'ve finished ordering the courses, please press the <strong>Lock Order</strong> button.', 'bzw-theme'),
        );
        // Localize the script with translated strings
        wp_localize_script( 'bzw-manage-courses-script', 'manage_courses_data', $translation_array );
    }
    // courses profile page 
    if( function_exists('bp_is_my_profile') && bp_is_my_profile() && function_exists('bb_learndash_profile_courses_slug') && strpos($_SERVER['REQUEST_URI'], bb_learndash_profile_courses_slug() ) !== false ){
        wp_enqueue_script('profile-courses-script', MC_JS_PATH . 'profile-courses.js' , array('jquery'), BZW_THEME_VERSION, true);
        $translation_array = array(
          'my_archive' => __('My Archive', 'bzw-theme' ),        
        );
        // Localize the script with translated strings
        wp_localize_script( 'profile-courses-script', 'profile_courses', $translation_array ); 
    }
}

add_action('admin_enqueue_scripts', 'manage_courses_admin' );

function manage_courses_admin($hook){
    if ( 'edit.php' !== $hook ) {
      return;
    }
    wp_enqueue_script('bzw-manage-courses-script', MC_JS_PATH . 'admin.js' , array('jquery'), BZW_THEME_VERSION, true);
   
    $manage_courses_data = array(
      'nonce' => wp_create_nonce( 'manage_courses_bulk_edit_nonce' ),
    );
    // Localize the script with translated strings
    wp_localize_script( 'bzw-manage-courses-script', 'manage_courses_data', $manage_courses_data );
    
}

// Load Front Hooks

require_once MC_PATH . 'front.php';

// Load Admin Hooks

require_once MC_PATH . 'admin.php';