jQuery(document).ready(function () {
    jQuery('#course_dropdown').multiselect({
        // options here
    });
    var url_host = window.location.hostname;
    var url_protocol = window.location.protocol;
    var url_csv = ajax_object.csv_url;
    var unload_loader = {
        pointerEvents: 'all',
        background: document.body.style.background,
        opacity: 1,
        height: 'auto',
    };
    var load_loader = {
        pointerEvents: 'none',
        backgroundImage: "url(" + ajax_object.loader_url + ")",
        backgroundPosition: "center",
        backgroundRepeat: "no-repeat",
        backgroundAttachment: "fixed",
        opacity: '0.5',
    }
    //export form submit
    jQuery('#export-form').on('submit', function (e) {
        e.preventDefault();
        if (jQuery('#course_dropdown').val()) {
            var course_dropdown = jQuery('#course_dropdown').val();
        }
        var security = jQuery('#bzw_review_setting_export_nonce').val();
        var loader_counter = 0;

        jQuery.ajax({
            url: ajax_object.ajax_url,
            type: "POST",
            data: {
                action: 'export_form',
                course_dropdown: course_dropdown,
                security: security,
            },
            beforeSend: function () {
                jQuery('body').css(load_loader);
            },
            success: function (response) {
                var array_of_ajax_export_request = [];
                if (response.length === 0) {
                    jQuery('body').css(unload_loader);
                    jQuery('#export_form_link .download_links').html('<a id="csv_click" href="' + url_csv + '" download style="padding-left: 15px;">Download csv</a>');
                    return;
                }
                for (var index = 0; index < response.length; index++) {

                    array_of_ajax_export_request.push(
                        jQuery.ajax({
                            url: ajax_object.ajax_url,
                            type: "POST",
                            data: {
                                action: 'create_csv_export',
                                post_ids: response[index],
                                security: security,
                            },
                            success: function (response) {
                                loader_counter++;
                            },
                            error: function (data) {
                                loader_counter++;
                                alert("something went wrong");
                            }
                        })
                    );
                }
                jQuery.when.apply(jQuery, array_of_ajax_export_request).then(function () {
                    jQuery('body').css(unload_loader);
                    jQuery('#export_form_link .download_links').html('<a id="csv_click" href="' + url_csv + '" download style="padding-left: 15px;">Download csv</a>');
                });
            },
            error: function (data) {
                alert("something went wrong");
                //jQuery('body').css(unload_loader);
            }
        });
    });
});
;
