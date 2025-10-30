jQuery(document).ready(function($) {
    $('.collections-tab-btn').on('click', function(e) {
        e.preventDefault();
        
        const type = $(this).data('type');
        const $tabs = $('.collections-tab-btn');
        const $content = $('#collections-grid-content');
        
        // Update active state
        $tabs.removeClass('active');
        $(this).addClass('active');
        
        // Show loading state
        $content.html('<div class="loading">Loading...</div>');
        
        // Make AJAX request
        $.ajax({
            url: collections_ajax.ajaxurl,
            type: 'POST',
            data: {
                action: 'get_collections_by_type',
                type: type,
                nonce: collections_ajax.nonce
            },
            success: function(response) {
                if (response.success && response.data.groups.length > 0) {
                    let html = '<div class="bp-list">';
                    response.data.groups.forEach(function(group) {
                        html += `
                            <div class="item-entry">
                                <div class="item-avatar">
                                    <a href="${group.url}">
                                        <img src="https://www.gravatar.com/avatar/?d=mp&s=280" width="280" height="160" style="object-fit:cover;width:100%;height:160px;">
                                    </a>
                                </div>
                                <div class="item">
                                    <h3 class="item-title">
                                        <a href="${group.url}">${group.name}</a>
                                    </h3>
                                </div>
                            </div>
                        `;
                    });
                    html += '</div>';
                    $content.html(html);
                    // Update URL without refresh
                    const newUrl = window.location.pathname + '?type=' + type;
                    window.history.pushState({ type: type }, '', newUrl);
                } else {
                    $content.html('<div class="error">No groups found.</div>');
                }
            },
            error: function() {
                $content.html('<div class="error">Error loading content. Please try again.</div>');
            }
        });
    });

    // Fetch the first tab by default on page load
    var $firstTab = $('.collections-tab-btn').first();
    if ($firstTab.length) {
        $firstTab.trigger('click');
    }
}); 