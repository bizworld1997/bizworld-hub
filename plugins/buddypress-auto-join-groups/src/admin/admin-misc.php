<?php
/**
 * Admin misc file
 *
 * @package    BuddyPress_Auto_Join_Groups
 * @subpackage Admin
 * @copyright  Copyright (c) 2024, BuddyDev.Com
 * @license    https://www.gnu.org/licenses/gpl.html GNU Public License
 * @author     Ravi Sharma, Brajesh Singh
 * @since      1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Adds settings link on plugin row on plugins screen
 *
 * @param array $actions links to be shown in the plugin list context.
 *
 * @return array
 */
function bpajg_plugin_action_links( $actions ) {

	$actions['bpajg-settings'] = sprintf( '<a href="%1$s" title="%2$s">%2$s</a>', admin_url( 'options-general.php?page=auto-join-groups-settings' ), _x( 'Settings', 'plugin row link label', 'buddypress-auto-join-groups' ) );

	$actions['bpajg-auto-join-list'] = sprintf( '<a href="%1$s" title="%2$s">%2$s</a>', admin_url( 'edit.php?post_type=bpajg' ), _x( 'Auto Join Lists', 'plugin row link label', 'buddypress-auto-join-groups' ) );

	$actions['bpajg-docs'] = sprintf( '<a href="%1$s" title="%2$s" target="_blank">%2$s</a>', 'https://buddydev.com/docs/buddypress-auto-join-groups/', _x( 'Documentation', 'plugin row link label', 'buddypress-auto-join-groups' ) );

	return $actions;
}

add_filter( 'plugin_action_links_' . bp_auto_join_groups()->basename, 'bpajg_plugin_action_links' );