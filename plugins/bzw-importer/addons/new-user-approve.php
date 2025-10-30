<?php

if ( ! defined( 'ABSPATH' ) ) exit; 

if( !is_plugin_active( 'new-user-approve/new-user-approve.php' ) ){
	return;
}

add_action( 'bzw_importer_tab_import_before_import_button', 'bzw_importer_new_user_approve_tab_import_before_import_button' );
function bzw_importer_new_user_approve_tab_import_before_import_button(){
	?>
	<h2><?php _e( 'New User Approve compatibility', 'bzw-importer'); ?></h2>

	<table class="form-table">
		<tbody>
		<tr class="form-field form-required">
			<th scope="row"><label><?php _e( 'Approve users at the same time is being created', 'bzw-importer' ); ?></label></th>
			<td>
				<select name="approve_users_new_user_appove">
					<option value="no_approve"><?php _e( 'Do not approve users', 'bzw-importer' ); ?></option>
					<option value="approve"><?php _e( 'Approve users when they are being imported', 'bzw-importer' ); ?></option>
				</select>

				<p class="description"><strong>(<?php _e( 'Only for', 'bzw-importer' ); ?> <a href="https://es.wordpress.org/plugins/new-user-approve/"><?php _e( 'New User Approve', 'bzw-importer' ); ?></a> <?php _e( 'users', 'bzw-importer' ); ?></strong>.</p>
			</td>
		</tr>
		</tbody>
	</table>
	<?php
}

add_action( 'post_bzw_importer_import_single_user', 'bzw_importer_new_user_post_bzw_importer_import_single_user', 10, 6  );
function bzw_importer_new_user_post_bzw_importer_import_single_user( $headers, $data, $user_id, $role, $positions, $form_data ){
	$approve_users_new_user_approve = ( empty( $form_data["approve_users_new_user_appove"] ) ) ? "no_approve" : sanitize_text_field( $form_data["approve_users_new_user_appove"] );
	if( $approve_users_new_user_approve == "approve" ){
		update_user_meta( $user_id, "pw_user_status", "approved" );
	}
	else{
		update_user_meta( $user_id, "pending", true );
	}
}