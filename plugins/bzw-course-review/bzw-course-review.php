<?php
/**
 * Plugin Name:         BZW course Review and Feedback
 * Plugin URI:          https://bizworld.org/
 * Description:         This plugin provides a feature to rate, review and feedback on bizworld courses .
 * Version:             2.2.0
 * Author:              BZW
 * Author URI:          https://bizworld.org/
 * Text Domain:         bzw_ld_course_review
 * Domain Path:         /languages
 *
 * @package RatingsReviewsFeedback
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'RRF_PLUGIN_FILE' ) ) {
	define( 'RRF_PLUGIN_FILE', __FILE__ );
}

if ( ! defined( 'RRF_PLUGIN_PATH' ) ) {
	define( 'RRF_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
}

if ( ! defined( 'RRF_PLUGIN_URL' ) ) {
	define( 'RRF_PLUGIN_URL', plugins_url( '', __FILE__ ) );
}

add_action( 'plugins_loaded', 'rrf_load_textdomain' );
/**
 * Load plugin textdomain.
 */
function rrf_load_textdomain() {
	load_plugin_textdomain( 'bzw_ld_course_review', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}

// Loading all constants.
include_once 'includes/constants.php';
// Loading all the helper(pluggable) functions.
include_once 'includes/functions.php';
// Loading all deprecated functions.
include_once 'includes/deprecated-functions.php';

global $rrf_plugin_data;
/**
 * This has to be done on plugins_loaded or after that as it will need dependent plugin versions.
 */
//add_action( 'plugins_loaded', 'rrf_load_licensing_module' );

// BZW Disable licensing 

if ( ! function_exists( 'rrf_load_licensing_module' ) ) {
	/**
	 * Change file paths if not accessed from main file
	 */
	function rrf_load_licensing_module() {
		global $rrf_plugin_data;
		$rrf_plugin_data = include_once 'license.config.php';
		include_once 'licensing/class-bzw-license.php';
		new \Licensing\bzwLicense( $rrf_plugin_data );
		$rrf_version = get_option( 'rrf_plugin_version', false );
		if ( false === $rrf_version ) {
			update_option( 'rrf_plugin_version', bzw_LD_COURSE_VERSION );
		}
	}
}

add_action( 'plugins_loaded', 'rrf_load_plugin_files', 1 );

if ( ! function_exists( 'rrf_load_plugin_files' ) ) {
	/**
	 * Load all the plugin files.
	 */
	function rrf_load_plugin_files() {
		include_once RRF_PLUGIN_PATH . 'includes/class-rrf-custom-db-table.php';
		include_once RRF_PLUGIN_PATH . 'admin/admin.php';        // loading all admin e.g(dashboard) related functionality.
		include_once RRF_PLUGIN_PATH . 'public/public.php';      // loading all front-end related functionality.
	}
}
if ( ! function_exists( 'bzw_crr_check_ld_activation' ) ) {
	/**
	 * To check whether LearnDash is activated or not. If not then notify the admin.
	 */
	function bzw_crr_check_ld_activation() {
		// if multisite.
		if ( is_multisite() ) {
			if ( ! function_exists( 'is_plugin_active_for_network' ) ) {
				include_once ABSPATH . '/wp-admin/includes/plugin.php';
			}

			if ( in_array( 'sfwd-lms/sfwd_lms.php', apply_filters( 'active_plugins', get_option( 'active_plugins' ) ), true ) ) {
				return;
			}

			if ( ! is_plugin_active_for_network( 'sfwd-lms/sfwd_lms.php' ) ) {
				echo bzw_LD_COURSE_ACTIVATION_MSG;// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
		} elseif ( ! in_array( 'sfwd-lms/sfwd_lms.php', apply_filters( 'active_plugins', get_option( 'active_plugins' ) ), true ) ) {
			echo bzw_LD_COURSE_ACTIVATION_MSG;// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}
}

// to notify user to activate LearnDash, if not activated.
add_action( 'admin_notices', 'bzw_crr_check_ld_activation' );


register_activation_hook( __FILE__, 'bzw_course_review_plugin_activate' );
if ( ! function_exists( 'bzw_course_review_plugin_activate' ) ) {
	/**
	 * Adding capabilites to admin and instructor role.
	 *
	 * @param bool $network_wide [is network wide].
	 */
	function bzw_course_review_plugin_activate( $network_wide ) {
		include_once RRF_PLUGIN_PATH . 'admin/admin.php';  
		global $wp_roles;
		$roles        = $wp_roles->roles;
		$all_role_ids = array();

		foreach ( $roles as $role_id => $role ) {
			$all_role_ids[] = $role_id;
			unset( $role );
		}

		$admin_capabilities  = array(
			// for rating and review.
			'read_private_bzw_course_reviews',
			'publish_bzw_course_reviews',
			'edit_bzw_course_reviews',
			'edit_published_bzw_course_reviews',
			'edit_private_bzw_course_reviews',
			'edit_others_bzw_course_reviews',
			'delete_bzw_course_reviews',
			'delete_published_bzw_course_reviews',
			'delete_private_bzw_course_reviews',
			'delete_others_bzw_course_reviews',
			// for feedback.
			'read_private_bzw_course_feedbacks',
			'publish_bzw_course_feedbacks',
			'edit_bzw_course_feedbacks',
			'edit_published_bzw_course_feedbacks',
			'edit_private_bzw_course_feedbacks',
			'edit_others_bzw_course_feedbacks',
			'delete_bzw_course_feedbacks',
			'delete_published_bzw_course_feedbacks',
			'delete_private_bzw_course_feedbacks',
			'delete_others_bzw_course_feedbacks',
		);
		$limited_capabilites = array(
			'read_private_bzw_course_reviews',
			'edit_bzw_course_reviews',
			// 'edit_published_bzw_course_reviews' ,
			'edit_private_bzw_course_reviews',
		);
		$full_access_users   = array(
			'administrator',
			'bzw_admin',
			// 'bzw_instructor',
		);

		$limited_access_users = array_diff( $all_role_ids, $full_access_users );

		if ( is_multisite() && $network_wide ) {
			global $wpdb;
			foreach ( $wpdb->get_col( "SELECT blog_id FROM $wpdb->blogs" ) as $blog_id ) {
				switch_to_blog( $blog_id );
				rrf_add_capabilities( $full_access_users, $admin_capabilities );
				/*rrf_add_capabilities($limited_access_users, $limited_capabilites);*/
				restore_current_blog();
			}
		} else {
			rrf_add_capabilities( $full_access_users, $admin_capabilities );
			/*rrf_add_capabilities($limited_access_users, $limited_capabilites);*/
		}
		unset( $limited_capabilites );
		unset( $limited_access_users );

		//Register post types and flush Rewrite rules
		if (class_exists('\ns_bzw_ld_course_review\Course_Review_CPT') && class_exists('\ns_bzw_ld_course_review\Course_Feedback_CPT') )
		{
			$review_instance = \ns_bzw_ld_course_review\Course_Review_CPT::get_instance();
			$feedback_instance = \ns_bzw_ld_course_review\Course_Feedback_CPT::get_instance();
			$review_instance->create_post_type();
			$feedback_instance->create_post_type();
			
			flush_rewrite_rules();
		}
		else
		{
			throw new Exception('Class does not exist.');
		}		
	}
}
