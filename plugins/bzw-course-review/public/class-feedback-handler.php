<?php
/**
 * This file includes the star rating display logic in the frontend.
 *
 * @version 2.0.0
 * @package RatingsReviewsFeedback\Public\Feedback
 */

namespace ns_bzw_ld_course_review {
	if ( ! class_exists( 'Feedback_Handler' ) ) {
		/**
		 * This class is used for handling the entire logic for feedback.
		 */
		class Feedback_Handler {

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

				add_action( 'init', array( $this, 'initialize_default_modal_configuration' ), 0 );		
				// for saving feedback form and creating a post for the same.
				add_action( 'wp_ajax_bzw_course_feedback_submission', array( $this, 'rrf_course_feedback_submission' ) );
				// for sending email to author after feedback.
				add_action( 'bzw_feedback_form_submitted_successfully', array( $this, 'rrf_send_feedback_email_to_author' ), 10, 3 );
				// changing from name and from email id.
				add_action( 'phpmailer_init', array( $this, 'rrf_wp_smtp' ), 999, 1 );
				// changing from email address of the feedback email notification.
				add_filter( 'wp_mail_from', array( $this, 'change_from_email_id' ), 10, 1 );
				// changing from name of the feedback email notification.
				add_filter( 'wp_mail_from_name', array( $this, 'change_from_name' ), 10, 1 );
		
			}

			/**
			 * This function is used to fetch the instance of this class.
			 *
			 * @return Object returns class instance.
			 */
			public static function get_instance() {
				if ( is_null( self::$instance ) ) {
					self::$instance = new self();
				}
				return self::$instance;
			}

			/**
			 * This method is used to initialize the default configurations used for the modal windows.
			 */
			public function initialize_default_modal_configuration() {
				global $rrf_modal_settings;
				$rrf_modal_settings = array(
					'closeExisting' => false, // Don't set it to true as we will not be able to stack multiple modal instances otherwise.
					'escapeClose'   => false,      // Allows the user to close the modal by pressing `ESC`.
					'clickClose'    => false,       // Allows the user to close the modal by clicking the overlay.
					'closeText'     => 'Close',     // Text content for the close <a> tag.
					'closeClass'    => 'rrf-close-all',         // Add additional class(es) to the close <a> tag. Note: do not remove this class otherwise JS data flushing on modal close as well as multiple modal closing will not work.
					'showClose'     => true,        // Shows a (X) icon/link in the top-right corner.
					'modalClass'    => 'modal',    // CSS class added to the element being displayed in the modal.
					'blockerClass'  => 'blocker',  // CSS class added to the overlay (blocker).

				// HTML appended to the default spinner during AJAX requests.
					'spinnerHtml'   => '<div class="rect1"></div><div class="rect2"></div><div class="rect3"></div><div class="rect4"></div>',

					'showSpinner'   => true,      // Enable/disable the default spinner during AJAX requests.
					'fadeDuration'  => 1,     // Number of milliseconds the fade transition takes (null means no transition).
					'fadeDelay'     => 1.0,          // Point during the overlay's fade-in that the modal begins to fade in (.5 = 50%, 1.5 = 150%, etc.).
				);
				$rrf_modal_settings = apply_filters( 'rrf_default_modal_settings', $rrf_modal_settings );
			}

			/**
			 * To show the feedback button on course single page after user completes the course.
			 *
			 * @param string $content       [default content].
			 * @param string $course_status [course status].
			 * @param int    $course_id     [course id].
			 * @param int    $user_id       [user id].
			 *
			 * @return string $content       [modified content]
			 */
			public function show_feedback_button( $content, $course_status, $course_id, $user_id ) {
				global $rrf_modal_settings;
				$course_status = $course_status;		
				if ( function_exists('is_director') && ! is_director()) {			
					if ( ! rrf_is_feedback_form_enabled( $course_id ) ) {
						return $content;
					}
					if ( rrf_is_user_submitted_feedback_form( $user_id, $course_id ) ) {
						return $content;
					}
					/* $btn_text = get_option( 'bzw_course_feedback_btn_txt', __( 'Provide your feedback', 'bzw_ld_course_review' ) );
					if ( empty( $btn_text ) ) { */
						$btn_text = __( 'Provide your feedback', 'bzw_ld_course_review' );
					/* } */
					//$btn_text   = apply_filters( 'bzw_crr_feedback_button_text', $btn_text, $course_id );
					$path       = apply_filters( 'bzw_crr_feedback_template', self::get_template( 'popup-feedback-form.php' ), $course_id );
					$maxlength  = get_option( 'bzw_crr_feedback_limit', 0 );
					$ajax_nonce = wp_create_nonce( 'bzw-nonce-course-feedback' );
					if ( empty( $maxlength ) ) {
						$maxlength = 400;
					}
					rrf_load_jquery_modal_lib( true );
					if ( ! is_rtl() ) {
						wp_enqueue_style( 'popup-feedback-form-css', plugins_url( 'public/css/popup-feedback-form.css', RRF_PLUGIN_FILE ), array(), filemtime( RRF_PLUGIN_PATH . 'public/css/popup-feedback-form.css' ) );
					} else {
						wp_enqueue_style( 'popup-feedback-form-css', plugins_url( 'public/css/rtl/popup-feedback-form.css', RRF_PLUGIN_FILE ), array(), filemtime( RRF_PLUGIN_PATH . 'public/css/rtl/popup-feedback-form.css' ) );
					}
					wp_enqueue_script( 'popup-feedback-form-js', plugins_url( 'public/js/popup-feedback-form.js', RRF_PLUGIN_FILE ), array( 'jquery', 'jquery-modal-js' ), filemtime( RRF_PLUGIN_PATH . 'public/js/popup-feedback-form.js' ), true );
					wp_localize_script(
						'popup-feedback-form-js',
						'feedback_ajax_data',
						array(
							'url'                => admin_url( 'admin-ajax.php' ),
							'action'             => 'bzw_course_feedback_submission',
							'loader_url'         => plugins_url( 'public/images/loader.gif', RRF_PLUGIN_FILE ),
							'nonce'              => $ajax_nonce,
							'course_id'          => $course_id,
							'wait_message'       => __( 'Please wait', 'bzw_ld_course_review' ),
							'ajax_time'          => __( 'Failed from timeout', 'bzw_ld_course_review' ),
							'maxlength'          => $maxlength,
							'error_msg'          => __( 'Should not exceed ', 'bzw_ld_course_review' ) . $maxlength . __( ' characters.', 'bzw_ld_course_review' ),
							'rrf_modal_settings' => $rrf_modal_settings,
						)
					);
					include_once $path;
				}
				return $content;
			}

			/**
			 * This method is used to search for the template name passed to it.
			 *
			 * @param  string $template_name Name of the template.
			 * @return string/WP_Error returns the template path or WP_Error if the template isn't found.
			 */
			public static function get_template( $template_name ) {
				$lookup_paths = apply_filters(
					'rrf_get_template',
					array(
						get_stylesheet_directory() . '/bzw-course-review/',
						get_template_directory() . '/bzw-course-review/',
						RRF_PLUGIN_PATH . 'public/templates/',
					)
				);
				foreach ( $lookup_paths as $path ) {
					if ( file_exists( $path . $template_name ) ) {
						return $path . $template_name;
					}
				}
				/* translators: %s : Name of the template file. */
				return new \WP_Error( 'file_not_found', sprintf( __( "Template file %s doesn't exist in any of the given locations.", 'bzw_ld_course_review' ), $template_name ) );
			}

			/**
			 * Ajax callback to create feedback post.
			 */
			public function rrf_course_feedback_submission() {
				$result            = array();
				$result['success'] = false;
				$result['status']  = 'security_issue';
				$result['message'] = '';
				$message           = "<div class='bzw_feedback_msg'>
                    <span class='%s'>
                    %s
                    </span>
                    </div>";
				$security          = filter_input( INPUT_POST, 'security', FILTER_SANITIZE_STRING );
				// security checking.
				if ( ! isset( $security ) || ! wp_verify_nonce( $security, 'bzw-nonce-course-feedback' ) ) {
					$result['status']  = 'security_issue';
					$result['message'] = sprintf( $message, 'bzw-failure', __( 'Something went wrong!', 'bzw_ld_course_review' ) );
					echo json_encode( $result );
					die();
				}
				$user_id   = get_current_user_id();
				$course_id = rrf_check_if_post_set( $_POST, 'course_id' );
				$feedback  = sanitize_text_field( rrf_check_if_post_set( $_POST, 'user_feedback' ) );
				if ( empty( $course_id ) ) {
					$result['status']  = 'empty_course_id';
					$result['success'] = false;
					$result['message'] = sprintf( $message, 'bzw-failure', __( 'Something went wrong!', 'bzw_ld_course_review' ) );
					echo json_encode( $result );
					die();
				} elseif ( empty( $feedback ) ) {
					$result['status']  = 'empty_feedback';
					$result['success'] = false;
					$result['message'] = sprintf( $message, 'bzw-failure', __( 'Please provide feedback', 'bzw_ld_course_review' ) );
					echo json_encode( $result );
					die();
				}

				$is_allowed = rrf_is_user_submitted_feedback_form( $user_id, $course_id );
				if ( $is_allowed ) {
					$result['status']  = 'already_submitted';
					$result['success'] = false;
					$result['message'] = sprintf( $message, 'bzw-failure', __( 'Sorry! You have already submitted the feedback form for this course.', 'bzw_ld_course_review' ) );
					echo json_encode( $result );
					die();
				}
				$user_info      = get_userdata( $user_id );
				$first_name = $user_info->first_name;
				$last_name = $user_info->last_name;
				$full_name = $first_name . ' ' . $last_name;
				$email = $user_info->user_email;
				$feedback_title = 'By ' . $full_name;
				$feedback_title = sprintf( __( 'By %s', 'bzw_ld_course_review' ), $full_name );

				
				$args           = array(
					'post_author'  => $user_id,
					'post_content' => $feedback,
					'post_status'  => 'publish',
					'post_title'   => $feedback_title,
					'post_type'    => 'bzw_course_feedback',
				);
				$feedback_id    = wp_insert_post( $args, true );
				// Giving feedback for the first time.
				if ( ! is_wp_error( $feedback_id ) ) {
					update_post_meta( $feedback_id, 'bzw_course_feedback_feedback_on_course', $course_id );

					if ( ! empty( $_FILES['files'] ) ) {
						if ( ! function_exists( 'wp_handle_upload' ) ) {
							require_once ABSPATH . 'wp-admin/includes/image.php';
							require_once ABSPATH . 'wp-admin/includes/file.php';
							require_once ABSPATH . 'wp-admin/includes/media.php';
						}
						$files = $_FILES['files'];//phpcs:ignore
						foreach ( $files['name'] as $key => $value ) {
							if ( $files['name'][ $key ] ) {
								$file   = array(
									'name'     => $files['name'][ $key ],
									'type'     => $files['type'][ $key ],
									'tmp_name' => $files['tmp_name'][ $key ],
									'error'    => $files['error'][ $key ],
									'size'     => $files['size'][ $key ],
								);
								$_FILES = array( 'files' => $file );
								foreach ( $_FILES as $file => $array ) {
									if ( UPLOAD_ERR_OK !== $_FILES[ $file ]['error'] ) {//phpcs:ignore
										$result['success'] = false;
										$result['status']  = 'upload_failed';
										$result['message'] = sprintf( $message, 'bzw-failure', __( 'Upload Failed. Please try again later.', 'bzw_ld_course_review' ) );
										wp_delete_post( $feedback_id, true );
										echo json_encode( $result );
										die();
									}
									$allowed_image_types = array( 'image/jpeg', 'image/png' );
									if ( ! in_array( $_FILES['files']['type'], $allowed_image_types, true ) ) {//phpcs:ignore
										$result['success'] = false;
										$result['status']  = 'invalid_filetype';
										$result['message'] = sprintf( $message, 'bzw-failure', __( 'Invalid File type. Please upload jpeg/png images only.', 'bzw_ld_course_review' ) );
										wp_delete_post( $feedback_id, true );
										echo json_encode( $result );
										die();
									}
									$movefile = media_handle_upload( 'files', $feedback_id );
									if ( is_wp_error( $movefile ) ) {
										$result['success'] = false;
										$result['status']  = 'upload_failed';
										$result['message'] = sprintf( $message, 'bzw-failure', $movefile->get_error_message() );
										wp_delete_post( $feedback_id, true );
										echo json_encode( $result );
										die();
									}
								}
							}
						}
					}
					$result['status']  = 'submitted_successfully';
					$result['success'] = true;
					$result['message'] = sprintf( $message, 'bzw-success', __( 'Thank you for your feedback!', 'bzw_ld_course_review' ) );
					do_action( 'bzw_feedback_form_submitted_successfully', $user_id, $course_id, $feedback_id );
					echo json_encode( $result );
					die();
				}
				$result['success'] = false;
				$result['message'] = sprintf( $message, 'bzw-failure', __( 'Something went wrong!', 'bzw_ld_course_review' ) );
				echo json_encode( $result );
				die();
			}

			/**
			 * Sending mail to author on feedback submission.
			 *
			 * @param int $user_id     [user id].
			 * @param int $course_id   [course id].
			 * @param int $feedback_id [feedback id].
			 */
			public function rrf_send_feedback_email_to_author( $user_id, $course_id, $feedback_id ) {
				$is_email_enabled = get_option( 'bzw_send_email_after_feedback', 1 );
				if ( empty( $is_email_enabled ) ) {
					return;
				}
				// Course details.
				$course = get_post( $course_id );
				if ( ! $course ) {
					return;
				}
				$course_permalink = get_post_permalink( $course );
				$course_link      = '<a href="' . $course_permalink . '">' . $course->post_title . '</a>';
				// Author and User details.
				$author_id  = $course->post_author;
				$author_obj = get_userdata( $author_id );
				$user_info  = get_userdata( $user_id );

				// Feedback details.
				$feedback = get_post( $feedback_id );
				if ( ! $feedback ) {
					return;
				}
				$feedback_permalink = get_edit_post_link( $feedback_id );
				$post_type_object   = get_post_type_object( $feedback->post_type );
				if ( ! $post_type_object ) {
					return;
				}
				if ( $post_type_object->_edit_link ) {
					$feedback_permalink = admin_url( sprintf( $post_type_object->_edit_link . '&action=edit', $feedback_id ) );
				}
				//$feedback_link = '';
				//if ( user_can( $author_obj->ID, 'edit_others_bzw_course_feedbacks' ) ) {
					$feedback_link = '<a href="' . $feedback_permalink . '">' . __( 'feedback', 'bzw_ld_course_review' ) . '</a>';
				//}

				/* ***************** */

				$roles = $user_info->roles;

				// Remove the role "bbp_participant" if it exists
				$roles = array_diff($roles, ['bbp_participant']);
	
				$displayed_role = '';
				if (in_array('bzw-student', $roles) || in_array('student', $roles)) {
					$displayed_role = __( 'Student', 'bzw_ld_course_review' ) ;
				} elseif (in_array('teacher', $roles)) {
					$displayed_role = __( 'Teacher', 'bzw_ld_course_review' ) ;
				} else {
					// Display the first role if none of the above conditions match
					$displayed_role = reset($roles);
				}
			
				$first_name = $user_info->first_name;
				$last_name = $user_info->last_name;
				$full_name = $first_name . ' ' . $last_name;
				$email = $user_info->user_email;

				$username = $user_info->user_login;

				$ecole = get_school_details($user_id)[0]['school_name'];
				$classe = get_school_details($user_id)[0]['classe_name'];
				$year = get_school_details($user_id)[0]['school_year'];

				$role = $displayed_role;

				$classes = array();
				$classes_count = count(get_school_details($user_id));

				if($classes_count > 0) {
					for ($i=0; $i < $classes_count ; $i++) { 
						$classes[] = get_school_details($user_id)[$i]['classe_name'];
					}
				}

				$classe = '';
				if(count($classes) > 1) {
					$classe = implode(' - ', $classes);
				} else if(count($classes) == 1) {
					$classe = $classes[0];
				}

				ob_start();
		
				require_once self::get_template( 'feedback-email-template.php' ); 
				
				// Provide the correct path to your email template file
				$email_template = ob_get_clean();

				// Prepare the email subject and body
				$email_subject = __('Feedback on course', 'bzw_ld_course_review') . ' ' . $course_title;
				$email_body = $email_template;

				// Define email headers
				$headers = array(
					"From: {$user_info->display_name} <{$user_info->user_email}>",
					"Reply-To: {$user_info->display_name} <{$user_info->user_email}>",
					'Content-Type: text/html; charset=UTF-8',
				);

				// Define the recipient(s)
				// if custom email is provided use it otherwise send to the course author

				$feedback_email = get_option( 'bzw_feedback_email');
				//$email_to = array($author_obj->user_email);

				$email_to = ! empty($feedback_email) ? $feedback_email : array($author_obj->user_email);

				// Apply filters, if needed
				$email_to = apply_filters('bzw_recipient_of_feedback_notification', $email_to, $user_id, $course, $feedback);

				// Send the email
				wp_mail($email_to, $email_subject, $email_body, $headers);

			}
			/**
			 * Changing from name on feedback submission email.
			 *
			 * @param string $from_name [from name].
			 *
			 * @return string $from_name [from name]
			 */
			public function change_from_name( $from_name ) {
				$security = filter_input( INPUT_POST, 'security', FILTER_SANITIZE_STRING );
				if ( empty( $security ) || ! wp_verify_nonce( $security, 'bzw-nonce-course-feedback' ) ) {
					return $from_name;
				}
				$current_user = wp_get_current_user();
				if ( $current_user ) {
					$from_name = $current_user->display_name;
				}

				return $from_name;
			}
			/**
			 * Changing from email on feedback submission email.
			 *
			 * @param string $from_email [from email].
			 *
			 * @return string $from_email [from email]
			 */
			public function change_from_email_id( $from_email ) {
				$security = filter_input( INPUT_POST, 'security', FILTER_SANITIZE_STRING );
				if ( empty( $security ) || ! wp_verify_nonce( $security, 'bzw-nonce-course-feedback' ) ) {
					return $from_email;
				}

				$current_user = wp_get_current_user();
				if ( $current_user ) {
					$from_email = $current_user->user_email;
				}

				return $from_email;
			}
			/**
			 * Setting reply-to for feedback email.
			 *
			 * @param object $phpmailer email configuaration.
			 *
			 * @since  3.0.0
			 */
			public function rrf_wp_smtp( $phpmailer ) {
				$security = filter_input( INPUT_POST, 'security', FILTER_SANITIZE_STRING );
				if ( empty( $security ) || ! wp_verify_nonce( $security, 'bzw-nonce-course-feedback' ) ) {
					return;
				}
				$current_user = wp_get_current_user();
				if ( $current_user ) {
                    // phpcs:disable
                    global $wsOptions;
                    if (! is_email($wsOptions['from']) || empty($wsOptions['host']) || ! isset($wsOptions)) {
                        return;
                    }
                    $phpmailer->Mailer = 'smtp';
                    $phpmailer->From = esc_html($current_user->user_email);
                    $wsOptions['from'] = esc_html($current_user->user_email);
                    $phpmailer->FromName = esc_html($current_user->display_name);
                    $phpmailer->Sender = esc_html($current_user->user_email); // Return-Path
                    $phpmailer->AddReplyTo($phpmailer->From, $phpmailer->FromName); // Reply-To
                    $phpmailer->Host = $wsOptions['host'];
                    $phpmailer->SMTPSecure = $wsOptions['smtpsecure'];
                    $phpmailer->Port = $wsOptions['port'];
                    $phpmailer->SMTPAuth = ($wsOptions['smtpauth'] == 'yes') ? true : false;
                    if ($phpmailer->SMTPAuth) {
                        $phpmailer->Username = $wsOptions['username'];
                        $phpmailer->Password = $wsOptions['password'];
                    }
                    // phpcs:enable
				}
			}
		}
	}
	Feedback_Handler::get_instance();
}
