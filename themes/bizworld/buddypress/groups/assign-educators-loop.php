<?php

global $bp;
$group_link = $bp->root_domain . '/' . bp_get_groups_root_slug() . '/' . $bp->groups->current_group->slug . '/';
$educators_tab = $group_link . 'educators';
$classroom_id = bp_get_group_id();
$school_id = is_school(bp_get_current_group_id()) ? bp_get_current_group_id() : bp_get_parent_group_id(bp_get_current_group_id());
$school_name = bp_get_group_name(groups_get_group($school_id));
$all_added_educators = get_classroom_educators($classroom_id);

// Filter out administrators from added educators list
$added_educators = array();
foreach ($all_added_educators as $educator_id) {
    $user = get_userdata($educator_id);
    // Only include if they're not an administrator
    if ($user && !in_array('administrator', (array)$user->roles)) {
        $added_educators[] = $educator_id;
    }
}

$this_classroom_name = bp_get_group_name();
$default_checked_classrooom = '';

ob_start();
include BZW_THEME_PATH . 'template-parts/preloader.php';
$preloader = ob_get_clean();

$all_current_educators = get_classroom_educators($classroom_id);
// Filter out administrators from current classroom educators
$current_classroom_educators = array();
foreach ($all_current_educators as $educator_id) {
    $user = get_userdata($educator_id);
    // Only include if they're not an administrator
    if ($user && !in_array('administrator', (array)$user->roles)) {
        $current_classroom_educators[] = $educator_id;
    }
}

$bp_tooltip = esc_attr__('Assign this educator to the Classroom', 'bzw-theme' );
$default_checked_classrooom = $classroom_id;

$all_educators = get_classroom_educators($classroom_id);
// Filter out administrators from educators list
$educators = array();
foreach ($all_educators as $educator_id) {
    $user = get_userdata($educator_id);
    // Only include if they're not an administrator
    if ($user && !in_array('administrator', (array)$user->roles)) {
        $educators[] = $educator_id;
    }
}

$school_educators = get_school_educators($school_id);

// Filter out administrators from the school educators list
$filtered_school_educators = array();
foreach ($school_educators as $educator_id) {
    $user = get_userdata($educator_id);
    // Only include if they're not an administrator
    if ($user && !in_array('administrator', (array)$user->roles)) {
        $filtered_school_educators[] = $educator_id;
    }
}
$school_educators = $filtered_school_educators;

$bp_tooltip_demote = sprintf(esc_attr__('Remove this educator from %s', 'bzw-theme'),$this_classroom_name);

if( !empty($educators) ) { //there is at least a educator
    ?>

    <div class="outer-educators-container">
        <div class="bzw-preloader-assign" style="display: none;">
            <?php echo $preloader; ?>
        </div>
        <div class="educators-container">
            <div class="educators-list-head assign-year">
                <div class="assign-from-label">
                    <?php _e( sprintf( __( 'Assign educators of <span>%s</span>', 'bzw-theme' ), $school_name ) ); ?>  
                </div>
            </div>          
            <ul class="educators-list">
                <li class="bzw-preloader" style="display: none;">
                    <?php echo $preloader;  ?>
                </li>
                <?php
                foreach ( $school_educators as $educator ) {
                    if(in_array($educator, $current_classroom_educators)){
                        continue;
                    }
                ?>
                <li id="<?php echo esc_attr($educator); ?>" class="educator">
                    <div class="item-avatar educator-avatar">
                        <a href="<?php echo esc_url( bp_core_get_user_domain( $educator ) ); ?>">
                            <img src="<?php echo BZW_IMG_PATH . 'avatar.svg'; ?>" class="avatar" alt=""/>
                        </a>
                    </div>
                    <div class="educator-name">
                        <div class="list-title member-name">
                            <a target="_blank" href="<?php echo esc_url( bp_core_get_user_domain( $educator ) ); ?>">
                                <?php echo esc_html(bp_core_get_user_displayname($educator)); ?>
                            </a>
                        </div>
                    </div>
                    <div class="educator-username">
                        <?php
                        $educator_object = get_userdata($educator);
                        $educator_username =  $educator_object->user_login;
                        echo esc_html($educator_username);
                        ?>
                    </div>
                    <div class="educator-action">
                        <button class="toggle-btn toggle-classroom-educator"
                                data-educator_id="<?php echo esc_attr($educator); ?>"
                                data-bp-user-name="<?php echo esc_attr(bp_core_get_user_displayname($educator)); ?>" 
                                type="button" class="button toggle-classroom-educator"
                                data-bp-tooltip-pos="left"
                                data-bp-tooltip="<?php echo $bp_tooltip; ?>"> 
                            <span class="icons" aria-hidden="true"></span> <span class="bp-screen-reader-text">
                        </span>
                        </button>
                    </div>
                </li>
                <?php
                }
                ?>
            </ul>
        </div>
        <div class="added-educators-container">
            <div class="added-educators-list-head assign-year">    
                <?php _e( sprintf( __( 'to <span>%s</span>', 'bzw-theme' ), $this_classroom_name ) ); ?>                     
            </div>
            <ul class="added-educators-list">
                <?php
                foreach ( $added_educators as $educator ) {
                ?>
                <li id="<?php echo esc_attr($educator); ?>" class="educator">
                    <div class="item-avatar educator-avatar">
                        <a href="<?php echo esc_url( bp_core_get_user_domain( $educator ) ); ?>">
                            <img src="<?php echo BZW_IMG_PATH . 'avatar.svg'; ?>" class="avatar" alt=""/>
                        </a>
                    </div>
                    <div class="educator-name">
                        <div class="list-title member-name">
                            <a target="_blank" href="<?php echo esc_url( bp_core_get_user_domain( $educator ) ); ?>">
                                <?php echo esc_html(bp_core_get_user_displayname($educator)); ?>
                            </a>
                        </div>
                    </div>
                    <div class="educator-username">
                        <?php
                            $educator_object = get_userdata($educator);
                            $educator_username =  $educator_object->user_login;
                            echo esc_html($educator_username);
                        ?>
                    </div>
                    <div class="educator-action">
                        <button class="toggle-btn toggle-classroom-educator selected"
                                data-educator_id="<?php echo esc_attr($educator); ?>"
                                data-bp-user-name="<?php echo esc_attr(bp_core_get_user_displayname($educator)); ?>" 
                                type="button" class="button toggle-classroom-educator"
                                data-bp-tooltip-pos="left"
                                data-bp-tooltip="<?php echo $bp_tooltip_demote; ?>"> 
                            <span class="icons" aria-hidden="true"></span> <span class="bp-screen-reader-text">
                        </span>
                        </button>
                    </div>
                </li>
                <?php
                }
                ?>
            </ul>
        </div>  
    </div>

    <?php

}else{
    _e(sprintf('There are no educators in this Classroom. You may Assign educators from the previous Year or create new educator(s) from <a target="_blank" href="%s">here</a>.', $educators_tab), 'bzw-theme'); 
}
