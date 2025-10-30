<?php
/**
 * This file is Manage Reject Button by ajax.
 *
 * @package     LearnDash-Manage-assignment
 * @since       1.0.0
 *
 * @package    LearnDash-Manage-assignment
 * @subpackage LearnDash-Manage-assignment/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if( !class_exists( 'LD_Manage_assignment_ajax_handler' ) ) {

       /**
     *  LD_Manage_assignment_ajax_handler class
     *
     * @since       1.0.0
     */
    class LD_Manage_assignment_ajax_handler {

        /**
         * run ajax hook
         */
        public function __construct() 
        {
            add_action( 'wp_ajax_lmas_reject_button',		  array( $this, 'lmas_reject_button' ) );
		    add_action( 'wp_ajax_nopriv_lmas_reject_button', array( $this, 'lmas_reject_button' ) );      
        }

        /**
         * ajax function
         * update post meta on assignment reject
         * @return void
         */
        public function lmas_reject_button()
        {
            $current_user = wp_get_current_user();
            $current_user_email = $current_user->user_email;
            $admin_email = $current_user_email;
            $id                      = $_POST['id'] ?? null;
            $current_id              = $_POST['cId'] ?? null;
            $assignment_is_approved  = learndash_is_assignment_approved_by_meta( $id );
            $get_post_meta           = get_post_meta( $id);
            $lesson_id               = get_post_meta( $id , 'lesson_id', true);
            $get_link                = get_permalink($lesson_id);
            $email_options           = get_option( 'ldmas_email_setting');
            $post                    = get_post( $id );
            if( $assignment_is_approved == '' )
            {
                update_post_meta( $id, 'lmas_assignment_reject', 1, );
                
                if( is_array( $email_options ) ){
                    
                    $email_notification =  $email_options['email_notification']  ??  $email_options['email_notification'];
                    if( $email_notification === 'on' ){
                        //get userdata
                        $get_users_data = get_userdata(  $get_post_meta['user_id'][0] );
                        $get_admin_data = get_userdata(  $current_id );
                        // set Email Data
                        $to  		      = $get_users_data->user_email;

                        $subject          = $email_options['subject'];
                        $subject          = str_replace( '[ldmas-users]', $get_users_data->display_name, $subject );
                        $subject          = str_replace( '[ldmas-admin]', $get_admin_data->display_name, $subject );          
                        $subject          = str_replace( '[ldmas-assignment-rejected-url]', $get_link, $subject );          

                        $message 	      = $email_options['emailbody'];
                        $message          = str_replace( '[ldmas-users]', $get_users_data->display_name, $message );
                        $message          = str_replace( '[ldmas-admin]', $get_admin_data->display_name, $message );
                        $message          = str_replace( '[ldmas-assignment-rejected-url]', $get_link, $message );

                        $from             = $admin_email;
                        $headers[]        = 'Content-Type: text/html; charset=UTF-8';
                        $headers[]        = "From : $from ";
                        
                        // send Email 
                        $result = wp_mail($to, $subject, $message, $headers);
                        
                        // error_log('to:'.var_export( $to,true ));
                        // error_log('subject:'.var_export( $subject,true ));
                        // error_log('message:'.var_export( $message,true ));
                        // error_log('headers:'.var_export( $headers,true ));
                    }
    
                }
            }
        }
       

        
    }

    new LD_Manage_assignment_ajax_handler();
}