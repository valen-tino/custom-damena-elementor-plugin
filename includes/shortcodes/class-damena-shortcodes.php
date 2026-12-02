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

		$label   = '';
		$variant = 'neutral'; // farmed, wild, neutral

		// 1. Explicit source override in shortcode
		if ( ! empty( $source_input ) ) {
			$resolved = $this->resolve_fish_source_data( explode( ',', $source_input ) );
			$label    = $resolved['label'];
			$variant  = $resolved['variant'];
		}

		// 2. Query taxonomy 'fish-source' if post exists and no explicit source
		if ( empty( $label ) && $post_id > 0 ) {
			$terms = get_the_terms( $post_id, 'fish-source' );
			if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
				$resolved = $this->resolve_fish_source_data( $terms );
				$label    = $resolved['label'];
				$variant  = $resolved['variant'];
			}
		}

		// 3. Fallback: check SCF / ACF 'source' or 'fish_source' meta field
		if ( empty( $label ) && $post_id > 0 ) {
			foreach ( [ 'source', 'fish_source' ] as $meta_key ) {
				$source_meta = get_post_meta( $post_id, $meta_key, true );
				if ( empty( $source_meta ) ) {
					continue;
				}

				$meta_items = [];
				$raw_items  = is_array( $source_meta ) ? $source_meta : ( is_string( $source_meta ) ? explode( ',', $source_meta ) : [ $source_meta ] );

				foreach ( $raw_items as $raw_item ) {
					if ( $raw_item instanceof \WP_Term ) {
						$meta_items[] = $raw_item;
					} elseif ( is_numeric( $raw_item ) ) {
						$term = get_term( (int) $raw_item, 'fish-source' );
						if ( $term && ! is_wp_error( $term ) ) {
							$meta_items[] = $term;
						}
					} elseif ( is_string( $raw_item ) ) {
						$meta_items[] = $raw_item;
					}
				}

				if ( ! empty( $meta_items ) ) {
					$resolved = $this->resolve_fish_source_data( $meta_items );
					$label    = $resolved['label'];
					$variant  = $resolved['variant'];
					if ( ! empty( $label ) ) {
						break;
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
	 * Normalize and order fish source terms or strings.
	 *
	 * Primary sources (farmed / wild) set the badge variant and appear first,
	 * followed by secondary descriptors (e.g. Pelagic, Demersal) joined by " - ".
	 *
	 * @param array $items List of WP_Term objects or raw source strings.
	 * @return array{label: string, variant: string}
	 */
	private function resolve_fish_source_data( array $items ) {
		$primary_labels   = [];
		$secondary_labels = [];
		$variant          = 'neutral';

		foreach ( $items as $item ) {
			if ( $item instanceof \WP_Term ) {
				$slug = $item->slug;
				$name = trim( $item->name );
			} elseif ( is_string( $item ) ) {
				$name = trim( $item );
				$slug = sanitize_title( $name );
			} else {
				continue;
			}

			if ( '' === $name ) {
				continue;
			}

			$lower_name = strtolower( $name );

			if ( stripos( $slug, 'farm' ) !== false || stripos( $name, 'farm' ) !== false || stripos( $slug, 'aquaculture' ) !== false || stripos( $name, 'aquaculture' ) !== false ) {
				$variant          = 'farmed';
				$primary_labels[] = ( 'farmed' === $lower_name ) ? esc_html__( 'Farmed Fish', 'custom-damena-elementor-plugin' ) : esc_html( $name );
			} elseif ( stripos( $slug, 'wild' ) !== false || stripos( $name, 'wild' ) !== false ) {
				$variant          = 'wild';
				$primary_labels[] = ( 'wild-caught' === $lower_name || 'wild' === $lower_name ) ? esc_html__( 'Wild Caught', 'custom-damena-elementor-plugin' ) : esc_html( $name );
			} elseif ( 'pelagic' === $lower_name ) {
				$secondary_labels[] = esc_html__( 'Pelagic', 'custom-damena-elementor-plugin' );
			} elseif ( 'demersal' === $lower_name ) {
				$secondary_labels[] = esc_html__( 'Demersal', 'custom-damena-elementor-plugin' );
			} else {
				$secondary_labels[] = esc_html( $name );
			}
		}

		$ordered_labels = array_values( array_unique( array_merge( $primary_labels, $secondary_labels ) ) );

		return [
			'label'   => ! empty( $ordered_labels ) ? implode( ' - ', $ordered_labels ) : '',
			'variant' => $variant,
		];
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
