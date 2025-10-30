<?php

if ( ! defined( 'ABSPATH' ) ) exit; 

class bzw_importer_REST_API{
	function __construct(){
		add_action( 'rest_api_init', array( $this, 'init' ) );
        add_filter( 'bzw_importer_rest_api_permission_callback', function(){ return true; } );
	}

	function init() {
		register_rest_route( 'bzw-importer/v1', '/execute-cron/', array( 
			'methods' => 'GET',  
			'callback' => array( $this, 'fire_cron' ),
			'permission_callback' => function () {
				return apply_filters( 'bzw_importer_rest_api_permission_callback', current_user_can( apply_filters( 'bzw_importer_capability', 'create_users' ) ) );
			}
		) );
	}

	function fire_cron(){
		do_action( 'bzw_importer_cron_process' );
		return "OK";
	}
}

new bzw_importer_REST_API();