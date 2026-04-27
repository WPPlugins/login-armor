<?php
/**
 * WP-CLI commands for LoginArmor.
 *
 * Registered behind defined('WP_CLI') guard. All commands are thin
 * controllers delegating to existing module classes.
 *
 * @package LoginArmor
 * @since   2.0.0
 */

namespace LoginArmor\CLI;

use LoginArmor\Detection\Incident;
use LoginArmor\HideLogin;
use LoginArmor\LimitLogin;
use LoginArmor\LoginArmor;
use LoginArmor\Hardening;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manage the LoginArmor security plugin.
 */
class Commands extends \WP_CLI_Command {

	/**
	 * Display overall plugin status.
	 *
	 * ## EXAMPLES
	 *
	 *     wp login-armor status
	 *
	 * @param array<int,string>    $args       Positional arguments (unused).
	 * @param array<string,string> $assoc_args Named arguments (unused).
	 */
	public function status( array $args, array $assoc_args ): void {
		// Hide Login.
		$hide_enabled = HideLogin::is_enabled();
		$hide_slug    = (string) get_option( HideLogin::OPTION_SLUG, '' );
		if ( $hide_enabled && $hide_slug !== '' ) {
			\WP_CLI::line( \WP_CLI::colorize( 'Hide Login:     %GON%n (slug: ' . $hide_slug . ')' ) );
		} else {
			\WP_CLI::line( \WP_CLI::colorize( 'Hide Login:     %ROFF%n' ) );
		}

		// Brute Force.
		$limit_enabled = (bool) get_option( 'login_armor_limit_enabled', true );
		if ( $limit_enabled ) {
			$retries   = (int) get_option( 'login_armor_allowed_retries', 4 );
			$lockout   = (int) get_option( 'login_armor_lockout_duration', 20 );
			$max_lock  = (int) get_option( 'login_armor_max_lockouts', 4 );
			$long      = (int) get_option( 'login_armor_long_duration', 24 );
			$ip_method = (string) get_option( 'login_armor_ip_method', 'REMOTE_ADDR' );
			\WP_CLI::line( \WP_CLI::colorize(
				sprintf( 'Brute Force:    %%GON%%n (%d retries, %dmin lockout, %d max → %dh ban, IP: %s)', $retries, $lockout, $max_lock, $long, $ip_method )
			) );
		} else {
			\WP_CLI::line( \WP_CLI::colorize( 'Brute Force:    %ROFF%n' ) );
		}

		// Detection.
		$detect_enabled = (bool) get_option( 'login_armor_detection_enabled', true );
		if ( $detect_enabled ) {
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- CLI status read.
			$active_count = (int) $wpdb->get_var(
				"SELECT COUNT(*) FROM {$wpdb->prefix}login_armor_incidents WHERE status = 'active'"
			);
			\WP_CLI::line( \WP_CLI::colorize(
				sprintf( 'Detection:      %%GON%%n (%d active incident%s)', $active_count, $active_count !== 1 ? 's' : '' )
			) );
		} else {
			\WP_CLI::line( \WP_CLI::colorize( 'Detection:      %ROFF%n' ) );
		}

		// Hardening.
		$settings = Hardening::get_settings();
		$total    = count( $settings );
		$on       = count( array_filter( $settings ) );
		$pct      = $total > 0 ? (int) round( $on / $total * 100 ) : 0;
		\WP_CLI::line( sprintf( 'Hardening:      %d/%d (score: %d%%)', $on, $total, $pct ) );

		// Notifications.
		$notif_channel = (string) get_option( 'login_armor_notif_channel', 'disabled' );
		if ( 'disabled' !== $notif_channel ) {
			$min_sev    = (int) get_option( 'login_armor_notif_min_severity', 2 );
			$sev_labels = [ 1 => 'low', 2 => 'medium', 3 => 'high', 4 => 'critical' ];
			$sev_label  = $sev_labels[ $min_sev ] ?? 'medium';
			\WP_CLI::line( \WP_CLI::colorize(
				sprintf( 'Notifications:  %%GON%%n (%s, severity >= %s)', ucfirst( $notif_channel ), $sev_label )
			) );
		} else {
			\WP_CLI::line( \WP_CLI::colorize( 'Notifications:  %ROFF%n' ) );
		}

		// Activity Log.
		$activity_on = (bool) get_option( 'login_armor_activity_enabled', false );
		if ( $activity_on ) {
			$retention = (int) get_option( 'login_armor_activity_retention', 90 );
			\WP_CLI::line( \WP_CLI::colorize(
				sprintf( 'Activity Log:   %%GON%%n (retention: %dd)', $retention )
			) );
		} else {
			\WP_CLI::line( \WP_CLI::colorize( 'Activity Log:   %ROFF%n' ) );
		}
	}

	/**
	 * Reset or change the Hide Login slug.
	 *
	 * ## OPTIONS
	 *
	 * [--slug=<slug>]
	 * : Custom slug to set. If omitted, a random slug is generated.
	 *
	 * [--yes]
	 * : Skip confirmation prompt.
	 *
	 * ## EXAMPLES
	 *
	 *     wp login-armor reset-slug
	 *     wp login-armor reset-slug --slug=my-secret-login
	 *
	 * @subcommand reset-slug
	 * @param array<int,string>    $args       Positional arguments (unused).
	 * @param array<string,string> $assoc_args Named arguments.
	 */
	public function reset_slug( array $args, array $assoc_args ): void {
		if ( isset( $assoc_args['slug'] ) ) {
			$slug = sanitize_title( $assoc_args['slug'] );
			if ( '' === $slug ) {
				\WP_CLI::error( 'Invalid slug.' );
			}
			if ( in_array( $slug, HideLogin::RESERVED_SLUGS, true ) ) {
				\WP_CLI::error( sprintf( 'The slug "%s" is reserved and cannot be used.', $slug ) );
			}
			// Check page/post collision.
			$collision = get_page_by_path( $slug );
			if ( $collision instanceof \WP_Post ) {
				\WP_CLI::error( sprintf( 'The slug "%s" conflicts with an existing page/post (ID %d).', $slug, $collision->ID ) );
			}
		} else {
			$slug = $this->generate_random_slug();
		}

		\WP_CLI::confirm( 'This will change your login URL. The old URL will stop working. Continue?', $assoc_args );

		update_option( HideLogin::OPTION_SLUG, $slug );
		\WP_CLI::success( sprintf( 'Login URL changed to: %s', home_url( '/' . $slug ) ) );
	}

	/**
	 * Unblock a locked-out IP address.
	 *
	 * ## OPTIONS
	 *
	 * <ip>
	 * : The IP address to unblock.
	 *
	 * ## EXAMPLES
	 *
	 *     wp login-armor unblock 192.168.1.100
	 *
	 * @param array<int,string>    $args       Positional arguments.
	 * @param array<string,string> $assoc_args Named arguments (unused).
	 */
	public function unblock( array $args, array $assoc_args ): void {
		$ip = $args[0] ?? '';
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			\WP_CLI::error( 'Invalid IP address.' );
		}

		$deleted = LimitLogin::unblock_ip( $ip );

		if ( $deleted > 0 ) {
			\WP_CLI::success( sprintf( 'IP %s has been unblocked (%d record%s removed).', $ip, $deleted, $deleted > 1 ? 's' : '' ) );
		} else {
			\WP_CLI::warning( sprintf( 'IP %s was not blocked.', $ip ) );
		}
	}

	/**
	 * Manage the IP safelist.
	 *
	 * ## OPTIONS
	 *
	 * <action>
	 * : Action to perform: add, remove, or list.
	 *
	 * [<ip>]
	 * : The IP address (required for add/remove).
	 *
	 * [--format=<format>]
	 * : Output format for 'list'. Default: table.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - json
	 *   - csv
	 *   - yaml
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp login-armor whitelist list
	 *     wp login-armor whitelist add 10.0.0.1
	 *     wp login-armor whitelist remove 10.0.0.1
	 *
	 * @param array<int,string>    $args       Positional arguments.
	 * @param array<string,string> $assoc_args Named arguments.
	 */
	public function whitelist( array $args, array $assoc_args ): void {
		$action = $args[0] ?? '';

		match ( $action ) {
			'add'    => $this->do_whitelist_add( $args[1] ?? '' ),
			'remove' => $this->do_whitelist_remove( $args[1] ?? '' ),
			'list'   => $this->do_whitelist_list( $assoc_args ),
			default  => \WP_CLI::error( "Unknown whitelist action '{$action}'. Use 'add', 'remove', or 'list'." ),
		};
	}

	/**
	 * Manage security incidents.
	 *
	 * ## OPTIONS
	 *
	 * <action>
	 * : Action to perform: list or resolve.
	 *
	 * [<id>]
	 * : Incident ID (required for resolve).
	 *
	 * [--status=<status>]
	 * : Filter by status (for list). Default: all.
	 *
	 * [--pattern=<pattern>]
	 * : Filter by pattern (for list).
	 *
	 * [--format=<format>]
	 * : Output format for list. Default: table.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - json
	 *   - csv
	 *   - yaml
	 * ---
	 *
	 * [--fields=<fields>]
	 * : Limit output to specific fields (comma-separated).
	 *
	 * ## EXAMPLES
	 *
	 *     wp login-armor incidents list
	 *     wp login-armor incidents list --status=active --format=json
	 *     wp login-armor incidents resolve 42
	 *
	 * @param array<int,string>    $args       Positional arguments.
	 * @param array<string,string> $assoc_args Named arguments.
	 */
	public function incidents( array $args, array $assoc_args ): void {
		$action = $args[0] ?? '';

		match ( $action ) {
			'list'    => $this->do_incidents_list( $assoc_args ),
			'resolve' => $this->do_incidents_resolve( $args[1] ?? '' ),
			default   => \WP_CLI::error( "Unknown incidents action '{$action}'. Use 'list' or 'resolve'." ),
		};
	}

	/**
	 * Purge old logs, attempts, and resolved incidents.
	 *
	 * ## OPTIONS
	 *
	 * [--days=<days>]
	 * : Override the configured retention period (in days).
	 *
	 * [--yes]
	 * : Skip confirmation prompt.
	 *
	 * ## EXAMPLES
	 *
	 *     wp login-armor purge-logs
	 *     wp login-armor purge-logs --days=30 --yes
	 *
	 * @subcommand purge-logs
	 * @param array<int,string>    $args       Positional arguments (unused).
	 * @param array<string,string> $assoc_args Named arguments.
	 */
	public function purge_logs( array $args, array $assoc_args ): void {
		$days = isset( $assoc_args['days'] ) ? (int) $assoc_args['days'] : null;

		if ( $days !== null && $days <= 0 ) {
			\WP_CLI::error( 'The --days value must be a positive integer.' );
		}

		$display_days = $days ?? (int) get_option( 'login_armor_log_retention_days',
			(int) get_option( 'login_armor_logs_auto_purge', 90 )
		);

		\WP_CLI::confirm(
			sprintf( 'This will permanently delete logs older than %d days. Continue?', $display_days ),
			$assoc_args
		);

		$deleted = LoginArmor::do_purge( $days );
		\WP_CLI::success( sprintf( '%d record%s deleted.', $deleted, $deleted !== 1 ? 's' : '' ) );
	}

	/**
	 * View recent activity log entries.
	 *
	 * ## OPTIONS
	 *
	 * <action>
	 * : Action to perform: list.
	 *
	 * [--limit=<limit>]
	 * : Number of entries to show. Default: 20.
	 *
	 * [--user=<user_login>]
	 * : Filter by user login.
	 *
	 * [--type=<type>]
	 * : Filter by object type (post, user, media, plugin, theme, option).
	 *
	 * [--format=<format>]
	 * : Output format. Default: table.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - json
	 *   - csv
	 *   - yaml
	 * ---
	 *
	 * [--fields=<fields>]
	 * : Limit output to specific fields (comma-separated).
	 *
	 * ## EXAMPLES
	 *
	 *     wp login-armor activity list
	 *     wp login-armor activity list --type=plugin --limit=50
	 *     wp login-armor activity list --user=admin --format=json
	 *
	 * @param array<int,string>    $args       Positional arguments.
	 * @param array<string,string> $assoc_args Named arguments.
	 */
	public function activity( array $args, array $assoc_args ): void {
		$action = $args[0] ?? '';

		if ( 'list' !== $action ) {
			\WP_CLI::error( "Unknown activity action '{$action}'. Use 'list'." );
		}

		require_once LOGIN_ARMOR_DIR . 'includes/ActivityLog/ActivityLog.php';

		if ( ! \LoginArmor\ActivityLog\ActivityLog::is_enabled() ) {
			\WP_CLI::error( 'Activity Log module is disabled. Enable it in Settings first.' );
		}

		$limit = isset( $assoc_args['limit'] ) ? absint( $assoc_args['limit'] ) : 20;
		if ( $limit <= 0 ) {
			$limit = 20;
		}

		$filters = [];
		if ( isset( $assoc_args['type'] ) ) {
			$filters['object_type'] = $assoc_args['type'];
		}

		if ( isset( $assoc_args['user'] ) ) {
			$user = get_user_by( 'login', $assoc_args['user'] );
			if ( ! $user ) {
				\WP_CLI::error( sprintf( 'User "%s" not found.', $assoc_args['user'] ) );
			}
			$filters['user_id'] = (string) $user->ID;
		}

		$rows = \LoginArmor\ActivityLog\ActivityLog::get_logs( $filters, $limit, 0 );

		if ( empty( $rows ) ) {
			\WP_CLI::log( 'No activity entries found.' );
			return;
		}

		$items = array_map( static function ( $row ) {
			return [
				'id'          => $row->id,
				'log_time'    => $row->log_time,
				'user_login'  => $row->user_login,
				'user_role'   => $row->user_role,
				'action'      => $row->action,
				'object_type' => $row->object_type,
				'object_name' => $row->object_name,
				'description' => $row->description,
				'ip'          => $row->ip,
			];
		}, $rows );

		$default_fields = [ 'id', 'log_time', 'user_login', 'action', 'object_type', 'object_name', 'ip' ];
		$formatter      = new \WP_CLI\Formatter( $assoc_args, $default_fields );
		$formatter->display_items( $items );
	}

	// ── Private helpers ──────────────────────────────────────────────

	/**
	 * Generate a random slug using the HideLogin alphabet.
	 */
	private function generate_random_slug(): string {
		$slug     = '';
		$alphabet = HideLogin::SLUG_ALPHABET;
		$length   = HideLogin::SLUG_LENGTH;
		$max      = strlen( $alphabet ) - 1;

		for ( $i = 0; $i < $length; $i++ ) {
			$slug .= $alphabet[ random_int( 0, $max ) ];
		}

		return $slug;
	}

	/**
	 * Parse the whitelist option into an array of IPs.
	 *
	 * @return string[]
	 */
	private function get_whitelist(): array {
		$raw = (string) get_option( 'login_armor_whitelist_ips', '' );
		if ( '' === $raw ) {
			return [];
		}
		return array_values( array_filter( array_map( 'trim', explode( "\n", $raw ) ) ) );
	}

	/**
	 * Persist the whitelist array back to the option.
	 *
	 * @param string[] $ips List of IPs.
	 */
	private function save_whitelist( array $ips ): void {
		update_option( 'login_armor_whitelist_ips', implode( "\n", $ips ) );
	}

	/**
	 * Add an IP to the safelist.
	 *
	 * @param string $ip IP address to add.
	 */
	private function do_whitelist_add( string $ip ): void {
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			\WP_CLI::error( 'Invalid IP address.' );
		}

		$list = $this->get_whitelist();
		if ( in_array( $ip, $list, true ) ) {
			\WP_CLI::error( sprintf( 'IP %s is already in the safelist.', $ip ) );
		}

		$list[] = $ip;
		$this->save_whitelist( $list );
		\WP_CLI::success( sprintf( 'IP %s added to safelist.', $ip ) );
	}

	/**
	 * Remove an IP from the safelist.
	 *
	 * @param string $ip IP address to remove.
	 */
	private function do_whitelist_remove( string $ip ): void {
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			\WP_CLI::error( 'Invalid IP address.' );
		}

		$list = $this->get_whitelist();
		$key  = array_search( $ip, $list, true );

		if ( false === $key ) {
			\WP_CLI::warning( sprintf( 'IP %s was not in the safelist.', $ip ) );
			return;
		}

		unset( $list[ $key ] );
		$this->save_whitelist( array_values( $list ) );
		\WP_CLI::success( sprintf( 'IP %s removed from safelist.', $ip ) );
	}

	/**
	 * List all safelist IPs.
	 *
	 * @param array<string,string> $assoc_args Named arguments.
	 */
	private function do_whitelist_list( array $assoc_args ): void {
		$list = $this->get_whitelist();

		if ( empty( $list ) ) {
			\WP_CLI::log( 'Safelist is empty.' );
			return;
		}

		$items = array_map( static fn( string $ip ) => [ 'ip' => $ip ], $list );

		$formatter = new \WP_CLI\Formatter( $assoc_args, [ 'ip' ] );
		$formatter->display_items( $items );
	}

	/**
	 * List incidents with optional filters.
	 *
	 * @param array<string,string> $assoc_args Named arguments.
	 */
	private function do_incidents_list( array $assoc_args ): void {
		global $wpdb;

		$where  = [];
		$values = [];

		if ( isset( $assoc_args['status'] ) ) {
			$where[]  = 'status = %s';
			$values[] = $assoc_args['status'];
		}

		if ( isset( $assoc_args['pattern'] ) ) {
			$where[]  = 'pattern = %s';
			$values[] = $assoc_args['pattern'];
		}

		$sql = "SELECT id, pattern, severity, status, ip, target_username, events_count, unique_ips, started_at, last_seen_at FROM {$wpdb->prefix}login_armor_incidents";

		if ( ! empty( $where ) ) {
			$sql .= ' WHERE ' . implode( ' AND ', $where );
		}

		$sql .= ' ORDER BY last_seen_at DESC';

		if ( ! empty( $values ) ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Dynamic query built safely with $wpdb->prepare().
			$sql = $wpdb->prepare( $sql, ...$values );
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Dynamic query built safely with $wpdb->prepare().
		$rows = $wpdb->get_results( $sql, ARRAY_A );

		if ( empty( $rows ) ) {
			\WP_CLI::log( 'No incidents found.' );
			return;
		}

		$default_fields = [ 'id', 'pattern', 'severity', 'status', 'ip', 'target_username', 'events_count', 'unique_ips', 'started_at', 'last_seen_at' ];
		$formatter      = new \WP_CLI\Formatter( $assoc_args, $default_fields );
		$formatter->display_items( $rows );
	}

	/**
	 * Resolve an incident by ID.
	 *
	 * @param string $id_raw Incident ID as string from CLI args.
	 */
	private function do_incidents_resolve( string $id_raw ): void {
		$id = (int) $id_raw;
		if ( $id <= 0 ) {
			\WP_CLI::error( 'Please provide a valid incident ID.' );
		}

		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- CLI action on custom table.
		$current_status = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT status FROM {$wpdb->prefix}login_armor_incidents WHERE id = %d",
				$id
			)
		);

		if ( null === $current_status ) {
			\WP_CLI::error( sprintf( 'Incident #%d not found.', $id ) );
		}

		if ( 'active' !== $current_status ) {
			\WP_CLI::error( sprintf( 'Incident #%d is already %s.', $id, $current_status ) );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- CLI action on custom table.
		$wpdb->update(
			$wpdb->prefix . 'login_armor_incidents',
			[ 'status' => 'resolved' ],
			[ 'id' => $id ],
			[ '%s' ],
			[ '%d' ]
		);

		\WP_CLI::success( sprintf( 'Incident #%d marked as resolved.', $id ) );
	}
}
