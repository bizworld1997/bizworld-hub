<?php
// Ensure no duplicates in the classrooms array
$classrooms = array_unique($classrooms);
$classrooms = array_values($classrooms); // Re-index array

$educator_classroom_ids = []; // Array to store classroom IDs where the educator is a member

// Retrieve classrooms where the educator is a member
if (isset($educator_id)) {
    $educator_groups = get_bzw_user_groups($educator_id);
    if (!empty($educator_groups)) {
        $educator_classroom_ids = $educator_groups;
    }
}

// Separate classrooms into two arrays: educator's classrooms and other classrooms
$educator_classrooms = [];
$other_classrooms = [];

foreach ($classrooms as $classroom_id) {
    if (in_array($classroom_id, $educator_classroom_ids)) {
        $educator_classrooms[] = $classroom_id;
    } else {
        $other_classrooms[] = $classroom_id;
    }
}

$sorted_classrooms = array_merge($educator_classrooms, $other_classrooms);

// Final check: Ensure absolutely no duplicates
$sorted_classrooms = array_unique($sorted_classrooms);
$sorted_classrooms = array_values($sorted_classrooms); // Re-index array

?>

<?php
foreach ($sorted_classrooms as $classroom_id) {
    $classroom = groups_get_group($classroom_id);
    $is_educator_classroom = in_array($classroom_id, $educator_classroom_ids);
?>
<div id="<?php echo esc_attr($classroom->id); ?>"
    class="classroom<?php echo $is_educator_classroom ? ' selected' : ''; ?>">
    <div class="classroom_name">
        <a target="_blank" href="<?php echo esc_url(bp_get_group_permalink($classroom)); ?>">
            <?php echo esc_html($classroom->name); ?>
        </a>
    </div>
    <div class="classroom_program">
        <?php
            $group_type = bp_groups_get_group_type($classroom->id);
            $group_type_object = bp_groups_get_group_type_object($group_type);
            if (! is_null($group_type_object)) :
                $program = $group_type_object->labels['name'];
                echo esc_html($program);
            endif;
            ?>
    </div>
    <!-- <td class="classroom_grade">
                        < ?php echo esc_html(groups_get_groupmeta($classroom->id, 'classroom_grade')); ?>
                    </td> -->
    <div class="classroom_action">
        <div class="toggle-btn toggle-classroom-educator<?php echo $is_educator_classroom ? ' active' : ''; ?>"
            data-classroom-id="<?php echo esc_attr($classroom->id); ?>"
            data-bp-classroom-name="<?php echo esc_attr($classroom->name); ?>" type="button" data-bp-tooltip-pos="left"
            data-bp-tooltip="<?php esc_attr_e('Set as educator for this Classroom', 'bzw-theme'); ?>">
            <input type="checkbox" class="cb-value" <?php echo $is_educator_classroom ? 'checked' : ''; ?> />
            <span class="round-btn"></span>
        </div>
    </div>
</div>
<?php
}
?>