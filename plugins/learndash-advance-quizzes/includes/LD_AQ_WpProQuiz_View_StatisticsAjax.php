<?php

if ( ! defined( 'ABSPATH' ) ) {

	exit;

}

// phpcs:disable WordPress.NamingConventions.ValidVariableName,WordPress.NamingConventions.ValidFunctionName,WordPress.NamingConventions.ValidHookName,PSR2.Classes.PropertyDeclaration.Underscore

class LD_AQ_WpProQuiz_View_StatisticsAjax extends WpProQuiz_View_View {



	public function getHistoryTable() {

		ob_start();



		$this->showHistoryTable();



		$content = ob_get_contents();



		ob_end_clean();



		/**

		 * Filters the quiz statistics history table HTML output.

		 *

		 * @since 2.4.2

		 *

		 * @param string $history_content The History table HTML output.

		 */

		return apply_filters( 'ld_getHistoryTable', $content, array( $this ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

	}



	public function showHistoryTable() {

		?>



		<table class="wp-list-table widefat">

			<thead>

				<tr>

					<th scope="col"><?php esc_html_e('Username', 'learndash-advanced-quizzes'); ?></th>

					<th scope="col" style="width: 200px;"><?php esc_html_e('Date', 'learndash-advanced-quizzes'); ?></th>

					<th scope="col" style="width: 100px;"><?php esc_html_e('Correct', 'learndash-advanced-quizzes'); ?></th>

					<th scope="col" style="width: 100px;"><?php esc_html_e('Incorrect', 'learndash-advanced-quizzes'); ?></th>

					<th scope="col" style="width: 100px;"><?php esc_html_e('Points', 'learndash-advanced-quizzes'); ?></th>

					<th scope="col" style="width: 60px;"><?php esc_html_e('Results', 'learndash-advanced-quizzes'); ?></th>

				</tr>

			</thead>

			<tbody id="wpProQuiz_statistics_form_data">

				<?php if(!count($this->historyModel)) { ?>

				<tr>

					<td colspan="6" style="text-align: center; font-weight: bold; padding: 10px;"><?php esc_html_e('No data available', 'learndash-advanced-quizzes'); ?></td>

				</tr>

				<?php } else { ?>

				<?php foreach($this->historyModel as $model) { /* @var $model WpProQuiz_Model_StatisticHistory */

							$points = ld_aq_get_points_by_statistic_ref_id($model->getStatisticRefId(),$model->getQuizId(),$model->getUserId());

						?>

				<tr>

					<th>

						<a href="#" class="user_statistic" data-ref_id="<?php echo $model->getStatisticRefId(); ?>"><?php echo esc_html( $model->getUserName() ); ?></a>



						<div class="row-actions">

							<span>

								<a style="color: red;" class="wpProQuiz_delete" href="#"><?php esc_html_e('Delete', 'learndash-advanced-quizzes'); ?></a>

							</span>

						</div>



					</th>

					<th><?php echo esc_html( $model->getFormatTime() ); ?></th>

					<th style="color: green;"><?php echo esc_html( $model->getFormatCorrect() ); ?></th>

					<th style="color: red;"><?php echo esc_html( $model->getFormatIncorrect() ); ?></th>

					<th><?php echo $points; ?></th>

					<th style="font-weight: bold;"><?php echo esc_html( $model->getResult() ); ?>%</th>

				</tr>

				<?php

							}

						}

						?>

			</tbody>

		</table>



		<?php

	}



	public function getUserTable() {

		

		ob_start();



		$this->showUserTable();



		$content = ob_get_contents();



		ob_end_clean();



		return $content;

	}



	public function showUserTable() {

		set_time_limit(0);

		global $wpdb;

		

		$filepath = SFWD_LMS::get_template( 'learndash_quiz_statistics.css', null, null, true );

		if ( file_exists( $filepath ) ) {

			?>

			<style type="text/css"><?php include $filepath; ?></style>

			<?php

		}



		if ( ( isset( $_POST['data']['quizId'] ) ) && ( ! empty( $_POST['data']['quizId'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing

			$quizMapper = new WpProQuiz_Model_QuizMapper();

			$quiz       = $quizMapper->fetch( intval( $_POST['data']['quizId'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		} else {

			return;

		}

		?>

		<h2>

		<?php

			// translators: placeholder: user name.

			printf( esc_html_x( 'User statistics: %s', 'placeholder: user name', 'learndash-advanced-quizzes' ), esc_html( $this->userName ) );

		?>

		</h2>

		<?php if ( $this->avg ) { ?>

		<h2>

			<?php

			echo date_i18n( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

				LearnDash_Settings_Section::get_section_setting( 'LearnDash_Settings_Quizzes_Management_Display', 'statistics_time_format' ),

				$this->statisticModel->getMinCreateTime()

			);

			?>

			-

			<?php

			echo date_i18n( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

				LearnDash_Settings_Section::get_section_setting( 'LearnDash_Settings_Quizzes_Management_Display', 'statistics_time_format' ),

				$this->statisticModel->getMaxCreateTime()

			);

			?>

		</h2>

		<?php } else { ?>

		<h2>

			<?php

			echo WpProQuiz_Helper_Until::convertTime( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

				$this->statisticModel->getCreateTime(),

				LearnDash_Settings_Section::get_section_setting( 'LearnDash_Settings_Quizzes_Management_Display', 'statistics_time_format' )

			);

			?>

		</h2>

		<?php } 

		

		?>



		<?php $this->formTable(); ?>



		<table class="wp-list-table widefat" style="margin-top: 20px;">

			<thead>

			<tr>

				<th scope="col" style="width: 50px;"></th>

				<th scope="col"><?php esc_html_e('Question', 'learndash-advanced-quizzes'); ?></th>

				<th scope="col" style="width: 100px;"><?php esc_html_e('Points', 'learndash-advanced-quizzes'); ?></th>

				<th scope="col" style="width: 100px;"><?php esc_html_e('Correct', 'learndash-advanced-quizzes'); ?></th>

				<th scope="col" style="width: 100px;"><?php esc_html_e('Incorrect', 'learndash-advanced-quizzes'); ?></th>

				<th scope="col" style="width: 100px;"><?php esc_html_e('Hints used', 'learndash-advanced-quizzes'); ?></th>

				<th scope="col" style="width: 100px;"><?php esc_html_e('Time', 'learndash-advanced-quizzes'); ?> <span style="font-size: x-small;">(hh:mm:ss)</span></th>

				<th scope="col" style="width: 100px;"><?php esc_html_e('Points scored', 'learndash-advanced-quizzes'); ?></th>

				<th scope="col" style="width: 95px;"><?php esc_html_e('Results', 'learndash-advanced-quizzes'); ?></th>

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

				$user_stats = $this->userStatistic;

				// if( is_array($user_stats) && count($user_stats) == 0 ) {

				// 	echo '<pre>';

				// 	print_r($user_stats);

				// 	echo '</pre>';

				// }

				

				if( is_array($user_stats) && count($user_stats) > 0 ) {

					foreach ( $user_stats as $cat ) {



						$cCorrect   = 0;

						$cIncorrect = 0;

						$cHintCount = 0;

						$cPoints    = 0;

						$cGPoints   = 0;

						$cTime      = 0;

					?>



					<tr class="categoryTr">

						<th colspan="9">

							<span><?php esc_html_e( 'Category', 'learndash-advanced-quizzes' ); ?>:</span>

							<span style="font-weight: bold;"><?php echo esc_html( $cat['categoryName'] ); ?></span>

						</th>

					</tr>

					<?php

					$index = 1;

					$req_data = $_REQUEST['data'];

					

					$userId = 0;

					if( isset( $req_data['userId'] ) ) {

						$userId = sanitize_text_field( $req_data['userId'] );

					}



					$quizId = 0;

					if( isset( $req_data['quizId'] ) ) {

						$quizId = sanitize_text_field( $req_data['quizId'] );

					}



					$refId = 0;

					if( isset( $req_data['refId'] ) ) {

						$refId = sanitize_text_field( $req_data['refId'] );

					}

					

					foreach ( $cat['questions'] as $q ) {

						

						$questionId = $q['questionId'];

						$question_post_id = learndash_get_question_post_by_pro_id( $questionId );

						$question_type = get_post_meta( $question_post_id , 'question_type', true );



						$posi_points = $q['gPoints']; 

						$is_positive_marking_allowed = get_option("ld_retake_positive_marking", true);

						if (trim($is_positive_marking_allowed) == 'yes' ) {

							if (floatval($posi_points) == 1) {

								$quiz_post_id = learndash_get_quiz_id_by_pro_quiz_id($quizId);

								$posi_points = floatval(get_post_meta($quiz_post_id, '_ld_retake_global_positive_points', true));

							}

						}

						

						$quizzes_post_id = $quiz->getPostId();

						if( empty( $question_type ) ) {

							$question_type = $q['answerType'];

						}

						

						$q['questionShowMsgs'] = ! $quiz->isHideAnswerMessageBox();

						if( empty( $q['statistcAnswerData'] ) ) {

							$sql_str = $wpdb->prepare(

								"select answer_data from " . LDLMS_DB::get_table_name( 'quiz_statistic' ) . " WHERE statistic_ref_id=%d and question_id=%d",

								$refId, $questionId

							);



							$q['statistcAnswerData'] = $wpdb->get_var( $sql_str );

							if( !empty( $q['statistcAnswerData'] ) ) {

								$q['statistcAnswerData'] = maybe_unserialize($q['statistcAnswerData']);

							}

						}

						

						$q = apply_filters( 'learndash_question_statistics_data', $q, $quiz, $_POST );  // phpcs:ignore WordPress.Security.NonceVerification.Missing

						if ( ( empty( $q ) ) || ( ! is_array( $q ) ) ) {

							continue;

						}												

						if( $question_type == 'kwf_blockly' || $question_type == 'kwf_h5p' ){						

							$q['correct'] = $q["statistcAnswerData"][0]["correct_count"];

							$q['incorrect'] = $q["statistcAnswerData"][0]["incorrect_count"];

							//$posi_points = (($q['correct'] / $q['correct']) + $q['incorrect']) * $q['points'];

						}



						$sum = $q['correct'] + $q['incorrect'];



						$cPoints    += $q['points'];

						$cGPoints   += $posi_points;//$q['gPoints'];

						$cCorrect   += $q['correct'];

						$cIncorrect += $q['incorrect'];

						$cHintCount += $q['hintCount'];

						$cTime      += $q['time'];

						?>

						<tr>

							<th><?php echo esc_html( $index++ ); ?></th>

							<th>

								<?php

								if ( (! $this->avg && null !== $q['statistcAnswerData']) || in_array($question_type, ['laq_calculated_formula', 'laq_audio_questions', 'laq_jumble_dnd_sentence', 'laq_swipe_questions']) ) {

									/**

									 * Changed above logic which removes all shortcodes and HTML tags. This is better served as a filter.

									 * @since 2.4

									*/

									

									/**

									 * Filters quiz statistics question name.

									 *

									 * @param string $question_name  The question name content.

									 * @param array  $question_data  An array of question statistics data.

									 * @param array  $http_post_data An array of global http post data.

									 */

									$q['questionName'] = apply_filters( 'learndash_quiz_statistics_questionName', $q['questionName'], $q, $_POST );  // phpcs:ignore WordPress.Security.NonceVerification.Missing

									if ( ! empty( $q['questionName'] ) ) {

										$q['questionName'] = do_shortcode( $q['questionName'] );

									}

									if ( ! empty( $q['questionName'] ) && ! in_array($question_type, ['kwf_blockly', 'kwf_h5p'])) {

										echo wpautop( $q['questionName'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

									}

									if( $question_type == 'kwf_blockly' || $question_type == 'kwf_h5p' ){						

										$question_post_id = learndash_get_question_post_by_pro_id( $questionId );

										echo get_the_title($question_post_id);

									}

									?>

									<a href="#" class="statistic_data"><?php esc_html_e( '(view)', 'learndash-advanced-quizzes' ); ?></a>

									<?php



								} else {

									/** This filter is documented in includes/lib/wp-pro-quiz/lib/view/WpProQuiz_View_StatisticsAjax.php */

									$q['questionName'] = apply_filters( 'learndash_quiz_statistics_questionName', $q['questionName'], $q, $_POST );  // phpcs:ignore WordPress.Security.NonceVerification.Missing

									if ( ! empty( $q['questionName'] ) ) {

										$q['questionName'] = do_shortcode( $q['questionName'] );

									}

									if ( ! empty( $q['questionName'] ) ) {

										echo wpautop( $q['questionName'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

									}

								}

								?>

							</th>

							<th>

								<?php

									echo esc_html($posi_points); 

								?>

							</th>

							<th style="color: green;">

								<?php

								echo $q['correct']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

								if ( $sum ) {

									echo ' (' . round( 100 * $q['correct'] / $sum, 2 ) . '%)'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

								} else {

									echo ' (' . round( $sum, 2 ) . '%)'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

								}

								?>

									</th>

							<th style="color: red;">

								<?php

								echo $q['incorrect']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

								if ( $sum ) {

									echo ' (' . round( 100 * $q['incorrect'] / $sum, 2 ) . '%)'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

								} else {

									echo ' (' . round( $sum, 2 ) . '%)'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

								}

								?>

							</th>

							<th><?php echo $q['hintCount']; ?></th> <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

							<th><?php echo WpProQuiz_Helper_Until::convertToTimeString( $q['time'] ); ?></th> <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

							<th><?php
								if ('essay' == $q['answerType'] && isset($q['statistcAnswerData']['graded_id']) && null !== $q['statistcAnswerData']['graded_id'] )
								{
									$current_user = wp_get_current_user();
									$current_user_role = $current_user->roles[0];
									if($current_user_role != "kwf-student"){
										echo '<div class="manually-essay-approve-div-'.$q['statistcAnswerData']['graded_id'].'" style="display: none;"><input type="number" class="small-text learndash-award-points" id="manually_essay_points_'.$q['statistcAnswerData']['graded_id'].'" name="manually_essay_points_'.$q['statistcAnswerData']['graded_id'].'" max="'.$q['gPoints'].'" min="0" step="1"  value="'.$q['points'].'" style="width:60px;"/>
											<button class="manually_essay_approve" data-essay="'.$q['statistcAnswerData']['graded_id'].'" class="small manually_essay_approve_single">approve</button></div><div class="manually-essay-approve-pen-div">'.$q['points'].' <i class="bb-icon-l bb-icon-pen" data-value="'.$q['statistcAnswerData']['graded_id'].'"></i></div>';
									}else{
										echo $q['points']; 
									}
								}else{
									echo $q['points'];  // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								}
								?></th> 

							<th>

								<?php

								if ( ( isset( $q['result'] ) ) && ( ! empty( $q['result'] ) ) ) {

									echo $q['result']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

								}

								?>

							</th>

						</tr>

						<?php if ( (! $this->avg && null !== $q['statistcAnswerData']) || in_array($question_type, ['laq_calculated_formula', 'laq_audio_questions', 'laq_jumble_dnd_sentence', 'laq_swipe_questions']) ) { ?>

							<tr style="display: none;">

								<th colspan="9">

									<?php

									$this->showUserAnswer( $q['questionAnswerData'], $q['statistcAnswerData'], $q['answerType'], $q['questionId'], $quiz );



									/**

									 * Filters whether to show quiz statistics feedback messages.

									 *

									 * @param boolean $show_messages  Whether to show feedback messages.

									 * @param array   $question_data  An array of question statistics data.

									 * @param array   $http_post_data An array of global http post data.

									 */

									$show_messages = apply_filters( 'learndash_quiz_statistics_show_feedback_messages', $q['questionShowMsgs'], $q, $quiz, $_POST );  // phpcs:ignore WordPress.Security.NonceVerification.Missing

									if ( $show_messages ) {

										$answerText = '';

										if ( true == $q['correct'] ) {

											if ( ! isset( $q['questionCorrectMsg'] ) ) {

												$q['questionCorrectMsg'] = '';

											}



											/**

											 * Filters quiz statistics question correct message.

											 *

											 * @param string $correct_message Question correct message.

											 * @param array  $question_data   An array of question statistics data.

											 * @param array  $http_post       An array of global http post data.

											 */

											$q['questionCorrectMsg'] = apply_filters( 'learndash_quiz_statistics_questionCorrectMsg', $q['questionCorrectMsg'], $q, $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

											if ( ! empty( $q['questionCorrectMsg'] ) ) {

												$q['questionCorrectMsg'] = do_shortcode( $q['questionCorrectMsg'] );

											}

											if ( ! empty( $q['questionCorrectMsg'] ) ) {

												$answerText = wpautop( $q['questionCorrectMsg'] );

											}

										} elseif ( true == $q['incorrect'] ) {

											if ( ! isset( $q['questionIncorrectMsg'] ) ) {

												$q['questionIncorrectMsg'] = '';

											}



											/**

											 * Filters quiz statistics question incorrect message.

											 *

											 * @param string $incorrect_message Question incorrect message.

											 * @param array  $question_data   An array of question statistics data.

											 * @param array  $http_post       An array of global http post data.

											 */

											$q['questionIncorrectMsg'] = apply_filters( 'learndash_quiz_statistics_questionIncorrectMsg', $q['questionIncorrectMsg'], $q, $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

											if ( ! empty( $q['questionIncorrectMsg'] ) ) {

												$q['questionIncorrectMsg'] = do_shortcode( $q['questionIncorrectMsg'] );

											}

											if ( ! empty( $q['questionIncorrectMsg'] ) ) {

												$answerText = wpautop( $q['questionIncorrectMsg'] );

											}

										}



										if ( ! empty( $answerText ) ) {

											?>

											<div class="wpProQuiz_response" style=""><?php echo $answerText; ?></div> <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

											<?php

										}

									}

									?>

								</th>

							</tr>



							<?php

						}

					}



					$sum    = $cCorrect + $cIncorrect;

					if( $cGPoints > 0 )

						$result = round( ( 100 * $cPoints / $cGPoints ), 2 ) . '%';

					else 

						$result = '0%';

					?>

					<tr class="categoryTr" id="wpProQuiz_ctr_222">

						<th colspan="2">

							<span><?php esc_html_e( 'Sub-Total: ', 'learndash-advanced-quizzes' ); ?></span>

						</th>

						<th><?php echo esc_html( $cGPoints ); ?></th>

						<th style="color: green;"><?php echo $cCorrect . ' (' . round( 100 * $cCorrect / $sum, 2 ) . '%)'; ?></th> <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

						<th style="color: red;"><?php echo $cIncorrect . ' (' . round( 100 * $cIncorrect / $sum, 2 ) . '%)'; ?></th> <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

						<th><?php echo $cHintCount; ?></th> <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

						<th><?php echo WpProQuiz_Helper_Until::convertToTimeString( $cTime ); ?></th> <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

						<th><?php echo $cPoints; ?></th> <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

						<th style="font-weight: bold;"><?php echo $result; ?></th> <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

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

					$gTime      += $cTime;



					}

				}

				?>

			</tbody>

				<?php

					$sum    = $gCorrect + $gIncorrect;

					

					if( $cGPoints > 0 )

						$result = round( ( 100 * $gPoints / $gGPoints ), 2 ) . '%';

					else 

						$result = '0%';



					if($sum>0) {

						$gCorrectsum = round( 100 * $gCorrect / $sum, 2 );

						$gIncorrectsum = round( 100 * $gIncorrect / $sum, 2 );

					} else {

						$gCorrectsum = 0;

						$gIncorrectsum = 0;

					}

						

				?>

			<tfoot>

				<tr id="wpProQuiz_tr_0">

					<th></th>

					<th><?php esc_html_e( 'Total', 'learndash-advanced-quizzes' ); ?></th>

					<th><?php echo $gGPoints; ?></th> <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>



					<th style="color: green;"><?php echo $gCorrect . ' ('.$gCorrectsum.'%)'; ?></th> <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>



					<th style="color: red;"><?php echo $gIncorrect . ' ('.$gIncorrectsum.'%)'; ?></th> <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>



					<th><?php echo $gHintCount; ?></th> <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

					<th><?php echo WpProQuiz_Helper_Until::convertToTimeString( $gTime ); ?></th> <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

					<th><?php echo $gPoints; ?></th> <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

					<th style="font-weight: bold;"><?php echo $result; ?></th> <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

				</tr>

			</tfoot>

		</table>



		<div style="margin-top: 10px;">

			<div style="float: left;">

				<a class="button-secondary wpProQuiz_update" href="#"><?php esc_html_e('Refresh', 'learndash-advanced-quizzes'); ?></a>

			</div>

			<div style="float: right;">

				<?php if(current_user_can('wpProQuiz_reset_statistics')) { ?>

					<a class="button-secondary" href="#" id="wpProQuiz_resetUserStatistic"><?php esc_html_e('Reset statistics', 'learndash-advanced-quizzes'); ?></a>

				<?php } ?>

			</div>

			<div style="clear: both;"></div>

		</div>

		<?php

	}



	private function showUserAnswer($qAnswerData, $sAnswerData, $anserType, $questionId, $quiz ) {

		$matrix = array();

		$question_post_id = learndash_get_question_post_by_pro_id( $questionId );

		

		/**

		 * TODO: question post ID returned null if jumble question re-saved/update after associated quiz attempt

		 */

		if ( 'matrix_sort_answer' == $anserType ) {

			foreach ( $qAnswerData as $k => $v ) {

				$matrix[ $k ][] = $k;



				foreach ( $qAnswerData as $k2 => $v2 ) {

					if ( $k != $k2 ) {

						if ( $v->getAnswer() == $v2->getAnswer() ) {

							$matrix[ $k ][] = $k2;

						} elseif ( $v->getSortString() == $v2->getSortString() ) {

							$matrix[ $k ][] = $k2;

						}

					}

				}

			}

		}

		?>

		<ul class="wpProQuiz_questionList">

		    <?php if($anserType == 'laq_jumble_dnd_sentence') {

				

				$question_post_id = learndash_get_question_post_by_pro_id( $questionId );

				

			    $question = get_post_meta( $question_post_id, '_ld_advanced_dnd_jumbled_question', true );

			    $options  = get_post_meta( $question_post_id, '_ld_advanced_dnd_jumbled_options', true );



			    $target_strings = $replace_strings = [];

			    $options_with_sc = []; //options with short-codes

			    foreach ($options as $option) {

				    $options_with_sc[$option['code']] = $option['vals'];

                }

				

			    foreach ( $sAnswerData as $index => $answer ) {

				    $answer_all_values = [];

			        $correct = '';



				    if ( !$quiz->isDisabledAnswerMark() ) {

						 

						if( isset( $answer['correct'] ) && is_array( $answer['correct'] ) ) {

							$answer['correct'] = explode( '|', sanitize_text_field( $answer['correct'] ));

						} else {

							$answer['correct'] = [ $answer['correct'] ];

						}



				        $is_correct = in_array( sanitize_text_field( $answer['option'] ), $answer['correct']);



				        if ( $is_correct ) {

						    $correct = 'wpProQuiz_answerCorrect';

					    } else {

						    $correct = 'wpProQuiz_answerIncorrect';

					    }

						if( is_array( $options_with_sc[$answer['name']]  ) ) {

							foreach ($options_with_sc[$answer['name']] as $answer_value) {

								if(!$is_correct && $answer_value == sanitize_text_field( $answer['correct'] )) {

									$answer_all_values[] = "<span class=\"wpProQuiz_answerCorrect\">{$answer_value}</span>";

								} else {

									$answer_all_values[] = $answer_value;

								}

							}

						}

				    } else {

                        $answer_all_values = $options_with_sc[$answer['name']];

                    }



                    $all_options = implode(', ',$answer_all_values);

				    $target_strings[]  = "[{$answer['name']}]";

				    $replace_strings[] = "<span class=\"{$correct}\">{$answer['option']}</span> ({$all_options})";

			    }

				

			    echo LD_AQ_Helper::replace_strings($target_strings, $replace_strings, $question);

		    }

			?>

			<?php 

			

			if($anserType === 'laq_jumbled_sentence') {



				$question = get_post_meta( $question_post_id, '_ld_advanced_jumbled_question', true );

				$options  = get_post_meta( $question_post_id, '_ld_advanced_jumbled_options', true );

				// echo'<pre>';

				// print_r($question);

				// echo'</pre>';

				// echo'<pre>';

				// print_r($options);

				// echo'</pre>';

				$target_strings = $replace_strings = [];

				$options_with_sc = []; //options with short-codes

				foreach ($options as $option) {

					$options_with_sc[$option['code']] = $option['vals'];

				}

				// echo'<pre>';

				// print_r($sAnswerData);

				// echo'</pre>';

				foreach ( $sAnswerData as $index => $answer ) {

					$answer_all_values = [];

					$correct = '';



					if ( !$quiz->isDisabledAnswerMark() ) {

						

						$is_correct = sanitize_text_field( $answer['option'] ) === sanitize_text_field( $answer['correct'] );



						if ( $is_correct ) {

							$correct = 'wpProQuiz_answerCorrect';

						} else {

							$correct = 'wpProQuiz_answerIncorrect';

						}



						foreach ($options_with_sc[$answer['name']] as $answer_value) {

							if(!$is_correct && $answer_value == sanitize_text_field( $answer['correct'] )) {

								$answer_all_values[] = "<span class=\"wpProQuiz_answerCorrect\">{$answer_value}</span>";

							} else {

								$answer_all_values[] = $answer_value;

							}

						}



					} else {

						$answer_all_values = $options_with_sc[$answer['name']];

					}



					$all_options = implode(', ',$answer_all_values);

					$target_strings[]  = "[{$answer['name']}]";

					$replace_strings[] = "<span class=\"{$correct}\">{$answer['option']}</span> ({$all_options})";

				}



				echo LD_AQ_Helper::replace_strings($target_strings, $replace_strings, $question);

			}

			?>

			<?php if($anserType === 'laq_audio_questions') { 

					

					global $wpdb;

					$userId         = $this->statisticModel->getUserId();

					if( isset( $sAnswerData ) && is_array($sAnswerData) && array_key_exists('graded_id',$sAnswerData) && !empty($sAnswerData['graded_id']) ) {

						$graded_id 		= $sAnswerData['graded_id'];

						if( intval( $graded_id ) == 0 ) {

							$graded_id = 0;

						}

						$audio_file = get_post_meta( $graded_id, 'audio_file', true ); 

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

					} else if( isset( $sAnswerData ) && !empty($sAnswerData) && !is_array($sAnswerData)  ) {

						?>

							<audio controls>

								<source src="<?php echo esc_url( $sAnswerData );?>" type="audio/mpeg" />

								<p>

									<?php echo printf( '<a target="_blank" href="%1$s">%s</a>', esc_url( $sAnswerData ) );?>

								</p>

							</audio>

						<?php

					}else {

						printf(

							// translators: placeholder: question.

							esc_html_x( 'Upload was not provided for this %s', 'placeholder: question', 'learndash-advanced-quizzes' ),

							esc_html( learndash_get_custom_label_lower( 'question' ) )

						);

					}



					

				// $question = get_post_meta( $question_post_id, '_ld_advanced_jumbled_question', true );

				// $options  = get_post_meta( $question_post_id, '_ld_advanced_jumbled_options', true );



				// $target_strings = $replace_strings = [];

				// $options_with_sc = []; //options with short-codes

				// foreach ($options as $option) {

				// 	$options_with_sc[$option['code']] = $option['vals'];

				// }



				// foreach ( $sAnswerData as $index => $answer ) {

				// 	$answer_all_values = [];

				// 	$correct = '';



				// 	if ( !$quiz->isDisabledAnswerMark() ) {



				// 		$is_correct = sanitize_text_field( $answer['option'] ) === sanitize_text_field( $answer['correct'] );



				// 		if ( $is_correct ) {

				// 			$correct = 'wpProQuiz_answerCorrect';

				// 		} else {

				// 			$correct = 'wpProQuiz_answerIncorrect';

				// 		}



				// 		foreach ($options_with_sc[$answer['name']] as $answer_value) {

				// 			if(!$is_correct && $answer_value == sanitize_text_field( $answer['correct'] )) {

				// 				$answer_all_values[] = "<span class=\"wpProQuiz_answerCorrect\">{$answer_value}</span>";

				// 			} else {

				// 				$answer_all_values[] = $answer_value;

				// 			}

				// 		}



				// 	} else {

				// 		$answer_all_values = $options_with_sc[$answer['name']];

				// 	}



				// 	$all_options = implode(', ',$answer_all_values);

				// 	$target_strings[]  = "[{$answer['name']}]";

				// 	$replace_strings[] = "<span class=\"{$correct}\">{$answer['option']}</span> ({$all_options})";

				// }



				// echo LD_AQ_Helper::replace_strings($target_strings, $replace_strings, $question);

				}

				?>

            <?php if($anserType == 'laq_calculated_formula') {

				$quizId         = $this->statisticModel->getQuizId();

				$userId         = $this->statisticModel->getUserId();

				$question_post_id = learndash_get_question_post_by_pro_id( $questionId );

				$question_type = get_post_meta( $question_post_id , 'question_type', true );

				$user_responses = '';

				if( !empty($question_type) && in_array( $question_type, ['laq_swipe_questions', 'laq_audio_questions', 'laq_calculated_formula', 'laq_jumble_dnd_sentence'] ) )

				{



					global $wpdb;

					

					$sql_str   = $wpdb->prepare( 'SELECT statistic_ref_id FROM ' . LDLMS_DB::get_table_name( 'quiz_statistic_ref' ) . ' WHERE quiz_id=%d AND user_id=%d ORDER BY create_time DESC', $quizId, $userId );

					$quiz_post_id_statistic_ref_id = $wpdb->get_var( $sql_str );

					if ( ! empty( $quiz_post_id_statistic_ref_id ) ) {



						$sql_str = $wpdb->prepare(

							"select * from " . LDLMS_DB::get_table_name( 'quiz_statistic' ) . " WHERE statistic_ref_id=%d and question_id=%d",

							$quiz_post_id_statistic_ref_id, $questionId

						);



						$row = $wpdb->get_row($sql_str);

						if( $row ) {



							$calculated_questions = get_post_meta( $question_post_id, '_ld_advanced_calculated_formula_questions', true );

							$ld_advanced_variable_decimal_points_limit = absint(get_post_meta( $question_post_id, '_ld_advanced_variable_decimal_points_limit', true ));

							$question_variable_no_duplicate = get_post_meta( $question_post_id, '_ld_advanced_question_variable_no_duplicate', true );



							$user_responses = maybe_unserialize($row->answer_data);

							$user_responses = json_decode($user_responses, true);



							if( $user_responses && is_array($user_responses) ) {



								$user_data = $user_responses;

								if( $user_data ) {



									$already_added = [];

									if( isset( $calculated_questions ) && count( $calculated_questions ) > 0 ) { 

										$index = 0;

										foreach( $calculated_questions as $index=>$q ) {



											$cquest 		= $q['question'];

											$formula 		= $q['formula'];

											if( array_key_exists($index, $user_data)) {

												$variables_str = $user_data[$index];

												if( !empty( $variables_str ) ) {

													$variables = explode( ",", $variables_str['variables'] );

													foreach($variables as $vari){

														$variable = explode( '|', $vari );

														if( count( $variable ) == 2 ) {

															$cquest 	= str_replace( '['.trim($variable[0]).']', trim($variable[1]), $cquest );

															$formula 	= str_replace( '['.trim($variable[0]).']', trim($variable[1]), $formula );

														}

													}

												}

												if ( sanitize_text_field( $variables_str['selection'] ) === sanitize_text_field( $variables_str['correct'] ) ) {

													$correct = 'wpProQuiz_answerCorrect';

												} else {

													$correct = 'wpProQuiz_answerIncorrect';

												}

												

												echo '<table class="'.$correct.'">';

												echo "<tr><td>".__('Question', 'learndash-advanced-quizzes').":</td><td>{$cquest}</td></tr>";

												echo "<tr><td>".__('Correct Answer:', 'learndash-advanced-quizzes')."</td><td>{$variables_str['correct']}</td></tr>";

												echo "<tr><td>".__('Given Answer:', 'learndash-advanced-quizzes')."</td><td>{$variables_str['selection']}</td></tr>";

												echo "<tr><td>".__('Work:', 'learndash-advanced-quizzes')."</td><td>{$variables_str['work']}</td></tr>";

												echo '</table>';

											}

											

											$index++;

										}

									}

									

								}

							}

						}

					}

				}

		    }

			?>



			<?php if($anserType === 'laq_swipe_questions') {

					global $wp_embed;

					$data = $sAnswerData;

					$questions = get_post_meta( $question_post_id, '_ld_advanced_swipe_questions', true );

					$idx = 0;

					foreach ( $questions as $index => $answer ) {

						$correct = '';

						$selection = -1;

						if( isset( $data[$idx]) && isset( $data[$idx]['selection']  ) ) {

							$selection = $data[$idx]['selection'];

						}

						

						if ( $answer['correct'] == $selection ) {

							$correct = 'wpProQuiz_answerCorrect';

						} else {

							$correct = 'wpProQuiz_answerIncorrect';

						}

						$idx++;

						echo "<div class=\"{$correct}\">".do_shortcode($wp_embed->run_shortcode($answer['question']))."</div>";

					}

				}

				?>



			<?php if($anserType === 'kwf_blockly') {

				if ( $sAnswerData[0]["correct"] == 'success' ) {

					$correct = 'wpProQuiz_answerCorrect';

				} else {

					$correct = 'wpProQuiz_answerIncorrect';

				}



				// Replace 'n' with '<br>' to display each command on a new line

				$formattedAnswer = str_replace(';n', ';<br>', $sAnswerData[0]["answerResult"]);



				echo "<div class=\"{$correct}\">" . $formattedAnswer . "</div>";



			}

			?>

			<?php if($anserType === 'kwf_h5p') {

					

					/* $question_post_id = learndash_get_question_post_by_pro_id( $questionId );					

					$statisticRefId = $this->statisticModel->getStatisticRefId();

					$quizId         = $this->statisticModel->getQuizId();

					$userId         = $this->statisticModel->getUserId();



					echo '$StatisticRefId: ' . $statisticRefId . '<br>';

					echo '$question_post_id: ' . $question_post_id . '<br>';

					echo '$quizId: ' . $quizId . '<br>';

					echo '$userId: ' . $userId . '<br>'; */



					//TODO Screenshoot of the solution

				}

				?>



		<?php for($i = 0; $i < count($qAnswerData); $i++) {

				

				if( is_array( $qAnswerData[$i] ) ) {

					$answerText = $qAnswerData[$i]['option'];

				} else {

					$answerText = $qAnswerData[$i]->isHtml() ? $qAnswerData[$i]->getAnswer() : esc_html($qAnswerData[$i]->getAnswer());

				} 

				$answerText = do_shortcode( (!empty($answerText)?$answerText:'') );

				$correct    = '';

				?>

				<?php

				if ( 'single' === $anserType || 'multiple' === $anserType ) {

					if( isset( $sAnswerData ) && is_array( $sAnswerData ) && isset($sAnswerData['data']) ) {

						$sAnswerData = $sAnswerData['data'];

					}

					

					if ( ! $quiz->isDisabledAnswerMark() ) {

						if ( $qAnswerData[ $i ]->isCorrect() ) {

							$correct = 'wpProQuiz_answerCorrect';

						} elseif ( isset( $sAnswerData[ $i ] ) && $sAnswerData[ $i ] ) {

							$correct = 'wpProQuiz_answerIncorrect';

						}

					} else { 

						$correct = '';

					}

					?>

				<li class="<?php echo esc_attr( $correct ); ?>">

					<label>

						<input disabled="disabled" type="<?php echo 'single' === $anserType ? 'radio' : 'checkbox'; ?>"

							<?php

							if ( $sAnswerData != '[]' && isset( $sAnswerData[ $i ] ) ) {

								echo $sAnswerData[ $i ] ? 'checked="checked"' : ''; }

							?>

							>

						<?php echo $answerText; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

					</label>

				</li>

					<?php

				} elseif ( 'free_answer' === $anserType ) {

					$questionData = learndash_question_free_get_answer_data( $qAnswerData[ $i ] );



					if ( ! $quiz->isDisabledAnswerMark() ) {

						$userResponse_filtered = '';

						if ( isset( $sAnswerData[0] ) ) {

							$userResponse_filtered = stripslashes( trim( $sAnswerData[0] ) );

						}



						$correct_answer = false;

						if ( ( ! empty( $questionData['correct'] ) ) && ( '' !== $userResponse_filtered ) ) {

							foreach ( $questionData['correct'] as $questionData_correct ) {



								$questionData_correct_filtered = stripslashes( trim( $questionData_correct ) );



								/** This filter is documented in includes/quiz/ld-quiz-pro.php */

								if ( apply_filters( 'learndash_quiz_question_free_answers_to_lowercase', true, null ) ) {

									if ( function_exists( 'mb_strtolower' ) ) {

										$userResponse_filtered         = mb_strtolower( $userResponse_filtered );

										$questionData_correct_filtered = mb_strtolower( $questionData_correct_filtered );

									} else {

										$userResponse_filtered         = strtolower( $userResponse_filtered );

										$questionData_correct_filtered = strtolower( $questionData_correct_filtered );

									}

								}



								if ( $userResponse_filtered == $questionData_correct_filtered ) {

									$correct_answer = true;

									break;

								}

							}

						}

						if ( true === $correct_answer ) {

							$correct = 'wpProQuiz_answerCorrect';

						} else {

							$correct = 'wpProQuiz_answerIncorrect';

						}

					} else {

						$correct = '';

					}

					?>

					<li class="<?php echo esc_attr( $correct ); ?>">

						<label>

							<input type="text" disabled="disabled" style="width: 300px; padding: 5px;margin-bottom: 5px;"

								value="<?php // phpcs:ignore Squiz.PHP.EmbeddedPhp.ContentBeforeOpen,Squiz.PHP.EmbeddedPhp.ContentAfterOpen

								if ( ( isset( $sAnswerData[0] ) ) && ( '' !== $sAnswerData[0] ) ) {

									echo esc_attr( $sAnswerData[0] );

								}

								?>"> <?php // phpcs:ignore Squiz.PHP.EmbeddedPhp.ContentAfterEnd ?>

						</label>

						<br>

						<?php esc_html_e( 'Correct', 'learndash-advanced-quizzes' ); ?>:

						<?php

						if ( ( isset( $questionData['correct'] ) ) && ( ! empty( $questionData['correct'] ) ) ) {

							foreach ( $questionData['correct'] as $idx => $t_ans ) {

								$questionData['correct'][ $idx ] = do_shortcode( $t_ans );

							}

							echo implode( ', ', $questionData['correct'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 

						}

						?>

					</li>

					<?php

				} elseif ( 'sort_answer' === $anserType ) {

					if ( ! $quiz->isDisabledAnswerMark() ) {

						$correct = 'wpProQuiz_answerIncorrect';

					} else {

						$correct = '';

					}

					$sortText = '';



					if ( isset( $sAnswerData[ $i ] ) && isset( $qAnswerData[ $sAnswerData[ $i ] ] ) ) {

						if ( $sAnswerData[ $i ] == $i ) {

							if ( ! $quiz->isDisabledAnswerMark() ) {

								$correct = 'wpProQuiz_answerCorrect';

							} else {

								$correct = '';

							}

						}

						$v        = $qAnswerData[ $sAnswerData[ $i ] ];

						$sortText = $v->isHtml() ? $v->getAnswer() : esc_html( $v->getAnswer() );

					}

					?>

						<li class="<?php echo esc_attr( $correct ); ?>">

							<div class="wpProQuiz_sortable">

								<?php echo do_shortcode( $sortText ); ?>

							</div>

						</li>

					<?php

				} elseif ( 'matrix_sort_answer' == $anserType ) {

					if ( ! $quiz->isDisabledAnswerMark() ) {

						$correct = 'wpProQuiz_answerIncorrect';

					} else {

						$correct = '';

					}

					$sortText = '';



					if ( isset( $sAnswerData[ $i ] ) && isset( $qAnswerData[ $sAnswerData[ $i ] ] ) ) {

						if ( in_array( $sAnswerData[ $i ], $matrix[ $i ], true ) ) {

							if ( ! $quiz->isDisabledAnswerMark() ) {

								$correct = 'wpProQuiz_answerCorrect';

							} else {

								$correct = '';

							}

						}



						$v        = $qAnswerData[ $sAnswerData[ $i ] ];

						$sortText = $v->isSortStringHtml() ? $v->getSortString() : esc_html( $v->getSortString() );

					}



					?>

						<li>

							<table>

								<tbody>

									<tr class="wpProQuiz_mextrixTr">

										<td width="20%">

											<div class="wpProQuiz_maxtrixSortText"><?php echo do_shortcode( $answerText ); ?></div>

										</td>

										<td width="80%">

											<ul class="wpProQuiz_maxtrixSortCriterion <?php echo esc_attr( $correct ); ?>">

												<li class="wpProQuiz_sortStringItem" data-pos="0" style="box-shadow: 0px 0px; cursor: auto;">

													<?php echo do_shortcode( $sortText ); ?>

												</li>

											</ul>

										</td>

									</tr>

								</tbody>

							</table>

						</li>

					<?php

				} elseif ( 'cloze_answer' == $anserType ) {

					$cloze_data   = $this->fetchCloze( $qAnswerData[ $i ]->getAnswer(), $sAnswerData, $questionId );

					$cloze_output = learndash_question_cloze_prepare_output( $cloze_data );



					echo $cloze_output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped



				} elseif ( 'assessment_answer' == $anserType ) {

					$assessment = $this->fetchAssessment( $qAnswerData[ $i ]->getAnswer(), $sAnswerData );



					/** This filter is documented in includes/lib/wp-pro-quiz/wp-pro-quiz.php */

					$assessment = apply_filters( 'learndash_quiz_question_answer_postprocess', $assessment, 'assessment' );

					$assessment = do_shortcode( $assessment );

					echo $assessment; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

				} elseif ( 'essay' == $anserType ) {

					if ( ( ! isset( $sAnswerData['graded_id'] ) ) || ( empty( $sAnswerData['graded_id'] ) ) ) {

						// Due to a bug on LD v2.4.3 the essay file user answer data was not saved. So we need to lookup

						// the essay post ID from the user quiz meta.



						$statisticRefId = $this->statisticModel->getStatisticRefId();

						$quizId         = $this->statisticModel->getQuizId();

						$userId         = $this->statisticModel->getUserId();



						if ( ( ! empty( $userId ) ) && ( ! empty( $quizId ) ) && ( ! empty( $statisticRefId ) ) ) {

							$user_quizzes = get_user_meta( $userId, '_sfwd-quizzes', true );

							if ( ! empty( $user_quizzes ) ) {

								foreach ( $user_quizzes as $user_quiz ) {



									if ( ( isset( $user_quiz['pro_quizid'] ) ) && ( $user_quiz['pro_quizid'] == $quizId ) && ( isset( $user_quiz['statistic_ref_id'] ) ) && ( $user_quiz['statistic_ref_id'] == $statisticRefId ) ) {

										if ( isset( $user_quiz['graded'][ $questionId ] ) ) {

											if ( ( isset( $user_quiz['graded'][ $questionId ]['post_id'] ) ) && ( ! empty( $user_quiz['graded'][ $questionId ]['post_id'] ) ) ) {

												$sAnswerData = array( 'graded_id' => $user_quiz['graded'][ $questionId ]['post_id'] );



												// Once we have the correct post_id we update the quiz statistics for next time.

												global $wpdb;

												$update_ret = $wpdb->update(

													LDLMS_DB::get_table_name( 'quiz_statistic' ),

													array( 'answer_data' => wp_json_encode( $sAnswerData ) ),

													array(

														'statistic_ref_id' => $statisticRefId,

														'question_id' => $questionId,

													),

													array( '%s' ),

													array( '%d', '%d' )

												);



												break;

											}

										}

									}

								}

							}

						}

					}



					if ( ( isset( $sAnswerData['graded_id'] ) ) && ( ! empty( $sAnswerData['graded_id'] ) ) ) {



						$essay_post = get_post( $sAnswerData['graded_id'] );

						if ( $essay_post instanceof WP_Post ) {

							?>

							<li class="<?php echo esc_attr( $correct ); ?>">

								<div class="wpProQuiz_sortable">

									<?php

									if ( 'graded' == $essay_post->post_status ) {

										esc_html_e( 'Status: Graded', 'learndash-advanced-quizzes' );

									} else {

										esc_html_e( 'Status: Not Graded', 'learndash-advanced-quizzes' );

									}



									if ( ( learndash_is_group_leader_user() ) || ( learndash_is_admin_user() ) || ( get_current_user_id() == $essay_post->post_author ) ) {

										?>

											(<a target="_blank" href="<?php echo esc_url( get_permalink( $sAnswerData['graded_id'] ) ); ?>"><?php esc_html_e( 'view', 'learndash-advanced-quizzes' ); ?></a>)

											<?php

									}



									if ( current_user_can( 'edit_post', $sAnswerData['graded_id'] ) ) {

										?>

											(<a target="_blank" href="<?php echo esc_url( get_edit_post_link( $sAnswerData['graded_id'] ) ); ?>"><?php esc_html_e( 'edit', 'learndash-advanced-quizzes' ); ?></a>)

											<?php

									}

									?>

								</div>

							</li>

							<?php

						}

					} else {

						?>

						<li class="<?php echo esc_attr( $correct ); ?>">

							<div class="wpProQuiz_sortable">

							<?php echo esc_html__( 'Essay not submitted', 'learndash-advanced-quizzes' ); ?>

							</div>

						</li>

						<?php

					}

				}

				?>



			<?php } ?>

		</ul>

		<?php

	}



	private $_assessmetTemp = array();



	private function assessmentCallback( $t ) {

		$a = array_shift( $this->_assessmetTemp );



		return null === $a ? '' : $a;

	}



	private function fetchAssessment( $answerText, $answerData ) {



		$assessment_data = learndash_question_assessment_fetch_data( $answerText, 0, 0 );

		if ( ( isset( $assessment_data['correct'] ) ) && ( is_array( $assessment_data['correct'] ) ) && ( ! empty( $assessment_data['correct'] ) ) ) {

			$user_ans_idx = absint( $answerData[0] ) - 1;



			$a = '';

			foreach ( $assessment_data['correct'] as $ans_idx => $ans_label ) {

				$a .= '<label><input type="radio" disabled="disabled" ' . checked( $ans_idx, $user_ans_idx, false ) . '>' . esc_html( $ans_label ) . '</label>';

			}



			$ans_idx                                 = 0;

			$replace_key                             = '@@wpProQuizAssessment-' . $ans_idx . '@@';

			$assessment_data['data'][ $replace_key ] = $a;



			return learndash_question_assessment_prepare_output( $assessment_data );

		}

	}



	private $_clozeTemp = array();



	private function fetchCloze( $answer_text, $answerData, $question_pro_id = 0 ) {

		$data = array();



		$question_cloze_data = learndash_question_cloze_fetch_data( $answer_text );

		$question_model      = fetchQuestionModel( $question_pro_id );



		$answerData_check = array_map( 'trim', $answerData );



		/** This filter is documented in includes/lib/wp-pro-quiz/wp-pro-quiz.php */

		if ( apply_filters( 'learndash_quiz_question_cloze_answers_to_lowercase', true ) ) {

			if ( function_exists( 'mb_strtolower' ) ) {

				$answerData_check = array_map( 'mb_strtolower', $answerData_check );

			} else {

				$answerData_check = array_map( 'strtolower', $answerData_check );

			}

		}



		foreach ( $question_cloze_data['correct'] as $correct_key => $correct_set ) {

			$correct_class    = 'wpProQuiz_answerIncorrect';

			$correct_value    = '---';

			$points           = array();

			$answers_row_text = '';



			if ( ( is_array( $correct_set ) ) && ( ! empty( $correct_set ) ) ) {

				if ( ( isset( $answerData_check[ $correct_key ] ) ) && ( ! empty( $answerData_check[ $correct_key ] ) ) ) {

					$correct_value = $answerData_check[ $correct_key ];

					$answer_idx    = array_search( $answerData_check[ $correct_key ], $correct_set, true );

					if ( false !== $answer_idx ) {

						$correct_class = 'wpProQuiz_answerCorrect';



						if ( isset( $question_cloze_data['points'][ $correct_key ][ $answer_idx ] ) ) {

							$points = $question_cloze_data['points'][ $correct_key ][ $answer_idx ];

						}

					}

				}



				foreach ( $correct_set as $correct_set_idx => $correct_set_value ) {

					$correct_set_text = '';



					$correct_set_text = '"' . $correct_set_value . '"';

					if ( $question_model->isAnswerPointsActivated() ) {

						if ( isset( $question_cloze_data['points'][ $correct_key ][ $correct_set_idx ] ) ) {

							$points = $question_cloze_data['points'][ $correct_key ][ $correct_set_idx ];



							$correct_set_text .= ' <span class="wpProQuiz_cloze_answerPoints">' . sprintf(

								// translators: placeholder points.

								_n( '- %dpt', '- %dpts', absint( $points ), 'learndash-advanced-quizzes' ),

								number_format_i18n( $points )

							) . '</span>';

						}

					}



					if ( ! empty( $answers_row_text ) ) {

						$answers_row_text .= ', ';

					}

					$answers_row_text .= $correct_set_text;

				}

			}



			$a  = '<span class="wpProQuiz_cloze ' . $correct_class . '">' . esc_html( $correct_value ) . '</span> ';

			$a .= '<span>(' . $answers_row_text . ')</span>';



			$replace_key = '@@wpProQuizCloze-' . $correct_key . '@@';



			$data['correct'][]            = $correct_value;

			$data['points'][]             = $points;

			$data['data'][ $replace_key ] = $a;

		}



		if ( isset( $question_cloze_data['replace'] ) ) {

			$data['replace'] = $question_cloze_data['replace'];

		}



		return $data;

	}



	private function clozeCallback( $t ) {

		$a = array_shift( $this->_clozeTemp );



		return null === $a ? '' : $a;

	}



	private function formTable() {

		if ( null === $this->forms || null === $this->statisticModel ) {

			return;

		}



		$formData = $this->statisticModel->getFormData();



		if ( null === $formData ) {

			return;

		}



		?>



		<div id="wpProQuiz_form_box">

			<div id="poststuff">

				<div class="postbox">

					<h3 class="hndle"><?php esc_html_e( 'Custom fields', 'learndash-advanced-quizzes' ); ?></h3>

					<div class="inside">

						<table>

							<tbody>

								<?php

								foreach ( $this->forms as $form ) {

									if ( ! isset( $formData[ $form->getFormId() ] ) ) {

										continue;

									}



									$str = $formData[ $form->getFormId() ];

									?>

									<tr>

										<td style="padding: 5px;"><?php echo esc_html( $form->getFieldname() ); ?></td>

										<td>

											<?php

											switch ( $form->getType() ) {

												case WpProQuiz_Model_Form::FORM_TYPE_TEXT:

												case WpProQuiz_Model_Form::FORM_TYPE_TEXTAREA:

												case WpProQuiz_Model_Form::FORM_TYPE_EMAIL:

												case WpProQuiz_Model_Form::FORM_TYPE_NUMBER:

												case WpProQuiz_Model_Form::FORM_TYPE_RADIO:

												case WpProQuiz_Model_Form::FORM_TYPE_SELECT:

													echo esc_html( $str );

													break;

												case WpProQuiz_Model_Form::FORM_TYPE_CHECKBOX:

													echo '1' == $str ? esc_html__( 'ticked', 'learndash-advanced-quizzes' ) : esc_html__( 'not ticked', 'learndash-advanced-quizzes' );

													break;

												case WpProQuiz_Model_Form::FORM_TYPE_YES_NO:

													echo 1 == $str ? esc_html__( 'Yes', 'learndash-advanced-quizzes' ) : esc_html__( 'No', 'learndash-advanced-quizzes' );

													break;

												case WpProQuiz_Model_Form::FORM_TYPE_DATE:

													echo date_format( date_create( $str ), get_option( 'date_format' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

													break;

											}

											?>

										</td>

									</tr>

								<?php } ?>

							</tbody>

						</table>

					</div>

				</div>

			</div>

		</div>

		<?php

	}



	public function getOverviewTable() {

		ob_start();



		$this->showOverviewTable();



		$content = ob_get_contents();



		ob_end_clean();



		return $content;

	}



	public function showOverviewTable() {

		?>

		<table class="wp-list-table widefat">

			<thead>

				<tr>

					<th scope="col"><?php esc_html_e( 'User', 'learndash-advanced-quizzes' ); ?></th>

					<th scope="col" style="width: 100px;"><?php esc_html_e( 'Points', 'learndash-advanced-quizzes' ); ?></th>

					<th scope="col" style="width: 100px;"><?php esc_html_e( 'Correct', 'learndash-advanced-quizzes' ); ?></th>

					<th scope="col" style="width: 100px;"><?php esc_html_e( 'Incorrect', 'learndash-advanced-quizzes' ); ?></th>

					<th scope="col" style="width: 100px;"><?php esc_html_e( 'Hints used', 'learndash-advanced-quizzes' ); ?></th>

					<th scope="col" style="width: 100px;"><?php esc_html_e( 'Time', 'learndash-advanced-quizzes' ); ?> <span style="font-size: x-small;">(hh:mm:ss)</span></th>

					<th scope="col" style="width: 60px;"><?php esc_html_e( 'Results', 'learndash-advanced-quizzes' ); ?></th>

				</tr>

			</thead>

			<tbody>

				<?php if ( ! count( $this->statisticModel ) ) { ?>

				<tr>

					<td colspan="7" style="text-align: center; font-weight: bold; padding: 10px;"><?php esc_html_e( 'No data available', 'learndash-advanced-quizzes' ); ?></td>

				</tr>

				<?php } else { ?>



					<?php

					foreach ( $this->statisticModel as $model ) {

						/** @var WpProQuiz_Model_StatisticOverview  $model **/

						$sum = $model->getCorrectCount() + $model->getIncorrectCount();



						if ( ! $model->getUserId() ) {

							$model->setUserName( __( 'Anonymous', 'learndash-advanced-quizzes' ) );

						}



						if ( $sum ) {

							$points    = $model->getPoints();

							$correct   = $model->getCorrectCount() . ' (' . round( 100 * $model->getCorrectCount() / $sum, 2 ) . '%)';

							$incorrect = $model->getIncorrectCount() . ' (' . round( 100 * $model->getIncorrectCount() / $sum, 2 ) . '%)';

							$hintCount = $model->getHintCount();

							$time      = WpProQuiz_Helper_Until::convertToTimeString( $model->getQuestionTime() );

							$result    = round( ( 100 * $points / $model->getGPoints() ), 2 ) . '%';

						} else {

							$result    = '---';

							$time      = '---';

							$hintCount = '---';

							$incorrect = '---';

							$correct   = '---';

							$points    = '---';

						}



						?>



				<tr>

					<th>

						<?php if ( $sum ) { ?>

						<a href="#" class="user_statistic" data-user_id="<?php echo absint( $model->getUserId() ); ?>"><?php echo esc_html( $model->getUserName() ); ?></a>

							<?php

						} else {

							echo esc_html( $model->getUserName() );

						}

						?>



						<div <?php echo $sum ? 'class="row-actions"' : 'style="visibility: hidden;"'; ?>>

							<span>

								<a style="color: red;" class="wpProQuiz_delete" href="#"><?php esc_html_e( 'Delete', 'learndash-advanced-quizzes' ); ?></a>

							</span>

						</div>



					</th>

					<th><?php echo esc_html( $points ); ?></th>

					<th style="color: green;"><?php echo esc_html( $correct ); ?></th>

					<th style="color: red;"><?php echo esc_html( $incorrect ); ?></th>

					<th><?php echo esc_html( $hintCount ); ?></th>

					<th><?php echo esc_html( $time ); ?></th>

					<th style="font-weight: bold;"><?php echo esc_html( $result ); ?></th>

				</tr>

						<?php

					}

				}

				?>

			</tbody>

		</table>



		<?php

	}

}