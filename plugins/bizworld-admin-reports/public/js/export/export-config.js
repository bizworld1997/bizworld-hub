/**
 * BizWorld Admin Reports - Export Configuration
 * 
 * Configuration settings for report exports.
 * This file contains report-specific export settings.
 * 
 * @package    BizWorld_Admin_Reports
 * @subpackage BizWorld_Admin_Reports/public/js/export
 */

(function($) {
    'use strict';

    // Make sure BizWorldExport namespace exists
    window.BizWorldExport = window.BizWorldExport || {};

    /**
     * Initialize export configurations for different report types
     */
    BizWorldExport.initConfig = function() {
        // Configure Programs Report exports
        BizWorldExport.configurePrograms();
        
        // Configure Schools Report exports
        BizWorldExport.configureSchools();
        
        console.log('BizWorld Export configurations initialized');
    };

    /**
     * Configure Programs Report exports
     */
    BizWorldExport.configurePrograms = function() {
        // Set specific configuration for Programs Report
        const programsConfig = {
            fileNamePrefix: 'bizworld-programs-'
        };
        
        // Apply configuration when on Programs Report page
        if ($('.bizworld-programs-report').length > 0) {
            BizWorldExport.configure(programsConfig);
            
            // Define visible columns (exclude certain columns if needed)
            // Example: only include columns 0, 1, 2, 3 (exclude actions column)
            BizWorldExport.setVisibleColumns('programs', [0, 1, 2, 3, 4]);
        }
    };

    /**
     * Configure Schools Report exports
     */
    BizWorldExport.configureSchools = function() {
        // Set specific configuration for Schools Report
        const schoolsConfig = {
            fileNamePrefix: 'bizworld-schools-'
        };
        
        // Apply configuration when on Schools Report page
        if ($('.bizworld-schools-report').length > 0) {
            BizWorldExport.configure(schoolsConfig);
            
            // Define visible columns (exclude certain columns if needed)
            // Example: only include columns 0, 1, 2, 3 (exclude actions column)
            BizWorldExport.setVisibleColumns('schools', [0, 1, 2, 3, 4]);
        }
    };

    /**
     * Table-specific configurations
     * Can be extended with additional table-specific settings
     */
    BizWorldExport.tableConfigs = {
        // Programs report table config
        'bizworld-programs-table': {
            columnLabels: {
                0: 'Classroom Name',
                1: 'Students',
                2: 'Educators',
                3: 'District',
                4: 'Membership Ends'
            },
            excludeColumns: [5] // Exclude actions column (0-based index)
        },
        
        // Schools report table config
        'bizworld-schools-table': {
            columnLabels: {
                0: 'School Name',
                1: 'Students',
                2: 'Educators',
                3: 'District',
                4: 'Membership Ends'
            },
            excludeColumns: [5] // Exclude actions column (0-based index)
        }
    };

    /**
     * Get table config by class name
     * @param {string} tableClass - CSS class of the table
     * @returns {Object} Table config object or empty object if not found
     */
    BizWorldExport.getTableConfig = function(tableClass) {
        return BizWorldExport.tableConfigs[tableClass] || {};
    };

    // Initialize configurations when document is ready
    $(document).ready(function() {
        // Initialize export configurations if BizWorldExport is fully loaded
        if (typeof BizWorldExport.init === 'function') {
            BizWorldExport.initConfig();
        } else {
            console.error('BizWorldExport.init not available. Make sure export-handler.js is loaded first.');
        }
    });

})(jQuery);
