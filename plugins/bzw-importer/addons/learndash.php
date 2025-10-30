<?php

if ( ! defined( 'ABSPATH' ) ) exit; 

if( !class_exists( 'SFWD_LMS' ) ){
	return;
}

class bzw_importer_LearnDash{
	function __construct(){
		add_filter( 'bzw_importer_restricted_fields', array( $this, 'restricted_fields' ), 10, 1 );
		add_action( 'bzw_importer_documentation_after_plugins_activated', array( $this, 'documentation' ) );
	}

	function restricted_fields( $bzw_importer_restricted_fields ){
		return array_merge( $bzw_importer_restricted_fields, array( 'lms_courses' ) );
	}

	function documentation(){
		?>
		<tr valign="top">
			<th scope="row"><?php _e( "LearnDash is activated", 'bzw-importer' ); ?></th>
			<td>
				<?php _e( "This plugin lets you bulk import users into Learndash courses:", 'bzw-importer' ); ?>.
				<ul style="list-style:disc outside none; margin-left:2em;">
					<li><?php _e( "Column ", 'bzw-importer' ); ?> lms_courses: <?php _e( "You have to specify the course IDs you want to enrol a specific user into", 'bzw-importer' ); ?></li>
                    <li><?php _e( "You also need to create, for each course, the respective ", 'bzw-importer' ); ?> course_courseID_access_from <?php _e( "where courseID needs to be replaced (as column header) with the same id you used in lms_courses, and the column cells populated with a string such as the one you will find in the metakey section of the plugin looking for that particular metakey (course_courseID_access_from). 
This is because Learndash needs to know when a user was enrolled to which course.", 'bzw-importer' ); ?></li>
                </ul>
                <span class="description"><?php _e( "Thanks to @prangesco who explain us how to do it", 'bzw-importer' ); ?></span>
			</td>
		</tr>
		<?php
	}
}

new bzw_importer_LearnDash();