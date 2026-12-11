<?php
namespace Damena_Elementor_Widgets\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Damena Auth Bar Widget.
 *
 * Login-state account links:
 * - Logged-out visitors: two buttons, Login + Register.
 * - Logged-in visitors: an account icon that opens a dropdown with
 *   My Account and Logout.
 *
 * Everything is editable in the Elementor editor: labels, URLs,
 * visibility, the icon, and every visual property (button colors,
 * typography, spacing, menu colors, border, radius, shadow). The editor
 * canvas renders the state picked under "Editor Preview" so each state can
 * be styled exactly as visitors see it; the front end always renders the
 * state that matches the current visitor.
 */
class Damena_Auth_Bar extends Widget_Base {

	/**
	 * Fallback icon when no icon is chosen. The site's Elementor
	 * bundles Font Awesome 5, whose equivalent of Font Awesome 6's
	 * fa-circle-user is far fa-user-circle.
	 */
	const DEFAULT_ICON = 'far fa-user-circle';

	/**
	 * Default icon in the Elementor ICON control format.
	 *
	 * @return array
	 */
	public static function default_icon() {
		return [
			'value'   => self::DEFAULT_ICON,
			'library' => 'fa-regular',
		];
	}

	/**
	 * Get widget name.
	 *
	 * @return string Widget name.
	 */
	public function get_name() {
		return 'damena-auth-bar';
	}

	/**
	 * Get widget title.
	 *
	 * @return string Widget title.
	 */
	public function get_title() {
		return esc_html__( 'Damena Auth Bar', 'custom-damena-elementor-plugin' );
	}

	/**
	 * Get widget icon.
	 *
	 * @return string Widget icon.
	 */
	public function get_icon() {
		return 'eicon-user-info';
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
		return [ 'damena', 'auth', 'login', 'register', 'account', 'logout', 'user', 'dropdown', 'menu' ];
	}

	/**
	 * Get style dependencies.
	 *
	 * @return array Style dependencies.
	 */
	public function get_style_depends() {
		// The site never loads Font Awesome globally, so the member icon
		// must pull its font in through the widget itself.
		return [ 'damena-google-fonts', 'elementor-icons-fa-regular', 'elementor-icons-fa-solid', 'damena-auth-bar' ];
	}

	/**
	 * Get script dependencies.
	 *
	 * @return array Script dependencies.
	 */
	public function get_script_depends() {
		return [ 'damena-auth-bar' ];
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
			'section_auth_layout',
			[
				'label' => esc_html__( 'Layout', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_responsive_control(
			'bar_align',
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
					'{{WRAPPER}} .damena-auth-bar' => 'justify-content: {{VALUE}};',
				],
				'description' => esc_html__( 'Aligns the buttons (logged out) and the account icon (logged in) inside the widget.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_auth_out',
			[
				'label' => esc_html__( 'Logged Out (Guest)', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'show_login',
			[
				'label'       => esc_html__( 'Show Login Button', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::SWITCHER,
				'label_on'    => esc_html__( 'Yes', 'custom-damena-elementor-plugin' ),
				'label_off'   => esc_html__( 'No', 'custom-damena-elementor-plugin' ),
				'default'     => 'yes',
				'description' => esc_html__( 'Visible to visitors who are not logged in.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'login_label',
			[
				'label'     => esc_html__( 'Login Label', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'Login', 'custom-damena-elementor-plugin' ),
				'condition' => [
					'show_login' => 'yes',
				],
			]
		);

		$this->add_control(
			'login_url',
			[
				'label'       => esc_html__( 'Login URL', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::URL,
				'default'     => [
					'url' => '/login/',
				],
				'placeholder' => '/login/',
				'condition'   => [
					'show_login' => 'yes',
				],
			]
		);

		$this->add_control(
			'show_register',
			[
				'label'       => esc_html__( 'Show Register Button', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::SWITCHER,
				'label_on'    => esc_html__( 'Yes', 'custom-damena-elementor-plugin' ),
				'label_off'   => esc_html__( 'No', 'custom-damena-elementor-plugin' ),
				'default'     => 'yes',
				'description' => esc_html__( 'Visible to visitors who are not logged in.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'register_label',
			[
				'label'     => esc_html__( 'Register Label', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'Register', 'custom-damena-elementor-plugin' ),
				'condition' => [
					'show_register' => 'yes',
				],
			]
		);

		$this->add_control(
			'register_url',
			[
				'label'       => esc_html__( 'Register URL', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::URL,
				'default'     => [
					'url' => '/register/',
				],
				'placeholder' => '/register/',
				'condition'   => [
					'show_register' => 'yes',
				],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_auth_in',
			[
				'label' => esc_html__( 'Logged In (Member)', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'member_icon',
			[
				'label'       => esc_html__( 'Account Icon', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::ICON,
				'default'     => self::default_icon(),
				'description' => esc_html__( 'Opens the account dropdown. The default matches the circle-user glyph; pick any icon here.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'show_account',
			[
				'label'       => esc_html__( 'Show My Account Item', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::SWITCHER,
				'label_on'    => esc_html__( 'Yes', 'custom-damena-elementor-plugin' ),
				'label_off'   => esc_html__( 'No', 'custom-damena-elementor-plugin' ),
				'default'     => 'yes',
				'description' => esc_html__( 'Visible to visitors who are logged in.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'account_label',
			[
				'label'     => esc_html__( 'My Account Label', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'My Account', 'custom-damena-elementor-plugin' ),
				'condition' => [
					'show_account' => 'yes',
				],
			]
		);

		$this->add_control(
			'account_url',
			[
				'label'       => esc_html__( 'My Account URL', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::URL,
				'default'     => [
					'url' => '/my-account/',
				],
				'placeholder' => '/my-account/',
				'condition'   => [
					'show_account' => 'yes',
				],
			]
		);

		$this->add_control(
			'show_logout',
			[
				'label'     => esc_html__( 'Show Logout Item', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::SWITCHER,
				'label_on'  => esc_html__( 'Yes', 'custom-damena-elementor-plugin' ),
				'label_off' => esc_html__( 'No', 'custom-damena-elementor-plugin' ),
				'default'   => 'yes',
			]
		);

		$this->add_control(
			'logout_label',
			[
				'label'     => esc_html__( 'Logout Label', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'Logout', 'custom-damena-elementor-plugin' ),
				'condition' => [
					'show_logout' => 'yes',
				],
			]
		);

		$this->add_control(
			'logout_redirect',
			[
				'label'       => esc_html__( 'After Logout, Go To', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::URL,
				'default'     => [
					'url' => '/',
				],
				'placeholder' => '/',
				'description' => esc_html__( 'Where the visitor lands after logging out.', 'custom-damena-elementor-plugin' ),
				'condition'   => [
					'show_logout' => 'yes',
				],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_auth_preview',
			[
				'label' => esc_html__( 'Editor Preview', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'preview_state',
			[
				'label'       => esc_html__( 'Preview State', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'guest',
				'options'     => [
					'guest'  => esc_html__( 'Logged Out (Login + Register buttons)', 'custom-damena-elementor-plugin' ),
					'member' => esc_html__( 'Logged In (icon + dropdown)', 'custom-damena-elementor-plugin' ),
				],
				'description' => esc_html__( 'Editor canvas only: pick which state to style. Visitors always see the state that matches their login state; this setting has no effect on the front end.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Register Style Controls.
	 */
	protected function register_style_controls() {
		$this->register_style_guest_layout_controls();
		$this->register_style_login_button_controls();
		$this->register_style_register_button_controls();
		$this->register_style_member_trigger_controls();
		$this->register_style_member_menu_controls();
		$this->register_style_member_menu_items_controls();
	}

	/**
	 * Style: Logged Out (Guest) Shared Layout & Button Sizing.
	 */
	private function register_style_guest_layout_controls() {
		$this->start_controls_section(
			'section_style_buttons',
			[
				'label' => esc_html__( 'Guest: Layout & Shared Button', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'guest_direction',
			[
				'label'     => esc_html__( 'Button Direction', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => [
					'row'    => [
						'title' => esc_html__( 'Row', 'custom-damena-elementor-plugin' ),
						'icon'  => 'eicon-arrow-right',
					],
					'column' => [
						'title' => esc_html__( 'Column', 'custom-damena-elementor-plugin' ),
						'icon'  => 'eicon-arrow-down',
					],
				],
				'default'   => 'row',
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar--guest' => 'flex-direction: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'guest_wrap',
			[
				'label'     => esc_html__( 'Wrap Buttons', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'nowrap',
				'options'   => [
					'nowrap' => esc_html__( 'No Wrap', 'custom-damena-elementor-plugin' ),
					'wrap'   => esc_html__( 'Wrap', 'custom-damena-elementor-plugin' ),
				],
				'condition' => [
					'guest_direction!' => 'column',
				],
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar--guest' => 'flex-wrap: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'guest_stretch',
			[
				'label'        => esc_html__( 'Button Width', 'custom-damena-elementor-plugin' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => '',
				'options'      => [
					''        => esc_html__( 'Auto', 'custom-damena-elementor-plugin' ),
					'stretch' => esc_html__( 'Full Width', 'custom-damena-elementor-plugin' ),
				],
				'prefix_class' => 'damena-auth-bar%s-stretch-',
			]
		);

		$this->add_responsive_control(
			'guest_column_align',
			[
				'label'     => esc_html__( 'Column Cross Alignment', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => [
					'flex-start' => [
						'title' => esc_html__( 'Left', 'custom-damena-elementor-plugin' ),
						'icon'  => 'eicon-h-align-left',
					],
					'center'     => [
						'title' => esc_html__( 'Center', 'custom-damena-elementor-plugin' ),
						'icon'  => 'eicon-h-align-center',
					],
					'flex-end'   => [
						'title' => esc_html__( 'Right', 'custom-damena-elementor-plugin' ),
						'icon'  => 'eicon-h-align-right',
					],
					'stretch'    => [
						'title' => esc_html__( 'Stretch', 'custom-damena-elementor-plugin' ),
						'icon'  => 'eicon-h-align-stretch',
					],
				],
				'condition' => [
					'guest_direction' => 'column',
				],
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar--guest' => 'align-items: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'btn_gap',
			[
				'label'     => esc_html__( 'Gap Between Buttons', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem' ],
				'range'     => [
					'px' => [ 'min' => 0, 'max' => 60, 'step' => 1 ],
				],
				'default'   => [
					'unit' => 'px',
					'size' => 12,
				],
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar--guest' => 'gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'      => 'btn_typography',
				'selector'  => '{{WRAPPER}} .damena-auth-bar__btn',
				'separator' => 'before',
			]
		);

		$this->add_responsive_control(
			'btn_padding',
			[
				'label'      => esc_html__( 'Button Padding', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', 'rem' ],
				'default'    => [
					'top'      => '10',
					'right'    => '24',
					'bottom'   => '10',
					'left'     => '24',
					'unit'     => 'px',
					'isLinked' => false,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-auth-bar__btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'btn_radius',
			[
				'label'      => esc_html__( 'Button Radius', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [
					'px' => [ 'min' => 0, 'max' => 60, 'step' => 1 ],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 8,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-auth-bar__btn' => 'border-radius: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'btn_focus_outline',
			[
				'label'     => esc_html__( 'Focus Outline Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#14415F',
				'separator' => 'before',
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar__btn:focus-visible' => 'outline-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'btn_hover_transition',
			[
				'label'      => esc_html__( 'Transition Duration', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'ms', 's' ],
				'range'      => [
					'ms' => [ 'min' => 0, 'max' => 1000, 'step' => 20 ],
					's'  => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-auth-bar__btn' => 'transition-duration: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style: Logged Out (Guest) Login Button.
	 */
	private function register_style_login_button_controls() {
		$this->start_controls_section(
			'section_style_login_button',
			[
				'label'     => esc_html__( 'Guest: Login Button', 'custom-damena-elementor-plugin' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [
					'show_login' => 'yes',
				],
			]
		);

		$this->start_controls_tabs( 'tabs_login_btn' );

		$this->start_controls_tab(
			'tab_login_normal',
			[
				'label' => esc_html__( 'Normal', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'login_text',
			[
				'label'     => esc_html__( 'Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#FFFFFF',
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar__btn--primary' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'login_bg',
			[
				'label'     => esc_html__( 'Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#10273C',
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar__btn--primary' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'login_border_color',
			[
				'label'     => esc_html__( 'Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar__btn--primary' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'login_border_width',
			[
				'label'       => esc_html__( 'Border Width', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::DIMENSIONS,
				'size_units'  => [ 'px', 'em', 'rem' ],
				'placeholder' => '1',
				'selectors'   => [
					'{{WRAPPER}} .damena-auth-bar__btn--primary' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'login_shadow',
				'selector' => '{{WRAPPER}} .damena-auth-bar__btn--primary',
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_login_hover',
			[
				'label' => esc_html__( 'Hover', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'login_text_hover',
			[
				'label'     => esc_html__( 'Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#FFFFFF',
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar__btn--primary:hover, {{WRAPPER}} .damena-auth-bar__btn--primary:focus-visible' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'login_bg_hover',
			[
				'label'     => esc_html__( 'Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#14415F',
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar__btn--primary:hover, {{WRAPPER}} .damena-auth-bar__btn--primary:focus-visible' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'login_border_hover',
			[
				'label'     => esc_html__( 'Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar__btn--primary:hover, {{WRAPPER}} .damena-auth-bar__btn--primary:focus-visible' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'login_shadow_hover',
				'selector' => '{{WRAPPER}} .damena-auth-bar__btn--primary:hover, {{WRAPPER}} .damena-auth-bar__btn--primary:focus-visible',
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/**
	 * Style: Logged Out (Guest) Register Button.
	 */
	private function register_style_register_button_controls() {
		$this->start_controls_section(
			'section_style_register_button',
			[
				'label'     => esc_html__( 'Guest: Register Button', 'custom-damena-elementor-plugin' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [
					'show_register' => 'yes',
				],
			]
		);

		$this->start_controls_tabs( 'tabs_register_btn' );

		$this->start_controls_tab(
			'tab_register_normal',
			[
				'label' => esc_html__( 'Normal', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'register_text',
			[
				'label'     => esc_html__( 'Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#14415F',
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar__btn--secondary' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'register_bg',
			[
				'label'     => esc_html__( 'Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar__btn--secondary' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'register_border',
			[
				'label'     => esc_html__( 'Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#8C826E',
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar__btn--secondary' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'register_border_width',
			[
				'label'       => esc_html__( 'Border Width', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::DIMENSIONS,
				'size_units'  => [ 'px', 'em', 'rem' ],
				'placeholder' => '1',
				'selectors'   => [
					'{{WRAPPER}} .damena-auth-bar__btn--secondary' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'register_shadow',
				'selector' => '{{WRAPPER}} .damena-auth-bar__btn--secondary',
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_register_hover',
			[
				'label' => esc_html__( 'Hover', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'register_text_hover',
			[
				'label'     => esc_html__( 'Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#14415F',
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar__btn--secondary:hover, {{WRAPPER}} .damena-auth-bar__btn--secondary:focus-visible' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'register_bg_hover',
			[
				'label'     => esc_html__( 'Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#EFE7D6',
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar__btn--secondary:hover, {{WRAPPER}} .damena-auth-bar__btn--secondary:focus-visible' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'register_border_hover',
			[
				'label'     => esc_html__( 'Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar__btn--secondary:hover, {{WRAPPER}} .damena-auth-bar__btn--secondary:focus-visible' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'register_shadow_hover',
				'selector' => '{{WRAPPER}} .damena-auth-bar__btn--secondary:hover, {{WRAPPER}} .damena-auth-bar__btn--secondary:focus-visible',
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/**
	 * Style: Logged In (Member) Account Trigger.
	 */
	private function register_style_member_trigger_controls() {
		$this->start_controls_section(
			'section_style_icon',
			[
				'label' => esc_html__( 'Member: Account Trigger', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'icon_size',
			[
				'label'      => esc_html__( 'Icon Size', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem' ],
				'range'      => [
					'px' => [ 'min' => 16, 'max' => 72, 'step' => 1 ],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 28,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-auth-bar__toggle i, {{WRAPPER}} .damena-auth-bar__toggle svg' => 'font-size: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'toggle_padding',
			[
				'label'      => esc_html__( 'Trigger Padding', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', 'rem' ],
				'default'    => [
					'top'      => '8',
					'right'    => '8',
					'bottom'   => '8',
					'left'     => '8',
					'unit'     => 'px',
					'isLinked' => true,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-auth-bar__toggle' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'toggle_radius',
			[
				'label'      => esc_html__( 'Trigger Radius', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [
					'px' => [ 'min' => 0, 'max' => 60, 'step' => 1 ],
					'%'  => [ 'min' => 0, 'max' => 50, 'step' => 1 ],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 8,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-auth-bar__toggle' => 'border-radius: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'toggle_border_width',
			[
				'label'       => esc_html__( 'Trigger Border Width', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::DIMENSIONS,
				'size_units'  => [ 'px', 'em', 'rem' ],
				'placeholder' => '0',
				'selectors'   => [
					'{{WRAPPER}} .damena-auth-bar__toggle' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->start_controls_tabs( 'tabs_toggle_style' );

		$this->start_controls_tab(
			'tab_toggle_normal',
			[
				'label' => esc_html__( 'Normal', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'icon_color',
			[
				'label'     => esc_html__( 'Icon Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#14415F',
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar__toggle' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'toggle_bg',
			[
				'label'     => esc_html__( 'Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar__toggle' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'toggle_border_color',
			[
				'label'     => esc_html__( 'Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar__toggle' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'toggle_shadow',
				'selector' => '{{WRAPPER}} .damena-auth-bar__toggle',
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_toggle_hover',
			[
				'label' => esc_html__( 'Hover & Open', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'icon_color_hover',
			[
				'label'     => esc_html__( 'Icon Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#10273C',
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar__toggle:hover, {{WRAPPER}} .damena-auth-bar__toggle:focus-visible, {{WRAPPER}} .damena-auth-bar.is-open .damena-auth-bar__toggle' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'toggle_bg_hover',
			[
				'label'     => esc_html__( 'Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar__toggle:hover, {{WRAPPER}} .damena-auth-bar__toggle:focus-visible, {{WRAPPER}} .damena-auth-bar.is-open .damena-auth-bar__toggle' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'toggle_border_hover',
			[
				'label'     => esc_html__( 'Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar__toggle:hover, {{WRAPPER}} .damena-auth-bar__toggle:focus-visible, {{WRAPPER}} .damena-auth-bar.is-open .damena-auth-bar__toggle' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'toggle_shadow_hover',
				'selector' => '{{WRAPPER}} .damena-auth-bar__toggle:hover, {{WRAPPER}} .damena-auth-bar__toggle:focus-visible, {{WRAPPER}} .damena-auth-bar.is-open .damena-auth-bar__toggle',
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_control(
			'toggle_focus_outline',
			[
				'label'     => esc_html__( 'Focus Outline Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#14415F',
				'separator' => 'before',
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar__toggle:focus-visible' => 'outline-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'toggle_hover_transition',
			[
				'label'      => esc_html__( 'Transition Duration', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'ms', 's' ],
				'range'      => [
					'ms' => [ 'min' => 0, 'max' => 1000, 'step' => 20 ],
					's'  => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ],
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-auth-bar__toggle' => 'transition-duration: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style: Logged In (Member) Dropdown Panel.
	 */
	private function register_style_member_menu_controls() {
		$this->start_controls_section(
			'section_style_menu',
			[
				'label' => esc_html__( 'Member: Dropdown Panel', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'menu_align',
			[
				'label'                => esc_html__( 'Dropdown Alignment', 'custom-damena-elementor-plugin' ),
				'type'                 => Controls_Manager::CHOOSE,
				'default'              => 'right',
				'options'              => [
					'left'   => [
						'title' => esc_html__( 'Left', 'custom-damena-elementor-plugin' ),
						'icon'  => 'eicon-h-align-left',
					],
					'center' => [
						'title' => esc_html__( 'Center', 'custom-damena-elementor-plugin' ),
						'icon'  => 'eicon-h-align-center',
					],
					'right'  => [
						'title' => esc_html__( 'Right', 'custom-damena-elementor-plugin' ),
						'icon'  => 'eicon-h-align-right',
					],
				],
				'selectors_dictionary' => [
					'left'   => 'left: 0; right: auto; --damena-auth-menu-tx: 0;',
					'center' => 'left: 50%; right: auto; --damena-auth-menu-tx: -50%;',
					'right'  => 'right: 0; left: auto; --damena-auth-menu-tx: 0;',
				],
				'selectors'            => [
					'{{WRAPPER}} .damena-auth-bar__menu' => '{{VALUE}}',
				],
			]
		);

		$this->add_responsive_control(
			'menu_offset',
			[
				'label'      => esc_html__( 'Top Offset', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem' ],
				'range'      => [
					'px' => [ 'min' => 0, 'max' => 48, 'step' => 1 ],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 8,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-auth-bar__menu' => 'top: calc(100% + {{SIZE}}{{UNIT}});',
				],
			]
		);

		$this->add_responsive_control(
			'menu_min_width',
			[
				'label'      => esc_html__( 'Minimum Width', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem' ],
				'range'      => [
					'px' => [ 'min' => 120, 'max' => 420, 'step' => 4 ],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 200,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-auth-bar__menu' => 'min-width: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'menu_padding',
			[
				'label'      => esc_html__( 'Panel Padding', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', 'rem' ],
				'default'    => [
					'top'      => '8',
					'right'    => '0',
					'bottom'   => '8',
					'left'     => '0',
					'unit'     => 'px',
					'isLinked' => false,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-auth-bar__menu' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'menu_bg',
			[
				'label'     => esc_html__( 'Menu Background', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#FFFFFF',
				'separator' => 'before',
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar__menu' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'menu_border',
			[
				'label'     => esc_html__( 'Menu Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#D8CDB6',
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar__menu' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'menu_border_width',
			[
				'label'       => esc_html__( 'Menu Border Width', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::DIMENSIONS,
				'size_units'  => [ 'px', 'em', 'rem' ],
				'placeholder' => '1',
				'selectors'   => [
					'{{WRAPPER}} .damena-auth-bar__menu' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'menu_radius',
			[
				'label'      => esc_html__( 'Menu Radius', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [
					'px' => [ 'min' => 0, 'max' => 60, 'step' => 1 ],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 12,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-auth-bar__menu' => 'border-radius: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'menu_shadow',
				'selector' => '{{WRAPPER}} .damena-auth-bar__menu',
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style: Logged In (Member) Dropdown Items.
	 */
	private function register_style_member_menu_items_controls() {
		$this->start_controls_section(
			'section_style_menu_items',
			[
				'label' => esc_html__( 'Member: Dropdown Items', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'menu_item_typography',
				'selector' => '{{WRAPPER}} .damena-auth-bar__menu-link',
			]
		);

		$this->add_responsive_control(
			'menu_item_align',
			[
				'label'     => esc_html__( 'Text Alignment', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'flex-start',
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
					'{{WRAPPER}} .damena-auth-bar__menu-link' => 'justify-content: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'menu_item_padding',
			[
				'label'      => esc_html__( 'Item Padding', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', 'rem' ],
				'default'    => [
					'top'      => '12',
					'right'    => '16',
					'bottom'   => '12',
					'left'     => '16',
					'unit'     => 'px',
					'isLinked' => false,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-auth-bar__menu-link' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'menu_item_gap',
			[
				'label'      => esc_html__( 'Gap Between Items', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem' ],
				'range'      => [
					'px' => [ 'min' => 0, 'max' => 24, 'step' => 1 ],
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-auth-bar__menu' => 'gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'menu_item_radius',
			[
				'label'      => esc_html__( 'Item Border Radius', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', 'rem' ],
				'selectors'  => [
					'{{WRAPPER}} .damena-auth-bar__menu-link' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->start_controls_tabs( 'tabs_menu_item_style' );

		$this->start_controls_tab(
			'tab_menu_item_normal',
			[
				'label' => esc_html__( 'Normal', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'menu_item_color',
			[
				'label'     => esc_html__( 'Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#34495D',
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar__menu-link' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'menu_item_bg',
			[
				'label'     => esc_html__( 'Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar__menu-link' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_menu_item_hover',
			[
				'label' => esc_html__( 'Hover', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'menu_item_hover_color',
			[
				'label'     => esc_html__( 'Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#10273C',
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar__menu-link:hover, {{WRAPPER}} .damena-auth-bar__menu-link:focus-visible' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'menu_item_hover_bg',
			[
				'label'     => esc_html__( 'Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#EFE7D6',
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar__menu-link:hover, {{WRAPPER}} .damena-auth-bar__menu-link:focus-visible' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_control(
			'menu_item_focus_outline',
			[
				'label'     => esc_html__( 'Item Focus Outline Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#14415F',
				'separator' => 'before',
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar__menu-link:focus-visible' => 'outline-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'menu_divider_width',
			[
				'label'     => esc_html__( 'Item Divider Width', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => [
					'px' => [ 'min' => 0, 'max' => 4, 'step' => 1 ],
				],
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar__menu li + li' => 'border-top-style: solid; border-top-width: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'menu_divider_color',
			[
				'label'      => esc_html__( 'Item Divider Color', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::COLOR,
				'default'    => '#D8CDB6',
				'conditions' => [
					'terms' => [
						[
							'name'     => 'menu_divider_width[size]',
							'operator' => '>',
							'value'    => 0,
						],
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-auth-bar__menu li + li' => 'border-top-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'logout_custom_style',
			[
				'label'     => esc_html__( 'Custom Logout Item Colors', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => '',
				'separator' => 'before',
			]
		);

		$this->add_control(
			'logout_item_color',
			[
				'label'     => esc_html__( 'Logout Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#9D0D11',
				'condition' => [
					'logout_custom_style' => 'yes',
				],
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar__menu-link--logout' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'logout_item_hover_color',
			[
				'label'     => esc_html__( 'Logout Hover Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#9D0D11',
				'condition' => [
					'logout_custom_style' => 'yes',
				],
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar__menu-link--logout:hover, {{WRAPPER}} .damena-auth-bar__menu-link--logout:focus-visible' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'logout_item_hover_bg',
			[
				'label'     => esc_html__( 'Logout Hover Background', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#F5E7E7',
				'condition' => [
					'logout_custom_style' => 'yes',
				],
				'selectors' => [
					'{{WRAPPER}} .damena-auth-bar__menu-link--logout:hover, {{WRAPPER}} .damena-auth-bar__menu-link--logout:focus-visible' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Build the link list for the current visitor.
	 *
	 * @param array $settings Widget settings.
	 * @return array
	 */
	private function get_links( $settings ) {
		$links = array();

		if ( is_user_logged_in() ) {
			if ( 'yes' === ( $settings['show_account'] ?? 'yes' ) ) {
				$links[] = array(
					'label'    => $settings['account_label'] ?: esc_html__( 'My Account', 'custom-damena-elementor-plugin' ),
					'url'      => ( $settings['account_url']['url'] ?? '' ) ?: home_url( '/my-account/' ),
					'target'   => ( $settings['account_url']['is_external'] ?? '' ) ? '_blank' : '',
					'role_key' => 'account',
				);
			}
			if ( 'yes' === ( $settings['show_logout'] ?? 'yes' ) ) {
				$logout_redirect = ( $settings['logout_redirect']['url'] ?? '' ) ?: home_url( '/' );
				$links[]         = array(
					'label'    => $settings['logout_label'] ?: esc_html__( 'Logout', 'custom-damena-elementor-plugin' ),
					'url'      => wp_logout_url( $logout_redirect ),
					'target'   => '',
					'role_key' => 'logout',
				);
			}
		} else {
			if ( 'yes' === ( $settings['show_login'] ?? 'yes' ) ) {
				$links[] = array(
					'label'  => $settings['login_label'] ?: esc_html__( 'Login', 'custom-damena-elementor-plugin' ),
					'url'    => ( $settings['login_url']['url'] ?? '' ) ?: home_url( '/login/' ),
					'target' => ( $settings['login_url']['is_external'] ?? '' ) ? '_blank' : '',
					'style'  => 'primary',
				);
			}
			if ( 'yes' === ( $settings['show_register'] ?? 'yes' ) ) {
				$links[] = array(
					'label'  => $settings['register_label'] ?: esc_html__( 'Register', 'custom-damena-elementor-plugin' ),
					'url'    => ( $settings['register_url']['url'] ?? '' ) ?: home_url( '/register/' ),
					'target' => ( $settings['register_url']['is_external'] ?? '' ) ? '_blank' : '',
					'style'  => 'secondary',
				);
			}
		}

		return $links;
	}

	/**
	 * Render widget output on the frontend.
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$links    = $this->get_links( $settings );

		if ( empty( $links ) ) {
			return;
		}

		if ( is_user_logged_in() ) {
			$icon = isset( $settings['member_icon'] ) ? $settings['member_icon'] : self::default_icon();
			if ( is_string( $icon ) ) {
				$icon = '' === $icon ? self::default_icon() : [
					'value'   => $icon,
					'library' => 'fa-regular',
				];
			}
			if ( empty( $icon['value'] ) ) {
				$icon = self::default_icon();
			}
			$menu_id     = 'damena-auth-bar-menu-' . $this->get_id();
			$toggle_text = esc_html__( 'Account menu', 'custom-damena-elementor-plugin' );
			?>
			<div class="damena-auth-bar damena-auth-bar--member">
				<button type="button" class="damena-auth-bar__toggle" aria-expanded="false" aria-haspopup="true" aria-controls="<?php echo esc_attr( $menu_id ); ?>">
					<?php \Elementor\Icons_Manager::render_icon( $icon, [ 'aria-hidden' => 'true' ] ); ?>
					<span class="damena-auth-bar__sr"><?php echo esc_html( $toggle_text ); ?></span>
				</button>
				<ul class="damena-auth-bar__menu" id="<?php echo esc_attr( $menu_id ); ?>">
					<?php foreach ( $links as $link ) : ?>
						<li>
							<a class="damena-auth-bar__menu-link damena-auth-bar__menu-link--<?php echo esc_attr( $link['role_key'] ); ?>" href="<?php echo esc_url( $link['url'] ); ?>"<?php echo $link['target'] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $link['label'] ); ?></a>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
			<?php
			return;
		}
		?>
		<div class="damena-auth-bar damena-auth-bar--guest">
			<?php foreach ( $links as $link ) : ?>
				<a class="damena-auth-bar__btn damena-auth-bar__btn--<?php echo esc_attr( $link['style'] ); ?>" href="<?php echo esc_url( $link['url'] ); ?>"<?php echo $link['target'] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $link['label'] ); ?></a>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Editor preview template.
	 *
	 * Renders the state picked under "Editor Preview" with zero inline
	 * styles, so every Content and Style control applies live in the
	 * canvas. The member preview shows the dropdown open so the menu can
	 * be styled directly.
	 */
	protected function content_template() {
		?>
		<# var state = ( 'member' === settings.preview_state ) ? 'member' : 'guest';
		var memberIcon = ( settings.member_icon && settings.member_icon.value ) ? settings.member_icon.value : '<?php echo esc_js( self::DEFAULT_ICON ); ?>'; #>
		<# if ( 'member' === state ) { #>
			<div class="damena-auth-bar damena-auth-bar--member is-open">
				<button type="button" class="damena-auth-bar__toggle" aria-expanded="true" aria-haspopup="true">
					<i class="{{ memberIcon }}" aria-hidden="true"></i>
					<span class="damena-auth-bar__sr"><?php echo esc_html__( 'Account menu', 'custom-damena-elementor-plugin' ); ?></span>
				</button>
				<ul class="damena-auth-bar__menu">
					<# if ( 'yes' === settings.show_account ) { #>
						<li><a class="damena-auth-bar__menu-link damena-auth-bar__menu-link--account" href="{{ ( settings.account_url && settings.account_url.url ) ? settings.account_url.url : '/my-account/' }}">{{{ settings.account_label }}}</a></li>
					<# } #>
					<# if ( 'yes' === settings.show_logout ) { #>
						<li><a class="damena-auth-bar__menu-link damena-auth-bar__menu-link--logout" href="#">{{{ settings.logout_label }}}</a></li>
					<# } #>
				</ul>
			</div>
		<# } else { #>
			<div class="damena-auth-bar damena-auth-bar--guest">
				<# if ( 'yes' === settings.show_login ) { #>
					<a class="damena-auth-bar__btn damena-auth-bar__btn--primary" href="{{ ( settings.login_url && settings.login_url.url ) ? settings.login_url.url : '/login/' }}">{{{ settings.login_label }}}</a>
				<# } #>
				<# if ( 'yes' === settings.show_register ) { #>
					<a class="damena-auth-bar__btn damena-auth-bar__btn--secondary" href="{{ ( settings.register_url && settings.register_url.url ) ? settings.register_url.url : '/register/' }}">{{{ settings.register_label }}}</a>
				<# } #>
			</div>
		<# } #>
		<?php
	}
}
