<?php

/**
 * This file is used to Create the Manage Assignment Reject Button.
 *
 * @package     LearnDash-Manage-assignment
 * @since       1.0.0
 *
 * @package    LearnDash-Manage-assignment
 * @subpackage LearnDash-Manage-assignment/includes
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('LD_Manage_assignment_Reject_button_Class')) {

    /**
     *  LD_Manage_assignment_Reject_button_Class class
     *
     * @since       1.0.0
     */
    class LD_Manage_assignment_Reject_button_Class
    {

        /**
         * add custom field assignment table hook
         */
        public function __construct()
        {
            add_filter('learndash_listing_columns', array($this, 'ldmas_add_reject_column'), 10, 2);
            add_filter('learndash_listing_columns', array($this, 'ldmas_change_status'), 10, 2);
            add_action('learndash_assignment_approved', array($this, 'ldmas_update_post_meta'), 10, 2);
        }

        /**
         * ldmas_update_post_meta
         * check on approve and update assignment is updated on not . 
         * @param [type] $actions
         * @return void
         */
        public function ldmas_update_post_meta($assignment_id)
        {
            $is_assignment_rejected = get_post_meta($assignment_id, 'lmas_assignment_reject', true);
            if ($is_assignment_rejected == '1') {
                update_post_meta($assignment_id, 'lmas_assignment_reject', '0');
            }
        }

        /**
         * add Reject button
         *
         * @param [array] $columns
         * @param [string] $post_type
         * @return $colums
         */
        public function ldmas_add_reject_column($columns, $post_type)
        {

            if ($post_type == 'sfwd-assignment') {
                $columns['Reject_Assignmen'] = array(
                    'label'   => esc_html__('Reject Assignment', 'learnDash-manage-assignment'),
                    'after'   => 'approval_status',
                    'display' => array($this, 'show_column_essay_quiz'),
                );
                return $columns;
            } else {
                return $columns;
            }
        }

        /**
         * Undocumented function
         *
         * @param [type] $columns
         * @param [type] $post_type
         * @return void
         */
        public function ldmas_change_status($columns, $post_type)
        {
            if ($post_type == 'sfwd-assignment') {
                $columns['approval_status'] = array(
                    'label'   => esc_html__('Status / Points', 'learnDash-manage-assignment'),
                    'after'   => 'author',
                    'display' => array($this, 'ldmas_change_status_after_reject'),
                );
                return $columns;
            } else {
                return $columns;
            }
        }

        /**
         * Reject button HTML
         *
         * @return void
         */
        public function show_column_essay_quiz($post_id, $column_meta)
        {
            $check_rejected_status = get_post_meta($post_id, 'lmas_assignment_reject');
            $approval_status_flag  = learndash_is_assignment_approved_by_meta($post_id);
            $user = get_current_user_id();
            if ($approval_status_flag != 1) {
                if ($check_rejected_status) {
                    echo '<button class="small reject_assignment_btn" id="rejected">' . __('Rejected', 'learnDash-manage-assignment') . '</button>';
                } else {
                    echo '<button class="small reject_assignment_btn" id="' . $post_id . '" data-cid="' . $user . '"> ' . __('Reject', 'learnDash-manage-assignment') . ' </button>';
                }
            } else {
                echo '<button disabled> ' . __('Approved', 'learnDash-manage-assignment') . ' </button>';
            }
        }

        /**
         * change status
         * hide points 
         * change approve button 
         * 
         * @param integer $post_id
         * @param array $column_meta
         * @return void
         */
        public function ldmas_change_status_after_reject($post_id = 0, $column_meta = array())
        {
            $post_id = absint($post_id);
            if (!empty($post_id)) {
                $check_rejected_status = get_post_meta($post_id, 'lmas_assignment_reject');

                $lesson_id = intval(get_post_meta($post_id, 'lesson_id', true));
                if (!empty($lesson_id)) {
                    $approval_status_flag = learndash_is_assignment_approved_by_meta($post_id);
                    if (1 == $approval_status_flag) {
                        $approval_status_slug  = 'approved';
                        $approval_status_label = _x('Approved', 'Assignment approval status', 'learnDash-manage-assignment');
                    } else {
                        // error_log('test: ' . var_export($check_rejected_status, true));
                        if (is_array($check_rejected_status) && isset($check_rejected_status[0])) {
                            if (isset($check_rejected_status[0]) && $check_rejected_status[0] != 1) {
                                $approval_status_slug  = 'not_approved';
                                $approval_status_label = _x('Not Approved', 'Assignment approval status', 'learnDash-manage-assignment');
                            } else {
                                error_log('test2: ' . var_export('test cron2', true));
                                $approval_status_slug  = 'not_approved';
                                $approval_status_label = _x('Rejected', 'Assignment approval status', 'learnDash-manage-assignment');
                            }
                        } else {
                            $approval_status_slug  = 'not_approved';
                            $approval_status_label = _x('Not Approved', 'Assignment approval status', 'learnDash-manage-assignment');
                        }
                    }

                    echo '<div class="ld-approval-status">' . sprintf(
                        // translators: placeholder: Status label, Status value.
                        esc_html_x('%1$s: %2$s', 'placeholder: Status label, Status value', 'learnDash-manage-assignment'),
                        '<span class="learndash-listing-row-field-label">' . esc_html__('Status', 'learnDash-manage-assignment') . '</span>',
                        esc_html($approval_status_label)
                    ) . '</div>';

                    echo '<div class="ld-approval-points">';
                    if (learndash_assignment_is_points_enabled($post_id)) {
                        $max_points = 0;
                        $max_points = learndash_get_setting($lesson_id, 'lesson_assignment_points_amount');

                        $current_points = get_post_meta($post_id, 'points', true);
                        if (1 != $approval_status_flag) {

                            $points_label = '<label class="learndash-listing-row-field-label" for="assignment_points_' . absint($post_id) . '">' . esc_html__('Points', 'learnDash-manage-assignment') . '</label>';
                            $points_input = '<input id="assignment_points_' . absint($post_id) . '" class="small-text learndash-award-points" type="number" value="' . absint($current_points) . '" max="' . absint($max_points) . '" min="0" step="1" name="assignment_points[' . absint($post_id) . ']" />';
                            echo sprintf(
                                // translators: placeholders: Points label, points input, maximum points.
                                esc_html_x('%1$s: %2$s / %3$d', 'placeholders: Points label, points input, maximum points', 'learnDash-manage-assignment'),
                                $points_label, //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                $points_input, //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                absint($max_points)
                            );
                        } else {
                            // if( $check_rejected_status[0] != 1 ){

                            $points_field = '<span class="learndash-listing-row-field-label">' . esc_html__('Points', 'learnDash-manage-assignment') . '</span>';
                            echo sprintf(
                                // translators: placeholders: Points label, current points, maximum points.
                                esc_html_x('%1$s: %2$d / %3$d', 'placeholders: Points label, points input, maximum points', 'learnDash-manage-assignment'),
                                $points_field, //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                absint($current_points),
                                absint($max_points)
                            );
                            // }
                        }
                    } else {
                        echo sprintf(
                            // translators: placeholder: Points label.
                            esc_html_x('%s: Not Enabled', 'placeholder: Points label', 'learnDash-manage-assignment'),
                            '<span class="learndash-listing-row-field-label">' . esc_html__('Points', 'learnDash-manage-assignment') . '</span>'
                        );
                    }
                    echo '</div>';

                    if (1 != $approval_status_flag) {


?>
                        <div class="ld-approval-action">
                            <button id="assignment_approve_<?php echo absint($post_id); ?>" class="small assignment_approve_single"><?php esc_html_e('approve', 'learnDash-manage-assignment'); ?></button>
                        </div>

<?php


                    }
                }
            }
        }
    }

    new LD_Manage_assignment_Reject_button_Class();
}
