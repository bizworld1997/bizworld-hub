<?php

$user_info->first_name; // [user_first_name]
$user_info->last_name; // [user_last_name]
$user_info->display_name; // [user_display_name]
$full_name; // [user_full_name]
$role;  // [user_role]
$email; // [user_email]
$ecole; // [user_school]
$classe; // [user_classes]
$user_info->ID; // [user_id]

$user_id;
$lang = __('English','bzw_ld_course_review');

// author shortcode.
$author_obj->first_name; // [author_first_name]
$author_obj->last_name; // [author_last_name]
$author_obj->display_name; // [author_display_name]
$author_obj->user_email; // [user_email_id]
$author_obj->ID; // [author_id]
// course shortcode.
$course->post_title;
$course_link;
$course_id;
// feedback shortcode.
$feedback->post_content;
$feedback_link;
$feedback_id;

// Assign values to the template variables
$course_title = $course->post_title;
$author_display_name = $author_obj->display_name;
$user_role = $displayed_role;
$user_school = $ecole;
$user_full_name = $full_name;
$user_email = $email;
$user_classes = $classe;
$feedback_content = $feedback->post_content;
$feedback_link = $feedback_link;
$course_permalink = $course_permalink;
$feedback_permalink;
?>

<!DOCTYPE html>
<html>
<head>
    <style>
        #body_content_inner a,
        #body_content_inner a:active,
        #body_content_inner a:visited,
        #body_content_inner a:focus {
            color: #0e0f53 !important;
            font-weight: normal;
            text-decoration: none;
        }
    </style>
</head>

<body>

    <table width="100%" id="outer_wrapper" style="background-color: #f7f7f7;" bgcolor="#f7f7f7">
    <tbody>
        <tr>
        <td>
            <!-- Deliberately empty to support consistent sizing and layout across multiple email clients. -->
        </td>
        <td width="600">
            <div id="wrapper" dir="ltr" style="margin: 0 auto; padding: 70px 0; width: 100%; max-width: 600px; -webkit-text-size-adjust: none;" width="100%">
            <table border="0" cellpadding="0" cellspacing="0" height="100%" width="100%">
                <tbody>
                <tr>
                    <td align="center" valign="top">
                    <div id="template_header_image"></div>
                    <table border="0" cellpadding="0" cellspacing="0" width="100%" id="template_container" style="background-color: #fff; border: 1px solid #dedede; box-shadow: 0 1px 4px rgba(0,0,0,.1); border-radius: 3px;" bgcolor="#fff">
                        <tbody>
                        <tr>
                            <td align="center" valign="top">
                            <!-- Header -->
                            <table border="0" cellpadding="0" cellspacing="0" width="100%" id="template_header" style="background-color: #0e0f53; color: #fff; border-bottom: 0; font-weight: bold; line-height: 100%; vertical-align: middle; font-family: &quot;Helvetica Neue&quot;,Helvetica,Roboto,Arial,sans-serif; border-radius: 3px 3px 0 0;" bgcolor="#0e0f53">
                                <tbody>
                                <tr>
                                    <td id="header_wrapper" style="padding: 36px 48px; display: block;">
                                    <h1 style="font-family: &quot;Helvetica Neue&quot;,Helvetica,Roboto,Arial,sans-serif; font-size: 30px; font-weight: 300; line-height: 150%; margin: 0; text-align: left; text-shadow: 0 1px 0 #33b9b1; color: #fff; background-color: inherit;" bgcolor="inherit"><?php echo esc_html__('Feedback on course', 'bzw_ld_course_review') . ' ' . esc_html($course_title); ?></h1>
                                    </td>
                                </tr>
                                </tbody>
                            </table>
                            <!-- End Header -->
                            </td>
                        </tr>
                        <tr>
                            <td align="center" valign="top">
                            <!-- Body -->
                            <table border="0" cellpadding="0" cellspacing="0" width="100%" id="template_body">
                                <tbody>
                                <tr>
                                    <td valign="top" id="body_content" style="background-color: #fff;" bgcolor="#fff">
                                    <!-- Content -->
                                    <table border="0" cellpadding="20" cellspacing="0" width="100%">
                                        <tbody>
                                        <tr>
                                            <td valign="top" style="padding: 48px 48px 32px;">
                                            <div id="body_content_inner" style="color: #636363; font-family: &quot;Helvetica Neue&quot;,Helvetica,Roboto,Arial,sans-serif; font-size: 14px; line-height: 150%; text-align: left;" align="left">
                                                <p style="margin: 0 0 16px;"></p>
                                                <p style="margin: 0 0 16px;"><?php echo esc_html__('Hi', 'bzw_ld_course_review'); ?> <b><?php echo esc_html($author_display_name); ?></b>,</p>
                                                <p style="margin: 0 0 16px;">
                                                    <?php echo esc_html__('You have received a ', 'bzw_ld_course_review'); ?> 
                                                    <strong><?php echo esc_html__('Feedback', 'bzw_ld_course_review'); ?></strong> 
                                                    <?php echo esc_html__('on course', 'bzw_ld_course_review'); ?>
                                                    <strong><a target="_blank" href="<?php echo esc_url($course_permalink); ?>"><?php echo esc_html($course_title); ?></a></strong>
                                                    <?php echo esc_html__('from a ', 'bzw_ld_course_review'); ?> 
                                                    <strong><?php echo esc_html($user_role); ?></strong>
                                                    <?php echo esc_html__('in the school ', 'bzw_ld_course_review'); ?> 
                                                    <strong><?php echo esc_html($user_school); ?></strong>
                                                </p>
                                                <p style="margin: 0 0 16px;">
                                                <?php echo sprintf( __( "The %s 's details : ", 'bzw_ld_course_review' ), $user_role ); ?>
                                                <p style="margin: 0 0 16px;">
                                                <table>
                                                    <tr>
                                                        <td><?php echo esc_html__('Name', 'bzw_ld_course_review'); ?></td>
                                                        <td> : </td>
                                                        <td><strong><?php echo esc_html($user_full_name); ?></strong></td>
                                                    </tr>
                                                    <tr>
                                                        <td><?php echo esc_html__('Email', 'bzw_ld_course_review'); ?></td>
                                                        <td> : </td>
                                                        <td><strong><?php echo esc_html($user_email); ?></strong></td>
                                                    </tr>
                                                    <tr>
                                                        <td><?php echo esc_html__('School', 'bzw_ld_course_review'); ?></td>
                                                        <td> : </td>
                                                        <td><strong><?php echo esc_html($user_school); ?></strong></td>
                                                    </tr>
                                                    <tr>
                                                        <td><?php echo esc_html__('Class', 'bzw_ld_course_review'); ?></td>
                                                        <td> : </td>
                                                        <td><strong><?php echo esc_html($user_classes); ?></strong></td>
                                                    </tr>
                                                    <tr>
                                                        <td><?php echo esc_html__('Language', 'bzw_ld_course_review'); ?></td>
                                                        <td> : </td>
                                                        <td><strong><?php echo esc_html($lang); ?></strong></td>
                                                    </tr>
                                                </table>
                                               
                                                </p>
                                                <p style="margin: 0 0 16px;"><?php echo esc_html__('The feedback message:', 'bzw_ld_course_review'); ?>
                                                    <p id="feedback-content" style="font-weight: bold; border: solid .5px #dee0e1; background: #ffffff9c; padding: 20px; margin: 10px;">
                                                        <?php echo esc_html($feedback_content); ?>
                                                    </p>
                                                </p>            
                                                <p style="margin: 0 0 16px;"><?php echo esc_html__('You can explore more about this feedback here : ', 'bzw_ld_course_review'); ?>
                                                    <a href="<?php echo esc_url($feedback_permalink); ?>" target="_blank" class="dashboard-page" style="text-decoration: none; background: #ea9f07; padding: 16px; display: block; width: fit-content; margin: 16px auto; text-align: center; color: #fff !important; box-sizing: border-box; font-size: 20px; font-weight: 600; border-radius: 50px; transition: all 300ms ease;" bgcolor="#ea9f07"><?php _e( 'feedback', 'bzw_ld_course_review' ); ?></a>
                                                </p>
                                                <p style="margin: 0 0 16px;"></p>
                                                <div class="woo_email_footer">
                                                <p class="bzw_footer_border" style="border-top: solid .5px #dee0e1; font-size: 1px; width: 100%; margin: 40px auto 15px auto;" width="100%"></p>
                                                <p class="bzw_copyright_footer" style="font-family: system-ui,Segoe UI,sans-serif; font-size: 11px; line-height: 1.6; text-align: center; color: #939598; margin: 0 0 16px;" align="center"><?php echo esc_html__('This email was sent to you by ', 'bzw_ld_course_review'); ?> <a href="<?php echo esc_url(home_url('')); ?>" target="_blank" class="home-page" style="color: #0e0f53; font-weight: normal; text-decoration: underline;">Bizworld</a>
                                                </p>
                                                <div class="footer-bg" style="background-position: center; background-repeat: no-repeat; background-size: contain; height: 30px; background-image: url(<?php echo esc_url( RRF_PLUGIN_URL . '/public/images/biz-world.png' ); ?>);" height="30"></div>
                                                </div>
                                            </div>
                                            </td>
                                        </tr>
                                        </tbody>
                                    </table>
                                    <!-- End Content -->
                                    </td>
                                </tr>
                                </tbody>
                            </table>
                            <!-- End Body -->
                            </td>
                        </tr>
                        </tbody>
                    </table>
                    </td>
                </tr>
                <tr>
                    <td align="center" valign="top">
                    <!-- Footer -->
                    <table border="0" cellpadding="10" cellspacing="0" width="100%" id="template_footer">
                        <tbody>
                        <tr>
                            <td valign="top" style="padding: 0; border-radius: 6px;">
                            <table border="0" cellpadding="10" cellspacing="0" width="100%">
                                <tbody>
                                <tr>
                                    <td colspan="2" valign="middle" id="credit" style="border-radius: 6px; border: 0; color: #8a8a8a; font-family: &quot;Helvetica Neue&quot;,Helvetica,Roboto,Arial,sans-serif; font-size: 12px; line-height: 150%; text-align: center; padding: 24px 0;" align="center">
                                    <p style="margin: 0 0 16px;">Bizworld</p>
                                    </td>
                                </tr>
                                </tbody>
                            </table>
                            </td>
                        </tr>
                        </tbody>
                    </table>
                    <!-- End Footer -->
                    </td>
                </tr>
                </tbody>
            </table>
            </div>
        </td>
        <td>
            <!-- Deliberately empty to support consistent sizing and layout across multiple email clients. -->
        </td>
        </tr>
    </tbody>
    </table>

</body>

</html>


      