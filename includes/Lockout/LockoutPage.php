<?php
/**
 * Branded lockout landing page.
 *
 * Renders a self-contained HTML document when a locked IP attempts to
 * reach the login URL (wp-login.php or the Hide Login slug). Two
 * variants: Niveau 1 with countdown, Niveau 2 blacklist message.
 *
 * @package LoginArmor
 * @since   2.0.9
 */

namespace LoginArmor\Lockout;

use LoginArmor\LimitLogin;
use LoginArmor\LoginArmor;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Full-page takeover for locked IPs on the login URL.
 */
class LockoutPage {

	/**
	 * Constructor. Registers the interception hook.
	 */
	public function __construct() {
		add_action( 'plugins_loaded', [ $this, 'maybe_intercept' ], 9998 );
		add_action( 'login_armor_lockout_triggered', [ $this, 'render_on_trigger' ], 10, 1 );
	}

	/**
	 * Render the branded 429 page in the same request that triggered the
	 * lockout, so the user sees the lockout message immediately on attempt
	 * #N (the one that crossed the threshold), not on a hypothetical #N+1.
	 *
	 * Hooked to `login_armor_lockout_triggered`, fired AFTER the lockout
	 * row is committed — `is_ip_locked()` returns true, `get_lockout_level()`
	 * returns 1 (or 2 if cascading).
	 *
	 * Skips CLI and cron contexts: those can also produce lockout markers
	 * via custom integrations and have no HTTP response surface.
	 *
	 * @param string $ip The IP that was just locked out.
	 */
	public function render_on_trigger( string $ip ): void {
		if ( ( defined( 'WP_CLI' ) && \WP_CLI ) || wp_doing_cron() ) {
			return;
		}

		$level = LimitLogin::get_lockout_level( $ip );
		if ( 0 === $level ) {
			$level = 1; // Defensive: we're INSIDE trigger_lockout, level cannot be 0.
		}

		$this->render( $level, $ip );
		exit;
	}

	/**
	 * Runs before Hide Login (priority 9999). If the current request
	 * targets the login URL and the IP is locked, renders the branded
	 * page and exits. Otherwise returns silently to let Hide Login and
	 * the rest of WP process the request normally.
	 */
	public function maybe_intercept(): void {
		if ( ! $this->is_login_url_request() ) {
			return;
		}

		$ip = LoginArmor::get_client_ip();

		if ( ! LimitLogin::is_locked_or_blacklisted( $ip ) ) {
			return;
		}

		$level = LimitLogin::get_lockout_level( $ip );
		if ( $level === 0 ) {
			$level = 2; // Subnet-blocked: no individual counter, render as blacklist.
		}

		$this->render( $level, $ip );
		exit;
	}

	/**
	 * True if the current request is aimed at the login URL, either
	 * via /wp-login.php or the configured Hide Login slug.
	 */
	private function is_login_url_request(): bool {
		$uri = isset( $_SERVER['REQUEST_URI'] )
			? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) )
			: '';

		// Case-insensitive: Windows IIS and Apache rewrites with the [NC]
		// flag serve /WP-LOGIN.PHP too. Matching lowercase-only lets
		// attackers bypass the branded page on those hosts.
		if ( stripos( $uri, 'wp-login.php' ) !== false ) {
			return true;
		}

		$slug = (string) get_option( 'login_armor_hide_slug', '' );
		if ( '' === $slug ) {
			return false;
		}

		$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
		$path = trim( $path, '/' );
		// Case-insensitive slug match, same rationale as above.
		return 0 === strcasecmp( $path, $slug ) || 0 === strncasecmp( $path, $slug . '/', strlen( $slug ) + 1 );
	}

	/**
	 * Output the branded lockout page and NEVER return (caller must exit).
	 *
	 * @param int    $level 1 or 2.
	 * @param string $ip    IP address being served.
	 */
	private function render( int $level, string $ip ): void {
		$accent   = '#E84A2E';
		$logo_url = plugins_url( 'admin/assets/img/logo.svg', LOGIN_ARMOR_FILE );

		$remaining = 0;
		if ( $level === 1 ) {
			$remaining = LimitLogin::get_remaining_lockout_seconds( $ip );
		}

		// Buffer the whole document so we can set Content-Length explicitly.
		// Without an explicit length, HTTP/2 termination under LiteSpeed/LSAPI
		// can hang the client indefinitely when we exit() mid-stream — Firefox
		// stays on "Loading…" forever, Chrome shows a network error. Observed
		// on o2switch + LiteSpeed in 2.1.1; fixed in 2.1.2. On HTTP/1.1 the
		// stream close alone is enough, so 2.1.0/2.1.1 accidentally worked
		// only for clients that had negotiated down to HTTP/1.1.
		ob_start();
		// Output a minimal, self-contained HTML doc. No theme, no wp-login.php.
		?><!doctype html>
<html lang="<?php echo esc_attr( get_locale() ); ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo $level === 2 ? esc_html__( 'IP blacklisted', 'login-armor' ) : esc_html__( 'Too many failed attempts', 'login-armor' ); ?></title>
<style>
:root { --la-accent: <?php echo esc_attr( $accent ); ?>; }
* { box-sizing: border-box; }
body {
    margin: 0; padding: 0;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    background: #f3f4f6;
    color: #1f2937;
    display: flex; align-items: center; justify-content: center;
    min-height: 100vh;
}
.la-card {
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 10px 40px rgba(0,0,0,.08);
    max-width: 440px;
    width: calc(100% - 32px);
    padding: 40px 32px;
    text-align: center;
}
.la-logo { width: 56px; height: 56px; margin: 0 auto 24px; display: block; }
.la-title { font-size: 22px; font-weight: 600; margin: 0 0 12px; color: #111827; }
.la-text { font-size: 15px; line-height: 1.55; color: #4b5563; margin: 0 0 24px; }
.la-countdown {
    display: inline-block;
    padding: 12px 20px;
    background: var(--la-accent);
    color: #fff;
    border-radius: 8px;
    font-variant-numeric: tabular-nums;
    font-size: 24px;
    font-weight: 600;
    letter-spacing: 2px;
    margin-top: 8px;
}
.la-blacklist { color: var(--la-accent); font-weight: 600; }
</style>
</head>
<body>
<main class="la-card" role="main">
    <img class="la-logo" src="<?php echo esc_url( $logo_url ); ?>" alt="Login Armor" />
    <?php if ( $level === 2 ) : ?>
        <h1 class="la-title la-blacklist"><?php esc_html_e( 'IP blacklisted', 'login-armor' ); ?></h1>
        <p class="la-text"><?php esc_html_e( 'Your IP has been blacklisted. Please contact the administrator of this site.', 'login-armor' ); ?></p>
    <?php else : ?>
        <h1 class="la-title"><?php esc_html_e( 'Too many failed attempts', 'login-armor' ); ?></h1>
        <p class="la-text"><?php esc_html_e( 'You are blocked for 20 minutes. Please come back later.', 'login-armor' ); ?></p>
        <div class="la-countdown" data-remaining="<?php echo (int) $remaining; ?>">--:--</div>
    <?php endif; ?>
</main>
<?php if ( $level === 1 ) : ?>
<script>
(function () {
    var el = document.querySelector('.la-countdown');
    if (!el) return;
    var remaining = parseInt(el.dataset.remaining, 10) || 0;
    function pad(n) { return n < 10 ? '0' + n : '' + n; }
    function tick() {
        if (remaining <= 0) { window.location.reload(); return; }
        var m = Math.floor(remaining / 60);
        var s = remaining % 60;
        el.textContent = pad(m) + ':' + pad(s);
        remaining -= 1;
    }
    tick();
    setInterval(tick, 1000);
})();
</script>
<?php endif; ?>
</body>
</html>
		<?php
		$body = (string) ob_get_clean();

		nocache_headers();
		header( 'Cache-Control: no-store, private, max-age=0' );
		header( 'X-Robots-Tag: noindex, nofollow', true );
		// The branded page carries no interactive CTA, but deny framing anyway
		// for consistency with the rest of the login surface (class-login-headers.php).
		header( 'X-Frame-Options: DENY' );
		header( 'Content-Length: ' . strlen( $body ) );
		status_header( $level >= 2 ? 403 : 429 );

		echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $body is a self-generated, fully-escaped document built above.

		// Finalise the HTTP/2 stream deterministically before PHP tears down.
		// fastcgi_finish_request() is the LiteSpeed/PHP-FPM clean path;
		// the ob_flush()/flush() pair covers mod_php / dev servers.
		if ( function_exists( 'fastcgi_finish_request' ) ) {
			fastcgi_finish_request();
		} else {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.prevent_path_disclosure_error_reporting,WordPress.PHP.DiscouragedPHPFunctions.runtime_configuration_error_reporting -- No-op if output buffering already closed.
			@ob_end_flush();
			flush();
		}
	}
}
