jQuery(document).ready(function ($) {

    //Setup tabs for Edit Educator 
    $(".edit-educator-details-content-body").tabs();

    //Delete educator
    $(document).on('click', '.educator_actions .delete-educator', function (e) {
        e.preventDefault();

        var $this = $(this);

        //open confirmation popup
        $.magnificPopup.open({
            items: {
                src: $this.attr('href'),
                type: 'inline'
            },
            fixedContentPos: true,
            fixedBgPos: true,
            closeBtnInside: true,
            closeOnBgClick: false,
            closeOnContentClick: false,
            removalDelay: 300,
            mainClass: 'mfp-fade',
            callbacks: {
                open: function () {

                    $('.confirm_delete_educator').on('click', function (e) {
                        e.preventDefault();

                        var button = $(this);
                        var security = button.data('security');
                        var educator_id = button.data('educator_id');
                        var educator_name = button.data('educator_name');

                        if (educator_id) {
                            NProgress.start();
                            NProgress.set(0.4);

                            var interval = setInterval(function () {
                                NProgress.inc();
                            }, 1000);
                            clearInterval(interval);

                            $.ajax({
                                url: ajaxurl,
                                data: {
                                    action: 'delete_educator',
                                    security: security,
                                    payload: 'delete_educator_payload',
                                    educator_id: educator_id,
                                    educator_name: educator_name,
                                },
                                type: 'post',
                                dataType: 'json',
                                success: function (result, textstatus) {
                                    if (result) {
                                        console.log(result)
                                        $(document).trigger(
                                            'bb_trigger_toast_message',
                                            [
                                                '',
                                                '<div>' + result.data.message + '</div>',
                                                'success',
                                                null,
                                                true,
                                            ]
                                        );

                                        NProgress.done();
                                        $.magnificPopup.close();

                                        // Refresh the educators list to show the updated list
                                        setTimeout(function() {
                                            // Remove the deleted educator from the DOM immediately
                                            $(`li[data-bp-item-id="${educator_id}"]`).fadeOut(400, function() {
                                                $(this).remove();
                                            });
                                            
                                            // Also refresh the entire educators list in case of any updates
                                            if ($("#all-educators").length > 0) {
                                                $.ajax({
                                                    url: window.location.href,
                                                    type: 'GET',
                                                    success: function(data) {
                                                        var newContent = $(data).find('#all-educators').html();
                                                        if (newContent) {
                                                            $('#all-educators').html(newContent);
                                                        }
                                                    },
                                                    error: function() {
                                                        // Fallback: reload the page if AJAX fails
                                                        console.log('Failed to refresh educators list, reloading page...');
                                                        setTimeout(() => {
                                                            window.location.reload();
                                                        }, 1000);
                                                    }
                                                });
                                            }
                                        }, 500);

                                    }
                                },
                                error: function (result) {
                                    $(document).trigger(
                                        'bb_trigger_toast_message',
                                        [
                                            '',
                                            '<div>' + result.data.message + '</div>',
                                            'error',
                                            null,
                                            true,
                                        ]
                                    );
                                },
                            });
                        } else {
                            console.log('Educator ID is missing');
                        }
                    });


                    $('#cancel_delete_educator').on('click', function (e) {
                        e.preventDefault();
                        $.magnificPopup.close();
                        NProgress.done();
                    })
                },
            }
        });

    });

    //Edit educator
    $(document).on('click', '.educator_actions .edit-educator-details-btn', function (e) {
        e.preventDefault();

        var $this = $(this);

        //open confirmation popup
        $.magnificPopup.open({
            items: {
                src: $this.attr('href'),
                type: 'inline'
            },
            fixedContentPos: true,
            fixedBgPos: true,
            closeBtnInside: true,
            closeOnBgClick: false,
            closeOnContentClick: false,
            removalDelay: 300,
            mainClass: 'mfp-fade',
            callbacks: {
                open: function () {

                    $('.confirm_edit_educator').on('click', function (e) {
                        e.preventDefault();

                        var button = $(this);
                        var security = button.data('security');
                        var educator_id = button.data('educator_id');
                        var educator_name = button.data('educator_name');

                        var first_name = $('#first-name').val();
                        var last_name = $('#last-name').val();
                        var email = $('#email').val();
                        var password = $('#password').val();

                        if (educator_id) {
                            NProgress.start();
                            NProgress.set(0.4);

                            $.ajax({
                                url: ajaxurl,
                                data: {
                                    action: 'edit_educator',
                                    security: security,
                                    educator_id: educator_id,
                                    educator_name: educator_name,
                                    first_name: first_name,
                                    last_name: last_name,
                                    email: email,
                                    password: password,
                                },
                                type: 'post',
                                dataType: 'json',
                                success: function (result, textstatus) {
                                    if (result.success) {
                                        $(document).trigger(
                                            'bb_trigger_toast_message',
                                            [
                                                '',
                                                '<div>' + result.data.message + '</div>',
                                                'success',
                                                null,
                                                true,
                                            ]
                                        );
                                        NProgress.done();
                                        $.magnificPopup.close();
                                        // setTimeout(() => {
                                        //     window.location.reload();
                                        // }, 2000);
                                    } else {
                                        $(document).trigger(
                                            'bb_trigger_toast_message',
                                            [
                                                '',
                                                '<div>' + result.data.message + '</div>',
                                                'error',
                                                null,
                                                true,
                                            ]
                                        );
                                    }
                                },
                                error: function (result) {
                                    $(document).trigger(
                                        'bb_trigger_toast_message',
                                        [
                                            '',
                                            '<div>' + result.responseText + '</div>',
                                            'error',
                                            null,
                                            true,
                                        ]
                                    );
                                },
                            });
                        }
                    });

                    $('#cancel_edit_educator').on('click', function (e) {
                        e.preventDefault();
                        $.magnificPopup.close();
                        NProgress.done();
                    })
                },
            }
        });

    });

    $('.copy-button').click(function () {
        var targetElement = $(this).siblings('.copy-target');
        var copyfeedback = $(this).data('feedback');
        var textToCopy;

        if (targetElement.is('input')) {
            textToCopy = targetElement.val();
        } else {
            textToCopy = targetElement.text().trim();
        }
        console.log("text " , textToCopy )
        // Create a textarea element to hold the text to be copied
        var textarea = $('<textarea>').val(textToCopy).css({
            position: 'fixed',
            opacity: 0
        }).appendTo('body');

        // Select the text and copy it to the clipboard
        textarea[0].select();
        document.execCommand('copy');

        // Remove the temporary textarea
        textarea.remove();

        // feedback to the user
        $(document).trigger(
            'bb_trigger_toast_message',
            [
                '',
                '<div>' + copyfeedback + '</div>',
                'success',
                null,
                true
            ]
        );

    });


    $(document).on('click mouseenter mouseleave', '.toggle-classroom-educator', function (event) {
        var $btn = $(this);
        var $tr = $btn.closest('tr.classroom');
        var $prevTr = $tr.prev('tr.classroom');
        var isActive = $btn.hasClass('active'); // Current state before any action

        if (event.type === 'click') {
            // Toggle active state after the click
            var willBeActive = !isActive;
            $btn.toggleClass('active', willBeActive);
            $tr.toggleClass('selected', willBeActive);
            $prevTr.toggleClass('previous-selected', willBeActive);

            if (willBeActive) {
                $btn.attr('data-bp-tooltip', MTE_data.remove_classroom);
                $btn.find('.bp-screen-reader-text').text(MTE_data.remove_classroom);
            } else {
                $btn.attr('data-bp-tooltip', MTE_data.assign_classroom);
                $btn.find('.bp-screen-reader-text').text(MTE_data.assign_classroom);
            }

            // Remove 'previous-selected' from any row that is no longer followed by a selected row
            $tr.next('tr.classroom').each(function () {
                if (!$(this).hasClass('selected')) {
                    $(this).prev('tr.classroom').removeClass('previous-selected');
                }
            });

        } else if (event.type === 'mouseenter' || event.type === 'mouseleave') {
            // Update tooltip text based on the current state
            if (isActive) {
                $btn.attr('data-bp-tooltip', MTE_data.remove_classroom);
                $btn.find('.bp-screen-reader-text').text(MTE_data.remove_classroom);
            } else {
                $btn.attr('data-bp-tooltip', MTE_data.assign_classroom);
                $btn.find('.bp-screen-reader-text').text(MTE_data.assign_classroom);
            }
        }
    });

    // Handle initial loading state for previous siblings
    $('.manage-educator-classrooms').find('tr.classroom.selected').each(function () {
        $(this).prev('tr.classroom').addClass('previous-selected');
    });

    // Manage educator classrooms
    $(document).on('click', '.educator_actions .manage-educator-classrooms-btn', function (e) {
        e.preventDefault();

        var $this = $(this);
        var educator_id = $this.data('educator_id');

        // Open confirmation popup
        $.magnificPopup.open({
            items: {
                src: $this.attr('href'),
                type: 'inline'
            },
            fixedContentPos: true,
            fixedBgPos: true,
            closeBtnInside: true,
            closeOnBgClick: false,
            closeOnContentClick: false,
            removalDelay: 300,
            mainClass: 'mfp-fade',
            callbacks: {
                open: function () {
                    var initialSelectedClassrooms = [];
                    var $table = $('#manage-educator-classrooms-' + educator_id);

                    // Store the initial state of selected classrooms
                    $table.find('.classroom.selected').each(function () {
                        initialSelectedClassrooms.push($(this).attr('id'));
                    });

                    /* 
                    $table.find('th.classroom_action .toggle-classroom-educator-all').off('click').on('click', function () {
                        var $allbtn = $(this);
                        var isAllActive = $allbtn.hasClass('active');

                        // Toggle state for "Select All" button
                        if (isAllActive) {
                            $allbtn.removeClass('active');
                            $allbtn.closest('tr.classroom').removeClass('selected');
                            $allbtn.attr('data-bp-tooltip', MTE_data.assign_all_classrooms);
                            $allbtn.find('.bp-screen-reader-text').text(MTE_data.assign_all_classrooms);
                        } else {
                            $allbtn.addClass('active');
                            $allbtn.closest('tr.classroom').addClass('selected');
                            $allbtn.attr('data-bp-tooltip', MTE_data.remove_all_classrooms);
                            $allbtn.find('.bp-screen-reader-text').text(MTE_data.remove_all_classrooms);
                        }

                        // Toggle state for individual buttons based on "Select All" state
                        var newState = !$allbtn.hasClass('active');
                        $table.find('.toggle-classroom-educator').each(function () {
                            var $btn = $(this);
                            var $tr = $btn.closest('tr.classroom');

                            if (newState) {
                                $btn.removeClass('active');
                                $tr.removeClass('selected');
                                $btn.attr('data-bp-tooltip', MTE_data.assign_classroom);
                                $btn.find('.bp-screen-reader-text').text(MTE_data.assign_classroom);
                            } else {
                                $btn.addClass('active');
                                $tr.addClass('selected');
                                $btn.attr('data-bp-tooltip', MTE_data.remove_classroom);
                                $btn.find('.bp-screen-reader-text').text(MTE_data.remove_classroom);
                            }
                        });
                    });

                    // Unified click handler for individual classroom buttons
                    $table.on('click', '.toggle-classroom-educator', function () {
                        var $btn = $(this);
                        var $tr = $btn.closest('tr.classroom');
                        var isActive = $btn.hasClass('active');

                        // Toggle state for individual button
                        if (isActive) {
                            $btn.removeClass('active');
                            $tr.removeClass('selected');
                            $btn.attr('data-bp-tooltip', MTE_data.assign_classroom);
                            $btn.find('.bp-screen-reader-text').text(MTE_data.assign_classroom);
                        } else {
                            $btn.addClass('active');
                            $tr.addClass('selected');
                            $btn.attr('data-bp-tooltip', MTE_data.remove_classroom);
                            $btn.find('.bp-screen-reader-text').text(MTE_data.remove_classroom);
                        }

                        // Update the "Select All" button based on the current state of individual buttons
                        var allSelectedNow = $table.find('.toggle-classroom-educator').length === $table.find('.toggle-classroom-educator.active').length;
                        var $selectAllBtn = $table.find('th.classroom_action .toggle-classroom-educator-all');

                        if (allSelectedNow) {
                            $selectAllBtn.addClass('active');
                            $selectAllBtn.closest('tr.classroom').addClass('selected');
                            $selectAllBtn.attr('data-bp-tooltip', MTE_data.remove_all_classrooms);
                            $selectAllBtn.find('.bp-screen-reader-text').text(MTE_data.remove_all_classrooms);
                        } else {
                            $selectAllBtn.removeClass('active');
                            $selectAllBtn.closest('tr.classroom').removeClass('selected');
                            $selectAllBtn.attr('data-bp-tooltip', MTE_data.assign_all_classrooms);
                            $selectAllBtn.find('.bp-screen-reader-text').text(MTE_data.assign_all_classrooms);
                        }
                    }); */

                    $('.cb-value').click(function () {
                        var mainParent = $(this).parent('.toggle-btn');
                        var isChecked = $(this).is(':checked');
                        mainParent.toggleClass('active', isChecked);
                        mainParent.closest('.classroom').toggleClass('selected', isChecked);
                    });

                    // Confirm classroom selection
                    $('.confirm_educator_classrooms').off('click').on('click', function (e) {
                        e.preventDefault();

                        var finalSelectedClassrooms = [];
                        var AddedClassrooms = [];
                        var RemovedClassrooms = [];

                        // Get the final state of selected classrooms
                        $table.find('.classroom.selected').each(function () {
                            finalSelectedClassrooms.push($(this).attr('id'));
                        });

                        // Corrected logic: Added = in final but not in initial, Removed = in initial but not in final
                        AddedClassrooms = finalSelectedClassrooms.filter(function (classroomId) {
                            return !initialSelectedClassrooms.includes(classroomId);
                        });
                        RemovedClassrooms = initialSelectedClassrooms.filter(function (classroomId) {
                            return !finalSelectedClassrooms.includes(classroomId);
                        });

                        // Additional AJAX or operations can be handled here
                        var button = $(this);
                        var security = button.data('security');
                        var educator_id = button.data('educator_id');
                        var educator_name = button.data('educator_name');

                        console.log("Added Classrooms:", AddedClassrooms);
                        console.log("Removed Classrooms:", RemovedClassrooms);
                        console.log("educator_id:", educator_id);
                        console.log("educator_name:", educator_name); 

                        if (educator_id) {
                            NProgress.start();
                            NProgress.set(0.4);

                            var interval = setInterval(function () {
                                NProgress.inc();
                            }, 1000);
                            clearInterval(interval);

                            $.ajax({
                                url: ajaxurl,
                                data: {
                                    action: 'manage_educator_classrooms',
                                    security: security,
                                    payload: 'manage_educator_classrooms_payload',
                                    educator_id: educator_id,
                                    educator_name: educator_name,
                                    AddedClassrooms: AddedClassrooms,
                                    RemovedClassrooms: RemovedClassrooms,
                                },
                                type: 'post',
                                dataType: 'json',
                                success: function (result, textstatus) {
                                    if (result) {
                                        //console.log(result);
                                        $(document).trigger(
                                            'bb_trigger_toast_message',
                                            [
                                                '',
                                                '<div>' + result.educator_classrooms_updated_success_message + '</div>',
                                                'success',
                                                null,
                                                true,
                                            ]
                                        );

                                        NProgress.done();
                                        $.magnificPopup.close();

                                        setTimeout(() => {
                                            window.location.reload();
                                        }, 2500);
                                    }
                                },
                                error: function (result) {
                                    console.log(result);
                                    $(document).trigger(
                                        'bb_trigger_toast_message',
                                        [
                                            '',
                                            '<div>' + result + '</div>',
                                            'error',
                                            null,
                                            true,
                                        ]
                                    );
                                },
                            });
                        } else {
                            $(document).trigger(
                                'bb_trigger_toast_message',
                                [
                                    '',
                                    '<div>' + result + '</div>',
                                    'error',
                                    null,
                                    true,
                                ]
                            );
                        }
                    });

                    $('#cancel_educator_classrooms').off('click').on('click', function (e) {
                        e.preventDefault();
                        var $allToggle = $table.find('th.classroom_action .toggle-classroom-educator.all');
                        $allToggle.removeClass('active');
                        $allToggle.attr('data-bp-tooltip', MTE_data.assign_all_classrooms);
                        $allToggle.find('.bp-screen-reader-text').text(MTE_data.assign_all_classrooms);
                        $table.find('.toggle-classroom-educator').each(function () {
                            var $btn = $(this);
                            var $tr = $btn.closest('tr.classroom');
                            if (!initialSelectedClassrooms.includes($tr.attr('id'))) {
                                $btn.removeClass('active');
                                $tr.removeClass('selected');
                                $btn.attr('data-bp-tooltip', MTE_data.assign_classroom);
                                $btn.find('.bp-screen-reader-text').text(MTE_data.assign_classroom);
                            } else {
                                $btn.addClass('active');
                                $tr.addClass('selected');
                                $btn.attr('data-bp-tooltip', MTE_data.remove_classroom);
                                $btn.find('.bp-screen-reader-text').text(MTE_data.remove_classroom);
                            }
                        });
                        $.magnificPopup.close();
                        NProgress.done();
                    });
                },
            }
        });
    });

});
