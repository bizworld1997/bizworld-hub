<?php
/**
 * BP Nouveau - Groups Directory
 *
 * @since BuddyPress 3.0.0
 * @version 3.0.0
 */
?>

<?php bp_nouveau_before_groups_directory_content(); ?>
<?php bp_nouveau_template_notices(); ?>

<div class="flex flex-wrap bp-secondary-header align-items-center">
    <div class="bp-secondary-header-item bp-secondary-header-title">
        <h2 class="bp-screen-title"><?php esc_html_e( 'Collections', 'buddypress' ); ?></h2>
    </div>
</div>

<div class="custom-collections-tabs my-collections">
    <a class="collections-tab-btn<?php if (!isset($_GET['type']) || $_GET['type'] === 'school') echo ' active'; ?>" href="#" data-type="school">Schools</a>
    <a class="collections-tab-btn<?php if (isset($_GET['type']) && $_GET['type'] === 'program') echo ' active'; ?>" href="#" data-type="program">Programs</a>
    <a class="collections-tab-btn<?php if (isset($_GET['type']) && $_GET['type'] === 'cohort') echo ' active'; ?>" href="#" data-type="cohort">Cohorts</a>
</div>

<div class="collections-grid-wrap my-collections-wrap">
    <div id="collections-grid-content">
        <?php
        // Set the group type filter for the loop
        $type = isset($_GET['type']) ? $_GET['type'] : 'school';
        if (!empty($type)) {
            add_filter('bp_after_has_groups_parse_args', function($args) use ($type) {
                $args['meta_query'][] = array(
                    'key' => 'school_type',
                    'value' => $type,
                    'compare' => '='
                );
                return $args;
            });
        }
        bp_get_template_part('groups/groups-loop');
        ?>
    </div>
</div>

<?php bp_nouveau_after_groups_directory_content(); ?>
