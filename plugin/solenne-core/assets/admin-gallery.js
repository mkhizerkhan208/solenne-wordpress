/* Residence gallery picker: media-library frame, sortable thumbnails, hidden CSV of attachment IDs. */
(function ($) {
	$(function () {
		const $list = $('[data-solenne-gallery]');
		const $input = $('[data-solenne-gallery-input]');
		if (!$list.length) return;

		const sync = () => {
			$input.val($list.children('li').map((_, li) => $(li).data('id')).get().join(','));
		};

		$list.sortable({ update: sync, tolerance: 'pointer' });
		$list.on('click', '.solenne-mb__remove', function () {
			$(this).closest('li').remove();
			sync();
		});

		let frame;
		$('[data-solenne-gallery-add]').on('click', (e) => {
			e.preventDefault();
			if (!frame) {
				frame = wp.media({ title: 'Residence gallery', button: { text: 'Add to gallery' }, multiple: 'add', library: { type: 'image' } });
				frame.on('select', () => {
					frame.state().get('selection').each((att) => {
						const a = att.toJSON();
						if ($list.children(`[data-id="${a.id}"]`).length) return;
						const src = (a.sizes && (a.sizes.thumbnail || a.sizes.medium) || a).url;
						$list.append(`<li data-id="${a.id}"><img src="${src}" alt=""><button type="button" class="solenne-mb__remove" aria-label="Remove image">×</button></li>`);
					});
					sync();
				});
			}
			frame.open();
		});
	});
})(jQuery);
