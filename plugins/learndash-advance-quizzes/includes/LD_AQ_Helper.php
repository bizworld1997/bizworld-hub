<?php
/**
 * LearnDash Advanced Quizzes Helper Class
 * @package LearnDash Advanced Quizzes
 * @since 2.0
 */
if(!class_exists('LD_AQ_Helper')) {
	class LD_AQ_Helper {
		public static function debug_log($var, $print=true, $show_execute_at=false) {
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

		public static function get_settings() {

			$setting_keys = array(
				'ld_retake_negative_marking'      => 'negative_points_enabled',
				'ld_advanced_question_time_limit' => 'question_time_limit_enabled',
				'ld_advanced_save_resume_quiz'    => 'save_quiz_enabled',
				'ld_advanced_save_as_next'        => 'save_as_next_enabled'
			);

			$settings = [];

			foreach ( $setting_keys as $setting_option_key => $setting_key ) {
				$settings[ $setting_key ] = strtolower( trim( get_option( $setting_option_key, 'no' ) ) ) === 'yes';
			}

			return $settings;
		}

		/**
		 * @param array     $target_strings    Array of target strings
		 * @param array     $replace_strings   Array of replacement strings
		 * @param string    $string            Text to search within
		 *
		 * @return string
		 */
		public static function replace_strings(array $target_strings, array $replace_strings, $string) {
			$original_string = $string;
			$placeholder = '[*]';
			$replace_placeholders = array_fill(0, count($target_strings), $placeholder);
			$string = str_replace($target_strings, $replace_placeholders, $string);
			$replace_occurrence_count = substr_count($string, $placeholder);
			$new_string = '';

			if($replace_occurrence_count > 0) {
				for ($i=0; $i <= $replace_occurrence_count; $i++) {
					if(isset($replace_strings[$i])) {
						$new_string .= str_replace($placeholder, $replace_strings[$i], substr( $string, 0, strpos($string, $placeholder)+strlen($placeholder)));
						$string = substr($string, strpos($string, $placeholder)+strlen($placeholder));
					}
				}

				$new_string .= $string; //Append end of remaining string

			} else {
				return $original_string;
			}

			return $new_string;
		}
	}
}