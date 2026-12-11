<?php
/**
 * Plugin Name:       Damena Elementor Widget Extensions
 * Plugin URI:        https://tino.pw/
 * Description:       Custom Elementor widgets for Damena - interactive process timeline, dynamic workflows, mobile menu drawer widgets, buyer registration widget with HTML confirmation emails, and custom showcase widgets. Includes buyer accounts ([damena_account], [damena_reset_password], fallback [damena_register]) and login-state template gating for single fish products. Fully compatible with Elementor Free.
 * Version:           2.4.13
 * Author:            Valentino Jehaut
 * Author URI:        https://tino.pw/
 * Text Domain:       custom-damena-elementor-plugin
 * Domain Path:       /languages
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Elementor tested up to: 3.25.0
 * Elementor Pro tested up to: 3.25.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

define( 'DAMENA_EWE_VERSION', '2.4.13' );
define( 'DAMENA_EWE_FILE', __FILE__ );
define( 'DAMENA_EWE_PATH', plugin_dir_path( __FILE__ ) );
define( 'DAMENA_EWE_URL', plugin_dir_url( __FILE__ ) );
define( 'DAMENA_EWE_MINIMUM_ELEMENTOR_VERSION', '3.0.0' );
define( 'DAMENA_EWE_MINIMUM_PHP_VERSION', '7.4' );

/**
 * Main Extension Bootstrap & Verification.
 */
function damena_elementor_widget_extensions_init() {
	// Check for required PHP version.
	if ( version_compare( PHP_VERSION, DAMENA_EWE_MINIMUM_PHP_VERSION, '<' ) ) {
		add_action( 'admin_notices', 'damena_elementor_widget_extensions_fail_php_version' );
		return;
	}

	// Include and initialize core plugin manager (Settings, Shortcodes, Importers)
	require_once DAMENA_EWE_PATH . 'includes/class-plugin.php';
	\Damena_Elementor_Widgets\Plugin::instance();

	// Check if Elementor is installed and active.
	if ( ! did_action( 'elementor/loaded' ) ) {
		add_action( 'admin_notices', 'damena_elementor_widget_extensions_fail_load' );
		return;
	}

	// Check for required Elementor version.
	if ( version_compare( ELEMENTOR_VERSION, DAMENA_EWE_MINIMUM_ELEMENTOR_VERSION, '<' ) ) {
		add_action( 'admin_notices', 'damena_elementor_widget_extensions_fail_elementor_version' );
		return;
	}
}
add_action( 'plugins_loaded', 'damena_elementor_widget_extensions_init' );

/**
 * On activation, make sure the two gated fish product templates carry the
 * base Fish Product condition so login-state gating can switch between
 * them. Templates that already have conditions are never touched.
 */
register_activation_hook( DAMENA_EWE_FILE, function () {
	if ( ! defined( 'DAMENA_EWE_PATH' ) ) {
		define( 'DAMENA_EWE_PATH', plugin_dir_path( __FILE__ ) );
	}
	require_once DAMENA_EWE_PATH . 'includes/templates/class-damena-template-gating.php';
	\Damena_Elementor_Widgets\Templates\Damena_Template_Gating::assign_base_conditions();

	// Rebuild Elementor's generated CSS on the next request so widget
	// style changes ship with plugin updates immediately.
	if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->files_manager ) && method_exists( \Elementor\Plugin::$instance->files_manager, 'clear_cache' ) ) {
		\Elementor\Plugin::$instance->files_manager->clear_cache();
	}
} );

/**
 * Add direct Settings link on WordPress Plugins list.
 */
add_filter( 'plugin_action_links_' . plugin_basename( DAMENA_EWE_FILE ), function( $links ) {
	$settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=damena-settings' ) ) . '">' . esc_html__( 'Settings', 'custom-damena-elementor-plugin' ) . '</a>';
	array_unshift( $links, $settings_link );
	return $links;
} );

/**
 * Admin notice: Missing Elementor.
 */
function damena_elementor_widget_extensions_fail_load() {
	$screen = get_current_screen();
	if ( isset( $screen->parent_file ) && 'plugins.php' === $screen->parent_file && 'update' === $screen->id ) {
		return;
	}

	$plugin = 'elementor/elementor.php';
	if ( damena_elementor_widget_extensions_is_elementor_installed() ) {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		$activation_url = wp_nonce_url( 'plugins.php?action=activate&amp;plugin=' . $plugin . '&amp;plugin_status=all&amp;paged=1&amp;s', 'activate-plugin_' . $plugin );
		$message = sprintf(
			/* translators: 1: Plugin name, 2: Elementor activate link */
			esc_html__( '"%1$s" requires "%2$s" to be activated.', 'custom-damena-elementor-plugin' ),
			'<strong>' . esc_html__( 'Damena Elementor Widget Extensions', 'custom-damena-elementor-plugin' ) . '</strong>',
			'<strong><a href="' . esc_url( $activation_url ) . '">' . esc_html__( 'Elementor', 'custom-damena-elementor-plugin' ) . '</a></strong>'
		);
	} else {
		if ( ! current_user_can( 'install_plugins' ) ) {
			return;
		}
		$install_url = wp_nonce_url( self_admin_url( 'update.php?action=install-plugin&plugin=elementor' ), 'install-plugin_elementor' );
		$message = sprintf(
			/* translators: 1: Plugin name, 2: Elementor install link */
			esc_html__( '"%1$s" requires "%2$s" to be installed and activated.', 'custom-damena-elementor-plugin' ),
			'<strong>' . esc_html__( 'Damena Elementor Widget Extensions', 'custom-damena-elementor-plugin' ) . '</strong>',
			'<strong><a href="' . esc_url( $install_url ) . '">' . esc_html__( 'Elementor', 'custom-damena-elementor-plugin' ) . '</a></strong>'
		);
	}

	printf( '<div class="notice notice-warning is-dismissible"><p>%s</p></div>', wp_kses_post( $message ) );
}

/**
 * Admin notice: PHP version incompatibility.
 */
function damena_elementor_widget_extensions_fail_php_version() {
	$message = sprintf(
		/* translators: 1: Plugin name, 2: PHP version requirement, 3: Current PHP version */
		esc_html__( '"%1$s" requires PHP version %2$s+, current version is %3$s.', 'custom-damena-elementor-plugin' ),
		'<strong>' . esc_html__( 'Damena Elementor Widget Extensions', 'custom-damena-elementor-plugin' ) . '</strong>',
		DAMENA_EWE_MINIMUM_PHP_VERSION,
		PHP_VERSION
	);
	printf( '<div class="notice notice-error"><p>%s</p></div>', wp_kses_post( $message ) );
}

/**
 * Admin notice: Elementor version incompatibility.
 */
function damena_elementor_widget_extensions_fail_elementor_version() {
	$message = sprintf(
		/* translators: 1: Plugin name, 2: Elementor version requirement, 3: Current Elementor version */
		esc_html__( '"%1$s" requires Elementor version %2$s+, current version is %3$s.', 'custom-damena-elementor-plugin' ),
		'<strong>' . esc_html__( 'Damena Elementor Widget Extensions', 'custom-damena-elementor-plugin' ) . '</strong>',
		DAMENA_EWE_MINIMUM_ELEMENTOR_VERSION,
		ELEMENTOR_VERSION
	);
	printf( '<div class="notice notice-error"><p>%s</p></div>', wp_kses_post( $message ) );
}

/**
 * Helper to check if Elementor plugin file exists.
 */
if ( ! function_exists( 'damena_elementor_widget_extensions_is_elementor_installed' ) ) {
	function damena_elementor_widget_extensions_is_elementor_installed() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$file_path = 'elementor/elementor.php';
		$installed_plugins = get_plugins();
		return isset( $installed_plugins[ $file_path ] );
	}
}
