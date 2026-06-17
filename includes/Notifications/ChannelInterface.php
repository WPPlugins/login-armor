<?php
/**
 * Notification channel interface.
 *
 * Each notification channel (Slack, Discord, Generic JSON) implements this
 * interface. The Dispatcher iterates enabled channels and calls send().
 *
 * @package LoginArmor
 * @since   2.0.0
 */

namespace LoginArmor\Notifications;

defined( 'ABSPATH' ) || exit;

/**
 * Contract for notification delivery channels.
 */
interface ChannelInterface {

	/**
	 * Unique key identifying this channel (e.g. 'slack', 'discord', 'generic').
	 */
	public function get_key(): string;

	/**
	 * Format incident data into a channel-specific payload.
	 *
	 * @param array<string,mixed> $event Normalized event data from Dispatcher.
	 * @return array<string,mixed> Payload ready for wp_remote_post body encoding.
	 */
	public function format( array $event ): array;

	/**
	 * Send the notification via wp_remote_post.
	 *
	 * @param array<string,mixed> $event    Normalized event data from Dispatcher.
	 * @param string              $url      Webhook URL configured by admin.
	 * @param bool                $blocking Whether to wait for the response (true for test sends).
	 * @return bool True on success (HTTP 2xx), false on failure.
	 */
	public function send( array $event, string $url, bool $blocking = false ): bool;
}
