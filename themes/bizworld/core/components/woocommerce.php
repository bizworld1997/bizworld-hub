<?php 

/* 
* *** woocommerce custom hooks ***
*/
//TODO uncomment in prod
if( ! current_user_can('administrator') ) :
	add_filter('hide_coupon', '__return_true');
	/* if( is_active_member() ){
		add_filter('hide_cart', '__return_true');
	} */
endif;
add_filter('wc_add_to_cart_message', 'bzw_hide_view_cart', 10, 2);
add_filter('woocommerce_show_admin_notice', '__return_false');
remove_action( 'admin_notices', 'woothemes_updater_notice' );
add_filter('woocommerce_currency_symbol', 'change_dh_currency_symbol', 10, 2);

/**
 * Change moroccan dirham currency symbol
 *
 * @since V2
 */

/* 
* *** woocommerce hooks functions ***
*/

/**
 * hide view cart on checkout page
 *
 * @since V2
 */
function bzw_hide_view_cart($message, $product_id){
	$message = '';
	return $message;
}

function change_dh_currency_symbol( $currency_symbol, $currency ) {
    switch( $currency ) {
         case 'MAD': $currency_symbol = 'DH'; 
         break;
    }
    return $currency_symbol;
}

/**
 * 
 * @global function check if the current page is ecommerce page
 * 
 * @since V2
 */

 function bzw_is_ecom(){

    // Check if WooCommerce is activated
    if ( class_exists( 'WooCommerce' ) ) {

        // WooCommerce is activated, so you can use its functions
        if ( 	
            is_cart() || 
            is_checkout() || 
            is_woocommerce() || 
            is_account_page() || 
            is_wc_endpoint_url() || 
            is_page('abonnement') ||
            is_page('subscription') )
        {  
            return true; 
        }
    }

    // WooCommerce is not activated or the condition is false
    return false;
}

 /**
 * @global function Get Current Year membership plan ID.
 *
 * @since V3
 * @return int|bool Plan ID if exsist, false otherwise.
 */

function get_this_year_membership_id() {
    $plan = get_membership_id_by_slug('access-' . get_option('school_year'));

    return $plan;
}

 /**
 * @global function Get Specific membership plan ID from slug.
 *
 * @since V3
 * @return int|bool Plan ID if exsist, false otherwise.
 */

 function get_membership_id_by_slug( $plan_slug ) {
    $plan = get_page_by_path( $plan_slug, OBJECT, 'wc_membership_plan' );

    if ( $plan ) {
        return $plan->ID;
    }

    return false;
}


add_action('woocommerce_after_shop_loop_item', 'replace_add_to_cart_with_shortcode', 20);

function replace_add_to_cart_with_shortcode() {
    global $product; // Access the current product in the loop

    if ( ! $product instanceof WC_Product ) {
        return;
    }

    // Get the SKU of the current product
    $product_sku = $product->get_sku();

    // Output the custom add-to-cart shortcode
    echo do_shortcode('[add_to_cart_form sku="' . esc_attr( $product_sku ) . '" text="Buy" align="center"]');
}

// Remove the default add-to-cart button and product link
remove_action('woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10);

/**
 * Add classroom ID to WooCommerce cart item data.
 *
 * @param array $cart_item_data The cart item data.
 * @param int   $product_id     The product ID.
 * @param int   $variation_id   The variation ID.
 * @return array Modified cart item data.
 */
/* function add_classroom_id_to_cart_item_data($cart_item_data, $product_id) {
    if (isset($_POST['data_field']) && !empty($_POST['data_field'])) {
        $cart_item_data['classroom_id'] = intval($_POST['data_field']);
    }
    error_log('checkout here');
    return $cart_item_data;
}
add_filter('woocommerce_add_cart_item_data', 'add_classroom_id_to_cart_item_data', 10, 2); */

/**
 * Add classroom data to WooCommerce cart item data.
 *
 * @param array $cart_item_data The cart item data.
 * @param int   $product_id     The product ID.
 * @param int   $variation_id   The variation ID.
 * @return array Modified cart item data.
 */
function add_classroom_id_to_cart_item_data($cart_item_data, $product_id) {
    // Handle multiple classroom IDs
    if (isset($_POST['classroom_id']) && !empty($_POST['classroom_id'])) {
        if (is_array($_POST['classroom_id'])) {
            $cart_item_data['classroom_id'] = array_map('intval', $_POST['classroom_id']);
        } else {
            $cart_item_data['classroom_id'] = intval($_POST['classroom_id']);
        }
    }

    // Handle multiple educator IDs
    if (isset($_POST['educator_ids']) && !empty($_POST['educator_ids'])) {
        if (is_array($_POST['educator_ids'])) {
            $cart_item_data['educator_ids'] = array_map('sanitize_text_field', $_POST['educator_ids']);
        } else {
            $cart_item_data['educator_ids'] = sanitize_text_field($_POST['educator_ids']);
        }
    }

    // Handle multiple school IDs
    if (isset($_POST['school_id']) && !empty($_POST['school_id'])) {
        if (is_array($_POST['school_id'])) {
            $cart_item_data['school_id'] = array_map('intval', $_POST['school_id']);
        } else {
            $cart_item_data['school_id'] = intval($_POST['school_id']);
        }
    }

    // Handle multiple classroom names
    if (isset($_POST['classroom_name']) && !empty($_POST['classroom_name'])) {
        if (is_array($_POST['classroom_name'])) {
            $cart_item_data['classroom_name'] = array_map('sanitize_text_field', $_POST['classroom_name']);
        } else {
            $cart_item_data['classroom_name'] = sanitize_text_field($_POST['classroom_name']);
        }
    }

    // Handle multiple classroom programs
    if (isset($_POST['classroom_program']) && !empty($_POST['classroom_program'])) {
        if (is_array($_POST['classroom_program'])) {
            $cart_item_data['classroom_program'] = array_map('sanitize_text_field', $_POST['classroom_program']);
        } else {
            $cart_item_data['classroom_program'] = sanitize_text_field($_POST['classroom_program']);
        }
    }

    // Log all data for debugging
    error_log('Cart Item Data: ' . print_r($cart_item_data, true));

    return $cart_item_data;
}
add_filter('woocommerce_add_cart_item_data', 'add_classroom_id_to_cart_item_data', 10, 2);

/**
 * Prefill classroom_name input in the checkout page.
 *
 * @param string $value The default value.
 * @param string $input The input name.
 * @return string The prefilled value.
 */
function prefill_classroom_name_in_checkout($value, $input) {
    if ($input === 'classroom_name') {
        // Get the cart item data
        $cart = WC()->cart->get_cart();
        foreach ($cart as $cart_item_key => $cart_item) {
            if (isset($cart_item['classroom_name'])) {
                return $cart_item['classroom_name'];
            }
        }
    }
    return $value;
}
add_filter('woocommerce_checkout_get_value', 'prefill_classroom_name_in_checkout', 10, 2);

/**
 * Add classroom ID to WooCommerce order line item meta.
 *
 * @param WC_Order_Item_Product $item           The order item.
 * @param string                $cart_item_key  The cart item key.
 * @param array                 $values         The cart item values.
 * @param WC_Order              $order          The order object.
 */
function add_classroom_id_to_order_line_item($item, $cart_item_key, $values, $order) {
    if (isset($values['classroom_id'])) {
        $classroom_id = $values['classroom_id'];
        $classroom_name = bp_get_group_name(groups_get_group( $classroom_id ));
        $item->add_meta_data('classroom_id', $classroom_id);
        $item->add_meta_data('Classroom', $classroom_name);
    }
}
add_action('woocommerce_checkout_create_order_line_item', 'add_classroom_id_to_order_line_item', 10, 4);

/**
 * Update classroom meta after order completion.
 * Action : seats purchase
 * @param int $order_id The order ID.
 */
function update_classroom_meta_after_order($order_id) {
    $order = wc_get_order($order_id);

    // Ensure order exists and is completed
    if (!$order || 'completed' !== $order->get_status()) {
        return;
    }

    foreach ($order->get_items() as $item) {
        // Get classroom ID and product quantity
        $classroom_id = $item->get_meta('classroom_id', true);
        $product_quantity = $item->get_quantity();

        if (!$classroom_id) {
            continue; // Skip if no classroom ID
        }

        // Get current purchased and global seats
        $current_purchased_seats = (int) groups_get_groupmeta($classroom_id, 'classroom_purchased_seats', true);
        $current_global_seats = (int) groups_get_groupmeta($classroom_id, 'classroom_global_seats', true);

        // Get current number of students
        $student_count = count(get_classroom_students($classroom_id));        

        // Calculate new values
        $new_purchased_seats = $current_purchased_seats + $product_quantity;
        $new_global_seats = $new_purchased_seats + CLASSROOM_BASE_SEATS;
        // Calculate available seats
        $new_available_seats = $new_global_seats - $student_count;

        // Update meta
        groups_update_groupmeta($classroom_id, 'classroom_purchased_seats', $new_purchased_seats);
        groups_update_groupmeta($classroom_id, 'classroom_global_seats', $new_global_seats);
        groups_update_groupmeta($classroom_id, 'classroom_available_seats', $new_available_seats);
        groups_update_groupmeta($classroom_id, 'collection_type', 'school_classroom');
        groups_update_groupmeta($classroom_id, 'was_edited_by_woocommerce_php_283', 'yes');

        // Log updates
        error_log("Classroom ID ($classroom_id): Purchased Seats updated to $new_purchased_seats, Global Seats updated to $new_global_seats.");
    }
}
add_action('woocommerce_order_status_completed', 'update_classroom_meta_after_order');

add_action('woocommerce_product_query', 'hide_seat_product_from_shop');

function hide_seat_product_from_shop($query) {
    if (is_shop() && $query->is_main_query()) {
        $sku_to_hide = 'seat'; // SKU of the product to hide

        // Get the product ID using the SKU
        $product_id = wc_get_product_id_by_sku($sku_to_hide);

        if ($product_id) {
            $query->set('post__not_in', array($product_id));
        }
    }
}

/**
 * Add classroom data to WooCommerce order line item meta.
 *
 * @param WC_Order_Item_Product $item          The order item.
 * @param string               $cart_item_key The cart item key.
 * @param array                $values        The cart item values.
 * @param WC_Order             $order         The order object.
 */
function add_classroom_data_to_order_line_item($item, $cart_item_key, $values, $order) {
    // Add school ID
    if (isset($values['school_id'])) {
        $item->add_meta_data('school_id', $values['school_id']);
    }
    
    // Add classroom name
    if (isset($values['classroom_name'])) {
        $item->add_meta_data('classroom_name', $values['classroom_name']);
    }
    
    // Add classroom program
    if (isset($values['classroom_program'])) {
        $item->add_meta_data('classroom_program', $values['classroom_program']);
    }
    
    // Add educator IDs
    if (isset($values['educator_ids'])) {
        $item->add_meta_data('educator_ids', $values['educator_ids']);
    }
    
    // Log the data being saved
    error_log('Order Line Item Meta Data:');
    error_log('School ID: ' . (isset($values['school_id']) ? $values['school_id'] : 'not set'));
    error_log('Classroom Name: ' . (isset($values['classroom_name']) ? $values['classroom_name'] : 'not set'));
    error_log('Classroom Program: ' . (isset($values['classroom_program']) ? $values['classroom_program'] : 'not set'));
    error_log('Educator IDs: ' . (isset($values['educator_ids']) ? $values['educator_ids'] : 'not set'));
}
add_action('woocommerce_checkout_create_order_line_item', 'add_classroom_data_to_order_line_item', 10, 4);

add_action('woocommerce_order_status_completed', 'purchase_classroom_from_order1', 10, 1);

function purchase_classroom_from_order2($order_id) {
    global $wpdb;

    if (!$order_id) {
        return new WP_Error('invalid_order', __('Invalid Order ID', 'bzw-theme'));
    }

    $order = wc_get_order($order_id);
    if (!$order || 'completed' !== $order->get_status()) {
        return new WP_Error('invalid_order_status', __('Order is not completed', 'bzw-theme'));
    }

    $items = $order->get_items();
    $item = reset($items);
    
    if ($item) {
        $school_id = $item->get_meta('school_id');
        $classroom_name = $item->get_meta('classroom_name');
        $classroom_program = $item->get_meta('classroom_program');
        $educator_ids = $item->get_meta('educator_ids');
        
        error_log('From order line item meta:');
        error_log('$school_id from item : ' . $school_id);
        error_log('$classroom_name from item  : ' . $classroom_name);
        error_log('$classroom_program from item  : ' . $classroom_program);
        error_log('$educator_ids from item  : ' . $educator_ids);

        // Get product SKU for the classroom slug
        $product = $item->get_product();
        $product_sku = $product ? $product->get_sku() : '';

        if (empty($classroom_name) || empty($school_id)) {
            return new WP_Error('missing_data', __('Classroom name or school ID is missing', 'bzw-theme'));
        }

        // Create classroom slug
        $classroom_slug = sanitize_title_with_dashes($classroom_name . '-' . $product_sku);
        
        // Create the classroom group
        $classroom_id = groups_create_group([
            'name' => $classroom_name,
            'slug' => groups_check_slug($classroom_slug),
            'status' => 'hidden',
            'parent_id' => $school_id,
        ]);

        if (!empty($classroom_id)) {
            // Set the group type (program)
            if (!empty($classroom_program)) {
                $group_type_args = array(
                    'meta_query' => array(
                        array(
                            'key' => '_bp_group_type_key',
                            'value' => $classroom_program,
                        ),
                    ),
                    'post_type' => 'bp-group-type',
                    'post_status' => 'publish',
                    'posts_per_page' => -1,
                );

                $group_type_post = get_posts($group_type_args);

                if (!empty($group_type_post)) {
                    $group_type_post_id = $group_type_post[0]->ID;
                    $group_type_slug = get_post_meta($group_type_post_id, '_bp_group_type_key', true);
                    wp_set_post_terms($classroom_id, $group_type_slug, 'bp_group_type', false);
                }
            }

            // Set basic classroom metadata
            groups_update_groupmeta($classroom_id, 'invite_status', 'admins');
            groups_update_groupmeta($classroom_id, 'school_year', get_option('school_year'));

            // Set up seats
            $purchased_seats = 0;
            $global_seats = CLASSROOM_BASE_SEATS + $purchased_seats;
            $student_count = count(get_classroom_students($classroom_id));
            $available_seats = $global_seats - $student_count;
            
            groups_update_groupmeta($classroom_id, 'classroom_global_seats', $global_seats);
            groups_update_groupmeta($classroom_id, 'classroom_available_seats', $available_seats);
            groups_update_groupmeta($classroom_id, 'classroom_purchased_seats', $purchased_seats);
            groups_update_groupmeta($classroom_id, 'collection_type', 'school_classroom');
        groups_update_groupmeta($classroom_id, 'was_edited_by_woocommerce_php_430', 'yes');

            // Enroll educators if educator_ids is provided
            if (!empty($educator_ids)) {
                $educator_ids_array = explode(',', $educator_ids);
                
                foreach ($educator_ids_array as $educator_id) {
                    $educator_id = intval(trim($educator_id));

                    error_log('$educator_id : ' . $educator_id);
                    
                    // Add educator to classroom
                    if (groups_join_group($classroom_id, $educator_id)) {
                        groups_promote_member($educator_id, $classroom_id, 'admin');
                    } else {
                        error_log("Failed to add educator ID {$educator_id} to classroom ID {$classroom_id}");
                    }
                    
                    // Add educator to school
                    if (groups_join_group($school_id, $educator_id)) {
                        groups_promote_member($educator_id, $school_id, 'admin');
                    } else {
                        error_log("Failed to add educator ID {$educator_id} to school ID {$school_id}");
                    }
                }
            }

            error_log("Classroom '{$classroom_name}' created successfully with ID: {$classroom_id}");
            return ['classroom_id' => $classroom_id];
        }

        return new WP_Error('failed_to_create_classroom', __('Failed to create the classroom group', 'bzw-theme'));
    }

    return new WP_Error('no_items', __('No items found in order', 'bzw-theme'));
}

/**
 * Handle creating a school with a classroom or a standalone classroom based on access type.
 * Triggered upon WooCommerce order completion.
 * 
 * @param int $order_id The WooCommerce order ID.
 * @return array|WP_Error Array with created IDs or an error message.
 */
function purchase_classroom_from_order1($order_id) {
    global $wpdb;

    if (!$order_id) {
        return new WP_Error('invalid_order', __('Invalid Order ID', 'bzw-theme'));
    }

    $order = wc_get_order($order_id);
    if (!$order || 'completed' !== $order->get_status()) {
        return new WP_Error('invalid_order_status', __('Order is not completed', 'bzw-theme'));
    }

    $items = $order->get_items();
    $item = reset($items);
    
    if ($item) {
        $school_id = $item->get_meta('school_id');
        $classroom_name = $item->get_meta('classroom_name');
        $classroom_program = $item->get_meta('classroom_program');
        $educator_ids = $item->get_meta('educator_ids');
        $this_year = get_option('school_year');
        
        error_log('From order line item meta:');
        error_log('$school_id from item : ' . $school_id);
        error_log('$classroom_name from item  : ' . $classroom_name);
        error_log('$classroom_program from item  : ' . $classroom_program);
        error_log('$educator_ids from item  : ' . $educator_ids);

        if (!$school_id || !is_school($school_id)) {
            error_log('empty school');
            return new WP_Error('invalid_school', __('Invalid school associated with classroom', 'bzw-theme'));
        }

        $classroom_slug = sanitize_title_with_dashes($classroom_name . '-' . $classroom_program);
        $classroom_id = groups_create_group([
            'name' => $classroom_name,
            'slug' => groups_check_slug($classroom_slug),
            'status' => 'hidden',
            'parent_id' => $school_id,
        ]);

        if (!empty($classroom_id)) {
            $args = array(
                'meta_query' => array(
                    array(
                        'key' => '_sync_group_id',
                        'value' => $classroom_id,
                    )
                ),
                'post_type' => 'groups',
                'post_status' => 'publish',
                'posts_per_page' => -1,
            );
            $bp_group_id = get_posts($args);

            if (!empty($bp_group_id)) {
                $ld_group_id = $bp_group_id[0]->ID;

                // Modify the post's "guid" to match $classroom_slug
                $classroom_link = bp_get_groups_directory_permalink() . $classroom_slug . '/';              

                // Insert program (group type)
                if (!empty($classroom_program)) {
                    $group_type_args = array(
                        'meta_query' => array(
                            array(
                                'key' => '_bp_group_type_key',
                                'value' => $classroom_program,
                            ),
                        ),
                        'post_type' => 'bp-group-type',
                        'post_status' => 'publish',
                        'posts_per_page' => -1,
                    );

                    $group_type_post = get_posts($group_type_args);

                    if (!empty($group_type_post)) {
                        $group_type_post_id = $group_type_post[0]->ID;
                        $group_type_slug = get_post_meta($group_type_post_id, '_bp_group_type_key', true);
                        wp_set_post_terms($classroom_id, $group_type_slug, 'bp_group_type', false);
                    }
                }

                // Insert school (group parent) 
                if (!empty($school_id)) {
                    $update_school = $wpdb->update(
                        $wpdb->prefix . 'bp_groups',
                        array('parent_id' => $school_id),
                        array('id' => $classroom_id)
                    );

                    if (false === $update_school) {
                        // Handle update error
                        error_log("Failed to update parent_id for group ID {$classroom_id}");

                        wp_send_json_error('Failed to update School for Classrrom ID' . $classroom_id);
                        return;
                    }
                }

                //update_post_meta($ld_group_id, 'icl_post_language', $school_lang);
                
                $courses = get_courses_from_program($classroom_program);

                foreach ($courses as $course) {
                    update_post_meta($course, 'learndash_group_enrolled_' . $ld_group_id, time());
                }

                // Update LearnDash group post
                wp_update_post(array(
                    'ID' => $ld_group_id,
                    'guid' => $classroom_link,
                    'post_name' => $classroom_slug,
                ));

                # Generate the classroom code
                //$classroom_code = $school_trigram . $ld_group_id . $classroom_slug;

                $base_code = $school_trigram . $ld_group_id . $classroom_slug;
                $classroom_code = substr(md5($base_code), 0, 10);

                # Update classroom details
                groups_update_groupmeta($classroom_id, 'invite_status', 'admins');
                groups_update_groupmeta($classroom_id, 'school_name', $school_name);
                groups_update_groupmeta($classroom_id, 'school_year', $this_year);
                //groups_update_groupmeta($classroom_id, 'classroom_year', $classroom_year);
                //groups_update_groupmeta($classroom_id, 'classroom_grade', $classroom_grade);
                groups_update_groupmeta($classroom_id, 'classroom_code', $classroom_code);
                groups_update_groupmeta($classroom_id, 'collection_type', 'school_classroom');
                groups_update_groupmeta($classroom_id, 'school_type', 'school_classroom');
        groups_update_groupmeta($classroom_id, 'was_edited_by_woocommerce_php_605', 'yes');


                //seats
                $purchased_seats = 0;
                $global_seats = CLASSROOM_BASE_SEATS + $purchased_seats;
                $student_count = count(get_classroom_students($classroom_id));
                $available_seats = $global_seats - $student_count;
                
                groups_update_groupmeta($classroom_id, 'classroom_global_seats', $global_seats);
                groups_update_groupmeta($classroom_id, 'classroom_available_seats', $available_seats);
                groups_update_groupmeta($classroom_id, 'classroom_purchased_seats', $purchased_seats);
                groups_update_groupmeta($classroom_id, 'collection_type', 'school_classroom');
        groups_update_groupmeta($classroom_id, 'was_edited_by_woocommerce_php_618', 'yes');
                
                # Enroll educators only if there are
                // Enroll educators if educator_ids is provided
                if (!empty($educator_ids)) {
                    $educator_ids_array = explode(',', $educator_ids);
                    
                    foreach ($educator_ids_array as $educator_id) {
                        $educator_id = intval(trim($educator_id));
 
                        // Add the user to the classroom group
                        $classroom_result = groups_join_group($classroom_id, $educator_id);

                        // Check if the user was added successfully
                        if ($classroom_result) {
                            // Promote the user to group admin
                            $classroom_educator    = new BP_Groups_Member( $educator_id, $classroom_id);
                            $classroom_educator->promote( 'admin' );
                        } else {
                            return new WP_Error('failed_to_add_educator_to_classroom', __('Failed to add Educator', 'bzw-theme'));
                        }

                        // Add the user to the classroom group
                        $school_result = groups_join_group($school_id, $educator_id);                   
                    }
                }

            }

        } else {
            //wp_send_json_error('Failed to create the classroom group.');
            return new WP_Error('failed_to_create_classroom', __('Failed to create the classroom group', 'bzw-theme'));
        }

        error_log("Classroom '{$classroom_name}' created successfully for SKU: {$product_sku} and Order ID: {$order_id}");

        return [
            'classroom_id' => $classroom_id,
        ];

        return new WP_Error('failed_to_create_classroom', __('Failed to create the classroom group', 'bzw-theme'));
    }

    return new WP_Error('no_items', __('No items found in order', 'bzw-theme'));
}

/**
 * Add classroom data for each 'bizworld-plus' product in cart as classroom_name order meta.
 */
add_action('woocommerce_checkout_create_order', function($order, $data) {
    $cart = WC()->cart->get_cart();
    $classroom_names = array();
    foreach ($cart as $cart_item) {
        if (isset($cart_item['data']) && $cart_item['data'] instanceof WC_Product) {
            $sku = $cart_item['data']->get_sku();
            // if ($sku === 'bizworld-plus') {
                if (isset($cart_item['classroom_name'])) {
                    $classroom_names[] = $cart_item['classroom_name'];
                // }
            }
        }
    }
    if (!empty($classroom_names)) {
        update_post_meta($order->get_id(), 'classroom_name', $classroom_names);
    }
}, 10, 2);

/**
 * Fix: Store classroom_name per line item, not as a single array in order meta.
 */
add_action('woocommerce_checkout_create_order_line_item', function($item, $cart_item_key, $values, $order) {
    if (isset($values['classroom_name'])) {
        $item->add_meta_data('classroom_name', $values['classroom_name']);
    }
}, 9, 4);

// --- BEGIN: Map classroom names to cart items in order ---
add_filter('woocommerce_add_cart_item_data', function($cart_item_data, $product_id, $variation_id) {
    $log_dir = __DIR__ . '/checkout.logs';
    $log_file = $log_dir . '/checkout.log';
    if (!file_exists($log_dir)) {
        mkdir($log_dir, 0777, true);
    }
    static $classroom_index = 0;
    $log_entries = [];
    // Handle classroom names from POST
    $classroom_names = [];
    if (!is_admin() && isset($_POST['classrooms']) && is_array($_POST['classrooms'])) {
        foreach ($_POST['classrooms'] as $classroom) {
            if (isset($classroom['name']) && !empty($classroom['name'])) {
                $classroom_names[] = sanitize_text_field($classroom['name']);
            }
        }
    }
    // Handle school_id mapping
    $school_ids = [];
    if (isset($_POST['school_id'])) {
        if (is_array($_POST['school_id'])) {
            foreach ($_POST['school_id'] as $sid) {
                if (!empty($sid)) $school_ids[] = intval($sid);
            }
        } else {
            $school_ids[] = intval($_POST['school_id']);
        }
    }
    // Assign classroom_name and school_id by index if available
    if (isset($classroom_names[$classroom_index])) {
        $cart_item_data['classroom_name'] = $classroom_names[$classroom_index];
        $log_entries[] = "[cart_item_data] Assigned classroom_name '{$classroom_names[$classroom_index]}' to cart item index $classroom_index";
    }
    if (!empty($school_ids)) {
        $school_id_to_assign = isset($school_ids[$classroom_index]) ? $school_ids[$classroom_index] : $school_ids[0];
        $cart_item_data['school_id'] = $school_id_to_assign;
        $log_entries[] = "[cart_item_data] Assigned school_id '$school_id_to_assign' to cart item index $classroom_index";
    }
    if (!empty($log_entries)) {
        file_put_contents($log_file, implode("\n", $log_entries) . "\n", FILE_APPEND);
    }
    return $cart_item_data;
}, 10, 3);

add_action('woocommerce_cart_loaded_from_session', function($cart) {
    $log_dir = __DIR__ . '/checkout.logs';
    $log_file = $log_dir . '/checkout.log';
    if (!file_exists($log_dir)) {
        mkdir($log_dir, 0777, true);
    }
    $log_entries = [];
    $classroom_names = WC()->session->get('bzw_classroom_names');
    $log_entries[] = '[cart_loaded_from_session] classroom_names from session: ' . print_r($classroom_names, true);
    if (is_array($classroom_names) && count($classroom_names) > 0) {
        $i = 0;
        foreach ($cart->get_cart() as $cart_item_key => &$cart_item) {
            if (isset($classroom_names[$i])) {
                $cart_item['classroom_name'] = $classroom_names[$i];
                $log_entries[] = "[cart_loaded_from_session] Assigned classroom_name '{$classroom_names[$i]}' to cart_item_key $cart_item_key";
            }
            $i++;
        }
    }
    if (!empty($log_entries)) {
        file_put_contents($log_file, implode("\n", $log_entries) . "\n", FILE_APPEND);
    }
});

add_action('woocommerce_checkout_create_order_line_item', function($item, $cart_item_key, $values, $order) {
    $log_dir = __DIR__ . '/checkout.logs';
    $log_file = $log_dir . '/checkout.log';
    if (!file_exists($log_dir)) {
        mkdir($log_dir, 0777, true);
    }
    $log_entries = [];
    if (isset($values['classroom_name'])) {
        $item->add_meta_data('classroom_name', $values['classroom_name']);
        $log_entries[] = "[checkout_create_order_line_item] Added classroom_name '{$values['classroom_name']}' to order line item for cart_item_key $cart_item_key";
    } else {
        $log_entries[] = "[checkout_create_order_line_item] No classroom_name found for cart_item_key $cart_item_key";
    }
    if (!empty($log_entries)) {
        file_put_contents($log_file, implode("\n", $log_entries) . "\n", FILE_APPEND);
    }
}, 20, 4);
// --- END: Map classroom names to cart items in order ---

add_action('woocommerce_order_status_completed', 'purchase_classrooms_from_order_multi', 10, 1);

// --- Helper: Create classroom for school_access ---
function create_classroom_for_school_access($item, &$log_entries, $first_school_name, $first_school_trigram, $first_this_year) {
    global $wpdb;
    $classroom_name = $item->get_meta('classroom_name');
    $school_id = $item->get_meta('school_id');
    $classroom_program = $item->get_meta('classroom_program');
    $educator_ids = $item->get_meta('educator_ids');
    $product = $item->get_product();
    $product_sku = $product ? $product->get_sku() : '';
    if (!$school_id) {
        $log_entries[] = "[create_classroom_for_school_access] ERROR: Missing school_id.";
        return;
    }
    $parent_id = $school_id;
    $school_name = $first_school_name ?: groups_get_groupmeta($school_id, 'school_name');
    $school_trigram = $first_school_trigram ?: groups_get_groupmeta($school_id, 'school_trigram');
    $classroom_slug = sanitize_title_with_dashes($classroom_name . '-' . $classroom_program);
    $classroom_id = groups_create_group([
        'name' => $classroom_name,
        'slug' => groups_check_slug($classroom_slug),
        'status' => 'hidden',
        'parent_id' => $parent_id,
    ]);
    if ($classroom_id) {
        if (!empty($product_sku)) {
            $group_type_slug = sanitize_title($product_sku);
            wp_set_post_terms($classroom_id, $group_type_slug, 'bp_group_type', false);
            $log_entries[] = "[create_classroom_for_school_access] Set group type for classroom $classroom_id to '$group_type_slug' (product SKU).";
        }
        groups_update_groupmeta($classroom_id, 'invite_status', 'admins');
        groups_update_groupmeta($classroom_id, 'school_name', $school_name);
        groups_update_groupmeta($classroom_id, 'school_trigram', $school_trigram);
        groups_update_groupmeta($classroom_id, 'school_year', $first_this_year);
        groups_update_groupmeta($classroom_id, 'collection_type', 'school_classroom');
        groups_update_groupmeta($classroom_id, 'school_type', 'school_classroom');
        $purchased_seats = 0;
        $global_seats = CLASSROOM_BASE_SEATS + $purchased_seats;
        $student_count = count(get_classroom_students($classroom_id));
        $available_seats = $global_seats - $student_count;
        groups_update_groupmeta($classroom_id, 'classroom_global_seats', $global_seats);
        groups_update_groupmeta($classroom_id, 'classroom_available_seats', $available_seats);
        groups_update_groupmeta($classroom_id, 'classroom_purchased_seats', $purchased_seats);
        $base_code = $school_trigram . $classroom_id . sanitize_title_with_dashes($classroom_name);
        $classroom_code = substr(md5($base_code), 0, 10);
        groups_update_groupmeta($classroom_id, 'classroom_code', $classroom_code);
        groups_update_groupmeta($classroom_id, 'was_edited_by_woocommerce_php_multi', 'yes');
        $log_entries[] = "[create_classroom_for_school_access] Created classroom group $classroom_id for $classroom_name under school $parent_id with meta.";
        if (!empty($educator_ids)) {
            $educator_ids_array = is_array($educator_ids) ? $educator_ids : explode(',', $educator_ids);
            foreach ($educator_ids_array as $educator_id) {
                $educator_id = intval(trim($educator_id));
                if ($educator_id) {
                    $joined = groups_join_group($classroom_id, $educator_id);
                    $promoted = groups_promote_member($educator_id, $classroom_id, 'admin');
                    $log_entries[] = "[create_classroom_for_school_access] Added educator $educator_id to classroom $classroom_id: joined=$joined, promoted=$promoted.";
                    $joined_school = groups_join_group($parent_id, $educator_id);
                    $promoted_school = groups_promote_member($educator_id, $parent_id, 'admin');
                    $log_entries[] = "[create_classroom_for_school_access] Added educator $educator_id to school $parent_id: joined=$joined_school, promoted=$promoted_school.";
                }
            }
        }
    } else {
        $log_entries[] = "[create_classroom_for_school_access] ERROR: Failed to create classroom group for $classroom_name under school $parent_id.";
    }
}

// --- Helper: Create classroom for classroom_access ---
function create_classroom_for_classroom_access($item, &$log_entries, $first_this_year) {
    global $wpdb;
    $classroom_name = $item->get_meta('classroom_name');
    $classroom_program = $item->get_meta('classroom_program');
    $educator_ids = $item->get_meta('educator_ids');
    $product = $item->get_product();
    $product_sku = $product ? $product->get_sku() : '';
    if (empty($product_sku)) {
        $log_entries[] = "[create_classroom_for_classroom_access] ERROR: Missing product_sku.";
        return;
    }
    $program_slug = sanitize_title($product_sku);
    $parent_id = $wpdb->get_var($wpdb->prepare(
        "SELECT id FROM {$wpdb->prefix}bp_groups WHERE slug = %s",
        $program_slug
    ));
    if (!$parent_id) {
        $log_entries[] = "[create_classroom_for_classroom_access] ERROR: Could not find program group for slug '$program_slug'.";
        return;
    }
    $classroom_slug = sanitize_title_with_dashes($classroom_name . '-' . $classroom_program);
    $classroom_id = groups_create_group([
        'name' => $classroom_name,
        'slug' => groups_check_slug($classroom_slug),
        'status' => 'hidden',
        'parent_id' => $parent_id,
    ]);
    if ($classroom_id) {
        if (!empty($product_sku)) {
            $group_type_slug = sanitize_title($product_sku);
            wp_set_post_terms($classroom_id, $group_type_slug, 'bp_group_type', false);
            $log_entries[] = "[create_classroom_for_classroom_access] Set group type for classroom $classroom_id to '$group_type_slug' (product SKU).";
        }
        groups_update_groupmeta($classroom_id, 'invite_status', 'admins');
        groups_update_groupmeta($classroom_id, 'school_year', $first_this_year);
        groups_update_groupmeta($classroom_id, 'collection_type', 'school_classroom');
        groups_update_groupmeta($classroom_id, 'school_type', 'school_classroom');
        $purchased_seats = 0;
        $global_seats = CLASSROOM_BASE_SEATS + $purchased_seats;
        $student_count = count(get_classroom_students($classroom_id));
        $available_seats = $global_seats - $student_count;
        groups_update_groupmeta($classroom_id, 'classroom_global_seats', $global_seats);
        groups_update_groupmeta($classroom_id, 'classroom_available_seats', $available_seats);
        groups_update_groupmeta($classroom_id, 'classroom_purchased_seats', $purchased_seats);
        $base_code = $classroom_id . sanitize_title_with_dashes($classroom_name);
        $classroom_code = substr(md5($base_code), 0, 10);
        groups_update_groupmeta($classroom_id, 'classroom_code', $classroom_code);
        groups_update_groupmeta($classroom_id, 'was_edited_by_woocommerce_php_multi', 'yes');
        $log_entries[] = "[create_classroom_for_classroom_access] Created classroom group $classroom_id for $classroom_name under program $parent_id with meta.";
        if (!empty($educator_ids)) {
            $educator_ids_array = is_array($educator_ids) ? $educator_ids : explode(',', $educator_ids);
            foreach ($educator_ids_array as $educator_id) {
                $educator_id = intval(trim($educator_id));
                if ($educator_id) {
                    $joined = groups_join_group($classroom_id, $educator_id);
                    $promoted = groups_promote_member($educator_id, $classroom_id, 'admin');
                    $log_entries[] = "[create_classroom_for_classroom_access] Added educator $educator_id to classroom $classroom_id: joined=$joined, promoted=$promoted.";
                }
            }
        }
    } else {
        $log_entries[] = "[create_classroom_for_classroom_access] ERROR: Failed to create classroom group for $classroom_name under program $parent_id.";
    }
}

// --- Refactored purchase_classrooms_from_order_multi ---
add_action('woocommerce_order_status_completed', 'purchase_classrooms_from_order_multi', 10, 1);

function purchase_classrooms_from_order_multi($order_id) {
    global $wpdb;
    $log_dir = __DIR__ . '/checkout.logs';
    $log_file = $log_dir . '/checkout.log';
    if (!file_exists($log_dir)) {
        mkdir($log_dir, 0777, true);
    }
    $log_entries = [];
    $log_entries[] = "[purchase_classrooms_from_order_multi] START for order $order_id";
    $order = wc_get_order($order_id);
    if (!$order) {
        $log_entries[] = "[purchase_classrooms_from_order_multi] ERROR: Order $order_id not found.";
        file_put_contents($log_file, implode("\n", $log_entries) . "\n", FILE_APPEND);
        return;
    }
    if ('completed' !== $order->get_status()) {
        $log_entries[] = "[purchase_classrooms_from_order_multi] ERROR: Order $order_id not completed. Status: " . $order->get_status();
        file_put_contents($log_file, implode("\n", $log_entries) . "\n", FILE_APPEND);
        return;
    }
    $user_id = $order->get_user_id();
    $user = $user_id ? get_userdata($user_id) : null;
    $log_entries[] = "[purchase_classrooms_from_order_multi] Processing order $order_id for user: " . ($user ? $user->user_login : 'guest');
    $log_entries[] = 'Cart items:';
    $item_count = 0;
    // --- Save first valid meta for all classrooms ---
    $first_school_name = null;
    $first_school_trigram = null;
    $first_this_year = get_option('school_year');
    foreach ($order->get_items() as $item_id => $item) {
        if (!$first_school_name && $item->get_meta('school_name')) {
            $first_school_name = $item->get_meta('school_name');
        }
        if (!$first_school_trigram && $item->get_meta('school_trigram')) {
            $first_school_trigram = $item->get_meta('school_trigram');
        }
    }
    foreach ($order->get_items() as $item_id => $item) {
        $item_count++;
        $access_type = $item->get_meta('access_type', true);
        $log_entries[] = "[purchase_classrooms_from_order_multi] access_type for item $item_id: $access_type";
        if ($access_type === 'school_access') {
            create_classroom_for_school_access($item, $log_entries, $first_school_name, $first_school_trigram, $first_this_year);
        } elseif ($access_type === 'classroom_access') {
            create_classroom_for_classroom_access($item, $log_entries, $first_this_year);
        } else {
            $log_entries[] = "[purchase_classrooms_from_order_multi] ERROR: Unknown access_type '$access_type' for item $item_id.";
        }
    }
    if ($item_count === 0) {
        $log_entries[] = "[purchase_classrooms_from_order_multi] WARNING: No items found in order $order_id.";
    }
    $log_entries[] = "[purchase_classrooms_from_order_multi] END for order $order_id";
    file_put_contents($log_file, implode("\n", $log_entries) . "\n", FILE_APPEND);
}
// --- END: Robust classroom name assignment to order line items ---

// --- BEGIN: Ensure all classrooms get the same school meta ---
add_action('woocommerce_checkout_create_order_line_item', function($item, $cart_item_key, $values, $order) {
    $log_dir = __DIR__ . '/checkout.logs';
    $log_file = $log_dir . '/checkout.log';
    if (!file_exists($log_dir)) {
        mkdir($log_dir, 0777, true);
    }
    static $first_school_id = null;
    static $first_school_name = null;
    static $first_school_trigram = null;
    static $first_classroom_program = null;
    $log_entries = [];
    // Capture from first item with school_id, school_name, etc.
    if (isset($values['school_id']) && !empty($values['school_id'])) {
        $first_school_id = $values['school_id'];
        $log_entries[] = "[sync_school_meta] Set first_school_id: $first_school_id for cart_item_key $cart_item_key";
    }
    if (isset($values['school_name']) && !empty($values['school_name'])) {
        $first_school_name = $values['school_name'];
        $log_entries[] = "[sync_school_meta] Set first_school_name: $first_school_name for cart_item_key $cart_item_key";
    }
    if (isset($values['school_trigram']) && !empty($values['school_trigram'])) {
        $first_school_trigram = $values['school_trigram'];
        $log_entries[] = "[sync_school_meta] Set first_school_trigram: $first_school_trigram for cart_item_key $cart_item_key";
    }
    if (isset($values['classroom_program']) && !empty($values['classroom_program'])) {
        $first_classroom_program = $values['classroom_program'];
        $log_entries[] = "[sync_school_meta] Set first_classroom_program: $first_classroom_program for cart_item_key $cart_item_key";
    }
    // Assign to items missing these values
    if (!isset($values['school_id']) && $first_school_id) {
        $item->add_meta_data('school_id', $first_school_id);
        $log_entries[] = "[sync_school_meta] Assigned school_id $first_school_id to cart_item_key $cart_item_key";
    }
    if (!isset($values['school_name']) && $first_school_name) {
        $item->add_meta_data('school_name', $first_school_name);
        $log_entries[] = "[sync_school_meta] Assigned school_name $first_school_name to cart_item_key $cart_item_key";
    }
    if (!isset($values['school_trigram']) && $first_school_trigram) {
        $item->add_meta_data('school_trigram', $first_school_trigram);
        $log_entries[] = "[sync_school_meta] Assigned school_trigram $first_school_trigram to cart_item_key $cart_item_key";
    }
    if (!isset($values['classroom_program']) && $first_classroom_program) {
        $item->add_meta_data('classroom_program', $first_classroom_program);
        $log_entries[] = "[sync_school_meta] Assigned classroom_program $first_classroom_program to cart_item_key $cart_item_key";
    }
    if (!empty($log_entries)) {
        file_put_contents($log_file, implode("\n", $log_entries) . "\n", FILE_APPEND);
    }
}, 35, 4);
// --- END: Ensure all classrooms get the same school meta ---