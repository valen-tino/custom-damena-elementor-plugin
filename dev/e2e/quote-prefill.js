/**
 * Damena quote -> register prefill validation (Playwright, dev only).
 *
 * Scenario:
 * 1. Guest submits the Request a Quote form with a fresh email.
 * 2. The buyer-facing email captured by Mailpit contains the register
 *    disclaimer and a /register/?damena_prefill=... link.
 * 3. Opening that link prefills full name, email and phone.
 *
 * Run from this folder:
 *   NODE_PATH=<path-to-playwright-node_modules> node quote-prefill.js
 * Env:
 *   WP_BASE_URL   (default http://staging-damena-compro-site.local)
 *   MAILPIT_URL   (default http://127.0.0.1:8025)
 */
const fs = require( 'fs' );
const path = require( 'path' );
const { chromium } = require( 'playwright' );

const WP_BASE_URL = process.env.WP_BASE_URL || 'http://staging-damena-compro-site.local';
const MAILPIT_URL = process.env.MAILPIT_URL || 'http://127.0.0.1:8025';
const ARTIFACTS = path.join( __dirname, 'artifacts', 'quote-' + new Date().toISOString().replace( /[:.]/g, '-' ) );

const stamp = Date.now();
const TEST_USER = {
	first: 'Playwright',
	last: 'Quote',
	full: 'Playwright Quote',
	email: `quote-${ stamp }@example.test`,
	phoneNational: `813${ String( stamp ).slice( -8 ) }`,
	company: 'PT Playwright Test',
};

let failures = 0;
function check( label, condition ) {
	console.log( `${ condition ? 'PASS' : 'FAIL' } - ${ label }` );
	if ( ! condition ) {
		failures++;
	}
}

async function mailpitMessages( address ) {
	const res = await fetch( `${ MAILPIT_URL }/api/v1/messages?limit=200` );
	const data = await res.json();
	return ( data.messages || [] ).filter( ( m ) =>
		( m.To || [] ).some( ( t ) => t.Address.toLowerCase() === address.toLowerCase() )
	);
}

async function waitForEmail( address, timeout = 20000 ) {
	const started = Date.now();
	while ( Date.now() - started < timeout ) {
		const messages = await mailpitMessages( address );
		if ( messages.length ) {
			return messages[ 0 ];
		}
		await new Promise( ( resolve ) => setTimeout( resolve, 500 ) );
	}
	return null;
}

( async () => {
	fs.mkdirSync( ARTIFACTS, { recursive: true } );
	console.log( `Base URL: ${ WP_BASE_URL }` );
	console.log( `Test email: ${ TEST_USER.email }` );
	console.log( `Artifacts: ${ ARTIFACTS }` );

	const launchOptions = { headless: true };
	for ( const candidate of [
		process.env.CHROME_PATH,
		'/Applications/Chromium.app/Contents/MacOS/Chromium',
		'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
	].filter( Boolean ) ) {
		if ( fs.existsSync( candidate ) ) {
			launchOptions.executablePath = candidate;
			break;
		}
	}

	const browser = await chromium.launch( launchOptions );
	const context = await browser.newContext( { viewport: { width: 1440, height: 900 } } );
	const page = await context.newPage();
	const consoleErrors = [];
	page.on( 'pageerror', ( err ) => consoleErrors.push( String( err ) ) );

	try {
		await page.goto( `${ WP_BASE_URL }/contact-us/`, { waitUntil: 'domcontentloaded' } );
		const form = page.locator( 'form#request_a_quote' );
		await form.waitFor( { timeout: 20000 } );
		await page.waitForTimeout( 1500 );

		const marker = form.locator( 'input[name="form_fields[full_name]"]' );
		await marker.fill( TEST_USER.full );
		await form.locator( 'input[name="form_fields[company]"]' ).fill( TEST_USER.company );
		await form.locator( 'input[name="form_fields[email]"]' ).fill( TEST_USER.email );
		await form.locator( 'input.damena-phone-local' ).fill( TEST_USER.phoneNational );
		await form.locator( 'select[name="form_fields[which_country_market]"]' ).selectOption( 'indonesia' );
		await form.locator( 'textarea[name="form_fields[field_992046b]"]' ).fill( 'Playwright quote prefill validation.' );
		await form.locator( 'input[name="form_fields[field_16b16ff]"]' ).check();

		await page.screenshot( { path: path.join( ARTIFACTS, '01-quote-form-filled.png' ), fullPage: true } );

		await form.locator( 'button[type="submit"]' ).click();
		await page.waitForSelector( '.elementor-message-success', { timeout: 20000 } );
		check( 'quote form shows its success message', true );
		await page.screenshot( { path: path.join( ARTIFACTS, '02-quote-success.png' ), fullPage: true } );

		const message = await waitForEmail( TEST_USER.email );
		check( 'Mailpit received the buyer quote email', !! message );

		if ( message ) {
			const detail = await ( await fetch( `${ MAILPIT_URL }/api/v1/message/${ message.ID }` ) ).json();
			const html = detail.HTML || '';
			const text = detail.Text || '';
			fs.writeFileSync( path.join( ARTIFACTS, 'mailpit-quote-email.json' ), JSON.stringify( detail, null, 2 ) );
			fs.writeFileSync( path.join( ARTIFACTS, 'mailpit-quote-email.html' ), html );

			check( 'email has the register disclaimer', /see your quote progress/i.test( html ) || /see your quote progress/i.test( text ) );
			const match = html.match( /href="([^"]*\/register\/\?[^"]*damena_prefill=[^"]*)"/i )
				|| html.match( /(https?:\/\/[^\s"<]+\/register\/\?[^\s"<]*damena_prefill=[^\s"<]+)/i )
				|| text.match( /(https?:\/\/[^\s]+\/register\/\?[^\s]*damena_prefill=[^\s]+)/i );
			check( 'email contains the prefilled register link', !! match );

			if ( match ) {
				const url = match[ 1 ].replace( /&amp;/g, '&' );
				fs.writeFileSync( path.join( ARTIFACTS, 'register-url.txt' ), url + '\n' );

				await page.goto( url, { waitUntil: 'domcontentloaded' } );
				await page.waitForSelector( 'input[name="reg_first_name"]', { timeout: 20000 } );
				await page
					.waitForFunction( () => ! document.getElementById( 'damena-preloader' ), { timeout: 25000 } )
					.catch( () => {} );
				await page.waitForTimeout( 700 );
				const first = await page.inputValue( 'input[name="reg_first_name"]' );
				const last = await page.inputValue( 'input[name="reg_last_name"]' );
				const email = await page.inputValue( 'input[name="reg_email"]' );
				const phone = await page.inputValue( 'input[name="reg_phone"]' );
				const phoneCode = await page.inputValue( 'select.damena-phone-code' ).catch( () => '' );

				check( 'first name is prefilled', first === TEST_USER.first );
				check( 'last name is prefilled', last === TEST_USER.last );
				check( 'email is prefilled', email === TEST_USER.email );
				check( 'phone is prefilled', phone.replace( /\D/g, '' ).endsWith( TEST_USER.phoneNational ) );
				check( 'phone dial code is prefilled', phoneCode === '+62' );

				await page.screenshot( { path: path.join( ARTIFACTS, '03-register-prefilled.png' ), fullPage: true } );
			}
		}

		check( 'no JS page errors', consoleErrors.length === 0 );
	} catch ( error ) {
		failures++;
		console.error( 'ERROR:', error.message );
		await page.screenshot( { path: path.join( ARTIFACTS, 'failure.png' ), fullPage: true } ).catch( () => {} );
	} finally {
		await context.close();
		await browser.close();
	}

	console.log( `\nRESULT: ${ failures === 0 ? 'ALL CHECKS PASSED' : failures + ' CHECK(S) FAILED' }` );
	fs.writeFileSync( path.join( ARTIFACTS, 'summary.txt' ), `email=${ TEST_USER.email }\nresult=${ failures === 0 ? 'passed' : 'failed (' + failures + ')' }\n` );
	process.exit( failures === 0 ? 0 : 1 );
} )();
