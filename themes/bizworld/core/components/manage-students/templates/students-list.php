
<div id="all-students" class="students-management-content">

<?php include 'students-header.php'; 


$message_button_args = array(
	'link_text'   => '<i class="bb-icon-l bb-icon-envelope"></i>',
	'button_attr' => array(
		'data-balloon-pos' => 'left',
		'data-balloon'     => esc_html__( 'Send Message to this student', 'bzw-theme' ),
	),
);

global $wpdb, $bp;
$classrooms_tab = $bp->root_domain . '/' . bp_get_groups_root_slug() . '/' . $bp->groups->current_group->slug . '/';
$std_cred_tbl = $wpdb->prefix . "students_credentials";
$school_id = '';
$suspend_student_nonce = wp_create_nonce('suspend_student_nonce');
$manage_student_classrooms_nonce = wp_create_nonce('manage_student_classrooms_nonce');
$activate_paid_student_nonce = wp_create_nonce('activate_paid_student_nonce');
$search_term = isset($_GET['search']) ? sanitize_text_field($_GET['search']) : '';
$is_students_page = function_exists('is_students_page') && is_students_page() ? true : false;

$args = array(
    'per_page'            => 20,
    'exclude_admins_mods' => true,
    'exclude_banned'      => 1,
    'group_role'          => 'member',
    'search_terms'        => $search_term, // Add this line to filter members by search term
);

$args_query = bp_ajax_querystring( 'group_members' );

$args_query = http_build_query($args);

if(is_school(bp_get_current_group_id())){
	$school_id = bp_get_current_group_id();
}else{
	$school_id = bp_get_parent_group_id(bp_get_current_group_id());
}

$classrooms = get_school_classrooms_for_year($school_id);

$footer_buttons_class = ( bp_is_active( 'friends' ) && bp_is_active( 'messages' ) ) ? 'footer-buttons-on' : '';

$is_follow_active = bp_is_active( 'activity' ) && function_exists( 'bp_is_activity_follow_active' ) && bp_is_activity_follow_active();
$follow_class     = $is_follow_active ? 'follow-active' : '';

//page_arg=bpage&type=group_role=student&per_page=100

?>

<?php if ( bp_group_has_members( bp_ajax_querystring( 'group_members' ) . '&' . $args_query ) ) :  ?>

	<?php include 'students-list-header.php'; ?>

	<?php bp_nouveau_group_hook( 'before', 'members_content' ); ?>

	<?php bp_nouveau_pagination( 'top' ); ?>

	<?php bp_nouveau_group_hook( 'before', 'members_list' ); ?>

	<ul id="members-list" class="<?php bp_nouveau_loop_classes(); ?>">

		<?php
		while ( bp_group_members() ) :
			bp_group_the_member();

			// Get the user's role
			$student_id = bp_get_group_member_id();
			$user = get_userdata( $student_id );
			$user_roles = $user->roles;

			// Skip users who do not have the "student" role
			if ( ! in_array( 'student', $user_roles ) && ! in_array( 'bzw-student', $user_roles )  ) {
				continue;
			}

			// Get user meta
			$first_name = get_user_meta( $student_id, 'first_name', true );
			$last_name = get_user_meta( $student_id, 'last_name', true );
			$email = $user->user_email;
			$full_name = $first_name . ' ' . $last_name;
			$passwordType = get_user_meta($student_id, 'password_type', true);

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
				<div class="list-wrap students-table <?php echo esc_attr( $footer_buttons_class ); ?> <?php echo esc_attr( $follow_class ); ?> <?php echo $member_loop_has_content ? esc_attr( ' has_hook_content' ) : esc_attr( '' ); ?>">

					<div class="list-wrap-inner">
						<div class="item-avatar student_avatar <?php echo $is_school ? 'school' : ''; ?>">
							<div class="bzw-checkbox">
								<div class="round">
									<input type="checkbox" id="checkbox-<?php echo bp_get_group_member_id(); ?>" />
									<label for="checkbox-<?php echo bp_get_group_member_id(); ?>"></label>
								</div>
							</div>
						</div>

						<div class="student_name">
							<div class="item-block">
								<h2 class="list-title member-name">
									<?php bp_group_member_link(); ?>
								</h2>
								<p class="joined item-meta">
                                    <?php $member_last_activity = bp_get_last_activity( bp_get_member_user_id() );
                                    echo wp_kses_post( $member_last_activity ); ?>
									<?php //bp_group_member_joined_since(); ?>
								</p>
							</div>
						</div><!-- // .item -->

						<!-- login -->						 
						<div class="student_login">
							<span class="copy-target"><?php echo esc_html( $email ); ?></span>
							<button id="copyusername"
								data-target="username-cell" 
								class="student-username copy-button"
								data-feedback="<?php esc_attr_e('Email copied to clipboard !', 'bzw-theme'); ?>"
								data-balloon-pos="down"
								data-balloon="<?php esc_attr_e('Click to copy the email', 'bzw-theme'); ?>">
								<i class="bb-icon-l bb-icon-copy"></i>
							</button>
						</div>
						<!-- login -->

						<!-- password -->
						<div class="student_password">
							<div class="password-toggle">
								<?php if($passwordType == "picture"): 
									$image_dir = wp_upload_dir()['baseurl'] . '/picture-passwords/';
									$picturePassword = get_user_meta($student_id, 'picture_password_image', true);                                
									$imageUrl = $image_dir . $picturePassword;
								?>
									<!-- Placeholder Image -->
									<img class="picture-password" 
										src="<?php echo BZW_PLACEHOLDER_IMG; ?>" 
										data-password-src="<?php echo esc_url($imageUrl); ?>" 
										data-placeholder-src="<?php echo BZW_PLACEHOLDER_IMG; ?>" />
									<button type="button"
										data-balloon-pos="down"
										id="view-picture-password"
										data-balloon="<?php esc_attr_e('Click to view the Picture password', 'bzw-theme'); ?>"
										class="button button-secondary bb-hide-pw hide-if-no-js" aria-label="<?php esc_attr_e( 'Toggle', 'bzw-theme' ); ?>">
										<span class="bb-icon bb-icon-eye-small" aria-hidden="true"></span>
									</button>
								<?php else: ?>
									<input class="copy-target" type="password" value="<?php echo esc_html($stdcred); ?>" />
									<button id="copypass"
											data-target="password-cell" 
											class="student-password copy-button"
											data-feedback="<?php esc_attr_e('Password copied to clipboard !', 'bzw-theme'); ?>"
											data-balloon-pos="down"
											data-balloon="<?php esc_attr_e('Click to copy the password', 'bzw-theme'); ?>"
											data-balloon-pos="right" data-balloon="<?php esc_attr_e('Click to copy the student credentials', 'bzw-theme'); ?>">
										<i class="bb-icon-l bb-icon-copy"></i>
									</button>
									<button type="button" 
										data-balloon-pos="down"
										data-balloon="<?php esc_attr_e('Click to view the password', 'bzw-theme'); ?>"
										class="button button-secondary bb-hide-pw hide-if-no-js" aria-label="<?php esc_attr_e( 'Toggle', 'bzw-theme' ); ?>">
										<span class="bb-icon bb-icon-eye-small" aria-hidden="true"></span>
									</button>
								<?php endif; ?>
							</div>
						</div>
						<!-- password -->

                        <?php
                        if ($is_school) {
                            $this_year = get_option('school_year');
                            $previous_year = get_previous_year();
                            ?>
                            <div class="student_classroom">							
								<?php 
									$classroom_id = get_student_classroom_for_year($student_id, $this_year); 
								
									if($classroom_id){
										$classroom = groups_get_group($classroom_id);   ?>                                    
										<a target="_blank" href="<?php echo esc_url(bp_get_group_permalink($classroom)); ?>">
											<?php echo esc_html($classroom->name); ?>
										</a>
									<?php                                           
									}                            
								?> 
                               <!--  <div class="sub-cell-container">
                                    <div class="sub-cell previous-year <?php echo esc_attr($previous_year) ?>">
                                        <?php
                                        $classroom_id = get_student_classroom_for_year($student_id, get_previous_year()); 
                                        if($classroom_id){
                                            $classroom = groups_get_group($classroom_id);   ?>                                    
                                            <a target="_blank" href="<?php echo esc_url(bp_get_group_permalink($classroom)); ?>">
                                                <?php echo esc_html($classroom->name); ?>
                                            </a>
                                        <?php                                           
                                        }                            
                                        ?>                                 
                                    </div>
                                    <div class="sub-cell this-year <?php echo esc_attr($this_year) ?>">
                                        <?php 
                                        $classroom_id = get_student_classroom_for_year($student_id); 
                                        if($classroom_id){
                                            $classroom = groups_get_group($classroom_id);   ?>                                    
                                            <a target="_blank" href="<?php echo esc_url(bp_get_group_permalink($classroom)); ?>">
                                                <?php echo esc_html($classroom->name); ?>
                                            </a>
                                        <?php                                           
                                        }                            
                                        ?> 
                                    </div>
                                </div> -->
                            </div>
                            <?php
                            }                    
                        ?>
						<!-- student_classroom -->

						<!-- student_actions -->
						<div class="student_actions">	
							<div class="bb_more_options member-dropdown">
								<a href="#" class="bb_more_options_action">
									<i class="bb-icon-menu-dots-h"></i>
								</a>
								<div class="bb_more_options_list">
									<?php include 'student-actions.php'; ?>
								</div>
							</div><!-- .bb_more_options -->					     
						</div>
						<!-- student_actions -->
						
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

	<div class="bp-pagination">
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

	<?php bp_nouveau_user_feedback( 'group-members-none' ); ?>

	<?php
endif;

	?>

</div>

</div><!-- end students manage tab  -->
