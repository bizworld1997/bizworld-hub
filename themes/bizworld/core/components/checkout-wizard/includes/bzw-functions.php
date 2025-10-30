<?php
/**
 * BizWorld Helper Functions
 * 
 * Functions to help with common tasks in the BizWorld theme
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Wrapper for logging messages
 * 
 * @param string|array $message The message to log
 * @param string $level Log level (INFO, DEBUG, ERROR, etc.)
 * @param string $file The log file name
 */
function bzw_log($message, $level = 'INFO', $file = 'checkout-wizard.log') {
    BZW_Commons::log_message($message, $level, $file);
}

/**
 * Get program title by program ID/SKU
 * 
 * @param string $program_id The program ID/SKU to look up
 * @return string|false The program title or false if not found
 */
function bzw_get_program_title($program_id) {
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
 * Get all available programs for selection
 * 
 * @return array Array of available programs with name and SKU
 */
function bzw_get_available_programs() {
    $programs = array();
    
    // Define program SKUs
    $program_skus = array('id8', 'bizworld-plus', 'bizworldpro', 'impact-challenge');
    
    // Get products by SKU
    foreach ($program_skus as $sku) {
        $product_id = wc_get_product_id_by_sku($sku);
        if ($product_id) {
            $product = wc_get_product($product_id);
            if ($product) {
                $programs[] = array(
                    'id' => $product_id,
                    'sku' => $sku,
                    'name' => $product->get_name(),
                    'price' => $product->get_price()
                );
            }
        }
    }
    
    return $programs;
}

/**
 * Check if a user has existing classrooms for a specific program
 * 
 * @param int $user_id The user ID to check
 * @param string $program_sku The program SKU to check for
 * @return bool True if user has classrooms for this program
 */
function bzw_user_has_program_classrooms($user_id, $program_sku) {
    global $wpdb;
    
    if (!function_exists('groups_get_groups')) {
        return false;
    }
    
    // Get user access type
    $access_type = get_user_meta($user_id, 'access_type', true);

    // For school_access, check classrooms where group_type == program_sku
    if ($access_type === 'school_access') {
        $user_classrooms = groups_get_groups(array(
            'user_id' => $user_id,
            'group_type' => $program_sku,
            'per_page' => 1,
            'show_hidden' => true
        ));
        return !empty($user_classrooms['groups']);
    }

    // For classroom_access, check classrooms where parent_id == program group
    // Get program group ID by SKU
    $program_groups = $wpdb->get_results($wpdb->prepare(
        "SELECT g.id FROM {$wpdb->prefix}bp_groups g 
         INNER JOIN {$wpdb->prefix}bp_groups_groupmeta gm ON g.id = gm.group_id 
         WHERE gm.meta_key = 'collection_type' AND gm.meta_value = 'program'
         AND g.slug = %s",
        $program_sku
    ));
    if (empty($program_groups)) {
        return false;
    }
    $program_group_id = $program_groups[0]->id;
    $user_classrooms = groups_get_groups(array(
        'user_id' => $user_id,
        'parent_id' => $program_group_id,
        'per_page' => 1,
        'show_hidden' => true
    ));
    return !empty($user_classrooms['groups']);
}

/**
 * Check if the checkout is being processed from the multi-step wizard
 * 
 * @return bool True if checkout is from wizard, false otherwise
 */
function bzw_is_wizard_checkout() {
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
 * Get full state name from state abbreviation
 * 
 * @param string $state_abbr The state abbreviation
 * @return string The full state name or the abbreviation if not found
 */
function bzw_get_full_state_name($state_abbr) {
    $states = array(
        'AL' => 'Alabama',
        'AK' => 'Alaska',
        'AZ' => 'Arizona',
        'AR' => 'Arkansas',
        'CA' => 'California',
        'CO' => 'Colorado',
        'CT' => 'Connecticut',
        'DE' => 'Delaware',
        'DC' => 'District of Columbia',
        'FL' => 'Florida',
        'GA' => 'Georgia',
        'HI' => 'Hawaii',
        'ID' => 'Idaho',
        'IL' => 'Illinois',
        'IN' => 'Indiana',
        'IA' => 'Iowa',
        'KS' => 'Kansas',
        'KY' => 'Kentucky',
        'LA' => 'Louisiana',
        'ME' => 'Maine',
        'MD' => 'Maryland',
        'MA' => 'Massachusetts',
        'MI' => 'Michigan',
        'MN' => 'Minnesota',
        'MS' => 'Mississippi',
        'MO' => 'Missouri',
        'MT' => 'Montana',
        'NE' => 'Nebraska',
        'NV' => 'Nevada',
        'NH' => 'New Hampshire',
        'NJ' => 'New Jersey',
        'NM' => 'New Mexico',
        'NY' => 'New York',
        'NC' => 'North Carolina',
        'ND' => 'North Dakota',
        'OH' => 'Ohio',
        'OK' => 'Oklahoma',
        'OR' => 'Oregon',
        'PA' => 'Pennsylvania',
        'RI' => 'Rhode Island',
        'SC' => 'South Carolina',
        'SD' => 'South Dakota',
        'TN' => 'Tennessee',
        'TX' => 'Texas',
        'UT' => 'Utah',
        'VT' => 'Vermont',
        'VA' => 'Virginia',
        'WA' => 'Washington',
        'WV' => 'West Virginia',
        'WI' => 'Wisconsin',
        'WY' => 'Wyoming',
    );
    
    // If state code exists in our array, return the full name, otherwise return the code
    return isset($states[strtoupper($state_abbr)]) ? $states[strtoupper($state_abbr)] : $state_abbr;
}
