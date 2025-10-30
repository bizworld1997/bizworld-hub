<?php
/**
 * Class to auto join groups
 *
 * @package    BuddyPress_Auto_Join_Groups
 * @subpackage Core
 * @copyright  Copyright (c) 2020, Brajesh Singh
 * @license    https://www.gnu.org/licenses/gpl.html GNU Public License
 * @author     Brajesh Singh, Ravi Sharma(raviousprime)
 * @since      1.0.0
 */

namespace BuddyPress_Auto_Join_Groups\Core;

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Class Groups_Auto_Joiner
 */
class Groups_Auto_Joiner {

	/**
	 * Singleton instance.
	 *
	 * @var Groups_Auto_Joiner
	 */
	private static $instance = null;

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->setup();
	}

	/**
	 * Boot class
	 *
	 * @return Groups_Auto_Joiner
	 */
	public static function boot() {

		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}

		return self::$instance;

	}

	/**
	 * Setup actions
	 */
	private function setup() {
		add_action( 'bp_core_activated_user', array( $this, 'on_activate' ), 5 );
		add_action( 'user_register', array( $this, 'on_registration' ) );
		add_action( 'xprofile_updated_profile', array( $this, 'on_profile_update' ), 10, 3 );
		add_action( 'bp_set_member_type', array( $this, 'on_member_type_change' ) );
		// On Fluent Forms registration complete(FF uses priority 10 to add xprofile data, we hook lower than that).
		add_action( 'fluentform_user_registration_completed', array( $this, 'on_fluent_form_registration' ), 15 );
	}

	/**
	 * On user activate
	 *
	 * @param int $user_id user id.
	 */
	public function on_activate( $user_id ) {

		if ( ! in_array( 'activation', (array) bpajg_get_option( 'apply_lists_cases', array() ), true ) ) {
			return;
		}

		$this->add_user_to_matching_groups( $user_id );
	}

	/**
	 * On user registration
	 *
	 * @param int $user_id user id.
	 */
	public function on_registration( $user_id ) {

		if ( ! in_array( 'registration', (array) bpajg_get_option( 'apply_lists_cases', array() ), true ) ) {
			return;
		}

		$this->add_user_to_matching_groups( $user_id );
	}

	/**
	 * On profile update
	 *
	 * @param int   $user_id User id.
	 * @param array $posted_field_ids Array of field IDs that were edited.
	 * @param bool  $errors True if an error has occurred while saving otherwise false.
	 */
	public function on_profile_update( $user_id, $posted_field_ids, $errors ) {

		if ( $errors ) {
			return;
		}

		if ( ! in_array( 'profile_update', (array) bpajg_get_option( 'apply_lists_cases', array() ), true ) ) {
			return;
		}

		$this->add_user_to_matching_groups( $user_id );
	}

	/**
	 * On member type change
	 *
	 * @param int $user_id user id.
	 *
	 * @todo check when member type as a xprofile field change what happened.
	 */
	public function on_member_type_change( $user_id ) {

		if ( ! in_array( 'member_type_change', (array) bpajg_get_option( 'apply_lists_cases', array() ), true ) ) {
			return;
		}

		$this->add_user_to_matching_groups( $user_id );
	}

	/**
	 * Adds users to groups on fluent form user registration completion.
	 *
	 * @param int $user_id user id.
	 */
	public function on_fluent_form_registration( $user_id ) {

		if ( ! in_array( 'activation', (array) bpajg_get_option( 'apply_lists_cases', array() ), true ) ) {
			return;
		}

		$this->add_user_to_matching_groups( $user_id );
	}

	/**
	 * Adds user to the matching groups.
	 *
	 * @param int $user_id user id.
	 */
	public function add_user_to_matching_groups( $user_id ) {
		$list_ids = bpajg_get_matching_list_ids( $user_id );

		if ( ! $list_ids ) {
			return;
		}

		foreach ( $list_ids as $list_id ) {
			$this->add_user_to_list_groups( $user_id, $list_id );
		}
	}

	/**
	 * Syncs user groups to the currently matched groups. Remove from any extra groups.
	 *
	 * @param int $user_id user id.
	 */
	public function sync_user_groups( $user_id ) {

		$user_group              = groups_get_user_groups( $user_id );
		$existing_user_group_ids = $user_group['groups'];

		// user does not have any group, no need to remove anything.
		if ( empty( $existing_user_group_ids ) ) {
			// add user to newly matched groups.
			$this->add_user_to_matching_groups( $user_id );

			return;
		}

		// matched lists.
		$list_ids = bpajg_get_matching_list_ids( $user_id );

		// should we remove all user groups if no list matches?
		if ( ! $list_ids ) {
			return;
		}

		$allowed_group_ids = array();
		foreach ( $list_ids as $list_id ) {
			$group_ids = bpajg_get_list_groups( $list_id );

			if ( ! $group_ids ) {
				continue;
			}

			$allowed_group_ids = array_merge( $allowed_group_ids, $group_ids );
		}

		$allowed_group_ids = array_unique( array_filter( $allowed_group_ids ) );

		$removable_group_ids = array_diff( $existing_user_group_ids, $allowed_group_ids );

		foreach ( $removable_group_ids as $removable_group_id ) {
			groups_leave_group( $removable_group_id, $user_id );
		}
		$this->add_user_to_matching_groups( $user_id );
	}

	/**
	 * Add list groups to user's group list
	 *
	 * @param int $user_id User id.
	 * @param int $list_id List id.
	 */
	public function add_user_to_list_groups( $user_id, $list_id ) {

		if ( empty( $user_id ) || empty( $list_id ) ) {
			return;
		}

		$group_ids = bpajg_get_list_groups( $list_id );

		if ( ! $group_ids ) {
			return;
		}

		$deleted_groups = array();
		foreach ( $group_ids as $group_id ) {
			$group = groups_get_group( $group_id );

			if ( empty( $group->id ) ) {
				$deleted_groups[] = $group_id;
				continue;
			}

			if ( groups_is_user_member( $user_id, $group->id ) ) {
				continue;
			}

			groups_join_group( $group->id, absint( $user_id ) );
		}

		// these groups were deleted from site. Remove it form the list.
		if ( ! empty( $deleted_groups ) ) {
			$updated_ids = array_diff( $group_ids, $deleted_groups );
			bpajg_update_list_groups( $list_id, $updated_ids );
		}
	}
}
