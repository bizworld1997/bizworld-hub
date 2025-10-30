<?php
/**
 * Checkout Wizard Class
 * 
 * Handles the multi-step form wizard for checkout process with validation
 * 
 * @since 1.0.0
 * @author Yahya Eddaqqaq
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Include classes for access creation
 * 
 * These classes handle the creation of schools and classrooms from completed WooCommerce orders
 */
require_once dirname(__FILE__) . '/class-loader.php';
require_once dirname(__FILE__) . '/includes/class-bzw-woocommerce-helper.php';
require_once dirname(__FILE__) . '/includes/class-bzw-renewal-handler.php';
require_once dirname(__FILE__) . '/includes/class-bzw-commons.php';
require_once dirname(__FILE__) . '/includes/class-bzw-subscription-checker.php';
require_once dirname(__FILE__) . '/includes/bzw-functions.php';

class BZW_Checkout_Wizard {
    /**
     * Instance of this class
     * 
     * @var BZW_Checkout_Wizard
     */
    private static $instance = null;

    /**
     * Debug mode - this was used with a logging method, now it's just a flag
     * 
     * @var bool
     */
    private $debug = false;

    /**
     * Original cart state stored in session
     * 
     * @var array
     */
    private $original_cart_state = [];

    /**
     * WooCommerce helper instance
     * 
     * @var BZW_WooCommerce_Helper
     */
    private $wc_helper;

    /**
     * Constructor
     */
    private function __construct() {
        $this->log_to_file("BZW_Checkout_Wizard constructor called", 'INFO');
        $this->wc_helper = BZW_WooCommerce_Helper::get_instance();
        $this->init_hooks();
    }

    /**
     * Get instance of this class
     * 
     * @return BZW_Checkout_Wizard
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Log purchase info to a dedicated log file
     * Logs access type, user ID, email, and purchase details
     * @param array $info Key-value info to log
     */
    private function log_purchase_info($info) {
        BZW_Commons::log_purchase_info($info);
    }
    
    private function log_to_file($message, $level = 'DEBUG') {
        $log_file = dirname(__FILE__) . '/checkout-wizard.log';
        $timestamp = date('Y-m-d H:i:s');
        $log_message = "[{$timestamp}] [{$level}] {$message}" . PHP_EOL;
        file_put_contents($log_file, $log_message, FILE_APPEND);
    }
    
    /**
     * Get program title by program ID/SKU
     * 
     * @param string $program_id The program ID/SKU to look up
     * @return string|false The program title or false if not found
     */
    public function get_program_title($program_id) {
        return bzw_get_program_title($program_id);
    }

    /**
     * Get all available programs for selection
     * 
     * @return array Array of available programs with name and SKU
     */
    public function get_available_programs() {
        return bzw_get_available_programs();
    }
    
    /**
     * Check if the checkout is being processed from the multi-step wizard
     * 
     * @return bool True if checkout is from wizard, false otherwise
     */
    public function is_wizard_checkout() {
        return bzw_is_wizard_checkout();
    }
    
    /**
     * Initialize hooks
     */
    private function init_hooks() {
        $this->log_to_file("init_hooks called - registering WooCommerce hooks", 'INFO');
        
        // Enqueue scripts and styles
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        
        // AJAX handlers
        add_action('wp_ajax_bzw_checkout_wizard_submit', array($this, 'handle_checkout_wizard_submit'));
        add_action('wp_ajax_nopriv_bzw_checkout_wizard_submit', array($this, 'handle_checkout_wizard_submit'));
        add_action('wp_ajax_bzw_check_email_exists', array($this, 'check_email_exists'));
        add_action('wp_ajax_nopriv_bzw_check_email_exists', array($this, 'check_email_exists'));
        add_action('wp_ajax_bzw_calculate_pricing_and_user', array($this, 'ajax_calculate_pricing_and_user'));
        add_action('wp_ajax_nopriv_bzw_calculate_pricing_and_user', array($this, 'ajax_calculate_pricing_and_user'));
        add_action('wp_ajax_bzw_check_school_name', array($this, 'ajax_check_school_name'));
        add_action('wp_ajax_nopriv_bzw_check_school_name', array($this, 'ajax_check_school_name'));
        add_action('wp_ajax_bzw_get_user_schools', array($this, 'ajax_get_user_schools'));
        
        // WooCommerce hooks
        add_action('woocommerce_checkout_create_order_line_item', array($this, 'add_cart_item_meta_to_order_item'), 10, 4);
        // Try different hooks for meta transfer since automatic order completion plugin might interfere
        add_action('woocommerce_payment_complete', array($this, 'transfer_cart_meta_to_order_meta'), 5, 1);
        add_action('woocommerce_order_status_completed', array($this, 'transfer_cart_meta_to_order_meta'), 5, 1);
        add_action('woocommerce_order_status_processing', array($this, 'transfer_cart_meta_to_order_meta'), 5, 1);
        add_action('woocommerce_order_status_completed', array($this, 'handle_access_creation'), 999, 1);
        add_action('woocommerce_checkout_update_order_meta', array($this, 'save_checkout_user_data_to_order'));
        
        // Shortcodes
        add_shortcode('checkout_wizard', array($this, 'checkout_wizard_shortcode'));
        
        // Filter checkout fields
        add_filter('woocommerce_checkout_fields', array($this, 'maybe_remove_checkout_fields'), 999);

        // Cart validation hooks
        add_action('woocommerce_before_calculate_totals', array($this, 'validate_cart_against_session'), 10, 1);
        add_action('woocommerce_remove_cart_item', array($this, 'before_cart_item_removed'), 10, 2);
        add_action('woocommerce_cart_item_removed', array($this, 'after_cart_item_removed'), 10, 2);
        add_action('woocommerce_checkout_update_order_review', array($this, 'validate_checkout_review'));
        
        // Store original cart when first created
        add_action('woocommerce_add_to_cart', array($this, 'store_original_cart_state'), 10, 6);
        
        // Hook into order completion to update user password
        add_action('woocommerce_order_status_completed', array($this, 'update_user_password'), 10, 1);
    }

    /**
     * Store the original cart state when items are added from the wizard
     * This creates a reference point to validate against later if the user modifies the cart
     * 
     * @param string $cart_item_key The cart item key
     * @param int $product_id The product ID
     * @param int $quantity The item quantity
     * @param int $variation_id The variation ID
     * @param array $variation The variation data
     * @param array $cart_item_data The cart item data
     */
    public function store_original_cart_state($cart_item_key, $product_id, $quantity, $variation_id, $variation, $cart_item_data) {
        if (isset($cart_item_data['bzw_wizard_checkout']) && $cart_item_data['bzw_wizard_checkout'] === true) {

            
            // Get current cart items
            $cart_items = WC()->cart->get_cart();
            
            // Store cart snapshot in session
            WC()->session->set('bzw_original_cart_state', $cart_items);
            
            // Create a simplified version for easy comparison
            $cart_summary = $this->generate_cart_summary($cart_items);
            WC()->session->set('bzw_original_cart_summary', $cart_summary);
            

        }
    }
        /**
     * AJAX handler to calculate pricing and return user info
     */
    public function ajax_calculate_pricing_and_user() {
        check_ajax_referer('bzw_checkout_wizard_nonce', 'nonce');

        $form_data = isset($_POST['form_data']) ? $_POST['form_data'] : array();

        // Calculate pricing
        $classroom_count = isset($form_data['classrooms']) ? count($form_data['classrooms']) : 0;
        $students = isset($form_data['students']) ? $form_data['students'] : array();
        $supply_pack = isset($form_data['supply_pack']) ? $form_data['supply_pack'] : array();
        $supply_packs_num = isset($form_data['supply_packs_num']) ? $form_data['supply_packs_num'] : array();
        $supply_books = isset($form_data['supply_books']) ? $form_data['supply_books'] : array();
        $supply_books_num = isset($form_data['supply_books_num']) ? $form_data['supply_books_num'] : array();
        $access_type = isset($form_data['access_type']) ? $form_data['access_type'] : '';
        $program_id = isset($form_data['program_id']) ? sanitize_text_field($form_data['program_id']) : '';

        $is_logged_in = is_user_logged_in();
        $user_has_existing_classrooms = false;
        if ($is_logged_in && $program_id) {
            $user_has_existing_classrooms = $this->user_has_program_classrooms(get_current_user_id(), $program_id);
        }

        // Get dynamic prices using WooCommerce methods
        $additional_classroom_price = 0;
        $supply_pack_price = 0;
        $supply_books_price = 0;
        $extra_seat_price = 0;

        // Get additional classroom product by SKU
        $additional_classroom_product = wc_get_product_id_by_sku('additional-classroom');
        if ($additional_classroom_product) {
            $product = wc_get_product($additional_classroom_product);
            if ($product && $product->exists()) {
                $additional_classroom_price = floatval($product->get_price());
            }
        }

        // Get supply pack product by SKU
        $supply_pack_product_id = wc_get_product_id_by_sku('supply-pack');
        if ($supply_pack_product_id) {
            $product = wc_get_product($supply_pack_product_id);
            if ($product && $product->exists()) {
                $supply_pack_price = floatval($product->get_price());
            }
        }

        // Get supply books product by SKU
        $supply_books_product_id = wc_get_product_id_by_sku('supply-books');
        if ($supply_books_product_id) {
            $product = wc_get_product($supply_books_product_id);
            if ($product && $product->exists()) {
                $supply_books_price = floatval($product->get_price());
            }
        }

        // Get seat product by SKU
        $seat_product_id = wc_get_product_id_by_sku('seat');
        if ($seat_product_id) {
            $product = wc_get_product($seat_product_id);
            if ($product && $product->exists()) {
                $extra_seat_price = floatval($product->get_price());
            }
        }

        // Get base price from product (first classroom_programs SKU)
        $program_base_price = 0;
        $base_program_price = 0;
        // Use program_id directly as SKU to get product price
        if ($program_id) {
            $base_program_id = wc_get_product_id_by_sku($program_id);
            if ($base_program_id) {
                $base_product = wc_get_product($base_program_id);
                if ($base_product && $base_product->exists()) {
                    $base_program_price = floatval($base_product->get_price());
                }
            }
        }

        if ($is_logged_in && $user_has_existing_classrooms) {
            $program_base_price = 0;
            $additionalClassroomsTotal = $classroom_count * $additional_classroom_price;
        } else {
            $program_base_price = $base_program_price;
            $additionalClassroomsTotal = max(0, ($classroom_count - 1)) * $additional_classroom_price;
        }

        // Supply packs (use supply_packs_num for calculation)
        $totalSupplyPacks = 0;
        if (!empty($supply_packs_num) && is_array($supply_packs_num)) {
            foreach ($supply_packs_num as $num) {
                $totalSupplyPacks += intval($num);
            }
        } else {
            // fallback to old logic if not present
            foreach ($supply_pack as $pack) {
                if ($pack == '1') $totalSupplyPacks++;
            }
        }
        // If user does NOT have any classrooms in this program (regardless of login status), give 1 free supply pack
        if (!$user_has_existing_classrooms && $totalSupplyPacks > 0) {
            $extraSupplyPacks = $totalSupplyPacks - 1;
        } else {
            $extraSupplyPacks = $totalSupplyPacks;
        }
        $extraSupplyPacksTotal = max(0, $extraSupplyPacks) * $supply_pack_price;

        // Extra seats
        $totalExtraSeats = 0;
        foreach ($students as $count) {
            $extraSeats = max(0, intval($count) - 36);
            $totalExtraSeats += $extraSeats;
        }
        $extraSeatsTotal = $totalExtraSeats * $extra_seat_price;

        $extraSupplyBooksTotal = 0;
        // Calculate supply books (use supply_books_num for calculation)
        $totalSupplyBooks = 0;
        if (!empty($supply_books_num) && is_array($supply_books_num)) {
            foreach ($supply_books_num as $num) {
                $totalSupplyBooks += intval($num);
            }
        } else if (isset($form_data['supply_books']) && is_array($form_data['supply_books'])) {
            foreach ($form_data['supply_books'] as $has_supply_books) {
                if ($has_supply_books == '1' || $has_supply_books == 1) {
                    $totalSupplyBooks++;
                }
            }
        }
        // If user does NOT have any classrooms in this program (regardless of login status), give 1 free supply book
        if (!$user_has_existing_classrooms && $totalSupplyBooks > 0) {
            $extraSupplyBooks = $totalSupplyBooks - 1;
        } else {
            $extraSupplyBooks = $totalSupplyBooks;
        }
        $extraSupplyBooksTotal = max(0, $extraSupplyBooks) * $supply_books_price;

        $total_price = $program_base_price + $additionalClassroomsTotal + $extraSupplyPacksTotal + $extraSupplyBooksTotal + $extraSeatsTotal;

        // Get user info
        $user_info = array();
        if ($is_logged_in) {
            $current_user = wp_get_current_user();
            $user_info = array(
                'first_name' => $current_user->first_name,
                'last_name' => $current_user->last_name,
                'email' => $current_user->user_email,
                'access_type' => get_user_meta($current_user->ID, 'access_type', true)
            );
        } else {
            $user_info = array(
                'first_name' => isset($form_data['first_name']) ? sanitize_text_field($form_data['first_name']) : '',
                'last_name' => isset($form_data['last_name']) ? sanitize_text_field($form_data['last_name']) : '',
                'email' => isset($form_data['email']) ? sanitize_email($form_data['email']) : '',
                'access_type' => $access_type
            );
        }

        wp_send_json_success(array(
            'price' => number_format($total_price, 2, '.', ''),
            'user' => $user_info
        ));
        wp_die();
    }

    /**
     * AJAX handler to check if a school with the given name exists
     * Also returns the state if the school exists
     */
    public function ajax_check_school_name() {
        // Check nonce for security
        check_ajax_referer('bzw_checkout_wizard_nonce', 'nonce');

        $school_name = isset($_POST['school_name']) ? sanitize_text_field($_POST['school_name']) : '';
        if (empty($school_name) || strlen($school_name) < 3) {
            wp_send_json_success(array('exists' => false));
            wp_die();
        }

        // Check BuddyPress groups for a school with this name (group_type = bzw-school)
        global $wpdb;
        $school_group = $wpdb->get_row($wpdb->prepare(
            "SELECT g.id FROM {$wpdb->prefix}bp_groups g 
             INNER JOIN {$wpdb->prefix}bp_groups_groupmeta gm ON g.id = gm.group_id 
             WHERE gm.meta_key = 'collection_type' AND gm.meta_value = 'regular_school' AND g.name = %s",
            $school_name
        ));

        $exists = !empty($school_group);
        
        // If school exists, try to get its state from group meta
        $state = '';
        $state_full = '';
        if ($exists && function_exists('groups_get_groupmeta')) {
            $state = groups_get_groupmeta($school_group->id, 'school_state', true);
            // Check if full state name is stored, if not try to generate it
            $state_full = groups_get_groupmeta($school_group->id, 'school_state_full', true);
            if (empty($state_full) && !empty($state)) {
                // If full state name isn't stored but we have the abbreviation, generate it
                $state_full = $this->get_full_state_name($state);
            }
        }
        
        wp_send_json_success(array(
            'exists' => $exists,
            'state' => $state,
            'state_full' => $state_full
        ));
        wp_die();
    }

    /**
     * AJAX handler for getting user schools
     * Returns JSON array of schools the user is an admin of
     */
    public function ajax_get_user_schools() {
        // Check if user is logged in
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => 'User not logged in'));
            wp_die();
        }
        
        $current_user_id = get_current_user_id();
        $user_schools = $this->get_user_schools($current_user_id);
        
        $schools_data = array();
        if (!empty($user_schools)) {
            foreach ($user_schools as $school) {
                $schools_data[] = array(
                    'id' => $school->id,
                    'name' => $school->name,
                    'slug' => $school->slug
                );
            }
        }
        
        wp_send_json_success(array('schools' => $schools_data));
        wp_die();
    }

    /**
     * Generate a simplified cart summary for easy comparison
     * 
     * @param array $cart_items The cart items
     * @return array Simplified cart summary
     */
    private function generate_cart_summary($cart_items) {
        return $this->wc_helper->generate_cart_summary($cart_items);
    }
    
    /**
     * Convert state abbreviation to full state name
     *
     * @since 1.0.0
     * @param string $state_abbr The state abbreviation (e.g. 'VT')
     * @return string The full state name (e.g. 'Vermont')
     */
    private function get_full_state_name($state_abbr) {
        return bzw_get_full_state_name($state_abbr);
    }
    
    /**
     * Check if a product is a program product
     * 
     * @param WC_Product|int $product The product or product ID to check
     * @return bool True if program product
     */
    private function is_program_product($product) {
        return $this->wc_helper->is_program_product($product);
    }

    /**
     * Before cart item is removed - check if it's from wizard
     * 
     * @param string $cart_item_key The cart item key
     * @param WC_Cart $cart The cart object
     */
    public function before_cart_item_removed($cart_item_key, $cart) {
        $cart_item = $cart->get_cart_item($cart_item_key);
        
        // Check if this is from a wizard checkout
        if ($this->is_wizard_checkout()) {
            $product = $cart_item['data'];
            $product_name = $product->get_name();
            

            
            // Store the removed item for potential restoration
            WC()->session->set('bzw_removed_cart_item', $cart_item);
            WC()->session->set('bzw_removed_cart_item_key', $cart_item_key);
        }
    }
    
    /**
     * After cart item is removed - clear cart and show notice for wizard sessions
     * 
     * @param string $cart_item_key The removed cart item key
     * @param WC_Cart $cart The cart object
     */
    public function after_cart_item_removed($cart_item_key, $cart) {
        if ($this->is_wizard_checkout()) {
            $removed_item = WC()->session->get('bzw_removed_cart_item');
            
            if (!$removed_item) {
                return;
            }
            
            $product_name = $removed_item['data']->get_name();

            
            // CRITICAL: Immediately intervene for wizard checkouts - any item removal clears the cart

            
            // Keep a reference to removed item before clearing session
            $removed_item_for_url = WC()->session->get('bzw_removed_cart_item');
            $original_summary_for_url = WC()->session->get('bzw_original_cart_summary');
            
            // Force clear cart and session data immediately
            remove_action('woocommerce_before_calculate_totals', array($this, 'validate_cart_against_session'), 10);
            WC()->cart->empty_cart();
            WC()->session->set('bzw_original_cart_summary', null);
            WC()->session->set('bzw_wizard_session', null);
            WC()->session->set('bzw_removed_cart_item', null);
            WC()->session->set('bzw_removed_cart_item_key', null);
            
            // Show notice with link to restart wizard with previously selected program
            $program_sku = '';
            
            // Get the program SKU from the removed item reference (saved before clearing session)
            if ($removed_item_for_url && isset($removed_item_for_url['data']) && method_exists($removed_item_for_url['data'], 'get_sku')) {
                $product_sku = $removed_item_for_url['data']->get_sku();
                // Check if it's a program product
                if ($this->is_program_product($removed_item_for_url['data'])) {
                    $program_sku = $product_sku;
                }
            }
            
            // If no program found in removed item, check the original summary reference
            if (empty($program_sku)) {
                if ($original_summary_for_url && isset($original_summary_for_url['products'])) {
                    foreach ($original_summary_for_url['products'] as $sku => $qty) {
                        // Check if this is a program product
                        if ($this->is_program_product(wc_get_product_id_by_sku($sku))) {
                            $program_sku = $sku;
                            break;
                        }
                    }
                }
            }
            
            // Build the wizard URL with the program parameter
            $wizard_url = home_url('/checkout-wizard-2/');
            if (!empty($program_sku)) {
                $wizard_url = add_query_arg('program', $program_sku, $wizard_url);
            }
            
            wc_add_notice(
                sprintf(
                    __('Your cart has been cleared because you removed an item. <a href="%s">Click here</a> to start the checkout wizard again.', 'bizworld'),
                    esc_url($wizard_url)
                ),
                'error'
            );
            
            // Add a JavaScript redirect to cart page to show the notice
            add_action('wp_footer', function() {
                echo '<script type="text/javascript">
                    jQuery(function($) {
                        window.location.href = "' . esc_url(wc_get_cart_url()) . '";
                    });
                </script>';
            });
            
            // No need for further validation - cart is already cleared
            return;
        }
    }
    

    
    /**
     * Validate cart when quantities or items change
     * 
     * @param WC_Cart $cart The cart object
     */
    public function validate_cart_against_session($cart) {
        if (!$this->is_wizard_checkout()) {
            return;
        }
        
        // Validate cart integrity
        if (!$this->validate_cart_integrity($cart)) {

            
            // Get original cart state
            $original_cart = WC()->session->get('bzw_original_cart_state');
            
            if ($original_cart) {

                
                // Show notice to user
                wc_add_notice(
                    'Your cart has been restored to its original state. To make changes to your program selection, please go back to the program selection wizard.',
                    'error'
                );
                
                // Empty current cart
                $cart->empty_cart();
                
                // Restore original cart items
                foreach ($original_cart as $item) {
                    $cart->add_to_cart(
                        $item['product_id'],
                        $item['quantity'],
                        $item['variation_id'],
                        $item['variation'],
                        $item
                    );
                }
            }
        }
    }
    
    /**
     * Validate cart integrity against original cart summary
     * 
     * @param WC_Cart $cart The cart object
     * @return bool True if cart is valid
     */
    public function validate_cart_integrity($cart) {
        $original_summary = WC()->session->get('bzw_original_cart_summary');
        
        if (!$original_summary) {
            // No original summary to validate against
            return true;
        }
        
        $current_items = $cart->get_cart();
        $current_summary = $this->generate_cart_summary($current_items);
        



        // For wizard sessions, any modification to cart items should trigger a restart
        if ($this->is_wizard_checkout()) {
            // Compare products - if any item is removed or quantity changed, invalidate
            foreach ($original_summary['products'] as $product_key => $quantity) {
                if (!isset($current_summary['products'][$product_key]) || 
                    $current_summary['products'][$product_key] !== $quantity) {
                    // Save program SKU before clearing session data
                    $program_sku = '';
                    
                    // Check if the current product is a program
                    foreach ($original_summary['products'] as $sku => $qty) {
                        // Check if this is a program product
                        if ($this->is_program_product(wc_get_product_id_by_sku($sku))) {
                            $program_sku = $sku;
                            break;
                        }
                    }
                    
                    // Clear cart and session
                    WC()->cart->empty_cart();
                    WC()->session->set('bzw_original_cart_summary', null);
                    WC()->session->set('bzw_wizard_session', null);
                    
                    // Build the wizard URL with the program parameter
                    $wizard_url = home_url('/checkout-wizard-2/');
                    if (!empty($program_sku)) {
                        $wizard_url = add_query_arg('program', $program_sku, $wizard_url);
                    }
                    
                    // Add notice with link to restart wizard
                    wc_add_notice(
                        sprintf(
                            __('Your cart has been cleared because items were modified. <a href="%s">Click here</a> to start over.', 'bizworld'),
                            esc_url($wizard_url)
                        ),
                        'notice'
                    );
                    

                    return false;
                }
            }
        }
        
        // Continue with regular validation for non-wizard sessions
        // Check for critical issues:
        
        // 1. Program product must be present
        if ($original_summary['has_program'] && !$current_summary['has_program']) {

            return false;
        }
        
        // 2. Check classrooms count - should have same or more (not less)
        if (isset($original_summary['products']['additional-classroom']) && 
            (!isset($current_summary['products']['additional-classroom']) || 
             $current_summary['products']['additional-classroom'] < $original_summary['products']['additional-classroom'])) {

            return false;
        }
        
        // 3. Check seats count
        if (isset($original_summary['products']['seat']) && 
            (!isset($current_summary['products']['seat']) || 
             $current_summary['products']['seat'] < $original_summary['products']['seat'])) {

            return false;
        }
        
        // 4. Check supply packs
        if (isset($original_summary['products']['supply-pack']) && 
            (!isset($current_summary['products']['supply-pack']) || 
             $current_summary['products']['supply-pack'] < $original_summary['products']['supply-pack'])) {

            return false;
        }
        
        // 5. Check if meta is preserved in program product
        if ($original_summary['has_program'] && $current_summary['has_program']) {
            $has_all_meta = true;
            foreach ($original_summary['meta'] as $key => $value) {
                if (!isset($current_summary['meta'][$key]) || $current_summary['meta'][$key] !== $value) {
                    $has_all_meta = false;
                    break;
                }
            }
            
            if (!$has_all_meta) {

                return false;
            }
        }
        

        return true;
    }
    
    /**
     * Validate cart during checkout review
     * 
     * @param string $posted_data The posted data
     */
    public function validate_checkout_review($posted_data) {
        if ($this->is_wizard_checkout()) {
            $cart = WC()->cart;
            
            if (!$this->validate_cart_integrity($cart)) {

                
                // Add error notice
                wc_add_notice(
                    'Your cart configuration has been modified. Please return to the program selection wizard to make changes.',
                    'error'
                );
                
                // This will prevent checkout from proceeding
                add_filter('woocommerce_checkout_update_order_review_expired', '__return_true');
            }
        }
    }

    /**
     * Register scripts and styles for the checkout wizard
     */
    public function enqueue_scripts() {
        // Enqueue styles
        wp_enqueue_style(
            'bzw-checkout-wizard-style',
            get_stylesheet_directory_uri() . '/core/components/checkout-wizard/css/checkout-wizard.css',
            array(),
            filemtime(get_stylesheet_directory() . '/core/components/checkout-wizard/css/checkout-wizard.css')
        );
        
        // Enqueue school selector styles
        wp_enqueue_style(
            'bzw-school-selector-style',
            get_stylesheet_directory_uri() . '/core/components/checkout-wizard/css/school-selector.css',
            array('bzw-checkout-wizard-style'),
            filemtime(get_stylesheet_directory() . '/core/components/checkout-wizard/css/school-selector.css')
        );
        
        // Enqueue SweetAlert library
        wp_enqueue_script(
            'sweetalert2',
            'https://cdn.jsdelivr.net/npm/sweetalert2@11',
            array(),
            '12.0.0',
            true
        );
        
        // Add a small bit of CSS for spinner and renewal styling
        wp_add_inline_style('bzw-checkout-wizard-style', '
            .bzw-spinner {
                margin-left: 10px;
                font-size: 0.9em;
                color: #666;
                animation: pulsate 1.5s infinite;
            }
            @keyframes pulsate {
                0% { opacity: 0.5; }
                50% { opacity: 1; }
                100% { opacity: 0.5; }
            }
            
            /* Renewal Page Styles */
            .bzw-renewal-wizard {
                max-width: 800px;
                margin: 0 auto;
                padding: 20px;
                background-color: #fff;
                border-radius: 8px;
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            }
            .bzw-renewal-info {
                display: flex;
                flex-wrap: wrap;
                gap: 30px;
                margin-bottom: 30px;
            }
            .bzw-renewal-group-info {
                flex: 1;
                min-width: 300px;
            }
            .bzw-renewal-price-info {
                flex: 1;
                min-width: 300px;
                background-color: #f9f9f9;
                padding: 20px;
                border-radius: 8px;
                border-left: 4px solid #5bc0de;
            }
            .bzw-renewal-details {
                margin-top: 20px;
            }
            .bzw-renewal-detail {
                margin-bottom: 10px;
                padding-bottom: 10px;
                border-bottom: 1px solid #eee;
            }
            .bzw-detail-label {
                font-weight: bold;
                display: inline-block;
                width: 180px;
            }
            .bzw-status-expired {
                color: #dc3545;
                font-weight: bold;
            }
            .bzw-days-remaining {
                color: #6c757d;
                font-size: 0.9em;
                margin-left: 5px;
            }
            .bzw-new-expiration {
                color: #28a745;
                font-weight: bold;
            }
            .bzw-renewal-price {
                margin-top: 20px;
                padding: 15px;
                background-color: #f0f8ff;
                border-radius: 5px;
                font-size: 1.2em;
            }
            .bzw-price-label {
                font-weight: bold;
            }
            .bzw-price-value {
                font-weight: bold;
                color: #28a745;
            }
            .bzw-renewal-actions {
                text-align: center;
                margin-top: 30px;
            }
            .bzw-renewal-actions button,
            .bzw-renewal-actions .button {
                padding: 10px 20px;
                font-size: 1.1em;
                margin: 0 10px;
            }
        ');
        
        // Enqueue scripts
        wp_enqueue_script(
            'bzw-checkout-wizard-script',
            get_stylesheet_directory_uri() . '/core/components/checkout-wizard/js/checkout-wizard.js',
            array('jquery', 'sweetalert2'),
            '2.0.0',
            true
        );

        wp_enqueue_script(
            'bzw-wizard-validators-script',
            get_stylesheet_directory_uri() . '/core/components/checkout-wizard/js/wizard-validators.js',
            array('jquery', 'sweetalert2'),
            '1.0.5',
            true
        );

        wp_enqueue_script(
            'bzw-supply-suggestion-script',
            get_stylesheet_directory_uri() . '/core/components/checkout-wizard/js/supply-suggestion.js',
            array('jquery', 'sweetalert2'),
            filemtime(get_stylesheet_directory() . '/core/components/checkout-wizard/js/supply-suggestion.js'),
            true
        );

        wp_enqueue_script(
            'bzw-utilities-script',
            get_stylesheet_directory_uri() . '/core/components/checkout-wizard/js/checkout-utilities.js',
            array('jquery', 'sweetalert2'),
            filemtime(get_stylesheet_directory() . '/core/components/checkout-wizard/js/checkout-utilities.js'),
            true
        );
        
        // Pass AJAX URL to script
        wp_localize_script(
            'bzw-checkout-wizard-script',
            'bzw_checkout_wizard',
            array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('bzw_checkout_wizard_nonce')
            )
        );
    }

    /**
     * Register AJAX handler for form submission
     */
public function handle_checkout_wizard_submit() {
    // Check nonce for security
    check_ajax_referer('bzw_checkout_wizard_nonce', 'nonce');
    
    $form_data = $_POST['form_data'];
    
    // Get or prepare user data
    if (!is_user_logged_in()) {
        $first_name = sanitize_text_field($form_data['first_name']);
        $last_name = sanitize_text_field($form_data['last_name']);
        $email = sanitize_email($form_data['email']);
        $password = $form_data['password'];
        $access_type = sanitize_text_field($form_data['access_type']);
        $school_name = isset($form_data['school_name']) ? sanitize_text_field($form_data['school_name']) : '';
        $user_id = 0;
    } else {
        $current_user = wp_get_current_user();
        $first_name = $current_user->first_name;
        $last_name = $current_user->last_name;
        $email = $current_user->user_email;
        $password = '';
        $access_type = get_user_meta($current_user->ID, 'access_type', true);
        $school_name = '';
        $user_id = $current_user->ID;
        $school_id = 0;
        
        // Check if this is an admin user who has selected a school in the form
        if (current_user_can('administrator') && isset($form_data['school_id']) && !empty($form_data['school_id'])) {
            $school_id = intval($form_data['school_id']);
            // Get school info based on selected ID
            $selected_school = $this->get_school_by_id($school_id);
            if ($selected_school) {
                $school_name = $selected_school->name;
                $this->log_to_file("Admin selected school from form: ID=$school_id, Name=$school_name", 'INFO');
            } else {
                $this->log_to_file("Admin provided school ID not found: ID=$school_id", 'WARNING');
                $school_id = 0;
            }
        } else if ($access_type === 'school_access') {
            // For regular users with school access, automatically use their first school
            $user_schools = $this->get_user_schools($current_user->ID);
            $this->log_to_file("User has school_access. Found " . count($user_schools) . " schools", 'INFO');
            if (!empty($user_schools)) {
                $school_id = $user_schools[0]->id;
                $school_name = $user_schools[0]->name;
                $this->log_to_file("Using first school: ID=$school_id, Name=$school_name", 'INFO');
            } else {
                $this->log_to_file("No schools found for school_access user with ID: {$current_user->ID}", 'WARNING');
                $school_id = 0;
            }
        } else if (empty($access_type)) {
            $access_type = 'classroom_access';
        }
    }
    
    // Validate program
    $program_id = sanitize_text_field($form_data['program_id']);
    global $wpdb;
    $program_product = $wpdb->get_var($wpdb->prepare(
        "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key='_sku' AND meta_value=%s LIMIT 1",
        $program_id
    ));
    
    if (!$program_product) {
        wp_send_json_error(array(
            'message' => 'Invalid program selected. Please try again.'
        ));
        wp_die();
    }
    
    // Process and validate classrooms
    $classrooms = array();
    $students_count = array();
    $supply_packs = array();
    $supply_books = array();
    $classroom_programs = array();
    $supply_packs_num = array();
    $supply_books_num = array();

    if (isset($form_data['classrooms']) && is_array($form_data['classrooms'])) {
        foreach ($form_data['classrooms'] as $index => $classroom) {
            $classrooms[] = sanitize_text_field($classroom);

            // Validate student count (minimum 36)
            $student_count = isset($form_data['students'][$index]) ? intval($form_data['students'][$index]) : 36;
            if ($student_count < 36) {
                wp_send_json_error(array(
                    'message' => 'Each classroom must have at least 36 students.',
                    'classroom_index' => $index,
                    'classroom_name' => sanitize_text_field($classroom)
                ));
                wp_die();
            }
            $students_count[] = $student_count;

            // Process supply pack flags and quantities
            if (!is_user_logged_in()) {
                $supply_packs[] = ($index === 0) ? 1 : (isset($form_data['supply_pack'][$index]) ? intval($form_data['supply_pack'][$index]) : 0);
            } else {
                $supply_packs[] = isset($form_data['supply_pack'][$index]) ? intval($form_data['supply_pack'][$index]) : 0;
            }
            $supply_packs_num[] = isset($form_data['supply_packs_num'][$index]) ? intval($form_data['supply_packs_num'][$index]) : 0;

            // Process supply books flags and quantities
            $supply_books[] = isset($form_data['supply_books'][$index]) ? intval($form_data['supply_books'][$index]) : 0;
            $supply_books_num[] = isset($form_data['supply_books_num'][$index]) ? intval($form_data['supply_books_num'][$index]) : 0;

            // Validate and set classroom programs
            if (isset($form_data['classroom_programs']) && isset($form_data['classroom_programs'][$index])) {
                $classroom_program = sanitize_text_field($form_data['classroom_programs'][$index]);
                $product_id = $wpdb->get_var($wpdb->prepare(
                    "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key='_sku' AND meta_value=%s LIMIT 1",
                    $classroom_program
                ));
                $classroom_programs[] = $product_id ? $classroom_program : $program_id;
            } else {
                $classroom_programs[] = $program_id;
            }
        }
    }
    
    // Validate classroom count
    $classroom_count = count($classrooms);
    if ($classroom_count < 1) {
        wp_send_json_error(array(
            'message' => 'You must add at least one classroom.'
        ));
        wp_die();
    }

    // Get product IDs for cart items
    $additional_classroom_product = $wpdb->get_var($wpdb->prepare(
        "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key='_sku' AND meta_value=%s LIMIT 1",
        'additional-classroom'
    ));
    $supply_pack_product = $wpdb->get_var($wpdb->prepare(
        "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key='_sku' AND meta_value=%s LIMIT 1",
        'supply-pack'
    ));
    $supply_books_product = $wpdb->get_var($wpdb->prepare(
        "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key='_sku' AND meta_value=%s LIMIT 1",
        'supply-books'
    ));
    $seat_product = $wpdb->get_var($wpdb->prepare(
        "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key='_sku' AND meta_value=%s LIMIT 1",
        'seat'
    ));

    // Check if user already has classrooms for this program
    $user_has_existing_classrooms = false;
    if (is_user_logged_in()) {
        $user_has_existing_classrooms = $this->user_has_program_classrooms(get_current_user_id(), $program_id);
    }

    // Calculate totals for supply packs
    $totalSupplyPacks = 0;
    foreach ($supply_packs_num as $num) {
        $totalSupplyPacks += intval($num);
    }
    // Fallback to flags if quantities not provided
    if ($totalSupplyPacks === 0) {
        foreach ($supply_packs as $has_supply_pack) {
            if ($has_supply_pack == 1) {
                $totalSupplyPacks++;
            }
        }
    }

    // Calculate totals for supply books
    $totalSupplyBooks = 0;
    foreach ($supply_books_num as $num) {
        $totalSupplyBooks += intval($num);
    }
    // Fallback to flags if quantities not provided
    if ($totalSupplyBooks === 0) {
        foreach ($supply_books as $has_supply_books) {
            if ($has_supply_books == 1) {
                $totalSupplyBooks++;
            }
        }
    }

    // Calculate extra seats
    $totalExtraSeats = 0;
    foreach ($students_count as $count) {
        $extraSeats = max(0, intval($count) - 36);
        $totalExtraSeats += $extraSeats;
    }

    // Define pricing
    $additional_classroom_price = 20;
    $supply_pack_price = 50;
    $supply_books_price = 30;
    $extra_seat_price = 1;

    // Calculate pricing based on user status
    if (is_user_logged_in() && $user_has_existing_classrooms) {
        // User has existing classrooms - no base program price
        $program_base_price = 0;
        $additionalClassroomsTotal = $classroom_count * $additional_classroom_price;
        
        // No free items for existing classroom users
        $extraSupplyPacks = $totalSupplyPacks;
        $extraSupplyBooks = $totalSupplyBooks;
    } else {
        // New user or new program - includes base program price
        $program_base_price = 150;
        $additional_classroom_count = $classroom_count - 1;
        $additionalClassroomsTotal = $additional_classroom_count * $additional_classroom_price;
        
        // First-time purchase discount: 1 free supply pack and 1 free supply book
        $extraSupplyPacks = max(0, $totalSupplyPacks - 1);
        $extraSupplyBooks = max(0, $totalSupplyBooks - 1);
    }

    // Calculate totals
    $extraSupplyPacksTotal = $extraSupplyPacks * $supply_pack_price;
    $extraSupplyBooksTotal = $extraSupplyBooks * $supply_books_price;
    $extraSeatsTotal = $totalExtraSeats * $extra_seat_price;
    $orderTotal = $program_base_price + $additionalClassroomsTotal + $extraSupplyPacksTotal + $extraSupplyBooksTotal + $extraSeatsTotal;

    // Clear cart and log purchase info
    WC()->cart->empty_cart();
    
    $log_info = array(
        'user_id' => $user_id,
        'email' => $email,
        'access_type' => $access_type,
        'school_name' => $school_name,
        'program_id' => $program_id,
        'classrooms' => $classrooms,
        'students_count' => $students_count,
        'supply_packs' => $supply_packs,
        'supply_books' => $supply_books,
        'classroom_programs' => $classroom_programs,
    );
    $this->log_purchase_info($log_info);

    // Add products to cart
    $cart_meta = array(
        'bzw_access_type' => $access_type,
        'bzw_school_name' => $school_name,
        'bzw_school_id' => isset($school_id) ? $school_id : 0,
        'bzw_classrooms' => $classrooms,
        'bzw_classroom_count' => $classroom_count,
        'bzw_students_count' => $students_count,
        'bzw_supply_packs' => $supply_packs,
        'bzw_supply_packs_num' => $supply_packs_num,
        'bzw_supply_books' => $supply_books,
        'bzw_supply_books_num' => $supply_books_num,
        'bzw_classroom_programs' => $classroom_programs,
        'bzw_first_classroom_seats' => $students_count[0],
        'bzw_wizard_checkout' => true,
        'bzw_pricing' => array(
            'program_base' => $program_base_price,
            'additional_classrooms' => $additionalClassroomsTotal,
            'extra_supply_packs' => $extraSupplyPacksTotal,
            'extra_supply_books' => $extraSupplyBooksTotal,
            'extra_seats' => $extraSeatsTotal,
            'order_total' => $orderTotal
        )
    );

    // Add main program product (for new users/programs only)
    if (!$user_has_existing_classrooms) {
        WC()->cart->add_to_cart($program_product, 1, 0, array(), $cart_meta);
    }

    // Add additional classroom products
    if ($user_has_existing_classrooms && $additional_classroom_product) {
        // For existing users, get actual program info
        $actual_program_sku = !empty($classroom_programs) ? $classroom_programs[0] : $program_id;
        $actual_program_product_id = $wpdb->get_var($wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key='_sku' AND meta_value=%s LIMIT 1",
            $actual_program_sku
        ));
        $actual_program_product = $actual_program_product_id ? wc_get_product($actual_program_product_id) : null;
        
        // Add program info to cart meta for existing users
        $cart_meta['bzw_program_sku'] = $actual_program_sku;
        $cart_meta['bzw_program_name'] = $actual_program_product ? $actual_program_product->get_name() : '';
        $cart_meta['bzw_program_id'] = $actual_program_product_id;
        $cart_meta['bzw_program_product_id'] = $actual_program_product_id;
        
        WC()->cart->add_to_cart($additional_classroom_product, $classroom_count, 0, array(), $cart_meta);
    } elseif (!$user_has_existing_classrooms && $additional_classroom_count > 0 && $additional_classroom_product) {
        WC()->cart->add_to_cart($additional_classroom_product, $additional_classroom_count);
    }

    // Add supply pack products
    if ($supply_pack_product && $extraSupplyPacks > 0) {
        WC()->cart->add_to_cart($supply_pack_product, $extraSupplyPacks);
    }

    // Add supply books products
    if ($supply_books_product && $extraSupplyBooks > 0) {
        WC()->cart->add_to_cart($supply_books_product, $extraSupplyBooks);
    }

    // Add extra seat products
    if ($seat_product && $totalExtraSeats > 0) {
        WC()->cart->add_to_cart($seat_product, $totalExtraSeats);
    }

    // Store user data in session for account creation
    WC()->session->set('bzw_checkout_user_data', array(
        'first_name' => $first_name,
        'last_name' => $last_name,
        'email' => $email,
        'password' => $password,
        'access_type' => $access_type,
        'school_name' => $school_name,
        'classrooms' => $classrooms,
        'classroom_programs' => $classroom_programs,
        'total_supply_packs' => $totalSupplyPacks,
        'total_supply_books' => $totalSupplyBooks
    ));

    // Return success response
    wp_send_json_success(array(
        'redirect' => wc_get_checkout_url()
    ));
    
    wp_die();
}

    /**
     * Check if email exists in WordPress user database
     * AJAX handler for email existence check
     */
    public function check_email_exists() {
        // Check nonce for security
        check_ajax_referer('bzw_checkout_wizard_nonce', 'nonce');
        
        $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
        
        if (empty($email)) {
            wp_send_json_error(array(
                'message' => 'Invalid email provided'
            ));
            wp_die();
        }
        

        
        // Check if email exists in WordPress
        $user = get_user_by('email', $email);
        $exists = ($user !== false);
        
        // Get login URL
        $login_url = wp_login_url();
        
        // Get referer to redirect back after login
        $referer = wp_get_referer();
        if ($referer) {
            $login_url = add_query_arg('redirect_to', urlencode($referer), $login_url);
        }
        

        
        wp_send_json_success(array(
            'exists' => $exists,
            'login_url' => $login_url
        ));
        
        wp_die();
    }
    
    public function checkout_wizard_shortcode() {
        // Check if action parameter exists (for renewals)
        if (isset($_GET['action']) && $_GET['action'] === 'subscription-renewal') {
            $renewal_handler = BZW_Renewal_Handler::get_instance();
            return $renewal_handler->render_renewal_template();
        }

        // Check if program parameter exists
        if (!isset($_GET['program']) || empty($_GET['program'])) {
            return '<div class="bzw-error-notice">No program selected. Please select a program to continue.</div>';
        }

        // Get program ID
        $program_id = sanitize_text_field($_GET['program']);

        // Get program information
        $program_title = $this->get_program_title($program_id);
        if (!$program_title) {
            return '<div class="bzw-error-notice">Invalid program selected. Please try again with a valid program.</div>';
        }

        // Determine the initial step based on login status
        $initial_step = is_user_logged_in() ? 2 : 1;

        // Get user access type if logged in
        $user_access_type = '';
        if (is_user_logged_in()) {
            $current_user_id = get_current_user_id();
            $user_access_type = get_user_meta($current_user_id, 'access_type', true);
        }

        ob_start();
        ?>
        <div id="bzw-checkout-wizard" class="bzw-checkout-wizard" data-program="<?php echo esc_attr($program_id); ?>" data-initial-step="<?php echo esc_attr($initial_step); ?>" data-access-type="<?php echo esc_attr($user_access_type); ?>">
            <h1 class="bzw-program-title">
                <?php echo esc_html($program_title); ?>
                <?php if (1 == 2) : ?>
                    <span class="bzw-user-access">(Access: <?php echo esc_html($user_access_type); ?>)</span>
                <?php endif; ?>
            </h1>
            
            <!-- Progress bar -->
            <div class="bzw-checkout-wizard-progress">
                <?php if (!is_user_logged_in()) : ?>
                    <div class="bzw-progress-step active" data-step="1">
                        <div class="bzw-step-number">1</div>
                        <div class="bzw-step-label">Access Type</div>
                    </div>
                <?php endif; ?>
                <div class="bzw-progress-step <?php echo $initial_step === 2 ? 'active' : ''; ?>" data-step="2">
                    <div class="bzw-step-number">2</div>
                    <div class="bzw-step-label">Classroom Setup</div>
                </div>
                <?php if (!is_user_logged_in()) : ?>
                    <div class="bzw-progress-step" data-step="3">
                        <div class="bzw-step-number">3</div>
                        <div class="bzw-step-label">User Info</div>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Form steps -->
            <div class="bzw-checkout-wizard-form">
                <?php if (!is_user_logged_in()) : ?>
                    <!-- Step 1: Access Type -->
                    <div class="bzw-form-step active" data-step="1">
                        <h2>Step 1: Access Type</h2>
                        <div class="bzw-form-group">
                            <div class="bzw-access-option">
                                <input type="radio" id="bzw-classroom-access" name="access_type" value="classroom_access" checked>
                                <label for="bzw-classroom-access" >Individual Educator Access</label>
                                <p class="bzw-access-description">Individual Educator Access is for individual educators managing their own classrooms.</p>
                            </div>
                            <div class="bzw-access-option">
                                <input type="radio" id="bzw-school-access" name="access_type" value="school_access">
                                <label for="bzw-school-access">School Administrator Access</label>
                                <p class="bzw-access-description">School access gives complete administrative control for all classrooms in your school.</p>
                                <div class="bzw-school-name-field">
                                    <label for="bzw-school-name">School Name *</label>
                                    <input type="text" id="bzw-school-name" name="school_name" required>
                                </div>
                            </div>
                        </div>
                        <div class="bzw-form-buttons">
                            <button type="button" class="bzw-next-step">Next</button>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Step 2: Classroom Setup -->
                <div class="bzw-form-step <?php echo $initial_step === 2 ? 'active' : ''; ?>" data-step="2">
                    <h2>Step 2: Classroom Setup</h2>
                    <?php 
                    // If user is logged in, check their access type
                    $show_program_selector = false;
                    $show_school_selector = false;
                    $user_schools = array();
                    
                    if (is_user_logged_in()) {
                        $current_user_id = get_current_user_id();
                        $user_access_type = get_user_meta($current_user_id, 'access_type', true);
                        $is_admin = current_user_can('administrator');
                        
                        // Only show school selector for admin users
                        if ($is_admin) {
                            $user_schools = $this->get_user_schools($current_user_id);
                            if (!empty($user_schools)) {
                                $show_school_selector = true;
                            }
                        } else if ($user_access_type === 'classroom_access') {
                            $show_program_selector = true;
                        } else if ($user_access_type === 'school_access') {
                            // Get user schools for reference, but don't show selector
                            $user_schools = $this->get_user_schools($current_user_id);
                            // Regular users with school access don't need to select a school
                            $show_school_selector = false;
                        }
                    }
                    
                    // Get available programs for dropdown
                    $available_programs = $this->get_available_programs();
                    ?>
                    
                    <?php if ($show_school_selector): ?>
                    <div class="bzw-school-selector-container">
                        <div class="bzw-form-group">
                            <label for="bzw-school-selector">[Admin Only] Select School for Classrooms *</label>
                            <select id="bzw-school-selector" name="school_id" required>
                                <option value="">Select a school</option>
                                <?php foreach ($user_schools as $school): 
                                    // Filter out groups with collection_type of "program"
                                    $collection_type = function_exists('groups_get_groupmeta') ? groups_get_groupmeta($school->id, 'collection_type', true) : '';
                                    if ($collection_type === 'program') {
                                        continue; // Skip program groups
                                    }
                                ?>
                                    <option value="<?php echo esc_attr($school->id); ?>"><?php echo esc_html($school->name); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <p class="bzw-field-description">Choose which school these classrooms will be added to.</p>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="bzw-pricing-info">
                        <?php
                        $current_user_id = is_user_logged_in() ? get_current_user_id() : 0;
                        $has_classroom = false;
                        if ($current_user_id && !empty($program_id)) {
                            $has_classroom = $this->user_has_program_classrooms($current_user_id, $program_id);
                        }

                        // Get program product price
                        $base_program_price = 0;
                        $base_program_id = null;
                        if (!empty($program_id)) {
                            $base_program_id = wc_get_product_id_by_sku($program_id);
                            if ($base_program_id) {
                                $base_product = wc_get_product($base_program_id);
                                if ($base_product) {
                                    $base_program_price = floatval($base_product->get_price());
                                }
                            }
                        }

                        // Get supply pack price
                        $supply_pack_price = 0;
                        $supply_pack_id = wc_get_product_id_by_sku('supply-pack');
                        if ($supply_pack_id) {
                            $supply_pack_product = wc_get_product($supply_pack_id);
                            if ($supply_pack_product) {
                                $supply_pack_price = floatval($supply_pack_product->get_price());
                            }
                        }

                        // Get additional classroom price
                        $additional_classroom_price = 0;
                        $additional_classroom_id = wc_get_product_id_by_sku('additional-classroom');
                        if ($additional_classroom_id) {
                            $additional_classroom_product = wc_get_product($additional_classroom_id);
                            if ($additional_classroom_product) {
                                $additional_classroom_price = floatval($additional_classroom_product->get_price());
                            }
                        }
                        // Get supply books price dynamically from WooCommerce product with SKU 'supply-books'
                        $supply_books_price = 0;
                        $supply_books_id = wc_get_product_id_by_sku('supply-books');
                        if ($supply_books_id) {
                            $supply_books_product = wc_get_product($supply_books_id);
                            if ($supply_books_product) {
                                $supply_books_price = floatval($supply_books_product->get_price());
                            }
                        }
if (!$has_classroom) {
    echo '<p class="bzw-pricing-note">Program includes first classroom: <strong>$' . number_format($base_program_price, 2) . '</strong> Starter Package with Workbooks ($60.00) and Supply Pack ($50.00).</p>';
    echo '<p class="bzw-pricing-note">Each additional classroom: <strong>$' . number_format($additional_classroom_price, 2) . '</strong></p>';
    echo '<p class="bzw-pricing-note">- Workbooks: $60.00</p>';
    echo '<p class="bzw-pricing-note">- Supply Pack: $50.00</p>';
} else {
    echo '<p class="bzw-pricing-note">Each additional classroom: <strong>$' . number_format($additional_classroom_price, 2) . '</strong></p>';
    echo '<p class="bzw-pricing-note">Workbooks (optional): $60.00</p>';
    echo '<p class="bzw-pricing-note">Supply Pack (optional): $50.00</p>';
}

                        ?>
                    </div>
                    <div id="bzw-classrooms-container">
                        <div class="bzw-classroom-item" data-classroom-index="1">
                            <div class="bzw-form-group">
                                <!-- This will be implemented later - yea, 1 doesn't equal 2 -->
                                <?php if (1 == 2): ?>
                                <div class="bzw-program-selector">
                                    <label for="bzw-classroom-program-1">Select Program *</label>
                                    <select id="bzw-classroom-program-1" name="classroom_program[]" required>
                                        <option value="">Select a program</option>
                                        <?php foreach ($available_programs as $program): ?>
                                            <option value="<?php echo esc_attr($program['sku']); ?>" <?php selected($program['sku'], $program_id); ?>><?php echo esc_html($program['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <?php endif; ?>
                                <div class="bzw-classroom-header">
                                    <label for="bzw-classroom-1">Classroom Name *</label>
                                </div>
                                <input type="text" id="bzw-classroom-1" name="classroom[]" required>
                                <div class="bzw-classroom-options">
                                    <label for="bzw-students-count-1">Number of Students *</label>
                                    <input type="number" id="bzw-students-count-1" class="bzw-students-count" name="students[]" value="36" min="36" data-base="36">
                                    <span class="bzw-price-note">($1 per additional student)</span>
                                    <?php
                                    // Number pickers for supply pack and supply books
                                    $first_classroom_includes_supply = false;
                                    if (!$has_classroom) {
                                        $first_classroom_includes_supply = true;
                                    }
                                    $max_students = 36;
                                    if ($first_classroom_includes_supply) {
                                        // First classroom: default to 1, min 1, max 36
                                        echo '<div class="bzw-supply-pack-picker">';
                                        echo '<label for="bzw-supply-pack-1" class="bzw-tooltip" data-tooltip="Supply Pack includes BizBucks and Stock Cards">Supply Packs</label>';
                                        echo '<input type="number" id="bzw-supply-pack-1" name="supply_pack[]" class="bzw-supply-pack-input" value="1" min="1" max="' . $max_students . '">';
                                        echo '<span class="bzw-supply-included">(Included for first classroom)</span>';
                                        echo '</div>';
                                        echo '<div class="bzw-supply-books-picker">';
                                        echo '<label for="bzw-supply-books-1" class="bzw-tooltip" data-tooltip="Student learning materials (36 included)">Workbooks</label>';
                                        echo '<input type="number" id="bzw-supply-books-1" name="supply_books[]" class="bzw-supply-books-input" value="1" min="1" max="' . $max_students . '">';
                                        echo '<span class="bzw-supply-included">(Included for first classroom)</span>';
                                        echo '</div>';
                                        
                                        // Add CSS for tooltips if not already added
                                        if (!defined("BZW_TOOLTIP_CSS_ADDED")) {
                                            echo "<style>
                                                .bzw-tooltip {
                                                    position: relative;
                                                    cursor: help;
                                                }
                                                .bzw-tooltip::after {
                                                    content: attr(data-tooltip);
                                                    position: absolute;
                                                    bottom: 100%;
                                                    left: 50%;
                                                    transform: translateX(-50%);
                                                    padding: 8px;
                                                    border-radius: 4px;
                                                    background-color: #333;
                                                    color: white;
                                                    font-size: 14px;
                                                    white-space: nowrap;
                                                    visibility: hidden;
                                                    opacity: 0;
                                                    transition: opacity 0.2s;
                                                    z-index: 1000;
                                                }
                                                .bzw-tooltip:hover::after {
                                                    visibility: visible;
                                                    opacity: 1;
                                                }
                                            </style>";
                                            define("BZW_TOOLTIP_CSS_ADDED", true);
                                        }
                                    } else {
                                        // Other classrooms: default to 0, min 0, max 36
                                        echo '<div class="bzw-supply-pack-picker">';
                                        echo '<label for="bzw-supply-pack-1" class="bzw-tooltip" data-tooltip="Supply Pack includes BizBucks and Stock Cards">Supply Packs</label>';
                                        echo '<input type="number" id="bzw-supply-pack-1" name="supply_pack[]" class="bzw-supply-pack-input" value="0" min="0" max="' . $max_students . '">';
                                        echo '</div>';
                                        echo '<div class="bzw-supply-books-picker">';
                                        echo '<label for="bzw-supply-books-1" class="bzw-tooltip" data-tooltip="Student learning materials (36 included)">Workbooks</label>';
                                        echo '<input type="number" id="bzw-supply-books-1" name="supply_books[]" class="bzw-supply-books-input" value="0" min="0" max="' . $max_students . '">';
                                        echo '</div>';
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <button type="button" id="bzw-add-classroom">+ Add Another Classroom</button>
                    <!-- <div class="bzw-price-calculator">
                        <div class="bzw-total-price">Total: <span id="bzw-calculated-price">$150.00</span></div>
                    </div> -->
                    <div class="bzw-form-buttons">
                        <?php if (!is_user_logged_in()) : ?>
                            <button type="button" class="bzw-prev-step">Previous</button>
                            <button type="button" class="bzw-next-step">Next</button>
                        <?php else : ?>
                            <button type="button" id="bzw-submit-form">Submit</button>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if (!is_user_logged_in()) : ?>
                    <!-- Step 3: User Info -->
                    <div class="bzw-form-step" data-step="3">
                        <h2>Step 3: User Information</h2>
                        <div class="bzw-form-group">
                            <label for="bzw-first-name">First Name *</label>
                            <input type="text" id="bzw-first-name" name="first_name" required>
                        </div>
                        <div class="bzw-form-group">
                            <label for="bzw-last-name">Last Name *</label>
                            <input type="text" id="bzw-last-name" name="last_name" required>
                        </div>
                        <div class="bzw-form-group">
                            <label for="bzw-email">Email Address *</label>
                            <input type="email" id="bzw-email" name="email" required>
                        </div>
                        <div class="bzw-form-group">
                            <label for="bzw-password">Password *</label>
                            <input type="password" id="bzw-password" name="password" required>
                        </div>
                        <div class="bzw-form-buttons">
                            <button type="button" class="bzw-prev-step">Previous</button>
                            <button type="button" id="bzw-submit-form">Submit</button>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Capture item metadata from cart to order
     * 
     * @param WC_Order_Item_Product $item
     * @param string $cart_item_key
     * @param array $values
     * @param WC_Order $order
     */
    public function add_cart_item_meta_to_order_item($item, $cart_item_key, $values, $order) {
        // Transfer regular checkout wizard metadata
        if (isset($values['bzw_access_type'])) {
            $item->add_meta_data('bzw_access_type', $values['bzw_access_type']);
        }
        
        if (isset($values['bzw_school_name'])) {
            $item->add_meta_data('bzw_school_name', $values['bzw_school_name']);
        }
        
        if (isset($values['bzw_school_id'])) {
            $item->add_meta_data('bzw_school_id', $values['bzw_school_id']);
        }
        
        if (isset($values['bzw_classrooms'])) {
            $item->add_meta_data('bzw_classrooms', $values['bzw_classrooms']);
        }
        
        if (isset($values['bzw_classroom_count'])) {
            $item->add_meta_data('bzw_classroom_count', $values['bzw_classroom_count']);
        }
        
        // Transfer subscription renewal metadata
        if (isset($values['bzw_action']) && $values['bzw_action'] === 'subscription-renewal') {
            $item->add_meta_data('bzw_action', $values['bzw_action']);
            
            if (isset($values['bzw_group_id'])) {
                $item->add_meta_data('bzw_group_id', $values['bzw_group_id']);
            }
            
            if (isset($values['bzw_group_type'])) {
                $item->add_meta_data('bzw_group_type', $values['bzw_group_type']);
            }
            
            if (isset($values['bzw_group_name'])) {
                $item->add_meta_data('bzw_group_name', $values['bzw_group_name']);
            }
            
            if (isset($values['bzw_subscription_end'])) {
                $item->add_meta_data('bzw_subscription_end', $values['bzw_subscription_end']);
            }
            
            if (isset($values['bzw_new_expiration'])) {
                $item->add_meta_data('bzw_new_expiration', $values['bzw_new_expiration']);
            }
            
            if (isset($values['bzw_days_remaining'])) {
                $item->add_meta_data('bzw_days_remaining', $values['bzw_days_remaining']);
            }
        }
        
        // Add student count information
        if (isset($values['bzw_students_count'])) {
            $item->add_meta_data('bzw_students_count', $values['bzw_students_count']);

        }
        
        // Add program information - use custom program info if available (for existing classroom users)
        // Otherwise use product info (for new users/programs)
        if (isset($values['bzw_program_sku']) && isset($values['bzw_program_name']) && isset($values['bzw_program_id'])) {
            // Use the custom program info from cart item meta (for users with existing classrooms)
            $item->add_meta_data('bzw_program_sku', $values['bzw_program_sku']);
            $item->add_meta_data('bzw_program_name', $values['bzw_program_name']);
            $item->add_meta_data('bzw_program_id', $values['bzw_program_id']);
        } else {
            // Fallback to product info (for new users/programs)
            $product = $item->get_product();
            if ($product) {
                $item->add_meta_data('bzw_program_sku', $product->get_sku());
                $item->add_meta_data('bzw_program_name', $product->get_name());
                $item->add_meta_data('bzw_program_id', $product->get_id());
            }
        }
        
        // Add supply pack information
        if (isset($values['bzw_supply_packs'])) {
            $item->add_meta_data('bzw_supply_packs', $values['bzw_supply_packs']);
        }
        // Add supply packs number
        if (isset($values['bzw_supply_packs_num'])) {
            $item->add_meta_data('bzw_supply_packs_num', $values['bzw_supply_packs_num']);
        }
        // Add supply books information (match supply packs logic)
        if (isset($values['bzw_supply_books'])) {
            $item->add_meta_data('bzw_supply_books', $values['bzw_supply_books']);
        }
        // Add supply books number
        if (isset($values['bzw_supply_books_num'])) {
            $item->add_meta_data('bzw_supply_books_num', $values['bzw_supply_books_num']);
        }
        // Add first classroom seats information
        if (isset($values['bzw_first_classroom_seats'])) {
            $item->add_meta_data('bzw_first_classroom_seats', $values['bzw_first_classroom_seats']);

        }
    }

    /**
     * Transfer cart item meta to order meta for better accessibility
     * 
     * @param int $order_id The WooCommerce order ID
     * @return void
     */
    public function transfer_cart_meta_to_order_meta($order_id) {
        $this->log_to_file("Starting transfer_cart_meta_to_order_meta for order ID: {$order_id}", 'INFO');
    
        $order = wc_get_order($order_id);
        if (!$order) {
            $this->log_to_file("Failed to get order object for order ID: {$order_id}", 'ERROR');
            return;
        }
        
        $found_access_type = false;
        $found_school_name = false;
        $found_classrooms = false;
        $found_program = false;
        
        $this->log_to_file("Order has " . count($order->get_items()) . " items to process", 'INFO');
        
        // Arrays to store multiple values
        $all_classrooms = [];
        $all_students_counts = [];
        $all_supply_packs = [];
        $all_supply_books = [];
        $all_supply_packs_num = [];
        $all_supply_books_num = [];
        $all_classroom_programs = [];
        
        // Get data from line items
        foreach ($order->get_items() as $item_id => $item) {
            // Log all available meta keys for this item
            $all_meta = $item->get_meta_data();
            $meta_keys = array();
            foreach ($all_meta as $meta) {
                $meta_keys[] = $meta->key;
            }
            $this->log_to_file("Item {$item_id} meta keys: " . implode(', ', $meta_keys), 'INFO');
            
            $bzw_access_type = $item->get_meta('bzw_access_type');
            $bzw_school_name = $item->get_meta('bzw_school_name');
            $bzw_classrooms = $item->get_meta('bzw_classrooms');
            
            // Check if program info is stored in cart item meta (for additional-classroom purchases)
            $bzw_program_sku = $item->get_meta('bzw_program_sku');
            $bzw_program_name = $item->get_meta('bzw_program_name');
            $bzw_program_product_id = $item->get_meta('bzw_program_id');
            
            if (!empty($bzw_program_sku) && !empty($bzw_program_product_id) && !$found_program) {
                update_post_meta($order_id, 'program_sku', $bzw_program_sku);
                update_post_meta($order_id, 'program_name', $bzw_program_name);
                update_post_meta($order_id, 'program_id', $bzw_program_product_id);
                $this->log_to_file("Transferred program data from cart meta - SKU: {$bzw_program_sku}, Name: {$bzw_program_name}, ID: {$bzw_program_product_id}", 'INFO');
                $found_program = true;
            }
            
            // Get program information from product (fallback for main program products)
            if (!$found_program) {
                $product = $item->get_product();
                if ($product) {
                    $program_sku = $product->get_sku();
                    $program_name = $product->get_name();
                    
                    // Only save if this is a main program product (not additional-classroom, supply-pack, etc.)
                    $main_program_skus = ['id8', 'bizworld-plus', 'bizworldpro', 'impact-challenge'];
                    if ($program_sku && in_array($program_sku, $main_program_skus)) {
                        update_post_meta($order_id, 'program_sku', $program_sku);
                        update_post_meta($order_id, 'program_name', $program_name);
                        update_post_meta($order_id, 'program_id', $product->get_id());
                        $this->log_to_file("Transferred main program data - SKU: {$program_sku}, Name: {$program_name}, ID: " . $product->get_id(), 'INFO');
                        $found_program = true;
                    }
                }
            }
            
            // Transfer access type if found
            if (!empty($bzw_access_type) && !$found_access_type) {
                update_post_meta($order_id, 'access_type', $bzw_access_type);
                $this->log_to_file("Transferred access_type to order meta: {$bzw_access_type}", 'INFO');
                $found_access_type = true;
            }
            
            // Transfer school name if found
            if (!empty($bzw_school_name) && !$found_school_name) {
                update_post_meta($order_id, 'school_name', $bzw_school_name);
                $this->log_to_file("Transferred school_name to order meta: {$bzw_school_name}", 'INFO');
                $found_school_name = true;
            }
            
            // Transfer school ID if found
            $bzw_school_id = $item->get_meta('bzw_school_id');
            if (!empty($bzw_school_id) && empty(get_post_meta($order_id, 'school_id', true))) {
                update_post_meta($order_id, 'school_id', $bzw_school_id);
                $this->log_to_file("Transferred school_id to order meta: {$bzw_school_id}", 'INFO');
            }
            
            // Collect all classrooms
            if (!empty($bzw_classrooms)) {
                if (is_array($bzw_classrooms)) {
                    $all_classrooms = array_merge($all_classrooms, $bzw_classrooms);
                } else {
                    $all_classrooms[] = $bzw_classrooms;
                }
                $this->log_to_file("Collected classroom: " . print_r($bzw_classrooms, true), 'DEBUG');
            }
            
            // Always collect students count (important for additional-classroom purchases)
            $bzw_students_count = $item->get_meta('bzw_students_count');
            if (!empty($bzw_students_count)) {
                $all_students_counts[] = $bzw_students_count;
                $this->log_to_file("Collected students_count: " . print_r($bzw_students_count, true), 'DEBUG');
            }
            
            // Collect supply packs
            $bzw_supply_packs = $item->get_meta('bzw_supply_packs');
           
            if (!empty($bzw_supply_packs)) {
                if (is_array($bzw_supply_packs)) {
                    $all_supply_packs = array_merge($all_supply_packs, $bzw_supply_packs);
                } else {
                    $all_supply_packs[] = $bzw_supply_packs;
                }
                $this->log_to_file("Collected supply_packs: " . print_r($bzw_supply_packs, true), 'DEBUG');
            }
            // Collect supply packs num
            $bzw_supply_packs_num = $item->get_meta('bzw_supply_packs_num');
            if (!empty($bzw_supply_packs_num)) {
                if (is_array($bzw_supply_packs_num)) {
                    $all_supply_packs_num = array_merge($all_supply_packs_num, $bzw_supply_packs_num);
                } else {
                    $all_supply_packs_num[] = $bzw_supply_packs_num;
                }
                $this->log_to_file("Collected supply_packs_num: " . print_r($bzw_supply_packs_num, true), 'DEBUG');
            }
            // Collect supply books (match supply packs logic)
            $bzw_supply_books = $item->get_meta('bzw_supply_books');
            if (!empty($bzw_supply_books)) {
                if (is_array($bzw_supply_books)) {
                    $all_supply_books = array_merge($all_supply_books, $bzw_supply_books);
                } else {
                    $all_supply_books[] = $bzw_supply_books;
                }
                $this->log_to_file("Collected supply_books: " . print_r($bzw_supply_books, true), 'DEBUG');
            }
            // Collect supply books num
            $bzw_supply_books_num = $item->get_meta('bzw_supply_books_num');
            if (!empty($bzw_supply_books_num)) {
                if (is_array($bzw_supply_books_num)) {
                    $all_supply_books_num = array_merge($all_supply_books_num, $bzw_supply_books_num);
                } else {
                    $all_supply_books_num[] = $bzw_supply_books_num;
                }
                $this->log_to_file("Collected supply_books_num: " . print_r($bzw_supply_books_num, true), 'DEBUG');
            }
            
            // Collect classroom programs
            $bzw_classroom_programs = $item->get_meta('bzw_classroom_programs');
            if (!empty($bzw_classroom_programs)) {
                if (is_array($bzw_classroom_programs)) {
                    $all_classroom_programs = array_merge($all_classroom_programs, $bzw_classroom_programs);
                } else {
                    $all_classroom_programs[] = $bzw_classroom_programs;
                }
                $this->log_to_file("Collected classroom_programs: " . print_r($bzw_classroom_programs, true), 'DEBUG');
            }
            
            // Transfer pricing data if available
            $bzw_pricing = $item->get_meta('bzw_pricing');
            if (!empty($bzw_pricing)) {
                update_post_meta($order_id, 'order_price_breakdown', $bzw_pricing);
                $this->log_to_file("Transferred pricing data to order meta", 'INFO');
                
                // Save individual price components for easier access
                if (is_array($bzw_pricing)) {
                    foreach ($bzw_pricing as $key => $value) {
                        update_post_meta($order_id, 'price_' . $key, $value);
                    }
                }
            }
        }
        
        // Save all collected data to order meta
        if (!empty($all_classrooms)) {
            update_post_meta($order_id, 'classroom_name', $all_classrooms);
            $this->log_to_file("Saved all classrooms to order meta: " . print_r($all_classrooms, true), 'INFO');
        }
        
        if (!empty($all_students_counts)) {
            // Use the first students count as the primary one
            $primary_students_count = reset($all_students_counts);
            update_post_meta($order_id, 'students_count', $primary_students_count);
            $this->log_to_file("Saved primary students_count to order meta: " . $primary_students_count, 'INFO');
            
            // Save all students counts as an array
            update_post_meta($order_id, 'all_students_counts', $all_students_counts);
            $this->log_to_file("Saved all students_counts to order meta", 'DEBUG');
        }
        
        
        if (!empty($all_supply_packs)) {
            update_post_meta($order_id, 'supply_packs', $all_supply_packs);
            $this->log_to_file("Saved all supply_packs to order meta: " . print_r($all_supply_packs, true), 'INFO');
        }
        // Save all supply packs num
        if (!empty($all_supply_packs_num)) {
            update_post_meta($order_id, 'supply_packs_num', $all_supply_packs_num);
            $this->log_to_file("Saved all supply_packs_num to order meta: " . print_r($all_supply_packs_num, true), 'INFO');
        }
        // Save all supply books (match supply packs logic)
        if (!empty($all_supply_books)) {
            update_post_meta($order_id, 'supply_books', $all_supply_books);
            $this->log_to_file("Saved all supply_books to order meta: " . print_r($all_supply_books, true), 'INFO');
        }
        // Save all supply books num
        if (!empty($all_supply_books_num)) {
            update_post_meta($order_id, 'supply_books_num', $all_supply_books_num);
            $this->log_to_file("Saved all supply_books_num to order meta: " . print_r($all_supply_books_num, true), 'INFO');
        }
        
        if (!empty($all_classroom_programs)) {
            update_post_meta($order_id, 'classroom_programs', $all_classroom_programs);
            $this->log_to_file("Saved all classroom_programs to order meta: " . print_r($all_classroom_programs, true), 'INFO');
        }
        
        $this->log_to_file("Completed transfer_cart_meta_to_order_meta for order ID: {$order_id}", 'INFO');
    }

    /**
     * Handle creating a school with a classroom or a standalone classroom based on access type.
     * Triggered upon WooCommerce order completion.
     * 
     * @param int $order_id The WooCommerce order ID.
     * @return array|WP_Error Array with created IDs or an error message.
     */
    public function handle_access_creation($order_id) {
        try {
            // Get order
            $order = wc_get_order($order_id);
            if (!$order) {
                return new WP_Error('invalid_order', 'Invalid order ID.');
            }
            
            // Check if this is a subscription renewal order - use the renewal handler
            $renewal_handler = BZW_Renewal_Handler::get_instance();
            $renewal_result = $renewal_handler->process_renewal_order($order_id, $order);
            
            // If this was a renewal order and it was processed successfully, return
            if ($renewal_result === true) {
                return true;
            }
            
            // If we get here, this is a regular access creation, not a renewal
            $access_type = get_post_meta($order_id, 'access_type', true);
            $school_name = get_post_meta($order_id, 'school_name', true);
            $classroom_name = get_post_meta($order_id, 'classroom_name', true);
            
            $access_creator = new BZW_Access_Creator($order_id);
            $result = $access_creator->create_access();
            
            if (is_wp_error($result)) {
                // Handle error case if needed
                error_log('Access creation failed: ' . $result->get_error_message());
            } else {
                // Access creation successful
                error_log('Access creation successful for order #' . $order_id);
            }
            
            return $result;
        } catch (Exception $e) {
            return new WP_Error('access_creation_exception', $e->getMessage());
        } catch (Error $e) {
            return new WP_Error('access_creation_error', $e->getMessage());
        }
    }

    /**
     * Update user password to match what was entered in checkout wizard
     * Hooked to woocommerce_order_status_completed
     * 
     * @param int $order_id The WooCommerce order ID
     * @return void
     */
    public function update_user_password($order_id) {
        // Get the temporary password from order meta
        $temp_password = get_post_meta($order_id, '_bzw_temp_password', true);
        
        if (empty($temp_password)) {
            return;
        }
        
        // Get the order
        $order = wc_get_order($order_id);
        if (!$order) {
            return;
        }
        
        // Get the user ID from the order
        $user_id = $order->get_customer_id();
        if (empty($user_id)) {
            return;
        }
        
        // Update the user's password
        wp_set_password($temp_password, $user_id);
        
        // Get user data for login
        $user = get_user_by('ID', $user_id);
        if ($user) {
            // Log the user in
            wp_set_current_user($user_id, $user->user_login);
            wp_set_auth_cookie($user_id);
            do_action('wp_login', $user->user_login, $user);
        }
        
        // Delete the temporary password from order meta for security
        delete_post_meta($order_id, '_bzw_temp_password');
    }

    /**
     * Save checkout user data to order meta
     * 
     * @param int $order_id The WooCommerce order ID
     * @return void
     */
    public function save_checkout_user_data_to_order($order_id) {
        $user_data = WC()->session->get('bzw_checkout_user_data');
        
        if (!empty($user_data)) {
            update_post_meta($order_id, 'access_type', $user_data['access_type']);
            update_post_meta($order_id, 'school_name', $user_data['school_name']);
            update_post_meta($order_id, 'classroom_name', $user_data['classrooms']);
            
            // Save the password temporarily - will be used to update user password after account creation
            if (!empty($user_data['password'])) {
                update_post_meta($order_id, '_bzw_temp_password', $user_data['password']);
            }
            
            // Clear session data after saving
            WC()->session->__unset('bzw_checkout_user_data');
        } else {

        }
    }

    /**
     * Remove checkout fields if we're coming from the multi-step checkout wizard
     * Since the data is already collected in the wizard, we don't need these fields
     * 
     * @param array $fields WooCommerce checkout fields
     * @return array Modified fields
     */
    public function maybe_remove_checkout_fields($fields) {
        // If we're coming from the checkout wizard, remove the fields
        if ($this->is_wizard_checkout()) {

            
            // Get user data from session to prefill fields
            $user_data = WC()->session->get('bzw_checkout_user_data');
            
            // Unset classroom-related fields
            if (isset($fields['billing'])) {
                // Keep only essential billing fields - now including state
                $required_fields = ['billing_first_name', 'billing_last_name', 'billing_email', 'billing_state'];
                
                // Prefill the values we want to keep
                if (!empty($user_data)) {
                    if (isset($fields['billing']['billing_first_name']) && !empty($user_data['first_name'])) {
                        $fields['billing']['billing_first_name']['default'] = $user_data['first_name'];
                    }
                    
                    if (isset($fields['billing']['billing_last_name']) && !empty($user_data['last_name'])) {
                        $fields['billing']['billing_last_name']['default'] = $user_data['last_name'];
                    }
                    
                    if (isset($fields['billing']['billing_email']) && !empty($user_data['email'])) {
                        $fields['billing']['billing_email']['default'] = $user_data['email'];
                    }
                }
                
                foreach ($fields['billing'] as $key => $field) {
                    // Keep only the required fields specified above
                    if (!in_array($key, $required_fields)) {
                        unset($fields['billing'][$key]);
                    }
                }
                
                // Specifically make sure these custom fields are removed
                $custom_fields_to_remove = [
                    'billing_access_type',
                    'billing_school_name',
                    'billing_classroom_name',
                    'billing_teaching_location',
                    'billing_organization_details'
                ];
                
                foreach ($custom_fields_to_remove as $field_key) {
                    if (isset($fields['billing'][$field_key])) {
                        unset($fields['billing'][$field_key]);

                    }
                }
            }
            
            // Unset any custom fields that might be added for classrooms
            if (isset($fields['classroom'])) {
                unset($fields['classroom']);

            }
        }
        
        return $fields;
    }

    /**
     * Get a user's schools - the system supports one school per user,
     * so this will return an array of one school if the user has one,
     * or an empty array if the user has no schools.
     * the classrooms will be created under the school at index 0
     * 
     * @param int $user_id The user ID to get schools for
     * @return array Array of school objects
     */
    private function get_user_schools($user_id) {
        // Check if BuddyPress and Groups are active
        if (!function_exists('groups_get_groups')) {
            return array();
        }
        
        // Check if user is an administrator
        $is_admin = current_user_can('administrator');
        
        if ($is_admin) {
            // For admins, get all schools in the system
            $groups = groups_get_groups(array(
                'group_type' => 'bzw-school',
                'per_page' => -1,
                'show_hidden' => true
            ));
        } else {
            // For regular users, get only schools where they are an admin
            $groups = groups_get_groups(array(
                'user_id' => $user_id,
                'group_type' => 'bzw-school',
                'per_page' => -1,
                'show_hidden' => true
            ));
        }
        
        if (empty($groups['groups'])) {
            return array();
        }
        
        return $groups['groups'];
    }
    
    /**
     * Check if a user has existing classrooms for a specific program
     * 
     * @param int $user_id The user ID to check
     * @param string $program_sku The program SKU to check for
     * @return bool True if user has classrooms for this program
     */
    private function user_has_program_classrooms($user_id, $program_sku) {
        return bzw_user_has_program_classrooms($user_id, $program_sku);
    }

    /**
     * Get school by ID
     * 
     * @param int $school_id The school ID to look up
     * @return object|bool The school object or false if not found
     */
    private function get_school_by_id($school_id) {
        // Check if BuddyPress and Groups are active
        if (!function_exists('groups_get_group')) {
            return false;
        }
        
        // Get the group (school) by ID
        $school = groups_get_group(array('group_id' => $school_id));
        
        if (empty($school) || $school->id != $school_id) {
            return false;
        }
        
        return $school;
    }
}

// Initialize the class
BZW_Checkout_Wizard::get_instance();
