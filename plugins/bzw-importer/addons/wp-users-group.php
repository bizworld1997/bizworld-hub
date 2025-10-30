<?php

if ( ! defined( 'ABSPATH' ) ) exit; 

if( !is_plugin_active( 'wp-user-groups/wp-user-groups.php' ) ){
	return;
}

add_filter( 'bzw_importer_restricted_fields', 'bzw_importer_wpug_restricted_fields', 10, 1 );
add_action( 'bzw_importer_documentation_after_plugins_activated', 'bzw_importer_wpug_documentation_after_plugins_activated' );
add_action( 'post_bzw_importer_import_single_user', 'bzw_importer_wpug_post_import_single_user', 10, 3 );

function bzw_importer_wpug_restricted_fields( $bzw_importer_restricted_fields ){
	return array_merge( $bzw_importer_restricted_fields, array( 'user_group' ) );
}

function bzw_importer_wpug_documentation_after_plugins_activated(){
	?>
	<tr valign="top">
		<th scope="row"><?php _e( "WP Users Group is activated", 'bzw-importer' ); ?></th>
		<td>
			<?php _e( "You can import user groups and assign them to the users using the next format", 'bzw-importer' ); ?>.
			<ul style="list-style:disc outside none; margin-left:2em;">
				<li><?php _e( "user_group as the column title", 'bzw-importer' ); ?></li>
				<li><?php _e( "The value of each cell will be the name of the user group (do not use slugs)", 'bzw-importer' ); ?></li>
				<li><?php _e( "If you want to import multiple values, you can use a list using commas to separate items", 'bzw-importer' ); ?></li>
			</ul>
		</td>
	</tr>
	<?php
}

function bzw_importer_wpug_post_import_single_user( $headers, $row, $user_id ){
	$pos = array_search( 'user_group', $headers );

	if( $pos === FALSE )
		return;

	$user_groups = explode( ',', $row[ $pos ] );
	$user_groups = array_filter( $user_groups, function( $value ){ return $value !== ''; } );

	$taxonomy = 'user-group';
	$terms = array();

	foreach ( $user_groups as $user_group ) {
		$term = get_term_by( 'name', $user_group , $taxonomy );
		
		if( $term == false ){
		    $term = wp_insert_term( $user_group, $taxonomy);
		    $terms[] = $term['term_id'];
		}else{
			$terms[] = $term->term_id;
		}
	}

	wp_set_object_terms( $user_id, $terms, $taxonomy, false );
	clean_object_term_cache( $user_id, $taxonomy );
}	