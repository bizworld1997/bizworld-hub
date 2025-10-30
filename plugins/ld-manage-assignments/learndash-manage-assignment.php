<?php

/**
 * Plugin Name: LearnDash Manage Assignment
 * Plugin URI: https://wooninjas.com/downloads/learndash-manage-assignments/
 * Description: This add-on allows site admins to reject the LearnDash assignments and allows students to resubmit the rejected assignments.
 * Version: 1.1.3
 * Requires at least: 5.1
 * Tested up to: 6.0
 * Stable tag: 1.1.3
 * Author: WooNinjas
 * Author URI: https://wooninjas.com/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: learnDash-manage-assignment
 * Doman Path: /languages
 */


// Exit if accessed directly
if (!defined('ABSPATH')) exit;

// Plugin version
define('LD_MANAGE_ASSIGNMENT_VER', '1.1.3');

if (!class_exists('LD_Manage_Assignemnt')) {

    /**
     * Main LD_Manage_Assignemnt class
     *
     * @since       1.0.0
     */
    class LD_Manage_Assignemnt
    {

        /**
         * @var         LD_Manage_Assignemnt $instance The one true LD_Manage_Assignemnt
         * @since       1.0.0
         */
        private static $instance;


        /**
         * Get active instance
         *
         * @access      public
         * @since       1.0.0
         * @return      object self::$instance The one true LD_Manage_Assignemnt
         */
        public static function instance()
        {
            if (!self::$instance) {
                self::$instance = new LD_Manage_Assignemnt();
                self::$instance->setup_constants();
                self::$instance->includes();
                self::$instance->hooks();
            }

            return self::$instance;
        }


        /**
         * Setup plugin constants
         *
         * @access      private
         * @since       1.0.0
         * @return      void
         */
        private function setup_constants()
        {

            /**
             * Plugin Text Domain
             */
            // define('LD_MANAGE_ASSIGNMENT_TEXT_DOMAIN', 'learnDash-manage-assignment');

            // Plugin Path
            define('LD_MANAGE_ASSIGNMENT_DIR', plugin_dir_path(__FILE__));

            define('LD_MANAGE_ASSIGNMENT_DIR_FILE', LD_MANAGE_ASSIGNMENT_DIR . basename(__FILE__));

            // Plugin Includes Folder Path
            define('LD_MANAGE_ASSIGNMENT_INCLUDES_DIR', trailingslashit(LD_MANAGE_ASSIGNMENT_DIR . 'includes'));

            // Plugin URL
            define('LD_MANAGE_ASSIGNMENT_URL', trailingslashit(plugins_url('', __FILE__)));

            // Plugin Assets URL
            define('LD_MANAGE_ASSIGNMENT_ASSETS_URL', trailingslashit(LD_MANAGE_ASSIGNMENT_URL . 'assets'));
        }


        /**
         * Include necessary files
         *
         * @access      private
         * @since       1.0.0
         * @return      void
         */
        private function includes()
        {

            /**
             * admin file
             * LearnDash Manage Assignment Reject Button Class
             */
            require_once LD_MANAGE_ASSIGNMENT_INCLUDES_DIR . 'admin/learndash-manage-assignment-reject-btn.php';

            /**
             * admin file
             * LearnDash Manage Assignment Reject Button Ajax Handler             
             */
            require_once LD_MANAGE_ASSIGNMENT_INCLUDES_DIR . 'admin/ajax_handler/learndash-manage-assignment-ajax_handler.php';

            /**
             * admin file
             * LearnDash Manage Assignment Email save setting            
             */
            require_once LD_MANAGE_ASSIGNMENT_INCLUDES_DIR . 'admin/ajax_handler/learndash-manage-assignment-email-setting.php';

            /**
             * admin file
             * LearnDash Manage Assignment Admin Settings             
             */
            require_once LD_MANAGE_ASSIGNMENT_INCLUDES_DIR . 'admin/settings/options.php';

            /**
             * public file
             * LearnDash Manage Assignment Reject Button on fronend             
             */
            require_once LD_MANAGE_ASSIGNMENT_INCLUDES_DIR . 'public/learndash-manage-assignment-public.php';

            /**
             * public file
             * LearnDash Manage Assignment ajax_handler Resubmit Button on Fronend             
             */
            require_once LD_MANAGE_ASSIGNMENT_INCLUDES_DIR . 'public/ajax_handler/learndash_manage_assignment_resubmit_btn.php';

            /**
             * LearnDash Manage Assignment Assets Loader
             */
            require_once LD_MANAGE_ASSIGNMENT_INCLUDES_DIR . 'ldpr-scripts-loader.php';
        }


        /**
         * Run action and filter hooks
         *
         * @access      private
         * @since       1.0.0
         * @return      void
         *
         */
        private function hooks()
        {
        }
    }
} // End if class_exists check


/**
 * Display admin notifications if dependency not found.
 */
function ldmas_dependency_check()
{
    if (!current_user_can('manage_options') || !is_admin()) {
        return;
    }

    if (!class_exists('SFWD_LMS')) {
        $class   = 'notice is-dismissible error';
        $message = __('LearnDash Manage Assignment add-on requires <a href="https://www.learndash.com" target="_BLANK">LearnDash</a> plugin to be activated.', 'learnDash-manage-assignment');
        printf('<div id="message" class="%s"> <p>%s</p></div>', $class, $message);
        deactivate_plugins(plugin_basename(__FILE__));
    }
    return true;
}

/**
 * @return bool
 */
function LD_Manage_Assignemnt()
{
    if (!class_exists('SFWD_LMS')) {
        add_action('admin_notices', 'ldmas_dependency_check');
        return false;
    }

    $GLOBALS['LD_Manage_Assignemnt'] = LD_Manage_Assignemnt::instance();
}
add_action('plugins_loaded', 'LD_Manage_Assignemnt');

add_action('init', 'wpdocs_load_textdomain');

/**
 * Load plugin textdomain.
 */
function wpdocs_load_textdomain()
{
    load_plugin_textdomain('learnDash-manage-assignment', false, dirname(plugin_basename(__FILE__)) . '/languages');
}
