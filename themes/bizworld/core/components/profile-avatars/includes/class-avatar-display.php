<?php
/**
 * Avatar Display Handler
 * Handles avatar display overrides and frontend display logic
 */

if (!defined('ABSPATH')) {
    exit;
}

class BZW_Avatar_Display {
    private $core;

    public function __construct($core) {
        $this->core = $core;
        $this->init_hooks();
    }

    /**
     * Initialize display hooks
     */
    private function init_hooks() {
        add_filter('bp_core_fetch_avatar_no_grav', '__return_true');
        add_filter('bp_disable_avatar_uploads', '__return_true');
        add_filter('bp_core_fetch_avatar', array($this, 'override_avatar_display'), 10, 2);
        
        // Add avatar selector modal to profile pages
        add_action('bp_before_member_header', array($this, 'add_avatar_selector_modal'));
        
        // Enqueue scripts and styles
        add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'));
    }

    /**
     * Override BuddyPress avatar display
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
     * Add avatar selector modal to profile pages
     */
    public function add_avatar_selector_modal() {
        if (!bp_is_user() || !bp_is_my_profile()) {
            return;
        }
        
        $current_user_id = bp_displayed_user_id();
        $selected_avatar = get_user_meta($current_user_id, $this->core->get_meta_key(), true);
        $predefined_avatars = $this->core->get_predefined_avatars();
        ?>
        
        <!-- Avatar Selector Modal -->
        <div id="bb-avatar-selector-modal" class="bb-avatar-modal" style="display: none;">
            <div class="bb-avatar-modal-overlay"></div>
            <div class="bb-avatar-modal-content">
                <div class="bb-avatar-modal-header">
                    <h3><?php esc_html_e('Choose Your Profile Photo', 'buddyboss'); ?></h3>
                    <button class="bb-avatar-modal-close" type="button">&times;</button>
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
                    <button type="button" id="bb-save-avatar-selection" class="button bb-save-btn">
                        <?php esc_html_e('Save Selection', 'buddyboss'); ?>
                    </button>
                    <div id="bb-avatar-message" class="bb-avatar-message"></div>
                </div>
            </div>
        </div>

        <!-- Add click handler to profile avatar -->
        <script type="text/javascript">
        document.addEventListener('DOMContentLoaded', function() {
            // Add click handler to profile avatar
            const profileAvatar = document.querySelector('#item-header-avatar img');
            const avatarModal = document.getElementById('bb-avatar-selector-modal');
            const modalClose = document.querySelector('.bb-avatar-modal-close');
            const modalOverlay = document.querySelector('.bb-avatar-modal-overlay');
            
            if (profileAvatar && avatarModal) {
                // Make profile avatar clickable
                profileAvatar.style.cursor = 'pointer';
                profileAvatar.title = '<?php esc_html_e('Click to change avatar', 'buddyboss'); ?>';
                
                profileAvatar.addEventListener('click', function() {
                    avatarModal.style.display = 'block';
                    document.body.style.overflow = 'hidden';
                });
                
                // Close modal handlers
                if (modalClose) {
                    modalClose.addEventListener('click', function() {
                        avatarModal.style.display = 'none';
                        document.body.style.overflow = '';
                    });
                }
                
                if (modalOverlay) {
                    modalOverlay.addEventListener('click', function() {
                        avatarModal.style.display = 'none';
                        document.body.style.overflow = '';
                    });
                }
                
                // Close on escape key
                document.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape' && avatarModal.style.display === 'block') {
                        avatarModal.style.display = 'none';
                        document.body.style.overflow = '';
                    }
                });
            }
        });
        </script>
        <?php
    }

    /**
     * Enqueue frontend assets
     */
    public function enqueue_assets() {
        if (!bp_is_user()) {
            return;
        }

        $asset_path = get_stylesheet_directory_uri() . '/core/components/profile-avatars/assets/';
        
        wp_enqueue_style(
            'bb-avatar-selector',
            $asset_path . 'css/profile-avatars.css',
            array(),
            '1.0.1'
        );

        wp_enqueue_script(
            'bb-avatar-selector',
            $asset_path . 'js/profile-avatars.js',
            array('jquery'),
            '1.0.1',
            true
        );

        // Localize script
        wp_localize_script('bb-avatar-selector', 'bbAvatarSelector', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'user_id' => get_current_user_id(),
            'nonce' => wp_create_nonce('bb_avatar_nonce')
        ));
    }
}
