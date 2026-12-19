/**
 * Damena Hero Section Widget Frontend Controller
 *
 * Manages accessible slide switching, native CSS/WAAPI copy & media transitions,
 * optional preview cards, autoplay + pause/resume controls, keyboard & touch swipe
 * navigation, and clean teardown across Elementor live editor re-renders.
 */
(function ($) {
	'use strict';

	var tooltipUidCounter = 0;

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
	 * Client-side fallback tooltip resolver for editor previews or unresolved URLs.
	 *
	 * @param {string} rawUrl Destination URL string.
	 * @return {string}
	 */
	function deriveLinkTooltip(rawUrl) {
		var url = String(rawUrl || '').trim();
		if (!url || url === '#') {
			return '';
		}
		if (/^mailto:/i.test(url)) {
			var email = url.slice(7).split('?')[0].trim();
			return email ? 'Send email to ' + email : 'Send an email';
		}
		if (/^tel:/i.test(url)) {
			var phone = url.slice(4).trim();
			return phone ? 'Call ' + phone : 'Make a call';
		}
		if (url.charAt(0) === '#') {
			var anchor = humanizeUrlSlug(url.slice(1));
			return anchor ? 'Click to ' + anchor + ' section' : '';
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
			return 'Visit ' + urlHost;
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
		if (/\bpage$/i.test(label)) {
			return 'Click to ' + label;
		}
		return 'Click to ' + label + ' page';
	}

	/**
	 * Normalize whitespace for accessible name comparisons.
	 *
	 * @param {string} str Raw string.
	 * @return {string}
	 */
	function normalizeText(str) {
		return String(str || '').replace(/\s+/g, ' ').trim().toLowerCase();
	}

	/**
	 * Initialize a single Damena Hero Section instance.
	 *
	 * @param {jQuery|HTMLElement} $scope Elementor widget scope or wrapper container.
	 */
	function DamenaHeroSectionHandler($scope) {
		var container = ($scope && $scope.jquery) ? $scope[0] : $scope;
		if (!container) {
			return;
		}

		var wrapper = container.classList && container.classList.contains('damena-hero-section-wrapper')
			? container
			: container.querySelector('.damena-hero-section-wrapper');

		if (!wrapper) {
			return;
		}

		// Teardown previous instance listeners/timers on Elementor live preview re-renders.
		if (typeof wrapper._damenaHeroCleanup === 'function') {
			wrapper._damenaHeroCleanup();
			wrapper._damenaHeroCleanup = null;
		}

		var settings = {};
		var slides = [];
		try {
			var settingsRaw = wrapper.getAttribute('data-damena-hero-settings');
			var slidesRaw = wrapper.getAttribute('data-damena-hero-slides');
			if (settingsRaw) {
				settings = JSON.parse(settingsRaw);
			}
			if (slidesRaw) {
				slides = JSON.parse(slidesRaw);
			}
		} catch (err) {
			console.error('Damena Hero Section settings parse error:', err);
			return;
		}

		if (!Array.isArray(slides) || slides.length === 0) {
			return;
		}

		var totalCount = slides.length;
		var currentIndex = 0;
		var isAnimating = false;
		var autoplayTimer = null;
		var progressAnim = null;
		var copyAnim = null;

		var isEditMode = Boolean(
			window.elementorFrontend &&
			window.elementorFrontend.isEditMode &&
			window.elementorFrontend.isEditMode()
		);

		var autoplayDelay = Number(settings.autoplay_speed) >= 2000 ? Number(settings.autoplay_speed) : 6500;
		var isAutoplayConfigured = Boolean(settings.autoplay) && totalCount > 1 && !isEditMode;
		var isPausedByUser = false;
		var isHoveredOrFocused = false;
		var hasUserNavigated = false;
		var preloaderObserver = null;
		var isWaitingForPreloader = false;

		function isPreloaderRunning() {
			if (isEditMode || window.damenaPreloaderDone) {
				return false;
			}
			var loaderEl = document.getElementById('damena-preloader');
			var hasRootLock = document.documentElement && document.documentElement.classList.contains('damena-preloader-active');
			return Boolean(loaderEl || hasRootLock);
		}

		var reducedMotionMql = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
		function prefersReducedMotion() {
			return Boolean(reducedMotionMql && reducedMotionMql.matches);
		}

		// Scoped DOM nodes
		var mediaSlides = Array.prototype.slice.call(wrapper.querySelectorAll('.damena-hero-media-slide'));
		var copyEl = wrapper.querySelector('.damena-hero-copy');
		var subcategoryWrap = wrapper.querySelector('.damena-hero-subheading-wrap');
		var subcategoryText = wrapper.querySelector('.damena-hero-subcategory-text');
		var titleEl = wrapper.querySelector('.damena-hero-title');
		var descEl = wrapper.querySelector('.damena-hero-desc');
		var ctaRowEl = wrapper.querySelector('.damena-hero-cta-row');
		var primBtnEl = wrapper.querySelector('.damena-hero-btn--primary');
		var primBtnTextEl = wrapper.querySelector('.damena-hero-btn-text');
		var primBtnWrapEl = primBtnEl ? primBtnEl.closest('.damena-hero-btn-wrap') : null;
		var primTooltipEl = primBtnWrapEl ? primBtnWrapEl.querySelector('.damena-hero-btn-tooltip') : null;
		var secBtnEl = wrapper.querySelector('.damena-hero-btn--secondary');
		var secBtnTextEl = wrapper.querySelector('.damena-hero-secondary-btn-text');
		var secBtnWrapEl = secBtnEl ? secBtnEl.closest('.damena-hero-btn-wrap') : null;
		var secTooltipEl = secBtnWrapEl ? secBtnWrapEl.querySelector('.damena-hero-btn-tooltip') : null;
		var tooltipWraps = [primBtnWrapEl, secBtnWrapEl].filter(Boolean);

		tooltipWraps.forEach(function (wrapEl, idx) {
			var tipEl = wrapEl.querySelector('.damena-hero-btn-tooltip');
			if (tipEl && !tipEl.id) {
				tooltipUidCounter += 1;
				tipEl.id = 'damena-hero-cta-tip-' + tooltipUidCounter + '-' + idx;
			}
		});

		var prevBtn = wrapper.querySelector('.damena-hero-nav-prev');
		var nextBtn = wrapper.querySelector('.damena-hero-nav-next');
		var pauseBtn = wrapper.querySelector('.damena-hero-pause-btn');
		var currentNumEl = wrapper.querySelector('.damena-hero-current-num');
		var totalNumEl = wrapper.querySelector('.damena-hero-total-num');
		var progressBarEl = wrapper.querySelector('.damena-hero-progress-bar');
		var cardsTrackEl = wrapper.querySelector('.damena-hero-cards-track');
		var liveStatusEl = wrapper.querySelector('.damena-hero-live-status');

		if (totalNumEl) {
			totalNumEl.textContent = String(totalCount).padStart(2, '0');
		}

		/**
		 * Cancel any active autoplay timer and progress animation.
		 */
		function stopAutoplayTimers() {
			if (autoplayTimer) {
				clearTimeout(autoplayTimer);
				autoplayTimer = null;
			}
			if (progressAnim && typeof progressAnim.cancel === 'function') {
				progressAnim.cancel();
				progressAnim = null;
			}
			if (progressBarEl) {
				progressBarEl.style.transform = 'scaleX(0)';
			}
		}

		/**
		 * Start or restart autoplay cycle when allowed.
		 */
		function startAutoplay() {
			stopAutoplayTimers();

			if (!isAutoplayConfigured || isPausedByUser || isHoveredOrFocused || totalCount <= 1 || isWaitingForPreloader) {
				return;
			}

			if (progressBarEl && settings.show_progress) {
				if (typeof progressBarEl.animate === 'function' && !prefersReducedMotion()) {
					progressAnim = progressBarEl.animate(
						[
							{ transform: 'scaleX(0)' },
							{ transform: 'scaleX(1)' }
						],
						{
							duration: autoplayDelay,
							easing: 'linear',
							fill: 'forwards'
						}
					);
				} else {
					progressBarEl.style.transform = 'scaleX(1)';
				}
			}

			autoplayTimer = setTimeout(function () {
				goToSlide((currentIndex + 1) % totalCount, { userTriggered: false });
			}, autoplayDelay);
		}

		/**
		 * Compute upcoming slide indices for optional preview cards.
		 *
		 * @param {number} activeIdx Active slide index.
		 * @return {number[]}
		 */
		function getCardIndices(activeIdx) {
			var indices = [];
			for (var i = 1; i < totalCount; i++) {
				indices.push((activeIdx + i) % totalCount);
			}
			return indices;
		}

		/**
		 * Build a single accessible preview card button using DOM APIs.
		 *
		 * @param {number} slideIdx Slide index.
		 * @return {HTMLButtonElement}
		 */
		function createCardElement(slideIdx) {
			var item = slides[slideIdx];
			var cardBtn = document.createElement('button');
			cardBtn.type = 'button';
			cardBtn.className = 'damena-hero-card-item';
			cardBtn.setAttribute('data-slide-index', String(slideIdx));
			cardBtn.setAttribute(
				'aria-label',
				'Go to slide ' + (slideIdx + 1) + ' of ' + totalCount + (item.singleTitle ? ': ' + item.singleTitle : '')
			);

			if (item.image) {
				var imgEl = document.createElement('img');
				imgEl.className = 'damena-hero-card-bg';
				imgEl.src = item.image;
				imgEl.alt = '';
				imgEl.loading = 'lazy';
				imgEl.setAttribute('aria-hidden', 'true');
				if (item.imagePosition) {
					imgEl.style.objectPosition = item.imagePosition;
				}
				cardBtn.appendChild(imgEl);
			}

			var shadeEl = document.createElement('div');
			shadeEl.className = 'damena-hero-card-shade';
			shadeEl.setAttribute('aria-hidden', 'true');
			cardBtn.appendChild(shadeEl);

			var contentEl = document.createElement('div');
			contentEl.className = 'damena-hero-card-content';

			if (item.subcategory) {
				var subEl = document.createElement('p');
				subEl.className = 'damena-hero-card-subcategory';
				subEl.textContent = item.subcategory;
				contentEl.appendChild(subEl);
			}

			var cardTitleEl = document.createElement('span');
			cardTitleEl.className = 'damena-hero-card-title';
			cardTitleEl.textContent = item.singleTitle || item.plainTitle || '';
			contentEl.appendChild(cardTitleEl);

			cardBtn.appendChild(contentEl);

			cardBtn.addEventListener('click', function () {
				goToSlide(slideIdx, { userTriggered: true });
			});

			return cardBtn;
		}

		/**
		 * Render preview card list when enabled.
		 */
		function renderCards() {
			if (!cardsTrackEl || !settings.show_preview_cards) {
				return;
			}

			cardsTrackEl.textContent = '';
			var indices = getCardIndices(currentIndex);
			indices.forEach(function (idx) {
				var listItem = document.createElement('div');
				listItem.setAttribute('role', 'listitem');
				listItem.appendChild(createCardElement(idx));
				cardsTrackEl.appendChild(listItem);
			});

			if (!prefersReducedMotion() && typeof cardsTrackEl.animate === 'function' && cardsTrackEl.children.length) {
				cardsTrackEl.animate(
					[
						{ opacity: 0.72, transform: 'translateX(14px)' },
						{ opacity: 1, transform: 'translateX(0)' }
					],
					{
						duration: 340,
						easing: 'cubic-bezier(0.22, 1, 0.36, 1)'
					}
				);
			}
		}

		/**
		 * Keep CTA tooltip positioned within hero container bounds.
		 *
		 * @param {HTMLElement|null} wrapEl Button wrapper element.
		 */
		function alignTooltip(wrapEl) {
			if (!wrapEl) {
				return;
			}
			var tipEl = wrapEl.querySelector('.damena-hero-btn-tooltip');
			if (!tipEl || tipEl.hidden) {
				return;
			}
			tipEl.classList.remove('is-align-end');
			var wrapperRect = wrapper.getBoundingClientRect();
			var tipRect = tipEl.getBoundingClientRect();
			if (tipRect.right > wrapperRect.right - 16) {
				tipEl.classList.add('is-align-end');
				if (tipEl.getBoundingClientRect().left < wrapperRect.left + 16) {
					tipEl.classList.remove('is-align-end');
				}
			}
		}

		/**
		 * Update CTA anchor element and its hover/focus tooltip cleanly.
		 *
		 * @param {HTMLElement|null} wrapEl Button wrapper element.
		 * @param {HTMLAnchorElement|null} anchorEl Button anchor element.
		 * @param {HTMLElement|null} textEl Label span element.
		 * @param {HTMLElement|null} tooltipEl Sibling tooltip element.
		 * @param {string} label Button text.
		 * @param {string} url Destination URL.
		 * @param {string} tooltipText Server-resolved tooltip copy.
		 * @param {string} target Link target.
		 * @param {string} rel Link rel string.
		 * @param {boolean} allowed Whether button type is enabled globally.
		 */
		function syncCtaAnchor(wrapEl, anchorEl, textEl, tooltipEl, label, url, tooltipText, target, rel, allowed) {
			if (!anchorEl) {
				return false;
			}
			var visible = Boolean(allowed && label && String(label).trim() !== '');
			if (wrapEl) {
				wrapEl.hidden = !visible;
				wrapEl.classList.remove('is-tooltip-dismissed');
			}
			anchorEl.hidden = !visible;
			if (!visible) {
				if (tooltipEl) {
					tooltipEl.hidden = true;
					tooltipEl.textContent = '';
				}
				anchorEl.removeAttribute('aria-describedby');
				return false;
			}

			if (textEl) {
				textEl.textContent = label;
			} else {
				anchorEl.textContent = label;
			}
			anchorEl.setAttribute('href', url || '#');
			anchorEl.setAttribute('target', target || '_self');
			if (rel) {
				anchorEl.setAttribute('rel', rel);
			} else {
				anchorEl.removeAttribute('rel');
			}

			if (tooltipEl) {
				var resolvedTip = (tooltipText == null ? '' : String(tooltipText).trim()) || deriveLinkTooltip(url);
				var repeatsName = resolvedTip && normalizeText(resolvedTip) === normalizeText(label);
				var hasTip = Boolean(resolvedTip && !repeatsName);
				tooltipEl.textContent = hasTip ? resolvedTip : '';
				tooltipEl.hidden = !hasTip;
				tooltipEl.classList.remove('is-align-end');
				if (hasTip && tooltipEl.id) {
					anchorEl.setAttribute('aria-describedby', tooltipEl.id);
				} else {
					anchorEl.removeAttribute('aria-describedby');
				}
			}
			return true;
		}

		/**
		 * Commit slide data to DOM copy stack and stepper rail.
		 *
		 * @param {number} nextIndex Target slide index.
		 * @param {boolean} userTriggered Whether user initiated navigation.
		 */
		function applySlideContent(nextIndex, userTriggered) {
			var nextSlide = slides[nextIndex];
			if (!nextSlide) {
				return;
			}

			var subVal = nextSlide.subcategory == null ? '' : String(nextSlide.subcategory).trim();
			var hasSub = Boolean(settings.show_subcategory && subVal !== '');
			if (subcategoryWrap) {
				subcategoryWrap.hidden = !hasSub;
			}
			if (subcategoryText) {
				subcategoryText.textContent = hasSub ? subVal : '';
			}
			if (titleEl) {
				titleEl.innerHTML = nextSlide.title || '';
			}
			if (descEl) {
				descEl.innerHTML = nextSlide.desc || '';
			}

			var hasPrim = syncCtaAnchor(
				primBtnWrapEl,
				primBtnEl,
				primBtnTextEl,
				primTooltipEl,
				nextSlide.buttonText,
				nextSlide.buttonUrl,
				nextSlide.buttonTooltip,
				nextSlide.buttonTarget,
				nextSlide.buttonRel,
				true
			);
			var hasSec = syncCtaAnchor(
				secBtnWrapEl,
				secBtnEl,
				secBtnTextEl,
				secTooltipEl,
				nextSlide.secButtonText,
				nextSlide.secButtonUrl,
				nextSlide.secButtonTooltip,
				nextSlide.secButtonTarget,
				nextSlide.secButtonRel,
				Boolean(settings.show_secondary_button)
			);
			if (ctaRowEl) {
				ctaRowEl.hidden = !(hasPrim || hasSec);
			}

			if (currentNumEl) {
				currentNumEl.textContent = String(nextIndex + 1).padStart(2, '0');
			}

			if (copyEl) {
				copyEl.setAttribute('aria-label', 'Slide ' + (nextIndex + 1) + ' of ' + totalCount);
			}

			if (userTriggered && liveStatusEl) {
				var headingSummary = nextSlide.plainTitle ? ': ' + nextSlide.plainTitle : '';
				liveStatusEl.textContent = 'Slide ' + (nextIndex + 1) + ' of ' + totalCount + headingSummary;
			}
		}

		/**
		 * Navigate smoothly to target slide index.
		 *
		 * @param {number} targetIndex Target index.
		 * @param {{ userTriggered?: boolean }} options Navigation metadata.
		 */
		function goToSlide(targetIndex, options) {
			if (totalCount <= 1 || isAnimating) {
				return;
			}

			var opts = options || {};
			var nextIndex = ((targetIndex % totalCount) + totalCount) % totalCount;
			if (nextIndex === currentIndex) {
				return;
			}

			if (opts.userTriggered) {
				hasUserNavigated = true;
			}
			isAnimating = true;
			stopAutoplayTimers();

			if (copyAnim && typeof copyAnim.cancel === 'function') {
				copyAnim.cancel();
				copyAnim = null;
			}

			// Crossfade active media slide immediately on compositor.
			mediaSlides.forEach(function (slideNode, idx) {
				slideNode.classList.toggle('is-active', idx === nextIndex);
			});

			currentIndex = nextIndex;
			renderCards();

			var finishTransition = function () {
				if (copyEl) {
					copyEl.style.opacity = '';
					copyEl.style.transform = '';
				}
				isAnimating = false;
				startAutoplay();
			};

			if (!copyEl || prefersReducedMotion() || typeof copyEl.animate !== 'function') {
				applySlideContent(nextIndex, Boolean(opts.userTriggered));
				finishTransition();
				return;
			}

			var direction = opts.direction === 'prev' ? -1 : 1;
			var outAnim = copyEl.animate(
				[
					{ opacity: 1, transform: 'translateY(0)' },
					{ opacity: 0, transform: 'translateY(' + (-6 * direction) + 'px)' }
				],
				{
					duration: 150,
					easing: 'ease-in',
					fill: 'forwards'
				}
			);
			copyAnim = outAnim;

			outAnim.onfinish = function () {
				applySlideContent(nextIndex, Boolean(opts.userTriggered));
				var inAnim = copyEl.animate(
					[
						{ opacity: 0, transform: 'translateY(' + (10 * direction) + 'px)' },
						{ opacity: 1, transform: 'translateY(0)' }
					],
					{
						duration: 280,
						easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
						fill: 'forwards'
					}
				);
				copyAnim = inAnim;
				inAnim.onfinish = function () {
					if (typeof inAnim.cancel === 'function') {
						inAnim.cancel();
					}
					copyAnim = null;
					finishTransition();
				};
				inAnim.oncancel = function () {
					copyAnim = null;
					finishTransition();
				};
			};

			outAnim.oncancel = function () {
				copyAnim = null;
				isAnimating = false;
			};
		}

		// Handlers for controls
		function onPrevClick(e) {
			e.preventDefault();
			hasUserNavigated = true;
			goToSlide(currentIndex - 1, { userTriggered: true, direction: 'prev' });
		}

		function onNextClick(e) {
			e.preventDefault();
			hasUserNavigated = true;
			goToSlide(currentIndex + 1, { userTriggered: true, direction: 'next' });
		}

		function onPauseClick(e) {
			e.preventDefault();
			isPausedByUser = !isPausedByUser;
			if (pauseBtn) {
				pauseBtn.setAttribute('data-state', isPausedByUser ? 'paused' : 'playing');
				pauseBtn.setAttribute(
					'aria-label',
					isPausedByUser ? 'Resume slide rotation' : 'Pause slide rotation'
				);
			}
			if (isPausedByUser) {
				stopAutoplayTimers();
			} else {
				startAutoplay();
			}
		}

		function onMouseEnter() {
			if (!settings.pause_on_hover) {
				return;
			}
			isHoveredOrFocused = true;
			stopAutoplayTimers();
		}

		function onMouseLeave() {
			if (!settings.pause_on_hover) {
				return;
			}
			isHoveredOrFocused = false;
			startAutoplay();
		}

		function onFocusIn() {
			if (!settings.pause_on_hover) {
				return;
			}
			isHoveredOrFocused = true;
			stopAutoplayTimers();
		}

		function onFocusOut(e) {
			if (!settings.pause_on_hover) {
				return;
			}
			if (e.relatedTarget && wrapper.contains(e.relatedTarget)) {
				return;
			}
			isHoveredOrFocused = false;
			startAutoplay();
		}

		function onKeyDown(e) {
			if (e.key === 'Escape' && tooltipWraps.length) {
				tooltipWraps.forEach(function (wrapEl) {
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
				});
				return;
			}
			if (!settings.keyboard_nav || totalCount <= 1) {
				return;
			}
			if (e.ctrlKey || e.metaKey || e.altKey) {
				return;
			}
			var target = e.target;
			if (target && (
				target.tagName === 'INPUT' ||
				target.tagName === 'TEXTAREA' ||
				target.tagName === 'SELECT' ||
				target.isContentEditable
			)) {
				return;
			}
			// Scope global arrow shortcuts to when hero is visible or focused inside.
			if (!wrapper.contains(document.activeElement) && document.activeElement !== document.body) {
				return;
			}
			if (e.key === 'ArrowRight') {
				e.preventDefault();
				goToSlide(currentIndex + 1, { userTriggered: true, direction: 'next' });
			} else if (e.key === 'ArrowLeft') {
				e.preventDefault();
				goToSlide(currentIndex - 1, { userTriggered: true, direction: 'prev' });
			}
		}

		// Touch / pointer swipe detection
		var touchStartX = null;
		var touchStartY = null;

		function onTouchStart(e) {
			if (!e.touches || e.touches.length !== 1) {
				return;
			}
			touchStartX = e.touches[0].clientX;
			touchStartY = e.touches[0].clientY;
		}

		function onTouchEnd(e) {
			if (touchStartX === null || !e.changedTouches || !e.changedTouches.length) {
				return;
			}
			var dx = e.changedTouches[0].clientX - touchStartX;
			var dy = e.changedTouches[0].clientY - touchStartY;
			touchStartX = null;
			touchStartY = null;

			if (Math.abs(dx) < 48 || Math.abs(dx) <= Math.abs(dy)) {
				return;
			}
			if (dx < 0) {
				goToSlide(currentIndex + 1, { userTriggered: true, direction: 'next' });
			} else {
				goToSlide(currentIndex - 1, { userTriggered: true, direction: 'prev' });
			}
		}

		if (prevBtn) {
			prevBtn.addEventListener('click', onPrevClick);
		}
		if (nextBtn) {
			nextBtn.addEventListener('click', onNextClick);
		}
		if (pauseBtn) {
			pauseBtn.addEventListener('click', onPauseClick);
		}
		var tooltipCleanupListeners = [];
		tooltipWraps.forEach(function (wrapEl) {
			var onWrapEnter = function () {
				alignTooltip(wrapEl);
			};
			var onWrapLeave = function () {
				wrapEl.classList.remove('is-tooltip-dismissed');
			};
			var onWrapFocusIn = function () {
				alignTooltip(wrapEl);
			};
			var onWrapFocusOut = function (e) {
				if (e.relatedTarget && wrapEl.contains(e.relatedTarget)) {
					return;
				}
				wrapEl.classList.remove('is-tooltip-dismissed');
			};
			wrapEl.addEventListener('mouseenter', onWrapEnter);
			wrapEl.addEventListener('mouseleave', onWrapLeave);
			wrapEl.addEventListener('focusin', onWrapFocusIn);
			wrapEl.addEventListener('focusout', onWrapFocusOut);
			tooltipCleanupListeners.push(function () {
				wrapEl.removeEventListener('mouseenter', onWrapEnter);
				wrapEl.removeEventListener('mouseleave', onWrapLeave);
				wrapEl.removeEventListener('focusin', onWrapFocusIn);
				wrapEl.removeEventListener('focusout', onWrapFocusOut);
			});
		});

		wrapper.addEventListener('mouseenter', onMouseEnter);
		wrapper.addEventListener('mouseleave', onMouseLeave);
		wrapper.addEventListener('focusin', onFocusIn);
		wrapper.addEventListener('focusout', onFocusOut);
		wrapper.addEventListener('touchstart', onTouchStart, { passive: true });
		wrapper.addEventListener('touchend', onTouchEnd, { passive: true });
		document.addEventListener('keydown', onKeyDown);

		/**
		 * Ensure slide 1 is active and visible on initial mount.
		 */
		function ensureFirstSlideVisible() {
			currentIndex = 0;
			mediaSlides.forEach(function (slideNode, idx) {
				slideNode.classList.toggle('is-active', idx === 0);
			});
			applySlideContent(0, false);
			renderCards();
		}

		function releasePreloaderGate() {
			if (!isWaitingForPreloader) {
				return;
			}
			isWaitingForPreloader = false;
			window.removeEventListener('damena:preloader:done', releasePreloaderGate);
			if (preloaderObserver) {
				preloaderObserver.disconnect();
				preloaderObserver = null;
			}
			if (!hasUserNavigated && currentIndex !== 0) {
				ensureFirstSlideVisible();
			}
			startAutoplay();
		}

		// Always show the first slide first on load.
		ensureFirstSlideVisible();

		if (isPreloaderRunning()) {
			isWaitingForPreloader = true;
			window.addEventListener('damena:preloader:done', releasePreloaderGate, { once: true });

			if (typeof MutationObserver === 'function') {
				preloaderObserver = new MutationObserver(function () {
					if (!isPreloaderRunning()) {
						releasePreloaderGate();
					}
				});
				preloaderObserver.observe(document.documentElement, {
					attributes: true,
					attributeFilter: ['class'],
					childList: true,
					subtree: true
				});
			}
		} else {
			startAutoplay();
		}

		wrapper._damenaHeroCleanup = function () {
			stopAutoplayTimers();
			window.removeEventListener('damena:preloader:done', releasePreloaderGate);
			if (preloaderObserver) {
				preloaderObserver.disconnect();
				preloaderObserver = null;
			}
			if (copyAnim && typeof copyAnim.cancel === 'function') {
				copyAnim.cancel();
				copyAnim = null;
			}
			if (prevBtn) {
				prevBtn.removeEventListener('click', onPrevClick);
			}
			if (nextBtn) {
				nextBtn.removeEventListener('click', onNextClick);
			}
			if (pauseBtn) {
				pauseBtn.removeEventListener('click', onPauseClick);
			}
			tooltipCleanupListeners.forEach(function (fn) {
				fn();
			});
			wrapper.removeEventListener('mouseenter', onMouseEnter);
			wrapper.removeEventListener('mouseleave', onMouseLeave);
			wrapper.removeEventListener('focusin', onFocusIn);
			wrapper.removeEventListener('focusout', onFocusOut);
			wrapper.removeEventListener('touchstart', onTouchStart);
			wrapper.removeEventListener('touchend', onTouchEnd);
			document.removeEventListener('keydown', onKeyDown);
		};
	}

	// Register Elementor Frontend Hook
	$(window).on('elementor/frontend/init', function () {
		if (window.elementorFrontend && window.elementorFrontend.hooks) {
			elementorFrontend.hooks.addAction(
				'frontend/element_ready/damena-hero-section.default',
				DamenaHeroSectionHandler
			);
		}
	});

	// Fallback for standalone / non-Elementor preview or late script execution
	$(document).ready(function () {
		$('.damena-hero-section-wrapper').each(function () {
			DamenaHeroSectionHandler(this);
		});
	});
})(jQuery);
