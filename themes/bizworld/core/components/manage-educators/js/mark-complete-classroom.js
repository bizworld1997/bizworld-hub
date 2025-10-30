/**
 * Mark/Unmark Complete for Classroom functionality
 * 
 * This script handles the click event for the "Mark Complete for Classroom" and 
 * "Unmark as Complete for Classroom" buttons that appear for educators and group organizers.
 * Allows educators to mark/unmark any lesson as complete for the classroom without restrictions.
 */
(function($) {
    $(document).ready(function() {
        // Check if the mark complete button is disabled and enable it for educators
        $('.learndash_mark_complete_button').each(function() {
            if (($(this).hasClass('mark-complete-classroom-button') || $(this).hasClass('unmark-complete-classroom-button')) && $(this).prop('disabled')) {
                $(this).prop('disabled', false);
                $(this).removeClass('disabled');
            }
        });
        
        // Intercept the mark/unmark complete button click
        $(document).on('click', '.mark-complete-classroom-button, .unmark-complete-classroom-button', function(e) {
            e.preventDefault();
            
            var isUnmark = $(this).hasClass('unmark-complete-classroom-button');
            var isComplete = $(this).data('is-complete') === 'true' || $(this).data('is-complete') === true;
            
            // Get data
            var courseId = $(this).data('course-id');
            var groupId = $(this).data('group-id');
            var ldGroupId = $(this).data('ld-group-id');
            var lessonId;
            var contentType;
            
            // Check if we're using the form button or our custom button
            var $form = $(this).closest('form');
            if ($form.length) {
                // This is the button inside a form (lesson steps)
                lessonId = $form.find('input[name="post"]').val();
                // Get content type from data attribute or default to 'step'
                contentType = $(this).data('content-type') || 'step';
            } else {
                // This is our custom button added directly to the lesson page
                lessonId = $(this).data('lesson-id');
                // Get content type from data attribute or default to 'lesson'
                contentType = $(this).data('content-type') || 'lesson';
            }
            
            if (!courseId || !groupId || !lessonId || !contentType) {
                console.error('Missing required data for mark/unmark complete', {
                    'Course ID': courseId,
                    'Group ID': groupId,
                    'Content ID': lessonId,
                    'Content Type': contentType
                });
                return;
            }
            
            // Determine action and messages
            var action = isUnmark || isComplete ? 'unmark_complete_for_classroom' : 'mark_complete_for_classroom';
            var confirmMessage = isUnmark || isComplete ? 
                MarkCompleteData.unmark_confirm_message : 
                MarkCompleteData.confirm_message;
            var successMessage = isUnmark || isComplete ? 
                MarkCompleteData.unmark_success_message : 
                MarkCompleteData.success_message;
            
            // Confirm before proceeding using SweetAlert
            Swal.fire({
                title: 'Confirm',
                text: confirmMessage,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes, proceed',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Send AJAX request
                    $.ajax({
                        url: MarkCompleteData.ajax_url,
                        type: 'POST',
                        data: {
                            action: action,
                            security: MarkCompleteData.nonce,
                            course_id: courseId,
                            lesson_id: lessonId,
                            group_id: groupId,
                            ld_group_id: ldGroupId,
                            content_type: contentType
                        },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                title: 'Success',
                                text: successMessage,
                                icon: 'success',
                                confirmButtonText: 'OK'
                            }).then(() => {
                                // Update button text and class based on new state
                                var $button = $(e.target);
                                if (action === 'mark_complete_for_classroom') {
                                    // Changed to marked complete
                                    $button.removeClass('mark-complete-classroom-button')
                                           .addClass('unmark-complete-classroom-button')
                                           .attr('data-is-complete', 'true')
                                           .text('Unmark as Complete for Classroom');
                                } else {
                                    // Changed to unmarked
                                    $button.removeClass('unmark-complete-classroom-button')
                                           .addClass('mark-complete-classroom-button')
                                           .attr('data-is-complete', 'false')
                                           .text('Mark Complete for Classroom');
                                }
                                
                                // If this is part of a form, submit the form to handle normal completion flow
                                if ($form.length && action === 'mark_complete_for_classroom') {
                                    // Enable the form submit if it's disabled
                                    $form.find('input[type="submit"]').prop('disabled', false);
                                    $form.submit();
                                } else {
                                    // Reload the page to reflect changes (for MC indicators)
                                    window.location.reload();
                                }
                            });
                            
                            // Log the completion data
                            console.log((action === 'mark_complete_for_classroom' ? 'Marked' : 'Unmarked') + ' complete for classroom:', {
                                'Course ID': courseId,
                                'Content ID': lessonId,
                                'Content Type': contentType,
                                'BuddyBoss Group ID': groupId,
                                'LearnDash Group ID': ldGroupId,
                                'Action': action,
                                'User ID': MarkCompleteData.user_id,
                                'Timestamp': new Date().toISOString()
                            });
                        } else {
                            Swal.fire({
                                title: 'Error',
                                text: response.data.message || MarkCompleteData.error_message,
                                icon: 'error',
                                confirmButtonText: 'OK'
                            });
                        }
                    },
                        error: function() {
                            Swal.fire({
                                title: 'Error',
                                text: MarkCompleteData.error_message,
                                icon: 'error',
                                confirmButtonText: 'OK'
                            });
                        }
                    });
                }
            });
        });
    });
})(jQuery);
document.addEventListener("DOMContentLoaded", () => {
  const link = document.querySelector(".ld-course-navigation a.course-entry-link");
  if (link) {
    link.innerHTML = `<span><i class="bb-icon-l bb-icon-angle-left"></i>Back to Classroom</span>`;
    
    // Check if we already have a stored classroom URL
    let classroomUrl = sessionStorage.getItem('classroomReturnUrl');
    
    // If no stored URL and referrer contains 'collections', store it
    if (!classroomUrl && document.referrer && document.referrer.includes('collections')) {
      sessionStorage.setItem('classroomReturnUrl', document.referrer);
      classroomUrl = document.referrer;
    }
    
    // Use stored URL if available, otherwise fallback to referrer
    if (classroomUrl) {
      link.href = classroomUrl;
    } else if (document.referrer) {
      // If still no stored URL, check current referrer for collections
      if (document.referrer.includes('collections')) {
        sessionStorage.setItem('classroomReturnUrl', document.referrer);
        link.href = document.referrer;
      } else {
        link.href = document.referrer;
      }
    }

    // Add click handler to clear storage when returning to classroom
    link.addEventListener('click', (e) => {
      // Clear the stored URL so new group visits can set their own return URL
      sessionStorage.removeItem('classroomReturnUrl');
    });
  }
});
