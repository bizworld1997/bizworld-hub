public function __construct() {
        add_action( 'plugins_loaded', array( $this, 'register_shortcode' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
        // Load required utility classes
        $this->load_dependencies();
        // Remove AJAX handler for tabbed reporting from here
        // (now handled in MembersReportingAjax)
    }