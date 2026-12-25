/* Display Prices - admin scripts */
(function () {
	'use strict';

	function ready(fn) {
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', fn);
		} else {
			fn();
		}
	}

	function hexToRgba(hex, percent) {
		hex = String(hex || '#111827').replace('#', '');
		if (hex.length === 3) {
			hex = hex[0] + hex[0] + hex[1] + hex[1] + hex[2] + hex[2];
		}
		if (hex.length !== 6) {
			hex = '111827';
		}
		var r = parseInt(hex.substring(0, 2), 16);
		var g = parseInt(hex.substring(2, 4), 16);
		var b = parseInt(hex.substring(4, 6), 16);
		var a = Math.max(0, Math.min(100, parseFloat(percent || 0))) / 100;
		return 'rgba(' + r + ', ' + g + ', ' + b + ', ' + a.toFixed(2).replace(/0+$/, '').replace(/\.$/, '') + ')';
	}

	function initTestConnection() {
		var button = document.getElementById('dp-test-connection');
		if (!button) {
			return;
		}
		var result = document.getElementById('dp-test-result');
		var config = window.DP_Admin || {};

		button.addEventListener('click', function () {
			var baseInput = document.getElementById('dp-api-base');
			var keyInput = document.getElementById('dp-api-key');
			var clearInput = document.querySelector('input[name="clear_key"]');

			var data = new FormData();
			data.append('action', 'dp_test_connection');
			data.append('nonce', config.nonce || '');
			data.append('api_base', baseInput ? baseInput.value : '');
			data.append('api_key', keyInput ? keyInput.value : '');
			data.append('clear_key', clearInput && clearInput.checked ? '1' : '0');

			button.disabled = true;
			if (result) {
				result.className = 'dp-test-result is-loading';
				result.textContent = config.testing || 'در حال بررسی اتصال...';
			}

			fetch(config.ajaxUrl || window.ajaxurl, {
				method: 'POST',
				credentials: 'same-origin',
				body: data
			})
				.then(function (response) {
					return response.json();
				})
				.then(function (json) {
					if (!result) {
						return;
					}
					var message = (json && json.data && json.data.message) ? json.data.message : (config.i18n ? config.i18n.testError : 'بررسی اتصال ناموفق بود.');
					result.textContent = message;
					result.className = 'dp-test-result ' + (json && json.success ? 'is-success' : 'is-error');
				})
				.catch(function () {
					if (result) {
						result.textContent = config.i18n ? config.i18n.testError : 'بررسی اتصال ناموفق بود.';
						result.className = 'dp-test-result is-error';
					}
				})
				.then(function () {
					button.disabled = false;
				});
		});
	}

	function initPasswordToggles() {
		Array.prototype.forEach.call(document.querySelectorAll('.dp-toggle-password'), function (button) {
			button.addEventListener('click', function () {
				var target = document.getElementById(button.getAttribute('data-target'));
				if (!target) {
					return;
				}
				if (target.type === 'password') {
					target.type = 'text';
					button.textContent = 'پنهان کردن کلید';
				} else {
					target.type = 'password';
					button.textContent = 'نمایش کلید';
				}
			});
		});
	}

	function fontStack(value, custom) {
		switch (value) {
			case 'vazirmatn':
				return '"Vazirmatn", Tahoma, sans-serif';
			case 'iransans':
				return '"IRANSans", "IRANSansX", Tahoma, sans-serif';
			case 'yekan':
				return '"Yekan Bakh", "Yekan", Tahoma, sans-serif';
			case 'sahel':
				return '"Sahel", Tahoma, sans-serif';
			case 'custom':
				return (custom ? '"' + custom.replace(/["';{}()]/g, '') + '", ' : '') + 'Tahoma, sans-serif';
			default:
				return 'system-ui, -apple-system, "Segoe UI", Tahoma, "Vazirmatn", "IRANSans", sans-serif';
		}
	}

	function initStylePreview() {
		var preview = document.querySelector('[data-dp-preview]');
		if (!preview) {
			return;
		}
		var form = preview.closest('form') || document;

		function refresh() {
			Array.prototype.forEach.call(form.querySelectorAll('[data-dp-var]'), function (input) {
				var value = input.value;
				if (input.getAttribute('data-unit')) {
					value = parseInt(value, 10) + input.getAttribute('data-unit');
				}
				preview.style.setProperty(input.getAttribute('data-dp-var'), value);
			});

			var shadowColor = form.querySelector('[data-dp-shadow-color]');
			var opacity = form.querySelector('[data-dp-opacity]');
			var shadowToggle = form.querySelector('[data-dp-shadow-toggle]');
			var rgba = hexToRgba(shadowColor ? shadowColor.value : '#111827', opacity ? opacity.value : 12);
			preview.style.setProperty('--dp-shadow-color', rgba);
			preview.style.setProperty('--dp-shadow', (!shadowToggle || shadowToggle.checked) ? '0 10px 30px ' + rgba : 'none');

			var primary = form.querySelector('[name="primary_color"]');
			if (primary) {
				preview.style.setProperty('--dp-primary-soft', hexToRgba(primary.value, 14));
			}

			var fontSelect = form.querySelector('[data-dp-font]');
			var customFont = form.querySelector('[data-dp-custom-font]');
			if (fontSelect) {
				preview.style.setProperty('--dp-font-family', fontStack(fontSelect.value, customFont ? customFont.value : ''));
			}
		}

		form.addEventListener('input', refresh);
		form.addEventListener('change', function (event) {
			var target = event.target;
			if (target && target.matches('[data-dp-theme]')) {
				var presets = {};
				try {
					presets = JSON.parse(target.getAttribute('data-presets') || '{}');
				} catch (e) {
					presets = {};
				}
				var preset = presets[target.value];
				if (preset) {
					['primary_color', 'text_color', 'bg_color', 'up_color', 'down_color', 'border_color', 'shadow_color'].forEach(function (name) {
						var input = form.querySelector('[name="' + name + '"]');
						if (input && preset[name]) {
							input.value = preset[name];
						}
					});
					if (typeof preset.shadow_opacity !== 'undefined') {
						var op = form.querySelector('[name="shadow_opacity"]');
						if (op) {
							op.value = preset.shadow_opacity;
						}
					}
					if (preset.card_style) {
						var card = form.querySelector('[name="card_style"]');
						if (card) {
							card.value = preset.card_style;
						}
					}
				}
			}
			refresh();
		});

		refresh();
	}

	function initSortable() {
		var table = document.getElementById('dp-price-rows');
		if (!table) {
			return;
		}
		var tbody = table.querySelector('tbody');
		var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr[data-key]'));
		if (!rows.length) {
			return;
		}
		var dragged = null;

		function renumber() {
			Array.prototype.forEach.call(tbody.querySelectorAll('tr[data-key]'), function (row, index) {
				var input = row.querySelector('.dp-order-input');
				if (input) {
					input.value = index + 1;
				}
			});
		}

		rows.forEach(function (row) {
			row.addEventListener('dragstart', function (event) {
				dragged = row;
				row.classList.add('dragging');
				if (event.dataTransfer) {
					event.dataTransfer.effectAllowed = 'move';
					event.dataTransfer.setData('text/plain', row.getAttribute('data-key') || '');
				}
			});
			row.addEventListener('dragend', function () {
				row.classList.remove('dragging');
				dragged = null;
				renumber();
			});
			row.addEventListener('dragover', function (event) {
				event.preventDefault();
				if (!dragged || dragged === row) {
					return;
				}
				var rect = row.getBoundingClientRect();
				var after = (event.clientY - rect.top) > (rect.height / 2);
				if (after) {
					tbody.insertBefore(dragged, row.nextSibling);
				} else {
					tbody.insertBefore(dragged, row);
				}
			});
			row.addEventListener('drop', function (event) {
				event.preventDefault();
			});
		});
	}

	function initTabs() {
		Array.prototype.forEach.call(document.querySelectorAll('[data-dp-tabs]'), function (tabs) {
			var links = tabs.querySelectorAll('[data-tab]');
			Array.prototype.forEach.call(links, function (link) {
				link.addEventListener('click', function (event) {
					event.preventDefault();
					var name = link.getAttribute('data-tab');
					Array.prototype.forEach.call(links, function (other) {
						other.classList.toggle('active', other === link);
					});
					Array.prototype.forEach.call(document.querySelectorAll('.dp-tab-panel[data-panel]'), function (panel) {
						panel.classList.toggle('active', panel.getAttribute('data-panel') === name);
					});
					if (window.history && window.history.replaceState) {
						var url = new URL(window.location.href);
						url.searchParams.set('tab', name);
						window.history.replaceState({}, '', url.toString());
					}
				});
			});
		});
	}

	function initScheduleFrequency() {
		Array.prototype.forEach.call(document.querySelectorAll('[data-dp-schedule-form]'), function (form) {
			var select = form.querySelector('[data-dp-frequency]');
			var daily = form.querySelector('.dp-field-daily');
			var custom = form.querySelector('.dp-field-custom');
			if (!select) {
				return;
			}
			function refresh() {
				if (daily) {
					daily.classList.toggle('is-visible', select.value === 'daily');
				}
				if (custom) {
					custom.classList.toggle('is-visible', select.value === 'custom');
				}
			}
			select.addEventListener('change', refresh);
			refresh();
		});
	}

	function initConfirms() {
		Array.prototype.forEach.call(document.querySelectorAll('form[data-confirm]'), function (form) {
			form.addEventListener('submit', function (event) {
				var message = form.getAttribute('data-confirm') || 'آیا مطمئن هستید؟';
				if (!window.confirm(message)) {
					event.preventDefault();
				}
			});
		});
	}

	ready(function () {
		initTestConnection();
		initPasswordToggles();
		initStylePreview();
		initSortable();
		initTabs();
		initScheduleFrequency();
		initConfirms();
	});
})();
