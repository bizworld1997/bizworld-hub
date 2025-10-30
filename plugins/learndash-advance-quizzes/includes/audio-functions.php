<?php
/**
 * Adds ability to have "Audio / Open Answer" questions in Wp Pro Quiz
 *
 * @since 2.2.0
 *
 * @package LearnDash\Audio
 * 
 * */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the Audio post type.
 *
 * Holds the responses of Audio questions submitted by the user.
 * Fires on `init` hook.
 *
 * @since 2.2.0
 */
function learndash_register_audio_post_type() {

	$labels = array(
		'name'                     => esc_html_x( 'Submitted Audios', 'Post Type General Name', 'learndash-advanced-quizzes' ),
		'singular_name'            => esc_html_x( 'Submitted Audio', 'Post Type Singular Name', 'learndash-advanced-quizzes' ),
		'menu_name'                => esc_html__( 'Submitted Audios', 'learndash-advanced-quizzes' ),
		'name_admin_bar'           => esc_html__( 'Submitted Audios', 'learndash-advanced-quizzes' ),
		'parent_item_colon'        => esc_html__( 'Parent Submitted Audio:', 'learndash-advanced-quizzes' ),
		'all_items'                => esc_html__( 'All Submitted Audios', 'learndash-advanced-quizzes' ),
		'add_new_item'             => esc_html__( 'Add New Submitted Audio', 'learndash-advanced-quizzes' ),
		'add_new'                  => esc_html__( 'Add New', 'learndash-advanced-quizzes' ),
		'new_item'                 => esc_html__( 'New Submitted Audio', 'learndash-advanced-quizzes' ),
		'edit_item'                => esc_html__( 'Edit Submitted Audio', 'learndash-advanced-quizzes' ),
		'update_item'              => esc_html__( 'Update Submitted Audio', 'learndash-advanced-quizzes' ),
		'view_item'                => esc_html__( 'View Submitted Audio', 'learndash-advanced-quizzes' ),
		'view_items'               => esc_html__( 'View Submitted Audios', 'learndash-advanced-quizzes' ),
		'search_items'             => esc_html__( 'Search Submitted Audios', 'learndash-advanced-quizzes' ),
		'not_found'                => esc_html__( 'Submitted Audio Not found', 'learndash-advanced-quizzes' ),
		'not_found_in_trash'       => esc_html__( 'Submitted Audio Not found in Trash', 'learndash-advanced-quizzes' ),
		'item_published'           => esc_html__( 'Submitted Audio Published', 'learndash-advanced-quizzes' ),
		'item_published_privately' => esc_html__( 'Submitted Audio Published Privately', 'learndash-advanced-quizzes' ),
		'item_reverted_to_draft'   => esc_html__( 'Submitted Audio Reverted to Draft', 'learndash-advanced-quizzes' ),
		'item_scheduled'           => esc_html__( 'Submitted Audio Scheduled', 'learndash-advanced-quizzes' ),
		'item_updated'             => esc_html__( 'Submitted Audio Updated', 'learndash-advanced-quizzes' ),

	);

	$capabilities = array(
		'edit_audio'          => 'edit_audio',
		'read_audio'          => 'read_audio',
		'delete_audio'        => 'delete_audio',
		'edit_audios'         => 'edit_audios',
		'edit_others_audios'  => 'edit_others_audios',
		'publish_audios'      => 'publish_audios',
		'read_private_audios' => 'read_private_audios',
		'manage_options' => 'read_private_audios',
    	'create_audio' => false, // Removes support for the "Add New" function ( use 'do_not_allow' instead of false for multisite set ups )

	);

	if ( learndash_is_admin_user() ) {
		$show_in_admin_bar = false;
	} elseif ( learndash_is_group_leader_user() ) {
		$show_in_admin_bar = false;
	} else {
		$show_in_admin_bar = false;
	}

	$show_in_rest = LearnDash_REST_API::enabled( learndash_get_post_type_slug( 'audio' ) ) || LearnDash_REST_API::gutenberg_enabled( learndash_get_post_type_slug( 'audio' ) );
	$is_group_leader = learndash_is_group_leader_user();

    // Set the $show variable based on whether the user is a group leader or not
    $show = $is_group_leader ? true : false;
	$args = array(
		'label'               => esc_html__( 'Audio', 'learndash-advanced-quizzes' ),
		// translators: quiz, question.
		'description'         => sprintf( esc_html_x( 'Submitted Audios via a %1$s %2$s.', 'placeholder: quiz, question', 'learndash-advanced-quizzes' ), learndash_get_custom_label_lower( 'quiz' ), learndash_get_custom_label_lower( 'question' ) ),
		'labels'              => $labels,
		'supports'            => array( 'title', 'editor', 'comments', 'author' ),
		'hierarchical'        => false,
		'public'              => true,
		'show_ui'             => true,
		'show_in_menu'        => $show,
		'show_in_admin_bar'   => $show_in_admin_bar,
		'query_var'           => true,
		'rewrite'             => array( 'slug' => 'audio' ),
		'menu_position'       => 5,
		'show_in_nav_menus'   => false,
		'can_export'          => true,
		'has_archive'         => false,
		'show_in_rest'        => false,
		'exclude_from_search' => true,
		'publicly_queryable'  => true,
		'capability_type' 	  => 'audio',
		'capabilities'        => $capabilities,
		'map_meta_cap'        => true,
	);
	/** This filter is documented in includes/ld-audio-uploads.php */
	$args = apply_filters( 'learndash-cpt-options', $args, 'sfwd-audios' );

	register_post_type( 'sfwd-audios', $args );
}

add_action( 'init', 'learndash_register_audio_post_type' );


function learndash_add_audio_caps() {
	$admin_role = get_role( 'administrator' );
	if ( ( $admin_role ) && ( $admin_role instanceof WP_Role ) ) {
		$admin_role->add_cap( 'edit_audio' );
		$admin_role->add_cap( 'read_audio' );
		$admin_role->add_cap( 'delete_audio' );
		$admin_role->add_cap( 'edit_audios' );
		$admin_role->add_cap( 'edit_others_audios' );
		$admin_role->add_cap( 'read_private_audios' );
		$admin_role->add_cap( 'edit_published_audios' );
		$admin_role->add_cap( 'edit_private_audios' );
		$admin_role->add_cap( 'delete_published_audios' );
		$admin_role->add_cap( 'delete_private_audios' );
		$admin_role->add_cap( 'delete_others_audios' );
		$admin_role->add_cap( 'delete_audios' );
	}

	$group_leader_role = get_role( 'group_leader' );
	if ( ( $group_leader_role ) && ( $group_leader_role instanceof WP_Role ) ) {
		$group_leader_role->add_cap( 'edit_audio' );
		$group_leader_role->add_cap( 'read_audio' );
		$group_leader_role->add_cap( 'delete_audio' );
		$group_leader_role->add_cap( 'edit_audios' );
		$group_leader_role->add_cap( 'edit_others_audios' );
		$group_leader_role->add_cap( 'read_private_audios' );
		$group_leader_role->add_cap( 'edit_published_audios' );
		$group_leader_role->add_cap( 'edit_private_audios' );
		$group_leader_role->add_cap( 'delete_published_audios' );
		$group_leader_role->add_cap( 'delete_private_audios' );
		$group_leader_role->add_cap( 'delete_others_audios' );
		$group_leader_role->add_cap( 'delete_audios' );
	
	}
}

add_action( 'init', 'learndash_add_audio_caps' );

/**
 * Adds a new audio response.
 *
 * Called from `LD_QuizPro::checkAnswers()` via AJAX.
 *
 * @since 2.2.0
 *
 * @param string                   $response      audio response.
 * @param WpProQuiz_Model_Question $this_question Pro quiz question object.
 * @param WpProQuiz_Model_Quiz     $quiz          Pro Quiz object.
 * @param array|null               $post_data     Optional. Quiz information and answers. Default null.
 *
 * @return boolean|int|WP_Error Returns audio ID or `WP_Error` if the audio could not be created.
 */
function learndash_add_new_audio_response( $response, $this_question, $quiz, $post_data = null, $getGradingProgression='not_graded' ) {
	if ( ! is_a( $this_question, 'WpProQuiz_Model_Question' ) || ! is_a( $quiz, 'WpProQuiz_Model_Quiz' ) ) {
		return false;
	}
	
	$user = wp_get_current_user();

	// audio args defaults.
	$audio_args = array(
		'post_title'  => $this_question->getTitle(),
		'post_status' => 'draft',
		'post_type'   => 'sfwd-audios',
		'post_author' => $user->ID,
	);

	$audio_data = $this_question->getAnswerData();
	$audio_data = array_shift( $audio_data );

	// switch on grading progression in order to set post status.
	switch ($getGradingProgression) {
		case 'not-graded-none':
			$audio_args['post_status'] = 'not_graded';
			break;
		case 'not-graded-full':
			$audio_args['post_status'] = 'not_graded';
			break;
		case 'graded-full':
			$audio_args['post_status'] = 'graded';
			break;
		default:
			// This code will run if $getGradingProgression doesn't match any of the specified cases
			$audio_args['post_status'] = 'not_graded'; // Default case
			break;
	}

	// switch on graded type to handle the response
	// used a switch in case we add more types.
	$audio_args['post_content'] = esc_html__( 'See Audio below.', 'learndash-advanced-quizzes' );
	
	/**
	 * Filters new audio submission `wp_insert_post` arguments.
	 *
	 * @param array $audio_args An array of audio arguments.
	 */
	$audio_args = apply_filters( 'learndash_new_audio_submission_args', $audio_args );
	$audio_id   = wp_insert_post( $audio_args );

	if ( ! empty( $audio_id ) ) {
		if ( ( isset( $post_data['quiz_id'] ) ) && ( ! empty( $post_data['quiz_id'] ) ) ) {
			$quiz_id = absint( $post_data['quiz_id'] );
		} else {
			$quiz_id = learndash_get_quiz_id_by_pro_quiz_id( $this_question->getQuizId() );
		}

		if ( isset( $post_data['course_id'] ) ) {
			$course_id = intval( $post_data['course_id'] );
			if ( ! empty( $course_id ) ) {
				$lesson_id = learndash_course_get_single_parent_step( $course_id, $quiz_id );
			} else {
				$lesson_id = 0;
			}
		} else {
			$course_id = learndash_get_course_id( $quiz_id );
			$lesson_id = learndash_get_lesson_id( $quiz_id );
		}
		update_post_meta($audio_id, 'grading_progression', $getGradingProgression);
		update_post_meta( $audio_id, 'question_id', $this_question->getId() );
		update_post_meta( $audio_id, 'quiz_pro_id', $this_question->getQuizId() );
		update_post_meta( $audio_id, 'quiz_id', $this_question->getQuizId() );
		
        update_post_meta($audio_id, 'course_id', $course_id);
        update_post_meta($audio_id, 'lesson_id', $lesson_id);

        update_post_meta($audio_id, 'quiz_post_id', $quiz->getPostId());
        update_post_meta($audio_id, 'question_post_id', $this_question->getQuestionPostId());

        update_post_meta($audio_id, 'audio_file', esc_url($response));

        return $audio_id;
    }
	
    /**
     * Fires after a new audio is submitted.
     *
     * @param int   $audio_id  The new audio ID created after audio submission.
     * @param array $audio_arg An array of audio arguments.
     */
    do_action('ldavq_new_audio_submitted', $audio_id, $audio_args);

    return $audio_id;
}

/**
 * Gets the audio data for this particular submission
 *
 * Loop through all the Audios and return the quiz that matches as soon as it's found
 *
 * @since 2.2.0
 *
 * @param int     $quiz_id     Quiz ID.
 * @param int     $question_id Question ID.
 * @param WP_Post $audio       The `WP_Post` audio object.
 *
 * @return mixed The submitted audio data.
 */
function learndash_get_submitted_audio_data( $quiz_id, $question_id, $audio ) {
	$users_quiz_data = get_user_meta( $audio->post_author, '_sfwd-quizzes', true );
	if ( ( ! empty( $users_quiz_data ) ) && ( is_array( $users_quiz_data ) ) ) {
		if ( ( $audio ) && ( is_a( $audio, 'WP_Post' ) ) ) {
			$audio_quiz_time = get_post_meta( $audio->ID, 'quiz_time', true );
		} else {
			$audio_quiz_time = null;
		}

		foreach ( $users_quiz_data as $quiz_data ) {
			// We check for a match on the quiz time from the audio postmeta first.
			// If the audio_quiz_time is not empty and does NOT match then continue.
			if ( ( absint( $audio_quiz_time ) ) && ( isset( $quiz_data['time'] ) ) && ( absint( $audio_quiz_time ) !== absint( $quiz_data['time'] ) ) ) {
				continue;
			}
			if ( empty( $quiz_data['pro_quizid'] ) || $quiz_id != $quiz_data['pro_quizid'] || ! isset( $quiz_data['has_graded'] ) || false == $quiz_data['has_graded'] ) {
				continue;
			}

			if ( ( isset( $quiz_data['graded'] ) ) && ( ! empty( $quiz_data['graded'] ) ) ) {
				foreach ( $quiz_data['graded'] as $key => $graded_question ) {
					if ( ( $key == $question_id ) && ( $audio->ID == $graded_question['post_id'] ) ) {
						return $quiz_data['graded'][ $key ];
					}
				}
			}
		}
	}
}

/**
 * Updates the user's submitted audio data.
 *
 * Finds the audio in this particular quiz attempt in the user's meta and updates its data.
 *
 * @since 2.2.0
 *
 * @param int     $quiz_id         Quiz ID.
 * @param int     $question_id     Question ID.
 * @param WP_Post $audio           The `WP_Post` audio object.
 * @param array   $submitted_audio Submitted audio data.
 */
function learndash_update_submitted_audio_data( $quiz_id, $question_id, $audio, $submitted_audio ) {
	$users_quiz_data = get_user_meta( $audio->post_author, '_sfwd-quizzes', true );

	if ( ( $audio ) && ( is_a( $audio, 'WP_Post' ) ) ) {
		$audio_quiz_time = get_post_meta( $audio->ID, 'quiz_time', true );
	} else {
		$audio_quiz_time = null;
	}

	$quizdata_changed = array();

	foreach ( $users_quiz_data as $quiz_key => $quiz_data ) {
		// We check for a match on the quiz time from the audio postmeta first.
		// If the audio_quiz_time is not empty and does NOT match then continue.
		if ( ( absint( $audio_quiz_time ) ) && ( isset( $quiz_data['time'] ) ) && ( absint( $audio_quiz_time ) !== absint( $quiz_data['time'] ) ) ) {
			continue;
		}

		if ( $quiz_id != $quiz_data['pro_quizid'] || ! isset( $quiz_data['has_graded'] ) || false == $quiz_data['has_graded'] ) {
			continue;
		}

		foreach ( $quiz_data['graded'] as $question_key => $graded_question ) {
			if ( ( $question_key == $question_id ) && ( $audio->ID == $graded_question['post_id'] ) && !empty( $submitted_audio ) ) {
				$users_quiz_data[ $quiz_key ]['graded'][ $question_key ] = $submitted_audio;
				if ( ( isset( $submitted_audio['status'] ) ) && ( 'graded' === $submitted_audio['status'] ) ) {
					$quizdata_changed[] = $users_quiz_data[ $quiz_key ];
				}
			}
		}
	}
	$log_message = sprintf( 
		__( 'User with ID %1$d has updated audio question for quiz %2$s.', '' ),
		get_current_user_id(),
		get_the_title( $submitted_audio['quiz_id'] ) 
	);
	
	Custom_Interface_For_Advance_Quizzes_WP_Logging::add( 
		$title 		= __( 'Audio Updated', '' ), 
		$message 	= $log_message, 
		$parent 	= absint( $post_id ), 
		$type 		= 'event' 
	);
	update_user_meta( $audio->post_author, '_sfwd-quizzes', $users_quiz_data );

	/**
	 * Fires after the audio response data is updated.
	 *
	 * @param int     $quiz_id         Quiz ID.
	 * @param int     $question_id     Question ID.
	 * @param WP_Post $audio           WP_Post object for audio.
	 * @param array   $submitted_audio An array of submitted audio data.
	 */
	do_action( 'ldavq_audio_response_data_updated', $quiz_id, $question_id, $audio, $submitted_audio );
}

/**
 * Updates the user's quiz data.
 *
 * Finds this particular quiz attempt in the user's meta and updates its data.
 *
 * @since 2.2.0
 *
 * @param int     $quiz_id         Quiz ID.
 * @param int     $question_id     Question ID.
 * @param array   $updated_scoring An array of updated quiz scoring data.
 * @param WP_Post $audio           The `WP_Post` audio object.
 */
function ld_update_quiz_data( $quiz_id, $question_id, $updated_scoring, $audio ) {
	$affected_quiz_keys = array();

	$users_quiz_data = get_user_meta( $audio->post_author, '_sfwd-quizzes', true );

	if ( ( $audio ) && ( is_a( $audio, 'WP_Post' ) ) ) {
		$audio_quiz_time = get_post_meta( $audio->ID, 'quiz_time', true );
	} else {
		$audio_quiz_time = null;
	}

	// We need to find the user meta quiz to matches the audio being scored.
	foreach ( $users_quiz_data as $quiz_key => $quiz_data ) {

		// We check for a match on the quiz time from the audio postmeta first.
		// If the eaudio_quiz_time is not empty and does NOT match then continue.
		if ( ( absint( $audio_quiz_time ) ) && ( isset( $quiz_data['time'] ) ) && ( absint( $audio_quiz_time ) !== absint( $quiz_data['time'] ) ) ) {
			continue;
		}

		if ( ( $quiz_id != $quiz_data['pro_quizid'] ) || ( ! isset( $quiz_data['has_graded'] ) ) || ( false == $quiz_data['has_graded'] ) ) {
			continue;
		}

		if ( ( ! isset( $quiz_data['graded'][ $question_id ]['post_id'] ) ) || ( $quiz_data['graded'][ $question_id ]['post_id'] != $audio->ID ) ) {
			continue;
		}

		$affected_quiz_keys[] = $quiz_key;

		// update total score.
		$users_quiz_data[ $quiz_key ]['score'] = $users_quiz_data[ $quiz_key ]['score'] + $updated_scoring['score_difference'];

		// update total points.
		$users_quiz_data[ $quiz_key ]['points'] = $users_quiz_data[ $quiz_key ]['points'] + $updated_scoring['points_awarded_difference'];

		// update total score percentage.
		$updated_percentage                         = ( $users_quiz_data[ $quiz_key ]['points'] / $users_quiz_data[ $quiz_key ]['total_points'] ) * 100;
		$users_quiz_data[ $quiz_key ]['percentage'] = round( $updated_percentage, 2 );

		// update passing score.
		$quizmeta                             = get_post_meta( $quiz_data['quiz'], '_sfwd-quiz', true );
		$passingpercentage                    = intVal( $quizmeta['sfwd-quiz_passingpercentage'] );
		$users_quiz_data[ $quiz_key ]['pass'] = ( $users_quiz_data[ $quiz_key ]['percentage'] >= $passingpercentage ) ? 1 : 0;

		learndash_update_quiz_statistics( $quiz_id, $question_id, $updated_scoring, $audio, $users_quiz_data[ $quiz_key ] );
		learndash_update_quiz_activity( $audio->post_author, $users_quiz_data[ $quiz_key ] );
	}
	$log_message = sprintf( 
		__( 'User with ID %1$d has updated the attempt for quiz %2$s.', '' ),
		get_current_user_id(),
		get_the_title( $quiz_id ) 
	);
	
	Custom_Interface_For_Advance_Quizzes_WP_Logging::add( 
		$title 		= __( 'Audio Updated', '' ), 
		$message 	= $log_message, 
		$parent 	= absint( $post_id ), 
		$type 		= 'event' 
	);
	update_user_meta( $audio->post_author, '_sfwd-quizzes', $users_quiz_data );

	if ( ! empty( $affected_quiz_keys ) ) {
		foreach ( $affected_quiz_keys as $quiz_key ) {
			if ( isset( $users_quiz_data[ $quiz_key ] ) ) {
				$send_quiz_completed = true;

				if ( ( isset( $users_quiz_data[ $quiz_key ]['has_graded'] ) ) && ( true === $users_quiz_data[ $quiz_key ]['has_graded'] ) ) {
					if ( ( isset( $users_quiz_data[ $quiz_key ]['graded'] ) ) && ( ! empty( $users_quiz_data[ $quiz_key ]['graded'] ) ) ) {
						foreach ( $users_quiz_data[ $quiz_key ]['graded'] as $grade_item ) {
							if ( ( isset( $grade_item['status'] ) ) && ( 'graded' !== $grade_item['status'] ) ) {
								$send_quiz_completed = false;
							}
						}
					}
				}
				if ( true === $send_quiz_completed ) {
					if ( isset( $users_quiz_data[ $quiz_key ]['course'] ) ) {
						$course_id = intval( $users_quiz_data[ $quiz_key ]['course'] );
					} else {
						$course_id = learndash_get_course_id( $audio->ID );
					}

					learndash_process_mark_complete( $audio->post_author, $users_quiz_data[ $quiz_key ]['quiz'], false, $course_id );

					/** This action is documented in includes/ld-users.php */
					do_action( 'ldavq_quiz_completed', $users_quiz_data[ $quiz_key ], get_user_by( 'ID', $audio->post_author ) );
				}
			}
		}
	}

	/**
	 * Fires after the audio quiz data is updated.
	 *
	 * @param int     $quiz_id         Quiz ID.
	 * @param int     $question_id     Question ID.
	 * @param array   $updated_scoring An array of updated audio scoring data.
	 * @param WP_Post $audio           WP_Post object for audio.
	 */
	do_action( 'ldavq_audio_quiz_data_updated', $quiz_id, $question_id, $updated_scoring, $audio );
}

/**
 * Handles the AJAX file upload for an audio question.
 *
 * Fires on `learndash_upload_audios` AJAX action.
 *
 * @since 2.2.0
 *
 * Runs checks for needing information, or will die and send an error back to browser
 */
function learndash_upload_audios() {

	if ( ! isset( $_POST['nonce'] ) || ( ! empty( $_POST['uploadfile'] ) ) || ! isset( $_POST['question_id'] ) ) {
		wp_send_json_error();
		die();
	}

	$nonce       = $_POST['nonce'];
	$question_id = intval( $_POST['question_id'] );
	if ( empty( $question_id ) ) {
		wp_send_json_error();
		die();
	}

	/**
	 * Changes in v2.5.4 to include the question_id as part of the nonce
	 */
	// if ( ! wp_verify_nonce( $nonce, 'learndash-upload-audio-' . $question_id ) ) {
	// 	wp_send_json_error();
	// 	die( 'Security check' );
	// } 
	// else {
	$file_desc = learndash_audio_fileupload_processes( $_FILES['uploadfiles'], $question_id );
	if ( ! empty( $file_desc ) ) {
		$file_desc['message'] = esc_html__( 'Audio upload success.', 'learndash-advanced-quizzes' );
		wp_send_json_success( $file_desc );
		$log_message = sprintf( 
			__( 'User with ID %1$d has uploaded an audio .', '' ),
			get_current_user_id(),
			'' 
		);
		
		Custom_Interface_For_Advance_Quizzes_WP_Logging::add( 
			$title 		= __( 'Audio Updated', '' ), 
			$message 	= $log_message, 
			$parent 	= absint( $post_id ), 
			$type 		= 'event' 
		);
	} else {
		$log_message = sprintf( 
			__( 'User with ID %1$d upload audio failed .', '' ),
			get_current_user_id(),
			'' 
		);
		
		Custom_Interface_For_Advance_Quizzes_WP_Logging::add( 
			$title 		= __( 'Audio Updated', '' ), 
			$message 	= $log_message, 
			$parent 	= absint( $post_id ), 
			$type 		= 'event' 
		);
		wp_send_json_error(
			array(
				'message' => esc_html__( 'Unknown error.', 'learndash-advanced-quizzes' ),
			)
		);
	}
	die();
	// }
}

add_action( 'wp_ajax_learndash_upload_audio', 'learndash_upload_audios' );
add_action( 'wp_ajax_nopriv_learndash_upload_audio', 'learndash_upload_audios' );


/**
 * Handles the file uploads for the audios.
 *
 * @since 2.2.0
 *
 * @param array $uploadfiles  An array of uploaded files data.
 * @param int   $question_id Question ID.
 *
 * @return array An array of file data like file name and link.
 */
function learndash_audio_fileupload_processes( $uploadfiles, $post_id ) {
	
	if ( is_array( $uploadfiles ) ) {

		foreach ( $uploadfiles['name'] as $key => $value ) {
			// look only for uploded files.
			if ( 0 == $uploadfiles['error'][ $key ] ) {

				$filetmp = $uploadfiles['tmp_name'][ $key ];

				// clean filename.
				$filename = learndash_clean_filename( $uploadfiles['name'][ $key ] );

				// extract extension.
				if ( ! function_exists( 'wp_get_current_user' ) ) {
					include ABSPATH . 'wp-includes/pluggable.php';
				}

				// Before this function we have already validated the file extention/type via the function learndash_check_upload
				// @2.5.4.
				$file_title = pathinfo( basename( $filename ), PATHINFO_FILENAME );
				$file_ext   = pathinfo( basename( $filename ), PATHINFO_EXTENSION );

				$upload_dir      = wp_upload_dir();
				$upload_dir_base = str_replace( '\\', '/', $upload_dir['basedir'] );
				$upload_url_base = $upload_dir['baseurl'];
				$upload_dir_path = $upload_dir_base . '/Audios';
				$upload_url_path = $upload_url_base . '/Audios/';

				if ( ! file_exists( $upload_dir_path ) ) {
					if ( is_writable( dirname( $upload_dir_path ) ) ) {
						wp_mkdir_p( $upload_dir_path );
					} else {
						die( esc_html__( 'Unable to write to UPLOADS directory. Is this directory writable by the server?', 'learndash-advanced-quizzes' ) );
					}
				}

				// Add an index.php file to prevent directory browesing.
				$_index = trailingslashit( $upload_dir_path ) . 'index.php';
				if ( ! file_exists( $_index ) ) {
					learndash_put_directory_index_file( $_index );
				}

				$file_time = microtime( true ) * 100;
				$filename  = sprintf( 'audio_%d_%d_%s.%s', $post_id, $file_time, $file_title, $file_ext );

				/**
				 * Filters the audio upload filename.
				 *
				 * @since 3.2.0
				 *
				 * @param string $filename   File name.
				 * @param int    $post_id    Post ID.
				 * @param string $file_time  Unix timestamp.
				 * @param string $file_title Title of the file.
				 * @param string $file_ext   File extention.
				 */
				$filename = apply_filters( 'learndash_audio_upload_filename', $filename, $post_id, $file_time, $file_title, $file_ext );

				/**
				 * Check if the filename already exist in the directory and rename the
				 * file if necessary
				 */
				$i = 0;

				$file_title = pathinfo( basename( $filename ), PATHINFO_FILENAME );
				$file_ext   = pathinfo( basename( $filename ), PATHINFO_EXTENSION );

				while ( file_exists( $upload_dir_path . '/' . $filename ) ) {
					$i++;
					$filename = $file_title . '_' . $i . '.' . $file_ext;
				}

				$filedest    = $upload_dir_path . '/' . $filename;
				$destination = $upload_url_path . $filename;

				/**
				 * Check write permissions
				 */
				if ( ! is_writeable( $upload_dir_path ) ) {
					die( esc_html__( 'Unable to write to directory. Is this directory writable by the server?', 'learndash-advanced-quizzes' ) );
				}

				/**
				 * Save temporary file to uploads dir
				 */
				if ( ! @move_uploaded_file( $filetmp, $filedest ) ) {
					echo sprintf(
						// translators: placeholder: temporary file, file destination.
						esc_html__( 'Error, the file %1$s could not be moved to: %2$s', 'learndash-advanced-quizzes' ),
						esc_html( $filetmp ),
						esc_html( $filedest )
					);
					continue;
				}

				/**
				 * Add upload meta to database
				 */
				$file_desc             = array();
				$file_desc['filename'] = $filename;
				$file_desc['filelink'] = $destination;
				return $file_desc;
			}
		}
	}
	return array();
}

/**
 * Updates the audios post meta with a reference to the quiz attempt user meta.
 *
 * Fires on `learndash_audio_submitted` hook.
 *
 * @since 3.1.0
 *
 * @param array   $quizdata Optional. An array of quiz attempt data. Default empty array.
 * @param WP_User $user     The `WP_User` instance.
 */
function learndash_audio_submitted_update_audios( $quizdata, $user ) {
	if ( is_array( $quizdata ) ) {
		if ( ( isset( $quizdata['time'] ) ) && ( ! empty( $quizdata['time'] ) ) ) {
			if ( ( isset( $quizdata['has_graded'] ) ) && ( true === $quizdata['has_graded'] ) ) {
				if ( ( isset( $quizdata['graded'] ) ) && ( ! empty( $quizdata['graded'] ) ) ) {
					foreach ( $quizdata['graded'] as $question_id => $graded_data ) {
						if ( isset( $graded_data['post_id'] ) ) {
							$audio_post_id = absint( $graded_data['post_id'] );
							if ( ! empty( $audio_post_id ) ) {

								// Update the audio post_status.
								if ( isset( $graded_data['status'] ) ) {
									$audio_post = array(
										'ID'          => $audio_post_id,
										'post_status' => esc_attr( $graded_data['status'] ),
									);
									wp_update_post( $audio_post );
								}

								$quiz_time = get_post_meta( $audio_post_id, 'quiz_time', true );
								if ( ! $quiz_time ) {
									update_post_meta( $audio_post_id, 'quiz_time', $quizdata['time'] );
								}
							}
						}
					}
				}
			}
		}
	}
}
add_action( 'learndash_audio_submitted', 'learndash_audio_submitted_update_audios', 1, 2 );
 
add_filter( 'the_content', 'learndash_audio_the_content_player', 1 );
function learndash_audio_the_content_player( $content ) {

    // Check if we're inside the main loop in a single Post.
    if ( is_singular() && in_the_loop() && is_main_query() ) {
		global $post;
		$post_type = get_post_type($post->ID);
		if( $post_type == 'sfwd-audios' ) {
			ob_start();
			$audio_file = get_post_meta( $post->ID, 'audio_file', true );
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
			
			$page = ob_get_contents();
			ob_end_clean();
			return $content.'<br>'. $page;
		}
    }

    return $content;
}

/**
 * Return the Usermeta Quiz array for the Audio Post ID.
 *
 * @since 3.2.3
 * @param int $audio_post_id audio Post ID.
 * @param int $user_id       User ID.
 */
function learndash_get_user_quiz_entry_for_audio( $audio_post_id = 0, $user_id = 0 ) {
	$audio_post_id = absint( $audio_post_id );
	if ( ! empty( $audio_post_id ) ) {
		$audio_post = get_post( $audio_post_id );
		if ( ( $audio_post ) && ( is_a( $audio_post, 'WP_Post' ) ) && ( learndash_get_post_type_slug( 'audio' ) === $audio_post->post_type ) ) {
			if ( empty( $user_id ) ) {
				$user_id = absint( $audio_post->post_author );
			}
			$quiz_pro_id = get_post_meta( $audio_post->ID, 'quiz_pro_id', true );
			$quiz_time   = get_post_meta( $audio_post->ID, 'quiz_time', true );
			if ( ( ! empty( $user_id ) ) && ( ! empty( $quiz_pro_id ) ) && ( ! empty( $quiz_time ) ) ) {
				$user_audios = get_user_meta( $user_id, '_sfwd-audios', true );
				if ( ! empty( $user_audios ) ) {
					foreach ( $user_audios as $q_idx => $user_quiz ) {
						if ( ( isset( $user_quiz['pro_quizid'] ) ) && ( absint( $quiz_pro_id ) === absint( $user_quiz['pro_quizid'] ) ) ) {
							if ( ( isset( $user_quiz['time'] ) ) && ( absint( $quiz_time ) === absint( $user_quiz['time'] ) ) ) {
								if ( ( isset( $user_quiz['graded'] ) ) && ( ! empty( $user_quiz['graded'] ) ) ) {
									foreach ( $user_quiz['graded'] as $key => $graded_question ) {
										if ( absint( $audio_post_id ) === absint( $graded_question['post_id'] ) ) {
											$user_quiz['usermeta_idx'] = absint( $q_idx );
											return $user_quiz;
										}
									}
								}
							}
						}
					}
				}
			}
		}
	}
}