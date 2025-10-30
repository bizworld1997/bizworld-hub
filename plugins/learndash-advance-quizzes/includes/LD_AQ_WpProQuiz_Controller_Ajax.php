<?php

/**
 * Overriding LearnDash WpProQuiz_Controller_Ajax
 */
class LD_AQ_WpProQuiz_Controller_Ajax {

	private $_adminCallbacks = array();
	private $_frontCallbacks = array();

	public function __construct() {

		$this->initCallbacks();

		if(isset($GLOBALS['wp_filter']['wp_ajax_wp_pro_quiz_admin_ajax'])) {
			unset( $GLOBALS['wp_filter']['wp_ajax_wp_pro_quiz_admin_ajax'] );
			add_action( 'wp_ajax_wp_pro_quiz_admin_ajax', array( $this, 'adminAjaxCallback' ) );
		}

		if(isset($GLOBALS['wp_filter']['wp_ajax_nopriv_wp_pro_quiz_admin_ajax'])) {
			unset( $GLOBALS['wp_filter']['wp_ajax_nopriv_wp_pro_quiz_admin_ajax'] );
			add_action( 'wp_ajax_nopriv_wp_pro_quiz_admin_ajax', array( $this, 'frontAjaxCallback' ) );
		}

		if(isset($GLOBALS['wp_filter']['wp_ajax_wp_pro_quiz_admin_ajax_statistic_load_user'])) {
			unset( $GLOBALS['wp_filter']['wp_ajax_wp_pro_quiz_admin_ajax_statistic_load_user'] );
			add_action( 'wp_ajax_wp_pro_quiz_admin_ajax_statistic_load_user', array( $this, 'ajax_statistic_load_user' ) );
		}
	}

	public function adminAjaxCallback() {
		$this->ajaxCallbackHandler(true);
	}

	public function frontAjaxCallback() {
		$this->ajaxCallbackHandler(false);
	}

	/**
	 * Added after LD v3.1.8
	 * @return string
	 */
	public function ajax_statistic_load_user() {
		$userId = 0;
		if ( ! isset( $data ) ) {
			if ( isset( $_POST['data'] ) ) {
				$data 	= $_POST['data'];
			}
		}

		if ( ( isset( $data['statistic_nonce'] ) ) && ( !empty( $data['statistic_nonce'] ) ) ) {
			if ( ( isset( $data['userId'] ) ) && ( !empty( $data['userId'] ) ) )
				$userId = intval( $data['userId'] );

			if ( !wp_verify_nonce( $data['statistic_nonce'], 'statistic_nonce_'. $data['refId'] .'_'. get_current_user_id() .'_'. $userId ) ) {
				return json_encode(array());
			}

		} else if ( !current_user_can( 'wpProQuiz_show_statistics' ) ) {
			return json_encode(array());
		}
		$this->ajaxCallbackHandler(true);
	}

	private function ajaxCallbackHandler($admin) {
		$func 	= isset($_POST['func']) ? $_POST['func'] : '';
		$data 	= isset($_POST['data']) ? $_POST['data'] : null;
		$calls = $admin ? $this->_adminCallbacks : $this->_frontCallbacks;

		if(isset($calls[$func])) {
			$r = call_user_func($calls[$func], $data, $func);

			if($r !== null)
				echo $r;
		}

		exit;
	}

	private function initCallbacks() {
		$this->_adminCallbacks = array(
			'categoryAdd' => array('WpProQuiz_Controller_Category', 'ajaxAddCategory'),
			'categoryDelete' => array('WpProQuiz_Controller_Category', 'ajaxDeleteCategory'),
			'categoryEdit' => array('WpProQuiz_Controller_Category', 'ajaxEditCategory'),

			'statisticLoad' => array('WpProQuiz_Controller_Statistics', 'ajaxLoadStatistic'), /** @deprecated **/
			'statisticLoadOverview' => array('WpProQuiz_Controller_Statistics', 'ajaxLoadStatsticOverview'), /** @deprecated **/
			'statisticReset' => array('WpProQuiz_Controller_Statistics', 'ajaxReset'), /** @deprecated **/
			'statisticLoadFormOverview' => array('WpProQuiz_Controller_Statistics', 'ajaxLoadFormOverview'), /** @deprecated **/

			'statisticLoadHistory' => array('LD_AQ_WpProQuiz_Controller_Statistics', 'ajaxLoadHistory'),
			'statisticLoadUser' => array('LD_AQ_WpProQuiz_Controller_Statistics', 'ajaxLoadStatisticUser'),
			'statisticResetNew' => array('WpProQuiz_Controller_Statistics', 'ajaxRestStatistic'),
			'statisticLoadOverviewNew' => array('LD_AQ_WpProQuiz_Controller_Statistics', 'ajaxLoadStatsticOverviewNew'),

			'templateEdit' => array('WpProQuiz_Controller_Template', 'ajaxEditTemplate'),
			'templateDelete' => array('WpProQuiz_Controller_Template', 'ajaxDeleteTemplate'),

			'quizLoadData' => array('WpProQuiz_Controller_Front', 'ajaxQuizLoadData')
		);

		//nopriv
		$this->_frontCallbacks = array(
			'quizLoadData' => array('WpProQuiz_Controller_Front', 'ajaxQuizLoadData')
		);
	}
}

new LD_AQ_WpProQuiz_Controller_Ajax();