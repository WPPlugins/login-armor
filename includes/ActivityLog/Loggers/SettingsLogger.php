<?php
/**
 * Settings transfer activity logger.
 *
 * Records a settings import (admin upload or WP-CLI). Unlike the other
 * loggers it is not hook-driven: the Importer calls it directly, because
 * when the import itself just switched the Activity Log on, no logger was
 * wired at plugins_loaded in that request.
 *
 * @package LoginArmor\ActivityLog\Loggers
 * @since   2.6.0
 */

namespace LoginArmor\ActivityLog\Loggers;

use LoginArmor\ActivityLog\ActivityLogger;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SettingsLogger extends ActivityLogger {

	public function get_key(): string {
		return 'settings';
	}

	public function get_label(): string {
		return 'Settings';
	}

	/**
	 * Nothing to hook: see the class docblock.
	 */
	public function register(): void {}

	/**
	 * Record one import.
	 *
	 * @param array<string,mixed> $summary Importer summary (source, source_host, applied, unchanged, unknown, errors, login_url).
	 * @param int                 $user_id Importing user; 0 = system (WP-CLI without --user).
	 */
	public function on_imported( array $summary, int $user_id ): void {
		$host        = (string) ( $summary['source_host'] ?? '' );
		$description = sprintf(
			'Settings imported via %s from %s: %d applied, %d unchanged, %d unknown ignored, %d failed. Login URL: %s',
			(string) ( $summary['source'] ?? 'admin' ),
			'' === $host ? 'an unnamed export' : 'login-armor-settings-' . $host . '.json',
			(int) ( $summary['applied'] ?? 0 ),
			(int) ( $summary['unchanged'] ?? 0 ),
			(int) ( $summary['unknown'] ?? 0 ),
			(int) ( $summary['errors'] ?? 0 ),
			(string) ( $summary['login_url'] ?? '' )
		);

		if ( $user_id > 0 ) {
			$this->log( 'settings_imported', 'settings', 0, $host, $description, $user_id );
			return;
		}
		ActivityLogger::log_system( 'settings_imported', $host, $description );
	}
}
