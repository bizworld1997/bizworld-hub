jQuery(document).ready(function ($) {
    var school_id, classroom_id, classroom_name, classroom_slug, file;
    var current_fs, title, fieldset_notice, fieldset_footer;
    var seatCheckInProgress = false; // Flag to prevent duplicate seat checks

    // Initialize variables from template data
    function initializeFormData() {
        var studentDetails = $('fieldset#bulk_student_details');
        
        school_id = studentDetails.find('#student_groups_details').data('school_id');
        classroom_id = studentDetails.find('#student_groups_details').data('classroom_id');
        classroom_name = studentDetails.find('#student_groups_details').data('classroom_name');
        classroom_slug = studentDetails.find('#student_groups_details').data('classroom_slug');
    }

    // Initialize Select2 for classroom selection (school mode only)
    function initializeClassroomSelect() {
        if ($('#bulk_classroom_select').length > 0) {
            $('#bulk_classroom_select').select2({
                placeholder: 'Choose a classroom',
                allowClear: true
            });

            // Handle classroom selection
            $('#bulk_classroom_select').on('change', function() {
                var selectedOption = $(this).find('option:selected');
                if (selectedOption.val()) {
                    classroom_id = selectedOption.val();
                    classroom_name = selectedOption.data('classroom-name');
                    classroom_slug = selectedOption.data('classroom-slug');
                    
                    // Update the data attributes
                    $('#student_groups_details').attr('data-classroom_id', classroom_id);
                    $('#student_groups_details').attr('data-classroom_name', classroom_name);
                    $('#student_groups_details').attr('data-classroom_slug', classroom_slug);
                    
                    // Update display text
                    $('.selected_classroom_text').html('Ensure that the Excel file contains only students for the Classroom « <strong><span>' + classroom_name + '</span></strong> ».').show();
                    
                    // Update purchase form for school mode
                    updatePurchaseForm(classroom_id);
                    
                    // Check seat availability for selected classroom
                    checkBulkClassroomSeats(classroom_id);
                } else {
                    classroom_id = null;
                    classroom_name = null;
                    classroom_slug = null;
                    $('.selected_classroom_text').hide();
                    $('.purchase-more-seats-notice').hide();
                    $('#bulk-purchase-seats-container').hide();
                }
            });
        }
    }

    // Validate form inputs
    function validateFields() {
        // Check if classroom is selected (for school mode)
        if ($('#bulk_classroom_select').length > 0) {
            var selectedClassroomId = $('#bulk_classroom_select').val();
            if (!selectedClassroomId || selectedClassroomId === '') {
                $(document).trigger('bb_trigger_toast_message', ['', '<div>Please select a classroom</div>', 'error', null, true]);
                return false;
            }
            // Update classroom variables if they weren't set
            if (!classroom_id || classroom_id !== selectedClassroomId) {
                var selectedOption = $('#bulk_classroom_select').find('option:selected');
                classroom_id = selectedOption.val();
                classroom_name = selectedOption.data('classroom-name');
                classroom_slug = selectedOption.data('classroom-slug');
            }
        }

        // Check if file is selected
        if (!file) {
            $(document).trigger('bb_trigger_toast_message', ['', '<div>Please select a file to import</div>', 'error', null, true]);
            return false;
        }

        return true;
    }

    // File input handler with improved styling
    $('#excel_file').on('change', function () {
        file = this.files[0];
        var $container = $('.custom-file-upload');
        
        if (file) {            
            // Validate file type
            var allowedTypes = ['.xlsx', '.xls', '.csv'];
            var fileName = file.name.toLowerCase();
            var isValidType = allowedTypes.some(type => fileName.endsWith(type));
            
            if (!isValidType) {
                $(document).trigger('bb_trigger_toast_message', ['', '<div>Please select a valid Excel or CSV file</div>', 'error', null, true]);
                $(this).val('');
                file = null;
                $('.selected-file-display').remove();
                $container.removeClass('file-selected');
                return;
            }

            // Add file selected class to container
            $container.addClass('file-selected');
            
            // Update button text
            $('.file-upload-text').text('File Selected: ' + file.name);
            $('.file-upload-icon').text('✓');
            $('.file-upload-hint').text('(' + (file.size / 1024 / 1024).toFixed(2) + ' MB)');

            // Show file info with improved styling
            var fileSize = (file.size / 1024 / 1024).toFixed(2); // Convert to MB
            var fileIcon = fileName.endsWith('.csv') ? '📄' : '📊';
            
            // Remove any existing file display
            $('.selected-file-display').remove();
            
            // Create styled file display
            var fileDisplay = $('<div class="selected-file-display">' +
                '<div style="display: flex; align-items: center;">' +
                    '<span style="margin-right: 8px; font-size: 16px;">' + fileIcon + '</span>' +
                    '<div>' +
                        '<div style="font-weight: 500; color: #333;">' + file.name + '</div>' +
                        '<div style="font-size: 12px; color: #666;">' + fileSize + ' MB</div>' +
                    '</div>' +
                '</div>' +
                '<span class="remove-file" title="Remove file">×</span>' +
                '</div>');
            
            $('.file_upload_Container').append(fileDisplay);
            
            // Add remove file functionality
            fileDisplay.find('.remove-file').on('click', function() {
                $('#excel_file').val('');
                file = null;
                fileDisplay.remove();
                $container.removeClass('file-selected');
                $('.file-upload-text').text('Choose File');
                $('.file-upload-icon').text('📁');
                $('.file-upload-hint').text('(.xlsx, .xls, .csv)');
            });
            
            $(document).trigger('bb_trigger_toast_message', ['', '<div>File selected: ' + file.name + '</div>', 'success', null, true]);
        } else {
            $('.selected-file-display').remove();
            $container.removeClass('file-selected');
            $('.file-upload-text').text('Choose File');
            $('.file-upload-icon').text('📁');
            $('.file-upload-hint').text('(.xlsx, .xls, .csv)');
        }
    });

    // Submit button handler - simplified like create-student
    $(document).on('click', '#submit-students-file', function (e) {
        e.preventDefault();
        
        current_fs = $(this).closest('fieldset');
        var security = $(this).data('security');
        
        // Initialize form elements
        title = current_fs.find('.fieldset-body-component.fieldset-header-component h2');
        fieldset_notice = current_fs.find('.notice');
        fieldset_footer = current_fs.find('.fieldset-footer');
        
        // Initialize form data
        initializeFormData();
        //initializeClassroomSelect();
        
        // Validate form
        if (!validateFields()) {
            return false;
        }

        // Check seat availability before uploading file
        checkSeatAvailability(function(hasSeats) {
            if (!hasSeats) {
                showSeatError();
                return false;
            }
            
            // Continue with file upload if seats are available
            proceedWithUpload(security);
        });
    });

    // Function to check seat availability
    function checkSeatAvailability(callback) {        
        $.ajax({
            url: ajaxurl,
            data: {
                action: 'check_classroom_seats',
                security: $('#submit-students-file').data('security'),
                classroom_id: classroom_id
            },
            type: 'post',
            dataType: 'json',
            success: function(result) {                
                if (result.success && result.data && typeof result.data.available_seats !== 'undefined') {
                    callback(result.data.available_seats > 0);
                } else {
                    console.error('Invalid seat check response:', result);
                    callback(false);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX error checking seat availability:', {
                    xhr: xhr,
                    status: status,
                    error: error,
                    responseText: xhr.responseText
                });
                callback(false);
            }
        });
    }

    // Function to check seat availability for bulk creation
    function checkBulkClassroomSeats(classroomId) {
        // Prevent duplicate calls
        if (seatCheckInProgress) {
            return;
        }
        
        var security = $('#submit-students-file').data('security');
        
        seatCheckInProgress = true;
        
        $.ajax({
            url: ajaxurl,
            data: {
                action: 'check_classroom_seats',
                security: security,
                classroom_id: classroomId
            },
            type: 'post',
            dataType: 'json',
            success: function(result) {
                seatCheckInProgress = false; // Reset flag
                
                if (result.success) {
                    var data = result.data;
                    if (data.available_seats <= 0) {
                        // Show warning message about no seats
                        $(document).trigger('bb_trigger_toast_message', [
                            '',
                            '<div> This classroom has no available seats (' + data.current_students + '/' + data.total_seats + ' used). You will need to purchase more seats before importing students.</div>',
                            'warning',
                            null,
                            true
                        ]);
                        
                        // Show purchase notice and bulk purchase section
                        // $('.purchase-more-seats-notice').fadeIn();
                        $('#bulk-purchase-seats-container').fadeIn();
                    } else {
                        //$('.purchase-more-seats-notice').hide();
                        $('#bulk-purchase-seats-container').hide();
                        // Show available seats info
                        $(document).trigger('bb_trigger_toast_message', [
                            '',
                            '<div> ' + data.available_seats + ' seats available in this classroom (' + data.current_students + '/' + data.total_seats + ' used)</div>',
                            'success',
                            null,
                            true
                        ]);
                    }
                } else {
                    console.error('Bulk seat check failed:', result);
                    $(document).trigger('bb_trigger_toast_message', [
                        '',
                        '<div>️Could not check seat availability: ' + (result.data || 'Unknown error') + '</div>',
                        'warning',
                        null,
                        true
                    ]);
                }
            },
            error: function(xhr, status, error) {
                seatCheckInProgress = false; // Reset flag on error
                console.error('AJAX error checking bulk seat availability:', {
                    xhr: xhr,
                    status: status,
                    error: error,
                    responseText: xhr.responseText
                });
            }
        });
    }
    // Function to update purchase form with WooCommerce shortcode
    function updatePurchaseForm(classroomId) {
        var $dynamicForm = $('#dynamic-purchase-form');
        if ($dynamicForm.length && classroomId) {            
            // Show loading state
            $dynamicForm.html('<div style="text-align: center; padding: 20px;"><em>Loading purchase form...</em></div>');
            
            // Load the WooCommerce form via AJAX
            $.ajax({
                url: ajaxurl,
                data: {
                    action: 'get_purchase_shortcode',
                    classroom_id: classroomId,
                    security: $('#submit-students-file').data('security')
                },
                type: 'post',
                success: function(response) {
                    if (response.success) {
                        $dynamicForm.html(response.data);
                        
                        // Make all forms in the purchase section open in new tab
                        setTimeout(function() {
                            $dynamicForm.find('form').attr('target', '_blank');
                            // Also add event listener to ensure new tab opening
                            $dynamicForm.find('form').on('submit', function() {
                                $(this).attr('target', '_blank');
                            });
                        }, 100);
                    } else {
                        // Fallback to simple link if shortcode loading fails
                        var purchaseUrl = '/pricing/?classroom_id=' + classroomId;
                        $dynamicForm.html('<a href="' + purchaseUrl + '" class="button purchase-seats-btn" target="_blank" rel="noopener noreferrer"><span class="bb-icon-l bb-icon-plus"></span> Purchase More Seats</a>');
                    }
                },
                error: function() {
                    // Fallback to simple link if AJAX fails
                    var purchaseUrl = '/pricing/?classroom_id=' + classroomId;
                    $dynamicForm.html('<a href="' + purchaseUrl + '" class="button purchase-seats-btn" target="_blank" rel="noopener noreferrer"><span class="bb-icon-l bb-icon-plus"></span> Purchase More Seats</a>');
                }
            });
        }
    }

    // Function to update purchase form for error states (school mode)
    function updatePurchaseFormForError(classroomId) {
        var $errorForm = $('.dynamic-purchase-form-error');
        if ($errorForm.length && classroomId) {            
            // Show loading state
            $errorForm.html('<div style="text-align: center; padding: 10px;"><em>Loading purchase form...</em></div>');
            
            // Load the WooCommerce form via AJAX
            $.ajax({
                url: ajaxurl,
                data: {
                    action: 'get_purchase_shortcode',
                    classroom_id: classroomId,
                    security: $('#submit-students-file').data('security')
                },
                type: 'post',
                success: function(response) {
                    if (response.success) {
                        $errorForm.html(response.data);
                        
                        // Make all forms in the purchase section open in new tab
                        setTimeout(function() {
                            $errorForm.find('form').attr('target', '_blank');
                            $errorForm.find('a').attr('target', '_blank').attr('rel', 'noopener noreferrer');
                        }, 100);
                    } else {
                        // Fallback to simple link if shortcode loading fails
                        var purchaseUrl = '/pricing/?classroom_id=' + classroomId;
                        $errorForm.html('<a href="' + purchaseUrl + '" class="button purchase-seats-btn" target="_blank" rel="noopener noreferrer"><span class="bb-icon-l bb-icon-plus"></span> Purchase More Seats</a>');
                    }
                },
                error: function() {
                    // Fallback to simple link if AJAX fails
                    var purchaseUrl = '/pricing/?classroom_id=' + classroomId;
                    $errorForm.html('<a href="' + purchaseUrl + '" class="button purchase-seats-btn" target="_blank" rel="noopener noreferrer"><span class="bb-icon-l bb-icon-plus"></span> Purchase More Seats</a>');
                }
            });
        }
    }

    // Function to proceed with file upload
    function proceedWithUpload(security) {
        // Get form elements
        title = current_fs.find('.fieldset-body-component.fieldset-header-component h2');
        fieldset_notice = current_fs.find('.notice');
        fieldset_footer = current_fs.find('.fieldset-footer');

        // Show processing state - exactly like create-student
        title.removeClass('error success').addClass('processing').text('Creating Students...');
        fieldset_notice.html('<div class="processing-message">Please wait while we create your students...</div>')
                      .removeClass('error success').addClass('processing').fadeIn();
        
        // Hide form elements except notice
        current_fs.find('.fieldset-body-component').not('.fieldset-header-component').hide();
        fieldset_footer.hide();

        // Create FormData
        var formData = new FormData();
        formData.append('action', 'upload_import_file');
        formData.append('security', security);
        formData.append('school_id', school_id);
        formData.append('classroom_id', classroom_id);
        formData.append('classroom_slug', classroom_slug);
        formData.append('classroom_name', classroom_name);
        formData.append('selectedPasswordMode', 'text');
        formData.append('file', file);
        // AJAX submission
        $.ajax({
            url: ajaxurl,
            data: formData,
            type: 'post',
            contentType: false,
            processData: false,
            dataType: 'json',
            success: function (result) {
                if (result.success) {
                    // Check if seat information is provided and validate
                    if (result.data.seats && result.data.seats.available_seats !== undefined) {
                        var seats = result.data.seats;
                        var studentsToImport = seats.students_to_import;
                        var availableSeats = seats.available_seats;
                        
                        if (studentsToImport > availableSeats) {
                            // Show warning about insufficient seats
                            showSeatWarning(studentsToImport, availableSeats, seats);
                            return;
                        } else if (availableSeats > 0) {
                            // Show confirmation message
                            title.text('Import Confirmation');
                            fieldset_notice.html(`
                                <div class="processing-message">
                                    <p><strong>Ready to import ${studentsToImport} students</strong></p>
                                    <p>Available seats: ${availableSeats} (${seats.current_students}/${seats.total_seats} used)</p>
                                    <p>Proceeding with import...</p>
                                </div>
                            `).removeClass('error success').addClass('processing');
                            
                            // Continue with processing after a brief delay
                            setTimeout(function() {
                                processStudents(result.data.filePath, result.data.totalRows);
                            }, 1500);
                            return;
                        }
                    }
                    
                    // Fallback: Process the Excel file directly
                    processStudents(result.data.filePath, result.data.totalRows);
                } else {
                    showError(result.data || 'Error uploading file');
                }
            },
            error: function (xhr, status, error) {
                showError('Network error: ' + error);
            }
        });
    }

    // Process students function - with dynamic progress updates
    function processStudents(filePath, totalRows) {
        // Update initial message with total count
        title.text('Creating Students...');
        fieldset_notice.html('<div class="processing-message">Starting import of ' + totalRows + ' students...</div>')
                      .removeClass('error success').addClass('processing');
        
        processExcelBatch(2, 0, 0, filePath, totalRows);
        
        function processExcelBatch(startRow, processedRows, skippedRows, excelFile, totalRows) {
            $.ajax({
                url: ajaxurl,
                data: {
                    action: 'process_excel_rows',
                    security: $('#submit-students-file').data('security'),
                    classroom_id: classroom_id,
                    startRow: startRow,
                    school_id: school_id,
                    excelfile: excelFile,
                    processedRows: processedRows,
                    skippedRows: skippedRows,
                    selectedPasswordMode: 'text',
                },
                type: 'post',
                dataType: 'json',
                success: function (result) {
                    if (result.success) {
                        processedRows = result.data.processedRows || 0;
                        skippedRows = result.data.skippedRows || 0;
                        var nextStartRow = result.data.nextStartRow || 0;

                        // Update dynamic progress message
                        var progressMessage = '<div class="processing-message">';
                        progressMessage += '<p><strong>Processing students...</strong></p>';
                        progressMessage += '<p>✅ <strong>' + processedRows + '</strong> students created successfully</p>';
                        if (skippedRows > 0) {
                            progressMessage += '<p>⚠️ <strong>' + skippedRows + '</strong> students skipped due to errors</p>';
                        }
                        progressMessage += '<p>📊 Progress: <strong>' + Math.round(((processedRows + skippedRows) / totalRows) * 100) + '%</strong> complete</p>';
                        progressMessage += '<p><em>Please wait while we continue processing...</em></p>';
                        progressMessage += '</div>';
                        
                        fieldset_notice.html(progressMessage);

                        if (nextStartRow <= totalRows + 1) {
                            // Continue processing
                            processExcelBatch(nextStartRow, processedRows, skippedRows, excelFile, totalRows);
                        } else {
                            // Processing complete - show success like create-student
                            showSuccess(processedRows, skippedRows);
                        }
                    } else {
                        if (result.data && result.data.includes('No available seats')) {
                            showSeatError();
                        } else {
                            showError(result.data || 'Error processing students');
                        }
                    }
                },
                error: function() {
                    showError('Error processing students');
                }
            });
        }
    }

    // Show success message - exactly like create-student
    function showSuccess(processedRows, skippedRows) {
        title.removeClass('processing error').addClass('success').text('Students Created Successfully!');
        
        var message = '<div class="success-message">';
        if (skippedRows === 0) {
            message += '<p><strong>' + processedRows + '</strong> students have been imported successfully!</p>';
        } else {
            message += '<p><strong>' + processedRows + '</strong> students were imported successfully!</p>';
            message += '<p><strong>' + skippedRows + '</strong> students were skipped due to errors.</p>';
        }
        message += '<p>The students have been added to <strong>' + classroom_name + '</strong>.</p>';
        message += '<p><em>Reloading page to show updated student list...</em></p>';
        message += '</div>';
        
        fieldset_notice.html(message).removeClass('processing error').addClass('success');
        
        // Hide the close button after success
        current_fs.find('.close-btn').hide();
        
        // Reload after 2 seconds
        setTimeout(function() {
            window.location.reload();
        }, 2000);
    }

    // Show error message - exactly like create-student
    function showError(errorMessage) {
        // Ensure form elements are initialized
        if (!current_fs || !current_fs.length) {
            current_fs = $('#bulk_student_details');
        }
        if (!title || !title.length) {
            title = current_fs.find('.fieldset-body-component.fieldset-header-component h2');
        }
        if (!fieldset_notice || !fieldset_notice.length) {
            fieldset_notice = current_fs.find('.notice');
        }
        
        title.removeClass('processing').addClass('error').text('Error Importing Students');
        fieldset_notice.html('<div class="error-message"><p>' + errorMessage + '</p><p><em>Reloading page in 2 seconds...</em></p></div>')
                      .removeClass('processing success').addClass('error');
        
        // Hide the close button after error
        current_fs.find('.close-btn').hide();
        
        // Reload after 2 seconds
        setTimeout(function() {
            window.location.reload();
        }, 2000);
    }

    // Show seat availability error with purchase notice
    function showSeatError() {
        // Ensure form elements are initialized
        if (!current_fs || !current_fs.length) {
            current_fs = $('#bulk_student_details');
        }
        if (!title || !title.length) {
            title = current_fs.find('.fieldset-body-component.fieldset-header-component h2');
        }
        if (!fieldset_notice || !fieldset_notice.length) {
            fieldset_notice = current_fs.find('.notice');
        }
        
        title.removeClass('processing').addClass('error').text('Not Enough Seats Available');
        fieldset_notice.html(`
            <div class="error-message seat-error">
                <p><strong>Cannot import students: No available seats in this classroom.</strong></p>
                <p>To continue importing students, please purchase additional seats using the button below.</p>
            </div>
        `).removeClass('processing success').addClass('error');
        
        // Show purchase button inside the fieldset
        current_fs.find('.fieldset-purchase-more-seats-notice').fadeIn();
        
        // For school mode, update the purchase form with the selected classroom
        if (classroom_id && current_fs.find('.dynamic-purchase-form-error').length > 0) {
            updatePurchaseFormForError(classroom_id);
        }
        
        // Hide the close button after error
        current_fs.find('.close-btn').hide();
    }

    // Show seat warning when trying to import more students than available seats
    function showSeatWarning(studentsToImport, availableSeats, seatInfo) {
        // Ensure form elements are initialized
        if (!current_fs || !current_fs.length) {
            current_fs = $('#bulk_student_details');
        }
        if (!title || !title.length) {
            title = current_fs.find('.fieldset-body-component.fieldset-header-component h2');
        }
        if (!fieldset_notice || !fieldset_notice.length) {
            fieldset_notice = current_fs.find('.notice');
        }
        
        var shortfall = studentsToImport - availableSeats;
        
        title.removeClass('processing').addClass('error').text('Insufficient Seats');
        fieldset_notice.html(`
            <div class="error-message seat-error">
                <p><strong>Cannot import all students: Not enough seats available</strong></p>
                <p>Students to import: <strong>${studentsToImport}</strong></p>
                <p>Available seats: <strong>${availableSeats}</strong></p>
                <p>Seats needed: <strong>${shortfall} additional seats</strong></p>
                <p>Current usage: ${seatInfo.current_students}/${seatInfo.total_seats} seats used</p>
                <hr style="margin: 15px 0; border: 1px solid #ddd;">
                <p><em>Please purchase ${shortfall} or more additional seats to import all students, or reduce the number of students in your import file.</em></p>
            </div>
        `).removeClass('processing success').addClass('error');
        
        // Show purchase button inside the fieldset
        current_fs.find('.fieldset-purchase-more-seats-notice').fadeIn();
        
        // For school mode, update the purchase form with the selected classroom
        if (classroom_id && current_fs.find('.dynamic-purchase-form-error').length > 0) {
            updatePurchaseFormForError(classroom_id);
        }
        
        // Show the close button so user can close and try again
        current_fs.find('.close-btn').show();
    }

    // Two-step navigation handlers
    $(document).on('click', '#bulk-proceed-btn', function(e) {
        e.preventDefault();
        
        // Hide step 1 and show step 2
        $('#bulk_student_instructions').hide();
        $('#bulk_student_details').show();
    });

    $(document).on('click', '#bulk-back-btn', function(e) {
        e.preventDefault();
        
        // Hide step 2 and show step 1
        $('#bulk_student_details').hide();
        $('#bulk_student_instructions').show();
    });

    // Close button handler
    $(document).on('click', '#bulk-create-student .close-btn', function() {
        $('#bulk-create-student').hide();
        
        // Reset form to step 1
        $('#bulk_student_details').hide();
        $('#bulk_student_instructions').show();
        
        // Reset form
        $('#excel_file').val('');
        $('.selected-file-display').remove();
        if ($('#bulk_classroom_select').length > 0) {
            $('#bulk_classroom_select').val('').trigger('change');
        }
        $('.notice').hide().removeClass('success error processing');
        $('.purchase-more-seats-notice').hide();
        $('.fieldset-purchase-more-seats-notice').hide();
        $('#bulk-purchase-seats-container').hide();
        
        // Reset seat check flag
        seatCheckInProgress = false;
        
        // Show the create buttons again
        $('.create-student, .bulk-create-student').show();
    });

    // Initialize after all functions are defined
    initializeFormData();
    initializeClassroomSelect();
    
    // Make initialization function available globally
    window.initializeBulkForm = function() {
        initializeFormData();
        initializeClassroomSelect();
        
        // Only check seat availability when:
        // 1. The bulk form is actually visible (opened by user)
        // 2. We have a classroom_id (classroom mode)
        // 3. There's no classroom select dropdown (not school mode)
        // 4. No seat check is already in progress
        if ($('#bulk-create-student').is(':visible') && 
            classroom_id && 
            !$('#bulk_classroom_select').length && 
            !seatCheckInProgress) {
            updatePurchaseForm(classroom_id);
            // Add a small delay to ensure the form is fully rendered
            setTimeout(function() {
                checkBulkClassroomSeats(classroom_id);
            }, 200);
        }
    };
});
