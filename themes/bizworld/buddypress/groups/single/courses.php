<?php
if (!defined('ABSPATH')) exit;

// Get current group ID and user
$group_id = bp_get_group_id();
$user_id = get_current_user_id();

// Get courses linked to this group (BuddyBoss/LD integration)
$courses = apply_filters('bp_ld_group_courses', learndash_group_enrolled_courses($group_id));

if (empty($courses)) {
    echo '<div class="bb-group-courses-none">' . __('No courses found for this group.', 'bzw-theme') . '</div>';
    return;
}

echo '<div class="bb-group-courses-grid-wrapper">';
foreach ($courses as $course_id) {
    $course = get_post($course_id);
    if (!$course) continue;
    $course_link = get_permalink($course_id);
    $completed = learndash_course_completed($user_id, $course_id);
    echo '<div class="bb-group-course-card' . ($completed ? ' completed' : '') . '">';
    echo '<a href="' . esc_url($course_link) . '">';
    echo get_the_post_thumbnail($course_id, 'medium', ['class' => 'bb-group-course-thumb']);
    echo '<div class="bb-group-course-title">' . esc_html($course->post_title) . '</div>';
    echo '</a>';
    echo $completed
        ? '<span class="bb-group-course-status done">✔ ' . __('Completed', 'bzw-theme') . '</span>'
        : '<span class="bb-group-course-status pending">' . __('In Progress', 'bzw-theme') . '</span>';
    echo '</div>';
}
echo '</div>';
?>
