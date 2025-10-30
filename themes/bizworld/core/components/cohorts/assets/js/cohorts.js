// jQuery(document).ready(function($) {
//     'use strict';

//     // Handle business member addition
//     $('.add-business-member').on('click', function() {
//         var $button = $(this);
//         var businessId = $button.data('business-id');
//         var nonce = $button.data('nonce');

//         // Show member selection modal
//         showMemberSelectionModal(businessId, nonce);
//     });

//     // Function to show notices
//     function showNotice(type, message) {
//         var $notice = $('<div class="notice notice-' + type + ' is-dismissible"><p>' + message + '</p></div>');
//         $('.business-group-content').prepend($notice);

//         // Auto-dismiss after 5 seconds
//         setTimeout(function() {
//             $notice.fadeOut(function() {
//                 $(this).remove();
//             });
//         }, 5000);
//     }

//     // Function to show member selection modal
//     function showMemberSelectionModal(businessId, nonce) {
//         // Create modal HTML
//         var modalHtml = `
//             <div class="member-selection-modal">
//                 <div class="modal-content">
//                     <span class="close">&times;</span>
//                     <h2>Create Business and Assign Student</h2>
//                     <div class="business-name-input">
//                         <label for="business-name">Business Name:</label>
//                         <input type="text" id="business-name" placeholder="Enter business name" required>
//                     </div>
//                     <div class="member-search">
//                         <label for="member-search-input">Search Students:</label>
//                         <input type="text" id="member-search-input" placeholder="Search students..." class="member-search-input">
//                     </div>
//                     <div class="member-list">
//                         <p>Loading students...</p>
//                     </div>
//                     <div class="modal-actions">
//                         <button type="button" class="button assign-student" disabled>Create Business & Assign Student</button>
//                     </div>
//                 </div>
//             </div>
//         `;

//         // Add modal to page
//         $('body').append(modalHtml);

//         // Load students
//         loadStudents(businessId, nonce);

//         // Handle modal close
//         $('.member-selection-modal .close').on('click', function() {
//             $('.member-selection-modal').remove();
//         });

//         // Handle student search
//         $('.member-search-input').on('input', function() {
//             var searchTerm = $(this).val().toLowerCase();
//             $('.member-list .member-item').each(function() {
//                 var studentName = $(this).text().toLowerCase();
//                 $(this).toggle(studentName.includes(searchTerm));
//             });
//         });

//         // Handle student selection and business name input
//         $(document).on('change', '.member-list input[type="radio"], #business-name', function() {
//             var hasSelection = $('.member-list input[type="radio"]:checked').length > 0;
//             var hasBusinessName = $('#business-name').val().trim().length > 0;
//             $('.assign-student').prop('disabled', !(hasSelection && hasBusinessName));
//         });

//         // Handle assign student
//         $('.assign-student').on('click', function() {
//             var $button = $(this);
//             var selectedStudent = $('.member-list input[type="radio"]:checked').val();
//             var businessName = $('#business-name').val().trim();

//             if (!businessName) {
//                 showNotice('error', 'Please enter a business name');
//                 return;
//             }

//             $button.prop('disabled', true).text('Creating Business...');

//             $.ajax({
//                 url: bzwCohorts.ajaxurl,
//                 type: 'POST',
//                 data: {
//                     action: 'bzw_create_business',
//                     security: nonce,
//                     cohort_id: businessId, // This is actually the cohort ID
//                     business_name: businessName,
//                     business_student: selectedStudent
//                 },
//                 success: function(response) {
//                     if (response.success) {
//                         showNotice('success', 'Student assigned successfully');
//                         $('.member-selection-modal').remove();
//                         // Reload the page to show new assignment
//                         location.reload();
//                     } else {
//                         showNotice('error', response.data || 'Failed to assign student');
//                         $button.prop('disabled', false).text('Assign Selected Student');
//                     }
//                 },
//                 error: function(xhr, status, error) {
//                     console.error('Error:', error);
//                     showNotice('error', 'An error occurred while assigning student');
//                     $button.prop('disabled', false).text('Assign Selected Student');
//                 }
//             });
//         });
//     }

//     // Function to load students
//     function loadStudents(businessId, nonce) {
//         $.ajax({
//             url: bzwCohorts.ajaxurl,
//             type: 'POST',
//             data: {
//                 action: 'bzw_get_available_students',
//                 security: nonce,
//                 business_id: businessId
//             },
//             success: function(response) {
//                 if (response.success) {
//                     var studentsHtml = '';
//                     response.data.forEach(function(student) {
//                         studentsHtml += `
//                             <div class="member-item">
//                                 <label>
//                                     <input type="radio" name="student" value="${student.id}">
//                                     ${student.name}
//                                 </label>
//                             </div>
//                         `;
//                     });
//                     $('.member-list').html(studentsHtml);
//                 } else {
//                     $('.member-list').html('<p>Failed to load students</p>');
//                 }
//             },
//             error: function() {
//                 $('.member-list').html('<p>Failed to load students</p>');
//             }
//         });
//     }

//     // Mentor creation modal logic (multi-step)
//     jQuery(document).ready(function($) {
//         // Open modal
//         $('#add-mentor-btn').on('click', function () {
//             console.log('add-mentor-btn clicked');
//             $('#add-mentor-modal').show();
//         });
//         // Close modal
//         $('.cancel-modal').on('click', function() {
//             $('#add-mentor-modal').hide();
//         });

//         // Step navigation
//         $('#mentor-create-new-btn').on('click', function() {
//             $('#mentor_search_step').hide();
//             $('#mentor_details_step').show();
//             $('#mentor-progressbar li').eq(1).addClass('active');
//         });
//         $('.next-step').on('click', function() {
//             $('#mentor_details_step').hide();
//             $('#mentor_credentials_step').show();
//             $('#mentor-progressbar li').eq(2).addClass('active');
//         });
//         $('.prev-step').on('click', function() {
//             if ($('#mentor_credentials_step').is(':visible')) {
//                 $('#mentor_credentials_step').hide();
//                 $('#mentor_details_step').show();
//                 $('#mentor-progressbar li').eq(2).removeClass('active');
//             } else {
//                 $('#mentor_details_step').hide();
//                 $('#mentor_search_step').show();
//                 $('#mentor-progressbar li').eq(1).removeClass('active');
//             }
//         });

//         // Password generator
//         $('#generate-mentor-password').on('click', function() {
//             $('#mentor_password').val(Math.random().toString(36).slice(-8));
//         });

//         // User search (AJAX)
//         $('#mentor-search-input').on('input', function() {
//             var search = $(this).val();
//             if (search.length < 3) {
//                 $('#mentor-search-results').empty();
//                 return;
//             }
//             $.ajax({
//                 url: typeof bzwCohorts !== 'undefined' ? bzwCohorts.ajaxurl : ajaxurl,
//                 type: 'POST',
//                 data: {
//                     action: 'bzw_search_users',
//                     term: search
//                 },
//                 success: function(response) {
//                     var html = '';
//                     if (response.success && response.data.length) {
//                         response.data.forEach(function(user) {
//                             html += '<div class="mentor-search-result">' +
//                                 '<span>' + user.display_name + ' (' + user.user_email + ')</span>' +
//                                 '<button class="button assign-mentor-btn" data-user-id="' + user.ID + '">Assign as Mentor</button>' +
//                                 '</div>';
//                         });
//                     } else {
//                         html = '<div class="no-results">No users found.</div>';
//                     }
//                     $('#mentor-search-results').html(html);
//                 }
//             });
//         });

//         // Assign existing user as mentor
//         $(document).on('click', '.assign-mentor-btn', function(e) {
//             e.preventDefault();
//             e.stopPropagation(); // Prevent form submission
//             var userId = $(this).data('user-id');
//             var cohort_id = typeof bzwCohorts !== 'undefined' ? bzwCohorts.cohort_id : '';
//             var nonce = typeof bzwCohorts !== 'undefined' ? bzwCohorts.nonces && bzwCohorts.nonces.create_mentor : '';
//             $.ajax({
//                 url: typeof bzwCohorts !== 'undefined' ? bzwCohorts.ajaxurl : ajaxurl,
//                 type: 'POST',
//                 data: {
//                     action: 'assign_existing_mentor',
//                     security: nonce,
//                     cohort_id: cohort_id,
//                     user_id: userId
//                 },
//                 success: function(response) {
//                     if (response.success) {
//                         alert('Mentor assigned successfully!');
//                         location.reload();
//                     } else {
//                         alert((response.data && response.data.message) || 'Failed to assign mentor.');
//                         if (response.data && response.data.debug) {
//                             console.log('Debug:', response.data.debug);
//                         }
//                     }
//                 },
//                 error: function() {
//                     alert('AJAX error assigning mentor.');
//                 }
//             });
//         });

//         // Create new mentor (final step)
//         $('#add-mentor-form').on('submit', function(e) {
//             // Only submit if on the credentials step
//             if (!$('#mentor_credentials_step').is(':visible')) {
//                 e.preventDefault();
//                 return false;
//             }
//             e.preventDefault();
//             var cohort_id = typeof bzwCohorts !== 'undefined' ? bzwCohorts.cohort_id : '';
//             var nonce = typeof bzwCohorts !== 'undefined' ? bzwCohorts.nonces && bzwCohorts.nonces.create_mentor : '';
//             var firstName = $('#mentor_firstname').val();
//             var lastName = $('#mentor_lastname').val();
//             var email = $('#mentor_email').val();
//             var password = $('#mentor_password').val();
//             $.ajax({
//                 url: typeof bzwCohorts !== 'undefined' ? bzwCohorts.ajaxurl : ajaxurl,
//                 type: 'POST',
//                 data: {
//                     action: 'create_mentor',
//                     security: nonce,
//                     payload: 'create_mentor_payload',
//                     cohort_id: cohort_id,
//                     MentorFirstName: firstName,
//                     MentorLastName: lastName,
//                     MentorEmail: email,
//                     MentorPassword: password
//                 },
//                 success: function(response) {
//                     if (response.success) {
//                         alert('Mentor created successfully!');
//                         location.reload();
//                     } else {
//                         alert((response.data && response.data.message) || 'Failed to create mentor.');
//                         if (response.data && response.data.debug) {
//                             console.log('Debug:', response.data.debug);
//                         }
//                     }
//                 },
//                 error: function() {
//                     alert('AJAX error creating mentor.');
//                 }
//             });
//         });
//     });
// }); 