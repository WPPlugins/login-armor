<?php
/**
 * Sidebar content for the Events tab.
 *
 * @package LoginArmor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<h3 class="la-sidebar__title"><?php esc_html_e( 'Event Log Guide', 'login-armor' ); ?></h3>

<div class="la-sidebar__section">
	<div class="la-sidebar__section-title"><?php esc_html_e( 'What gets logged', 'login-armor' ); ?></div>
	<p class="la-sidebar__text"><?php esc_html_e( 'Every login attempt is recorded with its outcome, IP address, and timestamp.', 'login-armor' ); ?></p>
</div>

<div class="la-sidebar__section">
	<div class="la-sidebar__section-title"><?php esc_html_e( 'Status Codes', 'login-armor' ); ?></div>
	<ul class="la-sidebar__list">
		<li><strong><?php esc_html_e( 'OK', 'login-armor' ); ?></strong> — <?php esc_html_e( 'successful login.', 'login-armor' ); ?></li>
		<li><strong><?php esc_html_e( 'FAIL', 'login-armor' ); ?></strong> — <?php esc_html_e( 'wrong username or password.', 'login-armor' ); ?></li>
		<li><strong><?php esc_html_e( 'LOCK', 'login-armor' ); ?></strong> — <?php esc_html_e( 'IP locked out after too many failures.', 'login-armor' ); ?></li>
	</ul>
</div>

<div class="la-sidebar__section">
	<div class="la-sidebar__section-title"><?php esc_html_e( 'Filtering & Export', 'login-armor' ); ?></div>
	<p class="la-sidebar__text"><?php esc_html_e( 'Use the filters to narrow results by status, IP, or username. The export button downloads matching events as CSV.', 'login-armor' ); ?></p>
</div>

<div class="la-sidebar__section">
	<div class="la-sidebar__section-title"><?php esc_html_e( 'Retention', 'login-armor' ); ?></div>
	<p class="la-sidebar__text"><?php esc_html_e( 'Log retention and auto-purge settings can be configured in Settings > Detection & Logs.', 'login-armor' ); ?></p>
</div>
