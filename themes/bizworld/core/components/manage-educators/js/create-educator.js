jQuery(document).ready(function ($) {
    var current_fs, next_fs, previous_fs; // fieldsets
    var left, opacity, scale; // fieldset properties which we will animate
    var animating; // flag to prevent quick multi-click glitches

    // Educator Details
    var school_id,
        school_name,
        EducatorFirstName,
        EducatorLastName,
        EducatorEmail,
        EducatorPassword,
        EducatorPasswordValue;
    var ClassroomIds = [];

    // Function to handle tab switching
    function showTab(activeButton, showDiv) {
        // Remove active-tab class from all buttons
        // $('.manage-educators button').removeClass('active-tab');
        activeButton.addClass("active-tab");
        // $('#all-educators, #create-educator').hide();
        showDiv.show();
        //$("#educator_details").show();
    }

    function closeTab(Button, hideDiv) {
        Button.removeClass("active-tab");
        hideDiv.hide();
        $("#multistepsform")[0].reset();
        $("#password_strength").empty();
        $("#classrooms-list").empty();
        $(".toggle-classroom-educator")
            .removeClass("active")
            .find(".cb-value")
            .prop("checked", false);
        resetForm();
        resetToFirstFieldsetGlobal();
    }

    $(".manage-educators button.all-educators").addClass("active-tab");

    // Click event for create-educator button
    $(".create-educator").click(function () {
        showTab($(this), $("#create-educator"));
    });

    $(".close-btn-edu").click(function () {
        closeTab($(".create-educator"), $("#create-educator"));
    });

    function validateFields(fieldset) {
        var isValid = true;
        fieldset.find("input, select").each(function () {
            if (!this.checkValidity()) {
                isValid = false;
                $(this).addClass("invalid");
                $(this)[0].reportValidity(); // Triggers the browser's built-in validation popup
            } else {
                $(this).removeClass("invalid");
            }
        });
        return isValid;
    }
  
    /* Manage Educator Classrooms on Create Educator page */
    /*  $('fieldset#classrooms_setup').find('.toggle-classroom-educator').on('click', function () {
           var $this = $(this);
       
           $this.toggleClass('active');
           $this.closest('tr.classroom').toggleClass('selected');
       
           if ($this.hasClass('active')) {
               $this.attr('data-bp-tooltip', MTE_data.remove_classroom);
               $this.find('.bp-screen-reader-text').text(MTE_data.remove_classroom);
           } else {
               $this.attr('data-bp-tooltip', MTE_data.assign_classroom);
               $this.find('.bp-screen-reader-text').text(MTE_data.assign_classroom);
           }
       
           $('#confirm-classroom-selection').fadeIn();
       }); */
// Simple click handler for the new toggle buttons
$(document).on("click", ".new-educator-classroom-toggle", function(event) {
    event.preventDefault();
    event.stopPropagation();
    
    var $toggleBtn = $(this);
    var classroomId = $toggleBtn.data("classroom-id");
    var classroomName = $toggleBtn.data("classroom-name");
    var $checkbox = $toggleBtn.find('input.new-educator-checkbox');
    
    // Get current state
    var isCurrentlySelected = $toggleBtn.attr("data-educator-selected") === "true";
    console.log("🎯 TARGETING BUTTON: ", $toggleBtn[0]);
    console.log(" for classroom:", classroomName, "ID:", classroomId);
    console.log("Before toggle - isActive:", isCurrentlySelected, "for classroom:", classroomName);
    
    // Find all matching toggles for this classroom (to keep them in sync)
    var $allMatchingToggles = $(".new-educator-classroom-toggle[data-classroom-id='" + classroomId + "']");
    console.log("🔍 Found", $allMatchingToggles.length, "buttons with the same classroom ID");
    
    // Toggle the state
    if (isCurrentlySelected) {
        // Deselect the classroom
        $allMatchingToggles.each(function() {
            // Update toggle button
            $(this).attr("data-educator-selected", "false");
            // Update checkbox
            $(this).find('input.new-educator-checkbox').prop("checked", false);
            // Update parent classroom div
            $(this).closest(".classroom").removeClass("selected");
            // Update tooltip
            $(this).attr("data-bp-tooltip", "Assign educator to this classroom");
        });
        console.log("✅ Deselected ALL instances of classroom:", classroomName, "ID:", classroomId);
    } else {
        // Select the classroom
        $allMatchingToggles.each(function() {
            // Update toggle button
            $(this).attr("data-educator-selected", "true");
            // Update checkbox
            $(this).find('input.new-educator-checkbox').prop("checked", true);
            // Update parent classroom div
            $(this).closest(".classroom").addClass("selected");
            // Update tooltip
            $(this).attr("data-bp-tooltip", "Remove educator from this classroom");
        });
        console.log("✅ Selected ALL instances of classroom:", classroomName, "ID:", classroomId);
    }
    
    // Final state check for this button
    var finalButtonState = $toggleBtn.attr("data-educator-selected") === "true";
    var finalCheckboxState = $checkbox.prop("checked");
    console.log("After toggle - final button state:", finalButtonState);
    console.log("After toggle - final checkbox state:", finalCheckboxState);
    
    // Update selection count
    updateSelectionCount();
    
    return false;
});

// Function to count and log selected classrooms
function updateSelectionCount() {
    var selectedCount = 0;
    var totalCount = 0;
    var selectedIds = [];
    var seenIds = {};
    
    // Count classrooms based on checkbox state
    $("#multistepsform .new-educator-checkbox").each(function() {
        var id = $(this).val();
        
        // Only count each classroom once
        if (id && !seenIds[id]) {
            seenIds[id] = true;
            totalCount++;
            
            if ($(this).prop("checked")) {
                selectedCount++;
                selectedIds.push(id);
            }
        }
    });
    
    console.log("📊 Selection count - Selected:", selectedCount, "of", totalCount, "unique classrooms");
    console.log("📊 Selected classroom IDs:", selectedIds);
    
    // Show/hide confirmation button based on selection
    if (selectedCount > 0) {
        $("#confirm-classroom-selection").fadeIn();
    } else {
        $("#confirm-classroom-selection").fadeOut();
        console.log("✅ No active buttons found - all classrooms are deselected");
    }
    
    return selectedIds;
}

    function resetForm() {
        $("form#multistepsform").trigger("reset");
        
        // Clear classroom selections properly for the new toggle approach
        $(".new-educator-classroom-toggle").attr("data-educator-selected", "false");
        $(".classroom").removeClass("selected");
        $(".new-educator-checkbox").prop("checked", false);
        
        // Reset form fields
        $("#educator_email").val("").attr("placeholder", MTE_data.educator_email_placeholder || "Ex. educator@bizworld.org");
        $("#educator_password").val("").attr("placeholder", "*****************");
        $("#password_strength").text("");
        
        // Clear global variables
        ClassroomIds = [];
        school_id = undefined;
        school_name = undefined;
        EducatorPasswordValue = undefined;
    }

    function resetToFirstFieldsetGlobal() {
        // Hide all fieldsets
        $("fieldset").hide();

        // Show the first fieldset and style it correctly
        $("#educator_details").show();
        $("#educator_details").css({
            display: "flex",
            left: "0%",
            opacity: 1,
            transform: "scale(1)",
            position: "absolute",
        });

        $("fieldset").css({
            transform: "scale(1)",
            opacity: 1,
            left: "0%",
        });
    }
  
    function randomPassword(length) {
        var chars = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_+~`|}{[]:;?><,./-=";
        var password = "";
        for (var i = 0; i < length; i++) {
            var randomIndex = Math.floor(Math.random() * chars.length);
            password += chars[randomIndex];
        }
        return password;
    }

    function getPasswordStrength(password) {
        var strength = 0;
        if (password.length >= 8) strength++;
        if (password.match(/[a-z]/)) strength++;
        if (password.match(/[A-Z]/)) strength++;
        if (password.match(/[0-9]/)) strength++;
        if (password.match(/[^a-zA-Z0-9]/)) strength++;
        return strength;
    }

    function validatePasswordStrength(password) {
        var strength = getPasswordStrength(password);
        var $passwordStrength = $("#password_strength");

        if (strength >= 4) {
            $passwordStrength
                .text(MTE_data.strong_educator_password)
                .css("color", "green");
        } else {
            $passwordStrength
                .text(MTE_data.weak_educator_password)
                .css("color", "red");
        }
    }

    $("#generate_educator_password").on("click", function () {
        var newPassword = randomPassword(10);
        EducatorPassword = $("fieldset#educator_details").find("#educator_password");
        EducatorPassword.val(newPassword).trigger("change");
        EducatorPasswordValue = newPassword;
        validatePasswordStrength(newPassword);
    });
    $(".fieldset-footer .next").click(function () {
        if (animating) return false;

        current_fs = $(this).closest("fieldset");
        next_fs = current_fs.next();

        // Validate fields
        if (!validateFields(current_fs)) {
            return false;
        }

        // educator details
        if (current_fs.attr("id") === "educator_details") {
            var educatorDetails = $(this).closest("fieldset#educator_details");
            school_id = $(educatorDetails).find("#educator_school").data("school_id");
            school_name = $(educatorDetails).find("#educator_school").text();
            EducatorFirstName = $(educatorDetails).find("#educator_firstname").val();
            EducatorLastName = $(educatorDetails).find("#educator_lastname").val();

            EducatorPasswordValue = $(EducatorPassword).val();

            $("#educator_password").on("input", function () {
                var password = $(this).val();
                validatePasswordStrength(password);
            });

            $("#educator_form").on("submit", function (event) {
                var password = $("#EducatorPassword").val();
                var strength = getPasswordStrength(password);

                if (strength < 4) {
                    event.preventDefault();
                    alert("Please generate a stronger password.");
                }
            });
        }

        // educator credentials
        if (current_fs.attr("id") === "educator_details") {
            var educatorCredentials = $(this).closest("fieldset#educator_details");
            EducatorEmail = $(educatorCredentials).find("#educator_email").val();
            EducatorPassword = $(educatorCredentials)
                .find("#educator_password")
                .val();
        }

        animating = true;
  
        // Activate next step on progressbar using the index of next_fs
        $("#progressbar li").eq($("fieldset").index(next_fs)).addClass("active");

        // Show the next fieldset
        next_fs.show();
        next_fs.css("display", "flex");
        // Hide the current fieldset with style
        current_fs.animate(
            { opacity: 0 },
            {
                step: function (now, mx) {
                    // As the opacity of current_fs reduces to 0 - stored in "now"
                    // 1. Scale current_fs down to 80%
                    scale = 1 - (1 - now) * 0.2;
                    // 2. Bring next_fs from the right(50%)
                    left = now * 50 + "%";
                    // 3. Increase opacity of next_fs to 1 as it moves in
                    opacity = 1 - now;
                    current_fs.css({
                        transform: "scale(" + scale + ")",
                        position: "absolute",
                    });
                    //current_fs.css({ 'position': 'relative' });
                    next_fs.css({ left: left, opacity: opacity });
                },
                duration: 800,
                complete: function () {
                    current_fs.hide();
                    animating = false;
                },
                easing: "easeInOutBack",
            }
        );
    });
  
    $(".fieldset-footer .previous").click(function () {
        if (animating) return false;
        animating = true;

        current_fs = $(this).closest("fieldset");
        previous_fs = current_fs.prev();

        // De-activate current step on progressbar
        $("#progressbar li")
            .eq($("fieldset").index(current_fs))
            .removeClass("active");

        // Show the previous fieldset
        previous_fs.show();
        previous_fs.css("display", "flex");
        // Hide the current fieldset with style
        current_fs.animate(
            { opacity: 0 },
            {
                step: function (now, mx) {
                    // As the opacity of current_fs reduces to 0 - stored in "now"
                    // 1. Scale previous_fs from 80% to 100%
                    scale = 0.8 + (1 - now) * 0.2;
                    // 2. Take current_fs to the right(50%) - from 0%
                    left = (1 - now) * 50 + "%";
                    // 3. Increase opacity of previous_fs to 1 as it moves in
                    opacity = 1 - now;
                    current_fs.css({ left: left });
                    previous_fs.css({
                        transform: "scale(" + scale + ")",
                        opacity: opacity,
                    });
                },
                duration: 800,
                complete: function () {
                    current_fs.hide();
                    animating = false;
                },
                easing: "easeInOutBack",
            }
        );
    });
    $(document).on("click", ".submit-create-educator", function (e) {
        const current_fs = $(this).closest("fieldset");
        const security = $(this).data("security");

        e.preventDefault();

        // Check if we're in classroom mode (educator_details fieldset) or school mode (classrooms_setup fieldset)
        if (current_fs.attr("id") === "educator_details") {
            // Classroom mode - direct submit from first fieldset
            handleClassroomModeSubmit(current_fs, security);
        } else if (current_fs.attr("id") === "classrooms_setup") {
            // School mode - submit from classroom selection fieldset
            handleSchoolModeSubmit(current_fs, security);
        }
    });

    function handleClassroomModeSubmit(current_fs, security) {
        // Field values
        const EducatorFirstName = $("#educator_firstname").val().trim();
        const EducatorLastName = $("#educator_lastname").val().trim();
        const EducatorEmail = $("#educator_email").val().trim();
        const EducatorPassword = $("#educator_password").val().trim();
        
        // Validate fields
        if (!EducatorFirstName)
            return showError(MTE_data.missing_educator_first_name);
        if (!EducatorLastName)
            return showError(MTE_data.missing_educator_last_name);
        if (!EducatorEmail) 
            return showError(MTE_data.missing_educator_email);
        if (!EducatorPassword) 
            return showError(MTE_data.missing_educator_password);

        // In classroom mode, educator is assigned to current classroom automatically
        ClassroomIds = []; // No specific classroom selection needed

        // Get school info from the current context
        school_id = $("#educator_school").data("school_id");
        school_name = $("#educator_school").text();
        
        console.log("Classroom mode - School:", school_name, "ID:", school_id);
        
        submitEducatorForm(current_fs, security, EducatorFirstName, EducatorLastName, EducatorEmail, EducatorPassword);
    }

    function handleSchoolModeSubmit(current_fs, security) {
        // Field values
        const EducatorFirstName = $("#educator_firstname").val().trim();
        const EducatorLastName = $("#educator_lastname").val().trim();
        const EducatorEmail = $("#educator_email").val().trim();
        const EducatorPassword = $("#educator_password").val().trim();
        
        // Validate fields
        if (!EducatorFirstName)
            return showError(MTE_data.missing_educator_first_name);
        if (!EducatorLastName)
            return showError(MTE_data.missing_educator_last_name);
        if (!EducatorEmail) 
            return showError(MTE_data.missing_educator_email);
        if (!EducatorPassword) 
            return showError(MTE_data.missing_educator_password);

        // Collect selected classrooms using the checked checkboxes
        ClassroomIds = [];
        var seenIds = {};
        
        $("#multistepsform fieldset#classrooms_setup .new-educator-checkbox:checked").each(function () {
            var classroomId = $(this).val();
            if (classroomId && !seenIds[classroomId]) {
                ClassroomIds.push(classroomId);
                seenIds[classroomId] = true;
            }
        });

        console.log("Selected Unique Classroom IDs:", ClassroomIds);

        submitEducatorForm(current_fs, security, EducatorFirstName, EducatorLastName, EducatorEmail, EducatorPassword);
    }

    function submitEducatorForm(current_fs, security, EducatorFirstName, EducatorLastName, EducatorEmail, EducatorPassword) {
        // UI Setup
        const title = current_fs.find("h2.bb-bp-group-title");
        const notice = current_fs.find(".notice");
        const footer = current_fs.find(".fieldset-footer");

        // Hide form content and show processing message
        current_fs.find(".classrooms-list, .classrooms-notice, .no-classrooms-list").hide();
        footer.find(".submit-create-educator").hide();
        title.text("Creating Educator...");
        notice.html('<div class="processing-message">Please wait while we create the educator account...</div>')
            .removeClass("error success").addClass("processing").fadeIn();

        // Submit via AJAX
        $.ajax({
            url: ajaxurl,
            type: "post",
            dataType: "json",
            data: {
                action: "create_educator",
                security,
                payload: "create_educator_payload",
                school_id,
                school_name,
                EducatorFirstName,
                EducatorLastName,
                EducatorEmail,
                EducatorPassword,
                ClassroomIds,
            },
            success: function (result) {
                if (!result.success) {
                    return handleFormError(result.data || "Unknown error occurred", current_fs, security);
                }

                // Get the actual data from the response
                const responseData = result.data;

                // Show success message
                title.removeClass("error").addClass("success").text("Educator Created Successfully!");
                notice.html(`
                    <div class="success-message">
                        <p><strong>${responseData.educator_name || (EducatorFirstName + ' ' + EducatorLastName)}</strong> has been created successfully.</p>
                    </div>
                `).removeClass("processing error").addClass("success").fadeIn();

                // Show create new educator button
                footer.html(`
                    <button class="button" id="create-new-educator-btn" type="button">
                        Create Another Educator
                    </button>
                `);

                // Handle create new educator
                $("#create-new-educator-btn").click(function() {
                    resetEducatorForm(current_fs, security);
                });

                setTimeout(() => {
                    window.location.reload();
                }, 2500);
                
                // No educators list refresh for now to avoid confusion - 
                // we reload page because whoever worked this didn't do it right
                // and we need to fix that properly later. 
                //     setTimeout(function() {
                //         refreshEducatorsList();
                //     }, 1000);
                },
            error: function (xhr) {
                handleFormError(
                    MTE_data.choose_different_educator_name || xhr.responseText || "An error occurred while creating the educator.",
                    current_fs,
                    security
                );
            },
        });
    }

    function resetEducatorForm(current_fs, security) {
        // Reset global variables to initial state
        school_id = undefined;
        school_name = undefined;
        EducatorPasswordValue = undefined;
        ClassroomIds = [];

        // Reset form
        $("#multistepsform")[0].reset();
        $("#password_strength").empty();

        // Reset classroom selections for the new toggle approach
        $(".new-educator-classroom-toggle").attr("data-educator-selected", "false");
        $(".classroom").removeClass("selected");
        $(".new-educator-checkbox").prop("checked", false);

        // Reset notices and messages
        const notice = current_fs.find(".notice");
        const title = current_fs.find("h2.bb-bp-group-title");
        const footer = current_fs.find(".fieldset-footer");
        
        notice.hide().removeClass("success error processing");
        title.removeClass("success error").text($("#educator_school").text());

        // Show form content again
        current_fs.find(".classrooms-list, .classrooms-notice, .no-classrooms-list").show();

        // Reset to first fieldset
        resetToFirstFieldsetGlobal();

        // Restore original footer
        footer.html(`
            <button class="button submit-create-educator" data-security="${security}" type="button">
                Create Educator
            </button>
            <button class="button" style="display: none;" id="create-new-educator" type="button">
                Create New educator
            </button>
        `);
    }

    function handleFormError(message, current_fs, security) {
        const title = current_fs.find("h2.bb-bp-group-title");
        const notice = current_fs.find(".notice");
        const footer = current_fs.find(".fieldset-footer");

        title.removeClass("success").addClass("error").text("Error Creating Educator");
        notice.html(`
            <div class="error-message">
                <p>${message}</p>
            </div>
        `).removeClass("processing success").addClass("error").fadeIn();

        // Show try again button
        footer.html(`
            <button class="button" id="try-again-educator" type="button">
                Try Again
            </button>
        `);

        // Handle try again
        $("#try-again-educator").click(function() {
            resetEducatorForm(current_fs, security);
        });
    }

    // Helper: Error message
    function showError(message) {
        $(document).trigger("bb_trigger_toast_message", [
            "",
            `<div>${message}</div>`,
            "error",
            null,
            true,
        ]);
    }
    // Function to refresh the educators list
    function refreshEducatorsList() {
        if ($("#all-educators").length > 0) {
            // Show a loading indicator
            const $allEducators = $("#all-educators");
            const originalContent = $allEducators.html();

            $allEducators.html('<div style="text-align: center; padding: 20px;">Updating educators list...</div>');

            $.ajax({
                url: window.location.href,
                type: 'GET',
                success: function(data) {
                    const newContent = $(data).find('#all-educators').html();
                    if (newContent) {
                        $allEducators.html(newContent);

                        // Show a brief success notification
                        $(document).trigger('bb_trigger_toast_message', [
                            '',
                            '<div>Educators list updated successfully!</div>',
                            'success',
                            null,
                            true,
                        ]);
                    } else {
                        $allEducators.html(originalContent);
                    }
                },
                error: function() {
                    // Restore original content on error
                    $allEducators.html(originalContent);

                    // Show error notification
                    $(document).trigger('bb_trigger_toast_message', [
                        '',
                        '<div>Failed to refresh list. Please reload the page.</div>',
                        'error',
                        null,
                        true,
                    ]);
                }
            });
        }
    } 
});
  