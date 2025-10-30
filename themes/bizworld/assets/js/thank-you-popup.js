jQuery(document).ready(function($) {
    // Check if order data exists
    if (typeof wooThankYou === 'undefined') return;
    
    // Build the popup HTML
    function buildPopup() {
        // Create items list
        var itemsList = wooThankYou.orderItems.map(function(item) {
            return '<li><span class="item-name">' + item.name + '</span><span class="item-qty">×' + item.quantity + '</span></li>';
        }).join('');
        
        // Return popup HTML
        return `
            <div id="woo-popup-overlay" class="woo-popup-overlay">
                <div class="woo-popup">
                    <button type="button" class="woo-popup-close" aria-label="Close">
                        <span>&times;</span>
                    </button>
                    
                    <div class="woo-popup-header">
                        <div class="success-animation">
                            <img src="https://bizworlddev.labgenz.com/wp-content/uploads/bzw_thankyou_asset.png" alt="Thank You" class="bizworld-asset">
                        </div>
                        <h2>Thank You For Order</h2>
                        <p class="order-id">Thanks for purchasing membership! You can view more details about your membership from your account.</p>
                    </div>
                    
                    <div class="woo-popup-body">
                        <div class="email-confirmation">
                            <!--${wooThankYou.isFirstOrder ? '<button type="button" class="btn-continue">Start Set Up Wizard</button><br><br>' : ''}
                            <button type="button" class="btn-billing">See Billing Details</button>-->
                        </div>
                    </div>
                    
                    <div class="woo-popup-footer">
                    </div>
                </div>
            </div>
        `;
    }
    
    // Insert popup into page
    $('body').append(buildPopup());
    
    // Get popup element
    var $popup = $('#woo-popup-overlay');
    
    // Show popup with animation
    setTimeout(function() {
        $popup.addClass('show');
    }, 100);
    
    // Close popup function
    function closePopup() {
        $popup.removeClass('show');
        setTimeout(function() {
            $popup.remove();
        }, 300);
    }
    
    // Event handlers
    $popup.on('click', '.woo-popup-close', closePopup);
    
    // Handle Start Set Up Wizard button click
    /*$popup.on('click', '.btn-continue', function() {
        window.location.href = 'https://bizworld2.labgenz.com/program/onboarding-administrator/lessons/landing-on-the-homepage/';
    });
    
    // Handle See Billing Details button click
    $popup.on('click', '.btn-billing', function() {
        window.location.href = 'https://bizworld2.labgenz.com/custom-billing-details-page/?order_id=' + wooThankYou.orderId;
    });*/
    
    // Close on background click
    $popup.on('click', function(e) {
        if (e.target === this) {
            closePopup();
        }
    });
    
    // Close on ESC key
    $(document).on('keydown.woopopup', function(e) {
        if (e.key === 'Escape') {
            closePopup();
            $(document).off('keydown.woopopup');
        }
    });
    
    // Clear PHP session
    $.ajax({
        url: wooThankYou.ajaxurl,
        type: 'POST',
        data: {
            action: 'clear_thank_you_order'
        }
    });
});