<?php

/**
 * Abort if this file is accessed directly.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if (class_exists('LD_QuizPro')) {
class LD_Quiz_Pro_Extension {

    private $negative_marking = 'no';
    private $positive_marking = 'no';
    private $unanswered_negative_marking = 'no';

    private $save_quiz = false;

	/**
	 * Constructor.
	 */
	public  function __construct( ) {

		$this->save_quiz = false;

		add_action( 'wp_ajax_ld_advance_resume_quiz', array( $this, 'ld_advance_resume_quiz_data' ) ,20, 1);
		add_action( 'wp_ajax_nopriv_ld_advance_resume_quiz', array( $this, 'ld_advance_resume_quiz_data' ) ,20, 1);

		add_action( 'wp_ajax_ld_advance_save_quiz_pro', array( $this, 'ld_advance_save_quiz_pro_handler' ) ,20, 1);
		add_action( 'wp_ajax_nopriv_ld_advance_save_quiz_pro', array( $this, 'ld_advance_save_quiz_pro_handler' ) ,20, 1);

		add_action( 'wp_ajax_ld_advance_adv_quiz_pro_ajax', array( $this, 'ld_advance_adv_quiz_pro_ajax' ) ,20, 1);
		add_action( 'wp_ajax_nopriv_ld_advance_adv_quiz_pro_ajax', array( $this, 'ld_advance_adv_quiz_pro_ajax' ) ,20, 1);
		add_action( 'wp_pro_quiz_completed_quiz', array( $this, 'wp_pro_quiz_completed_quiz_cb' ) ,20, 1);
		add_action( 'wp_pro_quiz_completed_quiz', array( $this, 'wp_pro_quiz_completed' ) ,999, 1);
		add_action( 'wp_pro_quiz_completed_quiz', array( $this, 'set_results_array_for_default' ) ,1, 1);


		$this->negative_marking = get_option( "ld_retake_negative_marking", 'no' );
		$this->positive_marking = get_option("ld_retake_positive_marking", 'no');
		$this->unanswered_negative_marking = @get_option( 'ld_aq_unanswered_negative_marking', 'no' );

		add_filter( 'learndash_content', [$this, 'display_quiz_availability_message'], 1, 2 );
		add_filter( 'learndash_settings_fields', [$this, 'add_quiz_availability_settings_fields'], 1, 2 );
		add_filter( 'learndash_metabox_save_fields_learndash-quiz-access-settings', [$this, 'save_quiz_availability_settings_fields'], 31, 3 );
	}

	public function wp_pro_quiz_completed_quiz_cb( $statistic_ref_id = 0) {
		$ld_aq_keep_finished_history = get_option( 'ld_aq_keep_finished_history', '');
		if( $ld_aq_keep_finished_history !== 'yes' ) return; //bail here if " "Resume" button on unfinished quizzes only" setting not enabled

            $user_id = get_current_user_id();
            $quiz_pro_id = isset($_POST['quizId']) ? absint($_POST['quizId']) : null;
            $quiz_post_id = isset($_POST['quiz']) ? absint($_POST['quiz']) : null;
            $log_message = sprintf( 
                __( 'User with ID %1$d has submitted the quiz %2$s.', '' ),
                get_current_user_id(),
                get_the_title( $quiz_post_id ) 
            );
            
            Custom_Interface_For_Advance_Quizzes_WP_Logging::add( 
                $title 		= __( 'Quiz Submitted', '' ), 
                $message 	= $log_message, 
                $parent 	= absint( $quiz_post_id ), 
                $type 		= 'event' 
            );

			$ld_advanced_quiz_saved_data = get_user_meta( $user_id, '_ld_advanced_quiz_saved_data', true );

			if( !empty( $ld_advanced_quiz_saved_data ) && isset($ld_advanced_quiz_saved_data[$quiz_pro_id]) ) {
				unset($ld_advanced_quiz_saved_data[$quiz_pro_id]);
				update_user_meta( $user_id, '_ld_advanced_quiz_saved_data', $ld_advanced_quiz_saved_data );
			}
    }

    public function add_quiz_availability_settings_fields($setting_option_fields, $settings_metabox_key) {
        if( $settings_metabox_key === 'learndash-quiz-access-settings' ) {
            global $post;
            $saved_quiz_settings = learndash_get_setting($post);

            $setting_option_fields['ld_aq_quiz_availability_enabled'] = !isset($saved_quiz_settings['ld_aq_quiz_availability_enabled']) ? '' : $saved_quiz_settings['ld_aq_quiz_availability_enabled'];
            $setting_option_fields['ld_aq_quiz_availabilityFrom'] = !isset($saved_quiz_settings['ld_aq_quiz_availabilityFrom']) ? 0 : $saved_quiz_settings['ld_aq_quiz_availabilityFrom'];
            $setting_option_fields['ld_aq_quiz_availabilityTo'] = !isset($saved_quiz_settings['ld_aq_quiz_availabilityTo']) ? 0 : $saved_quiz_settings['ld_aq_quiz_availabilityTo'];

            $new_setting_option_fields = [
                'ld_aq_quiz_availability_enabled' => array(
                    'name'                => 'ld_aq_quiz_availability_enabled',
                    'label'               => esc_html__( 'Quiz Availability', 'learndash-advanced-quizzes' ),
                    'type'                => 'checkbox-switch',
                    'options'             => array(
                        'on' => '',
                    ),
                    'help_text'           => sprintf(
                    // translators: placeholder: quiz, quiz.
                        esc_html_x( 'Set when this %1$s will be available. If %3$s is unavailable, a message will be displayed to any user having access to this %3$s.', 'placeholder: quiz, quiz', 'learndash-advanced-quizzes' ),
                        learndash_get_custom_label_lower( 'quiz' ),
                        learndash_get_custom_label_lower( 'quiz' ),
                        learndash_get_custom_label_lower( 'quiz' )
                    ),
                    'value'               => $setting_option_fields['ld_aq_quiz_availability_enabled'],
                    'default'             => '',
                    'child_section_state' => ( 'on' === $setting_option_fields['ld_aq_quiz_availability_enabled'] ) ? 'open' : 'closed',

                ),
                'ld_aq_quiz_availabilityFrom' => array(
                    'name'           => 'ld_aq_quiz_availabilityFrom',
                    'label'          => esc_html__( 'From', 'learndash-advanced-quizzes' ),
                    'type'           => 'date-entry',
                    'class'          => 'small-text',
                    'placeholder'    => esc_html__( 'e.g. 0', 'learndash-advanced-quizzes' ),
                    'default'        => '',
                    'value'          => $setting_option_fields['ld_aq_quiz_availabilityFrom'],
                    'parent_setting' => 'ld_aq_quiz_availability_enabled',
                ),
                'ld_aq_quiz_availabilityTo' => array(
                    'name'           => 'ld_aq_quiz_availabilityTo',
                    'label'          => esc_html__( 'To', 'learndash-advanced-quizzes' ),
                    'type'           => 'date-entry',
                    'class'          => 'small-text',
                    'placeholder'    => esc_html__( 'e.g. 0', 'learndash-advanced-quizzes' ),
                    'default'        => '',
                    'value'          => $setting_option_fields['ld_aq_quiz_availabilityTo'],
                    'parent_setting' => 'ld_aq_quiz_availability_enabled',
                ),
            ];

            $setting_option_fields = array_merge($setting_option_fields, $new_setting_option_fields);
        }

        return $setting_option_fields;
    }

    public function display_quiz_availability_message( $content, $post ) {

        // Check if we're inside the main loop in a single Post.
        if ( (is_singular( learndash_get_post_type_slug( 'quiz' ) ) || $post->post_type === learndash_get_post_type_slug( 'quiz' ) ) && in_the_loop() && is_main_query() ) {

            $saved_quiz_settings = learndash_get_setting($post);
            $setting_option_fields['ld_aq_quiz_availability_enabled'] = !isset($saved_quiz_settings['ld_aq_quiz_availability_enabled']) ? '' : $saved_quiz_settings['ld_aq_quiz_availability_enabled'];
            $setting_option_fields['ld_aq_quiz_availabilityFrom'] = !isset($saved_quiz_settings['ld_aq_quiz_availabilityFrom']) ? 0 : $saved_quiz_settings['ld_aq_quiz_availabilityFrom'];
            $setting_option_fields['ld_aq_quiz_availabilityTo'] = !isset($saved_quiz_settings['ld_aq_quiz_availabilityTo']) ? 0 : $saved_quiz_settings['ld_aq_quiz_availabilityTo'];

            if ( isset($saved_quiz_settings['ld_aq_quiz_availability_enabled']) && $saved_quiz_settings['ld_aq_quiz_availability_enabled'] === 'on' ) {

                if( isset($saved_quiz_settings['ld_aq_quiz_availabilityFrom']) && !empty(absint($saved_quiz_settings['ld_aq_quiz_availabilityFrom']))) {

                    $quiz_start_time = absint($saved_quiz_settings['ld_aq_quiz_availabilityFrom']); //Quiz start unix timestamp

                    $quiz_end_time = 0;
                    if( isset($saved_quiz_settings['ld_aq_quiz_availabilityTo']) ) {
                        $quiz_end_time = absint($saved_quiz_settings['ld_aq_quiz_availabilityTo']); //Quiz end unix timestamp
                    }

                    $quiz_available = true;

                    if( current_time('timestamp', true) < $quiz_start_time ) {
                        $quiz_available = false;
                    }

                    if( $quiz_available && !empty($quiz_end_time) && $quiz_available && current_time('timestamp', true) > $quiz_end_time ) {
                        $quiz_available = false;
                    }

                    if( !$quiz_available ) {

                        /**
                         * Filter to modify date format
                         *
                         * @param Date format string
                         * @param $quiz_start_time int Unix timestamp
                         * @param $quiz_end_time int Unix timestamp
                         */
                        $datetime_format = apply_filters('ld_aq_quiz_availability_datetime_format', 'D M j Y, g:i a', $quiz_start_time, $quiz_end_time, $post->ID);

                        $quiz_availability_message = sprintf(__('This %s will be available from <strong>%s</strong>', 'learndash-advanced-quizzes'), learndash_get_custom_label_lower('quiz'), wp_date( $datetime_format , $quiz_start_time ));

                        if(!empty($quiz_end_time)) {
                            $quiz_availability_message .= ' '.sprintf(__('to <strong>%s</strong>', 'learndash-advanced-quizzes'), wp_date($datetime_format, $quiz_end_time));
                        }

                        /**
                         * Filter to modify quiz availability message
                         *
                         * @param $quiz_availability_message string
                         * @param $quiz_available bool true if available, false otherwise
                         * @param $quiz_start_time int Unix timestamp
                         * @param $quiz_end_time int Unix timestamp
                         * @param $quizPostID int Quiz post ID
                         */
                        $quiz_availability_message = apply_filters('ld_aq_quiz_availability_message', $quiz_availability_message, $quiz_available, $quiz_start_time, $quiz_end_time, $post->ID);
                        ob_start();
                        ?>
                        <div id="ld_aq_quiz_availability_message">
                            <?php
                            if( LearnDash_Theme_Register::get_active_theme_key() !== LEARNDASH_LEGACY_THEME && is_singular( learndash_get_post_type_slug( 'quiz' ) ) ) {

                                learndash_get_template_part(
                                    'modules/alert.php',
                                    array(
                                        'type'    => 'warning',
                                        'icon'    => 'alert',
                                        'message' => sprintf(
                                        // translators: placeholders: quiz, attempts count.
                                            $quiz_availability_message,
                                            learndash_get_custom_label_lower( 'quiz' ),
                                            0
                                        ),
                                    ),
                                    true
                                );
                            } else {
                                echo $quiz_availability_message;
                            }
                            ?>
                             </div>
                            <?php
                        $content = ob_get_clean();
                    }
                }
            }
        }

        return $content;
    }

    public function save_quiz_availability_settings_fields( $settings_values = array(), $settings_metabox_key = '', $settings_screen_id = '' ) {

        if ( ( $settings_screen_id === 'sfwd-quiz' ) && ( $settings_metabox_key === 'learndash-quiz-access-settings' ) ) {

            $post_values = $_POST[$settings_metabox_key];

            if (isset($post_values['ld_aq_quiz_availability_enabled'])) {
                $settings_values['ld_aq_quiz_availability_enabled'] = $post_values['ld_aq_quiz_availability_enabled'];
            }

            if (isset($post_values['ld_aq_quiz_availabilityFrom'])) {
                $settings_values['ld_aq_quiz_availabilityFrom'] = $this->get_dateentry_timestamp($post_values['ld_aq_quiz_availabilityFrom']);
            }

            if (isset($post_values['ld_aq_quiz_availabilityTo'])) {
                $settings_values['ld_aq_quiz_availabilityTo'] = $this->get_dateentry_timestamp($post_values['ld_aq_quiz_availabilityTo']);
            }

            // Clear out the time limit is the time limit enabled is not set.
            if (!isset($settings_values['ld_aq_quiz_availability_enabled'])) {
                $settings_values['ld_aq_quiz_availability_enabled'] = '';
            }

            if (!isset($settings_values['ld_aq_quiz_availabilityFrom']) || empty($settings_values['ld_aq_quiz_availabilityFrom'])) {
                $settings_values['ld_aq_quiz_availabilityFrom'] = 0;
                $settings_values['ld_aq_quiz_availabilityTo'] = 0;
            }

            if ('on' === $settings_values['ld_aq_quiz_availability_enabled']) {
                if (empty($settings_values['ld_aq_quiz_availabilityFrom'])) {
                    $settings_values['ld_aq_quiz_availability_enabled'] = '';
                }
            }

            if (!empty($settings_values['ld_aq_quiz_availabilityFrom'])) {
                if ('on' !== $settings_values['ld_aq_quiz_availability_enabled']) {
                    $settings_values['ld_aq_quiz_availabilityFrom'] = 0;
                    $settings_values['ld_aq_quiz_availabilityTo'] = 0;
                }
            }

            if ($settings_values['ld_aq_quiz_availabilityFrom'] >= $settings_values['ld_aq_quiz_availabilityTo']) {
                $settings_values['ld_aq_quiz_availabilityTo'] = 0;
            }
        }

        return $settings_values;
    }

    private function get_dateentry_timestamp($val)
    {
        if (isset($val['aa'])) {
            $val['aa'] = intval($val['aa']);
        } else {
            $val['aa'] = 0;
        }

        if (isset($val['mm'])) {
            $val['mm'] = intval($val['mm']);
        } else {
            $val['mm'] = 0;
        }

        if (isset($val['jj'])) {
            $val['jj'] = intval($val['jj']);
        } else {
            $val['jj'] = 0;
        }

        if (isset($val['hh'])) {
            $val['hh'] = intval($val['hh']);
        } else {
            $val['hh'] = 0;
        }

        if (isset($val['mn'])) {
            $val['mn'] = intval($val['mn']);
        } else {
            $val['mn'] = 0;
        }

        if ((!empty($val['aa'])) && (!empty($val['mm'])) && (!empty($val['jj']))) {
            $date_string = sprintf(
                '%04d-%02d-%02d %02d:%02d:00',
                intval($val['aa']),
                intval($val['mm']),
                intval($val['jj']),
                intval($val['hh']),
                intval($val['mn'])
            );

            $date_string_gmt = get_gmt_from_date($date_string, 'Y-m-d H:i:s');
            $val = strtotime($date_string_gmt);
        } else {
            $val = 0;
        }

        if (!$this->isValidTimeStamp($val)) {
            $val = 0;
        }

        return $val;
    }

    public function isValidTimeStamp($timestamp)
    {
        $timestamp = absint($timestamp);
        return (!empty($timestamp) && ($timestamp <= PHP_INT_MAX) && ($timestamp >= ~PHP_INT_MAX));
    }

    /**
     * Overrides the ajax quiz callback
     */
    public function ld_advance_save_quiz_pro_handler()
    {

        if (is_user_logged_in()) {
            $user_id = get_current_user_id();

            if ((isset($_POST['data']['responses'])) && (!empty($_POST['data']['responses'])) && (is_string($_POST['data']['responses']))) {
                $_POST['data']['responses'] = json_decode(stripslashes($_POST['data']['responses']), true);
            }

            $data = isset($_POST['data']) ? (array) $_POST['data'] : null;
            if ($data) {
                $quizId = $data['quizId'];
                $quiz_post_id = $data['quiz'];
                $course_id = $data['course_id'];
                $responses = $data['responses'];
                $viewedQuestions = $data['viewedQuestions'];
                $checkedQuestions = isset($data['checkedQuestions']) ? $data['checkedQuestions'] : '';
                $lastViewedQuestion = $data['lastViewedQuestion'];
                $saveQuizTrigger = $data['saveQuizTrigger'];

                $w_qs = get_user_meta($user_id, '_ld_advanced_quiz_saved_data', true);
                if (empty($w_qs)) {
                    $w_qs = array();
                }
                $w_qs[$quizId] = ['quiz_post_id' => $quiz_post_id, 'questions' => $responses];
                update_user_meta($user_id, '_ld_advanced_quiz_saved_data', $w_qs);
                update_user_meta($user_id, '_ld_user_viewed_questions_' . $quiz_post_id, $viewedQuestions);
                update_user_meta($user_id, '_ld_aq_lastViewedQuestion_' . $quiz_post_id, $lastViewedQuestion);
                update_user_meta($user_id, '_ld_aq_checked_questions_' . $quiz_post_id, $checkedQuestions);
                update_user_meta($user_id, '_ld_aq_save_quiz_trigger_' . $quiz_post_id, $saveQuizTrigger);
            }
        }
    }

    /**
     * Overrides the ajax quiz callback
     */
    public function ld_advance_resume_quiz_data()
    {
        if (is_user_logged_in()) {

            $user_id = get_current_user_id();
            $quizId = $_POST['quizId'];
            $quiz_post_id = $_POST['quizPostId'];

            if (intval($quizId) > 0 && intval($quiz_post_id) > 0) {
                $quizes = get_user_meta($user_id, '_ld_advanced_quiz_saved_data', true);

                $w_qs = get_user_meta($user_id, '_ld_advanced_quiz_resumes_total', true);
                $viewedQuestions = get_user_meta($user_id, '_ld_user_viewed_questions_' . $quiz_post_id, true);
                $checkedQuestions = get_user_meta($user_id, '_ld_aq_checked_questions_' . $quiz_post_id, true);
                $lastViewedQuestion = get_user_meta($user_id, '_ld_aq_lastViewedQuestion_' . $quiz_post_id, true);
                $saveQuizTrigger = get_user_meta($user_id, '_ld_aq_save_quiz_trigger_' . $quiz_post_id, true);

                if (!is_array($viewedQuestions)) {
                    $viewedQuestions = array();
                } else {
                    $viewedQuestions = array_filter(array_unique($viewedQuestions));
                }

                if (!is_array($checkedQuestions)) {
                    $checkedQuestions = array();
                } else {
                    $checkedQuestions = array_filter(array_unique($checkedQuestions));
                }

                if (empty($w_qs)) {
                    $w_qs = array();
                }
                $count = 0;
                if (isset($w_qs[$quizId])) {
                    $count = $w_qs[$quizId]['count'];
                }

                $w_qs[$quizId] = ['quiz_post_id' => $quiz_post_id, 'count' => intval($count) + 1];
                update_user_meta($user_id, '_ld_advanced_quiz_resumes_total', $w_qs);

                $allowed_count = get_post_meta($quiz_post_id, '_ld_advanced_save_resume_quiz_value', true);
                if (intval($allowed_count) > $count || intval($allowed_count) < 1) {
                    if (is_array($quizes[$quizId]) && count($quizes[$quizId]) > 0) {
                        echo json_encode(['type' => 'success', 'data' => $quizes[$quizId], 'viewedQuestions' => $viewedQuestions, 'checkedQuestions' => $checkedQuestions, 'lastViewedQuestion' => $lastViewedQuestion, 'saveQuizTrigger' => $saveQuizTrigger]);exit;
                    } else {
                        echo json_encode(['type' => 'no_data_found', 'message' => __('No saved data available.', 'learndash-advanced-quizzes')]);exit;
                    }
                } else {
                    echo json_encode(['type' => 'limit_reached', 'message' => __('You can only resume', 'learndash-advanced-quizzes') . ' ' . intval($allowed_count) . ' ' . __('time(s).', 'learndash-advanced-quizzes')]);exit;
                }

            }
        }
        echo json_encode(['type' => 'permission_denied', 'message' => __('Permission Denied.', 'learndash-advanced-quizzes')]);exit;
    }

    /**
     * Overrides the ajax quiz callback
     */
    public function ld_advance_adv_quiz_pro_ajax()
    {

        /**
         * First we unpack the $_POST['results'] string
         */
        if ((isset($_POST['data']['responses'])) && (!empty($_POST['data']['responses'])) && (is_string($_POST['data']['responses']))) {
            $_POST['data']['responses'] = json_decode(stripslashes($_POST['data']['responses']), true);
        }

        $func = isset($_POST['func']) ? $_POST['func'] : '';
        $data = isset($_POST['data']) ? (array) $_POST['data'] : null;

        switch ($func) {
            case 'checkAnswers':
                echo $this->checkAnswers($data);
                break;
        }

        exit;
    }

    /**
     * Check answers for submitted quiz
     *
     * @since 2.1.0
     *
     * @param  array $data Quiz information and answers to be checked
     *
     * @return string  JSON representation of checked answers
     */
    public function checkAnswers($data)
    {
        if (is_user_logged_in()) {
            $user_id = get_current_user_id();
        } else {
            $user_id = 0;
        }

        if (isset($data['quizId'])) {
            $id = absint($data['quizId']);
        } else {
            $id = 0;
        }

        if (isset($data['quiz'])) {
            $quiz_post_id = absint($data['quiz']);
        } else {
            $quiz_post_id = 0;
        }

        if ((!isset($data['quiz_nonce'])) || (!wp_verify_nonce($data['quiz_nonce'], 'sfwd-quiz-nonce-' . $quiz_post_id . '-' . $id . '-' . $user_id))) {
            die();
        }

        $quiz_post = get_post($quiz_post_id);

        $view = new WpProQuiz_View_FrontQuiz();
        $quizMapper = new WpProQuiz_Model_QuizMapper();
        $quiz = $quizMapper->fetch($id);
        if ($quiz_post_id !== absint($quiz->getPostId())) {
            $quiz->setPostId($quiz_post_id);
        }

        $questionMapper = new WpProQuiz_Model_QuestionMapper();
        $categoryMapper = new WpProQuiz_Model_CategoryMapper();
        $formMapper = new WpProQuiz_Model_FormMapper();

        $questionModels = $questionMapper->fetchAll($quiz);

        $view->quiz = $quiz;
        $view->question = $questionModels;
        $view->category = $categoryMapper->fetchByQuiz($quiz);

        $question_count = count($questionModels);
        ob_start();
        $quizData = $view->showQuizBox($question_count);
        ob_get_clean();

        $json = $quizData['json'];
        $results = array();
        $question_index = 0;
        $new_question_array = $data['responses'];
        $ret_data = [];
        $ld_advanced_save_resume_quiz = get_option("ld_advanced_save_resume_quiz", true);
        if (class_exists('Learndash_Retake_Quiz') && trim($ld_advanced_save_resume_quiz) == 'yes') {
            $wc_qs = get_user_meta($user_id, '_ld_quiz_retake_correct_q', true);
            
            if (empty($wc_qs)) {
                $wc_qs = array();
            }

            if (isset($wc_qs[$id]) && is_array($wc_qs[$id])) {
                $correct_ques = $wc_qs[$id];
                if (is_array($correct_ques) && count($correct_ques) > 0) {
                    foreach ($correct_ques as $index => $q) {
                        $q['older'] = 'yes';
                        $new_question_array[$index] = $q;
                    }
                }
            }
        }

        foreach ($new_question_array as $question_id => $info) {
            if (isset($questionModel)) {
                unset($questionModel);
            }

            foreach ($questionModels as $questionModel) {

                if ($questionModel->getId() == intval($question_id)) {
                    
                    // positive function
                    $posi_points = floatval(get_post_meta($questionModel->getQuestionPostId(), 'question_pro_id', true));
                    $question_mapper = new WpProQuiz_Model_QuestionMapper();
                    $posi_points = $question_mapper->fetch( $question_id );
                    $posi_points = $posi_points->getPoints();
                    if (floatval($posi_points) == 1) {
                        $posi_points = floatval(get_post_meta($quiz_post_id, '_ld_retake_global_positive_points', true));
                    }
                    
                    //negitive function
                    $neg_points = floatval(get_post_meta($questionModel->getQuestionPostId(), '_ld_retake_negative_points', true));
                    if (floatval($neg_points) <= 0) {
                        $neg_points = get_post_meta($quiz_post_id, '_ld_retake_global_negative_points', true);
                    }
                    if (floatval($neg_points) <= 0) {
                        $neg_points = 0;
                    }
                    $userResponse = $info['response'];
                    
                    $is_answered = false;
                    if( !empty($userResponse) && !is_array($userResponse) ){
                        $is_answered = true;
                    }
                    if ((is_array($userResponse)) && (!empty($userResponse))) {
                        foreach ($userResponse as $key => $value) {
                            if (($value != 0) && ($value != 1)) {

                                if ($value == "false") {
                                    $userResponse[$key] = false;
                                } else if ($value == "true") {
                                    $userResponse[$key] = true;
                                }
                            }
                            
                            if ($value || intval($value) > 0) {
                               $is_answered = true;
                            }
                        }
                    }

                    $addition_positive_points = $this->positive_marking === 'yes' && $posi_points > 1;
                    $deduct_negative_points = $this->negative_marking === 'yes' && $neg_points > 0;
                    $deduct_unanswered_negative_points = $this->unanswered_negative_marking === 'yes';
                    
                    
                    if (is_array($userResponse)) {
                        $temp_userResponse = array_filter($userResponse);

                        foreach ($temp_userResponse as $index => $value) {
                            if ($value === '-1' || $value === -1) {
                                unset($temp_userResponse[$index]);
                            }
                        }

                    } else {
                        $temp_userResponse = trim($userResponse);
                    }
                    
                    
                    $deduct_for_unanswered = false;
                    if ($deduct_negative_points && !$is_answered && $deduct_unanswered_negative_points) {
                        $deduct_for_unanswered = true;
                    }
                    $questionData = $json[$question_id]; //, 'laq_jumbled_sentence'
                    if($questionData['type'] == 'laq_audio_questions'){
                        $neg_points = 0 ;
                    }
                    $questionData['question_post_id'] = $questionModel->getQuestionPostId();
                    $correct = false;
                    $points = 0;
                    $statisticsData = new stdClass();
                    $extra = array();
                    $extra['type'] = $questionData['type'];
                    $questionData['points'] = isset($questionData['points']) ? $questionData['points'] : (isset($questionData['globalPoints']) ? $questionData['globalPoints'] : 0);
                    $possible_points = 0; //Added by webxity

                    $question_index++;
                    $answer_pointed_activated = $questionModel->isAnswerPointsActivated(); // Get different points for each answer

                    switch ($questionData['type']) {
                        case 'free_answer':
                            
                            $userResponse_filtered = stripslashes(trim($userResponse));
                            $correct = false;
                            $points = 0;
                            if ((!empty($questionData['correct'])) && ('' !== $userResponse_filtered)) {
                                foreach ($questionData['correct'] as $questionData_idx => $questionData_correct) {
                                    $questionData_correct_filtered = stripslashes(trim($questionData_correct));
                                    /**
                                     * Filters whether to convert quiz question free to lowercase or not.
                                     *
                                     * @since 3.5.0
                                     *
                                     * @param boolean $conver_to_lower Whether to convert quiz question free to lower case.
                                     * @param object  $question        WpProQuiz_Model_Question Question Model instance.
                                     */
                                    if (apply_filters('learndash_quiz_question_free_answers_to_lowercase', true, $questionModel)) {
                                        if (function_exists('mb_strtolower')) {
                                            $userResponse_filtered = mb_strtolower($userResponse_filtered);
                                            $questionData_correct_filtered = mb_strtolower($questionData_correct_filtered);
                                        } else {
                                            $userResponse_filtered = strtolower($userResponse_filtered);
                                            $questionData_correct_filtered = strtolower($questionData_correct_filtered);
                                        }
                                    }
                                    if ($userResponse_filtered == $questionData_correct_filtered) {
                                        $correct = true;
                                        if ($questionModel->isAnswerPointsActivated()) {
                                            if (isset($questionData['points'][$questionData_idx])) {
                                                $points = (int) $questionData['points'][$questionData_idx];
                                            } else {
                                                $points = 1;
                                            }
                                        } else {
                                            $points = $questionModel->getPoints();
                                        }
                                        break;
                                    }
                                }
                            }
                            $points = ($correct) ? $questionData['points'] : 0;
                            /**
                             * Filters answer points for free question type.
                             *
                             * @param int   $points        Points for the question.
                             * @param array $question_data An array of question data.
                             * @param array $user_response An array of user response data.
                             */
                            $points = apply_filters('learndash_ques_free_answer_pts', $points, $questionData, $userResponse);
                            /**
                             * Filters whether the answer is correct or not for a free question type.
                             *
                             * @param boolean $correct       Whether the answer is correct or not.
                             * @param array   $question_data An array of question data.
                             * @param array   $user_response An array of user response data.
                             */
                            $correct = apply_filters('learndash_ques_free_answer_correct', $correct, $questionData, $userResponse);
                            
                            if($deduct_negative_points && !$correct){
                                $points = 0;
                                if(!$is_answered && $deduct_unanswered_negative_points) {
                                    $points -= $neg_points;
                                } else if(!$is_answered && !$deduct_unanswered_negative_points) {
                                } else {
                                    $points -= $neg_points;
                                }
                            } else if ($addition_positive_points && $correct) {
                                $points = 0;
                                $points += $posi_points;
                            }
                            
                            $extra['r'] = $userResponse;
                            if (!$quiz->isDisabledAnswerMark() && empty($questionData['disCorrect'])) {
                                $extra['c'] = $questionData['correct'];
                            }
                            break;

                        case 'multiple':
                            $correct = true;
                            $r = array();
                            if (!empty($questionData['correct'])) {
                                foreach ($questionData['correct'] as $answerIndex => $correctAnswer) {

                                    //$checked = $questionData['correct'][ $userResponse[ $answerIndex ] ];

                                    if ($answer_pointed_activated) {

                                        /**
                                         * Points are calculated per answer, add up all the points the user marked correctly
                                         */

                                        /*
                                        if ( ! empty( $correctAnswer ) && ! empty( $userResponse[ $answerIndex ] ) ) {
                                        $r[ $answerIndex ] = true;
                                        $correct = true;
                                        $points += $questionData['points'][ $answerIndex ];
                                        } else {
                                        $r[ $answerIndex ] = false;
                                        $correct = false;
                                        }

                                        //if ( $userResponse != $questionData['correct'] ) {
                                        // $correct = false;
                                        //}

                                        $points = apply_filters( 'learndash_ques_multiple_answer_pts_each', $points, $questionData, $answerIndex, $correctAnswer, $userResponse );
                                        $correct = apply_filters( 'learndash_ques_multiple_answer_correct_each', $correct, $questionData, $answerIndex, $correctAnswer, $userResponse );
                                         */

                                        if ((isset($userResponse[$answerIndex])) && ($userResponse[$answerIndex] == $correctAnswer)) {
                                            $r[$answerIndex] = $userResponse[$answerIndex];
                                            $correct_this_item = true;

                                            if ($userResponse[$answerIndex] == true) {
                                                $points += $questionData['points'][$answerIndex];
                                            }

                                        } else {
                                            $r[$answerIndex] = false;
                                            $correct_this_item = false;
                                        }

                                        if (has_filter('learndash_ques_multiple_answer_pts_each')) {
                                            /**
                                             * Filters the points of each answer for multiple answer type question.
                                             *
                                             * @param int $point Points for the question.
                                             * @param int|string $answer_index Index of the answer.
                                             * @param array $question_data An array of question data.
                                             * @param mixed $correct_answer Correct answer for the question.
                                             * @param array $user_response An array of user response data.
                                             */
                                            $points = apply_filters('learndash_ques_multiple_answer_pts_each', $points, $questionData, $answerIndex, $correctAnswer, $userResponse);
                                        } else {
                                            /**
                                             * Added logic to subtract points on selected incorrect answers.
                                             *
                                             * @since 2.5.7
                                             */
                                            if ($questionData['correct'][$answerIndex] == 0) {
                                                if ($correct_this_item == false) {
                                                    if (floatval($questionData['points'][$answerIndex]) > 0) {
                                                        $points -= floatval($questionData['points'][$answerIndex]);
                                                    }
                                                }

                                                end($questionData['correct']);
                                                $last_key = key($questionData['correct']);

                                                // If we are at the last index and the points is less than zero we keep it from being negative.
                                                if (($last_key == $answerIndex) && ($points < 0)) {
                                                    $points = 0;
                                                }
                                            }
                                        }

                                        /**
                                         * Filters whether to correct the answer for a multiple answer type question or not.
                                         *
                                         * @param boolean $correct_item Whether to correct the answer or not.
                                         * @param array $question_data An array of question data.
                                         * @param int|string $answer_index Index of the answer.
                                         * @param mixed $correct_answer Correct answer for the question.
                                         * @param array $user_response An array of user response data.
                                         */
                                        $correct_this_item = apply_filters('learndash_ques_multiple_answer_correct_each', $correct_this_item, $questionData, $answerIndex, $correctAnswer, $userResponse);
                                        if (($correct_this_item != true) && ($correct == true)) {
                                            $correct = false;
                                        }

                                    } else {

                                        /**
                                         * Points are allocated for the entire question if the user selects all the correct answers and none of
                                         * the incorrect answers
                                         *
                                         * if the user selects an answer that is marked as correct, mark the question true and let the
                                         * foreach loop check the next answer
                                         *
                                         * if they select an incorrect answer, or fail to select a correct answer, mark it false and break
                                         * the foreach
                                         *
                                         * we don't want to break the foreach if the user did not select an incorrect answer
                                         */
                                        if (!empty($correctAnswer) && !empty($userResponse[$answerIndex])) {
                                            $correct = true;
                                            $r[$answerIndex] = true;
                                            $points = $questionData['points'];
                                        } elseif (empty($correctAnswer) && !empty($userResponse[$answerIndex])) {
                                            $correct = false;
                                            $r[$answerIndex] = false;
                                            $points = 0;
                                            break;
                                        } elseif (!empty($correctAnswer) && empty($userResponse[$answerIndex])) {
                                            $correct = false;
                                            $r[$answerIndex] = false;
                                            $points = 0;
                                            break;
                                        }

                                        // See https://bitbucket.org/snippets/learndash/aKdpz for examples of this filter.
                                        /**
                                         * Filters points awarded for a multiple answer type question.
                                         *
                                         * LearnDash multiple answer question, allow points to be allocated for not marking an incorrect answer.
                                         * LearnDash Core loops over all the answers in a multiple answer question. If the user does not mark an incorrect answer,
                                         * allow the possibility of giving them points.
                                         *
                                         * @param int $points Points awarded to quiz
                                         * @param array $question_data An array of question data.
                                         * @param int|string $answer_index Index of the answer.
                                         * @param mixed $correct_answer Correct answer for the question.
                                         * @param array $user_response An array of user response data.
                                         */
                                        $points = apply_filters('learndash_ques_multiple_answer_pts_whole', $points, $questionData, $answerIndex, $correctAnswer, $userResponse);

                                        /**
                                         * Filters whether the answer to the multiple type question is correct or not.
                                         *
                                         * @param boolean $correct Whether the answer is correct or not.
                                         * @param array $question_data An array of question data.
                                         * @param int|string $answer_index Index of the answer.
                                         * @param mixed $correct_answer Correct answer for the question.
                                         * @param array $user_response An array of user response data.
                                         */
                                        $correct = apply_filters('learndash_ques_multiple_answer_correct_whole', $correct, $questionData, $answerIndex, $correctAnswer, $userResponse);
                                    }
                                }
                            }

                            if($deduct_negative_points && !$correct){
                                $points = 0;
                                if(!$is_answered && $deduct_unanswered_negative_points) {
                                    $points -= $neg_points;
                                } else if(!$is_answered && !$deduct_unanswered_negative_points) {
                                } else {
                                    $points -= $neg_points;
                                }
                            } else if ($addition_positive_points && $correct) {
                                $points = 0;
                                $points += $posi_points;
                            }
                            
                            $extra['r'] = $userResponse;

                            if (!$quiz->isDisabledAnswerMark()) {
                                $extra['c'] = $questionData['correct'];
                            }

                            break;

                        case 'single':
                            $correct = false;
                            if (!empty($questionData['correct'])) {
                                foreach ($questionData['correct'] as $answerIndex => $correctAnswer) {
                                    if ($userResponse[$answerIndex] == true) {

                                        if (((isset($questionData['diffMode'])) && (!empty($questionData['diffMode']))) || (!empty($correctAnswer))) {
                                            //DiffMode or Correct
                                            if (is_array($questionData['points'])) {
                                                $points = $questionData['points'][$answerIndex];
                                            } else {
                                                $points = $questionData['points'];
                                            }
                                        }

                                        if (!empty($correctAnswer) || !empty($questionData['disCorrect'])) {
                                            //Correct
                                            $correct = true;
                                        }

                                        // See https://bitbucket.org/snippets/learndash/aKdpz for examples of this filter.
                                        /**
                                         * Filters points awarded for a single answer type question.
                                         *
                                         * LearnDash single answer question, allow points to be allocated for not marking an incorrect answer.
                                         * Allow all possibility of given answer to be correct answer.
                                         *
                                         * @param integer $points Points awarded to quiz
                                         * @param array $question_data An array of question data.
                                         * @param int|string $answer_index Index of the answer.
                                         * @param mixed $correct_answer Correct answer for the question.
                                         * @param array $user_response An array of user response data.
                                         */
                                        $points = apply_filters('learndash_ques_single_answer_pts', $points, $questionData, $answerIndex, $correctAnswer, $userResponse);
                                        /**
                                         * Filters whether the answer to the single type question is correct or not.
                                         *
                                         * @param boolean $correct Whether the answer is correct or not.
                                         * @param array $question_data An array of question data.
                                         * @param int|string $answer_index Index of the answer.
                                         * @param mixed $correct_answer Correct answer for the question.
                                         * @param array $user_response An array of user response data.
                                         */
                                        $correct = apply_filters('learndash_ques_single_answer_correct', $correct, $questionData, $answerIndex, $correctAnswer, $userResponse);
                                    }
                                }
                            }
                            
                            // if( $deduct_for_unanswered && !$correct  ) {
                            //     $points = 0;
                            //     $points -= $neg_points;
                            // } else 
                            
                            if($deduct_negative_points && !$correct){
                                $points = 0;
                                if(!$is_answered && $deduct_unanswered_negative_points) {
                                    $points -= $neg_points;
                                } else if(!$is_answered && !$deduct_unanswered_negative_points) {
                                } else {
                                    $points -= $neg_points;
                                }
                            } else if ($addition_positive_points && $correct) {
                                $points = 0;
                                $points += $posi_points;
                            }
                            
                            $extra['r'] = $userResponse;

                            if (!$quiz->isDisabledAnswerMark() && empty($questionData['disCorrect'])) {
                                if (!empty($questionData['correct'])) {
                                    $extra['c'] = $questionData['correct'];
                                }
                            }
                            break;

                        case 'sort_answer':
                        case 'matrix_sort_answer':
                            $correct = true;
                            $questionData['correct'] = LD_QuizPro::datapos_array($question_id, count($questionData['correct']));
                            if (!empty($questionData['correct'])) {
                                foreach ($questionData['correct'] as $answerIndex => $answer) {
                                    if (!isset($userResponse[$answerIndex]) || $userResponse[$answerIndex] != $answer) {
                                        $correct = false;
                                    } else {
                                        if (is_array($questionData['points'])) {
                                            $points += $questionData['points'][$answerIndex];
                                        }
                                    }
                                    if (isset($userResponse[$answerIndex])) {
                                        $statisticsData->{$answerIndex} = @$userResponse[$answerIndex];
                                    } else {
                                        $statisticsData->{$answerIndex} = '';
                                    }
                                }
                            }

                            if ($correct) {
                                if (!is_array($questionData['points'])) {
                                    $points = $questionData['points'];
                                }
                            } else {
                                $statisticsData = new stdClass();
                            }

                            $extra['r'] = $userResponse;

                            if (!$quiz->isDisabledAnswerMark() && empty($questionData['disCorrect'])) {
                                $extra['c'] = $questionData['correct'];
                            } else {
                                $statisticsData = new stdClass();
                            }

                            if($deduct_negative_points && !$correct){
                                $points = 0;
                                if(!$is_answered && $deduct_unanswered_negative_points) {
                                    $points -= $neg_points;
                                } else if(!$is_answered && !$deduct_unanswered_negative_points) {
                                } else {
                                    $points -= $neg_points;
                                }
                            } else if ($addition_positive_points && $correct) {
                                $points = 0;
                                $points += $posi_points;
                            }

                            break;

                        case 'cloze_answer':
                            $answerData = array();
                            if (!empty($questionData['correct'])) {
                                foreach ($questionData['correct'] as $answerIndex => $correctArray) {
                                    $answerData[$answerIndex] = false;

                                    if (!isset($userResponse[$answerIndex])) {
                                        $answerData[$answerIndex] = false;
                                    }

                                    $userResponse[$answerIndex] = stripslashes(trim($userResponse[$answerIndex]));
                                    /** This filter is documented in includes/lib/wp-pro-quiz/wp-pro-quiz.php */
                                    if (apply_filters('learndash_quiz_question_cloze_answers_to_lowercase', true)) {
                                        if (function_exists('mb_strtolower')) {
                                            $user_answer_formatted = mb_strtolower($userResponse[$answerIndex]);
                                        } else {
                                            $user_answer_formatted = strtolower($userResponse[$answerIndex]);
                                        }
                                    } else {
                                        $user_answer_formatted = $userResponse[$answerIndex];
                                    }

                                    $correct_idx = array_search($user_answer_formatted, $correctArray);
                                    if (false !== $correct_idx) {
                                        $answerData[$answerIndex] = true;
                                    }

                                    /**
                                     * Filters whether to check the answer of cloze type question.
                                     *
                                     * @param boolean                  $check_answer    Whether to check the answer.
                                     * @param string                   $queston_type    Type of the question.
                                     * @param string                   $answer          The answer given by user for the question.
                                     * @param array                    $correct_answers An array of correct answers for the question.
                                     * @param WpProQuiz_Model_Question $question_model  Question model object.
                                     */
                                    $answerData[$answerIndex] = apply_filters('learndash_quiz_check_answer', $answerData[$answerIndex], $questionData['type'], $userResponse[$answerIndex], $correctArray, $answerIndex, $questionModel);
                                    $statisticsData->{$answerIndex} = $answerData[$answerIndex];

                                    if ($answerData[$answerIndex] === true) {
                                        if (!isset($questionData['points'])) {
                                            $questionData['points'] = 1;
                                        }
                                        if ($questionModel->isAnswerPointsActivated()) {
                                            if ((is_array($questionData['points'])) && (isset($questionData['points'][$answerIndex][$correct_idx]))) {
                                                $points += (int) $questionData['points'][$answerIndex][$correct_idx];
                                            } else {
                                                $points = $questionData['points'];
                                            }
                                        } else {
                                            $points = $questionData['points'];
                                        }
                                    }
                                }
                            }

                            // If we have one wrong answer
                            if (in_array(false, $answerData) === true) {
                                $correct = false;

                                // If we are NOT using individual points and there is at least one wrong answer
                                // then we clear the points.
                                if (!$questionModel->isAnswerPointsActivated()) {
                                    $points = 0;
                                }
                            } else {
                                // If all the fields are correct then the points stand and we set the correct to true
                                $correct = true;
                            }

                            $extra['r'] = $userResponse;

                            if (!$quiz->isDisabledAnswerMark() && empty($questionData['disCorrect'])) {
                                $extra['c'] = $questionData['correct'];
                            }

                            if($deduct_negative_points && !$correct){
                                $points = 0;
                                if(!$is_answered && $deduct_unanswered_negative_points) {
                                    $points -= $neg_points;
                                } else if(!$is_answered && !$deduct_unanswered_negative_points) {
                                } else {
                                    $points -= $neg_points;
                                }
                            } else if ($addition_positive_points && $correct) {
                                $points = 0;
                                $points += $posi_points;
                            }
                            break;
                        case 'assessment_answer':
                            $correct = false;
                            $points = 0;
                            $userResponse = absint($userResponse);
                            if ((!empty($userResponse)) && (isset($questionData['correct'][$userResponse - 1]))) {
                                $correct = true;
                                if (isset($questionData['points'][$userResponse - 1])) {
                                    $points = $questionData['points'][$userResponse - 1];
                                } else {
                                    $points = 1;
                                }
                            }

                            if($deduct_negative_points && !$correct){
                                $points = 0;
                                if(!$is_answered && $deduct_unanswered_negative_points) {
                                    $points -= $neg_points;
                                } else if(!$is_answered && !$deduct_unanswered_negative_points) {
                                } else {
                                    $points -= $neg_points;
                                }
                            } else if ($addition_positive_points && $correct) {
                                $points = 0;
                                $points += $posi_points;
                            }
                            
                            $extra['r'] = $userResponse;
                            break;

                        case 'essay':
                            if (!empty($userResponse)) {
                                $essay_data = $questionModel->getAnswerData();

                                $essay_data = array_shift($essay_data);

                                switch ($essay_data->getGradingProgression()) {
                                    case '':
                                    case 'not-graded-none':
                                        $points = 0;
                                        $correct = false;
                                        $extra['graded_status'] = 'not_graded';
                                        break;

                                    case 'not-graded-full':
                                        $points = $essay_data->getPoints();
                                        $correct = false;
                                        $extra['graded_status'] = 'not_graded';
                                        break;

                                    case 'graded-full':
                                        $points = $essay_data->getPoints();
                                        $correct = true;
                                        $extra['graded_status'] = 'graded';
                                        break;

                                    default:
                                        $points = 0;
                                        $correct = false;
                                        $extra['graded_status'] = 'not_graded';
                                }

                                $essay_id = learndash_add_new_essay_response($userResponse, $questionModel, $quiz, $data);
                                $extra['graded_id'] = $essay_id;
                            } else {
                                $points = 0;
                                $correct = false;
                                $extra['graded_status'] = 'not_graded';
                                $extra['graded_id'] = 0;

                                
                            }
                            
                            if($deduct_negative_points && !$correct){
                                $points = 0;
                                if(!$is_answered && $deduct_unanswered_negative_points) {
                                    $points -= $neg_points;
                                } else if(!$is_answered && !$deduct_unanswered_negative_points) {
                                } else {
                                    $points -= $neg_points;
                                }
                            } else if ($addition_positive_points && $correct) {
                                $points = 0;
                                $points += $posi_points;
                            }
                            break;
                        case 'laq_audio_questions':
                            
                            if (!empty($userResponse)) {
                                $audio_data = $questionModel->getAnswerData();
                                $audio_data = array_shift($audio_data);
                                
                                $audio_questions = get_post_meta($questionModel->getQuestionPostId(), '_ld_advanced_audio_questions', true);
                                $getGradingProgression = null;
                                if (isset($audio_questions) && !empty($audio_questions) && count($audio_questions) > 0) {
                                    foreach ($audio_questions as $index => $q) {
                                        $getGradingProgression = $q['getGradingProgression'];
                                    }
                                }
                                
                                switch ($getGradingProgression) {
                                    case 'not-graded-none':
                                        $points = 0;
                                        $correct = false;
                                        $extra['graded_status'] = 'not_graded';
                                        break;

                                    case 'not-graded-full':
                                        $points = $questionData['points'];
                                        $correct = false;
                                        $extra['graded_status'] = 'not_graded';
                                        break;

                                    case 'graded-full':
                                        $points = $questionData['points'];
                                        $correct = true;
                                        $extra['graded_status'] = 'graded';
                                        break;

                                    default:
                                        $points = 0;
                                        $correct = false;
                                        $extra['graded_status'] = 'not_graded';
                                        break;
                                }
                                
                                $audio_id = learndash_add_new_audio_response($userResponse, $questionModel, $quiz, $data, $getGradingProgression);
                                $extra['graded_id'] = $audio_id;

                            } else {
                                $points = 0;
                                $correct = false;
                                $extra['graded_status'] = 'not_graded';
                                $extra['graded_id'] = 0;
                            }
                            
                            if($deduct_negative_points && !$correct){
                                $points = 0;
                                if(!$is_answered && $deduct_unanswered_negative_points) {
                                    $points -= $neg_points;
                                } else if(!$is_answered && !$deduct_unanswered_negative_points) {
                                } else {
                                    $points -= $neg_points;
                                }
                            } else if ($addition_positive_points && $correct) {
                                $points = 0;
                                $points += $posi_points;
                            }
                            break;

                        case 'laq_swipe_questions':
                            
                            //Fixed Swipe Points and Tested
                            $total_correct = 0;
                            $correct = false;
                            $total_options = count($userResponse);
                            $points = 0;
                            if (!$answer_pointed_activated) { //If different point for each answer not activated
                                $possible_points = $questionData['points'];
                            } else {
                                $possible_points = 0;
                            }
                            foreach ($userResponse as $answerIndex => $answer) {
                                //Calculate possible points
                                if ($answer_pointed_activated) { //If different point for each answer activated
                                    $possible_points += $answer['pts'];
                                }
                                //Calculate earned points
                                if ($answer['selection'] == $answer['correct']) { //If answer is correct
                                    $total_correct++;
                                    if ($answer_pointed_activated) {
                                        $points += $answer['pts'];
                                    }
                                }
                            }

                            if ($total_options === $total_correct) {
                                $correct = true;
                            }

                            if ($correct && !$answer_pointed_activated) {
                                $points = $possible_points;
                            }

                            if($deduct_negative_points && !$correct){
                                $points = 0;
                                if(!$is_answered && $deduct_unanswered_negative_points) {
                                    $points -= $neg_points;
                                } else if(!$is_answered && !$deduct_unanswered_negative_points) {
                                } else {
                                    $points -= $neg_points;
                                }
                            } else if ($addition_positive_points && $correct) {
                                $points = 0;
                                $points += $posi_points;
                            }
                            $points = apply_filters('ld_aq_swipe_points', $points, $questionData, $userResponse);
                            $correct = apply_filters('ld_aq_swipe_correct', $correct, $questionData, $userResponse);

                            $extra['r'] = $userResponse;
                            $extra['c'] = $correct;

                            break;
                        case 'laq_calculated_formula':
                            
                            $total_correct = 0;
                            $correct = false;
                            $total_options = count($userResponse);

                            if (!$answer_pointed_activated) { //If different point for each answer activated
                                $points = 0;
                                $possible_points = $questionData['points'];
                            } else {
                                $points = 0;
                                $possible_points = 0;
                            }

                            foreach ($userResponse as $answerIndex => $answer) {

                                //Calculate possible points
                                if ($answer_pointed_activated) { //If different point for each answer activated
                                    $possible_points += $answer['pts'];
                                }

                                //Calculate earned points
                                if ($answer['selection'] === $answer['correct']) { //If answer is correct
                                    $total_correct++;
                                    if ($answer_pointed_activated) {
                                        $points += $answer['pts'];
                                    }
                                }
                            }

                            if ($total_options === $total_correct) {
                                $correct = true;
                            }

                            if ($correct) {
                                $points = $questionData['points'];
                            }

                            if($deduct_negative_points && !$correct){
                                $points = 0;
                                if(!$is_answered && $deduct_unanswered_negative_points) {
                                    $points -= $neg_points;
                                } else if(!$is_answered && !$deduct_unanswered_negative_points) {
                                } else {
                                    $points -= $neg_points;
                                }
                            } else if ($addition_positive_points && $correct) {
                                $points = 0;
                                $points += $posi_points;
                            }
                            $points = apply_filters('ld_aq_calculated_formula_points', $points, $questionData, $userResponse);
                            $correct = apply_filters('ld_aq_calculated_formula_correct', $correct, $questionData, $userResponse);

                            $extra['r'] = $userResponse;
                            $extra['c'] = $correct;

                            break;
                        case 'laq_jumble_dnd_sentence':
                            $ret_data['REQUEST'] = $_REQUEST;
                            $total_correct = 0;
                            $correct = false;
                            $total_options = count($userResponse);
                            $used_vars = [];
                            $ret_data['userResponse'] = $userResponse;
                            if (!$answer_pointed_activated) { //If different point for each answer activated
                                $points = $questionData['points'];
                                $possible_points = $questionData['points'];
                            } else {
                                $points = 0;
                                $possible_points = 0;
                            }

                            foreach ($userResponse as $answerIndex => $answer) {

                                $award_points_for_each_usage = $answer['pts_each_usage'] == 'no';

                                //Calculate possible points
                                if ($answer_pointed_activated) { //If different point for each answer activated

                                    if ($award_points_for_each_usage) { //If "Do not award points for each usage" activated
                                        $possible_points += $answer['pts'];
                                    } else if (!in_array($answer['name'], $used_vars)) {
                                        $possible_points += $answer['pts'];
                                    }
                                }

                                //Calculate earned points
                                if (trim($answer['option']) == trim($answer['correct'])) { //If answer is correct
                                    $total_correct++;
                                    if ($award_points_for_each_usage) { //If "Do not award points for each usage" activated
                                        $points += $answer['pts'];
                                    } else if (!in_array($answer['name'], $used_vars)) {
                                        $points += $answer['pts'];
                                    }
                                }

                                $used_vars[] = $answer['name'];
                            }

                            if ($total_options === $total_correct) {
                                $correct = true;
                            }

                            if (!$correct && !$answer_pointed_activated) { //Set points to 0, only when answer is incorrect and different points for each answer option is disabled
                                $points = 0;
                            }

                            if($deduct_negative_points && !$correct){
                                $points = 0;
                                if(!$is_answered && $deduct_unanswered_negative_points) {
                                    $points -= $neg_points;
                                } else if(!$is_answered && !$deduct_unanswered_negative_points) {
                                } else {
                                    $points -= $neg_points;
                                }
                            } else if ($addition_positive_points && $correct) {
                                $points = 0;
                                $points += $posi_points;
                            }
                            $points = apply_filters('ld_aq_jumbled_dnd_sentence_points', $points, $questionData, $userResponse);
                            $correct = apply_filters('ld_aq_jumbled_dnd_sentence_correct', $correct, $questionData, $userResponse);

                            $extra['r'] = $userResponse;
                            $extra['c'] = $correct;

                            break;
                        case 'laq_jumbled_sentence':

                            $total_correct = 0;
                            $correct = false;
                            $total_options = count($userResponse);
                            $used_vars = [];

                            if (!$answer_pointed_activated) { //If different point for each answer activated
                                $points = $questionData['points'];
                                $possible_points = $questionData['points'];
                            } else {
                                $points = 0;
                                $possible_points = 0;
                            }

                            foreach ($userResponse as $answerIndex => $answer) {

                                $award_points_for_each_usage = $answer['pts_each_usage'] == 'no';

                                //Calculate possible points
                                if ($answer_pointed_activated) { //If different point for each answer activated

                                    if ($award_points_for_each_usage) { //If "Do not award points for each usage" activated
                                        $possible_points += $answer['pts'];
                                    } else if (!in_array($answer['name'], $used_vars)) {
                                        $possible_points += $answer['pts'];
                                    }
                                }

                                //Calculate earned points
                                if (in_array($answer['option'], explode('|', $answer['correct']))) { //If answer is correct
                                    $total_correct++;
                                    if ($answer_pointed_activated) {
                                        if ($award_points_for_each_usage) { //If "Do not award points for each usage" activated
                                            $points += $answer['pts'];
                                        } else if (!in_array($answer['name'], $used_vars)) {
                                            $points += $answer['pts'];
                                        }
                                    }
                                }

                                $used_vars[] = $answer['name'];
                            }

                            if ($total_options === $total_correct) {
                                $correct = true;
                            }

                            if (!$correct && !$answer_pointed_activated) { //Set points to 0, only when answer is incorrect and different points for each answer option is disabled
                                $points = 0;
                            }

                            if($deduct_negative_points && !$correct){
                                $points = 0;
                                if(!$is_answered && $deduct_unanswered_negative_points) {
                                    $points -= $neg_points;
                                } else if(!$is_answered && !$deduct_unanswered_negative_points) {
                                } else {
                                    $points -= $neg_points;
                                }
                            } else if ($addition_positive_points && $correct) {
                                $points = 0;
                                $points += $posi_points;
                            }
                            $points = apply_filters('ld_aq_jumbled_sentence_points', $points, $questionData, $userResponse);
                            $correct = apply_filters('ld_aq_jumbled_sentence_correct', $correct, $questionData, $userResponse);

                            $extra['r'] = $userResponse;
                            $extra['c'] = $correct;

                                break;
                        case 'kwf_blockly':

                            $total_correct = 0;
                            $correct = false;
                            $total_options = count($userResponse);
                            $used_vars = [];

                            if (!$answer_pointed_activated) { //If different point for each answer activated
                                $points = $questionData['points'];
                                $possible_points = $questionData['points'];
                            } else {
                                $points = 0;
                                $possible_points = 0;
                            }

                            foreach ($userResponse as $answerIndex => $answer) {

                                /* $award_points_for_each_usage = $answer['pts_each_usage'] == 'no';

                                //Calculate possible points
                                if ($answer_pointed_activated) { //If different point for each answer activated

                                    if ($award_points_for_each_usage) { //If "Do not award points for each usage" activated
                                        $possible_points += $answer['pts'];
                                    } else if (!in_array($answer['name'], $used_vars)) {
                                        $possible_points += $answer['pts'];
                                    }
                                } */
                          
                                //Calculate earned points
                                if ('success' == $answer['correct']) { //If answer is correct
                                    $total_correct++;
                                    if ($answer_pointed_activated) {
                                        if ($award_points_for_each_usage) { //If "Do not award points for each usage" activated
                                            $points += $answer['pts'];
                                        } else if (!in_array($answer['name'], $used_vars)) {
                                            $points += $answer['pts'];
                                        }
                                    }
                                }

                                //$used_vars[] = $answer['name'];
                            }

                            if ($total_options === $total_correct) {
                                $correct = true;
                            }

                            if (!$correct && !$answer_pointed_activated) { //Set points to 0, only when answer is incorrect and different points for each answer option is disabled
                                $points = 0;
                            }

                            if($deduct_negative_points && !$correct){
                                $points = 0;
                                if(!$is_answered && $deduct_unanswered_negative_points) {
                                    $points -= $neg_points;
                                } else if(!$is_answered && !$deduct_unanswered_negative_points) {
                                } else {
                                    $points -= $neg_points;
                                }
                            } else if ($addition_positive_points && $correct) {
                                $points = 0;
                                $points += $posi_points;
                            }
                            $points = apply_filters('kwf_blockly_points', $points, $questionData, $userResponse);
                            $correct = apply_filters('kwf_blockly_correct', $correct, $questionData, $userResponse);

                            $extra['r'] = $userResponse;
                            $extra['c'] = $correct;

                                break;
                        case 'kwf_h5p':

                            $total_correct = 0;
                            $correct = false;
                            $total_options = count($userResponse);
                            $used_vars = [];

                            if (!$answer_pointed_activated) { //If different point for each answer activated
                                $points = $questionData['points'];
                                $possible_points = $questionData['points'];
                            } else {
                                $points = 0;
                                $possible_points = 0;
                            }

                            foreach ($userResponse as $answerIndex => $answer) {

                                $award_points_for_each_usage = $answer['pts_each_usage'] == 'no';

                                //Calculate possible points
                                if ($answer_pointed_activated) { //If different point for each answer activated

                                    if ($award_points_for_each_usage) { //If "Do not award points for each usage" activated
                                        $possible_points += $answer['pts'];
                                    } else if (!in_array($answer['name'], $used_vars)) {
                                        $possible_points += $answer['pts'];
                                    }
                                }
                              
                                //Calculate earned points
                                if ($answer['correct'] === 'true') { //If answer is correct
                                    $total_correct++;
                                    if ($answer_pointed_activated) {
                                        if ($award_points_for_each_usage) { //If "Do not award points for each usage" activated
                                            $points += $answer['pts'];
                                        } else if (!in_array($answer['name'], $used_vars)) {
                                            $points += $answer['pts'];
                                        }
                                    }
                                }

                                //$used_vars[] = $answer['name'];
                            }

                            if ($total_options === $total_correct) {
                                $correct = true;
                            }

                            if (!$correct && !$answer_pointed_activated) { //Set points to 0, only when answer is incorrect and different points for each answer option is disabled
                                $points = 0;
                            }

                            if($deduct_negative_points && !$correct){
                                $points = 0;
                                if(!$is_answered && $deduct_unanswered_negative_points) {
                                    $points -= $neg_points;
                                } else if(!$is_answered && !$deduct_unanswered_negative_points) {
                                } else {
                                    $points -= $neg_points;
                                }
                            } else if ($addition_positive_points && $correct) {
                                $points = 0;
                                $points += $posi_points;
                            }
                            $points = apply_filters('kwf_h5p_points', $points, $questionData, $userResponse);
                            $correct = apply_filters('kwf_h5p_correct', $correct, $questionData, $userResponse);

                            $extra['r'] = $userResponse;
                            $extra['c'] = $correct;

                                break;
                            default:
                                break;
                        }

                        if (!$quiz->isHideAnswerMessageBox()) {
                            foreach ($questionModels as $key => $value) {
                                if ($value->getId() == $question_id) {
                                    if ($correct || $value->isCorrectSameText()) {
                                        $extra['AnswerMessage'] = do_shortcode(learndash_the_content($value->getCorrectMsg(), __FUNCTION__));
                                    } else {
                                        $extra['AnswerMessage'] = do_shortcode(learndash_the_content($value->getIncorrectMsg(), __FUNCTION__));
                                    }

                                    break;
                                }
                            }
                        }

                        if (floatval($possible_points) > 1) {
                            $extra['possiblePoints'] = $possible_points;
                        } else {
                            if ($addition_positive_points) {
                                $extra['possiblePoints'] = $questionModel->getPoints() > 1 ? $questionModel->getPoints() : $posi_points;
                            } else {
                                $extra['possiblePoints'] = $questionModel->getPoints();
                            }
                        }

                        $results[$question_id] = array(
                            'pid'       => $questionModel->getQuestionPostId(),
                            'id'        => $questionModel->getId(),
                            'c'         => $correct,
                            'p'         => $points,
                            'deduct_unanswered'=>$deduct_for_unanswered,
                            'neg_points'=>$neg_points,
                            'posi_points'=>$posi_points,
                            's'         => $statisticsData,
                            'e'         => $extra,
                            'o'         => (isset($info['older']) && $info['older'] == 'yes') ? 'yes' : 'no',
                            'apa'       => $answer_pointed_activated,
                            'ret_data'  => $ret_data,
                        );
                        if (in_array($questionModel->getAnswerType(), ['kwf_blockly', 'kwf_h5p', 'kwf_python', 'laq_swipe_questions', 'laq_jumbled_sentence','laq_audio_questions', 'laq_calculated_formula', 'laq_jumble_dnd_sentence'])) 
                        {
                            global $wpdb;
                            //$sql_str = $wpdb->prepare('SELECT statistic_ref_id FROM ' . LDLMS_DB::get_table_name('quiz_statistic_ref') . ' WHERE quiz_id=%d AND user_id=%d ORDER BY create_time DESC', $id, $user_id);
                            $sql_str = $wpdb->prepare('SELECT MAX(statistic_ref_id) FROM ' . LDLMS_DB::get_table_name('quiz_statistic_ref') . ' WHERE quiz_id=%d AND user_id=%d', $id, $user_id);
                            $quiz_post_id_statistic_ref_id = $wpdb->get_var($sql_str);
                            if (!empty($quiz_post_id_statistic_ref_id)) {

                                $sql_str = $wpdb->prepare(
                                    "update " . LDLMS_DB::get_table_name('quiz_statistic') . " set  answer_data='" . maybe_serialize($userResponse) . "' WHERE statistic_ref_id=%d and question_id=%d",
                                    $quiz_post_id_statistic_ref_id, $question_id
                                );

                                /* if($questionModel->getAnswerType() == 'kwf_blockly'){
                                    $correct_count = intval($userResponse[0]['correct_count']);
                                    $incorrect_count = intval($userResponse[0]['incorrect_count']);
                                    
                                    // Update answer_data, correct_count, and incorrect_count for all types of questions
                                    $sql_str = $wpdb->prepare(
                                        "UPDATE " . LDLMS_DB::get_table_name('quiz_statistic') . " SET correct_count=%d, incorrect_count=%d WHERE statistic_ref_id=%d AND question_id=%d",                                     
                                        $correct_count,
                                        $incorrect_count,
                                        $quiz_post_id_statistic_ref_id,
                                        $question_id
                                    );
                                } */
                        
                                $wpdb->query($sql_str);
                            }
                           /*  if (!empty($quiz_post_id_statistic_ref_id)) {
                                // Get counts from $userResponse array
                                
                                $correct_count = intval($userResponse[0]['correct_count']);
                                $incorrect_count = intval($userResponse[0]['incorrect_count']);
                                
                                // Update answer_data, correct_count, and incorrect_count for all types of questions
                                $sql_str = $wpdb->prepare(
                                    "UPDATE " . LDLMS_DB::get_table_name('quiz_statistic') . " SET answer_data=%s, correct_count=%d, incorrect_count=%d WHERE statistic_ref_id=%d AND question_id=%d",
                                    maybe_serialize($userResponse),
                                    $correct_count,
                                    $incorrect_count,
                                    $quiz_post_id_statistic_ref_id,
                                    $question_id
                                );
                        
                                // Execute the SQL query
                                $wpdb->query($sql_str);
                            } */
                        }
                    
                }
            }
        }

        /**
         * Fires after a quiz question is answered.
         *
         * @param array                $results         An array of quiz results data.
         * @param WpProQuiz_Model_Quiz $quiz            WpProQuiz_Model_Quiz object.
         * @param array                $question_models An array of question model objects.
         */
        do_action('ldadvquiz_answered', $results, $quiz, $questionModels);

        $total_points = 0;

        foreach ($results as $r_idx => $result) {
            if ((isset($result['e'])) && (!empty($result['e']))) {
                if ((isset($result['e']['type'])) && (!empty($result['e']['type']))) {
                    $response_str = '';

                    switch ($result['e']['type']) {
                        case 'essay':
                            if ((isset($result['e']['graded_id'])) && (!empty($result['e']['graded_id']))) {
                                $response_str = maybe_serialize(array('graded_id' => $result['e']['graded_id']));
                            }
                            break;

                        case 'laq_audio_questions':
                            if ((isset($result['e']['graded_id'])) && (!empty($result['e']['graded_id']))) {
                                $response_str = maybe_serialize(array('graded_id' => $result['e']['graded_id']));
                            }
                            break;

                        case 'free_answer':
                            if ((isset($result['e']['r'])) && (!empty($result['e']['r']))) {

                                $response_str = maybe_serialize(array(trim($result['e']['r'])));
                            }
                            break;

                        case 'assessment_answer':
                            if ((isset($result['e']['r'])) && (!empty($result['e']['r']))) {
                                $response_str = maybe_serialize(array((string) $result['e']['r']));
                            }
                            break;

                        case 'multiple':
                        case 'single':
                        default:
                            if ((isset($result['e']['r'])) && (!empty($result['e']['r']))) {
                                $result_array = array();
                                foreach ($result['e']['r'] as $ri_idx => $ri) {
                                    if ($ri === true) {
                                        $ri = 1;
                                    } elseif ($ri === false) {
                                        $ri = 0;
                                    }

                                    $result_array[$ri_idx] = $ri;
                                }
                                $response_str = maybe_serialize($result_array);
                            }
                            break;

                            break;
                    }

                    if (!empty($response_str)) {
                        $answers_nonce = wp_create_nonce('ld_quiz_anonce' . $user_id . '_' . $id . '_' . $quiz_post_id . '_' . $r_idx . '_' . $response_str);
                        $results[$r_idx]['a_nonce'] = $answers_nonce;
                    }
                }

            }

            $points_array = array(
                'points' => floatval($result['p']),
                'correct' => intval($result['c']),
                'possiblePoints' => floatval($result['e']['possiblePoints']),
            );
            if ($points_array['correct'] === false) {
                $points_array['correct'] = 0;
            } else if ($points_array['correct'] === true) {
                $points_array['correct'] = 1;
            }
            $points_array['points']=absint($points_array['points']);
            $points_array['correct']=absint($points_array['correct']);
            $points_array['possiblePoints']=absint($points_array['possiblePoints']);
            $points_str = maybe_serialize($points_array);
            $points_nonce = wp_create_nonce('ld_quiz_pnonce' . $user_id . '_' . $id . '_' . $quiz_post_id . '_' . $r_idx . '_' . $points_str);
            $results[$r_idx]['p_nonce'] = $points_nonce;
        }

        return json_encode($results);
    }

    /**
     * Redirect from the Advanced Quiz edit or add link to the Quiz edit or add link
     *
     * @since 2.1.0
     */
    public function quiz_edit_redirect()
    {

        if (!empty($_GET['page']) && $_GET['page'] == 'ldAdvQuiz' && empty($_GET['module']) && !empty($_GET['action']) && $_GET['action'] == 'addEdit') {

            if (!empty($_GET['post_id'])) {
                header('Location: ' . admin_url('post.php?action=edit&post=' . absint($_GET['post_id'])));
                exit;
            } elseif (!empty($_GET['quizId'])) {
                $post_id = learndash_get_quiz_id_by_pro_quiz_id(absint($_GET['quizId']));

                if (!empty($post_id)) {
                    header('Location: ' . admin_url('post.php?action=edit&post=' . absint($post_id)));
                } else {
                    header('Location: ' . admin_url('edit.php?post_type=sfwd-quiz'));
                }

                exit;
            }

            header('Location: ' . admin_url('post-new.php?post_type=sfwd-quiz'));
            exit;
        }
    }

    /**
     * Echoes quiz content
     *
     * @since 2.1.0
     *
     * @param  int $pro_quiz_id
     */
    public static function showQuizContent($pro_quiz_id)
    {
        global $post;

        if (empty($post) || $post->post_type == 'sfwd-quiz') {
            return '';
        }

        echo self::get_description($pro_quiz_id);
    }

    /**
     * Returns the HTML representation of the quiz description
     *
     * @since 2.1.0
     *
     * @param  int $pro_quiz_id
     *
     * @return string HTML representation of quiz description
     */
    public static function get_description($pro_quiz_id)
    {
        $post_id = learndash_get_quiz_id_by_pro_quiz_id($pro_quiz_id);

        if (empty($post_id)) {
            return '';
        }

        $quiz = get_post($post_id);

        if (empty($quiz->post_content)) {
            return '';
        }

        /**
         * Filters the description of the quiz.
         *
         * @param string $quiz_description The quiz description.
         */
        $content = apply_filters('ldadvquiz_the_content', $quiz->post_content);

        /**
         * Added call to do_shortcode to process any shortcodes within the quiz content.
         *
         * @since 2.6.0
         */
        $content = do_shortcode($content);

        $content = str_replace(']]>', ']]&gt;', $content);
        return "<div class='wpProQuiz_description'>" . $content . '</div>';
    }

    /**
     * Outputs the debugging message to the error log file
     *
     * @since 2.1.0
     *
     * @param  string $msg Debugging message
     */
    public function debug($msg)
    {
    }

    /**
     * Does the list of questions for this quiz have a graded question in it
     * Dataset used is not the quizdata saved to user meta, but follows the
     * Question Model of WpProQuiz
     *
     * @since 2.1.0
     *
     * @param array $questions
     *
     * @return bool
     */
    public static function quiz_has_graded_question($questions)
    {
        $graded_question_types = array('essay', 'laq_audio_questions');

        foreach ($questions as $question) {
            if (!is_a($question, 'WpProQuiz_Model_Question')) {
                continue;
            }

            if (in_array($question->getAnswerType(), $graded_question_types)) {
                // found one! halt foreach and return true;
                return true;
            }
        }

        // foreach completed without finding any, return false
        return false;
    }

    /**
     * Checks a users submitted quiz attempt to see if that quiz
     * has graded questions and if all of them have been graded
     *
     * @since 2.2.0
     *
     * @param array $quiz_attempt Quiz Attempt data.
     */
    public static function quiz_attempt_has_ungraded_question($quiz_attempt)
    {
        if (isset($quiz_attempt['graded'])) {
            foreach ($quiz_attempt['graded'] as $graded) {
                if ('not_graded' == $graded['status']) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * This function runs when a quiz is started and is used to set the quiz start timestamp
     *
     * @since 2.3.0
     *
     * @param array  $quizdata Quiz data array
     * @param object $user     WP_User object
     */
    public function set_quiz_status_meta($quizdata, $user)
    {

        if (empty($quizdata)) {
            return;
        }
        if (!($user instanceof WP_User)) {
            return;
        }

        if (isset($quizdata['questions'])) {
            unset($quizdata['questions']);
        }

        if ((isset($quizdata['quiz'])) && ($quizdata['quiz'] instanceof WP_Post)) {
            $quiz_post = $quizdata['quiz'];
            unset($quizdata['quiz']);
            $quizdata['quiz'] = intval($quiz_post->ID);
        }

        $course_id = 0;
        $lesson_id = 0;
        $topic_id = 0;

        if ((isset($quizdata['course'])) && ($quizdata['course'] instanceof WP_Post)) {
            $course_post = $quizdata['course'];
            unset($quizdata['course']);
            $quizdata['course'] = intval($course_post->ID);
            $course_id = $quizdata['course'];
        }
        if ((isset($quizdata['lesson'])) && ($quizdata['lesson'] instanceof WP_Post)) {
            $lesson_post = $quizdata['lesson'];
            unset($quizdata['lesson']);
            $quizdata['lesson'] = intval($lesson_post->ID);
            $lesson_id = $quizdata['lesson'];
        }
        if ((isset($quizdata['topic'])) && ($quizdata['topic'] instanceof WP_Post)) {
            $topic_post = $quizdata['topic'];
            unset($quizdata['topic']);
            $quizdata['topic'] = intval($topic_post->ID);
            $topic_id = $quizdata['topic'];
        }

        if ((isset($quizdata['course'])) && (!empty($quizdata['course']))) {
            // Update the Course if this quiz has.
            $course_start_time = learndash_activity_course_get_earliest_started($user->ID, $quizdata['course'], $quizdata['started']);
            $course_activity = learndash_activity_start_course($user->ID, $quizdata['course'], $course_start_time);
            if ($course_activity) {
                learndash_activity_update_meta_set(
                    $course_activity->activity_id,
                    array(
                        'steps_completed' => learndash_course_get_completed_steps($user->ID, $quizdata['course']),
                        'steps_last_id' => $quizdata['quiz'],
                    )
                );
            }

            if ((isset($quizdata['lesson'])) && (!empty($quizdata['lesson']))) {
                learndash_activity_start_lesson($user->ID, $quizdata['course'], $quizdata['lesson'], $quizdata['started']);
            }
            if ((isset($quizdata['topic'])) && (!empty($quizdata['topic']))) {
                learndash_activity_start_topic($user->ID, $quizdata['course'], $quizdata['topic'], $quizdata['started']);
            }
        }

        LDLMS_User_Quiz_Resume::delete_user_quiz_resume_metadata($user->ID, $quizdata['quiz'], $quizdata['course'], $quizdata['started']);

        if ((isset($quizdata['started'])) && (!empty($quizdata['started'])) && (isset($quizdata['completed'])) && (!empty($quizdata['completed']))) {

            if ($quizdata['pass'] == true) {
                $quizdata_pass = true;
            } else {
                $quizdata_pass = false;
            }

            $quiz_args = array(
                'course_id' => $quizdata['course'],
                'user_id' => $user->ID,
                'post_id' => $quizdata['quiz'],
                'activity_type' => 'quiz',
                'activity_completed' => 0,
            );
            $quiz_activity = learndash_get_user_activity($quiz_args);
            if ((is_object($quiz_activity)) && (property_exists($quiz_activity, 'activity_id')) && (!empty($quiz_activity->activity_id))) {
                $activity_id = (int) $quiz_activity->activity_id;
            } else {
                $activity_id = 0;
            }
            learndash_update_user_activity(
                array(
                    'activity_id' => $activity_id,
                    'course_id' => $quizdata['course'],
                    'user_id' => $user->ID,
                    'post_id' => $quizdata['quiz'],
                    'activity_type' => 'quiz',
                    'activity_status' => $quizdata_pass,
                    'activity_started' => $quizdata['started'],
                    'activity_completed' => $quizdata['completed'],
                    'activity_meta' => $quizdata,
                )
            );
        }
    }


    /**
     * This function runs when a quiz is completed, and is use to set $_POSTS['results'] to use in the data hook
     *
     * @since 2.1.0
     *
     * @param integer $statistic_ref_id Quiz Statistics Ref ID.
     */
    public function set_results_array_for_default($statistic_ref_id = 0){
        $_POST['results']=json_decode( stripslashes( $_POST['res2'] ), true );

    }
    /**
     * This function runs when a quiz is completed, and does the action 'wp_pro_quiz_completed_quiz'
     *
     * @since 2.1.0
     *
     * @param integer $statistic_ref_id Quiz Statistics Ref ID.
     */

    public function wp_pro_quiz_completed($statistic_ref_id = 0) {
        learndash_quiz_debug_log_message('in ' . __FUNCTION__);
        learndash_quiz_debug_log_message('statistic_ref_id ' . $statistic_ref_id);
        if (is_user_logged_in()) {
            $user_id = get_current_user_id();
        } else {
            $user_id = 0;
        }
        
        $results = array();
        $quiz_pro_id = isset($_POST['quizId']) ? absint($_POST['quizId']) : null;
        $quiz_post_id = isset($_POST['quiz']) ? absint($_POST['quiz']) : null;
        $records = json_decode( stripslashes( $_POST['res2'] ), true );
        
        $score = 0;
        $points = 0;
        $total_points = 0;
        $questions_shown_count = 0;
        foreach ($records as $index => $record) {
            if ($index != 'comp') {
                if( array_key_exists('points', $record ) ) {
                    $points += floatval($record['points']);
                    $total_points += floatval($record['possiblePoints']);
                    $score += intval($record['correct']);
                    $questions_shown_count += 1;
                }
            }
        }
        
        if( $total_points > 0 )
            $result = ($points * 100) / $total_points;
            $result = round($result,2);

        $results = array();
        $quiz_pro_id = isset($_POST['quizId']) ? absint($_POST['quizId']) : null;
        $quiz_post_id = isset($_POST['quiz']) ? absint($_POST['quiz']) : null;
        $timespent = isset($_POST['timespent']) ? floatval($_POST['timespent']) : null;

        if ((is_null($quiz_post_id)) || (is_null($quiz_pro_id)) || (is_null($points))) {
            return json_encode($results);
        }

        $course_id = ((isset($_POST['course_id'])) && (intval($_POST['course_id']) > 0)) ? intval($_POST['course_id']) : learndash_get_course_id($quiz_post_id);
        $lesson_id = ((isset($_POST['lesson_id'])) && (intval($_POST['lesson_id']) > 0)) ? intval($_POST['lesson_id']) : 0;
        $topic_id = ((isset($_POST['topic_id'])) && (intval($_POST['topic_id']) > 0)) ? intval($_POST['topic_id']) : 0;
        
        

        $quizMapper = new WpProQuiz_Model_QuizMapper();
        $quiz_pro = $quizMapper->fetch($quiz_pro_id);
        if ((!$quiz_pro) || (!is_a($quiz_pro, 'WpProQuiz_Model_Quiz'))) {
            return json_encode($results);
        }
        $quiz_pro->setPostId($quiz_post_id);

        $questionMapper = new WpProQuiz_Model_QuestionMapper();
        $questions = $questionMapper->fetchAll($quiz_pro);
        if (is_array($questions)) {
            $questions_count = count($questions);
        }

        // check if these set of questions has questions that need to be graded
        $has_graded = self::quiz_has_graded_question($questions);

        // store the id's of the graded question to be saved in usermeta
        $graded = array();
        
        foreach ($records as $question_id => $individual_result) {
            if ('comp' == $question_id) {
                continue;
            }

            if (isset($individual_result['graded_id']) && !empty($individual_result['graded_id'])) {
                $graded[$question_id] = array(
                    'post_id' => intval($individual_result['graded_id']),
                    'status' => esc_html($individual_result['graded_status']),
                    'points_awarded' => floatval($individual_result['points']),
                );
            }

            $question_post_id = learndash_get_question_post_by_pro_id($question_id);
            $question_type = get_post_meta($question_post_id, 'question_type', true);
            //if (!empty($question_type) && in_array($question_type, [ 'laq_swipe_questions', 'laq_audio_questions', 'laq_jumbled_sentence', 'laq_calculated_formula', 'laq_jumble_dnd_sentence'])) 
            {
                global $wpdb;

                $sql_str = $wpdb->prepare('SELECT statistic_ref_id FROM ' . LDLMS_DB::get_table_name('quiz_statistic_ref') . ' WHERE quiz_id=%d AND user_id=%d ORDER BY create_time DESC', $quiz_pro_id, $user_id);
                $quiz_post_id_statistic_ref_id = $wpdb->get_var($sql_str);
                
                if (!empty($quiz_post_id_statistic_ref_id)) {
                    
                    $sql_str = $wpdb->prepare('SELECT * FROM ' . LDLMS_DB::get_table_name('quiz_statistic') . " WHERE statistic_ref_id=%d and question_id=%d", $quiz_post_id_statistic_ref_id, $question_id);//answer_data!='' and 
                    $res = $wpdb->get_results($sql_str);
                    
                    if( count( $res ) > 0 ) {
                        if( empty( $res[0]->answer_data ) ) {
                            $sql_str = $wpdb->prepare(
                                "update " . LDLMS_DB::get_table_name('quiz_statistic') . " set answer_data='" . maybe_serialize($individual_result) . "' WHERE statistic_ref_id=%d and question_id=%d",
                                $quiz_post_id_statistic_ref_id, $question_id
                            );                          
                            $wpdb->query($sql_str);
                        }
                        
                    } else{
                        //if(  $user_id == 1 ) 
                        {
                            if( array_key_exists('points', $individual_result) && ( floatval( $individual_result['points'] ) > 0 || floatval( $individual_result['possiblePoints'] ) > 0 )) 
                            {
                                $refData = array(
                                    'statistic_ref_id'        => $quiz_post_id_statistic_ref_id,
                                    'question_id'   => $question_id,
                                    'correct_count' => (array_key_exists('correct', $individual_result) && ($individual_result['correct']=="1" || $individual_result['correct']==1)?1:0),
                                    'incorrect_count'        => (array_key_exists('correct', $individual_result) && ($individual_result['correct']=="1" || $individual_result['correct']==1)?0:1),
                                    'hint_count'    => 0,
                                    'points'         => (array_key_exists('possiblePoints', $individual_result)?floatval($individual_result['possiblePoints']):0),
                                    'question_time'         => $individual_result['time'],
                                    'answer_data'         => maybe_serialize($individual_result),
                                    'ld_aq_points'         => $individual_result['points'],
                                    'question_post_id'         => $question_post_id
                                );
                                
                                $refFormat = array( '%d', '%d', '%d', '%d', '%d', '%f', '%d', '%s', '%f', '%d' );
                                $wpdb->insert( LDLMS_DB::get_table_name('quiz_statistic'), $refData, $refFormat );
                            }
                        }
                    }
                    
                }
            }
        }
        
        if (empty($graded)) {
            $has_graded = false;
        }

        if ((isset($_POST['quiz_nonce'])) && (isset($_POST['quizId'])) && (isset($_POST['quizId']))) {
            if (!wp_verify_nonce($_POST['quiz_nonce'], 'sfwd-quiz-nonce-' . absint($_POST['quiz']) . '-' . absint($_POST['quizId']) . '-' . $user_id)) {
                return;
            }
        } elseif (empty($_SERVER['HTTP_REFERER'])) {
            return;
        }

        $user_quiz_meta = array();
        if (!empty($user_id)) {
            $user_quiz_meta = get_user_meta($user_id, '_sfwd-quizzes', true);
            $user_quiz_meta = maybe_unserialize($user_quiz_meta);

            if (!is_array($user_quiz_meta)) {
                $user_quiz_meta = array();
            }
        }

        $quiz_post_settings = learndash_get_setting($quiz_post_id);
        if (!is_array($quiz_post_settings)) {
            $quiz_post_settings = array();
        }
        if (!isset($quiz_post_settings['passingpercentage'])) {
            $quiz_post_settings['passingpercentage'] = 0;
        }
        $passingpercentage = absint($quiz_post_settings['passingpercentage']);

        $pass = ($result >= $passingpercentage) ? 1 : 0;
        $quiz_post = get_post($quiz_post_id);

        $quizdata = array(
            'quiz' => $quiz_post_id,
            'score' => $score,
            'count' => $questions_count,
            'question_show_count' => $questions_shown_count,
            'pass' => $pass,
            'rank' => '-',
            'time' => time(),
            'pro_quizid' => $quiz_pro_id,
            'course' => $course_id,
            'lesson' => $lesson_id,
            'topic' => $topic_id,
            'points' => floatval($points),
            'total_points' => floatval($total_points),
            'percentage' => $result,
            'timespent' => $timespent,
            'has_graded' => ($has_graded) ? true : false,
            'statistic_ref_id' => absint($statistic_ref_id),
            'started' => 0,
            'completed' => 0,
        );
        
        //On the timestamps below we divide against 1000 because they were generated via JavaScript which uses milliseconds.
        if (isset($records['comp']['quizStartTimestamp'])) {
            $quizdata['started'] = intval($records['comp']['quizStartTimestamp'] / 1000);
        }

        if (isset($records['comp']['quizEndTimestamp'])) {
            $quizdata['completed'] = intval($records['comp']['quizEndTimestamp'] / 1000);
        }

        if ((isset($quizdata['started'])) && (!empty($quizdata['started'])) && (isset($quizdata['completed'])) && (!empty($quizdata['completed']))) {
            $quiz_time_diff = absint($quizdata['completed']) - absint($quizdata['started']);
            $quiz_time_end = time();
            $quiz_time_start = $quiz_time_end - $quiz_time_diff;

            $quizdata['started'] = $quiz_time_start;
            $quizdata['completed'] = $quiz_time_end;
        } else {
            $quizdata['started'] = 0;
            $quizdata['completed'] = 0;
        }

        if (!empty($graded)) {
            $quizdata['graded'] = $graded;
        }

        $quizdata['ld_version'] = LEARNDASH_VERSION;

        $quizdata['quiz_key'] = $quizdata['completed'] . '_' . absint($quiz_pro_id) . '_' . absint($quiz_post_id) . '_' . absint($course_id);
        if (!empty($user_id)) {
            if (is_array($user_quiz_meta) && count($user_quiz_meta) > 0) {
                $is_new = false;
                for ($i = count($user_quiz_meta); $i > 0; $i--) {
                    $quizdata_temp = $user_quiz_meta[$i - 1];
                    if (array_key_exists('quiz', $quizdata_temp) && array_key_exists('completed', $quizdata_temp) && $quizdata_temp['quiz'] == $quizdata['quiz'] && $quizdata_temp['completed'] == $quizdata['completed']) {
                        $user_quiz_meta[$i - 1] = $quizdata;
                        $is_new = true;
                    }
                }
            }
            if( count( $user_quiz_meta ) > 0 ) {
                $user_quiz_meta[count( $user_quiz_meta )-1] = $quizdata;
            }

            learndash_quiz_debug_log_message('calling update_user_meta()');
            learndash_quiz_debug_log_message('quizdata<pre>' . print_r($quizdata, true) . '</pre>');

            // Not sure why this is here.
            //$quizdata['quiz'] = $quiz_post;
            update_user_meta($user_id, '_sfwd-quizzes', $user_quiz_meta);
        }
        
        if (!empty($course_id)) {
            $quizdata['course'] = get_post($course_id);
        } else {
            $quizdata['course'] = 0;
        }

        if (!empty($lesson_id)) {
            $quizdata['lesson'] = get_post($lesson_id);
        } else {
            $quizdata['lesson'] = 0;
        }

        if (!empty($topic_id)) {
            $quizdata['topic'] = get_post($topic_id);
        } else {
            $quizdata['topic'] = 0;
        }

        $quizdata['questions'] = $questions;

        if (!empty($user_id)) {
            /**
             * Fires after the quiz is submitted
             *
             * @since 3.0.0
             *
             * @param array   $quiz_data    An array of quiz data.
             * @param WP_User $current_user Current user object.
             */
            do_action('ldavq_quiz_submitted', $quizdata, get_user_by('id', $user_id));
            do_action('ldavq_audio_submitted', $quizdata, get_user_by('id', $user_id));

            /**
             * Changed in 2.6.0. If the quiz has essay type questions that are not
             * auto-graded we don't send out the 'learndash_quiz_completed' action.
             */
            $send_quiz_completed = true;
            if ((isset($quizdata['has_graded'])) && (true === $quizdata['has_graded'])) {
                if ((isset($quizdata['graded'])) && (!empty($quizdata['graded']))) {
                    foreach ($quizdata['graded'] as $grade_item) {
                        if ((isset($grade_item['status'])) && ($grade_item['status'] !== 'graded')) {
                            $send_quiz_completed = false;
                        }
                    }
                }
            }

            if (0 === $quizdata['pass']) {
                $send_quiz_completed = false;
            }

            if (true === $send_quiz_completed) {
                if (!empty($course_id)) {
                    $quiz_parent_post_id = 0;
                    if (!empty($topic_id)) {
                        $quiz_parent_post_id = $topic_id;
                    } elseif (!empty($lesson_id)) {
                        $quiz_parent_post_id = $lesson_id;
                    }

                    if (!empty($quiz_parent_post_id)) {
                        if (learndash_can_complete_step($user_id, $quiz_parent_post_id, $course_id)) {
                            learndash_process_mark_complete($user_id, $quiz_parent_post_id, false, $course_id);
                        }
                    } else {
                        $all_quizzes_complete = true;
                        $quizzes = learndash_get_global_quiz_list($course_id);
                        if (!empty($quizzes)) {
                            foreach ($quizzes as $quiz) {
                                if (learndash_is_quiz_notcomplete($user_id, array($quiz->ID => 1), false, $course_id)) {
                                    $all_quizzes_complete = false;
                                    break;
                                }
                            }
                        }
                        if (true === $all_quizzes_complete) {
                            learndash_process_mark_complete($user_id, $course_id, false, $course_id);
                        }
                    }
                }

                /** This action is documented in includes/ld-users.php */
                do_action('ldavq_quiz_completed', $quizdata, get_user_by('id', $user_id));
            } elseif (defined('LEARNDASH_QUIZ_ESSAY_SUBMIT_COMPLETED') && LEARNDASH_QUIZ_ESSAY_SUBMIT_COMPLETED === true) {
                /** This action is documented in includes/ld-users.php */
                do_action('ldavq_quiz_completed', $quizdata, get_user_by('id', $user_id));
            }
        }

        $results[$quiz_pro_id]['quiz_result_settings'] = array(
            'showAverageResult' => $quiz_pro->isShowAverageResult() ? 1 : 0,
            'showCategoryScore' => $quiz_pro->isShowCategoryScore() ? 1 : 0,
            'showRestartQuizButton' => $quiz_pro->isBtnRestartQuizHidden() ? 0 : 1,
            'showResultPoints' => $quiz_pro->isHideResultPoints() ? 0 : 1,
            //'showResultCorrectQuestion' => $quiz_pro->isHideResultCorrectQuestion() ? 0 : 1,
            'showResultQuizTime' => $quiz_pro->isHideResultQuizTime() ? 0 : 1,
            //'showAnswerMessageBox'      => $quiz_pro->isHideAnswerMessageBox() ? 0 : 1,
            'showViewQuestionButton' => $quiz_pro->isBtnViewQuestionHidden() ? 0 : 1,
        );
        /** This filter is documented in includes/lib/wp-pro-quiz/lib/view/WpProQuiz_View_FrontQuiz.php */
        $results[$quiz_pro_id]['showContinueButton'] = apply_filters('show_quiz_continue_buttom_on_fail', false, $quizdata['quiz']) ? 1 : 0;

        /**
         * Filters settings of the completed quiz results.
         *
         * @param array $quiz_result_settings An array of quiz result settings data.
         * @param mixed $quiz_data            An array of quiz data.
         */
        $results[$quiz_pro_id]['quiz_result_settings'] = apply_filters('learndash_quiz_completed_result_settings', $results[$quiz_pro_id]['quiz_result_settings'], $quizdata);
        
        //echo json_encode( $results );

        // We should not exit here. The calling action source needs to complete the processing and lock.
        //exit();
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
     * Returns an array of quizes in the string format of "$quiz_id - $quiz_name"
     *
     * @since 2.1.0
     *
     * @return array  $list  String of $q->getId() . ' - ' . $q->getName()
     */
    public static function get_quiz_list()
    {
        $quizzes_list = array();

        global $wpdb;

        $quiz_items = $wpdb->get_results($wpdb->prepare('SELECT id, name FROM ' . LDLMS_DB::get_table_name('quiz_master') . ' ORDER BY %s ', 'id'));
        if (!empty($quiz_items)) {
            foreach ($quiz_items as $q) {
                $quizzes_list[$q->id] = $q->id . ' - ' . $q->name;
            }
        }
        return $quizzes_list;
    }

    /**
     * Echoes the HTML with inline javascript that contains the JSON representation of the certificate details and continue link details
     *
     * @since 2.1.0
     *
     * @param int $pro_quiz_id WPProQuiz ID
     */
    public static function certificate_details($pro_quiz_id = null)
    {

        $quiz_post_id = 0;

        if (is_null($pro_quiz_id)) {
            global $post;
            if (($post instanceof WP_Post) && ($post->post_type == 'sfwd-quiz')) {
                $pro_quiz_id = $post->ID;
            }
        } else {
            if (is_a($pro_quiz_id, 'WpProQuiz_Model_Quiz')) {
                $pro_quiz = $pro_quiz_id;
                $pro_quiz_id = $pro_quiz->getId();
                $quiz_post_id = $pro_quiz->getPostId();
            } else {
                $quiz_post_id = learndash_get_quiz_id_by_pro_quiz_id($pro_quiz_id);
            }

            if (!empty($quiz_post_id)) {
                $quiz_post = get_post($quiz_post_id);
                if (($quiz_post instanceof WP_Post) && ($quiz_post->post_type == 'sfwd-quiz')) {
                    $quiz_post_id = $quiz_post->ID;
                }
            }
        }

        if (!empty($quiz_post_id)) {
            $continue_link = learndash_quiz_continue_link($quiz_post_id);

            echo '<script>';
            echo 'var certificate_details = ' . json_encode(learndash_certificate_details($quiz_post_id)) . ';';
            echo '</script>';

            echo '<script>';
            echo 'var certificate_pending = "' .
            SFWD_LMS::get_template(
                'learndash_quiz_messages',
                array(
                    'quiz_post_id' => $quiz_post_id,
                    'context' => 'quiz_certificate_pending_message',
                    'message' => sprintf(
                        // translators: questions
                        esc_html_x('Certificate Pending - %s still need to be graded, please check your profile for the status', 'placeholder: questions', 'learndash-advanced-quizzes'),
                        learndash_get_custom_label('questions')
                    ),
                )
            ) . '";';
            echo '</script>';

            /** Continue link will appear through javascript **/
            echo '<script>';
            echo "var continue_details ='" . $continue_link . "';";
            echo '</script>';
        }
    }

    /**
     * Returns the certificate link appended to input HTML content if the Post ID is set, else it only returns the input HTML content
     *
     * @since 2.1.0
     *
     * @param  string $content HTML
     * @param  mixed  $pro_quiz (integer) WPProQuixz ID, (object) WpProQuiz_Model_Quiz
     *
     * @return string HTML $content or $content concatenated with the certificate link
     */
    public static function certificate_link($content, $pro_quiz = null)
    {
        $quiz_post_id = null;
        $pro_quiz_id = null;

        if (!is_null($pro_quiz)) {
            if (is_a($pro_quiz, 'WpProQuiz_Model_Quiz')) {
                $pro_quiz_id = $pro_quiz->getId();
                $quiz_post_id = $pro_quiz->getPostId();
            } else {
                $pro_quiz_id = absint($pro_quiz);
            }
        }

        if (empty($quiz_post_id)) {
            if (empty($pro_quiz_id)) {
                //global $post;
                //if ( ( $post instanceof WP_Post ) && ( $post->post_type == 'sfwd-quiz' ) ) {
                //    $quiz_post_id = $post->ID;
                //}

                $post_id = get_the_ID();
                if (!empty($post_id)) {
                    $quiz_post = get_post($post_id);
                    if (($quiz_post instanceof WP_Post) && ($quiz_post->post_type == 'sfwd-quiz')) {
                        $quiz_post_id = $quiz_post->ID;
                    }
                }
            }

            if (empty($quiz_post_id)) {
                $quiz_post_id = learndash_get_quiz_id_by_pro_quiz_id($pro_quiz_id);
                if (!empty($quiz_post_id)) {
                    $quiz_post = get_post($quiz_post_id);
                    if (($quiz_post instanceof WP_Post) && ($quiz_post->post_type == 'sfwd-quiz')) {
                        $quiz_post_id = $quiz_post->ID;
                    }
                }
            }
        } else {
            $quiz_post = get_post($quiz_post_id);
            if (($quiz_post instanceof WP_Post) && ($quiz_post->post_type == 'sfwd-quiz')) {
                $quiz_post_id = $quiz_post->ID;
            } else {
                $quiz_post_id = 0;
            }
        }

        if (!empty($quiz_post_id)) {
            $cd = learndash_certificate_details($quiz_post_id);
            if ((!empty($cd)) && (isset($cd['certificateLink'])) && (!empty($cd['certificateLink']))) {
                $user_id = get_current_user_id();
                /** This filter is documented in includes/ld-certificates.php */
                $ret = "<a class='btn-blue' href='" . $cd['certificateLink'] . "' target='_blank'>" . apply_filters(
                    'ld_certificate_link_label',
                    SFWD_LMS::get_template(
                        'learndash_quiz_messages',
                        array(
                            'quiz_post_id' => $quiz_post_id,
                            'context' => 'quiz_certificate_button_label',
                            'message' => esc_html__('PRINT YOUR CERTIFICATE', 'learndash-advanced-quizzes'),
                        )
                    ),
                    $user_id,
                    $quiz_post_id
                ) . '</a>';
                $content .= $ret;
            }
        }

        return $content;
    }

    /**
     * Returns the HTML of the add or edit page for the current quiz.  If advanced quizes are disabled, it returns an empty string.
     *
     * @since 2.1.0
     *
     * @return string
     */
    public static function edithtml()
    {
        global $pagenow, $post;
        $_post = array('1');

        if (!empty($_GET['templateLoadId'])) {
            $_post = $_GET;
        }

        if ($pagenow == 'post-new.php' && @$_GET['post_type'] == 'sfwd-quiz' || $pagenow == 'post.php' && !empty($_GET['post']) && @get_post($_GET['post'])->post_type == 'sfwd-quiz') {
            //To fix issues with plugins using get_current_screen
            $screen_file = ABSPATH . '/wp-admin/includes/screen.php';
            require_once $screen_file;
            //To fix issues with plugins using get_current_screen

            $quizId = 0;
            $post_id = 0;
            if (!empty($_GET['post'])) {
                $post_id = intval($_GET['post']);
                $quizId = intval(learndash_get_setting($post_id, 'quiz_pro', true));

                /** This filter is documented in includes/admin/classes-posts-edits/class-learndash-admin-quiz-edit.php */
                if (apply_filters('learndash_disable_advance_quiz', false, $post_id)) {
                    return '';
                }
            } else {
                global $post;
                if ((is_a($post, 'WP_Post')) && ($post->post_type == 'sfwd-quiz')) {
                     $post_id = $post->ID;
                }
            }

            $pro_quiz = new WpProQuiz_Controller_Quiz();

            ob_start();
            $pro_quiz->route(
                array(
                    'action' => 'addEdit',
                    'quizId' => $quizId,
                    'post_id' => $post_id,
                ),
                $_post
            );
            $return = ob_get_clean();

            return $return;
        }
    }

    /**
     * Routes to the WpProQuiz_Controller_Quiz controller to output the add or edit page for quizes if not autosaving, post id is set,
     *   and the current user has permissions to add or edit quizes.  If there is an available template to load, WordPress redirects to
     *   the proper URL.
     *
     * @since 2.1.0
     *
     * @param int $post_id Post ID
     */
    public static function edit_process($post_id)
    {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (empty($post_id) || empty($_POST['post_type'])) {
            return '';
        }

        // Check permissions
        if ('page' == $_POST['post_type']) {
            if (!current_user_can('edit_page', $post_id)) {
                return;
            }
        } else {
            if (!current_user_can('edit_post', $post_id)) {
                return;
            }
        }

        $post = get_post($post_id);

        /** This filter is documented in includes/admin/classes-posts-edits/class-learndash-admin-quiz-edit.php */
        if ('sfwd-quiz' != $post->post_type || empty($_POST['form']) || !empty($_POST['disable_advance_quiz_save']) || apply_filters('learndash_disable_advance_quiz', false, $post)) {
            return;
        }

        $quizId = intval(learndash_get_setting($post_id, 'quiz_pro', true));
        $pro_quiz = new WpProQuiz_Controller_Quiz();
        //ob_start();
        //$pro_quiz->route( array( 'action' => 'addEdit', 'quizId' => $quizId, 'post_id' => $post_id) );
        //ob_get_clean();
        $pro_quiz->route(
            array(
                'action' => 'addUpdateQuiz',
                'quizId' => $quizId,
                'post_id' => $post_id,
            )
        );

        if (!empty($_POST['templateLoad']) && !empty($_POST['templateLoadId'])) {
            $url = admin_url('post.php?post=' . $post_id . '&action=edit') . '&templateLoad=' . rawurlencode($_POST['templateLoad']) . '&templateLoadId=' . $_POST['templateLoadId'];
            learndash_safe_redirect($url);
        }
    }

    /**
     * Returns a MD5 checksum on a concatenated string comprised of user id, question id, and pos
     *
     * @since 2.1.0
     *
     * @param int $question_id Question ID
     * @param int $pos         Postiion
     *
     * @return string   MD5 Checksum
     */
    public static function datapos($question_id, $pos)
    {
        $pos = intval($pos);

        return md5(get_current_user_id() . $question_id . $pos);
    }

    /**
     * Returns an array of MD5 Checksums on a concatenated string comprised of user id, question id, and i, where the array size is count and i is incremented from 0 for each array element
     *
     * @since 2.1.0
     *
     * @param  int      $question_id Question ID
     * @param  int      $count       Count
     *
     * @return array    Array of MD5 checksum strings
     */
    public static function datapos_array($question_id, $count)
    {
        $datapos_array = array();
        $user_id = get_current_user_id();

        for ($i = 0; $i < $count; $i++) {
            $datapos_array[$i] = md5($user_id . $question_id . $i);
        }

        return $datapos_array;
    }

    /**
     * Show Modal Window
     *
     * @since 2.3.0
     */
    public static function showModalWindow()
    {
        static $show_only_once = false;

        /**
         * Added for LEARNDASH-2754 to prevent loading the inline CSS when inside
         * the Gutenberg editor publish/update. Need a better way to handle this.
         */
        if (defined('REST_REQUEST') && REST_REQUEST) {
            return false;
        }

        if (!$show_only_once) {
            $show_only_once = true;
            ?>
            <style>
            .wpProQuiz_blueBox {
                padding: 20px;
                background-color: rgb(223, 238, 255);
                border: 1px dotted;
                margin-top: 10px;
            }
            .categoryTr th {
                background-color: #F1F1F1;
            }
            .wpProQuiz_modal_backdrop {
                background: #000;
                opacity: 0.7;
                top: 0;
                bottom: 0;
                right: 0;
                left: 0;
                position: fixed;
                z-index: 159900;
            }
            .wpProQuiz_modal_window {
                position: fixed;
                background: #FFF;
                top: 40px;
                bottom: 40px;
                left: 40px;
                right: 40px;
                z-index: 160000;
            }
            .wpProQuiz_actions {
                display: none;
                padding: 2px 0 0;
            }

            .mobile .wpProQuiz_actions {
                display: block;
            }

            tr:hover .wpProQuiz_actions {
                display: block;
            }
            </style>
            <div id="wpProQuiz_user_overlay" style="display: none;">
                <div class="wpProQuiz_modal_window" style="padding: 20px; overflow: scroll;">
                    <input type="button" value="<?php esc_html_e('Close', 'learndash-advanced-quizzes');?>" class="button-primary" style=" position: fixed; top: 48px; right: 59px; z-index: 160001;" id="wpProQuiz_overlay_close">

                    <div id="wpProQuiz_user_content" style="margin-top: 20px;"></div>

                    <div id="wpProQuiz_loadUserData" class="wpProQuiz_blueBox" style="background-color: #F8F5A8; display: none; margin: 50px;">
                        <img alt="load" src="<?php echo admin_url('/images/wpspin_light.gif'); ?>" />
                        <?php esc_html_e('Loading', 'learndash-advanced-quizzes');?>
                    </div>
                </div>
                <div class="wpProQuiz_modal_backdrop"></div>
            </div>
            <?php
        }
    }

    /**
     * Quiz Content
     *
     * @since 2.3.0
     *
     * @param string $quiz_content Quiz Content.
     * @param object $quiz_post    WP_Post Quiz object.
     */
    public function learndash_quiz_content($quiz_content, WP_Post $quiz_post)
    {
        return $quiz_content;

        // First we get the wp_pro_quiz_id from the post meta for this
        $wp_pro_quiz_id = get_post_meta($quiz_post->ID, 'quiz_pro_id', true);
        //error_log('wp_pro_quiz_id['. $wp_pro_quiz_id .']');

        $user_id = get_current_user_id();

        if ((!empty($wp_pro_quiz_id)) && (!empty($user_id))) {

            global $wpdb;
            $sql_str = $wpdb->prepare('SELECT statistic_ref_id FROM ' . LDLMS_DB::get_table_name('quiz_statistic_ref') . ' WHERE quiz_id=%d AND user_id=%d ORDER BY create_time DESC', $wp_pro_quiz_id, $user_id);
            $quiz_post_id_statistic_ref_id = $wpdb->get_var($sql_str);
            if (!empty($quiz_post_id_statistic_ref_id)) {
                $sql_str = $wpdb->prepare(
                    'SELECT * FROM ' . LDLMS_DB::get_table_name('quiz_statistic') . ' WHERE statistic_ref_id=%d',
                    $quiz_post_id_statistic_ref_id
                );
                //error_log('sql_str['. $sql_str .']');
                $quiz_post_id_statistics = $wpdb->get_results($sql_str);
                if (!empty($quiz_post_id_statistics)) {
                    $quiz_statistics_data = array();
                    $quiz_statistics_data['data'] = $quiz_post_id_statistics;
                    $quiz_statistics_data['button'] = '<input type="button" name="viewStatistics" value="' . esc_html_x('View Previous Answers', 'Previous Quiz Button Label', 'learndash-advanced-quizzes') . '" class="wpProQuiz_button">';
                    $quiz_content .= '<div id="learndash-quiz-statistics" data="' . htmlspecialchars(json_encode($quiz_statistics_data)) . '">';
                }
            }
        }

        return $quiz_content;
    }
}

}

new LD_Quiz_Pro_Extension();