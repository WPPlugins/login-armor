<?php
/**
 * Overview data aggregator for the LoginArmor admin dashboard.
 *
 * Centralizes all read queries used by the Overview tab so that the PHP view
 * (first render) and the AJAX refresh endpoint consume exactly the same
 * source of truth.
 *
 * @package LoginArmor
 * @since   2.0.0
 */

namespace LoginArmor;

use LoginArmor\Detection\Incident;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read-only aggregator for the Overview tab.
 * Every method is static and side-effect free.
 */
class Overview {

	public const THREAT_NORMAL   = 'normal';
	public const THREAT_ELEVATED = 'elevated';
	public const THREAT_ATTACK   = 'attack';

	/**
	 * Return the full dashboard payload consumed by the view and the AJAX refresh.
	 *
	 * @return array<string,mixed>
	 */
	public static function get_dashboard_data(): array {
		$active_incidents = self::get_active_incidents( 3 );
		$stats            = self::get_stats_24h();
		return array(
			'threat'             => self::get_threat_level( $active_incidents, (int) $stats['events_24h'] ),
			'stats'              => $stats,
			'sparkline'          => self::get_hourly_activity(),
			'active_incidents'   => self::serialize_incidents( $active_incidents ),
			'recent_events'      => self::get_recent_events( 6 ),
			'last_event_ago'     => self::get_last_event_ago(),
			'server_time'        => current_time( 'mysql', true ),
			'summary_text'       => self::build_summary_text( $stats, count( $active_incidents ) ),
			'total_blocked'      => self::get_total_blocked(),
		);
	}

	/**
	 * Build a human-readable one-line summary of the last 24 hours.
	 *
	 * @param array<string,int> $stats       Stats from get_stats_24h().
	 * @param int               $active_count Number of active incidents.
	 * @return string
	 */
	private static function build_summary_text( array $stats, int $active_count ): string {
		$events = (int) $stats['events_24h'];
		$ips    = (int) $stats['blocked_ips'];

		if ( 0 === $events ) {
			return __( 'No login attempts in the last 24 hours.', 'login-armor' );
		}

		$parts = array();

		$parts[] = sprintf(
			/* translators: 1: event count, 2: IP count. */
			_n(
				'%1$d login attempt from %2$d IP',
				'%1$d login attempts from %2$d IPs',
				$events,
				'login-armor'
			),
			$events,
			$ips
		);

		if ( $active_count > 0 ) {
			$parts[] = sprintf(
				/* translators: %d: number of active incidents. */
				_n(
					'%d active incident requires attention',
					'%d active incidents require attention',
					$active_count,
					'login-armor'
				),
				$active_count
			);
		} else {
			$parts[] = __( 'no active incidents', 'login-armor' );
		}

		return implode( '. ', $parts ) . '.';
	}

	/**
	 * Classify the global threat level from the list of active incidents.
	 *
	 * @param Incident[] $incidents  Pre-fetched active incidents (any length).
	 * @param int        $events_24h Total log events in the last 24 hours.
	 * @return array{level:string, label:string, active_count:int, events_24h:int}
	 */
	public static function get_threat_level( array $incidents, int $events_24h ): array {
		$max_severity = 0;
		foreach ( $incidents as $inc ) {
			if ( $inc->severity > $max_severity ) {
				$max_severity = $inc->severity;
			}
		}

		if ( $max_severity >= Incident::SEVERITY_HIGH ) {
			$level = self::THREAT_ATTACK;
			$label = __( 'UNDER ATTACK', 'login-armor' );
		} elseif ( $max_severity >= Incident::SEVERITY_MEDIUM ) {
			$level = self::THREAT_ELEVATED;
			$label = __( 'ELEVATED', 'login-armor' );
		} else {
			$level = self::THREAT_NORMAL;
			$label = __( 'NORMAL', 'login-armor' );
		}

		return array(
			'level'        => $level,
			'label'        => $label,
			'active_count' => count( $incidents ),
			'events_24h'   => $events_24h,
		);
	}

	/**
	 * Return the 4 headline counters for the last 24 hours window.
	 *
	 * @return array{events_24h:int, blocked_ips:int, active_lockouts:int, unique_users:int}
	 */
	public static function get_stats_24h(): array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table, real-time dashboard stats.
		$events_24h = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->prefix}login_armor_logs WHERE log_time > DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d HOUR)",
				24
			)
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table, real-time dashboard stats.
		$blocked_ips = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT ip) FROM {$wpdb->prefix}login_armor_logs WHERE status IN ('failed','locked') AND log_time > DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d HOUR)",
				24
			)
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table, real-time dashboard stats.
		$unique_users = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT username) FROM {$wpdb->prefix}login_armor_logs WHERE username != '' AND log_time > DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d HOUR)",
				24
			)
		);

		return array(
			'events_24h'      => $events_24h,
			'blocked_ips'     => $blocked_ips,
			'active_lockouts' => LimitLogin::get_locked_ips_count(),
			'unique_users'    => $unique_users,
		);
	}

	/**
	 * Return 24 integers — one per hour bucket, oldest first, newest last.
	 * Index 0 = 24 hours ago, index 23 = current hour.
	 *
	 * @return int[] Always exactly 24 elements.
	 */
	public static function get_hourly_activity(): array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table, sparkline data source.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT FLOOR((UNIX_TIMESTAMP(UTC_TIMESTAMP()) - UNIX_TIMESTAMP(log_time)) / 3600) AS hours_ago, COUNT(*) AS c
				 FROM {$wpdb->prefix}login_armor_logs
				 WHERE log_time > DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d HOUR)
				 GROUP BY hours_ago",
				24
			)
		);

		$buckets = array_fill( 0, 24, 0 );
		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$hours_ago = (int) $row->hours_ago;
				if ( $hours_ago >= 0 && $hours_ago < 24 ) {
					// Reverse so index 0 = oldest, index 23 = current hour.
					$buckets[ 23 - $hours_ago ] = (int) $row->c;
				}
			}
		}
		return $buckets;
	}

	/**
	 * Return the total number of blocked login attempts (failed + locked) since install.
	 *
	 * @return int
	 */
	public static function get_total_blocked(): int {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table, dashboard hero metric.
		return (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->prefix}login_armor_logs WHERE status IN ('failed','locked')"
		);
	}

	/**
	 * Return the N most recent active incidents.
	 *
	 * @param int $limit Max rows. Clamped to [1, 20].
	 * @return Incident[]
	 */
	public static function get_active_incidents( int $limit = 3 ): array {
		$limit = max( 1, min( 20, $limit ) );
		return Incident::get_active( $limit );
	}

	/**
	 * Convert Incident objects into JSON-friendly arrays enriched with display fields.
	 *
	 * @param Incident[] $incidents List of incidents to serialize.
	 * @return array<int,array<string,mixed>>
	 */
	private static function serialize_incidents( array $incidents ): array {
		$out = array();
		foreach ( $incidents as $inc ) {
			$out[] = array(
				'id'               => $inc->id,
				'pattern'          => $inc->pattern,
				'pattern_label'    => str_replace( '_', ' ', strtoupper( $inc->pattern ) ),
				'severity'         => $inc->severity,
				'severity_label'   => self::severity_label( $inc->severity ),
				'severity_class'   => self::severity_class( $inc->severity ),
				'started_at'       => $inc->started_at,
				'started_ago'      => self::time_ago( $inc->started_at ),
				'last_seen_at'     => $inc->last_seen_at,
				'ip'               => $inc->ip,
				'subnet'           => $inc->subnet,
				'target_username'  => $inc->target_username,
				'events_count'     => $inc->events_count,
				'unique_ips'       => $inc->unique_ips,
				'unique_usernames' => $inc->unique_usernames,
			);
		}
		return $out;
	}

	/**
	 * Map a severity integer to its display label.
	 */
	private static function severity_label( int $sev ): string {
		switch ( $sev ) {
			case Incident::SEVERITY_CRITICAL:
				return 'CRITICAL';
			case Incident::SEVERITY_HIGH:
				return 'HIGH';
			case Incident::SEVERITY_MEDIUM:
				return 'MEDIUM';
			default:
				return 'LOW';
		}
	}

	/**
	 * Map a severity integer to its CSS class suffix.
	 */
	private static function severity_class( int $sev ): string {
		switch ( $sev ) {
			case Incident::SEVERITY_CRITICAL:
				return 'critical';
			case Incident::SEVERITY_HIGH:
				return 'high';
			case Incident::SEVERITY_MEDIUM:
				return 'medium';
			default:
				return 'low';
		}
	}

	/**
	 * Return the N most recent log rows in tail-f order (newest first).
	 *
	 * @param int $limit Max rows. Clamped to [1, 50].
	 * @return array<int,array<string,mixed>>
	 */
	public static function get_recent_events( int $limit = 6 ): array {
		global $wpdb;
		$limit = max( 1, min( 50, $limit ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table, live tail.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, ip, username, status, log_time FROM {$wpdb->prefix}login_armor_logs ORDER BY log_time DESC LIMIT %d",
				$limit
			)
		);

		$out = array();
		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$out[] = array(
					'id'         => (int) $row->id,
					'ip'         => (string) $row->ip,
					'username'   => (string) $row->username,
					'status'     => (string) $row->status,
					'log_time'   => (string) $row->log_time,
					'time_short' => self::short_time( (string) $row->log_time ),
					'ago'        => self::time_ago( (string) $row->log_time ),
				);
			}
		}
		return $out;
	}

	/**
	 * Return a human-readable "N seconds ago" string for the latest log row,
	 * or an em-dash when the table is empty.
	 */
	public static function get_last_event_ago(): string {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table, dashboard header freshness indicator.
		$latest = $wpdb->get_var( "SELECT log_time FROM {$wpdb->prefix}login_armor_logs ORDER BY log_time DESC LIMIT 1" );
		if ( ! $latest ) {
			return '—';
		}
		return self::time_ago( (string) $latest );
	}

	/**
	 * Format a UTC datetime string as "Ns / Nm / Nh / Nd ago".
	 */
	private static function time_ago( string $utc_datetime ): string {
		$ts = strtotime( $utc_datetime . ' UTC' );
		if ( ! $ts ) {
			return '—';
		}
		$delta = max( 0, time() - $ts );
		if ( $delta < 60 ) {
			return $delta . 's ago';
		}
		if ( $delta < 3600 ) {
			return floor( $delta / 60 ) . 'm ago';
		}
		if ( $delta < 86400 ) {
			return floor( $delta / 3600 ) . 'h ago';
		}
		return floor( $delta / 86400 ) . 'd ago';
	}

	/**
	 * Return HH:MM:SS in the site's configured timezone from a UTC datetime string.
	 */
	private static function short_time( string $utc_datetime ): string {
		$ts = strtotime( $utc_datetime . ' UTC' );
		if ( ! $ts ) {
			return '--:--:--';
		}
		return wp_date( 'H:i:s', $ts );
	}
}
