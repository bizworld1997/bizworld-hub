<div id="all-educators" class="educators-management-content">

<?php 

$message_button_args = array(
	'link_text'   => '<i class="bb-icon-l bb-icon-envelope"></i>',
	'button_attr' => array(
		'data-balloon-pos' => 'down',
		'data-balloon'     => esc_html__( 'Message', 'bzw-theme' ),
	),
);

global $wpdb, $bp;
$classrooms_tab = $bp->root_domain . '/' . bp_get_groups_root_slug() . '/' . $bp->groups->current_group->slug . '/';
$std_cred_tbl = $wpdb->prefix . "students_credentials";
$school_id = '';
$delete_educator_nonce = wp_create_nonce('delete_educator_nonce');
$manage_educator_classrooms_nonce = wp_create_nonce('manage_educator_classrooms_nonce');

$school_id = bp_get_current_group_id();
$group_role = array('admin', 'mod');

// Define the arguments array
$args = array(
    'per_page'            => 20,
    'exclude_admins_mods' => true,
    'exclude_banned'      => 1,
    'group_role'          => $group_role,
);

// Convert the arguments to a query string
$args_query = http_build_query($args);

$classrooms = get_school_classrooms_for_year($school_id);

$footer_buttons_class = ( bp_is_active( 'friends' ) && bp_is_active( 'messages' ) ) ? 'footer-buttons-on' : '';

$is_follow_active = bp_is_active( 'activity' ) && function_exists( 'bp_is_activity_follow_active' ) && bp_is_activity_follow_active();
$follow_class     = $is_follow_active ? 'follow-active' : '';

// Initialize educator count
$educator_count = 0;

// First pass to count actual educators
if ( bp_group_has_members( bp_ajax_querystring( 'group_members' ) . '&' . $args_query ) ) {
    while ( bp_group_members() ) {
        bp_group_the_member();
        $user = get_userdata( bp_get_group_member_id() );
        if ( $user && in_array( 'educator', $user->roles ) ) {
            $educator_count++;
        }
    }
    // Reset the group members query
    global $members_template;
    $members_template->rewind_members();
}

if ( $educator_count > 0 ) :  ?>

	<?php include 'educators-list-header.php'; ?>

	<?php bp_nouveau_group_hook( 'before', 'members_content' ); ?>

	<?php bp_nouveau_pagination( 'top' ); ?>

	<?php bp_nouveau_group_hook( 'before', 'members_list' ); ?>

	<ul id="members-list" class="<?php bp_nouveau_loop_classes(); ?>">

		<?php
		while ( bp_group_members() ) :
			bp_group_the_member();

			// Get the user's role
			$educator_id = bp_get_group_member_id();
			$user = get_userdata( $educator_id );
			$user_roles = $user->roles;

			// Skip users who do not have the "educator" role
			if ( ! in_array( 'educator', $user_roles ) ) {
				continue;
			}

			// Get user meta
			$first_name = get_user_meta( $educator_id, 'first_name', true );
			$last_name = get_user_meta( $educator_id, 'last_name', true );
			$email = $user->user_email;
			$full_name = $first_name . ' ' . $last_name;

			// Get the password from the students_credentials table
			$username = $user->user_login;
			$sql = $wpdb->prepare("SELECT stdcred FROM " . esc_sql($std_cred_tbl) . " WHERE username = %s", esc_sql($username));
			$stdcred_object = $wpdb->get_results($sql, OBJECT);
			$stdcred = !empty($stdcred_object) ? $stdcred_object[0]->stdcred : '';

			// Check if members_list_item has content.
			ob_start();
			bp_nouveau_member_hook( '', 'members_list_item' );
			$members_list_item_content = ob_get_contents();
			ob_end_clean();
			$member_loop_has_content = empty( $members_list_item_content ) ? false : true;
			?>
	

			<li <?php bp_member_class( array( 'item-entry' ) ); ?> data-bp-item-id="<?php echo esc_attr( bp_get_group_member_id() ); ?>" data-bp-item-component="members">
				<div class="list-wrap educators-table <?php echo esc_attr( $footer_buttons_class ); ?> <?php echo esc_attr( $follow_class ); ?> <?php echo $member_loop_has_content ? esc_attr( ' has_hook_content' ) : esc_attr( '' ); ?>">

					<div class="list-wrap-inner">
						<div class="item-avatar educator_avatar">
							<a href="<?php bp_group_member_domain(); ?>">
								<?php
								if ( function_exists( 'bb_user_presence_html' ) ) {
									bb_user_presence_html( bp_get_group_member_id() );
								} elseif ( function_exists( 'bb_current_user_status' ) ) {
									bb_current_user_status( bp_get_group_member_id() );
								} else {
									bb_user_status( bp_get_group_member_id() );						
								}

								bp_group_member_avatar();
								?>
							</a>
						</div>

						<div class="educator_name">
							<div class="item-block">
								<h2 class="list-title member-name">
									<?php bp_group_member_link(); ?>
								</h2>

								<p class="joined item-meta">
									<?php echo bp_get_last_activity(bp_get_group_member_id()); ?>															
								</p>
							</div>
						</div><!-- // .item -->

						<!-- Email -->						 
						<div class="educator_email">							
							<a href="<?php echo esc_url( 'mailto:' . $email ); ?>"><?php echo esc_html( $email ); ?></a>
						</div>
						<!-- Email -->

						<!-- login -->						 
						<div class="educator_login">							
							<?php echo esc_html( $username ); ?>
						</div>
						<!-- login -->

						<!-- password -->						 
						<div class="educator_password">
							<div class="password-toggle">																
								<input  class="copy-target" type="password" value="<?php echo esc_html($stdcred); ?>" />
								<button id="copypass"
									data-target="password-cell" 
									class="educator-password copy-button"
									data-feedback="<?php esc_attr_e('Password copied to clipboard !', 'bzw-theme'); ?>"
									data-balloon-pos="down"
									data-balloon="<?php esc_attr_e('Click to copy the password', 'bzw-theme'); ?>"
									data-balloon-pos="right" data-balloon="<?php esc_attr_e('Click to copy the educator password', 'bzw-theme'); ?>">
									<i class="bb-icon-l bb-icon-copy"></i>
								</button>
								<button type="button" 
									data-balloon-pos="down"
									data-balloon="<?php esc_attr_e('Click to view the password', 'bzw-theme'); ?>"
									class="button button-secondary bb-hide-pw hide-if-no-js" aria-label="<?php esc_attr_e( 'Toggle', 'bzw-theme' ); ?>">
									<span class="bb-icon bb-icon-eye-small" aria-hidden="true"></span>
								</button>
							</div>	
						</div>

						<!-- password -->

						<!-- educator_classrroms_count -->						 
						<div class="educator_classrooms_count">
							<div class="educator_classrooms_count_inner">
								<?php echo get_educator_classrooms_count($educator_id); ?>
							</div>
						</div>
						<!-- educator_classrroms_count -->

						<!-- educator_actions -->
						<div class="educator_actions">	
						<?php 
                    		include 'educator-actions.php';																					
                		?>
						</div>
						<!-- educator_actions -->
						
					</div>

					<div class="bp-members-list-hook">
						<?php if ( $member_loop_has_content ) { ?>
							<a class="more-action-button" href="#"><i class="bb-icon-f bb-icon-ellipsis-h"></i></a>
						<?php } ?>
						<div class="bp-members-list-hook-inner">
							<?php bp_nouveau_member_hook( '', 'members_list_item' ); ?>
						</div>
					</div>

				</div>
			</li>

		<?php endwhile; ?>

	</ul>

	<?php bp_nouveau_group_hook( 'after', 'members_list' ); ?>

	<?php bp_nouveau_pagination( 'bottom' ); ?>

	<?php bp_nouveau_group_hook( 'after', 'members_content' ); ?>

	<div class="bp-pagination no-ajax">
		<div class="pag-count bottom">
			<span>
				<?php bp_group_member_pagination_count(); ?>			
			</span>
		</div>

		<div class="bp-pagination-links bottom">
			<?php bp_group_member_pagination(); ?>			
		</div>
	</div>

<?php else : ?>

	<aside class="bp-feedback bp-messages info">
		<span class="bp-icon" aria-hidden="true"></span>
		<p>
			<?php echo sprintf(
				__('Sorry, no educators were found for this year. Please press the ❝<strong>%s</strong>❞ button above to start adding educators.', 'bzw-theme'),
				__('Create educator', 'bzw-theme')
			); ?>
		</p>
	</aside>

<?php
endif;

	?>

</div>

</div><!-- end educators manage tab  -->