<?php
namespace Damena_Elementor_Widgets\Queries;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Damena Elementor Query Manager
 *
 * Implements Elementor Pro Query ID hooks (`elementor/query/{$query_id}`)
 * for Posts and Loop Grid widgets on single fish product pages.
 *
 * Supported Query IDs:
 * - `related_fish_products`        : Primary related products (same fish-type and/or fish-source, excluding current post)
 * - `damena_related_fish_products` : Prefixed alias
 * - `related_products`             : Generic alias
 * - `related_fish_by_type`         : Strictly filters by same fish-type
 * - `related_fish_by_source`       : Strictly filters by same fish-source (farmed vs wild)
 */
class Damena_Query_Manager {

	/**
	 * Single instance.
	 *
	 * @var Damena_Query_Manager|null
	 */
	private static $instance = null;

	/**
	 * Get Instance.
	 *
	 * @return Damena_Query_Manager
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
		$this->register_query_hooks();
	}

	/**
	 * Register Elementor Query ID hooks.
	 */
	public function register_query_hooks() {
		// Combined Smart Related Products Query IDs
		add_action( 'elementor/query/related_fish_products', [ $this, 'filter_related_fish_products' ] );
		add_action( 'elementor/query/damena_related_fish_products', [ $this, 'filter_related_fish_products' ] );
		add_action( 'elementor/query/related_products', [ $this, 'filter_related_fish_products' ] );

		// Specific Taxonomy Query IDs
		add_action( 'elementor/query/related_fish_by_type', [ $this, 'filter_related_by_type' ] );
		add_action( 'elementor/query/related_fish_by_source', [ $this, 'filter_related_by_source' ] );
	}

	/**
	 * Filter: Smart Related Fish Products (Type + Source + Exclusion).
	 *
	 * @param \WP_Query $query
	 */
	public function filter_related_fish_products( $query ) {
		$this->apply_related_fish_query( $query, 'all' );
	}

	/**
	 * Filter: Related Fish Products strictly by fish-type.
	 *
	 * @param \WP_Query $query
	 */
	public function filter_related_by_type( $query ) {
		$this->apply_related_fish_query( $query, 'type' );
	}

	/**
	 * Filter: Related Fish Products strictly by fish-source.
	 *
	 * @param \WP_Query $query
	 */
	public function filter_related_by_source( $query ) {
		$this->apply_related_fish_query( $query, 'source' );
	}

	/**
	 * Core Query Modification Logic.
	 *
	 * @param \WP_Query $query
	 * @param string    $mode 'all', 'type', or 'source'
	 */
	public function apply_related_fish_query( $query, $mode = 'all' ) {
		if ( ! is_a( $query, 'WP_Query' ) ) {
			return;
		}

		// 1. Identify current fish-product ID
		$current_id = $this->get_current_product_id();

		// 2. Enforce Post Type & Status
		$query->set( 'post_type', 'fish-product' );
		$query->set( 'post_status', 'publish' );

		// 3. Exclude the current fish-product from the related results
		$exclude = (array) $query->get( 'post__not_in', [] );
		if ( $current_id > 0 ) {
			$exclude[] = $current_id;
		}
		$query->set( 'post__not_in', array_unique( array_filter( $exclude ) ) );

		// 4. If no current product could be determined, show other published fish products
		if ( ! $current_id ) {
			return;
		}

		// 5. Extract terms from the current product
		$type_ids   = $this->get_product_term_ids( $current_id, 'fish-type', [ 'fish_type', 'type' ] );
		$source_ids = $this->get_product_term_ids( $current_id, 'fish-source', [ 'source', 'fish_source' ] );

		// 6. Build Taxonomy Query based on mode
		$tax_clauses = [];

		if ( in_array( $mode, [ 'all', 'type' ], true ) && ! empty( $type_ids ) ) {
			$tax_clauses[] = [
				'taxonomy'         => 'fish-type',
				'field'            => 'term_id',
				'terms'            => $type_ids,
				'operator'         => 'IN',
				'include_children' => true,
			];
		}

		if ( in_array( $mode, [ 'all', 'source' ], true ) && ! empty( $source_ids ) ) {
			$tax_clauses[] = [
				'taxonomy'         => 'fish-source',
				'field'            => 'term_id',
				'terms'            => $source_ids,
				'operator'         => 'IN',
				'include_children' => true,
			];
		}

		if ( ! empty( $tax_clauses ) ) {
			$existing_tax = (array) $query->get( 'tax_query', [] );

			if ( count( $tax_clauses ) > 1 ) {
				$tax_clauses['relation'] = 'OR'; // Same fish-type OR same fish-source
			}

			$existing_tax[] = $tax_clauses;
			$query->set( 'tax_query', $existing_tax );
		}
	}

	/**
	 * Detect current fish-product ID (Frontend or Elementor Editor Preview).
	 *
	 * @return int Product ID or 0.
	 */
	public function get_current_product_id() {
		// Case A: Queried object is a single post
		$queried_id = get_queried_object_id();
		if ( $queried_id && 'fish-product' === get_post_type( $queried_id ) ) {
			return (int) $queried_id;
		}

		// Case B: In Loop / Post context
		$loop_id = get_the_ID();
		if ( $loop_id && 'fish-product' === get_post_type( $loop_id ) ) {
			return (int) $loop_id;
		}

		// Case C: Elementor Editor / Template Preview Mode
		// If designing a Single Template in Elementor, find a sample fish-product so preview renders live items
		$is_editor = false;
		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->editor ) ) {
			$is_editor = \Elementor\Plugin::$instance->editor->is_edit_mode();
		}

		if ( $is_editor || is_admin() ) {
			$samples = get_posts( [
				'post_type'      => 'fish-product',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			] );

			if ( ! empty( $samples ) ) {
				return (int) $samples[0];
			}
		}

		return 0;
	}

	/**
	 * Retrieve taxonomy term IDs for a post with SCF/ACF meta fallback.
	 *
	 * @param int      $post_id   Target post ID.
	 * @param string   $taxonomy  Taxonomy key.
	 * @param string[] $meta_keys Fallback custom field keys.
	 * @return int[] List of term IDs.
	 */
	public function get_product_term_ids( $post_id, $taxonomy, $meta_keys = [] ) {
		$term_ids = [];

		// 1. Primary: Standard WordPress taxonomy terms
		$terms = wp_get_object_terms( $post_id, $taxonomy, [ 'fields' => 'ids' ] );
		if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
			$term_ids = array_map( 'intval', (array) $terms );
		}

		// 2. Fallback: SCF / ACF custom field meta
		if ( empty( $term_ids ) && ! empty( $meta_keys ) ) {
			foreach ( $meta_keys as $key ) {
				$val = get_post_meta( $post_id, $key, true );
				if ( ! empty( $val ) ) {
					if ( is_array( $val ) ) {
						foreach ( $val as $v ) {
							if ( is_numeric( $v ) ) {
								$term_ids[] = (int) $v;
							}
						}
					} elseif ( is_numeric( $val ) ) {
						$term_ids[] = (int) $val;
					}
					if ( ! empty( $term_ids ) ) {
						break;
					}
				}
			}
		}

		return array_values( array_unique( array_filter( $term_ids ) ) );
	}
}
