<?php
/**
 * LoginArmor Overview tab — premium monitoring dashboard.
 *
 * 4 blocks: Health Bento, Security Pulse, Actions Required (conditional), Live Events.
 *
 * @package LoginArmor
 *
 * @var string $active_tab
 * @var string $ajax_url
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$la_data    = \LoginArmor\Overview::get_dashboard_data();
$la_threat  = $la_data['threat'];
$la_stats   = $la_data['stats'];
$la_spark   = $la_data['sparkline'];
$la_inc     = $la_data['active_incidents'];
$la_events  = $la_data['recent_events'];
$la_summary = $la_data['summary_text'];
$la_blocked = $la_data['total_blocked'];

$la_spark_max   = max( $la_spark );
$la_spark_empty = ( 0 === $la_spark_max );
if ( $la_spark_empty ) {
	$la_spark_max = 1;
}

// Health status.
$la_hide_on    = \LoginArmor\HideLogin::is_enabled();
$la_limit_on   = (bool) get_option( 'login_armor_limit_enabled', true );
$la_hard_settings = class_exists( '\LoginArmor\Hardening' ) ? \LoginArmor\Hardening::get_settings() : array();
$la_hard_toggles  = class_exists( '\LoginArmor\Hardening' ) ? \LoginArmor\Hardening::get_toggles() : array();
$la_hard_count    = 0;
foreach ( $la_hard_toggles as $la_t ) {
	if ( ! empty( $la_hard_settings[ $la_t['key'] ] ) ) {
		++$la_hard_count;
	}
}
$la_hard_total = count( $la_hard_toggles );
$la_settings_url = add_query_arg( array( 'page' => 'login-armor', 'tab' => 'settings' ), admin_url( 'admin.php' ) );

// SVG area chart points from sparkline data.
$la_svg_w      = 400;
$la_svg_h      = 80;
$la_svg_points = array();
$la_svg_last_y = $la_svg_h;
$la_step       = $la_svg_w / 23;
foreach ( $la_spark as $la_i => $la_count ) {
	$la_x = round( $la_i * $la_step, 1 );
	$la_y = round( $la_svg_h - ( ( (int) $la_count / $la_spark_max ) * ( $la_svg_h - 4 ) ), 1 );
	$la_svg_points[] = $la_x . ',' . $la_y;
	if ( 23 === $la_i ) {
		$la_svg_last_y = $la_y;
	}
}
$la_svg_line = implode( ' ', $la_svg_points );
$la_svg_area = '0,' . $la_svg_h . ' ' . $la_svg_line . ' ' . $la_svg_w . ',' . $la_svg_h;
?>

<!-- Block 1 : Health Bento -->
<div class="la-bento-health">
	<a class="la-bento-card <?php echo $la_hide_on ? 'la-bento-card--on' : 'la-bento-card--off'; ?>" href="<?php echo esc_url( $la_settings_url . '#hide-login' ); ?>">
		<div class="la-bento-card__indicator">
			<span class="la-bento-card__dot <?php echo $la_hide_on ? 'la-bento-card__dot--on' : 'la-bento-card__dot--off'; ?>"></span>
		</div>
		<svg class="la-bento-card__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L4 5.5v5c0 5.25 3.4 10.2 8 11.5 4.6-1.3 8-6.25 8-11.5v-5L12 2z"/></svg>
		<span class="la-bento-card__name"><?php esc_html_e( 'Hide Login', 'login-armor' ); ?></span>
		<?php if ( $la_hide_on ) : ?>
			<span class="la-bento-card__badge la-bento-card__badge--on"><?php esc_html_e( 'Active', 'login-armor' ); ?></span>
		<?php else : ?>
			<span class="la-bento-card__badge la-bento-card__badge--off"><?php esc_html_e( 'Off', 'login-armor' ); ?></span>
		<?php endif; ?>
	</a>

	<a class="la-bento-card <?php echo $la_limit_on ? 'la-bento-card--on' : 'la-bento-card--off'; ?>" href="<?php echo esc_url( $la_settings_url . '#limit-login' ); ?>">
		<div class="la-bento-card__indicator">
			<span class="la-bento-card__dot <?php echo $la_limit_on ? 'la-bento-card__dot--on' : 'la-bento-card__dot--off'; ?>"></span>
		</div>
		<svg class="la-bento-card__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
		<span class="la-bento-card__name"><?php esc_html_e( 'Brute Force', 'login-armor' ); ?></span>
		<?php if ( $la_limit_on ) : ?>
			<span class="la-bento-card__badge la-bento-card__badge--on"><?php esc_html_e( 'Active', 'login-armor' ); ?></span>
		<?php else : ?>
			<span class="la-bento-card__badge la-bento-card__badge--off"><?php esc_html_e( 'Off', 'login-armor' ); ?></span>
		<?php endif; ?>
	</a>

	<a class="la-bento-card <?php echo $la_hard_count > 0 ? 'la-bento-card--on' : 'la-bento-card--off'; ?>" href="<?php echo esc_url( $la_settings_url . '#hardening' ); ?>">
		<div class="la-bento-card__indicator">
			<span class="la-bento-card__dot <?php echo $la_hard_count > 0 ? 'la-bento-card__dot--on' : 'la-bento-card__dot--off'; ?>"></span>
		</div>
		<svg class="la-bento-card__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M9 12l2 2 4-4"/></svg>
		<span class="la-bento-card__name"><?php esc_html_e( 'Hardening', 'login-armor' ); ?></span>
		<span class="la-bento-card__badge <?php echo $la_hard_count > 0 ? 'la-bento-card__badge--on' : 'la-bento-card__badge--off'; ?>"><?php echo esc_html( $la_hard_count . '/' . $la_hard_total ); ?></span>
	</a>

	<?php $la_detection_on = (bool) get_option( 'login_armor_detection_enabled', true ); ?>
	<a class="la-bento-card <?php echo $la_detection_on ? 'la-bento-card--on' : 'la-bento-card--off'; ?>" href="<?php echo esc_url( $la_settings_url . '#detection-logs' ); ?>">
		<div class="la-bento-card__indicator">
			<span class="la-bento-card__dot <?php echo $la_detection_on ? 'la-bento-card__dot--on' : 'la-bento-card__dot--off'; ?>"></span>
		</div>
		<svg class="la-bento-card__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
		<span class="la-bento-card__name"><?php esc_html_e( 'Detection', 'login-armor' ); ?></span>
		<?php if ( $la_detection_on ) : ?>
			<span class="la-bento-card__badge la-bento-card__badge--on"><?php esc_html_e( 'Active', 'login-armor' ); ?></span>
		<?php else : ?>
			<span class="la-bento-card__badge la-bento-card__badge--off"><?php esc_html_e( 'Off', 'login-armor' ); ?></span>
		<?php endif; ?>
	</a>

	<?php $la_activity_on = (bool) get_option( 'login_armor_activity_enabled', false ); ?>
	<a class="la-bento-card <?php echo $la_activity_on ? 'la-bento-card--on' : 'la-bento-card--off'; ?>" href="<?php echo esc_url( $la_settings_url . '#activity-log' ); ?>">
		<div class="la-bento-card__indicator">
			<span class="la-bento-card__dot <?php echo $la_activity_on ? 'la-bento-card__dot--on' : 'la-bento-card__dot--off'; ?>"></span>
		</div>
		<svg class="la-bento-card__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
		<span class="la-bento-card__name"><?php esc_html_e( 'Activity', 'login-armor' ); ?></span>
		<?php if ( $la_activity_on ) : ?>
			<span class="la-bento-card__badge la-bento-card__badge--on"><?php esc_html_e( 'Active', 'login-armor' ); ?></span>
		<?php else : ?>
			<span class="la-bento-card__badge la-bento-card__badge--off"><?php esc_html_e( 'Off', 'login-armor' ); ?></span>
		<?php endif; ?>
	</a>
</div>

<!-- Block 2 : Security Pulse -->
<section class="la-card la-pulse-card">
	<div class="la-pulse-card__grid">
		<div class="la-pulse-card__hero">
			<div class="la-pulse-card__hero-top">
				<div class="la-pulse-card__hero-number"><?php echo esc_html( number_format_i18n( $la_blocked ) ); ?></div>
				<span class="la-pulse-card__hero-dot"></span>
			</div>
			<div class="la-pulse-card__hero-label"><?php esc_html_e( 'attacks neutralized', 'login-armor' ); ?></div>
			<div class="la-pulse-card__hero-sub">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M9 12l2 2 4-4"/></svg>
				<?php
				echo empty( $la_inc )
					? esc_html__( 'Your site is secure', 'login-armor' )
					: esc_html(
						sprintf(
							/* translators: %d: number of active threats. */
						_n( '%d active threat', '%d active threats', count( $la_inc ), 'login-armor' ),
							count( $la_inc )
						)
					);
				?>
			</div>
			<div class="la-pulse-card__hero-checked">
				<?php esc_html_e( 'System checked:', 'login-armor' ); ?>
				<span data-la-last-check><?php echo esc_html( $la_data['last_event_ago'] ); ?></span>
			</div>
		</div>
		<div class="la-pulse-card__chart">
			<div class="la-pulse-card__chart-header">
				<span class="la-pulse-card__chart-title"><?php esc_html_e( 'Last 24 hours', 'login-armor' ); ?></span>
				<div class="la-pulse-card__counters">
					<span><strong><?php echo esc_html( number_format_i18n( (int) $la_stats['events_24h'] ) ); ?></strong> <?php esc_html_e( 'events', 'login-armor' ); ?></span>
					<span><strong><?php echo esc_html( number_format_i18n( (int) $la_stats['blocked_ips'] ) ); ?></strong> <?php esc_html_e( 'IPs', 'login-armor' ); ?></span>
					<span><strong><?php echo esc_html( number_format_i18n( (int) $la_stats['active_lockouts'] ) ); ?></strong> <?php esc_html_e( 'lockouts', 'login-armor' ); ?></span>
				</div>
			</div>
			<?php if ( $la_spark_empty ) : ?>
				<div class="la-sparkline-empty"><?php esc_html_e( 'No activity in the last 24 hours', 'login-armor' ); ?></div>
			<?php else : ?>
				<svg class="la-area-chart" viewBox="0 0 <?php echo esc_attr( (string) $la_svg_w ); ?> <?php echo esc_attr( (string) $la_svg_h ); ?>" preserveAspectRatio="none">
					<defs>
						<linearGradient id="la-chart-grad" x1="0" y1="0" x2="0" y2="1">
							<stop offset="0%" stop-color="#10B981" stop-opacity="0.12"/>
							<stop offset="100%" stop-color="#10B981" stop-opacity="0"/>
						</linearGradient>
					</defs>
					<!-- Grid lines -->
					<line x1="0" y1="20" x2="<?php echo esc_attr( (string) $la_svg_w ); ?>" y2="20" stroke="#E2E8F0" stroke-width="1" stroke-dasharray="4" opacity="0.5"/>
					<line x1="0" y1="40" x2="<?php echo esc_attr( (string) $la_svg_w ); ?>" y2="40" stroke="#E2E8F0" stroke-width="1" stroke-dasharray="4" opacity="0.5"/>
					<line x1="0" y1="60" x2="<?php echo esc_attr( (string) $la_svg_w ); ?>" y2="60" stroke="#E2E8F0" stroke-width="1" stroke-dasharray="4" opacity="0.5"/>
					<!-- Data -->
					<polygon points="<?php echo esc_attr( $la_svg_area ); ?>" fill="url(#la-chart-grad)"/>
					<polyline points="<?php echo esc_attr( $la_svg_line ); ?>" fill="none" stroke="#10B981" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>
					<circle cx="<?php echo esc_attr( (string) $la_svg_w ); ?>" cy="<?php echo esc_attr( (string) $la_svg_last_y ); ?>" r="4" fill="#FFFFFF" stroke="#10B981" stroke-width="2" class="la-area-chart__pulse"/>
				</svg>
				<div class="la-sparkline-axis">
					<span><?php esc_html_e( '24h ago', 'login-armor' ); ?></span>
					<span><?php esc_html_e( 'now', 'login-armor' ); ?></span>
				</div>
			<?php endif; ?>
		</div>
	</div>
	<p class="la-summary-text"><?php echo esc_html( $la_summary ); ?></p>
</section>

<?php if ( ! empty( $la_inc ) ) : ?>
<!-- Block 3 : Actions Required -->
<section class="la-card">
	<div class="la-card-header">
		<h2><?php esc_html_e( 'Actions required', 'login-armor' ); ?></h2>
		<div class="la-card-header__right">
			<a class="la-card-header__link" href="<?php echo esc_url( add_query_arg( array( 'page' => 'login-armor', 'tab' => 'incidents' ), admin_url( 'admin.php' ) ) ); ?>">
				<?php esc_html_e( 'view all →', 'login-armor' ); ?>
			</a>
		</div>
	</div>
	<?php foreach ( $la_inc as $la_row ) : ?>
		<div class="la-alert la-alert--<?php echo esc_attr( $la_row['severity_class'] ); ?>">
			<div class="la-alert__header">
				<span class="la-alert__sev"><?php echo esc_html( $la_row['severity_label'] ); ?></span>
				<span class="la-alert__pattern"><?php echo esc_html( $la_row['pattern_label'] ); ?></span>
				<span class="la-alert__time"><?php echo esc_html( (string) $la_row['started_ago'] ); ?></span>
			</div>
			<div class="la-alert__metrics">
				<span><strong><?php echo esc_html( number_format_i18n( (int) $la_row['events_count'] ) ); ?></strong> <?php esc_html_e( 'attempts', 'login-armor' ); ?></span>
				<?php if ( (int) $la_row['unique_ips'] > 0 ) : ?>
					<span><strong><?php echo esc_html( number_format_i18n( (int) $la_row['unique_ips'] ) ); ?></strong> <?php esc_html_e( 'IPs', 'login-armor' ); ?></span>
				<?php endif; ?>
			</div>
			<div class="la-alert__footer">
				<a class="la-btn" href="<?php echo esc_url( add_query_arg( array( 'page' => 'login-armor', 'tab' => 'incidents', 'incident' => (int) $la_row['id'] ), admin_url( 'admin.php' ) ) ); ?>"><?php esc_html_e( 'Investigate →', 'login-armor' ); ?></a>
				<button type="button" class="la-btn la-btn--secondary" data-la-action="resolve" data-la-id="<?php echo esc_attr( (string) (int) $la_row['id'] ); ?>"><?php esc_html_e( 'Resolve', 'login-armor' ); ?></button>
			</div>
		</div>
	<?php endforeach; ?>
</section>
<?php endif; ?>

<!-- Block 4 : Live Events Stream -->
<section class="la-card la-card--flush">
	<div class="la-card-header">
		<h2>
			<?php esc_html_e( 'Live events', 'login-armor' ); ?>
			<span class="la-muted">·
				<?php
				echo esc_html(
					sprintf(
						/* translators: %d: number of latest events. */
						_n( '%d latest', '%d latest', count( $la_events ), 'login-armor' ),
						count( $la_events )
					)
				);
				?>
			</span>
		</h2>
		<div class="la-card-header__right">
			<button type="button" class="la-btn la-btn--xs" data-la-live-pause aria-pressed="false">
				<?php esc_html_e( 'pause', 'login-armor' ); ?>
			</button>
		</div>
	</div>
	<div class="la-live-events__header">
		<span><?php esc_html_e( 'Time', 'login-armor' ); ?></span>
		<span><?php esc_html_e( 'Status', 'login-armor' ); ?></span>
		<span><?php esc_html_e( 'Source', 'login-armor' ); ?></span>
		<span><?php esc_html_e( 'User', 'login-armor' ); ?></span>
		<span><?php esc_html_e( 'When', 'login-armor' ); ?></span>
	</div>
	<div class="la-live-events" data-la-live-events>
		<?php if ( empty( $la_events ) ) : ?>
			<div class="la-live-events__empty">
				<?php esc_html_e( 'No events recorded yet.', 'login-armor' ); ?>
			</div>
		<?php else : ?>
			<?php foreach ( $la_events as $la_ev ) : ?>
				<?php
				$la_badge_class = 'la-badge--fail';
				$la_status_txt  = 'FAIL';
				if ( 'success' === $la_ev['status'] ) {
					$la_badge_class = 'la-badge--ok';
					$la_status_txt  = 'OK';
				} elseif ( 'locked' === $la_ev['status'] ) {
					$la_badge_class = 'la-badge--lock';
					$la_status_txt  = 'LOCK';
				}
				?>
				<div class="la-live-events__row" data-la-event-id="<?php echo esc_attr( (string) (int) $la_ev['id'] ); ?>">
					<span class="la-live-events__time"><?php echo esc_html( $la_ev['time_short'] ); ?></span>
					<span class="la-badge <?php echo esc_attr( $la_badge_class ); ?>"><?php echo esc_html( $la_status_txt ); ?></span>
					<span class="la-live-events__ip">
						<svg class="la-live-events__globe" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg>
						<?php echo esc_html( $la_ev['ip'] ); ?>
					</span>
					<span class="la-live-events__user"><?php echo esc_html( '' === $la_ev['username'] ? '—' : $la_ev['username'] ); ?></span>
					<span class="la-live-events__ago"><?php echo esc_html( (string) $la_ev['ago'] ); ?></span>
				</div>
			<?php endforeach; ?>
		<?php endif; ?>
	</div>
</section>
