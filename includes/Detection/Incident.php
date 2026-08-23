<?php
/**
 * Incident model for the LoginArmor detection engine.
 *
 * @package LoginArmor
 * @since   2.0.0
 */

namespace LoginArmor\Detection;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Represents one classified attack pattern occurrence.
 * All properties are public for simplicity — this is a data transfer object
 * plus a few static CRUD helpers, not a heavy ORM entity.
 */
class Incident {

	public const PATTERN_BRUTE_FORCE               = 'brute_force';
	public const PATTERN_CREDENTIAL_STUFFING       = 'credential_stuffing';
	public const PATTERN_ENUMERATION               = 'enumeration';
	public const PATTERN_DISTRIBUTED               = 'distributed';
	public const PATTERN_POST_COMPROMISE           = 'post_compromise';
	public const PATTERN_RESERVED_USERNAME_PROBE   = 'reserved_username_probe';
	public const PATTERN_BOT_HONEYPOT_CAUGHT       = 'bot_honeypot_caught';
	public const PATTERN_2FA_RECOVERY_REQUESTED    = '2fa_recovery_requested';
	public const PATTERN_FIREWALL_BLOCK            = 'firewall_block';
	public const PATTERN_POW_FAILED                = 'pow_failed';

	public const SEVERITY_LOW      = 1;
	public const SEVERITY_MEDIUM   = 2;
	public const SEVERITY_HIGH     = 3;
	public const SEVERITY_CRITICAL = 4;

	public const STATUS_ACTIVE   = 'active';
	public const STATUS_RESOLVED = 'resolved';
	public const STATUS_IGNORED  = 'ignored';

	/**
	 * Map a severity level to its canonical lowercase slug.
	 *
	 * Single source of truth for severity naming: presentation layers
	 * (uppercase tokens, CSS suffixes, translated labels) derive from it
	 * instead of re-declaring the SEVERITY_* → name mapping.
	 *
	 * @param int $severity One of the SEVERITY_* constants.
	 * @return string 'critical' | 'high' | 'medium' | 'low'.
	 */
	public static function severity_slug( int $severity ): string {
		switch ( $severity ) {
			case self::SEVERITY_CRITICAL:
				return 'critical';
			case self::SEVERITY_HIGH:
				return 'high';
			case self::SEVERITY_MEDIUM:
				return 'medium';
			default:
				return 'low';
		}
	}

	// Entry point the events were observed on. 'login_form' is the historical
	// default (wp-login.php / hidden slug); 'xmlrpc' and 'rest' bypass Hide Login.
	public const VECTOR_LOGIN_FORM = 'login_form';
	public const VECTOR_XMLRPC     = 'xmlrpc';
	public const VECTOR_REST       = 'rest';

	public int    $id               = 0;
	public string $pattern          = '';
	public int    $severity         = self::SEVERITY_LOW;
	public string $started_at       = '';
	public string $last_seen_at     = '';
	public string $ip               = '';
	public string $subnet           = '';
	public string $target_username  = '';
	public int    $events_count     = 0;
	public int    $unique_ips       = 0;
	public int    $unique_usernames = 0;
	public string $status           = self::STATUS_ACTIVE;
	public string $vector           = self::VECTOR_LOGIN_FORM;

	/**
	 * Get the incidents table name.
	 */
	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'login_armor_incidents';
	}

	/**
	 * Insert a new incident row and return its ID. Returns 0 on failure.
	 */
	public function insert(): int {
		global $wpdb;

		$now  = current_time( 'mysql', true );
		$data = array(
			'pattern'          => $this->pattern,
			'severity'         => $this->severity,
			'started_at'       => $this->started_at !== '' ? $this->started_at : $now,
			'last_seen_at'     => $this->last_seen_at !== '' ? $this->last_seen_at : $now,
			'ip'               => $this->ip,
			'subnet'           => $this->subnet,
			'target_username'  => $this->target_username,
			'events_count'     => $this->events_count,
			'unique_ips'       => $this->unique_ips,
			'unique_usernames' => $this->unique_usernames,
			'status'           => $this->status,
			'vector'           => $this->vector,
		);
		$formats = array( '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%s', '%s' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table, incident creation.
		$ok = $wpdb->insert( self::table(), $data, $formats );
		if ( ! $ok ) {
			return 0;
		}
		$this->id = (int) $wpdb->insert_id;
		return $this->id;
	}

	/**
	 * Find an active incident matching the given pattern and key within
	 * the cooldown window (default 1h). Returns null if none found.
	 *
	 * @param string $pattern           One of PATTERN_* constants.
	 * @param string $key               IP or username value to match.
	 * @param string $key_col           Column to match: 'ip', 'subnet' or 'target_username'.
	 * @param int    $cooldown_minutes  Cooldown window in minutes.
	 */
	public static function find_active( string $pattern, string $key, string $key_col = 'ip', int $cooldown_minutes = 60 ): ?self {
		global $wpdb;

		if ( ! in_array( $key_col, array( 'ip', 'subnet', 'target_username' ), true ) ) {
			return null;
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( 'ip' === $key_col ) {
			$row = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT * FROM {$wpdb->prefix}login_armor_incidents WHERE pattern = %s AND ip = %s AND status = %s AND last_seen_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d MINUTE) ORDER BY last_seen_at DESC LIMIT 1",
					$pattern,
					$key,
					self::STATUS_ACTIVE,
					$cooldown_minutes
				)
			);
		} elseif ( 'subnet' === $key_col ) {
			$row = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT * FROM {$wpdb->prefix}login_armor_incidents WHERE pattern = %s AND subnet = %s AND status = %s AND last_seen_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d MINUTE) ORDER BY last_seen_at DESC LIMIT 1",
					$pattern,
					$key,
					self::STATUS_ACTIVE,
					$cooldown_minutes
				)
			);
		} else {
			$row = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT * FROM {$wpdb->prefix}login_armor_incidents WHERE pattern = %s AND target_username = %s AND status = %s AND last_seen_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d MINUTE) ORDER BY last_seen_at DESC LIMIT 1",
					$pattern,
					$key,
					self::STATUS_ACTIVE,
					$cooldown_minutes
				)
			);
		}
		// phpcs:enable

		if ( ! $row ) {
			return null;
		}
		return self::from_row( $row );
	}

	/**
	 * Update mutable fields (last_seen_at, counts, severity, status) on an existing row.
	 */
	public function update(): bool {
		global $wpdb;
		if ( 0 === $this->id ) {
			return false;
		}

		$data = array(
			'last_seen_at'     => $this->last_seen_at,
			'events_count'     => $this->events_count,
			'unique_ips'       => $this->unique_ips,
			'unique_usernames' => $this->unique_usernames,
			'severity'         => $this->severity,
			'status'           => $this->status,
			'vector'           => $this->vector,
		);
		$formats = array( '%s', '%d', '%d', '%d', '%d', '%s', '%s' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table, incident update.
		$ok = $wpdb->update( self::table(), $data, array( 'id' => $this->id ), $formats, array( '%d' ) );
		return false !== $ok;
	}

	/**
	 * Atomically record one additional occurrence on an existing incident.
	 *
	 * @param int    $severity      Minimum severity after the update.
	 * @param int    $events_floor  Minimum event count from current metrics.
	 * @param int    $ips_floor     Minimum unique IP count.
	 * @param int    $users_floor   Minimum unique username count.
	 * @param string $vector        Current entry vector.
	 */
	public function increment_occurrence( int $severity, int $events_floor = 0, int $ips_floor = 0, int $users_floor = 0, string $vector = '' ): bool {
		global $wpdb;
		if ( $this->id <= 0 ) {
			return false;
		}
		$now    = current_time( 'mysql', true );
		$vector = '' === $vector ? $this->vector : $vector;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic incident aggregation.
		$updated = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->prefix}login_armor_incidents
				SET last_seen_at = %s,
					events_count = GREATEST(events_count + 1, %d),
					unique_ips = GREATEST(unique_ips, %d),
					unique_usernames = GREATEST(unique_usernames, %d),
					severity = GREATEST(severity, %d),
					`vector` = %s
				WHERE id = %d",
				$now,
				max( 0, $events_floor ),
				max( 0, $ips_floor ),
				max( 0, $users_floor ),
				$severity,
				$vector,
				$this->id
			)
		);
		if ( false === $updated ) {
			return false;
		}
		$this->last_seen_at     = $now;
		$this->events_count     = max( $this->events_count + 1, $events_floor );
		$this->unique_ips       = max( $this->unique_ips, $ips_floor );
		$this->unique_usernames = max( $this->unique_usernames, $users_floor );
		$this->severity         = max( $this->severity, $severity );
		$this->vector           = $vector;
		return true;
	}

	/**
	 * Get all active incidents, optionally filtered.
	 *
	 * @param int $limit Max rows to return.
	 * @return self[]
	 */
	public static function get_active( int $limit = 50 ): array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table, active incidents list.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}login_armor_incidents WHERE status = %s ORDER BY last_seen_at DESC LIMIT %d",
				self::STATUS_ACTIVE,
				$limit
			)
		);

		$out = array();
		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$out[] = self::from_row( $row );
			}
		}
		return $out;
	}

	/**
	 * Aggregate stats over EVERY active incident (not just a displayed subset).
	 *
	 * The dashboard shows only the 3 most-recent active incidents, but the
	 * headline threat level and the "active incidents" counter must reflect the
	 * whole active set: a lone CRITICAL incident that is older than three recent
	 * LOW ones would otherwise fall out of the displayed list and silently drop
	 * the dashboard back to "NORMAL" (finding P1). COUNT/MAX run server-side over
	 * all active rows so the summary never depends on the display LIMIT.
	 *
	 * `severity` is a TINYINT UNSIGNED column, so MAX() is a true numeric
	 * maximum (no lexical-ordering pitfall).
	 *
	 * @return array{count:int, max_severity:int}
	 */
	public static function get_active_summary(): array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table, dashboard aggregate.
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT COUNT(*) AS active_count, COALESCE(MAX(severity), 0) AS max_severity FROM {$wpdb->prefix}login_armor_incidents WHERE status = %s",
				self::STATUS_ACTIVE
			)
		);

		return array(
			'count'        => $row ? (int) $row->active_count : 0,
			'max_severity' => $row ? (int) $row->max_severity : 0,
		);
	}

	/**
	 * Resolve an incident by id (mark it as resolved).
	 */
	public static function resolve( int $id ): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table, admin action.
		return false !== $wpdb->update( self::table(), array( 'status' => self::STATUS_RESOLVED ), array( 'id' => $id ), array( '%s' ), array( '%d' ) );
	}

	/**
	 * Ignore an incident by id.
	 */
	public static function ignore( int $id ): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table, admin action.
		return false !== $wpdb->update( self::table(), array( 'status' => self::STATUS_IGNORED ), array( 'id' => $id ), array( '%s' ), array( '%d' ) );
	}

	/**
	 * Set a new status on many incidents at once.
	 *
	 * Applies to every selected incident regardless of its current status, so
	 * a "Select all → Mark resolved/Ignore" works on resolved/ignored rows too
	 * (e.g. bulk-ignoring a pile of already-resolved incidents to declutter).
	 * IDs are cast to int and de-duplicated; an empty list is a no-op.
	 *
	 * @param int[]  $ids    Incident IDs.
	 * @param string $status One of STATUS_RESOLVED or STATUS_IGNORED.
	 * @return int Number of rows updated.
	 */
	public static function bulk_set_status( array $ids, string $status ): int {
		global $wpdb;

		if ( ! in_array( $status, array( self::STATUS_RESOLVED, self::STATUS_IGNORED ), true ) ) {
			return 0;
		}
		$ids = array_values( array_unique( array_filter( array_map( 'intval', $ids ), static fn( $id ) => $id > 0 ) ) );
		if ( empty( $ids ) ) {
			return 0;
		}

		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$params       = array_merge( array( $status ), $ids );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare,PluginCheck.Security.DirectDB.UnescapedDBParameter -- $placeholders is a fixed list of %d tokens; every value is bound via the $params array passed to prepare().
		$result = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->prefix}login_armor_incidents SET status = %s WHERE id IN ({$placeholders})",
				$params
			)
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare,PluginCheck.Security.DirectDB.UnescapedDBParameter

		return false === $result ? 0 : (int) $result;
	}

	/**
	 * Bulk mark incidents as resolved. Returns rows updated.
	 *
	 * @param int[] $ids Incident IDs.
	 */
	public static function bulk_resolve( array $ids ): int {
		return self::bulk_set_status( $ids, self::STATUS_RESOLVED );
	}

	/**
	 * Bulk mark incidents as ignored. Returns rows updated.
	 *
	 * @param int[] $ids Incident IDs.
	 */
	public static function bulk_ignore( array $ids ): int {
		return self::bulk_set_status( $ids, self::STATUS_IGNORED );
	}

	/**
	 * Fetch a single incident by its primary key.
	 */
	public static function find_by_id( int $id ): ?self {
		global $wpdb;
		if ( $id <= 0 ) {
			return null;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table, drill-down lookup.
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}login_armor_incidents WHERE id = %d LIMIT 1",
				$id
			)
		);
		return $row ? self::from_row( $row ) : null;
	}

	/**
	 * Return a filtered, paginated list of incidents.
	 *
	 * @param array<string,mixed> $filters Accepted keys: status, pattern, severity, period.
	 * @param int                 $limit   Max rows.
	 * @param int                 $offset  Offset.
	 * @return self[]
	 */
	public static function get_filtered( array $filters, int $limit = 50, int $offset = 0 ): array {
		global $wpdb;
		list( $where, $params ) = self::build_where( $filters );
		$params[] = $limit;
		$params[] = $offset;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare,PluginCheck.Security.DirectDB.UnescapedDBParameter -- $where built from a validated whitelist in build_where(); all user values go through %s/%d placeholders in $params passed as array, Plugin Check cannot statically count them.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}login_armor_incidents WHERE {$where} ORDER BY last_seen_at DESC LIMIT %d OFFSET %d", $params ) );

		$out = array();
		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$out[] = self::from_row( $row );
			}
		}
		return $out;
	}

	/**
	 * Return the total count matching the same filters as `get_filtered()`.
	 *
	 * @param array<string,mixed> $filters Accepted keys: status, pattern, severity, period.
	 */
	public static function count_filtered( array $filters ): int {
		global $wpdb;
		list( $where, $params ) = self::build_where( $filters );

		if ( empty( $params ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table, full count.
			return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}login_armor_incidents" );
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare,PluginCheck.Security.DirectDB.UnescapedDBParameter -- $where built from a validated whitelist in build_where(); all user values go through %s/%d placeholders in $params passed as array, Plugin Check cannot statically count them.
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}login_armor_incidents WHERE {$where}", $params ) );
	}

	/**
	 * Translate a filter array into a parameterised WHERE clause.
	 *
	 * @param array<string,mixed> $filters
	 * @return array{0:string,1:array<int,mixed>}
	 */
	private static function build_where( array $filters ): array {
		$clauses = array( '1=1' );
		$params  = array();

		$allowed_status   = array( self::STATUS_ACTIVE, self::STATUS_RESOLVED, self::STATUS_IGNORED );
		$allowed_patterns = array(
			self::PATTERN_BRUTE_FORCE,
			self::PATTERN_CREDENTIAL_STUFFING,
			self::PATTERN_ENUMERATION,
			self::PATTERN_DISTRIBUTED,
			self::PATTERN_POST_COMPROMISE,
			self::PATTERN_RESERVED_USERNAME_PROBE,
			self::PATTERN_BOT_HONEYPOT_CAUGHT,
			self::PATTERN_2FA_RECOVERY_REQUESTED,
			self::PATTERN_FIREWALL_BLOCK,
			self::PATTERN_POW_FAILED,
		);

		if ( ! empty( $filters['status'] ) && in_array( $filters['status'], $allowed_status, true ) ) {
			$clauses[] = 'status = %s';
			$params[]  = $filters['status'];
		}
		if ( ! empty( $filters['pattern'] ) && in_array( $filters['pattern'], $allowed_patterns, true ) ) {
			$clauses[] = 'pattern = %s';
			$params[]  = $filters['pattern'];
		}
		if ( isset( $filters['severity'] ) && (int) $filters['severity'] >= 1 && (int) $filters['severity'] <= 4 ) {
			$clauses[] = 'severity = %d';
			$params[]  = (int) $filters['severity'];
		}
		if ( ! empty( $filters['period'] ) ) {
			$hours = 0;
			if ( '24h' === $filters['period'] ) {
				$hours = 24;
			} elseif ( '7d' === $filters['period'] ) {
				$hours = 168;
			} elseif ( '30d' === $filters['period'] ) {
				$hours = 720;
			}
			if ( $hours > 0 ) {
				$clauses[] = 'last_seen_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d HOUR)';
				$params[]  = $hours;
			}
		}

		return array( implode( ' AND ', $clauses ), $params );
	}

	/**
	 * Return raw log rows correlated to an incident.
	 * Matches by IP if set, else by target username, within [started_at, last_seen_at+5min].
	 *
	 * @return array<int,object>
	 */
	public static function get_correlated_events( int $id, int $limit = 500 ): array {
		global $wpdb;
		$inc = self::find_by_id( $id );
		if ( null === $inc ) {
			return array();
		}
		$limit = max( 1, min( 2000, $limit ) );

		/*
		 * Lookback window: the Classifier computes `events_count` /
		 * `unique_usernames` from all failures within WINDOW_MINUTES_SHORT
		 * at the moment of the pattern trigger — which can include events
		 * BEFORE `started_at` (e.g. fabrice attempts at 10:18:25 feeding
		 * metrics that push adminer at 10:18:40 past the threshold).
		 * Previously the timeline query started exactly at `started_at`,
		 * so those precursor events were invisible and the stats header
		 * appeared to "lie" (5 attempts / 2 usernames stored but only 3 /
		 * 1 visible). Mirror the Classifier's window so stats and timeline
		 * live in the same universe — Lot 18 V10.14.
		 *
		 * The window is per-pattern, because the Classifier does not use one:
		 * post_compromise counts failures over WINDOW_MINUTES_COMPROMISE and
		 * distributed counts IPs over WINDOW_MINUTES_LONG. Pinning every
		 * timeline to WINDOW_MINUTES_SHORT reintroduced the exact bug this
		 * comment describes on those two patterns: a user-reported incident
		 * announced "success after numerous failures" while showing a single
		 * failure, the others sitting 10 to 60 minutes before `started_at`.
		 */
		$lookback = 10;
		if ( class_exists( '\LoginArmor\Detection\Classifier' ) ) {
			switch ( $inc->pattern ) {
				case self::PATTERN_POST_COMPROMISE:
					$lookback = (int) \LoginArmor\Detection\Classifier::WINDOW_MINUTES_COMPROMISE;
					break;
				case self::PATTERN_DISTRIBUTED:
					$lookback = (int) \LoginArmor\Detection\Classifier::WINDOW_MINUTES_LONG;
					break;
				default:
					$lookback = (int) \LoginArmor\Detection\Classifier::WINDOW_MINUTES_SHORT;
			}
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table, drill-down timeline.
		if ( '' !== $inc->ip ) {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT id, ip, username, status, log_time, user_agent, reason FROM {$wpdb->prefix}login_armor_logs WHERE ip = %s AND log_time BETWEEN DATE_SUB(%s, INTERVAL %d MINUTE) AND DATE_ADD(%s, INTERVAL 5 MINUTE) ORDER BY log_time ASC LIMIT %d",
					$inc->ip,
					$inc->started_at,
					$lookback,
					$inc->last_seen_at,
					$limit
				)
			);
		} elseif ( '' !== $inc->target_username ) {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT id, ip, username, status, log_time, user_agent, reason FROM {$wpdb->prefix}login_armor_logs WHERE username = %s AND log_time BETWEEN DATE_SUB(%s, INTERVAL %d MINUTE) AND DATE_ADD(%s, INTERVAL 5 MINUTE) ORDER BY log_time ASC LIMIT %d",
					$inc->target_username,
					$inc->started_at,
					$lookback,
					$inc->last_seen_at,
					$limit
				)
			);
		} else {
			$rows = array();
		}
		// phpcs:enable

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Convert a raw $wpdb row into a typed Incident instance.
	 *
	 * @param object $row Raw DB row.
	 */
	private static function from_row( object $row ): self {
		$i                   = new self();
		$i->id               = (int) $row->id;
		$i->pattern          = (string) $row->pattern;
		$i->severity         = (int) $row->severity;
		$i->started_at       = (string) $row->started_at;
		$i->last_seen_at     = (string) $row->last_seen_at;
		$i->ip               = (string) $row->ip;
		$i->subnet           = (string) $row->subnet;
		$i->target_username  = (string) $row->target_username;
		$i->events_count     = (int) $row->events_count;
		$i->unique_ips       = (int) $row->unique_ips;
		$i->unique_usernames = (int) $row->unique_usernames;
		$i->status           = (string) $row->status;
		// `vector` column added in 2.1.17 — tolerate rows from a not-yet-migrated schema.
		$i->vector           = isset( $row->vector ) ? (string) $row->vector : self::VECTOR_LOGIN_FORM;
		return $i;
	}
}
