<?php
/**
 * Custom Thank You Page - Instant Redirect
 */
defined("ABSPATH") || exit;

global $wp;
$order_id = absint($wp->query_vars["order-received"]);
// TODO: singe class educator lands of class [0] index. school educators lands on school [0] classroom 
$shop_url = wc_get_page_permalink('shop');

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
</html>