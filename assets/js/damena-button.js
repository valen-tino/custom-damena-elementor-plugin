/**
 * Damena Button Widget Frontend Controller
 *
 * Syncs client-side destination tooltips for Elementor editor previews,
 * handles edge-aware alignment (including vertical flip near sticky headers
 * or viewport edges), Escape key dismissal, and clean teardown across
 * Elementor live re-renders, Popups, and Loop Grid AJAX pagination.
 */
(function ($) {
	'use strict';

	var tooltipHelper = window.DamenaLinkTooltip || null;
	var hookRegistered = false;

	/**
	 * Append a tooltip ID to an element's aria-describedby attribute without
	 * clobbering existing IDs supplied via Elementor Pro custom attributes.
	 *
	 * @param {HTMLElement} el Anchor element.
	 * @param {string} id Tooltip element ID.
	 */
	function addDescribedBy(el, id) {
		if (!el || !id) {
			return;
		}
		var current = (el.getAttribute('aria-describedby') || '').trim();
		var tokens = current ? current.split(/\s+/) : [];
		if (tokens.indexOf(id) === -1) {
			tokens.push(id);
			el.setAttribute('aria-describedby', tokens.join(' '));
		}
	}

	/**
	 * Initialize a single Damena Button widget instance.
	 *
	 * @param {jQuery|HTMLElement} $scope Elementor widget scope or wrapper container.
	 */
	function DamenaButtonHandler($scope) {
		var container = ($scope && $scope.jquery) ? $scope[0] : $scope;
		if (!container) {
			return;
		}

		var wrapEl = container.classList && container.classList.contains('damena-btn-tooltip-wrap')
			? container
			: container.querySelector('.damena-btn-tooltip-wrap');

		if (!wrapEl) {
			return;
		}

		// Clean up listeners before re-binding on live preview re-renders.
		if (typeof wrapEl._damenaButtonCleanup === 'function') {
			wrapEl._damenaButtonCleanup();
			wrapEl._damenaButtonCleanup = null;
		}

		var enabled = wrapEl.getAttribute('data-tooltip-enabled') === '1';
		var tipEl = wrapEl.querySelector('.damena-btn-tooltip');
		var btnEl = wrapEl.querySelector('.elementor-button');

		if (!enabled || !tipEl || !btnEl) {
			return;
		}

		if (!tipEl.id && tooltipHelper) {
			tipEl.id = tooltipHelper.nextTooltipId('damena-btn-tip');
		}

		// Derive tooltip text in JS only for non-SSR previews (content_template in auto mode).
		var isSsr = wrapEl.getAttribute('data-tooltip-ssr') === '1';
		var mode = wrapEl.getAttribute('data-tooltip-mode') || 'auto';
		if (!isSsr && mode === 'auto' && tooltipHelper) {
			var templates = {};
			try {
				var rawTpl = wrapEl.getAttribute('data-tooltip-templates');
				if (rawTpl) {
					templates = JSON.parse(rawTpl);
				}
			} catch (err) {
				templates = {};
			}
			var href = btnEl.getAttribute('href') || '';
			var textEl = btnEl.querySelector('.elementor-button-text');
			var label = textEl ? textEl.textContent : btnEl.textContent;
			var hideIfSame = wrapEl.getAttribute('data-tooltip-hide-same') !== '0';
			var resolved = tooltipHelper.deriveLinkTooltip(href, templates);
			var show = tooltipHelper.shouldShowTooltip(resolved, label, hideIfSame);

			tipEl.textContent = show ? resolved : '';
			tipEl.hidden = !show;
			if (show && tipEl.id) {
				addDescribedBy(btnEl, tipEl.id);
			}
		}

		var cleanup = tooltipHelper
			? tooltipHelper.bindTooltipEvents(wrapEl, '.damena-btn-tooltip', {
				autoFlipVertical: true,
				bindEscape: true
			})
			: function () {};

		wrapEl._damenaButtonCleanup = function () {
			cleanup();
			wrapEl.classList.remove('is-tooltip-dismissed');
		};
	}

	function registerElementorHook() {
		if (hookRegistered || !window.elementorFrontend || !window.elementorFrontend.hooks) {
			return;
		}
		hookRegistered = true;
		window.elementorFrontend.hooks.addAction(
			'frontend/element_ready/damena-button.default',
			DamenaButtonHandler
		);
	}

	// Register immediately if frontend hooks are already ready (e.g., late load inside Popup),
	// otherwise wait for Elementor init.
	if (window.elementorFrontend && window.elementorFrontend.hooks) {
		registerElementorHook();
	}
	$(window).on('elementor/frontend/init', registerElementorHook);

	// Fallback for standalone / non-Elementor preview or late script execution.
	$(document).ready(function () {
		$('.damena-btn-tooltip-wrap').each(function () {
			DamenaButtonHandler(this);
		});
	});
})(jQuery);
