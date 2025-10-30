<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function get_group_average_progress($course_id) {
	$group_id = bp_get_current_group_id();

	if ( ! $group_id ) {
		return 0;
	}

	$members = groups_get_group_members( array(
		'group_id' => $group_id,
		'exclude_admins_mods' => true,
		'per_page' => -1,
	) );

	if ( empty( $members['members'] ) ) {
		return 0;
	}

	$total_progress = 0;
	$member_count = count( $members['members'] );
	
	foreach ( $members['members'] as $member ) {
		$user_id = $member->user_id;
		$progress = learndash_course_progress( array(
			'course_id' => $course_id,
			'user_id'   => $user_id,
			'array'     => true
		) );
		
		if ( isset( $progress['percentage'] ) ) {
			$total_progress += $progress['percentage'];
		}
	}
	
	return $member_count > 0 ? round($total_progress / $member_count, 2) : 0;
}

function get_classroom_course_progress($group_id, $course_id) {
	if ( ! $group_id || ! $course_id ) {
		return 0;
	}

	// Get all lessons for this course
	$lessons = learndash_get_course_lessons_list( $course_id );
	if ( empty( $lessons ) || ! is_array( $lessons ) ) {
		return 0;
	}

	$total_lessons = count( $lessons );
	$completed_lessons = 0;

	// Check each lesson's classroom completion status
	foreach ( $lessons as $lesson ) {
		$lesson_id = is_object( $lesson['post'] ) ? $lesson['post']->ID : $lesson['post'];
		$meta_key = "group_{$group_id}_course_{$course_id}_lesson_{$lesson_id}_complete";
		
		if ( groups_get_groupmeta( $group_id, $meta_key ) === 'yes' ) {
			$completed_lessons++;
		}
	}

	return $total_lessons > 0 ? round( ( $completed_lessons / $total_lessons ) * 100, 2 ) : 0;
}

// Get current lesson ID if we're on a lesson page
$lesson_id = 0;
if (get_post_type() === 'sfwd-lessons') {
    $lesson_id = get_the_ID();
} elseif (isset($_GET['lesson_id'])) {
    $lesson_id = intval($_GET['lesson_id']);
}

// Get course progress data
$course_progress = learndash_course_progress( array(
    'course_id' => $course_id,
    'user_id'   => $user_id,
    'array'     => true,
) );

// Store the original values from LearnDash
$ld_percentage = isset( $course_progress['percentage'] ) ? $course_progress['percentage'] : 0;
$completed = isset( $course_progress['completed'] ) ? $course_progress['completed'] : 0;
$total = isset( $course_progress['total'] ) ? $course_progress['total'] : 0;

// Check if user is an educator
$is_educator = false;
if (is_user_logged_in()) {
    $user = wp_get_current_user();
    $is_educator = in_array('educator', (array)$user->roles);
}

// Get group average progress and classroom completion status
$group_average = 0;
$classroom_progress = 0;
$show_group_average = false;
$group_id = 0;
$classroom_completed = false;

if ( function_exists( 'bp_get_current_group_id' ) ) {
    $group_id = bp_get_current_group_id();
    if ( $group_id ) {
        $group_average = get_group_average_progress($course_id);
        $classroom_progress = get_classroom_course_progress($group_id, $course_id);
        $show_group_average = true;
        
        // Check if the current lesson is marked as complete for the classroom
        if ( isset( $lesson_id ) && $lesson_id ) {
            $meta_key = "group_{$group_id}_course_{$course_id}_lesson_{$lesson_id}_complete";
            $classroom_completed = groups_get_groupmeta( $group_id, $meta_key ) === 'yes';
        }
    }
}

// Get lessons count
$lessons = learndash_get_course_lessons_list( $course_id, $user_id );
$lessons_count = is_array( $lessons ) ? count( $lessons ) : 0;
$completed_lessons = 0;

if ( is_array( $lessons ) ) {
    foreach ( $lessons as $lesson ) {
        if ( learndash_is_lesson_complete( $user_id, $lesson['post']->ID, $course_id ) ) {
            $completed_lessons++;
        }
    }
}

// Calculate percentage based on actual completed lessons
$percentage = $lessons_count > 0 ? round(($completed_lessons / $lessons_count) * 100) : 0;

// Recalculate percentage based on actual completed lessons
if ($lessons_count > 0) {
    $percentage = round(($completed_lessons / $lessons_count) * 100, 2);
}

// Get last activity
$last_activity = '';
$activity = learndash_get_user_activity( array(
    'user_id'    => $user_id,
    'course_id'  => $course_id,
    'post_id'    => $course_id,
    'activity_type' => 'course'
) );

if ( $activity && isset( $activity->activity_updated ) ) {
    $last_activity_timestamp = strtotime( $activity->activity_updated );
    $last_activity = date( 'd-m-y', $last_activity_timestamp ) . ' AT ' . date( 'g:i A', $last_activity_timestamp );
}

// Get first incomplete lesson URL for Continue button
$continue_url = '';
if ( is_array( $lessons ) ) {
    foreach ( $lessons as $lesson ) {
        if ( ! learndash_is_lesson_complete( $user_id, $lesson['post']->ID, $course_id ) ) {
            $continue_url = get_permalink( $lesson['post']->ID );
            // Add group_id parameter to the URL
            if ($group_id) {
                $continue_url = add_query_arg('group_id', $group_id, $continue_url);
            }
            break;
        }
    }
}

// If all lessons complete, use the course URL
if ( empty( $continue_url ) ) {
    $continue_url = get_permalink( $course_id );
    // Add group_id parameter to the URL
    if ($group_id) {
        $continue_url = add_query_arg('group_id', $group_id, $continue_url);
    }
}

?>

<style>
.custom-course-infobar {
    background: linear-gradient(135deg, #0BA5E9 0%, #0284C7 100%);
    border-radius: 20px;
    padding: 30px 40px;
    margin: 20px 0;
    position: relative;
    overflow: hidden;
    color: white;
}

.custom-course-infobar::before {
    content: '';
    position: absolute;
    top: -20px;
    right: 50px;
    width: 80px;
    height: 80px;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='rgba(255,255,255,0.2)'%3E%3Cpath d='M12 2l2.39 7.26L22 9.27l-5.69 4.14L18.18 22 12 17.27 5.82 22l1.87-8.59L2 9.27l7.61-.01L12 2z'/%3E%3C/svg%3E");
    background-size: contain;
    background-repeat: no-repeat;
}

.custom-course-infobar::after {
    content: '';
    position: absolute;
    top: 40px;
    right: 10px;
    width: 50px;
    height: 50px;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='rgba(255,255,255,0.15)'%3E%3Cpath d='M12 2l2.39 7.26L22 9.27l-5.69 4.14L18.18 22 12 17.27 5.82 22l1.87-8.59L2 9.27l7.61-.01L12 2z'/%3E%3C/svg%3E");
    background-size: contain;
    background-repeat: no-repeat;
}

.infobar-content {
    position: relative;
    z-index: 1;
}

.progress-section {
    display: flex;
    align-items: center;
    gap: 20px;
    margin-bottom: 20px;
}

.progress-label {
    font-size: 16px;
    font-weight: 600;
    min-width: 120px;
}

.progress-bar-wrapper {
    flex: 1;
    position: relative;
    height: 70px;
}

.progress-bar-bg {
    width: 100%;
    height: 20px;
    background: rgba(0, 0, 0, 0.2);
    border-radius: 10px;
    overflow: hidden;
    position: absolute;
    top: 50px;
}

.progress-bar-fill {
    height: 100%;
    background: linear-gradient(90deg, #FF6B35 0%, #FF8C42 100%);
    border-radius: 10px;
    transition: width 0.3s ease;
    position: relative;
    z-index: 4;
    border-right: 2px solid rgba(255, 107, 53, 0.8);
}

.group-average-bar {
    position: absolute;
    top: 0;
    left: 0;
    height: 100%;
    background: rgba(255, 255, 255, 0.4);
    border-radius: 10px;
    transition: width 0.3s ease;
    z-index: 1;
    border-right: 2px solid rgba(255, 255, 255, 0.8);
}

.classroom-progress-bar {
    position: absolute;
    top: 0;
    left: 0;
    height: 100%;
    background: linear-gradient(90deg, #4CAF50 0%, #66BB6A 100%);
    border-radius: 10px;
    transition: width 0.3s ease;
    z-index: 3;
    border-right: 2px solid rgba(76, 175, 80, 0.8);
}

.user-progress-marker {
    position: absolute;
    top: -70px;
    transform: translateX(-50%);
    background: rgba(255, 107, 53, 0.95);
    color: white;
    padding: 4px 12px;
    border-radius: 15px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
    border: 1px solid rgba(255, 107, 53, 0.8);
}

.user-progress-marker::after {
    content: '';
    position: absolute;
    bottom: -6px;
    left: 50%;
    transform: translateX(-50%);
    width: 0;
    height: 0;
    border-left: 6px solid transparent;
    border-right: 6px solid transparent;
    border-top: 6px solid rgba(255, 107, 53, 0.95);
}

.classroom-progress-marker {
    position: absolute;
    top: -23px;
    transform: translateX(-50%);
    background: rgba(76, 175, 80, 0.95);
    color: white;
    padding: 4px 12px;
    border-radius: 15px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
    border: 1px solid rgba(76, 175, 80, 0.8);
}

.classroom-progress-marker::after {
    content: '';
    position: absolute;
    bottom: -6px;
    left: 50%;
    transform: translateX(-50%);
    width: 0;
    height: 0;
    border-left: 6px solid transparent;
    border-right: 6px solid transparent;
    border-top: 6px solid rgba(76, 175, 80, 0.95);
}

.group-average-marker {
    position: absolute;
    top: -20px;
    transform: translateX(-50%);
    background: rgba(255, 255, 255, 0.95);
    color: #0284C7;
    padding: 4px 12px;
    border-radius: 15px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
    border: 1px solid rgba(255, 255, 255, 0.8);
}

.group-average-marker::after {
    content: '';
    position: absolute;
    bottom: -6px;
    left: 50%;
    transform: translateX(-50%);
    width: 0;
    height: 0;
    border-left: 6px solid transparent;
    border-right: 6px solid transparent;
    border-top: 6px solid rgba(255, 255, 255, 0.95);
}

.lesson-count {
    font-size: 16px;
    font-weight: 500;
    min-width: 100px;
    text-align: right;
}

.group-progress-info {
    margin-top: 15px;
    margin-bottom: 20px;
    padding: 12px 20px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 12px;
    font-size: 14px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.group-progress-info .emoji {
    font-size: 20px;
}

.action-buttons {
    display: flex;
    gap: 15px;
    align-items: center;
}

.status-button {
    padding: 10px 25px;
    border-radius: 25px;
    font-size: 15px;
    font-weight: 600;
    border: none;
    cursor: pointer;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-block;
}

.in-progress {
    background: #FFA500;
    color: white;
}

.in-progress:hover {
    background: #FF8C00;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
}

.continue-button {
    background: #FF6B35;
    color: white;
}

.continue-button:hover {
    background: #FF5722;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
}

.completed-status {
    background: #4CAF50;
}

.not-started-status {
    background: #9CA3AF;
}

.last-activity {
    position: absolute;
    bottom: -30px;
    right: 40px;
    font-size: 13px;
    color: #666;
    font-weight: 500;
}

@media (max-width: 768px) {
    .custom-course-infobar {
        padding: 20px;
        border-radius: 15px;
    }
    
    .progress-section {
        flex-wrap: wrap;
        gap: 10px;
    }
    
    .progress-label {
        min-width: auto;
        width: 100%;
    }
    
    .lesson-count {
        min-width: auto;
        margin-left: auto;
    }
    
    .group-progress-info {
        margin-top: 10px;
        padding: 10px 15px;
        font-size: 13px;
    }
    
    .action-buttons {
        margin-top: 15px;
    }
    
    .last-activity {
        position: static;
        margin-top: 15px;
        text-align: center;
        width: 100%;
    }
    
    .group-average-marker {
        font-size: 10px;
        padding: 3px 8px;
        top: -28px;
    }
    
    .group-average-marker::after {
        border-left: 5px solid transparent;
        border-right: 5px solid transparent;
        border-top: 5px solid rgba(255, 255, 255, 0.95);
        bottom: -5px;
    }
}
</style>

<div class="custom-course-infobar">
    <div class="infobar-content">
        <div class="progress-section">
            <!-- For educators, show classroom progress as main progress -->
            <?php if ( $is_educator ) : ?>
                <div class="progress-label"><?php echo esc_html( $classroom_progress ); ?>% Classroom Progress</div>
            <?php else : ?>
                <div class="progress-label"><?php echo esc_html( $percentage ); ?>% Complete</div>
            <?php endif; ?>
            
            <div class="progress-bar-wrapper">
                <?php if ( !$is_educator && $percentage > 0 ) : ?>
                    <div class="user-progress-marker" style="left: <?php echo esc_attr( $percentage ); ?>%;">
                        Your Progress: <?php echo esc_html( $percentage ); ?>%
                    </div>
                <?php endif; ?>
                <?php if ( $show_group_average && $classroom_progress > 0 ) : ?>
                    <div class="classroom-progress-marker" style="left: <?php echo esc_attr( $classroom_progress ); ?>%;">
                        Classroom Progress: <?php echo esc_html( $classroom_progress ); ?>%
                    </div>
                <?php endif; ?>
                <?php if ( !$is_educator && $show_group_average && $group_average > 0 ) : ?>
                    <div class="group-average-marker" style="left: <?php echo esc_attr( $group_average ); ?>%;">
                        Group Avg: <?php echo esc_html( $group_average ); ?>%
                    </div>
                <?php endif; ?>
                <div class="progress-bar-bg">
                    <?php if ( $show_group_average && $classroom_progress > 0 ) : ?>
                        <div class="classroom-progress-bar" style="width: <?php echo esc_attr( $classroom_progress ); ?>%;"></div>
                    <?php endif; ?>
                    <?php if ( !$is_educator && $show_group_average && $group_average > 0 ) : ?>
                        <div class="group-average-bar" style="width: <?php echo esc_attr( $group_average ); ?>%;"></div>
                    <?php endif; ?>
                    <?php if ( !$is_educator ) : ?>
                    <div class="progress-bar-fill" style="width: <?php echo esc_attr( $percentage ); ?>%;"></div>
                    <?php endif; ?>
                </div>
            </div>
            <!-- Adjust lesson count display for educators -->
            <?php if ( $is_educator ) : ?>
                <?php 
                // Count classroom completed lessons
                $classroom_lessons_completed = 0;
                if (is_array($lessons)) {
                    foreach ($lessons as $lesson) {
                        $l_id = $lesson['post']->ID;
                        $meta_key = "group_{$group_id}_course_{$course_id}_lesson_{$l_id}_complete";
                        if (groups_get_groupmeta($group_id, $meta_key) === 'yes') {
                            $classroom_lessons_completed++;
                        }
                    }
                }
                ?>
                <div class="lesson-count"><?php echo esc_html( $classroom_lessons_completed ); ?> / <?php echo esc_html( $lessons_count ); ?> Lessons</div>
            <?php else : ?>
                <div class="lesson-count"><?php echo esc_html( $completed_lessons ); ?> / <?php echo esc_html( $lessons_count ); ?> Lessons</div>
            <?php endif; ?>
        </div>
        
        <?php if ( false ) : ?>
            <div class="group-progress-info">
                <?php if ( isset( $lesson_id ) && $classroom_completed ) : ?>
                    <span class="emoji">🏆</span>
                    <span>This lesson has been marked as completed for the entire classroom!</span>
                <?php elseif ( $percentage >= 100 ) : ?>
                    <span class="emoji">🌟</span>
                    <span>Congratulations! You've completed all <?php echo esc_html( $lessons_count ); ?> lessons in this course.</span>
                <?php elseif ( $percentage > $group_average && $percentage > $classroom_progress ) : ?>
                    <span class="emoji">🎉</span>
                    <span>You've completed <?php echo esc_html( $completed_lessons ); ?> of <?php echo esc_html( $lessons_count ); ?> lessons - you're ahead of both classroom and group averages!</span>
                <?php elseif ( $percentage > $group_average ) : ?>
                    <span class="emoji">🎯</span>
                    <span>You've completed <?php echo esc_html( $completed_lessons ); ?> of <?php echo esc_html( $lessons_count ); ?> lessons - ahead of the group average!</span>
                <?php elseif ( $percentage > $classroom_progress ) : ?>
                    <span class="emoji">📈</span>
                    <span>You've completed <?php echo esc_html( $completed_lessons ); ?> of <?php echo esc_html( $lessons_count ); ?> lessons - ahead of the classroom average!</span>
                <?php elseif ( $percentage < $group_average && $percentage < $classroom_progress ) : ?>
                    <span class="emoji">💪</span>
                    <span>You've completed <?php echo esc_html( $completed_lessons ); ?> of <?php echo esc_html( $lessons_count ); ?> lessons. Both classroom and group averages are higher - keep going!</span>
                <?php elseif ( $percentage < $group_average ) : ?>
                    <span class="emoji">�</span>
                    <span>You've completed <?php echo esc_html( $completed_lessons ); ?> of <?php echo esc_html( $lessons_count ); ?> lessons. The group average is higher at <?php echo esc_html( $group_average ); ?>%.</span>
                <?php elseif ( $percentage < $classroom_progress ) : ?>
                    <span class="emoji">📝</span>
                    <span>You've completed <?php echo esc_html( $completed_lessons ); ?> of <?php echo esc_html( $lessons_count ); ?> lessons. The classroom average is higher at <?php echo esc_html( $classroom_progress ); ?>%.</span>
                <?php elseif ( $percentage == $group_average || $percentage == $classroom_progress ) : ?>
                    <span class="emoji">✨</span>
                    <span>You've completed <?php echo esc_html( $completed_lessons ); ?> of <?php echo esc_html( $lessons_count ); ?> lessons - right on par with the average!</span>
                <?php else : ?>
                    <span class="emoji">🔍</span>
                    <span>You've completed <?php echo esc_html( $completed_lessons ); ?> of <?php echo esc_html( $lessons_count ); ?> lessons in this course.</span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
<div class="action-buttons">
            <?php if ( $is_educator ) : ?>
                <!-- Status display for educators -->
                <?php if ( isset( $lesson_id ) && $classroom_completed ) : ?>
                    <span class="status-button in-progress completed-status">Classroom Completed</span>
                <?php elseif ( $classroom_progress == 100 ) : ?>
                    <span class="status-button in-progress completed-status">Course Completed for Classroom</span>
                <?php elseif ( $classroom_progress > 0 ) : ?>
                    <span class="status-button in-progress"><?php echo esc_html( $classroom_lessons_completed ); ?> of <?php echo esc_html( $lessons_count ); ?> Lessons Complete</span>
                <?php else : ?>
                    <span class="status-button in-progress not-started-status">No Classroom Progress yet</span>
                <?php endif; ?>
                
                <!-- Continue button for educators -->
                <?php if ( $continue_url ) : ?>
                    <a href="<?php echo esc_url( $continue_url ); ?>" class="status-button continue-button">View Program</a>
                <?php endif; ?>
            <?php else : ?>
                <!-- Status display for students -->
                <?php if ( isset( $lesson_id ) && $classroom_completed ) : ?>
                    <span class="status-button in-progress completed-status">Classroom Completed</span>
                <?php elseif ( $percentage == 100 ) : ?>
                    <span class="status-button in-progress completed-status">Course Completed</span>
                <?php elseif ( $percentage > 0 ) : ?>
                    <span class="status-button in-progress"><?php echo esc_html( $completed_lessons ); ?> of <?php echo esc_html( $lessons_count ); ?> Lessons Complete</span>
                <?php else : ?>
                    <span class="status-button in-progress not-started-status">Not Started</span>
                <?php endif; ?>
                
                <!-- Continue button for students -->
                <?php if ( $continue_url && $percentage < 100 ) : ?>
                    <?php if ( $percentage == 0 ) : ?>
                        <a href="<?php echo esc_url( $continue_url ); ?>" class="status-button continue-button">Start Program</a>
                    <?php else : ?>
                        <a href="<?php echo esc_url( $continue_url ); ?>" class="status-button continue-button">Continue Program</a>
                    <?php endif; ?>
                <?php elseif ( $percentage == 100 ) : ?>
                    <a href="<?php echo esc_url( $continue_url ); ?>" class="status-button continue-button" style="background: #4CAF50;">View Course</a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <?php if ( $last_activity ) : ?>
        <div class="last-activity">Last Activity on <?php echo esc_html( $last_activity ); ?></div>
    <?php endif; ?>
</div>
