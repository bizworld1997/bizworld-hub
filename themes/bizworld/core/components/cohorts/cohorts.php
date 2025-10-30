<?php
/**
 * Cohorts Component
 * Main file to load all cohort components
 *
 * @package BizWorld
 */
if (!defined('ABSPATH')) {
    exit;
}
/* Define Constants */
define('COHORT_URL_PATH', get_stylesheet_directory_uri() . '/core/components/cohorts/');
define('COHORT_DIR', BZW_COMPONENT . 'cohorts/');
define('COHORT_JS_DIR', COHORT_URL_PATH . 'assets/js/');
define('COHORT_CSS_DIR', COHORT_URL_PATH . 'assets/css/');
define('COHORT_INCLUDES_DIR', COHORT_DIR . 'includes/');
define('COHORT_TEMPLATE_DIR', COHORT_DIR . 'templates/');

// Load required files
require_once COHORT_INCLUDES_DIR . 'class-cohort-manager.php';
require_once COHORT_INCLUDES_DIR . 'class-business-manager.php';
require_once COHORT_INCLUDES_DIR . 'mentor-student-connections.php';
require_once COHORT_INCLUDES_DIR . 'class-business-checkin-manager.php';
require_once COHORT_INCLUDES_DIR . 'class-bb-activity-validator.php';

// Load test and debug files if debugging is enabled
// if (defined('WP_DEBUG') && WP_DEBUG) {
//     require_once COHORT_INCLUDES_DIR . 'test-functions.php';
// }
// Static flag to prevent multiple initializations
static $bzw_cohorts_initialized = false;

/**
 * Initialize Cohorts component
 */
function bzw_init_cohorts_component() {
    global $bzw_cohorts_initialized;
    
    // Prevent multiple initializations
    if ($bzw_cohorts_initialized) {
        return;
    }
    
    error_log('BZW: Initializing Cohorts component');
    
    // Add styles and scripts
    add_action('wp_enqueue_scripts', 'bzw_enqueue_cohorts_assets');
    add_action('admin_enqueue_scripts', 'bzw_enqueue_cohorts_admin_assets');
    // Add admin menu
    add_action('admin_menu', 'bzw_add_cohorts_menu');
    
    // Register AJAX handlers
    add_action('wp_ajax_bzw_create_cohort', function() {
        $cohort_manager = BZW_Cohort_Manager::get_instance();
        if (method_exists($cohort_manager, 'handle_create_cohort')) {
            $cohort_manager->handle_create_cohort();
        } else {
            wp_send_json_error('Cohort manager does not have the create cohort handler method.');
        }
    });
    
    // Initialize mentor-student connections
    if (class_exists('BZW_Mentor_Student_Connections')) {
        $connections = BZW_Mentor_Student_Connections::get_instance();
        error_log('BZW: Successfully initialized Mentor-Student Connections');
    } else {
        error_log('BZW: ERROR - Mentor-Student Connections class not found');
    }
    
    $bzw_cohorts_initialized = true;
}

// Change to after_setup_theme to ensure all required components are loaded
add_action('after_setup_theme', 'bzw_init_cohorts_component');

/**
 * Add Cohorts menu item
 */
function bzw_add_cohorts_menu() {
    add_menu_page(
        __('Cohorts', 'bzw-theme'),
        __('Cohorts', 'bzw-theme'),
        'manage_options',
        'bzw-cohorts',
        'bzw_cohorts_page',
        'dashicons-groups',
        30
    );
}
/**
 * Cohorts page callback
 */
function bzw_cohorts_page() {
    include COHORT_TEMPLATE_DIR . 'create-cohort.php';
}
/**
 * Enqueue Cohorts assets for frontend
 */
function bzw_enqueue_cohorts_assets() {
    // Enqueue styles
    wp_enqueue_style(
        'bzw-cohorts-main-styles',
        COHORT_CSS_DIR . 'cohorts.css',
        array('bzw-global-style'),
        BZW_THEME_VERSION
    );
    // Add business specific styles
    wp_enqueue_style(
        'bzw-cohorts-business-styles',
        COHORT_CSS_DIR . 'businesses.css',
        array('bzw-cohorts-main-styles'),
        BZW_THEME_VERSION
    );
    // Add business check-in styles
    wp_enqueue_style(
        'bzw-cohorts-business-checkin-styles',
        COHORT_CSS_DIR . 'business-checkin.css',
        array('bzw-cohorts-business-styles'),
        '1.0.3'
    );
    wp_enqueue_style(
        'bzw-cohorts-mentors',
        COHORT_CSS_DIR . 'mentors.css',
        '1.0.1'
    );
    wp_enqueue_style(
        'bzw-cohorts-create-mentors',
        COHORT_CSS_DIR . 'create-mentors.css',
        BZW_THEME_VERSION
    );
    // Enqueue scripts
    wp_enqueue_script(
        'bzw-cohorts-main-scripts',
        COHORT_JS_DIR . 'cohorts.js',
        array('jquery', 'bzw-global-script'),
        BZW_THEME_VERSION,
        true
    );
    // Add business specific scripts
    wp_enqueue_script(
        'bzw-cohorts-business-scripts',
        COHORT_JS_DIR . 'business.js',
        array('jquery', 'bzw-cohorts-main-scripts'),
        BZW_THEME_VERSION,
        true
    );
    wp_enqueue_script(
        'bzw-cohorts-create-mentor-scripts',
        COHORT_JS_DIR . 'create-mentor.js',
        array('jquery', 'bzw-cohorts-main-scripts'),
        BZW_THEME_VERSION,
        true
    );
    wp_enqueue_script(
        'bzw-cohorts-mentor-scripts',
        COHORT_JS_DIR . 'mentor.js',
        array('jquery', 'bzw-cohorts-main-scripts'),
        '1.0.4',
        true
    );
    // Enqueue SweetAlert2 for better user experience
    wp_enqueue_script(
        'sweetalert2',
        'https://cdn.jsdelivr.net/npm/sweetalert2@11',
        array(),
        '11.0.0',
        true
    );
    wp_enqueue_script(
        'bzw-quiz-toggle-script',
        COHORT_JS_DIR . 'quiz-toggle.js',
        array('jquery', 'sweetalert2'),
        '1.0.4',
        true
    );
    // Add business checkin admin features script
    wp_enqueue_script(
        'bzw-business-checkin-admin',
        COHORT_JS_DIR . 'business-admin.js',
        array('jquery', 'sweetalert2'),
        '1.0.3  ',
        true
    );
    // Localize script with updated nonces
    wp_localize_script('bzw-cohorts-business-scripts', 'bzwBusiness', array(
        'ajaxurl' => admin_url('admin-ajax.php'),
        'nonces' => array(
            'create_business' => wp_create_nonce('bzw_create_business_nonce'),
            'delete_business' => wp_create_nonce('bzw_delete_business_nonce'),
            'manage_mentor_businesses' => wp_create_nonce('manage_mentor_businesses')
        ),
        'cohort_id' => function_exists('bp_get_current_group_id') ? bp_get_current_group_id() : 0
    ));
    wp_localize_script('bzw-cohorts-mentor-scripts', 'bzwMentor', array(
        'ajaxurl' => admin_url('admin-ajax.php'),
        'cohort_id' => function_exists('bp_get_current_group_id') ? bp_get_current_group_id() : 0,
        'nonces' => array(
            'create_mentor' => wp_create_nonce('bzw_create_mentor_nonce'),
            'manage_mentor_businesses' => wp_create_nonce('manage_mentor_businesses'),
            'delete_mentor' => wp_create_nonce('delete_mentor')
        )
    ));
    wp_localize_script('bzw-quiz-toggle-script', 'quiz_toggle_ajax', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('quiz_toggle_nonce')
    ));
    
    // Localize business checkin admin script
    wp_localize_script('bzw-business-checkin-admin', 'bzw_business_admin', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('bzw_business_admin_nonce'),
        'strings' => array(
            'download_success' => __('PDF generated successfully!', 'bzw-theme'),
            'download_error' => __('Error generating PDF. Please try again.', 'bzw-theme'),
            'view_quiz_success' => __('Loading quiz data...', 'bzw-theme'),
            'view_quiz_error' => __('Error loading quiz data. Please try again.', 'bzw-theme')
        )
    ));
    if (function_exists('bp_is_group') && bp_is_group()) {
        wp_enqueue_script('bzw-cohorts-main-scripts', COHORT_JS_DIR . 'cohorts.js', array('jquery'), BZW_THEME_VERSION, true);
        $cohort_id = bp_get_current_group_id();
        wp_localize_script('bzw-cohorts-main-scripts', 'bzwCohorts', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'cohort_id' => $cohort_id,
            'nonces' => array(
                'create_mentor' => wp_create_nonce('bzw_create_mentor_nonce')
            )
        ));
    }
}
/**
 * Enqueue Cohorts assets for admin
 */
function bzw_enqueue_cohorts_admin_assets($hook) {
    // Only load on our custom page
    if ($hook !== 'toplevel_page_bzw-cohorts') {
        return;
    }
    
    // Enqueue styles
    wp_enqueue_style(
        'bzw-cohorts-admin-main-styles',
        COHORT_CSS_DIR . 'cohorts.css',
        array('bzw-global-style'),
        BZW_THEME_VERSION
    );
    
    // Enqueue jQuery
    wp_enqueue_script('jquery');
    
    // Enqueue scripts
    wp_enqueue_script(
        'bzw-cohorts-admin-main-scripts',
        COHORT_JS_DIR . 'cohorts.js',
        array('jquery', 'bzw-global-script'),
        BZW_THEME_VERSION,
        true
    );
    
    // Localize script with explicit global variable
    wp_localize_script('bzw-cohorts-admin-main-scripts', 'bzwCohorts', array(
        'ajaxurl' => admin_url('admin-ajax.php'),
        'nonces' => array(
            'assign_mentor' => wp_create_nonce('assign_mentor_nonce'),
            'remove_mentor' => wp_create_nonce('remove_mentor_nonce'),
            'add_business_member' => wp_create_nonce('add_business_member_nonce'),
            'create_cohort' => wp_create_nonce('bzw_create_cohort_nonce')
        )
    ));
    
    // Add inline script as fallback for direct form access
    wp_add_inline_script('bzw-cohorts-admin-main-scripts', 'var bzwCohortsData = ' . json_encode(array(
        'ajaxurl' => admin_url('admin-ajax.php'),
        'nonces' => array(
            'create_cohort' => wp_create_nonce('bzw_create_cohort_nonce')
        )
    )) . ';', 'before');
}

function bzw_get_courses_for_business($category) {
    $args = array(
        'post_type' => 'sfwd-courses',
        'posts_per_page' => -1,
        'tax_query' => array(
            array(
                'taxonomy' => 'ld_course_category',
                'field' => 'slug',
                'terms' => $category
            )
        )
    );
    
    $courses = get_posts($args);
    return array_map(function($course) {
        return $course->ID;
    }, $courses);
}

/**
 * Enroll a user in a course
 */
function bzw_enroll_user_in_course($user_id, $course_id) {
    if (function_exists('ld_update_course_access')) {
        return ld_update_course_access($user_id, $course_id, false);
    }
    
    // Fallback to direct meta update if LearnDash function not available
    update_user_meta($user_id, 'course_' . $course_id . '_access_from', time());
    return true;
} 