<?php
namespace Damena_Elementor_Widgets\Forms;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Damena Contact & Quote Form Hijacker
 *
 * Intercepts the two Elementor Pro (PRO Elements) Form widgets on /contact-us/
 * by Form ID (`request_a_quote` and `contact_us`) without modifying PRO Elements
 * core files, preserving native Email, File Upload, Honeypot, and Collect
 * Submissions actions while adding:
 * - Authoritative mandatory/optional field rules (SSR + AJAX).
 * - Paired Country Dial-Code selector (+62 Indonesia default) + E.164 normalization.
 * - Strict client + server validation for emails, websites, social media links, phones, and selects.
 * - Optional IP-ban bridge to Damena_Form_Guard when Elementor honeypots trigger.
 */
class Damena_Contact_Forms {

	/**
	 * Target Elementor Form IDs managed by this module.
	 */
	const TARGET_FORM_IDS = [ 'request_a_quote', 'contact_us' ];

	/**
	 * Single instance.
	 *
	 * @var Damena_Contact_Forms|null
	 */
	private static $instance = null;

	/**
	 * Track whether assets have been enqueued for the current request.
	 *
	 * @var bool
	 */
	private $assets_enqueued = false;

	/**
	 * Normalized field values captured during validation for downstream actions.
	 *
	 * @var array<string, array<string, string>>
	 */
	private $normalized_values = [];

	/**
	 * Get Instance.
	 *
	 * @return Damena_Contact_Forms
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
		// Prevent full-page caches from serving stale nonces or form guard tokens.
		add_action( 'template_redirect', [ $this, 'prevent_contact_page_caching' ], 1 );

		// Scope duplicate Elementor #form-field-* IDs by form_id when multiple forms share a page.
		add_filter( 'elementor/widget/render_content', [ $this, 'scope_form_field_ids' ], 10, 2 );

		// Prevent Elementor Element Cache from serving stale HTML for hijacked forms.
		add_filter( 'elementor/element/is_dynamic_content', [ $this, 'mark_forms_dynamic' ], 10, 3 );

		// Apply field rules & placeholder options before Form::render() builds attributes.
		add_filter( 'elementor/frontend/builder_content_data', [ $this, 'filter_builder_content_data' ], 10, 2 );

		// Enqueue assets, add form classes/attributes, and enhance individual fields on render.
		add_action( 'elementor-pro/forms/pre_render', [ $this, 'on_form_pre_render' ], 10, 2 );
		add_filter( 'elementor_pro/forms/render/item', [ $this, 'filter_render_item' ], 10, 3 );
		add_filter( 'elementor_pro/forms/render/item/tel', [ $this, 'filter_render_tel_item' ], 10, 3 );
		add_action( 'elementor_pro/forms/render_field/damena_tel', [ $this, 'render_phone_field' ], 10, 3 );

		// Server-side validation & normalization (runs before Email / Collect Submissions).
		add_action( 'elementor_pro/forms/validation/tel', [ $this, 'bypass_default_tel_validation' ], 5, 3 );
		add_action( 'elementor_pro/forms/validation', [ $this, 'validate_form_submission' ], 10, 2 );
		add_filter( 'elementor_pro/forms/record/actions_before', [ $this, 'apply_normalized_record_values' ], 10, 2 );
	}

	/**
	 * Check whether a Form ID is one of the hijacked forms.
	 *
	 * @param string $form_id Elementor Form ID.
	 * @return bool
	 */
	public static function is_target_form( $form_id ) {
		return is_string( $form_id ) && in_array( $form_id, self::TARGET_FORM_IDS, true );
	}

	/**
	 * Disable full-page caching on pages containing Damena contact/quote forms.
	 */
	public function prevent_contact_page_caching() {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}

		$should_nocache = is_page( 'contact-us' );
		if ( ! $should_nocache && is_singular() ) {
			$post_id = (int) get_queried_object_id();
			if ( $post_id > 0 ) {
				$raw_data = get_post_meta( $post_id, '_elementor_data', true );
				if ( is_string( $raw_data ) && '' !== $raw_data ) {
					foreach ( self::TARGET_FORM_IDS as $target_id ) {
						if ( false !== strpos( $raw_data, $target_id ) ) {
							$should_nocache = true;
							break;
						}
					}
				}
			}
		}

		if ( ! $should_nocache ) {
			return;
		}

		if ( class_exists( '\\Damena_Elementor_Widgets\\Accounts\\Damena_Buyer_Accounts' ) ) {
			\Damena_Elementor_Widgets\Accounts\Damena_Buyer_Accounts::send_no_cache_headers();
		} else {
			if ( ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true );
			}
			if ( ! headers_sent() ) {
				nocache_headers();
				header( 'X-LiteSpeed-Cache-Control: no-cache' );
			}
		}
	}

	/**
	 * Prefix Elementor's generic #form-field-* IDs and label `for` attributes by form_id
	 * so multiple target forms on /contact-us/ never emit duplicate HTML element IDs.
	 *
	 * @param string                 $widget_content Rendered widget HTML.
	 * @param \Elementor\Widget_Base $widget         Widget instance.
	 * @return string
	 */
	public function scope_form_field_ids( $widget_content, $widget ) {
		if ( ! is_string( $widget_content ) || '' === $widget_content || ! is_object( $widget ) || ! method_exists( $widget, 'get_name' ) ) {
			return $widget_content;
		}
		if ( 'form' !== $widget->get_name() || ! method_exists( $widget, 'get_settings_for_display' ) ) {
			return $widget_content;
		}

		$form_id = (string) $widget->get_settings_for_display( 'form_id' );
		if ( ! self::is_target_form( $form_id ) ) {
			return $widget_content;
		}

		$prefix = sanitize_html_class( $form_id ) . '--';
		return preg_replace_callback(
			'~\b(id|for)=(["\'])(form-field-[^"\']+)\2~i',
			function ( $matches ) use ( $prefix ) {
				return $matches[1] . '=' . $matches[2] . esc_attr( $prefix . $matches[3] ) . $matches[2];
			},
			$widget_content
		);
	}

	/**
	 * Authoritative field configuration for both hijacked forms.
	 *
	 * @return array<string, array<string, array<string, mixed>>>
	 */
	public static function get_form_schemas() {
		$schemas = [
			'request_a_quote' => [
				'full_name' => [
					'label'        => 'Full name',
					'type'         => 'text',
					'required'     => true,
					'validator'    => 'text',
					'min_length'   => 2,
					'max_length'   => 120,
					'autocomplete' => 'name',
				],
				'company' => [
					'label'        => 'Your company name',
					'type'         => 'text',
					'required'     => true,
					'validator'    => 'text',
					'min_length'   => 2,
					'max_length'   => 150,
					'autocomplete' => 'organization',
				],
				'email' => [
					'label'        => 'Email address',
					'type'         => 'email',
					'required'     => true,
					'validator'    => 'email',
					'max_length'   => 254,
					'autocomplete' => 'email',
				],
				'field_5955389' => [
					'label'        => 'Phone number',
					'type'         => 'tel',
					'required'     => true,
					'validator'    => 'phone',
					'autocomplete' => 'tel-national',
				],
				'which_country_market' => [
					'label'       => 'Which country / market do you serve?',
					'type'        => 'select',
					'required'    => true,
					'validator'   => 'select',
					'placeholder' => 'Select country or market...',
				],
				'field_22ee6c4' => [
					'label'     => 'Upload your file here',
					'type'      => 'upload',
					'required'  => false,
					'validator' => 'upload',
				],
				'field_c29bf9f' => [
					'label'        => 'Put your website / social media link here',
					'type'         => 'text',
					'required'     => false,
					'validator'    => 'website_or_social',
					'max_length'   => 255,
					'autocomplete' => 'url',
					'hint'         => 'Enter a website (yourcompany.com) or social media link (instagram.com/username).',
				],
				'field_992046b' => [
					'label'      => 'Your message',
					'type'       => 'textarea',
					'required'   => true,
					'validator'  => 'textarea',
					'min_length' => 10,
					'max_length' => 5000,
				],
				'field_16b16ff' => [
					'label'     => 'Terms and Privacy Consent',
					'type'      => 'acceptance',
					'required'  => true,
					'validator' => 'acceptance',
				],
				'field_ee77c65' => [
					'label'     => 'Who are you',
					'type'      => 'honeypot',
					'required'  => false,
					'validator' => 'honeypot',
				],
			],
			'contact_us' => [
				'full_name' => [
					'label'        => 'Full Name',
					'type'         => 'text',
					'required'     => true,
					'validator'    => 'text',
					'min_length'   => 2,
					'max_length'   => 120,
					'autocomplete' => 'name',
				],
				'phone_num' => [
					'label'        => 'Phone number',
					'type'         => 'tel',
					'required'     => true,
					'validator'    => 'phone',
					'autocomplete' => 'tel-national',
				],
				'email' => [
					'label'        => 'Email address',
					'type'         => 'email',
					'required'     => true,
					'validator'    => 'email',
					'max_length'   => 254,
					'autocomplete' => 'email',
				],
				'field_111aef5' => [
					'label'       => 'Purpose of contact',
					'type'        => 'select',
					'required'    => true,
					'validator'   => 'select',
					'placeholder' => 'Select purpose of contact...',
				],
				'message' => [
					'label'      => 'Your message',
					'type'       => 'textarea',
					'required'   => true,
					'validator'  => 'textarea',
					'min_length' => 10,
					'max_length' => 5000,
				],
				'field_e457fc5' => [
					'label'     => 'Terms and Privacy Consent',
					'type'      => 'acceptance',
					'required'  => true,
					'validator' => 'acceptance',
				],
				'field_0a74246' => [
					'label'     => 'Who are you?',
					'type'      => 'honeypot',
					'required'  => false,
					'validator' => 'honeypot',
				],
			],
		];

		return apply_filters( 'damena_contact_forms_schemas', $schemas );
	}

	/**
	 * Country dial-code catalog for the paired phone selector.
	 *
	 * Featured entries place Indonesia (+62) first (default) followed by Damena's
	 * key seafood B2B export markets, then a full alphabetical country roster.
	 *
	 * @return array<string, array<int, array<string, mixed>>>
	 */
	public static function get_country_dial_codes() {
		$featured = [
			[ 'iso' => 'ID', 'name' => 'Indonesia',            'dial_code' => '+62',  'trunk_zero' => true,  'min' => 8,  'max' => 13, 'default' => true ],
			[ 'iso' => 'AU', 'name' => 'Australia',            'dial_code' => '+61',  'trunk_zero' => true,  'min' => 9,  'max' => 9 ],
			[ 'iso' => 'NZ', 'name' => 'New Zealand',          'dial_code' => '+64',  'trunk_zero' => true,  'min' => 8,  'max' => 10 ],
			[ 'iso' => 'JP', 'name' => 'Japan',                'dial_code' => '+81',  'trunk_zero' => true,  'min' => 9,  'max' => 11 ],
			[ 'iso' => 'KR', 'name' => 'South Korea',          'dial_code' => '+82',  'trunk_zero' => true,  'min' => 9,  'max' => 11 ],
			[ 'iso' => 'TW', 'name' => 'Taiwan',               'dial_code' => '+886', 'trunk_zero' => true,  'min' => 8,  'max' => 9 ],
			[ 'iso' => 'IN', 'name' => 'India',                'dial_code' => '+91',  'trunk_zero' => true,  'min' => 10, 'max' => 10 ],
			[ 'iso' => 'AE', 'name' => 'United Arab Emirates', 'dial_code' => '+971', 'trunk_zero' => true,  'min' => 8,  'max' => 9 ],
			[ 'iso' => 'CN', 'name' => 'China',                'dial_code' => '+86',  'trunk_zero' => true,  'min' => 10, 'max' => 11 ],
			[ 'iso' => 'US', 'name' => 'United States',        'dial_code' => '+1',   'trunk_zero' => false, 'min' => 10, 'max' => 10 ],
		];

		$all_raw = [
			[ 'AF', 'Afghanistan', '+93', true ],
			[ 'AL', 'Albania', '+355', true ],
			[ 'DZ', 'Algeria', '+213', true ],
			[ 'AD', 'Andorra', '+376', false ],
			[ 'AO', 'Angola', '+244', false ],
			[ 'AG', 'Antigua & Barbuda', '+1268', false ],
			[ 'AR', 'Argentina', '+54', true ],
			[ 'AM', 'Armenia', '+374', true ],
			[ 'AW', 'Aruba', '+297', false ],
			[ 'AT', 'Austria', '+43', true ],
			[ 'AZ', 'Azerbaijan', '+994', true ],
			[ 'BS', 'Bahamas', '+1242', false ],
			[ 'BH', 'Bahrain', '+973', false ],
			[ 'BD', 'Bangladesh', '+880', true ],
			[ 'BB', 'Barbados', '+1246', false ],
			[ 'BY', 'Belarus', '+375', true ],
			[ 'BE', 'Belgium', '+32', true ],
			[ 'BZ', 'Belize', '+501', false ],
			[ 'BJ', 'Benin', '+229', false ],
			[ 'BT', 'Bhutan', '+975', false ],
			[ 'BO', 'Bolivia', '+591', true ],
			[ 'BA', 'Bosnia & Herzegovina', '+387', true ],
			[ 'BW', 'Botswana', '+267', false ],
			[ 'BR', 'Brazil', '+55', true ],
			[ 'BN', 'Brunei', '+673', false ],
			[ 'BG', 'Bulgaria', '+359', true ],
			[ 'BF', 'Burkina Faso', '+226', false ],
			[ 'BI', 'Burundi', '+257', false ],
			[ 'KH', 'Cambodia', '+855', true ],
			[ 'CM', 'Cameroon', '+237', false ],
			[ 'CA', 'Canada', '+1', false ],
			[ 'CV', 'Cape Verde', '+238', false ],
			[ 'KY', 'Cayman Islands', '+1345', false ],
			[ 'CF', 'Central African Republic', '+236', false ],
			[ 'TD', 'Chad', '+235', false ],
			[ 'CL', 'Chile', '+56', false ],
			[ 'CO', 'Colombia', '+57', false ],
			[ 'KM', 'Comoros', '+269', false ],
			[ 'CG', 'Congo - Brazzaville', '+242', false ],
			[ 'CD', 'Congo - Kinshasa', '+243', true ],
			[ 'CR', 'Costa Rica', '+506', false ],
			[ 'CI', 'Cote d\'Ivoire', '+225', false ],
			[ 'HR', 'Croatia', '+385', true ],
			[ 'CU', 'Cuba', '+53', true ],
			[ 'CY', 'Cyprus', '+357', false ],
			[ 'CZ', 'Czechia', '+420', false ],
			[ 'DK', 'Denmark', '+45', false ],
			[ 'DJ', 'Djibouti', '+253', false ],
			[ 'DO', 'Dominican Republic', '+1809', false ],
			[ 'EC', 'Ecuador', '+593', true ],
			[ 'EG', 'Egypt', '+20', true ],
			[ 'SV', 'El Salvador', '+503', false ],
			[ 'EE', 'Estonia', '+372', false ],
			[ 'ET', 'Ethiopia', '+251', true ],
			[ 'FJ', 'Fiji', '+679', false ],
			[ 'FI', 'Finland', '+358', true ],
			[ 'FR', 'France', '+33', true ],
			[ 'GA', 'Gabon', '+241', false ],
			[ 'GM', 'Gambia', '+220', false ],
			[ 'GE', 'Georgia', '+995', true ],
			[ 'DE', 'Germany', '+49', true ],
			[ 'GH', 'Ghana', '+233', true ],
			[ 'GR', 'Greece', '+30', false ],
			[ 'GD', 'Grenada', '+1473', false ],
			[ 'GT', 'Guatemala', '+502', false ],
			[ 'GN', 'Guinea', '+224', false ],
			[ 'GY', 'Guyana', '+592', false ],
			[ 'HT', 'Haiti', '+509', false ],
			[ 'HN', 'Honduras', '+504', false ],
			[ 'HK', 'Hong Kong', '+852', false, 8, 8 ],
			[ 'HU', 'Hungary', '+36', true ],
			[ 'IS', 'Iceland', '+354', false ],
			[ 'IR', 'Iran', '+98', true ],
			[ 'IQ', 'Iraq', '+964', true ],
			[ 'IE', 'Ireland', '+353', true ],
			[ 'IL', 'Israel', '+972', true ],
			[ 'IT', 'Italy', '+39', false ],
			[ 'JM', 'Jamaica', '+1876', false ],
			[ 'JO', 'Jordan', '+962', true ],
			[ 'KZ', 'Kazakhstan', '+7', true ],
			[ 'KE', 'Kenya', '+254', true ],
			[ 'KW', 'Kuwait', '+965', false ],
			[ 'KG', 'Kyrgyzstan', '+996', true ],
			[ 'LA', 'Laos', '+856', true ],
			[ 'LV', 'Latvia', '+371', false ],
			[ 'LB', 'Lebanon', '+961', true ],
			[ 'LS', 'Lesotho', '+266', false ],
			[ 'LR', 'Liberia', '+231', false ],
			[ 'LY', 'Libya', '+218', true ],
			[ 'LI', 'Liechtenstein', '+423', false ],
			[ 'LT', 'Lithuania', '+370', true ],
			[ 'LU', 'Luxembourg', '+352', false ],
			[ 'MO', 'Macau', '+853', false ],
			[ 'MG', 'Madagascar', '+261', true ],
			[ 'MW', 'Malawi', '+265', false ],
			[ 'MY', 'Malaysia', '+60', true, 9, 10 ],
			[ 'MV', 'Maldives', '+960', false ],
			[ 'ML', 'Mali', '+223', false ],
			[ 'MT', 'Malta', '+356', false ],
			[ 'MR', 'Mauritania', '+222', false ],
			[ 'MU', 'Mauritius', '+230', false ],
			[ 'MX', 'Mexico', '+52', false ],
			[ 'MD', 'Moldova', '+373', true ],
			[ 'MC', 'Monaco', '+377', false ],
			[ 'MN', 'Mongolia', '+976', true ],
			[ 'ME', 'Montenegro', '+382', true ],
			[ 'MA', 'Morocco', '+212', true ],
			[ 'MZ', 'Mozambique', '+258', false ],
			[ 'MM', 'Myanmar', '+95', true ],
			[ 'NA', 'Namibia', '+264', true ],
			[ 'NP', 'Nepal', '+977', true ],
			[ 'NL', 'Netherlands', '+31', true ],
			[ 'NI', 'Nicaragua', '+505', false ],
			[ 'NE', 'Niger', '+227', false ],
			[ 'NG', 'Nigeria', '+234', true ],
			[ 'MK', 'North Macedonia', '+389', true ],
			[ 'NO', 'Norway', '+47', false ],
			[ 'OM', 'Oman', '+968', false ],
			[ 'PK', 'Pakistan', '+92', true ],
			[ 'PS', 'Palestine', '+970', true ],
			[ 'PA', 'Panama', '+507', false ],
			[ 'PG', 'Papua New Guinea', '+675', false ],
			[ 'PY', 'Paraguay', '+595', true ],
			[ 'PE', 'Peru', '+51', true ],
			[ 'PH', 'Philippines', '+63', true ],
			[ 'PL', 'Poland', '+48', false ],
			[ 'PT', 'Portugal', '+351', false ],
			[ 'PR', 'Puerto Rico', '+1787', false ],
			[ 'QA', 'Qatar', '+974', false ],
			[ 'RO', 'Romania', '+40', true ],
			[ 'RU', 'Russia', '+7', true ],
			[ 'RW', 'Rwanda', '+250', true ],
			[ 'SA', 'Saudi Arabia', '+966', true ],
			[ 'SN', 'Senegal', '+221', false ],
			[ 'RS', 'Serbia', '+381', true ],
			[ 'SC', 'Seychelles', '+248', false ],
			[ 'SL', 'Sierra Leone', '+232', true ],
			[ 'SG', 'Singapore', '+65', false, 8, 8 ],
			[ 'SK', 'Slovakia', '+421', true ],
			[ 'SI', 'Slovenia', '+386', true ],
			[ 'SB', 'Solomon Islands', '+677', false ],
			[ 'SO', 'Somalia', '+252', false ],
			[ 'ZA', 'South Africa', '+27', true ],
			[ 'SS', 'South Sudan', '+211', true ],
			[ 'ES', 'Spain', '+34', false ],
			[ 'LK', 'Sri Lanka', '+94', true ],
			[ 'SD', 'Sudan', '+249', true ],
			[ 'SR', 'Suriname', '+597', false ],
			[ 'SE', 'Sweden', '+46', true ],
			[ 'CH', 'Switzerland', '+41', true ],
			[ 'SY', 'Syria', '+963', true ],
			[ 'TJ', 'Tajikistan', '+992', false ],
			[ 'TZ', 'Tanzania', '+255', true ],
			[ 'TH', 'Thailand', '+66', true ],
			[ 'TL', 'Timor-Leste', '+670', false ],
			[ 'TG', 'Togo', '+228', false ],
			[ 'TO', 'Tonga', '+676', false ],
			[ 'TT', 'Trinidad & Tobago', '+1868', false ],
			[ 'TN', 'Tunisia', '+216', false ],
			[ 'TR', 'Turkey', '+90', true ],
			[ 'TM', 'Turkmenistan', '+993', true ],
			[ 'UG', 'Uganda', '+256', true ],
			[ 'UA', 'Ukraine', '+380', true ],
			[ 'GB', 'United Kingdom', '+44', true, 10, 10 ],
			[ 'UY', 'Uruguay', '+598', true ],
			[ 'UZ', 'Uzbekistan', '+998', true ],
			[ 'VU', 'Vanuatu', '+678', false ],
			[ 'VE', 'Venezuela', '+58', true ],
			[ 'VN', 'Vietnam', '+84', true ],
			[ 'YE', 'Yemen', '+967', true ],
			[ 'ZM', 'Zambia', '+260', true ],
			[ 'ZW', 'Zimbabwe', '+263', true ],
		];

		$all = [];
		foreach ( $all_raw as $row ) {
			$all[] = [
				'iso'        => $row[0],
				'name'       => $row[1],
				'dial_code'  => $row[2],
				'trunk_zero' => $row[3],
				'min'        => isset( $row[4] ) ? (int) $row[4] : 6,
				'max'        => isset( $row[5] ) ? (int) $row[5] : 14,
			];
		}

		return apply_filters(
			'damena_contact_forms_dial_codes',
			[
				'featured' => $featured,
				'all'      => $all,
			]
		);
	}

	/**
	 * Flat lookup of dial code prefixes sorted longest-first for matching.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function get_dial_code_index() {
		$catalog = self::get_country_dial_codes();
		$merged  = array_merge( $catalog['featured'], $catalog['all'] );
		$index   = [];

		foreach ( $merged as $entry ) {
			$code = $entry['dial_code'];
			if ( ! isset( $index[ $code ] ) ) {
				$index[ $code ] = $entry;
			}
		}

		uksort(
			$index,
			function ( $a, $b ) {
				$len_diff = strlen( $b ) - strlen( $a );
				return 0 !== $len_diff ? $len_diff : strcmp( $a, $b );
			}
		);

		return $index;
	}

	/**
	 * Prevent Elementor Element Caching from serving static HTML for hijacked forms.
	 *
	 * @param bool   $is_dynamic Whether Elementor treats the widget as dynamic.
	 * @param array  $raw_data   Raw element data array.
	 * @param object $element    Element instance.
	 * @return bool
	 */
	public function mark_forms_dynamic( $is_dynamic, $raw_data, $element ) {
		if (
			isset( $raw_data['widgetType'] ) &&
			'form' === $raw_data['widgetType'] &&
			isset( $raw_data['settings']['form_id'] ) &&
			self::is_target_form( $raw_data['settings']['form_id'] )
		) {
			return true;
		}

		return $is_dynamic;
	}

	/**
	 * Mutate Elementor widget settings before Form::render() builds field attributes.
	 *
	 * @param array $data    Elementor elements tree.
	 * @param int   $post_id Post ID being rendered.
	 * @return array
	 */
	public function filter_builder_content_data( $data, $post_id ) {
		if ( ! is_array( $data ) || empty( $data ) ) {
			return $data;
		}

		return $this->walk_and_patch_elements( $data );
	}

	/**
	 * Recursively walk Elementor elements to update matching Form widgets.
	 *
	 * @param array $elements Element nodes.
	 * @return array
	 */
	private function walk_and_patch_elements( array $elements ) {
		$schemas = self::get_form_schemas();

		foreach ( $elements as &$element ) {
			if (
				isset( $element['widgetType'] ) &&
				'form' === $element['widgetType'] &&
				isset( $element['settings']['form_id'] ) &&
				self::is_target_form( $element['settings']['form_id'] )
			) {
				$form_id = $element['settings']['form_id'];
				$schema  = $schemas[ $form_id ];

				if ( ! empty( $element['settings']['form_fields'] ) && is_array( $element['settings']['form_fields'] ) ) {
					foreach ( $element['settings']['form_fields'] as &$field ) {
						$custom_id = isset( $field['custom_id'] ) ? (string) $field['custom_id'] : '';
						if ( '' === $custom_id || ! isset( $schema[ $custom_id ] ) ) {
							continue;
						}

						$rule              = $schema[ $custom_id ];
						$field['required'] = ! empty( $rule['required'] ) ? 'true' : '';

						if ( 'field_c29bf9f' === $custom_id ) {
							$field['placeholder'] = 'https://yourcompany.com';
						}

						// Normalize select placeholder so the prompt has an empty value="".
						if ( 'select' === ( $field['field_type'] ?? '' ) && ! empty( $field['field_options'] ) ) {
							$placeholder            = isset( $rule['placeholder'] ) ? $rule['placeholder'] : 'Please select...';
							$field['field_options'] = $this->normalize_select_options( (string) $field['field_options'], $placeholder );
						}
					}
					unset( $field );
				}
			}

			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				$element['elements'] = $this->walk_and_patch_elements( $element['elements'] );
			}
		}
		unset( $element );

		return $elements;
	}

	/**
	 * Ensure the first option of a mandatory select acts as an empty-value prompt.
	 *
	 * @param string $raw_options Raw newline-delimited options from Elementor.
	 * @param string $placeholder Default prompt if none exists.
	 * @return string
	 */
	private function normalize_select_options( $raw_options, $placeholder ) {
		$lines = preg_split( "/\r\n|\r|\n/", trim( $raw_options ) );
		if ( empty( $lines ) ) {
			return $placeholder . '|';
		}

		$first = trim( (string) $lines[0] );

		if ( false !== strpos( $first, '|' ) ) {
			list( $label, $value ) = array_map( 'trim', explode( '|', $first, 2 ) );
			if ( '' === $value ) {
				return implode( "\n", $lines );
			}
		}

		if ( preg_match( '/^(select|choose|pick|please|--)/i', $first ) ) {
			$lines[0] = rtrim( $first, '|' ) . '|';
			return implode( "\n", $lines );
		}

		array_unshift( $lines, $placeholder . '|' );
		return implode( "\n", $lines );
	}

	/**
	 * Enqueue frontend assets and tag the <form> element on pre_render.
	 *
	 * @param array                                  $instance Current form settings.
	 * @param \ElementorPro\Modules\Forms\Widgets\Form $form   Form widget instance.
	 */
	public function on_form_pre_render( $instance, $form ) {
		$form_id = isset( $instance['form_id'] ) ? (string) $instance['form_id'] : '';
		if ( ! self::is_target_form( $form_id ) ) {
			return;
		}

		$this->enqueue_assets();

		$form->add_render_attribute( 'form', 'class', 'damena-hijacked-form' );
		$form->add_render_attribute( 'form', 'data-damena-form', $form_id );
	}

	/**
	 * Enqueue scoped CSS, JS, and localized schema/dial-code configuration.
	 */
	public function enqueue_assets() {
		wp_enqueue_style( 'damena-contact-forms' );
		wp_enqueue_script( 'damena-contact-forms' );

		if ( $this->assets_enqueued ) {
			return;
		}
		$this->assets_enqueued = true;

		$schemas  = self::get_form_schemas();
		$dial     = self::get_country_dial_codes();
		$all_codes = array_merge( $dial['featured'], $dial['all'] );

		$dial_meta = [];
		foreach ( $all_codes as $entry ) {
			$code = $entry['dial_code'];
			if ( ! isset( $dial_meta[ $code ] ) ) {
				$dial_meta[ $code ] = [
					'trunkZero' => ! empty( $entry['trunk_zero'] ),
					'min'       => (int) ( $entry['min'] ?? 6 ),
					'max'       => (int) ( $entry['max'] ?? 14 ),
				];
			}
		}

		wp_localize_script(
			'damena-contact-forms',
			'damenaContactFormsConfig',
			[
				'targetForms' => self::TARGET_FORM_IDS,
				'schemas'     => $schemas,
				'dialCodes'   => $dial_meta,
				'messages'    => $this->get_client_messages(),
			]
		);
	}

	/**
	 * Shared validation error message for the Terms and Privacy acceptance field.
	 *
	 * @return string
	 */
	private function get_acceptance_error_message() {
		return __( 'Please accept the Terms and Conditions and Privacy Policy.', 'custom-damena-elementor-plugin' );
	}

	/**
	 * Shared validation messages exposed to the client controller.
	 *
	 * @return array<string, string>
	 */
	private function get_client_messages() {
		return [
			'required'          => __( 'This field is required.', 'custom-damena-elementor-plugin' ),
			'required_select'   => __( 'Please select an option.', 'custom-damena-elementor-plugin' ),
			'acceptance'        => $this->get_acceptance_error_message(),
			'min_length'        => __( 'Please enter at least %d characters.', 'custom-damena-elementor-plugin' ),
			'max_length'        => __( 'Please keep this field within %d characters.', 'custom-damena-elementor-plugin' ),
			'email'             => __( 'Enter a valid email address, such as name@company.com.', 'custom-damena-elementor-plugin' ),
			'phone_chars'       => __( 'Enter digits only for the phone number after the country code.', 'custom-damena-elementor-plugin' ),
			'phone_length'      => __( 'Enter a valid phone number for the selected country code.', 'custom-damena-elementor-plugin' ),
			'phone_invalid'     => __( 'Enter a valid phone number.', 'custom-damena-elementor-plugin' ),
			'website_or_social' => __( 'Enter a valid website (such as yourcompany.com) or complete social media link (such as instagram.com/username).', 'custom-damena-elementor-plugin' ),
			'upload_type'       => __( 'Unsupported file format. Accepted formats: %s.', 'custom-damena-elementor-plugin' ),
			'upload_size'       => __( 'File exceeds the %d MB maximum size limit.', 'custom-damena-elementor-plugin' ),
		];
	}

	/**
	 * Add accessibility, autofill, and client validation attributes to rendered fields.
	 *
	 * @param array                                  $item       Field item config.
	 * @param int                                    $item_index Item index in repeater.
	 * @param \ElementorPro\Modules\Forms\Widgets\Form $form     Form widget instance.
	 * @return array
	 */
	public function filter_render_item( $item, $item_index, $form ) {
		if ( wp_doing_ajax() ) {
			return $item;
		}

		$form_id = (string) $form->get_settings_for_display( 'form_id' );
		if ( ! self::is_target_form( $form_id ) ) {
			return $item;
		}

		$schemas   = self::get_form_schemas();
		$custom_id = isset( $item['custom_id'] ) ? (string) $item['custom_id'] : '';
		if ( '' === $custom_id || ! isset( $schemas[ $form_id ][ $custom_id ] ) ) {
			return $item;
		}

		$rule       = $schemas[ $form_id ][ $custom_id ];
		$field_type = isset( $item['field_type'] ) ? (string) $item['field_type'] : 'text';

		if ( 'honeypot' === $field_type ) {
			return $item;
		}

		$attr_key = 'input' . $item_index;
		if ( 'textarea' === $field_type ) {
			$attr_key = 'textarea' . $item_index;
		} elseif ( 'select' === $field_type ) {
			$attr_key = 'select' . $item_index;
		}

		$form->add_render_attribute(
			'field-group' . $item_index,
			'class',
			[
				'damena-field-group',
				'damena-field-group--' . sanitize_html_class( $rule['validator'] ),
				! empty( $rule['required'] ) ? 'damena-field--mandatory' : 'damena-field--optional',
			]
		);

		$form->set_render_attribute( $attr_key, 'data-damena-field', $custom_id );
		$form->set_render_attribute( $attr_key, 'data-damena-validator', $rule['validator'] );
		$form->set_render_attribute( $attr_key, 'data-damena-required', ! empty( $rule['required'] ) ? '1' : '0' );

		if ( 'upload' !== $field_type ) {
			$form->set_render_attribute( $attr_key, 'aria-invalid', 'false' );
		}

		$item['required'] = ! empty( $rule['required'] ) ? 'true' : '';
		if ( in_array( $field_type, [ 'textarea', 'select' ], true ) ) {
			// Elementor Pro renders required via add_render_attribute() later in make_textarea_field/make_select_field.
			$form->remove_render_attribute( $attr_key, 'required' );
		} elseif ( ! empty( $rule['required'] ) ) {
			$form->set_render_attribute( $attr_key, 'required', 'required' );
		} else {
			$form->remove_render_attribute( $attr_key, 'required' );
		}

		if ( ! empty( $rule['autocomplete'] ) ) {
			$form->set_render_attribute( $attr_key, 'autocomplete', $rule['autocomplete'] );
		}

		if ( in_array( $rule['validator'], [ 'email', 'website_or_social' ], true ) ) {
			$form->set_render_attribute( $attr_key, 'autocorrect', 'off' );
			$form->set_render_attribute( $attr_key, 'autocapitalize', 'none' );
			$form->set_render_attribute( $attr_key, 'spellcheck', 'false' );
		}

		if ( ! empty( $rule['min_length'] ) ) {
			$form->set_render_attribute( $attr_key, 'data-damena-minlength', (string) (int) $rule['min_length'] );
		}

		if ( ! empty( $rule['max_length'] ) ) {
			$form->set_render_attribute( $attr_key, 'maxlength', (string) (int) $rule['max_length'] );
		}

		if ( 'field_c29bf9f' === $custom_id ) {
			$item['placeholder'] = 'https://yourcompany.com';
			$form->set_render_attribute( $attr_key, 'placeholder', 'https://yourcompany.com' );
		}

		if ( 'upload' === $field_type ) {
			$max_mb    = ! empty( $item['file_sizes'] ) ? absint( $item['file_sizes'] ) : 5;
			$raw_types = ! empty( $item['file_types'] ) ? (string) $item['file_types'] : 'pdf,xlsx,csv,jpg,jpeg';
			$ext_parts = array_filter( array_map( 'trim', explode( ',', strtolower( $raw_types ) ) ) );
			$ext_csv   = implode( ',', $ext_parts );
			$ext_label = strtoupper( implode( ', ', $ext_parts ) );
			if ( '' !== $ext_csv ) {
				$form->set_render_attribute( $attr_key, 'data-damena-file-types', $ext_csv );
			}
			$form->set_render_attribute( $attr_key, 'data-damena-max-mb', (string) $max_mb );
			if ( empty( $rule['hint'] ) && '' !== $ext_label ) {
				$rule['hint'] = sprintf(
					/* translators: 1: comma-separated uppercase file formats, 2: max size in MB */
					__( 'Accepted formats: %1$s (max %2$d MB per file).', 'custom-damena-elementor-plugin' ),
					$ext_label,
					$max_mb
				);
			}
		}

		if ( '' === trim( (string) ( $item['field_value'] ?? '' ) ) && ! is_admin() ) {
			if ( is_user_logged_in() && in_array( $custom_id, [ 'full_name', 'email' ], true ) ) {
				$current_user = wp_get_current_user();
				if ( $current_user && $current_user->exists() ) {
					if ( 'full_name' === $custom_id ) {
						$prefill_name = trim( $current_user->first_name . ' ' . $current_user->last_name );
						if ( '' === $prefill_name ) {
							$display_name = trim( (string) $current_user->display_name );
							if (
								'' !== $display_name &&
								! is_email( $display_name ) &&
								0 !== strcasecmp( $display_name, (string) $current_user->user_login ) &&
								0 !== strcasecmp( $display_name, (string) $current_user->user_nicename )
							) {
								$prefill_name = $display_name;
							}
						}
						if ( '' !== $prefill_name && ! is_email( $prefill_name ) ) {
							$item['field_value'] = $prefill_name;
							$form->set_render_attribute( $attr_key, 'value', $prefill_name );
						}
					} elseif ( 'email' === $custom_id && is_email( $current_user->user_email ) ) {
						$item['field_value'] = $current_user->user_email;
						$form->set_render_attribute( $attr_key, 'value', $current_user->user_email );
					}
				}
			} elseif ( in_array( $custom_id, [ 'message', 'field_992046b' ], true ) ) {
				$species = '';
				if ( isset( $_GET['species'] ) ) {
					$species = sanitize_text_field( wp_unslash( $_GET['species'] ) );
				} elseif ( isset( $_GET['product'] ) ) {
					$species = sanitize_text_field( wp_unslash( $_GET['product'] ) );
				}
				if ( '' !== $species ) {
					$item['field_value'] = esc_textarea(
						sprintf(
							/* translators: %s: product or species name */
							__( "Enquiry regarding %s:\n", 'custom-damena-elementor-plugin' ),
							$species
						)
					);
				}
			}
		}

		if ( ! empty( $rule['hint'] ) ) {
			$form->set_render_attribute( $attr_key, 'data-damena-hint', $rule['hint'] );
		}

		if ( ! empty( $item['field_label'] ) && empty( $rule['required'] ) && false === stripos( (string) $item['field_label'], 'optional' ) ) {
			$item['field_label'] .= ' <span class="damena-optional-badge">' . esc_html__( '(Optional)', 'custom-damena-elementor-plugin' ) . '</span>';
		}

		return $item;
	}

	/**
	 * Switch tel fields on the two target forms to our paired dial-code renderer on frontend.
	 *
	 * Skipped during AJAX so Save_To_Database snapshots record field type as 'tel'.
	 *
	 * @param array                                  $item       Field item config.
	 * @param int                                    $item_index Item index.
	 * @param \ElementorPro\Modules\Forms\Widgets\Form $form     Form widget instance.
	 * @return array
	 */
	public function filter_render_tel_item( $item, $item_index, $form ) {
		if ( wp_doing_ajax() ) {
			return $item;
		}

		$form_id = (string) $form->get_settings_for_display( 'form_id' );
		if ( ! self::is_target_form( $form_id ) ) {
			return $item;
		}

		$schemas   = self::get_form_schemas();
		$custom_id = isset( $item['custom_id'] ) ? (string) $item['custom_id'] : '';
		if ( isset( $schemas[ $form_id ][ $custom_id ]['validator'] ) && 'phone' === $schemas[ $form_id ][ $custom_id ]['validator'] ) {
			$item['field_type'] = 'damena_tel';
		}

		return $item;
	}

	/**
	 * Render the paired Country Dial Code <select> + Phone <input type="tel">.
	 *
	 * @param array                                  $item       Field item config.
	 * @param int                                    $item_index Item index.
	 * @param \ElementorPro\Modules\Forms\Widgets\Form $form     Form widget instance.
	 */
	public function render_phone_field( $item, $item_index, $form ) {
		$form_id   = sanitize_html_class( (string) $form->get_settings_for_display( 'form_id' ) );
		$custom_id = isset( $item['custom_id'] ) ? (string) $item['custom_id'] : 'phone';
		$catalog   = self::get_country_dial_codes();
		$select_id = 'damena-phone-code-' . $form_id . '-' . sanitize_html_class( $custom_id );

		$form->set_render_attribute( 'input' . $item_index, 'type', 'tel' );
		$form->add_render_attribute( 'input' . $item_index, 'class', [ 'elementor-field-textual', 'damena-phone-local' ] );
		$form->set_render_attribute( 'input' . $item_index, 'inputmode', 'tel' );
		$form->set_render_attribute( 'input' . $item_index, 'autocomplete', 'tel-national' );
		$form->set_render_attribute( 'input' . $item_index, 'data-damena-phone-local', '1' );
		$form->set_render_attribute( 'input' . $item_index, 'data-damena-phone-select', $select_id );

		// Always enforce an example local number placeholder (never repeated country code like 6281XXXXXX).
		$form->set_render_attribute( 'input' . $item_index, 'placeholder', '812 3456 7890' );
		?>
		<div class="damena-phone-control" data-damena-phone-control="<?php echo esc_attr( $custom_id ); ?>">
			<div class="damena-phone-code-wrap">
				<select
					id="<?php echo esc_attr( $select_id ); ?>"
					name="damena_phone_code[<?php echo esc_attr( $custom_id ); ?>]"
					class="elementor-field damena-phone-code"
					aria-label="<?php echo esc_attr__( 'Country dial code', 'custom-damena-elementor-plugin' ); ?>"
					data-damena-phone-code="1"
				>
					<optgroup label="<?php echo esc_attr__( 'Indonesia &amp; Key Markets', 'custom-damena-elementor-plugin' ); ?>">
						<?php foreach ( $catalog['featured'] as $country ) : ?>
							<?php
							$short_label = $country['iso'] . ' ' . $country['dial_code'];
							$full_label  = $short_label . ' (' . $country['name'] . ')';
							$is_default  = ! empty( $country['default'] );
							?>
							<option
								value="<?php echo esc_attr( $country['dial_code'] ); ?>"
								data-iso="<?php echo esc_attr( $country['iso'] ); ?>"
								data-trunk-zero="<?php echo ! empty( $country['trunk_zero'] ) ? '1' : '0'; ?>"
								data-min="<?php echo esc_attr( (string) $country['min'] ); ?>"
								data-max="<?php echo esc_attr( (string) $country['max'] ); ?>"
								data-short-label="<?php echo esc_attr( $short_label ); ?>"
								data-full-label="<?php echo esc_attr( $full_label ); ?>"
								<?php selected( $is_default ); ?>
							><?php echo esc_html( $is_default ? $short_label : $full_label ); ?></option>
						<?php endforeach; ?>
					</optgroup>
					<optgroup label="<?php echo esc_attr__( 'All Countries &amp; Regions', 'custom-damena-elementor-plugin' ); ?>">
						<?php foreach ( $catalog['all'] as $country ) : ?>
							<?php
							$short_label = $country['iso'] . ' ' . $country['dial_code'];
							$full_label  = $short_label . ' (' . $country['name'] . ')';
							?>
							<option
								value="<?php echo esc_attr( $country['dial_code'] ); ?>"
								data-iso="<?php echo esc_attr( $country['iso'] ); ?>"
								data-trunk-zero="<?php echo ! empty( $country['trunk_zero'] ) ? '1' : '0'; ?>"
								data-min="<?php echo esc_attr( (string) $country['min'] ); ?>"
								data-max="<?php echo esc_attr( (string) $country['max'] ); ?>"
								data-short-label="<?php echo esc_attr( $short_label ); ?>"
								data-full-label="<?php echo esc_attr( $full_label ); ?>"
							><?php echo esc_html( $full_label ); ?></option>
						<?php endforeach; ?>
					</optgroup>
				</select>
			</div>
			<input size="1" <?php $form->print_render_attribute_string( 'input' . $item_index ); ?>>
			<input type="hidden" class="damena-phone-e164" data-damena-phone-hidden="1" value="" disabled>
		</div>
		<?php
	}

	/**
	 * Bypass PRO Elements' strict Tel regex (which rejects spaces) on hijacked forms.
	 *
	 * @param array                                        $field        Field data.
	 * @param \ElementorPro\Modules\Forms\Classes\Form_Record  $record       Form record.
	 * @param \ElementorPro\Modules\Forms\Classes\Ajax_Handler $ajax_handler Ajax handler.
	 */
	public function bypass_default_tel_validation( $field, $record, $ajax_handler ) {
		$form_id = (string) $record->get_form_settings( 'form_id' );
		if ( ! self::is_target_form( $form_id ) ) {
			return;
		}

		if ( class_exists( '\ElementorPro\Modules\Forms\Module' ) ) {
			$forms_module = \ElementorPro\Modules\Forms\Module::instance();
			if ( isset( $forms_module->fields_registrar ) ) {
				$tel_field = $forms_module->fields_registrar->get( 'tel' );
				if ( $tel_field ) {
					remove_action( 'elementor_pro/forms/validation/tel', [ $tel_field, 'validation' ], 10 );
				}
			}
		}
	}

	/**
	 * Authoritative server-side validation for request_a_quote and contact_us.
	 *
	 * @param \ElementorPro\Modules\Forms\Classes\Form_Record  $record       Form record.
	 * @param \ElementorPro\Modules\Forms\Classes\Ajax_Handler $ajax_handler Ajax handler.
	 */
	public function validate_form_submission( $record, $ajax_handler ) {
		$form_id = (string) $record->get_form_settings( 'form_id' );
		if ( ! self::is_target_form( $form_id ) ) {
			return;
		}

		// 1. Bridge Form Guard IP ban list & Elementor Honeypot.
		$this->enforce_form_guard( $form_id, $record, $ajax_handler );

		$schemas = self::get_form_schemas();
		$schema  = $schemas[ $form_id ];
		$fields  = $record->get( 'fields' );

		if ( ! isset( $this->normalized_values[ $form_id ] ) ) {
			$this->normalized_values[ $form_id ] = [];
		}

		// Map raw Elementor form_fields settings so select allowlists can be checked.
		$settings_map = [];
		$raw_settings = $record->get_form_settings( 'form_fields' );
		if ( is_array( $raw_settings ) ) {
			foreach ( $raw_settings as $raw_field ) {
				if ( ! empty( $raw_field['custom_id'] ) ) {
					$settings_map[ $raw_field['custom_id'] ] = $raw_field;
				}
			}
		}

		$dial_codes_post = isset( $_POST['damena_phone_code'] ) && is_array( $_POST['damena_phone_code'] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing
			? wp_unslash( $_POST['damena_phone_code'] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing
			: [];

		foreach ( $schema as $field_id => $rule ) {
			$validator = $rule['validator'];

			if ( 'honeypot' === $validator || 'upload' === $validator ) {
				continue;
			}

			// Acceptance fields exist on live/staging forms and may be absent in older local Elementor data.
			if ( 'acceptance' === $validator && ! isset( $fields[ $field_id ] ) ) {
				continue;
			}

			$field     = isset( $fields[ $field_id ] ) ? $fields[ $field_id ] : null;
			$raw_value = $field ? (string) ( $field['raw_value'] ?? '' ) : '';
			$value     = $field ? trim( (string) ( $field['value'] ?? '' ) ) : '';

			// Reconcile optional fields if Elementor Editor still had Required enabled.
			if ( empty( $rule['required'] ) ) {
				if ( '' === trim( $raw_value ) && '' === $value ) {
					unset( $ajax_handler->errors[ $field_id ] );
					continue;
				}
			} else {
				// Reconcile mandatory fields if Elementor Editor missed Required toggle.
				if ( '' === $value && '' === trim( $raw_value ) ) {
					if ( 'select' === $validator ) {
						$message = __( 'Please select an option.', 'custom-damena-elementor-plugin' );
					} elseif ( 'acceptance' === $validator ) {
						$message = $this->get_acceptance_error_message();
					} else {
						$message = __( 'This field is required.', 'custom-damena-elementor-plugin' );
					}
					$ajax_handler->add_error( $field_id, $message );
					continue;
				}
			}

			switch ( $validator ) {
				case 'email':
					// sanitize_email() returns '' for malformed strings like "foo@bar"; check raw_value too.
					$candidate = '' !== $value ? $value : trim( $raw_value );
					if ( ! self::is_valid_email( $candidate ) ) {
						$ajax_handler->add_error(
							$field_id,
							__( 'Enter a valid email address, such as name@company.com.', 'custom-damena-elementor-plugin' )
						);
					} else {
						unset( $ajax_handler->errors[ $field_id ] );
						$normalized = strtolower( $candidate );
						$this->normalized_values[ $form_id ][ $field_id ] = $normalized;
						$record->update_field( $field_id, 'value', $normalized );
					}
					break;

				case 'phone':
					$dial_fallback = isset( $dial_codes_post[ $field_id ] ) ? sanitize_text_field( (string) $dial_codes_post[ $field_id ] ) : '+62';
					$phone_result  = self::validate_and_normalize_phone( '' !== trim( $raw_value ) ? $raw_value : $value, $dial_fallback );
					if ( is_wp_error( $phone_result ) ) {
						$ajax_handler->add_error( $field_id, $phone_result->get_error_message() );
					} else {
						unset( $ajax_handler->errors[ $field_id ] );
						$this->normalized_values[ $form_id ][ $field_id ] = $phone_result;
						$record->update_field( $field_id, 'value', $phone_result );
					}
					break;

				case 'select':
					$allowed_values = $this->extract_allowed_select_values( $settings_map[ $field_id ] ?? [] );
					if ( '' === $value || ( ! empty( $allowed_values ) && ! in_array( $value, $allowed_values, true ) ) ) {
						$ajax_handler->add_error(
							$field_id,
							__( 'Please select a valid option from the list.', 'custom-damena-elementor-plugin' )
						);
					} else {
						unset( $ajax_handler->errors[ $field_id ] );
					}
					break;

				case 'acceptance':
					$accepted_raw = strtolower( trim( '' !== $value ? $value : $raw_value ) );
					if ( ! in_array( $accepted_raw, [ '1', 'on', 'yes', 'true' ], true ) ) {
						$ajax_handler->add_error( $field_id, $this->get_acceptance_error_message() );
					} else {
						unset( $ajax_handler->errors[ $field_id ] );
					}
					break;

				case 'website_or_social':
					$ws_result = self::validate_and_normalize_website_or_social( '' !== trim( $raw_value ) ? trim( $raw_value ) : $value );
					if ( is_wp_error( $ws_result ) ) {
						$ajax_handler->add_error( $field_id, $ws_result->get_error_message() );
					} else {
						unset( $ajax_handler->errors[ $field_id ] );
						$this->normalized_values[ $form_id ][ $field_id ] = $ws_result;
						$record->update_field( $field_id, 'value', $ws_result );
					}
					break;

				case 'text':
				case 'textarea':
					$trimmed = trim( '' !== $value ? $value : $raw_value );
					$len     = function_exists( 'mb_strlen' ) ? mb_strlen( $trimmed, 'UTF-8' ) : strlen( $trimmed );
					$min     = (int) ( $rule['min_length'] ?? 1 );
					$max     = (int) ( $rule['max_length'] ?? 5000 );

					if ( $len < $min ) {
						$ajax_handler->add_error(
							$field_id,
							sprintf(
								/* translators: %d: Minimum number of characters. */
								__( 'Please enter at least %d characters.', 'custom-damena-elementor-plugin' ),
								$min
							)
						);
					} elseif ( $len > $max ) {
						$ajax_handler->add_error(
							$field_id,
							sprintf(
								/* translators: %d: Maximum number of characters. */
								__( 'Please keep this field within %d characters.', 'custom-damena-elementor-plugin' ),
								$max
							)
						);
					} else {
						unset( $ajax_handler->errors[ $field_id ] );
						$this->normalized_values[ $form_id ][ $field_id ] = $trimmed;
						$record->update_field( $field_id, 'value', $trimmed );
					}
					break;
			}
		}

		$ajax_handler->set_success( empty( $ajax_handler->errors ) );
	}

	/**
	 * Re-apply normalized values right before Email / Collect Submissions actions run.
	 *
	 * @param \ElementorPro\Modules\Forms\Classes\Form_Record  $record       Form record.
	 * @param \ElementorPro\Modules\Forms\Classes\Ajax_Handler $ajax_handler Ajax handler.
	 * @return \ElementorPro\Modules\Forms\Classes\Form_Record
	 */
	public function apply_normalized_record_values( $record, $ajax_handler ) {
		$form_id = (string) $record->get_form_settings( 'form_id' );
		if ( ! self::is_target_form( $form_id ) || empty( $this->normalized_values[ $form_id ] ) ) {
			return $record;
		}

		foreach ( $this->normalized_values[ $form_id ] as $field_id => $normalized ) {
			$record->update_field( $field_id, 'value', $normalized );
		}

		return $record;
	}

	/**
	 * Check Damena_Form_Guard ban status and ban IPs that trip Elementor honeypots.
	 *
	 * @param string                                           $form_id      Form ID.
	 * @param \ElementorPro\Modules\Forms\Classes\Form_Record  $record       Form record.
	 * @param \ElementorPro\Modules\Forms\Classes\Ajax_Handler $ajax_handler Ajax handler.
	 */
	private function enforce_form_guard( $form_id, $record, $ajax_handler ) {
		if ( ! class_exists( '\Damena_Elementor_Widgets\Security\Damena_Form_Guard' ) ) {
			return;
		}
		if ( ! \Damena_Elementor_Widgets\Security\Damena_Form_Guard::enabled() ) {
			return;
		}

		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';

		if ( \Damena_Elementor_Widgets\Security\Damena_Form_Guard::is_banned( $ip ) ) {
			$ajax_handler->add_error(
				'invalid_form',
				__( 'Your session timed out. Please try again.', 'custom-damena-elementor-plugin' )
			);
			return;
		}

		$honeypots = $record->get_field( [ 'type' => 'honeypot' ] );
		if ( is_array( $honeypots ) ) {
			foreach ( $honeypots as $hp ) {
				$hp_val = trim( (string) ( $hp['raw_value'] ?? $hp['value'] ?? '' ) );
				if ( '' !== $hp_val ) {
					\Damena_Elementor_Widgets\Security\Damena_Form_Guard::ban( $ip, $form_id );
					$ajax_handler->add_error( 'invalid_form', __( 'Invalid Form.', 'custom-damena-elementor-plugin' ) );
					break;
				}
			}
		}
	}

	/**
	 * Extract valid non-empty option values from an Elementor Select field config.
	 *
	 * @param array $raw_field Raw Elementor field settings.
	 * @return array<int, string>
	 */
	private function extract_allowed_select_values( array $raw_field ) {
		if ( empty( $raw_field['field_options'] ) ) {
			return [];
		}

		$lines  = preg_split( "/\r\n|\r|\n/", (string) $raw_field['field_options'] );
		$values = [];

		foreach ( $lines as $idx => $line ) {
			$line = trim( (string) $line );
			if ( '' === $line ) {
				continue;
			}
			if ( false !== strpos( $line, '|' ) ) {
				list( $label, $val ) = explode( '|', $line, 2 );
				$val = trim( $val );
				if ( '' !== $val ) {
					$values[] = $val;
				}
			} elseif ( 0 === $idx && preg_match( '/^(select|choose|pick|please|--)/i', $line ) ) {
				continue;
			} else {
				$values[] = $line;
			}
		}

		return $values;
	}

	/**
	 * Validate strict email format (RFC syntax + domain label + TLD >= 2 chars).
	 *
	 * @param string $email Candidate email.
	 * @return bool
	 */
	public static function is_valid_email( $email ) {
		$email = trim( (string) $email );
		if ( '' === $email || strlen( $email ) > 254 ) {
			return false;
		}
		if ( ! is_email( $email ) ) {
			return false;
		}

		$parts = explode( '@', $email );
		if ( 2 !== count( $parts ) ) {
			return false;
		}

		list( $local, $domain ) = $parts;
		if ( '' === $local || '' === $domain || false !== strpos( $local, '..' ) || false !== strpos( $domain, '..' ) ) {
			return false;
		}

		// Require at least one dot and a >=2-character alphabetic or punycode TLD.
		return (bool) preg_match( '/^(?:[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?\.)+(?:[A-Za-z]{2,24}|xn--[A-Za-z0-9-]{2,59})$/', $domain );
	}

	/**
	 * Validate and normalize an international phone number to E.164 (+<country><national>).
	 *
	 * @param string $raw_input     Submitted phone value (with or without +code).
	 * @param string $dial_fallback Selected dial code from paired <select>.
	 * @return string|\WP_Error Normalized E.164 phone number or WP_Error.
	 */
	public static function validate_and_normalize_phone( $raw_input, $dial_fallback = '+62' ) {
		$raw_input = trim( (string) $raw_input );
		if ( '' === $raw_input ) {
			return new \WP_Error( 'phone_empty', __( 'This field is required.', 'custom-damena-elementor-plugin' ) );
		}

		// Reject alphabetic characters or disallowed symbols early.
		if ( preg_match( '/[^0-9+\s\-().]/', $raw_input ) ) {
			return new \WP_Error(
				'phone_chars',
				__( 'Enter digits only for the phone number after the country code.', 'custom-damena-elementor-plugin' )
			);
		}

		$compact = preg_replace( '/[\s\-().]+/', '', $raw_input );
		$index   = self::get_dial_code_index();

		$dial_code = '';
		$national  = '';

		if ( 0 === strpos( $compact, '+' ) ) {
			foreach ( $index as $code => $meta ) {
				if ( 0 === strpos( $compact, $code ) ) {
					$dial_code = $code;
					$national  = substr( $compact, strlen( $code ) );
					break;
				}
			}

			if ( '' === $dial_code ) {
				return new \WP_Error(
					'phone_code',
					__( 'Select a valid country dial code.', 'custom-damena-elementor-plugin' )
				);
			}
		} else {
			$dial_fallback = preg_replace( '/[^0-9+]/', '', (string) $dial_fallback );
			if ( isset( $index[ $dial_fallback ] ) ) {
				$dial_code = $dial_fallback;
			} else {
				$dial_code = '+62';
			}
			$national = ltrim( $compact, '+' );
		}

		$meta            = $index[ $dial_code ];
		$min_nat         = (int) ( $meta['min'] ?? 6 );
		$max_nat         = (int) ( $meta['max'] ?? 14 );
		$code_digits     = substr( $dial_code, 1 );
		$had_trunk_zero  = ! empty( $meta['trunk_zero'] ) && 0 === strpos( $national, '0' );

		// Automatically strip an accidentally repeated country dial code (e.g. 6285119334719 when +62 is selected).
		if ( ! $had_trunk_zero && '' !== $code_digits && 0 === strpos( $national, $code_digits ) ) {
			$remainder = substr( $national, strlen( $code_digits ) );
			$has_trunk_after_dial = ! empty( $meta['trunk_zero'] ) && 0 === strpos( $remainder, '0' );
			if ( $has_trunk_after_dial ) {
				$remainder = ltrim( $remainder, '0' );
			}
			$rem_len              = strlen( $remainder );
			$is_id_mobile_with_62 = ( '62' === $code_digits && 1 === preg_match( '/^620?8/', $national ) );
			if ( $rem_len >= $min_nat && $rem_len <= $max_nat && ( strlen( $national ) > $max_nat || $has_trunk_after_dial || $is_id_mobile_with_62 ) ) {
				$national = $remainder;
			}
		}

		if ( $had_trunk_zero ) {
			$national = substr( $national, 1 );
		}

		if ( ! preg_match( '/^\d+$/', $national ) ) {
			return new \WP_Error(
				'phone_digits',
				__( 'Enter a valid phone number.', 'custom-damena-elementor-plugin' )
			);
		}

		$nat_len   = strlen( $national );
		$total_len = strlen( $code_digits ) + $nat_len;

		if ( $nat_len < $min_nat || $nat_len > $max_nat || $total_len < 7 || $total_len > 15 ) {
			return new \WP_Error(
				'phone_length',
				__( 'Enter a valid phone number for the selected country code.', 'custom-damena-elementor-plugin' )
			);
		}

		if ( preg_match( '/^(\d)\1+$/', $national ) ) {
			return new \WP_Error(
				'phone_junk',
				__( 'Enter a real phone number.', 'custom-damena-elementor-plugin' )
			);
		}

		return $dial_code . $national;
	}

	/**
	 * Validate a standalone website URL (allowing bare domain, normalizing to https://).
	 *
	 * @param string $value Raw input.
	 * @return string|\WP_Error Normalized URL or WP_Error.
	 */
	public static function validate_and_normalize_website( $value ) {
		$value = trim( (string) $value );
		if ( '' === $value || preg_match( '/\s/', $value ) || 0 === strpos( $value, '@' ) ) {
			return new \WP_Error(
				'website_invalid',
				__( 'Enter a valid website URL without spaces, such as yourcompany.com.', 'custom-damena-elementor-plugin' )
			);
		}

		// Reject non-HTTP(S) explicit schemes such as javascript:, data:, ftp:.
		if ( preg_match( '/^([A-Za-z][A-Za-z0-9+.-]*):/', $value, $matches ) ) {
			$scheme = strtolower( $matches[1] );
			if ( ! in_array( $scheme, [ 'http', 'https' ], true ) ) {
				return new \WP_Error(
					'website_scheme',
					__( 'Website links must use http:// or https://.', 'custom-damena-elementor-plugin' )
				);
			}
			$candidate = $value;
		} else {
			$candidate = 'https://' . ltrim( $value, '/' );
		}

		if ( preg_match( '/^https?:\/\/[^\/?#]*@/i', $candidate ) || false === filter_var( $candidate, FILTER_VALIDATE_URL ) ) {
			return new \WP_Error(
				'website_format',
				__( 'Enter a valid website URL, such as https://yourcompany.com.', 'custom-damena-elementor-plugin' )
			);
		}

		$parsed = wp_parse_url( $candidate );
		$host   = isset( $parsed['host'] ) ? strtolower( (string) $parsed['host'] ) : '';

		if ( '' === $host || 'localhost' === $host || false === strpos( $host, '.' ) ) {
			return new \WP_Error(
				'website_host',
				__( 'Enter a valid website domain, such as yourcompany.com.', 'custom-damena-elementor-plugin' )
			);
		}

		if ( ! preg_match( '/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+(?:[a-z]{2,24}|xn--[a-z0-9-]{2,59})$/', $host ) ) {
			return new \WP_Error(
				'website_tld',
				__( 'Enter a valid website domain with a valid extension, such as .com or .co.id.', 'custom-damena-elementor-plugin' )
			);
		}

		return $candidate;
	}

	/**
	 * Ensure known social media domains include a complete handle or profile path.
	 *
	 * @param string $host  Lowercase hostname.
	 * @param string $path  URL path component.
	 * @param string $query URL query string component.
	 * @return bool True for non-social websites or social links containing a handle path.
	 */
	public static function has_complete_social_profile_path( $host, $path, $query = '' ) {
		$host           = strtolower( trim( (string) $host ) );
		$social_domains = [
			'instagram.com',
			'instagr.am',
			'facebook.com',
			'fb.com',
			'fb.me',
			'tiktok.com',
			'x.com',
			'twitter.com',
			'linkedin.com',
			'lnkd.in',
			'youtube.com',
			'youtu.be',
			'threads.net',
			'threads.com',
			't.me',
			'telegram.me',
			'wa.me',
			'pinterest.com',
			'pin.it',
			'snapchat.com',
			'line.me',
			'bsky.app',
			'vk.com',
		];

		$matched_domain = '';
		foreach ( $social_domains as $domain ) {
			$suffix = '.' . $domain;
			if ( $host === $domain || substr( $host, -strlen( $suffix ) ) === $suffix ) {
				$matched_domain = $domain;
				break;
			}
		}

		if ( '' === $matched_domain ) {
			return true;
		}

		$trimmed_path = trim( (string) $path, '/' );
		$segments     = '' === $trimmed_path
			? []
			: array_values( array_filter( explode( '/', $trimmed_path ), static function ( $seg ) {
				return '' !== $seg;
			} ) );

		if ( empty( $segments ) ) {
			return false;
		}

		$first = $segments[0];
		$lower = strtolower( $first );

		// Reject bare "@" paths such as tiktok.com/@ or youtube.com/@.
		if ( 0 === strpos( $first, '@' ) && strlen( $first ) < 2 ) {
			return false;
		}

		if ( in_array( $matched_domain, [ 'facebook.com', 'fb.com' ], true ) ) {
			if ( 'profile.php' === $lower ) {
				return 1 === preg_match( '/(?:^|&)id=[^&]+/', (string) $query );
			}
			if ( 'people' === $lower ) {
				return count( $segments ) >= 2;
			}
		}

		if ( 'linkedin.com' === $matched_domain && in_array( $lower, [ 'in', 'company', 'showcase', 'school', 'pub', 'groups' ], true ) ) {
			return count( $segments ) >= 2;
		}

		if ( 'youtube.com' === $matched_domain && in_array( $lower, [ 'channel', 'c', 'user', 'handle' ], true ) ) {
			return count( $segments ) >= 2;
		}

		if ( 'snapchat.com' === $matched_domain && 'add' === $lower ) {
			return count( $segments ) >= 2;
		}

		if ( 'bsky.app' === $matched_domain && 'profile' === $lower ) {
			return count( $segments ) >= 2;
		}

		if ( 'line.me' === $matched_domain && 'ti' === $lower ) {
			return count( $segments ) >= 3;
		}

		return true;
	}

	/**
	 * Validate a combined website or social media link field (accepts full URL/domain, and social links must include a handle/profile path).
	 *
	 * @param string $value Raw input.
	 * @return string|\WP_Error Normalized value or WP_Error.
	 */
	public static function validate_and_normalize_website_or_social( $value ) {
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return '';
		}

		$website = self::validate_and_normalize_website( $value );
		if ( is_wp_error( $website ) ) {
			return new \WP_Error(
				'website_or_social_invalid',
				__( 'Enter a valid website (such as yourcompany.com) or complete social media link (such as instagram.com/username).', 'custom-damena-elementor-plugin' )
			);
		}

		$parsed = wp_parse_url( $website );
		$host   = isset( $parsed['host'] ) ? (string) $parsed['host'] : '';
		$path   = isset( $parsed['path'] ) ? (string) $parsed['path'] : '';
		$query  = isset( $parsed['query'] ) ? (string) $parsed['query'] : '';

		if ( ! self::has_complete_social_profile_path( $host, $path, $query ) ) {
			return new \WP_Error(
				'website_or_social_invalid',
				__( 'Enter a valid website (such as yourcompany.com) or complete social media link (such as instagram.com/username).', 'custom-damena-elementor-plugin' )
			);
		}

		return $website;
	}
}
