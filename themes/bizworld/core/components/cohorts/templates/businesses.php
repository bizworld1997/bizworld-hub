<?php
/**
 * Businesses Table Template - Refactored with Select2
 *
 * @package BizWorld
 */
if (!defined('ABSPATH')) exit;

$cohort_id = bp_get_current_group_id();
global $wpdb;

$user_id = get_current_user_id();
$is_admin = current_user_can('manage_options');

// Get business groups
if ($is_admin) {
    $business_groups = $wpdb->get_results($wpdb->prepare(
        "SELECT id, name FROM {$wpdb->prefix}bp_groups WHERE parent_id = %d",
        $cohort_id
    ));
} else {
    $business_groups = $wpdb->get_results($wpdb->prepare(
        "SELECT g.id, g.name 
         FROM {$wpdb->prefix}bp_groups g
         LEFT JOIN {$wpdb->prefix}bp_groups_members m ON g.id = m.group_id AND m.user_id = %d
         WHERE g.parent_id = %d AND m.user_id IS NOT NULL",
        $user_id, $cohort_id
    ));
}

// Get users with BuddyBoss member type 'cohort_student'
$students_with_member_type = [];
if (function_exists('bp_member_type_get_all')) {
    $students_with_member_type = get_users([
        'meta_query' => [
            [
                'key' => 'bp_member_type',
                'value' => 'cohort_student',
                'compare' => '='
            ]
        ]
    ]);
}

// Get users with WordPress role 'student'
$students_with_wp_role = get_users([
    'role' => 'student'
]);

// Combine and deduplicate students
$all_students_raw = array_merge($students_with_member_type, $students_with_wp_role);
$all_students = [];
$student_ids = [];

foreach ($all_students_raw as $student) {
    if (!in_array($student->ID, $student_ids)) {
        $all_students[] = $student;
        $student_ids[] = $student->ID;
    }
}

// Get all mentors for the mentor management section
$all_users_with_caps = get_users([
    'meta_query' => [
        [
            'key' => $wpdb->prefix . 'capabilities',
            'value' => '',
            'compare' => '!='
        ]
    ]
]);

// Get students who already have businesses in this cohort
$students_with_businesses = $wpdb->get_results($wpdb->prepare(
    "SELECT DISTINCT m.user_id 
     FROM {$wpdb->prefix}bp_groups_members m
     INNER JOIN {$wpdb->prefix}bp_groups g ON m.group_id = g.id
     WHERE g.parent_id = %d",
    $cohort_id
));

$assigned_student_ids = array_column($students_with_businesses, 'user_id');

// Filter out students who already have businesses
$available_students = [];
foreach ($all_students as $student) {
    if (!in_array($student->ID, $assigned_student_ids)) {
        $available_students[] = $student;
    }
}

// Process existing business members and mentors
$mentors = [];
$business_members = []; // Will store users by business group ID

foreach ($all_users_with_caps as $user) {
    $capabilities = get_user_meta($user->ID, $wpdb->prefix . 'capabilities', true);
    $caps = maybe_unserialize($capabilities);
    
    if (is_array($caps)) {
        // Check for mentor capability
        if (isset($caps['mentor'])) {
            $mentors[] = $user;
        }
        
        // Get user's business group memberships for this cohort
        $user_business_groups = $wpdb->get_results($wpdb->prepare(
            "SELECT group_id FROM {$wpdb->prefix}bp_groups_members 
             WHERE user_id = %d AND group_id IN (
                 SELECT id FROM {$wpdb->prefix}bp_groups WHERE parent_id = %d
             )",
            $user->ID, $cohort_id
        ));
        
        foreach ($user_business_groups as $membership) {
            if (!isset($business_members[$membership->group_id])) {
                $business_members[$membership->group_id] = [];
            }
            $business_members[$membership->group_id][] = [
                'user' => $user,
                'capabilities' => $caps
            ];
        }
    }
}

// Prepare available students data for Select2
$students_data = [];
foreach ($available_students as $student) {
    $students_data[] = [
        'id' => $student->ID,
        'text' => $student->display_name,
        'email' => $student->user_email,
    ];
}
?>

<?php if (current_user_can('manage_options')): ?>
<div style="display: flex; justify-content: flex-end; align-items: center; margin-bottom: 16px;">
    <button class="button button-primary" id="show-create-business" style="min-width: 180px;">
        <?php _e('Create Business', 'bzw-theme'); ?>
    </button>
</div>
<?php endif ?>

<!-- Create Business Modal -->
<div id="create-business-modal" class="bzw-create-business-modal" style="display: none;">
    <div class="bzw-create-business-modal-content">
        <div class="bzw-create-business-modal-header">
            <h3><?php _e('Create New Business', 'bzw-theme'); ?></h3>
            <span class="bzw-create-business-modal-close">&times;</span>
        </div>
        <div class="bzw-create-business-modal-body">
            <form id="new-business-form">
                <div class="bzw-form-group">
                    <label for="business_name"><?php _e('Business Name', 'bzw-theme'); ?></label>
                    <input type="text" id="business_name" name="business_name" required />
                </div>
                <div class="bzw-form-group">
                    <label for="student_select"><?php _e('Select Student', 'bzw-theme'); ?></label>
                    <select id="student_select" name="business_student" style="width: 100%;">
                        <option value=""><?php _e('Choose a student...', 'bzw-theme'); ?></option>
                    </select>
                </div>
                <input type="hidden" name="cohort_id" value="<?php echo esc_attr($cohort_id); ?>" />
                <input type="hidden" name="security" value="<?php echo wp_create_nonce('bzw_create_business_nonce'); ?>" />
            </form>
        </div>
        <div class="bzw-create-business-modal-footer">
            <button type="button" class="button" id="cancel-create-business"><?php _e('Cancel', 'bzw-theme'); ?></button>
            <button type="button" class="button button-primary" id="submit-create-business" disabled><?php _e('Create Business', 'bzw-theme'); ?></button>
        </div>
    </div>
</div>

<?php if (empty($business_groups)) : ?>
    <p style="color: #888;"><?php _e('No businesses found in this cohort.', 'bzw-theme'); ?></p>
<?php else : ?>
    <table class="bzw-business-table">
        <thead>
            <tr>
                <th><?php _e('Business Name', 'bzw-theme'); ?></th>
                <th><?php _e('Student', 'bzw-theme'); ?></th>
                <th><?php _e('Business Coaches', 'bzw-theme'); ?></th>
                <th><?php _e('Actions', 'bzw-theme'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($business_groups as $business) :
                $business_id = $business->id;
                $business_name = $business->name;

                // Get members for this business from our pre-loaded data
                $members = isset($business_members[$business_id]) ? $business_members[$business_id] : [];
                
                $student = '';
                $business_mentors = [];
                $student_id = '';

                foreach ($members as $member) {
                    $user = $member['user'];
                    $caps = $member['capabilities'];
                    
                    // Check for student - either BuddyBoss member type or WordPress role
                    $is_student = false;
                    
                    // Check BuddyBoss member type
                    if (function_exists('bp_get_member_type')) {
                        $member_type = bp_get_member_type($user->ID);
                        if ($member_type === 'cohort_student') {
                            $is_student = true;
                        }
                    }
                    
                    // Check WordPress role
                    if (!$is_student && in_array('student', $user->roles)) {
                        $is_student = true;
                    }
                    
                    if ($is_student) {
                        $student = esc_html($user->display_name);
                        $student_id = $user->ID;
                    }
                    if (isset($caps['mentor'])) {
                        $business_mentors[] = esc_html($user->display_name);
                    }
                }
            ?>
                <tr>
                    <td>
                        <a href="<?php echo esc_url(bp_get_group_permalink(groups_get_group($business_id)) . 'courses/'); ?>">
                            <?php echo esc_html($business_name); ?>
                        </a>
                    </td>
                    <td><?php echo $student ?: '<span style="color:#aaa;">' . __('None', 'bzw-theme') . '</span>'; ?></td>
                    <td><?php echo $business_mentors ? implode(', ', $business_mentors) : '<span style="color:#aaa;">' . __('None', 'bzw-theme') . '</span>'; ?></td>
                    <td>
                        <a href="<?php echo esc_url(bp_get_group_permalink(groups_get_group($business_id)) . 'courses/'); ?>" class="button button-small"><?php _e('View', 'bzw-theme'); ?></a>
                        <?php if (current_user_can('manage_options') || bp_group_is_admin()) : ?>
                            <a href="#" class="button button-small manage-business-btn" data-business-id="<?php echo esc_attr($business_id); ?>" data-business-name="<?php echo esc_attr($business_name); ?>"><?php _e('Manage', 'bzw-theme'); ?></a>
                            <a href="#" class="button button-small delete-business-btn"
                               data-business-id="<?php echo esc_attr($business_id); ?>"
                               data-business-name="<?php echo esc_attr($business_name); ?>"
                               data-student-id="<?php echo esc_attr($student_id); ?>"
                               style="background-color: #d32f2f; color: white; border: none;">
                                <?php _e('Delete', 'bzw-theme'); ?>
                            </a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<!-- Business Mentors Modal -->
<div id="business-mentors-modal" class="business-modal">
    <div class="business-modal-content">
        <div class="business-modal-header">
            <h3><?php _e('Manage Business Coaches', 'bzw-theme'); ?>: <span id="modal-business-name"></span></h3>
            <span class="business-modal-close">&times;</span>
        </div>
        <div class="business-modal-body">
            <div id="mentor-action-loading" style="display: none; text-align: center; padding: 1em;">
              <span class="spinner is-active" style="float: none;"></span>
              <p>Updating mentors...</p>
            </div>
            <div id="mentor-loading" style="text-align: center; padding: 20px;">
                <?php _e('Loading business coaches...', 'bzw-theme'); ?>
            </div>
            <div id="mentor-list-container" class="mentor-grid" style="display: none;">
                <?php if (!empty($mentors)) : ?>
                    <?php foreach ($mentors as $mentor) : ?>
                        <div class="mentor-item">
                            <span class="mentor-name"><?php echo esc_html($mentor->display_name); ?></span>
                            <button type="button" 
                                    class="bzw-mentor-action add-mentor" 
                                    data-mentor-id="<?php echo esc_attr($mentor->ID); ?>"
                                    title="<?php _e('Add Mentor', 'bzw-theme'); ?>">+</button>
                        </div>
                    <?php endforeach; ?>
                <?php else : ?>
                    <p><?php _e('No mentors found.', 'bzw-theme'); ?></p>
                <?php endif; ?>
            </div>
        </div>
        <div class="business-modal-footer">
            <button type="button" class="button" id="cancel-business-mentors"><?php _e('Close', 'bzw-theme'); ?></button>
        </div>
    </div>
</div>

<!-- Delete Business Confirmation Modal -->
<div id="delete-business-modal" class="business-modal">
    <div class="business-modal-content" style="max-width: 500px;">
        <div class="business-modal-header">
            <h3><?php _e('Delete Business', 'bzw-theme'); ?></h3>
            <span class="business-modal-close">&times;</span>
        </div>
        <div class="business-modal-body">
            <p><?php _e('Are you sure you want to delete the business', 'bzw-theme'); ?> "<span id="delete-business-name"></span>"?</p>
            <p style="color: #d32f2f; font-weight: bold;"><?php _e('This action cannot be undone!', 'bzw-theme'); ?></p>
            <p><?php _e('All associated data, including student assignments and course progress, will be permanently deleted.', 'bzw-theme'); ?></p>
        </div>
        <div class="business-modal-footer">
            <button type="button" class="button" id="cancel-delete-business"><?php _e('Cancel', 'bzw-theme'); ?></button>
            <button type="button" class="button" id="confirm-delete-business" style="background-color: #d32f2f; color: white; border: none;"><?php _e('Delete Business', 'bzw-theme'); ?></button>
        </div>
    </div>
</div>

<script>
// Define ajaxurl if it's not already defined
if (typeof ajaxurl === 'undefined') {
    var ajaxurl = '<?php echo esc_url(admin_url('admin-ajax.php')); ?>';
}

jQuery(document).ready(function($) {
    // Students data for Select2 (only available students without businesses)
    var studentsData = <?php echo json_encode($students_data); ?>;
    
    // Initialize Select2 when modal opens
    $('#show-create-business').on('click', function() {
        $('#create-business-modal').show();
        
        // Initialize Select2 if not already initialized
        if (!$('#student_select').hasClass('select2-hidden-accessible')) {
            $('#student_select').select2({
                data: studentsData,
                placeholder: '<?php _e('Search and select a student...', 'bzw-theme'); ?>',
                allowClear: true,
                width: '100%',
                dropdownParent: $('#create-business-modal'),
                templateResult: function(student) {
                    if (!student.id) return student.text;
                    
                    var $result = $('<div class="student-result">' +
                        '<div class="student-name">' + student.text + '</div>' +
                        '<div class="student-email" style="color: #666; font-size: 0.9em;">' + student.email + '</div>' +
                        '</div>');
                    return $result;
                },
                templateSelection: function(student) {
                    return student.text || student.id;
                }
            });
        }
    });
    
    // Handle student selection change
    $('#student_select').on('change', function() {
        var selectedValue = $(this).val();
        $('#submit-create-business').prop('disabled', !selectedValue || !$('#business_name').val().trim());
    });
    
    // Handle business name input
    $('#business_name').on('input', function() {
        var businessName = $(this).val().trim();
        var selectedStudent = $('#student_select').val();
        $('#submit-create-business').prop('disabled', !businessName || !selectedStudent);
    });
    
    // Modal close handlers
    $('.bzw-create-business-modal-close, #cancel-create-business').on('click', function() {
        $('#create-business-modal').hide();
        $('#student_select').select2('destroy');
        $('#new-business-form')[0].reset();
        $('#submit-create-business').prop('disabled', true);
    });
    
    // Form submission
    $('#submit-create-business').on('click', function() {
        var formData = {
            action: 'bzw_create_business',
            business_name: $('#business_name').val(),
            student_id: $('#student_select').val(), // Changed from business_student to student_id
            cohort_id: $('input[name="cohort_id"]').val(),
            security: $('input[name="security"]').val()
        };
        
        console.log('Submitting business creation with data:', formData);
        
        $(this).prop('disabled', true).text('<?php _e('Creating...', 'bzw-theme'); ?>');
        
        $.post(ajaxurl, formData, function(response) {
            console.log('Business creation response:', response);
            if (response.success) {
                location.reload();
            } else {
                var errorMessage = '';
                if (response.data && response.data.message) {
                    errorMessage = response.data.message;
                } else if (typeof response.data === 'string') {
                    errorMessage = response.data;
                } else {
                    errorMessage = '<?php _e('Error creating business', 'bzw-theme'); ?>';
                }
                
                alert(errorMessage);
                $('#submit-create-business').prop('disabled', false).text('<?php _e('Create Business', 'bzw-theme'); ?>');
            }
        }).fail(function(xhr, status, error) {
            console.error('AJAX error:', status, error);
            alert('<?php _e('Error connecting to server', 'bzw-theme'); ?>');
            $('#submit-create-business').prop('disabled', false).text('<?php _e('Create Business', 'bzw-theme'); ?>');
        });
    });
    
    // Close modal when clicking outside
    $(window).on('click', function(e) {
        if (e.target.id === 'create-business-modal') {
            $('#create-business-modal').hide();
            $('#student_select').select2('destroy');
            $('#new-business-form')[0].reset();
            $('#submit-create-business').prop('disabled', true);
        }
    });
});
</script>