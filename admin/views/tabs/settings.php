<?php
/**
 * Settings tab — hosts the 4 collapsible sections.
 *
 * Lot 5 delivers Hide Login. Limit Login, Detection & Logs, and Notifications
 * stay as placeholders until Lots 6 and 7.
 *
 * @package LoginArmor
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$la_enabled = \LoginArmor\HideLogin::is_enabled();
$la_slug    = (string) get_option( \LoginArmor\HideLogin::OPTION_SLUG, '' );

// When Hide Login is disabled the constructor early-returns and skips its
// own self-heal, so an empty slug could reach the view. Default to
// "loginarmor" so the URL preview is never blank.
if ( '' === $la_slug ) {
	$la_slug = 'loginarmor';
	update_option( \LoginArmor\HideLogin::OPTION_SLUG, $la_slug );
}

$la_login_url     = home_url( '/' . $la_slug );
$la_redirect_type = (string) get_option( \LoginArmor\HideLogin::OPTION_REDIRECT_TYPE, 'notfound' );
$la_redirect_url  = (string) get_option( \LoginArmor\HideLogin::OPTION_REDIRECT_URL, '' );

include LOGIN_ARMOR_DIR . 'admin/views/sections/hide-login.php';

$la_hardening = \LoginArmor\Hardening::get_settings();
$la_toggles   = \LoginArmor\Hardening::get_toggles();

include LOGIN_ARMOR_DIR . 'admin/views/sections/hardening.php';

// Lot 6 — Brute Force Protection section.
$la_limit_enabled    = (bool) get_option( 'login_armor_limit_enabled', true );
$la_allowed_retries  = (int) get_option( 'login_armor_allowed_retries', 4 );
$la_lockout_duration = (int) get_option( 'login_armor_lockout_duration', 20 );
$la_max_lockouts     = (int) get_option( 'login_armor_max_lockouts', 4 );
$la_long_duration    = (int) get_option( 'login_armor_long_duration', 24 );
$la_valid_duration   = (int) get_option( 'login_armor_valid_duration', 24 );
$la_whitelist_ips    = (string) get_option( 'login_armor_whitelist_ips', '' );
$la_notify_threshold = (int) get_option( 'login_armor_notify_threshold', 5 );
$la_notify_email     = (string) get_option( 'login_armor_notify_email', '' );
$la_ip_method        = (string) get_option( 'login_armor_ip_method', 'REMOTE_ADDR' );

include LOGIN_ARMOR_DIR . 'admin/views/sections/limit-login.php';

// Lot 6 — Detection & Logs section.
$la_detection_enabled = (bool) get_option( 'login_armor_detection_enabled', true );
$la_retention_days    = (int) get_option( 'login_armor_log_retention_days',
	(int) get_option( 'login_armor_logs_auto_purge', 90 )
);
$la_auto_purge        = (bool) get_option( 'login_armor_auto_purge', true );

include LOGIN_ARMOR_DIR . 'admin/views/sections/detection-logs.php';

// Lot 9 — Activity Log section.
$la_activity_enabled   = (bool) get_option( 'login_armor_activity_enabled', false );
$la_activity_retention = (int) get_option( 'login_armor_activity_retention', 90 );

include LOGIN_ARMOR_DIR . 'admin/views/sections/activity-settings.php';
?>

<?php
// Lot 7 — Notifications section.
$la_notif_channel      = (string) get_option( 'login_armor_notif_channel', 'disabled' );
$la_notif_webhook_url  = (string) get_option( 'login_armor_notif_webhook_url', '' );
$la_notif_min_severity = (int) get_option( 'login_armor_notif_min_severity', 2 );
$la_notif_rate_limit   = (int) get_option( 'login_armor_notif_rate_limit', 10 );

include LOGIN_ARMOR_DIR . 'admin/views/sections/notifications.php';
?>

<div class="la-sticky-bar" data-la-sticky-bar>
	<span class="la-sticky-bar__hint">
		<span class="la-sticky-bar__dot"></span>
		<?php esc_html_e( 'Unsaved changes', 'login-armor' ); ?>
	</span>
	<button type="button" class="la-btn la-btn--ghost" data-la-action="discard"><?php esc_html_e( 'Discard', 'login-armor' ); ?></button>
	<button type="button" class="la-btn la-btn--primary" data-la-action="save-all"><?php esc_html_e( 'Save all changes', 'login-armor' ); ?></button>
</div>
