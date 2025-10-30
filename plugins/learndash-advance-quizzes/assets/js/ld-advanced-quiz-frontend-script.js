(function ($) {
    'use strict';

    /**
     * Refresh the page when restart quiz button is clicked.
     */
    $(document).ready(function () {
        $(document).find("input[name='restartQuiz']").on("click", function () {
            location.reload();
        });

        function editLabel(elm) {
            var jelm = $(elm);
            var htmlElm = jelm[0];
            $(htmlElm).hide();
            $(htmlElm).siblings('.edit').show();
            $(htmlElm).siblings('.edit').focus()
            var initial_text = $(htmlElm).text();
            $(htmlElm).siblings('.edit').focusout(function () {
                var editedInput = $(htmlElm).siblings('.edit').val();
                $(htmlElm).siblings('.edit').hide();
                if (editedInput != '') {
                    $(htmlElm).show().text(editedInput);
                }
                else {
                    $(htmlElm).show().text(initial_text);
                }
            });
        }
    });
})(jQuery);