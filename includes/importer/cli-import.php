<?php
/**
 * CLI Runner for Damena Fish Products Batch Importer
 *
 * Usage:
 *   php cli-import.php [--dry-run] [--update-only] [--preserve-published] [--csv=/path/to/custom.csv]
 */

// Attempt to locate and load wp-load.php
$wp_load_candidates = [
	dirname( __DIR__, 4 ) . '/wp-load.php', // wp-content/plugins/custom-damena-elementor-plugin/includes/importer/ -> WordPress root
	dirname( __DIR__, 3 ) . '/wp-load.php',
	'/Users/valentinojehaut/Local Sites/staging-damena-compro-site/app/public/wp-load.php',
];

$wp_loaded = false;
foreach ( $wp_load_candidates as $candidate ) {
	if ( file_exists( $candidate ) ) {
		// Suppress die on DB connection error during require
		try {
			require_once $candidate;
			$wp_loaded = true;
			break;
		} catch ( \Throwable $e ) {
			echo "\033[31m[ERROR]\033[0m Failed loading WordPress: " . $e->getMessage() . "\n";
		}
	}
}

if ( ! $wp_loaded || ! defined( 'ABSPATH' ) ) {
	echo "\033[31m[ERROR]\033[0m Could not locate or initialize wp-load.php. Please ensure your Local WordPress site is started in Local by Flywheel.\n";
	exit( 1 );
}

global $wpdb;
if ( isset( $wpdb ) && ! empty( $wpdb->last_error ) ) {
	echo "\033[31m[ERROR]\033[0m Database connection error: " . $wpdb->last_error . "\n";
	echo "\033[33m[TIP]\033[0m If using Local by Flywheel, please click 'Start site' in the Local application before running the CLI script, or run the import directly from WordPress Admin > Fish Products > Batch Importer.\n";
	exit( 1 );
}

if ( ! defined( 'DAMENA_EWE_PATH' ) ) {
	define( 'DAMENA_EWE_PATH', dirname( __DIR__, 2 ) . '/' );
}

require_once __DIR__ . '/class-damena-fish-importer.php';

// Parse CLI options (diff-only updates apply to both publish & draft by default)
$options              = getopt( '', [ 'dry-run', 'update-only', 'preserve-published', 'overwrite-published', 'csv::' ] );
$dry_run              = isset( $options['dry-run'] );
$update_existing_only = isset( $options['update-only'] );
$preserve_published   = isset( $options['preserve-published'] ) && ! isset( $options['overwrite-published'] );
$csv_path             = isset( $options['csv'] ) ? $options['csv'] : null;

echo "\033[34m=====================================================\033[0m\n";
echo "\033[1;36m  DAMENA SEAFOOD — BATCH FISH PRODUCT IMPORTER CLI  \033[0m\n";
echo "\033[34m=====================================================\033[0m\n";

if ( $dry_run ) {
	echo "\033[33m[MODE] Dry Run enabled (simulating changes only)\033[0m\n";
} else {
	echo "\033[32m[MODE] Production Run (updating database & media)\033[0m\n";
}

$importer = new \Damena_Elementor_Widgets\Importer\Damena_Fish_Importer();
$result   = $importer->run_import(
	$csv_path,
	$dry_run,
	[
		'update_existing_only' => $update_existing_only,
		'preserve_published'   => $preserve_published,
	]
);

echo "\n\033[1;37mExecution Log:\033[0m\n";
foreach ( $result['logs'] as $log ) {
	$color = "\033[0m";
	if ( $log['type'] === 'success' ) {
		$color = "\033[32m";
	} elseif ( $log['type'] === 'error' ) {
		$color = "\033[31m";
	} elseif ( $log['type'] === 'warning' ) {
		$color = "\033[33m";
	} elseif ( $log['type'] === 'info' ) {
		$color = "\033[34m";
	}
	echo "  [{$log['time']}] {$color}{$log['message']}\033[0m\n";
}

echo "\n\033[34m=====================================================\033[0m\n";
if ( $result['success'] ) {
	echo "\033[1;32mSUCCESS: Processed {$result['count']} products.\033[0m\n";
	exit( 0 );
} else {
	echo "\033[1;31mFAILED: Check logs for errors.\033[0m\n";
	exit( 1 );
}
