<?php 

add_action('bp_actions', 'change_school_tabs_name' );
add_filter('bp_nouveau_get_nav_count', 'classrooms_count_int', 99, 3);
//add_filter('bp_nouveau_get_loop_classes','enable_grid_view_for_subgroups');

/*
* ************** School  **************
 */


/**
 * @since V2
 *
 * @global function get school details for a registred user

 * @param int|Null $user_id User ID if provided or use the current user's ID otherwise
 * @return array of school details for the given user
 */

 function get_school_details($user_id = null) {

	global $wpdb;
	$bp = buddypress();
	$limit = false;
	$page = false;
	$pag_sql = '';
	$school_details = array();

    // If $user_id is not provided, use the current user's ID.
    if (null === $user_id) {
        $user_id = get_current_user_id();
    }
	 
	if ( !empty( $limit ) && !empty( $page ) )
		$pag_sql = $wpdb->prepare( " LIMIT %d, %d", intval( ( $page - 1 ) * $limit), intval( $limit ) );
	
	// show hidden and private groups if the user is not logged.
	if ( $user_id != bp_loggedin_user_id() ) {
		$group_sql = $wpdb->prepare( "SELECT DISTINCT m.group_id FROM {$bp->groups->table_name_members} m, {$bp->groups->table_name} g WHERE m.user_id = %d AND m.is_confirmed = 1 AND m.is_banned = 0{$pag_sql}", $user_id );
		$total_groups = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT m.group_id) FROM {$bp->groups->table_name_members} m, {$bp->groups->table_name} g WHERE g.status != 'hidden' AND m.user_id = %d AND m.is_confirmed = 1 AND m.is_banned = 0", $user_id ) );
	} 
	/* 
	* If the user is logged in and viewing their own groups, we can show hidden and private groups.
	* this will handle the case where no user_id is provided (  current user instead )
	*/
	else {
		$group_sql = $wpdb->prepare( "SELECT DISTINCT group_id FROM {$bp->groups->table_name_members} WHERE user_id = %d AND is_confirmed = 1 AND is_banned = 0{$pag_sql}", $user_id );
		$total_groups = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT group_id) FROM {$bp->groups->table_name_members} WHERE user_id = %d AND is_confirmed = 1 AND is_banned = 0", $user_id ) );
	}
	
	$groups = $wpdb->get_col( $group_sql );

    foreach ($groups as $group) {
        // Get class details (child group)
        $classe = groups_get_group($group);
        $classe_name = $classe->name;

        // Get school details (parent group)
        $school_id = $classe->parent_id;
        $school = groups_get_group($school_id);
        $school_name = $school->name;
        $school_year = groups_get_groupmeta($school_id, 'school_year');

        // Add school details to the array
        $school_details[] = array(
            'school_name' => $school_name,
            'school_year' => $school_year,
            'classe_name' => $classe_name,
        );
    }

    return $school_details;

}

 /**
 * Deprecated
 * //Enable grid view for classes inside school group
 *
 * @since V2
 */

function enable_grid_view_for_subgroups($classes){

	if( function_exists('bp_is_group_subgroups') && bp_is_group_subgroups()){
		$classes[] = 'grid';
	}

	return $classes;
}


function getProgram() {
    return [
        ['',  '',  '',  '',  '',  ''],
        ['', 100, 100, 100, 100, 100],
        ['', 100, 200, 200, 200, 200],
        ['', 100, 320, 300, 300, 300],
        ['', 410, 320, 430, 400, 400],
        ['', 410, 520, 430, 500, 500],
        ['', 410, 520, 630, 640, 600],
        ['', 710, 720, 730, 700, 700],
        ['', 710, 820, 830, 840, 800],
        ['', 710, 820, 930, 940, 900]
    ];
}
//add_action('bp_init', 'display_programs');

function display_programs(){
    echo '<pre>';
    var_dump( get_bizworld_programs() );
    echo '</pre>';
    $group_types = bp_groups_get_group_types( array( 'show_in_create_form' => true ) );
    echo '<pre>';
    var_dump( $group_types );
    echo '</pre>';
}

/**
 * Retrieve all BizWorld programs (group types)
 * 
 * @return array List of available BizWorld programs
 * @since V2
 */
function get_bizworld_programs() {
    // Query all bp-group-type posts
    $group_types = get_posts(array(
        'post_type' => 'bp-group-type',
        'posts_per_page' => -1,
        'post_status' => 'publish'
    ));

    // If no group types found, return an empty array
    if ( empty( $group_types ) ) {
        return array();
    }

    // Prepare an array of group type names
    $programs = array();
    foreach ( $group_types as $group_type ) {
        if ( $group_type->post_name == 'bzw-school') continue;
        $group_type_id = $group_type->ID;
        $group_type_key = bp_get_group_type_key( $group_type_id );
        $programs[ $group_type_key ] = $group_type->post_title;
    }

    return $programs;
}


function get_school_creation_year( $group_id ) {

    $group = groups_get_group($group_id);

    if( $group->parent_id != 0 ) return;

    $timestamp = strtotime( $group->date_created );

    return date('Y', $timestamp);
}


function school_implementation_year($school_id) {
    $implementation_year = 0;

    // Get the current school year from the global option
    $this_year_global = get_option('school_year'); // Assuming this returns the current school year in "YYYY-YYYY" format
    $this_year_start = (int)substr($this_year_global, 0, 4); // Start year of the current school year

    // Get the school creation year from BuddyPress group meta
    $school_creation_year_global = groups_get_groupmeta($school_id, 'school_creation_year'); // Assuming this returns the school creation year in "YYYY-YYYY" format
    $school_creation_year_start = (int)substr($school_creation_year_global, 0, 4); // Start year of the school creation year

    // Calculate the school implementation year
    if ($this_year_start >= $school_creation_year_start && ($this_year_start - $school_creation_year_start < 6)) {
        $implementation_year = $this_year_start - $school_creation_year_start + 1;
    }

    // Ensure the implementation year does not exceed 5
    if ($implementation_year > 5) {
        $implementation_year = 5;
    }

    return $implementation_year;
}

/* 
function get_user_school(){
    $user_groups = array();
    $user_school = array();
    if ( is_user_logged_in() ) {
        $groups = groups_get_user_groups( bp_loggedin_user_id() );
        if ( ! empty( $groups['groups'] ) ) {
            $user_groups = $groups['groups'];
        } else {
            $user_groups = array();
        }
    }
    foreach ($user_groups as $user_group) {

        $group = groups_get_group($user_group);

        if( $group->parent_id == 0 ){
            $user_school[] = $user_group;
        } 
    }

    return $user_school;
}


function get_last_user_school() {
    $user_school = array();
    if ( is_user_logged_in() ) {
        $groups = groups_get_user_groups( bp_loggedin_user_id() );
        if ( ! empty( $groups['groups'] ) ) {
            $user_groups = $groups['groups'];
        } else {
            $user_groups = array();
        }
    
        foreach ($user_groups as $user_group) {
            $group = groups_get_group($user_group);
            if( $group->parent_id == 0 ){
                $group_type = bp_groups_get_group_type($user_group);
                if ($group_type === 'bzw-school') {
                    $user_school[] = $user_group;
                }
            } 
        }

        if (!empty($user_school)) {
            usort($user_school, function($a, $b) {
                $group_a = groups_get_group($a);
                $group_b = groups_get_group($b);
                return strtotime($group_b->date_created) - strtotime($group_a->date_created);
            });

            return $user_school[0];
        }
    }

    return null;
} */

/**
 * Get all schools (top-level groups) for the logged-in user.
 *
 * @return array An array of school group IDs, or an empty array if none found.
 */
function get_user_school() {
    if (!is_user_logged_in()) {
        return array(); // Ensure user is logged in
    }

    $groups = groups_get_user_groups(bp_loggedin_user_id());
    $user_groups = !empty($groups['groups']) ? $groups['groups'] : array();
    $user_school = array();

    foreach ($user_groups as $user_group) {
        $group = groups_get_group($user_group);

        // Check if group is a top-level group (a school)
        if (isset($group->parent_id) && $group->parent_id == 0) {
            $user_school[] = $user_group; // Collect school group ID
        }
    }

    return $user_school; // Return array of school group IDs
}

/**
 * Get the last created school (top-level group) for the logged-in user.
 *
 * @return int|null The group ID of the last created school, or null if none found.
 */
function get_last_user_school() {
    if (!is_user_logged_in()) {
        return null; // Ensure user is logged in
    }

    $groups = groups_get_user_groups(bp_loggedin_user_id());
    $user_groups = !empty($groups['groups']) ? $groups['groups'] : array();
    $user_school = array();

    foreach ($user_groups as $user_group) {
        $group = groups_get_group($user_group);

        // Check if group is a top-level group and of type 'bzw-school'
        if (isset($group->parent_id) && $group->parent_id == 0) {
            $group_type = bp_groups_get_group_type($user_group);
            if ($group_type === 'bzw-school') {
                $user_school[] = $user_group; // Collect valid school group ID
            }
        }
    }

    // Sort schools by creation date and return the most recent one
    if (!empty($user_school)) {
        usort($user_school, function($a, $b) {
            $group_a = groups_get_group($a);
            $group_b = groups_get_group($b);
            return strtotime($group_b->date_created) - strtotime($group_a->date_created); // Sort descending by date
        });

        return $user_school[0]; // Return the most recent school group ID
    }

    return null; // Return null if no schools are found
}

/**
 * Get all schools (top-level groups) or programs for the logged-in user.
 *
 * @return array An array of school or program group IDs, or an empty array if none found.
 */
function get_user_school_or_program() {
    if (!is_user_logged_in()) {
        return array(); // Ensure user is logged in
    }

    $groups = groups_get_user_groups(bp_loggedin_user_id());
    $user_groups = !empty($groups['groups']) ? $groups['groups'] : array();
    $user_school_or_program = array();

    // Define valid program group types
    $valid_program_types = array('bzw-school', 'bizworldpro', 'bizworld-plus', 'id8', 'impact-challenge', 'yes');

    foreach ($user_groups as $user_group) {
        $group = groups_get_group($user_group);

        // Check if group is a top-level group (a school)
        if (isset($group->parent_id) ) {
            if ($group->parent_id == 0) {
            
                $group_type = bp_groups_get_group_type($user_group);
                if ( in_array($group_type, $valid_program_types)) {
                    $user_school_or_program[] = (array) $group; // make sure the value has type of array
                }
            }
        }
    }

    return $user_school_or_program; // Return array of school or program group IDs
}

function get_user_school_name($user_school){
    
    $user_school = bp_get_group_name(groups_get_group( $user_school ));

    return $user_school;
}

add_filter('bp_get_search_default_text', 'change_search_placeholder');

function change_search_placeholder(){
    $default_text = __( 'Search &hellip;', 'bzw-theme' );
    if( ( bp_current_component() == 'groups' && (function_exists('bp_is_group_subgroups') && bp_is_group_subgroups()) || (function_exists('bp_is_groups_directory') && bp_is_groups_directory()) ) ){
        $default_text = __( 'Search Classroom&hellip;', 'bzw-theme');      
    }   

    return $default_text;
}

function get_previous_year() {

    $current_year = get_option( 'school_year' );
    // Split the input string by the hyphen
    list($start_year, $end_year) = explode('-', $current_year);

    // Convert the start and end years to integers
    $start_year = (int)$start_year;
    $end_year = (int)$end_year;

    // Subtract one from each year
    $previous_start_year = $start_year - 1;
    $previous_end_year = $end_year - 1;

    // Construct the previous school year string
    $previous_year = $previous_start_year . '-' . $previous_end_year;

    // Return the previous school year string
    return $previous_year;
}

function get_previous_year_from_date($year_string) {
    // Define the expected format using a regular expression
    $pattern = '/^\d{4}-\d{4}$/';

    // Check if the input matches the expected format
    if (!preg_match($pattern, $year_string)) {
        return new WP_Error('invalid_year', __('Error: Not a valid year format. Expected YYYY-YYYY.', 'bzw-theme'));
    }
    

    // Split the input string by the hyphen
    list($start_year, $end_year) = explode('-', $year_string);

    // Convert the start and end years to integers
    $start_year = (int)$start_year;
    $end_year = (int)$end_year;

    // Subtract one from each year
    $previous_start_year = $start_year - 1;
    $previous_end_year = $end_year - 1;

    // Construct the previous school year string
    $previous_year = $previous_start_year . '-' . $previous_end_year;

    // Return the previous school year string
    return $previous_year;
}



function get_school_educators_from_classrooms_and_move_them_to_school($school_id) {
    $educators = array();
    $classrooms = bp_get_descendent_groups($school_id, bp_loggedin_user_id());
    $educator_ids = array(); // To track unique educator IDs

    foreach ($classrooms as $classroom) {
        $classroom_id = $classroom->id;
        $admins = groups_get_group_admins($classroom_id);

        foreach ($admins as $admin) {
            $educator_id = $admin->user_id;

            // Check if the user has the 'educator' role
            if (user_has_role($educator_id, 'educator') && !in_array($educator_id, $educator_ids)) {

                 // Enroll the user in the school group as moderator
                $enroll_school = groups_join_group($school_id, $educator_id);
                if ($enroll_school) {
                    groups_promote_member($educator_id, $school_id, 'mod');
                }

            }
        }
    }

    //return $educators;
}

function get_school_students_from_classrooms_and_move_them_to_school($school_id) {
    $students = array();
    $classrooms = bp_get_descendent_groups($school_id, bp_loggedin_user_id());
    $student_ids = array(); // To track unique student IDs

    foreach ($classrooms as $classroom) {
        $classroom_id = $classroom->id;

        // Fetch group members using the 'group_id' parameter
        $members = groups_get_group_members(array(
            'group_id' => $classroom_id,
            'exclude_admins_mods' => false, // Include admins and mods if needed
            'exclude_banned' => true, // Exclude banned members
            'exclude' => false, // Include all members
        ));

        if (!empty($members['members'])) {
            foreach ($members['members'] as $member) {
                $user_id = $member->ID;

                // Check if the user has the 'student' role
                if ((user_has_role($user_id, 'student') || user_has_role($user_id, 'bzw-student')) && !in_array($user_id, $student_ids)) {
                    $student_ids[] = $user_id; // Track the student ID to avoid duplicates

                    // Enroll the student in the parent group
                    groups_join_group($school_id, $user_id);
                }
            }
        }
    }
}


function get_school_educators($school_id){

    if (!is_school($school_id)) {
        return new WP_Error('invalid_school', __('Invalid School', 'bzw-theme'));
    }
    // Get all members of the group
    $args = array(
        'group_id' => $school_id,
        'exclude_admins_mods' => false,
        'role' => 'mod', // moderators of school are educators
    );

    $group_members = groups_get_group_members($args);

    if (empty($group_members['members'])) {
        return array();
    }

    $educators = array();

    // Loop through members and check if they have the 'educator' role
    foreach ($group_members['members'] as $member) {
        $user = new WP_User($member->ID);

        if (in_array('educator', (array) $user->roles)) {
            $educators[] = $member->ID;
        }
    }

    return $educators;
}


function get_school_students($school_id){

    if (!is_school($school_id)) {
        return new WP_Error('invalid_school', __('Invalid School', 'bzw-theme'));
    }
    // Get all members of the group
    $args = array(
        'group_id' => $school_id,
        'exclude_admins_mods' => true,
        'role' => 'member',
    );

    $group_members = groups_get_group_members($args);

    if (empty($group_members['members'])) {
        return array();
    }

    $students = array();

    // Loop through members and check if they have the 'student' role
    foreach ($group_members['members'] as $member) {
        $user = new WP_User($member->ID);

        if (in_array('student', (array) $user->roles) || in_array('bzw-student', (array) $user->roles)) {
            $students[] = $member->ID;
        }
    }

    return $students;
}

function get_students_without_classroom_for_year($school_id, $year) {
    // Step 1: Get all students for the school and year
    $all_students = get_school_students($school_id, $year);

    if( is_wp_error($all_students) ){
        return;
    }

    // Step 2: Retrieve all classrooms for the school and year
    $classrooms = get_school_classrooms_for_year($school_id, $year);
    
    // Initialize an array to hold the IDs of students who are assigned to classrooms
    $students_with_classroom = array();

    // Step 3: Get the list of students for each classroom
    foreach ($classrooms as $classroom_id) {
        $classroom_students = get_classroom_students($classroom_id);
        // Merge the list of classroom students into the array
        $students_with_classroom = array_merge($students_with_classroom, $classroom_students);
    }

    // Step 4: Remove duplicates from the list of students with classrooms
    $students_with_classroom = array_unique($students_with_classroom);
    
    
    // Step 5: Filter out students who are assigned to any classroom
    $students_without_classroom = array_diff($all_students, $students_with_classroom);
    


    // Return the list of students who are not assigned to any classroom
    return $students_without_classroom;
}


function get_students_classroom_for_year($school_id, $year) {
    // Step 1: Retrieve all classrooms for the school and year
    $classrooms = get_school_classrooms_for_year($school_id, $year);
    
    // Initialize an array to hold the IDs of students assigned to classrooms
    $students_in_classrooms = array();

    // Step 2: Get the list of students for each classroom
    foreach ($classrooms as $classroom_id) {
        $classroom_students = get_classroom_students($classroom_id);
        // Merge the list of classroom students into the array
        $students_in_classrooms = array_merge($students_in_classrooms, $classroom_students);
    }

    // Step 3: Remove duplicates from the list of students
    $students_in_classrooms = array_unique($students_in_classrooms);

    // Return the list of students assigned to any classroom
    return $students_in_classrooms;
}


function is_school($school_id){
    // return true;
    $group_type = bp_groups_get_group_type($school_id);
    $group = groups_get_group($school_id);
    if ($group_type == 'bzw-school' && $group->parent_id == 0) {
        return true;
    }

    return false;
}


function get_classroom_educators($classroom_id) {
    $educators = array();
    $admins = groups_get_group_admins($classroom_id);

    foreach ($admins as $admin) {
        $user_id = $admin->user_id;
        // Check if the user has the 'educator' role
        if (user_has_role($user_id, 'educator') && !in_array($user_id, $educators)) {
            $educators[] = $user_id; // Track the educator ID to avoid duplicates
        }
    }

    return $educators;
}


function get_school_directors($school_id) {
    $directors = array();   
    $admins = groups_get_group_admins($school_id);

    foreach ($admins as $admin) {
        $user_id = $admin->user_id;
        // Check if the user has the 'director' role
        if (user_has_role($user_id, 'director') && !in_array($user_id, $directors)) {
            $directors[] = $user_id; // Track the director ID to avoid duplicates
        }
    }  

    return $directors;
}


function get_school_admins($school_id) {
    $school_admins = array();   
    $admins = groups_get_group_admins($school_id);

    foreach ($admins as $admin) {
        $user_id = $admin->user_id;
        // Check if the user has the 'organizational_admin' role
        if (user_has_role($user_id, 'organizational_admin') && !in_array($user_id, $school_admins)) {
            $school_admins[] = $user_id; // Track the organizational_admin ID to avoid duplicates
        }
    }  

    return $school_admins;
}


// Helper function to check user role
function user_has_role($user_id, $role) {
    $user = get_userdata($user_id);
    if (!empty($user) && in_array($role, $user->roles)) {
        return true;
    }
    return false;
}


function get_school_trigram($school_name) {
    $school_trigrams = get_option('school_trigrams', []);
    
    // Check if the school name exists in the monograms array
    if (isset($school_trigrams[$school_name])) {
        return $school_trigrams[$school_name];
    } else {
        return false; // Return false if the school name doesn't have a monogram
    }
}

// Remove grid from classes
function remove_grid_from_classes_classes( $classes, $component ) {
    // Remove 'grid' class if it exists in the classes array
    if ( ( $key = array_search( 'grid', $classes ) ) !== false ) {
        unset( $classes[$key] );
    }
    return $classes;
}
add_filter( 'bp_nouveau_get_loop_classes', 'remove_grid_from_classes_classes', 10, 2 );

/**
 * Get the Classrooms of a given school for a given year as a numeric array of IDs
 *
 * @since V3
 * @param int $school_id
 * @param int|null $the_year
 * @return array
 */
function get_school_classrooms_for_year($school_id, $the_year = null) {
    global $wpdb;
    
    // If the year is not provided, get the current school year from the options
    if (is_null($the_year)) {
        $the_year = get_option('school_year');
    }

    // Prepare the query to fetch group IDs
    $group_ids_query = $wpdb->prepare("
        SELECT g.id 
        FROM {$wpdb->prefix}bp_groups g
        JOIN {$wpdb->prefix}bp_groups_groupmeta gm1 ON g.id = gm1.group_id
        WHERE gm1.meta_key = 'school_year' 
        AND gm1.meta_value = %s
        AND g.parent_id = %d
    ", $the_year, $school_id);
    
    // Get the group IDs
    $group_ids = $wpdb->get_col($group_ids_query);
    
    return $group_ids;
}



function school_header() {
    if (!is_user_logged_in()) {
        return;
    }

    $user_id = get_current_user_id();
    $user = wp_get_current_user();
    $display_name = function_exists('bp_core_get_user_displayname') ? bp_core_get_user_displayname($user_id) : $user->display_name;
    $current_user = wp_get_current_user();
    $avatar_url = get_avatar_url($current_user->ID, ['size' => 40]);
    $roles = (array) $user->roles;
    $profile_type = function_exists('bp_get_member_type') ? bp_get_member_type($user_id) : '';

    $is_admin = current_user_can('manage_options');
    $school_groups = array();
    $cohort_groups = array();

    if ($is_admin) {
        $all_groups = groups_get_groups(['per_page' => 0])['groups'];
        foreach ($all_groups as $group) {
            $group_types = bp_groups_get_group_type($group->id, false);
            if (is_array($group_types)) {
                if (in_array('bzw-school', $group_types)) {
                    $school_groups[] = $group;
                }
                $valid_program_types = array('cohort', 'bizworldpro', 'bizworld-plus', 'id8', 'impact-challenge', 'yes');
                foreach ($valid_program_types as $ptype) {
                    if (in_array($ptype, $group_types)) {
                        if (!in_array($group, $cohort_groups, true)) {
                            $cohort_groups[] = $group;
                        }
                        break;
                    }
                }
            }
        }
    } else {
        $groups = groups_get_user_groups($user_id);
        $user_groups = !empty($groups['groups']) ? $groups['groups'] : array();
        foreach ($user_groups as $group_id) {
            $group_types = bp_groups_get_group_type($group_id, false);
            if (is_array($group_types)) {
                if (in_array('bzw-school', $group_types)) {
                    $group = groups_get_group(array('group_id' => $group_id));
                    if (!is_wp_error($group) && !empty($group->id) && !empty($group->name)) {
                        $school_groups[] = $group;
                    }
                }
                $valid_program_types = array('cohort', 'bizworldpro', 'bizworld-plus', 'id8', 'impact-challenge', 'yes');
                foreach ($valid_program_types as $ptype) {
                    if (in_array($ptype, $group_types)) {
                        $group = groups_get_group(array('group_id' => $group_id));
                        if (!is_wp_error($group) && !empty($group->id) && !empty($group->name) && !in_array($group, $cohort_groups, true)) {
                            $cohort_groups[] = $group;
                        }
                        break;
                    }
                }
            }
        }
    }

    $all_selector_groups = array_merge($school_groups, $cohort_groups);
    $show_dropdown = false;
    $display_group = null;
    
    // Check if we should show dropdown for non-admin users based on programs
    if (!$is_admin) {
        $user_groups = groups_get_user_groups($user_id);
        $user_program_ids = array();
        
        if (!empty($user_groups['groups'])) {
            // Get programs user is directly a member of
            foreach ($user_groups['groups'] as $group_id) {
                $collection_type = groups_get_groupmeta($group_id, 'collection_type');
                if ($collection_type === 'program') {
                    $user_program_ids[] = $group_id;
                }
            }
            
            // Find programs that have sub-groups the user is member of
            foreach ($user_groups['groups'] as $group_id) {
                $parent_group_id = groups_get_groupmeta($group_id, 'parent_group_id');
                if ($parent_group_id) {
                    $parent_collection_type = groups_get_groupmeta($parent_group_id, 'collection_type');
                    if ($parent_collection_type === 'program' && !in_array($parent_group_id, $user_program_ids)) {
                        $user_program_ids[] = $parent_group_id;
                    }
                }
            }
            
            // Show dropdown if user has access to programs
            $show_dropdown = count($user_program_ids) > 0;
        }
        
        // Fallback: show first group if no dropdown
        if (!$show_dropdown && !empty($all_selector_groups)) {
            $display_group = $all_selector_groups[0];
        }
    } else {
        // Admin logic
        $show_dropdown = count($all_selector_groups) > 0;
    }

    // Get the group title to display (first school or cohort)
    $group_title = '';
    $current_group_id = 0;
    $program_options = array();
    
    // Auto-detect current program from URL slug
    $current_program_from_url = null;
    
    // Check if we're on a collections page (like /collections/bizworldpro/)
    $current_url = $_SERVER['REQUEST_URI'];
    if (preg_match('/\/collections\/([^\/]+)\/?/', $current_url, $matches)) {
        $url_slug = $matches[1];
        // Find group by slug
        $all_groups = groups_get_groups(['per_page' => 0])['groups'];
        foreach ($all_groups as $group) {
            if ($group->slug === $url_slug) {
                $collection_type = groups_get_groupmeta($group->id, 'collection_type');
                if ($collection_type === 'program') {
                    $current_program_from_url = $group->id;
                }
                break;
            }
        }
    }
    
    // Fallback: Check BuddyPress group component
    if (!$current_program_from_url && function_exists('bp_current_component') && bp_current_component() === 'groups') {
        global $groups_template;
        if (!empty($groups_template->group->slug)) {
            $current_slug = $groups_template->group->slug;
            // Find group by slug
            $all_groups = groups_get_groups(['per_page' => 0])['groups'];
            foreach ($all_groups as $group) {
                if ($group->slug === $current_slug) {
                    $collection_type = groups_get_groupmeta($group->id, 'collection_type');
                    if ($collection_type === 'program') {
                        $current_program_from_url = $group->id;
                    }
                    break;
                }
            }
        }
    }
    
    // Get last selected program from cookie
    $last_selected_program = isset($_COOKIE['bb_last_selected_program']) ? intval($_COOKIE['bb_last_selected_program']) : null;
    
    if ($show_dropdown) {
        if ($is_admin) {
            // Admin: show all programs (collection_type = 'program')
            $all_groups = groups_get_groups(['per_page' => 0])['groups'];
            foreach ($all_groups as $group) {
                $collection_type = groups_get_groupmeta($group->id, 'collection_type');
                if ($collection_type === 'program') {
                    $program_options[$group->id] = $group->name;
                }
            }
        } else {
            // Not admin: show programs user is member of OR has sub-groups in
            $user_groups = groups_get_user_groups($user_id);
            $user_program_ids = array();
            
            if (!empty($user_groups['groups'])) {
                // First pass: Get programs user is directly a member of
                foreach ($user_groups['groups'] as $group_id) {
                    $collection_type = groups_get_groupmeta($group_id, 'collection_type');
                    if ($collection_type === 'program') {
                        $user_program_ids[] = $group_id;
                    }
                }
                
                // Second pass: Find programs that have sub-groups the user is member of
                foreach ($user_groups['groups'] as $group_id) {
                    $parent_group_id = groups_get_groupmeta($group_id, 'parent_group_id');
                    if ($parent_group_id) {
                        $parent_collection_type = groups_get_groupmeta($parent_group_id, 'collection_type');
                        if ($parent_collection_type === 'program' && !in_array($parent_group_id, $user_program_ids)) {
                            $user_program_ids[] = $parent_group_id;
                        }
                    }
                }
                
                // Build program options array
                foreach ($user_program_ids as $program_id) {
                    $group = groups_get_group($program_id);
                    if ($group && !empty($group->name)) {
                        $program_options[$program_id] = $group->name;
                    }
                }
            }
            
            // Fallback: If no programs found, show regular_school groups
            if (empty($program_options) && !empty($user_groups['groups'])) {
                foreach ($user_groups['groups'] as $group_id) {
                    $collection_type = groups_get_groupmeta($group_id, 'collection_type');
                    if ($collection_type === 'regular_school') {
                        $group = groups_get_group($group_id);
                        if ($group && !empty($group->name)) {
                            $program_options[$group_id] = $group->name;
                        }
                    }
                }
            }
        }
    } else if ($display_group) {
        $group_title = $display_group->name;
    }

    // Determine current group ID priority: URL program > GET param > last selected > first available
    if ($current_program_from_url && isset($program_options[$current_program_from_url])) {
        $current_group_id = $current_program_from_url;
    } elseif (isset($_GET['school_program_switcher']) && isset($program_options[intval($_GET['school_program_switcher'])])) {
        $current_group_id = intval($_GET['school_program_switcher']);
    } elseif ($last_selected_program && isset($program_options[$last_selected_program])) {
        $current_group_id = $last_selected_program;
    } else {
        $current_group_id = !empty($program_options) ? key($program_options) : (isset($all_selector_groups[0]) ? $all_selector_groups[0]->id : 0);
    }

    $has_dropdown = count($program_options) > 1;
    $current_group_name = isset($program_options[$current_group_id]) ? $program_options[$current_group_id] : reset($program_options);
    $current_group_url = isset($current_group_id) ? bp_get_group_permalink(groups_get_group($current_group_id)) : '#';
    ?>

    <div class="bb-school-header">
        <div class="bb-header-container">
            <!-- Left spacer -->
            <div class="bb-header-left"></div>
            
            <!-- Centered School Info -->
            <div class="bb-header-center">
                <?php if ($show_dropdown && !empty($program_options)) : ?>
                    <!-- <div class="bb-school-info custom-dropdown-wrapper" tabindex="0">
                        <i class="bb-icon-rf bb-icon-graduation-cap"></i>
                        <a href="<?php echo esc_url($current_group_url); ?>" class="bb-school-name custom-dropdown-selected" style="text-decoration:none;color:#2d3748;font-weight:600;">
                            <?php echo esc_html($current_group_name); ?>
                        </a>
                        <?php if ($has_dropdown) : ?>
                            <i class="bb-icon-l bb-icon-angle-down bb-dropdown-arrow" id="customDropdownArrow" tabindex="0"></i>
                            <div class="custom-dropdown-list" id="customDropdownList">
                                <?php foreach ($program_options as $group_id => $group_name) : ?>
                                    <?php 
                                    $selected = ($group_id == $current_group_id);
                                    $group_url = bp_get_group_permalink(groups_get_group($group_id));
                                    ?>
                                    <div class="custom-dropdown-item" tabindex="0" data-group-id="<?php echo esc_attr($group_id); ?>" data-group-url="<?php echo esc_url($group_url); ?>" <?php echo $selected ? 'data-selected="true"' : ''; ?>>
                                        <span class="dropdown-check">
                                            <?php echo $selected ? '&#10003;' : ''; ?>
                                        </span>
                                        <?php echo esc_html($group_name); ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div> -->
                <?php elseif ($group_title) : ?>
                    <div class="bb-school-info">
                        <i class="bb-icon-rf bb-icon-graduation-cap"></i>
                        <a href="<?php echo esc_url($current_group_url); ?>" class="bb-a-name"><?php echo esc_html($group_title); ?></a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right side - User actions -->
            <div class="bb-header-right">
                <div class="bb-header-actions">
                    <!-- Messages -->
                    <?php if (function_exists('bp_is_active') && bp_is_active('messages')) : ?>
                        <a href="<?php echo esc_url(bp_loggedin_user_domain() . bp_get_messages_slug()); ?>" class="bb-header-btn bb-messages-btn" data-bp-tooltip="<?php esc_attr_e('Messages', 'bzw-theme'); ?>">
                            <i class="bb-icon-l bb-icon-envelope"></i>
                        </a>
                    <?php endif; ?>

                    <!-- Notifications -->
                    <?php if (function_exists('bp_is_active') && bp_is_active('notifications')) : ?>
                        <a href="<?php echo esc_url(bp_core_get_user_domain($user_id) . 'notifications/'); ?>" class="bb-header-btn bb-notifications-btn" data-bp-tooltip="<?php esc_attr_e('Notifications', 'bzw-theme'); ?>">
                            <i class="bb-icon-l bb-icon-bell"></i>
                        </a>
                    <?php endif; ?>

                    <!-- Profile Dropdown -->
                    <div class="bb-profile-dropdown">
                        <button class="bb-profile-btn" data-bp-tooltip="<?php echo esc_attr($display_name); ?>">
                            <img src="<?php echo esc_url($avatar_url); ?>" alt="<?php echo esc_attr($display_name); ?>" class="bb-profile-avatar" />
                            <span class="bb-profile-name"><?php echo esc_html($display_name); ?></span>
                            <i class="bb-icon-l bb-icon-angle-down"></i>
                        </button>
                        <div class="bb-profile-menu">
                            <a href="<?php echo esc_url(bp_core_get_user_domain($user_id)) . 'profile/'; ?>" class="bb-profile-menu-item">
                                <i class="bb-icon-l bb-icon-user"></i>
                                <span><?php _e('My Profile', 'bzw-theme'); ?></span>
                            </a>
                            <?php 
                            // Only show "My Subscriptions" to educators, organizational admins, and administrators
                            $user = new WP_User($user_id);
                            if (in_array('educator', (array) $user->roles) || 
                                in_array('organizational_admin', (array) $user->roles) || 
                                in_array('administrator', (array) $user->roles) ||
                                current_user_can('manage_options')) : 
                            ?>
                            <a href="<?php echo esc_url( home_url( '/my-subscriptions/' ) ); ?>" class="bb-profile-menu-item">
                                <i class="bb-icon-l bb-icon-credit-card"></i>
                                <span><?php _e( 'My Subscriptions', 'bzw-theme' ); ?></span>
                            </a>
                            <?php endif; ?>
                            <div class="bb-profile-menu-divider"></div>
                                <a href="#" 
                                class="bb-profile-menu-item bb-logout-item" 
                                onclick="confirmLogout(event);">
                                    <i class="bb-icon-l bb-icon-sign-out"></i>
                                    <span><?php _e('Logout', 'bzw-theme'); ?></span>
                                </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <script>
        function confirmLogout() {
            Swal.fire({
                title: 'Are you sure you want to leave?',
                text: 'This will close your session. You’ll have to sign in again to continue.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes, log me out',
                cancelButtonText: 'No, stay here',
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                reverseButtons: true,
                customClass: {
                    title: 'text-lg font-bold',
                    confirmButton: 'text-base',
                    cancelButton: 'text-base'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = "<?php echo esc_url( wp_logout_url( home_url() ) ); ?>";
                }
            });
        }
        
        // Enhanced dropdown and profile functionality
        document.addEventListener('DOMContentLoaded', function() {
        const logoutBtn = document.querySelector('.logout-link');
        if (!logoutBtn) return;

        logoutBtn.addEventListener('click', (e) => {
            e.preventDefault();
            confirmLogout(logoutBtn.href);
        });
        // Custom dropdown functionality
        const dropdownArrow = document.getElementById('customDropdownArrow');
        const dropdownList = document.getElementById('customDropdownList');
        
        if (dropdownArrow && dropdownList) {
            const wrapper = dropdownArrow.closest('.custom-dropdown-wrapper');
            let isOpen = false;

            function openDropdown(e) {
                e.stopPropagation();
                if (isOpen) return closeDropdown();
                
                dropdownList.style.display = 'block';
                setTimeout(() => {
                    dropdownList.classList.add('show');
                }, 10);
                
                dropdownArrow.classList.add('open');
                isOpen = true;
                
                const firstItem = dropdownList.querySelector('.custom-dropdown-item');
                if (firstItem) firstItem.focus();
            }

            function closeDropdown() {
                dropdownList.classList.remove('show');
                setTimeout(() => {
                    dropdownList.style.display = 'none';
                }, 180);
                
                dropdownArrow.classList.remove('open');
                isOpen = false;
            }

            dropdownArrow.addEventListener('click', openDropdown);
            dropdownArrow.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    openDropdown(e);
                }
                if (e.key === 'Escape') {
                    closeDropdown();
                    dropdownArrow.blur();
                }
            });

            document.addEventListener('click', function(e) {
                if (!wrapper.contains(e.target)) {
                    closeDropdown();
                }
            });

            // Dropdown item functionality
            const items = dropdownList.querySelectorAll('.custom-dropdown-item');
            items.forEach(function(item, idx) {
                item.addEventListener('click', function() {
                    const groupId = this.getAttribute('data-group-id');
                    const groupUrl = this.getAttribute('data-group-url');
                    
                    // Save selected program to cookie
                    if (groupId) {
                        document.cookie = 'bb_last_selected_program=' + groupId + '; path=/; max-age=' + (30 * 24 * 60 * 60); // 30 days
                    }
                    
                    if (groupUrl) {
                        window.location.href = groupUrl;
                    }
                });

                item.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        this.click();
                    }
                    if (e.key === 'ArrowDown') {
                        e.preventDefault();
                        if (idx < items.length - 1) items[idx + 1].focus();
                    }
                    if (e.key === 'ArrowUp') {
                        e.preventDefault();
                        if (idx > 0) items[idx - 1].focus();
                    }
                    if (e.key === 'Escape') {
                        closeDropdown();
                        dropdownArrow.focus();
                    }
                });
            });
        }

        // Profile dropdown functionality
        const profileDropdown = document.querySelector('.bb-profile-dropdown');
        const profileBtn = document.querySelector('.bb-profile-btn');
        const profileMenu = document.querySelector('.bb-profile-menu');

        if (profileDropdown && profileBtn && profileMenu) {
            profileBtn.addEventListener('click', function(e) {
                e.preventDefault();
                profileMenu.classList.toggle('show');
            });

            document.addEventListener('click', function(e) {
                if (!profileDropdown.contains(e.target)) {
                    profileMenu.classList.remove('show');
                }
            });
        }
    });
    </script>
    <?php
}


add_action(THEME_HOOK_PREFIX . 'header', 'school_header');


add_filter('bp_groups_default_extension', 'bzw_set_group_default_tab');
 /**
 *  Change Group Default Tab to courses for classroom and to subgroups if School
 *
 * @since 3.0.0
 */

function bzw_set_group_default_tab(){

	$group = groups_get_current_group();
	$group_type = bp_groups_get_group_type( $group->id );
	$user_id = bp_loggedin_user_id();
		if( is_bzw_leader() ){
			if ( $group_type !== 'bzw-school') {
				return 'courses';
			}elseif( $group_type == 'bzw-school' && bp_get_descendent_groups( $group->id, $user_id )) {
				return 'subgroups';
			}
		}
	return 'students';
  
}

 /**
 * Change Subgroups and members name for school group
 *
 * @since V2
 */

function change_school_tabs_name() {
 
    if ( ! bp_is_group() ) {
        return;
    }

	if(is_school(bp_get_current_group_id())){
        $current_year_classrooms = get_school_classrooms_for_year(bp_get_current_group_id());
        $total_classrooms = count($current_year_classrooms);
		buddypress()->groups->nav->edit_nav( 
            array( 
                'name' => __('Classrooms', 'bzw-theme') ),
                'subgroups', bp_current_item()
                 
        );
	}
    
}

function classrooms_count_int( $count, $nav_item, $displayed_nav ) {
    // Check if the nav item is 'subgroups'
    if ( $nav_item->slug == 'subgroups' ) {

        if(is_school(bp_get_current_group_id())){
            $current_year_classrooms = get_school_classrooms_for_year(bp_get_current_group_id());
            $total_classrooms = count($current_year_classrooms);

            // Set the count to the number of classrooms
            $count = $total_classrooms;
        }
    }

    return $count;
}

//add_action('bp_init', 'test_order');

function test_order(){
    $order_id = 77847;
    $order = wc_get_order($order_id);
    echo '<pre>';
    var_dump( $order );
    echo '</pre>';
}

function get_school_seats($school_id){
    $school_seats = groups_get_groupmeta($school_id, 'school_seats');
    return $school_seats;
}

/**
 * Utility function that generate a trigram from a given school name
 * @param string $school_name The name of the school we want to generate the trigram for.
 * @return string the generated trigram.
 */

function generate_school_trigram($school_name) {
    // Convert the name to lowercase
    $school_name = strtolower($school_name);

    // Split the name into words
    $words = explode(' ', $school_name);

    // If there is only one word, return the first three letters
    if (count($words) === 1) {
        return substr($words[0], 0, 3);
    }

    // Otherwise, take two letters from the first word and one from the second
    $first_word_part = substr($words[0], 0, 2);
    $second_word_part = substr($words[1], 0, 1);

    return $first_word_part . $second_word_part;
}



/**
 * Get the list of BZW programs.
 *
 * @return array An associative array of program keys and values.
 */
function get_bzw_programs() {
    return array(
        'id8'              => __('Id8', 'bzw-theme'),
        'bizworld-plus'    => __('BizWorld +', 'bzw-theme'),
        'bizworldpro'      => __('BizWorldPRO', 'bzw-theme'),
        'impact-challenge' => __('Impact Challenge', 'bzw-theme'),
        'yes'              => __('Yes!', 'bzw-theme'),
    );
}

/**
 * Check if the group is a regular school.
 *
 * @param int $group_id The group ID.
 * @return bool True if the group is a regular school, false otherwise.
 */
function is_regular_school($group_id) {
    $school_type = groups_get_groupmeta($group_id, 'school_type');
    return ($school_type === 'regular_school');
}

/**
 * Check if the group is a program.
 *
 * @param int $group_id The group ID.
 * @return bool True if the group is a program, false otherwise.
 */
function is_program($group_id) {
    $school_type = groups_get_groupmeta($group_id, 'school_type');
    return ($school_type === 'program');
}