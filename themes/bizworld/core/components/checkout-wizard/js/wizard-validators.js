(function($) {
    'use strict';

    $(document).ready(function() {
        var typingTimer;
        var doneTypingInterval = 600; // ms
        var $schoolNameInput = $('#bzw-school-name');
        var $submitBtn = $('#bzw-submit-form');
        var $schoolNameMsg = $('<div id="bzw-school-name-msg" style="margin-top:8px;"></div>');
        $schoolNameInput.after($schoolNameMsg);

        $schoolNameInput.on('input', function() {
            clearTimeout(typingTimer);
            // $submitBtn.prop('disabled', true);
            $schoolNameMsg.text('Checking school name...');
            typingTimer = setTimeout(function() {
                var schoolName = $schoolNameInput.val().trim();
                if (schoolName.length < 3) {
                    $schoolNameMsg.text('Please enter at least 3 characters.');
                    $submitBtn.prop('disabled', true);
                    return;
                }
                checkIfSchoolNameExists(schoolName, function(response) {
                    if (response.success) {
                        if (response.data && response.data.exists) {
                            if (typeof Swal !== 'undefined') {
                                // Build message with state information if available
                                let stateInfo = '';
                                if (response.data.state) {
                                    stateInfo = `<br>This school is located in ${response.data.state_full}.`;
                                }
                                
                                Swal.fire({
                                    title: 'School Already Exists',
                                    html: `A school with this name already exists.${stateInfo}<br>Do you belong here? If yes, <a href="/contact">contact us</a>.`,
                                    icon: 'info',
                                    confirmButtonText: 'No, I want to create a new school',
                                    confirmButtonColor: '#3085d6'
                                });
                            } else {
                                // Build message with state information if available
                                let stateInfo = '';
                                if (response.data.state) {
                                    stateInfo = `<br>This school is located in ${response.data.state_full}.`;
                                }
                                $schoolNameMsg.html(`A school with this name already exists.${stateInfo}<br>Do you belong here? If yes, <a href="/contact">contact us</a>.`);
                            }
                            $submitBtn.prop('disabled', true);
                        } else {
                            $schoolNameMsg.text('School name is available.');
                            $submitBtn.prop('disabled', false);
                            setTimeout(function() {
                                $schoolNameMsg.text('');
                            }, 2000);
                        }
                    } else {
                        $schoolNameMsg.text('Error checking school name.');
                        $submitBtn.prop('disabled', true);
                    }
                });
            }, doneTypingInterval);
        });

        $schoolNameInput.on('blur', function() {
            clearTimeout(typingTimer);
        });
    });
    /**
     * School name existence check logic for the wizard
     * Reusable function for modularity
     */
    let currentSchoolNameCheckRequest = null;
    window.checkIfSchoolNameExists = function(schoolName, callback) {
        if (currentSchoolNameCheckRequest !== null) {
            currentSchoolNameCheckRequest.abort();
            currentSchoolNameCheckRequest = null;
        }
        currentSchoolNameCheckRequest = $.ajax({
            url: typeof bzw_checkout_wizard !== 'undefined' ? bzw_checkout_wizard.ajax_url : '/wp-admin/admin-ajax.php',
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'bzw_check_school_name',
                nonce: typeof bzw_checkout_wizard !== 'undefined' ? bzw_checkout_wizard.nonce : '',
                school_name: schoolName
            },
            success: function(response) {
                currentSchoolNameCheckRequest = null;
                if (typeof callback === 'function') {
                    callback(response);
                }
            },
            error: function(xhr, status, error) {
                currentSchoolNameCheckRequest = null;
                if (typeof callback === 'function') {
                    callback({ success: false, error: error });
                }
            }
        });
    };

})(jQuery);
