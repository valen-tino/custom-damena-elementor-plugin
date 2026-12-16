<?php
namespace Damena_Elementor_Widgets\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Damena Process Timeline Widget.
 *
 * Interactive process route & workflow timeline with central animated route spine,
 * dual-variant tabs, alternating desktop layout, and mobile-optimized card stacking.
 */
class Damena_Process_Timeline extends Widget_Base {

	/**
	 * Get widget name.
	 *
	 * @return string Widget name.
	 */
	public function get_name() {
		return 'damena-process-timeline';
	}

	/**
	 * Get widget title.
	 *
	 * @return string Widget title.
	 */
	public function get_title() {
		return esc_html__( 'Damena Process Timeline', 'custom-damena-elementor-plugin' );
	}

	/**
	 * Get widget icon.
	 *
	 * @return string Widget icon.
	 */
	public function get_icon() {
		return 'eicon-time-line';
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
		return [ 'damena', 'process', 'timeline', 'workflow', 'steps', 'spine', 'seafood', 'route' ];
	}

	/**
	 * Get style dependencies.
	 *
	 * @return array Style dependencies.
	 */
	public function get_style_depends() {
		return [ 'damena-google-fonts', 'damena-process-timeline' ];
	}

	/**
	 * Get script dependencies.
	 *
	 * @return array Script dependencies.
	 */
	public function get_script_depends() {
		return [ 'jquery', 'damena-process-timeline' ];
	}

	/**
	 * Register widget controls.
	 */
	protected function register_controls() {
		// Content Sections
		$this->register_content_header_section();
		$this->register_content_tabs_section();
		$this->register_content_steps_section();

		// Style Sections
		$this->register_style_layout_section();
		$this->register_style_header_section();
		$this->register_style_tabs_section();
		$this->register_style_spine_section();
		$this->register_style_steps_section();
		$this->register_style_step_badge_section();
		$this->register_style_media_section();
	}

	/**
	 * Content: Header Section.
	 */
	private function register_content_header_section() {
		$this->start_controls_section(
			'section_header_content',
			[
				'label' => esc_html__( 'Header & Intro', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'eyebrow_text',
			[
				'label'       => esc_html__( 'Eyebrow Text', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => esc_html__( 'Our process', 'custom-damena-elementor-plugin' ),
				'placeholder' => esc_html__( 'Enter eyebrow label', 'custom-damena-elementor-plugin' ),
				'dynamic'     => [ 'active' => true ],
			]
		);

		$this->add_control(
			'heading_text',
			[
				'label'       => esc_html__( 'Main Heading', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => esc_html__( 'A clear route from receiving to dispatch.', 'custom-damena-elementor-plugin' ),
				'placeholder' => esc_html__( 'Enter process headline', 'custom-damena-elementor-plugin' ),
				'dynamic'     => [ 'active' => true ],
			]
		);

		$this->add_control(
			'heading_tag',
			[
				'label'   => esc_html__( 'Heading Tag', 'custom-damena-elementor-plugin' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h2',
				'options' => [
					'h1'   => 'H1',
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'div'  => 'div',
					'p'    => 'p',
				],
			]
		);

		$this->add_control(
			'intro_text',
			[
				'label'       => esc_html__( 'Intro Description', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 4,
				'default'     => esc_html__( 'This standard process for skin-on fillets ensures that each hand-off serves a defined purpose to protecting quality, preserving the cold chain, and preparing the exact format requested by the buyer with specific differences between skin-on and skin-off methods detailed in the corresponding tab.', 'custom-damena-elementor-plugin' ),
				'placeholder' => esc_html__( 'Enter intro text', 'custom-damena-elementor-plugin' ),
				'dynamic'     => [ 'active' => true ],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Content: Tabs Section.
	 */
	private function register_content_tabs_section() {
		$this->start_controls_section(
			'section_tabs_content',
			[
				'label' => esc_html__( 'Variant Switcher Tabs', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'enable_tabs',
			[
				'label'        => esc_html__( 'Enable Dual Process Tabs', 'custom-damena-elementor-plugin' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'custom-damena-elementor-plugin' ),
				'label_off'    => esc_html__( 'No', 'custom-damena-elementor-plugin' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => esc_html__( 'Toggle between two variant processes (e.g. Skin-On vs Skin-Off). When disabled, steps only show primary content.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'tab_primary_label',
			[
				'label'       => esc_html__( 'Primary Tab Label', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => esc_html__( 'Skin-On', 'custom-damena-elementor-plugin' ),
				'condition'   => [ 'enable_tabs' => 'yes' ],
				'dynamic'     => [ 'active' => true ],
			]
		);

		$this->add_control(
			'tab_secondary_label',
			[
				'label'       => esc_html__( 'Secondary Tab Label', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => esc_html__( 'Skin-Off', 'custom-damena-elementor-plugin' ),
				'condition'   => [ 'enable_tabs' => 'yes' ],
				'dynamic'     => [ 'active' => true ],
			]
		);

		$this->add_control(
			'primary_badge_heading',
			[
				'label'     => esc_html__( 'Primary Variant Step Pill', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => [ 'enable_tabs' => 'yes' ],
			]
		);

		$this->add_control(
			'enable_primary_badge',
			[
				'label'        => esc_html__( 'Show Primary Pill Beside Step Number', 'custom-damena-elementor-plugin' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'custom-damena-elementor-plugin' ),
				'label_off'    => esc_html__( 'No', 'custom-damena-elementor-plugin' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => [ 'enable_tabs' => 'yes' ],
				'description'  => esc_html__( 'Shown beside the step number on the primary tab only for steps with Custom Secondary Variant enabled (not image-only overrides).', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'primary_badge_default_label',
			[
				'label'       => esc_html__( 'Default Primary Pill Label', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => esc_html__( 'Skin-On', 'custom-damena-elementor-plugin' ),
				'placeholder' => esc_html__( 'e.g. Skin-On', 'custom-damena-elementor-plugin' ),
				'condition'   => [
					'enable_tabs'          => 'yes',
					'enable_primary_badge' => 'yes',
				],
				'dynamic'     => [ 'active' => true ],
				'description' => esc_html__( 'Shown beside the step number when the primary tab is selected on steps with Custom Secondary Variant enabled, unless overridden per step.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'secondary_badge_heading',
			[
				'label'     => esc_html__( 'Secondary Variant Step Pill', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => [ 'enable_tabs' => 'yes' ],
			]
		);

		$this->add_control(
			'enable_secondary_badge',
			[
				'label'        => esc_html__( 'Show Variant Pill Beside Step Number', 'custom-damena-elementor-plugin' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'custom-damena-elementor-plugin' ),
				'label_off'    => esc_html__( 'No', 'custom-damena-elementor-plugin' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => [ 'enable_tabs' => 'yes' ],
			]
		);

		$this->add_control(
			'secondary_badge_default_label',
			[
				'label'       => esc_html__( 'Default Pill Label', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => esc_html__( 'Skin Off Only', 'custom-damena-elementor-plugin' ),
				'placeholder' => esc_html__( 'e.g. Skin Off Only', 'custom-damena-elementor-plugin' ),
				'condition'   => [
					'enable_tabs'            => 'yes',
					'enable_secondary_badge' => 'yes',
				],
				'dynamic'     => [ 'active' => true ],
				'description' => esc_html__( 'Shown beside the step number when the secondary tab is selected unless overridden per step.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'secondary_badge_visibility',
			[
				'label'     => esc_html__( 'Display Pill On', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'custom_steps',
				'options'   => [
					'custom_steps'  => esc_html__( 'Steps with Custom Secondary Variant', 'custom-damena-elementor-plugin' ),
					'all_steps'     => esc_html__( 'All Steps', 'custom-damena-elementor-plugin' ),
					'per_step_only' => esc_html__( 'Only Steps with Explicit Pill Override', 'custom-damena-elementor-plugin' ),
				],
				'condition' => [
					'enable_tabs'            => 'yes',
					'enable_secondary_badge' => 'yes',
				],
			]
		);

		$this->add_control(
			'secondary_badge_separator',
			[
				'label'       => esc_html__( 'Optional Separator Before Pill', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => '-',
				'conditions'  => [
					'relation' => 'and',
					'terms'    => [
						[
							'name'  => 'enable_tabs',
							'value' => 'yes',
						],
						[
							'relation' => 'or',
							'terms'    => [
								[
									'name'  => 'enable_primary_badge',
									'value' => 'yes',
								],
								[
									'name'  => 'enable_secondary_badge',
									'value' => 'yes',
								],
							],
						],
					],
				],
				'description' => esc_html__( 'Optional separator between step number and pill (e.g. "-" for "02 - Skin-On" or "02 - Skin Off Only").', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'enable_sticky_tabs',
			[
				'label'        => esc_html__( 'Sticky Switcher on Scroll', 'custom-damena-elementor-plugin' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'custom-damena-elementor-plugin' ),
				'label_off'    => esc_html__( 'No', 'custom-damena-elementor-plugin' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => [ 'enable_tabs' => 'yes' ],
				'separator'    => 'before',
				'description'  => esc_html__( 'Keeps the variant switcher visible while scrolling through steps until the end of the widget.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_responsive_control(
			'sticky_mode',
			[
				'label'          => esc_html__( 'Sticky Placement', 'custom-damena-elementor-plugin' ),
				'type'           => Controls_Manager::SELECT,
				'default'        => 'top',
				'tablet_default' => 'bottom',
				'mobile_default' => 'bottom',
				'options'        => [
					'top'    => esc_html__( 'Below Sticky Header (Top)', 'custom-damena-elementor-plugin' ),
					'bottom' => esc_html__( 'Bottom of Screen', 'custom-damena-elementor-plugin' ),
				],
				'condition'      => [
					'enable_tabs'        => 'yes',
					'enable_sticky_tabs' => 'yes',
				],
				'selectors'      => [
					'{{WRAPPER}} .damena-process-timeline-wrapper' => '--damena-pt-sticky-mode: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'sticky_header_selector',
			[
				'label'       => esc_html__( 'Sticky Header Selector', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '.sticky-menu, .elementor-location-header .elementor-sticky--active, .elementor-sticky--active',
				'placeholder' => '.sticky-menu',
				'condition'   => [
					'enable_tabs'        => 'yes',
					'enable_sticky_tabs' => 'yes',
				],
				'description' => esc_html__( 'CSS selector for the site sticky header so the switcher clears it dynamically.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Content: Process Steps Section (Repeater).
	 */
	private function register_content_steps_section() {
		$this->start_controls_section(
			'section_steps_content',
			[
				'label' => esc_html__( 'Timeline Steps', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'step_number',
			[
				'label'       => esc_html__( 'Step Number', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '01',
				'dynamic'     => [ 'active' => true ],
			]
		);

		$repeater->add_control(
			'primary_title',
			[
				'label'       => esc_html__( 'Primary Title', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => esc_html__( 'Receiving and Quality Inspection', 'custom-damena-elementor-plugin' ),
				'label_block' => true,
				'dynamic'     => [ 'active' => true ],
			]
		);

		$repeater->add_control(
			'primary_desc',
			[
				'label'       => esc_html__( 'Primary Description', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 4,
				'default'     => esc_html__( 'Every fresh delivery passes three checks at our receiving dock. We evaluate the gills, eyes, and flesh texture for freshness, probe internal temperatures to verify the fish stayed cold during transit, and sort the catch by size.', 'custom-damena-elementor-plugin' ),
				'dynamic'     => [ 'active' => true ],
			]
		);

		$repeater->add_control(
			'has_secondary',
			[
				'label'        => esc_html__( 'Custom Secondary Variant?', 'custom-damena-elementor-plugin' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'custom-damena-elementor-plugin' ),
				'label_off'    => esc_html__( 'No', 'custom-damena-elementor-plugin' ),
				'return_value' => 'yes',
				'default'      => 'no',
			]
		);

		$repeater->add_control(
			'secondary_title',
			[
				'label'       => esc_html__( 'Secondary Title (Tab 2)', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'label_block' => true,
				'condition'   => [ 'has_secondary' => 'yes' ],
				'dynamic'     => [ 'active' => true ],
			]
		);

		$repeater->add_control(
			'secondary_desc',
			[
				'label'       => esc_html__( 'Secondary Description (Tab 2)', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 4,
				'default'     => '',
				'condition'   => [ 'has_secondary' => 'yes' ],
				'dynamic'     => [ 'active' => true ],
			]
		);

		$repeater->add_control(
			'primary_badge_label',
			[
				'label'       => esc_html__( 'Primary Pill Label Override (Tab 1)', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'label_block' => true,
				'placeholder' => esc_html__( 'Inherits Default Primary Pill Label if blank', 'custom-damena-elementor-plugin' ),
				'description' => esc_html__( 'Only shown when this step has Custom Secondary Variant enabled.', 'custom-damena-elementor-plugin' ),
				'dynamic'     => [ 'active' => true ],
			]
		);

		$repeater->add_control(
			'secondary_badge_label',
			[
				'label'       => esc_html__( 'Secondary Pill Label Override (Tab 2)', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'label_block' => true,
				'placeholder' => esc_html__( 'Inherits Default Pill Label if blank', 'custom-damena-elementor-plugin' ),
				'dynamic'     => [ 'active' => true ],
			]
		);

		$repeater->add_control(
			'image_1',
			[
				'label'   => esc_html__( 'Left Image (Photo 1)', 'custom-damena-elementor-plugin' ),
				'type'    => Controls_Manager::MEDIA,
				'default' => [
					'url' => '',
				],
				'dynamic' => [ 'active' => true ],
			]
		);

		$repeater->add_control(
			'image_1_position',
			[
				'label'       => esc_html__( 'Photo 1 Focal Position', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'center 34%',
				'placeholder' => 'e.g. center 34% or center center',
			]
		);

		$repeater->add_control(
			'image_2',
			[
				'label'   => esc_html__( 'Right Image (Photo 2)', 'custom-damena-elementor-plugin' ),
				'type'    => Controls_Manager::MEDIA,
				'default' => [
					'url' => '',
				],
				'dynamic' => [ 'active' => true ],
			]
		);

		$repeater->add_control(
			'image_2_position',
			[
				'label'       => esc_html__( 'Photo 2 Focal Position', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'center 32%',
				'placeholder' => 'e.g. center 32% or center center',
			]
		);

		$repeater->add_control(
			'has_secondary_images',
			[
				'label'        => esc_html__( 'Custom Secondary Images (Tab 2)?', 'custom-damena-elementor-plugin' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'custom-damena-elementor-plugin' ),
				'label_off'    => esc_html__( 'No', 'custom-damena-elementor-plugin' ),
				'return_value' => 'yes',
				'default'      => 'no',
				'separator'    => 'before',
				'description'  => esc_html__( 'Override Photo 1 and/or Photo 2 when the Secondary Tab (e.g. Skin-Off) is active. Empty slots inherit the primary photo.', 'custom-damena-elementor-plugin' ),
			]
		);

		$repeater->add_control(
			'secondary_image_1',
			[
				'label'     => esc_html__( 'Secondary Left Image (Photo 1)', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::MEDIA,
				'default'   => [
					'url' => '',
				],
				'condition' => [ 'has_secondary_images' => 'yes' ],
				'dynamic'   => [ 'active' => true ],
			]
		);

		$repeater->add_control(
			'secondary_image_1_position',
			[
				'label'       => esc_html__( 'Secondary Photo 1 Focal Position', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => esc_html__( 'Inherits Photo 1 focal position if blank', 'custom-damena-elementor-plugin' ),
				'condition'   => [ 'has_secondary_images' => 'yes' ],
			]
		);

		$repeater->add_control(
			'secondary_image_2',
			[
				'label'     => esc_html__( 'Secondary Right Image (Photo 2)', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::MEDIA,
				'default'   => [
					'url' => '',
				],
				'condition' => [ 'has_secondary_images' => 'yes' ],
				'dynamic'   => [ 'active' => true ],
			]
		);

		$repeater->add_control(
			'secondary_image_2_position',
			[
				'label'       => esc_html__( 'Secondary Photo 2 Focal Position', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => esc_html__( 'Inherits Photo 2 focal position if blank', 'custom-damena-elementor-plugin' ),
				'condition'   => [ 'has_secondary_images' => 'yes' ],
			]
		);

		$this->add_control(
			'steps',
			[
				'label'       => esc_html__( 'Process Steps', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ step_number }}} - {{{ primary_title }}}',
				'default'     => [
					[
						'step_number'      => '01',
						'primary_title'    => esc_html__( 'Receiving and Quality Inspection', 'custom-damena-elementor-plugin' ),
						'primary_desc'     => esc_html__( "Every fresh delivery passes three checks at our receiving dock. We evaluate the gills, eyes, and flesh texture for freshness, probe internal temperatures to verify the fish stayed cold during transit, and sort the catch by size. Any fish failing our benchmarks return immediately to the supplier. Accepted fish are weighed and transferred straight to the preparation floor.", 'custom-damena-elementor-plugin' ),
						'has_secondary'    => 'no',
						'image_1_position' => 'center 34%',
						'image_2_position' => 'center 32%',
					],
					[
						'step_number'      => '02',
						'primary_title'    => esc_html__( 'Descaling and Cold Stabilization', 'custom-damena-elementor-plugin' ),
						'primary_desc'     => esc_html__( "Cutters run pressurized descaling tools across each fish, stripping outer scales while leaving the dermal membrane and natural color intact. The fish then rest in insulated ice-slurry tanks to stabilize cold core temperatures before entering the cutting room.", 'custom-damena-elementor-plugin' ),
						'has_secondary'    => 'yes',
						'secondary_title'  => esc_html__( 'Friction-Free Cold Bypass', 'custom-damena-elementor-plugin' ),
						'secondary_desc'   => esc_html__( "Fish bypass descaling completely. Because the skin will be discarded anyway, skipping this step saves time and shields the meat from unnecessary friction. The fish move directly into insulated ice-slurry tanks to stabilize cold core temperatures before entering the cutting room.", 'custom-damena-elementor-plugin' ),
						'image_1_position' => '82% center',
						'image_2_position' => 'center 42%',
					],
					[
						'step_number'      => '03',
						'primary_title'    => esc_html__( 'Filleting and Surface Cleaning', 'custom-damena-elementor-plugin' ),
						'primary_desc'     => esc_html__( "Cutters slice flat along the backbone to release the fillet, keeping the skin firmly attached so it can serve as a structural heat shield during searing and grilling. Once portioned, the fillets pass through the swabbing station, where clean, lint-free food pads wipe down each cut to remove surface fluids, loose scales, and moisture.", 'custom-damena-elementor-plugin' ),
						'has_secondary'    => 'yes',
						'secondary_title'  => esc_html__( 'Skinning, Filleting and Surface Cleaning', 'custom-damena-elementor-plugin' ),
						'secondary_desc'   => esc_html__( "Cutters slice the side free and feed it across a calibrated blade that peels off both the skin and the silver subcutaneous membrane in a single pass, leaving pure, uniform muscle tissue. The fillets move immediately to the swabbing station, where clean, lint-free food pads wipe down each portion to remove surface fluids and moisture.", 'custom-damena-elementor-plugin' ),
						'image_1_position' => 'center 42%',
						'image_2_position' => 'center 44%',
					],
					[
						'step_number'      => '04',
						'primary_title'    => esc_html__( 'Treatment Options (Natural vs. Carbon Monoxide)', 'custom-damena-elementor-plugin' ),
						'primary_desc'     => esc_html__( "Both lines rejoin at the treatment station, where buyers choose between two finishing paths. Fillets on the natural path receive no gas or additives; we weigh them right after cleaning to maintain their natural color gradient and delicate flavor.\n\nFillets ordered with color-lock treatment enter a sealed chamber with food-grade carbon monoxide, which bonds with muscle myoglobin to set an even pink or red tone before a secondary swab and final edge trim.", 'custom-damena-elementor-plugin' ),
						'has_secondary'    => 'no',
						'image_1_position' => 'center 43%',
						'image_2_position' => 'center 38%',
					],
					[
						'step_number'      => '05',
						'primary_title'    => esc_html__( 'Packaging and Vacuum Sealing', 'custom-damena-elementor-plugin' ),
						'primary_desc'     => esc_html__( "Portions are weighed accurately against order specifications on digital scales and wrapped in food-grade film to shield the delicate meat.\n\nWe then pass the wrapped fish through vacuum sealers, drawing out all air from each pouch. Removing oxygen stops surface oxidation, shields against freezer burn, and extends quality throughout storage.", 'custom-damena-elementor-plugin' ),
						'has_secondary'    => 'no',
						'image_1_position' => 'center 44%',
						'image_2_position' => 'center 43%',
					],
					[
						'step_number'      => '06',
						'primary_title'    => esc_html__( 'Cold Storage and Dispatch', 'custom-damena-elementor-plugin' ),
						'primary_desc'     => esc_html__( "Sealed packages wait inside a temperature-controlled holding room while logistics teams prepare the final manifest and delivery schedule.\n\nWhen the transport fleet arrives, workers load the cartons directly into refrigerated vehicles to keep the cold chain fully intact all the way to final delivery.", 'custom-damena-elementor-plugin' ),
						'has_secondary'    => 'no',
						'image_1_position' => 'center 46%',
						'image_2_position' => 'center 45%',
					],
				],
			]
		);

		$this->add_control(
			'image_size',
			[
				'label'       => esc_html__( 'Step Image Resolution', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'medium_large',
				'separator'   => 'before',
				'options'     => [
					'medium_large' => esc_html__( 'Medium Large (768px - Recommended)', 'custom-damena-elementor-plugin' ),
					'large'        => esc_html__( 'Large (1024px)', 'custom-damena-elementor-plugin' ),
					'full'         => esc_html__( 'Full Resolution', 'custom-damena-elementor-plugin' ),
				],
				'description' => esc_html__( 'Uses WordPress responsive sizes and srcset matched to the 2-column step cards instead of downloading raw full-size uploads.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'eager_load_first_step',
			[
				'label'        => esc_html__( 'Eager Load Step 01 Images', 'custom-damena-elementor-plugin' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'custom-damena-elementor-plugin' ),
				'label_off'    => esc_html__( 'No', 'custom-damena-elementor-plugin' ),
				'return_value' => 'yes',
				'default'      => '',
				'description'  => esc_html__( 'Leave off (recommended) when this widget sits below the fold so Step 01 photos do not delay initial load or the page preloader.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style: Layout & Section Background.
	 */
	private function register_style_layout_section() {
		$this->start_controls_section(
			'section_style_layout',
			[
				'label' => esc_html__( 'Container & Background', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'section_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#efe7d6',
				'selectors' => [
					'{{WRAPPER}} .damena-process-timeline-wrapper' => 'background-color: {{VALUE}}; --damena-pt-bg: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'container_max_width',
			[
				'label'      => esc_html__( 'Container Max Width', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [
					'px' => [
						'min'  => 800,
						'max'  => 1600,
						'step' => 10,
					],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 1240,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-pt-hero, {{WRAPPER}} .damena-pt-list' => 'max-width: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'section_padding',
			[
				'label'              => esc_html__( 'Section Padding (Top & Bottom)', 'custom-damena-elementor-plugin' ),
				'type'               => Controls_Manager::DIMENSIONS,
				'allowed_dimensions' => 'vertical',
				'size_units'         => [ 'px', 'em', 'rem' ],
				'selectors'          => [
					'{{WRAPPER}} .damena-process-timeline-wrapper' => 'padding-top: {{TOP}}{{UNIT}}; padding-bottom: {{BOTTOM}}{{UNIT}}; padding-left: 0px !important; padding-right: 0px !important;',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style: Header Section.
	 */
	private function register_style_header_section() {
		$this->start_controls_section(
			'section_style_header',
			[
				'label' => esc_html__( 'Header Typography & Colors', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'eyebrow_color',
			[
				'label'     => esc_html__( 'Eyebrow Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#10273c',
				'selectors' => [
					'{{WRAPPER}} .damena-pt-eyebrow' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'eyebrow_typography',
				'selector' => '{{WRAPPER}} .damena-pt-eyebrow',
			]
		);

		$this->add_control(
			'heading_color',
			[
				'label'     => esc_html__( 'Heading Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#10273c',
				'selectors' => [
					'{{WRAPPER}} .damena-pt-hero h1, {{WRAPPER}} .damena-pt-hero h2, {{WRAPPER}} .damena-pt-hero h3, {{WRAPPER}} .damena-pt-title' => 'color: {{VALUE}};',
				],
				'separator' => 'before',
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'heading_typography',
				'selector' => '{{WRAPPER}} .damena-pt-hero h1, {{WRAPPER}} .damena-pt-hero h2, {{WRAPPER}} .damena-pt-hero h3, {{WRAPPER}} .damena-pt-title',
			]
		);

		$this->add_control(
			'intro_color',
			[
				'label'     => esc_html__( 'Intro Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#34495d',
				'selectors' => [
					'{{WRAPPER}} .damena-pt-intro' => 'color: {{VALUE}};',
				],
				'separator' => 'before',
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'intro_typography',
				'selector' => '{{WRAPPER}} .damena-pt-intro',
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style: Tabs Section.
	 */
	private function register_style_tabs_section() {
		$this->start_controls_section(
			'section_style_tabs',
			[
				'label'     => esc_html__( 'Variant Switcher Tabs', 'custom-damena-elementor-plugin' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [ 'enable_tabs' => 'yes' ],
			]
		);

		$this->add_control(
			'tabs_bg_color',
			[
				'label'     => esc_html__( 'Container Background', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(216, 205, 182, 0.42)',
				'selectors' => [
					'{{WRAPPER}} .damena-process-timeline-wrapper' => '--damena-pt-tab-bg: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'tabs_gap',
			[
				'label'      => esc_html__( 'Gap Between Tabs', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem' ],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 32,
						'step' => 1,
					],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 8,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-process-timeline-wrapper' => '--damena-pt-tabs-gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'tab_typography',
				'selector' => '{{WRAPPER}} .damena-process-timeline-wrapper .damena-pt-tab',
			]
		);

		$this->start_controls_tabs( 'tabs_tab_states' );

		$this->start_controls_tab(
			'tab_state_normal',
			[
				'label' => esc_html__( 'Normal', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'tab_normal_color',
			[
				'label'     => esc_html__( 'Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#10273c',
				'selectors' => [
					'{{WRAPPER}} .damena-process-timeline-wrapper' => '--damena-pt-tab-normal-text: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'tab_normal_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'transparent',
				'selectors' => [
					'{{WRAPPER}} .damena-process-timeline-wrapper' => '--damena-pt-tab-normal-bg: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'tab_normal_border_color',
			[
				'label'     => esc_html__( 'Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ada492',
				'selectors' => [
					'{{WRAPPER}} .damena-process-timeline-wrapper' => '--damena-pt-tab-normal-border: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_state_hover',
			[
				'label' => esc_html__( 'Hover', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'tab_hover_color',
			[
				'label'     => esc_html__( 'Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#10273c',
				'selectors' => [
					'{{WRAPPER}} .damena-process-timeline-wrapper' => '--damena-pt-tab-hover-text: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'tab_hover_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e5dcc7',
				'selectors' => [
					'{{WRAPPER}} .damena-process-timeline-wrapper' => '--damena-pt-tab-hover-bg: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'tab_hover_border_color',
			[
				'label'     => esc_html__( 'Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#10273c',
				'selectors' => [
					'{{WRAPPER}} .damena-process-timeline-wrapper' => '--damena-pt-tab-hover-border: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'tab_hover_box_shadow',
				'selector' => '{{WRAPPER}} .damena-process-timeline-wrapper .damena-pt-tab:not([aria-selected="true"]):hover',
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_state_active',
			[
				'label' => esc_html__( 'Active', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'tab_active_text_color',
			[
				'label'     => esc_html__( 'Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => [
					'{{WRAPPER}} .damena-process-timeline-wrapper' => '--damena-pt-tab-active-text: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'tab_active_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#10273c',
				'selectors' => [
					'{{WRAPPER}} .damena-process-timeline-wrapper' => '--damena-pt-tab-active-bg: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'tab_active_border_color',
			[
				'label'     => esc_html__( 'Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .damena-process-timeline-wrapper' => '--damena-pt-tab-active-border: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'tab_active_box_shadow',
				'selector' => '{{WRAPPER}} .damena-process-timeline-wrapper .damena-pt-tab[aria-selected="true"]',
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_control(
			'tabs_sticky_heading',
			[
				'label'     => esc_html__( 'Sticky Floating Appearance', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => [ 'enable_sticky_tabs' => 'yes' ],
			]
		);

		$this->add_responsive_control(
			'sticky_top_gap',
			[
				'label'      => esc_html__( 'Clearance Below Sticky Header', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 160,
						'step' => 2,
					],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 48,
				],
				'condition'  => [ 'enable_sticky_tabs' => 'yes' ],
				'selectors'  => [
					'{{WRAPPER}} .damena-process-timeline-wrapper' => '--damena-pt-sticky-top-gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'sticky_bottom_offset',
			[
				'label'          => esc_html__( 'Bottom Offset (Floating & End Dock)', 'custom-damena-elementor-plugin' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => [ 'px' ],
				'range'          => [
					'px' => [
						'min'  => 8,
						'max'  => 120,
						'step' => 2,
					],
				],
				'default'        => [
					'unit' => 'px',
					'size' => 40,
				],
				'tablet_default' => [
					'unit' => 'px',
					'size' => 24,
				],
				'mobile_default' => [
					'unit' => 'px',
					'size' => 16,
				],
				'condition'      => [ 'enable_sticky_tabs' => 'yes' ],
				'selectors'      => [
					'{{WRAPPER}} .damena-process-timeline-wrapper' => '--damena-pt-sticky-bottom: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'tabs_floating_bg_color',
			[
				'label'     => esc_html__( 'Floating Container Background', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(239, 231, 214, 0.94)',
				'condition' => [ 'enable_sticky_tabs' => 'yes' ],
				'selectors' => [
					'{{WRAPPER}} .damena-process-timeline-wrapper' => '--damena-pt-tabs-floating-bg: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'tabs_floating_border_color',
			[
				'label'     => esc_html__( 'Floating Container Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(16, 39, 60, 0.14)',
				'condition' => [ 'enable_sticky_tabs' => 'yes' ],
				'selectors' => [
					'{{WRAPPER}} .damena-process-timeline-wrapper' => '--damena-pt-tabs-floating-border: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'      => 'tabs_floating_shadow',
				'condition' => [ 'enable_sticky_tabs' => 'yes' ],
				'selector'  => '{{WRAPPER}} .damena-process-timeline-wrapper .damena-pt-tabs.is-floating, {{WRAPPER}} .damena-process-timeline-wrapper .damena-pt-tabs.is-docked',
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style: Route Spine Section.
	 */
	private function register_style_spine_section() {
		$this->start_controls_section(
			'section_style_spine',
			[
				'label' => esc_html__( 'Timeline Route Spine', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'spine_line_color',
			[
				'label'     => esc_html__( 'Line Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#10273c',
				'selectors' => [
					'{{WRAPPER}} .damena-pt-route-spine::after' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'spine_dot_color',
			[
				'label'     => esc_html__( 'Dot Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#10273c',
				'selectors' => [
					'{{WRAPPER}} .damena-pt-route-spine span' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'spine_glow_color',
			[
				'label'     => esc_html__( 'Dot Glow Ring Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(16, 39, 60, 0.08)',
				'selectors' => [
					'{{WRAPPER}} .damena-pt-step[data-visible="true"] .damena-pt-route-spine span' => 'box-shadow: 0 0 0 8px {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'spine_dot_size',
			[
				'label'      => esc_html__( 'Dot Diameter', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min'  => 10,
						'max'  => 36,
						'step' => 1,
					],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 18,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-pt-route-spine span' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style: Steps Section.
	 */
	private function register_style_steps_section() {
		$this->start_controls_section(
			'section_style_steps',
			[
				'label' => esc_html__( 'Step Copy & Typography', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'step_number_color',
			[
				'label'     => esc_html__( 'Number Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#10273c',
				'selectors' => [
					'{{WRAPPER}} .damena-pt-step-number' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'step_number_typography',
				'selector' => '{{WRAPPER}} .damena-pt-step-number',
			]
		);

		$this->add_control(
			'step_title_color',
			[
				'label'     => esc_html__( 'Step Title Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#10273c',
				'selectors' => [
					'{{WRAPPER}} .damena-pt-step-copy-inner h2, {{WRAPPER}} .damena-pt-step-copy-inner h3, {{WRAPPER}} .damena-pt-step-title' => 'color: {{VALUE}};',
				],
				'separator' => 'before',
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'step_title_typography',
				'selector' => '{{WRAPPER}} .damena-pt-step-copy-inner h2, {{WRAPPER}} .damena-pt-step-copy-inner h3, {{WRAPPER}} .damena-pt-step-title',
			]
		);

		$this->add_control(
			'step_desc_color',
			[
				'label'     => esc_html__( 'Step Description Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#34495d',
				'selectors' => [
					'{{WRAPPER}} .damena-pt-step-desc' => 'color: {{VALUE}};',
				],
				'separator' => 'before',
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'step_desc_typography',
				'selector' => '{{WRAPPER}} .damena-pt-step-desc',
			]
		);

		$this->add_control(
			'step_copy_spacing_heading',
			[
				'label'     => esc_html__( 'Tab Text Content Spacing', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_responsive_control(
			'step_copy_gap',
			[
				'label'      => esc_html__( 'Step Number to Content Gap', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem' ],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 60,
						'step' => 1,
					],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 8,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-process-timeline-wrapper' => '--damena-pt-step-copy-gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'tab_text_content_gap',
			[
				'label'      => esc_html__( 'Tab Text Content Container Gap', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem' ],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 60,
						'step' => 1,
					],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 16,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-process-timeline-wrapper' => '--damena-pt-variant-gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'enable_per_variant_gaps',
			[
				'label'        => esc_html__( 'Independent Gap Overrides Per Variant?', 'custom-damena-elementor-plugin' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'custom-damena-elementor-plugin' ),
				'label_off'    => esc_html__( 'No', 'custom-damena-elementor-plugin' ),
				'return_value' => 'yes',
				'default'      => 'no',
				'condition'    => [ 'enable_tabs' => 'yes' ],
			]
		);

		$this->add_responsive_control(
			'primary_tab_content_gap',
			[
				'label'      => esc_html__( 'Primary Tab Text Gap Override', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem' ],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 60,
						'step' => 1,
					],
				],
				'default'    => [
					'unit' => 'px',
					'size' => '',
				],
				'condition'  => [
					'enable_tabs'             => 'yes',
					'enable_per_variant_gaps' => 'yes',
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-process-timeline-wrapper' => '--damena-pt-variant-primary-gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'secondary_tab_content_gap',
			[
				'label'      => esc_html__( 'Secondary Tab Text Gap Override', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem' ],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 60,
						'step' => 1,
					],
				],
				'default'    => [
					'unit' => 'px',
					'size' => '',
				],
				'condition'  => [
					'enable_tabs'             => 'yes',
					'enable_per_variant_gaps' => 'yes',
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-process-timeline-wrapper' => '--damena-pt-variant-secondary-gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style: Variant Step Pills Section.
	 */
	private function register_style_step_badge_section() {
		$this->start_controls_section(
			'section_style_step_badge',
			[
				'label'      => esc_html__( 'Variant Step Pills', 'custom-damena-elementor-plugin' ),
				'tab'        => Controls_Manager::TAB_STYLE,
				'conditions' => [
					'relation' => 'and',
					'terms'    => [
						[
							'name'  => 'enable_tabs',
							'value' => 'yes',
						],
						[
							'relation' => 'or',
							'terms'    => [
								[
									'name'  => 'enable_primary_badge',
									'value' => 'yes',
								],
								[
									'name'  => 'enable_secondary_badge',
									'value' => 'yes',
								],
							],
						],
					],
				],
			]
		);

		$this->add_responsive_control(
			'step_badge_gap',
			[
				'label'      => esc_html__( 'Gap Beside Step Number', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem' ],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 40,
						'step' => 1,
					],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 12,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-process-timeline-wrapper' => '--damena-pt-badge-gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'step_badge_align',
			[
				'label'     => esc_html__( 'Vertical Alignment', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'center',
				'options'   => [
					'flex-start' => [
						'title' => esc_html__( 'Top', 'custom-damena-elementor-plugin' ),
						'icon'  => 'eicon-v-align-top',
					],
					'center'     => [
						'title' => esc_html__( 'Middle', 'custom-damena-elementor-plugin' ),
						'icon'  => 'eicon-v-align-middle',
					],
					'baseline'   => [
						'title' => esc_html__( 'Baseline', 'custom-damena-elementor-plugin' ),
						'icon'  => 'eicon-align-start-v',
					],
				],
				'selectors' => [
					'{{WRAPPER}} .damena-process-timeline-wrapper' => '--damena-pt-badge-align: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'step_badge_typography',
				'selector' => '{{WRAPPER}} .damena-process-timeline-wrapper .damena-pt-step-badge',
			]
		);

		$this->add_control(
			'step_badge_text_color',
			[
				'label'     => esc_html__( 'Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => [
					'{{WRAPPER}} .damena-process-timeline-wrapper' => '--damena-pt-badge-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'step_badge_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#10273c',
				'selectors' => [
					'{{WRAPPER}} .damena-process-timeline-wrapper' => '--damena-pt-badge-bg: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'step_badge_border_color',
			[
				'label'     => esc_html__( 'Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#10273c',
				'selectors' => [
					'{{WRAPPER}} .damena-process-timeline-wrapper' => '--damena-pt-badge-border-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'step_badge_border_width',
			[
				'label'      => esc_html__( 'Border Width', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 6,
						'step' => 1,
					],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 1,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-process-timeline-wrapper' => '--damena-pt-badge-border-width: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'step_badge_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 999,
						'step' => 1,
					],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 999,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-process-timeline-wrapper' => '--damena-pt-badge-radius: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'step_badge_padding',
			[
				'label'      => esc_html__( 'Padding', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', 'rem' ],
				'default'    => [
					'top'      => '6',
					'right'    => '12',
					'bottom'   => '6',
					'left'     => '12',
					'unit'     => 'px',
					'isLinked' => false,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-process-timeline-wrapper' => '--damena-pt-badge-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'step_badge_separator_color',
			[
				'label'     => esc_html__( 'Separator Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#34495d',
				'condition' => [ 'secondary_badge_separator!' => '' ],
				'selectors' => [
					'{{WRAPPER}} .damena-process-timeline-wrapper' => '--damena-pt-badge-sep-color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'step_badge_box_shadow',
				'selector' => '{{WRAPPER}} .damena-process-timeline-wrapper .damena-pt-step-badge',
			]
		);

		$this->add_control(
			'primary_badge_colors_heading',
			[
				'label'     => esc_html__( 'Primary Pill Color Overrides', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => [ 'enable_primary_badge' => 'yes' ],
			]
		);

		$this->add_control(
			'primary_badge_text_color',
			[
				'label'     => esc_html__( 'Primary Pill Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'condition' => [ 'enable_primary_badge' => 'yes' ],
				'selectors' => [
					'{{WRAPPER}} .damena-process-timeline-wrapper' => '--damena-pt-primary-badge-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'primary_badge_bg_color',
			[
				'label'     => esc_html__( 'Primary Pill Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'condition' => [ 'enable_primary_badge' => 'yes' ],
				'selectors' => [
					'{{WRAPPER}} .damena-process-timeline-wrapper' => '--damena-pt-primary-badge-bg: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'primary_badge_border_color',
			[
				'label'     => esc_html__( 'Primary Pill Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'condition' => [ 'enable_primary_badge' => 'yes' ],
				'selectors' => [
					'{{WRAPPER}} .damena-process-timeline-wrapper' => '--damena-pt-primary-badge-border-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style: Media Section.
	 */
	private function register_style_media_section() {
		$this->start_controls_section(
			'section_style_media',
			[
				'label' => esc_html__( 'Media & Photography Cards', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'image_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 40,
						'step' => 1,
					],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 16,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-pt-image-card' => 'border-radius: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'image_box_shadow',
				'selector' => '{{WRAPPER}} .damena-pt-image-card',
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Resolve responsive attributes (`src`, `srcset`, `sizes`, `width`, `height`) for a step image.
	 *
	 * Uses the attachment ID to request the configured WordPress derivative and srcset
	 * while falling back cleanly to the raw control URL when an ID is unavailable.
	 *
	 * @param array  $media      Elementor media control value (`id`, `url`).
	 * @param string $image_size Registered WordPress image size key.
	 * @return array{url:string,srcset:string,sizes:string,width:int,height:int}
	 */
	protected function resolve_step_image_data( $media, $image_size ) {
		$attach_id = ! empty( $media['id'] ) ? absint( $media['id'] ) : 0;
		$raw_url   = ! empty( $media['url'] ) ? $media['url'] : '';
		$data      = [
			'url'    => $raw_url,
			'srcset' => '',
			'sizes'  => '',
			'width'  => 0,
			'height' => 0,
		];

		if ( $attach_id > 0 ) {
			$src_info = wp_get_attachment_image_src( $attach_id, $image_size );
			if ( ! empty( $src_info[0] ) ) {
				$data['url']    = $src_info[0];
				$data['width']  = ! empty( $src_info[1] ) ? absint( $src_info[1] ) : 0;
				$data['height'] = ! empty( $src_info[2] ) ? absint( $src_info[2] ) : 0;
			}

			$srcset = wp_get_attachment_image_srcset( $attach_id, $image_size );
			if ( ! empty( $srcset ) ) {
				$data['srcset'] = $srcset;
				// Card slots render inside a 2-column sub-grid (~266px desktop max, ~45vw mobile).
				$data['sizes']  = '(max-width: 767px) 45vw, (max-width: 1024px) 22vw, 270px';
			}
		}

		return $data;
	}

	/**
	 * Render a two-photo media grid for a timeline step variant.
	 *
	 * @param array  $img_1_media   First Elementor media array (`id`, `url`).
	 * @param string $img_1_pos     First image object-position CSS value.
	 * @param array  $img_2_media   Second Elementor media array (`id`, `url`).
	 * @param string $img_2_pos     Second image object-position CSS value.
	 * @param string $aria_label    Accessible group label.
	 * @param string $loading       Image loading attribute ('eager' or 'lazy').
	 * @param string $image_size    WordPress image size slug.
	 * @param string $extra_class   Optional variant modifier class.
	 * @param string $fetchpriority Optional fetchpriority attribute ('low', 'high', or '').
	 */
	protected function render_step_image_pair( $img_1_media, $img_1_pos, $img_2_media, $img_2_pos, $aria_label, $loading, $image_size = 'medium_large', $extra_class = '', $fetchpriority = '' ) {
		$pair_classes = 'damena-pt-image-pair' . ( '' !== $extra_class ? ' ' . $extra_class : '' );
		$slots        = [
			[
				'media' => is_array( $img_1_media ) ? $img_1_media : [ 'url' => (string) $img_1_media ],
				'pos'   => $img_1_pos,
			],
			[
				'media' => is_array( $img_2_media ) ? $img_2_media : [ 'url' => (string) $img_2_media ],
				'pos'   => $img_2_pos,
			],
		];
		?>
		<div class="<?php echo esc_attr( $pair_classes ); ?>" aria-label="<?php echo esc_attr( $aria_label ); ?>">
			<?php foreach ( $slots as $slot ) : ?>
				<?php $img_data = $this->resolve_step_image_data( $slot['media'], $image_size ); ?>
				<figure class="damena-pt-image-card">
					<?php if ( ! empty( $img_data['url'] ) ) : ?>
						<img src="<?php echo esc_url( $img_data['url'] ); ?>"
						     <?php if ( ! empty( $img_data['srcset'] ) ) : ?>
						     srcset="<?php echo esc_attr( $img_data['srcset'] ); ?>"
						     sizes="<?php echo esc_attr( $img_data['sizes'] ); ?>"
						     <?php endif; ?>
						     <?php if ( $img_data['width'] > 0 && $img_data['height'] > 0 ) : ?>
						     width="<?php echo esc_attr( $img_data['width'] ); ?>"
						     height="<?php echo esc_attr( $img_data['height'] ); ?>"
						     <?php endif; ?>
						     alt=""
						     loading="<?php echo esc_attr( $loading ); ?>"
						     <?php if ( '' !== $fetchpriority ) : ?>
						     fetchpriority="<?php echo esc_attr( $fetchpriority ); ?>"
						     <?php endif; ?>
						     decoding="async"
						     style="object-position: <?php echo esc_attr( $slot['pos'] ); ?>;">
					<?php else : ?>
						<div class="damena-pt-image-placeholder" aria-hidden="true">
							<svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
						</div>
					<?php endif; ?>
				</figure>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Determine whether a timeline step defines a secondary process variant.
	 *
	 * Image-only overrides (`has_secondary_images`) swap step media without
	 * classifying a shared step as a separate variant for automatic pills.
	 *
	 * @param array $step Step repeater item.
	 * @return bool
	 */
	protected function step_has_secondary_variant( $step ) {
		return 'yes' === ( $step['has_secondary'] ?? 'no' );
	}

	/**
	 * Resolve optional primary-variant pill label for a step.
	 *
	 * Displays only when a secondary variant exists inside the step.
	 *
	 * @param array $settings Widget display settings.
	 * @param array $step     Step repeater item.
	 * @return string Empty string when no primary pill should display for this step.
	 */
	protected function resolve_step_primary_badge( $settings, $step ) {
		$has_tabs      = 'yes' === ( $settings['enable_tabs'] ?? 'yes' );
		$badge_enabled = $has_tabs && 'yes' === ( $settings['enable_primary_badge'] ?? 'yes' );

		if ( ! $badge_enabled || ! $this->step_has_secondary_variant( $step ) ) {
			return '';
		}

		$step_override = isset( $step['primary_badge_label'] ) ? trim( (string) $step['primary_badge_label'] ) : '';
		$default_label = isset( $settings['primary_badge_default_label'] ) ? trim( (string) $settings['primary_badge_default_label'] ) : esc_html__( 'Skin-On', 'custom-damena-elementor-plugin' );

		return '' !== $step_override ? $step_override : $default_label;
	}

	/**
	 * Resolve optional secondary-variant pill label for a step.
	 *
	 * @param array $settings Widget display settings.
	 * @param array $step     Step repeater item.
	 * @return string Empty string when no pill should display for this step.
	 */
	protected function resolve_step_secondary_badge( $settings, $step ) {
		$has_tabs      = 'yes' === ( $settings['enable_tabs'] ?? 'yes' );
		$badge_enabled = $has_tabs && 'yes' === ( $settings['enable_secondary_badge'] ?? 'yes' );

		if ( ! $badge_enabled ) {
			return '';
		}

		$step_override = isset( $step['secondary_badge_label'] ) ? trim( (string) $step['secondary_badge_label'] ) : '';
		$default_label = isset( $settings['secondary_badge_default_label'] ) ? trim( (string) $settings['secondary_badge_default_label'] ) : esc_html__( 'Skin Off Only', 'custom-damena-elementor-plugin' );
		$visibility    = ! empty( $settings['secondary_badge_visibility'] ) ? $settings['secondary_badge_visibility'] : 'custom_steps';

		if ( 'per_step_only' === $visibility ) {
			return $step_override;
		}

		if ( 'all_steps' === $visibility ) {
			return '' !== $step_override ? $step_override : $default_label;
		}

		if ( '' !== $step_override ) {
			return $step_override;
		}

		if ( $this->step_has_secondary_variant( $step ) ) {
			return $default_label;
		}

		return '';
	}

	/**
	 * Render a variant-scoped step pill and optional separator.
	 *
	 * @param string $variant_modifier Variant slug ('primary' or 'secondary').
	 * @param string $label            Resolved pill label.
	 * @param string $separator        Optional separator text before pill.
	 */
	protected function render_step_badge( $variant_modifier, $label, $separator ) {
		if ( '' === $label ) {
			return;
		}

		$badge_class = 'damena-pt-step-badge damena-pt-step-badge--' . $variant_modifier;
		$sep_class   = 'damena-pt-step-badge-sep damena-pt-step-badge-sep--' . $variant_modifier;

		if ( '' !== $separator ) :
			?>
			<span class="<?php echo esc_attr( $sep_class ); ?>" aria-hidden="true"><?php echo esc_html( $separator ); ?></span>
			<?php
		endif;
		?>
		<span class="<?php echo esc_attr( $badge_class ); ?>"><?php echo esc_html( $label ); ?></span>
		<?php
	}

	/**
	 * Escape multiline plain text and replace line breaks directly with `<br>`.
	 *
	 * Replaces newlines instead of inserting `<br />\n` via `nl2br()` so `white-space: pre-line`
	 * or `pre-wrap` rules cannot render a second blank line after `<br>`.
	 *
	 * @param string $text Raw multiline field value.
	 * @return string
	 */
	protected function format_multiline_text( $text ) {
		return str_replace( [ "\r\n", "\r", "\n" ], '<br>', esc_html( (string) $text ) );
	}

	/**
	 * Render widget output on the frontend.
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();

		$eyebrow     = ! empty( $settings['eyebrow_text'] ) ? $settings['eyebrow_text'] : '';
		$heading     = ! empty( $settings['heading_text'] ) ? $settings['heading_text'] : '';
		$tag         = ! empty( $settings['heading_tag'] ) ? $settings['heading_tag'] : 'h2';
		$intro       = ! empty( $settings['intro_text'] ) ? $settings['intro_text'] : '';
		$has_tabs    = 'yes' === ( $settings['enable_tabs'] ?? 'yes' );
		$sticky_tabs = $has_tabs && 'yes' === ( $settings['enable_sticky_tabs'] ?? 'yes' );
		$header_sel  = ! empty( $settings['sticky_header_selector'] ) ? $settings['sticky_header_selector'] : '.sticky-menu, .elementor-location-header .elementor-sticky--active, .elementor-sticky--active';
		$tab_prim    = ! empty( $settings['tab_primary_label'] ) ? $settings['tab_primary_label'] : esc_html__( 'Skin-On', 'custom-damena-elementor-plugin' );
		$tab_sec     = ! empty( $settings['tab_secondary_label'] ) ? $settings['tab_secondary_label'] : esc_html__( 'Skin-Off', 'custom-damena-elementor-plugin' );
		$badge_sep   = isset( $settings['secondary_badge_separator'] ) ? trim( (string) $settings['secondary_badge_separator'] ) : '';
		$raw_size    = ! empty( $settings['image_size'] ) ? $settings['image_size'] : 'medium_large';
		$image_size  = in_array( $raw_size, [ 'medium_large', 'large', 'full' ], true ) ? $raw_size : 'medium_large';
		$eager_first = 'yes' === ( $settings['eager_load_first_step'] ?? '' );
		$steps       = ! empty( $settings['steps'] ) ? $settings['steps'] : [];

		if ( empty( $steps ) ) {
			return;
		}
		?>
		<div class="damena-process-timeline-wrapper"
		     data-active-tab="primary"
		     data-sticky-tabs="<?php echo $sticky_tabs ? 'yes' : 'no'; ?>"
		     data-sticky-header-selector="<?php echo esc_attr( $header_sel ); ?>">
			<header class="damena-pt-hero">
				<?php if ( ! empty( $eyebrow ) ) : ?>
					<p class="damena-pt-eyebrow"><?php echo esc_html( $eyebrow ); ?></p>
				<?php endif; ?>

				<?php if ( ! empty( $heading ) ) : ?>
					<<?php echo esc_attr( $tag ); ?> class="damena-pt-title">
						<?php echo esc_html( $heading ); ?>
					</<?php echo esc_attr( $tag ); ?>>
				<?php endif; ?>

				<?php if ( ! empty( $intro ) ) : ?>
					<p class="damena-pt-intro"><?php echo $this->format_multiline_text( $intro ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
				<?php endif; ?>

				<?php if ( $has_tabs ) : ?>
					<div class="damena-pt-tabs-slot">
						<div class="damena-pt-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Choose fillet process', 'custom-damena-elementor-plugin' ); ?>">
							<button type="button" role="tab" class="damena-pt-tab" data-tab-type="primary" aria-selected="true">
								<?php echo esc_html( $tab_prim ); ?>
							</button>
							<button type="button" role="tab" class="damena-pt-tab" data-tab-type="secondary" aria-selected="false">
								<?php echo esc_html( $tab_sec ); ?>
							</button>
						</div>
					</div>
				<?php endif; ?>
			</header>

			<section class="damena-pt-list" aria-label="<?php esc_attr_e( 'Process Timeline Steps', 'custom-damena-elementor-plugin' ); ?>">
				<?php
				foreach ( $steps as $index => $step ) :
					$step_num  = ! empty( $step['step_number'] ) ? $step['step_number'] : sprintf( '%02d', $index + 1 );
					$prim_tit  = ! empty( $step['primary_title'] ) ? $step['primary_title'] : '';
					$prim_desc = ! empty( $step['primary_desc'] ) ? $step['primary_desc'] : '';
					$has_sec      = 'yes' === ( $step['has_secondary'] ?? 'no' );
					$prim_tit     = trim( (string) $prim_tit );
					$prim_desc    = trim( (string) $prim_desc );
					$raw_sec_tit  = trim( (string) ( $step['secondary_title'] ?? '' ) );
					$raw_sec_desc = trim( (string) ( $step['secondary_desc'] ?? '' ) );
					$sec_tit      = ( $has_sec && '' !== $raw_sec_tit ) ? $raw_sec_tit : $prim_tit;
					$sec_desc     = ( $has_sec && '' !== $raw_sec_desc ) ? $raw_sec_desc : $prim_desc;

					$img_1_media = ! empty( $step['image_1'] ) && is_array( $step['image_1'] ) ? $step['image_1'] : [];
					$img_1_pos   = ! empty( $step['image_1_position'] ) ? $step['image_1_position'] : 'center center';
					$img_2_media = ! empty( $step['image_2'] ) && is_array( $step['image_2'] ) ? $step['image_2'] : [];
					$img_2_pos   = ! empty( $step['image_2_position'] ) ? $step['image_2_position'] : 'center center';

					$has_sec_imgs  = 'yes' === ( $step['has_secondary_images'] ?? 'no' );
					$sec_1_has     = ! empty( $step['secondary_image_1']['url'] ) || ! empty( $step['secondary_image_1']['id'] );
					$sec_2_has     = ! empty( $step['secondary_image_2']['url'] ) || ! empty( $step['secondary_image_2']['id'] );
					$uses_sec_imgs = $has_sec_imgs && ( $sec_1_has || $sec_2_has );

					$sec_img_1_media = $sec_1_has ? $step['secondary_image_1'] : $img_1_media;
					$sec_img_1_pos   = ! empty( $step['secondary_image_1_position'] ) ? $step['secondary_image_1_position'] : $img_1_pos;
					$sec_img_2_media = $sec_2_has ? $step['secondary_image_2'] : $img_2_media;
					$sec_img_2_pos   = ! empty( $step['secondary_image_2_position'] ) ? $step['secondary_image_2_position'] : $img_2_pos;

					$prim_badge_label = $this->resolve_step_primary_badge( $settings, $step );
					$sec_badge_label  = $this->resolve_step_secondary_badge( $settings, $step );
					$delay_ms         = min( $index * 35, 140 );
					?>
					<article class="damena-pt-step" data-visible="false" style="--step-delay: <?php echo esc_attr( $delay_ms ); ?>ms;">
						<div class="damena-pt-step-content">
							<div class="damena-pt-step-text">
								<div class="damena-pt-step-copy">
									<div class="damena-pt-step-number-row">
										<span class="damena-pt-step-number" aria-hidden="true"><?php echo esc_html( $step_num ); ?></span>
										<?php
										$this->render_step_badge( 'primary', $prim_badge_label, $badge_sep );
										$this->render_step_badge( 'secondary', $sec_badge_label, $badge_sep );
										?>
									</div>
									<div class="damena-pt-step-copy-inner">
									<?php if ( $has_sec ) : ?>
										<!-- Primary Variant (Tab 1) -->
										<div class="damena-pt-variant damena-pt-variant-primary">
											<?php if ( '' !== $prim_tit ) : ?>
												<h3 class="damena-pt-step-title"><?php echo esc_html( $prim_tit ); ?></h3>
											<?php endif; ?>
											<?php if ( '' !== $prim_desc ) : ?>
												<p class="damena-pt-step-desc"><?php echo $this->format_multiline_text( $prim_desc ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
											<?php endif; ?>
										</div>

										<!-- Secondary Variant (Tab 2) -->
										<div class="damena-pt-variant damena-pt-variant-secondary">
											<?php if ( '' !== $sec_tit ) : ?>
												<h3 class="damena-pt-step-title"><?php echo esc_html( $sec_tit ); ?></h3>
											<?php endif; ?>
											<?php if ( '' !== $sec_desc ) : ?>
												<p class="damena-pt-step-desc"><?php echo $this->format_multiline_text( $sec_desc ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
											<?php endif; ?>
										</div>
									<?php else : ?>
										<!-- Shared Variant (Identical for Both Tabs; avoids duplicate hidden headings) -->
										<div class="damena-pt-variant damena-pt-variant-shared">
											<?php if ( '' !== $prim_tit ) : ?>
												<h3 class="damena-pt-step-title"><?php echo esc_html( $prim_tit ); ?></h3>
											<?php endif; ?>
											<?php if ( '' !== $prim_desc ) : ?>
												<p class="damena-pt-step-desc"><?php echo $this->format_multiline_text( $prim_desc ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
											<?php endif; ?>
										</div>
									<?php endif; ?>
									</div>
								</div>
							</div>

							<div class="damena-pt-route-spine" aria-hidden="true">
								<span></span>
							</div>

							<div class="damena-pt-step-media">
								<?php
								$prim_media_label = sprintf( __( 'Photography for %s', 'custom-damena-elementor-plugin' ), $prim_tit );
								$prim_loading     = ( $eager_first && 0 === $index ) ? 'eager' : 'lazy';

								if ( $uses_sec_imgs ) {
									$this->render_step_image_pair(
										$img_1_media,
										$img_1_pos,
										$img_2_media,
										$img_2_pos,
										$prim_media_label,
										$prim_loading,
										$image_size,
										'damena-pt-image-pair--primary'
									);

									$sec_media_label = sprintf( __( 'Photography for %s', 'custom-damena-elementor-plugin' ), $sec_tit );
									$this->render_step_image_pair(
										$sec_img_1_media,
										$sec_img_1_pos,
										$sec_img_2_media,
										$sec_img_2_pos,
										$sec_media_label,
										'lazy',
										$image_size,
										'damena-pt-image-pair--secondary',
										'low'
									);
								} else {
									$this->render_step_image_pair(
										$img_1_media,
										$img_1_pos,
										$img_2_media,
										$img_2_pos,
										$prim_media_label,
										$prim_loading,
										$image_size
									);
								}
								?>
							</div>
						</div>
					</article>
				<?php endforeach; ?>
			</section>
		</div>
		<?php
	}

	/**
	 * Render widget output in the Elementor live editor (Underscore.js template).
	 */
	protected function content_template() {
		?>
		<#
		var eyebrow    = settings.eyebrow_text || '';
		var heading    = settings.heading_text || '';
		var tag        = settings.heading_tag || 'h2';
		var intro      = settings.intro_text || '';
		var hasTabs      = settings.enable_tabs === 'yes';
		var stickyTabs   = hasTabs && settings.enable_sticky_tabs === 'yes';
		var tabPrim          = settings.tab_primary_label || 'Skin-On';
		var tabSec           = settings.tab_secondary_label || 'Skin-Off';
		var primBadgeEnabled = hasTabs && ( settings.enable_primary_badge === undefined ? 'yes' : settings.enable_primary_badge ) === 'yes';
		var primBadgeDefault = ( settings.primary_badge_default_label !== undefined ? settings.primary_badge_default_label : 'Skin-On' ).trim();
		var badgeEnabled     = hasTabs && settings.enable_secondary_badge === 'yes';
		var badgeDefault     = ( settings.secondary_badge_default_label !== undefined ? settings.secondary_badge_default_label : 'Skin Off Only' ).trim();
		var badgeVis         = settings.secondary_badge_visibility || 'custom_steps';
		var badgeSep         = ( settings.secondary_badge_separator || '' ).trim();
		var steps        = settings.steps || [];
		var formatMultiline = function( val ) {
			return _.escape( String( val || '' ) ).replace( /\r\n|\r|\n/g, '<br>' );
		};

		if ( ! steps.length ) {
			return;
		}
		#>
		<div class="damena-process-timeline-wrapper is-edit-mode" data-active-tab="primary" data-sticky-tabs="{{ stickyTabs ? 'yes' : 'no' }}">
			<header class="damena-pt-hero">
				<# if ( eyebrow ) { #>
					<p class="damena-pt-eyebrow">{{{ eyebrow }}}</p>
				<# } #>

				<# if ( heading ) { #>
					<{{{ tag }}} class="damena-pt-title">{{{ heading }}}</{{{ tag }}}>
				<# } #>

				<# if ( intro ) { #>
					<p class="damena-pt-intro">{{{ formatMultiline( intro ) }}}</p>
				<# } #>

				<# if ( hasTabs ) { #>
					<div class="damena-pt-tabs-slot">
						<div class="damena-pt-tabs" role="tablist">
							<button type="button" role="tab" class="damena-pt-tab" data-tab-type="primary" aria-selected="true">
								{{{ tabPrim }}}
							</button>
							<button type="button" role="tab" class="damena-pt-tab" data-tab-type="secondary" aria-selected="false">
								{{{ tabSec }}}
							</button>
						</div>
					</div>
				<# } #>
			</header>

			<section class="damena-pt-list">
				<# _.each( steps, function( step, index ) {
					var stepNum    = step.step_number || ( ( index + 1 < 10 ? '0' : '' ) + ( index + 1 ) );
					var primTitStr = String( step.primary_title || '' ).trim();
					var primDscStr = String( step.primary_desc || '' ).trim();
					var hasSec     = step.has_secondary === 'yes';
					var rawSecTit  = String( step.secondary_title || '' ).trim();
					var rawSecDesc = String( step.secondary_desc || '' ).trim();
					var secTit     = ( hasSec && rawSecTit !== '' ) ? rawSecTit : primTitStr;
					var secDesc    = ( hasSec && rawSecDesc !== '' ) ? rawSecDesc : primDscStr;

					var img1Url  = step.image_1 && step.image_1.url ? step.image_1.url : '';
					var img1Pos  = step.image_1_position || 'center center';
					var img2Url  = step.image_2 && step.image_2.url ? step.image_2.url : '';
					var img2Pos  = step.image_2_position || 'center center';

					var hasSecImgs   = step.has_secondary_images === 'yes';
					var secImg1Raw   = step.secondary_image_1 && step.secondary_image_1.url ? step.secondary_image_1.url : '';
					var secImg2Raw   = step.secondary_image_2 && step.secondary_image_2.url ? step.secondary_image_2.url : '';
					var usesSecImgs  = hasSecImgs && ( secImg1Raw || secImg2Raw );
					var secImg1Url   = secImg1Raw || img1Url;
					var secImg1Pos   = step.secondary_image_1_position || img1Pos;
					var secImg2Url   = secImg2Raw || img2Url;
					var secImg2Pos   = step.secondary_image_2_position || img2Pos;

					var mediaPairs = usesSecImgs
						? [
							{ cls: 'damena-pt-image-pair damena-pt-image-pair--primary', u1: img1Url, p1: img1Pos, u2: img2Url, p2: img2Pos },
							{ cls: 'damena-pt-image-pair damena-pt-image-pair--secondary', u1: secImg1Url, p1: secImg1Pos, u2: secImg2Url, p2: secImg2Pos }
						]
						: [
							{ cls: 'damena-pt-image-pair', u1: img1Url, p1: img1Pos, u2: img2Url, p2: img2Pos }
						];

					var hasSecVariant    = hasSec;
					var primStepOverride = ( step.primary_badge_label || '' ).trim();
					var primBadgeLabel   = ( primBadgeEnabled && hasSecVariant ) ? ( primStepOverride || primBadgeDefault ) : '';

					var stepOverride   = ( step.secondary_badge_label || '' ).trim();
					var secBadgeLabel  = '';
					if ( badgeEnabled ) {
						if ( 'per_step_only' === badgeVis ) {
							secBadgeLabel = stepOverride;
						} else if ( 'all_steps' === badgeVis ) {
							secBadgeLabel = stepOverride || badgeDefault;
						} else if ( stepOverride ) {
							secBadgeLabel = stepOverride;
						} else if ( hasSecVariant ) {
							secBadgeLabel = badgeDefault;
						}
					}

					var stepBadges = [
						{ cls: 'primary', label: primBadgeLabel },
						{ cls: 'secondary', label: secBadgeLabel }
					];

					var delayMs  = Math.min( index * 35, 140 );
				#>
					<article class="damena-pt-step" data-visible="true" style="--step-delay: {{ delayMs }}ms;">
						<div class="damena-pt-step-content">
							<div class="damena-pt-step-text">
								<div class="damena-pt-step-copy">
									<div class="damena-pt-step-number-row">
										<span class="damena-pt-step-number" aria-hidden="true">{{{ stepNum }}}</span>
										<# _.each( stepBadges, function( b ) {
											if ( b.label ) { #>
												<# if ( badgeSep ) { #>
													<span class="damena-pt-step-badge-sep damena-pt-step-badge-sep--{{ b.cls }}" aria-hidden="true">{{{ badgeSep }}}</span>
												<# } #>
												<span class="damena-pt-step-badge damena-pt-step-badge--{{ b.cls }}">{{{ b.label }}}</span>
											<# }
										}); #>
									</div>
									<div class="damena-pt-step-copy-inner">
										<# if ( hasSec ) { #>
											<div class="damena-pt-variant damena-pt-variant-primary">
												<# if ( primTitStr !== '' ) { #>
													<h3 class="damena-pt-step-title">{{{ primTitStr }}}</h3>
												<# } #>
												<# if ( primDscStr !== '' ) { #>
													<p class="damena-pt-step-desc">{{{ formatMultiline( primDscStr ) }}}</p>
												<# } #>
											</div>

											<div class="damena-pt-variant damena-pt-variant-secondary">
												<# if ( secTit !== '' ) { #>
													<h3 class="damena-pt-step-title">{{{ secTit }}}</h3>
												<# } #>
												<# if ( secDesc !== '' ) { #>
													<p class="damena-pt-step-desc">{{{ formatMultiline( secDesc ) }}}</p>
												<# } #>
											</div>
										<# } else { #>
											<div class="damena-pt-variant damena-pt-variant-shared">
												<# if ( primTitStr !== '' ) { #>
													<h3 class="damena-pt-step-title">{{{ primTitStr }}}</h3>
												<# } #>
												<# if ( primDscStr !== '' ) { #>
													<p class="damena-pt-step-desc">{{{ formatMultiline( primDscStr ) }}}</p>
												<# } #>
											</div>
										<# } #>
									</div>
								</div>
							</div>

							<div class="damena-pt-route-spine" aria-hidden="true">
								<span></span>
							</div>

							<div class="damena-pt-step-media">
								<# _.each( mediaPairs, function( pair ) { #>
									<div class="{{ pair.cls }}">
										<figure class="damena-pt-image-card">
											<# if ( pair.u1 ) { #>
												<img src="{{ pair.u1 }}" alt="" loading="lazy" decoding="async" style="object-position: {{ pair.p1 }};">
											<# } else { #>
												<div class="damena-pt-image-placeholder" aria-hidden="true">
													<svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
												</div>
											<# } #>
										</figure>

										<figure class="damena-pt-image-card">
											<# if ( pair.u2 ) { #>
												<img src="{{ pair.u2 }}" alt="" loading="lazy" decoding="async" style="object-position: {{ pair.p2 }};">
											<# } else { #>
												<div class="damena-pt-image-placeholder" aria-hidden="true">
													<svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
												</div>
											<# } #>
										</figure>
									</div>
								<# }); #>
							</div>
						</div>
					</article>
				<# }); #>
			</section>
		</div>
		<?php
	}
}
