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
if (bp_is_group()) {
    $group = groups_get_current_group();
    
    // Access properties
    $group_id = $group->id;
    $group_name = $group->name;
    $group_slug = $group->slug;
    $group_description = $group->description;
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



<div class="bzw-cohort-mentors">
    <div class="mentors-management-header">
        <!-- <h2><?php _e('Cohort Mentors', 'bzw-theme'); ?></h2> -->

        <div class="form-group">
            <!-- <label for="mentor-search-input"><?php _e('Search for existing user (name or email)', 'bzw-theme'); ?></label> -->
            <input type="text" id="mentor-search-input" class="regular-text" placeholder="<?php esc_attr_e('Search by name or email...', 'bzw-theme'); ?>">
            <!-- <div id="mentor-search-results"></div> -->
        </div>
        <!-- <div class="form-actions">
            <button type="button" class="button button-primary" id="mentor-create-new-btn"><?php _e('Create New Mentor', 'bzw-theme'); ?></button>
        </div> -->

        <div class="manage-mentor form-actions" >
            <button type="button"class="button button-primary" id="add-mentor-btn"><span class="bb-icon-l bb-icon-user-plus"></span><?php _e('Create Business Coach', 'bzw-theme'); ?></button>
        </div>
    </div>
	<?php include 'mentors-list-header.php'; ?> 
    <div class="bzw-mentor-list">
        <?php if (!empty($cohort_mentors)) : ?>       
            <?php foreach ($cohort_mentors as $mentor) : 
                $username = $mentor->user_login;
                $email = $mentor->user_email;
                $mentor_id = $mentor->ID;
                $password = get_user_meta($mentor->ID, 'mentor_password', true);
                $mentor_name = $mentor->display_name;
            ?>
                <div class="bzw-mentor-card">
                    <div class="avatar"><?php echo get_avatar($mentor_id, 64); ?></div>
                    <div class="mentor-name"><?php echo esc_html($mentor_name); ?></div>
                    <div class="mentor-email">
                        <a href="mailto:<?php echo esc_attr($email); ?>"><?php echo esc_html($email); ?></a>
                    </div>
                    <!-- <div class="mentor-login"><?php echo esc_html($username); ?></div> -->
                    <!-- <div class="password-toggle" id="password-tgl">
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
                    </div> -->
                    <!-- <div class="business-list">
                        <?php if (!empty($mentor_business_map[$mentor_id])) : ?>
                            <?php _e('Assigned to:', 'bzw-theme'); ?>
                            <?php foreach ($mentor_business_map[$mentor_id] as $bname) : ?>
                                <span><?php echo esc_html($bname); ?></span>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <span class="no-business"><?php _e('Not assigned to any business', 'bzw-theme'); ?></span>
                        <?php endif; ?>
                    </div> -->

                    <div class="business-list">
                        <?php 
                        if (!empty($mentor_business_map[$mentor_id])) : 
                            echo count($mentor_business_map[$mentor_id]); 
                        else : 
                            echo '0';
                        endif; 
                        ?>
                    </div>
                    <div class="mentor-actions" data-id="<?php echo esc_attr($mentor_id); ?>" data-cohorts-id="<?echo esc_attr($group_id);?>">
                        <?php 
                    		include 'mentor-actions.php';																					
                		?>
                    </div>
                </div>
                <!-- Modal for managing businesses -->
                <div id="manage-mentor-businesses-<?php echo esc_attr($mentor_id); ?>" class="manage-mentor-businesses mfp-with-anim mfp-hide white-popup">
                    <div class="manage-mentor-businesses-content-title">
                        <span class="bb-icon-exchange"></span>
                        <?php _e(sprintf('Manage Businesses for <strong>%s</strong>', $mentor_name), 'bzw-theme');  ?>
                    </div>
                    <div class="manage-mentor-businesses-content-body">
                        <div class="businesses-list">
                            <?php 
                            // List all businesses in the cohort
                            foreach ($businesses as $bid => $bname) {
                                $is_assigned = groups_is_user_member($mentor_id, $bid);
                                ?>
                                <div class="toggle-btn toggle-business-mentor<?php echo $is_assigned ? ' active' : ''; ?>"
                                    data-business-id="<?php echo esc_attr($bid); ?>"
                                    data-bp-business-name="<?php echo esc_attr($bname); ?>"
                                    type="button">
                                    <input type="checkbox" class="cb-value" <?php echo $is_assigned ? 'checked' : ''; ?> />
                                    <span class="round-btn"></span>
                                    <span class="business-label"><?php echo esc_html($bname); ?></span>
                                </div>
                            <?php } ?>
                        </div>
                    </div>
                    <div class="manage-mentor-businesses-content-footer">
                        <button 
                            class="confirm_mentor_businesses"
                            data-mentor_id="<?php echo esc_attr($mentor_id); ?>"
                            data-mentor_name="<?php echo esc_attr($mentor_name); ?>"
                            type="button">
                            <?php _e('Confirm Businesses Selection', 'bzw-theme'); ?>
                        </button>
                        <button class="button cancel_mentor_businesses" type="button">
                            <?php _e('Cancel', 'bzw-theme'); ?>
                        </button>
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
        <div class="fieldset-header-component">
            <div class="empty"><?php _e( ' ', 'bzw-theme' ); ?></div>
            <h2 class="bb-bp-group-title" id="classroom_school" data-school_id="<?php echo esc_attr($school_id) ?>">
                <?php echo wp_kses_post( bp_get_group_name() ); ?></h2>
            <div class="close-btn">&times;</div>
        </div>
        <form id="add-mentor-form">
            <fieldset id="mentor_details_step" >
                <div class="form-group">
                    <label for="mentor_firstname"><?php _e('First Name :', 'bzw-theme'); ?></label>
                    <input type="text" id="mentor_firstname" name="mentor_firstname" required>
                </div>
                <div class="form-group">
                    <label for="mentor_lastname"><?php _e('Last Name :', 'bzw-theme'); ?></label>
                    <input type="text" id="mentor_lastname" name="mentor_lastname" required>
                </div>
            </fieldset>
            <fieldset id="mentor_credentials_step">
                <div class="form-group">
                    <label for="mentor_email"><?php _e('Enter the mentor Email :', 'bzw-theme'); ?></label>
                    <input type="email" id="mentor_email" name="mentor_email" required>
                </div>
                <div class="form-group">
                    <label for="mentor_password"><?php _e('Generate a password for this mentor :', 'bzw-theme'); ?></label>
                    <div class="holder">
                        <input type="text" id="mentor_password" name="mentor_password" required>
                        <button type="button" class="button" id="generate-mentor-password"><?php _e('Generate', 'bzw-theme'); ?></button>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="button button-primary"><?php _e('Create Mentor', 'bzw-theme'); ?></button>
                </div>
            </fieldset>
        </form>
    </div>
</div>

<div id="manage-businesses-modal" class="bzw-modal" style="display: none;">
    <div class="modal-content">
        <span class="close">&times;</span>
        <h3><?php _e('Manage Businesses', 'bzw-theme'); ?> - <span id="modal-mentor-name"></span></h3>
        <form id="mentor-business-form">
            <?php wp_nonce_field('manage_mentor_businesses', 'mentor_businesses_nonce'); ?>
            <input type="hidden" name="mentor_id" id="modal-mentor-id" value="">
            
            <div class="business-list">
                <?php if (!empty($businesses)) : ?>
                    <?php foreach ($businesses as $business) : ?>
                        <div class="business-item">
                            <label>
                                <input type="checkbox" 
                                       name="businesses[]" 
                                       value="<?php echo esc_attr($business->id); ?>"
                                       class="business-checkbox">
                                <?php echo esc_html($business->name); ?>
                            </label>
                        </div>
                    <?php endforeach; ?>
                <?php else : ?>
                    <p><?php _e('No businesses found in this cohort.', 'bzw-theme'); ?></p>
                <?php endif; ?>
            </div>

            <div class="form-actions">
                <button type="submit" class="button button-primary"><?php _e('Save Assignments', 'bzw-theme'); ?></button>
            </div>
        </form>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // Track initial state for each modal
    var initialSelectedBusinesses = {};
    $('.manage-mentor-businesses').each(function() {
        var $modal = $(this);
        var mentorId = $modal.attr('id').replace('manage-mentor-businesses-', '');
        var selected = [];
        $modal.find('.toggle-business-mentor').each(function() {
            var $cb = $(this).find('.cb-value');
            var isChecked = $cb.is(':checked');
            $(this).toggleClass('active', isChecked);
            $(this).css('background', isChecked ? '#ffe082' : '#f5f5f5');
            if (isChecked) {
                selected.push($(this).data('business-id').toString());
            }
        });
        initialSelectedBusinesses[mentorId] = selected;
    });

    // Toggle logic with visual feedback
    $('.toggle-business-mentor').on('click', function() {
        var $cb = $(this).find('.cb-value');
        var isChecked = !$cb.prop('checked');
        $cb.prop('checked', isChecked);
        $(this).toggleClass('active', isChecked);
        $(this).css('background', isChecked ? '#ffe082' : '#f5f5f5');
    });

    // On modal open, re-sync toggles
    $('.manage-mentor-businesses-btn').magnificPopup({
        type: 'inline',
        midClick: true,
        callbacks: {
            open: function() {
                var $modal = $($.magnificPopup.instance.currItem.src);
                $modal.find('.toggle-business-mentor').each(function() {
                    var $cb = $(this).find('.cb-value');
                    var isChecked = $cb.is(':checked');
                    $(this).toggleClass('active', isChecked);
                    $(this).css('background', isChecked ? '#ffe082' : '#f5f5f5');
                });
            }
        }
    });
    // Cancel button
    $('.cancel_mentor_businesses').on('click', function() {
        $.magnificPopup.close();
    });
    // Confirm button
    $('.confirm_mentor_businesses').off('click').on('click', function() {
        var $modal = $(this).closest('.manage-mentor-businesses');
        var mentor_id = $(this).data('mentor_id');
        var mentor_name = $(this).data('mentor_name');
        var selected = [];
        $modal.find('.toggle-business-mentor').each(function() {
            if ($(this).find('.cb-value').is(':checked')) {
                selected.push($(this).data('business-id').toString());
            }
        });
        var initial = initialSelectedBusinesses[mentor_id] || [];
        var AddedBusinesses = selected.filter(x => !initial.includes(x));
        var RemovedBusinesses = initial.filter(x => !selected.includes(x));
        var nonce = '<?php echo wp_create_nonce('manage_mentor_businesses'); ?>';
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'manage_mentor_businesses',
                security: nonce,
                payload: 'manage_mentor_businesses_payload',
                mentor_id: mentor_id,
                mentor_name: mentor_name,
                AddedBusinesses: AddedBusinesses,
                RemovedBusinesses: RemovedBusinesses
            },
            success: function(response) {
                if (response.data && response.data.mentor_businesses_updated_success_message) {
                    window.location.reload();
                } else if (response.data) {
                    alert(response.data);
                }
            },
            error: function() {
                alert('<?php _e('An error occurred. Please try again.', 'bzw-theme'); ?>');
            }
        });
    });
});
</script> 