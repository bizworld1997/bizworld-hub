<?php
/**
 * External methods which were used in LD Retake Quiz's "WpProQuiz_Controller_Statistics" version
 */

/**
 * Get points from LD AQ
 *
 * @param $statistic_ref_id
 * @param $statistic WpProQuiz_Model_Statistic
 * @return string
 */
function ld_aq_get_statistics_points($statistic_ref_id, $pro_question_id) {

	$negative_marking_enabled = get_option( 'ld_retake_negative_marking', 'no') == 'yes';

	global $wpdb;

	$quiz_statistic_table = LDLMS_DB::get_table_name('quiz_statistic');

	$query = "SELECT * FROM {$quiz_statistic_table} WHERE statistic_ref_id=%d AND question_id=%d";

	$row = $wpdb->get_row( $wpdb->prepare( $query, $statistic_ref_id, $pro_question_id ), ARRAY_A );
	$points = floatval($row['points']);

	if ( $negative_marking_enabled ) {
		if(isset($row['ld_aq_points'])) {
			$ld_aq_points = floatval( $row['ld_aq_points'] );
		}

		if ( ! empty( $ld_aq_points ) ) {
			$points = $ld_aq_points;
		}
	}

	return $points;
}

/**
 * Save points ld_aq_points column, to be used with negative marking
 *
 * @param $statistic_ref_id
 * @param $statistic_models
 */
function ld_aq_save_statistics_points($statistic_ref_id, $statistic_models, $post = array()) {

	global $wpdb;
	
	$array_keys = array_keys($post);
	$i = 0;
	foreach ($statistic_models as $statistic) {
		if( $array_keys[$i]=='comp' ) {
			continue;
		}
		
		$table = LDLMS_DB::get_table_name('quiz_statistic');
		$question_id = $statistic->getQuestionId();
		if( !empty( $post ) && array_key_exists( $array_keys[$i], $post )) {
			$rec = $post[$array_keys[$i]];
			$points = $rec['points'];
		} else {
			$points = $statistic->getPoints();
		}
		
		$wpdb->update($table, array(
			'ld_aq_points' => $points
		), array(
			'statistic_ref_id' => $statistic_ref_id,
			'question_id' => $question_id
		), array(
			'%f'
		), array(
			'%d',
			'%d'
		));
		$i++;
	}
}

function ld_aq_get_points_by_statistic_ref_id($statistic_ref_id) {
	global $wpdb;

	$statistic_ref_id = absint($statistic_ref_id);

	if(!empty($statistic_ref_id)) {
		$table = LDLMS_DB::get_table_name( 'quiz_statistic' );
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT SUM(S.ld_aq_points) ld_aq_points, SUM(S.points) points FROM {$table} S WHERE S.statistic_ref_id=%d;", $statistic_ref_id ), ARRAY_A );

		$points = $row['ld_aq_points'];
		if ( $points == 0 ) {
			$points = $row['points'];
		}

		return floatval( $points );
	}

	return false;
}