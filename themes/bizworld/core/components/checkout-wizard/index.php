<?php
/**
 * Checkout Wizard Component Index
 * 
 * This file is the entry point for the checkout wizard component.
 * It ensures direct access to this directory is blocked and loads
 * the main component file.
 *
 * @package BizWorld
 * @subpackage Checkout_Wizard
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Load the main class file
require_once __DIR__ . '/class-bzw-checkout-wizard.php';
