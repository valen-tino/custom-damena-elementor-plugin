/**
 * Damena Process Timeline Widget Frontend Controller
 * Handles IntersectionObserver scroll transitions, active tab toggling, and Elementor lifecycle hooks.
 */

(function ($) {
	'use strict';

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
		const isEditMode = Boolean(
			window.elementorFrontend &&
			window.elementorFrontend.isEditMode &&
			window.elementorFrontend.isEditMode()
		);

		if (isEditMode) {
			$wrapper.addClass('is-edit-mode');
		}

		// 1. Intersection Observer for Step Scroll Reveal
		const steps = wrapperEl.querySelectorAll('.damena-pt-step');

		if ('IntersectionObserver' in window && !isEditMode) {
			const observer = new IntersectionObserver(
				function (entries) {
					entries.forEach(function (entry) {
						if (entry.isIntersecting) {
							entry.target.setAttribute('data-visible', 'true');
							observer.unobserve(entry.target);
						}
					});
				},
				{
					threshold: 0.12,
					rootMargin: '0px 0px -40px 0px',
				}
			);

			steps.forEach(function (step) {
				observer.observe(step);
			});
		} else {
			// Fallback or Edit mode: make all visible immediately
			steps.forEach(function (step) {
				step.setAttribute('data-visible', 'true');
			});
		}

		// 2. Interactive Tab Switching (Primary / Secondary Process Variants)
		const $tabs = $wrapper.find('.damena-pt-tab');

		$tabs.on('click', function (e) {
			e.preventDefault();
			const $clickedTab = $(this);
			const targetType = $clickedTab.data('tab-type') || 'primary';

			$tabs.attr('aria-selected', 'false');
			$clickedTab.attr('aria-selected', 'true');

			$wrapper.attr('data-active-tab', targetType);

			// Trigger custom DOM event for external listeners / analytics
			$wrapper.trigger('damena:process_tab_change', {
				activeTab: targetType,
				wrapper: wrapperEl,
			});
		});

		// 3. Keyboard Navigation for Tab List (Arrow Left / Right)
		$tabs.on('keydown', function (e) {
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
