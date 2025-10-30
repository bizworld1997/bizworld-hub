jQuery(document).ready(function ($) {
    //student Details
    var selectedPasswordValue = '';
    var school_id, school_name, classroom_id, classroom_name, studentFirstName, studentLastName, studentPassword;
    var classroom_selection_confirmed = false;
    var seatCheckInProgress = false; // Flag to prevent duplicate seat checks


    // Function to handle tab switching
    function switchTab(activeButton, showDiv) {
        
        // Remove active-tab class from all buttons
        $('.manage-students button').removeClass('active-tab');
        activeButton.addClass('active-tab');
        
        // Hide all tab content first
        //$('#create-student, #bulk-create-student, #all-students').hide();
        
        
        // If opening bulk create form, reset to step 1
        if (showDiv.attr('id') === 'bulk-create-student') {
            
            $('#bulk_student_details').hide();
            $('#bulk_student_instructions').show();
        }
        
        // Show the target div
        showDiv.show().fadeIn();
    }

    function closeTab(Button, hideDiv) {
        
        Button.removeClass('active-tab');
        hideDiv.hide();
        $('#multistepsform-student')[0].reset();
        $('#password_strength').empty();
        resetForm();
        
        // Show the create buttons again
        $('.create-student, .bulk-create-student').show();
        
    }

    $('.manage-students button.all-students').addClass('active-tab');
    
    // Ensure form containers are initially hidden
    $('#create-student, #bulk-create-student').hide();

    // Click event for all-students button
    $('.all-students').click(function () {
        
        // Hide all form containers
        $('#create-student, #bulk-create-student').hide();
        // Remove active class from all buttons and add to this one
        $('.manage-students button').removeClass('active-tab');
        $(this).addClass('active-tab');
        // Show all students content
        $('#all-students').show();
        
    });

    // Click event for create-student button (using event delegation)
    $(document).on('click', '.create-student', function () {
        switchTab($(this), $('#create-student'));
    });

    // Click event for bulk-create-student button (using event delegation)
    $(document).on('click', '.bulk-create-student', function () {
        switchTab($(this), $('#bulk-create-student'));
        
        // Ensure we start from step 1 when opening the bulk form
        setTimeout(function() {
            
            $('#bulk_student_details').hide();
            $('#bulk_student_instructions').show();
            
            // Also trigger bulk form initialization
            if (window.initializeBulkForm) {
                window.initializeBulkForm();
            }
        }, 100);
    });

    // Click event for close button (using event delegation)
    $(document).on('click', '.close-btn', function () {
        
        
        // Reset bulk form to step 1 before closing
        $('#bulk_student_details').hide();
        $('#bulk_student_instructions').show();
        
        closeTab($('.create-student'), $('#create-student'));
        closeTab($('.bulk-create-student'), $('#bulk-create-student'));
        // Activate all-students tab
        $('.manage-students button').removeClass('active-tab');
        $('.manage-students button.all-students').addClass('active-tab');
        $('#all-students').show();
    });

    // Initialize Select2 for classroom dropdown
    $("#classroom_select").select2({
        placeholder: 'Choose a classroom',
        allowClear: true
    });
    $('#classroom_select').one('select2:open', function (e) {
        $('input.select2-search__field').prop('placeholder', 'Choose a classroom');
    });

    // Classroom selection handler
    $('#classroom_select').on('change', function() {
        var selectedClassroomId = $(this).val();
        var selectedClassroomName = $(this).find('option:selected').data('classroom-name');
        
        if (selectedClassroomId) {
            
            
            
            // Update the data attributes for consistency
            $('#student_groups_details').data('classroom_id', selectedClassroomId);
            $('#student_groups_details').data('classroom_name', selectedClassroomName);
            
            // Only check seat availability if this is a manual selection (not pre-selected classroom)
            // In classroom mode, the classroom is pre-selected and we don't want to check seats on page load
            if ($('#classroom_select').length > 0 && $('#classroom_select option').length > 1) {
                // This is school mode with multiple classroom options
                checkClassroomSeats(selectedClassroomId, selectedClassroomName);
            }
        } else {
            // Reset when no classroom selected
            $('.classroom-purchase-notice').hide();
            // Don't hide the create buttons in school context - they should always be visible
            
        }
    });

    // Function to check seat availability for single student creation
    function checkClassroomSeats(classroomId, classroomName) {
        // Prevent duplicate calls
        if (seatCheckInProgress) {
            
            return;
        }
        
        
        var security = $('#submit-create-student').data('security');
        
        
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
                        // In school context, keep buttons visible but show warning in form
                        // Don't hide the create buttons - let users try to create and handle the error later
                        
                        showClassroomPurchaseNotice(classroomId, classroomName, data);
                        
                        // Show warning message about no seats
                        $(document).trigger('bb_trigger_toast_message', [
                            '',
                            '<div>This classroom has no available seats (' + data.current_students + '/' + data.total_seats + ' used)</div>',
                            'warning',
                            null,
                            true
                        ]);
                    } else {
                        // Hide purchase notice for classrooms with seats
                        $('.classroom-purchase-notice').hide();
                        
                        // Show success message
                        $(document).trigger('bb_trigger_toast_message', [
                            '',
                            '<div>' + data.available_seats + ' seats available (' + data.current_students + '/' + data.total_seats + ' used)</div>',
                            'success',
                            null,
                            true
                        ]);
                    }
                } else {
                    console.error('Seat check failed:', result);
                    $(document).trigger('bb_trigger_toast_message', [
                        '',
                        '<div>Could not check seat availability: ' + (result.data || 'Unknown error') + '</div>',
                        'warning',
                        null,
                        true
                    ]);
                }
            },
            error: function(xhr, status, error) {
                seatCheckInProgress = false; // Reset flag on error
                console.error('AJAX error checking seat availability:', {
                    xhr: xhr,
                    status: status,
                    error: error,
                    responseText: xhr.responseText
                });
                
                $(document).trigger('bb_trigger_toast_message', [
                    '',
                    '<div>⚠️ Network error checking seat availability</div>',
                    'warning',
                    null,
                    true
                ]);
            }
        });
    }

    function validateFields(fieldset) {
        var isValid = true;
        fieldset.find('input, select').each(function () {
            if (!this.checkValidity()) {
                isValid = false;
                $(this).addClass('invalid');
                $(this)[0].reportValidity(); // Triggers the browser's built-in validation popup
            } else {
                $(this).removeClass('invalid');
            }
        });
        return isValid;
    }

    // Auto-generate password when name fields change
    $('#student_firstname, #student_lastname').on('input change', function () {
        generatePasswordFromName();
    });

    // Password input validation (keep existing validation)
    $('#student_password').on('input change', function () {
        var password = $(this).val();
        validatePasswordStrength(password);
    });

    function generatePasswordFromName() {
        var firstName = $('#student_firstname').val().trim();
        var lastName = $('#student_lastname').val().trim();
        
        if (firstName && lastName) {
            // Generate password: first letter of first name + full last name (lowercase)
            // Remove any non-alphabetic characters and convert to lowercase
            var cleanFirstName = firstName.replace(/[^a-zA-Z]/g, '');
            var cleanLastName = lastName.replace(/[^a-zA-Z]/g, '');
            
            if (cleanFirstName && cleanLastName) {
                var password = cleanFirstName.charAt(0).toLowerCase() + cleanLastName.toLowerCase();
                
                $('#student_password').val(password);
                selectedPasswordValue = password;
                validatePasswordStrength(password);
            }
        } else {
            // Clear password if names are not complete
            $('#student_password').val('');
            selectedPasswordValue = '';
            $('#password_strength').text('');
        }
    }

    function validatePasswordStrength(password) {
        var $passwordStrength = $('#password_strength');
        var isValidFormat = validatePasswordFormat(password);
        var $submitButton = $('#submit-create-student');
        
        if (isValidFormat && password.length >= 3) {
            $passwordStrength.text(MST_data.strong_student_password || 'Password is valid').css('color', 'green');
            $submitButton.removeClass('disabled');
        } else if (!isValidFormat) {
            $submitButton.addClass('disabled');
            $passwordStrength.text(MST_data.weak_student_password || 'Invalid password format').css('color', 'red');
        } else {
            $submitButton.addClass('disabled');
            $passwordStrength.text(MST_data.weak_student_password || 'Password too short').css('color', 'red');
        }
    }

    function validatePasswordFormat(password) {
        // New format: one letter followed by letters (first letter of first name + last name)
        var regex = /^[a-zA-Z][a-zA-Z]+$/;
        return regex.test(password) && password.length >= 3;
    }

    function resetForm() {
        $('form#multistepsform-student').trigger("reset");
        selectedPasswordValue = '';
        classroom_selection_confirmed = false;
        
        // Reset form variables
        school_id = '';
        school_name = '';
        classroom_id = '';
        classroom_name = '';
        studentFirstName = '';
        studentLastName = '';
        studentPassword = '';
        
        // Destroy and re-initialize Select2 for classroom dropdown
        $('#classroom_select').select2('destroy');
        $('#classroom_select').val('').trigger('change');
        
        // Re-initialize Select2 with proper placeholders
        $('#classroom_select').select2({
            placeholder: 'Choose a classroom',
            allowClear: true
        });
        $('#classroom_select').one('select2:open', function (e) {
            $('input.select2-search__field').prop('placeholder', 'Choose a classroom');
        });
        
        // Reset password field
        $('#student_password').val('').attr('placeholder', 'Auto-generated from name');
        $('#password_strength').text('');
        
        // Reset seat check flag
        seatCheckInProgress = false;
    }

    // Function to show classroom purchase notice
    function showClassroomPurchaseNotice(classroomId, classroomName, seatData) {
        var notice = $('.classroom-purchase-notice');
        var message = notice.find('.no-seats-message span:last-child');
        
        // Update message with classroom info
        message.text('No seats available in ' + classroomName + ' (' + seatData.current_students + '/' + seatData.total_seats + ' used)');
        
        // Load purchase button
        loadPurchaseButton(classroomId);
        
        // Show notice
        notice.show();
    }

    // Function to load purchase button
    function loadPurchaseButton(classroomId) {
        var purchaseBtn = $('.classroom-purchase-btn');
        purchaseBtn.html('<div style="padding: 10px; text-align: center; color: #666;">Loading purchase button...</div>');
        
        $.ajax({
            url: ajaxurl,
            data: {
                action: 'get_purchase_shortcode',
                classroom_id: classroomId,
                security: $('#submit-create-student').data('security')
            },
            type: 'post',
            success: function(response) {
                if (response.success) {
                    purchaseBtn.html(response.data);
                } else {
                    purchaseBtn.html('<div style="padding: 10px; text-align: center; color: #d63384;">Error loading purchase button</div>');
                }
            },
            error: function() {
                purchaseBtn.html('<div style="padding: 10px; text-align: center; color: #d63384;">Error loading purchase button</div>');
            }
        });
    }

    $("#submit-create-student").click(function (e) {
        var current_fs = $(this).closest('fieldset');
        var security = $(this).data('security');

        // Validate the form
        if (!validateFields(current_fs)) {
            return false;
        }

        // Get form data
        var studentDetails = $('fieldset#student_details');
        school_id = $(studentDetails).find('#student_groups_details').data('school_id');
        school_name = $(studentDetails).find('#student_groups_details').data('school_name');
        
        // Check if classroom selection dropdown exists (for schools)
        var classroomSelect = $(studentDetails).find('#classroom_select');
        if (classroomSelect.length > 0 && classroomSelect.val()) {
            // Get classroom info from selected option
            classroom_id = classroomSelect.val();
            classroom_name = classroomSelect.find('option:selected').data('classroom-name');
        } else {
            // Fallback to data attributes (for individual classrooms)
            classroom_id = $(studentDetails).find('#student_groups_details').data('classroom_id');
            classroom_name = $(studentDetails).find('#student_groups_details').data('classroom_name');
        }
        
        studentFirstName = $(studentDetails).find('#student_firstname').val();
        studentLastName = $(studentDetails).find('#student_lastname').val();
        selectedPasswordValue = $('#student_password').val();

        
        
        
        
        
        
        

        if (current_fs.attr('id') === 'student_details') {
            e.preventDefault();

            // Check for student first name
            if (!studentFirstName) {
                $(document).trigger(
                    'bb_trigger_toast_message',
                    [
                        '',
                        '<div>' + MST_data.missing_student_first_name + '</div>',
                        'error',
                        null,
                        true,
                    ]
                );
                return; // Stop further execution if studentFirstName is missing
            }

            // Check for student last name
            if (!studentLastName) {
                $(document).trigger(
                    'bb_trigger_toast_message',
                    [
                        '',
                        '<div>' + MST_data.missing_student_last_name + '</div>',
                        'error',
                        null,
                        true,
                    ]
                );
                return; // Stop further execution if studentLastName is missing
            }

            // Check for classroom selection (for schools)
            if (!classroom_id) {
                $(document).trigger(
                    'bb_trigger_toast_message',
                    [
                        '',
                        '<div>Please select a classroom</div>',
                        'error',
                        null,
                        true,
                    ]
                );
                return; // Stop further execution if classroom is not selected
            }

            // Check for student password
            if (!selectedPasswordValue) {
                $(document).trigger(
                    'bb_trigger_toast_message',
                    [
                        '',
                        '<div>' + MST_data.missing_student_password + '</div>',
                        'error',
                        null,
                        true,
                    ]
                );
                return; // Stop further execution if password is missing
            }

            // if everything is fine, we can start creating our student

            NProgress.start();
            NProgress.set(0.4);

            var interval = setInterval(function () {
                NProgress.inc();
            }, 1000);
            clearInterval(interval);

            title = current_fs.find('.fieldset-header .fs-title');
            subtitle = current_fs.find('.fieldset-header .fs-subtitle');
            fieldset_body = current_fs.find('.fieldset-body');
            fieldset_footer = current_fs.find('.fieldset-footer');
            fieldset_notice = fieldset_body.find('.notice')

            // Hide form content and show processing message
            current_fs.find('.fieldset-body-component').hide();
            $('.no-classrooms-list').hide();
            fieldset_footer.find('#submit-create-student').hide();
            fieldset_footer.find('input.previous').hide();
            current_fs.find('.classrooms-notice').hide();
            current_fs.find('#confirm-classroom-selection').hide();
            
            // Show simple processing message like create-educator
            title.text('Creating Student...');
            fieldset_notice.html('<div class="processing-message">Please wait while we create the student account...</div>')
                          .removeClass('error success').addClass('processing').fadeIn();

            $.ajax({
                url: ajaxurl,
                data: {
                    action: 'create_student',
                    security: security,
                    payload: 'create_student_payload',
                    school_id: school_id,
                    school_name: school_name,
                    classroom_id: classroom_id,
                    classroom_name: classroom_name,
                    studentFirstName: studentFirstName,
                    studentLastName: studentLastName,
                    selectedPasswordMode: 'text',
                    selectedPasswordValue: selectedPasswordValue,
                },
                type: 'post',
                dataType: 'json',
                success: function (result, textstatus) {
                    if (result) {
                        // Created
                        NProgress.done();

                        if (result.success === false) {
                            // Check if it's a seat availability issue
                            if (result.data && (result.data.includes('No available seats') || result.data.includes('Cannot create student: No available seats'))) {
                                // Show specific seat shortage error
                                title.removeClass('processing').addClass('error').text('Not Enough Seats Available');
                                fieldset_notice.html(`
                                    <div class="error-message seat-error">
                                        <p><strong>Cannot create student: No available seats in this classroom.</strong></p>
                                        <p>To continue creating students, please purchase additional seats using the button below.</p>
                                    </div>
                                `).removeClass('processing success').addClass('error');
                                
                                // Show purchase notice immediately
                                $('.purchase-more-seats-notice').fadeIn();
                            } else {
                                // Show generic error message
                                title.removeClass('processing').addClass('error').text('Error Creating Student');
                                fieldset_notice.html(`
                                    <div class="error-message">
                                        <p>${result.data || 'An error occurred while creating the student.'}</p>
                                    </div>
                                `).removeClass('processing success').addClass('error');
                            }

                            // Replace footer with "Try Again" button
                            fieldset_footer.html(`
                                <button class="button" id="try-again-student-btn" type="button">
                                    Try Again
                                </button>
                            `);

                            // Handle try again - reset form and go back to first fieldset
                            $('#try-again-student-btn').click(function() {
                                // Reset all form variables
                                selectedPasswordValue = '';
                                classroom_selection_confirmed = false;
                                studentFirstName = '';
                                studentLastName = '';
                                
                                // Reset the form
                                $('#multistepsform-student')[0].reset();
                                $('#password_strength').empty();
                                
                                // Destroy and re-initialize Select2 for classroom dropdown
                                $('#classroom_select').select2('destroy');
                                $('#classroom_select').val('').trigger('change');
                                
                                // Re-initialize Select2 with proper placeholders
                                $('#classroom_select').select2({
                                    placeholder: 'Choose a classroom',
                                    allowClear: true
                                });
                                $('#classroom_select').one('select2:open', function (e) {
                                    $('input.select2-search__field').prop('placeholder', 'Choose a classroom');
                                });
                                
                                // Reset password field
                                $('#student_password').val('').attr('placeholder', '*****************');
                                
                                // Reset notices and messages
                                fieldset_notice.hide().removeClass('success error processing');
                                title.removeClass('error processing').text($('#student_groups_details h2').text() || 'Student Details');
                                
                                // Show form content again
                                current_fs.find('.fieldset-body-component').show();
                                $('.purchase-more-seats-notice').hide();
                                
                                // Restore original footer for single student creation
                                fieldset_footer.html(`
                                    <button class="button" data-security="${security}" id="submit-create-student" type="button">Create student</button>
                                    <button class="button" style="display: none;" id="create-new-student" type="button">Create New student</button>
                                `);
                                
                                // Reset form after error
                                resetForm();
                            });
                        } else {
                            // Handle success : student Created - like create-educator
                            var student_name = result.student_name;

                            // Show success message
                            title.removeClass('processing error').addClass('success').text('Student Created Successfully!');
                            fieldset_notice.html(`
                                <div class="success-message">
                                    <p><strong>${student_name || (studentFirstName + ' ' + studentLastName)}</strong> has been created successfully.</p>
                                    <p>The student has been added to <strong>${classroom_name}</strong>.</p>
                                </div>
                            `).removeClass('processing error').addClass('success');

                            // Show success message briefly, then reload page
                            title.removeClass('processing error').addClass('success').text('Student Created Successfully!');
                            fieldset_notice.html(`
                                <div class="success-message">
                                    <p><strong>${student_name || (studentFirstName + ' ' + studentLastName)}</strong> has been created successfully!</p>
                                    <p>The student has been added to <strong>${classroom_name}</strong>.</p>
                                    <p><em>Reloading page to show updated student list...</em></p>
                                </div>
                            `).removeClass('processing error').addClass('success');

                            // Hide the footer buttons
                            fieldset_footer.hide();

                            // Reload the page after a short delay to show the success message
                            setTimeout(function() {
                            window.location.reload();
                        }, 1000); // 1.5 second delay to show success message
                        }
                    }
                },
                error: function (result) {
                    
                    

                    if (result.data == 'Cannot create student: No available seats.') {
                        $('.purchase-more-seats-notice').fadeIn();                                          
                    }

                    NProgress.done();

                    // Show error message like create-educator
                    title.removeClass('processing').addClass('error').text('Error Creating Student');
                    fieldset_notice.html(`
                        <div class="error-message">
                            <p>${result.responseText || 'An error occurred while creating the student.'}</p>
                        </div>
                    `).removeClass('processing success').addClass('error').fadeIn();

                    // Replace footer with "Try Again" button
                    fieldset_footer.html(`
                        <button class="button" id="try-again-student-error-btn" type="button">
                            Try Again
                        </button>
                    `);

                    // Handle try again - reset form and go back to first fieldset
                    $('#try-again-student-error-btn').click(function() {
                        // Reset all form variables
                        selectedPasswordValue = '';
                        classroom_selection_confirmed = false;
                        studentFirstName = '';
                        studentLastName = '';
                        
                        // Reset the form
                        $('#multistepsform-student')[0].reset();
                        $('#password_strength').empty();
                        
                        // Destroy and re-initialize Select2 for classroom dropdown
                        $('#classroom_select').select2('destroy');
                        $('#classroom_select').val('').trigger('change');
                        
                        // Re-initialize Select2 with proper placeholders
                        $('#classroom_select').select2({
                            placeholder: 'Choose a classroom',
                            allowClear: true
                        });
                        $('#classroom_select').one('select2:open', function (e) {
                            $('input.select2-search__field').prop('placeholder', 'Choose a classroom');
                        });
                        
                        // Reset password field
                        $('#student_password').val('').attr('placeholder', '*****************');
                        
                        // Reset notices and messages
                        fieldset_notice.hide().removeClass('success error processing');
                        title.removeClass('error processing').text($('#student_groups_details h2').text() || 'Student Details');
                        
                        // Show form content again
                        current_fs.find('.fieldset-body-component').show();
                        $('.purchase-more-seats-notice').hide();
                        
                        // Restore original footer for single student creation
                        fieldset_footer.html(`
                            <button class="button" data-security="${security}" id="submit-create-student" type="button">Create student</button>
                            <button class="button" style="display: none;" id="create-new-student" type="button">Create New student</button>
                        `);
                        
                        // Reset form after error
                        resetForm();
                    });
                },
            });

        }
    });
});

