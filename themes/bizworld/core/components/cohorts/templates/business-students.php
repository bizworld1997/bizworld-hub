<?php
/**
 * Business Students Template for a single business group
 * Lists all students in the current business
 *
 * @package BizWorld
 */
if (!defined('ABSPATH')) exit;

$business_id = bp_get_current_group_id();
$business = groups_get_group($business_id);

// In cohort structure, students have 'member' role, not 'mod' role
$members = groups_get_group_members([
    'group_id' => $business_id,
    'group_role' => ['member'], // Students have regular member role
    'exclude_banned' => true,
    'per_page' => 50
]);

$students = [];
if (!empty($members['members'])) {
    // Filter out users with 'mentor' role
    foreach ($members['members'] as $member) {
        $user_roles = get_userdata($member->ID)->roles;
        if (!in_array('mentor', $user_roles)) {
            $students[] = $member;
        }
    }
}
?>
<div class="bzw-business-students-content">
    <?php if (empty($students)) : ?>
        <p class="info-message"><?php _e('No students are currently assigned to this business.', 'bzw-theme'); ?></p>
        
        <?php if (current_user_can('manage_options')): ?>
            <div class="action-section" style="margin-top: 20px; padding: 15px; background: #f9f9f9; border-radius: 4px;">
                <p><a href="<?php echo esc_url(bp_get_group_permalink(groups_get_current_group()) . 'admin/manage-members/'); ?>" class="button" style="display: inline-block; padding: 8px 12px; background: #0073aa; color: white; text-decoration: none; border-radius: 4px;">Manage Members</a></p>
            </div>
        <?php endif; ?>
    <?php else : ?>
        <table class="bzw-business-table">
            <thead>
                <tr>
                    <th><?php _e('Student Name', 'bzw-theme'); ?></th>
                    <th><?php _e('Username', 'bzw-theme'); ?></th>
                    <th><?php _e('Actions', 'bzw-theme'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($students as $student) : ?>
                    <tr>
                        <td>
                            <a href="<?php echo esc_url(bp_core_get_user_domain($student->ID)); ?>">
                                <?php echo get_avatar($student->ID, 30); ?>
                                <?php echo esc_html($student->display_name); ?>
                            </a>
                        </td>
                        <td><?php echo esc_html($student->user_login); ?></td>
                        <td>
                            <a href="<?php echo esc_url(bp_core_get_user_domain($student->ID)); ?>" class="button button-small">
                                <?php _e('View Profile', 'bzw-theme'); ?>
                            </a>
                            <?php if (current_user_can('manage_options') && function_exists('bp_is_active') && bp_is_active('messages')): ?>
                                <a href="<?php echo esc_url(wp_nonce_url(bp_loggedin_user_domain() . bp_get_messages_slug() . '/compose/?r=' . bp_core_get_username($student->ID))); ?>" class="button button-small">
                                    <?php _e('Message', 'bzw-theme'); ?>
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<style>
.bzw-business-students-content {
    margin: 20px 0;
    padding: 20px;
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.bzw-business-table {
    width: 100%;
    border-collapse: collapse;
    margin: 24px 0;
    background: #fff;
    border-radius: 8px;
    overflow: hidden;
}

.bzw-business-table th, .bzw-business-table td {
    padding: 14px 12px;
    border-bottom: 1px solid #eee;
    text-align: left;
    vertical-align: middle;
}

.bzw-business-table th {
    background: #f5f5f5;
    font-weight: 600;
}

.bzw-business-table tr:last-child td {
    border-bottom: none;
}

.bzw-business-table img.avatar {
    border-radius: 50%;
    margin-right: 10px;
    vertical-align: middle;
    display: inline-block;
}

.bzw-business-table .button-small {
    padding: 4px 8px;
    font-size: 12px;
    margin-right: 5px;
}

.info-message {
    color: #888;
    font-style: italic;
}
</style>