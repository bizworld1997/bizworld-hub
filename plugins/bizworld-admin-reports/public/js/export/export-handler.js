/**
 * BizWorld Admin Reports - Export Handler
 * 
 * Handles the export functionality for all report tables.
 * Supports CSV and PDF exports with configurable options.
 * 
 * @package    BizWorld_Admin_Reports
 * @subpackage BizWorld_Admin_Reports/public/js/export
 */

(function($) {
    'use strict';

    // Create namespace for export functionality
    window.BizWorldExport = window.BizWorldExport || {};

    /**
     * Export Configuration
     * Default settings that can be overridden per report
     */
    BizWorldExport.config = {
        // Default file name prefix - will be appended with report name and date
        fileNamePrefix: 'bizworld-report-',
        
        // Default CSV delimiter
        csvDelimiter: ',',
        
        // Default to include headers in CSV
        csvIncludeHeaders: true
    };

    /**
     * Initialize export buttons and handlers
     * @param {Object} options - Export options to override defaults
     */
    BizWorldExport.init = function(options) {
        // Merge default config with options
        const config = $.extend({}, BizWorldExport.config, options);
        
        // Add export buttons to all report tables
        BizWorldExport.addExportButtons();
        
        // Initialize event handlers
        BizWorldExport.initEvents();
        
        // Initialize local PapaParse
        BizWorldExport.initPapaParse();
        
        console.log('BizWorld Export initialized with config:', config);
    };
    
    /**
     * Initialize PapaParse locally if the global instance isn't available
     */
    BizWorldExport.initPapaParse = function() {
        // Check if PapaParse is already available globally
        if (typeof Papa !== 'undefined') {
            console.log('Using global PapaParse instance');
            BizWorldExport.Papa = Papa;
            return;
        }
        
        // Implement a minimal version of PapaParse for local use
        console.log('Initializing local PapaParse implementation');
        BizWorldExport.Papa = {
            unparse: function(data, config) {
                config = config || {};
                const delimiter = config.delimiter || ',';
                const newline = config.newline || '\r\n';
                
                let csv = '';
                
                // Process each row
                for (let i = 0; i < data.length; i++) {
                    const row = data[i];
                    const processedRow = [];
                    
                    // Process each cell in the row
                    for (let j = 0; j < row.length; j++) {
                        let cell = row[j];
                        
                        // Convert to string if not already
                        if (cell === null || cell === undefined) {
                            cell = '';
                        } else if (typeof cell !== 'string') {
                            cell = String(cell);
                        }
                        
                        // Escape if needed
                        if (cell.includes(delimiter) || cell.includes('"') || cell.includes('\n') || cell.includes('\r')) {
                            cell = '"' + cell.replace(/"/g, '""') + '"';
                        }
                        
                        processedRow.push(cell);
                    }
                    
                    // Join cells with delimiter
                    csv += processedRow.join(delimiter);
                    
                    // Add newline if not the last row
                    if (i < data.length - 1) {
                        csv += newline;
                    }
                }
                
                return csv;
            }
        };
        
        console.log('Local PapaParse initialized');
    };

    /**
     * Add export buttons to report tables
     */
    BizWorldExport.addExportButtons = function() {
        // Find all report tables that should have export functionality
        $('.bizworld-schools-table-container').each(function() {
            const $tableContainer = $(this);
            const $filtersContainer = $tableContainer.find('.bizworld-schools-table-filters');
            
            // Skip if already has export buttons
            if ($filtersContainer.find('.bizworld-export-buttons').length > 0) {
                return;
            }
            
            // Create export buttons
            const $exportButtons = $('<div class="bizworld-export-buttons"></div>');
            
            // Add CSV export button
            $exportButtons.append(
                '<button class="bizworld-export-btn bizworld-export-csv">' +
                '<span class="dashicons dashicons-media-spreadsheet"></span>' +
                '<span class="action-text">Export CSV</span>' +
                '</button>'
            );
            
            // Add to the filters container
            $filtersContainer.find('.bizworld-schools-actions').append($exportButtons);
        });
    };

    /**
     * Initialize export event handlers
     */
    BizWorldExport.initEvents = function() {
        // CSV Export button click handler
        $(document).on('click', '.bizworld-export-csv', function(e) {
            e.preventDefault();
            
            const $button = $(this);
            const $tableContainer = $button.closest('.bizworld-schools-table-container');
            const $table = $tableContainer.find('table');
            
            console.log('Export button clicked for table:', $table);
            
            // Get report type from table class or data attribute
            const reportType = BizWorldExport.getReportTypeFromTable($table);
            
            // Check which type of report we're exporting
            if (reportType === 'schools' && window.BizWorldSchoolGroupsReport && 
                BizWorldSchoolGroupsReport.schools && BizWorldSchoolGroupsReport.schools.length > 0) {
                console.log('Using dynamic data from BizWorldSchoolGroupsReport');
                // Export using the data from the SchoolGroupsReport
                BizWorldExport.exportDynamicCSV(BizWorldSchoolGroupsReport.schools, reportType);
            } else if (reportType === 'programs' && window.BizWorldProgramGroupsReport && 
                BizWorldProgramGroupsReport.programs && BizWorldProgramGroupsReport.programs.length > 0) {
                console.log('Using dynamic data from BizWorldProgramGroupsReport');
                // Export using the data from the ProgramGroupsReport
                BizWorldExport.exportDynamicCSV(BizWorldProgramGroupsReport.programs, reportType);
            } else {
                console.log('Falling back to DOM-based data extraction');
                // Get table data from DOM
                const tableData = BizWorldExport.getTableData($table);
                // Export to CSV
                BizWorldExport.exportCSV(tableData, reportType);
            }
        });
    };

    /**
     * Get report type from table class or data attribute
     * @param {jQuery} $table - jQuery table element
     * @returns {string} Report type
     */
    BizWorldExport.getReportTypeFromTable = function($table) {
        // Try to get report type from data attribute
        let reportType = $table.data('report-type');
        
        // If not found, try to determine from class
        if (!reportType) {
            if ($table.hasClass('bizworld-programs-table')) {
                reportType = 'programs';
            } else if ($table.hasClass('bizworld-schools-table')) {
                reportType = 'schools';
            } else {
                // Default to generic report
                reportType = 'report';
            }
        }
        
        return reportType;
    };

    /**
     * Get table data including headers and rows
     * @param {jQuery} $table - jQuery table element
     * @returns {Object} Table data object with headers and rows
     */
    BizWorldExport.getTableData = function($table) {
        const data = {
            headers: [],
            rows: []
        };
        
        console.log('Getting table data from', $table);
        
        // Get headers (except for actions column)
        $table.find('thead th').each(function(index) {
            const $th = $(this);
            
            // Skip actions column
            if ($th.hasClass('bizworld-schools-actions-col')) {
                console.log('Skipping actions header column at index ' + index);
                return;
            }
            
            // Get header text and clean it
            const headerText = $th.clone().children().remove().end().text().trim();
            console.log('Adding header:', headerText, 'at index ' + index);
            data.headers.push(headerText);
        });
        
        // Get rows (except for loading row)
        $table.find('tbody tr').each(function(rowIndex) {
            const $tr = $(this);
            
            // Skip loading row
            if ($tr.hasClass('bizworld-schools-loading')) {
                console.log('Skipping loading row');
                return;
            }
            
            const rowData = [];
            
            // Get cell data (except for actions cell)
            $tr.find('td').each(function(cellIndex, cell) {
                const $td = $(cell);
                
                // Skip actions cell
                if ($td.hasClass('bizworld-schools-actions-col')) {
                    console.log('Skipping actions cell at row ' + rowIndex + ', cell ' + cellIndex);
                    return;
                }
                
                // Get cell text
                const cellText = $td.clone().children().remove().end().text().trim();
                console.log('Adding cell data:', cellText, 'at row ' + rowIndex + ', cell ' + cellIndex);
                rowData.push(cellText);
            });
            
            // Add row to data
            if (rowData.length > 0) {
                console.log('Adding row:', rowData);
                data.rows.push(rowData);
            }
        });
        
        console.log('Final table data:', data);
        return data;
    };

    /**
     * Export table data to CSV
     * @param {Object} tableData - Table data object with headers and rows
     * @param {string} reportType - Report type identifier
     */
    BizWorldExport.exportCSV = function(tableData, reportType) {
        try {
            console.log('Exporting CSV for ' + reportType, tableData);
            
            // Check if we have data to export
            if (!tableData || !tableData.rows || tableData.rows.length === 0) {
                console.warn('No data to export to CSV');
                
                // Special handling: check if data is still loading
                if ($('.bizworld-schools-loading').length > 0) {
                    alert('Data is still loading. Please wait until the table is fully loaded before exporting.');
                    return;
                }
                
                // Check if there's no visible data
                if ($('table tbody tr:visible').length === 0) {
                    alert('No data available to export. Please make sure the table is loaded with data.');
                    return;
                }
                
                // Fallback: try to extract data directly from the DOM
                console.log('Attempting fallback data extraction...');
                const $table = $('.bizworld-programs-table, .bizworld-schools-table').first();
                
                if ($table.length === 0) {
                    alert('No data available to export. Please make sure the table is loaded with data.');
                    return;
                }
                
                // Create fallback data
                tableData = {
                    headers: [],
                    rows: []
                };
                
                // Get headers directly (without sorting icons)
                $table.find('thead th').each(function() {
                    if (!$(this).hasClass('bizworld-schools-actions-col')) {
                        const headerText = $(this).clone().children().remove().end().text().trim();
                        tableData.headers.push(headerText);
                    }
                });
                
                // Get rows directly
                $table.find('tbody tr:visible').each(function() {
                    if (!$(this).hasClass('bizworld-schools-loading')) {
                        const rowData = [];
                        $(this).find('td').each(function() {
                            if (!$(this).hasClass('bizworld-schools-actions-col')) {
                                const cellText = $(this).clone().children().remove().end().text().trim();
                                rowData.push(cellText);
                            }
                        });
                        if (rowData.length > 0) {
                            tableData.rows.push(rowData);
                        }
                    }
                });
                
                if (tableData.rows.length === 0) {
                    alert('No data available to export. Please make sure the table is loaded with data.');
                    return;
                }
                
                console.log('Fallback data extraction successful:', tableData);
            }
            
            // Generate CSV content
            let csvContent = '';
            // Check if PapaParse is available
            if (BizWorldExport.Papa) {
                console.log('Using PapaParse to generate CSV');
                
                // Convert data structure for PapaParse
                let papaData = [];
                
                // Add headers as first row if enabled
                if (BizWorldExport.config.csvIncludeHeaders && tableData.headers && tableData.headers.length > 0) {
                    papaData.push(tableData.headers);
                }
                
                // Add data rows
                if (tableData.rows && tableData.rows.length > 0) {
                    papaData = papaData.concat(tableData.rows);
                }
                
                // Use PapaParse to generate CSV
                csvContent = BizWorldExport.Papa.unparse(papaData, {
                    delimiter: BizWorldExport.config.csvDelimiter,
                    newline: "\r\n"
                });
                
                console.log('CSV generated with PapaParse');
                // Log a sample of the CSV content for debugging
                console.log('CSV content sample (first 200 chars):', csvContent.substring(0, 200));
                console.log('CSV line breaks test:', csvContent.indexOf('\r\n') > -1 ? 'CRLF found' : 'No CRLF found');
                // Count lines in the CSV content
                const lineCount = (csvContent.match(/\r\n/g) || []).length + 1;
                console.log('CSV approximate line count:', lineCount);
            } else {
                console.warn('PapaParse not found, using fallback CSV generation');
                
                // Add headers if enabled
                if (BizWorldExport.config.csvIncludeHeaders && tableData.headers && tableData.headers.length > 0) {
                    // Escape any fields that contain the delimiter, newlines, or quotes
                    const escapedHeaders = tableData.headers.map(function(header) {
                        if (header.includes(BizWorldExport.config.csvDelimiter) || 
                            header.includes('\r\n') || 
                            header.includes('"')) {
                            return '"' + header.replace(/"/g, '""') + '"';
                        }
                        return header;
                    });
                    
                    csvContent += escapedHeaders.join(BizWorldExport.config.csvDelimiter) + '\r\n';
                }
                
                // Add rows
                if (tableData.rows && tableData.rows.length > 0) {
                    tableData.rows.forEach(function(row) {
                        // Escape any fields that contain the delimiter, newlines, or quotes
                        const escapedRow = row.map(function(cell) {
                            if (cell.includes(BizWorldExport.config.csvDelimiter) || 
                                cell.includes('\r\n') || 
                                cell.includes('"')) {
                                return '"' + cell.replace(/"/g, '""') + '"';
                            }
                            return cell;
                        });
                        
                        csvContent += escapedRow.join(BizWorldExport.config.csvDelimiter) + '\r\n';
                    });
                }
                
                console.log('CSV generated with fallback method');
                // Log a sample of the CSV content for debugging
                console.log('CSV content sample (first 200 chars):', csvContent.substring(0, 200));
                console.log('CSV line breaks test:', csvContent.indexOf('\r\n') > -1 ? 'CRLF found' : 'No CRLF found');
                // Count lines in the CSV content
                const lineCount = (csvContent.match(/\r\n/g) || []).length + 1;
                console.log('CSV approximate line count:', lineCount);
            }
            
            // Generate filename with date
            const fileName = BizWorldExport.getExportFilename('csv', reportType);
            
            console.log('Generated filename: ' + fileName);
            console.log('CSV content size: ' + csvContent.length + ' characters');
            
            // Add UTF-8 BOM for Excel compatibility
            const BOM = new Uint8Array([0xEF, 0xBB, 0xBF]);
            
            // Create blob with proper encoding
            const csvContentBlob = new Blob([BOM, csvContent], { type: 'text/csv;charset=utf-8;' });
            console.log('Created Blob for download, size: ' + csvContentBlob.size + ' bytes');
            
            // Check if we can use the Navigator API for saving
            if (navigator.msSaveBlob) {
                // For IE and Edge
                console.log('Using msSaveBlob for download (IE/Edge)');
                navigator.msSaveBlob(csvContentBlob, fileName);
            } else {
                // For other browsers
                console.log('Using standard download approach');
                const url = URL.createObjectURL(csvContentBlob);
                const link = document.createElement('a');
                link.setAttribute('href', url);
                link.setAttribute('download', fileName);
                link.style.visibility = 'hidden';
                
                // Append to body, click, and clean up
                document.body.appendChild(link);
                console.log('Triggering download...');
                link.click();
                document.body.removeChild(link);
                URL.revokeObjectURL(url); // Clean up memory
            }
            
            console.log('CSV export completed: ' + fileName);
        } catch (error) {
            console.error('Error exporting CSV:', error);
            alert('Error exporting data: ' + error.message);
        }
    };

    /**
     * Export table data to PDF
     * @param {Object} tableData - Table data object with headers and rows
     * @param {string} reportType - Report type identifier
     */
    BizWorldExport.exportPDF = function(tableData, reportType) {
        try {
            console.log('Exporting PDF for ' + reportType);
            
            // Check if jsPDF is available
            if (typeof jsPDF === 'undefined') {
                console.error('jsPDF library not loaded');
                alert('PDF export library not loaded. Please try again or contact support.');
                return;
            }
            
            // Create new PDF document
            const doc = new jsPDF({
                orientation: BizWorldExport.config.pdfOrientation,
                unit: 'mm',
                format: BizWorldExport.config.pdfPageSize
            });
            
            // Set document title
            let title = BizWorldExport.config.pdfTitle;
            
            // Customize title based on report type
            if (reportType === 'programs') {
                title = 'BizWorld Programs Report';
            } else if (reportType === 'schools') {
                title = 'BizWorld Schools Report';
            }
            
            // Add title
            doc.setFontSize(18);
            doc.text(title, 14, 20);
            
            // Add date
            const date = new Date().toLocaleDateString();
            doc.setFontSize(10);
            doc.text('Generated: ' + date, 14, 25);
            
            // Add table
            const tableY = 35;
            
            // Calculate column widths
            const pageWidth = doc.internal.pageSize.getWidth();
            const margin = 14;
            const tableWidth = pageWidth - (margin * 2);
            const numColumns = tableData.headers.length;
            const columnWidth = tableWidth / numColumns;
            
            // Define table options
            const tableOptions = {
                startY: tableY,
                head: BizWorldExport.config.pdfHeaders ? [tableData.headers] : undefined,
                body: tableData.rows,
                theme: 'grid',
                styles: {
                    fontSize: 8,
                    cellPadding: 3,
                    overflow: 'linebreak'
                },
                headStyles: {
                    fillColor: [41, 128, 185],
                    textColor: 255,
                    fontStyle: 'bold'
                },
                columnStyles: {}
            };
            
            // Add column styles
            tableData.headers.forEach(function(header, index) {
                tableOptions.columnStyles[index] = {
                    cellWidth: columnWidth
                };
            });
            
            // Add table to PDF
            doc.autoTable(tableOptions);
            
            // Add page number
            const pageCount = doc.internal.getNumberOfPages();
            for (let i = 1; i <= pageCount; i++) {
                doc.setPage(i);
                doc.setFontSize(8);
                doc.text('Page ' + i + ' of ' + pageCount, pageWidth - margin, doc.internal.pageSize.getHeight() - 10);
            }
            
            // Generate filename with date
            const fileDate = new Date().toISOString().split('T')[0];
            const fileName = BizWorldExport.config.fileNamePrefix + reportType + '-' + fileDate + '.pdf';
            
            // Save PDF
            doc.save(fileName);
            
            console.log('PDF export completed: ' + fileName);
        } catch (error) {
            console.error('Error exporting PDF:', error);
        }
    };

    /**
     * Configure export settings
     * @param {Object} options - Export options to override defaults
     */
    BizWorldExport.configure = function(options) {
        // Merge options with current config
        BizWorldExport.config = $.extend({}, BizWorldExport.config, options);
        console.log('BizWorld Export reconfigured:', BizWorldExport.config);
    };

    /**
     * Get export filename with appropriate date suffix
     * @param {string} extension - File extension without dot
     * @param {string} reportType - Report type identifier
     * @returns {string} Formatted filename
     */
    BizWorldExport.getExportFilename = function(extension, reportType) {
        const date = new Date().toISOString().split('T')[0];
        return BizWorldExport.config.fileNamePrefix + (reportType || 'report') + '-' + date + '.' + extension;
    };

    /**
     * Set specific column visibility for exports
     * @param {string} reportType - Report type identifier
     * @param {Array} visibleColumns - Array of column indexes to include (0-based)
     */
    BizWorldExport.setVisibleColumns = function(reportType, visibleColumns) {
        // Store visible columns configuration for this report type
        BizWorldExport.visibleColumns = BizWorldExport.visibleColumns || {};
        BizWorldExport.visibleColumns[reportType] = visibleColumns;
        console.log(`Configured visible columns for ${reportType}:`, visibleColumns);
    };
    
    /**
     * Export data from dynamic source to CSV
     * @param {Array} data - Array of objects containing the data
     * @param {string} reportType - Report type identifier
     */
    BizWorldExport.exportDynamicCSV = function(data, reportType) {
        try {
            console.log(`Exporting dynamic CSV for ${reportType} with ${data.length} records`);
            
            if (!data || data.length === 0) {
                console.warn('No dynamic data to export');
                alert('No data available to export. Please make sure the data is loaded.');
                return;
            }
            
            // Define field mappings based on report type
            let fieldMappings = [];
            
            if (reportType === 'schools') {
                fieldMappings = [
                    { field: 'name', header: 'School Name' },
                    { field: 'district', header: 'District' },
                    { field: 'total_students', header: 'Students' },
                    { field: 'total_classes', header: 'Classes' },
                    { field: 'total_teachers', header: 'Teachers' },
                    // { field: 'performance', header: 'Performance %' }
                ];
            } else if (reportType === 'programs') {
                fieldMappings = [
                    { field: 'name', header: 'Program Name' },
                    { field: 'start_date', header: 'Start Date' },
                    { field: 'end_date', header: 'End Date' },
                    { field: 'school', header: 'School' },
                    { field: 'total_students', header: 'Students' },
                    { field: 'status', header: 'Status' },
                    { field: 'completion', header: 'Completion %' }
                ];
            } else {
                // Generic approach - use first object's keys as fields
                if (data[0]) {
                    Object.keys(data[0]).forEach(key => {
                        // Convert snake_case to Title Case for headers
                        const header = key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
                        fieldMappings.push({ field: key, header: header });
                    });
                }
            }
            
            // Create CSV data structure
            const csvData = [];
            
            // Add headers
            const headers = fieldMappings.map(mapping => mapping.header);
            csvData.push(headers);
            
            // Add rows
            data.forEach(item => {
                const row = fieldMappings.map(mapping => {
                    let value = item[mapping.field];
                    
                    // Format specific fields based on their content
                    if (mapping.field === 'performance' || mapping.field === 'completion') {
                        // Add % symbol if not already present
                        if (value !== undefined && value !== null) {
                            value = parseFloat(value) || 0;
                            if (!String(value).includes('%')) {
                                value = value + '%';
                            }
                        }
                    } else if (mapping.field.includes('date')) {
                        // Format dates consistently
                        if (value) {
                            const date = new Date(value);
                            if (!isNaN(date.getTime())) {
                                value = date.toLocaleDateString();
                            }
                        }
                    }
                    
                    return value !== undefined && value !== null ? value : '';
                });
                csvData.push(row);
            });
            
            console.log('CSV data structure prepared:', csvData.length, 'rows (including header)');
            
            // Convert to CSV string
            let csvContent = '';
            if (BizWorldExport.Papa) {
                console.log('Using PapaParse for CSV generation');
                csvContent = BizWorldExport.Papa.unparse(csvData, {
                    delimiter: BizWorldExport.config.csvDelimiter,
                    newline: "\r\n"
                });
            } else {
                console.warn('No CSV generator available');
                alert('CSV export failed: Missing required library.');
                return;
            }
            
            // Generate filename with date
            const fileName = BizWorldExport.getExportFilename('csv', reportType);
            
            // Add UTF-8 BOM for Excel compatibility
            const BOM = new Uint8Array([0xEF, 0xBB, 0xBF]);
            
            // Create blob with proper encoding
            const csvContentBlob = new Blob([BOM, csvContent], { type: 'text/csv;charset=utf-8;' });
            
            // Download the file
            if (navigator.msSaveBlob) {
                // For IE and Edge
                navigator.msSaveBlob(csvContentBlob, fileName);
            } else {
                // For other browsers
                const url = URL.createObjectURL(csvContentBlob);
                const link = document.createElement('a');
                link.setAttribute('href', url);
                link.setAttribute('download', fileName);
                link.style.visibility = 'hidden';
                
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                URL.revokeObjectURL(url);
            }
            
            console.log('Dynamic CSV export completed:', fileName);
        } catch (error) {
            console.error('Error exporting dynamic CSV:', error);
            alert('Error exporting data: ' + error.message);
        }
    };

})(jQuery);
