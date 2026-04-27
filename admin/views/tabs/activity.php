<?php
/**
 * LoginArmor Activity tab — paginated admin action log with filters.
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

require_once LOGIN_ARMOR_DIR . 'includes/ActivityLog/ActivityLog.php';

$la_act_enabled = \LoginArmor\ActivityLog\ActivityLog::is_enabled();

if ( ! $la_act_enabled ) : ?>
	<section class="la-card">
		<div class="la-card-body" style="text-align:center; padding: var(--la-space-8) var(--la-space-5);">
			<p class="la-muted" style="font-size: 15px;">
				<?php esc_html_e( 'Activity logging is disabled. Enable it in Settings to start tracking admin actions.', 'login-armor' ); ?>
			</p>
			<a class="la-btn la-btn--primary" href="<?php echo esc_url( add_query_arg( [ 'page' => 'login-armor', 'tab' => 'settings' ], admin_url( 'admin.php' ) ) . '#activity-log' ); ?>">
				<?php esc_html_e( 'Go to Settings', 'login-armor' ); ?>
			</a>
		</div>
	</section>
<?php
	return;
endif;

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only filter routing on GET.
$la_act_type    = isset( $_GET['object_type'] ) ? sanitize_key( wp_unslash( $_GET['object_type'] ) ) : '';
$la_act_user    = isset( $_GET['user_id'] ) ? absint( wp_unslash( $_GET['user_id'] ) ) : 0;
$la_act_period  = isset( $_GET['period'] ) ? sanitize_key( wp_unslash( $_GET['period'] ) ) : '';
$la_act_page    = isset( $_GET['paged'] ) ? max( 1, (int) $_GET['paged'] ) : 1;
// phpcs:enable WordPress.Security.NonceVerification.Recommended

$la_act_per_page = 50;
$la_act_filters  = [
	'object_type' => $la_act_type,
	'user_id'     => $la_act_user > 0 ? (string) $la_act_user : '',
	'period'      => $la_act_period,
];

$la_act_total  = \LoginArmor\ActivityLog\ActivityLog::count_logs( $la_act_filters );
$la_act_offset = ( $la_act_page - 1 ) * $la_act_per_page;
$la_act_rows   = \LoginArmor\ActivityLog\ActivityLog::get_logs( $la_act_filters, $la_act_per_page, $la_act_offset );
$la_act_pages  = max( 1, (int) ceil( $la_act_total / $la_act_per_page ) );

$la_act_base_url = add_query_arg( [ 'page' => 'login-armor', 'tab' => 'activity' ], admin_url( 'admin.php' ) );
$la_act_users = \LoginArmor\ActivityLog\ActivityLog::get_admin_users();

$la_act_colors = [
	'created'     => 'la-badge--ok',
	'uploaded'    => 'la-badge--ok',
	'installed'   => 'la-badge--ok',
	'updated'     => 'la-badge--info',
	'changed'     => 'la-badge--info',
	'activated'   => 'la-badge--warn',
	'restored'    => 'la-badge--warn',
	'deactivated' => 'la-badge--warn',
	'trashed'     => 'la-badge--fail',
	'deleted'     => 'la-badge--fail',
];
?>
<section class="la-card la-card--flush">
	<div class="la-card-header">
		<h2>
			<?php esc_html_e( 'Activity', 'login-armor' ); ?>
			<span class="la-muted">· <?php echo esc_html( number_format_i18n( $la_act_total ) ); ?></span>
		</h2>
	</div>

	<form method="get" class="la-filters">
		<input type="hidden" name="page" value="login-armor">
		<input type="hidden" name="tab" value="activity">
		<label>
			<?php esc_html_e( 'Type', 'login-armor' ); ?>
			<select name="object_type">
				<option value="" <?php selected( $la_act_type, '' ); ?>><?php esc_html_e( 'All', 'login-armor' ); ?></option>
				<option value="post" <?php selected( $la_act_type, 'post' ); ?>><?php esc_html_e( 'Posts', 'login-armor' ); ?></option>
				<option value="media" <?php selected( $la_act_type, 'media' ); ?>><?php esc_html_e( 'Media', 'login-armor' ); ?></option>
				<option value="user" <?php selected( $la_act_type, 'user' ); ?>><?php esc_html_e( 'Users', 'login-armor' ); ?></option>
				<option value="plugin" <?php selected( $la_act_type, 'plugin' ); ?>><?php esc_html_e( 'Plugins', 'login-armor' ); ?></option>
				<option value="theme" <?php selected( $la_act_type, 'theme' ); ?>><?php esc_html_e( 'Themes', 'login-armor' ); ?></option>
				<option value="option" <?php selected( $la_act_type, 'option' ); ?>><?php esc_html_e( 'Options', 'login-armor' ); ?></option>
			</select>
		</label>
		<label>
			<?php esc_html_e( 'User', 'login-armor' ); ?>
			<select name="user_id">
				<option value="" <?php selected( $la_act_user, 0 ); ?>><?php esc_html_e( 'All', 'login-armor' ); ?></option>
				<?php foreach ( $la_act_users as $la_u ) : ?>
					<option value="<?php echo esc_attr( $la_u->ID ); ?>" <?php selected( $la_act_user, (int) $la_u->ID ); ?>>
						<?php echo esc_html( $la_u->display_name . ' (' . $la_u->user_login . ')' ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</label>
		<label>
			<?php esc_html_e( 'Period', 'login-armor' ); ?>
			<select name="period">
				<option value="" <?php selected( $la_act_period, '' ); ?>><?php esc_html_e( 'All time', 'login-armor' ); ?></option>
				<option value="today" <?php selected( $la_act_period, 'today' ); ?>><?php esc_html_e( 'Today', 'login-armor' ); ?></option>
				<option value="7d" <?php selected( $la_act_period, '7d' ); ?>>7d</option>
				<option value="30d" <?php selected( $la_act_period, '30d' ); ?>>30d</option>
			</select>
		</label>
		<div class="la-filters__actions">
			<button type="submit" class="la-btn la-btn--xs"><?php esc_html_e( 'Filter', 'login-armor' ); ?></button>
			<a class="la-btn la-btn--xs" href="<?php echo esc_url( $la_act_base_url ); ?>"><?php esc_html_e( 'Reset', 'login-armor' ); ?></a>
		</div>
	</form>

	<?php if ( empty( $la_act_rows ) ) : ?>
		<div class="la-live-events__empty"><?php esc_html_e( 'No activity matches the current filters.', 'login-armor' ); ?></div>
	<?php else : ?>
		<div class="la-activity-log">
			<div class="la-activity-log__header">
				<span><?php esc_html_e( 'Time', 'login-armor' ); ?></span>
				<span><?php esc_html_e( 'User', 'login-armor' ); ?></span>
				<span><?php esc_html_e( 'Action', 'login-armor' ); ?></span>
				<span><?php esc_html_e( 'Object', 'login-armor' ); ?></span>
				<span><?php esc_html_e( 'IP', 'login-armor' ); ?></span>
			</div>
			<?php
			foreach ( $la_act_rows as $la_row ) :
				$la_badge = 'la-badge--info';
				foreach ( $la_act_colors as $la_keyword => $la_cls ) {
					if ( str_contains( $la_row->action, $la_keyword ) ) {
						$la_badge = $la_cls;
						break;
					}
				}

				$la_time_short = wp_date( 'H:i:s', strtotime( $la_row->log_time . ' UTC' ) );
				$la_time_full  = wp_date( 'Y-m-d H:i:s T', strtotime( $la_row->log_time . ' UTC' ) );
				$la_ago        = human_time_diff( strtotime( $la_row->log_time . ' UTC' ), time() );

				$la_action_parts = explode( '_', $la_row->action );
				$la_action_verb  = ucfirst( end( $la_action_parts ) );

				$la_obj_type_label = ucfirst( $la_row->object_type );
				$la_obj_display    = $la_row->object_name !== '' ? $la_obj_type_label . ': ' . $la_row->object_name : $la_obj_type_label;
			?>
				<div class="la-activity-log__row" title="<?php echo esc_attr( $la_row->description ); ?>">
					<span class="la-activity-log__time" title="<?php echo esc_attr( $la_time_full ); ?>">
						<?php echo esc_html( $la_time_short ); ?>
						<small class="la-activity-log__ago"><?php echo esc_html( $la_ago ); ?></small>
					</span>
					<span class="la-activity-log__user">
						<?php echo get_avatar( (int) $la_row->user_id, 20 ); ?>
						<span><?php echo esc_html( $la_row->user_login ); ?></span>
						<small class="la-activity-log__role"><?php echo esc_html( $la_row->user_role ); ?></small>
					</span>
					<span><span class="la-badge <?php echo esc_attr( $la_badge ); ?>"><?php echo esc_html( $la_action_verb ); ?></span></span>
					<span class="la-activity-log__object"><?php echo esc_html( $la_obj_display ); ?></span>
					<span class="la-activity-log__ip"><?php echo esc_html( $la_row->ip ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>

		<?php if ( $la_act_pages > 1 ) : ?>
			<div class="la-pagination" style="padding: var(--la-space-3) var(--la-space-5);">
				<span>
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: current page, 2: total pages, 3: total entries. */
							__( 'Page %1$d of %2$d · %3$d entries', 'login-armor' ),
							$la_act_page,
							$la_act_pages,
							$la_act_total
						)
					);
					?>
				</span>
				<div class="la-pagination__links">
					<?php
					$la_act_start = max( 1, $la_act_page - 4 );
					$la_act_end   = min( $la_act_pages, $la_act_page + 4 );
					for ( $la_p = $la_act_start; $la_p <= $la_act_end; $la_p++ ) {
						$la_url = add_query_arg(
							[
								'page'        => 'login-armor',
								'tab'         => 'activity',
								'object_type' => $la_act_type,
								'user_id'     => $la_act_user > 0 ? $la_act_user : '',
								'period'      => $la_act_period,
								'paged'       => $la_p,
							],
							admin_url( 'admin.php' )
						);
						if ( $la_p === $la_act_page ) {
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
