<?php
/**
 * Avatar AJAX Handlers
 * Handles all AJAX requests for avatar functionality
 */

if (!defined('ABSPATH')) {
    exit;
}

class BZW_Avatar_Ajax {
    private $core;

    public function __construct($core) {
        $this->core = $core;
        $this->init_ajax_hooks();
    }

    /**
     * Initialize AJAX hooks
     */
    private function init_ajax_hooks() {
        // User avatar selection
        add_action('wp_ajax_bb_save_avatar_selection', array($this, 'ajax_save_avatar_selection'));
        
        // Admin avatar management
        add_action('wp_ajax_bb_admin_avatar_upload', array($this, 'ajax_admin_avatar_upload'));
        add_action('wp_ajax_bb_admin_avatar_delete', array($this, 'ajax_admin_avatar_delete'));
        add_action('wp_ajax_bb_admin_avatar_rename', array($this, 'ajax_admin_avatar_rename'));
    }

    /**
     * Handle user avatar selection save
     */
    public function ajax_save_avatar_selection() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'bb_avatar_nonce')) {
            wp_send_json_error('Invalid security token.');
        }

        $user_id = intval($_POST['user_id']);
        $selected_avatar = 'avatar_' . trim(str_replace('avatar_', '', sanitize_text_field($_POST['selected_avatar'])));

        // Check permissions
        if ($user_id !== get_current_user_id() && !current_user_can('edit_user', $user_id)) {
            wp_send_json_error('Permission denied.');
        }

        // Validate avatar selection
        $predefined_avatars = $this->core->get_predefined_avatars();
        if (!array_key_exists($selected_avatar, $predefined_avatars)) {
            wp_send_json_error('Invalid avatar selection.');
        }

        // Update user avatar
        $updated = $this->core->update_user_avatar($user_id, $selected_avatar);
        
        if ($updated !== false) {
            wp_send_json_success('Avatar updated successfully!');
        } else {
            wp_send_json_error('Failed to update avatar.');
        }
    }

    /**
     * Handle admin avatar upload
     */
    public function ajax_admin_avatar_upload() {
        // Check permissions
        if (!wp_verify_nonce($_POST['avatar_nonce'], 'bb_admin_avatar_nonce') || !current_user_can('manage_options')) {
            wp_send_json_error('Permission denied.');
        }

        $avatar_key = sanitize_key(str_replace(' ', '_', $_POST['avatar_key']));
        $avatar_name = ucwords(str_replace('_', ' ', $avatar_key));

        if (empty($_FILES['avatar_image']['name'])) {
            wp_send_json_error('No file uploaded.');
        }

        $uploaded_file = $_FILES['avatar_image'];
        $file_extension = pathinfo($uploaded_file['name'], PATHINFO_EXTENSION);
        $new_filename = $avatar_key . '.' . $file_extension;
        $target_path = $this->core->get_avatar_dir() . $new_filename;

        // Validate file type
        $allowed_types = array('jpg', 'jpeg', 'png', 'gif', 'webp');
        if (!in_array(strtolower($file_extension), $allowed_types)) {
            wp_send_json_error('Invalid file type. Please upload an image file.');
        }

        // Move uploaded file
        if (move_uploaded_file($uploaded_file['tmp_name'], $target_path)) {
            $avatar_url = $this->core->get_avatar_url() . $new_filename;
            
            // Add to predefined avatars
            $this->core->add_avatar($avatar_key, $avatar_name, $new_filename, $avatar_url);

            wp_send_json_success(array(
                'name' => $avatar_name,
                'key' => $avatar_key,
                'url' => $avatar_url
            ));
        } else {
            wp_send_json_error('Failed to move uploaded file.');
        }
    }

    /**
     * Handle admin avatar deletion
     */
    public function ajax_admin_avatar_delete() {
        // Check permissions
        if (!wp_verify_nonce($_POST['nonce'], 'bb_admin_avatar_nonce') || !current_user_can('manage_options')) {
            wp_send_json_error('Permission denied.');
        }

        $avatar_key = sanitize_key($_POST['avatar_key']);
        $predefined_avatars = $this->core->get_predefined_avatars();
        
        if (!isset($predefined_avatars[$avatar_key])) {
            wp_send_json_error('Avatar not found.');
        }

        $avatar_data = $predefined_avatars[$avatar_key];
        $file_path = $this->core->get_avatar_dir() . $avatar_data['file'];

        // Delete the file
        if (file_exists($file_path) && unlink($file_path)) {
            // Remove from predefined avatars array
            $this->core->remove_avatar($avatar_key);
            wp_send_json_success('Avatar deleted successfully.');
        } else {
            wp_send_json_error('Failed to delete avatar file.');
        }
    }

    /**
     * Handle admin avatar rename
     */
    public function ajax_admin_avatar_rename() {
        // Check permissions
        if (!wp_verify_nonce($_POST['nonce'], 'bb_admin_avatar_nonce') || !current_user_can('manage_options')) {
            wp_send_json_error('Permission denied.');
        }

        $avatar_key = $_POST['avatar_key'];
        $avatar_name = sanitize_text_field($_POST['avatar_name']);
        
        if (empty($avatar_name)) {
            wp_send_json_error('Avatar name cannot be empty.');
        }

        // Ensure the avatar key is in the correct format
        if (!str_starts_with($avatar_key, 'avatar_')) {
            $avatar_key = 'avatar_' . $avatar_key;
        }

        // Find the matching key
        $predefined_avatars = $this->core->get_predefined_avatars();
        $normalized_requested = strtolower(str_replace([' ', '_'], '', $avatar_key));
        $matching_key = null;
        
        foreach ($predefined_avatars as $key => $data) {
            $normalized_key = strtolower(str_replace([' ', '_'], '', $key));
            if ($normalized_key === $normalized_requested) {
                $matching_key = $key;
                break;
            }
        }

        if ($matching_key === null) {
            wp_send_json_error('Avatar not found.');
        }

        // Update the avatar name
        if ($this->core->rename_avatar($matching_key, $avatar_name)) {
            wp_send_json_success('Avatar renamed successfully.');
        } else {
            wp_send_json_error('Failed to rename avatar.');
        }
    }
}
