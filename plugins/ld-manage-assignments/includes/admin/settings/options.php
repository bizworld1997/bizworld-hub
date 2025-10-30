<?php

/**
 * LearnDash Manage Assignment
 *
 * Displays the LearnDash Manage Assignment Options.
 *
 * @author   WooNinjas
 * @category Admin
 * @package  LearnDash Manage Assignment/Plugin Options
 */


if (!defined('ABSPATH')) {
	exit;
}


/**
 * Class LD_Manage_Assignment_Options
 */
class LD_Manage_Assignment_Options
{

	public $page_tab;

	/**
	 * LD_Manage_Assignment_Options constructor.
	 */
	public function __construct()
	{
		$this->page_tab = isset($_GET['tab']) ? $_GET['tab'] : 'manage_assignment';
		add_action('admin_menu', array($this, 'ldpr_menu'));
		add_filter('admin_footer_text', [$this, 'remove_footer_admin']);
	}

	/**
	 * Add plugin's menu
	 */
	public function ldpr_menu()
	{

		add_submenu_page(
			'learndash-lms',
			__('Manage Assignment', 'learnDash-manage-assignment'),
			__('Manage Assignment', 'learnDash-manage-assignment'),
			'manage_options',
			'learndash_lms-ldpr',
			array($this, 'LD_Manage_Assignment_Data')
		);
	}

	/**
	 * Setting page data
	 */
	public function LD_Manage_Assignment_Data()
	{

?>
		<div id="wrap">
			<div id="icon-options-general" class="icon32"></div>
			<h1 class="ld-heading"><?php echo __('LearnDash Manage Assignment', 'learnDash-manage-assignment'); ?></h1>

			<div class="nav-tab-wrapper ld-nav-wrapper">
				<?php
				$ldpr_setting_sections = $this->ldpr_get_setting_sections();
				foreach ($ldpr_setting_sections as $key => $ldpr_settings_section) {
				?>
					<a href="?page=learndash_lms-ldpr&tab=<?php echo $key; ?>" class="nav-tab <?php echo $this->page_tab == $key ? 'nav-tab-active' : ''; ?>">
						<?php _e($ldpr_settings_section['title'], 'learnDash-manage-assignment'); ?>
					</a>
				<?php
				}
				?>
			</div>

			<?php
			foreach ($ldpr_setting_sections as $key => $ldpr_setting_section) {
				if ($this->page_tab == $key) {
					include 'templates/' . $key . '.php';
				}
			}
			?>
		</div>
<?php
	}

	/**
	 * LD_Manege_Assignment Settings Sections
	 *
	 * @return mixed|void
	 */
	public function ldpr_get_setting_sections()
	{

		$ldpr_settings_sections = array(

			'manage_assignment'         => array(
				'title' => __('Email Notification Settings', 'learnDash-manage-assignment'),
				// 'icon'  => 'admin-settings',
			),

		);


		return apply_filters('ldpr_settings_section', $ldpr_settings_sections);
	}

	/**
	 * Add footer branding
	 *
	 * @param $footer_text
	 * @return mixed
	 */
	function remove_footer_admin($footer_text)
	{
		if (isset($_GET['page']) && ($_GET['page'] == 'learndash_lms-ldpr')) {
			_e('Fueled by <a href="http://www.wordpress.org" target="_blank">WordPress</a> | designed & developed by <a href="https://wooninjas.com" target="_blank">The WooNinjas</a></p>');
		} else {
			return $footer_text;
		}
	}
}

$GLOBALS['LD_Manage_Assignment_Options'] = new LD_Manage_Assignment_Options();
