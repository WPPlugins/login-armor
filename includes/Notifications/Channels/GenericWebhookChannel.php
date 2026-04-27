<?php
/**
 * Generic JSON webhook notification channel.
 *
 * Sends a raw JSON payload to any user-configured URL.
 *
 * @package LoginArmor
 * @since   2.0.0
 */

namespace LoginArmor\Notifications\Channels;

use LoginArmor\Notifications\ChannelInterface;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sends notification as a generic JSON POST.
 */
class GenericWebhookChannel implements ChannelInterface {

	/**
	 * {@inheritDoc}
	 */
	public function get_key(): string {
		return 'generic';
	}

	/**
	 * {@inheritDoc}
	 */
	public function format( array $event ): array {
		return [
			'event'     => 'incident_created',
			'timestamp' => $event['timestamp'] ?? gmdate( 'c' ),
			'site_url'  => $event['site_url'] ?? home_url(),
			'data'      => [
				'pattern'          => $event['pattern'] ?? '',
				'severity'         => $event['severity'] ?? 1,
				'severity_label'   => $event['severity_label'] ?? 'Low',
				'ip'               => $event['ip'] ?? '',
				'target_username'  => $event['target_username'] ?? '',
				'events_count'     => $event['events_count'] ?? 0,
				'unique_ips'       => $event['unique_ips'] ?? 0,
				'unique_usernames' => $event['unique_usernames'] ?? 0,
			],
		];
	}

	/**
	 * {@inheritDoc}
	 */
	public function send( array $event, string $url, bool $blocking = false ): bool {
		$payload  = $this->format( $event );
		$response = wp_remote_post( $url, [
			'timeout'   => 15,
			'sslverify' => true,
			'blocking'  => $blocking,
			'headers'   => [ 'Content-Type' => 'application/json' ],
			'body'      => wp_json_encode( $payload ),
		] );

		if ( is_wp_error( $response ) ) {
			return false;
		}

		if ( $blocking ) {
			$code = wp_remote_retrieve_response_code( $response );
			return $code >= 200 && $code < 300;
		}

		return true;
	}
}
