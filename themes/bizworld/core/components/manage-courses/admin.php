<?php 


add_action('user_register', 'bzw_onboarding_course_user_update');
add_action('set_user_role', 'bzw_onboarding_course_user_update');
add_action('profile_update', 'bzw_onboarding_course_user_update');

/**
 * Enroll educators and admins in all onboarding courses
 *
 * @since V2
 */

function bzw_onboarding_course_user_update($user_id) {
	// Check if the user ID is valid
	if (!empty($user_id)) {
		//Educator :
		// First: get all onboarding courses ( for educators )
		$educator_onboarding_course_slugs = array('educator-support', 'support-pour-lenseignant');

		foreach($educator_onboarding_course_slugs as $educator_onboarding_course_slug) {
			$onboarding_course = get_page_by_path($educator_onboarding_course_slug, OBJECT, 'sfwd-courses');

			if ($onboarding_course) {
				$onboarding_course_id = $onboarding_course->ID;

				// Get the roles for the user being created or updated
				$user_roles = get_userdata($user_id)->roles;

				// Check if the user has any of the specified roles
				if (array_intersect($user_roles, array('administrator', 'bzw_admin', 'educator'))) {
					ld_update_course_access($user_id, $onboarding_course_id);
				}
			}
		}
		// Organizational admin :
		// First: get all onboarding courses ( for organizational admins )
		$school_admin_onboarding_course_slugs = array('support-for-the-administrator', 'support-pour-ladministrateur');

		foreach($school_admin_onboarding_course_slugs as $school_admin_onboarding_course_slug) {
			$onboarding_course = get_page_by_path($school_admin_onboarding_course_slug, OBJECT, 'sfwd-courses');

			if ($onboarding_course) {
				$onboarding_course_id = $onboarding_course->ID;

				// Get the roles for the user being created or updated
				$user_roles = get_userdata($user_id)->roles;

				// Check if the user has any of the specified roles
				if (array_intersect($user_roles, array('administrator', 'bzw_admin', 'organizational_admin', 'director'))) {
					ld_update_course_access($user_id, $onboarding_course_id);
				}
			}
		}
	}
}

add_action('wp_insert_post', 'bzw_admins_course_access', 99999, 1);
/**
 * Set admins Enrolled in all courses by default
 *
 * @since V2
 */

 //TODO : should be hooked into update or create course

 function bzw_admins_course_access($course_id){

	$post_type = get_post_type($course_id);

	if ( 'sfwd-courses' === $post_type ) {

		$user_query = new WP_User_Query(
			array(
				'role__in' => array('administrator', 'bzw_admin'),
			)
		);

		$administrators = $user_query->get_results();

		$bzw_admin = '';

		foreach ($administrators as $administrator) {
			$bzw_admin = $administrator->ID;
			ld_update_course_access($bzw_admin, $course_id);
		}
	}

}


//add_action('wp_insert_post', 'bzw_update_course_groups', 99999, 1);

/**
 *  Update course groups lists after update or publish course
 *
 * @since V2
 */

 //TODO Restore after finish

/*  function bzw_update_course_groups($post_id) {

    $post_type = get_post_type($post_id);

    if ('sfwd-courses' === $post_type) {
        // Get all selected course categories
        $course_terms = wp_get_post_terms($post_id, 'ld_course_category');

		// Get all groups for each course category
		foreach ($course_terms as $course_term) {

			$groups = get_all_groups_of_type($course_term->slug);

			// Loop through the groups for the current course category
			foreach ($groups as $group) {
				// Get Learndash group ID from BuddyPress group ID
				$ld_group_id = bp_ld_sync('buddypress')->helpers->getLearndashGroupId($group['id']);
				
				// Add the course to the program for the current group
				update_post_meta($post_id, 'learndash_group_enrolled_' . $ld_group_id, time());
			}
		}
		
    }
} */

//TODO : Comment after finish (this removes the course from all courses that did not have the same program)

function bzw_update_course_groups($post_id) {

    $post_type = get_post_type($post_id);

    if ('sfwd-courses' === $post_type) {
        // Get all selected course categories
        $course_terms = wp_get_post_terms($post_id, 'ld_course_category');


		// Get all groups for each course category
		foreach ($course_terms as $course_term) {

			$groups = get_all_groups_of_type($course_term->slug);

			// Loop through the groups for the current course category
			foreach ($groups as $group) {
				// Get Learndash group ID from BuddyPress group ID
				$ld_group_id = bp_ld_sync('buddypress')->helpers->getLearndashGroupId($group['id']);
				
				// Add the course to the program for the current group
				update_post_meta($post_id, 'learndash_group_enrolled_' . $ld_group_id, time());
			}
		}
		

        // Get all groups having the course
        $course_groups = learndash_get_course_groups($post_id, true);

        foreach ($course_groups as $learndash_group_id) {
            $remove_course = true;

            // Get BuddyPress group ID from LearnDash group ID
            $bp_group_id = get_post_meta($learndash_group_id, '_sync_group_id', true);
            
            // Check if the group type matches any of the selected course categories
            foreach ($course_terms as $course_term) {
                $program = bp_groups_get_group_type($bp_group_id);
                if ($program == $course_term->slug) {
                    $remove_course = false;
                    break; // Exit the loop if a match is found
                }
            }

            // Remove the course if the group type doesn't match any of the selected course categories
            if ($remove_course) {
                delete_post_meta($post_id, 'learndash_group_enrolled_' . $learndash_group_id);
            }
        }
    }
}



add_action('add_meta_boxes', 'change_meta_box_titles');

function change_meta_box_titles() {
    global $wp_meta_boxes; 

	//$wp_meta_boxes['sfwd-courses']['side']["core"]["categorydiv"]["title"] = __('Age', 'bzw-theme');
	$wp_meta_boxes['sfwd-courses']['side']["core"]["ld_course_categorydiv"]["title"] = __('Program', 'bzw-theme');
}

function rewrite_course_program( $taxonomy, $object_type, $args ) {
    if ( 'ld_course_category' == $taxonomy ) {
        remove_action( current_action(), __FUNCTION__ );

        $args['labels'] = array(
            
            'name'              => esc_html_x( 'Program', 'bzw-theme'),       
            'singular_name'     => esc_html_x( 'Program', 'bzw-theme' ),       
            'search_items'      => esc_html_x( 'Search Programs', 'bzw-theme' ),        
            'all_items'         => esc_html_x( 'All Programs', 'bzw-theme' ),       
            'parent_item'       => esc_html_x( 'Parent Program', 'bzw-theme' ),       
            'parent_item_colon' => esc_html_x( 'Parent Program:', 'bzw-theme' ),         
            'edit_item'         => esc_html_x( 'Edit Program', 'bzw-theme' ),        
            'update_item'       => esc_html_x( 'Update Program', 'bzw-theme' ),          
            'add_new_item'      => esc_html_x( 'Add New Program', 'bzw-theme' ),          
            'new_item_name'     => esc_html_x( 'New Program Name', 'bzw-theme' ),         
            'menu_name'         => esc_html_x( 'Programs', 'bzw-theme' ),
        );

        $args['label'] = __('Program', 'bzw-theme');

        register_taxonomy( $taxonomy, $object_type, $args );
    }


}
add_action( 'registered_taxonomy_ld_course_category', 'rewrite_course_program', 10, 3 );

// Remove the metabox from the parent theme
function remove_parent_metabox() {
    remove_meta_box('post_price_box', 'sfwd-courses', 'normal');
	remove_meta_box( 'postexcerpt', null, 'normal' );
}
add_action('add_meta_boxes', 'remove_parent_metabox', 33);


// Metabox content for the child theme
function course_video_preview_meta_box_callback($post) { ?>
	<div class="sfwd sfwd_options sfwd-courses_settings">
	<div class="sfwd_input">
		<span class="sfwd_option_label">
			<a class="sfwd_help_text_link" style="cursor:pointer;"
			   title="<?php _e( 'Click for Help!', 'buddyboss-theme' ) ?>"
			   onclick="toggleVisibility('sfwd-courses_course_video_url_tip');">
				<img alt="" src="<?php echo get_template_directory_uri(); ?>/assets/images/question.png"/>
				<label for="buddyboss_lms_course_video"
					   class="sfwd_label buddyboss_lms_course_video_label"><?php echo __( 'Preview Video URL', 'buddyboss-theme' ); ?></label>
			</a>
		</span>
		<span class="sfwd_option_input">
			<div class="sfwd_option_div">
				<?php
				// Add a nonce field so we can check for it later.
				wp_nonce_field( 'buddyboss_lms_course_video_meta_box', 'buddyboss_lms_course_video_meta_box_nonce' );

				$value = get_post_meta( $post->ID, '_buddyboss_lms_course_video', true );
				echo '<textarea id="buddyboss_lms_course_video" name="buddyboss_lms_course_video" rows="2" style="width:100%;">' . esc_attr( $value ) . '</textarea>';
				?>
			</div>
			<div class="sfwd_help_text_div" style="display:none"
				 id="sfwd-courses_course_video_url_tip">
				 <label class="sfwd_help_text"><?php echo __( 'Enter preview video URL for the course. The video will be added on single course price box.', 'buddyboss-theme' ); ?></label></div>
		</span>
		<p style="clear:left"></p>
	</div>
</div>
<?php
}


function create_manage_courses_metabox_context( $post ) {

	if( get_current_screen()->id == 'sfwd-courses' ){
		do_meta_boxes(get_current_screen(), 'manage-courses-metabox', $post );

		add_action('add_meta_boxes', 'course_preview_meta_box');
	}
    
}
add_action( 'edit_form_after_title', 'create_manage_courses_metabox_context' );
add_action( 'load-post-new.php', 'create_manage_courses_metabox_context' );
add_action( 'load-post.php', 'create_manage_courses_metabox_context' );

function course_preview_meta_box() {

	add_meta_box(
		'course_video_preview',
		__('Course Video Preview', 'buddyboss-theme'), // Title
		'course_video_preview_meta_box_callback',
		'sfwd-courses',
		'manage-courses-metabox',	// a new context
	);

	add_meta_box(
		'course_description_preview',
		__('Course Short Description', 'buddyboss-theme'), // Title
		'course_short_description_output_callback',
		'sfwd-courses',
		'manage-courses-metabox',	// a new context
	);

}
//add_action('add_meta_boxes', 'course_video_preview_meta_box');

function course_short_description_output_callback( $post ) {
	$settings = [
		'textarea_name' => 'excerpt',
		'quicktags'     => [ 'buttons' => 'em,strong,link' ],
		'tinymce'       => [
			'theme_advanced_buttons1' => 'bold,italic,strikethrough,separator,bullist,numlist,separator,blockquote,separator,justifyleft,justifycenter,justifyright,separator,link,unlink,separator,undo,redo,separator',
			'theme_advanced_buttons2' => '',
		],
		'editor_css'    => '<style>#wp-excerpt-editor-container .wp-editor-area{height:175px; width:100%;}</style>',
	];

	wp_editor( htmlspecialchars_decode( $post->post_excerpt, ENT_QUOTES ), 'excerpt', $settings );
}



add_action('save_post', 'save_course_video_data');

/**
 * When the post is saved, saves our custom data.
 *
 * @param int $post_id The ID of the post being saved.
 */
function save_course_video_data( $post_id ) {

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ){
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ){
		return;
	}
	$post_type = get_post_type( $post_id );

	if( trim( $post_type ) == 'sfwd-courses' && isset($_POST['buddyboss_lms_course_video'])) {
		// Sanitize user input.
		$data = sanitize_text_field( $_POST['buddyboss_lms_course_video'] );

		// Update the meta field in the database.
		update_post_meta( $post_id, '_buddyboss_lms_course_video', $data );
	}
	
}