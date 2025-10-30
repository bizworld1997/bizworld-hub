<?php 

$other_classrooms = get_current_user_school_classrooms();
$assessment_classrooms = get_assessment_classrooms($assessment_id);
$ld_classrooms = [];

if(!empty($other_classrooms) && is_array($other_classrooms)){
    foreach($other_classrooms as $bp_classroom){
        $ld_group_id = bp_ld_sync( 'buddypress' )->helpers->getLearndashGroupId( $bp_classroom );
        $ld_classrooms[] = $ld_group_id;
    }
}

// Merge and remove duplicates so that assessment's classrooms come first
$sorted_classrooms = array_unique(array_merge($assessment_classrooms, $ld_classrooms));

?>

<table class="school-classroom-table">
    <thead>
        <tr>
            <th class="classroom_name"><?php _e('Name', 'bzw-theme'); ?></th>
            <th class="classroom_program"><?php _e('Program', 'bzw-theme'); ?></th>
            <!-- <th class="classroom_grade"><?php _e('Grade', 'bzw-theme'); ?></th> -->
            <th class="classroom_action"></th>      
        </tr>
    </thead>
    <tbody>
        <?php
            foreach ($sorted_classrooms as $classroom_id) {
                //we should get the bp group id
                $bp_group_id = get_post_meta($classroom_id, '_sync_group_id', true);    
                $is_assessment_classroom = in_array($classroom_id, $assessment_classrooms);
                $classroom = groups_get_group($bp_group_id);
                ?>
                <tr id="<?php echo esc_attr($classroom_id);?>" class="classroom<?php echo $is_assessment_classroom ? ' selected' : ''; ?>">
                    <td class="classroom_name">
                        <a target="_blank" href="<?php echo esc_url(bp_get_group_permalink($classroom)); ?>">
                            <?php echo esc_html($classroom->name); ?>
                        </a>
                    </td>
                    <td class="classroom_program">
                        <?php                 
                            $group_type = bp_groups_get_group_type($classroom->id);
                            $group_type_object = bp_groups_get_group_type_object($group_type);
                            if(! is_null($group_type_object)) :
                                $program = $group_type_object->labels['name'];
                                echo esc_html($program);
                            endif;
                        ?>
                    </td>
                    <!-- <td class="classroom_grade">
                        < ?php echo esc_html(groups_get_groupmeta($classroom->id, 'classroom_grade')); ?>
                    </td> -->
                    <td class="classroom_action">
                        <div class="toggle-btn toggle-classroom-assessment<?php echo $is_assessment_classroom ? ' active' : ''; ?>"
                                data-classroom-id="<?php echo esc_attr($classroom->id); ?>"
                                data-bp-classroom-name="<?php echo esc_attr($classroom->name); ?>" 
                                type="button" 
                                data-bp-tooltip-pos="left"
                                data-bp-tooltip="<?php esc_attr_e('Set as assessment for this Classroom', 'bzw-theme'); ?>"
                            >
                            <input type="checkbox" class="cb-value" <?php echo $is_assessment_classroom ? 'checked' : ''; ?> />
                            <span class="round-btn"></span>
                        </div>
                    </td>
                </tr>
                <?php
            }     
        ?>
    </tbody>
</table>
