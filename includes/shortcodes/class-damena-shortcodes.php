<?php
namespace Damena_Elementor_Widgets\Shortcodes;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Damena Shortcodes Manager
 *
 * Provides display helpers and shortcodes for Damena products,
 * including [damena_fish_source_tag] and [fish_source_tag].
 */
class Damena_Shortcodes {

	/**
	 * Single instance.
	 *
	 * @var Damena_Shortcodes|null
	 */
	private static $instance = null;

	/**
	 * Track whether fallback critical styles have already been output.
	 *
	 * @var bool
	 */
	private static $inline_styles_rendered = false;

	/**
	 * Get Instance.
	 *
	 * @return Damena_Shortcodes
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
		$this->register_shortcodes();
	}

	/**
	 * Register shortcodes.
	 */
	public function register_shortcodes() {
		if ( \Damena_Elementor_Widgets\Plugin::is_feature_enabled( 'shortcode_fish_source_tag' ) ) {
			add_shortcode( 'damena_fish_source_tag', [ $this, 'render_fish_source_tag' ] );
			add_shortcode( 'fish_source_tag', [ $this, 'render_fish_source_tag' ] );
		}

		if ( \Damena_Elementor_Widgets\Plugin::is_feature_enabled( 'shortcode_product_terms' ) ) {
			add_shortcode( 'damena_product_terms', [ $this, 'render_product_terms' ] );
			add_shortcode( 'damena_taxonomy_terms', [ $this, 'render_product_terms' ] );
			add_shortcode( 'damena_fish_cuts', [ $this, 'render_fish_cuts_shortcode' ] );
			add_shortcode( 'damena_fish_types', [ $this, 'render_fish_types_shortcode' ] );
		}
	}

	/**
	 * Render Fish Source Tag Shortcode.
	 *
	 * Displays a luxury pill-shaped badge for the fish source:
	 * - Farmed Fish: Emerald Green background
	 * - Wild Caught: Deep Ocean Navy Blue background
	 *
	 * Usage:
	 *   [damena_fish_source_tag]
	 *   [damena_fish_source_tag post_id="123"]
	 *   [damena_fish_source_tag source="farmed"]
	 *   [damena_fish_source_tag source="wild-caught" style="subtle"]
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string HTML markup.
	 */
	public function render_fish_source_tag( $atts = [] ) {
		$atts = shortcode_atts(
			[
				'post_id'   => 0,
				'source'    => '',
				'style'     => 'solid', // solid, subtle, outline
				'size'      => 'md',    // sm, md, lg
				'class'     => '',
			],
			$atts,
			'damena_fish_source_tag'
		);

		// Ensure scoped stylesheet is enqueued
		wp_enqueue_style( 'damena-fish-tags' );

		// Fallback for Elementor Loop Items & AJAX pagination:
		// If external stylesheet is not yet marked done/printed, output inline critical CSS once.
		$inline_css = '';
		if ( ! self::$inline_styles_rendered ) {
			if ( ! wp_style_is( 'damena-fish-tags', 'done' ) ) {
				$css_file = DAMENA_EWE_PATH . 'assets/css/damena-fish-tags.css';
				if ( file_exists( $css_file ) ) {
					$inline_css = '<style id="damena-fish-tags-critical-css">' . file_get_contents( $css_file ) . '</style>';
				}
			}
			self::$inline_styles_rendered = true;
		}

		$source_input = trim( $atts['source'] );
		$post_id = ! empty( $atts['post_id'] ) ? (int) $atts['post_id'] : get_the_ID();

		$label = '';
		$variant = 'neutral'; // farmed, wild, neutral

		// 1. Explicit source override in shortcode
		if ( ! empty( $source_input ) ) {
			if ( stripos( $source_input, 'farm' ) !== false || stripos( $source_input, 'aquaculture' ) !== false ) {
				$variant = 'farmed';
				$label = ( strtolower( $source_input ) === 'farmed' ) ? esc_html__( 'Farmed Fish', 'custom-damena-elementor-plugin' ) : esc_html( $source_input );
			} elseif ( stripos( $source_input, 'wild' ) !== false ) {
				$variant = 'wild';
				$label = ( strtolower( $source_input ) === 'wild-caught' || strtolower( $source_input ) === 'wild' ) ? esc_html__( 'Wild Caught', 'custom-damena-elementor-plugin' ) : esc_html( $source_input );
			} else {
				$label = esc_html( $source_input );
			}
		}

		// 2. Query taxonomy 'fish-source' if post exists and no explicit source
		if ( empty( $label ) && $post_id > 0 ) {
			$terms = get_the_terms( $post_id, 'fish-source' );
			if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
				$primary_labels   = [];
				$secondary_labels = [];

				foreach ( $terms as $term ) {
					$slug      = $term->slug;
					$term_name = $term->name;

					if ( stripos( $slug, 'farm' ) !== false || stripos( $term_name, 'farm' ) !== false || stripos( $slug, 'aquaculture' ) !== false ) {
						$variant          = 'farmed';
						$primary_labels[] = ( strtolower( $term_name ) === 'farmed' ) ? esc_html__( 'Farmed Fish', 'custom-damena-elementor-plugin' ) : esc_html( $term_name );
					} elseif ( stripos( $slug, 'wild' ) !== false || stripos( $term_name, 'wild' ) !== false ) {
						$variant          = 'wild';
						$primary_labels[] = esc_html( $term_name );
					} elseif ( stripos( $slug, 'pelagic' ) !== false || stripos( $term_name, 'pelagic' ) !== false || stripos( $slug, 'demersal' ) !== false || stripos( $term_name, 'demersal' ) !== false ) {
						$secondary_labels[] = esc_html( $term_name );
					} else {
						$secondary_labels[] = esc_html( $term_name );
					}
				}

				$ordered_labels = array_merge( $primary_labels, $secondary_labels );
				if ( ! empty( $ordered_labels ) ) {
					$label = implode( ' - ', $ordered_labels );
				}
			}
		}

		// 3. Fallback: check SCF / ACF 'source' meta field
		if ( empty( $label ) && $post_id > 0 ) {
			$source_meta = get_post_meta( $post_id, 'source', true );
			if ( ! empty( $source_meta ) ) {
				if ( is_numeric( $source_meta ) ) {
					$term = get_term( (int) $source_meta, 'fish-source' );
					if ( $term && ! is_wp_error( $term ) ) {
						if ( stripos( $term->slug, 'farm' ) !== false || stripos( $term->name, 'farm' ) !== false ) {
							$variant = 'farmed';
							$label = ( strtolower( $term->name ) === 'farmed' ) ? esc_html__( 'Farmed Fish', 'custom-damena-elementor-plugin' ) : esc_html( $term->name );
						} else {
							$variant = 'wild';
							$label = esc_html( $term->name );
						}
					}
				} elseif ( is_string( $source_meta ) ) {
					if ( stripos( $source_meta, 'farm' ) !== false ) {
						$variant = 'farmed';
						$label = esc_html__( 'Farmed Fish', 'custom-damena-elementor-plugin' );
					} else {
						$variant = 'wild';
						$label = esc_html__( 'Wild Caught', 'custom-damena-elementor-plugin' );
					}
				}
			}
		}

		// 4. Fallback: check sustainability text
		if ( empty( $label ) && $post_id > 0 ) {
			$sustainability = get_post_meta( $post_id, 'sustainability', true );
			if ( ! empty( $sustainability ) ) {
				if ( stripos( $sustainability, 'farm' ) !== false || stripos( $sustainability, 'aquaculture' ) !== false || stripos( $sustainability, 'cultivat' ) !== false ) {
					$variant = 'farmed';
					$label = esc_html__( 'Farmed Fish', 'custom-damena-elementor-plugin' );
				} elseif ( stripos( $sustainability, 'wild' ) !== false ) {
					$variant = 'wild';
					$label = esc_html__( 'Wild Caught', 'custom-damena-elementor-plugin' );
				}
			}
		}

		// If no source detected, return empty string
		if ( empty( $label ) ) {
			return '';
		}

		// Validate style and size
		$style = in_array( $atts['style'], [ 'solid', 'subtle', 'outline' ], true ) ? $atts['style'] : 'solid';
		$size  = in_array( $atts['size'], [ 'sm', 'md', 'lg' ], true ) ? $atts['size'] : 'md';

		// Assemble classes
		$classes = [
			'damena-source-tag',
			'damena-source-tag--' . sanitize_html_class( $variant ),
			'damena-source-tag--style-' . sanitize_html_class( $style ),
			'damena-source-tag--size-' . sanitize_html_class( $size ),
		];

		if ( ! empty( $atts['class'] ) ) {
			$classes[] = sanitize_html_class( $atts['class'] );
		}

		return sprintf(
			'%1$s<span class="%2$s"><span class="damena-source-tag__label">%3$s</span></span>',
			$inline_css,
			esc_attr( implode( ' ', $classes ) ),
			$label
		);
	}

	/**
	 * Render Product Taxonomy Terms as a single-line comma-separated list.
	 *
	 * Supports taxonomies: 'fish-cut', 'fish-source', 'fish-type', or any taxonomy.
	 * Seamlessly falls back to ACF / SCF meta fields (e.g. 'avaliable_cuts', 'source').
	 *
	 * Usage:
	 *   [damena_product_terms]
	 *   [damena_product_terms taxonomy="fish-cut" separator=", "]
	 *   [damena_product_terms taxonomy="fish-type" before="Type: "]
	 *   [damena_fish_cuts]
	 *   [damena_fish_types]
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string HTML or plain text output.
	 */
	public function render_product_terms( $atts = [] ) {
		$atts = shortcode_atts(
			[
				'taxonomy'   => 'fish-cut',
				'post_id'    => 0,
				'field'      => '',
				'separator'  => ', ',
				'before'     => '',
				'after'      => '',
				'links'      => 'no',
				'empty_text' => '',
				'class'      => '',
			],
			$atts,
			'damena_product_terms'
		);

		$post_id = ! empty( $atts['post_id'] ) ? (int) $atts['post_id'] : get_the_ID();
		if ( ! $post_id ) {
			return $atts['empty_text'];
		}

		$taxonomy = sanitize_key( $atts['taxonomy'] );
		$terms    = get_the_terms( $post_id, $taxonomy );

		$term_names = [];

		// 1. Primary: Standard WordPress taxonomy relationship
		if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				if ( 'yes' === strtolower( $atts['links'] ) ) {
					$link = get_term_link( $term );
					$term_names[] = '<a href="' . esc_url( is_wp_error( $link ) ? '#' : $link ) . '" class="damena-term-link">' . esc_html( $term->name ) . '</a>';
				} else {
					$term_names[] = esc_html( $term->name );
				}
			}
		}

		// 2. Fallback: SCF / ACF Custom Field Meta (e.g. 'avaliable_cuts' for 'fish-cut', 'source' for 'fish-source')
		if ( empty( $term_names ) ) {
			$meta_keys = [];
			if ( ! empty( $atts['field'] ) ) {
				$meta_keys[] = $atts['field'];
			}

			if ( 'fish-cut' === $taxonomy ) {
				$meta_keys = array_merge( $meta_keys, [ 'avaliable_cuts', 'available_cuts', 'cuts', 'fish_cut' ] );
			} elseif ( 'fish-source' === $taxonomy ) {
				$meta_keys = array_merge( $meta_keys, [ 'source', 'fish_source' ] );
			} elseif ( 'fish-type' === $taxonomy ) {
				$meta_keys = array_merge( $meta_keys, [ 'fish_type', 'type' ] );
			}
			$meta_keys[] = $taxonomy;

			foreach ( $meta_keys as $key ) {
				$meta_val = get_post_meta( $post_id, $key, true );
				if ( ! empty( $meta_val ) ) {
					if ( is_array( $meta_val ) ) {
						foreach ( $meta_val as $val_item ) {
							if ( is_numeric( $val_item ) ) {
								$t = get_term( (int) $val_item, $taxonomy );
								if ( $t && ! is_wp_error( $t ) ) {
									$term_names[] = ( 'yes' === strtolower( $atts['links'] ) )
										? '<a href="' . esc_url( get_term_link( $t ) ) . '" class="damena-term-link">' . esc_html( $t->name ) . '</a>'
										: esc_html( $t->name );
								}
							} elseif ( is_string( $val_item ) ) {
								$term_names[] = esc_html( $val_item );
							}
						}
					} elseif ( is_numeric( $meta_val ) ) {
						$t = get_term( (int) $meta_val, $taxonomy );
						if ( $t && ! is_wp_error( $t ) ) {
							$term_names[] = ( 'yes' === strtolower( $atts['links'] ) )
								? '<a href="' . esc_url( get_term_link( $t ) ) . '" class="damena-term-link">' . esc_html( $t->name ) . '</a>'
								: esc_html( $t->name );
						}
					} elseif ( is_string( $meta_val ) ) {
						$parts = array_map( 'trim', explode( ',', $meta_val ) );
						foreach ( $parts as $part ) {
							if ( ! empty( $part ) ) {
								$term_names[] = esc_html( $part );
							}
						}
					}
					if ( ! empty( $term_names ) ) {
						break;
					}
				}
			}
		}

		if ( empty( $term_names ) ) {
			return $atts['empty_text'];
		}

		// Ensure uniqueness while preserving order
		$unique_terms = array_values( array_unique( $term_names ) );

		$classes = [ 'damena-product-terms', 'damena-terms--' . sanitize_html_class( $taxonomy ) ];
		if ( ! empty( $atts['class'] ) ) {
			$classes[] = sanitize_html_class( $atts['class'] );
		}

		$joined = implode( $atts['separator'], $unique_terms );

		return sprintf(
			'%1$s<span class="%2$s">%3$s</span>%4$s',
			$atts['before'],
			esc_attr( implode( ' ', $classes ) ),
			$joined,
			$atts['after']
		);
	}

	/**
	 * Convenience Shortcode for Available Fish Cuts.
	 *
	 * [damena_fish_cuts]
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string HTML output.
	 */
	public function render_fish_cuts_shortcode( $atts = [] ) {
		$atts = is_array( $atts ) ? $atts : [];
		$atts['taxonomy'] = 'fish-cut';
		return $this->render_product_terms( $atts );
	}

	/**
	 * Convenience Shortcode for Fish Types.
	 *
	 * [damena_fish_types]
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string HTML output.
	 */
	public function render_fish_types_shortcode( $atts = [] ) {
		$atts = is_array( $atts ) ? $atts : [];
		$atts['taxonomy'] = 'fish-type';
		return $this->render_product_terms( $atts );
	}
}
