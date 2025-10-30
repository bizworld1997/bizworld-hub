(function ($) {
    $(document).ready(function () {

        // console.log('public');
        // console.log(public.translations);
        $(document).on('click', '.ldmas_resubmit_assignment', function () {

            var postid = $(this).attr("data-postid");
            var assignment_id = $(this).attr("data-assignment_id");
            var assignment_limit = $(this).attr("data-assignment_limit");
            let data = {
                postid: postid,
                assignment_id: assignment_id,
                assignment_limit: assignment_limit,
                action: 'lmas_resubmit_button',
            }

                $.ajax({
                    type: "POST",
                    data: data,
                    url: public.ajax_url,
                    success: function (response) {
                        console.log(response);
                    }
                });
                location.reload();

            

        });

        function ConfirmDialog(message) {
            $('<div></div>').appendTo('body')
                .html('<div><h6>' + message + '?</h6></div>')
                .dialog({
                    modal: true,
                    title: 'Delete message',
                    zIndex: 10000,
                    autoOpen: true,
                    width: 'auto',
                    resizable: false,
                    buttons: {
                        Yes: function () {
                            // $(obj).removeAttr('onclick');                                
                            // $(obj).parents('.Parent').remove();

                            $('body').append('<h1>Confirm Dialog Result: <i>Yes</i></h1>');

                            $(this).dialog("close");
                        },
                        No: function () {
                            $('body').append('<h1>Confirm Dialog Result: <i>No</i></h1>');

                            $(this).dialog("close");
                        }
                    },
                    close: function (event, ui) {
                        $(this).remove();
                    }
                });
        };

    });

})(jQuery);
