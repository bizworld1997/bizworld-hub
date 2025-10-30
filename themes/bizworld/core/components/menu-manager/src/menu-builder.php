<?php
/**
 * Centralized Menu Builder for BuddyPanel
 * Replaces AJAX-heavy approach with server-side generation
 */

require_once dirname(__FILE__) . '/MenuDisplay.php';
require_once dirname(__FILE__) . '/MenuData.php';

class BZW_Menu_Builder {
    private $menu_data;
    private $cache_group = 'bzw_menus';
    private $cache_expiration = HOUR_IN_SECONDS;
    private $log_file;
    
    public function __construct() {
        $this->log_file = get_template_directory() . '/core/components/testing.log';
        $this->log("BZW_Menu_Builder constructor called");
        
        try {
            $user_id = get_current_user_id();
            $current_user = wp_get_current_user();
            $user_roles = $current_user->roles;
            
            $this->log("User ID: " . $user_id);
            $this->log("User roles: " . implode(', ', $user_roles));
            $this->log("User capabilities: " . print_r($current_user->allcaps, true));
            
            // Initialize MenuData with user information
            $this->menu_data = new MenuData($user_id, $user_roles, $this->log_file);
            
        } catch (Exception $e) {
            $this->log("ERROR in constructor: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Log helper method
     */
    private function log($message) {
        return; // Disable logging as per request
        $timestamp = date('Y-m-d H:i:s');
        $log_entry = "[{$timestamp}] BZW_Menu_Builder: {$message}\n";
        file_put_contents($this->log_file, $log_entry, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Main method to build complete menu structure
     */
    public function build_menu() {
        $this->log("build_menu() called");
        
        try {
            $cache_key = 'menu_' . get_current_user_id();
            $cached = wp_cache_get($cache_key, $this->cache_group);
            
            if ($cached !== false) {
                $this->log("Returning cached menu data");
                return $cached;
            }
            
            $this->log("Building fresh menu data");
            
            $menu_data = [
                'user_access' => $this->menu_data->get_user_access_level(),
                'collections' => $this->menu_data->get_user_collections(),
                'components' => $this->menu_data->get_user_components(),
                'ui_mode' => $this->menu_data->determine_ui_mode()
            ];
            
            $this->log("Menu data built successfully");
            $this->log("User access: " . $menu_data['user_access']);
            $this->log("Collections count: " . count($menu_data['collections']));
            
            wp_cache_set($cache_key, $menu_data, $this->cache_group, $this->cache_expiration);
            
            return $menu_data;
            
        } catch (Exception $e) {
            $this->log("ERROR in build_menu(): " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Render menu HTML using MenuDisplay
     */
    public function render_menu_html($menu_data) {
        $menuDisplay = new MenuDisplay();
        return $menuDisplay->render_menu_html($menu_data);
    }
}