<?php
/**
 * Plugin Name: Damena Local Mailpit Mailer
 * Description: Dev-only mailer. Routes wp_mail() to Mailpit when the site runs locally and parks SMTP plugins locally (restores them elsewhere). Never ships with the production plugin.
 *
 * Drop this file into wp-content/mu-plugins/ on a local install.
 * Mailpit defaults: SMTP 127.0.0.1:1025, UI http://127.0.0.1:8025
 * Override with DAMENA_MAILPIT_HOST / DAMENA_MAILPIT_PORT constants.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the local Mailpit override is active.
 *
 * WordPress defaults to the "production" environment when WP_ENVIRONMENT_TYPE
 * is not set, so this is a no-op on staging and production by default.
 *
 * @return bool
 */
function damena_mailpit_is_enabled() {
	return ( 'local' === wp_get_environment_type() )
		&& apply_filters( 'damena_local_mailpit_enabled', true );
}

/**
 * SMTP plugins that may be parked while Mailpit captures mail locally.
 *
 * @return array<int, string>
 */
function damena_mailpit_smtp_plugin_candidates() {
	return (array) apply_filters(
		'damena_mailpit_smtp_plugin_candidates',
		[
			'wp-mail-smtp/wp_mail_smtp.php',
			'post-smtp/postman-smtp.php',
			'easy-wp-smtp/easy-wp-smtp.php',
			'fluent-smtp/fluent-smtp.php',
			'smtp2go/smtp2go.php',
			'sendgrid-email-delivery-simplified/wpsendgrid.php',
			'mailgun/mailgun.php',
			'wp-smtp/wp-smtp.php',
			'gmail-smtp/main.php',
			'brevo/brevo.php',
			'mailersend/mailersend.php',
			'amazon-ses-and-smtp/amazon-ses-and-smtp.php',
		]
	);
}

/**
 * Park active SMTP plugins locally, or restore them when the override is off.
 *
 * Runs once per request at plugins_loaded:100. Settings and credentials of the
 * SMTP plugins are never modified - only their active state is toggled.
 */
function damena_mailpit_sync_smtp_plugins() {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';

	$parked = (array) get_option( 'damena_mailpit_parked_smtp_plugins', [] );

	if ( damena_mailpit_is_enabled() ) {
		if ( ! apply_filters( 'damena_local_mailpit_park_smtp', true ) ) {
			return;
		}

		$active = (array) get_option( 'active_plugins', [] );
		$to_park = array_values( array_intersect( damena_mailpit_smtp_plugin_candidates(), $active ) );

		if ( $to_park ) {
			deactivate_plugins( $to_park, true );
			foreach ( $to_park as $file ) {
				$parked[ $file ] = 1;
			}
			update_option( 'damena_mailpit_parked_smtp_plugins', $parked, false );
		}
		return;
	}

	// Not local (or override disabled): put back whatever we parked earlier.
	if ( empty( $parked ) ) {
		return;
	}

	$to_restore = [];
	foreach ( array_keys( $parked ) as $file ) {
		if ( is_plugin_active( $file ) ) {
			continue;
		}
		// Only restore plugins that still exist on disk.
		$path = WP_PLUGIN_DIR . '/' . $file;
		if ( file_exists( $path ) ) {
			$to_restore[] = $file;
		}
	}

	if ( $to_restore ) {
		activate_plugins( $to_restore, '', true );
	}
	delete_option( 'damena_mailpit_parked_smtp_plugins' );
}
add_action( 'plugins_loaded', 'damena_mailpit_sync_smtp_plugins', 100 );

if ( damena_mailpit_is_enabled() ) {
	/**
	 * Force PHPMailer to Mailpit (runs after any SMTP plugin hook).
	 *
	 * @param PHPMailer\PHPMailer\PHPMailer $phpmailer Mailer instance.
	 */
	add_action(
		'phpmailer_init',
		function ( $phpmailer ) {
			$phpmailer->isSMTP();
			$phpmailer->Host       = defined( 'DAMENA_MAILPIT_HOST' ) ? DAMENA_MAILPIT_HOST : '127.0.0.1';
			$phpmailer->Port       = defined( 'DAMENA_MAILPIT_PORT' ) ? (int) DAMENA_MAILPIT_PORT : 1025;
			$phpmailer->SMTPAuth   = false;
			$phpmailer->SMTPSecure = '';
			$phpmailer->SMTPAutoTLS = false;
			$phpmailer->Timeout    = 5;
		},
		999
	);

	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-info"><p><strong>Local mail:</strong> emails are captured by Mailpit at <a href="http://127.0.0.1:8025" target="_blank" rel="noopener">http://127.0.0.1:8025</a>.</p></div>';
		}
	);
}
