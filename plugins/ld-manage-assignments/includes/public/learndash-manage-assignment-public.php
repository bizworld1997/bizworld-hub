<?php

/**
 * This file is used Manage Reject Button on the fronend.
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

if (!class_exists('LD_Manage_assignment_frontend')) {

    /**
     *  LD_Manage_assignment_frontend class
     *
     * @since       1.0.0
     */
    class LD_Manage_assignment_frontend
    {

        /**
         * frontend hook
         */
        public function __construct()
        {
            add_filter('learndash_alert_message', array($this, 'ldmas_alert_message'), 10, 3);
            add_filter('learndash-assignment-list-columns-content', array($this, 'ldmas_status_message'));
            // add_action( 'learndash-assignment-alerts-before', array( $this, 'ldmas_upload_limits' ), 10, 3 );
            // add_action( 'learndash-assignment-list-table-header-after', array( $this, 'ldmas_assignment_table_heading' ), 10, 3 );

        }

        /**
         * Change status 
         *
         * @param array $row_columns
         * @return array $row_columns
         */
        public function ldmas_status_message($row_columns)
        {
            //getting unique file name 
            $comment = $row_columns['comments'];
            $mix = explode('/assignment/', $comment);
            $raw = explode('/#', $mix[1]);
            $raw = explode('-', $raw[0]);
            $assignment_filename = $raw[0];

            global $wpdb;
            $assignment_id = $wpdb->get_col("select ID from $wpdb->posts where post_title LIKE '" . $assignment_filename . "%' ");

            if (isset($assignment_id) && !empty($assignment_id)) {
                $check_reject          =  get_post_meta($assignment_id[0], 'lmas_assignment_reject', true);
                $approval_status_flag  = learndash_is_assignment_approved_by_meta($assignment_id[0]);
                if ($check_reject === '1' &&  $approval_status_flag != '1') {
                    $get_post       = get_post();
                    $status = '<span class="ld-status ld-status-waiting ld-tertiary-background">
                    <span class="ld-icon ld-icon-calendar"></span>
                    <span class="ld-text">' . __('Assignment is Rejected', 'learnDash-manage-assignment') . '</span>
                    
                    ';
                    // <button class="small ldmas_resubmit_assignment"
                    // style=" border-radius:5px; padding-top:5px; padding-right:5px; padding-bottom:5px; padding-left:5px; background-color:#00a2e8;  " 
                    // data-postid="'.$get_post->ID.'" data-assignment_id="'.$assignment_id[0].'" > 
                    // Resubmit </button> 
                    $change_status = array(
                        'comments' => $row_columns['comments'],
                        'status'  => $status,
                    );
                    $check_reject = '';
                    return $change_status;
                }
            }

            return $row_columns;
        }

        /**
         * Change alert message     
         *
         * @param [string] $message
         * @param [string] $type
         * @param [string] $icon
         * @return $message
         */
        public function ldmas_alert_message($message,   $type,   $icon)
        {
            if ($type != 'success') {

                $get_post       = get_post();
                $get_current_id = get_current_user_id();
                $get_list       = learndash_get_user_assignments($get_post->ID, $get_current_id,);
                foreach ($get_list as $list) {
                    $check_reject = get_post_meta($list->ID, 'lmas_assignment_reject',);
                    if (is_array($check_reject) && isset($check_reject[0])) {
                        if ($check_reject[0] == true) {
                            $get_assignment_limit = learndash_get_setting($get_post->ID, 'assignment_upload_limit_count');
                            $message = __('Your assignment has been rejected ', 'learnDash-manage-assignment') . '<button class="small ldmas_resubmit_assignment" style="border-radius:10px; padding-top:10px; 
                            padding-right:10px; padding-bottom:10px; padding-left:10px; " 
                            data-postid="' . $get_post->ID . '" data-assignment_id="' . $list->ID . '"  data-assignment_limit="' . $get_assignment_limit . '"> 
                            ' . __('Resubmit Assignment ', 'learnDash-manage-assignment') . ' </button> ';
                            return $message;
                        } else {
                            // return $message;
                        }
                    } else {
                        // return $message;
                    }
                }
                return $message;
            }
        }

        /**
         * chaneg assignment table heading
         *
         * @param [type] $course_step_post_id
         * @param [type] $course_id
         * @param [type] $user_id
         * @return void
         */
        public function ldmas_assignment_table_heading($course_step_post_id, $course_id, $user_id)
        {
            $get_post       = get_post();
            $get_current_id = get_current_user_id();
            $get_list       = learndash_get_user_assignments($get_post->ID, $get_current_id);
            foreach ($get_list as $list) {
                $check_reject = get_post_meta($list->ID, 'lmas_assignment_reject',);
                if (is_array($check_reject) && isset($check_reject[0])) {
                    if ($check_reject[0] == true) {
                        echo __(' is Rejected ', 'learnDash-manage-assignment');
                    }
                }
            }
        }

        public function ldmas_upload_limits($course_step_post_id, $course_id, $user_id)
        {

            $post_settings = learndash_get_setting($course_step_post_id);
            // $assignments   = learndash_get_user_assignments( $course_step_post_id, $user_id );
            $post_settings['assignment_upload_limit_count'] = 100;
            // return $post_settings;
        }
    }

    new LD_Manage_assignment_frontend();
}
