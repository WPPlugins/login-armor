<?php
/**
 * Sidebar content for the Overview tab.
 *
 * @package LoginArmor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<h3 class="la-sidebar__title"><?php esc_html_e( 'About this view', 'login-armor' ); ?></h3>

<div class="la-sidebar__section">
	<div class="la-sidebar__section-title"><?php esc_html_e( 'Attacks Neutralized', 'login-armor' ); ?></div>
	<p class="la-sidebar__text"><?php esc_html_e( 'Total number of login attempts blocked by brute force protection or IP lockouts.', 'login-armor' ); ?></p>
</div>

<div class="la-sidebar__section">
	<div class="la-sidebar__section-title"><?php esc_html_e( 'Health Cards', 'login-armor' ); ?></div>
	<p class="la-sidebar__text"><?php esc_html_e( 'Each card represents a security module. Click any card to jump to its settings.', 'login-armor' ); ?></p>
	<ul class="la-sidebar__list">
		<li><strong><?php esc_html_e( 'Hide Login', 'login-armor' ); ?></strong> — <?php esc_html_e( 'conceals wp-login.php behind a secret URL.', 'login-armor' ); ?></li>
		<li><strong><?php esc_html_e( 'Brute Force', 'login-armor' ); ?></strong> — <?php esc_html_e( 'locks out IPs after repeated failures.', 'login-armor' ); ?></li>
		<li><strong><?php esc_html_e( 'Hardening', 'login-armor' ); ?></strong> — <?php esc_html_e( 'one-click security toggles.', 'login-armor' ); ?></li>
		<li><strong><?php esc_html_e( 'Detection', 'login-armor' ); ?></strong> — <?php esc_html_e( 'identifies attack patterns automatically.', 'login-armor' ); ?></li>
	</ul>
</div>

<div class="la-sidebar__section">
	<div class="la-sidebar__section-title"><?php esc_html_e( 'Activity Chart', 'login-armor' ); ?></div>
	<p class="la-sidebar__text"><?php esc_html_e( 'Login activity over the past 7 days. Spikes may indicate ongoing attacks.', 'login-armor' ); ?></p>
</div>

<div class="la-sidebar__section">
	<div class="la-sidebar__section-title"><?php esc_html_e( 'Live Events', 'login-armor' ); ?></div>
	<p class="la-sidebar__text"><?php esc_html_e( 'Most recent login attempts in real time. Red entries are failed or locked-out attempts.', 'login-armor' ); ?></p>
</div>
