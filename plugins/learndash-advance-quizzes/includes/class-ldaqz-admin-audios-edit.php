<?php
/**
 * LearnDash Admin Audio Edit.
 *
 * @since 3.2.3
 * @package LearnDash\Audio\Edit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once LEARNDASH_LMS_PLUGIN_DIR . 'includes/admin/class-learndash-admin-posts-edit.php';
if ( ( class_exists( 'Learndash_Admin_Post_Edit' ) ) && ( ! class_exists( 'LDAQZ_Admin_Audio_Edit' ) ) ) {

	/**
	 * Class LearnDash Admin Audio Edit.
	 *
	 * @since 3.2.3
	 * @uses LDAQZ_Admin_Post_Edit
	 */
	class LDAQZ_Admin_Audio_Edit extends Learndash_Admin_Post_Edit {

		/**
		 * Public constructor for class.
		 *
		 * @since 3.2.3
		 */
		public function __construct() {
			$this->post_type = !empty(learndash_get_post_type_slug( 'audio' )) ? learndash_get_post_type_slug( 'audio' ) : 'sfwd-audios';

			parent::__construct();
		}

		/**
		 * On Load handler function for this post type edit.
		 * This function is called by a WP action when the admin
		 * page 'post.php' or 'post-new.php' are loaded.
		 *
		 * @since 3.2.3
		 */
		public function on_load() {
			if ( $this->post_type_check() ) {

				parent::on_load();

				$this->remove_subbmitdiv_metabox();

				add_meta_box(
					'ldavq_audio_status_div',
					esc_html__('Audio Grading Status', 'learndash-advanced-quizzes'),
					array($this, 'audio_grading_meta_box'),
					'sfwd-audios',
					'side',
					'core'
				);
	
				add_meta_box(
					'learndash_audio_upload_div',
					esc_html__( 'Audio Upload', 'learndash-advanced-quizzes' ),
					array( $this, 'audio_upload_meta_box' ),
					'sfwd-audios',
					'normal',
					'high'
				);
			}
		}

		/**
		 * Prints the audio upload metabox content.
		 *
		 * @since 3.2.3
		 *
		 * @param WP_Post $audio The `WP_Post` audio object.
		 */
		public function audio_upload_meta_box( $audio ) {
			$audio_file = get_post_meta( $audio->ID, 'audio_file', true );//_post_meta($audio_id, 'audio_file', esc_url($response));
			if ( ! empty( $audio_file ) ) {
				?>
					<audio controls>
						<source src="<?php echo esc_url( $audio_file );?>" type="audio/mpeg" />
						<p>
							<?php echo printf( '<a target="_blank" href="%1$s">%s</a>', esc_url( $audio_file ) );?>
						</p>
					</audio>
				<?php
				
			} else {
				printf(
					// translators: placeholder: question.
					esc_html_x( 'Upload was not provided for this %s', 'placeholder: question', 'learndash-advanced-quizzes' ),
					esc_html( learndash_get_custom_label_lower( 'question' ) )
				);
            }
		}
			
        /**
         * Render Meta Box content.
         *
         * @param WP_Post $post The post object.
         */
        public function audio_grading_meta_box($audio)
        {
            $post_type = $audio->post_type;
            $post_type_object = get_post_type_object($post_type);
            $can_publish = current_user_can($post_type_object->cap->publish_posts);
            $quiz_id = get_post_meta($audio->ID, 'quiz_id', true);
            $question_id = get_post_meta($audio->ID, 'question_id', true);

            if (!empty($quiz_id)) {
                $question_mapper = new WpProQuiz_Model_QuestionMapper();
                $question = $question_mapper->fetchById(intval($question_id), null);
            }

            if ($question && is_a($question, 'WpProQuiz_Model_Question')) {
                $submitted_audio_data = learndash_get_submitted_audio_data($quiz_id, $question->getId(), $audio);
            }
            
            wp_nonce_field('learndash-audio-grading-nonce-' . $audio->ID, 'learndash-audio-grading-nonce');
            ?>
			<div class="submitbox" id="submitpost">
				<div id="minor-publishing">
					<div id="misc-publishing-actions">
						<div class="misc-pub-section misc-pub-post-status">
							<?php if ('not_graded' == $audio->post_status || 'graded' == $audio->post_status || $can_publish): ?>
								<div id="post-status-select">
									<select name='post_status' id='post_status'>
										<option <?php selected($audio->post_status, 'not_graded');?> value='not_graded'><?php esc_html_e('Not Graded', 'learndash-advanced-quizzes');?></option>
										<option <?php selected($audio->post_status, 'graded');?> value='graded'><?php esc_html_e('Graded', 'learndash-advanced-quizzes');?></option>
									</select>
								</div>
							<?php endif;?>
						</div>
						<div class="misc-pub-section">
							<?php if ($question && is_a($question, 'WpProQuiz_Model_Question')): ?>
								<p>
									<?php // translators: placeholder: question. ?>
									<strong><?php echo sprintf(esc_html_x('Audio %s', 'placeholder: question', 'learndash-advanced-quizzes'), esc_html(learndash_get_custom_label('question'))); ?>:</strong> <?php echo wp_kses_post($question->getQuestion()); ?>
									<?php
                                        $test_url = admin_url('admin.php');
                                        $question_edit_url = '';
                                        if ((true === learndash_is_data_upgrade_quiz_questions_updated()) && (LearnDash_Settings_Section::get_section_setting('LearnDash_Settings_Quizzes_Builder', 'enabled') === 'yes')) {
                                            $question_post_id = learndash_get_question_post_by_pro_id($question->getId());
                                            if (!empty($question_post_id)) {
                                                $question_edit_url = get_edit_post_link($question_post_id);
                                            }
                                        }

                                        if (empty($question_edit_url)) {
                                            $question_edit_url = add_query_arg(
                                                array(
                                                    'page' => 'ldAdvQuiz',
                                                    'module' => 'question',
                                                    'action' => 'addEdit',
                                                    'quiz_id' => $quiz_id,
                                                    'questionId' => $question->getId(),
                                                ),
                                                admin_url('admin.php')
                                            );
                                        }
                                    ?>
									<span>(<a href="<?php echo esc_url($question_edit_url); ?>"><?php esc_html_e('Edit', 'learndash-advanced-quizzes');?></a>)</span>
								</p>
								<p><strong><?php esc_html_e('Points available', 'learndash-advanced-quizzes');?>:</strong> <?php echo esc_html($question->getPoints()); ?></p>
								<p>
									<strong><?php esc_html_e('Points awarded', 'learndash-advanced-quizzes');?>:</strong>
									<input name="points_awarded" type="number" min="0" max="<?php echo esc_attr($question->getPoints()); ?>" value="<?php echo esc_attr($submitted_audio_data['points_awarded']); ?>">
									<input name="original_points_awarded" type="hidden" value="<?php echo esc_attr($submitted_audio_data['points_awarded']); ?>">
								</p>
								<input name="quiz_id" type="hidden" value="<?php echo esc_attr($quiz_id); ?>">
								<input name="question_id" type="hidden" value="<?php echo esc_attr($question->getId()); ?>">
							<?php else: ?>
								<p> <?php printf( // phpcs:ignore Squiz.PHP.EmbeddedPhp.ContentBeforeOpen,Squiz.PHP.EmbeddedPhp.ContentAfterOpen
                                    // translators: placeholder: question.
                                    esc_html_x('We could not find the audio %s for this response', 'placeholder: question', 'learndash-advanced-quizzes'),
                                    esc_html(learndash_get_custom_label_lower('question'))
                                )?> </p> <?php // phpcs:ignore Generic.WhiteSpace.ScopeIndent.Incorrect,Squiz.PHP.EmbeddedPhp.ContentBeforeEnd,Squiz.PHP.EmbeddedPhp.ContentAfterEnd ?>
							<?php endif;?>
						</div>

		<div class="misc-pub-section">
			<?php
			$audio_quiz_post_id = get_post_meta($audio->ID, 'quiz_post_id', true);
            if (empty($audio_quiz_post_id)) {

                $audio_quiz_query_args = array(
                    'post_type' => 'sfwd-quiz',
                    'post_status' => 'publish',
                    'meta_key' => 'quiz_pro_id_' . intval($quiz_id),
                    'meta_value' => intval($quiz_id),
                    'meta_compare' => '=',
                    'fields' => 'ids',
                    'orderby' => 'title',
                    'order' => 'ASC',
                );

                $audio_quiz_query = new WP_Query($audio_quiz_query_args);
                if (count($audio_quiz_query->posts) > 1) {
                    ?>
                        <p>
                        <strong>
                        <?php
							// translators: placeholder: Quiz.
							printf(esc_html_x('Audio %s', 'placeholder: Quiz.', 'learndash-advanced-quizzes'), LearnDash_Custom_Label::get_label('quiz')); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Method escapes output
						?>
										:</strong>
										<select name="audio_quiz_post_id">
											<option value=""><?php printf( // phpcs:ignore Squiz.PHP.EmbeddedPhp.ContentBeforeOpen,Squiz.PHP.EmbeddedPhp.ContentAfterOpen
                        // translators: placeholder: Quiz.
                        esc_html_x('No %s', 'placeholder: Quiz', 'learndash-advanced-quizzes'),
                        LearnDash_Custom_Label::get_label('quiz') // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Method escapes output
                    );?> <?php // phpcs:ignore Generic.WhiteSpace.ScopeIndent.Incorrect,Squiz.PHP.EmbeddedPhp.ContentBeforeEnd,Squiz.PHP.EmbeddedPhp.ContentAfterEnd,PEAR.Functions.FunctionCallSignature.Indent,PEAR.Functions.FunctionCallSignature.CloseBracketLine ?>
											</option>
											<?php
foreach ($audio_quiz_query->posts as $quiz_post_id) {
                        ?>
												<option value="<?php echo esc_attr($quiz_post_id); ?>"><?php echo wp_kses_post(get_the_title($quiz_post_id)); ?></option>
												<?php
}
                    ?>
										</select>
										</p>
										<?php

                } else {
                    $audio_quiz_post_id = $audio_quiz_query->posts[0];
                }
            }

            if (!empty($audio_quiz_post_id)) {
                $audio_quiz_edit_link = get_edit_post_link($audio_quiz_post_id);
                ?>
									<p><strong><?php printf( // phpcs:ignore Squiz.PHP.EmbeddedPhp.ContentBeforeOpen,Squiz.PHP.EmbeddedPhp.ContentAfterOpen
                    // translators: placeholder: Quiz.
                    esc_html_x('Audio %s', 'placeholder: Quiz', 'learndash-advanced-quizzes'),
                    LearnDash_Custom_Label::get_label('quiz') // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Method escapes output
                );?>: </strong><?php echo wp_kses_post(get_the_title($audio_quiz_post_id)); // phpcs:ignore Generic.WhiteSpace.ScopeIndent.Incorrect,Squiz.PHP.EmbeddedPhp.ContentBeforeEnd,Squiz.PHP.EmbeddedPhp.ContentAfterEnd,PEAR.Functions.FunctionCallSignature.Indent,PEAR.Functions.FunctionCallSignature.CloseBracketLine          ?>
									<?php if (!empty($audio_quiz_edit_link)) {?>
											<span>(<a href="<?php echo esc_url($audio_quiz_edit_link); ?>"><?php esc_html_e('edit', 'learndash-advanced-quizzes');?></a>)</span>
									<?php }?>
									</p>
								<?php

                $audio_quiz_course_id = get_post_meta($audio_quiz_post_id, 'course_id', true);
                if (!empty($audio_quiz_course_id)) {
                    $course_quiz_edit_link = get_edit_post_link($audio_quiz_course_id);
                    ?>
										<p><strong><?php printf( // phpcs:ignore Squiz.PHP.EmbeddedPhp.ContentBeforeOpen,Squiz.PHP.EmbeddedPhp.ContentAfterOpen
                        // translators: placeholder: Course.
                        esc_html_x('Audio %s', 'placeholder: Course', 'learndash-advanced-quizzes'),
                        LearnDash_Custom_Label::get_label('course') // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Method escapes output
                    );?>: </strong><?php echo wp_kses_post(get_the_title($audio_quiz_course_id)); // phpcs:ignore Generic.WhiteSpace.ScopeIndent.Incorrect,Squiz.PHP.EmbeddedPhp.ContentBeforeEnd,Squiz.PHP.EmbeddedPhp.ContentAfterEnd,PEAR.Functions.FunctionCallSignature.Indent,PEAR.Functions.FunctionCallSignature.CloseBracketLine          ?>
										<?php if (!empty($course_quiz_edit_link)) {?>
												<span>(<a href="<?php echo esc_url($course_quiz_edit_link); ?>"><?php esc_html_e('edit', 'learndash-advanced-quizzes');?></a>)</span>
										<?php }?>
										</p>
									<?php

                    $audio_quiz_lesson_id = get_post_meta($audio_quiz_post_id, 'lesson_id', true);
                    if (!empty($audio_quiz_lesson_id)) {
                        $lesson_quiz_edit_link = get_edit_post_link($audio_quiz_lesson_id);
                        ?>
											<p><strong><?php printf( // phpcs:ignore Squiz.PHP.EmbeddedPhp.ContentBeforeOpen,Squiz.PHP.EmbeddedPhp.ContentAfterOpen
                            // translators: placeholder: Lesson.
                            esc_html_x('Audio %s', 'placeholder: Lesson', 'learndash-advanced-quizzes'),
                            LearnDash_Custom_Label::get_label('lesson') // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Method escapes output
                        );?>: </strong><?php echo wp_kses_post(get_the_title($audio_quiz_lesson_id)); // phpcs:ignore Generic.WhiteSpace.ScopeIndent.Incorrect,Squiz.PHP.EmbeddedPhp.ContentBeforeEnd,Squiz.PHP.EmbeddedPhp.ContentAfterEnd,PEAR.Functions.FunctionCallSignature.Indent,PEAR.Functions.FunctionCallSignature.CloseBracketLine          ?>
											<?php if (!empty($lesson_quiz_edit_link)) {?>
													<span>(<a href="<?php echo esc_url($lesson_quiz_edit_link); ?>"><?php esc_html_e('edit', 'learndash-advanced-quizzes');?></a>)</span>
											<?php }?>
											</p>
										<?php
}
                }
            }
            ?>
						</div>
						<?php
// translators: Publish box date format, see https://secure.php.net/date.
            $datef = esc_html__('M j, Y @ H:i', 'learndash-advanced-quizzes');
            if (0 != $audio->ID) {
                $date = date_i18n($datef, strtotime($audio->post_date));
            }

            if ($can_publish): // Contributors don't get to choose the date of publish.
                ?>
																<div class="misc-pub-section curtime misc-pub-curtime">
																	<span id="timestamp"><?php printf( // phpcs:ignore Squiz.PHP.EmbeddedPhp.ContentBeforeOpen,Squiz.PHP.EmbeddedPhp.ContentAfterOpen
                    // translators: placeholder: Audio submit date.
                    wp_kses_post('Submitted on: <b>%s</b>', 'placeholder: Audio submit date', 'learndash-advanced-quizzes'),
                    esc_html($date)
                );?> </span> <?php // phpcs:ignore Generic.WhiteSpace.ScopeIndent.Incorrect,Squiz.PHP.EmbeddedPhp.ContentBeforeEnd,Squiz.PHP.EmbeddedPhp.ContentAfterEnd,PEAR.Functions.FunctionCallSignature.Indent,PEAR.Functions.FunctionCallSignature.CloseBracketLine ?>
																</div>
															<?php endif;?>

						<?php
/** This action is documented in https://developer.wordpress.org/reference/hooks/post_submitbox_misc_actions/ */
            do_action('post_submitbox_misc_actions'); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WP Core Hook
            ?>
					</div>
					<div class="clear"></div>
				</div>
				<div id="major-publishing-actions">
					<?php
            /** This action is documented in https://developer.wordpress.org/reference/hooks/post_submitbox_start/ */
            do_action('post_submitbox_start'); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WP Core Hook
            ?>
					<div id="delete-action">
						<?php
if (current_user_can('delete_post', $audio->ID)):
                if (!EMPTY_TRASH_DAYS):
                    $delete_text = esc_html__('Delete Permanently', 'learndash-advanced-quizzes');
                else:
                    $delete_text = esc_html__('Move to Trash', 'learndash-advanced-quizzes');
                endif;
                ?>
																<a class="submitdelete deletion" href="<?php echo get_delete_post_link($audio->ID); ?>"><?php echo esc_html($delete_text); ?></a>
																<?php
endif;
            ?>
					</div>
					<div id="publishing-action">
						<span class="spinner"></span>
						<?php if ($can_publish): ?>
							<input name="original_publish" type="hidden" id="original_publish" value="<?php esc_attr_e('Update', 'learndash-advanced-quizzes');?>"/>
							<?php submit_button(esc_html__('Update', 'learndash-advanced-quizzes'), 'primary button-large', 'submit', false);?>
						<?php endif;?>
					</div>
					<div class="clear"></div>
				</div>
			</div>

			<?php
		}

		/**
		 * Removes the default submitdiv meta box from the audio post type in the admin edit screen.
		 *
		 * Fires on `admin_menu` hook.
		 *
		 * @since 3.2.3
		 */
		protected function remove_subbmitdiv_metabox() {
			remove_meta_box( 'submitdiv', learndash_get_post_type_slug( 'audio' ), 'side' );
		}

		/**
		 * Save metabox handler function.
		 *
		 * @since 3.2.3
		 *
		 * @param integer $post_id Post ID Question being edited.
		 * @param object  $post WP_Post Question being edited.
		 * @param boolean $update If update true, else false.
		 */
		public function save_post( $post_id = 0, $post = null, $update = false ) {
			if ( ! $this->post_type_check( $post ) ) {
				return false;
			}

			if ( ! parent::save_post( $post_id, $post, $update ) ) {
				return false;
			}

			$this->save_audio_status_metabox_data( $post_id, $post, $update );
		}

		/**
		 * Updates the user's audio and quiz data on post save.
		 *
		 * Fires on `save_post_sfwd-audios` hook.
		 *
		 * @since 3.2.3
		 *
		 * @param int     $audio_id ID of the audio to be saved.
		 * @param WP_Post $audio    The `WP_Post` audio object.
		 * @param boolean $update   Whether this is an existing post being updated or not.
		 */
		public function save_audio_status_metabox_data( $audio_id, $audio, $update ) {

			if ( ( ! isset( $_POST['learndash-audio-grading-nonce'] ) ) || ( empty( $_POST['learndash-audio-grading-nonce'] ) ) || ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['learndash-audio-grading-nonce'] ) ), 'learndash-audio-grading-nonce-' . $audio_id ) ) ) {
				return;
			}

			if ( ! isset( $_POST['question_id'] ) || empty( $_POST['question_id'] ) ) {
				return;
			}

			$quiz_id     = absint( $_POST['quiz_id'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated
			$question_id = absint( $_POST['question_id'] );  // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated

			$submitted_audio = learndash_get_submitted_audio_data( $quiz_id, $question_id, $audio );

			if ( ( isset( $_POST['audio_quiz_post_id'] ) ) && ( ! empty( $_POST['audio_quiz_post_id'] ) ) ) {
				$audio_quiz_post_id = intval( $_POST['audio_quiz_post_id'] );

				update_post_meta( $audio_id, 'quiz_post_id', $audio_quiz_post_id );
			}

			$quiz_score_difference = 0;
			if ( isset( $_POST['post_status'] ) ) {
				if ( ( $_POST['post_status'] != $submitted_audio['status'] ) ) {
					if ( 'graded' === $_POST['post_status'] ) {
						$quiz_score_difference = 1;
					} elseif ( 'not_graded' === $_POST['post_status'] ) {
						$quiz_score_difference = -1;
					}
				}
			}

			$submitted_audio['status']         = sanitize_text_field( wp_unslash( $_POST['post_status'] ) );
			$submitted_audio['points_awarded'] = floatval( $_POST['points_awarded'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated

			/**
			 * Filters audio status data.
			 *
			 * @since 2.2.0
			 *
			 * @param array $audio_data An array of audio status data.
			 */
			$submitted_audio = apply_filters( 'learndash_audio_status_data', $submitted_audio );
			learndash_update_submitted_audio_data( $quiz_id, $question_id, $audio, $submitted_audio );

			$original_points_awarded = isset( $_POST['original_points_awarded'] ) ? floatval( $_POST['original_points_awarded'] ) : null;
			$points_awarded          = isset( $_POST['points_awarded'] ) ? floatval( $_POST['points_awarded'] ) : null;

			if ( ! is_null( $original_points_awarded ) && ! is_null( $points_awarded ) ) {
				if ( $points_awarded > $original_points_awarded ) {
					$points_awarded_difference = floatval( $points_awarded ) - floatval( $original_points_awarded );
				} else {
					$points_awarded_difference = ( floatval( $original_points_awarded ) - floatval( $points_awarded ) ) * -1;
				}

				$updated_scoring = array(
					'updated_question_score'    => $points_awarded,
					'points_awarded_difference' => $points_awarded_difference,
					'score_difference'          => $quiz_score_difference,
				);

				/**
				 * Filters updated audio scoring data before saving it to post meta.
				 *
				 * @since 2.2.0
				 *
				 * @param array $updated_scoring An array of updated audio score data.
				 */
				$updated_scoring = apply_filters( 'learndash_updated_audio_scoring', $updated_scoring );
				learndash_update_quiz_data( $quiz_id, $question_id, $updated_scoring, $audio );
				$log_message = sprintf( 
					__( 'User with ID %1$d has updated audio score for quiz %2$s.', '' ),
					get_current_user_id(),
					get_the_title( $quiz_id ) 
				);
				
				Custom_Interface_For_Advance_Quizzes_WP_Logging::add( 
					$title 		= __( 'Audio updated', '' ), 
					$message 	= $log_message, 
					$parent 	= absint( $post_id ), 
					$type 		= 'event' 
				);
				/**
				 * Fires after all the quiz data is updated.
				 *
				 * @since 2.2.0
				 *
				 * @param int     $quiz_id         Quiz ID.
				 * @param int     $question_id     Question_id.
				 * @param array   $updated_scoring An array of updated audio score data.
				 * @param WP_Post $audio           WP_Post object for audio.
				 */
				do_action( 'ldavq_audio_all_quiz_data_updated', $quiz_id, $question_id, $updated_scoring, $audio );
			}
		}

		// End of functions.
	}
}
new LDAQZ_Admin_Audio_Edit();
