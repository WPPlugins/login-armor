<?php
/**
 * LoginArmor — WP Dashboard widget.
 *
 * Shows a quick security status overview on the WordPress Dashboard.
 *
 * @package LoginArmor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables scoped to this include file.

global $wpdb;

// Total attacks neutralized.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$la_total_block = (int) $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM {$wpdb->prefix}login_armor_logs WHERE status IN (%s, %s)",
		'failed',
		'locked'
	)
);

// Last 24h.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$la_last_24h = (int) $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM {$wpdb->prefix}login_armor_logs WHERE status IN (%s, %s) AND log_time >= %s",
		'failed',
		'locked',
		gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS )
	)
);

// Unique IPs last 7 days.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$la_unique_ips = (int) $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(DISTINCT ip) FROM {$wpdb->prefix}login_armor_logs WHERE status IN (%s, %s) AND log_time >= %s",
		'failed',
		'locked',
		gmdate( 'Y-m-d H:i:s', time() - WEEK_IN_SECONDS )
	)
);

// Last blocked event.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$la_last_event = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT log_time FROM {$wpdb->prefix}login_armor_logs WHERE status IN (%s, %s) ORDER BY id DESC LIMIT 1",
		'failed',
		'locked'
	)
);
$la_last_ago = '';
if ( $la_last_event ) {
	$la_diff = time() - strtotime( $la_last_event . ' UTC' );
	if ( $la_diff < 3600 ) {
		$la_last_ago = sprintf(
			/* translators: %d: number of minutes */
			__( '%d min ago', 'login-armor' ),
			max( 1, intdiv( $la_diff, 60 ) )
		);
	} elseif ( $la_diff < 86400 ) {
		$la_last_ago = sprintf(
			/* translators: %d: number of hours */
			__( '%dh ago', 'login-armor' ),
			intdiv( $la_diff, 3600 )
		);
	} else {
		$la_last_ago = sprintf(
			/* translators: %d: number of days */
			__( '%dd ago', 'login-armor' ),
			intdiv( $la_diff, 86400 )
		);
	}
}

// Service statuses.
$la_hide_on   = class_exists( '\LoginArmor\HideLogin' ) ? \LoginArmor\HideLogin::is_enabled() : false;
$la_hide_slug = $la_hide_on ? get_option( 'login_armor_login_slug', '' ) : '';
$la_limit_on  = (bool) get_option( 'login_armor_limit_enabled', true );

$la_hard_settings = class_exists( '\LoginArmor\Hardening' ) ? \LoginArmor\Hardening::get_settings() : [];
$la_hard_toggles  = class_exists( '\LoginArmor\Hardening' ) ? \LoginArmor\Hardening::get_toggles() : [];
$la_hard_active   = 0;
foreach ( $la_hard_toggles as $la_t ) {
	if ( ! empty( $la_hard_settings[ $la_t['key'] ] ) ) {
		++$la_hard_active;
	}
}
$la_hard_total = count( $la_hard_toggles );
$la_hard_pct   = $la_hard_total > 0 ? round( ( $la_hard_active / $la_hard_total ) * 100 ) : 0;

$la_detect_on    = (bool) get_option( 'login_armor_detection_enabled', true );
$la_overview_url  = add_query_arg( [ 'page' => 'login-armor', 'tab' => 'overview' ], admin_url( 'admin.php' ) );
$la_settings_url  = add_query_arg( [ 'page' => 'login-armor', 'tab' => 'settings' ], admin_url( 'admin.php' ) );
$la_act_widget_on = (bool) get_option( 'login_armor_activity_enabled', false );
$la_services_on   = (int) $la_hide_on + (int) $la_limit_on + (int) ( $la_hard_active > 0 ) + (int) $la_detect_on + (int) $la_act_widget_on;
?>
<div class="la-widget">
	<div class="la-widget__hero">
		<div class="la-widget__shield la-widget__shield--<?php echo $la_services_on >= 3 ? 'ok' : 'warn'; ?>">
			<svg viewBox="0 0 24 24" fill="none" width="24" height="24">
				<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" stroke="<?php echo $la_services_on >= 3 ? '#10B981' : '#F59E0B'; ?>" stroke-width="1.5"/>
				<?php if ( $la_services_on >= 3 ) : ?>
					<path d="M9 12l2 2 4-4" stroke="#10B981" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
				<?php else : ?>
					<path d="M12 8v4M12 16h.01" stroke="#F59E0B" stroke-width="2" stroke-linecap="round"/>
				<?php endif; ?>
			</svg>
		</div>
		<div class="la-widget__hero-data">
			<div class="la-widget__hero-count"><?php echo esc_html( number_format_i18n( $la_total_block ) ); ?></div>
			<div class="la-widget__hero-label"><?php esc_html_e( 'Attacks Neutralized', 'login-armor' ); ?></div>
		</div>
	</div>

	<div class="la-widget__stats">
		<div class="la-widget__stat">
			<div class="la-widget__stat-value"><?php echo esc_html( number_format_i18n( $la_last_24h ) ); ?></div>
			<div class="la-widget__stat-label"><?php esc_html_e( 'Last 24h', 'login-armor' ); ?></div>
		</div>
		<div class="la-widget__stat">
			<div class="la-widget__stat-value"><?php echo esc_html( number_format_i18n( $la_unique_ips ) ); ?></div>
			<div class="la-widget__stat-label"><?php esc_html_e( 'IPs (7d)', 'login-armor' ); ?></div>
		</div>
		<div class="la-widget__stat">
			<div class="la-widget__stat-value"><?php echo esc_html( $la_hard_pct . '%' ); ?></div>
			<div class="la-widget__stat-label"><?php esc_html_e( 'Hardened', 'login-armor' ); ?></div>
		</div>
		<div class="la-widget__stat">
			<div class="la-widget__stat-value"><?php echo $la_last_ago ? esc_html( $la_last_ago ) : '—'; ?></div>
			<div class="la-widget__stat-label"><?php esc_html_e( 'Last event', 'login-armor' ); ?></div>
		</div>
	</div>

	<div class="la-widget__grid">
		<a class="la-widget__module <?php echo $la_hide_on ? 'la-widget__module--on' : 'la-widget__module--off'; ?>" href="<?php echo esc_url( $la_settings_url . '&section=hide-login' ); ?>">
			<div class="la-widget__module-dot"></div>
			<div class="la-widget__module-info">
				<div class="la-widget__module-name"><?php esc_html_e( 'Hide Login', 'login-armor' ); ?></div>
				<div class="la-widget__module-detail">
					<?php echo $la_hide_on ? esc_html( '/' . $la_hide_slug ) : esc_html__( 'Disabled', 'login-armor' ); ?>
				</div>
			</div>
		</a>

		<a class="la-widget__module <?php echo $la_limit_on ? 'la-widget__module--on' : 'la-widget__module--off'; ?>" href="<?php echo esc_url( $la_settings_url . '&section=limit-login' ); ?>">
			<div class="la-widget__module-dot"></div>
			<div class="la-widget__module-info">
				<div class="la-widget__module-name"><?php esc_html_e( 'Brute Force', 'login-armor' ); ?></div>
				<div class="la-widget__module-detail">
					<?php echo $la_limit_on ? esc_html__( 'Active', 'login-armor' ) : esc_html__( 'Disabled', 'login-armor' ); ?>
				</div>
			</div>
		</a>

		<a class="la-widget__module <?php echo $la_hard_active > 0 ? 'la-widget__module--on' : 'la-widget__module--off'; ?>" href="<?php echo esc_url( $la_settings_url . '&section=hardening' ); ?>">
			<div class="la-widget__module-dot"></div>
			<div class="la-widget__module-info">
				<div class="la-widget__module-name"><?php esc_html_e( 'Hardening', 'login-armor' ); ?></div>
				<div class="la-widget__module-detail"><?php echo esc_html( $la_hard_active . '/' . $la_hard_total ); ?></div>
			</div>
		</a>

		<a class="la-widget__module <?php echo $la_detect_on ? 'la-widget__module--on' : 'la-widget__module--off'; ?>" href="<?php echo esc_url( $la_settings_url . '&section=detection-logs' ); ?>">
			<div class="la-widget__module-dot"></div>
			<div class="la-widget__module-info">
				<div class="la-widget__module-name"><?php esc_html_e( 'Detection', 'login-armor' ); ?></div>
				<div class="la-widget__module-detail">
					<?php echo $la_detect_on ? esc_html__( 'Active', 'login-armor' ) : esc_html__( 'Disabled', 'login-armor' ); ?>
				</div>
			</div>
		</a>

		<?php $la_act_on = (bool) get_option( 'login_armor_activity_enabled', false ); ?>
		<a class="la-widget__module <?php echo $la_act_on ? 'la-widget__module--on' : 'la-widget__module--off'; ?>" href="<?php echo esc_url( $la_settings_url . '&section=activity-log' ); ?>">
			<div class="la-widget__module-dot"></div>
			<div class="la-widget__module-info">
				<div class="la-widget__module-name"><?php esc_html_e( 'Activity Log', 'login-armor' ); ?></div>
				<div class="la-widget__module-detail">
					<?php echo $la_act_on ? esc_html__( 'Active', 'login-armor' ) : esc_html__( 'Disabled', 'login-armor' ); ?>
				</div>
			</div>
		</a>
	</div>

	<a class="la-widget__link" href="<?php echo esc_url( $la_overview_url ); ?>">
		<?php esc_html_e( 'Open Login Armor Dashboard', 'login-armor' ); ?> →
	</a>
</div>
