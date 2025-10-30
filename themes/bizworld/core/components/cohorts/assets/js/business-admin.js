jQuery(document).ready(function($) {
    // Show create business form
    $('#show-create-business').on('click', function() {
        $('#create-business-form').slideDown();
    });

    // Hide create business form
    $('#cancel-create-business').on('click', function() {
        $('#create-business-form').slideUp();
    });

    // Handle create business form submission
    $('#new-business-form').on('submit', function(e) {
        e.preventDefault();
        
        var $form = $(this);
        var $submitButton = $form.find('button[type="submit"]');
        
        // Disable submit button
        $submitButton.prop('disabled', true);
        
        $.ajax({
            url: bzwBusiness.ajaxurl,
            type: 'POST',
            data: {
                action: 'bzw_create_business',
                security: bzwBusiness.nonce,
                cohort_id: bzwBusiness.cohort_id,
                business_name: $('#business_name').val(),
                business_student: $('#business_student').val()
            },
            success: function(response) {
                if (response.success) {
                    // Show success message
                    alert(response.data.message);
                    // Reload page to show new business
                    window.location.reload();
                } else {
                    // Show error message
                    alert(response.data);
                }
            },
            error: function() {
                alert(bzwBusiness.messages.create_error);
            },
            complete: function() {
                // Re-enable submit button
                $submitButton.prop('disabled', false);
            }
        });
    });

    // Handle delete business
    $('.delete-business').on('click', function() {
        var $button = $(this);
        var businessId = $button.data('business-id');
        
        if (confirm(bzwBusiness.messages.confirm_delete)) {
            // Disable button
            $button.prop('disabled', true);
            
            $.ajax({
                url: bzwBusiness.ajaxurl,
                type: 'POST',
                data: {
                    action: 'bzw_delete_business',
                    security: bzwBusiness.nonce,
                    business_id: businessId,
                    cohort_id: bzwBusiness.cohort_id
                },
                success: function(response) {
                    if (response.success) {
                        // Remove business card from DOM
                        $button.closest('.bzw-business-group').fadeOut(400, function() {
                            $(this).remove();
                            
                            // If no businesses left, show message
                            if ($('.bzw-business-group').length === 0) {
                                $('.businesses-grid').html(
                                    '<div class="bp-feedback bp-messages info">' +
                                    '<span class="bp-icon" aria-hidden="true"></span>' +
                                    '<p>' + 'No businesses found for this cohort.' + '</p>' +
                                    '</div>'
                                );
                            }
                        });
                    } else {
                        alert(response.data);
                    }
                },
                error: function() {
                    alert(bzwBusiness.messages.delete_error);
                },
                complete: function() {
                    // Re-enable button
                    $button.prop('disabled', false);
                }
            });
        }
    });
    
    // Business Checkin Admin Features
    
    // Handle View Quiz Results button
    $('.bzw-admin-view-quiz').on('click', function(e) {
        e.preventDefault();
        
        const quizId = $(this).data('quiz-id');
        const quizTitle = $(this).data('quiz-title');
        
        // Show loading indicator
        Swal.fire({
            title: 'Loading Quiz Results',
            text: 'Please wait while we retrieve the quiz data...',
            icon: 'info',
            showConfirmButton: false,
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
        
        // Fetch quiz results via AJAX
        $.ajax({
            url: bzw_business_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'get_quiz_results',
                quiz_id: quizId,
                nonce: bzw_business_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    // Display quiz results in modal
                    Swal.fire({
                        title: quizTitle + ' - Results',
                        html: response.data.content,
                        width: '800px',
                        height: '600px',
                        confirmButtonText: 'Close',
                        confirmButtonColor: '#0e0f53',
                        showCloseButton: true,
                        customClass: {
                            container: 'bzw-swal-container',
                            popup: 'bzw-swal-popup',
                            content: 'bzw-swal-content'
                        },
                        // Add a button to view the checkin directly
                        showHeader: true,
                        header: '<div class="bzw-swal-header-buttons"><a href="' + bzw_business_admin.view_checkin_url + '?quiz_id=' + quizId + '" class="bzw-view-checkin-btn" target="_blank">View Checkin</a></div>',
                    });
                } else {
                    // Show error message
                    Swal.fire({
                        title: 'Error',
                        text: response.data.message || bzw_business_admin.strings.view_quiz_error,
                        icon: 'error',
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#0e0f53'
                    });
                }
            },
            error: function() {
                // Show error message
                Swal.fire({
                    title: 'Error',
                    text: bzw_business_admin.strings.view_quiz_error,
                    icon: 'error',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#0e0f53'
                });
            }
        });
    });
    
    // Handle Download PDF button
    $('.bzw-admin-download-pdf').on('click', function(e) {
        e.preventDefault();
        
        const quizId = $(this).data('quiz-id');
        const quizTitle = $(this).data('quiz-title');
        
        // Show loading indicator
        Swal.fire({
            title: 'Generating PDF',
            text: 'Please wait while we generate the PDF...',
            icon: 'info',
            showConfirmButton: false,
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
        
        // Generate PDF via AJAX
        $.ajax({
            url: bzw_business_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'generate_quiz_pdf',
                quiz_id: quizId,
                nonce: bzw_business_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    // Close loading indicator
                    Swal.close();
                    
                    const pdfData = response.data.pdf_data;
                    const filename = response.data.filename;
                    
                    if (pdfData.startsWith('data:application/pdf')) {
                        // For PDF data
                        // Create a download link and trigger it
                        const downloadLink = document.createElement('a');
                        downloadLink.href = pdfData;
                        downloadLink.download = filename;
                        downloadLink.target = '_blank';
                        
                        // This is necessary for Firefox
                        document.body.appendChild(downloadLink);
                        downloadLink.click();
                        document.body.removeChild(downloadLink);
                        
                        // Show success message
                        Swal.fire({
                            title: 'PDF Generated',
                            text: 'Your PDF is being downloaded.',
                            icon: 'success',
                            timer: 2000,
                            showConfirmButton: false
                        });
                    } else if (pdfData.startsWith('data:text/html')) {
                        // For HTML data (fallback)
                        // Open the HTML in a new tab
                        const htmlWindow = window.open();
                        htmlWindow.document.write(atob(pdfData.replace('data:text/html;base64,', '')));
                        htmlWindow.document.close();
                        
                        // Brief success message
                        Swal.fire({
                            title: 'Success',
                            html: 'The quiz content has been opened in a new tab. Use your browser\'s print function to save as PDF.',
                            icon: 'success',
                            confirmButtonText: 'OK',
                            confirmButtonColor: '#0e0f53'
                        });
                    }
                } else {
                    // Show error message
                    Swal.fire({
                        title: 'Error',
                        text: response.data.message || bzw_business_admin.strings.download_error,
                        icon: 'error',
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#0e0f53'
                    });
                }
            },
            error: function() {
                // Show error message
                Swal.fire({
                    title: 'Error',
                    text: bzw_business_admin.strings.download_error,
                    icon: 'error',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#0e0f53'
                });
            }
        });
    });
});