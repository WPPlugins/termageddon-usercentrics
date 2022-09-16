<?php
/**
 * The public-facing functionality of the plugin.
 *
 * @link       https://termageddon.com
 * @since      1.0.0
 *
 * @package    Termageddon_Usercentrics
 * @subpackage Termageddon_Usercentrics/public
 */

/**
 * The public-facing functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the public-facing stylesheet and JavaScript.
 *
 * @package    Termageddon_Usercentrics
 * @subpackage Termageddon_Usercentrics/public
 * @author     Termageddon <support@termageddon.com>
 */
class Termageddon_Usercentrics_Public {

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
	 * The wp_kses() allowed html for any echoed code.
	 *
	 * @since    1.1.1
	 * @access   private
	 * @var      string    $allowed_html    The array of allowed html tags passed into the wp_kses function.
	 */
	private const ALLOWED_HTML = array(
		'link'   => array(
			'rel'   => array(),
			'href'  => array(),
			'as'    => array(),
			'value' => array(),
		),
		'script' => array(
			'type'             => array(),
			'id'               => array(),
			'src'              => array(),
			'data-settings-id' => array(),
			'async'            => array(),
		),
		'style'  => array(
			'id' => array(),
		),
	);

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string $plugin_name       The name of the plugin.
	 * @param      string $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->version     = $version;

	}

	/**
	 * Dynamically hide the termageddon script if termageddon should be disabled.
	 *
	 * @return void
	 */
	public function disable_termageddon_script() {
		$script = '
		<style id="usercentrics-psl-hide">
			#usercentrics-psl,.usercentrics-psl {display:none;}
		</style>
		';

		// Output to HTML HEAD.
		echo '<!-- TERMAGEDDON + USERCENTRICS (DISABLED) -->';
		echo wp_kses( $script, self::ALLOWED_HTML );
		echo '<!-- END TERMAGEDDON + USERCENTRICS -->';
	}


	/**
	 * Dynamically hide or show the termageddon script based on settings
	 *
	 * @return void
	 */
	public function build_termageddon_script() {
		$script = get_option( 'termageddon_usercentrics_embed_code' );
		if ( empty( $script ) ) {
			return self::disable_termageddon_script();
		}

		// Debug Display to identify locations.
		if ( Termageddon_Usercentrics::is_geoip_enabled() || Termageddon_Usercentrics::is_debug_mode_enabled() ) {
			list('city' => $city, 'state' => $state, 'country' => $country) = Termageddon_Usercentrics::lookup_ip_address();

			// Output debug message to console.
			Termageddon_Usercentrics::debug(
				'IP Address: ' . Termageddon_Usercentrics::get_processed_ip_address(),
				'City: ' . ( $city ?? 'Unknown' ),
				'State: ' . ( $state ?? 'Unknown' ),
				'Country: ' . ( $country ?? 'Unknown' ),
				'--',
				'Located in EU?: ' . ( Termageddon_Usercentrics::is_located_in_eu() ? 'Yes' : 'No' ),
				'Located in UK?: ' . ( Termageddon_Usercentrics::is_located_in_uk() ? 'Yes' : 'No' ),
				'Located in Canada?: ' . ( Termageddon_Usercentrics::is_located_in_canada() ? 'Yes' : 'No' ),
				'Located in California?: ' . ( Termageddon_Usercentrics::is_located_in_california() ? 'Yes' : 'No' ),
			);
		}

		$disable_on_logged_in = get_option( 'termageddon_usercentrics_disable_logged_in', false ) ? true : false;
		if ( $disable_on_logged_in && is_user_logged_in() ) {
			return self::disable_termageddon_script();
		}

		$disable_on_editor = get_option( 'termageddon_usercentrics_disable_editor', false ) ? true : false;
		if ( $disable_on_editor && current_user_can( 'editor' ) ) {
			return self::disable_termageddon_script();
		}

		$disable_on_admin = get_option( 'termageddon_usercentrics_disable_admin', false ) ? true : false;
		if ( $disable_on_admin && current_user_can( 'administrator' ) ) {
			return self::disable_termageddon_script();
		}

		if ( Termageddon_Usercentrics::is_geoip_enabled() ) {
			$show_in_eu         = get_option( 'termageddon_usercentrics_show_in_eu', false ) ? true : false;
			$show_in_uk         = get_option( 'termageddon_usercentrics_show_in_uk', false ) ? true : false;
			$show_in_canada     = get_option( 'termageddon_usercentrics_show_in_canada', false ) ? true : false;
			$show_in_california = get_option( 'termageddon_usercentrics_show_in_california', false ) ? true : false;

			// Hide if all of the rules come back negative for specific locations.
			$located_in_eu         = Termageddon_Usercentrics::is_located_in_eu();
			$located_in_uk         = Termageddon_Usercentrics::is_located_in_uk();
			$located_in_canada     = Termageddon_Usercentrics::is_located_in_canada();
			$located_in_california = Termageddon_Usercentrics::is_located_in_california();

			// If not in any applicable zones, hide cookie consent.
			if ( ! $located_in_eu && ! $located_in_uk && ! $located_in_canada && ! $located_in_california ) {
				return self::disable_termageddon_script();
			}

			// Based on where you are located, check the location.
			if ( $located_in_eu && ! $show_in_eu ) {
				return self::disable_termageddon_script();
			}
			if ( $located_in_uk && ! $show_in_uk ) {
				return self::disable_termageddon_script();
			}
			if ( $located_in_canada && ! $show_in_canada ) {
				return self::disable_termageddon_script();
			}
			if ( $located_in_california && ! $show_in_california ) {
				return self::disable_termageddon_script();
			}
		}

		// Output to HTML HEAD.
		echo '<!-- TERMAGEDDON + USERCENTRICS -->';
		echo wp_kses( $script, self::ALLOWED_HTML );
		echo '<!-- END TERMAGEDDON + USERCENTRICS -->';

	}

}
