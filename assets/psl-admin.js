/* Slaid Utama Masjid — wp-admin: media picker, layout-dependent fields, drag-to-reorder list */
jQuery(function ($) {
	'use strict';

	// ---- media picker
	$(document).on('click', '.psl-pick', function (e) {
		e.preventDefault();
		var $box = $(this).closest('.psl-media');
		var frame = wp.media({ title: 'Pilih gambar slaid', button: { text: 'Guna gambar ini' }, library: { type: 'image' }, multiple: false });
		frame.on('select', function () {
			var a = frame.state().get('selection').first().toJSON();
			var url = (a.sizes && (a.sizes.medium_large || a.sizes.large || a.sizes.full) || a).url;
			$box.find('input[type=hidden]').val(a.id);
			$box.find('.psl-media-prev').html($('<img alt="">').attr('src', url));
			$box.find('.psl-pick').html('<i class="fa-solid fa-upload"></i> Tukar gambar');
			$box.find('.psl-clear').prop('hidden', false);
		});
		frame.open();
	});
	$(document).on('click', '.psl-clear', function (e) {
		e.preventDefault();
		var $box = $(this).closest('.psl-media');
		$box.find('input[type=hidden]').val('0');
		$box.find('.psl-media-prev').html('<span><i class="fa-regular fa-image"></i> Tiada gambar</span>');
		$box.find('.psl-pick').html('<i class="fa-solid fa-upload"></i> Pilih / muat naik gambar');
		$(this).prop('hidden', true);
	});

	// ---- show only the fields that apply to the chosen layout
	function layout() {
		var j = $('input[name="psl[jenis]"]:checked').val() || 'sisi';
		$('.psl-only').each(function () { $(this).toggle((' ' + $(this).data('for') + ' ').indexOf(' ' + j + ' ') > -1); });
		$('#titlediv').toggleClass('psl-title-optional', j === 'banner');
	}
	$(document).on('change', 'input[name="psl[jenis]"]', layout);
	layout();

	// ---- drag-to-reorder on the "Semua Slaid" list
	var $tb = $('body.post-type-mp_slaid.edit-php #the-list');
	if ($tb.length && window.PSL_ADMIN) {
		$tb.sortable({
			handle: '.psl-grip', axis: 'y', items: '> tr', placeholder: 'psl-row-ph', forcePlaceholderSize: true,
			helper: function (e, tr) { var $o = tr.children(), $h = tr.clone(); $h.children().each(function (i) { $(this).width($o.eq(i).width()); }); return $h; },
			update: function () {
				var ids = $tb.find('.psl-grip').map(function () { return $(this).data('id'); }).get();
				$.post(PSL_ADMIN.ajax, { action: 'psl_susun', _ajax_nonce: PSL_ADMIN.nonce, ids: ids }).done(function (r) {
					var $n = $('<div class="notice notice-success is-dismissible psl-saved"><p>Susunan slaid disimpan.</p></div>');
					$('.psl-saved').remove(); $('.wp-header-end').after($n); setTimeout(function () { $n.fadeOut(); }, 2500);
				}).fail(function () { alert('Susunan tidak dapat disimpan. Sila muat semula halaman.'); });
			}
		});
	}
});

jQuery(function ($) {
	$(document).on('click', '.psl-copy', function () {
		var v = $(this).data('copy'), $b = $(this), o = $b.html();
		(navigator.clipboard ? navigator.clipboard.writeText(v) : Promise.reject()).then(function () { $b.text('Disalin ✓'); setTimeout(function () { $b.html(o); }, 1500); }, function () { window.prompt('Salin:', v); });
	});
});
