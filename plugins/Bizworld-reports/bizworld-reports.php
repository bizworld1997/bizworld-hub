<?php

/*
Plugin Name: Bizworld Reports
Plugin URI:	https://bizworld.org/
Description: Teacher to show Classroom Report.
Version: 1.0.0
Author: Labgenz
*/


function classroom_report_enqueue_scripts(){
	if(function_exists('is_reporting') && is_reporting()){
		wp_enqueue_script('jquery-ui-tabs');
		wp_enqueue_style('classroom-report-style', plugins_url('/assets/css/classroom-report.css', __FILE__), array(), '1.0.4');
		wp_enqueue_script('classroom-report-script', plugins_url('/assets/js/classroom-report.js', __FILE__),  array( 'jquery', 'jquery-ui-tabs' ), '1.2.3', true);
		wp_enqueue_script('font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/js/all.min.js', array(), '6.5.2', true);

		 $BZW_reports_data = array(
            'select_course' => __('Select a Course', 'bzw-reports'),
            'select_classroom' => __('Select a classroom', 'bzw-reports'),
            'select_school' => __('Select a School', 'bzw-reports'),
        );

        // Localize the script with translated strings
        wp_localize_script('classroom-report-script', 'BZW_reports_data', $BZW_reports_data );
	}
}

add_action('wp_enqueue_scripts', 'classroom_report_enqueue_scripts');

// Add preloader to the very top of the page
add_action('wp_head', 'add_preloader_styles', 1);

function add_preloader_styles() {
    if(function_exists('is_reporting') && is_reporting()) {
    ?>
    <style>
        /* Hide content immediately before JS loads */
        #content.site-content {
            opacity: 0;
            visibility: hidden;	
        }

		body{
			overflow: hidden;
		}

        /* Transition for smooth content reveal */
        .content-loaded #content.site-content {
            opacity: 1;
            visibility: visible;
            transition: opacity 0.3s ease-in-out;
        }

        /* Transition for smooth content reveal */
        .content-loaded {
            opacity: 1;
            visibility: visible;
          	overflow: visible;
        }

    </style>
    <?php
    }
}

// Add preloader HTML
add_action('bzw_theme_begin_content', 'add_preloader');
function add_preloader() {
    if(function_exists('is_reporting') && is_reporting()) {
        ob_start();
        include BZW_THEME_PATH . 'template-parts/preloader.php';
        $preloader = ob_get_clean();
        ?>
        <div class="bzw-preloader">
            <?php echo $preloader; ?>
        </div>
        <?php
    }
}

// Add the JavaScript to control the preloader
add_action('wp_footer', 'add_preloader_scripts', 99);
function add_preloader_scripts() {
    if(function_exists('is_reporting') && is_reporting()) {
    ?>
    <script>
    (function() {
        // Start progress immediately
        if (typeof NProgress !== 'undefined') {
            NProgress.start();
            NProgress.set(0.4);
        }

        // Function to check if all selects are properly initialized
        function areSelectsInitialized() {
            const selects = document.querySelectorAll('select');
            for (let select of selects) {
                if (!select.options.length) {
                    return false;
                }
            }
            return true;
        }

        // Function to check if all dynamic content is loaded
        function isDynamicContentLoaded() {
            // Add any specific checks for your dynamic content
            return areSelectsInitialized();
        }

        // Function to show content and hide preloader
        function showContent() {
            if (typeof NProgress !== 'undefined') {
                NProgress.done();
            }
            document.body.classList.add('content-loaded');
        }

        // Check for both regular page load and dynamic content
        function checkAllContent() {
            if (isDynamicContentLoaded()) {
                showContent();
            } else {
                // Keep checking until everything is loaded
                setTimeout(checkAllContent, 100);
            }
        }

        // Start checking when DOM is ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', checkAllContent);
        } else {
            checkAllContent();
        }

        // Fallback in case something goes wrong
        setTimeout(function() {
            if (!document.body.classList.contains('content-loaded')) {
                console.log('Fallback: forcing content display');
                showContent();
            }
        }, 10000); // 10 second maximum wait

        // Handle page navigation
        window.addEventListener('beforeunload', function() {
            document.body.classList.remove('content-loaded');
            if (typeof NProgress !== 'undefined') {
                NProgress.start();
            }
        });
    })();
    </script>
    <?php
    }
}


add_action('wp_ajax_get_school_classrooms', 'get_school_classrooms_ajax_handler');

function get_school_classrooms_ajax_handler() {
    check_ajax_referer('get_school_classrooms_nonce', 'nonce');
    
    $school_id = isset($_POST['school_id']) ? intval($_POST['school_id']) : 0;
    
    if (!$school_id) {
        wp_send_json_error('Invalid school ID');
        return;
    }
    
    $classroom_ids = get_current_user_ld_classrooms_for_selected_school_and_year($school_id);
    
    if (!empty($classroom_ids)) {
        // Convert group IDs to group objects with necessary information
        $classrooms = array_map(function($group_id) {
            $group = get_post($group_id);
            return array(
                'ID' => $group_id,
                'post_title' => $group->post_title
            );
        }, $classroom_ids);
        
        wp_send_json_success($classrooms);
    } else {
        wp_send_json_error(__('No classrooms found', 'bzw-reports'));
    }
    
    wp_die();
}

function bzw_reports_shortcode(){ ?>

	<style>
		.student-list div {
			margin-bottom: 5px;
		}
		.table {
			width: 100%;
			border-collapse: collapse;
		}

		.table th,
		.table td {
			text-align: center;
			border: 1px solid #bbb;
			padding: 0px !important;
			vertical-align: middle;
		}

		.table th {
			background-color: rgb(236 236 236);
			color: #5b6770;
			padding: 10px 5px;
		}

		.table thead tr {
			border-bottom: 2px solid #bbb;
		}

		.table td .caret {
			cursor: pointer;
		}

		.progress {
			height: 20px;
		}

		.progress-bar {
			background-color: #28a745;
		}

		.uitest-summary-cell {
			margin: 10px;
			border-radius: 0px;
		}

		.vertical-progress {
			width: 20px;
			height: 20px;
			display: flex;
			flex-direction: column-reverse;
			justify-content: flex-start;
			box-sizing: border-box;
		}

		.vertical-progress .progress-bar {
			width: 100%;
		/* background-color: #28a745; */
		}

		.column {
			float: left;
			padding: 10px 0px;
		}

		.column-left {
			width: 25%;
		}

		.column-right {
			width: 75%;
		}

		.lesson-row:after {
			content: "";
			display: table;
			clear: both;
		}

		.lessons-progress-table {
			width: auto !important;
			/* width: 20%; */
			border-collapse: collapse;
		}

		#ajax-loader {
			position: fixed;
			top: 0;
			left: 0;
			width: 100%;
			height: 100%;
			background: rgba(0, 0, 0, 0.5);
			z-index: 9999;
			display: flex;
			align-items: center;
			justify-content: center;
		}

		.loader {
			border: 8px solid #f3f3f3;
			/* Light gray */
			border-top: 8px solid #3498db;
			/* Blue */
			border-radius: 50%;
			width: 50px;
			height: 50px;
			animation: spin 1s linear infinite;
		}

		@keyframes spin {
			0% {
				transform: rotate(0deg);
			}

			100% {
				transform: rotate(360deg);
			}
		}


		.lessons-progress-table th,
		.lessons-progress-table td {
			text-align: center;
			border: 1px solid #bbb;
			padding: 0px !important;
			width: 10px;
			vertical-align: middle;
		}

		.lessons-progress-table th {
			background-color: rgb(236 236 236);
			color: #5b6770;
			padding: 10px 5px;
		}

		.lessons-progress-table thead tr {
			border-bottom: 2px solid #bbb;
		}

		.lessons-progress-table td .caret {
			cursor: pointer;
		}

		.last-updated {
			font-size: 12px;
			font-weight: 600;
		}

		.hidden {
			display: none;
		}

		.progress-legend thead tr:first-of-type {
			background-color: #fff;
			border: none;
		}

		.progress-legend {
			max-width: 100%;
			background-color: transparent;
			border-collapse: collapse;
			border-spacing: 0;
			text-align: center;
		}

		.progress-legend thead tr {
			background-color: #e7e8ea;
		}

		.progress-legend td {
			padding: 10px;
		}

		.progress-legend tr {
			border: 2px solid #e7e8ea;
			background-color: #fff;
		}

		.progress-legend tbody td:first-of-type {
			border-inline-end: 2px solid #e7e8ea;
		}

		.tab-container {
			display: flex;
			border-radius: 10px;
			overflow: hidden;
		}

		.progress-tab-button {
			background-color: #F5F5F5;
			/* Tab color */
			color: black;
			border: none;
			border-radius: 0px !important;
			display: flex;
			align-items: center;
			justify-content: space-between;
			cursor: pointer;
			border-right: 1px solid #D6D6D6;
			padding: 16px 32px;
		}

		.progress-tab-button.active {
			background-color: #0e0f53;
			color: white;
		}

		.progress-tab-button:hover {
			background-color: #d3d3d3;
			color: black;
		}

		.progress-tab-button:last-child {
			border-right: 0;
		}
		.progress-tab-button.active:hover {
			background-color: #0e0f53;
			color: white;
		}

		.tab-count {
			background-color: white;
			color: #00a499;
			padding: 3px 6px;
			border-radius: 50%;
			margin-left: 8px;
			font-size: 0.8em;
		}

		.progress-legend div {
			display: flex;
			align-items: center;
			justify-content: center;
		}

		.progress-legend thead tr:first-of-type td {
			font-weight: bold;
			font-size: 18px;
		}

		.table td {
			/* Adjust width and height as needed */
			width: 100px;
			height: 50px;
			padding: 10px;
		}
		.lessons-progress-table td {
			/* Adjust width and height as needed */
			/* width: 100px; */
			height: 50px;
			padding: 10px;
		}
	</style>


	<div id="ajax-loader" style="display:none;">
		<div class="loader"></div>
	</div>

	<div id="quiz-report-modal" class="mfp-hide modal-content wpProQuiz_modal_window">
		<input type="button" value="Close" class="button-primary" style="position: fixed;top: 48px;right: 59px;z-index: 160001;" id="wpProQuiz_overlay_close">
		<div id="wpProQuiz_user_content" style="margin-top: 20px;">
		</div>
	</div>

	<?php
	// School Selection (for admins only)
	if ( ! is_student()) { ?>
	<section style="display: flex;flex-direction: column;align-items: center;gap: 20px;margin: 20px 0;">
		<div style="display: flex;align-items: center;gap: 20px;">
			<!-- School Selection Circle -->
			<div class="reports-section-label">
				<div class="reports-selection-container" data-type="school">
					<div class="reports-main-link">
						<span class="reports-menu-icon"><i class="fas fa-school"></i></span>
						<span class="reports-menu-label"><?php _e('Schools', 'bzw-reports'); ?></span>
					</div>
				</div>
			</div>

			<!-- Program Selection Circle -->
			<div class="reports-section-label">
				<div class="reports-selection-container" data-type="program">
					<div class="reports-main-link">
						<span class="reports-menu-icon"><i class="fas fa-book"></i></span>
						<span class="reports-menu-label"><?php _e('Programs', 'bzw-reports'); ?></span>
					</div>
				</div>
			</div>

			<!-- Cohort Selection Circle -->
			<div class="reports-section-label">
				<div class="reports-selection-container" data-type="cohort">
					<div class="reports-main-link">
						<span class="reports-menu-icon"><i class="fas fa-users"></i></span>
						<span class="reports-menu-label"><?php _e('Cohorts', 'bzw-reports'); ?></span>
					</div>
				</div>
			</div>
		</div>
		<!-- Single Dropdown Container -->
		<div id="selection-dropdown-container" style="display: none; margin-top: 20px; min-width: 300px;">
			<select id="selection-dropdown" style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #ddd; background: white; font-size: 16px;">
				<option value="" disabled selected><?php _e('Select an option', 'bzw-reports'); ?></option>
			</select>
		</div>
	</section>

	<style>
		.reports-section-label {
			display: flex;
			align-items: center;
			margin: 0 8px;
		}

		.reports-selection-container {
			position: relative;
			width: 83px;
			height: 83px;
			border-radius: 50%;
			display: flex;
			flex-direction: column;
			align-items: center;
			justify-content: center;
			cursor: pointer;
			transition: all 0.3s ease;
			box-shadow: 0 2px 8px rgba(0,0,0,0.12);
			border: none;
		}
		.reports-selection-container[data-type="school"] {
			background: #f5222d;
		}
		.reports-selection-container[data-type="program"] {
			background: #faad14;
		}
		.reports-selection-container[data-type="cohort"] {
			background: #1890ff;
		}

		.reports-selection-container:hover {
			filter: brightness(0.95) saturate(1.1);
			transform: scale(1.05);
		}

		.reports-main-link {
			display: flex;
			flex-direction: column;
			align-items: center;
			text-align: center;
			width: 100%;
			height: 100%;
			justify-content: center;
			padding: 0;
		}

		.reports-menu-icon {
			font-size: 22px;
			margin-bottom: 6px;
			color: #fff;
		}

		.reports-menu-label {
			font-size: 15px;
			color: #fff;
			font-weight: bold;
			line-height: 1.1;
		}

		#selection-dropdown-container {
			background: #0e0f53;
			padding: 15px;
			border-radius: 8px;
		}

		#selection-dropdown {
			background: rgba(255, 255, 255, 0.1);
			border: 1px solid rgba(255, 255, 255, 0.2);
			color: #fff;
			font-family: Metropolis, sans-serif;
			font-size: 14px;
		}

		#selection-dropdown option {
			background: #0e0f53;
			color: #fff;
			padding: 10px;
		}

		#selection-dropdown option:disabled {
			color: rgba(255, 255, 255, 0.5);
		}
	</style>

	<?php
	$schools = get_posts(array(
		'post_type' => 'school',
		'posts_per_page' => -1,
		'orderby' => 'title',
		'order' => 'ASC'
	));

	$programs = get_posts(array(
		'post_type' => 'program',
		'posts_per_page' => -1,
		'orderby' => 'title',
		'order' => 'ASC'
	));

	$cohorts = get_posts(array(
		'post_type' => 'cohort',
		'posts_per_page' => -1,
		'orderby' => 'title',
		'order' => 'ASC'
	));
	?>

	<script>
		jQuery(document).ready(function($) {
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
						action: 'get_bp_groups_for_reports',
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
				const selectedType = $(this).data('type');
				
				if (selectedId) {
					// Make AJAX call to get components for selected item
					$.ajax({
						url: collections_ajax.ajaxurl,
						type: 'GET',
						data: {
							action: 'get_group_components',
							group_id: selectedId
						},
						success: function(response) {
							if (response.success && response.data.components) {
								// Handle the components data
								console.log('Components:', response.data.components);
								// You can add additional handling here based on your needs
							}
						}
					});
				}
			});
		});
	</script>
	<?php } ?>

	<div id="alert-modal" class="mfp-hide modal-content"></div>

	<div style="display: flex;align-items: center;margin-bottom: 10px;width: 100%;align-content: center;justify-content: center;">

		<!-- School and Classroom Selection Section -->
		<?php if ($current_user_role != "student") {  ?>
			<div class="selection-container">
				
				<!-- Classroom Selection Dropdown -->
				<div style="margin-right: 20px;" class="classroom-selection">
					<div style="display: block; font-family: Metropolis, sans-serif; font-weight: 600; font-style: normal; margin: 10px 0px 0px; color: rgb(77, 87, 95); font-size: 16px; line-height: 24px;">
						<?php _e('Select a classroom', 'bzw-reports'); ?>
					</div>
					<div style="border-radius: 10px; overflow: hidden; padding: 10px; margin-right: 12px;display: flex;align-items: center;width: 200px;background: #f5f5f5;border: none;">
						<select id="uitest-group-dropdown"
							style="box-sizing: border-box; font-size: 16px; padding: 5px 10px; width: 100%; border: 1px solid #ccc; border-radius: 5px; background-color: #f9f9f9; transition: border-color 0.3s ease, box-shadow 0.3s ease;">
							<option value="" disabled><?php _e('Select a classroom', 'bzw-reports'); ?></option>
							<?php
							$firstGroup = true;
							$classrooms = get_current_user_school_ld_classrooms_for_current_year();

							if (!empty($classrooms)) {
								if (is_super_admin($user_id)) {
									foreach ($classrooms as $group) {
										$groupTitle = $group->post_title;
										$selected = $firstGroup ? ' selected' : '';
										echo '<option value="' . $group->ID . '"' . $selected . '>' . $groupTitle . '</option>';
										$firstGroup = false;
									}
								} else {
									foreach ($classrooms as $group_id) {
										$group = get_post($group_id);
										$groupTitle = $group->post_title;
										$selected = $firstGroup ? ' selected' : '';
										echo '<option value="' . $group_id . '"' . $selected . '>' . $groupTitle . '</option>';
										$firstGroup = false;
									}
								}
							} else {
								echo '<option value="" disabled>' . __('No Classrooms available', 'bzw-reports') . '</option>';
							}
							?>
						</select>
					</div>
				</div>
			</div>

			<script>
			function updateClassrooms(schoolId) {
				//console.log('Selected school ID:', schoolId);
				
				jQuery.ajax({
					url: ajaxurl,
					type: 'POST',
					data: {
						action: 'get_school_classrooms',
						school_id: schoolId,
						nonce: '<?php echo wp_create_nonce("get_school_classrooms_nonce"); ?>'
					},
					success: function(response) {
						const classroomDropdown = jQuery('#uitest-group-dropdown');
						classroomDropdown.empty();
						
						console.log('AJAX response:', response);
						
						if (response.success && response.data && response.data.length > 0) {
							classroomDropdown.append(`<option value="" disabled><?php _e("Select a classroom", "bzw-reports"); ?></option>`);
							
							response.data.forEach((classroom, index) => {
								const selected = index === 0 ? ' selected' : '';
								classroomDropdown.append(
									`<option value="${classroom.ID}"${selected}>${classroom.post_title}</option>`
								);
							});
							// Trigger change event on classroom dropdown to update courses
							// Use a small delay to ensure the DOM has updated
							setTimeout(() => {
								classroomDropdown.trigger('select2:select');
							}, 1000);
						} else {
							classroomDropdown.append(
								`<option value=""><?php _e("No Classrooms available", "bzw-reports"); ?></option>`
							);
						}
					},
					error: function(xhr, status, error) {
						console.error('AJAX Error:', error);
						const classroomDropdown = jQuery('#uitest-group-dropdown');
						classroomDropdown.empty();
						classroomDropdown.append(
							`<option value=""><?php _e("Error loading classrooms", "bzw-reports"); ?></option>`
						);
					}
				});
			}
			</script>

			<style>
			#uitest-school-dropdown:hover,
			#uitest-group-dropdown:hover,
			#uitest-course-student-dropdown:hover {
				border-color: #888;
			}

			#uitest-school-dropdown:focus,
			#uitest-group-dropdown:focus,
			#uitest-course-student-dropdown:focus {
				outline: none;
				border-color: #007bff;
				box-shadow: 0 0 5px rgba(0, 123, 255, 0.5);
				background-color: #fff;
			}
			</style>

		<?php } else {
			// Student view code remains unchanged
			$firstGroup = true;
			$groupss = learndash_get_users_group_ids($user_id);
			?>
			<div style="margin-right: 20px;" class="classroom-selection">
				<select id="uitest-group-dropdown" hidden
					style="box-sizing: border-box; font-size: 16px; height: 40px; padding: 5px 10px; width: 100%; border: 1px solid #ccc; border-radius: 5px; background-color: #f9f9f9; transition: border-color 0.3s ease, box-shadow 0.3s ease;" disabled>
					<option value="" disabled><?php _e('Select a Classroom') ?></option>
					<?php
					foreach ($groupss as $group_id) {
						$group = get_post($group_id);
						$groupTitle = $group->post_title;
						$selected = $firstGroup ? ' selected' : '';
						echo '<option value="' . $group_id . '"' . $selected . '>' . $groupTitle . '</option>';
						$firstGroup = false;
					}
					?>
				</select>
			</div>
		<?php } ?>
		<!-- Select Course Section -->

		<div style="margin-right: 20px;"  class="course-selection">
			<div style="display: block; font-family: Metropolis, sans-serif; font-weight: 600; font-style: normal; margin: 10px 0px 0px; color: rgb(77, 87, 95); font-size: 16px; line-height: 24px;">
				<?php _e('Select a Program', 'bzw-reports') ?>
			</div>
			<div style="border-radius: 10px; overflow: hidden; padding: 10px; margin-right: 12px; display: flex; align-items: center; min-width: 300px; background: #f5f5f5; border: none;">
			<?php if ($current_user_role == "student") { ?>
			<select id="uitest-course-student-dropdown"
				style="display: block; box-sizing: border-box; font-size: 16px; padding: 5px 10px; width: 100%; border: 1px solid #ccc; border-radius: 5px; background-color: #f9f9f9; transition: border-color 0.3s ease, box-shadow 0.3s ease;">
				<option value="" disabled selected><?php _e('Select a Program'. 'bzw-reports'); ?></option>
				<?php
				//$course_ids = learndash_user_get_enrolled_courses($user_id);
				$course_ids = learndash_get_group_courses_list(this_year_student_ld_group());
				$courses = array();
				if (!empty($course_ids)) {
					foreach ($course_ids as $course_id) {
						$course = get_post($course_id);
						if ($course) { ?>
							<option value="<?php echo $course_id; ?>"><?php echo $course->post_title; ?></option>
				<?php 	}
					}
				} ?>
			</select>
			<?php } else {  ?>
			<select id="uitest-course-dropdown" class="uitest-course-dropdown"
				style="display: block; box-sizing: border-box; font-size: 16px; height: 40px; padding: 5px 10px; width: 100%; border: 1px solid #ddd; border-radius: 5px; background-color: #f9f9f9; transition: border-color 0.3s ease, box-shadow 0.3s ease;" disabled>
				<option value="" disabled selected><?php _e('Select a Program'. 'bzw-reports'); ?></option>
				<!-- Courses will be populated here based on the selected group -->
			</select>
			<?php } ?>
		</div>

		</div>

		<!-- View By Section -->

		<div>
			<div
				style="display: block; font-family: Metropolis, sans-serif; font-weight: 600; font-style: normal; margin: 10px 0px 0px; color: rgb(77, 87, 95); font-size: 16px; line-height: 24px;">
				 <?php _e('View By', 'bzw-reports') ?>
			</div>
			<div class="tab-container">
				<button type="button" class="progress-tab-button active" data-filter="lessons"><?php _e('Sessions', 'bzw-reports'); ?></button>
				<button type="button" id="levels-tab" class="progress-tab-button" data-filter="levels-content"><?php _e('Topics and Quizzes', 'bzw-reports'); ?></button>
				<button type="button" id="assessment-tab" class="progress-tab-button" data-filter="assessment"><?php _e('Assessment', 'bzw-reports'); ?></button>
				<button type="button" id="assignment-tab" class="progress-tab-button" data-filter="assignment"><?php _e('Assignment', 'bzw-reports'); ?></button>
			</div>
		</div>
	</div>


	<!-- style="width: 906px;" -->

	<div class="container">
		<div id="lessons" class="progress-tab-content">
			<div class="row lesson-row">
				<div class="column col-md-3 column-left">
					<div class="student-list">
						<!-- Student names will be added dynamically here -->
					</div>
				</div>

				<div class="column col-md-9 column-right">
					<div class="content-view">
						<!-- Session names and progress bars will be added dynamically here -->
					</div>
				</div>
			</div>
		</div>

		<div id="levels-content" class="progress-tab-content hidden">
			<div class="levels-table">
				<div id="levels-progress-tab-container" class="levels-progress-tab-container">
					<table class="levels-progress-table">
						<tr>
							<th><?php _e('Session', 'bzw-reports') ?></th>
							<th>
								<button class="tab-button active" data-tab="tab1">L1 <span class="lesson-arrow"><span
									class="line"></span><span class="arrow"></span></span></button>
							</th>
							<th>
								<button class="tab-button" data-tab="tab2">L2 <span class="lesson-arrow"><span
									class="line"></span><span class="arrow"></span></span></button>
							</th>

							<th>
								<button class="tab-button" data-tab="tab3">L3 <span class="lesson-arrow"><span
									class="line"></span><span class="arrow"></span></span></button>
							</th>
						</tr>

						<tr>
							<td><?php _e('Session Type', 'bzw-reports') ?></td>
							<td><span class="cell-content cell-content1"><span><span class="icon-span"><span>
									<div style="height: 0px; opacity: 0;">
										<div>
											<a href="" class="progress-bubble-link">
											<div>
												<div class="progress-bubble enabled lesson-level-unplugged">
													<span><?php _e('Unplugged Activity', 'bzw-reports') ?></span>
												</div>
											</div>
											</a>
										</div>											
									</div>
									<i class="fa fa-u "></i>							
								</span></span></span></span></td>
							<td><span class="cell-content cell-content1"><span><span class="icon-span"><i
									class="fa fa-v"></i></span></span><span><span
											class="icon-span"><i class="fa fa-o "></i></span></span><span><span
											class="icon-span"><i class="fa fa-o "></i></span></span><span><span
											class="icon-span"><i class="fa fa-o "></i></span></span><span><span
											class="icon-span"><i class="fa fa-o "></i></span></span>
										</span>
							</td>

							<td>
								<span class="cell-content cell-content1"><span><span class="icon-span"><i
								class="fa fa-v "></i></span></span><span><span
								class="icon-span"><i class="fa fa-o "></i></span></span><span><span
								class="icon-span"><i class="fa fa-o "></i></span></span><span><span
								class="icon-span"><i class="fa fa-o "></i></span></span><span><span
								class="icon-span"><i class="fa fa-o "></i></span></span><span><span
								class="icon-span"><i class="fa fa-v "></i></span></span><span><span
								class="icon-span"><i class="fa fa-o "></i></span></span><span><span
								class="icon-span"><i class="fa fa-o "></i></span></span><span><span
								class="icon-span"><i class="fa fa-o "></i></span></span></span>
							</td>
						</tr>

						<tr>
							<td><?php _e('Session', 'bzw-reports') ?></td>
							<td class="tab-content active" id="tab1">
								<div class="uitest-detail-cell cell-content lessons-levels-number">
									<div
										style="height: 10px; background-color: rgb(198, 202, 205); position: absolute; left: 10px; right: 10px;">
									</div>

									<div class="lessons-levels-number">
										<div><a href="#" class="progress-bubble-link">
												<div>
													<div class="progress-bubble enabled lesson-level-unplugged">
														<span><?php _e('Unplugged Activity', 'bzw-reports') ?></span>
													</div>
												</div>
											</a>
										</div>
									</div>
								</div>
							</td>

							<td class="tab-content" id="tab2">
								<div class="uitest-detail-cell cell-content"
									style="display: inline-flex;align-items: center;justify-content: space-between;position: relative;white-space: nowrap;">
									<div
										style="height: 10px;background-color: rgb(198, 202, 205);position: absolute;left: 10px;right: 10px;">
									</div>
									<div class="lessons-levels-number">
										<div><a href="#" class="progress-bubble-link">
												<div>
													<div
														style="display:flex;align-items:center;justify-content:center;width:36px;height:36px">
														<div class="progress-bubble enabled lesson-level-rhombus">
															<div style="transform:rotate(-45deg);"><span>1</span></div>
														</div>
													</div>
												</div>
											</a>
										</div>
									</div>

									<div class="lessons-levels-number">
										<div><a href="" class="progress-bubble-link">
												<div>
													<div class="progress-bubble enabled lesson-level-shape-round">
														<span>2</span>
													</div>
												</div>
											</a>
										</div>
									</div>

									<div class="lessons-levels-number">
										<div><a href="" class="progress-bubble-link">
												<div>
													<div class="progress-bubble enabled lesson-level-shape-round">
														<span>3</span>
													</div>
												</div>
											</a>
										</div>
									</div>

									<div class="lessons-levels-number">
										<div><a href="" class="progress-bubble-link">
												<div>
													<div class="progress-bubble enabled lesson-level-shape-round">
														<span>4</span>
													</div>
												</div>
											</a>
										</div>
									</div>

									<div class="lessons-levels-number">
										<div><a href="" class="progress-bubble-link">
												<div>
													<div class="progress-bubble enabled lesson-level-shape-round">
														<span>5</span>
													</div>
												</div>
											</a>
										</div>
									</div>

								</div>

							</td>

							<td class="tab-content" id="tab3">
								<div class="uitest-detail-cell cell-content"
									style="display: inline-flex;align-items: center;justify-content: space-between;position: relative;white-space: nowrap;">
									<div
										style="height: 10px;background-color: rgb(198, 202, 205);position: absolute;left: 10px;right: 10px;">
									</div>

									<div class="lessons-levels-number">
										<div><a href="#" class="progress-bubble-link">
												<div>
													<div
														style="display:flex;align-items:center;justify-content:center;width:36px;height:36px">
														<div class="progress-bubble enabled lesson-level-rhombus">
															<div style="transform:rotate(-45deg);"><span>1</span></div>
														</div>
													</div>
												</div>
											</a>
										</div>

									</div>

									<div class="lessons-levels-number">
										<div><a href="" class="progress-bubble-link">
												<div>
													<div class="progress-bubble enabled lesson-level-shape-round">
														<span>2</span>
													</div>
												</div>
											</a>
										</div>
									</div>

									<div class="lessons-levels-number">
										<div><a href="" class="progress-bubble-link">
												<div>
													<div class="progress-bubble enabled lesson-level-shape-round">
														<span>3</span>
													</div>
												</div>
											</a>
										</div>
									</div>
									<div class="lessons-levels-number">
										<div><a href="" class="progress-bubble-link">
												<div>
													<div class="progress-bubble enabled lesson-level-shape-round">
														<span>4</span>
													</div>
												</div>
											</a>
										</div>
									</div>

									<div class="lessons-levels-number">
										<div><a href="" class="progress-bubble-link">
												<div>
													<div class="progress-bubble enabled lesson-level-shape-round">
														<span>5</span>
													</div>
												</div>
											</a>
										</div>
									</div>

									<div class="lessons-levels-number">
										<div><a href="" class="progress-bubble-link">
												<div>
													<div class="progress-bubble enabled lesson-level-shape-round">
														<span>6</span>
													</div>
												</div>
											</a>
										</div>
									</div>

									<div class="lessons-levels-number">
										<div><a href="" class="progress-bubble-link">
												<div>
													<div class="progress-bubble enabled lesson-level-shape-round">
														<span>7</span>
													</div>
												</div>
											</a>
										</div>
									</div>

									<div class="lessons-levels-number">
										<div><a href="" class="progress-bubble-link">
												<div>
													<div class="progress-bubble enabled lesson-level-shape-round">
														<span>8</span>
													</div>
												</div>
											</a>
										</div>
									</div>

									<div class="lessons-levels-number">
										<div><a href="" class="progress-bubble-link">
												<div>
													<div class="progress-bubble enabled lesson-level-shape-round">
														<span>9</span>
													</div>
												</div>
											</a>
										</div>
									</div>
								</div>
							</td>
						</tr>
					</table>
				</div>
			</div>

		</div>

		<div id="assignment" class="progress-tab-content assignment">

			<div class="row assignment-row">

				<div class="column col-md-3 column-left">

					<div class="student-list">

						<!-- Student names will be added dynamically here -->

					</div>

				</div>

			</div>
			<div class="global-status-table" style="display:none;margin-top: 60px;">
				<table>
					<thead>
						<tr>
							<td colspan="2">
								<h3 style="font-weight: bold; color: rgb(91, 103, 112); text-align: center;">
									Session Status
								</h3>

							</td>

							<td colspan="2">

								<h3 style="font-weight: bold; color: rgb(91, 103, 112); text-align: center;">
									Completion Status
								</h3>
							</td>

						</tr>

						<tr>

							<th
								style="background-color: rgb(231, 232, 234); color: rgb(91, 103, 112); border: 1px solid rgb(231, 232, 234); font-family: &quot;Metropolis&quot;, sans-serif; font-weight: 400; font-style: normal; font-size: 14px; text-align: center; padding: 15px;">
								Progress<br>N/A</th>
							<th
								style="background-color: rgb(231, 232, 234); color: rgb(91, 103, 112); border: 1px solid rgb(231, 232, 234); font-family: &quot;Metropolis&quot;, sans-serif; font-weight: 400; font-style: normal; font-size: 14px; text-align: center; padding: 15px;">
								Not started</th>
							<th
								style="background-color: rgb(231, 232, 234); color: rgb(91, 103, 112); border: 1px solid rgb(231, 232, 234); font-family: &quot;Metropolis&quot;, sans-serif; font-weight: 400; font-style: normal; font-size: 14px; text-align: center; padding: 15px;">
								In progress</th>
							<th
								style="background-color: rgb(231, 232, 234); color: rgb(91, 103, 112); border: 1px solid rgb(231, 232, 234); font-family: &quot;Metropolis&quot;, sans-serif; font-weight: 400; font-style: normal; font-size: 14px; text-align: center; padding: 15px;">
								Completed<span><br>(perfect)</span></th>
							<th
								style="background-color: rgb(231, 232, 234); color: rgb(91, 103, 112); border: 1px solid rgb(231, 232, 234); font-family: &quot;Metropolis&quot;, sans-serif; font-weight: 400; font-style: normal; font-size: 14px; text-align: center; padding: 15px;">
								Completed<br>(too many blocks)
							</th>

						</tr>

					</thead>

					<tbody>

						<tr>
							<td style="border: 1px solid rgb(231, 232, 234); padding: 15px; text-align: center;">—</td>
							<td style="border: 1px solid rgb(231, 232, 234); padding: 15px; text-align: center;">
								<div style="height: 20px; width: 20px; border-width: 1px; border-style: solid; box-sizing: content-box; position: relative; border-color: rgb(148, 156, 162); margin: 0px auto;"
									data-testid="progress-box">
									<div style="width: 20px; position: absolute; background-color: rgb(254, 254, 254); height: 20px;">
									</div>

									<div
										style="width: 20px; position: absolute; background-color: rgb(159, 212, 159); height: 0px;">
									</div>

									<div class="uitest-perfect-bar"
										style="width: 20px; position: absolute; background-color: rgb(14, 190, 14); height: 0px; top: 20px;">
									</div>

								</div>

							</td>

							<td style="border: 1px solid rgb(231, 232, 234); padding: 15px; text-align: center;">
								<div style="height: 20px; width: 20px; border-width: 1px; border-style: solid; box-sizing: content-box; position: relative; border-color: rgb(14, 190, 14); margin: 0px auto;"
									data-testid="progress-box">
									<div
										style="width: 20px; position: absolute; background-color: rgb(254, 254, 254); height: 20px;">
									</div>

									<div
										style="width: 20px; position: absolute; background-color: rgb(159, 212, 159); height: 0px;">
									</div>

									<div class="uitest-perfect-bar"
										style="width: 20px; position: absolute; background-color: rgb(14, 190, 14); height: 0px; top: 20px;">
									</div>

								</div>

							</td>

							<td style="border: 1px solid rgb(231, 232, 234); padding: 15px; text-align: center;">
								<div style="display: flex; flex-direction: row;">
									<div style="height: 20px; width: 20px; border-width: 1px; border-style: solid; box-sizing: content-box; position: relative; border-color: rgb(14, 190, 14); margin: 0px auto;"
										data-testid="progress-box">
										<div
											style="width: 20px; position: absolute; background-color: rgb(254, 254, 254); height: 0px;">
										</div>

										<div
											style="width: 20px; position: absolute; background-color: rgb(159, 212, 159); height: 0px;">
										</div>

										<div class="uitest-perfect-bar"
											style="width: 20px; position: absolute; background-color: rgb(14, 190, 14); height: 20px; top: 0px;">
										</div>

									</div>

									<div style="height: 20px; width: 20px; border-width: 1px; border-style: solid; box-sizing: content-box; position: relative; border-color: rgb(140, 82, 186); margin: 0px auto;"

										data-testid="progress-box">

										<div

											style="width: 20px; position: absolute; background-color: rgb(254, 254, 254); height: 0px;">

										</div>

										<div

											style="width: 20px; position: absolute; background-color: rgb(159, 212, 159); height: 0px;">

										</div>

										<div class="uitest-perfect-bar"

											style="width: 20px; position: absolute; background-color: rgb(140, 82, 186); height: 20px; top: 0px;">

										</div>

									</div>

								</div>

							</td>

							<td style="border: 1px solid rgb(231, 232, 234); padding: 15px; text-align: center;">

								<div style="height: 20px; width: 20px; border-width: 1px; border-style: solid; box-sizing: content-box; position: relative; border-color: rgb(14, 190, 14); margin: 0px auto;"

									data-testid="progress-box">

									<div

										style="width: 20px; position: absolute; background-color: rgb(254, 254, 254); height: 0px;">

									</div>

									<div

										style="width: 20px; position: absolute; background-color: rgb(159, 212, 159); height: 20px;">

									</div>

									<div class="uitest-perfect-bar"

										style="width: 20px; position: absolute; background-color: rgb(14, 190, 14); height: 0px; top: 20px;">

									</div>

								</div>

							</td>

						</tr>

					</tbody>

				</table>

			</div>

		</div>



		<!-- for the assessment view -->

		<div id="assessment" class="progress-tab-content hidden">
			<div class="row assessment-row">
				<div class="column col-md-3">
					<div class="student-list">
						<!-- Student names will be added dynamically here -->
					</div>
				</div>
			</div>

			<div class="assessment-status-table" style="display:none;margin-top: 60px;">
				<table>
					<thead>
						<tr>
							<td colspan="2">
								<h3 style="font-weight: bold; color: rgb(91, 103, 112); text-align: center;">Session Status
								</h3>
							</td>

							<td colspan="2">
								<h3 style="font-weight: bold; color: rgb(91, 103, 112); text-align: center;">Completion Status</h3>
							</td>
						</tr>

						<tr>
							<th
								style="background-color: rgb(231, 232, 234); color: rgb(91, 103, 112); border: 1px solid rgb(231, 232, 234); font-family: &quot;Metropolis&quot;, sans-serif; font-weight: 400; font-style: normal; font-size: 14px; text-align: center; padding: 15px;">
								Progress<br>N/A</th>
							<th
								style="background-color: rgb(231, 232, 234); color: rgb(91, 103, 112); border: 1px solid rgb(231, 232, 234); font-family: &quot;Metropolis&quot;, sans-serif; font-weight: 400; font-style: normal; font-size: 14px; text-align: center; padding: 15px;">
								Not started</th>
							<th
								style="background-color: rgb(231, 232, 234); color: rgb(91, 103, 112); border: 1px solid rgb(231, 232, 234); font-family: &quot;Metropolis&quot;, sans-serif; font-weight: 400; font-style: normal; font-size: 14px; text-align: center; padding: 15px;">
								In progress</th>
							<th
								style="background-color: rgb(231, 232, 234); color: rgb(91, 103, 112); border: 1px solid rgb(231, 232, 234); font-family: &quot;Metropolis&quot;, sans-serif; font-weight: 400; font-style: normal; font-size: 14px; text-align: center; padding: 15px;">
								Completed<span><br>(perfect)</span></th>
							<th
								style="background-color: rgb(231, 232, 234); color: rgb(91, 103, 112); border: 1px solid rgb(231, 232, 234); font-family: &quot;Metropolis&quot;, sans-serif; font-weight: 400; font-style: normal; font-size: 14px; text-align: center; padding: 15px;">
								Completed<br>(too many blocks)</th>
						</tr>

					</thead>

					<tbody>
						<tr>
							<td style="border: 1px solid rgb(231, 232, 234); padding: 15px; text-align: center;">—</td>
							<td style="border: 1px solid rgb(231, 232, 234); padding: 15px; text-align: center;">
								<div style="height: 20px; width: 20px; border-width: 1px; border-style: solid; box-sizing: content-box; position: relative; border-color: rgb(148, 156, 162); margin: 0px auto;"
									data-testid="progress-box">
									<div style="width: 20px; position: absolute; background-color: rgb(254, 254, 254); height: 20px;">
									</div>

									<div
										style="width: 20px; position: absolute; background-color: rgb(159, 212, 159); height: 0px;">
									</div>

									<div class="uitest-perfect-bar"
										style="width: 20px; position: absolute; background-color: rgb(14, 190, 14); height: 0px; top: 20px;">
									</div>
								</div>

							</td>

							<td style="border: 1px solid rgb(231, 232, 234); padding: 15px; text-align: center;">
								<div style="height: 20px; width: 20px; border-width: 1px; border-style: solid; box-sizing: content-box; position: relative; border-color: rgb(14, 190, 14); margin: 0px auto;"
									data-testid="progress-box">
									<div
										style="width: 20px; position: absolute; background-color: rgb(254, 254, 254); height: 20px;">
									</div>

									<div
										style="width: 20px; position: absolute; background-color: rgb(159, 212, 159); height: 0px;">
									</div>

									<div class="uitest-perfect-bar"
										style="width: 20px; position: absolute; background-color: rgb(14, 190, 14); height: 0px; top: 20px;">
									</div>
								</div>
							</td>

							<td style="border: 1px solid rgb(231, 232, 234); padding: 15px; text-align: center;">
								<div style="display: flex; flex-direction: row;">
									<div style="height: 20px; width: 20px; border-width: 1px; border-style: solid; box-sizing: content-box; position: relative; border-color: rgb(14, 190, 14); margin: 0px auto;"
										data-testid="progress-box">
										<div
											style="width: 20px; position: absolute; background-color: rgb(254, 254, 254); height: 0px;">
										</div>

										<div
											style="width: 20px; position: absolute; background-color: rgb(159, 212, 159); height: 0px;">
										</div>

										<div class="uitest-perfect-bar"
											style="width: 20px; position: absolute; background-color: rgb(14, 190, 14); height: 20px; top: 0px;">
										</div>

									</div>

									<div style="height: 20px; width: 20px; border-width: 1px; border-style: solid; box-sizing: content-box; position: relative; border-color: rgb(140, 82, 186); margin: 0px auto;"
										data-testid="progress-box">
										<div
											style="width: 20px; position: absolute; background-color: rgb(254, 254, 254); height: 0px;">
										</div>
										<div
											style="width: 20px; position: absolute; background-color: rgb(159, 212, 159); height: 0px;">
										</div>

										<div class="uitest-perfect-bar"
											style="width: 20px; position: absolute; background-color: rgb(140, 82, 186); height: 20px; top: 0px;">
										</div>
									</div>
								</div>

							</td>

							<td style="border: 1px solid rgb(231, 232, 234); padding: 15px; text-align: center;">
								<div style="height: 20px; width: 20px; border-width: 1px; border-style: solid; box-sizing: content-box; position: relative; border-color: rgb(14, 190, 14); margin: 0px auto;"
									data-testid="progress-box">
									<div
										style="width: 20px; position: absolute; background-color: rgb(254, 254, 254); height: 0px;">
									</div>

									<div
										style="width: 20px; position: absolute; background-color: rgb(159, 212, 159); height: 20px;">
									</div>

									<div class="uitest-perfect-bar"
										style="width: 20px; position: absolute; background-color: rgb(14, 190, 14); height: 0px; top: 20px;">
									</div>
								</div>
							</td>
						</tr>
					</tbody>
				</table>
			</div>
		</div>

		<!-- for the assessment view -->

		<div id="standards" class="progress-tab-content hidden">
			<p>This is the content for Standards.</p>
		</div>

	</div>

	<?php

	return;
}


// add_shortcode('bzw_reports', 'bzw_reports_shortcode');


function lesson_progress(){

	$user_id = get_current_user_id();
	$group_id = $_POST['groupid'];
	$course_id = $_POST['cid'];
	//check for the student dashboard 
	$current_user = wp_get_current_user();
	$current_user_role = $current_user->roles[0];
	if ($current_user_role == "student") {
		$enrolled_users = array(get_current_user_id());
	} else {
		$enrolled_users = learndash_get_groups_user_ids($group_id);
	}
	$students = array();
	$lesson_progress_arr = array();
	$last_updated_list = array();
	$studentsTable = '<table class="table"><thead><tr><th>Session</th></tr></thead><tbody>';
	$lessonsProgressTableHead = '<table class="lessons-progress-table"><thead><tr>';
	$lessonsProgressTableBody = '<tbody>';
	$i = 0;

	foreach ($enrolled_users as $user_id) {
		$user_data = get_userdata($user_id);
		$i++;
		/* if ($user_data) {
			$first_name = get_user_meta($user_id, 'first_name', true);
			$last_name = get_user_meta($user_id, 'last_name', true);
			$students[$user_id] = $user_data->display_name;
			$studentsTable .= '<tr>';
			$studentsTable .= '<td>' . $first_name . ' ' . $last_name  . '</td>';
			$studentsTable .= '</tr>';
		} */

		if ($user_data) {
			$first_name = get_user_meta($user_id, 'first_name', true);
			$last_name = get_user_meta($user_id, 'last_name', true);
			$students[$user_id] = $user_data->display_name;
		
			if (in_array('organizational_admin', $user_data->roles)){
				continue;
			}
			// Check the user's role
			if (in_array('educator', $user_data->roles)) {
				// If the user is an educator, display "Classroom Progress"
				$studentsTable .= '<tr>';
				$studentsTable .= '<td>Classroom Progress</td>';
				$studentsTable .= '</tr>';
			} else {
				// For other roles, display the first and last name
				$studentsTable .= '<tr>';
				$studentsTable .= '<td>' . $first_name . ' ' . $last_name . '</td>';
				$studentsTable .= '</tr>';
			}
		}

		// Get course by slug

		$slug = 'final-course-test';
		$post_type = 'sfwd-courses';
		$final_course_id = "";
		$final_quiz_course = get_page_by_path($slug, OBJECT, $post_type);
		if ($final_quiz_course) {
			$final_course_id = $final_quiz_course->ID;
		}

		if ($course_id == $final_course_id) {
			$lessons_list_func = learndash_get_course_quiz_list($course_id, $user_id);
			// $quiz_progress = learndash_is_quiz_complete($user_id, $quiz_id, $course_id);
			// if ($quiz_progress == 1) {
			// 	$quiz_status = 'style="display: flex; align-items: center; justify-content: center; font-family: Metropolis, sans-serif; font-weight: 600; font-style: normal; margin: 3px 2px; box-sizing: border-box; letter-spacing: -0.11px; position: relative; white-space: nowrap; width: 34px; height: 34px; max-width: 34px; max-height: 34px; border-radius: 34px; font-size: 16px; line-height: 16px; border-width: 2px; border-color: rgb(14, 190, 14); border-style: solid; color: rgb(255, 255, 255); background-color: rgb(14, 190, 14);"';
			// }
		} else {
			$lessons_list_func = learndash_get_course_lessons_list($course_id, $user_id);
		}

		// tracking progress
		$lesson_progress_data = array();
		$lessons_list = array();
		$lessonNumber = 0;
		// echo "<pre>";print_r($lessons_list_func);die();

		$lessonsProgressTableBody .= '<tr data-student="' . $user_id . '">';
		foreach ($lessons_list_func as $lesson) {
			$lessonNumber++;
			if ($i == 1) {
				$lessonsProgressTableHead .= '<th data-balloon-pos="up" class="lesson-click-check" data-balloon="' . $lesson['post']->post_title . '" data-lesson-number="' . $lessonNumber . '">' . $lessonNumber . '</th>';
			}

			$lesson_id = $lesson['post']->ID;
			$lessons_list[] = $lesson['post']->post_title;
			$status = $lesson['status'];
			$post_type = $lesson['post']->post_type;
			// echo "<pre>";print_r($lessons_list_func);die();
			$lesson_progress = null;
			$lession_progress = learndash_is_lesson_complete($user_id, $lesson_id, $course_id);
			if ($lession_progress == 1 || $status == 'completed') {
				$lesson_progress = 100;
				$lessonsProgressTableBody .= '<td><div data-lesson="' . $lessonNumber . '" class="vertical-progress uitest-summary-cell lesson-progress-box"><div class="progress-bar" role="progressbar" style="height: ' . $lesson_progress . '%;"></div></div></td>';
			} else {
				$post = $lesson['post'];
				$learndash_lesson_progress = learndash_lesson_progress($post, $course_id);
				$lesson_progress_percentage = 0;
				if (isset($learndash_lesson_progress) && !empty($learndash_lesson_progress)) {
					$lesson_progress_percentage = $learndash_lesson_progress['percentage'];
				}
				$lessons_topic_list = learndash_get_topic_list($lesson_id, $course_id);
				$total_topics = count($lessons_topic_list);

				// each topic and track completion
				if ($lessons_topic_list) {
					$completed_topics = 0;
					foreach ($lessons_topic_list as $topic) {
						$is_topic_completed = learndash_is_topic_complete($user_id, $topic->ID);
						if ($is_topic_completed) {
							$completed_topics++;
						}
					}
				}

				// if ($total_topics > 0 && $status == 'completed') {

				if ($total_topics > 0) {
					$lesson_progress = round(($completed_topics / $total_topics) * 100, 2); // Round to two decimal places
					$style_border = "border:1px solid rgb(148, 156, 162);";
					if ($completed_topics != 0) {
						$style_border = "border:1px solid rgb(14, 190, 14);";
					}
					$lessonsProgressTableBody .= '<td><div data-lesson="' . $lessonNumber . '" class="vertical-progress uitest-summary-cell lesson-progress-box" style="' . $style_border . '"><div class="progress-bar" role="progressbar" style="height: ' . $lesson_progress . '%;"></div></div></td>';
				} else {
					$lesson_progress = null;
					$quizzes = learndash_get_lesson_quiz_list($lesson_id, $user_id, $course_id);
					$user_saved_data = get_user_meta($user_id, '_ld_advanced_quiz_saved_data', true);
					$quizPostIds = array();
					foreach ($user_saved_data as $key => $value) {
						$quizPostIds[] = $value['quiz_post_id'];
					}

					$style_border = "border:1px solid rgb(148, 156, 162);";

					if (! empty($quizzes) && $post_type != 'sfwd-quiz') {
						foreach ($quizzes as $quiz) {
							$quiz_id = $quiz['id'];
							if (in_array($quiz_id, $quizPostIds)) {
								$lesson_progress = $lesson_progress_percentage;
								$style_border = "border:1px solid rgb(14, 190, 14);";
								break;
							}
						}
					} elseif ($post_type == 'sfwd-quiz') {
						$learndash_user_get_quiz_progress = learndash_user_get_quiz_progress($user_id, $lesson_id, $course_id);
						// echo "<pre> " . $lesson_id . " ";print_r($learndash_user_get_quiz_progress);
						if (isset($learndash_user_get_quiz_progress)) {
							$quiz_progress_array = end($learndash_user_get_quiz_progress);
							$first_key = array_key_first($quiz_progress_array);
							// $lesson_progress_percentage = $quiz_progress_array[$first_key]['percentage'];
						}

						if (in_array($lesson_id, $quizPostIds)) {
							$lesson_progress = $lesson_progress_percentage;
							$style_border = "border:1px solid rgb(14, 190, 14);";
						}
					}

					// echo "<pre>";print_r($quizzes);

					// $lessonsProgressTableBody .= '<td><div data-lesson="' . $lessonNumber . '" class="uitest-summary-cell lesson-progress-box" style="width: 20px; height: 20px; box-sizing: border-box; border-width: 1px; border-style: solid; border-color: rgb(148, 156, 162);"><div class="progress-bar" role="progressbar" style="height: 0;"></div></div></td>';

					// $lessonsProgressTableBody .= '<td><div data-lesson="' . $lessonNumber . '" class="uitest-summary-cell lesson-progress-box" style="width: 20px; height: 20px; box-sizing: border-box; border-width: 1px; border-style: solid; border-color: rgb(148, 156, 162);"><div class="progress-bar" role="progressbar" style="height: ' . $lesson_progress . '%;"></div></div></td>';

					$lessonsProgressTableBody .= '<td><div data-lesson="' . $lessonNumber . '" class="vertical-progress uitest-summary-cell lesson-progress-box" style="' . $style_border . '"><div class="progress-bar" role="progressbar" style="height: ' . $lesson_progress . '%;"></div></div></td>';
				}
			}

			$lesson_progress_data[] = $lesson_progress;
		}

		$lessonsProgressTableBody .= '</tr>';

		$lesson_progress_arr[] = $lesson_progress_data;
	}

	// die();

	$studentsTable .= '</tbody></table>';
	$lessonsProgressTableHead .= '</tr></thead>';
	$lessonsProgressTableBody .= '</tbody></table>';
	$lessonsProgressTableBody .= '<div class="global-status-table" style="display:none;margin-top: 60px;">
										<table>
											<thead>
												<tr>
													<td colspan="2">
														<h3 style="font-weight: bold; color: rgb(91, 103, 112); text-align: center;">
															Session Status
														</h3>
													</td>
													<td colspan="2">
														<h3 style="font-weight: bold; color: rgb(91, 103, 112); text-align: center;">
															Completion Status
														</h3>
													</td>
												</tr>
												<tr>
													<th
														style="background-color: rgb(231, 232, 234); color: rgb(91, 103, 112); border: 1px solid rgb(231, 232, 234); font-family: &quot;Metropolis&quot;, sans-serif; font-weight: 400; font-style: normal; font-size: 14px; text-align: center; padding: 15px;">
														Progress<br>N/A</th>
													<th
														style="background-color: rgb(231, 232, 234); color: rgb(91, 103, 112); border: 1px solid rgb(231, 232, 234); font-family: &quot;Metropolis&quot;, sans-serif; font-weight: 400; font-style: normal; font-size: 14px; text-align: center; padding: 15px;">
														Not started</th>
													<th
														style="background-color: rgb(231, 232, 234); color: rgb(91, 103, 112); border: 1px solid rgb(231, 232, 234); font-family: &quot;Metropolis&quot;, sans-serif; font-weight: 400; font-style: normal; font-size: 14px; text-align: center; padding: 15px;">
														In progress</th>
													<th
														style="background-color: rgb(231, 232, 234); color: rgb(91, 103, 112); border: 1px solid rgb(231, 232, 234); font-family: &quot;Metropolis&quot;, sans-serif; font-weight: 400; font-style: normal; font-size: 14px; text-align: center; padding: 15px;">
														Completed<span><br>(perfect)</span></th>
													<th
														style="background-color: rgb(231, 232, 234); color: rgb(91, 103, 112); border: 1px solid rgb(231, 232, 234); font-family: &quot;Metropolis&quot;, sans-serif; font-weight: 400; font-style: normal; font-size: 14px; text-align: center; padding: 15px;">
														Completed<br>(too many blocks)
													</th>
												</tr>
											</thead>
											<tbody>
												<tr>
													<td style="border: 1px solid rgb(231, 232, 234); padding: 15px; text-align: center;">—</td>
													<td style="border: 1px solid rgb(231, 232, 234); padding: 15px; text-align: center;">
														<div style="height: 20px; width: 20px; border-width: 1px; border-style: solid; box-sizing: content-box; position: relative; border-color: rgb(148, 156, 162); margin: 0px auto;"
															data-testid="progress-box">
															<div style="width: 20px; position: absolute; background-color: rgb(254, 254, 254); height: 20px;">
															</div>
															<div
																style="width: 20px; position: absolute; background-color: rgb(159, 212, 159); height: 0px;">
															</div>
															<div class="uitest-perfect-bar"
																style="width: 20px; position: absolute; background-color: rgb(14, 190, 14); height: 0px; top: 20px;">
															</div>
														</div>
													</td>
													<td style="border: 1px solid rgb(231, 232, 234); padding: 15px; text-align: center;">
														<div style="height: 20px; width: 20px; border-width: 1px; border-style: solid; box-sizing: content-box; position: relative; border-color: rgb(14, 190, 14); margin: 0px auto;"
															data-testid="progress-box">
															<div
																style="width: 20px; position: absolute; background-color: rgb(254, 254, 254); height: 20px;">
															</div>
															<div
																style="width: 20px; position: absolute; background-color: rgb(159, 212, 159); height: 0px;">
															<div>
															<div class="uitest-perfect-bar"
																style="width: 20px; position: absolute; background-color: rgb(14, 190, 14); height: 0px; top: 20px;">
															</div>
														</div>
													</td>
													<td style="border: 1px solid rgb(231, 232, 234); padding: 15px; text-align: center;">
														<div style="display: flex; flex-direction: row;">
															<div style="height: 20px; width: 20px; border-width: 1px; border-style: solid; box-sizing: content-box; position: relative; border-color: rgb(14, 190, 14); margin: 0px auto;"
																data-testid="progress-box">
																<div
																	style="width: 20px; position: absolute; background-color: rgb(254, 254, 254); height: 0px;">
																</div>
																<div
																	style="width: 20px; position: absolute; background-color: rgb(159, 212, 159); height: 0px;">
																</div>
																<div class="uitest-perfect-bar"
																	style="width: 20px; position: absolute; background-color: rgb(14, 190, 14); height: 20px; top: 0px;">
																</div>
															</div>
															<div style="height: 20px; width: 20px; border-width: 1px; border-style: solid; box-sizing: content-box; position: relative; border-color: rgb(140, 82, 186); margin: 0px auto;"
																data-testid="progress-box">
																<div
																	style="width: 20px; position: absolute; background-color: rgb(254, 254, 254); height: 0px;">
																</div>
																<div
																	style="width: 20px; position: absolute; background-color: rgb(159, 212, 159); height: 0px;">
																</div>
																<div class="uitest-perfect-bar"
																	style="width: 20px; position: absolute; background-color: rgb(140, 82, 186); height: 20px; top: 0px;">
																</div>
															</div>
														</div>
													</td>

													<td style="border: 1px solid rgb(231, 232, 234); padding: 15px; text-align: center;">
														<div style="height: 20px; width: 20px; border-width: 1px; border-style: solid; box-sizing: content-box; position: relative; border-color: rgb(14, 190, 14); margin: 0px auto;"
															data-testid="progress-box">
															<div
																style="width: 20px; position: absolute; background-color: rgb(254, 254, 254); height: 0px;">
															</div>
															<div
																style="width: 20px; position: absolute; background-color: rgb(159, 212, 159); height: 20px;">
															</div>
															<div class="uitest-perfect-bar"
																style="width: 20px; position: absolute; background-color: rgb(14, 190, 14); height: 0px; top: 20px;">
															</div>
														</div>
													</td>
												</tr>
											</tbody>
										</table>
									</div>';
	$lessonsProgressTable = $lessonsProgressTableHead . $lessonsProgressTableBody;

	$response = array(
		'success' => true,
		'message' => 'Success',
		'studentsTable' => $studentsTable,
		'lessonsProgressTable' => $lessonsProgressTable
	);

	wp_send_json($response);
}

add_action('wp_ajax_lesson_progress', 'lesson_progress');



function lesson_levels_progress(){

	$course_id = $_POST['cid'];

	$group_id = $_POST['groupid'];

	$lessonNum = $_POST['lesson'];

	//check for the student dashboard 

	$current_user = wp_get_current_user();

	$current_user_role = $current_user->roles[0];

	if ($current_user_role == "student") {

		$user_ids = array(get_current_user_id());
	} else {

		$user_ids = learndash_get_groups_user_ids($group_id);
	}

	$course_steps = get_post_meta($course_id, 'ld_course_steps', true);

	//fetch the course topic and quiz

	if (!$course_steps) {
		wp_send_json(array('success' => false, 'message' => 'Course steps not found.'));
		return;
	}

	$row1 = '<tr><th style="text-align:center !important;min-width: 140px;">Session</th>';
	$row2 = '<tr><td style="text-align:center !important;min-width: 140px;">Session Type</td>';
	$table_body = '';

	if (isset($course_steps['steps']['h']['sfwd-lessons']) && !empty($course_steps['steps']['h']['sfwd-lessons'])) {
		$lessonNumber = 0;
		foreach ($course_steps['steps']['h']['sfwd-lessons'] as $lesson_id => $lesson_data) {
			$lessonNumber++;
			$current = ($lessonNumber == $lessonNum) ? "active" : "";
			$row1 .= '<th><button class="tab-button ' . $current . '" data-tab="tab' . $lessonNumber . '" data-balloon-pos="down" data-balloon="' . get_the_title($lesson_id) . '" style="min-width: 105px;">Session ' . $lessonNumber . ' <span class="lesson-arrow"><span class="line"></span><span class="arrow"></span></span></button></th>';
			$row2 .= '<td><span class="cell-content cell-content1">';
			$levelNumber = 0;

			if (isset($lesson_data['sfwd-topic']) && !empty($lesson_data['sfwd-topic'])) {
				foreach ($lesson_data['sfwd-topic'] as $topic_id => $topic_data) {
					$levelNumber++;
					$row2 .= '<span ><span class="icon-span" data-balloon-pos="down" data-balloon="' . esc_attr(get_the_title($topic_id)) . '"><i class="fa fa-t"></i></span>';
					// Check for sub-quizzes within the topic

					if (isset($topic_data['sfwd-quiz']) && !empty($topic_data['sfwd-quiz'])) {
						$sub_margin_right = 0;
						foreach ($topic_data['sfwd-quiz'] as $sub_quiz_id => $sub_quiz_data) {
							$row2 .= '<div style="border-right: 2px solid black; display: inline-block; ">';
							// Fetch the number of questions for the sub-quiz
							$sub_questions = learndash_get_quiz_questions($sub_quiz_id);
							$sub_question_count = $sub_questions ? count($sub_questions) : 0;
							// Calculate the margin-right based on the number of questions
							$sub_margin_right = $sub_question_count * 36; // Adjust the multiplier as needed for spacing
							// Create the row2 element with the calculated margin
							$row2 .= '<span data-balloon-pos="up" data-balloon="' . esc_attr(get_the_title($sub_quiz_id)) . '" ><span class="icon-span" style="width:' . $sub_margin_right . 'px !important;"><i class="fa fa-q"></i></span></span>';
							$row2 .= '</div>';
						}
					}
				}
			}

			if (isset($lesson_data['sfwd-quiz']) && !empty($lesson_data['sfwd-quiz'])) {
				$margin_right = 0;
				foreach ($lesson_data['sfwd-quiz'] as $quiz_id => $quiz_data) {
					$row2 .= '<div style="border-right: 2px solid black; display: inline-block; ">';
					// Fetch the number of questions for the quiz
					$questions = learndash_get_quiz_questions($quiz_id);
					$question_count = $questions ? count($questions) : 0;
					// Calculate the margin-right based on the number of questions
					$margin_right = $question_count * 36; // Adjust the multiplier as needed for spacing
					// Create the row2 element with the calculated margin
					$row2 .= '<span data-balloon-pos="up" data-balloon="' . esc_attr(get_the_title($quiz_id)) . '"><span class="icon-span" style="width:' . $margin_right . 'px !important;"><i class="fa fa-q"></i></span></span>';
					$row2 .= '</div>';
				}
			}

			if (empty($lesson_data['sfwd-topic']) && empty($lesson_data['sfwd-quiz'])) {
				$levelNumber++;
				$row2 .= '<span><span class="icon-span"><i class="fa fa-t"></i></span></span>';
			}

			$row2 .= '</span>
			</td>';
		}

		$row2 .= '</span>

		</td>';
	} elseif (!empty($course_steps['steps']['h']['sfwd-quiz'])) {

		$lessonNumber = 0;

		foreach ($course_steps['steps']['h']['sfwd-quiz'] as $quiz_id => $lesson_data) {
			$lessonNumber++;
			$current = ($lessonNumber == $lessonNum) ? "active" : "";
			$row1 .= '<th hhh ><button class="tab-button ' . $current . '" data-tab="tab' . $lessonNumber . '" data-balloon-pos="down" data-balloon="' . get_the_title($quiz_id) . '" style="min-width: 105px;">Session ' . $lessonNumber . ' <span class="lesson-arrow"><span class="line"></span><span class="arrow"></span></span></button></th>';
			$row2 .= '<td><span class="cell-content cell-content1">';
			$levelNumber = 0;
			$levelNumber++;
			$row2 .= '<span data-balloon-pos="up" data-balloon="' . esc_attr(get_the_title($quiz_id)) . '"   style="border: 2px solid black;"><span class="icon-span"><i class="fa fa-q"></i></span></span>';
			$row2 .= '</span>
			</td>';
		}

		$row2 .= '</span>
		</td>';
	}

	$row1 .= '</tr>';
	$row2 .= '</tr>';

	foreach ($user_ids as $user_id) {

		$user_progress = get_user_meta($user_id, '_sfwd-course_progress', true);
		$user_data = get_userdata($user_id);
		$first_name = get_user_meta($user_id, 'first_name', true);
		$last_name = get_user_meta($user_id, 'last_name', true);
		if (in_array('organizational_admin', $user_data->roles)){
			continue;
		}
		if (in_array('educator', $user_data->roles)) {
			// If the user is an educator, display "Classroom Progress"
			$studentsTable .= '<tr>';
			$studentsTable .= '<td>Classroom Progress</td>';
			$studentsTable .= '</tr>';
			$row3 = '<tr><td style="text-align:center !important;min-width: 140px;">Classroom Progress</td>';
		} else {
			$row3 = '<tr><td style="text-align:center !important;min-width: 140px;">' . $first_name . ' ' . $last_name . '</td>';
		}
		

		if (isset($course_steps['steps']['h']['sfwd-lessons']) && !empty($course_steps['steps']['h']['sfwd-lessons'])) {
			$lessonNumber = 0;
			foreach ($course_steps['steps']['h']['sfwd-lessons'] as $lesson_id => $lesson_data) {
				$lessonNumber++;
				$lesson_status = isset($user_progress[$course_id]['lessons'][$lesson_id]) ? 'Completed' : 'Not Completed';
				$row3 .= '<td class="tab-content ' . (($lessonNumber == $lessonNum) ? 'active' : '') . '" id="tab' . $lessonNumber . '" data-lesson="' . $lesson_id . '"><div class="uitest-detail-cell cell-content" style="display: inline-flex;align-items: center;justify-content: left;position: relative;white-space: nowrap;"><div style="height: 10px;background-color: rgb(198, 202, 205);position: absolute;left: 10px;right: 10px;"></div>';
				$levelNumber = 0;
				if (isset($lesson_data['sfwd-topic']) && !empty($lesson_data['sfwd-topic'])) {
					foreach ($lesson_data['sfwd-topic'] as $topic_id => $topic_data) {
						$levelNumber++;
						$topic_status = (isset($user_progress[$course_id]['topics'][$lesson_id][$topic_id]) && $user_progress[$course_id]['topics'][$lesson_id][$topic_id] == 1) ? 'style="border-color: rgb(14, 190, 14);border-style: solid;color: #fff;background-color: rgb(14, 190, 14);"' : '';
						$row3 .= '<div class="lessons-levels-number"><div><a href="#" class="progress-bubble-link" data-level="' . $topic_id . '"><div><div style="display:flex;align-items:center;justify-content:center;width:36px;height:36px"><div class="progress-bubble enabled lesson-level-rhombus" ' . $topic_status . '><div style="transform:rotate(-45deg);"><span>' . $levelNumber . '</span></div></div></div></div></a></div></div>';

						// Check for sub-quizzes within the topic and display their status

						if (isset($topic_data['sfwd-quiz']) && !empty($topic_data['sfwd-quiz'])) {
							foreach ($topic_data['sfwd-quiz'] as $sub_quiz_id => $sub_quiz_data) {
								$complete_flag = null;
								$levelNumber++;
								// Fetch quiz progress
								$quiz_progress = learndash_user_get_quiz_progress($user_id, $sub_quiz_id, $course_id);
								$last_viewed_question_key = '_ld_aq_lastViewedQuestion_' . $sub_quiz_id;
								$last_viewed_question = get_user_meta($user_id, $last_viewed_question_key, true);
								// Determine the status based on completion

								$sub_quiz_status = '';
								$is_quiz_data = '';
								if (!empty($quiz_progress)) {
									foreach ($quiz_progress as $progress) {
										if (isset($progress['completed']) && $progress['completed']) {
											$complete_flag = "completed";
											$sub_quiz_status = 'style="display: flex; align-items: center; justify-content: center; font-family: Metropolis, sans-serif; font-weight: 600; font-style: normal; margin: 3px 2px; box-sizing: border-box; letter-spacing: -0.11px; position: relative; white-space: nowrap; width: 34px; height: 34px; max-width: 34px; max-height: 34px; border-radius: 34px; font-size: 16px; line-height: 16px; border-width: 2px; border-color: rgb(14, 190, 14); border-style: solid; color: rgb(255, 255, 255); background-color: rgb(14, 190, 14);"';
											$is_quiz_data = "quiz";
											break;
										}
									}
								} else if (!empty($last_viewed_question)) {

									$complete_flag = "partial";
									$user_saved_data = get_user_meta($user_id, '_ld_advanced_quiz_saved_data', true);
									$quizPostIds = array();

									foreach ($user_saved_data as $key => $value) {
										$quizPostIds[] = $value['quiz_post_id'];
									}

									if (!empty($last_viewed_question) || in_array($sub_quiz_id, $quizPostIds)) {
										// Set different style for in-progress sub-quiz
										$sub_quiz_status = 'style="display: flex; align-items: center; justify-content: center; font-family: Metropolis, sans-serif; font-weight: 600; font-style: normal; margin: 3px 2px; box-sizing: border-box; letter-spacing: -0.11px; position: relative; white-space: nowrap; width: 34px; height: 34px; max-width: 34px; max-height: 34px; border-radius: 34px; font-size: 16px; line-height: 16px; border-width: 2px; border-color: rgb(14, 190, 14); border-style: solid; color: rgb(91, 103, 112); background-color: rgb(254, 254, 254);"';
										$is_quiz_data = "quiz";
									}
								}

								//$row3 .= '<div class="lessons-levels-number"><div><a href="#" class="progress-bubble-link '.$is_quiz_data.'" data-student="' . $user_id . '" data-level="' . $sub_quiz_id . '"><div><div style="display:flex;align-items:center;justify-content:center;width:36px;height:36px"><div class="progress-bubble enabled lesson-level-rhombus" ' . $sub_quiz_status . ' style="display: flex; align-items: center; justify-content: center; font-family: Metropolis, sans-serif; font-weight: 600; font-style: normal; margin: 3px 2px; box-sizing: border-box; letter-spacing: -0.11px; position: relative; white-space: nowrap; width: 34px; height: 34px; max-width: 34px; max-height: 34px; border-radius: 34px; font-size: 16px; line-height: 16px; border-width: 2px; border-color: rgb(198, 202, 205); border-style: solid; color: rgb(91, 103, 112); background-color: rgb(254, 254, 254);"><div style="transform:rotate(-45deg);"><span>' . $levelNumber . '</span></div></div></div></div></a></div></div>';

								// Fetch quiz questions //***

								if ($complete_flag == "completed") {
									$questions = learndash_get_quiz_questions($sub_quiz_id);
									if ($questions) {
										$row3 .= '<div style="border-right: 2px solid black; display: inline-block; ">';
										foreach ($questions as $question_id => $question_data) {
											global $wpdb;
											$quiz_statistic_query = "SELECT * FROM `{$wpdb->prefix}learndash_pro_quiz_statistic` WHERE `question_id` = %d ORDER BY `{$wpdb->prefix}learndash_pro_quiz_statistic`.`statistic_ref_id` DESC";
											$quiz_statistic_row = $wpdb->get_row($wpdb->prepare($quiz_statistic_query, $question_data));
											// print_r($quiz_statistic_row );
											$answer_data = $quiz_statistic_row->correct_count;
											//print_r($answer_data);die();
											// print_r($quiz_statistic_row);die();
											$backgroundColor = ($answer_data == 1) ? '#00c349' : '#f11414';
											$borderColor = ($answer_data == 1) ? '#00c349' : '#f11414';
											$StatusLabel = ($answer_data == 1) ? __('Correct', 'bzw-reports') :__('Incorrect', 'bzw-reports') ;
											// print_r($backgroundColor);die();
											//$row3 .= '<div class="progress-bubble-link" style="display:inline-block;width:20px;position: relative;height:20px;border-radius:50%;border:1px solid black;background-color:' . $backgroundColor . ';margin-left:5px;">' .  $question_data . '</div>';
											$row3 .= '<div data-balloon-pos="up" data-balloon="' . $StatusLabel . '" style="display:inline-block;width:25px;position:relative;height:25px;border-radius:50%;border:1px solid ' . $borderColor . ';background-color:' . $backgroundColor . ';margin-left:5px;margin-right:6px;"><a href="#" class="progress-bubble-link quiz" data-student="' . $user_id . '" data-pro_quiz="' . $pro_quiz_id . '" data-level="' . $sub_quiz_id . '" style="display:block;width:100%;height:100%;line-height:20px;text-align:center;text-decoration:none;color:inherit;"></a></div>';
										}

										$row3 .= '</div>';
									}
								} else {
									//TODO : here 	
									// Get quiz resume data
									$quiz_data = LDLMS_User_Quiz_Resume::get_user_quiz_resume_activity($user_id, $sub_quiz_id, $course_id, 0, true);
									$resume_data = [];
									if (!empty($quiz_data) && isset($quiz_data->activity_meta['reviewBox'])) {
										$resume_data = $quiz_data->activity_meta['reviewBox'];
									}									
									
									$questions = learndash_get_quiz_questions($sub_quiz_id);

									if ($questions) {
										$question_index = 0;
										$row3 .= '<div not-completed style="border-right: 2px solid black; display: inline-block; ">';
										foreach ($questions as $question_id => $question_data) {
											$backgroundColor = 'white'; // Default color
											$borderColor = '#c6cacd';
											$StatusLabel = __('Not Started', 'bzw-reports');
											global $wpdb;
											$quiz_statistic_query = "SELECT * FROM `{$wpdb->prefix}learndash_pro_quiz_statistic` 
												WHERE `question_id` = %d 
												ORDER BY `{$wpdb->prefix}learndash_pro_quiz_statistic`.`statistic_ref_id` DESC";
											$quiz_statistic_row = $wpdb->get_row($wpdb->prepare($quiz_statistic_query, $question_data));
											$answer_data = $quiz_statistic_row->correct_count;
									
											if (!empty($resume_data) && isset($resume_data[$question_index])) {
												$question_status = $resume_data[$question_index];											
												if (isset($question_status['solved']) && isset($question_status['correct']) && $question_status['correct'] == 1) {
													$backgroundColor = '#00c349'; // Correct answer
													$borderColor = '#00c349';
													$StatusLabel = __('Correct', 'bzw-reports');
												} elseif (isset($question_status['solved']) && isset($question_status['incorrect']) && $question_status['incorrect'] == 1) {
													$backgroundColor = '#f11414'; // Incorrect answer
													$borderColor = '#f11414'; // Incorrect answer
													$StatusLabel = __('Incorrect', 'bzw-reports');
												} elseif (isset($question_status['solved']) && $question_status['solved'] == 1 && !isset($question_status['skip'])) {
													$backgroundColor = '#0e0f53'; // Solved color
													$borderColor = '##0e0f53';
													$StatusLabel = __('Solved', 'bzw-reports');
												} elseif (isset($question_status['skip']) && $question_status['skip'] == 1) {
													$backgroundColor = '#F7BA45'; // Skipped color
													$borderColor = '#F7BA45'; // Skipped color
													$StatusLabel = __('Skipped', 'bzw-reports');
												}
											}
												
											$row3 .= '<div course-id = ' . $course_id . ' user-id = ' . $user_id . ' quiz-id= ' . $sub_quiz_id . ' data-balloon-pos="up" data-balloon="' . $StatusLabel . '" style="display:inline-block;width:25px;position:relative;height:25px;border-radius:50%;border:1px solid ' . $borderColor . ';background-color:' . $backgroundColor . ';margin-left:5px;margin-right:6px;"></div>';
											$question_index++;
										}
										$row3 .= '</div>';
									}
								}
							}
						}
					}
				}

				// quiz
				if (isset($lesson_data['sfwd-quiz']) && !empty($lesson_data['sfwd-quiz'])) {
					foreach ($lesson_data['sfwd-quiz'] as $quiz_id => $quiz_data) {
						$complete_flag = null;
						$levelNumber++;
						$quiz_progress = learndash_user_get_quiz_progress($user_id, $quiz_id, $course_id);
						// echo "<pre>";print_r($quiz_progress);die();
						$last_viewed_question = get_user_meta($user_id, '_ld_aq_lastViewedQuestion_' . $quiz_id, true);
						// Determine the status based on completion
						$quiz_status = '';
						$is_quiz_data = '';
						if (!empty($quiz_progress)) {
							$quiz_completed = "";
							foreach ($quiz_progress as $progress) {
								if (isset($progress['completed']) && $progress['completed']) {
									$complete_flag = "completed";
									$quiz_status = 'style="display: flex; align-items: center; justify-content: center; font-family: Metropolis, sans-serif; font-weight: 600; font-style: normal; margin: 3px 2px; box-sizing: border-box; letter-spacing: -0.11px; position: relative; white-space: nowrap; width: 34px; height: 34px; max-width: 34px; max-height: 34px; border-radius: 34px; font-size: 16px; line-height: 16px; border-width: 2px; border-color: rgb(14, 190, 14); border-style: solid; color: rgb(255, 255, 255); background-color: rgb(14, 190, 14);"';
									$quiz_completed = 'completed';
									$is_quiz_data = "quiz";
									break;
								}
							}
						}

						// else if(!empty($last_viewed_question))

						// {



						// }

						// $last_viewed_question = get_user_meta($user_id, '_ld_aq_lastViewedQuestion_' . $quiz_id, true);

						// $quiz_status = empty($last_viewed_question) ? '' : 'style="display: flex; align-items: center; justify-content: center; font-family: Metropolis, sans-serif; font-weight: 600; font-style: normal; margin: 3px 2px; box-sizing: border-box; letter-spacing: -0.11px; position: relative; white-space: nowrap; width: 34px; height: 34px; max-width: 34px; max-height: 34px; border-radius: 34px; font-size: 16px; line-height: 16px; border-width: 2px; border-color: rgb(14, 190, 14); border-style: solid; color: rgb(91, 103, 112); background-color: rgb(254, 254, 254);"';

						$pro_quiz_id = learndash_get_user_activity_meta($quiz_id, 'pro_quizid', true);
						if (empty($pro_quiz_id)) {
							$pro_quiz_id = absint(get_post_meta($quiz_id, 'quiz_pro_id', true));
						}
						$lessons_list = learndash_get_course_steps($course_id, array('sfwd-lessons'));
						$lesson_post_id = $lessons_list[$lessonNumber - 1];
						$lession_progress = learndash_is_lesson_complete($user_id, $lesson_post_id, $course_id);
						$lesson_progress = "border-color: rgb(198, 202, 205); border-style: solid; color: rgb(91, 103, 112); background-color: rgb(254, 254, 254);";
						if ($lession_progress == 1  || $quiz_completed == 'completed') {
							$quiz_status = "";
							$is_quiz_data = "quiz";
							$lesson_progress = 'border-color: rgb(14, 190, 14); border-style: solid; color: #fff; background-color: rgb(14, 190, 14);';
						} else {
							$user_saved_data = get_user_meta($user_id, '_ld_advanced_quiz_saved_data', true);
							$quizPostIds = array();
							foreach ($user_saved_data as $key => $value) {
								$quizPostIds[] = $value['quiz_post_id'];
							}
							if (in_array($quiz_id, $quizPostIds)) {
								$complete_flag = "partial";
								$is_quiz_data = "quiz";
								$quiz_status = 'style="display: flex; align-items: center; justify-content: center; font-family: Metropolis, sans-serif; font-weight: 600; font-style: normal; margin: 3px 2px; box-sizing: border-box; letter-spacing: -0.11px; position: relative; white-space: nowrap; width: 34px; height: 34px; max-width: 34px; max-height: 34px; border-radius: 34px; font-size: 16px; line-height: 16px; border-width: 2px; border-color: rgb(14, 190, 14); border-style: solid; color: rgb(91, 103, 112); background-color: rgb(254, 254, 254);"';
							}
						}

						// Fetch quiz questions //***
						if ($complete_flag == "completed") {
							$questions = learndash_get_quiz_questions($quiz_id);
							if ($questions) {
								$row3 .= '<div style="border-right: 2px solid black; display: inline-block; " >';
								foreach ($questions as $question_id => $question_data) {
									//questionid->questionproid
									//questiondata->questionid
									global $wpdb;
									$quiz_statistic_query = "SELECT * FROM `{$wpdb->prefix}learndash_pro_quiz_statistic` WHERE `question_id` = %d ORDER BY `{$wpdb->prefix}learndash_pro_quiz_statistic`.`statistic_ref_id` DESC";
									$quiz_statistic_row = $wpdb->get_row($wpdb->prepare($quiz_statistic_query, $question_data));
									// print_r($quiz_statistic_row );
									$answer_data = $quiz_statistic_row->correct_count;
									//print_r($answer_data);die();
									// print_r($quiz_statistic_row);die();
									$backgroundColor = ($answer_data == 1) ? '#00c349' : '#f11414';
									// print_r($backgroundColor);die();
									//$row3 .= '<div class="progress-bubble-link" style="display:inline-block;width:20px;position: relative;height:20px;border-radius:50%;border:1px solid black;background-color:' . $backgroundColor . ';margin-left:5px;">' .  $question_data . '</div>';
									$row3 .= '<div completed style="display:inline-block;width:25px;position:relative;height:25px;border-radius:50%;border:1px solid black;background-color:' . $backgroundColor . ';margin-left:5px;margin-right:6px;"><a href="#" class="progress-bubble-link quiz" data-student="' . $user_id . '" data-pro_quiz="' . $pro_quiz_id . '" data-level="' . $quiz_id . '" style="display:block;width:100%;height:100%;line-height:20px;text-align:center;text-decoration:none;color:inherit;"></a></div>';
								}

								$row3 .= '</div>';
							}
						} else if ($complete_flag == "partial") {
							$questions = learndash_get_quiz_questions($quiz_id);
							if ($questions) {
								$row3 .= '<div style="border-right: 2px solid black; display: inline-block; " >';
								foreach ($questions as $question_id => $question_data) {
									global $wpdb;
									// Fetch user's attempt for the question
									$user_saved_data = get_user_meta($user_id, '_ld_advanced_quiz_saved_data', true);
									$user_attempt = null;
									$correct_answer = '';
									if (!empty($user_saved_data) && is_array($user_saved_data)) {
										foreach ($user_saved_data as $key => $data) {
											if ($key == $pro_quiz_id) {
												foreach ($data['questions'] as $data_key => $question_data1) {
													if ($data_key == $question_data) {
														$user_attempt = $question_data1['response']; // User's answer
														break;
													}
												}
											}
										}
									}

									// Fetch the correct answer for the question
									$correct_answer_query = $wpdb->prepare(
										"SELECT answer_data FROM {$wpdb->prefix}learndash_pro_quiz_question WHERE id = %d",
										$question_data
									);

									// print_r($user_attempt);die();	

									// print_r($correct_answer_query);die();

									$correct_answer = $wpdb->get_var($correct_answer_query);

									// print_r($correct_answer);die();



									// // Decode JSON data (assuming the answers are stored in JSON format)

									// $user_answers = json_decode($user_attempt, true);

									// $correct_answers = unserialize($correct_answer);



									// // Check if user's answers match the correct answers

									// $is_correct = ($user_answers == $correct_answers);

									// $backgroundColor = $is_correct ? '#00c349' : '#f11414';

									$correct_answers = unserialize($correct_answer);

									// $correct_answer_values = [];

									// echo "<pre>";
									// print_r($correct_answers);
									// echo "</pre>";

									// die();

									// Extract the correct answers from the unserialized data

									$backgroundColor = 'grey';

									foreach ($correct_answers as $key => $answer) {
										// Check if user selected this answer
										if (isset($user_attempt[$key]) && $user_attempt[$key] == 1) {
											if ($answer->isCorrect()) {
												$backgroundColor = '#00c349';
											} else {
												$backgroundColor = '#f11414';
											}
										}
									}
									//$row3 .= '<div class="progress-bubble-link" style="display:inline-block;width:20px;position:relative;height:20px;border-radius:50%;border:1px solid black;background-color:' . $backgroundColor . ';margin-left:5px;">' . $question_data . '</div>';
									$row3 .= '<div  style="display:inline-block;width:25px;position:relative;height:25px;border-radius:50%;border:1px solid black;background-color:' . $backgroundColor . ';margin-left:5px;margin-right:6px;"><a href="#" class="progress-bubble-link quiz" data-student="' . $user_id . '" data-pro_quiz="' . $pro_quiz_id . '" data-level="' . $quiz_id . '" style="display:block;width:100%;height:100%;line-height:20px;text-align:center;text-decoration:none;color:inherit;"></a></div>';
								}
								$row3 .= '</div>';
							}
						} else {
							//TODO : Here we should 
							//$row3 .= '<div class="lessons-levels-number"><div><a href="#" class="progress-bubble-link '.$is_quiz_data.'" data-student="' . $user_id . '" data-pro_quiz="' . $pro_quiz_id . '" data-level="' . $quiz_id . '"><div><div style="display:flex;align-items:center;justify-content:center;width:36px;height:36px"><div class="progress-bubble enabled lesson-level-rhombus" ' . $quiz_status . ' style="display: flex; align-items: center; justify-content: center; font-family: Metropolis, sans-serif; font-weight: 600; font-style: normal; margin: 3px 2px; box-sizing: border-box; letter-spacing: -0.11px; position: relative; white-space: nowrap; width: 34px; height: 34px; max-width: 34px; max-height: 34px; border-radius: 34px; font-size: 16px; line-height: 16px; border-width: 2px; '.$lesson_progress.'"><div style="transform:rotate(-45deg);"><span>' . $levelNumber . '</span></div></div></div></div></a></div></div>';
							$questions = learndash_get_quiz_questions($quiz_id);
							if ($questions) {
								$row3 .= '<div style="border-right: 2px solid black; display: inline-block; ">';
								foreach ($questions as $question_id => $question_data) {
									//questionid->questionproid
									//questiondata->questionid
									global $wpdb;
									$quiz_statistic_query = "SELECT * FROM `{$wpdb->prefix}learndash_pro_quiz_statistic` WHERE `question_id` = %d ORDER BY `{$wpdb->prefix}learndash_pro_quiz_statistic`.`statistic_ref_id` DESC";
									$quiz_statistic_row = $wpdb->get_row($wpdb->prepare($quiz_statistic_query, $question_data));
									// print_r($quiz_statistic_row );
									$answer_data = $quiz_statistic_row->correct_count;
									//print_r($answer_data);die();
									// print_r($quiz_statistic_row);die();
									$backgroundColor = 'white';
									// print_r($backgroundColor);die();
									//$row3 .= '<div class="progress-bubble-link" style="display:inline-block;width:20px;position: relative;height:20px;border-radius:50%;border:1px solid black;background-color:' . $backgroundColor . ';margin-left:5px;">' .  $question_data . '</div>';
									$row3 .= '<div not completed  style="display:inline-block;width:25px;position:relative;height:25px;border-radius:50%;border:1px solid black;background-color:' . $backgroundColor . ';margin-left:5px;margin-right:6px;"></div>';
								}

								$row3 .= '</div>';
							}
						}

						//***
					}
				}

				if (empty($lesson_data['sfwd-topic']) && empty($lesson_data['sfwd-quiz'])) {
					$levelNumber++;
					$lessons_list = learndash_get_course_steps($course_id, array('sfwd-lessons'));
					$lesson_post_id = $lessons_list[$lessonNumber - 1];
					$lession_progress = learndash_is_lesson_complete($user_id, $lesson_post_id, $course_id);
					$lesson_progress = "";
					if ($lession_progress == 1) {
						$lesson_progress = 'style="border-color: rgb(14, 190, 14);border-style: solid;color: #fff;background-color: rgb(14, 190, 14);"';
					}
					$row3 .= '<div class="lessons-levels-number"><div><a href="#" class="progress-bubble-link"><div><div style="display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px"><div class="progress-bubble enabled lesson-level-rhombus" ' . $lesson_progress . '><div style="transform:rotate(-45deg);"><span>' . $levelNumber . '</span></div></div></div></div></a></div></div>';
				}
				$row3 .= '</div></td>';
			}
		} elseif (isset($course_steps['steps']['h']['sfwd-quiz'])) {
			$lessonNumber = 0;
			foreach ($course_steps['steps']['h']['sfwd-quiz'] as $quiz_id => $lesson_data) {
				$lessonNumber++;
				$lesson_status = isset($user_progress[$course_id]['lessons'][$quiz_id]) ? 'Completed' : 'Not Completed';
				$row3 .= '<td class="tab-content ' . (($lessonNumber == $lessonNum) ? 'active' : '') . '" id="tab' . $lessonNumber . '" data-lesson="' . $lesson_id . '"><div class="uitest-detail-cell cell-content" style="display: flex;align-items: center;justify-content: left;position: relative;white-space: nowrap;"><div style="height: 10px;background-color: rgb(198, 202, 205);position: absolute;left: 10px;right: 10px;"></div>';
				$levelNumber = 0;
				//final quiz

				if (empty($lesson_data['sfwd-topic']) && empty($lesson_data['sfwd-quiz'])) {
					// foreach ($lesson_data as $quiz_id => $quiz_data) {
					$levelNumber++;
					$complete_flag = null;
					$quiz_progress = learndash_user_get_quiz_progress($user_id, $quiz_id, $course_id);
					$user_attempt = null;
					$quiz_status = '';
					$is_quiz_data = "";
					// Determine the status based on completion

					$final_quiz_enable = get_post_meta($quiz_id, 'final_quiz_enable_' . $group_id, true);
					if ($final_quiz_enable == 'yes') {
						if (!empty($quiz_progress)) {
							$quiz_completed = "";
							foreach ($quiz_progress as $progress) {
								if (isset($progress['completed']) && $progress['completed']) {
									$complete_flag = "completed";
									$quiz_status = 'style="display: flex; align-items: center; justify-content: center; font-family: Metropolis, sans-serif; font-weight: 600; font-style: normal; margin: 3px 2px; box-sizing: border-box; letter-spacing: -0.11px; position: relative; white-space: nowrap; width: 34px; height: 34px; max-width: 34px; max-height: 34px; border-radius: 34px; font-size: 16px; line-height: 16px; border-width: 2px; border-color: rgb(14, 190, 14); border-style: solid; color: rgb(255, 255, 255); background-color: rgb(14, 190, 14);"';
									$is_quiz_data = "quiz";
									break;
								}
							}
						}

						// $last_viewed_question = get_user_meta($user_id, '_ld_aq_lastViewedQuestion_' . $quiz_id, true);

						// $quiz_status = empty($last_viewed_question) ? '' : 'style="display: flex; align-items: center; justify-content: center; font-family: Metropolis, sans-serif; font-weight: 600; font-style: normal; margin: 3px 2px; box-sizing: border-box; letter-spacing: -0.11px; position: relative; white-space: nowrap; width: 34px; height: 34px; max-width: 34px; max-height: 34px; border-radius: 34px; font-size: 16px; line-height: 16px; border-width: 2px; border-color: rgb(14, 190, 14); border-style: solid; color: rgb(91, 103, 112); background-color: rgb(254, 254, 254);"';

						// $lession_progress = learndash_is_quiz_complete($user_id, $quiz_id, $course_id);

						if ($lession_progress == 1) {
							$is_quiz_data = "quiz";
							$quiz_status = 'style="display: flex; align-items: center; justify-content: center; font-family: Metropolis, sans-serif; font-weight: 600; font-style: normal; margin: 3px 2px; box-sizing: border-box; letter-spacing: -0.11px; position: relative; white-space: nowrap; width: 34px; height: 34px; max-width: 34px; max-height: 34px; border-radius: 34px; font-size: 16px; line-height: 16px; border-width: 2px; border-color: rgb(14, 190, 14); border-style: solid; color: rgb(255, 255, 255); background-color: rgb(14, 190, 14);"';
						}

						$pro_quiz_id = learndash_get_user_activity_meta($quiz_id, 'pro_quizid', true);
						if (empty($pro_quiz_id)) {
							$pro_quiz_id = absint(get_post_meta($quiz_id, 'quiz_pro_id', true));
						}

						$lessons_list = learndash_get_course_steps($course_id, array('sfwd-lessons'));
						$lesson_post_id = $lessons_list[$lessonNumber - 1];
						$lession_progress = learndash_is_lesson_complete($user_id, $lesson_post_id, $course_id);
						$lesson_progress = "border-color: rgb(198, 202, 205); border-style: solid; color: rgb(91, 103, 112); background-color: rgb(254, 254, 254);";
						if ($lession_progress == 1) {
							$complete_flag = "completed";
							$is_quiz_data = "quiz";
							$lesson_progress = 'border-color: rgb(14, 190, 14); border-style: solid; color: #fff; background-color: rgb(14, 190, 14)';
						} else {
							$user_saved_data = get_user_meta($user_id, '_ld_advanced_quiz_saved_data', true);
							$quizPostIds = array();
							foreach ($user_saved_data as $key => $value) {
								$quizPostIds[] = $value['quiz_post_id'];
							}

							if (in_array($quiz_id, $quizPostIds)) {
								$complete_flag = "partial";
								$is_quiz_data = "quiz";
								$lesson_progress = 'border-color: rgb(14, 190, 14); border-style: solid; color: rgb(91, 103, 112);';
							}
						}

						//$row3 .= '<div class="lessons-levels-number"><div><a href="#" class="progress-bubble-link '.$is_quiz_data.'" data-student="' . $user_id . '" data-pro_quiz="' . $pro_quiz_id . '" data-level="' . $quiz_id . '"><div><div style="display:flex;align-items:center;justify-content:center;width:36px;height:36px"><div class="progress-bubble enabled lesson-level-rhombus" ' . $quiz_status . ' style="display: flex; align-items: center; justify-content: center; font-family: Metropolis, sans-serif; font-weight: 600; font-style: normal; margin: 3px 2px; box-sizing: border-box; letter-spacing: -0.11px; position: relative; white-space: nowrap; width: 34px; height: 34px; max-width: 34px; max-height: 34px; border-radius: 34px; font-size: 16px; line-height: 16px; border-width: 2px; '.$lesson_progress.'"><div style="transform:rotate(-45deg);"><span>' . $levelNumber . '</span></div></div></div></div></a></div></div>';

						// Fetch quiz questions //***

						if ($complete_flag == "completed") {
							$questions = learndash_get_quiz_questions($quiz_id);
							if ($questions) {
								foreach ($questions as $question_id => $question_data) {
									//questionid->questionproid
									//questiondata->questionid
									global $wpdb;
									$quiz_statistic_query = "SELECT * FROM `{$wpdb->prefix}learndash_pro_quiz_statistic` WHERE `question_id` = %d ORDER BY `{$wpdb->prefix}learndash_pro_quiz_statistic`.`statistic_ref_id` DESC";
									$quiz_statistic_row = $wpdb->get_row($wpdb->prepare($quiz_statistic_query, $question_data));
									// print_r($quiz_statistic_row );
									$answer_data = $quiz_statistic_row->correct_count;
									//print_r($answer_data);die();
									// print_r($quiz_statistic_row);die();
									$backgroundColor = ($answer_data == 1) ? '#00c349' : '#f11414';
									// print_r($backgroundColor);die();
									//$row3 .= '<div class="progress-bubble-link" style="display:inline-block;width:20px;position: relative;height:20px;border-radius:50%;border:1px solid black;background-color:' . $backgroundColor . ';margin-left:5px;">' .  $question_data . '</div>';
									$row3 .= '<div  style="display:inline-block;width:20px;position:relative;height:20px;border-radius:50%;border:1px solid black;background-color:' . $backgroundColor . ';margin-left:5px;margin-right:6px;"><a href="#" class="progress-bubble-link quiz" data-student="' . $user_id . '" data-pro_quiz="' . $pro_quiz_id . '" data-level="' . $quiz_id . '" style="display:block;width:100%;height:100%;line-height:20px;text-align:center;text-decoration:none;color:inherit;"></a></div>';
								}
							}
						} else if ($complete_flag == "partial") {
							$questions = learndash_get_quiz_questions($quiz_id);
							if ($questions) {
								foreach ($questions as $question_id => $question_data) {
									global $wpdb;
									// Fetch user's attempt for the question
									$user_saved_data = get_user_meta($user_id, '_ld_advanced_quiz_saved_data', true);
									$user_attempt = null;
									$correct_answer = '';
									if (!empty($user_saved_data) && is_array($user_saved_data)) {
										foreach ($user_saved_data as $key => $data) {
											if ($key == $pro_quiz_id) {
												foreach ($data['questions'] as $data_key => $question_data1) {
													if ($data_key == $question_data) {
														$user_attempt = $question_data1['response']; // User's answer
														break;
													}
												}
											}
										}
									}

									// Fetch the correct answer for the question

									$correct_answer_query = $wpdb->prepare(
										"SELECT answer_data FROM {$wpdb->prefix}learndash_pro_quiz_question WHERE id = %d",
										$question_data
									);

									// print_r($user_attempt);die();	

									// print_r($correct_answer_query);die();

									$correct_answer = $wpdb->get_var($correct_answer_query);

									// print_r($correct_answer);die();

									// // Decode JSON data (assuming the answers are stored in JSON format)

									// $user_answers = json_decode($user_attempt, true);

									// $correct_answers = unserialize($correct_answer);
									// // Check if user's answers match the correct answers

									// $is_correct = ($user_answers == $correct_answers);

									// $backgroundColor = $is_correct ? '#00c349' : '#f11414';

									$correct_answers = unserialize($correct_answer);

									// $correct_answer_values = [];

									// echo "<pre>";
									// print_r($correct_answers);
									// echo "</pre>";

									// die();

									// Extract the correct answers from the unserialized data

									$backgroundColor = 'grey';

									foreach ($correct_answers as $key => $answer) {
										// Check if user selected this answer
										if (isset($user_attempt[$key]) && $user_attempt[$key] == 1) {
											if ($answer->isCorrect()) {
												$backgroundColor = '#00c349';
											} else {
												$backgroundColor = '#f11414';
											}
										}
									}

									//$row3 .= '<div class="progress-bubble-link" style="display:inline-block;width:20px;position:relative;height:20px;border-radius:50%;border:1px solid black;background-color:' . $backgroundColor . ';margin-left:5px;">' . $question_data . '</div>';

									$row3 .= '<div style="display:inline-block;width:20px;position:relative;height:20px;border-radius:50%;border:1px solid black;background-color:' . $backgroundColor . ';margin-left:5px;margin-right:6px;"><a href="#" class="progress-bubble-link quiz" data-student="' . $user_id . '" data-pro_quiz="' . $pro_quiz_id . '" data-level="' . $quiz_id . '" style="display:block;width:100%;height:100%;line-height:20px;text-align:center;text-decoration:none;color:inherit;"></a></div>';
								}
							}
						} else {

							$questions = learndash_get_quiz_questions($quiz_id);
							if ($questions) {
								foreach ($questions as $question_id => $question_data) {
									global $wpdb;
									$quiz_statistic_query = "SELECT * FROM `{$wpdb->prefix}learndash_pro_quiz_statistic` WHERE `question_id` = %d ORDER BY `{$wpdb->prefix}learndash_pro_quiz_statistic`.`statistic_ref_id` DESC";
									$quiz_statistic_row = $wpdb->get_row($wpdb->prepare($quiz_statistic_query, $question_data));
									$answer_data = $quiz_statistic_row->correct_count;
									//print_r($answer_data);die();
									// print_r($quiz_statistic_row);die();
									$backgroundColor = 'white';
									// print_r($backgroundColor);die();
									//$row3 .= '<div class="progress-bubble-link" style="display:inline-block;width:20px;position: relative;height:20px;border-radius:50%;border:1px solid black;background-color:' . $backgroundColor . ';margin-left:5px;">' .  $question_data . '</div>';
									$row3 .= '<div  style="display:inline-block;width:20px;position:relative;height:20px;border-radius:50%;border:1px solid black;background-color:' . $backgroundColor . ';margin-left:5px;margin-right:6px;"></div>';
								}
							}
						}
					}
					//***
					// }
				}
				$row3 .= '</div></td>';
			}
		}
		$row3 .= '</tr>';

		$table_body .= $row3;
	}

	$table = '<table id="levels-progress-table" class="levels-progress-table">' . $row1 . $row2 . $table_body . '</table>';

	$response = array(
		'success' => true,
		'message' => 'Success',
		"data" => $table,
	);

	wp_send_json($response);
}

add_action('wp_ajax_levels_progress', 'lesson_levels_progress');


function assignment_progress(){

	$user_id = get_current_user_id();
	$group_id = sanitize_text_field($_POST['groupid']);
	$course_id = sanitize_text_field($_POST['cid']);

	if (!empty($course_id) && empty($group_id)) {
		$enrolled_users = array(wp_get_current_user()->ID);
	} else {
		$enrolled_users = learndash_get_groups_user_ids($group_id);
	}

	$table_styles = '
        <style>
            .reports-table {
                width: 100%;
                border-collapse: collapse;
                margin: 20px 0;
                font-size: 18px;
                text-align: left;
            }

            .reports-table th, .reports-table td {
                padding: 12px 15px;
                border: 1px solid #ddd;
            }

            .reports-table th {
                background-color: #f4f4f4;
            }

            .reports-table tbody tr:nth-of-type(even) {
                background-color: #f9f9f9;
            }

            .reports-table tbody tr:hover {
                background-color: #f1f1f1;
            }

            .reports-table a {
                color: #3498db;
                text-decoration: none;
            }

            .reports-table a:hover {
                text-decoration: underline;
            }

            .custom-input {
                width: 100px;
                padding: 5px;
                margin-right: 10px;
                border: 1px solid #ddd;
                border-radius: 4px;
            }

            .custom-button {
                padding: 5px 10px;
                background-color: #4CAF50;
                color: white;
                border: none;
                border-radius: 4px;
                cursor: pointer;
            }

            .custom-button:hover {
                background-color: #45a049;
            }
        </style>

    ';

	$studentsTable = $table_styles . '<table class="reports-table"><thead><tr><th>Student</th><th>Assignment</th><th>Grade</th><th>Actions</th></tr></thead><tbody>';

	$check = '';

	foreach ($enrolled_users as $user_id) {

		$user_data = get_userdata($user_id);

		if ($user_data) {

			$first_name = get_user_meta($user_id, 'first_name', true);
			$last_name = get_user_meta($user_id, 'last_name', true);
			// Fetch assignments for the course and user

			$args = array(
				'posts_per_page' => -1,
				'post_type' => 'sfwd-assignment',
				'meta_query' => array(
					'relation' => 'AND',
					array(
						'key' => 'course_id',
						'value' => $course_id,
						'compare' => '='
					),
					array(
						'key' => 'user_id',
						'value' => $user_id,
						'compare' => '='
					)
				)
			);

			$query = new WP_Query($args);

			// Check if the user has assignments

			if ($query->have_posts()) {
				while ($query->have_posts()) {
					$query->the_post();
					$check = '1';
					$assignment_id = get_the_ID();
					$assignment_title = get_the_title();
					$sanitized_title = sanitize_title($assignment_title);
					$upload_dir = wp_upload_dir();
					$assignments_dir_path = $upload_dir['basedir'] . '/assignments/';
					$assignments_dir_url = $upload_dir['baseurl'] . '/assignments/';
					$filename = $assignment_title;
					$file_path = $assignments_dir_path . $filename;
					$file_url = $assignments_dir_url . $filename;
					$assignment_lesson_id = get_post_meta($assignment_id, 'lesson_id', true);
					$assignment_course_id = get_post_meta($assignment_id, 'course_id', true);

					if (!empty($assignment_course_id) && !empty($assignment_lesson_id)) {
						if (learndash_get_setting($assignment_lesson_id, 'lesson_assignment_points_enabled') === 'on' && intval(learndash_get_setting($assignment_lesson_id, 'lesson_assignment_points_amount')) > 0) {
							$max_points = intval(learndash_get_setting($assignment_lesson_id, 'lesson_assignment_points_amount'));
							$current_points = intval(get_post_meta($assignment_id, 'points', true));
							$grade_field = '<form method="POST" action="' . esc_url(admin_url('admin-post.php')) . '" style="display: flex; align-items: center;">';
							$grade_field .= '<input type="hidden" name="action" value="update_assignment_points">';
							$grade_field .= '<input type="hidden" name="user_id" value="' . $user_id . '">';
							$grade_field .= '<input type="hidden" name="lesson_id" value="' . $assignment_lesson_id . '">';
							$grade_field .= '<input type="hidden" name="assignment_id" value="' . absint($assignment_id) . '">';
							$grade_field .= '<div style="display:flex;"><input name="assignment-points" type="number" min="0" max="' . absint($max_points) . '" value="' . absint($current_points) . '" class="custom-input" style="margin-right: 10px;">';
							$grade_field .= '<span style="margin-right: 10px;">/' . $max_points . '</span></div>';
							$update_text = learndash_is_assignment_approved_by_meta($assignment_id) ? esc_html__('Update', 'learndash') : esc_html__('Update & Approve', 'learndash');
							$grade_field .= '<input name="save" type="submit" class="custom-button" value="' . esc_attr($update_text) . '">';
							$grade_field .= '</form>';
						} else {
							$grade_field = '<p>' . esc_html__('Points not enabled', 'learndash') . '</p>';
						}
					}

					$studentsTable .= '<tr>';
					$studentsTable .= '<td>' . esc_html($first_name) . ' ' . esc_html($last_name) . '</td>';
					$studentsTable .= '<td>' . esc_html($assignment_title) . '</td>';
					$studentsTable .= '<td>' . $grade_field . '  ' . '</td>';
					$studentsTable .= '<td><a href="' . esc_url($file_url) . '" target="_blank">See Assignment</a></td>';
					$studentsTable .= '</tr>';
				}

				wp_reset_postdata();
			}
		}
	}

	if (empty($check)) {
		$studentsTable = '<tr><td style="border:none">' . __('No Assignment found', 'bzw-reports') . ' </td></tr>';
	}

	$studentsTable .= '</tbody></table>';

	$response = array(
		'success' => true,
		'message' => 'Success',
		'studentsTable' => $studentsTable
	);

	wp_send_json($response);
}

add_action('wp_ajax_assignment_progress', 'assignment_progress');

//add_action('bp_init', 'assessment_classroom');
function assessment_classroom(){
	$classroom_id = 691;
	$assessments = get_post_assessments($classroom_id);
	$pre_assessment = get_classroom_assessments($classroom_id);
    /* 
	echo '<pre>';
	var_dump( $pre_assessment );
	echo '</pre>'; */

	$user_id = 10376; //Emily Clark
	$post_quizz = 77502; //Post assessment
	$pre_quizz = 77503; //Pre assessment

	$user_pre_quiz_has_completed = user_has_completed_quiz($user_id, $pre_quizz, null);
	$user_post_quiz_has_completed = user_has_completed_quiz($user_id, $post_quizz, null);

	$user_quiz_has_completed = user_has_completed_quiz($user_id, $pre_quizz);
	$complete_flag = $user_quiz_has_completed ? 'completed' : null;

	$quiz_progress_user = learndash_user_get_quiz_progress($user_id, $pre_quizz);
	

	/* echo '<pre>';
	var_dump( $quiz_progress_user );
	echo '</pre>'; */

	echo '<pre> Emily Clark has_completed $pre_quizz : ';
	var_dump( $user_pre_quiz_has_completed );
	echo '</pre>';
	echo '<pre> Emily Clark has_completed $post_quizz :  ';
	var_dump( $user_post_quiz_has_completed );
	echo '</pre>';

	/* echo '<pre> user_has_completed_quiz : ';
	var_dump( user_has_completed_quiz($user_id, $quizz) );
	echo '</pre>'; */

	//user_has_completed_quiz($user_id, $quizz);
	// Get quiz resume data
	$quiz_data = LDLMS_User_Quiz_Resume::get_user_quiz_resume_activity($user_id, $pre_quizz, 0, 0, true);
	$resume_data = [];
	if (!empty($quiz_data) && isset($quiz_data->activity_meta['reviewBox'])) {
		$resume_data = $quiz_data->activity_meta['reviewBox'];
	}

	/* echo '<pre>';
	var_dump( $quiz_data );
	echo '</pre>'; */

}

function generate_comparison_table($pre_quiz_id, $post_quiz_id, $students) {
    $comparisonTable = '<table class="reports-table"><thead><tr>';
    $comparisonTable .= '<th>' . __('Student', 'bzw-reports') . '</th>';
    $comparisonTable .= '<th>' . __('Pre-Assessment %', 'bzw-reports') . '</th>';
    $comparisonTable .= '<th>' . __('Post-Assessment %', 'bzw-reports') . '</th>';
    $comparisonTable .= '<th>' . __('Progress', 'bzw-reports') . '</th>';
    $comparisonTable .= '</tr></thead><tbody>';

    foreach ($students as $user_id) {
        $user_data = get_userdata($user_id);
        if (!$user_data) continue;

        $first_name = get_user_meta($user_id, 'first_name', true);
        $last_name = get_user_meta($user_id, 'last_name', true);

        // Calculate Pre-Assessment Percentage
        $pre_questions = learndash_get_quiz_questions($pre_quiz_id);
        $pre_total_questions = count($pre_questions);
        $pre_completed_questions = calculate_completed_questions($user_id, $pre_quiz_id, $pre_total_questions);
        $pre_percentage = $pre_total_questions > 0 
            ? ($pre_completed_questions / $pre_total_questions) * 100 
            : 0;

        // Calculate Post-Assessment Percentage
        $post_questions = learndash_get_quiz_questions($post_quiz_id);
        $post_total_questions = count($post_questions);
        $post_completed_questions = calculate_completed_questions($user_id, $post_quiz_id, $post_total_questions);
        $post_percentage = $post_total_questions > 0 
            ? ($post_completed_questions / $post_total_questions) * 100 
            : 0;

        // Calculate Progress
        $progress = $post_percentage - $pre_percentage;
        $progress_class = $progress > 0 ? 'progress-positive' : 
                          ($progress < 0 ? 'progress-negative' : 'progress-neutral');
        $progress_symbol = $progress > 0 ? '▲' : 
                           ($progress < 0 ? '▼' : '➖');

        $comparisonTable .= '<tr>';
        $comparisonTable .= '<td>' . esc_html($first_name) . ' ' . esc_html($last_name) . '</td>';
        $comparisonTable .= '<td style="text-align: center;">' . number_format($pre_percentage, 2) . '%</td>';
        $comparisonTable .= '<td style="text-align: center;">' . number_format($post_percentage, 2) . '%</td>';
        $comparisonTable .= '<td style="text-align: center;" class="' . $progress_class . '">' . 
            $progress_symbol . ' ' . number_format($progress, 2) . '%</td>';
        $comparisonTable .= '</tr>';
    }

    $comparisonTable .= '</tbody></table>';

    // Add some inline styles for progress
    $comparisonTable .= '
    <style>
        .progress-positive { color: green; }
        .progress-negative { color: red; }
        .progress-neutral { color: gray; }
    </style>';

    return $comparisonTable;
}

function calculate_completed_questions($user_id, $quiz_id, $total_questions) {
    $pro_quiz_id = learndash_get_user_activity_meta($quiz_id, 'pro_quizid', true);
    if (empty($pro_quiz_id)) {
        $pro_quiz_id = absint(get_post_meta($quiz_id, 'quiz_pro_id', true));
    }

    $completed_questions = 0;
    global $wpdb;

    // Get the statistic reference ID for this user and quiz
    $statistic_ref_query = $wpdb->prepare(
        "SELECT statistic_ref_id FROM `{$wpdb->prefix}learndash_pro_quiz_statistic_ref` 
        WHERE user_id = %d AND quiz_id = %d 
        ORDER BY statistic_ref_id DESC 
        LIMIT 1",
        $user_id, 
        $pro_quiz_id
    );
    $statistic_ref_id = $wpdb->get_var($statistic_ref_query);

    if ($statistic_ref_id) {
        $quizzQuetions = learndash_get_quiz_questions($quiz_id);
        foreach ($quizzQuetions as $question_id => $question_data) {
            // Query the specific statistic for this reference ID and question
            $quiz_statistic_query = $wpdb->prepare(
                "SELECT * FROM `{$wpdb->prefix}learndash_pro_quiz_statistic` 
                WHERE `statistic_ref_id` = %d AND `question_id` = %d 
                LIMIT 1",
                $statistic_ref_id,
                $question_data
            );
            $quiz_statistic_row = $wpdb->get_row($quiz_statistic_query);

            if ($quiz_statistic_row && $quiz_statistic_row->correct_count == 1) {
                $completed_questions++;
            }
        }
    }

    return $completed_questions;
}

//for the assessment view

function generate_assessment_table($quizz, $students, $assessment_type) {
    $studentsTable = '<table class="reports-table"><thead><tr>';
    $studentsTable .= '<th>' . __('Student', 'bzw-reports') . '</th>';
    $studentsTable .= '<th>' . __('Status', 'bzw-reports') . '</th>';
    $studentsTable .= '<th>' . __('General %', 'bzw-reports') . '</th>';
    $studentsTable .= '<th>' . $assessment_type . ' (' . esc_html(get_the_title($quizz)) . ')</th>';
    $studentsTable .= '</tr></thead><tbody>';

    foreach ($students as $user_id) {
        // Reset local variables for each student
        $user_data = get_userdata($user_id);
        if (!$user_data) continue;

        $first_name = get_user_meta($user_id, 'first_name', true);
        $last_name = get_user_meta($user_id, 'last_name', true);

        $quizzQuetions = learndash_get_quiz_questions($quizz);
        $total_questions = count($quizzQuetions);
        $completed_questions = 0;
        
        $user_quiz_has_completed = user_has_completed_quiz($user_id, $quizz, null);
        $complete_flag = $user_quiz_has_completed ? 'completed' : null;
        
        $pro_quiz_id = learndash_get_user_activity_meta($quizz, 'pro_quizid', true);
        if (empty($pro_quiz_id)) {
            $pro_quiz_id = absint(get_post_meta($quizz, 'quiz_pro_id', true));
        }

        // Get quiz resume data
        $quiz_data = LDLMS_User_Quiz_Resume::get_user_quiz_resume_activity($user_id, $quizz, 0, 0, true);
        $resume_data = !empty($quiz_data) && isset($quiz_data->activity_meta['reviewBox']) ? $quiz_data->activity_meta['reviewBox'] : [];

        // Calculate completed questions
        if ($complete_flag == "completed") {
			global $wpdb;
			foreach ($quizzQuetions as $question_id => $question_data) {
				// Get the statistic reference ID for this user and quiz
				$statistic_ref_query = $wpdb->prepare(
					"SELECT statistic_ref_id FROM `{$wpdb->prefix}learndash_pro_quiz_statistic_ref` 
					WHERE user_id = %d AND quiz_id = %d 
					ORDER BY statistic_ref_id DESC 
					LIMIT 1",
					$user_id, 
					$pro_quiz_id
				);
				$statistic_ref_id = $wpdb->get_var($statistic_ref_query);
		
				if ($statistic_ref_id) {
					// Now query the specific statistic for this reference ID and question
					$quiz_statistic_query = $wpdb->prepare(
						"SELECT * FROM `{$wpdb->prefix}learndash_pro_quiz_statistic` 
						WHERE `statistic_ref_id` = %d AND `question_id` = %d 
						LIMIT 1",
						$statistic_ref_id,
						$question_data
					);
					$quiz_statistic_row = $wpdb->get_row($quiz_statistic_query);
		
					if ($quiz_statistic_row && $quiz_statistic_row->correct_count == 1) {
						$completed_questions++;
					}
				}
			}
		} else {
            if (!empty($resume_data)) {
                foreach ($resume_data as $question_status) {
                    if ((isset($question_status['solved']) && $question_status['solved'] == 1) ||
                        (isset($question_status['skip']) && $question_status['skip'] == 1)) {
                        $completed_questions++;
                    }
                }
            }
        }

        // Calculate completion percentage
        $completion_percentage = $total_questions > 0 && $complete_flag == "completed" 
            ? ($completed_questions / $total_questions) * 100 
            : 0;

        // Determine assessment status
        if ($complete_flag == "completed" && empty($resume_data)) {
            $assessment_status = __('Completed', 'bzw-reports');
        } elseif ($completion_percentage > 0 || !empty($resume_data)) {
            $assessment_status = __('In Progress', 'bzw-reports');
        } else {
            $assessment_status = __('Not Started', 'bzw-reports');
        }

        // Start row for this student
        $studentsTable .= '<tr>';
        $studentsTable .= '<td id="' . $user_id . '" style="text-align: center !important;min-width: 180px;">' . 
            esc_html($first_name) . ' ' . esc_html($last_name) . '</td>';
        $studentsTable .= '<td style="text-align: center !important;min-width: 100px;">' . $assessment_status . '</td>';
        $studentsTable .= '<td style="text-align: center !important;min-width: 100px;">' . 
            number_format($completion_percentage, 2) . '%</td>';

        // Question bubbles
        $studentsTable .= '<td><div class="uitest-detail-cell cell-content" style="display: inline-flex;align-items: center;justify-content: left;position: relative;white-space: nowrap;">';
        $studentsTable .= '<div style="height: 10px; background-color: rgb(198, 202, 205);position: absolute;left: 10px;right: 10px;"></div>';

        if ($quizzQuetions) {
            $question_index = 0;
            $question_number = $question_index + 1;
            foreach ($quizzQuetions as $question_id => $question_data) {
                $backgroundColor = 'white';
                $borderColor = '#c6cacd';
				$questionNumberColor = '#333'; 
                $StatusLabel = __('Not Started', 'bzw-reports');

                if ($complete_flag == "completed") {
					$questionNumberColor = '#fff';
					global $wpdb;
					// First, get the statistic reference ID for this specific user and quiz
					$statistic_ref_query = $wpdb->prepare(
						"SELECT statistic_ref_id FROM `{$wpdb->prefix}learndash_pro_quiz_statistic_ref` 
						WHERE user_id = %d AND quiz_id = %d 
						ORDER BY statistic_ref_id DESC 
						LIMIT 1",
						$user_id, 
						$pro_quiz_id
					);
					$statistic_ref_id = $wpdb->get_var($statistic_ref_query);
				
					if ($statistic_ref_id) {
						// Query statistics for this specific user's quiz attempt
						$quiz_statistic_query = $wpdb->prepare(
							"SELECT * FROM `{$wpdb->prefix}learndash_pro_quiz_statistic` 
							WHERE `statistic_ref_id` = %d AND `question_id` = %d 
							LIMIT 1",
							$statistic_ref_id,
							$question_data
						);
						$quiz_statistic_row = $wpdb->get_row($quiz_statistic_query);
						
						$backgroundColor = ($quiz_statistic_row && $quiz_statistic_row->correct_count == 1) ? '#00c349' : '#f11414';
						$borderColor = ($quiz_statistic_row && $quiz_statistic_row->correct_count == 1) ? '#00c349' : '#f11414';
						$StatusLabel = ($quiz_statistic_row && $quiz_statistic_row->correct_count == 1) ? __('Correct', 'bzw-reports') : __('Incorrect', 'bzw-reports');
					} else {
						// Default to incorrect if no statistic found
						$backgroundColor = '#f11414';
						$borderColor = '#f11414';
						$StatusLabel = __('Incorrect', 'bzw-reports');
					}
				} else {
                    if (!empty($resume_data) && isset($resume_data[$question_index])) {
                        $question_status = $resume_data[$question_index];
                        if (isset($question_status['solved']) && $question_status['solved'] == 1) {
                            $backgroundColor = '#0e0f53';
                            $borderColor = '#0e0f53';
                            $StatusLabel = __('Solved', 'bzw-reports');
							$questionNumberColor = '#fff';
                        } elseif (isset($question_status['skip']) && $question_status['skip'] == 1) {
                            $backgroundColor = '#F7BA45';
                            $borderColor = '#F7BA45';
                            $StatusLabel = __('Skipped', 'bzw-reports');
							$questionNumberColor = '#fff';
                        }
                    }
                }

                $bubble_html = '<div data-balloon-pos="up" data-balloon="' . $StatusLabel . '" style="display:inline-flex; align-items: center; justify-content: center; width: 30px; height: 35px;position:relative; border-radius:5px;border:1px solid ' . $borderColor . ';background-color:' . $backgroundColor . ';margin-left:5px; margin-right:6px;';
                
                if ($complete_flag != "completed") {
                    $bubble_html .= 'cursor:not-allowed;"><span style="color:  ' . $questionNumberColor . ';">' . $question_number . '</span>'; 
                } else {
                    $bubble_html .= '"><span style="color:  ' . $questionNumberColor . ';">' . $question_number . '</span>'; 
                    $bubble_html .= '<a href="#" class="progress-bubble-link quiz" data-student="' . $user_id . '" data-pro_quiz="' . $pro_quiz_id . '" data-level="' . $quizz . '" style="position: absolute; display:block;width:100%;height:100%;line-height:20px;text-align:center;text-decoration:none;color:inherit;"></a>';
                }
                
                $bubble_html .= '</div>';
                $studentsTable .= $bubble_html;
                
                $question_index++;
                $question_number++;
            }
        }

        $studentsTable .= '</div></td></tr>';
    }

    $studentsTable .= '</tbody></table>';
    return $studentsTable;
}

add_action('wp_ajax_assessment_progress', 'assessment_progress');

function assessment_progress() {
    $user_id = get_current_user_id();
    $group_id_ = sanitize_text_field($_POST['groupid']);
    $course_id = sanitize_text_field($_POST['cid']);   
    $classroom_id = get_post_meta($group_id_, '_sync_group_id', true);
    $assessments = get_classroom_assessments($classroom_id);
    $students = is_student() ? array(get_current_user_id()) : get_classroom_students($classroom_id);
    
    if(is_student()){
        $bp_group_id_ = get_student_classroom_for_year(get_current_user_id());
        $group_id_ =  bp_ld_sync( 'buddypress' )->helpers->getLearndashGroupId( $bp_group_id_ );
    }

	// Table styles
	$table_styles = '	 
		<style>
		.assessment-row {
			display: flex;
			align-items: center;
			justify-content: center;
			border: 1px solid gainsboro;
			overflow: scroll;
		}
		.reports-table {
			width: 100%;
			border-collapse: collapse;
			margin: 20px 0;
			font-size: 18px;
			text-align: left;
		}

		.reports-table th, .reports-table td {
			padding: 12px 15px;
			border: 1px solid #ddd;
			text-align: center;
		}

		.reports-table th {
			background-color: #f4f4f4;
		}

		.reports-table tbody tr:nth-of-type(even) {
			background-color: #f9f9f9;
		}

		.reports-table tbody tr:hover {
			background-color: #f1f1f1;
		}

		.reports-table a {
			color: #3498db;
			text-decoration: none;
		}

		.reports-table a:hover {
			text-decoration: underline;
		}

		.custom-input {
			width: 100px;
			padding: 5px;
			margin-right: 10px;
			border: 1px solid #ddd;
			border-radius: 4px;
		}

		.custom-button {
			padding: 5px 10px;
			background-color: #4CAF50;
			color: white;
			border: none;
			border-radius: 4px;
			cursor: pointer;
		}

		.custom-button:hover {
			background-color: #45a049;
		}
		.ui-tabs-nav {
			display: flex;
			align-items: center;
			justify-content: center;
			flex-wrap: wrap;
		}

		.ui-tabs-nav li.ui-tab {
			background-color: #f5f5f5;
			float: left;
			margin: 0;
			padding: 10px;
			overflow: hidden;
			border-right: 1px solid #D6D6D6;
		}

		.ui-tabs-nav li.ui-tab a {
			color: #333;
			font-size: 15px;
			font-weight: 500;
			padding: 20px 30px;
		}

		.ui-tabs-nav li.ui-tab:hover {
			background-color: #d3d3d3;
			color: #4f4d4d;
		}

		.ui-tabs-nav li.ui-tab.ui-state-active {
			background-color: #0e0f53;
		}

		.ui-tabs-nav li.ui-tab.ui-state-active a {
			font-weight: 600;
			color: #FFF;
		}

		.ui-tabs-nav li.ui-tab:last-child {
			border-radius: 0 8px 8px 0 !important;
			border-right: 0;
		}

		.ui-tabs-nav li.ui-tab:first-child {
			border-radius: 8px 0 0 8px;
		}

		.ui-tabs-nav li.ui-tab:first-child:last-child {
			border-radius: 8px !important;
		}
	</style>';

    // Initialize tabs structure
    $output = $table_styles . '<div id="assessments-content-body">';
    
    // Create tabs for both pre and post assessments
    $output .= '<ul>';
    
    // Pre-assessments tab
    if (!empty($assessments['pre_assessments'])) {
        $pre_quiz = $assessments['pre_assessments'][0];
        $output .= '<li><a href="#assessment-pre-' . esc_attr($pre_quiz['id']) . '">Pre-Assessment</a></li>';
    }
    
    // Post-assessments tab
    if (!empty($assessments['post_assessments'])) {
        $post_quiz = $assessments['post_assessments'][0];
        $output .= '<li><a href="#assessment-post-' . esc_attr($post_quiz['id']) . '">Post-Assessment</a></li>';
    }

	// Comparison Table
	if (!empty($assessments['pre_assessments']) && !empty($assessments['post_assessments'])) {
        $output .= '<li><a href="#assessment-comparison">Progress Comparaison</a></li>';
    }
    
    $output .= '</ul>';

    // Process Pre-Assessment
    if (!empty($assessments['pre_assessments'])) {
        $pre_quiz = $assessments['pre_assessments'][0];
        $output .= '<div id="assessment-pre-' . esc_attr($pre_quiz['id']) . '" class="assessment-content">';
        $output .= generate_assessment_table($pre_quiz['id'], $students, 'Pre-Assessment');
        $output .= '</div>';
    }

    // Process Post-Assessment
    if (!empty($assessments['post_assessments'])) {
        $post_quiz = $assessments['post_assessments'][0];
        $output .= '<div id="assessment-post-' . esc_attr($post_quiz['id']) . '" class="assessment-content">';
        $output .= generate_assessment_table($post_quiz['id'], $students, 'Post-Assessment');
        $output .= '</div>';
    }

     // Comparison Table
	 if (!empty($assessments['pre_assessments']) && !empty($assessments['post_assessments'])) {
        $pre_quiz = $assessments['pre_assessments'][0];
        $post_quiz = $assessments['post_assessments'][0];
        $output .= '<div id="assessment-comparison" class="assessment-content">';
        $output .= generate_comparison_table($pre_quiz['id'], $post_quiz['id'], $students);
        $output .= '</div>';
    }

    $output .= '</div>';
    
    wp_send_json(array(
        'success' => true,
        'message' => 'Success',
        'studentsTable' => $output,
        'assessments' => $assessments
    ));
}

//for the assessment view

function handle_update_assignment_points(){

	// Check if the necessary fields are set

	if (isset($_POST['assignment_id']) && isset($_POST['assignment-points']) && isset($_POST['save'])) {

		$assignment_id = absint($_POST['assignment_id']);

		$points = intval($_POST['assignment-points']);

		// Update the points meta for the assignment
		update_post_meta($assignment_id, 'points', $points);

		learndash_approve_assignment($_POST['user_id'],  $_POST['lesson_id'], $assignment_id);

		// Redirect back to the previous page

		wp_redirect(wp_get_referer());

		exit;
	}
}

add_action('admin_post_nopriv_update_assignment_points', 'handle_update_assignment_points');

add_action('admin_post_update_assignment_points', 'handle_update_assignment_points');


function get_detailed_quiz_info($user_id, $quiz_attempt_data){
	$quiz_id = $quiz_attempt_data['quiz'];
	$statistic_ref_id = $quiz_attempt_data['statistic_ref_id'];
	// Load the ProQuiz model for statistics
	if (class_exists('WpProQuiz_Model_StatisticRefModel')) {
		$statistic_ref_model = new WpProQuiz_Model_StatisticRefModel();
		$statistic_ref_model->set_ref_id($statistic_ref_id);
		if (class_exists('WpProQuiz_Model_StatisticModel')) {
			$statistic_model = new WpProQuiz_Model_StatisticModel();
			$statistic_model->set_ref_id($statistic_ref_id);
			// Retrieve question statistics
			$statistic_data = $statistic_model->fetchAllByRefId($statistic_ref_id);
			if (!empty($statistic_data)) {
				foreach ($statistic_data as $statistic) {
					$question_id = $statistic->get_question_id();
					$question = get_post($question_id);
					echo "Question: " . $question->post_title . "<br>";
					echo "Question ID: " . $question_id . "<br>";
					echo "Points Scored: " . $statistic->get_points() . "<br>";
					echo "Points Total: " . $statistic->get_max_points() . "<br>";
					echo "Correct: " . ($statistic->get_correct() ? 'Yes' : 'No') . "<br>";
					echo "<hr>";
				}
			} else {
				echo "No detailed question data found.";
			}
		}
	}
}

function quiz_topic_report(){

	global $wpdb;
	$user_id = $_POST['student'];
	$course_id = $_POST['cid'];
	$quiz_id = $_POST['level'];
	$quiz_pro_id = get_post_meta($quiz_id, 'quiz_pro_id', true);

	// error_reporting(E_ALL); ini_set("display_errors", 1); 

	$query = "SELECT statistic_ref_id,quiz_id
		FROM {$wpdb->prefix}learndash_pro_quiz_statistic_ref
		WHERE quiz_id = %d 
		AND user_id = %d 
		AND (course_post_id = %d OR course_post_id = 0)";

	// /AND course_post_id = %d";
	$results = $wpdb->get_results($wpdb->prepare($query, $quiz_pro_id, $user_id, $course_id));
	// print_r($results);die();
	$user_saved_data = get_user_meta($user_id, '_ld_advanced_quiz_saved_data', true);

	//Iterate the loop if quiz completed 
	if (!empty($results)) {
		$last_result = end($results);
		$ref_id = $last_result->statistic_ref_id;
		$quiz_pro_id = $last_result->quiz_id;
		// echo $ref_id . ", " . $quiz_pro_id;
		$statistic_nonce = esc_attr(wp_create_nonce('statistic_nonce_' . $ref_id . '_' . get_current_user_id() . '_' . $user_id));;
		$avg = 0;

		// echo $statistic_nonce;

		$_POST['data'] = array(
			'quizId' => $quiz_pro_id,
			'userId' => $user_id,
			'refId' => $ref_id,
			'statistic_nonce' => $statistic_nonce,
			'avg' => $avg
		);

		$_POST['func'] = "statisticLoadUser";
		$LD_AQ_WpProQuiz_Controller_Ajax = new LD_AQ_WpProQuiz_Controller_Ajax();
		$quizResponse = $LD_AQ_WpProQuiz_Controller_Ajax->ajax_statistic_load_user();
		wp_send_json_success();

	} else if (!empty($user_saved_data)) {
		ob_start();
		// $sfwd_lms_dir = plugin_dir_url( SFWD_LMS_PLUGIN_FILE );
		$filepath = WP_PLUGIN_DIR . '/sfwd-lms/themes/legacy/templates/learndash_quiz_statistics.min.css';
		$css_content = file_get_contents($filepath);

	?>

		<style type="text/css">
			<?php echo $css_content; ?>
		</style>

		<?php
		$pro_quiz_id = learndash_get_user_activity_meta($quiz_id, 'pro_quizid', true);
		if (empty($pro_quiz_id)) {
			$pro_quiz_id = absint(get_post_meta($quiz_id, 'quiz_pro_id', true));
		}
		$quizId = $pro_quiz_id;
		if ((isset($quizId)) && (! empty($quizId))) {
			$quizMapper = new WpProQuiz_Model_QuizMapper();
			$quiz       = $quizMapper->fetch(intval($quizId));
		} else {
			return;
		}
		?>
		<h2>
			<?php
			$userId = $user_id;
			$user_info = get_userdata($userId);
			if ($user_info) {
				$first_name = get_user_meta($user_id, 'first_name', true);
				$last_name = get_user_meta($user_id, 'last_name', true);
				$username = $first_name . ' ' . $last_name;
				printf(esc_html_x('User statistics: %s', 'placeholder: user name', 'learndash'), esc_html($username));
			}

			?>

		</h2>
		<h2>

		</h2>
		<table class="wp-list-table widefat" style="margin-top: 20px;">
			<thead>
				<tr>
					<th scope="col" style="width: 50px;"></th>
					<th scope="col"><?php esc_html_e('Question', 'learndash'); ?></th>
					<th scope="col" style="width: 100px;"><?php esc_html_e('Points', 'learndash'); ?></th>
					<th scope="col" style="width: 100px;"><?php esc_html_e('Correct', 'learndash'); ?></th>
					<th scope="col" style="width: 100px;"><?php esc_html_e('Incorrect', 'learndash'); ?></th>
					<th scope="col" style="width: 100px;"><?php esc_html_e('Hints used', 'learndash'); ?></th>
					<th scope="col" style="width: 100px;"><?php esc_html_e('Time', 'learndash'); ?> <span style="font-size: x-small;">(hh:mm:ss)</span></th>
					<th scope="col" style="width: 100px;"><?php esc_html_e('Points scored', 'learndash'); ?></th>
					<th scope="col" style="width: 95px;"><?php esc_html_e('Results', 'learndash'); ?></th>
				</tr>

			</thead>

			<tbody>

				<?php
				$gCorrect   = 0;
				$gIncorrect = 0;
				$gHintCount = 0;
				$gPoints    = 0;
				$gGPoints   = 0;
				$gTime      = 0;
				$View_AnswerData = new WpProQuiz_View_StatisticsAjax();
				$user_saved_data = get_user_meta($user_id, '_ld_advanced_quiz_saved_data', true);
				$matched_data = [];
				$userStatistic = array();
				if (!empty($user_saved_data) && is_array($user_saved_data)) {
					global $wpdb;
					$table_name = $wpdb->prefix . 'learndash_pro_quiz_question';
					foreach ($user_saved_data as $key => $data) {
						if ($key == $pro_quiz_id) {
							foreach ($data['questions'] as $key => $data) {
								$question_post_id = $data['question_post_id'];
								$question_pro_id = $data['question_pro_id'];
								$query = $wpdb->prepare(
									"SELECT * FROM $table_name WHERE id = %d",
									$key
								);

								$question = $wpdb->get_row($query, ARRAY_A);
								$quiz_nonce = '';
								$current_user_id = get_current_user_id();
								if (! empty($current_user_id)) {
									$quiz_nonce = wp_create_nonce('sfwd-quiz-nonce-' . $quiz_id . '-' . $pro_quiz_id . '-' . $current_user_id);
								} else {
									$quiz_nonce = wp_create_nonce('sfwd-quiz-nonce-' . $quiz_id . '-' . $pro_quiz_id . '-0');
								}

								if ($question) {

									$answerType = $question['answer_type'];
									$correct = 0;

									$incorrect = 0;

									if ($answerType == 'essay') {

										// echo "question_pro_id " . $question_pro_id;

										$quiz_statistic_query = "SELECT correct_count,incorrect_count,points,answer_data

											FROM {$wpdb->prefix}learndash_pro_quiz_statistic

											WHERE question_id = %d AND statistic_ref_id = (

												SELECT MAX(statistic_ref_id)

												FROM {$wpdb->prefix}learndash_pro_quiz_statistic_ref

												WHERE quiz_id = %d 

												AND user_id = %d

											)";

										$quiz_statistic_row = $wpdb->get_row($wpdb->prepare($quiz_statistic_query, $question_pro_id, $pro_quiz_id, $user_id));

										// print_r($quiz_statistic_row);die();

										$answer_data = json_decode($quiz_statistic_row->answer_data, true);



										$statistcAnswerData = $answer_data;

										// $correct = $quiz_statistic_row->correct_count;

										// $incorrect = $quiz_statistic_row->incorrect_count - $correct;

										$incorrect = $quiz_statistic_row->incorrect_count;

										$points = $quiz_statistic_row->points;

										$correct = $points;
									} else {

										// $statistcAnswerData = $data['answer_data'];

										$statistcAnswerData = $data['response'];
									}



									$data1 = array(

										'quizId' => $pro_quiz_id,

										'quiz' => $quiz_id,

										'course_id' => $course_id,

										'quiz_nonce' => $quiz_nonce,

										'responses' => array(

											$key => $data

										)

									);

									$LD_QuizPro = new LD_QuizPro();

									$checkAnswers = $LD_QuizPro->checkAnswers($data1);



									$AnswersData = json_decode($checkAnswers, true);



									$questionId = $question['id'];

									// $answerType = $question['answer_type'];

									if ($answerType != 'essay') {

										$points = $AnswersData[$key]['p'];
									}

									$possiblePoints = $AnswersData[$key]['e']['possiblePoints'];



									if (!empty($points) && $answerType != 'essay') {

										$correct = $AnswersData[$key]['c'];
									} else {

										$incorrect = $possiblePoints - $points;
									}

									$userStatistic['questions'][] =  array(

										"correct" => $correct,

										"incorrect" => $incorrect,

										"hintCount" => 0,

										"time" => 0,

										"points" => $points,

										"gPoints" => $possiblePoints,

										// "statistcAnswerData" => array(),

										"questionName" => $question['question'],

										"questionAnswerData" => unserialize($question['answer_data']),

										/* "questionAnswerData" => $questionAnswerData, */

										"statistcAnswerData" => $statistcAnswerData,

										"answerType" => $answerType,

										"pro_quiz_id" => $pro_quiz_id,

										"questionId" => $questionId,

										"question_post_id" => $question_post_id

									);
								}
							}
						}
					}
				}

				$cCorrect   = 0;

				$cIncorrect = 0;

				$cHintCount = 0;

				$cPoints    = 0;

				$cGPoints   = 0;

				$cTime      = 0;

				?>

				<tr class="categoryTr">

					<th colspan="9">

						<span><?php esc_html_e('Category', 'learndash'); ?>:</span>

						<span style="font-weight: bold;"><?php echo " No category"; //esc_html( $cat['categoryName'] ); 
															?></span>

					</th>

				</tr>

				<?php

				$index = 1;



				if (!empty($userStatistic['questions'])) {

					foreach ($userStatistic['questions'] as $q) {



						$q['questionShowMsgs'] = ! $quiz->isHideAnswerMessageBox();



						/**

						 * Filters quiz question statistics data.

						 *

						 * @param array                $question_data  An array of question statistics data.

						 * @param WpProQuiz_Model_Quiz $quiz           Quiz model object.

						 * @param array                $http_post_data An array of global http post data.

						 */

						$q = apply_filters('learndash_question_statistics_data', $q, $quiz, $_POST);  // phpcs:ignore WordPress.Security.NonceVerification.Missing

						if ((empty($q)) || (! is_array($q))) {

							continue;
						}

						if (empty(array_filter($q['statistcAnswerData']))) {



							$q['incorrect'] = 0;
						}

						$sum = $q['correct'] + $q['incorrect'];



						$cPoints    += $q['points'];

						$cGPoints   += $q['gPoints'];

						$cCorrect   += $q['correct'];

						$cIncorrect += $q['incorrect'];

						$cHintCount += $q['hintCount'];

						$cTime      += $q['time'];

				?>

						<tr>

							<th><?php echo esc_html($index++); ?></th>

							<th>

								<?php

								if (null !== $q['statistcAnswerData']) {

									/**

									 * Changed above logic which removes all shortcodes and HTML tags. This is better served as a filter.

									 * @since 2.4.0

									 */



									/**

									 * Filters quiz statistics question name.

									 *

									 * @param string $question_name  The question name content.

									 * @param array  $question_data  An array of question statistics data.

									 * @param array  $http_post_data An array of global http post data.

									 */

									$q['questionName'] = apply_filters('learndash_quiz_statistics_questionName', $q['questionName'], $q, $_POST);  // phpcs:ignore WordPress.Security.NonceVerification.Missing

									if (! empty($q['questionName'])) {

										$q['questionName'] = do_shortcode($q['questionName']);
									}

									if (! empty($q['questionName'])) {

										echo wpautop($q['questionName']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

									}

								?>

									<a href="#" class="statistic_data"><?php esc_html_e('(view)', 'learndash'); ?></a>

								<?php



								} else {

									/** This filter is documented in includes/lib/wp-pro-quiz/lib/view/WpProQuiz_View_StatisticsAjax.php */

									$q['questionName'] = apply_filters('learndash_quiz_statistics_questionName', $q['questionName'], $q, $_POST);  // phpcs:ignore WordPress.Security.NonceVerification.Missing

									if (! empty($q['questionName'])) {

										$q['questionName'] = do_shortcode($q['questionName']);
									}

									if (! empty($q['questionName'])) {

										echo wpautop($q['questionName']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

									}
								}

								?>

							</th>

							<th><?php echo esc_html($q['gPoints']); ?></th>

							<th style="color: #00c349;">

								<?php

								echo $q['correct']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

								if ($sum) {

									echo ' (' . round(100 * $q['correct'] / $sum, 2) . '%)'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

								} else {

									echo ' (' . round($sum, 2) . '%)'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

								}

								?>

							</th>

							<th style="color: #f11414;">

								<?php

								echo $q['incorrect']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

								if ($sum) {

									echo ' (' . round(100 * $q['incorrect'] / $sum, 2) . '%)'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

								} else {

									echo ' (' . round($sum, 2) . '%)'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

								}

								?>

							</th>

							<th><?php echo $q['hintCount']; ?></th> <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
																	?>

							<th><?php echo WpProQuiz_Helper_Until::convertToTimeString($q['time']); ?></th> <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
																											?>

							<th><?php

								if ('essay' == $q['answerType'] && isset($q['statistcAnswerData']['graded_id']) && null !== $q['statistcAnswerData']['graded_id']) {

									//echo '<div style="display: flex;"><input type="text" class="small-text learndash-award-points" id="manually_essay_points_'.$q['question_post_id'].'" name="manually_essay_points_'.$q['question_post_id'].'" max="10" min="0" step="1"  value="'.$q['points'].'" style="width:60px;"/>

									//<button class="manually_essay_approve" data-essay="'.$q['question_post_id'].'" class="small manually_essay_approve_single">approve</button></div>';

									$current_user = wp_get_current_user();

									$current_user_role = $current_user->roles[0];

									if ($current_user_role != "student") {

										echo '<div class="manually-essay-approve-div-' . $q['statistcAnswerData']['graded_id'] . '" style="display: none;"><input type="number" class="small-text learndash-award-points" id="manually_essay_points_' . $q['statistcAnswerData']['graded_id'] . '" name="manually_essay_points_' . $q['statistcAnswerData']['graded_id'] . '" max="' . $q['gPoints'] . '" min="0" step="1"  value="' . $q['points'] . '" style="width:60px;"/>

							        <button class="manually_essay_approve" data-essay="' . $q['statistcAnswerData']['graded_id'] . '" class="small manually_essay_approve_single">approve</button></div><div class="manually-essay-approve-pen-div">' . $q['points'] . ' <i class="bb-icon-l bb-icon-pen" data-value="' . $q['statistcAnswerData']['graded_id'] . '"></i></div>';
									} else {

										echo $q['points'];
									}
								} else {

									echo $q['points']; ?>

									<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
									?>

								<?php

								} ?>

							</th>



							<th>

								<?php

								// if ( ( isset( $q['result'] ) ) && ( ! empty( $q['result'] ) ) ) {

								if ('essay' == $q['answerType'] && isset($q['statistcAnswerData']['graded_id']) && null !== $q['statistcAnswerData']['graded_id']) {

									$graded_post = get_post($q['statistcAnswerData']['graded_id']);

									if (($graded_post) && (is_a($graded_post, 'WP_Post'))) {

										$graded_data = learndash_get_submitted_essay_data($q['pro_quiz_id'], $q['questionId'], $graded_post);

										if (isset($graded_data['status'])) {

											if ('graded' === $graded_data['status']) {

												if (isset($graded_data['points_awarded'])) {

													echo 'Graded';
												}
											} else {

												echo 'Ungraded';
											}
										}
									}
								}

								//else{

								//echo $q['result']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

								//}

								// }

								?>

							</th>

						</tr>

						<?php if (null !== $q['statistcAnswerData']) { ?>



							<tr style="display: none;">

								<th colspan="9">

									<?php

									if ($q['answerType'] != "essay") {

										// echo "Hello <pre>";die();

										if (!empty(array_filter($q['statistcAnswerData']))) {

											$View_AnswerData->showUserAnswer($q['questionAnswerData'], $q['statistcAnswerData'], $q['answerType'], $q['questionId'], $quiz);
										} else {

									?>

											<ul class="wpProQuiz_questionList">

												<p>Not completed yet.</p>

											</ul>

										<?php

										}
									} else if ($q['answerType'] == "essay") {

										if (!empty(array_filter($q['statistcAnswerData']))) {

											// echo '<p>'.$q['statistcAnswerData'].'</p>';

											// print_r($q['statistcAnswerData']);

											$View_AnswerData->showUserAnswer($q['questionAnswerData'], $q['statistcAnswerData'], $q['answerType'], $q['questionId'], $quiz);
										} else {

										?>

											<ul class="wpProQuiz_questionList">

												<p>Not completed yet.</p>

											</ul>

										<?php

										}
									}



									/**
									 * Filters whether to show quiz statistics feedback messages.
									 *
									 * @param boolean $show_messages  Whether to show feedback messages.
									 * @param array   $question_data  An array of question statistics data.
									 * @param array   $http_post_data An array of global http post data.
									 */

									$show_messages = apply_filters('learndash_quiz_statistics_show_feedback_messages', $q['questionShowMsgs'], $q, $quiz, $_POST);  // phpcs:ignore WordPress.Security.NonceVerification.Missing

									if ($show_messages) {
										$answerText = '';
										if (true == $q['correct']) {
											if (! isset($q['questionCorrectMsg'])) {
												$q['questionCorrectMsg'] = '';
											}

											/**
											 * Filters quiz statistics question correct message.
											 *
											 * @param string $correct_message Question correct message.
											 * @param array  $question_data   An array of question statistics data.
											 * @param array  $http_post       An array of global http post data.
											 */

											$q['questionCorrectMsg'] = apply_filters('learndash_quiz_statistics_questionCorrectMsg', $q['questionCorrectMsg'], $q, $_POST); // phpcs:ignore WordPress.Security.NonceVerification.Missing

											if (! empty($q['questionCorrectMsg'])) {
												$q['questionCorrectMsg'] = do_shortcode($q['questionCorrectMsg']);
											}

											if (! empty($q['questionCorrectMsg'])) {
												$answerText = wpautop($q['questionCorrectMsg']);
											}
										} elseif (true == $q['incorrect']) {

											if (! isset($q['questionIncorrectMsg'])) {
												$q['questionIncorrectMsg'] = '';
											}

											/**
											 * Filters quiz statistics question incorrect message.
											 *
											 * @param string $incorrect_message Question incorrect message.
											 * @param array  $question_data   An array of question statistics data.
											 * @param array  $http_post       An array of global http post data.
											 */

											$q['questionIncorrectMsg'] = apply_filters('learndash_quiz_statistics_questionIncorrectMsg', $q['questionIncorrectMsg'], $q, $_POST); // phpcs:ignore WordPress.Security.NonceVerification.Missing

											if (! empty($q['questionIncorrectMsg'])) {
												$q['questionIncorrectMsg'] = do_shortcode($q['questionIncorrectMsg']);
											}

											if (! empty($q['questionIncorrectMsg'])) {
												$answerText = wpautop($q['questionIncorrectMsg']);
											}
										}

										if (! empty($answerText)) {
										?>
											<div class="wpProQuiz_response" style=""><?php echo $answerText; ?></div> <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
																														?>
									<?php
										}
									}
									?>
								</th>
							</tr>
				<?php

						}
					}
				}

				$sum    = $cCorrect + $cIncorrect;
				$result = round((100 * $cPoints / $cGPoints), 2) . '%';
				?>

				<tr class="categoryTr" id="wpProQuiz_ctr_222">
					<th colspan="2">
						<span><?php esc_html_e('Sub-Total: ', 'learndash'); ?></span>
					</th>
					<th><?php echo esc_html($cGPoints); ?></th>
					<th style="color: #00c349;"><?php echo $cCorrect . ' (' . round(100 * $cCorrect / $sum, 2) . '%)'; ?></th> <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
																																?>
					<th style="color: #f11414;"><?php echo $cIncorrect . ' (' . round(100 * $cIncorrect / $sum, 2) . '%)'; ?></th> <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
																																?>
					<th><?php echo $cHintCount; ?></th> <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
														?>
					<th><?php echo WpProQuiz_Helper_Until::convertToTimeString($cTime); ?></th> <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
																								?>
					<th><?php echo $cPoints; ?></th> <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
														?>
					<th style="font-weight: bold;"><?php echo $result; ?></th> <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
																				?>
				</tr>
				<tr>
					<th colspan="9"></th>
				</tr>

				<?php
					$gPoints    += $cPoints;
					$gGPoints   += $cGPoints;
					$gCorrect   += $cCorrect;
					$gIncorrect += $cIncorrect;
					$gHintCount += $cHintCount;
					$gTime      += $cTime
				?>

			</tbody>

			<?php
			$sum    = $gCorrect + $gIncorrect;
			$result = round((100 * $gPoints / $gGPoints), 2) . '%';
			?>
			<tfoot>
				<tr id="wpProQuiz_tr_0">
					<th></th>
					<th><?php esc_html_e('Total', 'learndash'); ?></th>
					<th><?php echo $gGPoints; ?></th> <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<th style="color: #00c349;"><?php echo $gCorrect . ' (' . round(100 * $gCorrect / $sum, 2) . '%)'; ?></th> <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 																														?>
					<th style="color: #f11414;"><?php echo $gIncorrect . ' (' . round(100 * $gIncorrect / $sum, 2) . '%)'; ?></th> <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 																																?>
					<th><?php echo $gHintCount; ?></th> <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<th><?php echo WpProQuiz_Helper_Until::convertToTimeString($gTime); ?></th> <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 																						?>
					<th><?php echo $gPoints; ?></th> <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<th style="font-weight: bold;"><?php echo $result; ?></th> <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 																			?>
				</tr>
			</tfoot>
		</table>

		<div style="margin-top: 10px;">
			<div style="float: left;">
				<a class="button-secondary wpProQuiz_update" href="#"><?php esc_html_e('Refresh', 'learndash'); ?></a>
			</div>
			<div style="float: right;">
				<?php if (current_user_can('wpProQuiz_reset_statistics')) { ?>
					<a class="button-secondary" href="#" id="wpProQuiz_resetUserStatistic"><?php esc_html_e('Reset statistics', 'learndash'); ?></a>
				<?php } ?>
			</div>
			<div style="clear: both;"></div>
		</div>

		<?php
		ob_end_flush();
		die();
	} else {

		wp_send_json_error();
	}
}

add_action('wp_ajax_quiz_topic_report', 'quiz_topic_report');


function fetch_lessons_for_group() {
    $current_group_id = $_POST['group_id'];
    $quiz_id = $_POST['quiz_id'];


    $course_list = learndash_get_group_courses_list($current_group_id);
    $table = '';

    if (!empty($course_list)) {

		$table .= '<h2>Please Select Session</h2><br><p>please select any session you want to get question with </p><table>';
         foreach ($course_list as $course_id) {
            $course_name = get_the_title($course_id);
            $table .= '<thead><tr><th>' . $course_name . '</th><th >
                <button class="expand-lessons" data-course_id="' . $course_id . '">
                    <i class="fas fa-chevron-down"></i>
                </button>
            </th></tr></thead>';
            $table .= '<tbody class="lessons" data-course_id="' . $course_id . '" style="display: none;">';

            $lessons = learndash_get_course_lessons_list($course_id);
            foreach ($lessons as $lesson) {
                $lesson_id = $lesson['post']->ID;
                $lesson_name = $lesson['post']->post_title;
                $table .= '<tr>
                    <td style="display: flex;align-items: center;column-gap: 10px;">
                        <input type="checkbox" name="lessons" class="lessons" value="' . $lesson_name . '">
                        <label for="vehicle1">' . $lesson_name . '</label>
                    </td>
                </tr>';
            }

            $table .= '</tbody>';
        }

		$table .= '</table>';

		$table .= '<button 

		id="create-final-quiz-modal-next-button"

		data-group_id="' . $current_group_id . '"
	data-quiz_id="' . $quiz_id . '"
		data-security="' . $bzw_ajax_nonce . '">

		Next

	</button>';
    } else {
        $table .= '<p>No courses found for this group.</p>';
    }

    $response = array(
        'success' => true,
        'data' => $table
    );

    wp_send_json($response);
}

add_action('wp_ajax_fetch_lessons_for_group', 'fetch_lessons_for_group');

function manually_essay_approve()

{
	$essay_id = $_POST['essay'];
	$essay_points = intval($_POST['essay_grad']);
	$essay_post = get_post($essay_id);

	if ((! empty($essay_post)) && ($essay_post instanceof WP_Post) && (learndash_get_post_type_slug('essay') === $essay_post->post_type)) {

		$essay_post->post_status = 'graded';

		wp_update_post($essay_post);



		$user_id     = $essay_post->post_author;

		$quiz_id     = get_post_meta($essay_post->ID, 'quiz_id', true);

		$question_id = get_post_meta($essay_post->ID, 'question_id', true);



		$submitted_essay_data = learndash_get_submitted_essay_data($quiz_id, $question_id, $essay_post);



		if (isset($submitted_essay_data['points_awarded'])) {

			$original_points_awarded = intval($submitted_essay_data['points_awarded']);
		} else {

			$original_points_awarded = 0;
		}

		$submitted_essay_data['status'] = 'graded';
		$submitted_essay_data['points_awarded'] = intval($essay_points);
		$submitted_essay_data = apply_filters('learndash_essay_status_data', $submitted_essay_data);
		learndash_update_submitted_essay_data($quiz_id, $question_id, $essay_post, $submitted_essay_data);


		if (! is_null($submitted_essay_data['points_awarded'])) {

			if ($submitted_essay_data['points_awarded'] > $original_points_awarded) {
				$points_awarded_difference = intval($submitted_essay_data['points_awarded']) - intval($original_points_awarded);
			} else {
				$points_awarded_difference = (intval($original_points_awarded) - intval($submitted_essay_data['points_awarded'])) * -1;
			}

			$updated_scoring_data = array(
				'updated_question_score' => $submitted_essay_data['points_awarded'],
				'points_awarded_difference' => $points_awarded_difference,
				'score_difference' => $quiz_score_difference,
			);

			$updated_scoring = apply_filters('learndash_updated_essay_scoring', $updated_scoring_data);
			learndash_update_quiz_data($quiz_id, $question_id, $updated_scoring_data, $essay_post);
			do_action('learndash_essay_all_quiz_data_updated', $quiz_id, $question_id, $updated_scoring_data, $essay_post);
		}

		$response = array(
			'success' => true,
			'message' => 'Success',
			"data" => 'Success',
		);
	} else {

		$response = array(
			'success' => false,
			'message' => 'Faild',
			"data" => 'Faild',
		);
	}

	wp_send_json($response);
}

add_action('wp_ajax_manually_essay_approve', 'manually_essay_approve');

function get_courses_by_group(){

	if (isset($_POST['group_id'])) {
		$group_id = intval($_POST['group_id']);
		if (!empty($group_id)) {
			// Fetch courses based on the group ID
			$course_ids = learndash_group_enrolled_courses($group_id);
			// print_r($course_id);
			$courses = array();
			if (!empty($course_ids)) {
				foreach ($course_ids as $course_id) {		
					$course = get_post($course_id);
					if ($course) {
						$courses[] = array(
							'id' => $course_id,
							'title' => $course->post_title
						);
					}
				}
			}
			// Return the courses as JSON
			wp_send_json_success($courses);
		}
	} else {

		wp_send_json_error('No group ID provided');
	}
}

add_action('wp_ajax_get_courses_by_group', 'get_courses_by_group');

add_action('wp_ajax_nopriv_get_courses_by_group', 'get_courses_by_group');

add_action('wp_ajax_get_bp_groups_for_reports', 'get_bp_groups_handler');
add_action('wp_ajax_nopriv_get_bp_groups_for_reports', 'get_bp_groups_handler');

function get_bp_groups_handler() {
    check_ajax_referer('collections_nonce', 'nonce');
    
    $menu_type = isset($_GET['menu']) ? sanitize_text_field($_GET['menu']) : '';
    $groups = array();
    
    switch($menu_type) {
        case 'school':
            $groups = get_posts(array(
                'post_type' => 'school',
                'posts_per_page' => -1,
                'orderby' => 'title',
                'order' => 'ASC'
            ));
            break;
            
        case 'program':
        case 'cohort':
            $groups = get_posts(array(
                'post_type' => 'group',
                'posts_per_page' => -1,
                'orderby' => 'title',
                'order' => 'ASC',
                'meta_query' => array(
                    array(
                        'key' => 'group_type',
                        'value' => $menu_type,
                        'compare' => '='
                    )
                )
            ));
            break;
    }
    
    $formatted_groups = array();
    foreach($groups as $group) {
        $formatted_groups[] = array(
            'id' => $group->ID,
            'name' => $group->post_title
        );
    }
    
    wp_send_json_success(array('groups' => $formatted_groups));
}

// Add inline script to handle dropdown selection
add_action('wp_footer', 'add_dropdown_selection_script');
function add_dropdown_selection_script() {
    if(!function_exists('is_reporting') || !is_reporting()) return;
    ?>
    <script>
    jQuery(document).ready(function($) {
        // Handle circle clicks
        $('.reports-selection-container').on('click', function() {
            const type = $(this).data('type');
            const targetDropdown = $('#uitest-group-dropdown');
            
            if (!targetDropdown) console.log('targetDropdown not found');
            
            // Show loading state
            targetDropdown.html('<option value="" disabled>Loading...</option>');
            
            // Make AJAX call to fetch items
            $.ajax({
                url: collections_ajax.ajaxurl,
                type: 'GET',
                data: {
                    action: 'get_bp_groups_for_reports',
                    menu: type,
                    nonce: collections_ajax.nonce
                },
                success: function(response) {
                    if (response.success && response.data.groups) {
                        // Clear dropdown
                        targetDropdown.empty();
                        // Add default option
                        targetDropdown.append('<option value="" disabled selected>Select ' + type.charAt(0).toUpperCase() + type.slice(1) + '</option>');
                        // Add items from response
                        response.data.groups.forEach(function(item) {
                            targetDropdown.append('<option value="' + item.id + '">' + item.name + '</option>');
                        });
                        // Show the dropdown
                        targetDropdown.show();
                        // Trigger select2 update
                        targetDropdown.trigger('change');
                    } else {
                        targetDropdown.html('<option value="" disabled>No items found</option>');
                    }
                },
                error: function() {
                    targetDropdown.html('<option value="" disabled>Error loading items</option>');
                }
            });
        });
    });
    </script>
    <?php
}