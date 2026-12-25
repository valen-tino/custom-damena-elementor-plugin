<?php
namespace Damena_Elementor_Widgets\Widgets;

use Damena_Elementor_Widgets\Accounts\Damena_Magic_Link;
use Damena_Elementor_Widgets\Accounts\Damena_Register_Handler;
use Damena_Elementor_Widgets\Security\Damena_Form_Guard;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Damena Register Form Widget.
 *
 * Fully editable Elementor Free buyer registration widget modeled on the
 * Elementor Login widget and extended with an "After Submissions" panel
 * supporting editable HTML confirmation emails to newly registered buyers.
 */
class Damena_Register_Form extends Widget_Base {

	/**
	 * Get widget name.
	 *
	 * @return string Widget name.
	 */
	public function get_name() {
		return Damena_Register_Handler::WIDGET_NAME;
	}

	/**
	 * Get widget title.
	 *
	 * @return string Widget title.
	 */
	public function get_title() {
		return esc_html__( 'Damena Register Form', 'custom-damena-elementor-plugin' );
	}

	/**
	 * Get widget icon.
	 *
	 * @return string Widget icon.
	 */
	public function get_icon() {
		return 'eicon-user-circle-o';
	}

	/**
	 * Get widget categories.
	 *
	 * @return array<int, string> Widget categories.
	 */
	public function get_categories() {
		return [ 'damena-elements' ];
	}

	/**
	 * Get widget keywords.
	 *
	 * @return array<int, string> Widget keywords.
	 */
	public function get_keywords() {
		return [ 'damena', 'register', 'signup', 'sign up', 'account', 'buyer', 'form', 'email' ];
	}

	/**
	 * Get style dependencies.
	 *
	 * @return array<int, string> Style dependencies.
	 */
	public function get_style_depends() {
		return [ 'damena-google-fonts', 'damena-register-form' ];
	}

	/**
	 * Get script dependencies.
	 *
	 * @return array<int, string> Script dependencies.
	 */
	public function get_script_depends() {
		return [ 'damena-register-form' ];
	}

	/**
	 * Register widget controls.
	 */
	protected function register_controls() {
		$this->register_content_fields_controls();
		$this->register_content_button_controls();
		$this->register_content_after_submissions_controls();
		$this->register_content_confirmation_email_controls();
		$this->register_content_magic_email_controls();
		$this->register_content_create_password_controls();
		$this->register_content_admin_email_controls();
		$this->register_content_additional_options_controls();
		$this->register_content_editor_preview_controls();

		$this->register_style_form_controls();
		$this->register_style_labels_controls();
		$this->register_style_fields_controls();
		$this->register_style_consent_controls();
		$this->register_style_button_controls();
		$this->register_style_secondary_button_controls();
		$this->register_style_tertiary_button_controls();
		$this->register_style_messages_controls();
		$this->register_style_logged_in_controls();
		$this->register_style_create_password_controls();
	}

	/**
	 * Content: Form Fields (mirrors Elementor Login widget).
	 */
	private function register_content_fields_controls() {
		$this->start_controls_section(
			'section_fields_content',
			[
				'label' => esc_html__( 'Form Fields', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'registration_mode',
			[
				'label'       => esc_html__( 'Registration Flow', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'one_time_link',
				'options'     => [
					'one_time_link' => esc_html__( 'One-Time Login Link (email confirmation)', 'custom-damena-elementor-plugin' ),
					'password'      => esc_html__( 'Password on Registration (legacy)', 'custom-damena-elementor-plugin' ),
				],
				'description' => esc_html__( 'One-time link: the buyer enters their details, receives a login link by email, then creates a password. Legacy: email + password immediately.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'show_labels',
			[
				'label'     => esc_html__( 'Label', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'label_on'  => esc_html__( 'Show', 'custom-damena-elementor-plugin' ),
				'label_off' => esc_html__( 'Hide', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'input_size',
			[
				'label'   => esc_html__( 'Input Size', 'custom-damena-elementor-plugin' ),
				'type'    => Controls_Manager::SELECT,
				'options' => [
					'xs' => esc_html__( 'Extra Small', 'custom-damena-elementor-plugin' ),
					'sm' => esc_html__( 'Small', 'custom-damena-elementor-plugin' ),
					'md' => esc_html__( 'Medium', 'custom-damena-elementor-plugin' ),
					'lg' => esc_html__( 'Large', 'custom-damena-elementor-plugin' ),
					'xl' => esc_html__( 'Extra Large', 'custom-damena-elementor-plugin' ),
				],
				'default' => 'lg',
			]
		);

		$this->add_control(
			'first_name_label',
			[
				'label'     => esc_html__( 'First Name Label', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'First name', 'custom-damena-elementor-plugin' ),
				'dynamic'   => [ 'active' => true ],
				'condition' => [ 'registration_mode' => 'one_time_link' ],
			]
		);

		$this->add_control(
			'first_name_placeholder',
			[
				'label'     => esc_html__( 'First Name Placeholder', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'Jane', 'custom-damena-elementor-plugin' ),
				'dynamic'   => [ 'active' => true ],
				'condition' => [ 'registration_mode' => 'one_time_link' ],
			]
		);

		$this->add_control(
			'last_name_label',
			[
				'label'     => esc_html__( 'Last Name Label', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'Last name', 'custom-damena-elementor-plugin' ),
				'dynamic'   => [ 'active' => true ],
				'condition' => [ 'registration_mode' => 'one_time_link' ],
			]
		);

		$this->add_control(
			'last_name_placeholder',
			[
				'label'     => esc_html__( 'Last Name Placeholder', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'Doe', 'custom-damena-elementor-plugin' ),
				'dynamic'   => [ 'active' => true ],
				'condition' => [ 'registration_mode' => 'one_time_link' ],
			]
		);

		$this->add_control(
			'phone_label',
			[
				'label'     => esc_html__( 'Phone Label', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'Phone number', 'custom-damena-elementor-plugin' ),
				'dynamic'   => [ 'active' => true ],
				'condition' => [ 'registration_mode' => 'one_time_link' ],
			]
		);

		$this->add_control(
			'phone_placeholder',
			[
				'label'     => esc_html__( 'Phone Placeholder', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( '812 3456 7890', 'custom-damena-elementor-plugin' ),
				'dynamic'   => [ 'active' => true ],
				'condition' => [ 'registration_mode' => 'one_time_link' ],
			]
		);

		$this->add_control(
			'show_password_toggle',
			[
				'label'     => esc_html__( 'Show Password Toggle', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'label_on'  => esc_html__( 'Show', 'custom-damena-elementor-plugin' ),
				'label_off' => esc_html__( 'Hide', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'min_password_length',
			[
				'label'       => esc_html__( 'Minimum Password Length', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 8,
				'max'         => 64,
				'step'        => 1,
				'default'     => 8,
				'description' => esc_html__( 'WordPress buyer accounts enforce a minimum floor of 8 characters.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'terms_heading',
			[
				'label'     => esc_html__( 'Terms & Privacy Consent', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'show_terms_checkbox',
			[
				'label'       => esc_html__( 'Require Consent Checkbox', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'label_on'    => esc_html__( 'Show', 'custom-damena-elementor-plugin' ),
				'label_off'   => esc_html__( 'Hide', 'custom-damena-elementor-plugin' ),
				'description' => esc_html__( 'Requires buyers to accept the Terms and Conditions and Privacy Policy before registering.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'terms_prefix_text',
			[
				'label'     => esc_html__( 'Consent Prefix Text', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'I agree to the', 'custom-damena-elementor-plugin' ),
				'dynamic'   => [ 'active' => true ],
				'condition' => [
					'show_terms_checkbox' => 'yes',
				],
			]
		);

		$this->add_control(
			'terms_link_text',
			[
				'label'     => esc_html__( 'Terms Link Label', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'Terms and Conditions', 'custom-damena-elementor-plugin' ),
				'dynamic'   => [ 'active' => true ],
				'condition' => [
					'show_terms_checkbox' => 'yes',
				],
			]
		);

		$this->add_control(
			'terms_url',
			[
				'label'       => esc_html__( 'Terms and Conditions URL', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::URL,
				'default'     => [
					'url'         => '/terms-and-conditions/',
					'is_external' => true,
				],
				'placeholder' => 'https://company-staging.damenabali.com/terms-and-conditions/',
				'dynamic'     => [ 'active' => true ],
				'description' => esc_html__( 'Relative paths such as /terms-and-conditions/ resolve to the current site domain automatically.', 'custom-damena-elementor-plugin' ),
				'condition'   => [
					'show_terms_checkbox' => 'yes',
				],
			]
		);

		$this->add_control(
			'terms_connector_text',
			[
				'label'     => esc_html__( 'Connector Text', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'and', 'custom-damena-elementor-plugin' ),
				'dynamic'   => [ 'active' => true ],
				'condition' => [
					'show_terms_checkbox' => 'yes',
				],
			]
		);

		$this->add_control(
			'privacy_link_text',
			[
				'label'     => esc_html__( 'Privacy Link Label', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'Privacy Policy', 'custom-damena-elementor-plugin' ),
				'dynamic'   => [ 'active' => true ],
				'condition' => [
					'show_terms_checkbox' => 'yes',
				],
			]
		);

		$this->add_control(
			'privacy_url',
			[
				'label'       => esc_html__( 'Privacy Policy URL', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::URL,
				'default'     => [
					'url'         => '/privacy-policy/',
					'is_external' => true,
				],
				'placeholder' => 'https://company-staging.damenabali.com/privacy-policy/',
				'dynamic'     => [ 'active' => true ],
				'description' => esc_html__( 'Relative paths such as /privacy-policy/ resolve to the current site domain automatically.', 'custom-damena-elementor-plugin' ),
				'condition'   => [
					'show_terms_checkbox' => 'yes',
				],
			]
		);

		$this->add_control(
			'terms_suffix_text',
			[
				'label'     => esc_html__( 'Consent Suffix Text', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => '.',
				'dynamic'   => [ 'active' => true ],
				'condition' => [
					'show_terms_checkbox' => 'yes',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Content: Button (mirrors Elementor Login widget).
	 */
	private function register_content_button_controls() {
		$this->start_controls_section(
			'section_button_content',
			[
				'label' => esc_html__( 'Button', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'button_text',
			[
				'label'   => esc_html__( 'Text', 'custom-damena-elementor-plugin' ),
				'type'    => Controls_Manager::TEXT,
				'dynamic' => [ 'active' => true ],
				'default' => esc_html__( 'Create account', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'button_size',
			[
				'label'   => esc_html__( 'Size', 'custom-damena-elementor-plugin' ),
				'type'    => Controls_Manager::SELECT,
				'options' => [
					'xs' => esc_html__( 'Extra Small', 'custom-damena-elementor-plugin' ),
					'sm' => esc_html__( 'Small', 'custom-damena-elementor-plugin' ),
					'md' => esc_html__( 'Medium', 'custom-damena-elementor-plugin' ),
					'lg' => esc_html__( 'Large', 'custom-damena-elementor-plugin' ),
					'xl' => esc_html__( 'Extra Large', 'custom-damena-elementor-plugin' ),
				],
				'default' => 'md',
			]
		);

		$this->add_responsive_control(
			'align',
			[
				'label'        => esc_html__( 'Alignment', 'custom-damena-elementor-plugin' ),
				'type'         => Controls_Manager::CHOOSE,
				'options'      => [
					'start'   => [
						'title' => esc_html__( 'Left', 'custom-damena-elementor-plugin' ),
						'icon'  => 'eicon-text-align-left',
					],
					'center'  => [
						'title' => esc_html__( 'Center', 'custom-damena-elementor-plugin' ),
						'icon'  => 'eicon-text-align-center',
					],
					'end'     => [
						'title' => esc_html__( 'Right', 'custom-damena-elementor-plugin' ),
						'icon'  => 'eicon-text-align-right',
					],
					'stretch' => [
						'title' => esc_html__( 'Justified', 'custom-damena-elementor-plugin' ),
						'icon'  => 'eicon-text-align-justify',
					],
				],
				'prefix_class' => 'elementor%s-button-align-',
				'default'      => 'stretch',
			]
		);

		$this->add_control(
			'secondary_button_heading',
			[
				'label'     => esc_html__( 'Secondary Button (Log in)', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'show_secondary_button',
			[
				'label'       => esc_html__( 'Show "Log in instead" Button', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'label_on'    => esc_html__( 'Show', 'custom-damena-elementor-plugin' ),
				'label_off'   => esc_html__( 'Hide', 'custom-damena-elementor-plugin' ),
				'description' => esc_html__( 'Automatically hidden whenever the visitor is already logged in.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'secondary_button_text',
			[
				'label'     => esc_html__( 'Text', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::TEXT,
				'dynamic'   => [ 'active' => true ],
				'default'   => esc_html__( 'Log in instead', 'custom-damena-elementor-plugin' ),
				'condition' => [
					'show_secondary_button' => 'yes',
				],
			]
		);

		$this->add_control(
			'secondary_button_url',
			[
				'label'       => esc_html__( 'Link URL', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::URL,
				'default'     => [ 'url' => '/login/' ],
				'placeholder' => '/login/',
				'dynamic'     => [ 'active' => true ],
				'condition'   => [
					'show_secondary_button' => 'yes',
				],
			]
		);

		$this->add_control(
			'tertiary_button_heading',
			[
				'label'     => esc_html__( 'Tertiary Button (Catalogue)', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'show_tertiary_button',
			[
				'label'     => esc_html__( 'Show "Back to the catalogue" Button', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'label_on'  => esc_html__( 'Show', 'custom-damena-elementor-plugin' ),
				'label_off' => esc_html__( 'Hide', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'tertiary_button_text',
			[
				'label'     => esc_html__( 'Text', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::TEXT,
				'dynamic'   => [ 'active' => true ],
				'default'   => esc_html__( 'Back to the catalogue', 'custom-damena-elementor-plugin' ),
				'condition' => [
					'show_tertiary_button' => 'yes',
				],
			]
		);

		$this->add_control(
			'tertiary_button_url',
			[
				'label'       => esc_html__( 'Link URL', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::URL,
				'default'     => [ 'url' => '/products/' ],
				'placeholder' => '/products/',
				'dynamic'     => [ 'active' => true ],
				'condition'   => [
					'show_tertiary_button' => 'yes',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Content: After Submissions selector panel.
	 */
	private function register_content_after_submissions_controls() {
		$this->start_controls_section(
			'section_after_submissions',
			[
				'label' => esc_html__( 'After Submissions', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'submit_actions',
			[
				'label'       => esc_html__( 'Add Action', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'render_type' => 'none',
				'default'     => [ 'confirmation_email' ],
				'options'     => [
					'confirmation_email' => esc_html__( 'Confirmation Email', 'custom-damena-elementor-plugin' ),
					'admin_email'        => esc_html__( 'Admin Notification', 'custom-damena-elementor-plugin' ),
				],
				'description' => esc_html__( 'Choose actions to run after a new buyer account is created. Selecting an action opens its settings section below.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Content: Confirmation Email settings (revealed when selected in After Submissions).
	 */
	private function register_content_confirmation_email_controls() {
		$this->start_controls_section(
			'section_confirmation_email',
			[
				'label'     => esc_html__( 'Confirmation Email', 'custom-damena-elementor-plugin' ),
				'tab'       => Controls_Manager::TAB_CONTENT,
				'condition' => [
					'submit_actions'    => 'confirmation_email',
					'registration_mode' => 'password',
				],
			]
		);

		$this->add_control(
			'confirmation_email_recipient_notice',
			[
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => '<div style="padding:10px 12px;border-left:3px solid #14415F;background:#F5EFE2;color:#10273C;font-size:12px;line-height:1.5;border-radius:4px;"><strong>'
					. esc_html__( 'Recipient:', 'custom-damena-elementor-plugin' )
					. '</strong> '
					. esc_html__( 'Sent automatically to the newly registered buyer email address.', 'custom-damena-elementor-plugin' )
					. '</div>',
				'content_classes' => 'damena-elementor-notice',
			]
		);

		$this->add_control(
			'confirmation_email_subject',
			[
				'label'       => esc_html__( 'Subject', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => esc_html__( 'Welcome to Damena Seafood: Your Buyer Account Is Ready', 'custom-damena-elementor-plugin' ),
				'placeholder' => esc_html__( 'Welcome to Damena Seafood: Your Buyer Account Is Ready', 'custom-damena-elementor-plugin' ),
				'label_block' => true,
				'render_type' => 'none',
				'dynamic'     => [ 'active' => true ],
			]
		);

		$this->add_control(
			'confirmation_email_content_type',
			[
				'label'       => esc_html__( 'Send As', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'html',
				'render_type' => 'none',
				'options'     => [
					'html'  => esc_html__( 'HTML', 'custom-damena-elementor-plugin' ),
					'plain' => esc_html__( 'Plain Text', 'custom-damena-elementor-plugin' ),
				],
			]
		);

		$this->add_control(
			'confirmation_email_logo',
			[
				'label'       => esc_html__( 'Email Header Logo (Optional)', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::MEDIA,
				'default'     => [ 'url' => '' ],
				'render_type' => 'none',
				'condition'   => [
					'confirmation_email_content_type' => 'html',
				],
				'description' => esc_html__( 'Used for {logo_url} and {logo_html}. Leave empty to fall back to the site custom logo or a clean text wordmark.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'confirmation_email_html',
			[
				'label'       => esc_html__( 'Email HTML Content', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::CODE,
				'language'    => 'html',
				'rows'        => 18,
				'default'     => Damena_Register_Handler::get_default_confirmation_email_html(),
				'render_type' => 'none',
				'dynamic'     => [ 'active' => true ],
				'condition'   => [
					'confirmation_email_content_type' => 'html',
				],
				'description' => esc_html__( 'Available tokens: {email}, {username}, {site_name}, {site_url}, {catalogue_url}, {account_url}, {login_url}, {reset_password_url}, {logo_url}, {logo_html}, {year}.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'confirmation_email_plain',
			[
				'label'       => esc_html__( 'Plain Text Content', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 10,
				'default'     => Damena_Register_Handler::get_default_confirmation_email_plain(),
				'render_type' => 'none',
				'dynamic'     => [ 'active' => true ],
				'condition'   => [
					'confirmation_email_content_type' => 'plain',
				],
				'description' => esc_html__( 'Available tokens: {email}, {username}, {site_name}, {site_url}, {catalogue_url}, {account_url}, {login_url}, {reset_password_url}, {year}.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'confirmation_email_from',
			[
				'label'       => esc_html__( 'From Email', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => Damena_Register_Handler::get_default_from_email(),
				'render_type' => 'none',
				'separator'   => 'before',
				'dynamic'     => [ 'active' => true ],
			]
		);

		$this->add_control(
			'confirmation_email_from_name',
			[
				'label'       => esc_html__( 'From Name', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
				'render_type' => 'none',
				'dynamic'     => [ 'active' => true ],
			]
		);

		$this->add_control(
			'confirmation_email_reply_to',
			[
				'label'       => esc_html__( 'Reply-To', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => Damena_Register_Handler::get_default_from_email(),
				'render_type' => 'none',
				'dynamic'     => [ 'active' => true ],
			]
		);

		$this->add_control(
			'confirmation_email_cc',
			[
				'label'       => esc_html__( 'Cc', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'title'       => esc_html__( 'Separate emails with commas', 'custom-damena-elementor-plugin' ),
				'render_type' => 'none',
				'dynamic'     => [ 'active' => true ],
			]
		);

		$this->add_control(
			'confirmation_email_bcc',
			[
				'label'       => esc_html__( 'Bcc', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'title'       => esc_html__( 'Separate emails with commas', 'custom-damena-elementor-plugin' ),
				'render_type' => 'none',
				'dynamic'     => [ 'active' => true ],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Content: One-Time Login Email settings (one-time-link flow).
	 */
	private function register_content_magic_email_controls() {
		$this->start_controls_section(
			'section_magic_email',
			[
				'label'     => esc_html__( 'One-Time Login Email', 'custom-damena-elementor-plugin' ),
				'tab'       => Controls_Manager::TAB_CONTENT,
				'condition' => [
					'registration_mode' => 'one_time_link',
				],
			]
		);

		$this->add_control(
			'magic_email_notice',
			[
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => '<div style="padding:10px 12px;border-left:3px solid #14415F;background:#F5EFE2;color:#10273C;font-size:12px;line-height:1.5;border-radius:4px;"><strong>'
					. esc_html__( 'Recipient:', 'custom-damena-elementor-plugin' )
					. '</strong> '
					. esc_html__( 'Sent automatically to the email address entered in the registration form. It contains the one-time login link the buyer needs to create their password.', 'custom-damena-elementor-plugin' )
					. '</div>',
				'content_classes' => 'damena-elementor-notice',
			]
		);

		$this->add_control(
			'magic_email_subject',
			[
				'label'       => esc_html__( 'Subject', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => esc_html__( 'Finish creating your Damena account', 'custom-damena-elementor-plugin' ),
				'placeholder' => esc_html__( 'Finish creating your Damena account', 'custom-damena-elementor-plugin' ),
				'label_block' => true,
				'render_type' => 'none',
				'dynamic'     => [ 'active' => true ],
			]
		);

		$this->add_control(
			'magic_email_content_type',
			[
				'label'       => esc_html__( 'Send As', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'html',
				'render_type' => 'none',
				'options'     => [
					'html'  => esc_html__( 'HTML', 'custom-damena-elementor-plugin' ),
					'plain' => esc_html__( 'Plain Text', 'custom-damena-elementor-plugin' ),
				],
			]
		);

		$this->add_control(
			'magic_email_logo',
			[
				'label'       => esc_html__( 'Email Header Logo (Optional)', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::MEDIA,
				'default'     => [ 'url' => '' ],
				'render_type' => 'none',
				'condition'   => [
					'magic_email_content_type' => 'html',
				],
				'description' => esc_html__( 'Used for {logo_url} and {logo_html}. Leave empty to fall back to the site custom logo or a clean text wordmark.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'magic_email_html',
			[
				'label'       => esc_html__( 'Email HTML Content', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::CODE,
				'language'    => 'html',
				'rows'        => 18,
				'default'     => Damena_Register_Handler::get_default_magic_email_html(),
				'render_type' => 'none',
				'dynamic'     => [ 'active' => true ],
				'condition'   => [
					'magic_email_content_type' => 'html',
				],
				'description' => esc_html__( 'Available tokens: {one_time_login_url}, {create_password_url}, {first_name}, {last_name}, {display_name}, {email}, {phone}, {expires_in}, {site_name}, {site_url}, {login_url}, {logo_url}, {logo_html}, {year}.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'magic_email_plain',
			[
				'label'       => esc_html__( 'Plain Text Content', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 10,
				'default'     => Damena_Register_Handler::get_default_magic_email_plain(),
				'render_type' => 'none',
				'dynamic'     => [ 'active' => true ],
				'condition'   => [
					'magic_email_content_type' => 'plain',
				],
				'description' => esc_html__( 'Available tokens: {one_time_login_url}, {create_password_url}, {first_name}, {last_name}, {display_name}, {email}, {phone}, {expires_in}, {site_name}, {site_url}, {login_url}, {year}.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'magic_email_from',
			[
				'label'       => esc_html__( 'From Email', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => Damena_Register_Handler::get_default_from_email(),
				'render_type' => 'none',
				'separator'   => 'before',
				'dynamic'     => [ 'active' => true ],
			]
		);

		$this->add_control(
			'magic_email_from_name',
			[
				'label'       => esc_html__( 'From Name', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
				'render_type' => 'none',
				'dynamic'     => [ 'active' => true ],
			]
		);

		$this->add_control(
			'magic_email_reply_to',
			[
				'label'       => esc_html__( 'Reply-To', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => Damena_Register_Handler::get_default_from_email(),
				'render_type' => 'none',
				'dynamic'     => [ 'active' => true ],
			]
		);

		$this->add_control(
			'magic_email_cc',
			[
				'label'       => esc_html__( 'Cc', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'title'       => esc_html__( 'Separate emails with commas', 'custom-damena-elementor-plugin' ),
				'render_type' => 'none',
				'dynamic'     => [ 'active' => true ],
			]
		);

		$this->add_control(
			'magic_email_bcc',
			[
				'label'       => esc_html__( 'Bcc', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'title'       => esc_html__( 'Separate emails with commas', 'custom-damena-elementor-plugin' ),
				'render_type' => 'none',
				'dynamic'     => [ 'active' => true ],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Content: Create Password state (shown after the one-time login link).
	 */
	private function register_content_create_password_controls() {
		$this->start_controls_section(
			'section_create_password',
			[
				'label'     => esc_html__( 'Create Password', 'custom-damena-elementor-plugin' ),
				'tab'       => Controls_Manager::TAB_CONTENT,
				'condition' => [
					'registration_mode' => 'one_time_link',
				],
			]
		);

		$this->add_control(
			'create_password_title',
			[
				'label'   => esc_html__( 'Title', 'custom-damena-elementor-plugin' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Create your password', 'custom-damena-elementor-plugin' ),
				'dynamic' => [ 'active' => true ],
			]
		);

		$this->add_control(
			'create_password_description',
			[
				'label'       => esc_html__( 'Description', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 2,
				'default'     => esc_html__( 'Choose a password for {email} to finish setting up your account.', 'custom-damena-elementor-plugin' ),
				'description' => esc_html__( 'Use {email} to show the account email address.', 'custom-damena-elementor-plugin' ),
				'dynamic'     => [ 'active' => true ],
			]
		);

		$this->add_control(
			'create_password_new_label',
			[
				'label'   => esc_html__( 'New Password Label', 'custom-damena-elementor-plugin' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'New password', 'custom-damena-elementor-plugin' ),
				'dynamic' => [ 'active' => true ],
			]
		);

		$this->add_control(
			'create_password_new_placeholder',
			[
				'label'   => esc_html__( 'New Password Placeholder', 'custom-damena-elementor-plugin' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Create a password', 'custom-damena-elementor-plugin' ),
				'dynamic' => [ 'active' => true ],
			]
		);

		$this->add_control(
			'create_password_confirm_label',
			[
				'label'   => esc_html__( 'Confirm Password Label', 'custom-damena-elementor-plugin' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Repeat password', 'custom-damena-elementor-plugin' ),
				'dynamic' => [ 'active' => true ],
			]
		);

		$this->add_control(
			'create_password_confirm_placeholder',
			[
				'label'   => esc_html__( 'Confirm Password Placeholder', 'custom-damena-elementor-plugin' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Repeat your password', 'custom-damena-elementor-plugin' ),
				'dynamic' => [ 'active' => true ],
			]
		);

		$this->add_control(
			'create_password_button_text',
			[
				'label'   => esc_html__( 'Button Text', 'custom-damena-elementor-plugin' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Save password', 'custom-damena-elementor-plugin' ),
				'dynamic' => [ 'active' => true ],
			]
		);

		$this->add_control(
			'create_password_warning_text',
			[
				'label'       => esc_html__( 'Leave Warning Notice', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 3,
				'default'     => esc_html__( 'Please finish creating your password before leaving this page or closing your browser. If you leave now, you will be logged out and will need to reopen the same login link from your email. If the link is past its 24-hour expiry, you will need to register again from the beginning.', 'custom-damena-elementor-plugin' ),
				'description' => esc_html__( 'Shown inline above the password form so buyers see the rule before leaving or closing their browser.', 'custom-damena-elementor-plugin' ),
				'separator'   => 'before',
				'dynamic'     => [ 'active' => true ],
			]
		);

		$this->add_control(
			'create_password_leave_title',
			[
				'label'   => esc_html__( 'Leave Dialog Title', 'custom-damena-elementor-plugin' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Leave without creating your password?', 'custom-damena-elementor-plugin' ),
				'dynamic' => [ 'active' => true ],
			]
		);

		$this->add_control(
			'create_password_leave_message',
			[
				'label'   => esc_html__( 'Leave Dialog Message', 'custom-damena-elementor-plugin' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 3,
				'default' => esc_html__( 'If you move to another page or close your browser before saving your password, you will be logged out. You can return using the same login link from your email, as long as it has not expired after 24 hours. If it has expired, you will need to register again from the beginning.', 'custom-damena-elementor-plugin' ),
				'dynamic' => [ 'active' => true ],
			]
		);

		$this->add_control(
			'create_password_leave_stay_text',
			[
				'label'   => esc_html__( 'Leave Dialog Stay Button', 'custom-damena-elementor-plugin' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Stay and create password', 'custom-damena-elementor-plugin' ),
				'dynamic' => [ 'active' => true ],
			]
		);

		$this->add_control(
			'create_password_leave_confirm_text',
			[
				'label'   => esc_html__( 'Leave Dialog Confirm Button', 'custom-damena-elementor-plugin' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Leave and log out', 'custom-damena-elementor-plugin' ),
				'dynamic' => [ 'active' => true ],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Content: Optional Admin Notification Email settings.
	 */
	private function register_content_admin_email_controls() {
		$this->start_controls_section(
			'section_admin_email',
			[
				'label'     => esc_html__( 'Admin Notification', 'custom-damena-elementor-plugin' ),
				'tab'       => Controls_Manager::TAB_CONTENT,
				'condition' => [
					'submit_actions' => 'admin_email',
				],
			]
		);

		$this->add_control(
			'admin_email_to',
			[
				'label'       => esc_html__( 'To', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => (string) get_option( 'admin_email' ),
				'placeholder' => (string) get_option( 'admin_email' ),
				'label_block' => true,
				'title'       => esc_html__( 'Separate emails with commas', 'custom-damena-elementor-plugin' ),
				'render_type' => 'none',
				'dynamic'     => [ 'active' => true ],
			]
		);

		$this->add_control(
			'admin_email_subject',
			[
				'label'       => esc_html__( 'Subject', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => esc_html__( 'New Buyer Account Registration: {email}', 'custom-damena-elementor-plugin' ),
				'label_block' => true,
				'render_type' => 'none',
				'dynamic'     => [ 'active' => true ],
			]
		);

		$this->add_control(
			'admin_email_content_type',
			[
				'label'       => esc_html__( 'Send As', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'html',
				'render_type' => 'none',
				'options'     => [
					'html'  => esc_html__( 'HTML', 'custom-damena-elementor-plugin' ),
					'plain' => esc_html__( 'Plain Text', 'custom-damena-elementor-plugin' ),
				],
			]
		);

		$this->add_control(
			'admin_email_html',
			[
				'label'       => esc_html__( 'Notification HTML Content', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::CODE,
				'language'    => 'html',
				'rows'        => 12,
				'default'     => Damena_Register_Handler::get_default_admin_email_html(),
				'render_type' => 'none',
				'dynamic'     => [ 'active' => true ],
				'condition'   => [
					'admin_email_content_type' => 'html',
				],
			]
		);

		$this->add_control(
			'admin_email_plain',
			[
				'label'       => esc_html__( 'Plain Text Content', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 6,
				'default'     => "New buyer registration on {site_name}\nEmail: {email}\nUsername: {username}\nRegistered: {date} {time}",
				'render_type' => 'none',
				'dynamic'     => [ 'active' => true ],
				'condition'   => [
					'admin_email_content_type' => 'plain',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Content: Additional Options (modeled directly on Elementor Login widget).
	 */
	private function register_content_additional_options_controls() {
		$this->start_controls_section(
			'section_register_content',
			[
				'label' => esc_html__( 'Additional Options', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'redirect_after_register',
			[
				'label'     => esc_html__( 'Redirect After Registration', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'label_off' => esc_html__( 'Off', 'custom-damena-elementor-plugin' ),
				'label_on'  => esc_html__( 'On', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'redirect_url',
			[
				'type'        => Controls_Manager::URL,
				'show_label'  => false,
				'options'     => false,
				'default'     => [ 'url' => '/products/' ],
				'placeholder' => '/products/',
				'description' => esc_html__( 'Note: Because of security reasons, you can ONLY use your current domain here.', 'custom-damena-elementor-plugin' ),
				'dynamic'     => [ 'active' => true ],
				'condition'   => [
					'redirect_after_register' => 'yes',
				],
			]
		);

		$this->add_control(
			'check_email_redirect',
			[
				'label'       => esc_html__( 'Redirect After Sending Login Email', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::URL,
				'show_label'  => true,
				'options'     => false,
				'default'     => [ 'url' => '' ],
				'placeholder' => '/check-your-email/',
				'description' => esc_html__( 'Optional. Leave empty to show the "check your email" card on this page. Only used by the one-time login link flow.', 'custom-damena-elementor-plugin' ),
				'dynamic'     => [ 'active' => true ],
				'condition'   => [
					'registration_mode' => 'one_time_link',
				],
			]
		);

		$this->add_control(
			'auto_login',
			[
				'label'       => esc_html__( 'Log In Immediately', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'label_off'   => esc_html__( 'Off', 'custom-damena-elementor-plugin' ),
				'label_on'    => esc_html__( 'On', 'custom-damena-elementor-plugin' ),
				'description' => esc_html__( 'Gives newly registered buyers immediate Tier 1 catalogue access without an approval wall.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'show_helper_note',
			[
				'label'     => esc_html__( 'Instant Access Note', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'label_off' => esc_html__( 'Hide', 'custom-damena-elementor-plugin' ),
				'label_on'  => esc_html__( 'Show', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'helper_note_text',
			[
				'label'     => esc_html__( 'Note Text', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::TEXTAREA,
				'rows'      => 2,
				'default'   => esc_html__( 'Your account works right away: you are logged in and can explore full product spec sheets, cut guides, and culinary notes immediately.', 'custom-damena-elementor-plugin' ),
				'dynamic'   => [ 'active' => true ],
				'condition' => [
					'show_helper_note' => 'yes',
				],
			]
		);

		$this->add_control(
			'show_login_link',
			[
				'label'     => esc_html__( 'Login Link', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => '',
				'label_off' => esc_html__( 'Hide', 'custom-damena-elementor-plugin' ),
				'label_on'  => esc_html__( 'Show', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'login_link_prefix',
			[
				'label'     => esc_html__( 'Login Prompt Text', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'Already have an account?', 'custom-damena-elementor-plugin' ),
				'dynamic'   => [ 'active' => true ],
				'condition' => [
					'show_login_link' => 'yes',
				],
			]
		);

		$this->add_control(
			'login_link_text',
			[
				'label'     => esc_html__( 'Login Link Label', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'Log in', 'custom-damena-elementor-plugin' ),
				'dynamic'   => [ 'active' => true ],
				'condition' => [
					'show_login_link' => 'yes',
				],
			]
		);

		$this->add_control(
			'login_url',
			[
				'label'       => esc_html__( 'Login URL', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::URL,
				'default'     => [ 'url' => '/login/' ],
				'placeholder' => '/login/',
				'dynamic'     => [ 'active' => true ],
				'condition'   => [
					'show_login_link' => 'yes',
				],
			]
		);

		$this->add_control(
			'show_logged_in_message',
			[
				'label'     => esc_html__( 'Logged in Message', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'label_off' => esc_html__( 'Hide', 'custom-damena-elementor-plugin' ),
				'label_on'  => esc_html__( 'Show', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'logged_in_heading',
			[
				'label'     => esc_html__( 'Logged in Heading', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'You are already registered', 'custom-damena-elementor-plugin' ),
				'dynamic'   => [ 'active' => true ],
				'condition' => [
					'show_logged_in_message' => 'yes',
				],
			]
		);

		$this->add_control(
			'logged_in_message',
			[
				'label'     => esc_html__( 'Logged in Description', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::TEXTAREA,
				'rows'      => 2,
				'default'   => esc_html__( 'You are logged in, so you can head straight to the catalogue.', 'custom-damena-elementor-plugin' ),
				'dynamic'   => [ 'active' => true ],
				'condition' => [
					'show_logged_in_message' => 'yes',
				],
			]
		);

		$this->add_control(
			'logged_in_primary_text',
			[
				'label'     => esc_html__( 'Primary CTA Text', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'Browse the catalogue', 'custom-damena-elementor-plugin' ),
				'dynamic'   => [ 'active' => true ],
				'condition' => [
					'show_logged_in_message' => 'yes',
				],
			]
		);

		$this->add_control(
			'logged_in_primary_url',
			[
				'label'       => esc_html__( 'Primary CTA URL', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::URL,
				'default'     => [ 'url' => '/products/' ],
				'placeholder' => '/products/',
				'dynamic'     => [ 'active' => true ],
				'condition'   => [
					'show_logged_in_message' => 'yes',
				],
			]
		);

		$this->add_control(
			'logged_in_secondary_text',
			[
				'label'     => esc_html__( 'Secondary CTA Text', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'Manage your account', 'custom-damena-elementor-plugin' ),
				'dynamic'   => [ 'active' => true ],
				'condition' => [
					'show_logged_in_message' => 'yes',
				],
			]
		);

		$this->add_control(
			'logged_in_secondary_url',
			[
				'label'       => esc_html__( 'Secondary CTA URL', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::URL,
				'default'     => [ 'url' => '/my-account/' ],
				'placeholder' => '/my-account/',
				'dynamic'     => [ 'active' => true ],
				'condition'   => [
					'show_logged_in_message' => 'yes',
				],
			]
		);

		$this->add_control(
			'custom_labels',
			[
				'label'     => esc_html__( 'Custom Label', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::SWITCHER,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'email_label',
			[
				'label'      => esc_html__( 'Email Label', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::TEXT,
				'default'    => esc_html__( 'Email', 'custom-damena-elementor-plugin' ),
				'dynamic'    => [ 'active' => true ],
				'conditions' => [
					'relation' => 'or',
					'terms'    => [
						[
							'name'     => 'show_labels',
							'operator' => '===',
							'value'    => 'yes',
						],
						[
							'name'     => 'custom_labels',
							'operator' => '===',
							'value'    => 'yes',
						],
					],
				],
			]
		);

		$this->add_control(
			'email_placeholder',
			[
				'label'     => esc_html__( 'Email Placeholder', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'you@company.com', 'custom-damena-elementor-plugin' ),
				'dynamic'   => [ 'active' => true ],
				'condition' => [
					'custom_labels' => 'yes',
				],
			]
		);

		$this->add_control(
			'password_label',
			[
				'label'      => esc_html__( 'Password Label', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::TEXT,
				'default'    => esc_html__( 'Password (at least 8 characters)', 'custom-damena-elementor-plugin' ),
				'dynamic'    => [ 'active' => true ],
				'conditions' => [
					'relation' => 'or',
					'terms'    => [
						[
							'name'     => 'show_labels',
							'operator' => '===',
							'value'    => 'yes',
						],
						[
							'name'     => 'custom_labels',
							'operator' => '===',
							'value'    => 'yes',
						],
					],
				],
			]
		);

		$this->add_control(
			'password_placeholder',
			[
				'label'     => esc_html__( 'Password Placeholder', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'Create a password', 'custom-damena-elementor-plugin' ),
				'dynamic'   => [ 'active' => true ],
				'condition' => [
					'custom_labels' => 'yes',
				],
			]
		);

		$this->add_control(
			'custom_messages',
			[
				'label'     => esc_html__( 'Custom Messages', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::SWITCHER,
				'separator' => 'before',
			]
		);

		$defaults = Damena_Register_Handler::get_default_messages();

		$this->add_control(
			'msg_success',
			[
				'label'       => esc_html__( 'Success Message (When Redirect Is Off)', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => $defaults['success'],
				'label_block' => true,
				'dynamic'     => [ 'active' => true ],
				'condition'   => [
					'custom_messages' => 'yes',
				],
			]
		);

		$this->add_control(
			'msg_invalid_email',
			[
				'label'       => esc_html__( 'Invalid Email Error', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => $defaults['invalid_email'],
				'label_block' => true,
				'dynamic'     => [ 'active' => true ],
				'condition'   => [
					'custom_messages' => 'yes',
				],
			]
		);

		$this->add_control(
			'msg_email_used',
			[
				'label'       => esc_html__( 'Duplicate Email Error', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => $defaults['email_used'],
				'label_block' => true,
				'dynamic'     => [ 'active' => true ],
				'condition'   => [
					'custom_messages' => 'yes',
				],
			]
		);

		$this->add_control(
			'msg_short_password',
			[
				'label'       => esc_html__( 'Short Password Error', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => $defaults['short_password'],
				'label_block' => true,
				'dynamic'     => [ 'active' => true ],
				'condition'   => [
					'custom_messages' => 'yes',
				],
			]
		);

		$this->add_control(
			'msg_terms_required',
			[
				'label'       => esc_html__( 'Terms Consent Required Error', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => $defaults['terms_required'],
				'label_block' => true,
				'dynamic'     => [ 'active' => true ],
				'condition'   => [
					'custom_messages' => 'yes',
				],
			]
		);

		$this->add_control(
			'msg_failed',
			[
				'label'       => esc_html__( 'Registration Failed Error', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => $defaults['failed'],
				'label_block' => true,
				'dynamic'     => [ 'active' => true ],
				'condition'   => [
					'custom_messages' => 'yes',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Content: Editor Preview state switcher (matches Damena_Auth_Bar).
	 */
	private function register_content_editor_preview_controls() {
		$this->start_controls_section(
			'section_editor_preview',
			[
				'label' => esc_html__( 'Editor Preview', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'preview_state',
			[
				'label'       => esc_html__( 'Preview State', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'guest',
				'options'     => [
					'guest'           => esc_html__( 'Guest (Registration Form)', 'custom-damena-elementor-plugin' ),
					'logged_in'       => esc_html__( 'Logged In (Member Card)', 'custom-damena-elementor-plugin' ),
					'success'         => esc_html__( 'Form + Success Banner', 'custom-damena-elementor-plugin' ),
					'error'           => esc_html__( 'Form + Validation Error Banner', 'custom-damena-elementor-plugin' ),
					'sent'            => esc_html__( 'Check Email Card', 'custom-damena-elementor-plugin' ),
					'confirm'         => esc_html__( 'One-Time Link Confirm Card', 'custom-damena-elementor-plugin' ),
					'create_password' => esc_html__( 'Create Password Card', 'custom-damena-elementor-plugin' ),
				],
				'description' => esc_html__( 'Editor canvas only: pick which state to style. Visitors on the front end always see the live state.', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style: Form wrapper, row gap, links, helper note.
	 */
	private function register_style_form_controls() {
		$this->start_controls_section(
			'section_style',
			[
				'label' => esc_html__( 'Form', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'row_gap',
			[
				'label'      => esc_html__( 'Rows Gap', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'default'    => [
					'unit' => 'px',
					'size' => 16,
				],
				'range'      => [
					'px'  => [ 'max' => 60 ],
					'em'  => [ 'max' => 6 ],
					'rem' => [ 'max' => 6 ],
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-register-form .elementor-field-group'        => 'margin-bottom: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .damena-register-form .elementor-form-fields-wrapper' => 'margin-bottom: -{{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'links_color',
			[
				'label'     => esc_html__( 'Links Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#14415F',
				'selectors' => [
					'{{WRAPPER}} .damena-register-form__links a' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'links_hover_color',
			[
				'label'     => esc_html__( 'Links Hover Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#10273C',
				'selectors' => [
					'{{WRAPPER}} .damena-register-form__links a:hover, {{WRAPPER}} .damena-register-form__links a:focus' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'helper_note_color',
			[
				'label'     => esc_html__( 'Note Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#53606E',
				'separator' => 'before',
				'condition' => [
					'show_helper_note' => 'yes',
				],
				'selectors' => [
					'{{WRAPPER}} .damena-register-form__note' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'      => 'helper_note_typography',
				'label'     => esc_html__( 'Note Typography', 'custom-damena-elementor-plugin' ),
				'selector'  => '{{WRAPPER}} .damena-register-form__note',
				'condition' => [
					'show_helper_note' => 'yes',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style: Labels (mirrors Elementor Login widget).
	 */
	private function register_style_labels_controls() {
		$this->start_controls_section(
			'section_style_labels',
			[
				'label'     => esc_html__( 'Label', 'custom-damena-elementor-plugin' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [
					'show_labels!' => '',
				],
			]
		);

		$this->add_responsive_control(
			'label_spacing',
			[
				'label'      => esc_html__( 'Spacing', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'default'    => [
					'unit' => 'px',
					'size' => 12,
				],
				'range'      => [
					'px'  => [ 'max' => 60 ],
					'em'  => [ 'max' => 6 ],
					'rem' => [ 'max' => 6 ],
				],
				'selectors'  => [
					'body {{WRAPPER}} .damena-register-form .elementor-field-group > label' => 'padding-bottom: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'label_color',
			[
				'label'     => esc_html__( 'Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#10273C',
				'selectors' => [
					'{{WRAPPER}} .damena-register-form .elementor-form-fields-wrapper label.elementor-field-label' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'label_typography',
				'selector' => '{{WRAPPER}} .damena-register-form .elementor-form-fields-wrapper label.elementor-field-label',
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style: Fields (mirrors Elementor Login widget + focus border color).
	 */
	private function register_style_fields_controls() {
		$this->start_controls_section(
			'section_field_style',
			[
				'label' => esc_html__( 'Fields', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'field_text_color',
			[
				'label'     => esc_html__( 'Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#34495D',
				'selectors' => [
					'{{WRAPPER}} .damena-register-form .elementor-field-group .elementor-field' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'field_typography',
				'selector' => '{{WRAPPER}} .damena-register-form .elementor-field-group .elementor-field',
			]
		);

		$this->add_control(
			'field_background_color',
			[
				'label'     => esc_html__( 'Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#FFFFFF',
				'separator' => 'before',
				'selectors' => [
					'{{WRAPPER}} .damena-register-form .elementor-field-group .elementor-field' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'field_border_color',
			[
				'label'     => esc_html__( 'Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#8C826E',
				'separator' => 'before',
				'selectors' => [
					'{{WRAPPER}} .damena-register-form .elementor-field-group .elementor-field' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'field_focus_border_color',
			[
				'label'     => esc_html__( 'Focus Border & Ring Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#14415F',
				'selectors' => [
					'{{WRAPPER}} .damena-register-form .elementor-field-group .elementor-field:focus, {{WRAPPER}} .damena-register-form .elementor-field-group .elementor-field:focus-visible' => 'border-color: {{VALUE}}; outline-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'field_border_width',
			[
				'label'       => esc_html__( 'Border Width', 'custom-damena-elementor-plugin' ),
				'type'        => Controls_Manager::DIMENSIONS,
				'placeholder' => '1',
				'size_units'  => [ 'px', '%', 'em', 'rem', 'vw', 'custom' ],
				'default'     => [
					'top'      => '1',
					'right'    => '1',
					'bottom'   => '1',
					'left'     => '1',
					'unit'     => 'px',
					'isLinked' => true,
				],
				'selectors'   => [
					'{{WRAPPER}} .damena-register-form .elementor-field-group .elementor-field' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'field_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'default'    => [
					'top'      => '8',
					'right'    => '8',
					'bottom'   => '8',
					'left'     => '8',
					'unit'     => 'px',
					'isLinked' => true,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-register-form .elementor-field-group .elementor-field' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'field_padding',
			[
				'label'      => esc_html__( 'Padding', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .damena-register-form .elementor-field-group .elementor-field' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style: Terms & Privacy Consent Checkbox.
	 */
	private function register_style_consent_controls() {
		$this->start_controls_section(
			'section_style_consent',
			[
				'label'     => esc_html__( 'Consent Checkbox', 'custom-damena-elementor-plugin' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [
					'show_terms_checkbox' => 'yes',
				],
			]
		);

		$this->add_control(
			'consent_text_color',
			[
				'label'     => esc_html__( 'Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#34495D',
				'selectors' => [
					'{{WRAPPER}} .damena-register-form .damena-register-consent__text, {{WRAPPER}} .damena-register-form .damena-register-consent__label' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'consent_typography',
				'selector' => '{{WRAPPER}} .damena-register-form .damena-register-consent__text',
			]
		);

		$this->add_control(
			'consent_link_color',
			[
				'label'     => esc_html__( 'Link Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#14415F',
				'separator' => 'before',
				'selectors' => [
					'{{WRAPPER}} .damena-register-form .damena-register-consent__text a' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'consent_link_hover_color',
			[
				'label'     => esc_html__( 'Link Hover Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#10273C',
				'selectors' => [
					'{{WRAPPER}} .damena-register-form .damena-register-consent__text a:hover, {{WRAPPER}} .damena-register-form .damena-register-consent__text a:focus-visible' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'consent_checkbox_border_color',
			[
				'label'     => esc_html__( 'Checkbox Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#8C826E',
				'separator' => 'before',
				'selectors' => [
					'{{WRAPPER}} .damena-register-form .damena-register-consent__input' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'consent_checkbox_checked_color',
			[
				'label'     => esc_html__( 'Checked Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#10273C',
				'selectors' => [
					'{{WRAPPER}} .damena-register-form .damena-register-consent__input:checked' => 'background-color: {{VALUE}}; border-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style: Submit Button (Normal / Hover tabs matching Elementor Login widget).
	 */
	private function register_style_button_controls() {
		$this->start_controls_section(
			'section_button_style',
			[
				'label' => esc_html__( 'Primary Button', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'actions_gap',
			[
				'label'      => esc_html__( 'Action Buttons Gap', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem' ],
				'default'    => [
					'unit' => 'px',
					'size' => 12,
				],
				'range'      => [
					'px' => [ 'min' => 8, 'max' => 40 ],
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-register-form .elementor-field-type-submit'       => 'row-gap: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .damena-register-form .damena-register-form__alt-actions' => 'gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->start_controls_tabs( 'tabs_button_style' );

		$this->start_controls_tab(
			'tab_button_normal',
			[
				'label' => esc_html__( 'Normal', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'button_text_color',
			[
				'label'     => esc_html__( 'Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#FFFFFF',
				'selectors' => [
					'{{WRAPPER}} .damena-register-form .elementor-button' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'button_typography',
				'selector' => '{{WRAPPER}} .damena-register-form .elementor-button',
			]
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name'           => 'button_background',
				'types'          => [ 'classic', 'gradient' ],
				'exclude'        => [ 'image' ],
				'selector'       => '{{WRAPPER}} .damena-register-form .elementor-button',
				'fields_options' => [
					'background' => [
						'default' => 'classic',
					],
					'color'      => [
						'default' => '#10273C',
					],
				],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'      => 'button_border',
				'selector'  => '{{WRAPPER}} .damena-register-form .elementor-button',
				'separator' => 'before',
			]
		);

		$this->add_control(
			'button_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'default'    => [
					'top'      => '8',
					'right'    => '8',
					'bottom'   => '8',
					'left'     => '8',
					'unit'     => 'px',
					'isLinked' => true,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-register-form .elementor-button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'button_text_padding',
			[
				'label'      => esc_html__( 'Text Padding', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .damena-register-form .elementor-button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_button_hover',
			[
				'label' => esc_html__( 'Hover', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'button_hover_color',
			[
				'label'     => esc_html__( 'Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#FFFFFF',
				'selectors' => [
					'{{WRAPPER}} .damena-register-form .elementor-button:hover, {{WRAPPER}} .damena-register-form .elementor-button:focus-visible' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name'           => 'button_background_hover',
				'types'          => [ 'classic', 'gradient' ],
				'exclude'        => [ 'image' ],
				'selector'       => '{{WRAPPER}} .damena-register-form .elementor-button:hover, {{WRAPPER}} .damena-register-form .elementor-button:focus-visible',
				'fields_options' => [
					'background' => [
						'default' => 'classic',
					],
					'color'      => [
						'default' => '#14415F',
					],
				],
			]
		);

		$this->add_control(
			'button_hover_border_color',
			[
				'label'     => esc_html__( 'Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .damena-register-form .elementor-button:hover, {{WRAPPER}} .damena-register-form .elementor-button:focus-visible' => 'border-color: {{VALUE}};',
				],
				'condition' => [
					'button_border_border!' => '',
				],
			]
		);

		$this->add_control(
			'button_hover_animation',
			[
				'label' => esc_html__( 'Animation', 'custom-damena-elementor-plugin' ),
				'type'  => Controls_Manager::HOVER_ANIMATION,
			]
		);

		$this->add_control(
			'button_hover_transition_duration',
			[
				'label'      => esc_html__( 'Transition Duration', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 's', 'ms', 'custom' ],
				'default'    => [
					'unit' => 'ms',
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-register-form .elementor-button' => 'transition-duration: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/**
	 * Style: Secondary Button ("Log in instead").
	 */
	private function register_style_secondary_button_controls() {
		$this->start_controls_section(
			'section_secondary_button_style',
			[
				'label'     => esc_html__( 'Secondary Button', 'custom-damena-elementor-plugin' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [
					'show_secondary_button' => 'yes',
				],
			]
		);

		$this->start_controls_tabs( 'tabs_secondary_button_style' );

		$this->start_controls_tab(
			'tab_secondary_button_normal',
			[
				'label' => esc_html__( 'Normal', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'secondary_button_text_color',
			[
				'label'     => esc_html__( 'Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#14415F',
				'selectors' => [
					'{{WRAPPER}} .damena-register-form .damena-register-form__alt-btn--secondary' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'secondary_button_typography',
				'selector' => '{{WRAPPER}} .damena-register-form .damena-register-form__alt-btn--secondary',
			]
		);

		$this->add_control(
			'secondary_button_background_color',
			[
				'label'     => esc_html__( 'Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .damena-register-form .damena-register-form__alt-btn--secondary' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'secondary_button_border_color',
			[
				'label'     => esc_html__( 'Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#8C826E',
				'selectors' => [
					'{{WRAPPER}} .damena-register-form .damena-register-form__alt-btn--secondary' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'secondary_button_border_width',
			[
				'label'      => esc_html__( 'Border Width', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', 'rem' ],
				'default'    => [
					'top'      => '1',
					'right'    => '1',
					'bottom'   => '1',
					'left'     => '1',
					'unit'     => 'px',
					'isLinked' => true,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-register-form .damena-register-form__alt-btn--secondary' => 'border-style: solid; border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'secondary_button_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem' ],
				'default'    => [
					'top'      => '8',
					'right'    => '8',
					'bottom'   => '8',
					'left'     => '8',
					'unit'     => 'px',
					'isLinked' => true,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-register-form .damena-register-form__alt-btn--secondary' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'secondary_button_text_padding',
			[
				'label'      => esc_html__( 'Text Padding', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', 'rem' ],
				'default'    => [
					'top'      => '12',
					'right'    => '24',
					'bottom'   => '12',
					'left'     => '24',
					'unit'     => 'px',
					'isLinked' => false,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-register-form .damena-register-form__alt-btn--secondary' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_secondary_button_hover',
			[
				'label' => esc_html__( 'Hover', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'secondary_button_hover_color',
			[
				'label'     => esc_html__( 'Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#10273C',
				'selectors' => [
					'{{WRAPPER}} .damena-register-form .damena-register-form__alt-btn--secondary:hover, {{WRAPPER}} .damena-register-form .damena-register-form__alt-btn--secondary:focus-visible' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'secondary_button_hover_background_color',
			[
				'label'     => esc_html__( 'Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#EFE7D6',
				'selectors' => [
					'{{WRAPPER}} .damena-register-form .damena-register-form__alt-btn--secondary:hover, {{WRAPPER}} .damena-register-form .damena-register-form__alt-btn--secondary:focus-visible' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'secondary_button_hover_border_color',
			[
				'label'     => esc_html__( 'Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#8C826E',
				'selectors' => [
					'{{WRAPPER}} .damena-register-form .damena-register-form__alt-btn--secondary:hover, {{WRAPPER}} .damena-register-form .damena-register-form__alt-btn--secondary:focus-visible' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'secondary_button_hover_transition_duration',
			[
				'label'      => esc_html__( 'Transition Duration', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 's', 'ms' ],
				'default'    => [
					'unit' => 'ms',
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-register-form .damena-register-form__alt-btn--secondary' => 'transition-duration: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/**
	 * Style: Tertiary Button ("Back to the catalogue").
	 */
	private function register_style_tertiary_button_controls() {
		$this->start_controls_section(
			'section_tertiary_button_style',
			[
				'label'     => esc_html__( 'Tertiary Button', 'custom-damena-elementor-plugin' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [
					'show_tertiary_button' => 'yes',
				],
			]
		);

		$this->start_controls_tabs( 'tabs_tertiary_button_style' );

		$this->start_controls_tab(
			'tab_tertiary_button_normal',
			[
				'label' => esc_html__( 'Normal', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'tertiary_button_text_color',
			[
				'label'     => esc_html__( 'Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#14415F',
				'selectors' => [
					'{{WRAPPER}} .damena-register-form .damena-register-form__alt-btn--tertiary' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'tertiary_button_typography',
				'selector' => '{{WRAPPER}} .damena-register-form .damena-register-form__alt-btn--tertiary',
			]
		);

		$this->add_control(
			'tertiary_button_decoration',
			[
				'label'     => esc_html__( 'Text Decoration', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'underline',
				'options'   => [
					'underline' => esc_html__( 'Underline', 'custom-damena-elementor-plugin' ),
					'none'      => esc_html__( 'None', 'custom-damena-elementor-plugin' ),
				],
				'selectors' => [
					'{{WRAPPER}} .damena-register-form .damena-register-form__alt-btn--tertiary' => 'text-decoration: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'tertiary_button_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem' ],
				'default'    => [
					'top'      => '8',
					'right'    => '8',
					'bottom'   => '8',
					'left'     => '8',
					'unit'     => 'px',
					'isLinked' => true,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-register-form .damena-register-form__alt-btn--tertiary' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'tertiary_button_text_padding',
			[
				'label'      => esc_html__( 'Text Padding', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', 'rem' ],
				'default'    => [
					'top'      => '10',
					'right'    => '16',
					'bottom'   => '10',
					'left'     => '16',
					'unit'     => 'px',
					'isLinked' => false,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-register-form .damena-register-form__alt-btn--tertiary' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_tertiary_button_hover',
			[
				'label' => esc_html__( 'Hover', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'tertiary_button_hover_color',
			[
				'label'     => esc_html__( 'Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#10273C',
				'selectors' => [
					'{{WRAPPER}} .damena-register-form .damena-register-form__alt-btn--tertiary:hover, {{WRAPPER}} .damena-register-form .damena-register-form__alt-btn--tertiary:focus-visible' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'tertiary_button_hover_background_color',
			[
				'label'     => esc_html__( 'Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .damena-register-form .damena-register-form__alt-btn--tertiary:hover, {{WRAPPER}} .damena-register-form .damena-register-form__alt-btn--tertiary:focus-visible' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'tertiary_button_hover_decoration',
			[
				'label'     => esc_html__( 'Text Decoration', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'underline',
				'options'   => [
					'underline' => esc_html__( 'Underline', 'custom-damena-elementor-plugin' ),
					'none'      => esc_html__( 'None', 'custom-damena-elementor-plugin' ),
				],
				'selectors' => [
					'{{WRAPPER}} .damena-register-form .damena-register-form__alt-btn--tertiary:hover, {{WRAPPER}} .damena-register-form .damena-register-form__alt-btn--tertiary:focus-visible' => 'text-decoration: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/**
	 * Style: Status & Validation Banners.
	 */
	private function register_style_messages_controls() {
		$this->start_controls_section(
			'section_style_messages',
			[
				'label' => esc_html__( 'Status Banners', 'custom-damena-elementor-plugin' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'banner_typography',
				'selector' => '{{WRAPPER}} .damena-register-form__banner',
			]
		);

		$this->add_control(
			'error_banner_color',
			[
				'label'     => esc_html__( 'Error Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#9D0D11',
				'selectors' => [
					'{{WRAPPER}} .damena-register-form__banner--error' => 'color: {{VALUE}}; border-left-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'error_banner_bg',
			[
				'label'     => esc_html__( 'Error Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#F5E7E7',
				'selectors' => [
					'{{WRAPPER}} .damena-register-form__banner--error' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'success_banner_color',
			[
				'label'     => esc_html__( 'Success Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#146342',
				'separator' => 'before',
				'selectors' => [
					'{{WRAPPER}} .damena-register-form__banner--success' => 'color: {{VALUE}}; border-left-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'success_banner_bg',
			[
				'label'     => esc_html__( 'Success Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#E8F2EF',
				'selectors' => [
					'{{WRAPPER}} .damena-register-form__banner--success' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'banner_radius',
			[
				'label'      => esc_html__( 'Banner Radius', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem' ],
				'default'    => [
					'unit' => 'px',
					'size' => 8,
				],
				'range'      => [
					'px' => [ 'min' => 0, 'max' => 32 ],
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-register-form__banner' => 'border-radius: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style: Logged in Message card (extends Elementor Login widget).
	 */
	private function register_style_logged_in_controls() {
		$this->start_controls_section(
			'section_style_logged_in',
			[
				'label'     => esc_html__( 'Logged in Message', 'custom-damena-elementor-plugin' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [
					'show_logged_in_message' => 'yes',
				],
			]
		);

		$this->add_control(
			'logged_in_card_bg',
			[
				'label'     => esc_html__( 'Card Background', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#FFFFFF',
				'selectors' => [
					'{{WRAPPER}} .damena-register-form__logged-in' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'logged_in_card_border_color',
			[
				'label'     => esc_html__( 'Card Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#D8CDB6',
				'selectors' => [
					'{{WRAPPER}} .damena-register-form__logged-in' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'logged_in_card_padding',
			[
				'label'      => esc_html__( 'Card Padding', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', 'rem' ],
				'default'    => [
					'top'      => '24',
					'right'    => '24',
					'bottom'   => '24',
					'left'     => '24',
					'unit'     => 'px',
					'isLinked' => true,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-register-form__logged-in' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'logged_in_card_shadow',
				'selector' => '{{WRAPPER}} .damena-register-form__logged-in',
			]
		);

		$this->add_control(
			'logged_in_heading_color',
			[
				'label'     => esc_html__( 'Heading Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#10273C',
				'separator' => 'before',
				'selectors' => [
					'{{WRAPPER}} .damena-register-form__logged-in-title' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'logged_in_heading_typography',
				'label'    => esc_html__( 'Heading Typography', 'custom-damena-elementor-plugin' ),
				'selector' => '{{WRAPPER}} .damena-register-form__logged-in-title',
			]
		);

		$this->add_control(
			'logged_in_message_color',
			[
				'label'     => esc_html__( 'Message Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#34495D',
				'selectors' => [
					'{{WRAPPER}} .damena-register-form__logged-in-desc' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'logged_in_message_typography',
				'label'    => esc_html__( 'Message Typography', 'custom-damena-elementor-plugin' ),
				'selector' => '{{WRAPPER}} .damena-register-form__logged-in-desc',
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Style: Create Password card (shown after the one-time login link).
	 */
	private function register_style_create_password_controls() {
		$this->start_controls_section(
			'section_style_create_password',
			[
				'label'     => esc_html__( 'Create Password', 'custom-damena-elementor-plugin' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [
					'registration_mode' => 'one_time_link',
				],
			]
		);

		$this->add_control(
			'cp_card_heading',
			[
				'label' => esc_html__( 'Card', 'custom-damena-elementor-plugin' ),
				'type'  => Controls_Manager::HEADING,
			]
		);

		$this->add_control(
			'cp_card_background',
			[
				'label'     => esc_html__( 'Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#FFFFFF',
				'selectors' => [
					'{{WRAPPER}} .damena-register-password-form__card' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'cp_card_border_color',
			[
				'label'     => esc_html__( 'Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#D8CDB6',
				'selectors' => [
					'{{WRAPPER}} .damena-register-password-form__card' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'cp_card_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'default'    => [
					'top'      => '16',
					'right'    => '16',
					'bottom'   => '16',
					'left'     => '16',
					'unit'     => 'px',
					'isLinked' => true,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-register-password-form__card' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'cp_card_padding',
			[
				'label'      => esc_html__( 'Padding', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'default'    => [
					'top'      => '28',
					'right'    => '28',
					'bottom'   => '28',
					'left'     => '28',
					'unit'     => 'px',
					'isLinked' => true,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-register-password-form__card' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'cp_title_heading',
			[
				'label'     => esc_html__( 'Title', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'cp_title_color',
			[
				'label'     => esc_html__( 'Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#10273C',
				'selectors' => [
					'{{WRAPPER}} .damena-register-password-form__title' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'cp_title_typography',
				'selector' => '{{WRAPPER}} .damena-register-password-form__title',
			]
		);

		$this->add_control(
			'cp_text_heading',
			[
				'label'     => esc_html__( 'Description', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'cp_text_color',
			[
				'label'     => esc_html__( 'Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#34495D',
				'selectors' => [
					'{{WRAPPER}} .damena-register-password-form__text' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'cp_text_typography',
				'selector' => '{{WRAPPER}} .damena-register-password-form__text',
			]
		);

		$this->add_control(
			'cp_labels_heading',
			[
				'label'     => esc_html__( 'Labels', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'cp_label_color',
			[
				'label'     => esc_html__( 'Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#10273C',
				'selectors' => [
					'{{WRAPPER}} .damena-register-password-form__label' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'cp_label_typography',
				'selector' => '{{WRAPPER}} .damena-register-password-form__label',
			]
		);

		$this->add_control(
			'cp_inputs_heading',
			[
				'label'     => esc_html__( 'Inputs', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'cp_input_text_color',
			[
				'label'     => esc_html__( 'Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#34495D',
				'selectors' => [
					'{{WRAPPER}} .damena-register-password-form__input' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'cp_input_background',
			[
				'label'     => esc_html__( 'Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#FFFFFF',
				'selectors' => [
					'{{WRAPPER}} .damena-register-password-form__input' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'cp_input_border_color',
			[
				'label'     => esc_html__( 'Border Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#8C826E',
				'selectors' => [
					'{{WRAPPER}} .damena-register-password-form__input' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'cp_input_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'default'    => [
					'top'      => '8',
					'right'    => '8',
					'bottom'   => '8',
					'left'     => '8',
					'unit'     => 'px',
					'isLinked' => true,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-register-password-form__input' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'cp_button_heading',
			[
				'label'     => esc_html__( 'Button', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->start_controls_tabs( 'cp_button_tabs' );

		$this->start_controls_tab(
			'cp_button_normal',
			[
				'label' => esc_html__( 'Normal', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'cp_button_text_color',
			[
				'label'     => esc_html__( 'Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#FFFFFF',
				'selectors' => [
					'{{WRAPPER}} .damena-register-password-form__btn' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'cp_button_background',
			[
				'label'     => esc_html__( 'Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#10273C',
				'selectors' => [
					'{{WRAPPER}} .damena-register-password-form__btn' => 'background-color: {{VALUE}}; border-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'cp_button_hover',
			[
				'label' => esc_html__( 'Hover', 'custom-damena-elementor-plugin' ),
			]
		);

		$this->add_control(
			'cp_button_hover_text_color',
			[
				'label'     => esc_html__( 'Text Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#FFFFFF',
				'selectors' => [
					'{{WRAPPER}} .damena-register-password-form__btn:hover, {{WRAPPER}} .damena-register-password-form__btn:focus-visible' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'cp_button_hover_background',
			[
				'label'     => esc_html__( 'Background Color', 'custom-damena-elementor-plugin' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#14415F',
				'selectors' => [
					'{{WRAPPER}} .damena-register-password-form__btn:hover, {{WRAPPER}} .damena-register-password-form__btn:focus-visible' => 'background-color: {{VALUE}}; border-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'      => 'cp_button_typography',
				'selector'  => '{{WRAPPER}} .damena-register-password-form__btn',
				'separator' => 'before',
			]
		);

		$this->add_responsive_control(
			'cp_button_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'default'    => [
					'top'      => '8',
					'right'    => '8',
					'bottom'   => '8',
					'left'     => '8',
					'unit'     => 'px',
					'isLinked' => true,
				],
				'selectors'  => [
					'{{WRAPPER}} .damena-register-password-form__btn' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'cp_button_padding',
			[
				'label'      => esc_html__( 'Padding', 'custom-damena-elementor-plugin' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .damena-register-password-form__btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Resolve Elementor URL control to an actionable href/target pair.
	 *
	 * @param array  $url_control URL control array.
	 * @param string $fallback    Fallback path.
	 * @return array{url: string, target: string}
	 */
	private function resolve_link_control( $url_control, $fallback ) {
		$raw = isset( $url_control['url'] ) ? trim( (string) $url_control['url'] ) : '';
		if ( '' === $raw ) {
			$url = home_url( $fallback );
		} elseif ( 0 === strpos( $raw, '/' ) && 0 !== strpos( $raw, '//' ) ) {
			$url = home_url( $raw );
		} else {
			$url = $raw;
		}

		return [
			'url'    => $url,
			'target' => ! empty( $url_control['is_external'] ) ? '_blank' : '',
		];
	}

	/**
	 * Resolve the Elementor document ID containing this widget instance.
	 *
	 * @return int
	 */
	private function resolve_document_id() {
		if ( class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->documents ) {
			$current = \Elementor\Plugin::$instance->documents->get_current();
			if ( $current ) {
				return absint( $current->get_main_id() );
			}
		}

		return get_the_ID() ? absint( get_the_ID() ) : 0;
	}

	/**
	 * Render logged-in member card.
	 *
	 * @param array $settings Widget settings.
	 */
	private function render_logged_in_card( array $settings ) {
		if ( 'yes' !== ( $settings['show_logged_in_message'] ?? 'yes' ) ) {
			return;
		}

		$primary   = $this->resolve_link_control( $settings['logged_in_primary_url'] ?? [], '/products/' );
		$secondary = $this->resolve_link_control( $settings['logged_in_secondary_url'] ?? [], '/my-account/' );
		$heading   = $settings['logged_in_heading'] ?: esc_html__( 'You are already registered', 'custom-damena-elementor-plugin' );
		$message   = $settings['logged_in_message'] ?: esc_html__( 'You are logged in, so you can head straight to the catalogue.', 'custom-damena-elementor-plugin' );
		$pri_label = $settings['logged_in_primary_text'] ?: esc_html__( 'Browse the catalogue', 'custom-damena-elementor-plugin' );
		$sec_label = $settings['logged_in_secondary_text'] ?: esc_html__( 'Manage your account', 'custom-damena-elementor-plugin' );
		?>
		<div class="damena-register-form-wrap">
			<div class="damena-register-form__logged-in">
				<h2 class="damena-register-form__logged-in-title"><?php echo esc_html( $heading ); ?></h2>
				<p class="damena-register-form__logged-in-desc"><?php echo esc_html( $message ); ?></p>
				<div class="damena-register-form__logged-in-actions">
					<a class="damena-register-form__cta damena-register-form__cta--primary" href="<?php echo esc_url( $primary['url'] ); ?>"<?php echo $primary['target'] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $pri_label ); ?></a>
					<a class="damena-register-form__cta damena-register-form__cta--secondary" href="<?php echo esc_url( $secondary['url'] ); ?>"<?php echo $secondary['target'] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $sec_label ); ?></a>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render widget output on the frontend (and initial editor SSR).
	 */
	protected function render() {
		$settings    = $this->get_settings_for_display();
		$is_editor   = class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode();
		$preview     = $is_editor ? ( $settings['preview_state'] ?? 'guest' ) : 'guest';
		$handler     = Damena_Register_Handler::instance();
		$min_length  = max( 8, absint( $settings['min_password_length'] ?? 8 ) );
		$show_labels = 'yes' === ( $settings['show_labels'] ?? 'yes' );
		$input_size  = $settings['input_size'] ?: 'lg';
		$button_size = $settings['button_size'] ?: 'md';
		$widget_id   = $this->get_id();

		require_once DAMENA_EWE_PATH . 'includes/accounts/class-damena-magic-link.php';

		if ( $is_editor ) {
			if ( 'logged_in' === $preview ) {
				$this->render_logged_in_card( $settings );
				return;
			}
			if ( 'sent' === $preview ) {
				$this->render_sent_state( $settings, true );
				return;
			}
			if ( 'confirm' === $preview ) {
				$this->render_magic_confirm_state( $settings, true );
				return;
			}
			if ( 'create_password' === $preview ) {
				$this->render_create_password_state( $settings, true );
				return;
			}
		} else {
			$request_method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';

			// 1. Create-password step (only for a signed-in pending buyer).
			if ( isset( $_GET[ Damena_Magic_Link::QUERY_CREATE_PASSWORD ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				if ( is_user_logged_in() && Damena_Magic_Link::is_pending( get_current_user_id() ) ) {
					$this->render_create_password_state( $settings );
					return;
				}
				if ( ! is_user_logged_in() ) {
					$pw_state = isset( $_GET['damena_pw_state'] ) ? sanitize_key( wp_unslash( $_GET['damena_pw_state'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
					if ( 'expired' === $pw_state ) {
						$this->render_notice_state(
							__( 'Login link expired', 'custom-damena-elementor-plugin' ),
							__( 'That login link has expired after 24 hours. Please register again from the beginning to create your account.', 'custom-damena-elementor-plugin' ),
							__( 'Register again', 'custom-damena-elementor-plugin' )
						);
						return;
					}
					$this->render_notice_state(
						__( 'Open your login link first', 'custom-damena-elementor-plugin' ),
						__( 'This page is only available after you open the login link from your email. If you left before creating a password, reopen the same login link from your email, or register again if it has expired after 24 hours.', 'custom-damena-elementor-plugin' )
					);
					return;
				}
			}

			// 2. One-time link confirmation (GET shows a confirm button; POST consumes the token).
			if ( isset( $_GET[ Damena_Magic_Link::QUERY_CONFIRM ] ) && 'POST' !== $request_method ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$this->render_magic_confirm_state( $settings );
				return;
			}

			// 3. "Check your email" state.
			if ( isset( $_GET[ Damena_Magic_Link::QUERY_SENT ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$this->render_sent_state( $settings );
				return;
			}

			// 4. Logged-in buyers see the member card.
			if ( is_user_logged_in() ) {
				$this->render_logged_in_card( $settings );
				return;
			}
		}

		$banner_type = '';
		$banner_text = '';

		if ( $is_editor && 'success' === $preview ) {
			$banner_type = 'success';
			$banner_text = $handler->get_configured_message( 'success', $settings, $min_length );
		} elseif ( $is_editor && 'error' === $preview ) {
			$banner_type = 'error';
			$banner_text = $handler->get_configured_message( 'email_used', $settings, $min_length );
		} elseif ( ! $is_editor ) {
			if ( isset( $_GET['damena_reg_success'] ) && '1' === $_GET['damena_reg_success'] ) {
				$banner_type = 'success';
				$banner_text = isset( $_GET['damena_reg_email_warn'] ) && '1' === $_GET['damena_reg_email_warn']
					? $handler->get_configured_message( 'email_warning', $settings, $min_length )
					: $handler->get_configured_message( 'success', $settings, $min_length );
			} elseif ( isset( $_GET['damena_reg_error'] ) ) {
				$err_key     = sanitize_key( wp_unslash( $_GET['damena_reg_error'] ) );
				$banner_type = 'error';
				$banner_text = $handler->get_configured_message( $err_key, $settings, $min_length );
			}
		}

		$is_magic      = 'one_time_link' === ( $settings['registration_mode'] ?? 'one_time_link' );
		$prefill       = $this->resolve_prefill_values();

		$first_id      = 'damena-reg-first-' . $widget_id;
		$first_err_id  = 'damena-reg-first-error-' . $widget_id;
		$last_id       = 'damena-reg-last-' . $widget_id;
		$last_err_id   = 'damena-reg-last-error-' . $widget_id;
		$phone_id      = 'damena-reg-phone-' . $widget_id;
		$phone_err_id  = 'damena-reg-phone-error-' . $widget_id;
		$email_id      = 'damena-reg-email-' . $widget_id;
		$email_err_id  = 'damena-reg-email-error-' . $widget_id;
		$pass_id       = 'damena-reg-pass-' . $widget_id;
		$pass_err_id   = 'damena-reg-pass-error-' . $widget_id;
		$first_label   = $settings['first_name_label'] ?: esc_html__( 'First name', 'custom-damena-elementor-plugin' );
		$first_ph      = (string) ( $settings['first_name_placeholder'] ?? '' );
		$last_label    = $settings['last_name_label'] ?: esc_html__( 'Last name', 'custom-damena-elementor-plugin' );
		$last_ph       = (string) ( $settings['last_name_placeholder'] ?? '' );
		$phone_label   = $settings['phone_label'] ?: esc_html__( 'Phone number', 'custom-damena-elementor-plugin' );
		$phone_ph      = ! empty( $settings['phone_placeholder'] ) ? (string) $settings['phone_placeholder'] : '812 3456 7890';
		$phone_parts   = $this->split_phone_for_display( $prefill['phone'] ?? '' );
		$email_label   = $settings['email_label'] ?: esc_html__( 'Email', 'custom-damena-elementor-plugin' );
		$email_ph      = ( 'yes' === ( $settings['custom_labels'] ?? '' ) ) ? (string) ( $settings['email_placeholder'] ?? '' ) : '';
		$pass_label    = $settings['password_label'] ?: esc_html__( 'Password (at least 8 characters)', 'custom-damena-elementor-plugin' );
		$pass_ph       = ( 'yes' === ( $settings['custom_labels'] ?? '' ) ) ? (string) ( $settings['password_placeholder'] ?? '' ) : '';
		$button_text   = $settings['button_text'] ?: esc_html__( 'Create account', 'custom-damena-elementor-plugin' );
		$show_pw_btn   = 'yes' === ( $settings['show_password_toggle'] ?? 'yes' );
		$document_id   = $this->resolve_document_id();
		$queried_id    = is_singular() ? absint( get_queried_object_id() ) : 0;

		$client_messages = [
			'invalid_email'      => $handler->get_configured_message( 'invalid_email', $settings, $min_length ),
			'invalid_first_name' => $handler->get_configured_message( 'invalid_first_name', $settings, $min_length ),
			'invalid_last_name'  => $handler->get_configured_message( 'invalid_last_name', $settings, $min_length ),
			'invalid_phone'      => $handler->get_configured_message( 'invalid_phone', $settings, $min_length ),
			'short_password'     => $handler->get_configured_message( 'short_password', $settings, $min_length ),
			'password_mismatch'  => $handler->get_configured_message( 'password_mismatch', $settings, $min_length ),
			'terms_required'     => $handler->get_configured_message( 'terms_required', $settings, $min_length ),
			'failed'             => $handler->get_configured_message( 'failed', $settings, $min_length ),
		];

		$show_terms      = 'yes' === ( $settings['show_terms_checkbox'] ?? 'yes' );
		$terms_id        = 'damena-reg-terms-' . $widget_id;
		$terms_text_id   = 'damena-reg-terms-text-' . $widget_id;
		$terms_err_id    = 'damena-reg-terms-error-' . $widget_id;
		$terms_prefix    = isset( $settings['terms_prefix_text'] ) ? (string) $settings['terms_prefix_text'] : __( 'I agree to the', 'custom-damena-elementor-plugin' );
		$terms_label     = isset( $settings['terms_link_text'] ) ? (string) $settings['terms_link_text'] : __( 'Terms and Conditions', 'custom-damena-elementor-plugin' );
		$terms_connector = isset( $settings['terms_connector_text'] ) ? (string) $settings['terms_connector_text'] : __( 'and', 'custom-damena-elementor-plugin' );
		$privacy_label   = isset( $settings['privacy_link_text'] ) ? (string) $settings['privacy_link_text'] : __( 'Privacy Policy', 'custom-damena-elementor-plugin' );
		$terms_suffix    = isset( $settings['terms_suffix_text'] ) ? (string) $settings['terms_suffix_text'] : '.';
		$terms_link      = $this->resolve_link_control( $settings['terms_url'] ?? [ 'url' => '/terms-and-conditions/', 'is_external' => true ], '/terms-and-conditions/' );
		$privacy_link    = $this->resolve_link_control( $settings['privacy_url'] ?? [ 'url' => '/privacy-policy/', 'is_external' => true ], '/privacy-policy/' );

		$is_logged_in_live  = ! $is_editor && is_user_logged_in();
		$show_secondary_btn = ( 'yes' === ( $settings['show_secondary_button'] ?? 'yes' ) ) && ! $is_logged_in_live;
		$secondary_btn_text = ! empty( $settings['secondary_button_text'] ) ? (string) $settings['secondary_button_text'] : __( 'Log in instead', 'custom-damena-elementor-plugin' );
		$secondary_btn_link = $this->resolve_link_control( $settings['secondary_button_url'] ?? [ 'url' => '/login/' ], '/login/' );

		$show_tertiary_btn = 'yes' === ( $settings['show_tertiary_button'] ?? 'yes' );
		$tertiary_btn_text = ! empty( $settings['tertiary_button_text'] ) ? (string) $settings['tertiary_button_text'] : __( 'Back to the catalogue', 'custom-damena-elementor-plugin' );
		$tertiary_btn_link = $this->resolve_link_control( $settings['tertiary_button_url'] ?? [ 'url' => '/products/' ], '/products/' );

		$this->add_render_attribute(
			'form',
			[
				'class'              => 'damena-register-form elementor-form',
				'method'             => 'post',
				'action'             => esc_url( remove_query_arg( [ 'damena_reg_error', 'damena_reg_success', 'damena_reg_email_warn', 'damena_reg_sent', 'damena_magic', 'uid', 'token', 'create-password', 'damena_magic_error', 'damena_pw_error' ] ) ),
				'aria-label'         => esc_attr__( 'Registration form', 'custom-damena-elementor-plugin' ),
				'data-min-length'    => (string) $min_length,
				'data-messages'      => wp_json_encode( $client_messages ),
				'data-editor-mode'   => $is_editor ? '1' : '0',
			]
		);

		$this->add_render_attribute( 'button', 'type', 'submit' );
		$this->add_render_attribute( 'button', 'class', [ 'elementor-button', 'elementor-size-' . $button_size ] );
		if ( ! empty( $settings['button_hover_animation'] ) ) {
			$this->add_render_attribute( 'button', 'class', 'elementor-animation-' . $settings['button_hover_animation'] );
		}
		$redirect_to = '';
		if ( ! is_admin() && class_exists( '\\Damena_Elementor_Widgets\\Accounts\\Damena_Buyer_Accounts' ) ) {
			if ( ! \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				\Damena_Elementor_Widgets\Accounts\Damena_Buyer_Accounts::send_no_cache_headers();
			}
			if ( isset( $_GET['redirect_to'] ) ) {
				$redirect_to = \Damena_Elementor_Widgets\Accounts\Damena_Buyer_Accounts::sanitize_safe_frontend_redirect(
					sanitize_text_field( wp_unslash( $_GET['redirect_to'] ) )
				);
			}
		}

		if ( '' !== $redirect_to && $show_secondary_btn && '' !== $secondary_btn_link['url'] ) {
			$site_host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
			$link_host = strtolower( (string) wp_parse_url( $secondary_btn_link['url'], PHP_URL_HOST ) );
			$link_path = (string) wp_parse_url( $secondary_btn_link['url'], PHP_URL_PATH );
			$link_qry  = (string) wp_parse_url( $secondary_btn_link['url'], PHP_URL_QUERY );
			if ( ( '' === $link_host || $link_host === $site_host ) && false !== strpos( $link_path, '/login' ) && false === strpos( $link_qry, 'redirect_to=' ) ) {
				$secondary_btn_link['url'] = add_query_arg( 'redirect_to', $redirect_to, $secondary_btn_link['url'] );
			}
		}
		?>
		<div class="damena-register-form-wrap">
			<form <?php $this->print_render_attribute_string( 'form' ); ?>>
				<?php
				require_once DAMENA_EWE_PATH . 'includes/security/class-damena-form-guard.php';
				echo Damena_Form_Guard::render_fields(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				wp_nonce_field( Damena_Register_Handler::NONCE_ACTION, Damena_Register_Handler::NONCE_FIELD );
				wp_nonce_field( 'damena_resend_email', '_damena_resend_nonce' );
				?>
				<input type="hidden" name="<?php echo esc_attr( Damena_Register_Handler::POST_SUBMIT_KEY ); ?>" value="1" />
				<input type="hidden" name="damena_post_id" value="<?php echo esc_attr( (string) $document_id ); ?>" />
				<input type="hidden" name="damena_widget_id" value="<?php echo esc_attr( $widget_id ); ?>" />
				<input type="hidden" name="damena_queried_id" value="<?php echo esc_attr( (string) $queried_id ); ?>" />
				<?php if ( ! empty( $prefill['token'] ) ) : ?>
					<input type="hidden" name="damena_prefill_token" value="<?php echo esc_attr( $prefill['token'] ); ?>" />
				<?php endif; ?>
				<?php if ( '' !== $redirect_to ) : ?>
					<input type="hidden" name="redirect_to" value="<?php echo esc_attr( $redirect_to ); ?>" />
				<?php endif; ?>

				<div class="damena-register-form__banner-slot" aria-live="polite" aria-atomic="true">
					<?php if ( '' !== $banner_text ) : ?>
						<p class="damena-register-form__banner damena-register-form__banner--<?php echo esc_attr( $banner_type ); ?>" role="<?php echo 'error' === $banner_type ? 'alert' : 'status'; ?>">
							<?php echo esc_html( $banner_text ); ?>
						</p>
					<?php endif; ?>
				</div>

				<div class="elementor-form-fields-wrapper elementor-labels-above">
					<?php if ( ! empty( $prefill ) ) : ?>
						<div class="damena-register-form__prefill-notice" role="status">
							<?php esc_html_e( 'We pre-filled your details from your quote request. You can edit them before creating your account.', 'custom-damena-elementor-plugin' ); ?>
						</div>
					<?php endif; ?>
					<?php if ( ! empty( $prefill['email'] ) && email_exists( $prefill['email'] ) ) : ?>
						<div class="damena-register-form__prefill-notice" role="status">
							<?php esc_html_e( 'You already have an account with this email.', 'custom-damena-elementor-plugin' ); ?>
							<a href="<?php echo esc_url( add_query_arg( 'redirect_to', home_url( '/my-account/' ), home_url( '/login/' ) ) ); ?>"><?php esc_html_e( 'Log in to view your quote progress', 'custom-damena-elementor-plugin' ); ?></a>
						</div>
					<?php endif; ?>

					<?php if ( $is_magic ) : ?>
						<div class="elementor-field-type-text elementor-field-group elementor-column elementor-col-100 elementor-field-required">
							<label for="<?php echo esc_attr( $first_id ); ?>" class="elementor-field-label<?php echo $show_labels ? '' : ' elementor-screen-only'; ?>">
								<?php echo esc_html( $first_label ); ?>
							</label>
							<input
								id="<?php echo esc_attr( $first_id ); ?>"
								name="reg_first_name"
								type="text"
								required
								autocomplete="given-name"
								enterkeyhint="next"
								aria-invalid="false"
								data-error="<?php echo esc_attr( $first_err_id ); ?>"
								value="<?php echo esc_attr( $prefill['first_name'] ?? '' ); ?>"
								placeholder="<?php echo esc_attr( $first_ph ); ?>"
								class="elementor-field elementor-field-textual elementor-size-<?php echo esc_attr( $input_size ); ?>"
							/>
							<div id="<?php echo esc_attr( $first_err_id ); ?>" class="damena-register-field-error" hidden>
								<span class="damena-register-error-badge" aria-hidden="true">!</span>
								<span class="damena-register-field-error-text"></span>
							</div>
						</div>

						<div class="elementor-field-type-text elementor-field-group elementor-column elementor-col-100 elementor-field-required">
							<label for="<?php echo esc_attr( $last_id ); ?>" class="elementor-field-label<?php echo $show_labels ? '' : ' elementor-screen-only'; ?>">
								<?php echo esc_html( $last_label ); ?>
							</label>
							<input
								id="<?php echo esc_attr( $last_id ); ?>"
								name="reg_last_name"
								type="text"
								required
								autocomplete="family-name"
								enterkeyhint="next"
								aria-invalid="false"
								data-error="<?php echo esc_attr( $last_err_id ); ?>"
								value="<?php echo esc_attr( $prefill['last_name'] ?? '' ); ?>"
								placeholder="<?php echo esc_attr( $last_ph ); ?>"
								class="elementor-field elementor-field-textual elementor-size-<?php echo esc_attr( $input_size ); ?>"
							/>
							<div id="<?php echo esc_attr( $last_err_id ); ?>" class="damena-register-field-error" hidden>
								<span class="damena-register-error-badge" aria-hidden="true">!</span>
								<span class="damena-register-field-error-text"></span>
							</div>
						</div>
					<?php endif; ?>

					<div class="elementor-field-type-email elementor-field-group elementor-column elementor-col-100 elementor-field-required">
						<label for="<?php echo esc_attr( $email_id ); ?>" class="elementor-field-label<?php echo $show_labels ? '' : ' elementor-screen-only'; ?>">
							<?php echo esc_html( $email_label ); ?>
						</label>
						<input
							id="<?php echo esc_attr( $email_id ); ?>"
							name="reg_email"
							type="email"
							required
							autocomplete="email"
							spellcheck="false"
							enterkeyhint="next"
							aria-invalid="false"
							data-error="<?php echo esc_attr( $email_err_id ); ?>"
							value="<?php echo esc_attr( $prefill['email'] ?? '' ); ?>"
							placeholder="<?php echo esc_attr( $email_ph ); ?>"
							class="elementor-field elementor-field-textual elementor-size-<?php echo esc_attr( $input_size ); ?>"
						/>
						<div id="<?php echo esc_attr( $email_err_id ); ?>" class="damena-register-field-error" hidden>
							<span class="damena-register-error-badge" aria-hidden="true">!</span>
							<span class="damena-register-field-error-text"></span>
						</div>
					</div>

					<?php if ( $is_magic ) : ?>
						<div class="elementor-field-type-tel elementor-field-group elementor-column elementor-col-100 elementor-field-required">
							<label for="<?php echo esc_attr( $phone_id ); ?>" class="elementor-field-label<?php echo $show_labels ? '' : ' elementor-screen-only'; ?>">
								<?php echo esc_html( $phone_label ); ?>
							</label>
							<div class="damena-phone-control">
								<div class="damena-phone-code-wrap">
									<?php $this->render_phone_dial_select( 'damena_phone_code[reg_phone]', 'damena-reg-phone-code-' . $widget_id, $phone_parts['dial'] ); ?>
								</div>
								<input
									id="<?php echo esc_attr( $phone_id ); ?>"
									name="reg_phone"
									type="tel"
									required
									inputmode="tel"
									autocomplete="tel-national"
									enterkeyhint="next"
									aria-invalid="false"
									data-error="<?php echo esc_attr( $phone_err_id ); ?>"
									data-damena-phone-local="1"
									value="<?php echo esc_attr( $phone_parts['national'] ); ?>"
									placeholder="<?php echo esc_attr( $phone_ph ); ?>"
									class="elementor-field elementor-field-textual elementor-size-<?php echo esc_attr( $input_size ); ?> damena-phone-local"
								/>
							</div>
							<div id="<?php echo esc_attr( $phone_err_id ); ?>" class="damena-register-field-error" hidden>
								<span class="damena-register-error-badge" aria-hidden="true">!</span>
								<span class="damena-register-field-error-text"></span>
							</div>
						</div>
					<?php endif; ?>

					<?php if ( ! $is_magic ) : ?>
					<div class="elementor-field-type-password elementor-field-group elementor-column elementor-col-100 elementor-field-required">
						<label for="<?php echo esc_attr( $pass_id ); ?>" class="elementor-field-label<?php echo $show_labels ? '' : ' elementor-screen-only'; ?>">
							<?php echo esc_html( $pass_label ); ?>
						</label>
						<div class="damena-register-input-wrap<?php echo $show_pw_btn ? ' has-toggle' : ''; ?>">
							<input
								id="<?php echo esc_attr( $pass_id ); ?>"
								name="reg_password"
								type="password"
								required
								minlength="<?php echo esc_attr( (string) $min_length ); ?>"
								autocomplete="new-password"
								enterkeyhint="done"
								aria-invalid="false"
								data-error="<?php echo esc_attr( $pass_err_id ); ?>"
								placeholder="<?php echo esc_attr( $pass_ph ); ?>"
								class="elementor-field elementor-field-textual elementor-size-<?php echo esc_attr( $input_size ); ?>"
							/>
							<?php if ( $show_pw_btn ) : ?>
								<button
									type="button"
									class="damena-register-pw-toggle"
									aria-pressed="false"
									aria-label="<?php esc_attr_e( 'Show password', 'custom-damena-elementor-plugin' ); ?>"
									data-show-label="<?php esc_attr_e( 'Show password', 'custom-damena-elementor-plugin' ); ?>"
									data-hide-label="<?php esc_attr_e( 'Hide password', 'custom-damena-elementor-plugin' ); ?>"
								>
									<svg class="damena-register-pw-icon damena-register-pw-icon--show" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
										<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
										<circle cx="12" cy="12" r="3"></circle>
									</svg>
									<svg class="damena-register-pw-icon damena-register-pw-icon--hide" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
										<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path>
										<path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"></path>
										<line x1="1" y1="1" x2="23" y2="23"></line>
									</svg>
								</button>
							<?php endif; ?>
						</div>
						<div id="<?php echo esc_attr( $pass_err_id ); ?>" class="damena-register-field-error" hidden>
							<span class="damena-register-error-badge" aria-hidden="true">!</span>
							<span class="damena-register-field-error-text"></span>
						</div>
					</div>
					<?php endif; ?>

					<?php if ( $show_terms ) : ?>
						<div class="elementor-field-type-acceptance elementor-field-group elementor-column elementor-col-100 elementor-field-required damena-register-consent-group">
							<div class="damena-register-consent">
								<label for="<?php echo esc_attr( $terms_id ); ?>" class="damena-register-consent__control">
									<input
										id="<?php echo esc_attr( $terms_id ); ?>"
										name="reg_accept_terms"
										type="checkbox"
										value="1"
										required
										aria-invalid="false"
										aria-labelledby="<?php echo esc_attr( $terms_text_id ); ?>"
										data-error="<?php echo esc_attr( $terms_err_id ); ?>"
										class="damena-register-consent__input"
									/>
								</label>
								<span id="<?php echo esc_attr( $terms_text_id ); ?>" class="damena-register-consent__text">
									<?php if ( '' !== trim( $terms_prefix ) ) : ?>
										<label for="<?php echo esc_attr( $terms_id ); ?>" class="damena-register-consent__label"><?php echo esc_html( trim( $terms_prefix ) ); ?></label>
									<?php endif; ?>
									<?php if ( '' !== trim( $terms_label ) ) : ?>
										<a href="<?php echo esc_url( $terms_link['url'] ); ?>"<?php echo $terms_link['target'] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( trim( $terms_label ) ); ?></a><?php endif; ?><?php if ( '' !== trim( $terms_connector ) && '' !== trim( $privacy_label ) ) : ?>
										<label for="<?php echo esc_attr( $terms_id ); ?>" class="damena-register-consent__label"><?php echo esc_html( trim( $terms_connector ) ); ?></label>
									<?php endif; ?><?php if ( '' !== trim( $privacy_label ) ) : ?>
										<a href="<?php echo esc_url( $privacy_link['url'] ); ?>"<?php echo $privacy_link['target'] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( trim( $privacy_label ) ); ?></a><?php endif; ?><?php if ( '' !== trim( $terms_suffix ) ) : ?><label for="<?php echo esc_attr( $terms_id ); ?>" class="damena-register-consent__label"><?php echo esc_html( $terms_suffix ); ?></label><?php endif; ?>
								</span>
							</div>
							<div id="<?php echo esc_attr( $terms_err_id ); ?>" class="damena-register-field-error" hidden>
								<span class="damena-register-error-badge" aria-hidden="true">!</span>
								<span class="damena-register-field-error-text"></span>
							</div>
						</div>
					<?php endif; ?>

					<div class="elementor-field-group elementor-column elementor-field-type-submit elementor-col-100">
						<button <?php $this->print_render_attribute_string( 'button' ); ?>>
							<span class="elementor-button-text"><?php echo esc_html( $button_text ); ?></span>
						</button>
						<?php if ( $show_secondary_btn || $show_tertiary_btn ) : ?>
							<div class="damena-register-form__alt-actions">
								<?php if ( $show_secondary_btn ) : ?>
									<a
										class="damena-register-form__alt-btn damena-register-form__alt-btn--secondary"
										data-damena-reg-login-btn="1"
										href="<?php echo esc_url( $secondary_btn_link['url'] ); ?>"<?php echo $secondary_btn_link['target'] ? ' target="_blank" rel="noopener"' : ''; ?>
									>
										<?php echo esc_html( $secondary_btn_text ); ?>
									</a>
								<?php endif; ?>
								<?php if ( $show_tertiary_btn ) : ?>
									<a
										class="damena-register-form__alt-btn damena-register-form__alt-btn--tertiary"
										href="<?php echo esc_url( $tertiary_btn_link['url'] ); ?>"<?php echo $tertiary_btn_link['target'] ? ' target="_blank" rel="noopener"' : ''; ?>
									>
										<?php echo esc_html( $tertiary_btn_text ); ?>
									</a>
								<?php endif; ?>
							</div>
						<?php endif; ?>
					</div>

					<?php if ( 'yes' === ( $settings['show_helper_note'] ?? 'yes' ) && ! empty( $settings['helper_note_text'] ) ) : ?>
						<p class="damena-register-form__note"><?php echo esc_html( $settings['helper_note_text'] ); ?></p>
					<?php endif; ?>

					<?php if ( 'yes' === ( $settings['show_login_link'] ?? '' ) ) : ?>
						<?php $login_link = $this->resolve_link_control( $settings['login_url'] ?? [], '/login/' ); ?>
						<p class="damena-register-form__links">
							<?php if ( ! empty( $settings['login_link_prefix'] ) ) : ?>
								<span><?php echo esc_html( $settings['login_link_prefix'] ); ?></span>
							<?php endif; ?>
							<a href="<?php echo esc_url( $login_link['url'] ); ?>"<?php echo $login_link['target'] ? ' target="_blank" rel="noopener"' : ''; ?>>
								<?php echo esc_html( $settings['login_link_text'] ?: __( 'Log in', 'custom-damena-elementor-plugin' ) ); ?>
							</a>
						</p>
					<?php endif; ?>
				</div>
			</form>

			<template class="damena-register-sent-template">
				<div class="damena-register-form__state-card" role="status">
					<h2 class="damena-register-form__state-title"><?php esc_html_e( 'Check your email', 'custom-damena-elementor-plugin' ); ?></h2>
					<p class="damena-register-form__state-text"><?php esc_html_e( 'We sent you a one-time login link. Open it from your inbox to create your password. It can take a minute to arrive, and it may land in spam.', 'custom-damena-elementor-plugin' ); ?></p>
					<form method="post" class="damena-register-form__resend-form" action="<?php echo esc_url( home_url( '/register/' ) ); ?>">
						<?php
						require_once DAMENA_EWE_PATH . 'includes/security/class-damena-form-guard.php';
						echo Damena_Form_Guard::render_fields(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						wp_nonce_field( 'damena_resend_email', '_damena_resend_nonce' );
						?>
						<input type="hidden" name="damena_resend_email" value="1" />
						<input type="hidden" name="damena_post_id" value="<?php echo esc_attr( (string) $document_id ); ?>" />
						<input type="hidden" name="damena_widget_id" value="<?php echo esc_attr( $widget_id ); ?>" />
						<input type="hidden" name="damena_queried_id" value="<?php echo esc_attr( (string) $queried_id ); ?>" />
						<label for="damena-resend-email-<?php echo esc_attr( $widget_id ); ?>" class="elementor-field-label"><?php esc_html_e( 'Email', 'custom-damena-elementor-plugin' ); ?></label>
						<input id="damena-resend-email-<?php echo esc_attr( $widget_id ); ?>" name="resend_email" type="email" required autocomplete="email" class="elementor-field elementor-field-textual elementor-size-<?php echo esc_attr( $input_size ); ?>" />
						<button type="submit" class="damena-register-form__state-btn"><?php esc_html_e( 'Resend the login link', 'custom-damena-elementor-plugin' ); ?></button>
					</form>
				</div>
			</template>
		</div>
		<?php
	}

	/**
	 * Resolve prefilled values from a quote-register token (?damena_prefill).
	 *
	 * @return array<string, string>
	 */
	private function resolve_prefill_values() {
		$token = isset( $_GET['damena_prefill'] ) ? sanitize_text_field( wp_unslash( $_GET['damena_prefill'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( '' === $token || ! preg_match( '/^[a-f0-9]{32}$/', $token ) ) {
			return [];
		}

		$payload = get_transient( 'damena_qp_' . $token );
		if ( ! is_array( $payload ) ) {
			return [];
		}

		$values = [ 'token' => $token ];

		if ( ! empty( $payload['first_name'] ) ) {
			$values['first_name'] = sanitize_text_field( (string) $payload['first_name'] );
		}
		if ( ! empty( $payload['last_name'] ) ) {
			$values['last_name'] = sanitize_text_field( (string) $payload['last_name'] );
		}
		if ( ! empty( $payload['email'] ) && is_email( $payload['email'] ) ) {
			$values['email'] = sanitize_email( (string) $payload['email'] );
		}
		if ( ! empty( $payload['phone'] ) ) {
			$values['phone'] = sanitize_text_field( (string) $payload['phone'] );
		}

		return $values;
	}

	/**
	 * Split an E.164 phone into dial code + national number for the paired control.
	 *
	 * @param string $phone E.164 or raw phone.
	 * @return array{dial: string, national: string}
	 */
	private function split_phone_for_display( $phone ) {
		$phone = trim( (string) $phone );
		$out   = [
			'dial'     => '+62',
			'national' => $phone,
		];

		if ( '' === $phone || 0 !== strpos( $phone, '+' ) ) {
			return $out;
		}

		if ( ! class_exists( '\\Damena_Elementor_Widgets\\Forms\\Damena_Contact_Forms' ) && file_exists( DAMENA_EWE_PATH . 'includes/forms/class-damena-contact-forms.php' ) ) {
			require_once DAMENA_EWE_PATH . 'includes/forms/class-damena-contact-forms.php';
		}
		if ( ! class_exists( '\\Damena_Elementor_Widgets\\Forms\\Damena_Contact_Forms' ) ) {
			return $out;
		}

		$catalog = \Damena_Elementor_Widgets\Forms\Damena_Contact_Forms::get_country_dial_codes();
		$codes   = [];
		foreach ( array_merge( $catalog['featured'], $catalog['all'] ) as $country ) {
			$codes[ $country['dial_code'] ] = true;
		}
		$codes = array_keys( $codes );
		usort(
			$codes,
			static function ( $a, $b ) {
				return strlen( $b ) - strlen( $a );
			}
		);

		foreach ( $codes as $code ) {
			if ( 0 === strpos( $phone, $code ) ) {
				return [
					'dial'     => $code,
					'national' => substr( $phone, strlen( $code ) ),
				];
			}
		}

		return $out;
	}

	/**
	 * Render the country dial-code <select> matching the Request a Quote form.
	 *
	 * @param string $name          Field name (e.g. damena_phone_code[reg_phone]).
	 * @param string $select_id     Element ID.
	 * @param string $selected_code Currently selected dial code.
	 */
	private function render_phone_dial_select( $name, $select_id, $selected_code ) {
		if ( ! class_exists( '\\Damena_Elementor_Widgets\\Forms\\Damena_Contact_Forms' ) && file_exists( DAMENA_EWE_PATH . 'includes/forms/class-damena-contact-forms.php' ) ) {
			require_once DAMENA_EWE_PATH . 'includes/forms/class-damena-contact-forms.php';
		}
		if ( ! class_exists( '\\Damena_Elementor_Widgets\\Forms\\Damena_Contact_Forms' ) ) {
			return;
		}

		$catalog       = \Damena_Elementor_Widgets\Forms\Damena_Contact_Forms::get_country_dial_codes();
		$selected_code = '' !== (string) $selected_code ? (string) $selected_code : '+62';

		$print_option = static function ( $country ) use ( $selected_code ) {
			$short       = $country['iso'] . ' ' . $country['dial_code'];
			$full        = $short . ' (' . $country['name'] . ')';
			$is_selected = ( $country['dial_code'] === $selected_code );
			printf(
				'<option value="%1$s" data-iso="%2$s" data-trunk-zero="%3$s" data-min="%4$s" data-max="%5$s" data-short-label="%6$s" data-full-label="%7$s"%8$s>%9$s</option>',
				esc_attr( $country['dial_code'] ),
				esc_attr( $country['iso'] ),
				! empty( $country['trunk_zero'] ) ? '1' : '0',
				esc_attr( (string) $country['min'] ),
				esc_attr( (string) $country['max'] ),
				esc_attr( $short ),
				esc_attr( $full ),
				$is_selected ? ' selected' : '',
				esc_html( $is_selected ? $short : $full )
			);
		};
		?>
		<select
			id="<?php echo esc_attr( $select_id ); ?>"
			name="<?php echo esc_attr( $name ); ?>"
			class="damena-phone-code"
			aria-label="<?php echo esc_attr__( 'Country dial code', 'custom-damena-elementor-plugin' ); ?>"
			data-damena-phone-code="1"
		>
			<optgroup label="<?php echo esc_attr__( 'Indonesia &amp; Key Markets', 'custom-damena-elementor-plugin' ); ?>">
				<?php foreach ( $catalog['featured'] as $country ) : ?>
					<?php $print_option( $country ); ?>
				<?php endforeach; ?>
			</optgroup>
			<optgroup label="<?php echo esc_attr__( 'All Countries &amp; Regions', 'custom-damena-elementor-plugin' ); ?>">
				<?php foreach ( $catalog['all'] as $country ) : ?>
					<?php $print_option( $country ); ?>
				<?php endforeach; ?>
			</optgroup>
		</select>
		<?php
	}

	/**
	 * Simple notice card (e.g. create-password opened without a session or expired link).
	 *
	 * @param string $title         Heading.
	 * @param string $text          Body text.
	 * @param string $primary_label Optional primary button label.
	 */
	private function render_notice_state( $title, $text, $primary_label = '' ) {
		$btn_label = '' !== (string) $primary_label
			? (string) $primary_label
			: __( 'Back to registration', 'custom-damena-elementor-plugin' );
		?>
		<div class="damena-register-form-wrap">
			<div class="damena-register-form__state-card">
				<h2 class="damena-register-form__state-title"><?php echo esc_html( $title ); ?></h2>
				<p class="damena-register-form__state-text"><?php echo esc_html( $text ); ?></p>
				<p class="damena-register-form__state-actions">
					<a class="damena-register-form__alt-btn damena-register-form__alt-btn--secondary" href="<?php echo esc_url( home_url( '/register/' ) ); ?>"><?php echo esc_html( $btn_label ); ?></a>
					<a class="damena-register-form__alt-btn damena-register-form__alt-btn--tertiary" href="<?php echo esc_url( home_url( '/login/' ) ); ?>"><?php esc_html_e( 'Log in', 'custom-damena-elementor-plugin' ); ?></a>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the "check your email" card (after registration or resend).
	 *
	 * @param array $settings   Widget settings.
	 * @param bool  $is_preview Editor preview.
	 */
	private function render_sent_state( array $settings, $is_preview = false ) {
		$widget_id   = $this->get_id();
		$document_id = $this->resolve_document_id();
		$queried_id  = is_singular() ? absint( get_queried_object_id() ) : 0;
		$input_size  = $settings['input_size'] ?: 'lg';
		?>
		<div class="damena-register-form-wrap">
			<div class="damena-register-form__state-card" role="status">
				<h2 class="damena-register-form__state-title"><?php esc_html_e( 'Check your email', 'custom-damena-elementor-plugin' ); ?></h2>
				<p class="damena-register-form__state-text"><?php esc_html_e( 'We sent you a one-time login link. Open it from your inbox to create your password. It can take a minute to arrive, and it may land in spam.', 'custom-damena-elementor-plugin' ); ?></p>
				<?php if ( ! $is_preview ) : ?>
					<form method="post" class="damena-register-form__resend-form" action="<?php echo esc_url( home_url( '/register/' ) ); ?>">
						<?php
						require_once DAMENA_EWE_PATH . 'includes/security/class-damena-form-guard.php';
						echo Damena_Form_Guard::render_fields(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						wp_nonce_field( 'damena_resend_email', '_damena_resend_nonce' );
						?>
						<input type="hidden" name="damena_resend_email" value="1" />
						<input type="hidden" name="damena_post_id" value="<?php echo esc_attr( (string) $document_id ); ?>" />
						<input type="hidden" name="damena_widget_id" value="<?php echo esc_attr( $widget_id ); ?>" />
						<input type="hidden" name="damena_queried_id" value="<?php echo esc_attr( (string) $queried_id ); ?>" />
						<label for="damena-resend-email-<?php echo esc_attr( $widget_id ); ?>" class="elementor-field-label"><?php esc_html_e( 'Email', 'custom-damena-elementor-plugin' ); ?></label>
						<input id="damena-resend-email-<?php echo esc_attr( $widget_id ); ?>" name="resend_email" type="email" required autocomplete="email" class="elementor-field elementor-field-textual elementor-size-<?php echo esc_attr( $input_size ); ?>" />
						<button type="submit" class="damena-register-form__state-btn"><?php esc_html_e( 'Resend the login link', 'custom-damena-elementor-plugin' ); ?></button>
					</form>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the one-time link confirmation card (GET) or editor preview.
	 *
	 * @param array $settings   Widget settings.
	 * @param bool  $is_preview Editor preview.
	 */
	private function render_magic_confirm_state( array $settings, $is_preview = false ) {
		require_once DAMENA_EWE_PATH . 'includes/accounts/class-damena-magic-link.php';

		$handler     = Damena_Register_Handler::instance();
		$widget_id   = $this->get_id();
		$document_id = $this->resolve_document_id();
		$queried_id  = is_singular() ? absint( get_queried_object_id() ) : 0;
		$min_length  = max( 8, absint( $settings['min_password_length'] ?? 8 ) );
		$input_size  = $settings['input_size'] ?: 'lg';

		$uid   = $is_preview ? 0 : ( isset( $_GET[ Damena_Magic_Link::QUERY_UID ] ) ? absint( $_GET[ Damena_Magic_Link::QUERY_UID ] ) : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$token = $is_preview ? '' : ( isset( $_GET[ Damena_Magic_Link::QUERY_TOKEN ] ) ? sanitize_text_field( wp_unslash( $_GET[ Damena_Magic_Link::QUERY_TOKEN ] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$result       = $is_preview ? null : Damena_Magic_Link::instance()->validate( $uid, $token );
		$error_code   = is_wp_error( $result ) ? $result->get_error_code() : '';
		$target_user  = $result instanceof \WP_User ? $result : ( $uid ? get_user_by( 'id', $uid ) : null );
		$is_other     = is_user_logged_in() && $uid && ( get_current_user_id() !== $uid );
		$error_message = '';
		if ( '' !== $error_code ) {
			$error_message = $handler->get_configured_message( 'expired' === $error_code ? 'magic_expired' : 'magic_invalid', $settings, $min_length );
		}
		?>
		<div class="damena-register-form-wrap">
			<div class="damena-register-form__state-card">
				<h2 class="damena-register-form__state-title"><?php esc_html_e( 'One more step', 'custom-damena-elementor-plugin' ); ?></h2>

				<?php if ( '' !== $error_message ) : ?>
					<p class="damena-register-form__banner damena-register-form__banner--error" role="alert"><?php echo esc_html( $error_message ); ?></p>
				<?php elseif ( $is_preview || $target_user ) : ?>
					<p class="damena-register-form__state-text">
						<?php
						printf(
							/* translators: %s: Email address being signed in. */
							esc_html__( 'Continue to sign in%s and create your password.', 'custom-damena-elementor-plugin' ),
							$target_user ? ' <strong>' . esc_html( $target_user->user_email ) . '</strong>' : ''
						);
						?>
					</p>
					<?php if ( $is_other ) : ?>
						<p class="damena-register-form__banner damena-register-form__banner--error" role="alert"><?php esc_html_e( 'You are already signed in with a different account. Log out first, or continue to switch to this account.', 'custom-damena-elementor-plugin' ); ?></p>
						<p><a href="<?php echo esc_url( wp_logout_url( home_url( '/register/' ) ) ); ?>"><?php esc_html_e( 'Log out first', 'custom-damena-elementor-plugin' ); ?></a></p>
					<?php endif; ?>
					<form method="post" action="<?php echo esc_url( home_url( '/register/' ) ); ?>"<?php echo ( ! $is_preview && ! $is_other && '' === $error_code ) ? ' data-damena-magic-auto-submit="1"' : ''; ?>>
						<?php if ( ! $is_preview ) : ?>
							<?php
							require_once DAMENA_EWE_PATH . 'includes/security/class-damena-form-guard.php';
							echo Damena_Form_Guard::render_fields(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							wp_nonce_field( 'damena_magic_confirm', '_damena_magic_nonce' );
							?>
							<input type="hidden" name="<?php echo esc_attr( Damena_Magic_Link::POST_CONFIRM ); ?>" value="1" />
							<input type="hidden" name="<?php echo esc_attr( Damena_Magic_Link::QUERY_UID ); ?>" value="<?php echo esc_attr( (string) $uid ); ?>" />
							<input type="hidden" name="<?php echo esc_attr( Damena_Magic_Link::QUERY_TOKEN ); ?>" value="<?php echo esc_attr( $token ); ?>" />
						<?php endif; ?>
						<button type="submit" class="damena-register-form__state-btn"><?php esc_html_e( 'Continue', 'custom-damena-elementor-plugin' ); ?></button>
					</form>
				<?php endif; ?>

				<?php if ( ! $is_preview && 'expired' === $error_code ) : ?>
					<p class="damena-register-form__state-actions">
						<a class="damena-register-form__state-btn" href="<?php echo esc_url( home_url( '/register/' ) ); ?>"><?php esc_html_e( 'Register again', 'custom-damena-elementor-plugin' ); ?></a>
					</p>
				<?php elseif ( ! $is_preview && ( '' !== $error_code ) ) : ?>
					<form method="post" class="damena-register-form__resend-form" action="<?php echo esc_url( home_url( '/register/' ) ); ?>">
						<?php
						require_once DAMENA_EWE_PATH . 'includes/security/class-damena-form-guard.php';
						echo Damena_Form_Guard::render_fields(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						wp_nonce_field( 'damena_resend_email', '_damena_resend_nonce' );
						?>
						<input type="hidden" name="damena_resend_email" value="1" />
						<input type="hidden" name="damena_post_id" value="<?php echo esc_attr( (string) $document_id ); ?>" />
						<input type="hidden" name="damena_widget_id" value="<?php echo esc_attr( $widget_id ); ?>" />
						<input type="hidden" name="damena_queried_id" value="<?php echo esc_attr( (string) $queried_id ); ?>" />
						<label for="damena-resend-email-<?php echo esc_attr( $widget_id ); ?>" class="elementor-field-label"><?php esc_html_e( 'Email', 'custom-damena-elementor-plugin' ); ?></label>
						<input id="damena-resend-email-<?php echo esc_attr( $widget_id ); ?>" name="resend_email" type="email" required autocomplete="email" value="<?php echo esc_attr( $target_user ? $target_user->user_email : '' ); ?>" class="elementor-field elementor-field-textual elementor-size-<?php echo esc_attr( $input_size ); ?>" />
						<button type="submit" class="damena-register-form__state-btn"><?php esc_html_e( 'Send me a new link', 'custom-damena-elementor-plugin' ); ?></button>
					</form>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the create-password card for a signed-in pending buyer.
	 *
	 * @param array $settings   Widget settings.
	 * @param bool  $is_preview Editor preview.
	 */
	private function render_create_password_state( array $settings, $is_preview = false ) {
		$handler     = Damena_Register_Handler::instance();
		$widget_id   = $this->get_id();
		$document_id = $this->resolve_document_id();
		$queried_id  = is_singular() ? absint( get_queried_object_id() ) : 0;
		$min_length  = max( 8, absint( $settings['min_password_length'] ?? 8 ) );
		$show_toggle = 'yes' === ( $settings['show_password_toggle'] ?? 'yes' );
		$error_key   = isset( $_GET['damena_pw_error'] ) ? sanitize_key( wp_unslash( $_GET['damena_pw_error'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$error_msg   = '' !== $error_key ? $handler->get_configured_message( $error_key, $settings, $min_length ) : '';
		$user        = $is_preview ? null : wp_get_current_user();
		$pass_id     = 'damena-new-pass-' . $widget_id;
		$confirm_id  = 'damena-confirm-pass-' . $widget_id;

		$title         = ! empty( $settings['create_password_title'] ) ? (string) $settings['create_password_title'] : __( 'Create your password', 'custom-damena-elementor-plugin' );
		$description   = ! empty( $settings['create_password_description'] ) ? (string) $settings['create_password_description'] : __( 'Choose a password for {email} to finish setting up your account.', 'custom-damena-elementor-plugin' );
		$new_label     = ! empty( $settings['create_password_new_label'] ) ? (string) $settings['create_password_new_label'] : __( 'New password', 'custom-damena-elementor-plugin' );
		$new_ph        = ! empty( $settings['create_password_new_placeholder'] ) ? (string) $settings['create_password_new_placeholder'] : __( 'Create a password', 'custom-damena-elementor-plugin' );
		$confirm_label = ! empty( $settings['create_password_confirm_label'] ) ? (string) $settings['create_password_confirm_label'] : __( 'Repeat password', 'custom-damena-elementor-plugin' );
		$confirm_ph    = ! empty( $settings['create_password_confirm_placeholder'] ) ? (string) $settings['create_password_confirm_placeholder'] : __( 'Repeat your password', 'custom-damena-elementor-plugin' );
		$button_text   = ! empty( $settings['create_password_button_text'] ) ? (string) $settings['create_password_button_text'] : __( 'Save password', 'custom-damena-elementor-plugin' );
		$warning_text  = ! empty( $settings['create_password_warning_text'] ) ? (string) $settings['create_password_warning_text'] : __( 'Please finish creating your password before leaving this page or closing your browser. If you leave now, you will be logged out and will need to reopen the same login link from your email. If the link is past its 24-hour expiry, you will need to register again from the beginning.', 'custom-damena-elementor-plugin' );
		$leave_title   = ! empty( $settings['create_password_leave_title'] ) ? (string) $settings['create_password_leave_title'] : __( 'Leave without creating your password?', 'custom-damena-elementor-plugin' );
		$leave_message = ! empty( $settings['create_password_leave_message'] ) ? (string) $settings['create_password_leave_message'] : __( 'If you move to another page or close your browser before saving your password, you will be logged out. You can return using the same login link from your email, as long as it has not expired after 24 hours. If it has expired, you will need to register again from the beginning.', 'custom-damena-elementor-plugin' );
		$leave_stay    = ! empty( $settings['create_password_leave_stay_text'] ) ? (string) $settings['create_password_leave_stay_text'] : __( 'Stay and create password', 'custom-damena-elementor-plugin' );
		$leave_confirm = ! empty( $settings['create_password_leave_confirm_text'] ) ? (string) $settings['create_password_leave_confirm_text'] : __( 'Leave and log out', 'custom-damena-elementor-plugin' );

		$email_html = ( $user && $user->exists() )
			? '<strong>' . esc_html( $user->user_email ) . '</strong>'
			: '<strong>' . esc_html__( 'your account', 'custom-damena-elementor-plugin' ) . '</strong>';
		$description = str_replace( '{email}', $email_html, esc_html( $description ) );
		?>
		<div class="damena-register-form-wrap">
			<div class="damena-register-password-form__card">
				<h2 class="damena-register-password-form__title"><?php echo esc_html( $title ); ?></h2>
				<p class="damena-register-password-form__text"><?php echo wp_kses_post( $description ); ?></p>
				<?php if ( '' !== trim( $warning_text ) ) : ?>
					<p class="damena-register-password-form__warning" role="note"><?php echo esc_html( $warning_text ); ?></p>
				<?php endif; ?>

				<?php if ( '' !== $error_msg ) : ?>
					<p class="damena-register-password-form__error" role="alert"><?php echo esc_html( $error_msg ); ?></p>
				<?php endif; ?>

				<form method="post" action="<?php echo esc_url( home_url( '/register/' ) ); ?>" class="damena-register-password-form" data-min-length="<?php echo esc_attr( (string) $min_length ); ?>" data-editor-mode="<?php echo $is_preview ? '1' : '0'; ?>">
					<?php if ( ! $is_preview ) : ?>
						<?php
						require_once DAMENA_EWE_PATH . 'includes/security/class-damena-form-guard.php';
						echo Damena_Form_Guard::render_fields(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						wp_nonce_field( 'damena_set_password', '_damena_pw_nonce' );
						?>
						<input type="hidden" name="damena_set_password" value="1" />
						<input type="hidden" name="damena_post_id" value="<?php echo esc_attr( (string) $document_id ); ?>" />
						<input type="hidden" name="damena_widget_id" value="<?php echo esc_attr( $widget_id ); ?>" />
						<input type="hidden" name="damena_queried_id" value="<?php echo esc_attr( (string) $queried_id ); ?>" />
					<?php endif; ?>

					<label for="<?php echo esc_attr( $pass_id ); ?>" class="damena-register-password-form__label"><?php echo esc_html( $new_label ); ?></label>
					<?php echo $this->get_password_input_html( $pass_id, 'new_password', 'new-password', $show_toggle, $min_length, $new_ph, 'damena-register-password-form__input' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

					<label for="<?php echo esc_attr( $confirm_id ); ?>" class="damena-register-password-form__label"><?php echo esc_html( $confirm_label ); ?></label>
					<?php echo $this->get_password_input_html( $confirm_id, 'confirm_password', 'new-password', $show_toggle, 0, $confirm_ph, 'damena-register-password-form__input' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

					<button type="submit" class="damena-register-password-form__btn"><?php echo esc_html( $button_text ); ?></button>
				</form>
			</div>
			<?php if ( ! $is_preview ) : ?>
				<dialog
					id="damena-leave-guard-<?php echo esc_attr( $widget_id ); ?>"
					class="damena-leave-guard-dialog"
					closedby="closerequest"
					aria-labelledby="damena-leave-guard-title-<?php echo esc_attr( $widget_id ); ?>"
					data-logout-url="<?php echo esc_url( home_url( '/register/' ) ); ?>"
					data-logout-nonce="<?php echo esc_attr( wp_create_nonce( 'damena_pending_logout' ) ); ?>"
					data-logout-field="<?php echo esc_attr( Damena_Magic_Link::POST_LOGOUT ); ?>"
				>
					<h1 id="damena-leave-guard-title-<?php echo esc_attr( $widget_id ); ?>" class="damena-leave-guard-dialog__title"><?php echo esc_html( $leave_title ); ?></h1>
					<p class="damena-leave-guard-dialog__text"><?php echo esc_html( $leave_message ); ?></p>
					<form method="dialog" class="damena-leave-guard-dialog__actions">
						<button type="submit" value="leave" class="damena-leave-guard-dialog__btn damena-leave-guard-dialog__btn--leave"><?php echo esc_html( $leave_confirm ); ?></button>
						<button type="submit" value="stay" class="damena-leave-guard-dialog__btn damena-leave-guard-dialog__btn--stay" autofocus><?php echo esc_html( $leave_stay ); ?></button>
					</form>
				</dialog>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Password input with the Show/Hide icon toggle.
	 *
	 * @param string $id           Input ID.
	 * @param string $name         Input name.
	 * @param string $autocomplete Autocomplete token.
	 * @param bool   $show_toggle  Whether to render the toggle button.
	 * @param int    $min_length   Optional minlength.
	 * @param string $placeholder  Optional placeholder.
	 * @param string $extra_class  Optional extra input class.
	 * @return string
	 */
	private function get_password_input_html( $id, $name, $autocomplete, $show_toggle, $min_length = 0, $placeholder = '', $extra_class = '' ) {
		$min_attr = $min_length > 0 ? ' minlength="' . esc_attr( (string) $min_length ) . '"' : '';
		$err_id   = $id . '-error';
		$ph_attr  = '' !== (string) $placeholder ? ' placeholder="' . esc_attr( $placeholder ) . '"' : '';
		$class    = 'elementor-field elementor-field-textual elementor-size-lg' . ( '' !== (string) $extra_class ? ' ' . $extra_class : '' );
		$html     = '<div class="damena-register-input-wrap' . ( $show_toggle ? ' has-toggle' : '' ) . '">';
		$html    .= '<input id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" type="password" required' . $min_attr . ' autocomplete="' . esc_attr( $autocomplete ) . '"' . $ph_attr . ' data-error="' . esc_attr( $err_id ) . '" class="' . esc_attr( $class ) . '" />';

		if ( $show_toggle ) {
			$html .= '<button type="button" class="damena-register-pw-toggle" aria-pressed="false" aria-label="' . esc_attr__( 'Show password', 'custom-damena-elementor-plugin' ) . '" data-show-label="' . esc_attr__( 'Show password', 'custom-damena-elementor-plugin' ) . '" data-hide-label="' . esc_attr__( 'Hide password', 'custom-damena-elementor-plugin' ) . '">';
			$html .= '<svg class="damena-register-pw-icon damena-register-pw-icon--show" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
			$html .= '<svg class="damena-register-pw-icon damena-register-pw-icon--hide" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>';
			$html .= '</button>';
		}

		$html .= '</div>';
		$html .= '<div id="' . esc_attr( $err_id ) . '" class="damena-register-field-error" hidden><span class="damena-register-error-badge" aria-hidden="true">!</span><span class="damena-register-field-error-text"></span></div>';
		return $html;
	}

	/**
	 * Live Elementor editor preview template.
	 */
	protected function content_template() {
		$defaults = Damena_Register_Handler::get_default_messages();
		?>
		<#
		var preview = settings.preview_state || 'guest';
		var showLabels = 'yes' === settings.show_labels;
		var labelClass = 'elementor-field-label' + ( showLabels ? '' : ' elementor-screen-only' );
		var inputSize = settings.input_size || 'lg';
		var buttonSize = settings.button_size || 'md';
		var customLabels = 'yes' === settings.custom_labels;
		var emailLabel = settings.email_label || '<?php echo esc_js( __( 'Email', 'custom-damena-elementor-plugin' ) ); ?>';
		var emailPlaceholder = customLabels ? ( settings.email_placeholder || '' ) : '';
		var passLabel = settings.password_label || '<?php echo esc_js( __( 'Password (at least 8 characters)', 'custom-damena-elementor-plugin' ) ); ?>';
		var passPlaceholder = customLabels ? ( settings.password_placeholder || '' ) : '';
		var buttonText = settings.button_text || '<?php echo esc_js( __( 'Create account', 'custom-damena-elementor-plugin' ) ); ?>';
		var showPwToggle = 'yes' === settings.show_password_toggle;
		var buttonClass = 'elementor-button elementor-size-' + buttonSize;
		if ( settings.button_hover_animation ) {
			buttonClass += ' elementor-animation-' + settings.button_hover_animation;
		}
		var successMsg = ( 'yes' === settings.custom_messages && settings.msg_success )
			? settings.msg_success
			: '<?php echo esc_js( $defaults['success'] ); ?>';
		var errorMsg = ( 'yes' === settings.custom_messages && settings.msg_email_used )
			? settings.msg_email_used
			: '<?php echo esc_js( $defaults['email_used'] ); ?>';
		var primaryUrl = ( settings.logged_in_primary_url && settings.logged_in_primary_url.url ) ? settings.logged_in_primary_url.url : '/products/';
		var secondaryUrl = ( settings.logged_in_secondary_url && settings.logged_in_secondary_url.url ) ? settings.logged_in_secondary_url.url : '/my-account/';
		var loginUrl = ( settings.login_url && settings.login_url.url ) ? settings.login_url.url : '/login/';
		var showTerms = 'yes' === settings.show_terms_checkbox;
		var termsPrefix = settings.terms_prefix_text || '';
		var termsLabel = settings.terms_link_text || '';
		var termsConnector = settings.terms_connector_text || '';
		var privacyLabel = settings.privacy_link_text || '';
		var termsSuffix = settings.terms_suffix_text || '';
		var termsUrl = ( settings.terms_url && settings.terms_url.url ) ? settings.terms_url.url : '/terms-and-conditions/';
		var privacyUrl = ( settings.privacy_url && settings.privacy_url.url ) ? settings.privacy_url.url : '/privacy-policy/';
		var showSecondaryBtn = 'yes' === settings.show_secondary_button;
		var secondaryBtnText = settings.secondary_button_text || '<?php echo esc_js( __( 'Log in instead', 'custom-damena-elementor-plugin' ) ); ?>';
		var secondaryBtnUrl = ( settings.secondary_button_url && settings.secondary_button_url.url ) ? settings.secondary_button_url.url : '/login/';
		var showTertiaryBtn = 'yes' === settings.show_tertiary_button;
		var tertiaryBtnText = settings.tertiary_button_text || '<?php echo esc_js( __( 'Back to the catalogue', 'custom-damena-elementor-plugin' ) ); ?>';
		var tertiaryBtnUrl = ( settings.tertiary_button_url && settings.tertiary_button_url.url ) ? settings.tertiary_button_url.url : '/products/';
		var isMagic = 'one_time_link' === settings.registration_mode;
		var firstNameLabel = settings.first_name_label || '<?php echo esc_js( __( 'First name', 'custom-damena-elementor-plugin' ) ); ?>';
		var firstNamePlaceholder = settings.first_name_placeholder || '';
		var lastNameLabel = settings.last_name_label || '<?php echo esc_js( __( 'Last name', 'custom-damena-elementor-plugin' ) ); ?>';
		var lastNamePlaceholder = settings.last_name_placeholder || '';
		var phoneLabel = settings.phone_label || '<?php echo esc_js( __( 'Phone number', 'custom-damena-elementor-plugin' ) ); ?>';
		var phonePlaceholder = settings.phone_placeholder || '';
		#>
		<div class="damena-register-form-wrap">
			<# if ( 'logged_in' === preview ) { #>
				<# if ( 'yes' === settings.show_logged_in_message ) { #>
					<div class="damena-register-form__logged-in">
						<h2 class="damena-register-form__logged-in-title">{{ settings.logged_in_heading }}</h2>
						<p class="damena-register-form__logged-in-desc">{{ settings.logged_in_message }}</p>
						<div class="damena-register-form__logged-in-actions">
							<a class="damena-register-form__cta damena-register-form__cta--primary" href="{{ primaryUrl }}">{{ settings.logged_in_primary_text }}</a>
							<a class="damena-register-form__cta damena-register-form__cta--secondary" href="{{ secondaryUrl }}">{{ settings.logged_in_secondary_text }}</a>
						</div>
					</div>
				<# } #>
			<# } else if ( 'sent' === preview ) { #>
				<div class="damena-register-form__state-card">
					<h2 class="damena-register-form__state-title"><?php echo esc_js( __( 'Check your email', 'custom-damena-elementor-plugin' ) ); ?></h2>
					<p class="damena-register-form__state-text"><?php echo esc_js( __( 'We sent you a one-time login link. Open it from your inbox to create your password.', 'custom-damena-elementor-plugin' ) ); ?></p>
				</div>
			<# } else if ( 'confirm' === preview ) { #>
				<div class="damena-register-form__state-card">
					<h2 class="damena-register-form__state-title"><?php echo esc_js( __( 'One more step', 'custom-damena-elementor-plugin' ) ); ?></h2>
					<p class="damena-register-form__state-text"><?php echo esc_js( __( 'Continue to sign in and create your password.', 'custom-damena-elementor-plugin' ) ); ?></p>
					<button type="button" class="damena-register-form__state-btn"><?php echo esc_js( __( 'Continue', 'custom-damena-elementor-plugin' ) ); ?></button>
				</div>
			<# } else if ( 'create_password' === preview ) { #>
				<div class="damena-register-form__state-card">
					<h2 class="damena-register-form__state-title">{{ settings.create_password_title || '<?php echo esc_js( __( 'Create your password', 'custom-damena-elementor-plugin' ) ); ?>' }}</h2>
					<# if ( settings.create_password_warning_text ) { #>
						<p class="damena-register-password-form__warning" role="note">{{ settings.create_password_warning_text }}</p>
					<# } #>
					<label class="elementor-field-label">{{ settings.create_password_new_label || '<?php echo esc_js( __( 'New password', 'custom-damena-elementor-plugin' ) ); ?>' }}</label>
					<input type="password" class="elementor-field elementor-field-textual elementor-size-lg" />
					<label class="elementor-field-label">{{ settings.create_password_confirm_label || '<?php echo esc_js( __( 'Repeat password', 'custom-damena-elementor-plugin' ) ); ?>' }}</label>
					<input type="password" class="elementor-field elementor-field-textual elementor-size-lg" />
					<button type="button" class="damena-register-form__state-btn">{{ settings.create_password_button_text || '<?php echo esc_js( __( 'Save password', 'custom-damena-elementor-plugin' ) ); ?>' }}</button>
				</div>
			<# } else { #>
				<div class="damena-register-form elementor-form" aria-label="<?php echo esc_attr__( 'Registration form', 'custom-damena-elementor-plugin' ); ?>">
					<# if ( 'success' === preview ) { #>
						<div class="damena-register-form__banner-slot">
							<p class="damena-register-form__banner damena-register-form__banner--success">{{ successMsg }}</p>
						</div>
					<# } else if ( 'error' === preview ) { #>
						<div class="damena-register-form__banner-slot">
							<p class="damena-register-form__banner damena-register-form__banner--error">{{ errorMsg }}</p>
						</div>
					<# } #>

					<div class="elementor-form-fields-wrapper elementor-labels-above">
						<# if ( isMagic ) { #>
							<div class="elementor-field-type-text elementor-field-group elementor-column elementor-col-100 elementor-field-required">
								<label class="{{ labelClass }}">{{ firstNameLabel }}</label>
								<input type="text" placeholder="{{ firstNamePlaceholder }}" class="elementor-field elementor-field-textual elementor-size-{{ inputSize }}" />
							</div>
							<div class="elementor-field-type-text elementor-field-group elementor-column elementor-col-100 elementor-field-required">
								<label class="{{ labelClass }}">{{ lastNameLabel }}</label>
								<input type="text" placeholder="{{ lastNamePlaceholder }}" class="elementor-field elementor-field-textual elementor-size-{{ inputSize }}" />
							</div>
						<# } #>
						<div class="elementor-field-type-email elementor-field-group elementor-column elementor-col-100 elementor-field-required">
							<label class="{{ labelClass }}">{{ emailLabel }}</label>
							<input
								type="email"
								placeholder="{{ emailPlaceholder }}"
								class="elementor-field elementor-field-textual elementor-size-{{ inputSize }}<# if ( 'error' === preview ) { #> damena-is-invalid<# } #>"
							/>
							<# if ( 'error' === preview ) { #>
								<div class="damena-register-field-error is-visible">
									<span class="damena-register-error-badge" aria-hidden="true">!</span>
									<span class="damena-register-field-error-text">{{ errorMsg }}</span>
								</div>
							<# } #>
						</div>

						<# if ( isMagic ) { #>
							<div class="elementor-field-type-tel elementor-field-group elementor-column elementor-col-100 elementor-field-required">
								<label class="{{ labelClass }}">{{ phoneLabel }}</label>
								<input type="tel" placeholder="{{ phonePlaceholder }}" class="elementor-field elementor-field-textual elementor-size-{{ inputSize }}" />
							</div>
						<# } #>

						<# if ( ! isMagic ) { #>
						<div class="elementor-field-type-password elementor-field-group elementor-column elementor-col-100 elementor-field-required">
							<label class="{{ labelClass }}">{{ passLabel }}</label>
							<div class="damena-register-input-wrap<# if ( showPwToggle ) { #> has-toggle<# } #>">
								<input
									type="password"
									placeholder="{{ passPlaceholder }}"
									class="elementor-field elementor-field-textual elementor-size-{{ inputSize }}"
								/>
								<# if ( showPwToggle ) { #>
									<button type="button" class="damena-register-pw-toggle" aria-label="<?php echo esc_attr__( 'Show password', 'custom-damena-elementor-plugin' ); ?>">
										<svg class="damena-register-pw-icon damena-register-pw-icon--show" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
											<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
											<circle cx="12" cy="12" r="3"></circle>
										</svg>
									</button>
								<# } #>
							</div>
						</div>
						<# } #>

						<# if ( showTerms ) { #>
							<div class="elementor-field-type-acceptance elementor-field-group elementor-column elementor-col-100 elementor-field-required damena-register-consent-group">
								<div class="damena-register-consent">
									<span class="damena-register-consent__control">
										<input type="checkbox" class="damena-register-consent__input" />
									</span>
									<span class="damena-register-consent__text">
										<# if ( termsPrefix ) { #><span class="damena-register-consent__label">{{ termsPrefix }}</span> <# } #><# if ( termsLabel ) { #><a href="{{ termsUrl }}">{{ termsLabel }}</a><# } #><# if ( termsConnector && privacyLabel ) { #> <span class="damena-register-consent__label">{{ termsConnector }}</span> <# } #><# if ( privacyLabel ) { #><a href="{{ privacyUrl }}">{{ privacyLabel }}</a><# } #><# if ( termsSuffix ) { #><span class="damena-register-consent__label">{{ termsSuffix }}</span><# } #>
									</span>
								</div>
							</div>
						<# } #>

						<div class="elementor-field-group elementor-column elementor-field-type-submit elementor-col-100">
							<button type="button" class="{{ buttonClass }}">
								<span class="elementor-button-text">{{ buttonText }}</span>
							</button>
							<# if ( showSecondaryBtn || showTertiaryBtn ) { #>
								<div class="damena-register-form__alt-actions">
									<# if ( showSecondaryBtn ) { #>
										<a class="damena-register-form__alt-btn damena-register-form__alt-btn--secondary" data-damena-reg-login-btn="1" href="{{ secondaryBtnUrl }}">{{ secondaryBtnText }}</a>
									<# } #>
									<# if ( showTertiaryBtn ) { #>
										<a class="damena-register-form__alt-btn damena-register-form__alt-btn--tertiary" href="{{ tertiaryBtnUrl }}">{{ tertiaryBtnText }}</a>
									<# } #>
								</div>
							<# } #>
						</div>

						<# if ( 'yes' === settings.show_helper_note && settings.helper_note_text ) { #>
							<p class="damena-register-form__note">{{ settings.helper_note_text }}</p>
						<# } #>

						<# if ( 'yes' === settings.show_login_link ) { #>
							<p class="damena-register-form__links">
								<# if ( settings.login_link_prefix ) { #>
									<span>{{ settings.login_link_prefix }}</span>
								<# } #>
								<a href="{{ loginUrl }}">{{ settings.login_link_text }}</a>
							</p>
						<# } #>
					</div>
				</div>
			<# } #>
		</div>
		<?php
	}
}
