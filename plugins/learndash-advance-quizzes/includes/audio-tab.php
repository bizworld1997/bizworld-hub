<?php

class ldavq_menu_Tabs extends Learndash_Admin_Menus_Tabs {
	/**
	 * Public constructor for class
	 *
	 * @since 2.4.0
	 */
	public function __construct() {
		$post_type = ! empty( $_GET['post_type'] ) ? $_GET['post_type'] : '';
		add_action('admin_init', array( $this, 'ld_Advanced_Quiz_Admin_Quiz_tab' ), 999);
	}
	
	/**
	 * Return the Usermeta Quiz array for the Audio Post ID.
	 *
	 * @since 3.2.3
	 * @param int $audio_post_id audio Post ID.
	 * @param int $user_id       User ID.
	 */
	function ld_Advanced_Quiz_Admin_Quiz_tab()
	{
		global $ld_admin_menus_tabs, $parent_file;
		$current_screen  = get_current_screen();
		if ( $parent_file ) {
			$current_screen_parent_file = $parent_file;
		} else {
			if( !empty($_GET['post_type']) ) {
				$post_type = $_GET['post_type'];
				$current_screen_parent_file = 'edit.php?post_type='.$post_type;
			} elseif(isset($current_screen->parent_file)) 
				$current_screen_parent_file = $current_screen->parent_file;
			else {
				$current_screen_parent_file = '';
			}
		}
		$post_type = ! empty( $_GET['post_type'] ) ? $_GET['post_type'] : '';
		if( empty($current_screen_parent_file) ) {
			
			$current_screen_parent_file = 'edit.php?post_type='.$post_type;
		}
		if (!function_exists('get_current_screen')) {
			require_once ABSPATH . '/wp-admin/includes/screen.php';
		}
		require_once LEARNDASH_LMS_PLUGIN_DIR . 'includes/admin/class-learndash-admin-menus-tabs.php';
		$LD_AQZ_audio_menu = Learndash_Admin_Menus_Tabs::get_instance();
		//$LD_AQZ_audio_menu->learndash_admin_tabs();

		// $LD_AQZ_audio_menu->add_admin_tab_set( 'edit.php?post_type=sfwd-audios', ['quiz'] );

		$menu_user_cap = 'manage_options';
		$menu_parent = 'edit.php?post_type=sfwd-quiz';

		if (learndash_is_admin_user()) {
			$menu_user_cap = 'manage_options';
			$menu_parent = 'edit.php?post_type=sfwd-quiz';
		} elseif (learndash_is_group_leader_user()) {
			$menu_user_cap = 'group_leader';
			$menu_parent = 'learndash-lms';
		}
		$menu_user_cap = 'manage_options';

		if( ! isset( $ld_admin_menus_tabs ) || !$ld_admin_menus_tabs ) {
			$ld_admin_menus_tabs = Learndash_Admin_Menus_Tabs::get_instance();
		}
		if( isset( $ld_admin_menus_tabs ) && $ld_admin_menus_tabs ) {
			if( $post_type == 'sfwd-audios' ) {
				$ld_admin_menus_tabs->add_admin_tab_item(
					'edit.php?post_type=sfwd-quiz',
					array(
						'link'             => 'edit.php?post_type=sfwd-essays',
						'name'             => esc_html_x( 'Submitted Essays', 'Quiz Submitted Essays Tab Label', 'learndash' ),
						'id'               => 'edit-sfwd-essays',
						'cap'              => $menu_user_cap,
						'parent_menu_link' => $menu_parent,
					),
					100
				);
			}
			$ld_admin_menus_tabs->add_admin_tab_item(
				'edit.php?post_type=sfwd-quiz', 
				array(
					'link' => 'edit.php?post_type=sfwd-audios',
					'name' => esc_html_x('Submitted Audios', 'Quiz Submitted Audios Tab Label', 'learndash-advanced-quizzes'),
					'id' => 'edit-sfwd-audios',
					'cap'              => $menu_user_cap,
					'parent_menu_link' => $menu_parent,
				),
				100
			);

			if ( 'edit.php?post_type=sfwd-audios' === $current_screen_parent_file ) {
				if ( 'admin.php?page=learndash_lms_settings' !== $current_screen_parent_file ) {
	
					/**
					 * Fires after admin tabs are set.
					 */
					do_action( 'learndash_admin_tabs_set', $current_screen_parent_file, $ld_admin_menus_tabs );
				}
	
				$post_id = ! empty( $_GET['post_id'] ) ? $_GET['post_id'] : ( empty( $_GET['post'] ) ? 0 : $_GET['post'] );
				if ( ! empty( $post_id ) ) {
					$current_page_id = 'edit-sfwd-audios';
				}
	
				$ld_admin_menus_tabs->admin_tab_sets['edit.php?post_type=sfwd-audios'] = array();
	
				foreach ( $ld_admin_menus_tabs->admin_tab_sets['edit.php?post_type=sfwd-quiz'] as $menu_key => $menu_item ) {
					$ld_admin_menus_tabs->admin_tab_sets['edit.php?post_type=sfwd-audios'][ $menu_key ] = $menu_item;
				}
			}
		} else{
			
			add_submenu_page(
				'learndash-lms',
				__( 'Submitted Audios', 'learndash-advanced-quizzes' ),
				__( 'Submitted Audios', 'learndash-advanced-quizzes' ),
				'manage_options',
				'edit.php?post_type=sfwd-audios'
			);
		}
	}
}
new ldavq_menu_Tabs();