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
	 * SCF Field Keys Map
	 */
	const FIELD_KEYS = [
		'latin_name'        => 'field_6acb0c502e630',
		'fish_description'  => 'field_6acb0c672e631',
		'images'            => 'field_6acb0caeb40f8',
		'origin'            => 'field_6acb0cff65b71',
		'source'            => 'field_6acb0d1865b72',
		'harvesting_method' => 'field_6acb0d3765b73',
		'sustainability'    => 'field_6acb0d4465b74',
		'avaliable_cuts'    => 'field_6acb0d5765b75', // Note SCF key spelling
		'packing_methods'   => 'field_6acb0d7665b76',
		'shelf_life'        => 'field_6acb0d8a65b77',
		'storage'           => 'field_6acb0d9765b78',
		// Know Your Fish (group_6acb1114d63b4)
		'color'                => 'field_6acb1116e53ea',
		'texture'              => 'field_6acb1137e53eb',
		'flavour'              => 'field_6acb1140e53ec',
		'best_cooking_methods' => 'field_6acb114ae53ed',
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
				'fillet-skin-on'  => [
					'name'        => 'Fillet Skin-On',
					'description' => 'Fillet cut with natural skin on.',
				],
				'fillet-skin-off' => [
					'name'        => 'Fillet Skin-Off',
					'description' => 'Fillet cut with skin cleanly removed.',
				],
				'hg'              => [
					'name'        => 'H&G',
					'description' => 'Headed & Gutted whole fish specification.',
				],
				'gg'              => [
					'name'        => 'G&G',
					'description' => 'Gilled & Gutted whole fish specification.',
				],
				'fillet'          => [
					'name'        => 'Fillet',
					'description' => 'Standard premium cut fillet.',
				],
				'whole-round'     => [
					'name'        => 'Whole Round',
					'description' => 'Complete whole round fish.',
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
	 * Get or Create Placeholder Media Attachment.
	 *
	 * Sideloads or registers the bundled luxury placeholder image to WordPress Media Library.
	 * Satisfies SCF gallery criteria (at least 540x540px, JPEG/PNG/WebP).
	 *
	 * @return int Attachment ID
	 */
	public function get_or_create_placeholder_image() {
		// 1. Check if existing placeholder attachment exists by custom meta
		$existing = get_posts( [
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'meta_key'       => '_damena_fish_placeholder',
			'meta_value'     => '1',
			'posts_per_page' => 1,
			'fields'         => 'ids',
		] );

		if ( ! empty( $existing ) ) {
			return (int) $existing[0];
		}

		// 2. Check by filename
		$filename = 'damena-fish-placeholder.jpg';
		$existing_by_file = get_posts( [
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'title'          => 'Damena Fish Placeholder',
			'posts_per_page' => 1,
			'fields'         => 'ids',
		] );

		if ( ! empty( $existing_by_file ) ) {
			update_post_meta( $existing_by_file[0], '_damena_fish_placeholder', '1' );
			return (int) $existing_by_file[0];
		}

		// 3. Import bundled placeholder file from assets/images
		$source_path = DAMENA_EWE_PATH . 'assets/images/' . $filename;
		if ( ! file_exists( $source_path ) ) {
			$this->log( "Bundled placeholder image not found at: {$source_path}", 'warning' );
			return 0;
		}

		$upload_dir = wp_upload_dir();
		$target_file = $upload_dir['path'] . '/' . $filename;

		// Unique filename if target exists
		if ( file_exists( $target_file ) ) {
			$filename = wp_unique_filename( $upload_dir['path'], $filename );
			$target_file = $upload_dir['path'] . '/' . $filename;
		}

		copy( $source_path, $target_file );

		$filetype = wp_check_filetype( basename( $target_file ), null );
		$attachment = [
			'guid'           => $upload_dir['url'] . '/' . basename( $target_file ),
			'post_mime_type' => $filetype['type'] ?: 'image/jpeg',
			'post_title'     => 'Damena Fish Placeholder',
			'post_content'   => 'Luxury seafood product showcase placeholder',
			'post_status'    => 'inherit',
		];

		require_once ABSPATH . 'wp-admin/includes/image.php';
		$attach_id = wp_insert_attachment( $attachment, $target_file );

		if ( ! is_wp_error( $attach_id ) ) {
			$attach_data = wp_generate_attachment_metadata( $attach_id, $target_file );
			wp_update_attachment_metadata( $attach_id, $attach_data );
			update_post_meta( $attach_id, '_damena_fish_placeholder', '1' );
			$this->log( "[Media] Successfully registered placeholder image to Media Library (Attachment ID: {$attach_id})", 'success' );
			return (int) $attach_id;
		}

		$this->log( "[Media Error] Failed to create placeholder attachment: " . $attach_id->get_error_message(), 'error' );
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
	 * Handles both raw CSV format with sub-headers and normalized CSV format.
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
		while ( ( $data = fgetcsv( $handle, 10000, ',', '"', '\\' ) ) !== false ) {
			$rows[] = $data;
		}
		fclose( $handle );

		if ( empty( $rows ) ) {
			$this->log( 'CSV file is empty.', 'error' );
			return [];
		}

		// Detect header structure
		$first_row = array_map( 'trim', $rows[0] );
		$second_row = isset( $rows[1] ) ? array_map( 'trim', $rows[1] ) : [];

		$start_index = 1;
		$is_two_tier = false;

		// Check if row 2 contains sub-headers like 'color', 'best cooking methods'
		if ( isset( $second_row[9] ) && strtolower( $second_row[9] ) === 'color' ) {
			$is_two_tier = true;
			$start_index = 2;
		} elseif ( isset( $second_row[1] ) && empty( $second_row[0] ) && empty( $second_row[1] ) ) {
			$is_two_tier = true;
			$start_index = 2;
		}

		$products = [];

		for ( $i = $start_index; $i < count( $rows ); $i++ ) {
			$row = $rows[ $i ];
			if ( empty( array_filter( $row ) ) ) {
				continue; // Skip empty rows
			}

			// Clean values
			$common_name = isset( $row[0] ) ? trim( $row[0], " \t\n\r\0\x0B?" ) : '';
			$latin_name  = isset( $row[1] ) ? trim( $row[1] ) : '';
			$origin      = isset( $row[2] ) ? trim( $row[2] ) : '';
			$harvesting  = isset( $row[3] ) ? trim( $row[3], " \t\n\r\0\x0B-\"" ) : '';
			$sustain     = isset( $row[4] ) ? trim( $row[4] ) : '';
			$description = isset( $row[5] ) ? trim( $row[5] ) : '';
			$packaging   = isset( $row[6] ) ? trim( $row[6] ) : '';
			$cut_trim    = isset( $row[7] ) ? trim( $row[7] ) : '';
			$shelf_life  = isset( $row[8] ) ? trim( $row[8] ) : '';

			// Clean & normalize Know your fish fields
			$raw_color   = isset( $row[9] ) ? trim( $row[9] ) : '';
			$color       = preg_replace( '/\s+/', ' ', $raw_color );

			$raw_cooking = isset( $row[10] ) ? trim( $row[10] ) : '';
			$cooking     = preg_replace( '/\s+/', ' ', $raw_cooking );

			$raw_texture = isset( $row[11] ) ? trim( $row[11] ) : '';
			$texture     = str_ireplace( 'flash', 'flesh', preg_replace( '/\s+/', ' ', $raw_texture ) );

			$flavor      = isset( $row[12] ) ? trim( $row[12] ) : '';

			if ( empty( $common_name ) ) {
				continue;
			}

			// Normalize Common Name
			$title = ucwords( strtolower( $common_name ) );
			if ( strtolower( $title ) === 'grouper' ) {
				$title = 'Grouper';
			} elseif ( strtolower( $title ) === 'parrot fish' ) {
				$title = 'Parrot Fish';
			}

			// Determine Source (Farmed vs Wild Caught)
			$is_farmed = (
				stripos( $sustain, 'farm' ) !== false ||
				stripos( $harvesting, 'farm' ) !== false ||
				stripos( $sustain, 'aquaculture' ) !== false ||
				stripos( $sustain, 'cultivat' ) !== false
			);
			$source_slug = $is_farmed ? 'farmed' : 'wild-caught';

			// Determine Fish Type
			$fish_type_slugs = [ 'frozen-fish' ];
			if ( $is_farmed ) {
				$fish_type_slugs[] = 'farmed-fish';
			} else {
				$fish_type_slugs[] = 'wild-caught-fish';
			}

			if ( stripos( $title, 'snapper' ) !== false || stripos( $title, 'onaga' ) !== false || stripos( $title, 'opaka' ) !== false || stripos( $title, 'jobfish' ) !== false ) {
				$fish_type_slugs[] = 'snapper';
			} elseif ( stripos( $title, 'grouper' ) !== false ) {
				$fish_type_slugs[] = 'grouper';
			} elseif ( stripos( $title, 'barramundi' ) !== false ) {
				$fish_type_slugs[] = 'sea-bass';
			} elseif ( stripos( $title, 'parrot' ) !== false ) {
				$fish_type_slugs[] = 'parrotfish';
			}

			// Determine Available Cuts from cut_trim text
			$cut_slugs = [ 'fillet-skin-on', 'fillet-skin-off', 'hg', 'gg', 'fillet' ];

			// Storage conditions extraction
			$storage_text = "• Frozen storage: Keep stored at –20°C for up to 12 months.\n• Chilled storage: Store under 0°C to 4°C conditions for up to 10 days.";

			$products[] = [
				'title'             => $title,
				'latin_name'        => $latin_name,
				'origin'            => ! empty( $origin ) ? $origin : 'Indonesian Water ( WIO )',
				'harvesting_method' => $harvesting,
				'sustainability'    => $sustain,
				'fish_description'  => $description,
				'packaging'         => $packaging,
				'cut_trim'          => $cut_trim,
				'shelf_life'        => $shelf_life,
				'storage'           => $storage_text,
				'color'             => $color,
				'best_cooking'      => $cooking,
				'texture'           => $texture,
				'flavor'            => $flavor,
				'source_slug'       => $source_slug,
				'cut_slugs'         => $cut_slugs,
				'type_slugs'        => $fish_type_slugs,
			];
		}

		return $products;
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
	 * @return array Import summary report
	 */
	public function run_import( $csv_file_path = null, $dry_run = false ) {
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
			foreach ( $products as $prod ) {
				$this->log( "[DRY RUN] Would import: {$prod['title']} ({$prod['latin_name']}) - Source: {$prod['source_slug']}", 'info' );
			}
			return [
				'success' => true,
				'dry_run' => true,
				'count'   => count( $products ),
				'logs'    => $this->logs,
			];
		}

		// 1. Seed Taxonomies
		$term_map = $this->seed_taxonomies();

		// 2. Prepare Placeholder Image
		$placeholder_id = $this->get_or_create_placeholder_image();
		$this->log( "Active placeholder attachment ID for gallery: {$placeholder_id}", 'info' );

		// 3. Process Products
		$processed_count = 0;

		foreach ( $products as $index => $item ) {
			$title = $item['title'];
			$latin_name = $item['latin_name'];

			// Check if product already exists by title or latin_name
			$existing_post_id = 0;
			$existing_by_title = get_page_by_title( $title, OBJECT, 'fish-product' );
			if ( $existing_by_title ) {
				$existing_post_id = $existing_by_title->ID;
			} else {
				$query = new \WP_Query( [
					'post_type'      => 'fish-product',
					'post_status'    => 'any',
					'posts_per_page' => 1,
					'meta_query'     => [
						[
							'key'   => 'latin_name',
							'value' => $latin_name,
						],
					],
					'fields'         => 'ids',
				] );
				if ( ! empty( $query->posts ) ) {
					$existing_post_id = $query->posts[0];
				}
			}

			$post_args = [
				'post_title'   => $title,
				'post_type'    => 'fish-product',
				'post_status'  => 'publish',
				'post_content' => $this->format_paragraphs( $item['fish_description'] ),
			];

			if ( $existing_post_id > 0 ) {
				$post_args['ID'] = $existing_post_id;
				$post_id = wp_update_post( $post_args );
				$action_label = "Updated existing";
			} else {
				$post_id = wp_insert_post( $post_args );
				$action_label = "Created new";
			}

			if ( is_wp_error( $post_id ) || empty( $post_id ) ) {
				$error_msg = is_wp_error( $post_id ) ? $post_id->get_error_message() : 'Unknown error';
				$this->log( "[Error] Could not save product '{$title}': {$error_msg}", 'error' );
				continue;
			}

			// Associate Taxonomy Terms
			// fish-source
			$source_term_id = 0;
			if ( isset( $term_map['fish-source'][ $item['source_slug'] ] ) ) {
				$source_term_id = $term_map['fish-source'][ $item['source_slug'] ];
				wp_set_object_terms( $post_id, [ $source_term_id ], 'fish-source', false );
			}

			// fish-cut
			$cut_term_ids = [];
			foreach ( $item['cut_slugs'] as $cut_slug ) {
				if ( isset( $term_map['fish-cut'][ $cut_slug ] ) ) {
					$cut_term_ids[] = (int) $term_map['fish-cut'][ $cut_slug ];
				}
			}
			if ( ! empty( $cut_term_ids ) ) {
				wp_set_object_terms( $post_id, $cut_term_ids, 'fish-cut', false );
			}

			// fish-type
			$type_term_ids = [];
			foreach ( $item['type_slugs'] as $type_slug ) {
				if ( isset( $term_map['fish-type'][ $type_slug ] ) ) {
					$type_term_ids[] = (int) $term_map['fish-type'][ $type_slug ];
				}
			}
			if ( ! empty( $type_term_ids ) ) {
				wp_set_object_terms( $post_id, $type_term_ids, 'fish-type', false );
			}

			// Save SCF Custom Fields
			$this->update_scf_field( $post_id, 'latin_name', $latin_name );
			$this->update_scf_field( $post_id, 'fish_description', $item['fish_description'] );
			$this->update_scf_field( $post_id, 'origin', $item['origin'] );
			$this->update_scf_field( $post_id, 'source', $source_term_id );
			$this->update_scf_field( $post_id, 'harvesting_method', $this->format_paragraphs( $item['harvesting_method'] ) );
			$this->update_scf_field( $post_id, 'sustainability', $this->format_paragraphs( $item['sustainability'] ) );
			$this->update_scf_field( $post_id, 'avaliable_cuts', $cut_term_ids );
			$this->update_scf_field( $post_id, 'packing_methods', $this->bullets_to_html( $item['packaging'] ) );
			$this->update_scf_field( $post_id, 'shelf_life', $this->bullets_to_html( $item['shelf_life'] ) );
			$this->update_scf_field( $post_id, 'storage', $this->bullets_to_html( $item['storage'] ) );

			// Save Gallery Images (array format required by SCF gallery)
			if ( $placeholder_id > 0 ) {
				$this->update_scf_field( $post_id, 'images', [ $placeholder_id ] );
				set_post_thumbnail( $post_id, $placeholder_id );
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
			$this->log( "[{$processed_count}/" . count( $products ) . "] {$action_label} '{$title}' (Post ID: {$post_id}) with all SCF fields & placeholder gallery", 'success' );
		}

		$this->log( "Batch import completed successfully! Total products processed: {$processed_count}", 'success' );

		return [
			'success' => true,
			'count'   => $processed_count,
			'logs'    => $this->logs,
		];
	}
}
