(function () {
	'use strict';

	var cfg = window.damenaLoginConfig || {};
	var msgs = cfg.messages || {};

	var EYE_OPEN_SVG =
		'<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
		'<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>' +
		'<circle cx="12" cy="12" r="3"/>' +
		'</svg>';

	var EYE_CLOSED_SVG =
		'<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
		'<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>' +
		'<path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>' +
		'<line x1="1" y1="1" x2="23" y2="23"/>' +
		'</svg>';

	function sanitizeSameOriginRedirect(raw) {
		if (!raw || typeof raw !== 'string') {
			return '';
		}
		var trimmed = raw.trim();
		if (!trimmed) {
			return '';
		}
		try {
			var parsed = new URL(trimmed, window.location.origin);
			if (parsed.origin !== window.location.origin) {
				return '';
			}
			var slug = parsed.pathname.replace(/^\/+|\/+$/g, '').toLowerCase();
			if (
				slug === 'login' ||
				slug === 'register' ||
				slug === 'reset-password' ||
				slug === 'wp-admin' ||
				slug.indexOf('wp-admin/') === 0 ||
				slug.indexOf('wp-login.php') !== -1
			) {
				return '';
			}
			return parsed.href;
		} catch (e) {
			return '';
		}
	}

	function getQueryRedirectTo() {
		try {
			var params = new URLSearchParams(window.location.search || '');
			return sanitizeSameOriginRedirect(params.get('redirect_to') || '');
		} catch (e) {
			return '';
		}
	}

	function propagateRedirectToRegisterLinks(safeRedirect) {
		if (!safeRedirect) {
			return;
		}
		var links = document.querySelectorAll('a[href*="/register"]');
		links.forEach(function (link) {
			try {
				var url = new URL(link.getAttribute('href'), window.location.origin);
				if (url.origin === window.location.origin && !url.searchParams.has('redirect_to')) {
					url.searchParams.set('redirect_to', safeRedirect);
					link.setAttribute('href', url.toString());
				}
			} catch (e) {
				// Ignore malformed hrefs.
			}
		});
	}

	function installPasswordToggle(pwdInput) {
		if (!pwdInput || pwdInput.dataset.damenaPwToggle === '1') {
			return;
		}
		pwdInput.dataset.damenaPwToggle = '1';

		var parent = pwdInput.parentNode;
		if (!parent) {
			return;
		}

		var wrap = document.createElement('div');
		wrap.className = 'damena-login-pw-wrap';
		parent.insertBefore(wrap, pwdInput);
		wrap.appendChild(pwdInput);

		var btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'damena-login-pw-toggle';
		btn.setAttribute('aria-pressed', 'false');
		btn.setAttribute('aria-label', msgs.showPassword || 'Show password');
		btn.innerHTML = EYE_OPEN_SVG;
		wrap.appendChild(btn);

		btn.addEventListener('click', function () {
			var reveal = pwdInput.type === 'password';
			pwdInput.type = reveal ? 'text' : 'password';
			btn.setAttribute('aria-pressed', reveal ? 'true' : 'false');
			btn.setAttribute(
				'aria-label',
				reveal ? (msgs.hidePassword || 'Hide password') : (msgs.showPassword || 'Show password')
			);
			btn.innerHTML = reveal ? EYE_CLOSED_SVG : EYE_OPEN_SVG;
		});
	}

	function setFieldError(input, message) {
		if (!input) {
			return;
		}
		var container = input.closest('.elementor-field-group') || input.parentNode;
		if (!container) {
			return;
		}
		var errId = (input.id || input.name || 'login-field') + '-damena-error';
		var existing = container.querySelector('#' + CSS.escape(errId));

		if (!message) {
			input.removeAttribute('aria-invalid');
			input.classList.remove('damena-login-input--invalid');
			if (existing) {
				existing.remove();
			}
			return;
		}

		input.setAttribute('aria-invalid', 'true');
		input.classList.add('damena-login-input--invalid');
		input.setAttribute('aria-describedby', errId);

		if (!existing) {
			existing = document.createElement('p');
			existing.id = errId;
			existing.className = 'damena-login-field-error';
			container.appendChild(existing);
		}
		existing.textContent = message;
	}

	function enhanceLoginForm(form, safeRedirect) {
		if (!form || form.dataset.damenaLoginEnhanced === '1') {
			return;
		}
		form.dataset.damenaLoginEnhanced = '1';
		form.noValidate = true;

		var logInput = form.querySelector('input[name="log"]');
		var pwdInput = form.querySelector('input[name="pwd"]');

		if (logInput) {
			logInput.required = true;
			logInput.setAttribute('aria-required', 'true');
			if (!logInput.getAttribute('autocomplete')) {
				logInput.setAttribute('autocomplete', 'username');
			}
		}

		if (pwdInput) {
			pwdInput.required = true;
			pwdInput.setAttribute('aria-required', 'true');
			if (!pwdInput.getAttribute('autocomplete')) {
				pwdInput.setAttribute('autocomplete', 'current-password');
			}
			installPasswordToggle(pwdInput);
		}

		if (safeRedirect) {
			var redirectField = form.querySelector('input[name="redirect_to"]');
			if (!redirectField) {
				redirectField = document.createElement('input');
				redirectField.type = 'hidden';
				redirectField.name = 'redirect_to';
				form.appendChild(redirectField);
			}
			redirectField.value = safeRedirect;
		}

		var summaryEl = document.createElement('div');
		summaryEl.className = 'damena-login-form-error';
		summaryEl.setAttribute('role', 'alert');
		summaryEl.setAttribute('aria-live', 'assertive');
		summaryEl.hidden = true;
		form.insertBefore(summaryEl, form.firstChild);

		if (logInput) {
			logInput.addEventListener('input', function () {
				if (logInput.value.trim() !== '') {
					setFieldError(logInput, '');
					if (!pwdInput || pwdInput.value !== '') {
						summaryEl.hidden = true;
						summaryEl.textContent = '';
					}
				}
			});
		}

		if (pwdInput) {
			pwdInput.addEventListener('input', function () {
				if (pwdInput.value !== '') {
					setFieldError(pwdInput, '');
					if (!logInput || logInput.value.trim() !== '') {
						summaryEl.hidden = true;
						summaryEl.textContent = '';
					}
				}
			});
		}

		form.addEventListener('submit', function (event) {
			var missingLog = logInput ? logInput.value.trim() === '' : false;
			var missingPwd = pwdInput ? pwdInput.value === '' : false;

			if (!missingLog && !missingPwd) {
				summaryEl.hidden = true;
				summaryEl.textContent = '';
				setFieldError(logInput, '');
				setFieldError(pwdInput, '');
				return;
			}

			event.preventDefault();

			if (missingLog) {
				setFieldError(logInput, msgs.emptyUser || 'Please enter your email address or username.');
			} else {
				setFieldError(logInput, '');
			}

			if (missingPwd) {
				setFieldError(pwdInput, msgs.emptyPassword || 'Please enter your password.');
			} else {
				setFieldError(pwdInput, '');
			}

			if (missingLog && missingPwd) {
				summaryEl.textContent = msgs.emptyBoth || 'Please enter your email address and password.';
			} else if (missingLog) {
				summaryEl.textContent = msgs.emptyUser || 'Please enter your email address or username.';
			} else {
				summaryEl.textContent = msgs.emptyPassword || 'Please enter your password.';
			}
			summaryEl.hidden = false;

			if (missingLog && logInput) {
				logInput.focus();
			} else if (missingPwd && pwdInput) {
				pwdInput.focus();
			}
		});
	}

	function installRemainingPasswordToggles(root) {
		var scope = root && root.querySelectorAll ? root : document;
		var inputs = scope.querySelectorAll('input[type="password"]');
		inputs.forEach(function (input) {
			if (
				input.dataset.damenaPwToggle === '1' ||
				input.closest('.damena-register-form, .damena-account, .damena-login-pw-wrap, #wpadminbar')
			) {
				return;
			}
			installPasswordToggle(input);
		});
	}

	function init(root) {
		if (document.body && document.body.classList.contains('elementor-editor-active')) {
			return;
		}
		var safeRedirect = getQueryRedirectTo();
		if (cfg.isLoginPage) {
			propagateRedirectToRegisterLinks(safeRedirect);
		}

		var scope = root && root.querySelectorAll ? root : document;
		var forms = scope.querySelectorAll('form.elementor-login, form[action*="wp-login.php"]');
		forms.forEach(function (form) {
			enhanceLoginForm(form, safeRedirect);
		});
		installRemainingPasswordToggles(scope);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () {
			init(document);
		});
	} else {
		init(document);
	}

	if (window.jQuery) {
		window.jQuery(document).on('elementor/popup/show', function (_event, _id, instance) {
			var popupRoot = instance && instance.$element && instance.$element[0] ? instance.$element[0] : document;
			init(popupRoot);
		});
		window.jQuery(window).on('elementor/frontend/init', function () {
			if (window.elementorFrontend && window.elementorFrontend.hooks) {
				window.elementorFrontend.hooks.addAction('frontend/element_ready/login.default', function ($scope) {
					var target = $scope && $scope[0] ? $scope[0] : document;
					init(target);
				});
			}
		});
	}
})();
