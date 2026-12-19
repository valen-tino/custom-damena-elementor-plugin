<?php
namespace Damena_Elementor_Widgets\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

require_once __DIR__ . '/trait-damena-mobile-menu-button.php';

/**
 * Damena Mobile Menu Widget (Open Trigger + Drawer Container).
 *
 * Renders a native touch-safe <button> trigger (default Font Awesome Bars icon)
 * and a native Top-Layer <dialog> drawer displaying an Elementor template
 * shortcode (default [elementor-template id="584"]). Pairs with the standalone
 * Damena Mobile Menu Close widget placed inside the template.
 */
class Damena_Mobile_Menu extends Widget_Base {

	use Damena_Mobile_Menu_Button_Trait;

	/**
	 * Default Font Awesome 5 Bars icon.
	 */
	const DEFAULT_OPEN_ICON = 'fas fa-bars';

	/**
	 * Get widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'damena-mobile-menu';
	}

	/**
	 * Get widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Damena Mobile Menu', 'custom-damena-elementor-plugin' );
	}

	/**
	 * Get widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-menu-bar';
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
		return [ 'damena', 'mobile', 'menu', 'drawer', 'popup', 'hamburger', 'bars', 'nav', 'template' ];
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
			'section_mm_open_button',
			[
				'label' => esc_html__( 'Open Button', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'open_icon',
			[
				'label'   => esc_html__( 'Open Icon', 'custom-damena-elementor-plugin' ),
				'type'    => Controls_Manager::ICONS,
				'default' => [
					'value'   => self::DEFAULT_OPEN_ICON,
					'library' => 'fa-solid',
				],
			]
		);

		$this->add_control(
			'open_label',
			[
				'label'       => esc_html__( 'Button Text (Optional)', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => esc_html__( 'Menu', 'custom-damena-elementor-plugin' ),
				'dynamic'     => [ 'active' => true ],
			]
		);

		$this->add_control(
			'open_aria_label',
			[
				'label'   => esc_html__( 'Accessible Label', 'custom-damena-elementor-plugin' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Open mobile menu', 'custom-damena-elementor-plugin' ),
				'dynamic' => [ 'active' => true ],
			]
		);

		$this->register_menu_button_align_control(
			'open_btn_align',
			'{{WRAPPER}} .damena-mm-open-wrap'
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_mm_drawer_content',
			[
				'label' => esc_html__( 'Mobile Menu Template & Drawer', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'menu_id',
			[
				'label'       => esc_html__( 'Menu Identifier', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'mobile-menu',
				'description' => esc_html__( 'Match this ID in the Damena Mobile Menu Close widget placed inside your template.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'template_shortcode',
			[
				'label'       => esc_html__( 'Template Shortcode', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '[elementor-template id="584"]',
				'label_block' => true,
				'dynamic'     => [ 'active' => true ],
				'description' => esc_html__( 'Paste an Elementor template shortcode (default [elementor-template id="584"]) or a numeric template ID.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'drawer_position',
			[
				'label'   => esc_html__( 'Drawer Reveal', 'custom-damena-elementor-plugin' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'right',
				'options' => [
					'right'      => esc_html__( 'Slide from Right', 'custom-damena-elementor-plugin' ),
					'left'       => esc_html__( 'Slide from Left', 'custom-damena-elementor-plugin' ),
					'fullscreen' => esc_html__( 'Fullscreen Fade', 'custom-damena-elementor-plugin' ),
				],
			]
		);

		$this->add_control(
			'drawer_stacking',
			[
				'label'       => esc_html__( 'Drawer Layering', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'top-layer',
				'options'     => [
					'top-layer' => esc_html__( 'Top Layer Modal (Above Sticky Header)', 'custom-damena-elementor-plugin' ),
					'z-index'   => esc_html__( 'Z-Index Overlay (Uses Drawer Z-Index)', 'custom-damena-elementor-plugin' ),
				],
				'description' => esc_html__( 'Top Layer uses native modal rendering so the drawer clears sticky headers (z-index 9990–99990) and the WP Admin Bar (99999).', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'show_builtin_close',
			[
				'label'        => esc_html__( 'Show Built-In Close Button', 'custom-damena-elementor-plugin' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'custom-damena-elementor-plugin' ),
				'label_off'    => esc_html__( 'No', 'custom-damena-elementor-plugin' ),
				'return_value' => 'yes',
				'default'      => 'no',
				'description'  => esc_html__( 'Optional fallback close button inside the drawer header if your template does not include the Damena Mobile Menu Close widget.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'close_on_backdrop',
			[
				'label'        => esc_html__( 'Close on Backdrop Tap', 'custom-damena-elementor-plugin' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'custom-damena-elementor-plugin' ),
				'label_off'    => esc_html__( 'No', 'custom-damena-elementor-plugin' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			]
		);

		$this->add_control(
			'close_on_anchor_click',
			[
				'label'        => esc_html__( 'Close on Same-Page Link Tap', 'custom-damena-elementor-plugin' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'custom-damena-elementor-plugin' ),
				'label_off'    => esc_html__( 'No', 'custom-damena-elementor-plugin' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_mm_preview',
			[
				'label' => esc_html__( 'Editor Preview', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'preview_drawer',
			[
				'label'       => esc_html__( 'Preview State', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'closed',
				'options'     => [
					'closed' => esc_html__( 'Closed (Open Button Only)', 'custom-damena-elementor-plugin' ),
					'open'   => esc_html__( 'Open Drawer (Preview & Style)', 'custom-damena-elementor-plugin' ),
				],
				'description' => esc_html__( 'Editor canvas only: open the drawer in the canvas to inspect template layout and styling.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Register Style Controls.
	 */
	protected function register_style_controls() {
		$this->register_menu_button_style_section(
			'open_btn',
			esc_html__( 'Open Button', 'custom-damena-elementor-plugin' ),
			'{{WRAPPER}} .damena-mm-open-btn'
		);

		$this->start_controls_section(
			'section_style_mm_drawer',
			[
				'label' => esc_html__( 'Menu Drawer & Backdrop', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'drawer_width',
			[
				'label'          => esc_html__( 'Drawer Width', 'custom-damena-elementor-plugin' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => [ 'px', 'vw', '%' ],
				'range'          => [
					'px' => [
						'min'  => 240,
						'max'  => 720,
						'step' => 4,
					],
					'%'  => [
						'min' => 40,
						'max' => 100,
					],
					'vw' => [
						'min' => 40,
						'max' => 100,
					],
				],
				'default'        => [
					'unit' => 'px',
					'size' => 380,
				],
				'mobile_default' => [
					'unit' => '%',
					'size' => 100,
				],
				'selectors'      => [
					'{{WRAPPER}} .damena-mm-dialog, .damena-mm-dialog-{{ID}}' => '--damena-mm-drawer-width: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'drawer_z_index',
			[
				'label'       => esc_html__( 'Drawer Z-Index', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 1,
				'max'         => 999999,
				'default'     => 100000,
				'description' => esc_html__( 'Used when Drawer Layering is Z-Index Overlay. Must exceed .elementor-location-header (99990) and #wpadminbar (99999), while staying below the preloader (9999999).', 'custom-damena-elementor-plugin' ),
				'selectors'   => [
					'{{WRAPPER}} .damena-mm-dialog, .damena-mm-dialog-{{ID}}' => '--damena-mm-z-index: {{VALUE}}; z-index: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'drawer_bg_color',
			[
				'label'     => esc_html__( 'Drawer Background', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#fbf8f1',
				'selectors' => [
					'{{WRAPPER}} .damena-mm-dialog, .damena-mm-dialog-{{ID}}' => '--damena-mm-drawer-bg: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'drawer_padding',
			[
				'label'      => esc_html__( 'Drawer Padding', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', 'rem' ],
				'default'    => [
					'top'      => '0',
					'right'    => '0',
					'bottom'   => '0',
					'left'     => '0',
					'unit'     => 'px',
					'isLinked' => true,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-mm-dialog, .damena-mm-dialog-{{ID}}' => '--damena-mm-drawer-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'backdrop_color',
			[
				'label'     => esc_html__( 'Backdrop Overlay Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(16, 39, 60, 0.52)',
				'selectors' => [
					'{{WRAPPER}} .damena-mm-dialog, .damena-mm-dialog-{{ID}}' => '--damena-mm-backdrop: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'drawer_box_shadow',
				'selector' => '{{WRAPPER}} .damena-mm-dialog .damena-mm-panel, .damena-mm-dialog-{{ID}} .damena-mm-panel',
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Render the Elementor template shortcode with Elementor Free, Popup document,
	 * smart-quote normalization, CSS enqueue, and recursion guard support.
	 *
	 * @param string $shortcode    Raw shortcode or numeric template ID.
	 * @param bool   $is_edit_mode Whether rendering inside the Elementor editor.
	 * @return array{ html: string, status: string }
	 */
	protected function render_menu_template_content( $shortcode, $is_edit_mode ) {
		$shortcode = trim( (string) $shortcode );
		if ( '' === $shortcode ) {
			return [
				'html'   => '',
				'status' => 'empty-shortcode',
			];
		}

		$shortcode = html_entity_decode( $shortcode, ENT_QUOTES, 'UTF-8' );
		$shortcode = str_replace(
			[ "\xe2\x80\x9c", "\xe2\x80\x9d", "\xe2\x80\x98", "\xe2\x80\x99", "\xe2\x80\xb3", "\xe2\x80\xb2" ],
			[ '"', '"', "'", "'", '"', "'" ],
			$shortcode
		);

		$template_id = 0;
		if ( ctype_digit( $shortcode ) ) {
			$template_id = (int) $shortcode;
		} elseif ( preg_match( '/\[elementor-template\s+[^\]]*id=["\']?(\d+)["\']?[^\]]*\]/i', $shortcode, $matches ) ) {
			$template_id = (int) $matches[1];
		}

		if ( $template_id > 0 && (int) get_the_ID() === $template_id ) {
			return [
				'html'   => $is_edit_mode ? '<div class="damena-mm-editor-notice">' . esc_html__( 'Template preview skipped inside itself to prevent recursion.', 'custom-damena-elementor-plugin' ) . '</div>' : '',
				'status' => 'recursion',
			];
		}

		$status = 'rendered';
		if ( $template_id > 0 ) {
			$post_obj = get_post( $template_id );
			if ( ! $post_obj ) {
				$status = 'missing';
			} elseif ( 'publish' !== $post_obj->post_status && ! $is_edit_mode ) {
				$status = 'unpublished';
			}

			if ( class_exists( '\Elementor\Core\Files\CSS\Post' ) ) {
				\Elementor\Core\Files\CSS\Post::create( $template_id )->enqueue();
			}
		}

		$rendered = '';
		if ( ! ctype_digit( $shortcode ) ) {
			$rendered = do_shortcode( $shortcode );
			if ( trim( (string) $rendered ) === $shortcode ) {
				$rendered = '';
			}
		}

		if ( '' === trim( (string) $rendered ) && $template_id > 0 && class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->frontend ) ) {
			$rendered = \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $template_id, true );
		}

		if ( '' === trim( (string) $rendered ) && $template_id > 0 && 'missing' !== $status && 'unpublished' !== $status && class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->documents ) ) {
			$document = \Elementor\Plugin::$instance->documents->get( $template_id );
			if ( $document && method_exists( $document, 'get_elements_data' ) ) {
				$elements_data = $document->get_elements_data();
				if ( ! empty( $elements_data ) ) {
					\Elementor\Plugin::$instance->documents->switch_to_document( $document );
					try {
						ob_start();
						$document->print_elements_with_wrapper( $elements_data );
						$rendered = ob_get_clean();
					} finally {
						\Elementor\Plugin::$instance->documents->restore_document();
					}
					if ( '' !== trim( (string) $rendered ) ) {
						$status = 'rendered-fallback';
					}
				}
			}
		}

		if ( '' === trim( (string) $rendered ) ) {
			if ( 'rendered' === $status ) {
				$status = 'empty';
			}
			if ( $is_edit_mode ) {
				$rendered = '<div class="damena-mm-editor-notice">' . esc_html(
					sprintf(
						/* translators: %s: template shortcode string */
						__( 'Mobile menu template content (%s) will render here on the site.', 'custom-damena-elementor-plugin' ),
						$shortcode
					)
				) . '</div>';
			}
		}

		if ( '' !== trim( (string) $rendered ) ) {
			$rendered = $this->neutralize_embedded_template_markup( (string) $rendered );
		}

		return [
			'html'   => (string) $rendered,
			'status' => $status,
		];
	}

	/**
	 * Neutralize Elementor Popup, Header location, and Sticky hooks when a template is embedded inline.
	 *
	 * - PRO Elements / Elementor Pro initializes `[data-elementor-type="popup"]` elements on load
	 *   and detaches them out of `.damena-mm-template-content` into `#elementor-popup-modal-{id}`.
	 * - Embedded Header templates carrying `elementor-location-header` match global header z-index
	 *   and scrolled-background rules (`damena-sticky-header.css`, `damena-auth-bar.css`).
	 * - Elementor `sticky` settings inside `<dialog>` pin containers with `position: fixed` and stale
	 *   pixel widths inside `.damena-mm-panel`, while cloning `.elementor-sticky__spacer` duplicates.
	 *
	 * `.elementor`, `.elementor-{id}`, and `.sticky-menu` remain intact so template CSS still applies.
	 *
	 * @param string $html Rendered template HTML.
	 * @return string
	 */
	private function neutralize_embedded_template_markup( string $html ): string {
		if ( '' === $html ) {
			return $html;
		}

		if ( false !== stripos( $html, 'popup' ) ) {
			$updated_type = preg_replace(
				'/(<[a-z][a-z0-9:-]*\b[^>]*?\bdata-elementor-type\s*=\s*)(["\'])popup\2/i',
				'$1$2section$2',
				$html
			);
			if ( is_string( $updated_type ) ) {
				$html = $updated_type;
			}
		}

		if ( false !== strpos( $html, 'elementor-location-popup' ) || false !== strpos( $html, 'elementor-location-header' ) ) {
			$updated_classes = preg_replace_callback(
				'/(<[a-z][a-z0-9:-]*\b[^>]*?\bclass\s*=\s*)(["\'])([^"\']*)\2/i',
				static function ( array $matches ): string {
					$classes = preg_split( '/\s+/', trim( $matches[3] ) );
					if ( ! is_array( $classes ) ) {
						return $matches[0];
					}
					$has_popup  = in_array( 'elementor-location-popup', $classes, true );
					$has_header = in_array( 'elementor-location-header', $classes, true );
					if ( ! $has_popup && ! $has_header ) {
						return $matches[0];
					}
					$classes = array_map(
						static function ( string $cls ): string {
							if ( 'elementor-location-popup' === $cls ) {
								return 'damena-mm-popup-body';
							}
							if ( 'elementor-location-header' === $cls ) {
								return 'damena-mm-header-body';
							}
							return $cls;
						},
						$classes
					);
					return $matches[1] . $matches[2] . implode( ' ', $classes ) . $matches[2];
				},
				$html
			);
			if ( is_string( $updated_classes ) ) {
				$html = $updated_classes;
			}
		}

		if ( false !== stripos( $html, 'sticky' ) && false !== stripos( $html, 'data-settings' ) ) {
			$sticky_keys = [
				'sticky',
				'sticky_on',
				'sticky_offset',
				'sticky_effects_offset',
				'sticky_anchor_link_offset',
				'sticky_parent',
			];
			$updated_settings = preg_replace_callback(
				'/(<[a-z][a-z0-9:-]*\b[^>]*?\bdata-settings\s*=\s*)(?:"([^"]*)"|\'([^\']*)\')/is',
				static function ( array $matches ) use ( $sticky_keys ): string {
					$has_single = isset( $matches[3] ) && '' !== $matches[3];
					$quote      = $has_single ? "'" : '"';
					$raw        = $has_single ? $matches[3] : ( $matches[2] ?? '' );
					if ( '' === $raw || false === stripos( $raw, 'sticky' ) ) {
						return $matches[0];
					}
					$decoded  = html_entity_decode( $raw, ENT_QUOTES, 'UTF-8' );
					$settings = json_decode( $decoded, true );
					if ( ! is_array( $settings ) ) {
						return $matches[0];
					}
					$changed = false;
					foreach ( $sticky_keys as $key ) {
						if ( array_key_exists( $key, $settings ) ) {
							unset( $settings[ $key ] );
							$changed = true;
						}
					}
					if ( ! $changed ) {
						return $matches[0];
					}
					$encoded = empty( $settings ) ? '{}' : wp_json_encode( $settings );
					if ( ! is_string( $encoded ) ) {
						return $matches[0];
					}
					return $matches[1] . $quote . esc_attr( $encoded ) . $quote;
				},
				$html
			);
			if ( is_string( $updated_settings ) ) {
				$html = $updated_settings;
			}
		}

		return $html;
	}

	/**
	 * Render widget output on the frontend and editor canvas.
	 */
	protected function render() {
		$settings       = $this->get_settings_for_display();
		$widget_id      = sanitize_html_class( $this->get_id() );
		$menu_id        = ! empty( $settings['menu_id'] ) ? sanitize_html_class( $settings['menu_id'] ) : 'mobile-menu';
		$dialog_dom_id  = 'damena-mm-dialog-' . $widget_id;
		$shortcode      = ! empty( $settings['template_shortcode'] ) ? $settings['template_shortcode'] : '[elementor-template id="584"]';
		$position       = ! empty( $settings['drawer_position'] ) ? $settings['drawer_position'] : 'right';
		$stacking       = ! empty( $settings['drawer_stacking'] ) ? $settings['drawer_stacking'] : 'top-layer';
		$builtin_close  = 'yes' === ( $settings['show_builtin_close'] ?? 'no' );
		$close_backdrop = 'yes' === ( $settings['close_on_backdrop'] ?? 'yes' );
		$close_anchor   = 'yes' === ( $settings['close_on_anchor_click'] ?? 'yes' );
		$open_label     = isset( $settings['open_label'] ) ? trim( (string) $settings['open_label'] ) : '';
		$aria_label     = ! empty( $settings['open_aria_label'] ) ? $settings['open_aria_label'] : esc_html__( 'Open mobile menu', 'custom-damena-elementor-plugin' );
		$open_icon      = $this->normalize_menu_icon( $settings['open_icon'] ?? null, self::DEFAULT_OPEN_ICON );

		$is_edit_mode = class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode();
		$is_preview_open = $is_edit_mode && 'open' === ( $settings['preview_drawer'] ?? 'closed' );

		$template_result = $this->render_menu_template_content( $shortcode, $is_edit_mode );
		?>
		<div class="damena-mm-open-wrap"
		     data-damena-mm-widget="<?php echo esc_attr( $widget_id ); ?>"
		     data-menu-id="<?php echo esc_attr( $menu_id ); ?>">
			<button type="button"
			        class="damena-mm-btn damena-mm-open-btn"
			        data-damena-mm-open="<?php echo esc_attr( $menu_id ); ?>"
			        aria-haspopup="dialog"
			        aria-expanded="<?php echo $is_preview_open ? 'true' : 'false'; ?>"
			        aria-controls="<?php echo esc_attr( $dialog_dom_id ); ?>"
			        aria-label="<?php echo esc_attr( $aria_label ); ?>">
				<?php $this->render_menu_button_inner( $open_icon, $open_label ); ?>
			</button>

			<dialog class="damena-mm-dialog damena-mm-dialog-<?php echo esc_attr( $widget_id ); ?><?php echo $is_preview_open ? ' is-open is-editor-preview' : ''; ?>"
			        id="<?php echo esc_attr( $dialog_dom_id ); ?>"
			        data-dialog-uid="<?php echo esc_attr( $widget_id ); ?>"
			        data-menu-id="<?php echo esc_attr( $menu_id ); ?>"
			        data-position="<?php echo esc_attr( $position ); ?>"
			        data-stacking="<?php echo esc_attr( $stacking ); ?>"
			        data-close-backdrop="<?php echo $close_backdrop ? 'yes' : 'no'; ?>"
			        data-close-anchor="<?php echo $close_anchor ? 'yes' : 'no'; ?>"
			        <?php echo $close_backdrop ? 'closedby="any"' : 'closedby="closerequest"'; ?>
			        <?php echo $is_preview_open ? 'open' : ''; ?>
			        aria-label="<?php echo esc_attr__( 'Mobile menu', 'custom-damena-elementor-plugin' ); ?>">
				<div class="damena-mm-panel">
					<?php if ( $builtin_close ) : ?>
						<div class="damena-mm-builtin-close">
							<button type="button"
							        class="damena-mm-btn damena-mm-close-btn damena-mm-close-btn--builtin"
							        data-damena-mm-close="<?php echo esc_attr( $menu_id ); ?>"
							        aria-label="<?php esc_attr_e( 'Close mobile menu', 'custom-damena-elementor-plugin' ); ?>">
								<span class="damena-mm-btn__icon" aria-hidden="true">
									<?php \Elementor\Icons_Manager::render_icon( [ 'value' => 'fas fa-times', 'library' => 'fa-solid' ], [ 'aria-hidden' => 'true' ] ); ?>
								</span>
							</button>
						</div>
					<?php endif; ?>

					<div class="damena-mm-template-content" data-template-status="<?php echo esc_attr( $template_result['status'] ); ?>">
						<?php echo $template_result['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
				</div>
			</dialog>
		</div>
		<?php
	}
}
