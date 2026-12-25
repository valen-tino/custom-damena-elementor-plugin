<?php
namespace Damena_Elementor_Widgets\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Damena Admin Settings & Feature Manager
 *
 * Provides a dedicated WordPress admin options page to enable and disable
 * custom Elementor widgets, frontend shortcodes, and admin tool modules.
 */
class Damena_Admin_Settings {

	/**
	 * Option key in wp_options.
	 */
	const OPTION_NAME = 'damena_feature_settings';

	/**
	 * Single instance.
	 *
	 * @var Damena_Admin_Settings|null
	 */
	private static $instance = null;

	/**
	 * Get Instance.
	 *
	 * @return Damena_Admin_Settings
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
		add_action( 'admin_menu', [ $this, 'register_admin_menus' ] );
		add_action( 'admin_init', [ $this, 'register_settings' ] );
		add_action( 'admin_init', [ $this, 'handle_guard_actions' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_assets' ] );
	}

	/**
	 * Default feature toggle configuration.
	 *
	 * @return array
	 */
	public static function get_default_features() {
		return [
			'widget_process_timeline'        => 1,
			'widget_fish_gallery'            => 1,
			'widget_auth_bar'                => 1,
			'widget_register_form'           => 1,
			'widget_mobile_menu'             => 1,
			'widget_hero_section'            => 1,
			'widget_button'                  => 1,
			'shortcode_fish_source_tag'      => 1,
			'shortcode_product_terms'        => 1,
			'redirect_fish_product_archive'  => 1,
			'tool_fish_importer'             => 1,
			'feature_preloader'              => 1,
			'preloader_bg_color'             => '#ffffff',
			'preloader_fade_duration'        => 400,
			'preloader_min_duration'         => 1200,
			'preloader_max_timeout'          => 5000,
			'preloader_show_once'            => 1,
			'preloader_width'                => 360,
			'preloader_wait_mode'            => 'page_load',
			'preloader_poster_url'           => '',
			'preloader_video_webm'           => '',
			'feature_micro_interactions'     => 1,
			'feature_sticky_header'          => 1,
			'sticky_header_bg_color'         => '#10273C',
			'sticky_header_scroll_offset'    => 10,
			'feature_buyer_accounts'         => 1,
			'feature_fish_template_gating'   => 1,
			'feature_form_guard'             => 1,
			'feature_contact_forms'          => 1,
		];
	}

	/**
	 * Check if a specific feature is enabled.
	 *
	 * @param string $feature_key Feature identifier.
	 * @param bool   $default     Default state if option not saved.
	 * @return bool
	 */
	public static function is_feature_enabled( $feature_key, $default = true ) {
		$settings = get_option( self::OPTION_NAME, null );
		if ( is_null( $settings ) || ! is_array( $settings ) ) {
			$defaults = self::get_default_features();
			return isset( $defaults[ $feature_key ] ) ? (bool) $defaults[ $feature_key ] : $default;
		}

		if ( ! array_key_exists( $feature_key, $settings ) ) {
			$defaults = self::get_default_features();
			return isset( $defaults[ $feature_key ] ) ? (bool) $defaults[ $feature_key ] : $default;
		}

		return ! empty( $settings[ $feature_key ] );
	}

	/**
	 * Register WordPress Admin Menus.
	 */
	public function register_admin_menus() {
		// Top-level "Damena Elements" menu
		add_menu_page(
			esc_html__( 'Damena Elements', 'custom-damena-elementor-plugin' ),
			esc_html__( 'Damena Elements', 'custom-damena-elementor-plugin' ),
			'manage_options',
			'damena-settings',
			[ $this, 'render_settings_page' ],
			'dashicons-randomize',
			58
		);

		// Submenu 1: Feature Manager
		add_submenu_page(
			'damena-settings',
			esc_html__( 'Feature Manager', 'custom-damena-elementor-plugin' ),
			esc_html__( 'Settings & Features', 'custom-damena-elementor-plugin' ),
			'manage_options',
			'damena-settings',
			[ $this, 'render_settings_page' ]
		);

		// Submenu 2: Batch Importer (if enabled)
		if ( self::is_feature_enabled( 'tool_fish_importer' ) ) {
			add_submenu_page(
				'damena-settings',
				esc_html__( 'Batch Upload Fish Products', 'custom-damena-elementor-plugin' ),
				esc_html__( 'Batch Importer', 'custom-damena-elementor-plugin' ),
				'manage_options',
				'damena-fish-importer',
				[ \Damena_Elementor_Widgets\Importer\Damena_Fish_Importer_Admin::instance(), 'render_admin_page' ]
			);
		}

		// Submenu 3: Fish Products (CPT shortcut)
		add_submenu_page(
			'damena-settings',
			esc_html__( 'Fish Products', 'custom-damena-elementor-plugin' ),
			esc_html__( 'Fish Products', 'custom-damena-elementor-plugin' ),
			'edit_posts',
			'edit.php?post_type=fish-product'
		);
	}

	/**
	 * Register Settings in WordPress Settings API.
	 */
	public function register_settings() {
		register_setting(
			'damena_settings_group',
			self::OPTION_NAME,
			[
				'type'              => 'array',
				'sanitize_callback' => [ $this, 'sanitize_settings' ],
				'default'           => self::get_default_features(),
			]
		);
	}

	/**
	 * Handle Unban / Clear actions from the Form Guard card.
	 */
	public function handle_guard_actions() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$page   = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$action = isset( $_GET['damena_guard_action'] ) ? sanitize_key( wp_unslash( $_GET['damena_guard_action'] ) ) : '';
		if ( 'damena-settings' !== $page || ! $action ) {
			return;
		}

		check_admin_referer( 'damena_guard_manage' );

		require_once DAMENA_EWE_PATH . 'includes/security/class-damena-form-guard.php';

		if ( 'unban' === $action ) {
			$ip = isset( $_GET['ip'] ) ? sanitize_text_field( wp_unslash( $_GET['ip'] ) ) : '';
			if ( $ip ) {
				\Damena_Elementor_Widgets\Security\Damena_Form_Guard::unban( $ip );
			}
			$msg = 'unbanned';
		} elseif ( 'clear' === $action ) {
			\Damena_Elementor_Widgets\Security\Damena_Form_Guard::clear();
			$msg = 'cleared';
		} else {
			return;
		}

		wp_safe_redirect(
			add_query_arg(
				[ 'page' => 'damena-settings', 'damena_guard_msg' => $msg ],
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Read and sanitize Sticky Header Scroll Safeguard settings from wp_options.
	 *
	 * @return array{enabled: bool, bg_color: string, scroll_offset: int}
	 */
	public static function get_sticky_header_config() {
		$defaults = self::get_default_features();
		$settings = get_option( self::OPTION_NAME, $defaults );
		if ( ! is_array( $settings ) ) {
			$settings = $defaults;
		}

		$bg_color = ! empty( $settings['sticky_header_bg_color'] )
			? sanitize_hex_color( $settings['sticky_header_bg_color'] )
			: '';
		if ( ! $bg_color ) {
			$bg_color = (string) $defaults['sticky_header_bg_color'];
		}

		$scroll_offset = isset( $settings['sticky_header_scroll_offset'] )
			? min( 300, absint( $settings['sticky_header_scroll_offset'] ) )
			: (int) $defaults['sticky_header_scroll_offset'];

		return [
			'enabled'       => isset( $settings['feature_sticky_header'] ) ? ! empty( $settings['feature_sticky_header'] ) : ! empty( $defaults['feature_sticky_header'] ),
			'bg_color'      => $bg_color,
			'scroll_offset' => $scroll_offset,
		];
	}

	/**
	 * Sanitize Settings array on save.
	 *
	 * @param array $input Raw form input.
	 * @return array Sanitized feature states.
	 */
	public function sanitize_settings( $input ) {
		$sanitized = [];
		$defaults = self::get_default_features();

		foreach ( array_keys( $defaults ) as $key ) {
			if ( $key === 'preloader_bg_color' ) {
				$hex               = ! empty( $input[ $key ] ) ? sanitize_hex_color( $input[ $key ] ) : '';
				$sanitized[ $key ] = $hex ? $hex : $defaults[ $key ];
			} elseif ( $key === 'sticky_header_bg_color' ) {
				$hex               = ! empty( $input[ $key ] ) ? sanitize_hex_color( $input[ $key ] ) : '';
				$sanitized[ $key ] = $hex ? $hex : '#10273C';
			} elseif ( $key === 'sticky_header_scroll_offset' ) {
				$sanitized[ $key ] = isset( $input[ $key ] ) ? min( 300, absint( $input[ $key ] ) ) : $defaults[ $key ];
			} elseif ( $key === 'preloader_fade_duration' ) {
				$sanitized[ $key ] = isset( $input[ $key ] ) && '' !== $input[ $key ] ? min( 1500, max( 100, absint( $input[ $key ] ) ) ) : $defaults[ $key ];
			} elseif ( $key === 'preloader_min_duration' ) {
				$sanitized[ $key ] = isset( $input[ $key ] ) && '' !== $input[ $key ] ? min( 5000, absint( $input[ $key ] ) ) : $defaults[ $key ];
			} elseif ( $key === 'preloader_max_timeout' ) {
				$sanitized[ $key ] = isset( $input[ $key ] ) && '' !== $input[ $key ] ? min( 15000, max( 500, absint( $input[ $key ] ) ) ) : $defaults[ $key ];
			} elseif ( $key === 'preloader_width' ) {
				$sanitized[ $key ] = isset( $input[ $key ] ) && '' !== $input[ $key ] ? min( 800, max( 160, absint( $input[ $key ] ) ) ) : $defaults[ $key ];
			} elseif ( $key === 'preloader_wait_mode' ) {
				$mode              = isset( $input[ $key ] ) ? sanitize_key( wp_unslash( $input[ $key ] ) ) : $defaults[ $key ];
				$sanitized[ $key ] = in_array( $mode, [ 'page_load', 'video_end' ], true ) ? $mode : $defaults[ $key ];
			} elseif ( in_array( $key, [ 'preloader_poster_url', 'preloader_video_webm' ], true ) ) {
				$raw_url           = isset( $input[ $key ] ) ? trim( (string) wp_unslash( $input[ $key ] ) ) : '';
				$sanitized[ $key ] = '' !== $raw_url ? esc_url_raw( $raw_url, [ 'http', 'https' ] ) : '';
			} else {
				$sanitized[ $key ] = ! empty( $input[ $key ] ) ? 1 : 0;
			}
		}

		return $sanitized;
	}

	/**
	 * Enqueue Admin Assets for the settings page.
	 *
	 * @param string $hook_suffix
	 */
	public function enqueue_admin_assets( $hook_suffix ) {
		if ( strpos( $hook_suffix, 'damena-settings' ) !== false ) {
			wp_enqueue_style(
				'damena-admin-settings',
				DAMENA_EWE_URL . 'assets/css/damena-admin-settings.css',
				[],
				DAMENA_EWE_VERSION
			);

			wp_enqueue_style(
				'damena-fish-tags',
				DAMENA_EWE_URL . 'assets/css/damena-fish-tags.css',
				[],
				DAMENA_EWE_VERSION
			);
		}
	}

	/**
	 * Render Options Page.
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'custom-damena-elementor-plugin' ) );
		}

		$settings = get_option( self::OPTION_NAME, self::get_default_features() );
		if ( ! is_array( $settings ) ) {
			$settings = self::get_default_features();
		}

		$is_timeline_active        = ! empty( $settings['widget_process_timeline'] );
		$is_gallery_active         = ! empty( $settings['widget_fish_gallery'] );
		$is_auth_bar_active        = isset( $settings['widget_auth_bar'] ) ? ! empty( $settings['widget_auth_bar'] ) : true;
		$is_register_form_active   = isset( $settings['widget_register_form'] ) ? ! empty( $settings['widget_register_form'] ) : true;
		$is_mobile_menu_active     = isset( $settings['widget_mobile_menu'] ) ? ! empty( $settings['widget_mobile_menu'] ) : true;
		$is_hero_section_active    = isset( $settings['widget_hero_section'] ) ? ! empty( $settings['widget_hero_section'] ) : true;
		$is_button_active          = isset( $settings['widget_button'] ) ? ! empty( $settings['widget_button'] ) : true;
		$is_shortcode_active       = ! empty( $settings['shortcode_fish_source_tag'] );
		$is_terms_shortcode_active = isset( $settings['shortcode_product_terms'] ) ? ! empty( $settings['shortcode_product_terms'] ) : true;
		$is_redirect_active        = isset( $settings['redirect_fish_product_archive'] ) ? ! empty( $settings['redirect_fish_product_archive'] ) : true;
		$is_importer_active        = ! empty( $settings['tool_fish_importer'] );
		$defaults                  = self::get_default_features();
		$is_preloader_active       = array_key_exists( 'feature_preloader', $settings ) ? ! empty( $settings['feature_preloader'] ) : (bool) $defaults['feature_preloader'];
		$preloader_bg_color        = ! empty( $settings['preloader_bg_color'] ) ? $settings['preloader_bg_color'] : $defaults['preloader_bg_color'];
		$preloader_width           = isset( $settings['preloader_width'] ) && '' !== $settings['preloader_width'] ? absint( $settings['preloader_width'] ) : $defaults['preloader_width'];
		$preloader_show_once       = array_key_exists( 'preloader_show_once', $settings ) ? ! empty( $settings['preloader_show_once'] ) : (bool) $defaults['preloader_show_once'];
		$preloader_fade_duration   = isset( $settings['preloader_fade_duration'] ) && '' !== $settings['preloader_fade_duration'] ? absint( $settings['preloader_fade_duration'] ) : $defaults['preloader_fade_duration'];
		$preloader_min_duration    = isset( $settings['preloader_min_duration'] ) && '' !== $settings['preloader_min_duration'] ? absint( $settings['preloader_min_duration'] ) : $defaults['preloader_min_duration'];
		$preloader_timeout         = isset( $settings['preloader_max_timeout'] ) && '' !== $settings['preloader_max_timeout'] ? absint( $settings['preloader_max_timeout'] ) : $defaults['preloader_max_timeout'];
		$preloader_wait_mode       = isset( $settings['preloader_wait_mode'] ) && in_array( $settings['preloader_wait_mode'], [ 'page_load', 'video_end' ], true ) ? $settings['preloader_wait_mode'] : $defaults['preloader_wait_mode'];
		$preloader_poster_url      = isset( $settings['preloader_poster_url'] ) ? (string) $settings['preloader_poster_url'] : '';
		$preloader_video_webm      = isset( $settings['preloader_video_webm'] ) ? (string) $settings['preloader_video_webm'] : '';
		$is_micro_interactions_active = isset( $settings['feature_micro_interactions'] ) ? ! empty( $settings['feature_micro_interactions'] ) : true;
		$sticky_header_config         = self::get_sticky_header_config();
		$is_sticky_header_active      = $sticky_header_config['enabled'];
		$sticky_header_bg_color       = $sticky_header_config['bg_color'];
		$sticky_header_scroll_offset  = $sticky_header_config['scroll_offset'];
		$is_buyer_accounts_active     = isset( $settings['feature_buyer_accounts'] ) ? ! empty( $settings['feature_buyer_accounts'] ) : true;
		$is_template_gating_active   = isset( $settings['feature_fish_template_gating'] ) ? ! empty( $settings['feature_fish_template_gating'] ) : true;
		$is_guard_active            = isset( $settings['feature_form_guard'] ) ? ! empty( $settings['feature_form_guard'] ) : true;
		$is_contact_forms_active    = isset( $settings['feature_contact_forms'] ) ? ! empty( $settings['feature_contact_forms'] ) : true;
		require_once DAMENA_EWE_PATH . 'includes/security/class-damena-form-guard.php';
		$banned_ips = \Damena_Elementor_Widgets\Security\Damena_Form_Guard::bans();
		?>
		<div class="wrap damena-settings-wrap">
			<!-- Branded Header Banner -->
			<div class="damena-settings-header">
				<div class="damena-settings-header__brand">
					<span class="dashicons dashicons-randomize" style="font-size: 26px; width: 26px; height: 26px;"></span>
					<h1 class="damena-settings-header__title"><?php esc_html_e( 'Damena Elements', 'custom-damena-elementor-plugin' ); ?></h1>
					<span class="damena-settings-header__badge"><?php echo esc_html( 'v' . DAMENA_EWE_VERSION ); ?></span>
				</div>
				<p class="damena-settings-header__desc">
					<?php esc_html_e( 'Manage active features, widgets, and shortcodes for the Damena seafood platform. Disable unused modules to keep your site lightweight and performant.', 'custom-damena-elementor-plugin' ); ?>
				</p>
			</div>

			<?php settings_errors( 'damena_feature_settings' ); ?>

		<?php if ( isset( $_GET['damena_guard_msg'] ) ) : ?>
			<?php if ( 'unbanned' === $_GET['damena_guard_msg'] ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'That IP address is unbanned.', 'custom-damena-elementor-plugin' ); ?></p></div>
			<?php elseif ( 'cleared' === $_GET['damena_guard_msg'] ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'The ban list is cleared.', 'custom-damena-elementor-plugin' ); ?></p></div>
			<?php endif; ?>
		<?php endif; ?>

			<form method="post" action="options.php">
				<?php settings_fields( 'damena_settings_group' ); ?>

				<!-- Section: Elementor Widgets -->
				<h2 class="damena-section-title">
					<span class="dashicons dashicons-layout"></span>
					<?php esc_html_e( 'Elementor Widgets', 'custom-damena-elementor-plugin' ); ?>
				</h2>

				<div class="damena-feature-grid">
					<!-- Feature: Process Timeline Widget -->
					<div class="damena-feature-card">
						<div class="damena-feature-card__top">
							<div class="damena-feature-card__info">
								<h3 class="damena-feature-card__name"><?php esc_html_e( 'Damena Process Timeline Widget', 'custom-damena-elementor-plugin' ); ?></h3>
								<p class="damena-feature-card__desc">
									<?php esc_html_e( 'Interactive vertical timeline with scroll route spine, 3-column zig-zag layout, dual-variant tab switcher (Skin-On / Skin-Off), and photography cards.', 'custom-damena-elementor-plugin' ); ?>
								</p>
							</div>
							<label class="damena-switch">
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[widget_process_timeline]" value="1" <?php checked( $is_timeline_active ); ?>>
								<span class="damena-switch__slider"></span>
							</label>
						</div>
						<div class="damena-feature-card__meta">
							<span class="damena-feature-card__status <?php echo $is_timeline_active ? 'damena-feature-card__status--active' : 'damena-feature-card__status--disabled'; ?>">
								<?php echo $is_timeline_active ? esc_html__( 'ACTIVE', 'custom-damena-elementor-plugin' ) : esc_html__( 'DISABLED', 'custom-damena-elementor-plugin' ); ?>
							</span>
							<span><?php esc_html_e( 'Widget Slug: damena_process_timeline', 'custom-damena-elementor-plugin' ); ?></span>
						</div>
					</div>

					<!-- Feature: Auth Bar Widget -->
				<div class="damena-feature-card">
					<div class="damena-feature-card__top">
						<div class="damena-feature-card__info">
							<h3 class="damena-feature-card__name"><?php esc_html_e( 'Damena Auth Bar Widget', 'custom-damena-elementor-plugin' ); ?></h3>
							<p class="damena-feature-card__desc">
								<?php esc_html_e( 'Login-state account links for headers and footers: logged-out visitors see Log in + Register, logged-in visitors see My Account + Log out. Fully editable in the Elementor editor (labels, URLs, visibility, colors, typography, alignment, spacing).', 'custom-damena-elementor-plugin' ); ?>
							</p>
						</div>
						<label class="damena-switch">
							<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[widget_auth_bar]" value="1" <?php checked( $is_auth_bar_active ); ?>>
							<span class="damena-switch__slider"></span>
						</label>
					</div>
					<div class="damena-feature-card__meta">
						<span class="damena-feature-card__status <?php echo $is_auth_bar_active ? 'damena-feature-card__status--active' : 'damena-feature-card__status--disabled'; ?>">
							<?php echo $is_auth_bar_active ? esc_html__( 'ACTIVE', 'custom-damena-elementor-plugin' ) : esc_html__( 'DISABLED', 'custom-damena-elementor-plugin' ); ?>
						</span>
						<span><?php esc_html_e( 'Widget Slug: damena-auth-bar', 'custom-damena-elementor-plugin' ); ?></span>
					</div>
				</div>

				<!-- Feature: Register Form Widget -->
				<div class="damena-feature-card">
					<div class="damena-feature-card__top">
						<div class="damena-feature-card__info">
							<h3 class="damena-feature-card__name"><?php esc_html_e( 'Damena Register Form Widget', 'custom-damena-elementor-plugin' ); ?></h3>
							<p class="damena-feature-card__desc">
								<?php esc_html_e( 'Editable Elementor Free buyer registration widget replacing [damena_register], modeled on the Elementor Login widget with After Submissions HTML confirmation emails, optional admin notifications, Form Guard protection, and live canvas preview states.', 'custom-damena-elementor-plugin' ); ?>
							</p>
						</div>
						<label class="damena-switch">
							<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[widget_register_form]" value="1" <?php checked( $is_register_form_active ); ?>>
							<span class="damena-switch__slider"></span>
						</label>
					</div>
					<div class="damena-feature-card__meta">
						<span class="damena-feature-card__status <?php echo $is_register_form_active ? 'damena-feature-card__status--active' : 'damena-feature-card__status--disabled'; ?>">
							<?php echo $is_register_form_active ? esc_html__( 'ACTIVE', 'custom-damena-elementor-plugin' ) : esc_html__( 'DISABLED', 'custom-damena-elementor-plugin' ); ?>
						</span>
						<span><?php esc_html_e( 'Widget Slug: damena-register-form', 'custom-damena-elementor-plugin' ); ?></span>
					</div>
				</div>

				<!-- Feature: Fish Product Gallery Widget -->
					<div class="damena-feature-card">
						<div class="damena-feature-card__top">
							<div class="damena-feature-card__info">
								<h3 class="damena-feature-card__name"><?php esc_html_e( 'Damena Fish Gallery Widget', 'custom-damena-elementor-plugin' ); ?></h3>
								<p class="damena-feature-card__desc">
									<?php esc_html_e( 'Interactive fish product photo gallery showcasing featured image prioritized on slide 1 and SCF gallery images with responsive active border thumbnails.', 'custom-damena-elementor-plugin' ); ?>
								</p>
							</div>
							<label class="damena-switch">
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[widget_fish_gallery]" value="1" <?php checked( $is_gallery_active ); ?>>
								<span class="damena-switch__slider"></span>
							</label>
						</div>
						<div class="damena-feature-card__meta">
							<span class="damena-feature-card__status <?php echo $is_gallery_active ? 'damena-feature-card__status--active' : 'damena-feature-card__status--disabled'; ?>">
								<?php echo $is_gallery_active ? esc_html__( 'ACTIVE', 'custom-damena-elementor-plugin' ) : esc_html__( 'DISABLED', 'custom-damena-elementor-plugin' ); ?>
							</span>
							<span><?php esc_html_e( 'Widget Slug: damena-fish-gallery', 'custom-damena-elementor-plugin' ); ?></span>
						</div>
					</div>

					<!-- Feature: Mobile Menu Open & Close Widgets -->
					<div class="damena-feature-card">
						<div class="damena-feature-card__top">
							<div class="damena-feature-card__info">
								<h3 class="damena-feature-card__name"><?php esc_html_e( 'Damena Mobile Menu (Open & Close)', 'custom-damena-elementor-plugin' ); ?></h3>
								<p class="damena-feature-card__desc">
									<?php esc_html_e( 'Separate touch-safe Open (Bars) and Close (Cross) button widgets with a Top-Layer drawer rendering an Elementor template shortcode (such as [elementor-template id="584"]). Built to work reliably on real mobile browsers.', 'custom-damena-elementor-plugin' ); ?>
								</p>
							</div>
							<label class="damena-switch">
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[widget_mobile_menu]" value="1" <?php checked( $is_mobile_menu_active ); ?>>
								<span class="damena-switch__slider"></span>
							</label>
						</div>
						<div class="damena-feature-card__meta">
							<span class="damena-feature-card__status <?php echo $is_mobile_menu_active ? 'damena-feature-card__status--active' : 'damena-feature-card__status--disabled'; ?>">
								<?php echo $is_mobile_menu_active ? esc_html__( 'ACTIVE', 'custom-damena-elementor-plugin' ) : esc_html__( 'DISABLED', 'custom-damena-elementor-plugin' ); ?>
							</span>
							<span><?php esc_html_e( 'Slugs: damena-mobile-menu, damena-mobile-menu-close', 'custom-damena-elementor-plugin' ); ?></span>
						</div>
					</div>

					<!-- Feature: Hero Section Widget -->
					<div class="damena-feature-card">
						<div class="damena-feature-card__top">
							<div class="damena-feature-card__info">
								<h3 class="damena-feature-card__name"><?php esc_html_e( 'Damena Hero Section Widget', 'custom-damena-elementor-plugin' ); ?></h3>
								<p class="damena-feature-card__desc">
									<?php esc_html_e( 'Full-bleed seafood hero carousel with responsive navy scrim, dual pill CTAs, circular stepper rail, optional preview cards, Dynamic Tags support, and live Elementor preview.', 'custom-damena-elementor-plugin' ); ?>
								</p>
							</div>
							<label class="damena-switch">
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[widget_hero_section]" value="1" <?php checked( $is_hero_section_active ); ?>>
								<span class="damena-switch__slider"></span>
							</label>
						</div>
						<div class="damena-feature-card__meta">
							<span class="damena-feature-card__status <?php echo $is_hero_section_active ? 'damena-feature-card__status--active' : 'damena-feature-card__status--disabled'; ?>">
								<?php echo $is_hero_section_active ? esc_html__( 'ACTIVE', 'custom-damena-elementor-plugin' ) : esc_html__( 'DISABLED', 'custom-damena-elementor-plugin' ); ?>
							</span>
							<span><?php esc_html_e( 'Widget Slug: damena-hero-section', 'custom-damena-elementor-plugin' ); ?></span>
						</div>
					</div>

					<!-- Feature: Damena Button Widget -->
					<div class="damena-feature-card">
						<div class="damena-feature-card__top">
							<div class="damena-feature-card__info">
								<h3 class="damena-feature-card__name"><?php esc_html_e( 'Damena Button Widget', 'custom-damena-elementor-plugin' ); ?></h3>
								<p class="damena-feature-card__desc">
									<?php esc_html_e( 'Native-parity Elementor button widget with Dynamic Tags (ACF/SCF), Pro Link Custom Attributes, and configurable hover/focus destination tooltips.', 'custom-damena-elementor-plugin' ); ?>
								</p>
							</div>
							<label class="damena-switch">
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[widget_button]" value="1" <?php checked( $is_button_active ); ?>>
								<span class="damena-switch__slider"></span>
							</label>
						</div>
						<div class="damena-feature-card__meta">
							<span class="damena-feature-card__status <?php echo $is_button_active ? 'damena-feature-card__status--active' : 'damena-feature-card__status--disabled'; ?>">
								<?php echo $is_button_active ? esc_html__( 'ACTIVE', 'custom-damena-elementor-plugin' ) : esc_html__( 'DISABLED', 'custom-damena-elementor-plugin' ); ?>
							</span>
							<span><?php esc_html_e( 'Widget Slug: damena-button', 'custom-damena-elementor-plugin' ); ?></span>
						</div>
					</div>
				</div>

				<!-- Section: Shortcodes & Display Helpers -->
				<h2 class="damena-section-title">
					<span class="dashicons dashicons-shortcode"></span>
					<?php esc_html_e( 'Shortcodes & Display Helpers', 'custom-damena-elementor-plugin' ); ?>
				</h2>

				<div class="damena-feature-grid">
					<!-- Feature: Fish Source Tag Shortcode -->
					<div class="damena-feature-card">
						<div class="damena-feature-card__top">
							<div class="damena-feature-card__info">
								<h3 class="damena-feature-card__name"><?php esc_html_e( 'Fish Source Tags Shortcode', 'custom-damena-elementor-plugin' ); ?></h3>
								<p class="damena-feature-card__desc">
									<?php esc_html_e( 'Renders luxury pill-shaped badges for fish sources: Farmed Fish, Wild Caught, Pelagic, and Demersal. Multiple assigned sources render side by side. Fully compatible with Elementor dynamic tags.', 'custom-damena-elementor-plugin' ); ?>
								</p>
							</div>
							<label class="damena-switch">
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[shortcode_fish_source_tag]" value="1" <?php checked( $is_shortcode_active ); ?>>
								<span class="damena-switch__slider"></span>
							</label>
						</div>
						<div class="damena-feature-card__meta">
							<span class="damena-feature-card__status <?php echo $is_shortcode_active ? 'damena-feature-card__status--active' : 'damena-feature-card__status--disabled'; ?>">
								<?php echo $is_shortcode_active ? esc_html__( 'ACTIVE', 'custom-damena-elementor-plugin' ) : esc_html__( 'DISABLED', 'custom-damena-elementor-plugin' ); ?>
							</span>
							<span><?php esc_html_e( 'Tag: [damena_fish_source_tag]', 'custom-damena-elementor-plugin' ); ?></span>
						</div>
					</div>

					<!-- Feature: Taxonomy Terms Single Line Shortcode -->
					<div class="damena-feature-card">
						<div class="damena-feature-card__top">
							<div class="damena-feature-card__info">
								<h3 class="damena-feature-card__name"><?php esc_html_e( 'Single-Line Taxonomy Terms Shortcode', 'custom-damena-elementor-plugin' ); ?></h3>
								<p class="damena-feature-card__desc">
									<?php esc_html_e( 'Renders product taxonomy terms as a clean, single-line comma-separated list (e.g., Available Cuts: Fillet, Whole, Steak). Supports fish-cut, fish-source, fish-type, and SCF fallbacks.', 'custom-damena-elementor-plugin' ); ?>
								</p>
							</div>
							<label class="damena-switch">
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[shortcode_product_terms]" value="1" <?php checked( $is_terms_shortcode_active ); ?>>
								<span class="damena-switch__slider"></span>
							</label>
						</div>
						<div class="damena-feature-card__meta">
							<span class="damena-feature-card__status <?php echo $is_terms_shortcode_active ? 'damena-feature-card__status--active' : 'damena-feature-card__status--disabled'; ?>">
								<?php echo $is_terms_shortcode_active ? esc_html__( 'ACTIVE', 'custom-damena-elementor-plugin' ) : esc_html__( 'DISABLED', 'custom-damena-elementor-plugin' ); ?>
							</span>
							<span><?php esc_html_e( 'Tags: [damena_product_terms], [damena_fish_cuts]', 'custom-damena-elementor-plugin' ); ?></span>
						</div>
					</div>
				</div>

				<!-- Section: Buyer Platform -->
			<h2 class="damena-section-title">
				<span class="dashicons dashicons-id-alt"></span>
				<?php esc_html_e( 'Buyer Accounts & Template Gating', 'custom-damena-elementor-plugin' ); ?>
			</h2>

			<div class="damena-feature-grid">
				<!-- Feature: Buyer Accounts -->
				<div class="damena-feature-card">
					<div class="damena-feature-card__top">
						<div class="damena-feature-card__info">
							<h3 class="damena-feature-card__name"><?php esc_html_e( 'Buyer Accounts', 'custom-damena-elementor-plugin' ); ?></h3>
							<p class="damena-feature-card__desc">
								<?php esc_html_e( 'Front-end buyer account system: keeps buyers out of the WordPress admin panel, hides the admin bar for non-admins, routes core wp-login.php screens to branded pages, provides [damena_account] and [damena_reset_password] shortcodes, and retains [damena_register] as a temporary fallback for the Damena Register Form widget.', 'custom-damena-elementor-plugin' ); ?>
							</p>
						</div>
						<label class="damena-switch">
							<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[feature_buyer_accounts]" value="1" <?php checked( $is_buyer_accounts_active ); ?>>
							<span class="damena-switch__slider"></span>
						</label>
					</div>
					<div class="damena-feature-card__meta">
						<span class="damena-feature-card__status <?php echo $is_buyer_accounts_active ? 'damena-feature-card__status--active' : 'damena-feature-card__status--disabled'; ?>">
							<?php echo $is_buyer_accounts_active ? esc_html__( 'ACTIVE', 'custom-damena-elementor-plugin' ) : esc_html__( 'DISABLED', 'custom-damena-elementor-plugin' ); ?>
						</span>
						<span><?php esc_html_e( 'Shortcodes: [damena_account], [damena_reset_password] (fallback: [damena_register])', 'custom-damena-elementor-plugin' ); ?></span>
					</div>
				</div>

				<!-- Feature: Fish Product Template Gating -->
				<div class="damena-feature-card">
					<div class="damena-feature-card__top">
						<div class="damena-feature-card__info">
							<h3 class="damena-feature-card__name"><?php esc_html_e( 'Fish Product Template Gating (Login State)', 'custom-damena-elementor-plugin' ); ?></h3>
							<p class="damena-feature-card__desc">
								<?php esc_html_e( 'Supplies the login-state display condition that Elementor Theme Builder lacks: on single fish products, logged-in visitors get the Full template (ID 769) and logged-out visitors get the Limited template (ID 1096). Assigns the base Fish Product condition to both templates on plugin activation only when a template has none; never overwrites conditions you set yourself. Template IDs can be changed via the damena_fish_template_gating_ids filter.', 'custom-damena-elementor-plugin' ); ?>
							</p>
						</div>
						<label class="damena-switch">
							<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[feature_fish_template_gating]" value="1" <?php checked( $is_template_gating_active ); ?>>
							<span class="damena-switch__slider"></span>
						</label>
					</div>
					<div class="damena-feature-card__meta">
						<span class="damena-feature-card__status <?php echo $is_template_gating_active ? 'damena-feature-card__status--active' : 'damena-feature-card__status--disabled'; ?>">
							<?php echo $is_template_gating_active ? esc_html__( 'ACTIVE', 'custom-damena-elementor-plugin' ) : esc_html__( 'DISABLED', 'custom-damena-elementor-plugin' ); ?>
						</span>
						<span><?php esc_html_e( 'Full (769) for logged-in, Limited (1096) for guests', 'custom-damena-elementor-plugin' ); ?></span>
					</div>
				</div>

				<!-- Feature: Form Guard (Honeypot + IP Ban) -->
				<div class="damena-feature-card" style="grid-column: 1 / -1;">
					<div class="damena-feature-card__top">
						<div class="damena-feature-card__info">
							<h3 class="damena-feature-card__name"><?php esc_html_e( 'Form Guard (Honeypot + IP Ban)', 'custom-damena-elementor-plugin' ); ?></h3>
							<p class="damena-feature-card__desc">
								<?php esc_html_e( 'Adds a hidden honeypot field to every account form (register, account details, change password, delete account, both password-reset steps). Bots that fill it are banned: all further form submissions from their address are rejected, while normal site browsing keeps working.', 'custom-damena-elementor-plugin' ); ?>
							</p>
						</div>
						<label class="damena-switch">
							<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[feature_form_guard]" value="1" <?php checked( $is_guard_active ); ?>>
							<span class="damena-switch__slider"></span>
						</label>
					</div>
					<div class="damena-feature-card__meta" style="display: block;">
						<?php if ( empty( $banned_ips ) ) : ?>
							<span class="damena-feature-card__status damena-feature-card__status--active"><?php esc_html_e( 'NO BANNED IPS', 'custom-damena-elementor-plugin' ); ?></span>
						<?php else : ?>
							<table class="widefat striped" style="max-width: 520px; margin-top: 10px;">
								<thead>
									<tr>
										<th><?php esc_html_e( 'IP address', 'custom-damena-elementor-plugin' ); ?></th>
										<th><?php esc_html_e( 'Form', 'custom-damena-elementor-plugin' ); ?></th>
										<th><?php esc_html_e( 'Banned at (UTC)', 'custom-damena-elementor-plugin' ); ?></th>
										<th></th>
									</tr>
								</thead>
								<tbody>
								<?php foreach ( $banned_ips as $ip => $info ) : ?>
									<tr>
										<td><code><?php echo esc_html( $ip ); ?></code></td>
										<td><?php echo esc_html( $info['form'] ?? '' ); ?></td>
										<td><?php echo esc_html( gmdate( 'Y-m-d H:i', (int) ( $info['time'] ?? 0 ) ) ); ?></td>
										<td>
											<?php
											$unban_url = wp_nonce_url(
												add_query_arg( [ 'page' => 'damena-settings', 'damena_guard_action' => 'unban', 'ip' => rawurlencode( $ip ) ], admin_url( 'admin.php' ) ),
												'damena_guard_manage'
											);
											?>
											<a class="button button-small" href="<?php echo esc_url( $unban_url ); ?>"><?php esc_html_e( 'Unban', 'custom-damena-elementor-plugin' ); ?></a>
										</td>
									</tr>
								<?php endforeach; ?>
								</tbody>
							</table>
							<?php
							$clear_url = wp_nonce_url(
								add_query_arg( [ 'page' => 'damena-settings', 'damena_guard_action' => 'clear' ], admin_url( 'admin.php' ) ),
								'damena_guard_manage'
							);
							?>
							<p style="margin-top: 8px;">
								<a class="button button-small" href="<?php echo esc_url( $clear_url ); ?>"><?php esc_html_e( 'Clear the whole ban list', 'custom-damena-elementor-plugin' ); ?></a>
							</p>
						<?php endif; ?>
					</div>
				</div>

				<!-- Feature: Contact & Quote Form Enhancer -->
				<div class="damena-feature-card" style="grid-column: 1 / -1;">
					<div class="damena-feature-card__top">
						<div class="damena-feature-card__info">
							<h3 class="damena-feature-card__name"><?php esc_html_e( 'Contact & Quote Forms (Validation & Phone Code)', 'custom-damena-elementor-plugin' ); ?></h3>
							<p class="damena-feature-card__desc">
								<?php esc_html_e( 'Enhances the Elementor Pro Request a Quote (request_a_quote) and Contact Us (contact_us) forms on /contact-us/ with mandatory/optional enforcement, paired country dial-code phone selectors (+62 default), strict client/server format validation for emails, websites, and social media links, and Form Guard honeypot protection.', 'custom-damena-elementor-plugin' ); ?>
							</p>
						</div>
						<label class="damena-switch">
							<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[feature_contact_forms]" value="1" <?php checked( $is_contact_forms_active ); ?>>
							<span class="damena-switch__slider"></span>
						</label>
					</div>
					<div class="damena-feature-card__meta">
						<span class="damena-feature-card__status <?php echo $is_contact_forms_active ? 'damena-feature-card__status--active' : 'damena-feature-card__status--disabled'; ?>">
							<?php echo $is_contact_forms_active ? esc_html__( 'ACTIVE', 'custom-damena-elementor-plugin' ) : esc_html__( 'DISABLED', 'custom-damena-elementor-plugin' ); ?>
						</span>
						<span><?php esc_html_e( 'Target Form IDs: request_a_quote, contact_us', 'custom-damena-elementor-plugin' ); ?></span>
					</div>
				</div>
			</div>

			<!-- Section: Elementor Query IDs -->
				<h2 class="damena-section-title">
					<span class="dashicons dashicons-search"></span>
					<?php esc_html_e( 'Elementor Query IDs (Loop Grid & Posts)', 'custom-damena-elementor-plugin' ); ?>
				</h2>

				<div class="damena-feature-grid">
					<!-- Query: Related Fish Products -->
					<div class="damena-feature-card">
						<div class="damena-feature-card__top">
							<div class="damena-feature-card__info">
								<h3 class="damena-feature-card__name"><?php esc_html_e( 'Related Fish Products Query ID', 'custom-damena-elementor-plugin' ); ?></h3>
								<p class="damena-feature-card__desc">
									<?php esc_html_e( 'Use in Elementor Loop Grid or Posts Query ID field on Single Fish Product templates. Automatically matches related products by fish-type & fish-source while strictly excluding the current product.', 'custom-damena-elementor-plugin' ); ?>
								</p>
							</div>
						</div>
						<div class="damena-feature-card__meta">
							<span class="damena-feature-card__status damena-feature-card__status--active">
								<?php esc_html_e( 'READY', 'custom-damena-elementor-plugin' ); ?>
							</span>
							<span><strong><?php esc_html_e( 'Query ID:', 'custom-damena-elementor-plugin' ); ?></strong> <code>related_fish_products</code></span>
						</div>
					</div>
				</div>

				<!-- Section: URL Redirections -->
				<h2 class="damena-section-title">
					<span class="dashicons dashicons-external"></span>
					<?php esc_html_e( 'URL Redirections', 'custom-damena-elementor-plugin' ); ?>
				</h2>

				<div class="damena-feature-grid">
					<!-- Feature: Fish Product Archive Redirect -->
					<div class="damena-feature-card">
						<div class="damena-feature-card__top">
							<div class="damena-feature-card__info">
								<h3 class="damena-feature-card__name"><?php esc_html_e( 'Fish Product Archive Redirect', 'custom-damena-elementor-plugin' ); ?></h3>
								<p class="damena-feature-card__desc">
									<?php esc_html_e( 'Redirects /fish-product/ base archive requests to /products/, while leaving single fish product URLs (/fish-product/{slug}/) completely untouched.', 'custom-damena-elementor-plugin' ); ?>
								</p>
							</div>
							<label class="damena-switch">
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[redirect_fish_product_archive]" value="1" <?php checked( $is_redirect_active ); ?>>
								<span class="damena-switch__slider"></span>
							</label>
						</div>
						<div class="damena-feature-card__meta">
							<span class="damena-feature-card__status <?php echo $is_redirect_active ? 'damena-feature-card__status--active' : 'damena-feature-card__status--disabled'; ?>">
								<?php echo $is_redirect_active ? esc_html__( 'ACTIVE', 'custom-damena-elementor-plugin' ) : esc_html__( 'DISABLED', 'custom-damena-elementor-plugin' ); ?>
							</span>
							<span><code>/fish-product/</code> &rarr; <code>/products/</code></span>
						</div>
					</div>
				</div>

				<!-- Section: Admin Tools & Importers -->
				<h2 class="damena-section-title">
					<span class="dashicons dashicons-admin-tools"></span>
					<?php esc_html_e( 'Admin Tools & Modules', 'custom-damena-elementor-plugin' ); ?>
				</h2>

				<div class="damena-feature-grid">
					<!-- Feature: Fish Products Batch Importer -->
					<div class="damena-feature-card">
						<div class="damena-feature-card__top">
							<div class="damena-feature-card__info">
								<h3 class="damena-feature-card__name"><?php esc_html_e( 'Fish Products Batch Importer', 'custom-damena-elementor-plugin' ); ?></h3>
								<p class="damena-feature-card__desc">
									<?php esc_html_e( 'One-click batch synchronizer for SCF fields, taxonomy terms (fish-source, fish-cut, fish-type), and placeholder media galleries from CSV.', 'custom-damena-elementor-plugin' ); ?>
								</p>
							</div>
							<label class="damena-switch">
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[tool_fish_importer]" value="1" <?php checked( $is_importer_active ); ?>>
								<span class="damena-switch__slider"></span>
							</label>
						</div>
						<div class="damena-feature-card__meta">
							<span class="damena-feature-card__status <?php echo $is_importer_active ? 'damena-feature-card__status--active' : 'damena-feature-card__status--disabled'; ?>">
								<?php echo $is_importer_active ? esc_html__( 'ACTIVE', 'custom-damena-elementor-plugin' ) : esc_html__( 'DISABLED', 'custom-damena-elementor-plugin' ); ?>
							</span>
							<span>
								<?php if ( $is_importer_active ) : ?>
									<a href="<?php echo esc_url( admin_url( 'admin.php?page=damena-fish-importer' ) ); ?>"><?php esc_html_e( 'Open Batch Importer →', 'custom-damena-elementor-plugin' ); ?></a>
								<?php else : ?>
									<?php esc_html_e( 'Module Disabled', 'custom-damena-elementor-plugin' ); ?>
								<?php endif; ?>
							</span>
						</div>
					</div>
				</div>

				<!-- Section: Site Preloader -->
				<h2 class="damena-section-title">
					<span class="dashicons dashicons-video-alt3"></span>
					<?php esc_html_e( 'Site Preloader (Branded Video)', 'custom-damena-elementor-plugin' ); ?>
				</h2>

				<div class="damena-feature-grid">
					<!-- Feature: Video Preloader -->
					<div class="damena-feature-card" style="grid-column: 1 / -1;">
						<div class="damena-feature-card__top">
							<div class="damena-feature-card__info">
								<h3 class="damena-feature-card__name"><?php esc_html_e( 'Branded Video Logo Preloader', 'custom-damena-elementor-plugin' ); ?></h3>
								<p class="damena-feature-card__desc">
									<?php esc_html_e( 'Displays the animated brand logo video centered on screen while the website finishes loading. Guarantees the page is fully loaded before smoothly fading out. Bypassed inside Elementor editor/preview.', 'custom-damena-elementor-plugin' ); ?>
								</p>
							</div>
							<label class="damena-switch">
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[feature_preloader]" value="1" <?php checked( $is_preloader_active ); ?>>
								<span class="damena-switch__slider"></span>
							</label>
						</div>

						<div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #f1f5f9; display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px;">
							<div>
								<label for="damena-preloader-bg" style="display: block; font-size: 14px; font-weight: 600; margin-bottom: 6px; color: #334155;">
									<?php esc_html_e( 'Background Color', 'custom-damena-elementor-plugin' ); ?>
								</label>
								<div style="display: flex; align-items: center; gap: 8px;">
									<input id="damena-preloader-bg" type="color" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[preloader_bg_color]" value="<?php echo esc_attr( $preloader_bg_color ); ?>" oninput="this.nextElementSibling.value = this.value.toUpperCase();" style="width: 36px; height: 32px; padding: 2px; border: 1px solid #cbd5e1; border-radius: 4px; cursor: pointer;">
									<input type="text" value="<?php echo esc_attr( strtoupper( $preloader_bg_color ) ); ?>" readonly aria-label="<?php esc_attr_e( 'Preloader background hex color', 'custom-damena-elementor-plugin' ); ?>" style="width: 86px; font-size: 12px; font-family: monospace; padding: 4px 8px; border: 1px solid #e2e8f0; border-radius: 4px; background: #f8fafc;">
								</div>
							</div>

							<div>
								<label for="damena-preloader-width" style="display: block; font-size: 14px; font-weight: 600; margin-bottom: 6px; color: #334155;">
									<?php esc_html_e( 'Video Width (px)', 'custom-damena-elementor-plugin' ); ?>
								</label>
								<input id="damena-preloader-width" type="number" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[preloader_width]" value="<?php echo esc_attr( $preloader_width ); ?>" min="160" max="800" step="10" style="width: 100px; padding: 4px 8px; border: 1px solid #cbd5e1; border-radius: 4px;">
							</div>

							<div>
								<label style="display: block; font-size: 14px; font-weight: 600; margin-bottom: 6px; color: #334155;">
									<?php esc_html_e( 'Display Frequency', 'custom-damena-elementor-plugin' ); ?>
								</label>
								<label style="display: flex; align-items: center; gap: 6px; font-size: 14px; color: #475569; margin-top: 6px;">
									<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[preloader_show_once]" value="1" <?php checked( $preloader_show_once ); ?>>
									<?php esc_html_e( 'Show once per session only', 'custom-damena-elementor-plugin' ); ?>
								</label>
							</div>

							<div>
								<label for="damena-preloader-wait-mode" style="display: block; font-size: 14px; font-weight: 600; margin-bottom: 6px; color: #334155;">
									<?php esc_html_e( 'Dismissal Mode', 'custom-damena-elementor-plugin' ); ?>
								</label>
								<select id="damena-preloader-wait-mode" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[preloader_wait_mode]" style="max-width: 100%; padding: 4px 8px; border: 1px solid #cbd5e1; border-radius: 4px;">
									<option value="page_load" <?php selected( $preloader_wait_mode, 'page_load' ); ?>><?php esc_html_e( 'Page load + min duration (recommended)', 'custom-damena-elementor-plugin' ); ?></option>
									<option value="video_end" <?php selected( $preloader_wait_mode, 'video_end' ); ?>><?php esc_html_e( 'Wait for full video playback', 'custom-damena-elementor-plugin' ); ?></option>
								</select>
							</div>

							<div>
								<label for="damena-preloader-min-duration" style="display: block; font-size: 14px; font-weight: 600; margin-bottom: 6px; color: #334155;">
									<?php esc_html_e( 'Min Display Duration (ms)', 'custom-damena-elementor-plugin' ); ?>
								</label>
								<input id="damena-preloader-min-duration" type="number" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[preloader_min_duration]" value="<?php echo esc_attr( $preloader_min_duration ); ?>" min="0" max="5000" step="100" style="width: 100px; padding: 4px 8px; border: 1px solid #cbd5e1; border-radius: 4px;">
							</div>

							<div>
								<label for="damena-preloader-fade-duration" style="display: block; font-size: 14px; font-weight: 600; margin-bottom: 6px; color: #334155;">
									<?php esc_html_e( 'Fade Duration (ms)', 'custom-damena-elementor-plugin' ); ?>
								</label>
								<input id="damena-preloader-fade-duration" type="number" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[preloader_fade_duration]" value="<?php echo esc_attr( $preloader_fade_duration ); ?>" min="100" max="1500" step="50" style="width: 100px; padding: 4px 8px; border: 1px solid #cbd5e1; border-radius: 4px;">
							</div>

							<div>
								<label for="damena-preloader-timeout" style="display: block; font-size: 14px; font-weight: 600; margin-bottom: 6px; color: #334155;">
									<?php esc_html_e( 'Safety Timeout (ms)', 'custom-damena-elementor-plugin' ); ?>
								</label>
								<input id="damena-preloader-timeout" type="number" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[preloader_max_timeout]" value="<?php echo esc_attr( $preloader_timeout ); ?>" min="500" max="15000" step="500" style="width: 100px; padding: 4px 8px; border: 1px solid #cbd5e1; border-radius: 4px;">
								<p style="font-size: 12px; color: #64748b; margin: 4px 0 0;">
									<?php esc_html_e( '5000 ms recommended for page load mode; 8000+ ms for full video mode.', 'custom-damena-elementor-plugin' ); ?>
								</p>
							</div>

							<div style="grid-column: 1 / -1; display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px;">
								<div>
									<label for="damena-preloader-poster-url" style="display: block; font-size: 14px; font-weight: 600; margin-bottom: 6px; color: #334155;">
										<?php esc_html_e( 'Poster / Fallback Logo URL (Optional)', 'custom-damena-elementor-plugin' ); ?>
									</label>
									<input id="damena-preloader-poster-url" type="url" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[preloader_poster_url]" value="<?php echo esc_attr( $preloader_poster_url ); ?>" placeholder="https://..." style="width: 100%; padding: 6px 8px; border: 1px solid #cbd5e1; border-radius: 4px;">
									<p style="font-size: 12px; color: #64748b; margin: 4px 0 0;">
										<?php esc_html_e( 'Use a dark-on-light vertical logo (PNG, WebP, or SVG) for instant frame-1 paint. Falls back to the site wordmark when empty.', 'custom-damena-elementor-plugin' ); ?>
									</p>
								</div>

								<div>
									<label for="damena-preloader-video-webm" style="display: block; font-size: 14px; font-weight: 600; margin-bottom: 6px; color: #334155;">
										<?php esc_html_e( 'WebM (VP9) Video URL (Optional)', 'custom-damena-elementor-plugin' ); ?>
									</label>
									<input id="damena-preloader-video-webm" type="url" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[preloader_video_webm]" value="<?php echo esc_attr( $preloader_video_webm ); ?>" placeholder="https://..." style="width: 100%; padding: 6px 8px; border: 1px solid #cbd5e1; border-radius: 4px;">
									<p style="font-size: 12px; color: #64748b; margin: 4px 0 0;">
										<?php esc_html_e( 'Recommended for universal playback in Chrome, Firefox, and headless Chromium audits.', 'custom-damena-elementor-plugin' ); ?>
									</p>
								</div>
							</div>
						</div>

						<div class="damena-feature-card__meta" style="margin-top: 15px;">
							<span class="damena-feature-card__status <?php echo $is_preloader_active ? 'damena-feature-card__status--active' : 'damena-feature-card__status--disabled'; ?>">
								<?php echo $is_preloader_active ? esc_html__( 'ACTIVE', 'custom-damena-elementor-plugin' ) : esc_html__( 'DISABLED', 'custom-damena-elementor-plugin' ); ?>
							</span>
							<span><?php esc_html_e( 'Source: Dynamic Site Uploads (/wp-content/uploads/2026/10/Logo-Vertical-*.mp4)', 'custom-damena-elementor-plugin' ); ?></span>
						</div>
					</div>
				</div>

				<!-- Section: Site-Wide Micro-Interactions -->
				<h2 class="damena-section-title">
					<span class="dashicons dashicons-superhero"></span>
					<?php esc_html_e( 'Site-Wide Micro-Interactions & Transitions', 'custom-damena-elementor-plugin' ); ?>
				</h2>

				<div class="damena-feature-grid">
					<!-- Feature: Interactive Micro-Interactions -->
					<div class="damena-feature-card" style="grid-column: 1 / -1;">
						<div class="damena-feature-card__top">
							<div class="damena-feature-card__info">
								<h3 class="damena-feature-card__name"><?php esc_html_e( 'Global Interactive Transitions & Button Micro-Interactions', 'custom-damena-elementor-plugin' ); ?></h3>
								<p class="damena-feature-card__desc">
									<?php esc_html_e( 'Applies smooth ease-in transitions across interactive elements (.elementor-button, images, navigation menus, containers), with tactile lift-and-shadow on button hover and subtle compression on click. Includes accessibility prefers-reduced-motion safeguards.', 'custom-damena-elementor-plugin' ); ?>
								</p>
							</div>
							<label class="damena-switch">
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[feature_micro_interactions]" value="1" <?php checked( $is_micro_interactions_active ); ?>>
								<span class="damena-switch__slider"></span>
							</label>
						</div>
						<div class="damena-feature-card__meta">
							<span class="damena-feature-card__status <?php echo $is_micro_interactions_active ? 'damena-feature-card__status--active' : 'damena-feature-card__status--disabled'; ?>">
								<?php echo $is_micro_interactions_active ? esc_html__( 'ACTIVE', 'custom-damena-elementor-plugin' ) : esc_html__( 'DISABLED', 'custom-damena-elementor-plugin' ); ?>
							</span>
							<span><?php esc_html_e( 'Scope: Site-wide & Elementor Live Preview', 'custom-damena-elementor-plugin' ); ?></span>
						</div>
					</div>

					<!-- Feature: Sticky Header Scroll Safeguard -->
					<div class="damena-feature-card" style="grid-column: 1 / -1;">
						<div class="damena-feature-card__top">
							<div class="damena-feature-card__info">
								<h3 class="damena-feature-card__name"><?php esc_html_e( 'Sticky Header Scroll Safeguard', 'custom-damena-elementor-plugin' ); ?></h3>
								<p class="damena-feature-card__desc">
									<?php esc_html_e( 'Locks the sticky header background to an opaque Damena color immediately once scroll passes the trigger offset, preventing white navigation text from flashing transparent over light sections while preserving hero transparency at the top.', 'custom-damena-elementor-plugin' ); ?>
								</p>
							</div>
							<label class="damena-switch">
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[feature_sticky_header]" value="1" <?php checked( $is_sticky_header_active ); ?>>
								<span class="damena-switch__slider"></span>
							</label>
						</div>

						<div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #f1f5f9; display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px;">
							<div>
								<label for="damena-sticky-header-bg" style="display: block; font-size: 14px; font-weight: 600; margin-bottom: 6px; color: #334155;">
									<?php esc_html_e( 'Scrolled Background Color', 'custom-damena-elementor-plugin' ); ?>
								</label>
								<div style="display: flex; align-items: center; gap: 8px;">
									<input id="damena-sticky-header-bg" type="color" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[sticky_header_bg_color]" value="<?php echo esc_attr( $sticky_header_bg_color ); ?>" oninput="this.nextElementSibling.value = this.value.toUpperCase();" style="width: 36px; height: 32px; padding: 2px; border: 1px solid #cbd5e1; border-radius: 4px; cursor: pointer;">
									<input type="text" value="<?php echo esc_attr( strtoupper( $sticky_header_bg_color ) ); ?>" readonly aria-label="<?php esc_attr_e( 'Scrolled background hex color', 'custom-damena-elementor-plugin' ); ?>" style="width: 86px; font-size: 12px; font-family: monospace; padding: 4px 8px; border: 1px solid #e2e8f0; border-radius: 4px; background: #f8fafc;">
								</div>
							</div>

							<div>
								<label for="damena-sticky-header-offset" style="display: block; font-size: 14px; font-weight: 600; margin-bottom: 6px; color: #334155;">
									<?php esc_html_e( 'Scroll Trigger Offset (px)', 'custom-damena-elementor-plugin' ); ?>
								</label>
								<input id="damena-sticky-header-offset" type="number" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[sticky_header_scroll_offset]" value="<?php echo esc_attr( $sticky_header_scroll_offset ); ?>" min="0" max="300" step="5" style="width: 100px; padding: 4px 8px; border: 1px solid #cbd5e1; border-radius: 4px;">
							</div>
						</div>

						<div class="damena-feature-card__meta" style="margin-top: 15px;">
							<span class="damena-feature-card__status <?php echo $is_sticky_header_active ? 'damena-feature-card__status--active' : 'damena-feature-card__status--disabled'; ?>">
								<?php echo $is_sticky_header_active ? esc_html__( 'ACTIVE', 'custom-damena-elementor-plugin' ) : esc_html__( 'DISABLED', 'custom-damena-elementor-plugin' ); ?>
							</span>
							<span><?php esc_html_e( 'Scope: .elementor-location-header & .sticky-menu', 'custom-damena-elementor-plugin' ); ?></span>
						</div>
					</div>
				</div>

				<!-- Live Preview & Shortcode Reference Card -->
				<div class="damena-cheatsheet-card">
					<h3>
						<span class="dashicons dashicons-visibility" style="vertical-align: text-top; margin-right: 6px;"></span>
						<?php esc_html_e( 'Fish Source Tag Shortcode — Live Preview & Cheat Sheet', 'custom-damena-elementor-plugin' ); ?>
					</h3>
					<p class="description">
						<?php esc_html_e( 'Insert these shortcodes into any Elementor Shortcode Widget, Post Loop, or Single Fish Product template:', 'custom-damena-elementor-plugin' ); ?>
					</p>

					<div class="damena-cheatsheet-grid">
						<!-- Wild Caught Preview -->
						<div class="damena-snippet-box">
							<div class="damena-snippet-box__title"><?php esc_html_e( 'Wild Caught (Dark Blue Ocean)', 'custom-damena-elementor-plugin' ); ?></div>
							<code>[damena_fish_source_tag source="wild-caught"]</code>
							<div class="damena-snippet-box__preview">
								<span class="damena-source-tags">
									<span class="damena-source-tag damena-source-tag--wild damena-source-tag--style-solid damena-source-tag--size-md">
										<span class="damena-source-tag__label"><?php esc_html_e( 'Wild Caught', 'custom-damena-elementor-plugin' ); ?></span>
									</span>
								</span>
							</div>
						</div>

						<!-- Farmed Fish Preview -->
						<div class="damena-snippet-box">
							<div class="damena-snippet-box__title"><?php esc_html_e( 'Farmed Fish (Emerald Green)', 'custom-damena-elementor-plugin' ); ?></div>
							<code>[damena_fish_source_tag source="farmed"]</code>
							<div class="damena-snippet-box__preview">
								<span class="damena-source-tags">
									<span class="damena-source-tag damena-source-tag--farmed damena-source-tag--style-solid damena-source-tag--size-md">
										<span class="damena-source-tag__label"><?php esc_html_e( 'Farmed Fish', 'custom-damena-elementor-plugin' ); ?></span>
									</span>
								</span>
							</div>
						</div>

						<!-- Pelagic Preview -->
						<div class="damena-snippet-box">
							<div class="damena-snippet-box__title"><?php esc_html_e( 'Pelagic (Oceanic Teal)', 'custom-damena-elementor-plugin' ); ?></div>
							<code>[damena_fish_source_tag source="pelagic"]</code>
							<div class="damena-snippet-box__preview">
								<span class="damena-source-tags">
									<span class="damena-source-tag damena-source-tag--pelagic damena-source-tag--style-solid damena-source-tag--size-md">
										<span class="damena-source-tag__label"><?php esc_html_e( 'Pelagic', 'custom-damena-elementor-plugin' ); ?></span>
									</span>
								</span>
							</div>
						</div>

						<!-- Demersal Preview -->
						<div class="damena-snippet-box">
							<div class="damena-snippet-box__title"><?php esc_html_e( 'Demersal (Coastal Amber)', 'custom-damena-elementor-plugin' ); ?></div>
							<code>[damena_fish_source_tag source="demersal"]</code>
							<div class="damena-snippet-box__preview">
								<span class="damena-source-tags">
									<span class="damena-source-tag damena-source-tag--demersal damena-source-tag--style-solid damena-source-tag--size-md">
										<span class="damena-source-tag__label"><?php esc_html_e( 'Demersal', 'custom-damena-elementor-plugin' ); ?></span>
									</span>
								</span>
							</div>
						</div>

						<!-- Combined Side-by-Side Preview -->
						<div class="damena-snippet-box">
							<div class="damena-snippet-box__title"><?php esc_html_e( 'Combined Sources (Side by Side)', 'custom-damena-elementor-plugin' ); ?></div>
							<code>[damena_fish_source_tag source="wild-caught, demersal"]</code>
							<div class="damena-snippet-box__preview">
								<span class="damena-source-tags">
									<span class="damena-source-tag damena-source-tag--wild damena-source-tag--style-solid damena-source-tag--size-md">
										<span class="damena-source-tag__label"><?php esc_html_e( 'Wild Caught', 'custom-damena-elementor-plugin' ); ?></span>
									</span>
									<span class="damena-source-tag damena-source-tag--demersal damena-source-tag--style-solid damena-source-tag--size-md">
										<span class="damena-source-tag__label"><?php esc_html_e( 'Demersal', 'custom-damena-elementor-plugin' ); ?></span>
									</span>
								</span>
							</div>
						</div>

						<!-- Automatic Detection Preview -->
						<div class="damena-snippet-box">
							<div class="damena-snippet-box__title"><?php esc_html_e( 'Auto-Detect from Current Post', 'custom-damena-elementor-plugin' ); ?></div>
							<code>[damena_fish_source_tag]</code>
							<div style="font-size: 12px; color: #64748b; margin-top: 6px;">
								<?php esc_html_e( 'Detects all assigned fish-source taxonomy terms or SCF fields automatically.', 'custom-damena-elementor-plugin' ); ?>
							</div>
						</div>
					</div>
				</div>

				<!-- Save Bar -->
				<div class="damena-settings-savebar">
					<div>
						<strong><?php esc_html_e( 'Save Changes', 'custom-damena-elementor-plugin' ); ?></strong>
						<div style="font-size: 12px; color: #64748b;"><?php esc_html_e( 'Settings are applied immediately across your Elementor templates.', 'custom-damena-elementor-plugin' ); ?></div>
					</div>
					<?php submit_button( esc_html__( 'Save Feature Settings', 'custom-damena-elementor-plugin' ), 'primary', 'submit', false ); ?>
				</div>
			</form>
		</div>
		<?php
	}
}
