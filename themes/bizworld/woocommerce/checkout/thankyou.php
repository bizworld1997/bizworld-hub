<?php
/**
 * Custom Thank You Page - Redirect to Most Recent BuddyBoss Group
 */
defined("ABSPATH") || exit;

global $wp;
$order_id = absint($wp->query_vars["order-received"]);
$user_id  = get_current_user_id();

// Default fallback (shop page)
$fallback_url = wc_get_page_permalink("shop");

// Add debug parameter to see what's happening (remove in production)
$show_debug = isset($_GET['debug']) && current_user_can('manage_options');

// Add a nonce for security
$nonce = wp_create_nonce('get_latest_group_nonce');

// AJAX handler moved to thankyou-functions.php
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
            min-height: 100vh;
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        .redirect-container {
            text-align: center;
            background: white;
            padding: 40px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            max-width: 500px;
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
        .debug-info {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            padding: 15px;
            margin-top: 20px;
            text-align: left;
            font-family: monospace;
            font-size: 12px;
            white-space: pre-wrap;
        }
    </style>
    <script>
        window.onload = function() {
            // Wait a bit longer to ensure group creation and user joining is complete
            setTimeout(function() {
                // Make AJAX call to get latest group
                jQuery.ajax({
                    url: '<?php echo admin_url('admin-ajax.php'); ?>',
                    type: 'POST',
                    data: {
                        action: 'get_latest_group',
                        nonce: '<?php echo $nonce; ?>'
                    },
                    success: function(response) {
                        if (response.success && response.data.redirect_url) {
                            window.location.href = response.data.redirect_url;
                        } else {
                            // Fallback to shop page if no group found
                            window.location.href = '<?php echo esc_js($fallback_url); ?>';
                        }
                        
                        <?php if ($show_debug): ?>
                        if (response.data.debug_info) {
                            console.log('Debug Info:', response.data.debug_info);
                        }
                        <?php endif; ?>
                    },
                    error: function() {
                        // Fallback to shop page on error
                        window.location.href = '<?php echo esc_js($fallback_url); ?>';
                    }
                });
            }, <?php echo $show_debug ? '15000' : '3000'; ?>); // 8 second delay, 15 seconds if debugging
        };
    </script>
</head>
<body>
    <div class="redirect-container">
        <div class="spinner"></div>
        <h2><?php _e("Processing your order...", "woocommerce"); ?></h2>
        <p><?php _e("Thank you for your purchase! Redirecting you now...", "woocommerce"); ?></p>
        
        <?php if ($show_debug): ?>
        <div class="debug-info">
            <strong>Debug Information:</strong><br>
            <?php echo implode("\n", $debug_info); ?>
            <br><br>
            <strong>Final Redirect URL:</strong> <?php echo esc_html($redirect_url); ?>
        </div>
        <?php endif; ?>
    </div>
    
    <?php
    // Trigger WooCommerce thank you action
    if ($order_id) {
        do_action("woocommerce_thankyou", $order_id);
    }
    wp_footer();
    ?>
</body>
</html>