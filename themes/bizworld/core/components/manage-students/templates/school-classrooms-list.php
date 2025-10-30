<?php 
// Initialize variables to handle both new and existing student scenarios
$student_classroom = ''; 
$student_id = isset($student_id) ? $student_id : null;

// Retrieve student's current classroom if student ID exists
if ($student_id && function_exists('get_student_classroom_for_year')) {
    $student_classroom = get_student_classroom_for_year($student_id);
}
?>

<table class="school-classroom-table">
    <thead>
        <tr>
            <th class="classroom_name"><?php _e('Name', 'bzw-theme'); ?></th>
            <th class="classroom_program"><?php _e('Program', 'bzw-theme'); ?></th>
            <!-- <th class="classroom_grade"><?php _e('Grade', 'bzw-theme'); ?></th> -->
            <th class="classroom_action"><?php _e('Action', 'bzw-theme'); ?></th>
        </tr>
    </thead>
    <tbody>
    <?php 
    foreach ($classrooms as $classroom_id) :
        $classroom = groups_get_group($classroom_id);
        
        // Get current students count for this classroom
        $current_students_count = count(get_classroom_students($classroom_id));
        $student_seats_limit = CLASSROOM_BASE_SEATS;
        $available_students_seats = $student_seats_limit - $current_students_count;
        
        // Determine if this is the current student's classroom
        $is_student_classroom = $classroom_id == $student_classroom;
        
        // Determine if classroom is full
        $is_classroom_full = $current_students_count >= $student_seats_limit;
    ?>
        <tr id="<?php echo esc_attr($classroom->id); ?>"
            current-seats-count="<?php echo esc_attr($current_students_count); ?>" 
            student-seats-limit="<?php echo esc_attr($student_seats_limit); ?>" 
            available-students-seats="<?php echo esc_attr($available_students_seats); ?>" 
            data-student-classroom="<?php echo esc_attr($student_classroom); ?>" 
            class="classroom<?php 
                echo $is_student_classroom ? ' selected' : ''; 
                echo $is_classroom_full ? ' classroom-full' : ''; 
            ?>"
        >
            <td class="classroom_name">
                <a target="_blank" href="<?php echo esc_url(bp_get_group_permalink($classroom)); ?>">
                    <?php echo esc_html($classroom->name); ?>
                </a>
            </td>
            <td class="classroom_program">
                <?php
                $group_type = bp_groups_get_group_type($classroom->id);
                $group_type_object = bp_groups_get_group_type_object($group_type);
                if (!is_null($group_type_object)) :
                    $program = $group_type_object->labels['name'];
                    echo esc_html($program);
                endif;
                ?>
            </td>
            <!-- <td class="classroom_grade">
                < ?php echo esc_html(groups_get_groupmeta($classroom->id, 'classroom_grade')); ?>
            </td> -->
            <td class="classroom_action"  data-bp-tooltip-pos="left"
                    <?php 
                         if ($is_classroom_full && !$is_student_classroom) { ?>
                     data-bp-tooltip="
                            <?php esc_attr_e('This classroom is full and cannot accept more students.', 'bzw-theme');
                         }
                     ?>">
                <div class="toggle-btn toggle-classroom-student<?php 
                    echo $is_student_classroom ? ' active' : ''; 
                    echo $is_classroom_full && !$is_student_classroom ? ' disabled' : ''; 
                ?>"
                     data-classroom-id="<?php echo esc_attr($classroom->id); ?>"
                     data-bp-classroom-name="<?php echo esc_attr($classroom->name); ?>"
                     type="button"
                     data-bp-tooltip-pos="left"
                     data-bp-tooltip="<?php 
                         if ($is_classroom_full && !$is_student_classroom) {
                             esc_attr_e('This classroom is full and cannot accept more students.', 'bzw-theme');
                         } else {
                             esc_attr_e('Assign the student to this Classroom', 'bzw-theme');
                         }
                     ?>"
                >
                    <input type="checkbox" 
                           class="cb-value" 
                           <?php 
                           echo $is_student_classroom ? 'checked' : ''; 
                           echo $is_classroom_full && !$is_student_classroom ? 'disabled' : ''; 
                           ?> 
                    />
                    <span class="round-btn"></span>
                </div>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<?php 
// You might want to add some additional JavaScript to handle the disabled state
// This is just a suggestion and would need to be customized to your specific implementation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const toggleButtons = document.querySelectorAll('.toggle-classroom-student');
    
    toggleButtons.forEach(button => {
        if (button.classList.contains('disabled')) {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                alert('<?php _e('This classroom is full and cannot accept more students.', 'bzw-theme'); ?>');
            });
        }
    });
});
</script>