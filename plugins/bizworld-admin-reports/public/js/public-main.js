/**
 * Public Main JS
 *
 * @package    BizWorld_Admin_Reports
 * @subpackage BizWorld_Admin_Reports/public/js
 */

/* global jQuery, BizWorldSchoolGroupsReport, BizWorldDataVisualization, BizWorldProgramGroups */

(function($) {
    'use strict';

    $(document).ready(function() {
        // Initialize modules
        if (typeof BizWorldDataVisualization !== 'undefined') {
            BizWorldDataVisualization.init();
        }
        
        if (typeof BizWorldSchoolGroupsReport !== 'undefined') {
            BizWorldSchoolGroupsReport.init();
        }
        
        if (typeof BizWorldProgramGroups !== 'undefined') {
            BizWorldProgramGroups.init();
        }
        
        // Initialize tabs
        const $container = $('.bizworld-admin-reports-container');
        const $tabs = $container.find('.bizworld-admin-reports-tab-item a');
        const $tabContents = $container.find('.bizworld-admin-reports-tab-content');
        
        $tabs.on('click', function(e) {
            e.preventDefault();
            
            const $tab = $(this);
            const tabId = $tab.data('tab');
            
            // Remove active class from all tabs and content
            $tabs.parent().removeClass('active');
            $tabContents.removeClass('active');
            
            // Add active class to selected tab and content
            $tab.parent().addClass('active');
            $(`#${tabId}`).addClass('active');
            
            // Update URL without page reload
            if (history.pushState) {
                const newUrl = new URL(window.location);
                newUrl.searchParams.set('tab', tabId);
                history.pushState(null, '', newUrl);
            }
            
            // Trigger tab change event
            $(document).trigger('bizworld_admin_reports_tab_changed', [tabId]);
        });
        
        // Handle tab changes
        $(document).on('bizworld_admin_reports_tab_changed', function(e, tabId) {
            console.log('Tab changed to:', tabId);
            
            // Handle specific actions for tabs
            if (tabId === 'schools' && typeof BizWorldSchoolGroups !== 'undefined') {
                BizWorldSchoolGroups.loadSchools();
            } else if (tabId === 'programs' && typeof BizWorldProgramGroups !== 'undefined') {
                BizWorldProgramGroups.loadPrograms();
            }
        });
        
        // Initialize the appropriate module based on active tab
        const activeTab = $('.bizworld-admin-reports-tab-item.active a').data('tab');
        if (activeTab === 'schools' && typeof BizWorldSchoolGroups !== 'undefined') {
            // Schools module is already initialized above
        } else if (activeTab === 'programs' && typeof BizWorldProgramGroups !== 'undefined') {
            BizWorldProgramGroups.init();
        }
    });

})(jQuery);
