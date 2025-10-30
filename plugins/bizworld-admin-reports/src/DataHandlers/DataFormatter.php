<?php
declare(strict_types=1);

namespace BizWorld\AdminReports\DataHandlers;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Data Formatter
 *
 * Handles formatting data for display.
 *
 * @package    BizWorld_Admin_Reports
 * @subpackage BizWorld_Admin_Reports/DataHandlers
 */
class DataFormatter {
    /**
     * Instance of this class
     *
     * @var self|null
     */
    private static ?self $instance = null;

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
        // Initialize any required functionality
    }

    /**
     * Format schools data
     *
     * @param array $schools Schools data
     * @return array Formatted schools data
     */
    public function format_schools_data(array $schools): array {
        $formatted_schools = [];
        
        foreach ($schools as $school) {
            // Get detailed school report
            $school_reporter = \BizWorld\AdminReports\Groups\SchoolGroupReporter::get_instance();
            $school_report = $school_reporter->get_school_report((int) $school->id);
            
            $formatted_schools[] = [
                'id' => (int) $school->id,
                'name' => esc_html($school->name),
                'total_members' => (int) $school->total_member_count,
                'total_students' => (int) $school_report['total_students'],
                'total_teachers' => (int) $school_report['total_teachers'],
                'total_classes' => (int) $school_report['total_classes'],
                'performance' => (int) $school_report['performance'],
                'district' => $school_report['district'],
                'date_created' => date_i18n(get_option('date_format'), strtotime($school->date_created)),
                'classrooms' => $school_report['classrooms'],
                'profile_types' => $school_report['profile_types'],
            ];
        }
        
        return $formatted_schools;
    }

    /**
     * Format profile types data for display
     *
     * @param array $profile_types Profile types data.
     * @return array Formatted profile types data.
     */
    public function format_profile_types_data(array $profile_types): array {
        $formatted_data = [];
        
        foreach ($profile_types as $type_key => $type_data) {
            $formatted_data[] = [
                'type' => $type_key,
                'name' => esc_html($type_data['name']),
                'count' => (int) $type_data['count'],
                'percentage' => isset($type_data['total']) && $type_data['total'] > 0 
                    ? round(($type_data['count'] / $type_data['total']) * 100, 2) 
                    : 0,
            ];
        }
        
        return $formatted_data;
    }

    /**
     * Format school stats for display
     *
     * @param array $stats School stats.
     * @return array Formatted school stats.
     */
    public function format_school_stats(array $stats): array {
        return [
            'total_schools' => (int) $stats['total_schools'],
            'total_members' => (int) $stats['total_members'],
            'total_students' => (int) ($stats['total_students'] ?? $stats['total_members']),
            'total_teachers' => (int) ($stats['total_teachers'] ?? 0),
            'total_classrooms' => (int) ($stats['total_classrooms'] ?? 0),
            'average_students_per_school' => $stats['total_schools'] > 0 
                ? round($stats['total_students'] ?? $stats['total_members'] / $stats['total_schools']) 
                : 0,
            'average_members_per_school' => $stats['total_schools'] > 0 
                ? round($stats['total_members'] / $stats['total_schools']) 
                : 0,
            'average_students_per_classroom' => (float) ($stats['avg_students_per_classroom'] ?? 0),
            'average_educators_per_classroom' => (float) ($stats['avg_educators_per_classroom'] ?? 0),
            'average_classrooms_per_school' => (float) ($stats['avg_classrooms_per_school'] ?? 0),
            'largest_school' => [
                'name' => isset($stats['largest_school']) ? esc_html($stats['largest_school']['name']) : '',
                'members' => isset($stats['largest_school']) ? (int) $stats['largest_school']['members'] : 0,
                'students' => isset($stats['largest_school']) ? (int) ($stats['largest_school']['students'] ?? $stats['largest_school']['members']) : 0,
            ],
        ];
    }

    /**
     * Format program stats for display
     *
     * @param array $stats Program stats.
     * @return array Formatted program stats.
     */
    public function format_program_stats(array $stats): array {
        return [
            'total_programs' => (int) $stats['total_programs'],
            'total_classrooms' => (int) $stats['total_classrooms'],
            'total_students' => (int) $stats['total_students'],
            'total_teachers' => (int) $stats['total_teachers'],
            'total_members' => (int) $stats['total_members'],
            'average_classrooms_per_program' => (float) $stats['average_classrooms_per_program'],
            'average_students_per_program' => (float) $stats['average_students_per_program'],
            'average_teachers_per_program' => (float) $stats['average_teachers_per_program'],
            'average_members_per_program' => (float) $stats['average_members_per_program'],
            'average_students_per_classroom' => (float) $stats['average_students_per_classroom'],
            'average_teachers_per_classroom' => (float) $stats['average_teachers_per_classroom'],
            'largest_program' => [
                'name' => esc_html($stats['largest_program']['name']),
                'classrooms' => (int) $stats['largest_program']['classrooms'],
                'members' => (int) $stats['largest_program']['members'],
                'students' => (int) $stats['largest_program']['students'],
            ],
        ];
    }

    /**
     * Format single program stats for display
     *
     * @param array $stats Single program stats.
     * @return array Formatted single program stats.
     */
    public function format_single_program_stats(array $stats): array {
        return [
            'program_name' => esc_html($stats['program_name']),
            'total_classrooms' => (int) $stats['total_classrooms'],
            'total_students' => (int) $stats['total_students'],
            'total_teachers' => (int) $stats['total_teachers'],
            'total_members' => (int) $stats['total_members'],
            'average_students_per_classroom' => (float) $stats['average_students_per_classroom'],
            'average_teachers_per_classroom' => (float) $stats['average_teachers_per_classroom'],
            'largest_classroom' => [
                'name' => esc_html($stats['largest_classroom']['name']),
                'students' => (int) $stats['largest_classroom']['students'],
                'teachers' => (int) $stats['largest_classroom']['teachers'],
            ],
        ];
    }
}
