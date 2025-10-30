<?php

/**
 * Plugin Name: bizworld
 * Plugin URI:  https://bizworld.org
 * Description: Must-Use plugin for bizworld
 * Version:     2.0.0
 * Author:      BZW
 *
 * @package bizworld
 */

/**
 * 
 * @global function to check if user has an english access
 * 
 * @since V2
 */

 function is_en_user($user_id){

	global $blog_id, $wpdb;

	// If $user_id is not provided, use the current user.
    if (null === $user_id) {
        $user_id = get_current_user_id();
    }

    $user_lang = $wpdb->get_blog_prefix($blog_id) . 'lang';

	$user_language = get_user_meta($user_id, $user_lang, true);

	if($user_language === 'en' && ! is_bzw_admin()){
		return true;
	}

	return false;
}

/**
 * 
 * @global function to check if user has a french access
 * 
 * @since V2
 */

function is_fr_user($user_id){

	global $blog_id, $wpdb;

    // If $user_id is not provided, use the current user.
    if (null === $user_id) {
        $user_id = get_current_user_id();
    }

    $user_lang = $wpdb->get_blog_prefix($blog_id) . 'lang';

	$user_language = get_user_meta($user_id, $user_lang, true);

	if($user_language === 'fr' && ! is_bzw_admin()){
		return true;
	}

	return false;
}

/**
 * 
 * @global function to check if user has access to the two languages
 * 
 * @since V2
 */

function is_bilingual_user($user_id){

	global $blog_id, $wpdb;

    // If $user_id is not provided, use the current user.
    if (null === $user_id) {
        $user_id = get_current_user_id();
    }

    $user_lang = $wpdb->get_blog_prefix($blog_id) . 'lang';

	$user_language = get_user_meta($user_id, $user_lang, true);

	if($user_language === 'bi' && ! is_bzw_admin()){
		return true;
	}

	return false;
}


function redirect_after_login($redirect_to, $request, $user) {
  // Ensure $user is a WP_User object
  if (is_wp_error($user)) {
      return $redirect_to;
  }

  $roles = array();
  if (isset($user) && !is_wp_error($user)) {
      $roles = $user->roles;
      if (isset($roles) && is_array($roles)) {
          // Check for admins
          if (in_array('administrator', $roles) || in_array('bzw-admin', $roles)) {
              $redirect_to = home_url('/dashboard/');
          } else if (in_array('director', $roles) || in_array('educator', $roles) || in_array('organizational_admin', $roles)) {
              $selected_school_url = get_user_meta($user->ID, 'selected_school_url', true);
              if ($selected_school_url && get_user_school()[0] != get_last_user_school()) {
                  $redirect_to = esc_url($selected_school_url);
              } else {
                  $redirect_to = bp_get_group_permalink(groups_get_group(get_last_user_school()));
              }
          } else {
              $redirect_to = home_url('/members/me/' . bb_learndash_profile_courses_slug() . '/');
          }
      }
  }

  return $redirect_to;
}

add_filter('login_redirect', 'redirect_after_login', 99, 3);





/**
 * If current user is a super admin
 *
 * @since V2
 */

function is_ysbzw(){
	return get_current_user_id() == 739;	
}

//plugin organizer & super admin

function hide_metabox() {
	if (is_admin() && function_exists('is_ysbzw') && ! is_ysbzw() ) {
	  $post_types = get_post_types(); // Get all post types
	  foreach ($post_types as $type) { // Loop through each post type
		remove_meta_box('plugin_organizer', $type, 'normal'); // Remove the metabox
	  }
	}
  }
add_action('admin_init', 'hide_metabox');

function hide_menu() {

	// restrict_plugin_menu
	if (is_admin() && function_exists('is_ysbzw') && ! is_ysbzw()) {
		remove_menu_page('Plugin_Organizer');
	}
	$plugin_urls = array(
		'Plugin_Organizer',
		'PO_global_plugins',
		'PO_search_plugins',
		'PO_pt_plugins',
		'PO_group_and_order_plugins',
	);

	// restrict_plugin_urls
	if (is_admin() && isset($_GET['page']) && in_array($_GET['page'], $plugin_urls)) {
		if (function_exists('is_ysbzw') && ! is_ysbzw()) {
		wp_die('Sorry, you are not allowed to access this page.');
		}
	}

	// restrict_custom_post_type_and_taxonomy
	if (is_admin() && isset($_SERVER['REQUEST_URI'])) {
		$url = parse_url($_SERVER['REQUEST_URI']);
		if (isset($url['query'])) {
			parse_str($url['query'], $params);
			if (isset($params['post_type']) && $params['post_type'] == 'plugin_filter' && function_exists('is_ysbzw') && ! is_ysbzw()) {
				wp_die('Sorry, you are not allowed to access this page.');
			}
		}
	}
	
}
add_action('admin_menu', 'hide_menu', 11);

function enable_edit_plugin_filter_cap($allcaps, $caps, $args, $user) {
    // Check if the user is a super admin
    if (isset($user->roles) && is_array($user->roles) && in_array('administrator', $user->roles) && $user->ID === 739) {
        // Allow the user to edit the 'plugin_filter' post type
        $allcaps['edit_plugin_filter'] = true;
    }

    return $allcaps;
}

add_filter('user_has_cap', 'enable_edit_plugin_filter_cap', 10, 4);

function replace_row_actions( $actions, $user ) {
	global $pagenow;

	if ($pagenow!=='users.php') {
		return $actions;
	}
	// Check if is super admin
	if ( $user->ID == 739 ) {

	 	$actions = array( 'super_bizworld_admin' => 'Super Admin' );

		if ( isset( $actions['capabilities'] ) ) {
			unset( $actions['capabilities'] );
		}
		if ( isset( $actions['edit-profile'] ) ) {
			unset( $actions['edit-profile'] );
		}
	}
	// Return the modified actions
	return $actions;
  }

add_filter( 'user_row_actions', 'replace_row_actions', 99, 2 );


  // Hide the checkbox for the user with the ID 739 using JavaScript
function hide_checkbox_for_super_admin() {
	// Check if the current screen is the user list
	if (get_current_screen()->id === 'users') {
        ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                var user2023Checkbox = document.querySelector('#user-739 .check-column input');
                var user2023Label = document.querySelector('#user-739 .check-column label');

                if (user2023Checkbox && user2023Label) {
                    user2023Checkbox.remove();
                    user2023Label.remove();
                }
            });
        </script>
        <?php
    }
}
add_action( 'admin_footer', 'hide_checkbox_for_super_admin' );


function restrict_super_admin_profile_access() {
   /** @global string $pagenow */
	global $pagenow;

    if ($pagenow && 'user-edit.php' == $pagenow) {
        // Check if a user ID is specified in the URL
        if (isset($_GET['user_id']) && $_GET['user_id'] == 739) {
            // Redirect users away from the user profile page
            wp_die('You are not allowed to view or access the super admin profile.');
            exit();
        }
    }
}
add_action('admin_init', 'restrict_super_admin_profile_access');


/* 
* *** Access url ***
*/

function bzw_add_nav_menu_metabox() {
  add_meta_box('bzw-login', __('Login/Logout', 'bizworld'), 'bzw_nav_menu_metabox', 'nav-menus', 'side', 'default');
}
add_action('admin_head-nav-menus.php', 'bzw_add_nav_menu_metabox');

function bzw_nav_menu_metabox($object) {
  global $nav_menu_selected_id;

  $elems = array(
    '#bzwlogin#' => __('Log In', 'bizworld'),
    '#bzwlogout#' => __('Log Out', 'bizworld'),
    '#bzwloginout#' => __('Log In', 'bizworld').'|'.__('Log Out', 'bizworld')
  );
  
  class bzwLogItems {
    public $db_id = 0;
    public $object = 'bzwlog';
    public $object_id;
    public $menu_item_parent = 0;
    public $type = 'custom';
    public $title;
    public $url;
    public $target = '';
    public $attr_title = '';
    public $classes = array();
    public $xfn = '';
  }

  $elems_obj = array();

  foreach($elems as $value => $title) {
    $elems_obj[$title]             		= new bzwLogItems();
    $elems_obj[$title]->object_id		= esc_attr($value);
    $elems_obj[$title]->title			= esc_attr($title);
    $elems_obj[$title]->url			    = esc_attr($value);
  }

  $walker = new Walker_Nav_Menu_Checklist(array());

  ?>
  <div id="login-links" class="loginlinksdiv">
    <div id="tabs-panel-login-links-all" class="tabs-panel tabs-panel-view-all tabs-panel-active">
      <ul id="login-linkschecklist" class="list:login-links categorychecklist form-no-clear">
        <?php echo walk_nav_menu_tree(array_map('wp_setup_nav_menu_item', $elems_obj), 0, (object) array('walker' => $walker)); ?>
      </ul>
    </div>
    <p class="button-controls">
      <span class="add-to-menu">
        <input type="submit"<?php disabled($nav_menu_selected_id, 0); ?> class="button-secondary submit-add-to-menu right" value="<?php esc_attr_e('Add to Menu', 'bizworld'); ?>" name="add-login-links-menu-item" id="submit-login-links" />
        <span class="spinner"></span>
      </span>
    </p>
  </div>
  <script>
        jQuery(document).ready(function ($) {
			jQuery( '#menu-to-edit' ).on( 'click', 'a.item-edit', function () {
			var settings = jQuery( this ).closest( '.menu-item-bar' ).next( '.menu-item-settings' );
			var css_class = settings.find( '.edit-menu-item-classes' );
			if ( css_class.val().indexOf( 'bzw-access-nav' ) === 1 ) {
				css_class.attr( 'readonly', 'readonly' );
				settings.find( '.field-url' ).css( 'display', 'none' );
			}
		} );
        });
    </script>
  <?php
}

function bzw_nav_menu_type_label($menu_item) {
  $elems = array('#bzwlogin#', '#bzwlogout#', '#bzwloginout#');
  if(isset($menu_item->object, $menu_item->url) && 'custom' == $menu_item->object && in_array($menu_item->url, $elems)) {
    $menu_item->type_label = __('Access Link', 'bizworld');
	$menu_item->classes[] = 'bzw-access-nav';
  }

  return $menu_item;
}
add_filter('wp_setup_nav_menu_item', 'bzw_nav_menu_type_label');

function bzw_loginout_title($title) {
	$titles = explode('|', $title);

	if(!is_user_logged_in()) {
		return esc_html(isset($titles[0])?$titles[0]:__('Log In', 'bizworld'));
	} else {
		return esc_html(isset($titles[1]) ? $titles[1] : __('Log Out', 'bizworld'));
	}
}

function bzw_setup_nav_menu_item($item) {
	global $pagenow;

	// Check if we are in the nav-menus.php page or doing an AJAX request
	if($pagenow != 'nav-menus.php' && !defined('DOING_AJAX') && isset($item->url) && strstr($item->url, '#bzw') != '') {
		$login_page_url       =  wp_login_url();
    	$logout_redirect_url  =  home_url();

		// Handle login and logout menu items based on user login status
		switch($item->url) {
			case '#bzwlogin#':
				// Only show the login link if the user is not logged in
				if (!is_user_logged_in()) {
					$item->url = $login_page_url;
				} else {
					$item->_invalid = true; // Mark item as invalid if logged in (hide it)
				}
				break;

			case '#bzwlogout#':
				// Only show the logout link if the user is logged in
				if (is_user_logged_in()) {
					$item->url = wp_logout_url($logout_redirect_url);
				} else {
					$item->_invalid = true; // Mark item as invalid if not logged in (hide it)
				}
				break;

			default: // Should be #bzwloginout#
				$item->url = (is_user_logged_in()) ? wp_logout_url($logout_redirect_url) : $login_page_url;
				$item->title = bzw_loginout_title($item->title);
		}
	}

	return $item;
}
add_filter('wp_setup_nav_menu_item', 'bzw_setup_nav_menu_item');


// l'URL de connexion
// add_filter ( 'login_url', 'bzw_login_url' );
function bzw_login_url ( $access_url ) {
  $access_url = bzw_login_url;
  return $access_url;
}

// l'URL de déconnexion
// add_filter ( 'logout_url', 'bzw_logout_url' );
function bzw_logout_url ( $access_url ) {
  $access_url = home_url( '/access?action=logout&_wpnonce=' . wp_create_nonce( 'log-out' ) );
  return $access_url;
}

// Remove logout menu item from header profile menu added by parent theme when BP is disabled.
if ( ! function_exists( 'buddyboss_theme_add_logout_link' ) ) {

	function buddyboss_theme_add_logout_link() {
		if ( ! function_exists( 'bp_is_active' ) ) {
			wp_nav_menu(
				array(
					'theme_location' => 'header-my-account',
					'menu_id'        => 'header-my-account-menu',
					'container'      => false,
					'fallback_cb'    => '',
					'depth'          => 2,
					'walker'         => new BuddyBoss_SubMenuWrap(),
					'menu_class'     => 'bb-my-account-menu',
				)
			);		
		}
	}

	add_action( 'buddyboss_theme_header_user_menu_items', 'buddyboss_theme_add_logout_link' );
}

/**
 * Set up mentor role with capabilities
 */
function bzw_setup_mentor_role() {
    // Get the educator role to copy its capabilities
    $educator_role = get_role('educator');
    if (!$educator_role) {
        return;
    }

    // Add the mentor role if it doesn't exist
    $mentor_role = get_role('mentor');
    if (!$mentor_role) {
        $mentor_role = add_role('mentor', 'Mentor', $educator_role->capabilities);
    } else {
        // Update existing mentor role capabilities to match educator
        foreach ($educator_role->capabilities as $cap => $grant) {
            $mentor_role->add_cap($cap, $grant);
        }
    }
}
add_action('init', 'bzw_setup_mentor_role');


