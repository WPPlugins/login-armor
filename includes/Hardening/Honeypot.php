<?php
/**
 * Login Honeypot — an invisible form field that only a bot would fill in.
 *
 * A hit is treated as bot-certain: the IP is banned through the existing
 * LimitLogin lockout table and a high-severity incident is recorded.
 * The error message returned to the browser is intentionally generic so
 * bots cannot tell a honeypot trip from a wrong password.
 *
 * @package LoginArmor
 * @since   2.0.0
 */

namespace LoginArmor\Hardening;

use LoginArmor\Detection\Incident;
use LoginArmor\LoginArmor;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Deterministic-per-site login honeypot.
 */
class Honeypot {

	/**
	 * Derive a stable honeypot field name for the current site.
	 *
	 * The derivation is keyed by the nonce salts (via `wp_hash`) so it is
	 * unpredictable to attackers without access to wp-config.php, yet
	 * stable across page loads.
	 */
	public static function field_name(): string {
		$hash = wp_hash( 'la_honeypot|' . site_url(), 'nonce' );
		return 'la_hp_' . substr( $hash, 0, 12 );
	}

	/**
	 * Emit the honeypot field inside a login/register/lostpassword form.
	 *
	 * Primary protection: <input type="hidden"> — HTML-level invisibility
	 * survives any theme that strips inline styles (audit S-22). Defense-in-
	 * depth layer 2: wrapping div + inject_inline_css() keep the field
	 * visually hidden even if some upstream layer mutates the type attribute.
	 */
	public static function inject_field(): void {
		$name = self::field_name();
		echo '<div class="la-hp-wrap" aria-hidden="true" style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;">';
		echo '<label for="' . esc_attr( $name ) . '">' . esc_html__( 'Leave this field empty', 'login-armor' ) . '</label>';
		echo '<input type="hidden" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" tabindex="-1" autocomplete="off" value="">';
		echo '</div>';
	}

	/**
	 * Detect whether the current POST payload contains a filled honeypot.
	 */
	public static function caught(): bool {
		$name = self::field_name();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Called from the authenticate filter before nonce is validated; only reads a single hidden field.
		if ( ! isset( $_POST[ $name ] ) ) {
			return false;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- same rationale as above.
		$value = sanitize_text_field( wp_unslash( (string) $_POST[ $name ] ) );
		return '' !== trim( $value );
	}

	/**
	 * Defensive inline CSS to keep the honeypot visually hidden even if a
	 * theme strips the inline `style` attribute on the wrapper.
	 */
	public static function inject_inline_css(): void {
		echo '<style>.la-hp-wrap{position:absolute!important;left:-9999px!important;top:auto!important;width:1px!important;height:1px!important;overflow:hidden!important;}</style>';
	}

	/**
	 * Wire up all hooks. Called from class-hardening.php only when the
	 * `login_honeypot` toggle is on.
	 */
	public static function register(): void {
		add_action( 'login_form', [ self::class, 'inject_field' ] );
		add_action( 'register_form', [ self::class, 'inject_field' ] );
		add_action( 'lostpassword_form', [ self::class, 'inject_field' ] );
		add_filter( 'authenticate', [ self::class, 'maybe_block' ], 5, 3 );
		add_action( 'login_enqueue_scripts', [ self::class, 'inject_inline_css' ] );
	}

	/**
	 * Short-circuit authentication with a generic error when the honeypot
	 * field has been filled in. Bans the IP and records an incident first.
	 *
	 * @param \WP_User|\WP_Error|null $user     Current auth result.
	 * @param string                  $username Submitted username.
	 * @param string                  $password Submitted password.
	 * @return \WP_User|\WP_Error|null
	 */
	public static function maybe_block( $user, $username, $password ) {
		unset( $password );

		if ( ! self::caught() ) {
			return $user;
		}

		$ip = LoginArmor::get_client_ip();

		do_action( 'login_armor_honeypot_caught', $ip, (string) $username );

		self::ban_ip( $ip );
		self::record_incident( $ip, (string) $username );

		return new \WP_Error(
			'honeypot_caught',
			esc_html__( 'Authentication failed.', 'login-armor' )
		);
	}

	/**
	 * Insert a lockout record into the LoginArmor attempts table.
	 *
	 * LimitLogin has no public ban_ip() API — lockouts are implicit rows
	 * with status='lockout' and a duration computed by the brute-force
	 * configuration. Writing a row directly keeps the honeypot consistent
	 * with the rest of the plugin's lockout view, CLI unblock, etc.
	 *
	 * @param string $ip Client IP address.
	 */
	private static function ban_ip( string $ip ): void {
		if ( '' === $ip || '0.0.0.0' === $ip ) {
			return;
		}

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table, real-time write.
		$wpdb->insert(
			$wpdb->prefix . 'login_armor_attempts',
			array(
				'ip'           => $ip,
				'username'     => '',
				'attempt_time' => current_time( 'mysql', true ),
				'status'       => 'lockout',
			),
			array( '%s', '%s', '%s', '%s' )
		);

		do_action( 'login_armor_ip_blocked', $ip, 'honeypot' );
	}

	/**
	 * Upsert a detection incident for the honeypot hit.
	 *
	 * @param string $ip       Client IP.
	 * @param string $username Attempted username.
	 */
	private static function record_incident( string $ip, string $username ): void {
		if ( ! class_exists( Incident::class ) ) {
			return;
		}

		$now      = current_time( 'mysql', true );
		$existing = Incident::find_active( Incident::PATTERN_BOT_HONEYPOT_CAUGHT, $ip, 'ip', 60 );

		if ( $existing instanceof Incident ) {
			$existing->last_seen_at = $now;
			$existing->events_count = $existing->events_count + 1;
			$existing->severity     = max( $existing->severity, Incident::SEVERITY_HIGH );
			$existing->update();
			do_action( 'login_armor_incident_created', $existing, false );
			return;
		}

		$incident                   = new Incident();
		$incident->pattern          = Incident::PATTERN_BOT_HONEYPOT_CAUGHT;
		$incident->severity         = Incident::SEVERITY_HIGH;
		$incident->started_at       = $now;
		$incident->last_seen_at     = $now;
		$incident->ip               = $ip;
		$incident->subnet           = '';
		$incident->target_username  = substr( $username, 0, 60 );
		$incident->events_count     = 1;
		$incident->unique_ips       = 1;
		$incident->unique_usernames = 1;
		$incident->status           = Incident::STATUS_ACTIVE;
		$incident->insert();
		do_action( 'login_armor_incident_created', $incident, true );
	}
}
