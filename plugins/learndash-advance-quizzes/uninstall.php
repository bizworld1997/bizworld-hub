<?php
/**
 * Uninstall file, which would delete all user metadata and configuration settings
 *
 * @since 1.0
 */
if ( !defined( 'WP_UNINSTALL_PLUGIN' ) )
    exit();

global $wpdb;

$wpdb->query('DELETE FROM $wpdb->options WHERE option_name ="ld_advanced_quiz_options";');
$wpdb->query('DELETE FROM $wpdb->options WHERE option_name ="ld_advanced_quiz_version";');

$wpdb->query('DELETE FROM $wpdb->options WHERE option_name ="ld_advancedquiz_course";');
$wpdb->query('DELETE FROM $wpdb->options WHERE option_name ="ld_advancedquiz_lesson";');
$wpdb->query('DELETE FROM $wpdb->options WHERE option_name ="ld_advancedquiz_topic";');
$wpdb->query('DELETE FROM $wpdb->options WHERE option_name ="ld_advancedquiz_quizes";');
$wpdb->query('DELETE FROM $wpdb->options WHERE option_name ="ld_advancedquiz_categories";');
$wpdb->query('DELETE FROM $wpdb->options WHERE option_name ="ld_advancedquiz_tags";');
$wpdb->query('DELETE FROM $wpdb->options WHERE option_name ="ld_advancedquiz_exclude_quizzes";');
$wpdb->query('DELETE FROM $wpdb->options WHERE option_name ="ld_advancedquiz_exclude_users";');
$wpdb->query('DELETE FROM $wpdb->options WHERE option_name ="ld_advancedquiz_delay";');
$wpdb->query('DELETE FROM $wpdb->options WHERE option_name ="ld_advancedquiz_delay_type";');
$wpdb->query('DELETE FROM $wpdb->options WHERE option_name ="ld_advanced_negative_marking";');
