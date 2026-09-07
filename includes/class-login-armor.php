<?php
/**
 * Main LoginArmor class.
 *
 * @package LoginArmor
 * @since   1.0.0
 */

namespace LoginArmor;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Core plugin class.
 *
 * Handles initialization, module loading, database setup, and shared utilities.
 */
class LoginArmor {

	/** Stable sentinel returned when no safe per-client identity can be derived. */
	public const UNKNOWN_CLIENT_IP = '0.0.0.0';

	/** @var self|null Singleton instance. */
	private static ?self $instance = null;

	/** @var string|null Request-scoped client identity cache. */
	private static ?string $client_ip_cache = null;

	/**
	 * Get singleton instance.
	 */
	public static function get_instance(): self {
		if ( self::$instance === null ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor. Loads modules and hooks.
	 *
	 * Note: textdomain is loaded automatically by WordPress since 4.6
	 * when the plugin is hosted on wordpress.org.
	 */
	private function __construct() {
		// Run any pending DB-version upgrade BEFORE module bootstrap. We're
		// already inside the plugins_loaded callback, so adding a plugins_loaded
		// hook would be too late (priority 10 > 1, and the dispatch is in
		// progress). Calling directly here guarantees the migration completes
		// before any module's hooks see stale state.
		self::maybe_run_db_upgrade();

		$this->load_modules();
		$this->register_hooks();
	}

	/**
	 * Load all plugin modules.
	 */
	private function load_modules(): void {
		require_once LOGIN_ARMOR_DIR . 'includes/Support/Csv.php';
		require_once LOGIN_ARMOR_DIR . 'includes/Support/SafeUrl.php';
		require_once LOGIN_ARMOR_DIR . 'includes/class-icons.php';
		require_once LOGIN_ARMOR_DIR . 'includes/class-security-score.php';
		require_once LOGIN_ARMOR_DIR . 'includes/class-hide-login.php';
		require_once LOGIN_ARMOR_DIR . 'includes/class-limit-login.php';
		require_once LOGIN_ARMOR_DIR . 'includes/class-login-logs.php';
		require_once LOGIN_ARMOR_DIR . 'includes/class-overview.php';

		// AI facade (WP7 native AI Client). Static class, no side effects on
		// require; the interpretive layer stays invisible when no native connector
		// exists. The analyzers (IncidentExplainer / PostureAdvisor) are loaded on
		// demand inside the admin AJAX handlers — never on the front-end path.
		require_once LOGIN_ARMOR_DIR . 'includes/AI/Client.php';

		require_once LOGIN_ARMOR_DIR . 'includes/Detection/Incident.php';
		require_once LOGIN_ARMOR_DIR . 'includes/Detection/Classifier.php';
		require_once LOGIN_ARMOR_DIR . 'includes/Hardening/UsernameBlacklist.php';
		require_once LOGIN_ARMOR_DIR . 'includes/Hardening/Honeypot.php';
		require_once LOGIN_ARMOR_DIR . 'includes/class-hardening.php';
		require_once LOGIN_ARMOR_DIR . 'includes/class-login-headers.php';
		require_once LOGIN_ARMOR_DIR . 'includes/Firewall/RuleSet.php';
		require_once LOGIN_ARMOR_DIR . 'includes/Firewall/Firewall.php';
		require_once LOGIN_ARMOR_DIR . 'includes/Lockout/LockoutPage.php';

		new HideLogin();
		new LimitLogin();
		new \LoginArmor\Lockout\LockoutPage();
		new LoginLogs();
		new Hardening();
		new LoginHeaders();
		// Request Firewall (8G-inspired PHP filter). Always instantiated; the
		// constructor registers the inspection hook only when enabled, so the
		// zero-overhead contract holds for sites that leave it off (default).
		new \LoginArmor\Firewall\Firewall();
		new \LoginArmor\Detection\Classifier();

		// Lot 21 — Breach Check (HIBP + XposedOrNot). Class file is always
		// required so AJAX enable handler can instantiate it on activation.
		// The constructor early-returns when the module is disabled, so
		// the zero-overhead contract holds for admins who leave it off.
		require_once LOGIN_ARMOR_DIR . 'includes/class-breach-check.php';
		new BreachCheck();

		// Password Policy — class file always required so the AJAX settings
		// handler can statically reference it on a fresh install. Constructor
		// early-returns when the module is off; zero-overhead contract holds.
		// Loaded after BreachCheck so the compromised-password rule can reuse
		// BreachCheck::check_password().
		require_once LOGIN_ARMOR_DIR . 'includes/class-password-policy.php';
		new PasswordPolicy();

		// Session Manager — idle timeout, max session lifetime, single-session
		// enforcement. Class file always required so the AJAX settings handler
		// can statically reference it; constructor early-returns when off.
		require_once LOGIN_ARMOR_DIR . 'includes/class-session-manager.php';
		new SessionManager();

		// GeoIP — optional country-level geolocation of displayed IPs.
		// Static utility class (no constructor side effects); lookups are
		// gated by the enable option and performed lazily on admin render.
		require_once LOGIN_ARMOR_DIR . 'includes/class-geoip.php';

		// Bot Challenge (Proof-of-Work) — class file always required so the
		// AJAX settings handler can statically reference it on a fresh
		// install. Constructor early-returns when off; zero-overhead contract.
		require_once LOGIN_ARMOR_DIR . 'includes/class-pow-challenge.php';
		new PowChallenge();

		if ( is_admin() ) {
			require_once LOGIN_ARMOR_DIR . 'includes/Setup/SafeBaseline.php';
			self::require_settings_transfer();
			require_once LOGIN_ARMOR_DIR . 'admin/class-admin.php';
			new Admin();
		}

		// WP-CLI commands — loaded only in CLI context.
		if ( defined( 'WP_CLI' ) && \WP_CLI ) {
			self::require_settings_transfer();
			require_once LOGIN_ARMOR_DIR . 'includes/CLI/Commands.php';
			\WP_CLI::add_command( 'login-armor', CLI\Commands::class );
		}

		// Notifications dispatcher — loaded only if a channel is configured.
		if ( get_option( 'login_armor_notif_channel', 'disabled' ) !== 'disabled' ) {
			require_once LOGIN_ARMOR_DIR . 'includes/Notifications/ChannelInterface.php';
			require_once LOGIN_ARMOR_DIR . 'includes/Notifications/Dispatcher.php';
			new Notifications\Dispatcher();
		}

		// Activity Log — class file always required so the chain initializer
		// hooked at init priority 5 (and the AJAX enable handler) can statically
		// reference ActivityLog constants/methods even when the module is off.
		// Constructor only fires when the module is on — zero-overhead contract
		// preserved (the file just declares the class).
		require_once LOGIN_ARMOR_DIR . 'includes/ActivityLog/ActivityLog.php';
		if ( get_option( 'login_armor_activity_enabled', false ) ) {
			new \LoginArmor\ActivityLog\ActivityLog();
		}

		// Two-Factor Authentication — class files always required so any future
		// hook callback that statically references \LoginArmor\TwoFactor\* survives
		// fresh installs (option not yet set). Constructor + register() are still
		// gated by the enable option — zero-overhead contract preserved (the files
		// just declare classes). Same pattern as Activity Log (V2.1.4) and
		// BreachCheck (Lot 21). V2.1.5 preventive remediation.
		require_once LOGIN_ARMOR_DIR . 'includes/TwoFactor/TwoFactor.php';
		require_once LOGIN_ARMOR_DIR . 'includes/TwoFactor/TOTP.php';
		require_once LOGIN_ARMOR_DIR . 'includes/TwoFactor/EmailOTP.php';
		require_once LOGIN_ARMOR_DIR . 'includes/TwoFactor/BackupCodes.php';
		require_once LOGIN_ARMOR_DIR . 'includes/TwoFactor/TrustedDevices.php';
		require_once LOGIN_ARMOR_DIR . 'includes/TwoFactor/Recovery.php';

		if ( get_option( 'login_armor_2fa_enabled', false ) ) {
			new \LoginArmor\TwoFactor\TwoFactor();
			\LoginArmor\TwoFactor\TrustedDevices::register();
		}
	}

	/**
	 * Register global hooks.
	 */
	private function register_hooks(): void {
		// Load the bundled .mo so local and non-wp.org installs get translations.
		// On wp.org-hosted installs with an approved GlotPress language pack,
		// WordPress still serves the language pack first and falls back to this.
		add_action( 'init', [ $this, 'load_textdomain' ] );

		// Create tables when a new site is added to a multisite network.
		add_action( 'wp_initialize_site', [ $this, 'on_new_site' ], 900 );

		// Schedule log purge cron.
		add_action( 'login_armor_purge_logs', [ self::class, 'purge_old_data' ] );
		add_action( 'login_armor_security_counters_purge', [ self::class, 'purge_security_counters' ] );

		// V2.1.1 — register custom cron intervals (B6 chain repair + B8 webhook).
		// Static callback so the same filter handler is reachable from the
		// activation context (register_activation_hook fires before this
		// singleton's hooks would be wired in CLI activation flows).
		add_filter( 'cron_schedules', [ self::class, 'register_cron_intervals' ] );

		// Plugin action links.
		add_filter( 'plugin_action_links_' . LOGIN_ARMOR_BASENAME, [ $this, 'add_action_links' ] );

		// V2.1.1 — initialize ActivityLog HMAC chain on first init post-upgrade.
		// Priority 5 runs BEFORE the 7 loggers register on default priority 10,
		// so the synthetic 'chain_initialized' row is row #1 of the chain.
		add_action( 'init', [ $this, 'maybe_initialize_activity_chain' ], 5 );
	}

	/**
	 * Register custom cron intervals for V2.1.1+ features.
	 *
	 * - login_armor_5min: chain repair (B6)
	 * - login_armor_1min: webhook dispatch when "connected" (B8)
	 * - login_armor_1hour: webhook dispatch when "disconnected" (B8)
	 *
	 * Idempotent — safe to call repeatedly. WP merges into the global schedule.
	 *
	 * @param array<string,array{interval:int,display:string}> $schedules Existing schedules.
	 * @return array<string,array{interval:int,display:string}>
	 */
	public static function register_cron_intervals( $schedules = array() ) {
		// Untyped defensively: `cron_schedules` is filtered by many plugins;
		// unexpected values pass through untouched.
		if ( ! is_array( $schedules ) ) {
			return $schedules;
		}
		if ( ! isset( $schedules['login_armor_5min'] ) ) {
			$schedules['login_armor_5min'] = [ 'interval' => 300, 'display' => __( 'LoginArmor every 5 minutes', 'login-armor' ) ];
		}
		if ( ! isset( $schedules['login_armor_1min'] ) ) {
			$schedules['login_armor_1min'] = [ 'interval' => 60, 'display' => __( 'LoginArmor every minute', 'login-armor' ) ];
		}
		if ( ! isset( $schedules['login_armor_1hour'] ) ) {
			$schedules['login_armor_1hour'] = [ 'interval' => 3600, 'display' => __( 'LoginArmor hourly', 'login-armor' ) ];
		}
		return $schedules;
	}

	/**
	 * Run any one-shot DB-version migrations.
	 *
	 * Idempotent: gated by the `login_armor_db_version` option. The first
	 * run after upgrading from V2.0.x stamps `login_armor_db_version` with
	 * LOGIN_ARMOR_VERSION; subsequent calls are no-ops.
	 *
	 * @since 2.1.0
	 */
	public static function maybe_run_db_upgrade(): void {
		$stored = (string) get_option( 'login_armor_db_version', '' );
		if ( version_compare( $stored, LOGIN_ARMOR_VERSION, '>=' ) ) {
			return;
		}

		global $wpdb;

		// V2.1.0: drop the V2.0.x 2FA pending transients. Their key was
		// 'login_armor_2fa_token_<clear>'; the V2.1.0 prefix is
		// 'login_armor_2fa_pending_<sha256>' so old rows are unreachable.
		// Pure hygiene — they would naturally expire within 10 min anyway.
		if ( version_compare( $stored, '2.1.0', '<' ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- One-shot upgrade purge over plugin-owned options.
			$wpdb->query(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_login\\_armor\\_2fa\\_token\\_%' OR option_name LIKE '\\_transient\\_timeout\\_login\\_armor\\_2fa\\_token\\_%'"
			);
		}

		// V2.1.1: ALTER existing wp_login_armor_activity to add prev_hash + row_hash
		// columns + the new wp_login_armor_webhook_queue table. ActivityLog::create_table()
		// is dbDelta-idempotent so it's safe to re-run on installs that ALREADY have
		// the V2.1.1 schema (e.g. post-`wp plugin install --force` reactivation).
		// The corresponding webhook_queue table is created by self::create_tables()
		// on the activation hook, but only if the plugin is *re-activated* — `wp plugin
		// install --force` does NOT re-fire activation. Mirror it here so existing
		// admin sessions on managed hosts get the V2.1.1 schema without needing a
		// manual deactivate/activate cycle.
		if ( version_compare( $stored, '2.1.1', '<' ) ) {
			require_once LOGIN_ARMOR_DIR . 'includes/ActivityLog/ActivityLog.php';
			\LoginArmor\ActivityLog\ActivityLog::create_table();
			self::create_tables();
		}

		// V2.1.17: add the `vector` column to login_armor_incidents (attack entry
		// point: login_form / xmlrpc / rest). create_tables() is dbDelta-idempotent
		// so re-running it just issues the ALTER ADD COLUMN on existing installs.
		if ( version_compare( $stored, '2.1.17', '<' ) ) {
			self::create_tables();
		}

		// V2.1.20: baseline the activity-chain security-key fingerprint on
		// existing installs that already have an initialized chain but no
		// fingerprint yet. From this point on, a wp_salt('auth') rotation
		// (migration / restored backup / manual key change) is recognised as a
		// benign key change rather than a "TAMPERED" alarm. We baseline the
		// CURRENT key, so only FUTURE rotations are flagged — exactly right,
		// since we cannot retroactively know whether the present key is original.
		if ( version_compare( $stored, '2.1.20', '<' ) ) {
			require_once LOGIN_ARMOR_DIR . 'includes/ActivityLog/ActivityLog.php';
			if ( '' === (string) get_option( \LoginArmor\ActivityLog\ActivityLog::OPTION_CHAIN_SALT_FP, '' )
				&& \LoginArmor\ActivityLog\ActivityLog::get_chain_start_id() > 0 ) {
				\LoginArmor\ActivityLog\ActivityLog::store_salt_fingerprint();
			}
		}

		// V2.4.2: add the composite (ip, status, attempt_time) index on
		// login_armor_attempts — the hot lockout queries filter on exactly
		// these three columns. create_tables() is dbDelta-idempotent so
		// re-running it just issues the ADD KEY on existing installs.
		if ( version_compare( $stored, '2.4.2', '<' ) ) {
			self::create_tables();
		}

		// V2.4.5: add the `reason` column to login_armor_logs — the real error
		// code behind a failed login (incorrect_password, invalid_username,
		// test_cookie, or one of the plugin's own gate codes). Until 2.4.4 every
		// failure was rendered as "Wrong password" regardless of cause, which
		// made a 2FA lockout indistinguishable from an actually wrong password
		// (reported by Jean-Pol, 2026-07-21). create_tables() is dbDelta-
		// idempotent so re-running it just issues the ADD COLUMN. Existing rows
		// keep reason = '' and fall back to the legacy generic label.
		if ( version_compare( $stored, '2.4.5', '<' ) ) {
			self::create_tables();
		}

		// V2.4.7: ephemeral security counters must be reaped independently of
		// the administrator's log-retention preference.
		if ( version_compare( $stored, '2.4.7', '<' ) && ! wp_next_scheduled( 'login_armor_security_counters_purge' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'login_armor_security_counters_purge' );
		}

		update_option( 'login_armor_db_version', LOGIN_ARMOR_VERSION, false );
	}

	/**
	 * V2.1.1 one-shot: initialize the ActivityLog HMAC chain.
	 *
	 * Inserts a synthetic system row with sentinel prev_hash, then stores its
	 * id in OPTION_CHAIN_START_ID. verify_chain() (Task B5) skips rows below
	 * this id (pre-V2.1.1 legacy rows are kept un-signed). One-shot via the
	 * sentinel option login_armor_v211_chain_initialized.
	 *
	 * Called on the `init` action at priority 5 (before loggers register on
	 * the default priority 10). Idempotent — runs at most once per install.
	 */
	public function maybe_initialize_activity_chain(): void {
		// Defense-in-depth: even though load_modules() now always requires the
		// ActivityLog class file, a downstream regression that re-conditions the
		// require would otherwise turn this into a fatal on every request.
		if ( ! class_exists( '\LoginArmor\ActivityLog\ActivityLog' ) ) {
			return;
		}
		if ( get_option( 'login_armor_v211_chain_initialized', 0 ) ) {
			return;
		}
		if ( ! \LoginArmor\ActivityLog\ActivityLog::is_enabled() ) {
			return;  // Module not on — initialize on first enable instead.
		}
		if ( ! \LoginArmor\ActivityLog\ActivityLog::acquire_chain_lock( 2 ) ) {
			return;
		}

		try {
			// Another request may have initialized the chain while this request
			// was waiting for the shared writer lock.
			if ( get_option( 'login_armor_v211_chain_initialized', 0 ) ) {
				return;
			}

			global $wpdb;
			$table = $wpdb->prefix . 'login_armor_activity';

			$row_data = [
				'user_id'     => 0,
				'user_login'  => 'system',
				'user_role'   => 'system',
				'action'      => 'chain_initialized',
				'object_type' => 'system',
				'object_id'   => 0,
				'object_name' => 'login-armor',
				'description' => 'Activity Log integrity chain initialized at upgrade to V2.1.1',
				'ip'          => '',
				'log_time'    => gmdate( 'Y-m-d H:i:s' ),
				'prev_hash'   => \LoginArmor\ActivityLog\ActivityLog::CHAIN_GENESIS_HASH,
				'row_hash'    => null,
			];

			$canonical = \LoginArmor\ActivityLog\ActivityLog::canonical_payload( $row_data );
			if ( false === $canonical ) {
				return; // Retry on the next request after an encoding failure.
			}
			$row_hash = hash_hmac(
				'sha256',
				$row_data['prev_hash'] . $canonical,
				\LoginArmor\ActivityLog\ActivityLog::get_chain_secret()
			);
			$row_data['row_hash'] = $row_hash;

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table, one-shot upgrade insert.
			$wpdb->insert(
				$table,
				$row_data,
				[ '%d', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s' ]
			);
			$new_id = (int) $wpdb->insert_id;

			// Keep the sentinel unset after an insert failure so a later request
			// can retry without leaving the chain permanently uninitialized.
			if ( $new_id <= 0 ) {
				return;
			}

			// This option is read for every activity insert.
			update_option( \LoginArmor\ActivityLog\ActivityLog::OPTION_CHAIN_START_ID, $new_id );

			// Record the current security-key fingerprint as the trusted baseline.
			\LoginArmor\ActivityLog\ActivityLog::store_salt_fingerprint();

			// These one-shot sentinels do not need to be autoloaded.
			update_option( 'login_armor_v211_chain_initialized', 1, false );
			update_option( 'login_armor_v211_show_chain_init_notice', 1, false );
		} finally {
			\LoginArmor\ActivityLog\ActivityLog::release_chain_lock();
		}
	}

	/**
	 * Load plugin translations from the bundled languages/ directory.
	 *
	 * Hooked on `init` because some text domains (notably ones used from the
	 * dashboard widget) are requested before `plugins_loaded` has finished on
	 * multisite. Safe to call multiple times — WP guards against double-loads.
	 */
	public function load_textdomain(): void {
		// phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- Needed for pre-WordPress.org distribution (direct ZIP install). Will become a no-op once the plugin ships through the wp.org language pack pipeline.
		load_plugin_textdomain(
			'login-armor',
			false,
			dirname( LOGIN_ARMOR_BASENAME ) . '/languages'
		);
	}

	/**
	 * Plugin activation callback.
	 *
	 * @param bool $network_wide Whether the plugin is being activated network-wide.
	 */
	public static function activate( $network_wide = false ): void {
		if ( $network_wide && is_multisite() ) {
			$login_armor_site_ids = get_sites( [ 'fields' => 'ids' ] );
			foreach ( $login_armor_site_ids as $login_armor_site_id ) {
				switch_to_blog( $login_armor_site_id );
				self::create_tables();
				self::set_default_options();
				restore_current_blog();
			}
		} else {
			self::create_tables();
			self::set_default_options();
		}

		// Schedule daily purge if auto-purge is enabled.
		if ( (bool) get_option( 'login_armor_auto_purge', true ) && ! wp_next_scheduled( 'login_armor_purge_logs' ) ) {
			wp_schedule_event( time(), 'daily', 'login_armor_purge_logs' );
		}
		if ( ! wp_next_scheduled( 'login_armor_security_counters_purge' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'login_armor_security_counters_purge' );
		}

		// V2.1.1 — schedule chain repair (every 5 min) + auto-verify (daily).
		// register_activation_hook fires BEFORE plugins_loaded on the activation
		// request, so the singleton constructor (which wires register_hooks()) has
		// not yet run. Wire the cron_schedules filter directly here so
		// wp_schedule_event() can resolve the 'login_armor_5min' interval.
		// Idempotent: same callback registered later via register_hooks() is a
		// no-op duplicate filter that WP de-duplicates by callback identity.
		add_filter( 'cron_schedules', [ self::class, 'register_cron_intervals' ] );

		if ( ! wp_next_scheduled( 'login_armor_chain_repair' ) ) {
			wp_schedule_event( time() + 300, 'login_armor_5min', 'login_armor_chain_repair' );
		}
		if ( ! wp_next_scheduled( 'login_armor_chain_auto_verify' ) ) {
			wp_schedule_event( time() + 3600, 'daily', 'login_armor_chain_auto_verify' );
		}
		// V2.1.1 B8 -- webhook dispatcher cron, default 1-minute interval. Adapts
		// to 1-hour after 3 consecutive failures via WebhookDispatcher::reschedule_to().
		if ( ! wp_next_scheduled( 'login_armor_webhook_dispatch' ) ) {
			wp_schedule_event( time() + 60, 'login_armor_1min', 'login_armor_webhook_dispatch' );
		}

		// First activation: flag a one-shot redirect to the onboarding wizard.
		// Single-site interactive activation only; an install that already
		// completed onboarding is never redirected again. The redirect itself
		// (and the bulk-activation guard) lives in Admin::maybe_onboarding_redirect().
		if ( ! $network_wide && ! get_option( 'login_armor_onboarded', false ) ) {
			set_transient( 'login_armor_activation_redirect', 1, 60 );
		}

		// Invalidate any stale bytecode for plugin files. Hosts with
		// opcache.validate_timestamps=0 otherwise keep serving the previous
		// version even after re-install.
		self::invalidate_opcache();
	}

	/**
	 * Walk every PHP file in the plugin and invalidate the OPcache entry.
	 * Safe no-op when OPcache is unavailable or restricted.
	 */
	private static function invalidate_opcache(): void {
		if ( ! function_exists( 'opcache_invalidate' ) ) {
			return;
		}
		$plugin_dir = plugin_dir_path( __DIR__ );
		$iterator   = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $plugin_dir, \FilesystemIterator::SKIP_DOTS ) );
		foreach ( $iterator as $file ) {
			if ( $file->isFile() && 'php' === strtolower( $file->getExtension() ) ) {
				@opcache_invalidate( $file->getPathname(), true ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- opcache may be restricted per-file, we treat failures as harmless.
			}
		}
	}

	/**
	 * Plugin deactivation callback.
	 *
	 * Must clear every cron hook the plugin can schedule (keep in sync with
	 * the wp_clear_scheduled_hook() list in uninstall.php): a deactivated
	 * plugin has no callbacks, so any leftover event fires into the void on
	 * every WP-Cron run.
	 */
	public static function deactivate(): void {
		wp_clear_scheduled_hook( 'login_armor_purge_logs' );
		wp_clear_scheduled_hook( 'login_armor_security_counters_purge' );
		wp_clear_scheduled_hook( 'login_armor_chain_repair' );
		wp_clear_scheduled_hook( 'login_armor_chain_auto_verify' );
		wp_clear_scheduled_hook( 'login_armor_webhook_dispatch' );
		wp_clear_scheduled_hook( 'login_armor_activity_purge' );
		wp_clear_scheduled_hook( 'login_armor_2fa_trusted_devices_cleanup' );
		wp_clear_scheduled_hook( 'login_armor_cleanup_rate_key' );
	}

	/**
	 * Create database tables.
	 */
	public static function create_tables(): void {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();

		$sql_attempts = "CREATE TABLE {$wpdb->prefix}login_armor_attempts (
			id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			ip varchar(100) NOT NULL,
			username varchar(200) DEFAULT '',
			attempt_time datetime NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'failed',
			PRIMARY KEY (id),
			KEY ip (ip),
			KEY attempt_time (attempt_time),
			KEY ip_status_time (ip, status, attempt_time)
		) $charset_collate;";

		$sql_logs = "CREATE TABLE {$wpdb->prefix}login_armor_logs (
			id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			ip varchar(100) NOT NULL,
			username varchar(200) DEFAULT '',
			log_time datetime NOT NULL,
			status varchar(20) NOT NULL,
			user_agent varchar(500) DEFAULT '',
			reason varchar(50) NOT NULL DEFAULT '',
			PRIMARY KEY (id),
			KEY ip (ip),
			KEY log_time (log_time),
			KEY status (status)
		) $charset_collate;";

		// `vector` MUST stay backticked everywhere it appears in raw SQL: it is a
		// reserved word since MariaDB 11.7 and MySQL 9.0 (the VECTOR data type).
		// Unquoted, this CREATE TABLE is a syntax error, the incidents table is
		// never created, and the whole Detection engine fails silently on modern
		// database servers. Found on MariaDB 12.3 while testing 2.4.5. dbDelta
		// strips the backticks before comparing columns, so this stays idempotent.
		$sql_incidents = "CREATE TABLE {$wpdb->prefix}login_armor_incidents (
			id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			pattern varchar(32) NOT NULL,
			severity tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
			started_at datetime NOT NULL,
			last_seen_at datetime NOT NULL,
			ip varchar(100) DEFAULT '',
			subnet varchar(100) DEFAULT '',
			target_username varchar(200) DEFAULT '',
			events_count int UNSIGNED NOT NULL DEFAULT 0,
			unique_ips int UNSIGNED NOT NULL DEFAULT 0,
			unique_usernames int UNSIGNED NOT NULL DEFAULT 0,
			status varchar(20) NOT NULL DEFAULT 'active',
			`vector` varchar(20) NOT NULL DEFAULT 'login_form',
			PRIMARY KEY  (id),
			KEY pattern (pattern),
			KEY last_seen_at (last_seen_at),
			KEY status (status)
		) $charset_collate;";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql_attempts );
		dbDelta( $sql_logs );
		dbDelta( $sql_incidents );

		// V2.1.1 — Webhook queue for async signed forwarding (S-4 ActivityLog
		// integrity stack). State machine populated by WebhookDispatcher
		// (Task B7) and drained by cron (Task B8). Idempotent via dbDelta.
		$webhook_queue_table = $wpdb->prefix . 'login_armor_webhook_queue';
		$sql_webhook_queue   = "CREATE TABLE {$webhook_queue_table} (
			id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			activity_id bigint(20) UNSIGNED NOT NULL,
			payload longtext NOT NULL,
			signature char(64) NOT NULL,
			state enum('new','sending','sent','dead') NOT NULL DEFAULT 'new',
			attempts tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
			last_attempt_at datetime NULL,
			last_error varchar(500) NOT NULL DEFAULT '',
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY idx_state_pickup (state, last_attempt_at),
			KEY idx_activity (activity_id)
		) $charset_collate;";
		dbDelta( $sql_webhook_queue );

		update_option( 'login_armor_db_version', LOGIN_ARMOR_VERSION );
	}

	/**
	 * Load the settings transfer classes (2.6.0). Admin and WP-CLI only:
	 * front-end and cron requests never need them.
	 */
	private static function require_settings_transfer(): void {
		require_once LOGIN_ARMOR_DIR . 'includes/Settings/Sanitizers.php';
		require_once LOGIN_ARMOR_DIR . 'includes/Settings/Registry.php';
		require_once LOGIN_ARMOR_DIR . 'includes/Settings/Exporter.php';
		require_once LOGIN_ARMOR_DIR . 'includes/Settings/Importer.php';
	}

	/**
	 * Set default option values on first activation.
	 */
	private static function set_default_options(): void {
		$defaults = [
			'login_armor_hide_slug'          => '',
			'login_armor_redirect_type'      => 'notfound',
			'login_armor_redirect_url'       => '',
			'login_armor_limit_enabled'      => true,
			'login_armor_allowed_retries'    => 4,
			'login_armor_lockout_duration'   => 20,
			'login_armor_max_lockouts'       => 4,
			'login_armor_long_duration'      => 24,
			'login_armor_valid_duration'     => 24,
			'login_armor_whitelist_ips'      => '',
			'login_armor_notify_email'       => '',
			'login_armor_notify_threshold'   => 5,
			'login_armor_detection_enabled'  => true,
			'login_armor_log_retention_days' => 90,
			'login_armor_auto_purge'         => true,
			'login_armor_logs_auto_purge'    => 90,
			'login_armor_blocked_subnets'    => array(),
			'login_armor_notif_channel'      => 'disabled',
			'login_armor_notif_webhook_url'  => '',
			'login_armor_notif_min_severity' => 2,
			'login_armor_notif_rate_limit'   => 10,
			'login_armor_activity_enabled'   => false,
			'login_armor_activity_retention' => 90,
			'login_armor_ip_method'          => 'REMOTE_ADDR',
			'login_armor_trusted_proxies'    => '',
			'login_armor_2fa_enabled'        => false,
			'login_armor_2fa_methods'        => [ 'totp', 'email', 'backup' ],
			'login_armor_2fa_enforce_roles'  => [],
			'login_armor_2fa_grace_days'     => 3,
			// Lot 13 — Login Page Security Headers.
			// Default flipped to true in 2.1.1 (audit S-10): CSP, X-Frame-Options,
			// Referrer-Policy etc. on by default for fresh installs, mode=standard
			// (documented as never-breaks-WP-login). Existing installs preserve
			// their stored value automatically because set_default_options() uses
			// add_option() which is a no-op when the option already exists.
			'login_armor_login_headers_enabled'    => true,
			'login_armor_login_headers_mode'       => 'standard',
			'login_armor_login_headers_report_uri' => '',
			// HSTS opt-in: 'off' on existing installs to avoid surprising
			// admins mid-TLS migration. Admin UI surfaces three values:
			// 'off' | 'enabled' (180 days) | 'enabled_subdomains' (1 year + includeSubDomains).
			'login_armor_login_headers_hsts'       => 'off',
			// Lot 21 — Breach Check.
			// Email sub-check defaults to false because it transmits real
			// email addresses to XposedOrNot. Admin must opt in explicitly.
			'login_armor_breach_check_enabled'     => false,
			'login_armor_breach_check_passwords'   => true,
			'login_armor_breach_check_emails'      => false,
			'login_armor_breach_check_force_reset' => false,
		];

		foreach ( $defaults as $key => $value ) {
			if ( get_option( $key ) === false ) {
				add_option( $key, $value );
			}
		}
	}

	/**
	 * Create tables when a new site is added in multisite.
	 *
	 * Parameter untyped with a guard: `wp_initialize_site` may be re-fired
	 * by site-provisioning plugins with a site ID instead of a WP_Site.
	 *
	 * @param mixed $new_site The new site object (expected WP_Site).
	 */
	public function on_new_site( $new_site = null ): void {
		if ( ! $new_site instanceof \WP_Site ) {
			return;
		}
		if ( is_plugin_active_for_network( LOGIN_ARMOR_BASENAME ) ) {
			switch_to_blog( (int) $new_site->blog_id );
			self::create_tables();
			self::set_default_options();
			restore_current_blog();
		}
	}

	/**
	 * Cron callback: purge old data if auto-purge is enabled.
	 */
	public static function purge_old_data(): void {
		if ( ! (bool) get_option( 'login_armor_auto_purge', true ) ) {
			return;
		}

		self::do_purge();
	}

	/**
	 * Purge short-lived security coordination rows independently of log retention.
	 *
	 * @return int Total number of deleted option rows.
	 */
	public static function purge_security_counters(): int {
		$deleted  = LimitLogin::purge_claims();
		$deleted += BreachCheck::purge_public_rate_limits();
		$deleted += \LoginArmor\TwoFactor\Recovery::purge_claims();
		$deleted += \LoginArmor\TwoFactor\TwoFactor::purge_rate_counters();
		$deleted += PowChallenge::purge_rate_counters();
		return $deleted;
	}

	/**
	 * Execute the purge logic. Called by cron (via purge_old_data) and manual purge AJAX.
	 *
	 * @param int|null $days Override retention days. Null = use configured option.
	 * @return int Total number of deleted rows.
	 */
	public static function do_purge( ?int $days = null ): int {
		if ( $days === null ) {
			$days = (int) get_option( 'login_armor_log_retention_days',
				(int) get_option( 'login_armor_logs_auto_purge', 90 )
			);
		}
		if ( $days <= 0 ) {
			return 0;
		}

		global $wpdb;
		$cutoff  = gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );
		$deleted = 0;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin tables, retention-based cleanup, no caching layer needed.
		$deleted += (int) $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->prefix}login_armor_logs WHERE log_time < %s",
				$cutoff
			)
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin tables, retention-based cleanup, no caching layer needed.
		$deleted += (int) $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->prefix}login_armor_attempts WHERE attempt_time < %s",
				$cutoff
			)
		);

		// Purge resolved/ignored incidents if the table exists.
		$incidents_table = $wpdb->prefix . 'login_armor_incidents';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $incidents_table ) ) === $incidents_table ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$deleted += (int) $wpdb->query(
				$wpdb->prepare(
					"DELETE FROM {$wpdb->prefix}login_armor_incidents WHERE status IN ('resolved','ignored') AND last_seen_at < %s",
					$cutoff
				)
			);

			// V2.4.2 — incidents left open forever must not grow the table
			// without bound: anything not seen for twice the retention window
			// is deleted regardless of status.
			$stale_cutoff = gmdate( 'Y-m-d H:i:s', time() - 2 * $days * DAY_IN_SECONDS );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$deleted += (int) $wpdb->query(
				$wpdb->prepare(
					"DELETE FROM {$wpdb->prefix}login_armor_incidents WHERE last_seen_at < %s",
					$stale_cutoff
				)
			);
		}

		$deleted += self::purge_security_counters();

		return $deleted;
	}

	/**
	 * Add Settings link in the plugins list.
	 *
	 * @param array<string> $links Existing action links.
	 * @return array<string>
	 */
	public function add_action_links( $links = array() ) {
		// Untyped defensively: unexpected values pass through untouched.
		if ( ! is_array( $links ) ) {
			return $links;
		}
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=login-armor' ) ),
			esc_html__( 'Settings', 'login-armor' )
		);
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Send a fully-buffered body to the browser and terminate cleanly.
	 *
	 * The two non-obvious bits of this function are:
	 *
	 * 1. Discard every active output buffer FIRST. The helper is invoked from
	 *    a deep stack when called via `LockoutPage::render_on_trigger` (which
	 *    fires inside `wp_login_failed` inside `wp_authenticate` inside
	 *    `wp_signon` inside wp-login.php). On managed hosts, PHP's
	 *    `output_buffering=4096` auto-opens a default buffer at request start.
	 *    Without `ob_end_clean()`, our `echo $body` lands in that parent buffer
	 *    and gets mixed with whatever wp-login.php / login_init / theme plugins
	 *    have already buffered. Killing the buffers makes our body the only
	 *    thing the SAPI sees.
	 *
	 * 2. Call `fastcgi_finish_request()` after the body. NOT optional — without
	 *    it, PHP shutdown handlers (`shutdown` action subscribers from any
	 *    plugin, the wpdb close routine, etc.) run AFTER our `exit` and may
	 *    write additional bytes to the SAPI output stream. Those extra bytes
	 *    don't break HTTP/1.1 because the connection-close framing tolerates
	 *    extra trailing data (and curl just ignores it past Content-Length).
	 *    Under HTTP/2, the stream is supposed to terminate at exactly
	 *    Content-Length bytes; extra bytes after the announced length make the
	 *    browser wait forever for the "rest" of the body that never comes —
	 *    Firefox hangs on "Loading…", Chromium falls back to its built-in 429
	 *    page after timing out. `fastcgi_finish_request()` commits the request
	 *    BEFORE shutdown runs, so any post-exit output goes to /dev/null.
	 *    This was incorrectly removed in 2.0.3 and the regression was
	 *    immediately reproduced via curl: POST that crosses the lockout
	 *    threshold returned the regular wp-login form (200) instead of the
	 *    branded 429 page, because the body announced via Content-Length never
	 *    reached the wire intact. Restored in 2.0.4.
	 *
	 * Caller MUST have already called `status_header()` and any other custom
	 * headers (cache-control, content-type, etc.).
	 *
	 * @param string $body Raw response body. Caller is responsible for escaping.
	 * @return never
	 */
	public static function flush_response_and_exit( string $body ): void {
		// Discard every active output buffer so our body is the only thing the
		// SAPI receives. Same pattern as WordPress core's wp_die handler.
		while ( ob_get_level() > 0 ) {
			// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- No-op when buffer cannot be cleaned.
			@ob_end_clean();
		}

		header( 'Content-Length: ' . strlen( $body ) );
		echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $body is caller-escaped.

		// Commit the FastCGI request so the body is on the wire before
		// shutdown work runs. Reaches END_STREAM on standard FPM under both
		// HTTP/1.1 and HTTP/2.
		if ( function_exists( 'fastcgi_finish_request' ) ) {
			fastcgi_finish_request();
		} else {
			flush();
		}

		exit;
	}

	/**
	 * Normalize a trusted-proxy allowlist.
	 *
	 * Entries accept one exact IPv4/IPv6 address or CIDR per line. A /0 is
	 * rejected because it would make every internet host a trusted proxy and
	 * recreate the forwarding-header spoofing vulnerability this list closes.
	 */
	public static function normalize_trusted_proxies( string $raw ): string {
		$entries = preg_split( '/[\r\n,]+/', $raw );
		if ( ! is_array( $entries ) ) {
			return '';
		}

		$valid = array();
		foreach ( $entries as $entry ) {
			$entry = trim( $entry );
			if ( '' === $entry ) {
				continue;
			}
			if ( false === strpos( $entry, '/' ) ) {
				if ( filter_var( $entry, FILTER_VALIDATE_IP ) ) {
					$valid[] = $entry;
				}
				continue;
			}

			list( $subnet, $bits_raw ) = array_pad( explode( '/', $entry, 2 ), 2, '' );
			$subnet                   = trim( $subnet );
			$bits_raw                 = trim( $bits_raw );
			$packed                   = @inet_pton( $subnet ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Invalid admin input is discarded below.
			if ( false === $packed || ! ctype_digit( $bits_raw ) ) {
				continue;
			}
			$bits     = (int) $bits_raw;
			$max_bits = strlen( $packed ) * 8;
			if ( $bits <= 0 || $bits > $max_bits ) {
				continue;
			}
			$valid[] = $subnet . '/' . $bits;
		}

		return implode( "\n", array_values( array_unique( $valid ) ) );
	}

	/**
	 * Match an IP against an exact address or CIDR allowlist entry.
	 *
	 * @since 2.6.0 Public: the settings importer reuses it to refuse a
	 *              blocked-subnets list that would lock the importer out.
	 */
	public static function ip_matches_proxy_entry( string $ip, string $entry ): bool {
		if ( '' === $entry ) {
			return false;
		}
		if ( false === strpos( $entry, '/' ) ) {
			$ip_packed    = @inet_pton( $ip );    // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Invalid request input fails closed.
			$entry_packed = @inet_pton( $entry ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Normalized admin input, defensive guard below.
			return false !== $ip_packed
				&& false !== $entry_packed
				&& strlen( $ip_packed ) === strlen( $entry_packed )
				&& hash_equals( $entry_packed, $ip_packed );
		}

		list( $subnet, $bits_raw ) = array_pad( explode( '/', $entry, 2 ), 2, '' );
		$ip_packed                 = @inet_pton( $ip );     // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Invalid request input fails closed.
		$subnet_packed             = @inet_pton( $subnet ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Normalized admin input, defensive guard below.
		if ( false === $ip_packed || false === $subnet_packed || strlen( $ip_packed ) !== strlen( $subnet_packed ) ) {
			return false;
		}

		$bits = (int) $bits_raw;
		if ( $bits <= 0 || $bits > strlen( $ip_packed ) * 8 ) {
			return false;
		}
		$whole_bytes = intdiv( $bits, 8 );
		$rem_bits    = $bits % 8;
		if ( $whole_bytes > 0 && substr( $ip_packed, 0, $whole_bytes ) !== substr( $subnet_packed, 0, $whole_bytes ) ) {
			return false;
		}
		if ( 0 === $rem_bits ) {
			return true;
		}
		$mask = 0xff << ( 8 - $rem_bits ) & 0xff;
		return ( ord( $ip_packed[ $whole_bytes ] ) & $mask ) === ( ord( $subnet_packed[ $whole_bytes ] ) & $mask );
	}

	/**
	 * Whether an address is an explicitly trusted immediate proxy.
	 *
	 * @param string   $ip      Candidate proxy IP.
	 * @param string[] $entries Normalized exact IP/CIDR entries.
	 */
	private static function is_trusted_proxy( string $ip, array $entries ): bool {
		foreach ( $entries as $entry ) {
			if ( self::ip_matches_proxy_entry( $ip, $entry ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Forwarded loopback/unspecified addresses can never be real remote clients.
	 */
	private static function is_safe_forwarded_client( string $ip ): bool {
		return self::is_reliable_client_ip( $ip );
	}

	/**
	 * Normalize an IP token received from a proxy header.
	 *
	 * Some proxies append the source port to IPv4 addresses and use bracketed
	 * IPv6 literals with a port. The port is transport metadata, not part of the
	 * client identity. Unbracketed IPv6 remains untouched so its final hextet is
	 * never mistaken for a port.
	 */
	private static function normalize_forwarded_ip( string $candidate ): string {
		$candidate = trim( $candidate );
		if ( preg_match( '/^\[([^\]]+)\](?::([0-9]{1,5}))?$/', $candidate, $matches ) ) {
			if ( isset( $matches[2] ) && (int) $matches[2] > 65535 ) {
				return '';
			}
			$candidate = $matches[1];
		} elseif ( preg_match( '/^((?:[0-9]{1,3}\.){3}[0-9]{1,3}):([0-9]{1,5})$/', $candidate, $matches ) ) {
			if ( (int) $matches[2] > 65535 ) {
				return '';
			}
			$candidate = $matches[1];
		}

		$packed = @inet_pton( $candidate ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Invalid request input is rejected below.
		return false === $packed ? '' : (string) inet_ntop( $packed );
	}

	/**
	 * Whether an IP can safely identify one client for sanctions or quotas.
	 *
	 * Activity logging may retain UNKNOWN_CLIENT_IP, but lockouts and counters
	 * must ignore the unknown and loopback identities that cannot distinguish a
	 * remote client. get_client_ip() keeps a peer outside the declared proxy
	 * list as a direct client, but marks a declared shared proxy unreliable when
	 * its forwarding data cannot identify one visitor.
	 */
	public static function is_reliable_client_ip( string $ip ): bool {
		if ( '' === $ip || self::UNKNOWN_CLIENT_IP === $ip || false === filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return false;
		}
		$packed = inet_pton( $ip );
		if ( false === $packed || $packed === inet_pton( '::' ) || $packed === inet_pton( '::1' ) ) {
			return false;
		}
		if ( 4 === strlen( $packed ) ) {
			return 127 !== ord( $packed[0] );
		}
		// IPv4-mapped IPv6 loopback, for example ::ffff:127.0.0.1.
		$mapped_prefix = str_repeat( "\0", 10 ) . "\xff\xff";
		return ! ( str_starts_with( $packed, $mapped_prefix ) && 127 === ord( $packed[12] ) );
	}

	/**
	 * Clear the request-scoped identity cache after an in-request settings edit.
	 */
	public static function reset_client_ip_cache(): void {
		self::$client_ip_cache = null;
	}

	/**
	 * Cache an unusable identity reported by an explicitly trusted proxy.
	 *
	 * The TCP peer is shared infrastructure in this branch, not a visitor. It
	 * must therefore never drive a lockout or security quota. The transient
	 * surfaces the configuration problem to administrators without writing on
	 * every request while the warning is already pending.
	 */
	private static function cache_unreliable_proxy_identity(): string {
		self::$client_ip_cache = self::UNKNOWN_CLIENT_IP;
		if ( false === get_transient( 'login_armor_ip_method_misconfigured' ) ) {
			set_transient( 'login_armor_ip_method_misconfigured', time(), DAY_IN_SECONDS );
		}
		return self::$client_ip_cache;
	}

	/**
	 * Get the real client IP address without trusting attacker-controlled headers.
	 *
	 * Forwarding headers are accepted only when the immediate network peer
	 * (REMOTE_ADDR) matches the explicit trusted-proxy allowlist. X-Forwarded-For
	 * is walked from right to left: trusted hops are removed until the nearest
	 * untrusted client is found. Attacker-controlled values farther left are not
	 * parsed once that boundary is found. A peer outside the declared proxy list
	 * is a direct client and remains sanctionable. A peer inside that list is
	 * shared infrastructure, so missing or unusable forwarding data returns an
	 * explicitly unreliable identity instead of locking every visitor.
	 */
	public static function get_client_ip(): string {
		if ( null !== self::$client_ip_cache ) {
			return self::$client_ip_cache;
		}

		$peer_raw = isset( $_SERVER['REMOTE_ADDR'] )
			? sanitize_text_field( wp_unslash( (string) $_SERVER['REMOTE_ADDR'] ) )
			: '';
		$peer     = self::normalize_forwarded_ip( $peer_raw );
		if ( '' === $peer ) {
			self::$client_ip_cache = self::UNKNOWN_CLIENT_IP;
			return self::$client_ip_cache;
		}

		$method  = (string) get_option( 'login_armor_ip_method', 'REMOTE_ADDR' );
		$allowed = array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP' );
		if ( ! in_array( $method, $allowed, true ) ) {
			self::$client_ip_cache = $peer;
			return self::$client_ip_cache;
		}

		$raw_trusted = (string) get_option( 'login_armor_trusted_proxies', '' );
		/**
		 * Filters the trusted proxy IP/CIDR list after admin normalization.
		 *
		 * @param string $raw_trusted Newline-separated exact IP/CIDR entries.
		 */
		$raw_trusted = (string) apply_filters( 'login_armor_trusted_proxies', $raw_trusted );
		$normalized  = self::normalize_trusted_proxies( $raw_trusted );
		$trusted     = '' === $normalized ? array() : explode( "\n", $normalized );
		if ( empty( $trusted ) || ! self::is_trusted_proxy( $peer, $trusted ) ) {
			self::$client_ip_cache = $peer;
			return self::$client_ip_cache;
		}

		if ( empty( $_SERVER[ $method ] ) ) {
			return self::cache_unreliable_proxy_identity();
		}
		$raw_header = sanitize_text_field( wp_unslash( (string) $_SERVER[ $method ] ) );

		if ( 'HTTP_X_FORWARDED_FOR' !== $method ) {
			$candidate             = self::normalize_forwarded_ip( $raw_header );
			if ( ! self::is_safe_forwarded_client( $candidate ) ) {
				return self::cache_unreliable_proxy_identity();
			}
			self::$client_ip_cache = $candidate;
			return self::$client_ip_cache;
		}

		$chain = explode( ',', $raw_header );
		for ( $index = count( $chain ) - 1; $index >= 0; --$index ) {
			$candidate = self::normalize_forwarded_ip( $chain[ $index ] );
			if ( '' === $candidate ) {
				return self::cache_unreliable_proxy_identity();
			}
			if ( self::is_trusted_proxy( $candidate, $trusted ) ) {
				continue;
			}
			if ( ! self::is_safe_forwarded_client( $candidate ) ) {
				return self::cache_unreliable_proxy_identity();
			}
			self::$client_ip_cache = $candidate;
			return self::$client_ip_cache;
		}

		return self::cache_unreliable_proxy_identity();
	}
}
