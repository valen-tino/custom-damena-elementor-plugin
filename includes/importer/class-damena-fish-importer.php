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
	 * Ensure Taxonomies Terms are Populated.
	 *
	 * Creates all required terms for fish-source, fish-cut, and fish-type taxonomies.
	 *
	 * @return array Map of taxonomy => [ slug => term_id ]
	 */
	public function seed_taxonomies() {
		$taxonomy_data = [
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
					'description' => 'Lates Calcarifer (Asian Sea Bass / Barramundi).',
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

		$term_map = [];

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
	 * Supports header-mapped 18-column expanded CSV (plus 17-column raw sheets with
	 * sub-headers and typo aliases) as well as legacy 13-column CSV uploads.
	 *
	 * @param string $csv_path Path to CSV file
	 * @return array List of parsed product records
	 */
	public function parse_csv( $csv_path ) {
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
		$products    = [];

		for ( $i = $start_index; $i < count( $rows ); $i++ ) {
			$row = $rows[ $i ];
			if ( empty( array_filter( $row, static function ( $cell ) { return '' !== trim( (string) $cell ); } ) ) ) {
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
				'title'                  => $title,
				'latin_name'             => $latin_name,
				'post_status'            => $post_status,
				'origin'                 => ! empty( $origin ) ? $origin : 'Indonesian Water ( WIO )',
				'harvesting_method'      => $harvesting,
				'sustainability'         => $sustain,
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
	 * Detect CSV header schema (expanded header-mapped vs. legacy positional 13-col).
	 *
	 * @param array $rows Raw CSV rows.
	 * @return array{header_map: array<string, int>, start_index: int, is_legacy: bool}
	 */
	private function detect_csv_schema( array $rows ) {
		$first_row  = array_map( 'trim', $rows[0] );
		$second_row = isset( $rows[1] ) ? array_map( 'trim', $rows[1] ) : [];

		$aliases = [
			'common name'          => 'common_name',
			'scientific name'      => 'latin_name',
			'post status'          => 'post_status',
			'catch source'         => 'catch_source',
			'fish type'            => 'fish_type',
			'website label'        => 'website_label',
			'country origin'       => 'origin',
			'country oroigin'      => 'origin',
			'origin'               => 'origin',
			'harvesting method'    => 'harvesting_method',
			'sustainability'       => 'sustainability',
			'fish description'     => 'fish_description',
			'packaging fresh'      => 'packaging_fresh',
			'packaging frozen'     => 'packaging_frozen',
			'packaging'            => 'packaging_fresh',
			'cut & trim'           => 'cut_trim',
			'shelf life fresh'     => 'shelf_life_fresh',
			'shelf life frozen'    => 'shelf_life_frozen',
			'shelf life'           => 'shelf_life_fresh',
			'color'                => 'color',
			'known your fish color' => 'color',
			'best cooking methods' => 'best_cooking_methods',
			'texture'              => 'texture',
			'texutre'              => 'texture',
			'flavor'               => 'flavor',
			'flavour'              => 'flavor',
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

		$is_expanded = isset( $header_map['catch_source'] )
			|| isset( $header_map['fish_type'] )
			|| isset( $header_map['post_status'] )
			|| isset( $header_map['shelf_life_fresh'] )
			|| isset( $header_map['shelf_life_frozen'] )
			|| isset( $header_map['packaging_frozen'] );

		return [
			'header_map'  => $header_map,
			'start_index' => $start_index,
			'is_legacy'   => ! $is_expanded,
		];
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
	 * @param string|null $csv_file_path Optional custom CSV path, falls back to default.
	 * @param bool        $dry_run       If true, logs actions without altering database.
	 * @param array       $options       Optional behavior flags: update_existing_only (bool), preserve_published (bool).
	 * @return array Import summary report
	 */
	public function run_import( $csv_file_path = null, $dry_run = false, array $options = [] ) {
		$update_existing_only = ! empty( $options['update_existing_only'] );
		$preserve_published   = ! isset( $options['preserve_published'] ) || (bool) $options['preserve_published'];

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

		$this->log( "Parsed " . count( $products ) . " fish products from CSV file.", 'info' );

		if ( $dry_run ) {
			$this->log( '[DRY RUN] Simulating taxonomy generation and product imports...', 'info' );
			$pub_count   = 0;
			$draft_count = 0;
			foreach ( $products as $prod ) {
				$existing_id     = $this->find_existing_product_id( $prod['title'], $prod['latin_name'] );
				$existing_status = $existing_id > 0 ? get_post_status( $existing_id ) : '';

				if ( 0 === $existing_id && $update_existing_only ) {
					$this->log( "[DRY RUN] Skipping missing product (update-only mode): {$prod['title']} ({$prod['latin_name']})", 'warning' );
					continue;
				}

				$effective_status = $existing_id > 0 ? $existing_status : $prod['post_status'];
				if ( 'publish' === $effective_status ) {
					$pub_count++;
				} else {
					$draft_count++;
				}
				$mode_note = ( $existing_id > 0 && 'publish' === $existing_status && $preserve_published )
					? "Preserve published #{$existing_id} (Fresh/Frozen fields only)"
					: ( $existing_id > 0 ? "Update #{$existing_id} (keep {$effective_status})" : "Create new [{$effective_status}]" );
				$sources   = implode( ', ', $prod['source_slugs'] );
				$types     = implode( ', ', $prod['type_slugs'] );
				$cuts      = implode( ', ', $prod['cut_slugs'] );
				$this->log(
					"[DRY RUN] {$mode_note}: {$prod['title']} ({$prod['latin_name']}) - Sources: {$sources} | Types: {$types} | Cuts: {$cuts}",
					'info'
				);
			}
			return [
				'success'         => true,
				'dry_run'         => true,
				'count'           => $pub_count + $draft_count,
				'published_count' => $pub_count,
				'draft_count'     => $draft_count,
				'logs'            => $this->logs,
			];
		}

		// 1. Seed Taxonomies
		$term_map = $this->seed_taxonomies();

		// 2. Prepare Elementor Placeholder Image
		$placeholder_id = $this->get_or_create_placeholder_image();
		$this->log( "Active Elementor Placeholder attachment ID for featured & gallery image: {$placeholder_id}", 'info' );

		// 3. Process Products
		$processed_count = 0;
		$published_count = 0;
		$draft_count     = 0;

		foreach ( $products as $item ) {
			$title       = $item['title'];
			$latin_name  = $item['latin_name'];

			$existing_post_id = $this->find_existing_product_id( $title, $latin_name );
			if ( 0 === $existing_post_id && $update_existing_only ) {
				$this->log( "[Skipped] Missing in DB (update-only mode): '{$title}' ({$latin_name})", 'warning' );
				continue;
			}

			// Always preserve existing post_status so batch import never alters published/draft visibility
			$existing_status = $existing_post_id > 0 ? get_post_status( $existing_post_id ) : '';
			$post_status     = $existing_post_id > 0 ? $existing_status : $item['post_status'];

			// For published products under preserve_published mode, ONLY sync the new Fresh/Frozen fields
			if ( $existing_post_id > 0 && 'publish' === $existing_status && $preserve_published ) {
				$this->update_scf_field( $existing_post_id, 'fresh_packing_methods', $this->bullets_to_html( $item['fresh_packing_methods'] ) );
				$this->update_scf_field( $existing_post_id, 'frozen_packing_methods', $this->bullets_to_html( $item['frozen_packing_methods'] ) );
				$this->update_scf_field( $existing_post_id, 'fresh_shelf_life', $this->bullets_to_html( $item['fresh_shelf_life'] ) );
				$this->update_scf_field( $existing_post_id, 'frozen_shelf_life', $this->bullets_to_html( $item['frozen_shelf_life'] ) );
				$this->cleanup_deprecated_meta( $existing_post_id );

				$processed_count++;
				$published_count++;
				$existing_title = get_the_title( $existing_post_id );
				$this->log(
					"[{$processed_count}/" . count( $products ) . "] Updated Fresh/Frozen fields only for published '{$existing_title}' (ID: {$existing_post_id})",
					'success'
				);
				continue;
			}

			$post_args = [
				'post_title'   => $title,
				'post_type'    => 'fish-product',
				'post_status'  => $post_status,
				'post_content' => $this->format_paragraphs( $item['fish_description'] ),
			];

			if ( $existing_post_id > 0 ) {
				$post_args['ID'] = $existing_post_id;
				$post_id         = wp_update_post( $post_args );
				$action_label    = 'Updated existing';
			} else {
				$post_id      = wp_insert_post( $post_args );
				$action_label = 'Created new';
			}

			if ( is_wp_error( $post_id ) || empty( $post_id ) ) {
				$error_msg = is_wp_error( $post_id ) ? $post_id->get_error_message() : 'Unknown error';
				$this->log( "[Error] Could not save product '{$title}': {$error_msg}", 'error' );
				continue;
			}

			// Associate Taxonomy Terms
			$source_term_ids = $this->assign_taxonomy_terms( $post_id, 'fish-source', $item['source_slugs'], $term_map );
			$cut_term_ids    = $this->assign_taxonomy_terms( $post_id, 'fish-cut', $item['cut_slugs'], $term_map );
			$this->assign_taxonomy_terms( $post_id, 'fish-type', $item['type_slugs'], $term_map );

			// Save SCF Custom Fields
			$this->update_scf_field( $post_id, 'latin_name', $latin_name );
			$this->update_scf_field( $post_id, 'fish_description', $item['fish_description'] );
			$this->update_scf_field( $post_id, 'origin', $item['origin'] );
			$scf_source_value = count( $source_term_ids ) === 1 ? $source_term_ids[0] : $source_term_ids;
			$this->update_scf_field( $post_id, 'source', $scf_source_value );
			$this->update_scf_field( $post_id, 'harvesting_method', $this->format_paragraphs( $item['harvesting_method'] ) );
			$this->update_scf_field( $post_id, 'sustainability', $this->format_paragraphs( $item['sustainability'] ) );
			$this->update_scf_field( $post_id, 'avaliable_cuts', $cut_term_ids );
			$this->update_scf_field( $post_id, 'fresh_packing_methods', $this->bullets_to_html( $item['fresh_packing_methods'] ) );
			$this->update_scf_field( $post_id, 'frozen_packing_methods', $this->bullets_to_html( $item['frozen_packing_methods'] ) );
			$this->update_scf_field( $post_id, 'fresh_shelf_life', $this->bullets_to_html( $item['fresh_shelf_life'] ) );
			$this->update_scf_field( $post_id, 'frozen_shelf_life', $this->bullets_to_html( $item['frozen_shelf_life'] ) );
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

			// Save Know your fish (group_6acb1114d63b4) SCF fields
			$this->update_scf_field( $post_id, 'color', $item['color'] );
			$this->update_scf_field( $post_id, 'texture', $item['texture'] );
			$this->update_scf_field( $post_id, 'flavour', $item['flavor'] );
			$this->update_scf_field( $post_id, 'best_cooking_methods', $item['best_cooking'] );

			// Also maintain legacy meta keys for any custom template queries
			update_post_meta( $post_id, 'fish_color', $item['color'] );
			update_post_meta( $post_id, 'fish_texture', $item['texture'] );
			update_post_meta( $post_id, 'flavor', $item['flavor'] );

			$processed_count++;
			if ( 'publish' === $post_status ) {
				$published_count++;
			} else {
				$draft_count++;
			}

			$this->log(
				"[{$processed_count}/" . count( $products ) . "] {$action_label} '{$title}' (ID: {$post_id}, Status: {$post_status}) - Sources: " . implode( ', ', $item['source_slugs'] ),
				'success'
			);
		}

		$this->log( "Batch import completed! Processed: {$processed_count} ({$published_count} published, {$draft_count} draft).", 'success' );

		return [
			'success'         => true,
			'count'           => $processed_count,
			'published_count' => $published_count,
			'draft_count'     => $draft_count,
			'logs'            => $this->logs,
		];
	}

	/**
	 * Locate an existing fish-product post by exact title or scientific name across any status.
	 *
	 * @param string $title
	 * @param string $latin_name
	 * @return int Post ID or 0.
	 */
	private function find_existing_product_id( $title, $latin_name ) {
		$active_statuses = [ 'publish', 'draft', 'pending', 'future', 'private' ];

		$title_query = new \WP_Query( [
			'post_type'      => 'fish-product',
			'post_status'    => $active_statuses,
			'title'          => $title,
			'posts_per_page' => 1,
			'no_found_rows'  => true,
			'fields'         => 'ids',
		] );

		if ( ! empty( $title_query->posts ) ) {
			return (int) $title_query->posts[0];
		}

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

		$base_title = trim( preg_replace( '/\s*\([^)]*\)\s*$/', '', (string) $title ) );
		if ( '' !== $base_title && $base_title !== $title ) {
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
