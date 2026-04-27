<?php
/**
 * LoginArmor Protection tab — status overview with quick actions.
 *
 * Shows the current protection status of all configurable modules
 * with links to Settings for activation/configuration.
 *
 * @package LoginArmor
 *
 * @var string $active_tab
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$la_hide_on    = \LoginArmor\HideLogin::is_enabled();
$la_hide_slug  = get_option( 'login_armor_hide_slug', '' );
$la_limit_on   = (bool) get_option( 'login_armor_limit_enabled', true );
$la_hardening  = class_exists( '\LoginArmor\Hardening' ) ? \LoginArmor\Hardening::get_toggles() : array();
$la_hard_count = 0;
foreach ( $la_hardening as $la_val ) {
	if ( $la_val ) {
		++$la_hard_count;
	}
}
$la_hard_total  = count( $la_hardening );
$la_detection_on = (bool) get_option( 'login_armor_detection_enabled', true );
$la_settings_url = add_query_arg( array( 'page' => 'login-armor', 'tab' => 'settings' ), admin_url( 'admin.php' ) );
?>
<section class="la-card">
	<div class="la-card-header">
		<h2><?php esc_html_e( 'Protection Status', 'login-armor' ); ?></h2>
		<div class="la-card-header__right">
			<a class="la-btn la-btn--xs" href="<?php echo esc_url( $la_settings_url ); ?>"><?php esc_html_e( 'Settings', 'login-armor' ); ?> &rarr;</a>
		</div>
	</div>

	<div class="la-protection-grid">
		<div class="la-protection-item <?php echo $la_hide_on ? 'la-protection-item--on' : 'la-protection-item--off'; ?>">
			<div class="la-protection-item__icon">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
					<path d="M12 2L4 5.5v5c0 5.25 3.4 10.2 8 11.5 4.6-1.3 8-6.25 8-11.5v-5L12 2z"/>
				</svg>
			</div>
			<div class="la-protection-item__info">
				<strong><?php esc_html_e( 'Hide Login', 'login-armor' ); ?></strong>
				<?php if ( $la_hide_on ) : ?>
					<span class="la-protection-item__status la-protection-item__status--on"><?php esc_html_e( 'Active', 'login-armor' ); ?></span>
					<span class="la-protection-item__detail"><?php echo esc_html( sprintf( /* translators: %s: login slug. */ __( 'Slug: /%s', 'login-armor' ), $la_hide_slug ) ); ?></span>
				<?php else : ?>
					<span class="la-protection-item__status la-protection-item__status--off"><?php esc_html_e( 'Disabled', 'login-armor' ); ?></span>
					<a class="la-protection-item__action" href="<?php echo esc_url( $la_settings_url . '#hide-login' ); ?>"><?php esc_html_e( 'Enable in Settings', 'login-armor' ); ?> &rarr;</a>
				<?php endif; ?>
			</div>
		</div>

		<div class="la-protection-item <?php echo $la_limit_on ? 'la-protection-item--on' : 'la-protection-item--off'; ?>">
			<div class="la-protection-item__icon">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
					<rect x="3" y="11" width="18" height="11" rx="2"/>
					<path d="M7 11V7a5 5 0 0110 0v4"/>
				</svg>
			</div>
			<div class="la-protection-item__info">
				<strong><?php esc_html_e( 'Brute Force Protection', 'login-armor' ); ?></strong>
				<?php if ( $la_limit_on ) : ?>
					<span class="la-protection-item__status la-protection-item__status--on"><?php esc_html_e( 'Active', 'login-armor' ); ?></span>
					<?php
					$la_locked_count = \LoginArmor\LimitLogin::get_locked_ips_count();
					$la_retries_cfg  = (int) get_option( 'login_armor_allowed_retries', 4 );
					$la_lockout_cfg  = (int) get_option( 'login_armor_lockout_duration', 20 );
					?>
					<span class="la-protection-item__detail">
						<?php
						echo esc_html(
							sprintf(
								/* translators: 1: locked IP count, 2: allowed retries, 3: lockout duration in minutes. */
								__( '%1$d IPs locked out · %2$d retries / %3$d min lockout', 'login-armor' ),
								$la_locked_count,
								$la_retries_cfg,
								$la_lockout_cfg
							)
						);
						?>
					</span>
					<a class="la-protection-item__action" href="<?php echo esc_url( $la_settings_url . '#limit-login' ); ?>"><?php esc_html_e( 'Configure', 'login-armor' ); ?> &rarr;</a>
				<?php else : ?>
					<span class="la-protection-item__status la-protection-item__status--off"><?php esc_html_e( 'Disabled', 'login-armor' ); ?></span>
					<a class="la-protection-item__action" href="<?php echo esc_url( $la_settings_url . '#limit-login' ); ?>"><?php esc_html_e( 'Enable in Settings', 'login-armor' ); ?> &rarr;</a>
				<?php endif; ?>
			</div>
		</div>

		<div class="la-protection-item <?php echo $la_hard_count > 0 ? 'la-protection-item--on' : 'la-protection-item--off'; ?>">
			<div class="la-protection-item__icon">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
					<circle cx="12" cy="12" r="10"/>
					<path d="M9 12l2 2 4-4"/>
				</svg>
			</div>
			<div class="la-protection-item__info">
				<strong><?php esc_html_e( 'Hardening', 'login-armor' ); ?></strong>
				<span class="la-protection-item__status <?php echo $la_hard_count > 0 ? 'la-protection-item__status--on' : 'la-protection-item__status--off'; ?>">
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: active toggle count, 2: total toggle count. */
							__( '%1$d / %2$d active', 'login-armor' ),
							$la_hard_count,
							$la_hard_total
						)
					);
					?>
				</span>
				<a class="la-protection-item__action" href="<?php echo esc_url( $la_settings_url . '#hardening' ); ?>"><?php esc_html_e( 'Configure', 'login-armor' ); ?> &rarr;</a>
			</div>
		</div>

		<!-- Detection & Logs -->
		<div class="la-protection-item <?php echo $la_detection_on ? 'la-protection-item--on' : 'la-protection-item--off'; ?>">
			<div class="la-protection-item__icon">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
					<path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/>
					<path d="M14 2v6h6"/>
					<line x1="16" y1="13" x2="8" y2="13"/>
					<line x1="16" y1="17" x2="8" y2="17"/>
				</svg>
			</div>
			<div class="la-protection-item__info">
				<strong><?php esc_html_e( 'Detection & Logs', 'login-armor' ); ?></strong>
				<?php if ( $la_detection_on ) : ?>
					<span class="la-protection-item__status la-protection-item__status--on"><?php esc_html_e( 'Active', 'login-armor' ); ?></span>
				<?php else : ?>
					<span class="la-protection-item__status la-protection-item__status--off"><?php esc_html_e( 'Disabled', 'login-armor' ); ?></span>
				<?php endif; ?>
				<a class="la-protection-item__action" href="<?php echo esc_url( $la_settings_url . '#detection-logs' ); ?>"><?php esc_html_e( 'Configure', 'login-armor' ); ?> &rarr;</a>
			</div>
		</div>
	</div>

	<?php
	// Cache plugin warning (only when Hide Login is enabled).
	$la_cache_plugins = array();
	if ( is_plugin_active( 'wp-rocket/wp-rocket.php' ) ) {
		$la_cache_plugins[] = 'WP Rocket';
	}
	if ( is_plugin_active( 'litespeed-cache/litespeed-cache.php' ) ) {
		$la_cache_plugins[] = 'LiteSpeed Cache';
	}
	if ( is_plugin_active( 'w3-total-cache/w3-total-cache.php' ) ) {
		$la_cache_plugins[] = 'W3 Total Cache';
	}

	if ( ! empty( $la_cache_plugins ) && $la_hide_on ) :
	?>
	<div class="la-alert la-alert--medium" style="margin-top: var(--la-space-3);">
		<div class="la-alert__header">
			<span class="la-alert__sev"><?php esc_html_e( 'NOTICE', 'login-armor' ); ?></span>
			<span class="la-alert__pattern"><?php esc_html_e( 'Cache Plugin Detected', 'login-armor' ); ?></span>
		</div>
		<div class="la-alert__metrics">
			<?php
			echo esc_html(
				sprintf(
					/* translators: %s: comma-separated list of active cache plugin names. */
					__( '%s is active. Make sure to exclude your login URL from page caching to prevent lockout issues.', 'login-armor' ),
					implode( ', ', $la_cache_plugins )
				)
			);
			?>
		</div>
	</div>
	<?php endif; ?>
</section>
