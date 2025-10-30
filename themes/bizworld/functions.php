<?php
// use BZW\src\MenuDisplay;
/**
 * @package Bizworld
 * 
* @since V1
 * @updated V3
 */

/****************************** BUDDYPANEL INTEGRATION ******************************/

require_once 'core/components/buddypanel-integration.php';

/****************************** BIZWORLD LIBRARY ******************************/

require_once 'core/components/bizworld-library/bizworld-library-post-type.php';
require_once 'core/components/bizworld-library/bizworld-library-functions.php';

/****************************** MENU BUILDER ******************************/

// require_once 'core/components/menu-manager/src/MenuDisplay.php';
require_once 'core/components/menu-manager/src/menu-builder.php';

/****************************** THEME SETUP ******************************/

/**
 * Sets up theme for translation
 *
 * @since V1
 */
function bzw_theme_languages()
{
  /**
   * Makes child theme available for translation.
   * Translations can be added into the /languages/ directory.
   */
  load_theme_textdomain( 'bzw-theme', get_stylesheet_directory() . '/languages' );
}
add_action( 'init', 'bzw_theme_languages' ); // Changed from after_setup_theme to init

/****************************** Define constants and global variables ******************************/

require_once 'core/bzw-global-variables.php';

/****************************** Enqueue styles and scripts ******************************/

// Ensure parent theme is loaded
// if (function_exists('buddyboss_theme')) {
    require 'core/bzw-styles-scripts.php';
// }

/****************************** Components ******************************/

require_once 'core/bzw-components.php';
// require_once get_stylesheet_directory() . '/core/bzw_new_added_ajax.php';

/****************************** MENU REFACTOR TESTING (REMOVE IN PRODUCTION) ******************************/

// if (defined('WP_DEBUG') && WP_DEBUG) {
//     require_once 'core/components/menu-testing.php';
// }

// /****************************** MENU REFACTOR MIGRATION ******************************/

// require_once 'core/components/menu-migration.php';

// Uncomment to load additional components as needed:
// require_once get_stylesheet_directory() . '/core/components/manage-cohorts-view/manage-cohorts-view.php';
// require_once get_stylesheet_directory() . '/core/components/manage-mentors/loader.php';

// Add any additional theme-wide hooks, filters, or setup below as needed.

// function bzw_enqueue_sidebar_dropdown_script() {
//     wp_enqueue_script(
//         'bzw-sidebar-dropdown',
//         get_stylesheet_directory_uri() . '/assets/js/sidebar-dropdown.js',
//         array(),
//         filemtime(get_stylesheet_directory() . '/assets/js/sidebar-dropdown.js'),
//         true
//     );
//     // Localize ajaxurl for frontend JS
//     wp_localize_script('bzw-sidebar-dropdown', 'bzwSidebarDropdown', array(
//         'ajaxurl' => admin_url('admin-ajax.php')
//     ));
// }
// add_action('wp_enqueue_scripts', 'bzw_enqueue_sidebar_dropdown_script');

/**
 * Load core components
 */
function bzw_load_core_components() {
    // Load Cohorts component
    require_once get_stylesheet_directory() . '/core/components/cohorts/cohorts.php';
    
    // Initialize Cohorts component
    bzw_init_cohorts_component();
}
// add_action('init', 'bzw_load_core_components'); // Changed from after_setup_theme to init

/**
 * Enqueue css for costum documentation template
*/
function bzw_enqueue_documentation_styles() {
    if (is_singular('sfwd-lessons')) {
        wp_enqueue_style(
            'bzw-documentation-style',
            get_stylesheet_directory_uri() . '/assets/css/documentation-lesson.css',
            array(),
            filemtime(get_stylesheet_directory() . '/assets/css/documentation-lesson.css')
        );
    }
}
add_action('wp_enqueue_scripts', 'bzw_enqueue_documentation_styles');

function enqueue_checkout_styles() {
    // Debug: Log when function runs
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log('enqueue_checkout_styles function called. is_checkout: ' . (is_checkout() ? 'true' : 'false'));
    }
    
    // Check if WooCommerce is active
    if (!class_exists('WooCommerce')) {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('WooCommerce not active - checkout styles not loaded');
        }
        return;
    }
    
    if (!is_checkout()) return;
    
    $css_file = get_stylesheet_directory() . '/assets/css/checkout.css';
    $css_uri = get_stylesheet_directory_uri() . '/assets/css/checkout.css';
    
    if (file_exists($css_file)) {
        $version = filemtime($css_file);
        wp_enqueue_style(
            'custom-checkout-style', 
            $css_uri, 
            array('woocommerce-general'), 
            $version
        );
    } else if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log('Checkout CSS file not found: ' . $css_file);
    }
}
add_action('wp_enqueue_scripts', 'enqueue_checkout_styles', 20);

function enqueue_checkout_scripts() {
    // Debug: Log when function runs
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log('enqueue_checkout_scripts function called. is_checkout: ' . (is_checkout() ? 'true' : 'false'));
    }
    
    // Check if WooCommerce is active
    if (!class_exists('WooCommerce')) {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('WooCommerce not active - checkout scripts not loaded');
        }
        return;
    }
    
    if (!is_checkout()) return;
    
    $js_file = get_stylesheet_directory() . '/assets/js/myjs.js';
    $js_uri = get_stylesheet_directory_uri() . '/assets/js/myjs.js';
    
    if (file_exists($js_file)) {
        $version = filemtime($js_file);
        wp_enqueue_script(
            'custom-checkout-script', 
            $js_uri, 
            array('jquery', 'wc-checkout'), 
            $version, 
            true
        );
        
        // Enhanced localization with fresh nonces
        wp_localize_script('custom-checkout-script', 'bzw_checkout_data', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('checkout_nonce'),
            'classroom_nonce' => wp_create_nonce('classroom_nonce'),
            'wc_nonce' => wp_create_nonce('update-order-review'),
            'session_id' => WC()->session ? WC()->session->get_customer_id() : '',
        ));
    } else if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log('Checkout JS file not found: ' . $js_file);
    }
}
add_action('wp_enqueue_scripts', 'enqueue_checkout_scripts', 20);

// Add session refresh mechanism for checkout
function bzw_refresh_checkout_session() {
    if (!is_checkout()) return;
    
    // Ensure WooCommerce session is active
    if (WC()->session && !WC()->session->get_customer_id()) {
        WC()->session->set_customer_session_cookie(true);
    }
    
    // Prevent WooCommerce from clearing the cart hash
    add_filter('woocommerce_cart_hash', function($hash) {
        if (empty($hash) && !empty(WC()->cart->get_cart())) {
            return md5(json_encode(wc_clean(WC()->cart->get_cart_for_session())));
        }
        return $hash;
    });
}
add_action('wp_head', 'bzw_refresh_checkout_session');

// Ensure WooCommerce session persists for AJAX requests
function bzw_ensure_session_for_ajax() {
    if (wp_doing_ajax() && isset($_POST['action']) && 
        in_array($_POST['action'], ['add_classroom_to_cart', 'remove_classroom_from_cart', 'get_cart_classrooms', 'clear_cart_classrooms'])) {
        
        // Start WooCommerce session if not already started
        if (!WC()->session->has_session()) {
            WC()->session->set_customer_session_cookie(true);
        }
        
        // Ensure cart is loaded
        WC()->cart->get_cart();
    }
}
// add_action('init', 'bzw_ensure_session_for_ajax', 5);

// Force WooCommerce to maintain session for classroom AJAX operations
function bzw_force_wc_session_for_checkout() {
    if (is_checkout() || wp_doing_ajax()) {
        // Ensure WooCommerce is loaded
        if (class_exists('WooCommerce')) {
            // Start session if not started
            if (!WC()->session->has_session()) {
                WC()->session->set_customer_session_cookie(true);
            }
            
            // Force session persistence
            add_action('wp_loaded', function() {
                if (WC()->session && !WC()->session->has_session()) {
                    WC()->session->set_customer_session_cookie(true);
                }
            });
        }
    }
}
add_action('template_redirect', 'bzw_force_wc_session_for_checkout', 1);

// Prevent WooCommerce from destroying session during AJAX calls
function bzw_preserve_wc_session_during_ajax() {
    if (wp_doing_ajax() && isset($_POST['action']) && 
        in_array($_POST['action'], ['add_classroom_to_cart', 'remove_classroom_from_cart', 'get_cart_classrooms', 'clear_cart_classrooms'])) {
        
        // Prevent session cleanup during our AJAX operations
        remove_action('shutdown', array(WC()->session, 'save_data'), 20);
        add_action('shutdown', function() {
            if (WC()->session) {
                WC()->session->save_data();
            }
        }, 25);
    }
}
add_action('init', 'bzw_preserve_wc_session_during_ajax', 1);

// Add inline script to verify checkout functionality
function bzw_checkout_verification_script() {
    if (!is_checkout()) return;
    ?>
    <script>
    jQuery(document).ready(function($) {
        // Force show debug info in console
        setTimeout(function() {
            console.log('BZW Checkout Fields Check:');
            console.log('Access Type:', $('input[name="billing_access_type"]').length);
            console.log('School Name:', $('#billing_school_name').length);
            console.log('Classroom Name:', $('#billing_classroom_name').length);
            console.log('Teaching Location:', $('input[name="billing_teaching_location"]').length);
            console.log('WooCommerce Session ID:', typeof bzw_checkout_data !== 'undefined' ? bzw_checkout_data.session_id : 'undefined');
            console.log('Available Nonces:', {
                classroom_nonce: typeof bzw_checkout_data !== 'undefined' ? bzw_checkout_data.classroom_nonce : 'undefined',
                wc_nonce: typeof bzw_checkout_data !== 'undefined' ? bzw_checkout_data.wc_nonce : 'undefined'
            });
            
            // Force update functions to run
            if (typeof updateSchoolNameRequirement === 'function') {
                updateSchoolNameRequirement();
            }
            if (typeof updateOrganizationDetailsField === 'function') {
                updateOrganizationDetailsField();
            }
        }, 1000);
    });
    </script>
    <?php
}
add_action('wp_footer', 'bzw_checkout_verification_script', 25);

// Handler to get fresh nonce for classroom operations
function bzw_get_fresh_nonce() {
    // Create a fresh nonce
    $fresh_nonce = wp_create_nonce('classroom_nonce');
    
    wp_send_json_success(array(
        'nonce' => $fresh_nonce,
        'session_id' => WC()->session ? WC()->session->get_customer_id() : ''
    ));
}
add_action('wp_ajax_get_fresh_nonce', 'bzw_get_fresh_nonce');
add_action('wp_ajax_nopriv_get_fresh_nonce', 'bzw_get_fresh_nonce');

// Include thankyou page functions
require_once get_stylesheet_directory() . '/inc/thankyou-functions.php';

// require_once get_stylesheet_directory() . '/woo-thank-you-popup.php'; // popup for thank you page



