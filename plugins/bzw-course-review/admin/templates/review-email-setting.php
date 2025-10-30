<?php
/**
 * Loading email template of course reviews
 *
 * @package RatingsReviewsFeedback\Admin\Reviews
 */

$email_subject = get_option( 'bzw_review_email_subject', bzw_LD_DEFAULT_REVIEW_SUBJECT );
$email_body    = get_option( 'bzw_review_email_body', bzw_LD_DEFAULT_REVIEW_BODY );
$email_subject = stripslashes( $email_subject );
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
	<th scope="row"><label for="bzw_review_email_subject"><?php esc_html_e( 'Subject', 'bzw_ld_course_review' ); ?></label></th>
	<td>
	<input name="bzw_review_email_subject" type="text" id="bzw_review_email_subject" aria-describedby="review-email-subject" value="<?php echo esc_html( $email_subject ); ?>" class="regular-text ltr">
	<p class="description" id="review-email-subject"><?php esc_html_e( 'This subject will be used while sending email to the author.', 'bzw_ld_course_review' ); ?></p>
	</td>

	</tr>

	<tr>
	<th scope="row"><label for="bzw_review_email_body"><?php esc_html_e( 'Body', 'bzw_ld_course_review' ); ?></label></th>
	<td>
	<?php

	$editor_settings = array(
		'textarea_rows' => 100,
		'editor_height' => 200,
	);
	wp_editor(
		( wp_unslash( $email_body ) ),
		'bzw_review_email_body',
		$editor_settings
	);

	?>
	</td>
	</tr>
	<tr>
	<th scope="row"><label for="bzw_shortcode"><?php esc_html_e( 'Available shortcodes', 'bzw_ld_course_review' ); ?></label></th>
	<td>
		<table>
			<tr>
				<td>
		<b><?php esc_html_e( 'User shortcodes', 'bzw_ld_course_review' ); ?></b>
		<div>
		<span>
		<ol>
			<li>[user_first_name]   : <?php esc_html_e( 'User first name', 'bzw_ld_course_review' ); ?></li>
			<li>[user_last_name]   : <?php esc_html_e( 'User last name', 'bzw_ld_course_review' ); ?></li>
			<li>[user_display_name] : <?php esc_html_e( 'User display name', 'bzw_ld_course_review' ); ?></li>
			<li>[user_email_id]     : <?php esc_html_e( 'User email ID', 'bzw_ld_course_review' ); ?></li>
			<li>[user_id]           : <?php esc_html_e( 'User ID', 'bzw_ld_course_review' ); ?></li>
		</ol>
		</span>
	</div>
				</td>
				<td>
<b><?php esc_html_e( 'Author shortcodes', 'bzw_ld_course_review' ); ?></b>
	<div>
		<span>
		<ol>
			<li>[author_first_name]   : <?php esc_html_e( 'Author first name', 'bzw_ld_course_review' ); ?></li>
			<li>[author_last_name]   : <?php esc_html_e( 'Author last name', 'bzw_ld_course_review' ); ?></li>
			<li>[author_display_name] : <?php esc_html_e( 'Author display name', 'bzw_ld_course_review' ); ?></li>
			<li>[author_email_id]     : <?php esc_html_e( 'Author email ID', 'bzw_ld_course_review' ); ?></li>
			<li>[author_id]           : <?php esc_html_e( 'Author ID', 'bzw_ld_course_review' ); ?></li>
		</ol>
		</span>
	</div>
				</td>
			</tr>

			<tr>
				<td>
<b><?php esc_html_e( 'Course shortcodes', 'bzw_ld_course_review' ); ?></b>
		<div>
		<span>
		<ol>
			<li>[course_title]   : <?php esc_html_e( 'Course title', 'bzw_ld_course_review' ); ?></li>
			<li>[course_link]   : <?php esc_html_e( 'Course link', 'bzw_ld_course_review' ); ?></li>
			<li>[course_id] : <?php esc_html_e( 'Course ID', 'bzw_ld_course_review' ); ?></li>
		</ol>
		</span>
	</div>
				</td>
				<td>
<b><?php esc_html_e( 'Review shortcodes', 'bzw_ld_course_review' ); ?></b>
		<div>
		<span>
		<ol>
			<li>[review_headline]   : <?php esc_html_e( 'Headline of the Review', 'bzw_ld_course_review' ); ?></li>
			<li>[review_content]   : <?php esc_html_e( 'Review of the user', 'bzw_ld_course_review' ); ?></li>
			<li>[review_link]   : <?php esc_html_e( 'Review link', 'bzw_ld_course_review' ); ?></li>
			<li>[review_id] : <?php esc_html_e( 'Review ID', 'bzw_ld_course_review' ); ?></li>
		</ol>
		</span>
	</div>
				</td>
			</tr>
		</table>


	</td>
	</tr>

	<?php
		do_action( 'bzw_review_email_template' );
	?>
</tbody>
</table>
<?php wp_nonce_field( 'bzw_review_email_template_action', 'bzw_review_email_template_nonce' ); ?>
<p class="submit">
<input type="submit" name="submit" id="submit" class="button button-primary" value="Save Changes">
</p>
</form>

</div>

