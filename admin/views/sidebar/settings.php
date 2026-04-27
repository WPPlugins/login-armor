<?php
/**
 * Sidebar content for the Settings tab.
 *
 * @package LoginArmor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<h3 class="la-sidebar__title"><?php esc_html_e( 'Settings Guide', 'login-armor' ); ?></h3>

<div class="la-sidebar__section">
	<div class="la-sidebar__section-title"><?php esc_html_e( 'Hide Login', 'login-armor' ); ?></div>
	<p class="la-sidebar__text"><?php esc_html_e( 'Replaces wp-login.php with a custom secret URL. Anyone visiting the old URL gets a 404.', 'login-armor' ); ?></p>
</div>

<div class="la-sidebar__section">
	<div class="la-sidebar__section-title"><?php esc_html_e( 'Hardening', 'login-armor' ); ?></div>
	<p class="la-sidebar__text"><?php esc_html_e( 'One-click security toggles. Each toggle hardens a specific attack surface. The score ring shows your overall progress.', 'login-armor' ); ?></p>
</div>

<div class="la-sidebar__section">
	<div class="la-sidebar__section-title"><?php esc_html_e( 'Brute Force', 'login-armor' ); ?></div>
	<ul class="la-sidebar__list">
		<li><strong><?php esc_html_e( 'Lockout duration', 'login-armor' ); ?></strong> — <?php esc_html_e( 'how long an IP is locked. Default: 20 min.', 'login-armor' ); ?></li>
		<li><strong><?php esc_html_e( 'Reset period', 'login-armor' ); ?></strong> — <?php esc_html_e( 'failures forgotten after this time. Default: 12h.', 'login-armor' ); ?></li>
		<li><strong><?php esc_html_e( 'Max lockouts', 'login-armor' ); ?></strong> — <?php esc_html_e( 'triggers a long ban. Default: 4.', 'login-armor' ); ?></li>
		<li><strong><?php esc_html_e( 'Long ban', 'login-armor' ); ?></strong> — <?php esc_html_e( 'extended ban for repeat offenders. Default: 24h.', 'login-armor' ); ?></li>
		<li><strong><?php esc_html_e( 'IP safelist', 'login-armor' ); ?></strong> — <?php esc_html_e( 'IPs never locked out. Add yours.', 'login-armor' ); ?></li>
	</ul>
</div>

<div class="la-sidebar__section">
	<div class="la-sidebar__section-title"><?php esc_html_e( 'Detection & Logs', 'login-armor' ); ?></div>
	<ul class="la-sidebar__list">
		<li><strong><?php esc_html_e( 'Log retention', 'login-armor' ); ?></strong> — <?php esc_html_e( 'how long logs are kept.', 'login-armor' ); ?></li>
		<li><strong><?php esc_html_e( 'Auto-purge', 'login-armor' ); ?></strong> — <?php esc_html_e( 'auto-deletes old logs daily.', 'login-armor' ); ?></li>
	</ul>
</div>

<div class="la-sidebar__section">
	<div class="la-sidebar__section-title"><?php esc_html_e( 'Activity Log', 'login-armor' ); ?></div>
	<p class="la-sidebar__text"><?php esc_html_e( 'Tracks admin actions (post edits, plugin changes, user modifications) to detect compromised accounts. Opt-in — zero overhead when disabled.', 'login-armor' ); ?></p>
</div>

<div class="la-sidebar__section">
	<div class="la-sidebar__section-title"><?php esc_html_e( 'Notifications', 'login-armor' ); ?></div>
	<p class="la-sidebar__text"><?php esc_html_e( 'Get alerted via Slack, Discord, or a custom webhook when attacks reach a threshold. Use the Test button to verify your URL.', 'login-armor' ); ?></p>
</div>
