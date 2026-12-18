/**
 * Damena Contact & Quote Form Controller
 *
 * Hijacks Elementor Pro forms #request_a_quote and #contact_us:
 * - Paired Country Dial-Code selector + national phone input synced to E.164.
 * - Mandatory/optional enforcement + client validation matching server rules
 *   for emails, websites, social media links, phones, selects, and text fields.
 * - Modern accessibility: deferred blur/submit validation, immediate input
 *   error recovery, aria-invalid/aria-describedby sync, and one polite live region.
 */
( function ( $ ) {
	'use strict';

	var config = window.damenaContactFormsConfig || {};
	var targetForms = Array.isArray( config.targetForms ) ? config.targetForms : [ 'request_a_quote', 'contact_us' ];
	var dialCodes = config.dialCodes || {};
	var messages = config.messages || {};

	var sortedDialPrefixes = Object.keys( dialCodes ).sort( function ( a, b ) {
		return b.length - a.length || a.localeCompare( b );
	} );

	var interactionState = new WeakMap();
	var flaggedFields = new WeakSet();
	var announcedFields = new WeakSet();

	var liveAnnouncer = null;
	var announceTimer = null;
	var announcedEl = null;

	function msg( key, fallback ) {
		return messages[ key ] || fallback;
	}

	function ensureAnnouncer() {
		if ( liveAnnouncer && document.body.contains( liveAnnouncer ) ) {
			return liveAnnouncer;
		}
		liveAnnouncer = document.createElement( 'div' );
		liveAnnouncer.setAttribute( 'aria-live', 'polite' );
		liveAnnouncer.setAttribute( 'aria-atomic', 'true' );
		liveAnnouncer.className = 'damena-sr-only';
		liveAnnouncer.style.cssText = 'position:absolute;clip-path:inset(50%);overflow:hidden;width:1px;height:1px;margin:-1px;padding:0;border:0;white-space:nowrap;';
		document.body.appendChild( liveAnnouncer );
		return liveAnnouncer;
	}

	function getFieldState( el ) {
		var state = interactionState.get( el );
		if ( ! state ) {
			state = { interacted: false, blurred: false };
			interactionState.set( el, state );
		}
		return state;
	}

	function getFieldLabelText( form, el ) {
		var group = el.closest( '.elementor-field-group' );
		if ( ! group ) {
			return '';
		}
		var label = group.querySelector( 'label.elementor-field-label' );
		if ( ! label ) {
			return '';
		}
		var clone = label.cloneNode( true );
		var badges = clone.querySelectorAll( '.damena-optional-badge, [aria-hidden="true"]' );
		badges.forEach( function ( node ) {
			node.remove();
		} );
		return clone.textContent.replace( /\s+/g, ' ' ).trim();
	}

	function linkDescribedBy( el, id, attach ) {
		if ( ! id ) {
			return;
		}
		var current = ( el.getAttribute( 'aria-describedby' ) || '' )
			.split( /\s+/ )
			.filter( function ( token ) {
				return token && token !== id;
			} );
		if ( attach ) {
			current.push( id );
		}
		if ( current.length ) {
			el.setAttribute( 'aria-describedby', current.join( ' ' ) );
		} else {
			el.removeAttribute( 'aria-describedby' );
		}
	}

	function announceFieldError( form, el, text ) {
		if ( ! text ) {
			return;
		}
		var announcer = ensureAnnouncer();
		var labelText = getFieldLabelText( form, el );
		var fullText = ( labelText ? labelText + ': ' : '' ) + text;

		window.clearTimeout( announceTimer );
		announcer.textContent = '';
		announcedEl = el;
		announceTimer = window.setTimeout( function () {
			announcer.textContent = fullText;
		}, 500 );
	}

	function isValidEmail( value ) {
		var trimmed = value.trim();
		if ( ! trimmed || trimmed.length > 254 ) {
			return false;
		}
		var atParts = trimmed.split( '@' );
		if ( atParts.length !== 2 ) {
			return false;
		}
		var local = atParts[ 0 ];
		var domain = atParts[ 1 ];
		if ( ! local || ! domain || local.indexOf( '..' ) !== -1 || domain.indexOf( '..' ) !== -1 ) {
			return false;
		}
		if ( ! /^[^\s@]+$/.test( local ) ) {
			return false;
		}
		return /^(?:[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?\.)+(?:[A-Za-z]{2,24}|xn--[A-Za-z0-9-]{2,59})$/.test( domain );
	}

	var SOCIAL_DOMAINS = [
		'instagram.com',
		'instagr.am',
		'facebook.com',
		'fb.com',
		'fb.me',
		'tiktok.com',
		'x.com',
		'twitter.com',
		'linkedin.com',
		'lnkd.in',
		'youtube.com',
		'youtu.be',
		'threads.net',
		'threads.com',
		't.me',
		'telegram.me',
		'wa.me',
		'pinterest.com',
		'pin.it',
		'snapchat.com',
		'line.me',
		'bsky.app',
		'vk.com'
	];

	function parseValidWebsiteUrl( value ) {
		var trimmed = value.trim();
		if ( ! trimmed || /\s/.test( trimmed ) || trimmed.charAt( 0 ) === '@' ) {
			return null;
		}

		var schemeMatch = /^([A-Za-z][A-Za-z0-9+.-]*):/.exec( trimmed );
		var candidate = trimmed;
		if ( schemeMatch ) {
			var scheme = schemeMatch[ 1 ].toLowerCase();
			if ( scheme !== 'http' && scheme !== 'https' ) {
				return null;
			}
		} else {
			candidate = 'https://' + trimmed.replace( /^\/+/, '' );
		}

		if ( /^https?:\/\/[^/?#]*@/i.test( candidate ) ) {
			return null;
		}

		var parsed;
		try {
			parsed = new URL( candidate );
		} catch ( err ) {
			return null;
		}

		if ( parsed.protocol !== 'http:' && parsed.protocol !== 'https:' ) {
			return null;
		}

		var host = ( parsed.hostname || '' ).toLowerCase();
		if ( ! host || host === 'localhost' || host.indexOf( '.' ) === -1 ) {
			return null;
		}

		if ( ! /^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+(?:[a-z]{2,24}|xn--[a-z0-9-]{2,59})$/.test( host ) ) {
			return null;
		}

		return parsed;
	}

	function hasCompleteSocialProfilePath( host, path, search ) {
		var normalizedHost = ( host || '' ).toLowerCase();
		var matchedDomain = '';
		for ( var i = 0; i < SOCIAL_DOMAINS.length; i++ ) {
			var domain = SOCIAL_DOMAINS[ i ];
			if ( normalizedHost === domain || normalizedHost.slice( -( domain.length + 1 ) ) === '.' + domain ) {
				matchedDomain = domain;
				break;
			}
		}

		if ( ! matchedDomain ) {
			return true;
		}

		var segments = ( path || '' ).replace( /^\/+|\/+$/g, '' ).split( '/' ).filter( Boolean );
		if ( ! segments.length ) {
			return false;
		}

		var first = segments[ 0 ];
		var lower = first.toLowerCase();

		if ( first.charAt( 0 ) === '@' && first.length < 2 ) {
			return false;
		}

		if ( matchedDomain === 'facebook.com' || matchedDomain === 'fb.com' ) {
			if ( lower === 'profile.php' ) {
				return /(?:^|\?|&)id=[^&]+/.test( search || '' );
			}
			if ( lower === 'people' ) {
				return segments.length >= 2;
			}
		}

		if ( matchedDomain === 'linkedin.com' && ( lower === 'in' || lower === 'company' || lower === 'showcase' || lower === 'school' || lower === 'pub' || lower === 'groups' ) ) {
			return segments.length >= 2;
		}

		if ( matchedDomain === 'youtube.com' && ( lower === 'channel' || lower === 'c' || lower === 'user' || lower === 'handle' ) ) {
			return segments.length >= 2;
		}

		if ( matchedDomain === 'snapchat.com' && lower === 'add' ) {
			return segments.length >= 2;
		}

		if ( matchedDomain === 'bsky.app' && lower === 'profile' ) {
			return segments.length >= 2;
		}

		if ( matchedDomain === 'line.me' && lower === 'ti' ) {
			return segments.length >= 3;
		}

		return true;
	}

	function isValidWebsiteOrSocial( value ) {
		var parsed = parseValidWebsiteUrl( value );
		if ( ! parsed ) {
			return false;
		}
		return hasCompleteSocialProfilePath( parsed.hostname, parsed.pathname, parsed.search );
	}

	function stripRepeatedDialPrefix( nationalDigits, codeDigits, meta, hadTrunkZero ) {
		if ( hadTrunkZero || ! codeDigits || nationalDigits.indexOf( codeDigits ) !== 0 ) {
			return nationalDigits;
		}
		var afterDial = nationalDigits.slice( codeDigits.length );
		var hasTrunkAfterDial = Boolean( meta && meta.trunkZero && afterDial.charAt( 0 ) === '0' );
		if ( hasTrunkAfterDial ) {
			afterDial = afterDial.replace( /^0+/, '' );
		}
		var minNat = ( meta && meta.min ) ? meta.min : 6;
		var maxNat = ( meta && meta.max ) ? meta.max : 14;
		var isIdMobileWith62 = ( codeDigits === '62' && /^620?8/.test( nationalDigits ) );

		if (
			afterDial.length >= minNat &&
			afterDial.length <= maxNat &&
			( nationalDigits.length > maxNat || hasTrunkAfterDial || isIdMobileWith62 )
		) {
			return afterDial;
		}
		return nationalDigits;
	}

	function computePhoneResult( rawInput, selectedDialCode ) {
		var trimmed = ( rawInput || '' ).trim();
		if ( ! trimmed ) {
			return { valid: false, e164: '', error: msg( 'required', 'This field is required.' ) };
		}

		if ( /[^0-9+\s\-().]/.test( trimmed ) ) {
			return {
				valid: false,
				e164: '',
				error: msg( 'phone_chars', 'Enter digits only for the phone number after the country code.' )
			};
		}

		var compact = trimmed.replace( /[\s\-().]+/g, '' );
		var dialCode = selectedDialCode && dialCodes[ selectedDialCode ] ? selectedDialCode : '+62';
		var national = compact;

		if ( compact.charAt( 0 ) === '+' ) {
			var matched = '';
			for ( var i = 0; i < sortedDialPrefixes.length; i++ ) {
				if ( compact.indexOf( sortedDialPrefixes[ i ] ) === 0 ) {
					matched = sortedDialPrefixes[ i ];
					break;
				}
			}
			if ( ! matched ) {
				return {
					valid: false,
					e164: '',
					error: msg( 'phone_invalid', 'Enter a valid phone number.' )
				};
			}
			dialCode = matched;
			national = compact.slice( matched.length );
		} else {
			national = compact.replace( /^\+/, '' );
		}

		var meta = dialCodes[ dialCode ] || { trunkZero: true, min: 6, max: 14 };
		var codeDigits = dialCode.slice( 1 );
		var hadTrunkZero = Boolean( meta.trunkZero && national.charAt( 0 ) === '0' );

		national = stripRepeatedDialPrefix( national, codeDigits, meta, hadTrunkZero );

		if ( hadTrunkZero ) {
			national = national.slice( 1 );
		}

		if ( ! /^\d+$/.test( national ) ) {
			return {
				valid: false,
				e164: '',
				error: msg( 'phone_invalid', 'Enter a valid phone number.' )
			};
		}

		var totalLen = codeDigits.length + national.length;
		if ( national.length < meta.min || national.length > meta.max || totalLen < 7 || totalLen > 15 ) {
			return {
				valid: false,
				e164: '',
				error: msg( 'phone_length', 'Enter a valid phone number for the selected country code.' )
			};
		}

		if ( /^(\d)\1+$/.test( national ) ) {
			return {
				valid: false,
				e164: '',
				error: msg( 'phone_invalid', 'Enter a valid phone number.' )
			};
		}

		return {
			valid: true,
			dialCode: dialCode,
			national: national,
			e164: dialCode + national,
			error: ''
		};
	}

	function syncPhoneControl( form, localInput, allowAutoSwitch, isFinalizing ) {
		var control = localInput.closest( '.damena-phone-control' );
		if ( ! control ) {
			return;
		}
		var selectEl = control.querySelector( 'select.damena-phone-code' );
		var hiddenEl = control.querySelector( 'input.damena-phone-e164' );
		if ( ! selectEl || ! hiddenEl ) {
			return;
		}

		var raw = localInput.value || '';
		var trimmed = raw.trim();

		// Auto-detect country prefix on paste/autofill/blur or once a full number (>= 8 chars) is entered,
		// avoiding premature prefix stripping mid-keystroke (e.g. "+1" vs "+1242").
		if ( allowAutoSwitch && trimmed.charAt( 0 ) === '+' ) {
			var compact = trimmed.replace( /[\s\-().]+/g, '' );
			if ( isFinalizing || compact.length >= 8 ) {
				for ( var i = 0; i < sortedDialPrefixes.length; i++ ) {
					var prefix = sortedDialPrefixes[ i ];
					if ( compact.indexOf( prefix ) === 0 ) {
						selectEl.value = prefix;
						if ( typeof selectEl._damenaCollapseLabel === 'function' ) {
							selectEl._damenaCollapseLabel();
						}
						var stripped = compact.slice( prefix.length );
						if ( stripped ) {
							localInput.value = stripped;
						}
						break;
					}
				}
			}
		}

		var activeRaw = ( localInput.value || '' ).trim();
		if ( ! activeRaw ) {
			hiddenEl.value = '';
			return;
		}

		var res = computePhoneResult( activeRaw, selectEl.value );
		if ( res.valid ) {
			if ( isFinalizing && activeRaw.charAt( 0 ) !== '+' ) {
				var compactNational = activeRaw.replace( /[\s\-().]+/g, '' );
				if ( compactNational !== res.national ) {
					localInput.value = res.national;
				}
			}
			hiddenEl.value = res.e164;
		} else {
			var fallbackDigits = activeRaw.replace( /[\s\-().]+/g, '' );
			hiddenEl.value = fallbackDigits.charAt( 0 ) === '+' ? fallbackDigits : selectEl.value + fallbackDigits;
		}
	}

	function validateElement( form, el ) {
		var validator = el.getAttribute( 'data-damena-validator' );
		if ( ! validator || validator === 'honeypot' ) {
			return '';
		}

		var isRequired = el.getAttribute( 'data-damena-required' ) === '1';

		if ( validator === 'upload' ) {
			var files = el.files;
			if ( ! files || files.length === 0 ) {
				return isRequired ? msg( 'required', 'This field is required.' ) : '';
			}
			var maxMb = parseFloat( el.getAttribute( 'data-damena-max-mb' ) || '5' );
			var rawTypes = el.getAttribute( 'data-damena-file-types' ) || 'pdf,xlsx,csv,jpg,jpeg';
			var allowedExts = rawTypes
				.split( ',' )
				.map( function ( ext ) {
					return ext.trim().toLowerCase();
				} )
				.filter( Boolean );
			for ( var f = 0; f < files.length; f++ ) {
				var file = files[ f ];
				var parts = ( file.name || '' ).split( '.' );
				var ext = parts.length > 1 ? parts.pop().toLowerCase() : '';
				if ( allowedExts.length && allowedExts.indexOf( ext ) === -1 ) {
					return msg( 'upload_type', 'Unsupported file format. Accepted formats: %s.' ).replace(
						'%s',
						allowedExts.join( ', ' ).toUpperCase()
					);
				}
				if ( maxMb > 0 && file.size > maxMb * 1024 * 1024 ) {
					return msg( 'upload_size', 'File exceeds the %d MB maximum size limit.' ).replace(
						'%d',
						String( maxMb )
					);
				}
			}
			return '';
		}

		if ( validator === 'acceptance' ) {
			if ( isRequired && ! el.checked ) {
				return msg( 'acceptance', 'Please accept the Terms and Conditions and Privacy Policy.' );
			}
			return '';
		}

		var value = ( el.value || '' ).trim();

		if ( ! isRequired && ! value ) {
			return '';
		}

		if ( isRequired && ! value ) {
			if ( validator === 'select' ) {
				return msg( 'required_select', 'Please select an option.' );
			}
			return msg( 'required', 'This field is required.' );
		}

		switch ( validator ) {
			case 'email':
				if ( ! isValidEmail( value ) ) {
					return msg( 'email', 'Enter a valid email address, such as name@company.com.' );
				}
				return '';

			case 'phone': {
				var control = el.closest( '.damena-phone-control' );
				var selectEl = control ? control.querySelector( 'select.damena-phone-code' ) : null;
				var dial = selectEl ? selectEl.value : '+62';
				var phoneCheck = computePhoneResult( el.value, dial );
				return phoneCheck.valid ? '' : phoneCheck.error;
			}

			case 'select':
				if ( ! value ) {
					return msg( 'required_select', 'Please select an option.' );
				}
				return '';

			case 'website_or_social':
				if ( ! isValidWebsiteOrSocial( value ) ) {
					return msg( 'website_or_social', 'Enter a valid website (such as yourcompany.com) or complete social media link (such as instagram.com/username).' );
				}
				return '';

			case 'text':
			case 'textarea': {
				var minLen = parseInt( el.getAttribute( 'data-damena-minlength' ) || '1', 10 );
				var maxLen = parseInt( el.getAttribute( 'maxlength' ) || '5000', 10 );
				if ( value.length < minLen ) {
					return msg( 'min_length', 'Please enter at least %d characters.' ).replace( '%d', String( minLen ) );
				}
				if ( value.length > maxLen ) {
					return msg( 'max_length', 'Please keep this field within %d characters.' ).replace( '%d', String( maxLen ) );
				}
				return '';
			}

			default:
				return '';
		}
	}

	function setFieldFeedback( form, el, errorText, options ) {
		var opts = options || {};
		var errorId = el.getAttribute( 'data-damena-error-id' );
		var errorNode = errorId ? form.querySelector( '#' + CSS.escape( errorId ) ) : null;

		if ( typeof el.setCustomValidity === 'function' ) {
			el.setCustomValidity( errorText || '' );
		}

		if ( errorText ) {
			el.classList.add( 'damena-is-invalid' );
			el.classList.remove( 'damena-is-valid' );
			el.setAttribute( 'aria-invalid', 'true' );
			flaggedFields.add( el );

			if ( errorNode ) {
				var textSpan = errorNode.querySelector( '.damena-error-text' );
				if ( textSpan ) {
					textSpan.textContent = errorText;
				}
				errorNode.classList.add( 'is-visible' );
				linkDescribedBy( el, errorId, true );
			}

			if ( opts.announce && ! announcedFields.has( el ) ) {
				announceFieldError( form, el, errorText );
				announcedFields.add( el );
			}
		} else {
			el.classList.remove( 'damena-is-invalid' );
			var val = ( el.value || '' ).trim();
			var state = getFieldState( el );
			if ( el.getAttribute( 'data-damena-validator' ) !== 'acceptance' && state.blurred && val ) {
				el.classList.add( 'damena-is-valid' );
			} else {
				el.classList.remove( 'damena-is-valid' );
			}

			if ( flaggedFields.has( el ) || el.getAttribute( 'aria-invalid' ) !== 'true' ) {
				el.setAttribute( 'aria-invalid', 'false' );
				flaggedFields.delete( el );
				announcedFields.delete( el );
				if ( errorNode ) {
					var clearSpan = errorNode.querySelector( '.damena-error-text' );
					if ( clearSpan ) {
						clearSpan.textContent = '';
					}
					errorNode.classList.remove( 'is-visible' );
					linkDescribedBy( el, errorId, false );
				}
				if ( announcedEl === el && liveAnnouncer ) {
					window.clearTimeout( announceTimer );
					liveAnnouncer.textContent = '';
				}
			}
		}
	}

	function getQuoteSpeciesFromUrl() {
		try {
			var params = new URLSearchParams( window.location.search || '' );
			var raw = params.get( 'species' ) || params.get( 'product' ) || '';
			return raw.replace( /[\r\n]+/g, ' ' ).trim().slice( 0, 120 );
		} catch ( e ) {
			return '';
		}
	}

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
				var opt = opts[ i ];
				if ( opt.dataset.fullLabel ) {
					opt.textContent = opt.dataset.fullLabel;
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

	function enhanceFieldMarkup( form, formId, el ) {
		var fieldId = el.getAttribute( 'data-damena-field' );
		if ( ! fieldId ) {
			return;
		}

		var group = el.closest( '.elementor-field-group' );
		if ( ! group ) {
			return;
		}

		// Defense-in-depth: scope unprefixed #form-field-* IDs if duplicates exist on the page.
		if ( el.id && el.id.indexOf( 'form-field-' ) === 0 ) {
			var sameIdCount = document.querySelectorAll( '[id="' + CSS.escape( el.id ) + '"]' ).length;
			if ( sameIdCount > 1 ) {
				var oldId = el.id;
				var scopedId = formId + '--' + oldId;
				el.id = scopedId;
				var groupLabel = group.querySelector( 'label[for="' + CSS.escape( oldId ) + '"]' );
				if ( groupLabel ) {
					groupLabel.setAttribute( 'for', scopedId );
				}
			}
		}

		if ( ( fieldId === 'message' || fieldId === 'field_992046b' ) && ! ( el.value || '' ).trim() ) {
			var species = getQuoteSpeciesFromUrl();
			if ( species ) {
				el.value = 'Enquiry regarding ' + species + ':\n';
			}
		}

		// Ensure select placeholder options with empty value stay non-reselectable after a valid pick.
		if ( el.tagName === 'SELECT' ) {
			var firstOption = el.options && el.options[ 0 ];
			if ( firstOption && firstOption.value === '' ) {
				firstOption.defaultSelected = true;
				firstOption.hidden = true;
				firstOption.disabled = true;
				if ( el.selectedIndex < 0 ) {
					el.selectedIndex = 0;
				}
			}
		}

		// Ensure persistent format hint sits before the input/wrapper inside the field group.
		var hintText = el.getAttribute( 'data-damena-hint' );
		var hintId = 'damena-hint-' + formId + '-' + fieldId;
		if ( hintText && ! form.querySelector( '#' + CSS.escape( hintId ) ) ) {
			var hintEl = document.createElement( 'span' );
			hintEl.id = hintId;
			hintEl.className = 'damena-field-hint';
			hintEl.textContent = hintText;

			var targetContainer = el.closest( '.damena-phone-control, .elementor-select-wrapper' ) || el;
			group.insertBefore( hintEl, targetContainer );
			linkDescribedBy( el, hintId, true );
		}

		// Ensure inline error element exists (never linked into aria-describedby until visible).
		var errorId = 'damena-error-' + formId + '-' + fieldId;
		el.setAttribute( 'data-damena-error-id', errorId );
		if ( ! form.querySelector( '#' + CSS.escape( errorId ) ) ) {
			var errorEl = document.createElement( 'span' );
			errorEl.id = errorId;
			errorEl.className = 'damena-field-error';

			var iconEl = document.createElement( 'span' );
			iconEl.className = 'damena-error-icon';
			iconEl.setAttribute( 'aria-hidden', 'true' );
			iconEl.textContent = '!';

			var textEl = document.createElement( 'span' );
			textEl.className = 'damena-error-text';

			errorEl.appendChild( iconEl );
			errorEl.appendChild( textEl );
			group.appendChild( errorEl );
		}

		// Activate hidden E.164 phone field and strip name from visible tel box so only 1 value submits.
		if ( el.getAttribute( 'data-damena-phone-local' ) === '1' ) {
			var phoneControl = el.closest( '.damena-phone-control' );
			var hiddenInput = phoneControl ? phoneControl.querySelector( 'input.damena-phone-e164' ) : null;
			var selectInput = phoneControl ? phoneControl.querySelector( 'select.damena-phone-code' ) : null;

			if ( hiddenInput && ! hiddenInput.getAttribute( 'name' ) ) {
				var originalName = el.getAttribute( 'name' );
				if ( originalName ) {
					hiddenInput.setAttribute( 'name', originalName );
					hiddenInput.disabled = false;
					el.removeAttribute( 'name' );
				}
			}

			if ( selectInput ) {
				setupPhoneCodeLabels( selectInput );
				if ( ! selectInput.dataset.damenaBound ) {
					selectInput.dataset.damenaBound = '1';
					selectInput.addEventListener( 'change', function () {
						syncPhoneControl( form, el, false, true );
						var st = getFieldState( el );
						if ( st.blurred || flaggedFields.has( el ) ) {
							var err = validateElement( form, el );
							setFieldFeedback( form, el, err, { announce: true } );
						}
					} );
				}
			}

			syncPhoneControl( form, el, false, false );
		}
	}

	function setupForm( form ) {
		if ( ! form || form.dataset.damenaInitialized === '1' ) {
			return;
		}
		var formId = form.getAttribute( 'id' ) || form.getAttribute( 'data-damena-form' ) || '';
		if ( targetForms.indexOf( formId ) === -1 ) {
			return;
		}

		form.dataset.damenaInitialized = '1';
		form.classList.add( 'damena-hijacked-form' );
		// Progressive enhancement: disable native browser popups in favor of accessible inline errors.
		form.noValidate = true;

		ensureAnnouncer();

		var suppressNextBlurValidation = false;
		var suppressBlurTimer = null;

		function getTrackedControls() {
			return Array.prototype.slice.call( form.querySelectorAll( '[data-damena-field]' ) );
		}

		var trackedControls = getTrackedControls();

		trackedControls.forEach( function ( el ) {
			enhanceFieldMarkup( form, formId, el );
		} );

		// Prevent blur error insertion from shifting the submit button out from under a click.
		function handleSubmitPointerDown( event ) {
			var trigger = event.target && event.target.closest
				? event.target.closest( 'button[type="submit"], input[type="submit"], .elementor-button' )
				: null;
			if ( ! trigger ) {
				return;
			}
			suppressNextBlurValidation = true;
			window.clearTimeout( suppressBlurTimer );
			suppressBlurTimer = window.setTimeout( function () {
				suppressNextBlurValidation = false;
			}, 400 );
		}

		form.addEventListener( 'pointerdown', handleSubmitPointerDown, true );
		form.addEventListener( 'mousedown', handleSubmitPointerDown, true );

		// Capture-phase blur: validate only after the user has interacted or field was previously flagged.
		form.addEventListener( 'blur', function ( event ) {
			var target = event.target;
			if ( ! target || ! target.hasAttribute || ! target.hasAttribute( 'data-damena-field' ) ) {
				return;
			}
			var state = getFieldState( target );
			state.blurred = true;
			if ( target.getAttribute( 'data-damena-phone-local' ) === '1' ) {
				syncPhoneControl( form, target, true, true );
			}
			if ( suppressNextBlurValidation ) {
				return;
			}
			if ( state.interacted || flaggedFields.has( target ) ) {
				var err = validateElement( form, target );
				setFieldFeedback( form, target, err, { announce: true } );
			}
		}, true );

		// Input: mark interacted and clear existing errors immediately as soon as fixed.
		form.addEventListener( 'input', function ( event ) {
			var target = event.target;
			if ( ! target || ! target.hasAttribute || ! target.hasAttribute( 'data-damena-field' ) ) {
				return;
			}
			var state = getFieldState( target );
			state.interacted = true;

			if ( target.getAttribute( 'data-damena-phone-local' ) === '1' ) {
				syncPhoneControl( form, target, true, false );
			}

			if ( flaggedFields.has( target ) || state.blurred ) {
				var err = validateElement( form, target );
				if ( ! err ) {
					setFieldFeedback( form, target, '', { announce: false } );
				}
			}
		} );

		// Change: selects and file inputs commit immediately on change.
		form.addEventListener( 'change', function ( event ) {
			var target = event.target;
			if ( ! target || ! target.hasAttribute || ! target.hasAttribute( 'data-damena-field' ) ) {
				return;
			}
			var state = getFieldState( target );
			state.interacted = true;
			state.blurred = true;
			var err = validateElement( form, target );
			setFieldFeedback( form, target, err, { announce: true } );
		} );

		// Capture-phase submit: gate Elementor's jQuery form-sender.js before AJAX runs.
		form.addEventListener( 'submit', function ( event ) {
			suppressNextBlurValidation = false;
			window.clearTimeout( suppressBlurTimer );

			var currentControls = getTrackedControls();
			var firstInvalid = null;

			currentControls.forEach( function ( el ) {
				if ( el.getAttribute( 'data-damena-phone-local' ) === '1' ) {
					syncPhoneControl( form, el, true, true );
				}
				var state = getFieldState( el );
				state.interacted = true;
				state.blurred = true;

				var err = validateElement( form, el );
				if ( err ) {
					announcedFields.add( el ); // Focus on first invalid field handles SR announcement.
					setFieldFeedback( form, el, err, { announce: false } );
					if ( ! firstInvalid ) {
						firstInvalid = el;
					}
				} else {
					setFieldFeedback( form, el, '', { announce: false } );
				}
			} );

			if ( firstInvalid ) {
				event.preventDefault();
				event.stopImmediatePropagation();
				if ( typeof firstInvalid.scrollIntoView === 'function' ) {
					firstInvalid.scrollIntoView( { behavior: 'smooth', block: 'center' } );
				}
				firstInvalid.focus( { preventScroll: true } );
			}
		}, true );

		// Reset: Elementor triggers form.reset() on AJAX submit_success.
		form.addEventListener( 'reset', function () {
			window.setTimeout( function () {
				getTrackedControls().forEach( function ( el ) {
					interactionState.delete( el );
					flaggedFields.delete( el );
					announcedFields.delete( el );
					el.classList.remove( 'damena-is-invalid', 'damena-is-valid' );
					if ( typeof el.setCustomValidity === 'function' ) {
						el.setCustomValidity( '' );
					}
					if ( el.getAttribute( 'data-damena-validator' ) !== 'upload' ) {
						el.setAttribute( 'aria-invalid', 'false' );
					}
					if ( el.tagName === 'SELECT' ) {
						var placeholderOpt = el.options && el.options[ 0 ];
						if ( placeholderOpt && placeholderOpt.value === '' ) {
							el.selectedIndex = 0;
						}
					}
					var errId = el.getAttribute( 'data-damena-error-id' );
					var errNode = errId ? form.querySelector( '#' + CSS.escape( errId ) ) : null;
					if ( errNode ) {
						var textSpan = errNode.querySelector( '.damena-error-text' );
						if ( textSpan ) {
							textSpan.textContent = '';
						}
						errNode.classList.remove( 'is-visible' );
						linkDescribedBy( el, errId, false );
					}

					if ( el.getAttribute( 'data-damena-phone-local' ) === '1' ) {
						var phoneControl = el.closest( '.damena-phone-control' );
						var selectEl = phoneControl ? phoneControl.querySelector( 'select.damena-phone-code' ) : null;
						if ( selectEl ) {
							selectEl.value = '+62';
							if ( typeof selectEl._damenaCollapseLabel === 'function' ) {
								selectEl._damenaCollapseLabel();
							}
						}
						syncPhoneControl( form, el, false, false );
					}
				} );
			}, 0 );
		} );

		// Harmonize server-returned Elementor AJAX errors with our inline error containers.
		$( form ).on( 'error.damenaContactForms', function () {
			var firstServerError = null;
			trackedControls.forEach( function ( el ) {
				var group = el.closest( '.elementor-field-group' );
				if ( ! group ) {
					return;
				}
				var inlineErr = group.querySelector( '.elementor-help-inline' );
				if ( inlineErr ) {
					var errText = inlineErr.textContent.trim();
					inlineErr.remove();
					group.classList.remove( 'elementor-error' );
					if ( el.parentElement ) {
						el.parentElement.classList.remove( 'elementor-error' );
					}
					if ( errText ) {
						announcedFields.add( el );
						setFieldFeedback( form, el, errText, { announce: false } );
						if ( ! firstServerError ) {
							firstServerError = el;
						}
					}
				}
			} );
			if ( firstServerError ) {
				firstServerError.focus();
			}
		} );
	}

	function initTargetForms( root ) {
		var container = root || document;
		targetForms.forEach( function ( formId ) {
			var matches = container.querySelectorAll( 'form#' + CSS.escape( formId ) );
			matches.forEach( setupForm );
		} );
	}

	$( function () {
		initTargetForms( document );
	} );

	$( window ).on( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction(
				'frontend/element_ready/form.default',
				function ( $scope ) {
					if ( $scope && $scope[ 0 ] ) {
						initTargetForms( $scope[ 0 ] );
					}
				}
			);
		}
	} );
} )( jQuery );
