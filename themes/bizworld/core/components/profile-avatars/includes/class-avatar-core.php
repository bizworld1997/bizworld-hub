<?php
/**
 * Avatar Core Management
 * Handles avatar directory setup, predefined avatars loading, and core functionality
 */

if (!defined('ABSPATH')) {
    exit;
}

class BZW_Avatar_Core {
    private $predefined_avatars = array();
    private $meta_key = 'bb_selected_avatar';
    private $avatar_dir;
    private $avatar_url;

    public function __construct() {
        $this->setup_avatar_directory();
        $this->setup_predefined_avatars();
    }

    /**
     * Setup avatar directory paths
     */
    private function setup_avatar_directory() {
        $upload_dir = wp_upload_dir();
        $this->avatar_dir = $upload_dir['basedir'] . '/predefined-avatars/';
        $this->avatar_url = $upload_dir['baseurl'] . '/predefined-avatars/';
        
        if (!file_exists($this->avatar_dir)) {
            wp_mkdir_p($this->avatar_dir);
        }
    }

    /**
     * Load predefined avatars from options or directory
     */
    private function setup_predefined_avatars() {
        // First try to get from options
        $saved_avatars = get_option('bb_predefined_avatars', array());
        if (!empty($saved_avatars)) {
            $this->predefined_avatars = $saved_avatars;
            return;
        }

        // If not in options, load from directory
        $this->predefined_avatars = array();
        if (is_dir($this->avatar_dir)) {
            $files = scandir($this->avatar_dir);
            foreach ($files as $file) {
                if ($file === '.' || $file === '..') continue;
                $file_info = pathinfo($file);
                if (in_array(strtolower($file_info['extension']), array('jpg', 'jpeg', 'png', 'gif', 'webp'))) {
                    $key = 'avatar_' . trim($file_info['filename']);
                    $display_name = ucwords(str_replace(['-', '_'], ' ', trim($file_info['filename'])));
                    $this->predefined_avatars[$key] = array(
                        'name' => $display_name,
                        'file' => $file,
                        'url' => $this->avatar_url . $file
                    );
                }
            }
        }
        
        $this->predefined_avatars = apply_filters('bb_predefined_avatars', $this->predefined_avatars);
        
        // Save to options
        update_option('bb_predefined_avatars', $this->predefined_avatars);
    }

    /**
     * Get predefined avatars
     */
    public function get_predefined_avatars() {
        return $this->predefined_avatars;
    }

    /**
     * Get user's selected avatar
     */
    public function get_user_avatar($user_id) {
        $selected_avatar = get_user_meta($user_id, $this->meta_key, true);
        if (!empty($selected_avatar) && isset($this->predefined_avatars[$selected_avatar])) {
            return $this->predefined_avatars[$selected_avatar];
        }
        return false;
    }

    /**
     * Update user's selected avatar
     */
    public function update_user_avatar($user_id, $avatar_key) {
        if (array_key_exists($avatar_key, $this->predefined_avatars)) {
            $updated = update_user_meta($user_id, $this->meta_key, $avatar_key);
            if ($updated !== false && function_exists('bp_core_delete_existing_avatar')) {
                bp_core_delete_existing_avatar(array('item_id' => $user_id));
            }
            return $updated;
        }
        return false;
    }

    /**
     * Add new avatar to predefined list
     */
    public function add_avatar($key, $name, $file, $url) {
        $this->predefined_avatars[$key] = array(
            'name' => $name,
            'file' => $file,
            'url' => $url
        );
        update_option('bb_predefined_avatars', $this->predefined_avatars);
    }

    /**
     * Remove avatar from predefined list
     */
    public function remove_avatar($key) {
        if (isset($this->predefined_avatars[$key])) {
            unset($this->predefined_avatars[$key]);
            update_option('bb_predefined_avatars', $this->predefined_avatars);
            return true;
        }
        return false;
    }

    /**
     * Rename avatar
     */
    public function rename_avatar($key, $new_name) {
        if (isset($this->predefined_avatars[$key])) {
            $this->predefined_avatars[$key]['name'] = $new_name;
            update_option('bb_predefined_avatars', $this->predefined_avatars);
            return true;
        }
        return false;
    }

    /**
     * Get avatar directory path
     */
    public function get_avatar_dir() {
        return $this->avatar_dir;
    }

    /**
     * Get avatar URL path
     */
    public function get_avatar_url() {
        return $this->avatar_url;
    }

    /**
     * Get meta key
     */
    public function get_meta_key() {
        return $this->meta_key;
    }
}
