<?php
/**
 * Onboarding wizard — shown once, right after first activation.
 *
 * Lets a new user pick a Simple setup (applies the safe baseline) or an
 * Advanced setup (configure everything manually). Self-contained: it ships its
 * own small inline script so it does not depend on the main settings bundle.
 *
 * @package LoginArmor
 *
 * @var string $admin_nonce login_armor_admin_action nonce.
 * @var string $ajax_url    admin-ajax.php URL.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div id="la-root" class="la-root la-onboarding-root">
	<style>
		/* The wizard reuses the same shell as every other admin tab: #la-root is
		   the full-bleed gray canvas (min-height:100vh, --la-bg-0) and .la-content
		   supplies the 32px left gutter that clears the WordPress admin menu plus
		   the 1400px column width. We do NOT override the root's width/margin here
		   — doing so previously turned the wizard into a cramped 900px island stuck
		   against the menu. These rules only style the onboarding-specific bits. */
		#la-root .la-onboarding{max-width:1100px;}
		#la-root .la-onboarding__head{margin:0 0 28px;max-width:680px;}
		#la-root .la-onboarding__head h1{font-size:26px;line-height:1.2;margin:0 0 8px;color:#0f172a;}
		#la-root .la-onboarding__head p{font-size:15px;line-height:1.5;color:#475569;}
		#la-root .la-onboarding__cards{display:grid;grid-template-columns:1fr 1fr;gap:24px;align-items:stretch;}
		@media(max-width:782px){#la-root .la-onboarding__cards{grid-template-columns:1fr;}}
		#la-root .la-onboarding__card{border:1px solid #e2e8f0;border-radius:14px;background:#fff;padding:28px;display:flex;flex-direction:column;box-shadow:0 1px 2px rgba(15,23,42,.04);}
		#la-root .la-onboarding__card--reco{border-color:#fcd34d;box-shadow:0 6px 18px -8px rgba(245,158,11,.4);}
		#la-root .la-onboarding__card h2{font-size:18px;margin:0 0 8px;color:#0f172a;display:flex;align-items:center;gap:8px;flex-wrap:wrap;}
		#la-root .la-onboarding__card>p{color:#475569;font-size:13.5px;line-height:1.5;margin:0 0 14px;}
		#la-root .la-onboarding__card ul{margin:0 0 14px;padding-left:18px;color:#334155;font-size:13.5px;line-height:1.7;}
		#la-root .la-onboarding__note{font-size:12.5px;color:#64748b;line-height:1.45;margin:0 0 16px;}
		#la-root .la-onboarding__btn{margin-top:auto;width:100%;display:inline-flex;align-items:center;justify-content:center;padding:11px 16px;border-radius:10px;font-size:14px;font-weight:600;border:1px solid transparent;cursor:pointer;text-decoration:none;transition:background .15s;}
		#la-root .la-onboarding__btn--primary{background:#f59e0b;color:#1e293b;}
		#la-root .la-onboarding__btn--primary:hover{background:#d97706;color:#1e293b;}
		#la-root .la-onboarding__btn--neutral{background:#f1f5f9;color:#0f172a;border-color:#e2e8f0;}
		#la-root .la-onboarding__btn--neutral:hover{background:#e2e8f0;color:#0f172a;}
		#la-root .la-onboarding__rec{display:inline-block;font-size:10.5px;font-weight:700;letter-spacing:.04em;color:#047857;background:#d1fae5;border-radius:999px;padding:2px 8px;}
		#la-root .la-onboarding__skip{margin-top:24px;}
		#la-root .la-onboarding__skip a{color:#64748b;font-size:13px;}
	</style>

	<main class="la-content la-onboarding">
	<div class="la-onboarding__head">
		<h1><?php esc_html_e( 'Welcome to Login Armor', 'login-armor' ); ?></h1>
		<p><?php esc_html_e( 'Choose how you want to start. You can change every setting afterwards — nothing here is permanent.', 'login-armor' ); ?></p>
	</div>

	<div class="la-onboarding__cards">
		<div class="la-onboarding__card la-onboarding__card--reco">
			<h2>
				<?php esc_html_e( 'Simple setup', 'login-armor' ); ?>
				<span class="la-onboarding__rec"><?php esc_html_e( 'RECOMMENDED', 'login-armor' ); ?></span>
			</h2>
			<p><?php esc_html_e( 'Turn on the safe essentials that protect your site without any risk of locking you out or breaking your theme.', 'login-armor' ); ?></p>
			<ul>
				<li><?php esc_html_e( 'Brute-force protection &amp; attack detection', 'login-armor' ); ?></li>
				<li><?php esc_html_e( 'Login-page security headers', 'login-armor' ); ?></li>
				<li><?php esc_html_e( 'Activity log (audit trail)', 'login-armor' ); ?></li>
				<li><?php esc_html_e( 'The 7 safest hardening toggles', 'login-armor' ); ?></li>
			</ul>
			<p class="la-onboarding__note">
				<?php esc_html_e( 'Not touched: Hide Login, Two-Factor and the firewall stay off so you can enable them deliberately.', 'login-armor' ); ?>
			</p>
			<button type="button" class="la-onboarding__btn la-onboarding__btn--primary" data-la-onboard="simple">
				<?php esc_html_e( 'Use Simple setup', 'login-armor' ); ?>
			</button>
		</div>

		<div class="la-onboarding__card">
			<h2><?php esc_html_e( 'Advanced setup', 'login-armor' ); ?></h2>
			<p><?php esc_html_e( 'Skip the presets and configure every module yourself, including the sensitive ones like Two-Factor and Hide Login.', 'login-armor' ); ?></p>
			<ul>
				<li><?php esc_html_e( 'Nothing is changed automatically', 'login-armor' ); ?></li>
				<li><?php esc_html_e( 'All 11 modules visible and unlocked', 'login-armor' ); ?></li>
				<li><?php esc_html_e( 'Full control from the Settings tab', 'login-armor' ); ?></li>
			</ul>
			<button type="button" class="la-onboarding__btn la-onboarding__btn--neutral" data-la-onboard="advanced">
				<?php esc_html_e( 'I\'ll configure it myself', 'login-armor' ); ?>
			</button>
		</div>
	</div>

	<p class="la-onboarding__skip">
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=login-armor&tab=settings' ) ); ?>" data-la-onboard="advanced"><?php esc_html_e( 'Skip for now', 'login-armor' ); ?></a>
	</p>
	</main>
</div>

<script id="login-armor-onboarding">
(function () {
	var cfg = <?php echo wp_json_encode( array( 'ajaxUrl' => $ajax_url, 'nonce' => $admin_nonce, 'fallback' => admin_url( 'admin.php?page=login-armor&tab=settings' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_json_encode returns a safe JS literal. ?>;
	function choose(mode, el) {
		if (el) { el.setAttribute('disabled', 'disabled'); }
		var body = 'action=login_armor_onboard&nonce=' + encodeURIComponent(cfg.nonce) + '&mode=' + encodeURIComponent(mode);
		fetch(cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: body
		}).then(function (r) { return r.json(); }).then(function (json) {
			var url = (json && json.data && json.data.redirect) ? json.data.redirect : cfg.fallback;
			window.location.href = url;
		}).catch(function () {
			window.location.href = cfg.fallback;
		});
	}
	document.querySelectorAll('[data-la-onboard]').forEach(function (el) {
		el.addEventListener('click', function (e) {
			e.preventDefault();
			choose(el.getAttribute('data-la-onboard'), el);
		});
	});
})();
</script>
<?php
// phpcs:ignore Generic.Files.OneObjectStructurePerFile -- view file, no class.
