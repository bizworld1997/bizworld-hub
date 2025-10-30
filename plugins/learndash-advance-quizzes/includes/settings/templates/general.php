<?php
/**
 * Abort if this file is accessed directly.
 */
if (!defined('ABSPATH')) {
    exit;
}

$ld_advanced_question_time_limit = get_option('ld_advanced_question_time_limit', '');
$ld_retake_negative_marking = get_option('ld_retake_negative_marking', '');
$ld_aq_unanswered_negative_marking = get_option('ld_aq_unanswered_negative_marking', 'yes');
$ld_retake_positive_marking = get_option('ld_retake_positive_marking', '');
$ld_aq_unanswered_postive_marking = get_option('ld_aq_unanswered_postive_marking', 'yes');
$ld_advanced_save_resume_quiz = get_option('ld_advanced_save_resume_quiz', '');
$ld_advanced_save_as_next = get_option('ld_advanced_save_as_next', '');
$ld_advanced_enable_swipe_controls = get_option('ld_advanced_enable_swipe_controls', '');
$ld_aq_keep_finished_history = get_option('ld_aq_keep_finished_history', '');
$ld_aq_enable_debug_log = get_option('ld_aq_enable_debug_log', '');
?>
<div id="general_settings" class="cs_ld_tabs ld-advance-gen-tab">
    <form method="post">
        <h2><?php _e('General Settings', 'learndash-advanced-quizzes');?></h2>
        <table class="setting-table-wrapper" width="95%" cellpadding="5" cellspacing="5">
            <tbody>
                <tr>
                    <td class="qst-mrk-tbl">
                        <?php _e('Allow negative marking?', 'learndash-advanced-quizzes');?>
                        <i class="fas fa-question"></i>
                    </td>
                    <td>
                        <label for="ld_retake_negative_marking">
                            <input type="checkbox" id="ld_retake_negative_marking" value="yes"
                                <?php echo $ld_retake_negative_marking == "yes" ? 'checked' : ''; ?>
                                name="ld_retake_negative_marking" />&nbsp;<?php _e('Yes', 'learndash-advanced-quizzes');?>
                        </label>
                        <p class="description" style="font-weight: normal;">
                            <?php _e('If this option is selected then a negative points field will be displayed against each question. User will get the negative points if they attempt a question incorrectly.', 'learndash-advanced-quizzes');?>
                        </p>
                    </td>
                </tr>
                <?php if ($ld_retake_negative_marking === 'yes'): ?>
                <tr>
                    <td class="qst-mrk-tbl">
                        <?php _e('Allow negative marking for unanswered questions?', 'learndash-advanced-quizzes');?>
                        <i class="fas fa-question"></i>
                    </td>
                    <td>
                        <label for="ld_aq_unanswered_negative_marking">
                            <input type="checkbox" id="ld_aq_unanswered_negative_marking" value="yes" <?php checked($ld_aq_unanswered_negative_marking === 'yes', true);?> name="ld_aq_unanswered_negative_marking" />&nbsp;<?php _e('Yes', 'learndash-advanced-quizzes');?>
                        </label>
                        <p class="description" style="font-weight: normal;">
                            <?php _e('By default, negative marking works only for incorrectly answered questions, check this option to allow negative marking for unanswered questions as well.', 'learndash-advanced-quizzes');?>
                        </p>
                    </td>
                </tr>
                <?php endif;?>
                <tr>
                    <td class="qst-mrk-tbl">
                        <?php _e('Allow positive marking?', 'learndash-advanced-quizzes');?>
                        <i class="fas fa-question"></i>
                    </td>
                    <td>
                        <label for="ld_retake_positive_marking">
                           <input type="checkbox" id="ld_retake_positive_marking" value="yes" <?php echo $ld_retake_positive_marking == "yes" ? 'checked' : ''; ?> name="ld_retake_positive_marking" />&nbsp;<?php _e('Yes', 'learndash-advanced-quizzes');?>
                        </label>
                        <p class="description" style="font-weight: normal;">
                            <?php _e('If this option is selected then a positive points field will be displayed against each question. User will get the positive points if they attempt a question correctly.', 'learndash-advanced-quizzes');?>
                        </p>
                    </td>
                </tr>
                <!-- <?php if ($ld_retake_positive_marking === 'yes'): ?>
                <tr>
                    <td align="left" valign="top">
                        <?php _e('Allow positive marking for unanswered questions?', 'learndash-advanced-quizzes');?>
                    </td>
                    <td align="left">
                        <label for="ld_aq_unanswered_postive_marking">
                           <input type="checkbox" id="ld_aq_unanswered_postive_marking" value="yes" <?php checked($ld_aq_unanswered_postive_marking === 'yes', true);?> name="ld_aq_unanswered_postive_marking" />&nbsp;<?php _e('Yes', 'learndash-advanced-quizzes');?>
                        </label>
                        <p class="description" style="font-weight: normal;">
                            <?php _e('By default, positive marking works only for correctly answered questions, check this option to allow positive marking for unanswered questions as well.', 'learndash-advanced-quizzes');?>
                        </p>
                    </td>
                </tr>
                <?php endif;?> -->
                <tr>
                    <td class="qst-mrk-tbl">
                        <?php _e('Different time limits for each question?', 'learndash-advanced-quizzes');?>
                        <i class="fas fa-question"></i>
                    </td>
                    <td>
                        <label for="ld_advanced_question_time_limit">
                            <input type="checkbox" id="ld_advanced_question_time_limit" value="yes" <?php echo $ld_advanced_question_time_limit == "yes" ? 'checked' : ''; ?> name="ld_advanced_question_time_limit" />&nbsp;<?php _e('Yes', 'learndash-advanced-quizzes');?>
                        </label>
                        <p class="description" style="font-weight: normal;">
                            <?php _e('If this option is selected then a question timer field will be displayed against each question. This option will allow you to set different time (in seconds) for each question.', 'learndash-advanced-quizzes');?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <td class="qst-mrk-tbl">
                        <?php _e('Allow Save/Resume Quiz?', 'learndash-advanced-quizzes');?>
                        <i class="fas fa-question"></i>
                    </td>
                    <td>
                        <label for="ld_advanced_save_resume_quiz">
                            <input type="checkbox" id="ld_advanced_save_resume_quiz" value="yes"
                                <?php echo $ld_advanced_save_resume_quiz == "yes" ? 'checked' : ''; ?>
                                name="ld_advanced_save_resume_quiz" />&nbsp;<?php _e('Yes', 'learndash-advanced-quizzes');?>
                        </label>
                        <p class="description" style="font-weight: normal;">
                            <?php echo sprintf(__('Check this to enable Save/Resume %s.', 'learndash-advanced-quizzes'), learndash_get_custom_label_lower('quizzes')); ?>
                        </p>
                    </td>
                </tr>
                <?php if ($ld_advanced_save_resume_quiz == "yes") {?>
                <tr>
                    <td class="qst-mrk-tbl">
                        <?php _e('Next Button as Save Button?', 'learndash-advanced-quizzes');?>
                        <i class="fas fa-question"></i>
                    </td>
                    <td>
                        <label for="ld_advanced_save_as_next">
                            <input type="checkbox" id="ld_advanced_save_as_next" value="yes"
                                <?php echo $ld_advanced_save_as_next == "yes" ? 'checked' : ''; ?>
                                name="ld_advanced_save_as_next" />&nbsp;<?php _e('Yes', 'learndash-advanced-quizzes');?>
                        </label>
                        <p class="description" style="font-weight: normal;">
                            <?php echo sprintf(__('Replace "Next" button with "Save & Next", this allows users to auto-save %s before moving to next %s.', 'learndash-advanced-quizzes'), learndash_get_custom_label_lower('quiz'), learndash_get_custom_label_lower('question')); ?>
                        </p>
                    </td>
                </tr>
                <?php }?>
                <tr>
                    <td class="qst-mrk-tbl">
                        <?php _e('Enable controls in swipe questions?', 'learndash-advanced-quizzes');?>
                        <i class="fas fa-question"></i>
                    </td>
                    <td>
                        <label for="ld_advanced_enable_swipe_controls">
                            <input type="checkbox" id="ld_advanced_enable_swipe_controls" value="yes"
                                <?php echo $ld_advanced_enable_swipe_controls == "yes" ? 'checked' : ''; ?>
                                name="ld_advanced_enable_swipe_controls" />&nbsp;<?php _e('Yes', 'learndash-advanced-quizzes');?>
                        </label>
                        <p class="description" style="font-weight: normal;">
                            <?php echo sprintf(__('If this option is selected, it will show the control buttons in swipe %s.', 'learndash-advanced-quizzes'), learndash_get_custom_label_lower('questions')); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <td class="qst-mrk-tbl">
                        <?php _e('"Resume" button on unfinished quizzes only', 'learndash-advanced-quizzes');?>
                        <i class="fas fa-question"></i>
                    </td>
                    <td>
                        <label for="ld_advanced_enable_swipe_controls">
                            <input type="checkbox" id="ld_aq_keep_finished_history" name="ld_aq_keep_finished_history"
                                value="yes"
                                <?php checked(true, $ld_aq_keep_finished_history === 'yes', true);?> />&nbsp;<?php _e('Yes', 'learndash-advanced-quizzes');?>
                        </label>
                        <p class="description" style="font-weight: normal;">
                            <?php echo sprintf(__('By default "Resume" button is displayed even after user has finished a %s and restart it, enable this option to display "Resume" button on unfinished/partially completed %s only.', 'learndash-advanced-quizzes'), learndash_get_custom_label_lower('quiz'), learndash_get_custom_label_lower('quizzes')); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <td class="qst-mrk-tbl">
                        <?php _e('Enable Debug Logs', 'learndash-advanced-quizzes');?>
                        <i class="fas fa-question"></i>
                    </td>
                    <td>
                        <label for="ld_advanced_enable_swipe_controls">
                            <input type="checkbox" id="ld_aq_enable_debug_log" name="ld_aq_enable_debug_log"
                                value="yes"
                                <?php checked(true, $ld_aq_enable_debug_log === 'yes', true);?> />&nbsp;<?php _e('Yes', 'learndash-advanced-quizzes');?>
                        </label>
                        <p class="description" style="font-weight: normal;">
                            <?php echo sprintf(__('This option enable tab for debug log and system information', 'learndash-advanced-quizzes'), learndash_get_custom_label_lower('quiz'), learndash_get_custom_label_lower('quizzes')); ?>
                        </p>
                    </td>
                </tr>
            </tbody>
        </table>
        <p class="submit"><input type="submit" class="button-primary"
                value="<?php _e('Update Settings', 'learndash-advanced-quizzes');?>"></p>
        <?php wp_nonce_field('laq_settings', 'laq_settings_field');?>
    </form>
</div>