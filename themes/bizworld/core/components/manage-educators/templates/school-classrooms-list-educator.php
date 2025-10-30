<?php
// ===== REWRITTEN PHP TEMPLATE (school-classrooms-list-educator.php) =====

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

<!-- Add CSS for the new classroom selectors -->
<style>
.new-educator-classroom-toggle {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 50px;
    height: 30px;
    border: 2px solid #ddd;
    border-radius: 15px;
    background: #f9f9f9;
    cursor: pointer;
    transition: all 0.3s ease;
    position: relative;
}

.new-educator-classroom-toggle:hover {
    border-color: #007cba;
    background: #f0f8ff;
}

.new-educator-classroom-toggle[data-educator-selected="true"] {
    border-color: #00a32a;
    background: #00a32a;
}

.new-educator-classroom-toggle .toggle-indicator {
    width: 20px;
    height: 20px;
    border-radius: 50%;
    background: #fff;
    transition: all 0.3s ease;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.new-educator-classroom-toggle[data-educator-selected="true"] .toggle-indicator {
    background: #fff;
    transform: translateX(15px);
}

.new-educator-classroom-toggle[data-educator-selected="false"] .toggle-indicator {
    transform: translateX(-15px);
}

.classroom.selected {
    background-color: #e6f7e6 !important;
    border-left: 4px solid #00a32a !important;
}
</style>

<?php
foreach ($sorted_classrooms as $classroom_id) {
    $classroom = groups_get_group($classroom_id);
    $is_educator_classroom = in_array($classroom_id, $educator_classroom_ids);
?>
<div id="classroom-<?php echo esc_attr($classroom->id); ?>"
    class="classroom<?php echo $is_educator_classroom ? ' selected' : ''; ?>"
    data-classroom-id="<?php echo esc_attr($classroom->id); ?>">
    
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
    
    <div class="classroom_action">
        <!-- NEW TOGGLE BUTTON - Different class names to avoid conflicts -->
        <div class="new-educator-classroom-toggle"
             id="toggle-classroom-<?php echo esc_attr($classroom->id); ?>"
             data-classroom-id="<?php echo esc_attr($classroom->id); ?>"
             data-classroom-name="<?php echo esc_attr($classroom->name); ?>"
             data-educator-selected="<?php echo $is_educator_classroom ? 'true' : 'false'; ?>"
             data-bp-tooltip-pos="left"
             data-bp-tooltip="<?php echo $is_educator_classroom ? 'Remove educator from this classroom' : 'Assign educator to this classroom'; ?>"
             role="button"
             tabindex="0">
            
            <!-- Hidden checkbox for form submission -->
            <input type="checkbox" 
                   class="new-educator-checkbox" 
                   name="classroom_ids[]" 
                   value="<?php echo esc_attr($classroom->id); ?>"
                   <?php echo $is_educator_classroom ? 'checked' : ''; ?>
                   style="display: none;">
            
            <!-- Visual toggle indicator -->
            <div class="toggle-indicator"></div>
        </div>
    </div>
</div>
<?php
}
?>