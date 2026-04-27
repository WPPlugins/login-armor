<?php
/**
 * Security score — weighted 0-100 from enabled modules.
 *
 * @package LoginArmor
 */

namespace LoginArmor;

defined( 'ABSPATH' ) || exit;

final class SecurityScore {

	/** Weighted score computation. Totals to 100. */
	public static function compute(): int {
		$score = 0;

		// Core modules (90 points total, 2FA is the biggest lift).
		// v2.0.5 introduces Breach Check (HIBP + XposedOrNot) worth 10 pts,
		// which drops Hide Login and Brute Force back to 15 pts each (they
		// were temporarily bumped to 20 in v2.0.4 after Salt Rotation was
		// removed). Net score surface unchanged: 15+15+10+10+20+10+10 = 90
		// core + 10 prorated hardening = 100 max.
		$weights = array(
			'login_armor_hide_enabled'           => 15,
			'login_armor_limit_enabled'          => 15,
			'login_armor_detection_enabled'      => 10,
			'login_armor_activity_enabled'       => 10,
			'login_armor_2fa_enabled'            => 20,
			'login_armor_login_headers_enabled'  => 10,
			'login_armor_breach_check_enabled'   => 10,
		);
		foreach ( $weights as $option => $points ) {
			if ( get_option( $option ) ) {
				$score += $points;
			}
		}

		// Hardening toggles contribute a prorated 10 points.
		$settings = class_exists( '\LoginArmor\Hardening' )
			? \LoginArmor\Hardening::get_settings()
			: array();
		$toggles  = class_exists( '\LoginArmor\Hardening' )
			? \LoginArmor\Hardening::get_toggles()
			: array();
		$enabled  = 0;
		$total    = max( 1, count( $toggles ) );
		foreach ( $toggles as $toggle ) {
			if ( ! empty( $settings[ $toggle['key'] ] ) ) {
				++$enabled;
			}
		}
		$score += (int) round( ( $enabled / $total ) * 10 );

		return min( 100, $score );
	}

	/**
	 * Suggest the next-best action for the score copy + CTA.
	 *
	 * @return array{title:string, body:string, cta_url:string, cta_label:string}
	 */
	public static function next_action(): array {
		$settings_url = add_query_arg(
			array(
				'page' => 'login-armor',
				'tab'  => 'settings',
			),
			admin_url( 'admin.php' )
		);

		// Map of module → (name, option-name, points-it-adds, anchor).
		$modules = array(
			array( 'name' => __( '2FA', 'login-armor' ),            'opt' => 'login_armor_2fa_enabled',          'points' => 20, 'anchor' => '#two-factor' ),
			array( 'name' => __( 'Hide Login', 'login-armor' ),     'opt' => 'login_armor_hide_enabled',    'points' => 15, 'anchor' => '#hide-login' ),
			array( 'name' => __( 'Breach Check', 'login-armor' ),   'opt' => 'login_armor_breach_check_enabled',  'points' => 10, 'anchor' => '#breach-check' ),
			array( 'name' => __( 'Login Headers', 'login-armor' ),  'opt' => 'login_armor_login_headers_enabled', 'points' => 10, 'anchor' => '#login-headers' ),
		);

		$active_count  = 0;
		$total_modules = 8; // 7 core + hardening as 1.
		foreach ( array(
			'login_armor_hide_enabled',
			'login_armor_limit_enabled',
			'login_armor_detection_enabled',
			'login_armor_activity_enabled',
			'login_armor_2fa_enabled',
			'login_armor_login_headers_enabled',
			'login_armor_breach_check_enabled',
		) as $o ) {
			if ( get_option( $o ) ) {
				++$active_count;
			}
		}

		// Hardening counts if any toggle is on.
		$hard_settings = class_exists( '\LoginArmor\Hardening' ) ? \LoginArmor\Hardening::get_settings() : array();
		if ( count( array_filter( $hard_settings ) ) > 0 ) {
			++$active_count;
		}

		$current_score = self::compute();

		// Gather missing high-impact modules in priority order.
		$missing = array();
		foreach ( $modules as $m ) {
			if ( ! get_option( $m['opt'] ) ) {
				$missing[] = $m;
			}
		}

		if ( empty( $missing ) ) {
			return array(
				'title'     => __( 'Your defenses are solid.', 'login-armor' ),
				'body'      => sprintf(
					/* translators: 1: active module count, 2: total modules. */
					__( '%1$d of %2$d modules active. Fine-tune details below.', 'login-armor' ),
					(int) $active_count,
					(int) $total_modules
				),
				'cta_url'   => $settings_url,
				'cta_label' => __( 'Review settings', 'login-armor' ),
			);
		}

		$first        = $missing[0];
		$second       = isset( $missing[1] ) ? $missing[1] : null;
		$gain         = (int) $first['points'] + ( $second ? (int) $second['points'] : 0 );
		$target_score = min( 100, $current_score + $gain );

		$body = $second
			? sprintf(
				/* translators: 1: active count, 2: total, 3: first module name, 4: second module name, 5: target score. */
				__( '%1$d of %2$d modules are active. Enabling %3$s and %4$s would raise your score to %5$d.', 'login-armor' ),
				(int) $active_count,
				(int) $total_modules,
				(string) $first['name'],
				(string) $second['name'],
				(int) $target_score
			)
			: sprintf(
				/* translators: 1: active count, 2: total, 3: first module name, 4: target score. */
				__( '%1$d of %2$d modules are active. Enabling %3$s would raise your score to %4$d.', 'login-armor' ),
				(int) $active_count,
				(int) $total_modules,
				(string) $first['name'],
				(int) $target_score
			);

		$title = ( '2FA' === $first['name'] )
			? __( 'Good, but Two-Factor would close the gap.', 'login-armor' )
			: sprintf(
				/* translators: %s: module name. */
				__( 'Good — %s is your next quick win.', 'login-armor' ),
				(string) $first['name']
			);

		return array(
			'title'     => $title,
			'body'      => $body,
			'cta_url'   => $settings_url . (string) $first['anchor'],
			'cta_label' => sprintf(
				/* translators: %s: module name. */
				__( 'Enable %s →', 'login-armor' ),
				(string) $first['name']
			),
		);
	}
}
