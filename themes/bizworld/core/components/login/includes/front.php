<?php 

add_action('wp_head', 'hide_bb_signup_button');
//add_filter('bp_static_pages', 'bzw_static_pages');
add_filter('gettext', 'bzw_login_placeholder_username', 20, 3 );
//add_action('login_head', 'bzw_help_for_connection', 150 );
//add_filter('bp_core_change_privacy_policy_link_on_private_network', 'display_help_for_first_connection_page', 10, 2);
add_filter('wp_die_handler', 'bzw_wp_die_handler');
/* add_action("login_form_lostpassword", 'disable_lost_password_action');
if( ! current_user_can('administrator') ) :
	add_filter( 'show_password_fields', 'bzw_lost_pass_disable'  );
	add_filter( 'allow_password_reset', 'bzw_lost_pass_disable' );
	//add_filter( 'gettext', 'bzw_lost_pass_remove' );
endif; */


/* 
* *** login hooks callbacks ***
*/

/**
 * @global function to check if we are in the login page endpoint
 *
 * @since V2
 */

 function is_login_page() {
    return in_array($GLOBALS['pagenow'], array('wp-login.php', 'wp-register.php'));
}

/**
 * Change placehader Email to username
 *
 * @since V2
 */

function bzw_login_placeholder_username( $translated_text, $text, $domain ) {
    if ( is_login_page() && $text == 'Email Address' ) {
		if( $_SERVER['REQUEST_URI'] == '/en/access/' ){
			$translated_text = 'Username';
		}
		if( $_SERVER['REQUEST_URI'] == '/fr/access/' ){
			$translated_text = 'Nom d\'utilisateur';
		}
    }
    return $translated_text;
}


/**
 * Add Help for the first connection bp page
 *
 * @since V2
 */

function bzw_static_pages($static_pages) {

	$bzw_static_pages = array(
		'first'  => __( 'Help for the first connection', 'bzw-theme' ),
	);

	$static_pages = array_merge( $bzw_static_pages, $static_pages );

	return $static_pages;
	
} 

// Restrict user registration
 update_option( 'users_can_register' , true );

 /**
 * Display help for connection popup in login page
 *
 * @since V2
 */

function bzw_help_for_connection(){


    $html = "<script>";
    $html .= "jQuery( document ).ready( function () {";
    $html .= "jQuery('.login #login_error a').remove();";
    $html .= "jQuery('.login form .lostmenot').remove();"; // remove lost password button
    $html = "<script>";
    $html .= "jQuery( document ).ready( function () {";
    $html .= "    jQuery('.login #login_error a').remove();";
    $html .= "    jQuery('.login form .lostmenot').remove();"; // remove lost password button
    $html .= "    jQuery('.login-heading').after(";
    $html .= "        `<div class='welcome-div'>";
    $html .= "            <div class='help-div'>";
    $html .= "                <i class='bb-icon-l bb-icon-lightbulb'></i>";
    $html .= "                <a class='privacy-link popup-modal-login popup-privacy' onclick=\"jQuery('.first-link').click();\" href='#'>";
    $html .= "                    " . esc_html__( 'Help for the first connection', 'bzw-theme' ) . "";
    $html .= "                </a>";
    $html .= "            </div>";
    $html .= "        </div>`";
    $html .= "    );";
    $html .= "    jQuery('#login').append(";
    $html .= "        `<p class='support-div'>";
    $html .= "            " . esc_html__( 'If you are having trouble logging in, please contact our support team at support@bizworld.org', 'bzw-theme' ) . "";
    $html .= "        </p>`";
    $html .= "    );";
    $html .= "} )</script>";
    

    echo wp_kses(
        $html,
        array(
            'script' => array(
                'type' => array(),
            ),
            'div' => array(
                'class' => array(),
            ),
            'h3' => array(),
            'i' => array(
                'class' => array(),
            ),
            'a' => array(
                'class' => array(),
                'onclick' => array(),
                'href' => array(),
            ),
            'p' => array(
                'class' => array(),
            ),
        )
    );

}

/**
 * @since V2
 *
 * Change the die message handle
 */ 

function bzw_wp_die_handler() {
    ?>
    <style>
       /*  a {
            color: #0e0f53 !important;
        }
		a:hover, a:active {
			color: #ff9911 !important;
		} */
		#error-page {
			margin-top: 50px;
			height: fit-content;
			text-align: center;
		}
    </style>

	<title><?php _e('Bizworld Error', 'bzw-theme') ?></title>

    <?php
}


 /**
 * Disable login password action
 *
 * @since V2
 */

function disable_lost_password_action() {

	wp_die(BZW_SUPPORT);

}

 /**
 * Display help for first connection page
 *
 * @since V2
 */

function display_help_for_first_connection_page($link, $privacy_policy_url) {

	$page_ids = bp_core_get_directory_page_ids('all');
	$first    = isset( $page_ids['first'] ) ? $page_ids['first'] : false;

	// Do not show the page if page is not published.
	if ( false !== $first && 'publish' !== get_post_status( $first ) ) {
		$first = false;
	}

    if (!empty($first)) {
        $page_title = !empty($first) ? get_the_title($first) : '';
        $get_first = get_post($first);		
		$get_first_content = $get_first->post_content;
        $first_link = sprintf(
            '<a class="first-link popup-modal-login popup-first" style="display:none;" href="%s">%s</a><div id="first-modal" class="mfp-hide login-popup bb-modal"><h1>%s</h1>%s<button title="%s" type="button" class="mfp-close">%s</button></div>',
            '#first-modal',
            $page_title,
            $page_title,
            $get_first_content,
            esc_html('Close (Esc)'),
            esc_html('×')
        );

        $link .= $first_link;
    }

    return $link;
}


/**
 * Disable lost password
 *
 * @since V2
 */

function bzw_lost_pass_disable() {
	if ( is_admin() ) {
		$userdata = wp_get_current_user();
		$user = new WP_User($userdata->ID);
		if ( !empty( $user->roles ) && is_array( $user->roles ) && $user->roles[0] == 'administrator' )
		return true;
	}
	return false;
}
  
/**
 * Remove lost password text
 *
 * @since V2
 */
function bzw_lost_pass_remove($text) {
	// Define an array of text strings to remove
	$strings_to_remove = array('Lost your password?', 'Lost your password', 'Mot de passe oublié?', 'Mot de passe oublié','Forgot Password');

	// Replace all instances of the specified text with an empty string
	return str_replace($strings_to_remove, '', trim($text, '?'));
}

/**
 * Hide login button if logged in
 *
 * @since V2
 */
function hide_bb_signup_button() {   
    $style_markup = '<style>.bb-header-buttons .button.signup { display: none; }</style>';

    echo wp_kses(
        $style_markup,
        array(
            'style' => array(),
        )
    );
      
}

add_filter('bp_core_change_privacy_policy_link_on_private_network', 'display_clear_cache_popup', 10, 2);

 /**
 * Display login session page
 *
 * @since V2
 */

 function display_clear_cache_popup($link, $privacy_policy_url) { 


    $current_wpml_lang = apply_filters('wpml_current_language', NULL);

    $browser = '';
    $label_browser = '';
    
    // Get the user agent string
    $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
    
    // Detect the user's browser
    if (strpos($user_agent, 'Firefox') !== false) {
        $browser = 'firefox';
        $label_browser = 'Mozilla Firefox';
    } elseif (strpos($user_agent, 'Edg') !== false) {
        $browser = 'edge';
        $label_browser = 'Microsoft Edge';
    } elseif (strpos($user_agent, 'Chrome') !== false) {
        $browser = 'chrome';
        $label_browser = 'Google Chrome';
    } elseif (strpos($user_agent, 'Safari') !== false) {
        $browser = 'safari';
        $label_browser = 'Safari';
    }

    $images_dir = BZW_IMG_ABS_PATH . 'clear_cache/' . $browser . '/' . $current_wpml_lang;

    $image_paths = glob($images_dir . '/*.jpg');
    
    // HTML template
    $html_template = '
    <a class="bzw_refresh popup-modal-login popup-refresh" style="display:none;" href="%s">%s</a>
    <div id="bzw_refresh" class="mfp-hide bzw-refresh-popup login-popup bb-modal">
        <div class="header-container">
            <span class="bb-icon-l bb-icon-exclamation-triangle"></span>
            <h1 class="bzw_troubleshooting">%s</h1>
        </div>
        <div class="bzw-refresh-popup-content">
            <div class="popup-scroll">                  
                <p>%s</p>
                <p>%s</p>
                <ul class="steps-list">';
    $step = 1;
    // Loop through each image path and add it to the HTML template
    foreach ($image_paths as $image_path) {
        // Convert absolute file path to web URL
        $html_template .= '<li class="step_item">';
        $image_url = str_replace(BZW_IMG_ABS_PATH, BZW_IMG_PATH, $image_path);
        $html_template .= '<img src="' . $image_url . '" alt=""></li>';
        //$step++;
    }
    
    $html_template .= '</ul>
            </div>
            <div class="button-container">
                <button type="button" class="button popup-troubleshooting-dismiss" id="continue-btn">%s</button>
            </div>
        </div>
        
    </div>';
    
    
    // Other variables
    $href = '#bzw_refresh';
    $link_text = __('Bizworld troubleshooting', 'bzw-theme');
    $alert_title = __('Bizworld troubleshooting', 'bzw-theme');
    $popup_content_1 = sprintf(
        __('If you have any trouble navigating Bizworld on %s browser', 'bzw-theme'),
        $label_browser
    );
    $popup_content_2 = __('Please try the following steps as described in the pictures below', 'bzw-theme');
    $continue_button_text = __('I understand', 'bzw-theme');
    
    
    // Generate the output
    $troubleshooting_output = sprintf(
        $html_template,
        $href,
        $link_text,
        $alert_title,
        $popup_content_1,
        $popup_content_2,
        //$popup_content_3, // Make sure $popup_content_3 is defined
        $continue_button_text,
    );

    $link .= $troubleshooting_output;   

    return $link;
}