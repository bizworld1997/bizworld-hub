<?php
/**
 * Programs Report Template
 *
 * @package    BizWorld_Admin_Reports
 * @subpackage BizWorld_Admin_Reports/public/partials/reports
 */

// If this file is called directly, abort.
if (!defined('ABSPATH')) {
    exit;
}

// Debug logs container
$debug_logs = [];
$debug_logs[] = '[' . date('Y-m-d H:i:s') . '] Starting programs-report.php execution';

// Get current user info for debugging
$current_user_id = get_current_user_id();
$is_admin = current_user_can('manage_options');
$debug_logs[] = '[' . date('Y-m-d H:i:s') . '] Current user: ID=' . $current_user_id . ', Is Admin=' . ($is_admin ? 'Yes' : 'No');

// Pass minimal data to JavaScript - all actual data will be loaded via AJAX
wp_localize_script('bizworld-admin-reports-public-main', 'bizworldProgramsData', [
    'ajaxUrl' => admin_url('admin-ajax.php'),
    'nonce' => wp_create_nonce('bizworld_admin_reports_nonce'),
    'debugInfo' => [
        'userId' => $current_user_id,
        'isAdmin' => $is_admin,
        'timestamp' => time(),
        'version' => BIZWORLD_ADMIN_REPORTS_VERSION,
        'logs' => $debug_logs
    ]
]);
$debug_logs[] = '[' . date('Y-m-d H:i:s') . '] Data localized to JS';

// Add debug panel
global $wpdb;
use BizWorld\AdminReports\DataHandlers\DataFetcher;
use BizWorld\AdminReports\Groups\ProgramGroupReporter;

$data_fetcher = DataFetcher::get_instance();
$program_reporter = ProgramGroupReporter::get_instance();

// Show debug info to admins only
if ($is_admin) {
    // Our debug info is already output via the debug panel above
}
?>

<script type="text/javascript">
// Make sure the BizWorldProgramGroupsReport namespace exists for the frontend
document.addEventListener('DOMContentLoaded', function() {
    console.log('BizWorld Programs Report - DOM Loaded v' + bizworldProgramsData.debugInfo.version);
    
    // Initialize programs reports
    try {
        console.log('Checking bizworldProgramsData object...', typeof bizworldProgramsData !== 'undefined' ? 'Exists' : 'Missing');
        console.log('Checking BizWorldProgramGroups object...', typeof window.BizWorldProgramGroups !== 'undefined' ? 'Exists' : 'Missing');
        
        if (window.BizWorldProgramGroups && typeof window.BizWorldProgramGroups.init === 'function') {
            window.BizWorldProgramGroups.init();
        } else {
            console.error('BizWorldProgramGroups.init is not a function');
        }
        
        // Initialize export button handler
        initExportButtonHandler();
    } catch (e) {
        console.error('Error initializing BizWorldProgramGroups:', e);
    }
});

// Initialize the export button handler
function initExportButtonHandler() {
    const exportBtn = document.getElementById('bizworld-program-export-csv');
    
    if (exportBtn) {
        exportBtn.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Check if we have a selected program
            if (!window.BizWorldProgramGroups || !window.BizWorldProgramGroups.selectedProgramId) {
                alert('Please select a program first before exporting.');
                return;
            }
            
            const programId = window.BizWorldProgramGroups.selectedProgramId;
            console.log('Exporting data for program ID:', programId);
            
            // Show loading state
            const originalBtnText = exportBtn.innerHTML;
            exportBtn.innerHTML = '<span class="dashicons dashicons-update bizworld-spinner"></span> Exporting...';
            exportBtn.disabled = true;
            
            // Send AJAX request to export selected program data
            fetch(bizworldProgramsData.ajaxUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    'action': 'export_selected_program_data',
                    'security': bizworldProgramsData.nonce,
                    'program_id': programId
                })
            })
            .then(response => response.json())
            .then(data => {
                console.log('Export response:', data);
                
                // Restore button state
                exportBtn.innerHTML = originalBtnText;
                exportBtn.disabled = false;
                
                if (data.success) {
                    downloadCSV(data.data.filename, data.data.content);
                } else {
                    alert('Failed to export program data: ' + (data.data && data.data.message ? data.data.message : 'Unknown error'));
                }
            })
            .catch(error => {
                console.error('Error exporting program data:', error);
                
                // Restore button state
                exportBtn.innerHTML = originalBtnText;
                exportBtn.disabled = false;
                
                alert('Error exporting program data');
            });
        });
    } else {
        console.error('Export button not found in DOM');
    }
}

// Helper function to download CSV file
function downloadCSV(filename, content) {
    const blob = new Blob([content], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.style.display = 'none';
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    window.URL.revokeObjectURL(url);
    document.body.removeChild(a);
}
</script>

<div class="bizworld-programs-report">
    <!-- General Programs Statistics -->
    <div class="bizworld-schools-stats-grid">
        <div class="bizworld-schools-stat-card primary-stat" id="total-programs">
            <h3><?php echo esc_html__('Total Programs', 'bizworld-admin-reports'); ?></h3>
            <div class="bizworld-schools-stat-value">
                <span class="dashicons dashicons-portfolio"></span>
                <span class="bizworld-schools-stat-number">--</span>
            </div>
        </div>
        
        <div class="bizworld-schools-stat-card primary-stat" id="total-classrooms">
            <h3><?php echo esc_html__('Total Classrooms', 'bizworld-admin-reports'); ?></h3>
            <div class="bizworld-schools-stat-value">
                <span class="dashicons dashicons-book"></span>
                <span class="bizworld-schools-stat-number">--</span>
            </div>
        </div>
        
        <div class="bizworld-schools-stat-card primary-stat" id="total-students">
            <h3><?php echo esc_html__('Total Students', 'bizworld-admin-reports'); ?></h3>
            <div class="bizworld-schools-stat-value">
                <span class="dashicons dashicons-groups"></span>
                <span class="bizworld-schools-stat-number">--</span>
            </div>
        </div>
        
        <div class="bizworld-schools-stat-card" id="total-teachers">
            <h3><?php echo esc_html__('Total Teachers', 'bizworld-admin-reports'); ?></h3>
            <div class="bizworld-schools-stat-value">
                <span class="dashicons dashicons-businessman"></span>
                <span class="bizworld-schools-stat-number">--</span>
            </div>
        </div>
        
        <div class="bizworld-schools-stat-card" id="total-members">
            <h3><?php echo esc_html__('Total Members', 'bizworld-admin-reports'); ?></h3>
            <div class="bizworld-schools-stat-value">
                <span class="dashicons dashicons-admin-users"></span>
                <span class="bizworld-schools-stat-number">--</span>
            </div>
        </div>
        
        <!-- Program Averages -->
        <div class="bizworld-schools-stat-card secondary-stat" id="avg-classrooms-per-program">
            <h3><?php echo esc_html__('Avg. Classrooms / Program', 'bizworld-admin-reports'); ?></h3>
            <div class="bizworld-schools-stat-value">
                <span class="dashicons dashicons-analytics"></span>
                <span class="bizworld-schools-stat-number">--</span>
            </div>
        </div>
        
        <div class="bizworld-schools-stat-card secondary-stat" id="avg-students-per-classroom">
            <h3><?php echo esc_html__('Avg. Students / Classroom', 'bizworld-admin-reports'); ?></h3>
            <div class="bizworld-schools-stat-value">
                <span class="dashicons dashicons-chart-line"></span>
                <span class="bizworld-schools-stat-number">--</span>
            </div>
        </div>
        
        <div class="bizworld-schools-stat-card secondary-stat" id="avg-teachers-per-classroom">
            <h3><?php echo esc_html__('Avg. Teachers / Classroom', 'bizworld-admin-reports'); ?></h3>
            <div class="bizworld-schools-stat-value">
                <span class="dashicons dashicons-admin-users"></span>
                <span class="bizworld-schools-stat-number">--</span>
            </div>
        </div>
        
        <!-- Additional Information -->
        <div class="bizworld-schools-stat-card info-stat" id="largest-program">
            <h3><?php echo esc_html__('Largest Program', 'bizworld-admin-reports'); ?></h3>
            <div class="bizworld-schools-stat-value">
                <span class="dashicons dashicons-awards"></span>
                <span class="bizworld-schools-stat-text">--</span>
            </div>
        </div>
    </div>
    
    <!-- Program Selector -->
    <div class="bizworld-program-selector-container">
        <div class="bizworld-schools-table-filters">
            <div class="bizworld-program-selector-wrapper">
                <label for="bizworld-program-selector"><?php echo esc_html__('Select Program:', 'bizworld-admin-reports'); ?></label>
                <select id="bizworld-program-selector" class="bizworld-program-selector">
                    <option value=""><?php echo esc_html__('Loading programs...', 'bizworld-admin-reports'); ?></option>
                </select>
            </div>
            
            <div class="bizworld-schools-actions">
                <button id="bizworld-programs-refresh" class="bizworld-schools-btn">
                    <span class="dashicons dashicons-update"></span>
                    <?php echo esc_html__('Refresh', 'bizworld-admin-reports'); ?>
                </button>
                <button id="bizworld-program-export-csv" class="bizworld-export-btn bizworld-export-csv">
                    <span class="dashicons dashicons-media-spreadsheet"></span>
                    <span class="action-text"><?php echo esc_html__('Export CSV', 'bizworld-admin-reports'); ?></span>
                </button>
            </div>
        </div>
    </div>
    
    <!-- Selected Program Statistics -->
    <div class="bizworld-selected-program-stats" style="display: none;">
        <h3><?php echo esc_html__('Selected Program Statistics', 'bizworld-admin-reports'); ?></h3>
        <div class="bizworld-schools-stats-grid">
            <div class="bizworld-schools-stat-card primary-stat" id="selected-program-name">
                <h3><?php echo esc_html__('Program Name', 'bizworld-admin-reports'); ?></h3>
                <div class="bizworld-schools-stat-value">
                    <span class="dashicons dashicons-portfolio"></span>
                    <span class="bizworld-schools-stat-text">--</span>
                </div>
            </div>
            
            <div class="bizworld-schools-stat-card primary-stat" id="selected-program-classrooms">
                <h3><?php echo esc_html__('Classrooms', 'bizworld-admin-reports'); ?></h3>
                <div class="bizworld-schools-stat-value">
                    <span class="dashicons dashicons-book"></span>
                    <span class="bizworld-schools-stat-number">--</span>
                </div>
            </div>
            
            <div class="bizworld-schools-stat-card primary-stat" id="selected-program-students">
                <h3><?php echo esc_html__('Students', 'bizworld-admin-reports'); ?></h3>
                <div class="bizworld-schools-stat-value">
                    <span class="dashicons dashicons-groups"></span>
                    <span class="bizworld-schools-stat-number">--</span>
                </div>
            </div>
            
            <div class="bizworld-schools-stat-card" id="selected-program-teachers">
                <h3><?php echo esc_html__('Teachers', 'bizworld-admin-reports'); ?></h3>
                <div class="bizworld-schools-stat-value">
                    <span class="dashicons dashicons-businessman"></span>
                    <span class="bizworld-schools-stat-number">--</span>
                </div>
            </div>
            
            <div class="bizworld-schools-stat-card info-stat" id="selected-largest-classroom">
                <h3><?php echo esc_html__('Largest Classroom', 'bizworld-admin-reports'); ?></h3>
                <div class="bizworld-schools-stat-value">
                    <span class="dashicons dashicons-awards"></span>
                    <span class="bizworld-schools-stat-text">--</span>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Classrooms Table -->
    <div class="bizworld-schools-table-container">
        <div class="bizworld-schools-table-filters">
            <div class="bizworld-schools-search">
                <input type="text" id="bizworld-programs-search" placeholder="<?php echo esc_attr__('Search classrooms...', 'bizworld-admin-reports'); ?>">
                <button class="bizworld-schools-search-btn">
                    <span class="dashicons dashicons-search"></span>
                </button>
            </div>
        </div>
        
        <table class="bizworld-programs-table bizworld-schools-table">
            <thead>
                <tr>
                    <th class="sortable" data-sort="name">
                        <?php echo esc_html__('Classroom Name', 'bizworld-admin-reports'); ?>
                        <span class="bizworld-sort-icon dashicons dashicons-arrow-up-alt2"></span>
                    </th>
                    <th class="sortable" data-sort="student_count">
                        <?php echo esc_html__('Students', 'bizworld-admin-reports'); ?>
                        <span class="bizworld-sort-icon dashicons dashicons-arrow-up-alt2"></span>
                    </th>
                    <th class="sortable" data-sort="teacher_count">
                        <?php echo esc_html__('Teachers', 'bizworld-admin-reports'); ?>
                        <span class="bizworld-sort-icon dashicons dashicons-arrow-up-alt2"></span>
                    </th>
                    <th class="sortable" data-sort="membership_end_date">
                        <?php echo esc_html__('Membership Ends', 'bizworld-admin-reports'); ?>
                        <span class="bizworld-sort-icon dashicons dashicons-arrow-up-alt2"></span>
                    </th>
                    <th class="bizworld-schools-actions-col">
                        <?php echo esc_html__('Actions', 'bizworld-admin-reports'); ?>
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr class="bizworld-schools-loading">
                    <td colspan="6">
                        <span class="dashicons dashicons-update bizworld-spinner"></span>
                        <?php echo esc_html__('Loading programs data...', 'bizworld-admin-reports'); ?>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Templates -->
<script type="text/template" id="bizworld-classroom-row-template">
    <tr>
        <td>{name}</td>
        <td>{student_count}</td>
        <td>{teacher_count}</td>
        <td class="{subscription_status}">{membership_end_date}</td>
        <td class="bizworld-schools-actions-col">
            <a href="#" class="bizworld-view-members-btn" data-id="{id}" data-name="{name}">
                <span class="dashicons dashicons-groups"></span>
                <span class="action-text"><?php echo esc_html__('Members', 'bizworld-admin-reports'); ?></span>
            </a>
            <a href="{url}" class="bizworld-view-school-btn" target="_blank">
                <span class="dashicons dashicons-visibility"></span>
                <span class="action-text"><?php echo esc_html__('View', 'bizworld-admin-reports'); ?></span>
            </a>
        </td>
    </tr>
</script>

<!-- Modal (reuse the same modal from schools) -->
<div id="bizworld-members-modal" class="bizworld-modal">
    <div class="bizworld-modal-content">
        <div class="bizworld-modal-header">
            <h3 id="bizworld-modal-title"><?php echo esc_html__('Classroom Members', 'bizworld-admin-reports'); ?></h3>
            <span class="bizworld-modal-close">&times;</span>
        </div>
        <div class="bizworld-modal-body">
            <div class="bizworld-members-loading">
                <span class="dashicons dashicons-update bizworld-spinner"></span>
                <?php echo esc_html__('Loading members data...', 'bizworld-admin-reports'); ?>
            </div>
            
            <div class="bizworld-members-container">
                <div class="bizworld-profile-types-chart-container">
                    <canvas id="bizworld-profile-types-chart"></canvas>
                </div>
                
                <div class="bizworld-members-table-container">
                    <table class="bizworld-members-table">
                        <thead>
                            <tr>
                                <th><?php echo esc_html__('Member Type', 'bizworld-admin-reports'); ?></th>
                                <th><?php echo esc_html__('Count', 'bizworld-admin-reports'); ?></th>
                                <th><?php echo esc_html__('Percentage', 'bizworld-admin-reports'); ?></th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Member row template -->
<script type="text/template" id="bizworld-member-row-template">
    <tr>
        <td>{name}</td>
        <td>{count}</td>
        <td>{percentage}%</td>
    </tr>
</script>

<style>
/* Export Button Styles */
.bizworld-export-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 5px 10px;
    background: #2271b1;
    color: #fff;
    border: none;
    border-radius: 3px;
    cursor: pointer;
    font-size: 13px;
    margin-left: 8px;
    transition: background 0.2s ease;
}

.bizworld-export-btn:hover {
    background: #135e96;
}

.bizworld-export-btn .dashicons {
    margin-right: 5px;
}

/* Spinner for loading state */
.bizworld-spinner {
    animation: bizworld-spin 2s linear infinite;
}

@keyframes bizworld-spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}
</style>
