<?php
/**
 * Shortcode Display Template
 *
 * @package    BizWorld_Admin_Reports
 * @subpackage BizWorld_Admin_Reports/public/partials
 */

// If this file is called directly, abort.
if (!defined('ABSPATH')) {
    exit;
}

if(!current_user_can('manage_options')) {
    echo '<p style="margin-left: 40px;">' . esc_html__('You do not have permission to view this report.', 'bizworld-admin-reports') . '</p>';
    return;
}
// Get tabs
$tabs = apply_filters('bizworld_admin_reports_tabs', []);

// Sort tabs by order
uasort($tabs, function($a, $b) {
    return ($a['order'] ?? 10) <=> ($b['order'] ?? 10);
});

// Get active tab
$active_tab = isset($_GET['tab']) && array_key_exists($_GET['tab'], $tabs) ? sanitize_key($_GET['tab']) : key($tabs);

?>

<div class="bizworld-admin-reports-container">
    <h2 class="bizworld-admin-reports-title">
        <?php echo esc_html__('BizWorld Admin Reports', 'bizworld-admin-reports'); ?>
    </h2>
    
    <?php if (!empty($tabs)) : ?>
        <div class="bizworld-admin-reports-tabs">
            <ul class="bizworld-admin-reports-tabs-nav">
                <?php foreach ($tabs as $tab_id => $tab) : ?>
                    <li class="bizworld-admin-reports-tab-item<?php echo $tab_id === $active_tab ? ' active' : ''; ?>">
                        <a href="#<?php echo esc_attr($tab_id); ?>" data-tab="<?php echo esc_attr($tab_id); ?>">
                            <?php if (!empty($tab['icon'])) : ?>
                                <span class="dashicons <?php echo esc_attr($tab['icon']); ?>"></span>
                            <?php endif; ?>
                            <?php echo esc_html($tab['label']); ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
            
            <div class="bizworld-admin-reports-tabs-content">
                <?php foreach ($tabs as $tab_id => $tab) : ?>
                    <div id="<?php echo esc_attr($tab_id); ?>" class="bizworld-admin-reports-tab-content<?php echo $tab_id === $active_tab ? ' active' : ''; ?>">
                        <?php do_action('bizworld_admin_reports_content_' . $tab_id); ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php else : ?>
        <div class="bizworld-admin-reports-no-tabs">
            <p><?php echo esc_html__('No reports available.', 'bizworld-admin-reports'); ?></p>
        </div>
    <?php endif; ?>
</div>
