<?php

global $bp;
$group_link = $bp->root_domain . '/' . bp_get_groups_root_slug() . '/' . $bp->groups->current_group->slug . '/';
$educators_tab = $group_link . 'educators';
$educators = get_classroom_educators($classroom_id);

if( !empty($educators) ) { // there is at least a educator
    ?>
    <ul class="educators-list">
    <?php
    foreach ( $educators as $educator ) {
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
                <div class="toggle-btn toggle-classroom-educator"
                        data-educator_id="<?php echo esc_attr($educator); ?>"
                        data-bp-user-name="<?php echo esc_attr(bp_core_get_user_displayname($educator)); ?>" 
                        type="button" 
                        data-bp-tooltip-pos="left"
                        data-bp-tooltip="<?php esc_attr_e('Assign this educator to the Classroom', 'bzw-theme' ) ?>">           
                    <input type="checkbox" checked class="cb-value" />
                    <span class="round-btn"></span>
                </div>
            </div>
        </li>
        <?php
    }
    ?>
    </ul>
    <?php

}else{
    _e(sprintf('There are no educators available for this school. Please create a new educator from <a target="_blank" href="%s">here</a>.', $educators_tab), 'bzw-theme'); 
}
