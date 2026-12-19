/**
 * Damena Process Timeline Widget Frontend Controller
 * Handles bidirectional scroll-focus step transitions, active tab toggling,
 * responsive sticky positioning, and Elementor lifecycle hooks.
 */

(function ($) {
	'use strict';

	/**
	 * Measure bottom coordinate of the active site sticky header (plus WP admin bar).
	 *
	 * @param {HTMLElement} wrapperEl Timeline root element.
	 * @param {string} selector Comma-separated sticky header selector.
	 * @return {number} Bottom Y position in viewport pixels.
	 */
	function getStickyHeaderBottom(wrapperEl, selector, viewportHeight) {
		let maxBottom = 0;
		const maxHeaderRatio = 0.45;
		const adminBar = document.getElementById('wpadminbar');

		if (adminBar) {
			const adminStyle = window.getComputedStyle(adminBar);
			const adminRect = adminBar.getBoundingClientRect();
			if (
				adminStyle.display !== 'none' &&
				adminStyle.visibility !== 'hidden' &&
				(adminStyle.position === 'fixed' || adminStyle.position === 'sticky') &&
				adminRect.height > 0 &&
				adminRect.bottom > 0
			) {
				maxBottom = Math.max(maxBottom, adminRect.bottom);
			}
		}

		if (!selector) {
			return maxBottom;
		}

		let candidates = [];
		try {
			candidates = document.querySelectorAll(selector);
		} catch (err) {
			return maxBottom;
		}

		candidates.forEach(function (el) {
			if (
				wrapperEl.contains(el) ||
				el.closest('.elementor-sticky__spacer') ||
				el.closest('dialog.damena-mm-dialog')
			) {
				return;
			}
			const style = window.getComputedStyle(el);
			if (style.display === 'none' || style.visibility === 'hidden') {
				return;
			}
			if (style.position !== 'fixed' && style.position !== 'sticky') {
				return;
			}
			const rect = el.getBoundingClientRect();
			if (
				rect.height > 0 &&
				rect.bottom > 0 &&
				rect.top < viewportHeight * maxHeaderRatio
			) {
				maxBottom = Math.max(maxBottom, rect.bottom);
			}
		});

		return maxBottom;
	}

	/**
	 * Parse numeric CSS custom property value from a computed style object.
	 *
	 * @param {CSSStyleDeclaration} computedStyle Cached computed style for wrapper element.
	 * @param {string} prop CSS custom property name.
	 * @param {number} fallback Fallback numeric value.
	 * @return {number}
	 */
	function parseNumericCssVar(computedStyle, prop, fallback) {
		const raw = computedStyle.getPropertyValue(prop).trim();
		const parsed = parseFloat(raw);
		return Number.isFinite(parsed) ? parsed : fallback;
	}

	/**
	 * Main Widget Handler.
	 *
	 * @param {jQuery} $scope The Elementor widget wrapper element.
	 */
	function DamenaProcessTimelineHandler($scope) {
		const $wrapper = $scope.find('.damena-process-timeline-wrapper');
		if (!$wrapper.length) {
			return;
		}

		const wrapperEl = $wrapper[0];

		if (typeof wrapperEl._damenaPtCleanup === 'function') {
			wrapperEl._damenaPtCleanup();
			wrapperEl._damenaPtCleanup = null;
		}

		const isEditMode = Boolean(
			window.elementorFrontend &&
			window.elementorFrontend.isEditMode &&
			window.elementorFrontend.isEditMode()
		);

		if (isEditMode) {
			$wrapper.addClass('is-edit-mode');
		}

		// 1. Bidirectional Scroll-Focus State for Timeline Steps
		const listEl = wrapperEl.querySelector('.damena-pt-list');
		const steps = Array.prototype.slice.call(wrapperEl.querySelectorAll('.damena-pt-step'));
		const lastStepVisible = new Array(steps.length);
		const lastStepPosition = new Array(steps.length);

		function setStepState(step, index, visible, position) {
			const nextVis = visible ? 'true' : 'false';
			if (lastStepVisible[index] !== nextVis) {
				lastStepVisible[index] = nextVis;
				step.setAttribute('data-visible', nextVis);
			}
			if (position && lastStepPosition[index] !== position) {
				lastStepPosition[index] = position;
				step.setAttribute('data-position', position);
			}
		}

		if (isEditMode) {
			steps.forEach(function (step, index) {
				setStepState(step, index, true, 'below');
			});
		}

		// 2. Interactive Tab Switching (Primary / Secondary Process Variants)
		const $tabs = $wrapper.find('.damena-pt-tab');

		$tabs.off('click.damenaPt').on('click.damenaPt', function (e) {
			e.preventDefault();
			const $clickedTab = $(this);
			const targetType = $clickedTab.data('tab-type') || 'primary';

			$tabs.attr('aria-selected', 'false');
			$clickedTab.attr('aria-selected', 'true');

			$wrapper.attr('data-active-tab', targetType);

			$wrapper.trigger('damena:process_tab_change', {
				activeTab: targetType,
				wrapper: wrapperEl,
			});
		});

		// 3. Keyboard Navigation for Tab List (Arrow Keys)
		$tabs.off('keydown.damenaPt').on('keydown.damenaPt', function (e) {
			const currentIndex = $tabs.index(this);
			let nextIndex = null;

			if (e.key === 'ArrowRight' || e.key === 'ArrowDown') {
				nextIndex = (currentIndex + 1) % $tabs.length;
			} else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') {
				nextIndex = (currentIndex - 1 + $tabs.length) % $tabs.length;
			}

			if (nextIndex !== null) {
				e.preventDefault();
				$tabs.eq(nextIndex).focus().trigger('click');
			}
		});

		// 4. Responsive Sticky Variant Switcher Controller
		const slotEl = wrapperEl.querySelector('.damena-pt-tabs-slot');
		const tabsContainerEl = wrapperEl.querySelector('.damena-pt-tabs');
		const stickyEnabled = wrapperEl.getAttribute('data-sticky-tabs') === 'yes';
		const headerSelector =
			wrapperEl.getAttribute('data-sticky-header-selector') ||
			'.sticky-menu, .elementor-location-header .elementor-sticky--active, .elementor-sticky--active';

		let rafId = null;
		let resizeObserver = null;
		let currentState = 'inline';
		let currentMode = 'top';
		let metricsDirty = true;
		let cachedMode = 'top';
		let cachedTopGap = 48;
		let cachedBottomOffset = 40;
		let cachedBorderBottom = 0;
		const lastCssVars = Object.create(null);

		function setCssVarIfChanged(el, prop, val) {
			if (lastCssVars[prop] === val) {
				return;
			}
			lastCssVars[prop] = val;
			el.style.setProperty(prop, val);
		}

		function readWrapperMetricsIfNeeded(viewportWidth) {
			if (!metricsDirty) {
				return;
			}
			metricsDirty = false;
			const cs = window.getComputedStyle(wrapperEl);
			const modeRaw = cs.getPropertyValue('--damena-pt-sticky-mode').replace(/['"]/g, '').trim();
			cachedMode =
				modeRaw === 'top' || modeRaw === 'bottom'
					? modeRaw
					: viewportWidth <= 1024
						? 'bottom'
						: 'top';
			cachedTopGap = parseNumericCssVar(cs, '--damena-pt-sticky-top-gap', 48);
			cachedBottomOffset = parseNumericCssVar(
				cs,
				'--damena-pt-sticky-bottom',
				cachedMode === 'top' ? 40 : 24
			);
			cachedBorderBottom = parseFloat(cs.borderBottomWidth) || 0;
		}

		function applyStickyClasses(nextState, nextMode) {
			if (currentState === nextState && currentMode === nextMode) {
				return;
			}
			currentState = nextState;
			currentMode = nextMode;

			slotEl.classList.toggle('has-sticky-active', nextState !== 'inline');
			tabsContainerEl.classList.toggle('is-floating', nextState === 'floating');
			tabsContainerEl.classList.toggle(
				'is-floating--top',
				nextState === 'floating' && nextMode === 'top'
			);
			tabsContainerEl.classList.toggle(
				'is-floating--bottom',
				nextState === 'floating' && nextMode === 'bottom'
			);
			tabsContainerEl.classList.toggle('is-docked', nextState === 'docked');
			tabsContainerEl.classList.toggle(
				'is-docked--from-top',
				nextState === 'docked' && nextMode === 'top'
			);
			tabsContainerEl.classList.toggle(
				'is-docked--from-bottom',
				nextState === 'docked' && nextMode === 'bottom'
			);
		}

		function updateViewportState() {
			rafId = null;

			if (isEditMode) {
				return;
			}

			const canRunSticky = Boolean(slotEl && tabsContainerEl && stickyEnabled);
			const canRunStepFocus = steps.length > 0;
			if (!canRunSticky && !canRunStepFocus) {
				return;
			}

			// Phase 1: Batch all DOM and style reads before any writes to avoid forced reflows.
			const viewportWidth = window.innerWidth;
			const viewportHeight = window.innerHeight;
			const headerBottom = getStickyHeaderBottom(wrapperEl, headerSelector, viewportHeight);

			let tabsHeight = 0;
			let tabsWidth = 0;
			let nextState = 'inline';
			let nextDockX = null;
			let nextFloatingTop = null;

			if (canRunSticky) {
				readWrapperMetricsIfNeeded(viewportWidth);

				tabsHeight = tabsContainerEl.offsetHeight;
				tabsWidth = tabsContainerEl.offsetWidth;
				const minFloatSpan = slotEl.offsetTop + slotEl.offsetHeight + tabsHeight + 48;
				const wrapperHeight = wrapperEl.offsetHeight;

				if (wrapperHeight > minFloatSpan) {
					const slotRect = slotEl.getBoundingClientRect();
					const wrapperRect = wrapperEl.getBoundingClientRect();

					if (cachedMode === 'top') {
						const floatingTop = Math.round(headerBottom + cachedTopGap);
						const dockTopViewport =
							wrapperRect.bottom - cachedBorderBottom - cachedBottomOffset - tabsHeight;

						if (slotRect.top >= floatingTop) {
							nextState = 'inline';
						} else if (dockTopViewport > floatingTop) {
							nextState = 'floating';
							nextDockX = Math.round(wrapperRect.left + wrapperRect.width / 2) + 'px';
							nextFloatingTop = floatingTop + 'px';
						} else {
							nextState = 'docked';
						}
					} else {
						const topTrigger = Math.round(headerBottom);

						if (slotRect.top >= topTrigger) {
							nextState = 'inline';
						} else if (wrapperRect.bottom > viewportHeight) {
							nextState = 'floating';
							nextDockX = Math.round(wrapperRect.left + wrapperRect.width / 2) + 'px';
						} else {
							nextState = 'docked';
						}
					}
				}
			}

			let listRect = null;
			let stepRects = null;
			let effectiveTop = 0;
			let effectiveBottom = viewportHeight - 40;

			if (canRunStepFocus) {
				listRect = listEl ? listEl.getBoundingClientRect() : null;
				effectiveTop = Math.min(Math.max(headerBottom, 0), viewportHeight * 0.35);
				effectiveBottom = Math.max(effectiveTop + 1, viewportHeight - 40);

				const listInView =
					!listRect || (listRect.bottom > effectiveTop && listRect.top < effectiveBottom);

				if (listInView) {
					stepRects = steps.map(function (step) {
						return step.getBoundingClientRect();
					});
				}
			}

			// Phase 2: Commit only changed style variables, classes, and step attributes together.
			if (canRunSticky) {
				if (tabsHeight > 0) {
					setCssVarIfChanged(slotEl, '--damena-pt-tabs-slot-h', tabsHeight + 'px');
				}
				if (tabsWidth > 0 && currentState === 'inline') {
					setCssVarIfChanged(slotEl, '--damena-pt-tabs-slot-w', tabsWidth + 'px');
				}
				if (nextDockX !== null) {
					setCssVarIfChanged(tabsContainerEl, '--damena-pt-dock-x', nextDockX);
				}
				if (nextFloatingTop !== null) {
					setCssVarIfChanged(tabsContainerEl, '--damena-pt-floating-top', nextFloatingTop);
				}

				applyStickyClasses(nextState, cachedMode);
			}

			if (canRunStepFocus) {
				const listAboveViewport = listRect ? listRect.bottom <= effectiveTop : false;
				for (let i = 0; i < steps.length; i++) {
					if (!stepRects) {
						setStepState(steps[i], i, false, listAboveViewport ? 'above' : 'below');
						continue;
					}

					const rect = stepRects[i];
					if (rect.height <= 0) {
						setStepState(steps[i], i, false, 'below');
						continue;
					}

					const visibleTop = Math.max(rect.top, effectiveTop);
					const visibleBottom = Math.min(rect.bottom, effectiveBottom);
					const visiblePx = Math.max(0, visibleBottom - visibleTop);
					const minVisiblePx = Math.min(rect.height * 0.12, 80);

					if (visiblePx >= minVisiblePx) {
						// Preserve previous data-position while entering so slide direction matches scroll.
						setStepState(steps[i], i, true, null);
					} else {
						const position = rect.bottom <= effectiveTop + minVisiblePx ? 'above' : 'below';
						setStepState(steps[i], i, false, position);
					}
				}
			}
		}

		function scheduleViewportUpdate() {
			if (rafId !== null) {
				return;
			}
			rafId = window.requestAnimationFrame(updateViewportState);
		}

		function handleMetricsInvalidate() {
			metricsDirty = true;
			scheduleViewportUpdate();
		}

		const shouldBindViewport = !isEditMode && (steps.length > 0 || (slotEl && tabsContainerEl && stickyEnabled));

		if (shouldBindViewport) {
			window.addEventListener('scroll', scheduleViewportUpdate, { passive: true });
			window.addEventListener('resize', handleMetricsInvalidate, { passive: true });
			$wrapper.on('damena:process_tab_change.damenaPtState', handleMetricsInvalidate);

			if ('ResizeObserver' in window) {
				resizeObserver = new ResizeObserver(handleMetricsInvalidate);
				resizeObserver.observe(wrapperEl);
				try {
					document.querySelectorAll(headerSelector).forEach(function (headerEl) {
						if (!wrapperEl.contains(headerEl) && !headerEl.closest('.elementor-sticky__spacer')) {
							resizeObserver.observe(headerEl);
						}
					});
				} catch (err) {
					// Ignore invalid custom header selector during observer setup.
				}
			}

			updateViewportState();
		}

		wrapperEl._damenaPtCleanup = function () {
			if (resizeObserver) {
				resizeObserver.disconnect();
			}
			if (rafId !== null) {
				window.cancelAnimationFrame(rafId);
				rafId = null;
			}
			window.removeEventListener('scroll', scheduleViewportUpdate);
			window.removeEventListener('resize', handleMetricsInvalidate);
			$wrapper.off('damena:process_tab_change.damenaPtState');
			$tabs.off('click.damenaPt keydown.damenaPt');
		};
	}

	// Attach to Elementor Frontend Lifecycle
	$(window).on('elementor/frontend/init', function () {
		if (window.elementorFrontend && window.elementorFrontend.hooks) {
			elementorFrontend.hooks.addAction(
				'frontend/element_ready/damena-process-timeline.default',
				DamenaProcessTimelineHandler
			);
		}
	});

	// Standalone / Non-Elementor initialization fallback
	$(document).ready(function () {
		if (!window.elementorFrontend) {
			$('.damena-process-timeline-wrapper').each(function () {
				DamenaProcessTimelineHandler($(this).parent());
			});
		}
	});
})(jQuery);
