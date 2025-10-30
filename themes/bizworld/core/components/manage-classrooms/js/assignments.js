jQuery(document).ready(function($) {
    console.log('Assignments script loaded');
    
    // Check if required dependencies are loaded
    if (typeof Swal === 'undefined') {
        console.error('SweetAlert2 is not loaded!');
        return;
    }
    
    if (typeof BZWClassroom === 'undefined' || !BZWClassroom.adminUrl) {
        console.error('BZWClassroom configuration is not properly loaded!', { BZWClassroom });
        return;
    }
    
    console.log('Dependencies loaded:', { 
        Swal: typeof Swal !== 'undefined',
        BZWClassroom: typeof BZWClassroom !== 'undefined'
    });
    console.log('Assignments script loaded');
    
    // Check if SweetAlert2 and BZWClassroom are loaded
    if (typeof Swal === 'undefined') {
        console.error('SweetAlert2 is not loaded!');
        return;
    } else {
        console.log('SweetAlert2 is loaded properly');
    }

    if (typeof BZWClassroom === 'undefined') {
        console.error('BZWClassroom is not loaded!');
        return;
    } else {
        console.log('BZWClassroom is loaded properly:', BZWClassroom);
    }
    
    // Check if our translations are loaded
    if (typeof BZWAssignments === 'undefined' || !BZWAssignments.i18n) {
        console.error('BZWAssignments or translations not loaded!', {BZWAssignments});
        return;
    }
    
    console.log('i18n object:', BZWAssignments.i18n);
    const i18n = BZWAssignments.i18n;

    // Course and status filters
    $('.assignment-filter').on('change', function() {
        var courseFilter = $('#course-filter').val();
        var statusFilter = $('#status-filter').val();
        
        $('.assignment-item').each(function() {
            var $item = $(this);
            var showByCourse = !courseFilter || $item.data('course') === courseFilter;
            var showByStatus = !statusFilter || $item.data('status') === statusFilter;
            
            if (showByCourse && showByStatus) {
                $item.show();
            } else {
                $item.hide();
            }
        });
    });

    let assignmentViewData = null;

    // AJAX file download handler
    $(document).on('click', '.ajax-download-file', function(e) {
        e.preventDefault();
        console.log('AJAX download file clicked');
        
        const assignmentId = $(this).data('assignment-id');
        const $fileLink = $(this);
        
        // Show loading indicator
        $fileLink.addClass('loading');
        $fileLink.find('.download-file').text('Loading...');
        
        // Get the proper AJAX URL - make sure we have fallbacks
        let ajaxUrl;
        if (typeof ajax_object !== 'undefined' && ajax_object.ajax_url) {
            ajaxUrl = ajax_object.ajax_url;
        } else if (typeof BZWClassroom !== 'undefined' && BZWClassroom.ajaxurl) {
            ajaxUrl = BZWClassroom.ajaxurl;
        } else if (typeof BZWAssignments !== 'undefined' && BZWAssignments.ajaxurl) {
            ajaxUrl = BZWAssignments.ajaxurl;
        } else if (typeof ajaxurl !== 'undefined') {
            ajaxUrl = ajaxurl;
        } else {
            // Last resort fallback
            ajaxUrl = '/wp-admin/admin-ajax.php';
        }
        console.log('AJAX URL being used:', ajaxUrl);
        
        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'download_assignment_file',
                assignment_id: assignmentId
            },
            beforeSend: function() {
                console.log('Sending AJAX request for assignment ID:', assignmentId);
            },
            success: function(response) {
                console.log('AJAX response received:', response);
                $fileLink.removeClass('loading');
                $fileLink.find('.download-file').text('Download File ↓');
                
                // Check if the response is valid
                if (response && response.success && response.data && response.data.file_content) {
                    console.log('File data received, initiating download');
                    
                    // Convert base64 to binary
                    const byteCharacters = atob(response.data.file_content);
                    const byteNumbers = new Array(byteCharacters.length);
                    for (let i = 0; i < byteCharacters.length; i++) {
                        byteNumbers[i] = byteCharacters.charCodeAt(i);
                    }
                    const byteArray = new Uint8Array(byteNumbers);
                    
                    // Create blob with the file data and correct MIME type
                    const blob = new Blob([byteArray], { type: response.data.file_type });
                    
                    // Create a temporary URL for the blob
                    const blobUrl = URL.createObjectURL(blob);
                    
                    // Create a temporary hidden link to trigger the download
                    const downloadLink = document.createElement('a');
                    downloadLink.href = blobUrl;
                    downloadLink.download = response.data.file_name;
                    downloadLink.style.display = 'none';
                    
                    // Append to the document, click, and then clean up
                    document.body.appendChild(downloadLink);
                    downloadLink.click();
                    
                    // Clean up after a short delay
                    setTimeout(() => {
                        document.body.removeChild(downloadLink);
                        URL.revokeObjectURL(blobUrl);
                    }, 100);
                } else {
                    console.error('Error getting file URL:', response);
                    Swal.fire({
                        title: i18n.error || 'Error',
                        text: response.data?.message || 'Could not retrieve file URL',
                        icon: 'error'
                    });
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX error:', error);
                $fileLink.removeClass('loading');
                $fileLink.find('.download-file').text('Download Failed ×');
                
                Swal.fire({
                    title: i18n.error || 'Error',
                    text: 'An error occurred while trying to download the file',
                    icon: 'error'
                });
            }
        });
    });
    
    // View assignment details
    $(document).on('click', '.view-assignment', function(e) {
        e.preventDefault();
        console.log('View assignment clicked');
        
        // Find the assignment item container
        const $container = $(this).closest('.assignment-item');
        console.log('Looking for container with class .assignment-item');
        console.log('Button parent elements:', $(this).parents().map(function() {
            return this.tagName + '.' + this.className;
        }).get());
        console.log('Container found:', $container.length > 0);
        
        if (!$container.length) {
            console.error('Could not find assignment container');
            return;
        }
        
        // Get all data attributes directly from container
        const rawData = $container.data();
        console.log('Raw data from container:', rawData);
        
        // Format assignment data
        assignmentViewData = {
            id: rawData.id,
            student: rawData.student,
            courseTitle: rawData.courseTitle,
            lessonTitle: rawData.lessonTitle,
            status: rawData.status,
            date: rawData.date,
            content: rawData.content
        };
        console.log('Formatted assignment data:', assignmentViewData);

        // All fields are required except content (which might be empty for file-only submissions)
        const requiredFields = ['id', 'student', 'courseTitle', 'lessonTitle', 'status', 'date'];
        const missingFields = requiredFields.filter(field => !assignmentViewData[field]);
        
        if (missingFields.length) {
            console.error('Missing required data fields:', missingFields);
            return;
        }

        // Parse the content string back to HTML
        const contentDiv = document.createElement('div');
        contentDiv.innerHTML = assignmentViewData.content || '';
        
        // Find all file links
        const fileLinks = contentDiv.querySelectorAll('.assignment-file');
        console.log('Found file links:', fileLinks.length);
        
        const filesHtml = Array.from(fileLinks).map(link => {
            const fileUrl = link.href;
            const fileName = link.textContent.trim();
            const fileType = link.dataset.type || '';
            
            console.log('Processing file:', { fileUrl, fileName, fileType });
            
            return `
                <div class="file-item">
                    <a href="#" data-assignment-id="${assignmentViewData.id}" class="file-link ajax-download-file">
                        <span class="file-icon">${link.querySelector(':scope > :first-child')?.textContent || '📎'}</span>
                        <span class="file-name">${fileName}</span>
                        ${fileType ? `<span class="file-type">.${fileType}</span>` : ''}
                        <span class="download-file">Download File ↓</span>
                    </a>
                </div>
            `;
        }).join('');

        // Get any text content (excluding the file links section)
        const textContent = contentDiv.querySelector('.assignment-text');
        const textHtml = textContent ? textContent.innerHTML : '';

        console.log('Parsed content:', {filesHtml, textHtml});
        
        Swal.fire({
            title: i18n.viewAssignment,
            html: `
                <div class="assignment-details">
                    <p><strong>${i18n.studentName}:</strong> ${assignmentViewData.student}</p>
                    <p><strong>${i18n.course}:</strong> ${assignmentViewData.courseTitle}</p>
                    <p><strong>${i18n.lesson}:</strong> ${assignmentViewData.lessonTitle}</p>
                    <p><strong>${i18n.status}:</strong> ${assignmentViewData.status}</p>
                    <p><strong>${i18n.submittedOn}:</strong> ${assignmentViewData.date}</p>
                    ${textHtml ? `
                        <div class="assignment-text-content">
                            <h4>${i18n.description || 'Description'}:</h4>
                            ${textHtml}
                        </div>
                    ` : ''}
                    ${filesHtml ? `
                        <div class="assignment-files">
                            <h4>${i18n.attachments || 'Attachments'}:</h4>
                            ${filesHtml}
                        </div>
                    ` : ''}
                </div>`,
            showCloseButton: true,
            showDenyButton: true,
            showConfirmButton: true,
            confirmButtonText: i18n.approved || 'Approve',
            denyButtonText: i18n.rejected || 'Reject',
            width: '600px',
            customClass: {
                container: 'assignment-modal',
                content: 'assignment-modal-content',
                confirmButton: 'btn btn-success',
                denyButton: 'btn btn-danger'
            }
        }).then((result) => {
                    // Get the proper AJAX URL - make sure we have fallbacks
        let ajaxUrl;
        if (typeof ajax_object !== 'undefined' && ajax_object.ajax_url) {
            ajaxUrl = ajax_object.ajax_url;
        } else if (typeof BZWClassroom !== 'undefined' && BZWClassroom.ajaxurl) {
            ajaxUrl = BZWClassroom.ajaxurl;
        } else if (typeof BZWAssignments !== 'undefined' && BZWAssignments.ajaxurl) {
            ajaxUrl = BZWAssignments.ajaxurl;
        } else if (typeof ajaxurl !== 'undefined') {
            ajaxUrl = ajaxurl;
        } else {
            // Last resort fallback
            ajaxUrl = '/wp-admin/admin-ajax.php';
        }
            if (result.isConfirmed) {
                // Handle approve action
                $.ajax({
                    url: ajaxUrl,
                    type: 'POST',
                    data: {
                        action: 'approve_assignment',
                        assignment_id: assignmentViewData.id
                    },
                    success: function(response) {
                        if (response.success) {
                            // Update the status in the UI
                            $container.attr('data-status', 'approved');
                            $container.find('.assignment-status').text(i18n.approved || 'Approved');
                            Swal.fire({
                                title: i18n.success || 'Success',
                                text: i18n.assignmentApproved || 'Assignment has been approved',
                                icon: 'success'
                            });
                        } else {
                            Swal.fire({
                                title: i18n.error || 'Error',
                                text: response.data.message || i18n.error,
                                icon: 'error'
                            });
                        }
                    },
                    error: function() {
                        Swal.fire({
                            title: i18n.error || 'Error',
                            text: i18n.error,
                            icon: 'error'
                        });
                    }
                });
            } else if (result.isDenied) {
                        // Get the proper AJAX URL - make sure we have fallbacks
        let ajaxUrl;
        if (typeof ajax_object !== 'undefined' && ajax_object.ajax_url) {
            ajaxUrl = ajax_object.ajax_url;
        } else if (typeof BZWClassroom !== 'undefined' && BZWClassroom.ajaxurl) {
            ajaxUrl = BZWClassroom.ajaxurl;
        } else if (typeof BZWAssignments !== 'undefined' && BZWAssignments.ajaxurl) {
            ajaxUrl = BZWAssignments.ajaxurl;
        } else if (typeof ajaxurl !== 'undefined') {
            ajaxUrl = ajaxurl;
        } else {
            // Last resort fallback
            ajaxUrl = '/wp-admin/admin-ajax.php';
        }
                // Handle reject action
                $.ajax({
                    url: ajax_object.ajax_url || BZWAssignments.ajaxurl || BZWClassroom.ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'reject_assignment',
                        assignment_id: assignmentViewData.id
                    },
                    success: function(response) {
                        if (response.success) {
                            // Update the status in the UI
                            $container.attr('data-status', 'rejected');
                            $container.find('.assignment-status').text(i18n.rejected || 'Rejected');
                            Swal.fire({
                                title: i18n.success || 'Success',
                                text: i18n.assignmentRejected || 'Assignment has been rejected',
                                icon: 'success'
                            });
                        } else {
                            Swal.fire({
                                title: i18n.error || 'Error',
                                text: response.data.message || i18n.error,
                                icon: 'error'
                            });
                        }
                    },
                    error: function() {
                        Swal.fire({
                            title: i18n.error || 'Error',
                            text: i18n.error,
                            icon: 'error'
                        });
                    }
                });
            }
        });
    });
});
