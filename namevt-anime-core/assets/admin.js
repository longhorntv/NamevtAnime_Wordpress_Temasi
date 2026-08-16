(function ($) {
	'use strict';

	$(function () {
		var mediaFrame;
		var mediaField;
		var subtitleFrame;
		var subtitleRow;

		$('[data-nva-media-select]').on('click', function (event) {
			event.preventDefault();
			mediaField = $(this).closest('[data-nva-media-field]');
			if (!mediaField.length) {
				return;
			}
			if (mediaFrame) {
				mediaFrame.open();
				return;
			}

			mediaFrame = wp.media({
				title: NVACoreAdmin.chooseImage,
				button: { text: NVACoreAdmin.useImage },
				library: { type: 'image' },
				multiple: false
			});

			mediaFrame.on('select', function () {
				var attachment = mediaFrame.state().get('selection').first().toJSON();
				mediaField.find('[data-nva-media-input]').val(attachment.id);
				mediaField.find('[data-nva-media-preview]').html($('<img>', { src: attachment.sizes && attachment.sizes.medium ? attachment.sizes.medium.url : attachment.url, alt: '' }));
			});

			mediaFrame.open();
		});

		$('[data-nva-media-remove]').on('click', function (event) {
			event.preventDefault();
			var field = $(this).closest('[data-nva-media-field]');
			field.find('[data-nva-media-input]').val('');
			field.find('[data-nva-media-preview]').empty();
		});

		$('[data-nva-add-source]').on('click', function () {
			var rows = $('[data-nva-source-rows]');
			var template = $('#tmpl-nva-source-row').html().replaceAll('{{INDEX}}', String(Date.now()));
			rows.append(template);
		});

		$(document).on('click', '[data-nva-add-subtitle]', function () {
			var sourceRow = $(this).closest('[data-nva-source-row]');
			var sourceKey = String(sourceRow.data('source-key'));
			var trackKey = String(Date.now());
			var template = $('#tmpl-nva-subtitle-row').html()
				.replaceAll('{{SOURCE}}', sourceKey)
				.replaceAll('{{TRACK}}', trackKey);
			sourceRow.find('[data-nva-subtitle-rows]').first().append(template);
		});

		$(document).on('click', '[data-nva-subtitle-select]', function (event) {
			event.preventDefault();
			subtitleRow = $(this).closest('[data-nva-subtitle-row]');

			if (!subtitleFrame) {
				subtitleFrame = wp.media({
					title: NVACoreAdmin.chooseSubtitle,
					button: { text: NVACoreAdmin.useSubtitle },
					library: { type: 'text/vtt' },
					multiple: false
				});

				subtitleFrame.on('select', function () {
					var attachment = subtitleFrame.state().get('selection').first().toJSON();
					var filename = attachment.filename || String(attachment.url || '').split('/').pop().split('?')[0];
					if (attachment.mime !== 'text/vtt' || !/\.vtt$/i.test(filename)) {
						window.alert(NVACoreAdmin.invalidSubtitle);
						return;
					}

					subtitleRow.find('[data-nva-subtitle-attachment]').val(String(attachment.id));
					subtitleRow.find('[data-nva-subtitle-filename]').text(filename);
					subtitleRow.find('[data-nva-subtitle-file-remove]').prop('hidden', false);
				});
			}

			subtitleFrame.open();
		});

		$(document).on('click', '[data-nva-subtitle-file-remove]', function (event) {
			event.preventDefault();
			var row = $(this).closest('[data-nva-subtitle-row]');
			row.find('[data-nva-subtitle-attachment]').val('');
			row.find('[data-nva-subtitle-filename]').text(NVACoreAdmin.noSubtitle);
			$(this).prop('hidden', true);
		});

		$(document).on('click', '[data-nva-remove-source]', function () {
			$(this).closest('[data-nva-source-row]').remove();
		});

		$(document).on('click', '[data-nva-remove-subtitle]', function () {
			$(this).closest('[data-nva-subtitle-row]').remove();
		});
	});
})(jQuery);
