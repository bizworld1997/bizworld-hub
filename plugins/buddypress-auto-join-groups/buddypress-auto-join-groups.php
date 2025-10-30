<?php
/**
 * Plugin Name:  BuddyPress Auto Join Groups
 * Version:      1.2.5
 * Plugin URI:   https://buddydev.com/plugins/buddypress-auto-join-groups/
 * Description:  This plugin allows site-admin to create different group list and add to user's groups when user account activated or his profile info get updated.
 * Author:       BuddyDev
 * Author URI:   https://buddydev.com/
 * Requires PHP: 5.3
 * License:      GPL2
 * License URI:  https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:  buddypress-auto-join-groups
 * Domain Path:  /languages
 *
 * @package buddypress-auto-join-groups
 **/

use BuddyPress_Auto_Join_Groups\Bootstrap\Autoloader;
use BuddyPress_Auto_Join_Groups\Bootstrap\Bootstrapper;

// No direct access over web.
defined( 'ABSPATH' ) || exit;

/**
 * Class BP_Auto_Join_Groups
 *
 * @property-read string $path     Absolute path to the plugin directory.
 * @property-read string $url      Url to the plugin directory.
 * @property-read string $basename Plugin base name.
 * @property-read string $version  Plugin version.
 */
class BP_Auto_Join_Groups {

	/**
	 * Plugin Version.
	 *
	 * @var string
	 */
	private $version = '1.2.5';

	/**
	 * Class instance
	 *
	 * @var BP_Auto_Join_Groups
	 */
	private static $instance = null;

	/**
	 * Plugin absolute directory path
	 *
	 * @var string
	 */
	private $path;

	/**
	 * Plugin absolute directory url
	 *
	 * @var string
	 */
	private $url;

	/**
	 * Plugin Basename.
	 *
	 * @var string
	 */
	private $basename;

	/**
	 * Protected properties. These properties are inaccessible via magic method.
	 *
	 * @var array
	 */
	private $guarded = array( 'instance' );

	/**
	 * BuddyPress_Auto_Join_Groups constructor.
	 */
	private function __construct() {
		$this->bootstrap();
	}

	/**
	 * Get Singleton Instance
	 *
	 * @return BP_Auto_Join_Groups
	 */
	public static function get_instance() {

		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Bootstrap the core.
	 */
	private function bootstrap() {
		$this->path     = plugin_dir_path( __FILE__ );
		$this->url      = plugin_dir_url( __FILE__ );
		$this->basename = plugin_basename( __FILE__ );

		// Load autoloader.
		require_once $this->path . 'src/bootstrap/class-autoloader.php';

		$autoloader = new Autoloader( 'BuddyPress_Auto_Join_Groups\\', __DIR__ . '/src/' );

		spl_autoload_register( $autoloader );

		// Drop tables on uninstall.
		// register_uninstall_hook( __FILE__, array( 'Schema', 'drop' ) );.

		Bootstrapper::boot();
	}

	/**
	 * Magic method for accessing property as readonly(It's a lie, references can be updated).
	 *
	 * @param string $name property name.
	 *
	 * @return mixed|null
	 */
	public function __get( $name ) {

		if ( ! in_array( $name, $this->guarded, true ) && property_exists( $this, $name ) ) {
			return $this->{$name};
		}

		return null;
	}
}

/**
 * Helper to access singleton instance
 *
 * @return BP_Auto_Join_Groups
 */
function bp_auto_join_groups() {
	return BP_Auto_Join_Groups::get_instance();
}

bp_auto_join_groups();
