<?php
// Prevent direct access to the file
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Function to handle AJAX request
function handle_get_school_data() {
	// Verify the nonce for security
	check_ajax_referer( 'custom_nonce', 'nonce' );

	// get school ID from the request, then get school language, and based on the language, get the product information
	$school    = $_POST['school'];
	$school_id = explode( "_", $school )[0];

	global $wpdb;
	$prefix = $wpdb->prefix;

	$query_language = "SELECT `meta_value` FROM {$prefix}bp_groups_groupmeta WHERE `group_id` = '{$school_id}' AND `meta_key` = 'ecole_lang' LIMIT 1";
	$language       = $wpdb->get_results( $query_language )[0]->meta_value;

	$product       = get_product_by_sku( "license-" . "$language" );
	$product_price = $product->get_price();
	$product_name  = $product->get_name();

	$response = array(
		'product_name'  => $product_name,
		'product_price' => $product_price,
	);

	wp_send_json_success( $response );
	wp_die();
}


function get_product_by_sku( $sku ) {
	// Load WC_Product_Query class
	if ( ! class_exists( 'WC_Product_Query' ) ) {
		return false;
	}

	// Arguments for the query
	$args = array(
		'limit' => 1,
		'sku'   => $sku,
	);

	// Create a new instance of WC_Product_Query
	$products_query = new WC_Product_Query( $args );

	// Get the products
	$products = $products_query->get_products();

	// Check if any products were found
	if ( ! empty( $products ) ) {
		return $products[0]; // Return the first product found
	} else {
		return false; // Return false if no product found
	}
}
function add_cc_to_woocommerce_emails( $headers, $email_id, $order ) {
    if ( ! is_a( $order, 'WC_Order' ) ) {
        return $headers;
    }

    // Check for the specific email type where you want to add CC
    if ( 'customer_completed_order' === $email_id ) {
        // Add the client's email to the CC field
        $headers .= 'CC: ' . sanitize_email( $_POST['email'] ) . "\r\n";
    }

    return $headers;
}
add_filter( 'woocommerce_email_headers', 'add_cc_to_woocommerce_emails', 10, 3 );

function place_order( $product_id, $coupon_code ) {
    // Load WooCommerce Order class
    if ( ! class_exists( 'WC_Order' ) ) {
        return false;
    }

    // Get the current user
    $user_id = get_current_user_id();
    $user    = get_userdata( $user_id );

    // Create a new instance of WC_Order
    $order = wc_create_order( array( 'customer_id' => $user_id ) );

    // Add the product to the order
    $order->add_product( wc_get_product( $product_id ), 1 ); // second parameter is quantity

    // Apply the coupon code
    $order->apply_coupon( $coupon_code );

    // Calculate totals
    $order->calculate_totals();

    // Set order status to 'completed' and save
    $order->update_status( 'completed' );

    return $order; // Return the order object
}

/**
 * NOT USED
 * It will show the order details in the current page and print the coupons if needed
 *
 * @param $order_id
 *
 * @return void
 */
function show_success_page_and_print_coupons( $order_id ) {

	// Trigger the success message
	do_action( 'kwf_thankyou', $order_id );

	// Get the success message
	$success_message = apply_filters( 'kwf_coupon_print', '', $order_id );

	// Print the PDF coupon if needed
	$pdf_coupon = apply_filters( 'kwf_pdf_coupon_print', '', $order_id );

	// Display the success message
	echo '<div class="success-message">';
	//echo $success_message;
	echo '</div>';

	// Display the PDF coupon if generated
	if ( $pdf_coupon ) {
		echo '<div class="pdf-coupon">';
		//echo $pdf_coupon;
		echo '</div>';
	}
}


function lib_seller_shortcode_content() {

	global $wpdb;
	$prefix          = $wpdb->prefix;
	
    $library_user_id = get_current_user_id();

	// registration year of the user
	$user_info         = get_userdata( $library_user_id )->user_registered;
	$registration_year = date( 'Y', strtotime( $user_info ) );
	$selected_year     = date( 'Y' );
	$selected_month    = date( 'm' );



	// if the form is submitted
	if ( isset( $_POST['fullName'] ) && isset( $_POST['phoneNumber'] ) && isset( $_POST['email'] ) && isset( $_POST['schoolName'] ) ) {
		$fullName     = sanitize_text_field( $_POST['fullName'] );
		$phoneNumber  = sanitize_text_field( $_POST['phoneNumber'] );
		$email        = sanitize_email( $_POST['email'] );
		$schoolIdName = sanitize_text_field( $_POST['schoolName'] );
		$schoolIdName = explode( "_", $schoolIdName );
		$schoolId     = $schoolIdName[0];
		$schoolName   = $schoolIdName[1];

		//  get the language of the selected school
		$query_language = "SELECT `meta_value` FROM {$prefix}bp_groups_groupmeta WHERE `group_id` = '{$schoolId}' AND `meta_key` = 'ecole_lang' LIMIT 1";
		$language       = $wpdb->get_results( $query_language )[0]->meta_value;

		// we need to get the current users meta-data and get coupon count from there
		$coupon = get_user_meta( $library_user_id, 'library_coupon_field', true );

		$product = get_product_by_sku( "license-" . "$language" );
		//$product = get_product_by_sku( "access-en" );

		$order     = place_order( $product->id, $coupon );
		$order_id  = $order->get_id();
		$order_key = $order->get_order_key();

		echo "<pre>";
		// if the oreder is placed successfully, we will save the order details in the database
		if ( $order_id ) {
			$query = "INSERT INTO {$prefix}library_coupon_orders (seller_id, order_no, customer_name, school_name, email, phone_number, date_of_purchase, price, license_type) VALUES ('{$library_user_id}', '{$order_id}', '{$fullName}', '{$schoolName}', '{$email}', '{$phoneNumber}', NOW(), '{$product->price}', '{$language}')";
			$wpdb->query( $query );

			// Display the success message and print the coupons in the current page
			//show_success_page_and_print_coupons( $order_id );

			echo "<h1>Order placed successfully</h1>";

			$order_complete_url = wc_get_endpoint_url( 'order-received', $order_id, wc_get_checkout_url() );
			$order_complete_url = add_query_arg( 'key', $order_key, $order_complete_url );

			// Redirect to the order complete page
			wp_redirect( $order_complete_url );
			exit;
		} else {
			echo "Order could not be placed";
		}
		echo "</pre>";

	}


	$result_school_id_name = [];
	$query_group_type_id   = "SELECT t.term_id FROM {$prefix}terms AS t INNER JOIN {$prefix}term_taxonomy AS tt ON t.term_id = tt.term_id WHERE tt.taxonomy IN ('bp_group_type') AND t.name IN ('kwf-ecole') LIMIT 1";
	$result_group_type_id  = $wpdb->get_results( $query_group_type_id );

	if ( $result_group_type_id ) {
		$group_type_id = $result_group_type_id[0]->term_id;

		$query_school_id_name = "SELECT DISTINCT g.id, g.name FROM {$prefix}bp_groups g WHERE g.id IN (SELECT object_id FROM {$prefix}term_relationships WHERE {$prefix}term_relationships.term_taxonomy_id IN ({$group_type_id}))";

		$result_school_id_name = $wpdb->get_results( $query_school_id_name );
	}

	// generally we are getting the results of the current month and year
    if (!current_user_can('manage_options')) {
        $query_orders = "SELECT * FROM {$prefix}library_coupon_orders WHERE seller_id = '{$library_user_id}' AND YEAR(date_of_purchase) = '{$selected_year}' AND MONTH(date_of_purchase) = '{$selected_month}'";
        $query_statistics = "SELECT license_type, COUNT(*) AS license_count, SUM(price) AS total_amount FROM {$prefix}library_coupon_orders WHERE seller_id = '{$library_user_id}' AND YEAR(date_of_purchase) = '{$selected_year}' AND MONTH(date_of_purchase) = '{$selected_month}' GROUP BY license_type";
    } else {
        // Admin should see all orders
        $query_orders = "SELECT * FROM {$prefix}library_coupon_orders WHERE YEAR(date_of_purchase) = '{$selected_year}' AND MONTH(date_of_purchase) = '{$selected_month}'";
        $query_statistics = "SELECT license_type, COUNT(*) AS license_count, SUM(price) AS total_amount FROM {$prefix}library_coupon_orders WHERE YEAR(date_of_purchase) = '{$selected_year}' AND MONTH(date_of_purchase) = '{$selected_month}' GROUP BY license_type";
    }
	
	// if the url has Year and Month query parameters, we will filter the orders based on that
	if ( isset( $_GET['year'] ) && isset( $_GET['month'] ) ) {
		$selected_year  = sanitize_text_field( $_GET['year'] );
		$selected_month = sanitize_text_field( $_GET['month'] );

		$where_conditions = [ "seller_id = '{$library_user_id}'" ];
		$group_by         = "GROUP BY license_type";

		if ( $selected_year !== 'all' ) {
			$where_conditions[] = "YEAR(date_of_purchase) = '{$selected_year}'";
		}
		if ( $selected_month !== 'all' ) {
			$where_conditions[] = "MONTH(date_of_purchase) = '{$selected_month}'";
		}

		$where_clause = implode( ' AND ', $where_conditions );

		$query_orders     = "SELECT * FROM {$prefix}library_coupon_orders WHERE {$where_clause}";
		$query_statistics = "SELECT license_type, COUNT(*) AS license_count, SUM(price) AS total_amount FROM {$prefix}library_coupon_orders WHERE {$where_clause} {$group_by}";
	}

	// get the orders data
	$result_orders = $wpdb->get_results( $query_orders );

	// get statistics data
	$result_statistics = $wpdb->get_results( $query_statistics );


	
	$en_license_count  = isset( $result_statistics[0]->license_count ) ? $result_statistics[0]->license_count : 0;
	$fr_license_count  = isset( $result_statistics[1]->license_count ) ? $result_statistics[1]->license_count : 0;
	$en_total          = isset( $result_statistics[0]->total_amount ) ? $result_statistics[0]->total_amount : 0;
	$fr_total          = isset( $result_statistics[1]->total_amount ) ? $result_statistics[1]->total_amount : 0;
	$sub_total         = $en_total + $fr_total;
	$due_amount        = $sub_total * 0.9;
	?>
    <div class="custom-content">
        <!-- Popup Modal -->
        <div id="customPopup" class="custom-popup">
            <div class="custom-popup-content">
                <span class="custom-popup-close">&times;</span>
                <h2>User Information Form</h2>
                <form method="post" id="userInformationForm" action="">
                    <label for="schoolName">School Name:</label>
                    <select id="schoolName" name="schoolName" required>
                        <option value="">Select a school</option>
						<?php
						if ( $result_school_id_name ) {
							foreach ( $result_school_id_name as $school ) {
								?>
                                <option value="<?php echo $school->id . '_' . $school->name; ?>"><?php echo $school->name; ?></option>
								<?php
							}
						} else {
							?>
                            <option value="">No schools found</option>
							<?php
						}
						?>
                    </select>
                    <div id="couponProductInfo">
                        <div id="lib-seller-school-data-spinner" style="display: none;">
                            <img src="<?php echo admin_url( 'images/spinner.gif' ); ?>" alt="Loading..."
                                 style="width: 20px;">
                        </div>
                        <div id="coupon-product-success" class="mb-0">
                            <h3 id="coupon-product-name" class="mb-0"></h3>
                            <h3 class="mb-0"><span id="coupon-product-price"></span> DH</h3>
                        </div>
                        <h1 id="coupon-product-error" class="mb-0"></h1>
                    </div>


                    <label for="fullName">Full Name:</label>
                    <input type="text" id="fullName" name="fullName" required>

                    <label for="phoneNumber">Phone Number:</label>
                    <input type="tel" id="phoneNumber" name="phoneNumber" required>

                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" required>

                    <div class="library-coupon-checkbox">
                        <input type="checkbox" id="confirmCheckbox" name="confirmCheckbox" required>
                        <label for="confirmCheckbox">I understand that creating this license is a final action and
                            cannot be undone. I'm sure I want to proceed.</label>
                    </div>

                    <button type="submit">Submit</button>
                </form>
            </div>
        </div>
        <div class="d-flex" style="justify-content: space-between; align-items: center;">
            <button id="popupButton">Create New License</button>

            <div class="library-order-filter-wrapper d-flex">
                <form id="filterForm" method="get" action="">
                    <div style="margin-left: 20px;">
                        <label for="monthSelector"></label>
                        <select id="monthSelector" name="month">
                            <option value="all" <?php selected( $selected_month, 'all' ); ?>>All</option>
                            <option value="01" <?php selected( $selected_month, '01' ); ?>>January</option>
                            <option value="02" <?php selected( $selected_month, '02' ); ?>>February</option>
                            <option value="03" <?php selected( $selected_month, '03' ); ?>>March</option>
                            <option value="04" <?php selected( $selected_month, '04' ); ?>>April</option>
                            <option value="05" <?php selected( $selected_month, '05' ); ?>>May</option>
                            <option value="06" <?php selected( $selected_month, '06' ); ?>>June</option>
                            <option value="07" <?php selected( $selected_month, '07' ); ?>>July</option>
                            <option value="08" <?php selected( $selected_month, '08' ); ?>>August</option>
                            <option value="09" <?php selected( $selected_month, '09' ); ?>>September</option>
                            <option value="10" <?php selected( $selected_month, '10' ); ?>>October</option>
                            <option value="11" <?php selected( $selected_month, '11' ); ?>>November</option>
                            <option value="12" <?php selected( $selected_month, '12' ); ?>>December</option>
                        </select>
                    </div>
                    <div style="margin-left: 10px;">
                        <label for="yearSelector"></label>
                        <select id="yearSelector" name="year">
                            <!-- generate years from users registration year to current year -->
                            <option value="all" <?php selected( $selected_year, 'all' ); ?>>All</option>
							<?php
							for ( $i = $registration_year; $i <= date( 'Y' ); $i ++ ) {
								echo "<option value='$i' " . selected( $selected_year, $i, false ) . ">$i</option>";
							}
							?>
                        </select>
                    </div>
                    <div style="margin-left: 10px;">
                        <button type="submit" id="filterButton">
                            <span class="dashicons dashicons-filter"></span>
                        </button>
                    </div>
                </form>
            </div>


        </div>


		<div class="my-3">
    <div class="stat-cards">
        <div>
            <h1><?= $en_license_count; ?></h1>
            <p>Number of English License</p>
        </div>
        <div>
            <h1><?= $fr_license_count; ?></h1>
            <p>Number of French License</p>
        </div>
        <div>
            <h1><?= $sub_total.' '; ?><small>DH</small></h1>
            <p>Total Amount</p>
        </div>
        <div>
            <h1><?= $due_amount.' '; ?><small>DH</small></h1>
            <p>Amount Due</p>
        </div>
    </div>
</div>



        <div>
            <table class="display" id="library-sold-stat-table">
                <thead>
				<tr style="background: lightgray !important;">
                    <th>Name</th>
                    <th>School Name</th>
                    <th>Email</th>
                    <th>Phone Number</th>
                    <th>Date of Purchase</th>
                </tr>
                </thead>
                <tbody>
				<?php
				if ( $result_orders ) {
					foreach ( $result_orders as $order ) {
						?>
                        <tr>
                            <td><?php echo $order->customer_name; ?></td>
                            <td><?php echo $order->school_name; ?></td>
                            <td><?php echo $order->email; ?></td>
                            <td><?php echo $order->phone_number; ?></td>
                            <td><?php echo $order->date_of_purchase; ?></td>
                        </tr>
						<?php
					}
				} else {
					?>
                    <tr>
                        <td colspan="5">No orders found</td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>
					<?php
				}
				?>
                </tbody>
            </table>
        </div>

<?php
        
        if (current_user_can('manage_options')) {
            ?>
            <h2>Admin Section: Edit Client Emails and Resend Emails</h2>
            <table id="admin-client-table" class="display">
                <thead>
                    <tr>
                        
                        <th>Seller Name</th>
                        <th>Client Name</th>
                        <th>Client Email</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                // Query to join library_coupon_orders with wp_users
                $query = "
                    SELECT o.order_no, o.seller_id, o.customer_name, o.email, u.display_name as seller_username
                    FROM {$prefix}library_coupon_orders o
                    LEFT JOIN {$wpdb->users} u ON o.seller_id = u.ID
                ";
                $orders = $wpdb->get_results($query);
                
                foreach ($orders as $order) {
                    ?>
                    <tr>
                       
                        <td><?php echo esc_html($order->seller_username); ?></td>
                        <td><?php echo esc_html($order->customer_name); ?></td>
                        <td>
                            <input type="email" value="<?php echo esc_attr($order->email); ?>" id="email-<?php echo esc_attr($order->order_no); ?>">
                        </td>
                        <td>
                            <button onclick="updateClientEmail(<?php echo esc_js($order->order_no); ?>)">Update Email</button>
                            <button onclick="resendEmail(<?php echo esc_js($order->order_no); ?>)">Resend Email</button>
                        </td>
                    </tr>
                    <?php
                }
                ?>
                </tbody>
            </table>
            <?php
        }
        
    ?>
    <script type="text/javascript">
    function updateClientEmail(orderId) {
        var email = document.getElementById('email-' + orderId).value;
        var data = {
            'action': 'update_client_email',
            'order_id': orderId,
            'email': email,
            'nonce': '<?php echo wp_create_nonce('custom_nonce'); ?>'
        };
    
        jQuery.post('<?php echo admin_url('admin-ajax.php'); ?>', data, function(response) {
            alert(response.data);
        });
    }
    
    function resendEmail(orderId) {

        var email = document.getElementById('email-' + orderId).value;
        var data = {
            'action': 'resend_woocommerce_email',
            'order_id': orderId,
            'email': email,
            'nonce': '<?php echo wp_create_nonce('custom_nonce'); ?>'
        };
    
        jQuery.post('<?php echo admin_url('admin-ajax.php'); ?>', data, function(response) {
            alert(response.data);
        });
    }
    
    jQuery(document).ready(function($) {
        $('#admin-client-table').DataTable({
            "paging": true,
            "searching": true,
            "ordering": true,
            "info": true
        });
    });
    </script>
    
    <!-- Include DataTables CSS and JS -->
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.11.3/css/jquery.dataTables.min.css">
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/1.11.3/js/jquery.dataTables.min.js"></script>
    

    </div>
	<?php
}

function lib_manager_shortcode_content() {
    global $blog_id, $wpdb;
    $prefix = $wpdb->prefix;
    $current_user_id = get_current_user_id();

    if (isset($_POST['libraryName']) && isset($_POST['email']) && isset($_POST['password']) && isset($_POST['phoneNumber']) && isset($_POST['commission']) && isset($_POST['address']) && isset($_POST['city']) && isset($_POST['google_map_link'])) {
        $libraryName = sanitize_text_field($_POST['libraryName']);
        $email = sanitize_email($_POST['email']);
        $password = sanitize_text_field($_POST['password']);
        $phoneNumber = sanitize_text_field($_POST['phoneNumber']);
        $commission = floatval($_POST['commission']);
        $address = sanitize_text_field($_POST['address']);
        $city = sanitize_text_field($_POST['city']);
        $googleMapLink = esc_url_raw($_POST['google_map_link']);
    
        $user_id = wp_create_user($email, $password, $email);
    
        $user_lang = $wpdb->get_blog_prefix($blog_id) . 'lang';
    
        if (!is_wp_error($user_id)) {
            wp_update_user(array(
                'ID' => $user_id,
                'role' => 'library'
            ));
    
            update_user_meta($user_id, 'first_name', $libraryName);
            update_user_meta($user_id, 'phone_number', $phoneNumber);
            update_user_meta($user_id, 'commission', $commission);
            update_user_meta($user_id, 'address', $address);
            update_user_meta($user_id, 'city', $city);
            update_user_meta($user_id, 'google_map_link', $googleMapLink);
            update_user_meta($user_id, 'created_by', $current_user_id);
            update_user_meta($user_id, $user_lang, 'bi');
        } else {
            echo "Error creating user: " . $user_id->get_error_message();
        }
    }
    
    
    if (isset($_GET['delete']) && !empty($_GET['delete'])) {
        $delete_user_id = intval($_GET['delete']);
        wp_delete_user($delete_user_id);
    }
    
    if (isset($_POST['edit_commission_user_id']) && isset($_POST['new_commission'])) {
        $edit_user_id = intval($_POST['edit_commission_user_id']);
        $new_commission = floatval($_POST['new_commission']);
        update_user_meta($edit_user_id, 'commission', $new_commission);
    }


    if (isset($_POST['edit_user_id'])) {
        $edit_user_id = intval($_POST['edit_user_id']);
        $new_library_name = sanitize_text_field($_POST['edit_library_name']);
        $new_email = sanitize_email($_POST['edit_email']);
        $new_phone_number = sanitize_text_field($_POST['edit_phone_number']);
        $new_commission = floatval($_POST['edit_commission']);
        $new_address = sanitize_text_field($_POST['edit_address']);
        $new_city = sanitize_text_field($_POST['edit_city']);
        $new_google_map_link = esc_url_raw($_POST['edit_google_map_link']);
    
        // Update user email if it has changed
        if ($new_email !== get_userdata($edit_user_id)->user_email) {
            wp_update_user(array('ID' => $edit_user_id, 'user_email' => $new_email));
        }
    
        // Update user meta fields
        update_user_meta($edit_user_id, 'first_name', $new_library_name);
        update_user_meta($edit_user_id, 'phone_number', $new_phone_number);
        update_user_meta($edit_user_id, 'commission', $new_commission);
        update_user_meta($edit_user_id, 'address', $new_address);
        update_user_meta($edit_user_id, 'city', $new_city);
        update_user_meta($edit_user_id, 'google_map_link', $new_google_map_link);
    }
    
    
    $selected_user_id = isset($_GET['user']) ? intval($_GET['user']) : 'all';
    $selected_year = isset($_GET['year']) ? intval($_GET['year']) : 'all';
    $selected_month = isset($_GET['month']) ? intval($_GET['month']) : 'all';
    $selected_library_id = isset($_GET['library_id']) ? intval($_GET['library_id']) : 'all';

    $user_condition = $selected_user_id !== 'all' ? $wpdb->prepare("AND m1.meta_value = %d", $selected_user_id) : "";
    $query = $wpdb->prepare(
        "SELECT u.ID, u.user_email, 
        (SELECT meta_value FROM {$wpdb->usermeta} WHERE user_id = u.ID AND meta_key = 'first_name') as first_name,
        (SELECT meta_value FROM {$wpdb->usermeta} WHERE user_id = u.ID AND meta_key = 'phone_number') as phone_number,
        (SELECT meta_value FROM {$wpdb->usermeta} WHERE user_id = u.ID AND meta_key = 'commission') as commission,
        (SELECT meta_value FROM {$wpdb->usermeta} WHERE user_id = u.ID AND meta_key = 'address') as address,
        (SELECT meta_value FROM {$wpdb->usermeta} WHERE user_id = u.ID AND meta_key = 'city') as city,
        (SELECT meta_value FROM {$wpdb->usermeta} WHERE user_id = u.ID AND meta_key = 'google_map_link') as google_map_link
        FROM {$wpdb->users} u
        INNER JOIN {$wpdb->usermeta} m1 ON u.ID = m1.user_id AND m1.meta_key = 'created_by' AND m1.meta_value = %d {$user_condition}",
        $current_user_id
    );
    
    $libraries = $wpdb->get_results($query);

    $all_users_query = "SELECT DISTINCT meta_value as user_id FROM {$wpdb->usermeta} WHERE meta_key = 'created_by' AND meta_value != 0";
    $all_users = $wpdb->get_results($all_users_query);

    ?>

    <div class="library-manager-content">
    
    <style>

        /* The Modal (background) */
        .modal {
            display: none; /* Hidden by default */
            position: fixed; /* Stay in place */
            z-index: 1; /* Sit on top */
            left: 0;
            top: 0;
            width: 100%; /* Full width */
            height: 100%; /* Full height */
            overflow: auto; /* Enable scroll if needed */
            background-color: rgb(0,0,0); /* Fallback color */
            background-color: rgba(0,0,0,0.4); /* Black w/ opacity */
        }

        /* Modal Content/Box */
        .modal-content {
            background-color: #fefefe;
            margin: 15% auto; /* 15% from the top and centered */
            padding: 20px;
            border: 1px solid #888;
            width: 40%; /* Could be more or less, depending on screen size */
        }

        /* The Close Button */
        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
        }

        .close:hover,
        .close:focus {
            color: black;
            text-decoration: none;
            cursor: pointer;
        }


        .form-container {
            display: flex;
            flex-direction: row;
            max-width: 500px;
            margin: 18px auto;
            padding: 20px;
            border: 1px solid #ccc;
            border-radius: 8px;
            background-color: #f9f9f9;
        }
        .form-label {
            margin-bottom: 5px;
            font-weight: bold;
        }
        .form-select {
         
            padding: 8px;
    font-size: 1rem;
    border-radius: 4px;
    border: 1px solid #ccc;
    width: 132px;
        }
        .form-button {
            padding: 10px;
            font-size: 1rem;
            border-radius: 4px;
            border: none;
            background-color: #007bff;
            color: white;
            cursor: pointer;
        }
        .form-button:hover {
            background-color: #0056b3;
        }


    </style>

    

    <!-- Trigger/Open The Modal -->
    <button id="createLibraryButton">Create Library</button>

    <!-- The Modal -->
    <div id="createLibraryModal" class="modal">

<!-- Modal content -->
<!-- Modal content -->
<div class="modal-content">
    <span class="close">&times;</span>
    <form method="post" id="createLibraryForm">
        <label for="libraryName">Library Name:</label>
        <input type="text" id="libraryName" name="libraryName" required>

        <label for="email">Email:</label>
        <input type="email" id="email" name="email" required>

        <label for="password">Password:</label>
        <input type="password" id="password" name="password" required>

        <label for="phoneNumber">Phone Number:</label>
        <input type="tel" id="phoneNumber" name="phoneNumber" required>

        <label for="commission">Commission:</label>
        <input type="number" step="0.01" id="commission" name="commission" required>

        <label for="address">Address:</label>
        <input type="text" id="address" name="address" required>
        
        <!-- New Fields -->
        <label for="city">City:</label>
        <input type="text" id="city" name="city" required>

        <label for="googleMapLink">Google Map Link:</label>
        <input type="url" id="googleMapLink" name="google_map_link" required>

        <button type="submit">Create Library</button>
    </form>
</div>


</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var modal = document.getElementById('createLibraryModal');
    var btn = document.getElementById('createLibraryButton');
    var span = document.getElementsByClassName('close')[0];

    btn.onclick = function() {
        modal.style.display = 'block';
    }

    span.onclick = function() {
        modal.style.display = 'none';
    }

    window.onclick = function(event) {
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    }

});


</script>

<h2>Manage Libraries</h2>
<form method="get" action="">
<label for="librarySelector">Select Library:</label>
<select id="librarySelector" style="width:150px;" name="library_id" onchange="this.form.submit()">
    <option value="all" <?php selected($selected_library_id, 'all'); ?>>All</option>
    <?php foreach ($libraries as $library): ?>
        <option value="<?php echo esc_attr($library->ID); ?>" <?php selected($selected_library_id, $library->ID); ?>><?php echo esc_html($library->first_name); ?></option>
    <?php endforeach; ?>
</select>
</form>

<div class="testclass">
<table class="display" id="library-manage-table">
<thead>
    <tr>
        <th>Library Name</th>
        <th>Email</th>
        <th>Phone Number</th>
        <th>Commission</th>
        <th>Address</th>
        <th>City</th>
        <th>Google Map Link</th>
        <th>Actions</th>
    </tr>
</thead>
<tbody>
    <?php
    if ($libraries) {
        foreach ($libraries as $library) {
            if ($selected_library_id == 'all' || $selected_library_id == $library->ID) {
                echo "<tr>
                    <form method='post' action='' style='display:inline-block;'>
                        <input type='hidden' name='edit_user_id' value='{$library->ID}'>
                        <td><input type='text' name='edit_library_name' value='" . esc_attr($library->first_name) . "' required></td>
                        <td><input type='email' name='edit_email' value='" . esc_attr($library->user_email) . "' required></td>
                        <td><input type='tel' name='edit_phone_number' value='" . esc_attr($library->phone_number) . "' required></td>
                        <td><input type='number' step='0.01' name='edit_commission' value='" . esc_attr($library->commission) . "' required></td>
                        <td><input type='text' name='edit_address' value='" . esc_attr($library->address) . "' required></td>
                        <td><input type='text' name='edit_city' value='" . esc_attr($library->city) . "' required></td>
                        <td><input type='url' name='edit_google_map_link' value='" . esc_attr($library->google_map_link) . "' required></td>
                        <td>
                            <button type='submit'>Update</button>
                            <a href='?delete={$library->ID}' onclick='return confirm(\"Are you sure you want to delete this library?\");'>Delete</a>
                        </td>
                    </form>
                </tr>";
            }
        }
    } else {
        echo "<tr>
            <td colspan='8'>No libraries found</td>
        </tr>";
    }
    ?>
</tbody>
</table>
</div>




<?php 

}


function display_libraries_shortcode() {
    global $wpdb;

     // Get all users with the "library manager" role
     $library_managers = get_users(array(
        'role__in' => array('libraries_manager', 'administrator'),
        'fields' => 'ID',
    ));

    if (empty($library_managers)) {
        return '<p>No library managers found.</p>';
    }

    // Convert array of user IDs to comma-separated string
    $library_managers_ids = implode(',', $library_managers);

    // Handle city filter
    $selected_city = isset($_GET['city']) ? sanitize_text_field($_GET['city']) : '';

    // Query to get distinct cities
    $cities_query = "
        SELECT DISTINCT (SELECT meta_value FROM {$wpdb->usermeta} WHERE user_id = u.ID AND meta_key = 'city') as city
        FROM {$wpdb->users} u
        INNER JOIN {$wpdb->usermeta} m1 ON u.ID = m1.user_id AND m1.meta_key = 'created_by'
        WHERE m1.meta_value IN ($library_managers_ids)
    ";
    $cities = $wpdb->get_col($cities_query);

    // Query to get all libraries created by "library manager" users, filtered by city if applicable
    $query = "
        SELECT u.ID, u.user_email, 
        (SELECT meta_value FROM {$wpdb->usermeta} WHERE user_id = u.ID AND meta_key = 'first_name') as first_name,
        (SELECT meta_value FROM {$wpdb->usermeta} WHERE user_id = u.ID AND meta_key = 'address') as address,
        (SELECT meta_value FROM {$wpdb->usermeta} WHERE user_id = u.ID AND meta_key = 'google_map_link') as google_map_link
        FROM {$wpdb->users} u
        INNER JOIN {$wpdb->usermeta} m1 ON u.ID = m1.user_id AND m1.meta_key = 'created_by' 
        WHERE m1.meta_value IN ($library_managers_ids)
    ";

    if ($selected_city) {
        $query .= $wpdb->prepare(" AND (SELECT meta_value FROM {$wpdb->usermeta} WHERE user_id = u.ID AND meta_key = 'city') = %s", $selected_city);
    }

    $libraries = $wpdb->get_results($query);

    ob_start();

// Display city filter dropdown
echo '<form method="get" action="" style="margin-bottom: 20px; display: flex; justify-content: center;">';
echo '<label for="city" style="margin-right: 10px; font-weight: bold;">Filter by city:</label>';
echo '<select name="city" id="city" onchange="this.form.submit();" style="padding: 8px; font-size: 16px;">';
echo '<option value="">Select City</option>';
foreach ($cities as $city) {
    $selected = ($selected_city === $city) ? 'selected' : '';
    echo "<option value='" . esc_attr($city) . "' $selected>" . esc_html($city) . "</option>";
}
echo '</select>';
echo '</form>';

    // Display libraries
    if ($libraries) {
        echo '<div class="library-list" style="display: flex; flex-wrap: wrap; gap: 20px;">'; // Use flexbox for layout
        foreach ($libraries as $library) {
            $username = esc_html($library->first_name);
            $city = esc_html($library->address);
            $googleMapLink = esc_url($library->google_map_link);

            echo "<li style='background-color: #f8f8f8;width:48%;border-radius: 10px;padding: 9px;display: flex;margin-bottom: 20px;'>";
            echo "<h2 style='margin: 10px; color: #333; font-size: 20px;'><strong>{$username}</strong></h2>";
            echo "<p style='color: #666; margin: 10px 0; font-size: 18px;'><strong>Address:</strong> {$city}</p>";
            echo "<a href='{$googleMapLink}' target='_blank' style='color: #ff5722; text-decoration: none;margin: 10px; font-size: 16px;'>Open in Google Maps</a>";
            echo "</li>";
        }
        echo '</div>';
    } else {
        echo '<p>No libraries found.</p>';
    }

    return ob_get_clean();
}
add_shortcode('display_libraries', 'display_libraries_shortcode');




function display_sales_statistics() {
    global $wpdb;

    // Get library prefix
    $prefix = $wpdb->prefix;
    
    // Retrieve current user ID
    $current_user_id = get_current_user_id();

    // Fetch library IDs created by the current user
    $library_ids = $wpdb->get_col($wpdb->prepare(
        "SELECT user_id FROM {$prefix}usermeta WHERE meta_key = 'created_by' AND meta_value = %d",
        $current_user_id
    ));

    if (empty($library_ids)) {
        $library_ids = [0]; // Ensure no libraries are selected if no matching libraries are found
    }

    // Fetch libraries created by the current user
    $libraries = get_users([
        'include' => $library_ids,
        'role' => 'library' // Adjust according to your role or method of fetching libraries
    ]);

    // Handle filters
    $selected_library_id = isset($_GET['library_id']) ? sanitize_text_field($_GET['library_id']) : 'all';
    $selected_month = isset($_GET['month']) ? sanitize_text_field($_GET['month']) : 'all';

    // Prepare library options for dropdown
    $library_options = '<option value="all">All Libraries</option>';
    foreach ($libraries as $library) {
        $library_options .= sprintf(
            '<option value="%d" %s>%s</option>',
            $library->ID,
            selected($selected_library_id, $library->ID, false),
            esc_html($library->first_name)
        );
    }
    ?>
    <h2>Sales Statistics</h2>
    <form method="get" action="" class="form-container">
        <label for="librarySelector" class="form-label">Library:</label>
        <select id="librarySelector" name="library_id" class="form-select">
            <?php echo $library_options; ?>
        </select>

        <label for="monthSelector" class="form-label">Month:</label>
        <select id="monthSelector" name="month" class="form-select">
            <option value="all">All Months</option>
            <?php for ($i = 1; $i <= 12; $i++): ?>
                <option value="<?= $i ?>" <?= selected($selected_month, $i) ?>><?= date('F', mktime(0, 0, 0, $i, 10)) ?></option>
            <?php endfor; ?>
        </select>

        <button type="submit" class="form-button">Filter</button>
    </form>
    <table class="display" id="library-sold-stat-table">
        <thead>
            <tr style="background: lightgray !important;">
                <th>Name</th>
                <th>School Name</th>
                <th>Email</th>
                <th>Phone Number</th>
                <th>Date of Purchase</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $sales_conditions = ["1=1"]; // Default condition to handle AND concatenation

            // Add condition for the current user
            $sales_conditions[] = $wpdb->prepare("o.seller_id IN (SELECT user_id FROM {$prefix}usermeta WHERE meta_key = 'created_by' AND meta_value = %d)", $current_user_id);

            if ($selected_library_id !== 'all') {
                $sales_conditions[] = $wpdb->prepare("o.seller_id = %d", $selected_library_id);
            }

            if ($selected_month !== 'all') {
                $sales_conditions[] = $wpdb->prepare("MONTH(o.date_of_purchase) = %d", $selected_month);
            }

            $sales_where_clause = implode(' AND ', $sales_conditions);
            $query_orders = "SELECT o.* FROM {$prefix}library_coupon_orders o WHERE {$sales_where_clause}";
            $result_orders = $wpdb->get_results($query_orders);

            if ($result_orders) {
                foreach ($result_orders as $order) {
                    echo "<tr>
                        <td>{$order->customer_name}</td>
                        <td>{$order->school_name}</td>
                        <td>{$order->email}</td>
                        <td>{$order->phone_number}</td>
                        <td>{$order->date_of_purchase}</td>
                    </tr>";
                }
            } 
            ?>
        </tbody>
    </table>
    <?php
}

function display_sales_overview() {
    global $wpdb;

    // Enqueue DataTables CSS and JS (if not already included in your theme/plugin)
    echo '<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">';
    echo '<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>';
    echo '<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>';

    // Get library prefix
    $prefix = $wpdb->prefix;
    
    // Retrieve current user ID
    $current_user_id = get_current_user_id();

    // Check if the current user is an admin
    $is_admin = current_user_can('administrator');

    // Fetch library IDs created by the current user or all libraries if admin
    if (!$is_admin) {
        $library_ids = $wpdb->get_col($wpdb->prepare(
            "SELECT user_id FROM {$prefix}usermeta WHERE meta_key = 'created_by' AND meta_value = %d",
            $current_user_id
        ));
    } else {
        $library_ids = $wpdb->get_col(
            "SELECT user_id FROM {$prefix}usermeta WHERE meta_key = 'created_by'"
        );
    }

    if (empty($library_ids)) {
        $library_ids = [0]; // Ensure no libraries are selected if no matching libraries are found
    }

    // Fetch libraries created by the current user or all libraries if admin
    $libraries = get_users([
        'include' => $library_ids,
        'role' => 'library' // Adjust according to your role or method of fetching libraries
    ]);

    // Handle filters
    $selected_library_id = isset($_GET['library_id']) ? sanitize_text_field($_GET['library_id']) : 'all';
    $selected_year = isset($_GET['year']) ? sanitize_text_field($_GET['year']) : 'all';
    $selected_month = isset($_GET['month']) ? sanitize_text_field($_GET['month']) : 'all';

    // Prepare library options for dropdown
    $library_options = '<option value="all">All Libraries</option>';
    foreach ($libraries as $library) {
        $library_options .= sprintf(
            '<option value="%d" %s>%s</option>',
            $library->ID,
            selected($selected_library_id, $library->ID, false),
            esc_html($library->first_name)
        );
    }
    ?>
    <h2>Sales Overview</h2>
    <form method="get" action="" class="form-container">
        <label for="librarySelector" class="form-label">Library:</label>
        <select id="librarySelector" name="library_id" class="form-select">
            <?php echo $library_options; ?>
        </select>

        <label for="monthSelector" class="form-label">Month:</label>
        <select id="monthSelector" name="month" class="form-select">
            <option value="all">All Months</option>
            <?php for ($i = 1; $i <= 12; $i++): ?>
                <option value="<?= $i ?>" <?= selected($selected_month, $i) ?>><?= date('F', mktime(0, 0, 0, $i, 10)) ?></option>
            <?php endfor; ?>
        </select>

        <button type="submit" class="form-button">Filter</button>
    </form>

    <table class="display" id="sales-overview-table" style="width:100%;">
        <thead>
            <tr style="background: lightgray !important;">
                <th>Library Name</th>
                <th>Number of Licenses (FR)</th>
                <th>Number of Licenses (EN)</th>
                <th>Total</th>
                <th>Amount Due</th>
            </tr>
        </thead>
        <tbody>
            <?php
            // Fetch and calculate sales data
            $sales_conditions = ["1=1"];

            // Add condition for the current user if not admin
            if (!$is_admin) {
                $sales_conditions[] = $wpdb->prepare("seller_id IN (SELECT user_id FROM {$prefix}usermeta WHERE meta_key = 'created_by' AND meta_value = %d)", $current_user_id);
            }

            if ($selected_library_id !== 'all') {
                $sales_conditions[] = $wpdb->prepare("seller_id = %d", $selected_library_id);
            }

            if ($selected_year !== 'all') {
                $sales_conditions[] = $wpdb->prepare("YEAR(date_of_purchase) = %d", $selected_year);
            }

            if ($selected_month !== 'all') {
                $sales_conditions[] = $wpdb->prepare("MONTH(date_of_purchase) = %d", $selected_month);
            }

            $sales_where_clause = implode(' AND ', $sales_conditions);
            $query_sales_data = "SELECT seller_id, license_type, COUNT(*) AS license_count, SUM(price) AS total_amount
                FROM {$prefix}library_coupon_orders
                WHERE {$sales_where_clause}
                GROUP BY seller_id, license_type";
            $result_sales_data = $wpdb->get_results($query_sales_data);

            // Prepare array to store sales data
            $library_sales = [];
            foreach ($result_sales_data as $sales) {
                if (!isset($library_sales[$sales->seller_id])) {
                    $library_user = get_userdata($sales->seller_id);
                    $commission_percentage = get_user_meta($sales->seller_id, 'commission', true) / 100;

                    $library_sales[$sales->seller_id] = [
                        'library_name' => $library_user->first_name,
                        'fr_count' => 0,
                        'en_count' => 0,
                        'total' => 0,
                        'amount_due' => 0,
                        'commission_percentage' => $commission_percentage
                    ];
                }

                if ($sales->license_type == 'fr') {
                    $library_sales[$sales->seller_id]['fr_count'] += $sales->license_count;
                } elseif ($sales->license_type == 'en') {
                    $library_sales[$sales->seller_id]['en_count'] += $sales->license_count;
                }
                $library_sales[$sales->seller_id]['total'] += $sales->total_amount;
            }

            // Calculate amount_due for each library
            foreach ($library_sales as $library_id => $data) {
                $library_sales[$library_id]['amount_due'] = $data['total'] * (1 - $data['commission_percentage']);
            }

            $total_fr = 0;
            $total_en = 0;
            $total_amount = 0;
            $total_amount_due = 0;
    
            foreach ($library_sales as $library_id => $data) {
                echo "<tr>
                    <td>{$data['library_name']}</td>
                    <td>{$data['fr_count']}</td>
                    <td>{$data['en_count']}</td>
                    <td>{$data['total']} DH</td>
                    <td>{$data['amount_due']} DH</td>
                </tr>";
                $total_fr += $data['fr_count'];
                $total_en += $data['en_count'];
                $total_amount += $data['total'];
                $total_amount_due += $data['amount_due'];
            }
            ?>
        </tbody>
        <tfoot>
            <tr style="font-weight: bold;">
                <td style="text-align:right;">Total:</td>
                <td><?php echo $total_fr; ?></td>
                <td><?php echo $total_en; ?></td>
                <td><?php echo number_format($total_amount, 2) . ' DH'; ?></td>
                <td><?php echo number_format($total_amount_due, 2) . ' DH'; ?></td>
            </tr>
        </tfoot>
    </table>

    <!-- Initialize DataTables -->
    <script>
    jQuery(document).ready(function($) {
        $('#sales-overview-table').DataTable({
            "paging": true,
            "searching": true,
            "ordering": true,
            "info": true
            "perPage": 10,
        });
    });
    </script>
    <?php
}









