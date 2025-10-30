<?php

/**
 * Provide an admin area view for the plugin settings
 *
 * This file is used to markup the admin-facing aspects of the plugin.
 *
 * @package     LearnDash-Manage-Assignment
 * @since       1.0.0
 *
 * @package    LearnDash-Manage-Assignment
 * @subpackage LearnDash-Manage-Assignment/includes/templates
 */

if (!defined('ABSPATH')) {
    exit;
}

$option = get_option('ldmas_email_setting');

$subject            =  '';
$emailbody          =  '';
$email_notification =  '';

if (is_array($option)) {
    $subject = $option['subject'];
    $emailbody =  $option['emailbody'];
    $email_notification = $option['email_notification'];
}
?>

<!-- <div id="ldpr_message" class="updated notice is-dismissible" style="display:none;">
    <p>LD_Manage_Assignemnt!</p><button type="button" class="notice-dismiss"><span class="screen-reader-text"><?php _e('Dismiss this notice.', 'learnDash-manage-assignment'); ?></span></button>
</div> -->
<div class="ld-manage-assignment-wrap">
    <div class="ld-manage-assignment-form">
        <h1>Settings</h1>
        <form method="post" id="ldmas-email-form">
            <table class="form-table" style="border: 2px;">
                <tr>
                    <th class="qst-mrk-tbl-ld_suv" style="width:20%;">
                        <label class="ldpr-input-labels">
                            <h4 class="ldpr-input-headings"><?php _e('Email Notification:', 'learnDash-manage-assignment'); ?></h4>
                            <i class="fas fa-question"></i>
   
                        </label>

                        <p class="description">
                        <?php _e('Check the box to enable the email notifications.', 'learnDash-manage-assignment'); ?>
                    </p>
</th>
                    <td class="ldscie-flex-row" style="width:65%;">
                        <input type="checkbox" id="ldmas_email_notification" name="ldmas_email_notification" <?php if ($email_notification  == 'on') {
                                                                                                                    echo 'checked="checked"';
                                                                                                                } ?> />
                      
                    </td>
                </tr>

                <!-- <tr>
                    <td style="width:15%;">
                        <label class="ldpr-input-labels">
                            <h4 class="ldpr-input-headings"><?php // _e('Sender:', 'learnDash-manage-assignment'); 
                                                            ?></h4>
                            <span class="ldpr-input-sub-headings"><?php //_e('This site admin email will be use if you leave it blank.', 'learnDash-manage-assignment'); 
                                                                    ?></span>
                        </label>
                    </td>
                    <td style="width:65%;">
                            <input type="Text" id="ldmas_recipient" name="ldmas_recipient"<?php // if( $recipinet !== null ){ echo "value='".$recipinet."'"; } 
                                                                                            ?> /> 
                        <br /><br />
                    </td>
                </tr> -->

                <tr>
                    <td style="width:15%;">
                        <label class="ldpr-input-labels">
                            <h4 class="ldpr-input-headings"><?php echo __('Subject:', 'learnDash-manage-assignment'); ?></h4>
                        </label>
                    </td>
                    <td style="width:65%;">
                        <input type="Text" id="ldmas_subject" name="ldmas_subject" <?php if ($subject !== null) {
                                                                                        echo "value='" . $subject . "'";
                                                                                    } ?> />
                        
                    </td>
                </tr>

                <tr>
                    <td style="width:15%;" id="ldpr-input-labels">
                        <label class="ldpr-input-labels">
                            <h4 class="ldpr-input-headings"><?php echo __('Email Body:', 'learnDash-manage-assignment'); ?></h4>
                        </label>
                    </td>
                    <td style="width:40%;">
                        <?php
                        $assignment_rejected_content   = '<p class="rich-text-component css-ex6hny e1wnkr790"><span class="css-qrwco2 eu4oa1w0">' . __('Dear', 'learnDash-manage-assignment') . ' [ldmas-users]</span><span style="font-size: 16px;">,</span></p>
                        <p class="rich-text-component css-ex6hny e1wnkr790">' . __('Thank you for submitting the assignment. your assignment has been rejected', 'learnDash-manage-assignment') . '
                        [ldmas-assignment-rejected-url],</p>
                        <p class="rich-text-component css-ex6hny e1wnkr790"><span class="css-qrwco2 eu4oa1w0">Sincerely,[ldmas-admin]</span></p>';
                        if (!empty($emailbody)) {
                            $assignment_rejected_content   = $emailbody;
                        }
                        $assignment_rejected_editor_id = 'ldmas_body';
                        $assignment_rejected_settings  = array(
                            'editor_height' => 250, // In pixels, takes precedence and has no default value
                            'textarea_rows' => 20,  // Has no visible effect if editor_height is set, default is 20
                            // 'width' => 100,
                            'media_buttons' => false,
                            'theme_advanced_buttons' => false,
                            'tinymce'       => array(
                                'toolbar1'      => '',
                                'toolbar2'      => '',
                                // 'toolbar3'      => '',

                            ),
                        );
                        wp_editor($assignment_rejected_content, $assignment_rejected_editor_id, $assignment_rejected_settings);
                        ?>
                <tr>
                    <td style="width:15%;">
                        <label class="ldpr-input-labels">
                            <h4 class="ldpr-input-headings"><?php _e('Shortcodes:', 'learnDash-manage-assignment'); ?></h4>
                        </label>
                    </td>
                    <td style="width:65%;">
                        <p><b>[ldmas-users], [ldmas-admin], [ldmas-assignment-rejected-url],</b></p>
                    </td>
                </tr>
            
                </td>
                </tr>

                <tr>
                    <td>
                        <button type="submit" class="btn btn-primary" id="ldmas_email_update" ><?php _e(' Update ', 'learnDash-manage-assignment'); ?></button>
                    </td>
                </tr>

            </table>
            <hr>
        </form>
    </div>
</div>