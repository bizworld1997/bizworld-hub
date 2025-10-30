<?php 

/* 
* Manage educator Classrooms
*/

add_action('wp_ajax_manage_educator_classrooms', 'manage_educator_classrooms');

function manage_educator_classrooms() {
    if (isset($_POST['payload']) && $_POST['payload'] == 'manage_educator_classrooms_payload' && 
        !empty($_POST['educator_id']) && !empty($_POST['educator_name']) && 
       ( isset($_POST['AddedClassrooms']) || isset($_POST['RemovedClassrooms'])) ) {

        check_ajax_referer('manage_educator_classrooms_nonce', 'security');

        global $wpdb;
        $educator_id = intval($_POST['educator_id']);
        $educator_name = sanitize_text_field(($_POST['educator_name']));
        $AddedClassrooms = $_POST['AddedClassrooms'];
        $RemovedClassrooms = $_POST['RemovedClassrooms'];

        // Assign classrooms to the educator
        if (!empty($AddedClassrooms)) {
            foreach ($AddedClassrooms as $ClassroomId) {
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
                    wp_send_json_error([
                        'error' => 'Failed to add educator to group',
                        'educator_id' => $educator_id,
                        'group_id' => $ClassroomId,
                        'result' => $result
                    ]);
                }
            }
        }

        // Remove classrooms from the educator
        if (!empty($RemovedClassrooms)) {
            foreach ($RemovedClassrooms as $ClassroomId) {
                // Remove the user from the classroom
                $result = groups_leave_group($ClassroomId, $educator_id);

                // Check if the user was removed successfully
                if ($result) {
                    // Get associated LearnDash group ID and delete user meta
                    $ld_group_id = bp_ld_sync('buddypress')->helpers->getLearndashGroupId($ClassroomId);
                    delete_user_meta($educator_id, 'learndash_group_leaders_' . $ld_group_id);
                } else {
                    wp_send_json_error([
                        'error' => 'Failed to remove educator from group',
                        'educator_id' => $educator_id,
                        'group_id' => $ClassroomId,
                        'result' => $result
                    ]);
                }
            }
        }

        $educator_classrooms_updated_success_message = sprintf(__('The classrooms for educator "%s" have been updated successfully.', 'bzw-theme'), $educator_name);

        echo json_encode(array(
            'educator_classrooms_updated_success_message' => $educator_classrooms_updated_success_message,
        ));

        wp_die();
    } else {
        wp_send_json_error([
            'error' => 'Failed to update classrooms: Required fields missing or invalid payload.',
            'payload' => isset($_POST['payload']) ? $_POST['payload'] : null,
            'educator_id' => isset($_POST['educator_id']) ? $_POST['educator_id'] : null,
            'educator_name' => isset($_POST['educator_name']) ? $_POST['educator_name'] : null,
            'AddedClassrooms' => isset($_POST['AddedClassrooms']) ? $_POST['AddedClassrooms'] : null,
            'RemovedClassrooms' => isset($_POST['RemovedClassrooms']) ? $_POST['RemovedClassrooms'] : null
        ]);
    }
}
