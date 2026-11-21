<?php
namespace Damena_Elementor_Widgets\Templates;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Damena Template Gating
 *
 * Elementor's Theme Builder (PRO Elements) has no built-in "logged in /
 * logged out" display conditions for single fish products, so this module
 * supplies them at runtime:
 *
 * - Logged-in visitors:  the Limited template is hidden, the Full template applies.
 * - Logged-out visitors: the Full template is hidden, the Limited template applies.
 *
 * Both templates must carry the same base condition
 * ( Singular > Fish Product, stored as include/singular/fish-product ).
 * The base condition is assigned automatically on plugin activation for any
 * of the two templates that have no conditions saved yet; whatever a site
 * admin saves manually is always left untouched afterwards.
 *
 * How it works: the Theme Builder resolves location templates from a
 * persistent option ( elementor_pro_theme_builder_conditions ), which it
 * loads into memory once, at plugin boot, before the main query exists.
 * This module filters that option at read time on single fish product
 * front-end requests and removes the template that must not apply for the
 * current visitor's login state. The option itself is never written to, so
 * the Elementor editor, its AJAX and REST flows, and any cache
 * regeneration keep working with the full, unfiltered condition set.
 */
class Damena_Template_Gating {

	/**
	 * The Theme Builder's conditions cache option (PRO Elements).
	 */
	const THEME_BUILDER_OPTION = 'elementor_pro_theme_builder_conditions';

	/**
	 * Template IDs by role.
	 * Full = shown to logged-in buyers. Limited = shown to logged-out guests.
	 */
	const DEFAULT_FULL_TEMPLATE_ID    = 769;
	const DEFAULT_LIMITED_TEMPLATE_ID = 1096;

	/**
	 * Single instance.
	 *
	 * @var Damena_Template_Gating|null
	 */
	private static $instance = null;

	/**
	 * Guard so a stale cache is regenerated at most once per request.
	 *
	 * @var bool
	 */
	private static $regenerated = false;

	/**
	 * Get Instance.
	 *
	 * @return Damena_Template_Gating
	 */
	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 *
	 * The option filter must be registered before PRO Elements boots (it
	 * loads on plugins_loaded, after this plugin in alphabetical order) so
	 * it is in place when the Theme Builder first reads its conditions
	 * cache.
	 */
	private function __construct() {
		add_filter( 'option_' . self::THEME_BUILDER_OPTION, [ $this, 'filter_conditions_option' ] );
	}

	/**
	 * Template IDs used by the gating logic.
	 *
	 * @return array{ full: int, limited: int }
	 */
	public static function get_template_ids() {
		return apply_filters(
			'damena_fish_template_gating_ids',
			[
				'full'    => self::DEFAULT_FULL_TEMPLATE_ID,
				'limited' => self::DEFAULT_LIMITED_TEMPLATE_ID,
			]
		);
	}

	/**
	 * The base condition both templates must share.
	 *
	 * @return array
	 */
	public static function get_base_condition() {
		return apply_filters(
			'damena_fish_template_gating_base_condition',
			[
				[
					'type'     => 'include',
					'name'     => 'singular',
					'sub_name' => 'fish-product',
					'sub_id'   => '',
				],
			]
		);
	}

	/**
	 * Assign the base fish-product condition to any gated template that has
	 * no display conditions saved, then refresh the Theme Builder's
	 * conditions cache so both templates resolve immediately. Runs on
	 * plugin activation. Templates that already have conditions (including
	 * manually cleared ones set later by an admin) are never overwritten.
	 */
	public static function assign_base_conditions() {
		$ids = self::get_template_ids();

		foreach ( [ $ids['full'], $ids['limited'] ] as $template_id ) {
			$template_id = (int) $template_id;
			if ( $template_id < 1 || 'elementor_library' !== get_post_type( $template_id ) ) {
				continue;
			}

			$existing = get_post_meta( $template_id, '_elementor_conditions', true );
			if ( ! empty( $existing ) ) {
				continue;
			}

			update_post_meta( $template_id, '_elementor_conditions', self::get_base_condition() );
		}

		self::regenerate_theme_builder_cache();
	}

	/**
	 * Ask the Theme Builder (PRO Elements) to rebuild its persistent
	 * conditions cache from the saved post meta. No-op when the class is
	 * not available.
	 */
	public static function regenerate_theme_builder_cache() {
		if ( ! class_exists( '\ElementorPro\Modules\ThemeBuilder\Classes\Conditions_Cache' ) ) {
			return false;
		}

		$cache = new \ElementorPro\Modules\ThemeBuilder\Classes\Conditions_Cache();
		$cache->regenerate();

		return true;
	}

	/**
	 * Should the runtime filter run on this request?
	 *
	 * Deliberately independent of the main query: the Theme Builder reads
	 * its conditions option at plugin boot, long before the query is
	 * parsed, so the check is URL based (with a query-based fallback for
	 * non-pretty permalinks). The Elementor editor, its AJAX preview, REST
	 * routes, cron and CLI always see the unfiltered conditions.
	 *
	 * @return bool
	 */
	private function is_gated_request() {
		if ( wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return false;
		}
		if ( ( defined( 'DOING_AJAX' ) && DOING_AJAX ) || ( defined( 'WP_CLI' ) && WP_CLI ) || ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) ) {
			return false;
		}
		if ( is_admin() ) {
			return false;
		}

		// Elementor editor previews force a template via URL; never gate them.
		if ( isset( $_GET['preview'] ) || isset( $_GET['theme_template_id'] ) ) {
			return false;
		}

		// Pretty permalinks: single fish products live at /fish-product/{slug}.
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$path = trim( (string) parse_url( $uri, PHP_URL_PATH ), '/' );

		if ( (bool) preg_match( '#^fish-product/[^/]+$#', $path ) ) {
			return true;
		}

		// Non-pretty permalinks and late reads once the query exists.
		if ( did_action( 'wp' ) && is_singular( 'fish-product' ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Normalize a condition list for comparison: strings only, sorted, keys
	 * discarded, so meta and cache values compare equal regardless of order
	 * or internal format differences.
	 *
	 * @param mixed $conditions Condition list (array of strings or of arrays).
	 * @return array
	 */
	private static function normalize_conditions( $conditions ) {
		if ( ! is_array( $conditions ) ) {
			return [];
		}

		$flat = [];
		foreach ( $conditions as $condition ) {
			if ( is_string( $condition ) ) {
				$flat[] = $condition;
			} elseif ( is_array( $condition ) ) {
				// Object form (type/name/sub_name/sub_id) back to slash form.
				$flat[] = rtrim( implode( '/', [
					isset( $condition['type'] ) ? $condition['type'] : '',
					isset( $condition['name'] ) ? $condition['name'] : '',
					isset( $condition['sub_name'] ) ? $condition['sub_name'] : '',
					isset( $condition['sub_id'] ) ? $condition['sub_id'] : '',
				] ), '/' );
			}
		}

		sort( $flat );

		return $flat;
	}

	/**
	 * Filter the Theme Builder's conditions cache per login state.
	 *
	 * Removes the template hidden from the current visitor, so the Theme
	 * Builder's location resolution only finds the intended one. Read-only
	 * for the gating itself, with one self-healing exception: if the cache
	 * is missing one of the two gated templates (it can go stale when
	 * conditions are written outside the editor UI), it is regenerated once
	 * from the saved post meta via the Theme Builder's own cache class.
	 *
	 * @param mixed $value The cached conditions, keyed by location.
	 * @return mixed
	 */
	public function filter_conditions_option( $value ) {
		if ( ! $this->is_gated_request() ) {
			return $value;
		}
		if ( ! is_array( $value ) ) {
			return $value;
		}

		$ids        = self::get_template_ids();
		$full_id    = (int) $ids['full'];
		$limited_id = (int) $ids['limited'];

		if ( $full_id < 1 && $limited_id < 1 ) {
			return $value;
		}

		// Collect the template IDs currently present in the cache, plus the
		// cached condition strings for the gated templates.
		$present  = [];
		$cached   = [];
		foreach ( $value as $templates ) {
			if ( is_array( $templates ) ) {
				foreach ( $templates as $template_id => $conditions ) {
					$present[ (int) $template_id ] = true;
					if ( (int) $template_id === $full_id || (int) $template_id === $limited_id ) {
						$cached[ (int) $template_id ] = $conditions;
					}
				}
			}
		}

		// Self-heal a stale cache: both gated templates must be present,
		// and their cached conditions must match the saved post meta. The
		// Theme Builder only refreshes its own cache from editor saves, so
		// conditions written by other tools (REST, WP-CLI, imports) can
		// drift; regenerate once when they do.
		$stale = false;

		foreach ( [ 'full' => $full_id, 'limited' => $limited_id ] as $role_id ) {
			if ( $role_id < 1 ) {
				continue;
			}
			if ( empty( $present[ $role_id ] ) ) {
				$stale = true;
				break;
			}

			$saved = get_post_meta( $role_id, '_elementor_conditions', true );
			$cache_hit = isset( $cached[ $role_id ] ) ? (array) $cached[ $role_id ] : [];

			if ( self::normalize_conditions( $saved ) !== self::normalize_conditions( $cache_hit ) ) {
				$stale = true;
				break;
			}
		}

		if ( $stale && ! self::$regenerated ) {
			self::$regenerated = true;

			if ( self::regenerate_theme_builder_cache() ) {
				$fresh = get_option( self::THEME_BUILDER_OPTION, [] );
				if ( is_array( $fresh ) && ! empty( $fresh ) ) {
					$value = $fresh;
				}
			}
		}

		// The template hidden from the current visitor.
		$hidden_id = is_user_logged_in() ? $limited_id : $full_id;
		if ( $hidden_id < 1 ) {
			return $value;
		}

		foreach ( $value as $location => $templates ) {
			if ( is_array( $templates ) ) {
				unset( $value[ $location ][ $hidden_id ] );
			}
		}

		return $value;
	}
}
