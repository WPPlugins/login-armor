<?php
/**
 * Activity Log orchestrator.
 *
 * Checks if the module is enabled, creates the DB table on first enable,
 * instantiates all 6 loggers, and manages the daily purge cron.
 *
 * @package LoginArmor\ActivityLog
 * @since   2.1.0
 */

namespace LoginArmor\ActivityLog;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Activity Log module entry point.
 */
class ActivityLog {

	/** @var string Option key for module enabled state. */
	public const OPTION_ENABLED = 'login_armor_activity_enabled';

	/** @var string Option key for retention period in days. */
	public const OPTION_RETENTION = 'login_armor_activity_retention';

	/** @var string Cron hook name. */
	public const CRON_HOOK = 'login_armor_activity_purge';

	/**
	 * Constructor. Bails early if disabled — zero overhead.
	 */
	public function __construct() {
		if ( ! self::is_enabled() ) {
			return;
		}

		$this->init_loggers();

		// Daily purge cron.
		add_action( self::CRON_HOOK, [ self::class, 'purge' ] );
	}

	/**
	 * Check if the Activity Log module is enabled.
	 */
	public static function is_enabled(): bool {
		return (bool) get_option( self::OPTION_ENABLED, false );
	}

	/**
	 * Create the activity log database table.
	 *
	 * Called on first enable (not on plugin activation).
	 */
	public static function create_table(): void {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();
		$table           = $wpdb->prefix . 'login_armor_activity';

		$sql = "CREATE TABLE {$table} (
			id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id bigint(20) UNSIGNED NOT NULL,
			user_login varchar(60) NOT NULL,
			user_role varchar(30) NOT NULL,
			action varchar(50) NOT NULL,
			object_type varchar(30) NOT NULL,
			object_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
			object_name varchar(255) NOT NULL DEFAULT '',
			description text NOT NULL,
			ip varchar(100) NOT NULL DEFAULT '',
			log_time datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY log_time (log_time),
			KEY user_id_time (user_id, log_time),
			KEY object_type_time (object_type, log_time)
		) $charset_collate;";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/**
	 * Query activity logs with optional filters.
	 *
	 * @param array<string,string> $filters  Keys: object_type, user_id, period.
	 * @param int                  $per_page Results per page.
	 * @param int                  $offset   SQL offset.
	 * @return array<int,object>
	 */
	public static function get_logs( array $filters = [], int $per_page = 50, int $offset = 0 ): array {
		global $wpdb;

		$table  = $wpdb->prefix . 'login_armor_activity';
		$where  = [];
		$values = [];

		if ( ! empty( $filters['object_type'] ) ) {
			$where[]  = 'object_type = %s';
			$values[] = $filters['object_type'];
		}

		if ( ! empty( $filters['user_id'] ) ) {
			$where[]  = 'user_id = %d';
			$values[] = (int) $filters['user_id'];
		}

		if ( ! empty( $filters['period'] ) ) {
			$cutoff = self::period_to_cutoff( $filters['period'] );
			if ( $cutoff ) {
				$where[]  = 'log_time >= %s';
				$values[] = $cutoff;
			}
		}

		$sql = "SELECT * FROM {$table}";
		if ( ! empty( $where ) ) {
			$sql .= ' WHERE ' . implode( ' AND ', $where );
		}
		$sql .= ' ORDER BY log_time DESC, id DESC LIMIT %d OFFSET %d';

		$values[] = $per_page;
		$values[] = $offset;

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Dynamic query built safely with $wpdb->prepare().
		$sql = $wpdb->prepare( $sql, ...$values );

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Dynamic query built safely with $wpdb->prepare().
		return $wpdb->get_results( $sql );
	}

	/**
	 * Count activity logs matching filters.
	 *
	 * @param array<string,string> $filters Keys: object_type, user_id, period.
	 * @return int
	 */
	public static function count_logs( array $filters = [] ): int {
		global $wpdb;

		$table  = $wpdb->prefix . 'login_armor_activity';
		$where  = [];
		$values = [];

		if ( ! empty( $filters['object_type'] ) ) {
			$where[]  = 'object_type = %s';
			$values[] = $filters['object_type'];
		}

		if ( ! empty( $filters['user_id'] ) ) {
			$where[]  = 'user_id = %d';
			$values[] = (int) $filters['user_id'];
		}

		if ( ! empty( $filters['period'] ) ) {
			$cutoff = self::period_to_cutoff( $filters['period'] );
			if ( $cutoff ) {
				$where[]  = 'log_time >= %s';
				$values[] = $cutoff;
			}
		}

		$sql = "SELECT COUNT(*) FROM {$table}";
		if ( ! empty( $where ) ) {
			$sql .= ' WHERE ' . implode( ' AND ', $where );
		}

		if ( ! empty( $values ) ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Dynamic query built safely with $wpdb->prepare().
			$sql = $wpdb->prepare( $sql, ...$values );
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Dynamic query built safely with $wpdb->prepare().
		return (int) $wpdb->get_var( $sql );
	}

	/**
	 * Stream the filtered activity log as a CSV download to php://output.
	 *
	 * Caller must have already sent the Content-Type and Content-Disposition
	 * headers and called ob_end_clean(). Streams in batches of 500 to keep
	 * memory bounded on large logs.
	 *
	 * @param array<string,string> $filters Same keys as get_logs(): object_type, user_id, period.
	 */
	public static function export_csv_stream( array $filters = [] ): void {
		global $wpdb;

		$table  = $wpdb->prefix . 'login_armor_activity';
		$where  = [];
		$values = [];

		if ( ! empty( $filters['object_type'] ) ) {
			$where[]  = 'object_type = %s';
			$values[] = $filters['object_type'];
		}
		if ( ! empty( $filters['user_id'] ) ) {
			$where[]  = 'user_id = %d';
			$values[] = (int) $filters['user_id'];
		}
		if ( ! empty( $filters['period'] ) ) {
			$cutoff = self::period_to_cutoff( $filters['period'] );
			if ( $cutoff ) {
				$where[]  = 'log_time >= %s';
				$values[] = $cutoff;
			}
		}

		$where_sql = ! empty( $where ) ? ( 'WHERE ' . implode( ' AND ', $where ) ) : '';

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Streaming to php://output, WP_Filesystem does not support this.
		$handle = fopen( 'php://output', 'w' );
		if ( false === $handle ) {
			return;
		}

		// UTF-8 BOM so Excel opens the file as UTF-8 by default.
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Streaming to php://output, WP_Filesystem does not support this.
		fwrite( $handle, "\xEF\xBB\xBF" );

		fputcsv(
			$handle,
			[ 'id', 'log_time_utc', 'user_login', 'user_role', 'action', 'object_type', 'object_id', 'object_name', 'description', 'ip' ]
		);

		$batch_size = 500;
		$offset     = 0;

		while ( true ) {
			$batch_params   = $values;
			$batch_params[] = $batch_size;
			$batch_params[] = $offset;

			$sql = "SELECT id, log_time, user_login, user_role, action, object_type, object_id, object_name, description, ip FROM {$table} {$where_sql} ORDER BY log_time ASC, id ASC LIMIT %d OFFSET %d";

			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Dynamic query built safely with $wpdb->prepare(); $where_sql is a static string built from a whitelist of column names.
			$rows = $wpdb->get_results( $wpdb->prepare( $sql, ...$batch_params ) );

			if ( empty( $rows ) ) {
				break;
			}

			foreach ( $rows as $row ) {
				fputcsv(
					$handle,
					[
						(int) $row->id,
						(string) $row->log_time,
						(string) $row->user_login,
						(string) $row->user_role,
						(string) $row->action,
						(string) $row->object_type,
						(int) $row->object_id,
						(string) $row->object_name,
						(string) $row->description,
						(string) $row->ip,
					]
				);
			}

			if ( count( $rows ) < $batch_size ) {
				break;
			}
			$offset += $batch_size;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Streaming to php://output, WP_Filesystem does not support this.
		fclose( $handle );
	}

	/**
	 * Purge activity logs older than the retention period.
	 *
	 * @param int|null $days Override retention days. Null = use option.
	 * @return int Number of rows deleted.
	 */
	public static function purge( ?int $days = null ): int {
		global $wpdb;

		if ( $days === null ) {
			$days = (int) get_option( self::OPTION_RETENTION, 90 );
		}
		if ( $days <= 0 ) {
			return 0;
		}

		$cutoff = gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		return (int) $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->prefix}login_armor_activity WHERE log_time < %s",
				$cutoff
			)
		);
	}

	/**
	 * Get list of admin/editor users for the filter dropdown.
	 *
	 * @return array<int,object> Each with ->ID, ->user_login, ->display_name.
	 */
	public static function get_admin_users(): array {
		$users = get_users( [
			'role__in' => [ 'administrator', 'editor' ],
			'orderby'  => 'display_name',
			'order'    => 'ASC',
			'fields'   => [ 'ID', 'user_login', 'display_name' ],
		] );
		return $users;
	}

	// ── Private ─────────────────────────────────────────────────────

	/**
	 * Instantiate and register all loggers.
	 */
	private function init_loggers(): void {
		$dir = __DIR__ . '/Loggers/';

		require_once __DIR__ . '/ActivityLogger.php';
		require_once $dir . 'UserLogger.php';
		require_once $dir . 'PostLogger.php';
		require_once $dir . 'MediaLogger.php';
		require_once $dir . 'PluginLogger.php';
		require_once $dir . 'ThemeLogger.php';
		require_once $dir . 'OptionLogger.php';
		require_once $dir . 'TwoFactorLogger.php';

		$loggers = [
			new Loggers\UserLogger(),
			new Loggers\PostLogger(),
			new Loggers\MediaLogger(),
			new Loggers\PluginLogger(),
			new Loggers\ThemeLogger(),
			new Loggers\OptionLogger(),
			new Loggers\TwoFactorLogger(),
		];

		foreach ( $loggers as $logger ) {
			$logger->register();
		}
	}

	/**
	 * Convert a period filter value to a UTC cutoff datetime string.
	 *
	 * @param string $period One of: 'today', '7d', '30d'.
	 * @return string|null UTC datetime string or null if invalid.
	 */
	private static function period_to_cutoff( string $period ): ?string {
		return match ( $period ) {
			'today' => gmdate( 'Y-m-d 00:00:00' ),
			'7d'    => gmdate( 'Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS ),
			'30d'   => gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS ),
			default => null,
		};
	}
}
