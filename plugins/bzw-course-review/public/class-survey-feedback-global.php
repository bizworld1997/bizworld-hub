<?php
/**
 * This class contains add shortcode to display survey details.
 *
 * @version 2.0.0
 * @package RatingsReviewsFeedback\Public\SurveyShortcode
 */

namespace ns_bzw_ld_course_review {
	if ( ! class_exists( 'Survey_Feedback_Global' ) ) {
		/**
		 * This class is used for loading the review template for course single page and the shortcode for the same.
		 *
		 * @SuppressWarnings(PHPMD.ShortVariable)
		 * @SuppressWarnings(PHPMD.UnusedLocalVariable)
		 */
		class Survey_Feedback_Global {
			/**
			 * This property contains the singleton instance of the class.
			 *
			 * @var Class Object.
			 */
			protected static $instance = null;
			/**
			 * This method is used to add all action/filter hooks.
			 */
			public function __construct() {
				// Get an instance of a survey class
				$survey_instance = \ns_bzw_ld_course_review\Survey_Shortcode::get_instance();

				add_shortcode( 'rrf_survey_details', array( $survey_instance, 'rrf_survey_details_callback' ) );

				//add_action('wp_enqueue_scripts','bzw_public_scripts' , 99999);
				\bzw_add_hook('wp_enqueue_scripts','bzw_ld_course_review_public_scripts', $this, array('priority' => 99999));

				\bzw_add_hook(
					'ld_after_course_status_template_container',
					'course_completion_container',
					$this,
					array(
						'type'     => 'filter',
						'priority' => 99,
						'num_args' => 4,
					)
				);

				\bzw_add_hook('wp_ajax_check_feedback_and_survey_submission', 'check_feedback_and_survey_submission', $this);
			
			}

			/**
			 * This function is used to fetch the instance of this class.
			 *
			 * @return Object returns class instance.]
			 */
			public static function get_instance() {
				if ( is_null( self::$instance ) ) {
					self::$instance = new self();
				}
				return self::$instance;
			}

			public function bzw_ld_course_review_public_scripts(){
				// LearnDash.
				if ( class_exists( 'SFWD_LMS' ) ) {
					wp_enqueue_style( 'course-review-public-css', plugins_url( 'public/css/public-single-course.css', RRF_PLUGIN_FILE ), array(), filemtime( RRF_PLUGIN_PATH . 'public/css/public-single-course.css' ) );
				}
			}

			/**
			 * To show a message on course single page after user completes the course.
			 *
			 * @param string $content       [default content].
			 * @param string $course_status [course status].
			 * @param int    $course_id     [course id].
			 * @param int    $user_id       [user id].
			 *
			 * @return string $content       [modified content]
			 */
			public function show_course_completion_message( $content, $course_status, $course_id, $user_id ) {
				global $wpdb;
				$course_status = $course_status;
				$survey_id     = get_post_meta( $course_id, 'assigned_survey', true );
				$course_name = get_the_title($course_id); // Get the course name using the course ID
				
				// Student message
				if (is_student() ){
					$course_completion_message = sprintf(
						__('<h2 class="completion-message-title">Congratulations! <br> You have successfully completed the course, %s.</h2>						
						<span class="completion-message-text">Celebrate your course completion by sharing your feedback and rate the course. </span>' 
						, 'bzw_ld_course_review'), $course_name);
				}

				// Teacher message
				if (is_teacher() || is_bzw_admin()){
					$course_completion_message = sprintf(
						__('<h2 class="completion-message-title">Well done! <br> You have successfully guided your students through the course, %s.</h2>				
						<span class="completion-message-text">Please take a moment to share your valuable feedback</span>
						<span class="completion-message-text">and rate your teaching experience in this course.</span>'
						, 'bzw_ld_course_review'), $course_name);
				}

				// Check if the user has already submitted feedback and a survey
				$hasSubmittedFeedback = $this->check_feedback_submission($user_id, $course_id);
				$hasSubmittedSurvey = $this->check_survey_submission($user_id, $course_id);
		
				// either feedback or survey is not submitted
				if (!$hasSubmittedFeedback || !$hasSubmittedSurvey) {
					// Indicate that both feedback and survey are submitted
					$content .= $course_completion_message;
				} 
				
				return $content;
			}

			/**
			 * Check if a user has submitted both feedback and a survey for a course.
			 */
			public function check_feedback_and_survey_submission() {
				if (is_user_logged_in()) {
					$user_id = get_current_user_id();
					$course_id = $_POST['course_id'];
			
					// Check if the user has already submitted feedback and a survey
					$hasSubmittedFeedback = $this->check_feedback_submission($user_id, $course_id);
					$hasSubmittedSurvey = $this->check_survey_submission($user_id, $course_id);
			
					if ($hasSubmittedFeedback && $hasSubmittedSurvey) {
						// Indicate that both feedback and survey are submitted
						echo json_encode(['submitted_both' => true]);
					} else {
						echo json_encode(['submitted_both' => false]);
					}
			
				}
				wp_die();
			}
			
			/**
			 * Check if a user has submitted feedback for a course.
			 *
			 * @param int $user_id   User ID.
			 * @param int $course_id Course ID.
			 * @return bool True if feedback is submitted, false otherwise.
			 */
			public function check_feedback_submission($user_id, $course_id) {
				if(  rrf_is_user_submitted_feedback_form($user_id, $course_id) ){
					return true;
				}

				return false;
			}
			
			/**
			 * Check if a user has submitted a survey for a course.
			 *
			 * @param int $user_id   User ID.
			 * @param int $course_id Course ID.
			 * @return bool True if the survey is submitted, false otherwise.
			 */
			public function check_survey_submission($user_id, $course_id) {
				// Implement your logic to check if the survey is submitted
				// Return true if submitted, false otherwise

				global $wpdb;
				$survey_id     = get_post_meta( $course_id, 'assigned_survey', true );

				$user_survey_details = $wpdb->get_results(
					$wpdb->prepare(
						"
							SELECT *
							FROM {$wpdb->prefix}rrf_survey
							WHERE post_id = %d
							AND user_id = %d
							AND survey_id = %d
						",
						$course_id,
						$user_id,
						$survey_id
					)
				);

				// user has submitted the survey
				if ( null !== get_post( $survey_id ) && 'publish' == get_post_status( $survey_id ) && count( $user_survey_details ) !== 0 ) {
					return true;
				}

				return false;
				
			}

			/**
			 * To show the survey button on course single page after user completes the course.
			 *
			 * @param string $content       [default content].
			 * @param string $course_status [course status].
			 * @param int    $course_id     [course id].
			 * @param int    $user_id       [user id].
			 *
			 * @return string $content       [modified content]
			 */
			public function course_completion_container( $content, $course_status, $course_id, $user_id ) {

				global $wpdb;
				$course_status = $course_status;
				$survey_id     = get_post_meta( $course_id, 'assigned_survey', true );
				$is_onboarding = false;

				if (class_exists('\ns_bzw_ld_course_review\Feedback_Handler')
					&& class_exists('\ns_bzw_ld_course_review\Survey_Shortcode')) {
			
					$feedback_instance = \ns_bzw_ld_course_review\Feedback_Handler::get_instance();
					$survey_instance = \ns_bzw_ld_course_review\Survey_Shortcode::get_instance();
		
					// Initialize a variable to check if conditions are met
					$show_div = false;

					$user_survey_details = $wpdb->get_results(
						$wpdb->prepare(
							"
								SELECT *
								FROM {$wpdb->prefix}rrf_survey
								WHERE post_id = %d
								AND user_id = %d
								AND survey_id = %d
							",
							$course_id,
							$user_id,
							$survey_id
						)
					);
			
					if ((null !== get_post($survey_id) && 'publish' == get_post_status($survey_id) && count($user_survey_details) === 0) || 
						(!rrf_is_feedback_form_enabled($course_id) || ! rrf_is_user_submitted_feedback_form($user_id, $course_id))) {
					
						// If feedback or survey are not yet submitted  , set the variable to true
						$show_div = true;
					}

					$feedback_survey_submitted = false;

					if ((null !== get_post($survey_id) && 'publish' == get_post_status($survey_id) && count($user_survey_details) !== 0) && 
						(rrf_is_feedback_form_enabled($course_id) ||  rrf_is_user_submitted_feedback_form($user_id, $course_id))) {
					
						// If feedback and survey both are submitted , set the variable to true
						$feedback_survey_submitted = true;
					}

					// exclude all onboarding courses from review
					$onboarding_course_slugs = array('onboarding', 'integration');

					foreach($onboarding_course_slugs as $onboarding_course_slug) :

						$onboarding_course = get_page_by_path($onboarding_course_slug, OBJECT, 'sfwd-courses');

						if ($onboarding_course) {
							$onboarding_course_id = $onboarding_course->ID;
							if( $onboarding_course_id == $course_id ) $is_onboarding = true;		
						}

					endforeach;

					wp_enqueue_script( 'popup-feedback-form-js', plugins_url( 'public/js/popup-feedback-form.js', RRF_PLUGIN_FILE ), array( 'jquery', 'jquery-modal-js' ), filemtime( RRF_PLUGIN_PATH . 'public/js/popup-feedback-form.js' ), true );
					wp_enqueue_script( 'survey-pop-up-js', plugins_url( 'public/js/survey-pop-up.js', RRF_PLUGIN_FILE ), array( 'jquery' ), bzw_LD_COURSE_VERSION, true );

					echo '<input id="course-id" type="hidden" value="' . $course_id . '">';


					if ( learndash_course_completed( $user_id, $course_id ) && !$is_onboarding && function_exists('is_director') && ! is_director()) {
														
						if ($show_div) {
							// Start output buffering
							ob_start();
				
							echo '<div class="bzw-course-review">';
				
							echo '<div class="bzw-course-completion-message">';
							// Display the course completion message
							echo $this->show_course_completion_message( $content, $course_status, $course_id, $user_id );
				
							echo '</div>';
							
							echo '<div class="bzw-course-review-buttons-wrapper">';
							// Call the show_feedback_button method
							$feedback_instance->show_feedback_button( $content, $course_status, $course_id, $user_id );
				
							// Call the show_attempt_survey_button method
							$survey_instance->show_attempt_survey_button( $content, $course_status, $course_id, $user_id );
				
							echo '</div>';
				
							echo '</div>';
				
							// Get current buffer contents and delete current output buffer					
							$content = ob_get_clean();

						}
					}
										
				}
			
				return $content;
			}
			
		}
	}

	Survey_Feedback_Global::get_instance();
}
