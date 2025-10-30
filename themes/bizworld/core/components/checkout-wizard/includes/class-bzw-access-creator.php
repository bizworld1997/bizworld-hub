<?php
/**
 * Access Creator Class
 * 
 * Main class for access creation from WooCommerce orders.
 * Creates schools and classrooms based on order data.
 * 
 * @package BizWorld
 * @subpackage Checkout_Wizard
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Main class for handling access creation from WooCommerce orders
 * 
 * @since 1.0.0
 */
class BZW_Access_Creator {
    /**
     * Log message to a file in the project folder
     */
    private function log_message($message, $context = '') {
        $log_file = __DIR__ . '/../checkout-debug.log';
        $date = date('Y-m-d H:i:s');
        
        // Skip logging large objects like orders, user objects, etc.
        if ((is_array($message) || is_object($message)) && (
            strpos($context, 'CONSTRUCT') !== false || 
            strpos($message, 'WP_User') !== false ||
            strpos($message, 'Order') !== false ||
            strpos($message, 'WC_Order') !== false ||
            strpos($message, 'WC_Data_Store') !== false
        )) {
            $message = "[Large object logging skipped]";
        }
        
        // If message is an array or object, compact it for better readability
        if (is_array($message) || is_object($message)) {
            $message_str = print_r($message, true);
            // If message is over 500 chars, truncate it
            if (strlen($message_str) > 500) {
                $message = "[Object/Array truncated]: " . substr($message_str, 0, 500) . "...";
            } else {
                $message = $message_str;
            }
        }
        
        $entry = "[$date]" . ($context ? " [$context]" : "") . " " . $message . "\n";
        file_put_contents($log_file, $entry, FILE_APPEND);
        
        // Also log to the main checkout wizard log
        $log_file2 = __DIR__ . '/../checkout-wizard.log';
        file_put_contents($log_file2, $entry, FILE_APPEND);
    }
    /**
     * The WooCommerce order ID
     * 
     * @var int
     */
    private $order_id;
    
    /**
     * The WooCommerce order object
     * 
     * @var WC_Order
     */
    private $order;
    
    /**
     * The access type (school_access or classroom_access)
     * 
     * @var string
     */
    private $access_type;
    
    /**
     * The school name
     * 
     * @var string
     */
    private $school_name;
    
    /**
     * The school ID (for existing schools)
     * 
     * @var int
     */
    private $school_id;
    
    /**
     * The classroom name(s)
     * 
     * @var string|array
     */
    private $classroom_name;
    
    /**
     * The program SKU
     * 
     * @var string
     */
    private $program;
    
    /**
     * The program name
     * 
     * @var string
     */
    private $program_name;
    
    /**
     * The program ID
     * 
     * @var int
     */
    private $program_id;
    
    /**
     * Order price breakdown
     * 
     * @var array
     */
    private $price_breakdown;
    
    /**
     * The educator user ID
     * 
     * @var int
     */
    private $educator_id;
    
    /**
     * The organizational admin user ID
     * 
     * @var int
     */
    private $organizational_admin_id;
    
    /**
     * The students count for each classroom
     * 
     * @var array
     */
    private $students_count;
    
    /**
     * The supply pack option for each classroom
     * 
     * @var array
     */
    private $supply_packs;
    
    /**
     * The supply pack number for each classroom
     * 
     * @var array
     */
    private $supply_packs_num;

    /**
     * The supply books option for each classroom
     * 
     * @var array
     */
    private $supply_books;

    /**
     * The supply books number for each classroom
     * 
     * @var array
     */
    private $supply_books_num;

    /**
     * The state (US state or region)
     * 
     * @var string
     */
    private $state;
    
    /**
     * Constructor
     * 
     * @since 1.0.0
     * @param int $order_id The WooCommerce order ID
     */
    public function __construct($order_id) {
        $this->log_message("Constructing BZW_Access_Creator", "CONSTRUCT");
        $this->log_message("Order ID: $order_id", "CONSTRUCT");
        $this->order_id = $order_id;
        $this->order = wc_get_order($order_id);
        
        if (!$this->order || 'completed' !== $this->order->get_status()) {
            $this->log_message("Order not found or not completed", "CONSTRUCT");
            return;
        }
        
        $this->access_type = get_post_meta($order_id, 'access_type', true);
        $this->school_name = get_post_meta($order_id, 'school_name', true);
        $this->school_id = get_post_meta($order_id, 'school_id', true);
        $this->classroom_name = get_post_meta($order_id, 'classroom_name', true);
        $this->students_count = get_post_meta($order_id, 'students_count', true);
        $this->supply_packs = get_post_meta($order_id, 'supply_packs', true);
        $this->supply_books = get_post_meta($order_id, 'supply_books', true);
        $this->classroom_programs = get_post_meta($order_id, 'classroom_programs', true);
        $this->educator_id = $this->order->get_user_id();
        $this->organizational_admin_id = $this->order->get_user_id();
        $this->supply_packs_num = get_post_meta($order_id, 'supply_packs_num', true);
        $this->supply_books_num = get_post_meta($order_id, 'supply_books_num', true);
        
        // Get state from WooCommerce billing information
        $this->state = '';
        if ($this->order) {
            $state_code = $this->order->get_billing_state();
            
            // If the current order doesn't have a state, try to get state from user's first order
            if (empty($state_code) && $this->educator_id) {
                $this->log_message("No state in current order, attempting to find state from previous orders", "CONSTRUCT");
                $state_code = $this->get_state_from_user_orders($this->educator_id);
            }
            
            $this->state = $this->format_state_name($state_code); 
            $this->log_message("Billing state: " . $state_code . " (formatted: " . $this->state . ")", "CONSTRUCT");
        }


        

        
        // Get program from order meta
        $this->program = get_post_meta($order_id, 'program_sku', true);
        $this->program_name = get_post_meta($order_id, 'program_name', true);
        $this->program_id = get_post_meta($order_id, 'program_id', true);
        
        // If program info is not in order meta, fall back to getting it from line items
        if (empty($this->program)) {
            $this->log_message("Program SKU not found in order meta, checking line items", "CONSTRUCT");
            foreach ($this->order->get_items() as $item) {
                $this->log_message("Checking item: " . print_r($item, true), "CONSTRUCT");
                $product = $item->get_product();
                if ($product) {
                    $this->log_message("Found product: " . print_r($product, true), "CONSTRUCT");
                    $this->program = $product->get_sku();
                    $this->program_name = $product->get_name();
                    $this->program_id = $product->get_id();

                    break;
                }
            }
        } else {
            // TODO: handle program info not in order meta
        }
        
        // Get price breakdown data
        $this->price_breakdown = get_post_meta($order_id, 'order_price_breakdown', true);
        $this->log_message("Price breakdown: " . print_r($this->price_breakdown, true), "CONSTRUCT");
        if (!empty($this->price_breakdown)) {
            // TODO: handle price breakdown - price breakdown is an array of arrays with keys 'program', 'price', 'quantity', 'total'
        }
    }
    
    /**
     * Validate the order data
     * 
     * @since 1.0.0
     * @return bool|WP_Error True if valid, WP_Error if invalid
     */
    public function validate() {
        $this->log_message("Validating order data", "VALIDATE");
        if (!$this->order_id) {
            $this->log_message("Invalid order ID", "VALIDATE");
            return new WP_Error('invalid_order', __('Invalid Order ID', 'bzw-theme'));
        }
        
        if (!$this->order || 'completed' !== $this->order->get_status()) {
            $this->log_message("Order not completed or not found", "VALIDATE");
            return new WP_Error('invalid_order_status', __('Order is not completed', 'bzw-theme'));
        }
        
        if (empty($this->access_type)) {
            $this->log_message("Access type missing", "VALIDATE");
            return new WP_Error('missing_meta', __('Access type missing', 'bzw-theme'));
        }
        
        if (empty($this->classroom_name)) {
            $this->log_message("Classroom name missing", "VALIDATE");
            return new WP_Error('missing_meta', __('Classroom name missing', 'bzw-theme'));
        }
        
        $this->log_message("Order data valid", "VALIDATE");
        return true;
    }
    
    /**
     * Create access based on order data
     * 
     * @since 1.0.0
     * @return array|WP_Error The result array or an error object
     */
    public function create_access() {
        $this->log_message("Starting create_access", "CREATE_ACCESS");
        try {
            $validation = $this->validate();
            $this->log_message("Validation result: " . (is_wp_error($validation) ? $validation->get_error_message() : 'valid'), "CREATE_ACCESS");
            if (is_wp_error($validation)) {
                return $validation;
            }
            
            // For school_access, if school name is empty, generate a default one
            if (($this->access_type === 'school_access' || $this->access_type === 'school') && empty($this->school_name)) {
                $this->log_message("Generating default school name", "CREATE_ACCESS");
                $this->school_name = "School " . date('YmdHis');
            }
            
            // Handle "school" or "school_access" values for school access
            if ($this->access_type === 'school_access' || $this->access_type === 'school') {
                $this->log_message("Creating school access", "CREATE_ACCESS");
                return $this->create_school_access();
            // Handle "classroom" or "classroom_access" values for classroom access
            } elseif ($this->access_type === 'classroom_access' || $this->access_type === 'classroom') {
                $this->log_message("Creating classroom access", "CREATE_ACCESS");
                $the_return = $this->create_classroom_access();
                return $the_return;
            } else {
                $this->log_message("Unsupported access type: " . $this->access_type, "CREATE_ACCESS");
                return new WP_Error('unsupported_access_type', __('Unsupported access type', 'bzw-theme'));
            }
        } catch (Exception $e) {
            $this->log_message("Exception in create_access: " . $e->getMessage(), "CREATE_ACCESS");
            return new WP_Error('access_creation_exception', $e->getMessage());
        }
    }
    
    /**
     * Create school access with classrooms
     * 
     * @since 1.0.0
     * @return array|WP_Error The result array or an error object
     */
    private function create_school_access() {
        $this->log_message("Starting create_school_access", "SCHOOL_ACCESS");
        try {
            $school_id = 0;
            
            // Check if a specific school ID was provided
            if (!empty($this->school_id)) {
                $this->log_message("Checking for existing school with ID: " . $this->school_id, "SCHOOL_ACCESS");
                $existing_school_id = $this->find_existing_school_by_id($this->school_id);
                
                // For non-admin users, make sure they have access to this school
                if (!current_user_can('administrator') && $this->educator_id) {
                    $this->log_message("Checking if user has access to school ID: " . $this->school_id, "SCHOOL_ACCESS");
                    $user_schools = groups_get_user_groups($this->educator_id);
                    $has_access = false;
                    
                    if (!empty($user_schools['groups'])) {
                        $has_access = in_array($this->school_id, $user_schools['groups']);
                    }
                    
                    if (!$has_access) {
                        $this->log_message("User does not have access to school ID: " . $this->school_id, "SCHOOL_ACCESS");
                        $existing_school_id = 0;
                    } else {
                        $this->log_message("User has access to school ID: " . $this->school_id, "SCHOOL_ACCESS");
                    }
                }
                
                if ($existing_school_id) {
                    $this->log_message("Found existing school with ID: " . $existing_school_id, "SCHOOL_ACCESS");
                    $school_id = $existing_school_id;
                    $school_obj = groups_get_group(array('group_id' => $school_id));
                    $this->school_name = $school_obj->name;
                } else {
                    $this->log_message("School ID " . $this->school_id . " was provided but not found or not a valid school", "SCHOOL_ACCESS");
                }
            }
            
            // If no valid school ID was found, create a new school
            if (!$school_id) {
                // Check if non-admin user already has a school
                if (!current_user_can('administrator') && $this->organizational_admin_id && !current_user_can('administrator', $this->organizational_admin_id)) {
                    $existing_schools = groups_get_user_groups($this->organizational_admin_id);
                    if (!empty($existing_schools['groups'])) {
                        foreach ($existing_schools['groups'] as $group_id) {
                            $collection_type = groups_get_groupmeta($group_id, 'collection_type', true);
                            if ($collection_type === 'regular_school' || $collection_type === 'school') {
                                $this->log_message("Non-admin user already has a school (ID: $group_id), preventing creation of new school", "SCHOOL_ACCESS");
                                return new WP_Error('multiple_schools_not_allowed', __('Non-admin users can only have one school at a time.', 'bzw-theme'));
                            }
                        }
                    }
                }
                
                // Create school
                $this->log_message("Creating school: " . $this->school_name . ", State: " . $this->state, "SCHOOL_ACCESS");
                $school_creator = new BZW_School_Creator($this->school_name, $this->program, $this->program_name, $this->state); // State is already formatted
                $school_id = $school_creator->create();
                $this->log_message("School created with ID: " . print_r($school_id, true), "SCHOOL_ACCESS");
                
                if (is_wp_error($school_id)) {
                    $this->log_message("School creation error: " . $school_id->get_error_message(), "SCHOOL_ACCESS");
                    return $school_id;
                }
            }
            
            
            // Update school metadata with total classrooms and students information
            if (function_exists('groups_update_groupmeta') && is_array($this->students_count)) {
                $this->log_message("Updating school meta for classrooms and students", "SCHOOL_ACCESS");
                // Calculate total students across all classrooms
                $total_students = 0;
                foreach ($this->students_count as $count) {
                    $total_students += intval($count);
                }
                
                // Store total classrooms and students in school metadata
                groups_update_groupmeta($school_id, 'total_classrooms', count($this->classroom_name));
                $this->log_message("Set total_classrooms: " . count($this->classroom_name), "SCHOOL_ACCESS");
                groups_update_groupmeta($school_id, 'total_students', $total_students);
                $this->log_message("Set total_students: " . $total_students, "SCHOOL_ACCESS");
                groups_update_groupmeta($school_id, 'total_seats', $total_students);
                $this->log_message("Set total_seats: " . $total_students, "SCHOOL_ACCESS");
                
                // Save order ID and pricing information
                groups_update_groupmeta($school_id, 'order_id', $this->order_id);
                $this->log_message("Set order_id: " . $this->order_id, "SCHOOL_ACCESS");
                groups_update_groupmeta($school_id, 'order_date', $this->order->get_date_created()->format('Y-m-d H:i:s'));
                $this->log_message("Set order_date: " . $this->order->get_date_created()->format('Y-m-d H:i:s'), "SCHOOL_ACCESS");
                
                // Save detailed pricing breakdown if available
                if (!empty($this->price_breakdown)) {
                    $this->log_message("Saving price breakdown", "SCHOOL_ACCESS");
                    groups_update_groupmeta($school_id, 'order_price_breakdown', $this->price_breakdown);
                    
                    // Save individual price components
                    if (is_array($this->price_breakdown)) {
                        foreach ($this->price_breakdown as $key => $value) {
                            $this->log_message("Saving price component: price_$key => $value", "SCHOOL_ACCESS");
                            groups_update_groupmeta($school_id, 'price_' . $key, $value);
                        }
                    }
                }
                
            }
            
            // Update organizational admin roles
            try {
            $this->log_message("Updating organizational admin roles", "SCHOOL_ACCESS");
            $this->update_organizational_admin_roles();    
        } catch (Exception $e) {
            $this->log_message("Exception updating organizational admin roles: " . $e->getMessage(), "SCHOOL_ACCESS");
            // Continue with classroom creation even if role update fails
            // roles can be updated manually later if needed
            // chances of this happening are slim
        }
    
        // Create classrooms
        $this->log_message("Creating classrooms for school", "SCHOOL_ACCESS");
        
        try {
            $created_classroom_ids = $this->create_classrooms_for_school(
                $school_id,
                $this->school_name,
                isset($school_creator) ? $school_creator->get_slug() : sanitize_title($this->school_name),
                isset($school_creator) ? $school_creator->get_trigram() : substr(strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $this->school_name)), 0, 3)
            );
            
            if (empty($created_classroom_ids)) {
                $this->log_message("Failed to create any classroom groups", "SCHOOL_ACCESS");
                return new WP_Error('failed_to_create_any_classroom', __('Failed to create any classroom groups', 'bzw-theme'));
            }
        } catch (Exception $e) {
            $this->log_message("Exception in create_classrooms_for_school: " . $e->getMessage() . "\n" . $e->getTraceAsString(), "SCHOOL_ACCESS");
            return new WP_Error('classroom_creation_exception', $e->getMessage());
        }        
        // Save user meta access_type for the educator only if not already set
        if ($this->educator_id) {
            $existing_access_type = get_user_meta($this->educator_id, 'access_type', true);
            if (empty($existing_access_type)) {
                update_user_meta($this->educator_id, 'access_type', 'school_access');
                $this->log_message("Set educator user meta access_type to school_access for user ID: {$this->educator_id}", "SCHOOL_ACCESS");
            } else {
                $this->log_message("Educator user meta access_type already set to '{$existing_access_type}' for user ID: {$this->educator_id}", "SCHOOL_ACCESS");
            }
        }
        
        $this->log_message("School access creation complete", "SCHOOL_ACCESS");
        return [
            'school_id' => $school_id,
            'classroom_ids' => $created_classroom_ids,
            'total_classrooms' => count($created_classroom_ids)
        ];
        } catch (Exception $e) {
                $this->log_message("Exception in create_school_access: " . $e->getMessage() . "\n" . $e->getTraceAsString(), "SCHOOL_ACCESS");
            return new WP_Error('school_creation_exception', $e->getMessage());
        }
    }
    
    /**
     * Create classroom access
     * 
     * @since 1.0.0
     * @return array|WP_Error The result array or an error object
     */
private function create_classroom_access() {
    // Start of method - use direct class log method
    $this->log_message("METHOD START: create_classroom_access() called", "CLASSROOM_ACCESS");
    
    try {
        $this->log_message("TRY BLOCK ENTERED", "CLASSROOM_ACCESS");
        
        global $wpdb;
        $this->log_message("Global wpdb loaded", "CLASSROOM_ACCESS");
        
        $this->log_message("Starting classroom access creation", "CLASSROOM_ACCESS");
        
        // Log all class properties for debugging
        $this->log_message("Class properties debug:", "CLASSROOM_ACCESS");
        $this->log_message("- this->program: " . ($this->program ?? 'NULL'), "CLASSROOM_ACCESS");
        $this->log_message("- this->school_id: " . ($this->school_id ?? 'NULL'), "CLASSROOM_ACCESS");
        $this->log_message("- this->educator_id: " . ($this->educator_id ?? 'NULL'), "CLASSROOM_ACCESS");
        $this->log_message("- this->classroom_name: " . print_r($this->classroom_name, true), "CLASSROOM_ACCESS");
        $this->log_message("- this->students_count: " . print_r($this->students_count, true), "CLASSROOM_ACCESS");
        $this->log_message("- this->state: " . ($this->state ?? 'NULL'), "CLASSROOM_ACCESS");
        
        if (empty($this->program)) {
            $this->log_message("Missing program SKU - returning error", "CLASSROOM_ACCESS");
            return new WP_Error('missing_sku', __('Product SKU not found', 'bzw-theme'));
        }
        $this->log_message("Program SKU validation passed", "CLASSROOM_ACCESS");
        
        // Check if a specific school ID was provided (from admin selection)
        $school_id = 0;
        $this->log_message("Initializing school_id search", "CLASSROOM_ACCESS");
        
        if (!empty($this->school_id)) {
            $this->log_message("Using selected school ID: " . $this->school_id, "CLASSROOM_ACCESS");
            $school_id = intval($this->school_id);
            $this->log_message("School ID converted to int: " . $school_id, "CLASSROOM_ACCESS");
        } else {
            $this->log_message("No school_id provided, searching by program slug", "CLASSROOM_ACCESS");
            
            // Fallback to finding school by program slug
            $school_slug = sanitize_title($this->program);
            $this->log_message("Looking for BuddyBoss group with slug: $school_slug", "CLASSROOM_ACCESS");
            
            // Direct query for BP group with the program slug
            $this->log_message("Running SQL query to find group by slug: $school_slug", "CLASSROOM_ACCESS");
            
            $query = $wpdb->prepare(
                "SELECT id FROM {$wpdb->prefix}bp_groups WHERE slug = %s",
                $school_slug
            );
            $this->log_message("Prepared SQL query: " . $query, "CLASSROOM_ACCESS");
            
            $school_id = $wpdb->get_var($query);
            $this->log_message("SQL query executed", "CLASSROOM_ACCESS");
            
            // Log more information about the query
            $this->log_message("SQL last query: " . $wpdb->last_query, "CLASSROOM_ACCESS");
            $this->log_message("SQL query result for group ID: " . ($school_id ? $school_id : 'None'), "CLASSROOM_ACCESS");
            
            if ($wpdb->last_error) {
                $this->log_message("SQL Error: " . $wpdb->last_error, "CLASSROOM_ACCESS");
            }
        }
        
        $this->log_message("Using school ID: " . ($school_id ? $school_id : 'None'), "CLASSROOM_ACCESS");
        
        // Initialize school_slug if not already set
        $school_slug = '';
        $this->log_message("Initialized school_slug variable", "CLASSROOM_ACCESS");
        
        if (!$school_id) {
            $this->log_message("BuddyBoss group not found with slug, trying alternative methods", "CLASSROOM_ACCESS");
            
            // Try to find any group that might match
            if (function_exists('groups_get_groups')) {
                $this->log_message("groups_get_groups function exists, trying search", "CLASSROOM_ACCESS");
                
                $groups = groups_get_groups(array('slug' => sanitize_title($this->program)));
                $this->log_message("groups_get_groups executed for slug: " . sanitize_title($this->program), "CLASSROOM_ACCESS");
                $this->log_message("groups_get_groups result count: " . (isset($groups['groups']) ? count($groups['groups']) : 0), "CLASSROOM_ACCESS");
                
                if (!empty($groups['groups']) && count($groups['groups']) > 0) {
                    $school_id = $groups['groups'][0]->id;
                    $school_slug = $groups['groups'][0]->slug;
                    $this->log_message("Found group with ID: $school_id, Slug: $school_slug", "CLASSROOM_ACCESS");
                } else {
                    $this->log_message("No groups found with slug search", "CLASSROOM_ACCESS");
                }
            } else {
                $this->log_message("groups_get_groups function does not exist", "CLASSROOM_ACCESS");
            }
            
            if (!$school_id) {
                $this->log_message("Still no school found, trying name-based search", "CLASSROOM_ACCESS");
                
                // Try one more approach - look for groups that might have the program name (not slug)
                $this->log_message("Trying to find a group that contains the program name: {$this->program}", "CLASSROOM_ACCESS");
                
                if (function_exists('groups_get_groups')) {
                    $this->log_message("Executing groups_get_groups for name search", "CLASSROOM_ACCESS");
                    
                    // Get all groups and search for ones with similar names
                    $all_groups = groups_get_groups(array('per_page' => 100));
                    $this->log_message("Retrieved all groups, count: " . (isset($all_groups['groups']) ? count($all_groups['groups']) : 0), "CLASSROOM_ACCESS");
                    
                    if (!empty($all_groups['groups'])) {
                        foreach ($all_groups['groups'] as $group) {
                            $this->log_message("Checking group: {$group->name} (ID: {$group->id})", "CLASSROOM_ACCESS");
                            
                            // Check if group name contains program name
                            if (stripos($group->name, $this->program) !== false) {
                                $school_id = $group->id;
                                $school_slug = $group->slug;
                                $this->log_message("Found group with name containing program: {$group->name}, ID: {$group->id}, Slug: {$group->slug}", "CLASSROOM_ACCESS");
                                break;
                            }
                            
                            // Check if group has program meta matching our program
                            if (function_exists('groups_get_groupmeta')) {
                                $group_program = groups_get_groupmeta($group->id, 'program', true);
                                $this->log_message("Group {$group->id} program meta: " . ($group_program ?: 'empty'), "CLASSROOM_ACCESS");
                                
                                if ($group_program && $group_program === $this->program) {
                                    $school_id = $group->id;
                                    $school_slug = $group->slug;
                                    $this->log_message("Found group with program meta matching: {$group->name}, ID: {$group->id}, Slug: {$group->slug}", "CLASSROOM_ACCESS");
                                    break;
                                }
                            }
                        }
                    } else {
                        $this->log_message("No groups returned from groups_get_groups", "CLASSROOM_ACCESS");
                    }
                }
                
                if (!$school_id) {
                    $this->log_message("Failed to find any BuddyBoss group for program: {$this->program} after all attempts", "CLASSROOM_ACCESS");
                    return new WP_Error('invalid_school', __('No BuddyBoss group found for this program. Please contact support.', 'bzw-theme'));
                }
            }
        }
        
        $this->log_message("School validation phase starting", "CLASSROOM_ACCESS");
        
        // Validate user access to school (for non-admin users)
        if (!current_user_can('administrator') && $this->educator_id) {
            $this->log_message("Validating non-admin user access to school ID: $school_id", "CLASSROOM_ACCESS");
            
            if (function_exists('groups_get_user_groups')) {
                $user_schools = groups_get_user_groups($this->educator_id);
                $this->log_message("User {$this->educator_id} belongs to groups: " . print_r($user_schools, true), "CLASSROOM_ACCESS");
                
                $has_access = false;
                if (!empty($user_schools['groups'])) {
                    $has_access = in_array($school_id, $user_schools['groups']);
                    $this->log_message("Access check result: " . ($has_access ? 'true' : 'false'), "CLASSROOM_ACCESS");
                }
                
                if (!$has_access) {
                    $this->log_message("User {$this->educator_id} does not have access to school ID: $school_id", "CLASSROOM_ACCESS");
                    $this->log_message("This is normal for classroom_access users - continuing with classroom creation", "CLASSROOM_ACCESS");
                    // For classroom_access type, we WANT to proceed even without access
                    // That's the whole point - they're buying access to the classroom
                    // So we don't return an error here
                } else {
                    $this->log_message("User {$this->educator_id} has access to school ID: $school_id", "CLASSROOM_ACCESS");
                }
            } else {
                $this->log_message("groups_get_user_groups function does not exist", "CLASSROOM_ACCESS");
            }
        } else {
            $this->log_message("Skipping access validation (admin user or no educator_id)", "CLASSROOM_ACCESS");
        }
        
        // Function existence checks
        if (!function_exists('is_school')) {
            $this->log_message("is_school function doesn't exist", "CLASSROOM_ACCESS");
            return new WP_Error('missing_function', __('is_school function not available', 'bzw-theme'));
        }
        $this->log_message("is_school function exists", "CLASSROOM_ACCESS");
        
        $is_school_result = is_school($school_id);
        $this->log_message("is_school check result: " . ($is_school_result ? 'true' : 'false'), "CLASSROOM_ACCESS");
        
        if (!$is_school_result) {
            $this->log_message("Group ID $school_id is not a valid school", "CLASSROOM_ACCESS");
            return new WP_Error('invalid_school', __('Invalid school associated with classroom', 'bzw-theme'));
        }
        
        // Get school data
        if (!function_exists('groups_get_group')) {
            $this->log_message("groups_get_group function doesn't exist", "CLASSROOM_ACCESS");
            return new WP_Error('missing_function', __('groups_get_group function not available', 'bzw-theme'));
        }
        $this->log_message("groups_get_group function exists", "CLASSROOM_ACCESS");
        
        $school_group = groups_get_group(['group_id' => $school_id]);
        $this->log_message("Retrieved school group object: " . ($school_group ? 'success' : 'failed'), "CLASSROOM_ACCESS");
        
        if (!$school_group) {
            $this->log_message("Failed to retrieve school group for ID: $school_id", "CLASSROOM_ACCESS");
            return new WP_Error('school_not_found', __('School group not found', 'bzw-theme'));
        }
        
        $school_name = $school_group->name;
        $this->log_message("School name retrieved: $school_name", "CLASSROOM_ACCESS");
        
        if (!function_exists('groups_get_groupmeta')) {
            $this->log_message("groups_get_groupmeta function doesn't exist", "CLASSROOM_ACCESS");
            $school_trigram = '';
        } else {
            $school_trigram = groups_get_groupmeta($school_id, 'school_trigram', true);
            $this->log_message("School trigram retrieved: " . ($school_trigram ?: 'empty'), "CLASSROOM_ACCESS");
        }
        
        $this->log_message("School data: name=$school_name, trigram=$school_trigram", "CLASSROOM_ACCESS");
        $this->log_message("Classroom data to process: " . print_r($this->classroom_name, true), "CLASSROOM_ACCESS");
        
        // Check if we have multiple classrooms
        if (is_array($this->classroom_name)) {
            $this->log_message("Processing multiple classrooms for classroom_access type", "CLASSROOM_ACCESS");
            $this->log_message("Number of classrooms to create: " . count($this->classroom_name), "CLASSROOM_ACCESS");
            
            $created_classroom_ids = [];
            
            foreach ($this->classroom_name as $index => $name) {
                $this->log_message("=== CREATING CLASSROOM $index: $name ===", "CLASSROOM_ACCESS");
                
                // Get student count and supply pack status
                $this->log_message("Debug - students_count data: " . print_r($this->students_count, true), "CLASSROOM_ACCESS");
                $this->log_message("Debug - Looking for index: $index", "CLASSROOM_ACCESS");
                
                $students = isset($this->students_count[$index]) ? $this->students_count[$index] : 36;
                $this->log_message("Debug - Final student count for classroom '$name': $students", "CLASSROOM_ACCESS");
                
                $has_supply = isset($this->supply_packs[$index]) ? (bool)$this->supply_packs[$index] : false;
                $this->log_message("Supply pack status: " . ($has_supply ? 'Yes' : 'No'), "CLASSROOM_ACCESS");
                
                $has_supply_book = isset($this->supply_books[$index]) ? (bool)$this->supply_books[$index] : false;
                $this->log_message("Supply book status: " . ($has_supply_book ? 'Yes' : 'No'), "CLASSROOM_ACCESS");
                
                // Get specific program for this classroom if available
                $classroom_program = $this->program; // Default to main program
                if (isset($this->classroom_programs) && isset($this->classroom_programs[$index])) {
                    $classroom_program = $this->classroom_programs[$index];
                    $this->log_message("Using specific classroom program: $classroom_program", "CLASSROOM_ACCESS");
                } else {
                    $this->log_message("Using default program: $classroom_program", "CLASSROOM_ACCESS");
                }
                
                $supply_packs_num = isset($this->supply_packs_num[$index]) ? $this->supply_packs_num[$index] : 0;
                $supply_books_num = isset($this->supply_books_num[$index]) ? $this->supply_books_num[$index] : 0;
                
                $this->log_message("Classroom[$index] details before creation:", "CLASSROOM_ACCESS");
                $this->log_message("- Name: $name", "CLASSROOM_ACCESS");
                $this->log_message("- Students: $students", "CLASSROOM_ACCESS");
                $this->log_message("- Supply Pack: " . ($has_supply ? "Yes" : "No"), "CLASSROOM_ACCESS");
                $this->log_message("- Supply Book: " . ($has_supply_book ? "Yes" : "No"), "CLASSROOM_ACCESS");
                $this->log_message("- Supply Packs Num: $supply_packs_num", "CLASSROOM_ACCESS");
                $this->log_message("- Supply Books Num: $supply_books_num", "CLASSROOM_ACCESS");
                $this->log_message("- Program: " . $classroom_program, "CLASSROOM_ACCESS");
                
                $this->log_message("About to create BZW_Classroom_Creator instance", "CLASSROOM_ACCESS");
                
                try {
                    $classroom_creator = new BZW_Classroom_Creator(
                        $name,
                        $school_id,
                        $school_name,
                        $school_slug,
                        $school_trigram,
                        $classroom_program,
                        $this->educator_id,
                        $students,
                        $has_supply,
                        $has_supply_book,
                        $supply_packs_num,
                        $supply_books_num,
                        'classroom_access',
                        $this->state // Pass the state directly from the order
                    );
                    $this->log_message("BZW_Classroom_Creator instance created successfully", "CLASSROOM_ACCESS");
                } catch (Exception $e) {
                    $this->log_message("Exception creating BZW_Classroom_Creator: " . $e->getMessage(), "CLASSROOM_ACCESS");
                    continue;
                } catch (Error $e) {
                    $this->log_message("Fatal error creating BZW_Classroom_Creator: " . $e->getMessage(), "CLASSROOM_ACCESS");
                    continue;
                }
                
                // Log detailed parameter information for debugging
                $this->log_message("BZW_Classroom_Creator parameters for classroom access:", "CLASSROOM_ACCESS");
                $this->log_message("1. Name: $name", "CLASSROOM_ACCESS");
                $this->log_message("2. School ID: $school_id", "CLASSROOM_ACCESS");
                $this->log_message("3. School Name: $school_name", "CLASSROOM_ACCESS");
                $this->log_message("4. School Slug: $school_slug", "CLASSROOM_ACCESS");
                $this->log_message("5. School Trigram: $school_trigram", "CLASSROOM_ACCESS");
                $this->log_message("6. Program: $classroom_program", "CLASSROOM_ACCESS");
                $this->log_message("7. Educator ID: {$this->educator_id}", "CLASSROOM_ACCESS");
                $this->log_message("8. Students: $students", "CLASSROOM_ACCESS");
                $this->log_message("9. Has Supply Pack: " . ($has_supply ? "Yes" : "No"), "CLASSROOM_ACCESS");
                $this->log_message("10. Has Supply Book: " . ($has_supply_book ? "Yes" : "No"), "CLASSROOM_ACCESS");
                $this->log_message("11. Supply Packs Num: $supply_packs_num", "CLASSROOM_ACCESS");
                $this->log_message("12. Supply Books Num: $supply_books_num", "CLASSROOM_ACCESS");
                $this->log_message("13. Access Type: classroom_access", "CLASSROOM_ACCESS");
                $this->log_message("14. State: {$this->state} (Full state name)", "CLASSROOM_ACCESS");
                
                $this->log_message("Calling classroom_creator->create()", "CLASSROOM_ACCESS");
                
                try {
                    $classroom_id = $classroom_creator->create();
                    $this->log_message("classroom_creator->create() returned: " . print_r($classroom_id, true), "CLASSROOM_ACCESS");
                } catch (Exception $e) {
                    $this->log_message("Exception in classroom_creator->create(): " . $e->getMessage(), "CLASSROOM_ACCESS");
                    $classroom_id = false;
                } catch (Error $e) {
                    $this->log_message("Fatal error in classroom_creator->create(): " . $e->getMessage(), "CLASSROOM_ACCESS");
                    $classroom_id = false;
                }
                
                if (is_wp_error($classroom_id)) {
                    $this->log_message("Classroom creation error: " . $classroom_id->get_error_message(), "CLASSROOM_ACCESS");
                    $this->log_message("Error data: " . print_r($classroom_id->get_error_data(), true), "CLASSROOM_ACCESS");
                } else if ($classroom_id) {
                    $this->log_message("Classroom '$name' created successfully with ID: $classroom_id", "CLASSROOM_ACCESS");
                    $created_classroom_ids[] = $classroom_id;
                } else {
                    $this->log_message("Failed to create classroom '$name' - unknown error", "CLASSROOM_ACCESS");
                }
                
                $this->log_message("=== FINISHED CLASSROOM $index ===", "CLASSROOM_ACCESS");
            }
            
            $this->log_message("Finished creating all classrooms. Created IDs: " . print_r($created_classroom_ids, true), "CLASSROOM_ACCESS");
            
            if (empty($created_classroom_ids)) {
                $this->log_message("Failed to create any classrooms", "CLASSROOM_ACCESS");
                return new WP_Error('classroom_creation_failed', __('Failed to create any classrooms', 'bzw-theme'));
            }
            
            // Update educator roles
            $this->log_message("About to update educator roles", "CLASSROOM_ACCESS");
            try {
                $this->update_educator_roles();
                $this->log_message("Educator roles updated successfully", "CLASSROOM_ACCESS");
            } catch (Exception $e) {
                $this->log_message("Exception updating educator roles: " . $e->getMessage(), "CLASSROOM_ACCESS");
            }
            
            $this->log_message("Created " . count($created_classroom_ids) . " classrooms successfully", "CLASSROOM_ACCESS");
            
            // Save user meta access_type for the educator only if not already set
            if ($this->educator_id) {
                $existing_access_type = get_user_meta($this->educator_id, 'access_type', true);
                $this->log_message("Current access_type for user {$this->educator_id}: " . ($existing_access_type ?: 'empty'), "CLASSROOM_ACCESS");
                
                if (empty($existing_access_type)) {
                    update_user_meta($this->educator_id, 'access_type', 'classroom_access');
                    $this->log_message("Set user meta access_type to 'classroom_access' for user ID: {$this->educator_id}", "CLASSROOM_ACCESS");
                } else {
                    $this->log_message("User meta access_type already set to '{$existing_access_type}' for user ID: {$this->educator_id}", "CLASSROOM_ACCESS");
                }
            }
            
            $return_data = [
                'school_id' => $school_id,
                'classroom_ids' => $created_classroom_ids,
                'total_classrooms' => count($created_classroom_ids)
            ];
            $this->log_message("Returning success data: " . print_r($return_data, true), "CLASSROOM_ACCESS");
            return $return_data;
            
        } else {
            // Single classroom case
            $this->log_message("Processing single classroom: {$this->classroom_name}", "CLASSROOM_ACCESS");
            
            // Get specific program for this classroom if available
            $classroom_program = $this->program;
            if (isset($this->classroom_programs) && isset($this->classroom_programs[0])) {
                $classroom_program = $this->classroom_programs[0];
                $this->log_message("Using specific classroom program: $classroom_program", "CLASSROOM_ACCESS");
            } else {
                $this->log_message("Using default program: $classroom_program", "CLASSROOM_ACCESS");
            }
            
            $students_count = is_array($this->students_count) ? $this->students_count[0] : $this->students_count;
            $supply_pack_status = is_array($this->supply_packs) && $this->supply_packs[0];
            $supply_book_status = is_array($this->supply_books) && $this->supply_books[0];
            
            $this->log_message("Classroom details before creation:", "CLASSROOM_ACCESS");
            $this->log_message("- Name: {$this->classroom_name}", "CLASSROOM_ACCESS");
            $this->log_message("- Students: $students_count", "CLASSROOM_ACCESS");
            $this->log_message("- Supply Pack: " . ($supply_pack_status ? "Yes" : "No"), "CLASSROOM_ACCESS");
            $this->log_message("- Supply Book: " . ($supply_book_status ? "Yes" : "No"), "CLASSROOM_ACCESS");
            $this->log_message("- Program: $classroom_program", "CLASSROOM_ACCESS");
            
            // Create classroom
            $this->log_message("Creating BZW_Classroom_Creator for single classroom", "CLASSROOM_ACCESS");
            
            try {
                $classroom_creator = new BZW_Classroom_Creator(
                    $this->classroom_name,
                    $school_id,
                    $school_name,
                    $school_slug,
                    $school_trigram,
                    $classroom_program,
                    $this->educator_id,
                    $students_count,
                    $supply_pack_status,
                    $supply_book_status,
                    isset($this->supply_packs_num[0]) ? $this->supply_packs_num[0] : 0,
                    isset($this->supply_books_num[0]) ? $this->supply_books_num[0] : 0,
                    'classroom_access',
                    $this->state // Pass the state from order
                );
                $this->log_message("Single classroom creator instance created", "CLASSROOM_ACCESS");
            } catch (Exception $e) {
                $this->log_message("Exception creating single classroom creator: " . $e->getMessage(), "CLASSROOM_ACCESS");
                return new WP_Error('classroom_creator_exception', $e->getMessage());
            }
            
            $this->log_message("Calling create() on single classroom", "CLASSROOM_ACCESS");
            
            try {
                $classroom_id = $classroom_creator->create();
                $this->log_message("Single classroom create() returned: " . print_r($classroom_id, true), "CLASSROOM_ACCESS");
            } catch (Exception $e) {
                $this->log_message("Exception in single classroom create(): " . $e->getMessage(), "CLASSROOM_ACCESS");
                return new WP_Error('classroom_creation_exception', $e->getMessage());
            }
            
            if (!$classroom_id) {
                $this->log_message("Failed to create single classroom", "CLASSROOM_ACCESS");
                return new WP_Error('classroom_creation_failed', __('Failed to create classroom', 'bzw-theme'));
            }
            
            // Update educator roles
            $this->log_message("Updating educator roles for single classroom", "CLASSROOM_ACCESS");
            try {
                $this->update_educator_roles();
                $this->log_message("Single classroom educator roles updated", "CLASSROOM_ACCESS");
            } catch (Exception $e) {
                $this->log_message("Exception updating single classroom educator roles: " . $e->getMessage(), "CLASSROOM_ACCESS");
            }
            
            $this->log_message("Single classroom '{$this->classroom_name}' created successfully with ID: $classroom_id", "CLASSROOM_ACCESS");
            
            // Save user meta access_type for the educator only if not already set
            if ($this->educator_id) {
                $existing_access_type = get_user_meta($this->educator_id, 'access_type', true);
                if (empty($existing_access_type)) {
                    update_user_meta($this->educator_id, 'access_type', 'classroom_access');
                    $this->log_message("Set user meta access_type to 'classroom_access' for user ID: {$this->educator_id}", "CLASSROOM_ACCESS");
                } else {
                    $this->log_message("User meta access_type already set to '{$existing_access_type}' for user ID: {$this->educator_id}", "CLASSROOM_ACCESS");
                }
            }
            
            $return_data = [
                'school_id' => $school_id,
                'classroom_id' => $classroom_id
            ];
            $this->log_message("Returning single classroom success data: " . print_r($return_data, true), "CLASSROOM_ACCESS");
            return $return_data;
        }
        
    } catch (Exception $e) {
        $this->log_message("EXCEPTION in create_classroom_access: " . $e->getMessage(), "CLASSROOM_ACCESS");
        $this->log_message("Exception file: " . $e->getFile(), "CLASSROOM_ACCESS");
        $this->log_message("Exception line: " . $e->getLine(), "CLASSROOM_ACCESS");
        $this->log_message("Exception trace: " . $e->getTraceAsString(), "CLASSROOM_ACCESS");
        return new WP_Error('classroom_access_exception', $e->getMessage());
    } catch (Error $e) {
        $this->log_message("FATAL ERROR in create_classroom_access: " . $e->getMessage(), "CLASSROOM_ACCESS");
        $this->log_message("Error file: " . $e->getFile(), "CLASSROOM_ACCESS");
        $this->log_message("Error line: " . $e->getLine(), "CLASSROOM_ACCESS");
        $this->log_message("Error trace: " . $e->getTraceAsString(), "CLASSROOM_ACCESS");
        return new WP_Error('classroom_access_error', $e->getMessage());
    } finally {
        $this->log_message("METHOD END: create_classroom_access() finished", "CLASSROOM_ACCESS");
    }
}
    
    /**
     * Create classrooms for a school
     * 
     * @since 1.0.0
     * @param int $school_id The school ID
     * @param string $school_name The school name
     * @param string $school_slug The school slug
     * @param string $school_trigram The school trigram
     * @return array The created classroom IDs
     */
    private function create_classrooms_for_school($school_id, $school_name, $school_slug, $school_trigram) {
        $this->log_message("Starting create_classrooms_for_school with school_id: $school_id, name: $school_name", "CLASSROOMS");
        
        if (empty($school_id) || !is_numeric($school_id)) {
            $this->log_message("Invalid school_id: $school_id", "CLASSROOMS");
            return [];
        }
        
        if (empty($school_name)) {
            $this->log_message("Empty school_name", "CLASSROOMS");
            return [];
        }
        
        // Debug log for classroom_name
        if (empty($this->classroom_name)) {
            $this->log_message("classroom_name is empty, cannot create classrooms", "CLASSROOMS");
            return [];
        } else {
            $this->log_message("classroom_name data: " . print_r($this->classroom_name, true), "CLASSROOMS");
        }
        
        $created_classroom_ids = [];
        $classrooms_to_create = [];
        
        if (is_array($this->classroom_name)) {
            $this->log_message("Multiple classrooms to create", "CLASSROOMS");
            // Multiple classrooms case
            foreach ($this->classroom_name as $index => $name) {
                $this->log_message("Processing classroom[$index]: $name", "CLASSROOMS");

                // Get student count (default to 36 if not set)
                $student_count = is_array($this->students_count) && isset($this->students_count[$index]) 
                    ? intval($this->students_count[$index]) : 36;

                // Get supply pack info - always check the supply_packs array
                $is_existing_user = $this->educator_id > 0;
                if ($is_existing_user) {
                    $has_supply_pack = is_array($this->supply_packs) && isset($this->supply_packs[$index]) && 
                        intval($this->supply_packs[$index]) === 1;
                } else {
                    $has_supply_pack = ($index === 0) ? true : 
                        (is_array($this->supply_packs) && isset($this->supply_packs[$index]) && 
                        intval($this->supply_packs[$index]) === 1);
                }

                // Get program for this classroom if available
                $classroom_program = $this->program; // Default to the main program
                if (property_exists($this, 'classroom_programs') && is_array($this->classroom_programs) && isset($this->classroom_programs[$index])) {
                    $classroom_program = $this->classroom_programs[$index];
                }

                // Map supply_packs_num and supply_books_num by index
                $supply_packs_num_arr = (array) $this->supply_packs_num;
                $supply_books_num_arr = (array) $this->supply_books_num;
                $supply_packs_num = isset($supply_packs_num_arr[$index]) ? intval($supply_packs_num_arr[$index]) : 0;
                $supply_books_num = isset($supply_books_num_arr[$index]) ? intval($supply_books_num_arr[$index]) : 0;

                $this->log_message("Classroom[$index] settings - Students: $student_count, Supply Pack: " .
                    ($has_supply_pack ? 'Yes' : 'No') . ", Supply Packs Num: $supply_packs_num, Supply Books Num: $supply_books_num, Program: $classroom_program", "CLASSROOMS");

                $classrooms_to_create[] = [
                    'name' => $name,
                    'educator_id' => is_array($this->educator_id) ? 
                        (isset($this->educator_id[$index]) ? $this->educator_id[$index] : '') : $this->educator_id,
                    'students' => $student_count,
                    'has_supply_pack' => $has_supply_pack,
                    'supply_packs_num' => $supply_packs_num,
                    'has_supply_book' => is_array($this->supply_books) && isset($this->supply_books[$index]) && intval($this->supply_books[$index]) === 1,
                    'supply_books_num' => $supply_books_num,
                    'program' => $classroom_program
                ];
            }
        } else {
            // Single classroom case
            $this->log_message("Processing single classroom: {$this->classroom_name}", "CLASSROOMS");

            // For logged in users, check supply pack
            // For new users, first classroom automatically has supply pack
            $is_existing_user = $this->educator_id > 0;
            $has_supply_pack = $is_existing_user ? 
                (is_array($this->supply_packs) && !empty($this->supply_packs[0]) && intval($this->supply_packs[0]) === 1) : true;

            // Get program for this classroom if available
            $classroom_program = $this->program; // Default to the main program
            if (property_exists($this, 'classroom_programs') && is_array($this->classroom_programs) && !empty($this->classroom_programs[0])) {
                $classroom_program = $this->classroom_programs[0];
            }

            // Always use index 0 for single classroom case
            $supply_packs_num_arr = (array) $this->supply_packs_num;
            $supply_books_num_arr = (array) $this->supply_books_num;
            $supply_packs_num = isset($supply_packs_num_arr[0]) ? intval($supply_packs_num_arr[0]) : 0;
            $supply_books_num = isset($supply_books_num_arr[0]) ? intval($supply_books_num_arr[0]) : 0;

            $classrooms_to_create[] = [
                'name' => $this->classroom_name,
                'educator_id' => $this->educator_id,
                'students' => is_array($this->students_count) ? intval($this->students_count[0]) : 36,
                'has_supply_pack' => $has_supply_pack,
                'supply_packs_num' => $supply_packs_num,
                'has_supply_book' => is_array($this->supply_books) && !empty($this->supply_books[0]) && intval($this->supply_books[0]) === 1,
                'supply_books_num' => $supply_books_num,
                'program' => $classroom_program
            ];
        }
        
            $this->log_message("Prepared " . count($classrooms_to_create) . " classrooms for creation", "CLASSROOMS");
        
        // Create each classroom
        foreach ($classrooms_to_create as $classroom_data) {
            $this->log_message("Creating classroom: {$classroom_data['name']} in school: $school_name (ID: $school_id)", "CLASSROOMS");
            // Use classroom-specific program if available
            $program_to_use = isset($classroom_data['program']) ? $classroom_data['program'] : $this->program;
            
            // Ensure we have a valid school slug
            if (empty($school_slug)) {
                $school_slug = sanitize_title($school_name);
                $this->log_message("School slug was empty, generated from name: $school_slug", "CLASSROOMS");
            }
            
            $this->log_message("Classroom details:", "CLASSROOMS");
            $this->log_message("- Name: {$classroom_data['name']}", "CLASSROOMS");
            $this->log_message("- Students: {$classroom_data['students']}", "CLASSROOMS");
            $this->log_message("- Supply Pack: " . ($classroom_data['has_supply_pack'] ? "Yes" : "No"), "CLASSROOMS");
            $this->log_message("- Supply Book: " . ($classroom_data['has_supply_book'] ? "Yes" : "No"), "CLASSROOMS");
            $this->log_message("- Program: $program_to_use", "CLASSROOMS");
            // Get supply pack/book num for this classroom
            $classroom_creator = new BZW_Classroom_Creator(
                $classroom_data['name'],
                $school_id,
                $school_name,
                $school_slug,
                $school_trigram,
                $program_to_use,
                $classroom_data['educator_id'],
                $classroom_data['students'],
                $classroom_data['has_supply_pack'],
                $classroom_data['has_supply_book'],
                $classroom_data['supply_packs_num'] ?? 0,
                $classroom_data['supply_books_num'] ?? 0,
                'school_access' // This is for school access
            );
            
            // Log the exact parameter order for debugging
            $this->log_message("BZW_Classroom_Creator parameters:", "CLASSROOMS");
            $this->log_message("1. Name: {$classroom_data['name']}", "CLASSROOMS");
            $this->log_message("2. School ID: $school_id", "CLASSROOMS");
            $this->log_message("3. School Name: $school_name", "CLASSROOMS");
            $this->log_message("4. School Slug: $school_slug", "CLASSROOMS");
            $this->log_message("5. School Trigram: $school_trigram", "CLASSROOMS");
            $this->log_message("6. Program: $program_to_use", "CLASSROOMS");
            $this->log_message("7. Educator ID: {$classroom_data['educator_id']}", "CLASSROOMS");
            $this->log_message("8. Students: {$classroom_data['students']}", "CLASSROOMS");
            $this->log_message("9. Has Supply Pack: " . ($classroom_data['has_supply_pack'] ? "Yes" : "No"), "CLASSROOMS");
            $this->log_message("10. Has Supply Book: " . ($classroom_data['has_supply_book'] ? "Yes" : "No"), "CLASSROOMS");
            $this->log_message("11. Supply Packs Num: " . ($classroom_data['supply_packs_num'] ?? 0), "CLASSROOMS");
            $this->log_message("12. Supply Books Num: " . ($classroom_data['supply_books_num'] ?? 0), "CLASSROOMS");
            $this->log_message("13. Access Type: school_access", "CLASSROOMS");
            $classroom_id = $classroom_creator->create();
            if ($classroom_id) {
                $this->log_message("Classroom created successfully with ID: $classroom_id", "CLASSROOMS");
                $created_classroom_ids[] = $classroom_id;
                // Update classroom meta with student count and supply pack information
                if (function_exists('groups_update_groupmeta')) {
                    // Get student count
                    $total_seats = $classroom_data['students'];
                    $base_seats = 36;
                    $extra_seats = max(0, $total_seats - $base_seats);
                    // Update all seat-related metadata
                    groups_update_groupmeta($classroom_id, 'classroom_global_seats', $total_seats);
                    groups_update_groupmeta($classroom_id, 'classroom_available_seats', $total_seats);
                    groups_update_groupmeta($classroom_id, 'classroom_purchased_seats', $extra_seats);
                    groups_update_groupmeta($classroom_id, 'available_seats', $total_seats);
                    $this->log_message("Updated classroom $classroom_id with $total_seats seats (including $extra_seats extra purchased seats)", "CLASSROOMS");
                    // Update supply pack info
                    groups_update_groupmeta($classroom_id, 'has_supply_pack', $classroom_data['has_supply_pack'] ? 1 : 0);
                    groups_update_groupmeta($classroom_id, 'has_supply_book', $classroom_data['has_supply_book'] ? 1 : 0);
                    // Save supply packs num if available
                    // if (isset($this->supply_packs_num) && is_array($this->supply_packs_num) && isset($this->supply_packs_num[$index])) {
                        groups_update_groupmeta($classroom_id, 'supply_packs_num', intval($classroom_data['supply_packs_num']));
                    // }
                    // Save supply books num if available
                    // if (isset($this->supply_books_num) && is_array($this->supply_books_num) && isset($this->supply_books_num[$index])) {
                        groups_update_groupmeta($classroom_id, 'supply_books_num', intval($classroom_data['supply_books_num']));
                    // }
                    // Update classroom collection and school type metadata if not already set
                    groups_update_groupmeta($classroom_id, 'collection_type', 'school_classroom');
                    groups_update_groupmeta($classroom_id, 'school_type', 'school_classroom');
                    // Add a random classroom code if not already set
                    $classroom_code = substr(md5(uniqid(rand(), true)), 0, 10);
                    groups_update_groupmeta($classroom_id, 'classroom_code', $classroom_code);
                    // Set current school year from options
                    $school_year = get_option('school_year', '');
                    if (empty($school_year)) {
                        // Fall back to calculating if option is not set
                        $current_year = date('Y');
                        $next_year = $current_year + 1;
                        $school_year = "$current_year-$next_year";
                    }
                    groups_update_groupmeta($classroom_id, 'school_year', $school_year);
                    // Set invite status if not already set
                    groups_update_groupmeta($classroom_id, 'invite_status', 'admins');
                }
            } else {
                $this->log_message("Failed to create classroom: {$classroom_data['name']}", "CLASSROOMS");
            }
        }
        
        return $created_classroom_ids;
    }
    
    /**
     * Ensure the single_class_educator role exists
     * 
     * @since 1.0.0
     * @return void
     */
    private function ensure_single_class_educator_role_exists() {
        $this->log_message("Checking if single_class_educator role exists", "EDUCATOR_ROLES");
        
        // Check if the role already exists
        $roles = wp_roles();
        if (!isset($roles->roles['single_class_educator'])) {
            $this->log_message("single_class_educator role does not exist, creating it", "EDUCATOR_ROLES");
            
            // Get capabilities from the educator role as a base
            $educator_caps = array();
            if (isset($roles->roles['educator']) && isset($roles->roles['educator']['capabilities'])) {
                $educator_caps = $roles->roles['educator']['capabilities'];
                $this->log_message("Copying capabilities from educator role", "EDUCATOR_ROLES");
            } else {
                $this->log_message("Educator role not found, using default capabilities", "EDUCATOR_ROLES");
                // Define basic capabilities
                $educator_caps = array(
                    'read' => true,
                    'upload_files' => true,
                    'edit_posts' => true,
                    'delete_posts' => true
                );
            }
            
            // Add the role with the capabilities from educator
            add_role(
                'single_class_educator',
                'Single Class Educator',
                $educator_caps
            );
            
            $this->log_message("Created single_class_educator role", "EDUCATOR_ROLES");
            
            // Check if BuddyPress is active and register the member type
            if (function_exists('bp_register_member_type')) {
                if (!bp_get_member_type_object('single_class_educator')) {
                    bp_register_member_type('single_class_educator', array(
                        'labels' => array(
                            'name' => 'Single Class Educators',
                            'singular_name' => 'Single Class Educator'
                        )
                    ));
                    $this->log_message("Registered single_class_educator member type in BuddyPress", "EDUCATOR_ROLES");
                } else {
                    $this->log_message("single_class_educator member type already exists in BuddyPress", "EDUCATOR_ROLES");
                }
            } else {
                $this->log_message("BuddyPress member type functions not available", "EDUCATOR_ROLES");
            }
        } else {
            $this->log_message("single_class_educator role already exists", "EDUCATOR_ROLES");
        }
    }
    
    /**
     * Update organizational admin roles
     *
     * @since 1.0.0
     * @return void
     */
    private function update_organizational_admin_roles() {
        $this->log_message("Updating organizational admin roles for user ID: " . $this->organizational_admin_id, "ADMIN_ROLES");
        if (empty($this->organizational_admin_id)) {
            $this->log_message("Organizational admin ID is empty", "ADMIN_ROLES");
            return;
        }
        
        $organizational_admin = new WP_User($this->organizational_admin_id);
        $this->log_message("WP_User object: " . print_r($organizational_admin, true), "ADMIN_ROLES");
        
        // Add roles if not already assigned
        if (!$organizational_admin->has_role('group_leader')) {
            $organizational_admin->add_role('group_leader');
            $this->log_message("Added group_leader role", "ADMIN_ROLES");
        }
        
        if (!$organizational_admin->has_role('organizational_admin')) {
            $organizational_admin->add_role('organizational_admin');
            $this->log_message("Added organizational_admin role", "ADMIN_ROLES");
            bp_set_member_type($this->organizational_admin_id, 'Organizational_administrator');
            $this->log_message("Set member type to organizational_admin", "ADMIN_ROLES");
        }
    }
    
    /**
     * Update educator roles
     *
     * @since 1.0.0
     * @return void
     */
    private function update_educator_roles() {
        $this->log_message("Updating educator roles for user ID: " . $this->educator_id, "EDUCATOR_ROLES");
        if (empty($this->educator_id)) {
            $this->log_message("Educator ID is empty", "EDUCATOR_ROLES");
            return;
        }
        
        // Ensure the single_class_educator role exists
        $this->ensure_single_class_educator_role_exists();
        
        $educator = new WP_User($this->educator_id);
        $this->log_message("WP_User object: " . print_r($educator, true), "EDUCATOR_ROLES");
        
        // Add roles if not already assigned
        if (!$educator->has_role('group_leader')) {
            $educator->add_role('group_leader');
            $this->log_message("Added group_leader role", "EDUCATOR_ROLES");
        }
        
        if (!$educator->has_role('single_class_educator')) {
            $educator->add_role('single_class_educator');
            $educator->add_role('educator'); // Ensure educator role is also assigned
            $this->log_message("Added single_class_educator role", "EDUCATOR_ROLES");
            
            // Set BuddyPress member type if BP function exists
            if (function_exists('bp_set_member_type')) {
                bp_set_member_type($this->educator_id, 'single_class_educator');
                $this->log_message("Set member type to single_class_educator", "EDUCATOR_ROLES");
            } else {
                $this->log_message("bp_set_member_type function does not exist", "EDUCATOR_ROLES");
            }
        }
    }
    
    /**
     * Find school by ID
     * 
     * @param int $school_id The school ID
     * @return int|bool School ID if found, false otherwise
     */
    private function find_existing_school_by_id($school_id) {
        if (empty($school_id) || !function_exists('groups_get_group')) {
            return false;
        }
        
        // Try to get the school by ID
        $school = groups_get_group(array('group_id' => $school_id));
        
        if (empty($school) || $school->id != $school_id) {
            return false;
        }
        
        // Verify it's a school
        $collection_type = groups_get_groupmeta($school_id, 'collection_type', true);
        if ($collection_type !== 'regular_school' && $collection_type !== 'school') {
            return false;
        }
        
        return $school_id;
    }
    
    /**
     * Format state code to full state name
     * 
     * @param string $state_code The two-letter state code
     * @return string The full state name
     */
    private function format_state_name($state_code) {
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

        $state_code = strtoupper(trim($state_code));
        
        if (isset($states[$state_code])) {
            return $states[$state_code];
        }
        
        // If it's not a valid state code, return the original value
        return $state_code;
    }
    
    /**
     * Get state from a user's previous orders
     * 
     * @param int $user_id The user ID
     * @return string The state code or empty string if not found
     */
    private function get_state_from_user_orders($user_id) {
        if (empty($user_id)) {
            return '';
        }
        
        $this->log_message("Looking for previous orders for user ID: $user_id", "STATE_LOOKUP");
        
        // Query for customer orders
        $customer_orders = wc_get_orders(array(
            'customer_id' => $user_id,
            'limit' => 10, // Check up to 10 previous orders
            'orderby' => 'date',
            'order' => 'ASC', // Get oldest orders first
            'status' => array('completed', 'processing')
        ));
        
        $this->log_message("Found " . count($customer_orders) . " previous orders", "STATE_LOOKUP");
        
        // Check each order for a state
        foreach ($customer_orders as $order) {
            $state = $order->get_billing_state();
            
            if (!empty($state)) {
                $this->log_message("Found state '$state' in order #" . $order->get_id(), "STATE_LOOKUP");
                return $state;
            }
        }
        
        // Check user meta as a fallback
        $user_state = get_user_meta($user_id, 'billing_state', true);
        if (!empty($user_state)) {
            $this->log_message("Found state '$user_state' in user meta", "STATE_LOOKUP");
            return $user_state;
        }
        
        // If no state found in orders or user meta
        $this->log_message("No state found in previous orders or user meta", "STATE_LOOKUP");
        return '';
    }
}
