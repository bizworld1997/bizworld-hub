<?php
declare(strict_types=1);

namespace BizWorld\AdminReports\Groups;

if (!defined('ABSPATH')) {
    exit;
}

use BizWorld\AdminReports\DataHandlers\DataFetcher;
use BizWorld\AdminReports\DataHandlers\DataFormatter;

/**
 * Program Group Reporter
 *
 * Handles reporting for program groups.
 *
 * @package    BizWorld_Admin_Reports
 * @subpackage BizWorld_Admin_Reports/Groups
 */
class ProgramGroupReporter {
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
     * Get all program groups
     *
     * @param string $order_by Order by field.
     * @param string $order Order direction.
     * @return array
     */
    public function get_program_groups(string $order_by = 'name', string $order = 'asc'): array {
        return $this->data_fetcher->get_program_groups($order_by, $order);
    }

    /**
     * Get program stats for all programs
     *
     * @return array
     */
    public function get_program_stats(): array {
        $programs = $this->data_fetcher->get_program_groups();
        
        $stats = [
            'total_programs' => 0,
            'total_classrooms' => 0,
            'total_students' => 0,
            'total_teachers' => 0,
            'total_members' => 0,
            'average_classrooms_per_program' => 0,
            'average_students_per_program' => 0,
            'average_teachers_per_program' => 0,
            'average_members_per_program' => 0,
            'average_students_per_classroom' => 0,
            'average_teachers_per_classroom' => 0,
            'largest_program' => [
                'name' => '',
                'classrooms' => 0,
                'members' => 0,
                'students' => 0
            ]
        ];

        if (empty($programs)) {
            return $stats;
        }

        $total_student_count = 0;
        $total_teacher_count = 0;
        $total_classroom_count = 0;
        $total_member_count = 0;
        $largest_program_data = ['name' => '', 'classrooms' => 0, 'members' => 0, 'students' => 0];

        foreach ($programs as $program) {
            // Get child classrooms for this program
            $classrooms = $this->data_fetcher->get_child_groups($program->id);
            $classroom_count = count($classrooms);
            $total_classroom_count += $classroom_count;

            // Get members for this program (all profile types)
            $program_members = $this->data_fetcher->get_group_users($program->id);
            $program_member_count = count($program_members);
            // $total_member_count += $program_member_count;

            // Get student and teacher counts from classrooms
            $program_students = 0;
            $program_teachers = 0;
            
            foreach ($classrooms as $classroom) {
                $classroom_members = $this->data_fetcher->get_group_members_by_profile_type($classroom->id);
                
                if (isset($classroom_members['student'])) {
                    $program_students += $classroom_members['student']['count'];
                }
                // Check for both 'teacher' and 'educator' member types
                if (isset($classroom_members['teacher'])) {
                    $program_teachers += $classroom_members['teacher']['count'];
                }
                if (isset($classroom_members['educator'])) {
                    $program_teachers += $classroom_members['educator']['count'];
                }
            }

            // Also get direct program members by profile type
            $program_profile_types = $this->data_fetcher->get_group_members_by_profile_type($program->id);
            
            // Add direct program students and teachers
            if (isset($program_profile_types['student'])) {
                $program_students += $program_profile_types['student']['count'];
            }
            if (isset($program_profile_types['teacher'])) {
                $program_teachers += $program_profile_types['teacher']['count'];
            }
            if (isset($program_profile_types['educator'])) {
                $program_teachers += $program_profile_types['educator']['count'];
            }

            $total_student_count += $program_students;
            $total_teacher_count += $program_teachers;

            // Check if this is the largest program (by classroom count)
            if ($classroom_count > $largest_program_data['classrooms']) {
                $largest_program_data = [
                    'name' => $program->name,
                    'classrooms' => $classroom_count,
                    'members' => $program_member_count,
                    'students' => $program_students
                ];
            }
        }

        $program_count = count($programs);
        
        $stats['total_programs'] = $program_count;
        $stats['total_classrooms'] = $total_classroom_count;
        $stats['total_students'] = $total_student_count;
        $stats['total_teachers'] = $total_teacher_count;
        $stats['total_members'] = $total_student_count + $total_teacher_count;
        $stats['average_classrooms_per_program'] = $program_count > 0 ? round($total_classroom_count / $program_count, 2) : 0;
        $stats['average_students_per_program'] = $program_count > 0 ? round($total_student_count / $program_count, 2) : 0;
        $stats['average_teachers_per_program'] = $program_count > 0 ? round($total_teacher_count / $program_count, 2) : 0;
        $stats['average_members_per_program'] = $program_count > 0 ? round($total_member_count / $program_count, 2) : 0;
        $stats['average_students_per_classroom'] = $total_classroom_count > 0 ? round($total_student_count / $total_classroom_count, 2) : 0;
        $stats['average_teachers_per_classroom'] = $total_classroom_count > 0 ? round($total_teacher_count / $total_classroom_count, 2) : 0;
        $stats['largest_program'] = $largest_program_data;

        return $this->data_formatter->format_program_stats($stats);
    }

    /**
     * Get detailed program report for a specific program
     *
     * @param int $program_id Program ID.
     * @return array|null
     */
    public function get_program_report(int $program_id): ?array {
        $program = groups_get_group($program_id);
        
        if (!$program) {
            return null;
        }

        // Get child classrooms
        $classrooms = $this->data_fetcher->get_child_groups($program_id);
        
        // If no classrooms found via meta, try to find them by another method
        if (empty($classrooms)) {
            
            // Log group meta values to see what we have
            $all_meta = groups_get_groupmeta($program_id);
            
            // Look for groups with similar name pattern
            global $wpdb;
            $program_name = $program->name;
            $similar_groups = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT * FROM {$wpdb->prefix}bp_groups 
                    WHERE name LIKE %s OR name LIKE %s
                    LIMIT 10",
                    $program_name . " - %",
                    "% - " . $program_name
                )
            );
            
            if (!empty($similar_groups)) {
                foreach ($similar_groups as $group) {
                    $classrooms[] = groups_get_group((int) $group->id);
                }
            }
            
            // Look for any other meta keys that might indicate a parent-child relationship
            $potential_meta_keys = ['group_parent_id', 'parent', 'bp_group_hierarchy_parent_id', 'parent_group', 'nested_group_parent_id'];
            
            foreach ($potential_meta_keys as $meta_key) {
                $child_groups = $wpdb->get_results(
                    $wpdb->prepare(
                        "SELECT g.* FROM {$wpdb->prefix}bp_groups g
                        JOIN {$wpdb->prefix}bp_groups_groupmeta gm ON g.id = gm.group_id
                        WHERE gm.meta_key = %s AND gm.meta_value = %d
                        LIMIT 10",
                        $meta_key,
                        $program_id
                    )
                );
                
                if (!empty($child_groups)) {
                    foreach ($child_groups as $group) {
                        $classrooms[] = groups_get_group((int) $group->id);
                    }
                }
            }
            
            // Also check if there's a 'groups' meta that contains a list of classroom IDs
            $groups_meta = groups_get_groupmeta($program_id, 'groups');
            if ($groups_meta && is_array($groups_meta)) {
                foreach ($groups_meta as $group_id) {
                    $classrooms[] = groups_get_group((int) $group_id);
                }
            }
        }
        
        // Get subscription data
        $subscription_end = groups_get_groupmeta($program_id, 'subscription_end_date');
        $subscription_status = groups_get_groupmeta($program_id, 'subscription_status');
        
        // Get program members and their profile types
        $program_members = $this->data_fetcher->get_group_users($program_id);
        $program_profile_types = $this->data_fetcher->get_group_members_by_profile_type($program_id);
        
        // Direct program counts
        $program_direct_students = isset($program_profile_types['student']) ? $program_profile_types['student']['count'] : 0;
        
        // Check for both 'teacher' and 'educator' member types
        $program_direct_teachers = 0;
        if (isset($program_profile_types['teacher'])) {
            $program_direct_teachers += $program_profile_types['teacher']['count'];
        }
        if (isset($program_profile_types['educator'])) {
            $program_direct_teachers += $program_profile_types['educator']['count'];
        }
        
        $program_direct_members = count($program_members);
        
        // Calculate totals from classrooms
        $classroom_students = 0;
        $classroom_teachers = 0;
        $classroom_members = 0;
        
        foreach ($classrooms as $classroom) {
            $classroom_profile_types = $this->data_fetcher->get_group_members_by_profile_type($classroom->id);
            $classroom_user_count = count($this->data_fetcher->get_group_users($classroom->id));
            $classroom_members += $classroom_user_count;
            
            if (isset($classroom_profile_types['student'])) {
                $classroom_students += $classroom_profile_types['student']['count'];
            }
            
            // Check for both 'teacher' and 'educator' in classrooms
            if (isset($classroom_profile_types['teacher'])) {
                $classroom_teachers += $classroom_profile_types['teacher']['count'];
            }
            if (isset($classroom_profile_types['educator'])) {
                $classroom_teachers += $classroom_profile_types['educator']['count'];
            }
        }

        $report = [
            'id' => $program->id,
            'name' => $program->name,
            'description' => $program->description,
            'date_created' => $program->date_created,
            'total_classrooms' => count($classrooms),
            // Direct program counts
            'program_students' => $program_direct_students,
            'program_teachers' => $program_direct_teachers,
            'program_members' => $program_direct_members,
            // Classroom totals
            'classroom_students' => $classroom_students,
            'classroom_teachers' => $classroom_teachers,
            'classroom_members' => $classroom_members,
            // Combined totals
            'total_students' => $program_direct_students + $classroom_students,
            'total_teachers' => $program_direct_teachers + $classroom_teachers,
            'total_members' => $program_direct_members + $classroom_members,
            // Other data
            'membership_end_date' => $subscription_end,
            'subscription_status' => $subscription_status,
            'url' => bp_get_group_permalink($program),
            'classrooms' => []
        ];

        // Add classroom details
        foreach ($classrooms as $classroom) {
            $classroom_members = $this->data_fetcher->get_group_members_by_profile_type($classroom->id);
            
            // Calculate teacher count for this classroom (teacher + educator + admins/mods)
            $teacher_count = 0;
            if (isset($classroom_members['teacher'])) {
                $teacher_count += $classroom_members['teacher']['count'];
            }
            if (isset($classroom_members['educator'])) {
                $teacher_count += $classroom_members['educator']['count'];
            }
            
            // Get classroom subscription information
            $classroom_subscription_end = groups_get_groupmeta($classroom->id, 'subscription_end', true);
            $classroom_subscription_status = groups_get_groupmeta($classroom->id, 'subscription_status', true);
            
            // Get state/district information from WooCommerce order
            $district = 'Unknown';
            $group_creator_id = $classroom->creator_id;
            if ($group_creator_id) {
                $orders = wc_get_orders(['customer' => $group_creator_id, 'limit' => 1]);
                if (!empty($orders)) {
                    $order = $orders[0];
                    $state = $order->get_billing_state();
                    if (!empty($state)) {
                        // Use our custom method to get the full state name
                        $district = $this->get_full_state_name($state);
                    }
                }
            }
            
            // Format subscription information
            $membership_end_date = '';
            $subscription_css_class = '';
            if (!empty($classroom_subscription_end)) {
                $membership_end_date = date_i18n(get_option('date_format'), strtotime($classroom_subscription_end));
                
                // Calculate days remaining
                $days_remaining = (strtotime($classroom_subscription_end) - time()) / DAY_IN_SECONDS;
                
                // Format for display and CSS class
                if ($days_remaining < 0) {
                    $subscription_css_class = 'expired';
                } elseif ($days_remaining <= 30) {
                    $subscription_css_class = 'expiring-soon';
                } else {
                    $subscription_css_class = 'active';
                }
            } else {
                $membership_end_date = 'Not set';
                $subscription_css_class = 'no-subscription';
            }
            
            $classroom_data = [
                'id' => $classroom->id,
                'name' => $classroom->name,
                'student_count' => $classroom_members['student']['count'] ?? 0,
                'teacher_count' => $teacher_count,
                'district' => $district,
                'membership_end_date' => $membership_end_date,
                'subscription_status' => $subscription_css_class,
                'url' => bp_get_group_permalink($classroom)
            ];
            
            $report['classrooms'][] = $classroom_data;
        }

        return $report;
    }

    /**
     * Get program stats for a specific program
     *
     * @param int $program_id Program ID.
     * @return array
     */
    public function get_single_program_stats(int $program_id): array {
        $program_report = $this->get_program_report($program_id);
        
        if (!$program_report) {
            return [];
        }

        $stats = [
            'program_name' => $program_report['name'],
            'total_classrooms' => $program_report['total_classrooms'],
            'total_students' => $program_report['total_students'],
            'total_teachers' => $program_report['total_teachers'],
            'total_members' => $program_report['total_members'],
            'average_students_per_classroom' => $program_report['total_classrooms'] > 0 ? 
                round($program_report['total_students'] / $program_report['total_classrooms'], 2) : 0,
            'average_teachers_per_classroom' => $program_report['total_classrooms'] > 0 ? 
                round($program_report['total_teachers'] / $program_report['total_classrooms'], 2) : 0,
            'largest_classroom' => [
                'name' => '',
                'students' => 0,
                'teachers' => 0
            ]
        ];

        // Find largest classroom
        $largest_classroom = ['name' => '', 'students' => 0, 'teachers' => 0];
        foreach ($program_report['classrooms'] as $classroom) {
            if ($classroom['student_count'] > $largest_classroom['students']) {
                $largest_classroom = [
                    'name' => $classroom['name'],
                    'students' => $classroom['student_count'],
                    'teachers' => $classroom['teacher_count']
                ];
            }
        }
        
        $stats['largest_classroom'] = $largest_classroom;

        return $this->data_formatter->format_single_program_stats($stats);
    }

    /**
     * Get program profile types
     *
     * @param int $program_id Program ID.
     * @return array
     */
    public function get_program_profile_types(int $program_id): array {
        return $this->data_fetcher->get_group_members_by_profile_type($program_id);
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
