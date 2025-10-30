
(function ($) {
    $(document).ready(function () {
        // $.confirm({
        //     title: 'Confirmation',
        //     content: 'Are you sure you want to continue?',
        //     buttons: {
        //         confirm: {
        //             text: 'Yes', // Change the text for the OK/confirm button
        //             action: function () {
        //                 // Your code when the user clicks "Yes"
        //             }
        //         },
        //         cancel: {
        //             text: 'No', // Change the text for the Cancel button
        //             action: function () {
        //                 // Your code when the user clicks "No"
        //             }
        //         }
        //     }
        // });
        // if ($('.reject_assignment_btn').length) {
        //     $('body').append(`<div id="dialog-confirm" title="Empty the recycle bin?">
        //     <p><span class="ui-icon ui-icon-alert" style="float:left; margin:12px 12px 20px 0;"></span>`+ lmas_ajaxurl.translations.assignment_rejected_question + `</p>
        //   </div>`);
        // $("#dialog-confirm").dialog({
        //     resizable: false,
        //     height: "auto",
        //     width: 400,
        //     modal: false,
        //     buttons: {
        //         "Delete all items": function () {
        //             $(this).dialog("close");
        //         },
        //         Cancel: function () {
        //             $(this).dialog("close");
        //         }
        //     }
        // });
        // }

        // $('.reject_assignment_btn').on('click', function () {

        //     // event.preventDefault();
        //     var id = $(this).attr("id");
        //     var cId = $(this).attr("data-cid");
        //     let data = {
        //         id: id,
        //         cId: cId,
        //         action: 'lmas_reject_button'
        //     }
        //     if (id != 'rejected') {

        //         $("#dialog-confirm").dialog({
        //             // autoOpen: false,
        //             resizable: false,
        //             height: "auto",
        //             width: 400,
        //             modal: false,
        //             buttons: {
        //                 "ok": function () {
        //                     $.ajax({
        //                         type: "POST",
        //                         data: data,
        //                         url: lmas_ajaxurl.ajax_url,
        //                         success: function (response) {
        //                             console.log(response);
        //                         }
        //                     });
        //                     $(this).dialog("close");
        //                 },
        //                 Cancel: function () {
        //                     $(this).dialog("close");
        //                 }
        //             }
        //         });
        //         // if (confirm(lmas_ajaxurl.translations.assignment_rejected_question)) {

        //         // console.log(id);


        //     } else {
        //         alert(lmas_ajaxurl.translations.assignment_rejected);
        //     }
        // });

        $(document).on('click', '.qst-mrk-tbl-ld_suv svg, .qst-mrk-tbl-ld_suv i, body', function () {
            $(this).parent('label').next('p.description').fadeToggle();
        });
    
        $('.reject_assignment_btn').on('click', function () {

            // event.preventDefault();
            var id = $(this).attr("id");
            var cId = $(this).attr("data-cid");
            let data = {
                id: id,
                cId: cId,
                action: 'lmas_reject_button'
            }
            if (id != 'rejected') {

                if (confirm(lmas_ajaxurl.translations.assignment_rejected_question)) {

                    // console.log(id);
                    $.ajax({
                        type: "POST",
                        data: data,
                        url: lmas_ajaxurl.ajax_url,
                        success: function (response) {
                            console.log(response);
                        }
                    });
                }
            } else {
                alert(lmas_ajaxurl.translations.assignment_rejected);
            }
        });

        $('#ldmas-email-form').on('submit', function (e) {
            e.preventDefault();

            if ($('#ldmas_email_notification').is(':checked')) {
                var email_notification = 'on';
            } else {
                var email_notification = 'off';
            }

            // var recipient          = $('#ldmas_recipient').val();
            var subject = $('#ldmas_subject').val();
            var body = $('#ldmas_body').val();
            let data = {
                email_notification: email_notification,
                // recipient:recipient,
                subject, subject,
                body, body,
                action: 'lmas_reject_email_setting'
            }

            $.ajax({
                url: lmas_ajaxurl.ajax_url,
                data: data,
                type: 'POST',
                success: function (response) {
                    // if(response.updated_extended_recipinet_error == true){
                    alert(lmas_ajaxurl.translations.form_uploaded);

                    // }
                }
            })

        });

    });

})(jQuery);
