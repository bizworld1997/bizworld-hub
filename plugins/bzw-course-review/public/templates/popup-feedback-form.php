<?php
/**
 * This file is the feedback form template.
 *
 * @package RatingsReviewsFeedback\Public\Feedback
 */

$course = get_post( $course_id );

$review_status = get_post_meta( $course->ID, 'is_ratings_enabled', true );
?>
<button class="btn bzw_feedback_form_pop"><?php echo esc_html( $btn_text ); ?></button>
<div id="bzw_feedback_form_pop_content" style="display:none">
	<form class="bzw_feedback_form" enctype="multipart/form-data">
		<div class="bzw_feedback_form_header">
			<label>
				<?php
				/* translators: %s : Course Title. */
				echo sprintf( esc_html__( 'Your feedback on %s', 'bzw_ld_course_review' ), $course->post_title );//phpcs:ignore
				?>
			</label>
		</div>
		<div>
			<div class="text-error"></div>
			<textarea id="bzw_course_feedback_text" class="bzw_course_feedback_textarea" name="bzw_course_feedback_text" rows="5" placeholder="<?php esc_attr_e( 'Provide your feedback', 'bzw_ld_course_review' ); ?>" maxlength="<?php echo esc_attr( $maxlength ); ?>"></textarea>
			<div class="bzw_rrf_remaining_characters">
				<span class="bzw_cff_remaining_count"><?php echo esc_html( $maxlength ); ?></span>
				<span><?php esc_html_e( 'remaining character(s)', 'bzw_ld_course_review' ); ?></span>
			</div>
		</div>
		<div class="feedback-image-submission">
			<input type="file" name="feedback_images[]" id="feedback_images" accept="image/*" multiple/>
			<div class="upload-error"></div>
		</div>
			<button class="btn bzw_feedback_submission" name="bzw_feedback_sub_btn"><?php esc_html_e( 'Send Feedback', 'bzw_ld_course_review' ); ?></button>
			<p class="bzw_rrf_feedback_notice_msg">
				<?php
				echo esc_html( apply_filters( 'rrf_feedback_modal_notice', sprintf( __( '*This feedback will be privately emailed to the bizworld team.', 'bzw_ld_course_review' ) ) ) );
				
				?>
			</p>
	</form>
</div>
