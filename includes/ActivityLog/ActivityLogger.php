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
	 * @param string $action      Action slug (e.g. 'post_updated', 'user_deleted').
	 * @param string $object_type Object type (e.g. 'post', 'user', 'media').
	 * @param int    $object_id   Object ID (post ID, user ID, etc.). 0 if n/a.
	 * @param string $object_name Human-readable name (post title, plugin name, etc.).
	 * @param string $description Human-readable summary of what happened.
	 */
	protected function log(
		string $action,
		string $object_type,
		int $object_id = 0,
		string $object_name = '',
		string $description = ''
	): void {
		global $wpdb;

		$current_user = wp_get_current_user();
		if ( ! $current_user->exists() ) {
			return;
		}

		$roles     = $current_user->roles;
		$user_role = ! empty( $roles ) ? reset( $roles ) : '';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom plugin table, no caching needed.
		$wpdb->insert(
			$wpdb->prefix . 'login_armor_activity',
			[
				'user_id'     => $current_user->ID,
				'user_login'  => $current_user->user_login,
				'user_role'   => $user_role,
				'action'      => $action,
				'object_type' => $object_type,
				'object_id'   => $object_id,
				'object_name' => mb_substr( $object_name, 0, 255 ),
				'description' => $description,
				'ip'          => \LoginArmor\LoginArmor::get_client_ip(),
				'log_time'    => gmdate( 'Y-m-d H:i:s' ),
			],
			[ '%d', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s' ]
		);
	}
}
