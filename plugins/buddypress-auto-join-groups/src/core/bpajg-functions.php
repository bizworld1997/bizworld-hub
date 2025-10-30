<?php
/**
 * Core functions file
 *
 * @package    BuddyPress_Auto_Join_Groups
 * @copyright  Copyright (c) 2018, Brajesh Singh
 * @license    https://www.gnu.org/licenses/gpl.html GNU Public License
 * @author     Brajesh Singh, Ravi Sharma(raviousprime)
 * @since      1.0.0
 */

use BuddyPress_Auto_Join_Groups\Core\Group_List_Matcher;

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Get list post type
 *
 * @return string
 */
function bpajg_get_post_type() {
	return 'bpajg';
}

/**
 * Get option
 *
 * @param string $option_key Option key.
 * @param mixed  $default Default value,
 *
 * @return mixed
 */
function bpajg_get_option( $option_key, $default = null ) {
	$settings = (array) get_option( 'bp_auto_join_groups', array() );

	if ( isset( $settings[ $option_key ] ) ) {
		return $settings[ $option_key ];
	}

	return $default;
}

/**
 * Get list attached groups
 *
 * @param int $list_id Group predefined list id.
 *
 * @return array
 */
function bpajg_get_list_groups( $list_id ) {
	return array_filter( (array) get_post_meta( $list_id, '_bpajg_list_groups', true ) );
}

/**
 * Update list attached groups
 *
 * @param int   $list_id Group list id.
 * @param array $groups Members.
 *
 * @return int|bool
 */
function bpajg_update_list_groups( $list_id, $groups = array() ) {
	return update_post_meta( $list_id, '_bpajg_list_groups', $groups );
}

/**
 * Get attached list conditions
 *
 * @param int $list_id List id.
 *
 * @return array
 */
function bpajg_get_list_conditions( $list_id ) {
	return array_filter( (array) get_post_meta( $list_id, '_bpajg_list_conditions', true ) );
}

/**
 * Update attached conditions
 *
 * @param int   $list_id List id.
 * @param array $conditions Members.
 *
 * @return bool|int
 */
function bpajg_update_list_conditions( $list_id, $conditions = array() ) {
	return update_post_meta( $list_id, '_bpajg_list_conditions', $conditions );
}

/**
 * Get matched list
 *
 * @return WP_Post[]
 */
function bpajg_get_active_lists() {
	$args = array(
		'post_type'   => bpajg_get_post_type(),
		'post_status' => 'publish',
		'numberposts' => - 1,
	);

	return get_posts( $args );
}

/**
 * Get xprofile fields
 *
 * @return array
 */
function bpajg_get_xprofile_fields() {
	static $fields = array();

	if ( ! empty( $fields ) ) {
		return $fields;
	}

	$groups = bp_xprofile_get_groups(
		array(
			'hide_empty_groups' => true,
			'fetch_fields'      => true,
		)
	);

	if ( empty( $groups ) ) {
		return array();
	}

	$fields = array();
	foreach ( $groups as $group ) {
		foreach ( $group->fields as $field ) {
			$fields[ $field->id ] = $field->name;
		}
	}

	return $fields;
}

/**
 * Get raw field data.
 *
 * @param string $field field id or name.
 * @param int    $user_id user id.
 *
 * @return string|array
 */
function bpajg_get_raw_profile_data( $field, $user_id ) {

	if ( is_numeric( $field ) ) {
		$field_id = $field;
	} else {
		$field_id = xprofile_get_field_id_from_name( $field );
	}

	if ( ! $field_id ) {
		return false;
	}

	return maybe_unserialize( BP_XProfile_ProfileData::get_value_byid( $field_id, $user_id ) );
}

/**
 * Get user matching lists
 *
 * @param int $user_id User id.
 *
 * @return array
 */
function bpajg_get_matching_list_ids( $user_id ) {
	$matcher = new Group_List_Matcher();

	return $matcher->get_matching_list_ids( $user_id );
}

/**
 * Check if user matches list conditioned or not.
 *
 * @param int $user_id User id.
 * @param int $list_id List id.
 *
 * @return bool
 */
function bpajg_user_list_matches_conditions( $user_id, $list_id ) {
	$matcher = new Group_List_Matcher();

	return $matcher->is_match( $user_id, $list_id  );
}

/**
 * Get remaining users
 *
 * @param int $last_processed_user_id last processed user id.
 *
 * @return array
 */
function bpajg_get_remaining_user_ids( $last_processed_user_id ) {
	global $wpdb;

	$query = $wpdb->prepare( "SELECT ID FROM {$wpdb->users} WHERE ID > %d ORDER BY ID ASC LIMIT %d", absint( $last_processed_user_id ), 10 );

	return $wpdb->get_col( $query );
}

/**
 * Prints group url
 *
 * @param BP_Groups_Group|int $group Group id or object.
 */
function bpajg_group_url( $group ) {

	if ( ! bp_is_active( 'groups' ) ) {
		return;
	}

	if ( function_exists( 'bp_group_url' ) ) {
		bp_group_url( $group );

		return;
	}

	bp_group_permalink( $group );
}

/**
 * Retrieves group url
 *
 * @param BP_Groups_Group|int $group Group object or id.
 *
 * @return string
 */
function bpajg_get_group_url( $group ) {

	if ( ! bp_is_active( 'groups' ) ) {
		return '';
	}

	if ( function_exists( 'bp_get_group_url' ) ) {
		return bp_get_group_url( $group );
	}

	return bp_get_group_permalink( $group );
}