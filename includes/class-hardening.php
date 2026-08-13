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

use LoginArmor\Hardening\Honeypot;
use LoginArmor\Hardening\UsernameBlacklist;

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
	 * Admin-defined REST namespaces that stay public when `restrict_rest_api` is on.
	 *
	 * Stored outside OPTION_KEY (which only ever holds booleans), like the
	 * reserved-usernames blacklist.
	 *
	 * @since 2.5.1
	 */
	public const OPTION_REST_NAMESPACES = 'login_armor_hardening_rest_namespaces';

	/**
	 * REST namespaces kept public out of the box, whatever the admin types.
	 *
	 * @since 2.5.1
	 *
	 * @var string[]
	 */
	public const DEFAULT_REST_NAMESPACES = [ 'oembed/', 'contact-form-7/', 'wp-site-health/' ];

	/** @var int Upper bound on stored namespaces - a guard against a pasted file. */
	private const MAX_REST_NAMESPACES = 50;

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
		'obfuscate_author_slugs'   => false,
		'restrict_rest_api'        => false,
		'protect_system_files'     => false,
		'disable_directory_listing' => false,
		'block_reserved_usernames' => false,
		'login_honeypot'           => false,
		'disable_pingbacks'        => false,
		'alert_admin_creation'     => false,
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

		if ( ! empty( $this->settings['obfuscate_author_slugs'] ) ) {
			$this->register_obfuscate_author_slugs();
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

		if ( ! empty( $this->settings['block_reserved_usernames'] ) ) {
			UsernameBlacklist::register();
		}

		if ( ! empty( $this->settings['login_honeypot'] ) ) {
			Honeypot::register();
		}

		if ( ! empty( $this->settings['disable_pingbacks'] ) ) {
			$this->register_disable_pingbacks();
		}

		if ( ! empty( $this->settings['alert_admin_creation'] ) ) {
			$this->register_alert_admin_creation();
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
				'key'         => 'obfuscate_author_slugs',
				'label'       => __( 'Obfuscate author slugs', 'login-armor' ),
				'description' => __( 'Replace /author/username/ with an opaque token that cannot be reversed to a login.', 'login-armor' ),
			],
			[
				'key'         => 'restrict_rest_api',
				'label'       => __( 'Restrict REST API', 'login-armor' ),
				'description' => __( 'Require authentication for REST API requests.', 'login-armor' ),
			],
			[
				'key'         => 'block_reserved_usernames',
				'label'       => __( 'Block reserved usernames', 'login-armor' ),
				'description' => __( 'Reject login and registration attempts for admin, root, test, and other well-known usernames.', 'login-armor' ),
			],
			[
				'key'         => 'login_honeypot',
				'label'       => __( 'Anti-bot honeypot', 'login-armor' ),
				'description' => __( 'Invisible trap on login, register, and lost-password forms. Bots that auto-fill every field are banned for 24 hours.', 'login-armor' ),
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
			[
				'key'         => 'disable_pingbacks',
				'label'       => __( 'Disable pingbacks', 'login-armor' ),
				'description' => __( 'Neutralize XML-RPC pingbacks (a DDoS amplification vector) and remove the X-Pingback header, even if XML-RPC stays on for other uses.', 'login-armor' ),
			],
			[
				'key'         => 'alert_admin_creation',
				'label'       => __( 'Alert on new administrator', 'login-armor' ),
				'description' => __( 'Log an activity entry and fire a notification whenever an account is created with, or promoted to, the administrator role — a common sign of compromise.', 'login-armor' ),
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
		\LoginArmor\LoginArmor::flush_response_and_exit( 'XML-RPC is disabled.' );
	}

	// ------------------------------------------------------------------
	// Toggle: disable_file_editor
	// ------------------------------------------------------------------

	/**
	 * Disable the theme/plugin file editor.
	 *
	 * Defines DISALLOW_FILE_EDIT (the WordPress native mechanism) AND
	 * filters map_meta_cap() to force-deny edit_themes, edit_plugins,
	 * and edit_files. The filter is the deterministic path: it works
	 * even if the constant gets defined too late (cached bytecode,
	 * mu-plugins already defined it, etc.) or if another plugin
	 * short-circuits the capability resolution before the core check
	 * at wp-includes/capabilities.php:609. Belt-and-suspenders.
	 */
	private function register_disable_file_editor(): void {
		if ( ! defined( 'DISALLOW_FILE_EDIT' ) ) {
			define( 'DISALLOW_FILE_EDIT', true );
		}
		add_filter( 'map_meta_cap', [ $this, 'deny_file_editor_caps' ], 10, 2 );
	}

	/**
	 * Force-deny the edit_themes / edit_plugins / edit_files capabilities.
	 *
	 * @param array<int,string> $caps Required primitive capabilities.
	 * @param string            $cap  Capability being checked.
	 * @return array<int,string>
	 */
	public function deny_file_editor_caps( $caps = array(), $cap = '' ) {
		// Untyped defensively: `map_meta_cap` runs on every capability check
		// and third-party callers must never be able to fatal it.
		if ( 'edit_themes' === $cap || 'edit_plugins' === $cap || 'edit_files' === $cap ) {
			return [ 'do_not_allow' ];
		}
		return $caps;
	}

	// ------------------------------------------------------------------
	// Toggle: hide_wp_version
	// ------------------------------------------------------------------

	/**
	 * Register hooks to hide the WordPress version from public output.
	 *
	 * Removes the meta generator tag from wp_head, filters the generator
	 * output in RSS/Atom feeds, and strips the `?ver=X.Y.Z` query argument
	 * from `<script src="…">` and `<link rel="stylesheet" href="…">` URLs
	 * so the WP version cannot be inferred from asset URLs either.
	 */
	private function register_hide_wp_version(): void {
		remove_action( 'wp_head', 'wp_generator' );
		add_filter( 'the_generator', '__return_empty_string' );
		add_filter( 'script_loader_src', [ $this, 'strip_version_query_arg' ], 9999 );
		add_filter( 'style_loader_src', [ $this, 'strip_version_query_arg' ], 9999 );
		// WP 6.5+ ES module imports go through their own filter rather than
		// `script_loader_src`. Block the leak there too.
		add_filter( 'script_module_loader_src', [ $this, 'strip_version_query_arg' ], 9999 );
	}

	/**
	 * Drop the `ver` query arg from an enqueued asset URL.
	 *
	 * @param string $src Asset URL as composed by WP_Scripts / WP_Styles.
	 * @return string
	 */
	public function strip_version_query_arg( $src = '' ) {
		if ( ! is_scalar( $src ) ) {
			return $src; // Pass through non-scalar values from third-party filters untouched.
		}
		$src = (string) $src;
		if ( '' === $src || false === strpos( $src, 'ver=' ) ) {
			return $src;
		}

		// V2.1.3 hotfix: never strip ?ver= from LoginArmor's own assets.
		// Server-side static caches (LiteSpeed LSADC on o2switch PowerBoost,
		// Cloudflare, hosting CDNs) key on the canonical URL; without
		// ?ver=hash on our files, a stale cache entry keeps serving the
		// previous admin.css / admin.js for up to a year (cache-control
		// max-age=31557600 from default Apache ExpiresByType). The version-
		// disclosure risk this filter targets is for WP core + 3rd-party
		// plugins; we control LoginArmor releases and NEED cache-busting
		// when shipping fixes (otherwise users sit on stale CSS post-update).
		if ( false !== strpos( $src, '/plugins/login-armor/' ) ) {
			return $src;
		}

		return remove_query_arg( 'ver', $src );
	}

	// ------------------------------------------------------------------
	// Toggle: mask_login_errors
	// ------------------------------------------------------------------

	/**
	 * Register hook to mask detailed login error messages.
	 */
	private function register_mask_login_errors(): void {
		// Priority 9999 = last writer wins. LimitLogin's filter_login_errors
		// short-circuits on this same option to keep mask + remaining-attempt
		// hint mutually exclusive (audit S-9).
		add_filter( 'login_errors', [ $this, 'return_generic_login_error' ], 9999 );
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
	public function return_generic_login_error( $errors = '' ): string {
		// Param untyped defensively (third-party `login_errors` filters may
		// pass non-strings); the return value is always rebuilt here.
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
	 * Wraps the rules in `# BEGIN/END LoginArmor` markers so the toggle-off
	 * path (`remove_uploads_htaccess`) can strip just our block instead of
	 * deleting the whole file — important on sites where the uploads
	 * directory already had admin-authored rules (hotlink protection,
	 * mime restrictions, etc.).
	 *
	 * Atomic write: render to a temp file in the same directory, then rename
	 * onto the final path. A failed write surfaces an admin notice instead of
	 * silently leaving the toggle UI out of sync with the on-disk state.
	 *
	 * @param string $path Full path to the .htaccess file.
	 * @return bool True on success.
	 */
	public static function write_uploads_htaccess( string $path ): bool {
		$rules  = "# BEGIN LoginArmor — Block PHP execution\n";
		$rules .= "<Files *.php>\n";
		$rules .= "deny from all\n";
		$rules .= "</Files>\n";
		$rules .= "# END LoginArmor — Block PHP execution\n";

		$tmp = $path . '.tmp-' . wp_generate_password( 8, false );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		$bytes = @file_put_contents( $tmp, $rules, LOCK_EX );
		if ( false === $bytes ) {
			set_transient( 'login_armor_htaccess_write_failed', $path, MINUTE_IN_SECONDS * 5 );
			return false;
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename
		if ( ! @rename( $tmp, $path ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
			@unlink( $tmp );
			set_transient( 'login_armor_htaccess_write_failed', $path, MINUTE_IN_SECONDS * 5 );
			return false;
		}
		return true;
	}

	/**
	 * Remove LoginArmor's PHP-block rules from uploads/.htaccess.
	 *
	 * Strips only the LoginArmor BEGIN/END block (or the legacy single-line
	 * marker written by v2.0.4 and earlier) so admin-authored rules are
	 * preserved. If the file becomes empty after stripping, it is removed
	 * altogether to keep the directory tidy.
	 *
	 * Mirrors the safe-strip pattern already used by
	 * `remove_directory_listing_htaccess()`.
	 */
	public static function remove_uploads_htaccess(): void {
		$upload_dir = wp_get_upload_dir();
		$htaccess   = trailingslashit( $upload_dir['basedir'] ) . '.htaccess';

		if ( ! file_exists( $htaccess ) ) {
			return;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$contents = (string) @file_get_contents( $htaccess );
		if ( '' === $contents ) {
			return;
		}

		// Strip the modern BEGIN/END block.
		$cleaned = preg_replace(
			'/\n?# BEGIN LoginArmor — Block PHP execution.*?# END LoginArmor — Block PHP execution\n?/s',
			'',
			$contents
		);
		// Legacy block written before BEGIN/END markers existed (v2.0.4 and earlier).
		$cleaned = str_replace(
			"# LoginArmor — Block PHP execution\n<Files *.php>\ndeny from all\n</Files>\n",
			'',
			(string) $cleaned
		);

		if ( $cleaned === $contents ) {
			return;
		}

		// File is now empty (or just whitespace) → remove it; otherwise
		// rewrite atomically so admin rules are preserved.
		if ( '' === trim( (string) $cleaned ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
			@unlink( $htaccess );
			return;
		}

		$tmp = $htaccess . '.tmp-' . wp_generate_password( 8, false );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		$bytes = @file_put_contents( $tmp, $cleaned, LOCK_EX );
		if ( false === $bytes ) {
			set_transient( 'login_armor_htaccess_write_failed', $htaccess, MINUTE_IN_SECONDS * 5 );
			return;
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename
		if ( ! @rename( $tmp, $htaccess ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
			@unlink( $tmp );
			set_transient( 'login_armor_htaccess_write_failed', $htaccess, MINUTE_IN_SECONDS * 5 );
		}
	}

	// ------------------------------------------------------------------
	// Toggle: prevent_author_enum
	// ------------------------------------------------------------------

	/**
	 * Register hooks to prevent author enumeration via ?author=N and REST API.
	 *
	 * Scope expanded in 2.0.5: removing only the `/wp/v2/users` endpoint left
	 * three sibling leaks unaddressed — `/wp/v2/posts?_embed=1` carries
	 * `_embedded.author[].name`, the `/oembed/` family returns `author_name`
	 * and `author_url`, and `wp-sitemap-users-N.xml` enumerates every
	 * publishing account by login. All four surfaces are now gated together
	 * when an admin enables this toggle.
	 */
	private function register_prevent_author_enum(): void {
		add_action( 'init', [ $this, 'block_author_query' ], 1 );
		add_filter( 'rest_endpoints', [ $this, 'restrict_users_endpoint' ] );

		// oEmbed: drop author_name and author_url from JSON responses for unauthenticated callers.
		add_filter( 'oembed_response_data', [ $this, 'scrub_oembed_user_info' ], 99, 1 );

		// Sitemap: skip the user provider so wp-sitemap-users-N.xml returns 404 to anonymous bots.
		add_filter( 'wp_sitemaps_add_provider', [ $this, 'disable_user_sitemap_provider' ], 10, 2 );

		// REST: scrub username-equivalent fields when a `_embed` request fans out to /wp/v2/users.
		add_filter( 'rest_prepare_user', [ $this, 'scrub_rest_user_for_anon' ], 99, 1 );
	}

	/**
	 * Redirect numeric ?author= queries to the home page.
	 *
	 * Skipped in wp-admin for logged-in users with `edit_posts` so that the
	 * core author filter on edit.php (Posts/Pages list "All / Mine / <author>")
	 * keeps working. The frontend enumeration vector remains blocked.
	 */
	public function block_author_query(): void {
		if ( is_admin() && current_user_can( 'edit_posts' ) ) {
			return;
		}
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
	public function restrict_users_endpoint( $endpoints = array() ) {
		if ( ! is_array( $endpoints ) ) {
			return $endpoints; // Untyped defensively: pass through unexpected values.
		}
		if ( ! is_user_logged_in() ) {
			unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
		}
		return $endpoints;
	}

	/**
	 * Replace identifying author fields in oEmbed JSON with neutral values.
	 *
	 * The `author_name` field is the user's display name (often equal to the
	 * user_login), and `author_url` resolves to `/author/<nicename>/` which
	 * is the same enumeration vector as `?author=N`. Replacing them with a
	 * single bland string `Site` and the home URL keeps the JSON well-formed
	 * for clients that consume it (including most rich-link previews) while
	 * eliminating the leak.
	 *
	 * @param array<string, mixed> $data Raw oEmbed response.
	 * @return array<string, mixed>
	 */
	public function scrub_oembed_user_info( $data = array() ) {
		if ( ! is_array( $data ) ) {
			return $data; // Untyped defensively: pass through unexpected values.
		}
		if ( is_user_logged_in() ) {
			return $data;
		}
		if ( isset( $data['author_name'] ) ) {
			$data['author_name'] = (string) get_bloginfo( 'name' );
		}
		if ( isset( $data['author_url'] ) ) {
			$data['author_url'] = home_url( '/' );
		}
		return $data;
	}

	/**
	 * Remove the `users` provider from the sitemap so
	 * /wp-sitemap-users-1.xml returns 404 to anonymous probes.
	 *
	 * @param object|false $provider Sitemap provider instance.
	 * @param string       $name     Provider slug.
	 * @return object|false
	 */
	public function disable_user_sitemap_provider( $provider = false, $name = '' ) {
		if ( 'users' === $name ) {
			return false;
		}
		return $provider;
	}

	/**
	 * Strip identifying fields when the REST users endpoint is reached
	 * via `_embed` fan-out. Logged-in users keep the full response;
	 * anonymous callers see only the integer id.
	 *
	 * @param mixed $response WP_REST_Response from rest_prepare_user.
	 * @return mixed
	 */
	public function scrub_rest_user_for_anon( $response = null ) {
		if ( is_user_logged_in() ) {
			return $response;
		}
		if ( ! $response instanceof \WP_REST_Response ) {
			return $response;
		}
		$data = $response->get_data();
		if ( ! is_array( $data ) ) {
			return $response;
		}
		// Keep only id + a neutral name; drop everything that could
		// be reversed to a user_login.
		$scrubbed = [];
		if ( isset( $data['id'] ) ) {
			$scrubbed['id'] = (int) $data['id'];
		}
		$scrubbed['name'] = (string) get_bloginfo( 'name' );
		$response->set_data( $scrubbed );
		return $response;
	}

	// ------------------------------------------------------------------
	// Toggle: obfuscate_author_slugs
	// ------------------------------------------------------------------

	/** @var string Prefix for obfuscated author slugs (also used to detect them on incoming queries). */
	public const AUTHOR_SLUG_PREFIX = 'u-';

	/** @var string User meta key storing the cached obfuscated slug. */
	public const AUTHOR_SLUG_META_KEY = 'login_armor_author_slug';

	/**
	 * Register filters that rewrite author URLs and resolve obfuscated slugs.
	 *
	 * - `author_link` replaces the user_nicename segment with an HMAC-derived token.
	 * - `request` maps an incoming obfuscated `author_name` back to the real user.
	 * - `rest_prepare_user` scrubs `slug` so the REST API never leaks user_nicename
	 *   (defense-in-depth alongside the `restrict_rest_api` toggle).
	 */
	private function register_obfuscate_author_slugs(): void {
		add_filter( 'author_link', [ $this, 'filter_author_link' ], 10, 2 );
		add_filter( 'request', [ $this, 'filter_author_request' ] );
		add_filter( 'rest_prepare_user', [ $this, 'filter_rest_prepare_user' ], 10, 2 );
	}

	/**
	 * Compute the obfuscated slug for a user.
	 *
	 * The slug is derived with `wp_hash()` (HMAC-MD5 keyed by WP's NONCE
	 * constants) so it is deterministic on a given site but cannot be
	 * predicted without access to the site's secret keys. The result is
	 * cached in user_meta on first use to avoid recomputing and to allow
	 * fast reverse lookup via a meta_value query.
	 *
	 * @param int $user_id WordPress user ID.
	 * @return string Obfuscated slug (e.g. "u-a1b2c3d4e5f6"), or an empty string on invalid input.
	 */
	public static function get_author_slug( int $user_id ): string {
		if ( $user_id <= 0 ) {
			return '';
		}

		$cached = (string) get_user_meta( $user_id, self::AUTHOR_SLUG_META_KEY, true );
		if ( '' !== $cached ) {
			return $cached;
		}

		$token = substr( wp_hash( 'la_author_slug|' . $user_id, 'nonce' ), 0, 12 );
		$slug  = self::AUTHOR_SLUG_PREFIX . $token;

		update_user_meta( $user_id, self::AUTHOR_SLUG_META_KEY, $slug );

		return $slug;
	}

	/**
	 * Reverse-lookup an obfuscated slug to its user_id via user_meta.
	 *
	 * @param string $slug Obfuscated slug including prefix.
	 * @return int User ID, or 0 if not found.
	 */
	public static function resolve_author_slug( string $slug ): int {
		if ( '' === $slug || ! str_starts_with( $slug, self::AUTHOR_SLUG_PREFIX ) ) {
			return 0;
		}

		$users = get_users(
			[
				'meta_key'    => self::AUTHOR_SLUG_META_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'  => $slug, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'number'      => 1,
				'fields'      => 'ID',
				'count_total' => false,
			]
		);

		if ( empty( $users ) ) {
			return 0;
		}

		return (int) $users[0];
	}

	/**
	 * Replace the user_nicename segment in an author URL with the obfuscated slug.
	 *
	 * Uses a scoped regex (`/author/<nicename>(/|$)`) so the substitution can
	 * only hit the author permalink segment — never arbitrary occurrences of
	 * the nicename elsewhere in the URL.
	 *
	 * @param string $link      The original author URL.
	 * @param int    $author_id The author's user ID.
	 * @return string
	 */
	public function filter_author_link( $link = '', $author_id = 0 ) {
		if ( ! is_string( $link ) ) {
			return $link; // Untyped defensively: pass through unexpected values.
		}
		$author_id = (int) $author_id;
		$slug      = self::get_author_slug( $author_id );
		if ( '' === $slug ) {
			return $link;
		}

		$user = get_userdata( $author_id );
		if ( ! $user || '' === (string) $user->user_nicename ) {
			return $link;
		}

		$pattern = '#/author/' . preg_quote( (string) $user->user_nicename, '#' ) . '(/|$)#';
		$result  = preg_replace( $pattern, '/author/' . $slug . '$1', $link, 1 );

		return null === $result ? $link : $result;
	}

	/**
	 * Resolve an incoming obfuscated author_name back to a real user_id.
	 *
	 * Swaps the `author_name` query var for `author` (numeric) so the query
	 * hits the correct user. Requests with a non-matching slug fall through
	 * unchanged, producing a 404 — never a disclosure of valid user_logins.
	 *
	 * @param array<string, mixed> $query_vars Parsed query vars.
	 * @return array<string, mixed>
	 */
	public function filter_author_request( $query_vars = array() ) {
		if ( ! is_array( $query_vars ) ) {
			return $query_vars; // Untyped defensively: pass through unexpected values.
		}
		if ( empty( $query_vars['author_name'] ) || ! is_string( $query_vars['author_name'] ) ) {
			return $query_vars;
		}

		$name = $query_vars['author_name'];
		if ( ! str_starts_with( $name, self::AUTHOR_SLUG_PREFIX ) ) {
			return $query_vars;
		}

		$user_id = self::resolve_author_slug( $name );
		if ( $user_id > 0 ) {
			unset( $query_vars['author_name'] );
			$query_vars['author'] = $user_id;
		}

		return $query_vars;
	}

	/**
	 * Remove `slug` (user_nicename) from REST user responses for unauthenticated users.
	 *
	 * @param \WP_REST_Response $response The outgoing response.
	 * @param \WP_User          $user     The user being prepared.
	 * @return \WP_REST_Response
	 */
	public function filter_rest_prepare_user( $response = null, $user = null ) {
		if ( is_user_logged_in() ) {
			return $response;
		}

		if ( ! $response instanceof \WP_REST_Response ) {
			return $response;
		}

		$data = $response->get_data();
		if ( is_array( $data ) && isset( $data['slug'] ) ) {
			unset( $data['slug'] );
			$response->set_data( $data );
		}

		return $response;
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
	 * Normalize a raw textarea of REST namespaces into the internal form.
	 *
	 * Users type what they see, so accept `seopress/v1`, `/wp-json/seopress/v1/`
	 * or `wp-json/seopress/v1` and store the single canonical form `seopress/v1/`.
	 * The trailing slash is mandatory: matching is a prefix comparison, so a bare
	 * `seopress/v1` would also open `seopress/v1000/`.
	 *
	 * @since 2.5.1
	 *
	 * @param string $raw Raw textarea content, one namespace per line.
	 * @return array<int, string> Normalized namespaces, deduplicated and capped.
	 */
	public static function normalize_rest_namespaces( string $raw ): array {
		$lines = preg_split( '/[\r\n,]+/', $raw );
		if ( ! is_array( $lines ) ) {
			return [];
		}

		$clean = [];
		foreach ( $lines as $line ) {
			$entry = strtolower( trim( (string) $line ) );
			if ( '' === $entry ) {
				continue;
			}

			// Strip a pasted full REST URL or a leading /wp-json/ prefix.
			$parsed = wp_parse_url( $entry, PHP_URL_PATH );
			if ( is_string( $parsed ) && '' !== $parsed ) {
				$entry = $parsed;
			}
			$entry       = trim( $entry, '/' );
			$rest_prefix = trim( (string) rest_get_url_prefix(), '/' );
			if ( '' !== $rest_prefix && 0 === strpos( $entry, $rest_prefix . '/' ) ) {
				$entry = substr( $entry, strlen( $rest_prefix ) + 1 );
			}

			// Keep only characters a REST namespace can legitimately contain. The
			// dot matters: core ships `oembed/1.0`, and dropping it would turn a
			// correct entry into a silently inert `oembed/10`.
			$entry = preg_replace( '#[^a-z0-9_.\-/]#', '', (string) $entry );
			$entry = trim( (string) $entry, '/' );
			if ( '' === $entry || false !== strpos( $entry, '..' ) ) {
				continue;
			}

			// A REST namespace is always vendor + version (`wp/v2`, `oembed/1.0`,
			// `seopress/v1`). Refusing a single segment is what stops a half-typed
			// `wp` from being auto-saved as `wp/`, which would open every core
			// route to anonymous callers.
			if ( substr_count( $entry, '/' ) < 1 ) {
				continue;
			}

			$clean[] = $entry . '/';
		}

		return array_slice( array_values( array_unique( $clean ) ), 0, self::MAX_REST_NAMESPACES );
	}

	/**
	 * The admin-defined REST namespaces allowed without authentication.
	 *
	 * @since 2.5.1
	 *
	 * @return array<int, string>
	 */
	public static function get_rest_namespaces(): array {
		$stored = get_option( self::OPTION_REST_NAMESPACES, [] );

		return is_array( $stored ) ? array_values( array_filter( $stored, 'is_string' ) ) : [];
	}

	/**
	 * The entries that reopen WordPress core routes to anonymous callers.
	 *
	 * Anything under the `wp/` namespace is core content and accounts, which is
	 * exactly what this toggle exists to close. Computed server-side so the UI
	 * warning cannot drift from what the gate actually allows.
	 *
	 * @since 2.5.1
	 *
	 * @param array<int, string>|null $list Namespaces to inspect; stored ones when null.
	 * @return array<int, string> The risky entries, without their trailing slash.
	 */
	public static function risky_rest_namespaces( ?array $list = null ): array {
		$list   = null === $list ? self::get_rest_namespaces() : $list;
		$risky  = [];

		foreach ( $list as $namespace ) {
			if ( ! is_string( $namespace ) ) {
				continue;
			}
			if ( 0 === strpos( $namespace, 'wp/' ) ) {
				$risky[] = rtrim( $namespace, '/' );
			}
		}

		return $risky;
	}

	/**
	 * The stored namespaces rendered back into textarea form.
	 *
	 * The trailing slash is an implementation detail of the prefix match, so it is
	 * hidden from the field the admin reads and edits.
	 *
	 * @since 2.5.1
	 */
	public static function get_rest_namespaces_textarea(): string {
		$lines = [];
		foreach ( self::get_rest_namespaces() as $namespace ) {
			$lines[] = rtrim( $namespace, '/' );
		}

		return implode( "\n", $lines );
	}

	/**
	 * Return a WP_Error for unauthenticated REST requests, with an allowlist.
	 *
	 * @param \WP_Error|null|true $result Current authentication result.
	 * @return \WP_Error|null|true
	 */
	public function require_rest_authentication( $result = null ) {
		// Pass through if already authenticated or already errored.
		if ( true === $result || is_wp_error( $result ) ) {
			return $result;
		}

		if ( is_user_logged_in() ) {
			return $result;
		}

		// Allowlist public routes by namespace prefix on the parsed REST path,
		// so a payload like `?oembed=trick` cannot bypass the gate.
		//
		// Plain-permalinks support (V2.1.16): when permalink_structure is empty,
		// WordPress routes REST requests via `?rest_route=/<ns>/<route>` instead
		// of the `/wp-json/<ns>/<route>` rewrite. The old single-source detection
		// missed those entirely, so legitimate oEmbed/CF7/Site-Health calls
		// always returned 403. Resolve $route from both sources, with rest_route
		// taking precedence when present.
		$route = '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing inspection, not form processing.
		if ( isset( $_GET['rest_route'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- same rationale.
			$route = ltrim( sanitize_text_field( wp_unslash( (string) $_GET['rest_route'] ) ), '/' );
		} else {
			$rest_prefix = trailingslashit( rest_get_url_prefix() ); // 'wp-json/'.
			$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
			$path        = (string) wp_parse_url( $request_uri, PHP_URL_PATH );
			$pos         = strpos( $path, $rest_prefix );
			if ( false !== $pos ) {
				$route = ltrim( substr( $path, $pos + strlen( $rest_prefix ) ), '/' );
			}
		}

		if ( '' !== $route ) {
			/**
			 * Filter the list of REST API namespaces allowed for unauthenticated access.
			 *
			 * The list passed in is the built-in set (oembed/, contact-form-7/,
			 * wp-site-health/) plus whatever the admin entered in the Hardening
			 * section. Since 2.5.1 that field covers the common case, so this filter
			 * is only needed to compute the list dynamically or to remove an entry.
			 *
			 * Example:
			 *     add_filter( 'login_armor_rest_public_namespaces', function ( $list ) {
			 *         $list[] = 'wpforms/';
			 *         return $list;
			 *     } );
			 *
			 * @since 2.1.1
			 *
			 * @param array<int,string> $public_namespaces Namespaces (with trailing slash) allowed without auth.
			 */
			$public_namespaces = apply_filters(
				'login_armor_rest_public_namespaces',
				array_values(
					array_unique(
						array_merge( self::DEFAULT_REST_NAMESPACES, self::get_rest_namespaces() )
					)
				)
			);
			if ( is_array( $public_namespaces ) ) {
				foreach ( $public_namespaces as $namespace ) {
					if ( ! is_string( $namespace ) || '' === $namespace ) {
						continue;
					}
					if ( 0 === strpos( $route, $namespace ) ) {
						return $result;
					}
				}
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
				\LoginArmor\LoginArmor::flush_response_and_exit( 'Access denied.' );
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
	 *
	 * Atomic write via temp + rename so a failed flush does not leave the
	 * site .htaccess truncated.
	 */
	private function maybe_write_directory_listing_htaccess(): void {
		$htaccess = ABSPATH . '.htaccess';

		if ( ! file_exists( $htaccess ) ) {
			return;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$contents = (string) @file_get_contents( $htaccess );
		if ( '' === $contents ) {
			return;
		}

		if ( false !== strpos( $contents, 'Options -Indexes' ) ) {
			return;
		}

		$rule = "\n# BEGIN LoginArmor — Disable directory listing\nOptions -Indexes\n# END LoginArmor — Disable directory listing\n";

		$tmp = $htaccess . '.tmp-' . wp_generate_password( 8, false );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		$bytes = @file_put_contents( $tmp, $contents . $rule, LOCK_EX );
		if ( false === $bytes ) {
			set_transient( 'login_armor_htaccess_write_failed', $htaccess, MINUTE_IN_SECONDS * 5 );
			return;
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename
		if ( ! @rename( $tmp, $htaccess ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
			@unlink( $tmp );
			set_transient( 'login_armor_htaccess_write_failed', $htaccess, MINUTE_IN_SECONDS * 5 );
		}
	}

	/**
	 * Remove the Options -Indexes line from root .htaccess.
	 *
	 * Uses a regex bounded by `# BEGIN/END LoginArmor` markers so that admin
	 * edits to whitespace or surrounding rules do not prevent removal.
	 * Falls back to the legacy single-block string for sites upgraded from
	 * an older version that did not write the END marker.
	 */
	public static function remove_directory_listing_htaccess(): void {
		$htaccess = ABSPATH . '.htaccess';

		if ( ! file_exists( $htaccess ) ) {
			return;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$contents = (string) @file_get_contents( $htaccess );
		if ( '' === $contents ) {
			return;
		}

		$cleaned = preg_replace(
			'/\n?# BEGIN LoginArmor — Disable directory listing.*?# END LoginArmor — Disable directory listing\n?/s',
			'',
			$contents
		);
		// Legacy block written before BEGIN/END markers existed.
		$cleaned = str_replace(
			"\n# LoginArmor — Disable directory listing\nOptions -Indexes\n",
			'',
			(string) $cleaned
		);

		if ( $cleaned === $contents ) {
			return;
		}

		$tmp = $htaccess . '.tmp-' . wp_generate_password( 8, false );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		$bytes = @file_put_contents( $tmp, $cleaned, LOCK_EX );
		if ( false === $bytes ) {
			set_transient( 'login_armor_htaccess_write_failed', $htaccess, MINUTE_IN_SECONDS * 5 );
			return;
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename
		if ( ! @rename( $tmp, $htaccess ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
			@unlink( $tmp );
			set_transient( 'login_armor_htaccess_write_failed', $htaccess, MINUTE_IN_SECONDS * 5 );
		}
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

	// ------------------------------------------------------------------
	// Toggle: disable_pingbacks
	// ------------------------------------------------------------------

	/**
	 * Neutralize XML-RPC pingbacks without disabling XML-RPC wholesale.
	 */
	private function register_disable_pingbacks(): void {
		add_filter( 'xmlrpc_methods', [ $this, 'remove_pingback_methods' ] );
		add_filter( 'wp_headers', [ $this, 'remove_pingback_header' ] );
		add_filter( 'bloginfo_url', [ $this, 'strip_pingback_url' ], 10, 2 );
	}

	/**
	 * Remove the pingback XML-RPC methods.
	 *
	 * @param mixed $methods Registered XML-RPC methods.
	 * @return mixed
	 */
	public function remove_pingback_methods( $methods = array() ) {
		if ( is_array( $methods ) ) {
			unset( $methods['pingback.ping'], $methods['pingback.extensions.getPingbacks'] );
		}
		return $methods;
	}

	/**
	 * Strip the X-Pingback response header.
	 *
	 * @param mixed $headers Response headers.
	 * @return mixed
	 */
	public function remove_pingback_header( $headers = array() ) {
		if ( is_array( $headers ) ) {
			unset( $headers['X-Pingback'] );
		}
		return $headers;
	}

	/**
	 * Blank out the pingback URL exposed via bloginfo('pingback_url').
	 *
	 * @param string $output The bloginfo value.
	 * @param string $show   Which bloginfo key is requested.
	 * @return string
	 */
	public function strip_pingback_url( $output = '', $show = '' ) {
		if ( 'pingback_url' === $show ) {
			return '';
		}
		return $output;
	}

	// ------------------------------------------------------------------
	// Toggle: alert_admin_creation
	// ------------------------------------------------------------------

	/**
	 * Watch for new or newly-promoted administrator accounts.
	 */
	private function register_alert_admin_creation(): void {
		add_action( 'user_register', [ $this, 'check_new_user_role' ], 20, 1 );
		add_action( 'set_user_role', [ $this, 'check_role_change' ], 20, 3 );
	}

	/**
	 * Fire an alert when a freshly-created account has the administrator role.
	 *
	 * @param int $user_id The newly created user ID.
	 */
	public function check_new_user_role( $user_id = 0 ): void {
		$user = get_userdata( (int) $user_id );
		if ( $user instanceof \WP_User && in_array( 'administrator', (array) $user->roles, true ) ) {
			$this->fire_admin_alert( (int) $user_id, 'created' );
		}
	}

	/**
	 * Fire an alert when an existing account is promoted to administrator.
	 * The creation-time role assignment (empty $old_roles) is skipped — that
	 * case is already covered by {@see check_new_user_role()} on user_register.
	 *
	 * @param int      $user_id   The user whose role changed.
	 * @param string   $role      The new role.
	 * @param string[] $old_roles The previous roles.
	 */
	public function check_role_change( $user_id = 0, $role = '', $old_roles = array() ): void {
		if ( 'administrator' === $role
			&& ! empty( $old_roles )
			&& ! in_array( 'administrator', (array) $old_roles, true ) ) {
			$this->fire_admin_alert( (int) $user_id, 'promoted' );
		}
	}

	/**
	 * Notify the site administrator and fire an extensibility hook when an
	 * administrator account appears. Never blocks the operation — this is a
	 * detection signal, not an access control.
	 *
	 * @param int    $user_id The affected user ID.
	 * @param string $context Either 'created' or 'promoted'.
	 */
	private function fire_admin_alert( int $user_id, string $context ): void {
		$user  = get_userdata( $user_id );
		$login = $user instanceof \WP_User ? $user->user_login : (string) $user_id;
		$email = $user instanceof \WP_User ? $user->user_email : '';

		/**
		 * Fires when Login Armor detects a new or newly-promoted administrator.
		 *
		 * @param int    $user_id The affected user ID.
		 * @param string $context 'created' or 'promoted'.
		 */
		do_action( 'login_armor_admin_account_alert', $user_id, $context );

		$site = wp_specialchars_decode( (string) get_option( 'blogname' ), ENT_QUOTES );

		$subject = sprintf(
			/* translators: %s: site name. */
			__( '[%s] New administrator account detected', 'login-armor' ),
			$site
		);

		if ( 'promoted' === $context ) {
			$line = sprintf(
				/* translators: 1: user login, 2: user email. */
				__( 'The account "%1$s" (%2$s) was just promoted to the administrator role.', 'login-armor' ),
				$login,
				$email
			);
		} else {
			$line = sprintf(
				/* translators: 1: user login, 2: user email. */
				__( 'A new account "%1$s" (%2$s) was just created with the administrator role.', 'login-armor' ),
				$login,
				$email
			);
		}

		$body = $line . "\n\n" . __( 'If this was expected, no action is needed. If not, review the account immediately — unexpected administrator accounts are a common sign of compromise.', 'login-armor' );

		wp_mail( (string) get_option( 'admin_email' ), $subject, $body );
	}
}
