<?php
/**
 * Two-factor recovery — admin confirmation.
 *
 * Renders:
 *   - GET:  confirmation form with context (target user, IP, UA)
 *   - POST: success view after the reset has been applied
 *
 * Called from Recovery::handle_confirm() which guarantees the caller has
 * manage_options and a valid token.
 *
 * @package LoginArmor
 *
 * @var \WP_User $la_recov_target
 * @var string   $la_recov_ip
 * @var string   $la_recov_ua
 * @var string   $la_recov_token
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$la_recov_is_post = isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'];

if ( $la_recov_is_post ) {
	login_header( esc_html__( '2FA reset complete', 'login-armor' ) );
	?>
	<style>
	.la-2fa-recov-ok { max-width: 420px; margin: 48px auto; padding: 32px; background: #fff; border: 1px solid #DCDCDE; border-radius: 8px; text-align: center; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, sans-serif; }
	.la-2fa-recov-ok h1 { font-size: 20px; margin: 0 0 8px; color: #2E7D32; }
	.la-2fa-recov-ok p { font-size: 14px; color: #50575E; margin: 0 0 16px; }
	</style>
	<div class="la-2fa-recov-ok">
		<h1><?php esc_html_e( '2FA has been reset', 'login-armor' ); ?></h1>
		<p><?php esc_html_e( 'The target user is back to the pre-2FA state and must reconfigure it before their next sensitive action. Every active session of that user has been destroyed.', 'login-armor' ); ?></p>
		<p><a href="<?php echo esc_url( admin_url() ); ?>"><?php esc_html_e( '← Back to dashboard', 'login-armor' ); ?></a></p>
	</div>
	<?php
	login_footer();
	return;
}

$la_recov_confirm_url = add_query_arg(
	[
		\LoginArmor\TwoFactor\TwoFactor::VERIFY_PARAM => \LoginArmor\TwoFactor\Recovery::PARAM_CONFIRM,
		'token'                                       => rawurlencode( $la_recov_token ),
	],
	\LoginArmor\HideLogin::get_login_url()
);

login_header( esc_html__( 'Authorize 2FA reset', 'login-armor' ) );
?>
<style>
.la-2fa-recov-cf { max-width: 520px; margin: 48px auto; padding: 32px; background: #fff; border: 1px solid #DCDCDE; border-radius: 8px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, sans-serif; }
.la-2fa-recov-cf h1 { font-size: 20px; margin: 0 0 8px; }
.la-2fa-recov-cf dl { margin: 16px 0; font-size: 13px; }
.la-2fa-recov-cf dt { font-weight: 600; color: #1D2327; margin-top: 8px; }
.la-2fa-recov-cf dd { margin: 0 0 4px; color: #50575E; }
.la-2fa-recov-cf button { margin-top: 16px; padding: 10px 16px; background: #B32D2E; color: #fff; border: 0; border-radius: 4px; font-size: 14px; font-weight: 600; cursor: pointer; }
.la-2fa-recov-cf button:hover { background: #8F2425; }
</style>
<form method="post" action="<?php echo esc_url( $la_recov_confirm_url ); ?>" class="la-2fa-recov-cf">
	<h1><?php esc_html_e( 'Authorize 2FA reset', 'login-armor' ); ?></h1>
	<p><?php esc_html_e( 'A 2FA reset was requested for the account below. Authorizing this action will remove every 2FA credential, revoke every trusted device, and destroy every active session of that user.', 'login-armor' ); ?></p>

	<dl>
		<dt><?php esc_html_e( 'User', 'login-armor' ); ?></dt>
		<dd><?php echo esc_html( $la_recov_target->user_login ); ?> (<?php echo esc_html( $la_recov_target->user_email ); ?>)</dd>

		<dt><?php esc_html_e( 'Requester IP', 'login-armor' ); ?></dt>
		<dd><?php echo esc_html( '' === $la_recov_ip ? '—' : $la_recov_ip ); ?></dd>

		<dt><?php esc_html_e( 'Requester User-Agent', 'login-armor' ); ?></dt>
		<dd><?php echo esc_html( '' === $la_recov_ua ? '—' : $la_recov_ua ); ?></dd>
	</dl>

	<?php wp_nonce_field( 'login_armor_2fa_recovery_confirm' ); ?>
	<button type="submit"><?php esc_html_e( 'Authorize reset', 'login-armor' ); ?></button>
</form>
<?php
login_footer();
