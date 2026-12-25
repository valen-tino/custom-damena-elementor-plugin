<?php
namespace Damena_Elementor_Widgets\Accounts;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Damena Registration Handler & HTML Email Dispatcher.
 *
 * Processes buyer account submissions from the Damena Register Form Elementor
 * widget via admin-ajax.php (with a progressive non-JS POST fallback on init).
 * Reads widget configuration (password rules, redirect target, and HTML email
 * templates) server-side from the saved Elementor document so client inputs
 * cannot tamper with recipients, email bodies, or redirect destinations.
 */
class Damena_Register_Handler {

	/**
	 * Elementor widget slug.
	 */
	const WIDGET_NAME = 'damena-register-form';

	/**
	 * WordPress AJAX action name.
	 */
	const AJAX_ACTION = 'damena_register_submit';

	/**
	 * Nonce action & field name.
	 */
	const NONCE_ACTION = 'damena_register_form';
	const NONCE_FIELD  = '_damena_reg_form_nonce';

	/**
	 * Hidden POST marker for the widget form.
	 */
	const POST_SUBMIT_KEY = 'damena_register_form_submit';

	/**
	 * Single instance.
	 *
	 * @var Damena_Register_Handler|null
	 */
	private static $instance = null;

	/**
	 * Get Instance.
	 *
	 * @return Damena_Register_Handler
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
		add_action( 'init', [ $this, 'handle_post_fallback' ], 20 );
		add_action( 'init', [ $this, 'schedule_pending_cleanup' ], 30 );
		add_action( Damena_Magic_Link::CRON_PURGE_HOOK, [ $this, 'run_pending_cleanup' ] );
		add_action( 'template_redirect', [ $this, 'enforce_pending_user_logout' ], 5 );
		add_action( 'wp_ajax_nopriv_' . self::AJAX_ACTION, [ $this, 'handle_ajax_submit' ] );
		add_action( 'wp_ajax_' . self::AJAX_ACTION, [ $this, 'handle_ajax_submit' ] );
		add_filter( 'elementor/element/is_dynamic_content', [ $this, 'mark_widget_dynamic' ], 10, 3 );
	}

	/**
	 * Ensure the daily cleanup cron for expired pending magic-link accounts is scheduled.
	 */
	public function schedule_pending_cleanup() {
		if ( ! wp_next_scheduled( Damena_Magic_Link::CRON_PURGE_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', Damena_Magic_Link::CRON_PURGE_HOOK );
		}
	}

	/**
	 * Cron callback: delete expired pending magic-link accounts in batches.
	 */
	public function run_pending_cleanup() {
		require_once DAMENA_EWE_PATH . 'includes/accounts/class-damena-magic-link.php';
		Damena_Magic_Link::instance()->purge_expired_pending_users( 50 );
	}

	/**
	 * Prevent Elementor Element Caching from serving stale nonces or login states.
	 *
	 * @param bool   $is_dynamic Whether Elementor treats the widget as dynamic.
	 * @param array  $raw_data   Raw element data array.
	 * @param object $element    Element instance.
	 * @return bool
	 */
	public function mark_widget_dynamic( $is_dynamic, $raw_data, $element ) {
		if ( isset( $raw_data['widgetType'] ) && self::WIDGET_NAME === $raw_data['widgetType'] ) {
			return true;
		}

		return $is_dynamic;
	}

	/**
	 * Default user-facing status and validation messages.
	 *
	 * @return array<string, string>
	 */
	public static function get_default_messages() {
		return [
			'nonce'             => __( 'Your session timed out. Please refresh and try again.', 'custom-damena-elementor-plugin' ),
			'invalid_form'      => __( 'This registration form could not be verified. Please refresh and try again.', 'custom-damena-elementor-plugin' ),
			'already_logged_in' => __( 'You are already logged in with an active account.', 'custom-damena-elementor-plugin' ),
			'invalid_email'     => __( 'Please enter a valid email address, such as name@company.com.', 'custom-damena-elementor-plugin' ),
			'invalid_first_name' => __( 'Please enter your first name.', 'custom-damena-elementor-plugin' ),
			'invalid_last_name' => __( 'Please enter your last name.', 'custom-damena-elementor-plugin' ),
			'invalid_phone'     => __( 'Please enter a valid phone number, such as +62 812 3456 7890.', 'custom-damena-elementor-plugin' ),
			'email_used'        => __( 'An account with that email already exists. Try logging in instead.', 'custom-damena-elementor-plugin' ),
			'phone_used'        => __( 'That phone number is already registered. Try logging in instead.', 'custom-damena-elementor-plugin' ),
			'pending_exists'    => __( 'You already started registering with this email. Check your inbox or resend the login link below.', 'custom-damena-elementor-plugin' ),
			/* translators: %d: Minimum required password character count. */
			'short_password'    => __( 'The password must be at least %d characters.', 'custom-damena-elementor-plugin' ),
			'password_mismatch' => __( 'The passwords do not match.', 'custom-damena-elementor-plugin' ),
			'terms_required'    => __( 'Please accept the Terms and Conditions and Privacy Policy to create an account.', 'custom-damena-elementor-plugin' ),
			'failed'            => __( 'We could not create the account. Please try again.', 'custom-damena-elementor-plugin' ),
			'check_email'       => __( 'Check your inbox: we sent a one-time login link to {email}. Open it to create your password.', 'custom-damena-elementor-plugin' ),
			'email_failed'      => __( 'Your details were saved, but we could not send the login email right now. Please use the resend link or contact us.', 'custom-damena-elementor-plugin' ),
			'magic_invalid'     => __( 'That login link is invalid. Please request a new one below.', 'custom-damena-elementor-plugin' ),
			'magic_expired'     => __( 'That login link has expired after 24 hours. Please register again to create your account.', 'custom-damena-elementor-plugin' ),
			'busy'              => __( 'Another registration is being processed. Please wait a moment and try again.', 'custom-damena-elementor-plugin' ),
			'success'           => __( 'Your buyer account is ready. You are now logged in and a confirmation email has been sent.', 'custom-damena-elementor-plugin' ),
			'email_warning'     => __( 'Your buyer account was created and logged in, though the confirmation email could not be delivered right now.', 'custom-damena-elementor-plugin' ),
		];
	}

	/**
	 * Default domain-based sender email address.
	 *
	 * @return string
	 */
	public static function get_default_from_email() {
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$host = preg_replace( '/^www\./i', '', $host );

		if ( $host && false !== strpos( $host, '.' ) ) {
			$candidate = 'noreply@' . sanitize_text_field( $host );
			if ( is_email( $candidate ) ) {
				return $candidate;
			}
		}

		$admin_email = (string) get_option( 'admin_email' );
		return is_email( $admin_email ) ? $admin_email : '';
	}

	/**
	 * Default responsive HTML confirmation email sent to newly registered buyers.
	 *
	 * Uses table-based layout and Damena Design System tokens for reliable
	 * rendering across major email clients.
	 *
	 * @return string
	 */
	public static function get_default_confirmation_email_html() {
		return <<<'HTML'
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Welcome to {site_name}</title>
</head>
<body style="margin:0;padding:0;background-color:#F5EFE2;font-family:'Plus Jakarta Sans',-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Arial,sans-serif;color:#34495D;">
  <table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color:#F5EFE2;padding:32px 12px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0" style="max-width:600px;background-color:#FFFFFF;border:1px solid #D8CDB6;border-radius:12px;overflow:hidden;border-collapse:separate;">
          <!-- Header -->
          <tr>
            <td align="center" bgcolor="#10273C" style="background-color:#10273C;padding:28px 24px;border-bottom:3px solid #E4BE21;">
              {logo_html}
            </td>
          </tr>

          <!-- Body -->
          <tr>
            <td style="padding:32px 28px;color:#34495D;font-size:15px;line-height:1.65;">
              <h1 style="margin:0 0 14px 0;color:#10273C;font-size:22px;line-height:1.3;font-weight:700;">
                Your Buyer Account Is Ready
              </h1>
              <p style="margin:0 0 16px 0;">
                Hello <strong>{email}</strong>,
              </p>
              <p style="margin:0 0 20px 0;">
                Thank you for registering with <strong>{site_name}</strong>. Your buyer account is active immediately, so you can explore full product specifications, cut options, and culinary notes right away.
              </p>

              <!-- Account Details Card -->
              <table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color:#FBF8F1;border:1px solid #D8CDB6;border-radius:8px;margin:0 0 24px 0;">
                <tr>
                  <td style="padding:18px 20px;">
                    <div style="font-size:12px;font-weight:700;letter-spacing:0.6px;text-transform:uppercase;color:#146342;margin:0 0 6px 0;">
                      Account Status: Active
                    </div>
                    <div style="font-size:14px;line-height:1.6;color:#10273C;">
                      <strong>Registered Email:</strong> {email}<br />
                      <strong>Username:</strong> {username}
                    </div>
                  </td>
                </tr>
              </table>

              <!-- Primary CTA -->
              <table role="presentation" border="0" cellpadding="0" cellspacing="0" style="margin:0 0 20px 0;">
                <tr>
                  <td align="center" bgcolor="#10273C" style="background-color:#10273C;border-radius:8px;">
                    <a href="{catalogue_url}" target="_blank" rel="noopener" style="display:inline-block;padding:12px 24px;font-size:15px;font-weight:600;color:#FFFFFF;text-decoration:none;border-radius:8px;">
                      Browse the Catalogue
                    </a>
                  </td>
                </tr>
              </table>

              <p style="margin:0 0 20px 0;font-size:14px;color:#53606E;">
                You can update your profile or password anytime from <a href="{account_url}" style="color:#14415F;font-weight:600;text-decoration:underline;">My Account</a>.
              </p>

              <p style="margin:0;font-size:14px;color:#53606E;">
                If you did not create this account, please reset your password at <a href="{reset_password_url}" style="color:#14415F;text-decoration:underline;">{reset_password_url}</a> or reply to this email.
              </p>
            </td>
          </tr>

          <!-- Footer -->
          <tr>
            <td bgcolor="#0D2D45" style="background-color:#0D2D45;padding:26px 28px;color:#C9D6E2;font-size:12px;line-height:1.6;">
              <div style="font-size:14px;font-weight:700;color:#FFFFFF;margin:0 0 4px 0;">
                PT. Damena Sumber Rejeki
              </div>
              <div style="margin:0 0 14px 0;">
                Gg. Mina Utama, Jl Pesanggaran No 8, Bypass Ngurah Rai, Sesetan, Denpasar Selatan 80222
              </div>
              <div style="border-top:1px solid #1E3A54;padding-top:14px;">
                General: <a href="tel:+623617204488" style="color:#FFFFFF;text-decoration:none;">+62 361 7204488</a> &middot; <a href="mailto:info@damenabali.com" style="color:#E4BE21;text-decoration:none;">info@damenabali.com</a><br />
                Inquiry: <a href="https://wa.me/6282147975522" style="color:#FFFFFF;text-decoration:none;">+62 821-4797-5522</a> &middot; <a href="mailto:marketing@damenabali.com" style="color:#E4BE21;text-decoration:none;">marketing@damenabali.com</a>
              </div>
              <div style="margin-top:14px;color:#C9D6E2;">
                &copy; {year} {site_name}. This is an automated registration confirmation.
              </div>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;
	}

	/**
	 * Default one-time login email used by the magic-link registration flow.
	 *
	 * @return string
	 */
	public static function get_default_magic_email_html() {
		return <<<'HTML'
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Finish creating your account at {site_name}</title>
</head>
<body style="margin:0;padding:0;background-color:#F5EFE2;font-family:'Plus Jakarta Sans',-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Arial,sans-serif;color:#34495D;">
  <table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color:#F5EFE2;padding:32px 12px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0" style="max-width:600px;background-color:#FFFFFF;border:1px solid #D8CDB6;border-radius:12px;overflow:hidden;border-collapse:separate;">
          <tr>
            <td align="center" bgcolor="#10273C" style="background-color:#10273C;padding:28px 24px;border-bottom:3px solid #E4BE21;">
              {logo_html}
            </td>
          </tr>
          <tr>
            <td style="padding:32px 28px;color:#34495D;font-size:15px;line-height:1.65;">
              <h1 style="margin:0 0 14px 0;color:#10273C;font-size:22px;line-height:1.3;font-weight:700;">
                Finish creating your account
              </h1>
              <p style="margin:0 0 16px 0;">
                Hello <strong>{first_name}</strong>,
              </p>
              <p style="margin:0 0 20px 0;">
                Thanks for registering with <strong>{site_name}</strong>. Click the button below to log in and choose your password.
              </p>

              <table role="presentation" border="0" cellpadding="0" cellspacing="0" style="margin:0 0 20px 0;">
                <tr>
                  <td align="center" bgcolor="#10273C" style="background-color:#10273C;border-radius:8px;">
                    <a href="{one_time_login_url}" target="_blank" rel="noopener" style="display:inline-block;padding:12px 24px;font-size:15px;font-weight:600;color:#FFFFFF;text-decoration:none;border-radius:8px;">
                      Create my password
                    </a>
                  </td>
                </tr>
              </table>

              <p style="margin:0 0 20px 0;font-size:13px;color:#53606E;word-break:break-all;">
                Button not working? Copy this link into your browser:<br />
                <a href="{one_time_login_url}" style="color:#14415F;">{one_time_login_url}</a>
              </p>

              <p style="margin:0;font-size:14px;color:#53606E;">
                This link expires in {expires_in} and can only be used once. If you did not request it, you can safely ignore this email.
              </p>
            </td>
          </tr>
          <tr>
            <td bgcolor="#0D2D45" style="background-color:#0D2D45;padding:26px 28px;color:#C9D6E2;font-size:12px;line-height:1.6;">
              <div style="font-size:14px;font-weight:700;color:#FFFFFF;margin:0 0 4px 0;">
                PT. Damena Sumber Rejeki
              </div>
              <div style="margin:0 0 14px 0;">
                Gg. Mina Utama, Jl Pesanggaran No 8, Bypass Ngurah Rai, Sesetan, Denpasar Selatan 80222
              </div>
              <div style="border-top:1px solid #1E3A54;padding-top:14px;">
                General: <a href="tel:+623617204488" style="color:#FFFFFF;text-decoration:none;">+62 361 7204488</a> &middot; <a href="mailto:info@damenabali.com" style="color:#E4BE21;text-decoration:none;">info@damenabali.com</a>
              </div>
              <div style="margin-top:14px;color:#C9D6E2;">
                &copy; {year} {site_name}. This is an automated login email.
              </div>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;
	}

	/**
	 * Default plain-text one-time login email.
	 *
	 * @return string
	 */
	public static function get_default_magic_email_plain() {
		return "Hello {first_name},\n\n"
			. "Thanks for registering with {site_name}. Open this link to log in and choose your password:\n\n"
			. "{one_time_login_url}\n\n"
			. "The link expires in {expires_in} and can only be used once. If you did not request it, ignore this email.\n\n"
			. "{site_name}";
	}

	/**
	 * Default HTML template for optional Admin Notification action.
	 *
	 * @return string
	 */
	public static function get_default_admin_email_html() {
		return <<<'HTML'
<div style="background-color:#F5EFE2;padding:24px 12px;font-family:'Plus Jakarta Sans',-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Arial,sans-serif;color:#34495D;">
  <table role="presentation" align="center" width="100%" border="0" cellpadding="0" cellspacing="0" style="max-width:560px;background-color:#FFFFFF;border:1px solid #D8CDB6;border-radius:12px;overflow:hidden;">
    <tr>
      <td bgcolor="#10273C" style="background-color:#10273C;padding:20px 24px;color:#FFFFFF;font-size:16px;font-weight:700;">
        New Buyer Account Registration ({site_name})
      </td>
    </tr>
    <tr>
      <td style="padding:24px;font-size:14px;line-height:1.65;">
        <p style="margin:0 0 12px 0;">A new buyer has registered through the website:</p>
        <table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color:#FBF8F1;border:1px solid #D8CDB6;border-radius:8px;">
          <tr>
            <td style="padding:14px 16px;">
              <strong>Email:</strong> {email}<br />
              <strong>Username:</strong> {username}<br />
              <strong>Registered:</strong> {date} {time}
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</div>
HTML;
	}

	/**
	 * Default plain-text confirmation email fallback.
	 *
	 * @return string
	 */
	public static function get_default_confirmation_email_plain() {
		return "Hello {email},\n\n"
			. "Thank you for registering with {site_name}. Your buyer account is active immediately.\n\n"
			. "Registered Email: {email}\n"
			. "Username: {username}\n\n"
			. "Browse the catalogue: {catalogue_url}\n"
			. "Manage your account: {account_url}\n\n"
			. "If you did not create this account, reset your password here: {reset_password_url}\n\n"
			. "{site_name}";
	}

	/**
	 * Handle progressive non-JS POST fallback on init before headers are sent.
	 */
	public function handle_post_fallback() {
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '';
		if ( 'POST' !== $method || wp_doing_ajax() ) {
			return;
		}

		// One-time-link flow endpoints (confirm, resend, create password).
		require_once DAMENA_EWE_PATH . 'includes/accounts/class-damena-magic-link.php';
		if ( isset( $_POST[ Damena_Magic_Link::POST_CONFIRM ] ) ) {
			$this->handle_magic_confirm();
			return;
		}
		if ( isset( $_POST['damena_resend_email'] ) ) {
			$this->handle_magic_resend();
			return;
		}
		if ( isset( $_POST['damena_set_password'] ) ) {
			$this->handle_set_password();
			return;
		}
		if ( isset( $_POST[ Damena_Magic_Link::POST_LOGOUT ] ) ) {
			$this->handle_pending_logout();
			return;
		}

		if ( ! isset( $_POST[ self::POST_SUBMIT_KEY ] ) ) {
			return;
		}

		$post_id    = isset( $_POST['damena_post_id'] ) ? absint( $_POST['damena_post_id'] ) : 0;
		$widget_id  = isset( $_POST['damena_widget_id'] ) ? sanitize_text_field( wp_unslash( $_POST['damena_widget_id'] ) ) : '';
		$queried_id = isset( $_POST['damena_queried_id'] ) ? absint( $_POST['damena_queried_id'] ) : 0;

		$back = wp_get_referer() ? wp_get_referer() : home_url( '/register/' );
		$back = remove_query_arg( [ 'damena_reg_error', 'damena_reg_success', 'damena_reg_email_warn' ], $back );
		if ( ! empty( $_POST['redirect_to'] ) && class_exists( '\\Damena_Elementor_Widgets\\Accounts\\Damena_Buyer_Accounts' ) ) {
			$safe_back_redirect = Damena_Buyer_Accounts::sanitize_safe_frontend_redirect( sanitize_text_field( wp_unslash( $_POST['redirect_to'] ) ) );
			if ( '' !== $safe_back_redirect ) {
				$back = add_query_arg( 'redirect_to', $safe_back_redirect, $back );
			}
		}

		$settings = $this->resolve_widget_settings( $post_id, $widget_id, $queried_id );
		if ( null === $settings ) {
			wp_safe_redirect( add_query_arg( 'damena_reg_error', 'invalid_form', $back ) );
			exit;
		}

		$result = $this->process_registration( $_POST, $settings );

		if ( empty( $result['success'] ) ) {
			if ( 'already_logged_in' === $result['code'] && ! empty( $result['redirect_url'] ) ) {
				wp_safe_redirect( $result['redirect_url'] );
				exit;
			}
			wp_safe_redirect( add_query_arg( 'damena_reg_error', $result['code'], $back ) );
			exit;
		}

		if ( ! empty( $result['redirect_url'] ) ) {
			wp_safe_redirect( $result['redirect_url'] );
			exit;
		}

		if ( 'check_email' === ( $result['code'] ?? '' ) ) {
			wp_safe_redirect( add_query_arg( Damena_Magic_Link::QUERY_SENT, '1', $back ) );
			exit;
		}

		$args = [ 'damena_reg_success' => '1' ];
		if ( isset( $result['email_sent'] ) && false === $result['email_sent'] ) {
			$args['damena_reg_email_warn'] = '1';
		}

		wp_safe_redirect( add_query_arg( $args, $back ) );
		exit;
	}

	/**
	 * Handle AJAX registration submissions from the Elementor widget.
	 */
	public function handle_ajax_submit() {
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '';
		if ( 'POST' !== $method ) {
			wp_send_json_error(
				[
					'code'    => 'invalid_form',
					'message' => self::get_default_messages()['invalid_form'],
				],
				405
			);
		}

		$post_id    = isset( $_POST['damena_post_id'] ) ? absint( $_POST['damena_post_id'] ) : 0;
		$widget_id  = isset( $_POST['damena_widget_id'] ) ? sanitize_text_field( wp_unslash( $_POST['damena_widget_id'] ) ) : '';
		$queried_id = isset( $_POST['damena_queried_id'] ) ? absint( $_POST['damena_queried_id'] ) : 0;

		$settings = $this->resolve_widget_settings( $post_id, $widget_id, $queried_id );
		if ( null === $settings ) {
			wp_send_json_error(
				[
					'code'    => 'invalid_form',
					'message' => self::get_default_messages()['invalid_form'],
				],
				400
			);
		}

		$result = $this->process_registration( $_POST, $settings );

		if ( empty( $result['success'] ) ) {
			$status = ( 'nonce' === $result['code'] ) ? 403 : 422;
			wp_send_json_error(
				[
					'code'         => $result['code'],
					'message'      => $result['message'],
					'field_errors' => $result['field_errors'],
					'redirect_url' => $result['redirect_url'],
				],
				$status
			);
		}

		wp_send_json_success(
			[
				'code'         => $result['code'] ?? 'success',
				'message'      => $result['message'],
				'email_sent'   => $result['email_sent'] ?? null,
				'redirect_url' => $result['redirect_url'],
				'logged_in'    => is_user_logged_in(),
			]
		);
	}

	/**
	 * Core validation, user creation, auto-login, email dispatch, and redirect logic.
	 *
	 * @param array $raw_input Submitted POST input.
	 * @param array $settings  Resolved Elementor widget settings.
	 * @return array<string, mixed>
	 */
	private function process_registration( array $raw_input, array $settings ) {
		require_once DAMENA_EWE_PATH . 'includes/security/class-damena-form-guard.php';

		if ( ! \Damena_Elementor_Widgets\Security\Damena_Form_Guard::check( 'register' ) ) {
			return [
				'success'      => false,
				'code'         => 'nonce',
				'message'      => $this->get_configured_message( 'nonce', $settings ),
				'field_errors' => [],
				'redirect_url' => '',
			];
		}

		if ( is_user_logged_in() ) {
			return [
				'success'      => false,
				'code'         => 'already_logged_in',
				'message'      => $this->get_configured_message( 'already_logged_in', $settings ),
				'field_errors' => [],
				'redirect_url' => home_url( '/my-account/' ),
			];
		}

		$nonce = isset( $raw_input[ self::NONCE_FIELD ] ) ? sanitize_text_field( wp_unslash( $raw_input[ self::NONCE_FIELD ] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return [
				'success'      => false,
				'code'         => 'nonce',
				'message'      => $this->get_configured_message( 'nonce', $settings ),
				'field_errors' => [],
				'redirect_url' => '',
			];
		}

		$is_magic   = $this->is_magic_mode( $settings );
		$email      = isset( $raw_input['reg_email'] ) ? sanitize_email( wp_unslash( $raw_input['reg_email'] ) ) : '';
		$password   = isset( $raw_input['reg_password'] ) ? (string) wp_unslash( $raw_input['reg_password'] ) : '';
		$first_name = isset( $raw_input['reg_first_name'] ) ? sanitize_text_field( wp_unslash( $raw_input['reg_first_name'] ) ) : '';
		$last_name  = isset( $raw_input['reg_last_name'] ) ? sanitize_text_field( wp_unslash( $raw_input['reg_last_name'] ) ) : '';
		$phone_raw  = isset( $raw_input['reg_phone'] ) ? sanitize_text_field( wp_unslash( $raw_input['reg_phone'] ) ) : '';
		$min_length = max( 8, absint( $settings['min_password_length'] ?? 8 ) );

		if ( ! $email || ! is_email( $email ) ) {
			$msg = $this->get_configured_message( 'invalid_email', $settings );
			return [
				'success'      => false,
				'code'         => 'invalid_email',
				'message'      => $msg,
				'field_errors' => [ 'reg_email' => $msg ],
				'redirect_url' => '',
			];
		}

		$phone = '';
		if ( $is_magic ) {
			if ( '' === $first_name || mb_strlen( $first_name, 'UTF-8' ) > 100 ) {
				$msg = $this->get_configured_message( 'invalid_first_name', $settings );
				return [
					'success'      => false,
					'code'         => 'invalid_first_name',
					'message'      => $msg,
					'field_errors' => [ 'reg_first_name' => $msg ],
					'redirect_url' => '',
				];
			}

			if ( '' === $last_name || mb_strlen( $last_name, 'UTF-8' ) > 100 ) {
				$msg = $this->get_configured_message( 'invalid_last_name', $settings );
				return [
					'success'      => false,
					'code'         => 'invalid_last_name',
					'message'      => $msg,
					'field_errors' => [ 'reg_last_name' => $msg ],
					'redirect_url' => '',
				];
			}

			$dial_code = '+62';
			if ( isset( $raw_input['damena_phone_code'] ) && is_array( $raw_input['damena_phone_code'] ) ) {
				$posted_dial = $raw_input['damena_phone_code']['reg_phone'] ?? '';
				if ( is_string( $posted_dial ) ) {
					$dial_code = sanitize_text_field( wp_unslash( $posted_dial ) );
				}
			}

			$phone_result = $this->normalize_phone( $phone_raw, $dial_code );
			if ( is_wp_error( $phone_result ) ) {
				$msg = $this->get_configured_message( 'invalid_phone', $settings );
				return [
					'success'      => false,
					'code'         => 'invalid_phone',
					'message'      => $msg,
					'field_errors' => [ 'reg_phone' => $msg ],
					'redirect_url' => '',
				];
			}
			$phone = $phone_result;
		}

		require_once DAMENA_EWE_PATH . 'includes/accounts/class-damena-magic-link.php';

		$existing = get_user_by( 'email', $email );
		if ( $existing && Damena_Magic_Link::is_pending( $existing->ID ) && Damena_Magic_Link::instance()->purge_if_expired( $existing->ID ) ) {
			$existing = false;
		}
		if ( $existing ) {
			if ( $is_magic && Damena_Magic_Link::is_pending( $existing->ID ) ) {
				$msg = $this->get_configured_message( 'pending_exists', $settings );
				return [
					'success'      => false,
					'code'         => 'pending_exists',
					'message'      => $msg,
					'field_errors' => [ 'reg_email' => $msg ],
					'redirect_url' => '',
				];
			}

			$msg = $this->get_configured_message( 'email_used', $settings );
			return [
				'success'      => false,
				'code'         => 'email_used',
				'message'      => $msg,
				'field_errors' => [ 'reg_email' => $msg ],
				'redirect_url' => '',
			];
		}

		if ( $is_magic ) {
			$phone_owner = $this->find_phone_owner( $phone );
			if ( $phone_owner && Damena_Magic_Link::is_pending( $phone_owner->ID ) && Damena_Magic_Link::instance()->purge_if_expired( $phone_owner->ID ) ) {
				$phone_owner = null;
			}
			if ( $phone_owner ) {
				$code = Damena_Magic_Link::is_pending( $phone_owner->ID ) ? 'pending_exists' : 'phone_used';
				$msg  = $this->get_configured_message( $code, $settings );
				return [
					'success'      => false,
					'code'         => $code,
					'message'      => $msg,
					'field_errors' => [ 'reg_phone' => $msg ],
					'redirect_url' => '',
				];
			}
		}

		if ( ! $is_magic && mb_strlen( $password, 'UTF-8' ) < $min_length ) {
			$msg = $this->get_configured_message( 'short_password', $settings, $min_length );
			return [
				'success'      => false,
				'code'         => 'short_password',
				'message'      => $msg,
				'field_errors' => [ 'reg_password' => $msg ],
				'redirect_url' => '',
			];
		}

		$terms_enabled = 'yes' === ( $settings['show_terms_checkbox'] ?? 'yes' );
		if ( $terms_enabled ) {
			$raw_terms = isset( $raw_input['reg_accept_terms'] ) ? sanitize_text_field( wp_unslash( (string) $raw_input['reg_accept_terms'] ) ) : '';
			if ( ! in_array( strtolower( trim( $raw_terms ) ), [ '1', 'on', 'yes', 'true' ], true ) ) {
				$msg = $this->get_configured_message( 'terms_required', $settings );
				return [
					'success'      => false,
					'code'         => 'terms_required',
					'message'      => $msg,
					'field_errors' => [ 'reg_accept_terms' => $msg ],
					'redirect_url' => '',
				];
			}
		}

		$username = sanitize_user( strtolower( (string) strtok( $email, '@' ) ) );
		if ( '' === $username ) {
			$username = 'buyer';
		}
		$base = $username;
		$i    = 1;
		while ( username_exists( $username ) ) {
			$username = $base . $i;
			$i++;
		}

		$generated_password = $is_magic ? wp_generate_password( 32, true, true ) : $password;
		$user_id            = wp_create_user( $username, $generated_password, $email );
		if ( is_wp_error( $user_id ) || ! $user_id ) {
			$code = ( is_wp_error( $user_id ) && 'existing_user_email' === $user_id->get_error_code() ) ? 'email_used' : 'failed';
			return [
				'success'      => false,
				'code'         => $code,
				'message'      => $this->get_configured_message( $code, $settings ),
				'field_errors' => 'email_used' === $code ? [ 'reg_email' => $this->get_configured_message( $code, $settings ) ] : [],
				'redirect_url' => '',
			];
		}

		$user = new \WP_User( $user_id );
		$user->set_role( 'subscriber' );

		if ( $is_magic ) {
			$display_name = trim( $first_name . ' ' . $last_name );
			wp_update_user(
				[
					'ID'           => $user_id,
					'first_name'   => $first_name,
					'last_name'    => $last_name,
					'display_name' => '' !== $display_name ? $display_name : $username,
				]
			);
			update_user_meta( $user_id, 'damena_phone', $phone );
			Damena_Magic_Link::mark_pending( $user_id );
		}

		if ( $terms_enabled ) {
			update_user_meta( $user_id, 'damena_terms_accepted_at', gmdate( 'c' ) );
		}

		$submit_actions = isset( $settings['submit_actions'] ) && is_array( $settings['submit_actions'] )
			? $settings['submit_actions']
			: [ 'confirmation_email' ];

		if ( $is_magic ) {
			$redirect_target = $this->resolve_requested_redirect( $raw_input );
			$prefill_payload = $this->link_quote_prefill( $user_id, $raw_input );

			if ( '' === $redirect_target && is_array( $prefill_payload ) && ! empty( $prefill_payload['redirect_to'] ) && class_exists( '\\Damena_Elementor_Widgets\\Accounts\\Damena_Buyer_Accounts' ) ) {
				$redirect_target = Damena_Buyer_Accounts::sanitize_safe_frontend_redirect( (string) $prefill_payload['redirect_to'] );
			}

			$token      = Damena_Magic_Link::instance()->issue( $user_id, $redirect_target );
			$email_sent = is_wp_error( $token ) ? false : $this->send_magic_link_email( $user, $settings, $token );

			if ( in_array( 'admin_email', $submit_actions, true ) ) {
				$this->send_admin_notification( $user, $settings );
			}

			/**
			 * Fires after a buyer registers through the Damena Register Form widget.
			 *
			 * @param int       $user_id    Created WordPress user ID.
			 * @param array     $settings   Resolved Elementor widget settings.
			 * @param bool|null $email_sent Whether the login email was dispatched.
			 */
			do_action( 'damena_register_form/user_registered', $user_id, $settings, $email_sent );
			do_action( 'damena_register_form/magic_link_sent', $user_id, $email_sent );

			if ( false === $email_sent ) {
				return [
					'success'      => true,
					'user_id'      => $user_id,
					'email_sent'   => false,
					'redirect_url' => '',
					'message'      => $this->get_configured_message( 'email_failed', $settings ),
					'code'         => 'email_failed',
					'field_errors' => [],
				];
			}

			return [
				'success'      => true,
				'user_id'      => $user_id,
				'email_sent'   => true,
				'redirect_url' => $this->resolve_check_email_redirect( $settings ),
				'message'      => str_replace( '{email}', $email, $this->get_configured_message( 'check_email', $settings ) ),
				'code'         => 'check_email',
				'field_errors' => [],
			];
		}

		if ( 'yes' === ( $settings['auto_login'] ?? 'yes' ) ) {
			wp_set_current_user( $user_id );
			wp_set_auth_cookie( $user_id, true );
		}

		$email_sent = null;
		if ( in_array( 'confirmation_email', $submit_actions, true ) ) {
			$email_sent = $this->send_confirmation_email( $user, $settings );
		}

		if ( in_array( 'admin_email', $submit_actions, true ) ) {
			$this->send_admin_notification( $user, $settings );
		}

		/**
		 * Fires after a buyer registers through the Damena Register Form widget.
		 *
		 * @param int       $user_id    Created WordPress user ID.
		 * @param array     $settings   Resolved Elementor widget settings.
		 * @param bool|null $email_sent Whether confirmation email was dispatched (null if disabled).
		 */
		do_action( 'damena_register_form/user_registered', $user_id, $settings, $email_sent );

		$redirect_url = $this->resolve_redirect_url( $settings );

		$message = $this->get_configured_message( 'success', $settings );
		if ( false === $email_sent ) {
			$message = $this->get_configured_message( 'email_warning', $settings );
		}

		return [
			'success'      => true,
			'user_id'      => $user_id,
			'email_sent'   => $email_sent,
			'redirect_url' => $redirect_url,
			'message'      => $message,
			'code'         => 'success',
			'field_errors' => [],
		];
	}

	/**
	 * Link a quote prefill token to a newly registered user and consume it.
	 *
	 * @param int   $user_id   New user ID.
	 * @param array $raw_input Submitted POST input.
	 * @return array<string, mixed>|null Prefill payload when valid.
	 */
	private function link_quote_prefill( $user_id, array $raw_input ) {
		$token = isset( $raw_input['damena_prefill_token'] ) ? sanitize_text_field( wp_unslash( $raw_input['damena_prefill_token'] ) ) : '';
		if ( '' === $token || ! preg_match( '/^[a-f0-9]{32}$/', $token ) ) {
			return null;
		}

		$payload = get_transient( 'damena_qp_' . $token );
		if ( ! is_array( $payload ) ) {
			return null;
		}

		update_user_meta( $user_id, 'damena_quote_ref', $token );
		update_user_meta( $user_id, 'damena_quote_snapshot', wp_json_encode( $payload ) );
		delete_transient( 'damena_qp_' . $token );

		return $payload;
	}

	/**
	 * Whether the widget runs the one-time-link registration flow.
	 *
	 * @param array $settings Widget settings.
	 * @return bool
	 */
	private function is_magic_mode( array $settings ) {
		return 'one_time_link' === ( $settings['registration_mode'] ?? 'one_time_link' );
	}

	/**
	 * Normalize a phone number to E.164, reusing the contact form validator.
	 *
	 * @param string $raw       Raw national/full input.
	 * @param string $dial_code Selected country dial code.
	 * @return string|\WP_Error
	 */
	private function normalize_phone( $raw, $dial_code = '+62' ) {
		$raw = trim( (string) $raw );
		if ( '' === $raw ) {
			return new \WP_Error( 'phone_empty', __( 'Please enter your phone number.', 'custom-damena-elementor-plugin' ) );
		}

		if ( ! class_exists( '\\Damena_Elementor_Widgets\\Forms\\Damena_Contact_Forms' ) && file_exists( DAMENA_EWE_PATH . 'includes/forms/class-damena-contact-forms.php' ) ) {
			require_once DAMENA_EWE_PATH . 'includes/forms/class-damena-contact-forms.php';
		}

		$dial_code = preg_replace( '/[^0-9+]/', '', (string) $dial_code );
		if ( class_exists( '\\Damena_Elementor_Widgets\\Forms\\Damena_Contact_Forms' ) ) {
			$catalog = \Damena_Elementor_Widgets\Forms\Damena_Contact_Forms::get_country_dial_codes();
			$valid   = [];
			foreach ( array_merge( $catalog['featured'], $catalog['all'] ) as $country ) {
				$valid[ $country['dial_code'] ] = true;
			}
			if ( ! isset( $valid[ $dial_code ] ) ) {
				$dial_code = '+62';
			}

			return \Damena_Elementor_Widgets\Forms\Damena_Contact_Forms::validate_and_normalize_phone( $raw, $dial_code );
		}

		if ( 0 === strpos( $dial_code, '+' ) ) {
			$raw = $dial_code . ltrim( $raw, '0' );
		}

		$compact = preg_replace( '/[^\d+]/', '', $raw );
		if ( 0 === strpos( $compact, '0' ) ) {
			$compact = '+62' . substr( $compact, 1 );
		} elseif ( 0 === strpos( $compact, '62' ) ) {
			$compact = '+' . $compact;
		} elseif ( 0 !== strpos( $compact, '+' ) ) {
			$compact = '+62' . $compact;
		}

		$digits = strlen( preg_replace( '/\D/', '', $compact ) );
		if ( $digits < 7 || $digits > 15 ) {
			return new \WP_Error( 'phone_length', __( 'Please enter a valid phone number.', 'custom-damena-elementor-plugin' ) );
		}

		return $compact;
	}

	/**
	 * Find an existing user by canonical phone number.
	 *
	 * @param string $phone E.164 phone.
	 * @return \WP_User|null
	 */
	private function find_phone_owner( $phone ) {
		if ( '' === (string) $phone ) {
			return null;
		}

		$users = get_users(
			[
				'meta_key'   => 'damena_phone', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value' => $phone, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'number'     => 1,
			]
		);

		return ! empty( $users ) ? $users[0] : null;
	}

	/**
	 * Resolve a safe requested redirect from the submitted form.
	 *
	 * @param array $raw_input Submitted POST input.
	 * @return string
	 */
	private function resolve_requested_redirect( array $raw_input ) {
		$raw = isset( $raw_input['redirect_to'] ) ? sanitize_text_field( wp_unslash( $raw_input['redirect_to'] ) ) : '';
		if ( '' === $raw || ! class_exists( '\\Damena_Elementor_Widgets\\Accounts\\Damena_Buyer_Accounts' ) ) {
			return '';
		}

		return Damena_Buyer_Accounts::sanitize_safe_frontend_redirect( $raw );
	}

	/**
	 * Resolve the optional redirect shown after the registration email is sent.
	 *
	 * @param array $settings Widget settings.
	 * @return string
	 */
	private function resolve_check_email_redirect( array $settings ) {
		$raw_url = isset( $settings['check_email_redirect']['url'] ) ? trim( (string) $settings['check_email_redirect']['url'] ) : '';
		if ( '' === $raw_url ) {
			return '';
		}

		if ( 0 === strpos( $raw_url, '/' ) && 0 !== strpos( $raw_url, '//' ) ) {
			$candidate = home_url( $raw_url );
		} else {
			$candidate = esc_url_raw( $raw_url );
		}

		return wp_validate_redirect( $candidate, '' );
	}

	/**
	 * Send the one-time login email.
	 *
	 * @param \WP_User $user     Registered user.
	 * @param array    $settings Widget settings.
	 * @param string   $token    Raw one-time token.
	 * @return bool
	 */
	private function send_magic_link_email( \WP_User $user, array $settings, $token ) {
		require_once DAMENA_EWE_PATH . 'includes/accounts/class-damena-magic-link.php';

		$url          = Damena_Magic_Link::magic_url( $user->ID, $token );
		$content_type = ( 'plain' === ( $settings['magic_email_content_type'] ?? 'html' ) ) ? 'plain' : 'html';
		$is_html      = ( 'html' === $content_type );
		$body         = $is_html
			? (string) ( $settings['magic_email_html'] ?? '' )
			: (string) ( $settings['magic_email_plain'] ?? '' );

		if ( '' === trim( $body ) ) {
			$body = $is_html ? self::get_default_magic_email_html() : self::get_default_magic_email_plain();
		}

		// A saved template from the password flow may not contain the magic token:
		// make sure the link is always present.
		if ( false === strpos( $body, '{one_time_login_url}' ) ) {
			$body .= $is_html
				? '<p style="margin:24px 0 0 0;font-size:14px;color:#53606E;">Log in and create your password: <a href="' . esc_url( $url ) . '">' . esc_html( $url ) . '</a></p>'
				: "\n\nLog in and create your password: " . $url;
		}

		$subject = ! empty( $settings['magic_email_subject'] )
			? (string) $settings['magic_email_subject']
			: __( 'Finish creating your Damena account', 'custom-damena-elementor-plugin' );

		$display_name = trim( (string) $user->first_name . ' ' . (string) $user->last_name );

		$extra = [
			'{one_time_login_url}' => $is_html ? esc_url( $url ) : $url,
			'{create_password_url}' => $is_html ? esc_url( add_query_arg( Damena_Magic_Link::QUERY_CREATE_PASSWORD, '1', home_url( '/register/' ) ) ) : add_query_arg( Damena_Magic_Link::QUERY_CREATE_PASSWORD, '1', home_url( '/register/' ) ),
			'{first_name}'         => $is_html ? esc_html( $user->first_name ) : $user->first_name,
			'{last_name}'          => $is_html ? esc_html( $user->last_name ) : $user->last_name,
			'{display_name}'       => $is_html ? esc_html( '' !== $display_name ? $display_name : $user->display_name ) : ( '' !== $display_name ? $display_name : $user->display_name ),
			'{expires_in}'         => human_time_diff( time(), time() + Damena_Magic_Link::ttl() ),
		];

		return $this->send_configured_email(
			[
				'to'           => $user->user_email,
				'subject'      => $subject,
				'body'         => $body,
				'content_type' => $content_type,
				'from_name'    => (string) ( $settings['magic_email_from_name'] ?? $settings['confirmation_email_from_name'] ?? get_bloginfo( 'name' ) ),
				'from_email'   => (string) ( $settings['magic_email_from'] ?? $settings['confirmation_email_from'] ?? self::get_default_from_email() ),
				'reply_to'     => (string) ( $settings['magic_email_reply_to'] ?? $settings['confirmation_email_reply_to'] ?? self::get_default_from_email() ),
				'cc'           => (string) ( $settings['magic_email_cc'] ?? '' ),
				'bcc'          => (string) ( $settings['magic_email_bcc'] ?? '' ),
			],
			$user,
			$settings,
			$extra
		);
	}

	/**
	 * Confirm a magic login link (POST) and sign the buyer in with a session cookie.
	 * Token stays valid until password creation completes or the 24h expiry passes.
	 */
	private function handle_magic_confirm() {
		require_once DAMENA_EWE_PATH . 'includes/accounts/class-damena-magic-link.php';

		$uid   = isset( $_POST[ Damena_Magic_Link::QUERY_UID ] ) ? absint( $_POST[ Damena_Magic_Link::QUERY_UID ] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$token = isset( $_POST[ Damena_Magic_Link::QUERY_TOKEN ] ) ? sanitize_text_field( wp_unslash( $_POST[ Damena_Magic_Link::QUERY_TOKEN ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$nonce = isset( $_POST['_damena_magic_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_damena_magic_nonce'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( ! wp_verify_nonce( $nonce, 'damena_magic_confirm' ) ) {
			wp_safe_redirect( add_query_arg( Damena_Magic_Link::QUERY_ERROR, 'invalid', home_url( '/register/' ) ) );
			exit;
		}

		$result = Damena_Magic_Link::instance()->validate( $uid, $token );
		if ( is_wp_error( $result ) ) {
			if ( 'expired' === $result->get_error_code() ) {
				wp_safe_redirect(
					add_query_arg(
						[
							Damena_Magic_Link::QUERY_CREATE_PASSWORD => '1',
							'damena_pw_state'                        => 'expired',
						],
						home_url( '/register/' )
					)
				);
				exit;
			}
			wp_safe_redirect( add_query_arg( Damena_Magic_Link::QUERY_ERROR, $result->get_error_code(), home_url( '/register/' ) ) );
			exit;
		}

		wp_set_current_user( $result->ID );
		wp_set_auth_cookie( $result->ID, false );

		wp_safe_redirect( add_query_arg( Damena_Magic_Link::QUERY_CREATE_PASSWORD, '1', home_url( '/register/' ) ) );
		exit;
	}

	/**
	 * Resend a one-time login link (generic response, rate limited).
	 */
	private function handle_magic_resend() {
		require_once DAMENA_EWE_PATH . 'includes/accounts/class-damena-magic-link.php';

		$back  = home_url( '/register/' );
		$nonce = isset( $_POST['_damena_resend_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_damena_resend_nonce'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$email = isset( $_POST['resend_email'] ) ? sanitize_email( wp_unslash( $_POST['resend_email'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( ! wp_verify_nonce( $nonce, 'damena_resend_email' ) || ! $email || ! is_email( $email ) ) {
			wp_safe_redirect( add_query_arg( Damena_Magic_Link::QUERY_SENT, '1', $back ) );
			exit;
		}

		if ( Damena_Magic_Link::is_rate_limited( $email ) ) {
			wp_safe_redirect( add_query_arg( Damena_Magic_Link::QUERY_SENT, '1', $back ) );
			exit;
		}

		$user = get_user_by( 'email', $email );
		if ( $user && Damena_Magic_Link::is_pending( $user->ID ) ) {
			if ( Damena_Magic_Link::instance()->purge_if_expired( $user->ID ) ) {
				wp_safe_redirect( add_query_arg( Damena_Magic_Link::QUERY_SENT, '1', $back ) );
				exit;
			}

			$post_id    = isset( $_POST['damena_post_id'] ) ? absint( $_POST['damena_post_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$widget_id  = isset( $_POST['damena_widget_id'] ) ? sanitize_text_field( wp_unslash( $_POST['damena_widget_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$queried_id = isset( $_POST['damena_queried_id'] ) ? absint( $_POST['damena_queried_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$settings   = $this->resolve_widget_settings( $post_id, $widget_id, $queried_id );
			$settings   = is_array( $settings ) ? $settings : [];

			$token = Damena_Magic_Link::instance()->issue( $user->ID );
			if ( ! is_wp_error( $token ) ) {
				$this->send_magic_link_email( $user, $settings, $token );
				Damena_Magic_Link::record_send( $email );
			}
		}

		wp_safe_redirect( add_query_arg( Damena_Magic_Link::QUERY_SENT, '1', $back ) );
		exit;
	}

	/**
	 * Explicitly log out a pending buyer leaving the create-password step.
	 */
	private function handle_pending_logout() {
		require_once DAMENA_EWE_PATH . 'includes/accounts/class-damena-magic-link.php';

		$nonce   = isset( $_POST['_damena_leave_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_damena_leave_nonce'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$is_ajax = isset( $_SERVER['HTTP_X_REQUESTED_WITH'] ) && 'fetch' === strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_REQUESTED_WITH'] ) ) );

		if ( wp_verify_nonce( $nonce, 'damena_pending_logout' ) && is_user_logged_in() && Damena_Magic_Link::is_pending( get_current_user_id() ) ) {
			$user_id = get_current_user_id();
			if ( class_exists( '\WP_Session_Tokens' ) ) {
				\WP_Session_Tokens::get_instance( $user_id )->destroy_all();
			}
			wp_clear_auth_cookie();
			wp_set_current_user( 0 );
		}

		if ( $is_ajax ) {
			status_header( 204 );
			exit;
		}

		$redirect = isset( $_POST['redirect_to'] ) ? sanitize_text_field( wp_unslash( $_POST['redirect_to'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$safe     = '' !== $redirect ? wp_validate_redirect( $redirect, home_url( '/register/' ) ) : home_url( '/register/' );
		wp_safe_redirect( $safe );
		exit;
	}

	/**
	 * Prevent pending magic-link buyers from browsing other pages before saving
	 * their password. Purges expired pending accounts immediately.
	 */
	public function enforce_pending_user_logout() {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		if ( is_feed() || is_robots() || is_favicon() || is_404() ) {
			return;
		}
		if ( $this->is_prefetch_request() || $this->is_editor_or_preview() ) {
			return;
		}
		if ( ! is_user_logged_in() ) {
			return;
		}

		require_once DAMENA_EWE_PATH . 'includes/accounts/class-damena-magic-link.php';
		$user_id = get_current_user_id();
		if ( ! Damena_Magic_Link::is_pending( $user_id ) ) {
			return;
		}

		$is_flow_page = $this->is_register_pending_flow_request();

		if ( Damena_Magic_Link::instance()->purge_if_expired( $user_id ) ) {
			if ( $is_flow_page ) {
				wp_safe_redirect(
					add_query_arg(
						[
							Damena_Magic_Link::QUERY_CREATE_PASSWORD => '1',
							'damena_pw_state'                        => 'expired',
						],
						home_url( '/register/' )
					)
				);
				exit;
			}
			$this->maybe_redirect_as_guest();
			return;
		}

		if ( $is_flow_page ) {
			return;
		}

		if ( class_exists( '\WP_Session_Tokens' ) ) {
			\WP_Session_Tokens::get_instance( $user_id )->destroy_all();
		}
		wp_clear_auth_cookie();
		wp_set_current_user( 0 );

		$this->maybe_redirect_as_guest();
	}

	/**
	 * Re-issue GET navigations cleanly so hooks earlier than template_redirect render guest state.
	 */
	private function maybe_redirect_as_guest() {
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( (string) $_SERVER['REQUEST_METHOD'] ) : 'GET';
		if ( 'GET' === $method && isset( $_SERVER['REQUEST_URI'] ) ) {
			$current = home_url( wp_unslash( $_SERVER['REQUEST_URI'] ) );
			$safe    = wp_validate_redirect( $current, home_url( '/' ) );
			wp_safe_redirect( $safe );
			exit;
		}
	}

	/**
	 * Whether the current request is a browser prefetch or non-document subresource request.
	 *
	 * @return bool
	 */
	private function is_prefetch_request() {
		$headers = [
			$_SERVER['HTTP_SEC_PURPOSE'] ?? '',
			$_SERVER['HTTP_PURPOSE'] ?? '',
			$_SERVER['HTTP_X_PURPOSE'] ?? '',
			$_SERVER['HTTP_X_MOZ'] ?? '',
		];
		foreach ( $headers as $val ) {
			if ( is_string( $val ) && ( false !== stripos( $val, 'prefetch' ) || false !== stripos( $val, 'preview' ) ) ) {
				return true;
			}
		}
		$fetch_dest = isset( $_SERVER['HTTP_SEC_FETCH_DEST'] ) ? strtolower( (string) $_SERVER['HTTP_SEC_FETCH_DEST'] ) : '';
		if ( '' !== $fetch_dest && 'document' !== $fetch_dest ) {
			return true;
		}
		return false;
	}

	/**
	 * Whether the current request targets the active create-password or magic-link confirm screen.
	 *
	 * @return bool
	 */
	private function is_register_pending_flow_request() {
		if ( ! is_page( 'register' ) ) {
			return false;
		}
		return isset( $_GET[ Damena_Magic_Link::QUERY_CREATE_PASSWORD ] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			|| isset( $_GET[ Damena_Magic_Link::QUERY_CONFIRM ] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * Whether the current request is inside Elementor or WordPress preview.
	 *
	 * @return bool
	 */
	private function is_editor_or_preview() {
		if ( isset( $_GET['preview'] ) || isset( $_GET['elementor-preview'] ) || is_preview() || is_customize_preview() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return true;
		}
		if ( did_action( 'elementor/loaded' ) && class_exists( '\\Elementor\\Plugin' ) ) {
			$el = \Elementor\Plugin::$instance;
			if ( isset( $el->editor ) && method_exists( $el->editor, 'is_edit_mode' ) && $el->editor->is_edit_mode() ) {
				return true;
			}
			if ( isset( $el->preview ) && method_exists( $el->preview, 'is_preview_mode' ) && $el->preview->is_preview_mode() ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Set the password for a pending buyer (POST) and finish the flow.
	 */
	private function handle_set_password() {
		require_once DAMENA_EWE_PATH . 'includes/accounts/class-damena-magic-link.php';

		$back = add_query_arg( Damena_Magic_Link::QUERY_CREATE_PASSWORD, '1', home_url( '/register/' ) );

		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( $back );
			exit;
		}

		$user_id = get_current_user_id();
		if ( ! Damena_Magic_Link::is_pending( $user_id ) ) {
			wp_safe_redirect( home_url( '/my-account/' ) );
			exit;
		}

		if ( Damena_Magic_Link::instance()->purge_if_expired( $user_id ) ) {
			wp_safe_redirect( add_query_arg( 'damena_pw_state', 'expired', $back ) );
			exit;
		}

		$nonce = isset( $_POST['_damena_pw_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_damena_pw_nonce'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! wp_verify_nonce( $nonce, 'damena_set_password' ) ) {
			wp_safe_redirect( add_query_arg( 'damena_pw_error', 'nonce', $back ) );
			exit;
		}

		$password = isset( $_POST['new_password'] ) ? (string) wp_unslash( $_POST['new_password'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$confirm  = isset( $_POST['confirm_password'] ) ? (string) wp_unslash( $_POST['confirm_password'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		$min_length = 8;
		$post_id    = isset( $_POST['damena_post_id'] ) ? absint( $_POST['damena_post_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$widget_id  = isset( $_POST['damena_widget_id'] ) ? sanitize_text_field( wp_unslash( $_POST['damena_widget_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$queried_id = isset( $_POST['damena_queried_id'] ) ? absint( $_POST['damena_queried_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$settings   = $this->resolve_widget_settings( $post_id, $widget_id, $queried_id );
		if ( is_array( $settings ) ) {
			$min_length = max( 8, absint( $settings['min_password_length'] ?? 8 ) );
		}

		if ( mb_strlen( $password, 'UTF-8' ) < $min_length ) {
			wp_safe_redirect( add_query_arg( 'damena_pw_error', 'short_password', $back ) );
			exit;
		}

		if ( $password !== $confirm ) {
			wp_safe_redirect( add_query_arg( 'damena_pw_error', 'password_mismatch', $back ) );
			exit;
		}

		$target = Damena_Magic_Link::get_stored_redirect( $user_id );

		wp_set_password( $password, $user_id );
		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id, true );

		Damena_Magic_Link::instance()->complete( $user_id );

		do_action( 'damena_register_form/password_created', $user_id );

		wp_safe_redirect( '' !== $target ? $target : home_url( '/products/' ) );
		exit;
	}

	/**
	 * Resolve redirect destination from Additional Options (matching Login widget).
	 *
	 * @param array $settings Widget settings.
	 * @return string Validated same-origin URL, or empty string when disabled.
	 */
	private function resolve_redirect_url( array $settings ) {
		if ( 'yes' !== ( $settings['redirect_after_register'] ?? 'yes' ) ) {
			return '';
		}

		$raw_redirect = '';
		if ( isset( $_POST['redirect_to'] ) ) {
			$raw_redirect = sanitize_text_field( wp_unslash( $_POST['redirect_to'] ) );
		} elseif ( isset( $_GET['redirect_to'] ) ) {
			$raw_redirect = sanitize_text_field( wp_unslash( $_GET['redirect_to'] ) );
		}
		if ( '' !== $raw_redirect && class_exists( '\\Damena_Elementor_Widgets\\Accounts\\Damena_Buyer_Accounts' ) ) {
			$safe_req = Damena_Buyer_Accounts::sanitize_safe_frontend_redirect( $raw_redirect );
			if ( '' !== $safe_req ) {
				return $safe_req;
			}
		}

		$default_target = home_url( '/products/' );
		$raw_url        = isset( $settings['redirect_url']['url'] ) ? trim( (string) $settings['redirect_url']['url'] ) : '';

		if ( '' === $raw_url ) {
			return $default_target;
		}

		if ( 0 === strpos( $raw_url, '/' ) && 0 !== strpos( $raw_url, '//' ) ) {
			$candidate = home_url( $raw_url );
		} else {
			$candidate = esc_url_raw( $raw_url );
		}

		return wp_validate_redirect( $candidate, $default_target );
	}

	/**
	 * Resolve user-facing message from Custom Messages overrides or defaults.
	 *
	 * @param string $code       Message key.
	 * @param array  $settings   Widget settings.
	 * @param int    $min_length Minimum password length for formatting.
	 * @return string
	 */
	public function get_configured_message( $code, array $settings, $min_length = 8 ) {
		$defaults = self::get_default_messages();
		$base     = $defaults[ $code ] ?? $defaults['failed'];

		if ( 'yes' === ( $settings['custom_messages'] ?? '' ) ) {
			$custom_key = 'msg_' . $code;
			if ( ! empty( $settings[ $custom_key ] ) && is_string( $settings[ $custom_key ] ) ) {
				$base = $settings[ $custom_key ];
			}
		}

		if ( 'short_password' === $code && false !== strpos( $base, '%d' ) ) {
			return sprintf( $base, (int) $min_length );
		}

		return $base;
	}

	/**
	 * Send confirmation email to the newly registered buyer.
	 *
	 * @param \WP_User $user     Newly created user.
	 * @param array    $settings Widget settings.
	 * @return bool
	 */
	private function send_confirmation_email( \WP_User $user, array $settings ) {
		$content_type = ( 'plain' === ( $settings['confirmation_email_content_type'] ?? 'html' ) ) ? 'plain' : 'html';
		$body         = 'plain' === $content_type
			? (string) ( $settings['confirmation_email_plain'] ?? '' )
			: (string) ( $settings['confirmation_email_html'] ?? '' );

		if ( '' === trim( $body ) ) {
			$body = 'plain' === $content_type
				? self::get_default_confirmation_email_plain()
				: self::get_default_confirmation_email_html();
		}

		$subject = ! empty( $settings['confirmation_email_subject'] )
			? (string) $settings['confirmation_email_subject']
			: __( 'Welcome to Damena Seafood: Your Buyer Account Is Ready', 'custom-damena-elementor-plugin' );

		return $this->send_configured_email(
			[
				'to'           => $user->user_email,
				'subject'      => $subject,
				'body'         => $body,
				'content_type' => $content_type,
				'from_name'    => (string) ( $settings['confirmation_email_from_name'] ?? get_bloginfo( 'name' ) ),
				'from_email'   => (string) ( $settings['confirmation_email_from'] ?? self::get_default_from_email() ),
				'reply_to'     => (string) ( $settings['confirmation_email_reply_to'] ?? self::get_default_from_email() ),
				'cc'           => (string) ( $settings['confirmation_email_cc'] ?? '' ),
				'bcc'          => (string) ( $settings['confirmation_email_bcc'] ?? '' ),
			],
			$user,
			$settings
		);
	}

	/**
	 * Send optional admin notification email after registration.
	 *
	 * @param \WP_User $user     Newly created user.
	 * @param array    $settings Widget settings.
	 * @return bool
	 */
	private function send_admin_notification( \WP_User $user, array $settings ) {
		$to = ! empty( $settings['admin_email_to'] )
			? (string) $settings['admin_email_to']
			: (string) get_option( 'admin_email' );

		$content_type = ( 'plain' === ( $settings['admin_email_content_type'] ?? 'html' ) ) ? 'plain' : 'html';
		$body         = 'plain' === $content_type
			? (string) ( $settings['admin_email_plain'] ?? '' )
			: (string) ( $settings['admin_email_html'] ?? '' );

		if ( '' === trim( $body ) ) {
			$body = 'plain' === $content_type
				? "New buyer registration on {site_name}\nEmail: {email}\nUsername: {username}\nRegistered: {date} {time}"
				: self::get_default_admin_email_html();
		}

		$subject = ! empty( $settings['admin_email_subject'] )
			? (string) $settings['admin_email_subject']
			: __( 'New Buyer Account Registration: {email}', 'custom-damena-elementor-plugin' );

		return $this->send_configured_email(
			[
				'to'           => $to,
				'subject'      => $subject,
				'body'         => $body,
				'content_type' => $content_type,
				'from_name'    => (string) ( $settings['confirmation_email_from_name'] ?? get_bloginfo( 'name' ) ),
				'from_email'   => (string) ( $settings['confirmation_email_from'] ?? self::get_default_from_email() ),
				'reply_to'     => $user->user_email,
				'cc'           => '',
				'bcc'          => '',
			],
			$user,
			$settings
		);
	}

	/**
	 * Shared email builder and dispatcher with header sanitization and token replacement.
	 *
	 * @param array    $config   Email configuration.
	 * @param \WP_User $user     Registered user.
	 * @param array    $settings Widget settings.
	 * @return bool
	 */
	private function send_configured_email( array $config, \WP_User $user, array $settings, array $extra = [] ) {
		$recipients = $this->parse_email_list( $config['to'] );
		if ( empty( $recipients ) ) {
			return false;
		}

		$is_html = ( 'html' === $config['content_type'] );

		$subject = $this->replace_placeholders( $config['subject'], $user, $settings, false, $extra );
		$subject = $this->sanitize_header_value( wp_strip_all_tags( $subject ) );

		$body = $this->replace_placeholders( $config['body'], $user, $settings, $is_html, $extra );
		if ( $is_html ) {
			$body = str_replace( [ "\r\n", "\r" ], "\n", $body );
		} else {
			$body = wp_strip_all_tags( $body );
		}

		$from_name = $this->sanitize_header_value(
			$this->replace_placeholders( $config['from_name'], $user, $settings, false, $extra )
		);
		$from_name = str_replace( [ '<', '>', '"' ], '', $from_name );
		if ( '' === $from_name ) {
			$from_name = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		}

		$from_email = sanitize_email( $this->sanitize_header_value( $config['from_email'] ) );
		if ( ! is_email( $from_email ) ) {
			$from_email = self::get_default_from_email();
		}

		$headers = [];
		if ( is_email( $from_email ) ) {
			$headers[] = sprintf( 'From: %s <%s>', $from_name, $from_email );
		}

		$reply_to = sanitize_email( $this->sanitize_header_value( $config['reply_to'] ) );
		if ( is_email( $reply_to ) ) {
			$headers[] = sprintf( 'Reply-To: %s', $reply_to );
		}

		if ( $is_html ) {
			$headers[] = 'Content-Type: text/html; charset=UTF-8';
		} else {
			$headers[] = 'Content-Type: text/plain; charset=UTF-8';
		}

		foreach ( $this->parse_email_list( $config['cc'] ) as $cc ) {
			$headers[] = 'Cc: ' . $cc;
		}
		foreach ( $this->parse_email_list( $config['bcc'] ) as $bcc ) {
			$headers[] = 'Bcc: ' . $bcc;
		}

		$sent = wp_mail( $recipients, $subject, $body, $headers );

		if ( ! $sent ) {
			error_log(
				sprintf(
					'[Damena Register Form] wp_mail() failed for recipient %s.',
					implode( ', ', $recipients )
				)
			);
		}

		return (bool) $sent;
	}

	/**
	 * Replace supported placeholders in a single pass with context-appropriate escaping.
	 *
	 * @param string   $template Raw template content.
	 * @param \WP_User $user     Newly created user.
	 * @param array    $settings Widget settings.
	 * @param bool     $is_html  Whether HTML escaping applies.
	 * @return string
	 */
	private function replace_placeholders( $template, \WP_User $user, array $settings, $is_html, array $extra = [] ) {
		$site_name = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$logo_url  = $this->resolve_logo_url( $settings );

		$escape_text = function ( $value ) use ( $is_html ) {
			return $is_html ? esc_html( (string) $value ) : (string) $value;
		};
		$escape_url = function ( $value ) use ( $is_html ) {
			return $is_html ? esc_url( (string) $value ) : esc_url_raw( (string) $value );
		};

		if ( $is_html ) {
			if ( '' !== $logo_url ) {
				$logo_html = '<img src="' . esc_url( $logo_url ) . '" alt="' . esc_attr( $site_name ) . '" width="220" style="display:block;margin:0 auto;max-width:220px;width:100%;height:auto;border:0;" />';
			} else {
				$logo_html = '<span style="display:inline-block;font-size:18px;font-weight:700;letter-spacing:1.2px;text-transform:uppercase;color:#FFFFFF;">' . esc_html( $site_name ) . '</span>';
			}
		} else {
			$logo_html = $site_name;
		}

		$replacements = [
			'{email}'              => $escape_text( $user->user_email ),
			'[field id="email"]'   => $escape_text( $user->user_email ),
			'[email]'              => $escape_text( $user->user_email ),
			'{username}'           => $escape_text( $user->user_login ),
			'[username]'           => $escape_text( $user->user_login ),
			'{site_name}'          => $escape_text( $site_name ),
			'{year}'               => $escape_text( wp_date( 'Y' ) ),
			'{date}'               => $escape_text( wp_date( get_option( 'date_format' ) ) ),
			'{time}'               => $escape_text( wp_date( get_option( 'time_format' ) ) ),
			'{site_url}'           => $escape_url( home_url( '/' ) ),
			'{catalogue_url}'      => $escape_url( home_url( '/products/' ) ),
			'{account_url}'        => $escape_url( home_url( '/my-account/' ) ),
			'{login_url}'          => $escape_url( home_url( '/login/' ) ),
			'{reset_password_url}' => $escape_url( home_url( '/reset-password/' ) ),
			'{logo_url}'           => $escape_url( $logo_url ),
			'{logo_html}'          => $logo_html,
			'{first_name}'         => $escape_text( $user->first_name ),
			'{last_name}'          => $escape_text( $user->last_name ),
			'{phone}'              => $escape_text( (string) get_user_meta( $user->ID, 'damena_phone', true ) ),
		];

		if ( ! empty( $extra ) ) {
			$replacements = array_merge( $replacements, $extra );
		}

		return strtr( (string) $template, $replacements );
	}

	/**
	 * Resolve optional brand logo URL from widget control or WordPress custom logo.
	 *
	 * @param array $settings Widget settings.
	 * @return string
	 */
	private function resolve_logo_url( array $settings ) {
		$logo = ! empty( $settings['magic_email_logo'] ) ? $settings['magic_email_logo'] : ( $settings['confirmation_email_logo'] ?? [] );

		if ( ! empty( $logo['id'] ) ) {
			$attachment_url = wp_get_attachment_image_url( absint( $logo['id'] ), 'medium' );
			if ( $attachment_url ) {
				return $attachment_url;
			}
		}

		if ( ! empty( $logo['url'] ) ) {
			return (string) $logo['url'];
		}

		$custom_logo_id = get_theme_mod( 'custom_logo' );
		if ( $custom_logo_id ) {
			$custom_logo_url = wp_get_attachment_image_url( absint( $custom_logo_id ), 'medium' );
			if ( $custom_logo_url ) {
				return $custom_logo_url;
			}
		}

		return '';
	}

	/**
	 * Parse comma-separated email addresses and keep only valid emails.
	 *
	 * @param string $raw Comma-separated email list.
	 * @return array<int, string>
	 */
	private function parse_email_list( $raw ) {
		$emails = [];
		foreach ( explode( ',', (string) $raw ) as $part ) {
			$clean = sanitize_email( $this->sanitize_header_value( $part ) );
			if ( $clean && is_email( $clean ) ) {
				$emails[] = $clean;
			}
		}
		return array_values( array_unique( $emails ) );
	}

	/**
	 * Strip CR/LF sequences to guard against email header injection.
	 *
	 * @param string $value Raw header string.
	 * @return string
	 */
	private function sanitize_header_value( $value ) {
		return trim( str_replace( [ "\r", "\n", "\0" ], '', (string) $value ) );
	}

	/**
	 * Look up saved Elementor widget settings server-side by (post_id, widget_id).
	 *
	 * @param int    $post_id    Elementor document post ID containing the widget.
	 * @param string $widget_id  Elementor widget ID.
	 * @param int    $queried_id Optional queried post ID for dynamic tags context.
	 * @return array<string, mixed>|null Null when document or widget cannot be verified.
	 */
	private function resolve_widget_settings( $post_id, $widget_id, $queried_id = 0 ) {
		if ( ! $post_id || '' === $widget_id || ! class_exists( '\Elementor\Plugin' ) ) {
			return null;
		}

		$status = get_post_status( $post_id );
		if ( ! $status ) {
			return null;
		}
		if ( 'publish' !== $status && ! current_user_can( 'edit_post', $post_id ) ) {
			return null;
		}

		$elementor = \Elementor\Plugin::$instance;
		$document  = $elementor->documents->get( $post_id );
		if ( ! $document ) {
			return null;
		}

		$element = $this->find_element_recursive( $document->get_elements_data(), $widget_id );
		if ( empty( $element ) ) {
			return null;
		}

		if ( ! empty( $element['templateID'] ) ) {
			$template_id  = absint( $element['templateID'] );
			$template_doc = $elementor->documents->get( $template_id );
			if ( ! $template_doc ) {
				return null;
			}
			$template_data = $template_doc->get_elements_data();
			if ( empty( $template_data[0] ) ) {
				return null;
			}
			$element = $template_data[0];
		}

		if ( 'widget' !== ( $element['elType'] ?? '' ) || self::WIDGET_NAME !== ( $element['widgetType'] ?? '' ) ) {
			return null;
		}

		// Ensure custom widget types are registered during init/AJAX requests.
		$elementor->widgets_manager->get_widget_types( self::WIDGET_NAME );

		$switched = false;
		if ( $queried_id > 0 && 'publish' === get_post_status( $queried_id ) ) {
			$elementor->db->switch_to_post( $queried_id );
			$switched = true;
		}

		try {
			$widget = $elementor->elements_manager->create_element_instance( $element );
			if ( ! $widget || ! method_exists( $widget, 'get_settings_for_display' ) ) {
				return null;
			}
			return $widget->get_settings_for_display();
		} finally {
			if ( $switched ) {
				$elementor->db->restore_current_post();
			}
		}
	}

	/**
	 * Recursively locate an Elementor element by its ID inside an elements tree.
	 *
	 * @param array  $elements  Elementor elements array.
	 * @param string $target_id Widget/element ID.
	 * @return array<string, mixed>|null
	 */
	private function find_element_recursive( $elements, $target_id ) {
		if ( ! is_array( $elements ) ) {
			return null;
		}

		foreach ( $elements as $element ) {
			if ( isset( $element['id'] ) && $target_id === $element['id'] ) {
				return $element;
			}

			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				$found = $this->find_element_recursive( $element['elements'], $target_id );
				if ( null !== $found ) {
					return $found;
				}
			}
		}

		return null;
	}
}
