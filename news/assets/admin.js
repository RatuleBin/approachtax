(function ($) {
	'use strict';
	// Category cards: highlight the chosen one and show the matching "Source details" fields.
	function sync() {
		var cat = $('input[name="tn_cat"]:checked').val();
		$('.tn-cat').removeClass('is-on').has('input:checked').addClass('is-on');
		$('.tn-source').each(function () {
			$(this).prop('hidden', $(this).data('tn-for') !== cat);
		});
	}
	$(document).on('change', 'input[name="tn_cat"]', sync);
	$(sync);

	// IRS feed and key-date repeater rows.
	$(document).on('click', '[data-tn-add-row]', function (e) {
		e.preventDefault();
		var $tbody = $($(this).data('tn-add-row'));
		var $row = $tbody.find('tr').first().clone();
		$row.find('input').val('');
		$tbody.append($row);
	});
	$(document).on('click', '[data-tn-del-row]', function (e) {
		e.preventDefault();
		var $tr = $(this).closest('tr');
		if ($tr.siblings('tr').length) { $tr.remove(); } else { $tr.find('input').val(''); }
	});
})(jQuery);
