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

		if ( 'reg_first_name' === name || 'reg_last_name' === name ) {
			if ( ! ( input.value || '' ).trim() ) {
				var nameMsg = 'reg_first_name' === name
					? ( messages.invalid_first_name || 'Please enter your first name.' )
					: ( messages.invalid_last_name || 'Please enter your last name.' );
				setFieldError( input, nameMsg, shouldAnnounce );
				return false;
			}
			setFieldError( input, '', false );
			return true;
		}

		if ( 'reg_phone' === name ) {
			var rawPhone = input.value || '';
			var digits = rawPhone.replace( /\D/g, '' );
			var phoneCharsOk = /^[+\d\s\-().]+$/.test( rawPhone );
			if ( ! phoneCharsOk || digits.length < 7 ) {
				setFieldError( input, messages.invalid_phone || 'Please enter a valid phone number.', shouldAnnounce );
				return false;
			}
			setFieldError( input, '', false );
			return true;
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

	function showSentState( form ) {
		var wrap = form.closest( '.damena-register-form-wrap' );
		var tpl = wrap ? wrap.querySelector( '.damena-register-sent-template' ) : null;
		if ( ! tpl || ! tpl.content ) {
			return false;
		}
		var email = form.querySelector( 'input[name="reg_email"]' );
		var node = tpl.content.cloneNode( true );
		var resend = node.querySelector ? node.querySelector( 'input[name="resend_email"]' ) : null;
		if ( resend && ! resend.value && email && email.value ) {
			resend.value = email.value;
		}
		form.replaceWith( node );
		return true;
	}

	/**
	 * Turn the register submit into a resend button once the email is known
	 * to belong to a pending (password-less) account.
	 */
	function enableResendMode( form ) {
		if ( ! form || form.dataset.damenaMode === 'resend' ) {
			return;
		}
		form.dataset.damenaMode = 'resend';

		var emailInput = form.querySelector( 'input[name="reg_email"]' );
		var submitBtn = form.querySelector( 'button[type="submit"]' );
		if ( submitBtn ) {
			var textSpan = submitBtn.querySelector( '.elementor-button-text' );
			if ( textSpan ) {
				textSpan.textContent = config.resendLabel || 'Resend login link';
			}
			submitBtn.classList.add( 'damena-resend-mode' );
			submitBtn.disabled = false;
		}

		// Elementor's form handler owns submit/click on .elementor-form, so a
		// capture-phase document listener runs first and posts the form directly.
		// Scope it to the form (not the button): the submit button area can be
		// covered by its wrapping field group.
		if ( ! window.__damenaResendCaptureBound ) {
			window.__damenaResendCaptureBound = true;
			document.addEventListener(
				'click',
				function ( e ) {
					var form = e.target && e.target.closest ? e.target.closest( 'form.damena-register-form[data-damena-mode="resend"]' ) : null;
					if ( ! form ) {
						return;
					}
					e.preventDefault();
					e.stopPropagation();
					HTMLFormElement.prototype.submit.call( form );
				},
				true
			);
		}

		var marker = document.createElement( 'input' );
		marker.type = 'hidden';
		marker.name = 'damena_resend_email';
		marker.value = '1';
		form.appendChild( marker );

		var resendEmail = document.createElement( 'input' );
		resendEmail.type = 'hidden';
		resendEmail.name = 'resend_email';
		resendEmail.value = emailInput ? emailInput.value : '';
		form.appendChild( resendEmail );

		if ( emailInput ) {
			emailInput.addEventListener( 'input', function () {
				resendEmail.value = emailInput.value;
			} );
		}
	}

	/**
	 * Collapse the dial-code select to "ID +62" and expand full country
	 * names while the dropdown is open (same behavior as the quote form).
	 */
	function setupPhoneCodeLabels( selectInput ) {
		if ( ! selectInput || selectInput.dataset.damenaLabelBound === '1' ) {
			return;
		}
		selectInput.dataset.damenaLabelBound = '1';

		function collapse() {
			var opts = selectInput.options;
			for ( var i = 0; i < opts.length; i++ ) {
				var opt = opts[ i ];
				if ( opt.selected && opt.dataset.shortLabel ) {
					opt.textContent = opt.dataset.shortLabel;
				} else if ( opt.dataset.fullLabel ) {
					opt.textContent = opt.dataset.fullLabel;
				}
			}
		}

		function expand() {
			var opts = selectInput.options;
			for ( var i = 0; i < opts.length; i++ ) {
				if ( opts[ i ].dataset.fullLabel ) {
					opts[ i ].textContent = opts[ i ].dataset.fullLabel;
				}
			}
		}

		selectInput._damenaCollapseLabel = collapse;
		collapse();

		selectInput.addEventListener( 'pointerdown', expand );
		selectInput.addEventListener( 'mousedown', expand );
		selectInput.addEventListener( 'focus', expand );
		selectInput.addEventListener( 'keydown', function ( e ) {
			if ( e.key === ' ' || e.key === 'Enter' || e.key === 'ArrowDown' || e.key === 'ArrowUp' ) {
				expand();
			}
		} );
		selectInput.addEventListener( 'blur', collapse );
		selectInput.addEventListener( 'change', collapse );
	}

	function initPhoneCodeSelects( root ) {
		var selects = root.querySelectorAll( 'form.damena-register-form select.damena-phone-code' );
		for ( var i = 0; i < selects.length; i++ ) {
			setupPhoneCodeLabels( selects[ i ] );
		}
	}

	function bindPasswordForm( form ) {
		if ( ! form || form.dataset.damenaPwBound === '1' ) {
			return;
		}
		form.dataset.damenaPwBound = '1';

		var isEditor = form.getAttribute( 'data-editor-mode' ) === '1';
		var minLen = parseInt( form.getAttribute( 'data-min-length' ) || '8', 10 );
		if ( isNaN( minLen ) || minLen < 8 ) {
			minLen = 8;
		}
		var messages = ( window.damenaRegisterFormConfig && window.damenaRegisterFormConfig.messages ) || {};
		var pass = form.querySelector( 'input[name="new_password"]' );
		var confirm = form.querySelector( 'input[name="confirm_password"]' );

		form.querySelectorAll( '.damena-register-pw-toggle' ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				var wrap = btn.closest( '.damena-register-input-wrap' );
				var input = wrap ? wrap.querySelector( 'input' ) : null;
				if ( ! input ) {
					return;
				}
				var hidden = input.getAttribute( 'type' ) === 'password';
				input.setAttribute( 'type', hidden ? 'text' : 'password' );
				btn.setAttribute( 'aria-pressed', hidden ? 'true' : 'false' );
				btn.setAttribute(
					'aria-label',
					hidden
						? ( btn.getAttribute( 'data-hide-label' ) || 'Hide password' )
						: ( btn.getAttribute( 'data-show-label' ) || 'Show password' )
				);
			} );
		} );

		if ( isEditor ) {
			form.addEventListener( 'submit', function ( e ) {
				e.preventDefault();
			} );
			return;
		}

		if ( form.getAttribute( 'novalidate' ) !== 'novalidate' ) {
			form.setAttribute( 'novalidate', 'novalidate' );
		}

		var wrap = form.closest( '.damena-register-form-wrap' );
		var leaveDialog = wrap ? wrap.querySelector( 'dialog.damena-leave-guard-dialog' ) : null;
		var allowExit = false;
		var pendingHref = '';

		function logoutAndNavigate( dest ) {
			allowExit = true;
			window.removeEventListener( 'beforeunload', onBeforeUnload );

			var logoutUrl = leaveDialog ? leaveDialog.getAttribute( 'data-logout-url' ) : '';
			var logoutNonce = leaveDialog ? leaveDialog.getAttribute( 'data-logout-nonce' ) : '';
			var logoutField = ( leaveDialog && leaveDialog.getAttribute( 'data-logout-field' ) ) || 'damena_pending_logout';

			if ( logoutUrl && logoutNonce && window.fetch && window.FormData ) {
				var fd = new FormData();
				fd.append( logoutField, '1' );
				fd.append( '_damena_leave_nonce', logoutNonce );

				fetch( logoutUrl, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'X-Requested-With': 'fetch' },
					body: fd,
				} )
					.catch( function () {
						// Server-side pending guard also logs out on navigation.
					} )
					.finally( function () {
						window.location.assign( dest );
					} );
				return;
			}

			window.location.assign( dest );
		}

		function onBeforeUnload( e ) {
			if ( allowExit ) {
				return;
			}
			e.preventDefault();
			e.returnValue = '';
		}

		if ( leaveDialog && ! window.__damenaLeaveGuardBound ) {
			window.__damenaLeaveGuardBound = true;
			window.addEventListener( 'beforeunload', onBeforeUnload );

			if ( typeof leaveDialog.showModal === 'function' ) {
				leaveDialog.addEventListener( 'close', function () {
					var choice = leaveDialog.returnValue;
					leaveDialog.returnValue = '';

					if ( choice === 'leave' && pendingHref ) {
						var dest = pendingHref;
						pendingHref = '';
						logoutAndNavigate( dest );
						return;
					}

					pendingHref = '';
				} );
			}

			document.addEventListener(
				'click',
				function ( e ) {
					if ( allowExit || ( leaveDialog.open ) ) {
						return;
					}
					if ( e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey ) {
						return;
					}

					var anchor = e.target && e.target.closest ? e.target.closest( 'a[href]' ) : null;
					if ( ! anchor || leaveDialog.contains( anchor ) || anchor.hasAttribute( 'download' ) ) {
						return;
					}

					var targetAttr = ( anchor.getAttribute( 'target' ) || '' ).toLowerCase();
					if ( targetAttr === '_blank' ) {
						return;
					}

					var rawHref = ( anchor.getAttribute( 'href' ) || '' ).trim();
					if ( ! rawHref || rawHref.charAt( 0 ) === '#' ) {
						return;
					}

					var parsed;
					try {
						parsed = new URL( anchor.href, window.location.href );
					} catch ( err ) {
						return;
					}

					if ( parsed.protocol !== 'http:' && parsed.protocol !== 'https:' ) {
						return;
					}
					if (
						parsed.origin === window.location.origin &&
						parsed.pathname === window.location.pathname &&
						parsed.search === window.location.search &&
						parsed.hash
					) {
						return;
					}

					e.preventDefault();
					e.stopPropagation();

					if ( typeof leaveDialog.showModal === 'function' ) {
						pendingHref = parsed.href;
						leaveDialog.showModal();
						return;
					}

					var msgEl = leaveDialog.querySelector( '.damena-leave-guard-dialog__text' );
					var fallbackMsg = msgEl ? msgEl.textContent : 'If you leave now, you will be logged out.';
					if ( window.confirm( fallbackMsg ) ) {
						logoutAndNavigate( parsed.href );
					}
				},
				true
			);
		}

		form.addEventListener( 'submit', function ( e ) {
			var ok = true;

			if ( pass ) {
				if ( ( pass.value || '' ).length < minLen ) {
					var shortMsg = ( messages.short_password || 'The password must be at least %d characters.' ).replace( '%d', minLen );
					setFieldError( pass, shortMsg, true );
					ok = false;
				} else {
					setFieldError( pass, '', false );
				}
			}

			if ( confirm ) {
				if ( pass && confirm.value !== pass.value ) {
					setFieldError( confirm, messages.password_mismatch || 'The passwords do not match.', true );
					ok = false;
				} else {
					setFieldError( confirm, '', false );
				}
			}

			if ( ! ok ) {
				e.preventDefault();
				var invalid = form.querySelector( '.damena-is-invalid' );
				if ( invalid ) {
					invalid.focus();
				}
				return;
			}

			allowExit = true;
			window.removeEventListener( 'beforeunload', onBeforeUnload );
		} );
	}

	function initMagicAutoSubmit( root ) {
		if ( document.body && document.body.classList.contains( 'elementor-editor-active' ) ) {
			return;
		}
		var form = root.querySelector( 'form[data-damena-magic-auto-submit="1"]' );
		if ( form && form.dataset.damenaAutoSubmitted !== '1' ) {
			form.dataset.damenaAutoSubmitted = '1';
			form.submit();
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
		var firstInput = form.querySelector( 'input[name="reg_first_name"]' );
		var lastInput = form.querySelector( 'input[name="reg_last_name"]' );
		var phoneInput = form.querySelector( 'input[name="reg_phone"]' );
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

		[ firstInput, lastInput, emailInput, phoneInput, passInput ].forEach( function ( input ) {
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

			if ( form.dataset.damenaMode === 'resend' ) {
				// Bypass Elementor's AJAX handler and POST to the resend endpoint.
				e.preventDefault();
				HTMLFormElement.prototype.submit.call( form );
				return;
			}

			if ( submitting ) {
				e.preventDefault();
				return;
			}

			setBanner( form, '', '' );

			var validFirst = firstInput ? validateField( form, firstInput, messages, false ) : true;
			var validLast = lastInput ? validateField( form, lastInput, messages, false ) : true;
			var validEmail = emailInput ? validateField( form, emailInput, messages, false ) : true;
			var validPhone = phoneInput ? validateField( form, phoneInput, messages, false ) : true;
			var validPass = passInput ? validateField( form, passInput, messages, false ) : true;
			var validTerms = termsInput ? validateField( form, termsInput, messages, false ) : true;

			[ firstInput, lastInput, emailInput, phoneInput, passInput, termsInput ].forEach( function ( input ) {
				if ( input ) {
					touched.add( input );
				}
			} );

			if ( ! validFirst || ! validLast || ! validEmail || ! validPhone || ! validPass || ! validTerms ) {
				e.preventDefault();
				var firstInvalid = ! validFirst ? firstInput
					: ( ! validLast ? lastInput
					: ( ! validEmail ? emailInput
					: ( ! validPhone ? phoneInput
					: ( ! validPass ? passInput : termsInput ) ) ) );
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
						if ( ( data.code === 'check_email' || data.code === 'email_failed' ) && showSentState( form ) ) {
							return;
						}
						setBanner( form, 'success', data.message || '' );
						if ( data.logged_in ) {
							hideLoginAction( form );
						}
						if ( firstInput ) {
							setFieldError( firstInput, '', false );
						}
						if ( lastInput ) {
							setFieldError( lastInput, '', false );
						}
						if ( emailInput ) {
							setFieldError( emailInput, '', false );
						}
						if ( phoneInput ) {
							setFieldError( phoneInput, '', false );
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
					if ( firstInput && fieldErrors.reg_first_name ) {
						setFieldError( firstInput, fieldErrors.reg_first_name, false );
						firstInput.focus();
					} else if ( lastInput && fieldErrors.reg_last_name ) {
						setFieldError( lastInput, fieldErrors.reg_last_name, false );
						lastInput.focus();
					} else if ( emailInput && fieldErrors.reg_email ) {
						setFieldError( emailInput, fieldErrors.reg_email, false );
						emailInput.focus();
					} else if ( phoneInput && fieldErrors.reg_phone ) {
						setFieldError( phoneInput, fieldErrors.reg_phone, false );
						phoneInput.focus();
					} else if ( passInput && fieldErrors.reg_password ) {
						setFieldError( passInput, fieldErrors.reg_password, false );
						passInput.focus();
					} else if ( termsInput && fieldErrors.reg_accept_terms ) {
						setFieldError( termsInput, fieldErrors.reg_accept_terms, false );
						termsInput.focus();
					}

					if ( data.code === 'pending_exists' ) {
						enableResendMode( form );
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
						if ( textSpan && originalBtnText && form.dataset.damenaMode !== 'resend' ) {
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
		var pwForms = root.querySelectorAll( 'form.damena-register-password-form' );
		for ( var j = 0; j < pwForms.length; j++ ) {
			bindPasswordForm( pwForms[ j ] );
		}
		initPhoneCodeSelects( root );
		initMagicAutoSubmit( root );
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
