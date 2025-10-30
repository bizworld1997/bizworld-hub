<?php
declare(strict_types=1);

namespace BizWorld\AdminReports\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Shortcode Manager
 *
 * Handles the registration and execution of shortcodes.
 *
 * @package    BizWorld_Admin_Reports
 * @subpackage BizWorld_Admin_Reports/Core
 */
class ShortcodeManager {
    /**
     * Instance of this class
     *
     * @var self|null
     */
    private static ?self $instance = null;

    /**
     * Asset Manager instance
     *
     * @var AssetsManager
     */
    private AssetsManager $assets_manager;

    /**
     * Get class instance | singleton pattern
     *
     * @return self
     */
    public static function get_instance(): self {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Initialize the class
     *
     * @return void
     */
    public function init(): void {
        $this->assets_manager = AssetsManager::get_instance();
        
        add_shortcode('biz_admin_reports', [$this, 'render_admin_reports']);
    }

    /**
     * Render the admin reports shortcode
     *
     * @param array $atts Shortcode attributes.
     * @return string Shortcode output.
     */
    public function render_admin_reports(array $atts = []): string {
        // Parse shortcode attributes
        $atts = shortcode_atts([
            'report_type' => 'schools', // Default to schools report
        ], $atts, 'biz_admin_reports');
        
        // Enqueue necessary assets
        $this->assets_manager->enqueue_public_assets();
        
        // Start output buffer
        ob_start();
        
        // Include the template
        require_once BIZWORLD_ADMIN_REPORTS_PATH . 'public/partials/shortcode-display.php';
        
        // Return the buffer content
        return ob_get_clean();
    }
}
