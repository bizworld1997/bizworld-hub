<?php
/**
 * Avatar Admin Panel
 * Handles admin interface for avatar management
 */

if (!defined('ABSPATH')) {
    exit;
}

class BZW_Avatar_Admin {
    private $core;

    public function __construct($core) {
        $this->core = $core;
        $this->init_hooks();
    }

    /**
     * Initialize admin hooks
     */
    private function init_hooks() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
    }

    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_submenu_page(
            'buddyboss-platform',
            'Avatars',
            'Avatars',
            'manage_options',
            'buddyboss-avatars',
            array($this, 'admin_page') 
        );
    }

    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets($hook) {
        if ('buddyboss-platform_page_buddyboss-avatars' !== $hook) {
            return;
        }

        wp_enqueue_media();
        wp_enqueue_script('jquery');
    }

    /**
     * Admin page content
     */
    public function admin_page() {
        $predefined_avatars = $this->core->get_predefined_avatars();
        ?>
        <div class="wrap">
            <h1>Predefined Avatars Management</h1>
            
            <?php $this->render_upload_section(); ?>
            <?php $this->render_avatars_grid($predefined_avatars); ?>
            <?php $this->render_instructions(); ?>
            <?php $this->render_rename_modal(); ?>
            <?php $this->render_admin_scripts(); ?>
        </div>
        <?php
    }

    /**
     * Render upload section
     */
    private function render_upload_section() {
        ?>
        <div class="card">
            <h2>Upload New Avatar</h2>
            <form id="bb-admin-avatar-upload" method="post" enctype="multipart/form-data">
                <?php wp_nonce_field('bb_admin_avatar_nonce', 'avatar_nonce'); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row">Avatar Name</th>
                        <td><input type="text" name="avatar_key" required placeholder="e.g., My Avatar Name" /></td>
                    </tr>
                    <tr>
                        <th scope="row">Avatar Image</th>
                        <td><input type="file" name="avatar_image" accept="image/*" required /></td>
                    </tr>
                </table>
                <div class="bb-avatar-upload-status" style="display:none; margin: 10px 0;"></div>
                <?php submit_button('Upload Avatar'); ?>
            </form>
        </div>
        <?php
    }

    /**
     * Render avatars grid
     */
    private function render_avatars_grid($predefined_avatars) {
        ?>
        <div class="card">
            <h2>Current Predefined Avatars</h2>
            <div id="bb-avatars-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-top: 20px;">
                <?php foreach ($predefined_avatars as $key => $avatar_data): ?>
                    <div class="bb-avatar-item" style="text-align: center; padding: 15px; border: 1px solid #ddd; border-radius: 8px;">
                        <img src="<?php echo esc_url($avatar_data['url']); ?>" 
                             alt="<?php echo esc_attr($avatar_data['name']); ?>" 
                             style="width: 100px; height: 100px; border-radius: 50%; object-fit: cover; border: 2px solid #ddd;" />
                        <h4><?php echo esc_html($avatar_data['name']); ?></h4>
                        <div class="bb-avatar-actions" style="display: flex; flex-direction: column; align-items: center; gap: 8px;">
                            <code><?php echo esc_html($key); ?></code>
                            <div class="bb-avatar-buttons" style="display: flex; gap: 8px;">
                                <button type="button" class="button rename-avatar" 
                                        data-avatar-key="<?php echo esc_attr($key); ?>" 
                                        data-avatar-name="<?php echo esc_attr($avatar_data['name']); ?>">
                                    Rename
                                </button>
                                <button type="button" class="button delete-avatar" 
                                        data-avatar-key="<?php echo esc_attr($key); ?>">
                                    Delete Avatar
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }

    /**
     * Render instructions section
     */
    private function render_instructions() {
        ?>
        <div class="card">
            <h2>Setup Instructions</h2>
            <ol>
                <li>Upload your predefined avatar images to <code><?php echo esc_html($this->core->get_avatar_dir()); ?></code></li>
                <li>Or use the upload form above to add new avatars</li>
                <li>Users can now select from these predefined avatars by clicking on their profile photo</li>
                <li>Avatar uploads are automatically disabled when this plugin is active</li>
            </ol>
            <h3>Directory Information</h3>
            <p><strong>Avatar Directory:</strong> <code><?php echo esc_html($this->core->get_avatar_dir()); ?></code></p>
            <p><strong>Avatar URL:</strong> <code><?php echo esc_html($this->core->get_avatar_url()); ?></code></p>
        </div>
        <?php
    }

    /**
     * Render rename modal
     */
    private function render_rename_modal() {
        ?>
        <div id="bb-rename-avatar-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 999999;">
            <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 20px; border-radius: 8px; min-width: 300px;">
                <h3>Rename Avatar</h3>
                <form id="bb-rename-avatar-form">
                    <input type="hidden" id="rename-avatar-key" name="avatar_key" />
                    <p>
                        <label for="rename-avatar-name">New Name:</label><br/>
                        <input type="text" id="rename-avatar-name" name="avatar_name" required style="width: 100%; margin-top: 5px;" />
                    </p>
                    <div class="bb-rename-status" style="margin: 10px 0;"></div>
                    <div style="display: flex; gap: 10px; justify-content: flex-end;">
                        <button type="button" class="button" onclick="jQuery('#bb-rename-avatar-modal').hide();">Cancel</button>
                        <button type="submit" class="button button-primary">Save</button>
                    </div>
                </form>
            </div>
        </div>
        <?php
    }

    /**
     * Render admin scripts
     */
    private function render_admin_scripts() {
        ?>
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            // Handle avatar upload
            $('#bb-admin-avatar-upload').on('submit', function(e) {
                e.preventDefault();
                
                var formData = new FormData(this);
                formData.append('action', 'bb_admin_avatar_upload');
                
                var $form = $(this);
                var $status = $form.find('.bb-avatar-upload-status');
                var $submit = $form.find('input[type="submit"]');
                
                $submit.prop('disabled', true);
                $status.html('Uploading...').show();
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        if (response.success) {
                            $status.html('Avatar uploaded successfully!').addClass('notice notice-success');
                            // Add new avatar to grid
                            var newAvatar = response.data;
                            var avatarHtml = '<div class="bb-avatar-item" style="text-align: center; padding: 15px; border: 1px solid #ddd; border-radius: 8px;">' +
                                '<img src="' + newAvatar.url + '" alt="' + newAvatar.name + '" style="width: 100px; height: 100px; border-radius: 50%; object-fit: cover; border: 2px solid #ddd;" />' +
                                '<h4>' + newAvatar.name + '</h4>' +
                                '<div class="bb-avatar-actions" style="display: flex; flex-direction: column; align-items: center; gap: 8px;">' +
                                '<code>' + newAvatar.key + '</code>' +
                                '<div class="bb-avatar-buttons" style="display: flex; gap: 8px;">' +
                                '<button type="button" class="button rename-avatar" data-avatar-key="' + newAvatar.key + '" data-avatar-name="' + newAvatar.name + '">Rename</button>' +
                                '<button type="button" class="button delete-avatar" data-avatar-key="' + newAvatar.key + '">Delete Avatar</button>' +
                                '</div>' +
                                '</div>' +
                                '</div>';
                            $('#bb-avatars-grid').append(avatarHtml);
                            // Reset form
                            $form[0].reset();
                        } else {
                            $status.html('Error: ' + response.data).addClass('notice notice-error');
                        }
                    },
                    error: function() {
                        $status.html('Upload failed. Please try again.').addClass('notice notice-error');
                    },
                    complete: function() {
                        $submit.prop('disabled', false);
                    }
                });
            });

            // Handle avatar deletion
            $(document).on('click', '.delete-avatar', function() {
                if (!confirm('Are you sure you want to delete this avatar? This action cannot be undone.')) {
                    return;
                }

                var $button = $(this);
                var $item = $button.closest('.bb-avatar-item');
                var avatarKey = $button.data('avatar-key');

                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'bb_admin_avatar_delete',
                        avatar_key: avatarKey,
                        nonce: '<?php echo wp_create_nonce("bb_admin_avatar_nonce"); ?>'
                    },
                    beforeSend: function() {
                        $button.prop('disabled', true).text('Deleting...');
                    },
                    success: function(response) {
                        if (response.success) {
                            $item.fadeOut(300, function() {
                                $(this).remove();
                            });
                        } else {
                            alert('Error: ' + response.data);
                            $button.prop('disabled', false).text('Delete Avatar');
                        }
                    },
                    error: function() {
                        alert('Failed to delete avatar. Please try again.');
                        $button.prop('disabled', false).text('Delete Avatar');
                    }
                });
            });

            // Handle avatar rename
            $(document).on('click', '.rename-avatar', function() {
                var $button = $(this);
                var avatarKey = $button.data('avatar-key');
                var avatarName = $button.data('avatar-name');
                
                $('#rename-avatar-key').val(avatarKey);
                $('#rename-avatar-name').val(avatarName);
                $('#bb-rename-avatar-modal').show();
            });

            $('#bb-rename-avatar-form').on('submit', function(e) {
                e.preventDefault();
                
                var $form = $(this);
                var $status = $form.find('.bb-rename-status');
                var $submit = $form.find('button[type="submit"]');
                
                $submit.prop('disabled', true);
                $status.html('Renaming...').removeClass('notice notice-success notice-error');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'bb_admin_avatar_rename',
                        avatar_key: $('#rename-avatar-key').val(),
                        avatar_name: $('#rename-avatar-name').val(),
                        nonce: '<?php echo wp_create_nonce("bb_admin_avatar_nonce"); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            $status.html('Avatar renamed successfully!').addClass('notice notice-success');
                            // Update the avatar name in the grid
                            var $item = $('.bb-avatar-item').find('[data-avatar-key="' + $('#rename-avatar-key').val() + '"]').closest('.bb-avatar-item');
                            $item.find('h4').text($('#rename-avatar-name').val());
                            $item.find('.rename-avatar').data('avatar-name', $('#rename-avatar-name').val());
                            // Close modal after short delay
                            setTimeout(function() {
                                $('#bb-rename-avatar-modal').hide();
                            }, 1500);
                        } else {
                            $status.html('Error: ' + response.data).addClass('notice notice-error');
                        }
                    },
                    error: function() {
                        $status.html('Failed to rename avatar. Please try again.').addClass('notice notice-error');
                    },
                    complete: function() {
                        $submit.prop('disabled', false);
                    }
                });
            });
        });
        </script>
        <?php
    }
}
