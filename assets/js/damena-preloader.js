/**
 * Damena Video Preloader Client Controller
 *
 * Plays the branded video animation centered on screen over an instant fallback mark.
 * Supports two configurable dismissal modes:
 * - 'page_load' (default): dismisses smoothly once window.load completes and minDuration elapses.
 * - 'video_end': waits for both video completion and window.load (capped by safety watchdogs/maxTimeout).
 * Fails open immediately on reduced motion, autoplay rejection, source errors, or stalled playback.
 */
(function() {
  'use strict';

  var isInitialized = false;
  var hashAlignmentScheduled = false;

  function escapeCssSelector(value) {
    if (window.CSS && typeof window.CSS.escape === 'function') {
      return window.CSS.escape(value);
    }
    return String(value).replace(/([^\w-])/g, '\\$1');
  }

  function resolveHashTarget() {
    var rawHash = window.location.hash;
    if (!rawHash || rawHash === '#') {
      return null;
    }

    var id = rawHash.slice(1);
    try {
      id = decodeURIComponent(id);
    } catch (e) {
      // Keep raw fragment if percent-encoding is malformed.
    }
    if (!id) {
      return null;
    }

    var target = document.getElementById(id);
    if (target && target.getClientRects().length > 0) {
      return target;
    }

    // Handle Elementor responsive sections where an ID might be duplicated across hidden/visible nodes.
    try {
      var duplicates = document.querySelectorAll('[id="' + escapeCssSelector(id) + '"]');
      for (var i = 0; i < duplicates.length; i++) {
        if (duplicates[i].getClientRects().length > 0) {
          return duplicates[i];
        }
      }
    } catch (e) {}

    var named = document.getElementsByName(id);
    for (var j = 0; j < named.length; j++) {
      if (named[j] && named[j].getClientRects().length > 0) {
        return named[j];
      }
    }

    return target;
  }

  function parseElementorNumber(val) {
    if (val && typeof val === 'object' && val.size !== undefined) {
      val = val.size;
    }
    var num = parseFloat(val);
    return isFinite(num) ? num : NaN;
  }

  function getStickyHeaderOffset(target) {
    var cssScrollMargin = parseFloat(window.getComputedStyle(target).scrollMarginTop);
    if (isFinite(cssScrollMargin) && cssScrollMargin > 0) {
      return cssScrollMargin;
    }

    var maxBottom = 0;
    var adminBarBottom = 0;
    var adminBar = document.getElementById('wpadminbar');
    if (adminBar) {
      var adminStyle = window.getComputedStyle(adminBar);
      var adminRect = adminBar.getBoundingClientRect();
      if (
        adminStyle.display !== 'none' &&
        adminStyle.visibility !== 'hidden' &&
        (adminStyle.position === 'fixed' || adminStyle.position === 'sticky') &&
        adminRect.height > 0 &&
        adminRect.bottom > 0
      ) {
        adminBarBottom = adminRect.bottom;
        maxBottom = Math.max(maxBottom, adminBarBottom);
      }
    }

    var candidates = [];
    try {
      candidates = document.querySelectorAll(
        '.sticky-menu, .elementor-location-header .elementor-sticky, .elementor-location-header [data-settings*="\\"sticky\\""], .elementor-sticky--active'
      );
    } catch (e) {
      return maxBottom;
    }

    for (var i = 0; i < candidates.length; i++) {
      var el = candidates[i];
      if (!el || el === target || el.contains(target) || target.contains(el)) {
        continue;
      }
      if (el.closest && (el.closest('.elementor-sticky__spacer') || el.closest('dialog.damena-mm-dialog'))) {
        continue;
      }

      var style = window.getComputedStyle(el);
      if (style.display === 'none' || style.visibility === 'hidden') {
        continue;
      }

      var rect = el.getBoundingClientRect();
      if (rect.height <= 0) {
        continue;
      }

      if (style.position === 'fixed') {
        if (rect.bottom > 0 && rect.top < window.innerHeight * 0.45) {
          maxBottom = Math.max(maxBottom, rect.bottom);
        }
        continue;
      }

      if (style.position === 'sticky') {
        var parentEl = el.parentElement;
        var parentCoversTarget = true;
        if (parentEl && parentEl !== document.body && parentEl !== document.documentElement) {
          var parentRect = parentEl.getBoundingClientRect();
          var targetRect = target.getBoundingClientRect();
          parentCoversTarget = parentRect.bottom > targetRect.top;
        }
        if (parentCoversTarget && rect.bottom > 0 && rect.top < window.innerHeight * 0.45) {
          maxBottom = Math.max(maxBottom, rect.bottom);
        }
        continue;
      }

      // Before scrollY > 0 or Elementor sticky init, inspect top-sticky Elementor settings.
      var settingsRaw = el.getAttribute('data-settings');
      if (settingsRaw) {
        try {
          var settings = JSON.parse(settingsRaw);
          if (settings && settings.sticky === 'top') {
            var customOffset = parseElementorNumber(settings.sticky_anchor_link_offset);
            if (isFinite(customOffset) && customOffset > 0) {
              maxBottom = Math.max(maxBottom, customOffset);
            } else {
              var stickyOffset = parseElementorNumber(settings.sticky_offset);
              var topOffset = isFinite(stickyOffset) ? stickyOffset : 0;
              maxBottom = Math.max(maxBottom, adminBarBottom + topOffset + rect.height);
            }
          }
        } catch (e) {}
      }
    }

    return maxBottom;
  }

  function scrollInstantTo(y) {
    var root = document.documentElement;
    var prevScrollBehavior = root ? root.style.scrollBehavior : '';
    var currentX = window.scrollX !== undefined ? window.scrollX : window.pageXOffset || 0;

    if (root) {
      root.style.scrollBehavior = 'auto';
    }

    try {
      window.scrollTo({ top: y, left: currentX, behavior: 'instant' });
    } catch (e) {
      window.scrollTo(currentX, y);
    }

    if (root) {
      root.style.scrollBehavior = prevScrollBehavior;
    }
  }

  function emitScrollEvent() {
    try {
      window.dispatchEvent(new Event('scroll'));
    } catch (e) {
      var evt = document.createEvent('Event');
      evt.initEvent('scroll', false, false);
      window.dispatchEvent(evt);
    }
  }

  function alignToHashTarget(options) {
    var opts = options || {};
    var target = resolveHashTarget();
    if (!target) {
      return false;
    }

    var offset = getStickyHeaderOffset(target);
    var rect = target.getBoundingClientRect();
    var currentY = window.scrollY !== undefined ? window.scrollY : window.pageYOffset || 0;
    var targetY = Math.max(0, Math.round(currentY + rect.top - offset));

    scrollInstantTo(targetY);
    emitScrollEvent();

    if (opts.verifyAfterSticky && typeof window.requestAnimationFrame === 'function') {
      window.requestAnimationFrame(function() {
        if (opts.shouldAbort && opts.shouldAbort()) {
          return;
        }
        var refreshedTarget = resolveHashTarget();
        if (!refreshedTarget) {
          return;
        }
        var nextOffset = getStickyHeaderOffset(refreshedTarget);
        var nextRect = refreshedTarget.getBoundingClientRect();
        if (Math.abs(nextRect.top - nextOffset) > 2) {
          var nextY = window.scrollY !== undefined ? window.scrollY : window.pageYOffset || 0;
          scrollInstantTo(Math.max(0, Math.round(nextY + nextRect.top - nextOffset)));
          emitScrollEvent();
        }
      });
    }

    return true;
  }

  function scheduleHashScroll() {
    if (hashAlignmentScheduled) {
      return;
    }
    if (!window.location.hash || window.location.hash === '#') {
      return;
    }
    hashAlignmentScheduled = true;

    var hasUserScrolled = false;
    var cleanupInteractionWatchers = function() {
      window.removeEventListener('wheel', markUserScrolled);
      window.removeEventListener('touchstart', markUserScrolled);
      window.removeEventListener('keydown', onScrollKey);
    };

    function markUserScrolled() {
      hasUserScrolled = true;
      cleanupInteractionWatchers();
    }

    function onScrollKey(e) {
      var key = e.key || '';
      if (
        key === 'ArrowDown' ||
        key === 'ArrowUp' ||
        key === 'PageDown' ||
        key === 'PageUp' ||
        key === 'Home' ||
        key === 'End' ||
        key === ' ' ||
        key === 'Spacebar'
      ) {
        markUserScrolled();
      }
    }

    function shouldAbort() {
      return hasUserScrolled;
    }

    function runAlignment() {
      if (hasUserScrolled) {
        return;
      }
      alignToHashTarget({ verifyAfterSticky: true, shouldAbort: shouldAbort });
    }

    // Align immediately when the target is already in the DOM, then watch for late image/font shifts until load.
    var alignedNow = runAlignment();

    if (document.readyState !== 'complete') {
      window.addEventListener('wheel', markUserScrolled, { passive: true });
      window.addEventListener('touchstart', markUserScrolled, { passive: true });
      window.addEventListener('keydown', onScrollKey, { passive: true });

      if (!alignedNow && document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', runAlignment, { once: true });
      }

      window.addEventListener(
        'load',
        function() {
          runAlignment();
          cleanupInteractionWatchers();
        },
        { once: true }
      );
    }
  }

  function initPreloader() {
    if (isInitialized) {
      return;
    }

    var config = window.DamenaPreloaderConfig || {};
    var parsedFade = parseInt(config.fadeDuration, 10);
    var parsedMin = parseInt(config.minDuration, 10);
    var parsedMax = parseInt(config.maxTimeout, 10);
    var fadeDuration = isFinite(parsedFade) ? Math.min(1500, Math.max(100, parsedFade)) : 400;
    var minDuration = isFinite(parsedMin) ? Math.min(5000, Math.max(0, parsedMin)) : 1200;
    var maxTimeout = isFinite(parsedMax) ? Math.min(15000, Math.max(500, parsedMax)) : 5000;
    var waitMode = (config.waitMode === 'video_end') ? 'video_end' : 'page_load';
    var showOnce = Boolean(config.showOnce);
    var startTime = (window.performance && typeof window.performance.now === 'function')
      ? window.performance.now()
      : Date.now();

    function removeScrollLock() {
      if (document.documentElement) {
        document.documentElement.classList.remove('damena-preloader-active');
        document.documentElement.classList.remove('damena-preloader-skip');
      }
      if (document.body) {
        document.body.classList.remove('damena-preloader-active');
      }
    }

    function dispatchPreloaderDone() {
      if (window.damenaPreloaderDone) {
        return;
      }
      window.damenaPreloaderDone = true;
      try {
        window.dispatchEvent(new CustomEvent('damena:preloader:done'));
      } catch (e) {
        var evt = document.createEvent('CustomEvent');
        evt.initCustomEvent('damena:preloader:done', false, false, null);
        window.dispatchEvent(evt);
      }
    }

    var loader = document.getElementById('damena-preloader');
    if (!loader && document.readyState === 'loading') {
      return;
    }

    isInitialized = true;

    // 0. Honor reduced-motion preference immediately
    var prefersReduced = false;
    try {
      prefersReduced = Boolean(
        window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches
      );
    } catch (e) {}

    if (prefersReduced) {
      removeScrollLock();
      if (loader && loader.parentNode) {
        loader.parentNode.removeChild(loader);
      }
      scheduleHashScroll();
      dispatchPreloaderDone();
      return;
    }

    // 1. Session storage check
    if (showOnce && window.sessionStorage) {
      try {
        if (sessionStorage.getItem('damena_preloader_seen')) {
          removeScrollLock();
          if (loader && loader.parentNode) {
            loader.parentNode.removeChild(loader);
          }
          scheduleHashScroll();
          dispatchPreloaderDone();
          return;
        }
      } catch (e) {
        // Ignore private browsing exceptions
      }
    }

    var video = document.getElementById('damena-preloader-video');
    if (!loader) {
      removeScrollLock();
      scheduleHashScroll();
      dispatchPreloaderDone();
      return;
    }

    if (document.documentElement) {
      document.documentElement.classList.remove('damena-preloader-skip');
      document.documentElement.classList.add('damena-preloader-active');
    }
    if (document.body) {
      document.body.classList.add('damena-preloader-active');
    }

    loader.style.transition = 'opacity ' + fadeDuration + 'ms cubic-bezier(0.4, 0, 0.2, 1), visibility ' + fadeDuration + 'ms cubic-bezier(0.4, 0, 0.2, 1)';

    var isDismissed = false;
    var isCleanedUp = false;
    var isWindowLoaded = (document.readyState === 'complete');
    var isVideoFinished = false;
    var isVideoReady = false;
    var dismissTimer = null;
    var maxTimeoutTimer = null;
    var startWatchdogTimer = null;
    var stallTimer = null;

    function clearTimers() {
      if (dismissTimer) {
        clearTimeout(dismissTimer);
        dismissTimer = null;
      }
      if (maxTimeoutTimer) {
        clearTimeout(maxTimeoutTimer);
        maxTimeoutTimer = null;
      }
      if (startWatchdogTimer) {
        clearTimeout(startWatchdogTimer);
        startWatchdogTimer = null;
      }
      if (stallTimer) {
        clearTimeout(stallTimer);
        stallTimer = null;
      }
    }

    function getElapsedMs() {
      var now = (window.performance && typeof window.performance.now === 'function')
        ? window.performance.now()
        : Date.now();
      return Math.max(0, now - startTime);
    }

    function markVideoReady() {
      if (isVideoReady || isDismissed) {
        return;
      }
      isVideoReady = true;
      if (startWatchdogTimer) {
        clearTimeout(startWatchdogTimer);
        startWatchdogTimer = null;
      }
      if (stallTimer) {
        clearTimeout(stallTimer);
        stallTimer = null;
      }
      loader.classList.add('damena-preloader--video-ready');
    }

    function dismissPreloader() {
      if (isDismissed) return;
      isDismissed = true;
      clearTimers();

      removeScrollLock();
      // Snap to the URL hash target while the overlay is still opaque at the start of its fade-out.
      scheduleHashScroll();

      if (showOnce && window.sessionStorage) {
        try {
          sessionStorage.setItem('damena_preloader_seen', '1');
        } catch (e) {}
      }

      loader.classList.add('damena-preloader--hiding');
      loader.style.opacity = '0';
      loader.style.visibility = 'hidden';
      loader.style.pointerEvents = 'none';

      var cleanup = function() {
        if (isCleanedUp) {
          return;
        }
        isCleanedUp = true;
        if (video) {
          try {
            video.pause();
          } catch (e) {}
        }
        if (loader && loader.parentNode) {
          loader.parentNode.removeChild(loader);
        }
        dispatchPreloaderDone();
      };

      loader.addEventListener('transitionend', cleanup, { once: true });
      setTimeout(cleanup, fadeDuration + 200);
    }

    // Check if prerequisites for the active wait mode are satisfied
    function checkPrerequisites() {
      if (isDismissed) {
        return;
      }

      var readyToDismiss = (waitMode === 'video_end')
        ? (isVideoFinished && isWindowLoaded)
        : isWindowLoaded;

      if (!readyToDismiss) {
        return;
      }

      var remaining = Math.max(0, minDuration - getElapsedMs());
      if (remaining > 0) {
        if (!dismissTimer) {
          dismissTimer = setTimeout(dismissPreloader, remaining);
        }
        return;
      }

      dismissPreloader();
    }

    // 2. Video Loading & Playback Lifecycle
    if (video) {
      video.muted = true;
      video.playsInline = true;

      function onVideoEnd() {
        if (isVideoFinished) return;
        isVideoFinished = true;
        if (startWatchdogTimer) {
          clearTimeout(startWatchdogTimer);
          startWatchdogTimer = null;
        }
        if (stallTimer) {
          clearTimeout(stallTimer);
          stallTimer = null;
        }
        checkPrerequisites();
      }

      function startPlayback() {
        if (isDismissed || isVideoFinished) {
          return;
        }
        var playPromise;
        try {
          playPromise = video.play();
        } catch (e) {
          onVideoEnd();
          return;
        }
        if (playPromise && typeof playPromise.catch === 'function') {
          playPromise.catch(function() {
            onVideoEnd();
          });
        }
      }

      function scheduleStallFallback() {
        if (isVideoReady || isVideoFinished || isDismissed || stallTimer) {
          return;
        }
        stallTimer = setTimeout(function() {
          stallTimer = null;
          if (!isVideoReady && video.readyState < 2) {
            onVideoEnd();
          }
        }, 1200);
      }

      // Reveal video layer only once a real frame is ready/playing
      video.addEventListener('playing', markVideoReady, { once: true });
      video.addEventListener('loadeddata', function() {
        if (video.readyState >= 2 && !video.paused) {
          markVideoReady();
        }
      }, { once: true });

      // Catch early load/source failures or frames already ready before deferred script ran
      if (video.error || video.networkState === 3) {
        onVideoEnd();
      } else if (video.readyState >= 2) {
        if (video.currentTime > 0) {
          markVideoReady();
        }
        startPlayback();
      } else {
        video.addEventListener('canplaythrough', startPlayback, { once: true });
        video.addEventListener('loadeddata', startPlayback, { once: true });
      }

      // Listen for video completion
      video.addEventListener('ended', onVideoEnd, { once: true });

      // Fallback check on timeupdate if ended event is delayed by browser
      video.addEventListener('timeupdate', function() {
        if (video.currentTime > 0) {
          markVideoReady();
        }
        if (video.duration && video.currentTime >= (video.duration - 0.15)) {
          onVideoEnd();
        }
      });

      // Error & stall resilience: never leave the user or auditor stuck on a blank video
      video.addEventListener('error', onVideoEnd);
      video.addEventListener('stalled', scheduleStallFallback);
      video.addEventListener('abort', scheduleStallFallback);

      var sources = video.querySelectorAll('source');
      if (sources.length > 0) {
        var lastSource = sources[sources.length - 1];
        lastSource.addEventListener('error', function() {
          if (!isVideoReady) {
            onVideoEnd();
          }
        });
      }

      // Fail-open if playback never advances past frame 0 (e.g. missing codec or blocked autoplay)
      startWatchdogTimer = setTimeout(function() {
        startWatchdogTimer = null;
        if (!isVideoReady && !isVideoFinished) {
          onVideoEnd();
        }
      }, 1800);
    } else {
      // If no video element exists, mark video condition as satisfied
      isVideoFinished = true;
    }

    // 3. Website Full Load Lifecycle
    if (document.readyState === 'complete') {
      isWindowLoaded = true;
      checkPrerequisites();
    } else {
      window.addEventListener('load', function() {
        isWindowLoaded = true;
        checkPrerequisites();
      });
    }

    // 4. Safety fallback: always dismiss if external assets or network hang
    maxTimeoutTimer = setTimeout(dismissPreloader, maxTimeout);

    // 5. Manual tap/click escape
    loader.addEventListener('click', dismissPreloader);
  }

  window.initDamenaPreloader = initPreloader;

  if (document.getElementById('damena-preloader')) {
    initPreloader();
  } else if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPreloader);
  } else {
    initPreloader();
  }
})();
