<?php
/**
 * The admin-specific functionality of the plugin.
 *
 * @link       https://termageddon.com
 * @since      1.0.0
 *
 * @package    Termageddon_Usercentrics
 * @subpackage Termageddon_Usercentrics/admin
 */

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @package    Termageddon_Usercentrics
 * @subpackage Termageddon_Usercentrics/admin
 * @author     Termageddon <support@termageddon.com>
 */
class Termageddon_Usercentrics_Admin {

	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string $plugin_name       The name of this plugin.
	 * @param      string $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->version     = $version;

	}

	/**
	 * Register the stylesheets for the admin area.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_styles() {

		// Load CSS styles for admin use only.
		wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/termageddon-usercentrics-admin.css', array(), $this->version, 'all' );

	}

		/**
		 * Add in options page compatibility
		 *
		 * @return void
		 */
	public function admin_page_config() {
		add_management_page(
			'Termageddon + Usercentrics', // Page Title.
			'Termageddon + Usercentrics', // Menu link text.
			'manage_options', // Capability to access the page.
			'termageddon-usercentrics', // Page URL slug.
			array( &$this, 'admin_page_content' ), // Callback function /w content.
			5 // Priority.
		);

	}

		/**
		 * The page content for the termageddon options page
		 *
		 * @return void  */
	public function admin_page_content() {

		echo '<div class="wrap">
			<h1>' . esc_html__( 'Termageddon + Usercentrics', 'termageddon-usercentrics' ) . '</h1>
			<p>' .
		esc_html__( 'Upon generating your ', 'termageddon-usercentrics' ) . '
				<strong>' . esc_html__( 'Cookie Policy and Consent Solution', 'termageddon-usercentrics' ) . '</strong> ' .
		esc_html__( 'within your Termageddon account, you will be brought to the "View embed code" page.  Copy the embed code listed under "Usercentrics cookie consent tool embedding instructions" and paste it below:', 'termageddon-usercentrics' ) . '</p>
			<form method="post" action="options.php">';

		settings_errors(); // Allow for notices.
		do_settings_sections( 'termageddon-usercentrics' ); // page slug.
		settings_fields( 'termageddon_usercentrics_settings' ); // Settings group name.
		submit_button();

		echo '</form>
		</div>';

		// Display Estimated Location.
		if ( Termageddon_Usercentrics::is_debug_mode_enabled() || Termageddon_Usercentrics::is_geoip_enabled() ) {
			echo '<p>' .
			esc_html__( 'Based on our system, we think you are located in', 'termageddon-usercentrics' ) . ' <strong>' . esc_html( Termageddon_Usercentrics::get_location_displayname() ) . '</strong> ' . esc_html__( 'with the IP Address of', 'termageddon-usercentrics' ) . ' <strong>' . esc_html( Termageddon_Usercentrics::get_processed_ip_address() ) . '</strong>'
			. '</p>';
		}

	}


	/**
	 * Register all settings for the tools page.
	 *
	 * @return void
	 */
	public function register_embed_option() {

		// Build Settings Sections.
		add_settings_section(
			'termageddon_usercentrics_section_embed', // section ID.
			'', // title (if needed).
			'', // callback function (if needed).
			'termageddon-usercentrics' // page slug.
		);

		// Embed Code.
		add_settings_field(
			'termageddon_usercentrics_embed_code',
			__( 'Embed Code', 'termageddon-usercentrics' ),
			array( &$this, 'embed_code_html' ), // function which prints the field.
			'termageddon-usercentrics', // page slug.
			'termageddon_usercentrics_section_embed', // section ID.
			array(
				'label_for' => 'termageddon_usercentrics_embed_code',
			)
		);

		register_setting(
			'termageddon_usercentrics_settings', // settings group name.
			'termageddon_usercentrics_embed_code', // option name.
			'' // sanitization function.
		);

	}


	/**
	 * Register all settings for the tools page.
	 *
	 * @return void
	 */
	public function register_settings_option() {

		// Build Settings Sections.
		add_settings_section(
			'termageddon_usercentrics_section_settings', // section ID.
			__( 'Advanced Settings', 'termageddon-usercentrics' ), // title (if needed).
			array( &$this, 'settings_description_html' ), // callback function (if needed).
			'termageddon-usercentrics' // page slug.
		);

		// Disable Admin.
		add_settings_field(
			'termageddon_usercentrics_disable_admin',
			__( 'Disable Usercentrics for Admin Users only', 'termageddon-usercentrics' ),
			array( &$this, 'disable_for_admin_html' ), // function which prints the field.
			'termageddon-usercentrics', // page slug.
			'termageddon_usercentrics_section_settings', // section ID.
			array(
				'label_for' => 'termageddon_usercentrics_disable_admin',
			)
		);

		register_setting(
			'termageddon_usercentrics_settings', // settings group name.
			'termageddon_usercentrics_disable_admin', // option name.
			'' // sanitization function.
		);

		// Disable Editor.
		add_settings_field(
			'termageddon_usercentrics_disable_editor',
			__( 'Disable Usercentrics for Editor Users', 'termageddon-usercentrics' ),
			array( &$this, 'disable_for_editor_html' ), // function which prints the field.
			'termageddon-usercentrics', // page slug.
			'termageddon_usercentrics_section_settings', // section ID.
			array(
				'label_for' => 'termageddon_usercentrics_disable_editor',
			)
		);

		register_setting(
			'termageddon_usercentrics_settings', // settings group name.
			'termageddon_usercentrics_disable_editor', // option name.
			'' // sanitization function.
		);

		// Disable Login.
		add_settings_field(
			'termageddon_usercentrics_disable_logged_in',
			__( 'Disable Usercentrics for all Logged-in Users', 'termageddon-usercentrics' ),
			array( &$this, 'disable_for_logged_in_html' ), // function which prints the field.
			'termageddon-usercentrics', // page slug.
			'termageddon_usercentrics_section_settings', // section ID.
			array(
				'label_for' => 'termageddon_usercentrics_disable_logged_in',
			)
		);

		register_setting(
			'termageddon_usercentrics_settings', // settings group name.
			'termageddon_usercentrics_disable_logged_in', // option name.
			'' // sanitization function.
		);

		// ============================================ //
		// ======== Location specific settings ======== //
		// ============================================ //
		// Build Settings Sections.
		add_settings_section(
			'termageddon_usercentrics_section_location_settings', // section ID.
			__( 'Geo-Location', 'termageddon-usercentrics' ), // title (if needed).
			array( &$this, 'settings_location_html' ), // callback function (if needed).
			'termageddon-usercentrics' // page slug.
		);

		// Show only in EU.
		add_settings_field(
			'termageddon_usercentrics_show_in_eu',
			__( 'Only display the consent solution in EU (GDPR)', 'termageddon-usercentrics' ),
			array( &$this, 'show_in_eu_html' ), // function which prints the field.
			'termageddon-usercentrics', // page slug.
			'termageddon_usercentrics_section_location_settings', // section ID.
			array(
				'label_for' => 'termageddon_usercentrics_show_in_eu',
			)
		);

		register_setting(
			'termageddon_usercentrics_settings', // settings group name.
			'termageddon_usercentrics_show_in_eu', // option name.
			'' // sanitization function.
		);

		// Show only in UK.
		add_settings_field(
			'termageddon_usercentrics_show_in_uk',
			__( 'Only display the consent solution in United Kingdom (UK DPA)', 'termageddon-usercentrics' ),
			array( &$this, 'show_in_uk_html' ), // function which prints the field.
			'termageddon-usercentrics', // page slug.
			'termageddon_usercentrics_section_location_settings', // section ID.
			array(
				'label_for' => 'termageddon_usercentrics_show_in_uk',
			)
		);

		register_setting(
			'termageddon_usercentrics_settings', // settings group name.
			'termageddon_usercentrics_show_in_uk', // option name.
			'' // sanitization function.
		);

		// Show only in Canada.
		add_settings_field(
			'termageddon_usercentrics_show_in_canada',
			__( 'Only display the consent solution in Canada (PIPEDA)', 'termageddon-usercentrics' ),
			array( &$this, 'show_in_canada_html' ), // function which prints the field.
			'termageddon-usercentrics', // page slug.
			'termageddon_usercentrics_section_location_settings', // section ID.
			array(
				'label_for' => 'termageddon_usercentrics_show_in_canada',
			)
		);

		register_setting(
			'termageddon_usercentrics_settings', // settings group name.
			'termageddon_usercentrics_show_in_canada', // option name.
			'' // sanitization function.
		);

		// Show only in California.
		add_settings_field(
			'termageddon_usercentrics_show_in_california',
			__( 'Only display the consent solution in California (CCPA)', 'termageddon-usercentrics' ),
			array( &$this, 'show_in_california_html' ), // function which prints the field.
			'termageddon-usercentrics', // page slug.
			'termageddon_usercentrics_section_location_settings', // section ID.
			array(
				'label_for' => 'termageddon_usercentrics_show_in_california',
			)
		);

		register_setting(
			'termageddon_usercentrics_settings', // settings group name.
			'termageddon_usercentrics_show_in_california', // option name.
			'' // sanitization function.
		);

		// Enable Geolocation AJAX Mode.
		add_settings_field(
			'termageddon_usercentrics_location_spacer',
			'<small>' . esc_html__( 'Geo-Location Settings', 'termageddon-usercentrics' ) . '</small>',
			function() {}, // function which prints the field.
			'termageddon-usercentrics', // page slug.
			'termageddon_usercentrics_section_location_settings', // section ID.
			array()
		);

		// Enable Geolocation Debug Mode.
		add_settings_field(
			'termageddon_usercentrics_location_debug',
			__( 'Enable location logging', 'termageddon-usercentrics' ),
			array( &$this, 'location_debug_html' ), // function which prints the field.
			'termageddon-usercentrics', // page slug.
			'termageddon_usercentrics_section_location_settings', // section ID.
			array(
				'label_for'   => 'termageddon_usercentrics_location_debug',
				'description' => __( 'When geolocation and this option are enabled, the visitor\'s location is also logged to the browser console allowing you to better view and troubleshoot.', 'termageddon-usercentrics' ),

			)
		);

		register_setting(
			'termageddon_usercentrics_settings', // settings group name.
			'termageddon_usercentrics_location_debug', // option name.
			'' // sanitization function.
		);

		// Enable Geolocation AJAX Mode.
		add_settings_field(
			'termageddon_usercentrics_location_ajax',
			__( 'Enable page caching support via AJAX', 'termageddon-usercentrics' ),
			array( &$this, 'location_ajax_html' ), // function which prints the field.
			'termageddon-usercentrics', // page slug.
			'termageddon_usercentrics_section_location_settings', // section ID.
			array(
				'label_for'   => 'termageddon_usercentrics_location_ajax',
				'description' => __( 'When geolocation and this option are enabled, the visitor\'s location is checked via javascript to allow support for page caching.', 'termageddon-usercentrics' ),
			)
		);

		register_setting(
			'termageddon_usercentrics_settings', // settings group name.
			'termageddon_usercentrics_location_ajax', // option name.
			'' // sanitization function.
		);

	}

	/**
	 * Helper method to easily generate a quick checkbox.
	 *
	 * @param string $area - The option name/location you are building the checkbox for.
	 * @param string $prefix - The prefix to the option.
	 * @param array  $args The arguments provided by the add_settings_field() method.
	 * @return void
	 */
	private static function generate_checkbox( string $area, string $prefix = 'show_in', array $args = array() ) {
		$option_name = 'termageddon_usercentrics_' . $prefix . '_' . $area;

		// Options.
		$default     = ( isset( $args['default'] ) ? $args['default'] : false );
		$tip         = ( isset( $args['tip'] ) ? $args['tip'] : null );
		$description = ( isset( $args['description'] ) ? $args['description'] : null );

		// Is the option currently active?
		$is_checked = get_option( $option_name, $default ) ? true : false;

		echo '<input class="termageddon-checkbox" type="checkbox" id="' . esc_attr( $option_name ) . '" name="' . esc_attr( $option_name ) . '" value="1" ' . checked( 1, $is_checked, false ) . ' />';

		if ( $tip ) {
			echo '<b class="wntip" data-title="' . esc_attr( $tip ) . '"> ? </b>';
		}
		if ( $description ) {
			echo '<p>' . esc_html( $description ) . '</p>';
		}

	}

	/**
	 * The HTML field for the admin page for the checkbox.
	 *
	 * @param array $args The arguments provided by the add_settings_field() method.
	 * @return void
	 */
	public function disable_for_logged_in_html( array $args ) {
		self::generate_checkbox( 'logged_in', 'disable', $args );
	}

	/**
	 * The HTML field for the editor disable checkbox.
	 *
	 * @param array $args The arguments provided by the add_settings_field() method.
	 * @return void
	 */
	public function disable_for_editor_html( array $args ) {
		self::generate_checkbox( 'editor', 'disable', $args );
	}

	/**
	 * The HTML field for the admin disable checkbox.
	 *
	 * @param array $args The arguments provided by the add_settings_field() method.
	 * @return void
	 */
	public function disable_for_admin_html( array $args ) {
		self::generate_checkbox( 'admin', 'disable', $args );
	}

	/**
	 * The HTML field for the logging checkbox.
	 *
	 * @param array $args The arguments provided by the add_settings_field() method.
	 * @return void
	 */
	public function location_debug_html( array $args ) {
		self::generate_checkbox( 'debug', 'location', $args );
	}
	/**
	 * The HTML field for the ajax mode checkbox.
	 *
	 * @param array $args The arguments provided by the add_settings_field() method.
	 * @return void
	 */
	public function location_ajax_html( array $args ) {
		$args['default'] = true;
		self::generate_checkbox( 'ajax', 'location', $args );
	}

	/**
	 * The HTML field for the admin disable checkbox.
	 *
	 * @return void
	 */
	public function show_in_eu_html() {
		self::generate_checkbox( 'eu' );
	}

	/**
	 * The HTML field for the admin disable checkbox.
	 *
	 * @return void
	 */
	public function show_in_uk_html() {
		self::generate_checkbox( 'uk' );

	}

	/**
	 * The HTML field for the admin disable checkbox.
	 *
	 * @return void
	 */
	public function show_in_canada_html() {
		self::generate_checkbox( 'canada' );

	}

	/**
	 * The HTML field for the admin disable checkbox.
	 *
	 * @return void
	 */
	public function show_in_california_html() {
		self::generate_checkbox( 'california' );

	}

	/**
	 * The embed code html for the text area field
	 *
	 * @return void
	 */
	public function embed_code_html() {

		$text = get_option( 'termageddon_usercentrics_embed_code' );

		printf(
			'<textarea class="termageddon-embed-code" type="text" id="termageddon_usercentrics_embed_code" name="termageddon_usercentrics_embed_code">%s</textarea>',
			esc_textarea( $text )
		);

	}


	/**
	 * The embed code html for the text area field
	 *
	 * @return void
	 */
	public function settings_description_html() {

		echo '<p>' .
		esc_html__( 'If you would like to remove Usercentrics for logged in users such as admins, you can do so below.', 'termageddon-usercentrics' ) .
		' <strong>' . esc_html__( 'If you are using the Divi theme', 'termageddon-usercentrics' ) . '</strong>, ' .
		esc_html__( 'you will need to enable at least one of the settings below to ensure logged in users/admins can properly use the “Enable Visual Builder” feature provided by Divi when editing the design of a webpage:', 'termageddon-usercentrics' ) . '
			</p>';

	}
	/**
	 * The embed code html for the text area field
	 *
	 * @return void
	 */
	public function settings_location_html() {

		echo '<p>' .
				esc_html__( 'When you enable any of the following options, you will be collecting IP addresses for the purposes of determining which cookie consent solution (or lack thereof) to provide to each website visitor (CCPA cookie consent, GDPR cookie consent, UK DPA consent or none), based on their location. A cookie will then be placed on the user\'s browser to log their session, which helps improve page load speed when the user visits other pages on the website. You should ensure that you are in compliance with all applicable privacy laws prior to installing this plugin (or any other technologies on your website).', 'termageddon-usercentrics' ) .
			'</p>';

			echo '<p>' . esc_html__( 'If you are experiencing issues or unexpected behavior, toggle the "Enable Location Logging" option. When enabled, the visitor\'s location is also logged to the browser\'s console allowing you to view and troubleshoot. Please contact our support if you have any questions with this option.', 'termageddon-usercentrics' ) . '</p>';

	}




}
