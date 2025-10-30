<?php
echo '<div style="background:#ffeeba;color:#856404;padding:10px;margin-bottom:15px;border:1px solid #ffeeba;">This group courses template has been overridden in the Bizworld theme.</div>';
$bb_group = bp_get_current_group_id();
$ld_group_id =  groups_get_groupmeta($bb_group, '_sync_group_id', true);
echo $ld_group_id;
if ($ld_group_id) {
    $post_label_prefix  = 'group';
    $meta              = learndash_get_setting($ld_group_id);
    $post_price_type   = (isset($meta[$post_label_prefix . '_price_type'])) ? $meta[$post_label_prefix . '_price_type'] : '';
    $post_price        = (isset($meta[$post_label_prefix . '_price'])) ? $meta[$post_label_prefix . '_price'] : '';
    // format the Course price to be proper XXX.YY no leading dollar signs or other values.
    if (('paynow' === $post_price_type) || ('subscribe' === $post_price_type)) {
        if ('' !== $post_price) {
            $post_price = preg_replace('/[^0-9.]/', '', $post_price);
            $post_price = number_format(floatval($post_price), 2, '.', '');
        }
    }
    if (! empty($post_price) && ! learndash_is_user_in_group(bp_loggedin_user_id(), $ld_group_id)) {
?>
        <div class="bp-feedback error">
            <span class="bp-icon" aria-hidden="true"></span>
            <p>
                <?php echo esc_html__('You are not allowed to access group courses. Please purchase membership and try again.', 'buddyboss'); ?>
            </p>
        </div>
    <?php
        return;
    }
}

global $courses;
// Try getting course IDs first
$course_ids = learndash_get_groups_courses_ids($ld_group_id);
$courses = array();
if (!empty($course_ids)) {
    foreach($course_ids as $id) {
        $courses[] = get_post($id);
    }
}
$count = count($courses);

if ($count > 0) {
    echo '<div style="display: flex; flex-wrap: wrap; gap: 24px; margin: 24px 0;">';
    foreach ($courses as $post) {
        setup_postdata($post);
        $course_id = $post->ID;
        $course_link = get_permalink($course_id);
        $thumb = get_the_post_thumbnail($course_id, 'medium', ['style' => 'width:100%;height:auto;border-radius:8px 8px 0 0;']);
        echo '<div style="width:300px; border:1px solid #ddd; border-radius:8px; box-shadow:0 2px 8px #0001; background:#fff; overflow:hidden;">';
        echo $thumb;
        echo '<div style="padding:16px;">';
        echo '<h3 style="margin:0 0 10px 0;font-size:1.2em;"><a href="' . esc_url($course_link) . '" style="color:#0073aa;text-decoration:none;">' . esc_html(get_the_title($course_id)) . '</a></h3>';
        echo '<div style="font-size:0.95em;color:#555;min-height:48px;">' . esc_html(wp_trim_words(get_the_excerpt($course_id), 18)) . '</div>';
        echo '<a href="' . esc_url($course_link) . '" style="display:inline-block;margin-top:12px;padding:8px 16px;background:#0073aa;color:#fff;border-radius:4px;text-decoration:none;font-size:0.95em;">View Course</a>';
        echo '</div>';
        echo '</div>';
    }
    wp_reset_postdata();
    echo '</div>';
} else {
    echo '<div style="padding:24px;text-align:center;color:#888;">No c11ourses found for this group.</div>';
}
