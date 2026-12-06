<?php
namespace Damena_Elementor_Widgets\Preloader;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Damena Video Preloader
 *
 * Injects a full-screen branded preloader displaying an animated video centered on screen.
 * Ensures the website is fully loaded before smoothly fading out.
 */
class Damena_Preloader {

	/**
	 * Single instance.
	 *
	 * @var Damena_Preloader|null
	 */
	private static $instance = null;

	/**
	 * Track whether preloader markup has already been output.
	 *
	 * @var bool
	 */
	private static $rendered = false;

	/**
	 * Get Instance.
	 *
	 * @return Damena_Preloader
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
		add_action( 'wp_head', [ $this, 'render_head' ], 1 );
		add_action( 'wp_body_open', [ $this, 'render_markup' ], 1 );
		add_action( 'wp_footer', [ $this, 'render_footer_fallback' ], 1 );
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_assets' ] );
		add_filter( 'body_class', [ $this, 'filter_body_class' ] );
	}

	/**
	 * Add damena-preloader-active class to body when preloader is enabled.
	 *
	 * @param array $classes Array of body classes.
	 * @return array
	 */
	public function filter_body_class( $classes ) {
		if ( $this->is_active() ) {
			$classes[] = 'damena-preloader-active';
		}
		return $classes;
	}

	/**
	 * Check if preloader should be active for the current request.
	 *
	 * @return bool
	 */
	public function is_active() {
		if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'DOING_AJAX' ) && DOING_AJAX ) ) {
			return false;
		}

		// Check if Elementor editor/preview mode is active
		if ( defined( 'ELEMENTOR_VERSION' ) && class_exists( '\Elementor\Plugin' ) ) {
			if ( \Elementor\Plugin::$instance->preview && \Elementor\Plugin::$instance->preview->is_preview_mode() ) {
				return false;
			}
			if ( \Elementor\Plugin::$instance->editor && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				return false;
			}
		}

		return \Damena_Elementor_Widgets\Plugin::is_feature_enabled( 'feature_preloader' );
	}

	/**
	 * Get preloader configuration values from plugin settings.
	 *
	 * @return array
	 */
	public function get_config() {
		$settings = get_option( \Damena_Elementor_Widgets\Admin\Damena_Admin_Settings::OPTION_NAME, [] );

		$bg_color      = ! empty( $settings['preloader_bg_color'] ) ? sanitize_hex_color( $settings['preloader_bg_color'] ) : '#ffffff';
		if ( ! $bg_color ) {
			$bg_color = '#ffffff';
		}
		$fade_duration = ! empty( $settings['preloader_fade_duration'] ) ? absint( $settings['preloader_fade_duration'] ) : 800;
		$max_timeout   = ! empty( $settings['preloader_max_timeout'] ) ? absint( $settings['preloader_max_timeout'] ) : 12000;
		$show_once     = ! empty( $settings['preloader_show_once'] );
		$width         = ! empty( $settings['preloader_width'] ) ? absint( $settings['preloader_width'] ) : 360;
		$default_hevc   = site_url( '/wp-content/uploads/2026/10/Logo-Vertical-compressed.mp4' );
		$default_h264   = site_url( '/wp-content/uploads/2026/10/Logo-Vertical-h264.mp4' );

		$video_hevc_url = ! empty( $settings['preloader_video_hevc'] ) ? $settings['preloader_video_hevc'] : $default_hevc;
		$video_h264_url = ! empty( $settings['preloader_video_h264'] ) ? $settings['preloader_video_h264'] : $default_h264;

		return [
			'videoHevcUrl' => esc_url( $video_hevc_url ),
			'videoH264Url' => esc_url( $video_h264_url ),
			'bgColor'      => $bg_color,
			'fadeDuration' => $fade_duration,
			'maxTimeout'   => $max_timeout,
			'showOnce'     => $show_once,
			'width'        => $width,
		];
	}

	/**
	 * Inject critical CSS and preload hints in wp_head (priority 1).
	 */
	public function render_head() {
		if ( ! $this->is_active() ) {
			return;
		}

		$config = $this->get_config();
		?>
		<link rel="preload" href="<?php echo esc_url( $config['videoH264Url'] ); ?>" as="video" type="video/mp4">
		<script id="damena-preloader-head-lock">
			(function() {
				var skip = false;
				<?php if ( ! empty( $config['showOnce'] ) ) : ?>
				try {
					if (window.sessionStorage && sessionStorage.getItem('damena_preloader_seen') === '1') {
						skip = true;
					}
				} catch (e) {}
				<?php endif; ?>
				if (skip) {
					document.documentElement.classList.add('damena-preloader-skip');
				} else {
					document.documentElement.classList.add('damena-preloader-active');
				}
			})();
		</script>
		<style id="damena-preloader-critical-css">
			html.damena-preloader-active,
			html.damena-preloader-active body {
				overflow: hidden !important;
				height: 100% !important;
				background-color: <?php echo esc_attr( $config['bgColor'] ); ?> !important;
				touch-action: none !important;
				overscroll-behavior: none !important;
			}
			html.damena-preloader-skip .damena-preloader {
				display: none !important;
			}
			.damena-preloader {
				position: fixed;
				top: 0;
				right: 0;
				bottom: 0;
				left: 0;
				inset: 0;
				width: 100%;
				width: 100vw;
				width: 100dvw;
				height: 100%;
				height: 100vh;
				height: 100dvh;
				min-height: 100vh;
				min-height: 100dvh;
				min-height: -webkit-fill-available;
				z-index: 9999999;
				display: flex;
				align-items: center;
				justify-content: center;
				background-color: <?php echo esc_attr( $config['bgColor'] ); ?>;
				opacity: 1;
				visibility: visible;
				transition: opacity <?php echo esc_attr( $config['fadeDuration'] ); ?>ms cubic-bezier(0.4, 0, 0.2, 1), visibility <?php echo esc_attr( $config['fadeDuration'] ); ?>ms cubic-bezier(0.4, 0, 0.2, 1);
				pointer-events: auto;
				touch-action: none;
				overscroll-behavior: none;
				margin: 0;
				padding: 0;
				box-sizing: border-box;
			}
			.damena-preloader.damena-preloader--hiding {
				opacity: 0;
				visibility: hidden;
				pointer-events: none;
			}
			.damena-preloader__inner {
				display: flex;
				flex-direction: column;
				align-items: center;
				justify-content: center;
				width: 100%;
				max-width: <?php echo esc_attr( $config['width'] ); ?>px;
				padding: 20px;
				box-sizing: border-box;
			}
			.damena-preloader__video {
				width: 100%;
				height: auto;
				max-height: 80vh;
				max-height: 80dvh;
				object-fit: contain;
				display: block;
				background: transparent;
			}
			.elementor-editor-active .damena-preloader,
			.elementor-editor-preview .damena-preloader {
				display: none !important;
			}
		</style>
		<?php
	}

	/**
	 * Render preloader markup and immediate configuration script in wp_body_open.
	 */
	public function render_markup() {
		if ( self::$rendered || ! $this->is_active() ) {
			return;
		}

		self::$rendered = true;
		$config = $this->get_config();
		?>
		<div id="damena-preloader" class="damena-preloader" role="status" aria-live="polite" aria-label="<?php esc_attr_e( 'Loading page', 'custom-damena-elementor-plugin' ); ?>">
			<div class="damena-preloader__inner">
				<video id="damena-preloader-video" class="damena-preloader__video" autoplay muted playsinline preload="auto">
					<source src="<?php echo esc_url( $config['videoHevcUrl'] ); ?>" type='video/mp4; codecs="hvc1"'>
					<source src="<?php echo esc_url( $config['videoH264Url'] ); ?>" type="video/mp4">
				</video>
			</div>
		</div>
		<script id="damena-preloader-config">
			window.DamenaPreloaderConfig = <?php echo wp_json_encode( $config ); ?>;
			if (typeof window.initDamenaPreloader === 'function') {
				window.initDamenaPreloader();
			}
		</script>
		<?php
	}

	/**
	 * Fallback render in wp_footer if theme does not support wp_body_open.
	 */
	public function render_footer_fallback() {
		if ( ! self::$rendered && $this->is_active() ) {
			$this->render_markup();
		}
	}

	/**
	 * Enqueue client controller script.
	 */
	public function enqueue_assets() {
		if ( ! $this->is_active() ) {
			return;
		}

		wp_enqueue_script(
			'damena-preloader',
			DAMENA_EWE_URL . 'assets/js/damena-preloader.js',
			[],
			DAMENA_EWE_VERSION,
			false
		);

		wp_localize_script(
			'damena-preloader',
			'DamenaPreloaderConfig',
			$this->get_config()
		);
	}
}
