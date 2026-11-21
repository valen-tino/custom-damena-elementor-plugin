/**
 * Damena Auth Bar
 *
 * Dropdown behavior for the member state: click the account icon to
 * toggle the menu, close on outside click, close on Escape and return
 * focus to the toggle. Binds both on plain page loads and when
 * Elementor re-renders the widget.
 */
( function ( $ ) {
	'use strict';

	function closeAllBars() {
		$( '.damena-auth-bar.is-open' )
			.removeClass( 'is-open' )
			.find( '.damena-auth-bar__toggle' )
			.attr( 'aria-expanded', 'false' );
	}

	function initDamenaAuthBar( $scope ) {
		$scope.find( '.damena-auth-bar__toggle' ).each( function () {
			var $toggle = $( this );
			var $bar = $toggle.closest( '.damena-auth-bar' );

			// Runs on both document ready and Elementor's element_ready
			// hook: rebind instead of stacking a second handler, which
			// would toggle the menu open and closed on the same click.
			$toggle.off( 'click.damenaAuthBar' ).on( 'click.damenaAuthBar', function ( e ) {
				e.stopPropagation();

				var $others = $( '.damena-auth-bar.is-open' ).not( $bar );
				$others
					.removeClass( 'is-open' )
					.find( '.damena-auth-bar__toggle' )
					.attr( 'aria-expanded', 'false' );

				var willOpen = ! $bar.hasClass( 'is-open' );
				$bar.toggleClass( 'is-open', willOpen );
				$toggle.attr( 'aria-expanded', String( willOpen ) );
			} );
		} );

		$( document )
			.off( 'click.damenaAuthBar keyup.damenaAuthBar' )
			.on( 'click.damenaAuthBar', function ( e ) {
				if ( ! $( e.target ).closest( '.damena-auth-bar' ).length ) {
					closeAllBars();
				}
			} )
			.on( 'keyup.damenaAuthBar', function ( e ) {
				if ( 'Escape' === e.key || 27 === e.keyCode ) {
					var $open = $( '.damena-auth-bar.is-open' );
					if ( $open.length ) {
						closeAllBars();
						$open.first().find( '.damena-auth-bar__toggle' ).trigger( 'focus' );
					}
				}
			} );
	}

	$( function () {
		initDamenaAuthBar( $( document ) );
	} );

	$( window ).on( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction(
				'frontend/element_ready/damena-auth-bar.default',
				function ( $scope ) {
					initDamenaAuthBar( $scope );
				}
			);
		}
	} );
} )( jQuery );
