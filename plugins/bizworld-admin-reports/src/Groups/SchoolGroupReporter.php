<?php
declare(strict_types=1);

namespace BizWorld\AdminReports\Groups;

if (!defined('ABSPATH')) {
    exit;
}

use BizWorld\AdminReports\DataHandlers\DataFetcher;
use BizWorld\AdminReports\DataHandlers\DataFormatter;

/**
 * School Group Reporter
 *
 * Handles reporting for school groups.
 *
 * @package    BizWorld_Admin_Reports
 * @subpackage BizWorld_Admin_Reports/Groups
 */
class SchoolGroupReporter {
    /**
     * Instance of this class
     *
     * @var self|null
     */
    private static ?self $instance = null;

    /**
     * Data Fetcher instance
     *
     * @var DataFetcher
     */
    private DataFetcher $data_fetcher;

    /**
     * Data Formatter instance
     *
     * @var DataFormatter
     */
    private DataFormatter $data_formatter;

    /**
     * Get class instance | singleton pattern
     *
     * @return self
     */
    public static function get_instance(): self {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Initialize the class
     *
     * @return void
     */
    public function init(): void {
        $this->data_fetcher = DataFetcher::get_instance();
        $this->data_formatter = DataFormatter::get_instance();
    }

    /**
     * Get school groups
     *
     * @param string $order_by Field to order by.
     * @param string $order    Order direction (asc or desc).
     * @return array School groups.
     */
    public function get_school_groups(string $order_by = 'name', string $order = 'asc'): array {
        return $this->data_fetcher->get_school_groups($order_by, $order);
    }

    /**
     * Get school profile types
     *
     * @param int $school_id School ID.
     * @return array Profile types for the school.
     */
    public function get_school_profile_types(int $school_id): array {
        $profile_types_data = $this->data_fetcher->get_group_members_by_profile_type($school_id);
        
        // Get total members
        $total_members = 0;
        foreach ($profile_types_data as &$type_data) {
            $total_members += $type_data['count'];
            $type_data['total'] = $total_members; // Will be used for percentage calculation
        }
        
        return $this->data_formatter->format_profile_types_data($profile_types_data);
    }

    /**
     * Get school stats
     *
     * @return array School stats.
     */
    public function get_school_stats(): array {
        $total_schools = $this->data_fetcher->get_total_school_groups();
        $total_members = $this->data_fetcher->get_total_school_members();
        
        // Get total students and teachers
        $total_students = 0;
        $total_teachers = 0;
        $total_classrooms = 0;
        $total_students_in_classrooms = 0;
        $total_educators_in_classrooms = 0;
        $schools_with_classrooms = 0;
        
        $schools = $this->data_fetcher->get_school_groups();
        
        // Find largest school and calculate totals
        $largest_school = null;
        $largest_members = 0;
        $largest_students = 0;
        
        foreach ($schools as $school) {
            $school_id = (int) $school->id;
            $students_count = $this->data_fetcher->get_school_students_count($school_id);
            $teachers_count = $this->data_fetcher->get_school_teachers_count($school_id);
            $classrooms = $this->data_fetcher->get_school_classrooms($school_id);
            $classroom_count = count($classrooms);
            
            $total_students += $students_count;
            $total_teachers += $teachers_count;
            $total_classrooms += $classroom_count;
            
            // Calculate classroom student and educator totals
            if ($classroom_count > 0) {
                $schools_with_classrooms++;
                
                foreach ($classrooms as $classroom) {
                    $classroom_id = (int) $classroom->id;
                    $profile_types = $this->data_fetcher->get_group_members_by_profile_type($classroom_id);
                    
                    $total_students_in_classrooms += isset($profile_types['student']) ? $profile_types['student']['count'] : 0;
                    $total_educators_in_classrooms += isset($profile_types['educator']) ? $profile_types['educator']['count'] : 0;
                }
            }
            
            if ((int) $school->total_member_count > $largest_members) {
                $largest_members = (int) $school->total_member_count;
                $largest_students = $students_count;
                $largest_school = [
                    'name' => $school->name,
                    'members' => $largest_members,
                    'students' => $largest_students,
                ];
            }
        }
        
        // Calculate averages
        $avg_students_per_classroom = $total_classrooms > 0 ? round($total_students_in_classrooms / $total_classrooms, 1) : 0;
        $avg_educators_per_classroom = $total_classrooms > 0 ? round($total_educators_in_classrooms / $total_classrooms, 1) : 0;
        $avg_classrooms_per_school = $total_schools > 0 ? round($total_classrooms / $total_schools, 1) : 0;
        
        $stats = [
            'total_schools' => $total_schools,
            'total_members' => $total_members,
            'total_students' => $total_students,
            'total_teachers' => $total_teachers,
            'total_classrooms' => $total_classrooms,
            'avg_students_per_classroom' => $avg_students_per_classroom,
            'avg_educators_per_classroom' => $avg_educators_per_classroom,
            'avg_classrooms_per_school' => $avg_classrooms_per_school,
            'largest_school' => $largest_school,
        ];
        
        return $this->data_formatter->format_school_stats($stats);
    }

    /**
     * Get detailed school report
     *
     * @param int $school_id School ID.
     * @return array Detailed school report.
     */
    public function get_school_report(int $school_id): array {
        // Get school group
        $school = groups_get_group($school_id);
        
        // Get profile types
        $profile_types = $this->get_school_profile_types($school_id);
        
        // Get classrooms for this school
        $classrooms = $this->data_fetcher->get_school_classrooms($school_id);
        
        // Get student and teacher counts
        $students_count = $this->data_fetcher->get_school_students_count($school_id);
        $teachers_count = $this->data_fetcher->get_school_teachers_count($school_id);
        
        // Get LearnDash data if available
        $ld_group_id = $this->data_fetcher->get_learndash_group_id($school_id);
        $learndash_data = [];
        
        if ($ld_group_id) {
            $courses = $this->data_fetcher->get_group_courses($school_id);
            $course_data = [];
            
            foreach ($courses as $course_id) {
                $course_data[] = [
                    'id' => $course_id,
                    'title' => get_the_title($course_id),
                    'permalink' => get_permalink($course_id),
                ];
            }
            
            $learndash_data = [
                'ld_group_id' => $ld_group_id,
                'courses' => $course_data,
            ];
        }
        
        // Get district information from WooCommerce order
        $district = groups_get_groupmeta($school_id, 'school_state_full', true);

        if( empty($district) ) {
            $district = 'Unknown';
        }
        $order_id = groups_get_groupmeta($school_id, 'order_id', true);
        
        if ($order_id && function_exists('wc_get_order')) {
            $order = wc_get_order($order_id);
            if ($order) {
                $state = $order->get_billing_state();
                if (!empty($state)) {
                    // Use our custom method to get the full state name
                    $district = $this->get_full_state_name($state);
                }
            }
        }
        
        // Get subscription end date instead of calculating performance
        $subscription_end = groups_get_groupmeta($school_id, 'subscription_end', true);
        $subscription_status = groups_get_groupmeta($school_id, 'subscription_status', true);
        
        // Format subscription information
        $membership_end_date = '';
        if (!empty($subscription_end)) {
            $membership_end_date = date_i18n(get_option('date_format'), strtotime($subscription_end));
            
            // Calculate days remaining
            $days_remaining = (strtotime($subscription_end) - time()) / DAY_IN_SECONDS;
            
            // Format for display
            if ($days_remaining < 0) {
                $subscription_status = 'expired';
            }
        }
        
        // Return report
        return [
            'id' => (int) $school->id,
            'name' => $school->name,
            'description' => wp_strip_all_tags($school->description),
            'total_members' => (int) $school->total_member_count,
            'total_students' => $students_count,
            'total_teachers' => $teachers_count,
            'total_classes' => count($classrooms),
            'url' => bp_get_group_permalink($school),
            'district' => $district,
            'order_id' => $order_id ? (int) $order_id : 0,
            'membership_end_date' => $membership_end_date,
            'subscription_status' => $subscription_status,
            'classrooms' => array_map(function($classroom) {
                return [
                    'id' => (int) $classroom->id,
                    'name' => $classroom->name,
                    'member_count' => (int) $classroom->total_member_count
                ];
            }, $classrooms),
            'date_created' => date_i18n(get_option('date_format'), strtotime($school->date_created)),
            'learndash' => $learndash_data,
        ];
    }
    
    /**
     * Get course progress for a school
     *
     * @param int $school_id School ID
     * @param int $course_id Course ID
     * @return array|WP_Error Course progress data
     */
    public function get_school_course_progress(int $school_id, int $course_id) {
        return $this->data_fetcher->get_group_lesson_progress($school_id, $course_id);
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
}
