<?php
/**
 * Checkout Wizard Component Classes
 * 
 * Loads all the class files for the checkout wizard component
 * 
 * @package BizWorld
 * @subpackage Checkout_Wizard
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define the base path for includes
define('BZW_CHECKOUT_WIZARD_INCLUDES_PATH', dirname(__FILE__) . '/includes/');

// Load class files
require_once BZW_CHECKOUT_WIZARD_INCLUDES_PATH . 'class-bzw-commons.php';
require_once BZW_CHECKOUT_WIZARD_INCLUDES_PATH . 'class-bzw-school-creator.php';
require_once BZW_CHECKOUT_WIZARD_INCLUDES_PATH . 'class-bzw-classroom-creator.php';
require_once BZW_CHECKOUT_WIZARD_INCLUDES_PATH . 'class-bzw-access-creator.php';
require_once BZW_CHECKOUT_WIZARD_INCLUDES_PATH . 'class-bzw-access-verifier.php';
require_once BZW_CHECKOUT_WIZARD_INCLUDES_PATH . 'class-bzw-membership-table.php';
