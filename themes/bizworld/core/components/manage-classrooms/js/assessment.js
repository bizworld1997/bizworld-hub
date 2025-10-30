jQuery(document).ready(function ($) {

	var group_id, assessmentName, animating;
	
	//Active Button
	/* $(document).on('click', '.update-meta-button', function (event) {
		event.preventDefault();
		event.stopPropagation();
		var button = $(this);
		var quizId = button.data('quiz-id');
		var groupId = button.data('group-id');
		var currentValue = button.data('meta-value');
		var newValue = currentValue === 'yes' ? 'no' : 'yes';
		var nonce = '<?php echo $kwf_ajax_nonce; ?>';

		$.ajax({
			url: ajaxurl,
			type: 'post',
			data: {
				action: 'update_final_quiz_meta',
				quiz_id: quizId,
				group_id: groupId,
				meta_value: newValue,
				nonce: nonce
			},
			success: function (response) {
				if (response.success) {
					button.data('meta-value', newValue);
					button.text(newValue === 'yes' ? 'Disable Quiz' : 'Enable Final Quiz');
					button.closest('.quiz-meta-box').css('background-color', newValue === 'yes' ? '#00A79D' : '#F5F5F5');

					location.reload();
				} else {
					alert('Failed to update meta. Please try again.');
				}
			}
		});
	}); */

	// Click handler for the checkbox
	$('.cb-value').click(function (event) {
		// Prevent the default checkbox behavior since we'll handle it manually
		event.preventDefault();
		event.stopPropagation();

		// Find the parent button and trigger its click event instead
		var mainParent = $(this).parent('.toggle-btn');
		mainParent.trigger('click');
	});

	// Main handler for the toggle button
	$(document).on('click', '#update-assessment-status', function (event) {
		event.preventDefault();
		event.stopPropagation();

		var button = $(this);
		var checkbox = button.find('.cb-value');
		var assessmentId = button.data('assessment-id');
		var security = button.data('security');
		var groupId = button.data('group-id');
		var currentValue = button.data('meta-value');
		var currentbooleanValue = button.data('meta-bool-value');
		var newValue = currentValue === 'yes' ? 'no' : 'yes';
		var newbooleanValue = currentbooleanValue === 1 ? 0 : 0;

		console.log(assessmentId);
		console.log(groupId);
		console.log(currentValue);
		console.log(newbooleanValue)

		// Temporarily toggle the visual state
		if (newValue === 'yes') {
			button.addClass('active');
			button.attr('data-bp-tooltip', MCL_data.disable_this_assessment);
			checkbox.prop('checked', true);
		} else {
			button.removeClass('active');
			button.attr('data-bp-tooltip', MCL_data.enable_this_assessment);
			checkbox.prop('checked', false);
		}

		$.ajax({
			url: ajaxurl,
			type: 'post',
			data: {
				action: 'update_final_assessment_meta',
				assessment_id: assessmentId,
				security: security,
				group_id: groupId,
				meta_value: newValue,
				meta_boolean_value: newbooleanValue,
			},
			success: function (response) {
				if (response.success) {
					// Update the button's data attribute with the new value
					button.data('meta-value', newValue);

					// Display the success message using the response data
					$(document).trigger(
						'bb_trigger_toast_message',
						[
							'',
							'<div>' + response.data.message + '</div>',
							'success',
							null,
							true,
						]
					);
				} else {
					// Revert the visual state on failure
					if (currentValue === 'yes') {
						button.addClass('active');
						checkbox.prop('checked', true);
					} else {
						button.removeClass('active');
						checkbox.prop('checked', false);
					}

					$(document).trigger(
						'bb_trigger_toast_message',
						[
							'',
							'<div>Failed to update meta. Please try again.</div>',
							'error',
							null,
							true,
						]
					);
				}
			},
			error: function () {
				// Revert the visual state on error
				if (currentValue === 'yes') {
					button.addClass('active');
					checkbox.prop('checked', true);
				} else {
					button.removeClass('active');
					checkbox.prop('checked', false);
				}

				$(document).trigger(
					'bb_trigger_toast_message',
					[
						'',
						'<div>Failed to update meta. Please try again.</div>',
						'error',
						null,
						true,
					]
				);
			}
		});
	});

	//Print PDF
	$('.print_pdf').on('click', function (e) {

		var button = $(this);
		var security = button.data('security');
		var final_quiz = button.data('final_quiz');
		var generatedFilename; // Variable to store the dynamically generated filename
		var generatedFilePath; // Variable to store the PDF file path

		e.preventDefault();

		button.addClass('disabled');

		NProgress.start();
		NProgress.set(0.4);

		var interval = setInterval(function () {
			NProgress.inc();
		}, 1000);
		clearInterval(interval);

		$.ajax({
			url: ajaxurl,
			data: {
				action: 'print_final_quiz',
				security: security,
				payload: 'print_final_quiz',
				final_quiz: final_quiz,
			},
			type: 'post',
			dataType: 'json', // Specify that the response is JSON
			success: function (result, textstatus) {

				if (result.download_link) {
					// Use a regular expression to extract the filename from the download link
					var match = result.download_link.match(/\/([^/]+\.pdf)$/);
					if (match) {
						generatedFilename = match[1]; // Extracted filename
					} else {
						console.log('Failed to extract the filename from the download link.');
						return;
					}

					// Store the file path from the response
					generatedFilePath = result.pdf_file_path;

					// Create a temporary hidden anchor element for the download
					var tempLink = document.createElement('a');
					tempLink.style.display = 'none';
					tempLink.href = result.download_link;
					tempLink.setAttribute('download', ''); // Set the "download" attribute                  
					document.body.appendChild(tempLink);
					tempLink.click(); // Simulate a click on the anchor element to trigger the download
					document.body.removeChild(tempLink); // Remove the temporary anchor element


					$(document).trigger(
						'bb_trigger_toast_message',
						[
							'',
							'<div>' + result.quiz_printed_message + '</div>',
							'success',
							null,
							true
						]
					);

					NProgress.done();

					button.removeClass('disabled');

					// Set a timeout to delete the file after a specified time (e.g., 10 seconds)
					setTimeout(function () {
						console.log('Attempting to delete file js:', generatedFilePath);

						// Make an AJAX request to delete the file on the server
						$.ajax({
							url: ajaxurl,
							data: {
								action: 'delete_pdf_file',
								filename: generatedFilename, // Use the extracted filename
								pdf_file_path: generatedFilePath, // Pass the file path
							},
							type: 'post',
							success: function (deleteResult, deleteTextstatus) {
								//console.log('File deletion response:', deleteResult);
								//console.log('File deleted from the server.');
							},
							error: function (deleteResult) {
								//console.log('File deletion error:', deleteResult);
								//console.log('Failed to delete the file from the server.');
							},
						});
					}, 10000); // wait 10 seconds before deleting the file
				} else {
					console.log('No download link found in the response.');
				}

			},
			error: function (result) {
				console.log(result);
				console.log('fail');
			},
		});

	});

	//View Assessment
	$('.assessment-section .assessment_actions #see-final-quiz').magnificPopup({
		type: 'inline',
		fixedContentPos: true,
		fixedBgPos: true,
		closeBtnInside: true,
		closeOnBgClick: false,
		closeOnContentClick: false,
		removalDelay: 300,
		mainClass: 'mfp-fade',
	});

});
