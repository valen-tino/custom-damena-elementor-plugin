<?php
namespace Damena_Elementor_Widgets\Importer;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Damena Fish Products Importer Admin Interface
 *
 * Provides a dedicated WP Admin Dashboard page with one-click batch processing,
 * live execution console, CSV upload, and dry-run simulation.
 */
class Damena_Fish_Importer_Admin {

	/**
	 * Single instance.
	 *
	 * @var Damena_Fish_Importer_Admin|null
	 */
	private static $instance = null;

	/**
	 * Get Instance.
	 *
	 * @return Damena_Fish_Importer_Admin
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
		add_action( 'admin_menu', [ $this, 'register_admin_menus' ] );
		add_action( 'wp_ajax_damena_run_fish_import', [ $this, 'ajax_run_import' ] );
	}

	/**
	 * Register Admin Submenus.
	 */
	public function register_admin_menus() {
		// Attach under Fish Products post type menu
		add_submenu_page(
			'edit.php?post_type=fish-product',
			esc_html__( 'Batch Upload Products', 'custom-damena-elementor-plugin' ),
			esc_html__( 'Batch Importer', 'custom-damena-elementor-plugin' ),
			'manage_options',
			'damena-fish-importer',
			[ $this, 'render_admin_page' ]
		);

		// Also register under Tools for convenience
		add_submenu_page(
			'tools.php',
			esc_html__( 'Damena Fish Importer', 'custom-damena-elementor-plugin' ),
			esc_html__( 'Damena Fish Importer', 'custom-damena-elementor-plugin' ),
			'manage_options',
			'damena-fish-importer',
			[ $this, 'render_admin_page' ]
		);
	}

	/**
	 * Render Admin Dashboard Page.
	 */
	public function render_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'custom-damena-elementor-plugin' ) );
		}

		$current_products_count = wp_count_posts( 'fish-product' );
		$published_count        = isset( $current_products_count->publish ) ? (int) $current_products_count->publish : 0;
		$draft_count            = isset( $current_products_count->draft ) ? (int) $current_products_count->draft : 0;
		$total_products_count   = $published_count + $draft_count;

		$source_terms_count = wp_count_terms( [ 'taxonomy' => 'fish-source', 'hide_empty' => false ] );
		$cut_terms_count    = wp_count_terms( [ 'taxonomy' => 'fish-cut', 'hide_empty' => false ] );
		$type_terms_count   = wp_count_terms( [ 'taxonomy' => 'fish-type', 'hide_empty' => false ] );

		$nonce = wp_create_nonce( 'damena_fish_import_nonce' );
		?>
		<div class="wrap damena-importer-wrap">
			<h1 class="wp-heading-inline">
				<span class="dashicons dashicons-database-import" style="font-size: 28px; width: 28px; height: 28px; vertical-align: middle; margin-right: 8px;"></span>
				<?php esc_html_e( 'Damena Seafood: Batch Product Importer', 'custom-damena-elementor-plugin' ); ?>
			</h1>
			<p class="description">
				<?php esc_html_e( 'One-click batch synchronization of Damena fish products, taxonomy terms (fish-source, fish-cut, fish-type), SCF field keys, and Elementor placeholder image galleries.', 'custom-damena-elementor-plugin' ); ?>
			</p>
			<hr class="wp-header-end">

			<!-- Status Grid -->
			<div class="damena-status-grid">
				<div class="damena-status-card">
					<div class="card-title"><?php esc_html_e( 'Fish Products in DB', 'custom-damena-elementor-plugin' ); ?></div>
					<div class="card-value" id="stat-products-count"><?php echo esc_html( $total_products_count ); ?></div>
					<div class="card-caption" id="stat-products-caption">
						<?php
						echo esc_html(
							sprintf(
								/* translators: 1: published count, 2: draft count */
								__( '%1$d published, %2$d draft', 'custom-damena-elementor-plugin' ),
								$published_count,
								$draft_count
							)
						);
						?>
					</div>
				</div>

				<div class="damena-status-card">
					<div class="card-title"><?php esc_html_e( 'Source Terms', 'custom-damena-elementor-plugin' ); ?></div>
					<div class="card-value"><?php echo esc_html( is_numeric( $source_terms_count ) ? $source_terms_count : 0 ); ?></div>
					<div class="card-caption"><?php esc_html_e( 'Taxonomy: fish-source', 'custom-damena-elementor-plugin' ); ?></div>
				</div>

				<div class="damena-status-card">
					<div class="card-title"><?php esc_html_e( 'Available Cuts', 'custom-damena-elementor-plugin' ); ?></div>
					<div class="card-value"><?php echo esc_html( is_numeric( $cut_terms_count ) ? $cut_terms_count : 0 ); ?></div>
					<div class="card-caption"><?php esc_html_e( 'Taxonomy: fish-cut', 'custom-damena-elementor-plugin' ); ?></div>
				</div>

				<div class="damena-status-card">
					<div class="card-title"><?php esc_html_e( 'Fish Types', 'custom-damena-elementor-plugin' ); ?></div>
					<div class="card-value"><?php echo esc_html( is_numeric( $type_terms_count ) ? $type_terms_count : 0 ); ?></div>
					<div class="card-caption"><?php esc_html_e( 'Taxonomy: fish-type', 'custom-damena-elementor-plugin' ); ?></div>
				</div>
			</div>

			<!-- Control Panel -->
			<div class="damena-control-panel">
				<h2><?php esc_html_e( 'Execute Batch Import', 'custom-damena-elementor-plugin' ); ?></h2>
				<p>
					<?php esc_html_e( 'The importer matches existing products (by verified Post ID, Original Title, Title, or Latin Name) and applies diff-only updates across both published and draft posts — touching only fields and taxonomy terms that actually changed while preserving post statuses, live slugs, and existing images.', 'custom-damena-elementor-plugin' ); ?>
				</p>

				<form id="damena-import-form" enctype="multipart/form-data">
					<input type="hidden" name="action" value="damena_run_fish_import">
					<input type="hidden" name="nonce" value="<?php echo esc_attr( $nonce ); ?>">

					<div class="form-row">
						<label for="custom_csv">
							<strong><?php esc_html_e( 'Upload Custom CSV (Optional):', 'custom-damena-elementor-plugin' ); ?></strong>
						</label>
						<input type="file" name="custom_csv" id="custom_csv" accept=".csv">
						<span class="description"><?php esc_html_e( 'Leave empty to use the bundled audit-revised v2 dataset (56 active fish products: 13 published, 43 draft). Updates only changed fields across both published and draft posts; trash rows are skipped automatically.', 'custom-damena-elementor-plugin' ); ?></span>
					</div>

					<div class="form-actions">
						<button type="button" class="button button-primary button-hero" id="btn-run-import">
							<span class="dashicons dashicons-upload" style="vertical-align: text-top;"></span>
							<?php esc_html_e( 'Run Batch Upload Now', 'custom-damena-elementor-plugin' ); ?>
						</button>

						<button type="button" class="button button-secondary" id="btn-dry-run">
							<span class="dashicons dashicons-visibility" style="vertical-align: text-top;"></span>
							<?php esc_html_e( 'Dry Run (Preview Only)', 'custom-damena-elementor-plugin' ); ?>
						</button>
					</div>
				</form>
			</div>

			<!-- Live Log Console -->
			<div class="damena-console-container">
				<div class="console-header">
					<span><?php esc_html_e( 'Live Execution Console', 'custom-damena-elementor-plugin' ); ?></span>
					<button type="button" class="button button-small" id="btn-clear-console"><?php esc_html_e( 'Clear Console', 'custom-damena-elementor-plugin' ); ?></button>
				</div>
				<pre id="damena-import-console" class="damena-console-output"><?php esc_html_e( '[Ready] Click "Run Batch Upload Now" to start import process...', 'custom-damena-elementor-plugin' ); ?></pre>
			</div>
		</div>

		<style>
			.damena-importer-wrap {
				max-width: 1100px;
				margin-top: 20px;
				font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
			}
			.damena-status-grid {
				display: grid;
				grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
				gap: 16px;
				margin: 20px 0;
			}
			.damena-status-card {
				background: #fff;
				border: 1px solid #ccd0d4;
				border-radius: 6px;
				padding: 16px 20px;
				box-shadow: 0 1px 3px rgba(0,0,0,0.04);
			}
			.damena-status-card .card-title {
				font-size: 12px;
				font-weight: 600;
				color: #50575e;
				text-transform: uppercase;
				letter-spacing: 0.5px;
			}
			.damena-status-card .card-value {
				font-size: 32px;
				font-weight: 700;
				color: #0b1e33;
				margin: 6px 0;
			}
			.damena-status-card .card-caption {
				font-size: 12px;
				color: #787c82;
			}
			.damena-control-panel {
				background: #fff;
				border: 1px solid #ccd0d4;
				border-radius: 6px;
				padding: 24px;
				margin-bottom: 24px;
				box-shadow: 0 1px 3px rgba(0,0,0,0.04);
			}
			.damena-control-panel h2 {
				margin-top: 0;
				font-size: 18px;
			}
			.damena-control-panel .form-row {
				margin: 18px 0;
			}
			.damena-control-panel .form-actions {
				display: flex;
				align-items: center;
				gap: 12px;
				margin-top: 24px;
			}
			.damena-console-container {
				background: #0d1117;
				border-radius: 6px;
				overflow: hidden;
				box-shadow: 0 2px 8px rgba(0,0,0,0.15);
			}
			.damena-console-container .console-header {
				background: #161b22;
				color: #c9d1d9;
				padding: 10px 16px;
				font-size: 14px;
				font-weight: 600;
				display: flex;
				justify-content: space-between;
				align-items: center;
				border-bottom: 1px solid #30363d;
			}
			.damena-console-output {
				color: #58a6ff;
				background: #0d1117;
				padding: 16px;
				margin: 0;
				font-family: ui-monospace, SFMono-Regular, "SF Mono", Menlo, Consolas, "Liberation Mono", monospace;
				font-size: 14px;
				line-height: 1.6;
				min-height: 240px;
				max-height: 480px;
				overflow-y: auto;
				white-space: pre-wrap;
				word-break: break-word;
			}
			.damena-console-output .log-success { color: #3fb950; font-weight: 500; }
			.damena-console-output .log-error { color: #f85149; font-weight: 600; }
			.damena-console-output .log-warning { color: #d29922; }
			.damena-console-output .log-info { color: #58a6ff; }
		</style>

		<script>
		jQuery(document).ready(function($) {
			function appendLog(message, type) {
				var consoleEl = $('#damena-import-console');
				var cls = 'log-' + (type || 'info');
				var line = '<span class="' + cls + '">' + message + '</span>\n';
				consoleEl.append(line);
				consoleEl.scrollTop(consoleEl[0].scrollHeight);
			}

			$('#btn-clear-console').on('click', function() {
				$('#damena-import-console').html('');
			});

			function triggerImport(isDryRun) {
				var btnRun = $('#btn-run-import');
				var btnDry = $('#btn-dry-run');

				btnRun.prop('disabled', true);
				btnDry.prop('disabled', true);

				var formData = new FormData($('#damena-import-form')[0]);
				if (isDryRun) {
					formData.append('dry_run', '1');
				}

				$('#damena-import-console').html('');
				appendLog('[' + (isDryRun ? 'DRY RUN' : 'START') + '] Initiating batch import process...', 'info');

				$.ajax({
					url: ajaxurl,
					type: 'POST',
					data: formData,
					processData: false,
					contentType: false,
					success: function(response) {
						btnRun.prop('disabled', false);
						btnDry.prop('disabled', false);

						if (response.success && response.data) {
							if (response.data.logs && response.data.logs.length) {
								response.data.logs.forEach(function(l) {
									appendLog('[' + l.time + '] ' + l.message, l.type);
								});
							}
							if (!isDryRun && response.data.count) {
								if (typeof response.data.db_total !== 'undefined') {
									$('#stat-products-count').text(response.data.db_total);
									$('#stat-products-caption').text(response.data.db_published + ' published, ' + response.data.db_draft + ' draft');
								} else {
									$('#stat-products-count').text(response.data.count);
								}
								appendLog('--------------------------------------------------', 'info');
								var diffSummary = (typeof response.data.updated_count !== 'undefined')
									? ' — ' + response.data.created_count + ' created, ' + response.data.updated_count + ' updated, ' + response.data.unchanged_count + ' unchanged, ' + (response.data.skipped_count || 0) + ' skipped'
									: '';
								appendLog('COMPLETED: ' + response.data.count + ' products processed (' + (response.data.published_count || 0) + ' published, ' + (response.data.draft_count || 0) + ' draft)' + diffSummary + '.', 'success');
							}
						} else {
							appendLog('Import error: ' + (response.data || 'Unknown server response'), 'error');
						}
					},
					error: function(xhr, status, err) {
						btnRun.prop('disabled', false);
						btnDry.prop('disabled', false);
						appendLog('AJAX execution failed: ' + err, 'error');
					}
				});
			}

			$('#btn-run-import').on('click', function(e) {
				e.preventDefault();
				triggerImport(false);
			});

			$('#btn-dry-run').on('click', function(e) {
				e.preventDefault();
				triggerImport(true);
			});
		});
		</script>
		<?php
	}

	/**
	 * AJAX Handler for Batch Import.
	 */
	public function ajax_run_import() {
		check_ajax_referer( 'damena_fish_import_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( esc_html__( 'Unauthorized user permissions.', 'custom-damena-elementor-plugin' ) );
		}

		$dry_run = ! empty( $_POST['dry_run'] );

		// Check if custom CSV file uploaded
		$custom_csv_path = null;
		if ( ! empty( $_FILES['custom_csv']['tmp_name'] ) ) {
			$uploaded_file = $_FILES['custom_csv']['tmp_name'];
			$custom_csv_path = $uploaded_file;
		}

		require_once DAMENA_EWE_PATH . 'includes/importer/class-damena-fish-importer.php';
		$importer = new Damena_Fish_Importer();
		$result = $importer->run_import( $custom_csv_path, $dry_run );

		if ( $result['success'] ) {
			if ( ! $dry_run ) {
				$counts                    = wp_count_posts( 'fish-product' );
				$result['db_published']    = isset( $counts->publish ) ? (int) $counts->publish : 0;
				$result['db_draft']        = isset( $counts->draft ) ? (int) $counts->draft : 0;
				$result['db_total']        = $result['db_published'] + $result['db_draft'];
			}
			wp_send_json_success( $result );
		} else {
			wp_send_json_error( $result );
		}
	}
}
