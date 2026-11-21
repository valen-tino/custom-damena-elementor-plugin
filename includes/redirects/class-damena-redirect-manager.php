<?php
namespace Damena_Elementor_Widgets\Redirects;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Damena Redirect Manager
 *
 * Handles custom URL routing and redirects for Damena custom post types.
 * Redirects the base /fish-product/ archive URL to /products/,
 * while keeping single product URLs (e.g. /fish-product/barramundi/) completely untouched.
 */
class Damena_Redirect_Manager {

	/**
	 * Single instance.
	 *
	 * @var Damena_Redirect_Manager|null
	 */
	private static $instance = null;

	/**
	 * Get Instance.
	 *
	 * @return Damena_Redirect_Manager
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
		add_action( 'template_redirect', [ $this, 'handle_fish_product_archive_redirect' ] );
	}

	/**
	 * Redirect base /fish-product/ archive to /products/.
	 * Single products (e.g. /fish-product/barramundi/) are NOT touched.
	 */
	public function handle_fish_product_archive_redirect() {
		// 1. NEVER redirect single fish product pages
		if ( function_exists( 'is_singular' ) && is_singular( 'fish-product' ) ) {
			return;
		}

		$should_redirect = false;

		// 2. Check if this is the WordPress post type archive for fish-product
		if ( function_exists( 'is_post_type_archive' ) && is_post_type_archive( 'fish-product' ) ) {
			$should_redirect = true;
		}

		// 3. Exact URL Path check for /fish-product or /fish-product/ (with or without pagination)
		if ( ! $should_redirect ) {
			$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
			$path_only   = trim( (string) parse_url( $request_uri, PHP_URL_PATH ), '/' );

			// Matches 'fish-product' or pagination 'fish-product/page/2'
			if ( 'fish-product' === $path_only || 0 === strpos( $path_only, 'fish-product/page/' ) ) {
				$should_redirect = true;
			}
		}

		if ( $should_redirect ) {
			$target_url = apply_filters( 'damena_fish_product_archive_redirect_url', home_url( '/products/' ) );
			wp_safe_redirect( $target_url, 301 );
			if ( ! defined( 'DAMENA_TESTING' ) ) {
				exit;
			}
		}
	}
}
