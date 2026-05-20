<?php
/**
 * Abstract base class for activity loggers.
 *
 * Each concrete logger extends this class, implements register() to hook
 * into WordPress actions, and calls $this->log() to record events.
 *
 * @package LoginArmor\ActivityLog
 * @since   2.1.0
 */

namespace LoginArmor\ActivityLog;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Base activity logger.
 */
abstract class ActivityLogger {

	/**
	 * Get the logger key (slug used in object_type column).
	 *
	 * @return string e.g. 'user', 'post', 'media', 'plugin', 'theme', 'option'
	 */
	abstract public function get_key(): string;

	/**
	 * Get the human-readable label.
	 *
	 * @return string e.g. 'Users', 'Posts', 'Media'
	 */
	abstract public function get_label(): string;

	/**
	 * Register WordPress hooks for this logger.
	 */
	abstract public function register(): void;

	/**
	 * Record an activity log entry.
	 *
	 * Chain-by-id INSERT path (V2.1.1+):
	 *   1. INSERT placeholder row (prev_hash + row_hash NULL).
	 *   2. Fetch prev row's row_hash by id (orphan-tolerant SELECT).
	 *   3. Compute row_hash = HMAC-SHA256(prev_hash || canonical_payload).
	 *   4. UPDATE row with computed hashes.
	 *   5. Fire `login_armor_activity_logged` hook for WebhookDispatcher (B7).
	 *
	 * Brief NULL window between INSERT and UPDATE is closed by the
	 * repair_chain cron (Task B6). Spec §3.1.
	 *
	 * @since 2.1.0
	 * @since 2.1.16 Added `$explicit_user_id` parameter. Loggers can now
	 *               attribute an entry to a specific user even when the
	 *               request runs in an anonymous context (2FA verification
	 *               before auth cookies are set, self-registration on the
	 *               frontend, password reset via Lost Password flow…).
	 *               When null (default), the historical guard on
	 *               `wp_get_current_user()->exists()` still applies, so
	 *               WP-Cron and other system contexts keep being filtered
	 *               out unless a logger explicitly opts in.
	 *
	 * @param string   $action           Action slug (e.g. 'post_updated', 'user_deleted').
	 * @param string   $object_type      Object type (e.g. 'post', 'user', 'media').
	 * @param int      $object_id        Object ID (post ID, user ID, etc.). 0 if n/a.
	 * @param string   $object_name      Human-readable name (post title, plugin name, etc.).
	 * @param string   $description      Human-readable summary of what happened.
	 * @param int|null $explicit_user_id Force attribution to this user id regardless of
	 *                                   the current authentication state. Null = use the
	 *                                   logged-in user, drop the entry if none.
	 */
	protected function log(
		string $action,
		string $object_type,
		int $object_id = 0,
		string $object_name = '',
		string $description = '',
		?int $explicit_user_id = null
	): void {
		global $wpdb;

		if ( null !== $explicit_user_id && $explicit_user_id > 0 ) {
			$user = get_userdata( $explicit_user_id );
			if ( ! $user ) {
				return;
			}
			$user_id    = $user->ID;
			$user_login = $user->user_login;
			$roles      = $user->roles;
			$user_role  = ! empty( $roles ) ? reset( $roles ) : '';
		} else {
			$current_user = wp_get_current_user();
			if ( ! $current_user->exists() ) {
				return;
			}
			$user_id    = $current_user->ID;
			$user_login = $current_user->user_login;
			$roles      = $current_user->roles;
			$user_role  = ! empty( $roles ) ? reset( $roles ) : '';
		}

		$table = $wpdb->prefix . 'login_armor_activity';

		$row_data = [
			'user_id'     => $user_id,
			'user_login'  => $user_login,
			'user_role'   => $user_role,
			'action'      => $action,
			'object_type' => $object_type,
			'object_id'   => $object_id,
			'object_name' => mb_substr( $object_name, 0, 255 ),
			'description' => $description,
			'ip'          => \LoginArmor\LoginArmor::get_client_ip(),
			'log_time'    => gmdate( 'Y-m-d H:i:s' ),
			'prev_hash'   => null,
			'row_hash'    => null,
		];

		// Step 1 — INSERT placeholder row (prev_hash + row_hash NULL).
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom plugin table, no caching needed.
		$wpdb->insert(
			$table,
			$row_data,
			[ '%d', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s' ]
		);
		$new_id = (int) $wpdb->insert_id;

		if ( $new_id <= 0 ) {
			return; // INSERT failed, skip chain finalization.
		}

		// Step 2 — fetch prev row's row_hash by id (chain-by-id, not by query).
		// Orphan-tolerant: skips rows whose own UPDATE hasn't landed yet (race window).
		$chain_start_id = ActivityLog::get_chain_start_id();
		$prev_hash      = ActivityLog::CHAIN_GENESIS_HASH;
		if ( $new_id > $chain_start_id && $chain_start_id > 0 ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- prepared below; custom plugin table, no caching needed.
			$fetched = $wpdb->get_var( $wpdb->prepare(
				"SELECT row_hash FROM {$table} WHERE id < %d AND row_hash IS NOT NULL ORDER BY id DESC LIMIT 1",
				$new_id
			) );
			if ( ! empty( $fetched ) ) {
				$prev_hash = (string) $fetched;
			}
		}

		// Step 3 — compute row_hash.
		$canonical = ActivityLog::canonical_payload( $row_data );
		if ( false === $canonical ) {
			// wp_json_encode failure (extremely unlikely on scalar/null DB primitives).
			// Leave row with NULL hashes; repair_chain (B6) will recompute or flag it.
			return;
		}
		$row_hash = hash_hmac( 'sha256', $prev_hash . $canonical, ActivityLog::get_chain_secret() );

		// Step 4 — UPDATE row with computed hashes.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom plugin table, no caching needed.
		$wpdb->update(
			$table,
			[ 'prev_hash' => $prev_hash, 'row_hash' => $row_hash ],
			[ 'id'        => $new_id ],
			[ '%s', '%s' ],
			[ '%d' ]
		);

		// Step 5 — fire hook for WebhookDispatcher (Task B7 will subscribe).
		$row_data['id']        = $new_id;
		$row_data['prev_hash'] = $prev_hash;
		$row_data['row_hash']  = $row_hash;
		do_action( 'login_armor_activity_logged', $row_data );
	}
}
