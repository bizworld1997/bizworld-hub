<?php

/**
 * LearnDash Quiz Audios (sfwd-audios) Posts Listing.
 *
 * @since 3.2.3
 * @package LearnDash\audio\Listing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once LEARNDASH_LMS_PLUGIN_DIR . 'includes/admin/class-learndash-admin-posts-listing.php';
if ( ( ! class_exists( 'ldaqz_Admin_Audios_Listing' ) ) ) {

	/**
	 * Class LearnDash Quiz Audios (sfwd-audios) Posts Listing.
	 *
	 * @since 3.2.3
	 * @uses ldaqz_Admin_Posts_Listing
	 */
	class ldaqz_Admin_Audios_Listing extends Learndash_Admin_Posts_Listing {
		const VIEW_AJAX_ACTION = 'ldaqz_audio_load_modal_content';

		/**
		 * Public constructor for class
		 *
		 * @since 3.2.3
		 */
		public function __construct() {
			$this->post_type = !empty(learndash_get_post_type_slug( 'audio' )) ? learndash_get_post_type_slug( 'audio' ) : 'sfwd-audios';
			parent::__construct();
		}

		/**
		 * Called via the WordPress init action hook.
		 *
		 * @since 3.2.3
		 */
		public function listing_init() {
			if ( $this->listing_init_done ) {
				return;
			}

			$this->selectors = array(
				'quiz_id'     => array(
					'type'                     => 'post_type',
					'post_type'                => learndash_get_post_type_slug( 'quiz' ),
					'show_all_value'           => '',
					'show_all_label'           => sprintf(
						// translators: placeholder: Quizzes.
						esc_html_x( 'All %s', 'placeholder: Audios', 'learndash-advanced-quizzes' ),
						LearnDash_Custom_Label::get_label( 'audios' )
					),
					'listing_query_function'   => array( $this, 'filter_by_audio_quiz' ),
					'selector_filter_function' => array( $this, 'selector_filter_for_audio_quiz' ),
					'selector_value_function'  => array( $this, 'selector_value_integer' ),
					'selector_filters'         => array( 'course_id', 'lesson_id', 'topic_id' ),
				)
			);

			$this->columns = array(
				'title'           => array(
					'label' => sprintf(
						// translators: placeholder: Audio Question Title.
						esc_html_x( 'Audio %s Title', 'placeholder: Audio Question Title', 'learndash-advanced-quizzes' ),
						learndash_get_custom_label( 'question' )
					),
				),
				'author'          => array(
					'label' => esc_html__( 'Submitted By', 'learndash-advanced-quizzes' ),
				),
				'approval_status' => array(
					'label'   => esc_html__( 'Status / Points', 'learndash-advanced-quizzes' ),
					'after'   => 'author',
					'display' => array( $this, 'show_column_approval_status' ),
				),
				'quiz'            => array(
					'label'   => sprintf(
						// translators: Assigned Quiz Label.
						esc_html_x( 'Assigned %s', 'Assigned Quiz Label', 'learndash-advanced-quizzes' ),
						LearnDash_Custom_Label::get_label( 'quiz' )
					),
					'after'   => 'approval_status',
					'display' => array( $this, 'show_column_audio_quiz' ),
				),
				'question'        => array(
					'label'   => sprintf(
						// translators: Assigned Question Label.
						esc_html_x( 'Assigned %s', 'Assigned Question Label', 'learndash-advanced-quizzes' ),
						LearnDash_Custom_Label::get_label( 'question' )
					),
					'after'   => 'quiz',
					'display' => array( $this, 'show_column_audio_question' ),
				),
				'course'          => array(
					'label'    => sprintf(
						// translators: Assigned Course Label.
						esc_html_x( 'Assigned %s', 'Assigned Course Label', 'learndash-advanced-quizzes' ),
						LearnDash_Custom_Label::get_label( 'course' )
					),
					'after'    => 'question',
					'display'  => array( $this, 'show_column_audio_course' ),
					'required' => false,
				),
				'lesson_topic'    => array(
					'label'   => sprintf(
						// translators: Placeholders: Lesson, Topic.
						esc_html_x( 'Assigned %1$s / %2$s', 'Placeholders: Lesson, Topic', 'learndash-advanced-quizzes' ),
						LearnDash_Custom_Label::get_label( 'lesson' ),
						LearnDash_Custom_Label::get_label( 'topic' )
					),
					'after'   => 'course',
					'display' => array( $this, 'show_column_step_lesson_or_topic' ),
				),
			);

			parent::listing_init();

			$this->listing_init_done = true;

			add_filter( 'learndash_listing_selector_user_selector_query_args', array( $this, 'learndash_listing_selector_user_query_args_audios' ), 30, 3 );
		}

		/**
		 * Call via the WordPress load sequence for admin pages.
		 *
		 * @since 3.2.3
		 */
		public function on_load_listing() {
			if ( $this->post_type_check() ) {

				parent::on_load_listing();

				add_action( 'admin_footer', array( $this, 'audio_bulk_actions' ), 30 );
				add_filter( 'learndash_admin_settings_data', array( $this, 'add_learndash_admin_settings_data' ) );
				add_filter( 'post_row_actions', array( $this, 'add_inline_actions' ), 30, 2 );
				add_filter( 'learndash_listing_table_query_vars_filter', array( $this, 'listing_table_query_vars_filter_audios' ), 30, 3 );
				add_filter( 'default_hidden_columns', array( $this, 'hide_not_needed_columns_by_default' ) );
				add_action( 'admin_footer', array( $this, 'add_view_modal' ) );

				$this->audio_bulk_actions_approve();
			}
		}

		/**
		 * Listing table query vars
		 *
		 * @since 3.2.3
		 *
		 * @param array  $q_vars    Array of query vars.
		 * @param string $post_type Post Type being displayed.
		 * @param array  $query     Main Query.
		 */
		public function listing_table_query_vars_filter_audios( $q_vars, $post_type, $query ) {
			if ( $post_type === $this->post_type ) {

				// If we are viewing the "All" items then exclude the "draft" items.
				if ( ( ! isset( $_GET['post_status'] ) ) && ( ! isset( $_GET['author'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
					$q_vars['post_status'] = array( 'graded', 'not_graded' );
				}

				$author_selector = $this->get_selector( 'author' );
				$group_selector  = $this->get_selector( 'group_id' );
				if ( ( isset( $author_selector['selected'] ) ) && ( ! empty( $author_selector['selected'] ) ) ) {
					if ( learndash_is_admin_user() ) {
						$q_vars['author__in'] = array( $author_selector['selected'] );
					} elseif ( ( learndash_is_group_leader_user( get_current_user_id() ) ) && ( 'advanced' !== learndash_get_group_leader_manage_users() ) ) {
						if ( learndash_is_group_leader_of_user( get_current_user_id(), $author_selector['selected'] ) ) {
							$q_vars['author__in'] = array( $author_selector['selected'] );
						} else {
							$q_vars['author__in'] = array( 0 );
						}
					} else {
						$q_vars['author__in'] = array( get_current_user_id() );
					}
				} elseif ( ( isset( $group_selector['selected'] ) ) && ( ! empty( $group_selector['selected'] ) ) ) {
					$user_ids = learndash_get_groups_user_ids( absint( $group_selector['selected'] ) );
					if ( ! empty( $user_ids ) ) {
						if ( ! empty( $q_vars['author__in'] ) ) {
							$user_ids_intersect = array_intersect( $q_vars['author__in'], $user_ids );
							if ( ! empty( $user_ids_intersect ) ) {
								$q_vars['author__in'] = $user_ids_intersect;
							} else {
								$q_vars['author__in'] = array( 0 );
							}
						} else {
							$q_vars['author__in'] = $user_ids;
						}
					} else {
						$q_vars['author__in'] = array( 0 );
					}
				} else {
					if ( ! learndash_is_admin_user() ) {
						if ( ( learndash_is_group_leader_user( get_current_user_id() ) ) && ( 'advanced' !== learndash_get_group_leader_manage_users() ) ) {
							$gl_user_ids = learndash_get_groups_administrators_users( get_current_user_id() );
							if ( ! empty( $gl_user_ids ) ) {
								$q_vars['author__in'] = $gl_user_ids;
							} else {
								$q_vars['author__in'] = array( 0 );
							}
						} else {
							$q_vars['author__in'] = get_current_user_id();
						}
					}
				}
			}

			return $q_vars;
		}

		/**
		 * Listing user selector filter
		 *
		 * @since 3.2.3
		 *
		 * @param array  $q_vars    Array of query vars.
		 * @param string $post_type Post Type being displayed.
		 */
		public function learndash_listing_selector_user_query_args_audios( $q_vars, $post_type ) {
			if ( $post_type === $this->post_type ) {
				$group_selector = $this->get_selector( 'group_id' );
				if ( ( isset( $group_selector['selected'] ) ) && ( ! empty( $group_selector['selected'] ) ) ) {
					$user_ids = learndash_get_groups_user_ids( absint( $group_selector['selected'] ) );
					if ( ! empty( $user_ids ) ) {
						if ( ! empty( $q_vars['include'] ) ) {
							$user_ids_intersect = array_intersect( $q_vars['include'], $user_ids );
							if ( ! empty( $user_ids_intersect ) ) {
								$q_vars['include'] = $user_ids_intersect;
							} else {
								$q_vars['include'] = array( 0 );
							}
						} else {
							$q_vars['include'] = $user_ids;
						}
					} else {
						$q_vars['include'] = array( 0 );
					}
				}
			}

			return $q_vars;
		}

		/**
		 * Filter the main query listing by the course_id
		 *
		 * @since 3.2.3.4
		 *
		 * @param  object $q_vars   Query vars used for the table listing.
		 * @param  array  $selector Array of attributes used to display the filter selector.
		 *
		 * @return object $q_vars.
		 */
		protected function listing_filter_by_course( $q_vars, $selector = array() ) {
			if ( ( isset( $selector['selected'] ) ) && ( ! empty( $selector['selected'] ) ) ) {
				if ( ( learndash_is_group_leader_user( get_current_user_id() ) ) && ( 'advanced' !== learndash_get_group_leader_manage_users() ) ) {
					$gl_course_ids = learndash_get_groups_administrators_courses( get_current_user_id() );
					$gl_course_ids = array_map( 'absint', $gl_course_ids );
					if ( ! in_array( $selector['selected'], $gl_course_ids, true ) ) {
						$selector['selected'] = 0;
					}
				}

				if ( ! empty( $selector['selected'] ) ) {

					if ( ! isset( $q_vars['meta_query'] ) ) {
						$q_vars['meta_query'] = array(); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					}

					$q_vars['meta_query'][] = array(
						'key'   => 'course_id',
						'value' => absint( $selector['selected'] ),
					);
				}
			} elseif ( ( learndash_is_group_leader_user( get_current_user_id() ) ) && ( 'advanced' !== learndash_get_group_leader_manage_users() ) ) {
				$gl_course_ids = learndash_get_groups_administrators_courses( get_current_user_id() );
				$gl_course_ids = array_map( 'absint', $gl_course_ids );
				if ( ! isset( $q_vars['meta_query'] ) ) {
					$q_vars['meta_query'] = array(); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				}

				if ( ! empty( $gl_course_ids ) ) {
					$q_vars['meta_query'][] = array(
						'key'     => 'course_id',
						'compare' => 'IN',
						'value'   => $gl_course_ids,
					);
				} else {
					$q_vars['meta_query'][] = array(
						'key'     => 'course_id',
						'compare' => 'IN',
						'value'   => array( 0 ),
					);
				}
			}

			return $q_vars;
		}

		// /**
		//  * Filter the main query listing by the lesson_id
		//  *
		//  * @since 3.2.3.4
		//  *
		//  * @param  object $q_vars   Query vars used for the table listing.
		//  * @param  array  $selector Array of attributes used to display the filter selector.
		//  *
		//  * @return object $q_vars.
		//  */
		// protected function listing_filter_by_lesson( $q_vars, $selector = array() ) {
		// 	if ( ( isset( $selector['selected'] ) ) && ( ! empty( $selector['selected'] ) ) ) {
		// 		if ( ( isset( $selector['show_empty_value'] ) ) && ( $selector['show_empty_value'] === $selector['selected'] ) ) {
		// 			if ( ! isset( $q_vars['meta_query'] ) ) {
		// 				$q_vars['meta_query'] = array(); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		// 			}
		// 			$q_vars['meta_query'][] = array(
		// 				'relation' => 'OR',
		// 				array(
		// 					'key'     => 'lesson_id',
		// 					'compare' => 'NOT EXISTS',
		// 				),
		// 				array(
		// 					'key'     => 'lesson_id',
		// 					'value'   => '0',
		// 					'compare' => '=',
		// 				),
		// 			);
		// 		} else {
		// 			if ( ! isset( $q_vars['meta_query'] ) ) {
		// 				$q_vars['meta_query'] = array(); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		// 			}

		// 			$lesson_ids = array( absint( $selector['selected'] ) );
		// 			$course_id  = (int) $this->get_selector( 'course_id', 'selected' );
		// 			if ( ! empty( $course_id ) ) {
		// 				$topics = learndash_get_topic_list( $selector['selected'], $course_id );
		// 				if ( ! empty( $topics ) ) {
		// 					$lesson_ids = array_merge( $lesson_ids, wp_list_pluck( $topics, 'ID' ) );
		// 				}
		// 			}

		// 			$q_vars['meta_query'][] = array(
		// 				'key'     => 'lesson_id',
		// 				'compare' => 'IN',
		// 				'value'   => $lesson_ids,
		// 			);
		// 		}
		// 	}

		// 	return $q_vars;
		// }

		// /**
		//  * Filter the main query listing by the topic_id
		//  *
		//  * @since 3.2.3.4
		//  *
		//  * @param  object $q_vars   Query vars used for the table listing.
		//  * @param  array  $selector Array of attributes used to display the filter selector.
		//  *
		//  * @return object $q_vars.
		//  */
		// protected function listing_filter_by_topic( $q_vars, $selector = array() ) {
		// 	if ( ( isset( $selector['selected'] ) ) && ( ! empty( $selector['selected'] ) ) ) {
		// 		if ( 'yes' === LearnDash_Settings_Section::get_section_setting( 'LearnDash_Settings_Courses_Builder', 'shared_steps' ) ) {
		// 			$steps_ids = learndash_course_get_steps_by_type( $selector['selected'], $this->post_type );
		// 			if ( ! empty( $steps_ids ) ) {
		// 				$q_vars['post__in'] = $steps_ids;
		// 				$q_vars['orderby']  = 'post__in';
		// 			}
		// 		} else {

		// 			if ( ! isset( $q_vars['meta_query'] ) ) {
		// 				$q_vars['meta_query'] = array(); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		// 			} else {
		// 				$lesson_item_found = false;
		// 				foreach ( $q_vars['meta_query'] as $meta_idx => &$meta_item ) {
		// 					if ( ( isset( $meta_item['key'] ) ) && ( 'lesson_id' === $meta_item['key'] ) ) {
		// 						$lesson_item_found  = true;
		// 						$meta_item['value'] = absint( $selector['selected'] );
		// 						break;
		// 					}
		// 				}
		// 				if ( ! $lesson_item_found ) {
		// 					$q_vars['meta_query'][] = array(
		// 						'key'   => 'lesson_id',
		// 						'value' => absint( $selector['selected'] ),
		// 					);
		// 				}
		// 			}
		// 		}
		// 	}

		// 	return $q_vars;
		// }

		/**
		 * Adds 'Approve' option next to certain selects on the Audios edit screen in the admin.
		 *
		 * Fires on `admin_footer` hook.
		 *
		 * @since 3.2.3
		 *
		 * @todo  check if needed, jQuery selector seems incorrect
		 */
		public function audio_bulk_actions() {
			global $post;

			if ( ( ! empty( $post->post_type ) ) && ( $this->post_type === $post->post_type ) ) {
				$approve_text = esc_html__( 'Approve', 'learndash-advanced-quizzes' );
				?>
					<script type="text/javascript">
						jQuery( function() {
							jQuery('<option>').val('approve_audio').text('<?php echo esc_attr( $approve_text ); ?>').appendTo("select[name='action']");
							jQuery('<option>').val('approve_audio').text('<?php echo esc_attr( $approve_text ); ?>').appendTo("select[name='action2']");
						});

						<?php
							// Hide the post status select on the Quick Edit panel.
						?>
						jQuery( 'table.wp-list-table' ).on( 'click', 'button.editinline', function( e ) {
							e.preventDefault();
							var select_post_status = jQuery('.inline-edit-row').find('select[name="_status"]');
							if ( typeof select_post_status !== 'undefined' ) {
								var select_parent_el = select_post_status.parents('.inline-edit-group');
								if ( typeof select_parent_el !== 'undefined' ) {
									select_parent_el.hide();
								}
							}
						});

					</script>
				<?php
			}
		}

		/**
		 * Add a download label to the script.
		 *
		 * @param array $script_data Existing script data.
		 *
		 * @return array
		 */
		public function add_learndash_admin_settings_data( array $script_data ): array {
			$script_data['labels']['download'] = esc_html__( 'Download', 'learndash-advanced-quizzes' );

			return $script_data;
		}

		/**
		 * Adds inline actions to Audio on post listing hover in the admin.
		 *
		 * Fires on `post_row_actions` hook.
		 *
		 * @since 3.2.3
		 *
		 * @param array   $row_actions An array of post actions.
		 * @param WP_Post $post The `WP_Post` object.
		 *
		 * @return array $row_actions An array of post actions.
		 */
		public function add_inline_actions( array $row_actions, WP_Post $post ): array {
			$row_actions = parent::post_row_actions( $row_actions, $post );

			$file_url = get_post_meta( $post->ID, 'upload', true );

			$file_is_image = in_array(
				strtolower( pathinfo( $file_url, PATHINFO_EXTENSION ) ),
				array( 'jpg', 'jpeg', 'png', 'gif' ),
				true
			);

			// Quick view.

			if ( empty( $file_url ) || $file_is_image ) {
				$view_label = __( 'Quick View', 'learndash-advanced-quizzes' );
				$view_url   = admin_url(
					sprintf(
						'admin-ajax.php?action=%s&post=%d&ld-listing-nonce=%s',
						self::VIEW_AJAX_ACTION,
						$post->ID,
						$this->listing_nonce
					)
				);

				$row_actions['quick_view'] = sprintf(
					'<a class="view-learndash-audio" href="%s" aria-label="%s">%s</a>',
					esc_url( $view_url ),
					esc_attr( $view_label ),
					esc_html( $view_label )
				);
			}

			// Download.

			if ( ! empty( $file_url ) ) {
				$row_actions['download'] = sprintf(
					'<a download href="%s" target="_blank">%s</a>',
					esc_url( $file_url ),
					esc_html__( 'Download', 'learndash-advanced-quizzes' )
				);
			}

			return $row_actions;
		}

		/**
		 * Handles the approval of the Audio in bulk.
		 *
		 * Fires on `load-edit.php` hook.
		 *
		 * @since 3.2.3
		 */
		protected function audio_bulk_actions_approve() { 
			if ( ( ! isset( $_REQUEST['ld-listing-nonce'] ) ) || ( empty( $_REQUEST['ld-listing-nonce'] ) ) || ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['ld-listing-nonce'] ) ), get_called_class() ) ) ) {
				return;
			}

			if ( ( ! isset( $_REQUEST['post'] ) ) || ( empty( $_REQUEST['post'] ) ) || ( ! is_array( $_REQUEST['post'] ) ) ) {
				return;
			}

			if ( ( ! isset( $_REQUEST['post_type'] ) ) || ( $this->post_type !== $_REQUEST['post_type'] ) ) {
				return;
			}

			$action = '';
			if ( isset( $_REQUEST['action'] ) && -1 != $_REQUEST['action'] ) {
				$action = sanitize_text_field( wp_unslash( $_REQUEST['action'] ) );

			} elseif ( isset( $_REQUEST['action2'] ) && -1 != $_REQUEST['action2'] ) {
				$action = sanitize_text_field( wp_unslash( $_REQUEST['action2'] ) );

			} elseif ( ( isset( $_REQUEST['ld_action'] ) ) && ( 'approve_audio' === $_REQUEST['ld_action'] ) ) {
				$action = 'approve_audio';
			}

			if ( 'approve_audio' === $action ) {
				
				if ( ( isset( $_REQUEST['post'] ) ) && ( ! empty( $_REQUEST['post'] ) ) ) {

					if ( ! is_array( $_REQUEST['post'] ) ) {
						$audios = array( $_REQUEST['post'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
					} else {
						$audios = $_REQUEST['post']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
					}

					foreach ( $audios as $audio_id ) {

						if ( ( ! isset( $_REQUEST['audio_points'][ $audio_id ] ) ) || ( '' === $_REQUEST['audio_points'][ $audio_id ] ) ) {
							continue;
						}

						// get the new assigned points.
						$submitted_audio['points_awarded'] = floatval( $_REQUEST['audio_points'][ $audio_id ] );

						$audio_post = get_post( $audio_id );
						
						if ( ( ! empty( $audio_post ) ) && ( $audio_post instanceof WP_Post ) && ( $this->post_type === $audio_post->post_type ) ) {

							if ( 'graded' !== $audio_post->post_status ) {
								$quiz_score_difference = 1;
							} else {
								$quiz_score_difference = 0;
							}

							// First we update the audio post with the new post_status.
							$audio_post->post_status = 'graded';
							wp_update_post( $audio_post );
							$log_message = sprintf( 
								__( 'User with ID %1$d has graded the audio for quiz %2$s and for user id %3$s .', '' ),
								get_current_user_id(),
								get_the_title( get_post_meta( $audio_post->ID, 'quiz_id', true )) ,
								$audio_post->post_author 
							);
							
							Custom_Interface_For_Advance_Quizzes_WP_Logging::add( 
								$title 		= __( 'Audio updated', '' ), 
								$message 	= $log_message, 
								$parent 	= absint( $post_id ), 
								$type 		= 'event' 
							);

							$user_id     = $audio_post->post_author;
							$quiz_id     = get_post_meta( $audio_post->ID, 'quiz_id', true );
							$question_id = get_post_meta( $audio_post->ID, 'question_id', true );

							// Stole the following section ot code from learndash_save_audio_status_metabox_data().
							$submitted_audio_data = learndash_get_submitted_audio_data( $quiz_id, $question_id, $audio_post );
							
							if ( isset( $submitted_audio_data['points_awarded'] ) ) {
								$original_points_awarded = floatval( $submitted_audio_data['points_awarded'] );
							} else {
								$original_points_awarded = 0;
							}

							$submitted_audio_data['status'] = 'graded';

							// get the new assigned points.
							$submitted_audio_data['points_awarded'] = floatval( $_REQUEST['audio_points'][ $audio_id ] );
							
							/**
							 * Filter audio status data
							 *
							 * @since 2.5.0
							 *
							 * @param array $submitted_audio_data audio data.
							 */
							$submitted_audio_data = apply_filters( 'learndash_audio_status_data', $submitted_audio_data );
							learndash_update_submitted_audio_data( $quiz_id, $question_id, $audio_post, $submitted_audio_data );

							if ( ! is_null( $submitted_audio_data['points_awarded'] ) ) {
								if ( $submitted_audio_data['points_awarded'] > $original_points_awarded ) {
									$points_awarded_difference = floatval( $submitted_audio_data['points_awarded'] ) - floatval( $original_points_awarded );
								} else {
									$points_awarded_difference = ( floatval( $original_points_awarded ) - floatval( $submitted_audio_data['points_awarded'] ) ) * -1;
								}

								$updated_scoring_data = array(
									'updated_question_score' => $submitted_audio_data['points_awarded'],
									'points_awarded_difference' => $points_awarded_difference,
									'score_difference' => $quiz_score_difference,
								);
								
								/**
								 * Filter updated scoring data
								 *
								 * @since 2.2.0
								 *
								 * @param array $updated_scoring_data audio scoring data
								 */
								$updated_scoring = apply_filters( 'learndash_updated_audio_scoring', $updated_scoring_data, $quiz_id, $question_id, $audio_post );
								ld_update_quiz_data( $quiz_id, $question_id, $updated_scoring_data, $audio_post );
								
								/**
								 * Perform action after all the quiz data is updated
								 *
								 * @since 2.2.0
								 *
								 * @param integer $quiz_id              Quiz Post ID
								 * @param integer $question_id          Question Post ID
								 * @param array   $updated_scoring_data audio updated scoring data
								 * @param object  $audio_post           audio WP_Post object
								 */
								do_action( 'ldavq_audio_all_quiz_data_updated', $quiz_id, $question_id, $updated_scoring_data, $audio_post );
							}
						}
					}
				}
			}

		}

		/**
		 * Show the Audio Approval Status.
		 *
		 * @since 3.2.3
		 *
		 * @param int $post_id Audio Post ID.
		 */
		protected function show_column_approval_status( $post_id = 0 ) {
			$post_id = absint( $post_id );
			if ( ! empty( $post_id ) ) {
				$audio              = get_post( $post_id );
				$post_status_object = get_post_status_object( $audio->post_status );
				if ( ( ! empty( $post_status_object ) ) && ( is_object( $post_status_object ) ) && ( property_exists( $post_status_object, 'label' ) ) ) {
					echo '<div class="ld-approval-status">' . sprintf(
						// translators: placeholder: Status.
						esc_html_x( 'Status: %s', 'placeholder: Status', 'learndash-advanced-quizzes' ),
						esc_html( $post_status_object->label )
					) . '</div>';
				}

				$quiz_id     = get_post_meta( $post_id, 'quiz_id', true );
				$question_id = get_post_meta( $post_id, 'question_id', true );

				if ( ! empty( $quiz_id ) ) {
					$question_mapper = new WpProQuiz_Model_QuestionMapper();
					$question        = $question_mapper->fetchById( intval( $question_id ), null );
					if ( $question instanceof WpProQuiz_Model_Question ) {

						$submitted_audio_data = learndash_get_submitted_audio_data( $quiz_id, $question_id, $audio );

						echo '<div class="ld-approval-points">';
						$max_points = $question->getPoints();

						$is_positive_marking_allowed = get_option("ld_retake_positive_marking", true);
						if (trim($is_positive_marking_allowed) == 'yes' ) {
							if (floatval($max_points) == 1) {
								$quiz_post_id = learndash_get_quiz_id_by_pro_quiz_id($quiz_id);

								$max_points = floatval(get_post_meta($quiz_post_id, '_ld_retake_global_positive_points', true));
							}
						}

						$current_points = 0;
						if ( isset( $submitted_audio_data['points_awarded'] ) ) {
							$current_points = floatval( $submitted_audio_data['points_awarded'] );
						}

						if ( 'not_graded' === $audio->post_status ) {
							$points_label = '<label class="learndash-listing-row-field-label" for="audio_points_' . absint( $post_id ) . '">' . esc_html__( 'Points', 'learndash-advanced-quizzes' ) . '</label>';

							$points_input = '<input id="audio_points_' . absint( $post_id ) . '" class="small-text learndash-award-points" type="number" value="' . absint( $current_points ) . '" max="' . absint( $max_points ) . '" min="0" step="1" name="audio_points[' . absint( $post_id ) . ']" />';

							echo sprintf(
								// translators: placeholders: Points label, points input, maximum points.
								esc_html_x( '%1$s: %2$s / %3$d', 'placeholders: Points label, points input, maximum points', 'learndash-advanced-quizzes' ),
								$points_label, //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								$points_input, //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								absint( $max_points )
							);
						} else {
							$points_field = '<span class="learndash-listing-row-field-label">' . esc_html__( 'Points', 'learndash-advanced-quizzes' ) . '</span>';
							echo sprintf(
								// translators: placeholders: Points label, current points, maximum points.
								esc_html_x( '%1$s: %2$d / %3$d', 'placeholders: Points label, points input, maximum points', 'learndash-advanced-quizzes' ),
								$points_field, //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								absint( $current_points ),
								absint( $max_points )
							);
						}
						echo '</div>';
					}
				}

				if ( 'not_graded' === $audio->post_status ) {
					?>
					<div class="ld-approval-action">
					<button id="audio_approve_<?php echo absint( $post_id ); ?>" class="small audio_approve_single"><?php esc_html_e( 'approve', 'learndash-advanced-quizzes' ); ?></button>
					</div>
					<?php
				}
			}
		}

		/**
		 * Show Course column for Audio.
		 *
		 * @since 3.2.3
		 *
		 * @param int $post_id The Audio post ID shown.
		 */
		protected function show_column_audio_course( $post_id = 0 ) {
			if ( ! empty( $post_id ) ) {
				$course_id = get_post_meta( $post_id, 'course_id', true );
				if ( ! empty( $course_id ) ) {
					$row_actions = array();

					$filter_url = add_query_arg( 'course_id', $course_id, $this->get_clean_filter_url() );
					echo '<a href="' . esc_url( $filter_url ) . '">' . wp_kses_post( get_the_title( $course_id ) ) . '</a>';
					$row_actions['ld-post-filter'] = '<a href="' . esc_url( $filter_url ) . '">' . esc_html__( 'filter', 'learndash-advanced-quizzes' ) . '</a>';

					if ( current_user_can( 'edit_post', $course_id ) ) {
						$row_actions['ld-post-edit'] = '<a href="' . esc_url( get_edit_post_link( $course_id ) ) . '">' . esc_html__( 'edit', 'learndash-advanced-quizzes' ) . '</a>';
					}
					if ( is_post_type_viewable( get_post_type( $course_id ) ) ) {
						$row_actions['ld-post-view'] = '<a href="' . esc_url( get_permalink( $course_id ) ) . '">' . esc_html__( 'view', 'learndash-advanced-quizzes' ) . '</a>';
					}
					echo wp_kses_post( $this->list_table_row_actions( $row_actions ) );
				}
			}
		}

		/**
		 * Show Lesson column for Audio.
		 *
		 * @since 3.2.3
		 *
		 * @param int $post_id The Audio post ID shown.
		 */
		protected function show_column_audio_lesson( $post_id = 0 ) {
			$post_id = absint( $post_id );
			if ( ! empty( $post_id ) ) {
				$lesson_id = get_post_meta( $post_id, 'lesson_id', true );
				if ( ! empty( $lesson_id ) ) {
					$row_actions = array();

					$filter_url = add_query_arg( 'lesson_id', $lesson_id, $this->get_clean_filter_url() );
					echo '<a href="' . esc_url( $filter_url ) . '">' . wp_kses_post( get_the_title( $lesson_id ) ) . '</a>';
					$row_actions['ld-post-filter'] = '<a href="' . esc_url( $filter_url ) . '">' . esc_html__( 'filter', 'learndash-advanced-quizzes' ) . '</a>';

					$course_id = get_post_meta( $post_id, 'course_id', true );
					if ( current_user_can( 'edit_post', $lesson_id ) ) {
						$edit_url = get_edit_post_link( $lesson_id );

						if ( ! empty( $course_id ) ) {
							$edit_url = add_query_arg( 'course_id', $course_id, $edit_url );
						}
						$row_actions['ld-post-edit'] = '<a href="' . esc_url( $edit_url ) . '">' . esc_html__( 'edit', 'learndash-advanced-quizzes' ) . '</a>';
					}

					if ( is_post_type_viewable( get_post_type( $lesson_id ) ) ) {
						if ( ! empty( $course_id ) ) {
							$view_url = learndash_get_step_permalink( $lesson_id, $course_id );
						} else {
							$view_url = get_permalink( $lesson_id );
						}
						$row_actions['ld-post-view'] = '<a href="' . esc_url( $view_url ) . '">' . esc_html__( 'view', 'learndash-advanced-quizzes' ) . '</a>';
					}
					echo wp_kses_post( $this->list_table_row_actions( $row_actions ) );
				}
			}
		}

		/**
		 * Show Quiz column for Audio.
		 *
		 * @since 3.2.3
		 *
		 * @param int $post_id The Audio post ID shown.
		 */
		protected function show_column_audio_quiz( $post_id = 0 ) {
			$post_id = absint( $post_id );
			if ( ! empty( $post_id ) ) {
				$quiz_post_id = get_post_meta( $post_id, 'quiz_post_id', true );
				$quiz_post_id = absint( $quiz_post_id );
				if ( empty( $quiz_post_id ) ) {
					$user_quiz = learndash_get_user_quiz_entry_for_audio( $post_id );
					if ( ( isset( $user_quiz['quiz'] ) ) && ( ! empty( $user_quiz['quiz'] ) ) ) {
						$quiz_post_id = absint( $user_quiz['quiz'] );
						update_post_meta( $post_id, 'quiz_post_id', $quiz_post_id );
					}
				}

				if ( ! empty( $quiz_post_id ) ) {
					$quiz_post = get_post( $quiz_post_id );
					if ( ( $quiz_post ) && ( is_a( $quiz_post, 'WP_Post' ) ) ) {
						$quiz_title = learndash_format_step_post_title_with_status_label( $quiz_post );

						$filter_url = add_query_arg( 'quiz_id', $quiz_post_id, $this->get_clean_filter_url() );

						echo '<a href="' . esc_url( $filter_url ) . '" aria-label="' . esc_attr( $this->get_aria_label_for_post( $quiz_post_id, 'filter' ) ) . '">' . wp_kses_post( $quiz_title ) . '</a>';
						$row_actions['ld-post-filter'] = '<a href="' . esc_url( $filter_url ) . '" aria-label="' . esc_attr( $this->get_aria_label_for_post( $quiz_post_id, 'filter' ) ) . '">' . esc_html__( 'filter', 'learndash-advanced-quizzes' ) . '</a>';

						$course_id = get_post_meta( $post_id, 'course_id', true );
						if ( current_user_can( 'edit_post', $quiz_post_id ) ) {
							$edit_url = get_edit_post_link( $quiz_post_id );

							if ( ! empty( $course_id ) ) {
								$edit_url = add_query_arg( 'course_id', $course_id, $edit_url );
							}

							$row_actions['ld-post-edit'] = '<a href="' . esc_url( $edit_url ) . '" aria-label="' . esc_attr( $this->get_aria_label_for_post( $quiz_post_id, 'edit' ) ) . '">' . esc_html__( 'edit', 'learndash-advanced-quizzes' ) . '</a>';
						}

						if ( is_post_type_viewable( get_post_type( $quiz_post_id ) ) ) {
							if ( ! empty( $course_id ) ) {
								$view_url = learndash_get_step_permalink( $quiz_post_id, $course_id );
							} else {
								$view_url = get_permalink( $quiz_post_id );
							}

							$row_actions['ld-post-view'] = '<a href="' . esc_url( $view_url ) . '" aria-label="' . esc_attr( $this->get_aria_label_for_post( $quiz_post_id, 'view' ) ) . '">' . esc_html__( 'view', 'learndash-advanced-quizzes' ) . '</a>';
						}
						echo wp_kses_post( $this->list_table_row_actions( $row_actions ) );
					}
				}
			}
		}

		/**
		 * Show Quiz column for Audio.
		 *
		 * @since 3.2.3
		 *
		 * @param int $post_id The Audio post ID shown.
		 */
		protected function show_column_audio_question( $post_id = 0 ) {
			$post_id = absint( $post_id );
			if ( ! empty( $post_id ) ) {
				$question_post_id = get_post_meta( $post_id, 'question_post_id', true );
				$question_post_id = absint( $question_post_id );
				if ( empty( $question_post_id ) ) {
					$question_pro_id = get_post_meta( $post_id, 'question_id', true );
					$question_pro_id = absint( $question_pro_id );
					if ( ! empty( $question_pro_id ) ) {
						$question_post_id = learndash_get_question_post_by_pro_id( $question_pro_id );
						$question_post_id = absint( $question_post_id );
						if ( ! empty( $question_post_id ) ) {
							update_post_meta( $post_id, 'question_post_id', $question_post_id );
						}
					}
				}

				if ( ! empty( $question_post_id ) ) {
					$question_post = get_post( $question_post_id );
					if ( ( $question_post ) && ( is_a( $question_post, 'WP_Post' ) ) ) {
						$question_title = learndash_format_step_post_title_with_status_label( $question_post );

						$filter_url = add_query_arg( 'question_id', $question_post_id, $this->get_clean_filter_url() );

						echo '<a href="' . esc_url( $filter_url ) . '" aria-label="' . esc_attr( $this->get_aria_label_for_post( $question_post_id, 'filter' ) ) . '">' . wp_kses_post( $question_title ) . '</a>';
						$row_actions['ld-post-filter'] = '<a href="' . esc_url( $filter_url ) . '" aria-label="' . esc_attr( $this->get_aria_label_for_post( $question_post_id, 'filter' ) ) . '">' . esc_html__( 'filter', 'learndash-advanced-quizzes' ) . '</a>';

						$quiz_id = get_post_meta( $question_post_id, 'quiz_id', true );
						if ( current_user_can( 'edit_post', $question_post_id ) ) {
							$edit_url = get_edit_post_link( $question_post_id );

							if ( ! empty( $quiz_id ) ) {
								$edit_url = add_query_arg( 'quiz_id', $quiz_id, $edit_url );
							}

							$row_actions['ld-post-edit'] = '<a href="' . esc_url( $edit_url ) . '" aria-label="' . esc_attr( $this->get_aria_label_for_post( $question_post_id, 'edit' ) ) . '">' . esc_html__( 'edit', 'learndash-advanced-quizzes' ) . '</a>';
						}

						if ( is_post_type_viewable( get_post_type( $question_post_id ) ) ) {
							if ( ! empty( $quiz_id ) ) {
								$view_url = learndash_get_step_permalink( $question_post_id, $quiz_id );

								$row_actions['ld-post-view'] = '<a href="' . esc_url( $view_url ) . '" aria-label="' . esc_attr( $this->get_aria_label_for_post( $question_post_id, 'view' ) ) . '">' . esc_html__( 'view', 'learndash-advanced-quizzes' ) . '</a>';
							}
						}
						echo wp_kses_post( $this->list_table_row_actions( $row_actions ) );
					}
				}
			}
		}

		/**
		 * This function fill filter the table listing items based on filters selected.
		 * Called via 'parse_query' filter from WP.
		 *
		 * @since 3.2.3
		 *
		 * @param  object $q_vars   Query vars used for the table listing.
		 * @param  array  $selector Array of attributes used to display the filter selector.
		 *
		 * @return object $q_vars.
		 */
		protected function filter_by_approval_status( $q_vars, $selector ) {

			if ( ( isset( $selector['selected'] ) ) && ( ! empty( $selector['selected'] ) ) ) {
				if ( ! isset( $q_vars['meta_query'] ) ) {
					$q_vars['meta_query'] = array(); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				}

				if ( 'approved' === $selector['selected'] ) {
					$q_vars['meta_query'][] = array(
						'key'   => 'approval_status',
						'value' => 1,
					);
				} elseif ( 'not_approved' === $selector['selected'] ) {
					$q_vars['meta_query'][] = array(
						'key'     => 'approval_status',
						'compare' => 'NOT EXISTS',
					);
				}
			}

			return $q_vars;
		}

		/**
		 * Filter the main query listing by the quiz_id.
		 *
		 * @since 3.2.3
		 *
		 * @param  object $q_vars   Query vars used for the table listing.
		 * @param  array  $selector Array of attributes used to display the filter selector.
		 *
		 * @return object $q_vars.
		 */
		protected function filter_by_audio_quiz( $q_vars, $selector = array() ) {
			if ( ( isset( $selector['selected'] ) ) && ( ! empty( $selector['selected'] ) ) ) {
				$quiz_pro_id = get_post_meta( absint( $selector['selected'] ), 'quiz_pro_id', true );
				if ( ! empty( $quiz_pro_id ) ) {
					if ( ! isset( $q_vars['meta_query'] ) ) {
						$q_vars['meta_query'] = array(); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					}

					$q_vars['meta_query'][] = array(
						'key'   => 'quiz_id',
						'value' => absint( $quiz_pro_id ),
					);
				}
			}

			return $q_vars;
		}

		/**
		 * Filter the main query listing by the question_id.
		 *
		 * @since 3.2.3
		 *
		 * @param  array $q_vars   Query vars used for the table listing.
		 * @param  array $selector Array of attributes used to display the filter selector.
		 *
		 * @return array $q_vars.
		 */
		protected function filter_by_audio_question( $q_vars = array(), $selector = array() ) {
			if ( ( isset( $selector['selected'] ) ) && ( ! empty( $selector['selected'] ) ) ) {
				$question_pro_id = get_post_meta( $selector['selected'], 'question_pro_id', true );
				$question_pro_id = absint( $question_pro_id );
				if ( ! empty( $question_pro_id ) ) {
					if ( ! isset( $q_vars['meta_query'] ) ) {
						$q_vars['meta_query'] = array(); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					}

					$q_vars['meta_query'][] = array(
						'key'   => 'question_id',
						'value' => $question_pro_id,
					);
				}
			}

			return $q_vars;
		}

		/**
		 * Filter for Audio Quiz Selector
		 *
		 * @since 3.2.3
		 *
		 * @param  array $q_vars   Query vars used for the table listing.
		 * @param  array $selector Array of attributes used to display the filter selector.
		 *
		 * @return array $q_vars.
		 */
		protected function selector_filter_for_audio_quiz( $q_vars = array(), $selector = array() ) {
			global $sfwd_lms;

			$course_id = (int) $this->get_selector( 'course_id', 'selected' );
			$lesson_id = (int) $this->get_selector( 'lesson_id', 'selected' );

			if ( ( learndash_is_group_leader_user( get_current_user_id() ) ) && ( 'advanced' !== learndash_get_group_leader_manage_courses() ) ) {
				if ( empty( $course_id ) ) {
					$q_vars['post__in'] = array( 0 );
				} else {
					$quiz_items = $sfwd_lms->select_a_quiz( $course_id, $lesson_id );
					if ( ! empty( $quiz_items ) ) {
						$q_vars['post__in'] = array_keys( $quiz_items );
					} else {
						$q_vars['post__in'] = array( 0 );
					}
				}
			} else {
				if ( ! empty( $course_id ) ) {
					$quiz_items = $sfwd_lms->select_a_quiz( $course_id, $lesson_id );
					if ( ! empty( $quiz_items ) ) {
						$q_vars['post__in'] = array_keys( $quiz_items );
					}
				}
			}

			return $q_vars;
		}

		/**
		 * Filter for Audio Question Selector
		 *
		 * @since 3.2.3
		 *
		 * @param  array $q_vars   Query vars used for the table listing.
		 * @param  array $selector Array of attributes used to display the filter selector.
		 *
		 * @return array $q_vars.
		 */
		protected function selector_filter_for_audio_question( $q_vars = array(), $selector = array() ) {
			$quiz_id = (int) $this->get_selector( 'quiz_id', 'selected' );
			if ( empty( $quiz_id ) ) {
				$q_vars['post__in'] = array( 0 );
			} else {
				$questions_ids = learndash_get_quiz_questions( $quiz_id );
				if ( ! empty( $questions_ids ) ) {
					$q_vars['post__in'] = array_keys( $questions_ids );
				} else {
					$q_vars['post__in'] = array( 0 );
				}
			}

			return $q_vars;
		}

		/**
		 * Show the Audio Question Selector.
		 *
		 * @since 3.2.3
		 *
		 * @param  array $selector Array of attributes used to display the filter selector.
		 */
		protected function show_audio_question_selector( $selector = array() ) {
			$this->show_selector_start( $selector );
			$this->show_selector_all_option( $selector );
			$this->show_selector_empty_option( $selector );

			$selector_options = array();
			$quiz_id          = (int) $this->get_selector( 'quiz_id', 'selected' );
			if ( ! empty( $quiz_id ) ) {
				$quiz_questions = learndash_get_quiz_questions( $quiz_id );
				if ( ! empty( $quiz_questions ) ) {
					foreach ( $quiz_questions as $question_post_id => $question_pro_id ) {
						$selector_options[ $question_post_id ] = get_the_title( $question_post_id );
					}
				}
			}

			if ( ( isset( $selector['selected'] ) ) && ( ! empty( $selector['selected'] ) ) ) {
				$question_mapper = new WpProQuiz_Model_QuestionMapper();
				$question        = $question_mapper->fetchById( absint( $selector['selected'] ), null );
				if ( is_a( $question, 'WpProQuiz_Model_Question' ) ) {
					$selector_options[ $selector['selected'] ] = $question->getTitle();
				}
			}

			if ( ! empty( $selector_options ) ) {
				foreach ( $selector_options as $question_id => $question_title ) {
					echo '<option value="' . absint( $question_id ) . '" ' . selected( absint( $question_id ), absint( $selector['selected'] ), false ) . '>' . wp_kses_post( $question_title ) . '</option>';
				}
			}

			$this->show_selector_end( $selector );
		}

		/**
		 * Hides the list table views for non admin users.
		 *
		 * Fires on `views_edit-sfwd-audios` and `views_edit-sfwd-audio` hook.
		 *
		 * @since 3.2.3
		 *
		 * @param array $views Optional. An array of available list table views. Default empty array.
		 */
		public function edit_list_table_views( $views = array() ) {
			if ( ! learndash_is_admin_user() ) {
				$views = array();
			}

			return $views;
		}

		/**
		 * Hide some columns by default.
		 *
		 * @param array $hidden Hidden columns by default.
		 *
		 * @return array
		 * @since 4.1.0
		 */
		public function hide_not_needed_columns_by_default( array $hidden ): array {
			$hidden[] = 'question';
			$hidden[] = 'course';
			$hidden[] = 'lesson_topic';
			$hidden[] = 'date';

			return $hidden;
		}

		/**
		 * Add modal for a view action.
		 *
		 * @since 4.1.0
		 */
		public function add_view_modal() {
			?>
			<div id='learndash-admin-table-modal' style="display: none"></div>
			<?php
		}

		/**
		 * Ajax handler for a view modal content.
		 */
		public static function load_modal_content(): void {
			$post_type = !empty(learndash_get_post_type_slug( 'audio' )) ? learndash_get_post_type_slug( 'audio' ) : 'sfwd-audios';
			if (
				empty( $_REQUEST['ld-listing-nonce'] ) ||
				! wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['ld-listing-nonce'] ) ), get_called_class() )
			) {
				return;
			}

			if ( empty( $_REQUEST['action'] ) || self::VIEW_AJAX_ACTION !== $_REQUEST['action'] ) {
				return;
			}

			if ( empty( $_REQUEST['post'] ) ) {
				return;
			}

			$audio = get_post( intval( $_REQUEST['post'] ) );

			if (
				empty( $audio ) ||
				! ( $audio instanceof WP_Post ) ||
				learndash_get_post_type_slug( 'audio' ) !== $audio->post_type
			) {
				return;
			}

			$file_url = get_post_meta( $audio->ID, 'upload', true );

			if ( empty( $file_url ) ) {
				$content = nl2br( $audio->post_content );
			} else {
				$content = sprintf( '<img src="%s" />', $file_url );
			}

			wp_send_json_success(
				[
					'title'   => $audio->post_title,
					'content' => $content,
				]
			);

			wp_die(); // @phpstan-ignore-line
		}

		// End of functions.
	}
	
	add_action( 'wp_ajax_' . ldaqz_Admin_Audios_Listing::VIEW_AJAX_ACTION, array( ldaqz_Admin_Audios_Listing::class, 'load_modal_content' ) );
}

new ldaqz_Admin_Audios_Listing();
