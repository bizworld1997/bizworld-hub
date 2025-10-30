/**
 * Filters Module
 *
 * @package    BizWorld_Admin_Reports
 * @subpackage BizWorld_Admin_Reports/admin/js/modules
 */

/* global jQuery */

(function($) {
    'use strict';

    /**
     * Filters Module
     */
    const Filters = {
        /**
         * Initialize the module
         */
        init: function() {
            this.cache();
            this.bindEvents();
        },

        /**
         * Cache DOM elements
         */
        cache: function() {
            this.$container = $('.bizworld-admin-reports-container');
            this.$tabs = this.$container.find('.bizworld-admin-reports-tab-item a');
        },

        /**
         * Bind events
         */
        bindEvents: function() {
            this.$tabs.on('click', this.handleTabClick.bind(this));
            
            // Handle URL parameters on page load
            this.handleUrlParams();
        },

        /**
         * Handle tab click
         * 
         * @param {Object} e Event object
         */
        handleTabClick: function(e) {
            e.preventDefault();
            
            const $tab = $(e.currentTarget);
            const tabId = $tab.data('tab');
            
            this.activateTab(tabId);
            
            // Update URL without reloading the page
            if (history.pushState) {
                const url = new URL(window.location);
                url.searchParams.set('tab', tabId);
                window.history.pushState({}, '', url);
            }
        },

        /**
         * Activate tab
         * 
         * @param {string} tabId Tab ID
         */
        activateTab: function(tabId) {
            // Remove active class from all tabs and content
            this.$tabs.parent().removeClass('active');
            this.$container.find('.bizworld-admin-reports-tab-content').removeClass('active');
            
            // Add active class to selected tab and content
            this.$tabs.filter(`[data-tab="${tabId}"]`).parent().addClass('active');
            this.$container.find(`#${tabId}`).addClass('active');
            
            // Trigger tab change event
            $(document).trigger('bizworld_admin_reports_tab_changed', [tabId]);
        },

        /**
         * Handle URL parameters
         */
        handleUrlParams: function() {
            const urlParams = new URLSearchParams(window.location.search);
            const tabParam = urlParams.get('tab');
            
            if (tabParam && this.$tabs.filter(`[data-tab="${tabParam}"]`).length) {
                this.activateTab(tabParam);
            }
        }
    };

    // Export module
    window.BizWorldFilters = Filters;

})(jQuery);
