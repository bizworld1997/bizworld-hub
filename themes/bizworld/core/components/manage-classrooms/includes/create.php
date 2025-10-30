<?php 

add_filter( 'bp_nouveau_get_groups_directory_nav_items', 'add_create_class_nav_item' );

function add_create_class_nav_item( $nav_items ) {

    $nav_items['personal']['text'] =  __( 'Classrooms', 'bzw-theme' );

    return $nav_items;
}

/* 
* Generate Purchase button
*/

add_action('wp_ajax_generate_purchase_classroom_button', 'generate_purchase_classroom_from_program');

function generate_purchase_classroom_from_program() {
    if (isset($_POST['payload']) && $_POST['payload'] == 'generate_purchase_classroom_button' && isset($_POST['classroom_program']) && isset($_POST['school_id'])) {
        check_ajax_referer('generate_purchase_classroom_button', 'security');

        $classroom_program = sanitize_text_field($_POST['classroom_program']);
        $classroom_name = sanitize_text_field($_POST['classroom_name']);
        $school_id = intval($_POST['school_id']);

        $purchase_button_html = do_shortcode('
            [add_to_cart_form 
                sku="' . esc_attr($classroom_program) . '" 
                text="Purchase Classroom" 
                align="center" 
                school_id="' . esc_attr($school_id) . '"
                classroom_name="' . esc_attr($classroom_name) . '"
                classroom_program="' . esc_attr($classroom_program) . '" 
                educator_ids="" 
            ]
        ');

        // Return the HTML as part of the AJAX response
        echo json_encode(array(
            'html' => $purchase_button_html,
        ));        

        wp_die();
    }
}

add_action('wp_ajax_generate_educator_hidden_fields', 'generate_educator_hidden_fields_callback');

function generate_educator_hidden_fields_callback() {
    if (!isset($_POST['educator_ids']) || !is_array($_POST['educator_ids'])) {
        wp_send_json_error('Invalid educator data.');
    }

    // Verify the nonce (uncomment and replace with your nonce action)
    // check_ajax_referer('your_nonce_action', 'security');

    $educator_ids = $_POST['educator_ids']; // Get the array of educator IDs

    // Convert the array of educator IDs into a comma-separated string
    $educator_ids_string = implode(',', $educator_ids);

    // Return the generated HTML
    wp_send_json_success(array(
        'educator_ids_string' => $educator_ids_string,
    ));
}



function get_courses_from_program($program) {

    // Hook to switch WPML language to $school_lang
    //do_action('wpml_switch_language', $school_lang);

    // Create a custom query to get all courses with the specified program category
    $args = array(
        'post_type' => 'sfwd-courses',
        'post_status' => 'publish',
        'numberposts' => -1,
        'suppress_filters' => false,
        'tax_query' => array(
            array(
                'taxonomy' => 'ld_course_category',
                'field' => 'slug',
                'terms' => $program,
            ),
        ),
    );

    // Retrieve courses in the specified language
    $courses = get_posts($args);

    $courses_ids = array();

    // Insert courses into the given group type
    if (!empty($program)) {
        foreach ($courses as $course) {
            $course_slug = $course->post_name;
            $course_id = get_page_by_path($course_slug, OBJECT, 'sfwd-courses')->ID;
            $courses_ids[] = $course_id;
        }
    }

    return $courses_ids;
}

/* 
* Create Classroom
*/

add_action('wp_ajax_create_classroom', 'create_classroom');

function create_classroom() {
    if (isset($_POST['payload']) && $_POST['payload'] == 'create_classroom_payload' && 
    !empty($_POST['school_id']) && !empty($_POST['classroomName']) && !empty($_POST['program']) ) {
        check_ajax_referer('classroom_create_nonce', 'security');

        global $wpdb;
        $this_year = get_option('school_year');
        $school_id = intval($_POST['school_id']);
        $school_name = sanitize_text_field($_POST['school_name']);
        $classroom_name = sanitize_text_field($_POST['classroomName']);
        $classroom_year = intval($_POST['classroom_year']);
        $classroom_grade = intval($_POST['classroom_grade']);
        $program = sanitize_text_field($_POST['program']);
        
        $DirectorsIds = get_school_directors($school_id);
        $SchoolAdminsIds = get_school_admins($school_id);
        $school_slug = sanitize_title_with_dashes($school_name);
        $classe_slug = sanitize_title_with_dashes($classroom_name);
        $classroom_slug = $classe_slug . '-' . $this_year . '-' . $school_slug;
        $school_trigram = groups_get_groupmeta($school_id, 'school_trigram');
        $school_lang = groups_get_groupmeta($school_id, 'school_lang');

        //optional
        $EducatorIds = $_POST['EducatorIds'];

        // Check if functions exist
        if ( !function_exists('groups_join_group') || !function_exists('groups_promote_member') ) {
            wp_send_json_error('Required BuddyPress functions are missing.');
            return;
        }

        // Create group if it doesn't exist
        $args = array (
            'name'          => $classroom_name,
            'slug'          => groups_check_slug($classroom_slug),
            'status'        => 'hidden',
        );

        $classroom_exist = BP_Groups_Group::group_exists($classroom_slug);

        if (!$classroom_exist) {
            $classroom_id = groups_create_group($args);
        } else {
            wp_send_json_error(__('Classroom already exists', 'bzw-theme'));
            return;
        }

        // Group created successfully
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

                // Modify the post's "guid" to match $classe_slug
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
                //$classroom_code = $school_trigram . $ld_group_id . $classe_slug;

                $base_code = $school_trigram . $ld_group_id . $classe_slug;
                $classroom_code = substr(md5($base_code), 0, 10);

                # Update classroom details
                groups_update_groupmeta($classroom_id, 'invite_status', 'admins');
                groups_update_groupmeta($classroom_id, 'school_name', $school_name);
                groups_update_groupmeta($classroom_id, 'school_year', $this_year);
                groups_update_groupmeta($classroom_id, 'classroom_year', $classroom_year);
                groups_update_groupmeta($classroom_id, 'classroom_grade', $classroom_grade);
                groups_update_groupmeta($classroom_id, 'classroom_code', $classroom_code);
                groups_update_groupmeta($classroom_id, 'collection_type', 'school_classroom');
                groups_update_groupmeta($classroom_id, 'school_type', 'school_classroom');
                groups_update_groupmeta($classroom_id, 'was_edited_by_create_php', 'yes');

                //seats
                $purchased_seats = 0;
                $global_seats = CLASSROOM_BASE_SEATS + $purchased_seats;
                $student_count = count(get_classroom_students($classroom_id));
                $available_seats = $global_seats - $student_count;
                
                groups_update_groupmeta($classroom_id, 'classroom_global_seats', $global_seats);
                groups_update_groupmeta($classroom_id, 'classroom_available_seats', $available_seats);
                groups_update_groupmeta($classroom_id, 'classroom_purchased_seats', $purchased_seats);
                groups_update_groupmeta($classroom_id, 'was_edited_by_create_php_262', 'yes');

                # Enroll educators only if there are
                if(!empty($EducatorIds)){
                    
                    foreach ($EducatorIds as $educatorId) {
                        // Add the user to the group
                        $result = groups_join_group($classroom_id, $educatorId);

                        // Check if the user was added successfully
                        if ($result) {
                            // Promote the user to group admin
                            groups_promote_member($educatorId, $classroom_id, 'admin');
                        } else {
                            wp_send_json_error('Failed to add educator ID ' . $educatorId . 'to group ID ' . $classroom_id);
                            error_log("Failed to add educator ID {$educatorId} to group ID {$classroom_id}");
                        }
                    }
                }

                # Enroll directors
                foreach ($DirectorsIds as $directorId) {
                    // Add the user to the group
                    $result = groups_join_group($classroom_id, $directorId);

                    // Check if the user was added successfully
                    if ($result) {
                        // Promote the user to group admin
                        groups_promote_member($directorId, $classroom_id, 'admin');
                    } else {
                        wp_send_json_error('Failed to add director ID ' . $directorId . 'to group ID ' . $classroom_id);
                        error_log("Failed to add director ID {$directorId} to group ID {$classroom_id}");
                    }
                }

                # Enroll organizational admins
                foreach ($SchoolAdminsIds as $schoolAdminId) {
                    // Add the user to the group
                    $result = groups_join_group($classroom_id, $schoolAdminId);

                    // Check if the user was added successfully
                    if ($result) {
                        // Promote the user to group admin
                        groups_promote_member($schoolAdminId, $classroom_id, 'admin');
                    } else {
                        wp_send_json_error('Failed to add director ID ' . $schoolAdminId . 'to group ID ' . $classroom_id);
                        error_log("Failed to add director ID {$schoolAdminId} to group ID {$classroom_id}");
                    }
                }
            }

            //Creating
            $creating_classrrom_header = __('CREATING CLASSROOM', 'bzw-theme');
            $classroom_being_created_message = __('The classroom is being created...', 'bzw-theme');
            $classroom_creation_error_message = __('An error occurred while creating the classroom. Please try again.', 'bzw-theme');
            //Created
            $classroom_created_success_message = sprintf(__('The classroom "%s" has been created successfully. You can access it via the following button', 'bzw-theme'), $classroom_name);

            echo json_encode(array(
                'classroom_name' => $classroom_name,
                'classroom_link' => $classroom_link,
                'classroom_being_created_message' => $classroom_being_created_message,
                'classroom_created_success_message' => $classroom_created_success_message,
                'classroom_creation_error_message' => $classroom_creation_error_message,
                '$courses' => $courses,
                'school_lang' => $school_lang,

            ));

            wp_die();
        } else {
            wp_send_json_error('Failed to create the classroom group.');
        }
    } else {
        wp_send_json_error('Invalid or missing parameters.');
    }
}


/* 
* delete Classroom
*/

add_action('wp_ajax_delete_classroom', 'delete_classroom');

function delete_classroom() {

     check_ajax_referer('delete_classroom_nonce', 'security');

    // Check if required POST data is set
    if (isset($_POST['payload']) && $_POST['payload'] === 'delete_classroom_payload' && 
        !empty($_POST['classroom_id']) && !empty($_POST['classroom_name'])) {
        
        global $wpdb;
        $classroom_id = intval($_POST['classroom_id']);
        $classroom_name = sanitize_text_field($_POST['classroom_name']);

        // Check if the required function exists
        if (!function_exists('groups_delete_group')) {
            wp_send_json_error('Required BuddyPress functions are missing.');
            return;
        }

        // Attempt to delete the classroom group
        if (groups_delete_group($classroom_id)) {
            $classroom_deleted_success_message = sprintf(__('The classroom "%s" has been deleted successfully.', 'bzw-theme'), $classroom_name);
            wp_send_json_success(array('message' => $classroom_deleted_success_message));
        } else {
            $classroom_deleting_error_message = __('An error occurred while deleting the classroom. Please try again.', 'bzw-theme');
            wp_send_json_error(array('message' => $classroom_deleting_error_message));
        }
    } else {
        wp_send_json_error('Failed to delete the classroom group. Missing required data.');
    }

    wp_die();
}

// Purshase Classroom Program

add_action('woocommerce_after_order_notes', 'add_classroom_name_checkout_field');

function add_classroom_name_checkout_field($checkout) {
    woocommerce_form_field('classroom_name', array(
        'type'        => 'text',
        'class'       => array('form-row-wide'),
        'label'       => __('Classroom Name'),
        'placeholder' => __('Enter the Classroom Name'),
        'required'    => true,
    ), $checkout->get_value('classroom_name'));
}

//add_action('woocommerce_checkout_process', 'validate_classroom_name_field');

function validate_classroom_name_field() {
    if (!$_POST['classroom_name']) {
        wc_add_notice(__('Please enter a classroom name.'), 'error');
    }
}


/**
 * Creates a classroom associated with a specific order and optional school.
 *
 * @param int|null $school_id Optional. The ID of the school to associate the classroom with.
 * @param int $order_id The ID of the order triggering classroom creation.
 * @param string $product_sku The SKU of the product associated with the classroom.
 * @return int|WP_Error The ID of the created classroom on success, or WP_Error on failure.
 */
function create_classroom_from_order($order_id, $product_sku, $school_id = null) {
    // Generate classroom name and slug
    $classroom_name = 'Classroom for Order ' . $order_id; // Customize this as needed
    $classroom_slug = 'classroom-' . $order_id . '-' . time(); // Ensure uniqueness

    // Define classroom arguments
    $classroom_args = [
        'creator_id'   => get_current_user_id(),
        'name'         => $classroom_name,
        'slug'         => $classroom_slug,
        'description'  => 'Automatically created classroom for order ' . $order_id,
        'status'       => 'private', // Example status; adjust based on requirements
        'enable_forum' => false,     // Example forum setting; adjust as needed
    ];

    // Create the classroom
    $classroom_id = groups_create_group($classroom_args);

    if (!$classroom_id) {
        // Handle failure
        error_log("Failed to create classroom for Order ID: {$order_id}");
        return new WP_Error('failed_to_create_classroom', __('Failed to create classroom', 'text-domain'));
    }

    // Assign the classroom to a school if provided
    if ($school_id) {
        global $wpdb;
        $update_school = $wpdb->update(
            $wpdb->prefix . 'bp_groups',
            ['parent_id' => $school_id],
            ['id' => $classroom_id]
        );

        if (false === $update_school) {
            error_log("Failed to associate classroom ID {$classroom_id} with school ID {$school_id}");
        }
    }

    return $classroom_id;
}


    /**
     * Handles the logic for classroom creation and related metadata updates.
     *
     * @param int $classroom_id The ID of the created classroom.
     * @param int $school_id The ID of the associated school.
     * @param int $order_id The ID of the order triggering the classroom creation.
     * @param string $product_sku The SKU of the product associated with the classroom.
     * @return void
     */
    function handle_classroom_creation_logic($classroom_id, $school_id, $order_id, $product_sku) {
        // Assign the group type to the classroom
        bp_groups_set_group_type($classroom_id, $product_sku, true);

        // Add metadata to the classroom
        groups_update_groupmeta($classroom_id, 'created_via_order', $order_id);
        groups_update_groupmeta($classroom_id, 'program_type', $product_sku);

        // Example: Further custom logic for the classroom
        if (!empty($school_id)) {
            // Update metadata for school association
            groups_update_groupmeta($classroom_id, 'school_id', $school_id);
    }

    // Add more logic if needed, such as enrolling users, assigning admins, etc.
}
