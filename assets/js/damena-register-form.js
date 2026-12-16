/**
 * Damena Register Form Controller
 *
 * Handles password visibility toggle, deferred blur/submit validation with
 * ARIA live-region announcements, and AJAX registration submission with
 * progressive POST fallback.
 */
( function ( $ ) {
	'use strict';

	var config = window.damenaRegisterFormConfig || {};
	var liveAnnouncer = null;
	var announceTimer = null;

	function getAnnouncer() {
		if ( liveAnnouncer && document.body.contains( liveAnnouncer ) ) {
			return liveAnnouncer;
		}
		liveAnnouncer = document.createElement( 'div' );
		liveAnnouncer.setAttribute( 'aria-live', 'polite' );
		liveAnnouncer.setAttribute( 'aria-atomic', 'true' );
		liveAnnouncer.className = 'damena-register-sr-only';
		liveAnnouncer.style.cssText = 'position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%);margin:-1px;padding:0;border:0;white-space:nowrap;';
		document.body.appendChild( liveAnnouncer );
		return liveAnnouncer;
	}

	function announcePolite( text ) {
		var announcer = getAnnouncer();
		clearTimeout( announceTimer );
		announcer.textContent = '';
		if ( ! text ) {
			return;
		}
		announceTimer = setTimeout( function () {
			announcer.textContent = text;
		}, 120 );
	}

	function parseMessages( form ) {
		var defaults = config.messages || {};
		var raw = form.getAttribute( 'data-messages' );
		if ( ! raw ) {
			return defaults;
		}
		try {
			return Object.assign( {}, defaults, JSON.parse( raw ) );
		} catch ( e ) {
			return defaults;
		}
	}

	function linkDescribedBy( input, errorId, shown ) {
		if ( ! errorId ) {
			return;
		}
		var current = ( input.getAttribute( 'aria-describedby' ) || '' )
			.split( /\s+/ )
			.filter( function ( id ) {
				return id && id !== errorId;
			} );
		if ( shown ) {
			current.push( errorId );
		}
		if ( current.length ) {
			input.setAttribute( 'aria-describedby', current.join( ' ' ) );
		} else {
			input.removeAttribute( 'aria-describedby' );
		}
	}

	function setFieldError( input, message, shouldAnnounce ) {
		var errorId = input.getAttribute( 'data-error' );
		var errorEl = errorId ? document.getElementById( errorId ) : null;

		if ( message ) {
			input.classList.add( 'damena-is-invalid' );
			input.setAttribute( 'aria-invalid', 'true' );
			linkDescribedBy( input, errorId, true );
			if ( errorEl ) {
				var textNode = errorEl.querySelector( '.damena-register-field-error-text' );
				if ( textNode ) {
					textNode.textContent = message;
				}
				errorEl.hidden = false;
				errorEl.classList.add( 'is-visible' );
			}
			if ( shouldAnnounce ) {
				var labelText = '';
				var labelledBy = input.getAttribute( 'aria-labelledby' );
				if ( labelledBy ) {
					var labelNode = document.getElementById( labelledBy.split( /\s+/ )[0] );
					if ( labelNode ) {
						labelText = labelNode.textContent.replace( /\s+/g, ' ' ).trim() + ': ';
					}
				} else if ( input.labels && input.labels[0] ) {
					labelText = input.labels[0].textContent.trim() + ': ';
				}
				announcePolite( labelText + message );
			}
		} else {
			input.classList.remove( 'damena-is-invalid' );
			input.setAttribute( 'aria-invalid', 'false' );
			linkDescribedBy( input, errorId, false );
			if ( errorEl ) {
				var clearNode = errorEl.querySelector( '.damena-register-field-error-text' );
				if ( clearNode ) {
					clearNode.textContent = '';
				}
				errorEl.hidden = true;
				errorEl.classList.remove( 'is-visible' );
			}
		}
	}

	function setBanner( form, type, message ) {
		var slot = form.querySelector( '.damena-register-form__banner-slot' );
		if ( ! slot ) {
			return;
		}
		slot.innerHTML = '';
		if ( ! message ) {
			return;
		}
		var banner = document.createElement( 'p' );
		banner.className = 'damena-register-form__banner damena-register-form__banner--' + type;
		banner.setAttribute( 'role', 'error' === type ? 'alert' : 'status' );
		banner.textContent = message;
		slot.appendChild( banner );
	}

	function isValidEmail( value ) {
		var trimmed = ( value || '' ).trim();
		if ( ! trimmed ) {
			return false;
		}
		return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test( trimmed );
	}

	function validateField( form, input, messages, shouldAnnounce ) {
		var name = input.getAttribute( 'name' );
		var minLen = parseInt( form.getAttribute( 'data-min-length' ) || '8', 10 );
		if ( isNaN( minLen ) || minLen < 8 ) {
			minLen = 8;
		}

		if ( 'reg_email' === name ) {
			if ( ! isValidEmail( input.value ) ) {
				var emailMsg = messages.invalid_email || 'Please enter a valid email address.';
				setFieldError( input, emailMsg, shouldAnnounce );
				return false;
			}
			setFieldError( input, '', false );
			return true;
		}

		if ( 'reg_password' === name ) {
			if ( ( input.value || '' ).length < minLen ) {
				var pwMsg = messages.short_password || ( 'The password must be at least ' + minLen + ' characters.' );
				setFieldError( input, pwMsg, shouldAnnounce );
				return false;
			}
			setFieldError( input, '', false );
			return true;
		}

		if ( 'reg_accept_terms' === name ) {
			if ( ! input.checked ) {
				var termsMsg = messages.terms_required || 'Please accept the Terms and Conditions and Privacy Policy to create an account.';
				setFieldError( input, termsMsg, shouldAnnounce );
				return false;
			}
			setFieldError( input, '', false );
			return true;
		}

		return true;
	}

	function hideLoginAction( form ) {
		var loginBtn = form.querySelector( '[data-damena-reg-login-btn="1"]' );
		if ( loginBtn ) {
			loginBtn.hidden = true;
		}
		var linksNote = form.querySelector( '.damena-register-form__links' );
		if ( linksNote ) {
			linksNote.hidden = true;
		}
		var altActions = form.querySelector( '.damena-register-form__alt-actions' );
		if ( altActions ) {
			var visibleChild = altActions.querySelector( '.damena-register-form__alt-btn:not([hidden])' );
			if ( ! visibleChild ) {
				altActions.hidden = true;
			}
		}
	}

	function bindForm( form ) {
		if ( ! form || form.dataset.damenaRegBound === '1' ) {
			return;
		}
		form.dataset.damenaRegBound = '1';

		var isEditor = form.getAttribute( 'data-editor-mode' ) === '1';
		var isEditorActive = isEditor || ( document.body && document.body.classList.contains( 'elementor-editor-active' ) );
		var messages = parseMessages( form );
		var emailInput = form.querySelector( 'input[name="reg_email"]' );
		var passInput = form.querySelector( 'input[name="reg_password"]' );
		var termsInput = form.querySelector( 'input[name="reg_accept_terms"]' );
		var submitBtn = form.querySelector( 'button[type="submit"]' );
		var pwToggle = form.querySelector( '.damena-register-pw-toggle' );
		var touched = new WeakSet();
		var submitting = false;

		if ( ! isEditor ) {
			form.setAttribute( 'novalidate', 'novalidate' );
		}

		if ( ! isEditorActive && document.body && document.body.classList.contains( 'logged-in' ) ) {
			hideLoginAction( form );
		}

		if ( pwToggle && passInput ) {
			pwToggle.addEventListener( 'click', function () {
				var isHidden = passInput.getAttribute( 'type' ) === 'password';
				passInput.setAttribute( 'type', isHidden ? 'text' : 'password' );
				pwToggle.setAttribute( 'aria-pressed', isHidden ? 'true' : 'false' );
				var nextLabel = isHidden
					? ( pwToggle.getAttribute( 'data-hide-label' ) || 'Hide password' )
					: ( pwToggle.getAttribute( 'data-show-label' ) || 'Show password' );
				pwToggle.setAttribute( 'aria-label', nextLabel );
			} );
		}

		[ emailInput, passInput ].forEach( function ( input ) {
			if ( ! input ) {
				return;
			}
			input.addEventListener( 'input', function () {
				if ( touched.has( input ) || input.classList.contains( 'damena-is-invalid' ) ) {
					validateField( form, input, messages, false );
				}
			} );
			input.addEventListener( 'blur', function () {
				if ( ( input.value || '' ).length > 0 ) {
					touched.add( input );
					validateField( form, input, messages, true );
				}
			} );
		} );

		if ( termsInput ) {
			termsInput.addEventListener( 'change', function () {
				touched.add( termsInput );
				if ( termsInput.checked || termsInput.classList.contains( 'damena-is-invalid' ) ) {
					validateField( form, termsInput, messages, ! termsInput.checked );
				}
			} );
		}

		form.addEventListener( 'submit', function ( e ) {
			if ( isEditor || document.body.classList.contains( 'elementor-editor-active' ) ) {
				e.preventDefault();
				return;
			}

			if ( submitting ) {
				e.preventDefault();
				return;
			}

			setBanner( form, '', '' );

			var validEmail = emailInput ? validateField( form, emailInput, messages, false ) : true;
			var validPass = passInput ? validateField( form, passInput, messages, false ) : true;
			var validTerms = termsInput ? validateField( form, termsInput, messages, false ) : true;

			if ( emailInput ) {
				touched.add( emailInput );
			}
			if ( passInput ) {
				touched.add( passInput );
			}
			if ( termsInput ) {
				touched.add( termsInput );
			}

			if ( ! validEmail || ! validPass || ! validTerms ) {
				e.preventDefault();
				var firstInvalid = ! validEmail ? emailInput : ( ! validPass ? passInput : termsInput );
				if ( firstInvalid ) {
					firstInvalid.focus();
				}
				return;
			}

			if ( ! config.ajaxUrl || ! window.fetch || ! window.FormData ) {
				return; // Progressive non-JS POST fallback
			}

			e.preventDefault();
			submitting = true;

			var textSpan = submitBtn ? submitBtn.querySelector( '.elementor-button-text' ) : null;
			var originalBtnText = textSpan ? textSpan.textContent : '';
			if ( submitBtn ) {
				submitBtn.disabled = true;
				submitBtn.classList.add( 'is-submitting' );
				submitBtn.setAttribute( 'aria-busy', 'true' );
				if ( textSpan && config.submittingLabel ) {
					textSpan.textContent = config.submittingLabel;
				}
			}

			var formData = new FormData( form );
			formData.set( 'action', config.ajaxAction || 'damena_register_submit' );

			fetch( config.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: formData,
			} )
				.then( function ( response ) {
					return response.json().catch( function () {
						return { success: false, data: { message: messages.failed || 'We could not create the account. Please try again.' } };
					} );
				} )
				.then( function ( payload ) {
					var data = ( payload && payload.data ) ? payload.data : {};

					if ( payload && payload.success ) {
						if ( data.redirect_url ) {
							window.location.assign( data.redirect_url );
							return;
						}
						setBanner( form, 'success', data.message || '' );
						if ( data.logged_in ) {
							hideLoginAction( form );
						}
						if ( emailInput ) {
							setFieldError( emailInput, '', false );
						}
						if ( passInput ) {
							setFieldError( passInput, '', false );
						}
						if ( termsInput ) {
							setFieldError( termsInput, '', false );
						}
						form.reset();
						return;
					}

					if ( data.code === 'already_logged_in' ) {
						if ( data.redirect_url ) {
							window.location.assign( data.redirect_url );
							return;
						}
						hideLoginAction( form );
					}

					var fieldErrors = data.field_errors || {};
					if ( emailInput && fieldErrors.reg_email ) {
						setFieldError( emailInput, fieldErrors.reg_email, false );
						emailInput.focus();
					} else if ( passInput && fieldErrors.reg_password ) {
						setFieldError( passInput, fieldErrors.reg_password, false );
						passInput.focus();
					} else if ( termsInput && fieldErrors.reg_accept_terms ) {
						setFieldError( termsInput, fieldErrors.reg_accept_terms, false );
						termsInput.focus();
					}

					if ( data.message ) {
						setBanner( form, 'error', data.message );
					}
				} )
				.catch( function () {
					setBanner( form, 'error', messages.failed || 'We could not create the account. Please try again.' );
				} )
				.finally( function () {
					submitting = false;
					if ( submitBtn ) {
						submitBtn.disabled = false;
						submitBtn.classList.remove( 'is-submitting' );
						submitBtn.removeAttribute( 'aria-busy' );
						var textSpan = submitBtn.querySelector( '.elementor-button-text' );
						if ( textSpan && originalBtnText ) {
							textSpan.textContent = originalBtnText;
						}
					}
				} );
		} );
	}

	function getSafeQueryRedirect() {
		try {
			var params = new URLSearchParams( window.location.search || '' );
			var raw = ( params.get( 'redirect_to' ) || '' ).trim();
			if ( ! raw ) {
				return '';
			}
			var parsed = new URL( raw, window.location.origin );
			if ( parsed.origin !== window.location.origin ) {
				return '';
			}
			var slug = parsed.pathname.replace( /^\/+|\/+$/g, '' ).toLowerCase();
			if (
				slug === 'login' ||
				slug === 'register' ||
				slug === 'reset-password' ||
				slug === 'wp-admin' ||
				slug.indexOf( 'wp-admin/' ) === 0 ||
				slug.indexOf( 'wp-login.php' ) !== -1
			) {
				return '';
			}
			return parsed.href;
		} catch ( e ) {
			return '';
		}
	}

	function propagateRedirectContext( root ) {
		var safeRedirect = getSafeQueryRedirect();
		if ( ! safeRedirect ) {
			return;
		}

		var forms = root.querySelectorAll( 'form.damena-register-form' );
		for ( var i = 0; i < forms.length; i++ ) {
			var existing = forms[ i ].querySelector( 'input[name="redirect_to"]' );
			if ( ! existing ) {
				existing = document.createElement( 'input' );
				existing.type = 'hidden';
				existing.name = 'redirect_to';
				forms[ i ].appendChild( existing );
			}
			if ( ! existing.value ) {
				existing.value = safeRedirect;
			}
		}

		var loginLinks = document.querySelectorAll( 'a[href*="/login"]' );
		for ( var j = 0; j < loginLinks.length; j++ ) {
			try {
				var href = loginLinks[ j ].getAttribute( 'href' );
				if ( ! href ) {
					continue;
				}
				var parsed = new URL( href, window.location.origin );
				if ( parsed.origin === window.location.origin && ! parsed.searchParams.has( 'redirect_to' ) ) {
					parsed.searchParams.set( 'redirect_to', safeRedirect );
					loginLinks[ j ].setAttribute( 'href', parsed.toString() );
				}
			} catch ( e ) {
				// Ignore malformed links.
			}
		}
	}

	function initAll( $scope ) {
		var root = ( $scope && $scope[0] ) ? $scope[0] : document;
		var forms = root.querySelectorAll( 'form.damena-register-form' );
		for ( var i = 0; i < forms.length; i++ ) {
			bindForm( forms[ i ] );
		}
		propagateRedirectContext( root );
	}

	$( function () {
		initAll( $( document ) );
	} );

	$( window ).on( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction(
				'frontend/element_ready/damena-register-form.default',
				function ( $scope ) {
					initAll( $scope );
				}
			);
		}
	} );
} )( jQuery );
