/**
 * Damena resend-mode validation (Playwright, dev only).
 *
 * Scenario:
 * 1. Register a fresh buyer -> "check your email" card.
 * 2. Submit the same email again -> pending_exists notice.
 * 3. Assert the submit button became "Resend login link".
 * 4. Click it -> sent card, and Mailpit receives a new email.
 *
 * Run from this folder:
 *   NODE_PATH=<path-to-playwright-node_modules> node validate-resend.js
 * Env:
 *   WP_BASE_URL   (default http://staging-damena-compro-site.local)
 *   MAILPIT_URL   (default http://127.0.0.1:8025)
 */
const fs = require( 'fs' );
const path = require( 'path' );
const { chromium } = require( 'playwright' );

const WP_BASE_URL = process.env.WP_BASE_URL || 'http://staging-damena-compro-site.local';
const MAILPIT_URL = process.env.MAILPIT_URL || 'http://127.0.0.1:8025';
const ARTIFACTS = path.join( __dirname, 'artifacts', new Date().toISOString().replace( /[:.]/g, '-' ) );

const stamp = Date.now();
const TEST_USER = {
	first: 'Playwright',
	last: 'Resend',
	email: `resend-${ stamp }@example.test`,
	phone: `0813${ String( stamp ).slice( -8 ) }`,
};

let failures = 0;
function check( label, condition ) {
	console.log( `${ condition ? 'PASS' : 'FAIL' } - ${ label }` );
	if ( ! condition ) {
		failures++;
	}
}

async function countEmails( address ) {
	const res = await fetch( `${ MAILPIT_URL }/api/v1/messages` );
	const data = await res.json();
	return ( data.messages || [] ).filter( ( m ) =>
		( m.To || [] ).some( ( t ) => t.Address.toLowerCase() === address.toLowerCase() )
	).length;
}

async function fillRegisterForm( page ) {
	await page.fill( 'input[name="reg_first_name"]', TEST_USER.first );
	await page.fill( 'input[name="reg_last_name"]', TEST_USER.last );
	await page.fill( 'input[name="reg_email"]', TEST_USER.email );
	await page.fill( 'input[name="reg_phone"]', TEST_USER.phone );
	await page.check( 'input[name="reg_accept_terms"]' );
}

( async () => {
	fs.mkdirSync( ARTIFACTS, { recursive: true } );
	console.log( `Base URL: ${ WP_BASE_URL }` );
	console.log( `Test email: ${ TEST_USER.email }` );
	console.log( `Artifacts: ${ ARTIFACTS }` );

	const launchOptions = { headless: true };
	const chromeCandidates = [
		process.env.CHROME_PATH,
		'/Applications/Chromium.app/Contents/MacOS/Chromium',
		'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
	].filter( Boolean );
	for ( const candidate of chromeCandidates ) {
		if ( fs.existsSync( candidate ) ) {
			launchOptions.executablePath = candidate;
			break;
		}
	}

	const browser = await chromium.launch( launchOptions );
	const context = await browser.newContext( {
		viewport: { width: 1440, height: 900 },
	} );
	const page = await context.newPage();
	const consoleErrors = [];
	page.on( 'pageerror', ( err ) => consoleErrors.push( String( err ) ) );

	try {
		// --- Step 1: first registration -------------------------------------
		await page.goto( `${ WP_BASE_URL }/register/`, { waitUntil: 'domcontentloaded' } );
		await page.waitForSelector( 'form.damena-register-form', { timeout: 20000 } );
		await page.waitForTimeout( 1500 ); // let the preloader settle
		await fillRegisterForm( page );
		await page.screenshot( { path: path.join( ARTIFACTS, '01-register-filled.png' ), fullPage: true } );

		await page.click( 'form.damena-register-form button[type="submit"]' );
		await page.waitForSelector( '.damena-register-form__state-card', { timeout: 15000 } );
		check( 'first registration shows the check-email card', ( await page.textContent( '.damena-register-form__state-card' ) ).includes( 'Check your email' ) );

		const emailsAfterFirst = await countEmails( TEST_USER.email );
		check( 'Mailpit received the first login email', emailsAfterFirst === 1 );

		// --- Step 2: duplicate submission ------------------------------------
		await page.goto( `${ WP_BASE_URL }/register/`, { waitUntil: 'domcontentloaded' } );
		await page.waitForSelector( 'form.damena-register-form', { timeout: 20000 } );
		await fillRegisterForm( page );
		await page.click( 'form.damena-register-form button[type="submit"]' );

		await page.waitForFunction(
			() => {
				const banner = document.querySelector( '.damena-register-form__banner--error' );
				return banner && banner.textContent.includes( 'already started registering' );
			},
			{ timeout: 15000 }
		);
		const buttonText = ( await page.textContent( 'form.damena-register-form button[type="submit"]' ) ).trim();
		check( 'submit button is replaced by "Resend login link"', 'Resend login link' === buttonText );
		await page.screenshot( { path: path.join( ARTIFACTS, '02-pending-error-resend-button.png' ), fullPage: true } );

		// --- Step 3: resend ---------------------------------------------------
		await Promise.all( [
			page.waitForNavigation( { waitUntil: 'domcontentloaded', timeout: 15000 } ),
			page.click( 'form.damena-register-form button[type="submit"]' ),
		] );

		check( 'resend redirects to the sent state', page.url().includes( 'damena_reg_sent=1' ) );
		check( 'sent card is visible after resend', ( await page.textContent( '.damena-register-form__state-card' ) ).includes( 'Check your email' ) );

		let emailsAfterResend = emailsAfterFirst;
		for ( let i = 0; i < 20 && emailsAfterResend <= emailsAfterFirst; i++ ) {
			await page.waitForTimeout( 500 );
			emailsAfterResend = await countEmails( TEST_USER.email );
		}
		check( 'Mailpit received a new login email after resend', emailsAfterResend === emailsAfterFirst + 1 );

		await page.screenshot( { path: path.join( ARTIFACTS, '03-after-resend-sent.png' ), fullPage: true } );
		check( 'no JS page errors', consoleErrors.length === 0 );
	} catch ( error ) {
		failures++;
		console.error( 'ERROR:', error.message );
		await page.screenshot( { path: path.join( ARTIFACTS, 'failure.png' ), fullPage: true } ).catch( () => {} );
	} finally {
		await context.close(); // flush video
		await browser.close();
	}

	console.log( `\nRESULT: ${ failures === 0 ? 'ALL CHECKS PASSED' : failures + ' CHECK(S) FAILED' }` );
	fs.writeFileSync(
		path.join( ARTIFACTS, 'summary.txt' ),
		`email=${ TEST_USER.email }\nresult=${ failures === 0 ? 'passed' : 'failed (' + failures + ')' }\n`
	);
	process.exit( failures === 0 ? 0 : 1 );
} )();
