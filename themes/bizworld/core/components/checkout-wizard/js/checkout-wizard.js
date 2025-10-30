/**
 * Checkout Wizard JavaScript
 * 
 * Handles multi-step form wizard functionality
 */

(function($) {
    'use strict';
    
    // Store form data between steps
    let formData = {
        // Step 1: User Info
        first_name: '',
        last_name: '',
        email: '',
        password: '',
        
        // Step 2: Access Type
        access_type: 'school_access',
        school_name: '',
        school_id: '', // Added for school selection
        
        // Step 3: Classroom Setup
        classrooms: []
    };
    
    // Current step tracker
    let currentStep = 1;
    let totalSteps = 3;
    
    $(document).ready(function() {
        // Initialize current step based on user login status
        const initialStep = $('#bzw-checkout-wizard').data('initial-step');
        if (initialStep) {
            currentStep = initialStep;
        }
        
        // Update existing classrooms to add remove buttons, except for the first classroom
        $('.bzw-classroom-item').each(function(index) {
            const $classroom = $(this);
            const $formGroup = $classroom.find('.bzw-form-group');
            const $label = $formGroup.find('label').first();
            // Create a header div to contain the label and (optionally) remove button
            const $header = $('<div class="bzw-classroom-header"></div>');
            $header.append($label.clone());
            $label.remove();
            if (index > 0) {
                // Add remove button for classrooms except the first
                const $removeBtn = $('<button type="button" class="bzw-remove-classroom" title="Remove this classroom">×</button>');
                $header.append($removeBtn);
                // Add click handler for the remove button
                $removeBtn.on('click', function() {
                    removeClassroom($classroom);
                });
            }
            // Insert the header at the beginning of the form group
            $formGroup.prepend($header);
        });
        
        // Add dynamic CSS for the remove button
        $('head').append(`
            <style>
                .bzw-classroom-header {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    margin-bottom: 5px;
                }
                
                .bzw-remove-classroom {
                    background-color: #e74c3c;
                    color: white;
                    border: none;
                    border-radius: 50%;
                    width: 24px;
                    height: 24px;
                    font-size: 18px;
                    line-height: 1;
                    cursor: pointer;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    padding: 0;
                    position: absolute;
                    bottom: 10%;
                    right: 5%;
                }
                
                .bzw-remove-classroom:hover {
                    background-color: #c0392b;
                }
            </style>
        `);
        
        // Handle "Next" button clicks
        $('.bzw-next-step').on('click', function() {
            if (validateCurrentStep()) {
                saveCurrentStepData();
                goToNextStep();
            }
        });
        
        // Handle "Previous" button clicks
        $('.bzw-prev-step').on('click', function() {
            goToPreviousStep();
        });
        
        // Handle access type selection
        $('input[name="access_type"]').on('change', function() {
            toggleSchoolNameField();
        });
        
        // Email existence check with debounce
        let emailTimer;
        $('#bzw-email').on('input', function() {
            clearTimeout(emailTimer);
            let email = $(this).val() ? $(this).val().trim() : '';
            
            // Only check if email is valid
            if (email.length > 5 && email.indexOf('@') !== -1) {
                emailTimer = setTimeout(function() {
                    checkIfEmailExists(email);
                }, 500);
            }
        });
        
        // Initialize school name field visibility
        toggleSchoolNameField();
        
        // Handle "Add Classroom" button click
        $('#bzw-add-classroom').on('click', function() {
            addClassroomField();
            updateTotalPrice();
        });
        
        // Handle student count change
        $('.bzw-students-count').on('change', function() {
            updateTotalPrice();
        });
        
        // Handle supply pack checkbox changes
        $(document).on('change', '.bzw-supply-checkbox', function() {
            const $checkbox = $(this);
            const $hiddenInput = $checkbox.closest('.bzw-classroom-item').find('.bzw-supply-pack-input');
            
            // Update the hidden input value based on checkbox state
            $hiddenInput.val($checkbox.prop('checked') ? '1' : '0');
            
            // Update total price
            updateTotalPrice();
        });
        
        // Handle supply books checkbox changes
        $(document).on('change', '.bzw-supply-books-checkbox', function() {
            const $checkbox = $(this);
            const $hiddenInput = $checkbox.closest('.bzw-classroom-item').find('.bzw-supply-books-input');
            
            // Update the hidden input value based on checkbox state
            $hiddenInput.val($checkbox.prop('checked') ? '1' : '0');
            
            // Update total price
            updateTotalPrice();
        });
        
        // Add real-time validation for existing student count fields
        $('.bzw-students-count').on('input', function() {
            const $input = $(this);
            const studentCount = parseInt($input.val());
            
            // Clear existing error
            $input.removeClass('error-field');
            $input.next('.bzw-error-message').hide();
            
            // Validate if the field is not empty
            if ($input.val().trim() !== '' && studentCount < 36) {
                // Show error message
                let $errorMsg = $input.next('.bzw-error-message');
                if (!$errorMsg.length) {
                    $errorMsg = $('<div class="bzw-error-message">Each classroom must have at least 36 students.</div>');
                    $input.after($errorMsg);
                } else {
                    $errorMsg.text('Each classroom must have at least 36 students.');
                }
                
                $errorMsg.show();
                $input.addClass('error-field');
            }
        });
        
        // Handle form submission
        $('#bzw-submit-form').on('click', function() {
            if (validateCurrentStep()) {
                saveCurrentStepData();
                // Send AJAX request to calculate pricing and get user data
                const $wizardContainer = $('.bzw-checkout-wizard');
                $wizardContainer.addClass('bzw-loading');

                // Prepare data for AJAX
                const programId = $('.bzw-checkout-wizard').data('program');
                formData.program_id = programId;
                const ajaxData = {
                    action: 'bzw_calculate_pricing_and_user',
                    nonce: bzw_checkout_wizard.nonce,
                    form_data: formData
                };

                $.ajax({
                    url: bzw_checkout_wizard.ajax_url,
                    type: 'POST',
                    data: ajaxData,
                    dataType: 'json',
                    success: function(response) {
                        $wizardContainer.removeClass('bzw-loading');
                        if (response.success) {
                            // Debug the response
                            console.log('AJAX Response:', response);
                            
                            formData.first_name = response.data.user.first_name || '';
                            formData.last_name = response.data.user.last_name || '';
                            formData.email = response.data.user.email || '';
                            formData.access_type = response.data.user.access_type || '';
                            formData.calculated_price = response.data.price || '';
                            
                            // Debug formData after assignment
                            console.log('FormData after AJAX:', formData);
                            
                            showOrderReview();
                        } else {
                            // Show error
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    title: 'Error',
                                    text: response.data.message || 'Could not calculate price.',
                                    icon: 'error',
                                    confirmButtonText: 'OK'
                                });
                            } else {
                                alert(response.data.message || 'Could not calculate price.');
                            }
                        }
                    },
                    error: function(xhr, status, error) {
                        $wizardContainer.removeClass('bzw-loading');
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                title: 'Connection Error',
                                text: 'Could not connect to server.',
                                icon: 'error',
                                confirmButtonText: 'OK'
                            });
                        } else {
                            alert('Could not connect to server.');
                        }
                    }
                });
            }
        });
    });
    
    /**
     * Validate the current step's form fields
     * 
     * @return {boolean} Whether the current step is valid
     */
function validateCurrentStep() {
    let isValid = true;
    
    // Check if user is logged in and we're on step 2
    const isLoggedIn = $('#bzw-checkout-wizard').data('initial-step') === 2;
    
    // If user is logged in and trying to validate steps 1 or 3, just return true
    if (isLoggedIn && (currentStep === 1 || currentStep === 3)) {
        return true;
    }
    
    // Remove any existing error messages
    $('.bzw-error-message').hide();
    
    // Get all required fields in current step
    const $currentStep = $(`.bzw-form-step[data-step="${currentStep}"]`);
    const $requiredFields = $currentStep.find('[required]');
    
    // Check each required field
    $requiredFields.each(function() {
        const $field = $(this);
        
        // Special handling for school selector
        if ($field.attr('id') === 'bzw-school-selector' && !$field.val()) {
            isValid = false;
            let $errorMsg = $field.next('.bzw-error-message');
            if (!$errorMsg.length) {
                $errorMsg = $('<div class="bzw-error-message">Please select a school for these classrooms.</div>');
                $field.after($errorMsg);
            }
            $errorMsg.show();
            return;
        }
        
        if (!$field.val() || !$field.val().trim()) {
            isValid = false;
            
            // Show error message
            let $errorMsg = $field.next('.bzw-error-message');
            if (!$errorMsg.length) {
                $errorMsg = $('<div class="bzw-error-message">This field is required.</div>');
                $field.after($errorMsg);
            }
            
            $errorMsg.show();
        }
    });
    
    // Special validation for step 2 (classroom setup) - was step 3
    if (currentStep === 2) {
        // Check each classroom's student count
        $('.bzw-classroom-item').each(function(index) {
            const $classroom = $(this);
            const $studentsInput = $classroom.find('.bzw-students-count');
            const studentCount = parseInt($studentsInput.val());
            
            if (studentCount < 36) {
                isValid = false;
                
                // Show error message
                let $errorMsg = $studentsInput.next('.bzw-error-message');
                if (!$errorMsg.length) {
                    $errorMsg = $('<div class="bzw-error-message">Each classroom must have at least 36 students.</div>');
                    $studentsInput.after($errorMsg);
                } else {
                    $errorMsg.text('Each classroom must have at least 36 students.');
                }
                
                $errorMsg.show();
                $studentsInput.addClass('error-field');
                setTimeout(() => $studentsInput.removeClass('error-field'), 3000);
            }
        });
    }
    
    // Specific validation for email field - now in step 3
    if (currentStep === 3) {
        const $emailField = $('#bzw-email');
        if ($emailField.length === 0) return isValid;
        
        const emailValue = $emailField.val() ? $emailField.val().trim() : '';
        
        if (emailValue && !isValidEmail(emailValue)) {
            isValid = false;
            
            // Show error message
            let $errorMsg = $emailField.next('.bzw-error-message');
            if (!$errorMsg.length) {
                $errorMsg = $('<div class="bzw-error-message">Please enter a valid email address.</div>');
                $emailField.after($errorMsg);
            } else {
                $errorMsg.text('Please enter a valid email address.');
            }
            
            $errorMsg.show();
        }
    }
    
    return isValid;
}
    
    /**
     * Save the data from the current step
     */
function saveCurrentStepData() {
    // Check if user is logged in and we're on step 2 (classroom setup)
    const isLoggedIn = $('#bzw-checkout-wizard').data('initial-step') === 2;
    
    // For logged-in users, we need to initialize the data properly
    if (isLoggedIn && currentStep === 2) {
        // Save school selector if present (for users with multiple schools)
        if ($('#bzw-school-selector').length > 0) {
            formData.school_id = $('#bzw-school-selector').val() || '';
        }
        
        // For logged-in users, we don't have steps 1 and 3 visible, 
        // but we still need to initialize the data structure
        // The PHP backend will handle getting the actual user data
        // formData.first_name = '';
        // formData.last_name = '';
        // formData.email = '';
        // formData.password = '';
        
        // For logged-in users, access_type and school_name will be determined by the backend
        // based on their existing user meta and schools
        // formData.access_type = '';
        // formData.school_name = '';
    } else {
        // For non-logged-in users, collect data from the visible steps
        switch (currentStep) {
            case 1: // Access Type (was step 2)
                formData.access_type = $('input[name="access_type"]:checked').val() || '';
                formData.school_name = $('#bzw-school-name').val() || '';
                break;
            
            case 3: // User Info (was step 1)
                formData.first_name = $('#bzw-first-name').val() || '';
                formData.last_name = $('#bzw-last-name').val() || '';
                formData.email = $('#bzw-email').val() || '';
                formData.password = $('#bzw-password').val() || '';
                break;
        }
    }
    
    // Handle classroom setup regardless of login status
    if (currentStep === 2) { // Classroom Setup is now step 2
        formData.classrooms = [];
        formData.students = [];
        formData.supply_pack = [];
        formData.supply_packs_num = [];
        formData.supply_books = [];
        formData.supply_books_num = [];
        formData.classroom_programs = [];

        $('.bzw-classroom-item').each(function() {
            const $classroom = $(this);
            const classroomName = $classroom.find('input[name="classroom[]"]').val();
            const studentCount = $classroom.find('.bzw-students-count').val();

            // Support both initial and dynamically added classroom supply pack/book pickers
            let supplyPackValue = $classroom.find('.bzw-supply-pack-input').val();
            if (typeof supplyPackValue === 'undefined' || supplyPackValue === null) {
                supplyPackValue = $classroom.find('.bzw-supply-pack-count').val();
            }
            let supplyBooksValue = $classroom.find('.bzw-supply-books-input').val();
            if (typeof supplyBooksValue === 'undefined' || supplyBooksValue === null) {
                supplyBooksValue = $classroom.find('.bzw-supply-books-count').val();
            }

            // Number picker logic for packs
            const supplyPackNum = parseInt(supplyPackValue) || 0;
            const supplyPackFlag = supplyPackNum > 0 ? '1' : '0';
            formData.supply_pack.push(supplyPackFlag);
            formData.supply_packs_num.push(supplyPackNum);

            // Number picker logic for books
            const supplyBooksNum = parseInt(supplyBooksValue) || 0;
            const supplyBooksFlag = supplyBooksNum > 0 ? '1' : '0';
            formData.supply_books.push(supplyBooksFlag);
            formData.supply_books_num.push(supplyBooksNum);

            // Only add if classroom name is not empty
            if (classroomName && classroomName.trim() !== '') {
                formData.classrooms.push(classroomName.trim());
                formData.students.push(studentCount || '36');

                // Check if program selector exists for this classroom
                const $programSelect = $classroom.find('select[name="classroom_program[]"]');
                if ($programSelect.length && $programSelect.val()) {
                    formData.classroom_programs.push($programSelect.val());
                } else {
                    // Use the default program from the page
                    formData.classroom_programs.push($('#bzw-checkout-wizard').data('program'));
                }
            }
        });
    }
    
    // For debugging - always log the form data to help with troubleshooting
    console.log('Current form data after saveCurrentStepData:', formData);
    console.log('Current step:', currentStep);
    console.log('Is logged in:', $('#bzw-checkout-wizard').data('initial-step') === 2);
}
        
        // For debugging
        // console.log('Current form data:', formData);
    
    
    /**
     * Go to the next step in the form
     */
    function goToNextStep() {
        if (currentStep < totalSteps) {
            // Hide current step
            $(`.bzw-form-step[data-step="${currentStep}"]`).removeClass('active');
            
            // Mark current step as completed
            $(`.bzw-progress-step[data-step="${currentStep}"]`).addClass('completed');
            
            // Increment step
            currentStep++;
            
            // Show new step
            $(`.bzw-form-step[data-step="${currentStep}"]`).addClass('active');
            $(`.bzw-progress-step[data-step="${currentStep}"]`).addClass('active');
        }
    }
    
    /**
     * Go to the previous step in the form
     */
    function goToPreviousStep() {
        if (currentStep > 1) {
            // Hide current step
            $(`.bzw-form-step[data-step="${currentStep}"]`).removeClass('active');
            
            // Remove active class from current step
            $(`.bzw-progress-step[data-step="${currentStep}"]`).removeClass('active');
            
            // Decrement step
            currentStep--;
            
            // Show new step
            $(`.bzw-form-step[data-step="${currentStep}"]`).addClass('active');
        }
    }
    
    /**
     * Toggle the visibility of the school name field based on selected access type
     */
    function toggleSchoolNameField() {
        const accessType = $('input[name="access_type"]:checked').val();
        // console.log('Access type selected:', accessType);
        
        if (accessType === 'school_access') {
            $('.bzw-school-name-field').show();
            $('#bzw-school-name').attr('required', true);
        } else {
            $('.bzw-school-name-field').hide();
            $('#bzw-school-name').attr('required', false);
        }
    }
    
    /**
     * Add a new classroom field to the form
     */
    function addClassroomField() {
        // Find the highest classroom index and add 1
        let maxIndex = 0;
        $('.bzw-classroom-item').each(function() {
            const index = parseInt($(this).data('classroom-index'));
            if (index > maxIndex) maxIndex = index;
        });
        const classroomCount = maxIndex + 1;
        // Check if user is logged in by looking at the initial step data attribute
        const isLoggedIn = $('#bzw-checkout-wizard').data('initial-step') === 3;
        
        // Get access type directly from data attribute
        const userAccessType = $('#bzw-checkout-wizard').data('access-type');
        // Check if user access type is classroom_access
        const isClassroomAccess = userAccessType === 'classroom_access';
        
        let programSelectorHtml = '';
        if (isLoggedIn && isClassroomAccess) {
            // Clone the first program selector
            const $firstSelector = $('.bzw-program-selector').first();
            if ($firstSelector.length) {
                // Create a new selector with updated IDs
                const selectorContent = $firstSelector.html()
                    .replace(/bzw-classroom-program-\d+/g, `bzw-classroom-program-${classroomCount}`)
                    .replace(/selected="selected"/g, ''); // Remove any selected attribute
                
                programSelectorHtml = `
                    <div class="bzw-program-selector">
                        ${selectorContent}
                    </div>
                `;
            }
        }
        
        const newClassroomHtml = `
            <div class="bzw-classroom-item" data-classroom-index="${classroomCount}">
                <div class="bzw-form-group">
                    ${programSelectorHtml}
                    <div class="bzw-classroom-header">
                        <label for="bzw-classroom-${classroomCount}">Classroom Name *</label>
                        <button type="button" class="bzw-remove-classroom" title="Remove this classroom">×</button>
                    </div>
                    <input type="text" id="bzw-classroom-${classroomCount}" name="classroom[]" required>
                    <div class="bzw-classroom-options">
                                    <label for="bzw-students-count-1">Number of Students *</label>
                        <input type="number" class="bzw-students-count" name="students[]" value="36" min="36" data-base="36">
                        <span class="bzw-price-note">($1 per additional student)</span>
                        <div class="bzw-supply-option">
                            <label for="bzw-supply-pack-count-${classroomCount}">Supply Packs:</label>
                            <input type="number" id="bzw-supply-pack-count-${classroomCount}" class="bzw-supply-pack-count" name="supply_pack_count[]" value="0" min="0" max="1">
                        </div>
                        <div class="bzw-supply-books-option">
                            <label for="bzw-supply-books-count-${classroomCount}">Workbooks:</label>
                            <input type="number" id="bzw-supply-books-count-${classroomCount}" class="bzw-supply-books-count" name="supply_books_count[]" value="0" min="0" max="1">
                        </div>
                    </div>
                </div>
            </div>
        `;
        // Handle supply pack/book count changes and enforce limits
        $(document).on('input change', '.bzw-students-count', function() {
            const $input = $(this);
            const $classroom = $input.closest('.bzw-classroom-item');
            const studentCount = parseInt($input.val());
            const base = 36;
            const maxPerPack = 36;
            let suggested = 1;
            if (studentCount <= base) {
                suggested = 1;
            } else {
                suggested = Math.ceil(studentCount / maxPerPack);
            }
            // Update number pickers
            const $packPicker = $classroom.find('.bzw-supply-pack-count');
            const $bookPicker = $classroom.find('.bzw-supply-books-count');
            $packPicker.attr('min', 0).attr('max', suggested);
            $bookPicker.attr('min', 0).attr('max', suggested);
        });
        // Prevent user from picking more than allowed
        $(document).on('input change', '.bzw-supply-pack-count, .bzw-supply-books-count', function() {
            const $picker = $(this);
            const val = parseInt($picker.val());
            const min = parseInt($picker.attr('min'));
            const max = parseInt($picker.attr('max'));
            if (val < min) $picker.val(min);
            if (val > max) $picker.val(max);
        });
        
        $('#bzw-classrooms-container').append(newClassroomHtml);
        
        // Set up event handlers for the new classroom
        $(`#bzw-supply-${classroomCount}`).on('change', function() {
            const isChecked = $(this).prop('checked');
            $(this).closest('.bzw-classroom-item').find('.bzw-supply-pack-input').val(isChecked ? 1 : 0);
            updateTotalPrice();
        });
        $(`#bzw-supply-books-${classroomCount}`).on('change', function() {
            const isChecked = $(this).prop('checked');
            $(this).closest('.bzw-classroom-item').find('.bzw-supply-books-input').val(isChecked ? 1 : 0);
            updateTotalPrice();
        });
        
        // Handle student count change for price updates
        $(`#bzw-classrooms-container .bzw-classroom-item[data-classroom-index="${classroomCount}"] .bzw-students-count`).on('change', function() {
            updateTotalPrice();
        });
        
        // Add event handler for the remove classroom button
        $(`#bzw-classrooms-container .bzw-classroom-item[data-classroom-index="${classroomCount}"] .bzw-remove-classroom`).on('click', function() {
            removeClassroom($(this).closest('.bzw-classroom-item'));
        });
        
        // Add real-time validation for student count
        $(`#bzw-classrooms-container .bzw-classroom-item[data-classroom-index="${classroomCount}"] .bzw-students-count`).on('input', function() {
            const $input = $(this);
            const studentCount = parseInt($input.val());
            
            // Clear existing error
            $input.removeClass('error-field');
            $input.next('.bzw-error-message').hide();
            
            // Validate if the field is not empty
            if ($input.val().trim() !== '' && studentCount < 36) {
                // Show error message
                let $errorMsg = $input.next('.bzw-error-message');
                if (!$errorMsg.length) {
                    $errorMsg = $('<div class="bzw-error-message">Each classroom must have at least 36 students.</div>');
                    $input.after($errorMsg);
                } else {
                    $errorMsg.text('Each classroom must have at least 36 students.');
                }
                
                $errorMsg.show();
                $input.addClass('error-field');
            }
        });
    }
    
    /**
     * Display order review before final submission
     */
    function showOrderReview() {
        // Save current step data
        saveCurrentStepData();

        // Initialize user info and price with empty defaults
        let userInfo = {
            first_name: '',
            last_name: '',
            email: '',
            access_type: ''
        };
        let totalPrice = '';

        // Debug: Log formData to see what we have
        console.log('formData in showOrderReview:', formData);

        // Use AJAX response data if available (prioritize calculated_price as indicator)
        if (formData.calculated_price) {
            userInfo.first_name = formData.first_name || '';
            userInfo.last_name = formData.last_name || '';
            userInfo.email = formData.email || '';
            userInfo.access_type = formData.access_type || '';
            totalPrice = formData.calculated_price || '';
            console.log('Using AJAX data:', userInfo, 'Price:', totalPrice);
        } else {
            // Fallback to form input values for non-logged in users
            userInfo.first_name = $('#bzw-first-name').val() || '';
            userInfo.last_name = $('#bzw-last-name').val() || '';
            userInfo.email = $('#bzw-email').val() || '';
            userInfo.access_type = $('input[name="access_type"]:checked').val() || '';
            
            // Calculate price using JS fallback
            const isLoggedIn = $('#bzw-checkout-wizard').data('initial-step') === 2;
            const classroomCount = formData.classrooms && formData.classrooms.length ? formData.classrooms.length : 0;
            let basePrice = 0;
            
            if (isLoggedIn) {
                basePrice = classroomCount * 20;
            } else {
                const programPrice = 100;
                const additionalClassroomsPrice = Math.max(0, (classroomCount - 1) * 20);
                basePrice = programPrice + additionalClassroomsPrice;
            }
            
            let supplyPacksPrice = 0;
            if (formData.supply_pack && formData.supply_pack.length) {
                if (isLoggedIn) {
                    for (let i = 0; i < formData.supply_pack.length; i++) {
                        if (formData.supply_pack[i] === '1') supplyPacksPrice += 50;
                    }
                } else {
                    for (let i = 1; i < formData.supply_pack.length; i++) {
                        if (formData.supply_pack[i] === '1') supplyPacksPrice += 50;
                    }
                }
            }
            
            let supplyBooksPrice = 0;
            if (formData.supply_books && formData.supply_books.length) {
                if (isLoggedIn) {
                    for (let i = 0; i < formData.supply_books.length; i++) {
                        if (formData.supply_books[i] === '1') supplyBooksPrice += 20;
                    }
                } else {
                    for (let i = 1; i < formData.supply_books.length; i++) {
                        if (formData.supply_books[i] === '1') supplyBooksPrice += 20;
                    }
                }
            }
            
            let extraSeatsPrice = 0;
            if (formData.students && formData.students.length) {
                for (let i = 0; i < formData.students.length; i++) {
                    const extraSeats = Math.max(0, parseInt(formData.students[i]) - 36);
                    extraSeatsPrice += extraSeats;
                }
            }
            
            totalPrice = (basePrice + supplyPacksPrice + supplyBooksPrice + extraSeatsPrice).toFixed(2);
            console.log('Using JS fallback data:', userInfo, 'Price:', totalPrice);
        }

        // Create review HTML
        const reviewHTML = `
            <div class="bzw-order-review">
                <h3>Order Summary</h3>
                ${(() => {
                    // Only show user info section for non-logged in users
                    const isLoggedIn = $('#bzw-checkout-wizard').data('initial-step') === 2;
                    if (!isLoggedIn) {
                        return `
                        <div class="bzw-review-section">
                            <h4>User Information</h4>
                            <div class="bzw-review-item">
                                <span class="bzw-review-label">Name:</span>
                                <span class="bzw-review-value">${userInfo.first_name} ${userInfo.last_name}</span>
                            </div>
                            <div class="bzw-review-item">
                                <span class="bzw-review-label">Email:</span>
                                <span class="bzw-review-value">${userInfo.email}</span>
                            </div>
                        </div>
                        <div class="bzw-review-section">
                            <h4>Access Details</h4>
                            <div class="bzw-review-item">
                                <span class="bzw-review-label">Access Type:</span>
                                <span class="bzw-review-value">${userInfo.access_type === 'school_access' ? 'School Access' : 'Classroom Access'}</span>
                            </div>
                            ${userInfo.access_type === 'school_access' ? 
                                `<div class="bzw-review-item">
                                    <span class="bzw-review-label">School Name:</span>
                                    <span class="bzw-review-value">${formData.school_name}</span>
                                </div>` : ''
                            }
                        </div>`;
                    } else {
            
                        // For logged-in users, get access type from data attribute
                        const accessType = $('#bzw-checkout-wizard').data('access-type') || userInfo.access_type || '';
                        if (accessType) {
                            return `
                        <div class="bzw-review-section">
                            <h4>User Information</h4>
                            <div class="bzw-review-item">
                                <span class="bzw-review-label">Name:</span>
                                <span class="bzw-review-value">${userInfo.first_name} ${userInfo.last_name}</span>
                            </div>
                            <div class="bzw-review-item">
                                <span class="bzw-review-label">Email:</span>
                                <span class="bzw-review-value">${userInfo.email}</span>
                            </div>
                        </div>
                            <div class="bzw-review-section">
                                <h4>Access Details</h4>
                                <div class="bzw-review-item">
                                    <span class="bzw-review-label">Access Type:</span>
                                    <span class="bzw-review-value">${accessType === 'school_access' ? 'School Access' : 'Classroom Access'}</span>
                                </div>
                            </div>`;
                        }
                        return '';
                    }
                })()}
                <div class="bzw-review-section">
                    <h4>Classroom Setup</h4>
                    <div class="bzw-review-item">
                        <span class="bzw-review-label">Number of Classrooms:</span>
                        <span class="bzw-review-value">${formData.classrooms && formData.classrooms.length ? formData.classrooms.length : 0}</span>
                    </div>
                    <div class="bzw-review-classrooms">
                        ${formData.classrooms && formData.classrooms.length ? formData.classrooms.map((classroom, index) => {
                            const students = parseInt(formData.students[index]);
                            const extraStudents = Math.max(0, students - 36);
                            // Check if logged in
                            const isLoggedIn = $('#bzw-checkout-wizard').data('initial-step') === 2;
                            // Get access type directly from data attribute
                            const userAccessType = $('#bzw-checkout-wizard').data('access-type');
                            // Check if user is classroom access type
                            const isClassroomAccess = userAccessType === 'classroom_access';
                            // For logged-in users, check supply pack for all classrooms
                            // For new users, first classroom automatically has supply pack
                            const hasSupplyPack = isLoggedIn ? formData.supply_pack[index] === '1' : (index === 0 ? true : formData.supply_pack[index] === '1');
                            const hasSupplyBooks = isLoggedIn ? formData.supply_books[index] === '1' : (index === 0 ? true : formData.supply_books[index] === '1');
                            // Get program info if available
                            const programSku = formData.classroom_programs && formData.classroom_programs[index] ? formData.classroom_programs[index] : '';
                            let programDisplay = '';
                            if (isLoggedIn && isClassroomAccess && programSku) {
                                const $programOption = $(`.bzw-program-selector select option[value="${programSku}"]:first`);
                                const programName = $programOption.length ? $programOption.text() : programSku;
                                programDisplay = ` - Program: ${programName}`;
                            }
                            let supplyText = '';
                            if (hasSupplyPack && hasSupplyBooks) {
                                supplyText = '<span class="bzw-review-supply-pack">With Supply Pack and Books</span>';
                            } else if (hasSupplyPack) {
                                supplyText = '<span class="bzw-review-supply-pack">With Supply Pack</span>';
                            } else if (hasSupplyBooks) {
                                supplyText = '<span class="bzw-review-supply-pack">With Workbooks</span>';
                            }
                            return `<div class="bzw-review-classroom">
                                <span class="bzw-review-label">Classroom ${index + 1}:</span>
                                <span class="bzw-review-value">${classroom} (${students} students${extraStudents > 0 ? ', +' + extraStudents + ' extra' : ''}${programDisplay})</span>
                                ${supplyText}
                            </div>`;
                        }).join('') : 'No classrooms added.'}
                    </div>
                </div>
                <div class="bzw-review-section bzw-review-pricing">
                    <h4>Pricing</h4>
                    <div class="bzw-review-item bzw-review-total">
                        <span class="bzw-review-label">Total:</span>
                        <span class="bzw-review-value">$${totalPrice}</span>
                    </div>
                </div>
                <div class="bzw-review-actions">
                    <button type="button" id="bzw-edit-form" class="bzw-edit-button">Edit</button>
                    <button type="button" id="bzw-confirm-order" class="bzw-confirm-button">Continue to Checkout</button>
                </div>
            </div>
        `;
        
        // Hide current step and show review
        $(`.bzw-form-step[data-step="${currentStep}"]`).removeClass('active');
        $('.bzw-checkout-wizard-progress').hide();
        $('.bzw-checkout-wizard-form').append(reviewHTML);
        
        // Add event listeners for the review buttons
        $('#bzw-edit-form').on('click', function() {
            $('.bzw-order-review').remove();
            $('.bzw-checkout-wizard-progress').show();
            $(`.bzw-form-step[data-step="${currentStep}"]`).addClass('active');
        });
        
        $('#bzw-confirm-order').on('click', function() {
            $('.bzw-order-review').remove();
            submitForm();
        });
    }
    
    /**
     * Submit the form data via AJAX
     */
function submitForm() {
    // Validate the form again before submission (especially for classroom seats)
    if (currentStep === 2) { // Changed from 3 to 2
        // Check each classroom's student count
        let isValid = true;
        let firstInvalidInput = null;
        
        $('.bzw-classroom-item').each(function(index) {
            const $classroom = $(this);
            const $studentsInput = $classroom.find('.bzw-students-count');
            const studentCount = parseInt($studentsInput.val());
            
            if (studentCount < 36) {
                isValid = false;
                
                // Show error message
                let $errorMsg = $studentsInput.next('.bzw-error-message');
                if (!$errorMsg.length) {
                    $errorMsg = $('<div class="bzw-error-message">Each classroom must have at least 36 students.</div>');
                    $studentsInput.after($errorMsg);
                } else {
                    $errorMsg.text('Each classroom must have at least 36 students.');
                }
                
                $errorMsg.show();
                $studentsInput.addClass('error-field');
                
                if (!firstInvalidInput) {
                    firstInvalidInput = $studentsInput;
                }
            }
        });
        
        if (!isValid) {
            // Show error message using SweetAlert
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Validation Error',
                    text: 'Each classroom must have at least 36 students.',
                    icon: 'error',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#3085d6'
                }).then(() => {
                    if (firstInvalidInput) {
                        firstInvalidInput.focus();
                        $('html, body').animate({
                            scrollTop: firstInvalidInput.offset().top - 100
                        }, 500);
                    }
                });
            } else {
                alert('Each classroom must have at least 36 students.');
                if (firstInvalidInput) {
                    firstInvalidInput.focus();
                }
            }
            return; // Stop form submission
        }
    }
    
        // Make sure we have the latest form data before submission
        saveCurrentStepData();
        
        // Show loading state
        const $wizardContainer = $('.bzw-checkout-wizard');
        $wizardContainer.addClass('bzw-loading');
        
        // Get program ID from data attribute
        const programId = $wizardContainer.data('program');
        
        // Add program ID to form data
        formData.program_id = programId;
        
        // Debug: Log the final form data being sent
        console.log('Final form data being sent to server:', formData);
        
        // Prepare data for AJAX submission
        const ajaxData = {
            action: 'bzw_checkout_wizard_submit',
            nonce: bzw_checkout_wizard.nonce,
            form_data: formData
        };
        
        // Send AJAX request
        $.ajax({
            url: bzw_checkout_wizard.ajax_url,
            type: 'POST',
            data: ajaxData,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    // Redirect to the next page
                    window.location.href = response.data.redirect;
                } else {
                    // Handle error response
                    console.error('Form submission error:', response.data);
                    
                    // Remove loading state
                    $wizardContainer.removeClass('bzw-loading');
                    
                    // Check if it's a classroom seat count error
                    if (response.data && response.data.message && response.data.message.includes('classroom must have')) {
                        // Show SweetAlert with error message
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                title: 'Validation Error',
                                text: response.data.message,
                                icon: 'error',
                                confirmButtonText: 'OK',
                                confirmButtonColor: '#3085d6'
                            }).then((result) => {
                                // If we have classroom index info, focus that input
                                if (response.data.classroom_index !== undefined) {
                                    // Go back to the classroom setup step
                                    currentStep = 3;
                                    $('.bzw-order-review').remove();
                                    $('.bzw-checkout-wizard-progress').show();
                                    $('.bzw-form-step').removeClass('active');
                                    $(`.bzw-form-step[data-step="${currentStep}"]`).addClass('active');
                                    
                                    // Focus the problematic input after a short delay
                                    setTimeout(function() {
                                        const $input = $(`.bzw-classroom-item[data-classroom-index="${parseInt(response.data.classroom_index)+1}"] .bzw-students-count`);
                                        if ($input.length) {
                                            $input.focus();
                                            $input.addClass('error-field');
                                            
                                            // Add error message
                                            let $errorMsg = $input.next('.bzw-error-message');
                                            if (!$errorMsg.length) {
                                                $errorMsg = $('<div class="bzw-error-message">' + response.data.message + '</div>');
                                                $input.after($errorMsg);
                                            } else {
                                                $errorMsg.text(response.data.message);
                                            }
                                            $errorMsg.show();
                                            
                                            // Scroll to the input
                                            $('html, body').animate({
                                                scrollTop: $input.offset().top - 100
                                            }, 500);
                                            
                                            setTimeout(() => $input.removeClass('error-field'), 3000);
                                        }
                                    }, 500);
                                }
                            });
                        } else {
                            // Fallback if SweetAlert is not available
                            alert(response.data.message);
                        }
                    } else {
                        // Generic error message for other errors
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                title: 'Error',
                                text: response.data.message || 'There was an error processing your request. Please try again.',
                                icon: 'error',
                                confirmButtonText: 'OK'
                            });
                        } else {
                            alert(response.data.message || 'There was an error processing your request. Please try again.');
                        }
                    }
                }
            },
            error: function(xhr, status, error) {
                // Handle AJAX error
                console.error('AJAX error:', error);
                
                // Remove loading state
                $wizardContainer.removeClass('bzw-loading');
                
                // Better error handling with SweetAlert
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Connection Error',
                        text: 'There was an error connecting to the server. Please check your internet connection and try again.',
                        icon: 'error',
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#3085d6'
                    });
                } else {
                    alert('There was an error connecting to the server. Please try again.');
                }
            }
        });
    }
    
    /**
     * Validate email format
     * 
     * @param {string} email - The email address to validate
     * @return {boolean} Whether the email is valid
     */
    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }
    
    /**
     * Remove a classroom from the form
     * 
     * @param {jQuery} $classroom - The classroom element to remove
     */
    function removeClassroom($classroom) {
        // Don't allow removing the last classroom
        if ($('.bzw-classroom-item').length <= 1) {
            // Show warning message using SweetAlert or alert
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Cannot Remove',
                    text: 'You must have at least one classroom.',
                    icon: 'warning',
                    confirmButtonText: 'OK'
                });
            } else {
                alert('You must have at least one classroom.');
            }
            return;
        }
        
        // Add a confirmation dialog
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Remove Classroom?',
                text: 'Are you sure you want to remove this classroom?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, remove it',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Remove the classroom
                    $classroom.remove();
                    
                    // Renumber remaining classrooms for clarity
                    renumberClassrooms();
                    
                    // Update the total price
                    updateTotalPrice();
                }
            });
        } else {
            // Fallback to standard confirmation
            if (confirm('Are you sure you want to remove this classroom?')) {
                // Remove the classroom
                $classroom.remove();
                
                // Renumber remaining classrooms for clarity
                renumberClassrooms();
                
                // Update the total price
                updateTotalPrice();
            }
        }
    }
    
    /**
     * Renumber classrooms after a removal
     */
    function renumberClassrooms() {
        $('.bzw-classroom-item').each(function(index) {
            const newIndex = index + 1;
            const $item = $(this);
            
            // Update data attribute
            $item.attr('data-classroom-index', newIndex);
            
            // Update input IDs and labels
            $item.find(`label[for^="bzw-classroom-"]`).attr('for', `bzw-classroom-${newIndex}`);
            $item.find(`input[id^="bzw-classroom-"]`).attr('id', `bzw-classroom-${newIndex}`);
            
            // Update supply pack checkbox
            $item.find(`label[for^="bzw-supply-"]`).attr('for', `bzw-supply-${newIndex}`);
            $item.find(`input[id^="bzw-supply-"]`).attr('id', `bzw-supply-${newIndex}`);
        });
    }
    
    /**
     * Update the total price display based on classroom count
     */
    function updateTotalPrice() {
        const classroomCount = $('.bzw-classroom-item').length;
        const additionalClassroomPrice = 20; // Price for each additional classroom
        const supplyPackPrice = 50; // Price for supply pack
        const extraSeatPrice = 1; // Price per extra seat
        
        // Check if user is logged in by looking at the initial step data attribute
        const isLoggedIn = $('#bzw-checkout-wizard').data('initial-step') === 3;
        
        // Calculate total price
        let totalPrice = 0;
        
        if (isLoggedIn) {
            // For logged-in users, all classrooms are charged at additional classroom price
            totalPrice = classroomCount * additionalClassroomPrice;
        } else {
            // For new users, first classroom is included in the program price
            const programPrice = 100; // Price for program with first classroom included
            totalPrice = programPrice;
            
            // Only add additional classroom price for classrooms beyond the first one
            if (classroomCount > 1) {
                totalPrice += (classroomCount - 1) * additionalClassroomPrice;
            }
        }
        
        // Process each classroom
        $('.bzw-classroom-item').each(function(index) {
            const $classroom = $(this);
            const classroomIndex = $classroom.data('classroom-index');
            // Calculate extra seats cost
            const $studentsInput = $classroom.find('.bzw-students-count');
            const baseSeats = parseInt($studentsInput.data('base'));
            const selectedSeats = parseInt($studentsInput.val());
            const extraSeats = Math.max(0, selectedSeats - baseSeats);
            if (extraSeats > 0) {
                totalPrice += extraSeats * extraSeatPrice;
            }
            // Add supply pack cost if selected
            const isLoggedIn = $('#bzw-checkout-wizard').data('initial-step') === 3;
            if ((isLoggedIn && index >= 0) || (!isLoggedIn && index > 0)) {
                const hasSupplyPack = $classroom.find('.bzw-supply-checkbox').prop('checked');
                if (hasSupplyPack) {
                    totalPrice += supplyPackPrice;
                }
                // Add supply books cost if selected
                const hasSupplyBooks = $classroom.find('.bzw-supply-books-checkbox').prop('checked');
                const supplyBooksPrice = 60; // TODO: Make dynamic if needed
                if (hasSupplyBooks) {
                    totalPrice += supplyBooksPrice;
                }
            }
        });
        
        // Format the price
        const formattedPrice = '$' + totalPrice.toFixed(2);
        
        // Update the display
        $('#bzw-calculated-price').text(formattedPrice);
    }
    
    /**
     * Store the current AJAX request for email check so we can abort it if needed
     */
    let currentEmailCheckRequest = null;
    
    /**
     * Check if an email already exists in the system
     * 
     * @param {string} email The email address to check
     */
    function checkIfEmailExists(email) {
        // Cancel any existing email check request
        if (currentEmailCheckRequest !== null) {
            currentEmailCheckRequest.abort();
            currentEmailCheckRequest = null;
        }
        
        // Start a new request
        currentEmailCheckRequest = $.ajax({
            url: bzw_checkout_wizard.ajax_url,
            type: 'POST',
            data: {
                action: 'bzw_check_email_exists',
                email: email,
                nonce: bzw_checkout_wizard.nonce
            },
            beforeSend: function() {
                // Add a small spinner next to email field
                if ($('#email-check-spinner').length === 0) {
                    $('#bzw-email').after('<span id="email-check-spinner" class="bzw-spinner">Checking...</span>');
                }
            },
            success: function(response) {
                // Clear the current request reference
                currentEmailCheckRequest = null;
                
                // Remove spinner
                $('#email-check-spinner').remove();
                
                if (response.success) {
                    if (response.data.exists) {
                        // Show SweetAlert with login link if email exists
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                title: 'Account Already Exists',
                                html: 'An account with this email already exists. <br><br>Please log in with your existing account.',
                                icon: 'info',
                                showCancelButton: false,
                                confirmButtonText: 'Go to Login',
                                confirmButtonColor: '#3085d6'
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    // Redirect to login page
                                    window.location.href = response.data.login_url;
                                }
                            });
                        } else {
                            // Fallback if SweetAlert is not available
                            alert('An account with this email already exists. Please log in with your existing account.');
                            window.location.href = response.data.login_url;
                        }
                    } else {
                        // Show confirmation that email is available
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                title: 'Email Available',
                                text: 'This email is available for registration.',
                                icon: 'success',
                                timer: 2000,
                                showConfirmButton: false
                            });
                        } else {
                            // Maybe add a small confirmation message next to the email field
                            if ($('#email-available-message').length === 0) {
                                $('#bzw-email').after('<span id="email-available-message" style="color: green; margin-left: 10px;">✓ Available</span>');
                                setTimeout(function() {
                                    $('#email-available-message').fadeOut(500, function() {
                                        $(this).remove();
                                    });
                                }, 3000);
                            }
                        }
                    }
                }
            },
            error: function(xhr, status, error) {
                // Clear the current request reference
                currentEmailCheckRequest = null;
                
                // Only show error if it's not an abort
                if (status !== 'abort') {
                    // Remove spinner
                    $('#email-check-spinner').remove();
                    console.error('Failed to check email existence:', error);
                }
            }
        });
    }
    
})(jQuery);
