jQuery(document).ready(function($){
    var $consitionsWrap = $('.bpajg-list-conditions-wrap');
    // duplicate conditions entry.
    $('button#bpajg-add-new-condition').on('click', function (e) {
        var clonedData = $( '.bpajg-attached-condition:first-child' ).clone();

        clonedData.find('input.bpajg-condition-values').val('');

        if ( ! clonedData.find( '.bpajg-remove-condition' ).length ) {
            clonedData.append('<span class="bpajg-remove-condition">x</span>');
        }

        clonedData.appendTo( $consitionsWrap );

        return false;
    });

    // Delete a condition.
    $consitionsWrap.on('click', '.bpajg-remove-condition', function(){

        if ( $consitionsWrap.find('.bpajg-attached-condition').length > 1 ) {
            $(this).parent().remove();
        } else {
            var $parent = $(this).parents('.bpajg-attached-condition');

            $parent.find('select option[value=""]').attr('selected',true);
            $parent.find('input').val('');
        }

        return false;
    });

    var $attachedGroups = $('ul#bpajg-list-groups');
    var listTemplate = _.template('<li class="vcard" id="group-<%= id %>"><input type="hidden" value="<%= id %>" name="bpajg-list-groups[]" /><div class="item-avatar"><%= avatar %></div><div class="item"><div class="item-title fn"><a href="<%= url %>"><%= name %></a></div></div><span title="Remove" class="bpajg-remove-group">x</span></li>');

    $('#bpajg-groups-autocomplete').autocomplete({
        source: function(req, add){
            // pass request to server
            $.post(
                ajaxurl,
                {
                    action:     'bpajg_get_groups',
                    q:           req.term,
                    _ajax_nonce: BPAJG.nonce
                },
                function(resp) {
                    add(resp.data);
                },
                'json'
            );
        },
        select: function(e, ui) {
            var groupExists = $attachedGroups.find( 'li#group-' + ui.item.id );

            if ( groupExists.length ) {
                $('#bpajg-groups-autocomplete').val('');
                groupExists.animate( {borderColor: 'red',borderWidth:'5px'}, 200 );
                return false;
            }

            $attachedGroups.append(listTemplate({id: ui.item.id, name: ui.item.label, url: ui.item.url, avatar: ui.item.icon}));

            this.value='';
            return false;// do not update input box
        }
    });

    //remove
    $attachedGroups.on( 'click', 'span.bpajg-remove-group', function() {
        $(this).parents('li').remove();

        return false;
    });

    $('div.bpajg-sync-users-section').on( 'click', '.bpajg-sync-users', function(e) {
        e.preventDefault();

        var $elem = $(this);

        $elem.attr('disabled', 'disabled');
        $elem.find('span.loading').show();

        bpajgPostRequest( $elem );

        return false;
    } );

    function bpajgPostRequest( $elem ) {

        var $wrapper = $('div.bpajg-sync-users-section');
        var $statusList = $wrapper.find('ul#bpajg-sync-status').show();

        /*if (BPAJG.remaining_users == 0) {
            $elem.removeAttr('disabled');
            $elem.find('span.loading').hide();
            return;
        }*/

        $.post(
            BPAJG.ajaxurl,
            {
                action: 'bpajg_sync_users',
                list_id: $elem.data('listId'),
                _wpnonce: $elem.data('nonce')
            },
            function ( resp ) {
                if ( ! resp.success || parseInt( resp.data.remaining, 10 ) == 0 ) {
                    $elem.removeAttr('disabled');
                    $elem.find('span.loading').hide();
                }
                // if error, return.
                if (!resp.success) {
                    alert(resp.data);
                    return;
                }

                $statusList.find('span#bpajg-processed').text(resp.data.processed);
                $statusList.find('span#bpajg-skipped').text(resp.data.skipped);
                $statusList.find('span#bpajg-remaining').text(resp.data.remaining);

                if (parseInt(resp.data.remaining, 10) > 0) {
                    bpajgPostRequest($elem);
                }
            }
        );
    }
});