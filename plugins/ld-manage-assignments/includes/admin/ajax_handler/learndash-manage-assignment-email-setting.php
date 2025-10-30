<?php
/**
 * This file is Manage Email Setting by ajax.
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
if( !class_exists( 'LD_Manage_assignment_email_setting_ajax_handler' ) ) {

    /**
     *  LD_Manage_assignment_email_setting_ajax_handler class
     *
     * @since       1.0.0
     */
    class LD_Manage_assignment_email_setting_ajax_handler {

        /**
         * run ajax hook
         */
        public function __construct() 
        {
            add_action( 'wp_ajax_lmas_reject_email_setting',		  array( $this, 'lmas_reject_email_setting' ) );
		    add_action( 'wp_ajax_nopriv_lmas_reject_email_setting', array( $this, 'lmas_reject_email_setting' ) );      
        }
        
        public function lmas_reject_email_setting(){

            // $recipinet               = $_POST['recipient'];
            $subject                 = sanitize_text_field($_POST['subject']) ;
            $email_body              = wp_kses_post($_POST['body']) ;
            $email_notification      = $_POST['email_notification'];
            
            if(empty($email_body)){
                $email_body = '<p class="rich-text-component css-ex6hny e1wnkr790"><span class="css-qrwco2 eu4oa1w0">Dear [ldmas-users]</span><span style="font-size: 16px;">,</span></p>
                <p class="rich-text-component css-ex6hny e1wnkr790">Thank you for submitting the assignment. your assignment has been rejected
                [ldmas-assignment-rejected-url],</p>
                <p class="rich-text-component css-ex6hny e1wnkr790"><span class="css-qrwco2 eu4oa1w0">Sincerely,[ldmas-admin]</span></p>';
            }
            
            // if( empty($recipinet) ){
                
            // }
            // if(is_email($recipinet)){
            //     $email_update = true;
            // }else{
            //     $email_message = "email is wrong";
            //     $email_update = false;
            // }
            if( isset($subject) && isset($email_body) ){
                $subject_email_update = true;
            }else{
                $subject_email_update = false;
            }
            if($subject_email_update ){
                $form_field = array(
                    'subject'              => $subject,
                    'emailbody'            => $email_body,
                    // 'recipinet'            => $recipinet,
                    'email_notification'   => $email_notification
                );
                
                update_option(  'ldmas_email_setting', $form_field);
            }
            $response = array(
                ''
            );
            wp_send_json( $response );
            

        }

    }

    new LD_Manage_assignment_email_setting_ajax_handler();
}