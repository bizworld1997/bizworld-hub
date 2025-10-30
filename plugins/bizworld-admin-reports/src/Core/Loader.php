<?php
declare(strict_types=1);

namespace BizWorld\AdminReports\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Main loader class for BizWorld Admin Reports
 *
 * Handles initialization, activation, deactivation, and component management.
 *
 * @package    BizWorld_Admin_Reports
 * @subpackage BizWorld_Admin_Reports/Core
 */
class Loader {
    /**
     * Instance of this class
     *
     * @var self|null
     */
    private static ?self $instance = null;

    /**
     * Container for storing plugin components
     *
     * @var array<string, object>
     */
    private array $container = [];

    /**
     * Plugin components that need initialization
     *
     * @var array<string, class-string>
     */
    private array $components = [];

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
     * Private constructor to prevent direct creation
     */
    private function __construct() {
        $this->define_components();
        $this->init_hooks();
    }

    /**
     * Define plugin components
     *
     * @return void
     */
    private function define_components(): void {
        $this->components = [
            'core.assets'              => \BizWorld\AdminReports\Core\AssetsManager::class,
            'core.shortcode'           => \BizWorld\AdminReports\Core\ShortcodeManager::class,
            'core.ajax'                => \BizWorld\AdminReports\Core\AjaxHandler::class,
            
            'data.fetcher'             => \BizWorld\AdminReports\DataHandlers\DataFetcher::class,
            'data.formatter'           => \BizWorld\AdminReports\DataHandlers\DataFormatter::class,
            
            'groups.school_reporter'   => \BizWorld\AdminReports\Groups\SchoolGroupReporter::class,
            'groups.program_reporter'  => \BizWorld\AdminReports\Groups\ProgramGroupReporter::class,
            
            'reports.schools'          => \BizWorld\AdminReports\Reports\SchoolReport::class,
            'reports.programs'         => \BizWorld\AdminReports\Reports\ProgramReport::class,
            'reports.classrooms'       => \BizWorld\AdminReports\Reports\ClassroomReport::class,
        ];
    }

    /**
     * Initialize WordPress hooks
     *
     * @return void
     */
    private function init_hooks(): void {
        // Plugin activation/deactivation
        register_activation_hook(BIZWORLD_ADMIN_REPORTS_PATH . 'bizworld-admin-reports.php', [self::class, 'activate']);
        register_deactivation_hook(BIZWORLD_ADMIN_REPORTS_PATH . 'bizworld-admin-reports.php', [self::class, 'deactivate']);

        // Initialize components after plugins loaded
        add_action('plugins_loaded', [$this, 'init_components'], 20);

        // Load textdomain
        add_action('init', [$this, 'load_textdomain']);
    }

    /**
     * Initialize plugin components
     *
     * @return void
     */
    public function init_components(): void {
        foreach ($this->components as $key => $class) {
            if (!isset($this->container[$key])) {
                if (method_exists($class, 'get_instance')) {
                    $this->container[$key] = $class::get_instance();
                } else {
                    $this->container[$key] = new $class();
                }

                // Call init method if it exists
                if (method_exists($this->container[$key], 'init')) {
                    $this->container[$key]->init();
                }
            }
        }
        do_action('bizworld_admin_reports_loaded');
    }

    /**
     * Plugin activation handler
     *
     * @return void
     */
    public static function activate(): void {
        // Activation logic here
        flush_rewrite_rules();
    }

    /**
     * Plugin deactivation handler
     *
     * @return void
     */
    public static function deactivate(): void {
        // Deactivation logic here
        flush_rewrite_rules();
    }

    /**
     * Load plugin textdomain
     *
     * @return void
     */
    public function load_textdomain(): void {
        load_plugin_textdomain(
            BIZWORLD_ADMIN_REPORTS_TEXTDOMAIN,
            false,
            dirname(plugin_basename(BIZWORLD_ADMIN_REPORTS_PATH . 'bizworld-admin-reports.php')) . '/languages'
        );
    }

    /**
     * Get a component from container
     *
     * @param string $key The component key.
     * @return object|null The component instance or null if not found.
     */
    public function get_component(string $key): ?object {
        if (!isset($this->container[$key]) && isset($this->components[$key])) {
            $this->container[$key] = new $this->components[$key]();
        }
        return $this->container[$key] ?? null;
    }

    /**
     * Prevent cloning
     */
    private function __clone() {}

    /**
     * Prevent unserializing
     *
     * @throws \Exception When attempting to unserialize.
     */
    public function __wakeup() {
        throw new \Exception('Cannot unserialize singleton');
    }
}
