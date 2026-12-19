<?php
namespace Damena_Elementor_Widgets\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Text_Shadow;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Icons_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Damena Hero Section Widget.
 *
 * Responsive full-bleed hero carousel built on Elementor Free APIs with
 * Damena Navy directional scrim, dual pill CTAs, circular stepper rail,
 * optional preview cards, Dynamic Tags support, and live editor preview.
 */
class Damena_Hero_Section extends Widget_Base {

	/**
	 * Get widget name.
	 *
	 * @return string Widget name.
	 */
	public function get_name() {
		return 'damena-hero-section';
	}

	/**
	 * Get widget title.
	 *
	 * @return string Widget title.
	 */
	public function get_title() {
		return esc_html__( 'Damena Hero Section', 'custom-damena-elementor-plugin' );
	}

	/**
	 * Get widget icon.
	 *
	 * @return string Widget icon.
	 */
	public function get_icon() {
		return 'eicon-slider-push';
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
		return [ 'damena', 'hero', 'slider', 'carousel', 'banner', 'seafood', 'cta' ];
	}

	/**
	 * Get style dependencies.
	 *
	 * @return array Style dependencies.
	 */
	public function get_style_depends() {
		return [
			'damena-google-fonts',
			'elementor-icons-fa-regular',
			'elementor-icons-fa-solid',
			'damena-hero-section',
		];
	}

	/**
	 * Get script dependencies.
	 *
	 * @return array Script dependencies.
	 */
	public function get_script_depends() {
		return [ 'jquery', 'damena-hero-section' ];
	}

	/**
	 * Register widget controls.
	 */
	protected function register_controls() {
		$this->register_content_slides_controls();
		$this->register_content_slider_settings_controls();

		$this->register_style_container_controls();
		$this->register_style_overlay_controls();
		$this->register_style_subcategory_controls();
		$this->register_style_heading_controls();
		$this->register_style_description_controls();
		$this->register_style_button_controls();
		$this->register_style_cards_controls();
		$this->register_style_controls_panel_controls();
	}

	/**
	 * Content Controls: Hero Slides Repeater.
	 */
	private function register_content_slides_controls() {
		$this->start_controls_section(
			'section_slides',
			[
				'label' => esc_html__( 'Hero Slides', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'slide_image',
			[
				'label'   => esc_html__( 'Background Image', 'custom-damena-elementor-plugin' ),
				'type'    => Controls_Manager::MEDIA,
				'default' => [
					'url' => '',
				],
				'dynamic' => [
					'active' => true,
				],
			]
		);

		$repeater->add_control(
			'slide_image_alt',
			[
				'label'       => esc_html__( 'Image Alt Text', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => esc_html__( 'Describe the scene for accessibility (leave blank if decorative)', 'custom-damena-elementor-plugin' ),
				'dynamic'     => [
					'active' => true,
				],
				'label_block' => true,
			]
		);

		$repeater->add_control(
			'slide_image_position',
			[
				'label'   => esc_html__( 'Image Focal Position', 'custom-damena-elementor-plugin' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'center center',
				'options' => [
					'center center' => esc_html__( 'Center Center', 'custom-damena-elementor-plugin' ),
					'right center'  => esc_html__( 'Right Center', 'custom-damena-elementor-plugin' ),
					'left center'   => esc_html__( 'Left Center', 'custom-damena-elementor-plugin' ),
					'center top'    => esc_html__( 'Center Top', 'custom-damena-elementor-plugin' ),
					'center bottom' => esc_html__( 'Center Bottom', 'custom-damena-elementor-plugin' ),
					'right bottom'  => esc_html__( 'Right Bottom', 'custom-damena-elementor-plugin' ),
				],
			]
		);

		$repeater->add_control(
			'slide_subcategory',
			[
				'label'       => esc_html__( 'Subcategory / Tag', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => esc_html__( 'Indonesian Seafood', 'custom-damena-elementor-plugin' ),
				'dynamic'     => [
					'active' => true,
				],
				'label_block' => true,
				'description' => esc_html__( 'Displayed when "Show Subcategory / Tag" is enabled in Slider Settings or inside Preview Cards.', 'custom-damena-elementor-plugin' ),
			]
		);

		$repeater->add_control(
			'slide_title',
			[
				'label'       => esc_html__( 'Main Heading', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXTAREA,
				'default'     => esc_html__( 'Fresh fish for fresh life.', 'custom-damena-elementor-plugin' ),
				'rows'        => 2,
				'dynamic'     => [
					'active' => true,
				],
				'label_block' => true,
			]
		);

		$repeater->add_control(
			'slide_card_title',
			[
				'label'       => esc_html__( 'Preview Card Title', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => esc_html__( 'Fresh Fish for Fresh Life', 'custom-damena-elementor-plugin' ),
				'dynamic'     => [
					'active' => true,
				],
				'label_block' => true,
				'description' => esc_html__( 'Concise title shown in the optional carousel preview card.', 'custom-damena-elementor-plugin' ),
			]
		);

		$repeater->add_control(
			'slide_description',
			[
				'label'   => esc_html__( 'Description Text', 'custom-damena-elementor-plugin' ),
				'type'    => Controls_Manager::TEXTAREA,
				'default' => esc_html__( 'Damena Seafood lands, grades, and ships hand-lined catch and responsibly farmed seafood across the Indonesian archipelago, with every carton traced back to the fisher or coastal farm.', 'custom-damena-elementor-plugin' ),
				'dynamic' => [
					'active' => true,
				],
				'rows'    => 4,
			]
		);

		$repeater->add_control(
			'slide_button_text',
			[
				'label'   => esc_html__( 'Primary CTA Text', 'custom-damena-elementor-plugin' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Explore products', 'custom-damena-elementor-plugin' ),
				'dynamic' => [
					'active' => true,
				],
			]
		);

		$repeater->add_control(
			'slide_button_link',
			[
				'label'       => esc_html__( 'Primary CTA Link', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://your-link.com',
				'dynamic'     => [
					'active' => true,
				],
				'default'     => [
					'url' => '/products/',
				],
			]
		);

		$repeater->add_control(
			'slide_secondary_button_text',
			[
				'label'   => esc_html__( 'Secondary CTA Text', 'custom-damena-elementor-plugin' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Request a quote', 'custom-damena-elementor-plugin' ),
				'dynamic' => [
					'active' => true,
				],
			]
		);

		$repeater->add_control(
			'slide_secondary_button_link',
			[
				'label'       => esc_html__( 'Secondary CTA Link', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://your-link.com',
				'dynamic'     => [
					'active' => true,
				],
				'default'     => [
					'url' => '/contact/',
				],
			]
		);

		$this->add_control(
			'slides',
			[
				'label'       => esc_html__( 'Slides List', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => [
					[
						'slide_subcategory'           => esc_html__( 'Wild Caught & Farmed', 'custom-damena-elementor-plugin' ),
						'slide_title'                 => esc_html__( 'Fresh fish for fresh life.', 'custom-damena-elementor-plugin' ),
						'slide_card_title'            => esc_html__( 'Fresh Fish for Fresh Life', 'custom-damena-elementor-plugin' ),
						'slide_description'           => esc_html__( 'Damena Seafood lands, grades, and ships hand-lined catch and responsibly farmed seafood across the Indonesian archipelago, with every carton traced back to the fisher or coastal farm.', 'custom-damena-elementor-plugin' ),
						'slide_image'                 => [ 'url' => '' ],
						'slide_image_alt'             => esc_html__( 'Indonesian wooden fishing boat cruising across open coastal waters', 'custom-damena-elementor-plugin' ),
						'slide_image_position'        => 'right center',
						'slide_button_text'           => esc_html__( 'Explore products', 'custom-damena-elementor-plugin' ),
						'slide_button_link'           => [ 'url' => '/products/' ],
						'slide_secondary_button_text' => esc_html__( 'Request a quote', 'custom-damena-elementor-plugin' ),
						'slide_secondary_button_link' => [ 'url' => '/contact/' ],
					],
					[
						'slide_subcategory'           => esc_html__( 'Cold-Chain Hubs', 'custom-damena-elementor-plugin' ),
						'slide_title'                 => esc_html__( 'Cold-chain precision from sea to dock.', 'custom-damena-elementor-plugin' ),
						'slide_card_title'            => esc_html__( 'Cold-Chain Precision', 'custom-damena-elementor-plugin' ),
						'slide_description'           => esc_html__( 'Yellowfin Tuna Loin, Red Snapper Fillet, and Goldband Snapper graded and packed across Makassar Hub, Benoa Bali, Surabaya Port, and Kupang Port.', 'custom-damena-elementor-plugin' ),
						'slide_image'                 => [ 'url' => '' ],
						'slide_image_alt'             => esc_html__( 'Temperature-controlled seafood sorting and packing line', 'custom-damena-elementor-plugin' ),
						'slide_image_position'        => 'center center',
						'slide_button_text'           => esc_html__( 'Explore products', 'custom-damena-elementor-plugin' ),
						'slide_button_link'           => [ 'url' => '/products/' ],
						'slide_secondary_button_text' => esc_html__( 'Request a quote', 'custom-damena-elementor-plugin' ),
						'slide_secondary_button_link' => [ 'url' => '/contact/' ],
					],
					[
						'slide_subcategory'           => esc_html__( 'B2B & Export Supply', 'custom-damena-elementor-plugin' ),
						'slide_title'                 => esc_html__( 'Consistent supply built for wholesale.', 'custom-damena-elementor-plugin' ),
						'slide_card_title'            => esc_html__( 'Wholesale Supply', 'custom-damena-elementor-plugin' ),
						'slide_description'           => esc_html__( 'Standardized cuts for Barramundi, Vannamei Shrimp, Mahi-Mahi, Grouper, and Squid packed in vacuum or IQF cartons for commercial kitchens and exporters.', 'custom-damena-elementor-plugin' ),
						'slide_image'                 => [ 'url' => '' ],
						'slide_image_alt'             => esc_html__( 'Whole and filleted seafood portions prepared for B2B dispatch', 'custom-damena-elementor-plugin' ),
						'slide_image_position'        => 'center center',
						'slide_button_text'           => esc_html__( 'Explore products', 'custom-damena-elementor-plugin' ),
						'slide_button_link'           => [ 'url' => '/products/' ],
						'slide_secondary_button_text' => esc_html__( 'Request a quote', 'custom-damena-elementor-plugin' ),
						'slide_secondary_button_link' => [ 'url' => '/contact/' ],
					],
				],
				'title_field' => '{{{ slide_card_title || slide_title }}}',
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Content Controls: Slider & Layout Settings.
	 */
	private function register_content_slider_settings_controls() {
		$this->start_controls_section(
			'section_slider_settings',
			[
				'label' => esc_html__( 'Slider & Layout Settings', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'heading_tag',
			[
				'label'   => esc_html__( 'Heading HTML Tag', 'custom-damena-elementor-plugin' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h1',
				'options' => [
					'h1' => 'H1',
					'h2' => 'H2',
					'h3' => 'H3',
					'h4' => 'H4',
					'h5' => 'H5',
					'h6' => 'H6',
				],
			]
		);

		$this->add_control(
			'show_subcategory',
			[
				'label'        => esc_html__( 'Show Subcategory / Tag', 'custom-damena-elementor-plugin' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'custom-damena-elementor-plugin' ),
				'label_off'    => esc_html__( 'No', 'custom-damena-elementor-plugin' ),
				'return_value' => 'yes',
				'default'      => '',
				'description'  => esc_html__( 'Disabled by default to keep the hero focal heading clean.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'show_secondary_button',
			[
				'label'        => esc_html__( 'Show Secondary CTA Button', 'custom-damena-elementor-plugin' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'custom-damena-elementor-plugin' ),
				'label_off'    => esc_html__( 'No', 'custom-damena-elementor-plugin' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			]
		);

		$this->add_control(
			'show_preview_cards',
			[
				'label'        => esc_html__( 'Show Carousel Preview Cards', 'custom-damena-elementor-plugin' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'custom-damena-elementor-plugin' ),
				'label_off'    => esc_html__( 'No', 'custom-damena-elementor-plugin' ),
				'return_value' => 'yes',
				'default'      => '',
				'description'  => esc_html__( 'Optional right-column slide cards. Off by default to leave hero photography unobstructed.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'autoplay',
			[
				'label'        => esc_html__( 'Autoplay', 'custom-damena-elementor-plugin' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'On', 'custom-damena-elementor-plugin' ),
				'label_off'    => esc_html__( 'Off', 'custom-damena-elementor-plugin' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
			]
		);

		$this->add_control(
			'autoplay_speed',
			[
				'label'     => esc_html__( 'Autoplay Delay (ms)', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 6500,
				'min'       => 2000,
				'max'       => 20000,
				'step'      => 500,
				'condition' => [
					'autoplay' => 'yes',
				],
			]
		);

		$this->add_control(
			'pause_on_hover',
			[
				'label'        => esc_html__( 'Pause Autoplay on Hover / Focus', 'custom-damena-elementor-plugin' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'custom-damena-elementor-plugin' ),
				'label_off'    => esc_html__( 'No', 'custom-damena-elementor-plugin' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => [
					'autoplay' => 'yes',
				],
			]
		);

		$this->add_control(
			'show_pause_button',
			[
				'label'        => esc_html__( 'Show Pause / Play Button', 'custom-damena-elementor-plugin' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'custom-damena-elementor-plugin' ),
				'label_off'    => esc_html__( 'No', 'custom-damena-elementor-plugin' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => [
					'autoplay' => 'yes',
				],
				'description'  => esc_html__( 'Accessible pause control for auto-advancing slides (WCAG 2.2.2).', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'show_arrows',
			[
				'label'        => esc_html__( 'Show Navigation Arrows', 'custom-damena-elementor-plugin' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'custom-damena-elementor-plugin' ),
				'label_off'    => esc_html__( 'No', 'custom-damena-elementor-plugin' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
			]
		);

		$this->add_control(
			'prev_icon',
			[
				'label'       => esc_html__( 'Previous Icon', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::ICONS,
				'default'     => [
					'value'   => '',
					'library' => '',
				],
				'condition'   => [
					'show_arrows' => 'yes',
				],
				'description' => esc_html__( 'Leave empty to use the crisp default left chevron.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'next_icon',
			[
				'label'       => esc_html__( 'Next Icon', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::ICONS,
				'default'     => [
					'value'   => '',
					'library' => '',
				],
				'condition'   => [
					'show_arrows' => 'yes',
				],
				'description' => esc_html__( 'Leave empty to use the crisp default right chevron.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'show_progress',
			[
				'label'        => esc_html__( 'Show Progress Bar', 'custom-damena-elementor-plugin' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'custom-damena-elementor-plugin' ),
				'label_off'    => esc_html__( 'No', 'custom-damena-elementor-plugin' ),
				'return_value' => 'yes',
				'default'      => '',
			]
		);

		$this->add_control(
			'show_counter',
			[
				'label'        => esc_html__( 'Show Slide Counter', 'custom-damena-elementor-plugin' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'custom-damena-elementor-plugin' ),
				'label_off'    => esc_html__( 'No', 'custom-damena-elementor-plugin' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			]
		);

		$this->add_control(
			'counter_separator',
			[
				'label'     => esc_html__( 'Counter Separator', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => '/',
				'condition' => [
					'show_counter' => 'yes',
				],
			]
		);

		$this->add_control(
			'keyboard_nav',
			[
				'label'        => esc_html__( 'Keyboard Navigation', 'custom-damena-elementor-plugin' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'custom-damena-elementor-plugin' ),
				'label_off'    => esc_html__( 'No', 'custom-damena-elementor-plugin' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style Controls: Container & Dimensions.
	 */
	private function register_style_container_controls() {
		$this->start_controls_section(
			'section_style_container',
			[
				'label' => esc_html__( 'Container & Layout', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'section_min_height',
			[
				'label'          => esc_html__( 'Minimum Height', 'custom-damena-elementor-plugin' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => [ 'px', 'vh', 'dvh' ],
				'range'          => [
					'px'  => [ 'min' => 360, 'max' => 1400 ],
					'vh'  => [ 'min' => 40, 'max' => 100 ],
					'dvh' => [ 'min' => 40, 'max' => 100 ],
				],
				'default'        => [
					'unit' => 'px',
					'size' => 680,
				],
				'tablet_default' => [
					'unit' => 'px',
					'size' => 600,
				],
				'mobile_default' => [
					'unit' => 'px',
					'size' => 560,
				],
				'selectors'      => [
					'{{WRAPPER}} .damena-hero-section-wrapper' => 'min-height: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'content_max_width',
			[
				'label'      => esc_html__( 'Content Max Width', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [
					'px' => [ 'min' => 600, 'max' => 1920 ],
					'%'  => [ 'min' => 60, 'max' => 100 ],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 1140,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-hero-section-wrapper' => '--damena-hero-max-width: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'copy_stack_max_width',
			[
				'label'          => esc_html__( 'Copy Stack Max Width', 'custom-damena-elementor-plugin' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => [ 'px', '%' ],
				'range'          => [
					'px' => [ 'min' => 320, 'max' => 900 ],
					'%'  => [ 'min' => 40, 'max' => 100 ],
				],
				'default'        => [
					'unit' => 'px',
					'size' => 560,
				],
				'tablet_default' => [
					'unit' => 'px',
					'size' => 480,
				],
				'mobile_default' => [
					'unit' => '%',
					'size' => 100,
				],
				'selectors'      => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-left' => 'flex-basis: {{SIZE}}{{UNIT}}; max-width: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'content_vertical_align',
			[
				'label'          => esc_html__( 'Content Vertical Alignment', 'custom-damena-elementor-plugin' ),
				'type'           => Controls_Manager::CHOOSE,
				'options'        => [
					'flex-start' => [
						'title' => esc_html__( 'Top', 'custom-damena-elementor-plugin' ),
						'icon'  => 'eicon-v-align-top',
					],
					'center'     => [
						'title' => esc_html__( 'Middle', 'custom-damena-elementor-plugin' ),
						'icon'  => 'eicon-v-align-middle',
					],
					'flex-end'   => [
						'title' => esc_html__( 'Bottom', 'custom-damena-elementor-plugin' ),
						'icon'  => 'eicon-v-align-bottom',
					],
				],
				'default'        => 'center',
				'tablet_default' => 'center',
				'mobile_default' => 'flex-end',
				'selectors'      => [
					'{{WRAPPER}} .damena-hero-section-wrapper' => 'justify-content: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'section_padding',
			[
				'label'          => esc_html__( 'Section Padding', 'custom-damena-elementor-plugin' ),
				'type'           => Controls_Manager::DIMENSIONS,
				'size_units'     => [ 'px', 'em', '%' ],
				'default'        => [
					'top'      => '64',
					'right'    => '20',
					'bottom'   => '64',
					'left'     => '20',
					'unit'     => 'px',
					'isLinked' => false,
				],
				'tablet_default' => [
					'top'      => '48',
					'right'    => '32',
					'bottom'   => '48',
					'left'     => '32',
					'unit'     => 'px',
					'isLinked' => false,
				],
				'mobile_default' => [
					'top'      => '48',
					'right'    => '16',
					'bottom'   => '32',
					'left'     => '16',
					'unit'     => 'px',
					'isLinked' => false,
				],
				'selectors'      => [
					'{{WRAPPER}} .damena-hero-section-wrapper' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'columns_gap',
			[
				'label'      => esc_html__( 'Columns Gap (With Preview Cards)', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'vw' ],
				'range'      => [
					'px' => [ 'min' => 0, 'max' => 120 ],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 48,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-inner' => 'gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'hero_bg_color',
			[
				'label'     => esc_html__( 'Fallback Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#10273C',
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper' => 'background-color: {{VALUE}}; --damena-hero-bg: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'primary_color',
			[
				'label'     => esc_html__( 'Accent Color (Navy Focus / Gold)', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#E4BE21',
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper' => '--damena-hero-accent: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'secondary_color',
			[
				'label'     => esc_html__( 'Secondary Muted Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#C9D6E2',
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper' => '--damena-hero-muted: {{VALUE}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style Controls: Background Overlay & Directional Scrim.
	 */
	private function register_style_overlay_controls() {
		$this->start_controls_section(
			'section_style_overlay',
			[
				'label' => esc_html__( 'Background Overlay & Scrim', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'show_scrim',
			[
				'label'        => esc_html__( 'Enable Scrim Gradient', 'custom-damena-elementor-plugin' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'custom-damena-elementor-plugin' ),
				'label_off'    => esc_html__( 'No', 'custom-damena-elementor-plugin' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			]
		);

		$this->add_responsive_control(
			'scrim_angle',
			[
				'label'          => esc_html__( 'Gradient Angle (deg)', 'custom-damena-elementor-plugin' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => [ 'deg' ],
				'range'          => [
					'deg' => [ 'min' => 0, 'max' => 360, 'step' => 1 ],
				],
				'default'        => [
					'unit' => 'deg',
					'size' => 270,
				],
				'tablet_default' => [
					'unit' => 'deg',
					'size' => 270,
				],
				'mobile_default' => [
					'unit' => 'deg',
					'size' => 180,
				],
				'condition'      => [
					'show_scrim' => 'yes',
				],
				'selectors'      => [
					'{{WRAPPER}} .damena-hero-section-wrapper' => '--damena-hero-scrim-angle: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'scrim_start_color',
			[
				'label'     => esc_html__( 'Start Color (Transparent Edge)', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(87, 199, 133, 0)',
				'condition' => [
					'show_scrim' => 'yes',
				],
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper' => '--damena-hero-scrim-start: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'scrim_start_stop',
			[
				'label'      => esc_html__( 'Start Stop (%)', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ '%' ],
				'range'      => [
					'%' => [ 'min' => 0, 'max' => 50 ],
				],
				'default'    => [
					'unit' => '%',
					'size' => 0,
				],
				'condition'  => [
					'show_scrim' => 'yes',
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-hero-section-wrapper' => '--damena-hero-scrim-start-stop: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'scrim_end_color',
			[
				'label'     => esc_html__( 'End Color (Copy Backdrop)', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#10273C',
				'condition' => [
					'show_scrim' => 'yes',
				],
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper' => '--damena-hero-scrim-end: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'scrim_end_stop',
			[
				'label'          => esc_html__( 'End Stop (%)', 'custom-damena-elementor-plugin' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => [ '%' ],
				'range'          => [
					'%' => [ 'min' => 25, 'max' => 100 ],
				],
				'default'        => [
					'unit' => '%',
					'size' => 65,
				],
				'tablet_default' => [
					'unit' => '%',
					'size' => 65,
				],
				'mobile_default' => [
					'unit' => '%',
					'size' => 77,
				],
				'condition'      => [
					'show_scrim' => 'yes',
				],
				'selectors'      => [
					'{{WRAPPER}} .damena-hero-section-wrapper' => '--damena-hero-scrim-end-stop: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'show_vignette',
			[
				'label'        => esc_html__( 'Show Bottom Vignette', 'custom-damena-elementor-plugin' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'custom-damena-elementor-plugin' ),
				'label_off'    => esc_html__( 'No', 'custom-damena-elementor-plugin' ),
				'return_value' => 'yes',
				'default'      => '',
				'separator'    => 'before',
			]
		);

		$this->add_control(
			'vignette_color',
			[
				'label'     => esc_html__( 'Bottom Vignette Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(16, 39, 60, 0.72)',
				'condition' => [
					'show_vignette' => 'yes',
				],
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-vignette' => 'background: linear-gradient(to top, {{VALUE}} 0%, transparent 100%);',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style Controls: Subcategory / Tag.
	 */
	private function register_style_subcategory_controls() {
		$this->start_controls_section(
			'section_style_subcategory',
			[
				'label'     => esc_html__( 'Subcategory / Tag', 'custom-damena-elementor-plugin' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [
					'show_subcategory' => 'yes',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'subcategory_typography',
				'selector' => '{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-subheading-title',
			]
		);

		$this->add_control(
			'subcategory_color',
			[
				'label'     => esc_html__( 'Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#FFFFFF',
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-subheading-title' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'subcategory_bottom_spacing',
			[
				'label'      => esc_html__( 'Bottom Spacing', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em' ],
				'range'      => [
					'px' => [ 'min' => 0, 'max' => 60 ],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 14,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-subheading-wrap' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style Controls: Main Heading.
	 */
	private function register_style_heading_controls() {
		$this->start_controls_section(
			'section_style_heading',
			[
				'label' => esc_html__( 'Main Heading', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'heading_typography',
				'selector' => '{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-title',
			]
		);

		$this->add_control(
			'heading_color',
			[
				'label'     => esc_html__( 'Heading Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#FFFFFF',
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-title' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Text_Shadow::get_type(),
			[
				'name'     => 'heading_text_shadow',
				'selector' => '{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-title',
			]
		);

		$this->add_responsive_control(
			'heading_bottom_spacing',
			[
				'label'      => esc_html__( 'Bottom Spacing', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em' ],
				'range'      => [
					'px' => [ 'min' => 0, 'max' => 60 ],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 16,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-heading-wrap' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style Controls: Description Text.
	 */
	private function register_style_description_controls() {
		$this->start_controls_section(
			'section_style_description',
			[
				'label' => esc_html__( 'Description Text', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'desc_typography',
				'selector' => '{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-desc',
			]
		);

		$this->add_control(
			'desc_color',
			[
				'label'     => esc_html__( 'Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(255, 255, 255, 0.90)',
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-desc' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'desc_max_width',
			[
				'label'      => esc_html__( 'Max Width', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [
					'px' => [ 'min' => 260, 'max' => 760 ],
					'%'  => [ 'min' => 40, 'max' => 100 ],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 520,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-desc-wrap' => 'max-width: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'desc_bottom_spacing',
			[
				'label'      => esc_html__( 'Bottom Spacing', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em' ],
				'range'      => [
					'px' => [ 'min' => 0, 'max' => 80 ],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 28,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-desc-wrap' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style Controls: Primary & Secondary CTA Buttons.
	 */
	private function register_style_button_controls() {
		$this->start_controls_section(
			'section_style_button',
			[
				'label' => esc_html__( 'CTA Buttons', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'cta_row_gap',
			[
				'label'      => esc_html__( 'Gap Between CTAs', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em' ],
				'range'      => [
					'px' => [ 'min' => 8, 'max' => 48 ],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 12,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-cta-row' => 'gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'button_bottom_spacing',
			[
				'label'      => esc_html__( 'CTA Row Bottom Spacing', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em' ],
				'range'      => [
					'px' => [ 'min' => 0, 'max' => 100 ],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 32,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-cta-row' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				],
			]
		);

		// Primary CTA
		$this->add_control(
			'heading_primary_cta',
			[
				'label'     => esc_html__( 'Primary CTA', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'button_typography',
				'selector' => '{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-btn--primary',
			]
		);

		$this->start_controls_tabs( 'tabs_button_style' );

		$this->start_controls_tab(
			'tab_button_normal',
			[
				'label' => esc_html__( 'Normal', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'button_text_color',
			[
				'label'     => esc_html__( 'Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#10273C',
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-btn--primary' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'button_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#FFFFFF',
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-btn--primary' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'button_border_color',
			[
				'label'     => esc_html__( 'Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#FFFFFF',
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-btn--primary' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_button_hover',
			[
				'label' => esc_html__( 'Hover', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'button_hover_text_color',
			[
				'label'     => esc_html__( 'Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#10273C',
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-btn--primary:hover, {{WRAPPER}} .damena-hero-section-wrapper .damena-hero-btn--primary:focus-visible' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'button_hover_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#F5EFE2',
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-btn--primary:hover, {{WRAPPER}} .damena-hero-section-wrapper .damena-hero-btn--primary:focus-visible' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'button_hover_border_color',
			[
				'label'     => esc_html__( 'Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#F5EFE2',
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-btn--primary:hover, {{WRAPPER}} .damena-hero-section-wrapper .damena-hero-btn--primary:focus-visible' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_control(
			'button_border_width',
			[
				'label'      => esc_html__( 'Border Width', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [ 'min' => 0, 'max' => 4 ],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 1,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-btn--primary' => 'border-width: {{SIZE}}{{UNIT}};',
				],
				'separator'  => 'before',
			]
		);

		$this->add_responsive_control(
			'button_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%' ],
				'default'    => [
					'top'      => '999',
					'right'    => '999',
					'bottom'   => '999',
					'left'     => '999',
					'unit'     => 'px',
					'isLinked' => true,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-btn--primary' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'button_padding',
			[
				'label'      => esc_html__( 'Padding', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', '%' ],
				'default'    => [
					'top'      => '12',
					'right'    => '24',
					'bottom'   => '12',
					'left'     => '24',
					'unit'     => 'px',
					'isLinked' => false,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-btn--primary' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		// Secondary CTA
		$this->add_control(
			'heading_secondary_cta',
			[
				'label'     => esc_html__( 'Secondary CTA', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => [
					'show_secondary_button' => 'yes',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'      => 'secondary_button_typography',
				'selector'  => '{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-btn--secondary',
				'condition' => [
					'show_secondary_button' => 'yes',
				],
			]
		);

		$this->start_controls_tabs(
			'tabs_secondary_button_style',
			[
				'condition' => [
					'show_secondary_button' => 'yes',
				],
			]
		);

		$this->start_controls_tab(
			'tab_secondary_button_normal',
			[
				'label' => esc_html__( 'Normal', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'secondary_button_text_color',
			[
				'label'     => esc_html__( 'Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#FFFFFF',
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-btn--secondary' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'secondary_button_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(16, 39, 60, 0.45)',
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-btn--secondary' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'secondary_button_border_color',
			[
				'label'     => esc_html__( 'Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(255, 255, 255, 0.55)',
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-btn--secondary' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_secondary_button_hover',
			[
				'label' => esc_html__( 'Hover', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'secondary_button_hover_text_color',
			[
				'label'     => esc_html__( 'Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#FFFFFF',
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-btn--secondary:hover, {{WRAPPER}} .damena-hero-section-wrapper .damena-hero-btn--secondary:focus-visible' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'secondary_button_hover_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(255, 255, 255, 0.14)',
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-btn--secondary:hover, {{WRAPPER}} .damena-hero-section-wrapper .damena-hero-btn--secondary:focus-visible' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'secondary_button_hover_border_color',
			[
				'label'     => esc_html__( 'Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#FFFFFF',
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-btn--secondary:hover, {{WRAPPER}} .damena-hero-section-wrapper .damena-hero-btn--secondary:focus-visible' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_control(
			'secondary_button_border_width',
			[
				'label'      => esc_html__( 'Border Width', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [ 'min' => 0, 'max' => 4 ],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 1,
				],
				'condition'  => [
					'show_secondary_button' => 'yes',
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-btn--secondary' => 'border-width: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'secondary_button_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%' ],
				'default'    => [
					'top'      => '999',
					'right'    => '999',
					'bottom'   => '999',
					'left'     => '999',
					'unit'     => 'px',
					'isLinked' => true,
				],
				'condition'  => [
					'show_secondary_button' => 'yes',
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-btn--secondary' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'secondary_button_padding',
			[
				'label'      => esc_html__( 'Padding', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', '%' ],
				'default'    => [
					'top'      => '12',
					'right'    => '24',
					'bottom'   => '12',
					'left'     => '24',
					'unit'     => 'px',
					'isLinked' => false,
				],
				'condition'  => [
					'show_secondary_button' => 'yes',
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-btn--secondary' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style Controls: Optional Carousel Preview Cards.
	 */
	private function register_style_cards_controls() {
		$this->start_controls_section(
			'section_style_cards',
			[
				'label'     => esc_html__( 'Carousel Preview Cards', 'custom-damena-elementor-plugin' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [
					'show_preview_cards' => 'yes',
				],
			]
		);

		$this->add_responsive_control(
			'card_width',
			[
				'label'      => esc_html__( 'Card Width', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [ 'min' => 120, 'max' => 350 ],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 215,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-card-item' => 'flex: 0 0 {{SIZE}}{{UNIT}}; width: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'card_height',
			[
				'label'      => esc_html__( 'Card Height', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [ 'min' => 150, 'max' => 500 ],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 300,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-card-item' => 'height: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'cards_gap',
			[
				'label'      => esc_html__( 'Gap Between Cards', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [ 'min' => 0, 'max' => 60 ],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 20,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-cards-track' => 'gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'card_border_radius',
			[
				'label'      => esc_html__( 'Card Border Radius', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [ 'min' => 0, 'max' => 32 ],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 12,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-card-item' => 'border-radius: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'card_border_color',
			[
				'label'     => esc_html__( 'Card Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(255, 255, 255, 0.24)',
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-card-item' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'card_hover_border_color',
			[
				'label'     => esc_html__( 'Card Hover Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#E4BE21',
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-card-item:hover, {{WRAPPER}} .damena-hero-section-wrapper .damena-hero-card-item:focus-visible' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style Controls: Navigation Stepper Rail & Counter.
	 */
	private function register_style_controls_panel_controls() {
		$this->start_controls_section(
			'section_style_controls_panel',
			[
				'label' => esc_html__( 'Navigation Controls & Counter', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'controls_panel_padding_top',
			[
				'label'      => esc_html__( 'Panel Top Padding', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em' ],
				'range'      => [
					'px' => [ 'min' => 0, 'max' => 60 ],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 0,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-controls-panel' => 'padding-top: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'controls_panel_show_divider',
			[
				'label'        => esc_html__( 'Show Top Divider Rule', 'custom-damena-elementor-plugin' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'custom-damena-elementor-plugin' ),
				'label_off'    => esc_html__( 'No', 'custom-damena-elementor-plugin' ),
				'return_value' => 'yes',
				'default'      => '',
			]
		);

		$this->add_control(
			'controls_panel_border_color',
			[
				'label'     => esc_html__( 'Divider Rule Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(255, 255, 255, 0.20)',
				'condition' => [
					'controls_panel_show_divider' => 'yes',
				],
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-controls-panel.has-divider' => 'border-top-color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'arrows_gap',
			[
				'label'      => esc_html__( 'Arrows Gap', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [ 'min' => 8, 'max' => 40 ],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 12,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-controls-left' => 'gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'counter_gap',
			[
				'label'      => esc_html__( 'Gap Between Controls & Counter', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [ 'min' => 8, 'max' => 48 ],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 16,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-controls-panel' => 'gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'arrow_button_size',
			[
				'label'      => esc_html__( 'Arrow Button Size', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [ 'min' => 44, 'max' => 72 ],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 44,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-nav-btn' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}; min-width: {{SIZE}}{{UNIT}}; min-height: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'arrow_icon_size',
			[
				'label'      => esc_html__( 'Arrow Icon Size', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em' ],
				'range'      => [
					'px' => [ 'min' => 12, 'max' => 36 ],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 18,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-nav-btn .elementor-icon, {{WRAPPER}} .damena-hero-section-wrapper .damena-hero-nav-btn i, {{WRAPPER}} .damena-hero-section-wrapper .damena-hero-nav-btn svg, {{WRAPPER}} .damena-hero-section-wrapper .damena-hero-nav-btn img' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}; font-size: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'arrow_border_radius',
			[
				'label'      => esc_html__( 'Arrow Button Radius', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [
					'px' => [ 'min' => 0, 'max' => 999 ],
					'%'  => [ 'min' => 0, 'max' => 50 ],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 999,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-nav-btn' => 'border-radius: {{SIZE}}{{UNIT}};',
				],
			]
		);

		// Previous & Pause Button Styles
		$this->add_control(
			'heading_prev_arrow_style',
			[
				'label'     => esc_html__( 'Previous & Pause Buttons', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->start_controls_tabs( 'tabs_arrow_button_style' );

		$this->start_controls_tab(
			'tab_arrow_button_normal',
			[
				'label' => esc_html__( 'Normal', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'arrow_icon_color',
			[
				'label'     => esc_html__( 'Icon / SVG Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#FFFFFF',
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-nav-btn--outline' => 'color: {{VALUE}};',
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-nav-btn--outline i' => 'color: {{VALUE}};',
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-nav-btn--outline svg' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'arrow_btn_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(16, 39, 60, 0.45)',
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-nav-btn--outline' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'arrow_btn_border_color',
			[
				'label'     => esc_html__( 'Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(255, 255, 255, 0.55)',
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-nav-btn--outline' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_arrow_button_hover',
			[
				'label' => esc_html__( 'Hover', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'arrow_icon_hover_color',
			[
				'label'     => esc_html__( 'Icon / SVG Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#FFFFFF',
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-nav-btn--outline:hover' => 'color: {{VALUE}};',
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-nav-btn--outline:hover i' => 'color: {{VALUE}};',
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-nav-btn--outline:hover svg' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'arrow_btn_hover_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(255, 255, 255, 0.14)',
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-nav-btn--outline:hover' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'arrow_btn_hover_border_color',
			[
				'label'     => esc_html__( 'Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#FFFFFF',
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-nav-btn--outline:hover' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		// Next Button Styles (solid white circle by default)
		$this->add_control(
			'heading_next_arrow_style',
			[
				'label'     => esc_html__( 'Next Button', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->start_controls_tabs( 'tabs_next_arrow_button_style' );

		$this->start_controls_tab(
			'tab_next_arrow_button_normal',
			[
				'label' => esc_html__( 'Normal', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'next_arrow_icon_color',
			[
				'label'     => esc_html__( 'Icon / SVG Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#10273C',
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-nav-btn--filled' => 'color: {{VALUE}};',
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-nav-btn--filled i' => 'color: {{VALUE}};',
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-nav-btn--filled svg' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'next_arrow_btn_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#FFFFFF',
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-nav-btn--filled' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'next_arrow_btn_border_color',
			[
				'label'     => esc_html__( 'Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#FFFFFF',
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-nav-btn--filled' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_next_arrow_button_hover',
			[
				'label' => esc_html__( 'Hover', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'next_arrow_icon_hover_color',
			[
				'label'     => esc_html__( 'Icon / SVG Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#10273C',
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-nav-btn--filled:hover' => 'color: {{VALUE}};',
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-nav-btn--filled:hover i' => 'color: {{VALUE}};',
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-nav-btn--filled:hover svg' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'next_arrow_btn_hover_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#F5EFE2',
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-nav-btn--filled:hover' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'next_arrow_btn_hover_border_color',
			[
				'label'     => esc_html__( 'Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#F5EFE2',
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-nav-btn--filled:hover' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		// Progress Bar & Counter
		$this->add_control(
			'heading_progress_counter_style',
			[
				'label'     => esc_html__( 'Progress Bar & Slide Counter', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'progress_bar_color',
			[
				'label'     => esc_html__( 'Progress Bar Active Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#E4BE21',
				'condition' => [
					'show_progress' => 'yes',
				],
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-progress-bar' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'progress_track_color',
			[
				'label'     => esc_html__( 'Progress Track Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(255, 255, 255, 0.24)',
				'condition' => [
					'show_progress' => 'yes',
				],
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-progress-track' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'      => 'counter_typography',
				'selector'  => '{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-counter-display',
				'condition' => [
					'show_counter' => 'yes',
				],
			]
		);

		$this->add_control(
			'counter_active_color',
			[
				'label'     => esc_html__( 'Current Slide Number Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#FFFFFF',
				'condition' => [
					'show_counter' => 'yes',
				],
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-current-num' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'counter_total_color',
			[
				'label'     => esc_html__( 'Total Slides & Separator Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#C9D6E2',
				'condition' => [
					'show_counter' => 'yes',
				],
				'selectors' => [
					'{{WRAPPER}} .damena-hero-section-wrapper .damena-hero-total-num, {{WRAPPER}} .damena-hero-section-wrapper .damena-hero-counter-sep' => 'color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Sanitize multiline heading/description safely while preserving line breaks.
	 *
	 * @param string $text Raw input text.
	 * @return string Safe HTML string.
	 */
	private function sanitize_rich_copy( $text ) {
		return wp_kses(
			(string) $text,
			[
				'br'     => [],
				'strong' => [],
				'em'     => [],
				'span'   => [ 'class' => [] ],
			]
		);
	}

	/**
	 * Build normalized URL rel attribute string.
	 *
	 * @param array $link Elementor URL control value.
	 * @return string
	 */
	private function build_link_rel( $link ) {
		$rels = [];
		if ( ! empty( $link['is_external'] ) ) {
			$rels[] = 'noopener';
			$rels[] = 'noreferrer';
		}
		if ( ! empty( $link['nofollow'] ) ) {
			$rels[] = 'nofollow';
		}
		return implode( ' ', $rels );
	}

	/**
	 * Validate heading tag selection against allowed HTML heading tags.
	 *
	 * @param string $tag Requested tag name.
	 * @return string Safe heading tag.
	 */
	private function validate_heading_tag( $tag ) {
		$allowed = [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ];
		return in_array( $tag, $allowed, true ) ? $tag : 'h1';
	}

	/**
	 * Normalize a WordPress post/page title to clean plain text.
	 *
	 * @param string $title Raw title HTML.
	 * @return string Plain trimmed title.
	 */
	private function clean_plain_title( $title ) {
		$decoded = html_entity_decode( wp_strip_all_tags( (string) $title ), ENT_QUOTES, 'UTF-8' );
		return trim( preg_replace( '/\s+/', ' ', $decoded ) );
	}

	/**
	 * Convert a URL slug or hash fragment into a readable title-case label.
	 *
	 * @param string $slug Raw slug segment.
	 * @return string Human-readable label.
	 */
	private function humanize_url_slug( $slug ) {
		$slug = rawurldecode( (string) $slug );
		$slug = preg_replace( '/[-_]+/', ' ', $slug );
		$slug = trim( preg_replace( '/\s+/', ' ', $slug ) );
		if ( '' === $slug ) {
			return '';
		}
		return ucwords( strtolower( $slug ) );
	}

	/**
	 * Resolve a hover tooltip label describing the destination of a CTA URL.
	 *
	 * Prefers the published WordPress page/post title for internal links and
	 * falls back to a formatted slug, section label, or external hostname.
	 *
	 * @param string $url Raw or sanitized destination URL.
	 * @return string Tooltip text, or empty string when URL is empty/placeholder.
	 */
	private function resolve_cta_tooltip( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url || '#' === $url ) {
			return '';
		}

		if ( 0 === stripos( $url, 'mailto:' ) ) {
			$email = trim( explode( '?', substr( $url, 7 ) )[0] );
			return '' !== $email
				/* translators: %s: Email address */
				? sprintf( __( 'Send email to %s', 'custom-damena-elementor-plugin' ), $email )
				: __( 'Send an email', 'custom-damena-elementor-plugin' );
		}

		if ( 0 === stripos( $url, 'tel:' ) ) {
			$phone = trim( substr( $url, 4 ) );
			return '' !== $phone
				/* translators: %s: Phone number */
				? sprintf( __( 'Call %s', 'custom-damena-elementor-plugin' ), $phone )
				: __( 'Make a call', 'custom-damena-elementor-plugin' );
		}

		if ( 0 === strpos( $url, '#' ) ) {
			$anchor = $this->humanize_url_slug( substr( $url, 1 ) );
			return '' !== $anchor
				/* translators: %s: Page section title */
				? sprintf( __( 'Click to %s section', 'custom-damena-elementor-plugin' ), $anchor )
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
			/* translators: %s: External website hostname */
			return sprintf( __( 'Visit %s', 'custom-damena-elementor-plugin' ), $url_host );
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

		if ( preg_match( '/\bpage$/i', $title ) ) {
			/* translators: %s: Destination page title ending with "page" */
			return sprintf( __( 'Click to %s', 'custom-damena-elementor-plugin' ), $title );
		}

		/* translators: %s: Destination page title */
		return sprintf( __( 'Click to %s page', 'custom-damena-elementor-plugin' ), $title );
	}

	/**
	 * Render widget output on the frontend.
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$slides   = ! empty( $settings['slides'] ) && is_array( $settings['slides'] ) ? $settings['slides'] : [];

		if ( empty( $slides ) ) {
			return;
		}

		$total_slides          = count( $slides );
		$heading_tag           = $this->validate_heading_tag( $settings['heading_tag'] ?? 'h1' );
		$show_subcategory      = ( 'yes' === ( $settings['show_subcategory'] ?? '' ) );
		$show_secondary_button = ( 'yes' === ( $settings['show_secondary_button'] ?? 'yes' ) );
		$show_preview_cards    = ( 'yes' === ( $settings['show_preview_cards'] ?? '' ) );
		$show_scrim            = ( 'yes' === ( $settings['show_scrim'] ?? 'yes' ) );
		$show_vignette         = ( 'yes' === ( $settings['show_vignette'] ?? '' ) );
		$show_arrows           = ( 'yes' === ( $settings['show_arrows'] ?? 'yes' ) );
		$show_progress         = ( 'yes' === ( $settings['show_progress'] ?? '' ) );
		$show_counter          = ( 'yes' === ( $settings['show_counter'] ?? 'yes' ) );
		$autoplay              = ( 'yes' === ( $settings['autoplay'] ?? 'yes' ) );
		$show_pause_button     = $autoplay && ( 'yes' === ( $settings['show_pause_button'] ?? 'yes' ) );
		$has_divider           = ( 'yes' === ( $settings['controls_panel_show_divider'] ?? '' ) );
		$counter_separator     = isset( $settings['counter_separator'] ) && '' !== $settings['counter_separator'] ? $settings['counter_separator'] : '/';

		$slider_config = [
			'autoplay'              => $autoplay,
			'autoplay_speed'        => ! empty( $settings['autoplay_speed'] ) ? (int) $settings['autoplay_speed'] : 6500,
			'pause_on_hover'        => ( 'yes' === ( $settings['pause_on_hover'] ?? 'yes' ) ),
			'keyboard_nav'          => ( 'yes' === ( $settings['keyboard_nav'] ?? 'yes' ) ),
			'show_preview_cards'    => $show_preview_cards,
			'show_secondary_button' => $show_secondary_button,
			'show_subcategory'      => $show_subcategory,
			'show_progress'         => $show_progress,
			'total_slides'          => $total_slides,
		];

		$slides_data   = [];
		$tooltip_cache = [];
		foreach ( $slides as $index => $slide ) {
			$prim_link = ! empty( $slide['slide_button_link'] ) && is_array( $slide['slide_button_link'] ) ? $slide['slide_button_link'] : [];
			$sec_link  = ! empty( $slide['slide_secondary_button_link'] ) && is_array( $slide['slide_secondary_button_link'] ) ? $slide['slide_secondary_button_link'] : [];

			$prim_text = isset( $slide['slide_button_text'] ) ? (string) $slide['slide_button_text'] : '';
			$sec_text  = isset( $slide['slide_secondary_button_text'] ) ? (string) $slide['slide_secondary_button_text'] : '';

			$prim_url = ! empty( $prim_link['url'] ) ? esc_url_raw( $prim_link['url'] ) : '#';
			$sec_url  = ! empty( $sec_link['url'] ) ? esc_url_raw( $sec_link['url'] ) : '#';

			if ( ! array_key_exists( $prim_url, $tooltip_cache ) ) {
				$tooltip_cache[ $prim_url ] = $this->resolve_cta_tooltip( $prim_url );
			}
			if ( ! array_key_exists( $sec_url, $tooltip_cache ) ) {
				$tooltip_cache[ $sec_url ] = $this->resolve_cta_tooltip( $sec_url );
			}

			$slides_data[] = [
				'id'               => $index,
				'subcategory'      => isset( $slide['slide_subcategory'] ) ? trim( (string) $slide['slide_subcategory'] ) : '',
				'title'            => ! empty( $slide['slide_title'] ) ? $this->sanitize_rich_copy( $slide['slide_title'] ) : '',
				'plainTitle'       => ! empty( $slide['slide_title'] ) ? wp_strip_all_tags( (string) $slide['slide_title'] ) : '',
				'singleTitle'      => ! empty( $slide['slide_card_title'] ) ? (string) $slide['slide_card_title'] : ( ! empty( $slide['slide_title'] ) ? wp_strip_all_tags( (string) $slide['slide_title'] ) : '' ),
				'desc'             => ! empty( $slide['slide_description'] ) ? $this->sanitize_rich_copy( $slide['slide_description'] ) : '',
				'image'            => ! empty( $slide['slide_image']['url'] ) ? esc_url_raw( $slide['slide_image']['url'] ) : '',
				'imageAlt'         => ! empty( $slide['slide_image_alt'] ) ? (string) $slide['slide_image_alt'] : '',
				'imagePosition'    => ! empty( $slide['slide_image_position'] ) ? (string) $slide['slide_image_position'] : 'center center',
				'buttonText'       => $prim_text,
				'buttonUrl'        => $prim_url,
				'buttonTooltip'    => $tooltip_cache[ $prim_url ],
				'buttonTarget'     => ! empty( $prim_link['is_external'] ) ? '_blank' : '_self',
				'buttonRel'        => $this->build_link_rel( $prim_link ),
				'secButtonText'    => $sec_text,
				'secButtonUrl'     => $sec_url,
				'secButtonTooltip' => $tooltip_cache[ $sec_url ],
				'secButtonTarget'  => ! empty( $sec_link['is_external'] ) ? '_blank' : '_self',
				'secButtonRel'     => $this->build_link_rel( $sec_link ),
			];
		}

		$first      = $slides_data[0];
		$widget_id  = $this->get_id();
		$has_multi  = $total_slides > 1;
		$wrapper_classes = [ 'damena-hero-section-wrapper' ];
		if ( $show_preview_cards ) {
			$wrapper_classes[] = 'has-preview-cards';
		}
		if ( ! $show_scrim ) {
			$wrapper_classes[] = 'no-scrim';
		}
		?>
		<section class="<?php echo esc_attr( implode( ' ', $wrapper_classes ) ); ?>"
		         id="damena-hero-section-<?php echo esc_attr( $widget_id ); ?>"
		         role="region"
		         aria-roledescription="carousel"
		         aria-label="<?php esc_attr_e( 'Featured Damena Seafood Hero', 'custom-damena-elementor-plugin' ); ?>"
		         data-damena-hero-settings="<?php echo esc_attr( wp_json_encode( $slider_config ) ); ?>"
		         data-damena-hero-slides="<?php echo esc_attr( wp_json_encode( $slides_data ) ); ?>">

			<!-- Background Photography Stack -->
			<div class="damena-hero-media" aria-hidden="true">
				<?php foreach ( $slides_data as $index => $slide_item ) : ?>
					<div class="damena-hero-media-slide <?php echo 0 === $index ? 'is-active' : ''; ?>"
					     data-slide-index="<?php echo esc_attr( $index ); ?>">
						<?php if ( ! empty( $slide_item['image'] ) ) : ?>
							<img class="damena-hero-bg-img"
							     src="<?php echo esc_url( $slide_item['image'] ); ?>"
							     alt="<?php echo esc_attr( $slide_item['imageAlt'] ); ?>"
							     style="object-position: <?php echo esc_attr( $slide_item['imagePosition'] ); ?>;"
							     loading="<?php echo 0 === $index ? 'eager' : 'lazy'; ?>"
							     fetchpriority="<?php echo 0 === $index ? 'high' : 'low'; ?>"
							     decoding="async" />
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>

			<?php if ( $show_scrim ) : ?>
				<div class="damena-hero-scrim" aria-hidden="true"></div>
			<?php endif; ?>

			<?php if ( $show_vignette ) : ?>
				<div class="damena-hero-vignette" aria-hidden="true"></div>
			<?php endif; ?>

			<!-- Main Hero Content -->
			<div class="damena-hero-inner">
				<div class="damena-hero-left">
					<div class="damena-hero-copy"
					     role="group"
					     aria-roledescription="slide"
					     aria-label="<?php echo esc_attr( sprintf( __( 'Slide 1 of %d', 'custom-damena-elementor-plugin' ), $total_slides ) ); ?>">

						<?php if ( $show_subcategory ) : ?>
							<?php $has_subcategory = '' !== $first['subcategory']; ?>
							<div class="damena-hero-subheading-wrap"<?php echo ! $has_subcategory ? ' hidden' : ''; ?>>
								<p class="damena-hero-subheading-title">
									<span class="damena-hero-subcategory-text"><?php echo esc_html( $first['subcategory'] ); ?></span>
								</p>
							</div>
						<?php endif; ?>

						<div class="damena-hero-heading-wrap">
							<<?php echo tag_escape( $heading_tag ); ?> class="damena-hero-title">
								<?php echo $first['title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitized via sanitize_rich_copy() ?>
							</<?php echo tag_escape( $heading_tag ); ?>>
						</div>

						<div class="damena-hero-desc-wrap">
							<p class="damena-hero-desc">
								<?php echo $first['desc']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitized via sanitize_rich_copy() ?>
							</p>
						</div>

						<?php
						$has_prim_cta = '' !== $first['buttonText'];
						$has_sec_cta  = $show_secondary_button && '' !== $first['secButtonText'];
						$prim_tip     = $first['buttonTooltip'];
						$sec_tip      = $first['secButtonTooltip'];
						$prim_tip_id  = 'damena-hero-cta-primary-tip-' . $widget_id;
						$sec_tip_id   = 'damena-hero-cta-secondary-tip-' . $widget_id;
						$prim_has_tip = '' !== $prim_tip && strtolower( trim( $prim_tip ) ) !== strtolower( trim( $first['buttonText'] ) );
						$sec_has_tip  = '' !== $sec_tip && strtolower( trim( $sec_tip ) ) !== strtolower( trim( $first['secButtonText'] ) );
						?>
						<div class="damena-hero-cta-row"<?php echo ( ! $has_prim_cta && ! $has_sec_cta ) ? ' hidden' : ''; ?>>
							<span class="damena-hero-btn-wrap"<?php echo ! $has_prim_cta ? ' hidden' : ''; ?>>
								<a href="<?php echo esc_url( $first['buttonUrl'] ); ?>"
								   target="<?php echo esc_attr( $first['buttonTarget'] ); ?>"
								   <?php echo ! empty( $first['buttonRel'] ) ? 'rel="' . esc_attr( $first['buttonRel'] ) . '"' : ''; ?>
								   <?php echo $prim_has_tip ? 'aria-describedby="' . esc_attr( $prim_tip_id ) . '"' : ''; ?>
								   class="damena-hero-btn damena-hero-btn--primary"<?php echo ! $has_prim_cta ? ' hidden' : ''; ?>>
									<span class="damena-hero-btn-text"><?php echo esc_html( $first['buttonText'] ); ?></span>
								</a>
								<span class="damena-hero-btn-tooltip" id="<?php echo esc_attr( $prim_tip_id ); ?>" role="tooltip"<?php echo ! $prim_has_tip ? ' hidden' : ''; ?>><?php echo esc_html( $prim_tip ); ?></span>
							</span>

							<?php if ( $show_secondary_button ) : ?>
								<span class="damena-hero-btn-wrap"<?php echo ! $has_sec_cta ? ' hidden' : ''; ?>>
									<a href="<?php echo esc_url( $first['secButtonUrl'] ); ?>"
									   target="<?php echo esc_attr( $first['secButtonTarget'] ); ?>"
									   <?php echo ! empty( $first['secButtonRel'] ) ? 'rel="' . esc_attr( $first['secButtonRel'] ) . '"' : ''; ?>
									   <?php echo $sec_has_tip ? 'aria-describedby="' . esc_attr( $sec_tip_id ) . '"' : ''; ?>
									   class="damena-hero-btn damena-hero-btn--secondary"<?php echo ! $has_sec_cta ? ' hidden' : ''; ?>>
										<span class="damena-hero-secondary-btn-text"><?php echo esc_html( $first['secButtonText'] ); ?></span>
									</a>
									<span class="damena-hero-btn-tooltip" id="<?php echo esc_attr( $sec_tip_id ); ?>" role="tooltip"<?php echo ! $sec_has_tip ? ' hidden' : ''; ?>><?php echo esc_html( $sec_tip ); ?></span>
								</span>
							<?php endif; ?>
						</div>
					</div>

					<?php if ( $show_arrows || $show_progress || $show_counter || $show_pause_button ) : ?>
						<div class="damena-hero-controls-panel <?php echo $has_divider ? 'has-divider' : ''; ?>">
							<div class="damena-hero-controls-left">
								<?php if ( $show_arrows && $has_multi ) : ?>
									<button type="button"
									        class="damena-hero-nav-btn damena-hero-nav-btn--outline damena-hero-nav-prev"
									        aria-label="<?php esc_attr_e( 'Previous slide', 'custom-damena-elementor-plugin' ); ?>">
										<?php
										if ( ! empty( $settings['prev_icon']['value'] ) ) {
											Icons_Manager::render_icon( $settings['prev_icon'], [ 'aria-hidden' => 'true' ] );
										} else {
											echo '<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>';
										}
										?>
									</button>
									<button type="button"
									        class="damena-hero-nav-btn damena-hero-nav-btn--filled damena-hero-nav-next"
									        aria-label="<?php esc_attr_e( 'Next slide', 'custom-damena-elementor-plugin' ); ?>">
										<?php
										if ( ! empty( $settings['next_icon']['value'] ) ) {
											Icons_Manager::render_icon( $settings['next_icon'], [ 'aria-hidden' => 'true' ] );
										} else {
											echo '<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>';
										}
										?>
									</button>
								<?php endif; ?>

								<?php if ( $show_counter ) : ?>
									<div class="damena-hero-counter-display damena-tabular" aria-hidden="true">
										<span class="damena-hero-current-num">01</span><span class="damena-hero-counter-sep"><?php echo esc_html( $counter_separator ); ?></span><span class="damena-hero-total-num"><?php echo esc_html( str_pad( (string) $total_slides, 2, '0', STR_PAD_LEFT ) ); ?></span>
									</div>
								<?php endif; ?>

								<?php if ( $show_progress && $has_multi ) : ?>
									<div class="damena-hero-progress-track" aria-hidden="true">
										<div class="damena-hero-progress-bar"></div>
									</div>
								<?php endif; ?>

								<?php if ( $show_pause_button && $has_multi ) : ?>
									<button type="button"
									        class="damena-hero-nav-btn damena-hero-nav-btn--outline damena-hero-pause-btn"
									        aria-label="<?php esc_attr_e( 'Pause slide rotation', 'custom-damena-elementor-plugin' ); ?>"
									        data-state="playing">
										<svg class="damena-hero-icon-pause" aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/></svg>
										<svg class="damena-hero-icon-play" aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><polygon points="7,5 19,12 7,19"/></svg>
									</button>
								<?php endif; ?>
							</div>
						</div>
					<?php endif; ?>
				</div>

				<?php if ( $show_preview_cards && $has_multi ) : ?>
					<div class="damena-hero-right">
						<div class="damena-hero-cards-viewport">
							<div class="damena-hero-cards-track" role="list" aria-label="<?php esc_attr_e( 'Upcoming slides', 'custom-damena-elementor-plugin' ); ?>"></div>
						</div>
					</div>
				<?php endif; ?>
			</div>

			<p class="damena-hero-sr-only damena-hero-live-status" role="status" aria-live="polite"></p>
		</section>
		<?php
	}

	/**
	 * Render widget output in the editor (Underscore.js template).
	 */
	protected function content_template() {
		?>
		<#
		var slides = settings.slides || [];
		if ( ! slides.length ) {
			return;
		}

		var allowedTags = [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ];
		var headingTag  = allowedTags.indexOf( settings.heading_tag ) !== -1 ? settings.heading_tag : 'h1';
		var totalSlides = slides.length;
		var totalPad    = totalSlides < 10 ? '0' + totalSlides : String( totalSlides );
		var hasMulti    = totalSlides > 1;

		var showSubcategory     = settings.show_subcategory === 'yes';
		var showSecondaryButton = settings.show_secondary_button === 'yes';
		var showPreviewCards    = settings.show_preview_cards === 'yes';
		var showScrim           = settings.show_scrim === 'yes';
		var showVignette        = settings.show_vignette === 'yes';
		var showArrows          = settings.show_arrows === 'yes';
		var showProgress        = settings.show_progress === 'yes';
		var showCounter         = settings.show_counter === 'yes';
		var autoplay            = settings.autoplay === 'yes';
		var showPauseButton     = autoplay && settings.show_pause_button === 'yes';
		var hasDivider          = settings.controls_panel_show_divider === 'yes';
		var counterSeparator    = settings.counter_separator || '/';

		var safeMultiline = function( val ) {
			return _.escape( String( val || '' ) ).replace( /&lt;br\s*\/?&gt;/gi, '<br>' ).replace( /\r\n|\r|\n/g, '<br>' );
		};

		var sliderConfig = {
			autoplay: autoplay,
			autoplay_speed: settings.autoplay_speed ? parseInt( settings.autoplay_speed, 10 ) : 6500,
			pause_on_hover: settings.pause_on_hover === 'yes',
			keyboard_nav: settings.keyboard_nav === 'yes',
			show_preview_cards: showPreviewCards,
			show_secondary_button: showSecondaryButton,
			show_subcategory: showSubcategory,
			show_progress: showProgress,
			total_slides: totalSlides
		};

		var slidesData = [];
		_.each( slides, function( slide, index ) {
			var primLink = slide.slide_button_link || {};
			var secLink  = slide.slide_secondary_button_link || {};
			slidesData.push({
				id: index,
				subcategory: String( slide.slide_subcategory == null ? '' : slide.slide_subcategory ).trim(),
				title: safeMultiline( slide.slide_title || '' ),
				plainTitle: _.escape( String( slide.slide_title || '' ).replace( /<[^>]*>/g, '' ) ),
				singleTitle: slide.slide_card_title || String( slide.slide_title || '' ).replace( /<[^>]*>/g, '' ),
				desc: safeMultiline( slide.slide_description || '' ),
				image: slide.slide_image && slide.slide_image.url ? slide.slide_image.url : '',
				imageAlt: slide.slide_image_alt || '',
				imagePosition: slide.slide_image_position || 'center center',
				buttonText: slide.slide_button_text || '',
				buttonUrl: primLink.url || '#',
				buttonTooltip: '',
				buttonTarget: primLink.is_external ? '_blank' : '_self',
				buttonRel: '',
				secButtonText: slide.slide_secondary_button_text || '',
				secButtonUrl: secLink.url || '#',
				secButtonTooltip: '',
				secButtonTarget: secLink.is_external ? '_blank' : '_self',
				secButtonRel: ''
			});
		});

		var first = slidesData[0] || {};
		var wrapperClasses = 'damena-hero-section-wrapper' + ( showPreviewCards ? ' has-preview-cards' : '' ) + ( ! showScrim ? ' no-scrim' : '' );
		#>
		<section class="{{ wrapperClasses }}"
		         role="region"
		         aria-roledescription="carousel"
		         aria-label="Featured Damena Seafood Hero"
		         data-damena-hero-settings="{{ JSON.stringify( sliderConfig ) }}"
		         data-damena-hero-slides="{{ JSON.stringify( slidesData ) }}">

			<div class="damena-hero-media" aria-hidden="true">
				<# _.each( slidesData, function( slideItem, index ) { #>
					<div class="damena-hero-media-slide {{ index === 0 ? 'is-active' : '' }}" data-slide-index="{{ index }}">
						<# if ( slideItem.image ) { #>
							<img class="damena-hero-bg-img"
							     src="{{ slideItem.image }}"
							     alt="{{ slideItem.imageAlt }}"
							     style="object-position: {{ slideItem.imagePosition }};" />
						<# } #>
					</div>
				<# }); #>
			</div>

			<# if ( showScrim ) { #>
				<div class="damena-hero-scrim" aria-hidden="true"></div>
			<# } #>

			<# if ( showVignette ) { #>
				<div class="damena-hero-vignette" aria-hidden="true"></div>
			<# } #>

			<div class="damena-hero-inner">
				<div class="damena-hero-left">
					<div class="damena-hero-copy" role="group" aria-roledescription="slide" aria-label="Slide 1 of {{ totalSlides }}">
						<# if ( showSubcategory ) { #>
							<div class="damena-hero-subheading-wrap"{{ ! first.subcategory ? ' hidden' : '' }}>
								<p class="damena-hero-subheading-title">
									<span class="damena-hero-subcategory-text">{{ first.subcategory }}</span>
								</p>
							</div>
						<# } #>

						<div class="damena-hero-heading-wrap">
							<{{{ headingTag }}} class="damena-hero-title">{{{ first.title }}}</{{{ headingTag }}}>
						</div>

						<div class="damena-hero-desc-wrap">
							<p class="damena-hero-desc">{{{ first.desc }}}</p>
						</div>

						<#
						var hasPrimCta = Boolean( first.buttonText );
						var hasSecCta  = Boolean( showSecondaryButton && first.secButtonText );
						var previewId  = ( typeof view !== 'undefined' && view && view.getID ) ? view.getID() : 'preview';
						var primTipId  = 'damena-hero-cta-primary-tip-' + previewId;
						var secTipId   = 'damena-hero-cta-secondary-tip-' + previewId;
						#>
						<div class="damena-hero-cta-row"{{ ( ! hasPrimCta && ! hasSecCta ) ? ' hidden' : '' }}>
							<span class="damena-hero-btn-wrap"{{ ! hasPrimCta ? ' hidden' : '' }}>
								<a href="{{ first.buttonUrl }}" class="damena-hero-btn damena-hero-btn--primary"{{ ! hasPrimCta ? ' hidden' : '' }}>
									<span class="damena-hero-btn-text">{{ first.buttonText }}</span>
								</a>
								<span class="damena-hero-btn-tooltip" id="{{ primTipId }}" role="tooltip" hidden></span>
							</span>

							<# if ( showSecondaryButton ) { #>
								<span class="damena-hero-btn-wrap"{{ ! hasSecCta ? ' hidden' : '' }}>
									<a href="{{ first.secButtonUrl }}" class="damena-hero-btn damena-hero-btn--secondary"{{ ! hasSecCta ? ' hidden' : '' }}>
										<span class="damena-hero-secondary-btn-text">{{ first.secButtonText }}</span>
									</a>
									<span class="damena-hero-btn-tooltip" id="{{ secTipId }}" role="tooltip" hidden></span>
								</span>
							<# } #>
						</div>
					</div>

					<# if ( showArrows || showProgress || showCounter || showPauseButton ) { #>
						<div class="damena-hero-controls-panel {{ hasDivider ? 'has-divider' : '' }}">
							<div class="damena-hero-controls-left">
								<# if ( showArrows && hasMulti ) { #>
									<button type="button" class="damena-hero-nav-btn damena-hero-nav-btn--outline damena-hero-nav-prev" aria-label="Previous slide">
										<# if ( settings.prev_icon && settings.prev_icon.value ) { #>
											<# if ( typeof settings.prev_icon.value === 'string' ) { #>
												<i class="{{ settings.prev_icon.value }}" aria-hidden="true"></i>
											<# } else if ( typeof settings.prev_icon.value === 'object' && settings.prev_icon.value.url ) { #>
												<img src="{{ settings.prev_icon.value.url }}" alt="" />
											<# } #>
										<# } else { #>
											<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
										<# } #>
									</button>
									<button type="button" class="damena-hero-nav-btn damena-hero-nav-btn--filled damena-hero-nav-next" aria-label="Next slide">
										<# if ( settings.next_icon && settings.next_icon.value ) { #>
											<# if ( typeof settings.next_icon.value === 'string' ) { #>
												<i class="{{ settings.next_icon.value }}" aria-hidden="true"></i>
											<# } else if ( typeof settings.next_icon.value === 'object' && settings.next_icon.value.url ) { #>
												<img src="{{ settings.next_icon.value.url }}" alt="" />
											<# } #>
										<# } else { #>
											<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
										<# } #>
									</button>
								<# } #>

								<# if ( showCounter ) { #>
									<div class="damena-hero-counter-display damena-tabular" aria-hidden="true">
										<span class="damena-hero-current-num">01</span><span class="damena-hero-counter-sep">{{ counterSeparator }}</span><span class="damena-hero-total-num">{{ totalPad }}</span>
									</div>
								<# } #>

								<# if ( showProgress && hasMulti ) { #>
									<div class="damena-hero-progress-track" aria-hidden="true">
										<div class="damena-hero-progress-bar"></div>
									</div>
								<# } #>

								<# if ( showPauseButton && hasMulti ) { #>
									<button type="button" class="damena-hero-nav-btn damena-hero-nav-btn--outline damena-hero-pause-btn" aria-label="Pause slide rotation" data-state="playing">
										<svg class="damena-hero-icon-pause" aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/></svg>
										<svg class="damena-hero-icon-play" aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><polygon points="7,5 19,12 7,19"/></svg>
									</button>
								<# } #>
							</div>
						</div>
					<# } #>
				</div>

				<# if ( showPreviewCards && hasMulti ) { #>
					<div class="damena-hero-right">
						<div class="damena-hero-cards-viewport">
							<div class="damena-hero-cards-track" role="list" aria-label="Upcoming slides"></div>
						</div>
					</div>
				<# } #>
			</div>

			<p class="damena-hero-sr-only damena-hero-live-status" role="status" aria-live="polite"></p>
		</section>
		<?php
	}
}
