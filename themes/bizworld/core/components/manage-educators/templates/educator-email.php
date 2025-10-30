<?php
// educator-email.php

// Variables passed to the template
$EducatorFirstName = isset($EducatorFirstName) ? $EducatorFirstName : '';
$EducatorLastName = isset($EducatorLastName) ? $EducatorLastName : '';
$school_name = isset($school_name) ? $school_name : '';
$educator_username = isset($educator_username) ? $educator_username : '';
$EducatorPassword = isset($EducatorPassword) ? $EducatorPassword : '';
$login_url = isset($login_url) ? $login_url : wp_login_url();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php _e('Welcome to Bizworld.org', 'bzw-theme'); ?></title>
</head>
<body>
    <table id="bodyTable" border="0" width="100%" cellspacing="0" cellpadding="0" align="center">
        <tbody>
            <tr>
                <td id="bodyCell" align="center" valign="top">
                    <table class="templateContainer" border="0" width="100%" cellspacing="0" cellpadding="0">
                        <tbody>
                            <tr style="background-color: #0e0f53; color: #fff; border-bottom: 0; font-weight: bold; line-height: 100%; vertical-align: middle; border-radius: 17px; overflow: hidden;">
                                <td id="header_wrapper" style="padding: 36px 48px; display: block;">
                                    <h1 style="font-family: &quot;Helvetica Neue&quot;,Helvetica,Roboto,Arial,sans-serif; font-size: 30px; font-weight: 300; line-height: 150%; margin: 0; text-align: left; text-shadow: 0 1px 0 #0e0f53; color: #fff; background-color: inherit;" bgcolor="inherit"><?php _e('Welcome to Bizworld.org', 'bzw-theme'); ?></h1>
                                </td>
                            </tr>                       
                            <tr>
                                <td id="templateBody" valign="top">
                                    <p><?php echo sprintf(__('Dear %s %s,', 'bzw-theme'), $EducatorFirstName, $EducatorLastName); ?></p>
                                    <p><?php echo sprintf(__('Welcome to your Computer Science journey with Bizworld.org offered by <span style="font-family: cursive; font-weight: bold;margin: 0 0 10px;">%s</span>.', 'bzw-theme'), $school_name); ?></p>
                                    <p><?php echo __('We are pleased to inform you that your account on Bizworld.org has been successfully created.', 'bzw-theme'); ?></p>
                                    <p><?php echo __('Please find below the link and log in information to your profile:', 'bzw-theme'); ?></p>
                                    <ul>
                                        <li><?php echo sprintf(__('Username: <span style="font-family: cursive; font-weight: bold;margin: 0 0 10px;">%s</span>', 'bzw-theme'), $educator_username); ?></li>
                                        <li><?php echo sprintf(__('Password: <span style="font-family: cursive; font-weight: bold;margin: 0 0 10px;">%s</span>', 'bzw-theme'), $EducatorPassword); ?></li>
                                        <li><?php echo sprintf(__('Link: <a href="%s" style="font-family: cursive; color: #0e0f53;text-decoration: none;margin: 0 0 10px;">Click here to log in</a>', 'bzw-theme'), $login_url); ?></li>
                                    </ul>
                                    <p><?php echo sprintf(__('We sincerely thank you for your trust and cooperation. If you have any additional questions or concerns, please do not hesitate to contact us or reach out to your organizational administrator at <span style="font-family: &quot;Helvetica Neue&quot;,Helvetica,Roboto,Arial,sans-serif;font-weight: bold;margin: 0 0 10px;">%s</span>.', 'bzw-theme'), $school_name); ?></p>
                                    <p><?php echo __('Sincerely,', 'bzw-theme'); ?></p>
                                    <p><strong style="color: #ff9911; font-size: 20px;">Bizworld.org</strong></p>
                                </td>
                            </tr>
                            <!-- Footer Section -->
                            <tr>
                                <td id="templateFooter" valign="top">
                                    <div class="woo_email_footer">
                                        <p class="bzw_footer_border" style="border-top: solid 0.5px #dee0e1; font-size: 1px; width: 100%; margin: 40px auto 15px auto !important;"></p>         
                                        <p class="bzw_copyright_footer" style="font-family: system-ui,Segoe UI,sans-serif; font-size: 11px; line-height: 1.6; text-align: center; color: #939598;">
                                            <?php echo __('This email was sent to you by ', 'bzw-membership-coupon'); ?>
                                            <a href="<?php echo esc_url(home_url()); ?>" target="_blank" style="color: #0e0f53 !important" >Bizworld</a>
                                        </p>
                                        
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>
</body>
</html>
