
    <?php // start send message
    if ( bp_is_active( 'messages' ) ) { ?>
    <div class="message_educator">
        <?php bp_send_message_button( $message_button_args ); ?>
    </div>
    <?php }
    /* End Send Message */
    /* Start Manage Classrooms */
    $educator_name = bp_core_get_user_displayname($educator_id); ?>					
    <a data-balloon-pos="up"
        data-balloon="<?php esc_attr_e('Manage Classrooms for this educator', 'bzw-theme'); ?>"														
        href="#manage-educator-classrooms-<?php echo esc_attr( $educator_id ); ?>" 
        id="manage-educator-classrooms" class="manage-educator-classrooms-btn" 
        data-educator_id="<?php echo esc_attr($educator_id); ?>"
        data-educator_name="<?php echo esc_attr($educator_name); ?>" 
        target="_blank">
        <span class="bb-icon-exchange"></span>
    </a>
    <div id="manage-educator-classrooms-<?php echo esc_attr( $educator_id ); ?>" class="manage-educator-classrooms mfp-with-anim mfp-hide white-popup">
        <?php if (!empty($classrooms)) {  ?>
        <div class="manage-educator-classrooms-content-title">
            <span class="bb-icon-exchange"></span>
            <?php _e(sprintf('Manage Classrooms for <strong>%s</strong>', $educator_name), 'bzw-theme');  ?>
        </div>
        <!-- Popup content here -->
        <div class="manage-educator-classrooms-content-body">
            <div class="classrooms-list">
                <?php 
                    include 'school-classrooms-list.php';																					
                ?>
            </div>		
        </div>
        <div class="manage-educator-classrooms-content-footer">
            <button 							
                data-balloon-pos="up"
                data-balloon="<?php _e('Confirm Classrooms Selection for this educator ', 'bzw-theme'); ?>"
                data-security="<?php esc_attr_e($manage_educator_classrooms_nonce); ?>"
                data-educator_id="<?php echo esc_attr($educator_id); ?>"
                data-educator_name="<?php echo esc_attr($educator_name); ?>"
                type="button"
                id="confirm_educator_classrooms"
                class="confirm_educator_classrooms">
                <?php _e('Confirm Classrooms Selection', 'bzw-theme'); ?>
            </button>
            <button 							
                data-balloon-pos="up"
                data-balloon="<?php esc_attr_e('Cancel change, The Classrooms for this educator will remain the same before you click on Manage Classrooms Button', 'bzw-theme'); ?>"
                class="button"
                type="button"
                id="cancel_educator_classrooms">
                <?php _e('Cancel', 'bzw-theme'); ?>
            </button>			
        </div>
        <?php 
            }else{
                ?>
                <div class="no-classrooms">
                    <div class="no-classrooms-body">
                        <?php
                            _e(sprintf('There are no classrooms found for this year. Please create a new classroom from <a target="_blank" href="%s">here</a>.', $classrooms_tab), 'bzw-theme'); ?>
                    </div>
                    <button 																	
                        class="button"
                        type="button"
                        id="cancel_educator_classrooms">
                        <?php _e('OK', 'bzw-theme'); ?>
                    </button>
                </div>
                
            <?php }
            
        ?>									
    </div>
    <!-- End Manage Classrooms -->	

    <!-- Start Edit Educator -->
    <?php $educator_name = bp_core_get_user_displayname($educator_id); ?>					
    <a data-balloon-pos="up"
        data-balloon="<?php esc_attr_e('Edit Educator Details', 'bzw-theme'); ?>"														
        href="#edit-educator-details-<?php echo esc_attr( $educator_id ); ?>" 
        id="edit-educator-details" class="edit-educator-details-btn" 
        data-educator_id="<?php echo esc_attr($educator_id); ?>"
        data-educator_name="<?php echo esc_attr($educator_name); ?>" 
        target="_blank">
        <span class="bb-icon-user-edit"></span>
    </a>
    <div id="edit-educator-details-<?php echo esc_attr( $educator_id ); ?>" class="edit-educator-details mfp-with-anim mfp-hide white-popup">
        <?php if (!empty($classrooms)) {  ?>
        <div class="edit-educator-details-content-title">
            <span class="bb-icon-user-edit"></span>
            <?php _e(sprintf('Edit Details for <strong>%s</strong>', $educator_name), 'bzw-theme');  ?>
        </div>
        <!-- Popup content here -->
            <?php 
            global $wpdb;				
            $educator_object = get_userdata($educator_id);
            $username = sanitize_text_field($educator_object->user_login);
            $email = sanitize_text_field($educator_object->user_email);
            $first_name = get_user_meta($educator_id, 'first_name', true);
            $last_name = get_user_meta($educator_id, 'last_name', true);
            $std_cred_tbl = $wpdb->prefix . "students_credentials";
            $sql = $wpdb->prepare("SELECT stdcred FROM " . esc_sql($std_cred_tbl) . " WHERE username = %s", esc_sql($username));     
            $stdcred_object = $wpdb->get_results($sql, OBJECT);
            if( !empty($stdcred_object) ) {
                $password = $stdcred_object[0]->stdcred;
            }

            ?>
        <div class="edit-educator-details-content-body">
            <ul>
                <li><a href="#educator-name-<?php echo esc_attr( $educator_id ); ?>"><?php _e('Change Name', 'bzw-theme') ?></a></li>
                <li><a href="#educator-email-<?php echo esc_attr( $educator_id ); ?>"><?php _e('Change Email', 'bzw-theme') ?></a></li>
                <li><a href="#educator-password-<?php echo esc_attr( $educator_id ); ?>"><?php _e('Change Password', 'bzw-theme') ?></a></li>
            </ul>
            <div id="educator-name-<?php echo esc_attr( $educator_id ); ?>">
            <form>
                <div class="educator-first-name">
                    <label for="first-name"><?php _e('First Name: ', 'bzw-theme') ?></label>
                    <input type="text" id="first-name" name="first-name" value="<?php echo esc_attr( $first_name ); ?>">
                </div>
                <div class="educator-last-name">
                    <label for="last-name"><?php _e('Last Name: ', 'bzw-theme') ?></label>
                    <input type="text" id="last-name" name="last-name" value="<?php echo esc_attr( $last_name ); ?>">
                </div>
            </form>
            </div>
            <div id="educator-email-<?php echo esc_attr( $educator_id ); ?>">
            <form>
                <label for="email"><?php _e('Email: ', 'bzw-theme') ?></label>
                <input type="email" id="email" name="email" value="<?php echo esc_attr( $email ); ?>">
            </form>
            </div>
            <div id="educator-password-<?php echo esc_attr( $educator_id ); ?>">
            <form>
                <label for="password"><?php _e('Password: ', 'bzw-theme') ?></label>
                <input type="password" id="password" name="password" value="<?php echo esc_attr( $password ); ?>">
            </form>
            </div>
        </div>


        <div class="edit-educator-details-content-footer">
            <button 							
                data-balloon-pos="up"
                data-balloon="<?php _e('Save and Update Educator Details for this educator ', 'bzw-theme'); ?>"
                data-security="<?php esc_attr_e($manage_educator_classrooms_nonce); ?>"
                data-educator_id="<?php echo esc_attr($educator_id); ?>"
                data-educator_name="<?php echo esc_attr($educator_name); ?>"
                type="button"
                id="confirm_edit_educator"
                class="confirm_edit_educator">
                <?php _e('Update Educator Details', 'bzw-theme'); ?>
            </button>
            <button 							
                data-balloon-pos="up"
                data-balloon="<?php esc_attr_e('Cancel change, The Details for this educator will remain the same before you click on Edit Educator Details Button', 'bzw-theme'); ?>"
                class="button"
                type="button"
                id="cancel_edit_educator">
                <?php _e('Cancel', 'bzw-theme'); ?>
            </button>			
        </div>
        <?php 
            }else{
                ?>
                <div class="no-classrooms">
                    <div class="no-classrooms-body">
                        <?php
                            _e(sprintf('There are no classrooms found for this year. Please create a new classroom from <a target="_blank" href="%s">here</a>.', $classrooms_tab), 'bzw-theme'); ?>
                    </div>
                    <button 																	
                        class="button"
                        type="button"
                        id="cancel_educator_classrooms">
                        <?php _e('OK', 'bzw-theme'); ?>
                    </button>
                </div>
                
            <?php }
            
        ?>									
    </div>
    <!-- End Edit Educator -->
    
    <!-- Start Delete educator -->
    <a data-balloon-pos="up"
    data-balloon="<?php esc_attr_e('Delete this educator', 'bzw-theme'); ?>"														
    href="#educator-delete-content-<?php echo esc_attr( bp_get_group_member_id() ); ?>" id="delete-educator" class="delete-educator" target="_blank">
        <span class="bb-icon-trash"></span>
    </a>
    <div id="educator-delete-content-<?php echo esc_attr(bp_get_group_member_id()); ?>" class="educator-delete-content mfp-with-anim mfp-hide white-popup">								
        <div class="educator-delete-content-title">
            <span class="bb-icon-l bb-icon-exclamation-triangle"></span>
            <?php _e('Confirm Delete this educator', 'bzw-theme') ?>
        </div>
        <!-- Popup content here -->
        <div class="educator-delete-content-body">
            <p><?php _e('Please be aware that this action will not only remove the educator from the school classrooms but will also permanently delete him/her from the school, including all associated data.', 'bzw-theme'); ?></p>
            <p><?php _e('This should only be done when a educator is no longer part of the school.', 'bzw-theme'); ?></p>
            <p><?php _e('Note that this action is irreversible.', 'bzw-theme'); ?></p>
            <p><?php _e('If you only wish to remove the educator from a classroom(s), please press cancel and use the button with the following icon <span class="bb-icon-exchange"></span> .', 'bzw-theme'); ?></p>			
        </div>
        <div class="educator-delete-content-footer">
            <button 
                data-balloon-pos="up"
                data-balloon="<?php _e('I confirm deleting this educator', 'bzw-theme'); ?>"
                data-security="<?php esc_attr_e($delete_educator_nonce); ?>"
                data-educator_id="<?php echo esc_attr(bp_get_group_member_id()); ?>"
                data-educator_name="<?php echo esc_attr(bp_core_get_user_displayname(bp_get_group_member_id())); ?>" 
                type="button"
                id="confirm_delete_educator"
                class="confirm_delete_educator">
                <?php _e('Confirm', 'bzw-theme')?>
            </button>
            <button 
                data-balloon-pos="up"
                data-balloon="<?php esc_attr_e('Cancel change', 'bzw-theme'); ?>"
                class="button"
                type="button"
                id="cancel_delete_educator">
                <?php _e('Cancel', 'bzw-theme')?>
            </button>			
        </div>
    </div>
    <!-- End Delete educator -->
    
