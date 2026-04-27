<?php
/**
 * LoginArmor v2 admin page shell.
 *
 * This file is always included from Admin::render_page(). All variables below
 * are local to that function's scope, not globals — PHPCS can't detect the
 * inclusion context, so we suppress the non-prefix rule for this file only.
 *
 * @package LoginArmor
 *
 * @var string $active_tab       One of: overview, incidents, events, settings
 * @var string $overview_nonce   Overview AJAX refresh nonce
 * @var string $admin_nonce      Admin-action AJAX nonce (resolve/ignore/block/unblock/export)
 * @var string $ajax_url         admin-ajax.php URL
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$la_tabs = array(
	'overview'  => __( 'Overview', 'login-armor' ),
	'incidents' => __( 'Incidents', 'login-armor' ),
	'events'    => __( 'Events', 'login-armor' ),
	'activity'  => __( 'Activity', 'login-armor' ),
	'settings'  => __( 'Settings', 'login-armor' ),
);
?>
<div
	id="la-root"
	data-la-overview-nonce="<?php echo esc_attr( $overview_nonce ); ?>"
	data-la-admin-nonce="<?php echo esc_attr( $admin_nonce ); ?>"
	data-la-ajax="<?php echo esc_url( $ajax_url ); ?>"
	data-la-active-tab="<?php echo esc_attr( $active_tab ); ?>"
>
	<header class="la-topbar">
		<div class="la-topbar__brand">
			<img
				class="la-topbar__logo-img"
				src="<?php echo esc_url( LOGIN_ARMOR_URL . 'admin/assets/img/icon-128x128.png' ); ?>"
				alt="Login Armor"
				width="32"
				height="32"
			/>
			<div class="la-topbar__brand-text">
				<div class="la-topbar__brand-name">Login Armor</div>
				<div class="la-topbar__brand-tagline">Hide. Block. Watch.</div>
			</div>
		</div>
		<div class="la-topbar__meta">
			<span>last event: &mdash;</span>
		</div>
	</header>

	<nav class="la-tabs">
		<?php foreach ( $la_tabs as $la_slug => $la_label ) : ?>
			<?php
			$la_url = add_query_arg(
				array(
					'page' => 'login-armor',
					'tab'  => $la_slug,
				),
				admin_url( 'admin.php' )
			);
			?>
			<a
				class="la-tabs__link"
				href="<?php echo esc_url( $la_url ); ?>"
				<?php echo $la_slug === $active_tab ? 'aria-current="page"' : ''; ?>
			>
				<?php echo esc_html( $la_label ); ?>
			</a>
		<?php endforeach; ?>
	</nav>

	<div class="la-layout">
		<main class="la-main">
			<?php
			$la_tab_file = LOGIN_ARMOR_DIR . 'admin/views/tabs/' . $active_tab . '.php';
			if ( file_exists( $la_tab_file ) ) {
				include $la_tab_file;
			}
			?>
		</main>

		<aside class="la-sidebar">
			<div class="la-sidebar__inner">
				<?php
				$la_sidebar_file = LOGIN_ARMOR_DIR . 'admin/views/sidebar/' . $active_tab . '.php';
				if ( file_exists( $la_sidebar_file ) ) {
					include $la_sidebar_file;
				}
				?>
			</div>
			<div class="la-sidebar__cta"></div>
		</aside>
	</div>
</div>
