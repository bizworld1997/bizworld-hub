/**
 * Subscription Renewal JavaScript
 * 
 * Handles the renewal functionality for subscriptions
 */

(function($) {
    'use strict';
    
    // Initialize once DOM is fully loaded
    $(document).ready(function() {
        // Handle renewal button clicks
        $(document).on('click', '.bzw-renew-subscription', function(e) {
            e.preventDefault();
            
            var groupId = $(this).data('group-id');
            var groupName = $(this).data('group-name');
            var groupType = $(this).data('group-type');
            var subscriptionEnd = $(this).data('subscription-end') || '';
            
            // Create the base URL for the checkout wizard with renewal action
            var renewalUrl = bizworldData.homeUrl + '/checkout-wizard-2?action=subscription-renewal&group_id=' + groupId + '&group_type=' + groupType + '&group_name=' + encodeURIComponent(groupName);
            
            // Add additional parameters based on group type
            if (groupType === 'school') {
                var collectionType = $(this).data('collection-type') || '';
                renewalUrl += '&collection_type=' + collectionType;
            } else if (groupType === 'classroom') {
                var schoolId = $(this).data('school-id') || 0;
                renewalUrl += '&school_id=' + schoolId;
            }
            
            // Add subscription end date if available
            if (subscriptionEnd) {
                renewalUrl += '&subscription_end=' + subscriptionEnd;
            }
            
            // Redirect to the checkout wizard
            window.location.href = renewalUrl;
            
            // Log for debugging
            console.log('Redirecting to renewal URL: ' + renewalUrl);
        });
    });
    
})(jQuery);
