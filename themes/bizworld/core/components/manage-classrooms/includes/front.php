

<?php 

/* Assessment View */
add_action('bp_init', 'setup_assessment_group_nav' );
function setup_assessment_group_nav(){
    global $bp; 
    $user_access = false;
    $group_link = '';
	
    if( bp_is_active('groups') && !empty($bp->groups->current_group) ){

        $is_school = is_school(bp_get_current_group_id()) ? true : false;	
        $group_link = $bp->root_domain . '/' . bp_get_groups_root_slug() . '/' . $bp->groups->current_group->slug . '/';
        $user_access = $bp->groups->current_group->user_has_access;
	
		if ( is_bzw_manager() && !$is_school ) {
			bp_core_new_subnav_item( array( 
				'name' =>  __( 'Assessment', 'bzw-theme' ),
				'slug' => 'assessment',
				'parent_url' => $group_link, 
				'parent_slug' => $bp->groups->current_group->slug,
				'screen_function' => 'assessment_bp_group', 
				'position' => 15, 
				'user_has_access' => $user_access, 
				//'site_admin_only' => true,
				'item_css_id' => 'assessment' 
			));
		}
    }

}

function assessment_bp_group() {

    add_action('bp_template_title', 'assessment_screen_title');
    add_action('bp_template_content', 'assessment_screen_content');

    $templates = array('groups/single/plugins.php', 'plugin-template.php');
    if (strstr(locate_template($templates), 'groups/single/plugins.php')) {
        bp_core_load_template(apply_filters('bp_core_template_plugin', 'groups/single/plugins'));
    } else {
        bp_core_load_template(apply_filters('bp_core_template_plugin', 'plugin-template'));
    }

}

function assessment_screen_title() {
	_e( 'Assessment', 'bzw-theme' );
}

function assessment_screen_content() {

	$is_school = is_school(bp_get_current_group_id()) ? true : false;
    
	if (! $is_school) require_once MCL_TEMPLATE_DIR . 'assessment.php' ;			

}

function assessment_groups_forbidden($names){
	
	array_push( $names , 'assessment' );

	return $names;
}

function assessment_count( $count, $nav_item, $displayed_nav ) {

	if ( $nav_item->slug == 'assessment' ) {
		$count = true;
	}

    return $count;

}

add_filter('bp_nouveau_nav_has_count', 'assessment_count', 99, 3 );

add_filter('groups_forbidden_names', 'assessment_groups_forbidden' , 1);

function assessment_count_int($count, $nav_item, $displayed_nav) {
    if ($nav_item->slug == 'assessment') {
        $group_id = bp_get_current_group_id();
        
        // Get the group's type (pre or post assessment)
        $group_type = bp_groups_get_group_type($group_id);
        
        // Query assessments based on the group type
        $assessment_args = array(
            'post_type' => 'sfwd-quiz',
            'posts_per_page' => -1,
            'tax_query' => array(
				'relation' => 'OR',
				array(
					'taxonomy' => 'pre_assessment_program',
					'field' => 'slug',
					'terms' => $group_type
				),
				array(
					'taxonomy' => 'post_assessment_program',
					'field' => 'slug',
					'terms' => $group_type
				)
			)
        );
        
        $assessment_query = new WP_Query($assessment_args);
        $count = $assessment_query->post_count;
        
        wp_reset_postdata();
    }
    
    return $count;
}
add_filter('bp_nouveau_get_nav_count', 'assessment_count_int', 99, 3);