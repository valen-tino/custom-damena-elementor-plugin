<?php
namespace Damena_Elementor_Widgets;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Main Plugin Class (Singleton).
 *
 * Adheres to modular architecture, registering widgets, categories,
 * shortcodes, admin settings, and scoped assets.
 */
final class Plugin {

	/**
	 * Single Instance reference.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get Instance.
	 *
	 * @return Plugin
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
		$this->init_hooks();
	}

	/**
	 * Check if a plugin feature is active.
	 *
	 * @param string $feature_key Feature identifier.
	 * @param bool   $default     Default value.
	 * @return bool
	 */
	public static function is_feature_enabled( $feature_key, $default = true ) {
		require_once DAMENA_EWE_PATH . 'includes/admin/class-damena-admin-settings.php';
		return \Damena_Elementor_Widgets\Admin\Damena_Admin_Settings::is_feature_enabled( $feature_key, $default );
	}

	/**
	 * Initialize plugin hooks.
	 */
	private function init_hooks() {
		// Internationalization
		add_action( 'init', [ $this, 'i18n' ] );

		// Load Feature Manager (Admin Options Page)
		if ( is_admin() ) {
			require_once DAMENA_EWE_PATH . 'includes/admin/class-damena-admin-settings.php';
			\Damena_Elementor_Widgets\Admin\Damena_Admin_Settings::instance();
		}

		// Load Shortcodes if feature is enabled
		if ( self::is_feature_enabled( 'shortcode_fish_source_tag' ) ) {
			require_once DAMENA_EWE_PATH . 'includes/shortcodes/class-damena-shortcodes.php';
			\Damena_Elementor_Widgets\Shortcodes\Damena_Shortcodes::instance();
		}

		// Load Fish Products Batch Importer if feature is enabled
		if ( ( is_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) ) && self::is_feature_enabled( 'tool_fish_importer' ) ) {
			require_once DAMENA_EWE_PATH . 'includes/importer/class-damena-fish-importer.php';
			require_once DAMENA_EWE_PATH . 'includes/importer/class-damena-fish-importer-admin.php';
			\Damena_Elementor_Widgets\Importer\Damena_Fish_Importer_Admin::instance();
		}

		// Load Elementor Query Manager (Related Fish Products Query IDs)
		require_once DAMENA_EWE_PATH . 'includes/queries/class-damena-query-manager.php';
		\Damena_Elementor_Widgets\Queries\Damena_Query_Manager::instance();

		// Load URL Redirect Manager if feature is enabled
		if ( self::is_feature_enabled( 'redirect_fish_product_archive' ) ) {
			require_once DAMENA_EWE_PATH . 'includes/redirects/class-damena-redirect-manager.php';
			\Damena_Elementor_Widgets\Redirects\Damena_Redirect_Manager::instance();
		}

		// Load Buyer Accounts (and its form guard) if feature is enabled
		if ( self::is_feature_enabled( 'feature_buyer_accounts' ) ) {
			require_once DAMENA_EWE_PATH . 'includes/security/class-damena-form-guard.php';
			require_once DAMENA_EWE_PATH . 'includes/accounts/class-damena-buyer-accounts.php';
			\Damena_Elementor_Widgets\Accounts\Damena_Buyer_Accounts::instance();
		}

		// Load Registration Form Handler (AJAX + POST fallback + dynamic cache opt-out)
		if ( self::is_feature_enabled( 'widget_register_form' ) ) {
			require_once DAMENA_EWE_PATH . 'includes/security/class-damena-form-guard.php';
			require_once DAMENA_EWE_PATH . 'includes/accounts/class-damena-magic-link.php';
			require_once DAMENA_EWE_PATH . 'includes/accounts/class-damena-register-handler.php';
			\Damena_Elementor_Widgets\Accounts\Damena_Register_Handler::instance();
		}

		// Load Fish Product Template Gating if feature is enabled
		if ( self::is_feature_enabled( 'feature_fish_template_gating' ) ) {
			require_once DAMENA_EWE_PATH . 'includes/templates/class-damena-template-gating.php';
			\Damena_Elementor_Widgets\Templates\Damena_Template_Gating::instance();
		}

		// Load Lottie Preloader if feature is enabled
		if ( self::is_feature_enabled( 'feature_preloader' ) ) {
			require_once DAMENA_EWE_PATH . 'includes/preloader/class-damena-preloader.php';
			\Damena_Elementor_Widgets\Preloader\Damena_Preloader::instance();
		}

		// Load Contact & Quote Form Hijacker if feature is enabled
		if ( self::is_feature_enabled( 'feature_contact_forms' ) ) {
			require_once DAMENA_EWE_PATH . 'includes/forms/class-damena-contact-forms.php';
			\Damena_Elementor_Widgets\Forms\Damena_Contact_Forms::instance();
		}

		// Load Quote -> Register bridge (prefill link + quote email disclaimer)
		if ( self::is_feature_enabled( 'feature_contact_forms' ) && self::is_feature_enabled( 'widget_register_form' ) ) {
			require_once DAMENA_EWE_PATH . 'includes/forms/class-damena-quote-register-bridge.php';
			\Damena_Elementor_Widgets\Forms\Damena_Quote_Register_Bridge::instance();
		}

		// Register custom Elementor Category
		add_action( 'elementor/elements/categories_registered', [ $this, 'register_category' ] );

		// Register Widgets (Elementor 3.5+ uses elementor/widgets/register)
		add_action( 'elementor/widgets/register', [ $this, 'register_widgets' ] );
		// Legacy fallback
		add_action( 'elementor/widgets/widgets_registered', [ $this, 'register_widgets_legacy' ] );

		// Register Frontend Scripts & Styles
		add_action( 'wp_enqueue_scripts', [ $this, 'register_assets' ] );
		add_action( 'elementor/frontend/after_register_scripts', [ $this, 'register_assets' ] );
		add_action( 'elementor/frontend/after_register_styles', [ $this, 'register_assets' ] );
		add_action( 'elementor/frontend/after_enqueue_styles', [ $this, 'enqueue_elementor_preview_assets' ] );
		add_action( 'elementor/preview/enqueue_styles', [ $this, 'enqueue_elementor_preview_assets' ] );
		add_action( 'elementor/preview/enqueue_scripts', [ $this, 'enqueue_elementor_preview_assets' ] );
		add_action( 'elementor/editor/after_enqueue_scripts', [ $this, 'enqueue_editor_assets' ] );
	}

	/**
	 * Load Textdomain.
	 */
	public function i18n() {
		load_plugin_textdomain( 'custom-damena-elementor-plugin', false, dirname( plugin_basename( DAMENA_EWE_FILE ) ) . '/languages' );
	}

	/**
	 * Register Custom Elementor Category.
	 *
	 * @param \Elementor\Elements_Manager $elements_manager
	 */
	public function register_category( $elements_manager ) {
		$elements_manager->add_category(
			'damena-elements',
			[
				'title' => esc_html__( 'Damena Elements', 'custom-damena-elementor-plugin' ),
				'icon'  => 'eicon-folder',
			]
		);
	}

	/**
	 * Return list of widgets in this extension.
	 * Only registers widgets whose feature toggle is enabled.
	 *
	 * @return array<string, string> Widget Class Name => File name inside includes/widgets/
	 */
	private function get_registered_widget_map() {
		$widgets = [];

		if ( self::is_feature_enabled( 'widget_process_timeline' ) ) {
			$widgets['Damena_Process_Timeline'] = 'class-damena-process-timeline.php';
		}

		if ( self::is_feature_enabled( 'widget_fish_gallery' ) ) {
			$widgets['Damena_Fish_Gallery'] = 'class-damena-fish-gallery.php';
		}

		if ( self::is_feature_enabled( 'widget_auth_bar' ) ) {
			$widgets['Damena_Auth_Bar'] = 'class-damena-auth-bar.php';
		}

		if ( self::is_feature_enabled( 'widget_register_form' ) ) {
			$widgets['Damena_Register_Form'] = 'class-damena-register-form.php';
		}

		if ( self::is_feature_enabled( 'widget_mobile_menu' ) ) {
			$widgets['Damena_Mobile_Menu']       = 'class-damena-mobile-menu.php';
			$widgets['Damena_Mobile_Menu_Close'] = 'class-damena-mobile-menu-close.php';
		}

		if ( self::is_feature_enabled( 'widget_hero_section' ) ) {
			$widgets['Damena_Hero_Section'] = 'class-damena-hero-section.php';
		}

		if ( self::is_feature_enabled( 'widget_button' ) && trait_exists( '\Elementor\Includes\Widgets\Traits\Button_Trait' ) ) {
			$widgets['Damena_Button'] = 'class-damena-button.php';
		}

		return $widgets;
	}

	/**
	 * Register Widgets with Elementor 3.5+.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager
	 */
	public function register_widgets( $widgets_manager ) {
		foreach ( $this->get_registered_widget_map() as $class_name => $file_name ) {
			$file_path = DAMENA_EWE_PATH . 'includes/widgets/' . $file_name;
			if ( file_exists( $file_path ) ) {
				require_once $file_path;
				$full_class = __NAMESPACE__ . '\\Widgets\\' . $class_name;
				if ( class_exists( $full_class ) ) {
					$widgets_manager->register( new $full_class() );
				}
			}
		}
	}

	/**
	 * Legacy Widget Registration fallback (Elementor < 3.5).
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager
	 */
	public function register_widgets_legacy( $widgets_manager ) {
		if ( did_action( 'elementor/widgets/register' ) ) {
			return; // Avoid duplicate registration
		}
		foreach ( $this->get_registered_widget_map() as $class_name => $file_name ) {
			$file_path = DAMENA_EWE_PATH . 'includes/widgets/' . $file_name;
			if ( file_exists( $file_path ) ) {
				require_once $file_path;
				$full_class = __NAMESPACE__ . '\\Widgets\\' . $class_name;
				if ( class_exists( $full_class ) ) {
					$widgets_manager->register_widget_type( new $full_class() );
				}
			}
		}
	}

	/**
	 * Build a file-mtime cache-busting asset version string.
	 *
	 * @param string $relative_path Path relative to the plugin root directory.
	 * @return string
	 */
	private function get_asset_version( $relative_path ) {
		$full_path = DAMENA_EWE_PATH . ltrim( $relative_path, '/' );
		if ( file_exists( $full_path ) ) {
			return DAMENA_EWE_VERSION . '.' . (string) filemtime( $full_path );
		}

		return DAMENA_EWE_VERSION;
	}

	/**
	 * Register Scripts & Styles.
	 */
	public function register_assets() {
		// Plus Jakarta Sans Google Fonts
		wp_register_style(
			'damena-google-fonts',
			'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap',
			[],
			DAMENA_EWE_VERSION
		);

		// Fish Source Tags Pill Stylesheet
		wp_register_style(
			'damena-fish-tags',
			DAMENA_EWE_URL . 'assets/css/damena-fish-tags.css',
			[ 'damena-google-fonts' ],
			$this->get_asset_version( 'assets/css/damena-fish-tags.css' )
		);

		// Eagerly enqueue on frontend so it is available for Loop Grids and Loop Items
		if ( self::is_feature_enabled( 'shortcode_fish_source_tag' ) ) {
			wp_enqueue_style( 'damena-fish-tags' );
		}

		// Process Timeline Styles & Scripts (if widget is enabled)
		if ( self::is_feature_enabled( 'widget_process_timeline' ) ) {
			wp_register_style(
				'damena-process-timeline',
				DAMENA_EWE_URL . 'assets/css/damena-process-timeline.css',
				[ 'damena-google-fonts' ],
				$this->get_asset_version( 'assets/css/damena-process-timeline.css' )
			);

			wp_register_script(
				'damena-process-timeline',
				DAMENA_EWE_URL . 'assets/js/damena-process-timeline.js',
				[ 'jquery' ],
				$this->get_asset_version( 'assets/js/damena-process-timeline.js' ),
				true
			);
		}

		// Fish Gallery Styles & Scripts (if widget is enabled)
		if ( self::is_feature_enabled( 'widget_fish_gallery' ) ) {
			wp_register_style(
				'damena-fish-gallery',
				DAMENA_EWE_URL . 'assets/css/damena-fish-gallery.css',
				[ 'damena-google-fonts' ],
				$this->get_asset_version( 'assets/css/damena-fish-gallery.css' )
			);

			wp_register_script(
				'damena-fish-gallery',
				DAMENA_EWE_URL . 'assets/js/damena-fish-gallery.js',
				[ 'jquery' ],
				$this->get_asset_version( 'assets/js/damena-fish-gallery.js' ),
				true
			);
		}

		// Auth Bar Styles & Scripts (if widget is enabled)
		if ( self::is_feature_enabled( 'widget_auth_bar' ) ) {
			wp_register_style(
				'damena-auth-bar',
				DAMENA_EWE_URL . 'assets/css/damena-auth-bar.css',
				[ 'damena-google-fonts' ],
				$this->get_asset_version( 'assets/css/damena-auth-bar.css' )
			);

			wp_register_script(
				'damena-auth-bar',
				DAMENA_EWE_URL . 'assets/js/damena-auth-bar.js',
				[ 'jquery' ],
				$this->get_asset_version( 'assets/js/damena-auth-bar.js' ),
				true
			);
		}

		// Register Form Widget Styles & Scripts (if widget is enabled)
		if ( self::is_feature_enabled( 'widget_register_form' ) ) {
			wp_register_style(
				'damena-register-form',
				DAMENA_EWE_URL . 'assets/css/damena-register-form.css',
				[ 'damena-google-fonts' ],
				$this->get_asset_version( 'assets/css/damena-register-form.css' )
			);

			wp_register_script(
				'damena-register-form',
				DAMENA_EWE_URL . 'assets/js/damena-register-form.js',
				[ 'jquery' ],
				$this->get_asset_version( 'assets/js/damena-register-form.js' ),
				true
			);

			wp_localize_script(
				'damena-register-form',
				'damenaRegisterFormConfig',
				[
					'ajaxUrl'         => admin_url( 'admin-ajax.php' ),
					'ajaxAction'      => \Damena_Elementor_Widgets\Accounts\Damena_Register_Handler::AJAX_ACTION,
					'submittingLabel' => __( 'Creating account...', 'custom-damena-elementor-plugin' ),
					'resendLabel'     => __( 'Resend login link', 'custom-damena-elementor-plugin' ),
					'messages'        => \Damena_Elementor_Widgets\Accounts\Damena_Register_Handler::get_default_messages(),
				]
			);
		}

		// Mobile Menu Open & Close Widgets Styles & Scripts (if enabled)
		if ( self::is_feature_enabled( 'widget_mobile_menu' ) ) {
			wp_register_style(
				'damena-mobile-menu',
				DAMENA_EWE_URL . 'assets/css/damena-mobile-menu.css',
				[ 'damena-google-fonts' ],
				$this->get_asset_version( 'assets/css/damena-mobile-menu.css' )
			);

			wp_register_script(
				'damena-mobile-menu',
				DAMENA_EWE_URL . 'assets/js/damena-mobile-menu.js',
				[ 'jquery' ],
				$this->get_asset_version( 'assets/js/damena-mobile-menu.js' ),
				true
			);
		}

		// Shared Link Tooltip Utility (Hero Section & Damena Button)
		if ( self::is_feature_enabled( 'widget_hero_section' ) || self::is_feature_enabled( 'widget_button' ) ) {
			wp_register_script(
				'damena-link-tooltip',
				DAMENA_EWE_URL . 'assets/js/damena-link-tooltip.js',
				[],
				$this->get_asset_version( 'assets/js/damena-link-tooltip.js' ),
				true
			);
		}

		// Hero Section Styles & Scripts (if widget is enabled)
		if ( self::is_feature_enabled( 'widget_hero_section' ) ) {
			wp_register_style(
				'damena-hero-section',
				DAMENA_EWE_URL . 'assets/css/damena-hero-section.css',
				[ 'damena-google-fonts' ],
				$this->get_asset_version( 'assets/css/damena-hero-section.css' )
			);

			wp_register_script(
				'damena-hero-section',
				DAMENA_EWE_URL . 'assets/js/damena-hero-section.js',
				[ 'jquery', 'damena-link-tooltip' ],
				$this->get_asset_version( 'assets/js/damena-hero-section.js' ),
				true
			);
		}

		// Damena Button Styles & Scripts (if widget is enabled)
		if ( self::is_feature_enabled( 'widget_button' ) ) {
			wp_register_style(
				'damena-button',
				DAMENA_EWE_URL . 'assets/css/damena-button.css',
				[ 'damena-google-fonts' ],
				$this->get_asset_version( 'assets/css/damena-button.css' )
			);

			wp_register_script(
				'damena-button',
				DAMENA_EWE_URL . 'assets/js/damena-button.js',
				[ 'jquery', 'damena-link-tooltip' ],
				$this->get_asset_version( 'assets/js/damena-button.js' ),
				true
			);
		}

		// Font Awesome for widget icons (Hero Section, Button, Auth Bar, and Mobile Menu Open/Close).
		// The site never loads FA by itself, and Elementor only registers its icon
		// styles through icon machinery these widgets bypass, so the styles are
		// registered here (the same files Elementor ships) and enqueued on the front end.
		if ( self::is_feature_enabled( 'widget_hero_section' ) || self::is_feature_enabled( 'widget_button' ) || self::is_feature_enabled( 'widget_auth_bar' ) || self::is_feature_enabled( 'widget_mobile_menu' ) ) {
			if ( defined( 'ELEMENTOR__FILE__' ) ) {
				$fa_ver = defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '5.15';
				if ( ! wp_style_is( 'elementor-icons-fa-regular', 'registered' ) ) {
					wp_register_style(
						'elementor-icons-fa-regular',
						plugins_url( 'assets/lib/font-awesome/css/regular.min.css', ELEMENTOR__FILE__ ),
						[],
						$fa_ver
					);
				}
				if ( ! wp_style_is( 'elementor-icons-fa-solid', 'registered' ) ) {
					wp_register_style(
						'elementor-icons-fa-solid',
						plugins_url( 'assets/lib/font-awesome/css/solid.min.css', ELEMENTOR__FILE__ ),
						[],
						$fa_ver
					);
				}
				if ( ! is_admin() ) {
					wp_enqueue_style( 'elementor-icons-fa-regular' );
					wp_enqueue_style( 'elementor-icons-fa-solid' );
				}
			}
		}

		// Site-Wide Micro-Interactions & Transitions
		wp_register_style(
			'damena-micro-interactions',
			DAMENA_EWE_URL . 'assets/css/damena-micro-interactions.css',
			[],
			$this->get_asset_version( 'assets/css/damena-micro-interactions.css' )
		);

		if ( self::is_feature_enabled( 'feature_micro_interactions' ) ) {
			wp_enqueue_style( 'damena-micro-interactions' );
		}

		// Sticky Header Scroll Safeguard
		if ( self::is_feature_enabled( 'feature_sticky_header' ) ) {
			$sticky_cfg = \Damena_Elementor_Widgets\Admin\Damena_Admin_Settings::get_sticky_header_config();

			wp_register_style(
				'damena-sticky-header',
				DAMENA_EWE_URL . 'assets/css/damena-sticky-header.css',
				[],
				$this->get_asset_version( 'assets/css/damena-sticky-header.css' )
			);
			wp_add_inline_style(
				'damena-sticky-header',
				':root { --damena-sticky-header-bg: ' . $sticky_cfg['bg_color'] . '; }'
			);

			wp_register_script(
				'damena-sticky-header',
				DAMENA_EWE_URL . 'assets/js/damena-sticky-header.js',
				[],
				$this->get_asset_version( 'assets/js/damena-sticky-header.js' ),
				true
			);
			wp_localize_script(
				'damena-sticky-header',
				'damenaStickyHeaderConfig',
				[
					'scrollOffset' => $sticky_cfg['scroll_offset'],
				]
			);

			if ( ! is_admin() ) {
				wp_enqueue_style( 'damena-sticky-header' );
				wp_enqueue_script( 'damena-sticky-header' );
			}
		}

		// Contact & Quote Form Enhancements (enqueued on demand by pre_render and in previews)
		if ( self::is_feature_enabled( 'feature_contact_forms' ) ) {
			wp_register_style(
				'damena-contact-forms',
				DAMENA_EWE_URL . 'assets/css/damena-contact-forms.css',
				[ 'damena-google-fonts' ],
				$this->get_asset_version( 'assets/css/damena-contact-forms.css' )
			);

			wp_register_script(
				'damena-contact-forms',
				DAMENA_EWE_URL . 'assets/js/damena-contact-forms.js',
				[ 'jquery' ],
				$this->get_asset_version( 'assets/js/damena-contact-forms.js' ),
				true
			);
		}
	}

	/**
	 * Enqueue Assets in Elementor Preview Iframe & Loop Item Canvas.
	 */
	public function enqueue_elementor_preview_assets() {
		wp_enqueue_style( 'damena-google-fonts' );

		if ( self::is_feature_enabled( 'shortcode_fish_source_tag' ) ) {
			wp_enqueue_style( 'damena-fish-tags' );
		}

		if ( self::is_feature_enabled( 'widget_process_timeline' ) ) {
			wp_enqueue_style( 'damena-process-timeline' );
			wp_enqueue_script( 'damena-process-timeline' );
		}

		if ( self::is_feature_enabled( 'widget_fish_gallery' ) ) {
			wp_enqueue_style( 'damena-fish-gallery' );
			wp_enqueue_script( 'damena-fish-gallery' );
		}

		if ( self::is_feature_enabled( 'widget_auth_bar' ) ) {
			wp_enqueue_style( 'damena-auth-bar' );
			wp_enqueue_script( 'damena-auth-bar' );
		}

		if ( self::is_feature_enabled( 'widget_register_form' ) ) {
			wp_enqueue_style( 'damena-register-form' );
			wp_enqueue_script( 'damena-register-form' );
		}

		if ( self::is_feature_enabled( 'widget_mobile_menu' ) ) {
			wp_enqueue_style( 'damena-mobile-menu' );
			wp_enqueue_script( 'damena-mobile-menu' );
		}

		if ( self::is_feature_enabled( 'widget_hero_section' ) || self::is_feature_enabled( 'widget_button' ) ) {
			wp_enqueue_script( 'damena-link-tooltip' );
		}

		if ( self::is_feature_enabled( 'widget_hero_section' ) ) {
			wp_enqueue_style( 'damena-hero-section' );
			wp_enqueue_script( 'damena-hero-section' );
		}

		if ( self::is_feature_enabled( 'widget_button' ) ) {
			wp_enqueue_style( 'damena-button' );
			wp_enqueue_script( 'damena-button' );
		}

		if ( self::is_feature_enabled( 'feature_micro_interactions' ) ) {
			wp_enqueue_style( 'damena-micro-interactions' );
		}

		if ( self::is_feature_enabled( 'feature_sticky_header' ) ) {
			wp_enqueue_style( 'damena-sticky-header' );
			wp_enqueue_script( 'damena-sticky-header' );
		}

		if ( self::is_feature_enabled( 'feature_contact_forms' ) && class_exists( '\Damena_Elementor_Widgets\Forms\Damena_Contact_Forms' ) ) {
			\Damena_Elementor_Widgets\Forms\Damena_Contact_Forms::instance()->enqueue_assets();
		}
	}

	/**
	 * Enqueue Editor Assets for live preview canvas.
	 */
	public function enqueue_editor_assets() {
		wp_enqueue_style( 'damena-google-fonts' );
		wp_enqueue_style( 'damena-fish-tags' );

		if ( self::is_feature_enabled( 'widget_process_timeline' ) ) {
			wp_enqueue_style( 'damena-process-timeline' );
			wp_enqueue_script( 'damena-process-timeline' );
		}

		if ( self::is_feature_enabled( 'widget_fish_gallery' ) ) {
			wp_enqueue_style( 'damena-fish-gallery' );
			wp_enqueue_script( 'damena-fish-gallery' );
		}

		if ( self::is_feature_enabled( 'widget_auth_bar' ) ) {
			wp_enqueue_style( 'damena-auth-bar' );
			wp_enqueue_script( 'damena-auth-bar' );
		}

		if ( self::is_feature_enabled( 'widget_register_form' ) ) {
			wp_enqueue_style( 'damena-register-form' );
			wp_enqueue_script( 'damena-register-form' );
		}

		if ( self::is_feature_enabled( 'widget_mobile_menu' ) ) {
			wp_enqueue_style( 'damena-mobile-menu' );
			wp_enqueue_script( 'damena-mobile-menu' );
		}

		if ( self::is_feature_enabled( 'widget_hero_section' ) || self::is_feature_enabled( 'widget_button' ) ) {
			wp_enqueue_script( 'damena-link-tooltip' );
		}

		if ( self::is_feature_enabled( 'widget_hero_section' ) ) {
			wp_enqueue_style( 'damena-hero-section' );
			wp_enqueue_script( 'damena-hero-section' );
		}

		if ( self::is_feature_enabled( 'widget_button' ) ) {
			wp_enqueue_style( 'damena-button' );
			wp_enqueue_script( 'damena-button' );
		}

		if ( self::is_feature_enabled( 'feature_micro_interactions' ) ) {
			wp_enqueue_style( 'damena-micro-interactions' );
		}

		if ( self::is_feature_enabled( 'feature_sticky_header' ) ) {
			wp_enqueue_style( 'damena-sticky-header' );
			wp_enqueue_script( 'damena-sticky-header' );
		}

		if ( self::is_feature_enabled( 'feature_contact_forms' ) && class_exists( '\Damena_Elementor_Widgets\Forms\Damena_Contact_Forms' ) ) {
			\Damena_Elementor_Widgets\Forms\Damena_Contact_Forms::instance()->enqueue_assets();
		}
	}
}
