/**
 * Enhanced functionality for classroom complete indicators
 * 
 * This script enhances the visual behavior of the "MC" indicators
 * in lesson lists and provides additional functionality.
 */
(function($) {
    $(document).ready(function() {
        
        // Add click handler for MC indicators to show more information
        $(document).on('click', '.classroom-complete-indicator', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            // Show a tooltip with more detailed information
            var $indicator = $(this);
            var lesson_title = $indicator.parent().text().replace('MC', '').trim();
            
            // Create a temporary tooltip
            if (!$indicator.hasClass('tooltip-showing')) {
                $indicator.addClass('tooltip-showing');
                
                var $tooltip = $('<div class="mc-indicator-tooltip">' +
                    '<strong>Marked Complete for Classroom</strong><br>' +
                    'This lesson has been marked as complete for the entire classroom by an educator.' +
                    '</div>');
                
                $tooltip.css({
                    position: 'absolute',
                    background: '#333',
                    color: 'white',
                    padding: '10px',
                    borderRadius: '4px',
                    fontSize: '12px',
                    zIndex: 1000,
                    maxWidth: '250px',
                    boxShadow: '0 2px 8px rgba(0,0,0,0.15)',
                    top: $indicator.offset().top - 80,
                    left: $indicator.offset().left - 100
                });
                
                $('body').append($tooltip);
                
                // Remove tooltip after 3 seconds
                setTimeout(function() {
                    $tooltip.remove();
                    $indicator.removeClass('tooltip-showing');
                }, 3000);
            }
        });
        
        // Animate MC indicators on page load
        $('.classroom-complete-indicator').each(function(index) {
            var $indicator = $(this);
            setTimeout(function() {
                $indicator.css({
                    animation: 'mcIndicatorFadeIn 0.5s ease-in-out'
                });
            }, index * 100);
        });
        
        // Add hover effects
        $(document).on('mouseenter', '.classroom-complete-indicator', function() {
            $(this).css({
                transform: 'scale(1.1)',
                transition: 'transform 0.2s ease'
            });
        });
        
        $(document).on('mouseleave', '.classroom-complete-indicator', function() {
            $(this).css({
                transform: 'scale(1)',
                transition: 'transform 0.2s ease'
            });
        });
    });
})(jQuery);
