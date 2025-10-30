<?php
/**
 * Business Mentors Template
 * Displays mentors for the current business group
 *
 * @package BizWorld
 */
if (!defined('ABSPATH')) exit;

// Check if this template is being included through the class method
global $mentors_template_loaded;
if ($mentors_template_loaded) {
    return; // Prevent duplicate inclusion
}
$mentors_template_loaded = true;

$group_id = bp_get_current_group_id();
$members = groups_get_group_members([
    'group_id' => $group_id,
    'per_page' => 100,
    'exclude_admins_mods' => false
]);
?>
<div class="bzw-business-mentors-content">
    <?php if (!empty($members['members'])) : 
        // Filter to only show admins (mentors) but exclude site administrators
        $mentors = array_filter($members['members'], function($member) use ($group_id) {
            return groups_is_user_admin($member->ID, $group_id) && !user_can($member->ID, 'manage_options');
        });
        
        if (!empty($mentors)) : ?>
            <div class="bzw-mentors-list">
                <?php foreach ($mentors as $mentor) : ?>
                    <div class="bzw-mentor-item">
                        <div class="bzw-mentor-avatar">
                            <?php echo bp_core_fetch_avatar(['item_id' => $mentor->ID, 'type' => 'thumb']); ?>
                        </div>
                        <div class="bzw-mentor-details">
                            <h4>
                                <a href="<?php echo bp_core_get_user_domain($mentor->ID); ?>">
                                    <?php echo esc_html($mentor->display_name); ?>
                                </a>
                            </h4>
                            
                            <?php 
                            // Add mentor role/title if available
                            $user_title = groups_get_groupmeta($group_id, "user_title_{$mentor->ID}", true);
                            if ($user_title) : ?>
                                <p class="bzw-mentor-title"><?php echo esc_html($user_title); ?></p>
                            <?php else : ?>
                                <p class="bzw-mentor-title"><?php _e('Mentor', 'bzw-theme'); ?></p>
                            <?php endif; ?>
                            

                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else : ?>
            <div class="bzw-no-mentors-message">
                <h4><?php _e('No Business Coaches Assigned', 'bzw-theme'); ?></h4>
                <p><?php _e('Your business coach will be assigned soon. They will help guide you through your entrepreneurial journey and provide valuable feedback on your progress.', 'bzw-theme'); ?></p>
            </div>
        <?php endif; ?>
    <?php else : ?>
        <div class="bzw-no-mentors-message">
            <h4><?php _e('No Business Coaches Available', 'bzw-theme'); ?></h4>
            <p><?php _e('Your business coach will be assigned soon. Check back later or contact your instructor for more information.', 'bzw-theme'); ?></p>
        </div>
    <?php endif; ?>
</div>

<style>
.bzw-business-mentors-content {
    margin: 20px 0;
    padding: 20px;
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.bzw-mentor-item {
    display: flex;
    margin-bottom: 20px;
    padding-bottom: 20px;
    border-bottom: 1px solid #eee;
}

.bzw-mentor-item:last-child {
    border-bottom: none;
    margin-bottom: 0;
    padding-bottom: 0;
}

.bzw-mentor-avatar {
    margin-right: 15px;
}

.bzw-mentor-details h4 {
    margin-top: 0;
    margin-bottom: 5px;
}

.bzw-mentor-title {
    color: #777;
    margin-bottom: 10px;
}

.bzw-no-mentors-message {
    text-align: center;
    padding: 40px 20px;
    background: #f8f9fa;
    border-radius: 8px;
    border: 2px dashed #dee2e6;
}

.bzw-no-mentors-message h4 {
    color: #6c757d;
    margin-bottom: 15px;
    font-size: 1.2em;
}

.bzw-no-mentors-message p {
    color: #8a8a8a;
    line-height: 1.6;
    margin: 0;
}
</style> 