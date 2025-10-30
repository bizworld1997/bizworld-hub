(function($) {
    'use strict';
    $(document).ready(function() {
        // Mentor creation modal logic (multi-step)
        // Open modal
        $('#add-mentor-btn').on('click', function () {
            $('#add-mentor-modal').show();
        });
        
    $('.ajax-remove-mentor').on('click', function () {
        var container = $(this).closest('.mentor-actions');
        var mentorId = container.data('id');
        var cohortId = container.data('cohorts-id');
        var nonce = (typeof bzwMentor !== 'undefined' ? bzwMentor.nonces && bzwMentor.nonces.delete_mentor : '');

        if (!mentorId || !cohortId || !nonce) {
            Swal.fire('Error', 'Missing data to delete mentor.', 'error');
            return;
        }

        Swal.fire({
            title: 'Are you sure?',
            text: "This action cannot be undone.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: ajaxurl, 
                    method: 'POST',
                    dataType: 'json',
                    data: {
                        action: 'delete_mentor',
                        mentor_id: mentorId,
                        cohort_id: cohortId,
                        nonce: nonce
                    },
                    success: function (response) {
                        if (response.success) {
                            Swal.fire('Deleted!', response.data, 'success');
                            container.closest(".bzw-mentor-card").remove();
                        } else {
                            Swal.fire('Error', response.data || 'Error deleting mentor', 'error');
                        }
                        setTimeout(() => {
                            window.location.reload();
                        }, 2500);
                    },
                    error: function () {
                        Swal.fire('Error', 'Something went wrong. Please try again.', 'error');
                    }
                });
            }
        });
    });

    // Copy Password to Clipboard
        $('.copy-button').on('click', function(e) {
            e.preventDefault();

            const input = $(this).closest('.password-toggle').find('.copy-target')[0];
            input.select();
            input.setSelectionRange(0, 99999); // for mobile support
        try {
            document.execCommand('copy');
            const feedback = $(this).data('feedback') || 'Copied!';
            $(this).attr('data-balloon', feedback);
        } catch (err) {
            alert('Failed to copy');
        }
        });

        $('.bb-hide-pw').on('click', function(e) {
            e.preventDefault();

            const input = $(this).closest('.password-toggle').find('.copy-target');
            const type = input.attr('type') === 'password' ? 'text' : 'password';
            input.attr('type', type);

            $(this).find('.bb-icon').toggleClass('bb-icon-eye-small bb-icon-eye-slash-small');

            const newBalloon = type === 'password' 
                ? 'Click to view the password'
                : 'Click to hide the password';
            $(this).attr('data-balloon', newBalloon);
        });






        // Close modal
        $('.cancel-modal').on('click', function() {
            $('#add-mentor-modal').hide();
        });

        // Step navigation
        $('#mentor-create-new-btn').on('click', function() {
            $('#mentor_search_step').hide();
            $('#mentor_details_step').show();
            $('#mentor-progressbar li').eq(1).addClass('active');
        });
        
        $('.next-step').on('click', function() {
            $('#mentor_details_step').hide();
            $('#mentor_credentials_step').show();
            $('#mentor-progressbar li').eq(2).addClass('active');
        });
        
        $('.prev-step').on('click', function() {
            if ($('#mentor_credentials_step').is(':visible')) {
                $('#mentor_credentials_step').hide();
                $('#mentor_details_step').show();
                $('#mentor-progressbar li').eq(2).removeClass('active');
            } else {
                $('#mentor_details_step').hide();
                $('#mentor_search_step').show();
                $('#mentor-progressbar li').eq(1).removeClass('active');
            }
        });

        // Password generator
        $('#generate-mentor-password').on('click', function() {
            $('#mentor_password').val(Math.random().toString(36).slice(-8));
        });

        // User search (AJAX)
        $('#mentor-search-input').on('input', function() {
            var search = $(this).val();
            if (search.length < 3) {
                $('#mentor-search-results').empty();
                return;
            }
            $.ajax({
                url: (typeof bzwMentor !== 'undefined' ? bzwMentor.ajaxurl : ajaxurl),
                type: 'POST',
                data: {
                    action: 'bzw_search_users',
                    term: search
                },
                success: function(response) {
                    var html = '';
                    if (response.success && response.data.length) {
                        response.data.forEach(function(user) {
                            html += '<div class="mentor-search-result">' +
                                '<span>' + user.display_name + ' (' + user.user_email + ')</span>' +
                                '<button class="button assign-mentor-btn" data-user-id="' + user.ID + '">Assign as Mentor</button>' +
                                '</div>';
                        });
                    } else {
                        html = '<div class="no-results">No users found.</div>';
                    }
                    $('#mentor-search-results').html(html);
                }
            });
        });

        // Assign existing user as mentor
        $(document).on('click', '.assign-mentor-btn', function(e) {
            e.preventDefault();
            e.stopPropagation();
            var userId = $(this).data('user-id');
            var cohort_id = (typeof bzwMentor !== 'undefined' ? bzwMentor.cohort_id : '');
            var nonce = (typeof bzwMentor !== 'undefined' ? bzwMentor.nonces && bzwMentor.nonces.create_mentor : '');
            
            $.ajax({
                url: (typeof bzwMentor !== 'undefined' ? bzwMentor.ajaxurl : ajaxurl),
                type: 'POST',
                data: {
                    action: 'assign_existing_mentor',
                    security: nonce,
                    cohort_id: cohort_id,
                    user_id: userId
                },
                success: function(response) {
                    if (response.success) {
                        alert('Mentor assigned successfully!');
                        location.reload();
                    } else {
                        alert((response.data && response.data.message) || 'Failed to assign mentor.');
                        if (response.data && response.data.debug) {
                            console.log('Debug:', response.data.debug);
                        }
                    }
                },
                error: function() {
                    alert('AJAX error assigning mentor.');
                }
            });
        });

        // Create new mentor (final step)
        $('#add-mentor-form').on('submit', function(e) {
            if (!$('#mentor_credentials_step').is(':visible')) {
                e.preventDefault();
                return false;
            }
            e.preventDefault();
            
            var cohort_id = (typeof bzwMentor !== 'undefined' ? bzwMentor.cohort_id : '');
            var nonce = (typeof bzwMentor !== 'undefined' ? bzwMentor.nonces && bzwMentor.nonces.create_mentor : '');
            var firstName = $('#mentor_firstname').val();
            var lastName = $('#mentor_lastname').val();
            var email = $('#mentor_email').val();
            var password = $('#mentor_password').val();
            
            $.ajax({
                url: (typeof bzwMentor !== 'undefined' ? bzwMentor.ajaxurl : ajaxurl),
                type: 'POST',
                data: {
                    action: 'create_mentor',
                    security: nonce,
                    payload: 'create_mentor_payload',
                    cohort_id: cohort_id,
                    MentorFirstName: firstName,
                    MentorLastName: lastName,
                    MentorEmail: email,
                    MentorPassword: password
                },
                success: function(response) {
                    if (response.success) {
                        alert('Mentor created successfully!');
                        location.reload();
                    } else {
                        alert((response.data && response.data.message) || 'Failed to create mentor.');
                        if (response.data && response.data.debug) {
                            console.log('Debug:', response.data.debug);
                        }
                    }
                },
                error: function() {
                    alert('AJAX error creating mentor.');
                }
            });
        });

        // Handle mentor business assignments
        $(document).on('click', '.bzw-mentor-action', function() {
            var $button = $(this);
            var mentorId = $button.data('mentor-id');
            var businessId = $('#business-mentors-modal').data('business-id');
            var isRemoving = $button.hasClass('remove-mentor');
            
            $button.prop('disabled', true);
            $('#mentor-action-loading').show();
            $('#mentor-list-container').hide();

            $.ajax({
                url: (typeof bzwMentor !== 'undefined' ? bzwMentor.ajaxurl : ajaxurl),
                type: 'POST',
                data: {
                    action: isRemoving ? 'remove_mentor_from_business' : 'assign_mentor_to_business',
                    nonce: (typeof bzwMentor !== 'undefined' ? bzwMentor.nonces && bzwMentor.nonces.manage_mentor_businesses : ''),
                    business_id: businessId,
                    mentor_id: mentorId,
                },
                success: function(response) {
                    $('#mentor-action-loading').hide();
                    $('#mentor-list-container').show();
                    if (response.success) {
                        // alert(response.data.message);
                        if (isRemoving) {
                            $button.removeClass('remove-mentor').addClass('add-mentor')
                                  .text('+')
                                  .attr('title', 'Add Mentor');
                        } else {
                            $button.removeClass('add-mentor').addClass('remove-mentor')
                                  .text('×')
                                  .attr('title', 'Remove Mentor');
                        }
                        // window.location.reload();
                    } else {
                        alert(response.data.message || 'Operation failed');
                    }
                },
                error: function () {
                    $('#mentor-action-loading').hide();
                    $('#mentor-list-container').show();
                    alert('An error occurred. Please try again.');
                },
                complete: function () {
                    $('#mentor-action-loading').hide();
                    $('#mentor-list-container').show();
                    $button.prop('disabled', false);
                }
            });
        });

        // Show modal when Manage button is clicked

    $('.manage-business-btn').on('click', function() {
        var businessId = $(this).data('business-id');
        var businessName = $(this).data('business-name');
        
        // Set business name in modal
        $('#modal-business-name').text(businessName);
        
        // Show loading state
        $('#mentor-loading').show();
        $('#mentor-list-container').hide();
        
        // Store business ID for later use
        $('#business-mentors-modal').data('business-id', businessId);
        
        $('.bzw-mentor-action').each(function() {
            $(this).removeClass('remove-mentor').addClass('add-mentor')
                  .text('+')
                  .attr('title', 'Add Mentor');
        });
        
        // Show modal
        $('#business-mentors-modal').show();
        
        // Get current mentors for this business
        $.ajax({
            url: (typeof bzwMentor !== 'undefined' ? bzwMentor.ajaxurl : ajaxurl),
            type: 'POST',
            data: {
                action: 'bzw_get_business_mentors',
                nonce: (typeof bzwMentor !== 'undefined' ? bzwMentor.nonces && bzwMentor.nonces.manage_mentor_businesses : ''),
                business_id: businessId,
                cohort_id: (typeof bzwMentor !== 'undefined' ? bzwMentor.cohort_id : '')
            },
            success: function(response) {
                if (response.success) {
                    // Uncheck all mentors first
                    $('.mentor-checkbox').prop('checked', false);
                    
                    var currentMentors = [];
                    // Check mentors assigned to this business and populate currentMentors
                    if (response.data && response.data.length > 0) {
                        $.each(response.data, function(index, mentorId) {
                            // Find the corresponding button and update its state to 'remove'
                            $('.bzw-mentor-action[data-mentor-id="' + mentorId + '"]')
                                .removeClass('add-mentor')
                                .addClass('remove-mentor')
                                .text('×')
                                .attr('title', 'Remove Mentor');
                            currentMentors.push(parseInt(mentorId));
                        });
                    }
                    
                    // Store current mentors on the modal for later use
                    $('#business-mentors-modal').data('current-mentors', currentMentors);

                    // Hide loading, show mentor list
                    $('#mentor-loading').hide();
                    $('#mentor-list-container').show();
                } else {
                    alert(response.data || 'Error loading mentors.');
                }
            },
            error: function() {
                alert('An error occurred loading mentors. Please try again.');
            }
        });
    });
        
        // Close modal when X is clicked
        $('.business-modal-close, #cancel-business-mentors').on('click', function() {
            $('#business-mentors-modal').hide();
        });
    });

})(jQuery); 