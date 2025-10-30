<?php
/**
 * Membership Table Shortcode
 * 
 * Displays user memberships in schools and classrooms as a table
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
 * Class for handling the membership table shortcode
 */
class BZW_Membership_Table {
    /**
     * Instance of this class
     *
     * @var object
     */
    private static $instance = null;
    
    /**
     * Constructor
     */
    private function __construct() {
        // Register shortcode
        add_shortcode('bzw_membership_table', array($this, 'render_membership_table'));
        
        // Add CSS for the table
        add_action('wp_head', array($this, 'add_table_styles'));
        
        // Add scripts
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
    }
    
    /**
     * Enqueue necessary scripts for the membership table
     */
    public function enqueue_scripts() {
        global $post;
        
        // Only enqueue on pages with our shortcode
        if (is_a($post, 'WP_Post') && has_shortcode($post->post_content, 'bzw_membership_table')) {
            // Enqueue SweetAlert
            wp_enqueue_script(
                'sweetalert2',
                'https://cdn.jsdelivr.net/npm/sweetalert2@11',
                array('jquery'),
                '11.0.0',
                true
            );
            
            // Enqueue our custom script
            wp_enqueue_script(
                'bzw-subscription-renewal',
                get_stylesheet_directory_uri() . '/core/components/checkout-wizard/js/subscription-renewal.js',
                array('jquery', 'sweetalert2'),
                '1.0.2',
                true
            );
            
            // Localize the script with necessary data
            wp_localize_script(
                'bzw-subscription-renewal',
                'bizworldData',
                array(
                    'homeUrl' => home_url(),
                    'ajaxUrl' => admin_url('admin-ajax.php'),
                    'nonce' => wp_create_nonce('bzw_renewal_nonce')
                )
            );
        }
    }
    
    /**
     * Get the instance of this class
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Add CSS styles for the membership table
     */
    public function add_table_styles() {
        echo '<style>
        .bzw-school-header {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .bzw-school-title {
            margin: 0 0 10px 0;
            color: #333;
            font-size: 24px;
        }
        .bzw-school-link {
            margin: 0;
        }
        .bzw-school-link a {
            color: #007cba;
            text-decoration: none;
            font-weight: bold;
        }
        .bzw-school-link a:hover {
            text-decoration: underline;
        }
        .bzw-membership-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            font-family: Arial, sans-serif;
        }
        .bzw-membership-table th {
            background-color: #f2f2f2;
            color: #333;
            font-weight: bold;
            text-align: left;
            padding: 10px;
            border: 1px solid #ddd;
        }
        .bzw-membership-table td {
            padding: 10px;
            border: 1px solid #ddd;
            vertical-align: top;
        }
        .bzw-membership-table tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .bzw-membership-table tr:hover {
            background-color: #f5f5f5;
        }
        .bzw-membership-status {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: bold;
        }
        .bzw-status-active {
            background-color: #dff0d8;
            color: #3c763d;
        }
        .bzw-status-expired {
            background-color: #f2dede;
            color: #a94442;
        }
        .bzw-status-expiring {
            background-color: #fcf8e3;
            color: #8a6d3b;
        }
        .bzw-membership-details {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        .bzw-membership-actions {
            margin-top: 10px;
        }
        .bzw-membership-actions a {
            display: inline-block;
            padding: 5px 10px;
            background-color: #5bc0de;
            color: #fff;
            text-decoration: none;
            border-radius: 3px;
            font-size: 12px;
            margin-right: 5px;
        }
        .bzw-membership-actions a:hover {
            background-color: #31b0d5;
        }
        .bzw-membership-actions a.bzw-renew-subscription {
            background-color: #28a745;
        }
        .bzw-membership-actions a.bzw-renew-subscription:hover {
            background-color: #218838;
        }
        .bzw-membership-no-items {
            padding: 20px;
            text-align: center;
            color: #666;
            font-style: italic;
        }
        .bzw-school-group {
            margin-bottom: 10px;
            border-left: 3px solid #428bca;
            padding-left: 10px;
        }
        .bzw-classroom-list {
            margin-left: 20px;
        }
        .bzw-expired-subscription {
            background-color: #fff8f8 !important;
            border-left: 3px solid #dc3545 !important;
        }
        </style>';
    }
    
    /**
     * Render the membership table
     *
     * @param array $atts Shortcode attributes
     * @return string The HTML for the membership table
     */
    public function render_membership_table($atts) {
        // Parse attributes
        $atts = shortcode_atts(array(
            'user_id' => 0, // Default to current user
            'show_expired' => 'yes', // Whether to show expired memberships
            'debug' => 'no', // Whether to show debug information
        ), $atts, 'bzw_membership_table');
        
        // If no user ID provided, use current user
        $user_id = empty($atts['user_id']) ? get_current_user_id() : intval($atts['user_id']);
        $show_expired = ($atts['show_expired'] === 'yes');
        $show_debug = false;
        
        // If not logged in and no user ID provided, show login message
        if (!$user_id) {
            return '<div class="bzw-membership-no-items">You must be logged in to view your memberships. <a href="' . wp_login_url(get_permalink()) . '">Click here to log in</a>.</div>';
        }
        
        // Check for BuddyPress dependency
        if (!function_exists('groups_get_user_groups')) {
            return '<div class="bzw-membership-no-items">BuddyPress is required for this feature.</div>';
        }
        
        // Get user's groups
        $user_groups = groups_get_user_groups($user_id);
        
        // Debug information
        $debug_info = '';
        if ($show_debug) {
            $debug_info = '<div class="bzw-debug-info" style="background: #f5f5f5; border: 1px solid #ddd; padding: 10px; margin-bottom: 15px; font-family: monospace;">';
            $debug_info .= '<h4 style="margin-top: 0;">Debugging Information</h4>';
            $debug_info .= '<p><strong>User ID:</strong> ' . esc_html($user_id) . '</p>';
            $debug_info .= '<p><strong>Current User Can:</strong> ' . (current_user_can('administrator') ? 'Administrator' : 'Not Administrator') . '</p>';
            $debug_info .= '<p><strong>Show Expired:</strong> ' . ($show_expired ? 'Yes' : 'No') . '</p>';
            $debug_info .= '<p><strong>User Groups:</strong> ' . (empty($user_groups['groups']) ? 'None' : count($user_groups['groups'])) . '</p>';
            
            if (!empty($user_groups['groups'])) {
                $debug_info .= '<p><strong>Group IDs:</strong> ' . implode(', ', $user_groups['groups']) . '</p>';
                
                // Show first group details if available
                if (!empty($user_groups['groups'][0])) {
                    $first_group_id = $user_groups['groups'][0];
                    $first_group = groups_get_group(array('group_id' => $first_group_id));
                    $collection_type = groups_get_groupmeta($first_group_id, 'collection_type', true);
                    
                    $debug_info .= '<p><strong>First Group ID:</strong> ' . $first_group_id . '</p>';
                    $debug_info .= '<p><strong>First Group Name:</strong> ' . $first_group->name . '</p>';
                    $debug_info .= '<p><strong>First Group Collection Type:</strong> ' . $collection_type . '</p>';
                    $debug_info .= '<p><strong>First Group Meta:</strong></p>';
                    $debug_info .= '<ul>';
                    
                    // Get some important meta values
                    $important_meta = array(
                        'collection_type', 'school_type', 'subscription_start', 'subscription_end', 
                        'subscription_status', 'parent_id', 'school_id'
                    );
                    
                    foreach ($important_meta as $meta_key) {
                        $meta_value = groups_get_groupmeta($first_group_id, $meta_key, true);
                        $debug_info .= '<li><strong>' . $meta_key . ':</strong> ' . 
                            (empty($meta_value) ? 'Not set' : esc_html($meta_value)) . '</li>';
                    }
                    
                    $debug_info .= '</ul>';
                }
            }
            
            $debug_info .= '</div>';
        }
        
        if (empty($user_groups['groups'])) {
            return ($show_debug ? $debug_info : '') . '<div class="bzw-membership-no-items">You are not an organizer of any schools or classrooms yet.</div>';
        }
        
        // Separate schools and classrooms
        $schools = array();
        $classrooms = array();
        $school_classrooms = array(); // To track which classrooms belong to which school
        $current_user_is_admin = current_user_can('administrator');
        
        foreach ($user_groups['groups'] as $group_id) {
            $group = groups_get_group(array('group_id' => $group_id));
            $collection_type = groups_get_groupmeta($group_id, 'collection_type', true);
            
            // Check if user is an admin or moderator of this group
            $user_is_admin = groups_is_user_admin($user_id, $group_id);
            $user_is_mod = groups_is_user_mod($user_id, $group_id);
            
            // Only process groups where user is an admin or moderator (organizer)
            if (!$user_is_admin && !$user_is_mod) {
                continue;
            }
            
            // Check if it's a school
            if ($collection_type === 'regular_school' || $collection_type === 'school') {
                // For non-admin users, only allow one school
                if (!$current_user_is_admin && !empty($schools)) {
                    continue; // Skip additional schools for non-admin users
                }
                
                $schools[$group_id] = array(
                    'id' => $group_id,
                    'name' => $group->name,
                    'permalink' => bp_get_group_permalink($group),
                    'classrooms' => array(),
                    'collection_type' => $collection_type, // Store for debugging
                );
            }
            // Check if it's a classroom
            elseif ($collection_type === 'school_classroom' || $collection_type === 'classroom') {
                // Get subscription status from classroom itself
                $subscription_end = groups_get_groupmeta($group_id, 'subscription_end', true);
                $subscription_status = groups_get_groupmeta($group_id, 'subscription_status', true);
                $days_remaining = $this->get_days_remaining($subscription_end);
                
                // Skip expired memberships if show_expired is false
                if (!$show_expired && $days_remaining === 0 && !empty($subscription_end)) {
                    continue;
                }
                
                // Get the school this classroom belongs to
                $school_id = $this->get_classroom_school_id($group_id);
                
                // Get program information
                $class_program = groups_get_groupmeta($group_id, 'class_program', true);
                
                // If class_program is not available, check if group type is available
                if (empty($class_program)) {
                    // Get the group type(s)
                    $group_types = bp_groups_get_group_type($group_id, false); // Get array of group types
                    
                    if (!empty($group_types) && is_array($group_types)) {
                        $group_type_slug = reset($group_types); // Get first group type slug
                        
                        // Get the pretty name of the group type
                        if (function_exists('bp_groups_get_group_type_object')) {
                            $group_type_obj = bp_groups_get_group_type_object($group_type_slug);
                            if ($group_type_obj && isset($group_type_obj->labels['singular_name'])) {
                                $class_program = $group_type_obj->labels['singular_name']; // Use pretty name
                            } else {
                                $class_program = $group_type_slug; // Fall back to slug if object not found
                            }
                        } else {
                            $class_program = $group_type_slug; // Fall back to slug if function doesn't exist
                        }
                    }
                }
                
                // Format program name by replacing hyphens with spaces
                $formatted_program = $class_program ? str_replace('-', ' ', $class_program) : '';
                
                $classroom_data = array(
                    'id' => $group_id,
                    'name' => $group->name,
                    'permalink' => bp_get_group_permalink($group),
                    'subscription_end' => $subscription_end,
                    'subscription_status' => $subscription_status,
                    'days_remaining' => $days_remaining,
                    'school_id' => $school_id,
                    'program' => $formatted_program,
                );
                
                $classrooms[$group_id] = $classroom_data;
                
                // Add to school's classrooms if we have the school
                if ($school_id && isset($schools[$school_id])) {
                    $schools[$school_id]['classrooms'][$group_id] = $classroom_data;
                }
            }
        }
        
        // Generate HTML
        ob_start();
        
        echo '<div class="bzw-membership-container">';
        
        // Add more debug info - what happened to the groups
        if ($show_debug) {
            $debug_info .= '<div class="bzw-debug-info" style="background: #f5f5f5; border: 1px solid #ddd; padding: 10px; margin-bottom: 15px; font-family: monospace;">';
            $debug_info .= '<h4 style="margin-top: 0;">Processing Results</h4>';
            $debug_info .= '<p><strong>Schools Found:</strong> ' . count($schools) . '</p>';
            $debug_info .= '<p><strong>Classrooms Found:</strong> ' . count($classrooms) . '</p>';
            
            if (empty($schools) && !empty($user_groups['groups'])) {
                $debug_info .= '<p><strong>Possible Issues:</strong></p>';
                $debug_info .= '<ul>';
                $debug_info .= '<li>Groups might not have <code>collection_type</code> set to "regular_school" or "school_classroom"</li>';
                $debug_info .= '<li>Expired memberships might be filtered out if show_expired=no</li>';
                $debug_info .= '</ul>';
                
                // Show collection types found
                $collection_types = array();
                foreach ($user_groups['groups'] as $group_id) {
                    $collection_type = groups_get_groupmeta($group_id, 'collection_type', true);
                    if (!isset($collection_types[$collection_type])) {
                        $collection_types[$collection_type] = 0;
                    }
                    $collection_types[$collection_type]++;
                }
                
                $debug_info .= '<p><strong>Collection Types Found:</strong></p>';
                $debug_info .= '<ul>';
                foreach ($collection_types as $type => $count) {
                    $debug_info .= '<li>' . (empty($type) ? 'Not set' : esc_html($type)) . ': ' . $count . '</li>';
                }
                $debug_info .= '</ul>';
            }
            
            $debug_info .= '</div>';
            
            echo $debug_info; // Output all debug info
        }
        
        // Only show "not a member" message if there are no schools AND no classrooms
        if (empty($schools) && empty($classrooms)) {
            echo '<div class="bzw-membership-no-items">You are not an organizer of any schools or classrooms yet.</div>';
        } else {
            // Display school information at the top
            if (!empty($schools)) {
                $school = reset($schools); // Get the first (and for non-admins, only) school
                echo '<div class="bzw-school-header">';
                echo '<h2 class="bzw-school-title">School: ' . esc_html($school['name']) . '</h2>';
                echo '<p class="bzw-school-link"><a href="' . esc_url($school['permalink']) . '">View School</a></p>';
                echo '</div>';
            }
            
            // Now display classrooms in a table
            if (!empty($schools) && !empty(reset($schools)['classrooms'])) {
                echo '<h3>Your Classrooms</h3>';
                echo '<table class="bzw-membership-table">';
                echo '<thead>';
                echo '<tr>';
                echo '<th>Classroom</th>';
                echo '<th>Program</th>';
                echo '<th>Status</th>';
                echo '<th>Expiration</th>';
                echo '<th>Actions</th>';
                echo '</tr>';
                echo '</thead>';
                echo '<tbody>';
                
                // Display classrooms that belong to the user's school
                $school = reset($schools);
                foreach ($school['classrooms'] as $classroom_id => $classroom) {
                    $this->render_classroom_row($classroom);
                }
                
                echo '</tbody>';
                echo '</table>';
            } elseif (!empty($classrooms)) {
                // Display standalone classrooms if no school but there are classrooms
                echo '<h3>Your Classrooms</h3>';
                echo '<table class="bzw-membership-table">';
                echo '<thead>';
                echo '<tr>';
                echo '<th>Classroom</th>';
                echo '<th>Program</th>';
                echo '<th>Status</th>';
                echo '<th>Expiration</th>';
                echo '<th>Actions</th>';
                echo '</tr>';
                echo '</thead>';
                echo '<tbody>';
                
                foreach ($classrooms as $classroom_id => $classroom) {
                    // Skip if already shown under a school
                    if (isset($classroom['school_id']) && isset($schools[$classroom['school_id']])) {
                        continue;
                    }
                    
                    // Add class for expired subscriptions
                    $row_class = '';
                    if (isset($classroom['subscription_status']) && $classroom['subscription_status'] === 'expired') {
                        $row_class = ' class="bzw-expired-subscription"';
                    }
                    
                    echo '<tr' . $row_class . '>';
                    echo '<td>';
                    echo esc_html($classroom['name']);
                    echo '</td>';
                    echo '<td>';
                    echo esc_html($classroom['program']);
                    echo '</td>';
                    echo '<td>';
                    
                    // Status for classroom
                    $this->render_status_badge($classroom);
                    
                    echo '</td>';
                    echo '<td>';
                    
                    // Expiration for classroom
                    if (!empty($classroom['subscription_end'])) {
                        echo esc_html(date_i18n(get_option('date_format'), strtotime($classroom['subscription_end'])));
                        
                        if ($classroom['days_remaining'] > 0) {
                            echo '<div class="bzw-membership-details">';
                            echo esc_html($classroom['days_remaining']) . ' days remaining';
                            echo '</div>';
                        } else {
                            echo '<div class="bzw-membership-details">Expired</div>';
                        }
                    } else {
                        echo '<span class="bzw-membership-details">No expiration date set</span>';
                    }
                    
                    echo '</td>';
                    echo '<td>';
                    
                    // Actions for classroom
                    echo '<div class="bzw-membership-actions">';
                    echo '<a href="' . esc_url($classroom['permalink']) . '">View Classroom</a>';
                    
                    // Add renew button if subscription is expired or expiring soon
                    if (isset($classroom['subscription_status']) && ($classroom['subscription_status'] === 'expired' || $classroom['days_remaining'] <= 30)) {
                        echo '<a href="#" class="bzw-renew-subscription" 
                            data-group-id="' . esc_attr($classroom['id']) . '" 
                            data-group-name="' . esc_attr($classroom['name']) . '" 
                            data-group-type="classroom" 
                            data-school-id="' . esc_attr($classroom['school_id'] ? $classroom['school_id'] : 0) . '"
                            data-subscription-end="' . esc_attr($classroom['subscription_end']) . '">Renew</a>';
                    }
                    
                    // Hidden debug comment with status
                    echo '<!-- Classroom DB Status: ' . (isset($classroom['subscription_status']) ? esc_html($classroom['subscription_status']) : 'not set') . ' -->';
                    
                    echo '</div>';
                    
                    echo '</td>';
                    echo '</tr>';
                }
                
                echo '</tbody>';
                echo '</table>';
            } else {
                echo '<div class="bzw-membership-no-items">No classrooms found.</div>';
            }
        }
        
        echo '</div>';
        
        return ob_get_clean();
    }
    
    /**
     * Render a status badge for a membership
     *
     * @param array $item The membership item data
     */
    private function render_status_badge($item) {
        $status_class = 'bzw-status-active';
        $status_text = 'Active';
        $db_status = '';
        
        // Check the database status first
        if (isset($item['subscription_status'])) {
            $db_status = $item['subscription_status'];
            
            // If database explicitly says "expired", use that
            if ($db_status === 'expired') {
                $status_class = 'bzw-status-expired';
                $status_text = 'Expired';
            }
        }
        
        // Calculate status based on date if no explicit DB status is set
        if (!empty($item['subscription_end']) && $db_status !== 'expired') {
            if ($item['days_remaining'] === 0) {
                $status_class = 'bzw-status-expired';
                $status_text = 'Expired';
                
                // Also update the status in the item for consistency
                $item['status'] = 'expired';
            } elseif ($item['days_remaining'] <= 30) {
                $status_class = 'bzw-status-expiring';
                $status_text = 'Expiring Soon';
                
                // Also update the status in the item for consistency
                $item['status'] = 'expiring_soon';
            }
        }
        
        // Add a debug comment to help troubleshoot
        echo '<!-- Calculated Status: ' . $status_text . ', DB Status: ' . $db_status . ', Days Remaining: ' . (isset($item['days_remaining']) ? $item['days_remaining'] : 'N/A') . ' -->';
        
        echo '<span class="bzw-membership-status ' . esc_attr($status_class) . '">' . esc_html($status_text) . '</span>';
    }
    
    /**
     * Get the days remaining until a subscription expires
     *
     * @param string $subscription_end The subscription end date
     * @return int The number of days remaining (0 if expired)
     */
    private function get_days_remaining($subscription_end) {
        if (empty($subscription_end)) {
            return 999; // No expiration date set
        }
        
        $now = current_time('timestamp');
        $end = strtotime($subscription_end);
        
        // Calculate days remaining
        $days_remaining = ceil(($end - $now) / (60 * 60 * 24));
        
        return max(0, $days_remaining);
    }
    
    /**
     * Get the school ID for a classroom
     *
     * @param int $classroom_id The classroom group ID
     * @return int|false The school group ID or false if not found
     */
    private function get_classroom_school_id($classroom_id) {
        global $wpdb;
        
        // Try to get parent_id from groups table first
        $parent_id = $wpdb->get_var($wpdb->prepare(
            "SELECT parent_id FROM {$wpdb->prefix}bp_groups WHERE id = %d",
            $classroom_id
        ));
        
        if (!empty($parent_id)) {
            return $parent_id;
        }
        
        // If no parent_id, check the metadata for school_id
        $school_id = groups_get_groupmeta($classroom_id, 'school_id', true);
        
        if (!empty($school_id)) {
            return $school_id;
        }
        
        return false;
    }
    
    /**
     * Render a classroom row in the membership table
     *
     * @param array $classroom The classroom data
     * @return void
     */
    private function render_classroom_row($classroom) {
        // Add class for expired subscriptions
        $row_class = '';
        if (isset($classroom['subscription_status']) && $classroom['subscription_status'] === 'expired') {
            $row_class = ' class="bzw-expired-subscription"';
        }
        
        echo '<tr' . $row_class . '>';
        
        // Classroom name
        echo '<td>';
        echo esc_html($classroom['name']);
        echo '</td>';
        
        // Program
        echo '<td>';
        echo esc_html($classroom['program']);
        echo '</td>';
        
        // Status
        echo '<td>';
        $this->render_status_badge($classroom);
        echo '</td>';
        
        // Expiration
        echo '<td>';
        if (!empty($classroom['subscription_end'])) {
            echo esc_html(date_i18n(get_option('date_format'), strtotime($classroom['subscription_end'])));
            
            if ($classroom['days_remaining'] > 0) {
                echo '<div class="bzw-membership-details">';
                echo esc_html($classroom['days_remaining']) . ' days remaining';
                echo '</div>';
            } else {
                echo '<div class="bzw-membership-details">Expired</div>';
            }
        } else {
            echo '<span class="bzw-membership-details">No expiration date set</span>';
        }
        echo '</td>';
        
        // Actions
        echo '<td>';
        echo '<div class="bzw-membership-actions">';
        echo '<a href="' . esc_url($classroom['permalink']) . '">View Classroom</a>';
        
        // Add renew button if subscription is expired or expiring soon
        if (isset($classroom['subscription_status']) && ($classroom['subscription_status'] === 'expired' || $classroom['days_remaining'] <= 30)) {
            echo '<a href="#" class="bzw-renew-subscription" 
                data-group-id="' . esc_attr($classroom['id']) . '" 
                data-group-name="' . esc_attr($classroom['name']) . '" 
                data-group-type="classroom" 
                data-school-id="' . esc_attr($classroom['school_id'] ? $classroom['school_id'] : 0) . '"
                data-subscription-end="' . esc_attr($classroom['subscription_end']) . '">Renew</a>';
        }
        
        // Hidden debug comment with status
        echo '<!-- Classroom DB Status: ' . (isset($classroom['subscription_status']) ? esc_html($classroom['subscription_status']) : 'not set') . ' -->';
        
        echo '</div>';
        echo '</td>';
        
        echo '</tr>';
    }
}

// Initialize the class
BZW_Membership_Table::get_instance();
