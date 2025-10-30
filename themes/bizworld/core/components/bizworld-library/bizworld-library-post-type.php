<?php
/**
 * Bizworld Library Custom Post Type
 * 
 * @package BizWorld
 */

if (!defined('ABSPATH')) {
    exit;
}

class Bizworld_Library_Post_Type {
    
    public function __construct() {
        add_action('init', array($this, 'register_post_type'));
        add_action('init', array($this, 'register_taxonomies'));
        add_action('add_meta_boxes', array($this, 'add_meta_boxes'));
        add_action('save_post_bizworld_library', array($this, 'save_meta_boxes'));
    }
    
    /**
     * Register Bizworld Library post type
     */
    public function register_post_type() {
        $labels = array(
            'name'                  => _x('Library Items', 'Post Type General Name', 'bzw-theme'),
            'singular_name'         => _x('Library Item', 'Post Type Singular Name', 'bzw-theme'),
            'menu_name'             => __('Bizworld Library', 'bzw-theme'),
            'name_admin_bar'        => __('Library Item', 'bzw-theme'),
            'archives'              => __('Library Archives', 'bzw-theme'),
            'attributes'            => __('Library Attributes', 'bzw-theme'),
            'parent_item_colon'     => __('Parent Library Item:', 'bzw-theme'),
            'all_items'             => __('All Library Items', 'bzw-theme'),
            'add_new_item'          => __('Add New Library Item', 'bzw-theme'),
            'add_new'               => __('Add New', 'bzw-theme'),
            'new_item'              => __('New Library Item', 'bzw-theme'),
            'edit_item'             => __('Edit Library Item', 'bzw-theme'),
            'update_item'           => __('Update Library Item', 'bzw-theme'),
            'view_item'             => __('View Library Item', 'bzw-theme'),
            'view_items'            => __('View Library Items', 'bzw-theme'),
            'search_items'          => __('Search Library Item', 'bzw-theme'),
            'not_found'             => __('Not found', 'bzw-theme'),
            'not_found_in_trash'    => __('Not found in Trash', 'bzw-theme'),
            'featured_image'        => __('Featured Image', 'bzw-theme'),
            'set_featured_image'    => __('Set featured image', 'bzw-theme'),
            'remove_featured_image' => __('Remove featured image', 'bzw-theme'),
            'use_featured_image'    => __('Use as featured image', 'bzw-theme'),
            'insert_into_item'      => __('Insert into library item', 'bzw-theme'),
            'uploaded_to_this_item' => __('Uploaded to this library item', 'bzw-theme'),
            'items_list'            => __('Library items list', 'bzw-theme'),
            'items_list_navigation' => __('Library items list navigation', 'bzw-theme'),
            'filter_items_list'     => __('Filter library items list', 'bzw-theme'),
        );
        
        $args = array(
            'label'                 => __('Library Item', 'bzw-theme'),
            'description'           => __('Bizworld Library content items', 'bzw-theme'),
            'labels'                => $labels,
            'supports'              => array('title', 'editor', 'excerpt', 'thumbnail', 'author'),
            'hierarchical'          => false,
            'public'                => true,
            'show_ui'               => true,
            'show_in_menu'          => true,
            'menu_position'         => 25,
            'menu_icon'             => 'dashicons-book-alt',
            'show_in_admin_bar'     => true,
            'show_in_nav_menus'     => true,
            'can_export'            => true,
            'has_archive'           => true,
            'exclude_from_search'   => false,
            'publicly_queryable'    => true,
            'capability_type'       => 'post',
            'show_in_rest'          => true,
        );
        
        register_post_type('bizworld_library', $args);
    }
    
    /**
     * Register custom taxonomies
     */
    public function register_taxonomies() {
        // Library Topic taxonomy
        $topic_labels = array(
            'name'              => _x('Library Topics', 'taxonomy general name', 'bzw-theme'),
            'singular_name'     => _x('Library Topic', 'taxonomy singular name', 'bzw-theme'),
            'search_items'      => __('Search Topics', 'bzw-theme'),
            'all_items'         => __('All Topics', 'bzw-theme'),
            'parent_item'       => __('Parent Topic', 'bzw-theme'),
            'parent_item_colon' => __('Parent Topic:', 'bzw-theme'),
            'edit_item'         => __('Edit Topic', 'bzw-theme'),
            'update_item'       => __('Update Topic', 'bzw-theme'),
            'add_new_item'      => __('Add New Topic', 'bzw-theme'),
            'new_item_name'     => __('New Topic Name', 'bzw-theme'),
            'menu_name'         => __('Library Topics', 'bzw-theme'),
        );
        
        register_taxonomy('library_topic', array('bizworld_library'), array(
            'hierarchical'      => true,
            'labels'            => $topic_labels,
            'show_ui'           => true,
            'show_admin_column' => true,
            'query_var'         => true,
            'rewrite'           => array('slug' => 'library-topic'),
            'show_in_rest'      => true,
        ));
        
        // Content Type taxonomy
        $content_type_labels = array(
            'name'              => _x('Content Types', 'taxonomy general name', 'bzw-theme'),
            'singular_name'     => _x('Content Type', 'taxonomy singular name', 'bzw-theme'),
            'search_items'      => __('Search Content Types', 'bzw-theme'),
            'all_items'         => __('All Content Types', 'bzw-theme'),
            'parent_item'       => __('Parent Content Type', 'bzw-theme'),
            'parent_item_colon' => __('Parent Content Type:', 'bzw-theme'),
            'edit_item'         => __('Edit Content Type', 'bzw-theme'),
            'update_item'       => __('Update Content Type', 'bzw-theme'),
            'add_new_item'      => __('Add New Content Type', 'bzw-theme'),
            'new_item_name'     => __('New Content Type Name', 'bzw-theme'),
            'menu_name'         => __('Content Types', 'bzw-theme'),
        );
        
        register_taxonomy('content_type', array('bizworld_library'), array(
            'hierarchical'      => true,
            'labels'            => $content_type_labels,
            'show_ui'           => true,
            'show_admin_column' => true,
            'query_var'         => true,
            'rewrite'           => array('slug' => 'content-type'),
            'show_in_rest'      => true,
        ));
    }
    
    /**
     * Add meta boxes
     */
    public function add_meta_boxes() {
        add_meta_box(
            'bizworld_library_programs',
            __('Program Visibility', 'bzw-theme'),
            array($this, 'render_programs_meta_box'),
            'bizworld_library',
            'side',
            'high'
        );
    }
    
    /**
     * Render programs meta box
     */
    public function render_programs_meta_box($post) {
        wp_nonce_field('bizworld_library_programs_nonce', 'bizworld_library_programs_nonce');
        
        // Get saved programs
        $selected_programs = get_post_meta($post->ID, '_bizworld_library_programs', true);
        if (!is_array($selected_programs)) {
            $selected_programs = array();
        }
        
        // Get all program groups
        global $wpdb;
        $programs = $wpdb->get_results(
            "SELECT g.id, g.name 
             FROM {$wpdb->prefix}bp_groups g
             INNER JOIN {$wpdb->prefix}bp_groups_groupmeta gm ON g.id = gm.group_id
             WHERE gm.meta_key = 'collection_type' AND gm.meta_value = 'program'
             ORDER BY g.name ASC"
        );
        
        if (empty($programs)) {
            echo '<p>' . __('No programs found.', 'bzw-theme') . '</p>';
            return;
        }
        
        echo '<p>' . __('Select which programs can view this library item:', 'bzw-theme') . '</p>';
        echo '<div style="max-height: 300px; overflow-y: auto; border: 1px solid #ddd; padding: 10px; background: #f9f9f9;">';
        
        foreach ($programs as $program) {
            $checked = in_array($program->id, $selected_programs) ? 'checked' : '';
            echo '<label style="display: block; margin-bottom: 8px; padding: 5px; background: white; border-radius: 4px;">';
            echo '<input type="checkbox" name="bizworld_library_programs[]" value="' . esc_attr($program->id) . '" ' . $checked . ' style="margin-right: 8px;">';
            echo esc_html($program->name);
            echo '</label>';
        }
        
        echo '</div>';
        echo '<p class="description" style="margin-top: 10px;">' . __('Check the programs that should have access to this item. Leave all unchecked to show to all users.', 'bzw-theme') . '</p>';
    }
    
    /**
     * Save meta boxes
     */
    public function save_meta_boxes($post_id) {
        // Check nonce
        if (!isset($_POST['bizworld_library_programs_nonce']) || 
            !wp_verify_nonce($_POST['bizworld_library_programs_nonce'], 'bizworld_library_programs_nonce')) {
            return;
        }
        
        // Check autosave
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        // Check permissions
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        // Save programs
        if (isset($_POST['bizworld_library_programs'])) {
            $programs = array_map('intval', $_POST['bizworld_library_programs']);
            update_post_meta($post_id, '_bizworld_library_programs', $programs);
        } else {
            delete_post_meta($post_id, '_bizworld_library_programs');
        }
    }
}

// Initialize
new Bizworld_Library_Post_Type();
