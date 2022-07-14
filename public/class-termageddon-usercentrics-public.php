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
	 * Dynamically hide or show the termageddon script based on settings
	 *
	 * @return void
	 */
	public function build_termageddon_script() {
		$script = get_option( 'termageddon_usercentrics_embed_code' );
		if ( empty( $script ) ) {
			return;
		}

		$disable_on_logged_in = get_option( 'termageddon_usercentrics_disable_logged_in', false ) ? true : false;
		if ( $disable_on_logged_in && is_user_logged_in() ) {
			return;
		}

		$disable_on_editor = get_option( 'termageddon_usercentrics_disable_editor', false ) ? true : false;
		if ( $disable_on_editor && current_user_can( 'editor' ) ) {
			return;
		}

		$disable_on_admin = get_option( 'termageddon_usercentrics_disable_admin', false ) ? true : false;
		if ( $disable_on_admin && current_user_can( 'administrator' ) ) {
			return;
		}

		$allowed_html = array(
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
		);

		// Output to HTML HEAD.
		echo '<!-- TERMAGEDDON + USERCENTRICS -->';
		echo wp_kses( $script, $allowed_html );
		echo '<!-- END TERMAGEDDON + USERCENTRICS -->';
	}

}
