<?php
/**
 * Admin Settings Pages Helper.
 *
 * @package    BuddyPress_Auto_Join_Groups
 * @subpackage Admin
 * @copyright  Copyright (c) 2018, BuddyDev.Com
 * @license    https://www.gnu.org/licenses/gpl.html GNU Public License
 * @author     Ravi Sharma, Brajesh Singh
 * @since      1.0.0
 */

namespace BuddyPress_Auto_Join_Groups\Admin;

use \Press_Themes\PT_Settings\Page;

// Do not allow direct access over web.
defined( 'ABSPATH' ) || exit;

/**
 * Class Admin_Settings
 */
class Admin_Settings {

	/**
	 * Admin Menu slug
	 *
	 * @var string
	 */
	private $menu_slug;

	/**
	 * Used to keep a reference of the Page, It will be used in rendering the view.
	 *
	 * @var \Press_Themes\PT_Settings\Page
	 */
	private $page;

	/**
	 * Boot settings
	 */
	public static function boot() {
		$self = new self();
		$self->setup();
	}

	/**
	 * Setup settings
	 */
	public function setup() {
		$this->menu_slug = 'auto-join-groups-settings';

		add_action( 'admin_init', array( $this, 'init' ) );
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
	}

	/**
	 * Show/render the setting page
	 */
	public function render() {
		$this->page->render();
	}

	/**
	 * Is it the setting page?
	 *
	 * @return bool
	 */
	private function needs_loading() {
		global $pagenow;

		// We need to load on options.php otherwise settings won't be reistered.
		if ( 'options.php' === $pagenow ) {
			return true;
		}

		if ( isset( $_GET['page'] ) && $_GET['page'] === $this->menu_slug ) {
			return true;
		}

		return false;
	}

	/**
	 * Initialize the admin settings panel and fields
	 */
	public function init() {

		if ( ! $this->needs_loading() ) {
			return;
		}

		$page = new Page( 'bp_auto_join_groups', __( 'BP Auto Join Groups Settings', 'buddypress-auto-join-groups' ) );

		// General settings tab.
		$general = $page->add_panel( 'general', _x( 'General', 'Admin settings panel title', 'buddypress-auto-join-groups' ) );

		$section_general = $general->add_section( 'settings', _x( 'General Settings', 'Admin settings section title', 'buddypress-auto-join-groups' ) );

		$fields = array(
			array(
				'name'    => 'apply_lists_cases',
				'label'   => _x( 'When to apply group lists', 'Admin settings', 'buddypress-auto-join-groups' ),
				'desc'    => __( 'Only in selected cases group lists will apply.', 'buddypress-auto-join-groups' ),
				'type'    => 'multicheck',
				'options' => array(
					'activation'         => __( 'User account activation', 'buddypress-auto-join-groups' ),
					'registration'       => __( 'User Registration ( Supported in BuddyBoss & BuddyPress < 14.0 )', 'buddypress-auto-join-groups' ),
					'profile_update'     => __( 'On profile update', 'buddypress-auto-join-groups' ),
					'member_type_change' => __( 'On member type change', 'buddypress-auto-join-groups' ),
				),
				'default' => array(
					'activation'         => 'activation',
					'profile_update'     => 'profile_update',
					'member_type_change' => 'member_type_change',
				),
			),
		);

		$section_general->add_fields( $fields );

		do_action( 'bp_auto_join_groups_admin_settings', $page );

		$this->page = $page;

		// allow enabling options.
		$page->init();
	}

	/**
	 * Add Menu
	 */
	public function add_menu() {
		add_options_page(
			_x( 'BP Auto Join Groups', 'Admin settings page title', 'buddypress-auto-join-groups' ),
			_x( 'BP Auto Join Groups', 'Admin settings menu label', 'buddypress-auto-join-groups' ),
			'manage_options',
			$this->menu_slug,
			array( $this, 'render' )
		);
	}
}
