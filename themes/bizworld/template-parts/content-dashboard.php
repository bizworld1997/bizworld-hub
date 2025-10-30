<?php
/**
 * Template part for displaying page content in dashboard
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/
 *
 * @package BZW_Theme
 */

function get_dynamic_program_stats() {
    // Get all programs
    $programs = Reporting_Data_Handler::get_groups_by_collection_type('program');
    $program_stats = array();
    $max_students = 0;
    
    // Predefined color mapping for consistent program colors
    $program_colors = [
        'impact' => '#f59e0b',       // Orange for Impact Challenge
        'bizworldpro' => '#3b82f6',  // Blue for BizworldPro
        'idb' => '#ef4444',          // Red for IdB
        'bizworldplus' => '#10b981', // Green for BizworldPlus
        'bizworld+' => '#10b981',    // Green for BizWorld+
        'default' => '#8b5cf6'       // Purple for any other programs
    ];
    
    // Process each program
    foreach ($programs as $program_id) {
        $program_details = groups_get_group($program_id);
        if (!$program_details) continue;
        
        $program_name = $program_details->name;
        
        // Get the LearnDash group ID associated with this BuddyBoss group
        $learndash_group_id = Reporting_Data_Handler::get_learndash_group_id($program_id);
        
        // Get actual student count for this program
        $student_count = 0;
        if ($learndash_group_id) {
            $user_ids = learndash_get_groups_user_ids($learndash_group_id);
            $student_count = count($user_ids);
        } else {
            // If no LearnDash group, try getting users directly from BuddyBoss group
            $members = groups_get_group_members([
                'group_id' => $program_id,
                'per_page' => -1,
                'exclude_admins_mods' => true
            ]);
            $student_count = isset($members['count']) ? intval($members['count']) : 0;
        }
        
        // Track the maximum number of students for percentage calculation
        if ($student_count > $max_students) {
            $max_students = $student_count;
        }
        
        // Clean up program names and handle subtitles
        $subtitle = '';
        $clean_name = $program_name;
        $color_key = 'default';
        
        // Handle specific program name patterns
        if (stripos($program_name, 'impact') !== false && stripos($program_name, 'challenge') !== false) {
            $clean_name = 'Impact';
            $subtitle = 'Challenge';
            $color_key = 'impact';
        } elseif (stripos($program_name, 'bizworld+') !== false || stripos($program_name, 'bizworld plus') !== false || stripos($program_name, 'bizworldplus') !== false) {
            $clean_name = 'BizworldPlus';
            $subtitle = '';
            $color_key = 'bizworldplus';
        } elseif (stripos($program_name, 'bizworldpro') !== false || stripos($program_name, 'bizworld pro') !== false) {
            $clean_name = 'BizworldPro';
            $subtitle = '';
            $color_key = 'bizworldpro';
        } elseif (stripos($program_name, 'idb') !== false || stripos($program_name, 'id b') !== false) {
            $clean_name = 'IdB';
            $subtitle = '';
            $color_key = 'idb';
        } else {
            // For any unmatched program, use the original name
            $clean_name = $program_name;
            $color_key = 'default';
        }
        
        // Get color from predefined mapping
        $color = $program_colors[$color_key];
        
        $program_stats[] = array(
            'name' => $clean_name,
            'subtitle' => $subtitle,
            'value' => $student_count,
            'percentage' => 0,  // Will calculate in second pass
            'color' => $color,
            'original_name' => $program_name // Keep original for debugging
        );
    }
    
    // Second pass: calculate percentages based on max students
    if ($max_students > 0) {
        foreach ($program_stats as &$stat) {
            // Calculate percentage relative to the highest program
            $stat['percentage'] = round(($stat['value'] / $max_students) * 100);
        }
    }
    
    // Only return empty array if no programs found - don't add fake data
    if (empty($program_stats)) {
        error_log('BizWorld Dashboard: No programs found with collection_type = "program"');
    }
    
    return $program_stats;
}

$current_user = wp_get_current_user();
$display_name = function_exists('bp_core_get_user_displayname') ? bp_core_get_user_displayname($current_user->ID) : $current_user->display_name;

// Dashboard data
$dashboard_data = array(
    'programs' => count(Reporting_Data_Handler::get_groups_by_collection_type('program')),
    'students' => Reporting_Data_Handler::get_total_students_count('regular_school'),
    'schools' => count(Reporting_Data_Handler::get_groups_by_collection_type('regular_school')),
    'teachers' => Reporting_Data_Handler::count_by_member_type('educator'),
    'classrooms' => count(Reporting_Data_Handler::get_groups_by_collection_type('classroom')),
    'cohort_students' => Reporting_Data_Handler::get_total_students_count('cohort'),
    'administration' => Reporting_Data_Handler::count_by_role('administrator'),
    'new_classes' => Reporting_Data_Handler::get_classrooms_created_last_week(),
    'repeat_classes' => Reporting_Data_Handler::get_repeat_classes(),
    'platform_users' => Reporting_Data_Handler::get_new_users_last_week(),
    'students_logged_today' => Reporting_Data_Handler::get_students_logged_today(),
    'assignments_done' => Reporting_Data_Handler::get_assignments_done_last_week(),
    'avg_min_per_student' => Reporting_Data_Handler::get_avg_min_per_student()
);

// Sample districts data with coordinates
$districts = array(
    array('name' => 'Greenwood Elementary', 'classrooms' => 20, 'lat' => 43.7, 'lng' => -79.4),
    array('name' => 'Riverside High', 'classrooms' => 18, 'lat' => 43.65, 'lng' => -79.38),
    array('name' => 'Central Academy', 'classrooms' => 15, 'lat' => 43.68, 'lng' => -79.35),
    array('name' => 'Westside School', 'classrooms' => 12, 'lat' => 43.66, 'lng' => -79.45)
);

// Cohorts data
$cohorts = Reporting_Data_Handler::get_all_cohorts_summary();

// Program stats with proper calculation
$program_stats = get_dynamic_program_stats();
?>

<!-- Leaflet CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
     integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
     crossorigin=""/>

<style>
/* Reset and base styles */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
    background-color: #f8f9fb;
    color: #2d3748;
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
}

/* Dashboard wrapper */
.bzw-dashboard-wrapper {
    min-height: 100vh;
    background-color: #f8f9fb;
}

/* Main content */
.bzw-main-content {
    padding: 24px;
    max-width: 1280px;
    margin: 0 auto;
}

/* Dashboard header */
.bzw-dashboard-header {
    margin-bottom: 48px;
}

.bzw-dashboard-header h2 {
    font-size: 38px;
    font-weight: 700;
    color: #0f172a;
    margin-bottom: 12px;
    letter-spacing: -0.025em;
}

.bzw-dashboard-header p {
    color: #64748b;
    font-size: 17px;
    line-height: 1.7;
    font-weight: 400;
}

/* Filter Section Styles */
.bzw-filter-section {
    background: white;
    border-radius: 16px;
    padding: 24px;
    margin-bottom: 32px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.bzw-filter-description {
    color: #64748b;
    font-size: 14px;
    margin-bottom: 20px;
}

.bzw-filter-controls {
    display: flex;
    flex-wrap: wrap;
    gap: 24px;
    align-items: flex-end;
}

.bzw-filter-group {
    flex: 1;
    min-width: 200px;
}

.bzw-filter-group label {
    display: block;
    font-size: 14px;
    font-weight: 600;
    color: #334155;
    margin-bottom: 8px;
}

.bzw-time-filter-buttons {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.bzw-filter-btn {
    padding: 8px 16px;
    border: 2px solid #e2e8f0;
    background: white;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 500;
    color: #64748b;
    cursor: pointer;
    transition: all 0.2s;
}

.bzw-filter-btn:hover {
    border-color: #3b82f6;
    color: #3b82f6;
}

.bzw-filter-btn.active {
    background: #3b82f6;
    color: white;
    border-color: #3b82f6;
}

.bzw-filter-select {
    width: 100%;
    padding: 10px 16px;
    border: 2px solid #e2e8f0;
    border-radius: 8px;
    font-size: 14px;
    color: #334155;
    background: white;
    cursor: pointer;
    transition: all 0.2s;
}

.bzw-filter-select:focus {
    outline: none;
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.bzw-filter-date {
    padding: 12px 16px;
    border: 2px solid #e2e8f0;
    border-radius: 10px;
    font-size: 15px;
    color: #334155;
    background: white;
    transition: all 0.2s;
    width: 100%;
}

.bzw-filter-date:focus {
    outline: none;
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.bzw-custom-time-filter {
    display: flex;
    gap: 12px;
    align-items: center;
}

.bzw-custom-time-filter input {
    flex: 1;
}

.bzw-apply-filter-btn {
    padding: 10px 24px;
    background: linear-gradient(135deg, #3b82f6 0%, #0ea5e9 100%);
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    align-self: flex-end;
}

.bzw-apply-filter-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
}

.bzw-apply-filter-btn:active {
    transform: translateY(0);
}

/* Loading state for stats */
.bzw-stats-loading {
    opacity: 0.5;
    pointer-events: none;
}

.bzw-stats-loading .bzw-stat-card {
    position: relative;
}

.bzw-stats-loading .bzw-stat-card::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(255, 255, 255, 0.8);
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 16px;
}

/* Filterable stats specific styling */
.bzw-filterable-stats .bzw-stat-card {
    background: white;
    position: relative;
}

.bzw-filterable-stats .bzw-stat-card .bzw-stat-icon {
    transition: transform 0.3s;
}

.bzw-filterable-stats .bzw-stat-card:hover .bzw-stat-icon {
    transform: scale(1.1);
}

/* Stats grid */
.bzw-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 20px;
    margin-bottom: 32px;
}

.bzw-stat-card {
    padding: 20px 24px;
    border-radius: 16px;
    background: white;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1), 0 1px 2px rgba(0, 0, 0, 0.06);
    border: 1px solid rgba(0, 0, 0, 0.05);
    transition: all 0.2s ease;
    position: relative;
    overflow: hidden;
}

.bzw-stat-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 24px rgba(0, 0, 0, 0.1);
}

.bzw-stat-card::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #3b82f6 0%, #0ea5e9 100%);
    opacity: 0;
    transition: opacity 0.3s;
}

.bzw-stat-card:hover::after {
    opacity: 1;
}

.bzw-stat-info h3 {
    font-size: 14px;
    color: #64748b;
    margin-bottom: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.bzw-stat-info .value {
    font-size: 36px;
    font-weight: 700;
    color: #0f172a;
    line-height: 1;
    background: linear-gradient(135deg, #3b82f6 0%, #0ea5e9 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.bzw-stat-icon {
    position: absolute;
    top: 20px;
    right: 20px;
    font-size: 32px;
    opacity: 0.8;
}

/* Districts section */
.bzw-districts-section {
    margin-bottom: 32px;
    padding: 24px;
    background: white;
    border-radius: 16px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.bzw-section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.bzw-section-header h3 {
    font-size: 22px;
    font-weight: 700;
    color: #0f172a;
}

/* Map container */
.bzw-map-container {
    height: 500px;
    border-radius: 12px;
    overflow: hidden;
    background: #e0f2fe;
    position: relative;
}

#bzw-osm-map {
    width: 100%;
    height: 500px !important;
    border-radius: 12px;
}

/* Address search */
.bzw-address-search {
    margin-top: 20px;
}

#address-input {
    width: 100%;
    padding: 12px 16px;
    border: 2px solid #e2e8f0;
    border-radius: 10px;
    font-size: 15px;
    margin-bottom: 12px;
    transition: all 0.2s;
}

#address-input:focus {
    outline: none;
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

/* Stats row */
.bzw-stats-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(480px, 1fr));
    gap: 32px;
    margin-bottom: 32px;
}

/* Chart sections */
.bzw-chart-section {
    background: white;
    border-radius: 16px;
    padding: 32px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.bzw-chart-section h3 {
    font-size: 22px;
    font-weight: 700;
    color: #0f172a;
    margin-bottom: 8px;
}

.bzw-chart-section > p {
    color: #64748b;
    font-size: 15px;
    margin-bottom: 32px;
}

/* Enhanced Bar chart styles */
.bzw-bar-chart {
    display: flex;
    align-items: flex-end;
    justify-content: center;
    gap: 30px;
    margin: 40px auto 20px;
    height: 240px;
    position: relative;
    padding: 0 20px;
}

/* Base line for all bars */
.bzw-bar-chart::before {
    content: '';
    position: absolute;
    bottom: 60px;
    left: 10px;
    right: 10px;
    height: 2px;
    background-color: #e2e8f0;
    z-index: 1;
}

.bzw-bar {
    display: flex;
    flex-direction: column;
    align-items: center;
    width: 100px;
    position: relative;
    z-index: 2;
}

.bzw-bar-wrapper {
    height: 180px;
    display: flex;
    align-items: flex-end;
    justify-content: center;
    width: 100%;
    position: relative;
    padding-bottom: 0;
}

.bzw-bar-fill {
    width: 70px;
    border-radius: 8px 8px 0 0;
    position: relative;
    transition: all 0.6s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 -2px 8px rgba(0, 0, 0, 0.1);
    margin-bottom: 0;
}

/* Hover effect for bars */
.bzw-bar-fill:hover {
    transform: scaleY(1.05);
    box-shadow: 0 -8px 20px rgba(0, 0, 0, 0.15);
}

.bzw-bar-value {
    position: absolute;
    top: -35px;
    left: 50%;
    transform: translateX(-50%);
    font-size: 18px;
    font-weight: 700;
    color: #0f172a;
    white-space: nowrap;
    background: white;
    padding: 4px 12px;
    border-radius: 6px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.bzw-bar-label {
    text-align: center;
    margin-top: 12px;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 2px;
    position: absolute;
    bottom: -60px;
    left: 50%;
    transform: translateX(-50%);
    width: 100%;
}

.bzw-bar-dot {
    font-size: 20px;
    line-height: 1;
}

.bzw-bar-name {
    font-weight: 600;
    font-size: 14px;
    color: #1e293b;
    line-height: 1.1;
    white-space: nowrap;
}

.bzw-bar-subtitle {
    font-size: 12px;
    color: #64748b;
    font-weight: 500;
    line-height: 1;
    white-space: nowrap;
}

/* Progress items */
.bzw-progress-item {
    display: grid;
    grid-template-columns: 140px 80px 1fr;
    align-items: center;
    gap: 20px;
    padding: 16px 0;
    border-bottom: 1px solid #f1f5f9;
}

.bzw-progress-item:last-child {
    border-bottom: none;
}

.bzw-progress-item span:first-child {
    font-weight: 600;
    color: #334155;
    font-size: 15px;
}

.bzw-progress-item span:nth-child(2) {
    font-weight: 700;
    color: #0f172a;
    font-size: 18px;
}

.bzw-progress-container {
    display: flex;
    align-items: center;
    gap: 12px;
}

.bzw-progress-bar {
    width: 140px;
    height: 8px;
    background: #e2e8f0;
    border-radius: 10px;
    overflow: hidden;
    position: relative;
}

.bzw-progress-fill {
    height: 100%;
    border-radius: 10px;
    transition: width 0.6s ease;
    position: relative;
    background: linear-gradient(90deg, #3b82f6 0%, #0ea5e9 100%);
}

.bzw-progress-percentage {
    font-weight: 600;
    font-size: 14px;
    color: #64748b;
    min-width: 40px;
}

/* Engagement grid */
.bzw-engagement-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 24px;
    margin-bottom: 32px;
}

.bzw-engagement-card {
    background: white;
    border-radius: 16px;
    padding: 32px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    transition: all 0.2s ease;
}

.bzw-engagement-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 24px rgba(0, 0, 0, 0.1);
}

.bzw-engagement-card h3 {
    font-size: 22px;
    font-weight: 700;
    color: #0f172a;
    margin-bottom: 8px;
}

.bzw-engagement-card > p {
    color: #64748b;
    font-size: 15px;
    margin-bottom: 24px;
}

.bzw-engagement-card a {
    background: linear-gradient(135deg, #3b82f6 0%, #0ea5e9 100%);
    color: white;
    padding: 10px 20px;
    border-radius: 10px;
    text-decoration: none;
    font-size: 15px;
    font-weight: 600;
    display: inline-block;
    transition: all 0.2s;
}

.bzw-engagement-card a:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
}

/* Bottom stats */
.bzw-bottom-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 24px;
}

.bzw-bottom-stats .bzw-stat-card {
    background: white;
    border-radius: 16px;
    padding: 28px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.bzw-bottom-stats .bzw-stat-card .value {
    font-size: 42px;
    font-weight: 700;
}

/* Animations */
@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes growBar {
    from {
        height: 0;
        opacity: 0;
    }
    to {
        height: var(--bar-height);
        opacity: 1;
    }
}

.bzw-stat-card {
    animation: fadeIn 0.6s ease-out backwards;
}

.bzw-stat-card:nth-child(1) { animation-delay: 0.05s; }
.bzw-stat-card:nth-child(2) { animation-delay: 0.1s; }
.bzw-stat-card:nth-child(3) { animation-delay: 0.15s; }
.bzw-stat-card:nth-child(4) { animation-delay: 0.2s; }
.bzw-stat-card:nth-child(5) { animation-delay: 0.25s; }
.bzw-stat-card:nth-child(6) { animation-delay: 0.3s; }
.bzw-stat-card:nth-child(7) { animation-delay: 0.35s; }

.bzw-bar-fill {
    animation: growBar 0.8s ease-out forwards;
    animation-delay: calc(var(--bar-index) * 0.1s);
}

/* Responsive design */
@media (max-width: 1024px) {
    .bzw-stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .bzw-stats-row {
        grid-template-columns: 1fr;
    }
    
    .bzw-engagement-grid {
        grid-template-columns: 1fr;
    }
    
    .bzw-filter-controls {
        flex-direction: column;
        gap: 16px;
    }
    
    .bzw-filter-group {
        width: 100%;
    }
    
    .bzw-apply-filter-btn {
        width: 100%;
    }
}

@media (max-width: 768px) {
    .bzw-main-content {
        padding: 16px;
    }
    
    .bzw-stats-grid {
        grid-template-columns: 1fr;
        gap: 16px;
    }
    
    .bzw-dashboard-header h2 {
        font-size: 28px;
    }
    
    .bzw-bar-chart {
        padding: 0 10px;
        gap: 12px;
    }
    
    .bzw-bar-fill {
        max-width: 50px;
    }
    
    .bzw-bottom-stats {
        grid-template-columns: 1fr;
    }
    
    .bzw-time-filter-buttons {
        flex-direction: column;
    }
    
    .bzw-filter-btn {
        width: 100%;
    }
}
</style>

<div class="bzw-dashboard-wrapper">
    <!-- Main Content -->
    <main class="bzw-main-content">
        <div class="bzw-dashboard-header">
            <h2>Dashboard</h2>
            <p>Stay in control of your learning — see your achievements, track your growth, and keep moving forward with BizWorld.</p>
        </div>
        
        <!-- Filter Section -->
        <div class="bzw-filter-section">
            <p class="bzw-filter-description">Filter by period from to and filter by program</p>
            <div class="bzw-filter-controls">
                <!-- Custom Time Period Filter -->
                <div class="bzw-filter-group">
                    <label>Custom Time Period:</label>
                    <div class="bzw-custom-time-filter">
                        <input type="date" id="bzw-start-date" class="bzw-filter-date" placeholder="Start Date">
                        <input type="date" id="bzw-end-date" class="bzw-filter-date" placeholder="End Date">
                    </div>
                </div>
                
                <!-- Program Filter -->
                <div class="bzw-filter-group">
                    <label>Program:</label>
                    <select id="bzw-program-filter" class="bzw-filter-select">
                        <option value="">All Programs</option>
                        <?php 
                        $programs = Reporting_Data_Handler::get_groups_by_collection_type('program');
                        foreach ($programs as $program_id):
                            $program = groups_get_group($program_id);
                        ?>
                        <option value="<?php echo $program_id; ?>"><?php echo esc_html($program->name); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Apply Filter Button -->
                <button id="bzw-apply-filters" class="bzw-apply-filter-btn">Apply Filters</button>
            </div>
        </div>
        
        <!-- Stats Grid -->
        <div class="bzw-stats-grid bzw-filterable-stats">
            <div class="bzw-stat-card">
                <div class="bzw-stat-info">
                    <h3>Schools</h3>
                    <div class="value" data-stat="schools"><?php echo $dashboard_data['schools']; ?></div>
                </div>
                <div class="bzw-stat-icon">🏫</div>
            </div>
            
            <div class="bzw-stat-card">
                <div class="bzw-stat-info">
                    <h3>Teachers</h3>
                    <div class="value" data-stat="teachers"><?php echo $dashboard_data['teachers']; ?></div>
                </div>
                <div class="bzw-stat-icon">👨‍🏫</div>
            </div>
            
            <div class="bzw-stat-card">
                <div class="bzw-stat-info">
                    <h3>Classrooms</h3>
                    <div class="value" data-stat="classrooms"><?php echo $dashboard_data['classrooms']; ?></div>
                </div>
                <div class="bzw-stat-icon">🏛️</div>
            </div>
            
            <div class="bzw-stat-card">
                <div class="bzw-stat-info">
                    <h3>Students</h3>
                    <div class="value" data-stat="students"><?php echo $dashboard_data['students']; ?></div>
                </div>
                <div class="bzw-stat-icon">👥</div>
            </div>
        </div>
        
        <!-- Other Stats (Non-filterable) -->
        <div class="bzw-stats-grid bzw-other-stats" style="margin-top: 20px;">
            <div class="bzw-stat-card">
                <div class="bzw-stat-info">
                    <h3>Programs</h3>
                    <div class="value"><?php echo $dashboard_data['programs']; ?></div>
                </div>
                <div class="bzw-stat-icon">📚</div>
            </div>
            
            <div class="bzw-stat-card">
                <div class="bzw-stat-info">
                    <h3>Cohort Students</h3>
                    <div class="value"><?php echo $dashboard_data['cohort_students']; ?></div>
                </div>
                <div class="bzw-stat-icon">👥</div>
            </div>
            
            <div class="bzw-stat-card">
                <div class="bzw-stat-info">
                    <h3>Administration</h3>
                    <div class="value"><?php echo $dashboard_data['administration']; ?></div>
                </div>
                <div class="bzw-stat-icon">🛡️</div>
            </div>
        </div>
        
        <!-- Districts Map Section -->
        <div class="bzw-districts-section">
            <div class="bzw-section-header">
                <h3>Districts</h3>
            </div>
            <div id="bzw-osm-map" class="bzw-map-container">
            </div>
            <div class="bzw-address-search">
                <input type="text" id="address-input" placeholder="Enter an address...">
                <ul id="address-suggestions" style="list-style: none; padding: 0; margin: 10px 0; border: 1px solid #e2e8f0; border-radius: 8px; display: none; background: white; box-shadow: 0 4px 12px rgba(0,0,0,0.1);"></ul>
            </div>
        </div>
        
        <!-- Leaflet CSS - Load in WordPress way -->
        <?php
        wp_enqueue_style('leaflet-css', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css', array(), '1.9.4');
        wp_enqueue_script('leaflet-js', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', array(), '1.9.4', true);
        ?>
        <script>
            window.addEventListener('load', function () {
                try {
                    var map = L.map('bzw-osm-map', {
                        center: [43.675, -79.4],
                        zoom: 11,
                        attributionControl: false
                    });

                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: ''
                    }).addTo(map);

                    var marker;

                    // Address search logic
                    var addressInput = document.getElementById('address-input');
                    var suggestionsContainer = document.getElementById('address-suggestions');

                    addressInput.addEventListener('input', function () {
                        var query = addressInput.value;

                        if (query.length > 2) {
                            fetch(`https://nominatim.openstreetmap.org/search?q=${encodeURIComponent(query)}&format=json&addressdetails=1&limit=5`)
                                .then(response => response.json())
                                .then(data => {
                                    suggestionsContainer.innerHTML = '';
                                    suggestionsContainer.style.display = 'block';

                                    data.forEach(item => {
                                        var suggestion = document.createElement('li');
                                        suggestion.textContent = item.display_name;
                                        suggestion.style.padding = '12px 16px';
                                        suggestion.style.cursor = 'pointer';
                                        suggestion.style.borderBottom = '1px solid #f1f5f9';
                                        suggestion.style.transition = 'background 0.2s';

                                        suggestion.addEventListener('mouseenter', function() {
                                            suggestion.style.background = '#f8fafc';
                                        });

                                        suggestion.addEventListener('mouseleave', function() {
                                            suggestion.style.background = 'white';
                                        });

                                        suggestion.addEventListener('click', function () {
                                            addressInput.value = item.display_name;
                                            suggestionsContainer.style.display = 'none';

                                            var lat = item.lat;
                                            var lon = item.lon;
                                            var addressDetails = item.address;

                                            var street = addressDetails.road || 'N/A';
                                            var city = addressDetails.city || addressDetails.town || addressDetails.village || 'N/A';
                                            var state = addressDetails.state || 'N/A';
                                            var postalCode = addressDetails.postcode || 'N/A';

                                            if (marker) {
                                                map.removeLayer(marker);
                                            }

                                            marker = L.marker([lat, lon]).addTo(map)
                                                .bindPopup(
                                                    `<strong>${item.display_name}</strong><br>
                                                    <p>Street: ${street}</p>
                                                    <p>City: ${city}</p>
                                                    <p>State: ${state}</p>
                                                    <p>Postal Code: ${postalCode}</p>`
                                                )
                                                .openPopup();

                                            map.setView([lat, lon], 14);
                                        });

                                        suggestionsContainer.appendChild(suggestion);
                                    });
                                })
                                .catch(error => console.error('Error fetching address suggestions:', error));
                        } else {
                            suggestionsContainer.style.display = 'none';
                        }
                    });

                    // Hide suggestions when clicking outside
                    document.addEventListener('click', function(e) {
                        if (!addressInput.contains(e.target) && !suggestionsContainer.contains(e.target)) {
                            suggestionsContainer.style.display = 'none';
                        }
                    });
                } catch (e) {
                    console.error('Map initialization failed:', e);
                }
            });
        </script>
        
        <!-- Program Stats and Summary -->
        <div class="bzw-stats-row">
            <!-- Students Per Programme -->
            <div class="bzw-chart-section">
                <h3>Students Per Program</h3>
                <p>Track students in each program</p>
                <div class="bzw-bar-chart">
                    <?php 
                    $bar_index = 0;
                    foreach ($program_stats as $stat): 
                        // Calculate bar height more accurately
                        $bar_height = max(20, ($stat['percentage'] / 100) * 160);
                    ?>
                    <div class="bzw-bar">
                        <div class="bzw-bar-wrapper">
                            <div class="bzw-bar-fill" 
                                 style="background-color: <?php echo esc_attr($stat['color']); ?>; 
                                        height: <?php echo $bar_height; ?>px;
                                        --bar-height: <?php echo $bar_height; ?>px;
                                        --bar-index: <?php echo $bar_index; ?>;">
                                <span class="bzw-bar-value"><?php echo $stat['value']; ?></span>
                            </div>
                        </div>
                        <div class="bzw-bar-label">
                            <span class="bzw-bar-dot" style="color: <?php echo esc_attr($stat['color']); ?>;">•</span>
                            <span class="bzw-bar-name"><?php echo esc_html($stat['name']); ?></span>
                            <?php if (!empty($stat['subtitle'])): ?>
                                <span class="bzw-bar-subtitle"><?php echo esc_html($stat['subtitle']); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php 
                    $bar_index++;
                    endforeach; 
                    ?>
                </div>
                <?php if (current_user_can('manage_options')): ?>
                <div style="margin-top: 20px; padding: 10px; background: #f8fafc; border-radius: 8px; font-size: 12px; color: #64748b;">
                    <strong>Debug Info:</strong><br>
                    <?php foreach ($program_stats as $stat): ?>
                        <?php echo esc_html($stat['original_name'] ?? $stat['name']); ?> → <?php echo $stat['value']; ?> students (<?php echo $stat['percentage']; ?>%)<br>
                    <?php endforeach; ?>
                    <?php if (empty($program_stats)): ?>
                        No programs found. Check if groups have 'collection_type' = 'program' in groupmeta.
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Programme Summary -->
            <div class="bzw-chart-section">
                <h3>Program Summary</h3>
                <p>Programs Stats and Progress Tracker</p>
                <?php 
                $progress_colors = ['#3b82f6', '#ef4444', '#10b981', '#f59e0b'];
                foreach ($cohorts as $index => $cohort): 
                ?>
                <div class="bzw-progress-item">
                    <span><?php echo esc_html($cohort['name']); ?></span>
                    <span><?php echo esc_html($cohort['students']); ?></span>
                    <div class="bzw-progress-container">
                        <div class="bzw-progress-bar">
                            <div class="bzw-progress-fill" 
                                 style="width: <?php echo $cohort['progress']; ?>%; 
                                        background: <?php echo $progress_colors[$index % count($progress_colors)]; ?>;"></div>
                        </div>
                        <span class="bzw-progress-percentage"><?php echo esc_html($cohort['progress']); ?>%</span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Engagement Stats -->
        <div class="bzw-engagement-grid">
            <div class="bzw-engagement-card">
                <h3>Engagement</h3>
                <p>Tracking student activity and participation</p>
                <div style="display: flex; align-items: center; gap: 24px; margin-top: 24px;">
                    <span style="font-size: 56px;">👥</span>
                    <div>
                        <div style="font-size: 42px; font-weight: 700; color: #3b82f6; margin-bottom: 4px;"><?php echo $dashboard_data['students_logged_today']; ?></div>
                        <p style="color: #3b82f6; margin: 0; font-weight: 600;">Students logged In Today</p>
                        <p style="color: #10b981; font-size: 14px; margin: 4px 0 0 0; font-weight: 500;">↑ 5% This Week</p>
                    </div>
                </div>
                <a href="#" style="margin-top: 24px;">More Info</a>
            </div>
            
            <div class="bzw-engagement-card">
                <div style="display: flex; align-items: center; gap: 24px;">
                    <span style="font-size: 56px;">📊</span>
                    <div>
                        <div style="font-size: 42px; font-weight: 700; color: #0f172a;"><?php echo $dashboard_data['assignments_done']; ?></div>
                        <p style="color: #3b82f6; margin: 0; font-weight: 600;">Assignments / Quizzes Done</p>
                        <p style="color: #64748b; font-size: 14px; margin: 4px 0 0 0;">This week</p>
                    </div>
                </div>
            </div>
            
            <div class="bzw-engagement-card">
                <div style="display: flex; align-items: center; gap: 24px;">
                    <span style="font-size: 56px;">📈</span>
                    <div>
                        <div style="font-size: 42px; font-weight: 700; color: #0f172a;"><?php echo $dashboard_data['avg_min_per_student']; ?></div>
                        <p style="margin: 0; font-weight: 600; color: #475569;">Min Avg Per Students</p>
                        <p style="color: #10b981; font-size: 14px; margin: 4px 0 0 0; font-weight: 500;">↑ 10% This Week</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Bottom Stats -->
        <div class="bzw-bottom-stats">
            <div class="bzw-stat-card">
                <div class="bzw-stat-info">
                    <h3>New Classes</h3>
                    <div class="value" style="background: linear-gradient(135deg, #3b82f6 0%, #0ea5e9 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;"><?php echo $dashboard_data['new_classes']; ?></div>
                </div>
                <div class="bzw-stat-icon">📅</div>
            </div>
            
            <div class="bzw-stat-card">
                <div class="bzw-stat-info">
                    <h3>People Accessing Platform</h3>
                    <div class="value" style="background: linear-gradient(135deg, #3b82f6 0%, #0ea5e9 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;"><?php echo $dashboard_data['platform_users']; ?></div>
                    <a href="#" style="color: #3b82f6; text-decoration: none; font-size: 14px; font-weight: 600;">This Week →</a>
                </div>
                <div class="bzw-stat-icon" style="color: #3b82f6;">👥</div>
            </div>
            
            <div class="bzw-stat-card">
                <div class="bzw-stat-info">
                    <h3>Repeat Classes</h3>
                    <div class="value" style="background: linear-gradient(135deg, #f59e0b 0%, #f97316 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;"><?php echo $dashboard_data['repeat_classes']; ?></div>
                </div>
                <div class="bzw-stat-icon">🔄</div>
            </div>
        </div>
        </div>
        
        <!-- JavaScript for Filtering -->
        <script>
        jQuery(document).ready(function($) {
            // Handle apply filters button
            $('#bzw-apply-filters').on('click', function() {
                var programId = $('#bzw-program-filter').val();
                var startDate = $('#bzw-start-date').val();
                var endDate = $('#bzw-end-date').val();

                // Show loading state
                $('.bzw-filterable-stats').addClass('bzw-stats-loading');

                // Make AJAX request
                $.ajax({
                    url: '<?php echo admin_url('admin-ajax.php'); ?>',
                    type: 'POST',
                    data: {
                        action: 'filter_dashboard_stats',
                        program_id: programId,
                        start_date: startDate,
                        end_date: endDate,
                        nonce: '<?php echo wp_create_nonce('dashboard_filter_nonce'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            // Update the stats
                            updateDashboardStats(response.data);
                        }
                        $('.bzw-filterable-stats').removeClass('bzw-stats-loading');
                    },
                    error: function() {
                        alert('Error applying filters. Please try again.');
                        $('.bzw-filterable-stats').removeClass('bzw-stats-loading');
                    }
                });
            });
            
            // Function to update dashboard stats
            function updateDashboardStats(data) {
                // Update stats using data attributes
                $('.bzw-filterable-stats .value[data-stat="schools"]').text(data.schools);
                $('.bzw-filterable-stats .value[data-stat="teachers"]').text(data.teachers);
                $('.bzw-filterable-stats .value[data-stat="classrooms"]').text(data.classrooms);
                $('.bzw-filterable-stats .value[data-stat="students"]').text(data.students);
                
                // Add animation effect
                $('.bzw-filterable-stats .value').each(function() {
                    $(this).css('transform', 'scale(1.1)');
                    setTimeout(() => {
                        $(this).css('transform', 'scale(1)');
                    }, 300);
                });
            }
            
            // Auto-apply filters when program selection changes
            $('#bzw-program-filter').on('change', function() {
                $('#bzw-apply-filters').click();
            });
        });
        </script>
    </main>
</div>