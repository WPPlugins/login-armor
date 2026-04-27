<?php
/**
 * LoginArmor Incidents tab — filtered list + drill-down.
 *
 * @package LoginArmor
 *
 * @var string $active_tab
 * @var string $overview_nonce
 * @var string $admin_nonce
 * @var string $ajax_url
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only filter routing on GET.
$la_incident_id = isset( $_GET['incident'] ) ? (int) $_GET['incident'] : 0;
$la_status      = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
$la_pattern     = isset( $_GET['pattern'] ) ? sanitize_key( wp_unslash( $_GET['pattern'] ) ) : '';
$la_severity    = isset( $_GET['severity'] ) ? (int) $_GET['severity'] : 0;
$la_period      = isset( $_GET['period'] ) ? sanitize_key( wp_unslash( $_GET['period'] ) ) : '';
$la_page_num    = isset( $_GET['paged'] ) ? max( 1, (int) $_GET['paged'] ) : 1;
// phpcs:enable WordPress.Security.NonceVerification.Recommended

$la_sev_class_fn = static function ( int $sev ): string {
	if ( $sev >= 4 ) {
		return 'critical';
	}
	if ( $sev >= 3 ) {
		return 'high';
	}
	if ( $sev >= 2 ) {
		return 'medium';
	}
	return 'low';
};

$la_sev_label_fn = static function ( int $sev ): string {
	if ( $sev >= 4 ) {
		return 'CRITICAL';
	}
	if ( $sev >= 3 ) {
		return 'HIGH';
	}
	if ( $sev >= 2 ) {
		return 'MEDIUM';
	}
	return 'LOW';
};

if ( $la_incident_id > 0 ) :
	$la_drill = \LoginArmor\Detection\Incident::find_by_id( $la_incident_id );
	if ( null === $la_drill ) {
		echo '<div class="la-live-events__empty">' . esc_html__( 'Incident not found.', 'login-armor' ) . '</div>';
		return;
	}

	$la_events = \LoginArmor\Detection\Incident::get_correlated_events( $la_incident_id );
	$la_uas    = array();
	foreach ( $la_events as $la_ev ) {
		if ( ! empty( $la_ev->user_agent ) ) {
			$la_uas[ (string) $la_ev->user_agent ] = true;
		}
	}
	$la_uas = array_keys( $la_uas );

	$la_back_url = add_query_arg( array( 'page' => 'login-armor', 'tab' => 'incidents' ), admin_url( 'admin.php' ) );
	?>
	<div class="la-drill">
		<div class="la-drill__header">
			<a class="la-drill__back" href="<?php echo esc_url( $la_back_url ); ?>">← <?php esc_html_e( 'Back to incidents', 'login-armor' ); ?></a>
		</div>

		<section class="la-card">
			<div class="la-alert la-alert--<?php echo esc_attr( $la_sev_class_fn( $la_drill->severity ) ); ?>" style="margin-bottom: 0;">
				<div class="la-alert__header">
					<span class="la-alert__sev"><?php echo esc_html( $la_sev_label_fn( $la_drill->severity ) ); ?></span>
					<span class="la-alert__pattern"><?php echo esc_html( str_replace( '_', ' ', strtoupper( $la_drill->pattern ) ) ); ?></span>
					<span class="la-alert__time"><?php echo esc_html( strtoupper( $la_drill->status ) ); ?></span>
				</div>
				<dl class="la-alert__details">
					<dt><?php esc_html_e( 'Source', 'login-armor' ); ?></dt>
					<dd>
						<?php echo esc_html( '' !== $la_drill->ip ? $la_drill->ip : '—' ); ?>
						<?php if ( '' !== $la_drill->subnet ) : ?>
							<span style="color: var(--la-text-dim);">(<?php echo esc_html( $la_drill->subnet ); ?>)</span>
						<?php endif; ?>
					</dd>
					<?php if ( '' !== $la_drill->target_username ) : ?>
						<dt><?php esc_html_e( 'Target', 'login-armor' ); ?></dt>
						<dd><?php echo esc_html( $la_drill->target_username ); ?></dd>
					<?php endif; ?>
					<dt><?php esc_html_e( 'Started', 'login-armor' ); ?></dt>
					<dd><?php echo esc_html( $la_drill->started_at ); ?> UTC</dd>
					<dt><?php esc_html_e( 'Last seen', 'login-armor' ); ?></dt>
					<dd><?php echo esc_html( $la_drill->last_seen_at ); ?> UTC</dd>
					<dt><?php esc_html_e( 'Attempts', 'login-armor' ); ?></dt>
					<dd><?php echo esc_html( (string) $la_drill->events_count ); ?></dd>
					<dt><?php esc_html_e( 'Unique IPs', 'login-armor' ); ?></dt>
					<dd><?php echo esc_html( (string) $la_drill->unique_ips ); ?></dd>
					<dt><?php esc_html_e( 'Unique usernames', 'login-armor' ); ?></dt>
					<dd><?php echo esc_html( (string) $la_drill->unique_usernames ); ?></dd>
				</dl>
				<div class="la-alert__footer">
					<?php if ( 'active' === $la_drill->status ) : ?>
						<button type="button" class="la-btn" data-la-action="resolve" data-la-id="<?php echo esc_attr( (string) $la_drill->id ); ?>"><?php esc_html_e( 'Resolve', 'login-armor' ); ?></button>
						<button type="button" class="la-btn la-btn--secondary" data-la-action="ignore" data-la-id="<?php echo esc_attr( (string) $la_drill->id ); ?>"><?php esc_html_e( 'Ignore', 'login-armor' ); ?></button>
					<?php endif; ?>
					<?php if ( '' !== $la_drill->ip && filter_var( $la_drill->ip, FILTER_VALIDATE_IP ) ) : ?>
						<button type="button" class="la-btn la-btn--secondary" data-la-action="subnet-block" data-la-ip="<?php echo esc_attr( $la_drill->ip ); ?>"><?php esc_html_e( 'Block subnet', 'login-armor' ); ?></button>
						<button type="button" class="la-btn la-btn--secondary" data-la-action="ip-unblock" data-la-ip="<?php echo esc_attr( $la_drill->ip ); ?>"><?php esc_html_e( 'Unblock IP', 'login-armor' ); ?></button>
					<?php endif; ?>
				</div>
			</div>
		</section>

		<?php
		// Pedagogical card — "What is this?" per pattern.
		$la_pedagogy = [
			'brute_force' => [
				'title' => __( 'Brute Force Attack', 'login-armor' ),
				'desc'  => __( 'Same IP hammering one username with different passwords. Automated tools cycle through common passwords trying to guess yours.', 'login-armor' ),
				'todo'  => __( 'Change the targeted account\'s password immediately. Consider enabling Hide Login to conceal your login URL.', 'login-armor' ),
			],
			'credential_stuffing' => [
				'title' => __( 'Credential Stuffing', 'login-armor' ),
				'desc'  => __( 'Same IP trying many different usernames — likely using a leaked database of email/password pairs from other breached sites.', 'login-armor' ),
				'todo'  => __( 'Force a password reset for targeted users. Enable two-factor authentication when available.', 'login-armor' ),
			],
			'enumeration' => [
				'title' => __( 'Username Enumeration', 'login-armor' ),
				'desc'  => __( 'Probing for valid usernames before attempting passwords. Attackers confirm which accounts exist to target them later.', 'login-armor' ),
				'todo'  => __( 'Ensure "Mask login errors" and "Prevent author enumeration" are enabled in Hardening settings.', 'login-armor' ),
			],
			'distributed' => [
				'title' => __( 'Distributed Attack', 'login-armor' ),
				'desc'  => __( 'Multiple IPs targeting the same username — coordinated botnet or proxy network. Harder to block by IP alone.', 'login-armor' ),
				'todo'  => __( 'Block the subnet. Consider Cloudflare or CDN-level protection for additional filtering.', 'login-armor' ),
			],
			'post_compromise' => [
				'title' => __( 'Post-Compromise Activity', 'login-armor' ),
				'desc'  => __( 'Successful login after many failures — possible compromised account. The attacker may have found valid credentials.', 'login-armor' ),
				'todo'  => __( 'Immediately reset the password. Check for unauthorized changes and review recent admin activity.', 'login-armor' ),
			],
			'targeted' => [
				'title' => __( 'Targeted Attack', 'login-armor' ),
				'desc'  => __( 'Focused attack on a high-privilege account (editor, admin). Attackers specifically chose this account for its permissions.', 'login-armor' ),
				'todo'  => __( 'Reset the password. Limit the number of admin accounts and use strong, unique passwords.', 'login-armor' ),
			],
		];

		if ( isset( $la_pedagogy[ $la_drill->pattern ] ) ) :
			$la_ped = $la_pedagogy[ $la_drill->pattern ];
		?>
		<div class="la-pedagogy">
			<div class="la-pedagogy__icon">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="20" height="20"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
			</div>
			<div class="la-pedagogy__body">
				<strong class="la-pedagogy__title"><?php echo esc_html( $la_ped['title'] ); ?></strong>
				<p class="la-pedagogy__desc"><?php echo esc_html( $la_ped['desc'] ); ?></p>
				<p class="la-pedagogy__action"><strong><?php esc_html_e( 'What to do:', 'login-armor' ); ?></strong> <?php echo esc_html( $la_ped['todo'] ); ?></p>
			</div>
		</div>
		<?php endif; ?>

		<section class="la-card">
			<div class="la-card-header">
				<h2>
					<?php esc_html_e( 'Timeline', 'login-armor' ); ?>
					<span class="la-muted">·
						<?php
						echo esc_html(
							sprintf(
								/* translators: %d: number of correlated events. */
								_n( '%d event', '%d events', count( $la_events ), 'login-armor' ),
								count( $la_events )
							)
						);
						?>
					</span>
				</h2>
			</div>
			<?php if ( empty( $la_events ) ) : ?>
				<div class="la-live-events__empty"><?php esc_html_e( 'No correlated events found.', 'login-armor' ); ?></div>
			<?php else : ?>
				<div class="la-drill__timeline">
					<?php foreach ( $la_events as $la_ev ) :
						$la_ev_badge_class = 'la-badge--fail';
						$la_ev_badge_txt   = 'FAIL';
						if ( 'success' === $la_ev->status ) {
							$la_ev_badge_class = 'la-badge--ok';
							$la_ev_badge_txt   = 'OK';
						} elseif ( 'locked' === $la_ev->status ) {
							$la_ev_badge_class = 'la-badge--lock';
							$la_ev_badge_txt   = 'LOCK';
						}
						?>
						<div class="la-drill__timeline-row">
							<span><?php echo esc_html( (string) $la_ev->log_time ); ?></span>
							<span class="la-badge <?php echo esc_attr( $la_ev_badge_class ); ?>"><?php echo esc_html( $la_ev_badge_txt ); ?></span>
							<span class="la-live-events__ip"><svg class="la-live-events__globe" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg><?php echo esc_html( (string) $la_ev->ip ); ?></span>
							<span><?php echo esc_html( '' === $la_ev->username ? '—' : (string) $la_ev->username ); ?></span>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</section>

		<?php if ( ! empty( $la_uas ) ) : ?>
			<section class="la-card">
				<div class="la-card-header">
					<h2>
						<?php esc_html_e( 'User agents observed', 'login-armor' ); ?>
						<span class="la-muted">·
							<?php
							echo esc_html(
								sprintf(
									/* translators: %d: number of unique user agents. */
									_n( '%d UA', '%d UAs', count( $la_uas ), 'login-armor' ),
									count( $la_uas )
								)
							);
							?>
						</span>
					</h2>
				</div>
				<ul class="la-drill__ua-list">
					<?php foreach ( $la_uas as $la_ua ) : ?>
						<li><?php echo esc_html( $la_ua ); ?></li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endif; ?>
	</div>
	<?php
	return;
endif;

// ===========================================================================
// List mode
// ===========================================================================
$la_per_page = 25;
$la_filters  = array(
	'status'   => $la_status,
	'pattern'  => $la_pattern,
	'severity' => $la_severity,
	'period'   => $la_period,
);

$la_total  = \LoginArmor\Detection\Incident::count_filtered( $la_filters );
$la_offset = ( $la_page_num - 1 ) * $la_per_page;
$la_rows   = \LoginArmor\Detection\Incident::get_filtered( $la_filters, $la_per_page, $la_offset );
$la_pages  = max( 1, (int) ceil( $la_total / $la_per_page ) );

$la_base_url = add_query_arg( array( 'page' => 'login-armor', 'tab' => 'incidents' ), admin_url( 'admin.php' ) );
?>
<section class="la-card">
	<div class="la-card-header">
		<h2>
			<?php esc_html_e( 'Incidents', 'login-armor' ); ?>
			<span class="la-muted">· <?php echo esc_html( number_format_i18n( $la_total ) ); ?></span>
		</h2>
	</div>

	<form method="get" class="la-filters">
		<input type="hidden" name="page" value="login-armor">
		<input type="hidden" name="tab" value="incidents">
		<label>
			<?php esc_html_e( 'Status', 'login-armor' ); ?>
			<select name="status">
				<option value="" <?php selected( $la_status, '' ); ?>><?php esc_html_e( 'All', 'login-armor' ); ?></option>
				<option value="active" <?php selected( $la_status, 'active' ); ?>>active</option>
				<option value="resolved" <?php selected( $la_status, 'resolved' ); ?>>resolved</option>
				<option value="ignored" <?php selected( $la_status, 'ignored' ); ?>>ignored</option>
			</select>
		</label>
		<label>
			<?php esc_html_e( 'Pattern', 'login-armor' ); ?>
			<select name="pattern">
				<option value="" <?php selected( $la_pattern, '' ); ?>><?php esc_html_e( 'All', 'login-armor' ); ?></option>
				<option value="brute_force" <?php selected( $la_pattern, 'brute_force' ); ?>>brute force</option>
				<option value="credential_stuffing" <?php selected( $la_pattern, 'credential_stuffing' ); ?>>credential stuffing</option>
				<option value="enumeration" <?php selected( $la_pattern, 'enumeration' ); ?>>enumeration</option>
				<option value="distributed" <?php selected( $la_pattern, 'distributed' ); ?>>distributed</option>
				<option value="post_compromise" <?php selected( $la_pattern, 'post_compromise' ); ?>>post compromise</option>
			</select>
		</label>
		<label>
			<?php esc_html_e( 'Severity', 'login-armor' ); ?>
			<select name="severity">
				<option value="0" <?php selected( $la_severity, 0 ); ?>><?php esc_html_e( 'All', 'login-armor' ); ?></option>
				<option value="1" <?php selected( $la_severity, 1 ); ?>>low</option>
				<option value="2" <?php selected( $la_severity, 2 ); ?>>medium</option>
				<option value="3" <?php selected( $la_severity, 3 ); ?>>high</option>
				<option value="4" <?php selected( $la_severity, 4 ); ?>>critical</option>
			</select>
		</label>
		<label>
			<?php esc_html_e( 'Period', 'login-armor' ); ?>
			<select name="period">
				<option value="" <?php selected( $la_period, '' ); ?>><?php esc_html_e( 'All time', 'login-armor' ); ?></option>
				<option value="24h" <?php selected( $la_period, '24h' ); ?>>24h</option>
				<option value="7d" <?php selected( $la_period, '7d' ); ?>>7d</option>
				<option value="30d" <?php selected( $la_period, '30d' ); ?>>30d</option>
			</select>
		</label>
		<div class="la-filters__actions">
			<button type="submit" class="la-btn la-btn--xs"><?php esc_html_e( 'Filter', 'login-armor' ); ?></button>
			<a class="la-btn la-btn--xs" href="<?php echo esc_url( $la_base_url ); ?>"><?php esc_html_e( 'Reset', 'login-armor' ); ?></a>
		</div>
	</form>

	<?php if ( empty( $la_rows ) ) : ?>
		<div class="la-live-events__empty"><?php esc_html_e( 'No incidents match the current filters.', 'login-armor' ); ?></div>
	<?php else : ?>
		<?php
		foreach ( $la_rows as $la_inc ) :
			$la_sev_class = $la_sev_class_fn( $la_inc->severity );
			$la_sev_label = $la_sev_label_fn( $la_inc->severity );
			$la_drill_url = add_query_arg(
				array(
					'page'     => 'login-armor',
					'tab'      => 'incidents',
					'incident' => (int) $la_inc->id,
				),
				admin_url( 'admin.php' )
			);
			?>
			<div class="la-alert la-alert--<?php echo esc_attr( $la_sev_class ); ?>">
				<div class="la-alert__header">
					<span class="la-alert__sev"><?php echo esc_html( $la_sev_label ); ?></span>
					<span class="la-alert__pattern"><?php echo esc_html( str_replace( '_', ' ', strtoupper( $la_inc->pattern ) ) ); ?></span>
					<span class="la-alert__time"><?php echo esc_html( strtoupper( $la_inc->status ) ); ?></span>
				</div>
				<div class="la-alert__metrics">
					<span><strong><?php echo esc_html( number_format_i18n( $la_inc->events_count ) ); ?></strong> <?php esc_html_e( 'attempts', 'login-armor' ); ?></span>
					<?php if ( $la_inc->unique_usernames > 0 ) : ?>
						<span><strong><?php echo esc_html( number_format_i18n( $la_inc->unique_usernames ) ); ?></strong> <?php esc_html_e( 'usernames', 'login-armor' ); ?></span>
					<?php endif; ?>
					<?php if ( $la_inc->unique_ips > 0 ) : ?>
						<span><strong><?php echo esc_html( number_format_i18n( $la_inc->unique_ips ) ); ?></strong> <?php esc_html_e( 'IPs', 'login-armor' ); ?></span>
					<?php endif; ?>
				</div>
				<dl class="la-alert__details">
					<?php if ( '' !== $la_inc->ip ) : ?>
						<dt><?php esc_html_e( 'Source', 'login-armor' ); ?></dt>
						<dd><?php echo esc_html( $la_inc->ip ); ?></dd>
					<?php endif; ?>
					<dt><?php esc_html_e( 'Last seen', 'login-armor' ); ?></dt>
					<dd><?php echo esc_html( $la_inc->last_seen_at ); ?> UTC</dd>
				</dl>
				<div class="la-alert__footer">
					<a class="la-btn" href="<?php echo esc_url( $la_drill_url ); ?>"><?php esc_html_e( 'Investigate →', 'login-armor' ); ?></a>
					<?php if ( 'active' === $la_inc->status ) : ?>
						<button type="button" class="la-btn la-btn--secondary" data-la-action="resolve" data-la-id="<?php echo esc_attr( (string) $la_inc->id ); ?>"><?php esc_html_e( 'Resolve', 'login-armor' ); ?></button>
						<button type="button" class="la-btn la-btn--secondary" data-la-action="ignore" data-la-id="<?php echo esc_attr( (string) $la_inc->id ); ?>"><?php esc_html_e( 'Ignore', 'login-armor' ); ?></button>
					<?php endif; ?>
				</div>
			</div>
		<?php endforeach; ?>

		<?php if ( $la_pages > 1 ) : ?>
			<div class="la-pagination">
				<span>
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: current page, 2: total pages, 3: total rows. */
							__( 'Page %1$d of %2$d · %3$d incidents', 'login-armor' ),
							$la_page_num,
							$la_pages,
							$la_total
						)
					);
					?>
				</span>
				<div class="la-pagination__links">
					<?php
					for ( $la_p = 1; $la_p <= $la_pages; $la_p++ ) {
						$la_url = add_query_arg(
							array(
								'page'     => 'login-armor',
								'tab'      => 'incidents',
								'status'   => $la_status,
								'pattern'  => $la_pattern,
								'severity' => $la_severity,
								'period'   => $la_period,
								'paged'    => $la_p,
							),
							admin_url( 'admin.php' )
						);
						if ( $la_p === $la_page_num ) {
							echo '<span class="la-pagination__current">' . esc_html( (string) $la_p ) . '</span>';
						} else {
							echo '<a href="' . esc_url( $la_url ) . '">' . esc_html( (string) $la_p ) . '</a>';
						}
					}
					?>
				</div>
			</div>
		<?php endif; ?>
	<?php endif; ?>
</section>
