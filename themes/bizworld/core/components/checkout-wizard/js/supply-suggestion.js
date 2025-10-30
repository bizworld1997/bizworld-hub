(function($) {
    'use strict';

    let debounceTimer = null;

    $(document).on('input change', '.bzw-students-count', function() {
        const $input = $(this);
        const $classroom = $input.closest('.bzw-classroom-item');

        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
            const count = parseInt($input.val()) || 0;
            const base = 36;
            const perPack = 36;

            const $packInput = $classroom.find('.bzw-supply-pack-input, .bzw-supply-pack-count');
            const $bookInput = $classroom.find('.bzw-supply-books-input, .bzw-supply-books-count');

            if (count <= base) {
                $classroom.removeData('suggestion-shown');
                $packInput.val(1);
                $bookInput.val(1);
                return;
            }

            if ($classroom.data('suggestion-shown')) return;

            const suggested = Math.ceil(count / perPack);
            const msg = `${suggested} Supply Packs and ${suggested} Workbooks recommended for ${count} students.`;

            $classroom.data('suggestion-shown', true);

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Supply Suggestion',
                    text: msg,
                    icon: 'info',
                    position: 'top-end',
                    showCancelButton: true,
                    confirmButtonText: 'Set it',
                    cancelButtonText: 'No thanks',
                    allowOutsideClick: false
                }).then((result) => {
                    if (result.isConfirmed) {
                        $packInput.val(suggested);
                        $bookInput.val(suggested);
                    }
                });
            } else {
                if (confirm(msg + '\nSet recommended values?')) {
                    $packInput.val(suggested);
                    $bookInput.val(suggested);
                }
            }
        }, 1000);
    });

})(jQuery);
