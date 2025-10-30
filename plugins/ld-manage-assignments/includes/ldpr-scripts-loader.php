<?php

/**
 * Scripts & Styles
 *
 * @package     LearnDash-Manage-Assignment\Scripts
 * @since       1.0.0
 */


// Exit if accessed directly
if (!defined('ABSPATH')) exit;


/**
 * Load admin scripts
 *
 * @since       1.0.0
 * @return      void
 */
function ld_manage_assign_admin_scripts()
{

    wp_enqueue_style('jqueryuicss', '//code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css');
    wp_enqueue_script('jqueryui', "https://code.jquery.com/ui/1.13.2/jquery-ui.js", array('jquery'), false, true);
    /**
     * admin file enqueue
     */

     wp_enqueue_style('ld-suv-fontaewsme', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css');
    wp_enqueue_script('lmas_admin_js', LD_MANAGE_ASSIGNMENT_ASSETS_URL . 'js/admin.js', array('jquery'), false, true);
    wp_enqueue_style('lmas_admin_css', LD_MANAGE_ASSIGNMENT_ASSETS_URL . 'css/admin.css');

    wp_localize_script(
        'lmas_admin_js',
        'lmas_ajaxurl',
        array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'translations' => array(
                'assignment_rejected_question' => __('Assignment will be rejected, Are you sure?', 'learnDash-manage-assignment'),
                'assignment_rejected' => __('Assignment already rejected', 'learnDash-manage-assignment'),
                'form_uploaded' => __('Form Updated', 'learnDash-manage-assignment'),
                // 'confirm_ok' => __('Ok', 'learnDash-manage-assignment'),
                // 'confirm_cancel' => __('Cancel', 'learnDash-manage-assignment'),
            ),
        )
    );
    // wp_enqueue_style( 'bootstrap5', 'https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css' );
    // wp_enqueue_script( 'bootstrapjs5', "https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" , array( 'jquery' ), false, true );

}

/**
 * Load public scripts
 *
 * @since       1.0.0
 * @return      void
 */
function ld_manage_assign_public_scripts()
{
    /**
     * public file enqueue
     */
    wp_enqueue_script('lmas_public_js', LD_MANAGE_ASSIGNMENT_ASSETS_URL . 'js/public.js', array('jquery'), false, true);
    wp_enqueue_style('lmas_public_css', LD_MANAGE_ASSIGNMENT_ASSETS_URL . 'css/public.css');
    wp_localize_script(
        'lmas_public_js',
        'public',
        array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'translations' => 'Previous assignment will be deleted, Are you sure?',
            // 'translations' => array(
            //     'assignment_delete_text' => __('Previous assignment will be deleted, Are you sure?', 'learnDash-manage-assignment'),
            // ),
        )
    );
}
add_action('admin_enqueue_scripts', 'ld_manage_assign_admin_scripts', 100);
add_action('wp_enqueue_scripts', 'ld_manage_assign_public_scripts', 100);
