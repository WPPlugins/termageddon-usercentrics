<?php
/**
 * Offers Termageddon Cookie Consent when this site's policy is that product.
 *
 * The new plugin is unpacked and left inactive. This plugin never calls
 * activate_plugin() on it, and it never deactivates a network-activated copy.
 *
 * @package Termageddon_Usercentrics
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

class Termageddon_Usercentrics_Replacement {

	/**
	 * @return void
	 */
	public static function init() {
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		add_action( 'admin_post_termageddon_usercentrics_install_replacement', array( __CLASS__, 'install' ) );
	}

	/**
	 * Zip of the new plugin. Empty until a release URL is supplied.
	 *
	 * @return string
	 */
	public static function zip_url() {
		$url = apply_filters( 'termageddon_usercentrics_replacement_zip_url', '' );
		return is_string( $url ) ? trim( $url ) : '';
	}

	/**
	 * @return string Plugin basename, or empty when it is not installed.
	 */
	public static function installed_basename() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$plugins = get_plugins();
		if ( ! is_array( $plugins ) ) {
			return '';
		}
		foreach ( $plugins as $file => $data ) {
			if ( ! is_array( $data ) ) {
				continue;
			}
			if ( defined( 'TERMAGEDDON_COOKIE_EXEC_RELATIVE_PATH' ) && TERMAGEDDON_COOKIE_EXEC_RELATIVE_PATH === $file ) {
				continue;
			}
			$domain = isset( $data['TextDomain'] ) ? (string) $data['TextDomain'] : '';
			if ( 'termageddon-usercentrics' === $domain ) {
				continue;
			}
			$name = isset( $data['Name'] ) ? (string) $data['Name'] : '';
			if ( 'termageddon-cookie-consent' === $domain || 'Termageddon' === $name ) {
				return (string) $file;
			}
		}
		return '';
	}

	/**
	 * @return void
	 */
	public static function install() {
		if ( ! current_user_can( 'install_plugins' ) ) {
			wp_die( esc_html__( 'You cannot install plugins.', 'termageddon-usercentrics' ) );
		}
		check_admin_referer( 'termageddon_usercentrics_install_replacement' );
		$url = self::zip_url();
		if ( '' === $url ) {
			wp_safe_redirect( admin_url( 'plugins.php?termageddon-replacement=no-zip' ) );
			exit;
		}
		if ( '' !== self::installed_basename() ) {
			wp_safe_redirect( admin_url( 'plugins.php?termageddon-replacement=already-installed' ) );
			exit;
		}
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		require_once ABSPATH . 'wp-admin/includes/class-plugin-upgrader.php';
		require_once ABSPATH . 'wp-admin/includes/class-automatic-upgrader-skin.php';
		$upgrader = new Plugin_Upgrader( new Automatic_Upgrader_Skin() );
		$result   = $upgrader->install( $url );
		$flag     = true === $result ? 'installed' : 'install-failed';
		wp_safe_redirect( admin_url( 'plugins.php?termageddon-replacement=' . $flag ) );
		exit;
	}

	/**
	 * @return void
	 */
	public static function notice() {
		global $pagenow;
		if ( 'plugins.php' !== $pagenow || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$basename = self::installed_basename();
		if ( defined( 'TERMAGEDDON_CONSENT_VERSION' ) && '' !== $basename && is_plugin_active( $basename ) ) {
			return;
		}
		$result = isset( $_GET['termageddon-replacement'] ) ? sanitize_key( wp_unslash( $_GET['termageddon-replacement'] ) ) : '';
		if ( 'install-failed' === $result || 'no-zip' === $result ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Termageddon Cookie Consent was not installed. It was not activated.', 'termageddon-usercentrics' ) . '</p></div>';
		} elseif ( 'installed' === $result ) {
			echo '<div class="notice notice-success"><p>' . esc_html__( 'Termageddon Cookie Consent was installed and left inactive. Activate it yourself.', 'termageddon-usercentrics' ) . '</p></div>';
		}
		$installed = self::installed_basename();
		if ( '' !== $installed ) {
			echo '<div class="notice notice-info"><p>' . esc_html__( 'Termageddon Cookie Consent is installed. Activate it, then connect the license. This plugin keeps printing until Migrate this website is finished.', 'termageddon-usercentrics' ) . '</p></div>';
			return;
		}
		if ( '' === self::zip_url() || ! current_user_can( 'install_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-info"><p>' . esc_html__( 'Install Termageddon Cookie Consent. It will not be activated.', 'termageddon-usercentrics' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'termageddon_usercentrics_install_replacement' );
		echo '<input type="hidden" name="action" value="termageddon_usercentrics_install_replacement" />';
		submit_button( __( 'Install Termageddon Cookie Consent', 'termageddon-usercentrics' ), 'primary', 'submit', false );
		echo '</form></div>';
	}
}
