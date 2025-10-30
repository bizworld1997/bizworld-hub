<?php
declare(strict_types=1);

namespace BizWorld\AdminReports\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Assets Manager
 *
 * Handles the registration and enqueuing of JS and CSS assets.
 *
 * @package    BizWorld_Admin_Reports
 * @subpackage BizWorld_Admin_Reports/Core
 */
class AssetsManager {
    /**
     * Instance of this class
     *
     * @var self|null
     */
    private static ?self $instance = null;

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
        add_action('admin_enqueue_scripts', [$this, 'register_admin_assets']);
        add_action('wp_enqueue_scripts', [$this, 'register_public_assets']);
    }

    /**
     * Register admin assets
     *
     * @return void
     */
    public function register_admin_assets(): void {
        // Register admin styles
        wp_register_style(
            'bizworld-admin-reports-admin',
            BIZWORLD_ADMIN_REPORTS_URL . 'admin/css/admin.css',
            [],
            '1.0.9'
        );

        // Register admin scripts
        wp_register_script(
            'bizworld-admin-reports-school-groups',
            BIZWORLD_ADMIN_REPORTS_URL . 'admin/js/modules/school-groups.js',
            ['jquery'],
            '1.1.0',
            true
        );

        wp_register_script(
            'bizworld-admin-reports-program-groups',
            BIZWORLD_ADMIN_REPORTS_URL . 'admin/js/modules/program-groups.js',
            ['jquery'],
            '1.0.2  ',
            true
        );

        wp_register_script(
            'bizworld-admin-reports-charts',
            BIZWORLD_ADMIN_REPORTS_URL . 'admin/js/modules/charts.js',
            ['jquery'],
            '1.0.1',
            true
        );

        wp_register_script(
            'bizworld-admin-reports-filters',
            BIZWORLD_ADMIN_REPORTS_URL . 'admin/js/modules/filters.js',
            ['jquery'],
            BIZWORLD_ADMIN_REPORTS_VERSION,
            true
        );

        wp_register_script(
            'bizworld-admin-reports-admin-main',
            BIZWORLD_ADMIN_REPORTS_URL . 'admin/js/admin-main.js',
            ['jquery', 'bizworld-admin-reports-school-groups', 'bizworld-admin-reports-program-groups', 'bizworld-admin-reports-charts', 'bizworld-admin-reports-filters'],
            BIZWORLD_ADMIN_REPORTS_VERSION,
            true
        );

        // Localize script with nonce and AJAX URL
        wp_localize_script('bizworld-admin-reports-admin-main', 'bizworldAdminReports', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('bizworld_admin_reports_nonce'),
            'currentUserId' => get_current_user_id(),
            'isAdmin' => current_user_can('manage_options'),
        ]);
    }

    /**
     * Register public assets
     *
     * @return void
     */
    public function register_public_assets(): void {
        // Register public styles
        wp_register_style(
            'bizworld-admin-reports-public',
            BIZWORLD_ADMIN_REPORTS_URL . 'public/css/public.css',
            [],
            '1.0.5'
        );
        
        // Register export styles
        wp_register_style(
            'bizworld-admin-reports-export-styles',
            BIZWORLD_ADMIN_REPORTS_URL . 'public/css/export-styles.css',
            [],
            '1.0.1'
        );

        // Register vendor libraries from CDN
        wp_register_script(
            'bizworld-admin-reports-papaparse',
            'https://cdnjs.cloudflare.com/ajax/libs/PapaParse/5.4.1/papaparse.min.js',
            [],
            '5.4.1',
            true
        );
        
        // Register export scripts
        wp_register_script(
            'bizworld-admin-reports-export-handler',
            BIZWORLD_ADMIN_REPORTS_URL . 'public/js/export/export-handler.js',
            ['jquery', 'bizworld-admin-reports-papaparse'],
            '1.0.9',
            true
        );
        
        wp_register_script(
            'bizworld-admin-reports-export-config',
            BIZWORLD_ADMIN_REPORTS_URL . 'public/js/export/export-config.js',
            ['jquery', 'bizworld-admin-reports-export-handler'],
            BIZWORLD_ADMIN_REPORTS_VERSION,
            true
        );
        
        wp_register_script(
            'bizworld-admin-reports-export-initializer',
            BIZWORLD_ADMIN_REPORTS_URL . 'public/js/export/export-initializer.js',
            ['jquery', 'bizworld-admin-reports-export-handler', 'bizworld-admin-reports-export-config'],
            BIZWORLD_ADMIN_REPORTS_VERSION,
            true
        );

        // Register public scripts
        wp_register_script(
            'bizworld-admin-reports-school-groups-report',
            BIZWORLD_ADMIN_REPORTS_URL . 'public/js/modules/school-groups-report.js',
            ['jquery'],
            '1.0.6',
            true
        );

        wp_register_script(
            'bizworld-admin-reports-data-visualization',
            BIZWORLD_ADMIN_REPORTS_URL . 'public/js/modules/data-visualization.js',
            ['jquery'],
            '1.0.5',
            true
        );
        
        // Register schools export functionality
        wp_register_script(
            'bizworld-admin-reports-schools-export',
            BIZWORLD_ADMIN_REPORTS_URL . 'public/js/modules/schools-export.js',
            ['jquery'],
            '1.0.0',
            true
        );
        
        // Register the same script from admin for frontend use
        if (!wp_script_is('bizworld-admin-reports-school-groups', 'registered')) {
            wp_register_script(
                'bizworld-admin-reports-school-groups',
                BIZWORLD_ADMIN_REPORTS_URL . 'admin/js/modules/school-groups.js',
                ['jquery'],
                '1.1.0',
                true
            );
        }
        
        if (!wp_script_is('bizworld-admin-reports-program-groups', 'registered')) {
            wp_register_script(
                'bizworld-admin-reports-program-groups',
                BIZWORLD_ADMIN_REPORTS_URL . 'admin/js/modules/program-groups.js',
                ['jquery'],
                '1.0.2',
                true
            );
        }
        
        wp_register_script(
            'bizworld-admin-reports-public-main',
            BIZWORLD_ADMIN_REPORTS_URL . 'public/js/public-main.js',
            ['jquery', 'bizworld-admin-reports-school-groups-report', 'bizworld-admin-reports-data-visualization', 'bizworld-admin-reports-school-groups', 'bizworld-admin-reports-program-groups'],
            '1.0.5',
            true
        );

        // Localize script with nonce and AJAX URL
        wp_localize_script('bizworld-admin-reports-public-main', 'bizworldAdminReports', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('bizworld_admin_reports_nonce'),
            'currentUserId' => get_current_user_id(),
            'isAdmin' => current_user_can('manage_options'),
            'version' => '1.0.5',
            'debug' => true
        ]);
    }

    /**
     * Enqueue admin assets
     *
     * @return void
     */
    public function enqueue_admin_assets(): void {
        wp_enqueue_style('bizworld-admin-reports-admin');
        wp_enqueue_script('bizworld-admin-reports-admin-main');
    }

    /**
     * Enqueue public assets
     *
     * @return void
     */
    public function enqueue_public_assets(): void {
        wp_enqueue_style('bizworld-admin-reports-public');
        wp_enqueue_style('bizworld-admin-reports-export-styles');
        
        // Enqueue export scripts
        wp_enqueue_script('bizworld-admin-reports-papaparse');
        wp_enqueue_script('bizworld-admin-reports-export-handler');
        wp_enqueue_script('bizworld-admin-reports-export-config');
        wp_enqueue_script('bizworld-admin-reports-export-initializer');
        
        // Make sure all required scripts are enqueued
        wp_enqueue_script('bizworld-admin-reports-school-groups');
        wp_enqueue_script('bizworld-admin-reports-program-groups');
        wp_enqueue_script('bizworld-admin-reports-school-groups-report');
        wp_enqueue_script('bizworld-admin-reports-data-visualization');
        wp_enqueue_script('bizworld-admin-reports-schools-export');
        wp_enqueue_script('bizworld-admin-reports-public-main');
        
        // Debug message to console
        wp_add_inline_script('bizworld-admin-reports-public-main', 'console.log("BizWorld Admin Reports scripts loaded v1.0.5");', 'before');
    }
}
