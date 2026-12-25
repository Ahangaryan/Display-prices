/* Display Prices - admin scripts */
(function () {
	'use strict';

	var config = window.DP_Admin || {};
	var allowedPages = config.pages || [];

	function ready(fn) {
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', fn);
		} else {
			fn();
		}
	}

	function text(key, fallback) {
		return (config.i18n && config.i18n[key]) ? config.i18n[key] : fallback;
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

	function showMessage(type, message) {
		var box = document.getElementById('dp-messages');
		if (!box || !message) {
			return;
		}
		box.innerHTML = '';
		var alert = document.createElement('div');
		alert.className = 'dp-alert dp-alert-' + (type || 'info');
		alert.setAttribute('role', type === 'error' ? 'alert' : 'status');
		var p = document.createElement('p');
		p.textContent = message;
		alert.appendChild(p);
		box.appendChild(alert);
	}

	function clearMessages() {
		var box = document.getElementById('dp-messages');
		if (box) {
			box.innerHTML = '';
		}
	}

	function setLoading(flag, label) {
		var panel = document.getElementById('dp-panel');
		if (panel) {
			panel.classList.toggle('is-loading', !!flag);
			if (flag) {
				panel.setAttribute('aria-busy', 'true');
			} else {
				panel.removeAttribute('aria-busy');
			}
		}
		var app = document.getElementById('dp-admin-app');
		if (app) {
			app.classList.toggle('is-loading', !!flag);
		}
		if (flag && label) {
			showMessage('info', label);
		}
	}

	function updateChrome(page, title, url) {
		var app = document.getElementById('dp-admin-app');
		if (app && page) {
			app.setAttribute('data-page', page);
		}
		var heading = document.getElementById('dp-admin-title');
		if (heading && title) {
			heading.textContent = title;
		}
		Array.prototype.forEach.call(document.querySelectorAll('.dp-nav-tab'), function (tab) {
			var active = tab.getAttribute('data-page') === page;
			tab.classList.toggle('is-active', active);
			if (active) {
				tab.setAttribute('aria-current', 'page');
			} else {
				tab.removeAttribute('aria-current');
			}
		});
		if (url && window.history && window.history.pushState) {
			window.history.pushState({ dp: true, page: page }, '', url);
		}
	}

	function replacePanel(html) {
		var panel = document.getElementById('dp-panel');
		if (!panel) {
			return;
		}
		panel.innerHTML = html || '';
		initPanelFeatures();
	}

	function applyResponse(json) {
		var data = (json && json.data) ? json.data : {};
		if (data.html) {
			replacePanel(data.html);
		}
		if (data.page || data.url) {
			if (data.page) {
				updateChrome(data.page, data.title, data.url);
			} else if (data.url && window.history && window.history.pushState) {
				window.history.pushState({ dp: true }, '', data.url);
			}
		}
		if (data.message) {
			showMessage(data.type || (json && json.success ? 'success' : 'error'), data.message);
		}
		var messages = document.getElementById('dp-messages');
		if (messages && messages.scrollIntoView) {
			messages.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
		}
	}

	function loadPage(page, args, push) {
		if (!page || allowedPages.indexOf(page) === -1) {
			return;
		}
		var data = new FormData();
		data.append('action', 'dp_load_page');
		data.append('nonce', config.nonce || '');
		data.append('page', page);
		data.append('args', JSON.stringify(args || {}));

		clearMessages();
		setLoading(true, text('loading', 'در حال بارگذاری...'));

		fetch(config.ajaxUrl || window.ajaxurl, {
			method: 'POST',
			credentials: 'same-origin',
			body: data
		})
			.then(function (response) {
				return response.json();
			})
			.then(function (json) {
				if (!json || !json.success) {
					var msg = (json && json.data && json.data.message) ? json.data.message : text('badResponse', 'پاسخ نامعتبر از سرور دریافت شد.');
					setLoading(false);
					showMessage('error', msg);
					return;
				}
				var payload = json.data || {};
				replacePanel(payload.html || '');
				updateChrome(payload.page || page, payload.title || '', push === false ? null : payload.url);
				setLoading(false);
				clearMessages();
			})
			.catch(function () {
				setLoading(false);
				showMessage('error', text('networkError', 'ارتباط با سرور برقرار نشد. لطفا دوباره تلاش کنید.'));
			});
	}

	function parsePluginUrl(href) {
		try {
			var url = new URL(href, window.location.href);
			var page = url.searchParams.get('page');
			if (!page || allowedPages.indexOf(page) === -1) {
				return null;
			}
			if (url.pathname.indexOf('admin.php') === -1) {
				return null;
			}
			var args = {};
			url.searchParams.forEach(function (value, key) {
				if (key !== 'page') {
					args[key] = value;
				}
			});
			return { page: page, args: args };
		} catch (e) {
			return null;
		}
	}

	function setBusy(button, busy, label) {
		if (!button) {
			return;
		}
		if (busy) {
			button.disabled = true;
			button.classList.add('is-loading');
			button.setAttribute('data-original-text', button.textContent);
			if (label) {
				button.textContent = label;
			}
		} else {
			button.disabled = false;
			button.classList.remove('is-loading');
			var original = button.getAttribute('data-original-text');
			if (original) {
				button.textContent = original;
				button.removeAttribute('data-original-text');
			}
		}
	}

	function submitAjaxForm(form, submitter) {
		var formData = new FormData(form);
		var subaction = formData.get('action');
		if (!subaction || String(subaction).indexOf('dp_') !== 0) {
			return;
		}
		formData.delete('action');
		formData.append('action', 'dp_admin_action');
		formData.append('subaction', String(subaction).substring(3));
		formData.set('dp_nonce', config.nonce || '');

		var button = submitter || form.querySelector('button[type="submit"]');
		setBusy(button, true, text('saving', 'در حال ذخیره...'));
		setLoading(true);

		fetch(config.ajaxUrl || window.ajaxurl, {
			method: 'POST',
			credentials: 'same-origin',
			body: formData
		})
			.then(function (response) {
				return response.json();
			})
			.then(function (json) {
				setBusy(button, false);
				setLoading(false);
				if (!json) {
					showMessage('error', text('badResponse', 'پاسخ نامعتبر از سرور دریافت شد.'));
					return;
				}
				applyResponse(json);
			})
			.catch(function () {
				setBusy(button, false);
				setLoading(false);
				showMessage('error', text('networkError', 'ارتباط با سرور برقرار نشد. لطفا دوباره تلاش کنید.'));
			});
	}

	function submitFilterForm(form) {
		var page = form.querySelector('input[name="page"]');
		var pageSlug = page ? page.value : (document.getElementById('dp-admin-app') ? document.getElementById('dp-admin-app').getAttribute('data-page') : '');
		var args = {};
		new FormData(form).forEach(function (value, key) {
			if (key !== 'page' && String(value).trim() !== '') {
				args[key] = value;
			}
		});
		loadPage(pageSlug, args, true);
	}

	function onDocumentClick(event) {
		var link = event.target.closest ? event.target.closest('a') : null;
		if (!link) {
			return;
		}
		if (link.target === '_blank' || link.hasAttribute('download')) {
			return;
		}
		var href = link.getAttribute('href');
		if (!href || href.indexOf('admin-post.php') !== -1 || href.indexOf('#') === 0) {
			return;
		}
		var parsed = parsePluginUrl(link.href || href);
		if (!parsed) {
			return;
		}
		event.preventDefault();
		loadPage(parsed.page, parsed.args, true);
	}

	function onDocumentSubmit(event) {
		var form = event.target;
		if (!form || form.tagName !== 'FORM') {
			return;
		}
		if (!form.closest || !form.closest('.dp-admin')) {
			return;
		}
		var action = form.getAttribute('action') || '';
		// CSV export downloads a file directly.
		if (form.querySelector('input[name="action"][value="dp_subscribers_export"]')) {
			return;
		}
		var method = (form.getAttribute('method') || 'get').toLowerCase();

		if (method === 'get') {
			if (!action || action.indexOf('admin.php') !== -1) {
				event.preventDefault();
				submitFilterForm(form);
			}
			return;
		}

		if (action.indexOf('admin-post.php') === -1) {
			return;
		}
		var actionInput = form.querySelector('input[name="action"]');
		if (!actionInput || actionInput.value.indexOf('dp_') !== 0) {
			return;
		}

		event.preventDefault();
		var confirmText = form.getAttribute('data-confirm');
		if (confirmText && !window.confirm(confirmText)) {
			return;
		}
		submitAjaxForm(form, event.submitter || null);
	}

	function initTestConnection() {
		var button = document.getElementById('dp-test-connection');
		if (!button) {
			return;
		}
		var result = document.getElementById('dp-test-result');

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
			button.classList.add('is-loading');
			if (result) {
				result.className = 'dp-test-result is-loading';
				result.textContent = text('testing', 'در حال بررسی اتصال...');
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
					var message = (json && json.data && json.data.message) ? json.data.message : text('testError', 'بررسی اتصال ناموفق بود.');
					result.textContent = message;
					result.className = 'dp-test-result ' + (json && json.success ? 'is-success' : 'is-error');
				})
				.catch(function () {
					if (result) {
						result.textContent = text('testError', 'بررسی اتصال ناموفق بود.');
						result.className = 'dp-test-result is-error';
					}
				})
				.then(function () {
					button.disabled = false;
					button.classList.remove('is-loading');
				});
		});
	}

	function initPasswordToggles() {
		Array.prototype.forEach.call(document.querySelectorAll('.dp-toggle-password'), function (button) {
			if (button.getAttribute('data-dp-bound') === '1') {
				return;
			}
			button.setAttribute('data-dp-bound', '1');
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
				return '"Vazirmatn", Tahoma, Arial, sans-serif';
			case 'iransans':
				return '"Vazirmatn", "IRANSans", "IRANSansX", Tahoma, sans-serif';
			case 'yekan':
				return '"Vazirmatn", "Yekan Bakh", "Yekan", Tahoma, sans-serif';
			case 'sahel':
				return '"Vazirmatn", "Sahel", Tahoma, sans-serif';
			case 'custom':
				return '"Vazirmatn", ' + (custom ? '"' + custom.replace(/["';{}()]/g, '') + '", ' : '') + 'Tahoma, sans-serif';
			default:
				return '"Vazirmatn", system-ui, -apple-system, "Segoe UI", Tahoma, sans-serif';
		}
	}

	function initStylePreview() {
		var preview = document.querySelector('[data-dp-preview]');
		if (!preview || preview.getAttribute('data-dp-bound') === '1') {
			return;
		}
		preview.setAttribute('data-dp-bound', '1');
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
		if (!table || table.getAttribute('data-dp-bound') === '1') {
			return;
		}
		table.setAttribute('data-dp-bound', '1');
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
			if (tabs.getAttribute('data-dp-bound') === '1') {
				return;
			}
			tabs.setAttribute('data-dp-bound', '1');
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
						window.history.replaceState({ dp: true }, '', url.toString());
					}
				});
			});
		});
	}

	function initScheduleFrequency() {
		Array.prototype.forEach.call(document.querySelectorAll('[data-dp-schedule-form]'), function (form) {
			if (form.getAttribute('data-dp-bound') === '1') {
				return;
			}
			form.setAttribute('data-dp-bound', '1');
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

	function initPanelFeatures() {
		initTestConnection();
		initPasswordToggles();
		initStylePreview();
		initSortable();
		initTabs();
		initScheduleFrequency();
	}

	document.addEventListener('click', onDocumentClick);
	document.addEventListener('submit', onDocumentSubmit);

	window.addEventListener('popstate', function () {
		var parsed = parsePluginUrl(window.location.href);
		if (parsed) {
			loadPage(parsed.page, parsed.args, false);
		}
	});

	ready(function () {
		initPanelFeatures();
	});
})();
