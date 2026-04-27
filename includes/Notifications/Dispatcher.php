<?php
/**
 * Notification dispatcher.
 *
 * Listens for login_armor_incident_created, checks severity threshold
 * and rate limit, then dispatches to the configured channel.
 *
 * @package LoginArmor
 * @since   2.0.0
 */

namespace LoginArmor\Notifications;

use LoginArmor\Detection\Incident;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Orchestrates notification delivery to configured webhook channels.
 */
class Dispatcher {

	/**
	 * Severity integer-to-label mapping.
	 *
	 * @var array<int,string>
	 */
	private const SEVERITY_LABELS = [
		1 => 'Low',
		2 => 'Medium',
		3 => 'High',
		4 => 'Critical',
	];

	/**
	 * Constructor. Subscribes to the incident hook.
	 */
	public function __construct() {
		add_action( 'login_armor_incident_created', [ $this, 'dispatch' ], 10, 2 );
		add_action( 'login_armor_cleanup_rate_key', [ self::class, 'cleanup_rate_key' ] );
	}

	/**
	 * Delete an expired rate-limit option row.
	 *
	 * @param string $option_name The option key to delete.
	 */
	public static function cleanup_rate_key( string $option_name ): void {
		if ( str_starts_with( $option_name, '_transient_login_armor_notif_count_' ) ) {
			delete_option( $option_name );
		}
	}

	/**
	 * Handle the login_armor_incident_created hook.
	 *
	 * @param Incident $incident The incident object.
	 * @param bool     $is_new   True for new incidents, false for updates.
	 */
	public function dispatch( Incident $incident, bool $is_new ): void {
		// Only notify on new incidents, not updates to existing ones.
		if ( ! $is_new ) {
			return;
		}

		$channel_key  = (string) get_option( 'login_armor_notif_channel', 'disabled' );
		$webhook_url  = (string) get_option( 'login_armor_notif_webhook_url', '' );
		$min_severity = (int) get_option( 'login_armor_notif_min_severity', 2 );
		$rate_limit   = (int) get_option( 'login_armor_notif_rate_limit', 10 );

		if ( 'disabled' === $channel_key ) {
			return;
		}

		// Webhook channels require a URL; email uses admin_email as fallback.
		if ( 'email' !== $channel_key && '' === $webhook_url ) {
			return;
		}

		if ( $incident->severity < $min_severity ) {
			return;
		}

		// Rate limiting (atomic check + increment to prevent race conditions).
		if ( $rate_limit > 0 && ! $this->check_and_increment_rate( $rate_limit ) ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Intentional debug logging for skipped notifications.
			error_log( 'LoginArmor: notification skipped — rate limit reached (' . $rate_limit . '/hour).' );
			return;
		}

		$event   = $this->normalize_event( $incident );
		$channel = $this->load_channel( $channel_key );

		if ( null === $channel ) {
			return;
		}

		$success = $channel->send( $event, $webhook_url, false );

		if ( ! $success ) {
			$this->store_error( 'Send failed for channel: ' . $channel_key );
		}
	}

	/**
	 * Send a test notification (blocking). Used by the AJAX test endpoint.
	 *
	 * @return array{success: bool, message: string}
	 */
	public static function send_test(): array {
		$channel_key = (string) get_option( 'login_armor_notif_channel', 'disabled' );
		$webhook_url = (string) get_option( 'login_armor_notif_webhook_url', '' );

		if ( 'disabled' === $channel_key ) {
			return [ 'success' => false, 'message' => 'Notifications are disabled.' ];
		}

		// Email channel uses admin_email as fallback — URL is optional.
		if ( 'email' !== $channel_key && '' === $webhook_url ) {
			return [ 'success' => false, 'message' => 'No webhook URL configured.' ];
		}

		$event = [
			'pattern'          => 'brute_force',
			'severity'         => 3,
			'severity_label'   => 'High',
			'ip'               => '203.0.113.42',
			'target_username'  => 'admin',
			'events_count'     => 25,
			'unique_ips'       => 1,
			'unique_usernames' => 1,
			'site_url'         => home_url(),
			'site_name'        => get_bloginfo( 'name' ),
			'timestamp'        => gmdate( 'c' ),
			'admin_url'        => admin_url( 'admin.php?page=login-armor&tab=incidents' ),
			'is_test'          => true,
		];

		$instance = new self();
		$channel  = $instance->load_channel( $channel_key );

		if ( null === $channel ) {
			return [ 'success' => false, 'message' => 'Unknown channel: ' . $channel_key ];
		}

		$success = $channel->send( $event, $webhook_url, true );

		if ( ! $success ) {
			$instance->store_error( 'Test send failed for channel: ' . $channel_key );
			return [ 'success' => false, 'message' => 'Webhook request failed. Check the URL and try again.' ];
		}

		// Clear last error on successful test.
		delete_option( 'login_armor_last_notif_error' );

		return [ 'success' => true, 'message' => 'Test notification sent successfully.' ];
	}

	/**
	 * Normalize an Incident object into a flat event array.
	 *
	 * @param Incident $incident The incident.
	 * @return array<string,mixed>
	 */
	private function normalize_event( Incident $incident ): array {
		return [
			'pattern'          => $incident->pattern,
			'severity'         => $incident->severity,
			'severity_label'   => self::SEVERITY_LABELS[ $incident->severity ] ?? 'Unknown',
			'ip'               => $incident->ip,
			'target_username'  => $incident->target_username,
			'events_count'     => $incident->events_count,
			'unique_ips'       => $incident->unique_ips,
			'unique_usernames' => $incident->unique_usernames,
			'site_url'         => home_url(),
			'site_name'        => get_bloginfo( 'name' ),
			'timestamp'        => gmdate( 'c' ),
			'admin_url'        => admin_url( 'admin.php?page=login-armor&tab=incidents' ),
			'is_test'          => false,
		];
	}

	/**
	 * Load the channel class for the given key.
	 *
	 * @param string $key Channel key (email, slack, discord, generic).
	 * @return ChannelInterface|null
	 */
	private function load_channel( string $key ): ?ChannelInterface {
		$map = [
			'email'   => 'EmailChannel',
			'slack'   => 'SlackChannel',
			'discord' => 'DiscordChannel',
			'generic' => 'GenericWebhookChannel',
		];

		if ( ! isset( $map[ $key ] ) ) {
			return null;
		}

		$class_name = $map[ $key ];
		$file       = LOGIN_ARMOR_DIR . 'includes/Notifications/Channels/' . $class_name . '.php';

		if ( ! file_exists( $file ) ) {
			return null;
		}

		require_once $file;

		$fqcn = 'LoginArmor\\Notifications\\Channels\\' . $class_name;
		return new $fqcn();
	}

	/**
	 * Check rate limit and increment counter atomically.
	 *
	 * Uses a database-level atomic increment to prevent race conditions
	 * where concurrent requests could both pass the check before either
	 * increments the counter.
	 *
	 * @param int $max_per_hour Max notifications allowed per hour.
	 * @return bool True if under the limit (counter was incremented).
	 */
	private function check_and_increment_rate( int $max_per_hour ): bool {
		global $wpdb;

		$transient_key = '_transient_login_armor_notif_count_' . gmdate( 'YmdH' );

		// Attempt atomic increment: only increment if current value is below limit.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic rate-limit counter, caching would defeat the purpose.
		$updated = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->options} SET option_value = option_value + 1 WHERE option_name = %s AND option_value < %d",
				$transient_key,
				$max_per_hour
			)
		);

		if ( $updated > 0 ) {
			return true;
		}

		// Row may not exist yet — try to insert it (first notification this hour).
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$inserted = $wpdb->query(
			$wpdb->prepare(
				"INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, 1, 'no')",
				$transient_key
			)
		);

		if ( $inserted > 0 ) {
			// Schedule cleanup of this transient-like option.
			wp_schedule_single_event( time() + HOUR_IN_SECONDS, 'login_armor_cleanup_rate_key', [ $transient_key ] );
			return true;
		}

		// Row exists but value >= limit — rate limit exceeded.
		return false;
	}

	/**
	 * Store the last notification error for display in the admin.
	 *
	 * @param string $message Error message.
	 */
	private function store_error( string $message ): void {
		update_option( 'login_armor_last_notif_error', [
			'message'   => $message,
			'timestamp' => time(),
		], false );

		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Intentional debug logging for notification failures.
		error_log( 'LoginArmor: ' . $message );
	}
}
