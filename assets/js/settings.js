(function ($) {
	'use strict';

	var STORAGE_KEY = 'is_this_prod_active_tab';

	function activateTab($tabs, $panels, envKey) {
		var $targetTab = $tabs.filter('[data-env="' + envKey + '"]');
		var $targetPanel = $panels.filter('[data-env="' + envKey + '"]');

		if (!$targetTab.length || !$targetPanel.length) {
			return;
		}

		$tabs
			.removeClass('nav-tab-active')
			.attr('aria-selected', 'false');

		$targetTab
			.addClass('nav-tab-active')
			.attr('aria-selected', 'true');

		$panels.attr('hidden', true);
		$targetPanel.removeAttr('hidden');
	}

	function updateColorPreview(envKey, fieldKey, color) {
		if (!envKey || !color) {
			return;
		}

		var $previewTargets = $(
			'.is-this-prod-preview-badge[data-env="' +
				envKey +
				'"], .is-this-prod-preview-banner[data-env="' +
				envKey +
				'"]'
		);

		if (fieldKey === 'bg_color') {
			$('.is-this-prod-tab-dot[data-env="' + envKey + '"]').css(
				'background-color',
				color
			);
			$previewTargets.css('background-color', color);
		} else if (fieldKey === 'text_color') {
			$previewTargets.css('color', color);
		}
	}

	$(function () {
		var $tabs = $('.is-this-prod-tab');
		var $panels = $('.is-this-prod-tab-panel');

		// Color pickers with live preview and tab dot sync.
		$('.is-this-prod-color-picker').each(function () {
			var $input = $(this);
			var envKey = $input.data('env');
			var fieldKey = $input.data('field');
			var defaultColor = $input.data('default-color');

			$input.wpColorPicker({
				change: function (event, ui) {
					updateColorPreview(envKey, fieldKey, ui.color.toString());
				},
				clear: function () {
					updateColorPreview(envKey, fieldKey, defaultColor);
				},
			});
		});

		// Text inputs live preview.
		$('.is-this-prod-preview-text').on('input', function () {
			var $input = $(this);
			var envKey = $input.data('env');
			var fieldKey = $input.data('field');
			var defaultLabel = $input.data('default-label') || '';
			var trimmed = $.trim($input.val());
			var display = trimmed !== '' ? trimmed : defaultLabel;

			if (fieldKey === 'admin_bar_label') {
				$('.is-this-prod-preview-badge[data-env="' + envKey + '"]').text(display);
			} else if (fieldKey === 'login_label') {
				$('.is-this-prod-preview-banner[data-env="' + envKey + '"]').text(display);
			}
		});

		// Visibility checkboxes live preview.
		$('.is-this-prod-preview-toggle').on('change', function () {
			var $checkbox = $(this);
			var envKey = $checkbox.data('env');
			var fieldKey = $checkbox.data('field');
			var isChecked = $checkbox.is(':checked');

			if (fieldKey === 'show_admin_bar') {
				$('.is-this-prod-preview-badge[data-env="' + envKey + '"]').prop(
					'hidden',
					!isChecked
				);
				$(
					'.is-this-prod-preview-hidden--admin-bar[data-env="' + envKey + '"]'
				).prop('hidden', isChecked);
			} else if (fieldKey === 'show_login') {
				$('.is-this-prod-preview-banner[data-env="' + envKey + '"]').prop(
					'hidden',
					!isChecked
				);
				$(
					'.is-this-prod-preview-hidden--login[data-env="' + envKey + '"]'
				).prop('hidden', isChecked);
			}
		});

		// Tab navigation with post-save restoration.
		if ($tabs.length && $panels.length) {
			var params = new URLSearchParams(window.location.search);
			if (params.get('settings-updated') === 'true') {
				try {
					var savedTab = window.sessionStorage.getItem(STORAGE_KEY);
					if (savedTab) {
						activateTab($tabs, $panels, savedTab);
					}
				} catch (e) {
					// Ignore storage access errors.
				}
			}

			$tabs.on('click', function (event) {
				event.preventDefault();
				var envKey = $(this).data('env');
				activateTab($tabs, $panels, envKey);

				try {
					window.sessionStorage.setItem(STORAGE_KEY, envKey);
				} catch (e) {
					// Ignore storage access errors.
				}
			});
		}
	});
})(jQuery);
