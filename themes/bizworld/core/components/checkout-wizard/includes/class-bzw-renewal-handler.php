<?php
/**
 * Subscription Renewal Handler Class
 * 
 * Handles all functionality related to renewing subscriptions
 * 
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class BZW_Renewal_Handler {
    /**
     * Instance of this class
     * 
     * @var BZW_Renewal_Handler
     */
    private static $instance = null;

    /**
     * Constructor
     */
    private function __construct() {
        $this->init_hooks();
    }

    /**
     * Get instance of this class
     * 
     * @return BZW_Renewal_Handler
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // AJAX handler for renewal process
        add_action('wp_ajax_bzw_process_renewal', array($this, 'handle_renewal_process'));
    }

    /**
     * Handle the subscription renewal AJAX process
     * Adds the renewal product to cart with the necessary meta data
     */
    public function handle_renewal_process() {
        // Check if user is logged in
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => 'You must be logged in to renew a subscription.'));
            return;
        }
        
        // Parse form data
        parse_str($_POST['form_data'], $form_data);
        
        // Verify nonce
        if (!isset($form_data['bzw_renewal_nonce']) || !wp_verify_nonce($form_data['bzw_renewal_nonce'], 'bzw_renewal_process')) {
            wp_send_json_error(array('message' => 'Security verification failed. Please refresh the page and try again.'));
            return;
        }
        
        // Get form data
        $group_id = isset($form_data['bzw_group_id']) ? intval($form_data['bzw_group_id']) : 0;
        $group_type = isset($form_data['bzw_group_type']) ? sanitize_text_field($form_data['bzw_group_type']) : '';
        $group_name = isset($form_data['bzw_group_name']) ? sanitize_text_field($form_data['bzw_group_name']) : '';
        $subscription_end = isset($form_data['bzw_subscription_end']) ? sanitize_text_field($form_data['bzw_subscription_end']) : '';
        $new_expiration = isset($form_data['bzw_new_expiration']) ? sanitize_text_field($form_data['bzw_new_expiration']) : '';
        $days_remaining = isset($form_data['bzw_days_remaining']) ? intval($form_data['bzw_days_remaining']) : 0;
        
        // Validate group ID
        if (empty($group_id)) {
            wp_send_json_error(array('message' => 'Invalid group ID.'));
            return;
        }
        
        // Check if user is a member of the group
        $user_id = get_current_user_id();
        if (!groups_is_user_member($user_id, $group_id) && !groups_is_user_admin($user_id, $group_id) && !groups_is_user_mod($user_id, $group_id)) {
            wp_send_json_error(array('message' => 'You do not have permission to renew this subscription.'));
            return;
        }
        
        // Get renewal product
        $renewal_product_id = wc_get_product_id_by_sku('bzw-subscription-renewal');
        if (!$renewal_product_id) {
            wp_send_json_error(array('message' => 'Renewal product not found. Please contact support.'));
            return;
        }
        
        // Empty cart before adding new item
        WC()->cart->empty_cart();
        
        // Add to cart with custom data
        $cart_item_data = array(
            'bzw_wizard_checkout' => true,
            'bzw_action' => 'subscription-renewal',
            'bzw_group_id' => $group_id,
            'bzw_group_type' => $group_type,
            'bzw_group_name' => $group_name,
            'bzw_subscription_end' => $subscription_end,
            'bzw_new_expiration' => $new_expiration,
            'bzw_days_remaining' => $days_remaining,
            'bzw_unique_cart_item_key' => uniqid('renewal_'),
        );
        
        // Add to cart
        $cart_item_key = WC()->cart->add_to_cart($renewal_product_id, 1, 0, array(), $cart_item_data);
        
        if (!$cart_item_key) {
            wp_send_json_error(array('message' => 'Failed to add renewal to cart. Please try again.'));
            return;
        }
        
        // Return success and redirect to checkout
        wp_send_json_success(array(
            'message' => 'Renewal added to cart successfully.',
            'redirect_url' => wc_get_checkout_url(),
        ));
    }

    /**
     * Render the subscription renewal template
     * 
     * @return string The HTML for the renewal form
     */
    public function render_renewal_template() {
        // Check if user is logged in
        if (!is_user_logged_in()) {
            // Redirect to login page with return URL
            $login_url = wp_login_url(add_query_arg(array(), $_SERVER['REQUEST_URI']));
            return '<div class="bzw-error-notice">Please <a href="' . esc_url($login_url) . '">log in</a> to renew your subscription.</div>';
        }
        
        // Get parameters from URL
        $group_id = isset($_GET['group_id']) ? intval($_GET['group_id']) : 0;
        $group_type = isset($_GET['group_type']) ? sanitize_text_field($_GET['group_type']) : '';
        $group_name = isset($_GET['group_name']) ? sanitize_text_field($_GET['group_name']) : '';
        
        // Validate group ID
        if (empty($group_id)) {
            return '<div class="bzw-error-notice">Invalid group ID. Please try again.</div>';
        }
        
        // Check if user is a member of the group
        $user_id = get_current_user_id();
        if (!groups_is_user_member($user_id, $group_id) && !groups_is_user_admin($user_id, $group_id) && !groups_is_user_mod($user_id, $group_id)) {
            return '<div class="bzw-error-notice">You do not have permission to renew this subscription.</div>';
        }
        
        // Get group information
        $group = groups_get_group(array('group_id' => $group_id));
        if (empty($group->id)) {
            return '<div class="bzw-error-notice">Group not found. Please try again.</div>';
        }
        
        // Get subscription information
        $subscription_end = groups_get_groupmeta($group_id, 'subscription_end', true);
        $subscription_status = groups_get_groupmeta($group_id, 'subscription_status', true);
        
        // Calculate days remaining
        $days_remaining = 0;
        if (!empty($subscription_end)) {
            $now = current_time('timestamp');
            $end = strtotime($subscription_end);
            $days_remaining = max(0, ceil(($end - $now) / (60 * 60 * 24)));
        }
        
        // Calculate new expiration date (current date + 1 year)
        $new_expiration_date = date('Y-m-d', strtotime('+1 year'));
        
        // If there are days remaining, add them to the new expiration date
        if ($days_remaining > 0) {
            $new_expiration_date = date('Y-m-d', strtotime('+1 year +' . $days_remaining . ' days'));
        }
        
        // Format dates for display
        $current_expiration_formatted = !empty($subscription_end) ? date_i18n(get_option('date_format'), strtotime($subscription_end)) : 'Not set';
        $new_expiration_formatted = date_i18n(get_option('date_format'), strtotime($new_expiration_date));
        
        // Get renewal product
        $renewal_product_id = wc_get_product_id_by_sku('bzw-subscription-renewal');
        $renewal_product = wc_get_product($renewal_product_id);
        
        if (!$renewal_product) {
            return '<div class="bzw-error-notice">Renewal product not found. Please contact support.</div>';
        }
        
        $renewal_price = $renewal_product->get_price();
        
        // Start output buffer
        ob_start();
        ?>
        <div id="bzw-renewal-wizard" class="bzw-checkout-wizard bzw-renewal-wizard">
            <h1 class="bzw-program-title">Subscription Renewal</h1>
            
            <div class="bzw-renewal-info">
                <div class="bzw-renewal-group-info">
                    <h2><?php echo esc_html($group_name); ?> (<?php echo ucfirst(esc_html($group_type)); ?>)</h2>
                    
                    <div class="bzw-renewal-details">
                        <div class="bzw-renewal-detail">
                            <span class="bzw-detail-label">Current Status:</span>
                            <span class="bzw-detail-value <?php echo ($subscription_status === 'expired') ? 'bzw-status-expired' : ''; ?>">
                                <?php echo ($subscription_status === 'expired') ? 'Expired' : 'Active'; ?>
                            </span>
                        </div>
                        
                        <div class="bzw-renewal-detail">
                            <span class="bzw-detail-label">Current Expiration:</span>
                            <span class="bzw-detail-value">
                                <?php echo esc_html($current_expiration_formatted); ?>
                                <?php if ($days_remaining > 0): ?>
                                    <span class="bzw-days-remaining">(<?php echo esc_html($days_remaining); ?> days remaining)</span>
                                <?php endif; ?>
                            </span>
                        </div>
                        
                        <div class="bzw-renewal-detail">
                            <span class="bzw-detail-label">New Expiration After Renewal:</span>
                            <span class="bzw-detail-value bzw-new-expiration">
                                <?php echo esc_html($new_expiration_formatted); ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <div class="bzw-renewal-price-info">
                    <h3>Renewal Information</h3>
                    <p>Renewing your subscription provides access for an additional year. If you have days remaining on your current subscription, they will be added to the new expiration date.</p>
                    
                    <div class="bzw-renewal-price">
                        <span class="bzw-price-label">Renewal Price:</span>
                        <span class="bzw-price-value">$<?php echo number_format($renewal_price, 2); ?></span>
                    </div>
                </div>
            </div>
            
            <div class="bzw-renewal-actions">
                <form method="post" id="bzw-renewal-form">
                    <input type="hidden" name="bzw_renewal_action" value="process">
                    <input type="hidden" name="bzw_group_id" value="<?php echo esc_attr($group_id); ?>">
                    <input type="hidden" name="bzw_group_type" value="<?php echo esc_attr($group_type); ?>">
                    <input type="hidden" name="bzw_group_name" value="<?php echo esc_attr($group_name); ?>">
                    <input type="hidden" name="bzw_subscription_end" value="<?php echo esc_attr($subscription_end); ?>">
                    <input type="hidden" name="bzw_new_expiration" value="<?php echo esc_attr($new_expiration_date); ?>">
                    <input type="hidden" name="bzw_days_remaining" value="<?php echo esc_attr($days_remaining); ?>">
                    
                    <?php wp_nonce_field('bzw_renewal_process', 'bzw_renewal_nonce'); ?>
                    
                    <button type="submit" id="bzw-renew-subscription" class="button button-primary">Renew Subscription</button>
                    <a href="<?php echo esc_url(home_url('/my-subscriptions/')); ?>" class="button button-secondary">Cancel</a>
                </form>
            </div>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            $('#bzw-renewal-form').on('submit', function(e) {
                e.preventDefault();
                
                // Show processing message
                $(this).find('button').prop('disabled', true).text('Processing...');
                
                // Prepare data
                var formData = $(this).serialize();
                
                // AJAX call to process renewal
                $.ajax({
                    url: '<?php echo esc_url(admin_url('admin-ajax.php')); ?>',
                    type: 'POST',
                    data: {
                        action: 'bzw_process_renewal',
                        form_data: formData
                    },
                    success: function(response) {
                        if (response.success) {
                            // Redirect to cart/checkout
                            window.location.href = response.data.redirect_url;
                        } else {
                            // Show error
                            alert(response.data.message || 'An error occurred. Please try again.');
                            $('#bzw-renewal-form').find('button').prop('disabled', false).text('Renew Subscription');
                        }
                    },
                    error: function() {
                        alert('A server error occurred. Please try again.');
                        $('#bzw-renewal-form').find('button').prop('disabled', false).text('Renew Subscription');
                    }
                });
            });
        });
        </script>
        <?php
        return ob_get_clean();
    }

    /**
     * Process subscription renewal after order completion
     * 
     * @param int $order_id The WooCommerce order ID
     * @param WC_Order $order The WooCommerce order object
     * @return bool|WP_Error True on success, WP_Error on failure
     */
    public function process_renewal_order($order_id, $order) {
        if (!$order) {
            return new WP_Error('invalid_order', 'Invalid order object.');
        }
        
        // Check if this is a subscription renewal order
        $is_renewal = false;
        $renewal_group_id = 0;
        $renewal_new_expiration = '';
        
        // Check each order item for renewal metadata
        foreach ($order->get_items() as $item) {
            $bzw_action = wc_get_order_item_meta($item->get_id(), 'bzw_action', true);
            
            if ($bzw_action === 'subscription-renewal') {
                $is_renewal = true;
                $renewal_group_id = wc_get_order_item_meta($item->get_id(), 'bzw_group_id', true);
                $renewal_new_expiration = wc_get_order_item_meta($item->get_id(), 'bzw_new_expiration', true);
                break;
            }
        }
        
        // Handle subscription renewal
        if ($is_renewal && !empty($renewal_group_id) && !empty($renewal_new_expiration)) {
            // Update the subscription end date
            groups_update_groupmeta($renewal_group_id, 'subscription_end', $renewal_new_expiration);
            
            // Update subscription status to active
            groups_update_groupmeta($renewal_group_id, 'subscription_status', 'active');
            
            // Add a note to the order
            $group = groups_get_group(array('group_id' => $renewal_group_id));
            $group_name = $group ? $group->name : "Group #$renewal_group_id";
            $order->add_order_note("Subscription renewed for $group_name. New expiration date: $renewal_new_expiration");
            
            // Log the renewal if available
            if (function_exists('error_log')) {
                error_log("Subscription renewed for group #$renewal_group_id. New expiration: $renewal_new_expiration");
            }
            
            return true;
        }
        
        return false;
    }
}

// Initialize the class
BZW_Renewal_Handler::get_instance();
