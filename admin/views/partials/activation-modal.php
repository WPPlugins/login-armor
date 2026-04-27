<?php
/**
 * Activation modal shown on every wp-admin page until the user acknowledges.
 *
 * @package LoginArmor
 *
 * @var string $la_login_url  Full login URL for this site.
 * @var string $la_admin_url  admin-ajax.php URL.
 * @var string $la_nonce      Admin-action nonce.
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div
	class="la-activation-modal"
	data-la-activation-modal
	data-la-ajax="<?php echo esc_url( $la_admin_url ); ?>"
	data-la-nonce="<?php echo esc_attr( $la_nonce ); ?>"
	role="dialog"
	aria-modal="true"
	aria-labelledby="la-activation-modal-title"
>
	<div class="la-activation-modal__backdrop" data-la-action="activation-close"></div>
	<div class="la-activation-modal__dialog">
		<button
			type="button"
			class="la-activation-modal__close"
			data-la-action="activation-close"
			aria-label="<?php esc_attr_e( 'Close — the modal will reappear until you confirm you bookmarked your URL', 'login-armor' ); ?>"
		>&times;</button>

		<h2 id="la-activation-modal-title" class="la-activation-modal__title">
			<?php esc_html_e( 'Login Armor is now protecting your login.', 'login-armor' ); ?>
		</h2>

		<p class="la-activation-modal__lede">
			<?php esc_html_e( 'Your new login URL:', 'login-armor' ); ?>
		</p>

		<div class="la-activation-modal__url">
			<code data-la-activation-url><?php echo esc_html( $la_login_url ); ?></code>
			<button
				type="button"
				class="la-btn la-btn--small"
				data-la-action="activation-copy"
				data-la-copy-target="[data-la-activation-url]"
			>
				<?php esc_html_e( 'Copy', 'login-armor' ); ?>
			</button>
		</div>

		<p class="la-activation-modal__warn">
			<?php esc_html_e( 'Bookmark this URL now. You will need it every time you log in.', 'login-armor' ); ?>
		</p>

		<details class="la-activation-modal__recovery">
			<summary><?php esc_html_e( 'Lost it? Recovery methods', 'login-armor' ); ?></summary>
			<ul>
				<?php foreach ( \LoginArmor\HideLogin::get_recovery_instructions() as $la_method ) : ?>
					<li>
						<strong><?php echo esc_html( $la_method['title'] ); ?></strong><br>
						<?php echo esc_html( $la_method['body'] ); ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</details>

		<div class="la-activation-modal__actions">
			<button type="button" class="la-btn" data-la-action="activation-email">
				<?php esc_html_e( 'Email me this URL', 'login-armor' ); ?>
			</button>
			<button type="button" class="la-btn la-btn--primary" data-la-action="activation-ack">
				<?php esc_html_e( 'I bookmarked it →', 'login-armor' ); ?>
			</button>
		</div>
	</div>
</div>
