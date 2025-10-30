<?php
/**
 * WooCommerce Helper Class
 * 
 * Handles WooCommerce-related operations for the checkout wizard
 * 
 * @since 1.0.0
 * @author Yahya Eddaqqaq
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class BZW_WooCommerce_Helper {
    
    /**
     * Instance of this class
     * 
     * @var BZW_WooCommerce_Helper
     */
    private static $instance = null;

    /**
     * Constructor
     */
    private function __construct() {
        // Private constructor for singleton
    }

    /**
     * Get instance of this class
     * 
     * @return BZW_WooCommerce_Helper
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Check if a product is a program product
     * 
     * @param WC_Product|int $product The product or product ID to check
     * @return bool True if program product
     */
    public function is_program_product($product) {
        if (is_numeric($product)) {
            $product = wc_get_product($product);
        }
        
        if (!$product || !is_a($product, 'WC_Product')) {
            return false;
        }
        
        // Check if product has program-related categories or attributes
        $categories = wp_get_post_terms($product->get_id(), 'product_cat', array('fields' => 'slugs'));
        
        if (is_wp_error($categories)) {
            return false;
        }
        
        // Check if any category contains 'program' or similar indicators
        foreach ($categories as $category_slug) {
            if (strpos($category_slug, 'program') !== false || strpos($category_slug, 'course') !== false) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Generate a simplified cart summary for easy comparison
     * 
     * @param array $cart_items The cart items
     * @return array Simplified cart summary
     */
    public function generate_cart_summary($cart_items) {
        $summary = array();
        
        foreach ($cart_items as $cart_item_key => $cart_item) {
            $product_id = $cart_item['product_id'];
            $variation_id = $cart_item['variation_id'];
            $quantity = $cart_item['quantity'];
            
            // Create a unique identifier for this item
            $item_id = $variation_id ? $variation_id : $product_id;
            
            // Store essential data for comparison
            $summary[$cart_item_key] = array(
                'product_id' => $product_id,
                'variation_id' => $variation_id,
                'quantity' => $quantity,
                'item_id' => $item_id,
                'data' => array(
                    'price' => $cart_item['data']->get_price(),
                    'name' => $cart_item['data']->get_name()
                )
            );
            
            // Include any custom cart item data that might be relevant
            if (isset($cart_item['wizard_data'])) {
                $summary[$cart_item_key]['wizard_data'] = $cart_item['wizard_data'];
            }
            
            if (isset($cart_item['access_type'])) {
                $summary[$cart_item_key]['access_type'] = $cart_item['access_type'];
            }
            
            if (isset($cart_item['program_id'])) {
                $summary[$cart_item_key]['program_id'] = $cart_item['program_id'];
            }
            
            if (isset($cart_item['classroom_name'])) {
                $summary[$cart_item_key]['classroom_name'] = $cart_item['classroom_name'];
            }
            
            if (isset($cart_item['school_name'])) {
                $summary[$cart_item_key]['school_name'] = $cart_item['school_name'];
            }
            
            if (isset($cart_item['student_count'])) {
                $summary[$cart_item_key]['student_count'] = $cart_item['student_count'];
            }
        }
        
        return $summary;
    }

    /**
     * Get all available programs for selection
     * 
     * @return array Array of available programs with name and SKU
     */
    public function get_available_programs() {
        $programs = array();
        
        // Query WooCommerce products that are programs
        $args = array(
            'post_type' => 'product',
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'meta_query' => array(
                array(
                    'key' => '_visibility',
                    'value' => array('visible', 'catalog'),
                    'compare' => 'IN'
                )
            )
        );
        
        // Get products by category if program category exists
        $program_category = get_term_by('slug', 'programs', 'product_cat');
        if ($program_category) {
            $args['tax_query'] = array(
                array(
                    'taxonomy' => 'product_cat',
                    'field' => 'term_id',
                    'terms' => $program_category->term_id
                )
            );
        }
        
        $products = get_posts($args);
        
        foreach ($products as $product_post) {
            $product = wc_get_product($product_post->ID);
            
            if ($product && $this->is_program_product($product)) {
                $programs[] = array(
                    'id' => $product->get_id(),
                    'name' => $product->get_name(),
                    'sku' => $product->get_sku(),
                    'price' => $product->get_price(),
                    'description' => $product->get_short_description()
                );
            }
        }
        
        return $programs;
    }

    /**
     * Get program title by program ID/SKU
     * 
     * @param string $program_id The program ID/SKU to look up
     * @return string|false The program title or false if not found
     */
    public function get_program_title($program_id) {
        // Query WooCommerce products by SKU
        $products = wc_get_products(array(
            'sku' => $program_id,
            'limit' => 1,
        ));
        
        if (!empty($products)) {
            $product = reset($products); // Get the first product
            return $product->get_name();
        }
        
        // If no product found with that SKU, try getting it as a post/program
        $program = get_page_by_path($program_id, OBJECT, 'product');
        if ($program) {
            return $program->post_title;
        }
        
        return false;
    }

     /**
     * Check if the checkout is being processed from the multi-step wizard
     * 
     * @return bool True if checkout is from wizard, false otherwise
     */
    public function is_wizard_checkout() {
        if (!function_exists('WC') || !WC()->cart) {

            return false;
        }
        
        $cart_items = WC()->cart->get_cart();

        
        foreach ($cart_items as $cart_item_key => $cart_item) {
            if (isset($cart_item['bzw_wizard_checkout']) && $cart_item['bzw_wizard_checkout'] === true) {

                return true;
            }
        }
        

        return false;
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
                // Keep only essential billing fields
                $required_fields = ['billing_first_name', 'billing_last_name', 'billing_email'];
                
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
                    // Now, nothing will be kept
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
     * Capture item metadata from cart to order
     * 
     * @param WC_Order_Item_Product $item
     * @param string $cart_item_key
     * @param array $values
     * @param WC_Order $order
     */
    public function add_cart_item_meta_to_order_item($item, $cart_item_key, $values, $order) {

        
        // Check if our custom data exists in cart item
        if (isset($values['bzw_access_type'])) {
            $item->add_meta_data('bzw_access_type', $values['bzw_access_type']);

        }
        
        if (isset($values['bzw_school_name'])) {
            $item->add_meta_data('bzw_school_name', $values['bzw_school_name']);

        }
        
        if (isset($values['bzw_classrooms'])) {
            $item->add_meta_data('bzw_classrooms', $values['bzw_classrooms']);

        }
        
        if (isset($values['bzw_classroom_count'])) {
            $item->add_meta_data('bzw_classroom_count', $values['bzw_classroom_count']);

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
            

            
            // Clear session data after saving
            WC()->session->__unset('bzw_checkout_user_data');
        } else {

        }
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
}