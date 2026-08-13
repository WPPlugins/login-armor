<?php
/**
 * LoginArmor Uninstall Handler.
 *
 * Cleans up all plugin data when the plugin is deleted through the
 * WordPress admin interface. Removes database tables and options.
 *
 * @package LoginArmor
 * @since   1.0.0
 */

// Exit if not called by WordPress uninstall.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Remove all plugin data for a single site.
 */
function login_armor_uninstall_site(): void {
	global $wpdb;

	// Drop custom tables.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange -- Uninstall cleanup of plugin-owned tables.
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}login_armor_attempts" );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange -- Uninstall cleanup of plugin-owned tables.
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}login_armor_logs" );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange -- Uninstall cleanup of plugin-owned tables.
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}login_armor_incidents" );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange -- Uninstall cleanup of plugin-owned tables.
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}login_armor_activity" );
	// V2.1.1 — drop webhook queue table (added in V2.1.5 cleanup).
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange -- Uninstall cleanup of plugin-owned tables.
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}login_armor_webhook_queue" );

	// Delete all plugin options.
	$options = [
		'login_armor_hide_slug',
		'login_armor_hide_enabled',
		'login_armor_redirect_url',
		'login_armor_redirect_type',
		'login_armor_allowed_retries',
		'login_armor_lockout_duration',
		'login_armor_max_lockouts',
		'login_armor_long_duration',
		'login_armor_lockout_window',
		'login_armor_valid_duration',
		'login_armor_whitelist_ips',
		'login_armor_notify_email',
		'login_armor_notify_threshold',
		'login_armor_limit_enabled',
		'login_armor_detection_enabled',
		'login_armor_log_retention_days',
		'login_armor_auto_purge',
		'login_armor_logs_auto_purge',
		'login_armor_blocked_subnets',
		'login_armor_db_version',
		'login_armor_notif_channel',
		'login_armor_notif_webhook_url',
		'login_armor_notif_min_severity',
		'login_armor_notif_rate_limit',
		'login_armor_last_notif_error',
		'login_armor_activity_enabled',
		'login_armor_activity_retention',
		'login_armor_ip_method',
		'login_armor_trusted_proxies',
		'login_armor_hardening',
		// Lot 14 — Hardening: Username Blacklist.
		'login_armor_hardening_username_blacklist',
		// 2.5.1 : Hardening, public REST namespaces allowlist.
		'login_armor_hardening_rest_namespaces',
		'login_armor_activation_acknowledged',
		// V2.1.1 — Activity Log integrity chain (added in V2.1.5 cleanup).
		'login_armor_v211_chain_initialized',
		'login_armor_activity_chain_start_id',
		// V2.1.1 — Activity Log auto-verify cron flag (added in V2.1.6 cleanup).
		'login_armor_activity_auto_verify_daily',
		// V2.1.1 — Admin notice flag for chain initialization (added in V2.1.6 cleanup).
		'login_armor_v211_show_chain_init_notice',
		// V2.1.1 — Webhook dispatcher (added in V2.1.5 cleanup).
		'login_armor_webhook_enabled',
		'login_armor_webhook_url',
		'login_armor_webhook_secret',
		'login_armor_webhook_consecutive_failures',
		'login_armor_webhook_last_dead_notice',
		// V2.0.5 — Login Page Security Headers (added in V2.1.6 cleanup).
		'login_armor_login_headers_hsts',
		'login_armor_login_headers_preset',
		'login_armor_2fa_enabled',
		'login_armor_2fa_methods',
		'login_armor_2fa_enforce_roles',
		'login_armor_2fa_grace_days',
		// Lot 16 — 2FA Trusted Devices.
		'login_armor_2fa_trusted_devices_enabled',
		'login_armor_2fa_trusted_devices_duration_days',
		// Lot 16 — 2FA Recovery.
		'login_armor_2fa_recovery_enabled',
		// Lot 13 — Login Page Security Headers.
		'login_armor_login_headers_enabled',
		'login_armor_login_headers_mode',
		'login_armor_login_headers_report_uri',
		// Lot 21 — Breach Check.
		'login_armor_breach_check_enabled',
		'login_armor_breach_check_passwords',
		'login_armor_breach_check_emails',
		'login_armor_breach_check_force_reset',
		// V2.1.x — Activity Log chain salt fingerprint (added in V2.4.2 cleanup).
		'login_armor_activity_chain_salt_fp',
		// V2.2.0 — AI Security Briefing (added in V2.4.2 cleanup).
		'login_armor_ai_enabled',
		'login_armor_ai_usage',
		'login_armor_ai_deep',
		// V2.3.0 — Password Policy, Session Management, GeoIP, site-wide headers (added in V2.4.2 cleanup).
		'login_armor_password_policy',
		'login_armor_session',
		'login_armor_geoip_enabled',
		'login_armor_headers_sitewide',
		// V2.4.0 — Request Firewall + onboarding flag (added in V2.4.2 cleanup).
		'login_armor_firewall',
		'login_armor_onboarded',
		// V2.5.0 — Bot Challenge (Proof-of-Work) settings + soft-failure counter.
		'login_armor_pow',
		'login_armor_pow_softfails',
		// Legacy pre-release option name for the hardening toggles (superseded
		// by login_armor_hardening; still present on very early installs).
		'login_armor_hardening_options',
	];

	foreach ( $options as $option ) {
		delete_option( $option );
	}

	// V2.4.4 — per-IP lockout claim rows (atomic-claim bookkeeping, one option
	// per locked IP, non-autoloaded).
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup.
	$wpdb->query(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE 'login_armor_lockout_claim_%'"
	);

	// V2.4.7 - security rate-limit counters, one-time TOTP steps and recovery claims.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup.
	$wpdb->query(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE 'login_armor_hibp_public_rate_%' OR option_name LIKE 'login_armor_2fa_recovery_claim_%' OR option_name LIKE 'login_armor_2fa_account_failures_%' OR option_name LIKE 'login_armor_2fa_ip_atomic_%' OR option_name LIKE 'login_armor_2fa_totp_step_%'"
	);

	// V2.5.0 - Bot Challenge per-IP issuance rate-limit counters.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup.
	$wpdb->query(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE 'login_armor_pow_rl_%'"
	);

	// Remove per-user theme preferences (v2.0.0).
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup of plugin-owned user meta.
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->usermeta} WHERE meta_key = %s",
			'login_armor_theme'
		)
	);

	// Remove Lot 21 — Breach Check per-user flags (v2.0.5).
	$la_breach_meta_keys = array(
		'login_armor_breach_password_flagged',
		'login_armor_breach_password_count',
		'login_armor_breach_email_flagged',
		'login_armor_breach_email_breaches',
		'login_armor_breach_email_last_check',
		'login_armor_breach_last_check',
		'login_armor_breach_force_reset_needed',
	);
	foreach ( $la_breach_meta_keys as $la_breach_meta_key ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup of plugin-owned user meta.
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->usermeta} WHERE meta_key = %s",
				$la_breach_meta_key
			)
		);
	}

	// Remove Lot 12 — Obfuscate Author Slugs cached tokens.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup of plugin-owned user meta.
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->usermeta} WHERE meta_key = %s",
			'login_armor_author_slug'
		)
	);

	// Remove Lot 17 — Overview "All quiet" skipped-advice preferences.
	delete_metadata( 'user', 0, 'login_armor_skipped_advice', '', true );

	// Remove Lot 16 — 2FA Trusted Devices per-user records.
	delete_metadata( 'user', 0, 'login_armor_2fa_trusted_devices', '', true );

	// Remove Lot 16 — 2FA Recovery per-user rate-limit timestamps.
	delete_metadata( 'user', 0, 'login_armor_2fa_recovery_sent_at', '', true );

	// Remove V2.3.0 — Password Policy set-at timestamps + Session last-active markers (added in V2.4.2 cleanup).
	delete_metadata( 'user', 0, 'login_armor_password_set_at', '', true );
	delete_metadata( 'user', 0, 'login_armor_last_active', '', true );

	// Delete 2FA user meta.
	$la_2fa_meta_keys = [
		'login_armor_2fa_enabled',
		'login_armor_2fa_method',
		'login_armor_2fa_secret',
		'login_armor_2fa_confirmed',
		'login_armor_2fa_backup_codes',
		'login_armor_2fa_grace_until',
		'login_armor_2fa_last_totp_step',
	];
	foreach ( $la_2fa_meta_keys as $la_2fa_key ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup of plugin-owned user meta.
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->usermeta} WHERE meta_key = %s",
				$la_2fa_key
			)
		);
	}

	// Clear any transients.
	delete_transient( 'login_armor_settings_errors' );
	delete_transient( 'login_armor_activation_acknowledged' );

	// V2.1.6 — generalized catch-all for any login_armor_* transient
	// (covers 2fa_pending, email_otp, chain_verify_last, and any future
	// transient added without updating uninstall.php).
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup.
	$wpdb->query(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_login_armor_%' OR option_name LIKE '_transient_timeout_login_armor_%'"
	);

	// V2.4.2 — short-prefix transients (Breach Check + GeoIP caches use the
	// compact `la_` prefix; targeted per-family to avoid touching options of
	// unrelated plugins that might also start with `la_`).
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup.
	$wpdb->query(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_la_breach_pwd_%' OR option_name LIKE '_transient_timeout_la_breach_pwd_%' OR option_name LIKE '_transient_la_breach_email_%' OR option_name LIKE '_transient_timeout_la_breach_email_%' OR option_name LIKE '_transient_la_geoip_%' OR option_name LIKE '_transient_timeout_la_geoip_%'"
	);

	// Clear notification rate-limit transients (current and recent hours).
	for ( $i = 0; $i < 3; $i++ ) {
		delete_transient( 'login_armor_notif_count_' . gmdate( 'YmdH', time() - $i * HOUR_IN_SECONDS ) );
	}
}

// Handle multisite uninstall.
if ( is_multisite() ) {
	$login_armor_site_ids = get_sites( [ 'fields' => 'ids' ] );
	foreach ( $login_armor_site_ids as $login_armor_site_id ) {
		switch_to_blog( $login_armor_site_id );
		login_armor_uninstall_site();
		restore_current_blog();
	}
} else {
	login_armor_uninstall_site();
}

// Clear scheduled cron event.
wp_clear_scheduled_hook( 'login_armor_purge_logs' );
wp_clear_scheduled_hook( 'login_armor_security_counters_purge' );
wp_clear_scheduled_hook( 'login_armor_activity_purge' );
wp_clear_scheduled_hook( 'login_armor_2fa_trusted_devices_cleanup' );
wp_clear_scheduled_hook( 'login_armor_cleanup_rate_key' );
// V2.1.1 — Webhook dispatcher + Activity Log chain crons (added in V2.1.5 cleanup).
// Defense-in-depth: deactivate() also clears these, but uninstall on a
// previously-deactivated plugin would otherwise leave them scheduled.
wp_clear_scheduled_hook( 'login_armor_webhook_dispatch' );
wp_clear_scheduled_hook( 'login_armor_chain_repair' );
wp_clear_scheduled_hook( 'login_armor_chain_auto_verify' );
