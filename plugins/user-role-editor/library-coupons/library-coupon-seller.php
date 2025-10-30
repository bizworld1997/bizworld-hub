<?php
/**
 * Plugin Name: Library Coupon Seller
 * Plugin URI: mailto:tofahimfoysal@gmail.com
 * Description: Allow library users to sell coupons.
 * Version: 1.0
 * Author: Fahim Foysal
 * Author URI: mailto:tofahimfoysal@gmail.com
 */

// Prevent direct access to the file
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

include_once plugin_dir_path( __FILE__ ) . 'content.php';

// Register activation hook
register_activation_hook( __FILE__, 'create_library_coupon_orders_table' );

// Function to create custom table
function create_library_coupon_orders_table() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'library_coupon_orders';

    // SQL query to create table
    $sql = "CREATE TABLE IF NOT EXISTS $table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        seller_id mediumint(9) NOT NULL,
        order_no varchar(255) NOT NULL,
        customer_name varchar(255) NOT NULL,
        school_name varchar(255) NOT NULL,
        email varchar(255) NOT NULL,
        phone_number varchar(255) NOT NULL,
        date_of_purchase datetime NOT NULL,
        price decimal(10,2) NOT NULL,
        license_type varchar(20) NOT NULL,
        PRIMARY KEY (id)
    )";

    // Execute SQL query
    require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
    dbDelta( $sql );
}

// Function to create a custom role with specific capabilities
function create_library_user_role() {
    add_role(
        'library',
        'Library',
        array(
            'read' => true,
        )
    );
}

// Function to add custom capability to custom role
function add_library_capability() {
    $role = get_role( 'library' );
    if ( $role ) {
        $role->add_cap( 'library_capability' );
        $role->add_cap( 'read' );
        $role->add_cap( 'view_woocommerce_reports' );
        $role->add_cap( 'edit_shop_orders' );
        $role->add_cap( 'view_shop_orders' );
        $role->add_cap( 'read_private_shop_orders' );
        $role->add_cap( 'view_order' );
    }
}

// Function to create libraries_manager role
function create_libraries_manager_role() {
    add_role(
        'libraries_manager',
        'Libraries Manager',
        array(
            'read' => true,
        )
    );
}

// Function to add custom capability to libraries_manager role
function add_libraries_manager_capability() {
    $role = get_role( 'libraries_manager' );
    if ( $role ) {
        $role->add_cap( 'libraries_manager' );
        $role->add_cap( 'read' );
        $role->add_cap( 'view_woocommerce_reports' );
        $role->add_cap( 'edit_shop_orders' );
        $role->add_cap( 'view_shop_orders' );
        $role->add_cap( 'read_private_shop_orders' );
        $role->add_cap( 'view_order' );
    }
}




// Function to remove custom role on plugin deactivation
function library_plugin_deactivate() {
    remove_role( 'library' );
}

// Enqueue scripts and styles
function enqueue_datatable_assets() {
    if( (function_exists('is_library_manage_page') && is_library_manage_page()) || (function_exists('is_library_page') && is_library_page()) ){
        wp_enqueue_script('jquery');
        wp_enqueue_style( 'datatables-css', '//cdn.datatables.net/2.0.8/css/dataTables.dataTables.min.css', array(), '2.0.8' );
        wp_enqueue_script( 'datatables-js', '//cdn.datatables.net/2.0.8/js/dataTables.min.js', array( 'jquery' ), '2.0.8', true );
        wp_enqueue_style( 'library-page-styles', plugin_dir_url( __FILE__ ) . 'library-styles.css', array(), '1.2.1' );
        wp_enqueue_script( 'library-page-scripts', plugin_dir_url( __FILE__ ) . 'library-scripts.js', array(
            'jquery',
            'datatables-js'
        ), '1.2.1', true );

        wp_localize_script('library-page-scripts', 'ajaxData', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('custom_nonce')
        ));
    }

}

add_action( 'wp_enqueue_scripts', 'enqueue_datatable_assets' );

// Function to display custom content using a shortcode
function library_seller_page_shortcode() {
    if ( ! current_user_can( 'library_capability' ) && ! current_user_can( 'administrator' ) ) {
        return 'You do not have permission to view this page.';
    }

    ob_start();
    lib_seller_shortcode_content();

    return ob_get_clean();
}

add_shortcode( 'library_coupon_seller', 'library_seller_page_shortcode' );

// Add custom user meta field to user profile
add_action( 'show_user_profile', 'add_custom_user_meta_field' );
add_action( 'edit_user_profile', 'add_custom_user_meta_field' );

function add_custom_user_meta_field( $user ) {
    if ( in_array( 'library', $user->roles ) ) {
        ?>
        <h3><?php _e( 'Library Coupon', 'text-domain' ); ?></h3>
        <table class="form-table">
            <tr>
                <th><label for="library_coupon_field"><?php _e( 'Coupon code', 'text-domain' ); ?></label></th>
                <td>
                    <input type="text" name="library_coupon_field" id="library_coupon_field"
                           value="<?php echo esc_attr( get_the_author_meta( 'library_coupon_field', $user->ID ) ); ?>"
                           class="regular-text"/>
                    <p class="description"><?php _e( 'Enter assigned coupon.', 'text-domain' ); ?></p>
                </td>
            </tr>
        </table>
        <?php
    }
}

add_action('wp_ajax_update_client_email', 'update_client_email');
add_action('wp_ajax_resend_woocommerce_email', 'resend_woocommerce_email');

function update_client_email() {
    check_ajax_referer('custom_nonce', 'nonce');

    $order_id = intval($_POST['order_id']);
    $new_email = sanitize_email($_POST['email']);

    global $wpdb;
    $prefix = $wpdb->prefix;
    
    // Update the email in the custom table
    $wpdb->update("{$prefix}library_coupon_orders", ['email' => $new_email], ['order_no' => $order_id]);

    wp_send_json_success('Email updated successfully.');
}

function resend_woocommerce_email() {
    check_ajax_referer('custom_nonce', 'nonce');

    $order_id = intval($_POST['order_id']);
    $order = wc_get_order($order_id);

    if ($order) {
        WC()->mailer()->emails['WC_Email_Customer_Completed_Order']->trigger($order->get_id());
        wp_send_json_success('Email resent successfully.');
    } else {
        wp_send_json_error('Failed to resend email.');
    }
}





// Save custom user meta field
add_action( 'personal_options_update', 'save_custom_user_meta_field' );
add_action( 'edit_user_profile_update', 'save_custom_user_meta_field' );

function save_custom_user_meta_field( $user_id ) {
    if ( ! current_user_can( 'edit_user', $user_id ) ) {
        return false;
    }

    $user = get_user_by( 'id', $user_id );
    if ( in_array( 'library', $user->roles ) ) {
        update_user_meta( $user_id, 'library_coupon_field', sanitize_text_field( $_POST['library_coupon_field'] ) );
    }
}

add_action('wp_ajax_get_school_data', 'handle_get_school_data');

// Register activation hook to create custom role and add capabilities
register_activation_hook( __FILE__, 'create_library_user_role' );
register_activation_hook( __FILE__, 'create_libraries_manager_role' );
register_activation_hook( __FILE__, 'add_library_capability' );
register_activation_hook( __FILE__, 'add_libraries_manager_capability' );

// Register deactivation hook to remove custom role
register_deactivation_hook( __FILE__, 'library_plugin_deactivate' );

// Hook to ensure custom capability is added
add_action( 'admin_init', 'add_library_capability' );
add_action( 'admin_init', 'add_libraries_manager_capability' );

add_filter('woocommerce_order_is_visible', 'allow_library_view_order', 10, 2);

function allow_library_view_order($visible, $order) {
    if (current_user_can('library_capability') || current_user_can('libraries_manager')) {
        $visible = true;
    }
    return $visible;
}

function add_library_nav_link($items, $args) {
    // Check if the current menu being displayed is the primary menu
    if ($args->theme_location == 'primary') {
        // Check if the user is logged in and has the 'library' role
        if (is_user_logged_in() && current_user_can('library')) {
            // Add the custom link
            $items .= '<li class="menu-item"><a href="' . esc_url(home_url('/licenses-dashboard')) . '">Licenses Dashboard</a></li>';
        }
    }
    return $items;
}
add_filter('wp_nav_menu_items', 'add_library_nav_link', 10, 2);


// Add library manager shortcode
add_shortcode( 'library_manager', 'library_manager_page_shortcode' );

function library_manager_page_shortcode() {
    if ( !current_user_can('libraries_manager') && ! current_user_can( 'administrator' ) ) {
        return 'You do not have permission to view this page.';
    }

    ob_start();
    lib_manager_shortcode_content();

    return ob_get_clean();
}

// Register the shortcode
add_shortcode('library_sales', 'display_library_sales');

function display_library_sales() {
    if ( !current_user_can('libraries_manager') && ! current_user_can( 'administrator' ) ) {
        return 'You do not have permission to view this page.';
    }

    ob_start();
    display_sales_statistics();
  
    return ob_get_clean();
}

add_shortcode('library_sales_overview', 'display_sales_overview_');

function display_sales_overview_() {
    if ( !current_user_can('libraries_manager') && ! current_user_can( 'administrator' ) ) {
        return 'You do not have permission to view this page.';
    }

    ob_start();

    display_sales_overview();
   
    return ob_get_clean();
}



function add_custom_menu_item_for_library_role($items, $args) {
    // Check if the current user has the 'library' role
    if (current_user_can('library') && ! current_user_can( 'administrator' )) {
        // Define the custom menu item
        $custom_item = '<li class="menu-item" ><a  style="font-size: 16px;" href="' . esc_url(home_url('/library')) . '"><i class="_mi _before bb-icon-l buddyboss bb-icon-membership-card" aria-hidden="true"></i>Licenses Dashboard</a></li>';
        
        // Return only the custom item
        return $custom_item;
    }
    
    return $items;
}
add_filter('wp_nav_menu_items', 'add_custom_menu_item_for_library_role', 10, 2);


function add_custom_menu_items_for_library_role($items, $args) {
    // Check if the current user has the 'library' role
    if (current_user_can('libraries_manager') && ! current_user_can( 'administrator' )) {
        // Define the first custom menu item
        $custom_item_1 = '<li class="menu-item" ><a  style="font-size: 18px;" href="' . esc_url(home_url('/manage-libraries')) . '"><i class="_mi _before bb-icon-l buddyboss bb-icon-membership-card" aria-hidden="true"></i>Manage Libraries</a></li>';
        $custom_item_2 = '<li class="menu-item" ><a  style="font-size: 18px;" href="' . esc_url(home_url('/libraries-dashboard')) . '"><i class="_mi _before bb-icon-l buddyboss bb-icon-membership-card" aria-hidden="true"></i>Libraries Dashboard</a></li>';
        $custom_item_3 = '<li class="menu-item" ><a  style="font-size: 18px;" href="' . esc_url(home_url('/libraries-sales_overview')) . '"><i class="_mi _before bb-icon-l buddyboss bb-icon-membership-card" aria-hidden="true"></i>sales overview</a></li>';
        return $custom_item_1 . $custom_item_2 .  $custom_item_3;
    }
    
    // Return the original menu items for users without the 'library' role
    return $items;
}
add_filter('wp_nav_menu_items', 'add_custom_menu_items_for_library_role', 10, 2);


?>
