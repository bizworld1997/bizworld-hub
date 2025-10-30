<?php
/**
 * Bizworld School and Classroom Header
 *
 * This template is used to render the group header.
 *
 * @since   bizworld 3.0.0
 * @version 3.0.0
 */

$group_link       = bp_get_group_permalink();
$admin_link       = trailingslashit( $group_link . 'admin' );
$group_avatar     = trailingslashit( $admin_link . 'group-avatar' );
$group_cover_link = trailingslashit( $admin_link . 'group-cover-image' );
$tooltip_position = bp_disable_group_cover_image_uploads() ? 'down' : 'up';
$bzw_school_year  = '';
$school_code      = '';
$classroom_code   = '';
$group_id         = bp_get_current_group_id();
$disconnect_classroom_nonce = wp_create_nonce('disconnect_classroom_nonce');

if ( ! is_school( $group_id ) ) {  // classroom
	$classroom_code = groups_get_groupmeta( $group_id, 'classroom_code' );

	$group_type = bp_groups_get_group_type( $group_id );
	$hide_classroom_code = in_array( $group_type, ['business', 'cohort'], true ) ? 'style="display:none;"' : '';
	?>
	<div class="classroom_manage_header">
		<div class="classroom_manage_header_left">
			<div class="classroom_avatar">
				<?php
				$parent_id = bp_get_parent_group_id();
				if ( 0 !== $parent_id ) {
					$parent_group     = groups_get_group( $parent_id );
					$school_permalink = bp_get_group_permalink( $parent_group ); ?>
					<a href="<?php echo esc_url( $school_permalink ); ?>" rel="noopener noreferrer">
						<?php echo bp_core_fetch_avatar( array( 'item_id' => $parent_id, 'object' => 'group' ) ); ?>
					</a>
				<?php } ?>
			</div>
			<div class="classroom_name">
				<?php echo bp_get_current_group_name(); ?>
			</div>
			<?php if ( function_exists( 'is_community_group' ) && ! is_community_group( $group_id ) ) : ?>
				<div class="classroom_program">
					<?php _e( 'Program  ', 'bzw-theme' ) ?>
					<?php echo wp_kses( bp_nouveau_group_meta()->status, array( 'span' => array( 'class' => array() ) ) ); ?>
				</div>
			<?php endif; ?>
		</div>


	</div>
	<?php
}
?>
