<?php
class Bzw_Collections_Ajax {

    public function __construct() {
        add_action('wp_ajax_get_bp_groups', [$this, 'get_bp_groups']);
        add_action('wp_ajax_nopriv_get_bp_groups', [$this, 'get_bp_groups']);

        add_action('wp_ajax_get_group_components', [$this, 'get_group_components']);
        add_action('wp_ajax_nopriv_get_group_components', [$this, 'get_group_components']);

        add_action('wp_ajax_get_collections_by_type', [$this, 'get_collections_by_type']);
        add_action('wp_ajax_nopriv_get_collections_by_type', [$this, 'get_collections_by_type']);

        add_action('wp_enqueue_scripts', [$this, 'enqueue_scripts']);
    }

    public function get_bp_groups() {
        global $wpdb;
        $menu = isset($_GET['menu']) ? sanitize_text_field($_GET['menu']) : '';
        $groups = [];

        $school_types = ['school' => 'regular_school', 'program' => 'program', 'cohort' => 'cohort'];

        if (array_key_exists($menu, $school_types)) {
            $type = $school_types[$menu];
            $results = $this->get_groups_by_school_type($type);
            foreach ($results as $group) {
                $groups[] = $this->format_group($group);
            }
        }

        wp_send_json_success(['groups' => $groups]);
    }

    public function get_group_components() {
        $group_id = isset($_GET['group_id']) ? intval($_GET['group_id']) : 0;
        if (!$group_id) {
            wp_send_json_error(['components' => []]);
        }

        $group = groups_get_group($group_id);
        if (empty($group) || empty($group->slug)) {
            wp_send_json_error(['components' => []]);
        }

        $slug = $group->slug;
        $base_url = home_url('/collections/' . $slug . '/');

        $components = [
            [ 'label' => 'Classroom', 'url' => $base_url ],
            [ 'label' => 'Educators', 'url' => $base_url . 'educators/' ],
            [ 'label' => 'Students', 'url' => $base_url . 'students/' ],
            [ 'label' => 'Members', 'url' => $base_url . 'members/' ],
            [ 'label' => 'Manage', 'url' => $base_url . 'admin/edit-details/' ],
        ];

        wp_send_json_success(['components' => $components]);
    }

    public function get_collections_by_type() {
        check_ajax_referer('collections_nonce', 'nonce');
        global $wpdb;

        $type = isset($_POST['type']) ? sanitize_text_field($_POST['type']) : 'school';
        $groups = [];

        $school_types = ['school' => 'regular_school', 'program' => 'program', 'cohort' => 'cohort'];
        if (!array_key_exists($type, $school_types)) {
            wp_send_json_error(['groups' => []]);
        }

        $results = $this->get_groups_by_school_type($school_types[$type]);

        foreach ($results as $group) {
            $groups[] = $this->format_group($group);
        }

        wp_send_json_success(['groups' => $groups]);
    }

    private function get_groups_by_school_type($type) {
        global $wpdb;
        $sql = "
            SELECT g.id, g.name
            FROM {$wpdb->prefix}bp_groups g
            LEFT JOIN {$wpdb->prefix}bp_groups_groupmeta gm ON g.id = gm.group_id AND gm.meta_key = 'school_type'
            WHERE gm.meta_value = %s
              AND g.id NOT IN (
                SELECT object_id
                FROM {$wpdb->prefix}term_relationships tr
                JOIN {$wpdb->prefix}term_taxonomy tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
                JOIN {$wpdb->prefix}terms t ON tt.term_id = t.term_id
                WHERE tt.taxonomy = 'bp_group_type' AND t.slug = 'community'
              )
        ";
        return $wpdb->get_results($wpdb->prepare($sql, $type));
    }

    private function format_group($group) {
        $group_obj = function_exists('groups_get_group') ? groups_get_group($group->id) : null;
        $slug = ($group_obj && !empty($group_obj->slug)) ? $group_obj->slug : sanitize_title_with_dashes($group->name);
        $url = home_url('/collections/' . $slug . '/');
        return [
            'id' => $group->id,
            'name' => $group->name,
            'url' => $url
        ];
    }

    public function enqueue_scripts() {
        wp_enqueue_script('jquery');
        wp_localize_script('jquery', 'collections_ajax', [
            'nonce' => wp_create_nonce('collections_nonce'),
            'ajaxurl' => admin_url('admin-ajax.php')
        ]);
    }
}

new Bzw_Collections_Ajax();
