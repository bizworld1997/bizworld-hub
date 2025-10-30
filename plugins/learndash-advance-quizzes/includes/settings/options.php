<?php
/**
 * LifterLMS EDD Options
 *
 * Displays the LifterLMS EDD Options.
 *
 * @author   WooNinjas
 * @category Admin
 * @package  Learndash_Advanced_Quiz_Options/Plugin Options
 * @version  1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Include the License Class
if ( file_exists( LEARNDASH_ADVANCEDQUIZ_DIR . 'license/Learndash_Advanced_Quiz_License.php' ) ) {
	require_once LEARNDASH_ADVANCEDQUIZ_DIR . 'license/Learndash_Advanced_Quiz_License.php';
}

/**
 * Class Learndash_Advanced_Quiz_Options
 */
class Learndash_Advanced_Quiz_Options {

    private $license_class;
    private $page_tab;

    /**
     * Hook in tabs.
     */
    public function __construct () {

        $this->page_tab = isset( $_GET['tab'] ) ? $_GET['tab'] : 'general'; 
        add_action( 'admin_menu', [ $this, 'ld_advanced_quiz_edd_menu' ] );
        add_filter ( 'admin_footer_text', [ $this, 'remove_footer_admin' ] );
        add_action ( "current_screen", array( $this, "save_settings" ) );
        $this->license_class = new Learndash_Advanced_Quiz_License();

        if( get_option('ld_aq_unanswered_negative_marking') === false ) {
	        update_option('ld_aq_unanswered_negative_marking', 'yes');
        }
    }

    /**
     * Save Plugin's Settings
     */
    public function save_settings() {

        if( isset( $_GET['tab'] ) && $_GET['tab'] == 'license' ) {
            return;
        }
		
		if( isset( $_REQUEST['page'] ) && $_REQUEST['page'] === "ld-advanced-quiz-options" ) {

            if( current_user_can( 'manage_options' ) ) {
                if (!empty($_POST) && check_admin_referer('laq_settings', 'laq_settings_field')) {

					$ld_retake_negative_marking         = null;
					$ld_retake_positive_marking         = null;
					$ld_advanced_question_time_limit    = null;
					$ld_advanced_save_resume_quiz       = null;
					$ld_advanced_save_as_next           = null;
					$ld_advanced_enable_swipe_controls  = null;
					$ld_aq_keep_finished_history        = null;
					$ld_aq_enable_debug_log             = null;
					$ld_aqz_audio_download              = null;
					$ld_aqz_audio_recording_duration    = 1;

					if(isset($_POST['ld_retake_negative_marking'])) {
						$ld_retake_negative_marking = sanitize_text_field( $_POST['ld_retake_negative_marking'] );
					}

                    
					if(!isset($_POST['ld_aq_unanswered_negative_marking'])) {
                        $unanswered_negative_marking = 'no';
					} else {
                        $unanswered_negative_marking = sanitize_text_field( $_POST['ld_aq_unanswered_negative_marking']);
                    }
                    
                    if(isset($_POST['ld_retake_positive_marking'])) {
                        $ld_retake_positive_marking = sanitize_text_field( $_POST['ld_retake_positive_marking'] );
                    }

					if(isset($_POST['ld_advanced_question_time_limit'])) {
						$ld_advanced_question_time_limit = sanitize_text_field( $_POST['ld_advanced_question_time_limit'] );
					}

					if(isset($_POST['ld_advanced_save_resume_quiz'])) {
						$ld_advanced_save_resume_quiz = sanitize_text_field( $_POST['ld_advanced_save_resume_quiz'] );
					}

					if(isset($_POST['ld_advanced_save_as_next'])) {
						$ld_advanced_save_as_next = sanitize_text_field( $_POST['ld_advanced_save_as_next'] );
					}

					if(isset($_POST['ld_advanced_enable_swipe_controls'])) {
						$ld_advanced_enable_swipe_controls = sanitize_text_field( $_POST['ld_advanced_enable_swipe_controls'] );
					}

					if(isset($_POST['ld_aq_keep_finished_history'])) {
						$ld_aq_keep_finished_history = sanitize_text_field( $_POST['ld_aq_keep_finished_history'] );
					}
                    if(isset($_POST['ld_aq_enable_debug_log'])) {
						$ld_aq_enable_debug_log = sanitize_text_field( $_POST['ld_aq_enable_debug_log'] );
					}
					
                    if(isset($_POST['ld_aqz_audio_download'])) {
						$ld_aqz_audio_download = sanitize_text_field( $_POST['ld_aqz_audio_download'] );
					}

					if(isset($_POST['ld_aqz_audio_recording_duration'])) {
						$ld_aqz_audio_recording_duration = sanitize_text_field( $_POST['ld_aqz_audio_recording_duration'] );
					}

                    update_option( 'ld_advanced_question_time_limit', $ld_advanced_question_time_limit );
					update_option( 'ld_retake_negative_marking', $ld_retake_negative_marking );
					update_option( 'ld_aq_unanswered_negative_marking', $unanswered_negative_marking );
					update_option( 'ld_retake_positive_marking', $ld_retake_positive_marking );
					update_option( 'ld_advanced_save_resume_quiz', $ld_advanced_save_resume_quiz );
					update_option( 'ld_advanced_enable_swipe_controls', $ld_advanced_enable_swipe_controls );
					update_option( 'ld_aq_keep_finished_history', $ld_aq_keep_finished_history );
					update_option( 'ld_aq_enable_debug_log', $ld_aq_enable_debug_log );
					update_option( 'ld_aqz_audio_download', $ld_aqz_audio_download );
					update_option( 'ld_aqz_audio_recording_duration', $ld_aqz_audio_recording_duration );

                    if( $ld_advanced_save_resume_quiz === 'yes' ) {
                        update_option( 'ld_advanced_save_as_next', $ld_advanced_save_as_next );
                    } else {
                        update_option( 'ld_advanced_save_as_next', '' );
                    }
				}
			}
        }
    }
    function get_server_information() {
		
		return array(
	        __('PHP Version','learndash-advanced-quizzes') 			=> phpversion(),
	        __('PHP OS','learndash-advanced-quizzes') 				=> PHP_OS,
	        __('PHP OS Family','learndash-advanced-quizzes') 		=> php_uname('s'),
	        __('max_execution_time','learndash-advanced-quizzes') 	=> ini_get('max_execution_time'),
	        __('max_file_uploads','learndash-advanced-quizzes') 		=> ini_get('max_file_uploads'),
	        __('max_input_time','learndash-advanced-quizzes') 		=> ini_get('max_input_time'),
	        __('max_input_vars','learndash-advanced-quizzes') 		=> ini_get('max_input_vars'),
	        __('post_max_size','learndash-advanced-quizzes') 		=> ini_get('post_max_size'),
	        __('upload_max_filesize','learndash-advanced-quizzes') 	=> ini_get('upload_max_filesize'),
	        __('curl Version','learndash-advanced-quizzes') 			=> curl_version()['version'],
	        __('SSL Version','learndash-advanced-quizzes') 			=> curl_version()['ssl_version'],
	        __('Libz Version','learndash-advanced-quizzes') 			=> curl_version()['libz_version'],
	        __('Protocols','learndash-advanced-quizzes') 			=> implode(', ', curl_version()['protocols']),
	        __('mbstring','learndash-advanced-quizzes') 				=> extension_loaded('mbstring') ? 'Yes' : 'No',
	        __('WordPress Version','learndash-advanced-quizzes') 	=> get_bloginfo('version'),
	        __('WordPress Home URL','learndash-advanced-quizzes') 	=> home_url(),
	        __('WordPress Site URL','learndash-advanced-quizzes') 	=> site_url(),
	        __('Is Multisite','learndash-advanced-quizzes') 			=> is_multisite() ? 'Yes' : 'No',
	        __('Site Language','learndash-advanced-quizzes') 		=> get_locale(),
	        __('Object Cache','learndash-advanced-quizzes') 			=> defined('WP_CACHE') && WP_CACHE ? 'Yes' : 'No',
	        __('DISABLE_WP_CRON','learndash-advanced-quizzes') 		=> defined('DISABLE_WP_CRON') && DISABLE_WP_CRON ? 'Yes' : 'No',
	        __('WP_DEBUG','learndash-advanced-quizzes') 				=> defined('WP_DEBUG') && WP_DEBUG ? 'Yes' : 'No',
	        __('WP_DEBUG_DISPLAY','learndash-advanced-quizzes') 		=> defined('WP_DEBUG_DISPLAY') && WP_DEBUG_DISPLAY ? 'Yes' : 'No',
	        __('SCRIPT_DEBUG','learndash-advanced-quizzes') 			=> defined('SCRIPT_DEBUG') && SCRIPT_DEBUG ? 'Yes' : 'No',
	        __('WP_DEBUG_LOG','learndash-advanced-quizzes') 			=> defined('WP_DEBUG_LOG') && WP_DEBUG_LOG ? 'Yes' : 'No',
	        __('WP_PLUGIN_DIR','learndash-advanced-quizzes') 		=> WP_PLUGIN_DIR,
	        __('WP_MAX_MEMORY_LIMIT','learndash-advanced-quizzes') 	=> WP_MAX_MEMORY_LIMIT,
	        __('WP_MEMORY_LIMIT','learndash-advanced-quizzes') 		=> WP_MEMORY_LIMIT,
	    );	
	}
    public function get_license_class() {
        return $this->license_class;
    }

    /**
     * Setting notification
     */
    public function save_settings_notification() {
        $class = 'ld_retake-notice hidden notice notice-success is-dismissible';
        $message = __( 'Settings Updated.', 'learndash-advanced-quizzes' );

        printf( '<div class="%1$s"><p>%2$s</p></div>', esc_attr( $class ), esc_html( $message ) );
    }

    /**
     * Add plugin's menu
     */
    public function ld_advanced_quiz_edd_menu() {
        
        add_submenu_page(
            'learndash-lms',
            __( 'Advanced Quiz', 'learndash-advanced-quizzes' ),
            __( 'Advanced Quiz', 'learndash-advanced-quizzes' ),
            'manage_options',
            'ld-advanced-quiz-options',
            [ $this, 'ld_advanced_quiz_options' ]
        );
        
    }

    /**
     * Setting page data
     */
    public function ld_advanced_quiz_options() {
        ?>
<div id="wrap" class="ld_retake-settings-wrapper">
    <div id="icon-options-general" class="icon32"></div>
    <h1 class="ld-advanced-quiz-title"><?php echo __( 'Learndash Advanced Quiz Settings', 'learndash-advanced-quizzes' ); ?></h1>

    <div class="LD-Advance-quiz-nav">
        <?php
                $ld_retake_settings_sections = $this->ld_retake_get_setting_sections();
                foreach( $ld_retake_settings_sections as $key => $ld_retake_settings_section ) {
                    ?>
        <a href="?page=ld-advanced-quiz-options&tab=<?php echo $key; ?>"
            class="nav-tab <?php echo $this->page_tab == $key ? 'nav-tab-active' : ''; ?>">
            <i class="fa <?php echo $ld_retake_settings_section['icon']; ?>" aria-hidden="true"></i>
            <?php _e( $ld_retake_settings_section['title'], 'learndash-advanced-quizzes' ); ?>
        </a>
        <?php
                }
                ?>
    </div>

    <?php
            foreach( $ld_retake_settings_sections as $key => $ld_retake_settings_section ) {
                if( $this->page_tab == $key ) {
                    include( 'templates/' . $key . '.php' );
                }
            }
            ?>
</div>
<?php
    }

    /**
     * Learndash Advanced Quiz Settings Sections
     *
     * @return mixed|void
     */
    public function ld_retake_get_setting_sections() {

        $ld_retake_settings_sections = array(
            'general' => array(
                'title' => __( 'General Settings', 'learndash-advanced-quizzes' ),
                'icon' => 'fa-hashtag',
            ),
            
            /* 'license' => array(
                'title' => __( 'License Option', 'learndash-advanced-quizzes' ),
                'icon' => 'fa-hashtag',
            ) */
        );
        $ld_aq_enable_debug_log = get_option('ld_aq_enable_debug_log', '');
        if($ld_aq_enable_debug_log){
            $ld_retake_settings_sections['logs']=array(
                'title' => __( 'Debug Logs', 'quiz-report-by-category-pro' ),
                'icon' => 'fa-hashtag',
            );
            $ld_retake_settings_sections['systems-info']=array(
                'title' => __( 'System Information', 'quiz-report-by-category-pro' ),
                'icon' => 'fa-hashtag',
            );
        }


        return apply_filters( 'ld_retake_settings_sections', $ld_retake_settings_sections );

    }

    /**
     * Add footer branding
     *
     * @param $footer_text
     * @return mixed
     */
    function remove_footer_admin ( $footer_text ) {
        if( isset( $_GET['page'] ) && ( $_GET['page'] == 'ld-advanced-quiz-options' ) ) {
            _e('Fueled by <a href="http://www.wordpress.org" target="_blank">WordPress</a> | developed and designed by <a href="https://Bizworld.org" target="_blank">Bizworld</a></p>');
        } else {
            return $footer_text;
        }
    }
}

$GLOBALS['Learndash_Advanced_Quiz_Options'] = new Learndash_Advanced_Quiz_Options();