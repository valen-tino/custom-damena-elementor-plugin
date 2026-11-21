/**
 * Damena Fish Product Gallery Widget JavaScript
 *
 * Handles smooth image transitions, active thumbnail updates,
 * keyboard accessibility, mobile touch swipe, and carousel navigation.
 */

(function ($) {
	'use strict';

	/**
	 * Fish Gallery Handler
	 *
	 * @param {jQuery|HTMLElement} $scope The Elementor widget wrapper.
	 */
	function DamenaFishGalleryHandler($scope) {
		var container = $scope instanceof $ ? $scope[0] : $scope;
		if (!container) return;

		var wrapper = container.querySelector('.damena-fish-gallery-wrapper');
		if (!wrapper) {
			if (container.classList && container.classList.contains('damena-fish-gallery-wrapper')) {
				wrapper = container;
			} else {
				return;
			}
		}

		// Prevent duplicate initialization
		if (wrapper._damenaGalleryInit) return;
		wrapper._damenaGalleryInit = true;

		var mainContainer = wrapper.querySelector('.damena-fg-main');
		var mainImg       = wrapper.querySelector('.damena-fg-main-img');
		var thumbs        = Array.prototype.slice.call(wrapper.querySelectorAll('.damena-fg-thumb'));

		// Carousel elements
		var trackWrapper  = wrapper.querySelector('.damena-fg-carousel-track-wrapper');
		var prevBtn       = wrapper.querySelector('.damena-fg-nav-prev');
		var nextBtn       = wrapper.querySelector('.damena-fg-nav-next');

		if (!mainImg || thumbs.length === 0) return;

		var currentIndex = 0;

		// Set initial active state from DOM if marked
		for (var i = 0; i < thumbs.length; i++) {
			if (thumbs[i].classList.contains('is-active')) {
				currentIndex = i;
				break;
			}
		}

		/**
		 * Calculate and set responsive item width on the track
		 */
		function updateCarouselDimensions() {
			if (!trackWrapper) return;
			var viewWidth = trackWrapper.clientWidth;
			if (viewWidth <= 0) return;

			var gap = 14;
			if (window.getComputedStyle) {
				var computedGap = parseFloat(window.getComputedStyle(wrapper).getPropertyValue('--damena-fg-thumb-gap'));
				if (!isNaN(computedGap) && computedGap > 0) {
					gap = computedGap;
				}
			}

			var cols = 4;
			if (window.innerWidth <= 640) {
				cols = 3.2; // 3 items + partial 4th peek on mobile screens
			} else if (window.innerWidth <= 1024) {
				cols = 4;
			} else {
				cols = 4;
			}

			var itemWidth = Math.floor((viewWidth - ((Math.floor(cols) - 1) * gap)) / cols);
			if (itemWidth > 40) {
				wrapper.style.setProperty('--damena-fg-item-w', itemWidth + 'px');
			}
			updateNavButtons();
		}

		/**
		 * Update Carousel Nav Buttons state (disabled when at boundary)
		 */
		function updateNavButtons() {
			if (!trackWrapper) return;
			var scrollLeft = trackWrapper.scrollLeft;
			var maxScroll  = trackWrapper.scrollWidth - trackWrapper.clientWidth;

			if (prevBtn) {
				var canPrev = scrollLeft > 2;
				prevBtn.disabled = !canPrev;
				prevBtn.classList.toggle('is-disabled', !canPrev);
			}
			if (nextBtn) {
				var canNext = scrollLeft < (maxScroll - 4);
				nextBtn.disabled = !canNext;
				nextBtn.classList.toggle('is-disabled', !canNext);
			}
		}

		/**
		 * Switch Active Image
		 *
		 * @param {number} newIndex
		 */
		function switchImage(newIndex) {
			if (newIndex < 0) newIndex = 0;
			if (newIndex >= thumbs.length) newIndex = thumbs.length - 1;
			if (newIndex === currentIndex && !mainImg.classList.contains('is-transitioning')) return;

			var targetThumb = thumbs[newIndex];
			if (!targetThumb) return;

			var fullSrc    = targetThumb.getAttribute('data-full-src');
			var fullSrcset = targetThumb.getAttribute('data-full-srcset');
			var altText    = targetThumb.getAttribute('data-alt') || '';

			if (!fullSrc) return;

			// Update Thumbnails active state & ARIA
			for (var j = 0; j < thumbs.length; j++) {
				var isTarget = (j === newIndex);
				thumbs[j].classList.toggle('is-active', isTarget);
				thumbs[j].setAttribute('aria-selected', isTarget ? 'true' : 'false');
				thumbs[j].setAttribute('tabindex', isTarget ? '0' : '-1');
			}

			currentIndex = newIndex;
			wrapper.setAttribute('data-current-index', currentIndex);

			// Auto-scroll active thumbnail into view when carousel mode is active
			if (trackWrapper && targetThumb) {
				var thumbLeft    = targetThumb.offsetLeft;
				var thumbWidth   = targetThumb.offsetWidth;
				var viewWidth    = trackWrapper.clientWidth;
				var targetScroll = thumbLeft - (viewWidth / 2) + (thumbWidth / 2);
				trackWrapper.scrollTo({ left: targetScroll, behavior: 'smooth' });
			}

			// Smooth Image Transition
			mainImg.classList.add('is-transitioning');

			// Preload before setting if needed, or update immediately with quick crossfade
			var tempImg = new Image();
			tempImg.onload = function () {
				mainImg.setAttribute('src', fullSrc);
				if (fullSrcset) {
					mainImg.setAttribute('srcset', fullSrcset);
				} else {
					mainImg.removeAttribute('srcset');
				}
				mainImg.setAttribute('alt', altText);

				// Remove transition flag after smooth paint
				requestAnimationFrame(function () {
					setTimeout(function () {
						mainImg.classList.remove('is-transitioning');
					}, 30);
				});
			};
			tempImg.onerror = function () {
				mainImg.setAttribute('src', fullSrc);
				mainImg.classList.remove('is-transitioning');
			};
			tempImg.src = fullSrc;
		}

		// Thumbnail Click Listeners
		thumbs.forEach(function (thumb, index) {
			thumb.addEventListener('click', function (e) {
				e.preventDefault();
				switchImage(index);
			});
		});

		// Carousel Navigation Arrows & Observers
		if (trackWrapper) {
			trackWrapper.addEventListener('scroll', updateNavButtons, { passive: true });
			updateCarouselDimensions();
			setTimeout(updateCarouselDimensions, 50);
			setTimeout(updateCarouselDimensions, 250);

			if (window.ResizeObserver) {
				var ro = new ResizeObserver(function () {
					updateCarouselDimensions();
				});
				ro.observe(trackWrapper);
			} else {
				window.addEventListener('resize', updateCarouselDimensions);
			}

			if (prevBtn) {
				prevBtn.addEventListener('click', function (e) {
					e.preventDefault();
					var itemW = parseFloat(wrapper.style.getPropertyValue('--damena-fg-item-w')) || (trackWrapper.clientWidth * 0.35);
					trackWrapper.scrollBy({ left: -(itemW * 2), behavior: 'smooth' });
				});
			}

			if (nextBtn) {
				nextBtn.addEventListener('click', function (e) {
					e.preventDefault();
					var itemW = parseFloat(wrapper.style.getPropertyValue('--damena-fg-item-w')) || (trackWrapper.clientWidth * 0.35);
					trackWrapper.scrollBy({ left: (itemW * 2), behavior: 'smooth' });
				});
			}
		}

		// Keyboard Navigation on Thumbnails
		var thumbStrip = wrapper.querySelector('.damena-fg-thumbnails');
		if (thumbStrip) {
			thumbStrip.addEventListener('keydown', function (e) {
				var nextIndex = -1;

				if (e.key === 'ArrowRight' || e.key === 'ArrowDown') {
					nextIndex = (currentIndex + 1) % thumbs.length;
				} else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') {
					nextIndex = (currentIndex - 1 + thumbs.length) % thumbs.length;
				} else if (e.key === 'Home') {
					nextIndex = 0;
				} else if (e.key === 'End') {
					nextIndex = thumbs.length - 1;
				}

				if (nextIndex !== -1) {
					e.preventDefault();
					switchImage(nextIndex);
					thumbs[nextIndex].focus();
				}
			});
		}

		// Touch Swipe Support on Main Showcase Image
		if (mainContainer) {
			var touchStartX = 0;
			var touchStartY = 0;
			var touchStartTime = 0;

			mainContainer.addEventListener('touchstart', function (e) {
				if (e.touches.length === 1) {
					touchStartX = e.touches[0].clientX;
					touchStartY = e.touches[0].clientY;
					touchStartTime = Date.now();
				}
			}, { passive: true });

			mainContainer.addEventListener('touchend', function (e) {
				if (e.changedTouches.length === 1) {
					var touchEndX = e.changedTouches[0].clientX;
					var touchEndY = e.changedTouches[0].clientY;
					var deltaX    = touchEndX - touchStartX;
					var deltaY    = touchEndY - touchStartY;
					var deltaTime = Date.now() - touchStartTime;

					// Horizontal swipe of at least 40px within 400ms
					if (deltaTime <= 400 && Math.abs(deltaX) > 40 && Math.abs(deltaX) > Math.abs(deltaY) * 1.5) {
						if (deltaX < 0) {
							// Swiped Left -> Next image
							if (currentIndex < thumbs.length - 1) {
								switchImage(currentIndex + 1);
							}
						} else {
							// Swiped Right -> Previous image
							if (currentIndex > 0) {
								switchImage(currentIndex - 1);
							}
						}
					}
				}
			}, { passive: true });
		}
	}

	// Elementor Frontend Hook
	$(window).on('elementor/frontend/init', function () {
		if (window.elementorFrontend && window.elementorFrontend.hooks) {
			elementorFrontend.hooks.addAction(
				'frontend/element_ready/damena-fish-gallery.default',
				DamenaFishGalleryHandler
			);
		}
	});

	// Standalone & DOMContentLoaded Fallback
	$(document).ready(function () {
		$('.damena-fish-gallery-wrapper').each(function () {
			DamenaFishGalleryHandler($(this));
		});
	});

})(jQuery);
