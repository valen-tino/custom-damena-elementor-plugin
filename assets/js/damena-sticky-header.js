/**
 * Damena Sticky Header Scroll Safeguard
 *
 * Applies .damena-sticky-header--scrolled immediately once scroll exceeds the
 * configured pixel threshold so white navigation text never sits transparent
 * over light sections during rapid scrolls, hash jumps, or preloader unlock.
 */
( function () {
	'use strict';

	var config = window.damenaStickyHeaderConfig || {};
	var rawOffset = parseInt( config.scrollOffset, 10 );
	var scrollThreshold = isNaN( rawOffset ) || rawOffset < 0 ? 10 : rawOffset;
	var ticking = false;

	function getScrollTop() {
		return window.scrollY || window.pageYOffset || document.documentElement.scrollTop || 0;
	}

	function syncStickyHeaders() {
		ticking = false;
		if ( document.body && document.body.classList.contains( 'elementor-editor-active' ) ) {
			return;
		}

		var isScrolled = getScrollTop() > scrollThreshold;
		var headers = document.querySelectorAll(
			'.elementor-location-header .sticky-menu:not(.elementor-sticky__spacer), .elementor-location-header .elementor-sticky:not(.elementor-sticky__spacer)'
		);

		headers.forEach( function ( el ) {
			if ( el.closest && el.closest( 'dialog.damena-mm-dialog' ) ) {
				return;
			}
			el.classList.toggle( 'damena-sticky-header--scrolled', isScrolled );
		} );
	}

	function requestSync() {
		if ( ! ticking ) {
			ticking = true;
			window.requestAnimationFrame( syncStickyHeaders );
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', syncStickyHeaders, { once: true } );
	} else {
		syncStickyHeaders();
	}

	window.addEventListener( 'scroll', requestSync, { passive: true } );
	window.addEventListener( 'resize', requestSync, { passive: true } );
	window.addEventListener( 'hashchange', syncStickyHeaders );
	window.addEventListener( 'load', syncStickyHeaders );
	document.addEventListener( 'damena:preloader:done', syncStickyHeaders );

	if ( window.jQuery ) {
		window.jQuery( window ).on( 'elementor/frontend/init', function () {
			syncStickyHeaders();
			if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
				window.elementorFrontend.hooks.addAction( 'frontend/element_ready/container', requestSync );
			}
		} );
	}
}() );
