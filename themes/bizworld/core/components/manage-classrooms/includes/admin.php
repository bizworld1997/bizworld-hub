<?php 

add_action('bp_groups_admin_meta_boxes', 'bzw_group_admin_metabox' );
add_action('bp_group_admin_edit_after', 'bzw_group_save_metabox_fields' );
add_action('bp_after_group_settings_creation_step', 'bzw_group_render_settings_in_create_form' );
add_action('bp_after_group_settings_admin', 'bzw_group_render_settings_in_edit_form' );
add_action('groups_group_settings_edited', 'bzw_group_save_settings_in_edit_form' );
add_action('groups_create_group_step_save_group-settings', 'bzw_group_save_settings_from_create_form' );

 /**
 *  Change Group Default Tab to resources for program and to subgroups if School
 *
 * @since V2
 */

 function bzw_group_admin_metabox() {	
	add_meta_box( 
		'bp_school_info', // Meta box ID 
		__('School Infos', 'bzw-theme'), // Meta box title
		'bzw_group_render_admin_metabox', // Meta box callback function
		get_current_screen()->id, // Screen on which the metabox is displayed. In our case, the value is topgrade_page_bp-groups
		'side', // Where the meta box is displayed
		'core', // Meta box priority
	);
	add_meta_box( 
		'bp_school_type', // Meta box ID 
		__('Collection Type', 'bzw-theme'), // Meta box title
		'bzw_school_type_render_admin_metabox', // Meta box callback function
		get_current_screen()->id, // Screen on which the metabox is displayed. In our case, the value is topgrade_page_bp-groups
		'side', // Where the meta box is displayed
		'core', // Meta box priority
	);
}

/**
 *  bzw_group Meta box callback function
 *
 * @since V2
 */

 function bzw_school_type_render_admin_metabox() {
    $group_id = intval($_GET['gid']);
    $group_type = bp_groups_get_group_type($group_id);
    // Retrieve existing school type
    $school_type = groups_get_groupmeta($group_id, 'school_type');

    // Define the school type options
    $school_type_options = array(
        'regular_school' => __('Regular School', 'bzw-theme'),
        'program'        => __('Program', 'bzw-theme'),
        'cohort'         => __('Cohort', 'bzw-theme')
    );

    ?>
    <div class="bp-groups-settings-section" id="bp-groups-settings-section-content-protection">
        <fieldset>
        <?php if ($group_type == 'bzw-school') { //school ?>
            <?php foreach ($school_type_options as $key => $label) : ?>
                <label>
                    <input type="radio" name="school_type" value="<?php echo esc_attr($key); ?>" <?php checked($school_type, $key); ?>>
                    <?php echo esc_html($label); ?>
                </label><br>
            <?php endforeach; ?>
        <?php } ?>
        </fieldset>
    </div>
    <?php
}

/**
 *  bzw_group Meta box callback function
 *
 * @since V2
 */

 function bzw_group_render_admin_metabox() {
    $group_id = intval($_GET['gid']);
    //classroom
    $school_name = groups_get_groupmeta($group_id, 'school_name');
    $school_year = groups_get_groupmeta($group_id, 'school_year');
    $classroom_code = groups_get_groupmeta($group_id, 'classroom_code');
    $classroom_year = groups_get_groupmeta($group_id, 'classroom_year');
    $classroom_grade = groups_get_groupmeta($group_id, 'classroom_grade');

    //school
    $school_demo = groups_get_groupmeta($group_id, 'school_demo');
    $school_type = groups_get_groupmeta($group_id, 'school_type');
    $school_trigram = groups_get_groupmeta($group_id, 'school_trigram');
    $school_code = groups_get_groupmeta($group_id, 'school_code');
    $school_seats = groups_get_groupmeta($group_id, 'school_seats');
    $classroom_seats = groups_get_groupmeta($group_id, 'classroom_available_seats');
    $school_creation_year = groups_get_groupmeta($group_id, 'school_creation_year');
    $group_type = bp_groups_get_group_type($group_id);
    $programs = get_bizworld_programs();
    $school_programs = groups_get_groupmeta($group_id, 'school_programs');

    ?>
    <div class="bp-groups-settings-section" id="bp-groups-settings-section-content-protection">
        <fieldset>
        <?php if ($group_type !== 'bzw-school') { //classroom ?>
            <legend><?php _e('School Name', 'bzw-theme'); ?></legend>
            <label>
                <input type="text" name="school_name" value="<?php echo esc_attr($school_name); ?>">
            </label>
            <legend><?php _e('School Year', 'bzw-theme'); ?></legend>
            <label>
                <input type="text" name="school_year" value="<?php echo esc_attr($school_year); ?>">
            </label>
            <legend><?php _e('Classroom Seats', 'bzw-theme'); ?></legend>
            <label>
                <input type="number" name="classroom_seats" value="<?php echo esc_attr($classroom_seats); ?>">
            </label>
            <legend><?php _e('Classroom grade', 'bzw-theme'); ?></legend>
            <label>
                <input type="number" min="1" max="9" name="classroom_grade" value="<?php echo esc_attr($classroom_grade); ?>">
            </label>
            <legend><?php _e('Classroom Year', 'bzw-theme'); ?></legend>
            <label>
                <input type="number" min="1" max="5" name="classroom_year" value="<?php echo esc_attr($classroom_year); ?>">
            </label>
            <legend><?php _e('Classroom Code', 'bzw-theme'); ?></legend>
            <label>
                <input type="text" name="classroom_code" value="<?php echo esc_attr($classroom_code); ?>">
            </label>
        <?php } else { //school ?>

            <legend><?php _e('School Programs', 'bzw-theme'); ?></legend>
            <div class="school-programs-checkboxes">
                <?php if ( ! empty( $programs ) ) : ?>
                    <?php foreach ( $programs as $program_key => $program_name ) : ?>
                        <label>
                            <input type="checkbox" 
                                   name="school_programs[]" 
                                   value="<?php echo esc_attr( $program_key ); ?>">
                            <?php echo esc_html( $program_name ); ?>
                        </label>
                    <?php endforeach; ?>
                <?php else : ?>
                    <p><?php _e('No programs available', 'bzw-theme'); ?></p>
                <?php endif; ?>
            </div>

            <legend><?php _e('School Code', 'bzw-theme'); ?></legend>
            <label>
                <input type="text" name="school_code" value="<?php echo esc_attr($school_code); ?>">
            </label>
            <legend><?php _e('School Creation Year', 'bzw-theme'); ?></legend>
            <label>
                <input type="text" name="school_creation_year" value="<?php echo esc_attr($school_creation_year); ?>">
            </label>
            <legend><?php _e('School Seats', 'bzw-theme'); ?></legend>
            <label>
                <input type="number" name="school_seats" value="<?php echo esc_attr($school_seats); ?>">
            </label>
            <legend><?php _e('School Trigram', 'bzw-theme'); ?></legend>
            <label>
                <input type="text" name="school_trigram" value="<?php echo esc_attr($school_trigram); ?>">
            </label>
            <legend><?php _e('Demo ?', 'bzw-theme'); ?></legend>
            <label>
                <input type="checkbox" name="school_demo" <?php echo checked($school_demo, 'on', false); ?>>
            </label>
        <?php }; ?>
        </fieldset>
    </div>
    <?php
}



/**
 *  bzw_group save metabox fields
 *
 * @since V2
 * @param int $group_id
 */

function bzw_group_save_metabox_fields($group_id) {
    //classroom
    $school_name = isset($_POST['school_name']) ? sanitize_text_field($_POST['school_name']) : '';
    $school_year = isset($_POST['school_year']) ? sanitize_text_field($_POST['school_year']) : '';
    $classroom_code = isset($_POST['classroom_code']) ? sanitize_text_field($_POST['classroom_code']) : '';
    $classroom_year = isset($_POST['classroom_year']) ? intval($_POST['classroom_year']) : '';
    $classroom_grade = isset($_POST['classroom_grade']) ? intval($_POST['classroom_grade']) : '';
    $classroom_seats = isset($_POST['classroom_seats']) ? intval($_POST['classroom_seats']) : '';
    //school
    $school_type = isset($_POST['school_type']) ? sanitize_text_field($_POST['school_type']) : '';
    if (empty($school_type)) {
        $school_type = 'regular_school';
    }
    $school_trigram = isset($_POST['school_trigram']) ? sanitize_text_field($_POST['school_trigram']) : '';
    $school_code = isset($_POST['school_code']) ? sanitize_text_field($_POST['school_code']) : '';
    $school_seats = isset($_POST['school_seats']) ? intval($_POST['school_seats']) : '';
    $school_creation_year = isset($_POST['school_creation_year']) ? sanitize_text_field($_POST['school_creation_year']) : '';
    $school_programs = isset($_POST['school_programs']) ? array_map('sanitize_text_field', $_POST['school_programs']) : array();

    groups_update_groupmeta($group_id, 'school_name', $school_name);
    groups_update_groupmeta($group_id, 'school_year', $school_year);
    groups_update_groupmeta($group_id, 'classroom_code', $classroom_code);
    groups_update_groupmeta($group_id, 'classroom_grade', $classroom_grade);
    groups_update_groupmeta($group_id, 'classroom_year', $classroom_year);
    groups_update_groupmeta($group_id, 'school_type', $school_type);
    groups_update_groupmeta($group_id, 'collection_type', $school_type);
    groups_update_groupmeta($group_id, 'school_trigram', $school_trigram);
    groups_update_groupmeta($group_id, 'school_code', $school_code);
    groups_update_groupmeta($group_id, 'school_seats', $school_seats);
    groups_update_groupmeta($group_id, 'classroom_seats', $classroom_seats);
    groups_update_groupmeta($group_id, 'school_creation_year', $school_creation_year);

    // If programs were selected, update the groupmeta
    if (!empty($school_programs)) {
        groups_update_groupmeta($group_id, 'school_programs', $school_programs);
    } else {
        // If no programs selected, delete the groupmeta
        groups_delete_groupmeta($group_id, 'school_programs');
    }
    
    // Check if classroom_code is empty and set it
    if (empty($classroom_code) && !is_school($group_id)) {
        // Get parent group ID
        $parent_group_id = groups_get_group($group_id)->parent_id;

        // Get school_trigram from parent group
        $school_trigram = groups_get_groupmeta($parent_group_id, 'school_trigram');

        // Generate classroom_code
        $classroom_name = sanitize_title_with_dashes(groups_get_group($group_id)->name);
        $base_code = $school_trigram . $group_id . $classroom_name;
        $classroom_code = substr(md5($base_code), 0, 10);

        // Update group meta with the generated classroom_code
        groups_update_groupmeta($group_id, 'classroom_code', $classroom_code);
    }

    // Check if classroom_code is empty and set it
    if (empty($school_code) && is_school($group_id)) {

        // Get school_trigram from parent group
        $school_trigram = groups_get_groupmeta($group_id, 'school_trigram');

        // Generate classroom_code
        $school_name = sanitize_title_with_dashes(groups_get_group($group_id)->name);
        $base_code = $school_trigram . $group_id . $school_name;
        $school_code = substr(md5($base_code), 0, 10);

        // Update group meta with the generated school_code
        groups_update_groupmeta($group_id, 'school_code', $school_code);
    }

    if (isset($_POST['school_demo'])) {
        groups_update_groupmeta($group_id, 'school_demo', 'on');
    } else {
        groups_delete_groupmeta($group_id, 'school_demo');
    }
}



/**
 *  render settings in create form
 *
 * @since V2
 */

 function bzw_group_render_settings_in_create_form() {
    $programs = get_bizworld_programs();
    $group_id = bp_get_current_group_id();
    // Retrieve saved programs and ensure it's an array
    $saved_programs = $group_id ? groups_get_groupmeta($group_id, 'school_programs') : array();

    // Ensure $saved_programs is an array
    if (!is_array($saved_programs)) {
        $saved_programs = array();
    }

    // Extract just the keys from saved programs
    $selected_program_keys = array_map(function($program) {
        // Check if $program is an array with a 'key' element
        return is_array($program) && isset($program['key']) ? $program['key'] : $program;
    }, $saved_programs);
    ?>
    <div class="bp-groups-settings-section" id="bp-groups-settings-section-content-protection">
        <fieldset>
            <legend><?php _e('School Name', 'bzw-theme'); ?></legend>
            <label>
                <input type="text" name="school_name" value="">
            </label>
            <legend><?php _e('School Year', 'bzw-theme'); ?></legend>
            <label>
                <input type="text" name="school_year" value="">
            </label>
            <legend><?php _e('Classroom Code', 'bzw-theme'); ?></legend>
            <label>
                <input type="text" name="classroom_code" value="">
            </label>
            <legend><?php _e('Classroom Seats', 'bzw-theme'); ?></legend>
            <label>
                <input type="text" name="classroom_seats" value="">
            </label>
            <legend><?php _e('Classroom grade', 'bzw-theme'); ?></legend>
            <label>
                <input type="number" min="1" max="9" name="classroom_grade" value="">
            </label>
            <legend><?php _e('Classroom Year', 'bzw-theme'); ?></legend>
            <label>
                <input type="number" min="1" max="5" name="classroom_year" value="">
            </label>

            <legend><?php _e('School Programs', 'bzw-theme'); ?></legend>
            <div class="school-programs-checkboxes">
                <?php if ( ! empty( $programs ) ) : ?>
                    <?php foreach ( $programs as $program_key => $program_name ) : ?>
                        <label>
                            <input type="checkbox" 
                                   name="school_programs[]" 
                                   value="<?php echo esc_attr( $program_key ); ?>"
                                   <?php checked( in_array( $program_key, $selected_program_keys ), true ); ?>>
                            <?php echo esc_html( $program_name ); ?>
                        </label>
                    <?php endforeach; ?>
                <?php else : ?>
                    <p><?php _e('No programs available', 'bzw-theme'); ?></p>
                <?php endif; ?>
            </div>

            <legend><?php _e('School Code', 'bzw-theme'); ?></legend>
            <label>
                <input type="text" name="school_code" value="">
            </label>
            <legend><?php _e('School Creation', 'bzw-theme'); ?></legend>
            <label>
                <input type="text" name="school_creation_year" value="">
            </label>          
            <legend><?php _e('School Seats', 'bzw-theme'); ?></legend>
            <label>
                <input type="number" min="0" name="school_seats" value="">
            </label>
            <legend><?php _e('School Trigram', 'bzw-theme'); ?></legend>
            <label>
                <input type="text" name="school_trigram" value="">
            </label>
            <legend><?php _e('Demo?', 'bzw-theme'); ?></legend>
            <label>
                <input type="checkbox" name="school_demo">
            </label>
        </fieldset>
    </div>
    <?php
}


/**
 *  render settings in edit form
 *
 * @since V2
 */

function bzw_group_render_settings_in_edit_form() {
	$group_id = bp_get_current_group_id();
	//classroom
	$school_name = groups_get_groupmeta( $group_id, 'school_name' ) ;
	$school_year = groups_get_groupmeta( $group_id, 'school_year' ) ;
	$classroom_code = groups_get_groupmeta( $group_id, 'classroom_code' ) ;
	$classroom_year = groups_get_groupmeta( $group_id, 'classroom_year' ) ;
	$classroom_grade = groups_get_groupmeta( $group_id, 'classroom_grade' ) ;
    $classroom_seats = groups_get_groupmeta( $group_id, 'classroom_seats');
	//school
	$school_demo = groups_get_groupmeta( $group_id, 'school_demo' ) ;
	$school_type = groups_get_groupmeta($group_id, 'school_type');
    $school_trigram = groups_get_groupmeta($group_id, 'school_trigram');
    $school_code = groups_get_groupmeta( $group_id, 'school_code' ) ;
    $school_seats = groups_get_groupmeta($group_id, 'school_seats');
    $school_creation_year = groups_get_groupmeta( $group_id, 'school_creation_year' ) ;
	$group_type = bp_groups_get_group_type($group_id);
    // Handle school programs
    $all_programs = get_bizworld_programs();
    $selected_programs = isset($_POST['school_programs']) ? $_POST['school_programs'] : array();
    // Retrieve saved programs and ensure it's an array
    $saved_programs = $group_id ? groups_get_groupmeta($group_id, 'school_programs') : array();

    // Ensure $saved_programs is an array
    if (!is_array($saved_programs)) {
        $saved_programs = array();
    }

    // Extract just the keys from saved programs
    $selected_program_keys = array_map(function($program) {
        // Check if $program is an array with a 'key' element
        return is_array($program) && isset($program['key']) ? $program['key'] : $program;
    }, $saved_programs);

	?>

	<div class="bp-groups-settings-section" id="bp-groups-settings-section-content-protection">
		<fieldset>
		<?php if($group_type !== 'bzw-school') { //classroom ?>
			<legend><?php _e('School Name', 'bzw-theme'); ?></legend>
			<label>
				<input type="text" name="school_name" value="<?php echo esc_attr($school_name); ?>">
			</label>

			<legend><?php _e('School Year', 'bzw-theme'); ?></legend>
			<label>
				<input type="text" name="school_year" value="<?php echo esc_attr($school_year); ?>">
			</label>
            
			<legend><?php _e('Classroom Code', 'bzw-theme'); ?></legend>
            <label>
				<input type="text" name="classroom_code" value="<?php echo esc_attr($classroom_code); ?>">
			</label>
            
            <legend><?php _e('Classroom Seats', 'bzw-theme'); ?></legend>
            <label>
                <input type="number" min="0" name="classroom_seats" value="<?php echo esc_attr($classroom_seats); ?>">
            </label>
		
			<legend><?php _e('Classroom grade', 'bzw-theme'); ?></legend>
			<label>
				<input type="number" min="1" max="9" name="classroom_grade" value="<?php echo esc_attr($classroom_grade); ?>">
			</label>

			<legend><?php _e('Classroom Year', 'bzw-theme'); ?></legend>
			<label>
				<input type="number" min="1" max="5" name="classroom_year" value="<?php echo esc_attr($classroom_year); ?>">
			</label>
		<?php }else{ //school ?>

            <legend><?php _e('School Programs', 'bzw-theme'); ?></legend>
            <div class="school-programs-checkboxes">
                <?php if ( ! empty( $all_programs ) ) : ?>
                    <?php foreach ( $all_programs as $program_key => $program_name ) : ?>
                        <label>
                            <input type="checkbox" 
                                   name="school_programs[]" 
                                   value="<?php echo esc_attr( $program_key ); ?>"
                                   <?php checked( in_array( $program_key, $selected_program_keys ), true ); ?>>
                            <?php echo esc_html( $program_name ); ?>
                        </label>
                    <?php endforeach; ?>
                <?php else : ?>
                    <p><?php _e('No programs available', 'bzw-theme'); ?></p>
                <?php endif; ?>
            </div>

            <legend><?php _e('School Seats', 'bzw-theme'); ?></legend>
            <label>
                <input type="number" min="0" name="school_seats" value="<?php echo esc_attr($school_seats); ?>">
            </label>

            <legend><?php _e('School Trigram', 'bzw-theme'); ?></legend>
            <label>
                <input type="text" name="school_trigram" value="<?php echo esc_attr($school_trigram); ?>">
            </label>

            <legend><?php _e('School Code', 'bzw-theme'); ?></legend>
			<label>
				<input type="text" name="school_code" value="<?php echo esc_attr($school_code); ?>">
			</label>

            <legend><?php _e('School Creation Year', 'bzw-theme'); ?></legend>
			<label>
				<input type="text" name="school_creation_year" value="<?php echo esc_attr($school_creation_year); ?>">
			</label>	

			<legend><?php _e('Demo ?', 'bzw-theme'); ?></legend>
			<label>
				<input type="checkbox" name="school_demo" <?php echo checked($school_demo, 'on', false) ?> >
			</label>
			
		<?php }; ?>
		</fieldset>
	</div>

	<?php
}

/**  save settings in create form
*
* @since V2
*/

function bzw_group_save_settings_in_edit_form($group_id) {
    // Get current values before updating
    $current_school_type = groups_get_groupmeta($group_id, 'school_type');
    $current_collection_type = groups_get_groupmeta($group_id, 'collection_type');

    //classroom
    $school_name = isset($_POST['school_name']) ? sanitize_text_field($_POST['school_name']) : '';
    $school_year = isset($_POST['school_year']) ? sanitize_text_field($_POST['school_year']) : '';
    $classroom_code = isset($_POST['classroom_code']) ? sanitize_text_field($_POST['classroom_code']) : '';
    $classroom_year = isset($_POST['classroom_year']) ? intval($_POST['classroom_year']) : '';
    $classroom_grade = isset($_POST['classroom_grade']) ? intval($_POST['classroom_grade']) : '';
    $classroom_seats = isset($_POST['classroom_seats']) ? intval($_POST['classroom_seats']) : '';
    //school
    $school_type = isset($_POST['school_type']) ? sanitize_text_field($_POST['school_type']) : $current_school_type;
    $school_trigram = isset($_POST['school_trigram']) ? sanitize_text_field($_POST['school_trigram']) : '';
    $school_code = isset($_POST['school_code']) ? sanitize_text_field($_POST['school_code']) : '';
    $school_seats = isset($_POST['school_seats']) ? intval($_POST['school_seats']) : '';
    $school_creation_year = isset($_POST['school_creation_year']) ? sanitize_text_field($_POST['school_creation_year']) : '';
    $school_programs = isset($_POST['school_programs']) ? array_map('sanitize_text_field', $_POST['school_programs']) : array();
    $all_programs = get_bizworld_programs();
    $selected_programs = isset($_POST['school_programs']) ? $_POST['school_programs'] : array();
    // Prepare programs to save with both key and label
    $programs_to_save = array();

    if (!empty($selected_programs)) {
        foreach ($selected_programs as $program_key) {
            // Check if the program exists in our retrieved programs
            if (isset($all_programs[$program_key])) {
                $programs_to_save[] = array(
                    'key' => $program_key,
                    'label' => $all_programs[$program_key]
                );
            }
        }
    }
    
    // Always update the meta, even if it's an empty array
    groups_update_groupmeta($group_id, 'school_programs', $programs_to_save);

    groups_update_groupmeta($group_id, 'school_name', $school_name);
    groups_update_groupmeta($group_id, 'school_year', $school_year);
    groups_update_groupmeta($group_id, 'classroom_code', $classroom_code);
    groups_update_groupmeta($group_id, 'classroom_grade', $classroom_grade);
    groups_update_groupmeta($group_id, 'classroom_year', $classroom_year);
    
    // Only update school_type and collection_type if a new valid value is provided
    if (!empty($school_type) && in_array($school_type, array('regular_school', 'program', 'cohort'))) {
        groups_update_groupmeta($group_id, 'school_type', $school_type);
        groups_update_groupmeta($group_id, 'collection_type', $school_type);
    } else if (empty($current_school_type)) {
        // Set default only if no value exists
        groups_update_groupmeta($group_id, 'school_type', 'regular_school');
        groups_update_groupmeta($group_id, 'collection_type', 'regular_school');
    }

    groups_update_groupmeta($group_id, 'school_trigram', $school_trigram);
    groups_update_groupmeta($group_id, 'school_code', $school_code);
    groups_update_groupmeta($group_id, 'school_seats', $school_seats);
    groups_update_groupmeta($group_id, 'classroom_seats', $classroom_seats);
    groups_update_groupmeta($group_id, 'school_creation_year', $school_creation_year);

    if (empty($classroom_code) && !is_school($group_id)) {
        // Get parent group ID
        $parent_group_id = groups_get_group($group_id)->parent_id;

        // Get school_trigram from parent group
        $school_trigram = groups_get_groupmeta($parent_group_id, 'school_trigram');

        // Generate classroom_code
        $classroom_name = sanitize_title_with_dashes(groups_get_group($group_id)->name);
        $base_code = $school_trigram . $group_id . $classroom_name;
        $classroom_code = substr(md5($base_code), 0, 10);

        // Update group meta with the generated classroom_code
        groups_update_groupmeta($group_id, 'classroom_code', $classroom_code);
    }

    // Check if classroom_code is empty and set it
    if (empty($school_code) && is_school($group_id)) {
        // Get school_trigram from parent group
        $school_trigram = groups_get_groupmeta($group_id, 'school_trigram');

        // Generate classroom_code
        $school_name = sanitize_title_with_dashes(groups_get_group($group_id)->name);
        $base_code = $school_trigram . $group_id . $school_name;
        $school_code = substr(md5($base_code), 0, 10);

        // Update group meta with the generated school_code
        groups_update_groupmeta($group_id, 'school_code', $school_code);
    }

    if (isset($_POST['school_demo'])) {
        groups_update_groupmeta($group_id, 'school_demo', 'on');
    } else {
        groups_delete_groupmeta($group_id, 'school_demo');
    }
}


/**
 *  save settings in create form
 *
 * @since V2
 */

function bzw_group_save_settings_from_create_form() {
	$group_id = bp_get_current_group_id();

	// bp_get_current_group_id() may return 0 at the first step
	if ( $group_id === 0 ) {
		$group_id = buddypress()->groups->new_group_id;
	}

	$school_demo =  $_POST['school_demo'] ;
	//classroom
    $school_name = isset($_POST['school_name']) ? sanitize_text_field($_POST['school_name']) : '';
    $school_year = isset($_POST['school_year']) ? sanitize_text_field($_POST['school_year']) : '';
    $classroom_code = isset($_POST['classroom_code']) ? sanitize_text_field($_POST['classroom_code']) : '';
    $classroom_year = isset($_POST['classroom_year']) ? intval($_POST['classroom_year']) : '';
    $classroom_grade = isset($_POST['classroom_grade']) ? intval($_POST['classroom_grade']) : '';
    $classroom_seats = isset($_POST['classroom_seats']) ? intval($_POST['classroom_seats']) : '';
	//school
	$school_type = isset($_POST['school_type']) ? sanitize_text_field($_POST['school_type']) : '';
    $school_trigram = isset($_POST['school_trigram']) ? sanitize_text_field($_POST['school_trigram']) : '';
    $school_code = isset($_POST['school_code']) ? sanitize_text_field($_POST['school_code']) : '';
    $school_seats = isset($_POST['school_seats']) ? intval($_POST['school_seats']) : '';
    $school_creation_year = isset($_POST['school_creation_year']) ? sanitize_text_field($_POST['school_creation_year']) : '';
    $school_programs = isset($_POST['school_programs']) ? array_map('sanitize_text_field', $_POST['school_programs']) : array();

	groups_update_groupmeta( $group_id, 'school_name', $school_name );
	groups_update_groupmeta( $group_id, 'school_year', $school_year );
	groups_update_groupmeta( $group_id, 'classroom_code', $classroom_code );
	groups_update_groupmeta( $group_id, 'school_demo', $school_demo );
	groups_update_groupmeta( $group_id, 'classroom_grade', $classroom_grade);
    groups_update_groupmeta( $group_id, 'classroom_year', $classroom_year);
	groups_update_groupmeta( $group_id, 'school_type', $school_type );
	groups_update_groupmeta( $group_id, 'school_trigram', $school_trigram );
    groups_update_groupmeta( $group_id, 'school_code', $school_code );
    groups_update_groupmeta( $group_id, 'school_seats', $school_seats);
    groups_update_groupmeta( $group_id, 'classroom_seats', $classroom_seats);
    groups_update_groupmeta( $group_id, 'school_creation_year', $school_creation_year );
    groups_update_groupmeta( $group_id, 'school_programs', $school_programs);

}