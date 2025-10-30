<?php 

global $ld_active ;

$ld_active = false;

if (!defined('BZW_THEME_PATH')) {
    define('BZW_THEME_PATH', get_theme_root() . '/bizworld/');
}

if (!defined('BZW_IMG_ABS_PATH')) {
    define('BZW_IMG_ABS_PATH', BZW_THEME_PATH . 'assets/images/');
}

if (!defined('BZW_IMG_PATH')) {
    define('BZW_IMG_PATH', get_stylesheet_directory_uri() . '/assets/images/');
}

if (!defined('BZW_PLACEHOLDER_IMG')) {
    define('BZW_PLACEHOLDER_IMG', BZW_IMG_PATH . 'bzw-placeholder.svg');
}

if (!defined('BZW_CSS_PATH')) {
    define('BZW_CSS_PATH', get_stylesheet_directory_uri() . '/assets/css/');
}

if (!defined('BZW_JS_PATH')) {
    define('BZW_JS_PATH', get_stylesheet_directory_uri() . '/assets/js/');
}

if (!defined('BZW_DEP')) {
    define('BZW_DEP', BZW_THEME_PATH . 'core/dependencies/');
}

if (!defined('BZW_COMPONENT')) {
    define('BZW_COMPONENT', BZW_THEME_PATH . 'core/components/');
}

if (!defined('BZW_THEME_VERSION')) {
    define('BZW_THEME_VERSION', '3.0.0');
}

if ( ! defined( 'THEME_HOOK_PREFIX' ) ) {
    define( 'THEME_HOOK_PREFIX', 'bzw_theme_' );
}

if ( ! defined( 'BZW_SUPPORT' ) ) {
    define('BZW_SUPPORT', sprintf( __('Please get in touch with <a href="mailto:%s">bizworld support</a> or contact your organizational administrator', 'bzw-theme'), 'support@bizworld.org' ) );
}

if ( ! defined( 'bzw_icon' ) ) {
    define('bzw_icon', file_get_contents( BZW_IMG_ABS_PATH . 'bzw_icon.php'));
}

if ( ! defined( 'student_main_page' ) ) {
    define('student_main_page', home_url('/members/me/' . bb_learndash_profile_courses_slug() . '/'));
}

if ( ! defined( 'manager_main_page' ) && function_exists('get_last_user_school')) {
    define('manager_main_page', bp_get_group_permalink(groups_get_group(get_last_user_school())));
}

if ( ! defined( 'library_main_page' ) ) {
    define('library_main_page', home_url('/library/'));
}

if ( ! defined( 'libraries_manager_main_page' ) ) {
    define('libraries_manager_main_page', home_url('/libraries-dashboard/'));
}

// if learndash is active
if( in_array('sfwd-lms/sfwd_lms.php', apply_filters('active_plugins', get_option('active_plugins'))) || defined( 'LEARNDASH_VERSION' )){
    $ld_active = true;

    define('BZW_LD_PATH',  WP_PLUGIN_DIR . '/sfwd-lms/');

    define('BZW_LD_TEMPLATE_PATH',  WP_PLUGIN_DIR . '/sfwd-lms/themes/ld30/templates/');

    //sfwd-lms/themes/ld30/templates/modules/alert.php
}

