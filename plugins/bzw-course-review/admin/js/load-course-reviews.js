jQuery(document).ready(
	function () {
		if (document.getElementsByClassName('bzw_course_student_review').length > 0) {
			var prev = {
				pointerEvents: 'all',
				background: document.getElementsByClassName('bzw_course_student_review')[0].style.background,
				opacity: 1,
				height: 'auto',
			};
			var ajx = jQuery.ajax(
				{
					url: bzw_cr_ajax.ajax_url,
					type: 'POST',
					data: {
						'action': bzw_cr_ajax.action,
						'security': bzw_cr_ajax.nonce,
						'course_id': bzw_cr_ajax.course_id
					},
					beforeSend: function () {
						jQuery('.bzw_course_student_review').css(
							{
								pointerEvents: 'none',
								backgroundImage: "url(" + bzw_cr_ajax.loader_url + ")",
								backgroundRepeat: "no-repeat",
								backgroundPosition: "center",
								opacity: '0.75',
								height: '100px',
							}
						);
					}
				}
			).done(
				function (data) {
					jQuery('.bzw_course_student_review').css(prev);
				}
			);

		}

	}
);
;
