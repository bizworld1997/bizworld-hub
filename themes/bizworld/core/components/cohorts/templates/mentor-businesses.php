<?php
/**
 * Mentors Template
 * Shows all mentors in the cohort, allows adding new, and shows business assignment status
 *
 * @package BizWorld
 */

if (!defined('ABSPATH')) {
    exit;
}

$cohort_id = bp_get_current_group_id();

// Get all users with mentor role who are members of the cohort
$mentor_query = new WP_User_Query(array(
    'role' => 'mentor',
    'fields' => 'all',
    'orderby' => 'display_name',
    'order' => 'ASC',
));
$all_mentors = $mentor_query->get_results();
$cohort_mentors = array();
foreach ($all_mentors as $mentor) {
    if (groups_is_user_member($mentor->ID, $cohort_id)) {
        $cohort_mentors[] = $mentor;
    }
}

// Get all businesses (child groups) of this cohort
$businesses = array();
global $wpdb;
$business_groups = $wpdb->get_results($wpdb->prepare(
    "SELECT id, name FROM {$wpdb->prefix}bp_groups WHERE parent_id = %d",
    $cohort_id
));
foreach ($business_groups as $b) {
    $businesses[$b->id] = $b->name;
}

// Map mentor assignments to businesses
$mentor_business_map = array();
foreach ($cohort_mentors as $mentor) {
    foreach ($businesses as $bid => $bname) {
        if (groups_is_user_member($mentor->ID, $bid)) {
            $mentor_business_map[$mentor->ID][] = $bname;
        }
    }
}
?>

<style>
.bzw-mentor-list { display: flex; flex-wrap: wrap; gap: 24px; margin-top: 24px; }
.bzw-mentor-card { 
    background: #fff; 
    border-radius: 8px; 
    box-shadow: 0 2px 8px #0001; 
    padding: 20px; 
    min-width: 300px; 
    max-width: 400px; 
    flex: 1 1 300px; 
    display: flex; 
    flex-direction: column; 
}
.bzw-mentor-card .avatar { margin-bottom: 10px; }
.bzw-mentor-card .mentor-name { font-weight: 600; font-size: 1.1em; margin-bottom: 8px; }
.bzw-mentor-card .mentor-email { color: #666; margin-bottom: 8px; }
.bzw-mentor-card .mentor-login { color: #666; margin-bottom: 8px; }
.bzw-mentor-card .password-toggle { 
    display: flex; 
    align-items: center; 
    gap: 8px; 
    margin-bottom: 8px; 
}
.bzw-mentor-card .business-list { 
    font-size: 0.95em; 
    color: #555; 
    margin-bottom: 10px; 
    padding: 8px;
    background: #f5f5f5;
    border-radius: 4px;
}
.bzw-mentor-card .business-list span { 
    background: #e3f2fd; 
    color: #1976d2; 
    border-radius: 4px; 
    padding: 2px 8px; 
    margin-right: 4px; 
    display: inline-block;
    margin-bottom: 4px;
}
.bzw-mentor-card .no-business { color: #aaa; font-style: italic; }
.bzw-mentor-card .mentor-actions { 
    display: flex; 
    gap: 8px; 
    margin-top: 12px; 
}
#add-mentor-btn { margin-bottom: 18px; }
</style>

<div class="bzw-cohort-mentors">
    <h2><?php _e('Cohort Mentors', 'bzw-theme'); ?></h2>
    <button class="button button-primary" id="add-mentor-btn"><?php _e('Add Mentor', 'bzw-theme'); ?></button>
    <div class="bzw-mentor-list">
        <?php if (!empty($cohort_mentors)) : ?>
            <?php foreach ($cohort_mentors as $mentor) : 
                $username = $mentor->user_login;
                $email = $mentor->user_email;
                $password = get_user_meta($mentor->ID, 'mentor_password', true);
            ?>
                <div class="bzw-mentor-card">
                    <div class="avatar"><?php echo get_avatar($mentor->ID, 64); ?></div>
                    <div class="mentor-name"><?php echo esc_html($mentor->display_name); ?></div>
                    <div class="mentor-email">
                        <a href="mailto:<?php echo esc_attr($email); ?>"><?php echo esc_html($email); ?></a>
                    </div>
                    <div class="mentor-login"><?php echo esc_html($username); ?></div>
                    <div class="password-toggle">
                        <input class="copy-target" type="password" value="<?php echo esc_attr($password); ?>" />
                        <button class="educator-password copy-button"
                            data-feedback="<?php esc_attr_e('Password copied to clipboard !', 'bzw-theme'); ?>"
                            data-balloon-pos="down"
                            data-balloon="<?php esc_attr_e('Click to copy the password', 'bzw-theme'); ?>">
                            <i class="bb-icon-l bb-icon-copy"></i>
                        </button>
                        <button type="button" 
                            data-balloon-pos="down"
                            data-balloon="<?php esc_attr_e('Click to view the password', 'bzw-theme'); ?>"
                            class="button button-secondary bb-hide-pw hide-if-no-js">
                            <span class="bb-icon bb-icon-eye-small"></span>
                        </button>
                    </div>
                    <div class="business-list">
                        <?php if (!empty($mentor_business_map[$mentor->ID])) : ?>
                            <?php _e('Assigned to:', 'bzw-theme'); ?>
                            <?php foreach ($mentor_business_map[$mentor->ID] as $bname) : ?>
                                <span><?php echo esc_html($bname); ?></span>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <span class="no-business"><?php _e('Not assigned to any business', 'bzw-theme'); ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="mentor-actions">
                        <a href="<?php echo esc_url(bp_get_group_permalink(groups_get_group($cohort_id)) . 'mentor-businesses/?mentor_id=' . $mentor->ID); ?>" class="button button-primary"><?php _e('Manage Businesses', 'bzw-theme'); ?></a>
                        <button class="button" data-mentor-id="<?php echo esc_attr($mentor->ID); ?>" data-nonce="<?php echo wp_create_nonce('remove_mentor_nonce'); ?>"><?php _e('Remove', 'bzw-theme'); ?></button>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else : ?>
            <p><?php _e('No mentors assigned to this cohort.', 'bzw-theme'); ?></p>
        <?php endif; ?>
    </div>
</div>

<div id="add-mentor-modal" class="bzw-modal" style="display: none;">
    <div class="modal-content">
        <h3><?php _e('Add Mentor', 'bzw-theme'); ?></h3>
        <form id="add-mentor-form">
            <ul id="mentor-progressbar">
                <li class="active"><?php _e('Search or Create', 'bzw-theme'); ?></li>
                <li><?php _e('Mentor Details', 'bzw-theme'); ?></li>
                <li><?php _e('Credentials', 'bzw-theme'); ?></li>
            </ul>
            <fieldset id="mentor_search_step">
                <div class="form-group">
                    <label for="mentor-search-input"><?php _e('Search for existing user (name or email)', 'bzw-theme'); ?></label>
                    <input type="text" id="mentor-search-input" class="regular-text" placeholder="<?php esc_attr_e('Search by name or email...', 'bzw-theme'); ?>">
                    <div id="mentor-search-results"></div>
                </div>
                <div class="form-actions">
                    <button type="button" class="button button-primary" id="mentor-create-new-btn"><?php _e('Create New Mentor', 'bzw-theme'); ?></button>
                </div>
            </fieldset>
            <fieldset id="mentor_details_step" style="display:none;">
                <div class="form-group">
                    <label for="mentor_firstname"><?php _e('First Name', 'bzw-theme'); ?></label>
                    <input type="text" id="mentor_firstname" name="mentor_firstname" required>
                </div>
                <div class="form-group">
                    <label for="mentor_lastname"><?php _e('Last Name', 'bzw-theme'); ?></label>
                    <input type="text" id="mentor_lastname" name="mentor_lastname" required>
                </div>
                <div class="form-actions">
                    <button type="button" class="button prev-step"><?php _e('Back', 'bzw-theme'); ?></button>
                    <button type="button" class="button next-step"><?php _e('Next', 'bzw-theme'); ?></button>
                </div>
            </fieldset>
            <fieldset id="mentor_credentials_step" style="display:none;">
                <div class="form-group">
                    <label for="mentor_email"><?php _e('Email', 'bzw-theme'); ?></label>
                    <input type="email" id="mentor_email" name="mentor_email" required>
                </div>
                <div class="form-group">
                    <label for="mentor_password"><?php _e('Password', 'bzw-theme'); ?></label>
                    <input type="text" id="mentor_password" name="mentor_password" required>
                    <button type="button" class="button" id="generate-mentor-password"><?php _e('Generate', 'bzw-theme'); ?></button>
                </div>
                <div class="form-actions">
                    <button type="button" class="button prev-step"><?php _e('Back', 'bzw-theme'); ?></button>
                    <button type="submit" class="button button-primary"><?php _e('Create Mentor', 'bzw-theme'); ?></button>
                </div>
            </fieldset>
        </form>
    </div>
</div> 