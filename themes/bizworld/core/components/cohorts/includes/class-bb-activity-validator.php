<?php
 
class BB_Activity_Validator {
    
    public function __construct() {
        // Only hook the main validation for activities
        add_action('bp_activity_before_save', array($this, 'check_and_hold_activity'), 1);
        
        // AJAX handlers
        add_action('wp_ajax_validate_activity', array($this, 'handle_validation'));
        add_action('wp_ajax_nopriv_validate_activity', array($this, 'handle_validation'));
    }
    
    /**
     * Check if user is cohort member and hold activity for validation
     */
    public function check_and_hold_activity($activity) {
        // Check if activity object is valid
        if (!is_object($activity)) {
            error_log("BB Activity Validator: Activity is not an object");
            return;
        }
        
        // Get current user info
        $current_user_id = get_current_user_id();
        
        // Check component
        $component = isset($activity->component) ? $activity->component : '';
        
        if ($component !== 'groups') {
            error_log("BB Activity Validator: Activity component is not 'groups': " . $component);
            return;
        }
        
        // Check item_id (group_id)
        $group_id = isset($activity->item_id) ? $activity->item_id : 0;
        $user_id = isset($activity->user_id) ? $activity->user_id : 0;
        
        if (empty($group_id)) {
            error_log("BB Activity Validator: No group_id found in activity");
            return;
        }
        
        // Log activity data for debugging
        error_log("BB Activity Validator: Processing activity - User: $user_id, Group: $group_id, Type: " . (isset($activity->type) ? $activity->type : 'unknown'));
        
        // Check if user needs validation
        $needs_validation = $this->needs_validation($user_id, $group_id);
        
        // Log validation decision
        error_log("BB Activity Validator: Validation decision for User $user_id in Group $group_id: " . ($needs_validation ? 'NEEDS VALIDATION' : 'NO VALIDATION NEEDED'));
        
        if ($needs_validation) {
            // Store for validation
            $stored = $this->store_pending_activity($activity);
            
            if ($stored) {
                // Add success message for user
                // bp_core_add_message(__('✅ Success! Your post has been submitted for review. You\'ll be notified once it\'s approved.', 'textdomain'), 'success');
                
                // Notify admins
                $this->notify_admins($group_id, $user_id);
                
                // Stop the activity from being saved
                $activity->id = false;
                $activity->component = '';
                
                // Set a flag to completely stop the save process
                add_filter('bp_activity_before_save', '__return_false', 999);
                
                // Always redirect back with success message
                $group = groups_get_group($group_id);
                $redirect_url = bp_get_group_permalink($group) . 'activity/';
                
                // Add custom query parameter to trigger JavaScript refresh and clear draft
                $redirect_url = add_query_arg('validation_success', '1', $redirect_url);
                
                // Handle both AJAX and non-AJAX requests
                if (!wp_doing_ajax()) {
                    // For regular form submissions
                    wp_redirect($redirect_url);
                    exit;
                } else {
                    // For AJAX requests, send a proper success response
                    error_log("BB Activity Validator: Sending AJAX success response for validation");
                    
                    // Add filter to modify the AJAX response
                    add_filter('bp_nouveau_ajax_post_update_success', function($response) use ($redirect_url) {
                        return array(
                            'message' => __('✅ Success! Your post has been submitted for review. You\'ll be notified once it\'s approved.', 'textdomain'),
                            'redirect' => $redirect_url,
                            'clear_draft' => true,
                            'bb_activity_validation_response' => true,
                            'validation_status' => 'pending_review'
                        );
                    });
                    
                    // Also add our own direct response hook that runs at shutdown
                    add_action('shutdown', function() use ($redirect_url) {
                        // Only if no output has been sent
                        if (!headers_sent()) {
                            wp_send_json_success(array(
                                'message' => __('✅ Success! Your post has been submitted for review. You\'ll be notified once it\'s approved.', 'textdomain'),
                                'redirect' => $redirect_url,
                                'clear_draft' => true,
                                'bb_activity_validation_response' => true,
                                'validation_status' => 'pending_review'
                            ));
                            exit;
                        }
                    });
                }
                
                return false;
            }
        }
    }
    
    /**
     * Check if user needs validation
     */
    private function needs_validation($user_id, $group_id) {
        // Check if group exists
        $group = groups_get_group($group_id);
        if (!$group || !$group->id) {
            error_log("BB Activity Validator: Group ID $group_id does not exist");
            return false;
        }
        
        // Check if group is cohort type
        $group_type = groups_get_groupmeta($group_id, 'group_type');
        $is_cohort_name = stripos($group->name, 'cohort') !== false;
        
        // Debug info
        error_log("BB Activity Validator: Group ID $group_id, Name: {$group->name}, Type: $group_type, Is Cohort Name: " . ($is_cohort_name ? 'Yes' : 'No'));
        
        // For now, let's check if group name contains "cohort" as fallback
        if ($group_type !== 'cohort' && !$is_cohort_name) {
            error_log("BB Activity Validator: Group is not a cohort type");
            return false;
        }
        
        // Check if user is member
        $is_member = groups_is_user_member($user_id, $group_id);
        if (!$is_member) {
            error_log("BB Activity Validator: User $user_id is not a member of group $group_id");
            return false;
        }
        
        // Check admin status
        $is_admin = groups_is_user_admin($user_id, $group_id);
        $has_manage_options = user_can($user_id, 'manage_options');
        $is_mod = groups_is_user_mod($user_id, $group_id);
        
        // Only exclude admins, mods, and users with manage_options capability
        if ($is_admin || $is_mod || $has_manage_options) {
            error_log("BB Activity Validator: User $user_id is exempt from validation");
            return false;
        }
        
        return true;
    }
    
    /**
     * Store activity for validation
     */
    private function store_pending_activity($activity) {
        global $wpdb;
        $table = $wpdb->prefix . 'bb_pending_activities';
        
        // Ensure table exists
        $this->ensure_table_exists();
        
        $data = array(
            'user_id' => $activity->user_id,
            'group_id' => $activity->item_id,
            'content' => isset($activity->content) ? $activity->content : '',
            'activity_type' => isset($activity->type) ? $activity->type : 'activity_update',
            'activity_data' => maybe_serialize($activity),
            'status' => 'pending',
            'created_at' => current_time('mysql')
        );
        
        $result = $wpdb->insert($table, $data);
        
        return $result !== false;
    }
    
    /**
     * Ensure database table exists
     */
    private function ensure_table_exists() {
        global $wpdb;
        $table = $wpdb->prefix . 'bb_pending_activities';
        
        if ($wpdb->get_var("SHOW TABLES LIKE '{$table}'") != $table) {
            bb_create_pending_activities_table();
        }
    }
    
    /**
     * Notify group admins and mods
     */
    private function notify_admins($group_id, $user_id) {
        $admins = groups_get_group_admins($group_id);
        $mods = groups_get_group_mods($group_id);
        $all_admins = array_merge($admins, $mods);
        
        foreach ($all_admins as $admin) {
            bp_notifications_add_notification(array(
                'user_id' => $admin->user_id,
                'item_id' => $group_id,
                'secondary_item_id' => $user_id,
                'component_name' => 'groups',
                'component_action' => 'activity_validation_needed',
                'date_notified' => bp_core_current_time(),
                'is_new' => 1
            ));
        }
    }
    
    /**
     * Get pending activities for admin
     */
    public function get_pending_activities($admin_user_id = null) {
        global $wpdb;
        $table = $wpdb->prefix . 'bb_pending_activities';
        
        $sql = "SELECT p.*, u.display_name, g.name as group_name 
                FROM {$table} p 
                JOIN {$wpdb->users} u ON p.user_id = u.ID 
                JOIN {$wpdb->prefix}bp_groups g ON p.group_id = g.id 
                WHERE p.status = 'pending'";
        
        if ($admin_user_id && !current_user_can('manage_options')) {
            $sql .= $wpdb->prepare(" AND p.group_id IN (
                SELECT group_id FROM {$wpdb->prefix}bp_groups_members 
                WHERE user_id = %d AND (is_admin = 1 OR is_mod = 1)
            )", $admin_user_id);
        }
        
        $sql .= " ORDER BY p.created_at DESC";
        
        return $wpdb->get_results($sql);
    }
    
    /**
     * Handle admin validation (approve/reject)
     */
    public function handle_validation() {
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized access');
            return;
        }
        
        // Verify nonce for security
        if (!wp_verify_nonce($_POST['nonce'], 'validate_activity_nonce')) {
            wp_send_json_error('Security check failed');
            return;
        }
        
        $activity_id = intval($_POST['activity_id']);
        $action = sanitize_text_field($_POST['action_type']);
        $reason = sanitize_textarea_field($_POST['reason'] ?? '');
        
        global $wpdb;
        $table = $wpdb->prefix . 'bb_pending_activities';
        
        $pending = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table} WHERE id = %d AND status = 'pending'",
            $activity_id
        ));
        
        if (!$pending) {
            wp_send_json_error('Activity not found or already processed');
            return;
        }
        
        if ($action === 'approve') {
            $result = $this->approve_activity($pending);
            $message = $result ? 'Activity approved and posted!' : 'Failed to approve activity';
        } else {
            $this->reject_activity($pending, $reason);
            $message = 'Activity rejected!';
        }
        
        // Update status
        $wpdb->update(
            $table,
            array(
                'status' => $action === 'approve' ? 'approved' : 'rejected',
                'reviewed_by' => get_current_user_id(),
                'reviewed_at' => current_time('mysql'),
                'rejection_reason' => $reason
            ),
            array('id' => $activity_id),
            array('%s', '%d', '%s', '%s'),
            array('%d')
        );
        
        wp_send_json_success($message);
    }
    
 /**
 * Approve and post the activity
 */
private function approve_activity($pending) {
    // Temporarily remove our validation hook to prevent infinite loop
    remove_action('bp_activity_before_save', array($this, 'check_and_hold_activity'), 1);
    
    $activity_args = array(
        'user_id' => $pending->user_id,
        'component' => 'groups',
        'type' => $pending->activity_type ?: 'activity_update',
        'item_id' => $pending->group_id,
        'content' => $pending->content,
        'recorded_time' => bp_core_current_time()
    );
    
    $activity_id = bp_activity_add($activity_args);
    
    // Re-add our validation hook
    add_action('bp_activity_before_save', array($this, 'check_and_hold_activity'), 1);
    
    if ($activity_id) {
        // Get group name
        $group = groups_get_group($pending->group_id);
        $group_name = $group ? $group->name : 'group';
        
        // Create notification with proper formatting
        bp_notifications_add_notification(array(
            'user_id' => $pending->user_id,
            'item_id' => $activity_id,
            'secondary_item_id' => $pending->group_id,
            'component_name' => 'groups',
            'component_action' => 'activity_approved',
            'date_notified' => bp_core_current_time(),
            'is_new' => 1,
        ));
        
        // Simple email notification
        $user = get_user_by('id', $pending->user_id);
        if ($user && $group) {
            $subject = "Your post in {$group_name} was approved";
            $message = "Your post in {$group_name} has been approved and is now visible to other members.";
            
            // Send the email
            wp_mail($user->user_email, $subject, $message);
        }
        
        return true;
    }
    
    return false;
}

/**
 * Register notification formatting for activity approval
 * Add this to your __construct() method or init hook
 */
public function register_notification_format() {
    add_filter('bp_notifications_get_notifications_for_user', array($this, 'format_activity_approved_notification'), 10, 5);
}

/**
 * Format the activity approved notification
 */
public function format_activity_approved_notification($notifications, $user_id, $format, $notification_id, $escape) {
    if (!is_array($notifications)) {
        return $notifications;
    }
    
    foreach ($notifications as $key => $notification) {
        if (is_object($notification) && 
            $notification->component_name === 'groups' && 
            $notification->component_action === 'activity_approved') {
            
            $group = groups_get_group($notification->secondary_item_id);
            $group_name = $group ? $group->name : 'a group';
            
            if ($format === 'string') {
                $notifications[$key] = sprintf(
                    'Your post in %s was approved and is now visible.',
                    $group_name
                );
            } else {
                $notifications[$key]->primary_link = bp_get_group_permalink($group);
                $notifications[$key]->content = sprintf(
                    'Your post in <strong>%s</strong> was approved and is now visible.',
                    $group_name
                );
                $notifications[$key]->href = bp_get_group_permalink($group);
            }
        }
    }
    
    return $notifications;
}
    
    /**
     * Reject the activity and notify user
     */
    private function reject_activity($pending, $reason) {
        // Store content snippet in notification meta
        $content_snippet = wp_trim_words(strip_tags($pending->content), 30);
        
        // Get group name
        $group = groups_get_group($pending->group_id);
        $group_name = $group ? $group->name : 'group';
        
        // Simple notification
        bp_notifications_add_notification(array(
            'user_id' => $pending->user_id,
            'item_id' => $pending->group_id,
            'component_name' => 'groups',
            'component_action' => 'activity_rejected',
            'date_notified' => bp_core_current_time(),
            'is_new' => 1,
        ));
        
        // Send email notification
        $user = get_user_by('id', $pending->user_id);
        
        if ($user && $group) {
            $subject = "Your post in {$group_name} was not approved";
            $message = "Your post in {$group_name} was not approved and will not be visible to other members.";
            
            // Add reason if provided
            if (!empty($reason)) {
                $message .= "\n\nReason: {$reason}";
            }
            
            $message .= "\n\nYou can create a new post that follows the group guidelines.";
            
            // Send the email
            wp_mail($user->user_email, $subject, $message);
        }
    }
}

new BB_Activity_Validator();


// Initialize the validator only when BuddyPress is loaded
add_action('bp_loaded', function() {
    if (class_exists('BP_Activity_Activity')) {
        new BB_Activity_Validator();
    }
});

// Create database table
function bb_create_pending_activities_table() {
    global $wpdb;
    
    $table_name = $wpdb->prefix . 'bb_pending_activities';
    $charset_collate = $wpdb->get_charset_collate();
    
    $sql = "CREATE TABLE IF NOT EXISTS $table_name (
        id int(11) NOT NULL AUTO_INCREMENT,
        user_id int(11) NOT NULL,
        group_id int(11) NOT NULL,
        content longtext NOT NULL,
        activity_type varchar(50) DEFAULT 'activity_update',
        activity_data longtext NOT NULL,
        status varchar(20) DEFAULT 'pending',
        created_at datetime NOT NULL,
        reviewed_by int(11) NULL,
        reviewed_at datetime NULL,
        rejection_reason text NULL,
        PRIMARY KEY (id),
        KEY user_id (user_id),
        KEY group_id (group_id),
        KEY status (status)
    ) $charset_collate;";
    
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}

// Run table creation on theme setup
add_action('after_setup_theme', 'bb_create_pending_activities_table');

// Admin page to manage pending activities
function bb_pending_activities_admin_page() {
    $validator = new BB_Activity_Validator();
    $pending_activities = $validator->get_pending_activities(get_current_user_id());
    $nonce = wp_create_nonce('validate_activity_nonce');
    ?>
    <div class="wrap">
        <h1><?php _e('Pending Activity Posts', 'textdomain'); ?></h1>
        
        <?php if (empty($pending_activities)): ?>
            <div class="notice notice-info">
                <p><?php _e('No pending activities to review.', 'textdomain'); ?></p>
            </div>
        <?php else: ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php _e('User', 'textdomain'); ?></th>
                        <th><?php _e('Group', 'textdomain'); ?></th>
                        <th><?php _e('Content', 'textdomain'); ?></th>
                        <th><?php _e('Submitted', 'textdomain'); ?></th>
                        <th><?php _e('Actions', 'textdomain'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pending_activities as $activity): ?>
                    <tr id="activity-<?php echo $activity->id; ?>">
                        <td><?php echo esc_html($activity->display_name); ?></td>
                        <td><?php echo esc_html($activity->group_name); ?></td>
                        <td>
                            <div class="activity-content" style="max-width: 300px;">
                                <?php echo wp_trim_words(wp_strip_all_tags($activity->content), 20); ?>
                            </div>
                            <button type="button" class="button-link view-full-content" data-content="<?php echo esc_attr($activity->content); ?>">
                                <?php _e('View Full', 'textdomain'); ?>
                            </button>
                        </td>
                        <td><?php echo date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($activity->created_at)); ?></td>
                        <td>
                            <button class="button button-primary approve-btn" data-id="<?php echo $activity->id; ?>" data-nonce="<?php echo $nonce; ?>">
                                <?php _e('Approve', 'textdomain'); ?>
                            </button>
                            <button class="button button-secondary reject-btn" data-id="<?php echo $activity->id; ?>" data-nonce="<?php echo $nonce; ?>">
                                <?php _e('Reject', 'textdomain'); ?>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
    
    <script>
    jQuery(document).ready(function($) {
        $('.approve-btn').click(function() {
            var activityId = $(this).data('id');
            var nonce = $(this).data('nonce');
            
            if (confirm('Are you sure you want to approve this post?')) {
                validateActivity(activityId, 'approve', '', nonce);
            }
        });
        
        $('.reject-btn').click(function() {
            var activityId = $(this).data('id');
            var nonce = $(this).data('nonce');
            var reason = prompt('Reason for rejection (optional):');
            
            if (reason !== null) {
                validateActivity(activityId, 'reject', reason, nonce);
            }
        });
        
        $('.view-full-content').click(function() {
            var content = $(this).data('content');
            alert(content);
        });
        
        function validateActivity(id, action, reason, nonce) {
            var $row = $('#activity-' + id);
            $row.css('opacity', '0.5');
            
            $.post(ajaxurl, {
                action: 'validate_activity',
                activity_id: id,
                action_type: action,
                reason: reason || '',
                nonce: nonce
            }, function(response) {
                if (response.success) {
                    $row.fadeOut(function() {
                        $row.remove();
                        if ($('tbody tr').length === 0) {
                            location.reload();
                        }
                    });
                } else {
                    alert('Error: ' + response.data);
                    $row.css('opacity', '1');
                }
            }).fail(function() {
                alert('Request failed. Please try again.');
                $row.css('opacity', '1');
            });
        }
    });
    </script>
    <?php
}

// Add admin menu as BuddyBoss submenu
add_action('admin_menu', function() {
    // Add as BuddyBoss submenu
    add_submenu_page(
        'buddyboss-platform',
        __('Pending Activities', 'textdomain'),
        __('Pending Activities', 'textdomain'),
        'manage_options',
        'pending-activities',
        'bb_pending_activities_admin_page'
    );
});

// Add admin notification for pending activities count
add_action('admin_bar_menu', function($wp_admin_bar) {
    if (!current_user_can('manage_options')) {
        return;
    }
    
    global $wpdb;
    $table = $wpdb->prefix . 'bb_pending_activities';
    $count = $wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE status = 'pending'");
    
    if ($count > 0) {
        $wp_admin_bar->add_node(array(
            'id' => 'pending-activities',
            'title' => sprintf(__('Pending Activities (%d)', 'textdomain'), $count),
            'href' => admin_url('admin.php?page=pending-activities'),
        ));
    }
}, 100);

// AJAX handler to check if a recent validation occurred (for better error handling)
add_action('wp_ajax_check_recent_validation', 'bb_check_recent_validation');
add_action('wp_ajax_nopriv_check_recent_validation', 'bb_check_recent_validation');

function bb_check_recent_validation() {
    global $wpdb;
    $table = $wpdb->prefix . 'bb_pending_activities';
    $user_id = get_current_user_id();
    
    // Check if there's a pending activity created in the last 10 seconds
    $recent = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$table} 
        WHERE user_id = %d 
        AND status = 'pending' 
        AND created_at >= DATE_SUB(NOW(), INTERVAL 10 SECOND)",
        $user_id
    ));
    
    wp_send_json_success(array(
        'recent_validation' => ($recent > 0),
        'count' => (int)$recent
    ));
}

// Add JavaScript for better user experience with page refresh and draft clearing
add_action('wp_footer', function() {
    // Only run on group activity pages
    if (!bp_is_group() || !bp_is_current_action('activity')) {
        return;
    }
	?>
		<script>
		jQuery(document).ready(function($) {
			// Check if we have a validation success parameter
			const urlParams = new URLSearchParams(window.location.search);
			if (urlParams.get('validation_success') === '1') {
				// Remove the parameter from URL
				const url = new URL(window.location);
				url.searchParams.delete('validation_success');
				window.history.replaceState({}, document.title, url);

				// Clear any draft content
				clearDraftContent();
                
                // Show success message
                // showSuccessMessage('✅ Success! Your post has been submitted for review. You\'ll be notified once it\'s approved.');
			}

			// Handle activity form submission for better UX
			$(document).on('submit', '#whats-new-form', function(e) {
				const $form = $(this);
				const $submitBtn = $form.find('#aw-whats-new-submit, input[type="submit"]');
				const $textarea = $form.find('#whats-new');

				if ($textarea.val().trim()) {
					$submitBtn.prop('disabled', true).val('Submitting...');

					// Add a loading indicator
					if (!$form.find('.validation-loading').length) {
						$form.append('<div class="validation-loading" style="text-align:center; margin-top:10px; color:#666;"><i class="fa fa-spinner fa-spin"></i> Submitting for review...</div>');
					}
				}
			});

			// Enhanced AJAX handler for activity posts
			$(document).ajaxComplete(function(event, xhr, settings) {
				// Only target specific BuddyBoss activity post AJAX calls
				if (settings.data && 
					(settings.data.includes('action=post_update') || 
					 settings.data.includes('bp_nouveau_activity_post_update'))) {

					try {
						const response = JSON.parse(xhr.responseText);

						// First check specifically for our validator response
						if (response.success && 
							response.data && 
							response.data.bb_activity_validation_response === true) {

							console.log('BB Activity Validator response detected');

							// Clear draft content immediately
							clearDraftContent();
                            
                            // Show success message
                            showSuccessMessage(response.data.message || 'Your post has been submitted for review');

							// Redirect after a short delay if specified
							if (response.data.redirect) {
								setTimeout(function() {
									window.location.href = response.data.redirect;
								}, 2000);
							}
                            
                            // Prevent default error handling by returning early
                            return;
						}
                        
                        // Handle BuddyBoss error response that might be related to our validation
                        if (!response.success && response.data && typeof response.data.message === 'string') {
                            if (response.data.message.includes('problem posting your update')) {
                                // This is likely our validation kicking in, but BuddyBoss sent a generic error
                                // Let's check if we have any activities in the DB
                                checkForPendingActivities();
                            }
                        }
					} catch (e) {
						// Not a JSON response, ignore
					}
				}
			});
            
            // Function to check if this was actually a successful validation
            function checkForPendingActivities() {
                // Make a simple AJAX request to check if an activity was just submitted for validation
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'check_recent_validation'
                    },
                    success: function(response) {
                        if (response.success && response.data.recent_validation) {
                            // This was indeed a successful validation
                            clearDraftContent();
                            showSuccessMessage('✅ Success! Your post has been submitted for review. You\'ll be notified once it\'s approved.');
                        }
                    }
                });
            }
            
            // Function to show success message
            function showSuccessMessage(message) {
                // Remove any existing messages
                $('.bp-messages.success').remove();
                
                // Create and insert a new message
                const $message = $('<div class="bp-messages success"><p>' + message + '</p></div>');
                $('#bp-nouveau-activity-form').prepend($message);
                
                // Scroll to the message
                $('html, body').animate({
                    scrollTop: $message.offset().top - 100
                }, 500);
            }

			// Function to clear draft content
			function clearDraftContent() {
				// Clear textarea
				$('#whats-new').val('');

				// Clear any media attachments
				$('.activity-media-container').empty();

				// Clear any document attachments
				$('.activity-document-container').empty();

				// Reset any file inputs
				$('input[type="file"]').val('');

				// Clear any draft data stored in localStorage (if any)
				if (typeof(Storage) !== "undefined") {
					localStorage.removeItem('bp_activity_draft');
					localStorage.removeItem('bp_activity_draft_media');
					localStorage.removeItem('bp_activity_draft_documents');
                    localStorage.removeItem('bp_nouveau_activity_draft');
				}

				// Reset form to initial state
				if ($('#whats-new-form').length) {
					$('#whats-new-form')[0].reset();
                    
                    // Re-enable the submit button
                    $('#whats-new-form').find('#aw-whats-new-submit, input[type="submit"]').prop('disabled', false).val('Post Update');
                    
                    // Remove loading indicator
                    $('#whats-new-form .validation-loading').remove();
				}

				// Trigger any BB events for form reset
				$(document).trigger('bb_activity_form_reset');
			}
		});
		</script>
    
    <style>
    .validation-loading {
        background: #f0f8ff;
        border: 1px solid #ddd;
        border-radius: 4px;
        padding: 10px;
        font-style: italic;
    }
    
    #bp-nouveau-activity-form .bp-messages.success {
        background: #d4edda;
        border: 1px solid #c3e6cb;
        color: #155724;
        padding: 15px;
        border-radius: 5px;
        margin-bottom: 20px;
        font-weight: 500;
    }
    
    #bp-nouveau-activity-form .bp-messages.success p {
        margin: 0;
        padding: 0;
    }
    
    #bp-nouveau-activity-form .bp-messages.success::before {
        content: "";
        display: inline-block;
        margin-right: 8px;
    }
    
    /* Better error message styling */
    #bp-nouveau-activity-form .bp-messages.error {
        background: #f8d7da;
        border: 1px solid #f5c6cb;
        color: #721c24;
        padding: 15px;
        border-radius: 5px;
        margin-bottom: 20px;
    }
    </style>
    <?php
});
