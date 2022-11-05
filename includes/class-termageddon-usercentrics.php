<?php
/**
 * The file that defines the core plugin class
 *
 * A class definition that includes attributes and functions used across both the
 * public-facing side of the site and the admin area.
 *
 * @link       https://termageddon.com
 * @since      1.0.0
 *
 * @package    Termageddon_Usercentrics
 * @subpackage Termageddon_Usercentrics/includes
 */

use GeoIp2\Database\Reader;
use GeoIp2\Model\City;

/**
 * The core plugin class.
 *
 * This is used to define internationalization, admin-specific hooks, and
 * public-facing site hooks.
 *
 * Also maintains the unique identifier of this plugin as well as the current
 * version of the plugin.
 *
 * @since      1.0.0
 * @package    Termageddon_Usercentrics
 * @subpackage Termageddon_Usercentrics/includes
 * @author     Termageddon <support@termageddon.com>
 */
class Termageddon_Usercentrics {

	/**
	 * The loader that's responsible for maintaining and registering all hooks that power
	 * the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      Termageddon_Usercentrics_Loader    $loader    Maintains and registers all hooks for the plugin.
	 */
	protected $loader;

	/**
	 * The unique identifier of this plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $plugin_name    The string used to uniquely identify this plugin.
	 */
	protected $plugin_name;

	/**
	 * The current version of the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $version    The current version of the plugin.
	 */
	protected $version;

	/**
	 * Define the core functionality of the plugin.
	 *
	 * Set the plugin name and the plugin version that can be used throughout the plugin.
	 * Load the dependencies, define the locale, and set the hooks for the admin area and
	 * the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function __construct() {
		if ( defined( 'TERMAGEDDON_COOKIE_VERSION' ) ) {
			$this->version = TERMAGEDDON_COOKIE_VERSION;
		}
		$this->plugin_name = 'termageddon-usercentrics';

		$this->load_dependencies();
		$this->set_locale();
		$this->define_admin_hooks();
		$this->define_public_hooks();
		$this->define_extra_hooks();
	}

	/**
	 * Load the required dependencies for this plugin.
	 *
	 * Include the following files that make up the plugin:
	 *
	 * - Termageddon_Usercentrics_Loader. Orchestrates the hooks of the plugin.
	 * - Termageddon_Usercentrics_I18n. Defines internationalization functionality.
	 * - Termageddon_Usercentrics_Admin. Defines all hooks for the admin area.
	 * - Termageddon_Usercentrics_Public. Defines all hooks for the public side of the site.
	 *
	 * Create an instance of the loader which will be used to register the hooks
	 * with WordPress.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function load_dependencies() {

		/**
		* The external-dependencies allowing additional functionality such as GEOIP
		*/
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'vendor/autoload.php';

		/**
		 * The class responsible for orchestrating the actions and filters of the
		 * core plugin.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-termageddon-usercentrics-loader.php';

		/**
		 * The class responsible for defining internationalization functionality
		 * of the plugin.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-termageddon-usercentrics-i18n.php';

		/**
		 * The class responsible for defining all actions that occur in the admin area.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'admin/class-termageddon-usercentrics-admin.php';

		/**
		 * The class responsible for defining all actions that occur in the public-facing
		 * side of the site.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'public/class-termageddon-usercentrics-public.php';

		$this->loader = new Termageddon_Usercentrics_Loader();

	}

	/**
	 * Define the locale for this plugin for internationalization.
	 *
	 * Uses the Termageddon_Usercentrics_I18n class in order to set the domain and to register the hook
	 * with WordPress.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function set_locale() {

		$plugin_i18n = new Termageddon_Usercentrics_I18n();

		$this->loader->add_action( 'plugins_loaded', $plugin_i18n, 'load_plugin_textdomain' );

	}

	/**
	 * Register all of the extrahooks related to the admin area functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_extra_hooks() {
		// Register the custom schedule.
		$this->loader->add_filter( 'cron_schedules', $this, 'register_schedules', 10, 1 );

		// Register the possibility of query debug filter.
		$this->loader->add_filter( 'query_vars', $this, 'add_query_debug_filter' );

		// Register action to verify the database to allow the cron jobs to work.
		$this->loader->add_action( 'termageddon_usercentrics_maxmind_download', $this, 'verify_maxmind_database' );

		// Add PSL shortcode.
		add_shortcode(
			'uc-privacysettings',
			function( $atts ) {
				$a = shortcode_atts(
					array(
						'text' => 'Privacy Settings',
					),
					$atts
				);

				return '<a href="javascript:(function(){jQuery(&quot;div#usercentrics-root&quot;).show();UC_UI.showSecondLayer();})();" id="usercentrics-psl">' . $a['text'] . '</a>';
			}
		);

	}


	/**
	 * Register the custom time schedule
	 *
	 * @param mixed $schedules the existing schedules to alter.
	 * @return mixed
	 */
	public static function register_schedules( $schedules ) {
		$schedules['termageddon_usercentrics_every_month'] = array(
			'interval' => MONTH_IN_SECONDS,
			'display'  => __( 'Every Month', 'termageddon-usercentrics' ),
		);

		return $schedules;
	}


	/**
	 * Register all of the hooks related to the admin area functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_admin_hooks() {

		$plugin_admin = new Termageddon_Usercentrics_Admin( $this->get_plugin_name(), $this->get_version() );

		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_styles' );
		// $this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts' );

		// Register Menu page.
		$this->loader->add_action( 'admin_menu', $plugin_admin, 'admin_page_config' );

		// Get the active tab from the $_GET param.
		$default_tab = 'embed';
		$tab         = isset( $_GET['tab'] ) ? $_GET['tab'] : $default_tab;

		global $pagenow;
		if ( is_admin() && 'options.php' === $pagenow ) {
			// If trying to save the options, register all settings.

			$this->loader->add_action( 'allowed_options', $plugin_admin, 'register_all_settings', 1 );
		} else {
			// If trying to render settings, only register the ones that match the current page.

			switch ( $tab ) {
				case 'embed':
					$this->loader->add_action( 'admin_init', $plugin_admin, 'register_settings_embed' );
					break;
				case 'settings':
					$this->loader->add_action( 'admin_init', $plugin_admin, 'register_settings_settings' );
					break;
				case 'geolocation':
					$this->loader->add_action( 'admin_init', $plugin_admin, 'register_settings_geolocation' );
					break;
				default:
					break;
			}
		}

		// If AJAX Mode is enabled, load geolocation ajax actions.
		$this->loader->add_action( 'wp_ajax_uc_geolocation_lookup', $this, 'geolocation_lookup_ajax' );
		$this->loader->add_action( 'wp_ajax_nopriv_uc_geolocation_lookup', $this, 'geolocation_lookup_ajax' );
	}

	/**
	 * Register all of the hooks related to the public-facing functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_public_hooks() {

		$plugin_public = new Termageddon_Usercentrics_Public( $this->get_plugin_name(), $this->get_version() );

		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_scripts' );

		if ( self::is_geoip_enabled() ) {
			$this->loader->add_action( 'init', $this, 'lookup_ip_address' );

		}
		// If AJAX Mode is enabled, load geolocation ajax actions.
		$this->loader->add_action( 'wp_ajax_uc_geolocation_lookup', $this, 'geolocation_lookup_ajax' );
		$this->loader->add_action( 'wp_ajax_nopriv_uc_geolocation_lookup', $this, 'geolocation_lookup_ajax' );

		$this->loader->add_action( 'wp_head', $plugin_public, 'build_termageddon_script', 1 );
	}

	/**
	 * Run the loader to execute all of the hooks with WordPress.
	 *
	 * @since    1.0.0
	 */
	public function run() {
		$this->loader->run();
	}

	/**
	 * The name of the plugin used to uniquely identify it within the context of
	 * WordPress and to define internationalization functionality.
	 *
	 * @since     1.0.0
	 * @return    string    The name of the plugin.
	 */
	public function get_plugin_name() {
		return $this->plugin_name;
	}

	/**
	 * The reference to the class that orchestrates the hooks with the plugin.
	 *
	 * @since     1.0.0
	 * @return    Termageddon_Usercentrics_Loader    Orchestrates the hooks of the plugin.
	 */
	public function get_loader() {
		return $this->loader;
	}

	/**
	 * Retrieve the version number of the plugin.
	 *
	 * @since     1.0.0
	 * @return    string    The version number of the plugin.
	 */
	public function get_version() {
		return $this->version;
	}


	/**
	 * This checks and returns the execution time in seconds of the callable function.
	 *
	 * @param callable $function The callback function to check the execution time of.
	 * @return int|float $seconds - The amount of time that has passed
	 */
	public static function check_execution_time( callable $function ) {
		// Starting clock time in seconds.
		$start_time = microtime( true );

		call_user_func( $function );

		// End clock time in seconds.
		$end_time = microtime( true );

		// Calculate script execution time.
		$execution_time = ( $end_time - $start_time );

		return $execution_time;
	}


	/**
	 * Setup the debug variable to support the debug variable.
	 *
	 * @param mixed $vars the filters that already exist.
	 * @return mixed
	 */
	public static function add_query_debug_filter( $vars ) {
		$vars[] = 'termageddon-usercentrics-debug';
		return $vars;
	}


	/**
	 * This will only execute if executed by a cron job, or the database does not exist.
	 *
	 * @return bool Returns true if database is downloaded. false if not.
	 */
	public static function verify_maxmind_database() {
		$path = self::get_maxmind_db_path();

		if ( ! file_exists( $path ) || defined( 'DOING_CRON' ) ) {

			if ( ! is_dir( dirname( $path ) ) ) {
				@wp_mkdir_p( dirname( $path ) );
			}

			self::download_maxmind_db( $path );

		}

		return file_exists( $path );
	}

	/**
	 * Download the latest version of the database to the folder.
	 *
	 * Source: Based on GeoTargeting Lite WordPress Plugin
	 * Plugin URI: https://wordpress.org/plugins/geotargeting/
	 * License: GNU 2
	 *
	 * @return bool
	 */
	private static function download_maxmind_db() {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$path = self::get_maxmind_db_path();

		$file_needs_extraction = false;
		$url                   = 'https://termageddon.ams3.cdn.digitaloceanspaces.com/GeoLite2-City.mmdb';

		$tmp_database_path = download_url( $url );

		if ( ! is_wp_error( $tmp_database_path ) ) {
			try {

				$upload_dir = wp_upload_dir();
				$database   = wp_basename( $path );
				$dest_path  = trailingslashit( dirname( $path ) ) . $database;

				// Remove old database to ensure it is up to date.
				@unlink( $dest_path ); // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged, WordPress.VIP.FileSystemWritesDisallow.file_ops_unlink

				if ( $file_needs_extraction ) {
					// Extract files with PharData. Tool built into PHP since 5.3.
					$file = new PharData( $tmp_database_path ); // phpcs:ignore PHPCompatibility.PHP.NewClasses.phardataFound

					$file_path = trailingslashit( $file->current()->getFileName() ) . $database;

					// Extract under uploads directory.
					$file->extractTo( $upload_dir['basedir'], $file_path, true );

					// Copy database and delete tmp directories.
					@rename( trailingslashit( $upload_dir['basedir'] ) . $file_path, $dest_path ); // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged, WordPress.VIP.FileSystemWritesDisallow.file_ops_rename

					@rmdir( trailingslashit( $upload_dir['basedir'] ) . $file->current()->getFileName() ); // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged, WordPress.VIP.FileSystemWritesDisallow.directory_rmdir
					// Set correct file permission.
				} else {
					// Copy new database and delete tmp directories.
					@rename( $tmp_database_path, $dest_path ); // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged, WordPress.VIP.FileSystemWritesDisallow.file_ops_rename
				}

				// Ensure permissions are correct for downloaded file.
				@chmod( $dest_path, 0644 ); // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged, WordPress.VIP.FileSystemWritesDisallow.chmod_chmod

				// Remove temp downloaded file.
				@unlink( $tmp_database_path ); // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged, WordPress.VIP.FileSystemWritesDisallow.file_ops_unlink

				return file_exists( $dest_path ) && is_readable( $dest_path );
			} catch ( Exception $e ) {
				print_r( $e->getMessage() );
			}
		}
		return false;
	}


	/**
	 * We get user IP but check with different services to see if they provided real user ip
	 *
	 * Source: Based on GeoTargeting Lite WordPress Plugin
	 * Plugin URI: https://wordpress.org/plugins/geotargeting/
	 * License: GNU 2
	 *
	 * @return mixed|void
	 */
	private static function get_ip_address() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '1.1.1.1';
		// Cloudflare.
		$ip = isset( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) : $ip;
		// Reblaze.
		$ip = isset( $_SERVER['X-Real-IP'] ) ? sanitize_text_field( wp_unslash( $_SERVER['X-Real-IP'] ) ) : $ip;
		// Sucuri.
		$ip = isset( $_SERVER['HTTP_X_SUCURI_CLIENTIP'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_SUCURI_CLIENTIP'] ) ) : $ip;
		// Ezoic.
		$ip = isset( $_SERVER['X-FORWARDED-FOR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['X-FORWARDED-FOR'] ) ) : $ip;
		// Akamai.
		$ip = isset( $_SERVER['True-Client-IP'] ) ? sanitize_text_field( wp_unslash( $_SERVER['True-Client-IP'] ) ) : $ip;
		// Clouways.
		$ip = isset( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) : $ip;
		// Varnish Trash ?
		$ip = str_replace( array( '::ffff:', ', 127.0.0.1' ), '', $ip );
		// Get varnish first ip.
		$ip = strstr( $ip, ',' ) === false ? $ip : strstr( $ip, ',', 1 );

		return apply_filters( 'process_user_ip', $ip );
	}


	/**
	 * Process the ip address to look for testing overrides and move forward.
	 *
	 * @return string $ip_address
	 */
	public static function get_processed_ip_address() {
		$ip_address = self::get_ip_address();

		// Localhost Test IP Address.
		// '::1' === $ip_address.
		switch ( strtolower( get_query_var( 'termageddon-usercentrics-debug' ) ) ) {
			case 'colorado':
				$ip_address = '198.255.11.211'; // Colorado.
				break;

			case 'california':
				$ip_address = '149.142.201.252'; // California.
				break;

			case 'canada':
				$ip_address = '24.51.224.0'; // Canada.
				break;

			case 'denmark':
				$ip_address = '2.111.255.255'; // Denmark.
				break;

			case 'england':
				$ip_address = '217.61.20.213'; // England.
				break;

			case 'wales':
				$ip_address = '89.241.3.226'; // Wales.
				break;

			case 'france':
				$ip_address = '194.177.63.255'; // France.
				break;
			case '':
			default:
				break;
		}

		return $ip_address;
	}

	/**
	 * Returns the correct path to use for the maxmind database file.
	 *
	 * @return string  */
	private static function get_maxmind_db_path() {
		// Locate MMDB File.
		$database_name = 'GeoLite2-City.mmdb';

		// Default path (Inside Plugins Dir).

		$path_upload = wp_upload_dir();
		return $path_upload['basedir'] . '/termageddon-maxmind/' . $database_name;

	}


	/**
	 * Returns whether debug mode is enabled via the query paramater
	 *
	 * @return bool
	 */
	public static function is_debug_mode_enabled() {
		return ( get_option( 'termageddon_usercentrics_location_debug', false ) ? true : false );

	}


	/**
	 * Returns whether debug mode is enabled via the query paramater
	 *
	 * @return bool
	 */
	public static function should_hide_psl() {
		return ( get_option( 'termageddon_usercentrics_location_psl_hide', true ) ? true : false );

	}

	/**
	 * Quick debug message to administrators.
	 *
	 * @param mixed ...$msg The message or messages to display in the debug alert.
	 * @return void
	 */
	public static function debug( ...$msg ) {
		if ( self::is_debug_mode_enabled() ) {
			// Display message on frontend.
			// echo '<div class="error"><pre>' . wp_json_encode( $msg, JSON_PRETTY_PRINT ) . '</pre></div>';.

			// Display message in browser console.
			echo '<script>
				console.log(\'TERMAGEDDON USERCENTRICS\', `' . wp_json_encode( $msg, JSON_PRETTY_PRINT ) . '`);
			</script>';
		}
	}

	/**
	 * Lookup IP Address and returns an object with various information included.
	 *
	 * @param string $ip_address  the string IP address to lookup.
	 * @return array $returns 'city', 'state', 'country
	 */
	public static function lookup_ip_address( string $ip_address = '' ) {

		// By default, look at the current visitor's IP address.
		if ( empty( $ip_address ) ) {
			$ip_address = self::get_processed_ip_address();
		}

		$city    = null;
		$state   = null;
		$country = null;

		$cookie_title = self::get_cookie_title();

		// If Email is not in blacklist, try to calculate geo ip location.
		if ( '::1' !== $ip_address ) {
			// Check for cached location via cookie, or check the geo ip database if no cookie found.
			if ( isset( $_COOKIE[ $cookie_title ] ) && ! self::is_debug_mode_enabled() ) {
				@list('city' => $city, 'state' => $state, 'country' => $country) = json_decode( sanitize_text_field( wp_unslash( $_COOKIE[ $cookie_title ] ) ), true );
			} else {
				// Validate Database && download database if needed.
				self::verify_maxmind_database();

				try {

					$reader = new Reader( self::get_maxmind_db_path() );

					$record = $reader->City( $ip_address );

					if ( isset( $record->city->names ) && isset( $record->city->names['en'] ) ) {
						$city = $record->city->names['en'];
					}
					if ( isset( $record->subdivisions[0] ) && isset( $record->subdivisions[0]->names ) && isset( $record->subdivisions[0]->names['en'] ) ) {
						$state = $record->subdivisions[0]->names['en'];
					}
					if ( isset( $record->country->names ) && isset( $record->country->names['en'] ) ) {
						$country = $record->country->names['en'];
					}

					// If able to, set cookie to allow future page loads to simply use the cookie for processing.
					if ( ! headers_sent() ) {
						setcookie(
							$cookie_title,
							wp_json_encode(
								array(
									'city'    => $city,
									'state'   => $state,
									'country' => $country,
								)
							),
							0,
							COOKIEPATH,
							COOKIE_DOMAIN
						);
					}
				} catch ( \Throwable $th ) {
					// Error with GEO IP.
					// Display it IF debug via GET is enabled and administrator.
					if ( current_user_can( 'administrator' ) || self::is_debug_mode_enabled() ) {
						self::debug( 'Error Calculating Location', $th->getMessage() );
					}
				}
			}
		}

		// Return the final value of the city, state, and country.
		return array(
			'city'    => $city,
			'state'   => $state,
			'country' => $country,
		);

	}


	/**
	 * Returns the current cookie title for us with geoip services.
	 *
	 * @return string  */
	public static function get_cookie_title() {
		return 'tu-geoip' . ( wp_doing_ajax() ? '-ajax' : '' );
	}


	/**
	 * Returns the human readable location of the current location
	 *
	 * @return string  */
	public static function get_location_displayname() {
		list('city' => $city, 'state' => $state, 'country' => $country) = self::lookup_ip_address();

		if ( empty( $city ) && empty( $state ) && empty( $country ) ) {
			return 'Unknown';
		}

		return trim( ( ! empty( $city ) ? $city . ', ' : '' ) . ( ! empty( $state ) ? $state . ' ' : '' ) . ( ! empty( $country ) ? $country . '' : '' ) );
	}

	/** Identifies if any geoip location is enabled.
	 *
	 * @return bool
	 */
	public static function is_geoip_enabled() {
		$show_in_eu         = get_option( 'termageddon_usercentrics_show_in_eu', false ) ? true : false;
		$show_in_uk         = get_option( 'termageddon_usercentrics_show_in_uk', false ) ? true : false;
		$show_in_canada     = get_option( 'termageddon_usercentrics_show_in_canada', false ) ? true : false;
		$show_in_california = get_option( 'termageddon_usercentrics_show_in_california', false ) ? true : false;
		return ( $show_in_eu || $show_in_uk || $show_in_canada || $show_in_california );
	}

	/**
	 * Helper method to identify if the user is located in Colorado.
	 *
	 * @return bool  */
	public static function is_located_in_colorado() {
		list( 'state' => $state ) = self::lookup_ip_address();
		return ( null === $state || 'Colorado' === $state );

	}

	/**
	 * Helper method to identify if the user is located in California.
	 *
	 * @return bool  */
	public static function is_located_in_california() {
		list( 'state' => $state ) = self::lookup_ip_address();
		return ( null === $state || 'California' === $state );

	}

	/**
	 * Helper method to identify if the user is located in California.
	 *
	 * @return bool  */
	public static function is_located_in_canada() {
		list( 'country' => $country ) = self::lookup_ip_address();
		return ( null === $country || 'Canada' === $country );

	}

	/**
	 * Helper method to identify if the user is located in California.
	 *
	 * @return bool  */
	public static function is_located_in_eu() {
		list( 'country' => $country ) = self::lookup_ip_address();

		$country_list = array(
			'Austria',
			'Belgium',
			'Bulgaria',
			'Croatia',
			'Cyprus',
			'Czech Republic',
			'Denmark',
			'Estonia',
			'Finland',
			'France',
			'Germany',
			'Greece',
			'Hungary',
			'Ireland',
			'Italy',
			'Latvia',
			'Lithuania',
			'Luxembourg',
			'Malta',
			'Netherlands',
			'Poland',
			'Portugal',
			'Romania',
			'Slovakia',
			'Slovenia',
			'Spain',
			'Sweden',
			// 'United Kingdom',
			'Norway',
			'Iceland',
			'Liechtenstein',
		);
		return ( null === $country || in_array( $country, $country_list, true ) );

	}

	/**
	 * Helper method to identify if the user is located in California.
	 *
	 * @return bool  */
	public static function is_located_in_uk() {
		list( 'country' => $country ) = self::lookup_ip_address();
		return ( null === $country || 'United Kingdom' === $country );

	}


	/**
	 * Check the geolocation settings, and decide if the widget should be hidden.
	 *
	 * @return bool  */
	public static function should_hide_due_to_location() {
		$show_in_eu         = get_option( 'termageddon_usercentrics_show_in_eu', false ) ? true : false;
		$show_in_uk         = get_option( 'termageddon_usercentrics_show_in_uk', false ) ? true : false;
		$show_in_canada     = get_option( 'termageddon_usercentrics_show_in_canada', false ) ? true : false;
		$show_in_california = get_option( 'termageddon_usercentrics_show_in_california', false ) ? true : false;

		// Hide if all of the rules come back negative for specific locations.
		$located_in_eu         = self::is_located_in_eu();
		$located_in_uk         = self::is_located_in_uk();
		$located_in_canada     = self::is_located_in_canada();
		$located_in_california = self::is_located_in_california();

		// If not in any applicable zones, hide cookie consent.
		if ( ! $located_in_eu && ! $located_in_uk && ! $located_in_canada && ! $located_in_california ) {
			return true;
		}

		// Based on where you are located, check the location.
		if ( $located_in_eu && ! $show_in_eu ) {
			return true;
		}
		if ( $located_in_uk && ! $show_in_uk ) {
			return true;
		}
		if ( $located_in_canada && ! $show_in_canada ) {
			return true;
		}
		if ( $located_in_california && ! $show_in_california ) {
			return true;
		}

		return false;
	}


	// ================================= //
	// ======== AJAX MODE LOGIC ======== //
	// ================================= //


	/**
	 * Verifies if ajax mode is enabled to check user location via AJAX instead of on page load.
	 *
	 * Returns false if geoip is not enabled or ajax mode is not enabled.
	 *
	 * @return bool  */
	public static function is_ajax_mode_enabled() {
		if ( ! self::is_geoip_enabled() ) {
			return false;
		}

		return get_option( 'termageddon_usercentrics_location_ajax', true ) ? true : false;

	}

	/**
	 * Build ajax data response.
	 *
	 * @return array  */
	public static function build_ajax_response() {
		$show_in_eu         = get_option( 'termageddon_usercentrics_show_in_eu', false ) ? true : false;
		$show_in_uk         = get_option( 'termageddon_usercentrics_show_in_uk', false ) ? true : false;
		$show_in_canada     = get_option( 'termageddon_usercentrics_show_in_canada', false ) ? true : false;
		$show_in_california = get_option( 'termageddon_usercentrics_show_in_california', false ) ? true : false;

		// Hide if all of the rules come back negative for specific locations.
		$located_in_eu         = self::is_located_in_eu();
		$located_in_uk         = self::is_located_in_uk();
		$located_in_canada     = self::is_located_in_canada();
		$located_in_california = self::is_located_in_california();

		$ip_address = self::get_processed_ip_address();

		// Lookup IP Address or pull from Cookie.
		list('city' => $city, 'state' => $state, 'country' => $country) = self::lookup_ip_address( $ip_address );

		// Output debug message to console.
		$result = array(
			'hide' => self::should_hide_due_to_location(),
		);

		if ( self::is_debug_mode_enabled() ) {
			$result['ipAddress']    = $ip_address;
			$result['city']         = ( $city ?? 'Unknown' );
			$result['state']        = ( $state ?? 'Unknown' );
			$result['country']      = ( $country ?? 'Unknown' );
			$result['inEU']         = $located_in_eu;
			$result['inUK']         = $located_in_uk;
			$result['inCanada']     = $located_in_canada;
			$result['inCalifornia'] = $located_in_california;
		}

		return $result;
	}

	/**
	 * The admin-ajax hook to handle lookups via ajax via AJAX to bypass cache.
	 * Expects `nonce` being passed in
	 *
	 * @return void  */
	public function geolocation_lookup_ajax() {
		header( 'Content-Type: application/json; charset=utf-8' );

		$result = function( bool $success, string $message = '', array $data = null ) {
			$result_array = array(
				'success' => $success,
			);

			if ( '' !== $message ) {
				$result_array['message'] = $message;
			}

			if ( null !== $data ) {
				$result_array['data'] = $data;
			}

			echo wp_json_encode( $result_array );
			wp_die();
		};

		// If nonce is not provided, or is invalid.
		if ( ! isset( $_REQUEST['nonce'] ) ) {
			$result( false, 'Invalid Request' );
		}
		if ( isset( $_REQUEST['nonce'] ) && ! wp_verify_nonce( sanitize_key( $_REQUEST['nonce'] ), $this->plugin_name . '_ajax_nonce' ) ) {
			$result( false, 'Unauthorized' );
		}

		// Check for Location Override.
		if ( isset( $_REQUEST['location'] ) ) {
			set_query_var( 'termageddon-usercentrics-debug', sanitize_text_field( wp_unslash( $_REQUEST['location'] ) ) );
		}

		$result( true, '', self::build_ajax_response() );

		$result( false, 'Unknown error has occurred' );

	}

}
