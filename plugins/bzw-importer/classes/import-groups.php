<?php

if ( ! defined( 'ABSPATH' ) ) exit; 

if( !is_plugin_active( 'buddypress/bp-loader.php' ) && !function_exists( 'bp_is_active' ) ){
	return;
}
use Shuchkin\SimpleXLSXGen;

class bzw_import_groups{

    var $plugin_path;

	function __construct(){   
        $this->plugin_path = is_plugin_active( 'buddyboss-platform/bp-loader.php' ) ? WP_PLUGIN_DIR . "/buddyboss-platform/" : WP_PLUGIN_DIR . "/buddypress/";

        $this->fields = $this->get_fields();


	}

    function hooks(){
        add_action( 'admin_enqueue_scripts', array( $this, 'load_scripts' ), 10, 1 );
		add_filter( 'bzw_importer_restricted_fields', array( $this, 'restricted_fields' ), 10, 1 );
		add_filter( 'bzw_importer_export_columns', array( $this, 'export_columns' ), 10, 1 );
	}

    function load_scripts( $hook ){ // toplevel_page_bzw_importer
        if( $hook != 'toplevel_page_bzw_importer' || ( isset( $_GET['tab'] ) && $_GET['tab'] != 'import-groups' ) )
            return;

        wp_enqueue_style( 'select2-css', '//cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css' );
        wp_enqueue_script( 'select2-js', '//cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js' );
    }


    function restricted_fields( $bzw_importer_restricted_fields ){
		return array_merge( $bzw_importer_restricted_fields, array( 'group_name', 'group_type', 'group_parent' ), $this->fields );
	}

    public function get_fields(){
		$buddypress_fields = array();
		
		if ( !empty( $this->profile_groups ) ) {
			 foreach ( $this->profile_groups as $profile_group ) {
				if ( !empty( $profile_group->fields ) ) {				
					foreach ( $profile_group->fields as $field ) {
						$buddypress_fields[] = $field->name;
					}
				}
			}
		}

		return $buddypress_fields;
	}

    function export_columns( $row ){
		foreach ( $this->fields as $key ) {
			$row[ $key ] = $key;
		}

		$row['group_name'] = 'group_name';
		$row['group_type'] = 'group_type';
		$row['group_parent'] = 'group_parent';

		return $row;
	}

    static function admin_gui() {  
        $settings = new bzw_importer_Settings( 'import_backend' );
		$settings->maybe_migrate_old_options( 'import_backend' );
        ?>

            <div class="wrap bzw_importer">	     

                    <div id='message' class='updated'>    
                        <h3><i><strong><?php _e('Notes :', 'bzw-importer') ?></strong></i></h3>
                        <ul style="list-style: inside;">
                            <li><?php _e('File must contain exactly<strong> 5 columns: school, year, lang, classes and program</strong>', 'bzw-importer') ?></li>                      
                            <li><?php _e('If you get "Request timeout" or similar timeout message while trying to import large CSV file contact your hosting support or split your files into two or more part.', 'bzw-importer') ?></li>
                            <li><?php _e('Once the import process has finished, a PDF and Excel file will be downloaded automatically.','bzw-importer'); ?></li>
                            <li><?php _e('The PDF and Excel file include all groups informations required for importing users in the next step.','bzw-importer'); ?></li>
                            <li><?php _e('From this tab, you can import bizworld groups ( school & classes ) along with their settings from a CSV file.', 'bzw-importer') ?></li>
                            <li><strong><?php _e('After completing the processing of your groups-import.xlsx file, please ensure that you save the file as a CSV (Comma-Separated Values) file format.', 'bzw-importer') ?></strong></li>
                            <li><?php _e('Prepare CSV file, make sure the structure match with the sample below :', 'bzw-importer') ?></li>
                        </ul>
                    </div>

                    <div>
                        <h2><?php _e( 'Import Groups','bzw-importer' ); ?></h2>
                    </div>   

                    <table  id="bzw_importer_file_wrapper" class="form-table">
                        <tbody>               
                            <tr>
                            <th style="vertical-align: middle;"><h4><i><strong><?php _e('CSV Sample', 'bzw-importer') ?></strong></i></h4></th>
                                <td>
                                    <table class="form-table" cellspacing="0">
                                        <thead>
                                            <tr>
                                                <th class="column-bzw-group-name"><code>[school]</code></th>
                                                <th class="column-bzw-group-type"><code>[classroom]</code></th>
                                                <th class="column-bzw-group-type"><code>[program]</code></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr id="bzw-csv-example" valign="middle">
                                                <td class="column-bzw-group-name"><code><strong>BZW School</strong></code><br><br></td>
                                                <td class="column-bzw-group-name"><code>C1</code><br><br></td>								
                                                <td class="column-bzw-group-type"><code>BizWorldPRO</code><br><br></td> 
                                            </tr>																
                                            <tr id="bzw-csv-example" valign="middle">
                                                <td class="column-bzw-group-name"><br><br></td>
                                                <td class="column-bzw-group-type"><code>C2</code><br><br></td>
                                                <td class="column-bzw-group-type"><code>Id8</code><br><br></td>
                                            </tr>																
                                            <tr id="bzw-csv-example" valign="middle">
                                                <td class="column-bzw-group-name"><br><br></td>
                                                <td class="column-bzw-group-type"><code>C3</code><br><br></td>
                                                <td class="column-bzw-group-type"><code>Impact Challenge</code><br><br></td>
                                            </tr>																
                                        </tbody>
                                    </table>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    

                    <div style="clear:both;"></div>

                    <p><?php _e('Once CSV file is ready, click Choose file ', 'bzw-importer') ?></p>
                    <p><?php _e('Select your file ,then click import. That is all, enjoy', 'bzw-importer') ?></p>

                    <div id="bzw_importer_form_wrapper" class="main_bar">
                        <form method="POST" id="bzw_importer_form" enctype="multipart/form-data" action="" accept-charset="utf-8">
                        <table  id="bzw_importer_file_wrapper" class="form-table">
                            <tbody>               

                            <tr class="form-field form-required">
                                <th scope="row">
                                <h4><i><strong><label for="uploadfile"><?php _e('CSV file (required)', 'bzw-importer') ?></label></strong></i></h4>
                            </th>
                                <td>
                                    <div id="upload_file">
                                        <input type="file" name="uploadfile" id="uploadfile" size="35" class="uploadfile" />							
                                    </div>
                                    <p>
                                        <?php _e('For downloading groups-import.xlsx file for school & classes, click', 'bzw-importer') ?>
                                        <a href="<?php echo plugins_url( '../samples/groups-import.xlsx', __FILE__  ); ?> "><?php _e('Here', 'bzw-importer') ?></a>
                                    </p>
                                    <div id="introduce_path" style="display:none;">
                                        <input placeholder="<?php _e( 'You have to introduce the path to file, i.e.:' ,'bzw-importer' ); ?><?php $upload_dir = wp_upload_dir(); echo $upload_dir["path"]; ?>/test.csv" type="text" name="path_to_file" id="path_to_file" value="<?php echo $settings->get( 'path_to_file' ); ?>" style="width:70%;" />
                                        <em><?php _e( 'or you can upload it directly from your PC', 'bzw-importer' ); ?>, <a href="#" class="toggle_upload_path"><?php _e( 'click here', 'bzw-importer' ); ?></a>.</em>
                                    </div>
                                </td>

                            </tr>
                            
                            </tbody>
                        </table>

                        <?php do_action( 'bzw_importer_tab_import_before_import_button' ); ?>
                            
                        <?php wp_nonce_field( 'bzw-security', 'security' ); ?>

                        <input class="button-primary" type="submit" name="uploadfile" id="uploadfile_btn" value="<?php _e( 'Start importing', 'bzw-importer' ); ?>"/>
                        
                        </form>
                    </div>

            </div><!-- end bzw_importer -->
            <script type="text/javascript">
                jQuery( document ).ready( function( $ ){
                    

                    $( '#uploadfile_btn' ).click( function(){
                        if( $( '#uploadfile' ).val() == "" && $( '#upload_file' ).is( ':visible' ) ) {
                            alert("<?php _e( 'Please choose a file', 'bzw-importer' ); ?>");
                            return false;
                        }

                        if( $( '#path_to_file' ).val() == "" && $( '#introduce_path' ).is( ':visible' ) ) {
                            alert("<?php _e( 'Please enter a path to the file', 'bzw-importer' ); ?>");
                            return false;
                        }
                    } );

                    $( '.toggle_upload_path' ).click( function( e ){
                        e.preventDefault();
                        $( '#upload_file,#introduce_path' ).toggle();
                    } );

                } );
            </script>

        <?php   
    
    }


}// end bzw_import_groups class

$bzw_import_groups = new bzw_import_groups();
$bzw_import_groups->hooks();

?>
