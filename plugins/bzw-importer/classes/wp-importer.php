<?php

if ( ! defined( 'ABSPATH' ) ) exit; 

class bzw_importer_WP_Importer_GUI{
	function __construct(){
		add_action( 'admin_init', array( $this, 'register' ) );
		add_action( 'export_filters', array( $this, 'exporter' ) );
	}

	function register(){
		register_importer( 'bzw_importer_importer', __( 'Import users or customers (CSV)', 'bzw-importer' ), __( 'Import <strong>users or customers</strong> to your site via a csv file.', 'bzw-importer' ), array( $this, 'importer' ) );
	}

	function importer(){
		echo "<script>document.location.href='" . admin_url( 'admin.php?page=bzw_importer' ) . "'</script>";
	}

	function exporter(){		
		$title = function_exists( 'is_woocommerce' ) ? __( 'Users and customers (in CSV format)', 'bzw-importer' ) : __( 'Users (in CSV format)', 'bzw-importer' );?>
		<p><label><input type="radio" name="content" value="users" aria-describedby="Users"> <?php echo $title; ?></label></p>
		<script>
		jQuery( document ).ready( function( $ ){
			$( '#export-filters' ).submit( function( e ){
				if( $('input[type="radio"][name="content"][value="users"').is(':checked') ){
					document.location.href='<?php echo admin_url( 'admin.php?page=bzw_importer&tab=export' ); ?>';
					return false;
				}

				return true;
			} );

			$( 'input[type="radio"][name="content"]' ).change( function(){
				if( $( this ).val() == 'users' ){
					$( '#submit' ).val( '<?php _e( 'Choose options...', 'bzw-importer' ); ?>' );
				}
				else{
					$( '#submit' ).val( '<?php _e( 'Download Export File' ) ?>' );
				}
			});
		} )	
		</script>
		<?php
	}
}
new bzw_importer_WP_Importer_GUI();