document.addEventListener('DOMContentLoaded', function () {
	if (!window.preloaderInitialized) {
		jQuery('.bzw-preloader').show();
		jQuery('body').css('overflow', 'hidden');
		NProgress.start();
		NProgress.set(0.4);
		window.preloaderInitialized = true;
	}
	jQuery('.bzw-preloader').hide();
});

function areSelectsInitialized() {
	// Check specific selects
	const groupDropdown = document.getElementById('uitest-group-dropdown');
	const schoolDropdown = document.getElementById('uitest-school-dropdown');

	// Add any other specific selects you need to check

	// Check if dropdowns exist and have options
	if (groupDropdown && !groupDropdown.options.length) {
		return false;
	}
	if (schoolDropdown && !schoolDropdown.options.length) {
		return false;
	}

	return true;
}

/* window.addEventListener('beforeunload', function () {
	//NProgress.start();
	//NProgress.set(0.4);
	console.log('display preloader now');
	jQuery('.bzw-preloader').show();
	jQuery('body').css('overflow', 'hidden');
});

// When DOM is first loaded (before images and other resources)
document.addEventListener('DOMContentLoaded', function() {
	console.log('DOM is loaded');
	NProgress.set(0.6);
});

// When everything is fully loaded (including images and resources)
window.addEventListener('load', function() {
	console.log('All resources loaded');
	NProgress.set(0.8);
	
	jQuery('.bzw-preloader').show();
	jQuery('body').css('overflow', 'hidden');
    
	// Add a small delay to ensure smooth transition
	setTimeout(() => {
		NProgress.done();
		jQuery('.bzw-preloader').fadeOut(300); // Optional: use fadeOut for smooth transition
		jQuery('body').css('overflow', '');
		console.log('Preloader hidden');
	}, 1000); // 1 second delay
}); */

// Fallback in case load event doesn't fire
/* setTimeout(function() {
	if (jQuery('.bzw-preloader').is(':visible')) {
		console.log('Fallback: hiding preloader');
		NProgress.done();
		jQuery('.bzw-preloader').hide();
		jQuery('body').css('overflow', '');
	}
}, 10000); // 10 second fallback */

jQuery(document).ready(function ($) {

	// Event listener for caret icon click
	jQuery(document).on('click', '.caret', function () {
		var index = $(this).data('index');
		// Toggle visibility of both "Time Spent" and "Last Updated" rows in both tables
		$('.time-spent-' + index + ', .last-updated-' + index).toggle();
	});

	/* window.addEventListener('beforeunload', function () {
		NProgress.start();
		NProgress.set(0.4);
		console.log('display preloader now')
	}); */

	function waitForElement(selector) {
		return new Promise(resolve => {
			if ($(selector).length) {
				return resolve($(selector));
			}

			const observer = new MutationObserver(mutations => {
				if ($(selector).length) {
					observer.disconnect();
					resolve($(selector));
				}
			});

			observer.observe(document.body, {
				childList: true,
				subtree: true
			});
		});
	}

	// Usage:
	waitForElement("#assessments-content-body").then(($element) => {
		$element.tabs();
	});


	$('.progress-tab-button').click(function () {
		var filter = $(this).data('filter');
		// Hide all content divs
		$('.progress-tab-content').addClass('hidden');
		// Remove 'active' class from all buttons
		$('.progress-tab-button').removeClass('active');
		// Show content according to the filter
		$('#' + filter).removeClass('hidden');
		// Set 'active' class to the clicked button
		$(this).addClass('active');
	});

	jQuery(document).on('click', '.lesson-click-check', function () {
		var lesson = $(this).data('lesson-number');
		var tabId = 'tab' + lesson;
		$('.tab-button').removeClass('active');
		$('[data-tab="' + tabId + '"]').addClass('active');
		document.querySelector('[data-filter="levels-content"]').click();
	});


	jQuery(document).on('click', '.manually_essay_approve', function () {
		var essay = jQuery(this).data('essay');
		var essay_grad = jQuery("#manually_essay_points_" + essay).val();
		var essay_grad_max = jQuery("#manually_essay_points_" + essay).attr('max');
		if (parseInt(essay_grad, 10) > parseInt(essay_grad_max, 10)) {
			alert("Error: Essay grade cannot be higher than " + essay_grad_max);
			return;
		}
		// var nonce = jQuery(this).data('security');
		jQuery.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'manually_essay_approve',
				// security:nonce,
				essay: essay,
				essay_grad: essay_grad
			},
			success: function (response) {
				// console.log(response.progress.length);
				if (response.success == true) {
					//alert(response.data);
					openPopup('green', 'Success...', response.data);
					location.reload();
				} else {
					//alert(response.data);
					openPopup('red', 'Oops...', response.data);
				}
			}
		});
	});


	jQuery(document).on('click', '.statistic_data', function () {
		jQuery(this).parents('tr').next().toggle('fast');
		return false;
	});

	jQuery(document).on('click', '.manually-essay-approve-pen-div .bb-icon-pen', function () {
		var penValue = jQuery(this).data('value');
		jQuery(this).closest('div').css('display', 'none');
		jQuery('.manually-essay-approve-div-' + penValue).css('display', 'flex');

	});

	// Initialize Select2 for the unified dropdown
	$("#unified-dropdown").select2({
		width: '100%',
		placeholder: 'Select an option'
	});

	// Handle circle clicks
	$('.reports-selection-container').on('click', function() {
		const type = $(this).data('type');
		const dropdown = $('#selection-dropdown');
		const container = $('#selection-dropdown-container');
		
		// Show loading state
		dropdown.html('<option value="" disabled>Loading...</option>');
		container.show();
		
		// Make AJAX call to fetch items
		$.ajax({
			url: collections_ajax.ajaxurl,
			type: 'GET',
			data: {
				action: 'get_bp_groups',
				menu: type,
				nonce: collections_ajax.nonce
			},
			success: function(response) {
				if (response.success && response.data.groups) {
					// Clear dropdown
					dropdown.empty();
					// Add default option
					dropdown.append('<option value="" disabled selected>Select ' + type.charAt(0).toUpperCase() + type.slice(1) + '</option>');
					// Add items from response
					response.data.groups.forEach(function(item) {
						dropdown.append('<option value="' + item.id + '">' + item.name + '</option>');
					});
				} else {
					dropdown.html('<option value="" disabled>No items found</option>');
				}
			},
			error: function() {
				dropdown.html('<option value="" disabled>Error loading items</option>');
			}
		});
	});

	// Handle dropdown selection
	$('#selection-dropdown').on('change', function() {
		const selectedId = $(this).val();
		const selectedType = $('.reports-selection-container.active').data('type') || $(this).find(':selected').closest('select').data('type');

		if (selectedId) {
			if (selectedType === 'school') {
				// Call the reporting logic for school (update classrooms)
				updateClassrooms(selectedId);
			} else if (selectedType === 'program') {
				// TODO: Call reporting logic for program selection if needed
				// Example: updatePrograms(selectedId);
			} else if (selectedType === 'cohort') {
				// TODO: Call reporting logic for cohort selection if needed
				// Example: updateCohorts(selectedId);
			}
		}
	});

	function updateClassrooms(schoolId) {
		jQuery.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'get_school_classrooms',
				school_id: schoolId,
				nonce: window.bzw_school_classrooms_nonce || ''
			},
			success: function(response) {
				const classroomDropdown = jQuery('#uitest-group-dropdown');
				classroomDropdown.empty();
				if (response.success && response.data && response.data.length > 0) {
					classroomDropdown.append(`<option value="" disabled>Select a classroom</option>`);
					response.data.forEach((classroom, index) => {
						const selected = index === 0 ? ' selected' : '';
						classroomDropdown.append(
							`<option value="${classroom.ID}"${selected}>${classroom.post_title}</option>`
						);
					});
					setTimeout(() => {
						classroomDropdown.trigger('select2:select');
					}, 1000);
				} else {
					classroomDropdown.append(`<option value="">No Classrooms available</option>`);
				}
			},
			error: function(xhr, status, error) {
				const classroomDropdown = jQuery('#uitest-group-dropdown');
				classroomDropdown.empty();
				classroomDropdown.append(`<option value="">Error loading classrooms</option>`);
			}
		});
	}

	// Handle dropdown change
	$('#unified-dropdown').on('change', function() {
		const selectedValue = $(this).val();
		const activeType = $('.circle.active').data('type');
		
		if (selectedValue) {
			// Handle the selection based on type
			handleSelection(activeType, selectedValue);
		}
	});

	function handleSelection(type, value) {
		// Make AJAX call to handle the selection
		$.ajax({
			url: BZW_reports_data.ajaxurl,
			type: 'POST',
			data: {
				action: 'handle_' + type + '_selection',
				value: value,
				nonce: BZW_reports_data.nonce
			},
			success: function(response) {
				if (response.success) {
					// Update the content based on the response
					updateContent(response.data);
				}
			},
			error: function() {
				console.error('Error handling ' + type + ' selection');
			}
		});
	}

	function updateContent(data) {
		// Update your content here based on the response
		// This will depend on your specific requirements
	}
});

document.addEventListener("DOMContentLoaded", function () {
	const tabContainer = document.getElementById("levels-progress-tab-container");
	if (tabContainer !== null) {
		tabContainer.addEventListener("click", function (event) {
			if (event.target.classList.contains("tab-button")) {
				const tabId = event.target.dataset.tab;

				const tabButtons = tabContainer.querySelectorAll(".tab-button");
				const tabContents = tabContainer.querySelectorAll(".tab-content");

				tabButtons.forEach((btn) => btn.classList.remove("active"));
				tabContents.forEach((content) => content.classList.remove("active"));

				event.target.classList.add("active");
				document.getElementById(tabId).classList.add("active");

				event.target.scrollIntoView({ behavior: "auto", block: "nearest", inline: "start" });
			}
		});
	}
});
jQuery(document).on('click', '.progress-bubble-link.quiz', function (event) {
	event.preventDefault(); // prevent the default link behavior
	var cid = jQuery('#uitest-course-dropdown').val();
	var lessonId = jQuery(this).closest('td').attr('data-lesson');
	var level = jQuery(this).attr('data-level');
	var student = jQuery(this).data('student');

	if (level === undefined) {
		return;
	}

	// Show the loader
	jQuery('.bzw-preloader').show();
	jQuery('body').css('overflow', 'hidden');
	NProgress.start();
	NProgress.set(0.4);

	var interval = setInterval(function () {
		NProgress.inc();
	}, 1000);
	clearInterval(interval);

	jQuery.ajax({
		url: ajaxurl,
		type: 'POST',
		data: {
			action: 'quiz_topic_report',
			cid: cid,
			level: level,
			student: student
		},
		success: function (response) {

			jQuery('.bzw-preloader').hide();
			jQuery('body').css('overflow', '');// Hide the loader

			if (response.success === false) {
				return;
			}

			jQuery("#quiz-report-modal #wpProQuiz_user_content").html(response);
			jQuery.magnificPopup.open({
				items: {
					src: '#quiz-report-modal',
					type: 'inline'
				},
				closeOnBgClick: false,
				enableEscapeKey: false
			});
			jQuery('.mfp-close').css('display', 'none');
			NProgress.done();
		},
		error: function () {
			NProgress.done();
			//jQuery('.bzw-preloader').hide(); // Hide the loader on error
			//jQuery('body').css('overflow', '');
			//alert('An error occurred. Please try again.'); // Optional: Notify user of error
		}
	});
});


jQuery(document).on('click', '#quiz-report-modal #wpProQuiz_overlay_close', function (event) {
	jQuery.magnificPopup.close();
});


jQuery(document).ready(function ($) {

	$("#uitest-course-student-dropdown").select2();
	$('#uitest-course-student-dropdown').one('select2:open', function (e) {
		$('input.select2-search__field').prop('placeholder', BZW_reports_data.select_course);
	});

	$("#uitest-course-dropdown").select2();
	$('#uitest-course-dropdown').one('select2:open', function (e) {
		$('input.select2-search__field').prop('placeholder', BZW_reports_data.select_course);
	});

	$("#uitest-group-dropdown").select2();
	$('#uitest-group-dropdown').one('select2:open', function (e) {
		$('input.select2-search__field').prop('placeholder', BZW_reports_data.select_classroom);
	});

	$("#uitest-school-dropdown").select2();
	$('#uitest-school-dropdown').one('select2:open', function (e) {
		$('input.select2-search__field').prop('placeholder', BZW_reports_data.select_school);
	});

	var groupDropdown = document.getElementById('uitest-group-dropdown');
	var courseDropdown = document.getElementById('uitest-course-dropdown');

	function fetchCourses(groupId) {
		// Clear current courses
		courseDropdown.innerHTML = '<option value="" disabled selected> ' + BZW_reports_data.select_course + '</option>';

		if (groupId) {
			//for assessment view
			var xhr2 = new XMLHttpRequest();
			xhr2.open('POST', ajaxurl, true);
			xhr2.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
			xhr2.onreadystatechange = function () {
				if (xhr2.readyState === 4 && xhr2.status === 200) {
					var response = JSON.parse(xhr2.responseText);
					console.log(response);
					if (response.success) {
						document.querySelector(".assessment-row .student-list").innerHTML = response.studentsTable;
						//document.querySelector(".assessment-row .content-view").innerHTML = response.lessonsProgressTable;
						//document.querySelector('.table tbody tr td').style.height = '50px';
						//document.querySelector(".assessment-status-table").style.display = 'block';
						// Trigger click event on the button with data-filter="lessons"
						document.querySelector('[data-filter="assessment"]').click();
						$("#assessments-content-body").tabs();
					}
					else {
						console.error(response.message);
					}
				}
			};
			xhr2.send('action=assessment_progress&groupid=' + groupId);


			jQuery('.bzw-preloader').show();
			jQuery('body').css('overflow', 'hidden');
			NProgress.start();
			NProgress.set(0.4);

			var interval = setInterval(function () {
				NProgress.inc();
			}, 1000);
			clearInterval(interval);
			// Make an AJAX request to fetch courses
			var xhr = new XMLHttpRequest();
			xhr.open('POST', ajaxurl, true);
			xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
			xhr.onreadystatechange = function () {
				if (xhr.readyState === 4 && xhr.status === 200) {
					var response = JSON.parse(xhr.responseText);
					if (response.success) {
						// Populate the course dropdown

						jQuery('.bzw-preloader').hide();
						jQuery('body').css('overflow', '');
						NProgress.done();
						var courses = response.data;
						courses.forEach(function (course) {
							var option = document.createElement('option');
							option.value = course.id;
							option.textContent = course.title;
							courseDropdown.appendChild(option);
						});
						courseDropdown.disabled = false;
					} else {
						console.error(response.data);
						NProgress.done();
					}
				}
			};
			xhr.send('action=get_courses_by_group&group_id=' + groupId);
		}
	}

	if (groupDropdown) {

		// Handle change event using Select2's event system
		$('#uitest-group-dropdown').on('select2:select', function (e) {
			var groupId = $(this).val();
			fetchCourses(groupId);
			$(".levels-progress-tab-container").hide();
			$(".lessons-progress-table").hide();
		});

		// Trigger AJAX request for the first group by default
		var firstGroupId = $('#uitest-group-dropdown').val();
		if (firstGroupId) {
			fetchCourses(firstGroupId);
		}
	}

	// Initialize Select2 dropdowns
	$("#uitest-school-dropdown").select2({
		placeholder: BZW_reports_data.select_school
	});

	// Initialize Select2 dropdowns
	$("#uitest-group-dropdown").select2({
		placeholder: BZW_reports_data.select_classroom
	});

	// Initialize Select2 dropdowns
	$("#uitest-course-student-dropdown").select2({
		placeholder: BZW_reports_data.select_course
	});

	$("#uitest-course-dropdown").select2({
		placeholder: BZW_reports_data.select_course
	});

	$(".levels-progress-tab-container").hide();
	$(".lessons-progress-table").hide();
	//console.log($(".levels-progress-tab-container"));

	// Event handler for course dropdown change
	$("#uitest-course-dropdown").on('select2:select', function (e) {
		const courseId = $(this).val();
		const groupId = $("#uitest-group-dropdown").val();

		if (groupId && courseId) {
			jQuery('.bzw-preloader').show();
			jQuery('body').css('overflow', 'hidden');
			NProgress.start();
			NProgress.set(0.4);

			var interval = setInterval(function () {
				NProgress.inc();
			}, 1000);
			clearInterval(interval);

			// Fetch lesson progress
			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: {
					action: 'lesson_progress',
					groupid: groupId,
					cid: courseId
				},
				success: function (response) {
					NProgress.done();
					if (response.success) {
						jQuery('.bzw-preloader').hide();
						jQuery('body').css('overflow', '');
						$(".lessons-progress-table").show();//lesson-progress
						$(".lesson-row .student-list").html(response.studentsTable);
						$(".lesson-row .content-view").html(response.lessonsProgressTable);
						$('.table tbody tr td').css('height', '50px');
						$(".lesson-status-table").hide();
						$('[data-filter="lessons"]').trigger('click');
						//$(".global-status-table").show();

					} else {
						console.error(response.message);
					}
				}
			});

			// Fetch assignment progress
			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: {
					action: 'assignment_progress',
					groupid: groupId,
					cid: courseId
				},
				success: function (response) {
					if (response.success) {
						$(".assignment-row .student-list").html(response.studentsTable);
						$(".assignment-row .content-view").html(response.lessonsProgressTable);
						$('.table tbody tr td').css('height', '50px');
						//$(".global-status-table").show();
					}
					else {
						console.error(response.message);
					}
				}
			});

			// Fetch levels progress
			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: {
					action: 'levels_progress',
					cid: courseId,
					groupid: groupId,
				},
				success: function (response) {
					if (response.success === true) {
						$(".levels-progress-tab-container").show();
						$(".levels-progress-tab-container").html(response.data);
						$("#levels-progress-tab-container-legend-table").show();
						$('.bzw-preloader').hide();
					}
				}
			});
		}
	});

});

function openPopup(color, heading, content) {
	jQuery.magnificPopup.open({
		items: {
			src: '<div style="width: fit-content;" class="bb-modal">\
				<h1 style="color: '+ color + ';">' + heading + '</h1>\
				<button style="color: black !important;" title="Close (Esc)" type="button" class="mfp-close">×</button>\
				<p><strong>'+ content + '</strong></p>\
				</div>',
			type: 'inline'
		},
		modal: true
	});
}

