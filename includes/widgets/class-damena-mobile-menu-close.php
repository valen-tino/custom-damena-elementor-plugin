<?php
namespace Damena_Elementor_Widgets\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

require_once __DIR__ . '/trait-damena-mobile-menu-button.php';

/**
 * Damena Mobile Menu Close Button Widget.
 *
 * Standalone native <button> trigger (default Font Awesome Cross icon) meant
 * to be placed anywhere inside the mobile menu Elementor template
 * ([elementor-template id="584"]) to dismiss the active drawer reliably on
 * mobile touch devices and desktop browsers.
 */
class Damena_Mobile_Menu_Close extends Widget_Base {

	use Damena_Mobile_Menu_Button_Trait;

	/**
	 * Default Font Awesome 5 Cross icon.
	 */
	const DEFAULT_CLOSE_ICON = 'fas fa-times';

	/**
	 * Get widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'damena-mobile-menu-close';
	}

	/**
	 * Get widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Damena Mobile Menu Close', 'custom-damena-elementor-plugin' );
	}

	/**
	 * Get widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-close';
	}

	/**
	 * Get widget categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return [ 'damena-elements' ];
	}

	/**
	 * Get widget keywords.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return [ 'damena', 'mobile', 'menu', 'close', 'cross', 'dismiss', 'drawer' ];
	}

	/**
	 * Get style dependencies.
	 *
	 * @return array
	 */
	public function get_style_depends() {
		return [ 'damena-google-fonts', 'elementor-icons-fa-solid', 'elementor-icons-fa-regular', 'damena-mobile-menu' ];
	}

	/**
	 * Get script dependencies.
	 *
	 * @return array
	 */
	public function get_script_depends() {
		return [ 'jquery', 'damena-mobile-menu' ];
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
			'section_mm_close_button',
			[
				'label' => esc_html__( 'Close Button', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'close_icon',
			[
				'label'   => esc_html__( 'Close Icon', 'custom-damena-elementor-plugin' ),
				'type'    => Controls_Manager::ICONS,
				'default' => [
					'value'   => self::DEFAULT_CLOSE_ICON,
					'library' => 'fa-solid',
				],
			]
		);

		$this->add_control(
			'close_label',
			[
				'label'       => esc_html__( 'Button Text (Optional)', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => esc_html__( 'Close', 'custom-damena-elementor-plugin' ),
				'dynamic'     => [ 'active' => true ],
			]
		);

		$this->add_control(
			'close_aria_label',
			[
				'label'   => esc_html__( 'Accessible Label', 'custom-damena-elementor-plugin' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Close mobile menu', 'custom-damena-elementor-plugin' ),
				'dynamic' => [ 'active' => true ],
			]
		);

		$this->add_control(
			'target_menu_id',
			[
				'label'       => esc_html__( 'Target Menu Identifier', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'mobile-menu',
				'description' => esc_html__( 'Matches the Menu Identifier on Damena Mobile Menu. Leave blank to close whichever mobile menu is open.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->register_menu_button_align_control(
			'close_btn_align',
			'{{WRAPPER}} .damena-mm-close-wrap'
		);

		$this->end_controls_section();
	}

	/**
	 * Register Style Controls.
	 */
	protected function register_style_controls() {
		$this->register_menu_button_style_section(
			'close_btn',
			esc_html__( 'Close Button', 'custom-damena-elementor-plugin' ),
			'{{WRAPPER}} .damena-mm-close-btn'
		);
	}

	/**
	 * Render widget output on the frontend.
	 */
	protected function render() {
		$settings   = $this->get_settings_for_display();
		$target_id  = ! empty( $settings['target_menu_id'] ) ? sanitize_html_class( $settings['target_menu_id'] ) : '';
		$label      = isset( $settings['close_label'] ) ? trim( (string) $settings['close_label'] ) : '';
		$aria_label = ! empty( $settings['close_aria_label'] ) ? $settings['close_aria_label'] : esc_html__( 'Close mobile menu', 'custom-damena-elementor-plugin' );
		$icon       = $this->normalize_menu_icon( $settings['close_icon'] ?? null, self::DEFAULT_CLOSE_ICON );
		?>
		<div class="damena-mm-close-wrap">
			<button type="button"
			        class="damena-mm-btn damena-mm-close-btn"
			        data-damena-mm-close="<?php echo esc_attr( $target_id ); ?>"
			        aria-label="<?php echo esc_attr( $aria_label ); ?>">
				<?php $this->render_menu_button_inner( $icon, $label ); ?>
			</button>
		</div>
		<?php
	}

	/**
	 * Render live Elementor editor preview template.
	 */
	protected function content_template() {
		?>
		<#
		var iconHTML  = elementor.helpers.renderIcon( view, settings.close_icon, { 'aria-hidden': true }, 'i', 'object' );
		var label     = settings.close_label || '';
		var ariaLabel = settings.close_aria_label || 'Close mobile menu';
		var targetId  = settings.target_menu_id || '';
		#>
		<div class="damena-mm-close-wrap">
			<button type="button"
			        class="damena-mm-btn damena-mm-close-btn"
			        data-damena-mm-close="{{ targetId }}"
			        aria-label="{{ ariaLabel }}">
				<span class="damena-mm-btn__icon" aria-hidden="true">
					<# if ( iconHTML && iconHTML.rendered ) { #>
						{{{ iconHTML.value }}}
					<# } else { #>
						<i class="<?php echo esc_attr( self::DEFAULT_CLOSE_ICON ); ?>" aria-hidden="true"></i>
					<# } #>
				</span>
				<# if ( label ) { #>
					<span class="damena-mm-btn__label">{{{ label }}}</span>
				<# } #>
			</button>
		</div>
		<?php
	}
}
