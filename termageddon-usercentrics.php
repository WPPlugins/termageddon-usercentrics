<?php
/**
 * The plugin bootstrap file
 *
 * This file is read by WordPress to generate the plugin information in the plugin
 * admin area. This file also includes all of the dependencies used by the plugin,
 * registers the activation and deactivation functions, and defines a function
 * that starts the plugin.
 *
 * @link    https://termageddon.com
 * @since   1.0.0
 * @package Termageddon_Usercentrics
 *
 * @wordpress-plugin
 * Plugin Name:       Termageddon - for 3rd party cmp
 * Description:       Each Termageddon license includes a consent solution. This plugin helps you install the consent solution with ease, while offering additional features.
 * Version:           1.14.7
 * Author:            Termageddon
 * Author URI:        https://termageddon.com
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       termageddon-usercentrics
 * Domain Path:       /languages
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Currently plugin version.
 * Start at version 1.0.0 and use SemVer - https://semver.org
 * Rename this for your plugin and update it as you release new versions.
 */
define( 'TERMAGEDDON_COOKIE_VERSION', '1.14.7' );

define( 'TERMAGEDDON_COOKIE_PLUGIN_PATH', dirname( __FILE__ ) );// No trailing slash.

if ( ! is_dir( TERMAGEDDON_COOKIE_PLUGIN_PATH ) ) {
	throw new Exception( 'Termageddon Plugin directory cannot be calculated.' );
}

define( 'TERMAGEDDON_COOKIE_EXEC_PATH', __FILE__ );// No trailing slash.

if ( ! file_exists( TERMAGEDDON_COOKIE_EXEC_PATH ) ) {
	throw new Exception( 'Termageddon Plugin File cannot be calculated.' );
}

$termageddon_path_info = pathinfo( TERMAGEDDON_COOKIE_EXEC_PATH );
define( 'TERMAGEDDON_COOKIE_EXEC_RELATIVE_PATH', basename( $termageddon_path_info['dirname'] ) . '/' . $termageddon_path_info['basename'] );// No trailing slash.

define( 'TERMAGEDDON_COOKIE_PATH', plugin_dir_path( __FILE__ ) );
define( 'TERMAGEDDON_COOKIE_URL', plugin_dir_url( __FILE__ ) );

/**
 * Register the plugin's class autoloader before anything else.
 *
 * This is the safety net that guarantees any Termageddon_Usercentrics* class resolves
 * on demand even if an explicit require_once was missed or a partial deploy shipped a
 * stale loader, preventing "Class ... not found" fatals (see the 1.10.0 Geo_Api issue).
 */
require_once TERMAGEDDON_COOKIE_PATH . 'includes/class-termageddon-usercentrics-autoloader.php';
Termageddon_Usercentrics_Autoloader::register();

/**
 * The code that runs during plugin activation.
 * This action is documented in includes/class-termageddon-usercentrics-activator.php
 */
function activate_termageddon_cookie() {
	include_once TERMAGEDDON_COOKIE_PATH . 'includes/class-termageddon-usercentrics-activator.php';
	Termageddon_Usercentrics_Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 * This action is documented in includes/class-termageddon-usercentrics-deactivator.php
 */
function deactivate_termageddon_cookie() {
	include_once TERMAGEDDON_COOKIE_PATH . 'includes/class-termageddon-usercentrics-deactivator.php';
	Termageddon_Usercentrics_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'activate_termageddon_cookie' );
register_deactivation_hook( __FILE__, 'deactivate_termageddon_cookie' );

/**
 * The core plugin class that is used to define internationalization,
 * admin-specific hooks, and public-facing site hooks.
 */
require TERMAGEDDON_COOKIE_PATH . 'includes/class-termageddon-usercentrics.php';


/**
 * Termageddon Cookie Consent defines TERMAGEDDON_CONSENT_VERSION.
 * Once that plugin has finished Migrate this website, this plugin turns
 * itself off. A settings ID alone is not enough while that migration is
 * still open. The new plugin does not deactivate this one.
 *
 * @return bool
 */
function termageddon_usercentrics_replacement_is_ready() {
	if ( ! defined( 'TERMAGEDDON_CONSENT_VERSION' ) ) {
		return false;
	}
	$settings_id = get_option( 'termageddon_cookie_consent_settings_id', '' );
	if ( ! is_string( $settings_id ) || '' === $settings_id ) {
		return false;
	}
	if ( '1' === (string) get_option( 'termageddon_cookie_consent_migration_required', '' ) && '1' !== (string) get_option( 'termageddon_cookie_consent_migration_complete', '' ) ) {
		return false;
	}
	return true;
}

/**
 * Deactivate this plugin only. Runs after the new plugin's migration.
 *
 * @return void
 */
function termageddon_usercentrics_maybe_self_deactivate() {
	if ( ! termageddon_usercentrics_replacement_is_ready() ) {
		return;
	}
	if ( ! function_exists( 'deactivate_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	$plugin = TERMAGEDDON_COOKIE_EXEC_RELATIVE_PATH;
	// A network-activated plugin cannot be turned off for one site. The per-site
	// early return in run_termageddon_cookie() already stops this site's embed.
	if ( is_multisite() && function_exists( 'is_plugin_active_for_network' ) && is_plugin_active_for_network( $plugin ) ) {
		return;
	}
	if ( ! function_exists( 'is_plugin_active' ) || ! is_plugin_active( $plugin ) ) {
		return;
	}

	// Kept until an administrator loads wp-admin. A 60-second transient can
	// expire on a front-end request before the notice is shown.
	update_option( 'termageddon_cookie_consent_legacy_deactivated', '1', false );
	deactivate_plugins( $plugin, false, false );
}
add_action( 'plugins_loaded', 'termageddon_usercentrics_maybe_self_deactivate', 20 );
add_action( 'plugins_loaded', 'termageddon_usercentrics_replacement_init', 30 );

/**
 * @return void
 */
function termageddon_usercentrics_replacement_init() {
	Termageddon_Usercentrics_Replacement::init();
}

/**
 * Begins execution of the plugin.
 *
 * Since everything within the plugin is registered via hooks,
 * then kicking off the plugin from this point in the file does
 * not affect the page life cycle.
 *
 * @since 1.0.0
 */
function run_termageddon_cookie() {
	if ( termageddon_usercentrics_replacement_is_ready() ) {
		return;
	}
	$plugin = new Termageddon_Usercentrics();
	$plugin->run();
}

// Hook the plugin initialization to plugins_loaded
add_action('init', 'run_termageddon_cookie');
