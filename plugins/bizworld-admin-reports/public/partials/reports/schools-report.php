<?php
/**
 * Schools Report Template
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
$debug_logs[] = '[' . date('Y-m-d H:i:s') . '] Starting schools-report.php execution';

// Get current user info for debugging
$current_user_id = get_current_user_id();
$is_admin = current_user_can('manage_options');
$debug_logs[] = '[' . date('Y-m-d H:i:s') . '] Current user: ID=' . $current_user_id . ', Is Admin=' . ($is_admin ? 'Yes' : 'No');

// Pass minimal data to JavaScript - all actual data will be loaded via AJAX
wp_localize_script('bizworld-admin-reports-public-main', 'bizworldSchoolsData', [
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

// Add JavaScript directly to the page for debugging
?>
<script type="text/javascript">
// Export functionality is now loaded from external file: public/js/modules/schools-export.js

// Make sure the BizWorldSchoolGroupsReport namespace exists for the frontend
document.addEventListener('DOMContentLoaded', function() {
    console.log('BizWorld Schools Report - DOM Loaded v' + bizworldSchoolsData.debugInfo.version);
    
    // No direct initialization needed - using inline onclick handler instead
    // Initialize reports with diagnostic logging
    try {
        // Initialize school groups report if available
        if (typeof window.BizWorldSchoolGroupsReport !== 'undefined') {
            window.BizWorldSchoolGroupsReport.init();
        } else {
            console.warn('BizWorldSchoolGroupsReport object not found, creating fallback');
            
            // Create fallback object that loads all data via AJAX
            window.BizWorldSchoolGroupsReport = {
                init: function() {
                    console.log('BizWorldSchoolGroupsReport.init called (fallback)');
                    this.cache();
                    this.bindEvents();
                    this.initSortableColumns();
                    this.loadSchools();
                },
                
                // Rest of the implementation...
            };
            
            // Initialize the fallback
            window.BizWorldSchoolGroupsReport.init();
        }
        
        // Initialize export functionality if available
        if (window.BizWorldExport && typeof window.BizWorldExport.init === 'function') {
            console.log('Initializing BizWorld Export for Schools Report');
            window.BizWorldExport.init({
                fileNamePrefix: 'bizworld-schools-'
            });
            
            // Make schools data available for export
            BizWorldExport.schoolsData = function() {
                return window.BizWorldSchoolGroupsReport?.schools || [];
            };
        } else {
            console.warn('BizWorldExport not found or init method not available');
        }
                
                cache: function() {
                    this.$container = $('.bizworld-schools-report');
                    this.$statsContainer = $('.bizworld-schools-stats-grid');
                    this.$table = this.$container.find('.bizworld-schools-table');
                    this.$tableBody = this.$table.find('tbody');
                    this.$refreshBtn = this.$container.find('#bizworld-schools-refresh');
                    this.$searchInput = this.$container.find('#bizworld-schools-search');
                    this.$sortHeaders = this.$table.find('th.sortable');
                    this.$rowTemplate = $('#bizworld-school-row-template');
                    
                    this.sortBy = 'name';
                    this.sortOrder = 'asc';
                    this.schools = [];
                },
                
                bindEvents: function() {
                    this.$refreshBtn.on('click', this.loadSchools.bind(this));
                    this.$searchInput.on('input', this.filterSchools.bind(this));
                    this.$sortHeaders.on('click', this.handleSort.bind(this));
                },
                
                initSortableColumns: function() {
                    this.$sortHeaders.each((_, header) => {
                        const $header = $(header);
                        if (!$header.find('.bizworld-sort-icon').length) {
                            $header.append('<span class="bizworld-sort-icon dashicons dashicons-arrow-up-alt2"></span>');
                        }
                        
                        if ($header.data('sort') === this.sortBy) {
                            const iconClass = this.sortOrder === 'asc' ? 'dashicons-arrow-up' : 'dashicons-arrow-down';
                            $header.find('.bizworld-sort-icon')
                                .removeClass('dashicons-arrow-up-alt2')
                                .addClass(iconClass);
                        }
                    });
                },
                
                loadSchools: function() {
                    this.showLoading();
                    
                    $.ajax({
                        url: bizworldAdminReports.ajaxUrl,
                        type: 'POST',
                        data: {
                            action: 'get_school_groups_data',
                            nonce: bizworldAdminReports.nonce,
                            orderBy: this.sortBy,
                            order: this.sortOrder
                        },
                        success: (response) => {
                            console.log('Schools loaded successfully:', response);
                            this.hideLoading();
                            
                            if (response.success) {
                                this.schools = response.data.schools;
                                this.renderSchools();
                                this.updateStats(response.data.stats);
                            } else {
                                console.error('Error loading schools:', response.data?.message || 'Unknown error');
                                this.showError(response.data?.message || 'Error loading schools.');
                            }
                        },
                        error: (xhr, status, error) => {
                            console.error('AJAX error loading schools:', status, error);
                            this.hideLoading();
                            this.showError('Error loading schools. Please try again.');
                        }
                    });
                },
                
                renderSchools: function() {
                    this.$tableBody.empty();
                    
                    if (this.schools.length === 0) {
                        this.$tableBody.html('<tr><td colspan="5" class="bizworld-schools-no-results">No schools found.</td></tr>');
                        return;
                    }
                    
                    this.schools.forEach(school => {
                        const rowHtml = this.$rowTemplate.html()
                            .replace(/{id}/g, school.id)
                            .replace(/{name}/g, school.name)
                            .replace(/{total_students}/g, school.total_students || 0)
                            .replace(/{total_classes}/g, school.total_classes || 0)
                            .replace(/{total_teachers}/g, school.total_teachers || 0)
                            .replace(/{district}/g, school.district || '')
                            .replace(/{performance}/g, (school.performance || 0) + '%');
                        
                        this.$tableBody.append(rowHtml);
                    });
                },
                
                updateStats: function(stats) {
                    $('#total-schools .bizworld-schools-stat-number').text(stats.total_schools || 0);
                    $('#total-students .bizworld-schools-stat-number').text(stats.total_students || 0);
                    $('#avg-students .bizworld-schools-stat-number').text(stats.average_students_per_school || 0);
                    
                    if (stats.largest_school && stats.largest_school.name) {
                        $('#largest-school .bizworld-schools-stat-text').text(
                            stats.largest_school.name + ' (' + stats.largest_school.students + ')'
                        );
                    } else {
                        $('#largest-school .bizworld-schools-stat-text').text('--');
                    }
                },
                
                filterSchools: function() {
                    const searchTerm = this.$searchInput.val().toLowerCase();
                    
                    if (!searchTerm) {
                        this.renderSchools();
                        return;
                    }
                    
                    const filteredSchools = this.schools.filter(school => 
                        school.name.toLowerCase().includes(searchTerm)
                    );
                    
                    this.$tableBody.empty();
                    
                    if (filteredSchools.length === 0) {
                        this.$tableBody.html('<tr><td colspan="5" class="bizworld-schools-no-results">No matching schools found.</td></tr>');
                        return;
                    }
                    
                    filteredSchools.forEach(school => {
                        const rowHtml = this.$rowTemplate.html()
                            .replace(/{id}/g, school.id)
                            .replace(/{name}/g, school.name)
                            .replace(/{total_students}/g, school.total_students || 0)
                            .replace(/{total_classes}/g, school.total_classes || 0)
                            .replace(/{total_teachers}/g, school.total_teachers || 0)
                            .replace(/{district}/g, school.district || '')
                            .replace(/{performance}/g, (school.performance || 0) + '%');
                        
                        this.$tableBody.append(rowHtml);
                    });
                },
                
                handleSort: function(e) {
                    const $header = $(e.currentTarget);
                    const sortBy = $header.data('sort');
                    
                    if (!sortBy) return;
                    
                    if (sortBy === this.sortBy) {
                        this.sortOrder = this.sortOrder === 'asc' ? 'desc' : 'asc';
                    } else {
                        this.sortBy = sortBy;
                        this.sortOrder = 'asc';
                    }
                    
                    this.$sortHeaders.find('.bizworld-sort-icon')
                        .removeClass('dashicons-arrow-up dashicons-arrow-down')
                        .addClass('dashicons-arrow-up-alt2');
                    
                    const $icon = $header.find('.bizworld-sort-icon');
                    $icon.removeClass('dashicons-arrow-up-alt2')
                        .addClass(this.sortOrder === 'asc' ? 'dashicons-arrow-up' : 'dashicons-arrow-down');
                    
                    // Sort the schools array
                    this.sortSchools();
                    this.renderSchools();
                },
                
                sortSchools: function() {
                    const sortBy = this.sortBy;
                    const sortOrder = this.sortOrder;
                    
                    this.schools.sort((a, b) => {
                        let valueA, valueB;
                        
                        // Handle different data types
                        if (sortBy === 'name') {
                            valueA = a.name.toLowerCase();
                            valueB = b.name.toLowerCase();
                        } else if (sortBy === 'total_students' || sortBy === 'total_classes' || sortBy === 'total_teachers') {
                            valueA = parseInt(a[sortBy]) || 0;
                            valueB = parseInt(b[sortBy]) || 0;
                        } else if (sortBy === 'created_date') {
                            valueA = new Date(a.date_created || 0);
                            valueB = new Date(b.date_created || 0);
                        } else if (sortBy === 'performance') {
                            valueA = parseFloat(a.performance || 0);
                            valueB = parseFloat(b.performance || 0);
                        } else {
                            valueA = a[sortBy];
                            valueB = b[sortBy];
                        }
                        
                        // Compare values
                        if (valueA < valueB) {
                            return sortOrder === 'asc' ? -1 : 1;
                        }
                        if (valueA > valueB) {
                            return sortOrder === 'asc' ? 1 : -1;
                        }
                        return 0;
                    });
                },
                
                showLoading: function() {
                    if (!this.$loading) {
                        this.$loading = $('<div class="bizworld-schools-loading"><span class="dashicons dashicons-update bizworld-spinner"></span> Loading...</div>');
                    }
                    this.$tableBody.html(this.$loading);
                },
                
                hideLoading: function() {
                    if (this.$loading) {
                        this.$loading.remove();
                    }
                },
                
                showError: function(message) {
                    this.$tableBody.html(`<tr><td colspan="5" class="bizworld-schools-error">${message}</td></tr>`);
                }
            };
        }
        
        if (window.BizWorldSchoolGroupsReport && typeof window.BizWorldSchoolGroupsReport.init === 'function') {
            window.BizWorldSchoolGroupsReport.init();
        } else {
            console.error('BizWorldSchoolGroupsReport.init is not a function');
        }
    } catch (e) {
        console.error('Error initializing BizWorldSchoolGroupsReport:', e);
    }
    
    // Debug data and script loading
    console.log('Debug - Scripts loaded:', {
        'mainScriptRegistered': <?php echo wp_script_is('bizworld-admin-reports-public-main', 'registered') ? 'true' : 'false' ?>,
        'mainScriptEnqueued': <?php echo wp_script_is('bizworld-admin-reports-public-main', 'enqueued') ? 'true' : 'false' ?>,
        'schoolGroupsScriptRegistered': <?php echo wp_script_is('bizworld-admin-reports-school-groups-report', 'registered') ? 'true' : 'false' ?>,
        'schoolGroupsScriptEnqueued': <?php echo wp_script_is('bizworld-admin-reports-school-groups-report', 'enqueued') ? 'true' : 'false' ?>
    });
});
</script>

<div class="bizworld-schools-report">
    <div class="bizworld-schools-stats-grid">
        <!-- School Statistics -->
        <div class="bizworld-schools-stat-card primary-stat" id="total-schools">
            <h3><?php echo esc_html__('Total Schools', 'bizworld-admin-reports'); ?></h3>
            <div class="bizworld-schools-stat-value">
                <span class="dashicons dashicons-building"></span>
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
            <h3><?php echo esc_html__('Total Educators', 'bizworld-admin-reports'); ?></h3>
            <div class="bizworld-schools-stat-value">
                <span class="dashicons dashicons-businessman"></span>
                <span class="bizworld-schools-stat-number">--</span>
            </div>
        </div>
        
        <div class="bizworld-schools-stat-card" id="total-classrooms">
            <h3><?php echo esc_html__('Total Classrooms', 'bizworld-admin-reports'); ?></h3>
            <div class="bizworld-schools-stat-value">
                <span class="dashicons dashicons-book"></span>
                <span class="bizworld-schools-stat-number">--</span>
            </div>
        </div>
        
        <!-- Classroom Statistics -->
        <div class="bizworld-schools-stat-card secondary-stat" id="avg-students-per-classroom">
            <h3><?php echo esc_html__('Avg. Students / Classroom', 'bizworld-admin-reports'); ?></h3>
            <div class="bizworld-schools-stat-value">
                <span class="dashicons dashicons-chart-line"></span>
                <span class="bizworld-schools-stat-number">--</span>
            </div>
        </div>
        
        <div class="bizworld-schools-stat-card secondary-stat" id="avg-educators-per-classroom">
            <h3><?php echo esc_html__('Avg. Educators / Classroom', 'bizworld-admin-reports'); ?></h3>
            <div class="bizworld-schools-stat-value">
                <span class="dashicons dashicons-admin-users"></span>
                <span class="bizworld-schools-stat-number">--</span>
            </div>
        </div>
        
        <div class="bizworld-schools-stat-card secondary-stat" id="avg-classrooms-per-school">
            <h3><?php echo esc_html__('Avg. Classrooms / School', 'bizworld-admin-reports'); ?></h3>
            <div class="bizworld-schools-stat-value">
                <span class="dashicons dashicons-analytics"></span>
                <span class="bizworld-schools-stat-number">--</span>
            </div>
        </div>
        
        <div class="bizworld-schools-stat-card secondary-stat" id="avg-students">
            <h3><?php echo esc_html__('Avg. Students / School', 'bizworld-admin-reports'); ?></h3>
            <div class="bizworld-schools-stat-value">
                <span class="dashicons dashicons-chart-bar"></span>
                <span class="bizworld-schools-stat-number">--</span>
            </div>
        </div>
        
        <!-- Additional Information -->
        <div class="bizworld-schools-stat-card info-stat" id="largest-school">
            <h3><?php echo esc_html__('Largest School', 'bizworld-admin-reports'); ?></h3>
            <div class="bizworld-schools-stat-value">
                <span class="dashicons dashicons-awards"></span>
                <span class="bizworld-schools-stat-text">--</span>
            </div>
        </div>
    </div>
    
    <div class="bizworld-schools-table-container">
        <div class="bizworld-schools-table-filters">
            <div class="bizworld-schools-search">
                <input type="text" id="bizworld-schools-search" placeholder="<?php echo esc_attr__('Search schools...', 'bizworld-admin-reports'); ?>">
                <button class="bizworld-schools-search-btn">
                    <span class="dashicons dashicons-search"></span>
                </button>
            </div>
            
            <div class="bizworld-schools-actions" style="display: flex;">
                <button id="bizworld-schools-refresh" class="bizworld-schools-btn">
                    <span class="dashicons dashicons-update"></span>
                    <?php echo esc_html__('Refresh', 'bizworld-admin-reports'); ?>
                </button>
                <div class="bizworld-export-buttons">
                    <button onclick="exportSchoolsTable()" class="bizworld-export-btn">
                        <span class="dashicons dashicons-media-spreadsheet"></span>
                        <span class="action-text"><?php echo esc_html__('Export CSV', 'bizworld-admin-reports'); ?></span>
                    </button>
                </div>
            </div>
        </div>
        
        <table class="bizworld-schools-table">
            <thead>
                <tr>
                    <th class="sortable" data-sort="name">
                        <?php echo esc_html__('School Name', 'bizworld-admin-reports'); ?>
                        <span class="bizworld-sort-icon dashicons dashicons-arrow-up-alt2"></span>
                    </th>
                    <th class="sortable" data-sort="total_students">
                        <?php echo esc_html__('Students', 'bizworld-admin-reports'); ?>
                        <span class="bizworld-sort-icon dashicons dashicons-arrow-up-alt2"></span>
                    </th>
                    <th class="sortable" data-sort="total_teachers">
                        <?php echo esc_html__('Teachers', 'bizworld-admin-reports'); ?>
                        <span class="bizworld-sort-icon dashicons dashicons-arrow-up-alt2"></span>
                    </th>
                    <th class="sortable" data-sort="total_classes">
                        <?php echo esc_html__('Classrooms', 'bizworld-admin-reports'); ?>
                        <span class="bizworld-sort-icon dashicons dashicons-arrow-up-alt2"></span>
                    </th>
                    <th class="sortable" data-sort="district">
                        <?php echo esc_html__('District', 'bizworld-admin-reports'); ?>
                        <span class="bizworld-sort-icon dashicons dashicons-arrow-up-alt2"></span>
                    </th>
                    <!-- <th class="sortable" data-sort="membership_end_date">
                        <?php echo esc_html__('Membership Ends', 'bizworld-admin-reports'); ?>
                        <span class="bizworld-sort-icon dashicons dashicons-arrow-up-alt2"></span>
                    </th> -->
                </tr>
            </thead>
            <tbody>
                <tr class="bizworld-schools-loading">
                    <td colspan="5">
                        <span class="dashicons dashicons-update bizworld-spinner"></span>
                        <?php echo esc_html__('Loading schools data...', 'bizworld-admin-reports'); ?>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Templates -->
<script type="text/template" id="bizworld-school-row-template">
    <tr>
        <td><a href="{url}" class="school-link" target="_blank">{name}</a></td>
        <td>{total_students}</td>
        <td>{total_teachers}</td>
        <td>{total_classes}</td>
        <td>{district}</td>
    </tr>
</script>

<!-- Modal -->
<div id="bizworld-members-modal" class="bizworld-modal">
    <div class="bizworld-modal-content">
        <div class="bizworld-modal-header">
            <h3 id="bizworld-modal-title"><?php echo esc_html__('School Members', 'bizworld-admin-reports'); ?></h3>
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
.school-link {
    text-decoration: none;
    color: #2271b1;
    font-weight: 500;
    transition: text-decoration 0.2s ease;
}
.school-link:hover {
    text-decoration: underline;
}

/* Export button styles */
.bizworld-ajax-export-btn {
    display: flex;
    align-items: center;
    background: #0073aa;
    color: white;
    border: none;
    padding: 8px 15px;
    border-radius: 4px;
    cursor: pointer;
    transition: background-color 0.3s;
}

.bizworld-ajax-export-btn:hover {
    background: #005f8b;
}

.bizworld-ajax-export-btn .dashicons {
    margin-right: 5px;
}

.bizworld-ajax-export-btn:disabled {
    opacity: 0.7;
    cursor: not-allowed;
}

.bizworld-spinner {
    animation: spinner 1s linear infinite;
}

@keyframes spinner {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}
</style>
