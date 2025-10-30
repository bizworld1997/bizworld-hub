<?php if( is_bzw_manager() && bp_is_group()  && strpos($_SERVER['REQUEST_URI'], "educators") !== false ): 
  /* start .educators-management */
  ?>
<div class="educators-management">

    <!-- educator management header -->
    <div class="educators-management-header">
        <!-- search -->
        <div class="subnav-search members-search">
            <?php bp_nouveau_search_form(); ?>
        </div>
        <!-- manage -->
        <div class="manage-educators">
            <!-- <button class="all-educators">
          <span class="bb-icon-l bb-icon-home"></span>
        </button> -->
            <button class="create-educator">
                <span class="bb-icon-l bb-icon-user-plus"></span>
                <?php _e('Create Educator', 'bzw-theme') ?>
            </button>
        </div>
    </div>

    <!-- start create educator form -->
    <div id="create-educator" class="educators-management-content" style="display: none;">

        <form id="multistepsform">
            <?php 

          global $bp;
          $classrooms_tab = $bp->root_domain . '/' . bp_get_groups_root_slug() . '/' . $bp->groups->current_group->slug . '/';
          $educator_create_nonce = wp_create_nonce('educator_create_nonce');
          $school_id = bp_get_current_group_id();

          ob_start();
          include BZW_THEME_PATH . 'template-parts/preloader.php';
          $preloader = ob_get_clean();
          ?>

            <?php 
            // educator Details
          ?>
            <fieldset id="educator_details">
                <div class="fieldset-body">
                    <div class="fieldset-body-component">
                        <div class="empty"><?php _e( ' ', 'bzw-theme' ); ?></div>
                        <h2 class="bb-bp-group-title" id="educator_school"
                            data-school_id="<?php echo esc_attr($school_id) ?>">
                            <?php echo wp_kses_post( bp_get_group_name() ); ?></h2>
                        <div class="close-btn close-btn-edu">&times;</div>
                    </div>
                    <div class="notice" style="display: none;"></div>
                    <div class="fieldset-body-component">
                        <label for="educator_firstname"><?php _e( 'First Name :', 'bzw-theme' ); ?></label>
                        <input type="text" id="educator_firstname" minlength="3" name="educator_firstname"
                            placeholder="<?php esc_attr_e( 'Enter the ducator First Name', 'bzw-theme' ); ?>" size="30"
                            required>
                    </div>
                    <div class="fieldset-body-component">
                        <label for="educator_lastname"><?php _e( 'Last Name :', 'bzw-theme' ); ?></label>
                        <input type="text" id="educator_lastname" minlength="3" name="educator_lastname"
                            placeholder="<?php esc_attr_e( 'Enter the educator Last Name', 'bzw-theme' ); ?>" size="30"
                            required>
                    </div>
                    <div class="fieldset-body-component">
                        <label for="educator_email"><?php _e( 'Enter the educator Email :', 'bzw-theme' ); ?></label>
                        <input type="email" id="educator_email" name="educator_email"
                            placeholder="<?php esc_attr_e( 'Ex. educator@bizworld.org', 'bzw-theme' ); ?>" size="30"
                            required>
                    </div>
                    <div class="fieldset-body-component">
                        <label
                            for="educator_password"><?php _e( 'Generate a password for this educator :', 'bzw-theme' ); ?></label>
                        <div class="holder">
                            <input type="text" id="educator_password" minlength="3" name="educator_password" value=""
                                placeholder="*****************" size="30" required>
                            <input type="button" class="button" id="generate_educator_password"
                                value="<?php esc_attr_e( 'Generate', 'bzw-theme' ); ?>">
                        </div>
                        <div id="password_strength"></div>
                    </div>
                </div>
                <div class="fieldset-footer">
                    <?php if(!is_school(bp_get_current_group_id())): ?>
                        <!-- Classroom mode: Direct submit -->
                        <button class="button submit-create-educator" data-security="<?php esc_attr_e($educator_create_nonce) ?>" 
                                 type="button">
                            <?php esc_html_e('Create Educator', 'bzw-theme') ?>
                        </button>
                    <?php else: ?>
                        <!-- School mode: Next step -->
                        <input type="button" name="next" class="next action-button"
                            value="<?php _e('Next ', 'bzw-theme') ?>" />
                    <?php endif; ?>
                </div>
            </fieldset>
            <?php 
            // Program Setup
          ?>
            <?php 
            // Classrooms Setup
          ?>
            <fieldset id="classrooms_setup">
                <div class="fieldset-body-component">
                    <div class="empty"><?php _e( ' ', 'bzw-theme' ); ?></div>
                    <h2 class="bb-bp-group-title" id="educator_school"
                        data-school_id="<?php echo esc_attr($school_id) ?>">
                        <?php echo wp_kses_post( bp_get_group_name() ); ?></h2>
                    <div class="close-btn close-btn-edu">&times;</div>
                </div>
                <div class="bzw-preloader" style="display: none;">
                    <?php echo $preloader;  ?>
                </div>
                <div class="notice" style="display: none;">
                </div>
                <?php /* check for classrooms */
                  $is_school = is_school(bp_get_current_group_id());
                  $classrooms = get_school_classrooms_for_year($school_id);
                  
                  if($is_school && !empty($classrooms)){           
                  ?>
                <div class="classrooms-notice">
                    <?php
                    _e(sprintf('Select a classroom from the list to assign to this educator. If you want to add a new classroom, you can create one from <a target="_blank" href="%s">here</a>.', $classrooms_tab), 'bzw-theme'); 
                      ?>
                </div>
                <div class="classrooms-list">
                    <?php include 'school-classrooms-list-educator.php'; ?>
                </div>
                <!-- <button class="button" id="confirm-classroom-selection" type="button"
                    style="display: none;"><?php esc_html_e('Confirm Classroom Selection', 'bzw-theme') ?></button> -->
                <?php 
                  } elseif($is_school && empty($classrooms)) {
                    ?>
                <div class="no-classrooms-list">
                    <?php _e(sprintf('No classrooms were found for this year. You may continue creating this educator, but remember to assign him/her to a classroom later. You can create classrooms from <a target="_blank" href="%s">here</a>.', $classrooms_tab), 'bzw-theme');           
                  ?></div> <?php
                } else {
                    // Classroom mode - no need to show classroom selection
                    ?>
                <div class="classroom-mode-notice">
                    <p><?php _e(sprintf('This educator will be assigned to the current classroom: <strong>%s</strong>', bp_get_group_name()), 'bzw-theme'); ?></p>
                </div>
                <?php
                }
                ?>

                <div class="fieldset-footer">
                    <button class="button submit-create-educator" data-security="<?php esc_attr_e($educator_create_nonce) ?>"
                        type="button"><?php esc_html_e('Create Educator', 'bzw-theme') ?></button>
                    <button class="button" style="display: none;" id="create-new-educator"
                        type="button"><?php esc_html_e('Create New educator', 'bzw-theme') ?></button>
                </div>
            </fieldset>
            <?php 
            // Educators Setup
          ?>
        </form>
    </div>
    <!-- end create educator form -->

    <?php endif;  ?>