

<style>
    .assessment-instructions {
        margin-bottom: 25px;
    }
    .instruction-box {
        background-color: #f8f9fa;
        border-left: 4px solid #0e0f53;
        padding: 15px 20px;
        border-radius: 4px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    }
    .instruction-box h3 {
        color: #0e0f53;
        margin-top: 0;
        font-size: 18px;
        margin-bottom: 10px;
    }
    .instruction-content p {
        margin-bottom: 8px;
        font-size: 14px;
        line-height: 1.5;
    }
    .instruction-content strong {
        color: #f7941d;
    }
</style>

<div id="all-assessments">
    <li>
        <div class="assessment-instructions">
            <div class="instruction-box">
                <h3><?php _e('Assessment Instructions for Educators', 'bzw-theme'); ?></h3>
                <div class="instruction-content">
                    <p><strong><?php _e('Pre Assessment:', 'bzw-theme'); ?></strong> <?php _e('Students are required to complete the pre assessment before accessing program content. Results can be viewed in classroom reports.', 'bzw-theme'); ?></p>
                    <p><strong><?php _e('Post Assessment:', 'bzw-theme'); ?></strong> <?php _e('Can be enabled at any time when you determine students have completed the program. Use the "Enable" button below when ready.', 'bzw-theme'); ?></p>
                </div>
            </div>
        </div>
        
        <?php 
        global $wpdb;
        $assessment_delete_nonce = wp_create_nonce('assessment_delete_nonce');
        $bzw_ajax_nonce = wp_create_nonce("bzw_nonce");

        // Get the group ID and group type
        $group_id = bp_get_current_group_id();
        $group_type = bp_groups_get_group_type($group_id);
		$group_grade = groups_get_groupmeta($group_id, 'classroom_grade');

        // Pre-Assessment Query
        $pre_assessment_args = array(
            'post_type' => 'sfwd-quiz',
            'posts_per_page' => -1,
            'tax_query' => array(
                array(
                    'taxonomy' => 'pre_assessment_program',
                    'field' => 'slug',
                    'terms' => $group_type
                )
            )
        );

        // Post-Assessment Query
        $post_assessment_args = array(
            'post_type' => 'sfwd-quiz',
            'posts_per_page' => -1,
            'tax_query' => array(
                array(
                    'taxonomy' => 'post_assessment_program',
                    'field' => 'slug',
                    'terms' => $group_type
                )
            )
        );

        $pre_assessment_query = new WP_Query($pre_assessment_args);
        $post_assessment_query = new WP_Query($post_assessment_args);
        ?>

        <div class="assessment-section">
            <?php if ($pre_assessment_query->have_posts()) : ?>
				<div class="pre_assessment_container assessment_container">
					<h3 class="assessment-title"><?php _e('Pre Assessment', 'bzw-theme'); ?></h3>
					<?php 
					while ($pre_assessment_query->have_posts()) :
						$pre_assessment_query->the_post();
						$assessment_id = get_the_ID();
						$assessment_title = get_the_title();
						$questions = learndash_get_quiz_questions($assessment_id);
						$questions_count = count($questions);
						$group_type_label = get_group_type_label_from_key($group_type);
					?>
						<div class="quiz-meta-box pre-assessment" data-assessment-id="<?php echo esc_attr($assessment_id); ?>">
							<div class="assessment-title">
								<a href="<?php echo esc_url(get_permalink($assessment_id)); ?>" class="see-final-assessment" target="_blank">
									<?php echo esc_html($assessment_title); ?>
								</a>
							</div>
							<!-- <div class="assessment-grade">
								< ?php printf(__('Grade: <strong>%s</strong>', 'bzw-theme'), $group_grade); ?>
							</div> -->
							<div class="assessment-program">
								<?php printf(__('program: <strong>%s</strong>', 'bzw-theme'), $group_type_label); ?>
							</div>
							<div class="assessment-questions">
								<?php printf(__('Total questions: <strong>%s</strong>', 'bzw-theme'), $questions_count); ?>
							</div>
							<div class="quiz-meta-box-inner assessment_actions">
								<?php include 'assessment-actions.php'; ?>
							</div>
						</div>
					<?php 
					endwhile; 
					wp_reset_postdata();
					?>
				</div>
            <?php endif; ?>

            <?php if ($post_assessment_query->have_posts()) : ?>
				<div class="post_assessment_container assessment_container">
					<h3 class="assessment-title"><?php _e('Post Assessment', 'bzw-theme'); ?></h3>
					<?php 
					while ($post_assessment_query->have_posts()) :
						$post_assessment_query->the_post();
						$assessment_id = get_the_ID();
						$assessment_title = get_the_title();
						$questions = learndash_get_quiz_questions($assessment_id);
						$questions_count = count($questions);
						$group_type_label = get_group_type_label_from_key($group_type);
					?>
						<div class="quiz-meta-box post-assessment" data-assessment-id="<?php echo esc_attr($assessment_id); ?>">
							<div class="assessment-title">
								<a href="<?php echo esc_url(get_permalink($assessment_id)); ?>" class="see-final-assessment" target="_blank">
									<?php echo esc_html($assessment_title); ?>
								</a>
							</div>
							<!-- <div class="assessment-grade">
								< ?php printf(__('Grade: <strong>%s</strong>', 'bzw-theme'), $group_grade); ?>
							</div> -->
							<div class="assessment-program">
								<?php printf(__('program: <strong>%s</strong>', 'bzw-theme'), $group_type_label); ?>
							</div>
							<div class="assessment-questions">
								<?php printf(__('Total questions: <strong>%s</strong>', 'bzw-theme'), $questions_count); ?>
							</div>					
							<div class="quiz-meta-box-inner assessment_actions">
								<?php include 'assessment-actions.php'; ?>
							</div>
						</div>
					<?php 
					endwhile;
					wp_reset_postdata();
					?>
				</div>
            <?php endif; ?>

            <?php if (!$pre_assessment_query->have_posts() && !$post_assessment_query->have_posts()) : ?>
                <?php bp_nouveau_user_feedback('no-final-assessments'); ?>
            <?php endif; ?>
        </div>
    </li>
</div>