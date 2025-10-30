<?php
$swipe_questions = get_post_meta( $question->getQuestionPostId(), '_ld_advanced_swipe_questions', true );
$ld_advanced_enable_swipe_controls = get_option( 'ld_advanced_enable_swipe_controls' );
?>
<div class="ld_aq_swipe_main_wrap">
    <!--Swipe Header-->
	<?php if( $ld_advanced_enable_swipe_controls == "yes" ) : ?>
        <div class="header">
            <span><?php _e( 'Remaining Slides', 'learndash-advanced-quizzes' );?></span> <span id="laq_slides_count"><?php echo count($swipe_questions); ?></span>/<span id="laq_slides_total_count"><?php echo count($swipe_questions); ?></span>
        </div>
	<?php endif; ?>
    <!--Swipe Header-->

    <!--Slides-->
    <div class="laq_advanced_swipe_questions_slides_wrapper">
        <div id="laq_advanced_swipe_questions_slides<?php echo $swipe_index;?>"  data-id="<?php echo $swipe_index;?>" class="swipe laq_advanced_swipe_questions_slides">
            <div class="swipe-wrap">
				<?php
				$total_points = 0;
				if( isset( $swipe_questions ) && count( $swipe_questions ) > 0 ) {
					$cnode = 0;
					foreach( $swipe_questions as $index=>$q ) {

						$dynamic_data .= '<input type="hidden" class="laq_advanced_swipe_correct" id="laq_advanced_swipe_correct'.$cnode.'" name="laq_advanced_swipe_correct[]" value="'.intval($q['correct']).'">';
						$dynamic_data .= '<input type="hidden" class="laq_advanced_swipe_selection" id="laq_advanced_swipe_selection'.$cnode.'" name="laq_advanced_swipe_selection[]" value="0">';
						$dynamic_data .= '<input type="hidden" class="laq_advanced_swipe_points" id="laq_advanced_swipe_points'.$cnode.'" name="laq_advanced_swipe_points[]" value="'.$q['points'].'">';
						$dynamic_data .= '<input type="hidden" class="laq_advanced_swipe_attempted" id="laq_advanced_swipe_attempted'.$cnode.'" name="laq_advanced_swipe_attempted[]" value="no">';
						$total_points += floatval($q['points']);
						$cnode++;
						echo '<div class="card_parent" data-id="'.$cnode.'">'.wpautop($q['question']).'</div>';
					}
				}
				if( floatval( $question->getPoints() ) <=0 ) {
					$question->setPoints($total_points);
				}
				?>
            </div>
        </div>
    </div>
    <!--Slides-->
    <div class="swipe_question_note">
        <b><?php _e( 'Note:', 'learndash-advanced-quizzes' );?></b> <?php _e( 'Swipe right for correct slides and swipe left for wrong slides.', 'learndash-advanced-quizzes' );?>
    </div>
    <!--Hidden input fields-->
    <div style="display: none;">
		<?php echo $dynamic_data; ?>
        <div class="laq_advanced_swipe_questions_slides_backup"></div>
    </div>
    <!--Hidden input fields-->

	<?php if( $ld_advanced_enable_swipe_controls == "yes" ) : ?>
        <!--Swipe Controls-->
        <div class="ld_aq_swipe_controls">
            <a href="javascript:void(0);" class="ld_aq_swipe_button ld_aq_swipe_button_incorrect" data-idx="<?php echo $swipe_index;?>"><span class="dashicons dashicons-dismiss"></span></a>
            <a href="javascript:void(0);" class="ld_aq_swipe_button ld_aq_swipe_button_restart" data-idx="<?php echo $swipe_index;?>"><span class="dashicons dashicons-image-rotate"></span></a>
            <a href="javascript:void(0);" class="ld_aq_swipe_button ld_aq_swipe_button_correct" data-idx="<?php echo $swipe_index;?>"><span class="dashicons dashicons-yes-alt"></span></a>
        </div>
        <!--Swipe Controls-->
	<?php endif; ?>

</div>