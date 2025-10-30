<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

$current_group_id = bp_get_current_group_id();
$ld_group_id = bp_ld_sync('buddypress')->helpers->getLearndashGroupId($current_group_id);
$group_courses = learndash_group_enrolled_courses($ld_group_id);

// We'll now handle all script enqueuing in the BZW_Classroom_Assignments class
// Let's just make sure our translations are available for that class to use
global $bzw_classroom_assignments_translations;
$bzw_classroom_assignments_translations = array(
    'viewAssignment' => __('View Assignment', 'bzw-theme'),
    'studentName' => __('Student Name', 'bzw-theme'),
    'course' => __('Course', 'bzw-theme'),
    'lesson' => __('Lesson', 'bzw-theme'),
    'status' => __('Status', 'bzw-theme'),
    'submittedOn' => __('Submitted On', 'bzw-theme'),
    'description' => __('Description', 'bzw-theme'),
    'attachments' => __('Attachments', 'bzw-theme'),
    'approved' => __('Approved', 'bzw-theme'),
    'unapproved' => __('Unapproved', 'bzw-theme'),
    'pending' => __('Pending', 'bzw-theme'),
    'error' => __('An error occurred. Please try again.', 'bzw-theme'),
    'downloadFailed' => __('Download Failed', 'bzw-theme'),
    'loading' => __('Loading...', 'bzw-theme'),
    'downloadFile' => __('Download File', 'bzw-theme'),
    'assignmentApproved' => __('Assignment has been approved successfully', 'bzw-theme'),
    'assignmentRejected' => __('Assignment has been rejected', 'bzw-theme'),
    'success' => __('Success', 'bzw-theme')
);

// Force enqueue the script here if it hasn't been enqueued yet
if (!wp_script_is('bzw-classroom-assignments', 'enqueued')) {
    do_action('bzw_enqueue_classroom_assignments');
}
?>

<div id="classroom-assignments" class="classroom-management-content">
    <div class="assignments-header">
        <h2><?php esc_html_e('Student Assignments', 'bzw-theme'); ?></h2>
        <div class="assignments-filters">
            <div class="search-container">
                <input type="text" id="student-search" class="student-search-input" placeholder="<?php esc_attr_e('Search by student name...', 'bzw-theme'); ?>">
                <span class="search-icon">🔍</span>
            </div>
            <select id="status-filter" class="assignment-filter">
                <option value=""><?php esc_html_e('All Statuses', 'bzw-theme'); ?></option>
                <option value="pending"><?php esc_html_e('Pending', 'bzw-theme'); ?></option>
                <option value="unapproved"><?php esc_html_e('Unapproved', 'bzw-theme'); ?></option>
                <option value="approved"><?php esc_html_e('Approved', 'bzw-theme'); ?></option>
            </select>
        </div>
    </div>

    <div class="assignments-list">
        <?php
        // Collect all assignments first
        $all_assignments = array();
        
        foreach ($group_courses as $course_id) {
            // Get all lessons and topics that have assignments
            $course_steps = learndash_get_course_steps($course_id);
            
            foreach ($course_steps as $step_id) {
                $post_type = get_post_type($step_id);
                
                if ($post_type === 'sfwd-lessons' || $post_type === 'sfwd-topic') {
                    $group_users = learndash_get_groups_user_ids($ld_group_id);
                    
                    foreach ($group_users as $user_id) {
                        // Get assignments for this step
                        $assignments = learndash_get_user_assignments($step_id, $user_id, $course_id);
                        
                        if (!empty($assignments)) {
                            foreach ($assignments as $assignment) {
                                $all_assignments[] = array(
                                    'assignment' => $assignment,
                                    'course_id' => $course_id,
                                    'step_id' => $step_id,
                                    'user_id' => $user_id,
                                    'date' => strtotime($assignment->post_date)
                                );
                            }
                        }
                    }
                }
            }
        }
        
        // Sort assignments by date (newest first)
        usort($all_assignments, function($a, $b) {
            return $b['date'] - $a['date'];
        });
        
        // Now display the sorted assignments
        if (!empty($all_assignments)) {
            foreach ($all_assignments as $assignment_data) {
                $assignment = $assignment_data['assignment'];
                $course_id = $assignment_data['course_id'];
                $step_id = $assignment_data['step_id'];
                $user_id = $assignment_data['user_id'];
                
                $approval_status = get_post_meta($assignment->ID, 'approval_status', true);
                $all_meta = get_post_meta($assignment->ID, 'approval_status');
                
                if (empty($all_meta)) {
                    // Meta key doesn't exist
                    $status = 'pending';
                } elseif ($approval_status === '1') {
                    $status = 'approved';
                } elseif ($approval_status === '0') {
                    $status = 'unapproved';
                } else {
                    $status = 'pending'; // fallback
                }
                
                $student = get_userdata($user_id);
                $step = get_post($step_id);
                $course = get_post($course_id);
                ?>
                <?php 
                // Initialize content
                $assignment_content = '';
                
                // Get file attachments from both legacy and new LearnDash fields
                $file_urls = array();
                
                // Check legacy single file field
                $legacy_file = get_post_meta($assignment->ID, '_sfwd-assignment_file', true);
                if (!empty($legacy_file)) {
                    $file_urls[] = $legacy_file;
                }
                
                // Also check standard WordPress attachment URL
                $file_link = get_post_meta($assignment->ID, 'file_link', true);
                if (!empty($file_link)) {
                    $file_urls[] = $file_link;
                }
                
                // If we have any post content, add it first
                if (!empty($assignment->post_content)) {
                    $assignment_content .= '<div class="assignment-text">' . wpautop($assignment->post_content) . '</div>';
                }
                
                // Check new multi-file field
                $files_meta = get_post_meta($assignment->ID, 'assignment_upload', true);
                if (!empty($files_meta)) {
                    if (is_array($files_meta)) {
                        $file_urls = array_merge($file_urls, $files_meta);
                    } else {
                        $file_urls[] = $files_meta;
                    }
                }

                // Add files section if we have any files
                if (!empty($file_urls)) {
                    $assignment_content .= '<div class="assignment-files">';
                    foreach ($file_urls as $file_url) {
                        $file_name = basename($file_url);
                        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                        
                        // Choose icon based on file type
                        $icon = '📎';
                        switch ($file_ext) {
                            case 'pdf':
                                $icon = '📄';
                                break;
                            case 'doc':
                            case 'docx':
                                $icon = '📝';
                                break;
                            case 'xls':
                            case 'xlsx':
                                $icon = '📊';
                                break;
                            case 'jpg':
                            case 'jpeg':
                            case 'png':
                            case 'gif':
                                $icon = '🖼️';
                                break;
                        }
                        
                        $assignment_content .= sprintf(
                            '<p><a href="%s" target="_blank" class="assignment-file" data-type="%s">%s %s</a></p>',
                            esc_url($file_url),
                            esc_attr($file_ext),
                            $icon,
                            esc_html($file_name)
                        );
                    }
                    $assignment_content .= '</div>';
                }

                // If we have no content and no files, add a message
                if (empty($assignment_content)) {
                    $assignment_content = '<p class="no-content">' . esc_html__('No content or files available', 'bzw-theme') . '</p>';
                }
                ?>
                <div class="assignment-item"
                     <?php 
                     $item_data = array(
                         'id' => $assignment->ID,
                         'course' => $course_id,
                         'status' => $status,
                         'student' => $student->display_name,
                         'courseTitle' => $course->post_title,
                         'lessonTitle' => $step->post_title,
                         'date' => get_the_date('F j, Y', $assignment->ID),
                         'content' => $assignment_content
                     );
                     foreach ($item_data as $key => $value) {
                         echo ' data-' . esc_attr(strtolower(preg_replace('/([A-Z])/', '-$1', $key))) . '="' . esc_attr($value) . '"';
                     }
                     ?>>
                    <div class="assignment-info">
                        <h3><?php echo esc_html($student->display_name); ?></h3>
                        <p class="assignment-meta">
                            <span class="course-name"><?php echo esc_html($course->post_title); ?></span>
                            <span class="step-name"><?php echo esc_html($step->post_title); ?></span>
                            <span class="submission-date"><?php echo get_the_date('F j, Y', $assignment->ID); ?></span>
                        </p>
                    </div>
                    <div class="assignment-actions">
                        <button type="button" class="button view-assignment">
                            <?php esc_html_e('View Assignment', 'bzw-theme'); ?>
                        </button>
                        <?php
                        // Debug output
                        error_log('Rendering view button for assignment: ' . $assignment->ID);
                        ?>
                        <div class="assignment-status">
                            <?php if ($status === 'approved') : ?>
                                <span class="status-badge approved">
                                    <?php esc_html_e('Approved', 'bzw-theme'); ?>
                                </span>
                            <?php elseif ($status === 'unapproved') : ?>
                                <span class="status-badge rejected">
                                    <?php esc_html_e('Unapproved', 'bzw-theme'); ?>
                                </span>
                            <?php else : ?>
                                <span class="status-badge pending">
                                    <?php esc_html_e('Pending', 'bzw-theme'); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php
            }
        } else {
            ?>
            <div class="no-assignments">
                <div class="no-assignments-icon">📝</div>
                <h3><?php esc_html_e('No Assignments Yet', 'bzw-theme'); ?></h3>
                <p><?php esc_html_e('There are no assignments submitted yet in this classroom.', 'bzw-theme'); ?></p>
            </div>
            <?php
        }
        ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var statusFilter = document.getElementById('status-filter');
    var studentSearch = document.getElementById('student-search');
    var assignmentItems = document.querySelectorAll('.assignment-item');
    var noAssignmentsMsg = document.querySelector('.no-assignments');
    
    function filterAssignments() {
        var selectedStatus = statusFilter.value;
        var searchTerm = studentSearch ? studentSearch.value.toLowerCase() : '';
        var visibleCount = 0;
        
        assignmentItems.forEach(function(item) {
            var itemStatus = item.getAttribute('data-status');
            var itemStudent = item.getAttribute('data-student').toLowerCase();
            var showItem = true;
            
            // Check status filter
            if (selectedStatus && itemStatus !== selectedStatus) {
                showItem = false;
            }
            
            // Check student name search
            if (searchTerm && !itemStudent.includes(searchTerm)) {
                showItem = false;
            }
            
            // Show or hide item
            if (showItem) {
                item.style.display = '';
                visibleCount++;
            } else {
                item.style.display = 'none';
            }
        });
        
        // Show/hide "no assignments" message
        if (noAssignmentsMsg) {
            if (visibleCount === 0 && assignmentItems.length > 0) {
                // Create filtered message if it doesn't exist
                var filteredMsg = document.querySelector('.no-assignments-filtered');
                if (!filteredMsg) {
                    filteredMsg = document.createElement('div');
                    filteredMsg.className = 'no-assignments no-assignments-filtered';
                    document.querySelector('.assignments-list').appendChild(filteredMsg);
                }
                
                // Build a message based on active filters
                var messageTitle = '<?php esc_html_e('No Matching Assignments', 'bzw-theme'); ?>';
                var messageText = '';
                
                if (selectedStatus && searchTerm) {
                    // Both status and search filters active
                    messageText = '<?php esc_html_e('No', 'bzw-theme'); ?> <strong>' + selectedStatus + '</strong> <?php esc_html_e('assignments found for student', 'bzw-theme'); ?> <strong>"' + searchTerm + '"</strong>';
                } else if (selectedStatus) {
                    // Only status filter active
                    messageText = '<?php esc_html_e('No assignments with status', 'bzw-theme'); ?> <strong>' + selectedStatus + '</strong> <?php esc_html_e('found.', 'bzw-theme'); ?>';
                } else if (searchTerm) {
                    // Only search filter active
                    messageText = '<?php esc_html_e('No assignments found for student', 'bzw-theme'); ?> <strong>"' + searchTerm + '"</strong>';
                } else {
                    // Default message
                    messageText = '<?php esc_html_e('No assignments match your current filters. Try adjusting your selection.', 'bzw-theme'); ?>';
                }
                
                filteredMsg.innerHTML = '<div class="no-assignments-icon">🔍</div><h3>' + messageTitle + '</h3><p>' + messageText + '</p>';
                filteredMsg.style.display = '';
            } else {
                var filteredMsg = document.querySelector('.no-assignments-filtered');
                if (filteredMsg) {
                    filteredMsg.style.display = 'none';
                }
            }
        }
    }
    
    // Add event listeners
    if (statusFilter) {
        statusFilter.addEventListener('change', filterAssignments);
    }
    
    if (studentSearch) {
        studentSearch.addEventListener('input', debounce(filterAssignments, 300));
    }
    
    // Debounce function to prevent excessive filtering on rapid typing
    function debounce(func, delay) {
        let timeout;
        return function() {
            const context = this;
            const args = arguments;
            clearTimeout(timeout);
            timeout = setTimeout(function() {
                func.apply(context, args);
            }, delay);
        };
    }
});
</script>

<style>
.assignments-filters {
    display: flex;
    gap: 15px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.assignment-filter {
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
    min-width: 150px;
    cursor: pointer;
    transition: border-color 0.3s;
}

.search-container {
    position: relative;
    min-width: 240px;
}

.student-search-input {
    width: 100%;
    padding: 8px 12px;
    padding-right: 36px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
    transition: border-color 0.3s, box-shadow 0.3s;
}

.student-search-input:focus {
    outline: none;
    border-color: #3085d6;
    box-shadow: 0 0 0 2px rgba(48, 133, 214, 0.1);
}

.search-icon {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #999;
    pointer-events: none;
}

.assignment-filter:hover {
    border-color: #999;
}

.assignment-filter:focus {
    outline: none;
    border-color: #3085d6;
    box-shadow: 0 0 0 2px rgba(48, 133, 214, 0.1);
}

.no-assignments-filtered {
    text-align: center;
    padding: 40px 20px;
    background: #f8f9fa;
    border-radius: 8px;
    margin-top: 20px;
}

.no-assignments-filtered .no-assignments-icon {
    font-size: 48px;
    margin-bottom: 15px;
}

.no-assignments-filtered h3 {
    margin: 0 0 10px 0;
    color: #333;
}

.no-assignments-filtered p {
    margin: 0;
    color: #666;
}

.assignment-item {
    transition: opacity 0.3s ease;
}
.assignments-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.assignments-list {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.assignment-item {
    background: #fff;
    border-radius: 8px;
    padding: 20px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    display: flex;
    justify-content: space-between;
    align-items: center;
    border: 1px solid #eee;
}

.assignment-info h3 {
    margin: 0 0 5px 0;
    font-size: 16px;
}

.assignment-meta {
    margin: 0;
    font-size: 14px;
    color: #666;
    display: flex;
    gap: 15px;
}

.assignment-meta span:not(:last-child)::after {
    content: "•";
    margin-left: 15px;
    color: #999;
}

.assignment-actions {
    display: flex;
    gap: 10px;
    align-items: center;
}

.button {
    padding: 8px 15px;
    border-radius: 4px;
    border: none;
    cursor: pointer;
    font-size: 14px;
    transition: all 0.2s ease;
}

.view-assignment {
    background: #f0f0f0;
    color: #333;
}

.approve-assignment {
    background: #4CAF50;
    color: white;
}

.reject-assignment {
    background: #f44336;
    color: white;
}

.status-badge {
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 500;
}

.status-badge.approved {
    background: #E8F5E9;
    color: #2E7D32;
}

.status-badge.rejected {
    background: #FFEBEE;
    color: #C62828;
}

/* Assignment Files Styling */
.assignment-files {
    margin-top: 20px;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 8px;
}

.file-item {
    margin: 12px 0;
}

.file-link {
    display: flex;
    align-items: center;
    padding: 12px 16px;
    background: white;
    border: 1px solid #e0e0e0;
    border-radius: 6px;
    text-decoration: none;
    color: #333;
    transition: all 0.2s ease;
    font-size: 14px;
}

.file-link:hover {
    background: #f0f0f0;
    border-color: #ccc;
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
}

.file-icon {
    margin-right: 12px;
    font-size: 20px;
}

.file-name {
    flex: 1;
    margin-right: 8px;
    font-weight: 500;
}

.file-type {
    color: #666;
    margin-right: 12px;
}

.download-file {
    color: #2196F3;
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 4px;
    padding: 4px 8px;
    border-radius: 4px;
    background: rgba(33, 150, 243, 0.1);
}

.file-link:hover .download-file {
    background: rgba(33, 150, 243, 0.2);
}

.no-assignments {
    text-align: center;
    padding: 60px 20px;
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    margin: 20px 0;
}

.no-assignments-icon {
    font-size: 48px;
    margin-bottom: 20px;
    color: #666;
}

.no-assignments h3 {
    margin: 0 0 10px;
    color: #333;
    font-size: 24px;
}

.no-assignments p {
    margin: 0;
    color: #666;
    font-size: 16px;
}
</style>
