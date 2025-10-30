jQuery(document).ready(function($) {
    $(".bzw-admin-toggle").on("change", function() {
        var $toggle = $(this);
        var quizId = $toggle.data("quiz-id");
        var status = $toggle.is(":checked") ? "enabled" : "disabled";
        var $quizCard = $toggle.closest('.bzw-bc-card');
        
        // Add loading state
        $toggle.prop('disabled', true);
        $toggle.closest('.bzw-admin-toggle-wrapper').addClass('is-loading');
        
        $.ajax({
            url: quiz_toggle_ajax.ajax_url,
            type: "POST",
            data: {
                action: "toggle_quiz_status",
                quiz_id: quizId,
                status: status,
                nonce: quiz_toggle_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    // Update UI to reflect new status
                    if (status === "disabled") {
                        $quizCard.addClass('bzw-quiz-disabled');
                        $('.bzw-admin-notice', $quizCard).show();
                    } else {
                        $quizCard.removeClass('bzw-quiz-disabled');
                        $('.bzw-admin-notice', $quizCard).remove();
                    }
                    
                    // Show success message with SweetAlert2
                    Swal.fire({
                        title: 'Success!',
                        text: response.data.message || "Quiz status updated successfully!",
                        icon: 'success',
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#0e0f53'
                    });
                    
                    // Remove loading state
                    $toggle.prop('disabled', false);
                    $toggle.closest('.bzw-admin-toggle-wrapper').removeClass('is-loading');
                } else {
                    // Show error message with SweetAlert2
                    Swal.fire({
                        title: 'Error!',
                        text: response.data.message || "Error updating quiz status",
                        icon: 'error',
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#0e0f53'
                    });
                    
                    // Revert toggle on error
                    $toggle.prop("checked", !$toggle.is(":checked"));
                    
                    // Remove loading state
                    $toggle.prop('disabled', false);
                    $toggle.closest('.bzw-admin-toggle-wrapper').removeClass('is-loading');
                }
            },
            error: function() {
                // Show error message with SweetAlert2
                Swal.fire({
                    title: 'Error!',
                    text: "Error updating quiz status. Please try again.",
                    icon: 'error',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#0e0f53'
                });
                
                // Revert toggle on error
                $toggle.prop("checked", !$toggle.is(":checked"));
                
                // Remove loading state
                $toggle.prop('disabled', false);
                $toggle.closest('.bzw-admin-toggle-wrapper').removeClass('is-loading');
            }
        });
    });
}); 