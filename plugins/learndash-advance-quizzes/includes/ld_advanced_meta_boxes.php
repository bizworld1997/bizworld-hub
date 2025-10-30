<?php

/**
 * Abort if this file is accessed directly.
 */

if (!defined('ABSPATH')) {
    exit;
}

class Ld_Advanced_Meta_Boxes
{

    /**
     * Constructor.
     */
    public function __construct()
    {
        $is_negative_marking_allowed = get_option("ld_retake_negative_marking", true);
        $is_positive_marking_allowed = get_option("ld_retake_positive_marking", true);
        $ld_advanced_question_time_limit = get_option("ld_advanced_question_time_limit", true);
        $ld_advanced_save_resume_quiz = get_option("ld_advanced_save_resume_quiz", true);

        if (trim($is_positive_marking_allowed) == 'yes' || trim($is_negative_marking_allowed) == 'yes' || trim($ld_advanced_question_time_limit) == 'yes' || trim($ld_advanced_save_resume_quiz) == 'yes') {
            add_action('add_meta_boxes', array($this, 'ld_advanced_register_meta_boxes'));
            add_action('save_post', [$this, 'ld_advanced_save_meta_box']);
        }

        add_action('add_meta_boxes', array($this, 'ld_advanced_register_calculated_question_meta_boxes'));
        add_action('add_meta_boxes', array($this, 'ld_advanced_register_quiz_negative_meta_boxes'));
        add_action('add_meta_boxes', array($this, 'ld_advanced_register_quiz_positive_meta_boxes'));
        add_action('save_post', [$this, 'ld_advanced_save_calculated_question_meta_box']);

        //speak question
        add_action('add_meta_boxes', array($this, 'add_speak_question_meta_box'));
        add_action('save_post', [$this, 'save_speak_question_meta_box']);
    }

    /* *** speak question *** */

    /**
     * Add the speak question meta box
     *
     * @since V2
     */

    public function add_speak_question_meta_box() {
        add_meta_box(
            'speak_question_meta_box', // id
            __('Speak Question', 'learndash-advanced-quizzes'), // title
            [$this, 'show_speak_question_meta_box'], // callback
            'sfwd-question', // on question admin screen only
            'side', // context
            'high' // priority
        );
    }

    /**
     * Show the meta box
     *
     * @since V2
     */

    public function show_speak_question_meta_box($post) {

        $speak_question = get_post_meta($post->ID, 'speak_question', true); ?>

        <input type="checkbox" name="speak_question" <?php echo checked($speak_question, 'on', false) ?> >

        <?php
        
        _e('Enable speak question', 'learndash-advanced-quizzes');

    }

    /**
     * Save the meta box
     *
     * @since V2
     */

    public function save_speak_question_meta_box($post_id) {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;

        if (isset($_POST['speak_question'])) {
            update_post_meta($post_id, 'speak_question', $_POST['speak_question']);
        } else {
            delete_post_meta($post_id, 'speak_question');
        }
    }

    /**
     * Register Meta Box
     */
    public function ld_advanced_register_quiz_negative_meta_boxes()
    {
        add_meta_box('ld-advanced-quiz-negative-meta-box', esc_html__('Negative Markings', 'learndash-advanced-quizzes'), [$this, 'ld_advanced_quiz_negative_meta_boxe'], 'sfwd-quiz', 'side', 'high');
    }

    /**
     * Register Meta Box
     */
    public function ld_advanced_register_quiz_positive_meta_boxes()
    {
        add_meta_box('ld-advanced-quiz-positive-meta-box', esc_html__('Positive Markings', 'learndash-advanced-quizzes'), [$this, 'ld_advanced_quiz_postive_meta_boxe'], 'sfwd-quiz', 'side', 'high');
    }

    /**
     * Register Meta Box
     */
    public function ld_advanced_register_calculated_question_meta_boxes()
    {
        add_meta_box('ld-advanced-calculated-question-meta-box', esc_html__('Calculated Question', 'learndash-advanced-quizzes'), [$this, 'ld_advanced_box_calculated_question'], 'sfwd-question', 'side', 'high');
    }

    /**
     * Save meta box content.
     *
     * @param int $post_id Post ID
     */
    public function ld_advanced_save_calculated_question_meta_box($post_id)
    {

        $post_type = get_post_type($post_id);
        if ($post_type === 'sfwd-quiz') {
            if (isset($_POST['ld_retake_global_negative_points'])) {
                $is_negative_marking_allowed = get_option("ld_retake_negative_marking", true);
                if (trim($is_negative_marking_allowed) == 'yes' && isset($_POST['ld_retake_global_negative_points'])) {
                    $ld_retake_global_negative_points = $_POST['ld_retake_global_negative_points'];
                    update_post_meta($post_id, '_ld_retake_global_negative_points', $ld_retake_global_negative_points);
                }
            }
            if (isset($_POST['ld_retake_global_positive_points'])) {
                $is_positive_marking_allowed = get_option("ld_retake_positive_marking", true);
                if (trim($is_positive_marking_allowed) == 'yes' && isset($_POST['ld_retake_global_positive_points'])) {
                    $ld_retake_global_positive_points = $_POST['ld_retake_global_positive_points'];
                    update_post_meta($post_id, '_ld_retake_global_positive_points', $ld_retake_global_positive_points);
                }
            }
        }
        if ($post_type === 'sfwd-question') {
            if (isset($_POST['ld_advanced_decimal_points_limit'])) {
                $ld_advanced_decimal_points_limit = absint($_POST['ld_advanced_decimal_points_limit']);
                update_post_meta($post_id, '_ld_advanced_decimal_points_limit', $ld_advanced_decimal_points_limit);

                $ld_advanced_variable_decimal_points_limit = absint($_POST['ld_advanced_variable_decimal_points_limit']);
                update_post_meta($post_id, '_ld_advanced_variable_decimal_points_limit', $ld_advanced_variable_decimal_points_limit);
            }
        }
    }

    /**
     * Save meta box content.
     *
     * @param int $post_id Post ID
     */
    public function ld_advanced_save_meta_box($post_id)
    {
        $is_negative_marking_allowed = get_option("ld_retake_negative_marking", true);
        $ld_advanced_question_time_limit = get_option("ld_advanced_question_time_limit", true);
        $ld_advanced_save_resume_quiz = get_option("ld_advanced_save_resume_quiz", true);

        $post_tvp = get_post_type($post_id);
        if (trim($post_tvp) == 'sfwd-question') {
            if (trim($is_negative_marking_allowed) == 'yes' && isset($_POST['ld_retake_negative_points'])) {
                $ld_retake_negative_points = $_POST['ld_retake_negative_points'];
                update_post_meta($post_id, '_ld_retake_negative_points', $ld_retake_negative_points);
            }
            // if( trim( $is_positive_marking_allowed ) == 'yes' && isset($_POST['ld_retake_positive_points']) ) {
            //     $ld_retake_positive_points = $_POST['ld_retake_positive_points'];
            //     update_post_meta( $post_id, '_ld_retake_positive_points', $ld_retake_positive_points );
            // }
            if( trim( $ld_advanced_question_time_limit ) == 'yes' && isset($_POST['ld_advanced_time_limit']) ) {
                $ld_advanced_time_limit = $_POST['ld_advanced_time_limit'];
                update_post_meta( $post_id, '_ld_advanced_time_limit', $ld_advanced_time_limit );
            }
        }

        $post_tvp = get_post_type($post_id);
        if (trim($post_tvp) == 'sfwd-quiz') {
            if (trim($ld_advanced_save_resume_quiz) == 'yes') {
                $ld_advanced_save_resume_quiz_value = isset($_POST['ld_advanced_save_resume_quiz_value']) ? $_POST['ld_advanced_save_resume_quiz_value'] : '';
                update_post_meta($post_id, '_ld_advanced_save_resume_quiz_value', $ld_advanced_save_resume_quiz_value);
            }

            $show_disable_question_timer_option = ($ld_advanced_question_time_limit == 'yes');

            if ($show_disable_question_timer_option) {
                $disable_question_time_limit = isset($_POST['ld_aq_disable_question_time_limit']) ? absint($_POST['ld_aq_disable_question_time_limit']) : 0;
                $global_question_time_limit = isset($_POST['ld_aq_global_question_time_limit']) ? absint($_POST['ld_aq_global_question_time_limit']) : 0;
                update_post_meta($post_id, '_ld_aq_disable_question_time_limit', $disable_question_time_limit);
                update_post_meta($post_id, '_ld_aq_global_question_time_limit', $global_question_time_limit);
                
            }
        }
    }

    /**
     * Register Meta Box
     */
    public function ld_advanced_register_meta_boxes()
    {

        $is_negative_marking_allowed = get_option("ld_retake_negative_marking", '');
        $is_positive_marking_allowed = get_option("ld_retake_positive_marking", '');
        $ld_advanced_question_time_limit = get_option("ld_advanced_question_time_limit", '');
        $ld_advanced_save_resume_quiz = get_option("ld_advanced_save_resume_quiz", '');

        if ($is_positive_marking_allowed == 'yes' || $is_negative_marking_allowed == 'yes' || $ld_advanced_question_time_limit == 'yes') {
            add_meta_box('ld-advanced-question-meta-box', esc_html__('Advance Quiz', 'learndash-advanced-quizzes'), [$this, 'ld_advanced_define_quiz_props'], 'sfwd-question', 'side', 'high');
        }

        $show_disable_question_timer_option = ($ld_advanced_question_time_limit == 'yes');

        if ($ld_advanced_save_resume_quiz == 'yes' || $show_disable_question_timer_option) {
            add_meta_box('ld-advanced-question-meta-box', esc_html__('Advance Quiz', 'learndash-advanced-quizzes'), [$this, 'ld_advanced_box_save_resume'], 'sfwd-quiz', 'side', 'high');
        }
    }

    /**
     * show form on calculated questions
     *
     * @param $meta_id
     */
    public function ld_advanced_quiz_negative_meta_boxe($meta_id)
    {
        $is_negative_marking_allowed = get_option("ld_retake_negative_marking", true);
        $ld_advanced_question_time_limit = get_option("ld_advanced_question_time_limit", true);

        echo '<table width="100%">';
        if (trim($is_negative_marking_allowed) == 'yes') {
            $post_id = isset($_GET['post']) ? $_GET['post'] : 0;
            $step = apply_filters('ld_aq_global_negative_marking_decimal_places', 0.01, $post_id);
            $ld_retake_global_negative_points = get_post_meta($post_id, '_ld_retake_global_negative_points', true);
            if (empty($ld_retake_global_negative_points)) {
                $ld_retake_global_negative_points = 0;
            }

            echo '<tr><td>' . __('Global Negative Points', 'learndash-advanced-quizzes') . '</td></tr>';
            echo '<tr><td><input type="number" id="ld_retake_global_negative_points" step="' . $step . '" name="ld_retake_global_negative_points" min="0" value="' . $ld_retake_global_negative_points . '"></td></tr>';
            echo '<tr><td>' . esc_html__('These points will be deducted for every quiz question if there is no negative point value set in the question.', 'learndash-advanced-quizzes') . '</td></tr>';
            echo '<tr><td>&nbsp;</td></tr>';
        }
        echo '</table>';
    }

    /**
     * show form on calculated questions
     *
     * @param $meta_id
     */
    public function ld_advanced_quiz_postive_meta_boxe($meta_id)
    {
        $is_positive_marking_allowed = get_option("ld_retake_positive_marking", true);

        echo '<table width="100%">';
        if (trim($is_positive_marking_allowed) == 'yes') {
            $post_id = isset($_GET['post']) ? $_GET['post'] : 0;
            $step = apply_filters('ld_aq_global_positive_marking_decimal_places', 0.01, $post_id);
            $ld_retake_global_positive_points = get_post_meta($post_id, '_ld_retake_global_positive_points', true);
            if (empty($ld_retake_global_positive_points)) {
                $ld_retake_global_positive_points = 1;
            }

            echo '<tr><td>' . __('Global positive Points', 'learndash-advanced-quizzes') . '</td></tr>';
            echo '<tr><td><input type="number" id="ld_retake_global_positive_points" step="' . $step . '" name="ld_retake_global_positive_points" min="0" value="' . $ld_retake_global_positive_points . '"></td></tr>';
            echo '<tr><td>' . esc_html__('These points will be addition for every quiz question if there is positive point value set in the question.', 'learndash-advanced-quizzes') . '</td></tr>';
            echo '<tr><td>&nbsp;</td></tr>';
        }
        echo '</table>';
    }

    /**
     * show form on calculated questions
     *
     * @param $meta_id
     */
    public function ld_advanced_box_calculated_question($meta_id)
    {
        $post_id = isset($_GET['post']) ? $_GET['post'] : 0;
        $ld_advanced_decimal_points_limit = absint(get_post_meta($post_id, '_ld_advanced_decimal_points_limit', true));
        $ld_advanced_variable_decimal_points_limit = absint(get_post_meta($post_id, '_ld_advanced_variable_decimal_points_limit', true));
        if (empty($ld_advanced_variable_decimal_points_limit)) {
            $ld_advanced_variable_decimal_points_limit = 0;
        }
        ?>

<p class="post-attributes-label-wrapper menu-order-label-wrapper"><label class="post-attributes-label" for="menu_order"><?php _e('Decimal Points', 'learndash-advanced-quizzes');?></label>
</p>
<input type="number" id="ld_advanced_decimal_points_limit" name="ld_advanced_decimal_points_limit" min="0" value="<?php echo $ld_advanced_decimal_points_limit; ?>">
<p class="descripton" id="ld_advanced_decimal_points_limit_notice">
    <?php esc_html_e('Specify how many decimal points are allowed, keep it blank or set to zero to allow whole numbers only', 'learndash-advanced-quizzes');?>
</p>

<p class="post-attributes-label-wrapper menu-order-label-wrapper">
    <label class="post-attributes-label"
        for="menu_order"><?php _e('Variable decimal places', 'learndash-advanced-quizzes');?></label>
</p>
<input type="number" id="ld_advanced_variable_decimal_points_limit" name="ld_advanced_variable_decimal_points_limit"
    min="0" value="<?php echo $ld_advanced_variable_decimal_points_limit; ?>">
<p class="descripton" id="ld_advanced_variable_decimal_points_limit_notice">
    <?php esc_html_e('Specify how many decimal points are allowed on the variables, keep it blank or set to zero to allow whole numbers only', 'learndash-advanced-quizzes');?>
</p>
<?php
}

    /**
     * show form on product post
     *
     * @param $meta_id
     */
    public function ld_advanced_box_save_resume($meta_id)
    {

        $ld_advanced_save_resume_quiz = get_option("ld_advanced_save_resume_quiz", true);

        if (trim($ld_advanced_save_resume_quiz) == 'yes') {
            $post_id = isset($_GET['post']) ? $_GET['post'] : 0;
            $ld_advanced_save_resume_quiz_value = get_post_meta($post_id, '_ld_advanced_save_resume_quiz_value', true);
            if (empty($ld_advanced_save_resume_quiz_value)) {
                $ld_advanced_save_resume_quiz_value = 0;
            }
            ?>
		<div class="components-panel__row">
		    <div class="components-base-control">
		        <div class="components-base-control__field">
		            <label class="components-base-control__label"
		                for="ld_advanced_save_resume_quiz_value"><?php _e('Resume Quiz Limit', 'learndash-advanced-quizzes');?></label>
		            <input type="number" id="ld_advanced_save_resume_quiz_value" name="ld_advanced_save_resume_quiz_value"
		                min="0" size="6" value="<?php echo intval($ld_advanced_save_resume_quiz_value); ?>">
		            <?php _e('times', 'learndash-advanced-quizzes');?>
		        </div>
		        <br>
		        <p class="description">
		            <?php esc_html_e('This limit will be applied to users who save/resumes a quiz.', 'learndash-advanced-quizzes');?>
		        </p>
		    </div>
		</div>

	        <?php
}

        $question_time_limit_enabled = get_option("ld_advanced_question_time_limit", '');
        $show_disable_question_timer_option = ($question_time_limit_enabled == 'yes');

        if ($show_disable_question_timer_option) {

            $post_id = isset($_GET['post']) ? absint($_GET['post']) : 0;

            if (!empty($post_id)) {

                $disable_question_time_limit = get_post_meta($post_id, '_ld_aq_disable_question_time_limit', true);
                $global_question_time_limit = get_post_meta($post_id, '_ld_aq_global_question_time_limit', true);

                if (empty($disable_question_time_limit)) {
                    $disable_question_time_limit = 0;
                } else {
                    $disable_question_time_limit = 1;
                }
                ?>
		<?php if ($ld_advanced_save_resume_quiz == 'yes'): ?>
		<hr>
		<?php endif;?>
		<div class="components-panel__row">
		    <div class="components-base-control">
		        <div class="components-base-control__field">
		            <label class="components-base-control__label"
		                for="ld_aq_disable_question_time_limit"><?php _e('Disable Question Time Limit', 'learndash-advanced-quizzes');?></label>
		            <input type="checkbox" id="ld_aq_disable_question_time_limit" name="ld_aq_disable_question_time_limit"
		                value="1" <?php checked(1, $disable_question_time_limit);?>>
		        </div>
		        <br>
		        <p class="description">
		            <?php esc_html_e('Disable different time limit for each question for this quiz', 'learndash-advanced-quizzes');?>
		        </p>
                <br>
                <div class="components-base-control__field">
		            <label class="components-base-control__label"
		                for="ld_aq_global_question_time_limit"><?php _e('Global Question Time Limit <br> ( In Seconds )', 'learndash-advanced-quizzes');?></label>
		            <input type="number" id="ld_aq_global_question_time_limit" name="ld_aq_global_question_time_limit"
		                value="<?php echo $global_question_time_limit ;?>" >
		        </div>
		    </div>
		</div>
		<?php
}
        }
    }

    /**
     * show form on product post
     *
     * @param $meta_id
     */
    public function ld_advanced_define_quiz_props($meta_id)
    {
        $is_negative_marking_allowed = get_option("ld_retake_negative_marking", true);
        $is_positive_marking_allowed = get_option("ld_retake_positive_marking", true);
        $ld_advanced_question_time_limit = get_option("ld_advanced_question_time_limit", true);

        echo '<table width="100%">';
        if (trim($is_negative_marking_allowed) == 'yes') {
            $post_id = isset($_GET['post']) ? $_GET['post'] : 0;
            $step = apply_filters('ld_aq_negative_marking_decimal_places', 0.01, $post_id);
            $ld_retake_negative_points = get_post_meta($post_id, '_ld_retake_negative_points', true);
            if (empty($ld_retake_negative_points)) {
                $ld_retake_negative_points = 0;
            }

            echo '<tr><td>' . __('Negative Points', 'learndash-advanced-quizzes') . '</td></tr>';
            echo '<tr><td><input type="number" id="ld_retake_negative_points" step="' . $step . '" name="ld_retake_negative_points" min="0" value="' . $ld_retake_negative_points . '"></td></tr>';
            echo '<tr><td>' . esc_html__('This points will be deducted, only if the user closes the question in-correctly.', 'learndash-advanced-quizzes') . '</td></tr>';
            echo '<tr><td>&nbsp;</td></tr>';
        }

        // if( trim( $is_positive_marking_allowed ) == 'yes' ) {
        //     $post_id = isset( $_GET['post'] ) ? $_GET['post'] : 0;
        //     $step = apply_filters('ld_aq_positive_marking_decimal_places', 1, $post_id);
        //     $ld_retake_positive_points = get_post_meta( $post_id, '_ld_retake_positive_points', true );
        //     if( empty( $ld_retake_positive_points ) ) {
        //         $ld_retake_positive_points = 0;
        //     }

        //     echo '<tr><td>'.__('Positive Points', 'learndash-advanced-quizzes').'</td></tr>';
        //     echo '<tr><td><input type="number" id="ld_retake_positive_points" step="'.$step.'" name="ld_retake_positive_points" min="0" value="'.$ld_retake_positive_points.'"></td></tr>';
        //     echo '<tr><td>'.esc_html__( 'This points will be additon, only if the user attempt the question correctly.', 'learndash-advanced-quizzes' ).'</td></tr>';
        //     echo '<tr><td>&nbsp;</td></tr>';
        // }

        if (trim($ld_advanced_question_time_limit) == 'yes') {
            $post_id = isset($_GET['post']) ? $_GET['post'] : 0;
            $ld_advanced_time_limit = get_post_meta($post_id, '_ld_advanced_time_limit', true);
            if (empty($ld_advanced_time_limit)) {
                $ld_advanced_time_limit = 0;
            }

            echo '<tr><td>' . __('Time Limit', 'learndash-advanced-quizzes') . '</td></tr>';
            echo '<tr><td><input type="number" id="ld_advanced_time_limit" name="ld_advanced_time_limit" min="0" value="' . intval($ld_advanced_time_limit) . '"> ' . __('seconds', 'learndash-advanced-quizzes') . '</td></tr>';
            echo '<tr><td>' . esc_html__('This time limit will be applied to individual question only.', 'learndash-advanced-quizzes') . '</td></tr>';
        }

        echo '</table>';
    }
}

new Ld_Advanced_Meta_Boxes();