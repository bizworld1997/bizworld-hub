/**
 * Program Groups Report Module
 *
 * @package    BizWorld_Admin_Reports
 * @subpackage BizWorld_Admin_Reports/public/js/modules
 */

/* global jQuery, bizworldProgramsData, Chart */

(function($) {
    'use strict';

    /**
     * Program Groups Report Module
     */
    const BizWorldProgramGroups = {
        /**
         * Initialize the module
         */
        init: function() {
            // Prevent multiple initializations
            if (this.initialized) {
                console.log('BizWorld Program Groups Report Module already initialized, skipping');
                return;
            }
            
            this.cache();
            this.bindEvents();
            this.initSortableColumns();
            
            console.log('BizWorld Program Groups Report Module initialized (v1.0.0)');
            
            // Load programs data
            this.loadPrograms();
            
            // Mark as initialized
            this.initialized = true;
        },

        /**
         * Cache DOM elements
         */
        cache: function() {
            this.$container = $('.bizworld-programs-report');
            this.$programsStatsGrid = this.$container.find('.bizworld-schools-stats-grid');
            this.$programSelector = this.$container.find('#bizworld-program-selector');
            this.$selectedProgramStats = this.$container.find('.bizworld-selected-program-stats');
            this.$table = this.$container.find('.bizworld-programs-table');
            this.$tableBody = this.$table.find('tbody');
            this.$refreshBtn = this.$container.find('#bizworld-programs-refresh');
            this.$searchInput = this.$container.find('#bizworld-programs-search');
            this.$sortHeaders = this.$table.find('th.sortable');
            this.$rowTemplate = $('#bizworld-classroom-row-template');
            
            this.$modal = $('#bizworld-members-modal');
            this.$modalTitle = this.$modal.find('#bizworld-modal-title');
            this.$modalClose = this.$modal.find('.bizworld-modal-close');
            this.$membersLoading = this.$modal.find('.bizworld-members-loading');
            this.$membersContainer = this.$modal.find('.bizworld-members-container');
            this.$membersTable = this.$modal.find('.bizworld-members-table tbody');
            this.$memberRowTemplate = $('#bizworld-member-row-template');
            
            this.sortBy = 'name';
            this.sortOrder = 'asc';
            this.programs = [];
            this.classrooms = [];
            this.selectedProgramId = null;
            
            // Chart instance
            this.profileChart = null;
        },

        /**
         * Bind events
         */
        bindEvents: function() {
            // Remove any existing event handlers to prevent duplicates
            this.$refreshBtn.off('click').on('click', this.loadPrograms.bind(this));
            this.$searchInput.off('input').on('input', this.filterClassrooms.bind(this));
            this.$sortHeaders.off('click').on('click', this.handleSort.bind(this));
            this.$programSelector.off('change').on('change', this.handleProgramChange.bind(this));
            
            // Action buttons in the table
            this.$tableBody.off('click', '.bizworld-view-members-btn').on('click', '.bizworld-view-members-btn', this.openMembersModal.bind(this));
            this.$modalClose.off('click').on('click', this.closeModal.bind(this));
            
            // Close modal on click outside
            $(window).off('click.bizworldModal').on('click.bizworldModal', (e) => {
                if (e.target === this.$modal[0]) {
                    this.closeModal();
                }
            });
            
            // Action buttons in the table
            this.$tableBody.on('click', '.bizworld-view-members-btn', this.openMembersModal.bind(this));
            this.$modalClose.on('click', this.closeModal.bind(this));
            
            // Close modal on click outside
            $(window).on('click', (e) => {
                if (e.target === this.$modal[0]) {
                    this.closeModal();
                }
            });
        },
        
        /**
         * Initialize sortable columns
         */
        initSortableColumns: function() {
            // Add sort icons to all sortable headers
            this.$sortHeaders.each((_, header) => {
                const $header = $(header);
                if (!$header.find('.bizworld-sort-icon').length) {
                    $header.append('<span class="bizworld-sort-icon dashicons dashicons-arrow-up-alt2"></span>');
                }
                
                // Set initial sort indicator on default sort column
                if ($header.data('sort') === this.sortBy) {
                    const iconClass = this.sortOrder === 'asc' ? 'dashicons-arrow-up' : 'dashicons-arrow-down';
                    $header.find('.bizworld-sort-icon')
                        .removeClass('dashicons-arrow-up-alt2')
                        .addClass(iconClass);
                }
            });
        },
        
        /**
         * Handle sort header click
         * @param {Event} e Click event
         */
        handleSort: function(e) {
            const $header = $(e.currentTarget);
            const sortBy = $header.data('sort');
            
            // Toggle sort direction if same column, otherwise default to asc
            if (sortBy === this.sortBy) {
                this.sortOrder = this.sortOrder === 'asc' ? 'desc' : 'asc';
            } else {
                this.sortBy = sortBy;
                this.sortOrder = 'asc';
            }
            
            // Update sort indicators
            this.$sortHeaders.find('.bizworld-sort-icon')
                .removeClass('dashicons-arrow-up dashicons-arrow-down')
                .addClass('dashicons-arrow-up-alt2');
            
            const iconClass = this.sortOrder === 'asc' ? 'dashicons-arrow-up' : 'dashicons-arrow-down';
            $header.find('.bizworld-sort-icon')
                .removeClass('dashicons-arrow-up-alt2')
                .addClass(iconClass);
            
            this.renderClassrooms();
        },
        
        /**
         * Load programs data
         */
        loadPrograms: function() {
            $.ajax({
                url: bizworldProgramsData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'get_program_groups_data',
                    nonce: bizworldProgramsData.nonce
                },
                beforeSend: () => {
                    // Show loading state
                    this.$tableBody.html('<tr class="bizworld-schools-loading"><td colspan="6"><span class="dashicons dashicons-update bizworld-spinner"></span> Loading programs data...</td></tr>');
                    this.$programSelector.html('<option value="">Loading programs...</option>');
                    
                    // Reset all stats to placeholder
                    this.$programsStatsGrid.find('.bizworld-schools-stat-number').text('--');
                    this.$programsStatsGrid.find('.bizworld-schools-stat-text').text('--');
                },
                success: (response) => {
                    if (response.success && response.data) {
                        this.programs = response.data.programs;
                        this.updateProgramsStats(response.data.stats);
                        this.populateProgramSelector();
                        
                        // If a program was previously selected, load it again
                        if (this.selectedProgramId) {
                            this.loadClassrooms(this.selectedProgramId);
                        } else {
                            this.$tableBody.html('<tr><td colspan="4" class="bizworld-schools-empty-message">Please select a program to view classrooms.</td></tr>');
                        }
                    } else {
                        console.error('Failed to load programs data:', response.data?.message || 'Unknown error');
                        this.$tableBody.html('<tr><td colspan="6" class="bizworld-schools-error-message">Failed to load programs. Please try again.</td></tr>');
                    }
                },
                error: (xhr) => {
                    console.error('AJAX error:', xhr);
                    this.$tableBody.html('<tr><td colspan="6" class="bizworld-schools-error-message">Server error. Please try again later.</td></tr>');
                }
            });
        },
        
        /**
         * Update programs stats in the UI
         * @param {Object} stats Stats data
         */
        updateProgramsStats: function(stats) {
            // Update general program stats
            $('#total-programs .bizworld-schools-stat-number').text(stats.total_programs);
            $('#total-classrooms .bizworld-schools-stat-number').text(stats.total_classrooms);
            $('#total-students .bizworld-schools-stat-number').text(stats.total_students);
            $('#total-teachers .bizworld-schools-stat-number').text(stats.total_teachers);
            $('#total-members .bizworld-schools-stat-number').text(stats.total_members);
            
            // Update averages
            $('#avg-classrooms-per-program .bizworld-schools-stat-number').text(stats.avg_classrooms_per_program);
            $('#avg-students-per-classroom .bizworld-schools-stat-number').text(stats.avg_students_per_classroom);
            $('#avg-teachers-per-classroom .bizworld-schools-stat-number').text(stats.avg_teachers_per_classroom);
            
            // Update largest program
            if (stats.largest_program && stats.largest_program.name) {
                $('#largest-program .bizworld-schools-stat-text').text(stats.largest_program.name);
            } else {
                $('#largest-program .bizworld-schools-stat-text').text('None');
            }
        },
        
        /**
         * Populate program selector
         */
        populateProgramSelector: function() {
            let options = '<option value="">Select a program...</option>';
            
            if (this.programs.length === 0) {
                options = '<option value="">No programs available</option>';
            } else {
                this.programs.forEach(program => {
                    options += `<option value="${program.id}">${program.name}</option>`;
                });
            }
            
            this.$programSelector.html(options);
            
            // If a program was previously selected, select it again
            if (this.selectedProgramId) {
                this.$programSelector.val(this.selectedProgramId);
            }
        },
        
        /**
         * Handle program selector change
         */
        handleProgramChange: function() {
            const programId = parseInt(this.$programSelector.val(), 10);
            
            if (programId) {
                this.selectedProgramId = programId;
                this.loadClassrooms(programId);
            } else {
                this.selectedProgramId = null;
                this.$selectedProgramStats.hide();
                this.$tableBody.html('<tr><td colspan="6" class="bizworld-schools-empty-message">Please select a program to view classrooms.</td></tr>');
            }
        },
        
        /**
         * Load classrooms for a program
         * @param {number} programId Program ID
         */
        loadClassrooms: function(programId) {
            $.ajax({
                url: bizworldProgramsData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'bizworld_admin_reports_get_program_report',
                    program_id: programId,
                    nonce: bizworldProgramsData.nonce
                },
                beforeSend: () => {
                    // Show loading state
                    this.$tableBody.html('<tr class="bizworld-schools-loading"><td colspan="6"><span class="dashicons dashicons-update bizworld-spinner"></span> Loading classrooms data...</td></tr>');
                    
                    // Reset selected program stats
                    this.$selectedProgramStats.find('.bizworld-schools-stat-number').text('--');
                    this.$selectedProgramStats.find('.bizworld-schools-stat-text').text('--');
                },
                success: (response) => {
                    if (response.success && response.data) {
                        const program = response.data;
                        
                        // Update selected program stats
                        $('#selected-program-name .bizworld-schools-stat-text').text(program.name);
                        $('#selected-program-classrooms .bizworld-schools-stat-number').text(program.total_classrooms);
                        $('#selected-program-students .bizworld-schools-stat-number').text(program.total_students);
                        $('#selected-program-teachers .bizworld-schools-stat-number').text(program.total_teachers);
                        
                        // Show the stats section
                        this.$selectedProgramStats.show();
                        
                        // Save classrooms data and render
                        this.classrooms = program.classrooms || [];
                        this.renderClassrooms();
                        
                        // Update largest classroom
                        if (program.largest_classroom && program.largest_classroom.name) {
                            $('#selected-largest-classroom .bizworld-schools-stat-text').text(program.largest_classroom.name);
                        } else {
                            $('#selected-largest-classroom .bizworld-schools-stat-text').text('None');
                        }
                    } else {
                        console.error('Failed to load program report:', response.data?.message || 'Unknown error');
                        this.$tableBody.html('<tr><td colspan="6" class="bizworld-schools-error-message">Failed to load classrooms. Please try again.</td></tr>');
                    }
                },
                error: (xhr) => {
                    console.error('AJAX error:', xhr);
                    this.$tableBody.html('<tr><td colspan="6" class="bizworld-schools-error-message">Server error. Please try again later.</td></tr>');
                }
            });
        },
        
        /**
         * Render classrooms in the table
         */
        renderClassrooms: function() {
            // Apply search filter
            const filterText = this.$searchInput.val().toLowerCase();
            let filteredClassrooms = this.classrooms;
            
            if (filterText) {
                filteredClassrooms = this.classrooms.filter(classroom => 
                    classroom.name.toLowerCase().includes(filterText)
                );
            }
            
            // Apply sorting
            filteredClassrooms.sort((a, b) => {
                let valueA, valueB;
                
                // Determine values to compare based on sort column
                switch (this.sortBy) {
                    case 'student_count':
                        valueA = a.student_count;
                        valueB = b.student_count;
                        break;
                    case 'teacher_count':
                        valueA = a.teacher_count;
                        valueB = b.teacher_count;
                        break;
                    case 'district':
                        valueA = a.district.toLowerCase();
                        valueB = b.district.toLowerCase();
                        break;
                    case 'membership_end_date':
                        // Special handling for dates, account for 'Not set' values
                        if (a.membership_end_date === 'Not set' && b.membership_end_date === 'Not set') {
                            valueA = valueB = 0;
                        } else if (a.membership_end_date === 'Not set') {
                            valueA = -1;
                            valueB = 1;
                        } else if (b.membership_end_date === 'Not set') {
                            valueA = 1;
                            valueB = -1;
                        } else {
                            valueA = new Date(a.membership_end_date);
                            valueB = new Date(b.membership_end_date);
                        }
                        break;
                    case 'name':
                    default:
                        valueA = a.name.toLowerCase();
                        valueB = b.name.toLowerCase();
                        break;
                }
                
                // Compare values based on sort order
                if (this.sortOrder === 'asc') {
                    return valueA > valueB ? 1 : -1;
                } else {
                    return valueA < valueB ? 1 : -1;
                }
            });
            
            // Build table rows
            if (filteredClassrooms.length === 0) {
                this.$tableBody.html('<tr><td colspan="6" class="bizworld-schools-empty-message">No classrooms found.</td></tr>');
                return;
            }
            
            let tableRows = '';
            filteredClassrooms.forEach(classroom => {
                const rowTemplate = this.$rowTemplate.html();
                tableRows += rowTemplate
                    .replace(/{id}/g, classroom.id)
                    .replace(/{name}/g, classroom.name)
                    .replace(/{student_count}/g, classroom.student_count)
                    .replace(/{teacher_count}/g, classroom.teacher_count)
                    .replace(/{district}/g, classroom.district)
                    .replace(/{membership_end_date}/g, classroom.membership_end_date)
                    .replace(/{subscription_status}/g, classroom.subscription_status)
                    .replace(/{url}/g, classroom.url);
            });
            
            this.$tableBody.html(tableRows);
        },
        
        /**
         * Filter classrooms based on search input
         */
        filterClassrooms: function() {
            this.renderClassrooms();
        },
        
        /**
         * Open members modal
         * @param {Event} e Click event
         */
        openMembersModal: function(e) {
            e.preventDefault();
            
            const $btn = $(e.currentTarget);
            const groupId = $btn.data('id');
            const groupName = $btn.data('name');
            
            // Update modal title
            this.$modalTitle.text(groupName + ' - Members');
            
            // Show loading and hide container
            this.$membersLoading.show();
            this.$membersContainer.hide();
            
            // Show modal
            this.$modal.css('display', 'block');
            
            // Load members data
            this.loadGroupMembers(groupId);
        },
        
        /**
         * Load group members
         * @param {number} groupId Group ID
         */
        loadGroupMembers: function(groupId) {
            $.ajax({
                url: bizworldProgramsData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'bizworld_admin_reports_get_group_members',
                    group_id: groupId,
                    nonce: bizworldProgramsData.nonce
                },
                success: (response) => {
                    if (response.success && response.data) {
                        this.renderGroupMembers(response.data);
                    } else {
                        console.error('Failed to load members:', response.data?.message || 'Unknown error');
                        this.$membersLoading.html('<div class="bizworld-schools-error-message">Failed to load members. Please try again.</div>');
                    }
                },
                error: (xhr) => {
                    console.error('AJAX error:', xhr);
                    this.$membersLoading.html('<div class="bizworld-schools-error-message">Server error. Please try again later.</div>');
                }
            });
        },
        
        /**
         * Render group members in the modal
         * @param {Object} membersData Members data by profile type
         */
        renderGroupMembers: function(membersData) {
            // Prepare data for chart and table
            const profileTypes = Object.values(membersData);
            const labels = profileTypes.map(type => type.name);
            const counts = profileTypes.map(type => type.count);
            const colors = this.generateChartColors(profileTypes.length);
            
            // Build table rows
            let tableRows = '';
            let totalMembers = 0;
            
            profileTypes.forEach(type => {
                totalMembers += type.count;
            });
            
            profileTypes.forEach((type, index) => {
                const percentage = totalMembers > 0 ? Math.round((type.count / totalMembers) * 100) : 0;
                const rowTemplate = this.$memberRowTemplate.html();
                tableRows += rowTemplate
                    .replace(/{name}/g, type.name)
                    .replace(/{count}/g, type.count)
                    .replace(/{percentage}/g, percentage);
            });
            
            this.$membersTable.html(tableRows);
            
            // Create/update chart
            this.createOrUpdateChart('bizworld-profile-types-chart', labels, counts, colors);
            
            // Hide loading and show container
            this.$membersLoading.hide();
            this.$membersContainer.show();
        },
        
        /**
         * Create or update a chart
         * @param {string} chartId Chart canvas ID
         * @param {Array} labels Chart labels
         * @param {Array} data Chart data
         * @param {Array} backgroundColor Background colors
         */
        createOrUpdateChart: function(chartId, labels, data, backgroundColor) {
            const ctx = document.getElementById(chartId).getContext('2d');
            
            // Destroy existing chart if it exists
            if (this.profileChart) {
                this.profileChart.destroy();
            }
            
            // Create new chart
            this.profileChart = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: labels,
                    datasets: [{
                        data: data,
                        backgroundColor: backgroundColor,
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    legend: {
                        position: 'right',
                        labels: {
                            fontColor: '#333',
                            fontSize: 14,
                            padding: 20
                        }
                    },
                    tooltips: {
                        callbacks: {
                            label: (tooltipItem, data) => {
                                const dataset = data.datasets[tooltipItem.datasetIndex];
                                const total = dataset.data.reduce((acc, val) => acc + val, 0);
                                const currentValue = dataset.data[tooltipItem.index];
                                const percentage = Math.round((currentValue / total) * 100);
                                return `${data.labels[tooltipItem.index]}: ${currentValue} (${percentage}%)`;
                            }
                        }
                    }
                }
            });
        },
        
        /**
         * Generate chart colors
         * @param {number} count Number of colors to generate
         * @returns {Array} Array of colors
         */
        generateChartColors: function(count) {
            const baseColors = [
                '#4e73df', // Primary blue
                '#1cc88a', // Success green
                '#36b9cc', // Info teal
                '#f6c23e', // Warning yellow
                '#e74a3b', // Danger red
                '#6f42c1', // Purple
                '#fd7e14', // Orange
                '#20c9a6', // Cyan
                '#858796', // Gray
                '#5a5c69'  // Dark gray
            ];
            
            // If we have enough base colors, use them
            if (count <= baseColors.length) {
                return baseColors.slice(0, count);
            }
            
            // Otherwise, generate random colors
            const colors = [...baseColors];
            
            for (let i = baseColors.length; i < count; i++) {
                const r = Math.floor(Math.random() * 255);
                const g = Math.floor(Math.random() * 255);
                const b = Math.floor(Math.random() * 255);
                colors.push(`rgb(${r}, ${g}, ${b})`);
            }
            
            return colors;
        },
        
        /**
         * Close modal
         */
        closeModal: function() {
            this.$modal.css('display', 'none');
            
            // Destroy chart when modal is closed
            if (this.profileChart) {
                this.profileChart.destroy();
                this.profileChart = null;
            }
        }
    };

    // Expose to global scope
    window.BizWorldProgramGroups = BizWorldProgramGroups;

})(jQuery);
