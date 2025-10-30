<?php
/**
 * Classrooms Report Template
 *
 * @package    BizWorld_Admin_Reports
 * @subpackage BizWorld_Admin_Reports/public/partials/reports
 */

// If this file is called directly, abort.
if (!defined('ABSPATH')) {
    exit;
}

// Pass data to JavaScript
wp_localize_script('bizworld-admin-reports-public-main', 'bizworldClassroomsData', [
    'ajaxUrl' => admin_url('admin-ajax.php'),
    'nonce' => wp_create_nonce('bizworld_admin_reports_nonce'),
    'debugInfo' => [
        'userId' => get_current_user_id(),
        'isAdmin' => current_user_can('manage_options'),
        'timestamp' => time(),
        'version' => BIZWORLD_ADMIN_REPORTS_VERSION,
    ]
]);
?>

<script type="text/javascript">
document.addEventListener('DOMContentLoaded', function() {
    console.log('BizWorld Classrooms Assessment Report - DOM Loaded');
    
    // Initialize classroom assessments reports
    initClassroomAssessmentsReport();
});

function initClassroomAssessmentsReport() {
    // Show loading
    document.querySelector('.bizworld-classroom-loading').style.display = 'table-row';
    
    // Fetch classroom assessments data
    fetch(bizworldClassroomsData.ajaxUrl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            'action': 'get_classroom_assessments_data',
            'security': bizworldClassroomsData.nonce
        })
    })
    .then(response => response.json())
    .then(data => {
        console.log('AJAX Response:', data); // Debug log
        if (data.success) {
            console.log('Data.data:', data.data); // Debug log
            console.log('Classrooms:', data.data.classrooms); // Debug log
            console.log('Totals:', data.data.totals); // Debug log
            renderClassroomsTable(data.data.classrooms, data.data.totals);
        } else {
            showError('Failed to load classroom data');
        }
    })
    .catch(error => {
        console.error('Error fetching classroom data:', error);
        showError('Error loading classroom data');
    });
}

function renderClassroomsTable(classrooms, totals) {
    console.log('renderClassroomsTable called with:', { classrooms, totals }); // Debug log
    
    // Hide loading row
    document.querySelector('.bizworld-classroom-loading').style.display = 'none';
    
    // Calculate and render statistics - add a small delay to ensure DOM is ready
    setTimeout(() => {
        renderClassroomStatistics(classrooms, totals);
    }, 100);
    
    const tbody = document.querySelector('.bizworld-classrooms-table tbody');
    
    // Clear existing rows except loading row
    Array.from(tbody.querySelectorAll('tr:not(.bizworld-classroom-loading)'))
        .forEach(row => row.remove());
    
    if (classrooms.length === 0) {
        const emptyRow = document.createElement('tr');
        emptyRow.innerHTML = `<td colspan="7" class="bizworld-empty-message">No classroom data found</td>`;
        tbody.appendChild(emptyRow);
        return;
    }
    
    // Add classroom data rows
    classrooms.forEach(classroom => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td><a href="${classroom.permalink}" class="classroom-link">${classroom.name}</a></td>
            <td>${classroom.parent_name}</td>
            <td>${classroom.students}</td>
            <td>${classroom.educators}</td>
            <td>${classroom.pre_assessments}</td>
            <td>${classroom.post_assessments}</td>
        `;
        tbody.appendChild(row);
    });
    
    // Initialize sorting
    initTableSorting();
}

function renderClassroomStatistics(classrooms, totals) {
    console.log('Rendering statistics with totals:', totals); // Debug log
    
    // Use backend-provided totals instead of calculating on frontend
    const totalStudents = totals.totalStudents || 0;
    const totalEducators = totals.totalEducators || 0;
    const totalPreAssessments = totals.totalPreAssessments || 0;
    const totalPostAssessments = totals.totalPostAssessments || 0;
    
    console.log('Parsed values:', { totalStudents, totalEducators, totalPreAssessments, totalPostAssessments }); // Debug log
    
    // Update statistics cards
    const studentsCard = document.getElementById('assessment-total-students');
    if (studentsCard) {
        const numberElement = studentsCard.querySelector('.bizworld-schools-stat-number');
        console.log('Students card found:', studentsCard, 'Number element:', numberElement); // Debug log
        if (numberElement) {
            numberElement.textContent = totalStudents;
        }
    }
    
    const educatorsCard = document.getElementById('total-educators');  
    if (educatorsCard) {
        const numberElement = educatorsCard.querySelector('.bizworld-schools-stat-number');
        console.log('Educators card found:', educatorsCard, 'Number element:', numberElement); // Debug log
        if (numberElement) {
            numberElement.textContent = totalEducators;
        }
    }
    
    const preAssessmentsCard = document.getElementById('total-pre-assessments');
    if (preAssessmentsCard) {
        const numberElement = preAssessmentsCard.querySelector('.bizworld-schools-stat-number');
        console.log('Pre-assessments card found:', preAssessmentsCard, 'Number element:', numberElement); // Debug log
        if (numberElement) {
            numberElement.textContent = totalPreAssessments;
        }
    }
    
    const postAssessmentsCard = document.getElementById('total-post-assessments');
    if (postAssessmentsCard) {
        const numberElement = postAssessmentsCard.querySelector('.bizworld-schools-stat-number');
        console.log('Post-assessments card found:', postAssessmentsCard, 'Number element:', numberElement); // Debug log
        if (numberElement) {
            numberElement.textContent = totalPostAssessments;
        }
    }
}

function initTableSorting() {
    document.querySelectorAll('.bizworld-classrooms-table th.sortable').forEach(th => {
        th.addEventListener('click', function() {
            const table = th.closest('table');
            const tbody = table.querySelector('tbody');
            const rows = Array.from(tbody.querySelectorAll('tr:not(.bizworld-classroom-loading)'));
            
            // Skip if no data
            if (rows.length <= 1) return;
            
            // Get sort direction
            const sortDir = th.classList.contains('asc') ? 'desc' : 'asc';
            
            // Reset all headers
            table.querySelectorAll('th').forEach(header => {
                header.classList.remove('asc', 'desc');
                header.querySelector('.bizworld-sort-icon').classList.remove('dashicons-arrow-down-alt2', 'dashicons-arrow-up-alt2');
                header.querySelector('.bizworld-sort-icon').classList.add('dashicons-arrow-up-alt2');
            });
            
            // Set this header
            th.classList.add(sortDir);
            th.querySelector('.bizworld-sort-icon').classList.remove('dashicons-arrow-up-alt2', 'dashicons-arrow-down-alt2');
            th.querySelector('.bizworld-sort-icon').classList.add(sortDir === 'asc' ? 'dashicons-arrow-up-alt2' : 'dashicons-arrow-down-alt2');
            
            // Get column index
            const colIndex = Array.from(th.parentNode.children).indexOf(th);
            
            // Sort rows
            const sortedRows = rows.sort((a, b) => {
                const aValue = a.children[colIndex].textContent;
                const bValue = b.children[colIndex].textContent;
                
                // Numeric sort for number columns
                if (!isNaN(aValue) && !isNaN(bValue)) {
                    return sortDir === 'asc' 
                        ? parseFloat(aValue) - parseFloat(bValue)
                        : parseFloat(bValue) - parseFloat(aValue);
                }
                
                // String sort for text columns
                return sortDir === 'asc'
                    ? aValue.localeCompare(bValue)
                    : bValue.localeCompare(aValue);
            });
            
            // Remove existing rows
            rows.forEach(row => row.remove());
            
            // Add sorted rows
            sortedRows.forEach(row => tbody.appendChild(row));
        });
    });
}

function showError(message) {
    const tbody = document.querySelector('.bizworld-classrooms-table tbody');
    document.querySelector('.bizworld-classroom-loading').style.display = 'none';
    
    const errorRow = document.createElement('tr');
    errorRow.innerHTML = `<td colspan="7" class="bizworld-error-message">${message}</td>`;
    tbody.appendChild(errorRow);
}

function exportClassroomsTable() {
    fetch(bizworldClassroomsData.ajaxUrl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            'action': 'export_classroom_assessments',
            'security': bizworldClassroomsData.nonce
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            downloadCSV(data.data.filename, data.data.content);
        } else {
            alert('Failed to export data');
        }
    })
    .catch(error => {
        console.error('Error exporting classroom data:', error);
        alert('Error exporting data');
    });
}

function exportDetailedAssessments() {
    fetch(bizworldClassroomsData.ajaxUrl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            'action': 'export_detailed_assessments',
            'security': bizworldClassroomsData.nonce
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            downloadCSV(data.data.filename, data.data.content);
        } else {
            alert('Failed to export detailed data');
        }
    })
    .catch(error => {
        console.error('Error exporting detailed data:', error);
        alert('Error exporting detailed data');
    });
}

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

function searchClassrooms() {
    const searchTerm = document.getElementById('bizworld-classrooms-search').value.toLowerCase();
    const rows = document.querySelectorAll('.bizworld-classrooms-table tbody tr:not(.bizworld-classroom-loading)');
    
    rows.forEach(row => {
        if (row.querySelector('td.bizworld-empty-message') || row.querySelector('td.bizworld-error-message')) {
            return;
        }
        
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchTerm) ? '' : 'none';
    });
}
</script>

<div class="bizworld-classrooms-report">
    <!-- Page Title and Export Buttons -->
    <div class="bizworld-reports-header">
        <h2><?php echo esc_html__('Classroom Assessment Reports', 'bizworld-admin-reports'); ?></h2>
        <div class="bizworld-export-buttons">
            <button onclick="exportClassroomsTable()" class="bizworld-export-btn">
                <span class="dashicons dashicons-media-spreadsheet"></span>
                <?php echo esc_html__('Export Summary', 'bizworld-admin-reports'); ?>
            </button>
            <button onclick="exportDetailedAssessments()" class="bizworld-export-btn">
                <span class="dashicons dashicons-media-spreadsheet"></span>
                <?php echo esc_html__('Export Detailed Report', 'bizworld-admin-reports'); ?>
            </button>
        </div>
    </div>
    
    <!-- Statistics Cards Section -->
    <div class="bizworld-schools-stats-grid">
        <div class="bizworld-schools-stat-card primary-stat" id="assessment-total-students">
            <h3><?php echo esc_html__('Total Students', 'bizworld-admin-reports'); ?></h3>
            <div class="bizworld-schools-stat-value">
                <span class="dashicons dashicons-groups"></span>
                <span class="bizworld-schools-stat-number">--</span>
            </div>
        </div>
        
        <div class="bizworld-schools-stat-card primary-stat" id="total-educators">
            <h3><?php echo esc_html__('Total Educators', 'bizworld-admin-reports'); ?></h3>
            <div class="bizworld-schools-stat-value">
                <span class="dashicons dashicons-admin-users"></span>
                <span class="bizworld-schools-stat-number">--</span>
            </div>
        </div>
        
        <div class="bizworld-schools-stat-card secondary-stat" id="total-pre-assessments">
            <h3><?php echo esc_html__('Pre-Assessment Completions', 'bizworld-admin-reports'); ?></h3>
            <div class="bizworld-schools-stat-value">
                <span class="dashicons dashicons-yes"></span>
                <span class="bizworld-schools-stat-number">--</span>
            </div>
        </div>
        
        <div class="bizworld-schools-stat-card secondary-stat" id="total-post-assessments">
            <h3><?php echo esc_html__('Post-Assessment Completions', 'bizworld-admin-reports'); ?></h3>
            <div class="bizworld-schools-stat-value">
                <span class="dashicons dashicons-yes-alt"></span>
                <span class="bizworld-schools-stat-number">--</span>
            </div>
        </div>
    </div>
    
    <!-- Classrooms Table -->
    <div class="bizworld-schools-table-container">
        <div class="bizworld-schools-table-filters">
            <div class="bizworld-schools-search">
                <input type="text" id="bizworld-classrooms-search" placeholder="<?php echo esc_attr__('Search classrooms...', 'bizworld-admin-reports'); ?>" oninput="searchClassrooms()">
                <button class="bizworld-schools-search-btn" onclick="searchClassrooms()">
                    <span class="dashicons dashicons-search"></span>
                </button>
            </div>
        </div>
        
        <table class="bizworld-classrooms-table bizworld-schools-table">
            <thead>
                <tr>
                    <th class="sortable" data-sort="name">
                        <?php echo esc_html__('Classroom Name', 'bizworld-admin-reports'); ?>
                        <span class="bizworld-sort-icon dashicons dashicons-arrow-up-alt2"></span>
                    </th>
                    <th class="sortable" data-sort="parent_name">
                        <?php echo esc_html__('School/Program', 'bizworld-admin-reports'); ?>
                        <span class="bizworld-sort-icon dashicons dashicons-arrow-up-alt2"></span>
                    </th>
                    <th class="sortable" data-sort="students">
                        <?php echo esc_html__('Students', 'bizworld-admin-reports'); ?>
                        <span class="bizworld-sort-icon dashicons dashicons-arrow-up-alt2"></span>
                    </th>
                    <th class="sortable" data-sort="educators">
                        <?php echo esc_html__('Educators', 'bizworld-admin-reports'); ?>
                        <span class="bizworld-sort-icon dashicons dashicons-arrow-up-alt2"></span>
                    </th>
                    <th class="sortable" data-sort="pre_assessments">
                        <?php echo esc_html__('Pre-Assessment Completions', 'bizworld-admin-reports'); ?>
                        <span class="bizworld-sort-icon dashicons dashicons-arrow-up-alt2"></span>
                    </th>
                    <th class="sortable" data-sort="post_assessments">
                        <?php echo esc_html__('Post-Assessment Completions', 'bizworld-admin-reports'); ?>
                        <span class="bizworld-sort-icon dashicons dashicons-arrow-up-alt2"></span>
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr class="bizworld-classroom-loading">
                    <td colspan="7">
                        <span class="dashicons dashicons-update bizworld-spinner"></span>
                        <?php echo esc_html__('Loading classroom data...', 'bizworld-admin-reports'); ?>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal for details view -->
<div id="bizworld-classroom-details-modal" class="bizworld-modal">
    <div class="bizworld-modal-content">
        <div class="bizworld-modal-header">
            <h3 id="bizworld-modal-title"><?php echo esc_html__('Classroom Assessment Details', 'bizworld-admin-reports'); ?></h3>
            <span class="bizworld-modal-close">&times;</span>
        </div>
        <div class="bizworld-modal-body">
            <div class="bizworld-classroom-details-loading">
                <span class="dashicons dashicons-update bizworld-spinner"></span>
                <?php echo esc_html__('Loading details...', 'bizworld-admin-reports'); ?>
            </div>
            <div class="bizworld-classroom-details-container">
                <!-- Details will be loaded here -->
            </div>
        </div>
    </div>
</div>

<style>
.bizworld-reports-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}
.bizworld-export-buttons {
    display: flex;
    gap: 10px;
}
.bizworld-export-btn {
    display: flex;
    align-items: center;
    background: #0073aa;
    color: white;
    border: none;
    padding: 8px 15px;
    border-radius: 4px;
    cursor: pointer;
}
.bizworld-export-btn:hover {
    background: #005f8b;
}
.bizworld-export-btn .dashicons {
    margin-right: 5px;
}
.bizworld-empty-message, .bizworld-error-message {
    text-align: center;
    padding: 20px;
}
.bizworld-error-message {
    color: #d63638;
}
.classroom-link {
    text-decoration: none;
    color: #2271b1;
    transition: text-decoration 0.2s ease;
}
.classroom-link:hover {
    text-decoration: underline;
}
</style>
