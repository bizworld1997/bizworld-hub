<?php
$is_school = is_school(bp_get_current_group_id()) ? true : false;

// Initialize classrooms array
$classrooms = array();

// Debug: If this is a school, list all child groups
if ($is_school) {
    $child_groups = groups_get_groups(array(
        'parent_id' => bp_get_current_group_id(),
        'per_page' => -1,
        'show_hidden' => true
    ));
    
    // Create variables for each classroom
    if (!empty($child_groups['groups'])) {
        foreach ($child_groups['groups'] as $classroom) {
            $classroom_id = $classroom->id;
            $classroom_name = $classroom->name;
            
            // Store in array for easy access
            $classrooms[] = array(
                'classroom_id' => $classroom_id,
                'classroom_name' => $classroom_name
            );
        }
    }
    
    // Debug: Log classroom data
    error_log('=== Classroom Debug ===');
    error_log('Is School: ' . ($is_school ? 'true' : 'false'));
    error_log('Child Groups Count: ' . (isset($child_groups['groups']) ? count($child_groups['groups']) : 0));
    error_log('Classrooms Array Count: ' . count($classrooms));
    foreach ($classrooms as $index => $classroom) {
        error_log('Classroom ' . $index . ': ID=' . $classroom['classroom_id'] . ', Name=' . $classroom['classroom_name']);
    }
    error_log('=== End Classroom Debug ===');
}

// School and classroom configuration
$school_seats = !is_null(get_school_seats($school_id)) ? intval(get_school_seats($school_id)) : 0;
$school_type = groups_get_groupmeta($school_id, 'school_type');
$this_year = get_option('school_year');
$students_with_classroom = count(get_students_classroom_for_year($school_id, $this_year));

// Define the path to the helper class
$helper_class_path = WP_PLUGIN_DIR . '/bzw-membership-coupon/includes/classes/helper-class.php';

if (!$is_school) {
    // Classroom mode - existing logic
    $classroom_id = bp_get_current_group_id();
    $classroom_name = bp_get_group_name();
    $classroom_slug = bp_get_group_slug(groups_get_group($classroom_id));
    $school_id = bp_get_parent_group_id(bp_get_current_group_id());
    $school_name = bp_get_group_name(groups_get_group($school_id));
} else {
    // School mode - calculate totals
    $school_id = bp_get_current_group_id();
    $school_name = bp_get_group_name();
    $classroom_id = null;
    $classroom_name = null;
    
    // Calculate totals for school mode
    $total_available_seats = 0;
    $total_global_seats = 0;
    
    if (!empty($classrooms)) {
        foreach ($classrooms as $classroom) {
            $class_id = $classroom['classroom_id'];
            $class_purchased_seats = (int) groups_get_groupmeta($class_id, 'classroom_purchased_seats', true);
            $class_global_seats = CLASSROOM_BASE_SEATS + $class_purchased_seats;
            $class_student_count = count(get_classroom_students($class_id));
            $class_available_seats = $class_global_seats - $class_student_count;
            
            $total_global_seats += $class_global_seats;
            $total_available_seats += $class_available_seats;
        }
    }
    
    // Set school mode totals
    $available_seats = $total_available_seats;
    $global_seats = $total_global_seats;
}
// Only calculate classroom-specific data if not in school mode
if (!$is_school && $classroom_id) {
    // Get the purchased seats for this classroom
    $purchased_seats = (int) groups_get_groupmeta($classroom_id, 'classroom_purchased_seats', true);

    // Calculate the global seats
    $global_seats = CLASSROOM_BASE_SEATS + $purchased_seats;

    // Get the current number of students in the classroom
    $student_count = count(get_classroom_students($classroom_id));

    // Get the available seats
    $available_seats = 0;
    if (is_user_bzw_manager()) {
        // For managers, use the current classroom's student count
        error_log("Manager ID: " . get_current_user_id());
        error_log("Student Count for Current Classroom: " . $student_count);
        $available_seats = $global_seats - $student_count;
        error_log("Calculated Available Seats for Manager: " . $available_seats);
    } else {
        // For regular users, calculate based on current classroom
        $available_seats = $global_seats - $student_count;
        error_log("Calculated Available Seats for Regular User: " . $available_seats);
    }
}

error_log("=== Available Seats Debug ===");
if (!$is_school) {
    error_log("Classroom ID: " . $classroom_id);
    error_log("CLASSROOM_BASE_SEATS: " . CLASSROOM_BASE_SEATS);
    error_log("Purchased Seats: " . $purchased_seats);
    error_log("Global Seats: " . $global_seats);
    error_log("Student Count: " . $student_count);
    error_log("DB Available Seats: " . $available_seats);
} else {
    error_log("School Mode - Total Available Seats: " . $available_seats);
    error_log("School Mode - Total Global Seats: " . $global_seats);
}
error_log("=== End Debug ===");

// Update the group meta with the calculated available seats (only for classroom mode)
if (!$is_school && $classroom_id) {
    groups_update_groupmeta($classroom_id, 'classroom_available_seats', $available_seats);
}

// Check if the file exists and include it
if (file_exists($helper_class_path)) {
    require_once $helper_class_path;
}

if (is_students_page()) : ?>

    <div class="students-management">
        <div class="account-stats-container">   
            <div class="account-stat-box" id="available_seats">
                <h2><?php echo esc_html($available_seats); ?></h2>
                <p><?php _e('Available Seats', 'bzw-theme') ?></p>
                <?php if ($is_school) : ?>
                    <small><?php _e('(Total across all classrooms)', 'bzw-theme') ?></small>
                <?php endif; ?>
            </div>
            <div class="account-stat-box" id="global_seats">
                <h2><?php echo esc_html($global_seats); ?></h2>
                <p><?php _e('Global Seats', 'bzw-theme') ?></p>
                <?php if ($is_school) : ?>
                    <small><?php _e('(Total across all classrooms)', 'bzw-theme') ?></small>
                <?php endif; ?>
            </div>
            <?php if ($is_school) : ?>
                <div class="account-stat-box" id="more_details">
                    <button class="more-details-btn" id="show-classroom-details">
                        <span class="bb-icon-l bb-icon-eye"></span>
                        <?php _e('More Details', 'bzw-theme') ?>
                    </button>
                    <p><?php _e('View classroom breakdown', 'bzw-theme') ?></p>
                </div>
            <?php endif; ?>
        </div>
        
        <?php if ($is_school && !empty($classrooms)) : ?>
            <!-- Classroom Details Section -->
            <div class="classroom-details-section" id="classroom-details" style="display: none;">
                <div class="classroom-details-header">
                    <h3><?php _e('Classroom Seat Details', 'bzw-theme') ?></h3>
                    <button  id="close-classroom-details">&times;</button>
                </div>
                <div class="classroom-details-content">
                    <table class="classroom-details-table">
                        <thead>
                            <tr>
                                <th><?php _e('Classroom Name', 'bzw-theme') ?></th>
                                <th><?php _e('Students', 'bzw-theme') ?></th>
                                <th><?php _e('Available Seats', 'bzw-theme') ?></th>
                                <th><?php _e('Global Seats', 'bzw-theme') ?></th>
                                <th><?php _e('Status', 'bzw-theme') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($classrooms as $classroom) : 
                                $class_id = $classroom['classroom_id'];
                                $class_name = $classroom['classroom_name'];
                                $class_purchased_seats = (int) groups_get_groupmeta($class_id, 'classroom_purchased_seats', true);
                                $class_global_seats = CLASSROOM_BASE_SEATS + $class_purchased_seats;
                                $class_student_count = count(get_classroom_students($class_id));
                                $class_available_seats = $class_global_seats - $class_student_count;
                                $status_class = $class_available_seats > 0 ? 'available' : 'full';
                                $status_text = $class_available_seats > 0 ? __('Available', 'bzw-theme') : __('Full', 'bzw-theme');
                            ?>
                                <tr class="classroom-row <?php echo $status_class; ?>">
                                    <td class="classroom-name">
                                        <a href="<?php echo esc_url(bp_get_group_permalink(groups_get_group($class_id))); ?>" target="_blank">
                                            <?php echo esc_html($class_name); ?>
                                        </a>
                                    </td>
                                    <td class="student-count"><?php echo esc_html($class_student_count); ?></td>
                                    <td class="available-seats <?php echo $status_class; ?>"><?php echo esc_html($class_available_seats); ?></td>
                                    <td class="global-seats"><?php echo esc_html($class_global_seats); ?></td>
                                    <td class="status <?php echo $status_class; ?>">
                                        <span class="status-indicator"></span>
                                        <?php echo esc_html($status_text); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- student management header -->
        <div class="students-management-header">
            <!-- print students credentials -->
            <div class="print_students_credentials">
                <button 
                    data-balloon-pos="up"
                    data-balloon="<?php esc_attr_e('Print Students Credentials to a PDF file', 'bzw-theme'); ?>"
                    data-security="<?php esc_attr_e($bzw_ajax_nonce); ?>"
                    id="print_pdf" class="print_students_pdf">
                    <div class="print_students_inner">
                        <?php _e('PDF')?>
                        <span class="bb-icon-l bb-icon-file-pdf"></span>
                    </div>
                    <span class="bb-icon-l bb-icon-download"></span>
                </button>
                <button 
                    data-balloon-pos="up"
                    data-balloon="<?php esc_attr_e('Print Students Credentials to an Excel file', 'bzw-theme'); ?>"
                    data-security="<?php esc_attr_e($bzw_ajax_nonce); ?>"
                    id="print_excel" class="print_students_inner">       
                    <div class="print_students_excel_inner">
                        <?php _e('Excel'); ?>
                        <span class="bb-icon-l bb-icon-file-excel"></span>
                    </div>
                    <span class="bb-icon-l bb-icon-download"></span>
                </button>
            </div>
            <!-- manage -->
            <?php if (is_bzw_manager()) : ?>
                <div class="manage-students">
                    <?php if (!$is_school && $available_seats <= 0) : ?>
                        <!-- Show purchase button when no seats in direct classroom access -->
                        <div class="no-seats-purchase-container">
                            <div class="no-seats-message">
                                <span class="bb-icon-l bb-icon-warning"></span>
                                <strong><?php _e('No seats available', 'bzw-theme'); ?></strong>
                                <small><?php printf(__('(%d/%d seats used)', 'bzw-theme'), $student_count, $global_seats); ?></small>
                            </div>
                            <div class="purchase-btn-container">
                                <?php echo do_shortcode('[add_to_cart_form sku="seat" classroom_id="' . esc_attr($classroom_id) . '" text="Purchase More Seats" hide_quantity=false align="center" target="_blank"]'); ?>
                            </div>
                        </div>
                    <?php else : ?>
                        <!-- Show create buttons (always visible in school context, visible for classrooms with seats) -->
                        <button class="create-student">
                            <span class="bb-icon-l bb-icon-user-plus"></span>
                            <?php _e('Create student', 'bzw-theme'); ?>
                        </button>
                        <button class="bulk-create-student">
                            <span class="bb-icon-l bb-icon-upload"></span>
                            <?php _e('Upload File', 'bzw-theme'); ?>
                        </button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        <!-- end student management header -->
        <?php if (is_bzw_manager()) : /* start create student form - works for both school and classroom */ ?>
            
            <div id="create-student" class="students-management-content" style="display: none;">
                <div class="purchase-more-seats-notice" style="display:none; margin-top:30px">
                    <?php echo do_shortcode('[add_to_cart_form sku="seat" classroom_id="' . esc_attr($classroom_id) . '" text="Purchase More Seats" hide_quantity=false align="center" target="_blank"]'); ?>
                </div>   
                <form id="multistepsform-student">
                    <!-- fieldsets -->
                    <?php 
                    global $bp;
                    $classrooms_tab = $bp->root_domain . '/' . bp_get_groups_root_slug() . '/' . $bp->groups->current_group->slug . '/';
                    $student_create_nonce = wp_create_nonce('student_create_nonce');

                    ob_start();
                    include BZW_THEME_PATH . 'template-parts/preloader.php';
                    $preloader = ob_get_clean();

                    // student Details
                    ?>
                    <fieldset id="student_details">
                        <div class="fieldset-body">
                            <div class="bzw-preloader" style="display: none;">
                                <?php echo $preloader; ?>
                            </div>
                            <div class="notice" style="display: none;"></div>
                            <div class="fieldset-body-component fieldset-header-component">
                                <div class="empty"><?php _e(' ', 'bzw-theme'); ?></div>
                                <h2 class="bb-bp-group-title" 
                                    id="student_groups_details" 
                                    data-classroom_id="<?php echo esc_attr($classroom_id) ?>" 
                                    data-classroom_name="<?php echo esc_attr($classroom_name) ?>" 
                                    data-school_id="<?php echo esc_attr($school_id) ?>"
                                    data-school_name="<?php echo esc_attr($school_name) ?>">
                                    <?php echo wp_kses_post(bp_get_group_name()); ?>
                                </h2>
                                <div class="close-btn">&times;</div>
                            </div>
                            <div class="fieldset-body-component">
                                <label for="student_firstname"><?php _e('First Name :', 'bzw-theme'); ?></label>
                                <input type="text" id="student_firstname" minlength="3" name="student_firstname" placeholder="<?php esc_attr_e('Enter the student First Name', 'bzw-theme'); ?>" size="30" required>
                            </div>
                            <div class="fieldset-body-component">
                                <label for="student_lastname"><?php _e('Last Name :', 'bzw-theme'); ?></label>
                                <input type="text" id="student_lastname" minlength="3" name="student_lastname" placeholder="<?php esc_attr_e('Enter the student Last Name', 'bzw-theme'); ?>" size="30" required>
                            </div>
                            <?php if ($is_school && !empty($classrooms)) : ?>
                                <div class="fieldset-body-component classroom-select-container">
                                    <label for="classroom_select"><?php _e('Select Classroom :', 'bzw-theme'); ?></label>
                                    <select id="classroom_select" name="classroom_select" required>
                                        <option value=""><?php _e('Choose a classroom', 'bzw-theme'); ?></option>
                                        <?php foreach ($classrooms as $classroom) : ?>
                                            <option value="<?php echo esc_attr($classroom['classroom_id']); ?>" 
                                                    data-classroom-name="<?php echo esc_attr($classroom['classroom_name']); ?>">
                                                <?php echo esc_html($classroom['classroom_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <!-- Purchase button container for when no seats available -->
                                </div>
                                <div class="fieldset-body-component">
                                    <!-- Purchase button container for when no seats available -->
                                    <div class="classroom-purchase-notice" style="display: none;">
                                        <div class="no-seats-message">
                                            <span class="bb-icon-l bb-icon-warning"></span>
                                            <span><?php _e('No seats available in this classroom', 'bzw-theme'); ?></span>
                                        </div>
                                        <div class="classroom-purchase-btn">
                                            <!-- Purchase button will be loaded here via JavaScript -->
                                        </div>
                                    </div>
                                </div>
                            <?php elseif ($is_school && empty($classrooms)) : ?>
                                <div class="fieldset-body-component">
                                    <div class="notice error" style="display: block;">
                                        <p><?php _e('No classrooms found for this school. Please create classrooms first.', 'bzw-theme'); ?></p>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <!-- <div class="purchase-more-seats-notice" style="display:none">          
                                <p><?php _e('Each newly created student account uses one seat from the classroom\'s available capacity. You have now reached the maximum number of seats for this classroom.', 'bzw-theme'); ?></p>                      
                                <p><?php _e('To add more students, please purchase additional seats by clicking the above Purchase More Seats button', 'bzw-theme'); ?></p>                      
                            </div> -->
                            <div class="fieldset-body-component">
                                <div class="text-password">
                                    <label for="student_password"><?php _e('Student password :', 'bzw-theme'); ?></label>
                                    <div class="holder">
                                        <input type="text" id="student_password" minlength="3" name="student_password" value="" placeholder="<?php esc_attr_e('Auto-generated from name', 'bzw-theme'); ?>" size="30" required readonly>
                                    </div>
                                    <div id="password_strength"></div>
                                </div>
                            </div>
                        </div>
                        <div class="fieldset-footer">
                            <button class="button" data-security="<?php esc_attr_e($student_create_nonce) ?>" id="submit-create-student" type="button"><?php esc_html_e('Create student', 'bzw-theme') ?></button>
                            <button class="button" style="display: none;" id="create-new-student" type="button"><?php esc_html_e('Create New student', 'bzw-theme') ?></button>
                        </div>
                    </fieldset>
                </form>
            </div>
            <?php /* end create student form */ ?>
            <?php /* start bulk create student form */ ?>
            <div id="bulk-create-student" class="students-management-content" style="display: none;">
                <div class="purchase-more-seats-notice" style="display:none; margin-top:30px">
                    <?php echo do_shortcode('[add_to_cart_form sku="seat" classroom_id="' . esc_attr($classroom_id) . '" text="Purchase More Seats" hide_quantity=false align="center" target="_blank"]'); ?>
                </div>   
                <form id="bulkmultistepsform">

                    <?php 
                    global $bp;
                    $classrooms_tab = $bp->root_domain . '/' . bp_get_groups_root_slug() . '/' . $bp->groups->current_group->slug . '/';
                    $bulk_student_create_nonce = wp_create_nonce('bulk_student_create_nonce');          

                    ob_start();
                    include BZW_THEME_PATH . 'template-parts/preloader.php';
                    $preloader = ob_get_clean();
                    ?>

                    <!-- Step 1: Instructions and Notes -->
                    <fieldset id="bulk_student_instructions" class="bulk-step-1">
                        <div class="fieldset-body">
                            <div class="fieldset-body-component fieldset-header-component">
                                <div class="empty"><?php _e(' ', 'bzw-theme'); ?></div>
                                <h2 class="bb-bp-group-title">
                                    <?php _e('Upload File', 'bzw-theme') ?>
                                </h2>
                                <div class="close-btn">&times;</div>
                            </div>
                            <div class="fieldset-body-component bulk-notes-section">
                                <div class="bulk-notes-container">
                                    <h3 class="bulk-notes-title"><?php _e('Important Instructions:', 'bzw-theme') ?></h3>
                                    <div class="bulk-notes-content">
                                        <ol class="bulk-notes-list">
                                            <li class="bulk-note-item"><?php _e('Download the Excel template file and fill in the student information: First Name and Last Name.', 'bzw-theme') ?></li>
                                            <li class="bulk-note-item"><?php _e('Supported file formats: .xlsx, .xls, and .csv files can be uploaded.', 'bzw-theme') ?></li>
                                            <li class="bulk-note-item"><?php _e('Passwords will be automatically generated using the pattern: first letter of first name + full last name (e.g., "John Smith" → "jsmith").', 'bzw-theme') ?></li>
                                            <li class="bulk-note-item"><?php _e('Ensure that the file contains only students for a single classroom.', 'bzw-theme') ?></li>
                                            <li class="bulk-note-item"><?php _e('Select the classroom where you want to import the students from the dropdown menu.', 'bzw-theme') ?></li>
                                            <li class="bulk-note-item"><?php _e('Avoid using special characters (e.g., *, @, /) in any cell.', 'bzw-theme') ?></li>
                                        </ol>
                                    </div>
                                </div>
                                <div class="template-download-section">
                                    <div class="template-download-info">
                                        <p><strong><?php _e('Download Template File:', 'bzw-theme'); ?></strong></p>
                                        <p><?php _e('Get our Excel template file to ensure proper formatting:', 'bzw-theme'); ?></p>
                                        <a class="button download_template" href="<?php echo esc_url(MST_URL_PATH . 'templates/students_template.csv'); ?>" download="students_template.csv">
                                            <span class="bb-icon-l bb-icon-download"></span>
                                            <?php _e('Download Excel Template', 'bzw-theme') ?>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="fieldset-footer">
                            <button class="button next-step" type="button" id="bulk-proceed-btn">
                                <?php _e('Continue to Upload', 'bzw-theme') ?> →
                            </button>
                        </div>
                    </fieldset>

                    <!-- Step 2: Input Fields -->
                    <fieldset id="bulk_student_details" class="bulk-step-2" style="display: none;">
                        <div class="fieldset-body">
                            <div class="fieldset-body-component fieldset-header-component">
                                <div class="empty"><?php _e(' ', 'bzw-theme'); ?></div>
                                <h2 class="bb-bp-group-title"
                                    id="student_groups_details" 
                                    data-classroom_id="<?php echo esc_attr($classroom_id) ?>" 
                                    data-classroom_name="<?php echo esc_attr($classroom_name) ?>" 
                                    data-classroom_slug="<?php echo esc_attr($classroom_slug) ?>" 
                                    data-school_id="<?php echo esc_attr($school_id) ?>"
                                    data-school_name="<?php echo esc_attr($school_name) ?>">
                                    <?php _e('Upload File', 'bzw-theme') ?>
                                </h2>
                                <div class="close-btn">&times;</div>
                            </div>
                            <div class="notice" style="display: none;"></div>
                            
                            <!-- Purchase button container for seat warning errors -->
                            <div class="fieldset-body-component fieldset-purchase-more-seats-notice" style="display: none;">
                                <div class="bulk-purchase-notice">
                                    <div class="bulk-purchase-button-container">
                                        <?php 
                                        // For classroom mode, show the shortcode directly
                                        if (!$is_school && $classroom_id) {
                                            echo do_shortcode('[add_to_cart_form sku="seat" classroom_id="' . esc_attr($classroom_id) . '" text="Purchase More Seats" hide_quantity=false align="center" target="_blank"]');
                                        } else {
                                            // For school mode, we'll populate this dynamically with JS
                                            echo '<div class="dynamic-purchase-form-error"></div>';
                                        }
                                        ?>
                                    </div>
                                </div>
                            </div>
                            
                            <?php if ($is_school && !empty($classrooms)) : ?>
                                <div class="fieldset-body-component classroom-select-container">
                                    <label for="bulk_classroom_select"><?php _e('Select Classroom :', 'bzw-theme'); ?></label>
                                    <select id="bulk_classroom_select" name="bulk_classroom_select" required>
                                        <option value=""><?php _e('Choose a classroom', 'bzw-theme'); ?></option>
                                        <?php foreach ($classrooms as $classroom) : ?>
                                            <option value="<?php echo esc_attr($classroom['classroom_id']); ?>" 
                                                    data-classroom-name="<?php echo esc_attr($classroom['classroom_name']); ?>"
                                                    data-classroom-slug="<?php echo esc_attr(bp_get_group_slug(groups_get_group($classroom['classroom_id']))); ?>">
                                                <?php echo esc_html($classroom['classroom_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="fieldset-body-component">
                                    <div class="selected_classroom_text" style="display: none;">
                                        <p><?php _e('Ensure that the Excel file contains only students for the selected classroom.', 'bzw-theme'); ?></p>
                                    </div>
                                </div>
                            <?php elseif ($is_school && empty($classrooms)) : ?>
                                <div class="fieldset-body-component">
                                    <div class="notice error" style="display: block;">
                                        <p><?php _e('No classrooms found for this school. Please create classrooms first.', 'bzw-theme'); ?></p>
                                    </div>
                                </div>
                            <?php else : ?>
                                <div class="fieldset-body-component">
                                    <div class="selected_classroom_text">
                                        <p><?php _e(sprintf('Ensure that the Excel file contains only students for the Classroom « <strong>%s</strong> ».', $classroom_name), 'bzw-theme'); ?></p>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Purchase More Seats button inside bulk form -->
                            <div class="fieldset-body-component bulk-purchase-seats-section" id="bulk-purchase-seats-container" style="display:none;">
                                <div class="bulk-purchase-notice">
                                    <p class="bulk-purchase-message"><?php _e('You have reached the maximum number of students for this classroom. Purchase additional seats to add more students.', 'bzw-theme'); ?></p>
                                    <div class="bulk-purchase-button-container" id="bulk-purchase-form-container">
                                        <?php 
                                        // For classroom mode, show the shortcode directly
                                        if (!$is_school && $classroom_id) {
                                            echo do_shortcode('[add_to_cart_form sku="seat" classroom_id="' . esc_attr($classroom_id) . '" text="Purchase More Seats" hide_quantity=false align="center" target="_blank"]');
                                        } else {
                                            // For school mode, we'll populate this dynamically with JS
                                            echo '<div  class="classroom-purchase-btn" id="dynamic-purchase-form"></div>';
                                        }
                                        ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="fieldset-body-component file-upload-section">
                                <label for="excel_file" class="file-upload-label"><?php _e('Choose Excel File :', 'bzw-theme'); ?></label>
                                <div class="file_upload_Container">
                                    <div class="custom-file-upload">
                                        <input type="file" id="excel_file" name="excel_file" accept=".xls, .xlsx, .csv, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/vnd.ms-excel" required />
                                        <label for="excel_file" class="file-upload-btn">
                                            <span class="file-upload-icon">📁</span>
                                            <span class="file-upload-text"><?php _e('Choose File', 'bzw-theme'); ?></span>
                                            <span class="file-upload-hint"><?php _e('(.xlsx, .xls, .csv)', 'bzw-theme'); ?></span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="fieldset-footer">
                            <button class="button previous-step" type="button" id="bulk-back-btn">
                                ← <?php _e('Back to Instructions', 'bzw-theme') ?>
                            </button>
                            <button class="button" data-security="<?php esc_attr_e($bulk_student_create_nonce) ?>" id="submit-students-file" type="button">
                                <?php esc_html_e('Upload File', 'bzw-theme') ?>
                            </button>
                        </div>
                    </fieldset>
                </form>
            </div>
            <?php /* end bulk create student form */ ?>
        <?php endif; ?>
    </div>

    <?php if ($is_school && !empty($classrooms)) : ?>
        <!-- Simple JavaScript for More Details functionality -->
        <script>
        jQuery(document).ready(function($) {
            // Show classroom details
            $('#show-classroom-details').on('click', function(e) {
                e.preventDefault();
                $('#classroom-details').slideDown();
            });
            
            // Hide classroom details
            $('#close-classroom-details').on('click', function(e) {
                e.preventDefault();
                $('#classroom-details').slideUp();
            });
        });
        </script>
        
        <!-- Basic CSS for classroom details -->
        <style>
        .classroom-details-section {
            margin: 20px 0;
            border: 1px solid #ddd;
            border-radius: 8px;
            background: #fff;
        }
        
        .classroom-details-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            background: #f8f9fa;
            border-bottom: 1px solid #ddd;
            border-radius: 8px 8px 0 0;
        }
        
        .classroom-details-header h3 {
            margin: 0;
            color: #333;
        }
        
        #close-classroom-details {
            background: none !important;
            border: none !important;
            font-size: 2rem;
            font-weight: bold;
            margin: 0;
            padding: 0;
            color: #ff9911;
            cursor: pointer;
            padding-top: 0.5rem;
            transform: translate(10px, -20px);
            outline: none !important;
            box-shadow: none !important;
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
        }
        
        #close-classroom-details:hover {
            color: #0e0f53;
            border: none !important;
            outline: none !important;
            box-shadow: none !important;
            background: none !important;
        }
        
        #close-classroom-details:focus {
            outline: none !important;
            box-shadow: none !important;
            border: none !important;
            background: none !important;
        }
        
        #close-classroom-details:active {
            outline: none !important;
            box-shadow: none !important;
            border: none !important;
            background: none !important;
        }
        
        #close-classroom-details:focus:not(:focus-visible) {
            outline: none !important;
            box-shadow: none !important;
            border: none !important;
        }
        
        .classroom-details-content {
            padding: 20px;
        }
        
        .classroom-details-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .classroom-details-table th,
        .classroom-details-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        .classroom-details-table th {
            background: #f8f9fa;
            font-weight: bold;
            color: #333;
        }
        
        .classroom-row.available {
            background: #f8fff8;
        }
        
        .classroom-row.full {
            background: #fff8f8;
        }
        
        .available-seats.available {
            color: #28a745;
            font-weight: bold;
        }
        
        .available-seats.full {
            color: #dc3545;
            font-weight: bold;
        }
        
        .status.available .status-indicator {
            display: inline-block;
            width: 8px;
            height: 8px;
            background: #28a745;
            border-radius: 50%;
            margin-right: 8px;
        }
        
        .status.full .status-indicator {
            display: inline-block;
            width: 8px;
            height: 8px;
            background: #dc3545;
            border-radius: 50%;
            margin-right: 8px;
        }
        
        .classroom-name a {
            color: #007cba;
            text-decoration: none;
        }
        
        .classroom-name a:hover {
            text-decoration: underline;
        }
        
        .more-details-btn {
            background: #007cba;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 4px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            margin: 0 auto;
        }
        
        #more_details {
            display: flex;
            justify-content: center;
            text-align: center;
            gap: 50px;
        }
        .more-details-btn:hover {
            background: #005a87;
        }
        </style>
    <?php endif; ?>
<?php endif; ?>
