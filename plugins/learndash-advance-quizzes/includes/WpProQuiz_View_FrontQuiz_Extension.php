<?php

class WpProQuiz_View_FrontQuiz extends WpProQuiz_View_View {

	/**
	 * @var WpProQuiz_Model_Quiz
	 */
	public $quiz;

	private $_clozeTemp = array();
	private $kwf_Questions = array('kwf_blockly', 'kwf_h5p', 'kwf_python');
	private $_assessmetTemp = array();
	private $_shortcode_atts = array();
	public $global_positive_points = 0;

	public function set_shortcode_atts( $atts = array() ) {
		$this->_shortcode_atts = $atts;
	}

    	private function getFreeCorrect($data)
    	{

		$t = str_replace( "\r\n", "\n", $data->getAnswer() );
		$t = str_replace( "\r", "\n", $t );
		$t = explode( "\n", $t );

		foreach ( $t as $idx => $item ) {
			$item = trim( $item );
			if ( '' == $item ) {
				unset( $t[ $idx ] );
			} else {
				/** This filter is documented in includes/quiz/ld-quiz-pro.php */
				if ( apply_filters( 'learndash_quiz_question_free_answers_to_lowercase', true, $question ) ) {
					if ( function_exists( 'mb_strtolower' ) ) {
						$item = mb_strtolower( $item );
					} else {
						$item = strtolower( $item );
					}
				}
				$t[ $idx ] = $item;
			}
		}

		return array_values( $t );
	}
    function debug_log($var, $print=true, $show_execute_at=false) {
        ob_start();

        if($show_execute_at) {
            $bt = debug_backtrace();
            $caller = array_shift($bt);
            $execute_at = $caller['file'] . ':' . $caller['line'] . "\n";
            echo $execute_at;
        }

        if( $print ) {
            if( is_object($var) || is_array($var) ) {
                echo print_r($var, true);
            } else {
                echo $var;
            }
        } else {
            var_dump($var);
        }
        error_log(ob_get_clean());
    }

    /**
	 * Outputs the view.
	 *
	 * @since 4.2.1.2
	 *
	 * @param bool $preview Whether this is a preview. Defaults to false.
	 *
	 * @return void
	 */
	public function show( $preview = false ) {

		$question_count = count( $this->question );

		// Keep the saved order if needed.

		if ( is_user_logged_in() ) {
			$quiz_resume_enabled = (bool) learndash_get_setting(
				$this->quiz->getPostId(),
				'quiz_resume'
			);

			if ( true === $quiz_resume_enabled ) {
				$course_id = 0;
				if ( LearnDash_Settings_Section::get_section_setting( 'LearnDash_Settings_Courses_Builder', 'shared_steps' ) !== 'yes' ) {
					$course_id = learndash_get_setting( $this->quiz->getPostId(), 'course' );
					$course_id = absint( $course_id );
				}

				$quiz_resume_activity = LDLMS_User_Quiz_Resume::get_user_quiz_resume_activity(
					get_current_user_id(),
					$this->quiz->getPostId(),
					$course_id
				);

				if (
					is_a( $quiz_resume_activity, 'LDLMS_Model_Activity' ) &&
					property_exists( $quiz_resume_activity, 'activity_id' ) &&
					! empty( $quiz_resume_activity->activity_id )
				) {
					if ( ( property_exists( $quiz_resume_activity, 'activity_meta' ) ) && ( ! empty( $quiz_resume_activity->activity_meta ) ) ) {
						$quiz_resume_data = $quiz_resume_activity->activity_meta;

						if (
							isset( $quiz_resume_data['randomQuestions'] ) &&
							$quiz_resume_data['randomQuestions'] &&
							! empty( $quiz_resume_data['randomOrder'] ) &&
							count( $this->question ) > 0
						) {
							$question_post_id_pro_id_hash = [];
							foreach ( $this->question as $question ) {
								/** @var WpProQuiz_Model_Question $question Question. */
								$question_post_id_pro_id_hash[ $question->getId() ] = $question->getQuestionPostId();

								// If the Question has since been updated,
								// ensure we have a reference to the old Pro Quiz ID.
								if ( $question->getPreviousId() ) {
									$question_post_id_pro_id_hash[ $question->getPreviousId() ] = $question->getQuestionPostId();
								}
							}

							$questions = array();
							foreach ( $quiz_resume_data['randomOrder'] as $question_id ) {
								$question = $this->question[ $question_post_id_pro_id_hash[ $question_id ] ];

								$questions[ $question->getQuestionPostId() ] = $question;
							}
							$this->question = $questions;
						}
					}
				}
			}
		}

		$result = $this->quiz->getResultText();

		if ( ! $this->quiz->isResultGradeEnabled() ) {
			$result = array(
				'text'    => array( $result ),
				'prozent' => array( 0 ),
			);
		}

		$resultsProzent = wp_json_encode( $result['prozent'] );

		$quiz_meta = array(
			'quiz_pro_id'  => $this->quiz->getId(),
			'quiz_post_id' => $this->quiz->getPostId(),
		);

		?>
		<div class="wpProQuiz_content" id="wpProQuiz_<?php echo esc_attr( $this->quiz->getId() ); ?>" data-quiz-meta="<?php echo htmlspecialchars( wp_json_encode( $quiz_meta ) ); ?>">
			<div class="wpProQuiz_spinner" style="display:none">
				<div></div>
			</div>
			<?php

			if ( ! $this->quiz->isTitleHidden() ) {
				echo '<h2>', wp_kses_post( $this->quiz->getName() ), '</h2>';
			}

			LD_QuizPro::showQuizContent( $this->quiz->getID() );
			$this->showTimeLimitBox();
			$this->showCheckPageBox( $question_count );
			$this->showInfoPageBox();
			$this->showStartQuizBox();
			$this->showUserQuizStatisticsBox();
			$this->showLockBox();
			$this->showLoadQuizBox();
			$this->showStartOnlyRegisteredUserBox();
			$this->showPrerequisiteBox();
			$this->showResultBox( $result, $question_count );

			if ( $this->quiz->getToplistDataShowIn() == WpProQuiz_Model_Quiz::QUIZ_TOPLIST_SHOW_IN_BUTTON ) {
				$this->showToplistInButtonBox();
			}

			$this->showReviewBox( $question_count );
			$this->showQuizAnker();

			$quizData = $this->showQuizBox( $question_count );

			?>
		</div>
		<?php
		if ( $preview ) {
			add_action( 'admin_footer', array( $this, 'script_preview' ) );
		} else {
			add_action( 'wp_print_footer_scripts', array( $this, 'script' ), 999 );
		}

	}

	public function get_quiz_post_id($quiz_id){	
        $this->global_positive_points = floatval(get_post_meta($quiz_id, '_ld_retake_global_positive_points', true));
    }

	public function script_preview() {
		$this->script( true );
	}

	/**
	 * Outputs the question script.
	 *
	 * @param boolean $preview Whether the quiz is being previewed. Default false.
	 *
	 * @return void
	 */
	public function script( $preview = false ) {

		if ( ( isset( $this->_shortcode_atts['quiz_id'] ) ) && ( ! empty( $this->_shortcode_atts['quiz_id'] ) ) ) {
			$post = get_post( absint( $this->_shortcode_atts['quiz_id'] ) );
		} else {
			$post = get_queried_object();
		}

		if ( ( empty( $post ) ) || ( ! is_a( $post, 'WP_Post' ) ) ) {
			return;
		}

		$question_count = count( $this->question );

		$result = $this->quiz->getResultText();

		if ( ! $this->quiz->isResultGradeEnabled() ) {
			$result = array(
				'text'    => array( $result ),
				'prozent' => array( 0 ),
			);
		}

		$resultsProzent = wp_json_encode( $result['prozent'] );

		ob_start();
		$quiz_data = $this->showQuizBox( $question_count );
		ob_get_clean();

		foreach ( $quiz_data['json'] as $key => $value ) {
			foreach ( array( 'points', 'correct' ) as $key2 ) {
				unset( $quiz_data['json'][ $key ][ $key2 ] );
			}
		}
		$user_id = get_current_user_id();
		$bo      = $this->createOption( $preview );

		if ( ( isset( $this->_shortcode_atts['quiz_pro_id'] ) ) && ( ! empty( $this->_shortcode_atts['quiz_pro_id'] ) ) ) {
			$quiz_pro_id = absint( $this->_shortcode_atts['quiz_pro_id'] );
		} else {
			if ( 'sfwd-quiz' != @$post->post_type ) {
				$quiz_pro_id = $this->quiz->getId();
			}
		}

		if ( ( isset( $this->_shortcode_atts['quiz_id'] ) ) && ( ! empty( $this->_shortcode_atts['quiz_id'] ) ) ) {
			$quiz_post_id = absint( $this->_shortcode_atts['quiz_id'] );
		} else {
			if ( 'sfwd-quiz' != @$post->post_type ) {
				$quiz_post_id = learndash_get_quiz_id_by_pro_quiz_id( $quiz_pro_id );
			}
		}

		if ( ( isset( $quiz_post_id ) ) && ( ! empty( $quiz_post_id ) ) ) {
			$quiz_meta = get_post_meta( $quiz_post_id, '_sfwd-quiz', true );
		} else {
			$quiz_meta = array();
		}

		if ( ( isset( $quiz_meta['sfwd-quiz_passingpercentage'] ) ) && ( ! empty( $quiz_meta['sfwd-quiz_passingpercentage'] ) ) ) {
			$quiz_meta_sfwd_quiz_passingpercentage = floatval( $quiz_meta['sfwd-quiz_passingpercentage'] );
		} else {
			$quiz_meta_sfwd_quiz_passingpercentage = 0;
		}

		$ld_script_debug = 0;
		if ( isset( $_GET['LD_DEBUG'] ) ) {
			$ld_script_debug = true;
		}

		if ( ( isset( $this->_shortcode_atts['course_id'] ) ) && ( ! empty( $this->_shortcode_atts['course_id'] ) ) ) {
			$course_id = absint( $this->_shortcode_atts['course_id'] );
		} else {
			if ( LearnDash_Settings_Section::get_section_setting( 'LearnDash_Settings_Courses_Builder', 'shared_steps' ) !== 'yes' ) {
				$course_id = learndash_get_setting( $quiz_post_id, 'course' );
				$course_id = absint( $course_id );
			}
		}
		if ( empty( $course_id ) || is_null( $course_id ) ) {
			$course_id = 0;
		}

		// Lesson ID
		if ( ( isset( $this->_shortcode_atts['lesson_id'] ) ) && ( ! empty( $this->_shortcode_atts['lesson_id'] ) ) ) {
			$lesson_id = absint( $this->_shortcode_atts['lesson_id'] );
		} else {
			if ( ! empty( $course_id ) ) {
				$lesson_id = learndash_course_get_single_parent_step( $course_id, $quiz_post_id, 'sfwd-lessons' );
			}
		}
		if ( ( empty( $lesson_id ) ) || ( is_null( $lesson_id ) ) ) {
			$lesson_id = 0;
		}

		// Topic ID
		if ( ( isset( $this->_shortcode_atts['topic_id'] ) ) && ( ! empty( $this->_shortcode_atts['topic_id'] ) ) ) {
			$topic_id = absint( $this->_shortcode_atts['topic_id'] );
		} else {
			if ( ! empty( $course_id ) ) {
				$topic_id = learndash_course_get_single_parent_step( $course_id, $quiz_post_id, 'sfwd-topic' );
			}
		}
		if ( ( empty( $topic_id ) ) || ( is_null( $topic_id ) ) ) {
			$topic_id = 0;
		}

		$quiz_nonce = '';
		if ( ! empty( $user_id ) ) {
			$quiz_nonce = wp_create_nonce( 'sfwd-quiz-nonce-' . $quiz_post_id . '-' . $quiz_pro_id . '-' . $user_id );
		} else {
			$quiz_nonce = wp_create_nonce( 'sfwd-quiz-nonce-' . $quiz_post_id . '-' . $quiz_pro_id . '-0' );
		}

		$timelimitcookie = intval( $this->quiz->getTimeLimitCookie() );

		$quiz_resume_id                = 0;
		$quiz_resume_data              = array();
		$quiz_resume_enabled           = false;
		$quiz_resume_cookie_send_timer = LEARNDASH_QUIZ_RESUME_COOKIE_SEND_TIMER_MIN;
		$quiz_resume_cookie_expiration = 604800; // 7 days.
		$quiz_resume_quiz_started      = 0;

		if ( is_user_logged_in() ) {
			$quiz_resume_enabled = (bool) learndash_get_setting( $quiz_post_id, 'quiz_resume' );
			if ( true === $quiz_resume_enabled ) {
				$quiz_resume_cookie_send_timer = (int) learndash_get_setting( $quiz_post_id, 'quiz_resume_cookie_send_timer' );
				if ( LEARNDASH_QUIZ_RESUME_COOKIE_SEND_TIMER_MIN < $quiz_resume_cookie_send_timer ) {
					$quiz_resume_cookie_send_timer = LEARNDASH_QUIZ_RESUME_COOKIE_SEND_TIMER_MIN;
				}
				$quiz_resume_activity = LDLMS_User_Quiz_Resume::get_user_quiz_resume_activity( $user_id, $quiz_post_id, $course_id );
				if ( ( is_a( $quiz_resume_activity, 'LDLMS_Model_Activity' ) ) && ( property_exists( $quiz_resume_activity, 'activity_id' ) ) && ( ! empty( $quiz_resume_activity->activity_id ) ) ) {
					$quiz_resume_id = $quiz_resume_activity->activity_id;
					if ( ( property_exists( $quiz_resume_activity, 'activity_meta' ) ) && ( ! empty( $quiz_resume_activity->activity_meta ) ) ) {
						$quiz_resume_data = $quiz_resume_activity->activity_meta;
					}
					if ( ( property_exists( $quiz_resume_activity, 'activity_started' ) ) && ( ! empty( $quiz_resume_activity->activity_started ) ) ) {
						$quiz_resume_quiz_started = $quiz_resume_activity->activity_started;
					}
				}

				// Disable the legacy cookie save logic if quiz resume is enabled.
				$timelimitcookie = 0;
			}
		}

		$quiz_resume_data = learndash_prepare_quiz_resume_data_to_js( $quiz_resume_data );

		echo " <script type='text/javascript'>
		function load_wpProQuizFront" . esc_attr( $this->quiz->getId() ) . "() {
			jQuery('#wpProQuiz_" . esc_attr( $this->quiz->getId() ) . "').wpProQuizFront({
				course_id: " . (int) $course_id . ',
				lesson_id: ' . (int) $lesson_id . ',
				topic_id: ' . (int) $topic_id . ',
				quiz: ' . (int) $quiz_post_id . ',
				quizId: ' . (int) $this->quiz->getId() . ',
				mode: ' . (int) $this->quiz->getQuizModus() . ',
				globalPoints: ' . esc_attr( (string) learndash_format_course_points( $quiz_data['globalPoints'] ) ) . ',
				timelimit: ' . (int) $this->quiz->getTimeLimit() . ',
				timelimitcookie: ' . (int) $timelimitcookie . ',
				resultsGrade: ' . esc_attr( $resultsProzent ) . ',
				bo: ' . (int) $bo . ',
				passingpercentage: ' . (int) $quiz_meta_sfwd_quiz_passingpercentage . ',
				user_id: ' . (int) $user_id . ',
				qpp: ' . (int) $this->quiz->getQuestionsPerPage() . ',
				catPoints: ' . wp_json_encode( $quiz_data['catPoints'] ) . ',
				formPos: ' . (int) $this->quiz->getFormShowPosition() . ",
				essayUploading: '" . esc_html(
					SFWD_LMS::get_template(
						'learndash_quiz_messages',
						array(
							'quiz_post_id' => $this->quiz->getID(),
							'context'      => 'quiz_essay_uploading',
							'message'      => esc_html__( 'Uploading', 'learndash' ),
						)
					)
				) . "',
				essaySuccess: '" . esc_html(
					SFWD_LMS::get_template(
						'learndash_quiz_messages',
						array(
							'quiz_post_id' => $this->quiz->getID(),
							'context'      => 'quiz_essay_success',
							'message'      => esc_html__( 'Success', 'learndash' ),
						)
					)
				) . "',
				lbn: " . wp_json_encode(
					( $this->quiz->isShowReviewQuestion() && ! $this->quiz->isQuizSummaryHide() ) ? SFWD_LMS::get_template(
						'learndash_quiz_messages',
						array(
							'quiz_post_id' => $this->quiz->getID(),
							'context'      => 'quiz_quiz_summary_button_label',
							// translators: placeholder: Quiz.
							'message'      => sprintf( esc_html_x( '%s Summary', 'placeholder: Quiz', 'learndash' ), LearnDash_Custom_Label::get_label( 'quiz' ) ),
						)
					) : SFWD_LMS::get_template(
						'learndash_quiz_messages',
						array(
							'quiz_post_id' => $this->quiz->getID(),
							'context'      => 'quiz_finish_button_label',
							// translators: placeholder: Quiz.
							'message'      => sprintf( esc_html_x( 'Finish %s', 'placeholder: Quiz', 'learndash' ), LearnDash_Custom_Label::get_label( 'quiz' ) ),
						)
					)
				) . ',
				json: ' . wp_json_encode( $quiz_data['json'] ) . ',
				ld_script_debug: ' . (int) $ld_script_debug . ",
				quiz_nonce: '" . esc_attr( $quiz_nonce ) . "',
				scrollSensitivity: '" .
				/**
				 * Filters quiz scroll sensitivity.
				 *
				 * Used for Sort and Matrix question types.
				 *
				 * @since 3.5.1.1
				 *
				 * @param int $sensitivity  Default 10 of 20 max.
				 * @param int $quiz_post_id Quiz ID
				 * @param int $user_id      User ID
				 */
				(int) apply_filters( 'learndash_quiz_scroll_sensitivity', 10, $quiz_post_id, $user_id ) . "',
				scrollSpeed: '" .
				/**
				 * Filters quiz scroll speed.
				 *
				 * Used for Sort and Matrix question types.
				 *
				 * @since 3.5.1.1
				 *
				 * @param int $speed        Default 10 of 20 max.
				 * @param int $quiz_post_id Quiz ID
				 * @param int $user_id      User ID
				 */
				(int) apply_filters( 'learndash_quiz_scroll_speed', 10, $quiz_post_id, $user_id ) . "',
				quiz_resume_enabled:  '" .
				/**
				 * Filters quiz resume enabled
				 *
				 * @since 3.5.0
				 *
				 * @param int $quiz_resume_enabled Whether the quiz resume is enabled.
				 * @param int $quiz_post_id        Quiz ID
				 * @param int $user_id             User ID
				 */
				(int) apply_filters( 'learndash_quiz_resume_enabled', $quiz_resume_enabled, $quiz_post_id, $user_id ) . "',
				quiz_resume_id: '" . (int) $quiz_resume_id . "',
				quiz_resume_quiz_started: '" . (int) $quiz_resume_quiz_started . "',
				quiz_resume_data: '" .
				/**
				 * Filters quiz resume data sent to the front-end
				 *
				 * @since 3.5.0
				 *
				 * @param int $quiz_resume_data Saved data sent to the front-end.
				 * @param int $quiz_post_id     Quiz ID
				 * @param int $user_id          User ID
				 */
				wp_json_encode( apply_filters( 'learndash_quiz_resume_data', $quiz_resume_data, $quiz_post_id, $user_id ), JSON_HEX_APOS ) . "',
				quiz_resume_cookie_expiration: '" .
				/**
				 * Filters the quiz resume cookie expiration.
				 *
				 * @since 3.5.0
				 *
				 * @param int $quiz_resume_cookie_expiration Cookie expiration time in seconds.
				 * @param int $quiz_post_id     Quiz ID
				 * @param int $user_id          User ID
				 */
				(int) apply_filters( 'learndash_quiz_resume_cookie_expiration', $quiz_resume_cookie_expiration, $quiz_post_id, $user_id ) . "',
				quiz_resume_cookie_send_timer: '" .
				/**
				 * Filters interval quiz resume saves data to the server.
				 *
				 * @since 3.5.0
				 *
				 * @param int $quiz_resume_cookie_send_timer Interval data is sent to the server in miliseconds.
				 * @param int $quiz_post_id     Quiz ID
				 * @param int $user_id          User ID
				 */
				(int) apply_filters( 'learndash_quiz_resume_cookie_send_timer', $quiz_resume_cookie_send_timer, $quiz_post_id, $user_id ) . "',
			});
		}
		var loaded_wpProQuizFront" . (int) $this->quiz->getId() . ' = 0;
		jQuery( function($) {
			load_wpProQuizFront' . (int) $this->quiz->getId() . '();
			loaded_wpProQuizFront' . (int) $this->quiz->getId() . " = 1;
		});
		jQuery(window).on('load',function($) {
			if(loaded_wpProQuizFront" . (int) $this->quiz->getId() . ' == 0)
			load_wpProQuizFront' . (int) $this->quiz->getId() . '();
		});
		</script> ';
	}

	public function max_question_script() {
		$question_count = count( $this->question );

		$result = $this->quiz->getResultText();

		if ( ! $this->quiz->isResultGradeEnabled() ) {
			$result = array(
				'text'    => array( $result ),
				'prozent' => array( 0 )
			);
		}

		$resultsProzent = json_encode( $result['prozent'] );
		$user_id        = get_current_user_id();
		$bo             = $this->createOption( false );

		//global $post;
		$post = get_queried_object();

		if ( @$post->post_type != "sfwd-quiz" ) {
			$quiz_id      = $this->quiz->getId();
			$quiz_post_id = learndash_get_quiz_id_by_pro_quiz_id( $quiz_id );
		} else {
			$quiz_post_id = (empty($post->ID))? '0':$post->ID;

			$quiz_meta = get_post_meta( $quiz_post_id, '_sfwd-quiz', true );
		}

		if ((isset($quiz_meta['sfwd-quiz_passingpercentage'])) && (!empty($quiz_meta['sfwd-quiz_passingpercentage']))){
			$quiz_meta_sfwd_quiz_passingpercentage = intval($quiz_meta['sfwd-quiz_passingpercentage']);
		} else {
			$quiz_meta_sfwd_quiz_passingpercentage = 0;
		}

		$quiz_quizModus = $quiz_meta['sfwd-quiz_quizModus'];
		$quiz_quizModus_single_feedback = $quiz_meta['sfwd-quiz_quizModus_single_feedback'];

		// If the Quiz URL contains the query string parameter 'LD_DEBUG' to turn on debug output (console.log()) in the JS
		$ld_script_debug = 0;
		if (isset($_GET['LD_DEBUG'])) {
			$ld_script_debug = true;
		}

	        $course_id = learndash_get_course_id();
	        if ((empty($course_id)) || (is_null($course_id))) {
	            $course_id = 0;
	        }

	        // Lesson ID
	        $lesson_id = learndash_course_get_single_parent_step($course_id, $quiz_post_id, 'sfwd-lessons');
	        if ((empty($lesson_id)) || (is_null($lesson_id))) {
	            $lesson_id = 0;
	        }

	        // Topic ID
	        $topic_id = learndash_course_get_single_parent_step($course_id, $quiz_post_id, 'sfwd-topic');
	        if ((empty($topic_id)) || (is_null($topic_id))) {
	            $topic_id = 0;
	        }

		$quiz_nonce = '';
		if ( !empty( $user_id ) ) {
			$quiz_nonce = wp_create_nonce( 'sfwd-quiz-nonce-' . $quiz_post_id . '-'. $this->quiz->getId() .'-'. $user_id );
		} else {
			$quiz_nonce = wp_create_nonce( 'sfwd-quiz-nonce-' . $quiz_post_id . '-'. $this->quiz->getId() .'-'. '0' );
		}
		
		$message_context_001 = 'placeholder: Quiz';
		if(version_compare('3.2.0', LEARNDASH_VERSION) === 1) {
			$message_context_001 = 'Quiz Summary';
		}
		$message_context_002 = 'placeholder: Quiz';
		if(version_compare('3.2.0', LEARNDASH_VERSION) === 1) {
			$message_context_002 = 'Finish Quiz Button Label';
		}

		echo "<script type='text/javascript'>
		jQuery(document).ready(function($) {
			$('#wpProQuiz_" . $this->quiz->getId() . "').wpProQuizFront({
				course_id: ". $course_id .",
				lesson_id: ". $lesson_id .",
				topic_id: ". $topic_id .",
				quiz: " . $quiz_post_id . ",
				quizId: " . (int) $this->quiz->getId() . ",
				mode: " . (int) $this->quiz->getQuizModus() . ",
				timelimit: " . (int) $this->quiz->getTimeLimit() . ",
				timelimitcookie: " . intval($this->quiz->getTimeLimitCookie()) . ",
				resultsGrade: " . $resultsProzent . ",
				bo: " . $bo . ",
				passingpercentage: ". $quiz_meta_sfwd_quiz_passingpercentage .",
				user_id: " . $user_id . ",
				quiz_quizModus: '" . $quiz_quizModus . "',
				quiz_quizModus_single_feedback: '" . $quiz_quizModus_single_feedback . "',
				qpp: " . $this->quiz->getQuestionsPerPage() . ",
				formPos: " . (int) $this->quiz->getFormShowPosition() . ",
				ld_script_debug: ". $ld_script_debug .",
				quiz_nonce: '". $quiz_nonce ."',
				essayUploading: '" . SFWD_LMS::get_template(
					'learndash_quiz_messages',
					array(
						'quiz_post_id'	=>	$this->quiz->getID(),
						'context' 		=> 	'quiz_essay_uploading',
						'message' 		=> 	__('Uploading', 'learndash-advanced-quizzes' )
					)
				)  . "',
				essaySuccess: '" . SFWD_LMS::get_template(
					'learndash_quiz_messages',
					array(
						'quiz_post_id'	=>	$this->quiz->getID(),
						'context' 		=> 	'quiz_essay_success',
						'message' 		=> 	__('Success', 'learndash-advanced-quizzes' )
					)
				) . "',

				lbn: " . json_encode( ( $this->quiz->isShowReviewQuestion() && ! $this->quiz->isQuizSummaryHide() ) ?  SFWD_LMS::get_template(
						'learndash_quiz_messages',
						array(
							'quiz_post_id'	=>	$this->quiz->getID(),
							'context' 		=> 	'quiz_quiz_summary_button_label',
							'message' 		=> 	__( 'Quiz Summary', 'learndash-advanced-quizzes' )
						)
					) : SFWD_LMS::get_template(
						'learndash_quiz_messages',
						array(
							'quiz_post_id'	=>	$this->quiz->getID(),
							'context' 		=> 	'quiz_finish_button_label',
							'message' 		=> 	__( 'Finish Quiz', 'learndash-advanced-quizzes' )
						)
					)
				) . "
			});
		});
		</script>";
	}

	private function createOption( $preview ) {
		$bo = 0;

		$bo |= ( (int) $this->quiz->isAnswerRandom() ) << 0;
		$bo |= ( (int) $this->quiz->isQuestionRandom() ) << 1;
		$bo |= ( (int) $this->quiz->isDisabledAnswerMark() ) << 2;
		$bo |= ( (int) ( $this->quiz->isQuizRunOnce() || $this->quiz->isPrerequisite() || $this->quiz->isStartOnlyRegisteredUser() ) ) << 3;
		$bo |= ( (int) $preview ) << 4;
		$bo |= ( (int) get_option( 'wpProQuiz_corsActivated' ) ) << 5;
		$bo |= ( (int) $this->quiz->isToplistDataAddAutomatic() ) << 6;
		$bo |= ( (int) $this->quiz->isShowReviewQuestion() ) << 7;
		$bo |= ( (int) $this->quiz->isQuizSummaryHide() ) << 8;
		$bo |= ( (int) ( $this->quiz->isSkipQuestion() && $this->quiz->isShowReviewQuestion() ) ) << 9;
		$bo |= ( (int) $this->quiz->isAutostart() ) << 10;
		$bo |= ( (int) $this->quiz->isForcingQuestionSolve() ) << 11;
		$bo |= ( (int) $this->quiz->isHideQuestionPositionOverview() ) << 12;
		$bo |= ( (int) $this->quiz->isFormActivated() ) << 13;
		$bo |= ( (int) $this->quiz->isShowMaxQuestion() ) << 14;
		$bo |= ( (int) $this->quiz->isSortCategories() ) << 15;

		return $bo;
	}

	public function showMaxQuestion() {
		$question_count = count( $this->question );

		$result = $this->quiz->getResultText();

		if ( ! $this->quiz->isResultGradeEnabled() ) {
			$result = array(
				'text'    => array( $result ),
				'prozent' => array( 0 )
			);
		}

		$resultsProzent = json_encode( $result['prozent'] );

		?>
		<div class="wpProQuiz_content" id="wpProQuiz_<?php echo $this->quiz->getId(); ?>">
			<?php

			if ( ! $this->quiz->isTitleHidden() ) {
				echo '<h2>', $this->quiz->getName(), '</h2>';
			}

			LD_QuizPro::showQuizContent( $this->quiz->getID() );
			$this->showTimeLimitBox();
			$this->showCheckPageBox( $question_count );
			$this->showInfoPageBox();
			$this->showStartQuizBox();
			$this->showUserQuizStatisticsBox();
			$this->showLockBox();
			$this->showLoadQuizBox();
			$this->showStartOnlyRegisteredUserBox();
			$this->showPrerequisiteBox();
			$this->showResultBox( $result, $question_count );

			if ( $this->quiz->getToplistDataShowIn() == WpProQuiz_Model_Quiz::QUIZ_TOPLIST_SHOW_IN_BUTTON ) {
				$this->showToplistInButtonBox();
			}

			$this->showReviewBox( $question_count );
			$this->showQuizAnker();
			?>
		</div>
		<?php
		add_action( "wp_footer", array( $this, "max_question_script" ), 20 );
	}

	public function getQuizData() {
		ob_start();

		$quizData = $this->showQuizBox( count( $this->question ) );

		$quizData['content']  = ob_get_contents();
		$quizData['site_url'] = get_site_url();

		ob_end_clean();

		return $quizData;
	}

	private function showQuizAnker() {
		?>
		<div class="wpProQuiz_quizAnker" style="display: none;"></div>
		<?php
	}

	private function showAddToplist() {
		?>
		<div class="wpProQuiz_addToplist" style="display: none;">
			<?php /* ?><span style="font-weight: bold;"><?php esc_html_e( 'Your result has been entered into leaderboard', 'learndash-advanced-quizzes' ); ?></span><?php */ ?>
			<?php
				echo SFWD_LMS::get_template(
					'learndash_quiz_messages',
					array(
						'quiz_post_id'	=>	$this->quiz->getID(),
						'context' 		=> 	'quiz_toplist_results_message',
						'message' 		=> 	'<span style="font-weight: bold;">'. __( 'Would you like to submit your quiz result to the leaderboard?', 'learndash-advanced-quizzes' ) .'</span>'
					)
				);
			?>


    <div style="margin-top: 6px;">
        <div class="wpProQuiz_addToplistMessage" style="display: none;">
            <?php _e('Loading', 'learndash-advanced-quizzes');?></div>
        <div class="wpProQuiz_addBox">
            <div>
                <span>
                    <label>
                        <?php _e('Name', 'learndash-advanced-quizzes');?>: <input type="text"
                            placeholder="<?php _e('Name', 'learndash-advanced-quizzes');?>" name="wpProQuiz_toplistName"
                            maxlength="15" size="16" style="width: 150px;">
                    </label>
                    <label>
                        <?php _e('E-Mail', 'learndash-advanced-quizzes');?>: <input type="email"
                            placeholder="<?php _e('E-Mail', 'learndash-advanced-quizzes');?>"
                            name="wpProQuiz_toplistEmail" size="20" style="width: 150px;">
                    </label>
                </span>

                <div style="margin-top: 5px;">
                    <label>
                        <?php _e('Captcha', 'learndash-advanced-quizzes');?>: <input type="text"
                            name="wpProQuiz_captcha" size="8" style="width: 50px;">
                    </label>
                    <input type="hidden" name="wpProQuiz_captchaPrefix" value="0">
                    <img alt="captcha" src="" class="wpProQuiz_captchaImg" style="vertical-align: middle;">
                </div>
            </div>
            <input class="wpProQuiz_button2" type="submit" value="<?php _e('Send', 'learndash-advanced-quizzes');?>"
                name="wpProQuiz_toplistAdd">
        </div>
    </div>
</div>
<?php
}

    private function fetchCloze($answer_text)
    {
        preg_match_all('#\{(.*?)(?:\|(\d+))?(?:[\s]+)?\}#im', $answer_text, $matches, PREG_SET_ORDER);

        $data = array();

        foreach ($matches as $k => $v) {
            $text = $v[1];
            $points = !empty($v[2]) ? (int) $v[2] : 1;
            $rowText = $multiTextData = array();
            $len = array();

            if (preg_match_all('#\[(.*?)\]#im', $text, $multiTextMatches)) {
                foreach ($multiTextMatches[1] as $multiText) {
                    if (function_exists('mb_strtolower')) {
                        $x = mb_strtolower(trim(html_entity_decode($multiText, ENT_QUOTES)));
                    } else {
                        $x = strtolower(trim(html_entity_decode($multiText, ENT_QUOTES)));
                    }

                    $len[] = strlen($x);
                    $multiTextData[] = $x;
                    $rowText[] = $multiText;
                }
            } else {
                if (function_exists('mb_strtolower')) {
                    $x = mb_strtolower(trim(html_entity_decode($text, ENT_QUOTES)));
                } else {
                    $x = strtolower(trim(html_entity_decode($text, ENT_QUOTES)));
                }

                $len[] = strlen($x);
                $multiTextData[] = $x;
                $rowText[] = $text;
            }

            $a = '<span class="wpProQuiz_cloze"><input data-wordlen="' . max($len) . '" type="text" value=""> ';
            $a .= '<span class="wpProQuiz_clozeCorrect" style="display: none;"></span></span>';

            $data['correct'][] = $multiTextData;
            $data['points'][] = $points;
            $data['data'][] = $a;
        }

        $total_occurances = substr_count($cloze, '@@wpProQuizCloze');
        $cloze_answer = $answer_text;
        for ($i = 0; $i < $total_occurances; $i++) {
            $cloze_answer = preg_replace_callback('#@@wpProQuizCloze-' . $i . '@@#im', array(
                $this,
                'clozeCallback',
            ), $cloze_answer);
        }

        $data['replace'] = $cloze_answer;

        return $data;
    }

    private function clozeCallback($t)
    {
        $a = array_shift($this->_clozeTemp);

        return $a === null ? '' : $a;
    }

    private function fetchAssessment($answerText, $answerData)
    {

        $assessment_data = learndash_question_assessment_fetch_data($answerText, 0, 0);
        if ((isset($assessment_data['correct'])) && (is_array($assessment_data['correct'])) && (!empty($assessment_data['correct']))) {
            $user_ans_idx = absint($answerData[0]) - 1;

            $a = '';
            foreach ($assessment_data['correct'] as $ans_idx => $ans_label) {
                $a .= '<label><input type="radio" disabled="disabled" ' . checked($ans_idx, $user_ans_idx, false) . '>' . esc_html($ans_label) . '</label>';
            }

            $ans_idx = 0;
            $replace_key = '@@wpProQuizAssessment-' . $ans_idx . '@@';
            $assessment_data['data'][$replace_key] = $a;

            return learndash_question_assessment_prepare_output($assessment_data);
        }
    }

    // private function fetchAssessment( $answerText, $quizId, $questionId ) {
    //     preg_match_all( '#\{(.*?)\}#im', $answerText, $matches );

    //     $this->_assessmetTemp = array();
    //     $data                 = array();

    //     for ( $i = 0, $ci = count( $matches[1] ); $i < $ci; $i ++ ) {
    //         $match = $matches[1][ $i ];

    //         preg_match_all( '#\[([^\|\]]+)(?:\|(\d+))?\]#im', $match, $ms );

    //         $a = '';

    //         for ( $j = 0, $cj = count( $ms[1] ); $j < $cj; $j ++ ) {
    //             $v = $ms[1][ $j ];

    //             $a .= '<label>
    //                 <input type="radio" value="' . ( $j + 1 ) . '" name="question_' . $quizId . '_' . $questionId . '_' . $i . '" class="wpProQuiz_questionInput" data-index="' . $i . '">
    //                 ' . $v . '
    //             </label>';

    //         }

    //         $this->_assessmetTemp[] = $a;
    //     }

    //     $data['replace'] = preg_replace( '#\{(.*?)\}#im', '@@wpProQuizAssessment@@', $answerText );

    //     return $data;
    // }

    private function assessmentCallback($t)
    {
        $a = array_shift($this->_assessmetTemp);

        return $a === null ? '' : $a;
    }

    private function showFormBox()
    {
        $info = '<div class="wpProQuiz_invalidate">' . __('You must fill out this field.', 'learndash-advanced-quizzes') . '</div>';

        $validateText = array(
            WpProQuiz_Model_Form::FORM_TYPE_NUMBER => __('You must specify a number.', 'learndash-advanced-quizzes'),
            WpProQuiz_Model_Form::FORM_TYPE_TEXT => __('You must specify a text.', 'learndash-advanced-quizzes'),
            WpProQuiz_Model_Form::FORM_TYPE_EMAIL => __('You must specify an email address.', 'learndash-advanced-quizzes'),
            WpProQuiz_Model_Form::FORM_TYPE_DATE => __('You must specify a date.', 'learndash-advanced-quizzes'),
        );
        ?>
<div class="wpProQuiz_forms">
    <table>
        <tbody>

            <?php
        $index = 0;
        foreach ($this->forms as $form) {
            /* @var $form WpProQuiz_Model_Form */

            $id = 'forms_' . $this->quiz->getId() . '_' . $index++;
            $name = 'wpProQuiz_field_' . $form->getFormId();
            ?>
            <tr>
                <td>
                    <?php
            echo '<label for="' . $id . '">';
            echo esc_html($form->getFieldname());
            echo $form->isRequired() ? '<span class="wpProQuiz_required">*</span>' : '';
            echo '</label>';
            ?>
                </td>
                <td>

                    <?php
            switch ($form->getType()) {
                case WpProQuiz_Model_Form::FORM_TYPE_TEXT:
                case WpProQuiz_Model_Form::FORM_TYPE_EMAIL:
                case WpProQuiz_Model_Form::FORM_TYPE_NUMBER:
                    echo '<input name="' . $name . '" id="' . $id . '" type="text" ',
                    'data-required="' . (int) $form->isRequired() . '" data-type="' . $form->getType() . '" data-form_id="' . $form->getFormId() . '">';
                    break;
                case WpProQuiz_Model_Form::FORM_TYPE_TEXTAREA:
                    echo '<textarea rows="5" cols="20" name="' . $name . '" id="' . $id . '" ',
                    'data-required="' . (int) $form->isRequired() . '" data-type="' . $form->getType() . '" data-form_id="' . $form->getFormId() . '"></textarea>';
                    break;
                case WpProQuiz_Model_Form::FORM_TYPE_CHECKBOX:
                    echo '<input name="' . $name . '" id="' . $id . '" type="checkbox" value="1"',
                    'data-required="' . (int) $form->isRequired() . '" data-type="' . $form->getType() . '" data-form_id="' . $form->getFormId() . '">';
                    break;
                case WpProQuiz_Model_Form::FORM_TYPE_DATE:
                    echo '<div data-required="' . (int) $form->isRequired() . '" data-type="' . $form->getType() . '" class="wpProQuiz_formFields" data-form_id="' . $form->getFormId() . '">';
                    echo WpProQuiz_Helper_Until::getDatePicker(get_option('date_format', 'j. F Y'), $name);
                    echo '</div>';
                    break;
                case WpProQuiz_Model_Form::FORM_TYPE_RADIO:
                    echo '<div data-required="' . (int) $form->isRequired() . '" data-type="' . $form->getType() . '" class="wpProQuiz_formFields" data-form_id="' . $form->getFormId() . '">';

                    if ($form->getData() !== null) {
                        foreach ($form->getData() as $data) {
                            echo '<label>';
                            echo '<input name="' . $name . '" type="radio" value="' . esc_attr($data) . '"> ',
                            esc_html($data);
                            echo '</label> ';
                        }
                    }

                    echo '</div>';

                    break;
                case WpProQuiz_Model_Form::FORM_TYPE_SELECT:
                    if ($form->getData() !== null) {
                        echo '<select name="' . $name . '" id="' . $id . '" ',
                        'data-required="' . (int) $form->isRequired() . '" data-type="' . $form->getType() . '" data-form_id="' . $form->getFormId() . '">';
                        echo '<option value=""></option>';

                        foreach ($form->getData() as $data) {
                            echo '<option value="' . esc_attr($data) . '">', esc_html($data), '</option>';
                        }

                        echo '</select>';
                    }
                    break;
                case WpProQuiz_Model_Form::FORM_TYPE_YES_NO:
                    echo '<div data-required="' . (int) $form->isRequired() . '" data-type="' . $form->getType() . '" class="wpProQuiz_formFields" data-form_id="' . $form->getFormId() . '">';
                    echo '<label>';
                    echo '<input name="' . $name . '" type="radio" value="1"> ',
                    esc_html__('Yes', 'learndash-advanced-quizzes');
                    echo '</label> ';

                    echo '<label>';
                    echo '<input name="' . $name . '" type="radio" value="0"> ',
                    esc_html__('No', 'learndash-advanced-quizzes');
                    echo '</label> ';
                    echo '</div>';
                    break;
            }

            if (isset($validateText[$form->getType()])) {
                echo '<div class="wpProQuiz_invalidate">' . $validateText[$form->getType()] . '</div>';
            } else {
                echo '<div class="wpProQuiz_invalidate">' . __('You must fill out this field.', 'learndash-advanced-quizzes') . '</div>';
            }
            ?>
                </td>
            </tr>
            <?php }?>
        </tbody>
    </table>

</div>

<?php
}

    private function showLockBox()
    {
        ?>
<div style="display: none;" class="wpProQuiz_lock">
    <?php /* ?>
        <p>
        <?php echo sprintf( esc_html_x( 'You have already completed the %s before. Hence you can not start it again.', 'You have already completed the quiz before. Hence you can not start it again.', 'learndash-advanced-quizzes' ), learndash_get_custom_label_lower( 'quiz' ) ); ?>
        </p>
        <?php */?>
    <?php
$message_context_003 = 'placeholder: quiz';
        if (version_compare('3.2.0', LEARNDASH_VERSION) === 1) {
            $message_context_003 = 'You have already completed the quiz before. Hence you can not start it again.';
        }

        echo SFWD_LMS::get_template(
            'learndash_quiz_messages',
            array(
                'quiz_post_id' => $this->quiz->getID(),
                'context' => 'quiz_locked_message',
                'message' => '<p>' . __('You have already completed the quiz before. Hence you can not start it again.', 'learndash-advanced-quizzes') . '</p>',
            )
        );
        ?>
</div>
<?php
}

    private function showStartOnlyRegisteredUserBox()
    {
        ?>
<div style="display: none;" class="wpProQuiz_startOnlyRegisteredUser">
    <?php /* ?>
        <p>
        <?php echo sprintf( esc_html_x( 'You must sign in or sign up to start the %s.', 'You must sign in or sign up to start the quiz.', 'learndash-advanced-quizzes' ), learndash_get_custom_label_lower( 'quiz' ) ); ?>
        </p>
        <?php */?>
    <?php

        $message_context_004 = 'placeholder: quiz';
        if (version_compare('3.2.0', LEARNDASH_VERSION) === 1) {
            $message_context_004 = 'You must sign in or sign up to start the quiz.';
        }

        echo SFWD_LMS::get_template(
            'learndash_quiz_messages',
            array(
                'quiz_post_id' => $this->quiz->getID(),
                'context' => 'quiz_only_registered_user_message',
                'message' => '<p>' . __('You must sign in or sign up to start the quiz.', 'learndash-advanced-quizzes') . '</p>',
            )
        );
        ?>
</div>
<?php
}

    private function showPrerequisiteBox()
    {
        ?>
<div style="display: none;" class="wpProQuiz_prerequisite">
    <?php /* ?>
        <p>
        <?php echo sprintf( esc_html_x( "You have to pass the previous Module's %s in order to start this %s", "You have to pass the previous Module's Quiz in order to start this Quiz", 'learndash-advanced-quizzes' ), learndash_get_custom_label_lower( 'quiz' ), learndash_get_custom_label_lower( 'quiz' ) ); ?>
        <span></span>
        </p>
        <?php */?>
    <?php
echo SFWD_LMS::get_template(
            'learndash_quiz_messages',
            array(
                'quiz_post_id' => $this->quiz->getID(),
                'context' => 'quiz_prerequisite_message',
                'message' => '<p>' . __("You must first complete the following:", 'learndash-advanced-quizzes') . ' <span></span></p>',
            )
        );
        ?>
</div>
<?php
}

    private function showCheckPageBox($questionCount)
    {

        $message_context_001 = 'placeholder: Quiz';
        if (version_compare('3.2.0', LEARNDASH_VERSION) === 1) {
            $message_context_001 = 'Quiz Summary';
        }

        ?>
<div class="wpProQuiz_checkPage" style="display: none;">
    <h4 class="wpProQuiz_header"><?php
echo SFWD_LMS::get_template(
            'learndash_quiz_messages',
            array(
                'quiz_post_id' => $this->quiz->getID(),
                'context' => 'quiz_quiz_summary_header',
                'message' => __('Quiz Summary', 'learndash-advanced-quizzes'),
            )
        );
        ?></h4>
    <?php /* ?>
        <p>
        <?php printf( esc_html__( '%s of %s questions completed', 'learndash-advanced-quizzes' ), '<span>0</span>', $questionCount ); ?>
        </p>
        <?php */?>
    <?php
        echo '<p>'.html_entity_decode(sprintf(__("<span>0</span> of %d questions completed", 'learndash-advanced-quizzes'), $questionCount )).'</p>';
    ?>
    <p><?php _e('Questions', 'learndash-advanced-quizzes');?>:</p>

    <div class="wpProQuiz_reviewSummary"></div>

    <?php
if ($this->quiz->isFormActivated() && $this->quiz->getFormShowPosition() == WpProQuiz_Model_Quiz::QUIZ_FORM_POSITION_END
            && ($this->quiz->isShowReviewQuestion() && !$this->quiz->isQuizSummaryHide())
        ) {

            ?>
    <h4 class="wpProQuiz_header"><?php _e('Information', 'learndash-advanced-quizzes');?></h4>
    <?php
$this->showFormBox();
        }

        ?>

    <input type="button" name="endQuizSummary" value="<?php

        $message_context_002 = 'placeholder: Quiz';
        if (version_compare('3.2.0', LEARNDASH_VERSION) === 1) {
            $message_context_002 = 'Finish Quiz Button Label';
        }

        echo esc_html(SFWD_LMS::get_template(
            'learndash_quiz_messages',
            array(
                'quiz_post_id' => $this->quiz->getID(),
                'context' => 'quiz_finish_button_label',
                'message' => __('Finish Quiz', 'learndash-advanced-quizzes'),
            )
        ));
        ?>" class="wpProQuiz_button">
</div>
<?php
}

    private function showInfoPageBox()
    {
        ?>
<div class="wpProQuiz_infopage" style="display: none;">
    <h4><?php _e('Information', 'learndash-advanced-quizzes');?></h4>

    <?php
if ($this->quiz->isFormActivated() && $this->quiz->getFormShowPosition() == WpProQuiz_Model_Quiz::QUIZ_FORM_POSITION_END
            && (!$this->quiz->isShowReviewQuestion() || $this->quiz->isQuizSummaryHide())
        ) {
            $this->showFormBox();
        }

        ?>

    <input type="button" name="endInfopage" value="<?php

        $message_context_002 = 'placeholder: Quiz';
        if (version_compare('3.2.0', LEARNDASH_VERSION) === 1) {
            $message_context_002 = 'Finish Quiz Button Label';
        }

        echo esc_html(SFWD_LMS::get_template(
            'learndash_quiz_messages',
            array(
                'quiz_post_id' => $this->quiz->getID(),
                'context' => 'quiz_finish_button_label',
                'message' => __('Finish Quiz', 'learndash-advanced-quizzes'),
            )
        ));

        ?>" class="wpProQuiz_button">
</div>
<?php
}

    private function showStartQuizBox()
    {
        ?>
<div class="wpProQuiz_text">

    <?php
if ($this->quiz->isFormActivated() && $this->quiz->getFormShowPosition() == WpProQuiz_Model_Quiz::QUIZ_FORM_POSITION_START) {
            $this->showFormBox();
        }
        ?>

    <div>
        <input class="wpProQuiz_button" type="button" value="<?php

        $message_context = 'placeholder: Quiz';
        if (version_compare('3.2.0', LEARNDASH_VERSION) === 1) {
            $message_context = 'Start Quiz Button Label';
        }

        echo esc_html(SFWD_LMS::get_template(
            'learndash_quiz_messages',
            array(
                'quiz_post_id' => $this->quiz->getID(),
                'context' => 'quiz_start_button_label',
                'message' => __('Start Quiz', 'learndash-advanced-quizzes'),
            )
        ));
        ?>" name="startQuiz">
    </div>
</div>
<?php
}

    private function showUserQuizStatisticsBox()
    {

        // For now don't use.
        return;

        global $post;
        
        if (current_user_can('wpProQuiz_show_statistics')) {
            $user_quizzes = get_user_meta(get_current_user_id(), '_sfwd-quizzes', true);
            //error_log('user_quizzes<pre>'. print_r($user_quizzes, true) .'</pre>');
            if (!empty($user_quizzes)) {
                //krsort($user_quizzes);
                $user_quizzes = array_reverse($user_quizzes);
                //error_log('sorted: user_quizzes<pre>'. print_r($user_quizzes, true) .'</pre>');

                foreach ($user_quizzes as $user_quiz_idx => $user_quiz) {
                    if ((isset($user_quiz['quiz'])) && ($user_quiz['quiz'] == $post->ID)) {
                        if ((isset($user_quiz['pro_quizid'])) && ($user_quiz['pro_quizid'] == $this->quiz->getID())) {
                            if ((isset($user_quiz['statistic_ref_id'])) && (!empty($user_quiz['statistic_ref_id']))) {
                                //error_log('found idx['. $user_quiz_idx .']');
                                ?>
<div class="wpProQuiz_text">
    <div>
        <input class="wpProQuiz_button" type="button" value="<?php
//echo sprintf( esc_html_x( 'View %s Statistics', 'Start Quiz Statistics Button Label', 'learndash-advanced-quizzes' ), LearnDash_Custom_Label::get_label( 'quiz' ) );
                                $message_context_005 = 'placeholder: Quiz';
                                if (version_compare('3.2.0', LEARNDASH_VERSION) === 1) {
                                    $message_context_005 = 'Start Quiz Statistics Button Label';
                                }

                                echo esc_html(SFWD_LMS::get_template(
                                    'learndash_quiz_messages',
                                    array(
                                        'quiz_post_id' => $this->quiz->getID(),
                                        'context' => 'quiz_view_statistics_button_label',
                                        'message' => __('View Quiz Statistics', 'learndash-advanced-quizzes'),
                                    )
                                ));

                                ?>" name="viewUserQuizStatistics" data-quiz_id="<?php echo $user_quiz['pro_quizid'] ?>"
            data-ref_id="<?php echo intval($user_quiz['statistic_ref_id']) ?>" />

    </div>
</div>
<?php
LD_QuizPro::showModalWindow();
                                return;
                            }
                        }
                    }
                }
            }
        }
    }

    private function showTimeLimitBox()
    {
        ?>
<div style="display: none;" class="wpProQuiz_time_limit">
    <div class="time">
        <?php
echo SFWD_LMS::get_template(
            'learndash_quiz_messages',
            array(
                'quiz_post_id' => $this->quiz->getID(),
                'context' => 'quiz_quiz_time_limit_message',
                'message' => __('Time limit', 'learndash-advanced-quizzes') . ': <span>0</span>',
            )
        );
        ?>
    </div>
    <div class="wpProQuiz_progress"></div>
</div>
<?php
}

    public function showReviewBox($questionCount)
    {
        echo SFWD_LMS::get_template( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Need to output HTML.
            'quiz/partials/show_quiz_review_box.php',
            array(
                'quiz_view' => $this,
                'quiz' => $this->quiz,
                'shortcode_atts' => $this->_shortcode_atts,
                'question_count' => $questionCount,
            )
        );
    }

    public function showReviewQuestions($questionCount)
    {
        echo SFWD_LMS::get_template( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Need to output HTML.
            'quiz/partials/show_quiz_review_questions.php',
            array(
                'quiz_view' => $this,
                'quiz' => $this->quiz,
                'shortcode_atts' => $this->_shortcode_atts,
                'question_count' => $questionCount,
            )
        );
    }
    public function showReviewLegend()
    {
        echo SFWD_LMS::get_template( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Need to output HTML.
            'quiz/partials/show_quiz_review_legend.php',
            array(
                'quiz_view' => $this,
                'quiz' => $this->quiz,
                'shortcode_atts' => $this->_shortcode_atts,
            )
        );
    }
    public function showReviewButtons()
    {
        echo SFWD_LMS::get_template( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Need to output HTML.
            'quiz/partials/show_quiz_review_buttons.php',
            array(
                'quiz_view' => $this,
                'quiz' => $this->quiz,
                'shortcode_atts' => $this->_shortcode_atts,
            )
        );
    }
    private function showResultBox($result, $questionCount)
    {
        $question_count = $questionCount;
        ?>
<div style="display: none;" class="wpProQuiz_sending">
    <h4 class="wpProQuiz_header"><?php _e('Results', 'learndash-advanced-quizzes');?></h4>

    <p>

    <div><?php
        $message_context_006 = 'placeholder: Quiz';
        if (version_compare('3.2.0', LEARNDASH_VERSION) === 1) {
            $message_context_006 = 'Quiz complete. Results are being recorded.';
        }
        echo SFWD_LMS::get_template(
            'learndash_quiz_messages',
            array(
                'quiz_post_id' => $this->quiz->getID(),
                'context' => 'quiz_complete_message',
                'message' => __("Quiz complete. Results are being recorded.", 'learndash-advanced-quizzes'),
            )
        );
        ?></div>
    <div>
        <dd class="course_progress">
            <div class="course_progress_blue sending_progress_bar" style="width: 0%;">
            </div>
        </dd>
    </div>
    </p>
</div>

<div style="display: none;" class="wpProQuiz_results">
    <h4 class="wpProQuiz_header"><?php _e('Results', 'learndash-advanced-quizzes');?></h4>

    <?php if ( ! $this->quiz->isHideResultCorrectQuestion() ) {
		//echo '<p>' . sprintf( esc_html_x( '%1$s of %2$s Questions answered correctly', 'placeholder: correct answer, question count, questions', 'learndash-advanced-quizzes' ), '<span class="wpProQuiz_correct_answer">0</span>', '<span>' . $question_count . '</span>', learndash_get_custom_label( 'questions' ) ) . '</p>';
        echo '<p>' . html_entity_decode(sprintf(__("<span class='wpProQuiz_correct_answer'>0</span> of <span>%s</span> Questions answered correctly", 'learndash-advanced-quizzes'),$question_count )). '</p>';
        
	}

    if (!$this->quiz->isHideResultQuizTime()) {?>
        <p class="wpProQuiz_quiz_time">
            <?php
                echo html_entity_decode( __( 'Your time: <span></span>', 'learndash-advanced-quizzes' ));
            ?>
        </p>
    <?php }?>

    <p class="wpProQuiz_time_limit_expired" style="display: none;">
        <?php
            echo SFWD_LMS::get_template(
            'learndash_quiz_messages',
            array(
                'quiz_post_id' => $this->quiz->getID(),
                'context' => 'quiz_time_has_elapsed_message',
                'message' => esc_html__('Time has elapsed', 'learndash-advanced-quizzes'),
            )
        );
        ?>
    </p>

    <?php if (!$this->quiz->isHideResultPoints()) {?>
    <p class="wpProQuiz_points">
        <?php
            echo html_entity_decode(__("You have reached <span>0</span> of <span>0</span> point(s), <span>0</span>", 'learndash-advanced-quizzes'));
        ?>
    </p>
    <p class="wpProQuiz_graded_points" style="display: none;">
        <?php
            $message_context_0012 = 'placeholders:';
            if (version_compare('3.2.0', LEARNDASH_VERSION) === 1) {
                $message_context_0012 = 'placeholder:';
            }

            echo SFWD_LMS::get_template(
                'learndash_quiz_messages',
                array(
                    'quiz_post_id' => $this->quiz->getID(),
                    'context' => 'quiz_earned_points_message',
                    'message' => sprintf(esc_html_x('Earned Point(s): %s of %s, (%s)', $message_context_0012 . ' points earned, points total, points percentage', 'learndash-advanced-quizzes'), '<span>0</span>', '<span>0</span>', '<span>0</span>'),
                    'placeholders' => array('0', '0', '0'),
                )
            );
            ?><br />
        <?php
	   $message_context_0012 = 'placeholders:';
            if (version_compare('3.2.0', LEARNDASH_VERSION) === 1) {
                $message_context_0012 = 'placeholder:';
            }

            echo SFWD_LMS::get_template(
                'learndash_quiz_messages',
                array(
                    'quiz_post_id' => $this->quiz->getID(),
                    'context' => 'quiz_essay_possible_points_message',
                    'message' => sprintf(esc_html_x('%s Audio(s)/Essay(s) Pending (Possible Point(s): %s)', $message_context_0012 . ' number of essays, possible points ', 'learndash-advanced-quizzes'), '<span>0</span>', '<span>0</span>'),
                    'placeholders' => array('0', '0'),
                )
            );
            ?><br />
    </p>
    <?php }?>

    <?php if (is_user_logged_in()) {?>
    <p class="wpProQuiz_certificate" style="display: none ;">
        <?php echo LD_QuizPro::certificate_link("", $this->quiz); ?>
    </p>
    <?php echo LD_QuizPro::certificate_details($this->quiz); ?>
    <?php }?>

    <?php if ($this->quiz->isShowAverageResult()) {?>
    <div class="wpProQuiz_resultTable">
        <table>
            <tbody>
                <tr>
                    <td class="wpProQuiz_resultName">
                        <?php
                            echo SFWD_LMS::get_template(
                                'learndash_quiz_messages',
                                array(
                                    'quiz_post_id' => $this->quiz->getID(),
                                    'context' => 'quiz_average_score_message',
                                    'message' => __('Average score', 'learndash-advanced-quizzes'),
                                )
                            );
                        ?>
                    </td>
                    <td class="wpProQuiz_resultValue wpProQuiz_resultValue_AvgScore">
                        <div class="progress-meter" style="background-color: #6CA54C;">&nbsp;</div>
                        <span class="progress-number">&nbsp;</span>
                    </td>
                </tr>
                <tr>
                <td class="wpProQuiz_resultName"><?php
                echo SFWD_LMS::get_template(
                    'learndash_quiz_messages',
                    array(
                        'quiz_post_id' => $this->quiz->getID(),
                        'context' => 'quiz_your_score_message',
                        'message' => __('Your score', 'learndash-advanced-quizzes'),
                    )
                );
                ?></td>
                    <td class="wpProQuiz_resultValue wpProQuiz_resultValue_YourScore">
                        <div class="progress-meter">&nbsp;</div>
                        <span class="progress-number">&nbsp;</span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <?php }?>

    <div class="wpProQuiz_catOverview" <?php $this->isDisplayNone($this->quiz->isShowCategoryScore());?>>
        <h4><?php
        echo SFWD_LMS::get_template(
            'learndash_quiz_messages',
            array(
                'quiz_post_id' => $this->quiz->getID(),
                'context' => 'learndash_categories_header',
                'message' => __('Categories', 'learndash-advanced-quizzes'),
            )
        );
        ?></h4>

        <div style="margin-top: 10px;">
            <ol>
                <?php foreach ($this->category as $cat) {
            if (!$cat->getCategoryId()) {
                $cat->setCategoryName(
                    SFWD_LMS::get_template(
                        'learndash_quiz_messages',
                        array(
                            'quiz_post_id' => $this->quiz->getID(),
                            'context' => 'learndash_not_categorized_messages',
                            'message' => __('Not categorized', 'learndash-advanced-quizzes'),
                        )
                    )
                );
            }
            ?>
                <li data-category_id="<?php echo $cat->getCategoryId(); ?>">
                    <span class="wpProQuiz_catName"><?php echo $cat->getCategoryName(); ?></span>
                    <span class="wpProQuiz_catPercent">0%</span>
                </li>
                <?php }?>
            </ol>
        </div>
    </div>
    <div>
        <ul class="wpProQuiz_resultsList">
            <?php foreach ($result['text'] as $resultText) {?>
            <li style="display: none;">
                <div>
                    <?php echo do_shortcode(apply_filters('comment_text', $resultText, null, null)); ?>
                    <?php //echo do_shortcode( apply_filters( 'the_content', $resultText, null, null ) ); ?>
                </div>
            </li>
            <?php }?>
        </ul>
    </div>
    <?php
	if ($this->quiz->isToplistActivated()) {
            if ($this->quiz->getToplistDataShowIn() == WpProQuiz_Model_Quiz::QUIZ_TOPLIST_SHOW_IN_NORMAL) {
                echo do_shortcode('[LDAdvQuiz_toplist ' . $this->quiz->getId() . ' q="true"]');
            }

            $this->showAddToplist();
        }
        ?>
    <div class="ld-quiz-actions" style="margin: 10px 0px;">
        <?php
	/**
         *    See snippet https://bitbucket.org/snippets/learndash/nMk9a
         * @since 2.3.0.2
         */
        $show_quiz_continue_buttom_on_fail = apply_filters('show_quiz_continue_buttom_on_fail', false, learndash_get_quiz_id_by_pro_quiz_id($this->quiz->getId()));
        ?>
        <div
            class='quiz_continue_link<?php if ($show_quiz_continue_buttom_on_fail == true) {echo ' show_quiz_continue_buttom_on_fail';}?>'>

        </div>
        <?php if (!$this->quiz->isBtnRestartQuizHidden()) {
            $message_context_007 = 'placeholder: Quiz';
            if (version_compare('3.2.0', LEARNDASH_VERSION) === 1) {
                $message_context_007 = 'Restart Quiz Button Label';
            }
            ?>
        <input class="wpProQuiz_button wpProQuiz_button_restartQuiz" type="button" name="restartQuiz" value="<?php
echo esc_html(SFWD_LMS::get_template(
                'learndash_quiz_messages',
                array(
                    'quiz_post_id' => $this->quiz->getID(),
                    'context' => 'quiz_restart_button_label',
                    'message' => __('Restart Quiz', 'learndash-advanced-quizzes'),
                )
            ));
            ?>">
        <?php }
        if (!$this->quiz->isBtnViewQuestionHidden()) {
            $message_context_008 = 'placeholder: Quiz';
            if (version_compare('3.2.0', LEARNDASH_VERSION) === 1) {
                $message_context_008 = 'View Questions Button Label';
            }
            ?>
        <input class="wpProQuiz_button wpProQuiz_button_reShowQuestion" type="button" name="reShowQuestion" value="<?php
echo esc_html(SFWD_LMS::get_template(
                'learndash_quiz_messages',
                array(
                    'quiz_post_id' => $this->quiz->getID(),
                    'context' => 'quiz_view_questions_button_label',
                    'message' => __('View Questions', 'learndash-advanced-quizzes'),
                )
            ));
            ?>">
        <?php }?>
        <?php if ($this->quiz->isToplistActivated() && $this->quiz->getToplistDataShowIn() == WpProQuiz_Model_Quiz::QUIZ_TOPLIST_SHOW_IN_BUTTON) {?>
        <input class="wpProQuiz_button" type="button" name="showToplist" value="<?php
echo esc_html(SFWD_LMS::get_template(
            'learndash_quiz_messages',
            array(
                'quiz_post_id' => $this->quiz->getID(),
                'context' => 'quiz_show_leaderboard_button_label',
                'message' => __('Show leaderboard', 'learndash-advanced-quizzes'),
            )
        ));
            ?>">
        <?php }?>
    </div>
</div>
<?php
}

    private function showToplistInButtonBox()
    {
        ?>
		<div class="wpProQuiz_toplistShowInButton" style="display: none;">
		    <?php echo do_shortcode('[LDAdvQuiz_toplist ' . $this->quiz->getId() . ' q="true"]'); ?>
		</div>
	<?php
}

    public function showQuizBox($questionCount)
    {
        $globalPoints = 0;
        $user_id = get_current_user_id();
        $json = array();
        $catPoints = array();

        $saved_data = get_user_meta($user_id, '_ld_advanced_quiz_saved_data', true);
        $is_saved_data = false;
        if (is_array($saved_data) && count($saved_data) > 0 && array_key_exists($this->quiz->getID(), $saved_data)) {
            if (is_array($saved_data[$this->quiz->getID()]) && count($saved_data[$this->quiz->getID()]) > 0) {
                $is_saved_data = true;
            }
        }

        if ((isset($this->_shortcode_atts['quiz_pro_id'])) && (!empty($this->_shortcode_atts['quiz_pro_id']))) {
            $quiz_pro_id = absint($this->_shortcode_atts['quiz_pro_id']);
        } else {
            if ('sfwd-quiz' != @$post->post_type) {
                $quiz_pro_id = $this->quiz->getId();
            }
        }

		if ( ( isset( $this->_shortcode_atts['quiz_id'] ) ) && ( ! empty( $this->_shortcode_atts['quiz_id'] ) ) ) {
			$quiz_post_id = absint( $this->_shortcode_atts['quiz_id'] );
		} else {
			if ( 'sfwd-quiz' != @$post->post_type ) {
				$quiz_post_id = learndash_get_quiz_id_by_pro_quiz_id( $quiz_pro_id );
			}
		}
		$this->get_quiz_post_id($quiz_post_id);

		$ld_advanced_question_time_limit	= get_option( "ld_advanced_question_time_limit", '' ); //Added by webxity
		$ld_advanced_save_as_next			= get_option( "ld_advanced_save_as_next", true ); //Added by webxity
		?>
		<div style="display: none;" class="wpProQuiz_quiz blockly_quiz">
			<input type="hidden" name="ld_advanced_question_time_limit" id="ld_advanced_question_time_limit" value="<?php echo $ld_advanced_question_time_limit;?>" /><!--Added by webxity-->
			<input type="hidden" name="ld_advanced_save_as_next" id="ld_advanced_save_as_next" value="<?php echo $ld_advanced_save_as_next;?>" /><!--Added by webxity-->
			<!--Added by webxity-->
			<div class="wp_pro_quiz_message" style="display:none;"></div>
			<?php 
				$ld_advanced_save_resume_quiz   = get_option( "ld_advanced_save_resume_quiz", true );  
				if( trim( $ld_advanced_save_resume_quiz ) == 'yes' ) { 
			?> 
			<div class="ld-advance-saveresume-box">
				<?php if( $ld_advanced_save_as_next != 'yes' ) { ?>
					<input type="button" name="save" value="<?php
						$quiz_post_id = $this->quiz->getID();
						/**
						 * Filter to change button text
						 */
						$quiz_save_button_label = apply_filters('wn_ld_advanced_quizzes_save_button_label', __( 'Save Quiz Progress', 'learndash-advanced-quizzes' ), $quiz_post_id);

						echo esc_html( SFWD_LMS::get_template(
							'learndash_quiz_messages',
							array(
								'quiz_post_id'	=>	$quiz_post_id,
								'context' 		=> 	'quiz_save_button_label',
								'message' 		=> 	$quiz_save_button_label
								)
							)
						)
						?>" class="wpProQuiz_button wpProQuiz_QuestionButton ld_advance_quiz_save" style="float: right; margin-right:3px ">
				<?php } ?>
					<input type="button" name="resume" value="<?php
					$quiz_post_id = $this->quiz->getID();
					/**
					 * Filter to change button text
					 */
                    $quiz_resume_button_label_text = __( 'Resume', 'learndash-advanced-quizzes' );
					$quiz_resume_button_label = apply_filters('wn_ld_advanced_quizzes_resume_button_label', $quiz_resume_button_label_text, $quiz_post_id);

					echo esc_html( SFWD_LMS::get_template(
						'learndash_quiz_messages',
						array(
								'quiz_post_id'	=>	$quiz_post_id,
								'context' 		=> 	'quiz_resume_button_label',
								'message' 		=> 	$quiz_resume_button_label
							)
						)
					)
					?>" class="wpProQuiz_button wpProQuiz_QuestionButton ld_advance_quiz_resume" style="float: right; margin-right:3px;<?php echo $is_saved_data?'display:block;':'display:none;';?> ">
			</div>
			<?php
				}
			?>
			<!--End Added by webxity-->
			<ol class="wpProQuiz_list">
				<?php
        $index = 0;
        $swipe_index = 0;
        $ld_advanced_global_time_limit = get_post_meta(learndash_get_quiz_id_by_pro_quiz_id($this->quiz->getID()), '_ld_aq_global_question_time_limit', true);
        // $this->debug_log('$ld_advanced_global_time_limit 1111');
        // $this->debug_log($ld_advanced_global_time_limit);
        // $this->debug_log('$quiz_post_id 1111');
        // $this->debug_log(learndash_get_quiz_id_by_pro_quiz_id($this->quiz->getID()));
        $ld_advanced_global_time_limit = (isset($ld_advanced_global_time_limit) && $ld_advanced_global_time_limit != 0 && $ld_advanced_global_time_limit != '') ? $ld_advanced_global_time_limit : 0;
        
        foreach ($this->question as $question) {
            
            $index++;
            $answerArray = $question->getAnswerData();
            if ($question->isAnswerPointsActivated()) {
                switch ($question->getAnswerType()) {
                    case "kwf_blockly":
                        break;
                    case "kwf_h5p":
                        break;
                    case "laq_calculated_formula":
                        $formula_questions = get_post_meta($question->getQuestionPostId(), '_ld_advanced_calculated_formula_questions', true);
                        $points_value = 0;
                        foreach ($formula_questions as $item) {
                            if (0 < floatval($item['points'])) {
                                $points_value += floatval($item['points']);
                            }

                        }
                        $question->setPoints($points_value);
                        break;
                    case "laq_swipe_questions":
                        $questions = get_post_meta($question->getQuestionPostId(), '_ld_advanced_swipe_questions', true);
                        $points_value = 0;
                        foreach ($questions as $item) {
                            if (0 < floatval($item['points'])) {
                                $points_value += floatval($item['points']);
                            }

                        }
                        $question->setPoints($points_value);
                        break;
                    case "laq_jumbled_sentence":
                        $options = get_post_meta($question->getQuestionPostId(), '_ld_advanced_jumbled_options', true);
                        $jumbled_question = get_post_meta($question->getQuestionPostId(), '_ld_advanced_jumbled_question', true);

                        $points_value = 0;
                        foreach ($options as $item) {
                            if (0 < floatval($item['points'])) {

                                if (isset($item['pts_for_each_usage']) && $item['pts_for_each_usage'] == 'yes') {
                                    $used_dropdowns_of_a_type = substr_count($jumbled_question, '[' . $item['code'] . ']');
                                    if (intval($used_dropdowns_of_a_type) > 0) {
                                        $opt_points = floatval($item['points']);
                                    } else {
                                        $opt_points = 0;
                                    }

                                } else {
                                    $used_dropdowns_of_a_type = substr_count($jumbled_question, '[' . $item['code'] . ']');
                                    $opt_points = (floatval($item['points']) * $used_dropdowns_of_a_type);
                                }

                                $points_value += $opt_points;
                            }
                        }

                        $question->setPoints($points_value);

                        break;
                    case "laq_jumble_dnd_sentence":
                        $options = get_post_meta($question->getQuestionPostId(), '_ld_advanced_jumbled_options', true);
                        $jumbled_question = get_post_meta($question->getQuestionPostId(), '_ld_advanced_jumbled_question', true);

                        $points_value = 0;
                        foreach ($options as $item) {
                            if (0 < floatval($item['points'])) {

                                if (isset($item['pts_for_each_usage']) && $item['pts_for_each_usage'] == 'yes') {
                                    $used_dropdowns_of_a_type = substr_count($jumbled_question, '[' . $item['code'] . ']');
                                    if (intval($used_dropdowns_of_a_type) > 0) {
                                        $opt_points = floatval($item['points']);
                                    } else {
                                        $opt_points = 0;
                                    }

                                } else {
                                    $used_dropdowns_of_a_type = substr_count($jumbled_question, '[' . $item['code'] . ']');
                                    $opt_points = (floatval($item['points']) * $used_dropdowns_of_a_type);
                                }

                                $points_value += $opt_points;
                            }
                        }

                        $question->setPoints($points_value);

                        break;
                    // case "laq_audio_questions":
                    //     $formula_questions = get_post_meta($question->getQuestionPostId(), '_ld_advanced_audio_questions', true);
                    //     error_log(print_r($formula_questions, true));
                    //     $points_value = 0;
                    //     print_r($formula_questions);
                    //     foreach ($formula_questions as $item) {
                    //         if (0 < floatval($item['points'])) {
                    //             $points_value += floatval($item['points']);
                    //         }
                    //     }
                    //     $question->setPoints($points_value);
                    //     break;
                }
            }

            // $question_mapper = new WpProQuiz_Model_QuestionMapper();
            // $Gpoints = $question_mapper->fetch( $question->getId() );
            $positive_marking = get_option("ld_retake_positive_marking", 'no');
            $posi_points = $question->getPoints();
            $addition_positive_points = $positive_marking === 'yes';
            if ($addition_positive_points) {
                if (floatval($posi_points) == 1) {
                    $posi_points = $this->global_positive_points;
                } else {
                    $posi_points = $question->getPoints();
                }
                $globalPoints += $posi_points;
            } else {
                $posi_points = $question->getPoints();
                $globalPoints += $posi_points;
            }

            $json[$question->getId()]['type'] = $question->getAnswerType();
            $json[$question->getId()]['id'] = (int) $question->getId();
            $json[$question->getId()]['question_post_id'] = (int) $question->getQuestionPostId();
            $json[$question->getId()]['catId'] = (int) $question->getCategoryId();

            if ($question->isAnswerPointsActivated() && $question->isAnswerPointsDiffModusActivated() && $question->isDisableCorrect()) {
                $json[$question->getId()]['disCorrect'] = (int) $question->isDisableCorrect();
                //$json[$question->getId()]['discoordinates'] = (int)$question->isDisableCorrect();
            }

            if (!isset($catPoints[$question->getCategoryId()])) {
                $catPoints[$question->getCategoryId()] = 0;
            }

            $catPoints[$question->getCategoryId()] += $question->getPoints();

            if (!$question->isAnswerPointsActivated()) {
                $json[$question->getId()]['points'] = $question->getPoints();
                //$json[$question->getId()]['version'] = $question->getPoints();
                //$catPoints[$question->getCategoryId()] += $question->getPoints();
            }

            if ($question->isAnswerPointsActivated() && $question->isAnswerPointsDiffModusActivated()) {
                //$catPoints[$question->getCategoryId()] += $question->getPoints();
                $json[$question->getId()]['diffMode'] = 1;
            }

            $question_meta = array(
                'type' => $question->getAnswerType(),
                'question_pro_id' => $question->getId(),
                'question_post_id' => $question->getQuestionPostId(),
            );
            //Added by webxity
            if ($ld_advanced_question_time_limit == 'yes') {
                $ld_advanced_individual_time_limit = get_post_meta($question->getQuestionPostId(), '_ld_advanced_time_limit', true);
                $ld_advanced_individual_time_limit = (isset($ld_advanced_individual_time_limit) && $ld_advanced_individual_time_limit != 0 && $ld_advanced_individual_time_limit != '') ? $ld_advanced_individual_time_limit : 0;
                // $this->debug_log('$ld_advanced_global_time_limit');
                // $this->debug_log($ld_advanced_global_time_limit);
                $ld_advanced_time_limit = ( $ld_advanced_individual_time_limit != 0 ) ? $ld_advanced_individual_time_limit : $ld_advanced_global_time_limit  ;
            } else {
                $ld_advanced_time_limit = 0;
            }
            //End Added by webxity
            ?>
        <li class="wpProQuiz_listItem" style="display: none;" data-type="<?php echo $question->getAnswerType(); ?>" data-question-meta="<?php echo htmlspecialchars(wp_json_encode($question_meta)); ?>">
		<input class="ld_advanced_time_limit" type="hidden" name="ld_advanced_time_limit" id="ld_advanced_time_limit" value="<?php echo $ld_advanced_time_limit; ?>" />
            <!--Added by webxity-->
            <div class="wpProQuiz_question_page" <?php $this->isDisplayNone($this->quiz->getQuizModus() != WpProQuiz_Model_Quiz::QUIZ_MODUS_SINGLE && !$this->quiz->isHideQuestionPositionOverview());?>>
               <?php
                    echo SFWD_LMS::get_template(
                        'learndash_quiz_messages',
                        array(
                            'quiz_post_id' => $this->quiz->getID(),
                            'context' => 'quiz_question_list_2_message',
                            'message' => sprintf(esc_html_x('Question %1$s of %2$s', 'placeholder: question number, questions total', 'learndash-advanced-quizzes'), '<span>' . $index . '</span>', '<span>' . $questionCount . '</span>'),
                            'placeholders' => array($index, $questionCount),
                        )
                    );
                ?>
            </div>
            <h5 style="<?php echo $this->quiz->isHideQuestionNumbering() ? 'display: none;' : 'display: inline-block;' ?>"
                class="wpProQuiz_header">
                <?php
                    echo '<span>' . $index . '</span>. ' . __('Question', 'learndash-advanced-quizzes');
                ?>
            </h5>

            <?php if ($this->quiz->isShowPoints()) {
                $is_positive_marking_allowed = get_option("ld_retake_positive_marking", true);
                $posi_points = $question->getPoints();
                if($is_positive_marking_allowed){
                    if (floatval($posi_points) == 1) {
                        $posi_points = floatval(get_post_meta($this->quiz->getPostId(), '_ld_retake_global_positive_points', true));
                    }
                }

                ?>
                <span style="font-weight: bold; float: right;">
                <?php
                    echo sprintf(__('%s point(s)','learndash-advanced-quizzes'), '<span>' . $posi_points. '</span>');
                ?></span>
            <div style="clear: both;"></div>
            <?php }?>

						<?php if ( $question->getCategoryId() && $this->quiz->isShowCategory() ) { ?>
							<div style="font-weight: bold; padding-top: 5px;">
                                <?php
                                    echo sprintf(__('%s point(s)','learndash-advanced-quizzes'), '<span>' . $question->getPoints() . '</span>');
                                ?>
							</div>
						<?php } ?>
						<div class="wpProQuiz_question" style="margin: 10px 0px 0px 0px;">
							<div class="wpProQuiz_question_text">
								<?php
									$questionText = $question->getQuestion();
									$questionText =	sanitize_post_field( 'post_content', $questionText, 0, 'display' );
									//$questionText = wp_unslash( $questionText );
									$questionText = wpautop( $questionText );
									global $wp_embed;
									$questionText = $wp_embed->run_shortcode( $questionText );
									$questionText = do_shortcode( $questionText );
                                    if ( ! in_array( $question->getAnswerType() , array('kwf_blockly')) ) {
                                        echo $questionText;
                                    }
									
								?>
							</div>
                            <?php 
                            $can_speak_question = get_post_meta($question->getQuestionPostId(), 'speak_question', true);

                            if($can_speak_question){ ?>
                               <button type="button" class="speak_question"><?php _e('Speak', 'learndash-advanced-quizzes') ?></button>
                            <?php }
                            ?>
                            
							<p class="wpProQuiz_clear" style="clear:both;"></p>

                <?php
            /**
             * Matrix Sort Answer
             */
            ?>
                <?php if ($question->getAnswerType() === 'matrix_sort_answer') {?>
                <div class="wpProQuiz_matrixSortString">
                    <h5 class="wpProQuiz_header">
                        <?php
echo SFWD_LMS::get_template(
                'learndash_quiz_messages',
                array(
                    'quiz_post_id' => $this->quiz->getID(),
                    'context' => 'quiz_question_sort_elements_header',
                    'message' => esc_html__('Sort elements', 'learndash-advanced-quizzes'),
                )
            );
                ?>
                    </h5>
                    <ul class="wpProQuiz_sortStringList"><?php
$matrix = array();
                foreach ($answerArray as $k => $v) {
                    $matrix[$k][] = $k;

                    foreach ($answerArray as $k2 => $v2) {
                        if ($k != $k2) {
                            if ($v->getAnswer() == $v2->getAnswer()) {
                                $matrix[$k][] = $k2;
                            } else if ($v->getSortString() == $v2->getSortString()) {
                                $matrix[$k][] = $k2;
                            }
                        }
                    }
                }

                foreach ($answerArray as $k => $v) {?>
                        <li class="wpProQuiz_sortStringItem" data-pos="<?php echo $k; ?>">
                            <?php
                            echo $v->isSortStringHtml() ? do_shortcode(nl2br($v->getSortString())) : esc_html($v->getSortString());
                            ?>
                        </li>
                        <?php }?>
                    </ul>
                    <div style="clear: both;"></div>
                </div>
                <?php }?>
                <?php
            /**
             * Print questions in a list for all other answer types
             */
            ?>
                <ul class="wpProQuiz_questionList" data-question_id="<?php echo $question->getId(); ?>"
                    data-type="<?php echo $question->getAnswerType(); ?>">
                    <?php
            // Section added by webxity
            if (in_array($question->getAnswerType(), [ 'kwf_blockly', 'kwf_h5p', 'kwf_python', 'laq_jumble_dnd_sentence', 'laq_calculated_formula', 'laq_swipe_questions', 'laq_jumbled_sentence', 'laq_audio_questions'])) {
                switch ($question->getAnswerType()) {
                    case 'kwf_blockly':
                            $questionText = sanitize_text_field($question->getQuestion());
                            $current_lang = apply_filters( 'wpml_current_language', NULL );      
                            $q_points = $question->getPoints();
                            ?>
                            <div class="blockly_game_container">
                                <iframe 
                                    id ="blockly_game"
                                    src=" <?php  echo blockly_dir . $questionText; ?>/index.php?langue=<?php echo $current_lang; ?>" 
                                    frameborder="0" 
                                    allowfullscreen="allowfullscreen">
                                </iframe>
                                <input type="hidden" class="blockly_game_state" name="blockly_game_state">
                                <input type="hidden" class="correct_count" name="correct_count">
                                <input type="hidden" class="incorrect_count" name="incorrect_count">
                                <input type="hidden" class="answer_result" name="answer_result">
                                <input type="hidden" class="q_points" name="q_points" value="<?php echo esc_attr($q_points) ?>">
                            </div>
                        <?php 

                        break;
                    case 'kwf_h5p':
                        $questionText = sanitize_text_field($question->getQuestion());     
                        $q_points = $question->getPoints();
                            ?>
                            <div class="kwf_h5p_container" style="display: none;">
                                <input type="hidden" class="h5p_game_state" name="h5p_game_state">
                                <input type="hidden" class="correct_count" name="correct_count">
                                <input type="hidden" class="incorrect_count" name="incorrect_count">
                                <input type="hidden" class="q_points" name="q_points" value="<?php echo esc_attr($q_points) ?>">                        
                            </div>
                        <?php 

                        break;
                    case 'laq_jumble_dnd_sentence':

                        $jumbled_question = get_post_meta($question->getQuestionPostId(), '_ld_advanced_dnd_jumbled_question', true);
                        $jumbled_options = get_post_meta($question->getQuestionPostId(), '_ld_advanced_dnd_jumbled_options', true);

                        $idex = 0;
                        $total_points = 0;
                        $str_data = '';
                        $str_codes = '';

                        foreach ($jumbled_options as $opt) {

                            $pts_for_each_usage = 'no';
                            if (isset($opt['pts_for_each_usage']) && !empty($opt['pts_for_each_usage'])) {
                                $pts_for_each_usage = $opt['pts_for_each_usage'];
                            }
                            $str_codes .= '<p class="ldavq-jumbled-dnd-drag"><a class="btn btn-default">' . $opt['vals'] . '</a></p>';

                            $str_input = '<input id="ldavq-jumbled-dnd-dropzone' . $idex . '" class="ldavq-jumbled-dnd-dropzone" data-pts="' . $opt['points'] . '" data-pts_for_each_usage="' . $pts_for_each_usage . '" class="laq_jumble_dnd_sentence_dropdown question_options question_options' . $idex . '" data-id="' . $idex . '" id="' . $opt['code'] . '" name="' . $opt['code'] . '"><span id="laq_jumble_dnd_sentence_correct_ans' . $idex . '" class="laq_jumble_dnd_sentence_correct_ans"></span>';

                            $used_dropdowns_of_a_type = substr_count($jumbled_question, '[' . $opt['code'] . ']');

                            //$str_data .= '<span class="laq_jumble_dnd_sentence_correct_ans"></span>';
                            $str_data .= '<div id="laq_jumble_dnd_sentence_' . $idex . '"><input type="hidden" class="laq_jumble_dnd_sentence_correct correct_options" id="correct_options' . $idex . '" name="correct_options[]" value="' . $opt['vals'] . '">';
                            $str_data .= '<input type="hidden" class="correct_points" id="correct_points' . $idex . '" name="correct_points[]" value="' . $opt['points'] . '"></div>';
                            $jumbled_question = str_replace('[' . $opt['code'] . ']', $str_input, $jumbled_question);

                            if (isset($opt['pts_for_each_usage']) && $opt['pts_for_each_usage'] == 'yes') {
                                if (intval($used_dropdowns_of_a_type) > 0) {
                                    $opt_points = floatval($opt['points']);
                                }

                            } else {
                                $opt_points = (floatval($opt['points']) * $used_dropdowns_of_a_type);
                            }

                            $total_points += $opt_points;
                            $idex++;
                        }
                        if (floatval($question->getPoints()) <= 0) {
                            $question->setPoints($total_points);
                        }

                        ?>
                    <link rel="stylesheet"
                        href="https://ajax.googleapis.com/ajax/libs/jqueryui/1.11.2/themes/smoothness/jquery-ui.css">
                    <script src="https://cdnjs.cloudflare.com/ajax/libs/jqueryui/1.12.0/jquery-ui.min.js"></script>
                    <script type="application/javascript">
                    (function($) {
                        'use strict';

                        /**
                         * Refresh the page when restart quiz button is clicked.
                         */
                        $(document).ready(function() {
                            $('.ldavq-jumbled-dnd-drag').draggable({
                                appendTo: 'body',
                                helper: 'clone'
                            });
                            $('.ldavq-jumbled-dnd-dropzone').droppable({
                                activeClass: 'ldavq-jumbled-dnd-active',
                                hoverClass: 'ldavq-jumbled-dnd-hover',
                                accept: ":not(.ui-sortable-helper)", // Reject clones generated by sortable
                                drop: function(e, ui) {
                                    $(this).addClass('ldavq-jumbled-dnd-drop-item').val(ui
                                        .draggable.text());
                                    $(this).css('width', $(this).val().length + 'ch');
                                    var $p = $(this).parents('.wpProQuiz_listItem');
                                    $('wpProQuiz_content').trigger({
                                        type: 'questionSolved',
                                        values: {
                                            item: $p,
                                            index: $p.index(),
                                            solved: true
                                        }
                                    });
                                }
                            }).sortable({
                                items: '.ldavq-jumbled-dnd-drop-item',
                                sort: function() {
                                    $(this).removeClass("ldavq-jumbled-dnd-active");
                                }
                            });
                        });
                    })(jQuery);
                    </script>
                    <div class="laq_jumble_dnd_sentence_question">
                        <p id="quest_number_<?php echo $question->getId(); ?>">
                        <div class="ldavq-jumbled-dnd-main">
                            <div class="ldavq-jumbled-dnd-left-column">
                                <div id="ldavq-jumbled-dnd-modules" class="ldavq-jumbled-dnd-drag-field">
                                    <?php echo $str_codes; ?>
                                </div>
                            </div>
                            <div class="ldavq-jumbled-dnd-right-column">
                                <?php echo $jumbled_question; ?></p>
                            </div>
                        </div>
                        <?php echo $str_data; ?>
                    </div>
                    <?php

                        break;
                    case 'laq_jumbled_sentence':

                        $jumbled_question = get_post_meta($question->getQuestionPostId(), '_ld_advanced_jumbled_question', true);
                        $jumbled_options = get_post_meta($question->getQuestionPostId(), '_ld_advanced_jumbled_options', true);
                        $blank_option_value = get_post_meta($question->getQuestionPostId(), '_ld_advanced_question_blank_option_value', true);
                        $idex = 0;
                        $total_points = 0;

                        foreach ($jumbled_options as $opt) {
                            $pts_for_each_usage = 'no';
                            if (isset($opt['pts_for_each_usage']) && !empty($opt['pts_for_each_usage'])) {
                                $pts_for_each_usage = $opt['pts_for_each_usage'];
                            }
                            $str_ddl = '<select required data-pts_for_each_usage="' . $pts_for_each_usage . '" class="laq_jumbled_sentence_dropdown question_options question_options' . $idex . '" data-id="' . $idex . '" id="' . $opt['code'] . '" name="' . $opt['code'] . '">';
                            if ($blank_option_value == 'yes') {
                                $str_ddl .= '<option value="" selected></option>';
                            }

                            if ($this->quiz->isAnswerRandom()) {
                                shuffle($opt['vals']);
                            }

                            foreach ($opt['vals'] as $index => $val) {
                                $str_ddl .= '<option value="' . trim($val) . '">' . trim($val) . '</option>';
                            }

                            $used_dropdowns_of_a_type = substr_count($jumbled_question, '[' . $opt['code'] . ']');

                            $str_ddl .= '</select><span class="laq_jumbled_sentence_correct_ans"></span>';
                            $str_ddl .= '<input type="hidden" class="laq_jumbled_sentence_correct correct_options" id="correct_options' . $idex . '" name="correct_options[]" value="' . $opt['correct'] . '">';
                            $str_ddl .= '<input type="hidden" class="correct_points" id="correct_points" name="correct_points[]" value="' . $opt['points'] . '">';
                            $jumbled_question = str_replace('[' . $opt['code'] . ']', $str_ddl, $jumbled_question);

                            if (isset($opt['pts_for_each_usage']) && $opt['pts_for_each_usage'] == 'yes') {
                                if (intval($used_dropdowns_of_a_type) > 0) {
                                    $opt_points = floatval($opt['points']);
                                }

                            } else {
                                $opt_points = (floatval($opt['points']) * $used_dropdowns_of_a_type);
                            }

                            $total_points += $opt_points;
                            $idex++;
                        }
                        if (floatval($question->getPoints()) <= 0) {
                            $question->setPoints($total_points);
                        }

                        ?>
                    <div class="laq_jumbled_sentence_question">
                        <p id="quest_number_<?php echo $question->getId(); ?>"><?php echo $jumbled_question; ?></p>
                    </div>
                    <?php
                        break;
                    case 'laq_swipe_questions':
                        $swipe_questions = get_post_meta($question->getQuestionPostId(), '_ld_advanced_swipe_questions', true);
                        $ld_advanced_enable_swipe_controls = get_option('ld_advanced_enable_swipe_controls');
                        $dynamic_data = '';
                        ?>
                    <div class="ld_aq_swipe_main_wrap">
                        <?php //if( $ld_advanced_enable_swipe_controls == "yes" ) : //TODO: Add separate settings to show/hide remaining slides count ?>
                        <!--Swipe Header-->
                        <div class="header">
                            <span><?php _e('Remaining Slides', 'learndash-advanced-quizzes');?></span> <span
                                id="laq_slides_count"><?php echo count($swipe_questions); ?></span>/<span
                                id="laq_slides_total_count"><?php echo count($swipe_questions); ?></span>
                        </div>
                        <!--Swipe Header-->
                        <?php //endif; ?>

                        <!--Slides-->
                        <div class="laq_advanced_swipe_questions_slides_wrapper">
                            <div id="laq_advanced_swipe_questions_slides<?php echo $swipe_index; ?>" data-id="<?php echo $swipe_index; ?>" class="swipe laq_advanced_swipe_questions_slides">
                                <div class="swipe-wrap">
                                    <?php
                        $total_points = 0;
                        if (isset($swipe_questions) && count($swipe_questions) > 0) {
                            $cnode = 0;
                            global $wp_embed;
                            foreach ($swipe_questions as $index => $q) {

                                $dynamic_data .= '<input type="hidden" class="laq_advanced_swipe_correct" id="laq_advanced_swipe_correct' . $cnode . '" name="laq_advanced_swipe_correct[]" value="' . intval($q['correct']) . '">';
                                $dynamic_data .= '<input type="hidden" class="laq_advanced_swipe_selection" id="laq_advanced_swipe_selection' . $cnode . '" name="laq_advanced_swipe_selection[]" value="0">';
                                $dynamic_data .= '<input type="hidden" class="laq_advanced_swipe_points" id="laq_advanced_swipe_points' . $cnode . '" name="laq_advanced_swipe_points[]" value="' . $q['points'] . '">';
                                $dynamic_data .= '<input type="hidden" class="laq_advanced_swipe_attempted" id="laq_advanced_swipe_attempted' . $cnode . '" name="laq_advanced_swipe_attempted[]" value="no">';
                                $total_points += floatval($q['points']);
                                $cnode++;
                                echo '<div class="card_parent" data-id="' . $cnode . '">' . do_shortcode($wp_embed->run_shortcode($q['question'])) . '</div>';
                            }
                        }
                        if (floatval($question->getPoints()) <= 0) {
                            $question->setPoints($total_points);
                        }
                        ?>
                                </div>
                            </div>
                        </div>
                        <!--Slides-->
                        <!--Note-->
                        <div class="ld_aq_swipe_question_note">
                            <p><strong><?php _e('Note:', 'learndash-advanced-quizzes');?></strong>
                                <?php _e('Swipe right for correct slides and swipe left for wrong slides.', 'learndash-advanced-quizzes');?>
                            </p>
                        </div>
                        <!--Note-->
                        <!--Hidden input fields-->
                        <div style="display: none;">
                            <?php echo $dynamic_data; ?>
                            <div class="laq_advanced_swipe_questions_slides_backup"></div>
                        </div>
                        <!--Hidden input fields-->

                        <?php if ($ld_advanced_enable_swipe_controls == "yes"): ?>
                        <!--Swipe Controls-->
                        <div class="ld_aq_swipe_controls">
                            <a href="javascript:void(0);" class="ld_aq_swipe_button ld_aq_swipe_button_incorrect" data-idx="<?php echo $swipe_index; ?>"><span class="dashicons dashicons-dismiss"></span></a>
                            <a href="javascript:void(0);" class="ld_aq_swipe_button ld_aq_swipe_button_restart" data-idx="<?php echo $swipe_index; ?>"><span class="dashicons dashicons-image-rotate"></span></a>
                            <a href="javascript:void(0);" class="ld_aq_swipe_button ld_aq_swipe_button_correct" data-idx="<?php echo $swipe_index; ?>"><span class="dashicons dashicons-yes-alt"></span></a>
                        </div>
                        <!--Swipe Controls-->
                        <?php endif;?>

                    </div>
                    <?php
                        $swipe_index++;
                        break;
                    case 'laq_calculated_formula':
                        $calculated_questions = get_post_meta($question->getQuestionPostId(), '_ld_advanced_calculated_formula_questions', true);
                        $ld_advanced_decimal_points_limit = get_post_meta($question->getQuestionPostId(), '_ld_advanced_decimal_points_limit', true);
                        $ld_advanced_variable_decimal_points_limit = absint(get_post_meta($question->getQuestionPostId(), '_ld_advanced_variable_decimal_points_limit', true));
                        ?>
                    <div id="laq_advanced_calculated_questions_main" class="box">
                        <div class="ld-advance-calculated-left-col">
                        <?php
                        $total_points = 0;
                        $question_variable_no_duplicate = get_post_meta($question->getQuestionPostId(), '_ld_advanced_question_variable_no_duplicate', true);
                        $already_added = [];
                        if (isset($calculated_questions) && count($calculated_questions) > 0) {
                            foreach ($calculated_questions as $index => $q) {

                                $arr_vars = array();
                                $arr_vars_string = '';
                                $text = $q['text'];

                                $text = $q['text'];
                                $min = $q['min'];
                                $max = $q['max'];
                                $cquest = $q['question'];
                                $formula = $q['formula'];
                                $correct_ans = '';
                                if (is_array($text) && count($text) > 0) {
                                    foreach ($text as $idx => $t) {
                                        $variable = $t;
                                        $min_val = floatval($min[$idx]);
                                        $max_val = floatval($max[$idx]);
                                        $curr_val = 0;
                                        $value_index = 0;
                                        if ($question_variable_no_duplicate == 'yes') {
                                            do {
                                                if ($min_val >= 0 && $max_val >= 0) {
                                                    if ($ld_advanced_variable_decimal_points_limit > 0) {
                                                        $curr_val = ld_adv_float_rand($min_val, $max_val, $ld_advanced_variable_decimal_points_limit);
                                                    } else {
                                                        $curr_val = rand($min_val, $max_val);
                                                    }
                                                } elseif ($min_val > 0) {
                                                    $curr_val = $min_val;
                                                } elseif ($max_val > 0) {
                                                    $curr_val = $max_val;
                                                }
                                                if ($value_index > $max_val) {
                                                    $curr_val = 0;
                                                    break;
                                                }
                                                $value_index++;

                                            } while (in_array($curr_val, $already_added));
                                        } else {
                                            if ($min_val >= 0 && $max_val >= 0) {
                                                if ($ld_advanced_variable_decimal_points_limit > 0) {
                                                    $curr_val = ld_adv_float_rand($min_val, $max_val, $ld_advanced_variable_decimal_points_limit);
                                                } else {
                                                    $curr_val = rand($min_val, $max_val);
                                                }
                                            } elseif ($min_val > 0) {
                                                $curr_val = $min_val;
                                            } elseif ($max_val > 0) {
                                                $curr_val = $max_val;
                                            }
                                        }

                                        if ($curr_val != 0) {
                                            $already_added[] = $curr_val;
                                        }

                                        $cquest = str_replace('[' . $variable . ']', $curr_val, $cquest);
                                        $formula = str_replace('[' . $variable . ']', $curr_val, $formula);
                                        $arr_vars[$variable] = $curr_val;
                                        $arr_vars_string .= (!empty($arr_vars_string) ? "," : "") . $variable . "|" . $curr_val . "";
                                    }
                                }

                                $error = '';
                                try {
                                    $evaluator = new \Matex\Evaluator();
                                    $correct_ans = $evaluator->execute($formula);
                                    $correct_ans = ld_advanced_round_calc_question($question->getQuestionPostId(), $correct_ans);
                                } catch (Exception $e) {
                                    $error = '<div class="ld_adv_invalid_formula"><i class="fa fa-times-circle"></i>' . $e->getMessage() . '</div>';
                                }

                                $str_ddl = '<div class="card_calculation" data-formula_values="' . $arr_vars_string . '">' . $error . '<input type="hidden" class="laq_advanced_calculated_points" id="laq_advanced_calculated_points" name="laq_advanced_calculated_points[]" value="' . $q['points'] . '"><input type="hidden" class="laq_advanced_calculated_correct" id="laq_advanced_calculated_correct" name="laq_advanced_calculated_correct[]" value="' . $correct_ans . '">';
                                $str_ddl .= '<div class="laq_advanced_calculated_questions">' . $cquest . '</div>';

                                $max_decimal_places = $ld_advanced_decimal_points_limit;
                                if ($ld_advanced_decimal_points_limit <= 0) {
                                    $ld_advanced_decimal_points_limit = 1;
                                } else {
                                    $ld_advanced_decimal_points_limit = "0." . str_pad('1', $ld_advanced_decimal_points_limit, "0", STR_PAD_LEFT); //'0.01';
                                }
                                $decimal_str = '';
                                if ($max_decimal_places > 0) {
                                    $decimal_str = sprintf(__('Max %d Decimal Places', 'learndash-advanced-quizzes'), $max_decimal_places);
                                }
                                $str_ddl .= '<div class="laq_advanced_calculated_questions"><label>' . __('Answer:', 'learndash-advanced-quizzes') . '</label><input type="number" class="laq_advanced_calculated_selection" min="0" step="' . $ld_advanced_decimal_points_limit . '" id="laq_advanced_calculated_selection" name="laq_advanced_calculated_selection[]" value="0">' . $decimal_str . '</div>';
                                $str_ddl .= '</div>';
                                echo $str_ddl;
                                $total_points += floatval($q['points']);
                            }
                        }
                        if (floatval($question->getPoints()) <= 0) {
                            $question->setPoints($total_points);
                        }
                        ?>
                        </div>
                        <div class="ld-advance-calculated-right-col">
                            <div class="form-group">
                                <label for="ld-advanced-calculated-work"><?php echo _e('Calculation Work:', 'learndash-advanced-quizzes'); ?></label>
                                <textarea id="ld-advanced-calculated-work" class="form-control ld-advanced-calculated-work" name="ld-advanced-calculated-work" rows="3"></textarea>
                            </div>
                        </div>
                    </div>
                    <?php
                    break;
                case 'laq_audio_questions':
                        $audio_questions = get_post_meta($question->getQuestionPostId(), '_ld_advanced_audio_questions', true);
                        $is_download = 'off';
                        $timer = 1;
                        $getGradingProgression = null;

                        if (isset($audio_questions) && is_array($audio_questions) && count($audio_questions) > 0) {
                            foreach ($audio_questions as $index => $q) {
                                $is_download = $q['is_download'];
                                $timer = $q['timer'];
                                $getGradingProgression = $q['getGradingProgression'];
                            }
                        }
                        $timer = intval($timer) * 60000;
                        // include_once( LEARNDASH_ADVANCEDQUIZ_DIR . 'includes/audio-front-display.php' );
                        // $ld_advanced_decimal_points_limit = get_post_meta( $question->getQuestionPostId(), '_ld_advanced_decimal_points_limit', true );
                        // $ld_advanced_variable_decimal_points_limit = absint(get_post_meta( $question->getQuestionPostId(), '_ld_advanced_variable_decimal_points_limit', true ));
                        ?>

                        <form enctype="multipart/form-data" method="post" name="uploadAudios" id="uploadfile_form">
                            <input type="file" class="ld-file-input" name="uploadfiles[]" id="uploadfiles">
                                <!-- <input type='file' name='uploadEssay[]' id='uploadEssay_<?php echo esc_attr($question->getId()); ?>' size='35' class='wpProQuiz_upload_essay' />
                                <input type="submit" id='uploadEssaySubmit_<?php echo esc_attr($question->getId()); ?>' value="<?php _e('Upload', 'learndash-advanced-quizzes');?>" /> -->
                                <input type="hidden" id="_uploadAudio_nonce_<?php echo esc_attr($question->getId()); ?>" name="_uploadAudio_nonce" value="<?php echo esc_attr(wp_create_nonce('learndash-upload-audio-' . $question->getId())); ?>" />
                                <input type="hidden" class="uploadAudioFile uploadAudioFile_<?php echo esc_attr($question->getId()); ?>" id='uploadAudioFile_<?php echo esc_attr($question->getId()); ?>' value="" />

                                <style type="text/css">
                                    .ld-file-upload-heading,
                                    #uploadfile_form label,
                                    #uploadfile_form input {
                                        display: none;
                                    }
                                </style>
                                <div class="assigment-inner">
                                    <h4> <?php echo apply_filters('ldavq_audio_question_type_section_title', __('Record an Audio', 'learndash-advanced-quizzes')); ?></h4>
                                    <div class="audio-container">
                                        <div class="audio-item item--1">
                                            <div class="action-btn">
                                                <button type="button" class="ldavq_recordBtn" id="ldavq_recordBtn" data-questionId='<?php echo $question->getId(); ?>' data-timer='<?php echo $timer; ?>'>
                                                    <span>
                                                        <i class="fas fa-microphone-alt"></i><?php echo apply_filters('ldavq_audio_question_type_section_start_button_text', __('Start Recording', 'learndash-advanced-quizzes')); ?></span>
                                                </button>
                                            </div>
                                        </div>
                                        <div class="audio-item item--2" style="display:none">
                                            <div class="action-btn">
                                                <button type="button" class="ldavq_pauseBtn" id="ldavq_pauseBtn" data-questionId='<?php echo $question->getId(); ?>' data-timer='<?php echo $timer; ?>'   >
                                                    <span><i class="fas fa-pause"></i><?php echo apply_filters('ldavq_audio_question_type_section_pause_button_text', __('Pause Recording', 'learndash-advanced-quizzes')); ?> </span>
                                                </button>
                                            </div>
                                        </div>
                                        <div class="audio-item item--3" style="display:none">
                                            <div class="action-btn">
                                                <button type="button" class="ldavq_stopBtn" id="ldavq_stopBtn" data-questionId='<?php echo $question->getId(); ?>' data-timer='<?php echo $timer; ?>'  >
                                                    <span><i class="fas fa-microphone-alt-slash"></i><?php echo apply_filters('ldavq_audio_question_type_section_stop_button_text', __('Stop Recording', 'learndash-advanced-quizzes')); ?> </span>
                                                </button>
                                            </div>
                                        </div>
                                        <div class="audio-item item--4" style="display:none">
                                            <div class="action-btn">
                                                <button type="button" class="ldavq_submitBtn_audio" class="ldavq_submitBtn_audio" id="ldavq_submitBtn_<?php echo esc_attr($question->getId()); ?>" data-questionId='<?php echo $question->getId(); ?>' data-timer='<?php echo $timer; ?>'  >
                                                    <span><i class="fas fa-file-download"></i><?php echo apply_filters('ldavq_audio_question_type_section_submit_button_text', __('Submit', 'learndash-advanced-quizzes')); ?></span>
                                                </button>
                                            </div>
                                        </div>
                                        <div class="audio-item item--5" style="display:none">
                                            <div class="action-btn">
                                                <span id="ldavq_downloadBtn" style="<?php echo ($is_download === 'on') ? 'display:block;' : 'display:none;' ?>" >
                                                    <a class="ldavq_downloadLink" id="downloadLink_<?php echo esc_attr($question->getId()); ?>" href="javascript:;">
                                                        <i class="fas fa-file-download"></i><?php echo apply_filters('ldavq_audio_question_type_section_download_button_text', __('Download', 'learndash-advanced-quizzes')); ?>
                                                    </a>
                                                </span>
                                                <!-- <button type="button" id="downloadButton" disabled>
                                                    <span><i class="fas fa-file-download"></i><?php //echo __( ' Download Audio', 'learndash-advanced-quizzes' ); ?> </span>
                                                </button> -->
                                            </div>
                                        </div>
                                    </div>
                                    <div class="audio-items ldavq-audio-items ldavq-audio-items-<?php echo esc_attr($question->getId()); ?>">
                                        <audio id="ldavq-audio-player" class="ldavq-audio-player-<?php echo esc_attr($question->getId()); ?>" controls controlsList="nodownload noplaybackrate" style="display:none">
                                            <source id="audio-source" class="ldavq-audio-source-player-<?php echo esc_attr($question->getId()); ?>" src="" type="audio/mpeg">
                                        </audio>
                                        <div id="duration_text">
                                            <?php _e( 'Duration', 'learndash-advanced-quizzes' );?>:
                                        </div>
                                        <div id="timer_num" class="values assigment-bottom">
                                            <?php _e( '00:00:00', 'learndash-advanced-quizzes' );?>
                                        </div>
                                    </div>
                                </div>

                            </form>
                            <div id="uploadAudioMessage_<?php echo esc_attr($question->getId()); ?>" class="uploadEssayMessage"></div>
                            </p>

                            <p class="graded-disclaimer">
                        <?php if ('graded-full' == $getGradingProgression): ?>
                        <?php
                        echo SFWD_LMS::get_template(
                            'learndash_quiz_messages',
                            array(
                                'quiz_post_id' => $this->quiz->getID(),
                                'context' => 'quiz_essay_question_graded_full_message',
                                'message' => __('This response will be awarded full points automatically, but it can be reviewed and adjusted after submission.', 'learndash-advanced-quizzes'),
                            )
                        );
                        ?>
                        <?php elseif ('not-graded-full' == $getGradingProgression): ?>
                        <?php
                        echo SFWD_LMS::get_template(
                            'learndash_quiz_messages',
                            array(
                                'quiz_post_id' => $this->quiz->getID(),
                                'context' => 'quiz_essay_question_not_graded_full_message',
                                'message' => esc_html__('This response will be awarded full points automatically, but it will be reviewed and possibly adjusted after submission.', 'learndash-advanced-quizzes'),
                            )
                        );
                        ?>
                    <?php elseif ('not-graded-none' == $getGradingProgression): ?>
                        <?php
                        echo SFWD_LMS::get_template(
                            'learndash_quiz_messages',
                            array(
                                'quiz_post_id' => $this->quiz->getID(),
                                'context' => 'quiz_essay_question_not_gr        aded_none_message',
                                'message' => __('This response will be reviewed and graded after submission.', 'learndash-advanced-quizzes'),
                            )
                        );
                        ?>
												<?php endif;?>
											</p>

											<?php
            break;
                }
            } else {
                // End Section added by webxity
                $answer_index = 0;

                foreach ($answerArray as $v) {
                    $answer_text = $v->isHtml() ? do_shortcode(nl2br($v->getAnswer())) : esc_html($v->getAnswer());

                    if ($answer_text == '' && !$v->isGraded()) {
                        continue;
                    }

                    if ($question->isAnswerPointsActivated()) {
                        $json[$question->getId()]['points'][] = $v->getPoints();
                        //$json[$question->getId()]['version'][] = $v->getPoints();
                        // if(!$question->isAnswerPointsDiffModusActivated())
                        //         $catPoints[$question->getCategoryId()] += $question->getPoints();
                    }

                    $datapos = $answer_index;
                    if ($question->getAnswerType() === 'sort_answer' || $question->getAnswerType() === 'matrix_sort_answer') {
                        $datapos = LD_QuizPro::datapos($question->getId(), $answer_index);
                    }
                    ?>

                    <li class="wpProQuiz_questionListItem" data-pos="<?php echo $datapos; ?>">
                        <?php
                    /**
                     *  Single/Multiple
                     */
                    ?>
                        <?php if ($question->getAnswerType() === 'single' || $question->getAnswerType() === 'multiple') {?>
                        <?php $json[$question->getId()]['correct'][] = (int) $v->isCorrect();?>
                        <?php /* $json[$question->getId()]['coordinates'][] = (int)$v->isCorrect(); */?>
                        <span <?php echo $this->quiz->isNumberedAnswer() ? '' : 'style="display:none;"' ?>></span>
                        <label>
                            <input class="wpProQuiz_questionInput"
                                type="<?php echo $question->getAnswerType() === 'single' ? 'radio' : 'checkbox'; ?>"
                                name="question_<?php echo $this->quiz->getId(); ?>_<?php echo $question->getId(); ?>"
                                value="<?php echo ($answer_index + 1); ?>"> <?php echo $answer_text; ?>
                        </label>


                        <?php
                    /**
                     *  Sort Answer
                     */
                        ?>
                        <?php } else if ($question->getAnswerType() === 'sort_answer') {?>
                        <?php $json[$question->getId()]['correct'][] = (int) $answer_index;?>
                        <?php /* $json[$question->getId()]['coordinates'][] = (int)$answer_index; */?>
                        <div class="wpProQuiz_sortable">
                            <?php echo $answer_text; ?>
                        </div>


                        <?php
                    /**
                     *  Free Answer
                     */
                        ?>
                        <?php } else if ($question->getAnswerType() === 'free_answer') {?>
                        <?php $json[$question->getId()]['correct'] = $this->getFreeCorrect($v);?>
                        <?php /* $json[$question->getId()]['coordinates'] = $this->getFreeCorrect($v); */?>
                        <label>
                            <input class="wpProQuiz_questionInput" type="text"
                                name="question_<?php echo $this->quiz->getId(); ?>_<?php echo $question->getId(); ?>"
                                style="width: 300px;">
                        </label>


                        <?php
                    /**
                     *  Matrix Sort Answer
                     */
                        ?>
                        <?php } else if ($question->getAnswerType() === 'matrix_sort_answer') {?>
                        <?php
                        $json[$question->getId()]['correct'][] = (int) $answer_index;
                        //$json[$question->getId()]['coordinates'][] = (int)$answer_index;
                        $msacwValue = $question->getMatrixSortAnswerCriteriaWidth() > 0 ? $question->getMatrixSortAnswerCriteriaWidth() : 20;
                        ?>
                        <table>
                            <tbody>
                                <tr class="wpProQuiz_mextrixTr">
                                    <td width="<?php echo $msacwValue; ?>%">
                                        <div class="wpProQuiz_maxtrixSortText"><?php echo $answer_text; ?></div>
                                    </td>
                                    <td width="<?php echo 100 - $msacwValue; ?>%">
                                        <ul class="wpProQuiz_maxtrixSortCriterion"></ul>
                                    </td>
                                </tr>
                            </tbody>
                        </table>


                        <?php
                        /**
                         *  Cloze Answer
                         */
                        ?>
                        <?php } else if ($question->getAnswerType() === 'cloze_answer') {
                        //$clozeData = $this->fetchCloze( $v->getAnswer() );
                        $clozeData = learndash_question_cloze_fetch_data($v->getAnswer(), true);

                        $this->_clozeTemp = isset($clozeData['data']) ? $clozeData['data'] : [];

                        $json[$question->getId()]['correct'] = isset($clozeData['correct']) ? $clozeData['correct'] : [];
                        //$json[$question->getId()]['coordinates'] = $clozeData['correct'];

                        if ($question->isAnswerPointsActivated()) {
                            $json[$question->getId()]['points'] = $clozeData['points'];
                            //$json[$question->getId()]['version'] = $clozeData['points'];
                        }

                        // Added the wpautop in LD 2.2.1 to retain line-break formatting.
                        $clozeData['replace'] = wpautop($clozeData['replace']);
                        //$cloze = do_shortcode( wp_kses_post( $clozeData['replace'], null, null ) );

                        $clozeData['replace'] = sanitize_post_field('post_content', $clozeData['replace'], 0, 'display');
                        $clozeData['replace'] = do_shortcode($clozeData['replace']);

                        $cloze = $clozeData['replace'];
                        $total_occurances = substr_count($cloze, '@@wpProQuizCloze');
                        for ($i = 0; $i < $total_occurances; $i++) {
                            $cloze = preg_replace_callback('#@@wpProQuizCloze-' . $i . '@@#im', array(
                                $this,
                                'clozeCallback',
                            ), $cloze);
                        }
                        echo $cloze;
                        /**
                         *  Assessment answer
                         */
                    } else if ($question->getAnswerType() === 'assessment_answer') {
                        $assessment_data = learndash_question_assessment_fetch_data($v->getAnswer(), $this->quiz->getId(), $question->getId());

                        $json[$question->getId()]['correct'] = isset($assessment_data['correct']) ? $assessment_data['correct'] : [];

                        if ($question->isAnswerPointsActivated()) {
                            $json[$question->getId()]['points'] = $assessment_data['points'];
                        }

                        $assessment_output = learndash_question_assessment_prepare_output($assessment_data);
                        echo $assessment_output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Need to output HTML / Shortcodes

                        /**
                         * Essay answer
                         */
                    } else if ($question->getAnswerType() === 'essay') {
                        ?>
                        <?php if ($v->getGradedType() === 'text'): ?>

                        <textarea class="wpProQuiz_questionEssay" rows="10" cols="40"
                            name="question_<?php echo $this->quiz->getId(); ?>_<?php echo $question->getId(); ?>"
                            id="wpProQuiz_questionEssay_question_<?php echo $this->quiz->getId(); ?>_<?php echo $question->getId(); ?>"
                            cols="30" autocomplete="off" rows="10" placeholder="<?php
                        echo SFWD_LMS::get_template(
                            'learndash_quiz_messages',
                            array(
                                'quiz_post_id' => $this->quiz->getID(),
                                'context' => 'quiz_essay_question_textarea_placeholder_message',
                                'message' => __('Type your response here', 'learndash-advanced-quizzes'),
                            )
                        );
                        ?>"></textarea>

                        <?php elseif ($v->getGradedType() === 'upload'): ?>
                        <?php
                        echo SFWD_LMS::get_template(
                            'learndash_quiz_messages',
                            array(
                                'quiz_post_id' => $this->quiz->getID(),
                                'context' => 'quiz_essay_question_upload_answer_message',
                                'message' => '<p>' . __('Upload your answer to this question.', 'learndash-advanced-quizzes') . '</p>',
                            )
                        );
                        ?>
                        <p>
                        <form enctype="multipart/form-data" method="post" name="uploadEssay">
                            <input type='file' name='uploadEssay[]' id='uploadEssay_<?php echo esc_attr($question->getId()); ?>' size='35' class='wpProQuiz_upload_essay' />
                            <input type="submit" id='uploadEssaySubmit_<?php echo esc_attr($question->getId()); ?>' value="<?php _e('Upload', 'learndash-advanced-quizzes');?>" />
                            <input type="hidden" id="_uploadEssay_nonce_<?php echo esc_attr($question->getId()); ?>" name="_uploadEssay_nonce" value="<?php echo esc_attr(wp_create_nonce('learndash-upload-essay-' . $question->getId())); ?>" />
                            <input type="hidden" class="uploadEssayFile" id='uploadEssayFile_<?php echo esc_attr($question->getId()); ?>' value="" />
                        </form>
                        <div id="uploadEssayMessage_<?php echo esc_attr($question->getId()); ?>" class="uploadEssayMessage"></div>
                        </p>
                        <?php else: ?>
                        <?php _e('Essay type not found', 'learndash-advanced-quizzes');?>
                        <?php endif;?>

                        <p class="graded-disclaimer">
                            <?php if ('graded-full' == $v->getGradingProgression()): ?>
                            <?php
                        echo SFWD_LMS::get_template(
                            'learndash_quiz_messages',
                            array(
                                'quiz_post_id' => $this->quiz->getID(),
                                'context' => 'quiz_essay_question_graded_full_message',
                                'message' => __('This response will be awarded full points automatically, but it can be reviewed and adjusted after submission.', 'learndash-advanced-quizzes'),
                            )
                        );
                        ?>
                            <?php elseif ('not-graded-full' == $v->getGradingProgression()): ?>
                            <?php
                        echo SFWD_LMS::get_template(
                            'learndash_quiz_messages',
                            array(
                                'quiz_post_id' => $this->quiz->getID(),
                                'context' => 'quiz_essay_question_not_graded_full_message',
                                'message' => esc_html__('This response will be awarded full points automatically, but it will be reviewed and possibly adjusted after submission.', 'learndash-advanced-quizzes'),
                            )
                        );
                        ?>
                            <?php elseif ('not-graded-none' == $v->getGradingProgression()): ?>
                            <?php
                            echo SFWD_LMS::get_template(
                            'learndash_quiz_messages',
                            array(
                                'quiz_post_id' => $this->quiz->getID(),
                                'context' => 'quiz_essay_question_not_graded_none_message',
                                'message' => __('This response will be reviewed and graded after submission.', 'learndash-advanced-quizzes'),
                            )
                        );
                        ?>
                            <?php endif;?>
                        </p>
                        <?php
                    }

                    ?>
                    </li>
                    <?php
            $answer_index++;
                }
            } // added by webxity
            ?>
                </ul>
            </div>
            <?php if (!$this->quiz->isHideAnswerMessageBox()) {?>
            <div class="wpProQuiz_response" style="display: none;">
                <div style="display: none;" class="wpProQuiz_correct">
                    <?php if ($question->isShowPointsInBox() && $question->isAnswerPointsActivated()) {?>
                    <div>
                        <span class="wpProQuiz_response_correct_label" style="float: left;"><?php
                echo SFWD_LMS::get_template(
                'learndash_quiz_messages',
                array(
                    'quiz_post_id' => $this->quiz->getID(),
                    'context' => 'quiz_question_answer_correct_message',
                    'message' => __('Correct', 'learndash-advanced-quizzes'),
                )
            );
                ?></span>
                        <span class="wpProQuiz_response_correct_points_label"
                            style="float: right;"><?php echo $question->getPoints() . ' / ' . $question->getPoints(); ?> <?php
                echo SFWD_LMS::get_template(
                    'learndash_quiz_messages',
                    array(
                        'quiz_post_id' => $this->quiz->getID(),
                        'context' => 'quiz_question_answer_points_message',
                        'message' => __('Points', 'learndash-advanced-quizzes'),
                    )
                );
                ?></span>
						<div style="clear: both;"></div>
					</div>
				<?php } elseif ('essay' == $question->getAnswerType()) {?>
				<?php
                echo SFWD_LMS::get_template(
                    'learndash_quiz_messages',
                    array(
                        'quiz_post_id' => $this->quiz->getID(),
                        'context' => 'quiz_essay_question_graded_review_message',
                        'message' => __('Grading can be reviewed and adjusted.', 'learndash-advanced-quizzes'),
                    )
                );
                ?>
			    <?php } elseif ('laq_audio_questions' == $question->getAnswerType()) {?>
				<?php
                    echo SFWD_LMS::get_template(
                        'learndash_quiz_messages',
                        array(
                            'quiz_post_id' => $this->quiz->getID(),
                            'context' => 'quiz_essay_question_graded_review_message',
                            'message' => __('Grading can be reviewed and adjusted.', 'learndash-advanced-quizzes'),
                        )
                    );
                ?>
                    <?php } else {?>
                    <span><?php
                    echo SFWD_LMS::get_template(
                        'learndash_quiz_messages',
                        array(
                            'quiz_post_id' => $this->quiz->getID(),
                            'context' => 'quiz_question_answer_correct_message',
                            'message' => __('Correct', 'learndash-advanced-quizzes'),
                        )
                    );
                ?></span>
                    <?php }?>
                    <p class="wpProQuiz_AnswerMessage">
                    </p>
                </div>
                <div style="display: none;" class="wpProQuiz_incorrect">
                    <?php if ($question->isShowPointsInBox() && $question->isAnswerPointsActivated()) {?>
                    <div>
                        <span style="float: left;">
                            <?php
                        echo SFWD_LMS::get_template(
                            'learndash_quiz_messages',
                            array(
                                'quiz_post_id' => $this->quiz->getID(),
                                'context' => 'quiz_question_answer_incorrect_message',
                                'message' => __('Incorrect', 'learndash-advanced-quizzes'),
                            )
                        );
                    ?>
                        </span>
                        <span style="float: right;"><span class="wpProQuiz_responsePoints"></span> /
                            <?php echo $question->getPoints(); ?> <?php
                echo SFWD_LMS::get_template(
                    'learndash_quiz_messages',
                    array(
                        'quiz_post_id' => $this->quiz->getID(),
                        'context' => 'quiz_question_answer_points_message',
                        'message' => __('Points', 'learndash-advanced-quizzes'),
                    )
                );
                ?></span>

											<div style="clear: both;"></div>
										</div>
									<?php } elseif ('essay' == $question->getAnswerType()) {?>
										<?php
                echo SFWD_LMS::get_template(
                'learndash_quiz_messages',
                array(
                    'quiz_post_id' => $this->quiz->getID(),
                    'context' => 'quiz_essay_question_graded_review_message',
                    'message' => __('Grading can be reviewed and adjusted.', 'learndash-advanced-quizzes'),
                )
            );
                ?>
									<?php } elseif ('laq_audio_questions' == $question->getAnswerType()) {?>
										<?php
                echo SFWD_LMS::get_template(
                'learndash_quiz_messages',
                array(
                    'quiz_post_id' => $this->quiz->getID(),
                    'context' => 'quiz_essay_question_graded_review_message',
                    'message' => __('Grading can be reviewed and adjusted.', 'learndash-advanced-quizzes'),
                )
            );
                ?>
                    <?php } else {?>
                    <span>
                        <?php
                echo SFWD_LMS::get_template(
                'learndash_quiz_messages',
                array(
                    'quiz_post_id' => $this->quiz->getID(),
                    'context' => 'quiz_question_answer_incorrect_message',
                    'message' => __('Incorrect', 'learndash-advanced-quizzes'),
                )
            );
                ?>
                    </span>
                    <?php }?>
                    <p class="wpProQuiz_AnswerMessage">
                    </p>
                </div>
            </div>
            <?php }?>

            <?php if ($question->isTipEnabled() ) {?>
            <div class="wpProQuiz_tipp <?php echo $question->getAnswerType() ?>" style="display: none; position: relative;">
                <div>
                    <h5 style="margin: 0px 0px 10px;" class="wpProQuiz_header"><?php
                    echo SFWD_LMS::get_template(
                        'learndash_quiz_messages',
                        array(
                            'quiz_post_id' => $this->quiz->getID(),
                            'context' => 'quiz_hint_header',
                            'message' => __('Hint', 'learndash-advanced-quizzes'),
                        )
                    );
                ?></h5>
                    <?php 
                    /* if( $question->getAnswerType() == 'kwf_blockly' ){
                        $questionText = sanitize_text_field($question->getQuestion());
                        $current_lang = apply_filters( 'wpml_current_language', NULL );   
                        $hint_img = blockly_dir . $questionText . '/hint-' . $current_lang . '.webp'; ?>
                        <?php 
                        echo '<img src="' . esc_attr($hint_img) . '" alt=" ' . __("Hint", "learndash-advanced-quizzes") . ' ">';
                    }else{
                        echo do_shortcode(apply_filters('comment_text', $question->getTipMsg(), null, null)); 
                    } */

                    echo do_shortcode(apply_filters('comment_text', $question->getTipMsg(), null, null));
                    
                    
                    ?>
                </div>
            </div>
            <?php }?>

            <?php 
            // Blockly Solution
            if ($question->getAnswerType() == 'kwf_blockly' ) {
                $questionText = sanitize_text_field($question->getQuestion());
                $current_lang = apply_filters( 'wpml_current_language', NULL );   
                $solution_img = blockly_dir . 'solution.php?file=' . urlencode($questionText . '/solution-' . $current_lang . '.php');
                $sanitized_solution_img = esc_attr($solution_img);
				if( ! is_student() && file_exists($sanitized_solution_img) ){ ?>				
					<div class="wpProQuiz_solution" style="display: none; position: relative;">
						<div>
							<h5 style="margin: 0px 0px 10px;" class="wpProQuiz_header">
							<?php
                                echo SFWD_LMS::get_template(
                                    'learndash_quiz_messages',
                                    array(
                                        'quiz_post_id' => $this->quiz->getID(),
                                        'context' => 'quiz_hint_header',
                                        'message' => __('Final Solution', 'learndash-advanced-quizzes'),
                                    )
                                );
							?>
							</h5>
							<img src="<?php echo esc_attr($solution_img); ?>" alt="">
						</div> 
					</div>
				<?php }

				if( $index == $questionCount ){ ?>
					<input type="button" name="checkSingle" value="<?php

					$message_context_002 = 'placeholder: Quiz';
					if (version_compare('3.2.0', LEARNDASH_VERSION) === 1) {
						$message_context_002 = 'Finish Quiz Button Label';
					}

					echo esc_html(SFWD_LMS::get_template(
						'learndash_quiz_messages',
						array(
							'quiz_post_id' => $this->quiz->getID(),
							'context' => 'quiz_finish_button_label',
							'message' => __('Finish Quiz', 'learndash-advanced-quizzes'),
						)
					)
					)
					?>" class="wpProQuiz_button wpProQuiz_QuestionButton" style="float: right;">

				<?php }

             }


            if ($this->quiz->getQuizModus() == WpProQuiz_Model_Quiz::QUIZ_MODUS_CHECK && !$this->quiz->isSkipQuestionDisabled() && $this->quiz->isShowReviewQuestion()) {?>
            <input type="button" name="skip" value="<?php
            echo esc_html(SFWD_LMS::get_template(
                    'learndash_quiz_messages',
                    array(
                        'quiz_post_id' => $this->quiz->getID(),
                        'context' => 'quiz_skip_button_label',
                        'message' => __('Skip question', 'learndash-advanced-quizzes'),
                    )
                )
            )
                ?>" class="wpProQuiz_button wpProQuiz_QuestionButton" style="float: left; margin-right: 10px ;">
            <?php }?>
            <input type="button" name="back" value="<?php
                echo esc_html(SFWD_LMS::get_template(
                    'learndash_quiz_messages',
                    array(
                        'quiz_post_id' => $this->quiz->getID(),
                        'context' => 'quiz_back_button_label',
                        'message' => __('Back', 'learndash-advanced-quizzes'),
                    )
                )
            )
            ?>" class="wpProQuiz_button wpProQuiz_QuestionButton"
                style="float: left ; margin-right: 10px ; display: none;">
            <?php if ($question->isTipEnabled()) {?>
            <input type="button" name="tip" value="<?php
            echo esc_html(SFWD_LMS::get_template(
                'learndash_quiz_messages',
                array(
                    'quiz_post_id' => $this->quiz->getID(),
                    'context' => 'quiz_hint_button_label',
                    'message' => __('Hint', 'learndash-advanced-quizzes'),
                )
            )
            )
                ?>" class="wpProQuiz_button wpProQuiz_QuestionButton wpProQuiz_TipButton"
                style="float: left ; display: inline-block; margin-right: 10px ;">
            <?php }?>
            <?php 
            // Blockly Solution
            if ($question->getAnswerType() == 'kwf_blockly' ) {
                $questionText = sanitize_text_field($question->getQuestion());
                $current_lang = apply_filters( 'wpml_current_language', NULL );   
                $solution_img = blockly_dir . 'solution.php?file=' . urlencode($questionText . '/solution-' . $current_lang . '.php');
                $sanitized_solution_img = esc_attr($solution_img);
				if( ! is_student() && file_exists($sanitized_solution_img) ){ ?>				
					<div class="wpProQuiz_solution" style="display: none; position: relative;">
						<div>
							<h5 style="margin: 0px 0px 10px;" class="wpProQuiz_header">
							<?php
                                echo SFWD_LMS::get_template(
                                    'learndash_quiz_messages',
                                    array(
                                        'quiz_post_id' => $this->quiz->getID(),
                                        'context' => 'quiz_hint_header',
                                        'message' => __('Final Solution', 'learndash-advanced-quizzes'),
                                    )
                                );
							?>
							</h5>
							<img src="<?php echo esc_attr($solution_img); ?>" alt="">
						</div> 
					</div>
				<?php }    
            }
            ?>
            
            <?php 
            // Hide check for blocky & h5p
           /*  if ( !in_array($question->getAnswerType() , $kwf_Questions) ) : */?>
            <input type="button" name="check" value="<?php
            echo esc_html(SFWD_LMS::get_template(
                'learndash_quiz_messages',
                array(
                    'quiz_post_id' => $this->quiz->getID(),
                    'context' => 'quiz_check_button_label',
                    'message' => __('Check', 'learndash-advanced-quizzes'),
                )
            )
            )
               
            ?>" class="wpProQuiz_button wpProQuiz_QuestionButton"
                style="float: right ; margin-right: 10px ; display: none;">
            <?php
           /*  endif; */
            $quiz_next_button_label = __('Next', 'learndash-advanced-quizzes');

            $is_save_and_resume_enabled = $ld_advanced_save_as_next == 'yes';
            if ($is_save_and_resume_enabled) {
                $quiz_next_button_label = __('Save & Next', 'learndash-advanced-quizzes');
            }

            $quiz_post_id = $this->quiz->getID();

            /**
             * Filter to change button text
             */
            $quiz_next_button_label = apply_filters('wn_ld_advanced_quizzes_next_button_label', $quiz_next_button_label, $quiz_post_id, $is_save_and_resume_enabled);
            ?>
            <input type="button" name="next" data-id="normal-next" value="<?php
            echo esc_html(SFWD_LMS::get_template(
                    'learndash_quiz_messages',
                    array(
                        'quiz_post_id' => $this->quiz->getID(),
                        'context' => 'quiz_next_button_label',
                        'message' => $quiz_next_button_label,
                    )
                )
            )
            ?>" class="wpProQuiz_button wpProQuiz_QuestionButton" style="float: right; display: none;">

            <div style="clear: both;"></div>

            <?php if ($this->quiz->getQuizModus() == WpProQuiz_Model_Quiz::QUIZ_MODUS_SINGLE) {?>
            <div style="margin-bottom: 20px;"></div>
            <?php }?>
        </li>

        <?php }?>
    </ol>
    <?php if ($this->quiz->getQuizModus() == WpProQuiz_Model_Quiz::QUIZ_MODUS_SINGLE) {?>
    <div>
        <input type="button" name="wpProQuiz_pageLeft"
            data-text="<?php echo __('Page %d', 'learndash-advanced-quizzes'); ?>" style="float: left; display: none;"
            class="wpProQuiz_button wpProQuiz_QuestionButton">
        <input type="button" name="wpProQuiz_pageRight"
            data-text="<?php echo __('Page %d', 'learndash-advanced-quizzes'); ?>" style="float: right; display: none;"
            class="wpProQuiz_button wpProQuiz_QuestionButton">

        <?php if ($this->quiz->isShowReviewQuestion() && !$this->quiz->isQuizSummaryHide()) {

            $message_context_001 = 'placeholder: Quiz';
            if (version_compare('3.2.0', LEARNDASH_VERSION) === 1) {
                $message_context_001 = 'Quiz Summary';
            }

            ?>
        <input type="button" name="checkSingle" value="<?php
            echo esc_html(SFWD_LMS::get_template(
                'learndash_quiz_messages',
                array(
                    'quiz_post_id' => $this->quiz->getID(),
                    'context' => 'quiz_quiz_summary_button_label',
                    'message' => __('Quiz Summary', 'learndash-advanced-quizzes'),
                )
            ));
            ?>" class="wpProQuiz_button wpProQuiz_QuestionButton" style="float: right;">
        <?php } else {?>
        <input type="button" name="checkSingle" value="<?php

            $message_context_002 = 'placeholder: Quiz';
            if (version_compare('3.2.0', LEARNDASH_VERSION) === 1) {
                $message_context_002 = 'Finish Quiz Button Label';
            }

            echo esc_html(SFWD_LMS::get_template(
                'learndash_quiz_messages',
                array(
                    'quiz_post_id' => $this->quiz->getID(),
                    'context' => 'quiz_finish_button_label',
                    'message' => __('Finish Quiz', 'learndash-advanced-quizzes'),
                )
            )
            )
            ?>" class="wpProQuiz_button wpProQuiz_QuestionButton" style="float: right;">
        <?php }?>

        <div style="clear: both;"></div>
    </div>
    <?php }?>
</div>
    <?php
    if (empty($globalPoints)) {
                $globalPoints = 1;
            }
            return array('globalPoints' => $globalPoints, 'json' => $json, 'catPoints' => $catPoints);
        }

        /* public function showLoadQuizBox(){   
            $message_context_009 = 'placeholder: Quiz';
            if (version_compare('3.2.0', LEARNDASH_VERSION) === 1) {
                $message_context_009 = 'quiz is loading... Label';
            } ?>   
            <div style="display: none;" class="wpProQuiz_loadQuiz">
                <p>
                    <?php _e('Quiz is loading...', 'learndash-advanced-quizzes');?>
                </p>
            </div>
            <?php
        } */
        private function showLoadQuizBox() {
            echo SFWD_LMS::get_template( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Need to output HTML.
                'quiz/partials/show_quiz_load_box.php',
                array(
                    'quiz_view'      => $this,
                    'quiz'           => $this->quiz,
                    'shortcode_atts' => $this->_shortcode_atts,
                )
            );
        }
    }
new WpProQuiz_View_FrontQuiz();