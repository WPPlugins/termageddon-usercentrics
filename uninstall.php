<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * When populating this file, consider the following flow
 * of control:
 *
 * - This method should be static
 * - Check if the $_REQUEST content actually is the plugin name
 * - Run an admin referrer check to make sure it goes through authentication
 * - Verify the output of $_GET makes sense
 * - Repeat with other user roles. Best directly by using the links/query string parameters.
 * - Repeat things for multisite. Once for a single site in the network, once sitewide.
 *
 * This file may be updated more in future version of the Boilerplate; however, this is the
 * general skeleton and outline for how the file should work.
 *
 * For more information, see the following discussion:
 * https://github.com/tommcfarlin/WordPress-Plugin-Boilerplate/pull/123#issuecomment-28541913
 *
 * @link       https://termageddon.com
 * @since      1.0.0
 *
 * @package    Termageddon_Usercentrics
 */

// If uninstall not called from WordPress, then exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

require_once __DIR__ . '/includes/class-termageddon-usercentrics-legacy-geolocation-cleanup.php';

/**
 * Delete the old MaxMind upload directory on every site. The one-time cleanup
 * that runs while the plugin is active does not run again after its version
 * marker is stored, so uninstall is the last pass.
 */
$termageddon_usercentrics_remove_maxmind = function () {
	Termageddon_Usercentrics_Legacy_Geolocation_Cleanup::remove_on_uninstall();
};

if ( function_exists( 'is_multisite' ) && is_multisite() && function_exists( 'get_sites' ) && function_exists( 'switch_to_blog' ) ) {
	$termageddon_usercentrics_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	if ( is_array( $termageddon_usercentrics_sites ) ) {
		foreach ( $termageddon_usercentrics_sites as $termageddon_usercentrics_site_id ) {
			switch_to_blog( (int) $termageddon_usercentrics_site_id );
			$termageddon_usercentrics_remove_maxmind();
			restore_current_blog();
		}
	}
} else {
	$termageddon_usercentrics_remove_maxmind();
}
