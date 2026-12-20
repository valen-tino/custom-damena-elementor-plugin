<?php
namespace Damena_Elementor_Widgets\Accounts;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Damena Magic Link (one-time login link) token service.
 *
 * Issues single-use tokens for the one-time-link registration flow, stores
 * only a SHA-256 hash in user meta, and validates expiry + hash in constant
 * time. Raw tokens exist only inside the emailed URL.
 */
class Damena_Magic_Link {

	/**
	 * User meta keys.
	 */
	const META_TOKEN_HASH    = '_damena_magic_token_hash';
	const META_TOKEN_EXPIRES = '_damena_magic_token_expires';
	const META_TOKEN_CREATED = '_damena_magic_token_created';
	const META_PENDING       = '_damena_pending_password';
	const META_REDIRECT      = '_damena_magic_redirect';

	/**
	 * Query/request keys used by the /register/ page states.
	 */
	const QUERY_CONFIRM         = 'damena_magic';
	const QUERY_UID             = 'uid';
	const QUERY_TOKEN           = 'token';
	const POST_CONFIRM          = 'damena_magic_confirm';
	const QUERY_CREATE_PASSWORD = 'create-password';
	// phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing -- single value.
	const QUERY_SENT            = 'damena_reg_sent';
	const QUERY_ERROR           = 'damena_magic_error';

	/**
	 * Default token lifetime in seconds.
	 */
	const DEFAULT_TTL = DAY_IN_SECONDS;

	/**
	 * Single instance.
	 *
	 * @var Damena_Magic_Link|null
	 */
	private static $instance = null;

	/**
	 * Get Instance.
	 *
	 * @return Damena_Magic_Link
	 */
	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Token lifetime, filterable.
	 *
	 * @return int
	 */
	public static function ttl() {
		return max( 300, (int) apply_filters( 'damena_magic_link_ttl', self::DEFAULT_TTL ) );
	}

	/**
	 * Whether a user still has to create their password.
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public static function is_pending( $user_id ) {
		return '1' === (string) get_user_meta( (int) $user_id, self::META_PENDING, true );
	}

	/**
	 * Mark a user as pending password creation.
	 *
	 * @param int $user_id User ID.
	 */
	public static function mark_pending( $user_id ) {
		update_user_meta( (int) $user_id, self::META_PENDING, '1' );
	}

	/**
	 * Issue a fresh token for a user (invalidating any previous token).
	 *
	 * @param int    $user_id     User ID.
	 * @param string $redirect_to Optional safe frontend URL to resume after the flow.
	 * @return string|\WP_Error Raw token on success.
	 */
	public function issue( $user_id, $redirect_to = '' ) {
		$user = get_user_by( 'id', (int) $user_id );
		if ( ! $user ) {
			return new \WP_Error( 'damena_magic_user', __( 'We could not find that account.', 'custom-damena-elementor-plugin' ) );
		}

		try {
			$token = bin2hex( random_bytes( 32 ) );
		} catch ( \Exception $e ) {
			$token = wp_generate_password( 64, false, false );
		}

		update_user_meta( $user->ID, self::META_TOKEN_HASH, hash( 'sha256', $token ) );
		update_user_meta( $user->ID, self::META_TOKEN_EXPIRES, time() + self::ttl() );
		update_user_meta( $user->ID, self::META_TOKEN_CREATED, time() );

		if ( '' !== $redirect_to ) {
			update_user_meta( $user->ID, self::META_REDIRECT, $redirect_to );
		}

		return $token;
	}

	/**
	 * Build the one-time login URL for a user + token.
	 *
	 * @param int    $user_id User ID.
	 * @param string $token   Raw token.
	 * @return string
	 */
	public static function magic_url( $user_id, $token ) {
		return add_query_arg(
			[
				self::QUERY_CONFIRM => '1',
				self::QUERY_UID     => (int) $user_id,
				self::QUERY_TOKEN   => $token,
			],
			home_url( '/register/' )
		);
	}

	/**
	 * Validate a token without consuming it (scanner-safe GET).
	 *
	 * @param int    $user_id User ID.
	 * @param string $token   Raw token from the URL.
	 * @return \WP_User|\WP_Error
	 */
	public function validate( $user_id, $token ) {
		$user_id = absint( $user_id );
		$token   = (string) $token;

		if ( ! $user_id || '' === $token ) {
			return new \WP_Error( 'invalid', __( 'That login link is invalid. Please request a new one.', 'custom-damena-elementor-plugin' ) );
		}

		$stored  = (string) get_user_meta( $user_id, self::META_TOKEN_HASH, true );
		$expires = (int) get_user_meta( $user_id, self::META_TOKEN_EXPIRES, true );

		if ( '' === $stored ) {
			return new \WP_Error( 'invalid', __( 'That login link is invalid. Please request a new one.', 'custom-damena-elementor-plugin' ) );
		}

		if ( $expires > 0 && $expires < time() ) {
			$this->revoke( $user_id );
			return new \WP_Error( 'expired', __( 'That login link has expired. Please request a new one.', 'custom-damena-elementor-plugin' ) );
		}

		if ( ! hash_equals( $stored, hash( 'sha256', $token ) ) ) {
			return new \WP_Error( 'invalid', __( 'That login link is invalid. Please request a new one.', 'custom-damena-elementor-plugin' ) );
		}

		$user = get_user_by( 'id', $user_id );
		if ( ! $user ) {
			return new \WP_Error( 'invalid', __( 'That login link is invalid. Please request a new one.', 'custom-damena-elementor-plugin' ) );
		}

		return $user;
	}

	/**
	 * Validate and consume a token (single use).
	 *
	 * @param int    $user_id User ID.
	 * @param string $token   Raw token from the URL.
	 * @return \WP_User|\WP_Error
	 */
	public function consume( $user_id, $token ) {
		$result = $this->validate( $user_id, $token );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$this->revoke( (int) $result->ID );
		return $result;
	}

	/**
	 * Delete any token for a user.
	 *
	 * @param int $user_id User ID.
	 */
	public function revoke( $user_id ) {
		$user_id = (int) $user_id;
		delete_user_meta( $user_id, self::META_TOKEN_HASH );
		delete_user_meta( $user_id, self::META_TOKEN_EXPIRES );
		delete_user_meta( $user_id, self::META_TOKEN_CREATED );
	}

	/**
	 * Clear the pending-password state and token after completion.
	 *
	 * @param int $user_id User ID.
	 */
	public function complete( $user_id ) {
		$user_id = (int) $user_id;
		$this->revoke( $user_id );
		delete_user_meta( $user_id, self::META_PENDING );
		delete_user_meta( $user_id, self::META_REDIRECT );
	}

	/**
	 * Stored post-flow redirect for a user.
	 *
	 * @param int $user_id User ID.
	 * @return string
	 */
	public static function get_stored_redirect( $user_id ) {
		return (string) get_user_meta( (int) $user_id, self::META_REDIRECT, true );
	}

	/**
	 * Rate-limit key for link sends.
	 *
	 * @param string $email Email address.
	 * @return string
	 */
	private static function rate_key( $email ) {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return 'damena_ml_rl_' . md5( strtolower( (string) $email ) . '|' . $ip );
	}

	/**
	 * Whether sending a link for this email/IP is currently rate limited.
	 *
	 * @param string $email Email address.
	 * @return bool
	 */
	public static function is_rate_limited( $email ) {
		$data = get_transient( self::rate_key( $email ) );
		return is_array( $data ) && (int) ( $data['count'] ?? 0 ) >= 3;
	}

	/**
	 * Record a link send for rate limiting (3 per 15 minutes).
	 *
	 * @param string $email Email address.
	 */
	public static function record_send( $email ) {
		$key  = self::rate_key( $email );
		$data = get_transient( $key );
		if ( ! is_array( $data ) ) {
			$data = [
				'count' => 0,
				'start' => time(),
			];
		}
		$data['count'] = (int) $data['count'] + 1;
		set_transient( $key, $data, 15 * MINUTE_IN_SECONDS );
	}
}
