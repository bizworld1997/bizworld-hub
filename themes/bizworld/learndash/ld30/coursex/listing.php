<?php
if (!defined('ABSPATH')) exit;


$user_id = get_current_user_id();
$user_courses = learndash_user_get_enrolled_courses($user_id);

echo '<div class="program-learn-wrapper">';
echo '<div class="all-courses-wrapper">';
echo '<div> this is custom display</div>';

    $course = get_post($course_id);
    $course_link = get_permalink($course_id);
       
    // Lessons & Sections
    $lessons = learndash_course_get_steps_by_type($course_id, 'lesson');
    $sections = learndash_30_get_course_sections($course_id);

    echo '<div class="course-block">';

    if (!empty($sections)) {
        foreach ($sections as $section) {
            if (empty($section->steps)) continue;

            echo '<div class="ld-section-title">' . esc_html($section->post_title) . '</div>';

            $lesson_posts = array_map('get_post', $section->steps);
            $lesson_chunks = array_chunk($lesson_posts, 2);

            foreach ($lesson_chunks as $chunk) {
                echo '<div class="ld-lesson-grid-row">';
                foreach ($chunk as $lesson) {
                    if (!$lesson) continue;
                    $lesson_id = $lesson->ID;
                    $completed = learndash_is_lesson_complete($user_id, $lesson_id, $course_id);
                    $link = learndash_get_step_permalink($lesson_id, $course_id);
                    echo $completed
                    ? '<div class="ld-item-list-item completed">'
                    : '<div class="ld-item-list-item ">';
                    echo '<a class="ld-item-name" href="' . esc_url($link) . '">';
                    echo esc_html($lesson->post_title);
                    
                    echo '</a>';
                    echo '<div class="custom-lesson-icon">';
                    echo $completed
                    ? '<span class="lesson-status-custom" id="done">✔</span>'
                    : '<span class="lesson-status-custom" id="pending"> </span>';
                    echo '</div>';
                    echo '</div>';
                }
                echo '</div>';
            }
        }
    }

    echo '</div>';

echo '</div>';
$program = get_post( $course_id );

if ( $program && ! empty( $program->post_content ) ) {
    $lines = explode( "\n", trim( $program->post_content ) );

    echo '
    <div class="learning-objectives">
        <div class="learning-objectives-block">
            <div class="ld-section-title">' . __( "Get Ready To", "bzw-theme" ) . '</div>
            <ul>';
    
    foreach ( $lines as $line ) {
        if ( trim( $line ) !== '' ) {
            echo '<li>' . esc_html( $line ) . '</li>';
        }
    }

    echo '
            </ul>
        </div>
    </div>';
}
echo '</div>';

echo '</div>'
?>
