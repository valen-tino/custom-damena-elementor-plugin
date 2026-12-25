<?php
namespace Damena_Elementor_Widgets\Accounts;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Damena Buyer Accounts
 *
 * Front-end account system for Damena buyers:
 * - Keeps buyer accounts out of the WordPress admin panel.
 * - Hides the admin bar for non-admins.
 * - Routes every core WordPress auth screen to the branded pages:
 *   failed logins and plain wp-login.php visits return to /login/,
 *   registration to /register/, lost-password and reset-key screens to
 *   /reset-password/.
 * - [damena_register] buyer registration with immediate access: creates a
 *   subscriber, logs the buyer in, and sends them straight to the catalogue.
 * - [damena_account] self-service page: edit details, change password,
 *   delete account (password + typed DELETE confirmation).
 * - [damena_reset_password] branded password reset: request form, and the
 *   new-password form for reset links, using WordPress core functions
 *   (get_password_reset_key, check_password_reset_key, reset_password).
 *
 * The auth links in the header are rendered by the Damena Auth Bar
 * Elementor widget (includes/widgets/class-damena-auth-bar.php).
 */
class Damena_Buyer_Accounts {

	/**
	 * Default sender email address used for wp_mail() account messages.
	 */
	const DEFAULT_MAIL_FROM = 'noreply@damenabali.com';

	/**
	 * Single instance.
	 *
	 * @var Damena_Buyer_Accounts|null
	 */
	private static $instance = null;

	/**
	 * Track whether the scoped styles have been output.
	 *
	 * @var bool
	 */
	private static $styles_printed = false;

	/**
	 * Get Instance.
	 *
	 * @return Damena_Buyer_Accounts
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
		add_action( 'admin_init', [ $this, 'block_buyers_from_wp_admin' ] );
		add_filter( 'show_admin_bar', [ $this, 'filter_admin_bar' ], 20 );
		add_action( 'init', [ $this, 'handle_posts' ], 20 );
		add_action( 'init', [ $this, 'handle_registration' ], 20 );
		add_action( 'init', [ $this, 'handle_reset_password' ], 20 );
		add_shortcode( 'damena_register', [ $this, 'render_register' ] );
		add_shortcode( 'damena_account', [ $this, 'render_account' ] );
		add_shortcode( 'damena_reset_password', [ $this, 'render_reset_password' ] );

		// Route the core WordPress auth screens to the branded pages.
		add_filter( 'register_url', [ $this, 'filter_register_url' ] );
		add_filter( 'lostpassword_url', [ $this, 'filter_lostpassword_url' ], 10, 2 );
		add_action( 'login_form_login', [ $this, 'redirect_core_login' ] );
		add_action( 'login_form_register', [ $this, 'redirect_core_register' ] );
		add_action( 'login_form_lostpassword', [ $this, 'redirect_core_lostpassword' ] );
		add_action( 'login_form_retrievepassword', [ $this, 'redirect_core_lostpassword' ] );
		add_action( 'login_form_rp', [ $this, 'redirect_core_resetpass' ] );
		add_action( 'login_form_resetpass', [ $this, 'redirect_core_resetpass' ] );

		// Login page banners (failed login / password reset feedback).
		add_filter( 'the_content', [ $this, 'print_login_page_banner' ], 99 );

		// Disable full-page caching on dynamic auth & account pages so nonces and guards stay fresh.
		add_action( 'template_redirect', [ $this, 'prevent_auth_page_caching' ], 1 );

		// Logged-in visitors never need /login/ or /reset-password/: send them to
		// their requested destination or /my-account/ instead.
		add_action( 'template_redirect', [ $this, 'redirect_logged_in_from_login' ] );

		// Enhance the /login/ form UX (client validation, Show/Hide password, redirect_to tracking).
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_login_assets' ] );

		// Login outcomes: failed attempts land on the branded login
		// page, buyers skip the dashboard after a successful login.
		add_action( 'wp_login_failed', [ $this, 'redirect_failed_login' ] );
		add_filter( 'login_redirect', [ $this, 'filter_login_redirect' ], 10, 3 );

		// Replace WordPress's default wordpress@<host> sender address with the branded noreply address.
		add_filter( 'wp_mail_from', [ $this, 'filter_default_mail_from' ], 5 );

		// Deprecation admin notice while [damena_register] remains placed on a page.
		if ( is_admin() ) {
			add_action( 'admin_init', [ $this, 'handle_dismiss_register_notice' ] );
			add_action( 'admin_notices', [ $this, 'maybe_print_deprecated_register_notice' ] );
		}
		add_action( 'save_post', [ $this, 'clear_deprecated_register_shortcode_cache' ] );
		add_action( 'deleted_post', [ $this, 'clear_deprecated_register_shortcode_cache' ] );
	}

	/**
	 * Buyers never see the WordPress admin panel. Admins keep full access.
	 * AJAX and REST requests are unaffected.
	 */
	public function block_buyers_from_wp_admin() {
		if ( wp_doing_ajax() ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_safe_redirect( home_url( '/' ) );
			exit;
		}
	}

	/**
	 * No admin bar for buyers.
	 *
	 * @param bool $show
	 * @return bool
	 */
	public function filter_admin_bar( $show ) {
		if ( ! is_user_logged_in() ) {
			return false;
		}
		return current_user_can( 'manage_options' ) ? $show : false;
	}

	/**
	 * Error messages shared by the account forms.
	 *
	 * @return array
	 */
	private function account_error_codes() {
		return [
			'nonce'          => 'Your session timed out. Please try again.',
			'details'        => 'Please provide a display name and a valid email address.',
			'email_used'     => 'That email address is already used by another account.',
			'save_failed'    => 'We could not save your details. Please try again.',
			'wrong_password' => 'Your current password is not correct.',
			'short_password' => 'The new password must be at least 8 characters.',
			'mismatch'       => 'The new passwords do not match.',
			'confirm_word'   => 'Type DELETE in capital letters to confirm.',
			'admin_delete'   => 'Administrator accounts are deleted from the WordPress admin, not here.',
		];
	}

	/**
	 * Handle account form submissions on init, before any output.
	 */
	public function handle_posts() {
		if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) ) {
			return;
		}

		$user = wp_get_current_user();
		if ( ! $user || ! $user->exists() ) {
			return;
		}

		$action = isset( $_POST['damena_action'] ) ? sanitize_key( wp_unslash( $_POST['damena_action'] ) ) : '';
		$map    = array(
			'save_details'   => 'damena_account_save',
			'change_password' => 'damena_account_password',
			'delete_account' => 'damena_account_delete',
		);
		if ( ! isset( $map[ $action ] ) ) {
			return;
		}

		$back = $this->resolve_account_back_url();

		// Honeypot guard: bots filling the hidden field are banned and
		// rejected before any form logic or nonce validation runs.
		if ( ! \Damena_Elementor_Widgets\Security\Damena_Form_Guard::check( 'account' ) ) {
			wp_safe_redirect( add_query_arg( 'damena_error', 'nonce', remove_query_arg( 'damena_saved', $back ) ) );
			exit;
		}

		$nonce = isset( $_POST['_damena_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_damena_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, $map[ $action ] ) ) {
			wp_safe_redirect( add_query_arg( 'damena_error', 'nonce', remove_query_arg( 'damena_saved', $back ) ) );
			exit;
		}

		if ( 'save_details' === $action ) {
			$first   = isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) : '';
			$last    = isset( $_POST['last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['last_name'] ) ) : '';
			$display = isset( $_POST['display_name'] ) ? sanitize_text_field( wp_unslash( $_POST['display_name'] ) ) : '';
			$email   = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';

			if ( ! $display || ! $email || ! is_email( $email ) ) {
				wp_safe_redirect( add_query_arg( 'damena_error', 'details', remove_query_arg( 'damena_saved', $back ) ) );
				exit;
			}
			$existing = email_exists( $email );
			if ( $existing && (int) $existing !== (int) $user->ID ) {
				wp_safe_redirect( add_query_arg( 'damena_error', 'email_used', remove_query_arg( 'damena_saved', $back ) ) );
				exit;
			}

			$result = wp_update_user(
				array(
					'ID'           => $user->ID,
					'first_name'   => $first,
					'last_name'    => $last,
					'display_name' => $display,
					'user_email'   => $email,
				)
			);
			if ( is_wp_error( $result ) ) {
				wp_safe_redirect( add_query_arg( 'damena_error', 'save_failed', remove_query_arg( 'damena_saved', $back ) ) );
				exit;
			}
			wp_safe_redirect( add_query_arg( 'damena_saved', '1', remove_query_arg( 'damena_error', $back ) ) );
			exit;
		}

		if ( 'change_password' === $action ) {
			$current = isset( $_POST['current_password'] ) ? (string) wp_unslash( $_POST['current_password'] ) : '';
			$new     = isset( $_POST['new_password'] ) ? (string) wp_unslash( $_POST['new_password'] ) : '';
			$confirm = isset( $_POST['confirm_password'] ) ? (string) wp_unslash( $_POST['confirm_password'] ) : '';

			if ( ! wp_check_password( $current, $user->user_pass, $user->ID ) ) {
				wp_safe_redirect( add_query_arg( 'damena_error', 'wrong_password', remove_query_arg( 'damena_saved', $back ) ) );
				exit;
			}
			if ( strlen( $new ) < 8 ) {
				wp_safe_redirect( add_query_arg( 'damena_error', 'short_password', remove_query_arg( 'damena_saved', $back ) ) );
				exit;
			}
			if ( $new !== $confirm ) {
				wp_safe_redirect( add_query_arg( 'damena_error', 'mismatch', remove_query_arg( 'damena_saved', $back ) ) );
				exit;
			}

			wp_set_password( $new, $user->ID );
			wp_clear_auth_cookie();
			wp_safe_redirect( add_query_arg( 'damena_pw_changed', '1', home_url( '/login/' ) ) );
			exit;
		}

		if ( 'delete_account' === $action ) {
			$current = isset( $_POST['current_password'] ) ? (string) wp_unslash( $_POST['current_password'] ) : '';
			$confirm = isset( $_POST['confirm_delete'] ) ? sanitize_text_field( wp_unslash( $_POST['confirm_delete'] ) ) : '';

			if ( ! wp_check_password( $current, $user->user_pass, $user->ID ) ) {
				wp_safe_redirect( add_query_arg( 'damena_error', 'wrong_password', remove_query_arg( 'damena_saved', $back ) ) );
				exit;
			}
			if ( 'DELETE' !== $confirm ) {
				wp_safe_redirect( add_query_arg( 'damena_error', 'confirm_word', remove_query_arg( 'damena_saved', $back ) ) );
				exit;
			}
			if ( current_user_can( 'manage_options' ) ) {
				wp_safe_redirect( add_query_arg( 'damena_error', 'admin_delete', remove_query_arg( 'damena_saved', $back ) ) );
				exit;
			}

			$user_id = (int) $user->ID;
			require_once ABSPATH . 'wp-admin/includes/user.php';
			wp_clear_auth_cookie();
			wp_delete_user( $user_id );
			wp_safe_redirect( add_query_arg( 'damena_deleted', '1', home_url( '/login/' ) ) );
			exit;
		}
	}

	/**
	 * Buyer registration error messages.
	 *
	 * @return array
	 */
	private function register_error_codes() {
		return [
			'nonce'          => 'Your session timed out. Please try again.',
			'invalid_email'  => 'Please enter a valid email address.',
			'email_used'     => 'An account with that email already exists. Try logging in instead.',
			'short_password' => 'The password must be at least 8 characters.',
			'failed'         => 'We could not create the account. Please try again.',
		];
	}

	/**
	 * Handle buyer registration on init. Creates a subscriber, logs the
	 * buyer in immediately and sends them straight to the catalogue.
	 */
	public function handle_registration() {
		if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) ) {
			return;
		}
		if ( ! isset( $_POST['damena_register'] ) ) {
			return;
		}

		// Honeypot guard before any registration logic.
		if ( ! \Damena_Elementor_Widgets\Security\Damena_Form_Guard::check( 'register' ) ) {
			wp_safe_redirect( add_query_arg( 'damena_reg_error', 'nonce', wp_get_referer() ? wp_get_referer() : home_url( '/register/' ) ) );
			exit;
		}

		if ( is_user_logged_in() ) {
			wp_safe_redirect( home_url( '/my-account/' ) );
			exit;
		}

		$back  = wp_get_referer() ? wp_get_referer() : home_url( '/register/' );
		$nonce = isset( $_POST['_damena_reg_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_damena_reg_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'damena_register' ) ) {
			wp_safe_redirect( add_query_arg( 'damena_reg_error', 'nonce', $back ) );
			exit;
		}

		$email    = isset( $_POST['reg_email'] ) ? sanitize_email( wp_unslash( $_POST['reg_email'] ) ) : '';
		$password = isset( $_POST['reg_password'] ) ? (string) wp_unslash( $_POST['reg_password'] ) : '';

		if ( ! $email || ! is_email( $email ) ) {
			wp_safe_redirect( add_query_arg( 'damena_reg_error', 'invalid_email', $back ) );
			exit;
		}
		if ( email_exists( $email ) ) {
			wp_safe_redirect( add_query_arg( 'damena_reg_error', 'email_used', $back ) );
			exit;
		}
		if ( strlen( $password ) < 8 ) {
			wp_safe_redirect( add_query_arg( 'damena_reg_error', 'short_password', $back ) );
			exit;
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

		$user_id = wp_create_user( $username, $password, $email );
		if ( is_wp_error( $user_id ) || ! $user_id ) {
			wp_safe_redirect( add_query_arg( 'damena_reg_error', 'failed', $back ) );
			exit;
		}

		$user = new \WP_User( $user_id );
		$user->set_role( 'subscriber' );

		wp_set_auth_cookie( $user_id, true );
		wp_safe_redirect( home_url( '/products/' ) );
		exit;
	}

	/**
	 * Scoped styles shared by both shortcodes. Printed once per page.
	 */
	private function print_styles() {
		if ( self::$styles_printed ) {
			return;
		}
		self::$styles_printed = true;
		?>
		<style>
		.damena-account{font-family:inherit;color:#34495D}
		.damena-account .da-card{background:#FFFFFF;border:1px solid #D8CDB6;border-radius:16px;padding:1.75rem 1.75rem;margin:0 0 1.25rem 0}
		.damena-account .da-title{font-size:1.35rem;line-height:1.25;color:#10273C;margin:0 0 .5rem 0;font-weight:700}
		.damena-account .da-note{font-size:1rem;line-height:1.6;margin:0 0 1rem 0}
		.damena-account .da-who{font-size:.9375rem;color:#10273C;margin:0 0 1.25rem 0}
		.damena-account label{display:block;font-size:.9375rem;font-weight:600;color:#10273C;margin:.875rem 0 .375rem 0}
		.damena-account input{display:block;width:100%;box-sizing:border-box;min-height:44px;font-size:1rem;color:#34495D;background:#FFFFFF;border:1px solid #8C826E;border-radius:8px;padding:.5rem .875rem}
		.damena-account input:focus{border-color:#14415F;outline:2px solid #14415F;outline-offset:0}
		.damena-account .da-pw-wrap{position:relative;display:block;width:100%}
		.damena-account .da-pw-wrap input{padding-inline-end:50px}
		.damena-account .da-pw-wrap .da-pw-toggle{position:absolute;top:50%;inset-inline-end:4px;transform:translateY(-50%);display:inline-flex;align-items:center;justify-content:center;width:44px;height:44px;min-width:44px;min-height:44px;padding:0;margin:0;background:transparent;border:0;border-radius:6px;box-shadow:none;color:#53606E;cursor:pointer;transition:color .2s ease-in,background-color .2s ease-in}
		.damena-account .da-pw-wrap .da-pw-toggle:hover,.damena-account .da-pw-wrap .da-pw-toggle:focus-visible{background-color:#EFE7D6;color:#10273C;box-shadow:none}
		.damena-account .da-pw-wrap .da-pw-toggle:active{background-color:#E5DCC7;color:#10273C}
		.damena-account .da-pw-wrap .da-pw-toggle:focus-visible{outline:2px solid #14415F;outline-offset:2px}
		.damena-account .da-pw-wrap .da-pw-icon{width:18px;height:18px;pointer-events:none}
		.damena-account .da-pw-wrap .da-pw-icon--hide{display:none}
		.damena-account .da-pw-wrap .da-pw-toggle[aria-pressed="true"] .da-pw-icon--show{display:none}
		.damena-account .da-pw-wrap .da-pw-toggle[aria-pressed="true"] .da-pw-icon--hide{display:block}
		@media (pointer:coarse){.damena-account .da-pw-wrap .da-pw-toggle{width:48px;height:48px;min-width:48px;min-height:48px}}
		@media (prefers-reduced-motion:reduce){.damena-account .da-pw-wrap .da-pw-toggle{transition:none}}
		.damena-account .da-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;background-color:#10273C;color:#FFFFFF;font-weight:600;font-size:1rem;border-radius:8px;border:1px solid #10273C;padding:.75rem 1.75rem;margin-top:1rem;cursor:pointer;text-decoration:none;transition:transform .2s ease-in,box-shadow .2s ease-in,background-color .2s ease-in,color .2s ease-in,border-color .2s ease-in}
		.damena-account .da-btn:hover{background-color:#14415F;border-color:#14415F;color:#FFFFFF}
		.damena-account .da-btn:focus-visible{outline:3px solid #14415F;outline-offset:2px}
		.damena-account .da-btn-outline{background-color:#FFFFFF;color:#14415F;border:1px solid #8C826E}
		.damena-account .da-btn-outline:hover{background-color:#EFE7D6;color:#14415F;border-color:#8C826E}
		.damena-account .da-btn-danger{background-color:#870000;border-color:#870000}
		.damena-account .da-btn-danger:hover{background-color:#5c0000;border-color:#5c0000}
		.damena-account .da-banner{border-radius:8px;padding:.875rem 1rem;font-size:.9375rem;margin:0 0 1rem 0}
		.damena-account .da-banner-ok{background:#D4E9D6;color:#2F532E}
		.damena-account .da-banner-err{background:#FFDEDE;color:#870000}
		.damena-account .da-danger{border-color:#870000}
		.damena-account .da-danger .da-title{color:#870000}
		.damena-account .da-actions{display:flex;gap:.75rem;flex-wrap:wrap}
		.damena-account .da-actions .da-btn{margin-top:0}
		.damena-account .da-actions .da-btn-outline{margin-top:0}
		@media (max-width:600px){.damena-account .da-card{padding:1.25rem}}
		</style>
		<script>
		(function(){
			if(window.__damenaAccountPwInit){return;}
			window.__damenaAccountPwInit=true;
			document.addEventListener('click',function(e){
				var btn=e.target&&e.target.closest?e.target.closest('.damena-account .da-pw-toggle'):null;
				if(!btn){return;}
				var wrap=btn.closest('.da-pw-wrap');
				var input=wrap?wrap.querySelector('input'):null;
				if(!input){return;}
				var reveal=input.getAttribute('type')==='password';
				input.setAttribute('type',reveal?'text':'password');
				btn.setAttribute('aria-pressed',reveal?'true':'false');
				btn.setAttribute('aria-label',reveal?(btn.getAttribute('data-hide-label')||'Hide password'):(btn.getAttribute('data-show-label')||'Show password'));
			});
		})();
		</script>
		<?php
	}

	/**
	 * Render a password input with a right-aligned Show/Hide icon button.
	 *
	 * @param string $id           Input element ID.
	 * @param string $name         Input name attribute.
	 * @param string $autocomplete Autocomplete attribute token.
	 * @param int    $minlength    Optional minimum character requirement.
	 * @return string HTML markup.
	 */
	private function render_password_field( $id, $name, $autocomplete, $minlength = 0 ) {
		$min_attr   = $minlength > 0 ? ' minlength="' . esc_attr( (string) (int) $minlength ) . '"' : '';
		$show_label = esc_attr__( 'Show password', 'custom-damena-elementor-plugin' );
		$hide_label = esc_attr__( 'Hide password', 'custom-damena-elementor-plugin' );

		return '<div class="da-pw-wrap">'
			. '<input id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" type="password" required' . $min_attr . ' autocomplete="' . esc_attr( $autocomplete ) . '" data-damena-pw-toggle="1" />'
			. '<button type="button" class="da-pw-toggle" aria-pressed="false" aria-label="' . $show_label . '" data-show-label="' . $show_label . '" data-hide-label="' . $hide_label . '">'
			. '<svg class="da-pw-icon da-pw-icon--show" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
			. '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>'
			. '<circle cx="12" cy="12" r="3"></circle>'
			. '</svg>'
			. '<svg class="da-pw-icon da-pw-icon--hide" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
			. '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path>'
			. '<path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"></path>'
			. '<line x1="1" y1="1" x2="23" y2="23"></line>'
			. '</svg>'
			. '</button>'
			. '</div>';
	}

	/**
	 * [damena_register] render (deprecated temporary fallback).
	 *
	 * @deprecated Use the Damena Register Form Elementor widget (damena-register-form).
	 * @return string
	 */
	public function render_register() {
		// Registration POST handling is wired on init via handle_registration().
		$this->print_styles();

		$codes  = $this->register_error_codes();
		$errkey = isset( $_GET['damena_reg_error'] ) ? sanitize_key( wp_unslash( $_GET['damena_reg_error'] ) ) : '';

		$out = '<div class="damena-account">';

		if ( is_user_logged_in() ) {
			$out .= '<div class="da-card">';
			$out .= '<h2 class="da-title">You are already registered</h2>';
			$out .= '<p class="da-note">You are logged in, so you can head straight to the catalogue.</p>';
			$out .= '<div class="da-actions"><a class="da-btn" href="' . esc_url( home_url( '/products/' ) ) . '">Browse the catalogue</a>';
			$out .= '<a class="da-btn da-btn-outline" href="' . esc_url( home_url( '/my-account/' ) ) . '">Manage your account</a></div>';
			$out .= '</div></div>';
			return $out;
		}

		if ( $errkey && isset( $codes[ $errkey ] ) ) {
			$out .= '<p class="da-banner da-banner-err">' . esc_html( $codes[ $errkey ] ) . '</p>';
		}

		$out .= '<div class="da-card">';
		$out .= '<form method="post">';
		$out .= \Damena_Elementor_Widgets\Security\Damena_Form_Guard::render_fields();
		$out .= wp_nonce_field( 'damena_register', '_damena_reg_nonce', true, false );
		$out .= '<input type="hidden" name="damena_register" value="1" />';
		$out .= '<label for="da_reg_email">' . esc_html__( 'Email', 'custom-damena-elementor-plugin' ) . '</label><input id="da_reg_email" name="reg_email" type="email" required autocomplete="email" />';
		$out .= '<label for="da_reg_password">' . esc_html__( 'Password (at least 8 characters)', 'custom-damena-elementor-plugin' ) . '</label>' . $this->render_password_field( 'da_reg_password', 'reg_password', 'new-password', 8 );
		$out .= '<button class="da-btn" type="submit">' . esc_html__( 'Create account', 'custom-damena-elementor-plugin' ) . '</button>';
		$out .= '</form>';
		$out .= '<p class="da-note" style="margin-top:1rem;margin-bottom:0">' . esc_html__( 'Your account works right away: you are logged in and can explore full product spec sheets, cut guides, and culinary notes immediately.', 'custom-damena-elementor-plugin' ) . '</p>';
		$out .= '</div></div>';
		return $out;
	}

	/**
	 * [damena_account] render.
	 *
	 * @return string
	 */
	public function render_account() {
		$this->print_styles();

		$codes  = $this->account_error_codes();
		$saved  = isset( $_GET['damena_saved'] ) ? '1' === $_GET['damena_saved'] : false;
		$errkey = isset( $_GET['damena_error'] ) ? sanitize_key( wp_unslash( $_GET['damena_error'] ) ) : '';

		$out = '<div class="damena-account">';

		$account_url = $this->get_current_account_url();
		$user        = wp_get_current_user();
		if ( ! $user || ! $user->exists() ) {
			$login_url = add_query_arg( 'redirect_to', $account_url, home_url( '/login/' ) );
			$out      .= '<div class="da-card">';
			$out      .= '<h2 class="da-title">' . esc_html__( 'Manage your account', 'custom-damena-elementor-plugin' ) . '</h2>';
			$out      .= '<p class="da-note">' . esc_html__( 'You need to log in to manage your account.', 'custom-damena-elementor-plugin' ) . '</p>';
			$out      .= '<div class="da-actions"><a class="da-btn" href="' . esc_url( $login_url ) . '">' . esc_html__( 'Log in', 'custom-damena-elementor-plugin' ) . '</a>';
			$out      .= '<a class="da-btn da-btn-outline" href="' . esc_url( home_url( '/register/' ) ) . '">' . esc_html__( 'Create a buyer account', 'custom-damena-elementor-plugin' ) . '</a></div>';
			$out      .= '</div>';
			$out      .= '</div>';
			return $out;
		}

		if ( $saved ) {
			$out .= '<p class="da-banner da-banner-ok">' . esc_html__( 'Your details are saved.', 'custom-damena-elementor-plugin' ) . '</p>';
		}
		if ( $errkey && isset( $codes[ $errkey ] ) ) {
			$out .= '<p class="da-banner da-banner-err">' . esc_html( $codes[ $errkey ] ) . '</p>';
		}

		$out .= '<p class="da-who">' . esc_html__( 'Signed in as', 'custom-damena-elementor-plugin' ) . ' <strong>' . esc_html( $user->user_email ) . '</strong> &middot; <a href="' . esc_url( wp_logout_url( home_url( '/' ) ) ) . '">' . esc_html__( 'Log out', 'custom-damena-elementor-plugin' ) . '</a></p>';

		$first   = get_user_meta( $user->ID, 'first_name', true );
		$last    = get_user_meta( $user->ID, 'last_name', true );
		$display = $user->display_name;

		$out .= '<div class="da-card">';
		$out .= '<h2 class="da-title">' . esc_html__( 'Your details', 'custom-damena-elementor-plugin' ) . '</h2>';
		$out .= '<form method="post">';
		$out .= \Damena_Elementor_Widgets\Security\Damena_Form_Guard::render_fields();
		$out .= wp_nonce_field( 'damena_account_save', '_damena_nonce', true, false );
		$out .= '<input type="hidden" name="damena_action" value="save_details" />';
		$out .= '<input type="hidden" name="_damena_redirect" value="' . esc_attr( $account_url ) . '" />';
		$out .= '<label for="da_first">' . esc_html__( 'First name', 'custom-damena-elementor-plugin' ) . '</label><input id="da_first" name="first_name" type="text" value="' . esc_attr( $first ) . '" />';
		$out .= '<label for="da_last">' . esc_html__( 'Last name', 'custom-damena-elementor-plugin' ) . '</label><input id="da_last" name="last_name" type="text" value="' . esc_attr( $last ) . '" />';
		$out .= '<label for="da_display">' . esc_html__( 'Display name', 'custom-damena-elementor-plugin' ) . '</label><input id="da_display" name="display_name" type="text" required value="' . esc_attr( $display ) . '" />';
		$out .= '<label for="da_email">' . esc_html__( 'Email', 'custom-damena-elementor-plugin' ) . '</label><input id="da_email" name="email" type="email" required value="' . esc_attr( $user->user_email ) . '" />';
		$out .= '<button class="da-btn" type="submit">' . esc_html__( 'Save details', 'custom-damena-elementor-plugin' ) . '</button>';
		$out .= '</form></div>';

		$out .= '<div class="da-card">';
		$out .= '<h2 class="da-title">' . esc_html__( 'Change password', 'custom-damena-elementor-plugin' ) . '</h2>';
		$out .= '<p class="da-note">' . esc_html__( 'After changing your password you will be logged out and can log in with the new password.', 'custom-damena-elementor-plugin' ) . '</p>';
		$out .= '<form method="post">';
		$out .= \Damena_Elementor_Widgets\Security\Damena_Form_Guard::render_fields();
		$out .= wp_nonce_field( 'damena_account_password', '_damena_nonce', true, false );
		$out .= '<input type="hidden" name="damena_action" value="change_password" />';
		$out .= '<input type="hidden" name="_damena_redirect" value="' . esc_attr( $account_url ) . '" />';
		$out .= '<label for="da_current">' . esc_html__( 'Current password', 'custom-damena-elementor-plugin' ) . '</label>' . $this->render_password_field( 'da_current', 'current_password', 'current-password' );
		$out .= '<label for="da_new">' . esc_html__( 'New password (at least 8 characters)', 'custom-damena-elementor-plugin' ) . '</label>' . $this->render_password_field( 'da_new', 'new_password', 'new-password', 8 );
		$out .= '<label for="da_confirm">' . esc_html__( 'Repeat new password', 'custom-damena-elementor-plugin' ) . '</label>' . $this->render_password_field( 'da_confirm', 'confirm_password', 'new-password' );
		$out .= '<button class="da-btn" type="submit">' . esc_html__( 'Change password', 'custom-damena-elementor-plugin' ) . '</button>';
		$out .= '</form></div>';

		$out .= '<div class="da-card da-danger">';
		$out .= '<h2 class="da-title">' . esc_html__( 'Delete account', 'custom-damena-elementor-plugin' ) . '</h2>';
		$out .= '<p class="da-note">' . esc_html__( 'This permanently removes your account and logs you out. There is no way to undo it.', 'custom-damena-elementor-plugin' ) . '</p>';
		$out .= '<form method="post" onsubmit="return this.querySelector(\'[name=confirm_delete]\').value === \'DELETE\' ? true : (alert(\'Type DELETE to confirm.\'), false)">';
		$out .= \Damena_Elementor_Widgets\Security\Damena_Form_Guard::render_fields();
		$out .= wp_nonce_field( 'damena_account_delete', '_damena_nonce', true, false );
		$out .= '<input type="hidden" name="damena_action" value="delete_account" />';
		$out .= '<input type="hidden" name="_damena_redirect" value="' . esc_attr( $account_url ) . '" />';
		$out .= '<label for="da_pw2">' . esc_html__( 'Current password', 'custom-damena-elementor-plugin' ) . '</label>' . $this->render_password_field( 'da_pw2', 'current_password', 'current-password' );
		$out .= '<label for="da_confirm2">' . esc_html__( 'Type DELETE to confirm', 'custom-damena-elementor-plugin' ) . '</label><input id="da_confirm2" name="confirm_delete" type="text" required placeholder="DELETE" />';
		$out .= '<button class="da-btn da-btn-danger" type="submit">' . esc_html__( 'Delete my account', 'custom-damena-elementor-plugin' ) . '</button>';
		$out .= '</form></div>';

		$out .= '</div>';
		return $out;
	}

	/**
	 * Filter the WordPress registration URL: registration always happens
	 * on the branded /register/ page.
	 *
	 * @param string $url Core registration URL.
	 * @return string
	 */
	public function filter_register_url( $url ) {
		return home_url( '/register/' );
	}

	/**
	 * Filter the WordPress lost-password URL: resets always happen on the
	 * branded /reset-password/ page. This rebrands the "Lost your
	 * password?" link inside the Elementor Pro Login widget.
	 *
	 * @param string $url      Core lost-password URL.
	 * @param string $redirect Redirect target requested by the caller.
	 * @return string
	 */
	public function filter_lostpassword_url( $url, $redirect = '' ) {
		return home_url( '/reset-password/' );
	}

	/**
	 * Disable full-page caching on authentication, account, and reset endpoints.
	 */
	public function prevent_auth_page_caching() {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		if ( ! is_page( [ 'login', 'register', 'reset-password', 'my-account' ] ) ) {
			return;
		}
		self::send_no_cache_headers();
	}

	/**
	 * Emit standard no-cache constants and HTTP headers for dynamic flows.
	 */
	public static function send_no_cache_headers() {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		if ( ! headers_sent() ) {
			nocache_headers();
			header( 'X-LiteSpeed-Cache-Control: no-cache' );
		}
	}

	/**
	 * Validate a same-origin frontend redirect URL, excluding auth/admin loops.
	 *
	 * @param string $raw_url Candidate URL or path.
	 * @return string Validated URL or empty string.
	 */
	public static function sanitize_safe_frontend_redirect( $raw_url ) {
		$raw_url = trim( (string) $raw_url );
		if ( '' === $raw_url ) {
			return '';
		}
		if ( 0 === strpos( $raw_url, '/' ) && 0 !== strpos( $raw_url, '//' ) ) {
			$raw_url = home_url( $raw_url );
		}
		$validated = wp_validate_redirect( $raw_url, '' );
		if ( '' === $validated ) {
			return '';
		}
		$path = (string) wp_parse_url( $validated, PHP_URL_PATH );
		$slug = trim( strtolower( $path ), '/' );
		if (
			'' !== $slug && (
				in_array( $slug, [ 'login', 'register', 'reset-password', 'wp-login.php', 'wp-admin' ], true ) ||
				0 === strpos( $slug, 'wp-admin/' ) ||
				false !== strpos( $slug, 'wp-login.php' )
			)
		) {
			return '';
		}
		return $validated;
	}

	/**
	 * Extract and validate a requested redirect_to parameter.
	 *
	 * @return string Validated URL or empty string.
	 */
	private static function extract_safe_requested_redirect() {
		$raw = '';
		if ( isset( $_POST['redirect_to'] ) ) {
			$raw = sanitize_text_field( wp_unslash( $_POST['redirect_to'] ) );
		} elseif ( isset( $_GET['redirect_to'] ) ) {
			$raw = sanitize_text_field( wp_unslash( $_GET['redirect_to'] ) );
		}
		return '' !== $raw ? self::sanitize_safe_frontend_redirect( $raw ) : '';
	}

	/**
	 * Resolve the current page URL for safe POST roundtrips on My Account.
	 *
	 * @return string
	 */
	private function get_current_account_url() {
		$url = get_permalink();
		if ( ! is_string( $url ) || '' === $url ) {
			$url = home_url( '/my-account/' );
		}
		return remove_query_arg( [ 'damena_error', 'damena_saved', 'damena_reset_error', 'damena_reset_sent' ], $url );
	}

	/**
	 * Resolve the return URL for My Account form POSTs without falling back to home.
	 *
	 * @return string
	 */
	private function resolve_account_back_url() {
		$posted = isset( $_POST['_damena_redirect'] ) ? sanitize_text_field( wp_unslash( $_POST['_damena_redirect'] ) ) : '';
		$safe   = '' !== $posted ? self::sanitize_safe_frontend_redirect( $posted ) : '';
		if ( '' !== $safe ) {
			return $safe;
		}
		$referer = wp_get_referer();
		if ( is_string( $referer ) && '' !== $referer ) {
			$safe_ref = self::sanitize_safe_frontend_redirect( $referer );
			if ( '' !== $safe_ref ) {
				return $safe_ref;
			}
		}
		return home_url( '/my-account/' );
	}

	/**
	 * Determine whether the current request is inside Elementor or WP preview.
	 *
	 * @return bool
	 */
	private function is_editor_or_preview() {
		if ( is_preview() || is_customize_preview() ) {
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
	 * Enqueue frontend login enhancements and universal Show/Hide password toggles.
	 */
	public function enqueue_login_assets() {
		if ( is_admin() || $this->is_editor_or_preview() ) {
			return;
		}
		wp_enqueue_style(
			'damena-login-enhance',
			DAMENA_EWE_URL . 'assets/css/damena-login-enhance.css',
			[],
			DAMENA_EWE_VERSION
		);
		wp_enqueue_script(
			'damena-login-enhance',
			DAMENA_EWE_URL . 'assets/js/damena-login-enhance.js',
			[],
			DAMENA_EWE_VERSION,
			true
		);
		wp_localize_script(
			'damena-login-enhance',
			'damenaLoginConfig',
			[
				'isLoginPage' => is_page( 'login' ),
				'messages'    => [
					'emptyBoth'     => __( 'Please enter your email address and password.', 'custom-damena-elementor-plugin' ),
					'emptyUser'     => __( 'Please enter your email address or username.', 'custom-damena-elementor-plugin' ),
					'emptyPassword' => __( 'Please enter your password.', 'custom-damena-elementor-plugin' ),
					'showPassword'  => __( 'Show password', 'custom-damena-elementor-plugin' ),
					'hidePassword'  => __( 'Hide password', 'custom-damena-elementor-plugin' ),
				],
			]
		);
	}

	/**
	 * wp-login.php default screen: no one ever sees the core login form.
	 *
	 * GET visits go to /login/ (or /my-account/ when already signed in).
	 * Empty POST logins (which wp_signon rejects before wp_login_failed)
	 * are intercepted back to /login/?login_error=empty; non-empty POSTs
	 * pass through to core authentication.
	 */
	public function redirect_core_login() {
		$is_post       = isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'];
		$safe_redirect = self::extract_safe_requested_redirect();

		if ( $is_post ) {
			if ( isset( $_POST['log'] ) || isset( $_POST['pwd'] ) || isset( $_POST['wp-submit'] ) ) {
				$log = isset( $_POST['log'] ) ? trim( (string) wp_unslash( $_POST['log'] ) ) : '';
				$pwd = isset( $_POST['pwd'] ) ? (string) wp_unslash( $_POST['pwd'] ) : '';
				if ( '' === $log || '' === $pwd ) {
					$target = add_query_arg( 'login_error', 'empty', home_url( '/login/' ) );
					if ( '' !== $safe_redirect ) {
						$target = add_query_arg( 'redirect_to', $safe_redirect, $target );
					}
					wp_safe_redirect( $target );
					exit;
				}
			}
			return;
		}

		// Core sends visitors here with checkemail=confirm after a
		// lost-password request: keep the feedback, rebranded.
		if ( isset( $_GET['checkemail'] ) ) {
			wp_safe_redirect( add_query_arg( 'damena_reset_sent', '1', home_url( '/reset-password/' ) ) );
			exit;
		}

		if ( is_user_logged_in() ) {
			wp_safe_redirect( '' !== $safe_redirect ? $safe_redirect : home_url( '/my-account/' ) );
			exit;
		}

		$login_target = home_url( '/login/' );
		if ( '' !== $safe_redirect ) {
			$login_target = add_query_arg( 'redirect_to', $safe_redirect, $login_target );
		}
		wp_safe_redirect( $login_target );
		exit;
	}

	/**
	 * Replace WordPress's default wordpress@<host> sender address for wp_mail().
	 *
	 * Leaves explicit From headers (widget settings, PRO Elements forms) and
	 * higher-priority SMTP plugin overrides untouched.
	 *
	 * @param string $from_email Candidate sender email address.
	 * @return string
	 */
	public function filter_default_mail_from( $from_email ) {
		if ( is_string( $from_email ) && 0 === stripos( trim( $from_email ), 'wordpress@' ) ) {
			return self::DEFAULT_MAIL_FROM;
		}
		return $from_email;
	}

	/**
	 * Failed login (wrong email or password) on the wp-login.php form:
	 * back to the branded login page with the error banner. AJAX,
	 * REST and XML-RPC flows handle their own errors and are left
	 * alone, and in-page logins (their own error handling) too.
	 *
	 * @param string $username Username or email that failed.
	 */
	public function redirect_failed_login( $username ) {
		if ( wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) ) {
			return;
		}

		$request = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		if ( false === strpos( $request, 'wp-login.php' ) ) {
			return;
		}

		$target        = add_query_arg( 'login_error', 'invalid', home_url( '/login/' ) );
		$safe_redirect = self::extract_safe_requested_redirect();
		if ( '' !== $safe_redirect ) {
			$target = add_query_arg( 'redirect_to', $safe_redirect, $target );
		}
		wp_safe_redirect( $target );
		exit;
	}

	/**
	 * After a successful login buyers head to their safe requested destination
	 * (such as a gated product spec sheet) or the product catalogue.
	 *
	 * @param string                   $redirect_to           Default destination.
	 * @param string                   $requested_redirect_to Requested destination.
	 * @param \WP_User|\WP_Error|mixed $user                  The user who just signed in.
	 * @return string
	 */
	public function filter_login_redirect( $redirect_to, $requested_redirect_to, $user ) {
		if ( $user instanceof \WP_User && $user->exists() && ! $user->has_cap( 'manage_options' ) ) {
			$safe_req = '' !== (string) $requested_redirect_to ? self::sanitize_safe_frontend_redirect( (string) $requested_redirect_to ) : '';
			return '' !== $safe_req ? $safe_req : home_url( '/products/' );
		}
		return $redirect_to;
	}

	/**
	 * wp-login.php?action=register: forward to the branded register page.
	 */
	public function redirect_core_register() {
		wp_safe_redirect( home_url( '/register/' ) );
		exit;
	}

	/**
	 * wp-login.php?action=lostpassword / retrievepassword: forward to the
	 * branded reset page.
	 */
	public function redirect_core_lostpassword() {
		wp_safe_redirect( home_url( '/reset-password/' ) );
		exit;
	}

	/**
	 * wp-login.php?action=rp / resetpass: forward to the branded reset
	 * page, carrying the key and login so emailed links keep working.
	 */
	public function redirect_core_resetpass() {
		$args = [];
		if ( isset( $_GET['key'] ) ) {
			$args['key'] = sanitize_text_field( wp_unslash( $_GET['key'] ) );
		}
		if ( isset( $_GET['login'] ) ) {
			$args['login'] = rawurlencode( sanitize_user( wp_unslash( $_GET['login'] ) ) );
		}
		if ( ! empty( $args ) ) {
			$args['action'] = 'rp';
		}
		wp_safe_redirect( add_query_arg( $args, home_url( '/reset-password/' ) ) );
		exit;
	}

	/**
	 * Logged-in visitors opening /login/ or /reset-password/ are redirected
	 * to their safe requested destination or /my-account/. Elementor editor
	 * previews are excluded so pages stay editable while signed in.
	 */
	public function redirect_logged_in_from_login() {
		if ( isset( $_GET['preview'] ) || isset( $_GET['elementor-preview'] ) || $this->is_editor_or_preview() ) {
			return;
		}

		if ( ! is_user_logged_in() ) {
			return;
		}

		if ( is_page( 'login' ) ) {
			$safe_redirect = self::extract_safe_requested_redirect();
			wp_safe_redirect( '' !== $safe_redirect ? $safe_redirect : home_url( '/my-account/' ) );
			exit;
		}

		if ( is_page( 'reset-password' ) ) {
			wp_safe_redirect( home_url( '/my-account/' ) );
			exit;
		}
	}

	/**
	 * Reset password error messages.
	 *
	 * @return array
	 */
	private function reset_error_codes() {
		return [
			'nonce'          => 'Your session timed out. Please try again.',
			'invalid_email'  => 'Please enter a valid email address.',
			'invalidkey'     => 'That reset link is invalid or has expired. Request a new one below.',
			'short_password' => 'The new password must be at least 8 characters.',
			'mismatch'       => 'The new passwords do not match.',
		];
	}

	/**
	 * Handle password reset submissions on init, before any output.
	 * Two actions: request a reset link, and confirm a reset with the key.
	 */
	public function handle_reset_password() {
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '';
		if ( 'POST' !== $method ) {
			return;
		}

		// Step 2: set a new password with the emailed key.
		if ( isset( $_POST['damena_reset_confirm'] ) ) {
			$back = home_url( '/reset-password/' );

			// Honeypot guard before the reset key is validated.
			if ( ! \Damena_Elementor_Widgets\Security\Damena_Form_Guard::check( 'reset_confirm' ) ) {
				wp_safe_redirect( add_query_arg( 'damena_reset_error', 'nonce', $back ) );
				exit;
			}

			$nonce = isset( $_POST['_damena_reset_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_damena_reset_nonce'] ) ) : '';
			if ( ! wp_verify_nonce( $nonce, 'damena_reset_confirm' ) ) {
				wp_safe_redirect( add_query_arg( 'damena_reset_error', 'nonce', $back ) );
				exit;
			}

			$key   = isset( $_POST['rp_key'] ) ? sanitize_text_field( wp_unslash( $_POST['rp_key'] ) ) : '';
			$login = isset( $_POST['rp_login'] ) ? sanitize_user( wp_unslash( $_POST['rp_login'] ) ) : '';
			$pass1 = isset( $_POST['new_password'] ) ? (string) wp_unslash( $_POST['new_password'] ) : '';
			$pass2 = isset( $_POST['confirm_password'] ) ? (string) wp_unslash( $_POST['confirm_password'] ) : '';

			$user = check_password_reset_key( $key, $login );
			if ( is_wp_error( $user ) ) {
				wp_safe_redirect( add_query_arg( 'damena_reset_error', 'invalidkey', $back ) );
				exit;
			}

			if ( strlen( $pass1 ) < 8 ) {
				wp_safe_redirect( add_query_arg( 'damena_reset_error', 'short_password', $back ) );
				exit;
			}
			if ( $pass1 !== $pass2 ) {
				wp_safe_redirect( add_query_arg( 'damena_reset_error', 'mismatch', $back ) );
				exit;
			}

			reset_password( $user, $pass1 );
			wp_safe_redirect( add_query_arg( 'damena_pw_reset', '1', home_url( '/login/' ) ) );
			exit;
		}

		// Step 1: request a reset link.
		if ( isset( $_POST['damena_reset_request'] ) ) {
			$raw_back = wp_get_referer();
			$back     = $raw_back ? wp_validate_redirect( $raw_back, home_url( '/reset-password/' ) ) : home_url( '/reset-password/' );
			$back     = remove_query_arg( [ 'damena_reset_error', 'damena_reset_sent', 'action', 'key', 'login' ], $back );

			// Honeypot guard before the account lookup.
			if ( ! \Damena_Elementor_Widgets\Security\Damena_Form_Guard::check( 'reset_request' ) ) {
				wp_safe_redirect( add_query_arg( 'damena_reset_error', 'nonce', $back ) );
				exit;
			}

			$nonce = isset( $_POST['_damena_reset_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_damena_reset_nonce'] ) ) : '';
			if ( ! wp_verify_nonce( $nonce, 'damena_reset_request' ) ) {
				wp_safe_redirect( add_query_arg( 'damena_reset_error', 'nonce', $back ) );
				exit;
			}

			$raw_email = ( isset( $_POST['reset_email'] ) && is_string( $_POST['reset_email'] ) ) ? trim( (string) wp_unslash( $_POST['reset_email'] ) ) : '';
			$email     = sanitize_email( $raw_email );
			if ( '' === $raw_email || ! is_email( $raw_email ) || strtolower( $email ) !== strtolower( $raw_email ) ) {
				wp_safe_redirect( add_query_arg( 'damena_reset_error', 'invalid_email', $back ) );
				exit;
			}

			$sent_redirect = add_query_arg( 'damena_reset_sent', '1', $back );

			// Anti-enumeration: never generate a key or send mail when no eligible user/email
			// exists (including unfinished magic-link accounts); always return the neutral notice.
			$user = get_user_by( 'email', $email );
			if (
				! ( $user instanceof \WP_User )
				|| ! $user->exists()
				|| empty( $user->user_email )
				|| ! is_email( $user->user_email )
				|| empty( $user->user_login )
				|| ( is_multisite() && ! is_user_member_of_blog( $user->ID ) )
			) {
				wp_safe_redirect( $sent_redirect );
				exit;
			}

			if ( ! class_exists( Damena_Magic_Link::class ) && file_exists( __DIR__ . '/class-damena-magic-link.php' ) ) {
				require_once __DIR__ . '/class-damena-magic-link.php';
			}
			if ( class_exists( Damena_Magic_Link::class ) && Damena_Magic_Link::is_pending( $user->ID ) ) {
				wp_safe_redirect( $sent_redirect );
				exit;
			}

			$key = get_password_reset_key( $user );
			if ( is_wp_error( $key ) ) {
				error_log(
					sprintf(
						'[Damena Buyer Accounts] get_password_reset_key() failed for user ID %d (%s).',
						(int) $user->ID,
						$key->get_error_code()
					)
				);
				wp_safe_redirect( $sent_redirect );
				exit;
			}

			$reset_url = add_query_arg(
				[
					'action' => 'rp',
					'key'    => $key,
					'login'  => rawurlencode( $user->user_login ),
				],
				home_url( '/reset-password/' )
			);

			$site      = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
			$from_name = trim( str_replace( [ "\r", "\n", "\0", '<', '>', '"' ], '', $site ) );
			if ( '' === $from_name ) {
				$from_name = 'Damena';
			}
			$headers = [
				sprintf( 'From: %s <%s>', $from_name, self::DEFAULT_MAIL_FROM ),
				'Content-Type: text/plain; charset=UTF-8',
			];
			$body = "Someone requested a password reset for your account at {$site}.\n\n"
				. "To set a new password, open this link:\n{$reset_url}\n\n"
				. "The link expires in 24 hours. If you did not request this, you can ignore this email and your password stays unchanged.\n\n"
				. $site;
			$sent = wp_mail( $user->user_email, "Password reset request for {$site}", $body, $headers );

			if ( ! $sent ) {
				error_log(
					sprintf(
						'[Damena Buyer Accounts] Password reset wp_mail() failed for user ID %d.',
						(int) $user->ID
					)
				);
			}

			wp_safe_redirect( $sent_redirect );
			exit;
		}
	}

	/**
	 * [damena_reset_password] render: request form, or the new-password
	 * form when a valid reset key is present in the URL.
	 *
	 * @return string
	 */
	public function render_reset_password() {
		$this->print_styles();

		$codes  = $this->reset_error_codes();
		$out    = '<div class="damena-account">';

		$sent    = isset( $_GET['damena_reset_sent'] ) ? '1' === $_GET['damena_reset_sent'] : false;
		$errkey  = isset( $_GET['damena_reset_error'] ) ? sanitize_key( wp_unslash( $_GET['damena_reset_error'] ) ) : '';

		// Confirm state: ?action=rp&key=...&login=...
		$has_key   = isset( $_GET['action'], $_GET['key'], $_GET['login'] ) && 'rp' === $_GET['action'];
		$reset_user = null;

		if ( $has_key ) {
			$key   = sanitize_text_field( wp_unslash( $_GET['key'] ) );
			$login = sanitize_user( wp_unslash( $_GET['login'] ) );
			$reset_user = check_password_reset_key( $key, $login );

			if ( ! is_wp_error( $reset_user ) ) {
				$out .= '<div class="da-card">';
				$out .= '<h2 class="da-title">' . esc_html__( 'Set a new password', 'custom-damena-elementor-plugin' ) . '</h2>';
				$out .= '<p class="da-note">' . esc_html__( 'Choose a new password for your account. After saving, you can log in with it.', 'custom-damena-elementor-plugin' ) . '</p>';
				$out .= '<form method="post">';
				$out .= \Damena_Elementor_Widgets\Security\Damena_Form_Guard::render_fields();
				$out .= wp_nonce_field( 'damena_reset_confirm', '_damena_reset_nonce', true, false );
				$out .= '<input type="hidden" name="damena_reset_confirm" value="1" />';
				$out .= '<input type="hidden" name="rp_key" value="' . esc_attr( $key ) . '" />';
				$out .= '<input type="hidden" name="rp_login" value="' . esc_attr( $login ) . '" />';
				$out .= '<label for="da_rp_new">' . esc_html__( 'New password (at least 8 characters)', 'custom-damena-elementor-plugin' ) . '</label>' . $this->render_password_field( 'da_rp_new', 'new_password', 'new-password', 8 );
				$out .= '<label for="da_rp_confirm">' . esc_html__( 'Repeat new password', 'custom-damena-elementor-plugin' ) . '</label>' . $this->render_password_field( 'da_rp_confirm', 'confirm_password', 'new-password' );
				$out .= '<button class="da-btn" type="submit">' . esc_html__( 'Save new password', 'custom-damena-elementor-plugin' ) . '</button>';
				$out .= '</form></div>';
				$out .= '</div>';
				return $out;
			}
		}

		// Request state (or a failed/expired key falls back to it).
		$out .= '<div class="da-card">';

		if ( $has_key ) {
			$out .= '<p class="da-banner da-banner-err">' . esc_html( $codes['invalidkey'] ) . '</p>';
		}
		if ( $sent ) {
			$out .= '<p class="da-banner da-banner-ok">' . esc_html__( 'If that email matches an account, the reset link has been sent. Check your inbox (and the spam folder).', 'custom-damena-elementor-plugin' ) . '</p>';
		}
		if ( $errkey && isset( $codes[ $errkey ] ) ) {
			$out .= '<p class="da-banner da-banner-err">' . esc_html( $codes[ $errkey ] ) . '</p>';
		}

		$out .= '<form method="post">';
		$out .= \Damena_Elementor_Widgets\Security\Damena_Form_Guard::render_fields();
		$out .= wp_nonce_field( 'damena_reset_request', '_damena_reset_nonce', true, false );
		$out .= '<input type="hidden" name="damena_reset_request" value="1" />';
		$out .= '<label for="da_reset_email">' . esc_html__( 'Account email', 'custom-damena-elementor-plugin' ) . '</label><input id="da_reset_email" name="reset_email" type="email" required autocomplete="email" />';
		$out .= '<button class="da-btn" type="submit">' . esc_html__( 'Send reset link', 'custom-damena-elementor-plugin' ) . '</button>';
		$out .= '</form>';
		$out .= '<p class="da-note" style="margin-top:1rem;margin-bottom:0">' . esc_html__( 'Remembered it after all?', 'custom-damena-elementor-plugin' ) . ' <a href="' . esc_url( home_url( '/login/' ) ) . '">' . esc_html__( 'Log in', 'custom-damena-elementor-plugin' ) . '</a></p>';
		$out .= '</div>';
		$out .= '</div>';
		return $out;
	}

	/**
	 * Login page banner: failed-login feedback and password-reset
	 * confirmation, printed above the login card.
	 *
	 * @param string $content Page content.
	 * @return string
	 */
	public function print_login_page_banner( $content ) {
		if ( ! is_page( 'login' ) ) {
			return $content;
		}

		$banner = '';

		if ( isset( $_GET['login_error'] ) && 'invalid' === $_GET['login_error'] ) {
			$banner = '<div class="damena-auth-note damena-auth-note--error" role="alert">'
				. esc_html__( 'The email or password you entered did not match an account. Please check your details and try again.', 'custom-damena-elementor-plugin' )
				. '</div>';
		} elseif ( isset( $_GET['login_error'] ) && 'empty' === $_GET['login_error'] ) {
			$banner = '<div class="damena-auth-note damena-auth-note--error" role="alert">'
				. esc_html__( 'Please enter both your email address and password.', 'custom-damena-elementor-plugin' )
				. '</div>';
		} elseif ( isset( $_GET['damena_pw_reset'] ) && '1' === $_GET['damena_pw_reset'] ) {
			$banner = '<div class="damena-auth-note damena-auth-note--ok" role="status">'
				. esc_html__( 'Your password has been reset. Log in with your new password.', 'custom-damena-elementor-plugin' )
				. '</div>';
		} elseif ( isset( $_GET['damena_pw_changed'] ) && '1' === $_GET['damena_pw_changed'] ) {
			$banner = '<div class="damena-auth-note damena-auth-note--ok" role="status">'
				. esc_html__( 'Your password has been updated. Log in with your new password.', 'custom-damena-elementor-plugin' )
				. '</div>';
		} elseif ( isset( $_GET['damena_deleted'] ) && '1' === $_GET['damena_deleted'] ) {
			$banner = '<div class="damena-auth-note damena-auth-note--ok" role="status">'
				. esc_html__( 'Your account has been permanently deleted.', 'custom-damena-elementor-plugin' )
				. '</div>';
		}

		if ( '' === $banner ) {
			return $content;
		}

		$style = '<style>'
			. '.damena-auth-note{max-width:30rem;margin:0 auto 1.25rem auto;padding:0.875rem 1rem;border-radius:8px;font-size:0.9375rem;text-align:center;}'
			. '.damena-auth-note--error{background:#F5E7E7;color:#9D0D11;}'
			. '.damena-auth-note--ok{background:#E8F2EF;color:#146342;}'
			. '</style>';

		return $style . $banner . $content;
	}

	/**
	 * Clear cached lookup of pages still using [damena_register].
	 */
	public function clear_deprecated_register_shortcode_cache() {
		delete_transient( 'damena_legacy_register_shortcode_post' );
	}

	/**
	 * Handle admin dismissal of the [damena_register] deprecation notice.
	 */
	public function handle_dismiss_register_notice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! isset( $_GET['damena_dismiss_reg_notice'] ) || '1' !== $_GET['damena_dismiss_reg_notice'] ) {
			return;
		}
		check_admin_referer( 'damena_dismiss_reg_notice' );
		update_user_meta( get_current_user_id(), 'damena_dismissed_reg_shortcode_notice', '1' );
		wp_safe_redirect( remove_query_arg( [ 'damena_dismiss_reg_notice', '_wpnonce' ] ) );
		exit;
	}

	/**
	 * Warn admins when [damena_register] is still embedded on a site page.
	 */
	public function maybe_print_deprecated_register_notice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( get_user_meta( get_current_user_id(), 'damena_dismissed_reg_shortcode_notice', true ) ) {
			return;
		}

		$legacy_post = get_transient( 'damena_legacy_register_shortcode_post' );
		if ( false === $legacy_post ) {
			global $wpdb;
			$like        = '%' . $wpdb->esc_like( '[damena_register]' ) . '%';
			$post_id     = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT p.ID
					FROM {$wpdb->posts} p
					LEFT JOIN {$wpdb->postmeta} pm
						ON ( p.ID = pm.post_id AND pm.meta_key = '_elementor_data' )
					WHERE p.post_status NOT IN ( 'trash', 'auto-draft', 'inherit' )
						AND ( p.post_content LIKE %s OR pm.meta_value LIKE %s )
					ORDER BY p.ID ASC
					LIMIT 1",
					$like,
					$like
				)
			);
			$legacy_post = $post_id > 0 ? $post_id : 0;
			set_transient( 'damena_legacy_register_shortcode_post', $legacy_post, HOUR_IN_SECONDS );
		}

		if ( empty( $legacy_post ) ) {
			return;
		}

		$title       = get_the_title( (int) $legacy_post );
		$edit_url    = admin_url( 'post.php?post=' . (int) $legacy_post . '&action=elementor' );
		$dismiss_url = wp_nonce_url( add_query_arg( 'damena_dismiss_reg_notice', '1' ), 'damena_dismiss_reg_notice' );
		?>
		<div class="notice notice-warning" style="display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;padding:10px 14px;">
			<p style="margin:0;">
				<strong><?php esc_html_e( 'Damena Buyer Accounts:', 'custom-damena-elementor-plugin' ); ?></strong>
				<?php
				printf(
					/* translators: 1: Page title, 2: Page ID */
					esc_html__( 'The [damena_register] shortcode is deprecated and currently active as a temporary fallback on "%1$s" (ID %2$d). Replace it with the new Damena Register Form Elementor widget for editable styling and HTML confirmation emails.', 'custom-damena-elementor-plugin' ),
					esc_html( $title ? $title : __( 'Untitled', 'custom-damena-elementor-plugin' ) ),
					(int) $legacy_post
				);
				?>
			</p>
			<p style="margin:0;display:flex;gap:8px;align-items:center;">
				<a class="button button-primary button-small" href="<?php echo esc_url( $edit_url ); ?>"><?php esc_html_e( 'Edit with Elementor', 'custom-damena-elementor-plugin' ); ?></a>
				<a class="button button-secondary button-small" href="<?php echo esc_url( $dismiss_url ); ?>"><?php esc_html_e( 'Dismiss', 'custom-damena-elementor-plugin' ); ?></a>
			</p>
		</div>
		<?php
	}
}
