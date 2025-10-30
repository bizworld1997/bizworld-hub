<?php

echo '
<style>
.ld-heading-with-icon {
    display: flex;
    align-items: center;
    gap: 2px;
	line-height: 1;
    font-weight: bold !important;
	letter-spacing: normal !important;
}

.custom-icon {
    width: 30px;
    height: 30px;
    display: inline-block;
	transform: translate(0, -4%);
}


</style>';

$ld_group_id = bp_ld_sync( 'buddypress' )->helpers->getLearndashGroupId( bp_get_current_group_id() );

if ( $ld_group_id ) {
	$post_label_prefix = 'group';
	$meta              = learndash_get_setting( $ld_group_id );
	$post_price_type   = ( isset( $meta[ $post_label_prefix . '_price_type' ] ) ) ? $meta[ $post_label_prefix . '_price_type' ] : '';
	$post_price        = ( isset( $meta[ $post_label_prefix . '_price' ] ) ) ? $meta[ $post_label_prefix . '_price' ] : '';
	// format the Course price to be proper XXX.YY no leading dollar signs or other values.
	if ( ( 'paynow' === $post_price_type ) || ( 'subscribe' === $post_price_type ) ) {
		if ( '' !== $post_price ) {
			$post_price = preg_replace( '/[^0-9.]/', '', $post_price );
			$post_price = number_format( floatval( $post_price ), 2, '.', '' );
		}
	}
	if ( ! empty( $post_price ) && ! learndash_is_user_in_group( bp_loggedin_user_id(), $ld_group_id ) ) {
		?>
		<div class="bp-feedback error">
			<span class="bp-icon" aria-hidden="true"></span>
			<p><?php echo esc_html__( 'You are not allowed to access group courses. Please purchase membership and try again.', 'buddyboss' ); ?></p>
		</div>
		<?php
		return;
	}
}


global $courses_new, $course_id, $course;

if ( is_user_logged_in() ) {
	$user_id = get_current_user_id();
} else {
	$user_id = 0;
}

$course_id                  = $courses_new[0]->ID;
$course                     = $courses_new[0];
$course_settings            = learndash_get_setting( $course );
$lesson_progression_enabled = learndash_lesson_progression_enabled( $course_id );
$courses_options            = learndash_get_option( 'sfwd-courses' );
$lessons_options            = learndash_get_option( 'sfwd-lessons' );
$quizzes_options            = learndash_get_option( 'sfwd-quiz' );
$course_status              = learndash_course_status( $course_id, null );
$has_access                 = sfwd_lms_has_access( $course_id, $user_id );
$has_topics                 = false;

$content = apply_filters( 'the_content', $courses_new[0]->post_content );
// $content = do_shortcode( $courses_new[0]->post_content );

$logged_in = ! empty( $user_id );
$materials = '';
if ( ( 'on' === $course_settings['course_materials_enabled'] ) && ( ! empty( $course_settings['course_materials'] ) ) ) {
	$materials = wp_specialchars_decode( $course_settings['course_materials'], ENT_QUOTES );
	if ( ! empty( $materials ) ) {
		$materials = do_shortcode( $materials );
	}
}

$lessons                    = learndash_get_course_lessons_list( $course, $user_id );
$quizzes                    = learndash_get_course_quiz_list( $course );
$has_course_content         = ( ! empty( $lessons ) || ! empty( $quizzes ) );
$lesson_query_args          = learndash_focus_mode_lesson_query_args( $course_id );
$lessons                    = learndash_30_get_course_navigation( $course_id, array(), $lesson_query_args );
$has_access                 = sfwd_lms_has_access( $course_id );
$lesson_progression_enabled = learndash_lesson_progression_enabled( $course_id );
$lesson_topics              = array();

if ( ! empty( $lessons ) ) {
	foreach ( $lessons as $lesson ) {

		$all_topics = learndash_topic_dots( $lesson['post']->ID, false, 'array', null, $course_id );

		$topic_pager_args = apply_filters(
			'ld30_ajax_topic_pager_args',
			array(
				'course_id' => $course_id,
				'lesson_id' => $lesson['post']->ID,
			)
		);

		$lesson_topics[ $lesson['post']->ID ] = learndash_process_lesson_topics_pager( $all_topics, $topic_pager_args );

		if ( ! empty( $lesson_topics[ $lesson['post']->ID ] ) ) {
			$has_topics = true;
		}
	}
}

$course_certficate_link = learndash_get_course_certificate_link( $course_id, $user_id );
$course_meta            = get_post_meta( $course_id, '_sfwd-courses', true );

$template_args = array(
	'course_id'                  => $course_id,
	'course'                     => $course,
	'course_settings'            => $course_settings,
	'courses_options'            => $courses_options,
	'lessons_options'            => $lessons_options,
	'quizzes_options'            => $quizzes_options,
	'user_id'                    => $user_id,
	'logged_in'                  => $logged_in,
	'current_user'               => wp_get_current_user(),
	'course_status'              => $course_status,
	'has_access'                 => $has_access,
	'materials'                  => $materials,
	'has_course_content'         => $has_course_content,
	'lessons'                    => $lessons,
	'quizzes'                    => $quizzes,
	'lesson_progression_enabled' => $lesson_progression_enabled,
	'has_topics'                 => isset( $has_topics ) ? $has_topics : false,
	'lesson_topics'              => $lesson_topics,
);

$has_lesson_quizzes = learndash_30_has_lesson_quizzes( $course_id, $lessons );
?>



<div class="<?php echo esc_attr( learndash_the_wrapper_class() ); ?>">

	<?php
	global $course_pager_results;

	/**
	 * Action to add custom content before the topic
	 *
	 * @since 3.0
	 */
	do_action( 'learndash-course-before', $course_id, $course_id, $user_id );

	/**
	 * Action to add custom content before the course certificate link
	 *
	 * @since 3.0
	 */
	do_action( 'learndash-course-certificate-link-before', $course_id, $user_id );

	/**
	 * Action to add custom content after the course certificate link
	 *
	 * @since 3.0
	 */
	do_action( 'learndash-course-certificate-link-after', $course_id, $user_id );
	?>

	<div class="bb-grid">

		<div class="bb-learndash-content-wrap">

			<!-- <h1 class="entry-title"><?php echo get_the_title( $course_id ); ?></h1> -->

			<?php
			/**
			 * Certificate link
			 */
			if ( $course_certficate_link && ! empty( $course_certficate_link ) ) :

				learndash_get_template_part(
					'modules/alert.php',
					array(
						'type'    => 'success ld-alert-certificate',
						'icon'    => 'certificate',
						'message' => __( 'You\'ve earned a certificate!', 'buddyboss' ),
						'button'  => array(
							'url'   => $course_certficate_link,
							'icon'  => 'download',
							'label' => __( 'Download Certificate', 'buddyboss' ),
						),
					),
					true
				);
			endif;

			if ( has_excerpt( $course_id ) ) {
				?>
				<div class="bb-course-excerpt">
					<?php echo get_the_excerpt( $course_id ); ?>
				</div>
				<?php
			}

			/**
			 * Course info bar
			 */
			learndash_get_template_part(
				'modules/infobar.php',
				array(
					'context'       => 'course',
					'course_id'     => $course_id,
					'user_id'       => $user_id,
					'has_access'    => $has_access,
					'course_status' => $course_status,
					'post'          => $post,
				),
				true
			);
			?>

			<?php
			/**
			 * Filter to add custom content after the Course Status section of the Course template output.
			 *
			 * @since 2.3
			 * See https://bitbucket.org/snippets/learndash/7oe9K for example use of this filter.
			 */
			echo apply_filters(
				'ld_after_course_status_template_container',
				'',
				learndash_course_status_idx( $course_status ),
				$course_id,
				$user_id
			);

			/**
			 * Content tabs
			 */
			echo '<div class="bb-ld-tabs">';
			echo '<div id="learndash-course-content"></div>';
			// learndash_get_template_part(
			// 	'modules/tabs.php',
			// 	array(
			// 		'course_id' => $course_id,
			// 		'post_id'   => $course_id,
			// 		'user_id'   => $user_id,
			// 		'content'   => $content,
			// 		'materials' => $materials,
			// 		'context'   => 'course',
			// 	),
			// 	true
			// );
			echo '</div>';

			/**
			 * Identify if we should show the course content listing
			 *
			 * @var $show_course_content [bool]
			 */
			$show_course_content = ( ! $has_access && 'on' === $course_meta['sfwd-courses_course_disable_content_table'] ? false : true );

			if ( $has_course_content && $show_course_content ) :
				?>
				<style>
				.custom-course-content {
					display: flex;
					gap: 20px;
					align-items: stretch;
					margin-top: 30px;
				}

				.program-content-section {
					flex: 1;
					background: #fff5e6;
					border-radius: 20px;
					padding: 30px;
					display: flex;
					flex-direction: column;
					box-sizing: border-box;
					box-shadow: 0 2px 10px rgba(0,0,0,0.08);
					border: 2px solid #ff9911;
					height: 500px !important;
				}
				.what-learn-section {
					flex: 1;
					background: #fff5e6;
					border-radius: 20px;
					padding: 30px;
					display: flex;
					flex-direction: column;
					height: fit-content;
					box-sizing: border-box;
					box-shadow: 0 2px 10px rgba(0,0,0,0.08);
					border: 2px solid #ff9911;
				}
				.section-title {
					font-size: 18px;
					font-weight: 600;
					margin-bottom: 5px;
					display: flex;
					align-items: center;
					gap: 8px;
					color: #333;
				}
				.section-title span {
					font-size: 24px;
				}
				.section-subtitle {
					color: #ff9911;
					font-size: 14px;
					font-weight: 500;
					margin-bottom: 25px;
					text-transform: capitalize;
				}
				.session-grid {
					display: grid;
					grid-template-columns: 1fr 1fr;
					gap: 12px;
					flex: 1;
					overflow-y: auto;
					padding-right: 10px;
				}
				.session-grid::-webkit-scrollbar {
					width: 6px;
					background-color: #ff9911;
				}
				.session-grid::-webkit-scrollbar-track {
					background: #f1f1f1;
					border-radius: 10px;
				}
				.session-grid::-webkit-scrollbar-thumb {
					background: #ddd;
					border-radius: 10px;
				}
				.session-grid::-webkit-scrollbar-thumb:hover {
					background: #bbb;
				}
				.session-card {
					background: #f5f5f5;
					border-radius: 16px;
					padding: 20px;
					position: relative;
					cursor: pointer;
					transition: all 0.3s ease;
					border: 2px solid transparent;
					min-height: 100px;
					display: flex;
					flex-direction: column;
					justify-content: center;
				}
				.session-card:hover {
					background: #ebebeb;
					transform: translateY(-2px);
				}
				.session-card.completed {
					background: #fff5e6;
					border: 2px solid #ff9911;
				}
				.session-card.completed .complete-btn {
					background: #ff9911;
					border-color: #ff9911;
				}
				.session-number {
					font-size: 12px;
					color: #999;
					margin-bottom: 5px;
					text-transform: uppercase;
					font-weight: 500;
				}
				.session-title {
					font-size: 14px;
					font-weight: 600;
					color: #333;
					margin-bottom: 0;
					line-height: 1.4;
				}
				.complete-btn {
					position: absolute;
					bottom: 15px;
					right: 15px;
					width: 24px;
					height: 24px;
					border-radius: 50%;
					border: 2px solid #ddd;
					background: #fff;
					cursor: pointer;
					display: flex;
					align-items: center;
					justify-content: center;
					transition: all 0.3s ease;
				}
				.complete-btn.completed::after {
					content: '✓';
					color: white;
					font-size: 14px;
					font-weight: bold;
				}
				.learn-content-box {
					background: #f5f5f5;
					border-radius: 16px;
					padding: 25px;
					position: relative;
				}
				.learn-item {
					display: flex;
					align-items: flex-start;
					gap: 12px;
					margin-bottom: 15px;
					padding: 0;
					background: transparent;
				}
				.learn-item:last-child {
					margin-bottom: 0;
				}
				.learn-icon {
					width: 8px;
					height: 8px;
					border-radius: 50%;
					background: #ff9911;
					flex-shrink: 0;
					margin-top: 6px;
				}
				.learn-text {
					font-size: 14px;
					line-height: 1.6;
					color: #333;
				}
				.main-learn-title {
					font-size: 16px;
					font-weight: 600;
					color: #333;
					margin-bottom: 20px;
					display: flex;
					align-items: center;
					justify-content: space-between;
					padding: 0 25px;
				}
				.learn-content-wrapper {
					flex: 1;
					overflow-y: auto;
				}
				.learn-content-wrapper::-webkit-scrollbar {
					width: 6px;
				}
				.learn-content-wrapper::-webkit-scrollbar-track {
					background: #f1f1f1;
					border-radius: 10px;
				}
				.learn-content-wrapper::-webkit-scrollbar-thumb {
					background: #ddd;
					border-radius: 10px;
				}
				.learn-content-wrapper::-webkit-scrollbar-thumb:hover {
					background: #bbb;
				}
				.expand-icon {
					width: 28px;
					height: 28px;
					border-radius: 50%;
					background: #333;
					color: white;
					display: flex;
					align-items: center;
					justify-content: center;
					font-size: 16px;
					cursor: pointer;
					transition: all 0.3s ease;
				}
				.expand-icon:hover {
					background: #555;
				}
				/* Progress Statistics */
				.progress-stats {
					margin-top: 15px;
					background: rgba(255, 255, 255, 0.6);
					border-radius: 12px;
					padding: 15px;
					display: flex;
					flex-direction: column;
					gap: 10px;
				}
				.progress-stat-row {
					display: flex;
					justify-content: space-between;
					align-items: center;
				}
				.progress-stat-label {
					font-size: 14px;
					font-weight: 500;
					color: #555;
				}
				.progress-stat-value {
					font-size: 15px;
					font-weight: 600;
					color: #333;
					background: #ffffff;
					padding: 3px 10px;
					border-radius: 20px;
					box-shadow: 0 1px 3px rgba(0,0,0,0.1);
				}
				.progress-stat-value.highlight {
					background: #ff9911;
					/* color: white; */
				}
				.progress-comparison {
					display: flex;
					align-items: center;
					gap: 10px;
					margin-top: 10px;
					background: #ffffff;
					padding: 10px 15px;
					border-radius: 10px;
					box-shadow: 0 1px 3px rgba(0,0,0,0.1);
				}
				.progress-comparison-icon {
					font-size: 20px;
				}
				.progress-comparison-text {
					font-size: 14px;
					line-height: 1.4;
					color: #333;
				}
				/* Progress bar for Program Content */
				.progress-bar-container {
					width: 4px;
					background: #f0f0f0;
					border-radius: 2px;
					position: absolute;
					left: -10px;
					top: 20px;
					bottom: 20px;
				}
				.progress-bar-fill {
					width: 100%;
					background: #ff9911;
					border-radius: 2px;
					transition: height 0.3s ease;
				}
				@media (max-width: 768px) {
					.custom-course-content {
						flex-direction: column;
						gap: 20px;
					}
					.session-grid {
						grid-template-columns: 1fr;
						max-height: 400px;
					}
					.learn-content-wrapper {
						max-height: 300px;
					}
				}
				</style>

				<div class="custom-course-content">
					<!-- Program Content Section -->
					<div class="program-content-section">
						<div class="section-title">
							<span>⊙</span> Program Content
						</div>
						<div class="section-subtitle">Starting Up</div>
						
						<?php
						// Get course progress data
						$user_progress = 0;
						$total_lessons = 0;
						$completed_lessons = 0;
						$classroom_progress = 0;
						$classroom_completed = 0;
						$current_group_id = bp_get_current_group_id();
						
						// Calculate student progress
						if (is_array($lessons)) {
							$total_lessons = count($lessons);
							foreach ($lessons as $lesson) {
								$lesson_id = $lesson['post']->ID;
								if (learndash_is_lesson_complete($user_id, $lesson_id, $course_id)) {
									$completed_lessons++;
								}
							}
							$user_progress = $total_lessons > 0 ? round(($completed_lessons / $total_lessons) * 100) : 0;
						}
						
						// Get classroom progress
						if ($current_group_id && function_exists('groups_get_groupmeta')) {
							if (is_array($lessons)) {
								$classroom_total = count($lessons);
								foreach ($lessons as $lesson) {
									$lesson_id = $lesson['post']->ID;
									$meta_key = "group_{$current_group_id}_course_{$course_id}_lesson_{$lesson_id}_complete";
									if (groups_get_groupmeta($current_group_id, $meta_key) === 'yes') {
										$classroom_completed++;
									}
								}
								$classroom_progress = $classroom_total > 0 ? round(($classroom_completed / $classroom_total) * 100) : 0;
							}
						}
						
						// Determine comparison text and icon
						$comparison_icon = '📊';
						$comparison_text = 'Your progress is on par with the classroom average.';
						
						if ($user_progress > $classroom_progress) {
							$comparison_icon = '🚀';
							$difference = $user_progress - $classroom_progress;
							$comparison_text = "You're ahead of the classroom average by {$difference}%! Keep up the great work!";
						} elseif ($user_progress < $classroom_progress) {
							$comparison_icon = '📈';
							$difference = $classroom_progress - $user_progress;
							$comparison_text = "The classroom average is {$difference}% ahead. Keep going, you've got this!";
						}
						?>
						
						<!-- Progress Statistics -->
						<div class="progress-stats">
							<?php
							$user = wp_get_current_user();
							$is_educator = in_array('educator', (array)$user->roles);
							
							// Only show personal progress for non-educators
							if (!$is_educator) :
							?>
							<div class="progress-stat-row">
								<div class="progress-stat-label">Your Progress:</div>
								<div class="progress-stat-value highlight"><?php echo $completed_lessons; ?> / <?php echo $total_lessons; ?> lessons (<?php echo $user_progress; ?>%)</div>
							</div>
							<?php endif; ?>
							
							<div class="progress-stat-row">
								<div class="progress-stat-label">Classroom Progress:</div>
								<div class="progress-stat-value <?php echo $is_educator ? 'highlight' : ''; ?>"><?php echo $classroom_completed; ?> / <?php echo $total_lessons; ?> lessons (<?php echo $classroom_progress; ?>%)</div>
							</div>
							
							<?php if (!$is_educator) : ?>
							<div class="progress-comparison">
								<div class="progress-comparison-icon"><?php echo $comparison_icon; ?></div>
								<div class="progress-comparison-text"><?php echo $comparison_text; ?></div>
							</div>
							<?php endif; ?></div>
						
						<div class="session-grid">
							<?php
							$session_count = 0;
							$current_group_id = bp_get_current_group_id();
							if (!empty($lessons)) {
								foreach ($lessons as $lesson) {
									$lesson_id = $lesson['post']->ID;
									$meta_key = "group_{$current_group_id}_course_{$course_id}_lesson_{$lesson_id}_complete";
									
									// Check completion based on user role
									if ($is_educator) {
										// For educators, check if lesson is marked complete for classroom
										$is_completed = (groups_get_groupmeta($current_group_id, $meta_key) === 'yes');
									} else {
										// For students, check their individual completion
										$is_completed = learndash_is_lesson_complete($user_id, $lesson_id, $course_id);
									}
									
									$lesson_url = add_query_arg('group_id', $current_group_id, get_permalink($lesson_id));
									?>
									<div class="session-card <?php echo $is_completed ? 'completed' : ''; ?>" 
										 onclick="window.location.href='<?php echo esc_url($lesson_url); ?>'">
										<div class="session-title"><?php echo esc_html($lesson['post']->post_title); ?></div>
										<?php if (!$is_educator) : ?>
										<div class="complete-btn <?php echo $is_completed ? 'completed' : ''; ?>" 
											 onclick="event.stopPropagation(); markLessonComplete(<?php echo $lesson_id; ?>, <?php echo $course_id; ?>);"></div>
										<?php endif; ?>
									</div>
									<?php
									$session_count++;
								}
							}
							?>
						</div>
					</div>

					<?php if (!$is_educator) : ?>
					<!-- What You'll Learn Section -->
					<div class="what-learn-section">
						<div class="section-title">
							<span>⊙</span> What You'll Learn
						</div>
						<div class="section-subtitle">Get Ready To</div>
						
						<div class="learn-content-wrapper">
							<div class="main-learn-title">
								Think Like a Young Inventor
								<div class="expand-icon">⊕</div>
							</div>
							
							<div class="learn-content-box">
								<?php
								$program = get_post($course_id);
								if ($program && !empty($program->post_content)) {
									$lines = explode("\n", trim($program->post_content));
									foreach ($lines as $line) {
										if (trim($line) !== '') {
											echo '<div class="learn-item">';
											echo '<div class="learn-icon"></div>';
											echo '<div class="learn-text">' . esc_html($line) . '</div>';
											echo '</div>';
										}
									}
								} else {
									// Default content if no course content is available
									?>
									<div class="learn-item">
										<div class="learn-icon"></div>
										<div class="learn-text">
											Discover the difference between products (like toys or snacks) and services (like dog walking or helping clean).
										</div>
									</div>
									
									<div class="learn-item">
										<div class="learn-icon"></div>
										<div class="learn-text">
											Learn how to spot problems in your school or home and think of ways to fix them.
										</div>
									</div>
									
									<div class="learn-item">
										<div class="learn-icon"></div>
										<div class="learn-text">
											Turn your hobbies or favorite things into a fun business idea!
										</div>
									</div>
									<?php
								}
								?>
							</div>
						</div>
					</div>
					<?php endif; ?>
				</div>

				<script>
				function markLessonComplete(lessonId, courseId) {
					// AJAX call to mark lesson as complete
					fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
						method: 'POST',
						headers: {
							'Content-Type': 'application/x-www-form-urlencoded',
						},
						body: 'action=learndash_mark_complete&post_id=' + lessonId + '&course_id=' + courseId + '&nonce=<?php echo wp_create_nonce('learndash_mark_complete'); ?>'
					})
					.then(response => response.json())
					.then(data => {
						if (data.success) {
							location.reload();
						}
					});
				}

				// Match heights on load and resize
				document.addEventListener('DOMContentLoaded', function() {
					function matchHeights() {
						const whatLearn = document.querySelector('.what-learn-section');
						const program = document.querySelector('.program-content-section');
						
						if (whatLearn && program) {
							// Reset program height first
							program.style.height = 'auto';
							
							// Get the actual rendered height of what-learn section
							const targetHeight = whatLearn.getBoundingClientRect().height;
							
							// Add a minimum height to ensure there's enough space for the grid
							const minHeight = Math.max(targetHeight, 600);
							
							// Force program section to match that exact height
							program.style.height = minHeight + 'px';
							program.style.maxHeight = minHeight + 'px';
							
							// Adjust the session grid to take the remaining space
							const titleHeight = program.querySelector('.section-title').offsetHeight || 0;
							const subtitleHeight = program.querySelector('.section-subtitle').offsetHeight || 0;
							const statsHeight = program.querySelector('.progress-stats').offsetHeight || 0;
							const padding = 60; // Account for top/bottom padding
							
							const sessionGrid = program.querySelector('.session-grid');
							if (sessionGrid) {
								sessionGrid.style.height = (minHeight - titleHeight - subtitleHeight - statsHeight - padding) + 'px';
								sessionGrid.style.maxHeight = (minHeight - titleHeight - subtitleHeight - statsHeight - padding) + 'px';
							}
						}
					}
					
					// Run on load
					matchHeights();
					
					// Run on window resize
					window.addEventListener('resize', matchHeights);
					
					// Run after a short delay to ensure all content is rendered
					setTimeout(matchHeights, 100);
				});
				</script>

				<?php
			endif;
			$post = $courses_new[0];
			learndash_get_template_part(
				'template-course-author-details.php',
				array(
					'context'   => 'course',
					'course_id' => $course_id,
					'user_id'   => $user_id,
				),
				true
			);
			?>
		</div>
		<?php
		// Single course sidebar
		$post = $courses_new[0];
		//learndash_get_template_part( 'template-single-course-sidebar.php', $template_args, true );
		?>
	</div>

	<?php

	/**
	 * Action to add custom content before the topic
	 *
	 * @since 3.0
	 */
	do_action( 'learndash-course-after', $course_id, $course_id, $user_id );

	// learndash_get_template_part( 'modules/login-modal.php', array(), true );
	?>

</div>