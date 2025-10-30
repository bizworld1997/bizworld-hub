/**
 * Admin Main JS
 *
 * @package    BizWorld_Admin_Reports
 * @subpackage BizWorld_Admin_Reports/admin/js
 */

/* global jQuery, BizWorldSchoolGroups, BizWorldCharts, BizWorldFilters */

(function($) {
    'use strict';

    $(document).ready(function() {
        // Initialize modules
        if (typeof BizWorldFilters !== 'undefined') {
            BizWorldFilters.init();
        }
        
        if (typeof BizWorldCharts !== 'undefined') {
            BizWorldCharts.init();
        }
        
        if (typeof BizWorldSchoolGroups !== 'undefined') {
            BizWorldSchoolGroups.init();
        }
        
        // Handle tab changes
        $(document).on('bizworld_admin_reports_tab_changed', function(e, tabId) {
            console.log('Tab changed to:', tabId);
            
            // Handle specific actions for tabs
            if (tabId === 'schools' && typeof BizWorldSchoolGroups !== 'undefined') {
                BizWorldSchoolGroups.loadSchools();
            }
        });
    });

})(jQuery);
