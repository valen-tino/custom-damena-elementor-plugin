<?php
namespace Damena_Elementor_Widgets\Widgets;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Shared button controls and icon rendering helpers for the
 * Damena Mobile Menu Open and Close widgets.
 */
trait Damena_Mobile_Menu_Button_Trait {

	/**
	 * Normalize an Elementor icon control value with a Font Awesome fallback.
	 *
	 * @param mixed  $icon          Raw icon setting.
	 * @param string $default_value Default FA5 icon class.
	 * @return array
	 */
	protected function normalize_menu_icon( $icon, $default_value ) {
		if ( is_string( $icon ) ) {
			return '' !== $icon
				? [
					'value'   => $icon,
					'library' => 'fa-solid',
				]
				: [
					'value'   => $default_value,
					'library' => 'fa-solid',
				];
		}

		if ( ! is_array( $icon ) || empty( $icon['value'] ) ) {
			return [
				'value'   => $default_value,
				'library' => 'fa-solid',
			];
		}

		return $icon;
	}

	/**
	 * Render inner icon and optional text label inside a menu button.
	 *
	 * @param array  $icon  Normalized Elementor icon array.
	 * @param string $label Optional visible text label.
	 */
	protected function render_menu_button_inner( $icon, $label ) {
		?>
		<span class="damena-mm-btn__icon" aria-hidden="true">
			<?php \Elementor\Icons_Manager::render_icon( $icon, [ 'aria-hidden' => 'true' ] ); ?>
		</span>
		<?php if ( '' !== $label ) : ?>
			<span class="damena-mm-btn__label"><?php echo esc_html( $label ); ?></span>
		<?php endif; ?>
		<?php
	}

	/**
	 * Register shared alignment control for a Mobile Menu button wrapper.
	 *
	 * @param string $control_id   Control ID.
	 * @param string $wrap_selector Target CSS selector for wrapper flex alignment.
	 */
	protected function register_menu_button_align_control( $control_id, $wrap_selector ) {
		$this->add_responsive_control(
			$control_id,
			[
				'label'     => esc_html__( 'Alignment', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => [
					'flex-start' => [
						'title' => esc_html__( 'Left', 'custom-damena-elementor-plugin' ),
						'icon'  => 'eicon-text-align-left',
					],
					'center'     => [
						'title' => esc_html__( 'Center', 'custom-damena-elementor-plugin' ),
						'icon'  => 'eicon-text-align-center',
					],
					'flex-end'   => [
						'title' => esc_html__( 'Right', 'custom-damena-elementor-plugin' ),
						'icon'  => 'eicon-text-align-right',
					],
				],
				'selectors' => [
					$wrap_selector => 'justify-content: {{VALUE}};',
				],
			]
		);
	}

	/**
	 * Register shared Style tab controls for Open/Close Mobile Menu buttons.
	 *
	 * @param string $prefix        Unique prefix for control IDs.
	 * @param string $section_label Section heading label.
	 * @param string $btn_selector  Scoped button selector (for example '{{WRAPPER}} .damena-mm-open-btn').
	 * @param array  $defaults      Optional default colors.
	 */
	protected function register_menu_button_style_section( $prefix, $section_label, $btn_selector, $defaults = [] ) {
		$normal_color = $defaults['normal_color'] ?? '#10273c';
		$hover_color  = $defaults['hover_color'] ?? '#14415f';
		$hover_bg     = $defaults['hover_bg'] ?? 'rgba(16, 39, 60, 0.08)';

		$this->start_controls_section(
			'section_style_' . $prefix,
			[
				'label' => $section_label,
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			$prefix . '_icon_size',
			[
				'label'      => esc_html__( 'Icon Size', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem' ],
				'range'      => [
					'px' => [
						'min'  => 14,
						'max'  => 64,
						'step' => 1,
					],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 22,
				],
				'selectors'  => [
					$btn_selector . ' .damena-mm-btn__icon i, ' . $btn_selector . ' .damena-mm-btn__icon svg' => 'font-size: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			$prefix . '_min_size',
			[
				'label'      => esc_html__( 'Minimum Touch Size', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min'  => 32,
						'max'  => 80,
						'step' => 2,
					],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 44,
				],
				'selectors'  => [
					$btn_selector => 'min-width: {{SIZE}}{{UNIT}}; min-height: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => $prefix . '_typography',
				'selector' => $btn_selector . ' .damena-mm-btn__label',
			]
		);

		$this->add_responsive_control(
			$prefix . '_padding',
			[
				'label'      => esc_html__( 'Padding', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', 'rem' ],
				'default'    => [
					'top'      => '10',
					'right'    => '10',
					'bottom'   => '10',
					'left'     => '10',
					'unit'     => 'px',
					'isLinked' => true,
				],
				'selectors'  => [
					$btn_selector => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			$prefix . '_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 50,
						'step' => 1,
					],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 8,
				],
				'selectors'  => [
					$btn_selector => 'border-radius: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->start_controls_tabs( $prefix . '_state_tabs' );

		$this->start_controls_tab(
			$prefix . '_tab_normal',
			[
				'label' => esc_html__( 'Normal', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			$prefix . '_color',
			[
				'label'     => esc_html__( 'Icon & Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => $normal_color,
				'selectors' => [
					$btn_selector => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			$prefix . '_bg',
			[
				'label'     => esc_html__( 'Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'transparent',
				'selectors' => [
					$btn_selector => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			$prefix . '_border_color',
			[
				'label'     => esc_html__( 'Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'transparent',
				'selectors' => [
					$btn_selector => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			$prefix . '_tab_hover',
			[
				'label' => esc_html__( 'Hover', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			$prefix . '_hover_color',
			[
				'label'     => esc_html__( 'Icon & Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => $hover_color,
				'selectors' => [
					$btn_selector . ':hover, ' . $btn_selector . ':focus-visible' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			$prefix . '_hover_bg',
			[
				'label'     => esc_html__( 'Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => $hover_bg,
				'selectors' => [
					$btn_selector . ':hover, ' . $btn_selector . ':focus-visible' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			$prefix . '_hover_border_color',
			[
				'label'     => esc_html__( 'Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'transparent',
				'selectors' => [
					$btn_selector . ':hover, ' . $btn_selector . ':focus-visible' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_control(
			$prefix . '_focus_outline',
			[
				'label'     => esc_html__( 'Focus Outline Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#14415f',
				'separator' => 'before',
				'selectors' => [
					$btn_selector . ':focus-visible' => 'outline-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_section();
	}
}
