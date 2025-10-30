<?php
/**
 * This file is used to include the class which registers Reviews CPT in WordPress.
 *
 * @package RatingsReviewsFeedback\Admin\Reviews
 */

namespace ns_bzw_ld_course_review{

	/**
	 * This will create custom post type called Course feedbacks to handle feedbacks of course.
	 */
	class Course_Feedback_CPT {

		/**
		 * CPT Slug
		 *
		 * @var string
		 */
		public $cpt = 'bzw_course_feedback';
		/**
		 * Fields shown in metabox.
		 *
		 * @var array
		 */
		public $meta_box_feedback = array();
		/**
		 * Dunno.
		 *
		 * @var array
		 */
		public $meta_box_posts = array();
		/**
		 * Registered Settings Tabs
		 *
		 * @var array
		 */
		public $registered_tabs = array();
		/**
		 * Instance of this class.
		 *
		 * @since    1.0.0
		 *
		 * @var object
		 */
		protected static $instance = null;
		/**
		 * Constructor for the class.
		 * Used to initialize all the hooks in the class.
		 */
		public function __construct() {

			global $post;
			// registering cpt of course feedback.
			\bzw_add_hook( 'init', 'create_post_type', $this, array( 'priority' => 11 ) );
			// adding menu on dashboard.
			\bzw_add_hook( 'admin_menu', 'real_admin_menu', $this );
			// removing add media button from editor.
			\bzw_add_hook( 'admin_head', 'remove_add_media_button', $this );

			// adding meta box for feedback details.
			\bzw_add_hook( 'add_meta_boxes', 'add_meta_boxes', $this );

			// for saving meta box values.
			\bzw_add_hook( 'save_post', 'save_meta_boxes', $this, array( 'num_args' => 3 ) );

			// for setting default values that we are going to use on feedback cpt.
			\bzw_add_hook( 'admin_init', 'setting_default_values', $this );
			// adding new custom columns i.e assigned course and rating.
			\bzw_add_hook( 'manage_edit-' . $this->cpt . '_columns', 'add_column_feedback_course', $this, array( 'num_args' => 1 ) );

			// show the related data on table for custom columns.
			\bzw_add_hook( 'manage_' . $this->cpt . '_posts_custom_column', 'show_column_feedback_course', $this, array( 'num_args' => 2 ) );

			// add author role column
			\bzw_add_hook( 'manage_edit-' . $this->cpt . '_columns', 'add_column_user_role', $this, array( 'num_args' => 1 ) );

			// show the related data on table for author columns.
			\bzw_add_hook( 'manage_' . $this->cpt . '_posts_custom_column', 'show_column_user_role', $this, array( 'num_args' => 2 ) );

			
			\bzw_add_hook( 'manage_edit-' . $this->cpt . '_columns', 'add_column_user_school', $this, array( 'num_args' => 1 ) );

			
			\bzw_add_hook( 'manage_' . $this->cpt . '_posts_custom_column', 'show_column_user_school', $this, array( 'num_args' => 2 ) );

			// filter by role.
			\bzw_add_hook( 'parse_query', 'filter_feedbacks_by_role', $this );

			\bzw_add_hook( 'restrict_manage_posts', 'add_filter_by_role_dropdown', $this, array( 'priority' => 10  , 'num_args' => 2) );

			\bzw_add_hook( 'page_row_actions', 'remove_row_actions', $this );
			\bzw_add_hook( 'post_row_actions', 'remove_row_actions', $this );

			\bzw_add_hook( 'do_meta_boxes', 'remove_meta_boxes', $this );

			\bzw_add_hook( 'manage_posts_columns', 'hide_checkbox_for_bzw_course_feedback', $this , array('type' => 'filter') );

			//remove post lock check
			\bzw_add_hook('wp_check_post_lock_window', 'remove_post_lock_window', $this );
			
			\bzw_add_hook( 'bulk_actions-edit-' . $this->cpt , 'remove_bulk_actions', $this );

			\bzw_add_hook( 'admin_head', 'custom_admin_css_course_feedback', $this );

	
			// making sortable column i.e course.
			\bzw_add_hook(
				'manage_edit-' . $this->cpt . '_sortable_columns',
				'feedback_sortable_columns',
				$this,
				array(
					'type'     => 'filter',
					'priority' => 10,
					'num_args' => 1,
				)
			);
			// adding meta to sort.
			\bzw_add_hook(
				'request',
				'feedback_sortable_columns_order_by',
				$this,
				array(
					'type'     => 'filter',
					'priority' => 10,
					'num_args' => 1,
				)
			);

			// changing the query to show only of specific course.
			\bzw_add_hook(
				'pre_get_posts',
				'show_specific_course_feedback',
				$this,
				array(
					'type'     => 'filter',
					'priority' => 10,
					'num_args' => 1,
				)
			);
			// adding new field for filter course wise.
			\bzw_add_hook( 'restrict_manage_posts', 'add_filter_coursewise', $this, array( 'num_args' => 2 ) );
			// removing column count for instructor.
			\bzw_add_hook(
				'views_edit-' . $this->cpt,
				'remove_column_count',
				$this,
				array(
					'type'     => 'filter',
					'priority' => 10,
					'num_args' => 1,
				)
			);

			// date column hooks
			
			\bzw_add_hook(
				'manage_edit-' . $this->cpt . '_columns',
				'remove_date_column',
				$this,
				array(
					'type' => 'filter',
				)
			);
			\bzw_add_hook(
				'manage_edit-' . $this->cpt . '_columns',
				'add_date_column',
				$this,
				array(
					'type' => 'filter',
				)
			);
			\bzw_add_hook(
				'manage_' . $this->cpt . '_posts_custom_column',
				'populate_date_column',
				$this,
				array(
					'type'     => 'action',
					'priority' => 10,
					'num_args' => 2,
				)
			);
			\bzw_add_hook(
				'manage_edit-' . $this->cpt . '_sortable_columns',
				'make_date_column_sortable',
				$this,
				array(
					'type' => 'filter',
				)
			);

			bzw_add_hook( 'views_edit-' . $this->cpt , 'remove_status_header_menu', $this, array( 'num_args' => 1 ) );			

		}


		/**
		 * Returns an instance of this class.
		 *
		 * @since     1.0.0
		 *
		 * @return object A single instance of this class.
		 */
		public static function get_instance() {
			// If the single instance hasn't been set, set it now.
			if ( null === self::$instance ) {
				self::$instance = new self();
			}

			return self::$instance;
		}

		public function custom_admin_css_course_feedback() {
			echo '<style>	
				.post-type-bzw_course_feedback	#post-body-content {
					width: 100%;
					min-width: 463px;
					float: left;
					display: none;
				}
			</style>';
		}

		/**
		 * Add the dropdown filter for author role.
		 *
		 * @param string $post_type The post type to which the filter should be added.
		 * @param string $which     The position where the filter should be displayed (e.g., 'top').
		 *
		 * @return void
		 */
		public function add_filter_by_role_dropdown($post_type, $which) {
			if ($post_type === 'bzw_course_feedback' && $which === 'top') {
				$selected_role = isset($_GET['author_role']) ? sanitize_text_field($_GET['author_role']) : '';
				?>
				
				<select name="author_role" id="author_role">
					<option value=""><?php _e('All Roles', 'bzw_ld_course_review')?></option>
					<option value="teacher" <?php selected($selected_role, 'teacher'); ?>><?php _e('Teacher', 'bzw_ld_course_review')?></option>
					<option value="student" <?php selected($selected_role, 'student'); ?>><?php _e('Student', 'bzw_ld_course_review')?></option>
				</select>
				<?php
			}
		}

		/**
		 * Filter feedbacks by author role based on the selected role in the dropdown.
		 *
		 * @param WP_Query $query The main WordPress query object.
		 *
		 * @return void
		 */
		public function filter_feedbacks_by_role($query) {
			if (!is_admin() || !$query->is_main_query()) {
				return;
			}

			if ($query->get('post_type') === 'bzw_course_feedback') {
				$selected_role = isset($_GET['author_role']) ? sanitize_text_field($_GET['author_role']) : '';

				if (!empty($selected_role)) {
					$author_roles = array();

					if ($selected_role === 'teacher') {
						$author_roles = array('teacher');
					} elseif ($selected_role === 'student') {
						$author_roles = array('student', 'bzw-student');
					}

					$author_ids = get_users(array('role__in' => $author_roles, 'fields' => 'ID'));
					$query->set('author__in', $author_ids);
				}
			}
		}

		/**
		 * Remove row actions (Edit, Quick Edit, Trash, View) for a specific post type.
		 *
		 * @param array $actions The current row actions.
		 * @return array The modified row actions.
		 */
		public function remove_row_actions($actions) {
			global $post;

			if ($post->post_type == 'bzw_course_feedback' ) {

				if( ! current_user_can('administrator') ){
					// Remove Edit, Quick Edit, Trash, and View
					unset($actions['edit']);
					unset($actions['inline hide-if-no-js']);
					unset($actions['trash']);
					unset($actions['view']);
				}

				if( current_user_can('administrator') ){
				 // Add 'Delete Permanently' action
				 	$actions['delete'] = '<a href="'.get_delete_post_link($post->ID, '', true).'" onclick="return confirm(\'Are you sure you want to delete this item permanently?\')">Delete Permanently</a>';
				}
				return $actions;
			}

			return $actions;
		}

		/**
		 * Remove quick actions (Edit, Quick Edit, Trash, View) for a specific post type.
		 *
		 * @param array $actions The current row actions.
		 * @return array The modified row actions.
		 */
		public function remove_bulk_actions( $actions ){
			global $post;
			if ($post->post_type == 'bzw_course_feedback' && ! current_user_can('administrator') ){
				return array();
			}		
		}

		/**
		 * Remove checkbox for feedback post type.
		 *
		 * @param array $actions The current row actions.
		 * @return array The modified row actions.
		 */
		public function hide_checkbox_for_bzw_course_feedback($columns) {
			if(get_post_type() == 'bzw_course_feedback' && ! current_user_can('administrator')) {
				unset($columns['cb']);
			}
			return $columns;
		}

		/**
		 * Prevents the "User is currently editing" notification from being displayed for a specific post type.
		 *
		 * @param int $user_id The ID of the user who is currently editing the post.
		 * @param int $post_id The ID of the post.
		 * @return mixed Returns false if the post type is 'bzw_course_feedback', otherwise returns the user ID.
		 */
		public function remove_post_lock_window($interval) {
			global $post;		
			if ($post->post_type == 'bzw_course_feedback') {
				return false;
			}
		}

		/**
		 * This will remove the posts count for instructor.
		 *
		 * @param string $views [contains count].
		 *
		 * @return string $views [after removing count]
		 */
		public function remove_column_count( $views ) {
			if ( function_exists( 'bzw_is_instructor' ) && bzw_is_instructor() && ! empty( $views ) ) {
				foreach ( $views as $key => $value ) {
					if ( 'mine' === $key ) {
						unset( $views[ $key ] );
						continue;
					}
					$start_pos = strpos( $value, '<span' );
					$end_pos   = strpos( $value, '</a>' );

					$views[ $key ] = substr_replace( $value, '', $start_pos, ( $end_pos - $start_pos ) );
				}
			}

			return $views;
		}
		/**
		 * [Adding new select field to show all courses].
		 *
		 * @param string $post_type [post_type].
		 * @param string $which     [place eg: top].
		 */
		public function add_filter_coursewise( $post_type, $which ) {
			if ( $post_type === $this->cpt && 'top' === $which ) {
				$all_courses = \rrf_get_all_courses();
				$selected    = rrf_check_if_post_set( $_GET, 'bzw_feedback_course_id' );//phpcs:ignore
				/* translators: %s : Course Label*/
				$default_label = sprintf( __( '--- Select %s ---', 'bzw_ld_course_review' ), rrf_get_course_label() ); ?>
				<select name="bzw_feedback_course_id">
					<option value="0"><?php echo esc_html( $default_label ); ?></option>;
					<?php
					foreach ( $all_courses as $course ) {
						echo sprintf( '<option value="%1$d" %2$s>%3$s</option>', esc_attr( $course->ID ), selected( $selected, $course->ID ), esc_html( $course->post_title ) );// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
					?>
				</select>
				<?php
			}
		}
		/**
		 * Adding columns on custom post type page i.e course.
		 *
		 * @param array $columns [array of columns].
		 *
		 * @return array $columns [array of columns]
		 */
		public function feedback_sortable_columns( $columns ) {
			$columns[ $this->cpt . '_feedback_course' ] = $this->cpt . '_feedback_course';

			return apply_filters( 'bzw_course_feedback_cpt_columns', $columns );
		}
		/**
		 * To sort the reviews table according to course and rating.
		 *
		 * @param WP_Query Object $request [current request].
		 *
		 * @return WP_Query Object $request
		 */
		public function feedback_sortable_columns_order_by( $request ) {
			if ( ! isset( $request['post_type'] ) ) {
				return $request;
			}
			if ( $request['post_type'] !== $this->cpt . '_feedback' ) {
				return $request;
			}

			if ( isset( $request['orderby'] ) ) {
				if ( $request['orderby'] === $this->cpt . '_feedback_course' ) {
					$request = array_merge(
						$request,
						array(
							'meta_key' => $this->cpt . '_feedback_on_course',//phpcs:ignore
							'orderby'  => 'meta_value_num',
						)
					);
				}
			}

			return $request;
		}

		/**
		 * Showing course name with link on feedback wp_table.
		 *
		 * @param string $column  [column name].
		 * @param int    $post_id [post id].
		 */
		public function show_column_feedback_course( $column, $post_id ) {
			if ( $this->cpt . '_feedback_course' === $column ) {
				$reviewed_post_id = get_post_meta( $post_id, $this->cpt . '_feedback_on_course', true );
				if ( ! empty( $reviewed_post_id ) ) {
					$reviewed_post = get_post( $reviewed_post_id );
					if ( ! is_null( $reviewed_post ) ) {
						$permalink     = get_permalink( $reviewed_post_id );
						echo sprintf( '<a target="_blank" href="%1$s">%2$s</a>', esc_url( $permalink ), esc_html( $reviewed_post->post_title ) );// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					} else {
						echo sprintf( '<i>%s</i>', __( '(Course Deleted/Removed)', 'bzw_ld_course_review' ) );// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
				} else {
					echo esc_html__( 'Not Assigned', 'bzw_ld_course_review' );
				}
			}
		}

		/**
		 * Adding column to show associated course.
		 *
		 * @param array $columns [contains list of columns].
		 *
		 * @return array $columns [contains list of columns]
		 *
		 * @version 1.0.0
		 */
		public function add_column_user_role($columns) {
			$columns['user_role'] = __('User role','bzw_ld_course_review');
			return $columns;
		}

		/**
		 * Showing course name with link on feedback wp_table.
		 *
		 * @param string $column  [column name].
		 * @param int    $post_id [post id].
		 */
		public function show_column_user_role( $column, $post_id ) {
			if ($column === 'user_role') {
				$author_id = get_post_field('post_author', $post_id);
				$author = get_userdata($author_id);
				if ($author) {
					$roles = $author->roles;

					// Remove the role "bbp_participant" if it exists
					$roles = array_diff($roles, ['bbp_participant']);
		
					$displayed_role = '';
					if (in_array('bzw-student', $roles) || in_array('student', $roles)) {
						$displayed_role = __('Student','bzw_ld_course_review');
					} elseif (in_array('teacher', $roles)) {
						$displayed_role = __('Teacher','bzw_ld_course_review');
					} else {
						// Display the first role if none of the above conditions match
						$displayed_role = reset($roles);
					}
		
					echo esc_html($displayed_role);
				}
			}
		}

		/**
		 * Adding column to show associated course.
		 *
		 * @param array $columns [contains list of columns].
		 *
		 * @return array $columns [contains list of columns]
		 *
		 * @version 1.0.0
		 */
		public function add_column_user_school($columns) {
			$columns['user_school'] = __('School','bzw_ld_course_review');
			return $columns;
		}

		/**
		 * Remove the original date column for 'bzw_course_feedback' post type
		 *
		 * @param array $columns  [WordPress table columns].
		 * @return array $columns [Modified WordPress table columns].
		 */
		public function remove_date_column($columns) {
			if(get_post_type() == 'bzw_course_feedback') {
				unset($columns['date']);
			}
			return $columns;
		}

		/**
		 * Add the new date column at the third position for 'bzw_course_feedback' post type
		 *
		 * @param array $columns  [WordPress table columns].
		 * @return array $new_columns [Modified WordPress table columns with new date column].
		 */
		public function add_date_column($columns) {
			if(get_post_type() == 'bzw_course_feedback') {
				$new_columns = array();
				$index = 0;

				// Insert each column to the new columns array
				// and add the submission_date column at the third position
				foreach($columns as $key => $value) {
					if($index == 2) {
						$new_columns['submission_date'] =  __( 'Submission Date', 'bzw_ld_course_review' );
					}
					$new_columns[$key] = $value;
					$index++;
				}

				return $new_columns;
			}
			return $columns;
		}

		/**
		 * Populate the new date column with post date for 'bzw_course_feedback' post type
		 *
		 * @param string $column_name [Name of the column].
		 * @param int    $post_id     [Post ID].
		 */

		public function populate_date_column($column_name, $post_id) {
			if(get_post_type($post_id) == 'bzw_course_feedback' && $column_name == 'submission_date') {
				$post = get_post($post_id);
				echo date('Y/m/d \a\t g:i a', strtotime($post->post_date));
			}
		}

		/**
		 * Render submission date meta boxes 'bzw_course_feedback' post type
		 *
		 * @param int    $post_id     [Post ID].
		 */

		 public function render_submission_date_meta_boxes( $post) {
					
			echo date('Y/m/d \a\t g:i a', strtotime($post->post_date));
			
		}
	
		/**
		 * Make the new date column sortable for 'bzw_course_feedback' post type
		 *
		 * @param array $columns  [WordPress table columns].
		 * @return array $columns [Modified WordPress table columns with sortable date column].
		 */

		public function make_date_column_sortable($columns) {
			if(get_post_type() == 'bzw_course_feedback') {
				$columns['submission_date'] = 'date';
			}
			return $columns;
		}

		public function remove_status_header_menu($views){
			__return_empty_array();
		}

		/**
		 * Showing course name with link on feedback wp_table.
		 *
		 * @param string $column  [column name].
		 * @param int    $post_id [post id].
		 */
		public function show_column_user_school( $column, $post_id ) {
			if ($column === 'user_school') {
				$author_id = get_post_field('post_author', $post_id);

				$ecole = get_school_details($author_id)[0]['school_name'];

				echo esc_html($ecole);

			}
		}
		
		/**
		 * Adding column to show associated course.
		 *
		 * @param array $columns [contains list of columns].
		 *
		 * @return array $columns [contains list of columns]
		 *
		 * @version 1.0.0
		 */
		public function add_column_feedback_course( $columns ) {
			$columns[ $this->cpt . '_feedback_course' ] = rrf_get_course_label();

			return apply_filters( 'bzw_course_feedback_add_remove_columns', $columns );
		}

		/**
		 * Setting default values which will get displayed on meta field.
		 */
		public function setting_default_values() {
			$all_courses = \rrf_get_all_courses();
			$post_array  = array( '' => '--- ' . __( 'Select', 'bzw_ld_course_review' ) . rrf_get_course_label() . ' ---' );
			foreach ( $all_courses as $course ) {
				$post_array[ $course->ID ] = $course->post_title;
			}
			$fields                  = array(
				array(
					'name'     => rrf_get_course_label(),
					'desc'     => '',
					'id'       => $this->cpt . '_feedback_on_course',
					'type'     => 'select',
					'options'  => $post_array,
					'disabled' => true,
				),
			);
			$fields                  = apply_filters( 'bzw_course_feedback_meta_fields', $fields );
			$this->meta_box_feedback = $fields;
			$this->meta_box_posts    = array();
			$tabs                    = array(
				array(
					'slug'          => '',
					'title'         => __( 'General', 'bzw_ld_course_review' ),
					'template_path' => plugin_dir_path( __FILE__ ) . 'templates/feedback-general-setting.php',
				),
				
				/* array(
					'slug'          => 'email-setting',
					'title'         => __( 'Email template', 'bzw_ld_course_review' ),
					'template_path' => plugin_dir_path( __FILE__ ) . 'templates/feedback-email-setting.php',
				),
				array(
					'slug'          => 'bzw-crr-promotion',
					'title'         => __( 'Other Extensions', 'bzw_ld_course_review' ),
					'template_path' => plugin_dir_path( __FILE__ ) . 'templates/other-extensions.php',
				), */
			
			);
			$tabs                    = apply_filters( 'bzw_course_feedback_setting_tabs', $tabs );
			$this->registered_tabs   = $tabs;
		}

		/**
		 * Saving meta box values.
		 *
		 * @param int    $post_id [post id].
		 * @param object $post    [post object].
		 */
		public function save_meta_boxes( $post_id, $post ) {
			if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
				return;
			} // do nothing special if autosaving
			if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
				return;
			} // do nothing special if ajax

			if ( ! current_user_can( 'edit_bzw_course_feedbacks', $post_id ) ) {
				return;
			} // do nothing special if user does not have permissions
            // phpcs:disable
            if (! isset($_POST['_wpnonce']) || $post->post_type != $this->cpt) {
                return;
            }
            // phpcs:enable
			// update meta if changed, delete it if not set or blank.
			$types = array( 'meta_box_posts', 'meta_box_feedback' ); // $this->meta_box_posts, $this->meta_box_feedback
			foreach ( $types as $type ) {
				$my_type = $this->$type; // $this->meta_box_posts, $this->meta_box_feedback
				rrf_save_meta_field_val( $post_id, $my_type );
			}
		}

		/**
		 * Adding user feedback and feedback details metabox on feedback page.
		 */
		public function add_meta_boxes() {
			/* translators: %s: Course Title*/

			add_meta_box( 'bzw_user_feedback', get_the_title(), array( &$this, 'show_user_feedback' ), $this->cpt, 'normal', 'high', array( 'type' => 'meta_box_feedback' ) );

			add_meta_box( 'bzw_course_feedback_details', __( 'Feedback details', 'bzw_ld_course_review' ), array( &$this, 'render_meta_boxes' ), $this->cpt, 'side', 'high', array( 'type' => 'meta_box_feedback' ) );

			add_meta_box( 'bzw_course_feedback_submission_date', __( 'Submission Date', 'bzw_ld_course_review' ), array( &$this, 'render_submission_date_meta_boxes' ), $this->cpt, 'side', 'high', array( 'type' => 'meta_box_feedback' ) );

			add_meta_box( 'bzw_course_feedback__user_details', __( 'User details', 'bzw_ld_course_review' ), array( &$this, 'render_user_details_meta_boxes' ), $this->cpt, 'normal', 'high', array( 'type' => 'meta_box_feedback' ) );
		}

		public function render_user_details_meta_boxes($post_id) {

			$author_id = get_post_field('post_author', $post_id);
			$author = get_userdata($author_id);
			if ($author) {
				$roles = $author->roles;

				// Remove the role "bbp_participant" if it exists
				$roles = array_diff($roles, ['bbp_participant']);
	
				$displayed_role = '';
				if (in_array('bzw-student', $roles) || in_array('student', $roles)) {
					$displayed_role = __('Student','bzw_ld_course_review');
				} elseif (in_array('teacher', $roles)) {
					$displayed_role = __('Teacher','bzw_ld_course_review');
				} else {
					// Display the first role if none of the above conditions match
					$displayed_role = reset($roles);
				}

				
				$first_name = $author->first_name;
				$last_name = $author->last_name;
				$full_name = $first_name . ' ' . $last_name;
				$email = $author->user_email;

				$username = $author->user_login;

				$ecole = get_school_details($author_id)[0]['school_name'];
				$classe = get_school_details($author_id)[0]['classe_name'];
				$year = get_school_details($author_id)[0]['school_year'];

				$role = $displayed_role;

				$classes = array();
				$classes_count = count(get_school_details($author_id));

				if($classes_count > 0) {
					for ($i=0; $i < $classes_count ; $i++) { 
						$classes[] = get_school_details($author_id)[$i]['classe_name'];
					}
				}

				$classe = '';
				if(count($classes) > 1) {
					$classe = implode(' - ', $classes);
				} else if(count($classes) == 1) {
					$classe = $classes[0];
				}
			
				$translated_labels = array(
					'username' => __('Username', 'bzw_ld_course_review'),
					'full_name' => __('Full Name', 'bzw_ld_course_review'),
					'role' => __('Role', 'bzw_ld_course_review'),
					'email' => __('Email', 'bzw_ld_course_review'),
					'school' => __('School', 'bzw_ld_course_review'),
					'classes' => __('Classes', 'bzw_ld_course_review'),
					'year' => __('Year', 'bzw_ld_course_review'),
				);
				
				$user_data = array(
					'username' => $username,
					'full_name' => $full_name,
					'role' => $role,
					'email' => $email,
					'school' => $ecole,
					'classes' => $classe,
					'year' => $year,
				);
				
				echo '<table class="wp-list-table widefat fixed striped">';
				echo '<tbody>';
				foreach ($user_data as $key => $value) {
					$label = $translated_labels[$key]; // Get the translated label for the key
				
					echo '<tr>';
					echo '<td>' . esc_html($label) . '</td>'; // Display the translated label
					echo '<td>' . esc_html($value) . '</td>'; // Display the value
					echo '</tr>';
				}
				echo '</tbody>';
				echo '</table>';
				
			
				// Add some CSS for table styles
				echo '<style>';
				echo '.wp-list-table { border: 1px solid #ccd0d4; }';
				echo '.wp-list-table th, .wp-list-table td { border: 1px solid #ccd0d4; padding: 10px; }';
				echo '.wp-list-table th { background-color: #f7f7f7; }';
				echo '.wp-list-table tbody tr:nth-child(even) { background-color: #f9f9f9; }';
				echo '</style>';

			}
		}
		
		
		/**
		 * Callback function to show user feedback.
		 *
		 * @param object $post [post object].
		 */
		public function show_user_feedback( $post ) {
			echo '<div>
				<h4>' . esc_html__( 'Feedback Message', 'bzw_ld_course_review' ) . '</h4>' .
				'<p>' . esc_html( nl2br( $post->post_content ) ) . '</p>
            </div>';

			$media = get_attached_media( 'image', $post->ID );
			if ( ! empty( $media ) ) {
				echo '<div><h4>' . esc_html__( 'Uploaded Images', 'bzw_ld_course_review' ) . '</h4>';
				foreach ( $media as $id => $obj ) {
					echo '<div class="attachment-preview thumbnail"><a href="' . esc_attr( wp_get_attachment_url( $id ) ) . '" download>' . wp_get_attachment_image( $id, 'thumbnail' ) . '</a></div>';
				}
				echo '</div>';
				$custom_css = '
					.attachment-preview.thumbnail {
						position: relative;
						box-shadow: inset 0 0 15px rgba(0,0,0,.1), inset 0 0 0 1px rgba(0,0,0,.05);
						background: #eee;
						cursor: pointer;
						display: inline-block;
						margin: 0 5px;
					}
					.attachment-preview.thumbnail:before {
						padding-top: 0;
					}';
				wp_register_style( 'image-preview-css', false );
				wp_enqueue_style( 'image-preview-css' );
				wp_add_inline_style( 'image-preview-css', $custom_css );
			}
		}

		/**
		 * Callback function to remove all metaboxes.
		 *
		 * @param object $post [post object].
		 *
		 */
		public function remove_meta_boxes($post) {
			// Check if we're editing the 'bzw_course_feedback' post type
			global $post;
			if ('bzw_course_feedback' == $post->post_type) {
				// Remove the 'submitdiv' metabox (publish, update)
				remove_meta_box('submitdiv', 'bzw_course_feedback', 'side');
		
				// Remove your custom metabox 'bzw-hide-title'
				remove_meta_box('bzw-hide-title', 'bzw_course_feedback', 'side');
			}
		}
				

		/**
		 * Callback function of Feedback details.
		 *
		 * @param object $post [post object].
		 * @param array  $args [contains field details of meta i.e  meta_box_feedback attribute].
		 */
		public function render_meta_boxes( $post, $args ) {
			$my_args = $args['args'];
			$fields  = $this->{$my_args['type']}; // $this->meta_box_posts, $this->meta_box_feedback
			echo '<table class="form-table">';
			foreach ( $fields as $field ) {
				$meta = get_post_meta( $post->ID, $field['id'], true );
				echo '<tr>' .
					'<th style="width:30%"><label for="' . esc_attr( $field['id'] ) . '">' . esc_html( $field['name'] ) . '</label></th>' ,
				'<td>';
				switch ( $field['type'] ) {
					case 'text':
						if ( $field['id'] === $this->cpt . '_review_rating' ) {
							?>
							<input name="<?php echo esc_attr( $field['id'] ); ?>" data-id="input-<?php echo esc_attr( $field['id'] ); ?>-xs" class="rating rating-loading" value="<?php echo floatval( $meta ); ?>" data-min="0" data-max="5" data-step="1" data-size="xxs" data-show-clear="false" data-show-caption="false" data-readonly="true" data-theme="krajee-fa">
							<?php
						} else {
							?>
							<input type="text" name="<?php echo esc_attr( $field['id'] ); ?>=" id="<?php echo esc_attr( $field['id'] ); ?>" value="<?php echo esc_attr( $meta ? $meta : $field['default'] ); ?>" size="30" style="width:97%" <?php echo( ! $field['disabled'] ? '' : 'disabled="disabled"' ); ?>/>
							<?php
						}
						break;
					case 'textarea':
						?>
						<textarea name="<?php echo esc_attr( $field['id'] ); ?>" id="<?php echo esc_attr( $field['id'] ); ?>" cols="60" rows="4" style="width:97%" <?php echo( ! $field['disabled'] ? '' : 'disabled="disabled"' ); ?>> <?php echo esc_html( $meta ? $meta : $field['default'] ); ?></textarea>
						<?php
						break;
					case 'select':
						if ( $field['disabled'] ) {
							$temp_post = get_post( $meta );
							if ( ! $temp_post ) {
								break;
							}
							echo '<a href="' . esc_attr( get_edit_post_link( $temp_post->ID ) ) . '" target="_blank">' . esc_html( $temp_post->post_title ) . '</a>';
							break;
						}
						echo '<select name="' . esc_attr( $field['id'] ) . '" id="' . esc_attr( $field['id'] ) . '">';
						foreach ( $field['options'] as $value => $label ) {
							echo '<option value="' . esc_attr( $value ) . '" ' . ( $meta === $value ? ' selected="selected"' : '' ) . '>' . esc_html( $label ) . '</option>';
						}
						echo '</select>';
						break;
					case 'checkbox':
						echo '<input value="1" type="checkbox" name="' . esc_attr( $field['id'] ) . '" id="' . esc_attr( $field['id'] ) . '"' . ( $meta ? ' checked="checked"' : '' ) . ' ' . ( ! $field['disabled'] ? '' : 'disabled="disabled"' ) . '/>';
						break;
				}
				echo '<div style="padding-top:5px;"><small>' . esc_html( $field['desc'] ) . '</small></div>';
				echo '</td></tr>';
			}
			echo '</table>';
		}

		/**
		 * Removing add media button.
		 */
		public function remove_add_media_button() {
			global $post;
			if ( ! empty( $post ) && $post->post_type === $this->cpt ) {
				remove_action( 'media_buttons', 'media_buttons' );
			}
		}

		/**
		 * Registering feedback CPT.
		 */
		public function create_post_type() {
			$ld_course    = rrf_get_course_label();
			$ld_courses   = rrf_get_course_label( 'courses' );
			$create_posts = false;
			if ( is_multisite() ) {
				$create_posts = 'do_not_allow';
			}
			$args = array(
				'label'               => $ld_course . __( ' Feedback', 'bzw_ld_course_review' ),
				'description'         => $ld_course . __( ' Feedback of LD Courses', 'bzw_ld_course_review' ),
				// 'public' => false,
				'exclude_from_search' => true,
				'publicly_queryable'  => false,
				'show_in_nav_menus'   => false,
				'show_ui'             => true,
				'show_in_menu'        => 'bzw_course_feedback',
				'menu_position'       => 25,
				'can_export'          => true,
				'show_in_admin_bar'   => false,
				'has_archive'         => false,
				'rewrite'             => true,
				'menu_icon'           => 'dashicons dashicons-format-chat',
				'capability_type'     => 'bzw_course_feedback',
				'capabilities'        => array(
					'create_posts' => $create_posts, // Removes support for the "Add New" function ( use 'do_not_allow' instead of false for multisite set ups ).
				),
				'map_meta_cap'        => true,
				'supports'            => array( 'author' ),
				// 'supports' => array('title'),
			);

			$args['labels'] = array(
				'name'               => $ld_course . __( ' feedback', 'bzw_ld_course_review' ),
				'singular_name'      => $ld_course . __( ' Feedback', 'bzw_ld_course_review' ),
				/* translators: %s : Course Label */
				'menu_name'          => sprintf( __( 'All %s Feedback', 'bzw_ld_course_review' ), $ld_courses ),
				/* translators: %s : Course Label */
				'add_new_item'       => sprintf( __( 'Add New %s Feedback', 'bzw_ld_course_review' ), $ld_course ),
				/* translators: %s : Course Label */
				'edit_item'          => sprintf( __( '%s Feedback', 'bzw_ld_course_review' ), $ld_course ),
				/* translators: %s : Course Label */
				'new_item'           => sprintf( __( 'New %s Feedback', 'bzw_ld_course_review' ), $ld_course ),
				/* translators: %s : Course Label */
				'view_item'          => sprintf( __( 'View %s Feedback', 'bzw_ld_course_review' ), $ld_course ),
				/* translators: %s : Course Label */
				'search_items'       => sprintf( __( 'Search %s Feedback', 'bzw_ld_course_review' ), $ld_course ),
				'not_found'          => __( 'No Feedback Found', 'bzw_ld_course_review' ),
				'not_found_in_trash' => __( 'No Feedback Found in Trash', 'bzw_ld_course_review' ),
			);
			register_post_type( 'bzw_course_feedback', $args );
			// flush_rewrite_rules();
    	}

		/**
		 * Adding menu items to admin must be done in admin_menu which gets executed BEFORE admin_init.
		 */
		public function real_admin_menu() {
			/* translators: %s : Course Label */
			$title = sprintf( __( '%s Feedback', 'bzw_ld_course_review' ), rrf_get_course_label() );
			add_menu_page( $title, $title, 'read_private_bzw_course_feedbacks', $this->cpt, array( $this, 'load_style_n_script' ), 'dashicons-format-chat', 2 ); // try to resolve issues with other plugins.
			$setting_title = __( 'Settings', 'bzw_ld_course_review' );
			add_submenu_page( $this->cpt, $setting_title, $setting_title, 'manage_options', 'bzw_course_feedback_setting', array( &$this, 'rrf_course_feedback_setting' ) );
			// loading style to hide add button.
			add_action( 'admin_print_scripts', array( $this, 'load_style_n_script' ) );
		}
		/**
		 * Loading css to hide add new button.
		 */
		public function load_style_n_script() {
			if ( isset( $_GET['post_type'] ) && $_GET['post_type'] === $this->cpt ) {//phpcs:ignore
				wp_enqueue_style( 'bzw-crr-admin-css', plugins_url( 'admin/css/admin.css', __DIR__ ), array(), bzw_LD_COURSE_VERSION );
			}
		}

		/**
		 * Showing feedback setting page.
		 */
		public function rrf_course_feedback_setting() {
			echo '<div class="wrap">';
			$this->save_settings();
			$selected_tab = rrf_check_if_post_set( $_GET, 'tab' );//phpcs:ignore
			// showing tabs.
			$this->tabs( $selected_tab );
			$template_path = '';
			// searching template_path.
			foreach ( $this->registered_tabs as $tab ) {
				if ( $selected_tab === $tab['slug'] ) {
					$template_path = $tab['template_path'];
					break;
				}
			}

			// including the template.
			if ( ! empty( $template_path ) ) {
				include_once $template_path;
			}
			echo '</div>';
		}

		/**
		 * This function will show all reviews of specific course.
		 *
		 * @param WP_Query Object $query [query object].
		 *
		 * @return WP_Query Object $query
		 */
		public function show_specific_course_feedback( $query ) {
			if ( ! isset( $_GET['bzw_feedback_course_id'] ) || empty( $_GET['bzw_feedback_course_id'] ) ) {//phpcs:ignore
				return $query;
			}
			if ( $query->is_admin ) {
				if ( $query->query['post_type'] === $this->cpt ) {
					$query->query_vars['meta_key']   = $this->cpt . '_feedback_on_course';//phpcs:ignore
					$query->query_vars['meta_value'] = filter_input( INPUT_GET, 'bzw_feedback_course_id', FILTER_VALIDATE_INT );//phpcs:ignore
				}
			}

			return $query;
		}

		/**
		 * For showing tabs on feedback setting page.
		 *
		 * @param string $selected_tab [current selected tab].
		 */
		protected function tabs( $selected_tab = '' ) {
			echo '<h1 class="nav-tab-wrapper">';

			foreach ( $this->registered_tabs as $tab ) {
				$active = '';
				if ( $tab['slug'] === $selected_tab ) {
					$active = 'active';
				}
				echo '<a href="admin.php?page=bzw_course_feedback_setting&tab=' . esc_attr( $tab['slug'] ) . '" class="nav-tab nav-tab-' . esc_attr( $active ) . '">' . esc_html( $tab['title'] ) . '</a>';
			}

			echo '</h1>';
		}

		/**
		 * Saving feedback settings.
		 */
		protected function save_settings() {
			// notice class notice-success | notice-error.
			$updated_msg = '<div class="updated notice %s is-dismissible">
                            <p>%s.</p>
                            <button type="button" class="notice-dismiss">
                            </button>
                            </div>';
			// saving general setting.
			if ( isset( $_POST['bzw_feedback_general_setting_nonce'] )
				&& wp_verify_nonce( sanitize_key( $_POST['bzw_feedback_general_setting_nonce'] ), 'bzw_feedback_general_setting_action' ) ) {
				$setting       = rrf_check_if_post_set( $_POST, 'bzw_course_feedback_setting' );
				$email_setting = rrf_check_if_post_set( $_POST, 'bzw_send_email_after_feedback' );
				$feedback_email = rrf_check_if_post_set( $_POST, 'bzw_course_feedback_email' );
				$btn_txt       = rrf_check_if_post_set( $_POST, 'bzw_course_feedback_btn_txt' );
				update_option( 'bzw_course_feedback_setting', $setting );
				update_option( 'bzw_send_email_after_feedback', $email_setting );
				update_option( 'bzw_feedback_email', $feedback_email );
				update_option( 'bzw_course_feedback_btn_txt', $btn_txt );
				echo sprintf( $updated_msg, 'notice-success', 'Setting updated' );// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			// saving email template.
			if ( isset( $_POST['bzw_feedback_email_template_nonce'] )
				&& wp_verify_nonce( sanitize_key( $_POST['bzw_feedback_email_template_nonce'] ), 'bzw_feedback_email_template_action' ) ) {
				$email_subject = rrf_check_if_post_set( $_POST, 'bzw_feedback_email_subject' );
				$email_body    = rrf_check_if_post_set( $_POST, 'bzw_feedback_email_body' );
				update_option( 'bzw_feedback_email_subject', $email_subject );
				update_option( 'bzw_feedback_email_body', $email_body );
				echo sprintf( $updated_msg, 'notice-success', 'Template updated' );// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}

			do_action( 'bzw_on_feedback_setting_update' );
		}
	}

	Course_Feedback_CPT::get_instance();
}
