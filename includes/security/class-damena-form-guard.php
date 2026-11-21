<?php
namespace Damena_Elementor_Widgets\Security;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Damena Form Guard
 *
 * Lightweight anti-bot protection for the plugin's front-end forms
 * (registration, account details, change password, delete account and
 * both password-reset steps):
 * - Every form renders a hidden "honeypot" field (damena_hp). Humans
 *   never see it; autofilling bots fill it in.
 * - A submission with the honeypot filled in bans the submitting IP.
 *   Banned addresses have every further plugin-form submission
 *   rejected with a generic message, while normal site browsing keeps
 *   working, so a shared IP can never be locked out of the site.
 * - The ban list lives in wp_options (autoload off) and is managed
 *   from the Damena Elements settings page (Form Guard card).
 */
class Damena_Form_Guard {

	/**
	 * Option key for the ban list.
	 */
	const OPTION_BANS = 'damena_form_bans';

	/**
	 * Honeypot POST field.
	 */
	const HP_FIELD = 'damena_hp';

	/**
	 * Whether the guard is active.
	 *
	 * @return bool
	 */
	public static function enabled() {
		return (bool) \Damena_Elementor_Widgets\Plugin::is_feature_enabled( 'feature_form_guard' );
	}

	/**
	 * Render the hidden honeypot field for a form.
	 *
	 * @return string HTML (empty when the guard is disabled).
	 */
	public static function render_fields() {
		if ( ! self::enabled() ) {
			return '';
		}

		return '<div class="damena-hp" style="position:absolute!important;left:-9999px!important;top:auto!important;width:1px!important;height:1px!important;overflow:hidden!important;" aria-hidden="true">'
			. '<label>Leave this field empty<input type="text" name="' . esc_attr( self::HP_FIELD ) . '" value="" tabindex="-1" autocomplete="off" /></label>'
			. '</div>';
	}

	/**
	 * Validate a submission before any form logic or nonce check runs.
	 *
	 * @param string $context Form identifier recorded with the ban.
	 * @return bool True when the submission may proceed.
	 */
	public static function check( $context ) {
		if ( ! self::enabled() ) {
			return true;
		}

		$ip = self::ip();

		if ( self::is_banned( $ip ) ) {
			return false;
		}

		$raw = isset( $_POST[ self::HP_FIELD ] ) ? wp_unslash( $_POST[ self::HP_FIELD ] ) : null;

		if ( null === $raw ) {
			// No honeypot field: the POST did not come from a freshly
			// rendered form (synthetic request or a stale cached page).
			// Reject without banning.
			return false;
		}

		if ( ! is_string( $raw ) || '' !== trim( $raw ) ) {
			// Filled in (or tampered with): bot. Ban the address.
			self::ban( $ip, $context );
			return false;
		}

		return true;
	}

	/**
	 * Current visitor IP as WordPress sees it.
	 *
	 * @return string
	 */
	private static function ip() {
		return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
	}

	/**
	 * The recorded ban list.
	 *
	 * @return array
	 */
	public static function bans() {
		$bans = get_option( self::OPTION_BANS );
		return is_array( $bans ) ? $bans : [];
	}

	/**
	 * Whether an address is banned.
	 *
	 * @param string $ip
	 * @return bool
	 */
	public static function is_banned( $ip ) {
		$bans = self::bans();
		return '' !== $ip && isset( $bans[ $ip ] );
	}

	/**
	 * Ban an address.
	 *
	 * @param string $ip
	 * @param string $context Form the violation came from.
	 */
	public static function ban( $ip, $context ) {
		if ( '' === $ip ) {
			return;
		}

		$bans = self::bans();
		if ( isset( $bans[ $ip ] ) ) {
			return;
		}

		$bans[ $ip ] = [
			'time' => time(),
			'form' => $context,
		];
		update_option( self::OPTION_BANS, $bans, false );
	}

	/**
	 * Remove one address from the ban list.
	 *
	 * @param string $ip
	 */
	public static function unban( $ip ) {
		$bans = self::bans();
		if ( isset( $bans[ $ip ] ) ) {
			unset( $bans[ $ip ] );
			update_option( self::OPTION_BANS, $bans, false );
		}
	}

	/**
	 * Empty the ban list.
	 */
	public static function clear() {
		update_option( self::OPTION_BANS, [], false );
	}
}
