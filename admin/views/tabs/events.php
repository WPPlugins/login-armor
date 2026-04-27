<?php
/**
 * LoginArmor Events tab — paginated tail with filters and CSV export.
 *
 * @package LoginArmor
 *
 * @var string $active_tab
 * @var string $admin_nonce
 * @var string $ajax_url
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only filter routing on GET.
$la_status   = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
$la_ip       = isset( $_GET['ip'] ) ? sanitize_text_field( wp_unslash( $_GET['ip'] ) ) : '';
$la_username = isset( $_GET['username'] ) ? sanitize_text_field( wp_unslash( $_GET['username'] ) ) : '';
$la_period   = isset( $_GET['period'] ) ? sanitize_key( wp_unslash( $_GET['period'] ) ) : '';
$la_page_num = isset( $_GET['paged'] ) ? max( 1, (int) $_GET['paged'] ) : 1;
// phpcs:enable WordPress.Security.NonceVerification.Recommended

$la_per_page = 50;
$la_filters  = array(
	'status'   => $la_status,
	'ip'       => $la_ip,
	'username' => $la_username,
	'period'   => $la_period,
);

$la_total  = \LoginArmor\LoginLogs::count_filtered_logs( $la_filters );
$la_offset = ( $la_page_num - 1 ) * $la_per_page;
$la_rows   = \LoginArmor\LoginLogs::get_filtered_logs( $la_filters, $la_per_page, $la_offset );
$la_pages  = max( 1, (int) ceil( $la_total / $la_per_page ) );

$la_base_url = add_query_arg( array( 'page' => 'login-armor', 'tab' => 'events' ), admin_url( 'admin.php' ) );
?>
<section class="la-card la-card--flush">
	<div class="la-card-header">
		<h2>
			<?php esc_html_e( 'Events', 'login-armor' ); ?>
			<span class="la-muted">· <?php echo esc_html( number_format_i18n( $la_total ) ); ?></span>
		</h2>
		<div class="la-card-header__right">
			<button type="button" class="la-btn la-btn--xs" data-la-action="events-export"
				data-la-status="<?php echo esc_attr( $la_status ); ?>"
				data-la-ip="<?php echo esc_attr( $la_ip ); ?>"
				data-la-username="<?php echo esc_attr( $la_username ); ?>"
				data-la-period="<?php echo esc_attr( $la_period ); ?>">
				<?php esc_html_e( 'Export CSV', 'login-armor' ); ?>
			</button>
		</div>
	</div>

	<form method="get" class="la-filters">
		<input type="hidden" name="page" value="login-armor">
		<input type="hidden" name="tab" value="events">
		<label>
			<?php esc_html_e( 'Status', 'login-armor' ); ?>
			<select name="status">
				<option value="" <?php selected( $la_status, '' ); ?>><?php esc_html_e( 'All', 'login-armor' ); ?></option>
				<option value="success" <?php selected( $la_status, 'success' ); ?>>success</option>
				<option value="failed" <?php selected( $la_status, 'failed' ); ?>>failed</option>
				<option value="locked" <?php selected( $la_status, 'locked' ); ?>>locked</option>
			</select>
		</label>
		<label>
			<?php esc_html_e( 'IP', 'login-armor' ); ?>
			<input type="text" name="ip" value="<?php echo esc_attr( $la_ip ); ?>" placeholder="192.0.2.1">
		</label>
		<label>
			<?php esc_html_e( 'Username', 'login-armor' ); ?>
			<input type="text" name="username" value="<?php echo esc_attr( $la_username ); ?>" placeholder="admin">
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
		<div class="la-live-events__empty"><?php esc_html_e( 'No events match the current filters.', 'login-armor' ); ?></div>
	<?php else : ?>
		<div class="la-live-events">
			<div class="la-live-events__header">
				<span><?php esc_html_e( 'Time', 'login-armor' ); ?></span>
				<span><?php esc_html_e( 'Status', 'login-armor' ); ?></span>
				<span><?php esc_html_e( 'Source', 'login-armor' ); ?></span>
				<span><?php esc_html_e( 'User', 'login-armor' ); ?></span>
				<span></span>
			</div>
			<?php
			foreach ( $la_rows as $la_row ) :
				$la_badge_class = 'la-badge--fail';
				$la_status_txt  = 'FAIL';
				if ( 'success' === $la_row->status ) {
					$la_badge_class = 'la-badge--ok';
					$la_status_txt  = 'OK';
				} elseif ( 'locked' === $la_row->status ) {
					$la_badge_class = 'la-badge--lock';
					$la_status_txt  = 'LOCK';
				}

				$la_time_short = wp_date( 'H:i:s', strtotime( $la_row->log_time . ' UTC' ) );
				$la_ago        = human_time_diff( strtotime( $la_row->log_time . ' UTC' ), time() );
				?>
				<div class="la-live-events__row">
					<span class="la-live-events__time"><?php echo esc_html( $la_time_short ); ?></span>
					<span class="la-badge <?php echo esc_attr( $la_badge_class ); ?>"><?php echo esc_html( $la_status_txt ); ?></span>
					<span class="la-live-events__ip"><svg class="la-live-events__globe" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg><?php echo esc_html( (string) $la_row->ip ); ?></span>
					<span class="la-live-events__user"><?php echo esc_html( '' === $la_row->username ? '—' : (string) $la_row->username ); ?></span>
					<span class="la-live-events__ago"><?php echo esc_html( $la_ago ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>

		<?php if ( $la_pages > 1 ) : ?>
			<div class="la-pagination" style="padding: var(--la-space-3) var(--la-space-5);">
				<span>
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: current page, 2: total pages, 3: total events. */
							__( 'Page %1$d of %2$d · %3$d events', 'login-armor' ),
							$la_page_num,
							$la_pages,
							$la_total
						)
					);
					?>
				</span>
				<div class="la-pagination__links">
					<?php
					$la_start_p = max( 1, $la_page_num - 4 );
					$la_end_p   = min( $la_pages, $la_page_num + 4 );
					for ( $la_p = $la_start_p; $la_p <= $la_end_p; $la_p++ ) {
						$la_url = add_query_arg(
							array(
								'page'     => 'login-armor',
								'tab'      => 'events',
								'status'   => $la_status,
								'ip'       => $la_ip,
								'username' => $la_username,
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
