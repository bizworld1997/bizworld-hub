/**
 * School Groups Module
 *
 * @package    BizWorld_Admin_Reports
 * @subpackage BizWorld_Admin_Reports/admin/js/modules
 */

/* global jQuery, bizworldSchoolsData */

(function($) {
    'use strict';

    /**
     * School Groups Module
     */
    const SchoolGroups = {
        /**
         * Initialize the module
         */
        init: function() {
            this.cache();
            this.bindEvents();
            this.initSortableColumns();
            
            console.log('BizWorld School Groups Module initialized (v1.0.5)');
            
            // Always load data via AJAX
            this.loadSchools();
        },

        /**
         * Cache DOM elements
         */
        cache: function() {
            this.$container = $('.bizworld-schools-report');
            this.$table = this.$container.find('.bizworld-schools-table');
            this.$tableBody = this.$table.find('tbody');
            this.$refreshBtn = this.$container.find('#bizworld-schools-refresh');
            this.$searchInput = this.$container.find('#bizworld-schools-search');
            this.$sortHeaders = this.$table.find('th.sortable');
            this.$rowTemplate = $('#bizworld-school-row-template');
            
            this.$modal = $('#bizworld-members-modal');
            this.$modalTitle = this.$modal.find('#bizworld-modal-title');
            this.$modalClose = this.$modal.find('.bizworld-modal-close');
            this.$membersLoading = this.$modal.find('.bizworld-members-loading');
            this.$membersContainer = this.$modal.find('.bizworld-members-container');
            this.$membersTable = this.$modal.find('.bizworld-members-table tbody');
            this.$memberRowTemplate = $('#bizworld-member-row-template');
            
            this.sortBy = 'name';
            this.sortOrder = 'asc';
            this.schools = [];
            this.isInitialLoad = true;
        },

        /**
         * Bind events
         */
        bindEvents: function() {
            this.$refreshBtn.on('click', this.loadSchools.bind(this));
            this.$searchInput.on('input', this.filterSchools.bind(this));
            this.$sortHeaders.on('click', this.handleSort.bind(this));
            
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
         * Load schools data
         */
        /**
         * Load schools from server
         */
        loadSchools: function() {
            this.showLoading();
            this.showStatsLoading();
            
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
                    this.hideStatsLoading();
                    
                                        // Enhanced debugging
                    console.log('AJAX Response:', response);
                    console.log('Schools count:', response.data?.schools?.length || 0);
                    console.log('Stats data:', response.data?.stats || {});
                    
                    if (response.data?.debug) {
                        console.log('Debug info:', response.data.debug);
                    }
                    
                    if (response.success) {
                        if (!response.data.schools || response.data.schools.length === 0) {
                            console.warn('Schools array is empty but request was successful');
                            
                            // Add a retry mechanism if schools array is empty but stats indicate schools exist
                            if (response.data.stats && response.data.stats.total_schools > 0) {
                                console.log('Stats indicate ' + response.data.stats.total_schools + ' schools exist, will retry in 3 seconds');
                                
                                // Show a message in the table
                                this.showMessage('Data inconsistency detected. Retrying...');
                                
                                setTimeout(() => {
                                    this.loadSchools();
                                }, 3000);
                                return;
                            }
                        }
                        
                        this.schools = response.data.schools || [];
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
                    this.hideStatsLoading();
                    this.showError('Error loading schools. Please try again.');
                }
            });
        },

        /**
         * Filter schools by search term
         */
        filterSchools: function() {
            const searchTerm = this.$searchInput.val().toLowerCase();
            
            if (!searchTerm) {
                this.renderSchools();
                return;
            }
            
            const filteredSchools = this.schools.filter(school => 
                school.name.toLowerCase().includes(searchTerm)
            );
            
            this.renderSchoolsList(filteredSchools);
        },

        /**
         * Handle sort click
         * 
         * @param {Object} e Event object
         */
        handleSort: function(e) {
            const $header = $(e.currentTarget);
            const sortBy = $header.data('sort');
            
            if (!sortBy) return;
            
            // Toggle sort order if clicking the same column
            if (sortBy === this.sortBy) {
                this.sortOrder = this.sortOrder === 'asc' ? 'desc' : 'asc';
            } else {
                this.sortBy = sortBy;
                this.sortOrder = 'asc';
            }
            
            // Update UI
            this.$sortHeaders.find('.bizworld-sort-icon')
                .removeClass('dashicons-arrow-up dashicons-arrow-down')
                .addClass('dashicons-arrow-up-alt2');
            
            const $icon = $header.find('.bizworld-sort-icon');
            $icon.removeClass('dashicons-arrow-up-alt2')
                .addClass(this.sortOrder === 'asc' ? 'dashicons-arrow-up' : 'dashicons-arrow-down');
            
            // Sort data client-side if we already have it
            if (this.schools && this.schools.length > 0) {
                this.sortSchools();
                this.renderSchools();
            } else {
                // Otherwise load from server with new sort
                this.loadSchools();
            }
        },
        
        /**
         * Sort schools client-side
         */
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
                } else if (sortBy === 'membership_end_date') {
                    // Sort by subscription end date
                    const dateA = a.membership_end_date ? new Date(a.membership_end_date) : new Date(0);
                    const dateB = b.membership_end_date ? new Date(b.membership_end_date) : new Date(0);
                    valueA = dateA;
                    valueB = dateB;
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
         * Render schools
         */
        renderSchools: function() {
            this.renderSchoolsList(this.schools);
        },

        /**
         * Render schools list
         * 
         * @param {Array} schools Schools data
         */
        /**
         * Render schools list
         * 
         * @param {Array} schools Schools data
         */
        renderSchoolsList: function(schools) {
            this.$tableBody.empty();

            if (!schools.length) {
                const colSpan = this.$table.find('thead th').length;
                this.$tableBody.html(`<tr><td colspan="${colSpan}" class="bizworld-no-data">No schools found</td></tr>`);
                return;
            }

            const html = schools.map(school => {
                const template = this.$rowTemplate.html();
                
                // Format membership end date
                let membershipEndDisplay = 'N/A';
                let membershipClass = 'bizworld-membership-expired';
                
                if (school.membership_end_date) {
                    const endDate = new Date(school.membership_end_date);
                    const today = new Date();
                    
                    // Format the date as MM/DD/YYYY
                    membershipEndDisplay = endDate.toLocaleDateString('en-US', {
                        month: '2-digit',
                        day: '2-digit',
                        year: 'numeric'
                    });
                    
                    if (endDate > today) {
                        // Active membership
                        const daysRemaining = Math.ceil((endDate - today) / (1000 * 60 * 60 * 24));
                        
                        if (daysRemaining > 30) {
                            membershipClass = 'bizworld-membership-active bizworld-tooltip';
                            membershipEndDisplay = `<span class="bizworld-tooltip-text">Active membership - ${daysRemaining} days remaining</span> ${membershipEndDisplay}`;
                        } else {
                            membershipClass = 'bizworld-membership-expiring bizworld-tooltip';
                            membershipEndDisplay = `<span class="bizworld-tooltip-text">Expiring soon - ${daysRemaining} days remaining</span>${membershipEndDisplay}`;
                        }
                    } else {
                        membershipClass = 'bizworld-membership-expired bizworld-tooltip';
                        const daysExpired = Math.ceil((today - endDate) / (1000 * 60 * 60 * 24));
                        membershipEndDisplay = `<span class="bizworld-tooltip-text">Expired ${daysExpired} days ago</span>${membershipEndDisplay}`;
                    }
                }
                
                return template
                    .replace(/{id}/g, school.id)
                    .replace(/{name}/g, school.name)
                    .replace(/{district}/g, school.district || 'N/A')
                    .replace(/{total_classes}/g, school.total_classes || '0')
                    .replace(/{total_students}/g, school.total_students || '0')
                    .replace(/{total_teachers}/g, school.total_teachers || '0')
                    .replace(/{created_date}/g, this.formatDate(school.date_created))
                    .replace(/{url}/g, school.url || '#')
                    .replace(/{membership_end_date}/g, membershipEndDisplay)
                    .replace(/{subscription_status}/g, membershipClass);
            }).join('');

            this.$tableBody.html(html);
        },
        
        /**
         * Get CSS class for performance indicator
         * 
         * @param {number} performance Performance percentage
         * @return {string} CSS class
         */
        getPerformanceClass: function(performance) {
            if (performance >= 80) return 'bizworld-performance-high';
            if (performance >= 60) return 'bizworld-performance-medium';
            return 'bizworld-performance-low';
        },

        /**
         * Update stats
         * 
         * @param {Object} stats Stats data
         */
        updateStats: function(stats) {
            // Update existing stats
            this.$container.find('#total-schools .bizworld-schools-stat-number').text(stats.total_schools);
            this.$container.find('#total-students .bizworld-schools-stat-number').text(stats.total_members);
            this.$container.find('#total-classrooms .bizworld-schools-stat-number').text(stats.total_classrooms || 0);
            this.$container.find('#total-teachers .bizworld-schools-stat-number').text(stats.total_teachers || 0);
            this.$container.find('#avg-students .bizworld-schools-stat-number').text(stats.average_members_per_school);
            
            // Update new classroom stats
            this.$container.find('#avg-students-per-classroom .bizworld-schools-stat-number')
                .text(stats.average_students_per_classroom ? stats.average_students_per_classroom.toFixed(1) : '0');
            
            this.$container.find('#avg-educators-per-classroom .bizworld-schools-stat-number')
                .text(stats.average_educators_per_classroom ? stats.average_educators_per_classroom.toFixed(1) : '0');
                
            this.$container.find('#avg-classrooms-per-school .bizworld-schools-stat-number')
                .text(stats.average_classrooms_per_school ? stats.average_classrooms_per_school.toFixed(1) : '0');
            
            const largestSchoolText = stats.largest_school.name 
                ? `${stats.largest_school.name} (${stats.largest_school.members} students)`
                : 'None';
            
            this.$container.find('#largest-school .bizworld-schools-stat-text').text(largestSchoolText);
        },

        /**
         * Open members modal
         * 
         * @param {Object} e Event object
         */
        openMembersModal: function(e) {
            e.preventDefault();
            
            const $btn = $(e.currentTarget);
            const schoolId = $btn.data('id');
            const schoolName = $btn.data('name');
            
            this.$modalTitle.text('Members for ' + schoolName);
            this.$modal.show();
            
            this.$membersLoading.show();
            this.$membersContainer.hide();
            
            this.loadMembers(schoolId);
        },

        /**
         * Load members
         * 
         * @param {number} schoolId School ID
         */
        loadMembers: function(schoolId) {
            $.ajax({
                url: bizworldAdminReports.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'get_school_profile_types',
                    nonce: bizworldAdminReports.nonce,
                    schoolId: schoolId
                },
                success: (response) => {
                    if (response.success) {
                        this.renderMembers(response.data.profileTypes);
                    } else {
                        this.showModalError(response.data.message);
                    }
                },
                error: () => {
                    this.showModalError('Failed to load members data.');
                }
            });
        },

        /**
         * Render members
         * 
         * @param {Array} members Members data
         */
        renderMembers: function(members) {
            this.$membersTable.empty();
            
            if (members.length === 0) {
                this.$membersTable.html('<tr><td colspan="4">No members found.</td></tr>');
            } else {
                members.forEach(member => {
                    // Map profile types to school roles
                    let role = member.name;
                    switch(member.type) {
                        case 'student':
                            role = 'Student';
                            break;
                        case 'teacher':
                            role = 'Teacher';
                            break;
                        case 'admin':
                            role = 'School Admin';
                            break;
                        case 'parent':
                            role = 'Parent';
                            break;
                    }
                    
                    const rowHtml = this.$memberRowTemplate.html()
                        .replace(/{type}/g, member.type)
                        .replace(/{role}/g, role)
                        .replace(/{name}/g, member.name)
                        .replace(/{count}/g, member.count)
                        .replace(/{percentage}/g, member.percentage);
                    
                    this.$membersTable.append(rowHtml);
                });
                
                // Create chart
                this.createMembersChart(members);
            }
            
            this.$membersLoading.hide();
            this.$membersContainer.show();
        },

        /**
         * Create members chart
         * 
         * @param {Array} members Members data
         */
        createMembersChart: function(members) {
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
            this.$tableBody.html('<tr class="bizworld-schools-loading-row"><td colspan="7"><div class="bizworld-schools-loading"><span class="dashicons dashicons-update-alt bizworld-spinner"></span>Loading schools...</div></td></tr>');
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
            $('.bizworld-schools-stats-grid').addClass('bizworld-schools-stats-loading');
        },
        
        /**
         * Hide loading state for stats cards
         */
        hideStatsLoading: function() {
            $('.bizworld-schools-stats-grid').removeClass('bizworld-schools-stats-loading');
        },

        /**
         * Show error
         * 
         * @param {string} message Error message
         */
        showError: function(message) {
            this.$tableBody.html(`<tr><td colspan="7" class="bizworld-schools-error">${message}</td></tr>`);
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
        },

        /**
         * Show a message in the table
         * 
         * @param {string} message Message to display
         */
        showMessage: function(message) {
            this.$tableBody.html(
                `<tr><td colspan="7" class="bizworld-schools-message">${message}</td></tr>`
            );
        },

        /**
         * Format date for display
         * 
         * @param {string} dateString Date string to format
         * @return {string} Formatted date
         */
        formatDate: function(dateString) {
            if (!dateString) {
                return '--';
            }
            
            try {
                const date = new Date(dateString);
                
                // Check if date is valid
                if (isNaN(date.getTime())) {
                    return '--';
                }
                
                // Format as MM/DD/YYYY
                return date.toLocaleDateString('en-US', {
                    month: '2-digit',
                    day: '2-digit',
                    year: 'numeric'
                });
            } catch (error) {
                console.warn('Error formatting date:', dateString, error);
                return '--';
            }
        }
    };

    // Export module
    window.BizWorldSchoolGroups = SchoolGroups;

})(jQuery);
