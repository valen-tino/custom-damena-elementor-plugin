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
		add_filter( 'script_loader_tag', [ $this, 'filter_script_loader_tag' ], 10, 2 );
	}

	/**
	 * Ensure damena-preloader.js always loads with defer on WordPress < 6.3.
	 *
	 * @param string $tag    Script HTML tag.
	 * @param string $handle Script handle.
	 * @return string
	 */
	public function filter_script_loader_tag( $tag, $handle ) {
		if ( 'damena-preloader' !== $handle ) {
			return $tag;
		}
		if ( false !== stripos( $tag, ' defer' ) || false !== stripos( $tag, ' async' ) ) {
			return $tag;
		}
		return str_replace( ' src=', ' defer src=', $tag );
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
		$defaults = \Damena_Elementor_Widgets\Admin\Damena_Admin_Settings::get_default_features();
		$settings = get_option( \Damena_Elementor_Widgets\Admin\Damena_Admin_Settings::OPTION_NAME, [] );
		if ( ! is_array( $settings ) ) {
			$settings = [];
		}

		$bg_color = ! empty( $settings['preloader_bg_color'] ) ? sanitize_hex_color( $settings['preloader_bg_color'] ) : '';
		if ( ! $bg_color ) {
			$bg_color = $defaults['preloader_bg_color'];
		}

		$fade_duration = ( isset( $settings['preloader_fade_duration'] ) && '' !== $settings['preloader_fade_duration'] )
			? min( 1500, max( 100, absint( $settings['preloader_fade_duration'] ) ) )
			: (int) $defaults['preloader_fade_duration'];

		$min_duration = ( isset( $settings['preloader_min_duration'] ) && '' !== $settings['preloader_min_duration'] )
			? min( 5000, absint( $settings['preloader_min_duration'] ) )
			: (int) $defaults['preloader_min_duration'];

		$max_timeout = ( isset( $settings['preloader_max_timeout'] ) && '' !== $settings['preloader_max_timeout'] )
			? min( 15000, max( 500, absint( $settings['preloader_max_timeout'] ) ) )
			: (int) $defaults['preloader_max_timeout'];

		$show_once = array_key_exists( 'preloader_show_once', $settings )
			? ! empty( $settings['preloader_show_once'] )
			: (bool) $defaults['preloader_show_once'];

		$width = ( isset( $settings['preloader_width'] ) && '' !== $settings['preloader_width'] )
			? min( 800, max( 160, absint( $settings['preloader_width'] ) ) )
			: (int) $defaults['preloader_width'];

		$wait_mode = ( isset( $settings['preloader_wait_mode'] ) && in_array( $settings['preloader_wait_mode'], [ 'page_load', 'video_end' ], true ) )
			? $settings['preloader_wait_mode']
			: $defaults['preloader_wait_mode'];

		$default_hevc   = site_url( '/wp-content/uploads/2026/10/Logo-Vertical-compressed.mp4' );
		$default_h264   = site_url( '/wp-content/uploads/2026/10/Logo-Vertical-h264.mp4' );
		$video_hevc_url = ! empty( $settings['preloader_video_hevc'] ) ? $settings['preloader_video_hevc'] : $default_hevc;
		$video_h264_url = ! empty( $settings['preloader_video_h264'] ) ? $settings['preloader_video_h264'] : $default_h264;

		return [
			'videoHevcUrl' => esc_url_raw( $video_hevc_url, [ 'http', 'https' ] ),
			'videoH264Url' => esc_url_raw( $video_h264_url, [ 'http', 'https' ] ),
			'bgColor'      => $bg_color,
			'fadeDuration' => $fade_duration,
			'minDuration'  => $min_duration,
			'maxTimeout'   => $max_timeout,
			'waitMode'     => $wait_mode,
			'showOnce'     => $show_once,
			'width'        => $width,
		];
	}

	/**
	 * Inject critical CSS and synchronous skip lock in wp_head (priority 1).
	 */
	public function render_head() {
		if ( ! $this->is_active() ) {
			return;
		}

		$config = $this->get_config();
		?>
		<script id="damena-preloader-head-lock">
			(function() {
				var skip = false;
				if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
					skip = true;
				}
				<?php if ( ! empty( $config['showOnce'] ) ) : ?>
				if (!skip) {
					try {
						if (window.sessionStorage && sessionStorage.getItem('damena_preloader_seen') === '1') {
							skip = true;
						}
					} catch (e) {}
				}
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
			@media (prefers-reduced-motion: reduce) {
				.damena-preloader {
					display: none !important;
				}
			}
			.elementor-editor-active .damena-preloader,
			.elementor-editor-preview .damena-preloader {
				display: none !important;
			}
		</style>
		<?php
	}

	/**
	 * Render preloader markup and single configuration script in wp_body_open.
	 */
	public function render_markup() {
		if ( self::$rendered || ! $this->is_active() ) {
			return;
		}

		self::$rendered = true;
		$config         = $this->get_config();
		?>
		<div id="damena-preloader" class="damena-preloader" role="status" aria-live="polite" aria-label="<?php esc_attr_e( 'Loading page', 'custom-damena-elementor-plugin' ); ?>">
			<div class="damena-preloader__inner">
				<video id="damena-preloader-video" class="damena-preloader__video" width="<?php echo esc_attr( $config['width'] ); ?>" height="<?php echo esc_attr( $config['width'] ); ?>" autoplay muted playsinline preload="auto">
					<?php if ( ! empty( $config['videoHevcUrl'] ) ) : ?>
						<source src="<?php echo esc_url( $config['videoHevcUrl'] ); ?>" type='video/mp4; codecs="hvc1"'>
					<?php endif; ?>
					<?php if ( ! empty( $config['videoH264Url'] ) ) : ?>
						<source src="<?php echo esc_url( $config['videoH264Url'] ); ?>" type="video/mp4">
					<?php endif; ?>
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
	 * Enqueue deferred client controller script with mtime cache-busting.
	 */
	public function enqueue_assets() {
		if ( ! $this->is_active() ) {
			return;
		}

		$script_path = DAMENA_EWE_PATH . 'assets/js/damena-preloader.js';
		$version     = file_exists( $script_path )
			? DAMENA_EWE_VERSION . '.' . (string) filemtime( $script_path )
			: DAMENA_EWE_VERSION;

		if ( version_compare( get_bloginfo( 'version' ), '6.3', '>=' ) ) {
			$args = [
				'strategy'  => 'defer',
				'in_footer' => true,
			];
		} else {
			$args = true;
		}

		wp_enqueue_script(
			'damena-preloader',
			DAMENA_EWE_URL . 'assets/js/damena-preloader.js',
			[],
			$version,
			$args
		);
	}
}
