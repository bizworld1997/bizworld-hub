<?php
/**
 * WooCommerce Thank You Popup - Instant Redirect Version
 *
 * This file must be included in functions.php with:
 * require_once get_stylesheet_directory() . '/woo-thank-you-popup.php';
 */

// Prevent direct access
if (!defined('ABSPATH')) exit;

// Only run if WooCommerce is active
if (!class_exists('WooCommerce')) return;

// Hook into WordPress
add_action('init', function() {
    // Override the thank you page template
    add_filter('woocommerce_locate_template', 'woo_popup_override_thankyou_template', 999, 3);
    
    // Store order info when thank you page is accessed
    add_action('woocommerce_thankyou', 'woo_popup_store_order_info', 5);
    
    // Enqueue scripts on shop page
    add_action('wp_enqueue_scripts', 'woo_popup_enqueue_assets');
    
    // AJAX handler for clearing session
    add_action('wp_ajax_clear_thank_you_order', 'woo_popup_clear_session');
    add_action('wp_ajax_nopriv_clear_thank_you_order', 'woo_popup_clear_session');
});

/**
 * Override the thank you page template to show instant redirect
 */
function woo_popup_override_thankyou_template($template, $template_name, $template_path) {
    if ($template_name === 'checkout/thankyou.php') {
        // Return our custom template
        $custom_template = get_stylesheet_directory() . '/woo-thankyou-redirect.php';
        
        // Create the custom template if it doesn't exist
        if (!file_exists($custom_template)) {
            woo_popup_create_redirect_template($custom_template);
        }
        
        return $custom_template;
    }
    return $template;
}

/**
 * Create the redirect template file
 */
function woo_popup_create_redirect_template($filepath) {
    $content = '<?php
/**
 * Custom Thank You Page - Instant Redirect
 */
defined("ABSPATH") || exit;

global $wp;
$order_id = absint($wp->query_vars["order-received"]);
$shop_url = get_permalink(wc_get_page_id("shop"));

// Output minimal HTML with instant redirect
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo("charset"); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php _e("Order Received", "woocommerce"); ?></title>
    <?php wp_head(); ?>
    <style>
        body {
            background: #f5f5f5;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        .redirect-container {
            text-align: center;
            background: white;
            padding: 40px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .spinner {
            border: 3px solid #f3f3f3;
            border-top: 3px solid #3498db;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
    <script>
        // Immediate redirect with small delay for payment processing
        window.onload = function() {
            setTimeout(function() {
                window.location.href = "<?php echo esc_js($shop_url); ?>";
            }, 500); // 500ms delay for critical operations
        };
    </script>
</head>
<body>
    <div class="redirect-container">
        <div class="spinner"></div>
        <h2><?php _e("Processing your order...", "woocommerce"); ?></h2>
        <p><?php _e("Please wait while we finalize your purchase.", "woocommerce"); ?></p>
    </div>
    <?php
    // This is crucial - we still need to trigger the thank you action
    // for payment gateways and order processing
    if ($order_id) {
        do_action("woocommerce_thankyou", $order_id);
    }
    
    wp_footer();
    ?>
</body>
</html>';
    
    file_put_contents($filepath, $content);
}

/**
 * Store order information when thank you page is accessed
 */
function woo_popup_store_order_info($order_id) {
    if (!$order_id) return;
    
    // Start session if needed
    if (!session_id()) {
        session_start();
    }
    
    // Store order ID with timestamp and popup status
    $_SESSION['woo_completed_order'] = $order_id;
    $_SESSION['woo_popup_timestamp'] = time();
    $_SESSION['woo_popup_shown'] = false;
}

/**
 * Enqueue assets on shop page
 */
function woo_popup_enqueue_assets() {
    // Only on shop page
    if (!is_shop()) return;
    
    // Check for completed order
    if (!session_id()) {
        session_start();
    }
    
    if (!isset($_SESSION['woo_completed_order'])) return;
    
    // Check if popup has already been shown
    if (isset($_SESSION['woo_popup_shown']) && $_SESSION['woo_popup_shown']) {
        return;
    }
    
    // Check if the session is too old (more than 1 hour)
    if (isset($_SESSION['woo_popup_timestamp'])) {
        $time_diff = time() - $_SESSION['woo_popup_timestamp'];
        if ($time_diff > 3600) { // 1 hour = 3600 seconds
            // Clear old session data
            unset($_SESSION['woo_completed_order']);
            unset($_SESSION['woo_popup_timestamp']);
            unset($_SESSION['woo_popup_shown']);
            return;
        }
    } else {
        // If there's no timestamp, this is likely old data, clear it
        unset($_SESSION['woo_completed_order']);
        return;
    }
    
    $order_id = $_SESSION['woo_completed_order'];
    $order = wc_get_order($order_id);
    
    if (!$order) {
        // Clear invalid order data
        unset($_SESSION['woo_completed_order']);
        unset($_SESSION['woo_popup_timestamp']);
        unset($_SESSION['woo_popup_shown']);
        return;
    }
    
    // Mark that popup will be shown
    $_SESSION['woo_popup_shown'] = true;
    
    // Enqueue CSS
    wp_enqueue_style(
        'woo-thank-you-popup',
        get_stylesheet_directory_uri() . '/assets/css/thank-you-popup.css',
        [],
        '1.0'
    );
    
    // Enqueue JavaScript
    wp_enqueue_script(
        'woo-thank-you-popup',
        get_stylesheet_directory_uri() . '/assets/js/thank-you-popup.js',
        ['jquery'],
        '1.0',
        true
    );
    
    // Prepare order data
    $order_items = [];
    foreach ($order->get_items() as $item) {
        $product = $item->get_product();
        $order_items[] = [
            'name' => $item->get_name(),
            'quantity' => $item->get_quantity(),
            'total' => wc_price($item->get_total()),
            'image' => $product ? wp_get_attachment_image_url($product->get_image_id(), 'thumbnail') : ''
        ];
    }/**
 * Check if the current order is NOT the user's first order (optimized)
 * 
 * @param int $user_id The ID of the user to check
 * @param int $current_order_id The ID of the current order (to exclude)
 * @return bool TRUE if user has previous orders, FALSE if this is their first
 */
function has_previous_orders_optimized($user_id, $current_order_id = null) {
    if (!$user_id || $user_id <= 0) {
        return false;
    }
    
    // We only need to find 2 orders maximum (current + 1 previous)
    $args = array(
        'customer' => $user_id,
        'limit' => 2,
        'return' => 'ids',
        'status' => array('wc-completed', 'wc-processing', 'wc-on-hold', 'wc-pending')
    );
    
    $order_ids = wc_get_orders($args);
    $order_count = count($order_ids);
    
    // If no current order specified, just check if count > 1
    if (!$current_order_id) {
        return $order_count > 1;
    }
    
    // If current order is in the results
    if (in_array($current_order_id, $order_ids)) {
        return $order_count > 1;
    }
    
    // Current order not in results, so any orders found are previous
    return $order_count > 0;
}
    
    // Check if this is the user's first order
    $user_id = $order->get_user_id();
    $is_first_order = !has_previous_orders_optimized($user_id, $order->get_id());
    
    // Pass data to JavaScript
    wp_localize_script('woo-thank-you-popup', 'wooThankYou', [
        'ajaxurl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('woo_thank_you_nonce'),
        'orderId' => $order->get_id(),
        'orderNumber' => $order->get_order_number(),
        'orderTotal' => $order->get_formatted_order_total(),
        'customerName' => $order->get_billing_first_name(),
        'customerEmail' => $order->get_billing_email(),
        'orderItems' => $order_items,
        'orderStatus' => $order->get_status(),
        'paymentMethod' => $order->get_payment_method_title(),
        'isFirstOrder' => $is_first_order
    ]);
}

/**
 * Clear order session via AJAX
 */
function woo_popup_clear_session() {
    // Verify nonce for security
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'woo_thank_you_nonce')) {
        wp_die('Security check failed');
    }
    
    if (!session_id()) {
        session_start();
    }
    
    // Clear all popup-related session data
    unset($_SESSION['woo_completed_order']);
    unset($_SESSION['woo_popup_timestamp']);
    unset($_SESSION['woo_popup_shown']);
    
    wp_send_json_success();
}