/**
 * BizWorld Admin Reports - Export Initializer
 * 
 * Initializes the export functionality and attaches it to the reports.
 * 
 * @package    BizWorld_Admin_Reports
 * @subpackage BizWorld_Admin_Reports/public/js/export
 */

(function($) {
    'use strict';

    // Document ready handler
    $(document).ready(function() {
        // Check if BizWorldExport exists
        if (typeof window.BizWorldExport === 'undefined') {
            console.error('BizWorldExport not found. Make sure export-handler.js is loaded.');
            return;
        }
        
        // Initialize export functionality
        initExports();
    });

    /**
     * Initialize export functionality
     */
    function initExports() {
        console.log('Initializing BizWorld exports...');
        
        // Initialize with default configuration
        BizWorldExport.init({
            // Default settings
            fileNamePrefix: 'bizworld-report-',
            csvDelimiter: ',',
            csvIncludeHeaders: true
        });
        
        // Apply report-specific configurations
        setupReportSpecificConfigs();
        
        // Add export buttons to existing tables
        BizWorldExport.addExportButtons();
    }

    /**
     * Setup report-specific configurations
     */
    function setupReportSpecificConfigs() {
        // Check which report we're currently viewing
        if ($('.bizworld-programs-report').length > 0) {
            console.log('Setting up Programs Report export config');
            setupProgramsExport();
        } else if ($('.bizworld-schools-report').length > 0) {
            console.log('Setting up Schools Report export config');
            setupSchoolsExport();
        }
    }

    /**
     * Setup Programs Report export configuration
     */
    function setupProgramsExport() {
        // Configure for Programs Report
        BizWorldExport.configure({
            fileNamePrefix: 'bizworld-programs-'
        });
    }

    /**
     * Setup Schools Report export configuration
     */
    function setupSchoolsExport() {
        // Configure for Schools Report
        BizWorldExport.configure({
            fileNamePrefix: 'bizworld-schools-'
        });
    }

    /**
     * Add export functionality to a specific table
     * @param {string} tableSelector - CSS selector for the table
     * @param {Object} options - Export options specific to this table
     */
    window.addExportToTable = function(tableSelector, options) {
        const $table = $(tableSelector);
        
        if ($table.length === 0) {
            console.warn(`Table not found: ${tableSelector}`);
            return;
        }
        
        // Find or create table container
        let $tableContainer = $table.closest('.bizworld-schools-table-container');
        
        if ($tableContainer.length === 0) {
            // Wrap table in container if not already
            $table.wrap('<div class="bizworld-schools-table-container"></div>');
            $tableContainer = $table.closest('.bizworld-schools-table-container');
        }
        
        // Find or create filters container
        let $filtersContainer = $tableContainer.find('.bizworld-schools-table-filters');
        
        if ($filtersContainer.length === 0) {
            // Create filters container if not exists
            $tableContainer.prepend('<div class="bizworld-schools-table-filters"><div class="bizworld-schools-actions"></div></div>');
            $filtersContainer = $tableContainer.find('.bizworld-schools-table-filters');
        }
        
        // Add export buttons
        BizWorldExport.addExportButtons();
        
        // Apply table-specific configuration
        if (options) {
            // Store configuration for this table
            const tableClass = $table.attr('class').split(' ')[0];
            BizWorldExport.tableConfigs[tableClass] = options;
        }
        
        console.log(`Export functionality added to table: ${tableSelector}`);
    };

})(jQuery);
