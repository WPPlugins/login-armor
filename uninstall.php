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
		'login_armor_hardening',
		'login_armor_activation_acknowledged',
	];

	foreach ( $options as $option ) {
		delete_option( $option );
	}

	// Remove per-user theme preferences (v2.0.0).
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup of plugin-owned user meta.
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->usermeta} WHERE meta_key = %s",
			'login_armor_theme'
		)
	);

	// Clear any transients.
	delete_transient( 'login_armor_settings_errors' );
	delete_transient( 'login_armor_activation_acknowledged' );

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
wp_clear_scheduled_hook( 'login_armor_activity_purge' );
