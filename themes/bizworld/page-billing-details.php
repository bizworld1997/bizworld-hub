<?php
/**
 * Template Name: Billing Details
 * Description: Custom template for displaying billing and order details
 */


$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : -1;
$order = null;

if ($order_id <= 0) {
	wp_redirect(home_url('/'));
	exit;
} else {
	$order = wc_get_order($order_id);
	
	// Check if order exists and if current user has permission to view it
	if (!$order || !$order->get_id()) {
		wp_redirect(home_url('/'));
		exit;
	}
	
	// Optional: Check if current user owns this order (uncomment if needed)
	// if (is_user_logged_in() && $order->get_customer_id() != get_current_user_id()) {
	//     wp_redirect(home_url('/'));
	//     exit;
	// }
}

get_header(); ?>

<style>
/* Container and Layout */
.billing-details-container {
    max-width: 1200px;
    margin: 40px auto;
    padding: 0 20px;
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
}

.billing-header {
    margin-bottom: 40px;
}

.billing-header h1 {
    font-size: 36px;
    font-weight: 600;
    color: #333;
    margin: 0 0 10px 0;
}

.billing-header p {
    color: #666;
    font-size: 14px;
    margin: 0;
}

/* Info Cards */
.billing-info-row {
    background: #f8f8f8;
    border-radius: 12px;
    padding: 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
}

.info-item {
    text-align: center;
    flex: 1;
}

.info-item:not(:last-child) {
    border-right: 1px solid #e8e8e8;
}

.info-label {
    font-size: 12px;
    color: #888;
    text-transform: uppercase;
    margin-bottom: 8px;
    font-weight: 500;
}

.info-value {
    font-size: 16px;
    color: #0099ff;
    font-weight: 600;
}

/* .info-value.email {
    color: #0099ff;
} */

.info-value.total {
    color: #0099ff;
    font-size: 18px;
}

/* Back to Home Button */
.back-to-home {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: #111;
    color: #fff !important;
    text-decoration: none;
    padding: 12px 24px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 500;
    transition: background-color 0.3s ease;
    margin-bottom: 30px;
}

.back-to-home:hover,
.back-to-home:focus {
    background: #333;
    color: #fff !important;
    text-decoration: none;
}

.back-to-home:before {
    content: "←";
    font-size: 16px;
}

/* Order Details Card */
.order-details-card {
    background: #f8f8f8;
    border-radius: 12px;
    padding: 40px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

.order-details-card h2 {
    font-size: 24px;
    font-weight: 600;
    color: #333;
    margin: 0 0 30px 0;
}

/* Order Item */
.order-item {
    display: flex;
    align-items: flex-start;
    gap: 20px;
    margin-bottom: 25px;
}

.order-item-image {
    width: 80px;
    height: 80px;
    background: #f0f0f0;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.order-item-image img {
    max-width: 60px;
    max-height: 60px;
}

.order-item-details {
    flex: 1;
}

.order-item-title {
    font-size: 18px;
    font-weight: 600;
    color: #333;
    margin: 0 0 10px 0;
}

.order-item-meta {
    display: flex;
    gap: 30px;
    font-size: 14px;
}

.meta-item {
    display: flex;
    gap: 8px;
}

.meta-label {
    color: #666;
}

.meta-value {
    color: #333;
    font-weight: 500;
}

.meta-value.price {
    color: #0099ff;
}

.meta-value.classroom {
    color: #0099ff;
}

.meta-value.program {
	color: #0099ff;
}

.meta-value.quantity {
	color: #0099ff;
}

/* Quantity Badge */
.quantity-section {
    text-align: right;
    margin-bottom: 20px;
}

.quantity-label {
    font-size: 14px;
    color: #666;
    font-weight: 500;
}

.quantity-value {
    color: #0099ff;
    font-weight: 600;
    margin-left: 5px;
}

/* Total Section */
.order-total {
    text-align: right;
    padding-top: 20px;
    border-top: 1px solid #e8e8e8;
    margin-top: 30px;
}

.total-label {
    font-size: 16px;
    color: #666;
    font-weight: 500;
    margin-right: 15px;
}

.total-amount {
    font-size: 20px;
    color: #0099ff;
    font-weight: 600;
}

/* Responsive */
@media (max-width: 768px) {
    .back-to-home {
        width: 100%;
        justify-content: center;
        text-align: center;
    }
    
    .billing-info-row {
        flex-direction: column;
        gap: 20px;
    }
    
    .info-item:not(:last-child) {
        border-right: none;
        border-bottom: 1px solid #e8e8e8;
        padding-bottom: 20px;
    }
    
    .order-item {
        flex-direction: column;
        text-align: center;
    }
    
    .order-item-meta {
        flex-direction: column;
        gap: 10px;
    }
    
    .quantity-section,
    .order-total {
        text-align: center;
    }
}
</style>

<div class="billing-details-container">
    <!-- Back to Home Button -->
    <a href="<?php echo home_url('/'); ?>" class="back-to-home">Back to Home</a>
    
    <!-- Header -->
    <div class="billing-header">
        <h1>Billing Details</h1>
        <p>View and manage your payment information and invoices.</p>
    </div>
    
    <!-- Billing Information Row -->
    <div class="billing-info-row">
        <div class="info-item">
            <div class="info-label">Order #</div>
            <div class="info-value"><?php echo $order ? $order->get_order_number() : 'N/A'; ?></div>
        </div>
        <div class="info-item">
            <div class="info-label">Date</div>
            <div class="info-value"><?php echo $order ? $order->get_date_created()->date('d/m/Y') : 'N/A'; ?></div>
        </div>
        <div class="info-item">
            <div class="info-label">Email</div>
            <div class="info-value"><?php echo $order ? $order->get_billing_email() : 'N/A'; ?></div>
        </div>
        <div class="info-item">
            <div class="info-label">Total</div>
            <div class="info-value total"><?php echo $order ? $order->get_formatted_order_total() : 'N/A'; ?></div>
        </div>
        <div class="info-item">
            <div class="info-label">Payment Method</div>
            <div class="info-value"><?php echo $order ? $order->get_payment_method_title() : 'N/A'; ?></div>
        </div>
    </div>
    
    <!-- Order Details Card -->
    <div class="order-details-card">
        <h2>Order Details</h2>
        
        <?php if ($order && $order->get_items()): ?>
            <?php 
            $total_quantity = 0;
            foreach ($order->get_items() as $item) {
                $total_quantity += $item->get_quantity();
            }
            ?>
            
            <!-- Quantity -->
            <div class="quantity-section">
                <span class="quantity-label">QTY x</span>
                <span class="quantity-value"><?php echo $total_quantity; ?></span>
            </div>
            
            <?php foreach ($order->get_items() as $item_id => $item): ?>
                <?php 
                $product = $item->get_product();
                $product_image = $product ? wp_get_attachment_image_src(get_post_thumbnail_id($product->get_id()), 'thumbnail') : false;
                
                // Get custom meta data
                $school_id = $order->get_meta('school_id');
                $classroom_name = $order->get_meta('classroom_name');
                $classroom_program = $item->get_name(); // Product name is the classroom program
                ?>
                
                <!-- Order Item -->
                <div class="order-item">
                    <div class="order-item-image">
                        <?php if ($product_image): ?>
                            <img src="<?php echo $product_image[0]; ?>" alt="<?php echo $item->get_name(); ?>">
                        <?php else: ?>
                            <img src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23ff6b00'%3E%3Cpath d='M12 2L2 7v10c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V7l-10-5z'/%3E%3C/svg%3E" alt="<?php echo $item->get_name(); ?>">
                        <?php endif; ?>
                    </div>
                    <div class="order-item-details">
                        <h3 class="order-item-title"><?php echo $item->get_name(); ?></h3>
                        <div class="order-item-meta">
                            <?php if ($school_id): ?>
                            <div class="meta-item">
                                <span class="meta-label">School ID :</span>
                                <span class="meta-value"><?php echo esc_html($school_id); ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($classroom_name): ?>
                            <div class="meta-item">
                                <span class="meta-label">Classroom name :</span>
                                <span class="meta-value classroom"><?php echo esc_html($classroom_name); ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($classroom_program): ?>
                            <div class="meta-item">
                                <span class="meta-label">Classroom program :</span>
                                <span class="meta-value program"><?php echo esc_html($classroom_program); ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <div class="meta-item">
                                <span class="meta-label">Quantity :</span>
                                <span class="meta-value quantity"><?php echo $item->get_quantity(); ?></span>
                            </div>
                            
                            <div class="meta-item">
                                <span class="meta-label">Price :</span>
                                <span class="meta-value price"><?php echo wc_price($item->get_total()); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <!-- Total -->
            <div class="order-total">
                <span class="total-label">TOTAL :</span>
                <span class="total-amount"><?php echo $order->get_formatted_order_total(); ?></span>
            </div>
            
        <?php else: ?>
            <p>No order details available.</p>
        <?php endif; ?>
    </div>
</div>

<?php get_footer(); ?>