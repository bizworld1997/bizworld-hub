<?php
/**
 * Post type helper class
 *
 * @package    BuddyPress_Auto_Join_Groups
 * @subpackage Core
 * @copyright  Copyright (c) 2020, Brajesh Singh
 * @license    https://www.gnu.org/licenses/gpl.html GNU Public License
 * @author     Brajesh Singh, Ravi Sharma(raviousprime)
 * @since      1.0.0
 */

namespace BuddyPress_Auto_Join_Groups\Core;

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Class Post_Type_Helper
 */
class Post_Type_Helper {

	/**
	 * Post type info
	 *
	 * @var string
	 */
	private $post_type = '';

	/**
	 * Boot class
	 */
	public static function boot() {
		$self = new self();

		$self->setup();
	}

	/**
	 * Setup actions
	 */
	private function setup() {
		$this->post_type = bpajg_get_post_type();

		add_action( 'admin_menu', array( $this, 'add_menu' ), 11 );
		add_action( 'init', array( $this, 'register_post_types' ) );
		add_action( "add_meta_boxes_{$this->post_type}", array( $this, 'add_meta_boxes' ) );
		add_action( "save_post_{$this->post_type}", array( $this, 'on_save' ) );

        // BuddyBoss group admin tabs.
		add_filter( 'bp_core_get_groups_admin_tabs', array( $this, 'bb_add_admin_tab' ));
		add_action( 'admin_notices', array( $this, 'bb_show_groups_tabs' ) );

		add_filter( 'parent_file', array( $this, 'bpp_set_platform_tab_submenu_active' ) );
	}

	/**
	 * Add subnav menu
	 */
	public function add_menu() {
		add_submenu_page(
			'bp-groups',
			esc_html_x( 'Auto Lists', 'Group List General Name', 'buddypress-auto-join-groups' ),
			esc_html_x( 'Auto Lists', 'Group List General Name', 'buddypress-auto-join-groups' ),
			'manage_options',
			'edit.php?post_type=' . $this->post_type
		);
	}

	/**
	 * Register post type
	 */
	public function register_post_types() {
		$args = array(
			'labels'       => array(
				'name'               => _x( 'Auto Lists', 'Post type general name', 'buddypress-auto-join-groups' ),
				'singular_name'      => _x( 'Auto List', 'Post type singular name', 'buddypress-auto-join-groups' ),
				'add_new'            => __( 'Add New List', 'buddypress-auto-join-groups' ),
				'add_new_item'       => __( 'Add New List', 'buddypress-auto-join-groups' ),
				'edit_item'          => __( 'Edit List', 'buddypress-auto-join-groups' ),
				'view_item'          => __( 'View List', 'buddypress-auto-join-groups' ),
				'view_items'         => __( 'View Lists', 'buddypress-auto-join-groups' ),
				'search_items'       => __( 'Search Lists', 'buddypress-auto-join-groups' ),
				'not_found'          => __( 'No Lists found', 'buddypress-auto-join-groups' ),
				'not_found_in_trash' => __( 'No Lists found', 'buddypress-auto-join-groups' ),
			),
			'public'       => false,
			//'publicly_queryable' => false,
			'show_in_menu' => 'admin.php?page=bp-groups',
			'show_ui'      => is_super_admin(),
			//'capability_type'    => 'post',
			'supports'     => array( 'title' ),
		);

		register_post_type( $this->post_type, $args );
	}

	/**
	 * Add meta box
	 *
	 * @param \WP_Post $post Post object.
	 */
	public function add_meta_boxes( $post ) {

		add_meta_box(
			'bpajg-list-groups-metabox',
			__( 'Groups', 'buddypress-auto-join-groups' ),
			array( $this, 'render_list_groups_meta_box' ),
			$this->post_type,
			'normal',
			'default',
			$post
		);

		add_meta_box(
		        'bpajg-list-conditions-metabox',
            __( 'Conditions', 'buddypress-auto-join-groups' ),
            array( $this, 'render_list_conditions_meta_box' ),
            $this->post_type,
            'normal',
            'default',
            $post
        );

		add_meta_box(
			'bpajg-list-sync-existing-users-metabox',
			__( 'Synchronise Existing Users', 'buddypress-auto-join-groups' ),
			array( $this, 'render_list_sync_users_button' ),
			$this->post_type,
			'normal',
			'default',
			$post
		);
	}

	/**
     * Get conditions
     *
	 * @return array
	 */
	private function get_conditions() {

	    if ( ! isset( $_POST['bpajg-available-conditions'], $_POST['bpajg-condition-operators'], $_POST['bpajg-condition-values'] ) ) {
	        return array();
        }

		$available_conditions = array_map( 'sanitize_text_field', wp_unslash( $_POST['bpajg-available-conditions'] ) );
		$condition_operators  = array_map( 'sanitize_text_field', wp_unslash( $_POST['bpajg-condition-operators'] ) );
		$condition_values     = array_map( 'sanitize_text_field', wp_unslash( $_POST['bpajg-condition-values'] ) );

		$available_conditions_count = count( $available_conditions );

	    if ( $available_conditions_count != count( $condition_operators ) ) {
	        return array();
        } elseif ( $available_conditions_count != count( $condition_values ) ) {
	        return array();
        }

	    $conditions = array();
	    for( $i = 0; $i < $available_conditions_count; $i++ ) {

	    	$existing_key = array_search( $available_conditions[ $i ], array_column( $conditions, 'id' ) );

	    	// Empty value or id exists and value of operator is same.
		    if ( empty( $condition_values[ $i ] ) || ( $existing_key !== false && $conditions[ $existing_key ]['op'] == $condition_operators[ $i ] ) ) {
			    continue;
		    }

		    $conditions[] = array(
			    'id'    => $available_conditions[ $i ],
			    'op'    => $condition_operators[ $i ],
			    'value' => $condition_values[ $i ],
		    );
        }

	    return $conditions;
    }

	/**
	 * On save post
	 *
	 * @param int $post_id Post id.
	 */
	public function on_save( $post_id ) {
        // Doing super admin check because show_ui enable only for super_admins.
		if ( defined( 'DOING_AUTOSAVE' ) || ! is_super_admin() ) {
			return;
		}

		$groups     = isset( $_POST['bpajg-list-groups'] ) ? array_unique( $_POST['bpajg-list-groups'] ) : array();
		$conditions = $this->get_conditions();

	    bpajg_update_list_groups( $post_id, $groups );
	    bpajg_update_list_conditions( $post_id, $conditions );
	}

	/**
	 * Render attached groups screen
	 *
	 * @param \WP_Post $post Post object.
	 */
	public function render_list_groups_meta_box( $post ) {
		$associated_groups = bpajg_get_list_groups( $post->ID );
		?>
        <p>
			<input type="text" name="bpajg-groups-autocomplete" id="bpajg-groups-autocomplete" placeholder="<?php _e( 'Type group name.', 'buddypress-auto-join-groups' ); ?>" />
		</p>
		<p>
			<ul id="bpajg-list-groups" class="bpajg-list-groups item-list">
				<?php if ( $associated_groups ) : ?>
					<?php foreach ( $associated_groups as $group_id ) : $group = groups_get_group( $group_id ); ?>
						<?php if ( empty( $group->id ) ) continue; ?>
                        <li class="vcard" id="group-<?php echo esc_attr( $group->id ); ?>">
							<input type="hidden" value="<?php echo esc_attr( $group->id ); ?>" name="bpajg-list-groups[]" />
							<div class="item-avatar">
								<a href="<?php bpajg_group_url( $group ) ?>">
									<?php echo bp_core_fetch_avatar( array( 'item_id' => $group->id, 'object' => 'group', ) ); ?>
								</a>
							</div>

							<div class="item">
								<div class="item-title fn">
									<a href="<?php bpajg_group_url( $group ) ?>">
										<?php bp_group_name( $group ); ?>
									</a>
								</div>
							</div>
							<span title="Remove" class="bpajg-remove-group">x</span>
						</li>
					<?php endforeach; ?>
				<?php endif; ?>
			</ul>
		</p>
        <p class="bpajg-description"><?php esc_html_e( 'The selected groups will be added to user\'s groups list.', 'buddypress-auto-join-groups' ); ?></p>
		<?php
	}

	/**
     * Render attached conditions screen
     *
	 * @param \WP_Post $post Post object.
	 */
	public function render_list_conditions_meta_box( $post ) {
        $attached_conditions = bpajg_get_list_conditions( $post->ID );
		$fields              = bpajg_get_xprofile_fields();

        ?>
            <div class="bpajg-list-conditions-wrap">
                <?php if ( $attached_conditions ) : ?>
					<?php foreach ( $attached_conditions as $condition ) : ?>
	                    <div class="bpajg-attached-condition">
			                <select name="bpajg-available-conditions[]">
				                <option value=""><?php _e( '-- Select condition --', 'buddypress-auto-join-groups' ); ?></option>
				                <optgroup label="<?php _e( 'Xprofile Fields', 'buddypress-auto-join-groups' ); ?>">
					                <?php foreach ( $fields as $field_id => $name ) : ?>
						                <option value="xprofile_<?php echo esc_attr( $field_id ); ?>" <?php selected( $condition['id'], "xprofile_{$field_id}" )?>><?php echo esc_html( $name ); ?></option>
					                <?php endforeach; ?>
				                </optgroup>
				                <optgroup label="<?php _e( 'Member Types(Profile Types)', 'buddypress-auto-join-groups' ); ?>">
					                <option value="member_type" <?php selected( $condition['id'], "member_type" )?>><?php _e( 'Member Type', 'buddypress-auto-join-groups' ); ?></option>
				                </optgroup>
                                <optgroup label="<?php _e( 'Roles', 'buddypress-auto-join-groups' ); ?>">
                                    <option value="role" <?php selected( $condition['id'], "role" )?>><?php _e( 'Role', 'buddypress-auto-join-groups' ); ?></option>
                                </optgroup>
                                <optgroup label="<?php _e( 'Core Fields', 'buddypress-auto-join-groups' ); ?>">
                                    <option value="core_user_email" <?php selected( $condition['id'], "core_user_email" )?>><?php _e( 'User email', 'buddypress-auto-join-groups' ); ?></option>
                                </optgroup>
			                </select>
			                <select name="bpajg-condition-operators[]">
                                <option value=""><?php _e( '-- Select operator --', 'buddypress-auto-join-groups' ); ?></option>
                                <?php foreach ( $this->get_conditions_operators() as $op => $label ) : ?>
					                <option value="<?php echo esc_attr( $op ); ?>" <?php selected( $condition['op'], $op )?>><?php echo esc_html( $label ); ?></option>
				                <?php endforeach; ?>
			                </select>
			                <input type="text" class="bpajg-condition-values" name="bpajg-condition-values[]" value="<?php echo esc_attr( $condition['value'] );?>"/>
	                        <span class="bpajg-remove-condition">x</span>
	                    </div>
					<?php endforeach; ?>
                <?php else: ?>
		            <div class="bpajg-attached-condition">
		                <select name="bpajg-available-conditions[]">
			                <option value=""><?php _e( '-- Select condition --', 'buddypress-auto-join-groups' ); ?></option>
		                    <optgroup label="<?php _e( 'Xprofile Fields', 'buddypress-auto-join-groups' ); ?>">
		                    <?php foreach ( $fields as $field_id => $name ) : ?>
		                        <option value="xprofile_<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html( $name ); ?></option>
		                    <?php endforeach; ?>
		                    </optgroup>
                            <optgroup label="<?php _e( 'Roles', 'buddypress-auto-join-groups' ); ?>">
                                <option value="role"><?php _e( 'Role', 'buddypress-auto-join-groups' ); ?></option>
                            </optgroup>
			                <optgroup label="<?php _e( 'Member Types(Profile Types)', 'buddypress-auto-join-groups' ); ?>">
				                <option value="member_type"><?php _e( 'Member Type', 'buddypress-auto-join-groups' ); ?></option>
			                </optgroup>
                            <optgroup label="<?php _e( 'Core Fields', 'buddypress-auto-join-groups' ); ?>">
                                <option value="core_user_email"><?php _e( 'User Email', 'buddypress-auto-join-groups' ); ?></option>
                            </optgroup>
		                </select>
		                <select name="bpajg-condition-operators[]">
                            <option value=""><?php _e( '-- Select operator --', 'buddypress-auto-join-groups' ); ?></option>
			                <?php foreach ( $this->get_conditions_operators() as $op => $label ) : ?>
				                <option value="<?php echo esc_attr( $op ); ?>"><?php echo esc_html( $label ); ?></option>
			                <?php endforeach; ?>
		                </select>
		                <input type="text" class="bpajg-condition-values" name="bpajg-condition-values[]" placeholder="<?php _e( 'comma separated values in case of multiple.', 'buddypress-auto-join-groups' ); ?>" />
                        <span class="bpajg-remove-condition">x</span>
		            </div>
                <?php endif; ?>
            </div>
		<button id="bpajg-add-new-condition" class="button"><?php _e( 'Add New', 'buddypress-auto-join-groups' ); ?></button>
        <ul class="bpajg-description">
            <li><?php echo sprintf( '<b>%s :</b> %s.', __( 'Global List', 'buddypress-auto-join-groups' ), __( 'Leave the conditions to initial state and the groups from these list will always will added', 'buddypress-auto-join-groups' ) )?></li>
            <li><?php echo sprintf( '<b>%s :</b> %s <a href="%s" target="_blank">check failure condition</a>', __( 'Conditional List.', 'buddypress-auto-join-groups' ), __( 'Define the conditions and the groups from these list will be added if user meets the conditions.', 'buddypress-auto-join-groups' ), esc_url( 'https://buddydev.com/docs/buddypress-auto-join-groups/understanding-situations-where-the-plugin-may-not-function-as-expected-2/' ) )?></li>
        <?php
    }

	/**
	 * Render sync existing users button
	 *
	 * @param \WP_Post $post Post object.
	 */
    public function render_list_sync_users_button( $post ) {
        $disabled = $post->post_status == 'publish' ? false : true;

        $message = $disabled ? __( 'To enable this action, Please publish the list.', 'buddypress-auto-join-groups' ) : __( "Users matching the conditions from this list(saved conditions) will be added to the specified groups.", 'buddypress-auto-join-groups' );
		?>

	    <div class="bpajg-sync-users-section">

            <ul id="bpajg-sync-status" class="bpajg-clearfix">
                <li><?php _e( 'Total users: ', 'buddypress-auto-join-groups' ) ?><span id="bpajg-total"><?php echo count( get_users( array( 'fields' => 'ID' ) ) ) ?></span></li>
                <li><?php _e( 'Processed: ', 'buddypress-auto-join-groups' ) ?><span id="bpajg-processed"></span></li>
                <li><?php _e( 'Skipped: ', 'buddypress-auto-join-groups' ) ?><span id="bpajg-skipped"></span></li>
                <li><?php _e( 'Remaining: ', 'buddypress-auto-join-groups' ) ?><span id="bpajg-remaining"></span></li>
            </ul>

		    <p>
                <button class="button bpajg-sync-users" data-list-id="<?php echo $post->ID; ?>" data-nonce="<?php echo wp_create_nonce( 'bpajg-sync-users' ); ?>" <?php disabled( $disabled, true ); ?>><?php esc_html_e( 'Sync Users', 'buddypress-auto-join-groups' ); ?><span class="loading"><img src="<?php echo admin_url( 'images/loading.gif' ); ?>" /></span></button>
            </p>
		    <p class="bpajg-description"><?php echo $message; ?></p>
	    </div>
		<?php
    }

	/**
	 * Get available operators
	 *
	 * @return array
	 */
	private function get_conditions_operators() {
		return array(
			'='           => __( 'Equal to', 'buddypress-auto-join-groups' ),
			'!='          => __( 'Not equal to', 'buddypress-auto-join-groups' ),
			'IN'          => __( 'In', 'buddypress-auto-join-groups' ),
			'NOT IN'      => __( 'Not in', 'buddypress-auto-join-groups' ),
			'starts_with' => __( 'Starts With', 'buddypress-auto-join-groups' ),
			'ends_with'   => __( 'Ends With', 'buddypress-auto-join-groups' ),
		);
	}

	/**
     * Add tab to BuddyBoss group tabs list.
	 *
     * @param array $tabs tabs array.
	 *
	 * @return mixed
	 */
	public function bb_add_admin_tab( $tabs ) {
		$tabs[] = array(
			'href'  => esc_url( admin_url( 'edit.php?post_type=' . bpajg_get_post_type() ) ),
			'name'  => __( 'Auto Lists', 'buddypress-auto-join-groups' ),
			'class' => 'bp-group-auto-lists',
		);

		return $tabs;
	}

	/**
	 * Highlights the submenu item using WordPress native styles.
	 *
	 * @param string $parent_file The filename of the parent menu.
	 *
	 * @return string $parent_file The filename of the parent menu.
	 */
	public function bpp_set_platform_tab_submenu_active( $parent_file ) {

		if ( $this->is_buddyboss() && function_exists( 'get_current_screen' ) && get_current_screen()->post_type == bpajg_get_post_type() ) {
			$parent_file = 'buddyboss-platform';
		}

		return $parent_file;
	}

	/**
	 * Added Navigation tab on top of the page BuddyBoss > Groups > Auto Lists
	 */
	public function bb_show_groups_tabs() {

		if ( $this->is_buddyboss() && function_exists( 'get_current_screen' ) && get_current_screen()->post_type == bpajg_get_post_type() ) {
			?>
            <div class="wrap">
                <h2 class="nav-tab-wrapper"><?php bp_core_admin_groups_tabs( __( 'Auto Lists', 'buddypress-auto-join-groups' ) ); ?></h2>
            </div>
			<?php
		}
	}

	/**
     * is it BuddyBoss platform.
     *
	 * @return bool
	 */
	private function is_buddyboss() {
		return defined( 'BP_PLATFORM_VERSION' );
	}
}