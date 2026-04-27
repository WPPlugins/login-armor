<?php
/**
 * Limit Login module.
 *
 * Tracks failed login attempts per IP address and enforces lockout
 * after a configurable number of failures.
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
 * Handles brute force protection via login attempt limiting.
 */
class LimitLogin {

	/**
	 * Constructor. Registers authentication hooks.
	 */
	public function __construct() {
		if ( ! (bool) get_option( 'login_armor_limit_enabled', true ) ) {
			return;
		}

		add_filter( 'authenticate', [ $this, 'check_lockout' ], 30, 3 );
		add_action( 'wp_login_failed', [ $this, 'record_failed_attempt' ] );
		add_action( 'wp_login', [ $this, 'reset_on_success' ], 10, 2 );
		add_filter( 'login_errors', [ $this, 'filter_login_errors' ] );
	}

	/**
	 * Check if the current IP is locked out before authentication proceeds.
	 *
	 * @param \WP_User|\WP_Error|null $user     The authenticated user, error, or null.
	 * @param string                  $username  The username provided.
	 * @param string                  $password  The password provided.
	 * @return \WP_User|\WP_Error|null
	 */
	public function check_lockout( \WP_User|\WP_Error|null $user, string $username, string $password ): \WP_User|\WP_Error|null {
		if ( $username === '' ) {
			return $user;
		}

		$ip = LoginArmor::get_client_ip();

		if ( self::is_whitelisted( $ip ) ) {
			return $user;
		}

		if ( self::is_ip_locked( $ip ) ) {
			$remaining = self::get_remaining_lockout_seconds( $ip );
			$minutes   = max( 1, (int) ceil( $remaining / 60 ) );

			/**
			 * Fires when a login attempt is blocked due to IP lockout.
			 *
			 * @param string $ip       The blocked IP address.
			 * @param string $username The attempted username.
			 */
			do_action( 'login_armor_ip_blocked', $ip, $username );

			return new \WP_Error(
				'login_armor_locked_out',
				sprintf(
					/* translators: %d: Number of minutes remaining in lockout period. */
					__( '<strong>Error:</strong> Too many failed login attempts. Please try again in %d minutes.', 'login-armor' ),
					$minutes
				)
			);
		}

		if ( self::is_ip_in_blocked_subnet( $ip ) ) {
			do_action( 'login_armor_ip_blocked', $ip, $username );

			return new \WP_Error(
				'login_armor_subnet_blocked',
				__( '<strong>Access denied.</strong> Your network has been blocked by the site administrator.', 'login-armor' )
			);
		}

		return $user;
	}

	/**
	 * Record a failed login attempt and trigger lockout if threshold is reached.
	 *
	 * @param string $username The username that failed authentication.
	 */
	public function record_failed_attempt( string $username ): void {
		global $wpdb;

		$ip = LoginArmor::get_client_ip();

		if ( self::is_whitelisted( $ip ) ) {
			return;
		}

		// Do not record additional failures while already locked out.
		if ( self::is_ip_locked( $ip ) ) {
			return;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table, real-time write, no cache layer.
		$wpdb->insert(
			$wpdb->prefix . 'login_armor_attempts',
			[
				'ip'           => $ip,
				'username'     => sanitize_user( $username ),
				'attempt_time' => current_time( 'mysql', true ),
				'status'       => 'failed',
			],
			[ '%s', '%s', '%s', '%s' ]
		);

		// Check if this failure triggers a lockout.
		$allowed_retries = (int) get_option( 'login_armor_allowed_retries', 3 );
		$recent_failures = self::count_recent_failures( $ip );

		if ( $recent_failures >= $allowed_retries ) {
			$this->trigger_lockout( $ip );
		}
	}

	/**
	 * Reset attempts for an IP after a successful login.
	 *
	 * @param string   $user_login The username that logged in.
	 * @param \WP_User $user       The user object.
	 */
	public function reset_on_success( string $user_login, \WP_User $user ): void {
		global $wpdb;

		$ip = LoginArmor::get_client_ip();

		// Clear failed attempts for this IP.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table, real-time write, no cache layer.
		$deleted = (int) $wpdb->delete( $wpdb->prefix . 'login_armor_attempts', [ 'ip' => $ip, 'status' => 'failed' ], [ '%s', '%s' ] );

		/**
		 * Fires after failed login attempts have been cleared following a successful login.
		 *
		 * @param string   $ip         The IP address whose attempts were cleared.
		 * @param \WP_User $user       The user who logged in successfully.
		 * @param int      $deleted    Number of attempt rows removed.
		 */
		do_action( 'login_armor_attempts_cleared', $ip, $user, $deleted );
	}

	/**
	 * Customize the login error message to show remaining attempts.
	 *
	 * @param string $errors Current error message HTML.
	 * @return string
	 */
	public function filter_login_errors( string $errors ): string {
		$ip = LoginArmor::get_client_ip();

		if ( self::is_whitelisted( $ip ) || self::is_ip_locked( $ip ) ) {
			return $errors;
		}

		$allowed   = (int) get_option( 'login_armor_allowed_retries', 3 );
		$failures  = self::count_recent_failures( $ip );
		$remaining = max( 0, $allowed - $failures );

		if ( $remaining > 0 && $remaining < $allowed ) {
			$errors .= '<br>' . sprintf(
				/* translators: %d: Number of login attempts remaining before lockout. */
				__( '<strong>%d attempt(s) remaining</strong> before your IP is temporarily locked.', 'login-armor' ),
				$remaining
			);
		}

		return $errors;
	}

	/**
	 * Trigger a lockout for the given IP.
	 *
	 * @param string $ip IP address to lock out.
	 */
	private function trigger_lockout( string $ip ): void {
		global $wpdb;

		/**
		 * Fires just before an IP is locked out.
		 *
		 * @param string $ip The IP address about to be locked out.
		 */
		do_action( 'login_armor_before_lockout', $ip );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table, real-time write, no cache layer.
		$wpdb->insert(
			$wpdb->prefix . 'login_armor_attempts',
			[
				'ip'           => $ip,
				'username'     => '',
				'attempt_time' => current_time( 'mysql', true ),
				'status'       => 'lockout',
			],
			[ '%s', '%s', '%s', '%s' ]
		);

		$this->maybe_notify_admin( $ip );
	}

	/**
	 * Send an email notification to the admin if the lockout threshold is reached.
	 *
	 * @param string $ip The locked-out IP address.
	 */
	private function maybe_notify_admin( string $ip ): void {
		$threshold = (int) get_option( 'login_armor_notify_threshold', 5 );
		if ( $threshold <= 0 ) {
			return;
		}

		$lockout_count = self::count_lockouts( $ip, 48 * HOUR_IN_SECONDS );

		// Only notify exactly at the threshold to avoid spamming.
		if ( $lockout_count !== $threshold ) {
			return;
		}

		$notify_email = trim( (string) get_option( 'login_armor_notify_email', '' ) );
		if ( $notify_email === '' ) {
			$notify_email = get_option( 'admin_email' );
		}

		$subject = sprintf(
			/* translators: %s: Site name. */
			__( '[%s] LoginArmor: Multiple lockouts detected', 'login-armor' ),
			get_bloginfo( 'name' )
		);

		$message = sprintf(
			/* translators: 1: IP address, 2: Lockout count, 3: Site name. */
			__(
				"The IP address %1\$s has been locked out %2\$d times on %3\$s.\n\nThis may indicate a brute force attack. You can whitelist this IP or take further action from the LoginArmor settings page:\n%4\$s",
				'login-armor'
			),
			$ip,
			$lockout_count,
			get_bloginfo( 'name' ),
			admin_url( 'admin.php?page=login-armor&tab=limit' )
		);

		wp_mail( $notify_email, $subject, $message );
	}

	/**
	 * Check if an IP address is currently locked out.
	 *
	 * @param string $ip IP address.
	 */
	public static function is_ip_locked( string $ip ): bool {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table, real-time read, no cache layer.
		$last_lockout = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT attempt_time FROM {$wpdb->prefix}login_armor_attempts WHERE ip = %s AND status = 'lockout' ORDER BY attempt_time DESC LIMIT 1",
				$ip
			)
		);

		if ( ! $last_lockout ) {
			return false;
		}

		$effective_duration = self::get_effective_lockout_duration( $ip );
		$lockout_time       = strtotime( $last_lockout . ' UTC' );

		return time() < ( $lockout_time + $effective_duration );
	}

	/**
	 * Get the remaining lockout time in seconds for an IP.
	 *
	 * @param string $ip IP address.
	 */
	public static function get_remaining_lockout_seconds( string $ip ): int {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table, real-time read, no cache layer.
		$last_lockout = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT attempt_time FROM {$wpdb->prefix}login_armor_attempts WHERE ip = %s AND status = 'lockout' ORDER BY attempt_time DESC LIMIT 1",
				$ip
			)
		);

		if ( ! $last_lockout ) {
			return 0;
		}

		$effective_duration = self::get_effective_lockout_duration( $ip );
		$lockout_time       = strtotime( $last_lockout . ' UTC' );
		$remaining          = ( $lockout_time + $effective_duration ) - time();

		return max( 0, $remaining );
	}

	/**
	 * Get the effective lockout duration for an IP (short or long ban).
	 *
	 * @param string $ip IP address.
	 * @return int Duration in seconds.
	 */
	private static function get_effective_lockout_duration( string $ip ): int {
		$lockout_duration = (int) get_option( 'login_armor_lockout_duration', 20 );
		$max_lockouts     = (int) get_option( 'login_armor_max_lockouts', 4 );
		$long_duration    = (int) get_option( 'login_armor_long_duration', 24 );

		$lockout_count = self::count_lockouts( $ip, 48 * HOUR_IN_SECONDS );

		if ( $lockout_count >= $max_lockouts ) {
			return $long_duration * HOUR_IN_SECONDS;
		}

		return $lockout_duration * MINUTE_IN_SECONDS;
	}

	/**
	 * Count recent failed attempts for an IP since the last lockout.
	 *
	 * @param string $ip IP address.
	 */
	private static function count_recent_failures( string $ip ): int {
		global $wpdb;

		// Find the most recent lockout time for this IP.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table, real-time read, no cache layer.
		$last_lockout = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT attempt_time FROM {$wpdb->prefix}login_armor_attempts WHERE ip = %s AND status = 'lockout' ORDER BY attempt_time DESC LIMIT 1",
				$ip
			)
		);

		if ( $last_lockout ) {
			// Count failures since the last lockout.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table, real-time read, no cache layer.
			return (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$wpdb->prefix}login_armor_attempts WHERE ip = %s AND status = 'failed' AND attempt_time > %s",
					$ip,
					$last_lockout
				)
			);
		}

		// No previous lockout: count failures in the valid duration window.
		$valid_duration = (int) get_option( 'login_armor_valid_duration', 24 );
		$since          = gmdate( 'Y-m-d H:i:s', time() - $valid_duration * HOUR_IN_SECONDS );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table, real-time read, no cache layer.
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->prefix}login_armor_attempts WHERE ip = %s AND status = 'failed' AND attempt_time > %s",
				$ip,
				$since
			)
		);
	}

	/**
	 * Count lockout entries for an IP within a time window.
	 *
	 * @param string $ip      IP address.
	 * @param int    $seconds Time window in seconds.
	 */
	private static function count_lockouts( string $ip, int $seconds ): int {
		global $wpdb;

		$since = gmdate( 'Y-m-d H:i:s', time() - $seconds );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table, real-time read, no cache layer.
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->prefix}login_armor_attempts WHERE ip = %s AND status = 'lockout' AND attempt_time > %s",
				$ip,
				$since
			)
		);
	}

	/**
	 * Check if an IP is in the whitelist.
	 *
	 * @param string $ip IP address to check.
	 */
	public static function is_whitelisted( string $ip ): bool {
		// Localhost is always whitelisted.
		if ( in_array( $ip, [ '127.0.0.1', '::1' ], true ) ) {
			return true;
		}

		$whitelist = trim( (string) get_option( 'login_armor_whitelist_ips', '' ) );
		if ( $whitelist === '' ) {
			return false;
		}

		$ips = array_map( 'trim', explode( "\n", $whitelist ) );
		return in_array( $ip, $ips, true );
	}

	/**
	 * Unblock an IP by removing its lockout entries.
	 *
	 * @param string $ip IP address to unblock.
	 * @return int Number of deleted rows.
	 */
	public static function unblock_ip( string $ip ): int {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table, manual admin action.
		return (int) $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->prefix}login_armor_attempts WHERE ip = %s AND status IN ('lockout', 'failed')",
				$ip
			)
		);
	}

	/**
	 * Return the /24 (IPv4) or /64 (IPv6) subnet string for a given IP.
	 * Returns empty string if the input is not a valid IP.
	 */
	public static function subnet_of( string $ip ): string {
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return '';
		}
		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
			$parts = explode( '.', $ip );
			return $parts[0] . '.' . $parts[1] . '.' . $parts[2] . '.0/24';
		}
		$packed = @inet_pton( $ip ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- inet_pton emits a warning on invalid input that we already filtered.
		if ( false === $packed ) {
			return '';
		}
		$expanded = (string) inet_ntop( $packed );
		$groups   = explode( ':', $expanded );
		$prefix   = implode( ':', array_slice( $groups, 0, 4 ) );
		return $prefix . '::/64';
	}

	/**
	 * Return the list of currently blocked subnets.
	 *
	 * @return string[]
	 */
	public static function get_blocked_subnets(): array {
		$raw = get_option( 'login_armor_blocked_subnets', array() );
		if ( ! is_array( $raw ) ) {
			return array();
		}
		return array_values( array_unique( array_filter( $raw, 'is_string' ) ) );
	}

	/**
	 * Persist a new subnet in the blocklist. Duplicates are silently ignored.
	 */
	public static function add_blocked_subnet( string $subnet ): bool {
		if ( '' === $subnet ) {
			return false;
		}
		$current = self::get_blocked_subnets();
		if ( in_array( $subnet, $current, true ) ) {
			return true;
		}
		$current[] = $subnet;
		return update_option( 'login_armor_blocked_subnets', $current, false );
	}

	/**
	 * Remove a subnet from the blocklist.
	 */
	public static function remove_blocked_subnet( string $subnet ): bool {
		$current  = self::get_blocked_subnets();
		$filtered = array_values(
			array_filter(
				$current,
				static function ( $s ) use ( $subnet ) {
					return $s !== $subnet;
				}
			)
		);
		return update_option( 'login_armor_blocked_subnets', $filtered, false );
	}

	/**
	 * Check whether a given IP falls inside any currently blocked subnet.
	 */
	public static function is_ip_in_blocked_subnet( string $ip ): bool {
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return false;
		}
		$subnet = self::subnet_of( $ip );
		if ( '' === $subnet ) {
			return false;
		}
		return in_array( $subnet, self::get_blocked_subnets(), true );
	}

	/**
	 * Get a list of currently locked-out IP addresses.
	 *
	 * @return array<object{ip: string, last_lockout: string, lockout_count: int}>
	 */
	public static function get_locked_ips(): array {
		global $wpdb;

		$lockout_duration = (int) get_option( 'login_armor_lockout_duration', 20 );
		$max_lockouts     = (int) get_option( 'login_armor_max_lockouts', 4 );
		$long_duration    = (int) get_option( 'login_armor_long_duration', 24 );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table, admin UI real-time read.
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT ip, MAX(attempt_time) as last_lockout, COUNT(*) as lockout_count
				 FROM {$wpdb->prefix}login_armor_attempts
				 WHERE status = %s
				 AND attempt_time > DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d HOUR)
				 GROUP BY ip",
				'lockout',
				48
			)
		);

		$locked = [];
		foreach ( $results as $entry ) {
			$effective = $entry->lockout_count >= $max_lockouts
				? $long_duration * HOUR_IN_SECONDS
				: $lockout_duration * MINUTE_IN_SECONDS;

			$lockout_time = strtotime( $entry->last_lockout . ' UTC' );
			if ( time() < ( $lockout_time + $effective ) ) {
				$locked[] = $entry;
			}
		}

		return $locked;
	}

	/**
	 * Get the count of currently locked-out IPs.
	 */
	public static function get_locked_ips_count(): int {
		return count( self::get_locked_ips() );
	}
}
