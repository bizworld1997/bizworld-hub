<?php
/*
Template Name: Checkout Wizard
*/

get_header();

$wizard_template = get_stylesheet_directory() . '/core/components/checkout-wizard/wizard-template.php';
include $wizard_template;

get_footer();
?>