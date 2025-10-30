<?php
/**
 * Bootstrapper. Initializes the plugin.
 *
 * @package    BuddyPress_Auto_Join_Groups
 * @subpackage Bootstrap
 * @copyright  Copyright (c) 2018, Brajesh Singh
 * @license    https://www.gnu.org/licenses/gpl.html GNU Public License
 * @author     Brajesh Singh
 * @since      1.0.0
 */

namespace BuddyPress_Auto_Join_Groups\Bootstrap;

use BuddyPress_Auto_Join_Groups\Admin\Admin_Settings;
use BuddyPress_Auto_Join_Groups\Handlers\Ajax_Handler;
use BuddyPress_Auto_Join_Groups\Core\Post_Type_Helper;
use BuddyPress_Auto_Join_Groups\Core\Groups_Auto_Joiner;

// No direct access.
defined( 'ABSPATH' ) || exit;

/**
 * Bootstrapper.
 */
class Bootstrapper {

	/**
	 * Setup the bootstrapper.
	 */
	public static function boot() {
		$self = new self();
		$self->setup();
	}

	/**
	 * Bind hooks
	 */
	private function setup() {
		add_action( 'bp_loaded', array( $this, 'load' ) );
		add_action( 'plugins_loaded', array( $this, 'load_admin' ), 9996 ); // pt settings 1.0.4.
		add_action( 'bp_init', array( $this, 'load_translations' ) );
		add_action( 'admin_notices', array( $this, 'render_notice' ) );
	}

	/**
	 * Load core functions/template tags.
	 * These are non auto loadable constructs.
	 */
	public function load() {
		// Do not load if groups or xprofile not enabled.
		if ( ! bp_is_active( 'groups' ) || ! bp_is_active( 'xprofile' ) ) {
			return;
		}

		require_once bp_auto_join_groups()->path . 'src/core/bpajg-functions.php';

		//Actions_Handler::boot();
		Ajax_Handler::boot();
		Assets_Loader::boot();
		Post_Type_Helper::boot();
		Groups_Auto_Joiner::boot();
	}

	/**
	 * Load pt-settings framework
	 */
	public function load_admin() {

		if ( ! function_exists( 'buddypress' ) ) {
			return;
		}

		if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
			$path = bp_auto_join_groups()->path;

			require_once "{$path}src/admin/admin-misc.php";
			require_once "{$path}src/admin/pt-settings/pt-settings-loader.php";

			Admin_Settings::boot();
		}
	}

	/**
	 * Load translations.
	 */
	public function load_translations() {
		// Do not load if groups or xprofile not enabled.
		if ( ! bp_is_active( 'groups' ) || ! bp_is_active( 'xprofile' ) ) {
			return;
		}

		load_plugin_textdomain(
			'buddypress-auto-join-groups',
			false,
			basename( bp_auto_join_groups()->path ) . '/languages'
		);
	}

	/**
	 * Render notice for admin acknowledgement.
	 */
	public function render_notice() {

		if ( ! function_exists( 'bp_is_active' ) || ( bp_is_active( 'groups' ) && bp_is_active( 'xprofile' ) ) ) {
			return;
		}

		global $pagenow;

		$page_slugs = array( 'bp-groups', 'auto-join-groups-settings' );

		if ( 'plugins.php' == $pagenow || ( isset( $_GET['page'] ) && in_array( $_GET['page'], $page_slugs, true ) ) ) {
			$message = __( 'Auto Join Groups: It seems either groups or profile component is disabled!. Please check.', 'buddypress-auto-join-groups' );

			printf( '<div class="notice notice-warning is-dismissible"><p>%s</p></div>', esc_html( $message ) );
		}
	}
}
