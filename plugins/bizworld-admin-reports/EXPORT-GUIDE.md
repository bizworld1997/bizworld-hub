# BizWorld Admin Reports - Export Feature

This document provides an overview of the CSV export functionality added to the BizWorld Admin Reports plugin.

## Features

- Export tables to CSV format
- Client-side processing (no server load)
- Configurable options for each report type
- Support for custom table configurations
- Responsive design for all screen sizes

## Files Structure

```
/public/js/export/
  ├── export-handler.js     - Main export functionality
  ├── export-config.js      - Configuration for different report types
  ├── export-initializer.js - Initialization and setup
/public/js/vendor/
  ├── papaparse.min.js      - CSV parsing/generation library
/public/css/
  ├── export-styles.css     - Styles for export buttons and dialogs
```

## How It Works

The export functionality is implemented entirely on the client-side using JavaScript. When a user clicks the export button, the table data is collected, formatted, and then downloaded as a CSV file.

### CSV Export Process

1. Table data is extracted from the HTML table
2. Data is formatted according to configuration settings
3. CSV content is generated 
4. File is created and downloaded via browser download API

## Configuration Options

The export functionality can be configured globally or per-report:

```javascript
BizWorldExport.configure({
    // File naming
    fileNamePrefix: 'bizworld-report-',
    
    // CSV options
    csvDelimiter: ',',          // Character to use as delimiter
    csvIncludeHeaders: true     // Include table headers
});
```

## Column Control

You can control which columns are included in exports:

```javascript
// Set visible columns for a specific report type
BizWorldExport.setVisibleColumns('programs', [0, 1, 2, 3]); // Only include these columns (0-based index)
```

## Adding Export to New Tables

To add export functionality to a new table, make sure the table is wrapped in the proper container structure:

```html
<div class="bizworld-schools-table-container">
    <div class="bizworld-schools-table-filters">
        <div class="bizworld-schools-actions">
            <!-- Export buttons will be added here -->
        </div>
    </div>
    <table class="bizworld-your-table-name">
        <!-- Table content -->
    </table>
</div>
```

Or you can use the JavaScript helper function:

```javascript
// Add export to a specific table
window.addExportToTable('#your-table-id', {
    columnLabels: {
        0: 'Column 1 Label',
        1: 'Column 2 Label'
    },
    excludeColumns: [3] // Exclude column index 3
});
```

## Implementation Notes

1. The PapaParse library is included for CSV generation.
2. Export buttons are added automatically to all tables within the proper container structure.
3. The export functionality checks for table data at the time of export, so it works with dynamically loaded data.
4. For large tables, consider implementing pagination to avoid memory issues with large exports.

## Future Improvements

- Add more export formats (Excel, PDF, etc.)
- Implement column selection UI
- Support for custom styling of exported files

For additional help or to report issues, please contact the plugin developer.
