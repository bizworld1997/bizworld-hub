<?php
/**
 * Assets Loader
 *
 * @package    BuddyPress_Auto_Join_Groups
 * @subpackage Bootstrap
 * @copyright  Copyright (c) 2018, Brajesh Singh
 * @license    https://www.gnu.org/licenses/gpl.html GNU Public License
 * @author     Brajesh Singh, Ravi Sharma
 * @since      1.0.0
 */

namespace BuddyPress_Auto_Join_Groups\Bootstrap;

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Assets Loader.
 */
class Assets_Loader {

	/**
	 * Data to be send as localized js.
	 *
	 * @var array
	 */
	private $data = array();

	/**
	 * Boot itself
	 */
	public static function boot() {
		$self = new self();
		$self->setup();
	}

	/**
	 * Setup
	 */
	public function setup() {
		//add_action( 'bp_enqueue_scripts', array( $this, 'load_assets' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'load_assets' ) );
	}

	/**
	 * Load plugin assets
	 */
	public function load_assets() {
		$current_screen = get_current_screen();

		if ( ! isset( $current_screen->post_type ) || bpajg_get_post_type() != $current_screen->post_type ) {
			return;
		}

		$this->register();
		$this->enqueue();
	}

	/**
	 * Register assets.
	 */
	public function register() {
		$this->register_vendors();
		$this->register_core();
	}

	/**
	 * Load assets.
	 */
	public function enqueue() {
		wp_enqueue_style( 'bp_auto_join_groups_css' );
		wp_enqueue_script( 'bp_auto_join_groups_js' );

		wp_localize_script( 'bp_auto_join_groups_js', 'BPAJG', $this->data );
	}

	/**
	 * Register vendor scripts.
	 */
	private function register_vendors() {
	}

	/**
	 * Register core assets.
	 */
	private function register_core() {
		$bpajg   = bp_auto_join_groups();
		$url     = $bpajg->url;
		$version = $bpajg->version;

		wp_register_style(
			'bp_auto_join_groups_css',
			$url . 'assets/css/bp-auto-join-groups.css',
			false,
			$version
		);

		wp_register_script(
			'bp_auto_join_groups_js',
			$url . 'assets/js/bp-auto-join-groups.js',
			array( 'jquery', 'underscore', 'jquery-ui-autocomplete' ),
			$version
		);

		$this->data = array(
			'ajaxurl'         => admin_url( 'admin-ajax.php' ),
			'nonce'           => wp_create_nonce( 'bpajg-get-groups' ),
		);
	}
}
