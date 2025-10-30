<?php
/**
 * The template for BP Nouveau Component's directory filters template
 *
 * This template can be overridden by copying it to yourtheme/buddypress/common/filters/directory-filters.php.
 *
 * @since   BuddyPress 3.0.0
 * @version 1.0.0
 */

?>

<?php if( function_exists('bp_is_group_subgroups') && bp_is_group_subgroups() || function_exists('bp_is_groups_directory') && bp_is_groups_directory() ): ?>

<div class="manage-classrooms-header">
	<div class="classroom_avatar">
	</div>
	<div class="classroom_name">
		<?php _e('Name', 'bzw-theme') ?>
	</div>
	<div class="classroom_program">
		<?php _e('Program', 'bzw-theme') ?>
	</div>

	<div class="classroom_students_count">
		<?php _e('No. Students', 'bzw-theme') ?>
	</div>

	<div class="classroom_educators">
		<?php _e('Educator', 'bzw-theme') ?>
	</div>
	<div class="classroom_actions">
		<?php _e('Actions', 'bzw-theme') ?>
	</div>
</div>
<?php endif; ?>

