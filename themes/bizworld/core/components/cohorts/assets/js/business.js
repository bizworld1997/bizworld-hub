(function($) {
    'use strict';

    $(document).ready(function() {
        // Show create business modal
        $('#show-create-business').on('click', function() {
            $('.bzw-create-business-modal').fadeIn(300);
        });

        // Hide create business modal
        $('.bzw-create-business-modal-close, #cancel-create-business').on('click', function() {
            $('.bzw-create-business-modal').fadeOut(300);
            resetForm();
        });

        // Close modal when clicking outside
        $(window).on('click', function(e) {
            if ($(e.target).is('.bzw-create-business-modal')) {
                $('.bzw-create-business-modal').fadeOut(300);
                resetForm();
            }
        });

        // Handle student search
        $('#student_search').on('input', function() {
            var searchTerm = $(this).val().toLowerCase();
            var $studentList = $('#student-search-results');
            var $studentItems = $studentList.find('.bzw-student-item');
            var hasResults = false;

            $studentItems.each(function() {
                var studentName = $(this).find('.bzw-student-name').text().toLowerCase();
                if (studentName.includes(searchTerm)) {
                    $(this).show();
                    hasResults = true;
                } else {
                    $(this).hide();
                }
            });

            $studentList.toggle(hasResults);
        });

        // Handle student selection
        $(document).on('click', '.bzw-select-student', function() {
            var $studentItem = $(this).closest('.bzw-student-item');
            var studentId = $studentItem.data('student-id');
            var studentName = $studentItem.find('.bzw-student-name').text();

            $('#business_student').val(studentId);
            $('.bzw-selected-student-info').text(studentName);
            $('#selected-student').show();
            $('#student-search-results').hide();
            $('#student_search').val('');

            updateSubmitButton();
        });

        // Handle change student button
        $('#change-student').on('click', function() {
            $('#business_student').val('');
            $('.bzw-selected-student-info').text('');
            $('#selected-student').hide();
            $('#student_search').val('').focus();
            updateSubmitButton();
        });

        // Handle business name input
        $('#business_name').on('input', function() {
            updateSubmitButton();
        });

        // Handle create business submission
        $('#submit-create-business').on('click', function() {
            var $button = $(this);
            var businessName = $('#business_name').val();
            var studentId = $('#business_student').val();
            
            if (!businessName || !studentId) {
                return;
            }
            
            $button.prop('disabled', true).text('Creating...');
            
            $.ajax({
                url: (typeof bzwBusiness !== 'undefined' ? bzwBusiness.ajaxurl : ajaxurl),
                type: 'POST',
                data: {
                    action: 'bzw_create_business',
                    security: (typeof bzwBusiness !== 'undefined' && bzwBusiness.nonces ? bzwBusiness.nonces.create_business : ''),
                    business_name: businessName,
                    student_id: studentId,
                    cohort_id: (typeof bzwBusiness !== 'undefined' ? bzwBusiness.cohort_id : '')
                },
                success: function(response) {
                    if (response.success) {
                        $('.bzw-create-business-modal').fadeOut(300);
                        window.location.reload();
                    } else {
                        alert(response.data.message || 'Error creating business');
                        $button.prop('disabled', false).text('Create Business');
                    }
                },
                error: function() {
                    alert('An error occurred creating business');
                    $button.prop('disabled', false).text('Create Business');
                }
            });
        });

        // Function to update submit button state
        function updateSubmitButton() {
            var businessName = $('#business_name').val().trim();
            var studentId = $('#business_student').val();
            $('#submit-create-business').prop('disabled', !(businessName && studentId));
        }

        // Function to reset form
        function resetForm() {
            $('#new-business-form')[0].reset();
            $('#business_student').val('');
            $('.bzw-selected-student-info').text('');
            $('#selected-student').hide();
            $('#student-search-results').hide();
            $('#submit-create-business').prop('disabled', true);
        }

        // Delete business functionality
        $('.delete-business-btn').on('click', function() {
            var businessId = $(this).data('business-id');
            var businessName = $(this).data('business-name');
            var studentId = $(this).data('student-id');
            
            // Set business name in modal
            $('#delete-business-name').text(businessName);
            
            // Store business ID and student ID for later use
            $('#delete-business-modal').data('business-id', businessId);
            $('#delete-business-modal').data('student-id', studentId);
            
            // Show modal
            $('#delete-business-modal').show();
        });
        
        // Close delete modal when X or Cancel is clicked
        $('.business-modal-close, #cancel-delete-business').on('click', function() {
            $('#delete-business-modal').hide();
        });
        
        // Confirm delete business
        $('#confirm-delete-business').on('click', function() {
            var businessId = $('#delete-business-modal').data('business-id');
            var cohortId = (typeof bzwBusiness !== 'undefined' ? bzwBusiness.cohort_id : '');
            var studentId = $('#delete-business-modal').data('student-id');
            
            // Disable delete button while processing
            $(this).prop('disabled', true).text('Deleting...');
            
            // Send delete request
            $.ajax({
                url: (typeof bzwBusiness !== 'undefined' ? bzwBusiness.ajaxurl : ajaxurl),
                type: 'POST',
                data: {
                    action: 'bzw_delete_business',
                    security: (typeof bzwBusiness !== 'undefined' && bzwBusiness.nonces ? bzwBusiness.nonces.delete_business : ''),
                    business_id: businessId,
                    cohort_id: cohortId,
                    student_id: studentId
                },
                success: function(response) {
                    if (response.success) {
                        // Close the modal
                        $('#delete-business-modal').hide();
                        // Reload page to update business list
                        window.location.reload();
                    } else {
                        alert(response.data.message || 'Error deleting business.');
                        // Re-enable delete button
                        $('#confirm-delete-business').prop('disabled', false).text('Delete Business');
                    }
                },
                error: function() {
                    alert('An error occurred. Please try again.');
                    // Re-enable delete button
                    $('#confirm-delete-business').prop('disabled', false).text('Delete Business');
                }
            });
        });
    });

})(jQuery);