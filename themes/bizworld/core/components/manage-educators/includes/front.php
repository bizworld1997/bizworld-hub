

<?php 

/* manage educators */
add_action('bp_init', 'setup_educators_group_nav' );
function setup_educators_group_nav(){
    global $bp; 
    $user_access = false;
    $group_link = '';
	
    if( bp_is_active('groups') && !empty($bp->groups->current_group) ){

		$group_type = bp_groups_get_group_type( $bp->groups->current_group->id );
		$is_school = is_school($bp->groups->current_group->id) ? true : false;
        $group_link = $bp->root_domain . '/' . bp_get_groups_root_slug() . '/' . $bp->groups->current_group->slug . '/';
        
        // Set user access based on group type, similar to manage-students logic
        $user_access = $is_school ? is_bzw_manager_not_educator() : $bp->groups->current_group->user_has_access;
	
$user = wp_get_current_user();
$is_educator = in_array( 'educator', (array) $user->roles, true );
$is_admin    = in_array( 'administrator', (array) $user->roles, true );

if ( is_bzw_manager() && ( ! $is_educator || $is_admin ) ) {
    bp_core_new_subnav_item([
        'name'            => __('Educators', 'bzw-theme'),
        'slug'            => 'educators',
        'parent_url'      => $group_link,
        'parent_slug'     => $bp->groups->current_group->slug,
        'screen_function' => 'educators_bp_group',
        'position'        => 20,
        'user_has_access' => bp_is_item_admin() || is_super_admin(),
        'item_css_id'     => 'educators'
    ]);
}

    }

}

function educators_bp_group() {

    add_action('bp_template_title', 'educators_screen_title');
    add_action('bp_template_content', 'educators_screen_content');

    $templates = array('groups/single/plugins.php', 'plugin-template.php');
    if (strstr(locate_template($templates), 'groups/single/plugins.php')) {
        bp_core_load_template(apply_filters('bp_core_template_plugin', 'groups/single/plugins'));
    } else {
        bp_core_load_template(apply_filters('bp_core_template_plugin', 'plugin-template'));
    }

}

function educators_screen_title() {
	_e( 'Educators', 'bzw-theme' );
}

function educators_screen_content() {

	/* if(is_school(bp_get_current_group_id())){
		get_school_educators_from_classrooms_and_move_them_to_school(bp_get_current_group_id()); //TODO remove after looping trough all schools
		require_once MTE_TEMPLATE_DIR . 'create-educator.php' ;
		require_once MTE_TEMPLATE_DIR . 'school-educators-list.php' ;
		
	}else{
		require_once MTE_TEMPLATE_DIR . 'classroom-educators-list.php' ;
	}	 */
	/* require_once MTE_TEMPLATE_DIR . 'create-educator.php' ;
	require_once MTE_TEMPLATE_DIR . 'educators-list.php' ; */
	$is_school = true; //is_school(bp_get_current_group_id()) ? true : false; //TODO remove after looping trough all schools 
    //if ($is_school) get_school_educators_from_classrooms_and_move_them_to_school(bp_get_current_group_id()); //TODO remove after looping trough all schools
	if ($is_school) require_once MTE_TEMPLATE_DIR . 'create-educator.php' ;
			
	require_once MTE_TEMPLATE_DIR . 'educators-list.php';

}

function educators_groups_forbidden($names){
	
	array_push( $names , 'educators' );

	return $names;
}

function educators_count( $count, $nav_item, $displayed_nav ) {

	if ( $nav_item->slug == 'educators' ) {
		$count = true;
	}

    return $count;

}

add_filter('bp_nouveau_nav_has_count', 'educators_count', 99, 3 );

add_filter('groups_forbidden_names', 'educators_groups_forbidden' , 1);

add_filter('bp_nouveau_get_nav_count', 'educators_count_int', 99, 3);

function educators_count_int($count, $nav_item, $displayed_nav) {
    if ($nav_item->slug == 'educators') {
        $group_id = bp_get_current_group_id();
        $group_members = groups_get_group_members(array(
            'group_id' => $group_id,
            'group_role' => array('admin', 'mod'),
        ));

        $educator_count = 0;

        foreach ($group_members['members'] as $member) {
            $user_id = $member->ID;
            $user = get_userdata($user_id);
            
            // Check if user roles include 'educator' role but exclude administrators
            if ($user && in_array('educator', $user->roles) && !in_array('administrator', $user->roles)) {
                $educator_count++;
            }
        }

        //$group_type = bp_groups_get_group_type($group_id);

        if (is_school($group_id)) {
            $group_members = groups_get_group_members(array(
                'group_id' => $group_id,
                'group_role' => array('member'),
            ));

            foreach ($group_members['members'] as $member) {
                $user_id = $member->ID;
                $user = get_userdata($user_id);
                
                // Check if user roles include 'educator' role but exclude administrators
                if ($user && in_array('educator', $user->roles) && !in_array('administrator', $user->roles)) {
                    $educator_count++;
                }
            }
        }

        $count = $educator_count;
    }

    return $count;
}
