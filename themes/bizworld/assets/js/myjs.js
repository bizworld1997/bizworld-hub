jQuery(document).ready(function($) {
    
    // Enhanced debugging for checkout initialization
    console.log('=== CHECKOUT SCRIPT INITIALIZATION ===');
    console.log('jQuery version:', $.fn.jquery);
    console.log('Document ready state:', document.readyState);
    console.log('WooCommerce checkout form exists:', $('form.checkout').length > 0);
    console.log('BZW checkout data available:', typeof bzw_checkout_data !== 'undefined');
    
    if (typeof bzw_checkout_data !== 'undefined') {
        console.log('BZW checkout data:', bzw_checkout_data);
    }
    
    // Wait for DOM to be fully loaded before field detection
    function waitForFields(callback, attempts = 0) {
        var maxAttempts = 20; // 10 seconds max
        var accessTypeFields = $('input[name="billing_access_type"]');
        
        if (accessTypeFields.length > 0 || attempts >= maxAttempts) {
            console.log('Fields detected after', attempts, 'attempts');
            console.log('Access type fields found:', accessTypeFields.length);
            if (accessTypeFields.length > 0) {
                console.log('Available access type options:', accessTypeFields.map(function() { return this.value; }).get());
            }
            callback();
        } else {
            console.log('Waiting for fields... attempt', attempts + 1);
            setTimeout(function() {
                waitForFields(callback, attempts + 1);
            }, 500);
        }
    }
    
    // Initialize after fields are ready
    waitForFields(function() {
        initializeCheckoutScript();
    });
    
    function initializeCheckoutScript() {
        console.log('=== INITIALIZING CHECKOUT SCRIPT ===');
    
    // Handle access type changes
    function updateSchoolNameRequirement() {
        var accessType = $('input[name="billing_access_type"]:checked').val();
        var schoolNameField = $('#billing_school_name');
        var schoolNameRow = $('#billing_school_name_field');
        var schoolNameLabel = $('label[for="billing_school_name"]');
        
        if (accessType === 'school_access') {
            schoolNameField.prop('required', true);
            schoolNameRow.show().removeClass('hidden');
            // Update label to show required
            var labelText = schoolNameLabel.text().replace(' (optional)', '');
            schoolNameLabel.html(labelText + ' <abbr class="required" title="required">*</abbr>');
        } else if (accessType === 'classroom_access') {
            schoolNameField.prop('required', false);
            schoolNameRow.hide().addClass('hidden');
            // Update label to show optional
            var labelText = schoolNameLabel.text().replace(' *', '').replace(/<abbr[^>]*>.*?<\/abbr>/gi, '');
            schoolNameLabel.html(labelText + ' <span class="optional">(optional)</span>');
        }
    }

    // Handle teaching location changes
    function updateOrganizationDetailsField() {
        var teachingLocation = $('input[name="billing_teaching_location"]:checked').val();
        var orgDetailsField = $('#billing_organization_details_field');
        var orgDetailsInput = $('#billing_organization_details');
        
        if (teachingLocation === 'organization') {
            orgDetailsField.addClass('show').show();
            orgDetailsInput.prop('required', true);
        } else {
            orgDetailsField.removeClass('show').hide();
            orgDetailsInput.prop('required', false);
        }
    }

    // Initialize on page load
    updateSchoolNameRequirement();
    updateOrganizationDetailsField();
    
    // Ensure billing_classroom_name field exists (create if missing)
    if ($('#billing_classroom_name').length === 0) {
        $('<input type="hidden" id="billing_classroom_name" name="billing_classroom_name" value="">').appendTo('form.checkout');
        console.log('Created missing billing_classroom_name field');
    }

    // Bind event handlers
    $(document).on('change', 'input[name="billing_access_type"]', updateSchoolNameRequirement);
    $(document).on('change', 'input[name="billing_teaching_location"]', updateOrganizationDetailsField);
    
    // Add a function to sync the hidden billing_classroom_name field
    function syncBillingClassroomName() {
        var accessType = $('input[name="billing_access_type"]:checked').val();
        if (accessType === 'classroom_access' || accessType === 'school_access') {
            var firstClassroomName = $('.classroom-name-input').first().val();
            if (firstClassroomName && firstClassroomName.trim()) {
                $('#billing_classroom_name').val(firstClassroomName.trim());
            } else if ($('.classroom-name-input').length > 0) {
                // If there are classroom inputs but first one is empty, use a default
                $('#billing_classroom_name').val('Classroom');
            }
        }
    }
    
    // Sync the field periodically and on key events
    $(document).on('input change', '.classroom-name-input', syncBillingClassroomName);
    setInterval(syncBillingClassroomName, 2000); // Every 2 seconds

    // Handle form validation
    $(document).on('checkout_place_order', function() {
        var isValid = true;
        var errorMessages = [];

        // Check access type
        if (!$('input[name="billing_access_type"]:checked').length) {
            errorMessages.push('Please select an access type.');
            isValid = false;
        }

        var accessType = $('input[name="billing_access_type"]:checked').val();

        // Check school name if school access is selected
        if (accessType === 'school_access' && !$('#billing_school_name').val().trim()) {
            errorMessages.push('School name is required for school access.');
            isValid = false;
        }

        // Check classroom name(s) for both access types
        if (accessType === 'classroom_access' || accessType === 'school_access') {
            var classroomNames = $('.classroom-name-input');
            var hasEmptyClassroom = false;
            
            classroomNames.each(function() {
                if (!$(this).val().trim()) {
                    hasEmptyClassroom = true;
                    return false; // break loop
                }
            });
            
            if (hasEmptyClassroom || classroomNames.length === 0) {
                errorMessages.push('Please provide names for all classrooms.');
                isValid = false;
            }
            
            // CRITICAL: Fill the hidden billing_classroom_name field with the first classroom name to prevent WooCommerce validation error
            var firstClassroomName = $('.classroom-name-input').first().val();
            if (firstClassroomName && firstClassroomName.trim()) {
                $('#billing_classroom_name').val(firstClassroomName.trim());
                console.log('Set billing_classroom_name to:', firstClassroomName.trim());
            } else {
                // If no classroom names, use a default value to prevent validation error
                $('#billing_classroom_name').val('Classroom');
                console.log('Set billing_classroom_name to default: Classroom');
            }
        } else {
            // Clear the field for other access types
            $('#billing_classroom_name').val('');
        }

        // Check teaching location
        if (!$('input[name="billing_teaching_location"]:checked').length) {
            errorMessages.push('Please select where you are teaching Bizworld.');
            isValid = false;
        }

        // Check organization details if organization is selected
        var teachingLocation = $('input[name="billing_teaching_location"]:checked').val();
        if (teachingLocation === 'organization' && !$('#billing_organization_details').val().trim()) {
            errorMessages.push('Organization details are required when selecting Organization.');
            isValid = false;
        }

        // Display errors if any
        if (!isValid) {
            $('.woocommerce-error').remove();
            var errorHtml = '<div class="woocommerce-error" role="alert">';
            errorMessages.forEach(function(message) {
                errorHtml += '<p>' + message + '</p>';
            });
            errorHtml += '</div>';
            
            $('.woocommerce-checkout').prepend(errorHtml);
            
            $('html, body').animate({
                scrollTop: $('.woocommerce-error').offset().top - 50
            }, 500);
            
            return false;
        }

        return true;
    });

    // Helper functions for AJAX
    function getAjaxUrl() {
        // Try different sources for AJAX URL
        if (typeof bzw_checkout_data !== 'undefined' && bzw_checkout_data.ajax_url) {
            return bzw_checkout_data.ajax_url;
        }
        if (typeof wc_checkout_params !== 'undefined' && wc_checkout_params.ajax_url) {
            return wc_checkout_params.ajax_url;
        }
        if (typeof ajaxurl !== 'undefined') {
            return ajaxurl;
        }
        return '/wp-admin/admin-ajax.php';
    }

    function getClassroomNonce() {
        // Always try to get the freshest nonce from bzw_checkout_data
        if (typeof bzw_checkout_data !== 'undefined' && bzw_checkout_data.classroom_nonce) {
            console.log('Using classroom_nonce:', bzw_checkout_data.classroom_nonce);
            return bzw_checkout_data.classroom_nonce;
        }
        
        // Try WooCommerce nonce from our data
        if (typeof bzw_checkout_data !== 'undefined' && bzw_checkout_data.wc_nonce) {
            console.log('Using wc_nonce:', bzw_checkout_data.wc_nonce);
            return bzw_checkout_data.wc_nonce;
        }
        
        // Fall back to WooCommerce checkout params
        if (typeof wc_checkout_params !== 'undefined' && wc_checkout_params.update_order_review_nonce) {
            console.log('Using WC update_order_review_nonce:', wc_checkout_params.update_order_review_nonce);
            return wc_checkout_params.update_order_review_nonce;
        }
        
        console.warn('No valid nonce found');
        return null;
    }

    // Style radio buttons after WooCommerce updates
    $(document.body).on('updated_checkout', function() {
        console.log('Checkout updated, reinitializing...');
        
        // Prevent multiple rapid reinitializations
        if (window.checkoutUpdateTimeout) {
            clearTimeout(window.checkoutUpdateTimeout);
        }
        
        window.checkoutUpdateTimeout = setTimeout(function() {
            updateSchoolNameRequirement();
            updateOrganizationDetailsField();
            
            // Always ensure classroom manager is visible and initialized
            $('#classroom-manager').show();
            $('#billing_classroom_name_field').hide().addClass('hidden-for-manager');
            
            // Only re-initialize if the classroom list is empty or if initialization was reset
            if ($('#classroom-list').children().length === 0 || !isInitialized) {
                console.log('Re-initializing classroom manager...');
                isInitialized = false;
                initializeClassroomManager();
            }
        }, 300); // Debounce the reinitalization
    });

    // Add smooth animations
    $('.form-row input, .form-row select, .form-row textarea').on('focus', function() {
        $(this).parent().addClass('focused');
    }).on('blur', function() {
        $(this).parent().removeClass('focused');
    });

    // Handle form submission loading state
    $(document).on('submit', '.checkout', function() {
        $('#place_order').text('Processing...').prop('disabled', true);
        
        // ENSURE the billing_classroom_name field is populated before submission
        var accessType = $('input[name="billing_access_type"]:checked').val();
        if (accessType === 'classroom_access' || accessType === 'school_access') {
            var firstClassroomName = $('.classroom-name-input').first().val();
            if (firstClassroomName && firstClassroomName.trim()) {
                $('#billing_classroom_name').val(firstClassroomName.trim());
                console.log('Final check - Set billing_classroom_name to:', firstClassroomName.trim());
            } else {
                $('#billing_classroom_name').val('Classroom');
                console.log('Final check - Set billing_classroom_name to default: Classroom');
            }
        }
    });

    // Additional styling for access type labels to indicate selection
    $(document).on('change', 'input[name="billing_access_type"]', function() {
        console.log('Access type changed to:', $(this).val());
        $('.access-type label').removeClass('checked');
        $(this).next('label').addClass('checked');
        
        // Prevent multiple rapid changes
        if (window.accessTypeChangeTimeout) {
            clearTimeout(window.accessTypeChangeTimeout);
        }
        
        window.accessTypeChangeTimeout = setTimeout(function() {
            // Always show classroom manager, but clear data when not needed
            var accessType = $('input[name="billing_access_type"]:checked').val();
            var classroomManager = $('#classroom-manager');
            var mainClassroomField = $('#billing_classroom_name_field');
            
            // Always keep classroom manager visible and hide the standard field
            classroomManager.show();
            mainClassroomField.hide().addClass('hidden-for-manager');
            
            if (accessType === 'classroom_access' || accessType === 'school_access') {
                // Initialize with classroom data for these access types
                if (!isInitialized || $('#classroom-list').children().length === 0) {
                    isInitialized = false; // Reset initialization flag
                    initializeClassroomManager();
                }
            } else {
                // For other access types, still show the manager but ensure it's initialized
                if (!isInitialized || $('#classroom-list').children().length === 0) {
                    isInitialized = false;
                    initializeClassroomManager();
                }
            }
        }, 300); // Debounce the change
    });

    // Classroom Management Functions
    var classroomCounter = 0;
    var cartItemKeys = {}; // Store cart item keys for each classroom
    var isInitialized = false; // Prevent duplicate initialization
    var isAddingClassroom = false; // Prevent duplicate additions
    var isRemovingClassroom = false; // Prevent duplicate removals

    // Get AJAX URL and nonce with fallbacks
    function getAjaxUrl() {
        if (typeof bzw_checkout_data !== 'undefined') {
            return bzw_checkout_data.ajax_url;
        }
        return typeof ajaxurl !== 'undefined' ? ajaxurl : '/wp-admin/admin-ajax.php';
    }

    function getClassroomNonce() {
        // Always try to get the freshest nonce from bzw_checkout_data
        if (typeof bzw_checkout_data !== 'undefined' && bzw_checkout_data.classroom_nonce) {
            console.log('Using classroom_nonce:', bzw_checkout_data.classroom_nonce);
            return bzw_checkout_data.classroom_nonce;
        }
        
        // Try WooCommerce nonce from our data
        if (typeof bzw_checkout_data !== 'undefined' && bzw_checkout_data.wc_nonce) {
            console.log('Using wc_nonce:', bzw_checkout_data.wc_nonce);
            return bzw_checkout_data.wc_nonce;
        }
        
        // Fall back to WooCommerce checkout params
        if (typeof wc_checkout_params !== 'undefined' && wc_checkout_params.update_order_review_nonce) {
            console.log('Using WC update_order_review_nonce:', wc_checkout_params.update_order_review_nonce);
            return wc_checkout_params.update_order_review_nonce;
        }
        
        console.warn('No valid nonce found');
        return null;
    }

    // Function to get fresh nonce via AJAX
    function getFreshNonce(callback) {
        console.log('Getting fresh nonce...');
        
        $.ajax({
            url: getAjaxUrl(),
            type: 'POST',
            data: {
                action: 'get_fresh_nonce'
            },
            success: function(response) {
                if (response.success && response.data.nonce) {
                    console.log('Fresh nonce received:', response.data.nonce);
                    
                    // Update the global nonce data
                    if (typeof bzw_checkout_data !== 'undefined') {
                        bzw_checkout_data.classroom_nonce = response.data.nonce;
                    }
                    
                    if (callback && typeof callback === 'function') {
                        callback(response.data.nonce);
                    }
                } else {
                    console.error('Failed to get fresh nonce:', response);
                    if (callback && typeof callback === 'function') {
                        callback(null);
                    }
                }
            },
            error: function(xhr, status, error) {
                console.error('Error getting fresh nonce:', error);
                if (callback && typeof callback === 'function') {
                    callback(null);
                }
            }
        });
    }

    // Enhanced AJAX error handling
    function handleAjaxError(xhr, status, error, context) {
        console.error('AJAX Error in ' + context + ':', error);
        console.error('Status:', status);
        console.error('Response:', xhr.responseText);
        
        // Parse response to get more specific error info
        var errorData = null;
        try {
            if (xhr.responseJSON) {
                errorData = xhr.responseJSON;
            } else if (xhr.responseText) {
                errorData = JSON.parse(xhr.responseText);
            }
        } catch (e) {
            // Not JSON, ignore
        }
        
        console.log('Parsed error data:', errorData);
        
        // Check for specific error conditions
        if (xhr.status === 403 || xhr.status === 401) {
            console.warn('Authentication error detected.');
            
            // For remove classroom specifically, show custom message
            if (context === 'remove_classroom_from_cart') {
                alert('Unable to remove classroom. Please refresh the page and try again.');
                setTimeout(function() {
                    window.location.reload();
                }, 2000);
            } else {
                alert('Your session has expired. Please try again. If the problem persists, refresh the page.');
                // Try to refresh the checkout to get new nonces
                $(document.body).trigger('update_checkout');
            }
            return true;
        }
        
        // Check for nonce/security errors in the response
        if (errorData && errorData.data && typeof errorData.data === 'string') {
            var message = errorData.data.toLowerCase();
            if (message.includes('session') || 
                message.includes('security check failed') ||
                message.includes('nonce') ||
                message.includes('expired') ||
                message.includes('invalid nonce')) {
                console.warn('Session/nonce error detected.');
                
                // For remove classroom specifically, show custom message and reload
                if (context === 'remove_classroom_from_cart') {
                    alert('Your session has expired. The page will refresh to restore your session.');
                    setTimeout(function() {
                        window.location.reload();
                    }, 2000);
                } else {
                    alert('Your session has expired. Please try again. If the problem persists, refresh the page.');
                    // Try to refresh the checkout to get new nonces
                    $(document.body).trigger('update_checkout');
                }
                return true;
            }
        }
        
        return false;
    }

    function initializeClassroomManager() {
        // Prevent duplicate initialization
        if (isInitialized) {
            console.log('Classroom manager already initialized, skipping...');
            return;
        }
        
        console.log('Initializing classroom manager...');
        isInitialized = true;
        
        // Initialize with existing cart items if any
        updateClassroomListFromCart();
    }

    function updateClassroomListFromCart() {
        console.log('Updating classroom list from cart...');
        
        var ajaxData = {
            action: 'get_cart_classrooms'
        };
        
        var nonce = getClassroomNonce();
        if (nonce) {
            ajaxData.nonce = nonce;
        } else {
            console.warn('No nonce available for get_cart_classrooms');
        }
        
        $.ajax({
            url: getAjaxUrl(),
            type: 'POST',
            data: ajaxData,
            timeout: 10000, // 10 second timeout
            success: function(response) {
                console.log('Get cart classrooms response:', response);
                if (response.success && response.data.classrooms && response.data.classrooms.length > 0) {
                    var classroomList = $('#classroom-list');
                    classroomList.empty();
                    classroomCounter = 0;
                    cartItemKeys = {};

                    response.data.classrooms.forEach(function(classroom, index) {
                        addClassroomToList(classroom.name || 'Classroom ' + (index + 1), classroom.cart_key);
                    });
                    
                    // Update the hidden billing_classroom_name field with the first classroom name
                    var firstClassroomName = $('.classroom-name-input').first().val();
                    if (firstClassroomName) {
                        $('#billing_classroom_name').val(firstClassroomName);
                    }
                    
                    console.log('Classroom list updated with', response.data.classrooms.length, 'classrooms');
                } else {
                    // Always add a default classroom when no classrooms exist
                    console.log('No classrooms found, adding default classroom');
                    var classroomList = $('#classroom-list');
                    classroomList.empty();
                    classroomCounter = 0;
                    cartItemKeys = {};
                    addClassroomToList('Classroom 1');
                }
            },
            error: function(xhr, status, error) {
                console.error('Error in updateClassroomListFromCart:', error);
                if (!handleAjaxError(xhr, status, error, 'get_cart_classrooms')) {
                    console.error('Error updating classroom list:', error);
                    // On error, always show a default classroom
                    var classroomList = $('#classroom-list');
                    classroomList.empty();
                    classroomCounter = 0;
                    cartItemKeys = {};
                    addClassroomToList('Classroom 1');
                }
            }
        });
    }

    function addClassroomToList(name, cartKey) {
        classroomCounter++;
        var classroomId = 'classroom-' + classroomCounter;
        var classroomHtml = `
            <div class="classroom-item" data-classroom-id="${classroomId}" data-cart-key="${cartKey || ''}">
                <div class="classroom-header">
                    <h5 class="classroom-title">${name}</h5>
                    ${classroomCounter > 1 ? '<button type="button" class="remove-classroom-btn" data-classroom-id="' + classroomId + '">Remove</button>' : ''}
                </div>
                <div class="classroom-fields">
                    <div class="form-row form-row-wide">
                        <label for="${classroomId}_name">Classroom Name <abbr class="required" title="required">*</abbr></label>
                        <input type="text" class="input-text classroom-name-input" name="classrooms[${classroomCounter}][name]" id="${classroomId}_name" value="${name}" required />
                    </div>
                </div>
            </div>
        `;
        
        $('#classroom-list').append(classroomHtml);
        
        if (cartKey) {
            cartItemKeys[classroomId] = cartKey;
        }
        
        // Update the hidden billing_classroom_name field with the first classroom name
        setTimeout(function() {
            var firstClassroomName = $('.classroom-name-input').first().val();
            if (firstClassroomName && firstClassroomName.trim()) {
                $('#billing_classroom_name').val(firstClassroomName.trim());
                console.log('Updated billing_classroom_name to:', firstClassroomName.trim());
            }
        }, 100);
    }

    function clearAllClassrooms() {
        // Remove all products from cart when switching away from classroom access
        isInitialized = false; // Reset initialization flag
        
        var ajaxData = {
            action: 'clear_cart_classrooms'
        };
        
        var nonce = getClassroomNonce();
        if (nonce) {
            ajaxData.nonce = nonce;
        }
        
        $.ajax({
            url: getAjaxUrl(),
            type: 'POST',
            data: ajaxData,
            success: function(response) {
                $('#classroom-list').empty();
                classroomCounter = 0;
                cartItemKeys = {};
                $('#billing_classroom_name').val(''); // Clear the hidden field
                $(document.body).trigger('update_checkout');
            },
            error: function(xhr, status, error) {
                console.error('Error clearing classrooms:', error);
            }
        });
    }

    // Debounce function to prevent multiple rapid clicks
    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }

    // Add classroom function
    function addNewClassroom() {
        console.log('addNewClassroom called, isAddingClassroom:', isAddingClassroom);
        
        // Prevent duplicate additions
        if (isAddingClassroom) {
            console.log('Already adding classroom, ignoring request');
            return;
        }
        
        var button = $('#add-classroom-btn');
        
        if (button.prop('disabled') || button.hasClass('adding')) {
            console.log('Button disabled or already adding, ignoring request');
            return;
        }
        
        isAddingClassroom = true;
        button.prop('disabled', true).addClass('adding').text('Adding...');
        
        console.log('Starting to add classroom...');

        var ajaxData = {
            action: 'add_classroom_to_cart'
        };
        
        var nonce = getClassroomNonce();
        if (nonce) {
            ajaxData.nonce = nonce;
        } else {
            console.error('No nonce available, attempting to get fresh nonce...');
            
            // Try to get fresh nonce
            getFreshNonce(function(freshNonce) {
                if (freshNonce) {
                    ajaxData.nonce = freshNonce;
                    performAddRequest();
                } else {
                    isAddingClassroom = false;
                    button.prop('disabled', false).removeClass('adding').text('Add Another Classroom');
                    alert('Session error. Please refresh the page and try again.');
                }
            });
            return;
        }

        performAddRequest();
        
        function performAddRequest() {
            $.ajax({
                url: getAjaxUrl(),
                type: 'POST',
                data: ajaxData,
                timeout: 10000, // 10 second timeout
                success: function(response) {
                    console.log('Add classroom response:', response);
                    if (response.success) {
                        var newClassroomName = 'Classroom ' + (classroomCounter + 1);
                        addClassroomToList(newClassroomName, response.data.cart_key);
                        $(document.body).trigger('update_checkout');
                        console.log('Classroom added successfully');
                    } else {
                        console.error('Add classroom failed:', response.data);
                        
                        // Check if it's a session error
                        if (response.data && response.data.message && 
                            response.data.message.toLowerCase().includes('security check failed')) {
                            console.log('Session error detected, attempting retry with fresh nonce...');
                            
                            // Get fresh nonce and retry
                            getFreshNonce(function(freshNonce) {
                                if (freshNonce) {
                                    ajaxData.nonce = freshNonce;
                                    performAddRequest();
                                } else {
                                    alert('Session error. Please refresh the page and try again.');
                                }
                            });
                            return;
                        }
                        
                        alert('Error: ' + (response.data.message || 'Failed to add classroom'));
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Add classroom AJAX error:', error);
                    
                    // Check if it's a session/nonce error and retry
                    if ((xhr.status === 403 || xhr.status === 401)) {
                        console.log('Session error detected, attempting retry with fresh nonce...');
                        
                        // Get fresh nonce and retry
                        getFreshNonce(function(freshNonce) {
                            if (freshNonce) {
                                ajaxData.nonce = freshNonce;
                                performAddRequest();
                            } else {
                                alert('Session error. Please refresh the page and try again.');
                            }
                        });
                        return;
                    }
                    
                    if (!handleAjaxError(xhr, status, error, 'add_classroom_to_cart')) {
                        alert('Error: Failed to add classroom. Please try again or refresh the page.');
                    }
                },
                complete: function() {
                    console.log('Add classroom request completed');
                    isAddingClassroom = false;
                    setTimeout(function() {
                        button.prop('disabled', false).removeClass('adding').text('Add Another Classroom');
                    }, 1000); // Longer delay to prevent rapid clicking
                }
            });
        }
    }

    // Add classroom button handler with better debouncing
    $(document).on('click', '#add-classroom-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        console.log('Add classroom button clicked');
        
        // Additional check to prevent multiple clicks
        if (isAddingClassroom) {
            console.log('Already adding classroom, ignoring click');
            return false;
        }
        
        // Call directly without debounce for better control
        addNewClassroom();
        return false;
    });

    // Function to refresh checkout data and get fresh nonces
    function refreshCheckoutData(callback) {
        console.log('Refreshing checkout data...');
        
        // Trigger checkout update which should refresh nonces
        $(document.body).trigger('update_checkout');
        
        // Wait for the update to complete
        setTimeout(function() {
            console.log('Checkout data refreshed');
            if (callback && typeof callback === 'function') {
                callback();
            }
        }, 2000);
    }

    // Remove classroom button handler
    $(document).on('click', '.remove-classroom-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        console.log('Remove classroom button clicked');
        
        // Prevent duplicate removals
        if (isRemovingClassroom) {
            console.log('Already removing classroom, ignoring click');
            return false;
        }
        
        var classroomId = $(this).data('classroom-id');
        var classroomItem = $('[data-classroom-id="' + classroomId + '"]');
        var cartKey = cartItemKeys[classroomId] || classroomItem.data('cart-key');
        
        console.log('Removing classroom:', classroomId, 'with cart key:', cartKey);
        
        if (!cartKey) {
            // If no cart key, just remove from UI
            console.log('No cart key, removing from UI only');
            classroomItem.remove();
            return false;
        }

        removeClassroomFromCart(classroomId, cartKey, $(this));
        return false;
    });

    // Function to remove classroom from cart with retry logic
    function removeClassroomFromCart(classroomId, cartKey, button, retryCount = 0) {
        if (retryCount >= 2) {
            console.error('Max retry attempts reached for removing classroom');
            isRemovingClassroom = false;
            button.prop('disabled', false).text('Remove');
            alert('Unable to remove classroom. Please refresh the page and try again.');
            return;
        }
        
        button.prop('disabled', true).text('Removing...');
        isRemovingClassroom = true;

        var ajaxData = {
            action: 'remove_classroom_from_cart',
            cart_item_key: cartKey
        };
        
        var nonce = getClassroomNonce();
        if (nonce) {
            ajaxData.nonce = nonce;
        } else {
            console.error('No nonce available, attempting to get fresh nonce...');
            
            // Try to get fresh nonce
            getFreshNonce(function(freshNonce) {
                if (freshNonce) {
                    ajaxData.nonce = freshNonce;
                    performRemoveRequest();
                } else {
                    isRemovingClassroom = false;
                    button.prop('disabled', false).text('Remove');
                    alert('Session error. Please refresh the page and try again.');
                }
            });
            return;
        }

        performRemoveRequest();
        
        function performRemoveRequest() {
            console.log('Sending remove request with data:', ajaxData);

            $.ajax({
                url: getAjaxUrl(),
                type: 'POST',
                data: ajaxData,
                timeout: 15000, // 15 second timeout
                success: function(response) {
                    console.log('Remove classroom response:', response);
                    if (response.success) {
                        var classroomItem = $('[data-classroom-id="' + classroomId + '"]');
                        classroomItem.remove();
                        delete cartItemKeys[classroomId];
                        
                        // Handle empty cart state
                        if (response.data && response.data.cart_empty) {
                            // Handle empty cart state - maybe redirect or refresh checkout
                            $('body').trigger('wc_fragments_refresh');
                            // Small delay before allowing WooCommerce to update
                            setTimeout(function() {
                                $('body').trigger('update_checkout');
                            }, 200);
                        }
                        
                        // Update checkout totals
                        $(document.body).trigger('update_checkout');
                        
                        // Update the hidden billing_classroom_name field with the first remaining classroom name
                        var firstClassroomName = $('.classroom-name-input').first().val();
                        if (firstClassroomName) {
                            $('#billing_classroom_name').val(firstClassroomName);
                        } else {
                            $('#billing_classroom_name').val('');
                        }
                        console.log('Classroom removed successfully');
                    } else {
                        console.error('Remove classroom failed:', response.data);
                        
                        // Check if it's a session error
                        if (response.data && response.data.message && 
                            response.data.message.toLowerCase().includes('security check failed')) {
                            console.log('Session error detected, attempting retry with fresh nonce...');
                            
                            // Get fresh nonce and retry
                            getFreshNonce(function(freshNonce) {
                                if (freshNonce) {
                                    removeClassroomFromCart(classroomId, cartKey, button, retryCount + 1);
                                } else {
                                    isRemovingClassroom = false;
                                    button.prop('disabled', false).text('Remove');
                                    alert('Session error. Please refresh the page and try again.');
                                }
                            });
                            return;
                        }
                        
                        isRemovingClassroom = false;
                        button.prop('disabled', false).text('Remove');
                        alert('Error: ' + (response.data.message || 'Failed to remove classroom'));
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Remove classroom AJAX error:', error);
                    
                    // Check if it's a session/nonce error and retry
                    if ((xhr.status === 403 || xhr.status === 401) && retryCount < 1) {
                        console.log('Session error detected, attempting retry with fresh nonce...');
                        
                        // Get fresh nonce and retry
                        getFreshNonce(function(freshNonce) {
                            if (freshNonce) {
                                removeClassroomFromCart(classroomId, cartKey, button, retryCount + 1);
                            } else {
                                isRemovingClassroom = false;
                                button.prop('disabled', false).text('Remove');
                                alert('Session error. Please refresh the page and try again.');
                            }
                        });
                        return;
                    }
                    
                    if (!handleAjaxError(xhr, status, error, 'remove_classroom_from_cart')) {
                        isRemovingClassroom = false;
                        button.prop('disabled', false).text('Remove');
                        alert('Error: Failed to remove classroom. Please try again or refresh the page.');
                    }
                },
                complete: function() {
                    if (retryCount === 0) { // Only reset on the final attempt
                        console.log('Remove classroom request completed');
                        isRemovingClassroom = false;
                    }
                }
            });
        }
    }

    // Update classroom names when they change
    $(document).on('blur', '.classroom-name-input', function() {
        var input = $(this);
        var classroomItem = input.closest('.classroom-item');
        var classroomTitle = classroomItem.find('.classroom-title');
        var newName = input.val().trim();
        
        if (newName) {
            classroomTitle.text(newName);
        }
        
        // Update the hidden billing_classroom_name field with the first classroom name
        var firstClassroomName = $('.classroom-name-input').first().val();
        if (firstClassroomName && firstClassroomName.trim()) {
            $('#billing_classroom_name').val(firstClassroomName.trim());
            console.log('Updated billing_classroom_name via blur to:', firstClassroomName.trim());
        }
    });

    // Initialize classroom manager only if classroom access or school access is pre-selected
    function initializeOnPageLoad() {
        var selectedAccessType = $('input[name="billing_access_type"]:checked').val();
        console.log('Initial access type detected:', selectedAccessType);
        
        // Always show classroom manager by default
        $('#classroom-manager').show();
        $('#billing_classroom_name_field').hide().addClass('hidden-for-manager');
        initializeClassroomManager();
        
        // Ensure the hidden field is populated after initialization
        setTimeout(function() {
            var firstClassroomName = $('.classroom-name-input').first().val();
            if (firstClassroomName && firstClassroomName.trim()) {
                $('#billing_classroom_name').val(firstClassroomName.trim());
                console.log('Initialized billing_classroom_name to:', firstClassroomName.trim());
            } else {
                $('#billing_classroom_name').val('Classroom');
                console.log('Initialized billing_classroom_name to default: Classroom');
            }
        }, 1000);
    }

    // Wait for DOM to be fully loaded, then initialize
    setTimeout(function() {
        initializeOnPageLoad();
    }, 500);

    // Debug: Log when the script loads
    console.log('Checkout script loaded successfully');
    console.log('Ajax URL:', getAjaxUrl());
    console.log('Classroom Nonce:', getClassroomNonce());
    
    // Test if the add classroom button exists with better timing
    setTimeout(function() {
        console.log('Add classroom button exists:', $('#add-classroom-btn').length > 0);
        console.log('Classroom manager visible:', $('#classroom-manager').is(':visible'));
        console.log('Access type selected:', $('input[name="billing_access_type"]:checked').val());
        console.log('Access type fields count:', $('input[name="billing_access_type"]').length);
        console.log('All access type values:', $('input[name="billing_access_type"]').map(function() { return this.value; }).get());
    }, 2000);

    } // End of initializeCheckoutScript function

});