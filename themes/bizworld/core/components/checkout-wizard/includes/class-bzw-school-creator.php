<?php
/**
 * School Creator Class
 * 
 * Handles the creation and setup of school groups in BuddyPress.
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
 * School class for creating and managing schools
 * 
 * @since 1.0.0
 */
class BZW_School_Creator {
    /**
     * The school ID after creation
     * 
     * @var int
     */
    private $school_id;
    
    /**
     * The name of the school
     * 
     * @var string
     */
    private $school_name;
    
    /**
     * The sanitized slug for the school
     * 
     * @var string
     */
    private $school_slug;
    
    /**
     * School trigram (3-letter code)
     * 
     * @var string
     */
    private $school_trigram;
    
    /**
     * Current school year
     * 
     * @var string
     */
    private $this_year;
    
    /**
     * Program SKU
     * 
     * @var string
     */
    private $program;
    
    /**
     * Program name
     * 
     * @var string
     */
    private $program_name;

    /**
     * State (US state or region)
     *
     * @var string
     */
    private $state;
    
    /**
     * Constructor
     *
     * @since 1.0.0
     * @param string $school_name The name of the school
     * @param string $program The program SKU
     * @param string $program_name The program name
     * @param string $state The state (optional) - From WooCommerce billing state
     */
    public function __construct($school_name, $program, $program_name = '', $state = '') {
        $this->school_name = $school_name;
        $this->school_slug = sanitize_title_with_dashes($school_name);
        $this->school_trigram = function_exists('generate_school_trigram') ? generate_school_trigram($school_name) : '';
        $this->this_year = get_option('school_year');
        $this->program = $program;
        $this->program_name = $program_name;
        $this->state = $state;
    }
    
    /**
     * Create the school if it doesn't already exist
     * 
     * @since 1.0.0
     * @return int|WP_Error The school ID or an error object
     */
    public function create() {
        // Check if school already exists
        $existing_school_id = BP_Groups_Group::group_exists($this->school_slug);
        if ($existing_school_id) {
            $this->school_id = $existing_school_id;
            
            // Add administrators to existing school
            $this->add_administrators_to_school();
            
            return $this->school_id;
        }
        
        // Create school group
        $this->school_id = groups_create_group([
            'name' => $this->school_name,
            'slug' => groups_check_slug($this->school_slug),
            'status' => 'hidden',
        ]);
        
        if (!$this->school_id) {
            return new WP_Error('school_creation_failed', __('Failed to create school', 'bzw-theme'));
        }
        
        $this->setup_school_metadata();
        $this->setup_school_type();
        $this->setup_school_programs();
        $this->add_administrators_to_school();
        
        error_log('School created: ' . $this->school_id);
        return $this->school_id;
    }
    
    /**
     * Setup school metadata
     *
     * @since 1.0.0
     * @return void
     */
    private function setup_school_metadata() {
        // Get LearnDash school ID
        $args = array(
            'meta_query' => array(
                array(
                    'key' => '_sync_group_id',
                    'value' => $this->school_id
                )
            ),
            'post_type' => 'groups',
            'post_status' => 'publish',
            'posts_per_page' => -1
        );

        $bb_ecole_groupid = get_posts($args);
        if (!empty($bb_ecole_groupid)) {
            $ld_school_id = $bb_ecole_groupid[0]->ID;
            
            // Create school code
            $base_code = $this->school_trigram . $ld_school_id . $this->school_slug;
            $school_code = substr(md5($base_code), 0, 10);
            
            // Add school metadata
            groups_update_groupmeta($this->school_id, 'invite_status', 'admins');
            groups_update_groupmeta($this->school_id, 'school_trigram', $this->school_trigram);
            groups_update_groupmeta($this->school_id, 'school_code', $school_code);
            groups_update_groupmeta($this->school_id, 'school_creation_year', $this->this_year);
            groups_update_groupmeta($this->school_id, 'school_type', 'regular_school');
            groups_update_groupmeta($this->school_id, 'collection_type', 'regular_school');
            groups_update_groupmeta($this->school_id, 'school_name', $this->school_name);
            
            // Add program information
            groups_update_groupmeta($this->school_id, 'program_sku', $this->program);
            groups_update_groupmeta($this->school_id, 'program_name', isset($this->program_name) ? $this->program_name : '');
            groups_update_groupmeta($this->school_id, 'purchase_date', date('Y-m-d H:i:s'));
            
            // Note: Subscriptions are now handled at the classroom level, not the school level

            // Save state as group meta if provided
            if (!empty($this->state)) {
                groups_update_groupmeta($this->school_id, 'school_state', $this->state);
                // Also save full state name
                $full_state_name = $this->get_full_state_name($this->state);
                groups_update_groupmeta($this->school_id, 'school_state_full', $full_state_name);
            }
            
            // Add current school year
            $current_year = date('Y');
            $next_year = $current_year + 1;
            $school_year = "$current_year-$next_year";
            groups_update_groupmeta($this->school_id, 'school_year', $school_year);
            
            // Update LearnDash post
            wp_update_post(array(
                'ID' => $ld_school_id,
                'post_name' => $this->school_slug,
            ));
        }
    }
    
    /**
     * Setup school type
     *
     * @since 1.0.0
     * @return void
     */
    private function setup_school_type() {
        $gptypeargs = array(
            'meta_query' => array(
                array(
                    'key' => '_bp_group_type_key',
                    'value' => 'bzw-school'
                )
            ),
            'post_type' => 'bp-group-type',
            'post_status' => 'publish',
            'posts_per_page' => -1
        );

        $grptypepost = get_posts($gptypeargs);

        if (!empty($grptypepost)) {
            $gptypepostid = $grptypepost[0]->ID;
            $gptypeslug = get_post_meta($gptypepostid, '_bp_group_type_key', true);
            bp_groups_set_group_type($this->school_id, 'bzw-school');
        }
    }
    
    /**
     * Setup school programs
     *
     * @since 1.0.0
     * @return void
     */
    private function setup_school_programs() {
        if (!empty($this->program)) {
            // Get program name from group type
            $group_type_args = array(
                'meta_query' => array(
                    array(
                        'key' => '_bp_group_type_key',
                        'value' => $this->program,
                    ),
                ),
                'post_type' => 'bp-group-type',
                'post_status' => 'publish',
                'posts_per_page' => -1,
            );

            $group_type_post = get_posts($group_type_args);
            if (!empty($group_type_post)) {
                $program_name = $group_type_post[0]->post_title;
                $programs_to_save = array(
                    array(
                        'key' => $this->program,
                        'label' => $program_name
                    )
                );
                groups_update_groupmeta($this->school_id, 'school_programs', $programs_to_save);
            }
        }
    }
    
    /**
     * Get the school ID
     *
     * @since 1.0.0
     * @return int The school ID
     */
    public function get_id() {
        return $this->school_id;
    }
    
    /**
     * Get the school slug
     *
     * @since 1.0.0
     * @return string The school slug
     */
    public function get_slug() {
        return $this->school_slug;
    }
    
    /**
     * Get the school trigram
     *
     * @since 1.0.0
     * @return string The school trigram
     */
    public function get_trigram() {
        return $this->school_trigram;
    }
    
    /**
     * Convert state abbreviation to full state name
     *
     * @since 1.0.0
     * @param string $state_abbr The state abbreviation (e.g. 'VT')
     * @return string The full state name (e.g. 'Vermont')
     */
    private function get_full_state_name($state_abbr) {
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
    
    /**
     * Add all WordPress administrators to the school group
     *
     * @since 1.0.0
     * @return void
     */
    private function add_administrators_to_school() {
        // Get all administrator users
        $admin_users = get_users([
            'role' => 'administrator',
            'fields' => 'ID'
        ]);
        
        if (empty($admin_users)) {
            error_log("No administrators found to add to school group");
            return;
        }
        
        $log_function = function_exists('bzw_log') ? 'bzw_log' : function($message, $title = '') {
            error_log(($title ? "[$title] " : '') . $message);
        };
        
        $log_function("Adding " . count($admin_users) . " administrators to school {$this->school_id}", "SCHOOL_ACCESS");
        
        foreach ($admin_users as $admin_id) {
            // Add admin to school group
            if (!groups_is_user_member($admin_id, $this->school_id)) {
                $school_result = groups_join_group($this->school_id, $admin_id);
                if ($school_result) {
                    groups_promote_member($admin_id, $this->school_id, 'admin');
                    $log_function("Added admin ID {$admin_id} to school {$this->school_id}", "SCHOOL_ACCESS");
                } else {
                    $log_function("Failed to add admin ID {$admin_id} to school {$this->school_id}", "SCHOOL_ACCESS");
                }
            } else {
                // If they're already a member but not an admin, make sure they are an admin
                if (!groups_is_user_admin($admin_id, $this->school_id)) {
                    groups_promote_member($admin_id, $this->school_id, 'admin');
                    $log_function("Promoted existing admin ID {$admin_id} to admin of school {$this->school_id}", "SCHOOL_ACCESS");
                }
            }
        }
    }
}
