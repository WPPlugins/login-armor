<?php
/**
 * GeoIP module.
 *
 * Optional, opt-in country-level geolocation for the IP addresses Login
 * Armor already displays (attacking IPs on incidents, login events,
 * lockouts). Geolocation is performed lazily — only when an admin views a
 * screen that shows an IP — and the result is cached for 30 days, so an
 * external lookup happens at most once per IP per month and never on a
 * front-end login request.
 *
 * Design, consistent with {@see \LoginArmor\BreachCheck}:
 *
 * - **Opt-in**: off until an admin enables it. Nothing is sent anywhere
 *   while it is off.
 *
 * - **Country only**: we keep and surface the ISO country code and name.
 *   We do not store city, coordinates, or ISP data even though the API
 *   may return them — country is all the threat-context an admin needs.
 *
 * - **Fail-soft**: a 3-second timeout and a silent abort on any error.
 *   A geolocation outage never affects login, logging, or the admin UI
 *   beyond an absent flag.
 *
 * - **Pluggable source**: the actual lookup is wrapped in the
 *   `login_armor_geoip_lookup` filter, so a site can short-circuit it
 *   with an offline database (MaxMind, IP2Location) and make zero
 *   external calls. The bundled default is a keyless public HTTPS API.
 *
 * - **Private-by-design cache keys**: transient keys are a SHA-256 of the
 *   IP, never the raw address.
 *
 * @package LoginArmor
 * @since   2.3.0
 */

namespace LoginArmor;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Country-level IP geolocation.
 */
class GeoIP {

	public const OPTION_ENABLED = 'login_armor_geoip_enabled';

	/** Keyless public HTTPS endpoint. `%s` is replaced with the IP. */
	public const API_ENDPOINT = 'https://ipwho.is/';

	public const REQUEST_TIMEOUT = 3; // seconds
	public const CACHE_TTL       = 30 * DAY_IN_SECONDS;
	public const USER_AGENT      = 'LoginArmor-GeoIP/1.0';

	/**
	 * Cap on uncached network lookups per page render. Cached results are
	 * always served; once the budget is spent, an uncached IP returns null
	 * rather than firing another (timeout-bounded) HTTP call. This keeps the
	 * first render of a long list fast — subsequent renders fill the cache.
	 */
	private const MAX_LOOKUPS_PER_REQUEST = 15;

	/** @var int Network lookups performed during this request. */
	private static int $lookups_this_request = 0;

	/**
	 * Whether the module is enabled.
	 */
	public static function is_enabled(): bool {
		return (bool) get_option( self::OPTION_ENABLED, false );
	}

	/**
	 * Resolve an IP to a country.
	 *
	 * @param string $ip IPv4/IPv6 address.
	 * @return array{code:string, name:string}|null Country info, or null when unknown / disabled / private IP / API error.
	 */
	public static function lookup( string $ip ): ?array {
		$ip = trim( $ip );
		if ( '' === $ip || false === filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return null;
		}

		// Never geolocate private/reserved ranges — pointless and leaks
		// internal topology to the API.
		if ( false === filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
			return null;
		}

		/**
		 * Short-circuit the geolocation lookup, e.g. with an offline database.
		 *
		 * Return an array with `code` and `name` keys to bypass the bundled
		 * HTTPS API entirely. Return null to fall through to the default.
		 *
		 * @param array{code:string, name:string}|null $pre Pre-resolved country, or null.
		 * @param string                               $ip  The IP being resolved.
		 */
		$pre = apply_filters( 'login_armor_geoip_lookup', null, $ip );
		if ( is_array( $pre ) && isset( $pre['code'] ) ) {
			return [ 'code' => (string) $pre['code'], 'name' => (string) ( $pre['name'] ?? $pre['code'] ) ];
		}

		if ( ! self::is_enabled() ) {
			return null;
		}

		$cache_key = 'la_geoip_' . hash( 'sha256', $ip );
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			return ( isset( $cached['code'] ) && '' !== $cached['code'] ) ? $cached : null;
		}

		// Per-request network budget: keep the first render of a long list
		// fast. Uncached IPs beyond the budget resolve on a later render.
		if ( self::$lookups_this_request >= self::MAX_LOOKUPS_PER_REQUEST ) {
			return null;
		}
		++self::$lookups_this_request;

		$response = wp_remote_get(
			self::API_ENDPOINT . rawurlencode( $ip ),
			[
				'timeout'    => self::REQUEST_TIMEOUT,
				'user-agent' => self::USER_AGENT,
			]
		);
		if ( is_wp_error( $response ) ) {
			return null;
		}
		if ( 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return null;
		}

		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) ) {
			return null;
		}

		// Defensive parsing: accept either ipwho.is (`country_code`,
		// `country`) or a country.is-style (`country`) payload.
		$code = '';
		if ( isset( $data['country_code'] ) && is_string( $data['country_code'] ) ) {
			$code = strtoupper( substr( $data['country_code'], 0, 2 ) );
		} elseif ( isset( $data['country'] ) && is_string( $data['country'] ) && 2 === strlen( $data['country'] ) ) {
			$code = strtoupper( $data['country'] );
		}

		$name = '';
		if ( isset( $data['country'] ) && is_string( $data['country'] ) && strlen( $data['country'] ) > 2 ) {
			$name = sanitize_text_field( $data['country'] );
		}

		if ( '' === $code || ! preg_match( '/^[A-Z]{2}$/', $code ) ) {
			// Cache the negative result too, so a junk IP doesn't re-hit the API.
			set_transient( $cache_key, [ 'code' => '', 'name' => '' ], self::CACHE_TTL );
			return null;
		}

		$result = [ 'code' => $code, 'name' => ( '' !== $name ? $name : $code ) ];
		set_transient( $cache_key, $result, self::CACHE_TTL );
		return $result;
	}

	/**
	 * Just the ISO country code for an IP, or '' when unknown.
	 *
	 * @param string $ip IP address.
	 */
	public static function country_code( string $ip ): string {
		$r = self::lookup( $ip );
		return $r ? $r['code'] : '';
	}

	/**
	 * Turn a two-letter ISO country code into a flag emoji using regional
	 * indicator symbols (e.g. "FR" → 🇫🇷). Returns '' for an invalid code.
	 *
	 * @param string $code Two-letter ISO 3166-1 alpha-2 code.
	 */
	public static function flag_emoji( string $code ): string {
		$code = strtoupper( trim( $code ) );
		if ( ! preg_match( '/^[A-Z]{2}$/', $code ) ) {
			return '';
		}
		$base  = 0x1F1E6; // Regional Indicator Symbol Letter A.
		$flag  = '';
		$flag .= mb_chr( $base + ( ord( $code[0] ) - ord( 'A' ) ), 'UTF-8' );
		$flag .= mb_chr( $base + ( ord( $code[1] ) - ord( 'A' ) ), 'UTF-8' );
		return $flag;
	}

	/**
	 * Localized country name for a code.
	 *
	 * Uses the PHP `intl` extension to render the name in the admin's own
	 * locale (e.g. "CH" → "Suisse" in French) when available. Falls back to
	 * the API-provided English name, then to the code itself. Never fatals on
	 * a host without `intl`.
	 *
	 * Returns '' when `intl` is unavailable, so the caller can keep the
	 * inline badge code-only rather than print an English name in a
	 * non-English admin.
	 *
	 * @param string $code Two-letter ISO 3166-1 alpha-2 code.
	 */
	private static function localized_name( string $code ): string {
		if ( class_exists( '\Locale' ) && method_exists( '\Locale', 'getDisplayRegion' ) ) {
			$locale = function_exists( 'get_user_locale' ) ? get_user_locale() : get_locale();
			$name   = \Locale::getDisplayRegion( '-' . $code, $locale );
			if ( is_string( $name ) && '' !== $name && strtoupper( $name ) !== $code ) {
				return $name;
			}
		}
		return '';
	}

	/**
	 * Escaped inline badge (ISO code + country name) for an IP, for use in
	 * admin lists. Returns '' when geolocation is off or the IP is unknown.
	 *
	 * No flag emoji: Windows ships no glyphs for regional-indicator flag
	 * emoji, so they degrade to the bare two-letter code there. We surface
	 * the code (universally legible) and the localized country name instead.
	 *
	 * @param string $ip      IP address.
	 * @param bool   $compact When true, show the code only (for dense lists
	 *                        such as the events table); the full name still
	 *                        appears in the tooltip.
	 */
	public static function badge_html( string $ip, bool $compact = false ): string {
		$r = self::lookup( $ip );
		if ( null === $r ) {
			return '';
		}
		$code      = $r['code'];
		$localized = self::localized_name( $code );             // '' when intl absent
		$api_name  = $r['name'];                                // English, may equal code

		// Inline name only when we can localize it; otherwise code-only.
		if ( $compact || '' === $localized ) {
			$label = $code;
		} else {
			$label = $code . ' · ' . $localized;
		}

		// Tooltip: localized name, else the API (English) name, else the code.
		if ( '' !== $localized ) {
			$title = $localized;
		} elseif ( '' !== $api_name && strtoupper( $api_name ) !== $code ) {
			$title = $api_name;
		} else {
			$title = $code;
		}

		return '<span class="la-geo-badge" title="' . esc_attr( $title ) . '">' . esc_html( $label ) . '</span>';
	}
}
