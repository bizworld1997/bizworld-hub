/**
 * Program Groups Module
 *
 * @package    BizWorld_Admin_Reports
 * @subpackage BizWorld_Admin_Reports/admin/js/modules
 */

/* global jQuery, bizworldAdminReports */

(function($) {
    'use strict';

    /**
     * Program Groups Module
     */
    const ProgramGroups = {
        /**
         * Initialize the module
         */
        init: function() {
            // Prevent multiple initializations
            if (this.initialized) {
                console.log('BizWorld Program Groups Module already initialized, skipping');
                return;
            }
            
            this.cache();
            this.bindEvents();
            this.initSortableColumns();
            
            console.log('BizWorld Program Groups Module initialized (v1.0.0)');
            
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
            this.isLoadingProgramId = null; // Track which program is being loaded to prevent duplicate requests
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
         * Load programs data
         */
        loadPrograms: function() {
            this.showLoading();
            this.showStatsLoading();
            
            $.ajax({
                url: bizworldAdminReports.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'get_program_groups_data',
                    nonce: bizworldAdminReports.nonce,
                    orderBy: this.sortBy,
                    order: this.sortOrder
                },
                success: (response) => {
                    console.log('Programs loaded successfully:', response);
                    this.hideLoading();
                    this.hideStatsLoading();
                    
                    // Enhanced debugging
                    console.log('Programs count:', response.data?.programs?.length || 0);
                    console.log('Stats data:', response.data?.stats || {});
                    
                    if (response.data?.debug) {
                        console.log('Debug info:', response.data.debug);
                    }
                    
                    if (response.success) {
                        this.programs = response.data.programs || [];
                        this.updateProgramsStats(response.data.stats);
                        this.populateProgramSelector();
                        this.showMessage('Please select a program to view its classrooms.');
                    } else {
                        console.error('Error loading programs:', response.data?.message || 'Unknown error');
                        this.showError(response.data?.message || 'Error loading programs.');
                    }
                },
                error: (xhr, status, error) => {
                    console.error('AJAX error loading programs:', status, error);
                    this.hideLoading();
                    this.hideStatsLoading();
                    this.showError('Error loading programs. Please try again.');
                }
            });
        },

        /**
         * Populate program selector dropdown
         */
        populateProgramSelector: function() {
            this.$programSelector.empty();
            this.$programSelector.append('<option value="">Select a Program...</option>');
            
            this.programs.forEach(program => {
                this.$programSelector.append(
                    `<option value="${program.id}">${program.name}</option>`
                );
            });
        },

        /**
         * Handle program selection change
         */
        handleProgramChange: function() {
            const programId = parseInt(this.$programSelector.val());
            
            if (!programId) {
                this.selectedProgramId = null;
                this.classrooms = [];
                this.renderClassrooms();
                this.$selectedProgramStats.hide();
                this.showMessage('Please select a program to view its classrooms.');
                return;
            }
            
            // Check if we're already loading this program or it's already selected
            if (this.isLoadingProgramId === programId || (this.selectedProgramId === programId && this.classrooms.length > 0)) {
                console.log('Program already loading or selected:', programId);
                return;
            }
            
            this.selectedProgramId = programId;
            this.loadProgramClassrooms(programId);
        },

        /**
         * Load classrooms for selected program
         */
        loadProgramClassrooms: function(programId) {
            // Set flag to prevent duplicate requests
            this.isLoadingProgramId = programId;
            
            this.showLoading();
            
            $.ajax({
                url: bizworldAdminReports.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'get_program_classrooms_data',
                    nonce: bizworldAdminReports.nonce,
                    programId: programId
                },
                success: (response) => {
                    console.log('Program classrooms loaded:', response);
                    this.hideLoading();
                    
                    // Clear loading flag
                    this.isLoadingProgramId = null;
                    
                    if (response.success) {
                        this.classrooms = response.data.classrooms || [];
                        this.sortClassrooms();
                        this.renderClassrooms();
                        this.updateSelectedProgramStats(response.data.stats);
                        
                        // If educators are available, process them
                        if (this.classrooms.length > 0 && this.classrooms[0].educators) {
                            console.log('Educators data available for classrooms');
                        }
                    } else {
                        console.error('Error loading program classrooms:', response.data?.message || 'Unknown error');
                        this.showError(response.data?.message || 'Error loading program classrooms.');
                    }
                },
                error: (xhr, status, error) => {
                    console.error('AJAX error loading program classrooms:', status, error);
                    this.hideLoading();
                    
                    // Clear loading flag even on error
                    this.isLoadingProgramId = null;
                    
                    this.showError('Error loading program classrooms. Please try again.');
                }
            });
        },

        /**
         * Filter classrooms by search term
         */
        filterClassrooms: function() {
            const searchTerm = this.$searchInput.val().toLowerCase();
            
            if (!searchTerm) {
                this.renderClassrooms();
                return;
            }
            
            const filteredClassrooms = this.classrooms.filter(classroom => 
                classroom.name.toLowerCase().includes(searchTerm)
            );
            
            this.renderClassroomsList(filteredClassrooms);
        },

        /**
         * Handle sort
         */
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
            
            // Update sort icons
            this.$sortHeaders.find('.bizworld-sort-icon')
                .removeClass('dashicons-arrow-up dashicons-arrow-down')
                .addClass('dashicons-arrow-up-alt2');
            
            const $icon = $header.find('.bizworld-sort-icon');
            $icon.removeClass('dashicons-arrow-up-alt2')
                .addClass(this.sortOrder === 'asc' ? 'dashicons-arrow-up' : 'dashicons-arrow-down');
            
            this.sortClassrooms();
            this.renderClassrooms();
        },

        /**
         * Sort classrooms
         */
        sortClassrooms: function() {
            const sortBy = this.sortBy;
            const sortOrder = this.sortOrder;
            
            this.classrooms.sort((a, b) => {
                let valueA, valueB;
                
                // Handle different data types
                if (sortBy === 'name') {
                    valueA = a.name.toLowerCase();
                    valueB = b.name.toLowerCase();
                } else if (sortBy === 'student_count' || sortBy === 'teacher_count') {
                    valueA = parseInt(a[sortBy]) || 0;
                    valueB = parseInt(b[sortBy]) || 0;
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

        /**
         * Render classrooms
         */
        renderClassrooms: function() {
            this.renderClassroomsList(this.classrooms);
        },

        /**
         * Render classrooms list
         * 
         * @param {Array} classrooms Classrooms data
         */
        renderClassroomsList: function(classrooms) {
            this.$tableBody.empty();

            if (!classrooms.length) {
                const colSpan = this.$table.find('thead th').length;
                this.$tableBody.html(`<tr><td colspan="${colSpan}" class="bizworld-no-data">No classrooms found</td></tr>`);
                return;
            }

            const html = classrooms.map(classroom => {
                const template = this.$rowTemplate.html();
                
                // Prepare educators tooltip if available
                let educatorsTooltip = '';
                if (classroom.educators && classroom.educators.length > 0) {
                    const educatorNames = classroom.educators.map(educator => educator.name).join(', ');
                    educatorsTooltip = ` title="${educatorNames}" data-toggle="tooltip"`;
                }
                
                // Either use the count from educators array or fallback to teacher_count
                const educatorCount = classroom.educators ? classroom.educators.length : classroom.teacher_count;
                
                return template
                    .replace(/{id}/g, classroom.id)
                    .replace(/{name}/g, classroom.name)
                    .replace(/{student_count}/g, classroom.student_count)
                    .replace(/{teacher_count}/g, educatorCount)
                    .replace(/{teacher_tooltip}/g, educatorsTooltip || '')
                    .replace(/{district}/g, classroom.district)
                    .replace(/{membership_end_date}/g, classroom.membership_end_date)
                    .replace(/{subscription_status}/g, classroom.subscription_status)
                    .replace(/{url}/g, classroom.url);
            }).join('');

            this.$tableBody.html(html);
            
            // Initialize tooltips if available
            if (typeof $().tooltip === 'function') {
                this.$tableBody.find('[data-toggle="tooltip"]').tooltip();
            }
        },

        /**
         * Update programs stats
         * 
         * @param {Object} stats Stats data
         */
        updateProgramsStats: function(stats) {
            // Update existing stats
            this.$container.find('#total-programs .bizworld-schools-stat-number').text(stats.total_programs || 0);
            this.$container.find('#total-classrooms .bizworld-schools-stat-number').text(stats.total_classrooms || 0);
            this.$container.find('#total-students .bizworld-schools-stat-number').text(stats.total_students || 0);
            this.$container.find('#total-teachers .bizworld-schools-stat-number').text(stats.total_teachers || 0);
            this.$container.find('#total-members .bizworld-schools-stat-number').text(stats.total_members || 0);
            
            // Update averages
            this.$container.find('#avg-classrooms-per-program .bizworld-schools-stat-number')
                .text(stats.average_classrooms_per_program ? stats.average_classrooms_per_program.toFixed(1) : '0');
            
            this.$container.find('#avg-students-per-classroom .bizworld-schools-stat-number')
                .text(stats.average_students_per_classroom ? stats.average_students_per_classroom.toFixed(1) : '0');
                
            this.$container.find('#avg-teachers-per-classroom .bizworld-schools-stat-number')
                .text(stats.average_teachers_per_classroom ? stats.average_teachers_per_classroom.toFixed(1) : '0');
            
            const largestProgramText = stats.largest_program.name 
                ? `${stats.largest_program.name} (${stats.largest_program.classrooms} classrooms)`
                : 'None';
            
            this.$container.find('#largest-program .bizworld-schools-stat-text').text(largestProgramText);
        },

        /**
         * Update selected program stats
         * 
         * @param {Object} stats Stats data
         */
        updateSelectedProgramStats: function(stats) {
            this.$selectedProgramStats.show();
            
            this.$selectedProgramStats.find('#selected-program-name .bizworld-schools-stat-text').text(stats.program_name || 'Unknown');
            this.$selectedProgramStats.find('#selected-program-classrooms .bizworld-schools-stat-number').text(stats.total_classrooms || 0);
            this.$selectedProgramStats.find('#selected-program-students .bizworld-schools-stat-number').text(stats.total_students || 0);
            this.$selectedProgramStats.find('#selected-program-teachers .bizworld-schools-stat-number').text(stats.total_teachers || 0);
            
            const largestClassroomText = stats.largest_classroom.name 
                ? `${stats.largest_classroom.name} (${stats.largest_classroom.students} students)`
                : 'None';
            
            this.$selectedProgramStats.find('#selected-largest-classroom .bizworld-schools-stat-text').text(largestClassroomText);
        },

        /**
         * Open members modal
         * 
         * @param {Object} e Event object
         */
        openMembersModal: function(e) {
            e.preventDefault();
            
            const $btn = $(e.currentTarget);
            const classroomId = $btn.data('id');
            const classroomName = $btn.data('name');
            
            this.$modalTitle.text('Members for ' + classroomName);
            this.$modal.show();
            this.$membersLoading.show();
            this.$membersContainer.hide();
            
            // Load members data
            this.loadClassroomMembers(classroomId);
        },

        /**
         * Load classroom members
         * 
         * @param {number} classroomId Classroom ID
         */
        loadClassroomMembers: function(classroomId) {
            $.ajax({
                url: bizworldAdminReports.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'get_program_profile_types',
                    nonce: bizworldAdminReports.nonce,
                    programId: classroomId // Using classroom as a group
                },
                success: (response) => {
                    this.$membersLoading.hide();
                    this.$membersContainer.show();
                    
                    if (response.success) {
                        this.renderMembersChart(response.data.profileTypes);
                        this.renderMembersTable(response.data.profileTypes);
                    } else {
                        this.showModalError(response.data?.message || 'Error loading members data.');
                    }
                },
                error: (xhr, status, error) => {
                    console.error('AJAX error loading members:', status, error);
                    this.showModalError('Error loading members data. Please try again.');
                }
            });
        },

        /**
         * Render members table
         * 
         * @param {Object} members Members data
         */
        renderMembersTable: function(members) {
            this.$membersTable.empty();
            
            let totalMembers = 0;
            Object.values(members).forEach(type => {
                totalMembers += type.count;
            });
            
            Object.keys(members).forEach(typeKey => {
                const type = members[typeKey];
                const percentage = totalMembers > 0 ? ((type.count / totalMembers) * 100).toFixed(1) : '0.0';
                
                const rowHtml = this.$memberRowTemplate.html()
                    .replace(/{name}/g, type.name)
                    .replace(/{count}/g, type.count)
                    .replace(/{percentage}/g, percentage);
                
                this.$membersTable.append(rowHtml);
            });
        },

        /**
         * Render members chart
         * 
         * @param {Object} members Members data
         */
        renderMembersChart: function(members) {
            // This function will be implemented in the charts.js module
            if (typeof BizWorldCharts !== 'undefined' && BizWorldCharts.createMembersChart) {
                BizWorldCharts.createMembersChart(members);
            }
        },

        /**
         * Close modal
         */
        closeModal: function() {
            this.$modal.hide();
        },

        /**
         * Show loading
         */
        showLoading: function() {
            this.$tableBody.html('<tr class="bizworld-schools-loading-row"><td colspan="5"><div class="bizworld-schools-loading"><span class="dashicons dashicons-update-alt bizworld-spinner"></span>Loading classrooms...</div></td></tr>');
        },

        /**
         * Hide loading
         */
        hideLoading: function() {
            this.$tableBody.empty();
        },
        
        /**
         * Show loading state for stats cards
         */
        showStatsLoading: function() {
            $('.bizworld-programs-stats-grid').addClass('bizworld-schools-stats-loading');
        },
        
        /**
         * Hide loading state for stats cards
         */
        hideStatsLoading: function() {
            $('.bizworld-programs-stats-grid').removeClass('bizworld-schools-stats-loading');
        },

        /**
         * Show a message in the table
         * 
         * @param {string} message Message to display
         */
        showMessage: function(message) {
            this.$tableBody.html(
                `<tr><td colspan="5" class="bizworld-schools-message">${message}</td></tr>`
            );
        },

        /**
         * Show error
         * 
         * @param {string} message Error message
         */
        showError: function(message) {
            this.$tableBody.html(`<tr><td colspan="5" class="bizworld-schools-error">${message}</td></tr>`);
        },

        /**
         * Show modal error
         * 
         * @param {string} message Error message
         */
        showModalError: function(message) {
            this.$membersLoading.hide();
            this.$membersContainer.show();
            this.$membersTable.html(`<tr><td colspan="4" class="bizworld-schools-error">${message}</td></tr>`);
        }
    };

    // Export module
    window.BizWorldProgramGroups = ProgramGroups;

})(jQuery);
