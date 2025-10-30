<?php 

/* 
* Create educator
*/

add_action('wp_ajax_create_educator', 'create_educator');

function create_educator() {
    if (isset($_POST['payload']) && $_POST['payload'] == 'create_educator_payload' && 
        !empty($_POST['school_id']) && !empty($_POST['EducatorFirstName']) && 
        !empty($_POST['EducatorLastName']) && !empty($_POST['EducatorEmail']) && 
        !empty($_POST['EducatorPassword']) ) {

        check_ajax_referer('educator_create_nonce', 'security');

		global $blog_id, $wpdb;
        $school_id = intval($_POST['school_id']);
        $school_name = sanitize_text_field($_POST['school_name']);
        $EducatorFirstName = sanitize_text_field($_POST['EducatorFirstName']);
        $EducatorLastName = sanitize_text_field($_POST['EducatorLastName']);       
        $EducatorEmail = sanitize_email($_POST['EducatorEmail']);
        // Don't sanitize password to preserve special characters
        $EducatorPassword = $_POST['EducatorPassword'];
       
		$EducatorFullName = $EducatorFirstName . ' ' . $EducatorLastName;

        //optional
        $ClassroomIds = $_POST['ClassroomIds'];

        // Generate the educator username
        $educator_username = strtolower(substr($EducatorFirstName, 0, 1) . '.' . $EducatorLastName);

        // Check if the username already exists
        if (username_exists($educator_username)) {
            $suffix = 1;
            while (username_exists($educator_username . $suffix)) {
                $suffix++;
            }
            $educator_username .= $suffix;
        }

        // Create the educator user
        $userdata = array(
            'user_login' => $educator_username,
            'user_pass' => $EducatorPassword,
            'user_email' => $EducatorEmail,
            'first_name' => $EducatorFirstName,
            'last_name' => $EducatorLastName,
            'role' => 'group_leader' // Set default role, add 'educator' role later
        );

        $educator_id = wp_insert_user($userdata);

        // Check for errors in user creation
        /* if (is_wp_error($educator_id)) {
            wp_send_json_error('Failed to create educator.');
            return;
        } */
        if (is_wp_error($educator_id)) {
            error_log('User creation failed: ' . $educator_id->get_error_message());
            wp_send_json_error('Failed to create educator. ' . $educator_id->get_error_message());
            return;
        }

        // Assign 'educator' role to the user
        $user = new WP_User($educator_id);
        $user->add_role('educator');

        # Assign Classrooms to the educator only if there are
        if(!empty($ClassroomIds)){
            foreach ($ClassroomIds as $ClassroomId) {
                // Add the user to the classroom
                $result = groups_join_group($ClassroomId, $educator_id);

                // Check if the user was added successfully
                if ($result) {
                    // Promote the user to group admin
                    groups_promote_member($educator_id, $ClassroomId, 'admin');

                    // Get associated LearnDash group ID and update user meta
                    $ld_group_id = bp_ld_sync('buddypress')->helpers->getLearndashGroupId($ClassroomId);
                    update_user_meta($educator_id, 'learndash_group_leaders_' . $ld_group_id, $ld_group_id);
                } else {
                    wp_send_json_error('Failed to add educator ID ' . $educator_id . ' to group ID ' . $ClassroomId);
                    error_log("Failed to add educator ID {$educator_id} to group ID {$ClassroomId}");
                }
            }
        }

        // Enroll the user in the school group as moderator
        $enroll_school = groups_join_group($school_id, $educator_id);
        if ($enroll_school) {
            groups_promote_member($educator_id, $school_id, 'mod');
        }

        // Update user meta
        update_user_meta($educator_id, 'school', $school_id);

		//Update educator lang :
		$lang_meta = $wpdb->get_blog_prefix($blog_id) . 'lang';
		$school_language = groups_get_groupmeta($school_id, 'school_lang');
		update_user_meta( $educator_id, $lang_meta, $school_language );

        bp_set_member_type($educator_id, 'educator');	

        // Store credentials in students_credentials table
        $std_cred_tbl = $wpdb->prefix . "students_credentials";

        $user_exists = $wpdb->get_row("SELECT * FROM $std_cred_tbl WHERE username = '$educator_username'");

        if($user_exists) {
            // Update the user details if the user already exists
            $wpdb->update(
                $std_cred_tbl,
                array(
                    'username' => $educator_username,
                    'stdcred' => $EducatorPassword,
                    'first_name' => $EducatorFirstName,
                    'last_name' => $EducatorLastName,
                ),
                array('username' => $educator_username)
            );
        } else {
            // Insert the user if not exists (created)
            $wpdb->insert($std_cred_tbl, array(
                'username' => $educator_username,
                'stdcred' => $EducatorPassword,
                'first_name' => $EducatorFirstName,
                'last_name' => $EducatorLastName,
            ));
        }

        // Send email to the educator
        $subject = __('Welcome to Bizworld.org', 'bzw-theme');
        ob_start();
        include MTE_TEMPLATE_DIR . 'educator-email.php'; 
        $message = ob_get_clean();

        // Set email headers
        $headers = array('Content-Type: text/html; charset=UTF-8');

        // Send the email
        wp_mail($EducatorEmail, $subject, $message, $headers);

        // Response messages
		$educator_link = bp_core_get_user_domain( $educator_id );
        $educator_created_success_message = sprintf(__('The educator "%s" has been created successfully. You can access it via the following button', 'bzw-theme'), $EducatorFirstName);

        wp_send_json_success(array(
            'educator_name' => $EducatorFullName,
            'educator_link' => $educator_link,
            'educator_being_created_message' => __('The educator is being created...', 'bzw-theme'),
            'educator_created_success_message' => $educator_created_success_message,
            'educator_creation_error_message' => __('An error occurred while creating the educator. Please try again.', 'bzw-theme')
        ));

        wp_die();
    } else {
        //wp_send_json_error('Failed to create the educator.');
        error_log('Failed to create the educator: Required fields missing or invalid payload.');
        wp_send_json_error('Failed to create the educator.');
    }
}


/* 
* Delete educator
*/

/*
 * Change educator role to Suspended
 */
add_action('wp_ajax_delete_educator', 'suspend_educator');

function suspend_educator() {
    // Initialize variables for debugging
    $educator_id = isset($_POST['educator_id']) ? intval($_POST['educator_id']) : null;
    $educator_name = isset($_POST['educator_name']) ? sanitize_text_field($_POST['educator_name']) : null;
    
    // Check if payload is set correctly
    if (isset($_POST['payload']) && $_POST['payload'] == 'delete_educator_payload' && 
        !empty($educator_id) && !empty($educator_name)) {

        check_ajax_referer('delete_educator_nonce', 'security');

        // Change user role to Suspended
        $user = new WP_User($educator_id);
        $user->set_role('suspended'); // Ensure 'suspended' role is added in your system

        $success_message = sprintf(__('The educator %s has been suspended.', 'bzw-theme'), $educator_name);
        wp_send_json_success(array('message' => $success_message));
    } else {
        // Create a debug message to identify the source of the issue
        $error_message = __('Invalid request.', 'bzw-theme');
        if (empty($_POST['payload'])) {
            $error_message .= ' Payload is missing.';
        } elseif ($_POST['payload'] !== 'delete_educator_payload') {
            $error_message .= ' Invalid payload value.';
        }
        if (empty($educator_id)) {
            $error_message .= ' Educator ID is missing.';
        }
        if (empty($educator_name)) {
            $error_message .= ' Educator name is missing.';
        }

        wp_send_json_error(array('message' => $error_message));
    }

    wp_die();
}

// Redirect suspended users on login
add_action('wp_login', 'redirect_suspended_users', 10, 2);
function redirect_suspended_users($user_login, $user) {
    if (in_array('suspended', (array) $user->roles)) {
        wp_redirect(home_url('/suspended-account')); // Change to your suspended account page URL
        exit;
    }
}

// Create the 'suspended' role if it doesn't exist
function create_suspended_role() {
    if (!get_role('suspended')) {
        add_role('suspended', __('Suspended', 'bzw-theme'), array(
            'read' => true, // Allows a user to log in
        ));
    }
}
add_action('init', 'create_suspended_role');

/**
 * Create guest educator from checkout fields and assign to program classroom or school
 * 
 * @param school_id
 * @param classroom_id  
 * @param order_id  
*/
function create_guest_educator_and_assign_to_program1($school_id, $classroomId, $order_id){
        
    global $wpdb;
    // Get the order object
    $order = wc_get_order($order_id);

    if(!$school_id){
        return;
    }
    if(!$classroomId){
        return;
    }
    if(!$order_id){
        return;
    }

    // Extract billing fields from the order
    $EducatorFirstName = $order->get_billing_first_name();
    $EducatorLastName = $order->get_billing_last_name();
    $EducatorEmail = $order->get_billing_email();
    $EducatorPhone = $order->get_billing_phone();
    $EducatorFullName = $EducatorFirstName . ' ' . $EducatorLastName;
    // Check if a user with this email already exists
    if (email_exists($EducatorEmail)) {
        error_log("User with email $EducatorEmail already exists. Skipping account creation.");
        return;
    }

    error_log('$EducatorFirstName : ' . $EducatorFirstName);
    error_log('$EducatorEmail : ' . $EducatorEmail);

    // Generate the educator username
    $educator_username = strtolower(substr($EducatorFirstName, 0, 1) . '.' . $EducatorLastName);
    error_log('$EducatorUsername : ' . $educator_username);
    // Check if the username already exists
    if (username_exists($educator_username)) {
        $suffix = 1;
        while (username_exists($educator_username . $suffix)) {
            $suffix++;
        }
        $educator_username .= $suffix;
    }

    // Generate a random password
    $EducatorPassword = wp_generate_password(6);

    // Create the educator user
    $userdata = array(
        'user_login' => $educator_username,
        'user_pass' => $EducatorPassword,
        'user_email' => $EducatorEmail,
        'first_name' => $EducatorFirstName,
        'last_name' => $EducatorLastName,
        'role' => 'group_leader' // Set default role, add 'educator' role later
    );

    $educator_id = wp_insert_user($userdata);

    // Check for errors in user creation
    /* if (is_wp_error($educator_id)) {
        wp_send_json_error('Failed to create educator.');
        return;
    } */
    if (is_wp_error($educator_id)) {
        error_log('User creation failed: ' . $educator_id->get_error_message());
        /* wp_send_json_error('Failed to create educator. ' . $educator_id->get_error_message());
        return; */
    }

    // Assign 'educator' role to the user
    $user = new WP_User($educator_id);
    $user->add_role('educator');

    # Assign Classrooms to the educator only if there are

    $result = groups_join_group($classroomId, $educator_id);

    // Check if the user was added successfully
    if ($result) {
        // Promote the user to group admin
        groups_promote_member($educator_id, $classroomId, 'admin');

        // Get associated LearnDash group ID and update user meta
        $ld_group_id = bp_ld_sync('buddypress')->helpers->getLearndashGroupId($classroomId);
        update_user_meta($educator_id, 'learndash_group_leaders_' . $ld_group_id, $ld_group_id);
    } else {
       
        error_log("Failed to add educator ID {$educator_id} to group ID {$ClassroomId}");
    }


    // Enroll the user in the school group as moderator
    $enroll_school = groups_join_group($school_id, $educator_id);
    if ($enroll_school) {
        groups_promote_member($educator_id, $school_id, 'mod');
    }

    // Update user meta
    update_user_meta($educator_id, 'school', $school_id);

    bp_set_member_type($educator_id, 'educator');	

    // Store credentials in students_credentials table
    $std_cred_tbl = $wpdb->prefix . "students_credentials";

    $user_exists = $wpdb->get_row("SELECT * FROM $std_cred_tbl WHERE username = '$educator_username'");

    if($user_exists) {
        // Update the user details if the user already exists
        $wpdb->update(
            $std_cred_tbl,
            array(
                'username' => $educator_username,
                'stdcred' => $EducatorPassword,
                'first_name' => $EducatorFirstName,
                'last_name' => $EducatorLastName,
            ),
            array('username' => $educator_username)
        );
    } else {
        // Insert the user if not exists (created)
        $wpdb->insert($std_cred_tbl, array(
            'username' => $educator_username,
            'stdcred' => $EducatorPassword,
            'first_name' => $EducatorFirstName,
            'last_name' => $EducatorLastName,
        ));
    }

    // Send email to the educator
    $subject = __('Welcome to Bizworld Portal', 'bzw-theme');
    ob_start();
    include MTE_TEMPLATE_DIR . 'educator-email.php'; 
    $message = ob_get_clean();

    // Set email headers
    $headers = array('Content-Type: text/html; charset=UTF-8');

    // Send the email
    wp_mail($EducatorEmail, $subject, $message, $headers);

}

function create_guest_educator_and_assign_to_program($school_id, $classroomId, $order_id) {
    global $wpdb;

    // Get the order object
    $order = wc_get_order($order_id);

    if (!$school_id || !$classroomId || !$order_id) {
        return;
    }

    // Extract billing fields from the order
    $EducatorFirstName = $order->get_billing_first_name();
    $EducatorLastName = $order->get_billing_last_name();
    $EducatorEmail = $order->get_billing_email();
    $EducatorPhone = $order->get_billing_phone();
    $EducatorFullName = $EducatorFirstName . ' ' . $EducatorLastName;
    $teaching_location = get_post_meta($order_id, 'teaching_location', true);
    $organization_details = get_post_meta($order_id, 'organization_details', true);

    // Check if a user with this email already exists
    $user_id = email_exists($EducatorEmail);

    if ($user_id) {
        // User exists, update roles and assign to groups
        $user = new WP_User($user_id);

        // Add roles if not already assigned
        if (!$user->has_role('group_leader')) {
            $user->add_role('group_leader');
        }

        if (!$user->has_role('educator')) {
            $user->add_role('educator');
        }

        // Assign to the classroom
        if (!groups_is_user_member($user_id, $classroomId)) {
            groups_join_group($classroomId, $user_id);
            groups_promote_member($user_id, $classroomId, 'admin');

            // Update LearnDash group meta
            $ld_group_id = bp_ld_sync('buddypress')->helpers->getLearndashGroupId($classroomId);
            update_user_meta($user_id, 'learndash_group_leaders_' . $ld_group_id, $ld_group_id);
        }

        // Assign to the school
        if (!groups_is_user_member($user_id, $school_id)) {
            groups_join_group($school_id, $user_id);
            groups_promote_member($user_id, $school_id, 'mod');
        }
    } else {
        // User does not exist, create new user
        $educator_username = strtolower(substr($EducatorFirstName, 0, 1) . '.' . $EducatorLastName);

        // Ensure username uniqueness
        if (username_exists($educator_username)) {
            $suffix = 1;
            while (username_exists($educator_username . $suffix)) {
                $suffix++;
            }
            $educator_username .= $suffix;
        }

        $EducatorPassword = wp_generate_password(6);

        $userdata = array(
            'user_login' => $educator_username,
            'user_pass' => $EducatorPassword,
            'user_email' => $EducatorEmail,
            'first_name' => $EducatorFirstName,
            'last_name' => $EducatorLastName,
            'role' => 'group_leader',
        );

        $user_id = wp_insert_user($userdata);

        if (is_wp_error($user_id)) {
            error_log('User creation failed: ' . $user_id->get_error_message());
            return;
        }

        // Add educator role
        $user = new WP_User($user_id);
        $user->add_role('educator');

        // Assign to the classroom
        groups_join_group($classroomId, $user_id);
        groups_promote_member($user_id, $classroomId, 'admin');

        // Update LearnDash group meta
        $ld_group_id = bp_ld_sync('buddypress')->helpers->getLearndashGroupId($classroomId);
        update_user_meta($user_id, 'learndash_group_leaders_' . $ld_group_id, $ld_group_id);

        // Assign to the school
        groups_join_group($school_id, $user_id);
        groups_promote_member($user_id, $school_id, 'mod');

        // Store credentials in students_credentials table
        $std_cred_tbl = $wpdb->prefix . "students_credentials";
        $wpdb->insert($std_cred_tbl, array(
            'username' => $educator_username,
            'stdcred' => $EducatorPassword,
            'first_name' => $EducatorFirstName,
            'last_name' => $EducatorLastName,
        ));

        // Send email to the educator
        $subject = __('Welcome to Bizworld Portal', 'bzw-theme');
        ob_start();
        include MTE_TEMPLATE_DIR . 'educator-email.php';
        $message = ob_get_clean();

        $headers = array('Content-Type: text/html; charset=UTF-8');
        wp_mail($EducatorEmail, $subject, $message, $headers);
    }

    // Update user meta
    update_user_meta($user_id, 'school', $school_id);
    bp_set_member_type($user_id, 'educator');
    update_user_meta($user_id, 'teaching_location', $teaching_location);
    update_user_meta($user_id, 'organization_details', $organization_details);
}

//Disable checkout creation