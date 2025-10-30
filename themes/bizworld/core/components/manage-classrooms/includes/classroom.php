<?php 




/*
* ************** Classes  **************
 */

add_action('bp_actions', 'bzw_remove_group_tabs' );
add_action('bp_actions', 'bzw_remove_profile_settings_general_tab' );
add_action('groups_setup_nav', 'bzw_custom_disable_group_members' );
add_filter('bp_nouveau_get_groups_directory_nav_items', 'bzw_hide_all_groups_create');
add_filter('hide_groups_search', 'bzw_hide_groups_search_for_non_admin', 1);
add_filter('hide_header_forum', '__return_true');
add_action('bp_template_redirect', 'hide_all_members_directory' );
add_filter('wp_get_nav_menu_items', 'hide_menu_items_based_subscription', 10, 3 );
add_filter('bp_nouveau_get_nav_count', 'exclude_bzw_admins_from_members_count', 99, 3);
add_filter('bp_after_has_groups_parse_args', 'exclude_parent_groups_from_groups_loop');
add_filter('bp_nouveau_get_nav_count', 'exclude_parent_groups_from_groups_count', 99, 3);
add_action('wp_ajax_send_students_ids', 'send_students_ids');
add_action('wp_ajax_bzw_ajax_logout_group', 'bzw_ajax_logout_group');

/**
 *  Remove edit Tab
 *
 * @since V2
 */

function bzw_remove_profile_settings_general_tab() {

	if( bp_is_active( 'xprofile' ) && ! is_bzw_admin() ) :	

		bp_core_remove_subnav_item( 'settings', 'general' );
		bp_core_remove_subnav_item( 'profile', 'edit' );

	endif;

}

/**
 * Hide menu items based on membership and profile
 *
 * @since V2
 * @return Array
 */

function hide_menu_items_based_subscription( $items, $menu, $args ) {

	// handle roles
	if ( is_user_logged_in() ) {
		// Get the current user
		$current_user = wp_get_current_user();

		// Check if the user has a specific role (e.g., educator or director)
		if ( in_array( 'educator', $current_user->roles ) || in_array( 'director', $current_user->roles ) ) {
			// Hide items for educators and directors
			if ( $menu->term_id === 344 ) { // english menu
				$items_to_unset = array( 16195, 17830 ); // courses + student textbook

				foreach ( $items as $key => $item ) {
					// Check if the object is a nav_menu_item and the item ID should be unset
					if ( in_array( $item->ID, $items_to_unset ) ) {
						unset( $items[ $key ] );
					}
				}
			}
			if ( $menu->term_id === 345 ) { // french menu
				$items_to_unset = array( 16208, 17831 ); // cours + Manuel de l’élève

				foreach ( $items as $key => $item ) {
					// Check if the object is a nav_menu_item and the item ID should be unset
					if ( in_array( $item->ID, $items_to_unset ) ) {
						unset( $items[ $key ] );
					}
				}
			}
		} elseif ( in_array( 'student', $current_user->roles ) || in_array( 'bzw-student', $current_user->roles ) ) {

			// Hide items for students
			if ( $menu->term_id === 344 ) { // english menu
				$items_to_unset = array( 16202, 16204, 56154 ); // classrom + reports + need help

				foreach ( $items as $key => $item ) {
					// Check if the object is a nav_menu_item and the item ID should be unset
					if ( in_array( $item->ID, $items_to_unset ) ) {
						unset( $items[ $key ] );
					}
				}
			}
			if ( $menu->term_id === 345 ) { // french menu
				$items_to_unset = array( 16223, 16219, 56153 ); // Classes + Résultats + Support

				foreach ( $items as $key => $item ) {
					// Check if the object is a nav_menu_item and the item ID should be unset
					if ( in_array( $item->ID, $items_to_unset ) ) {
						unset( $items[ $key ] );
					}
				}
			}
		}
	}

	// handle subscription
	if ( ! is_bzw_admin() && ! is_active_member() && is_user_logged_in() ) {
		if ( $menu->term_id === 344 || $menu->term_id === 345 ) {
			foreach ( $items as $key => $item ) {		
				unset( $items[$key] );
			}
		}
	}
	
	return $items;
}

function modify_group_courses_nav_label() {
    // Get current group ID
    $group_id = bp_get_current_group_id();

    // Check if it's a community group
    if (is_community_group($group_id)) {
        buddypress()->groups->nav->edit_nav( 
            array( 
                'name' => __('Documentation', 'bzw-theme') ),
                'courses', bp_current_item()
                 
        );
    }

}
// add_filter('bp_actions', 'modify_group_courses_nav_label', 999999);

/**
 * Remove Send Invites & Manage Group tab
 *
 * @since V2
 */

function bzw_remove_group_tabs() {  

    $slug = bp_get_current_group_slug();
    bp_core_remove_subnav_item( $slug, 'invite' );

    if( is_community_group(bp_get_current_group_id()) ) {
        bp_core_remove_subnav_item( $slug, 'educators' );
        bp_core_remove_subnav_item( $slug, 'assessment' );
        bp_core_remove_subnav_item( $slug, 'photos' );
        bp_core_remove_subnav_item( $slug, 'students' );
        // Add the activity tab for all members of community groups
        bp_core_new_subnav_item( array(
            'name' => __( 'Activity', 'buddyboss' ),
            'slug' => 'activity',
            'parent_url' => bp_get_group_permalink( groups_get_current_group() ),
            'parent_slug' => bp_get_current_group_slug(),
            'position' => 20,
            'screen_function' => 'groups_screen_group_activity',
            'user_has_access' => bp_is_active( 'activity' ),
        ) );
        
    }
        
    if ( ! bp_is_group() || is_super_admin() || is_bzw_admin() ) {
        return;
    }

    bp_core_remove_subnav_item( $slug, 'admin' );
    
    //Edited by Yahya, fix conflict that was removing activity tab from cohorts & businesses
    if ( ! in_array(bp_groups_get_group_type(bp_get_current_group_id()), ['business', 'cohort', 'community']) ) {
        bp_core_remove_subnav_item( $slug, 'activity' );
    }

    // Add the admin subnav slug you want to hide in the
    // following array
    $hide_tabs = array(
        'group-avatar' => 1,
        'delete-group' => 1,
        'edit-details' => 1,
        'group-settings' => 1,
        'group-cover-image' => 1,
        'manage-members' => 1,
        'Documentation' => 1,
        'courses' => 1,
    );
    $parent_nav_slug = bp_get_current_group_slug() . '_manage';
    // Remove the nav items
    foreach ( array_keys( $hide_tabs ) as $tab ) {
        // Since 2.6, You just need to add the 'groups' parameter at the end of the bp_core_remove_subnav_item
        bp_core_remove_subnav_item( $parent_nav_slug, $tab, 'groups' );
    }
    // You may want to be sure the user can't access
    if ( ! empty( $hide_tabs[ bp_action_variable( 0 ) ] ) ) {
        bp_core_add_message( 'Sorry, but this part is restricted to super admins!', 'error' );
        bp_core_redirect( bp_get_group_permalink( groups_get_current_group() ) );
    }
		
} 


/**
 * @since V2
 *
 * @param array $nav_items to edit
 * @return array $nav_items 
 */ 

function bzw_hide_all_groups_create($nav_items) {

	if( ! is_bzw_admin() && is_user_logged_in() ){

		echo '<style>.buddypress-wrap .bp-subnavs .component-navigation li#groups-personal a .count {display: inline-block !important;}</style>';
		echo '<style>.buddypress-wrap .bp-subnavs .component-navigation li#groups-personal a:after {display: none !important;}</style>';

		if (isset($nav_items['create'])) {
			unset($nav_items['create']);
		}
		if (isset($nav_items['all'])) {
			unset($nav_items['all']);
		}
		if (isset($nav_items['personal'])) {
			$nav_items['personal']['text'] = __('My Classrooms', 'bzw-theme' ) ;
		}
	}

	return $nav_items;
}


/**
 *  Hide groups search for non admins
 *
 * @since V2
 * @return bool Returns false on failure, True on success.
 */ 

function bzw_hide_groups_search_for_non_admin($hide){

	if( ! is_bzw_manager() ) $hide = true;
	
	return $hide;
}


/**
 * @since V2
 *
 * @param int $count      The group members count.
 * @param object $nav_item The component the navigation is attached to.
 * @param object $displayed_nav The component the navigation is attached to.
 * @return int the group members count
 */ 

function exclude_bzw_admins_from_members_count( $count, $nav_item, $displayed_nav ) {

    if ('groups' === $displayed_nav && ('members' === $nav_item->slug || 'all-members' === $nav_item->slug)) {
        // Exclude BZW admins count
        $admins_count = get_bizworld_admins_count();
        $count = BP_Groups_Group::get_total_member_count(bp_get_current_group_id()) - $admins_count;
    }

    return $count;
}



/**
 * Enable grid view for classes inside school group
 *
 * @since V2
 * @return int The total bizworld admins count.
 */

function get_bizworld_admins_count() {

	$group_members = groups_get_group_members( array(
		'group_id'            => bp_get_current_group_id(),
		'per_page'            => false,
		'page'                => false,
		'exclude_admins_mods' => false,
		'exclude_banned'      => true,
		'exclude'             => false,
		'group_role'          => array('admin'),
		'search_terms'        => false,
		'type'                => 'first_joined') );
		;	

    $count = 0;
    foreach ( $group_members['members'] as $member ) {
        $user = get_userdata( $member->ID );
		if ( in_array( 'administrator', (array) $user->roles ) || 
		in_array('bzw_admin', (array) $user->roles ) || 
		bp_get_member_type( $member->ID ) == 'bizworld' ) {
			$count++;
		}
		
    }
    return $count;
}

 /**
 * Hide Group members for everyone except Site Admin, Group admin and group mods
 *
 * @since V2
 */
	
function bzw_custom_disable_group_members() {

	if ( ! bp_is_group() ) {
		return;
	}
	$group_id = bp_get_current_group_id();
	$user_id  = get_current_user_id();

	/* if ( is_super_admin() || groups_is_user_admin( $user_id, $group_id ) || groups_is_user_mod( $user_id, $group_id ) ) {
		return;
	} */

    if( ! is_bzw_admin() ){
        bp_core_remove_subnav_item( groups_get_current_group()->slug, 'members' );
    }
	

    // remove messages tab
	bp_core_remove_subnav_item( groups_get_current_group()->slug, 'messages' );

}

/**
 * Hide Members Directory from everyone.
 * 
 * @since V2
 */
function hide_all_members_directory() {
    return;
    // if ( bp_is_members_directory() && ! is_bzw_admin()) {
    //     bp_do_404();
    //     load_template( get_404_template() );
    //     exit( 0 );
    // }
}


/**
 * Get the parent groups of the current user
 *
 * @since V2
 * @return array
 */

/* function get_parent_groups() {
    // Get the current user ID
    $user_id = get_current_user_id();

    // Get the groups of the current user
    $groups = groups_get_user_groups($user_id);

    // Initialize an empty array for the parent groups
    $parent_groups = array();

    // Loop through the groups
    foreach ($groups['groups'] as $group_id) {
        // Get the group object
        $group = groups_get_group($group_id);

        // Check if the group has a parent
        if ($group->parent_id) {
            // Add the parent group ID to the array
            $parent_groups[] = $group->parent_id;
        }
    }

    // Remove any duplicate values from the array
    $parent_groups = array_unique($parent_groups);

    // Return the parent groups array
    return $parent_groups;
} */


function get_schools(){
    $schools = array();
    $args = array(
        'show_hidden' => true,
        'per_page' => -1,
        'parent_id' => 0,
        'fields' => 'ids',
    );

    //TODO for directors and it admin

    // TODO : add user_id => bp_loggedin_user_id() to args array to get school 

    $parent_groups = array();
    
    if( is_bzw_admin()){       
        $schools = groups_get_groups($args)["groups"];
    }else{
        $groups = groups_get_user_groups(bp_loggedin_user_id());
        // Loop through the groups
        foreach ($groups['groups'] as $group_id) {
            // Get the group object
            $group = groups_get_group($group_id);

            // Check if the group has a parent
            if ($group->parent_id) {
                // Add the parent group ID to the array
                $parent_groups[] = $group->parent_id;
            }
        }
        $schools = array_unique( $parent_groups);
    }

    return $schools;
}

function get_parent_groups() {
    // Get the current user ID
    $user_id = get_current_user_id();

    // Initialize an empty array for the parent groups
    $parent_groups = array();

    // Check if the user is an admin
    if (current_user_can('administrator')) {
        // Get all groups
        $all_groups = groups_get_groups(array('show_hidden' => true,  ));

        // Loop through all groups
        foreach ($all_groups['groups'] as $group_id) {
            // Check if the group has a parent
            $group = groups_get_group($group_id);

            // Check if the group has a parent
            if ($group->parent_id) {
                // Add the parent group ID to the array
                $parent_groups[] = $group->parent_id;
            }
        }
    } else {
        // Get the groups of the current user
        $groups = groups_get_user_groups($user_id);

        // Loop through the groups
        foreach ($groups['groups'] as $group_id) {
            // Get the group object
            $group = groups_get_group($group_id);

            // Check if the group has a parent
            if ($group->parent_id) {
                // Add the parent group ID to the array
                $parent_groups[] = $group->parent_id;
            }
        }
    }

    // Remove any duplicate values from the array
    $parent_groups = array_unique($parent_groups);

    // Return the parent groups array
    return $parent_groups;
}


/**
 * Get the year groups of the current user
 *
 * @since V3
 * @return array
 */

function get_groups_year() {
    // Get the current user ID
    $user_id = get_current_user_id();

    // Get the groups of the current user
    $groups = groups_get_user_groups($user_id);

    // Initialize an empty array for the parent groups
    $groups_year = array();

    // Loop through the groups
    foreach ($groups['groups'] as $group_id) {

		//Skip Parent group
		if (in_array($group_id, get_schools())) {
            continue;
        }
		
		$group_year = groups_get_groupmeta($group_id, 'school_year');

		$groups_year[] = $group_year;

    }

    // Remove any duplicate values from the array
    $groups_year = array_unique($groups_year);

    // Return the parent groups array
    return $groups_year;
}

function get_groups_with_year($year) {
    // Initialize an empty array to store group IDs
    $group_ids = array();

    // Get all group IDs
    $user_id = get_current_user_id();

    // Get the groups of the current user
    $groups = groups_get_user_groups($user_id);

    // Loop through all group IDs
    foreach ($groups['groups'] as $group_id) {
        // Check if the group has the meta 'school_year' equal to the selected year
        $group_year = groups_get_groupmeta($group_id, 'school_year');

        //Skip Parent group
		if (in_array($group_id, get_schools())) {
            continue;
        }
        if ($group_year == $year) {
            // Add group ID to the array
            $group_ids[] = $group_id;
        }
    }

    return $group_ids;
}

add_filter( 'bp_nouveau_feedback_messages', 'modify_groups_loop_none_message' );

function modify_groups_loop_none_message( $feedback_messages ) {
    // Check if the message we want to modify exists
    if ( function_exists('bp_is_group_subgroups') && isset( $feedback_messages['groups-loop-none']) && isset($feedback_messages['directory-groups-loading'])  ) {
        // no classrooms found
        if(bp_is_group_subgroups()) : 
            $school_id = bp_get_current_group_id();
            $previous_year = get_previous_year();
            $bzw_school_year = school_implementation_year($school_id);
            $classrooms_for_previous_year = get_school_classrooms_for_year($school_id, $previous_year);
            if ($bzw_school_year > 1) {
                if(is_bzw_manager()){
                    $feedback_messages['groups-loop-none']['message'] = __(
                        'Sorry, no classrooms were found for this year. Please press the ❝<strong>Duplicate Previous Year Structure</strong>❞ button bellow to duplicate all classrooms from the previous year with one click.', 
                        'bzw-theme'
                    );
                }else{
                    $feedback_messages['groups-loop-none']['message'] = __(
                        'Sorry, no classrooms were found for this year. Please contact your organizational administrator to create Classrooms', 
                        'bzw-theme'
                    );
                }
                
            } else {
                if(is_bzw_manager()){
                    $feedback_messages['groups-loop-none']['message'] = __(
                        'Sorry, no classrooms were found for this year, and this is your first year on Bizworld. Please press the ❝<strong>Create Classroom</strong>❞ button above to start creating your classrooms.', 
                        'bzw-theme'
                    );
                }else{
                    $feedback_messages['groups-loop-none']['message'] = __(
                        'Sorry, no classrooms were found for this year. Please contact your organizational administrator to create Classrooms', 
                        'bzw-theme'
                    );
                }
            }
            
        endif;
        // loading classrooms
        $feedback_messages['directory-groups-loading']['message'] = __( 'Loading classrooms of the school. Please wait.', 'bzw-theme' );

        //no educators
        if( function_exists('bp_is_group') && bp_is_group() && strpos($_SERVER['REQUEST_URI'], "educators") !== false ){
            $feedback_messages['group-members-none']['message'] = __( 'Sorry, no educators were found.', 'bzw-theme' );
        }
        if( function_exists('bp_is_group') && bp_is_group() && strpos($_SERVER['REQUEST_URI'], "students") !== false ){ 
            $feedback_messages['group-members-none']['message'] = __( 'Sorry, no students were found.', 'bzw-theme' );
        }
        //no final assessments
        $feedback_messages['no-final-assessments'] = array(
            'message' => __(
                'Sorry, no Assessments were found for this classroom.',
                'bzw-theme'
            ),
            'type' => 'info',  // Define message type, e.g., 'info', 'error', etc.
        );

    }

    return $feedback_messages;
}


/**
 * Filter groups by year and school
 *
 * @since V3
 */

// this here filters the groups querystring to filter by year and school
// it is used in the groups directory and in the subgroups of a school group
function groups_year_school_filter( $querystring, $object ) {
   
    if ( 'groups' !== $object ) {
        return $querystring;
    }

    $year = isset($_POST['group_year']) ? sanitize_text_field($_POST['group_year']) : get_option( 'school_year' );
    
    // Handle different year formats (2024-2025 or 2024_2025)
    $year_hyphen = str_replace('_', '-', $year);
    $year_underscore = str_replace('-', '_', $year);
    
    // Modified to check for both school_year and school_creation_year with both formats
    $meta_query = array(
        'relation' => 'OR',
        // Check school_year with both formats
        array(
            'key'     => 'school_year',
            'value'   => $year_hyphen,
            'compare' => 'LIKE'
        ),
        array(
            'key'     => 'school_year',
            'value'   => $year_underscore,
            'compare' => 'LIKE'
        ),
        // Check school_creation_year with both formats
        array(
            'key'     => 'school_creation_year',
            'value'   => $year_hyphen,
            'compare' => 'LIKE'
        ),
        array(
            'key'     => 'school_creation_year',
            'value'   => $year_underscore,
            'compare' => 'LIKE'
        )
        /* 'orderby' => 'meta_value_num',
        'meta_key' => 'classroom_grade',
        'order' => 'ASC' */
    );
    
    // Add debug logging to help troubleshoot
    error_log('Filtering groups by year: ' . $year);

    $querystring = bp_parse_args( $querystring );
    $querystring['scope']    = 'personal';
    /* $querystring['page']     = 1;
    $querystring['per_page'] = '20'; */
    $querystring['user_id'] = 0;
    $querystring['meta_query'] = $meta_query;

    if( function_exists('bp_is_group_subgroups') && bp_is_group_subgroups()){
		$school = bp_get_current_group_id();
        $querystring['parent_id'] = $school;
	}
    if( function_exists('bp_is_groups_directory') && bp_is_groups_directory()){
        if(isset($_POST['group_school'])){
            $school = sanitize_text_field($_POST['group_school']);
            $querystring['parent_id'] = $school;
        }else{
            unset( $querystring['parent_id'] );
        }
	}

    return http_build_query( $querystring );
}

add_filter( 'bp_ajax_querystring', 'groups_year_school_filter', 20, 2 );


/**
 * Get the groups type IDs of the groups of which a current user is a member.
 *
 * @since V2
 * @return array
 */

function get_groups_type() {
    // Get the current user ID
    $user_id = get_current_user_id();

    // Get the groups of the current user
    $groups = groups_get_user_groups($user_id);

    // Initialize an empty array for the parent groups
    $group_types = array();

    // Loop through the groups
    foreach ($groups['groups'] as $group_id) {

		$group_type = bp_groups_get_group_type( $group_id );

		// Get the group type id for non schools
		if ( $group_type != 'bzw-school' ) {
			$group_type = bp_group_get_group_type_id( $group_type );
		}

        // Check if the group type is not empty
        if ( !empty($group_type) ) {
            // Add the group type to the array
            $group_types[] = $group_type;
        }
	
	} 

    // Remove any duplicate values from the array
    $group_types = array_unique($group_types);

    // Return the parent groups array
    return $group_types;
}

/**
 * Get the subgroups of a given parent group as a numeric array of IDs
 *
 * @since V2
 * @param int parent_id
 * @return array
 */

function get_subgroups($parent_id) {
    // Initialize an empty array for the subgroups
    $subgroups = array();

    // Get the groups of the parent group
    $groups = bp_get_descendent_groups($parent_id);

    // Loop through the groups
    foreach ($groups as $group) {
        // Add the group ID to the array
        $subgroups[] = $group->id;
    }

    // Return the subgroups array
    return $subgroups;
}

/**
 * Exclude parent groups from the groups loop
 *
 * @since V2
 * @param array query_args 
 * @return array
 */

function exclude_parent_groups_from_groups_loop($query_args) {
    $schools_id = get_schools();

    if (count($schools_id) > 0) {
        $exclude_ids = implode(',', $schools_id);
        $query_args['exclude'] = $exclude_ids;
    }

    return $query_args;
}


function exclude_parent_groups_from_groups_count($count, $nav_item, $displayed_nav) {

	if (bp_is_groups_directory() && 'directory' === $displayed_nav && is_director()) {
		$schools_id = get_schools();
 
		if (count($schools_id) > 0) {
			$exclude_ids = implode(',', $schools_id);

			$total_groups_count = bp_get_total_group_count_for_user(get_current_user_id());
 
			// Subtract the count of parent groups
			$count = $total_groups_count - count($schools_id);

		}
	}
 
	return $count;
}
 

/**
 * Get classrooms for a given school id
 *
 * @since V2
 * @param int group_id of the parent group we want to get the classrooms for
 * @return string of subgroups_ids separated by comma
 */

function get_school_classes($parent_id) {

    // Get the subgroups of the given parent group as an array of IDs
    $subgroups = get_subgroups($parent_id);

    // Convert the array to a comma-separated string
    $subgroups_string = implode(',', $subgroups);

    // Return the string of subgroup IDs
    return $subgroups_string;

}


//TODO : Debug why this is not working

function exclude_admins_from_members_loop($query_args) {
    // Check if it's the members loop
    if (isset($query_args['object']) && 'members' === $query_args['object']) {
        // Get the administrator role ID
        $admin_role = get_role('administrator');

        // Get all users with the administrator role
        $admins = get_users(array('role' => $admin_role->name));

        // Extract the IDs of administrators
        $admin_ids = wp_list_pluck($admins, 'ID');

        // Exclude administrators from the members loop
        if (!empty($admin_ids)) {
            $query_args['exclude'] = implode(',', $admin_ids);
        }
    }

    return $query_args;
}
add_filter('bp_after_has_members_parse_args', 'exclude_admins_from_members_loop');
add_filter('bp_ajax_querystring', 'exclude_admins_from_members_loop',20,1);

/**
 * Exclude Users from BuddyPress Members List by WordPress role.
 *
 * @param array $args args.
 *
 * @return array
 */
//TODO : Debug why this is not working
function bzw_exclude_users_by_role( $args ) {
	// do not exclude in admin.
	if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
		return $args;
	}

	$excluded = isset( $args['exclude'] ) ? $args['exclude'] : array();

	if ( ! is_array( $excluded ) ) {
		$excluded = explode( ',', $excluded );
	}

	$role     = 'administrator';// change to the role to be excluded.
	$user_ids = get_users( array( 'role' => $role, 'fields' => 'ID' ) );

	$excluded = array_merge( $excluded, $user_ids );

	$args['exclude'] = $excluded;

	return $args;
}

add_filter( 'bp_after_has_members_parse_args', 'bzw_exclude_users_by_role' );


/**  Disconnect classroom */ 

/**
 * @since V2
 *
 * Add an AJAX endpoint to send students_ids
 */ 

function send_students_ids() {
    if (isset($_POST['payload']) && $_POST['payload'] == 'disconnect_classroom') {
        // Verify nonce
        check_ajax_referer('disconnect_classroom_nonce', 'security');       

        $students_ids = array();

        $group_members = groups_get_group_members(array(
            'group_id'            => bp_get_current_group_id(),
            'exclude_admins_mods' => true,
            'exclude_banned'      => true,
            'exclude'             => false,
            'group_role'          => array('member'),
            'search_terms'        => false,
        ));

        foreach ($group_members['members'] as $member) {
            $students_ids[] = $member->ID;
        }

        // Send students_ids to the JavaScript function
        wp_send_json_success(array('students_ids' => $students_ids));
    }
}


/**
 * @since V2
 *
 * Handle the AJAX logout group callback 
 * process logout using students_ids
 */

function bzw_ajax_logout_group() {

    if (isset($_POST['payload']) && $_POST['payload'] == 'disconnect_classroom') {
        // Verify nonce
        check_ajax_referer('disconnect_classroom_nonce', 'security');

        // Get the user IDs from the POST data
        $user_ids = $_POST['user_ids'];

        // Loop through the user IDs and log them out
        foreach ($user_ids as $user_id) {

			if (is_user_logged_in($user_id)) {
				// Get all sessions for the user with ID $user_id
				$sessions = WP_Session_Tokens::get_instance($user_id);
		
				// We have got the sessions, destroy them all!
				$sessions->destroy_all();
			}

        }

		$group_name = bp_get_current_group_name();

        // Send a success response
		wp_send_json_success(array(
			'disconnected_message' => sprintf( __( 'Your students from %s classroom have been successfully disconnected', 'bzw-theme' ), $group_name )
        ));

    }
}

/**
 * Get educators list for group directory.
 *
 * @since v3
 *
 * @param int   $group_id ID of the group.
 * @return string educators list html.
 */
function classroom_loop_educators( $group_id = 0 ) {
	if ( ! $group_id ) {
		$group_id = bp_get_group_id();
	}
	if ( ! $group_id ) {
		return '<p>No group ID found.</p>';
	}
    $educators = get_classroom_educators( $group_id );
    if ( ! empty( $educators ) ) {
        $has_educators = false;
        foreach ( $educators as $educator ) {
            // Skip site administrators
            if ( user_can( $educator, 'administrator' ) ) {
                continue;
            }
            $has_educators = true;
            ?>
            <div class="classroom_educator">
                <a class="educator-avatar" href="<?php echo esc_url( bp_core_get_user_domain( $educator ) ); ?>">
                    <img src="<?php echo esc_url( BZW_IMG_PATH . 'avatar.svg' ); ?>" class="avatar" alt=""/>
                </a>
                <a target="_blank" class="educator-item" href="<?php echo esc_url( bp_core_get_user_domain( $educator ) ); ?>">
                    <?php echo esc_html( bp_core_get_user_displayname( $educator ) ); ?>
                </a>
            </div>
        <?php }
        if ( ! $has_educators ) {
            echo '<p>No educators found for this classroom.</p>';
        }
    } else {
        echo '<p>No educators found for this classroom.</p>';
    }
}


/**
 * Check if a classroom has a previous classroom meta.
 *
 * This function determines if the specified classroom has a 'previous_classroom' meta
 * associated with it.
 *
 * @since v3
 *
 * @param int $classroom_id ID of the classroom.
 * @return bool True if the classroom has a 'previous_classroom' meta, false otherwise.
 */
function has_previous_classroom($classroom_id) {
    // Get the previous_classroom meta value
    $previous_classroom = groups_get_groupmeta($classroom_id, 'previous_classroom', true);

    // Check if the meta value exists and is not empty
    return !empty($previous_classroom);
}

/**
 * Get the previous classroom ID for a given classroom.
 *
 * This function returns the value of the 'previous_classroom' meta for the specified classroom ID.
 *
 * @since v3
 *
 * @param int $classroom_id ID of the classroom.
 * @return mixed The previous classroom ID if it exists, or false if not set.
 */
function get_previous_classroom($classroom_id) {
    // Retrieve the 'previous_classroom' meta value
    return groups_get_groupmeta($classroom_id, 'previous_classroom', true);
}

function get_current_user_school_classrooms() {
    if (!is_user_logged_in()) {
        return new WP_Error('not_logged_in', __('User must be logged in', 'bzw-theme'));
    }

    $school_id = ! is_school(bp_get_current_group_id()) ? bp_get_parent_group_id(bp_get_current_group_id()) : null;

    $user_id = get_current_user_id();

    // Check if the current group is not a school
    $current_group_id = bp_get_current_group_id();
    if (is_school($current_group_id) ) {
        return new WP_Error('not_a_school', __('Current group is not a school', 'bzw-theme'));
    }

    // Get the current school year
    $current_year = get_option('school_year');

    // Get all classrooms for the school in the current year
    $classrooms = get_school_classrooms_for_year($school_id, $current_year);

    // Filter classrooms where the user is a member
    $user_classrooms = array();
    foreach ($classrooms as $classroom_id) {
        if (groups_is_user_member($user_id, $classroom_id)) {
            $user_classrooms[] = $classroom_id;
        }
    }

    return $user_classrooms;
}


function get_current_user_school_ld_classrooms_for_current_year() {
    if (!is_user_logged_in()) {
        return new WP_Error('not_logged_in', __('User must be logged in', 'bzw-theme'));
    }

    // Get the current school year
    $current_year = get_option('school_year');
    $school_id = get_last_user_school();

    echo '<pre>';
    var_dump( get_user_school_or_program() );
    echo '</pre>';
    $user_id = get_current_user_id();
    // Get all classrooms for the school in the current year
    $classrooms = get_school_classrooms_for_year($school_id, $current_year);
    $ld_classrooms = array();
    /* echo '<pre>';
    var_dump( $classrooms );
    echo '</pre>'; */
    // Filter classrooms where the user is a member
    $user_classrooms = array();
    foreach ($classrooms as $classroom_id) {
        if (groups_is_user_member($user_id, $classroom_id) || groups_is_user_admin($user_id, $classroom_id)) {
            $user_classrooms[] = $classroom_id;
            $ld_group_id = bp_ld_sync( 'buddypress' )->helpers->getLearndashGroupId( $classroom_id );
            $ld_classrooms[] = $ld_group_id;
            /* echo '<pre>';
            var_dump( $ld_group_id );
            echo '</pre>'; */
        }
    }

    /* echo '<pre>';
    var_dump( $ld_classrooms );
    echo '</pre>'; */
    return $ld_classrooms;
}

/**
 * Get Classroom IDs for a given school (this is sprecificaaly for admin reporting to be able to select classrooms for multiple schools).
 *
 * This function returns an array of learndash group ids for the specified school ID.
 *
 * @since v3
 *
 * @param int $school_id ID of the classroom.
 * @return array||WP_Error of Classroom ids for the school or WP_error Object if the given group_id is not a school.
 */
function get_current_user_ld_classrooms_for_selected_school_and_year($school_id){
    $current_year = get_option('school_year');
    $user_id = get_current_user_id();
    if (!is_school($school_id) ) {
        return new WP_Error('not_a_school', __('Current group is not a school', 'bzw-theme'));
    }
    // Get all classrooms for the school in the current year
    $classrooms = get_school_classrooms_for_year($school_id, $current_year);
    $ld_classrooms = array();
    // Filter classrooms where the user is a member
    $user_classrooms = array();
    foreach ($classrooms as $classroom_id) {
        //if (groups_is_user_member($user_id, $classroom_id)) {
            $user_classrooms[] = $classroom_id;
            $ld_group_id = bp_ld_sync( 'buddypress' )->helpers->getLearndashGroupId( $classroom_id );
            $ld_classrooms[] = $ld_group_id;
        //}
    }

    return $ld_classrooms;
}

/**
 * Get Classroom purchased Seats.
 *
 * This function returns the count of cumulative purchased seats for a given classroom.
 *
 * @since v3
 *
 * @param int $classroom_id ID of the classroom.
 * @return int the count of cumulative global seats
 */

function get_classroom_purchased_seats($classroom_id){
    $classroom_purchased_seats = (int) groups_get_groupmeta($classroom_id, 'classroom_purchased_seats');
    return $classroom_purchased_seats;
}

/**
 * Get Classroom Global Seats.
 *
 * This function returns the count of cumulative global seats for a given classroom.
 *
 * @since v3
 *
 * @param int $classroom_id ID of the classroom.
 * @return int the count of cumulative global seats
 */

function get_classroom_global_seats($classroom_id){
    $classroom_global_seats = (int) groups_get_groupmeta($classroom_id, 'classroom_global_seats');
    return $classroom_global_seats;
}

/**
 * Get Classroom available Seats.
 *
 * This function returns the count of available seats for a given classroom.
 *
 * @since v3
 *
 * @param int $classroom_id ID of the classroom.
 * @return int the count of available global seats
 */

function get_classroom_available_seats($classroom_id){
    $classroom_available_seats = (int) groups_get_groupmeta($classroom_id, 'classroom_available_seats');
    return $classroom_available_seats;
}

/**
 * Modify the nav link text if the name is "Stage".
 *
 * @param string $link_text The html text of the nav item.
 * @param object $nav_item  The current nav item object.
 * @param string $value     The current nav in use (eg: 'directory', 'groups', 'personal', etc..).
 *
 * @return string The modified or original link text.
 */
function change_nav_link_text( $link_text, $nav_item, $value ) {
	// Check if the nav item name is "Stage".
	if ( isset( $nav_item->name ) && 'Stage' === $nav_item->name ) {
		// Change the name to "Program".
		$nav_item->name = __('Programo', 'bzw-theme');
		// Update the link text accordingly.
		$link_text = _bp_strip_spans_from_title( $nav_item->name );
	}

	return $link_text;
}
add_filter( 'bp_nouveau_get_nav_link_text', 'change_nav_link_text', 10, 3 );


// // NOTE: This function has been moved to /core/components/checkout-wizard/checkout-wizard.php
// and refactored into a more maintainable class-based approach.
// add_action('woocommerce_order_status_completed', 'handle_access_creation', 999, 1);

/**
 * Handle creating a school with a classroom or a standalone classroom based on access type.
 * Triggered upon WooCommerce order completion.
 * 
 * @param int $order_id The WooCommerce order ID.
 * @return array|WP_Error Array with created IDs or an error message.
 * 
 * @deprecated Moved to checkout-wizard component
 */
function handle_access_creation($order_id) {
    global $wpdb;

    if (!$order_id) {
        return new WP_Error('invalid_order', __('Invalid Order ID', 'bzw-theme'));
    }

    $order = wc_get_order($order_id);
    if (!$order || 'completed' !== $order->get_status()) {
        return new WP_Error('invalid_order_status', __('Order is not completed', 'bzw-theme'));
    }

    $access_type = get_post_meta($order_id, 'access_type', true);
    $school_name = get_post_meta($order_id, 'school_name', true);
    $classroom_name = get_post_meta($order_id, 'classroom_name', true);

    // Ensure access type and required metadata are present
    if (empty($access_type) || empty($classroom_name)) {
        return new WP_Error('missing_meta', __('Access type or required metadata missing', 'bzw-theme'));
    }

    $this_year = get_option('school_year');

    $product_sku = '';
    foreach ($order->get_items() as $item) {
        $product = $item->get_product();
        if ($product) {
            $product_sku = $product->get_sku();
            break;
        }
    }
    
    $educator_id = $order->get_user_id();
    $organizational_admin_id = $order->get_user_id();

    $program = $product_sku;

    //TODO Creating School
    // Handle school access
    if ($access_type === 'school_access' && !empty($school_name)) {
            $school_slug = sanitize_title_with_dashes($school_name);
            $school_trigram = generate_school_trigram($school_name);
            //$description = sprintf(__('Welcome to Te Puna Reo Māori for the year %s!', 'bzw-theme'), $this_year);

            // Check if school already exists
            $existing_school_id = BP_Groups_Group::group_exists($school_slug);
            if ($existing_school_id) {
                return new WP_Error('existing_school', __('School already exists', 'bzw-theme'));
            }

            // Create school group
            $school_id = groups_create_group([
                'name' => $school_name,
                'slug' => groups_check_slug($school_slug),
                //'description' => $description,
                'status' => 'hidden',
            ]);

            if (!$school_id) {
                return new WP_Error('school_creation_failed', __('Failed to create school', 'bzw-theme'));
            }
            $args = array(
                'meta_query' => array(
                    array(
                        'key' => '_sync_group_id',
                        'value' => $school_id
                    )
                ),
                'post_type' => 'groups',
                'post_status' => 'publish',
                'posts_per_page' => -1
            );

            $bb_ecole_groupid = get_posts($args);
            if (!empty($bb_ecole_groupid)) {
                $ld_school_id = $bb_ecole_groupid[0]->ID;

                // insert school ( group type ) 
                $gptypeargs = array(
                    'meta_query' => array(
                        array(
                            'key' => '_bp_group_type_key',
                            'value' => 'bzw-school'
                        )
                    ),
                    'post_type' => 'bp-group-type',
                    'post_status' => 'publish',
                    'posts_per_page' => -1
                );
        
                $grptypepost = get_posts($gptypeargs);

                if (!empty($grptypepost)) {
                    $gptypepostid = $grptypepost[0]->ID;
                    $gptypeslug = get_post_meta($gptypepostid, '_bp_group_type_key', true);
                    $termobject = wp_set_post_terms($school_id, $gptypeslug, 'bp_group_type', false);
                }

                //school
                $base_code = $school_trigram . $ld_school_id . $school_slug;
                $school_code = substr(md5($base_code), 0, 10);
                
                // Add school metadata
                groups_update_groupmeta($school_id, 'invite_status', 'admins');
                groups_update_groupmeta($school_id, 'school_trigram', $school_trigram);
                groups_update_groupmeta($school_id, 'school_code', $school_code);
                groups_update_groupmeta($school_id, 'school_creation_year', $this_year);
                groups_update_groupmeta($school_id, 'school_type', 'regular_school');
                groups_update_groupmeta($school_id, 'collection_type', 'regular_school');
                
                // Set school_programs from product SKU
                if (!empty($program)) {
                    // Get program name from group type
                    $group_type_args = array(
                        'meta_query' => array(
                            array(
                                'key' => '_bp_group_type_key',
                                'value' => $program,
                            ),
                        ),
                        'post_type' => 'bp-group-type',
                        'post_status' => 'publish',
                        'posts_per_page' => -1,
                    );

                    $group_type_post = get_posts($group_type_args);
                    if (!empty($group_type_post)) {
                        $program_name = $group_type_post[0]->post_title;
                        $programs_to_save = array(
                            array(
                                'key' => $program,
                                'label' => $program_name
                            )
                        );
                        groups_update_groupmeta($school_id, 'school_programs', $programs_to_save);
                    }
                }
                //Now School is created
                error_log(' school created : ' . $school_id);

                wp_update_post(array(
                    'ID' => $ld_school_id,
                    'post_name' => $school_slug,
                ));
            }

            // Handle organizational admin role update
            if(!empty($organizational_admin_id)){    
                //update organizational_admin role
                $organizational_admin = new WP_User($organizational_admin_id);
        
                // Add roles if not already assigned
                if (!$organizational_admin->has_role('group_leader')) {
                    $organizational_admin->add_role('group_leader');
                }
        
                if (!$organizational_admin->has_role('organizational_admin')) {
                    $organizational_admin->add_role('organizational_admin');
                    bp_set_member_type($organizational_admin_id, 'organizational_admin');
                }
            }

            // Initialize array to store created classroom IDs
            $created_classroom_ids = array();

            // Handle multiple classrooms - check if classroom data is array or single
            $classrooms_to_create = array();
            
            if (is_array($classroom_name)) {
                // Multiple classrooms case
                foreach ($classroom_name as $index => $name) {
                    $classrooms_to_create[] = array(
                        'name' => $name,
                        'educator_id' => is_array($educator_id) ? (isset($educator_id[$index]) ? $educator_id[$index] : '') : $educator_id
                    );
                }
            } else {
                // Single classroom case (backward compatibility)
                $classrooms_to_create[] = array(
                    'name' => $classroom_name,
                    'educator_id' => $educator_id
                );
            }

            // Create each classroom
            foreach ($classrooms_to_create as $classroom_data) {
                $current_classroom_name = $classroom_data['name'];
                $current_educator_id = $classroom_data['educator_id'];

                // Skip if classroom name is empty
                if (empty($current_classroom_name)) {
                    continue;
                }

                // Proceed to create the classroom
                $classroom_slug = sanitize_title_with_dashes($current_classroom_name . '-' . $school_slug);
                $classroom_id = groups_create_group([
                    'name' => $current_classroom_name,
                    'slug' => groups_check_slug($classroom_slug),
                    'status' => 'hidden',
                    'parent_id' => $school_id,
                ]);

                if (!empty($classroom_id)) {
                    $args = array(
                        'meta_query' => array(
                            array(
                                'key' => '_sync_group_id',
                                'value' => $classroom_id,
                            )
                        ),
                        'post_type' => 'groups',
                        'post_status' => 'publish',
                        'posts_per_page' => -1,
                    );
                    $bp_group_id = get_posts($args);

                    if (!empty($bp_group_id)) {
                        $ld_group_id = $bp_group_id[0]->ID;

                        // Modify the post's "guid" to match $classroom_slug
                        $classroom_link = bp_get_groups_directory_permalink() . $classroom_slug . '/';              

                        /** Insert program (group type) **/
                        if (!empty($program)) {
                            $group_type_args = array(
                                'meta_query' => array(
                                    array(
                                        'key' => '_bp_group_type_key',
                                        'value' => $program,
                                    ),
                                ),
                                'post_type' => 'bp-group-type',
                                'post_status' => 'publish',
                                'posts_per_page' => -1,
                            );

                            $group_type_post = get_posts($group_type_args);

                            if (!empty($group_type_post)) {
                                $group_type_post_id = $group_type_post[0]->ID;
                                $group_type_slug = get_post_meta($group_type_post_id, '_bp_group_type_key', true);
                                wp_set_post_terms($classroom_id, $group_type_slug, 'bp_group_type', false);
                            }
                        }

                        /** Insert school (group parent) **/
                        if (!empty($school_id)) {
                            $update_school = $wpdb->update(
                                $wpdb->prefix . 'bp_groups',
                                array('parent_id' => $school_id),
                                array('id' => $classroom_id)
                            );

                            if (false === $update_school) {
                                // Handle update error
                                error_log("Failed to update parent_id for group ID {$classroom_id}");
                                // Continue with other classrooms instead of returning error
                            }
                        }

                        //update_post_meta($ld_group_id, 'icl_post_language', $school_lang);
                        
                        $courses = get_courses_from_program($program);

                        foreach ($courses as $course) {
                            update_post_meta($course, 'learndash_group_enrolled_' . $ld_group_id, time());
                        }

                        // Update LearnDash group post
                        wp_update_post(array(
                            'ID' => $ld_group_id,
                            'guid' => $classroom_link,
                            'post_name' => $classroom_slug,
                        ));

                        # Generate the classroom code
                        //$classroom_code = $school_trigram . $ld_group_id . $classroom_slug;

                        $base_code = $school_trigram . $ld_group_id . $classroom_slug;
                        $classroom_code = substr(md5($base_code), 0, 10);

                        # Update classroom details
                        groups_update_groupmeta($classroom_id, 'invite_status', 'admins');
                        groups_update_groupmeta($classroom_id, 'school_name', $school_name);
                        groups_update_groupmeta($classroom_id, 'school_year', $this_year);
                        //groups_update_groupmeta($classroom_id, 'classroom_year', $classroom_year);
                        //groups_update_groupmeta($classroom_id, 'classroom_grade', $classroom_grade);
                        groups_update_groupmeta($classroom_id, 'classroom_code', $classroom_code);
                        groups_update_groupmeta($classroom_id, 'collection_type', 'school_classroom');
                        groups_update_groupmeta($classroom_id, 'school_type', 'school_classroom');

                        //seats
                        $purchased_seats = 0;
                        $global_seats = CLASSROOM_BASE_SEATS + $purchased_seats;
                        $student_count = count(get_classroom_students($classroom_id));
                        $available_seats = $global_seats - $student_count;
                        
                        groups_update_groupmeta($classroom_id, 'classroom_global_seats', $global_seats);
                        groups_update_groupmeta($classroom_id, 'classroom_available_seats', $available_seats);
                        groups_update_groupmeta($classroom_id, 'classroom_purchased_seats', $purchased_seats);
                        groups_update_groupmeta($classroom_id, 'was_edited_by_classroom_includes_php_1449', 'yes');


                        # Enroll educators only if there are
                        if(!empty($current_educator_id)){           
                            // Add the user to the classroom group
                            $classroom_result = groups_join_group($classroom_id, $current_educator_id);

                            // Check if the user was added successfully
                            if ($classroom_result) {
                                // Promote the user to group admin
                                groups_promote_member($current_educator_id, $classroom_id, 'admin');
                            } else {
                                error_log("Failed to add educator ID {$current_educator_id} to group ID {$classroom_id}");
                                // Continue with other classrooms instead of returning error
                            }

                            // Add the user to the school group
                            $school_result = groups_join_group($school_id, $current_educator_id);

                            // Check if the user was added successfully
                            if ($school_result) {
                                // Promote the user to group admin
                                groups_promote_member($current_educator_id, $school_id, 'admin');
                            } else {
                                error_log("Failed to add educator ID {$current_educator_id} to group ID {$school_id}");
                                // Continue with other classrooms instead of returning error
                            }
                        }

                        // Add successfully created classroom ID to array
                        $created_classroom_ids[] = $classroom_id;
                        
                        error_log("Classroom '{$current_classroom_name}' created successfully with ID: {$classroom_id}");
                    }

                } else {
                    error_log("Failed to create classroom '{$current_classroom_name}'");
                    // Continue with other classrooms instead of returning error
                }
            }

            // Check if any classrooms were created
            if (empty($created_classroom_ids)) {
                return new WP_Error('failed_to_create_any_classroom', __('Failed to create any classroom groups', 'bzw-theme'));
            }

            error_log("School '{$school_name}' and " . count($created_classroom_ids) . " classroom(s) created successfully for SKU: {$product_sku} and Order ID: {$order_id}");

            return [
                'school_id' => $school_id,
                'classroom_ids' => $created_classroom_ids,
                'total_classrooms' => count($created_classroom_ids)
            ];
        }
        // Handle classroom access
        if ($access_type === 'classroom_access') {
                
            if (empty($product_sku)) {
                error_log('empty product_sku ');
                return new WP_Error('missing_sku', __('Product SKU not found', 'bzw-theme'));
            }
        
            $school_slug = sanitize_title($product_sku);
            $school_id = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM {$wpdb->prefix}bp_groups WHERE slug = %s",
                $school_slug
            ));

            if (!$school_id || !is_school($school_id)) {
                error_log('empty school');
                return new WP_Error('invalid_school', __('Invalid school associated with classroom', 'bzw-theme'));
            }

            $classroom_slug = sanitize_title_with_dashes($classroom_name . '-' . $product_sku);
            $classroom_id = groups_create_group([
                'name' => $classroom_name,
                'slug' => groups_check_slug($classroom_slug),
                'status' => 'hidden',
                'parent_id' => $school_id,
            ]);

            if (!empty($classroom_id)) {
                $args = array(
                    'meta_query' => array(
                        array(
                            'key' => '_sync_group_id',
                            'value' => $classroom_id,
                        )
                    ),
                    'post_type' => 'groups',
                    'post_status' => 'publish',
                    'posts_per_page' => -1,
                );
                $bp_group_id = get_posts($args);

                if (!empty($bp_group_id)) {
                    $ld_group_id = $bp_group_id[0]->ID;

                    // Modify the post's "guid" to match $classroom_slug
                    $classroom_link = bp_get_groups_directory_permalink() . $classroom_slug . '/';              

                    /** Insert program (group type) **/
                    if (!empty($program)) {
                        $group_type_args = array(
                            'meta_query' => array(
                                array(
                                    'key' => '_bp_group_type_key',
                                    'value' => $program,
                                ),
                            ),
                            'post_type' => 'bp-group-type',
                            'post_status' => 'publish',
                            'posts_per_page' => -1,
                        );

                        $group_type_post = get_posts($group_type_args);

                        if (!empty($group_type_post)) {
                            $group_type_post_id = $group_type_post[0]->ID;
                            $group_type_slug = get_post_meta($group_type_post_id, '_bp_group_type_key', true);
                            wp_set_post_terms($classroom_id, $group_type_slug, 'bp_group_type', false);
                        }
                    }

                    /** Insert school (group parent) **/
                    if (!empty($school_id)) {
                        $update_school = $wpdb->update(
                            $wpdb->prefix . 'bp_groups',
                            array('parent_id' => $school_id),
                            array('id' => $classroom_id)
                        );

                        if (false === $update_school) {
                            // Handle update error
                            error_log("Failed to update parent_id for group ID {$classroom_id}");

                            wp_send_json_error('Failed to update School for Classrrom ID' . $classroom_id);
                            return;
                        }
                    }

                    if(!empty($educator_id)){    
                        //update educator role
                        $educator = new WP_User($educator_id);
                
                        // Add roles if not already assigned
                        if (!$educator->has_role('group_leader')) {
                            $educator->add_role('group_leader');
                        }
                
                        if (!$educator->has_role('educator')) {
                            $educator->add_role('educator');
                            bp_set_member_type($educator_id, 'educator');
                        }
                    }

                    //update_post_meta($ld_group_id, 'icl_post_language', $school_lang);
                    
                    $courses = get_courses_from_program($program);

                    foreach ($courses as $course) {
                        update_post_meta($course, 'learndash_group_enrolled_' . $ld_group_id, time());
                    }

                    // Update LearnDash group post
                    wp_update_post(array(
                        'ID' => $ld_group_id,
                        'guid' => $classroom_link,
                        'post_name' => $classroom_slug,
                    ));

                    # Generate the classroom code
                    //$classroom_code = $school_trigram . $ld_group_id . $classroom_slug;

                    $base_code = $school_trigram . $ld_group_id . $classroom_slug;
                    $classroom_code = substr(md5($base_code), 0, 10);

                    # Update classroom details
                    groups_update_groupmeta($classroom_id, 'invite_status', 'admins');
                    groups_update_groupmeta($classroom_id, 'school_name', $school_name);
                    groups_update_groupmeta($classroom_id, 'school_year', $this_year);
                    //groups_update_groupmeta($classroom_id, 'classroom_year', $classroom_year);
                    //groups_update_groupmeta($classroom_id, 'classroom_grade', $classroom_grade);
                    groups_update_groupmeta($classroom_id, 'classroom_code', $classroom_code);
                    groups_update_groupmeta($classroom_id, 'collection_type', 'classroom');
                    groups_update_groupmeta($classroom_id, 'school_type', 'classroom');

                    //seats
                    $purchased_seats = 0;
                    $global_seats = CLASSROOM_BASE_SEATS + $purchased_seats;
                    $student_count = count(get_classroom_students($classroom_id));
                    $available_seats = $global_seats - $student_count;
                    
                    groups_update_groupmeta($classroom_id, 'classroom_global_seats', $global_seats);
                    groups_update_groupmeta($classroom_id, 'classroom_available_seats', $available_seats);
                    groups_update_groupmeta($classroom_id, 'classroom_purchased_seats', $purchased_seats);
                    groups_update_groupmeta($classroom_id, 'was_edited_by_classroom_php_1646', 'yes');


                    # Enroll educators only if there are
                    if(!empty($educator_id)){           
                        // Add the user to the classroom group
                        $classroom_result = groups_join_group($classroom_id, $educator_id);

                        // Check if the user was added successfully
                        if ($classroom_result) {
                            // Promote the user to group admin
                            groups_promote_member($educator_id, $classroom_id, 'admin');
                        } else {
                            return new WP_Error('failed_to_add_educator_to_classroom', __('Failed to add Educator', 'bzw-theme'));
                            //wp_send_json_error('Failed to add educator ID ' . $educator_id . 'to group ID ' . $classroom_id);
                            error_log("Failed to add educator ID {$educator_id} to group ID {$classroom_id}");
                        }

                        // Add the user to the classroom group
                        $school_result = groups_join_group($school_id, $educator_id);

                        // Check if the user was added successfully
                        if ($school_result) {
                            // Promote the user to group admin
                            groups_promote_member($educator_id, $school_id, 'admin');
                        } else {
                            return new WP_Error('failed_to_add_educator_to_school', __('Failed to add Educator', 'bzw-theme'));
                            //wp_send_json_error('Failed to add educator ID ' . $educator_id . 'to group ID ' . $classroom_id);
                            error_log("Failed to add educator ID {$educator_id} to group ID {$school_id}");
                        }
                    }

                }

            } else {
                //wp_send_json_error('Failed to create the classroom group.');
                return new WP_Error('failed_to_create_classroom', __('Failed to create the classroom group', 'bzw-theme'));
            }

            error_log("Classroom '{$classroom_name}' created successfully for SKU: {$product_sku} and Order ID: {$order_id}");

            return [
                'classroom_id' => $classroom_id,
            ];
        } 

        return new WP_Error('unsupported_access_type', __('Unsupported access type', 'bzw-theme'));
}

function is_community_group($group_id) {
    // Make sure group_id is valid
    if (empty($group_id)) {
        return false;
    }

    // Get group type
    $group_type = bp_groups_get_group_type($group_id);

    // Check if group type is 'community'
    return $group_type === 'community';
}