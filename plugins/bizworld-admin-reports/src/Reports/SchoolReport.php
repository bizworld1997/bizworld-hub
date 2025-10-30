<?php
declare(strict_types=1);

namespace BizWorld\AdminReports\Reports;

if (!defined('ABSPATH')) {
    exit;
}

use BizWorld\AdminReports\Core\AssetsManager;
use BizWorld\AdminReports\Groups\SchoolGroupReporter;

/**
 * School Report
 *
 * Handles the school report.
 *
 * @package    BizWorld_Admin_Reports
 * @subpackage BizWorld_Admin_Reports/Reports
 */
class SchoolReport {
    /**
     * Instance of this class
     *
     * @var self|null
     */
    private static ?self $instance = null;

    /**
     * School Group Reporter instance
     *
     * @var SchoolGroupReporter
     */
    private SchoolGroupReporter $school_reporter;

    /**
     * Assets Manager instance
     *
     * @var AssetsManager
     */
    private AssetsManager $assets_manager;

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
        $this->school_reporter = SchoolGroupReporter::get_instance();
        $this->assets_manager = AssetsManager::get_instance();
        
        add_filter('bizworld_admin_reports_tabs', [$this, 'add_school_tab'], 10, 1);
        add_action('bizworld_admin_reports_content_schools', [$this, 'render_schools_report']);
        
        // Add AJAX actions
        add_action('wp_ajax_export_schools_data', [$this, 'ajax_export_schools_data']);
    }

    /**
     * Add school tab to tabs
     *
     * @param array $tabs Existing tabs.
     * @return array Modified tabs.
     */
    public function add_school_tab(array $tabs): array {
        $tabs['schools'] = [
            'id' => 'schools',
            'label' => __('Schools', 'bizworld-admin-reports'),
            'icon' => 'dashicons-building',
            'order' => 10,
        ];
        
        return $tabs;
    }

    /**
     * Render schools report
     *
     * @return void
     */
    public function render_schools_report(): void {
        // Enqueue assets
        $this->assets_manager->enqueue_public_assets();
        
        // Include template
        require_once BIZWORLD_ADMIN_REPORTS_PATH . 'public/partials/reports/schools-report.php';
    }

    /**
     * Get schools data for API
     *
     * @param string $order_by Field to order by.
     * @param string $order    Order direction (asc or desc).
     * @return array Schools data.
     */
    public function get_schools_data(string $order_by = 'name', string $order = 'asc'): array {
        // Get raw schools first
        $schools = $this->school_reporter->get_school_groups($order_by, $order);
        
        // Filter out schools with multiple collection_type meta keys
        $filtered_schools = $this->filter_schools_with_single_collection_type($schools);
        
        // Get stats
        $stats = $this->school_reporter->get_school_stats();
        
        return [
            'schools' => $filtered_schools,
            'stats' => $stats,
        ];
    }
    
    /**
     * Filter schools to only include those with a single collection_type meta key of 'regular_school'
     *
     * @param array $schools Array of school group objects
     * @return array Filtered array of school group objects
     */
    private function filter_schools_with_single_collection_type(array $schools): array {
        global $wpdb;
        $filtered = [];
        
        foreach ($schools as $school) {
            $school_id = is_object($school) ? $school->id : $school['id'];
            
            // Count how many collection_type meta keys this group has
            $query = $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}bp_groups_groupmeta 
                WHERE group_id = %d AND meta_key = 'collection_type'",
                $school_id
            );
            $count = (int) $wpdb->get_var($query);
            
            // Only include schools with exactly one collection_type meta key
            if ($count === 1) {
                $query = $wpdb->prepare(
                    "SELECT meta_value FROM {$wpdb->prefix}bp_groups_groupmeta 
                    WHERE group_id = %d AND meta_key = 'collection_type' LIMIT 1",
                    $school_id
                );
                $collection_type = $wpdb->get_var($query);
                
                // Make sure it's exactly 'regular_school'
                if ($collection_type === 'regular_school') {
                    $filtered[] = $school;
                    error_log("Including school ID $school_id with collection_type: $collection_type");
                } else {
                    error_log("Excluding school ID $school_id with collection_type: $collection_type (not regular_school)");
                }
            } else {
                error_log("Excluding school ID $school_id with $count collection_type meta keys (should be exactly 1)");
            }
        }
        
        error_log("Filtered schools: " . count($filtered) . " out of " . count($schools));
        return $filtered;
    }
    
    /**
     * AJAX handler for exporting schools data to CSV
     *
     * @return void
     */
    public function ajax_export_schools_data(): void {
        // Debug info
        error_log('ajax_export_schools_data called');
        
        // Check nonce and permissions
        check_ajax_referer('bizworld_admin_reports_nonce', 'security');
        
        if (!current_user_can('manage_options')) {
            error_log('Permission denied for export_schools_data');
            wp_send_json_error(['message' => 'Permission denied']);
            return;
        }
        
        // Get order parameters if provided
        $order_by = isset($_POST['orderBy']) ? sanitize_text_field($_POST['orderBy']) : 'name';
        $order = isset($_POST['order']) ? sanitize_text_field($_POST['order']) : 'asc';
        
        error_log("Export schools with orderBy=$order_by, order=$order");
        
        // Get schools data
        $schools_data = $this->get_schools_data($order_by, $order);
        $schools = $schools_data['schools'];
        
        error_log("Found " . count($schools) . " schools to export");
        
        if (empty($schools)) {
            wp_send_json_error(['message' => 'No schools data available for export']);
            return;
        }
        
        // Prepare CSV data
        $csv_data = [];
        
        // Add headers
        $headers = [
            'School ID',
            'School Name',
            'Students',
            'Teachers',
            'Classrooms',
            'District',
            'Programs'
        ];
        
        $csv_data[] = $headers;
        
        // Add school rows
        foreach ($schools as $school) {
            // Handle both object (BP_Groups_Group) and array types
            if (is_object($school)) {
                try {
                    // For BP_Groups_Group object
                    $name = $school->name ?? '';
                    $school_id = (int)$school->id;
                    
                    // Get additional properties from a school report if available
                    $school_report = $this->school_reporter->get_school_report($school_id);
                    
                    // Get program list for this school
                    $programs = $this->get_school_programs($school_id);
                    $program_names = implode(', ', $programs);
                    
                    // Check if school_report is an array
                    if (is_array($school_report)) {
                        $csv_data[] = [
                            $school_id, // School ID as first column
                            $name,
                            $school_report['total_students'] ?? 0,
                            $school_report['total_teachers'] ?? 0,
                            $school_report['total_classes'] ?? 0,
                            $school_report['district'] ?? '',
                            $program_names, // Programs as last column
                        ];
                    } else {
                        // Fallback if school_report is not an array
                        $csv_data[] = [
                            $school_id, // School ID as first column
                            $name,
                            0, // total_students
                            0, // total_teachers
                            0, // total_classes
                            '', // district
                            $program_names, // Programs as last column
                        ];
                    }
                } catch (\Exception $e) {
                    error_log('Error processing school for CSV export: ' . $e->getMessage());
                    // Skip this school if there's an error
                    continue;
                }
            } else {
                // For array type
                $school_id = $school['id'] ?? 0;
                // Get program list for this school
                $programs = $this->get_school_programs($school_id);
                $program_names = implode(', ', $programs);
                
                $csv_data[] = [
                    $school_id, // School ID as first column
                    $school['name'] ?? '',
                    $school['total_students'] ?? 0,
                    $school['total_teachers'] ?? 0,
                    $school['total_classes'] ?? 0,
                    $school['district'] ?? '',
                    $program_names, // Programs as last column
                ];
            }
        }
        
        // Convert to CSV
        $csv_content = $this->array_to_csv($csv_data);
        
        // Generate filename with date
        $date_suffix = date('Y-m-d-His');
        $filename = "bizworld-schools-export-{$date_suffix}.csv";
        
        // Debug CSV size
        $csv_size = strlen($csv_content);
        error_log("Generated CSV export with size: $csv_size bytes");
        
        // Debug the first few rows to check if programs are showing up
        $rows = explode("\r\n", $csv_content);
        $row_count = min(5, count($rows));
        for ($i = 0; $i < $row_count; $i++) {
            error_log("CSV Row $i: " . $rows[$i]);
        }
        
        // Send response
        wp_send_json_success([
            'filename' => $filename,
            'content' => $csv_content
        ]);
    }
    
    /**
     * Get program names for a school
     * 
     * @param int $school_id School group ID
     * @return array Array of program names
     */
    private function get_school_programs(int $school_id): array {
        global $wpdb;
        
        // Get groups that belong to this school
        $query = $wpdb->prepare(
            "SELECT g.id FROM {$wpdb->prefix}bp_groups g
            WHERE g.parent_id = %d",
            $school_id
        );
        
        $subgroups = $wpdb->get_results($query);
        $subgroup_ids = array_map('intval', wp_list_pluck($subgroups, 'id'));
        
        if (empty($subgroup_ids)) {
            return [];
        }
        
        // Get group_type for each subgroup
        $programs = [];
        $seen_programs = [];
        
        foreach ($subgroup_ids as $group_id) {
            // Debug
            error_log("Checking subgroup ID: $group_id");
            
            // Get group type(s)
            $group_types = bp_groups_get_group_type($group_id, false);
            
            if (!empty($group_types) && is_array($group_types)) {
                foreach ($group_types as $type) {
                    // Format program name
                    $program_name = ucwords(str_replace('-', ' ', $type));
                    
                    // Avoid duplicates
                    if (!isset($seen_programs[$program_name])) {
                        $programs[] = $program_name;
                        $seen_programs[$program_name] = true;
                        error_log("Found program: $program_name");
                    }
                }
            } else if (!empty($group_types) && is_string($group_types)) {
                // Handle case where only one type is returned as string
                $program_name = ucwords(str_replace('-', ' ', $group_types));
                
                if (!isset($seen_programs[$program_name])) {
                    $programs[] = $program_name;
                    $seen_programs[$program_name] = true;
                    error_log("Found program: $program_name");
                }
            }
        }
        
        error_log("Total programs found: " . count($programs));
        return $programs;
    }
    
    /**
     * Convert array to CSV string
     *
     * @param array $array Data array
     * @return string CSV content
     */
    private function array_to_csv(array $array): string {
        $csv = '';
        
        foreach ($array as $row) {
            $processed_row = [];
            
            foreach ($row as $cell) {
                // Convert to string if not already
                if ($cell === null) {
                    $cell = '';
                } elseif (!is_string($cell)) {
                    $cell = (string) $cell;
                }
                
                // Escape if needed
                if (strpos($cell, ',') !== false || strpos($cell, '"') !== false || strpos($cell, "\n") !== false || strpos($cell, "\r") !== false) {
                    $cell = '"' . str_replace('"', '""', $cell) . '"';
                }
                
                $processed_row[] = $cell;
            }
            
            $csv .= implode(',', $processed_row) . "\r\n";
        }
        
        return $csv;
    }
}
