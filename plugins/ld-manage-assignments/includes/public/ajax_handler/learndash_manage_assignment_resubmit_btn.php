<?php
/**
 * This file is Manage Resubmit Button by ajax.
 *
 * @package     LearnDash-Manage-assignment
 * @since       1.0.0
 *
 * @package    LearnDash-Manage-assignment
 * @subpackage LearnDash-Manage-assignment/includes/public
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if( !class_exists( 'LD_Manage_assignment_public_ajax_handler' ) ) {

    /**
     *  LD_Manage_assignment_public_ajax_handler class
     *
     * @since       1.0.0
     */
    class LD_Manage_assignment_public_ajax_handler {

        
        /**
         * run ajax hook
         */
        public function __construct() 

        { 
            add_action( 'wp_ajax_lmas_resubmit_button',		  array( $this, 'lmas_resubmit_button' ) );
		    add_action( 'wp_ajax_nopriv_lmas_resubmit_button', array( $this, 'lmas_resubmit_button' ) );      
        }
        
        public function lmas_resubmit_button()
        {
            $postid              = ( int ) $_POST['postid'];
            $assignment_id       = ( int ) $_POST['assignment_id'];
            $assignment_limit    = ( int ) $_POST['assignment_limit']?? null;
            if( isset( $assignment_id ) && isset( $postid ) ){

                $get_bofore_reject_upload_limit_setting = get_post_meta( $assignment_id, 'lmas_assignment_before_reject_upload_limit' ) ??null ;
                $get_bofore_reject_points_setting       = get_post_meta( $assignment_id, 'lmas_assignment_before_reject_points' ) ??null ;
                $upload_limit = ( int ) $get_bofore_reject_upload_limit_setting[0] + 1 ;
                $point        = ( int ) $get_bofore_reject_points_setting[0] ??null ;

                $a = wp_delete_post( $assignment_id, true );
            }else{
                
            }
        }
       

    }
    new LD_Manage_assignment_public_ajax_handler();
}