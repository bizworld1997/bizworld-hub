<?php
/**
 * Loading general setting of course reviews.
 *
 * @package Reviews.
 */

$default              = array(
	0 => __( 'No', 'bzw_ld_course_review' ),
	1 => __( 'Yes', 'bzw_ld_course_review' ),
);
$setting              = get_option( 'bzw_course_review_setting', 1 );
$email_setting        = get_option( 'bzw_send_email_after_review', 1 );
$default_subject      = get_option( 'bzw_review_default_reject_subject', bzw_LD_DEFAULT_REVIEW_REJECTION_SUBJECT );
$default_message      = get_option( 'bzw_review_default_message', '' );
$review_approval      = get_option( 'rrf_review_approval' );
$rrf_review_media     = get_option( 'rrf_review_media' );
$rrf_star_color       = get_option( 'rrf_star_color' );
$rrf_min_reviews      = get_option( 'rrf_min_reviews', false );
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
	<th scope="row"><label for="bzw_course_review_setting"><?php esc_html_e( 'Allow comment on reviews', 'bzw_ld_course_review' ); ?></label></th>
	<td>
	<input type="checkbox" name="bzw_course_review_setting" id="bzw_course_review_setting" aria-describedby="bzw-review-setting" value="1" 
	<?php
	checked( $setting );
	?>
	/>
	<p class="description" id="bzw-review-setting"><?php esc_html_e( 'Allow users to give comments on the reviews.', 'bzw_ld_course_review' ); ?></p>
	</td>
	</tr>
	<tr>
	<th scope="row"><label for="rrf_global_allow_review"><?php esc_html_e( 'Global Course Review Switch', 'bzw_ld_course_review' ); ?></label></th>
	<td>
	<?php do_action( 'rrf_add_global_control_reviews' ); ?>	 
	<p class="description" id="bzw-global-course-review"><?php esc_html_e( 'Globally toggle the course review setting using the above control.', 'bzw_ld_course_review' ); ?></p>
	</td>
	</tr>

	<tr>
	<th scope="row"><label for="rrf_review_approval"><?php esc_html_e( 'Admin approval required on reviews', 'bzw_ld_course_review' ); ?></label></th>
	<td>
	<input type="checkbox" name="rrf_review_approval" id="rrf_review_approval" aria-describedby="bzw-review-setting" value="1" 
	<?php
	checked( $review_approval );
	?>
	/>
	<p class="description" id="bzw-review-approval"><?php esc_html_e( 'Is admin approval required on reviews to be published.', 'bzw_ld_course_review' ); ?></p>
	</td>
	</tr>
	<tr>
	<th scope="row"><label for="rrf_review_media"><?php esc_html_e( 'Allow media upload on reviews', 'bzw_ld_course_review' ); ?></label></th>
	<td>
	<input type="checkbox" name="rrf_review_media" id="rrf_review_media" aria-describedby="bzw-review-setting" value="1" 
	<?php
	checked( $rrf_review_media );
	?>
	/>
	<p class="description" id="bzw-review-approval"><?php esc_html_e( 'Can users attach media files to their reviews?.', 'bzw_ld_course_review' ); ?></p>
	</td>
	</tr>
	<tr>
	<th scope="row"><label for="rrf_star_color"><?php esc_html_e( 'Color for filled stars', 'bzw_ld_course_review' ); ?></label></th>
	<td>
	<input type="color" name="rrf_star_color" id="rrf_star_color" aria-describedby="bzw-review-setting" value="<?php echo ! empty( $rrf_star_color ) ? $rrf_star_color : '#fde16d' ?>" />		 
	<p class="description" id="rrf_star_color"><?php esc_html_e( 'Color of the filled stars.', 'bzw_ld_course_review' ); ?></p>
	</td>
	</tr>
	<tr>
	<th scope="row"><label for="rrf_min_reviews"><?php esc_html_e( 'Minimum number of reviews', 'bzw_ld_course_review' ); ?></label></th>
	<td>
	<input type="number" name="rrf_min_reviews" id="rrf_min_reviews" aria-describedby="bzw-review-setting" value="<?php echo $rrf_min_reviews ? $rrf_min_reviews : 10 ?>" min="0" />		 
	<p class="description" id="rrf_min_reviews"><?php esc_html_e( 'Minimum number of reviews before showing star rating on a course.', 'bzw_ld_course_review' ); ?></p>
	</td>
	</tr>
	<tr>
	<th scope="row"><label for="bzw_send_email_after_review"><?php esc_html_e( 'Review notification', 'bzw_ld_course_review' ); ?></label></th>
	<td>
	<input type="checkbox" name="bzw_send_email_after_review" id="bzw_send_email_after_review" aria-describedby="bzw-review-notification" value="1" 
	<?php
	checked( $email_setting );
	?>
	/>
	<p class="description" id="bzw-review-notification"><?php esc_html_e( 'To send email notification to the author after review submission.', 'bzw_ld_course_review' ); ?></p>
	</td>
	</tr>

	<tr>
	<th scope="row"><label for="bzw_review_default_reject_subject"><?php esc_html_e( 'Review default reject subject', 'bzw_ld_course_review' ); ?></label></th>
	<td>
	<input type="text" name="bzw_review_default_reject_subject" id="bzw_review_default_reject_subject" aria-describedby="bzw-review-rejection-subject" value="<?php echo esc_attr( $default_subject ); ?>" />
	<p class="description" id="bzw-review-rejection-subject"><?php esc_html_e( 'The default subject set here will be sent to the author when a course review is rejected.', 'bzw_ld_course_review' ); ?></p>
	</td>
	</tr>

	<tr>
	<th scope="row"><label for="bzw_review_default_message"><?php esc_html_e( 'Review default reject message', 'bzw_ld_course_review' ); ?></label></th>
	<td>
	<textarea name="bzw_review_default_message" id="bzw_review_default_message" aria-describedby="bzw-review-rejection" rows="5"><?php echo esc_html( $default_message ); ?></textarea>
	<p class="description" id="bzw-review-rejection"><?php esc_html_e( 'The default message set here will be displayed when a course review is rejected.', 'bzw_ld_course_review' ); ?></p>
	</td>
	</tr>
	<?php
		do_action( 'bzw_review_general_setting' );
	?>
</tbody>
</table>
<?php wp_nonce_field( 'bzw_review_general_setting_action', 'bzw_review_general_setting_nonce' ); ?>
<p class="submit">
<input type="submit" name="submit" id="submit" class="button button-primary" value="Save Changes">
</p>
</form>
<style type="text/css">
	.form-table th{
		width: 35%;
	}
	textarea#bzw_review_default_message,
	input#bzw_review_default_reject_subject {
		width: 50%;
	}
</style>
</div>

