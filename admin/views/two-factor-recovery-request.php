<?php
/**
 * Two-factor recovery — request form.
 *
 * Standalone screen displayed when the user clicks « Request 2FA reset ».
 * Asks for login + email. Submits to the same URL with POST.
 *
 * @package LoginArmor
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

\LoginArmor\TwoFactor\TwoFactor::class; // phpcs:ignore -- autoload guard
$login_armor_recov_url = add_query_arg(
	[ \LoginArmor\TwoFactor\TwoFactor::VERIFY_PARAM => \LoginArmor\TwoFactor\Recovery::PARAM_REQUEST ],
	\LoginArmor\HideLogin::get_login_url()
);

login_header( esc_html__( '2FA recovery', 'login-armor' ) );
?>
<style>
.la-2fa-recov-form { max-width: 420px; margin: 48px auto; padding: 32px; background: #fff; border: 1px solid #DCDCDE; border-radius: 8px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, sans-serif; }
.la-2fa-recov-form h1 { font-size: 20px; margin: 0 0 8px; }
.la-2fa-recov-form p { font-size: 14px; color: #50575E; margin: 0 0 16px; }
.la-2fa-recov-form label { display: block; font-size: 13px; margin: 12px 0 4px; color: #1D2327; }
.la-2fa-recov-form input { width: 100%; padding: 8px 10px; border: 1px solid #DCDCDE; border-radius: 4px; font-size: 14px; }
.la-2fa-recov-form button { margin-top: 16px; width: 100%; padding: 10px; background: #E84A2E; color: #fff; border: 0; border-radius: 4px; font-size: 14px; font-weight: 600; cursor: pointer; }
.la-2fa-recov-form button:hover { background: #C73D24; }
.la-2fa-recov-back { display: block; text-align: center; margin-top: 12px; font-size: 13px; color: #50575E; text-decoration: none; }
</style>
<form method="post" action="<?php echo esc_url( $login_armor_recov_url ); ?>" class="la-2fa-recov-form">
	<h1><?php esc_html_e( 'Request 2FA reset', 'login-armor' ); ?></h1>
	<p><?php esc_html_e( 'If you lost access to every second factor, request a reset. A site administrator will be emailed and must authorize the operation. Every request is recorded in the activity log.', 'login-armor' ); ?></p>

	<?php wp_nonce_field( 'login_armor_2fa_recovery_request' ); ?>
	<label for="la-recov-login"><?php esc_html_e( 'Your username or email', 'login-armor' ); ?></label>
	<input type="text" id="la-recov-login" name="user_login" required autocomplete="username">

	<label for="la-recov-email"><?php esc_html_e( 'Your account email (must match)', 'login-armor' ); ?></label>
	<input type="email" id="la-recov-email" name="user_email" required autocomplete="email">

	<button type="submit"><?php esc_html_e( 'Request reset', 'login-armor' ); ?></button>
	<a class="la-2fa-recov-back" href="<?php echo esc_url( \LoginArmor\HideLogin::get_login_url() ); ?>"><?php esc_html_e( '← Back to login', 'login-armor' ); ?></a>
</form>
<?php
login_footer();
