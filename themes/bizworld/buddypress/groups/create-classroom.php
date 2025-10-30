<!-- multistep form -->
<form id="multistepsform-classroom">
    <?php
  if( function_exists('bp_is_group_subgroups') && bp_is_group_subgroups()){
    $classroom_program_nonce = wp_create_nonce('generate_purchase_classroom_button');
    $classroom_create_nonce = wp_create_nonce('classroom_create_nonce');
    $school_id = bp_get_current_group_id();
  }

  global $bp;
  $group_link = $bp->root_domain . '/' . bp_get_groups_root_slug() . '/' . $bp->groups->current_group->slug . '/';
  $educators_tab = $group_link . 'educators';

  ob_start();
  include BZW_THEME_PATH . 'template-parts/preloader.php';
  $preloader = ob_get_clean();
  ?>

    <fieldset id="classroom_details_program">
        <div class="fieldset-body">
            <div class="fieldset-body-component">
                <div class="empty"><?php _e( ' ', 'bzw-theme' ); ?></div>
                <h2 class="bb-bp-group-title" id="classroom_school" data-school_id="<?php echo esc_attr($school_id) ?>">
                    <?php echo wp_kses_post( bp_get_group_name() ); ?></h2>
                <div class="close-btn">&times;</div>
            </div>
            <div class="fieldset-body-component">
                <label for="classroom_name"><?php _e( 'Classroom Name', 'bzw-theme' ); ?></label>
                <input type="text" id="classroom_name" minlength="3" name="classroom_name"
                    placeholder="<?php esc_attr_e( 'Enter Classroom Name', 'bzw-theme' ); ?>" size="30" required>
            </div>
            <div class="fieldset-body-component">
                <label for="classroom_program"><?php _e('Choose a Program for the classroom', 'bzw-theme'); ?></label>
                <select id="classroom_program" data-security="<?php echo esc_attr($classroom_program_nonce); ?>"
                    name="classroom_program" required>
                    <option value=""><?php _e('Choose a Program for the classroom', 'bzw-theme'); ?></option>
                    <?php 
              $all_programs = get_bzw_programs();
              if (!empty($all_programs)) {
                  foreach ($all_programs as $program_key => $program_name) {
                      if ($program_key === 'yes') continue;
                      echo '<option value="' . esc_attr($program_key) . '">' . esc_html($program_name) . '</option>';
                  }
              }
              ?>
                </select>
            </div>
            <div class="fieldset-body-component">
            </div>
        </div>
        <div class="fieldset-footer first">
            <input type="button" name="next" class="next action-button" value="<?php _e('Next ', 'bzw-theme') ?>" />
        </div>
    </fieldset>

    <fieldset id="educators_setup">
        <div class="fieldset-body fieldset-body-educator">
            <div class="fieldset-body-component">
                <div class="empty"><?php _e( ' ', 'bzw-theme' ); ?></div>
                <h2 class="bb-bp-group-title" id="classroom_school" data-school_id="<?php echo esc_attr($school_id) ?>">
                    <?php echo wp_kses_post( bp_get_group_name() ); ?></h2>
                <div class="close-btn">&times;</div>
            </div>
            <div class="bzw-preloader" style="display: none;"><?php echo $preloader; ?></div>
            <div class="notice" style="display: none;"></div>
            <?php 
        $educators = get_school_educators($school_id);

        if (!empty($educators)) {
            echo '<div class="educators-notice">';
            printf(
                __('Select a educator from the list to assign to this classroom. If you want to add a new educator, you can create one from <a target="_blank" href="%s">here</a>.', 'bzw-theme'),
                esc_url($educators_tab)
            );
            echo '</div>';
            echo '<div class="educators-list">';
            include 'school-educators-list.php';
            echo '</div>';
        } else {
            echo '<div class="no-educators-list">';
            printf(
                __('There are no educators available for this school. You can continue creating this classroom, but you should create a educator from <a target="_blank" href="%s">here</a> and assign it to this classroom later.', 'bzw-theme'),
                esc_url($educators_tab)
            );
            echo '</div>';
        }
        ?>
        </div>
        <div class="fieldset-footer">
            <?php if (is_bzw_manager_not_admin()): ?>
            <div class="purcahse-classroom-btn"></div>
            <?php else: ?>
            <button class="button" data-security="<?php echo esc_attr($classroom_create_nonce); ?>"
                id="submit-create-classroom"
                type="button"><?php esc_html_e('Create Classroom', 'bzw-theme'); ?></button>
            <?php endif; ?>
            <button class="button" style="display: none;" id="create-new-classroom"
                type="button"><?php esc_html_e('Create New Classroom', 'bzw-theme'); ?></button>
        </div>
    </fieldset>
</form>