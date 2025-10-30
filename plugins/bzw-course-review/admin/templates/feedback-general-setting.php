<?php
/**
 * Loading general setting of course feedback.
 *
 * @package RatingsReviewsFeedback\Admin\Feedback
 */

$default       = array(
	0 => __( 'No', 'bzw_ld_course_review' ),
	1 => __( 'Yes', 'bzw_ld_course_review' ),
);
$setting        = get_option( 'bzw_course_feedback_setting', 1 );
$email_setting  = get_option( 'bzw_send_email_after_feedback', 1 );
$feedback_email = get_option( 'bzw_feedback_email');
$btn_text       = get_option( 'bzw_course_feedback_btn_txt', __( 'Provide your feedback', 'bzw_ld_course_review' ) );
?>
<style type="text/css">
	.form-table td .description {
	font-size: 12px;
	font-style: italic;
}
</style>
<div>


<form method="post">

<table class="form-table">
	<tbody>
	<tr>
	<th scope="row"><label for="bzw_course_feedback_setting"><?php esc_html_e( 'Feedback on all courses', 'bzw_ld_course_review' ); ?></label></th>
	<td>
	<input type="checkbox" name="bzw_course_feedback_setting" id="bzw_course_feedback_setting" aria-describedby="bzw-feedback-setting" value="1" 
	<?php
	checked( $setting );
	?>
	/>
	<p class="description" id="bzw-feedback-setting"><?php esc_html_e( 'Allow users to give feedback after course completion.', 'bzw_ld_course_review' ); ?></p>
	</td>
	</tr>

	<tr>
	<th scope="row"><label for="bzw_send_email_after_feedback"><?php esc_html_e( 'Feedback notification', 'bzw_ld_course_review' ); ?></label></th>
	<td>
	<input type="checkbox" name="bzw_send_email_after_feedback" id="bzw_send_email_after_feedback" aria-describedby="bzw-feedback-notification" value="1" 
	<?php
	checked( $email_setting );
	?>
	/>
	<p class="description" id="bzw-feedback-notification"><?php esc_html_e( 'To send email notification to the author after feedback submission.', 'bzw_ld_course_review' ); ?></p>
	</td>
	</tr>

	<!-- for feedback email -->
	<tr>
	<th scope="row"><label for="bzw_course_feedback_email"><?php esc_html_e( 'Email to send notification to after feedback submission', 'bzw_ld_course_review' ); ?></label></th>
	<td>
	<input type="text" style="min-width: 200px;" name="bzw_course_feedback_email" value="<?php echo esc_attr( $feedback_email ); ?>" aria-describedby="bzw-feedback-email" placeholder="author@bizworld.org"/>
	<p class="description" id="bzw-feedback-email"><?php esc_html_e( 'If no email is provided, the email will be sent to the course author', 'bzw_ld_course_review' ); ?></p>
	</td>
	</tr>

	<!-- for feedback button text -->
	<tr>
	<th scope="row"><label for="bzw_course_feedback_btn_txt"><?php esc_html_e( 'Feedback button text', 'bzw_ld_course_review' ); ?></label></th>
	<td>
	<input type="text" name="bzw_course_feedback_btn_txt" value="<?php echo esc_attr( $btn_text ); ?>" aria-describedby="bzw-feedback-btn-text" />
	<p class="description" id="bzw-feedback-btn-text"><?php esc_html_e( 'This text will be used on feedback button.', 'bzw_ld_course_review' ); ?></p>
	</td>
	</tr>

	<?php
		do_action( 'bzw_feedback_general_setting' );
	?>
</tbody>
</table>
<?php wp_nonce_field( 'bzw_feedback_general_setting_action', 'bzw_feedback_general_setting_nonce' ); ?>
<p class="submit">
<input type="submit" name="submit" id="submit" class="button button-primary" value="Save Changes">
</p>
</form>
<style type="text/css">
	.form-table th{
		width: 35%;
	}
</style>
</div>

