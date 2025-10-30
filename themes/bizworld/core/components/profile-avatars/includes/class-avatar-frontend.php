<?php
/**
 * Avatar Frontend Handler
 * Handles frontend display, modal rendering, and user interactions
 */

if (!defined('ABSPATH')) {
    exit;
}

class BZW_Avatar_Frontend {
    private $core;

    public function __construct($core) {
        $this->core = $core;
        $this->init_hooks();
    }

    /**
     * Initialize frontend hooks
     */
    private function init_hooks() {
        // Override BuddyPress avatar display
        add_filter('bp_core_fetch_avatar_no_grav', '__return_true');
        add_filter('bp_disable_avatar_uploads', '__return_true'); 
        add_filter('bp_core_fetch_avatar', array($this, 'override_avatar_display'), 10, 2);
        
        // Add modal trigger to profile header
        add_action('bp_before_member_header_meta', array($this, 'add_avatar_modal_trigger'));
        
        // Enqueue scripts and styles
        add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'));
        
        // Add modal HTML to footer
        add_action('wp_footer', array($this, 'render_avatar_modal'));
    }

    /**
     * Override avatar display with predefined avatars
     */
    public function override_avatar_display($avatar, $params) {
        if (!isset($params['item_id'])) return $avatar;
        
        $user_id = $params['item_id'];
        $avatar_data = $this->core->get_user_avatar($user_id);
        
        if ($avatar_data) {
            $width = isset($params['width']) ? $params['width'] : 150;
            $height = isset($params['height']) ? $params['height'] : 150;
            $alt = isset($params['alt']) ? $params['alt'] : $avatar_data['name'];
            
            $avatar = sprintf(
                '<img src="%s" alt="%s" width="%d" height="%d" class="avatar avatar-%d photo" />',
                esc_url($avatar_data['url']),
                esc_attr($alt),
                intval($width),
                intval($height),
                intval($width)
            );
        }
        
        return $avatar;
    }

    /**
     * Add clickable avatar modal trigger to profile header
     */
    public function add_avatar_modal_trigger() {
        if (!bp_is_my_profile()) return;
        
        $current_user_id = bp_displayed_user_id();
        ?>
        <div class="bb-avatar-modal-trigger">
            <button type="button" id="bb-open-avatar-modal" class="bb-avatar-change-btn">
                <span class="bb-avatar-change-icon">📷</span>
                <span class="bb-avatar-change-text">Change Avatar</span>
            </button>
        </div>
        <?php
    }

    /**
     * Enqueue frontend assets
     */
    public function enqueue_assets() {
        if (!bp_is_user()) return;

        $component_url = get_stylesheet_directory_uri() . '/core/components/profile-avatars/assets/';

        wp_enqueue_style(
            'bb-avatar-selector', 
            $component_url . 'css/profile-avatars.css', 
            array(), 
            '1.0.1'
        );
        
        wp_enqueue_script(
            'bb-avatar-selector', 
            $component_url . 'js/profile-avatars.js', 
            array('jquery'), 
            '1.0.1', 
            true
        );
        
        wp_localize_script('bb-avatar-selector', 'bbAvatarSelector', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'user_id' => get_current_user_id(),
            'nonce' => wp_create_nonce('bb_avatar_nonce')
        ));
    }

    /**
     * Render avatar selection modal
     */
    public function render_avatar_modal() {
        if (!bp_is_my_profile()) return;
        
        $current_user_id = bp_displayed_user_id();
        $selected_avatar = get_user_meta($current_user_id, $this->core->get_meta_key(), true);
        $predefined_avatars = $this->core->get_predefined_avatars();
        ?>
        <div id="bb-avatar-modal" class="bb-avatar-modal" style="display: none;">
            <div class="bb-avatar-modal-overlay"></div>
            <div class="bb-avatar-modal-content">
                <div class="bb-avatar-modal-header">
                    <h3><?php esc_html_e('Choose Your Profile Photo', 'buddyboss'); ?></h3>
                    <button type="button" class="bb-avatar-modal-close" id="bb-close-avatar-modal">
                        <span>&times;</span>
                    </button>
                </div>
                
                <div class="bb-avatar-modal-body">
                    <div class="bb-avatar-selector-container">
                        <?php foreach ($predefined_avatars as $key => $avatar_data): ?>
                            <div class="bb-avatar-option<?php echo ($selected_avatar === $key ? ' selected' : ''); ?>" 
                                 data-avatar-key="<?php echo esc_attr($key); ?>" 
                                 data-avatar-name="<?php echo esc_attr($avatar_data['name']); ?>">
                                <img src="<?php echo esc_url($avatar_data['url']); ?>" 
                                     alt="<?php echo esc_attr($avatar_data['name']); ?>" 
                                     class="bb-avatar-preview" />
                                <span class="bb-avatar-name"><?php echo esc_html($avatar_data['name']); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <div class="bb-avatar-modal-footer">
                    <div id="bb-avatar-message" class="bb-avatar-message"></div>
                    <div class="bb-avatar-modal-actions">
                        <button type="button" id="bb-cancel-avatar-selection" class="button secondary">
                            <?php esc_html_e('Cancel', 'buddyboss'); ?>
                        </button>
                        <button type="button" id="bb-save-avatar-selection" class="button primary">
                            <?php esc_html_e('Save Selection', 'buddyboss'); ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
}
