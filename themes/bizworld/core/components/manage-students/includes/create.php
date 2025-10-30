<?php 

function generate_student_username($first_name, $last_name) {
    // Simple format: first letter of first name + last name (all lowercase)
    $first_letter = strtolower(substr($first_name, 0, 1));
    $last_name_clean = strtolower($last_name);
    $student_username_base = $first_letter . $last_name_clean;
    
    // If username doesn't exist, return it directly
    if (!username_exists($student_username_base)) {
        return $student_username_base;
    }
    
    // If it exists, add a number suffix
    $max_suffix = 999;
    $current_suffix = 1;

    while ($current_suffix <= $max_suffix) {
        $student_username = $student_username_base . $current_suffix;

        if (!username_exists($student_username)) {
            return $student_username;
        }

        $current_suffix++;
    }

    // Handle the case where all possible usernames are taken
    return null;
}

/* 
* Create student
*/

add_action('wp_ajax_create_student', 'create_student');

function create_student() {
    if (isset($_POST['payload']) && $_POST['payload'] == 'create_student_payload' && 
        !empty($_POST['school_id']) && !empty($_POST['classroom_id']) && !empty($_POST['studentFirstName']) && 
        !empty($_POST['studentLastName']) && !empty($_POST['selectedPasswordMode']) && 
        !empty($_POST['selectedPasswordValue']) ) {

        check_ajax_referer('student_create_nonce', 'security');

		global $blog_id, $wpdb;
        $school_id = intval($_POST['school_id']);
        $classroom_id = intval($_POST['classroom_id']);
        $school_trigram = groups_get_groupmeta($school_id, 'school_trigram');
        $school_name = sanitize_text_field($_POST['school_name']);
        $classroom_name = sanitize_text_field($_POST['classroom_name']);
        $studentFirstName = sanitize_text_field($_POST['studentFirstName']);
        $studentLastName = sanitize_text_field($_POST['studentLastName']);
        $studentPasswordMode = sanitize_text_field($_POST['selectedPasswordMode']);
        $studentPassword = sanitize_text_field($_POST['selectedPasswordValue']);

        $available_seats = get_classroom_available_seats($classroom_id);

        // Verify seat availability with detailed error message
        if ($available_seats <= 0) {
            $purchased_seats = (int) groups_get_groupmeta($classroom_id, 'classroom_purchased_seats', true);
            $global_seats = CLASSROOM_BASE_SEATS + $purchased_seats;
            $current_students = count(get_classroom_students($classroom_id));
            
            $error_message = sprintf(
                __('Cannot create student: No available seats in this classroom. Current capacity: %d seats (%d base + %d purchased), Students enrolled: %d', 'bzw-theme'),
                $global_seats,
                CLASSROOM_BASE_SEATS,
                $purchased_seats,
                $current_students
            );
            error_log($error_message);
            wp_send_json_error('Cannot create student: No available seats.');
            return;
        }
        
       
		$studentFullName = $studentFirstName . ' ' . $studentLastName;

        // Generate the student username
        $student_username = generate_student_username($studentFirstName, $studentLastName);
        $studentEmail = $student_username . '@bizworld.org';

        // Create the student user
        $userdata = array(
            'user_login' => $student_username,
            'user_pass' => $studentPassword,
            'user_email' => $studentEmail,
            'first_name' => $studentFirstName,
            'last_name' => $studentLastName,
            'role' => 'student' // Set default role, add 'student' role later
        );

        $student_id = wp_insert_user($userdata);

        // Check for errors in user creation
        if (is_wp_error($student_id)) {
            error_log('User creation failed: ' . $student_id->get_error_message());
            wp_send_json_error('Failed to create student. ' . $student_id->get_error_message());
            return;
        }

        // Add the student to the classroom
        $result = groups_join_group($classroom_id, $student_id);

        // Check if the student was added successfully
        if ($result) {
            // Set the profile type as student
            bp_set_member_type($student_id, 'student');
            //Update seats
            update_classroom_seats_on_student_action($classroom_id);
        } else {
            wp_send_json_error('Failed to add student ID ' . $student_id . ' to group ID ' . $classroom_id);
            error_log("Failed to add student ID {$student_id} to group ID {$classroom_id}");
        }   

        #Enroll student in the school
        groups_join_group($school_id, $student_id);

		//Update student lang :
		$lang_meta = $wpdb->get_blog_prefix($blog_id) . 'lang';
		$school_language = groups_get_groupmeta($school_id, 'school_lang');
		update_user_meta( $student_id, $lang_meta, $school_language );

        // Student Password
        update_user_meta($student_id, 'password_type', $studentPasswordMode);

        if($studentPasswordMode == "picture" && !empty($student_id)){
			$selectedImageUrl = esc_url($studentPassword);
			$selectedImageName = basename($selectedImageUrl);
			update_user_meta($student_id, 'picture_password_image',$selectedImageName);
			update_user_meta($student_id, 'text_password','');
		}else if($studentPasswordMode == 'text' && !empty($student_id)){
			$password = sanitize_text_field($studentPassword);
			update_user_meta($student_id, 'text_password',$password);
			update_user_meta($student_id, 'picture_password_image','');
			wp_set_password($password, $student_id);
			$student_info = get_userdata( $student_id );
			if($student_info ){
				// Store credentials in students_credentials table
                $std_cred_tbl = $wpdb->prefix . "students_credentials";

                $user_exists = $wpdb->get_row("SELECT * FROM $std_cred_tbl WHERE username = '$student_username'");
        
                if($user_exists) {
                    // Update the user details if the user already exists
                    $wpdb->update(
                        $std_cred_tbl,
                        array(
                            'username' => $student_username,
                            'stdcred' => $studentPassword,
                            'first_name' => $studentFirstName,
                            'last_name' => $studentLastName,
                        ),
                        array('username' => $student_username)
                    );
                } else {
                    // Insert the user if not exists (created)
                    $wpdb->insert($std_cred_tbl, array(
                        'username' => $student_username,
                        'stdcred' => $studentPassword,
                        'first_name' => $studentFirstName,
                        'last_name' => $studentLastName,
                    ));
                }
			}
		}
        
        // Response messages
		$student_link = bp_core_get_user_domain( $student_id );
        $student_created_success_message = sprintf(__('The student "%s" has been created successfully. You can access it via the following button', 'bzw-theme'), $studentFullName);

        // Get the updated available seats after student creation
        $updated_available_seats = get_classroom_available_seats($classroom_id);

        wp_send_json_success(array(
            'student_name' => $studentFullName,
            'student_link' => $student_link,
            'student_being_created_message' => __('The student is being created...', 'bzw-theme'),
            'student_created_success_message' => $student_created_success_message,
            'student_creation_error_message' => __('An error occurred while creating the student. Please try again.', 'bzw-theme'),
            'available_seats' => $updated_available_seats
        ));
    } else {
        error_log('Failed to create the student: Required fields missing or invalid payload.');
        wp_send_json_error('Failed to create the student.');
    }
}

/* 
* Suspend student
*/
add_action('wp_ajax_suspend_student', 'suspend_student');

function suspend_student() {
    // Initialize variables for debugging
    $school_id  = isset($_POST['school_id']) ? intval($_POST['school_id']) : null;
    $student_id = isset($_POST['student_id']) ? intval($_POST['student_id']) : null;   
    $classroom_id = isset($_POST['classroom_id']) ? intval($_POST['classroom_id']) : null;   
    $student_name = isset($_POST['student_name']) ? sanitize_text_field($_POST['student_name']) : null;
    
    // Check if payload is set correctly
    if (isset($_POST['payload']) && $_POST['payload'] == 'suspend_student_payload' && 
        !empty($student_id) && !empty($school_id) && !empty($student_name)) {

        check_ajax_referer('suspend_student_nonce', 'security');
        
        // ban member from school
        $member    = new BP_Groups_Member( $student_id, $school_id);
        $member->ban();

        //ban member from classroom of this year
        if(!empty($classroom_id)){
            $member    = new BP_Groups_Member( $student_id, $classroom_id); //ban member from classroom of this year
            $member->ban();
        }
       
        // Change user role to Suspended
        $user = new WP_User($student_id);
        $user->set_role('suspended'); // Ensure 'suspended' role is added in your system

        //Lock student Account
        update_user_meta( (int)$student_id, sanitize_key( 'bzw_user_suspended' ), 'yes' );

        //Log out the student
        $student = WP_Session_Tokens::get_instance($student_id);
        $student->destroy_all();

        //Update seats
        update_classroom_seats_on_student_action($classroom_id);
        $success_message = sprintf(__('The student %s has been suspended.', 'bzw-theme'), $student_name);
        wp_send_json_success(array('message' => $success_message));
    } else {
        // Create a debug message to identify the source of the issue
        $error_message = __('Invalid request.', 'bzw-theme');
        if (empty($_POST['payload'])) {
            $error_message .= ' Payload is missing.';
        } elseif ($_POST['payload'] !== 'suspend_student_payload') {
            $error_message .= ' Invalid payload value.';
        }
        if (empty($student_id)) {
            $error_message .= ' Student ID is missing.';
        }
        if (empty($student_name)) {
            $error_message .= ' Student name is missing.';
        }

        wp_send_json_error(array('message' => $error_message));
    }

    wp_die();
}
add_action('wp_ajax_delete_student', 'delete_student');

function delete_student() {
    // Initialize variables for debugging
    $school_id  = isset($_POST['school_id']) ? intval($_POST['school_id']) : null;
    $student_id = isset($_POST['student_id']) ? intval($_POST['student_id']) : null;   
    $classroom_id = isset($_POST['classroom_id']) ? intval($_POST['classroom_id']) : null;   
    $student_name = isset($_POST['student_name']) ? sanitize_text_field($_POST['student_name']) : null;
    
    // Check if payload is set correctly
    if (isset($_POST['payload']) && $_POST['payload'] == 'delete_student_payload' && 
        !empty($student_id) && !empty($school_id) && !empty($student_name)) {

        check_ajax_referer('delete_student_nonce', 'security');
        
        wp_delete_user($student_id);
        //Update seats
        update_classroom_seats_on_student_action($classroom_id);
        $success_message = sprintf(__('The student %s has been deleted.', 'bzw-theme'), $student_name);
        wp_send_json_success(array('message' => $success_message));
    } else {
        // Create a debug message to identify the source of the issue
        $error_message = __('Invalid request.', 'bzw-theme');
        if (empty($_POST['payload'])) {
            $error_message .= ' Payload is missing.';
        } elseif ($_POST['payload'] !== 'delete_student_payload') {
            $error_message .= ' Invalid payload value.';
        }
        if (empty($student_id)) {
            $error_message .= ' Student ID is missing.';
        }
        if (empty($student_name)) {
            $error_message .= ' Student name is missing.';
        }

        wp_send_json_error(array('message' => $error_message));
    }

    wp_die();
}

add_filter( 'wp_authenticate_user','check_suspend');

function check_suspend( $user ){
    if( is_wp_error( $user ) ){
        return $user;
    }
    if( is_object( $user ) && isset( $user->ID ) && 'yes' === get_user_meta( (int)$user->ID, sanitize_key( 'bzw_user_suspended' ), true ) ){

        return new WP_Error( 'suspended', ( $error_message ) ? $error_message : __( 'Your bizworld account is suspended !', 'bzw-theme' ) );
    }
    else{
        return $user;
    }
}

/**
 * Update Classroom Seats on Student Action.
 *
 * Updates classroom seats when a student is added, deleted, or moved.
 * This function recalculates the global seats, available seats, 
 * and updates the relevant group meta for the given classroom.
 *
 * @since v3
 *
 * @param int $classroom_id ID of the classroom to update.
 * @return void
 */
function update_classroom_seats_on_student_action($classroom_id) {
    // Get purchased seats
    $purchased_seats = (int) groups_get_groupmeta($classroom_id, 'classroom_purchased_seats', true);
    
    // Calculate global seats
    $global_seats = CLASSROOM_BASE_SEATS + $purchased_seats;
    
    // Get current number of students
    $student_count = count(get_classroom_students($classroom_id));
    
    // Calculate available seats
    $available_seats = $global_seats - $student_count;
    
    // Update group meta
    groups_update_groupmeta($classroom_id, 'classroom_global_seats', $global_seats);
    groups_update_groupmeta($classroom_id, 'classroom_available_seats', $available_seats);
    groups_update_groupmeta($classroom_id, 'classroom_purchased_seats', $purchased_seats);

    // Optional logging for debugging
    error_log("Seats updated for Classroom ID: {$classroom_id} - Global: {$global_seats}, Available: {$available_seats}, Purchased: {$purchased_seats}, Student Count: {$student_count}");
}


/* 
* Check classroom seat availability
*/
add_action('wp_ajax_check_classroom_seats', 'check_classroom_seats_unified');

function check_classroom_seats_unified() {
    // Try to verify either nonce - for create-student or bulk-create-student
    $security_valid = false;
    
    if (isset($_POST['security'])) {
        // Try student_create_nonce first
        if (wp_verify_nonce($_POST['security'], 'student_create_nonce')) {
            $security_valid = true;
        } 
        // Try bulk_student_create_nonce if first fails
        else if (wp_verify_nonce($_POST['security'], 'bulk_student_create_nonce')) {
            $security_valid = true;
        }
    }
    
    if (!$security_valid) {
        error_log('check_classroom_seats: Invalid nonce provided');
        wp_send_json_error('Security check failed.');
        return;
    }
    
    $classroom_id = isset($_POST['classroom_id']) ? intval($_POST['classroom_id']) : 0;
    
    if (!$classroom_id) {
        error_log('check_classroom_seats: No classroom ID provided');
        wp_send_json_error('Classroom ID is required.');
        return;
    }
    
    if (function_exists('is_bzw_manager') && is_bzw_manager()) {
        $purchased_seats = (int) groups_get_groupmeta($classroom_id, 'classroom_purchased_seats', true);
        $global_seats = CLASSROOM_BASE_SEATS + $purchased_seats;
        $student_count = count(get_classroom_students($classroom_id));
        $available_seats = $global_seats - $student_count;
        
        error_log("check_classroom_seats: Classroom $classroom_id - Available: $available_seats, Total: $global_seats, Students: $student_count");
        
        wp_send_json_success(array(
            'available_seats' => $available_seats,
            'total_seats' => $global_seats,
            'purchased_seats' => $purchased_seats,
            'base_seats' => CLASSROOM_BASE_SEATS,
            'current_students' => $student_count
        ));
    } else {
        error_log('check_classroom_seats: Unauthorized access attempt by user ' . get_current_user_id());
        wp_send_json_error('Unauthorized access.');
    }
}

/*
* Get purchase shortcode for dynamic loading
*/
add_action('wp_ajax_get_purchase_shortcode', 'get_purchase_shortcode');

function get_purchase_shortcode() {
    // Try both nonces - first the bulk nonce, then the regular nonce
    if (!wp_verify_nonce($_POST['security'], 'bulk_student_create_nonce') && 
        !wp_verify_nonce($_POST['security'], 'student_create_nonce')) {
        wp_send_json_error('Security check failed.');
        return;
    }
    
    $classroom_id = isset($_POST['classroom_id']) ? intval($_POST['classroom_id']) : 0;
    
    if (!$classroom_id) {
        wp_send_json_error('Classroom ID is required.');
        return;
    }
    
    if (function_exists('is_bzw_manager') && is_bzw_manager()) {
        $shortcode_html = do_shortcode('[add_to_cart_form sku="seat" classroom_id="' . esc_attr($classroom_id) . '" text="Purchase More Seats" hide_quantity=false align="center"]');
        wp_send_json_success($shortcode_html);
    } else {
        wp_send_json_error('Unauthorized access.');
    }
}
//TODO Restore Account