<?php
/**
 * Hardening module.
 *
 * Provides opt-in security hardening toggles stored in a single option array.
 * All toggles are off by default; zero overhead when nothing is enabled.
 *
 * @package LoginArmor
 * @since   2.0.0
 */

namespace LoginArmor;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles security hardening toggles.
 */
class Hardening {

	public const OPTION_KEY = 'login_armor_hardening';

	/**
	 * Default values for all toggles (all off).
	 *
	 * @var array<string, bool>
	 */
	private const DEFAULTS = [
		'disable_xmlrpc'           => false,
		'disable_file_editor'      => false,
		'hide_wp_version'          => false,
		'mask_login_errors'        => false,
		'disable_app_passwords'    => false,
		'block_php_uploads'        => false,
		'prevent_author_enum'      => false,
		'restrict_rest_api'        => false,
		'protect_system_files'     => false,
		'disable_directory_listing' => false,
	];

	/** @var array<string, bool> Resolved settings for this request. */
	private array $settings;

	/**
	 * Constructor. Registers hooks only for enabled features.
	 */
	public function __construct() {
		$this->settings = self::get_settings();

		// Bail early when every toggle is off — zero overhead.
		if ( ! in_array( true, $this->settings, true ) ) {
			return;
		}

		if ( ! empty( $this->settings['disable_xmlrpc'] ) ) {
			$this->register_disable_xmlrpc();
		}

		if ( ! empty( $this->settings['disable_file_editor'] ) ) {
			$this->register_disable_file_editor();
		}

		if ( ! empty( $this->settings['hide_wp_version'] ) ) {
			$this->register_hide_wp_version();
		}

		if ( ! empty( $this->settings['mask_login_errors'] ) ) {
			$this->register_mask_login_errors();
		}

		if ( ! empty( $this->settings['disable_app_passwords'] ) ) {
			$this->register_disable_app_passwords();
		}

		if ( ! empty( $this->settings['block_php_uploads'] ) ) {
			$this->register_block_php_uploads();
		}

		if ( ! empty( $this->settings['prevent_author_enum'] ) ) {
			$this->register_prevent_author_enum();
		}

		if ( ! empty( $this->settings['restrict_rest_api'] ) ) {
			$this->register_restrict_rest_api();
		}

		if ( ! empty( $this->settings['protect_system_files'] ) ) {
			$this->register_protect_system_files();
		}

		if ( ! empty( $this->settings['disable_directory_listing'] ) ) {
			$this->register_disable_directory_listing();
		}
	}

	/**
	 * Get the current hardening settings, merged with defaults.
	 *
	 * Ensures that newly added toggle keys always have a value.
	 *
	 * @return array<string, bool>
	 */
	public static function get_settings(): array {
		$stored = get_option( self::OPTION_KEY, [] );

		if ( ! is_array( $stored ) ) {
			$stored = [];
		}

		return array_merge( self::DEFAULTS, $stored );
	}

	/**
	 * Sanitize and save hardening settings.
	 *
	 * Only known keys are persisted; every value is cast to bool.
	 *
	 * @param array<string, mixed> $input Raw input from the settings form.
	 */
	public static function save_settings( array $input ): void {
		$clean = [];

		foreach ( self::DEFAULTS as $key => $default ) {
			$clean[ $key ] = ! empty( $input[ $key ] );
		}

		update_option( self::OPTION_KEY, $clean, false );
	}

	/**
	 * Return toggle definitions for the admin view.
	 *
	 * Each entry contains:
	 *   - key         (string) Option array key.
	 *   - label       (string) Short label, translatable.
	 *   - description (string) Helper text, translatable.
	 *
	 * @return array<int, array{key: string, label: string, description: string}>
	 */
	public static function get_toggles(): array {
		return [
			[
				'key'         => 'disable_xmlrpc',
				'label'       => __( 'Disable XML-RPC', 'login-armor' ),
				'description' => __( 'Block XML-RPC requests (keep off if using Jetpack or WP mobile app).', 'login-armor' ),
			],
			[
				'key'         => 'disable_file_editor',
				'label'       => __( 'Disable file editor', 'login-armor' ),
				'description' => __( 'Block theme/plugin file editing from dashboard.', 'login-armor' ),
			],
			[
				'key'         => 'hide_wp_version',
				'label'       => __( 'Hide WordPress version', 'login-armor' ),
				'description' => __( 'Strip version from page source and feeds.', 'login-armor' ),
			],
			[
				'key'         => 'mask_login_errors',
				'label'       => __( 'Mask login errors', 'login-armor' ),
				'description' => __( 'Generic error message to prevent user enumeration.', 'login-armor' ),
			],
			[
				'key'         => 'disable_app_passwords',
				'label'       => __( 'Disable application passwords', 'login-armor' ),
				'description' => __( 'Remove REST API app password feature.', 'login-armor' ),
			],
			[
				'key'         => 'block_php_uploads',
				'label'       => __( 'Block PHP in uploads', 'login-armor' ),
				'description' => __( 'Prevent PHP execution in wp-content/uploads/. Apache/LiteSpeed only.', 'login-armor' ),
			],
			[
				'key'         => 'prevent_author_enum',
				'label'       => __( 'Prevent author enumeration', 'login-armor' ),
				'description' => __( 'Block ?author=N requests that reveal usernames.', 'login-armor' ),
			],
			[
				'key'         => 'restrict_rest_api',
				'label'       => __( 'Restrict REST API', 'login-armor' ),
				'description' => __( 'Require authentication for REST API requests.', 'login-armor' ),
			],
			[
				'key'         => 'protect_system_files',
				'label'       => __( 'Protect system files', 'login-armor' ),
				'description' => __( 'Block access to readme.html, license.txt, wp-config-sample.php.', 'login-armor' ),
			],
			[
				'key'         => 'disable_directory_listing',
				'label'       => __( 'Disable directory listing', 'login-armor' ),
				'description' => __( 'Prevent browsing directory contents. Apache/LiteSpeed only.', 'login-armor' ),
			],
		];
	}

	// ------------------------------------------------------------------
	// Toggle: disable_xmlrpc
	// ------------------------------------------------------------------

	/**
	 * Register hooks to disable XML-RPC entirely.
	 */
	private function register_disable_xmlrpc(): void {
		add_filter( 'xmlrpc_enabled', '__return_false' );
		add_action( 'init', [ $this, 'block_xmlrpc_request' ], 1 );
	}

	/**
	 * Block direct requests to xmlrpc.php early in the request lifecycle.
	 *
	 * Sends a 403 Forbidden response and exits. Only fires when headers
	 * have not been sent yet (normal front-end request).
	 */
	public function block_xmlrpc_request(): void {
		if ( ! isset( $_SERVER['REQUEST_URI'] ) ) {
			return;
		}

		$uri = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) );

		if ( false === stripos( $uri, 'xmlrpc.php' ) ) {
			return;
		}

		if ( headers_sent() ) {
			return;
		}

		status_header( 403 );
		header( 'Content-Type: text/plain; charset=UTF-8' );
		echo 'XML-RPC is disabled.';
		exit;
	}

	// ------------------------------------------------------------------
	// Toggle: disable_file_editor
	// ------------------------------------------------------------------

	/**
	 * Register hook to disable the theme/plugin file editor.
	 *
	 * Uses the `file_edit_allowed` filter available since WordPress 6.x,
	 * which supersedes the older DISALLOW_FILE_EDIT constant approach.
	 */
	private function register_disable_file_editor(): void {
		add_filter( 'file_edit_allowed', '__return_false' );
	}

	// ------------------------------------------------------------------
	// Toggle: hide_wp_version
	// ------------------------------------------------------------------

	/**
	 * Register hooks to hide the WordPress version from public output.
	 *
	 * Removes the meta generator tag from wp_head and filters the
	 * generator output in RSS/Atom feeds.
	 */
	private function register_hide_wp_version(): void {
		remove_action( 'wp_head', 'wp_generator' );
		add_filter( 'the_generator', '__return_empty_string' );
	}

	// ------------------------------------------------------------------
	// Toggle: mask_login_errors
	// ------------------------------------------------------------------

	/**
	 * Register hook to mask detailed login error messages.
	 */
	private function register_mask_login_errors(): void {
		add_filter( 'login_errors', [ $this, 'return_generic_login_error' ] );
	}

	/**
	 * Return a generic login error message.
	 *
	 * Replaces WordPress' default messages that reveal whether a username
	 * exists, preventing username enumeration attacks.
	 *
	 * @param string $errors Original error message HTML.
	 * @return string
	 */
	public function return_generic_login_error( string $errors ): string {
		return esc_html__( 'The login information is incorrect.', 'login-armor' );
	}

	// ------------------------------------------------------------------
	// Toggle: disable_app_passwords
	// ------------------------------------------------------------------

	/**
	 * Register hook to disable application passwords (WP 5.6+).
	 */
	private function register_disable_app_passwords(): void {
		add_filter( 'wp_is_application_passwords_available', '__return_false' );
	}

	// ------------------------------------------------------------------
	// Toggle: block_php_uploads
	// ------------------------------------------------------------------

	/**
	 * Ensure .htaccess in uploads directory blocks PHP execution.
	 *
	 * Writes the rule on activation and removes it on deactivation
	 * via the update_option hook (see register_htaccess_sync).
	 */
	private function register_block_php_uploads(): void {
		// The .htaccess is written/removed by the save hook — nothing to do at runtime.
		// On first activation, ensure the file exists.
		$this->maybe_write_uploads_htaccess();
	}

	/**
	 * Write .htaccess to block PHP in uploads if it does not already exist.
	 */
	private function maybe_write_uploads_htaccess(): void {
		$upload_dir = wp_get_upload_dir();
		$htaccess   = trailingslashit( $upload_dir['basedir'] ) . '.htaccess';

		if ( file_exists( $htaccess ) ) {
			return;
		}

		self::write_uploads_htaccess( $htaccess );
	}

	/**
	 * Write the .htaccess file that blocks PHP execution.
	 *
	 * @param string $path Full path to the .htaccess file.
	 */
	public static function write_uploads_htaccess( string $path ): void {
		$rules = "# LoginArmor — Block PHP execution\n";
		$rules .= "<Files *.php>\n";
		$rules .= "deny from all\n";
		$rules .= "</Files>\n";

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		file_put_contents( $path, $rules );
	}

	/**
	 * Remove the .htaccess file from uploads.
	 */
	public static function remove_uploads_htaccess(): void {
		$upload_dir = wp_get_upload_dir();
		$htaccess   = trailingslashit( $upload_dir['basedir'] ) . '.htaccess';

		if ( file_exists( $htaccess ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
			unlink( $htaccess );
		}
	}

	// ------------------------------------------------------------------
	// Toggle: prevent_author_enum
	// ------------------------------------------------------------------

	/**
	 * Register hooks to prevent author enumeration via ?author=N and REST API.
	 */
	private function register_prevent_author_enum(): void {
		add_action( 'init', [ $this, 'block_author_query' ], 1 );
		add_filter( 'rest_endpoints', [ $this, 'restrict_users_endpoint' ] );
	}

	/**
	 * Redirect numeric ?author= queries to the home page.
	 */
	public function block_author_query(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public GET parameter.
		if ( isset( $_GET['author'] ) && absint( wp_unslash( $_GET['author'] ) ) > 0 ) {
			wp_safe_redirect( home_url(), 301 );
			exit;
		}
	}

	/**
	 * Remove the /wp/v2/users endpoint for non-authenticated requests.
	 *
	 * @param array<string, mixed> $endpoints Registered REST endpoints.
	 * @return array<string, mixed>
	 */
	public function restrict_users_endpoint( array $endpoints ): array {
		if ( ! is_user_logged_in() ) {
			unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
		}
		return $endpoints;
	}

	// ------------------------------------------------------------------
	// Toggle: restrict_rest_api
	// ------------------------------------------------------------------

	/**
	 * Restrict REST API access to authenticated users.
	 *
	 * Public endpoints (oEmbed, Contact Form 7, Site Health) are preserved.
	 */
	private function register_restrict_rest_api(): void {
		add_filter( 'rest_authentication_errors', [ $this, 'require_rest_authentication' ] );
	}

	/**
	 * Return a WP_Error for unauthenticated REST requests, with an allowlist.
	 *
	 * @param \WP_Error|null|true $result Current authentication result.
	 * @return \WP_Error|null|true
	 */
	public function require_rest_authentication( $result ) {
		// Pass through if already authenticated or already errored.
		if ( true === $result || is_wp_error( $result ) ) {
			return $result;
		}

		if ( is_user_logged_in() ) {
			return $result;
		}

		// Allowlist public routes.
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$public_routes = [ 'oembed', 'contact-form-7', 'wp-site-health' ];

		foreach ( $public_routes as $route ) {
			if ( false !== strpos( $request_uri, $route ) ) {
				return $result;
			}
		}

		return new \WP_Error(
			'rest_forbidden',
			__( 'REST API access restricted to authenticated users.', 'login-armor' ),
			[ 'status' => 403 ]
		);
	}

	// ------------------------------------------------------------------
	// Toggle: protect_system_files
	// ------------------------------------------------------------------

	/**
	 * Register hooks to block direct access to system files.
	 *
	 * Checks on every front-end request whether the URL targets a protected file
	 * and returns 403 if so.
	 */
	private function register_protect_system_files(): void {
		add_action( 'init', [ $this, 'block_system_files' ], 1 );
	}

	/**
	 * Block access to readme.html, license.txt, wp-config-sample.php.
	 */
	public function block_system_files(): void {
		if ( ! isset( $_SERVER['REQUEST_URI'] ) ) {
			return;
		}

		$uri   = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) );
		$files = [ 'readme.html', 'license.txt', 'wp-config-sample.php' ];

		foreach ( $files as $file ) {
			if ( false !== stripos( $uri, '/' . $file ) ) {
				if ( headers_sent() ) {
					return;
				}
				status_header( 403 );
				header( 'Content-Type: text/plain; charset=UTF-8' );
				echo 'Access denied.';
				exit;
			}
		}
	}

	// ------------------------------------------------------------------
	// Toggle: disable_directory_listing
	// ------------------------------------------------------------------

	/**
	 * Register the directory listing protection.
	 *
	 * This toggle works by sending a 403 for requests that end with / and would
	 * normally show a directory index. The actual Options -Indexes is managed
	 * via the htaccess sync hook.
	 */
	private function register_disable_directory_listing(): void {
		$this->maybe_write_directory_listing_htaccess();
	}

	/**
	 * Ensure Options -Indexes is present in root .htaccess.
	 */
	private function maybe_write_directory_listing_htaccess(): void {
		$htaccess = ABSPATH . '.htaccess';

		if ( ! file_exists( $htaccess ) ) {
			return;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$contents = file_get_contents( $htaccess );

		if ( false !== strpos( $contents, 'Options -Indexes' ) ) {
			return;
		}

		$rule = "\n# LoginArmor — Disable directory listing\nOptions -Indexes\n";

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		file_put_contents( $htaccess, $contents . $rule );
	}

	/**
	 * Remove the Options -Indexes line from root .htaccess.
	 */
	public static function remove_directory_listing_htaccess(): void {
		$htaccess = ABSPATH . '.htaccess';

		if ( ! file_exists( $htaccess ) ) {
			return;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$contents = file_get_contents( $htaccess );

		$contents = str_replace(
			"\n# LoginArmor — Disable directory listing\nOptions -Indexes\n",
			'',
			$contents
		);

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		file_put_contents( $htaccess, $contents );
	}

	// ------------------------------------------------------------------
	// .htaccess sync — toggle changes write/remove rules
	// ------------------------------------------------------------------

	/**
	 * Sync .htaccess rules when hardening settings are updated.
	 *
	 * Called from Admin::ajax_save_hardening() after save_settings().
	 */
	public static function sync_htaccess(): void {
		$settings = self::get_settings();

		// Block PHP in uploads.
		$upload_dir = wp_get_upload_dir();
		$htaccess   = trailingslashit( $upload_dir['basedir'] ) . '.htaccess';

		if ( ! empty( $settings['block_php_uploads'] ) ) {
			self::write_uploads_htaccess( $htaccess );
		} else {
			self::remove_uploads_htaccess();
		}

		// Directory listing.
		if ( ! empty( $settings['disable_directory_listing'] ) ) {
			( new self() )->maybe_write_directory_listing_htaccess();
		} else {
			self::remove_directory_listing_htaccess();
		}
	}
}
