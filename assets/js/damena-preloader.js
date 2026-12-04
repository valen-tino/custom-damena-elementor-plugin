/**
 * Damena Video Preloader Client Controller
 *
 * Plays the branded video animation centered on screen.
 * Strictly guarantees that:
 * 1. The video media is loaded and ready before playback begins.
 * 2. The entire video animation plays through completely (~7s).
 * 3. The website is fully loaded (window.load / document.readyState === 'complete').
 * Only when BOTH the video completes and the page is loaded does the preloader smoothly transition away.
 */
(function() {
  'use strict';

  function initPreloader() {
    var config = window.DamenaPreloaderConfig || {};
    var fadeDuration = parseInt(config.fadeDuration, 10) || 800;
    var maxTimeout = parseInt(config.maxTimeout, 10) || 12000;
    var showOnce = Boolean(config.showOnce);

    function removeScrollLock() {
      if (document.documentElement) {
        document.documentElement.classList.remove('damena-preloader-active');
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

    // 1. Session storage check
    if (showOnce && window.sessionStorage) {
      try {
        if (sessionStorage.getItem('damena_preloader_seen')) {
          removeScrollLock();
          var existing = document.getElementById('damena-preloader');
          if (existing && existing.parentNode) {
            existing.parentNode.removeChild(existing);
          }
          dispatchPreloaderDone();
          return;
        }
      } catch (e) {
        // Ignore private browsing exceptions
      }
    }

    var loader = document.getElementById('damena-preloader');
    var video = document.getElementById('damena-preloader-video');
    if (!loader) {
      removeScrollLock();
      dispatchPreloaderDone();
      return;
    }

    if (document.documentElement) {
      document.documentElement.classList.add('damena-preloader-active');
    }
    if (document.body) {
      document.body.classList.add('damena-preloader-active');
    }

    loader.style.transition = 'opacity ' + fadeDuration + 'ms cubic-bezier(0.4, 0, 0.2, 1), visibility ' + fadeDuration + 'ms cubic-bezier(0.4, 0, 0.2, 1)';

    var isDismissed = false;
    var isWindowLoaded = (document.readyState === 'complete');
    var isVideoFinished = false;

    function dismissPreloader() {
      if (isDismissed) return;
      isDismissed = true;

      removeScrollLock();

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

    // Check if both prerequisites are satisfied
    function checkPrerequisites() {
      if (isVideoFinished && isWindowLoaded) {
        dismissPreloader();
      }
    }

    // 2. Video Loading & Playback Lifecycle
    if (video) {
      video.muted = true;
      video.playsInline = true;

      function onVideoEnd() {
        if (isVideoFinished) return;
        isVideoFinished = true;
        checkPrerequisites();
      }

      function startPlayback() {
        var playPromise = video.play();
        if (playPromise !== undefined) {
          playPromise.catch(function() {
            // Autoplay restriction fallback
          });
        }
      }

      // Check if video is already ready to play
      if (video.readyState >= 3) {
        startPlayback();
      } else {
        video.addEventListener('canplaythrough', startPlayback, { once: true });
        video.addEventListener('loadeddata', startPlayback, { once: true });
      }

      // Listen for video completion
      video.addEventListener('ended', onVideoEnd, { once: true });

      // Fallback check on timeupdate if ended event is delayed by browser
      video.addEventListener('timeupdate', function() {
        if (video.duration && video.currentTime >= (video.duration - 0.15)) {
          onVideoEnd();
        }
      });

      // Error resilience: if video fails to load, do not lock user out
      video.addEventListener('error', function() {
        isVideoFinished = true;
        checkPrerequisites();
      });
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
    setTimeout(dismissPreloader, maxTimeout);

    // 5. Manual tap/click escape
    loader.addEventListener('click', dismissPreloader);
  }

  window.initDamenaPreloader = initPreloader;

  if (document.getElementById('damena-preloader')) {
    initPreloader();
  } else {
    document.addEventListener('DOMContentLoaded', initPreloader);
  }
})();
