<?php
function bzw_get_latest_group_ajax() {
    $user_id = get_current_user_id();
    $redirect_url = wc_get_page_permalink("shop"); // fallback
    $debug_info = [];

    if ($user_id && function_exists("groups_get_user_groups") && function_exists("bp_is_active")) {
        $user_groups = groups_get_user_groups($user_id);

        if (!empty($user_groups['groups'])) {
            $groups_data = [];

            foreach ($user_groups['groups'] as $group_id) {
                $group = groups_get_group($group_id);

                if (!empty($group)) {
                    global $wpdb;
                    $bp = buddypress();
                    $membership_date = $wpdb->get_var($wpdb->prepare(
                        "SELECT date_modified FROM {$bp->groups->table_name_members} 
                         WHERE user_id = %d AND group_id = %d AND is_confirmed = 1",
                        $user_id, $group_id
                    ));

                    // Skip if group type is community
                    $group_type = bp_get_group_type($group_id);
                    if ($group_type === 'community') {
                        $debug_info[] = "Skipping community group: {$group->name} (ID: {$group_id})";
                        continue;
                    }

                    if ($membership_date) {
                        $group->membership_date = $membership_date;
                        $groups_data[] = $group;
                        $debug_info[] = "Group {$group->name} (ID: {$group_id}) joined: {$membership_date}";
                    }
                }
            }

            if (!empty($groups_data)) {
                usort($groups_data, function($a, $b) {
                    return strtotime($b->membership_date) <=> strtotime($a->membership_date);
                });

                $latest_group = $groups_data[0];
                $group_permalink = bp_get_group_permalink($latest_group);

                if ($group_permalink && $group_permalink !== home_url('/')) {
                    $redirect_url = $group_permalink;
                    $debug_info[] = "Redirecting to: " . $redirect_url;
                    $debug_info[] = "Latest group: " . $latest_group->name;
                }
            }
        }
    }

    wp_send_json_success([
        'redirect_url' => $redirect_url,
        'debug_info'   => $debug_info
    ]);
}
add_action('wp_ajax_get_latest_group', 'bzw_get_latest_group_ajax');
