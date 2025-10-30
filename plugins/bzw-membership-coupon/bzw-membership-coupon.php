<?php 
/***
Plugin Name: 	BZW Membership and Coupons
Plugin URI:		https://bizworld.org/
Description:	A plugin created by BZW that create and manages e-commerce and membership features for Bizworld.
Version:		2.2.0
Author:			BZW
Author URI: 	https://bizworld.org/
License:     	GPL3
License URI: 	https://www.gnu.org/licenses/gpl-3.0.html
Text Domain: 	bzw-membership-coupon
Domain Path: 	/languages
***/


defined( 'ABSPATH' ) || exit; // Exit if accessed directly

//constants
define('bzw_MEM_CO_VERSION', '1.2.0' );
define('bzw_MEM_CO_DIR', plugin_dir_path(__FILE__));
define('bzw_MEM_CO_CLASS',plugin_dir_path( __FILE__ ) . 'includes/classes/');
define('bzw_MEM_CO_ASSETS', plugins_url( 'assets/',__FILE__));
define('bzw_MEM_CO_CSS', plugins_url( 'assets/css/',__FILE__));
define('bzw_MEM_CO_JS', plugins_url( 'assets/js/',__FILE__));
define('bzw_MEM_CO_IMG', plugins_url( 'assets/images/',__FILE__));
define('bzw_MEM_CO_BASE', plugin_basename(__FILE__));
define('bzw_MEM_CO_FILE',__FILE__);


require(bzw_MEM_CO_DIR.'includes/load.php');


if (!function_exists('bzw_membership_coupon_init')){

	function bzw_membership_coupon_init(){
		 $plugin= new kmc_init();
		 $plugin->run();
	}
}

// Initiate the plugin's core functionality
bzw_membership_coupon_init();





