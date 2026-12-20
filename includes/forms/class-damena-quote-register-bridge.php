<?php
namespace Damena_Elementor_Widgets\Forms;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Damena Quote -> Register bridge.
 *
 * Captures the Request a Quote submission (request_a_quote), stores a prefill
 * payload, and appends a "register to follow your quote" disclaimer with a
 * prefill link to the user-facing quote email. Admin notifications are never
 * modified. The register widget resolves ?damena_prefill=<token> from here.
 */
class Damena_Quote_Register_Bridge {

	/**
	 * Register URL query key.
	 */
	const QUERY_PREFILL = 'damena_prefill';

	/**
	 * Transient prefix for prefill payloads.
	 */
	const TRANSIENT_PREFIX = 'damena_qp_';

	/**
	 * Shortcode the admin can paste inside the quote email template.
	 */
	const EMAIL_TOKEN = '[damena_quote_register_link]';

	/**
	 * Rendered shortcode marker, replaced by the styled disclaimer at send time.
	 */
	const EMAIL_MARKER = '<!--damena:quote-register-link-->';

	/**
	 * Single instance.
	 *
	 * @var Damena_Quote_Register_Bridge|null
	 */
	private static $instance = null;

	/**
	 * Captured payload for the current request.
	 *
	 * @var array<string, mixed>|null
	 */
	private $payload = null;

	/**
	 * Prefill token for the current request.
	 *
	 * @var string
	 */
	private $token = '';

	/**
	 * Whether the wp_mail filter is attached.
	 *
	 * @var bool
	 */
	private $mail_filter_added = false;

	/**
	 * Get Instance.
	 *
	 * @return Damena_Quote_Register_Bridge
	 */
	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_filter( 'elementor_pro/forms/record/actions_before', [ $this, 'capture_quote_submission' ], 20, 2 );
		add_shortcode( 'damena_quote_register_link', [ $this, 'render_register_link_shortcode' ] );
	}

	/**
	 * Shortcode: [damena_quote_register_link]
	 *
	 * Returns a marker that is swapped for the styled disclaimer when the
	 * buyer-facing quote email is sent. Renders nothing outside a guest
	 * request-a-quote submission.
	 *
	 * @return string
	 */
	public function render_register_link_shortcode() {
		if ( empty( $this->payload ) ) {
			return '';
		}

		return self::EMAIL_MARKER;
	}

	/**
	 * Capture normalized quote values right before Email actions run.
	 *
	 * @param \ElementorPro\Modules\Forms\Classes\Form_Record $record       Form record.
	 * @param mixed                                          $ajax_handler Ajax handler.
	 * @return mixed
	 */
	public function capture_quote_submission( $record, $ajax_handler ) {
		if ( ! is_object( $record ) || ! method_exists( $record, 'get_form_settings' ) ) {
			return $record;
		}

		if ( 'request_a_quote' !== (string) $record->get_form_settings( 'form_id' ) ) {
			return $record;
		}

		// Logged-in buyers already have an account: leave their email untouched.
		if ( is_user_logged_in() ) {
			return $record;
		}

		$fields = $record->get( 'fields' );
		$full   = isset( $fields['full_name']['value'] ) ? trim( (string) $fields['full_name']['value'] ) : '';
		$email  = isset( $fields['email']['value'] ) ? sanitize_email( (string) $fields['email']['value'] ) : '';
		$phone  = isset( $fields['field_5955389']['value'] ) ? trim( (string) $fields['field_5955389']['value'] ) : '';

		if ( ! is_email( $email ) ) {
			return $record;
		}

		$parts     = preg_split( '/\s+/', $full );
		$first     = isset( $parts[0] ) ? $parts[0] : '';
		$last      = count( $parts ) > 1 ? implode( ' ', array_slice( $parts, 1 ) ) : '';
		$this->token = bin2hex( random_bytes( 16 ) );

		$this->payload = [
			'first_name'  => sanitize_text_field( $first ),
			'last_name'   => sanitize_text_field( $last ),
			'email'       => $email,
			'phone'       => sanitize_text_field( $phone ),
			'redirect_to' => home_url( '/my-account/' ),
			'quote_form'  => 'request_a_quote',
			'created_at'  => time(),
		];

		$ttl = (int) apply_filters( 'damena_quote_prefill_ttl', 30 * DAY_IN_SECONDS );
		set_transient( self::TRANSIENT_PREFIX . $this->token, $this->payload, max( HOUR_IN_SECONDS, $ttl ) );

		if ( ! $this->mail_filter_added ) {
			add_filter( 'wp_mail', [ $this, 'inject_register_disclaimer' ], 999 );
			$this->mail_filter_added = true;
		}

		return $record;
	}

	/**
	 * Public register/login URL for the captured quote.
	 *
	 * @return string
	 */
	public function get_account_url() {
		if ( empty( $this->payload ) ) {
			return home_url( '/register/' );
		}

		if ( email_exists( $this->payload['email'] ) ) {
			return add_query_arg( 'redirect_to', home_url( '/my-account/' ), home_url( '/login/' ) );
		}

		return add_query_arg( self::QUERY_PREFILL, $this->token, home_url( '/register/' ) );
	}

	/**
	 * Append the register/login disclaimer to the buyer-facing quote email.
	 *
	 * When the email template contains [damena_quote_register_link] the
	 * disclaimer is placed exactly there; otherwise it is appended at the end.
	 *
	 * @param array $atts wp_mail() arguments.
	 * @return array
	 */
	public function inject_register_disclaimer( $atts ) {
		if ( empty( $this->payload ) || ! is_array( $atts ) ) {
			return $atts;
		}

		$recipients = $this->parse_recipients( $atts['to'] ?? '' );
		$is_buyer   = in_array( strtolower( $this->payload['email'] ), $recipients, true );

		$message     = (string) ( $atts['message'] ?? '' );
		$headers     = $atts['headers'] ?? '';
		$headers_str = is_array( $headers ) ? implode( "\n", $headers ) : (string) $headers;
		$is_html     = ( false !== stripos( $headers_str, 'text/html' ) ) || ( false !== strpos( $message, '<' ) );
		$has_marker  = ( false !== strpos( $message, self::EMAIL_MARKER ) );

		if ( ! $is_buyer ) {
			// The shortcode can also sit in the admin template: never leak the marker.
			if ( $has_marker ) {
				$atts['message'] = str_replace( self::EMAIL_MARKER, '', $message );
			}
			return $atts;
		}

		$url         = $this->get_account_url();
		$is_existing = (bool) email_exists( $this->payload['email'] );

		if ( $has_marker ) {
			$replacement     = $is_html
				? $this->build_disclaimer_html( $url, $is_existing )
				: $this->build_disclaimer_text( $url, $is_existing );
			$atts['message'] = str_replace( self::EMAIL_MARKER, $replacement, $message );
			return $atts;
		}

		if ( false !== strpos( $message, '{damena_register_url}' ) ) {
			$atts['message'] = str_replace( '{damena_register_url}', $is_html ? esc_url( $url ) : $url, $message );
			return $atts;
		}

		$atts['message'] = $message . (
			$is_html
				? $this->build_disclaimer_html( $url, $is_existing )
				: "\n\n" . $this->build_disclaimer_text( $url, $is_existing )
		);

		return $atts;
	}

	/**
	 * Styled disclaimer block matching the Damena quote email design.
	 *
	 * @param string $url         Account URL.
	 * @param bool   $is_existing Whether the email already has an account.
	 * @return string
	 */
	private function build_disclaimer_html( $url, $is_existing ) {
		$line = $is_existing
			? __( 'You can see your quote progress by logging into your account using this link:', 'custom-damena-elementor-plugin' )
			: __( 'You can see your quote progress by registering your account using this link:', 'custom-damena-elementor-plugin' );
		$cta = $is_existing
			? __( 'Log in to view your quote progress', 'custom-damena-elementor-plugin' )
			: __( 'Create your account', 'custom-damena-elementor-plugin' );

		return '<table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0" style="margin:24px 0 0 0;border-collapse:collapse;">'
			. '<tr><td align="left" style="padding:0;font-family:\'Plus Jakarta Sans\',-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Arial,sans-serif;color:#374151;font-size:14px;line-height:1.6;">'
			. '<p style="margin:0 0 12px 0;">' . esc_html( $line ) . '</p>'
			. '<p style="margin:0 0 10px 0;"><a href="' . esc_url( $url ) . '" style="display:inline-block;padding:10px 20px;background-color:#10273C;color:#FFFFFF;font-family:inherit;font-size:14px;font-weight:600;text-decoration:none;border-radius:8px;">' . esc_html( $cta ) . '</a></p>'
			. '<p style="margin:0;color:#9ca3af;font-size:11px;line-height:1.5;word-break:break-all;">' . esc_html( $url ) . '</p>'
			. '</td></tr></table>';
	}

	/**
	 * Plain-text variant of the disclaimer.
	 *
	 * @param string $url         Account URL.
	 * @param bool   $is_existing Whether the email already has an account.
	 * @return string
	 */
	private function build_disclaimer_text( $url, $is_existing ) {
		$line = $is_existing
			? __( 'You can see your quote progress by logging into your account using this link:', 'custom-damena-elementor-plugin' )
			: __( 'You can see your quote progress by registering your account using this link:', 'custom-damena-elementor-plugin' );

		return $line . "\n" . $url;
	}

	/**
	 * Extract clean email addresses from a wp_mail "to" value.
	 *
	 * @param string|array $to Recipients.
	 * @return array<int, string>
	 */
	private function parse_recipients( $to ) {
		$raw = is_array( $to ) ? implode( ',', $to ) : (string) $to;
		$out = [];

		foreach ( preg_split( '/[,;]+/', $raw ) as $part ) {
			$part = trim( $part );
			if ( '' === $part ) {
				continue;
			}
			if ( preg_match( '/<([^>]+)>/', $part, $m ) ) {
				$part = $m[1];
			}
			$clean = sanitize_email( $part );
			if ( $clean && is_email( $clean ) ) {
				$out[] = strtolower( $clean );
			}
		}

		return array_values( array_unique( $out ) );
	}
}
