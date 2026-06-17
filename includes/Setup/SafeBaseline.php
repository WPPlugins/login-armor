<?php
/**
 * Safe Baseline — the "never breaks WordPress" starter profile.
 *
 * A single source of truth, applied by both the activation onboarding wizard
 * (Simple mode) and the permanent "Apply safe baseline" button on the Settings
 * tab. It is strictly ADDITIVE and idempotent: it only ENABLES protections that
 * carry no risk of locking a user out or breaking a theme, and never disables
 * anything. It deliberately does NOT touch the riskier, choice-driven modules —
 * Hide Login, Two-Factor, the Request Firewall, aggressive Hardening toggles,
 * Password Policy, Session Management or Breach Check — those stay opt-in.
 *
 * @package LoginArmor
 * @since   2.4.0
 */

namespace LoginArmor\Setup;

use LoginArmor\Hardening;
use LoginArmor\LoginHeaders;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Applies the safe baseline profile.
 */
final class SafeBaseline {

	/**
	 * The seven hardening toggles that are safe for virtually every site — the
	 * same set behind the "Apply recommended defaults" button in the Hardening
	 * section.
	 *
	 * @var string[]
	 */
	public const RECOMMENDED_HARDENING = array(
		'disable_xmlrpc',
		'disable_file_editor',
		'hide_wp_version',
		'mask_login_errors',
		'block_php_uploads',
		'prevent_author_enum',
		'disable_directory_listing',
	);

	/**
	 * Apply the baseline. Additive + idempotent — safe to call any number of
	 * times. Returns a summary of the resulting state for the UI.
	 *
	 * @return array<string,int|bool>
	 */
	public static function apply(): array {
		// Core defensive modules (default-on; ensure they stay on).
		update_option( 'login_armor_limit_enabled', true );
		update_option( 'login_armor_detection_enabled', true );

		// Login-page security headers — standard profile, login-scoped only, so
		// there is zero risk to the front-end or admin.
		update_option( LoginHeaders::OPTION_ENABLED, true );
		if ( ! in_array( (string) get_option( LoginHeaders::OPTION_MODE, '' ), LoginHeaders::ALLOWED_MODES, true ) ) {
			update_option( LoginHeaders::OPTION_MODE, 'standard' );
		}

		// Activity Log — opt-in, zero front-end overhead, high value for a
		// beginner who wants an audit trail.
		self::enable_activity_log();

		// The seven curated safe hardening toggles.
		$hardening_count = self::apply_recommended_hardening();

		return array(
			'limit'         => true,
			'detection'     => true,
			'login_headers' => true,
			'activity_log'  => (bool) get_option( 'login_armor_activity_enabled', false ),
			'hardening'     => $hardening_count,
		);
	}

	/**
	 * Enable the Activity Log the same way the AJAX enable handler does:
	 * create the table, set the option, schedule the purge cron.
	 */
	private static function enable_activity_log(): void {
		$class = '\LoginArmor\ActivityLog\ActivityLog';
		if ( ! class_exists( $class ) ) {
			$file = LOGIN_ARMOR_DIR . 'includes/ActivityLog/ActivityLog.php';
			if ( file_exists( $file ) ) {
				require_once $file;
			}
		}
		if ( ! class_exists( $class ) ) {
			return;
		}

		$class::create_table();
		update_option( 'login_armor_activity_enabled', true );

		$hook = $class::CRON_HOOK;
		if ( '' !== $hook && ! wp_next_scheduled( $hook ) ) {
			wp_schedule_event( time(), 'daily', $hook );
		}
	}

	/**
	 * Turn on the recommended hardening toggles, preserving any the user
	 * already enabled, then sync the .htaccess rules those toggles need.
	 *
	 * @return int Number of recommended toggles now enabled.
	 */
	private static function apply_recommended_hardening(): int {
		if ( ! class_exists( '\LoginArmor\Hardening' ) ) {
			return 0;
		}

		// Start from the current settings so we never turn anything OFF.
		$settings = Hardening::get_settings();
		foreach ( self::RECOMMENDED_HARDENING as $key ) {
			$settings[ $key ] = true;
		}
		Hardening::save_settings( $settings );

		// block_php_uploads + disable_directory_listing write .htaccess; the
		// save path does not sync on its own (the AJAX handler does), so do it
		// here. Fail-soft: sync_htaccess handles unwritable filesystems itself.
		if ( method_exists( '\LoginArmor\Hardening', 'sync_htaccess' ) ) {
			Hardening::sync_htaccess();
		}

		$final = Hardening::get_settings();
		$count = 0;
		foreach ( self::RECOMMENDED_HARDENING as $key ) {
			if ( ! empty( $final[ $key ] ) ) {
				++$count;
			}
		}
		return $count;
	}
}
