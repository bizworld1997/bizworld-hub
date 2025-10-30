<?php
/**
 * Ajax handler class
 *
 * @package    BuddyPress_Auto_Join_Groups
 * @subpackage Core
 * @copyright  Copyright (c) 2020, Brajesh Singh
 * @license    https://www.gnu.org/licenses/gpl.html GNU Public License
 * @author     Brajesh Singh, Ravi Sharma
 * @since      1.0.0
 */

namespace BuddyPress_Auto_Join_Groups\Handlers;

use BuddyPress_Auto_Join_Groups\Core\Groups_Auto_Joiner;

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Class Ajax_Handler
 */
class Ajax_Handler {

	/**
	 * Class self boot
	 */
	public static function boot() {
		$self = new self();
		$self->setup();
	}

	/**
	 * Setup
	 */
	private function setup() {
		add_action( 'wp_ajax_bpajg_get_groups', array( $this, 'get_groups' ) );
		add_action( 'wp_ajax_bpajg_sync_users', array( $this, 'sync_users' ) );
	}

	/**
	 * Get groups
	 */
	public function get_groups() {
		check_ajax_referer( 'bpajg-get-groups' );

		$search_query = isset( $_POST['q'] ) ? sanitize_text_field( wp_unslash( $_POST['q'] ) ) : '';

		if ( empty( $search_query ) ) {
			wp_send_json_error( __( 'Query parameter is empty.', 'buddypress-auto-join-groups' ) );
		}

		$groups = groups_get_groups( "show_hidden=true&search_terms={$search_query}" );

		if ( empty( $groups['total'] ) ) {
			wp_send_json_error( __( 'No group found', 'buddypress-auto-join-groups' ) );
		}

		$list = array();

		foreach ( $groups['groups'] as $group ) {
			$list[] = array(
				'label' => bp_get_group_name( $group ),
				'icon'  => bp_core_fetch_avatar( array( 'item_id' => $group->id, 'object' => 'group', ) ),
				'url'   => bpajg_get_group_url( $group ),
				'id'    => $group->id,
			);
		}

		wp_send_json_success( $list );
	}

	/**
	 * Get groups
	 */
	public function sync_users() {
		check_ajax_referer( 'bpajg-sync-users' );

		if ( ! is_super_admin() ) {
			wp_send_json_error( __( 'Invalid action.', 'buddypress-auto-join-groups' ) );
		}

		$list_id = absint( $_POST['list_id'] );

		if ( ! $list_id ) { // should we further validate list for type etc?
			wp_send_json_error( __( 'Invalid list.', 'buddypress-auto-join-groups' ) );
		}

		global $wpdb;
		$total_users = $wpdb->get_var( "SELECT COUNT(ID) FROM {$wpdb->users}" );

		$skipped           = absint( get_post_meta( $list_id, '_bpajg_skipped', true ) );
		$processed         = absint( get_post_meta( $list_id, '_bpajg_processed', true ) );
		$last_processed_id = absint( get_post_meta( $list_id, '_bpajg_last_processed_user', true ) );

		$next_remaining_users = bpajg_get_remaining_user_ids( $last_processed_id );

		// if no more left.
		if ( empty( $next_remaining_users ) ) {
			$this->clear_state( $list_id );

			wp_send_json_success(
				array(
					'total'     => $total_users,
					'remaining' => 0,
					'skipped'   => $skipped,
					'processed' => $processed,
				)
			);
		}

		$auto_joiner = Groups_Auto_Joiner::boot();

		foreach ( $next_remaining_users as $user_id ) {
			$is_matched        = bpajg_user_list_matches_conditions( $user_id, $list_id );
			$last_processed_id = $user_id;

			if ( ! $is_matched ) {
				$skipped ++;
				continue;
			}

			$auto_joiner->add_user_to_list_groups( $user_id, $list_id );

			$processed++;
		}

		// save current state.
		update_post_meta( $list_id,'_bpajg_last_processed_user', $last_processed_id );
		update_post_meta( $list_id,'_bpajg_skipped', $skipped );
		update_post_meta($list_id, '_bpajg_processed', $processed );

		$remaining = $total_users - $skipped - $processed;

		if ( empty( $remaining ) ) {
			$this->clear_state( $list_id );
		}

		wp_send_json_success(
			array(
				'total'     => $total_users,
				'remaining' => $remaining,
				'skipped'   => $skipped,
				'processed' => $processed,
			)
		);
	}

	private function clear_state($list_id ) {
		delete_post_meta( $list_id, '_bpajg_skipped' );
		delete_post_meta( $list_id, '_bpajg_processed' );
		delete_post_meta( $list_id, '_bpajg_last_processed_user' );
	}
}
