<?php
namespace Damena_Elementor_Widgets\Widgets;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Shared URL destination tooltip resolver for Damena Elementor widgets.
 *
 * Resolves internal WordPress page/post titles, URL slug fallbacks, section
 * anchors, external hosts, mailto:, and tel: links while skipping Elementor
 * Pro action hashes (Popup, Off-Canvas, Lightbox, Reload Page).
 */
trait Damena_Link_Tooltip_Trait {

	/**
	 * Default tooltip format templates keyed by link scheme.
	 *
	 * Uses {value} as the resolved destination token.
	 *
	 * @return array<string, string>
	 */
	protected function get_default_link_tooltip_templates() {
		return [
			'internal'    => '{value}',
			'anchor'      => __( '{value} section', 'custom-damena-elementor-plugin' ),
			'external'    => __( 'Visit {value}', 'custom-damena-elementor-plugin' ),
			'email'       => __( 'Send email to {value}', 'custom-damena-elementor-plugin' ),
			'email_empty' => __( 'Send an email', 'custom-damena-elementor-plugin' ),
			'tel'         => __( 'Call {value}', 'custom-damena-elementor-plugin' ),
			'tel_empty'   => __( 'Make a call', 'custom-damena-elementor-plugin' ),
		];
	}

	/**
	 * Normalize a WordPress post/page title to clean plain text.
	 *
	 * @param string $title Raw title HTML.
	 * @return string Plain trimmed title.
	 */
	protected function clean_plain_title( $title ) {
		$decoded = html_entity_decode( wp_strip_all_tags( (string) $title ), ENT_QUOTES, 'UTF-8' );
		return trim( preg_replace( '/\s+/', ' ', $decoded ) );
	}

	/**
	 * Convert a URL slug or hash fragment into a readable title-case label.
	 *
	 * @param string $slug Raw slug segment.
	 * @return string Human-readable label.
	 */
	protected function humanize_url_slug( $slug ) {
		$slug = rawurldecode( (string) $slug );
		$slug = preg_replace( '/[-_]+/', ' ', $slug );
		$slug = trim( preg_replace( '/\s+/', ' ', $slug ) );
		if ( '' === $slug ) {
			return '';
		}
		return ucwords( strtolower( $slug ) );
	}

	/**
	 * Apply a tooltip template string using {value} replacement.
	 *
	 * Returns empty string when the caller explicitly passes an empty template.
	 *
	 * @param array<string, string> $templates Merged templates map.
	 * @param string                $key       Template key.
	 * @param string                $value     Destination value.
	 * @return string
	 */
	protected function format_link_tooltip_template( $templates, $key, $value = '' ) {
		$tpl = isset( $templates[ $key ] ) ? trim( (string) $templates[ $key ] ) : '';
		if ( '' === $tpl ) {
			return '';
		}
		if ( '' === $value ) {
			return $tpl;
		}
		return trim( str_replace( '{value}', $value, $tpl ) );
	}

	/**
	 * Check whether a URL is an Elementor Pro / PRO Elements action hash
	 * (Popup, Off-Canvas, Lightbox, Reload Page).
	 *
	 * @param string $url Raw URL string.
	 * @return bool
	 */
	protected function is_elementor_action_hash( $url ) {
		if ( 0 === stripos( $url, '#elementor-action' ) ) {
			return true;
		}
		return 0 === stripos( rawurldecode( $url ), '#elementor-action' );
	}

	/**
	 * Check whether a tooltip should be rendered given button label and dedup rule.
	 *
	 * @param string $tooltip      Resolved tooltip text.
	 * @param string $button_label Visible button text.
	 * @param bool   $hide_if_same Whether to hide tooltips matching button text.
	 * @return bool
	 */
	protected function should_show_link_tooltip( $tooltip, $button_label, $hide_if_same = true ) {
		$clean_tip = trim( (string) $tooltip );
		if ( '' === $clean_tip ) {
			return false;
		}
		if ( ! $hide_if_same ) {
			return true;
		}
		$clean_label = trim( wp_strip_all_tags( (string) $button_label ) );
		if ( '' === $clean_label ) {
			return true;
		}
		return strtolower( preg_replace( '/\s+/', ' ', $clean_tip ) ) !== strtolower( preg_replace( '/\s+/', ' ', $clean_label ) );
	}

	/**
	 * Resolve a hover tooltip label describing the destination of a link URL.
	 *
	 * Prefers the published WordPress page/post title for internal links and
	 * falls back to a formatted slug, section label, or external hostname.
	 * Explicit empty string overrides in $template_overrides suppress that scheme.
	 *
	 * @param string                $url                Raw or sanitized destination URL.
	 * @param array<string, string> $template_overrides Optional per-scheme template overrides.
	 * @return string Tooltip text, or empty string when URL is empty, placeholder, or suppressed.
	 */
	protected function resolve_link_tooltip( $url, $template_overrides = [] ) {
		$url = trim( (string) $url );
		if ( '' === $url || '#' === $url ) {
			return '';
		}

		if ( $this->is_elementor_action_hash( $url ) ) {
			return '';
		}

		$templates = $this->get_default_link_tooltip_templates();
		if ( is_array( $template_overrides ) ) {
			foreach ( $templates as $key => $default_tpl ) {
				if ( array_key_exists( $key, $template_overrides ) ) {
					$templates[ $key ] = (string) $template_overrides[ $key ];
				}
			}
		}

		if ( 0 === stripos( $url, 'mailto:' ) ) {
			$email = trim( explode( '?', substr( $url, 7 ) )[0] );
			return '' !== $email
				? $this->format_link_tooltip_template( $templates, 'email', $email )
				: $this->format_link_tooltip_template( $templates, 'email_empty' );
		}

		if ( 0 === stripos( $url, 'tel:' ) ) {
			$phone = trim( explode( '?', substr( $url, 4 ) )[0] );
			return '' !== $phone
				? $this->format_link_tooltip_template( $templates, 'tel', $phone )
				: $this->format_link_tooltip_template( $templates, 'tel_empty' );
		}

		if ( 0 === strpos( $url, '#' ) ) {
			$anchor = $this->humanize_url_slug( substr( $url, 1 ) );
			return '' !== $anchor
				? $this->format_link_tooltip_template( $templates, 'anchor', $anchor )
				: '';
		}

		$is_relative = ( 0 === strpos( $url, '/' ) && 0 !== strpos( $url, '//' ) );
		$full_url    = $is_relative ? home_url( $url ) : ( 0 === strpos( $url, '//' ) ? 'https:' . $url : $url );
		$parsed      = wp_parse_url( $full_url );
		$home_parsed = wp_parse_url( home_url( '/' ) );

		if ( ! is_array( $parsed ) ) {
			return '';
		}

		$scheme = isset( $parsed['scheme'] ) ? strtolower( $parsed['scheme'] ) : '';
		if ( '' !== $scheme && ! in_array( $scheme, [ 'http', 'https' ], true ) ) {
			return '';
		}

		$url_host  = isset( $parsed['host'] ) ? strtolower( preg_replace( '/^www\./i', '', $parsed['host'] ) ) : '';
		$home_host = isset( $home_parsed['host'] ) ? strtolower( preg_replace( '/^www\./i', '', $home_parsed['host'] ) ) : '';

		if ( '' !== $url_host && '' !== $home_host && $url_host !== $home_host ) {
			return $this->format_link_tooltip_template( $templates, 'external', $url_host );
		}

		$path      = isset( $parsed['path'] ) ? $parsed['path'] : '/';
		$home_path = isset( $home_parsed['path'] ) ? rtrim( $home_parsed['path'], '/' ) : '';
		$rel_path  = ( '' !== $home_path && 0 === strpos( $path, $home_path ) )
			? substr( $path, strlen( $home_path ) )
			: $path;
		$rel_path  = '/' . ltrim( $rel_path, '/' );
		$trimmed   = trim( $rel_path, '/' );
		$has_query = ! empty( $parsed['query'] );

		$title = '';

		if ( '' === $trimmed && ! $has_query ) {
			$front_id = (int) get_option( 'page_on_front' );
			if ( $front_id > 0 && 'publish' === get_post_status( $front_id ) ) {
				$title = $this->clean_plain_title( get_the_title( $front_id ) );
			}
			if ( '' === $title ) {
				$title = __( 'Home', 'custom-damena-elementor-plugin' );
			}
		} else {
			$url_no_hash = strtok( $full_url, '#' );
			$post_id     = $url_no_hash ? url_to_postid( $url_no_hash ) : 0;
			if ( ! $post_id && '' !== $trimmed ) {
				$post_id = url_to_postid( home_url( $rel_path ) );
			}
			if ( ! $post_id && '' !== $trimmed ) {
				$page_obj = get_page_by_path( $trimmed, OBJECT, [ 'page', 'post' ] );
				if ( $page_obj && isset( $page_obj->ID ) ) {
					$post_id = (int) $page_obj->ID;
				}
			}

			if ( $post_id > 0 && 'publish' === get_post_status( $post_id ) ) {
				$title = $this->clean_plain_title( get_the_title( $post_id ) );
			}

			if ( '' === $title && '' !== $trimmed ) {
				$segments = explode( '/', $trimmed );
				$title    = $this->humanize_url_slug( end( $segments ) );
			}
		}

		if ( '' === $title ) {
			return '';
		}

		return $this->format_link_tooltip_template( $templates, 'internal', $title );
	}
}
