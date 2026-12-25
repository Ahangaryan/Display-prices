/* Display Prices - frontend scripts */
(function () {
	'use strict';

	function faNum(value, decimals) {
		var num = Number(value);
		if (!isFinite(num)) {
			return '';
		}
		var places = typeof decimals === 'number' ? decimals : (Math.abs(num - Math.round(num)) > 0.004 ? 2 : 0);
		var text = num.toLocaleString('en-US', { minimumFractionDigits: places, maximumFractionDigits: places });
		var map = { '0': '۰', '1': '۱', '2': '۲', '3': '۳', '4': '۴', '5': '۵', '6': '۶', '7': '۷', '8': '۸', '9': '۹' };
		return text.replace(/[0-9]/g, function (d) { return map[d]; }).replace(/,/g, '٬').replace(/\./g, '٫');
	}

	function initMarquee(root) {
		var track = root.querySelector('.dp-marquee-track');
		var group = root.querySelector('.dp-marquee-group');
		if (!track || !group) {
			return;
		}
		function resize() {
			var width = group.getBoundingClientRect().width;
			var speed = parseFloat(root.getAttribute('data-speed'));
			if (!speed || speed <= 0) {
				speed = 45;
			}
			if (width > 0) {
				var duration = Math.max(6, width / speed);
				track.style.animationDuration = duration.toFixed(2) + 's';
			}
		}
		resize();
		window.addEventListener('resize', resize);
	}

	function initCharts(scope) {
		var blocks = (scope || document).querySelectorAll('.dp-chart-data');
		if (!blocks.length) {
			return;
		}
		Array.prototype.forEach.call(blocks, function (dataEl) {
			var canvas = document.getElementById(dataEl.getAttribute('data-target'));
			if (!canvas || canvas.getAttribute('data-dp-ready') === '1') {
				return;
			}
			var chartWrap = canvas.closest('.dp-chart-canvas');
			if (typeof window.Chart === 'undefined') {
				if (chartWrap) {
					var msg = document.createElement('p');
					msg.className = 'dp-chart-noscript';
					msg.textContent = 'نمایش نمودار در این مرورگر ممکن نشد.';
					chartWrap.appendChild(msg);
				}
				return;
			}
			var cfg;
			try {
				cfg = JSON.parse(dataEl.textContent);
			} catch (e) {
				return;
			}
			canvas.setAttribute('data-dp-ready', '1');
			var Chart = window.Chart;
			var money = cfg.money || 'تومان';
			var font = cfg.font || 'Tahoma, sans-serif';
			var options = {
				responsive: true,
				maintainAspectRatio: false,
				interaction: { mode: 'index', intersect: false },
				plugins: {
					legend: {
						display: !!cfg.legend,
						position: 'bottom',
						rtl: !!cfg.rtl,
						labels: { usePointStyle: true, boxWidth: 10, padding: 16, font: { family: font, size: 12 } }
					},
					tooltip: {
						rtl: !!cfg.rtl,
						textDirection: cfg.rtl ? 'rtl' : 'ltr',
						callbacks: {
							label: function (ctx) {
								var value = ctx.parsed.y;
								if (value === null || typeof value === 'undefined') {
									return '';
								}
								var prefix = ctx.dataset && ctx.dataset.label ? ctx.dataset.label + ': ' : '';
								return prefix + faNum(value) + ' ' + money;
							}
						}
					}
				},
				scales: {
					x: {
						reverse: !!(cfg.rtl && cfg.type === 'line'),
						ticks: { font: { family: font, size: 11 }, maxRotation: 45, autoSkip: true },
						grid: { display: false }
					},
					y: {
						beginAtZero: cfg.type === 'bar',
						ticks: {
							font: { family: font, size: 11 },
							callback: function (value) { return faNum(value); }
						},
						grid: { color: 'rgba(127,127,127,0.16)' }
					}
				}
			};

			try {
				new Chart(canvas, {
					type: cfg.type,
					data: { labels: cfg.labels || [], datasets: cfg.datasets || [] },
					options: options
				});
			} catch (e) {
				if (chartWrap) {
					var err = document.createElement('p');
					err.className = 'dp-chart-noscript';
					err.textContent = 'نمایش نمودار ممکن نشد.';
					chartWrap.appendChild(err);
				}
			}
		});
	}

	function showMessage(el, message, type) {
		if (!el) {
			return;
		}
		el.textContent = message;
		el.classList.remove('is-success', 'is-error');
		el.classList.add(type === 'success' ? 'is-success' : 'is-error');
	}

	function initNewsletter(form) {
		var msg = form.parentElement ? form.parentElement.querySelector('.dp-newsletter-msg') : null;
		var button = form.querySelector('.dp-newsletter-submit');
		var input = form.querySelector('input[type="email"]');
		var original = button ? button.textContent : '';

		form.addEventListener('submit', function (event) {
			event.preventDefault();
			if (!input) {
				return;
			}
			var email = input.value.trim();
			if (!email || !input.checkValidity()) {
				showMessage(msg, 'لطفا یک ایمیل معتبر وارد کنید.', 'error');
				return;
			}

			var config = window.DP_Frontend || {};
			var formData = new FormData(form);
			formData.set('email', email);

			if (button) {
				button.disabled = true;
				button.textContent = (config.i18n && config.i18n.sending) ? config.i18n.sending : 'در حال ثبت...';
			}

			fetch(config.ajaxUrl || form.getAttribute('action'), {
				method: 'POST',
				credentials: 'same-origin',
				body: formData
			})
				.then(function (response) {
					return response.json();
				})
				.then(function (data) {
					if (data && data.success) {
						showMessage(msg, (data.data && data.data.message) ? data.data.message : 'عضویت شما ثبت شد.', 'success');
						form.reset();
					} else {
						showMessage(msg, (data && data.data && data.data.message) ? data.data.message : 'ثبت عضویت ممکن نشد. لطفا دوباره تلاش کنید.', 'error');
					}
				})
				.catch(function () {
					showMessage(msg, (config.i18n && config.i18n.network) ? config.i18n.network : 'ارتباط با سرور برقرار نشد. لطفا دوباره تلاش کنید.', 'error');
				})
				.then(function () {
					if (button) {
						button.disabled = false;
						button.textContent = original;
					}
				});
		});
	}

	function init() {
		Array.prototype.forEach.call(document.querySelectorAll('[data-dp-marquee]'), initMarquee);
		initCharts(document);
		Array.prototype.forEach.call(document.querySelectorAll('[data-dp-newsletter]'), initNewsletter);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}

	document.addEventListener('elementor/popup/show', function () {
		initCharts(document);
	});
})();
