<?php
/**
 * Hardening section — Settings tab.
 *
 * Renders a bento grid of toggle cards for security hardening features
 * with an animated score ring showing the overall security score.
 *
 * @package LoginArmor
 *
 * @var array<string, bool>  $la_hardening Current hardening settings (key => enabled).
 * @var array<int, array{key: string, label: string, description: string}> $la_toggles Toggle definitions.
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Allowed SVG tags/attributes for wp_kses() when outputting toggle icons below.
// Icons are statically defined in this file (no user input reaches $la_icon),
// but wp_kses gives us a deterministic escape boundary that satisfies
// WordPress.Security.EscapeOutput.OutputNotEscaped.
$la_svg_allowed_html = [
	'svg'    => [
		'viewbox'         => true,
		'fill'            => true,
		'stroke'          => true,
		'stroke-width'    => true,
		'stroke-linecap'  => true,
		'stroke-linejoin' => true,
		'xmlns'           => true,
		'class'           => true,
		'aria-hidden'     => true,
	],
	'path'   => [ 'd' => true, 'fill' => true ],
	'rect'   => [ 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'fill' => true ],
	'circle' => [ 'cx' => true, 'cy' => true, 'r' => true, 'fill' => true ],
	'line'   => [ 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true ],
];

// Map toggle keys to their outline SVG icons.
$la_toggle_icons = [
	'disable_xmlrpc'           => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6L6 18M6 6l12 12"/></svg>',
	'disable_file_editor'      => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V9z"/><path d="M13 2v7h7"/></svg>',
	'hide_wp_version'          => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>',
	'mask_login_errors'        => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>',
	'disable_app_passwords'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 11-7.78 7.78 5.5 5.5 0 017.78-7.78zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/></svg>',
	'block_php_uploads'        => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path d="M14 2v6h6"/><path d="M9 15l2 2 4-4"/></svg>',
	'prevent_author_enum'      => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/><path d="M18 8l4-4M18 4l4 4"/></svg>',
	'restrict_rest_api'        => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>',
	'protect_system_files'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 19a2 2 0 01-2 2H4a2 2 0 01-2-2V5a2 2 0 012-2h5l2 3h9a2 2 0 012 2z"/><path d="M9 14l2 2 4-4"/></svg>',
	'disable_directory_listing' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/><line x1="1" y1="1" x2="23" y2="23"/></svg>',
];

// The last toggle key gets the full-width class only when total is odd.
$la_total      = count( $la_toggles );
$la_last_key   = ( $la_total % 2 !== 0 ) ? ( end( $la_toggles )['key'] ?? '' ) : '';
$la_active     = 0;

foreach ( $la_toggles as $la_t ) {
	if ( ! empty( $la_hardening[ $la_t['key'] ] ) ) {
		++$la_active;
	}
}
?>
<section class="la-card la-card--section" data-la-section="hardening">
	<header class="la-card-header">
		<div class="la-card-header__left">
			<div class="la-card-icon">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
					<rect x="3" y="11" width="18" height="11" rx="2"/>
					<path d="M7 11V7a5 5 0 0110 0v4"/>
				</svg>
			</div>
			<div>
				<h2 class="la-card-title"><?php esc_html_e( 'Hardening', 'login-armor' ); ?></h2>
				<p class="la-card-subtitle"><?php esc_html_e( 'Quick security wins. Each toggle hardens one attack surface.', 'login-armor' ); ?></p>
			</div>
		</div>
	</header>

	<div class="la-card-sep"></div>

	<div class="la-card-body">
		<div class="la-bento-layout">
			<div class="la-bento-grid" data-la-hardening-form>
				<?php foreach ( $la_toggles as $la_toggle ) :
					$la_key     = $la_toggle['key'];
					$la_is_on   = ! empty( $la_hardening[ $la_key ] );
					$la_state   = $la_is_on ? 'la-harden-card--on' : 'la-harden-card--off';
					$la_full    = ( $la_key === $la_last_key ) ? ' la-harden-card--full' : '';
					$la_icon    = $la_toggle_icons[ $la_key ] ?? '';
				?>
				<div class="la-harden-card <?php echo esc_attr( $la_state . $la_full ); ?>" data-la-toggle>
					<div class="la-harden-card__icon"><?php echo wp_kses( $la_icon, $la_svg_allowed_html ); ?></div>
					<div class="la-harden-card__text">
						<div class="la-harden-card__label"><?php echo esc_html( $la_toggle['label'] ); ?></div>
						<div class="la-harden-card__desc"><?php echo esc_html( $la_toggle['description'] ); ?></div>
					</div>
					<label class="la-toggle">
						<input
							type="checkbox"
							name="<?php echo esc_attr( $la_key ); ?>"
							value="1"
							<?php checked( $la_is_on ); ?>
						/>
						<span class="la-toggle__track"></span>
					</label>
				</div>
				<?php endforeach; ?>
			</div>

			<div class="la-score-block">
				<svg style="position:absolute;width:0;height:0" aria-hidden="true">
					<defs>
						<linearGradient id="la-emerald-grad" x1="0%" y1="0%" x2="100%" y2="100%">
							<stop offset="0%" style="stop-color:#34D399"/>
							<stop offset="100%" style="stop-color:#059669"/>
						</linearGradient>
					</defs>
				</svg>
				<svg class="la-score-ring__svg" viewBox="-10 -10 120 120">
					<circle class="la-score-ring__bg" cx="50" cy="50" r="45"/>
					<circle class="la-score-ring__fill" cx="50" cy="50" r="45" id="la-score-circle" stroke="url(#la-emerald-grad)"/>
				</svg>
				<div class="la-score-ring__value" id="la-score-value"><?php echo esc_html( $la_total > 0 ? round( ( $la_active / $la_total ) * 100 ) : 0 ); ?>%</div>
				<div class="la-score-ring__label"><?php esc_html_e( 'Security Score', 'login-armor' ); ?></div>
			</div>
		</div>

		<div class="la-hardening-defaults">
			<button type="button" class="la-btn la-btn--secondary" data-la-hardening-defaults>
				<?php esc_html_e( 'Apply recommended defaults', 'login-armor' ); ?>
			</button>
			<span class="la-hardening-defaults__hint"><?php esc_html_e( 'Enables the 7 most common security toggles at once.', 'login-armor' ); ?></span>
		</div>
	</div>

</section>
