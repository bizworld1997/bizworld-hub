<?php

// ...existing code...

foreach ($lessons as $lesson_id) {
    $percent = 0;
    $completed = false;
    // FAKE DATA for user 11122: 100% for first lesson, 33% for second
    if ($user_id == 11122) {
        if ($lesson_idx === 0) {
            $percent = 100;
            $completed = true;
        } elseif ($lesson_idx === 1) {
            $percent = 33;
            $completed = false;
        } else {
            $completed = learndash_is_lesson_complete($user_id, $lesson_id, $course_id);
            $percent = $completed ? 100 : 0;
        }
    } else if ($user_id == 11116) {
        // 3 lessons completed
        if ($lesson_idx < 3) {
            $percent = 100;
            $completed = true;
        } else {
            $completed = learndash_is_lesson_complete($user_id, $lesson_id, $course_id);
            $percent = $completed ? 100 : 0;
        }
    } else if ($user_id == 11117) {
        // 2 lessons completed, 10% on third
        if ($lesson_idx < 2) {
            $percent = 100;
            $completed = true;
        } elseif ($lesson_idx == 2) {
            $percent = 10;
            $completed = false;
        } else {
            $completed = learndash_is_lesson_complete($user_id, $lesson_id, $course_id);
            $percent = $completed ? 100 : 0;
        }
    } else {
        $completed = learndash_is_lesson_complete($user_id, $lesson_id, $course_id);
        $percent = $completed ? 100 : 0;
    }
    if ($completed) $completed_count++;
    $user_row['lessons'][] = [
        'lesson_id' => $lesson_id,
        'completed' => (bool)$completed,
        'lesson_name' => $lesson_titles[$lesson_id],
        'percent' => $percent
    ];
    $lesson_idx++;
}

// ...existing code...