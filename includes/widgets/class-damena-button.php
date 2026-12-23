<?php
namespace Damena_Elementor_Widgets\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Includes\Widgets\Traits\Button_Trait;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

require_once __DIR__ . '/trait-damena-link-tooltip.php';

/**
 * Damena Button Widget.
 *
 * Reuses Elementor's Button_Trait for full native Button parity (Type, dynamic
 * Text/Link including ACF/SCF tags, Icon, alignment, typography, Normal/Hover
 * styling, Border, Radius, Padding, and Pro Link Custom Attributes) while
 * adding the Damena destination tooltip system with configurable link-scheme
 * templates and duplicate-label control.
 */
class Damena_Button extends Widget_Base {

	use Button_Trait;
	use Damena_Link_Tooltip_Trait;

	/**
	 * Get widget name.
	 *
	 * @return string Widget name.
	 */
	public function get_name() {
		return 'damena-button';
	}

	/**
	 * Get widget title.
	 *
	 * @return string Widget title.
	 */
	public function get_title() {
		return esc_html__( 'Damena Button', 'custom-damena-elementor-plugin' );
	}

	/**
	 * Get widget icon.
	 *
	 * @return string Widget icon.
	 */
	public function get_icon() {
		return 'eicon-button';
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
		return [ 'damena', 'button', 'cta', 'link', 'tooltip', 'acf' ];
	}

	/**
	 * Mark widget dynamic so Elementor Element Cache never serves stale
	 * ACF/SCF values or resolved destination page titles across single pages
	 * and Loop Grid items.
	 *
	 * @return bool
	 */
	protected function is_dynamic_content(): bool {
		return true;
	}

	/**
	 * Emit minimal outer wrapper markup; .damena-btn-tooltip-wrap anchors the
	 * tooltip tightly to the button regardless of e_optimized_markup state.
	 *
	 * @return bool
	 */
	public function has_widget_inner_wrapper(): bool {
		return false;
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
			'damena-button',
		];
	}

	/**
	 * Get script dependencies.
	 *
	 * @return array Script dependencies.
	 */
	public function get_script_depends() {
		return [
			'jquery',
			'damena-link-tooltip',
			'damena-button',
		];
	}

	/**
	 * Register widget controls.
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_button',
			[
				'label' => esc_html__( 'Button', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->register_button_content_controls();

		$this->end_controls_section();

		$this->register_tooltip_content_controls();

		$this->start_controls_section(
			'section_style',
			[
				'label' => esc_html__( 'Button', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->register_button_style_controls();

		// Keep .damena-btn-tooltip-wrap shrink-wrapped on Left/Center/Right and
		// full-width on Stretch across every configured Elementor breakpoint.
		$this->update_responsive_control(
			'align',
			[
				'selectors_dictionary' => [
					'left'    => 'display: inline-flex; width: auto;',
					'center'  => 'display: inline-flex; width: auto;',
					'right'   => 'display: inline-flex; width: auto;',
					'justify' => 'display: flex; width: 100%;',
				],
				'selectors'            => [
					'{{WRAPPER}} .damena-btn-tooltip-wrap' => '{{VALUE}}',
				],
			]
		);

		$this->end_controls_section();

		$this->register_tooltip_style_controls();
	}

	/**
	 * Content Controls: Tooltip Behavior & Configurable Link Templates.
	 */
	private function register_tooltip_content_controls() {
		$defaults = $this->get_default_link_tooltip_templates();

		$this->start_controls_section(
			'section_tooltip',
			[
				'label' => esc_html__( 'Tooltip', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'enable_tooltip',
			[
				'label'        => esc_html__( 'Enable Tooltip', 'custom-damena-elementor-plugin' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'custom-damena-elementor-plugin' ),
				'label_off'    => esc_html__( 'No', 'custom-damena-elementor-plugin' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			]
		);

		$this->add_control(
			'tooltip_source',
			[
				'label'     => esc_html__( 'Tooltip Source', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'auto',
				'options'   => [
					'auto'   => esc_html__( 'Auto from Link Destination', 'custom-damena-elementor-plugin' ),
					'custom' => esc_html__( 'Custom Text', 'custom-damena-elementor-plugin' ),
				],
				'condition' => [
					'enable_tooltip' => 'yes',
				],
			]
		);

		$this->add_control(
			'tooltip_custom_text',
			[
				'label'       => esc_html__( 'Custom Tooltip Text', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => [
					'active' => true,
				],
				'label_block' => true,
				'placeholder' => esc_html__( 'Enter tooltip copy', 'custom-damena-elementor-plugin' ),
				'condition'   => [
					'enable_tooltip' => 'yes',
					'tooltip_source' => 'custom',
				],
			]
		);

		$this->add_control(
			'tooltip_position',
			[
				'label'     => esc_html__( 'Placement', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'top',
				'options'   => [
					'top'    => esc_html__( 'Top', 'custom-damena-elementor-plugin' ),
					'bottom' => esc_html__( 'Bottom', 'custom-damena-elementor-plugin' ),
				],
				'condition' => [
					'enable_tooltip' => 'yes',
				],
			]
		);

		$this->add_control(
			'tooltip_hide_if_same',
			[
				'label'        => esc_html__( 'Hide If Same as Button Text', 'custom-damena-elementor-plugin' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'custom-damena-elementor-plugin' ),
				'label_off'    => esc_html__( 'No', 'custom-damena-elementor-plugin' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => esc_html__( 'Prevents duplicate tooltip text and screen-reader announcements when the tooltip matches the button label.', 'custom-damena-elementor-plugin' ),
				'condition'    => [
					'enable_tooltip' => 'yes',
				],
			]
		);

		$this->add_control(
			'tooltip_templates_heading',
			[
				'label'     => esc_html__( 'Auto-Tooltip Templates', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => [
					'enable_tooltip' => 'yes',
					'tooltip_source' => 'auto',
				],
			]
		);

		$this->add_control(
			'tooltip_tpl_internal',
			[
				'label'       => esc_html__( 'Internal Page', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => $defaults['internal'],
				'placeholder' => '{value}',
				'description' => esc_html__( 'Use {value} for the resolved page title. Leave empty to hide.', 'custom-damena-elementor-plugin' ),
				'label_block' => true,
				'condition'   => [
					'enable_tooltip' => 'yes',
					'tooltip_source' => 'auto',
				],
			]
		);

		$this->add_control(
			'tooltip_tpl_anchor',
			[
				'label'       => esc_html__( 'Section Anchor (#)', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => $defaults['anchor'],
				'placeholder' => '{value} section',
				'description' => esc_html__( 'Use {value} for the section label. Elementor Pro action hashes (Popup, Lightbox, Off-Canvas) are skipped automatically.', 'custom-damena-elementor-plugin' ),
				'label_block' => true,
				'condition'   => [
					'enable_tooltip' => 'yes',
					'tooltip_source' => 'auto',
				],
			]
		);

		$this->add_control(
			'tooltip_tpl_external',
			[
				'label'       => esc_html__( 'External Link', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => $defaults['external'],
				'placeholder' => 'Visit {value}',
				'description' => esc_html__( 'Use {value} for the external website hostname. Leave empty to hide.', 'custom-damena-elementor-plugin' ),
				'label_block' => true,
				'condition'   => [
					'enable_tooltip' => 'yes',
					'tooltip_source' => 'auto',
				],
			]
		);

		$this->add_control(
			'tooltip_tpl_email',
			[
				'label'       => esc_html__( 'Email Link (mailto:)', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => $defaults['email'],
				'placeholder' => 'Send email to {value}',
				'description' => esc_html__( 'Use {value} for the email address. Leave empty to hide.', 'custom-damena-elementor-plugin' ),
				'label_block' => true,
				'condition'   => [
					'enable_tooltip' => 'yes',
					'tooltip_source' => 'auto',
				],
			]
		);

		$this->add_control(
			'tooltip_tpl_email_empty',
			[
				'label'       => esc_html__( 'Email Fallback (No Address)', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => $defaults['email_empty'],
				'placeholder' => 'Send an email',
				'label_block' => true,
				'condition'   => [
					'enable_tooltip' => 'yes',
					'tooltip_source' => 'auto',
				],
			]
		);

		$this->add_control(
			'tooltip_tpl_tel',
			[
				'label'       => esc_html__( 'Phone Link (tel:)', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => $defaults['tel'],
				'placeholder' => 'Call {value}',
				'description' => esc_html__( 'Use {value} for the phone number. Leave empty to hide.', 'custom-damena-elementor-plugin' ),
				'label_block' => true,
				'condition'   => [
					'enable_tooltip' => 'yes',
					'tooltip_source' => 'auto',
				],
			]
		);

		$this->add_control(
			'tooltip_tpl_tel_empty',
			[
				'label'       => esc_html__( 'Phone Fallback (No Number)', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => $defaults['tel_empty'],
				'placeholder' => 'Make a call',
				'label_block' => true,
				'condition'   => [
					'enable_tooltip' => 'yes',
					'tooltip_source' => 'auto',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style Controls: Tooltip appearance.
	 */
	private function register_tooltip_style_controls() {
		$this->start_controls_section(
			'section_tooltip_style',
			[
				'label'     => esc_html__( 'Tooltip', 'custom-damena-elementor-plugin' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [
					'enable_tooltip' => 'yes',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'tooltip_typography',
				'selector' => '{{WRAPPER}} .damena-btn-tooltip',
			]
		);

		$this->add_control(
			'tooltip_text_color',
			[
				'label'     => esc_html__( 'Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#FFFFFF',
				'selectors' => [
					'{{WRAPPER}} .damena-btn-tooltip-wrap' => '--damena-btn-tip-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'tooltip_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#10273C',
				'selectors' => [
					'{{WRAPPER}} .damena-btn-tooltip-wrap' => '--damena-btn-tip-bg: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'tooltip_border_color',
			[
				'label'     => esc_html__( 'Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(255, 255, 255, 0.24)',
				'selectors' => [
					'{{WRAPPER}} .damena-btn-tooltip-wrap' => '--damena-btn-tip-border: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'tooltip_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem' ],
				'default'    => [
					'top'      => '8',
					'right'    => '8',
					'bottom'   => '8',
					'left'     => '8',
					'unit'     => 'px',
					'isLinked' => true,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-btn-tooltip' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'tooltip_padding',
			[
				'label'      => esc_html__( 'Padding', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', 'rem' ],
				'default'    => [
					'top'      => '6',
					'right'    => '10',
					'bottom'   => '6',
					'left'     => '10',
					'unit'     => 'px',
					'isLinked' => false,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-btn-tooltip' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'tooltip_offset',
			[
				'label'      => esc_html__( 'Offset Gap', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min' => 4,
						'max' => 32,
					],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 10,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-btn-tooltip-wrap' => '--damena-btn-tip-offset: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'tooltip_max_width',
			[
				'label'      => esc_html__( 'Max Width', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min' => 120,
						'max' => 480,
					],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 280,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-btn-tooltip-wrap' => '--damena-btn-tip-max-width: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'tooltip_box_shadow',
				'selector' => '{{WRAPPER}} .damena-btn-tooltip',
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Collect configured per-scheme tooltip templates, preserving explicit blanks.
	 *
	 * @param array<string, mixed> $settings Display settings.
	 * @return array<string, string>
	 */
	private function get_tooltip_templates_from_settings( $settings ) {
		$defaults  = $this->get_default_link_tooltip_templates();
		$templates = [];
		foreach ( $defaults as $key => $default_tpl ) {
			$setting_key       = 'tooltip_tpl_' . $key;
			$templates[ $key ] = array_key_exists( $setting_key, $settings )
				? (string) $settings[ $setting_key ]
				: $default_tpl;
		}
		return $templates;
	}

	/**
	 * Render widget output on the frontend.
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();

		if ( empty( $settings['text'] ) && empty( $settings['selected_icon']['value'] ) ) {
			return;
		}

		$enable_tooltip = ( 'yes' === ( $settings['enable_tooltip'] ?? 'yes' ) );
		$tooltip_source = ( 'custom' === ( $settings['tooltip_source'] ?? 'auto' ) ) ? 'custom' : 'auto';
		$tooltip_pos    = ( 'bottom' === ( $settings['tooltip_position'] ?? 'top' ) ) ? 'bottom' : 'top';
		$hide_if_same   = ( 'yes' === ( $settings['tooltip_hide_if_same'] ?? 'yes' ) );
		$templates      = $this->get_tooltip_templates_from_settings( $settings );

		$link_settings = ! empty( $settings['link'] ) && is_array( $settings['link'] ) ? $settings['link'] : [];
		$link_url      = isset( $link_settings['url'] ) ? (string) $link_settings['url'] : '';
		$button_label  = isset( $settings['text'] ) ? (string) $settings['text'] : '';

		$raw_tooltip = '';
		if ( $enable_tooltip ) {
			if ( 'custom' === $tooltip_source ) {
				$raw_tooltip = trim( (string) ( $settings['tooltip_custom_text'] ?? '' ) );
			} else {
				$raw_tooltip = $this->resolve_link_tooltip( $link_url, $templates );
			}
		}

		$show_tooltip = $enable_tooltip && $this->should_show_link_tooltip( $raw_tooltip, $button_label, $hide_if_same );
		$tip_id       = 'damena-btn-tip-' . $this->get_id();

		$this->add_render_attribute(
			'wrapper',
			[
				'class'                  => 'damena-btn-tooltip-wrap',
				'data-tooltip-enabled'   => $enable_tooltip ? '1' : '0',
				'data-tooltip-mode'      => $tooltip_source,
				'data-tooltip-hide-same' => $hide_if_same ? '1' : '0',
				'data-tooltip-ssr'       => '1',
				'data-tooltip-templates' => wp_json_encode( $templates ),
			]
		);

		$this->add_render_attribute( 'button', 'class', 'elementor-button' );

		if ( '' !== $link_url ) {
			// Run before aria-describedby so Pro custom_attributes stay intact.
			$this->add_link_attributes( 'button', $link_settings );
			$this->add_render_attribute( 'button', 'class', 'elementor-button-link' );
		} else {
			$this->add_render_attribute( 'button', 'role', 'button' );
		}

		if ( ! empty( $settings['button_css_id'] ) ) {
			$this->add_render_attribute( 'button', 'id', $settings['button_css_id'] );
		}

		if ( ! empty( $settings['size'] ) ) {
			$this->add_render_attribute( 'button', 'class', 'elementor-size-' . $settings['size'] );
		} else {
			$this->add_render_attribute( 'button', 'class', 'elementor-size-sm' );
		}

		if ( ! empty( $settings['hover_animation'] ) ) {
			$this->add_render_attribute( 'button', 'class', 'elementor-animation-' . $settings['hover_animation'] );
		}

		if ( $show_tooltip ) {
			$this->add_render_attribute( 'button', 'aria-describedby', $tip_id );
		}
		?>
		<span <?php $this->print_render_attribute_string( 'wrapper' ); ?>>
			<a <?php $this->print_render_attribute_string( 'button' ); ?>>
				<?php $this->render_text( $this ); ?>
			</a>
			<?php if ( $enable_tooltip ) : ?>
				<span class="damena-btn-tooltip is-pos-<?php echo esc_attr( $tooltip_pos ); ?>"
				      id="<?php echo esc_attr( $tip_id ); ?>"
				      role="tooltip"<?php echo ! $show_tooltip ? ' hidden' : ''; ?>><?php echo esc_html( $show_tooltip ? $raw_tooltip : '' ); ?></span>
			<?php endif; ?>
		</span>
		<?php
	}

	/**
	 * Render button widget output in the editor (Backbone/Underscore template).
	 */
	protected function content_template() {
		?>
		<#
		if ( '' === settings.text && ( ! settings.selected_icon || '' === settings.selected_icon.value ) ) {
			return;
		}

		var enableTooltip = settings.enable_tooltip === 'yes';
		var tooltipMode   = settings.tooltip_source === 'custom' ? 'custom' : 'auto';
		var tooltipPos    = settings.tooltip_position === 'bottom' ? 'bottom' : 'top';
		var hideIfSame    = settings.tooltip_hide_if_same === 'yes';
		var linkUrl       = ( settings.link && settings.link.url ) ? String( settings.link.url ) : '';
		var customTip     = String( settings.tooltip_custom_text == null ? '' : settings.tooltip_custom_text ).trim();
		var previewId     = ( typeof view !== 'undefined' && view && view.getID ) ? view.getID() : 'preview';
		var tipId         = 'damena-btn-tip-' + previewId;

		var tplMap = {
			internal: settings.tooltip_tpl_internal == null ? '' : String( settings.tooltip_tpl_internal ),
			anchor: settings.tooltip_tpl_anchor == null ? '' : String( settings.tooltip_tpl_anchor ),
			external: settings.tooltip_tpl_external == null ? '' : String( settings.tooltip_tpl_external ),
			email: settings.tooltip_tpl_email == null ? '' : String( settings.tooltip_tpl_email ),
			email_empty: settings.tooltip_tpl_email_empty == null ? '' : String( settings.tooltip_tpl_email_empty ),
			tel: settings.tooltip_tpl_tel == null ? '' : String( settings.tooltip_tpl_tel ),
			tel_empty: settings.tooltip_tpl_tel_empty == null ? '' : String( settings.tooltip_tpl_tel_empty )
		};

		var isCustomMode = ( tooltipMode === 'custom' );
		var customHidden = ( ! enableTooltip || ! customTip || ( hideIfSame && settings.text && customTip.toLowerCase() === String( settings.text ).trim().toLowerCase() ) );

		view.addRenderAttribute( 'wrapper', {
			'class': 'damena-btn-tooltip-wrap',
			'data-tooltip-enabled': enableTooltip ? '1' : '0',
			'data-tooltip-mode': tooltipMode,
			'data-tooltip-hide-same': hideIfSame ? '1' : '0',
			'data-tooltip-ssr': isCustomMode ? '1' : '0',
			'data-tooltip-templates': JSON.stringify( tplMap )
		} );

		view.addRenderAttribute( 'button', 'class', 'elementor-button' );

		if ( '' !== linkUrl ) {
			view.addRenderAttribute( 'button', 'href', elementor.helpers.sanitizeUrl( linkUrl ) );
			view.addRenderAttribute( 'button', 'class', 'elementor-button-link' );
		} else {
			view.addRenderAttribute( 'button', 'role', 'button' );
		}

		if ( '' !== settings.button_css_id ) {
			view.addRenderAttribute( 'button', 'id', settings.button_css_id );
		}

		if ( '' !== settings.size ) {
			view.addRenderAttribute( 'button', 'class', 'elementor-size-' + settings.size );
		} else {
			view.addRenderAttribute( 'button', 'class', 'elementor-size-sm' );
		}

		if ( '' !== settings.hover_animation ) {
			view.addRenderAttribute( 'button', 'class', 'elementor-animation-' + settings.hover_animation );
		}

		if ( enableTooltip && isCustomMode && ! customHidden ) {
			view.addRenderAttribute( 'button', 'aria-describedby', tipId );
		}

		view.addRenderAttribute( 'icon', 'class', 'elementor-button-icon' );
		view.addRenderAttribute( 'text', 'class', 'elementor-button-text' );
		view.addInlineEditingAttributes( 'text', 'none' );

		var iconHTML = elementor.helpers.renderIcon( view, settings.selected_icon, { 'aria-hidden': true }, 'i', 'object' ),
		    migrated = elementor.helpers.isIconMigrated( settings, 'selected_icon' );
		#>
		<span {{{ view.getRenderAttributeString( 'wrapper' ) }}}>
			<a {{{ view.getRenderAttributeString( 'button' ) }}}>
				<span class="elementor-button-content-wrapper">
					<# if ( settings.icon || ( settings.selected_icon && settings.selected_icon.value ) ) { #>
					<span {{{ view.getRenderAttributeString( 'icon' ) }}}>
						<# if ( ( migrated || ! settings.icon ) && iconHTML.rendered ) { #>
							{{{ iconHTML.value }}}
						<# } else { #>
							<i class="{{ settings.icon }}" aria-hidden="true"></i>
						<# } #>
					</span>
					<# } #>
					<# if ( settings.text ) { #>
					<span {{{ view.getRenderAttributeString( 'text' ) }}}>{{ settings.text }}</span>
					<# } #>
				</span>
			</a>
			<# if ( enableTooltip ) { #>
				<span class="damena-btn-tooltip is-pos-{{ tooltipPos }}" id="{{ tipId }}" role="tooltip"{{{ ( ! isCustomMode || customHidden ) ? ' hidden' : '' }}}>{{ isCustomMode && ! customHidden ? customTip : '' }}</span>
			<# } #>
		</span>
		<?php
	}
}
