(function ($) {
	'use strict';

	var STORAGE_KEY = 'is_this_prod_active_tab';
	var RESTORE_FLAG_KEY = 'is_this_prod_restore_tab';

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

	function syncAdminBarPreviewColors() {
		var adminBar = document.getElementById('wpadminbar');
		if (!adminBar || !window.getComputedStyle) {
			return;
		}

		var barStyles = window.getComputedStyle(adminBar);
		var bgColor = barStyles.backgroundColor;

		if (bgColor && bgColor !== 'transparent' && bgColor !== 'rgba(0, 0, 0, 0)') {
			$('.is-this-prod-preview-stage--admin-bar').css('background-color', bgColor);
		}

		var sampleItem = adminBar.querySelector('.ab-item');
		if (sampleItem) {
			var itemColor = window.getComputedStyle(sampleItem).color;
			if (itemColor) {
				$('.is-this-prod-preview-wp-mock').css('color', itemColor);
			}
		}
	}

	$(function () {
		var $tabs = $('.is-this-prod-tab');
		var $panels = $('.is-this-prod-tab-panel');

		syncAdminBarPreviewColors();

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

		// Tab navigation with reliable post-save / reload restoration.
		if ($tabs.length && $panels.length) {
			var params = new URLSearchParams(window.location.search);
			var isReload = false;
			try {
				var navEntries = window.performance && window.performance.getEntriesByType
					? window.performance.getEntriesByType('navigation')
					: [];
				if (navEntries.length && navEntries[0].type === 'reload') {
					isReload = true;
				}
			} catch (e) {
				// Ignore performance API errors.
			}

			try {
				var shouldRestore =
					params.get('settings-updated') === 'true' ||
					window.sessionStorage.getItem(RESTORE_FLAG_KEY) === '1' ||
					isReload;

				if (shouldRestore) {
					var savedTab = window.sessionStorage.getItem(STORAGE_KEY);
					if (savedTab) {
						activateTab($tabs, $panels, savedTab);
					}
					window.sessionStorage.removeItem(RESTORE_FLAG_KEY);
				}
			} catch (e) {
				// Ignore storage access errors.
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

			// Persist the currently active tab whenever any form on the settings page is submitted.
			$('.wrap form').on('submit', function () {
				var activeEnv = $tabs.filter('.nav-tab-active').data('env');
				if (activeEnv) {
					try {
						window.sessionStorage.setItem(STORAGE_KEY, activeEnv);
						window.sessionStorage.setItem(RESTORE_FLAG_KEY, '1');
					} catch (e) {
						// Ignore storage access errors.
					}
				}
			});
		}

		// Copy exported JSON to clipboard.
		var i18n = window.isThisProdSettings || {};
		var copyTimer = null;

		$('.is-this-prod-copy-json').on('click', function () {
			var $textarea = $('#is-this-prod-export-json');
			var $status = $('.is-this-prod-copy-status');
			var text = $textarea.val();

			if (!text) {
				return;
			}

			function showStatus(message) {
				$status.text(message);
				if (copyTimer) {
					window.clearTimeout(copyTimer);
				}
				copyTimer = window.setTimeout(function () {
					$status.text('');
				}, 2500);
			}

			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard
					.writeText(text)
					.then(function () {
						showStatus(i18n.copiedText || 'Copied!');
					})
					.catch(function () {
						showStatus(i18n.copyFailedText || 'Failed to copy.');
					});
			} else {
				$textarea.trigger('focus').trigger('select');
				try {
					document.execCommand('copy');
					showStatus(i18n.copiedText || 'Copied!');
				} catch (e) {
					showStatus(i18n.copyFailedText || 'Failed to copy.');
				}
			}
		});

		// Confirm before overwriting settings on import.
		$('.is-this-prod-import-form').on('submit', function (event) {
			var message =
				i18n.importConfirmText ||
				'Importing will overwrite your current plugin settings. Continue?';
			if (!window.confirm(message)) {
				event.preventDefault();
			}
		});
	});
})(jQuery);
