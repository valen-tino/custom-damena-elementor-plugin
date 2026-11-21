<?php
namespace Damena_Elementor_Widgets\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Damena Fish Product Gallery Widget.
 *
 * Dedicated eCommerce gallery showcasing fish product images.
 * Prioritizes the post's featured image as the first slide,
 * appends SCF gallery images, and provides an active-border thumbnail strip.
 */
class Damena_Fish_Gallery extends Widget_Base {

	/**
	 * Get widget name.
	 *
	 * @return string Widget name.
	 */
	public function get_name() {
		return 'damena-fish-gallery';
	}

	/**
	 * Get widget title.
	 *
	 * @return string Widget title.
	 */
	public function get_title() {
		return esc_html__( 'Damena Fish Gallery', 'custom-damena-elementor-plugin' );
	}

	/**
	 * Get widget icon.
	 *
	 * @return string Widget icon.
	 */
	public function get_icon() {
		return 'eicon-gallery-grid';
	}

	/**
	 * Get widget categories.
	 *
	 * @return array Widget categories.
	 */
	public function get_categories() {
		return [ 'damena-elements' ];
	}

	/**
	 * Get widget keywords.
	 *
	 * @return array Widget keywords.
	 */
	public function get_keywords() {
		return [ 'damena', 'fish', 'gallery', 'product', 'images', 'featured', 'scf', 'thumbnail' ];
	}

	/**
	 * Get style dependencies.
	 *
	 * @return array Style dependencies.
	 */
	public function get_style_depends() {
		return [ 'damena-google-fonts', 'damena-fish-gallery' ];
	}

	/**
	 * Get script dependencies.
	 *
	 * @return array Script dependencies.
	 */
	public function get_script_depends() {
		return [ 'jquery', 'damena-fish-gallery' ];
	}

	/**
	 * Register widget controls.
	 */
	protected function register_controls() {
		$this->register_content_controls();
		$this->register_style_controls();
	}

	/**
	 * Register Content Controls.
	 */
	protected function register_content_controls() {
		$this->start_controls_section(
			'section_gallery_content',
			[
				'label' => esc_html__( 'Gallery Settings', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'gallery_source',
			[
				'label'   => esc_html__( 'Image Source', 'custom-damena-elementor-plugin' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'dynamic',
				'options' => [
					'dynamic' => esc_html__( 'Dynamic (Fish Product Featured & SCF)', 'custom-damena-elementor-plugin' ),
					'manual'  => esc_html__( 'Manual Image Selection', 'custom-damena-elementor-plugin' ),
				],
				'description' => esc_html__( 'Dynamic automatically pulls the current post’s Featured Image followed by SCF gallery images.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'manual_gallery',
			[
				'label'     => esc_html__( 'Add Images', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::GALLERY,
				'default'   => [],
				'condition' => [
					'gallery_source' => 'manual',
				],
			]
		);

		$this->add_control(
			'image_size',
			[
				'label'   => esc_html__( 'Display Image Size', 'custom-damena-elementor-plugin' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'large',
				'options' => [
					'full'         => esc_html__( 'Full Resolution', 'custom-damena-elementor-plugin' ),
					'large'        => esc_html__( 'Large (1024px)', 'custom-damena-elementor-plugin' ),
					'medium_large' => esc_html__( 'Medium Large (768px)', 'custom-damena-elementor-plugin' ),
				],
			]
		);

		$this->add_control(
			'show_thumbnails',
			[
				'label'        => esc_html__( 'Show Thumbnails', 'custom-damena-elementor-plugin' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'custom-damena-elementor-plugin' ),
				'label_off'    => esc_html__( 'No', 'custom-damena-elementor-plugin' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			]
		);

		$this->add_responsive_control(
			'thumbnails_per_row',
			[
				'label'          => esc_html__( 'Thumbnails Per Row', 'custom-damena-elementor-plugin' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 2,
				'max'            => 8,
				'step'           => 1,
				'default'        => 4,
				'tablet_default' => 4,
				'mobile_default' => 4,
				'condition'      => [
					'show_thumbnails' => 'yes',
				],
				'selectors'      => [
					'{{WRAPPER}} .damena-fish-gallery-wrapper' => '--damena-fg-thumb-cols: {{VALUE}}; --damena-fg-thumb-cols-tablet: {{VALUE}}; --damena-fg-thumb-cols-mobile: {{VALUE}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Register Style Controls.
	 */
	protected function register_style_controls() {
		// Section: Main Showcase Image
		$this->start_controls_section(
			'section_style_main_image',
			[
				'label' => esc_html__( 'Main Image', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'main_aspect_ratio',
			[
				'label'   => esc_html__( 'Aspect Ratio', 'custom-damena-elementor-plugin' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '1-1',
				'options' => [
					'1-1'    => esc_html__( '1:1 Square (Default)', 'custom-damena-elementor-plugin' ),
					'4-3'    => esc_html__( '4:3 Standard', 'custom-damena-elementor-plugin' ),
					'16-9'   => esc_html__( '16:9 Widescreen', 'custom-damena-elementor-plugin' ),
					'custom' => esc_html__( 'Custom Fixed Height', 'custom-damena-elementor-plugin' ),
				],
			]
		);

		$this->add_responsive_control(
			'main_custom_height',
			[
				'label'      => esc_html__( 'Custom Height', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'vh' ],
				'range'      => [
					'px' => [ 'min' => 200, 'max' => 1000, 'step' => 10 ],
					'vh' => [ 'min' => 20, 'max' => 90, 'step' => 1 ],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 540,
				],
				'condition'  => [
					'main_aspect_ratio' => 'custom',
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-fg-main' => 'height: {{SIZE}}{{UNIT}}; aspect-ratio: auto !important;',
				],
			]
		);

		$this->add_responsive_control(
			'main_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem' ],
				'default'    => [
					'top'      => '20',
					'right'    => '20',
					'bottom'   => '20',
					'left'     => '20',
					'unit'     => 'px',
					'isLinked' => true,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-fg-main' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'main_image_fit',
			[
				'label'       => esc_html__( 'Image Fit', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'cover',
				'render_type' => 'template',
				'options'     => [
					'cover'      => esc_html__( 'Cover (Fill container without distortion)', 'custom-damena-elementor-plugin' ),
					'contain'    => esc_html__( 'Contain (Fit within container)', 'custom-damena-elementor-plugin' ),
					'fill'       => esc_html__( 'Fill (Stretch to fit)', 'custom-damena-elementor-plugin' ),
					'scale-down' => esc_html__( 'Scale Down', 'custom-damena-elementor-plugin' ),
				],
				'description' => esc_html__( 'Cover completely fills the container while maintaining aspect ratio with zero distortion.', 'custom-damena-elementor-plugin' ),
				'selectors'   => [
					'{{WRAPPER}} .damena-fg-main-img' => 'object-fit: {{VALUE}} !important;',
				],
			]
		);

		$this->add_control(
			'main_image_position',
			[
				'label'       => esc_html__( 'Image Position', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'center center',
				'render_type' => 'template',
				'options'     => [
					'center center' => esc_html__( 'Center Center', 'custom-damena-elementor-plugin' ),
					'center top'    => esc_html__( 'Center Top', 'custom-damena-elementor-plugin' ),
					'center bottom' => esc_html__( 'Center Bottom', 'custom-damena-elementor-plugin' ),
					'left center'   => esc_html__( 'Left Center', 'custom-damena-elementor-plugin' ),
					'right center'  => esc_html__( 'Right Center', 'custom-damena-elementor-plugin' ),
				],
				'selectors'   => [
					'{{WRAPPER}} .damena-fg-main-img' => 'object-position: {{VALUE}} !important;',
				],
			]
		);

		$this->group_control_box_shadow = $this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'main_box_shadow',
				'selector' => '{{WRAPPER}} .damena-fg-main',
			]
		);

		$this->end_controls_section();

		// Section: Spacing
		$this->start_controls_section(
			'section_style_spacing',
			[
				'label' => esc_html__( 'Spacing', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'gap_main_thumbnails',
			[
				'label'      => esc_html__( 'Gap: Main Image to Thumbnails', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em' ],
				'range'      => [
					'px' => [ 'min' => 0, 'max' => 60, 'step' => 1 ],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 16,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-fish-gallery-wrapper' => '--damena-fg-gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'gap_between_thumbnails',
			[
				'label'      => esc_html__( 'Gap Between Thumbnails', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em' ],
				'range'      => [
					'px' => [ 'min' => 0, 'max' => 40, 'step' => 1 ],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 14,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-fish-gallery-wrapper' => '--damena-fg-thumb-gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();

		// Section: Thumbnails
		$this->start_controls_section(
			'section_style_thumbnails',
			[
				'label'     => esc_html__( 'Thumbnails', 'custom-damena-elementor-plugin' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [
					'show_thumbnails' => 'yes',
				],
			]
		);

		$this->add_control(
			'thumb_aspect_ratio',
			[
				'label'   => esc_html__( 'Thumbnail Aspect Ratio', 'custom-damena-elementor-plugin' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '1-1',
				'options' => [
					'1-1' => esc_html__( '1:1 Square (Default)', 'custom-damena-elementor-plugin' ),
					'4-3' => esc_html__( '4:3 Standard', 'custom-damena-elementor-plugin' ),
				],
			]
		);

		$this->add_responsive_control(
			'thumb_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem' ],
				'default'    => [
					'top'      => '14',
					'right'    => '14',
					'bottom'   => '14',
					'left'     => '14',
					'unit'     => 'px',
					'isLinked' => true,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-fish-gallery-wrapper' => '--damena-fg-thumb-radius: {{TOP}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'active_border_color',
			[
				'label'     => esc_html__( 'Active Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#0b1e28',
				'selectors' => [
					'{{WRAPPER}} .damena-fish-gallery-wrapper' => '--damena-fg-active-border-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'active_border_width',
			[
				'label'      => esc_html__( 'Active Border Width', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [ 'min' => 1, 'max' => 8, 'step' => 0.5 ],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 2.5,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-fish-gallery-wrapper' => '--damena-fg-active-border-width: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'thumb_inactive_opacity',
			[
				'label'     => esc_html__( 'Inactive Opacity', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => [
					'px' => [ 'min' => 0.2, 'max' => 1.0, 'step' => 0.05 ],
				],
				'default'   => [
					'size' => 0.88,
				],
				'selectors' => [
					'{{WRAPPER}} .damena-fish-gallery-wrapper' => '--damena-fg-thumb-opacity: {{SIZE}};',
				],
			]
		);

		$this->add_control(
			'thumb_image_fit',
			[
				'label'       => esc_html__( 'Thumbnail Image Fit', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'cover',
				'render_type' => 'template',
				'options'     => [
					'cover'   => esc_html__( 'Cover (Fill without distortion)', 'custom-damena-elementor-plugin' ),
					'contain' => esc_html__( 'Contain (Fit within thumbnail)', 'custom-damena-elementor-plugin' ),
				],
				'selectors'   => [
					'{{WRAPPER}} .damena-fg-thumb-img' => 'object-fit: {{VALUE}} !important;',
				],
			]
		);

		$this->add_control(
			'hover_border_color',
			[
				'label'       => esc_html__( 'Hover Border Color', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::COLOR,
				'default'     => '',
				'description' => esc_html__( 'Overrides any default theme button hover border colors.', 'custom-damena-elementor-plugin' ),
				'selectors'   => [
					'{{WRAPPER}} .damena-fish-gallery-wrapper' => '--damena-fg-hover-border-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'thumb_hover_opacity',
			[
				'label'     => esc_html__( 'Hover Opacity', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => [
					'px' => [ 'min' => 0.2, 'max' => 1.0, 'step' => 0.05 ],
				],
				'default'   => [
					'size' => 1.0,
				],
				'selectors' => [
					'{{WRAPPER}} .damena-fish-gallery-wrapper' => '--damena-fg-thumb-hover-opacity: {{SIZE}};',
				],
			]
		);

		$this->end_controls_section();

		// Section: Carousel Settings (When > 4 items)
		$this->start_controls_section(
			'section_style_carousel',
			[
				'label'     => esc_html__( 'Thumbnail Carousel (> 4 Images)', 'custom-damena-elementor-plugin' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [
					'show_thumbnails' => 'yes',
				],
			]
		);

		$this->add_control(
			'show_carousel_arrows',
			[
				'label'        => esc_html__( 'Show Navigation Arrows', 'custom-damena-elementor-plugin' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'custom-damena-elementor-plugin' ),
				'label_off'    => esc_html__( 'No', 'custom-damena-elementor-plugin' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			]
		);

		$this->add_control(
			'carousel_arrow_color',
			[
				'label'     => esc_html__( 'Arrow Icon Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#0b1e28',
				'selectors' => [
					'{{WRAPPER}} .damena-fg-nav-btn' => 'color: {{VALUE}};',
				],
				'condition' => [
					'show_carousel_arrows' => 'yes',
				],
			]
		);

		$this->add_control(
			'carousel_arrow_bg',
			[
				'label'     => esc_html__( 'Arrow Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(11, 30, 40, 0.08)',
				'selectors' => [
					'{{WRAPPER}} .damena-fg-nav-btn' => 'background-color: {{VALUE}};',
				],
				'condition' => [
					'show_carousel_arrows' => 'yes',
				],
			]
		);

		$this->add_control(
			'carousel_arrow_hover_bg',
			[
				'label'     => esc_html__( 'Arrow Hover Background', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(11, 30, 40, 0.16)',
				'selectors' => [
					'{{WRAPPER}} .damena-fg-nav-btn:hover:not(:disabled)' => 'background-color: {{VALUE}};',
				],
				'condition' => [
					'show_carousel_arrows' => 'yes',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Retrieve Gallery Items.
	 *
	 * Prioritizes the post's featured image as the first slide,
	 * appends SCF gallery images, and prevents duplicates.
	 *
	 * @param array $settings
	 * @return array Array of image items: [ 'id', 'full_url', 'thumb_url', 'srcset', 'alt' ]
	 */
	protected function get_gallery_items( $settings ) {
		$items = [];
		$visited_ids = [];

		// Case 1: Manual Image Selection override
		if ( 'manual' === $settings['gallery_source'] && ! empty( $settings['manual_gallery'] ) ) {
			foreach ( $settings['manual_gallery'] as $img ) {
				$attach_id = ! empty( $img['id'] ) ? (int) $img['id'] : 0;
				if ( $attach_id > 0 ) {
					$full_url  = wp_get_attachment_image_url( $attach_id, $settings['image_size'] );
					$thumb_url = wp_get_attachment_image_url( $attach_id, 'medium' );
					$srcset    = wp_get_attachment_image_srcset( $attach_id, $settings['image_size'] );
					$alt       = get_post_meta( $attach_id, '_wp_attachment_image_alt', true );

					if ( $full_url ) {
						$items[] = [
							'id'        => $attach_id,
							'full_url'  => $full_url,
							'thumb_url' => $thumb_url ? $thumb_url : $full_url,
							'srcset'    => $srcset ? $srcset : '',
							'alt'       => $alt ? $alt : '',
						];
					}
				} elseif ( ! empty( $img['url'] ) ) {
					$items[] = [
						'id'        => 0,
						'full_url'  => $img['url'],
						'thumb_url' => $img['url'],
						'srcset'    => '',
						'alt'       => '',
					];
				}
			}

			if ( ! empty( $items ) ) {
				return $items;
			}
		}

		// Case 2: Dynamic Fish Product Post resolution
		$post_id = get_the_ID();

		// Check if we have an explicit or global post ID
		if ( $post_id ) {
			// 1. Featured Image ALWAYS on first slide (Requirement 3)
			$featured_id = get_post_thumbnail_id( $post_id );
			if ( $featured_id ) {
				$full_url  = wp_get_attachment_image_url( $featured_id, $settings['image_size'] );
				$thumb_url = wp_get_attachment_image_url( $featured_id, 'medium' );
				$srcset    = wp_get_attachment_image_srcset( $featured_id, $settings['image_size'] );
				$alt       = get_post_meta( $featured_id, '_wp_attachment_image_alt', true );

				if ( $full_url ) {
					$items[] = [
						'id'        => (int) $featured_id,
						'full_url'  => $full_url,
						'thumb_url' => $thumb_url ? $thumb_url : $full_url,
						'srcset'    => $srcset ? $srcset : '',
						'alt'       => $alt ? $alt : get_the_title( $post_id ),
					];
					$visited_ids[ (int) $featured_id ] = true;
				}
			}

			// 2. SCF Gallery Field: 'images'
			$scf_images = null;
			if ( function_exists( 'get_field' ) ) {
				$scf_images = get_field( 'images', $post_id );
			}
			if ( empty( $scf_images ) ) {
				$scf_images = get_post_meta( $post_id, 'images', true );
			}

			if ( ! empty( $scf_images ) ) {
				if ( is_string( $scf_images ) ) {
					$unserialized = maybe_unserialize( $scf_images );
					if ( is_array( $unserialized ) ) {
						$scf_images = $unserialized;
					}
				}

				if ( is_array( $scf_images ) ) {
					foreach ( $scf_images as $entry ) {
						$attach_id = 0;
						if ( is_array( $entry ) && ! empty( $entry['ID'] ) ) {
							$attach_id = (int) $entry['ID'];
						} elseif ( is_numeric( $entry ) ) {
							$attach_id = (int) $entry;
						}

						if ( $attach_id > 0 ) {
							// Avoid duplicate of featured image
							if ( isset( $visited_ids[ $attach_id ] ) ) {
								continue;
							}

							$full_url  = wp_get_attachment_image_url( $attach_id, $settings['image_size'] );
							$thumb_url = wp_get_attachment_image_url( $attach_id, 'medium' );
							$srcset    = wp_get_attachment_image_srcset( $attach_id, $settings['image_size'] );
							$alt       = get_post_meta( $attach_id, '_wp_attachment_image_alt', true );

							if ( $full_url ) {
								$items[] = [
									'id'        => $attach_id,
									'full_url'  => $full_url,
									'thumb_url' => $thumb_url ? $thumb_url : $full_url,
									'srcset'    => $srcset ? $srcset : '',
									'alt'       => $alt ? $alt : get_the_title( $post_id ),
								];
								$visited_ids[ $attach_id ] = true;
							}
						}
					}
				}
			}
		}

		// Case 3: Editor / Fallback Preview
		if ( empty( $items ) && ( \Elementor\Plugin::$instance->editor->is_edit_mode() || is_admin() ) ) {
			$sample_base = DAMENA_EWE_URL . 'assets/images/fish-products/01-barramundi/';
			$samples = [
				[ 'file' => '01-barramundi-whole-specimen.jpg',  'alt' => 'Barramundi Whole Specimen' ],
				[ 'file' => '02-barramundi-market-catch.jpg',     'alt' => 'Barramundi Whole Catch' ],
				[ 'file' => '04-barramundi-catch-trio.jpg',       'alt' => 'Barramundi Catch Trio' ],
				[ 'file' => '03-barramundi-raw-fillet.jpg',       'alt' => 'Barramundi Raw Fillet' ],
				[ 'file' => '05-barramundi-plated-pan-seared.jpg', 'alt' => 'Barramundi Plated Cuisine' ],
			];

			foreach ( $samples as $idx => $sample ) {
				$url = $sample_base . $sample['file'];
				$items[] = [
					'id'        => 'sample-' . ( $idx + 1 ),
					'full_url'  => $url,
					'thumb_url' => $url,
					'srcset'    => '',
					'alt'       => $sample['alt'],
				];
			}
		}

		return $items;
	}

	/**
	 * Render widget output on the frontend.
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$items    = $this->get_gallery_items( $settings );

		if ( empty( $items ) ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="damena-fish-gallery-empty" style="padding: 24px; text-align: center; border: 1px dashed #ccc; border-radius: 12px; color: #666;">';
				echo esc_html__( 'No gallery images found for this product. Please set a Featured Image or add images in the SCF gallery.', 'custom-damena-elementor-plugin' );
				echo '</div>';
			}
			return;
		}

		$show_thumbs   = 'yes' === $settings['show_thumbnails'] && count( $items ) > 1;
		$main_aspect   = ! empty( $settings['main_aspect_ratio'] ) ? $settings['main_aspect_ratio'] : '1-1';
		$thumb_aspect  = ! empty( $settings['thumb_aspect_ratio'] ) ? $settings['thumb_aspect_ratio'] : '1-1';
		$main_fit      = ! empty( $settings['main_image_fit'] ) ? $settings['main_image_fit'] : 'cover';
		$main_pos      = ! empty( $settings['main_image_position'] ) ? $settings['main_image_position'] : 'center center';
		$thumb_fit     = ! empty( $settings['thumb_image_fit'] ) ? $settings['thumb_image_fit'] : 'cover';

		$aspect_map = [
			'1-1'  => '1 / 1',
			'4-3'  => '4 / 3',
			'16-9' => '16 / 9',
		];

		$main_aspect_val  = isset( $aspect_map[ $main_aspect ] ) ? $aspect_map[ $main_aspect ] : '1 / 1';
		$thumb_aspect_val = isset( $aspect_map[ $thumb_aspect ] ) ? $aspect_map[ $thumb_aspect ] : '1 / 1';

		$is_carousel   = $show_thumbs && count( $items ) > 4;
		$show_arrows   = $is_carousel && 'yes' === $settings['show_carousel_arrows'];

		$first_item = $items[0];
		$widget_id  = $this->get_id();
		?>
		<div class="damena-fish-gallery-wrapper <?php echo $is_carousel ? 'is-carousel-mode' : ''; ?>"
		     id="damena-fish-gallery-<?php echo esc_attr( $widget_id ); ?>"
		     data-widget-id="<?php echo esc_attr( $widget_id ); ?>"
		     data-current-index="0"
		     data-has-carousel="<?php echo $is_carousel ? 'true' : 'false'; ?>"
		     style="--damena-fg-main-aspect: <?php echo esc_attr( $main_aspect_val ); ?>; --damena-fg-thumb-aspect: <?php echo esc_attr( $thumb_aspect_val ); ?>;"
		     role="region"
		     aria-roledescription="carousel"
		     aria-label="<?php esc_attr_e( 'Fish Product Gallery', 'custom-damena-elementor-plugin' ); ?>">

			<!-- Main Focal Image -->
			<div class="damena-fg-main" aria-live="polite">
				<div class="damena-fg-main__inner">
					<img class="damena-fg-main-img"
					     src="<?php echo esc_url( $first_item['full_url'] ); ?>"
					     <?php if ( ! empty( $first_item['srcset'] ) ) : ?>
					     srcset="<?php echo esc_attr( $first_item['srcset'] ); ?>"
					     <?php endif; ?>
					     alt="<?php echo esc_attr( $first_item['alt'] ); ?>"
					     style="object-fit: <?php echo esc_attr( $main_fit ); ?> !important; object-position: <?php echo esc_attr( $main_pos ); ?> !important;"
					     loading="eager"
					     decoding="async" />
				</div>
			</div>

			<!-- Thumbnails Strip / Carousel -->
			<?php if ( $show_thumbs ) : ?>
				<?php if ( $is_carousel ) : ?>
					<div class="damena-fg-carousel-container">
						<?php if ( $show_arrows ) : ?>
							<button type="button"
							        class="damena-fg-nav-btn damena-fg-nav-prev"
							        aria-label="<?php esc_attr_e( 'Previous thumbnails', 'custom-damena-elementor-plugin' ); ?>">
								<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>
							</button>
						<?php endif; ?>

						<div class="damena-fg-carousel-track-wrapper">
							<ul class="damena-fg-thumbnails damena-fg-carousel-track" role="tablist" aria-label="<?php esc_attr_e( 'Product Images Navigation', 'custom-damena-elementor-plugin' ); ?>">
								<?php foreach ( $items as $index => $item ) : ?>
									<?php
									$is_active = 0 === $index;
									$thumb_id  = 'damena-fg-thumb-' . esc_attr( $widget_id ) . '-' . $index;
									?>
									<li class="damena-fg-thumb-item" role="presentation">
										<button type="button"
										        class="damena-fg-thumb <?php echo $is_active ? 'is-active' : ''; ?>"
										        id="<?php echo esc_attr( $thumb_id ); ?>"
										        role="tab"
										        aria-selected="<?php echo $is_active ? 'true' : 'false'; ?>"
										        tabindex="<?php echo $is_active ? '0' : '-1'; ?>"
										        aria-label="<?php echo esc_attr( sprintf( __( 'View image %1$d: %2$s', 'custom-damena-elementor-plugin' ), $index + 1, $item['alt'] ) ); ?>"
										        data-index="<?php echo esc_attr( $index ); ?>"
										        data-full-src="<?php echo esc_url( $item['full_url'] ); ?>"
										        data-full-srcset="<?php echo esc_attr( $item['srcset'] ); ?>"
										        data-alt="<?php echo esc_attr( $item['alt'] ); ?>">
											<img class="damena-fg-thumb-img"
											     src="<?php echo esc_url( $item['thumb_url'] ); ?>"
											     alt="<?php echo esc_attr( $item['alt'] ); ?>"
											     style="object-fit: <?php echo esc_attr( $thumb_fit ); ?> !important;"
											     loading="eager"
											     decoding="async" />
										</button>
									</li>
								<?php endforeach; ?>
							</ul>
						</div>

						<?php if ( $show_arrows ) : ?>
							<button type="button"
							        class="damena-fg-nav-btn damena-fg-nav-next"
							        aria-label="<?php esc_attr_e( 'Next thumbnails', 'custom-damena-elementor-plugin' ); ?>">
								<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
							</button>
						<?php endif; ?>
					</div>
				<?php else : ?>
					<ul class="damena-fg-thumbnails" role="tablist" aria-label="<?php esc_attr_e( 'Product Images Navigation', 'custom-damena-elementor-plugin' ); ?>">
						<?php foreach ( $items as $index => $item ) : ?>
							<?php
							$is_active = 0 === $index;
							$thumb_id  = 'damena-fg-thumb-' . esc_attr( $widget_id ) . '-' . $index;
							?>
							<li class="damena-fg-thumb-item" role="presentation">
								<button type="button"
								        class="damena-fg-thumb <?php echo $is_active ? 'is-active' : ''; ?>"
								        id="<?php echo esc_attr( $thumb_id ); ?>"
								        role="tab"
								        aria-selected="<?php echo $is_active ? 'true' : 'false'; ?>"
								        tabindex="<?php echo $is_active ? '0' : '-1'; ?>"
								        aria-label="<?php echo esc_attr( sprintf( __( 'View image %1$d: %2$s', 'custom-damena-elementor-plugin' ), $index + 1, $item['alt'] ) ); ?>"
								        data-index="<?php echo esc_attr( $index ); ?>"
								        data-full-src="<?php echo esc_url( $item['full_url'] ); ?>"
								        data-full-srcset="<?php echo esc_attr( $item['srcset'] ); ?>"
								        data-alt="<?php echo esc_attr( $item['alt'] ); ?>">
									<img class="damena-fg-thumb-img"
									     src="<?php echo esc_url( $item['thumb_url'] ); ?>"
									     alt="<?php echo esc_attr( $item['alt'] ); ?>"
									     style="object-fit: <?php echo esc_attr( $thumb_fit ); ?> !important;"
									     loading="eager"
									     decoding="async" />
								</button>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			<?php endif; ?>

		</div>
		<?php
	}
}
