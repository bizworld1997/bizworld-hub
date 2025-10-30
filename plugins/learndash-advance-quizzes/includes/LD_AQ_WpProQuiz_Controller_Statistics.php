<?php

/**

 * Overriding LearnDash WpProQuiz_Controller_Statistics class

 */



class LD_AQ_WpProQuiz_Controller_Statistics {

	public static function ajaxLoadStatisticUser($data, $func) {

		set_time_limit(0);

		// The userId is not passed into this data payload. so for now we set to zero. We will load it via the $statisticRefMapper shortly after

		$userId = 0; // intval($data['userId']);



		if ( ( isset( $data['statistic_nonce'] ) ) && ( !empty( $data['statistic_nonce'] ) ) ) {

			if ( ( isset( $data['userId'] ) ) && ( !empty( $data['userId'] ) ) )

				$userId = intval( $data['userId'] );



			if ( !wp_verify_nonce( $data['statistic_nonce'], 'statistic_nonce_'. $data['refId'] .'_'. get_current_user_id() .'_'. $userId ) ) {

				return json_encode(array());

			}



		} else if ( !current_user_can( 'wpProQuiz_show_statistics' ) ) {

			return json_encode(array());

		}



		$quizId = $data['quizId'];



		$refId = $data['refId'];

		$avg = (bool)$data['avg'];

		$refIdUserId = $avg ? $userId : $refId;



		$statisticRefMapper = new WpProQuiz_Model_StatisticRefMapper();

		$statisticModel = $statisticRefMapper->fetchByRefId($refIdUserId, $quizId);

		if ( $statisticModel instanceof WpProQuiz_Model_StatisticRefModel ) {

			$userId = $statisticModel->getUserId();

		}



		$statisticUserMapper = new WpProQuiz_Model_StatisticUserMapper();

		$formMapper = new WpProQuiz_Model_FormMapper();



		$statisticUsers = $statisticUserMapper->fetchUserStatistic($refIdUserId, $quizId, $avg);

		// if( is_array($statisticUsers) && count($statisticUsers) == 0 ) {

		// 	echo "<br>".$refIdUserId.', '.$quizId.', '.$avg;

		// 	print_r($statisticUsers);

		// }

		$output = array();



		foreach($statisticUsers as $statistic) {

			if(!isset($output[$statistic->getCategoryId()])) {

				$output[$statistic->getCategoryId()] = array(

					'questions' => array(),

					'categoryId' => $statistic->getCategoryId(),

					'categoryName' => $statistic->getCategoryId() ? $statistic->getCategoryName() : esc_html__('No category', 'learndash-advanced-quizzes')

				);

			}



			$o = &$output[$statistic->getCategoryId()];

			

			$points = ld_aq_get_statistics_points($refId, $statistic->getQuestionId());



			$question_item = array(

				'correct' => $statistic->getCorrectCount(),

				'incorrect' => $statistic->getIncorrectCount(),

				'hintCount' => $statistic->getHintCount(),

				'time' => $statistic->getQuestionTime(),

				'points' => $points,

				'gPoints' => $statistic->getGPoints(),

				'statistcAnswerData' => $statistic->getStatisticAnswerData(),

				'questionName' => $statistic->getQuestionName(),

				'questionAnswerData' => $statistic->getQuestionAnswerData(),

				'answerType' => $statistic->getAnswerType(),

				'questionId' => $statistic->getQuestionId()

			);





			$questionId = $statistic->getQuestionId();

			if ( !empty( $questionId ) ) {

				$questionMapper = new WpProQuiz_Model_QuestionMapper();

				$question       = $questionMapper->fetchById( intval( $questionId ) );

				if ( ( !empty( $question ) ) && ( $question instanceof WpProQuiz_Model_Question ) ) {

					$question_item['questionCorrectMsg'] = $question->getCorrectMsg();

					$question_item['questionIncorrectMsg'] = $question->getIncorrectMsg();

				}

			}



			// For the sort_answer items. This worked correctly with LD 2.0.6.8. But in 2.1.x there was a change where

			// the stored value for 'statistcAnswerData' was not simply keys to match 'questionAnswerData' but md5 value.

			// This causes a mis-match when viewing statistics data. To complicate things we will have a mix of LD 2.0.6.8

			// quiz values and 2.1.x quiz values.

			if (($question_item['answerType'] == 'sort_answer') || ($question_item['answerType'] == 'matrix_sort_answer')) {



				if ((isset($question_item['questionAnswerData'])) && (!empty($question_item['questionAnswerData']))

				    && (isset($question_item['statistcAnswerData'])) && (!empty($question_item['statistcAnswerData']))) {



					// So first we check the value of the first item from 'statistcAnswerData'. If the value

					// is a simple int then we can move on. If not, then we have some work to do.

					$statistcAnswerData_item = $question_item['statistcAnswerData'][0];

					if (($statistcAnswerData_item == -1 )

					    || (strcmp($statistcAnswerData_item, intval($statistcAnswerData_item)) !== 0)) {



						$questionId = $statistic->getQuestionId();



						// Next we loop over the 'questionAnswerData' items.

						foreach($question_item['questionAnswerData'] as $q_k => $q_v) {



							// Take the item key and encode it.

							//$datapos = LD_QuizPro::datapos($questionId, intval($q_k));

							// We can't call LD_QuizPro::datapos because is uses current_user which will NOT match the statistic user.

							$datapos = md5( intval($userId) . $questionId . intval($q_k) );



							// If we find that encoded value in the 'statistcAnswerData' we update the value.

							$s_pos = array_search($datapos, $question_item['statistcAnswerData'], true);



							if ($s_pos !== false) {

								$question_item['statistcAnswerData'][$s_pos] = intval($q_k);

							}

						}

					}

				}

			}



			$question_item['result'] = '';

			// For essay type questions if the related post (graded_id) is still in the 'not_graded post_status we clear out the incorrect value.

			// The reason for this is within the statistics logic either the correct or incorrect field is set. In the case of not graded essays

			// the result is the incorrect field will be set to 1. See LEARNDASH-212

			if ( $question_item['answerType'] == 'essay' ) {

				if ( ( isset( $question_item['statistcAnswerData']['graded_id'] ) ) && ( !empty( $question_item['statistcAnswerData']['graded_id'] ) ) ) {

					$graded_post = get_post( $question_item['statistcAnswerData']['graded_id'] );

					if ( ( $graded_post ) && ( is_a( $graded_post, 'WP_Post') ) ) {

						$graded_data = learndash_get_submitted_essay_data( $data['quizId'], $question_item['questionId'], $graded_post );

						if ( isset( $graded_data['status'] ) ) {

							if ( 'graded' === $graded_data['status'] ) {

								if ( isset( $graded_data['points_awarded'] ) ) {

									$question_item['correct'] = absint( $graded_data['points_awarded'] );

									$question_item['points'] = absint( $graded_data['points_awarded'] );

									$question_item['incorrect'] = absint( $question_item['gPoints'] ) - $question_item['correct'];

									$question_item['result'] = esc_html__( 'Graded', 'learndash-advanced-quizzes' );

								}

							} else {

								$question_item['result'] = esc_html__( 'Ungraded', 'learndash-advanced-quizzes' );

							}

						}

					}

				}

			}



			/**

			 * Allow filter of the new 'Result' column output. This is pretty free-form and was not used prior to v2.4

			 * @since v2.4

			 */

			$question_item['result'] = apply_filters( 'learndash-quiz-statistics-result', $question_item['result'], $question_item );



			$o['questions'][] = $question_item;

		}

		

		$view = new LD_AQ_WpProQuiz_View_StatisticsAjax();



		$view->avg = $avg;

		$view->statisticModel = $statisticRefMapper->fetchByRefId($refIdUserId, $quizId, $avg);



		$view->userName = esc_html__('Anonymous', 'learndash-advanced-quizzes');



		if($view->statisticModel->getUserId()) {

			$userInfo = get_userdata($view->statisticModel->getUserId());



			if($userInfo !== false)

				$view->userName = $userInfo->user_login.' ('.$userInfo->display_name.')';

			else

				$view->userName = esc_html__('Deleted user', 'learndash-advanced-quizzes');

		}



		if(!$avg) {

			$view->forms = $formMapper->fetch($quizId);

		}



		$view->userStatistic = $output;



		$html = $view->getUserTable();

		$log_message = sprintf( 

			__( 'User with ID %1$d has viewes statistics for user with id %2$s for quiz %3$s.', '' ),

			get_current_user_id(),

			$view->statisticModel->getUserId(),

			get_the_title( $quiz_id ) 

		);

		

		Custom_Interface_For_Advance_Quizzes_WP_Logging::add( 

			$title 		= __( 'Statistics view', '' ), 

			$message 	= $log_message, 

			$parent 	= absint( $post_id ), 

			$type 		= 'event' 

		);

		if ( doing_action( 'wp_ajax_quiz_topic_report' ) ) {
			echo $html;die();
		} else {	
			return json_encode(array(
					'html' => $html
			));
		}

		// return json_encode(array(

		// 	'html' => $html

		// ));

	}



	public static function ajaxLoadHistory($data, $func) {



		if(!current_user_can('wpProQuiz_show_statistics')) {

			return json_encode(array());

		}



		$statisticRefMapper = new WpProQuiz_Model_StatisticRefMapper();

		$quizMapper = new WpProQuiz_Model_QuizMapper();



		$quizId     = absint( $data['quizId'] );

		$quiz       = absint( $data['quiz'] );

		$page       = (isset($data['page']) && $data['page'] > 0) ? $data['page'] : 1;

		$limit      = $data['pageLimit'];

		$start      = $limit * ($page - 1);



		$startTime = (int)$data['dateFrom'];

		$endTime = (int)$data['dateTo'] ? $data['dateTo'] + 86400 : 0;



		$statisticModel = $statisticRefMapper->fetchHistoryWithArgs(

			array(

				'quizId'    => $quizId,

				'quiz'      => $quiz,

				'start'     => $start,

				'limit'     => $limit,

				'users'     => $data['users'],

				'startTime' => $startTime,

				'endTime'   => $endTime

			)

		);



		foreach($statisticModel as $model) {

			/*@var $model WpProQuiz_Model_StatisticHistory */



			if(!$model->getUserId())

				$model->setUserName(__('Anonymous', 'learndash-advanced-quizzes'));

			else if($model->getUserName() == '')

				$model->setUserName(__('Deleted user', 'learndash-advanced-quizzes'));



			$sum = $model->getCorrectCount() + $model->getIncorrectCount();

			$points = ld_aq_get_points_by_statistic_ref_id($model->getStatisticRefId());



			$result = round(100 * $points / $model->getGPoints(), 2).'%';



			$model->setResult($result);



			$date_format = LearnDash_Settings_Section::get_section_setting( 'LearnDash_Settings_Quizzes_Management_Display', 'statistics_time_format' );

			$date_format = trim( $date_format );

			if ( empty( $date_format ) ) {

				$date_format = 'Y/m/d g:i A';

			}

			$model->setFormatTime(

				WpProQuiz_Helper_Until::convertTime(

					$model->getCreateTime(),

					$date_format

				)

			);



			$model->setFormatCorrect($model->getCorrectCount().' ('.round(100 * $model->getCorrectCount() / $sum, 2).'%)');

			$model->setFormatIncorrect($model->getIncorrectCount().' ('.round(100 * $model->getIncorrectCount() / $sum, 2).'%)');

		}



		$view = new LD_AQ_WpProQuiz_View_StatisticsAjax();

		$view->historyModel = $statisticModel;



		$html = $view->getHistoryTable();

		$navi = null;



		if(isset($data['generateNav']) && $data['generateNav']) {

			$count = $statisticRefMapper->countHistory($quizId, $data['users'], $startTime, $endTime);

			$navi = ceil(($count > 0 ? $count : 1) / $limit);

		}



		return json_encode(array(

			'html' => $html,

			'navi' => $navi

		));

	}



	public static function ajaxLoadStatsticOverviewNew($data, $func) {

		if( ! current_user_can( 'wpProQuiz_show_statistics' ) ) {

			return json_encode( array() );

		}



		$statisticRefMapper = new WpProQuiz_Model_StatisticRefMapper();

		$quizMapper    = new WpProQuiz_Model_QuizMapper();



		$data['page']      = (isset( $data['page']) && $data['page'] > 0) ? $data['page'] : 1;

		$data['pageLimit'] = (isset( $data['pageLimit']) && $data['pageLimit'] > 0) ? $data['pageLimit'] : 50;

		$data['start']     = absint( $data['pageLimit'] ) * ( $data['page'] - 1);



		$statisticModel = $statisticRefMapper->fetchStatisticOverviewWithArgs( $data );



		$view = new LD_AQ_WpProQuiz_View_StatisticsAjax();

		$view->statisticModel = $statisticModel;



		$navi = null;



		if ( isset( $data['generateNav'] ) && $data['generateNav'] ) {

			$count = $statisticRefMapper->countOverviewNew( $data['quizId'], $data['onlyCompleted'] );

			$navi  = ceil( ( $count > 0 ? $count : 1 ) / $data['pageLimit'] );

		}



		return json_encode(

			array(

				'navi' => $navi,

				'html' => $view->getOverviewTable()

			)

		);

	}



}