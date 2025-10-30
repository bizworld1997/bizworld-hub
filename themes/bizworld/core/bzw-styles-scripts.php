<?php 

 /**
 * Bizworld
 * Ce fichier intégre les fichiers des styles et scripts
 * @author : Yassine Idrissi
 * 
 * @since V2
 * @updated V3
 */

 add_action('wp_enqueue_scripts', 'bzw_public_scripts' , 10);
 add_action('login_enqueue_scripts', 'bzw_public_scripts' , 10);
 add_action('admin_enqueue_scripts', 'bzw_admin_scripts' );
 add_action('wp_enqueue_scripts', 'dashboard_scripts_styles' , 10 );
 add_action('wp_enqueue_scripts', 'students_credentials_styles' );

 add_action('wp_enqueue_scripts', 'schools_archive' );
 

function bzw_public_scripts() {
  // Core styles - load on every page
  wp_enqueue_style('styles', get_stylesheet_uri());
  wp_enqueue_style('bzw-global-style', BZW_CSS_PATH .'global.css');
  wp_enqueue_style('bzw-theme-style', BZW_CSS_PATH .'bzw-theme.css', array('bzw-global-style'), BZW_THEME_VERSION);
  wp_enqueue_style('bzw-group-style', BZW_CSS_PATH .'bzw-group.css', array('bzw-global-style'), BZW_THEME_VERSION);
  wp_enqueue_style('bzw-nprogress-style', BZW_CSS_PATH .'nprogress.css', array('bzw-global-style'), BZW_THEME_VERSION);
  wp_enqueue_style('create-student-style', BZW_CSS_PATH .'create-student.css' );
  wp_enqueue_style('bulk-create-student-style', BZW_CSS_PATH .'bulk-create-student.css' );


  // Core scripts - load on every page
  wp_enqueue_script('create-student-script', MST_JS_DIR . 'create-student.js', array( 'jquery', 'jquery-effects-core' , 'jquery-ui-tabs' , 'bzw-bp-groups-js' ), '18.9.9', true );       
  wp_enqueue_script('bulk-create-student-script', MST_JS_DIR . 'bulk-create-student.js', array( 'jquery', 'jquery-effects-core' , 'jquery-ui-tabs' , 'bzw-bp-groups-js' ), BZW_THEME_VERSION, true );       

  wp_enqueue_script('bzw-nprogress-script', BZW_JS_PATH . 'nprogress.js', array('jquery'), BZW_THEME_VERSION, true);
  wp_enqueue_script('bzw-global-script', BZW_JS_PATH . 'global.js', array('bzw-nprogress-script', 'jquery'), BZW_THEME_VERSION, true);
  wp_enqueue_script('bzw-bp-groups-js', BZW_JS_PATH . 'bp-groups.js', array('jquery'), BZW_THEME_VERSION, true);

  // Tour Guide JS Library - Local files to avoid MIME type issues
  wp_enqueue_style('tourguide-css', get_stylesheet_directory_uri() . '/assets/libs/tourguide/tourguide.min.css', array(), '1.4.6');
  wp_enqueue_script('tourguide-js', get_stylesheet_directory_uri() . '/assets/libs/tourguide/tourguide.min.js', array('jquery'), '1.4.6', true);
  
  // Empty tourguide setup file - ready for custom implementation
  wp_enqueue_script('tourguide-setup', get_stylesheet_directory_uri() . '/assets/js/tourguide-setup.js', array('jquery', 'tourguide-js'), BZW_THEME_VERSION, true);

  // Admin Glass UI for BuddyPanel (load on frontend for admin users)
  if (current_user_can('administrator')) {
    wp_enqueue_style('bzw-admin-glass-ui', BZW_CSS_PATH . '/admin-glass-ui.css', array(), BZW_THEME_VERSION);
    wp_enqueue_script('bzw-admin-glass-ui-js', BZW_JS_PATH . '/admin-glass-ui.js', array('jquery'), BZW_THEME_VERSION, true);
  }

  // Localize scripts
  $bzw_data = array(
    'ajaxurl'  => admin_url('admin-ajax.php'),
    'select_school_i18' => __('Select School', 'bzw-theme'),
  );
  wp_localize_script('bzw-global-script', 'bzw_data', $bzw_data);

  // Get available programs via Checkout Wizard
  $available_programs = array();
  if ( class_exists('BZW_Checkout_Wizard') ) {
      $available_programs = BZW_Checkout_Wizard::get_instance()->get_available_programs();
  }

  // Enqueue SweetAlert2 for popups
  // wp_enqueue_script('sweetalert2', 'https://cdn.jsdelivr.net/npm/sweetalert2@11', array('jquery'), '11.10.0', true);

  $bzw_bp_groups_data = array(
    'all_schools' => __('All Schools', 'bzw-theme'),
    'all_programs' => __('All Programs', 'bzw-theme'),
    'this_year_i18' => __('Current Year', 'bzw-theme'),
    'credentials_copied' => __('Credentials copied to clipboard !', 'bzw-theme'),
    'disconnected_classroom' => __('Classroom Disconnected', 'bzw-theme'),
    'disconnect_classroom' => __('Disconnect Classroom', 'bzw-theme'),
    'classroomcopyfeedback' => __('Classroom code copied to clipboard !', 'bzw-theme'),
    'schoolcopyfeedback' => __('School code copied to clipboard !', 'bzw-theme'),
    'ajaxurl'  => admin_url('admin-ajax.php'),
    'this_year' => get_option('school_year'),
    'programs' => $available_programs,
  );

  if(function_exists('bp_is_group_subgroups') && bp_is_group_subgroups() || function_exists('bp_is_groups_directory') && bp_is_groups_directory()){
    $bzw_bp_groups_data['this_school'] = bp_get_current_group_id();
  }
  wp_localize_script('bzw-bp-groups-js', 'bzw_bp_groups_data', $bzw_bp_groups_data);

  // Inline styles
  $bzw_css = '';
  if(!is_bzw_admin()) {
    $bzw_css .= '.group-button.leave-group { pointer-events: none !important; }';
  }
  if(!current_user_can('director') && !is_bzw_admin()) {
    $bzw_css .= ' a.bp-parent-group-title { pointer-events: none !important; }';
  }
  if(!is_active_member() && is_user_logged_in()) {
    $bzw_css .= '.header-aside .user-wrap.user-wrap-container li.menupop.parent { display: none !important; }';
    $bzw_css .= '.header-aside .user-wrap.user-wrap-container .sub-menu-inner li a.user-link { pointer-events: none; }';
  }

  // Login/Dashboard visibility
  if(is_user_logged_in()) {
    $css = '#bzw-login { display: none; }';
    $css .= '#bzw-dashboard { display: inline-block; margin-top: -20px; }';
  } else {
    $css = '#bzw-dashboard { display: none; }';
    $css .= '#bzw-login { display: inline-block; margin-bottom: -20px;}';
  }
  $css .= '.bb-header-buttons .button.signup { display: none; }';

  wp_add_inline_style('bzw-theme-style', $bzw_css);
  wp_add_inline_style('bzw-global-style', $css);

  // Additional components
  if(class_exists('SFWD_LMS')) {
    wp_enqueue_style('bzw-theme-learndash', BZW_CSS_PATH .'learndash.css', array('bzw-global-style'), BZW_THEME_VERSION);
    if(is_learning()) {
      wp_enqueue_script('bzw-theme-learndash-js', BZW_JS_PATH . 'bzw-theme-learndash.js', array('jquery'), BZW_THEME_VERSION, true);
      wp_localize_script('bzw-theme-learndash-js', 'bzw_data', array(
        'ajaxurl' => admin_url('admin-ajax.php'),
        'select_lesson' => __('Select a Lesson', 'bzw-theme'),
        'select_stage' => __('Select a Stage', 'bzw-theme'),
      ));
    }
  }

  if(class_exists('bbPress')) {
    wp_enqueue_style('bzw-theme-forums', BZW_CSS_PATH . '/bbpress.css', array('bzw-global-style'), buddyboss_theme()->version());
  }

  if(is_checkout()){
    wp_enqueue_style('bzw-checkout-style', BZW_CSS_PATH .'checkout.css', '', BZW_THEME_VERSION );
  }

  /* Enqueue driverjs*/
  /* wp_enqueue_style('bzw-driver-style', BZW_CSS_PATH .'driver.css', '', BZW_THEME_VERSION );
  wp_enqueue_script('bzw-driver-script', BZW_JS_PATH . 'driver.js', BZW_THEME_VERSION, true );
  wp_enqueue_script('bzw-guide-script', BZW_JS_PATH . 'guide.js', array( 'bzw-driver-script' ), BZW_THEME_VERSION, true );
  $i18_string = array(
    'press_here' => __('Press Here', 'bzw-theme' ),
    'manage_school_description' => __('To learn how to manage your School', 'bzw-theme' ),
    'manage_educator_description' => __('To learn how to manage your students' accounts and courses', 'bzw-theme' ),
    'start_course' => __('Press Here to Start', 'bzw-theme' ),
    'continue_course' => __('Press Here to Continue', 'bzw-theme' ),
  ); 

  wp_localize_script( 'bzw-guide-script', 'i18_string', $i18_string );*/

  /* handle active btn on front page based on subscription status*/

  if ( ! is_active_member() ) {
      $bzw_css .= '#bzw-not-activated {
          display: inline-block;
          margin: -40px auto 100px auto;
      }';
      $bzw_css .= '#bzw-activated {
          display: none;
      }';
  }else{
      $bzw_css .= '#bzw-activated {
          display: inline-block;
          margin: -40px auto 100px auto;
      }';
      $bzw_css .= '#bzw-not-activated {
          display: none;
      }';
  }
      
    wp_add_inline_style('bzw-theme-style', $bzw_css);

}

function bzw_admin_scripts() { 
  wp_enqueue_style('bzw_admin-style', BZW_CSS_PATH .'/admin-style.css' );
  
  // Admin Glass UI for BuddyPanel
  wp_enqueue_style('bzw-admin-glass-ui', BZW_CSS_PATH . '/admin-glass-ui.css', array(), BZW_THEME_VERSION);
  wp_enqueue_script('bzw-admin-glass-ui-js', BZW_JS_PATH . '/admin-glass-ui.js', array('jquery'), BZW_THEME_VERSION, true);
}

function dashboard_scripts_styles(){
  if( is_page_template('dashboard.php') ) {  
    wp_dequeue_style('buddyboss-theme-elementor');
    wp_enqueue_style('bzw-dash-style', BZW_CSS_PATH .'/dashboard.css' );
  }
}

function students_credentials_styles(){
  if( strpos($_SERVER['REQUEST_URI'], "students-credentials") !== false ){ 
    wp_enqueue_style('bzw-students-credentials-style', BZW_CSS_PATH .'/students_credentials.css' );
		wp_enqueue_script('bzw_stdcred', BZW_JS_PATH . 'students-credentials.js' , array(), BZW_THEME_VERSION, true);
    wp_enqueue_script('bzw_jspdf', BZW_JS_PATH . 'jspdf.umd.min.js' );
		wp_enqueue_script('bzw_jspdf_autotable', BZW_JS_PATH . 'jspdf.plugin.autotable.js');
		wp_enqueue_script('bzw_jspdf_nunito_font', BZW_JS_PATH . 'Nunito-Regular-normal.js');
  
    $translation_array = array(
      'credentials_copied' => __('Credentials copied to clipboard !', 'bzw-theme' ),
      'success_print' => __('You have successfully generated the students credentials file for this classroom, please check out your download folder.', 'bzw-theme' ),
    );

    // Localize the script with new data
    wp_localize_script( 'bzw_stdcred', 'bzw_stdcred', $translation_array );
  }
}

function schools_archive(){
   if( is_page('schools') ){
      $ajaxurl = admin_url('admin-ajax.php');
      wp_enqueue_script('jquery-ui-tabs');
      wp_enqueue_script('schools-bzw-script', BZW_JS_PATH . 'schools-stats.js' , array( 'jquery', 'jquery-ui-tabs' ), BZW_THEME_VERSION, true);//
      wp_enqueue_style('bzw-schools-archive-style', BZW_CSS_PATH .'schools_archive.css' );
      wp_add_inline_script('schools-bzw-script', 'var ajaxurl = ' . wp_json_encode($ajaxurl) . ';', 'before');
   }
}

// Enqueue custom collections styles and scripts
function bzw_enqueue_collections_assets() {
    // if (is_buddypress() && bp_is_groups_directory()) {
        wp_enqueue_style('bzw-collections-css', get_stylesheet_directory_uri() . '/assets/css/collections.css', array(), filemtime(get_stylesheet_directory() . '/assets/css/collections.css'));
        wp_enqueue_style('bzw-sidebar-css', get_stylesheet_directory_uri() . '/assets/css/sidebar.css', array(), filemtime(get_stylesheet_directory() . '/assets/css/sidebar.css'));
        wp_enqueue_style('bzw-create-css', get_stylesheet_directory_uri() . '/assets/css/create-classroom.css', array(), filemtime(get_stylesheet_directory() . '/assets/css/create-classroom.css'));
        wp_enqueue_style('bzw-cohorts-lesson-css', get_stylesheet_directory_uri() . '/assets/css/cohorts-lesson.css', array(), filemtime(get_stylesheet_directory() . '/assets/css/cohorts-lesson.css'));
        wp_enqueue_script('bzw-collections-js', get_stylesheet_directory_uri() . '/assets/js/collections.js', array('jquery'), filemtime(get_stylesheet_directory() . '/assets/js/collections.js'), true);
        wp_enqueue_script('bzw-simple-buddy-panel', get_stylesheet_directory_uri() . '/assets/js/simple-buddy-panel.js', array(),filemtime(get_stylesheet_directory() . '/assets/js/simple-buddy-panel.js'),true);
    // }
}
add_action('wp_enqueue_scripts', 'bzw_enqueue_collections_assets');


