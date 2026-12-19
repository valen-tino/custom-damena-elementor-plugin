<?php
namespace Damena_Elementor_Widgets\Importer;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Damena Fish Products Batch Importer
 *
 * Handles parsing, sanitization, taxonomy population, media placeholder attachment,
 * and SCF (Secure Custom Fields) synchronization for Damena fish products.
 */
class Damena_Fish_Importer {

	/**
	 * SCF Field Keys Map (synced with scf-export-2026-12-10.json)
	 */
	const FIELD_KEYS = [
		'latin_name'             => 'field_6acb0c502e630',
		'fish_description'       => 'field_6acb0c672e631',
		'images'                 => 'field_6acb0caeb40f8',
		'origin'                 => 'field_6acb0cff65b71',
		'source'                 => 'field_6acb0d1865b72',
		'harvesting_method'      => 'field_6acb0d3765b73',
		'sustainability'         => 'field_6acb0d4465b74',
		'avaliable_cuts'         => 'field_6acb0d5765b75', // Note SCF key spelling
		'fresh_packing_methods'  => 'field_6acb0d7665b76',
		'frozen_packing_methods' => 'field_6b1b19fe091d5',
		'fresh_shelf_life'       => 'field_6acb0d8a65b77',
		'frozen_shelf_life'      => 'field_6b1b19ec091d3',
		// Know Your Fish (group_6acb1114d63b4)
		'color'                  => 'field_6acb1116e53ea',
		'texture'                => 'field_6acb1137e53eb',
		'flavour'                => 'field_6acb1140e53ec',
		'best_cooking_methods'   => 'field_6acb114ae53ed',
	];

	/**
	 * Deprecated SCF / legacy post meta keys removed in scf-export-2026-12-10.json.
	 */
	const DEPRECATED_META_KEYS = [
		'packing_methods',
		'_packing_methods',
		'shelf_life',
		'_shelf_life',
		'storage',
		'_storage',
	];

	/**
	 * Log messages container.
	 *
	 * @var array
	 */
	private $logs = [];

	/**
	 * Count of non-active (e.g. trash) rows skipped during the most recent parse_csv() call.
	 *
	 * @var int
	 */
	private $skipped_csv_rows = 0;

	/**
	 * Log a message.
	 *
	 * @param string $message
	 * @param string $type
	 */
	public function log( $message, $type = 'info' ) {
		$this->logs[] = [
			'time'    => current_time( 'H:i:s' ),
			'message' => $message,
			'type'    => $type,
		];
	}

	/**
	 * Get logs.
	 *
	 * @return array
	 */
	public function get_logs() {
		return $this->logs;
	}

	/**
	 * Canonical taxonomy term definitions used by both seeding and v2 name-to-slug mapping.
	 *
	 * @return array<string, array<string, array{name: string, description: string}>>
	 */
	private function get_taxonomy_definitions() {
		return [
			'fish-source' => [
				'wild-caught' => [
					'name'        => 'Wild Caught',
					'description' => 'Wild-caught fish sourced using sustainable hook and line methods.',
				],
				'farmed'      => [
					'name'        => 'Farmed',
					'description' => 'Responsibly cultivated fish from broodstock aquaculture without wild juvenile harvest.',
				],
				'pelagic'     => [
					'name'        => 'Pelagic',
					'description' => 'Open-water pelagic fish species inhabiting the upper and mid-water ocean column.',
				],
				'demersal'    => [
					'name'        => 'Demersal',
					'description' => 'Bottom-dwelling demersal fish species inhabiting deep reef and ocean floor habitats.',
				],
			],
			'fish-cut'    => [
				'whole'           => [
					'name'        => 'Whole',
					'description' => 'Whole fish specification (round, gutted, or scaled on request).',
				],
				'whole-round'     => [
					'name'        => 'Whole Round',
					'description' => 'Complete whole round fish.',
				],
				'whole-smoked'    => [
					'name'        => 'Whole Smoked',
					'description' => 'Whole fish prepared and traditionally smoked.',
				],
				'fillet-skin-on'  => [
					'name'        => 'Fillet Skin-On',
					'description' => 'Fillet cut with natural skin on.',
				],
				'fillet-skin-off' => [
					'name'        => 'Fillet Skin-Off',
					'description' => 'Fillet cut with skin cleanly removed.',
				],
				'fillet'          => [
					'name'        => 'Fillet',
					'description' => 'Standard premium cut fillet.',
				],
				'steak'           => [
					'name'        => 'Steak',
					'description' => 'Cross-cut fish steak.',
				],
				'steak-skin-on'   => [
					'name'        => 'Steak Skin-On',
					'description' => 'Cross-cut fish steak with natural skin on.',
				],
				'steak-skin-off'  => [
					'name'        => 'Steak Skin-Off',
					'description' => 'Cross-cut fish steak with skin removed.',
				],
				'loin'            => [
					'name'        => 'Loin',
					'description' => 'Center-cut boneless fish loin.',
				],
				'loin-skin-on'    => [
					'name'        => 'Loin Skin-On',
					'description' => 'Trimmed fish loin with skin on.',
				],
				'loin-skin-off'   => [
					'name'        => 'Loin Skin-Off',
					'description' => 'Trimmed fish loin with skin removed.',
				],
				'loin-co'         => [
					'name'        => 'Loin CO',
					'description' => 'CO-treated sashimi or culinary grade fish loin.',
				],
				'loin-sashimi'    => [
					'name'        => 'Loin Sashimi',
					'description' => 'Sashimi-grade center-cut fish loin.',
				],
				'saku'            => [
					'name'        => 'Saku',
					'description' => 'Precision rectangular sashimi block cut (saku).',
				],
				'chunks'          => [
					'name'        => 'Chunks',
					'description' => 'Portioned meaty fish chunks.',
				],
				'toro'            => [
					'name'        => 'Toro',
					'description' => 'Rich marbled belly cut (toro).',
				],
				'toro-slice'      => [
					'name'        => 'Toro Slice',
					'description' => 'Sliced fatty belly cut (toro slice).',
				],
				'portion'         => [
					'name'        => 'Portion / Potong',
					'description' => 'Commercial portioned or cut-section specifications.',
				],
				'hg'              => [
					'name'        => 'H&G',
					'description' => 'Headed & Gutted whole fish specification.',
				],
				'gg'              => [
					'name'        => 'G&G',
					'description' => 'Gilled & Gutted whole fish specification.',
				],
				'belah'           => [
					'name'        => 'Belah',
					'description' => 'Butterflied split fish cut (belah).',
				],
				'kepala'          => [
					'name'        => 'Kepala',
					'description' => 'Fish head cut (kepala) for soups and curries.',
				],
				'kepala-moncong'  => [
					'name'        => 'Kepala Moncong',
					'description' => 'Elongated emperor fish head cut (kepala moncong).',
				],
				'rahang'          => [
					'name'        => 'Rahang',
					'description' => 'Fish collar cut (rahang).',
				],
				'tetelan'         => [
					'name'        => 'Tetelan',
					'description' => 'Trimmed meat cuts (tetelan).',
				],
				'tulang'          => [
					'name'        => 'Tulang',
					'description' => 'Bone frame cut (tulang) for stocks and grilling.',
				],
				'tulang-iga'      => [
					'name'        => 'Tulang Iga',
					'description' => 'Fish rib cut (tulang iga).',
				],
				'ekor'            => [
					'name'        => 'Ekor',
					'description' => 'Fish tail cut (ekor).',
				],
			],
			'fish-type'   => [
				'snapper'          => [
					'name'        => 'Snapper',
					'description' => 'Lutjanidae and deepwater snapper species.',
				],
				'grouper'          => [
					'name'        => 'Grouper',
					'description' => 'Epinephelinae marine fish species.',
				],
				'sea-bass'         => [
					'name'        => 'Sea Bass / Barramundi',
					'description' => 'Lates calcarifer (Asian Sea Bass / Barramundi).',
				],
				'parrotfish'       => [
					'name'        => 'Parrotfish',
					'description' => 'Scarus rivulatus reef fish species.',
				],
				'tuna'             => [
					'name'        => 'Tuna',
					'description' => 'Skipjack, Yellowfin, and migratory Scombridae tuna species.',
				],
				'mackerel'         => [
					'name'        => 'Mackerel',
					'description' => 'Indian and Spanish coastal pelagic mackerel species.',
				],
				'emperor'          => [
					'name'        => 'Emperor',
					'description' => 'Lethrinidae reef and lagoon emperor fish species.',
				],
				'bream'            => [
					'name'        => 'Bream',
					'description' => 'Large-eye and threadfin coastal bream species.',
				],
				'trout'            => [
					'name'        => 'Trout',
					'description' => 'Coral trout reef grouper species.',
				],
				'salmon'           => [
					'name'        => 'Salmon',
					'description' => 'Cold-water Salmo salar aquaculture species.',
				],
				'sardine'          => [
					'name'        => 'Sardine',
					'description' => 'Bali Strait Sardinella lemuru schooling pelagic species.',
				],
				'barracuda'        => [
					'name'        => 'Barracuda',
					'description' => 'Predatory Sphyraena coastal and reef-edge fish.',
				],
				'trevally'         => [
					'name'        => 'Trevally',
					'description' => 'Carangidae reef and pelagic trevally species.',
				],
				'goatfish'         => [
					'name'        => 'Goatfish',
					'description' => 'Mullidae sandy-reef goatfish and beardfish species.',
				],
				'catfish'          => [
					'name'        => 'Catfish',
					'description' => 'Coastal marine catfish species.',
				],
				'billfish'         => [
					'name'        => 'Billfish',
					'description' => 'Open-ocean marlin and swordfish species.',
				],
				'pomfret'          => [
					'name'        => 'Pomfret',
					'description' => 'Soldierbream and tropical coastal pomfret species.',
				],
				'sweetlips'        => [
					'name'        => 'Sweetlips',
					'description' => 'Haemulidae reef-associated sweetlips species.',
				],
				'reef-fish'        => [
					'name'        => 'Reef Fish',
					'description' => 'Coastal reef and nearshore marine table fish.',
				],
				'escolar'          => [
					'name'        => 'Escolar / Oilfish',
					'description' => 'Deep-water oilfish species prized for rich white loins.',
				],
				'hairtail'         => [
					'name'        => 'Hairtail',
					'description' => 'Trichiurus lepturus ribbonfish species.',
				],
				'dory'             => [
					'name'        => 'Dory',
					'description' => 'John Dory and delicate white-fleshed dory fillets.',
				],
				'milkfish'         => [
					'name'        => 'Milkfish',
					'description' => 'Chanos chanos brackish-water aquaculture species.',
				],
				'tilapia'          => [
					'name'        => 'Tilapia',
					'description' => 'Freshwater aquaculture tilapia species.',
				],
				'mulloway'         => [
					'name'        => 'Mulloway',
					'description' => 'Sciaenidae croaker and coastal mulloway species.',
				],
				'shark'            => [
					'name'        => 'Shark',
					'description' => 'Pelagic Carcharhinidae requiem shark cuts.',
				],
				'mahi-mahi'        => [
					'name'        => 'Mahi-Mahi',
					'description' => 'Coryphaena hippurus dolphinfish species.',
				],
				'benthopelagic'    => [
					'name'        => 'Benthopelagic',
					'description' => 'Species inhabiting both mid-water and near-bottom marine zones.',
				],
				'brackish'         => [
					'name'        => 'Brackish',
					'description' => 'Brackish-water coastal pond and estuary aquaculture species.',
				],
				'freshwater'       => [
					'name'        => 'Freshwater',
					'description' => 'Controlled freshwater aquaculture species.',
				],
				'fresh-fish'       => [
					'name'        => 'Fresh Fish',
					'description' => 'Fresh, chilled seafood products.',
				],
				'frozen-fish'      => [
					'name'        => 'Frozen Fish',
					'description' => 'Individually frozen, vacuum-sealed seafood products.',
				],
				'wild-caught-fish' => [
					'name'        => 'Wild-Caught Fish',
					'description' => 'Ocean harvested wild fish products.',
				],
				'farmed-fish'      => [
					'name'        => 'Farmed Fish',
					'description' => 'Responsibly farmed aquaculture fish products.',
				],
			],
		];
	}

	/**
	 * Ensure Taxonomies Terms are Populated.
	 *
	 * Creates all required terms for fish-source, fish-cut, and fish-type taxonomies.
	 *
	 * @return array Map of taxonomy => [ slug => term_id ]
	 */
	public function seed_taxonomies() {
		$taxonomy_data = $this->get_taxonomy_definitions();
		$term_map      = [];

		foreach ( $taxonomy_data as $taxonomy => $terms ) {
			if ( ! taxonomy_exists( $taxonomy ) ) {
				$this->log( "Taxonomy '{$taxonomy}' is not yet registered. Registering temporary fallback...", 'warning' );
				register_taxonomy( $taxonomy, [ 'fish-product' ], [ 'hierarchical' => false, 'public' => true ] );
			}

			$term_map[ $taxonomy ] = [];

			foreach ( $terms as $slug => $data ) {
				$existing = term_exists( $slug, $taxonomy );
				if ( ! $existing ) {
					$existing = term_exists( $data['name'], $taxonomy );
				}

				if ( $existing ) {
					$term_id = is_array( $existing ) ? $existing['term_id'] : $existing;
					$term_map[ $taxonomy ][ $slug ] = (int) $term_id;
					$this->log( "[Taxonomy] Verified existing '{$taxonomy}' term: {$data['name']} (ID: {$term_id})", 'info' );
				} else {
					$result = wp_insert_term(
						$data['name'],
						$taxonomy,
						[
							'slug'        => $slug,
							'description' => $data['description'],
						]
					);

					if ( is_wp_error( $result ) ) {
						$this->log( "[Taxonomy Error] Failed creating '{$data['name']}' in '{$taxonomy}': " . $result->get_error_message(), 'error' );
					} else {
						$term_id = (int) $result['term_id'];
						$term_map[ $taxonomy ][ $slug ] = $term_id;
						$this->log( "[Taxonomy] Created '{$taxonomy}' term: {$data['name']} (ID: {$term_id})", 'success' );
					}
				}
			}
		}

		return $term_map;
	}

	/**
	 * Get or Create Elementor Placeholder Media Attachment.
	 *
	 * Reuses an existing Elementor placeholder.png attachment in the Media Library,
	 * or registers Elementor's bundled placeholder.png once (1200x800 PNG, >= 540px).
	 *
	 * @return int Attachment ID
	 */
	public function get_or_create_placeholder_image() {
		// 1. Check if cached Elementor placeholder attachment exists by meta flag
		$existing = get_posts( [
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'meta_key'       => '_damena_elementor_placeholder',
			'meta_value'     => '1',
			'posts_per_page' => 1,
			'fields'         => 'ids',
		] );

		if ( ! empty( $existing ) ) {
			return (int) $existing[0];
		}

		// 2. Check if an existing Elementor placeholder.png attachment already lives in Media Library
		$existing_by_file = get_posts( [
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'post_mime_type' => 'image/png',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'meta_query'     => [
				[
					'key'     => '_wp_attached_file',
					'value'   => '(^|/)placeholder(-[0-9]+)?\.png$',
					'compare' => 'REGEXP',
				],
			],
		] );

		if ( ! empty( $existing_by_file ) ) {
			$attach_id = (int) $existing_by_file[0];
			update_post_meta( $attach_id, '_damena_elementor_placeholder', '1' );
			$this->log( "[Media] Reusing existing Elementor Placeholder attachment (ID: {$attach_id})", 'info' );
			return $attach_id;
		}

		// 3. Fallback check by attachment title
		$existing_by_title = get_posts( [
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'post_mime_type' => 'image/png',
			'title'          => 'Elementor Placeholder',
			'posts_per_page' => 1,
			'fields'         => 'ids',
		] );

		if ( ! empty( $existing_by_title ) ) {
			$attach_id = (int) $existing_by_title[0];
			update_post_meta( $attach_id, '_damena_elementor_placeholder', '1' );
			$this->log( "[Media] Reusing existing Elementor Placeholder attachment (ID: {$attach_id})", 'info' );
			return $attach_id;
		}

		// 4. Register Elementor's bundled assets/images/placeholder.png into WordPress Media Library
		$source_path = '';
		$candidates  = [];
		if ( defined( 'ELEMENTOR_ASSETS_PATH' ) ) {
			$candidates[] = trailingslashit( ELEMENTOR_ASSETS_PATH ) . 'images/placeholder.png';
		}
		if ( defined( 'WP_PLUGIN_DIR' ) ) {
			$candidates[] = trailingslashit( WP_PLUGIN_DIR ) . 'elementor/assets/images/placeholder.png';
		} elseif ( defined( 'WP_CONTENT_DIR' ) ) {
			$candidates[] = trailingslashit( WP_CONTENT_DIR ) . 'plugins/elementor/assets/images/placeholder.png';
		}

		foreach ( $candidates as $candidate ) {
			if ( file_exists( $candidate ) ) {
				$source_path = $candidate;
				break;
			}
		}

		if ( '' === $source_path ) {
			$this->log( 'Elementor placeholder.png not found in plugin assets or Media Library.', 'warning' );
			return 0;
		}

		$upload_dir  = wp_upload_dir();
		$filename    = 'placeholder.png';
		$target_file = trailingslashit( $upload_dir['path'] ) . $filename;

		if ( file_exists( $target_file ) ) {
			$filename    = wp_unique_filename( $upload_dir['path'], $filename );
			$target_file = trailingslashit( $upload_dir['path'] ) . $filename;
		}

		if ( ! copy( $source_path, $target_file ) ) {
			$this->log( "[Media Error] Failed to copy Elementor placeholder.png to uploads directory.", 'error' );
			return 0;
		}

		$filetype   = wp_check_filetype( basename( $target_file ), null );
		$attachment = [
			'guid'           => trailingslashit( $upload_dir['url'] ) . basename( $target_file ),
			'post_mime_type' => $filetype['type'] ?: 'image/png',
			'post_title'     => 'Elementor Placeholder',
			'post_content'   => 'Default Elementor product placeholder image',
			'post_status'    => 'inherit',
		];

		if ( file_exists( ABSPATH . 'wp-admin/includes/image.php' ) ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
		}
		$attach_id = wp_insert_attachment( $attachment, $target_file );

		if ( ! is_wp_error( $attach_id ) && $attach_id > 0 ) {
			if ( function_exists( 'wp_generate_attachment_metadata' ) ) {
				$attach_data = wp_generate_attachment_metadata( $attach_id, $target_file );
				wp_update_attachment_metadata( $attach_id, $attach_data );
			}
			update_post_meta( $attach_id, '_damena_elementor_placeholder', '1' );
			$this->log( "[Media] Registered Elementor Placeholder image to Media Library (Attachment ID: {$attach_id})", 'success' );
			return (int) $attach_id;
		}

		$err = is_wp_error( $attach_id ) ? $attach_id->get_error_message() : 'Unknown error';
		$this->log( "[Media Error] Failed to create Elementor placeholder attachment: {$err}", 'error' );
		return 0;
	}

	/**
	 * Helper: Convert bullet-point strings into semantic HTML <ul><li> list.
	 *
	 * @param string $text
	 * @return string HTML
	 */
	public function bullets_to_html( $text ) {
		if ( empty( trim( $text ) ) ) {
			return '';
		}

		$lines = preg_split( '/\r\n|\r|\n/', trim( $text ) );
		$items = [];

		foreach ( $lines as $line ) {
			$cleaned = trim( $line );
			// Remove bullet characters, hyphens, or asterisks at start
			$cleaned = preg_replace( '/^[•\-\*]\s*/u', '', $cleaned );
			if ( ! empty( $cleaned ) ) {
				$items[] = '<li>' . esc_html( $cleaned ) . '</li>';
			}
		}

		if ( empty( $items ) ) {
			return '<p>' . esc_html( trim( $text ) ) . '</p>';
		}

		return "<ul class=\"damena-product-bullet-list\">\n" . implode( "\n", $items ) . "\n</ul>";
	}

	/**
	 * Helper: Format paragraph text cleanly.
	 *
	 * @param string $text
	 * @return string HTML
	 */
	public function format_paragraphs( $text ) {
		if ( empty( trim( $text ) ) ) {
			return '';
		}
		return wpautop( trim( $text ) );
	}

	/**
	 * Parse CSV File into Structured Associative Array.
	 *
	 * Supports the audit-revised v2 schema (23-col bundled or full 43-col export),
	 * expanded 18/19-column CSVs, and legacy 13-column CSV uploads.
	 *
	 * @param string $csv_path Path to CSV file
	 * @return array List of parsed product records
	 */
	public function parse_csv( $csv_path ) {
		$this->skipped_csv_rows = 0;

		if ( ! file_exists( $csv_path ) ) {
			$this->log( "CSV file not found: {$csv_path}", 'error' );
			return [];
		}

		$handle = fopen( $csv_path, 'r' );
		if ( ! $handle ) {
			$this->log( "Could not open CSV file: {$csv_path}", 'error' );
			return [];
		}

		$rows = [];
		while ( ( $data = fgetcsv( $handle, 0, ',', '"', '\\' ) ) !== false ) {
			$rows[] = $data;
		}
		fclose( $handle );

		if ( empty( $rows ) ) {
			$this->log( 'CSV file is empty.', 'error' );
			return [];
		}

		$schema      = $this->detect_csv_schema( $rows );
		$header_map  = $schema['header_map'];
		$start_index = $schema['start_index'];
		$is_legacy   = $schema['is_legacy'];
		$is_audit_v2 = $schema['is_audit_v2'];
		$products    = [];

		for ( $i = $start_index; $i < count( $rows ); $i++ ) {
			$row = $rows[ $i ];
			if ( empty( array_filter( $row, static function ( $cell ) { return '' !== trim( (string) $cell ); } ) ) ) {
				continue;
			}

			if ( $is_audit_v2 ) {
				$raw_status = strtolower( trim( $this->get_csv_cell( $row, $header_map, 'post_status' ) ) );
				$csv_post_id = (int) $this->get_csv_cell( $row, $header_map, 'post_id' );
				$raw_title   = $this->clean_audit_v2_text( $this->get_csv_cell( $row, $header_map, 'title' ) );

				if ( ! in_array( $raw_status, [ 'publish', 'draft' ], true ) ) {
					$this->skipped_csv_rows++;
					$this->log( "[Skipped CSV Row] Ignoring non-active status '{$raw_status}' for '{$raw_title}' (Post ID: {$csv_post_id})", 'warning' );
					continue;
				}

				if ( '' === $raw_title ) {
					continue;
				}

				$original_title   = $this->clean_audit_v2_text( $this->get_csv_cell( $row, $header_map, 'original_title' ) );
				$raw_slug         = $this->clean_audit_v2_text( $this->get_csv_cell( $row, $header_map, 'slug' ) );
				$raw_sugg_slug    = $this->clean_audit_v2_text( $this->get_csv_cell( $row, $header_map, 'suggested_slug' ) );
				$slug             = function_exists( 'sanitize_title' ) ? sanitize_title( $raw_slug ) : trim( preg_replace( '/[^a-z0-9-]+/', '-', strtolower( $raw_slug ) ), '-' );
				$suggested_slug   = function_exists( 'sanitize_title' ) ? sanitize_title( $raw_sugg_slug ) : trim( preg_replace( '/[^a-z0-9-]+/', '-', strtolower( $raw_sugg_slug ) ), '-' );
				$content_encoded  = $this->clean_audit_v2_text( $this->get_csv_cell( $row, $header_map, 'content_encoded' ) );
				$description      = $this->clean_audit_v2_text( $this->get_csv_cell( $row, $header_map, 'fish_description' ) );
				$latin_name       = $this->clean_audit_v2_text( $this->get_csv_cell( $row, $header_map, 'latin_name' ) );
				$origin           = $this->clean_audit_v2_text( $this->get_csv_cell( $row, $header_map, 'origin' ) );
				$harvesting       = $this->clean_audit_v2_text( $this->get_csv_cell( $row, $header_map, 'harvesting_method' ) );
				$sustain          = $this->clean_audit_v2_text( $this->get_csv_cell( $row, $header_map, 'sustainability' ) );
				$fresh_packaging  = $this->clean_audit_v2_text( $this->get_csv_cell( $row, $header_map, 'packaging_fresh' ) );
				$frozen_packaging = $this->clean_audit_v2_text( $this->get_csv_cell( $row, $header_map, 'packaging_frozen' ) );
				$fresh_shelf_life = $this->clean_audit_v2_text( $this->get_csv_cell( $row, $header_map, 'shelf_life_fresh' ) );
				$frozen_shelf_life = $this->clean_audit_v2_text( $this->get_csv_cell( $row, $header_map, 'shelf_life_frozen' ) );
				$color            = $this->clean_audit_v2_text( $this->get_csv_cell( $row, $header_map, 'color' ) );
				$texture          = $this->clean_audit_v2_text( $this->get_csv_cell( $row, $header_map, 'texture' ) );
				$flavor           = $this->clean_audit_v2_text( $this->get_csv_cell( $row, $header_map, 'flavor' ) );
				$cooking          = $this->clean_audit_v2_text( $this->get_csv_cell( $row, $header_map, 'best_cooking_methods' ) );
				$source_slugs     = $this->parse_taxonomy_names_to_slugs( 'fish-source', $this->get_csv_cell( $row, $header_map, 'tax_fish_source' ) );
				$type_slugs       = $this->parse_taxonomy_names_to_slugs( 'fish-type', $this->get_csv_cell( $row, $header_map, 'tax_fish_type' ) );
				$cut_slugs        = $this->parse_taxonomy_names_to_slugs( 'fish-cut', $this->get_csv_cell( $row, $header_map, 'tax_fish_cut' ) );

				$products[] = [
					'is_audit_v2'            => true,
					'post_id'                => $csv_post_id,
					'title'                  => $raw_title,
					'original_title'         => $original_title,
					'slug'                   => $slug,
					'suggested_slug'         => '' !== $suggested_slug ? $suggested_slug : $slug,
					'latin_name'             => $latin_name,
					'post_status'            => $raw_status,
					'origin'                 => $origin,
					'harvesting_method'      => $harvesting,
					'sustainability'         => $sustain,
					'post_content'           => '' !== $content_encoded ? $content_encoded : $this->format_paragraphs( $description ),
					'fish_description'       => $description,
					'fresh_packing_methods'  => $fresh_packaging,
					'frozen_packing_methods' => $frozen_packaging,
					'cut_trim'               => '',
					'fresh_shelf_life'       => $fresh_shelf_life,
					'frozen_shelf_life'      => $frozen_shelf_life,
					'color'                  => $color,
					'best_cooking'           => $cooking,
					'texture'                => $texture,
					'flavor'                 => $flavor,
					'source_slug'            => ! empty( $source_slugs ) ? $source_slugs[0] : 'wild-caught',
					'source_slugs'           => $source_slugs,
					'cut_slugs'              => $cut_slugs,
					'type_slugs'             => $type_slugs,
				];
				continue;
			}

			$common_name = trim( $this->sanitize_spec_text( $this->get_csv_cell( $row, $header_map, 'common_name', 0 ), 'general', false ), " \t\n\r\0\x0B?" );
			if ( '' === $common_name ) {
				continue;
			}

			if ( $is_legacy ) {
				$latin_name       = $this->sanitize_spec_text( $this->get_csv_cell( $row, $header_map, 'latin_name', 1 ), 'general', false );
				$post_status      = $this->normalize_post_status( $this->get_csv_cell( $row, $header_map, 'post_status' ) );
				$catch_source     = '';
				$fish_type        = '';
				$origin           = $this->sanitize_spec_text( $this->get_csv_cell( $row, $header_map, 'origin', 2 ), 'general', false );
				$harvesting       = $this->sanitize_spec_text( $this->get_csv_cell( $row, $header_map, 'harvesting_method', 3 ), 'harvesting' );
				$sustain          = $this->sanitize_spec_text( $this->get_csv_cell( $row, $header_map, 'sustainability', 4 ), 'sustainability' );
				$description      = $this->sanitize_spec_text( $this->get_csv_cell( $row, $header_map, 'fish_description', 5 ), 'description' );
				$fresh_packaging  = $this->sanitize_spec_text( $this->get_csv_cell( $row, $header_map, 'packaging_fresh', 6 ), 'fresh_packing', false );
				$frozen_packaging = '';
				$cut_trim         = $this->sanitize_spec_text( $this->get_csv_cell( $row, $header_map, 'cut_trim', 7 ), 'general', false );
				$fresh_shelf_life = $this->sanitize_spec_text( $this->get_csv_cell( $row, $header_map, 'shelf_life_fresh', 8 ), 'fresh_shelf', false );
				$frozen_shelf_life = '';
				$raw_color        = $this->sanitize_spec_text( $this->get_csv_cell( $row, $header_map, 'color', 9 ), 'general' );
				$raw_cooking      = $this->sanitize_spec_text( $this->get_csv_cell( $row, $header_map, 'best_cooking_methods', 10 ), 'general' );
				$raw_texture      = $this->sanitize_spec_text( $this->get_csv_cell( $row, $header_map, 'texture', 11 ), 'texture' );
				$flavor           = $this->sanitize_spec_text( $this->get_csv_cell( $row, $header_map, 'flavor', 12 ), 'general' );
			} else {
				$latin_name        = $this->sanitize_spec_text( $this->get_csv_cell( $row, $header_map, 'latin_name' ), 'general', false );
				$post_status       = $this->normalize_post_status( $this->get_csv_cell( $row, $header_map, 'post_status' ) );
				$catch_source      = $this->sanitize_spec_text( $this->get_csv_cell( $row, $header_map, 'catch_source' ), 'general', false );
				$fish_type         = $this->sanitize_spec_text( $this->get_csv_cell( $row, $header_map, 'fish_type' ), 'general', false );
				$origin            = $this->sanitize_spec_text( $this->get_csv_cell( $row, $header_map, 'origin' ), 'general', false );
				$harvesting        = $this->sanitize_spec_text( $this->get_csv_cell( $row, $header_map, 'harvesting_method' ), 'harvesting' );
				$sustain           = $this->sanitize_spec_text( $this->get_csv_cell( $row, $header_map, 'sustainability' ), 'sustainability' );
				$description       = $this->sanitize_spec_text( $this->get_csv_cell( $row, $header_map, 'fish_description' ), 'description' );
				$fresh_packaging   = $this->sanitize_spec_text( $this->get_csv_cell( $row, $header_map, 'packaging_fresh' ), 'fresh_packing', false );
				$frozen_packaging  = $this->sanitize_spec_text( $this->get_csv_cell( $row, $header_map, 'packaging_frozen' ), 'frozen_packing', false );
				$cut_trim          = $this->sanitize_spec_text( $this->get_csv_cell( $row, $header_map, 'cut_trim' ), 'general', false );
				$fresh_shelf_life  = $this->sanitize_spec_text( $this->get_csv_cell( $row, $header_map, 'shelf_life_fresh' ), 'fresh_shelf', false );
				$frozen_shelf_life = $this->sanitize_spec_text( $this->get_csv_cell( $row, $header_map, 'shelf_life_frozen' ), 'frozen_shelf', false );
				$raw_color         = $this->sanitize_spec_text( $this->get_csv_cell( $row, $header_map, 'color' ), 'general' );
				$raw_cooking       = $this->sanitize_spec_text( $this->get_csv_cell( $row, $header_map, 'best_cooking_methods' ), 'general' );
				$raw_texture       = $this->sanitize_spec_text( $this->get_csv_cell( $row, $header_map, 'texture' ), 'texture' );
				$flavor            = $this->sanitize_spec_text( $this->get_csv_cell( $row, $header_map, 'flavor' ), 'general' );
			}

			$title        = $this->normalize_product_title( $common_name, $is_legacy );
			$color        = preg_replace( '/\s+/', ' ', $raw_color );
			$cooking      = preg_replace( '/\s+/', ' ', $raw_cooking );
			$texture      = preg_replace( '/\s+/', ' ', $raw_texture );
			$source_slugs = $this->parse_source_slugs( $catch_source, $fish_type, $sustain, $harvesting, $is_legacy );
			$type_slugs   = $this->parse_type_slugs( $fish_type, $title, $latin_name, $description, $source_slugs, $is_legacy );
			$cut_slugs    = $this->parse_cut_slugs( $cut_trim, $is_legacy );

			$products[] = [
				'is_audit_v2'            => false,
				'post_id'                => 0,
				'title'                  => $title,
				'original_title'         => '',
				'slug'                   => '',
				'suggested_slug'         => '',
				'latin_name'             => $latin_name,
				'post_status'            => $post_status,
				'origin'                 => ! empty( $origin ) ? $origin : 'Indonesian Waters (WIO)',
				'harvesting_method'      => $harvesting,
				'sustainability'         => $sustain,
				'post_content'           => $this->format_paragraphs( $description ),
				'fish_description'       => $description,
				'fresh_packing_methods'  => $fresh_packaging,
				'frozen_packing_methods' => $frozen_packaging,
				'cut_trim'               => $cut_trim,
				'fresh_shelf_life'       => $fresh_shelf_life,
				'frozen_shelf_life'      => $frozen_shelf_life,
				'color'                  => $color,
				'best_cooking'           => $cooking,
				'texture'                => $texture,
				'flavor'                 => $flavor,
				'source_slug'            => ! empty( $source_slugs ) ? $source_slugs[0] : 'wild-caught',
				'source_slugs'           => $source_slugs,
				'cut_slugs'              => $cut_slugs,
				'type_slugs'             => $type_slugs,
			];
		}

		return $products;
	}

	/**
	 * Detect CSV header schema (audit-revised v2 vs. expanded 18/19-col vs. legacy 13-col).
	 *
	 * @param array $rows Raw CSV rows.
	 * @return array{header_map: array<string, int>, start_index: int, is_legacy: bool, is_audit_v2: bool}
	 */
	private function detect_csv_schema( array $rows ) {
		$first_row = array_map( 'trim', $rows[0] );
		// Strip UTF-8 BOM from the first header cell when present (e.g. direct spreadsheet/audit exports).
		if ( isset( $first_row[0] ) ) {
			$first_row[0] = preg_replace( '/^\xEF\xBB\xBF/', '', $first_row[0] );
		}
		$second_row = isset( $rows[1] ) ? array_map( 'trim', $rows[1] ) : [];

		$aliases = [
			'post id'                => 'post_id',
			'status'                 => 'post_status',
			'title'                  => 'title',
			'original title'         => 'original_title',
			'slug'                   => 'slug',
			'suggested slug'         => 'suggested_slug',
			'content_encoded'        => 'content_encoded',
			'fish_description'       => 'fish_description',
			'latin_name'             => 'latin_name',
			'harvesting_method'      => 'harvesting_method',
			'fresh_packing_methods'  => 'packaging_fresh',
			'frozen_packing_methods' => 'packaging_frozen',
			'fresh_shelf_life'       => 'shelf_life_fresh',
			'frozen_shelf_life'      => 'shelf_life_frozen',
			'best_cooking_methods'   => 'best_cooking_methods',
			'tax_fish_type'          => 'tax_fish_type',
			'tax_fish_source'        => 'tax_fish_source',
			'tax_fish_cut'           => 'tax_fish_cut',
			'common name'            => 'common_name',
			'scientific name'        => 'latin_name',
			'post status'            => 'post_status',
			'catch source'           => 'catch_source',
			'fish type'              => 'fish_type',
			'website label'          => 'website_label',
			'country origin'         => 'origin',
			'country oroigin'        => 'origin',
			'origin'                 => 'origin',
			'harvesting method'      => 'harvesting_method',
			'sustainability'         => 'sustainability',
			'fish description'       => 'fish_description',
			'packaging fresh'        => 'packaging_fresh',
			'packaging frozen'       => 'packaging_frozen',
			'packaging'              => 'packaging_fresh',
			'cut & trim'             => 'cut_trim',
			'shelf life fresh'       => 'shelf_life_fresh',
			'shelf life frozen'      => 'shelf_life_frozen',
			'shelf life'             => 'shelf_life_fresh',
			'color'                  => 'color',
			'known your fish color'  => 'color',
			'best cooking methods'   => 'best_cooking_methods',
			'texture'                => 'texture',
			'texutre'                => 'texture',
			'flavor'                 => 'flavor',
			'flavour'                => 'flavor',
		];

		$header_map  = [];
		$start_index = 1;

		// Check whether row 2 holds merged sub-headers ('color', 'best cooking methods', etc.)
		$has_subheader = false;
		if ( ! empty( $second_row ) && '' === $second_row[0] && '' === $second_row[1] ) {
			$has_subheader = true;
			$start_index   = 2;
		} elseif ( isset( $second_row[9] ) && 'color' === strtolower( $second_row[9] ) ) {
			$has_subheader = true;
			$start_index   = 2;
		}

		$col_count = max( count( $first_row ), count( $second_row ) );
		for ( $idx = 0; $idx < $col_count; $idx++ ) {
			$h1 = isset( $first_row[ $idx ] ) ? strtolower( trim( $first_row[ $idx ] ) ) : '';
			$h2 = ( $has_subheader && isset( $second_row[ $idx ] ) ) ? strtolower( trim( $second_row[ $idx ] ) ) : '';
			$key_raw = '' !== $h2 ? $h2 : $h1;
			if ( isset( $aliases[ $key_raw ] ) && ! isset( $header_map[ $aliases[ $key_raw ] ] ) ) {
				$header_map[ $aliases[ $key_raw ] ] = $idx;
			}
		}

		$is_audit_v2 = isset( $header_map['content_encoded'] )
			|| isset( $header_map['tax_fish_source'] )
			|| isset( $header_map['tax_fish_type'] )
			|| isset( $header_map['tax_fish_cut'] )
			|| ( isset( $header_map['title'] ) && isset( $header_map['latin_name'] ) );

		$is_expanded = ! $is_audit_v2 && (
			isset( $header_map['catch_source'] )
			|| isset( $header_map['fish_type'] )
			|| isset( $header_map['post_status'] )
			|| isset( $header_map['shelf_life_fresh'] )
			|| isset( $header_map['shelf_life_frozen'] )
			|| isset( $header_map['packaging_frozen'] )
		);

		return [
			'header_map'  => $header_map,
			'start_index' => $start_index,
			'is_legacy'   => ! $is_audit_v2 && ! $is_expanded,
			'is_audit_v2' => $is_audit_v2,
		];
	}

	/**
	 * Gently clean audited v2 CSV values while preserving HTML tags, accents, and em-dashes.
	 *
	 * @param string $text
	 * @return string
	 */
	private function clean_audit_v2_text( $text ) {
		$text = str_replace( [ "\xE2\x80\x8B", "\xC2\xA0" ], [ '', ' ' ], (string) $text );
		$text = str_replace( [ "\r\n", "\r" ], "\n", $text );
		return trim( $text );
	}

	/**
	 * Map semicolon-separated taxonomy term names or slugs from v2 CSV directly to canonical slugs.
	 *
	 * @param string $taxonomy
	 * @param string $raw_terms
	 * @return array<int, string>
	 */
	private function parse_taxonomy_names_to_slugs( $taxonomy, $raw_terms ) {
		$raw_terms = $this->clean_audit_v2_text( $raw_terms );
		if ( '' === $raw_terms ) {
			return [];
		}

		$defs        = $this->get_taxonomy_definitions();
		$lookup      = [];
		if ( isset( $defs[ $taxonomy ] ) ) {
			foreach ( $defs[ $taxonomy ] as $slug => $data ) {
				$lookup[ strtolower( $slug ) ]         = $slug;
				$lookup[ strtolower( $data['name'] ) ] = $slug;
			}
		}

		$slugs = [];
		foreach ( explode( ';', $raw_terms ) as $part ) {
			$label = trim( $part );
			if ( '' === $label ) {
				continue;
			}
			$key = strtolower( $label );
			if ( isset( $lookup[ $key ] ) ) {
				$slugs[] = $lookup[ $key ];
			} else {
				$fallback_slug = function_exists( 'sanitize_title' )
					? sanitize_title( $label )
					: trim( preg_replace( '/[^a-z0-9]+/', '-', $key ), '-' );
				if ( '' !== $fallback_slug ) {
					$slugs[] = $fallback_slug;
					$this->log( "[Taxonomy Warning] Unrecognized '{$taxonomy}' term '{$label}' — using slug '{$fallback_slug}'", 'warning' );
				}
			}
		}

		return array_values( array_unique( $slugs ) );
	}

	/**
	 * Normalize string values for diff comparisons (line endings + surrounding whitespace).
	 *
	 * @param mixed $value
	 * @return string
	 */
	private function normalize_compare_string( $value ) {
		$text = str_replace( [ "\r\n", "\r" ], "\n", (string) $value );
		return trim( $text );
	}

	/**
	 * Normalize a post-meta taxonomy ID list into a sorted array of positive integers.
	 *
	 * @param mixed $raw_value
	 * @return array<int, int>
	 */
	private function normalize_id_list( $raw_value ) {
		if ( '' === $raw_value || null === $raw_value || false === $raw_value ) {
			return [];
		}
		if ( ! is_array( $raw_value ) ) {
			$raw_value = [ $raw_value ];
		}
		$ids = [];
		foreach ( $raw_value as $v ) {
			if ( is_numeric( $v ) && (int) $v > 0 ) {
				$ids[] = (int) $v;
			}
		}
		$ids = array_values( array_unique( $ids ) );
		sort( $ids, SORT_NUMERIC );
		return $ids;
	}

	/**
	 * Build a read-only taxonomy map of existing term IDs (used during dry-run diffs).
	 *
	 * @return array<string, array<string, int>>
	 */
	private function lookup_existing_term_map() {
		$defs     = $this->get_taxonomy_definitions();
		$term_map = [];

		foreach ( $defs as $taxonomy => $terms ) {
			$term_map[ $taxonomy ] = [];
			if ( ! taxonomy_exists( $taxonomy ) ) {
				continue;
			}
			foreach ( $terms as $slug => $data ) {
				$existing = term_exists( $slug, $taxonomy );
				if ( ! $existing ) {
					$existing = term_exists( $data['name'], $taxonomy );
				}
				if ( $existing ) {
					$term_map[ $taxonomy ][ $slug ] = (int) ( is_array( $existing ) ? $existing['term_id'] : $existing );
				}
			}
		}

		return $term_map;
	}

	/**
	 * Convert a parsed product record into its exact target WordPress/SCF field values.
	 *
	 * @param array $item Parsed CSV record.
	 * @return array<string, mixed>
	 */
	private function build_target_fields( array $item ) {
		$is_v2 = ! empty( $item['is_audit_v2'] );

		return [
			'post_content'           => isset( $item['post_content'] ) ? $item['post_content'] : $this->format_paragraphs( $item['fish_description'] ),
			'latin_name'             => $item['latin_name'],
			'fish_description'       => $item['fish_description'],
			'origin'                 => $item['origin'],
			'harvesting_method'      => $is_v2 ? $item['harvesting_method'] : $this->format_paragraphs( $item['harvesting_method'] ),
			'sustainability'         => $is_v2 ? $item['sustainability'] : $this->format_paragraphs( $item['sustainability'] ),
			'fresh_packing_methods'  => $is_v2 ? $item['fresh_packing_methods'] : $this->bullets_to_html( $item['fresh_packing_methods'] ),
			'frozen_packing_methods' => $is_v2 ? $item['frozen_packing_methods'] : $this->bullets_to_html( $item['frozen_packing_methods'] ),
			'fresh_shelf_life'       => $is_v2 ? $item['fresh_shelf_life'] : $this->bullets_to_html( $item['fresh_shelf_life'] ),
			'frozen_shelf_life'      => $is_v2 ? $item['frozen_shelf_life'] : $this->bullets_to_html( $item['frozen_shelf_life'] ),
			'color'                  => $item['color'],
			'texture'                => $item['texture'],
			'flavour'                => $item['flavor'],
			'best_cooking_methods'   => $item['best_cooking'],
		];
	}

	/**
	 * Compute exact field-level diff between an existing post and a target CSV record.
	 *
	 * @param int   $post_id
	 * @param array $item
	 * @param array $target_fields
	 * @param array $term_map
	 * @param bool  $preserve_published_only When true, restrict published updates to Fresh/Frozen fields.
	 * @return array{post_updates: array<string, mixed>, scf_updates: array<string, mixed>, legacy_updates: array<string, string>, tax_updates: array<string, array<int, int>>, deprecated_to_delete: array<int, string>, changed_labels: array<int, string>, missing_terms: array<int, string>}
	 */
	private function compute_product_diff( $post_id, array $item, array $target_fields, array $term_map, $preserve_published_only = false ) {
		$post_updates         = [];
		$scf_updates          = [];
		$legacy_updates       = [];
		$tax_updates          = [];
		$deprecated_to_delete = [];
		$changed_labels       = [];
		$missing_terms        = [];

		if ( $preserve_published_only ) {
			foreach ( [ 'fresh_packing_methods', 'frozen_packing_methods', 'fresh_shelf_life', 'frozen_shelf_life' ] as $field_key ) {
				$current = $this->normalize_compare_string( get_post_meta( $post_id, $field_key, true ) );
				$desired = $this->normalize_compare_string( $target_fields[ $field_key ] );
				if ( $current !== $desired ) {
					$scf_updates[ $field_key ] = $target_fields[ $field_key ];
					$changed_labels[]          = $field_key;
				}
			}
			foreach ( self::DEPRECATED_META_KEYS as $dep_key ) {
				if ( metadata_exists( 'post', $post_id, $dep_key ) ) {
					$deprecated_to_delete[] = $dep_key;
					$changed_labels[]       = "delete:{$dep_key}";
				}
			}
			return compact( 'post_updates', 'scf_updates', 'legacy_updates', 'tax_updates', 'deprecated_to_delete', 'changed_labels', 'missing_terms' );
		}

		// Core post fields
		$current_title = $this->normalize_compare_string( get_post_field( 'post_title', $post_id, 'raw' ) );
		$desired_title = $this->normalize_compare_string( $item['title'] );
		if ( $current_title !== $desired_title ) {
			$post_updates['post_title'] = $item['title'];
			$changed_labels[]           = 'post_title';
		}

		$current_slug   = trim( (string) get_post_field( 'post_name', $post_id, 'raw' ) );
		$suggested_slug = isset( $item['suggested_slug'] ) ? trim( (string) $item['suggested_slug'] ) : '';
		if ( '' === $current_slug && '' !== $suggested_slug ) {
			$post_updates['post_name'] = $suggested_slug;
			$changed_labels[]          = 'post_name';
		}

		$current_content = $this->normalize_compare_string( get_post_field( 'post_content', $post_id, 'raw' ) );
		$desired_content = $this->normalize_compare_string( $target_fields['post_content'] );
		if ( $current_content !== $desired_content ) {
			$post_updates['post_content'] = $target_fields['post_content'];
			$changed_labels[]             = 'post_content';
		}

		// Scalar SCF fields
		$scf_scalar_keys = [
			'latin_name',
			'fish_description',
			'origin',
			'harvesting_method',
			'sustainability',
			'fresh_packing_methods',
			'frozen_packing_methods',
			'fresh_shelf_life',
			'frozen_shelf_life',
			'color',
			'texture',
			'flavour',
			'best_cooking_methods',
		];
		foreach ( $scf_scalar_keys as $field_key ) {
			$current = $this->normalize_compare_string( get_post_meta( $post_id, $field_key, true ) );
			$desired = $this->normalize_compare_string( $target_fields[ $field_key ] );
			if ( $current !== $desired ) {
				$scf_updates[ $field_key ] = $target_fields[ $field_key ];
				$changed_labels[]          = $field_key;
			}
		}

		// Legacy mirror meta keys
		$legacy_map = [
			'fish_color'   => $target_fields['color'],
			'fish_texture' => $target_fields['texture'],
			'flavor'       => $target_fields['flavour'],
		];
		foreach ( $legacy_map as $meta_key => $desired_val ) {
			$current = $this->normalize_compare_string( get_post_meta( $post_id, $meta_key, true ) );
			$desired = $this->normalize_compare_string( $desired_val );
			if ( $current !== $desired ) {
				$legacy_updates[ $meta_key ] = $desired_val;
				$changed_labels[]            = $meta_key;
			}
		}

		// Taxonomies (skip empty CSV taxonomy lists so existing DB terms are never wiped, e.g. Coral Trout fish-type)
		$tax_specs = [
			'fish-source' => [ 'slugs' => $item['source_slugs'], 'scf_key' => 'source' ],
			'fish-cut'    => [ 'slugs' => $item['cut_slugs'],    'scf_key' => 'avaliable_cuts' ],
			'fish-type'   => [ 'slugs' => $item['type_slugs'],   'scf_key' => '' ],
		];

		foreach ( $tax_specs as $taxonomy => $spec ) {
			if ( empty( $spec['slugs'] ) ) {
				continue;
			}

			$desired_ids     = [];
			$has_missing_dry = false;
			foreach ( $spec['slugs'] as $slug ) {
				if ( isset( $term_map[ $taxonomy ][ $slug ] ) ) {
					$desired_ids[] = (int) $term_map[ $taxonomy ][ $slug ];
				} else {
					$has_missing_dry = true;
					$missing_terms[] = "{$taxonomy}:{$slug}";
				}
			}
			$desired_ids = $this->normalize_id_list( $desired_ids );

			$current_terms = taxonomy_exists( $taxonomy )
				? wp_get_object_terms( $post_id, $taxonomy, [ 'fields' => 'ids' ] )
				: [];
			$current_ids = is_wp_error( $current_terms ) ? [] : $this->normalize_id_list( $current_terms );

			if ( $has_missing_dry || $current_ids !== $desired_ids ) {
				$tax_updates[ $taxonomy ] = $desired_ids;
				$changed_labels[]         = "tax:{$taxonomy}";
			}

			if ( '' !== $spec['scf_key'] ) {
				$current_meta_ids = $this->normalize_id_list( get_post_meta( $post_id, $spec['scf_key'], true ) );
				if ( $has_missing_dry || $current_meta_ids !== $desired_ids ) {
					$scf_updates[ $spec['scf_key'] ] = ( 'source' === $spec['scf_key'] && count( $desired_ids ) === 1 )
						? $desired_ids[0]
						: $desired_ids;
					$changed_labels[]                = $spec['scf_key'];
				}
			}
		}

		// Deprecated meta cleanup
		foreach ( self::DEPRECATED_META_KEYS as $dep_key ) {
			if ( metadata_exists( 'post', $post_id, $dep_key ) ) {
				$deprecated_to_delete[] = $dep_key;
				$changed_labels[]       = "delete:{$dep_key}";
			}
		}

		return compact( 'post_updates', 'scf_updates', 'legacy_updates', 'tax_updates', 'deprecated_to_delete', 'changed_labels', 'missing_terms' );
	}

	/**
	 * Safely read a CSV cell by header key or fallback column index.
	 *
	 * @param array  $row
	 * @param array  $header_map
	 * @param string $field
	 * @param int|null $fallback_index
	 * @return string
	 */
	private function get_csv_cell( array $row, array $header_map, $field, $fallback_index = null ) {
		if ( isset( $header_map[ $field ] ) && isset( $row[ $header_map[ $field ] ] ) ) {
			return trim( (string) $row[ $header_map[ $field ] ] );
		}
		if ( null !== $fallback_index && isset( $row[ $fallback_index ] ) ) {
			return trim( (string) $row[ $fallback_index ] );
		}
		return '';
	}

	/**
	 * Normalize Post Status to allowed WordPress statuses.
	 * Defaults to 'draft' when empty so missing status cells never publish drafts accidentally.
	 *
	 * @param string $raw_status
	 * @return string 'publish' or 'draft'
	 */
	private function normalize_post_status( $raw_status ) {
		$normalized = strtolower( trim( (string) $raw_status ) );
		return in_array( $normalized, [ 'publish', 'draft' ], true ) ? $normalized : 'draft';
	}

	/**
	 * Sanitize spreadsheet spec values: strip invisible chars, fix known typos, and optionally strip em-dashes.
	 *
	 * @param string $text
	 * @param string $context
	 * @param bool   $remove_em_dash
	 * @return string
	 */
	private function sanitize_spec_text( $text, $context = 'general', $remove_em_dash = true ) {
		$text = str_replace( [ "\xE2\x80\x8B", "\xC2\xA0" ], [ '', ' ' ], (string) $text );
		$text = trim( $text );
		if ( '' === $text ) {
			return '';
		}

		if ( 'harvesting' === $context ) {
			$text = trim( $text, " \t\n\r\0\x0B-\"" );
			$text = str_ireplace( 'Sustainabhle', 'Sustainable', $text );
		} elseif ( 'sustainability' === $context ) {
			$text = str_ireplace( 'tothe', 'to the', $text );
		} elseif ( 'fresh_packing' === $context ) {
			$text = str_ireplace( 'sterofoam', 'polystyrene', $text );
		} elseif ( 'frozen_packing' === $context ) {
			$text = preg_replace( '/([•\-\*]\s*)packaged\b/u', '$1Packaged', $text );
		} elseif ( 'fresh_shelf' === $context ) {
			$text = preg_replace( '/\s{2,}/', ' ', $text );
			$lines = preg_split( '/\r\n|\r|\n/', $text );
			if ( count( $lines ) > 1 ) {
				$chilled_lines = array_values( array_filter( $lines, static function ( $line ) {
					return false !== stripos( $line, 'chilled' ) || false !== stripos( $line, 'days' );
				} ) );
				if ( ! empty( $chilled_lines ) ) {
					$text = implode( "\n", $chilled_lines );
				}
			}
		} elseif ( 'frozen_shelf' === $context ) {
			$text = str_replace( '20°CL', '20°C', $text );
		} elseif ( 'texture' === $context ) {
			$text = str_ireplace( 'flash', 'flesh', $text );
		}

		if ( $remove_em_dash ) {
			$text = preg_replace( '/\s*—\s*/u', ', ', $text );
			$text = preg_replace( '/,([a-z])/u', ', $1', $text );
		}

		return trim( $text );
	}

	/**
	 * Preserve mixed-case/acronym product titles while cleaning ALL-CAPS legacy rows.
	 *
	 * @param string $common_name
	 * @param bool   $is_legacy
	 * @return string
	 */
	private function normalize_product_title( $common_name, $is_legacy = false ) {
		$lower = strtolower( $common_name );
		if ( 'grouper' === $lower ) {
			return 'Grouper';
		}
		if ( 'parrot fish' === $lower ) {
			return 'Parrot Fish';
		}
		if ( $is_legacy || ( strtoupper( $common_name ) === $common_name && strtolower( $common_name ) !== $common_name ) ) {
			return ucwords( $lower );
		}
		return $common_name;
	}

	/**
	 * Parse Catch Source & Fish Type pelagic/demersal tokens into fish-source slugs.
	 *
	 * @param string $catch_source
	 * @param string $fish_type
	 * @param string $sustain
	 * @param string $harvesting
	 * @param bool   $is_legacy
	 * @return array<int, string>
	 */
	private function parse_source_slugs( $catch_source, $fish_type, $sustain = '', $harvesting = '', $is_legacy = false ) {
		$slugs = [];

		if ( ! empty( $catch_source ) ) {
			if ( false !== stripos( $catch_source, 'wild' ) ) {
				$slugs[] = 'wild-caught';
			}
			if ( false !== stripos( $catch_source, 'farm' ) || false !== stripos( $catch_source, 'aquaculture' ) ) {
				$slugs[] = 'farmed';
			}
		} elseif ( $is_legacy || empty( $catch_source ) ) {
			$is_farmed = (
				false !== stripos( $sustain, 'farm' ) ||
				false !== stripos( $harvesting, 'farm' ) ||
				false !== stripos( $sustain, 'aquaculture' ) ||
				false !== stripos( $sustain, 'cultivat' )
			);
			$slugs[] = $is_farmed ? 'farmed' : 'wild-caught';
		}

		// Secondary ecological tags live in fish-source alongside catch method
		if ( preg_match( '/\bpelagic\b/i', $fish_type ) && false === stripos( $fish_type, 'benthopelagic' ) ) {
			$slugs[] = 'pelagic';
		}
		if ( preg_match( '/\bdemersal\b/i', $fish_type ) ) {
			$slugs[] = 'demersal';
		}

		return array_values( array_unique( $slugs ) );
	}

	/**
	 * Parse Fish Type column & species attributes into fish-type taxonomy slugs.
	 *
	 * @param string $fish_type
	 * @param string $title
	 * @param string $latin_name
	 * @param string $description
	 * @param array  $source_slugs
	 * @param bool   $is_legacy
	 * @return array<int, string>
	 */
	private function parse_type_slugs( $fish_type, $title, $latin_name, $description, array $source_slugs, $is_legacy = false ) {
		if ( $is_legacy ) {
			$legacy_types = [ 'frozen-fish' ];
			$legacy_types[] = in_array( 'farmed', $source_slugs, true ) ? 'farmed-fish' : 'wild-caught-fish';

			if ( false !== stripos( $title, 'snapper' ) || false !== stripos( $title, 'onaga' ) || false !== stripos( $title, 'opaka' ) || false !== stripos( $title, 'jobfish' ) ) {
				$legacy_types[] = 'snapper';
			} elseif ( false !== stripos( $title, 'grouper' ) ) {
				$legacy_types[] = 'grouper';
			} elseif ( false !== stripos( $title, 'barramundi' ) ) {
				$legacy_types[] = 'sea-bass';
			} elseif ( false !== stripos( $title, 'parrot' ) ) {
				$legacy_types[] = 'parrotfish';
			}
			return array_values( array_unique( $legacy_types ) );
		}

		$type_slugs = [];

		// Water/habitat modifiers assigned to fish-type
		$habitat_tokens = [
			'/\bbenthopelagic\b/i' => 'benthopelagic',
			'/\bbrackish\b/i'      => 'brackish',
			'/\bfreshwater\b/i'    => 'freshwater',
		];
		foreach ( $habitat_tokens as $pattern => $slug ) {
			if ( preg_match( $pattern, $fish_type ) ) {
				$type_slugs[] = $slug;
			}
		}

		// Species-group categories matched against title / scientific name
		$species_rules = [
			[ '/\btuna\b|katsuwonus|thunnus/i', [ 'tuna' ] ],
			[ '/\bmackerel\b|rastrelliger|scomberomorus/i', [ 'mackerel' ] ],
			[ '/\bsnapper\b|chinamanfish|mangrove jack|jobfish|\bred bass\b|\bred emperor\b|lutjanus|symphorus|pristipomoides|aphareus/i', [ 'snapper' ] ],
			[ '/\bemperor\b|lethrinus/i', [ 'emperor' ] ],
			[ '/\bgrouper\b|coral hind|coral trout|coronation trout|epinephelus|cephalopholis|plectropomus|variola/i', [ 'grouper' ] ],
			[ '/\btrout\b|plectropomus|variola/i', [ 'trout' ] ],
			[ '/\bbream\b|\bsoldierbream\b|nemipterus|gymnocranius|wattsia|argyrops/i', [ 'bream' ] ],
			[ '/\bpomfret\b/i', [ 'pomfret' ] ],
			[ '/\bsalmon\b|salmo salar/i', [ 'salmon' ] ],
			[ '/\bsardine\b|sardinella/i', [ 'sardine' ] ],
			[ '/\bbarracuda\b|sphyraena/i', [ 'barracuda' ] ],
			[ '/\btrevally\b|caranx/i', [ 'trevally' ] ],
			[ '/\bgoatfish\b|beardfish|parupeneus|upeneus|mullidae/i', [ 'goatfish' ] ],
			[ '/\bcatfish\b|netuma|ariidae/i', [ 'catfish' ] ],
			[ '/\bmarlin\b|\bswordfish\b|makaira|xiphias/i', [ 'billfish' ] ],
			[ '/\bsweetlips\b|diagramma|plectorhinchus/i', [ 'sweetlips' ] ],
			[ '/\bescolar\b|oilfish|lepidocybium/i', [ 'escolar' ] ],
			[ '/\bhairtail\b|trichiurus/i', [ 'hairtail' ] ],
			[ '/\bdory\b|zeus faber/i', [ 'dory' ] ],
			[ '/\bmilkfish\b|chanos/i', [ 'milkfish' ] ],
			[ '/\btilapia\b|oreochromis/i', [ 'tilapia' ] ],
			[ '/\bmulloway\b|argyrosomus/i', [ 'mulloway' ] ],
			[ '/\bshark\b|carcharhin/i', [ 'shark' ] ],
			[ '/\bmahi-mahi\b|coryphaena/i', [ 'mahi-mahi' ] ],
			[ '/bristletooth|\bkokang\b|leatherjacket|aluterus|ctenochaetus/i', [ 'reef-fish' ] ],
		];

		$subject = $title . ' ' . $latin_name;
		foreach ( $species_rules as $rule ) {
			if ( preg_match( $rule[0], $subject ) ) {
				foreach ( $rule[1] as $slug ) {
					$type_slugs[] = $slug;
				}
			}
		}

		// Secondary safety net from description text if still uncategorized
		if ( empty( $type_slugs ) && false !== stripos( $description, 'reef' ) ) {
			$type_slugs[] = 'reef-fish';
		}

		return array_values( array_unique( $type_slugs ) );
	}

	/**
	 * Parse primary cuts listed in line 1 of Cut & Trim into fish-cut slugs.
	 *
	 * @param string $cut_trim
	 * @param bool   $is_legacy
	 * @return array<int, string>
	 */
	private function parse_cut_slugs( $cut_trim, $is_legacy = false ) {
		if ( $is_legacy || empty( trim( $cut_trim ) ) ) {
			return [ 'fillet-skin-on', 'fillet-skin-off', 'hg', 'gg', 'fillet' ];
		}

		$lines     = preg_split( '/\r\n|\r|\n/', trim( $cut_trim ) );
		$line_one  = isset( $lines[0] ) ? trim( preg_replace( '/^[•\-\*]\s*/u', '', $lines[0] ) ) : '';
		if ( '' === $line_one ) {
			return [ 'whole', 'fillet' ];
		}

		$slugs    = [];
		$matched  = [];
		$subject  = $line_one;

		// Match multi-word and specific cuts before shorter parent tokens
		$ordered_rules = [
			[ '/\bwhole\s+smoked\b/i', 'whole-smoked' ],
			[ '/\bwhole\s+round\b/i', 'whole-round' ],
			[ '/\bfillet\s+skin[\s-]+on\b/i', 'fillet-skin-on' ],
			[ '/\bfillet\s+skin[\s-]+off\b/i', 'fillet-skin-off' ],
			[ '/\bsteak\s+skin[\s-]+on\b/i', 'steak-skin-on' ],
			[ '/\bsteak\s+skin[\s-]+off\b/i', 'steak-skin-off' ],
			[ '/\bloin\s+skin[\s-]+on\b/i', 'loin-skin-on' ],
			[ '/\bloin\s+skin[\s-]+off\b/i', 'loin-skin-off' ],
			[ '/\bloin\s+co\b/i', 'loin-co' ],
			[ '/\bloin\s+sashimi\b/i', 'loin-sashimi' ],
			[ '/\btoro\s+slice\b/i', 'toro-slice' ],
			[ '/\bkepala\s+moncong\b/i', 'kepala-moncong' ],
			[ '/\btulang\s+iga\b/i', 'tulang-iga' ],
		];

		$stripped = $subject;
		foreach ( $ordered_rules as $rule ) {
			if ( preg_match( $rule[0], $subject ) ) {
				$matched[ $rule[1] ] = true;
				$stripped = preg_replace( $rule[0], ' ', $stripped );
			}
		}

		// Handle comma-separated "Fillet, skin on, Skin Off" alongside bare Fillet
		if ( preg_match( '/\bfillet\b/i', $subject ) ) {
			if ( preg_match( '/\bskin[\s-]+on\b/i', $stripped ) && ! preg_match( '/\b(?:steak|loin)\s+skin[\s-]+on\b/i', $subject ) ) {
				$matched['fillet-skin-on'] = true;
				$stripped = preg_replace( '/\bskin[\s-]+on\b/i', ' ', $stripped );
			}
			if ( preg_match( '/\bskin[\s-]+off\b/i', $stripped ) && ! preg_match( '/\b(?:steak|loin)\s+skin[\s-]+off\b/i', $subject ) ) {
				$matched['fillet-skin-off'] = true;
				$stripped = preg_replace( '/\bskin[\s-]+off\b/i', ' ', $stripped );
			}
		}

		$base_rules = [
			[ '/\bwhole\b/i', 'whole' ],
			[ '/\bfillet\b/i', 'fillet' ],
			[ '/\bsteak\b/i', 'steak' ],
			[ '/\bloin\b/i', 'loin' ],
			[ '/\bsaku\b/i', 'saku' ],
			[ '/\bchunks?\b/i', 'chunks' ],
			[ '/\btoro\b/i', 'toro' ],
			[ '/\b(?:portioned|portion|potong)\b/i', 'portion' ],
			[ '/h\s*&\s*g/i', 'hg' ],
			[ '/g\s*&\s*g/i', 'gg' ],
			[ '/\bbelah\b/i', 'belah' ],
			[ '/\bkepala\b/i', 'kepala' ],
			[ '/\brahang\b/i', 'rahang' ],
			[ '/\btetelan\b/i', 'tetelan' ],
			[ '/\btulang\b/i', 'tulang' ],
			[ '/\bekor\b/i', 'ekor' ],
		];

		foreach ( $base_rules as $rule ) {
			if ( preg_match( $rule[0], $stripped ) ) {
				$matched[ $rule[1] ] = true;
			}
		}

		// Preserve logical display order from canonical cut priority
		$canonical_order = [
			'whole', 'whole-round', 'whole-smoked',
			'fillet-skin-on', 'fillet-skin-off', 'fillet',
			'steak', 'steak-skin-on', 'steak-skin-off',
			'loin', 'loin-skin-on', 'loin-skin-off', 'loin-co', 'loin-sashimi',
			'saku', 'chunks', 'toro', 'toro-slice', 'portion', 'hg', 'gg',
			'belah', 'kepala', 'kepala-moncong', 'rahang', 'tetelan', 'tulang', 'tulang-iga', 'ekor',
		];

		foreach ( $canonical_order as $cut_slug ) {
			if ( isset( $matched[ $cut_slug ] ) ) {
				$slugs[] = $cut_slug;
			}
		}

		return ! empty( $slugs ) ? $slugs : [ 'whole' ];
	}

	/**
	 * Delete deprecated SCF/legacy post meta keys from a product post.
	 *
	 * @param int $post_id
	 */
	private function cleanup_deprecated_meta( $post_id ) {
		foreach ( self::DEPRECATED_META_KEYS as $deprecated_key ) {
			delete_post_meta( $post_id, $deprecated_key );
		}
	}

	/**
	 * Save SCF / ACF Custom Field and standard post meta.
	 *
	 * Writes with update_field() when available, plus update_post_meta() with hidden keys.
	 *
	 * @param int    $post_id
	 * @param string $field_name
	 * @param mixed  $value
	 */
	public function update_scf_field( $post_id, $field_name, $value ) {
		$field_key = isset( self::FIELD_KEYS[ $field_name ] ) ? self::FIELD_KEYS[ $field_name ] : '';

		// If SCF / ACF update_field is present
		if ( function_exists( 'update_field' ) ) {
			if ( ! empty( $field_key ) ) {
				update_field( $field_key, $value, $post_id );
			} else {
				update_field( $field_name, $value, $post_id );
			}
		}

		// Ensure direct post meta integrity
		update_post_meta( $post_id, $field_name, $value );
		if ( ! empty( $field_key ) ) {
			update_post_meta( $post_id, '_' . $field_name, $field_key );
		}
	}

	/**
	 * Execute Batch Import.
	 *
	 * Performs diff-only updates across both published and draft posts by default,
	 * preserving existing post_status, live slugs, and existing media.
	 *
	 * @param string|null $csv_file_path Optional custom CSV path, falls back to default.
	 * @param bool        $dry_run       If true, logs actions without altering database.
	 * @param array       $options       Optional behavior flags: update_existing_only (bool), preserve_published (bool).
	 * @return array Import summary report
	 */
	public function run_import( $csv_file_path = null, $dry_run = false, array $options = [] ) {
		$update_existing_only = ! empty( $options['update_existing_only'] );
		$preserve_published   = ! empty( $options['preserve_published'] );

		$this->logs = [];
		$this->log( 'Starting Damena Fish Products Batch Import...', 'info' );

		if ( empty( $csv_file_path ) ) {
			$csv_file_path = DAMENA_EWE_PATH . 'includes/importer/data/damena-fish-products.csv';
		}

		$products = $this->parse_csv( $csv_file_path );
		if ( empty( $products ) ) {
			$this->log( 'No valid fish products found in CSV.', 'error' );
			return [
				'success' => false,
				'logs'    => $this->logs,
				'count'   => 0,
			];
		}

		$skipped_csv_note = $this->skipped_csv_rows > 0 ? " ({$this->skipped_csv_rows} non-active row(s) skipped)" : '';
		$this->log( 'Parsed ' . count( $products ) . " active fish products from CSV file{$skipped_csv_note}.", 'info' );

		if ( $dry_run ) {
			$this->log( '[DRY RUN] Simulating field-level diff across publish & draft posts...', 'info' );
			$term_map        = $this->lookup_existing_term_map();
			$pub_count       = 0;
			$draft_count     = 0;
			$created_count   = 0;
			$updated_count   = 0;
			$unchanged_count = 0;
			$missing_skipped = 0;

			foreach ( $products as $prod ) {
				$existing_id     = $this->find_existing_product_id( $prod['title'], $prod['latin_name'], $prod['post_id'], $prod['original_title'] );
				$existing_status = $existing_id > 0 ? get_post_status( $existing_id ) : '';

				if ( 0 === $existing_id && $update_existing_only ) {
					$missing_skipped++;
					$this->log( "[DRY RUN] Skipping missing product (update-only mode): {$prod['title']} ({$prod['latin_name']})", 'warning' );
					continue;
				}

				$effective_status = $existing_id > 0 ? $existing_status : $prod['post_status'];
				if ( 'publish' === $effective_status ) {
					$pub_count++;
				} else {
					$draft_count++;
				}

				if ( 0 === $existing_id ) {
					$created_count++;
					$sources = implode( ', ', $prod['source_slugs'] );
					$types   = implode( ', ', $prod['type_slugs'] );
					$cuts    = implode( ', ', $prod['cut_slugs'] );
					$this->log(
						"[DRY RUN] Create new [{$effective_status}]: {$prod['title']} ({$prod['latin_name']}) - Sources: {$sources} | Types: {$types} | Cuts: {$cuts}",
						'info'
					);
					continue;
				}

				$target_fields = $this->build_target_fields( $prod );
				$only_ff       = ( 'publish' === $existing_status && $preserve_published );
				$diff          = $this->compute_product_diff( $existing_id, $prod, $target_fields, $term_map, $only_ff );

				if ( empty( $diff['changed_labels'] ) ) {
					$unchanged_count++;
					$this->log( "[DRY RUN] Unchanged #{$existing_id} [{$effective_status}]: {$prod['title']}", 'info' );
				} else {
					$updated_count++;
					$fields_list = implode( ', ', $diff['changed_labels'] );
					$this->log( "[DRY RUN] Update #{$existing_id} [{$effective_status}]: {$prod['title']} — changed: {$fields_list}", 'warning' );
				}
			}

			$this->log(
				"[DRY RUN] Summary: {$created_count} to create, {$updated_count} to update, {$unchanged_count} unchanged, {$missing_skipped} skipped (missing), {$this->skipped_csv_rows} skipped (non-active).",
				'info'
			);

			return [
				'success'         => true,
				'dry_run'         => true,
				'count'           => $pub_count + $draft_count,
				'published_count' => $pub_count,
				'draft_count'     => $draft_count,
				'created_count'   => $created_count,
				'updated_count'   => $updated_count,
				'unchanged_count' => $unchanged_count,
				'skipped_count'   => $this->skipped_csv_rows + $missing_skipped,
				'logs'            => $this->logs,
			];
		}

		// 1. Seed Taxonomies
		$term_map = $this->seed_taxonomies();

		// 2. Prepare Elementor Placeholder Image (only attached when product has no featured/gallery image)
		$placeholder_id = $this->get_or_create_placeholder_image();
		$this->log( "Active Elementor Placeholder attachment ID for missing featured & gallery images: {$placeholder_id}", 'info' );

		// 3. Process Products
		$processed_count = 0;
		$published_count = 0;
		$draft_count     = 0;
		$created_count   = 0;
		$updated_count   = 0;
		$unchanged_count = 0;
		$missing_skipped = 0;

		foreach ( $products as $item ) {
			$title      = $item['title'];
			$latin_name = $item['latin_name'];

			$existing_post_id = $this->find_existing_product_id( $title, $latin_name, $item['post_id'], $item['original_title'] );
			if ( 0 === $existing_post_id && $update_existing_only ) {
				$missing_skipped++;
				$this->log( "[Skipped] Missing in DB (update-only mode): '{$title}' ({$latin_name})", 'warning' );
				continue;
			}

			$existing_status = $existing_post_id > 0 ? get_post_status( $existing_post_id ) : '';
			$post_status     = $existing_post_id > 0 ? $existing_status : $item['post_status'];
			$target_fields   = $this->build_target_fields( $item );

			if ( $existing_post_id > 0 ) {
				$only_ff = ( 'publish' === $existing_status && $preserve_published );
				$diff    = $this->compute_product_diff( $existing_post_id, $item, $target_fields, $term_map, $only_ff );

				if ( ! empty( $diff['post_updates'] ) ) {
					$post_args       = $diff['post_updates'];
					$post_args['ID'] = $existing_post_id;
					$update_result   = wp_update_post( $post_args, true );
					if ( is_wp_error( $update_result ) ) {
						$this->log( "[Error] Could not update product '{$title}' (ID: {$existing_post_id}): " . $update_result->get_error_message(), 'error' );
						continue;
					}
				}

				foreach ( $diff['tax_updates'] as $taxonomy => $term_ids ) {
					if ( ! empty( $term_ids ) ) {
						wp_set_object_terms( $existing_post_id, $term_ids, $taxonomy, false );
					}
				}

				foreach ( $diff['scf_updates'] as $field_name => $value ) {
					$this->update_scf_field( $existing_post_id, $field_name, $value );
				}

				// Re-assert multi-term relationships when changed in case SCF taxonomy field saves single select value.
				foreach ( [ 'fish-source', 'fish-cut' ] as $multi_tax ) {
					if ( isset( $diff['tax_updates'][ $multi_tax ] ) && ! empty( $diff['tax_updates'][ $multi_tax ] ) ) {
						wp_set_object_terms( $existing_post_id, $diff['tax_updates'][ $multi_tax ], $multi_tax, false );
					}
				}

				foreach ( $diff['legacy_updates'] as $meta_key => $meta_value ) {
					update_post_meta( $existing_post_id, $meta_key, $meta_value );
				}

				foreach ( $diff['deprecated_to_delete'] as $deprecated_key ) {
					delete_post_meta( $existing_post_id, $deprecated_key );
				}

				$processed_count++;
				if ( 'publish' === $post_status ) {
					$published_count++;
				} else {
					$draft_count++;
				}

				if ( empty( $diff['changed_labels'] ) ) {
					$unchanged_count++;
					$this->log(
						"[{$processed_count}/" . count( $products ) . "] Unchanged '{$title}' (ID: {$existing_post_id}, Status: {$post_status})",
						'info'
					);
				} else {
					$updated_count++;
					$fields_list = implode( ', ', $diff['changed_labels'] );
					$this->log(
						"[{$processed_count}/" . count( $products ) . "] Updated '{$title}' (ID: {$existing_post_id}, Status: {$post_status}) — changed: {$fields_list}",
						'success'
					);
				}
				continue;
			}

			// Create new product post
			$post_args = [
				'post_title'   => $title,
				'post_type'    => 'fish-product',
				'post_status'  => $post_status,
				'post_content' => $target_fields['post_content'],
			];
			if ( ! empty( $item['suggested_slug'] ) ) {
				$post_args['post_name'] = $item['suggested_slug'];
			}

			$post_id = wp_insert_post( $post_args, true );
			if ( is_wp_error( $post_id ) || empty( $post_id ) ) {
				$error_msg = is_wp_error( $post_id ) ? $post_id->get_error_message() : 'Unknown error';
				$this->log( "[Error] Could not create product '{$title}': {$error_msg}", 'error' );
				continue;
			}

			// Associate Taxonomy Terms
			$source_term_ids = ! empty( $item['source_slugs'] ) ? $this->assign_taxonomy_terms( $post_id, 'fish-source', $item['source_slugs'], $term_map ) : [];
			$cut_term_ids    = ! empty( $item['cut_slugs'] ) ? $this->assign_taxonomy_terms( $post_id, 'fish-cut', $item['cut_slugs'], $term_map ) : [];
			if ( ! empty( $item['type_slugs'] ) ) {
				$this->assign_taxonomy_terms( $post_id, 'fish-type', $item['type_slugs'], $term_map );
			}

			// Save SCF Custom Fields
			foreach ( $target_fields as $field_name => $value ) {
				if ( 'post_content' === $field_name ) {
					continue;
				}
				$this->update_scf_field( $post_id, $field_name, $value );
			}
			if ( ! empty( $source_term_ids ) ) {
				$scf_source_value = count( $source_term_ids ) === 1 ? $source_term_ids[0] : $source_term_ids;
				$this->update_scf_field( $post_id, 'source', $scf_source_value );
			}
			if ( ! empty( $cut_term_ids ) ) {
				$this->update_scf_field( $post_id, 'avaliable_cuts', $cut_term_ids );
			}
			$this->cleanup_deprecated_meta( $post_id );

			// Re-assert multi-term relationships in case SCF taxonomy field saves only single select value
			if ( ! empty( $source_term_ids ) ) {
				wp_set_object_terms( $post_id, $source_term_ids, 'fish-source', false );
			}
			if ( ! empty( $cut_term_ids ) ) {
				wp_set_object_terms( $post_id, $cut_term_ids, 'fish-cut', false );
			}

			// Assign Elementor Placeholder image for Featured Image & SCF Gallery only if currently unset
			if ( $placeholder_id > 0 ) {
				$existing_gallery = get_post_meta( $post_id, 'images', true );
				if ( empty( $existing_gallery ) ) {
					$this->update_scf_field( $post_id, 'images', [ $placeholder_id ] );
				}
				if ( ! has_post_thumbnail( $post_id ) ) {
					set_post_thumbnail( $post_id, $placeholder_id );
				}
			}

			// Maintain legacy meta keys for any custom template queries
			update_post_meta( $post_id, 'fish_color', $target_fields['color'] );
			update_post_meta( $post_id, 'fish_texture', $target_fields['texture'] );
			update_post_meta( $post_id, 'flavor', $target_fields['flavour'] );

			$processed_count++;
			$created_count++;
			if ( 'publish' === $post_status ) {
				$published_count++;
			} else {
				$draft_count++;
			}

			$this->log(
				"[{$processed_count}/" . count( $products ) . "] Created new '{$title}' (ID: {$post_id}, Status: {$post_status}) - Sources: " . implode( ', ', $item['source_slugs'] ),
				'success'
			);
		}

		$this->log(
			"Batch import completed! Processed: {$processed_count} ({$published_count} published, {$draft_count} draft) — {$created_count} created, {$updated_count} updated, {$unchanged_count} unchanged, {$missing_skipped} skipped (missing), {$this->skipped_csv_rows} skipped (non-active).",
			'success'
		);

		return [
			'success'         => true,
			'count'           => $processed_count,
			'published_count' => $published_count,
			'draft_count'     => $draft_count,
			'created_count'   => $created_count,
			'updated_count'   => $updated_count,
			'unchanged_count' => $unchanged_count,
			'skipped_count'   => $this->skipped_csv_rows + $missing_skipped,
			'logs'            => $this->logs,
		];
	}

	/**
	 * Locate an existing fish-product post by verified Post ID, Original Title, Title,
	 * scientific name, or base title across active statuses (excluding trash).
	 *
	 * @param string $title
	 * @param string $latin_name
	 * @param int    $csv_post_id
	 * @param string $original_title
	 * @return int Post ID or 0.
	 */
	private function find_existing_product_id( $title, $latin_name, $csv_post_id = 0, $original_title = '' ) {
		$active_statuses = [ 'publish', 'draft', 'pending', 'future', 'private' ];

		// 1. Verified Post ID match (guards against ID collisions across different DB environments)
		if ( $csv_post_id > 0 ) {
			$candidate = get_post( $csv_post_id );
			if ( $candidate && 'fish-product' === $candidate->post_type && in_array( $candidate->post_status, $active_statuses, true ) ) {
				$cand_title = strtolower( trim( (string) $candidate->post_title ) );
				$cand_latin = strtolower( trim( (string) get_post_meta( $csv_post_id, 'latin_name', true ) ) );
				$cand_base  = strtolower( trim( preg_replace( '/\s*\([^)]*\)\s*$/', '', (string) $candidate->post_title ) ) );

				$target_titles = array_filter( [
					strtolower( trim( (string) $title ) ),
					strtolower( trim( (string) $original_title ) ),
				] );
				$target_bases = array_filter( [
					strtolower( trim( preg_replace( '/\s*\([^)]*\)\s*$/', '', (string) $title ) ) ),
					strtolower( trim( preg_replace( '/\s*\([^)]*\)\s*$/', '', (string) $original_title ) ) ),
				] );
				$target_latin = strtolower( trim( (string) $latin_name ) );

				if (
					in_array( $cand_title, $target_titles, true )
					|| ( '' !== $cand_base && in_array( $cand_base, $target_bases, true ) )
					|| ( '' !== $target_latin && '' !== $cand_latin && $cand_latin === $target_latin )
				) {
					return (int) $csv_post_id;
				}
			}
		}

		// 2. Exact title matches (Original Title first so renamed drafts match reliably)
		$exact_titles = array_values( array_unique( array_filter( [
			trim( (string) $original_title ),
			trim( (string) $title ),
		] ) ) );

		foreach ( $exact_titles as $lookup_title ) {
			$title_query = new \WP_Query( [
				'post_type'      => 'fish-product',
				'post_status'    => $active_statuses,
				'title'          => $lookup_title,
				'posts_per_page' => 1,
				'no_found_rows'  => true,
				'fields'         => 'ids',
			] );

			if ( ! empty( $title_query->posts ) ) {
				return (int) $title_query->posts[0];
			}
		}

		// 3. Scientific name meta fallback
		if ( '' !== $latin_name ) {
			$meta_query = new \WP_Query( [
				'post_type'      => 'fish-product',
				'post_status'    => $active_statuses,
				'posts_per_page' => 1,
				'no_found_rows'  => true,
				'meta_query'     => [
					[
						'key'   => 'latin_name',
						'value' => $latin_name,
					],
				],
				'fields'         => 'ids',
			] );

			if ( ! empty( $meta_query->posts ) ) {
				return (int) $meta_query->posts[0];
			}
		}

		// 4. Base title fallback (strips trailing parenthetical local name)
		$base_candidates = array_values( array_unique( array_filter( [
			trim( preg_replace( '/\s*\([^)]*\)\s*$/', '', (string) $original_title ) ),
			trim( preg_replace( '/\s*\([^)]*\)\s*$/', '', (string) $title ) ),
		] ) ) );

		foreach ( $base_candidates as $base_title ) {
			if ( in_array( $base_title, $exact_titles, true ) ) {
				continue;
			}
			$base_query = new \WP_Query( [
				'post_type'      => 'fish-product',
				'post_status'    => $active_statuses,
				'title'          => $base_title,
				'posts_per_page' => 1,
				'no_found_rows'  => true,
				'fields'         => 'ids',
			] );

			if ( ! empty( $base_query->posts ) ) {
				return (int) $base_query->posts[0];
			}
		}

		return 0;
	}

	/**
	 * Map taxonomy slugs to term IDs and assign them to a post.
	 *
	 * @param int    $post_id
	 * @param string $taxonomy
	 * @param array  $slugs
	 * @param array  $term_map
	 * @return array<int, int> Assigned term IDs.
	 */
	private function assign_taxonomy_terms( $post_id, $taxonomy, array $slugs, array $term_map ) {
		$term_ids = [];
		foreach ( $slugs as $slug ) {
			if ( isset( $term_map[ $taxonomy ][ $slug ] ) ) {
				$term_ids[] = (int) $term_map[ $taxonomy ][ $slug ];
			}
		}
		if ( ! empty( $term_ids ) ) {
			wp_set_object_terms( $post_id, $term_ids, $taxonomy, false );
		}
		return $term_ids;
	}
}
