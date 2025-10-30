<?php

defined( 'ABSPATH' ) || exit;  // Exit if accessed directly

/* if(  is_plugin_active( 'woocommerce-smart-coupons/woocommerce-smart-coupons.php' ) ){
    require_once WP_PLUGIN_DIR . '/woocommerce-smart-coupons/includes/class-wc-sc-purchase-credit.php';    
}
 */

/**
 ** Start bzw_membership_coupon Main Class *
 */



 if( !class_exists("bzw_membership_coupon") ) {

    class bzw_membership_coupon{ 

        public $printcoupon;
        public $printpdfcoupon;
        public $helptextprint;
        private static $instance = null;
        
        function __construct(){            
            add_action('wp_ajax_license_check', array( $this,'check_license'));
            add_action('wp_ajax_license_buy', array( $this,'license_buy'));
            add_action('bzw_thankyou',array( $this,'success_message_after_payment') );
            add_filter('woocommerce_add_to_cart_redirect', array(  $this, 'bzw_add_to_cart_redirect'));
            add_filter('woocommerce_checkout_fields', array($this, 'bzw_custom_checkout_fields'), 20);
            add_action('init',array($this , 'remove_send_coupon_box'));
            add_action('plugins_loaded', array( $this, 'bzw_membership_coupon_translation'));
            add_filter('bzw_coupon_print',array( $this,'bzw_print_coupon'), 10 , 1);
            add_filter('bzw_pdf_coupon_print',array( $this,'bzw_print_pdf_coupon'), 10 , 1);
            add_filter('help_text_print', array( $this, 'bzw_help_text_print_coupon'), 10 , 1);
            add_filter('woocommerce_add_to_cart_validation', array( $this, 'empty_cart_before_add_new_item') );               
            //add_action('woocommerce_checkout_update_order_meta', array($this, 'save_school_details_to_order_meta'), 10, 2);         
            add_action('woocommerce_admin_order_data_after_order_details', array($this, 'display_order_school_details_on_admin'));
            add_action('woocommerce_checkout_update_order_meta', array($this,'save_school_and_program_details_to_order_meta'));
            
            // Ensure session is available before classroom AJAX handlers
            // add_action('wp_ajax_add_classroom_to_cart', array($this, 'ensure_session_before_classroom_ajax'), 1);
            // add_action('wp_ajax_nopriv_add_classroom_to_cart', array($this, 'ensure_session_before_classroom_ajax'), 1);
            // add_action('wp_ajax_remove_classroom_from_cart', array($this, 'ensure_session_before_classroom_ajax'), 1);
            // add_action('wp_ajax_nopriv_remove_classroom_from_cart', array($this, 'ensure_session_before_classroom_ajax'), 1);
            
            // AJAX handlers for classroom management
            // add_action('wp_ajax_add_classroom_to_cart', array($this, 'handle_add_classroom'));
            // add_action('wp_ajax_nopriv_add_classroom_to_cart', array($this, 'handle_add_classroom'));
            // add_action('wp_ajax_remove_classroom_from_cart', array($this, 'handle_remove_classroom'));
            // add_action('wp_ajax_nopriv_remove_classroom_from_cart', array($this, 'handle_remove_classroom'));
            add_action('wp_ajax_get_cart_classrooms', array($this, 'handle_get_cart_classrooms'));
            add_action('wp_ajax_nopriv_get_cart_classrooms', array($this, 'handle_get_cart_classrooms'));
            add_action('wp_ajax_clear_cart_classrooms', array($this, 'handle_clear_cart_classrooms'));
            add_action('wp_ajax_nopriv_clear_cart_classrooms', array($this, 'handle_clear_cart_classrooms'));
            // Add filter to display classroom names in cart
            add_filter('woocommerce_get_item_data', array($this, 'display_classroom_name_in_cart'), 10, 2);

            add_action('wp_ajax_add_classroom_to_cart', [$this, 'handle_add_classroom']);
            add_action('wp_ajax_nopriv_add_classroom_to_cart', [$this, 'handle_add_classroom']);
            add_action('wp_ajax_remove_classroom_from_cart', [$this, 'handle_remove_classroom']);
            add_action('wp_ajax_nopriv_remove_classroom_from_cart', [$this, 'handle_remove_classroom']);
            
            // Session management hooks
            add_action('init', [$this, 'init_session_hooks']);
        }   

        /**
		 * Do Global checks of bzw_membership_coupon class
		 *
         * @since V2
         * @access public
		 * @return bzw_membership_coupon Singleton object of bzw_membership_coupon
		 */

		public static function get_instance() {
			// Check if instance is already exists.
			if ( is_null( self::$instance ) ) {
				self::$instance = new self();
			}

			return self::$instance;
		}

        /**
		 * Save custom fields data to the order meta
		 *
         * @since V2
         * @access public
		 */

        public function save_school_and_program_details_to_order_meta($order_id) {
            //we need to save classroom_name with correct field names (billing_ prefix)
            if (!empty($_POST['billing_access_type'])) {
                update_post_meta($order_id, 'access_type', sanitize_text_field($_POST['billing_access_type']));
            }
            if (!empty($_POST['billing_school_name'])) {
                update_post_meta($order_id, 'school_name', sanitize_text_field($_POST['billing_school_name']));
            }
            if (!empty($_POST['billing_classroom_name'])) {
                update_post_meta($order_id, 'classroom_name', sanitize_text_field($_POST['billing_classroom_name']));
            }
            if (!empty($_POST['billing_teaching_location'])) {
                update_post_meta($order_id, 'teaching_location', sanitize_text_field($_POST['billing_teaching_location']));
            }
            if (!empty($_POST['billing_organization_details'])) {
                update_post_meta($order_id, 'organization_details', sanitize_text_field($_POST['billing_organization_details']));
            }
            
            // Handle multiple classrooms for classroom access type
            if (!empty($_POST['classrooms']) && is_array($_POST['classrooms'])) {
                $classrooms = array();
                foreach ($_POST['classrooms'] as $classroom) {
                    if (!empty($classroom['name'])) {
                        $classrooms[] = sanitize_text_field($classroom['name']);
                    }
                }
                if (!empty($classrooms)) {
                    update_post_meta($order_id, 'classroom_names', $classrooms);
                    // Also save the first classroom as the main classroom name for compatibility
                    update_post_meta($order_id, 'classroom_name', $classrooms[0]);
                }
            }
        }

        /**
         * load plugin text domain
         *
         * @since V2
         * @access public
         * 
         */

         public function bzw_membership_coupon_translation() {

            load_plugin_textdomain( 'bzw-membership-coupon', false, dirname( plugin_basename( __FILE__ ) ) . '/languages/' );

        }

        /**
         * Remove coupon box from checkout page
         *
         * @since V2
         * @access public
         * 
         */

        public function remove_send_coupon_box() {
            if (class_exists('WC_SC_Purchase_Credit')) {
                // Get the instance of MyClass
                $WC_SC_class = WC_SC_Purchase_Credit::get_instance();
        
                // Remove the action hook
                remove_action('woocommerce_checkout_after_customer_details', array($WC_SC_class, 'gift_certificate_receiver_detail_form'));
            }
        }

        /**
         * Empty Woocommerce Cart before adding new item (except for classroom additions)
         *
         * @since V2
         * @access public
         * @return Boolean
         */
        
        function empty_cart_before_add_new_item( $cart_item_data ) {
            // Don't empty cart if we're adding classrooms via AJAX
            if (defined('DOING_AJAX') && DOING_AJAX) {
                $action = isset($_POST['action']) ? $_POST['action'] : '';
                if ($action === 'add_classroom_to_cart') {
                    return true;
                }
            }
            
            // Check if we're adding multiple classrooms (classroom access type)
            if (isset($_POST['billing_access_type']) && $_POST['billing_access_type'] === 'classroom_access') {
                return true;
            }
            
            global $woocommerce;
            $woocommerce->cart->empty_cart();
        
            // Do nothing with the data and return
            return true;
        }
        
        /**
         * Remove checkout fields
         *
         * @since V2
         * @access public
         * @return Array
         */


         public function bzw_custom_checkout_fields($fields) {
            // Remove unnecessary fields
            unset($fields['billing']['billing_country']);
            unset($fields['billing']['billing_company']);
            // unset($fields['billing']['billing_phone']);    
        
            // Initialize variables to track categories in the cart
            $has_program_category = false;
            $has_seat_category = false;
        
            // Loop through cart items to check product categories
            if (WC()->cart && WC()->cart->get_cart()) {
                foreach (WC()->cart->get_cart() as $cart_item) {
                    $product_id = $cart_item['product_id'];
                    $product_categories = wp_get_post_terms($product_id, 'product_cat', ['fields' => 'slugs']);
        
                    if (in_array('program', $product_categories)) {
                        $has_program_category = true;
                    }
        
                    if (in_array('seat', $product_categories)) {
                        $has_seat_category = true;
                    }
        
                    if ($has_program_category && $has_seat_category) {
                        break;
                    }
                }
            }
        
            if ($has_program_category) :
                $fields['billing']['billing_access_type'] = array(
                    'type'        => 'radio',
                    'label'       => __('Access Type', 'bzw-membership-coupon'),
                    'options'     => array(
                        'school_access'    => __('School Access', 'bzw-membership-coupon'),
                        'classroom_access' => __('Classroom Access', 'bzw-membership-coupon'),
                    ),
                    'required'    => true,
                    'class'       => array('access-type'),
                    'priority'    => 5,
                );
        
                $fields['billing']['billing_school_name'] = array(
                    'label' => __('School Name ', 'bzw-membership-coupon'),
                    'placeholder' => __('Enter your School Name', 'bzw-membership-coupon'),
                    'required' => false, // Changed to false by default
                    'clear' => true,
                    'class' => array('school-name-field'), // Added class for JS targeting
                    'type' => 'text',
                    'priority' => 10,
                );
        
                $fields['billing']['billing_classroom_name'] = array(
                    'label' => __('Classroom Name', 'bzw-membership-coupon'),
                    'placeholder' => __('Enter your Classroom Name', 'bzw-membership-coupon'),
                    'required' => true,
                    'clear' => true,
                    'type' => 'text',
                    'priority' => 15,
                );
                
                // Custom JavaScript will be handled in the theme's myjs.js file
                        
                $fields['billing']['billing_teaching_location'] = array(
                    'label' => __('Where are you teaching Bizworld ?', 'bzw-membership-coupon'),
                    'required' => true ,
                    'type' => 'radio',
                    'class' => array('teaching-location'),
                    'priority' => 20,
                    'options' => array(
                        'public_school' => __('Public School', 'bzw-membership-coupon'),
                        'private_school' => __('Private School', 'bzw-membership-coupon'),
                        'organization' => __('Organization', 'bzw-membership-coupon'),
                    ),
                );
        
                $fields['billing']['billing_organization_details'] = array(
                    'label' => __('Organization Details (optional)', 'bzw-membership-coupon'),
                    'placeholder' => __('Enter details (After School or Enrichment)', 'bzw-membership-coupon'),
                    'required' => false,
                    'clear' => true,
                    'type' => 'text',
                    'class' => array('organization-details-field'),
                    'priority' => 25,
                );
            endif;

            if (is_user_logged_in() ) {
                // Loop through all checkout fields and unset them except the "Classroom" field
                foreach ($fields as $section => $field_group) {
                    foreach ($field_group as $field_key => $field) {
                        if( $has_program_category){
                            if ($field_key !== 'billing_classroom_name') { 
                                unset($fields[$section][$field_key]);
                            }
                        }else{
                            unset($fields[$section][$field_key]);
                        }
                        
                    }
                }
        
            }
            return $fields;
        }
        

        /**
         * Redirect to checkout page when the 'Buy Now' button is clicked
         *
         * @since V2
         * @access public
         * @return String
         */

        public function bzw_add_to_cart_redirect() {
            return wc_get_checkout_url();
        }

        /**
         * Print Coupon after payment success in the order thank you page
         *
         * @since V2
         * @access public
         * 
         */

        public function success_message_after_payment($order_id){
          
            // Get the WC_Order Object
            $order = wc_get_order( $order_id );
            $item_sku = array();

            global $printcoupon;
        
            if ( $order->has_status('processing') || $order->has_status('completed') ){
                        
                $coupons = get_post_meta( $order_id,'sc_coupon_receiver_details',true);
                $coupons = !empty($coupons ) ? $coupons : [];
                
                $printcoupon = '';
                $printpdfcoupon = '';
                $helptextprint = '';

                if(count($coupons) > 0){

                    wp_enqueue_style('save-coupon-style', bzw_MEM_CO_CSS .'coupon.css' );  
                    wp_enqueue_script('kmc_jspdf', bzw_MEM_CO_JS . 'jspdf.umd.min.js' , array(), bzw_MEM_CO_VERSION, true);
                    wp_enqueue_script('kmc_html2canvas', bzw_MEM_CO_JS . 'html2canvas.min.js' );        
                    wp_enqueue_script('kmc_jspdf_roboto_font', bzw_MEM_CO_JS . 'Roboto-Black-normal.js' , array('kmc_jspdf') );                  
                    wp_enqueue_script('save-coupon-script', bzw_MEM_CO_JS .'coupon.js', array('kmc_jspdf','kmc_html2canvas','kmc_jspdf_roboto_font'), bzw_MEM_CO_VERSION, true);             
            
                    $translation_array = array(
                        'cp_code' =>__('Copy Code' , 'bzw-membership-coupon' ),
                        'copied' => __('Copied' , 'bzw-membership-coupon' ),
                    );
        
                    // Localize the script with new data
                    wp_localize_script( 'save-coupon-script', 'kmc_translate', $translation_array );
                    
                    foreach($coupons as $index => $coupon){               
                        
                        wp_localize_script( 'save-coupon-script', 'kmc_coupon', array($coupon['code']) );
                        wp_localize_script( 'save-coupon-script', 'bzw_icon', array(bzw_icon) );
            
                        foreach ($order->get_items() as $item) {       
                            $product = wc_get_product($item->get_product_id());
                            $item_sku = $product->get_sku();
                            $coupon_img_path = bzw_MEM_CO_IMG  . $item_sku .'.png';
                            $howto_img_path = bzw_MEM_CO_IMG  . $item_sku .'-howto.png';

                            $activation_url = '';

                            if ($item_sku === 'license-en') {
                                $activation_url = site_url('/en/subscription/');
                            } elseif ($item_sku === 'license-fr') {
                                $activation_url = site_url('/fr/abonnement/');
                            }

                            $printpdfcoupon .= ' <div class="coupon-container" id="coupon-container-empty" >';
                            $printpdfcoupon .= '   <div class="coupon-container-inner" >';
                            $printpdfcoupon .= '       <h2>' . __('Congratulations on your purchase !' , 'bzw-membership-coupon' ) . '</h2>';
                            $printpdfcoupon .= '       <p>' . __('Here is your License code :' , 'bzw-membership-coupon' ) . '</p>';                
                            $printpdfcoupon .= '       <div class="code-card" style="background-image: url(' . $coupon_img_path . ')">';
                            $printpdfcoupon .= '           <div class="code" style=" width: 75%; height: 80px;"></div>';
                            $printpdfcoupon .= '           <div class="sku-code">  SKU: '. $item_sku .' </div>';
                            $printpdfcoupon .= '       </div>';
                            $printpdfcoupon .= '       <div class="code-card howto" style="background-image: url(' . $howto_img_path . ')">';     
                            $printpdfcoupon .= '       </div>';
                            $printpdfcoupon .= '   </div>';
                            $printpdfcoupon .= ' </div>';

                    
                            $printcoupon .= '<div class="coupon-container" >';
                            $printcoupon .= '   <div class="coupon-container-inner" >';
                            $printcoupon .= '       <h2>' . __('Congratulations on your purchase!' , 'bzw-membership-coupon' ) . '</h2>';
                            $printcoupon .= '       <p>' . __('Your Activation Code download will start soon. In case the download does not begin, please click on this button to initiate the download again.' , 'bzw-membership-coupon' ) . '</p>';                
                            $printcoupon .= '      <a href="#/" class="savecouponbtn">' . __('Download my Activation Code again' , 'bzw-membership-coupon' ) . '</a>';              
                            $printcoupon .= '       <p class="you-lic-code">' . __('Here is your License code :' , 'bzw-membership-coupon' ) . '</p>';                
                            $printcoupon .= '       <div class="code-card" style="background-image: url(' . bzw_MEM_CO_IMG  . $item_sku .'.png)">';
                            $printcoupon .= '           <div class="code">' . $coupon['code'] . '</div>'; 
                            $printcoupon .= '           <div class="sku-code">  SKU: '. $item_sku .' </div>';
                            $printcoupon .= '       </div>';                    
                            $printcoupon .= '   </div>';                        
                            $printcoupon .= '    <a href="#/" class="cpnbtn">' . __('Copy Code' , 'bzw-membership-coupon' ) . '</a>';
                            $printcoupon .= '   <div class="coupon-explain" >';
                            $printcoupon .= '       <p>' . __('You can also copy the code and keep it safe to activate access to the platform Bizworld.org.' , 'bzw-membership-coupon' ) . '</p>'; 
                            $printcoupon .= '       <p>' . __('This code is strictly personal and confidential and should not be communicated or shared with third parties.' , 'bzw-membership-coupon' ) . '</p>'; 
                            $printcoupon .= '       <p>' . __('An email containing the activation code has also been sent to the email specified during the order.' , 'bzw-membership-coupon' ) . '</p>'; 
                            $printcoupon .= '       <p class="next-step">' . __('Next Step : ' , 'bzw-membership-coupon' ) . '</p>'; 
                            $printcoupon .= '       <p>' . __('To activate your account, kindly copy the license code and navigate to the following ' , 'bzw-membership-coupon' ) ; 
                            if (!empty($activation_url)) {
                            $printcoupon .= '       <a href="' . esc_url($activation_url) . '" target="_blank" class="sub-page">' . __('Activation Page', 'bzw-membership-coupon') . '</a>. <br>';
                            }
                            $printcoupon .=         __('Once there, please paste the code into the corresponding field provided and activate your account.' , 'bzw-membership-coupon' ) . '</p>'; 
                            $printcoupon .= '   </div>';
                            $printcoupon .= '</div>';

                        }
                    
                    }

                }     

            }

            $this->printcoupon = $printcoupon;

            $this->printpdfcoupon = $printpdfcoupon;

        }

        /**
         * Return printed Coupon on thank you page to use in a filter
         *
         * @since V2
         * @access public
         * @return String
         */

        public function bzw_print_coupon($printcoupon){
            
            $printcoupon = $this->printcoupon;

            return $printcoupon;
        }
        
        /**
         * Return printed Coupon on pdf to use in a filter
         *
         * @since V2
         * @access public
         * @return String
         */

        public function bzw_print_pdf_coupon($printpdfcoupon){
            
            $printpdfcoupon = $this->printpdfcoupon;

            return $printpdfcoupon;
        }

        /**
         * Purshase The Acces product when the license is valid
         *
         * @since V2
         * @access public
         * @return Void
         */

         public function license_buy() {
            $is_students_page = isset($_REQUEST['is_students_page']) && $_REQUEST['is_students_page'] === 'true';
            // Check if all required fields are set
            if (!isset($_REQUEST['code']) || empty($_REQUEST['code'])) {
                wp_send_json_error(['msg' => __('Please fill in the required field', 'bzw-membership-coupon')]);
            }
        
            if (!isset($_REQUEST['prid']) || empty($_REQUEST['prid'])) {
                wp_send_json_error(['msg' => __('There is a problem with this license code', 'bzw-membership-coupon')]);
            }
        
            if (!isset($_REQUEST['user_id']) || empty($_REQUEST['user_id'])) {
                wp_send_json_error(['msg' => __('Required student ID!', 'bzw-membership-coupon')]);
            }
        
            // Get coupon text and validate
            $couponText = sanitize_text_field($_REQUEST['code']);
            if (!wc_get_coupon_id_by_code($couponText)) {
                wp_send_json_error(['msg' =>__('Invalid license code','bzw-membership-coupon') ]);
            }
        
            $couponObj = new \WC_Coupon($couponText);
            $productId = sanitize_text_field($_REQUEST['prid']);
            $product = wc_get_product($productId);
        
            if (!$product) {
                wp_send_json_error(['msg' => __('Product ID is incorrect', 'bzw-membership-coupon')]);
            }
        
            if (!$couponObj->is_valid_for_product($product)) {
                wp_send_json_error(['msg' => __('This license code is not valid for the membership type associated with your account', 'bzw-membership-coupon')]);
            }
        
            // Validate student user
            $student_id = intval($_REQUEST['user_id']);
            $student_user = get_user_by('id', $student_id);
            $student_name = bp_core_get_user_displayname($student_id);
        
            if (!$student_user || !is_student_user($student_id)) {
                wp_send_json_error(['msg' => __('Invalid student', 'bzw-membership-coupon')]);
            }
        
            if (in_array($student_id, $couponObj->get_used_by()) || $couponObj->get_usage_count() >= $couponObj->get_usage_limit()) {
                wp_send_json_error(['msg' => __('License code already associated with an account', 'bzw-membership-coupon')]);
            }
        
            if (function_exists('is_students_page') && is_students_page()) {
                if ($couponObj->get_usage_limit() == 1) {
                    wp_send_json_error(['msg' => __("You don't have enough seats", 'bzw-membership-coupon')]);
                }
        
                if ($couponObj->get_usage_count() >= $couponObj->get_usage_limit()) {
                    wp_send_json_error(['msg' => __('You have used all the available seats. You can no longer activate student accounts. Please contact support@bizworld.org to purchase more seats for your students.', 'bzw-membership-coupon')]);
                }
            }
        
            // Handle email restrictions
            if (!in_array($student_user->user_email, $couponObj->get_email_restrictions())) {
                $couponObj->set_email_restrictions([]);
                $couponObj->save();
            }
        
            // Create order for student
            WC()->cart->empty_cart();
            WC()->cart->add_to_cart($productId, 1);
            WC()->cart->apply_coupon($couponText);
            WC()->cart->calculate_totals();
        
            $totalPay = (float)WC()->cart->get_total();
        
            // Check if the coupon allows for full payment
            if ($totalPay > 0) {
                WC()->cart->empty_cart();
                wp_send_json_error(['msg' => __('There is a problem with this license code', 'bzw-membership-coupon')]);
            }
        
            // Create the order
            $checkout = WC()->checkout();
            $order_id = $checkout->create_order([]);
            $order = wc_get_order($order_id);
            update_post_meta($order_id, '_customer_user', $student_id);
            $order->calculate_totals();
            $order->payment_complete();
            $order->update_status('completed');
        
            WC()->cart->empty_cart();
        
            // Display a different message if it's a student page
            if ($is_students_page) {
                $message = sprintf(__('%s\'s account has been successfully activated !', 'bzw-membership-coupon'), $student_name);
            } else {
                $message = __('Your bizworld account has been successfully activated !', 'bzw-membership-coupon');
            }

            wp_send_json_success([
                'id' => $order_id,
                'msg' => $message,
            ]);
        }       
        

        /**
         * check license validity
         *
         * @since V2
         * @access public
         * 
         */

        public function check_license(){
            ini_set('display_errors', 1);
            ini_set('display_startup_errors', 1);
            error_reporting(E_ALL);

            //Send_json_error if code is empty
            if(!isset($_REQUEST['code']) && empty($_REQUEST['code']) ){
                wp_send_json_error(['msg' =>__( 'Please fill in the required field' ,'bzw-membership-coupon')]);
                exit();
            }
            //product id 
            if(!isset($_REQUEST['prid']) && empty($_REQUEST['prid']) ){
                wp_send_json_error(['msg' =>__('There is a problem with this license code','bzw-membership-coupon') ]);
                exit();
            } 

            //coupon checking
            $couponText= sanitize_text_field($_REQUEST['code']);
            if(!wc_get_coupon_id_by_code($couponText)){
                wp_send_json_error(['msg' =>__('Invalid license code','bzw-membership-coupon') ]);
                exit();
            }

            //coupon object
            $couponObj = new \WC_Coupon ($couponText);
            
            //for particular product id        
            $productId=  ($_REQUEST['prid']);

            $product = wc_get_product( $productId );
            // product existance
            if( !($product )){
                wp_send_json_error(['msg' =>__('Wrong with id','bzw-membership-coupon') ]);
                exit();
            }
            
            //validation for that product
            if(!$couponObj->is_valid_for_product($product  )){
                //var_dump($couponObj);
                wp_send_json_error(['msg' =>__('This license code is not valid for the membership type associated with your account','bzw-membership-coupon')  ,'d' => $product , $_REQUEST]);
                exit();
            }
            
            //validating user
            $id_user = get_current_user_id();
            $current_user = wp_get_current_user();
            $email= $current_user->user_email;
            if(in_array($id_user , $couponObj->get_used_by())){
                wp_send_json_error(['msg' =>__('License code already associated with an account','bzw-membership-coupon') ]);
                exit();
            }

            if($couponObj->get_usage_count() >= $couponObj->get_usage_limit()){
                wp_send_json_error(['msg' =>__('License code already associated with an account','bzw-membership-coupon')]);
                exit();
            }
            
            if(!in_array($email , $couponObj->get_email_restrictions())){ 
                // lets make it empty
                $couponObj->set_email_restrictions([]);

                $couponObj->save();//Save the coupon
            } 
            
            wp_send_json_success(['msg' =>__('Nice, it’s available !','bzw-membership-coupon') ]);

            wp_die();

        }


        /**
         * Save ecole and classe checkout fields to order meta
         *
         * @since V2
         * @access public
         * 
         */

         public function save_school_details_to_order_meta($order_id, $posted) {
            if( isset( $posted['ecole'] ) ) {
                update_post_meta( $order_id, '_ecole', sanitize_text_field( $posted['ecole'] ) );
            }
            if( isset( $posted['classe'] ) ) {              
                update_post_meta( $order_id, '_classe', sanitize_text_field( $posted['classe'] ) );
            }
        }

        /**
         * display order school details on admin order page
         *
         * @since V2
         * @access public
         * 
         */

        function  display_order_school_details_on_admin( $order ){  

            $email_class = bzw_membership_email::get_instance();

            $product = $email_class->access_or_license( $order );

            $order_id = $order->get_id();
            $user_id = $order->get_customer_id();
            $user_id = $order->get_customer_id();
            $user_obj = get_user_by('id', $user_id);   
            $first_name = $user_obj->first_name;
            $last_name = $user_obj->last_name;
            $full_name = $first_name . ' ' . $last_name;
            $email = $user_obj->user_email;
            $output = '';

            /* 
            * When a user who is not logged he will purshace a license 
            * In this process, we need to transmit the post metadata collected from the checkout input fields that the user has filled out.
            */
            if($product === "license"){
                $ecole = get_post_meta($order_id, '_ecole', true);
                $classe = get_post_meta($order_id, '_classe', true);
            }
            /*
            * When a user activate its account
            * In this process, we need to transmit the user metadata collected from the checkout input fields that the user has filled out.
            */
            if($product === "access"){
                $username = $user_obj->user_login;
                $ecole = get_school_details($user_id)[0]['school_name'];
                $classe = get_school_details($user_id)[0]['classe_name'];
                $year = get_school_details($user_id)[0]['school_year'];
            }
            $output .= '<div class="order_data_container" style="padding: 10px 5px;display: flex; gap: 20px; justify-content: space-between;">';
            // User details
            $output .= '<div class="order_data_column">';
            $output .= '<h3 class="user_details_title">' . __('User details', 'bzw-membership-coupon') . '</h3>';
               
            if ($username) {
                $output .= '<p>';
                $output .= '<span style="font-weight: 600;">' . __('Username', 'bzw-membership-coupon') . ':</span> ';
                $output .= '<span>' . esc_html($username) . '</span>';
                $output .= '</p>';
            }
            if ($full_name) {
                $output .= '<p>';
                $output .= '<span style="font-weight: 600;">' . __('Full Name', 'bzw-membership-coupon') . ':</span> ';
                $output .= '<span>' . esc_html($full_name) . '</span>';
                $output .= '</p>';
            }

            if ($email) {
                $output .= '<p>';
                $output .= '<span style="font-weight: 600;">' . __('Email address', 'bzw-membership-coupon') . ':</span> ';
                
                //$output .= '<span>' . esc_html($email) . '</span>';
                $output .= '<a href="mailto:' . esc_html($email) . '">' . esc_html($email) . '</a>';
                $output .= '</p>';
            }


            $output .= '</div>';


            // School details
            $output .= '<div class="order_data_column">';
            $output .= '<h3 class="school_details_title">' . __('School details', 'bzw-membership-coupon') . '</h3>';
               
            if ($ecole) {
                $output .= '<p>';
                $output .= '<span style="font-weight: 600;">' . __('School / Program', 'bzw-membership-coupon') . ':</span> ';
                $output .= '<span>' . esc_html($ecole) . '</span>';
                $output .= '</p>';
            }

            if ($classe) {
                $output .= '<p>';
                $output .= '<span style="font-weight: 600;">' . __('Classroom Name', 'bzw-membership-coupon') . ':</span> ';
                $output .= '<span>' . esc_html($classe) . '</span>';
                $output .= '</p>';
            }

            if ($year) {
                $output .= '<p>';
                $output .= '<span style="font-weight: 600;">' . __('Year', 'bzw-membership-coupon') . ':</span> ';
                $output .= '<span>' . esc_html($year) . '</span>';
                $output .= '</p>';
            }


            $output .= '</div>';
            $output .= '</div>';

            echo $output;
            
        }


    /**
     * Handle adding classroom (adds product to cart)
     */
    public function handle_add_classroom() {
        // Enhanced nonce verification
        $nonce_verified = false;
        
        // Try multiple nonce sources
        if (isset($_POST['nonce']) && !empty($_POST['nonce'])) {
            $nonce_verified = wp_verify_nonce($_POST['nonce'], 'classroom_nonce');
        }
        
        if (!$nonce_verified && isset($_POST['security']) && !empty($_POST['security'])) {
            $nonce_verified = wp_verify_nonce($_POST['security'], 'update-order-review');
        }
        
        // Fallback: Check WooCommerce session and user capabilities
        if (!$nonce_verified) {
            if (WC()->session && WC()->session->get_customer_id()) {
                $nonce_verified = true;
            } elseif (current_user_can('read')) {
                $nonce_verified = true;
            }
        }
        
        if (!$nonce_verified) {
            wp_send_json_error(['message' => __('Security check failed. Please refresh the page and try again.', 'bzw-membership-coupon')]);
            return;
        }
        
        // CRITICAL: Proper WooCommerce initialization
        $this->ensure_wc_initialized();
        
        // Get classroom name if provided
        $classroom_name = isset($_POST['classroom_name']) ? sanitize_text_field($_POST['classroom_name']) : '';
        
        // Get the current product in cart (should be a program)
        $cart_contents = WC()->cart->get_cart();
        $product_id = null;
        
        if (!empty($cart_contents)) {
            // Find a product with 'program' category
            foreach ($cart_contents as $cart_item) {
                $product_categories = wp_get_post_terms($cart_item['product_id'], 'product_cat', ['fields' => 'slugs']);
                
                if (in_array('program', $product_categories)) {
                    $product_id = $cart_item['product_id'];
                    break;
                }
            }
            
            if (!$product_id) {
                // If no program found, get the first product
                $cart_item = reset($cart_contents);
                $product_id = $cart_item['product_id'];
            }
        } else {
            // If cart is empty, check if product_id is passed in the request
            if (isset($_POST['product_id']) && !empty($_POST['product_id'])) {
                $product_id = intval($_POST['product_id']);
                
                // Validate that this product exists and has 'program' category
                $product = wc_get_product($product_id);
                if (!$product) {
                    wp_send_json_error(['message' => __('Invalid product', 'bzw-membership-coupon')]);
                }
                
                $product_categories = wp_get_post_terms($product_id, 'product_cat', ['fields' => 'slugs']);
                if (!in_array('program', $product_categories)) {
                    wp_send_json_error(['message' => __('Product must be a program', 'bzw-membership-coupon')]);
                }
            } else {
                wp_send_json_error(['message' => __('No base product found. Please add a program first.', 'bzw-membership-coupon')]);
            }
        }
        
        // Add classroom-specific cart item data
        $cart_item_data = array();
        if (!empty($classroom_name)) {
            $cart_item_data['classroom_name'] = $classroom_name;
            $cart_item_data['classroom_id'] = uniqid('classroom_');
        } else {
            // Always ensure unique data even without classroom name
            $cart_item_data['classroom_id'] = uniqid('classroom_');
            $cart_item_data['classroom_name'] = 'Classroom ' . (WC()->cart->get_cart_contents_count() + 1);
        }
        
        // CRITICAL: Add timestamp to ensure uniqueness
        $cart_item_data['added_time'] = time();
        $cart_item_data['unique_key'] = md5(serialize($cart_item_data));
        
        // Add the product to cart with custom data
        $cart_item_key = WC()->cart->add_to_cart($product_id, 1, 0, array(), $cart_item_data);
        
        if ($cart_item_key) {
            // Force cart recalculation
            WC()->cart->calculate_totals();
            
            // CRITICAL: Ensure session consistency
            $this->ensure_session_consistency();
            
            wp_send_json_success([
                'message' => __('Classroom added successfully', 'bzw-membership-coupon'),
                'cart_key' => $cart_item_key, // Return the cart key for future reference
                'cart_count' => WC()->cart->get_cart_contents_count(),
                'cart_total' => WC()->cart->get_cart_total(),
                'classroom_name' => $classroom_name,
                'session_id' => WC()->session->get_customer_id(),
                'cart_hash' => WC()->cart->get_cart_hash()
            ]);
        } else {
            wp_send_json_error(['message' => __('Failed to add classroom', 'bzw-membership-coupon')]);
        }
    }

/**
 * Handle removing classroom (removes product from cart)
 */
public function handle_remove_classroom() {
    // Enhanced nonce verification
    $nonce_verified = false;
    
    // Try multiple nonce sources
    if (isset($_POST['nonce']) && !empty($_POST['nonce'])) {
        $nonce_verified = wp_verify_nonce($_POST['nonce'], 'classroom_nonce');
    }
    
    if (!$nonce_verified && isset($_POST['security']) && !empty($_POST['security'])) {
        $nonce_verified = wp_verify_nonce($_POST['security'], 'update-order-review');
    }
    
    // Fallback: Check WooCommerce session and user capabilities
    if (!$nonce_verified) {
        if (WC()->session && WC()->session->get_customer_id()) {
            $nonce_verified = true;
        } elseif (current_user_can('read')) {
            $nonce_verified = true;
        }
    }
    
    if (!$nonce_verified) {
        wp_send_json_error(['message' => __('Security check failed. Please refresh the page and try again.', 'bzw-membership-coupon')]);
        return;
    }
    
    // CRITICAL: Proper WooCommerce initialization
    $this->ensure_wc_initialized();
    
    $cart_item_key = sanitize_text_field($_POST['cart_item_key']);
    
    // Debug logging
    error_log('Removing cart item key: ' . $cart_item_key);
    error_log('Session ID before removal: ' . WC()->session->get_customer_id());
    
    if (WC()->cart->remove_cart_item($cart_item_key)) {
        // Force cart recalculation
        WC()->cart->calculate_totals();
        
        // CRITICAL: Ensure session consistency
        $this->ensure_session_consistency();
        
        error_log('Session ID after removal: ' . WC()->session->get_customer_id());
        
        wp_send_json_success([
            'message' => __('Classroom removed successfully', 'bzw-membership-coupon'),
            'cart_count' => WC()->cart->get_cart_contents_count(),
            'cart_total' => WC()->cart->get_cart_total(),
            'session_id' => WC()->session->get_customer_id(),
            'cart_hash' => WC()->cart->get_cart_hash()
        ]);
    } else {
        error_log('Failed to remove cart item: ' . $cart_item_key);
        wp_send_json_error(['message' => __('Failed to remove classroom', 'bzw-membership-coupon')]);
    }
}

/**
 * Ensure WooCommerce is properly initialized
 */
private function ensure_wc_initialized() {
    // Make sure WooCommerce is loaded
    if (!class_exists('WooCommerce')) {
        return false;
    }
    
    // Initialize WooCommerce if not already done
    if (!WC()->session) {
        WC()->init();
        WC()->initialize_session();
    }
    
    // Initialize cart if not already done
    if (!WC()->cart) {
        WC()->initialize_cart();
    }
    
    // Ensure customer is set
    if (!WC()->customer) {
        WC()->initialize_customer();
    }
    
    return true;
}

/**
 * Ensure session consistency after cart modifications
 */
private function ensure_session_consistency() {
    if (!WC()->session) {
        return;
    }
    
    // Generate customer ID if not exists
    if (!WC()->session->get_customer_id()) {
        WC()->session->set_customer_id(WC()->session->generate_customer_id());
    }
    
    // Update session timestamp
    WC()->session->set('last_active', time());
    WC()->session->set('cart_updated', time());
    
    // Force save session data
    WC()->session->save_data();
    
    // Set cart cookies to maintain session
    if (WC()->cart) {
        WC()->cart->maybe_set_cart_cookies();
    }
    
    // Force session to be written to database immediately
    if (method_exists(WC()->session, 'save_data')) {
        // Some versions have a force parameter
        try {
            WC()->session->save_data(true);
        } catch (Exception $e) {
            WC()->session->save_data();
        }
    }
}

/**
 * Hook into WordPress/WooCommerce to prevent session issues
 * Add this to your plugin initialization
 */
public function init_session_hooks() {
    // Prevent session cleanup during AJAX requests
    add_action('wp_ajax_add_classroom_to_cart', [$this, 'prevent_session_cleanup'], 5);
    add_action('wp_ajax_remove_classroom_from_cart', [$this, 'prevent_session_cleanup'], 5);
    add_action('wp_ajax_nopriv_add_classroom_to_cart', [$this, 'prevent_session_cleanup'], 5);
    add_action('wp_ajax_nopriv_remove_classroom_from_cart', [$this, 'prevent_session_cleanup'], 5);
    
    // Extend session lifetime
    add_filter('wc_session_expiring', function($expiring) {
        return $expiring + (2 * HOUR_IN_SECONDS);
    });
    
    // Ensure session is maintained after cart updates
    add_action('woocommerce_cart_updated', [$this, 'maintain_session_after_cart_update']);
}

/**
 * Prevent session cleanup during our AJAX operations
 */
public function prevent_session_cleanup() {
    remove_action('woocommerce_cleanup_sessions', 'wc_cleanup_sessions');
    
    // Ensure WooCommerce session is active
    if (WC()->session && !WC()->session->get_customer_id()) {
        WC()->session->set_customer_id(WC()->session->generate_customer_id());
    }
}

/**
 * Maintain session after cart updates
 */
public function maintain_session_after_cart_update() {
    if (WC()->session && (wp_doing_ajax() || is_admin())) {
        WC()->session->set('cart_updated', time());
        WC()->session->save_data();
    }
}



        /**
         * Get current cart classrooms
         *
         * @since V2
         * @access public
         */
        public function handle_get_cart_classrooms() {
            // Allow this function to work without strict nonce verification for initial load
            // But still validate if nonce is provided
            if (isset($_POST['nonce']) && !empty($_POST['nonce'])) {
                if (!wp_verify_nonce($_POST['nonce'], 'classroom_nonce')) {
                    wp_send_json_error(['message' => __('Security check failed', 'bzw-membership-coupon')]);
                }
            } else if (isset($_POST['security']) && !empty($_POST['security'])) {
                if (!wp_verify_nonce($_POST['security'], 'update-order-review')) {
                    wp_send_json_error(['message' => __('Security check failed', 'bzw-membership-coupon')]);
                }
            }
            
            $cart_contents = WC()->cart->get_cart();
            $classrooms = array();
            
            foreach ($cart_contents as $cart_item_key => $cart_item) {
                $classrooms[] = array(
                    'cart_key' => $cart_item_key,
                    'product_id' => $cart_item['product_id'],
                    'quantity' => $cart_item['quantity'],
                    'name' => 'Classroom ' . (count($classrooms) + 1)
                );
            }
            
            wp_send_json_success([
                'classrooms' => $classrooms,
                'cart_count' => WC()->cart->get_cart_contents_count()
            ]);
        }

        /**
         * Clear all classrooms from cart
         *
         * @since V2
         * @access public
         */
        public function handle_clear_cart_classrooms() {
            WC()->cart->empty_cart();
            wp_send_json_success([
                'message' => __('All classrooms cleared', 'bzw-membership-coupon')
            ]);
        }

        /**
         * Display classroom name in cart
         *
         * @since V2
         * @access public
         * @return Array
         */
        public function display_classroom_name_in_cart($item_data, $cart_item) {
            // Check if the product is a classroom (you can add more conditions if needed)
            if (isset($cart_item['data']) && $cart_item['data'] instanceof WC_Product) {
                $product = $cart_item['data'];
                
                // Get the classroom names from the cart item data
                if (isset($cart_item['classroom_names']) && is_array($cart_item['classroom_names'])) {
                    $classroom_names = $cart_item['classroom_names'];
                    
                    // Display each classroom name
                    foreach ($classroom_names as $classroom_name) {
                        $item_data[] = array(
                            'name' => __('Classroom', 'bzw-membership-coupon'),
                            'value' => esc_html($classroom_name),
                        );
                    }
                }
            }
            
            return $item_data;
        }

        /**
         * Ensure WooCommerce session is available before classroom AJAX operations
         *
         * @since V2
         * @access public
         */
        public function ensure_session_before_classroom_ajax() {
            if (!class_exists('WooCommerce')) {
                return;
            }
            
            // Ensure WooCommerce session is initialized
            if (!WC()->session->has_session()) {
                WC()->session->set_customer_session_cookie(true);
            }
            
            // Initialize cart if needed
            if (!did_action('woocommerce_cart_loaded_from_session')) {
                WC()->cart->get_cart();
            }
        }

    }


}
/**
 * End bzw_membership_coupon Main Class
 */


