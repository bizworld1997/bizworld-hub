<?php
if ( ! defined( 'ABSPATH' ) ) exit; 

class bzw_importer_Import_Filters{
    function __construct(){
    }
    
    function hooks(){
        add_filter( 'pre_bzw_importer_import_single_user_username', array( $this, 'pre_import_single_user_username' ) );
    }

    function pre_import_single_user_username( $username ){
        $bzw_importer_helper = new bzw_importer_Helper();
        return empty( $username ) ? $bzw_importer_helper->get_random_unique_username( 'user_' ) : $username;
    }
}

$bzw_importer_import_filters = new bzw_importer_Import_Filters();
$bzw_importer_import_filters->hooks();