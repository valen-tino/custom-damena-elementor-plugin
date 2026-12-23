/**
 * Damena Shared Link Tooltip Helper
 *
 * Provides client-side URL tooltip derivation (matching PHP
 * Damena_Link_Tooltip_Trait), Elementor Pro action-hash suppression,
 * collision-aware alignment, and Escape key dismissal wiring.
 */
(function (window) {
	'use strict';

	var uidCounter = 0;

	var DEFAULT_TEMPLATES = {
		internal: '{value}',
		anchor: '{value} section',
		external: 'Visit {value}',
		email: 'Send email to {value}',
		email_empty: 'Send an email',
		tel: 'Call {value}',
		tel_empty: 'Make a call'
	};

	/**
	 * Convert a URL slug or hash fragment into a readable title-case label.
	 *
	 * @param {string} slug Raw slug value.
	 * @return {string}
	 */
	function humanizeUrlSlug(slug) {
		var text = String(slug || '');
		try {
			text = decodeURIComponent(text);
		} catch (e) {
			// Keep raw slug if malformed percent encoding.
		}
		text = text.replace(/[-_]+/g, ' ').replace(/\s+/g, ' ').trim();
		if (!text) {
			return '';
		}
		return text.toLowerCase().replace(/\b\w/g, function (ch) {
			return ch.toUpperCase();
		});
	}

	/**
	 * Normalize whitespace and case for accessible name comparisons.
	 *
	 * @param {string} str Raw string.
	 * @return {string}
	 */
	function normalizeText(str) {
		return String(str || '').replace(/\s+/g, ' ').trim().toLowerCase();
	}

	/**
	 * Check whether a URL is an Elementor Pro / PRO Elements action hash
	 * (Popup, Off-Canvas, Lightbox, Reload Page).
	 *
	 * @param {string} url Raw URL string.
	 * @return {boolean}
	 */
	function isElementorActionHash(url) {
		if (/^#elementor-action/i.test(url)) {
			return true;
		}
		try {
			return /^#elementor-action/i.test(decodeURIComponent(url));
		} catch (e) {
			return false;
		}
	}

	/**
	 * Apply a tooltip template using literal {value} substitution.
	 *
	 * @param {Object} templates Merged template map.
	 * @param {string} key Template key.
	 * @param {string} [value] Replacement value.
	 * @return {string}
	 */
	function formatTemplate(templates, key, value) {
		var tpl = templates && Object.prototype.hasOwnProperty.call(templates, key)
			? String(templates[key] == null ? '' : templates[key]).trim()
			: '';
		if (!tpl) {
			return '';
		}
		if (!value) {
			return tpl;
		}
		return tpl.split('{value}').join(String(value)).trim();
	}

	/**
	 * Merge user-provided template overrides onto defaults.
	 * Preserves explicit empty strings so editors can suppress specific schemes.
	 *
	 * @param {Object} [overrides] Optional overrides map.
	 * @return {Object}
	 */
	function mergeTemplates(overrides) {
		var merged = {};
		Object.keys(DEFAULT_TEMPLATES).forEach(function (key) {
			if (overrides && Object.prototype.hasOwnProperty.call(overrides, key)) {
				merged[key] = overrides[key] == null ? '' : String(overrides[key]);
			} else {
				merged[key] = DEFAULT_TEMPLATES[key];
			}
		});
		return merged;
	}

	/**
	 * Client-side fallback tooltip resolver for editor previews or unresolved URLs.
	 *
	 * @param {string} rawUrl Destination URL string.
	 * @param {Object} [templateOverrides] Optional per-scheme template overrides.
	 * @return {string}
	 */
	function deriveLinkTooltip(rawUrl, templateOverrides) {
		var url = String(rawUrl || '').trim();
		if (!url || url === '#') {
			return '';
		}

		if (isElementorActionHash(url)) {
			return '';
		}

		var templates = mergeTemplates(templateOverrides);

		if (/^mailto:/i.test(url)) {
			var email = url.slice(7).split('?')[0].trim();
			return email
				? formatTemplate(templates, 'email', email)
				: formatTemplate(templates, 'email_empty');
		}

		if (/^tel:/i.test(url)) {
			var phone = url.slice(4).split('?')[0].trim();
			return phone
				? formatTemplate(templates, 'tel', phone)
				: formatTemplate(templates, 'tel_empty');
		}

		if (url.charAt(0) === '#') {
			var anchor = humanizeUrlSlug(url.slice(1));
			return anchor ? formatTemplate(templates, 'anchor', anchor) : '';
		}

		var parsed;
		try {
			parsed = new URL(url, window.location.origin);
		} catch (e) {
			return '';
		}

		if (parsed.protocol !== 'http:' && parsed.protocol !== 'https:') {
			return '';
		}

		var urlHost = parsed.hostname.toLowerCase().replace(/^www\./, '');
		var homeHost = window.location.hostname.toLowerCase().replace(/^www\./, '');
		if (urlHost && homeHost && urlHost !== homeHost) {
			return formatTemplate(templates, 'external', urlHost);
		}

		var trimmedPath = parsed.pathname.replace(/^\/+|\/+$/g, '');
		var label = '';
		if (!trimmedPath) {
			label = 'Home';
		} else {
			var segments = trimmedPath.split('/');
			label = humanizeUrlSlug(segments[segments.length - 1]);
		}
		if (!label) {
			return '';
		}
		return formatTemplate(templates, 'internal', label);
	}

	/**
	 * Determine whether a tooltip should be displayed against a button label.
	 *
	 * @param {string} tooltip Resolved tooltip text.
	 * @param {string} label Button text label.
	 * @param {boolean} [hideIfSame=true] Whether identical tooltips are suppressed.
	 * @return {boolean}
	 */
	function shouldShowTooltip(tooltip, label, hideIfSame) {
		var cleanTip = String(tooltip == null ? '' : tooltip).trim();
		if (!cleanTip) {
			return false;
		}
		if (hideIfSame === false) {
			return true;
		}
		var cleanLabel = String(label == null ? '' : label).trim();
		if (!cleanLabel) {
			return true;
		}
		return normalizeText(cleanTip) !== normalizeText(cleanLabel);
	}

	/**
	 * Generate a unique tooltip element ID.
	 *
	 * @param {string} prefix Prefix string.
	 * @return {string}
	 */
	function nextTooltipId(prefix) {
		uidCounter += 1;
		return String(prefix || 'damena-tip') + '-' + uidCounter;
	}

	/**
	 * Resolve horizontal/vertical clipping bounds for tooltip alignment.
	 *
	 * @param {HTMLElement} wrapEl Button wrapper element.
	 * @param {HTMLElement|null} [boundaryEl] Optional explicit boundary container.
	 * @return {{ left: number, right: number, top: number, bottom: number }}
	 */
	function getBoundsRect(wrapEl, boundaryEl) {
		var vpWidth = document.documentElement ? document.documentElement.clientWidth : window.innerWidth;
		var vpHeight = window.innerHeight || (document.documentElement ? document.documentElement.clientHeight : 0);
		var bounds = { left: 0, right: vpWidth, top: 0, bottom: vpHeight };

		var target = boundaryEl;
		if (!target && wrapEl && wrapEl.parentElement) {
			var node = wrapEl.parentElement;
			while (node && node !== document.body && node !== document.documentElement) {
				var styles = window.getComputedStyle ? window.getComputedStyle(node) : null;
				if (styles && (styles.overflowX === 'hidden' || styles.overflowX === 'clip')) {
					target = node;
					break;
				}
				node = node.parentElement;
			}
		}

		if (target && typeof target.getBoundingClientRect === 'function') {
			var rect = target.getBoundingClientRect();
			bounds.left = Math.max(bounds.left, rect.left);
			bounds.right = Math.min(bounds.right, rect.right);
			bounds.top = Math.max(bounds.top, rect.top);
			bounds.bottom = Math.min(bounds.bottom, rect.bottom);
		}

		return bounds;
	}

	/**
	 * Keep a tooltip positioned within its container/viewport bounds.
	 *
	 * @param {HTMLElement|null} wrapEl Button wrapper element.
	 * @param {string} tooltipSelector Selector for the tooltip node inside wrapEl.
	 * @param {Object} [options] Optional alignment settings.
	 * @param {HTMLElement|null} [options.boundaryEl] Explicit boundary container.
	 * @param {boolean} [options.autoFlipVertical=false] Flip top/bottom if clipped vertically.
	 */
	function alignTooltip(wrapEl, tooltipSelector, options) {
		if (!wrapEl) {
			return;
		}
		var opts = options || {};
		var tipEl = wrapEl.querySelector(tooltipSelector || '.damena-btn-tooltip');
		if (!tipEl || tipEl.hidden) {
			return;
		}

		tipEl.classList.remove('is-align-end', 'is-flipped-bottom', 'is-flipped-top');
		var bounds = getBoundsRect(wrapEl, opts.boundaryEl || null);
		var tipRect = tipEl.getBoundingClientRect();

		if (tipRect.right > bounds.right - 16) {
			tipEl.classList.add('is-align-end');
			if (tipEl.getBoundingClientRect().left < bounds.left + 16) {
				tipEl.classList.remove('is-align-end');
			}
		}

		if (opts.autoFlipVertical) {
			tipRect = tipEl.getBoundingClientRect();
			var isBottom = tipEl.classList.contains('is-pos-bottom');
			if (!isBottom && tipRect.top < 8 && (window.innerHeight - wrapEl.getBoundingClientRect().bottom) > tipRect.height + 20) {
				tipEl.classList.add('is-flipped-bottom');
			} else if (isBottom && tipRect.bottom > window.innerHeight - 8 && wrapEl.getBoundingClientRect().top > tipRect.height + 20) {
				tipEl.classList.add('is-flipped-top');
			}
		}
	}

	/**
	 * Attach hover/focus alignment and dismissal-reset listeners to a tooltip wrapper.
	 *
	 * @param {HTMLElement} wrapEl Button wrapper element.
	 * @param {string} tooltipSelector Tooltip selector inside wrapEl.
	 * @param {Object} [options] Options passed to alignTooltip and Escape behavior.
	 * @param {HTMLElement|null} [options.boundaryEl] Explicit boundary container.
	 * @param {boolean} [options.autoFlipVertical=false] Flip top/bottom if clipped.
	 * @param {boolean} [options.bindEscape=false] Attach wrapper-scoped Escape key handler.
	 * @return {Function} Cleanup callback removing attached listeners.
	 */
	function bindTooltipEvents(wrapEl, tooltipSelector, options) {
		var opts = options || {};
		var onWrapEnter = function () {
			alignTooltip(wrapEl, tooltipSelector, opts);
		};
		var onWrapLeave = function () {
			wrapEl.classList.remove('is-tooltip-dismissed');
		};
		var onWrapFocusIn = function () {
			alignTooltip(wrapEl, tooltipSelector, opts);
		};
		var onWrapFocusOut = function (e) {
			if (e.relatedTarget && wrapEl.contains(e.relatedTarget)) {
				return;
			}
			wrapEl.classList.remove('is-tooltip-dismissed');
		};
		var onDocKeyDown = function (e) {
			if (e.key !== 'Escape') {
				return;
			}
			var isActive = wrapEl.contains(document.activeElement);
			var isHovered = false;
			try {
				isHovered = wrapEl.matches(':hover');
			} catch (err) {
				isHovered = false;
			}
			if (isActive || isHovered) {
				wrapEl.classList.add('is-tooltip-dismissed');
			}
		};

		wrapEl.addEventListener('mouseenter', onWrapEnter);
		wrapEl.addEventListener('mouseleave', onWrapLeave);
		wrapEl.addEventListener('focusin', onWrapFocusIn);
		wrapEl.addEventListener('focusout', onWrapFocusOut);
		if (opts.bindEscape) {
			document.addEventListener('keydown', onDocKeyDown);
		}

		return function () {
			wrapEl.removeEventListener('mouseenter', onWrapEnter);
			wrapEl.removeEventListener('mouseleave', onWrapLeave);
			wrapEl.removeEventListener('focusin', onWrapFocusIn);
			wrapEl.removeEventListener('focusout', onWrapFocusOut);
			if (opts.bindEscape) {
				document.removeEventListener('keydown', onDocKeyDown);
			}
		};
	}

	window.DamenaLinkTooltip = {
		DEFAULT_TEMPLATES: DEFAULT_TEMPLATES,
		humanizeUrlSlug: humanizeUrlSlug,
		normalizeText: normalizeText,
		isElementorActionHash: isElementorActionHash,
		deriveLinkTooltip: deriveLinkTooltip,
		shouldShowTooltip: shouldShowTooltip,
		nextTooltipId: nextTooltipId,
		alignTooltip: alignTooltip,
		bindTooltipEvents: bindTooltipEvents
	};
})(window);
