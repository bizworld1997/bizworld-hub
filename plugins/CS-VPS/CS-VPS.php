<?php

/*
    Plugin Name: Woocommerce passerelle de paiement PAYZONE
    Plugin URI: payzone.ma
    Description: Passerelle de paiement PAYZONE pour woocommerce
    Version: 1.0
   
*/
if ( ! defined( "ABSPATH" ) )
    exit;

add_action("plugins_loaded", "woocommerce_payzone_init", 0);
define( "PAYZONE_PATH", WP_PLUGIN_URL."/payzone" );
define( "PAYZONE_PATH_ABSPATH", dirname(__FILE__));
 /*
 * Ajouter la passerelle payzone à woocommerce
 */
// require_once(dirname(__FILE__) . "/includes/LaunchPaywall.php");

function woocommerce_payzone_init(){

    if(!class_exists("WC_Payment_Gateway")) return;

    class WC_Payzone extends WC_Payment_Gateway{
        
        private $merchantAccount;
        private $paywallSecretKey;
        private $paywallNotificationKey;
        private $paywallUrl;
        private $notificationKey;
        private $home_url;
        private $relay_response_url;
        private $_api;
        private $msg;
        private $headers;


          /** @var boolean Whether or not logging is enabled */
            public static $log_enabled = true;

            /** @var WC_Logger Logger instance */
            public static $log = false;

        public function __construct(){

            $this->id = "payzone";
            // $this->method_title = "PAYZONE";
            $this->has_fields = false;
            $this->method_title = __('Payzone', 'payzone');
            $this->method_description = '';

			$this->init_settings();
			
            // Load the form fields.
            $this->init_form_fields();

            // Load the settings.

            $this->enabled = $this->settings["enabled"];
            $this->title = $this->get_option('title');
            $this->merchantAccount = $this->get_option('merchantAccount');
            $this->paywallSecretKey = $this->get_option('paywallSecretKey');
            $this->paywallUrl = $this->get_option('paywallUrl');
            $this->notificationKey = $this->get_option('notificationKey');
            $this->description = $this->get_option('description');
            $this->home_url = is_ssl() ? home_url('/', 'https') : home_url('/');
            $this->relay_response_url = add_query_arg('wc-api', 'WC_Payzone', $this->home_url);
            $this->_api = null;

            add_action('woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));
            
            add_action("woocommerce_receipt_payzone", array(&$this, "receipt_page"));

            if (!$this->is_valid_for_use()) {
                $this->enabled = 'no';
            } else {
                add_action('woocommerce_api_wc_payzone', array($this, 'handle_callback'));
            }
                 
        }

                /**
         * Check if iframe mode is on
         *
         * @return bool
         */
        public function is_iframe_on() {
            // We allow to use the gateway from any where
            if ($this->get_option('iframe_mode') == 'yes') {
            return true;
            }
            return false;
        }

        public function admin_options() {

            if ($this->is_valid_for_use()) {
              parent::admin_options();
            } else {
              ?>
                    <div class="inline error">
                    <p>
                    <strong><?php _e( 'Gateway Disabled', 'payzone' ); ?></strong>: <?php _e( 'Payzone does not support your store currency / country', 'payzone' ); ?></p>
                    </div>
                    <?php
                        }
        }
        public function is_valid_for_use() {
            // We allow to use the gateway from any where
            return true;
        }

        public function init_form_fields(){

            $this->form_fields = array(
    
                'enabled' => array(
                    'title' => __('Enable/Disable', 'payzone'),
                    'type' => 'checkbox',
                    'label' => __('Enable PAYZONE.', 'payzone'),
                    'default' => 'yes'
                ),
    
                'merchantAccount' => array(
                    'title' => __('Merchant Account', 'payzone'),
                    'type' => 'text',
                    'description' => __('Your merchant account', 'payzone'), /**/
                    'default' => '' /**/
                ),
    
                'paywallSecretKey' => array(
                    'title' => __('Paywall Secret Key', 'payzone'),
                    'type' => 'text',
                    'description' => __('The secret key associated with your merchant account', 'payzone'), /**/
                    'default' => '' /**/
        
                ),

                'notificationKey' => array(
                    'title' => __('Paywall Notification Key', 'payzone'),
                    'type' => 'text',
                    'description' => __('The notification key associated with your merchant account', 'payzone'), /**/
                    'default' => '' /**/
        
                ),
    
                'paywallUrl' => array(
                    'title' => __('Paywall Url', 'payzone'),
                    'type' => 'text',
                    'description' => __('The paywall url associated with your merchant account', 'payzone'), /**/
                    'default' => '' /**/
                ),
    
                'pay_button' => array(/**/
                    'title' => __('Pay Button', 'payzone'), /**/
                    'type' => 'text', /**/
                    'description' => __('"Pay Button" text', 'payzone'), /**/
                    'default' => __('Proceed to Payment', 'payzone') /**/
                ),
                'title' => array(
                    'title' => __('Title', 'payzone'),
                    'type'=> 'text',
                    'description' => __('This controls the visible title during the payment process.', 'payzone'),
                    'default' => __('Payment Via PAYZONE', 'payzone')
                ),
                'description' => array(/**/
                    'title' => __('Description', 'payzone'), /**/
                    'type' => 'text', /**/
                    'desc_tip' => true, /**/
                    'description' => __('This controls the description the user sees during checkout.', 'payzone'), /**/
                    'default' => __('Pay via Payzone: you can pay with your credit / debit card', 'payzone') /**/
                ),
            );
    
        }


         /**
         * Logging method
         *
         * @param string $message
         */
        public static function log($message) {
            if (self::$log_enabled) {
            if (empty(self::$log)) {
                self::$log = new WC_Logger();
            }
            self::$log->add('Payzone', $message);
            }
        }

        /**
         * get_icon function.
         *
         * @return string
         */
        public function get_icon() {
            $icon_html = '<img src="' . plugins_url( 'kwf-payement.png',__FILE__) . '"style="max-height: 20px; margin-left: 30px;" alt="Payment Gateway">';
    

            return apply_filters('woocommerce_gateway_icon', $icon_html, $this->id);
        }


         /**
         * @param int $order_id
         * @return array
         */
        public function process_payment($order_id){
            global $woocommerce;
            $order = new WC_Order( $order_id );
            return array("result" => "success", "redirect" => $order->get_checkout_payment_url(true));
        }

        /**
        * @param $order_id
        */
        public function receipt_page($order_id){
            $this->init_api($order_id);
            $data =$this->init_api($order_id);
            $signature = $data["signature"];
            $json_payload = $data["json_payload"];
            ?>
                <style>
                    body{
                        display: none !important;
                    }
                </style>
               
                <head>
                    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
                    <title>Payzone Payment Wall Integration Example</title>
                </head>
                <body>
                    <form id="openPaywall" action= "https://payment.payzone.ma/pwthree/launch" method="POST">
                        <input type="hidden" name="payload" value='<?php echo $json_payload; ?>'> />
                        <input type="hidden" name="signature" value='<?php echo $signature; ?>' > />
                    </form>
                
                    <script type="text/javascript" >
                        document.getElementById("openPaywall").submit();
                    </script>
                </body>
         
            <?php
            add_action("the_content", array(&$this, "showMessage"));
        }
       
        /**
         * @return LaunchPaywall|null
         */
        protected function init_api($order_id)
        {
            $order = new WC_Order($order_id);
          
            $payload = array(
                'merchantAccount'      => $this->merchantAccount,
                'timestamp'       => time(),
                'skin'        => 'vps-1-vue',
                // Customer parameters
                'customerId'      => time(),
                'customerCountry' => 'MA',	
                'customerEmail'   => $order->get_billing_email(),
                'customerLocale' => 'en_US',
                //'skipConfirmationPage' => true,	        
                // Charge parameters
                'chargeId'        => time(),
                'orderId'         => $order->get_order_number(),				
                'price'           => $order->get_total(),
                'currency'        => $order->get_currency(),
                'description'     => $order->get_total() . ' '. $order->get_currency(),
                'mode' => 'DEEP_LINK',					
                'paymentMethod' => 'CREDIT_CARD',		
                'showPaymentProfiles' => 'true',	
                'callbackUrl' => WC()->api_request_url('WC_Payzone'),

                'flowCompletionUrl' =>$this->relay_response_url.'&order_id='.$order_id//Optional
              );
              $json_payload = json_encode($payload);
              $signature    = hash('sha256', $this->paywallSecretKey . $json_payload);
              return array('json_payload'=>$json_payload,'signature'=>$signature);
        }

        public function handle_callback()
        {
            $input = file_get_contents('php://input');
            $signature = hash_hmac('sha256', $input, htmlspecialchars_decode($this->notificationKey));
            
            if (strcasecmp($signature, $_SERVER["HTTP_X_CALLBACK_SIGNATURE"]) === 0)
            {
                $input_array = json_decode($input, true);
                $order_id = $input_array['orderId'];
                $order = wc_get_order($order_id);
                
                if ($input_array['status'] == 'CHARGED'){
                    $transaction_data = null;
                    
                    foreach ($input_array['transactions'] as $transaction){
                        if ($transaction['state'] == 'APPROVED'){
                            $transaction_data = $transaction;
                        }
                    }
                    
                    if ($transaction_data['state'] === "APPROVED" && $transaction_data['resultCode'] === 0) {
                        $message = "Successful transaction";
                        $this->payment_complete($order, $order_id, $message, 'payzone');
                        $order->update_status('completed', "updated");
                        
                        // Redirect to the thank you page after a delay (5 seconds in this example)
                        echo '<script>setTimeout(function() { window.location.href = "' . $order->get_checkout_order_received_url() . '"; }, 5000);</script>';
                        
                        header("HTTP/1.1 200 OK");
                    }
                }
            } else {
                $order_id = $_GET['order_id'];
                $order = wc_get_order($order_id);
                $order_json = json_decode($order, true);
                
                if ($order_json["status"] === "completed"){
                    $this->redirect_to($order->get_checkout_order_received_url());
                    header("HTTP/1.1 200 OK");
                }
                
                $this->log("Error: Redirect received an incorrect order id from " . $_SERVER["REMOTE_ADDR"]);
                $this->redirect_to(wc_get_checkout_url());
                header('HTTP/1.1 200 OK');
            }
        }
        
        
  
        
         /**
         * @param $content
         * @return string
         */
        public function showMessage($content){
            return '<div class="box "'.$this->msg["class"].'-box">'.$this->msg["message"].'</div>'.$content;
        }
        // public function get_headers() {
        //     return $this->headers;
        // }

          /**
         * Complete order, add transaction ID and note
         *
         * @param WC_Order $order
         * @param string $txn_id
         * @param string $note
         */
        protected function payment_complete($order, $txn_id = '', $note = '') {
            $order->add_order_note($note);
            $order->payment_complete($txn_id);
        }



        public function redirect_to($redirect_url) {
            // Clean
            @ob_clean();
      
            // Header
            header('HTTP/1.1 200 OK');

            
      
            echo "<script>window.parent.location.href='" . $redirect_url . "';</script>";
            
            exit;
        }

    }

       /*
     * Ajouter la passerelle payzoneCS à woocommerce
     */
    function woocommerce_add_payzone_gateway($methods) {
        $methods[] = "WC_Payzone";
        return $methods;
    }

    add_filter("woocommerce_payment_gateways", "woocommerce_add_payzone_gateway" );

}