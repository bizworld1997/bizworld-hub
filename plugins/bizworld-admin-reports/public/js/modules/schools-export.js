/**
 * Schools Export Functionality
 * 
 * Provides export functionality for the schools report
 */

// Make sure bizworldSchoolsData is available
if (typeof bizworldSchoolsData === 'undefined') {
    console.error('bizworldSchoolsData not defined - export functionality may not work');
}

/**
 * Export schools data to CSV
 */
function exportSchoolsTable() {
    fetch(bizworldSchoolsData.ajaxUrl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            'action': 'export_schools_data',
            'security': bizworldSchoolsData.nonce,
            'orderBy': window.BizWorldSchoolGroupsReport?.sortBy || 'name',
            'order': window.BizWorldSchoolGroupsReport?.sortOrder || 'asc'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            downloadCSV(data.data.filename, data.data.content);
        } else {
            alert('Failed to export data: ' + (data.data?.message || 'Unknown error'));
        }
    })
    .catch(error => {
        console.error('Error exporting school data:', error);
        alert('Error exporting data. Please try again.');
    });
}

/**
 * Helper function to download CSV file
 * 
 * @param {string} filename - The name of the file to download
 * @param {string} content - The CSV content
 */
function downloadCSV(filename, content) {
    console.log('Downloading CSV file:', filename, 'Content length:', content.length);
    const blob = new Blob([content], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.style.display = 'none';
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    window.URL.revokeObjectURL(url);
    document.body.removeChild(a);
}

// Export functions to global scope so they can be used by onclick handlers
window.exportSchoolsTable = exportSchoolsTable;
window.downloadCSV = downloadCSV;
