<?php

/**
 * Plugin Name:       LearnDash Advanced Quizzes
 * Plugin URI:        https://bizworld.org/
  * Description:       Add advanced features to LearnDash quizzes such as new question types Blockly/H5P/Python/Jumble/Swipe/Formula, question negative marking and timer, save/resume quiz and much more.
 * Version:           1.18.0
 * Requires at least: 5.1
 * Requires PHP:      7.2
 * Author:            KWF
 * Author URI:        https://bizworld.org/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       learndash-advanced-quizzes
 * Domain Path:       /languages
 */

if (!defined('ABSPATH')) {
    exit;
}

register_activation_hook(__FILE__, ['Learndash_Advanced_Quiz', 'activation']);
register_deactivation_hook(__FILE__, ['Learndash_Advanced_Quiz', 'deactivation']);

/**
 * Class Learndash_Advanced_Quiz
 */
class Learndash_Advanced_Quiz
{

    const VERSION = '1.17.7';

    /**
     * @var self
     */
    private static $instance = null;

    /**
     * @return $this
     */
    public static function instance()
    {

        if (is_null(self::$instance) && !(self::$instance instanceof Learndash_Advanced_Quiz)) {
            self::$instance = new self;

            self::$instance->setup_constants();
            self::$instance->includes();
            self::$instance->hooks();
            self::$instance->upgrade();
        }

        return self::$instance;
    }

    /**
     * Activation function hook
     *
     * @return void
     */
    public static function activation()
    {

        if (!current_user_can('activate_plugins')) {
            return;
        }

        $general_values = get_option('ld_advanced_quiz_options');
        if (false == $general_values) {

            $general_form_data = array();

            update_option('ld_advanced_quiz_options', $general_form_data);
        }
    }

    /**
     * Deactivation function hook
     *
     * @return void
     */
    public static function deactivation()
    {
        delete_option('ld_advanced_quiz_options');
    }

    /**
     * Upgrade function hook
     *
     * @return void
     */
    public function upgrade()
    {

        if (get_option('ld_advanced_quiz_version', 0) != self::VERSION) {
            global $wpdb;
            $table_statistic = LDLMS_DB::get_table_name('quiz_statistic');
            $column_name = 'ld_aq_points';
            $column = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s AND COLUMN_NAME = %s ",
                DB_NAME,
                $table_statistic,
                $column_name
            ));

            if (empty($column)) {
                $wpdb->query("ALTER TABLE {$table_statistic} ADD COLUMN `{$column_name}` float NOT NULL COMMENT 'LearnDash Advanced Quizzes Points' AFTER `answer_data`; ");
            } else {
                $wpdb->query("ALTER TABLE {$table_statistic} modify COLUMN `{$column_name}` float NOT NULL COMMENT 'LearnDash Advanced Quizzes Points' AFTER `answer_data`; ");
            }

            update_option('ld_advanced_quiz_version', self::VERSION);
        }
    }

    /**
     * Setup Constants
     */
    private function setup_constants()
    {
        if ( ! defined( 'LEARNDASH_ADVANCEDQUIZ_PLUGIN_NAME' ) ) {
            define('LEARNDASH_ADVANCEDQUIZ_PLUGIN_NAME', 'LearnDash Advanced Quizzes');
        }
        
        if ( ! defined( 'LEARNDASH_ADVANCEDQUIZ_DIR' ) ) {
            define('LEARNDASH_ADVANCEDQUIZ_DIR', plugin_dir_path(__FILE__));
        }
        
        if ( ! defined( 'LEARNDASH_ADVANCEDQUIZ_DIR_FILE' ) ) {
            define('LEARNDASH_ADVANCEDQUIZ_DIR_FILE', LEARNDASH_ADVANCEDQUIZ_DIR . basename(__FILE__));
        }
        
        if ( ! defined( 'LEARNDASH_ADVANCEDQUIZ_INCLUDES_DIR' ) ) {
            define('LEARNDASH_ADVANCEDQUIZ_INCLUDES_DIR', trailingslashit(LEARNDASH_ADVANCEDQUIZ_DIR . 'includes'));
        }
        
        if ( ! defined( 'LEARNDASH_ADVANCEDQUIZ_TEMPLATES_DIR' ) ) {
            define('LEARNDASH_ADVANCEDQUIZ_TEMPLATES_DIR', trailingslashit(LEARNDASH_ADVANCEDQUIZ_DIR . 'templates'));
        }
        
        if ( ! defined( 'LEARNDASH_ADVANCEDQUIZ_BASE_DIR' ) ) {
            define('LEARNDASH_ADVANCEDQUIZ_BASE_DIR', plugin_basename(__FILE__));
        }
        
        if ( ! defined( 'blockly_dir' ) ) {
            define('blockly_dir', site_url('/wp-content/blockly/'));
        }
        
        if ( ! defined( 'LEARNDASH_ADVANCEDQUIZ_URL' ) ) {
            define('LEARNDASH_ADVANCEDQUIZ_URL', trailingslashit(plugins_url('', __FILE__)));
        }
        
        if ( ! defined( 'LEARNDASH_ADVANCEDQUIZ_ASSETS_URL' ) ) {
            define('LEARNDASH_ADVANCEDQUIZ_ASSETS_URL', trailingslashit(LEARNDASH_ADVANCEDQUIZ_URL . 'assets'));
        }      
    }

    /**
     * Include Required Files
     */
    private function includes()
    {
        require_once LEARNDASH_ADVANCEDQUIZ_INCLUDES_DIR . 'audio-tab.php';
        require_once LEARNDASH_ADVANCEDQUIZ_INCLUDES_DIR . 'LD_AQ_Helper.php';
        require_once LEARNDASH_ADVANCEDQUIZ_INCLUDES_DIR . 'audio-functions.php';
        require_once LEARNDASH_ADVANCEDQUIZ_INCLUDES_DIR . 'class-ldaqz-admin-audios-listing.php';
        require_once LEARNDASH_ADVANCEDQUIZ_INCLUDES_DIR . 'class-ldaqz-admin-audios-edit.php';

        if (file_exists(LEARNDASH_ADVANCEDQUIZ_INCLUDES_DIR . 'math_parser.php')) {
            require_once(LEARNDASH_ADVANCEDQUIZ_INCLUDES_DIR . 'math_parser.php');
        }

        if (file_exists(LEARNDASH_ADVANCEDQUIZ_INCLUDES_DIR . 'WpProQuiz_View_FrontQuiz_Extension.php')) {
            require_once(LEARNDASH_ADVANCEDQUIZ_INCLUDES_DIR . 'WpProQuiz_View_FrontQuiz_Extension.php');
        }

        if (file_exists(LEARNDASH_ADVANCEDQUIZ_INCLUDES_DIR . 'ld_advanced_meta_boxes.php')) {
            require_once(LEARNDASH_ADVANCEDQUIZ_INCLUDES_DIR . 'ld_advanced_meta_boxes.php');
        }

        if (file_exists(LEARNDASH_ADVANCEDQUIZ_INCLUDES_DIR . 'ld_quiz_pro_extension.php')) {
            require_once(LEARNDASH_ADVANCEDQUIZ_INCLUDES_DIR . 'ld_quiz_pro_extension.php');
        }

        if (file_exists(LEARNDASH_ADVANCEDQUIZ_INCLUDES_DIR . 'question_types.php')) {
            require_once(LEARNDASH_ADVANCEDQUIZ_INCLUDES_DIR . 'question_types.php');
        }

        if (file_exists(LEARNDASH_ADVANCEDQUIZ_INCLUDES_DIR . 'admin_settings.php')) {
            require_once(LEARNDASH_ADVANCEDQUIZ_INCLUDES_DIR . 'admin_settings.php');
        }

        if (file_exists(LEARNDASH_ADVANCEDQUIZ_INCLUDES_DIR . 'settings/options.php')) {
            require_once(LEARNDASH_ADVANCEDQUIZ_INCLUDES_DIR . 'settings/options.php');
        }


        if (file_exists(LEARNDASH_ADVANCEDQUIZ_DIR . 'license/Learndash_Advanced_Quiz_License_Handler.php')) {
            require_once(LEARNDASH_ADVANCEDQUIZ_DIR . 'license/Learndash_Advanced_Quiz_License_Handler.php');
        }
        require_once(LEARNDASH_ADVANCEDQUIZ_DIR . 'logs/learndash-advanced-quiz-wp-logger.php');
        require_once(LEARNDASH_ADVANCEDQUIZ_DIR . 'logs/learndash-advanced-quiz-cron.php');

        require_once LEARNDASH_ADVANCEDQUIZ_INCLUDES_DIR . 'LD_AQ_WpProQuiz_Controller_Ajax.php';
        require_once LEARNDASH_ADVANCEDQUIZ_INCLUDES_DIR . 'LD_AQ_WpProQuiz_Controller_Statistics.php';
        require_once LEARNDASH_ADVANCEDQUIZ_INCLUDES_DIR . 'LD_AQ_WpProQuiz_View_StatisticsAjax.php';
        require_once LEARNDASH_ADVANCEDQUIZ_INCLUDES_DIR . 'WpProQuiz_Model_Statistic.php';
        if (file_exists(LEARNDASH_ADVANCEDQUIZ_INCLUDES_DIR . 'ld_quiz_retake_statistics.php')) {
            require_once(LEARNDASH_ADVANCEDQUIZ_INCLUDES_DIR . 'ld_quiz_retake_statistics.php');
        }

        if (file_exists(LEARNDASH_ADVANCEDQUIZ_INCLUDES_DIR . 'ld_quiz_retake_statistics_external.php')) {
            require_once(LEARNDASH_ADVANCEDQUIZ_INCLUDES_DIR . 'ld_quiz_retake_statistics_external.php');
        }

        if (file_exists(LEARNDASH_ADVANCEDQUIZ_INCLUDES_DIR . 'WpProQuiz_Controller_Question.php')) {
            require_once(LEARNDASH_ADVANCEDQUIZ_INCLUDES_DIR . 'WpProQuiz_Controller_Question.php');
        }
    }

    /**
     * Register hooks
     */
    private function hooks()
    {

        add_action('admin_enqueue_scripts', [$this, 'admin_enqueue_scripts'], 99999);
        add_action('wp_enqueue_scripts', [$this, 'frontend_enqueue_scripts'], 10, 99999);

        $err_msg = get_option('ld_adv_cal_error_msg');
        if (!empty($err_msg)) {

            add_action('admin_notices', function () {
                $err_msg = get_option('ld_adv_cal_error_msg');
                if (is_array($err_msg) && count($err_msg)) {
                    $class = 'notice is-dismissible error';
                    $message = '';
                    foreach ($err_msg as $item) {
                        if (!empty($message)) {
                            $message = '<br>';
                        }

                        $message = $item;
                    }
                    printf('<div id="message" class="%s"> <p>%s</p></div>', $class, $message);
                    update_option('ld_adv_cal_error_msg', '');
                }
            });
        }

        add_filter('plugin_action_links_' . LEARNDASH_ADVANCEDQUIZ_BASE_DIR, [$this, 'settings_link'], 10, 1);
    }

    /**
     * Enqueue scripts on admin
     *
     * @param string $hook
     */
    public function admin_enqueue_scripts($hook)
    {
        global $wpdb, $pagenow, $wp_locale;
        /**
         * plugin's admin script
         */

        wp_enqueue_script('ld-advanced-quiz-admin-script', LEARNDASH_ADVANCEDQUIZ_ASSETS_URL . 'js/ld-advanced-quiz-admin-script.js', ['jquery'], time(), true);

        $post_id = 0;
        if (is_admin() && isset($_REQUEST['post'])) {
            $post_id = intval($_REQUEST['post']);
        } else {
            global $post;
            if (!empty($post)) {
                $post_id = intval($post->ID);
            }
        }
        $answer_type = '';
        $quiz_time_limit_enabled = '';
        $quiz_timeLimit = 0;
        if ($post_id > 0) {
            $quiz_meta = get_post_meta($post_id, '_sfwd-quiz', true);
            if (isset($quiz_meta) && is_array($quiz_meta) && count($quiz_meta) > 0) {
                if ((isset($quiz_meta['sfwd-quiz_quiz_time_limit_enabled'])) && (!empty($quiz_meta['sfwd-quiz_quiz_time_limit_enabled']))) {
                    $quiz_time_limit_enabled = $quiz_meta['sfwd-quiz_quiz_time_limit_enabled'];
                } else {
                    $quiz_time_limit_enabled = '';
                }

                if ((isset($quiz_meta['sfwd-quiz_timeLimit'])) && (!empty($quiz_meta['sfwd-quiz_timeLimit']))) {
                    $quiz_timeLimit = $quiz_meta['sfwd-quiz_timeLimit'];
                } else {
                    $quiz_timeLimit = 0;
                }
            }


            $question_pro_id     = (int) get_post_meta($post_id, 'question_pro_id', true);
            $question_mapper     = new \WpProQuiz_Model_QuestionMapper();

            $question       = $question_mapper->fetchById(intval($question_pro_id), null);
            if ($question instanceof WpProQuiz_Model_Question) {
                $answer_type = $question->getAnswerType();
            }
        }
        $post_type = get_post_type($post_id);
        $ld_advanced_decimal_points_limit = 0;
        $ld_advanced_variable_decimal_points_limit = 0;
        $ld_advanced_question_variable_no_duplicate = '';
        $ld_advanced_question_blank_option_value = '';
        if ((in_array($pagenow, array('post.php', 'post-new.php'), true)) && ('sfwd-question' === $post_type)) {
            wp_dequeue_script('wpProQuiz_admin_javascript');
            wp_deregister_script('wpProQuiz_admin_javascript');
            $ld_advanced_decimal_points_limit = get_post_meta($post_id, '_ld_advanced_decimal_points_limit', true);
            $ld_advanced_question_variable_no_duplicate = get_post_meta($post_id, '_ld_advanced_question_variable_no_duplicate', true);
            $ld_advanced_variable_decimal_points_limit = get_post_meta($post_id, '_ld_advanced_variable_decimal_points_limit', true);
            $ld_advanced_question_blank_option_value = get_post_meta($post_id, '_ld_advanced_question_blank_option_value', true);

            wp_enqueue_script(
                'wpProQuiz_admin_javascript',
                plugins_url('assets/js/wpProQuiz_admin.js', __FILE__),
                array(),
                self::VERSION,
                true
            );

            $isRtl = isset($wp_locale->is_rtl) ? $wp_locale->is_rtl : false;

            $translation_array = array(
                // translators: placeholder: quiz.
                'delete_msg'                          => sprintf(esc_html_x('Do you really want to delete the %s/question?', 'placeholder: quiz.', 'learndash-advanced-quizzes'), learndash_get_custom_label_lower('quiz')),
                'no_title_msg'                        => esc_html__('Title is not filled!', 'learndash-advanced-quizzes'),
                // translators: placeholder: question.
                'no_question_msg'                     => sprintf(esc_html_x('No %s deposited!', 'placeholder: question', 'learndash-advanced-quizzes'), learndash_get_custom_label_lower('question')),
                'no_correct_msg'                      => esc_html__('Correct answer was not selected!', 'learndash-advanced-quizzes'),
                'no_answer_msg'                       => esc_html__('No answer deposited!', 'learndash-advanced-quizzes'),
                // translators: placeholder: quiz.
                'no_quiz_start_msg'                   => sprintf(esc_html_x('No %s description filled!', 'placeholder: quiz', 'learndash-advanced-quizzes'), learndash_get_custom_label_lower('quiz')),
                'fail_grade_result'                   => esc_html__('The percent values in result text are incorrect.', 'learndash-advanced-quizzes'),
                'no_nummber_points'                   => esc_html__('No number in the field "Points" or less than 1', 'learndash-advanced-quizzes'),
                'no_nummber_points_new'               => esc_html__('No number in the field "Points" or less than 0', 'learndash-advanced-quizzes'),
                // translators: placeholder: quiz.
                'no_selected_quiz'                    => sprintf(esc_html_x('No %s selected', 'placeholder: quiz', 'learndash-advanced-quizzes'), learndash_get_custom_label_lower('quiz')),
                'reset_statistics_msg'                => esc_html__('Do you really want to reset the statistic?', 'learndash-advanced-quizzes'),
                'no_data_available'                   => esc_html__('No data available', 'learndash-advanced-quizzes'),
                'no_sort_element_criterion'           => esc_html__('No sort element in the criterion', 'learndash-advanced-quizzes'),
                'dif_points'                          => esc_html__('"Different points for every answer" is not possible at "Free" choice', 'learndash-advanced-quizzes'),
                'category_no_name'                    => esc_html__('You must specify a name.', 'learndash-advanced-quizzes'),
                'confirm_delete_entry'                => esc_html__('This entry should really be deleted?', 'learndash-advanced-quizzes'),
                'not_all_fields_completed'            => esc_html__('Not all fields completed.', 'learndash-advanced-quizzes'),
                'temploate_no_name'                   => esc_html__('You must specify a template name.', 'learndash-advanced-quizzes'),
                'no_delete_answer'                    => esc_html__('Cannot delete only answer', 'learndash-advanced-quizzes'),

                'metabox_title_correct_message'       => esc_html__('Message with the correct answer', 'learndash-advanced-quizzes') . ' ' . esc_html__('(optional)', 'learndash-advanced-quizzes'),
                'metabox_title_correct_message_essay' => esc_html__('Message after Essay is submitted - optional', 'learndash-advanced-quizzes'),
                'closeText'                           => esc_html__('Close', 'learndash-advanced-quizzes'),
                'currentText'                         => esc_html__('Today', 'learndash-advanced-quizzes'),
                'monthNames'                          => array_values($wp_locale->month),
                'monthNamesShort'                     => array_values($wp_locale->month_abbrev),
                'dayNames'                            => array_values($wp_locale->weekday),
                'dayNamesShort'                       => array_values($wp_locale->weekday_abbrev),
                'dayNamesMin'                         => array_values($wp_locale->weekday_initial),
                'dateFormat'                          => WpProQuiz_Helper_Until::convertPHPDateFormatToJS(get_option('date_format', 'm/d/Y')),
                'firstDay'                            => get_option('start_of_week'),
                'isRTL'                               => $isRtl,
                'select2_enabled'                     => learndash_use_select2_lib(),
                'select2_fetch_enabled'               => learndash_use_select2_lib_ajax_fetch(),
            );

            wp_localize_script('wpProQuiz_admin_javascript', 'wpProQuizLocalize', $translation_array);
        }

        $locallize_array = [];
        if ($ld_advanced_decimal_points_limit <= 0) {
            $ld_advanced_decimal_points_limit = 1;
        } else {
            $ld_advanced_decimal_points_limit = "0." . str_pad('1', $ld_advanced_decimal_points_limit, "0", STR_PAD_LEFT); //'0.01'; 
        }

        $variable_decimal_points_limit = 1;
        if ($ld_advanced_variable_decimal_points_limit <= 0) {
            $variable_decimal_points_limit = 1;
        } else {
            $variable_decimal_points_limit = "0." . str_pad('1', $ld_advanced_variable_decimal_points_limit, "0", STR_PAD_LEFT); //'0.01'; 
        }

        $locallize_array['decimal_points_limit'] = $ld_advanced_decimal_points_limit;
        $locallize_array['ld_advanced_variable_decimal_points_limit'] = $ld_advanced_variable_decimal_points_limit;
        $locallize_array['variable_decimal_points_limit'] = $variable_decimal_points_limit;
        $locallize_array['ajax_url'] = admin_url('admin-ajax.php');
        $locallize_array['post_id'] = $post_id;
        $locallize_array['post_type'] = $post_type;
        $locallize_array['question_type']   = get_post_meta($post_id, 'question_type', true);
        if (empty($answer_type)) {
            $answer_type = $locallize_array['question_type'];
        }
        $locallize_array['answer_type']     = $answer_type;
        if ($post_type == 'sfwd-question') {
            $question_pro_id = get_post_meta($post_id, "question_pro_id", true);
            $locallize_array['question_pro_id'] = $question_pro_id;
            if (intval($question_pro_id) > 0) {
                $locallize_array['answer_points_activated'] = $wpdb->get_var("SELECT answer_points_activated FROM " . LDLMS_DB::get_table_name('quiz_question') . " where id='" . $question_pro_id . "'");
            }
        }

        //language vars
        $locallize_array['time_limit_enabled']  = $quiz_time_limit_enabled;
        $locallize_array['timeLimit']           = $quiz_timeLimit;
        $locallize_array['points_label']        = __('Points', 'learndash-advanced-quizzes');
        $locallize_array['question_label']      = __('Question', 'learndash-advanced-quizzes');
        $locallize_array['formula_label']       = __('Formula', 'learndash-advanced-quizzes');
        $locallize_array['variable_label']      = __('Variable', 'learndash-advanced-quizzes');
        $locallize_array['min_label']           = __('Min', 'learndash-advanced-quizzes');
        $locallize_array['max_label']           = __('Max', 'learndash-advanced-quizzes');
        $locallize_array['ad_variable_label']   = __('Add Variable', 'learndash-advanced-quizzes');
        $locallize_array['del_answer_label'] = __('Delete answer', 'learndash-advanced-quizzes');
        $locallize_array['no_duplicate_answer_values_label'] = __('Disable the identical numbers in the variables?', 'learndash-advanced-quizzes');
        $locallize_array['ld_advanced_question_variable_no_duplicate'] = ($ld_advanced_question_variable_no_duplicate == 'yes' ? 'checked' : '');

        $locallize_array['options_label'] = __('Options', 'learndash-advanced-quizzes');
        $locallize_array['answer_label'] = __('Answer', 'learndash-advanced-quizzes');
        $locallize_array['correct_label'] = __('Correct', 'learndash-advanced-quizzes');
        $locallize_array['add_media_label'] = __('Add Media', 'learndash-advanced-quizzes');
        $locallize_array['add_new_answer_label'] = __('Add new answer', 'learndash-advanced-quizzes');
        $locallize_array['short_code_label'] = __('Short Code', 'learndash-advanced-quizzes');
        $locallize_array['ddl_values_label'] = __('Values', 'learndash-advanced-quizzes');
        $locallize_array['add_new_var_label'] = __('Add New Variable', 'learndash-advanced-quizzes');
        $locallize_array['yes_no_swipe_label'] = __('Swipe Question(Y/N)', 'learndash-advanced-quizzes');
        $locallize_array['blank_option_value'] = __('Blank Option on jumbled dropdowns?', 'learndash-advanced-quizzes');
        $locallize_array['question_blank_option_value'] = ($ld_advanced_question_blank_option_value == 'yes' ? 'checked' : '');
        $locallize_array['image_size_note'] = __('<b>Note:</b> Ideal Image dimensions are 510px × 300 for swipe images', 'learndash-advanced-quizzes');
        $locallize_array['do_not_award_points_for_each_usage'] = __('Do not Award Points for each usage', 'learndash-advanced-quizzes');
        wp_localize_script('ld-advanced-quiz-admin-script', 'LDAdvancedQuizVars', $locallize_array);
        wp_enqueue_style('ld-advanced-quiz-admin-style', LEARNDASH_ADVANCEDQUIZ_ASSETS_URL . 'css/ld-advanced-quiz-admin-style.css', [], self::VERSION, null);
        wp_enqueue_style('ld-advanced-quiz-fntawesome',  'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css');
    }

    public function frontend_enqueue_scripts($hook)
    {

        if (is_admin()) {
            return false;
        }
        // For performance reasons , enqueue styles and scripts only on learning pages
        if( function_exists('is_learning') && ! is_learning() ){
            return false;
        }
        
        wp_enqueue_script('jquery-ui-core');
        wp_enqueue_script('ld-advanced-laq_swipe-plain-js', LEARNDASH_ADVANCEDQUIZ_ASSETS_URL . 'js/laq_swipe.js', array('jquery'), self::VERSION, true);
        wp_enqueue_script('ld-advanced-quiz-frontend-script', LEARNDASH_ADVANCEDQUIZ_ASSETS_URL . 'js/ld-advanced-quiz-frontend-script.js', array('jquery'), self::VERSION, true);
        wp_enqueue_style('ld-advanced-quiz-frontend-style', LEARNDASH_ADVANCEDQUIZ_ASSETS_URL . 'css/ld-advanced-quiz-frontend-style.css', [], time(), null);
        wp_enqueue_style('dashicons');

        //For Audio 
        wp_enqueue_style('ld-advanced-quiz-audio-frontend-style', LEARNDASH_ADVANCEDQUIZ_ASSETS_URL . 'css/ld-aqz-audio-public.css', array(), self::VERSION, 'all');
        wp_enqueue_script('ld-aqz-easytimer-script', LEARNDASH_ADVANCEDQUIZ_ASSETS_URL . 'js/easytimer.min.js', array('jquery'), self::VERSION, false);
        wp_enqueue_script('ld-aqz-webaudiorecoder-script', LEARNDASH_ADVANCEDQUIZ_ASSETS_URL . 'js/recorder.js', array('jquery'), self::VERSION, false);
        wp_enqueue_script('ld-aqzapp-script', LEARNDASH_ADVANCEDQUIZ_ASSETS_URL . 'js/app.js', array('jquery'), self::VERSION, false);

        $data = $this->get_localize_data();
        wp_localize_script('ld-aqzapp-script', 'ajax_app', $data);

        global $post;

        $has_ld_advanced_quiz = ((is_page() || is_single()) && ($post->post_type == learndash_get_post_type_slug('quiz') || has_shortcode($post->post_content, 'ld_quiz')));

        /**
         * Filter has_ld_advanced_quiz variable to bypass condition to include LD Advanced Quizzes frontend JS.
         *
         * @param   bool        $has_ld_advanced_quiz   has_ld_advanced_quiz.
         * @param   WP_Post     $post                   The current post object.
         */
        $has_ld_advanced_quiz = apply_filters('ld_aq_has_ld_advanced_quiz', $has_ld_advanced_quiz, $post);

        global $post;
        $quiz_time_limit_enabled = '';
        $quiz_timeLimit = 0;
        $post_id = 0;
        if (isset($post) && isset($post->ID)) {
            $post_id = $post->ID;
        }
        if ($post_id > 0) {
            $quiz_meta = get_post_meta($post_id, '_sfwd-quiz', true);
            if (isset($quiz_meta) && is_array($quiz_meta) && count($quiz_meta) > 0) {
                if ((isset($quiz_meta['sfwd-quiz_quiz_time_limit_enabled'])) && (!empty($quiz_meta['sfwd-quiz_quiz_time_limit_enabled']))) {
                    $quiz_time_limit_enabled = $quiz_meta['sfwd-quiz_quiz_time_limit_enabled'];
                } else {
                    $quiz_time_limit_enabled = '';
                }

                if ((isset($quiz_meta['sfwd-quiz_timeLimit'])) && (!empty($quiz_meta['sfwd-quiz_timeLimit']))) {
                    $quiz_timeLimit = $quiz_meta['sfwd-quiz_timeLimit'];
                } else {
                    $quiz_timeLimit = 0;
                }
            }
        }
        wp_dequeue_script('wpProQuiz_front_javascript');
            wp_deregister_script('wpProQuiz_front_javascript');
        wp_enqueue_script(
            'wpProQuiz_front_javascript',
            LEARNDASH_ADVANCEDQUIZ_ASSETS_URL . 'js/wpProQuiz_front.js',
            array('jquery', 'jquery-ui-sortable'),
            time(), //self::VERSION,
            true
        );
        wp_localize_script(
            'wpProQuiz_front_javascript',
            'WpProQuizGlobal',
            array(
                'ajaxurl'            => str_replace( array( 'http:', 'https:' ), array( '', '' ), admin_url( 'admin-ajax.php' ) ),
                'loadData'           => esc_html__( 'Loading', 'learndash' ),
                // translators: placeholder: question
                'questionNotSolved'  => sprintf( esc_html_x( 'You must answer this %s.', 'placeholder: question', 'learndash' ), learndash_get_custom_label_lower( 'question' ) ),
                // translators: placeholder: questions, quiz.
                'questionsNotSolved' => sprintf( esc_html_x( 'You must answer all %1$s before you can complete the %2$s.', 'placeholder: questions, quiz', 'learndash' ), learndash_get_custom_label_lower( 'questions' ), learndash_get_custom_label_lower( 'quiz' ) ),
                'fieldsNotFilled'    => esc_html__( 'All fields have to be filled.', 'learndash' ),
                'url' => site_url()
            )
        );

           

            $question_time_limit_enabled = get_option("ld_advanced_question_time_limit", '');
            $quiz_disable_question_timer_enabled = ($question_time_limit_enabled == 'yes');
            $ldAdvancedQuizVars = [];
            $disable_question_time_limit = 0;
            if ($quiz_disable_question_timer_enabled) {

                $disable_question_time_limit = get_post_meta($post->ID, '_ld_aq_disable_question_time_limit', true);

                if (empty($disable_question_time_limit)) {
                    $disable_question_time_limit = 0;
                } else {
                    $disable_question_time_limit = 1;
                }
            }

            $retake_quiz_enabled = 0;
            if (class_exists('Learndash_Retake_Quiz')) {
                $retake_quiz_enabled = 1;
            }

            $ldAdvancedQuizVars['retake_quiz_enabled'] = $retake_quiz_enabled;
            $ldAdvancedQuizVars['quiz_disable_question_time_limit'] = $disable_question_time_limit;
            $ldAdvancedQuizVars['is_negative_marking_enabled'] = get_option('ld_retake_negative_marking', 'no') == 'yes';
            $ldAdvancedQuizVars['time_limit_enabled']  = $quiz_time_limit_enabled;
            $ldAdvancedQuizVars['timeLimit']           = $quiz_timeLimit;
            $ldAdvancedQuizVars['blank_option_value'] = __('Blank Option on jumbled dropdowns?', 'learndash-advanced-quizzes');
            wp_localize_script('wpProQuiz_front_javascript', 'LDAdvancedQuizVars', $ldAdvancedQuizVars);

        return;
    }

    /**
     * Add settings link on plugin page
     *
     * @return void
     */
    public function settings_link($links)
    {
        $settings_link = '<a href="admin.php?page=ld-advanced-quiz-options">' . __('Settings', 'learndash-advanced-quizzes') . '</a>';
        array_unshift($links, $settings_link);
        return $links;
    }

    public function get_localize_data()
    {
        $data = array(
            'url'           => esc_url(admin_url('admin-ajax.php')),
            'nonce'         => wp_create_nonce('ajax-nonce'),
            'action'        => 'learndash_upload_audios',
            'duration'      => "",
            'download'      => "",
            'uploadBlob'    => "",
            'workerDir'     => LEARNDASH_ADVANCEDQUIZ_DIR
        );
        return $data;
    }
}

/**
 * Display admin notifications if dependency not found.
 */
function ld_advanced_ready()
{
    if (!is_admin()) {
        return;
    }

    if (!class_exists('LDLMS_DB')) {
        require_once(ABSPATH . 'wp-admin/includes/plugin.php');
        deactivate_plugins(plugin_basename(__FILE__), true);
        $class = 'notice notice-error is-dismissible';
        $message = __('<strong>LearnDash Advanced Quiz</strong> requires <a href="https://www.learndash.com/" target="_blank">LearnDash LMS</a> to be activate.', 'learndash-advanced-quizzes');
        printf('<div id="message" class="%s"> <p>%s</p></div>', $class, $message);
    }
}

function ld_advanced_round_calc_question($post_id, $correct_ans)
{

    $ld_advanced_decimal_points_limit = get_post_meta($post_id, '_ld_advanced_decimal_points_limit', true);

    if (gettype($correct_ans) === 'double') {
        if ($ld_advanced_decimal_points_limit > 0) {
            $correct_ans = number_format($correct_ans, $ld_advanced_decimal_points_limit);
        } else {
            $correct_ans = ($correct_ans);
        }
    }

    return $correct_ans;
}
/**
 * @return Learndash_Advanced_Quiz|bool
 */
function ld_Advanced_Quiz_Main()
{

    if (!class_exists('LDLMS_DB')) {
        add_action('admin_notices', 'ld_advanced_ready');

        return false;
    }



    return Learndash_Advanced_Quiz::instance();
}

add_action('plugins_loaded', 'ld_Advanced_Quiz_Main');

remove_filter('learndash_header_data', 'LearnDash\Admin\QuizBuilderHelpers\get_quiz_data', 100);

/**
 * @return Learndash_Advanced_Quiz|bool
 */
function ld_adv_get_quiz_data($ld_data, $menu_key, $admin_tab_sets)
{

    if (isset($ld_data) && array_key_exists('questions_types_map', $ld_data)) {
        $ld_data['questions_types_map']['kwf_blockly']              = 'kwf_blockly';
        $ld_data['questions_types_map']['kwf_h5p']                  = 'kwf_h5p';
        $ld_data['questions_types_map']['kwf_python']               = 'kwf_python';
        $ld_data['questions_types_map']['laq_jumble_dnd_sentence']  = 'laq_jumble_dnd_sentence';
        $ld_data['questions_types_map']['laq_jumbled_sentence']     = 'laq_jumbled_sentence';
        $ld_data['questions_types_map']['laq_swipe_questions']      = 'laq_swipe_questions';
        $ld_data['questions_types_map']['laq_calculated_formula']   = 'laq_calculated_formula';
        $ld_data['questions_types_map']['laq_audio_questions']      = 'laq_audio_questions';
    }

    if (isset($ld_data) && array_key_exists('outline', $ld_data)) {
        if (is_array($ld_data['outline']) && count($ld_data['outline']) > 0) {

            if (array_key_exists('questions', $ld_data['outline'])) {
                $questions = $ld_data['outline']['questions'];
                for ($i = 0; $i < count($questions); $i++) {
                    $tempanswers = $answers = $questions[$i]['answers'];

                    foreach ($answers as $type => $answer) {
                        if (in_array($type, [ 'kwf_blockly','kwf_h5p', 'kwf_python', 'laq_jumble_dnd_sentence', 'laq_jumbled_sentence', 'laq_swipe_questions', 'laq_audio_questions', 'laq_calculated_formula'])) {
                            for ($j = 0; $j < count($answer); $j++) {                           
                                $answer[$j]['html'] = $answer[$j]['answer'] = __('The Answers can be modified from the question edit page', 'learndash-advanced-quizzes');
                            }

                            $tempanswers[$type] = $answer;
                        }
                    }
                    $questions[$i]['answers'] = $tempanswers;
                }
                $ld_data['outline']['questions'] = $questions;
            }
        }
    }

    return $ld_data;
}

function ld_adv_get_quiz_data_load()
{
    add_filter('learndash_header_data', 'ld_adv_get_quiz_data', 101, 3);
}
add_action('plugins_loaded', 'ld_adv_get_quiz_data_load');


function ld_advq_translations()
{
    //global $l10n;
    load_plugin_textdomain('learndash-advanced-quizzes', FALSE, basename(dirname(__FILE__)) . '/languages/');
}
add_action('init', 'ld_advq_translations');

/**
 * Generate Float Random Number
 *
 * @param float $Min Minimal value
 * @param float $Max Maximal value
 * @param int $round The optional number of decimal digits to round to. default 0 means not round
 * @return float Random float value
 */
function ld_adv_float_rand($min, $max, $round = 0)
{

    $range = $max - $min;
    $num = $min + $range * (mt_rand() / mt_getrandmax());
    $num = round($num, $round);
    return $num;
}
