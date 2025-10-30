<?php
/**
 * Bizworld Library Helper Functions
 * 
 * @package BizWorld
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Check if user can view a library item
 * 
 * @param int $post_id Library item post ID
 * @param int $user_id User ID (default: current user)
 * @return bool True if user can view, false otherwise
 */
function bizworld_library_user_can_view($post_id, $user_id = 0) {
    if (!$user_id) {
        $user_id = get_current_user_id();
    }
    
    // Admins can view everything
    if (user_can($user_id, 'manage_options')) {
        return true;
    }
    
    // Get required programs
    $required_programs = get_post_meta($post_id, '_bizworld_library_programs', true);
    
    // If no programs specified, show to all
    if (empty($required_programs) || !is_array($required_programs)) {
        return true;
    }
    
    // Check if user is member of any required program
    if (function_exists('groups_get_user_groups')) {
        $user_groups_data = groups_get_user_groups($user_id);
        if (isset($user_groups_data['groups']) && is_array($user_groups_data['groups'])) {
            $user_groups = $user_groups_data['groups'];
            
            foreach ($required_programs as $program_id) {
                if (in_array($program_id, $user_groups)) {
                    return true;
                }
            }
        }
    }
    
    return false;
}

/**
 * Get all library items for current user
 * 
 * @param array $args Additional query args
 * @return array Array of library items with access status
 */
function bizworld_library_get_items($args = array()) {
    $user_id = get_current_user_id();
    
    $default_args = array(
        'post_type'      => 'bizworld_library',
        'posts_per_page' => -1,
        'orderby'        => 'date',
        'order'          => 'DESC',
        'post_status'    => 'publish',
    );
    
    $query_args = wp_parse_args($args, $default_args);
    
    $query = new WP_Query($query_args);
    $items = array();
    
    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            $post_id = get_the_ID();
            
            $can_view = bizworld_library_user_can_view($post_id, $user_id);
            
            // Get taxonomies
            $topics = wp_get_post_terms($post_id, 'library_topic', array('fields' => 'slugs'));
            $content_types = wp_get_post_terms($post_id, 'content_type', array('fields' => 'slugs'));
            
            $items[] = array(
                'id'            => $post_id,
                'title'         => get_the_title(),
                'excerpt'       => get_the_excerpt(),
                'permalink'     => get_permalink(),
                'thumbnail'     => get_the_post_thumbnail_url($post_id, 'medium'),
                'can_view'      => $can_view,
                'topics'        => is_array($topics) ? $topics : array(),
                'content_types' => is_array($content_types) ? $content_types : array(),
            );
        }
        wp_reset_postdata();
    }
    
    return $items;
}

/**
 * Get all program groups
 * 
 * @return array Array of program groups
 */
function bizworld_library_get_programs() {
    global $wpdb;
    
    $programs = $wpdb->get_results(
        "SELECT g.id, g.name 
         FROM {$wpdb->prefix}bp_groups g
         INNER JOIN {$wpdb->prefix}bp_groups_groupmeta gm ON g.id = gm.group_id
         WHERE gm.meta_key = 'collection_type' AND gm.meta_value = 'program'
         ORDER BY g.name ASC"
    );
    
    return $programs ? $programs : array();
}

/**
 * Get user's program groups
 * 
 * @param int $user_id User ID (default: current user)
 * @return array Array of program group IDs
 */
function bizworld_library_get_user_programs($user_id = 0) {
    if (!$user_id) {
        $user_id = get_current_user_id();
    }
    
    $user_programs = array();
    
    if (function_exists('groups_get_user_groups')) {
        $user_groups_data = groups_get_user_groups($user_id);
        if (isset($user_groups_data['groups']) && is_array($user_groups_data['groups'])) {
            $all_programs = bizworld_library_get_programs();
            $program_ids = wp_list_pluck($all_programs, 'id');
            
            foreach ($user_groups_data['groups'] as $group_id) {
                if (in_array($group_id, $program_ids)) {
                    $user_programs[] = $group_id;
                }
            }
        }
    }
    
    return $user_programs;
}
