<?php
/**
 * BizWorld Admin Reports
 *
 * @package           BizWorld_Admin_Reports
 * @author            BizWorld
 * @copyright         2025 BizWorld
 * @license           GPL-2.0-or-later
 *
 * @wordpress-plugin
 * Plugin Name:       BizWorld Admin Reports
 * Description:       Admin reporting dashboard for schools and profile types.
 * Version:           1.0.5
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            BizWorld
 * Author URI:        https://labgenz.com/
 * Text Domain:       bizworld-admin-reports
 * License:           GPL v2 or later
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Update URI:        https://bizworld.com/plugins/bizworld-admin-reports
 */

declare(strict_types=1);
use BizWorld\AdminReports\Core\Loader;
// If this file is called directly, abort.
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('BIZWORLD_ADMIN_REPORTS_VERSION', '1.0.5');
define('BIZWORLD_ADMIN_REPORTS_PATH', plugin_dir_path(__FILE__));
define('BIZWORLD_ADMIN_REPORTS_URL', plugin_dir_url(__FILE__));
define('BIZWORLD_ADMIN_REPORTS_BASENAME', plugin_basename(__FILE__));
define('BIZWORLD_ADMIN_REPORTS_TEXTDOMAIN', 'bizworld-admin-reports');

// Core classes
$core_files = [
    'src/Core/Loader.php',
    'src/Core/AssetsManager.php',
    'src/Core/ShortcodeManager.php',
    'src/Core/AjaxHandler.php',
    'src/DataHandlers/DataFetcher.php',
    'src/DataHandlers/DataFormatter.php',
    'src/Groups/SchoolGroupReporter.php',
    'src/Groups/ProgramGroupReporter.php',
    'src/Reports/SchoolReport.php',
    'src/Reports/ProgramReport.php',
    'src/Reports/ClassroomReport.php'
];

// Load required files
$missing_files = [];
foreach ($core_files as $file) {
    $file_path = BIZWORLD_ADMIN_REPORTS_PATH . $file;
    if (file_exists($file_path)) {
        require_once $file_path;
    } else {
        $missing_files[] = $file;
    }
}

// Check if any files are missing
if (!empty($missing_files)) {
    add_action('admin_notices', function() use ($missing_files) {
        ?>
        <div class="notice notice-error">
            <p><?php _e('BizWorld Admin Reports: The following required files are missing:', 'bizworld-admin-reports'); ?></p>
            <ul>
                <?php foreach ($missing_files as $file): ?>
                    <li><?php echo esc_html($file); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php
    });
    return;
}

// Initialize the plugin
if (class_exists('\\BizWorld\\AdminReports\\Core\\Loader')) {
    \BizWorld\AdminReports\Core\Loader::get_instance();
} else {
    add_action('admin_notices', function() {
        ?>
        <div class="notice notice-error">
            <p><?php _e('BizWorld Admin Reports: Loader class not found. Please reinstall the plugin.', 'bizworld-admin-reports'); ?></p>
        </div>
        <?php
    });
}
