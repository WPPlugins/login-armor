<?php
/**
 * Admin class.
 *
 * Handles the plugin settings page, menu registration, asset enqueuing,
 * form submissions, and AJAX endpoints.
 *
 * @package LoginArmor
 * @since   1.0.0
 */

namespace LoginArmor;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin admin interface.
 */
class Admin {

	/** @var string Current admin page hook suffix. */
	private string $hook_suffix = '';

	/**
	 * Constructor. Registers admin hooks.
	 */
	public function __construct() {
		add_action( 'admin_menu', [ $this, 'add_menu_page' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
		add_action( 'admin_init', [ $this, 'handle_form_submission' ] );

		// AJAX endpoints.
		add_action( 'wp_ajax_login_armor_unblock_ip', [ $this, 'ajax_unblock_ip' ] );
		add_action( 'wp_ajax_login_armor_purge_logs', [ $this, 'ajax_purge_logs' ] );
		add_action( 'wp_ajax_login_armor_overview_data', [ $this, 'ajax_overview_data' ] );
		add_action( 'wp_ajax_login_armor_incident_resolve', [ $this, 'ajax_incident_resolve' ] );
		add_action( 'wp_ajax_login_armor_incident_ignore', [ $this, 'ajax_incident_ignore' ] );
		add_action( 'wp_ajax_login_armor_subnet_block', [ $this, 'ajax_subnet_block' ] );
		add_action( 'wp_ajax_login_armor_ip_unblock_v2', [ $this, 'ajax_ip_unblock_v2' ] );
		add_action( 'wp_ajax_login_armor_events_export', [ $this, 'ajax_events_export' ] );

		// Lot 5 — Hide Login AJAX endpoints.
		add_action( 'wp_ajax_login_armor_regenerate_slug', [ $this, 'ajax_regenerate_slug' ] );
		add_action( 'wp_ajax_login_armor_save_hide_settings', [ $this, 'ajax_save_hide_settings' ] );
		add_action( 'wp_ajax_login_armor_email_slug', [ $this, 'ajax_email_slug' ] );
		add_action( 'wp_ajax_login_armor_ack_activation', [ $this, 'ajax_ack_activation' ] );
		add_action( 'wp_ajax_login_armor_enable_hide', [ $this, 'ajax_enable_hide' ] );
		add_action( 'wp_ajax_login_armor_disable_hide', [ $this, 'ajax_disable_hide' ] );

		// Lot 5 — Activation modal injection.
		add_action( 'admin_footer', [ $this, 'maybe_render_activation_modal' ] );

		// Lot 5bis — Hardening AJAX endpoint.
		add_action( 'wp_ajax_login_armor_save_hardening', [ $this, 'ajax_save_hardening' ] );

		// Lot 6 — Limit Login AJAX endpoints.
		add_action( 'wp_ajax_login_armor_save_limit_settings', [ $this, 'ajax_save_limit_settings' ] );
		add_action( 'wp_ajax_login_armor_enable_limit', [ $this, 'ajax_enable_limit' ] );
		add_action( 'wp_ajax_login_armor_disable_limit', [ $this, 'ajax_disable_limit' ] );
		add_action( 'wp_ajax_login_armor_get_current_ip', [ $this, 'ajax_get_current_ip' ] );

		// Lot 6 — Detection & Logs AJAX endpoints.
		add_action( 'wp_ajax_login_armor_save_detection_settings', [ $this, 'ajax_save_detection_settings' ] );
		add_action( 'wp_ajax_login_armor_enable_detection', [ $this, 'ajax_enable_detection' ] );
		add_action( 'wp_ajax_login_armor_disable_detection', [ $this, 'ajax_disable_detection' ] );
		add_action( 'wp_ajax_login_armor_purge_logs_manual', [ $this, 'ajax_purge_logs_manual' ] );

		// Lot 9 — Activity Log AJAX endpoints.
		add_action( 'wp_ajax_login_armor_enable_activity', [ $this, 'ajax_enable_activity' ] );
		add_action( 'wp_ajax_login_armor_disable_activity', [ $this, 'ajax_disable_activity' ] );
		add_action( 'wp_ajax_login_armor_save_activity_settings', [ $this, 'ajax_save_activity_settings' ] );
		add_action( 'wp_ajax_login_armor_purge_activity', [ $this, 'ajax_purge_activity' ] );

		// Lot 7 — Notifications AJAX endpoints.
		add_action( 'wp_ajax_login_armor_save_notifications', [ $this, 'ajax_save_notifications' ] );
		add_action( 'wp_ajax_login_armor_test_notification', [ $this, 'ajax_test_notification' ] );

		// Lot 8d — WP Dashboard widget.
		add_action( 'wp_dashboard_setup', [ $this, 'register_dashboard_widget' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'maybe_enqueue_widget_css' ] );

		add_action( 'admin_notices', [ $this, 'conflict_notice' ] );

		// LoginArmor admin page isolation.
		add_action( 'in_admin_header', [ $this, 'maybe_suppress_admin_notices' ] );
		add_action( 'admin_head', [ $this, 'force_light_mode' ] );
		add_filter( 'admin_body_class', [ $this, 'maybe_add_body_class' ] );
	}

	/**
	 * Register LoginArmor as a top-level admin menu entry.
	 *
	 * LoginArmor is a monitoring tool (detection dashboard, incidents, events),
	 * consulted multiple times a day — it belongs at the top level, not buried
	 * under Settings. The menu icon reuses the brand shield SVG (polygon); WP
	 * recolors it automatically to match the admin color scheme.
	 */
	public function add_menu_page(): void {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M0 0 L24 0 L24 15 L12 24 L0 15 Z" fill="black"/><rect x="7.2" y="8.4" width="9.6" height="1.92" fill="transparent"/></svg>';
		$icon_url = 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Required for WP menu icon data URI.

		$this->hook_suffix = \add_menu_page(
			__( 'Login Armor', 'login-armor' ),
			__( 'Login Armor', 'login-armor' ),
			'manage_options',
			'login-armor',
			[ $this, 'render_page' ],
			$icon_url,
			80
		);
	}

	/**
	 * Enqueue CSS and JS assets on the plugin settings page only.
	 *
	 * @param string $hook_suffix The current admin page hook suffix.
	 */
	public function enqueue_assets( string $hook_suffix ): void {
		if ( $hook_suffix !== $this->hook_suffix ) {
			return;
		}

		$css_path = LOGIN_ARMOR_DIR . 'admin/assets/css/admin.css';
		$js_path  = LOGIN_ARMOR_DIR . 'admin/assets/js/admin.js';

		// Use file content hash as version — filemtime() is unreliable through Windows symlinks.
		$css_version = file_exists( $css_path ) ? substr( md5_file( $css_path ), 0, 8 ) : LOGIN_ARMOR_VERSION;
		$js_version  = file_exists( $js_path ) ? substr( md5_file( $js_path ), 0, 8 ) : LOGIN_ARMOR_VERSION;

		wp_enqueue_style(
			'login-armor-admin',
			LOGIN_ARMOR_URL . 'admin/assets/css/admin.css',
			[],
			$css_version
		);

		wp_enqueue_script(
			'login-armor-admin',
			LOGIN_ARMOR_URL . 'admin/assets/js/admin.js',
			[],
			$js_version,
			true
		);

		wp_localize_script(
			'login-armor-admin',
			'loginArmor',
			[
				'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
				'nonce'          => wp_create_nonce( 'login_armor_ajax' ),
				'confirmUnblock' => __( 'Unblock this IP address?', 'login-armor' ),
				'confirmPurge'   => __( 'Delete all logs older than the selected period? This cannot be undone.', 'login-armor' ),
				'success'        => __( 'Done.', 'login-armor' ),
				'error'          => __( 'An error occurred. Please try again.', 'login-armor' ),
			]
		);
	}

	/**
	 * Render the main settings page (v2 shell: top bar + tabs + active tab view).
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'login-armor' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab routing.
		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview';

		$allowed_tabs = array( 'overview', 'incidents', 'events', 'activity', 'settings' );
		if ( ! in_array( $active_tab, $allowed_tabs, true ) ) {
			$active_tab = 'overview';
		}

		$overview_nonce = wp_create_nonce( 'login_armor_overview' );
		$admin_nonce    = wp_create_nonce( 'login_armor_admin_action' );
		$ajax_url       = admin_url( 'admin-ajax.php' );

		include LOGIN_ARMOR_DIR . 'admin/views/page.php';
	}

	/**
	 * Force light color scheme on LoginArmor pages to prevent browser dark mode.
	 */
	public function force_light_mode(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && $screen->id === $this->hook_suffix ) {
			echo '<meta name="color-scheme" content="light only">' . "\n";
			echo '<meta name="supported-color-schemes" content="light only">' . "\n";
		}
	}

	/**
	 * Remove admin notices on LoginArmor pages only to keep the UI clean.
	 */
	public function maybe_suppress_admin_notices(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && $screen->id === $this->hook_suffix ) {
			remove_all_actions( 'admin_notices' );
			remove_all_actions( 'all_admin_notices' );
		}
	}

	/**
	 * Add a body class on the LoginArmor admin page so CSS can go full-bleed.
	 *
	 * @param string $classes Existing body classes.
	 * @return string
	 */
	public function maybe_add_body_class( $classes ): string {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && $screen->id === $this->hook_suffix ) {
			$classes .= ' login-armor-page';
		}
		return (string) $classes;
	}

	/**
	 * Register the LoginArmor dashboard widget.
	 */
	public function register_dashboard_widget(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		wp_add_dashboard_widget(
			'login_armor_dashboard',
			'Login Armor',
			[ $this, 'render_dashboard_widget' ]
		);
	}

	/**
	 * Render the dashboard widget content.
	 */
	public function render_dashboard_widget(): void {
		include LOGIN_ARMOR_DIR . 'admin/views/widget-dashboard.php';
	}

	/**
	 * Enqueue admin CSS on the WP Dashboard screen for the widget.
	 *
	 * @param string $hook_suffix The current admin page hook suffix.
	 */
	public function maybe_enqueue_widget_css( string $hook_suffix ): void {
		if ( 'index.php' !== $hook_suffix || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$css_path = LOGIN_ARMOR_DIR . 'admin/assets/css/admin.css';
		$css_version = file_exists( $css_path ) ? substr( md5_file( $css_path ), 0, 8 ) : LOGIN_ARMOR_VERSION;

		wp_enqueue_style(
			'login-armor-widget',
			LOGIN_ARMOR_URL . 'admin/assets/css/admin.css',
			[],
			$css_version
		);
	}

	/**
	 * Show a warning if a conflicting login plugin is detected.
	 */
	public function conflict_notice(): void {
		$conflict = HideLogin::get_conflicting_plugin();
		if ( false === $conflict || ! HideLogin::is_enabled() ) {
			return;
		}
		printf(
			'<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
			sprintf(
				/* translators: %s: conflicting plugin name */
				esc_html__( 'Login Armor Hide Login may conflict with %s. Please deactivate one of them to avoid unexpected behavior.', 'login-armor' ),
				'<strong>' . esc_html( $conflict ) . '</strong>'
			)
		);
	}

	/**
	 * AJAX: return the Overview dashboard payload as JSON.
	 *
	 * Polled every 10 seconds by the Overview tab JS module to refresh
	 * the live events tail, threat bar, stats and sparkline without a full
	 * page reload. Nonce-protected with a dedicated action to isolate the
	 * attack surface from other endpoints.
	 */
	public function ajax_overview_data(): void {
		check_ajax_referer( 'login_armor_overview', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
		}
		wp_send_json_success( \LoginArmor\Overview::get_dashboard_data() );
	}

	/**
	 * Shared guard for all admin-action AJAX endpoints.
	 * Dies via `wp_send_json_error` on failure.
	 */
	private function guard_admin_action(): void {
		check_ajax_referer( 'login_armor_admin_action', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
		}
	}

	/**
	 * AJAX: resolve an incident.
	 */
	public function ajax_incident_resolve(): void {
		$this->guard_admin_action();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in guard_admin_action().
		$id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		if ( $id <= 0 ) {
			wp_send_json_error( array( 'message' => 'invalid_id' ), 400 );
		}
		$ok = \LoginArmor\Detection\Incident::resolve( $id );
		if ( ! $ok ) {
			wp_send_json_error( array( 'message' => 'db_error' ), 500 );
		}
		wp_send_json_success( array( 'id' => $id, 'status' => 'resolved' ) );
	}

	/**
	 * AJAX: mark an incident as ignored.
	 */
	public function ajax_incident_ignore(): void {
		$this->guard_admin_action();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in guard_admin_action().
		$id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		if ( $id <= 0 ) {
			wp_send_json_error( array( 'message' => 'invalid_id' ), 400 );
		}
		$ok = \LoginArmor\Detection\Incident::ignore( $id );
		if ( ! $ok ) {
			wp_send_json_error( array( 'message' => 'db_error' ), 500 );
		}
		wp_send_json_success( array( 'id' => $id, 'status' => 'ignored' ) );
	}

	/**
	 * AJAX: block the /24 (IPv4) or /64 (IPv6) subnet containing the given IP.
	 */
	public function ajax_subnet_block(): void {
		$this->guard_admin_action();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in guard_admin_action().
		$ip = isset( $_POST['ip'] ) ? sanitize_text_field( wp_unslash( $_POST['ip'] ) ) : '';
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			wp_send_json_error( array( 'message' => 'invalid_ip' ), 400 );
		}
		$subnet = LimitLogin::subnet_of( $ip );
		if ( '' === $subnet ) {
			wp_send_json_error( array( 'message' => 'invalid_ip' ), 400 );
		}
		LimitLogin::add_blocked_subnet( $subnet );
		wp_send_json_success( array( 'subnet' => $subnet ) );
	}

	/**
	 * AJAX: unblock an IP (remove lockout rows and any subnet containing it).
	 * v2 version — kept separate from the v1 `ajax_unblock_ip` to avoid mixing
	 * nonce schemes during the v1→v2 migration.
	 */
	public function ajax_ip_unblock_v2(): void {
		$this->guard_admin_action();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in guard_admin_action().
		$ip = isset( $_POST['ip'] ) ? sanitize_text_field( wp_unslash( $_POST['ip'] ) ) : '';
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			wp_send_json_error( array( 'message' => 'invalid_ip' ), 400 );
		}
		$deleted = LimitLogin::unblock_ip( $ip );
		$subnet  = LimitLogin::subnet_of( $ip );
		if ( '' !== $subnet ) {
			LimitLogin::remove_blocked_subnet( $subnet );
		}
		wp_send_json_success(
			array(
				'ip'      => $ip,
				'deleted' => $deleted,
				'subnet'  => $subnet,
			)
		);
	}

	/**
	 * AJAX: stream the filtered events log as a CSV download.
	 */
	public function ajax_events_export(): void {
		$this->guard_admin_action();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified in guard_admin_action().
		$filters = array(
			'status'   => isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '',
			'ip'       => isset( $_POST['ip'] ) ? sanitize_text_field( wp_unslash( $_POST['ip'] ) ) : '',
			'username' => isset( $_POST['username'] ) ? sanitize_text_field( wp_unslash( $_POST['username'] ) ) : '',
			'period'   => isset( $_POST['period'] ) ? sanitize_key( wp_unslash( $_POST['period'] ) ) : '',
		);
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="login-armor-events-' . gmdate( 'Ymd-His' ) . '.csv"' );

		while ( ob_get_level() > 0 ) {
			ob_end_clean();
		}

		LoginLogs::export_csv_stream( $filters );
		exit;
	}

	/**
	 * AJAX: regenerate the Hide Login slug.
	 *
	 * Nonce and capability are verified by guard_admin_action(). The new slug
	 * goes through validate_slug() — on the extremely unlikely case of a
	 * collision (random 8-char slug matching an existing page), we retry up
	 * to 5 times before surrendering with a 500.
	 */
	public function ajax_regenerate_slug(): void {
		$this->guard_admin_action();

		$new_slug = '';
		for ( $i = 0; $i < 5; $i++ ) {
			$candidate = HideLogin::generate_slug();
			$result    = HideLogin::validate_slug( $candidate );
			if ( true === $result ) {
				$new_slug = $candidate;
				break;
			}
		}

		if ( '' === $new_slug ) {
			wp_send_json_error( array( 'message' => 'generation_failed' ), 500 );
		}

		update_option( HideLogin::OPTION_SLUG, $new_slug );
		HideLogin::send_recovery_email( 'regenerated' );

		wp_send_json_success(
			array(
				'slug' => $new_slug,
				'url'  => home_url( '/' . $new_slug ),
			)
		);
	}

	/**
	 * AJAX: save the Hide Login section (slug + redirect type + custom URL).
	 *
	 * The slug must pass validate_slug(). The redirect type is one of
	 * 'notfound' or 'url'. The custom URL is only persisted when the type
	 * is 'url'; otherwise it is cleared.
	 */
	public function ajax_save_hide_settings(): void {
		$this->guard_admin_action();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified in guard_admin_action().
		$slug          = isset( $_POST['slug'] ) ? sanitize_title( wp_unslash( $_POST['slug'] ) ) : '';
		$redirect_type = isset( $_POST['redirect_type'] ) ? sanitize_key( wp_unslash( $_POST['redirect_type'] ) ) : 'notfound';
		$redirect_url  = isset( $_POST['redirect_url'] ) ? esc_url_raw( wp_unslash( $_POST['redirect_url'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$validation = HideLogin::validate_slug( $slug );
		if ( is_wp_error( $validation ) ) {
			wp_send_json_error(
				array(
					'message' => $validation->get_error_message(),
					'code'    => $validation->get_error_code(),
				),
				400
			);
		}

		if ( ! in_array( $redirect_type, array( 'notfound', 'url' ), true ) ) {
			$redirect_type = 'notfound';
		}

		update_option( HideLogin::OPTION_SLUG, $slug );
		update_option( HideLogin::OPTION_REDIRECT_TYPE, $redirect_type );
		update_option( HideLogin::OPTION_REDIRECT_URL, 'url' === $redirect_type ? $redirect_url : '' );

		wp_send_json_success(
			array(
				'slug'          => $slug,
				'url'           => home_url( '/' . $slug ),
				'redirect_type' => $redirect_type,
				'redirect_url'  => 'url' === $redirect_type ? $redirect_url : '',
			)
		);
	}

	/**
	 * AJAX: email the current Hide Login URL and recovery instructions
	 * to the site's admin email address.
	 */
	public function ajax_email_slug(): void {
		$this->guard_admin_action();

		$sent = HideLogin::send_recovery_email( 'reminder' );
		if ( ! $sent ) {
			wp_send_json_error( array( 'message' => 'mail_failed' ), 500 );
		}

		wp_send_json_success(
			array(
				'to' => (string) get_option( 'admin_email', '' ),
			)
		);
	}

	/**
	 * AJAX: mark the activation modal as acknowledged.
	 *
	 * Persisted as option (not transient) so the acknowledgement survives
	 * cache purges and cron resets.
	 */
	public function ajax_ack_activation(): void {
		$this->guard_admin_action();
		update_option( HideLogin::OPTION_ACK, 1 );
		wp_send_json_success( array( 'acknowledged' => 1 ) );
	}

	/**
	 * AJAX: turn Hide Login on.
	 *
	 * Ensures a slug is present (self-heal), clears any stale acknowledgement
	 * flag so the activation modal re-appears on the next page load, and
	 * flips the enabled flag. The caller is expected to reload the page so
	 * the HideLogin hooks get wired by the next request.
	 */
	public function ajax_enable_hide(): void {
		$this->guard_admin_action();

		$slug = trim( (string) get_option( HideLogin::OPTION_SLUG, '' ) );
		if ( '' === $slug ) {
			$slug = 'loginarmor';
			update_option( HideLogin::OPTION_SLUG, $slug );
		}

		update_option( HideLogin::OPTION_ACK, 0 );
		update_option( HideLogin::OPTION_ENABLED, 1 );

		wp_send_json_success(
			array(
				'enabled' => 1,
				'slug'    => $slug,
				'url'     => home_url( '/' . $slug ),
			)
		);
	}

	/**
	 * AJAX: turn Hide Login off.
	 *
	 * The slug is preserved in options so re-enabling is instant and does
	 * not invalidate previously bookmarked URLs. Only the enabled flag is
	 * flipped.
	 */
	public function ajax_disable_hide(): void {
		$this->guard_admin_action();
		update_option( HideLogin::OPTION_ENABLED, 0 );
		wp_send_json_success( array( 'enabled' => 0 ) );
	}

	/**
	 * AJAX: save hardening toggle settings.
	 *
	 * Receives the 5 boolean flags from the hardening section form,
	 * sanitizes them and persists to a single option array.
	 */
	public function ajax_save_hardening(): void {
		$this->guard_admin_action();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified in guard_admin_action().
		$input = isset( $_POST['toggles'] ) && is_array( $_POST['toggles'] )
			? array_map( 'sanitize_key', wp_unslash( $_POST['toggles'] ) )
			: array();
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		// Convert the list of enabled keys into the associative array expected by save_settings.
		$settings = array();
		foreach ( $input as $key ) {
			$settings[ $key ] = true;
		}

		Hardening::save_settings( $settings );
		Hardening::sync_htaccess();

		wp_send_json_success( array( 'saved' => true ) );
	}

	/**
	 * AJAX: save Limit Login settings.
	 */
	public function ajax_save_limit_settings(): void {
		$this->guard_admin_action();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified in guard_admin_action().
		$allowed_retries  = isset( $_POST['allowed_retries'] ) ? absint( wp_unslash( $_POST['allowed_retries'] ) ) : 4;
		$lockout_duration = isset( $_POST['lockout_duration'] ) ? absint( wp_unslash( $_POST['lockout_duration'] ) ) : 20;
		$max_lockouts     = isset( $_POST['max_lockouts'] ) ? absint( wp_unslash( $_POST['max_lockouts'] ) ) : 4;
		$long_duration    = isset( $_POST['long_duration'] ) ? absint( wp_unslash( $_POST['long_duration'] ) ) : 24;
		$valid_duration   = isset( $_POST['valid_duration'] ) ? absint( wp_unslash( $_POST['valid_duration'] ) ) : 24;
		$notify_threshold = isset( $_POST['notify_threshold'] ) ? absint( wp_unslash( $_POST['notify_threshold'] ) ) : 5;
		$notify_email     = isset( $_POST['notify_email'] ) ? sanitize_email( wp_unslash( $_POST['notify_email'] ) ) : '';
		$whitelist_ips    = isset( $_POST['whitelist_ips'] ) ? sanitize_textarea_field( wp_unslash( $_POST['whitelist_ips'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in guard_admin_action().
		$ip_method        = isset( $_POST['ip_method'] ) ? sanitize_key( wp_unslash( $_POST['ip_method'] ) ) : 'REMOTE_ADDR';
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$allowed_methods = [ 'REMOTE_ADDR', 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP' ];
		if ( ! in_array( $ip_method, $allowed_methods, true ) ) {
			$ip_method = 'REMOTE_ADDR';
		}

		// Clamp values.
		$allowed_retries  = max( 1, min( 20, $allowed_retries ) );
		$lockout_duration = max( 1, min( 1440, $lockout_duration ) );
		$max_lockouts     = max( 1, min( 20, $max_lockouts ) );
		$long_duration    = max( 1, min( 168, $long_duration ) );
		$valid_duration   = max( 1, min( 168, $valid_duration ) );

		update_option( 'login_armor_allowed_retries', $allowed_retries );
		update_option( 'login_armor_lockout_duration', $lockout_duration );
		update_option( 'login_armor_max_lockouts', $max_lockouts );
		update_option( 'login_armor_long_duration', $long_duration );
		update_option( 'login_armor_valid_duration', $valid_duration );
		update_option( 'login_armor_notify_threshold', $notify_threshold );
		update_option( 'login_armor_notify_email', $notify_email );
		update_option( 'login_armor_whitelist_ips', $whitelist_ips );
		update_option( 'login_armor_ip_method', $ip_method );

		wp_send_json_success( array( 'saved' => true ) );
	}

	/**
	 * AJAX: enable brute force protection.
	 */
	public function ajax_enable_limit(): void {
		$this->guard_admin_action();
		update_option( 'login_armor_limit_enabled', true );
		wp_send_json_success( array( 'enabled' => true ) );
	}

	/**
	 * AJAX: disable brute force protection.
	 */
	public function ajax_disable_limit(): void {
		$this->guard_admin_action();
		update_option( 'login_armor_limit_enabled', false );
		wp_send_json_success( array( 'enabled' => false ) );
	}

	/**
	 * AJAX: return the current user's IP address.
	 */
	public function ajax_get_current_ip(): void {
		$this->guard_admin_action();
		wp_send_json_success( array( 'ip' => LoginArmor::get_client_ip() ) );
	}

	/**
	 * AJAX: save Detection & Logs settings.
	 */
	public function ajax_save_detection_settings(): void {
		$this->guard_admin_action();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified in guard_admin_action().
		$retention_days = isset( $_POST['retention_days'] ) ? absint( wp_unslash( $_POST['retention_days'] ) ) : 90;
		$auto_purge     = isset( $_POST['auto_purge'] ) && sanitize_text_field( wp_unslash( $_POST['auto_purge'] ) ) === '1';
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$allowed = array( 30, 60, 90, 180, 365 );
		if ( ! in_array( $retention_days, $allowed, true ) ) {
			$retention_days = 90;
		}

		update_option( 'login_armor_log_retention_days', $retention_days );
		update_option( 'login_armor_auto_purge', $auto_purge );

		// Schedule or unschedule cron.
		if ( $auto_purge ) {
			if ( ! wp_next_scheduled( 'login_armor_purge_logs' ) ) {
				wp_schedule_event( time(), 'daily', 'login_armor_purge_logs' );
			}
		} else {
			wp_clear_scheduled_hook( 'login_armor_purge_logs' );
		}

		wp_send_json_success( array( 'saved' => true ) );
	}

	/**
	 * AJAX: enable detection & logs.
	 */
	public function ajax_enable_detection(): void {
		$this->guard_admin_action();
		update_option( 'login_armor_detection_enabled', true );
		wp_send_json_success( array( 'enabled' => true ) );
	}

	/**
	 * AJAX: disable detection & logs.
	 */
	public function ajax_disable_detection(): void {
		$this->guard_admin_action();
		update_option( 'login_armor_detection_enabled', false );
		wp_send_json_success( array( 'enabled' => false ) );
	}

	/**
	 * AJAX: manually purge old logs.
	 */
	public function ajax_purge_logs_manual(): void {
		$this->guard_admin_action();
		$deleted = LoginArmor::do_purge();
		wp_send_json_success( array( 'deleted' => $deleted ) );
	}

	/**
	 * AJAX: enable the Activity Log module.
	 */
	public function ajax_enable_activity(): void {
		$this->guard_admin_action();

		require_once LOGIN_ARMOR_DIR . 'includes/ActivityLog/ActivityLog.php';
		\LoginArmor\ActivityLog\ActivityLog::create_table();

		update_option( 'login_armor_activity_enabled', true );

		if ( ! wp_next_scheduled( \LoginArmor\ActivityLog\ActivityLog::CRON_HOOK ) ) {
			wp_schedule_event( time(), 'daily', \LoginArmor\ActivityLog\ActivityLog::CRON_HOOK );
		}

		wp_send_json_success( [ 'enabled' => true ] );
	}

	/**
	 * AJAX: disable the Activity Log module. Data is preserved.
	 */
	public function ajax_disable_activity(): void {
		$this->guard_admin_action();
		update_option( 'login_armor_activity_enabled', false );
		wp_clear_scheduled_hook( 'login_armor_activity_purge' );
		wp_send_json_success( [ 'enabled' => false ] );
	}

	/**
	 * AJAX: save Activity Log settings (retention period).
	 */
	public function ajax_save_activity_settings(): void {
		$this->guard_admin_action();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in guard_admin_action().
		$retention = isset( $_POST['activity_retention'] ) ? absint( wp_unslash( $_POST['activity_retention'] ) ) : 90;

		$allowed = [ 30, 60, 90, 180, 365 ];
		if ( ! in_array( $retention, $allowed, true ) ) {
			$retention = 90;
		}

		update_option( 'login_armor_activity_retention', $retention );

		wp_send_json_success( [ 'saved' => true ] );
	}

	/**
	 * AJAX: manually purge old activity logs.
	 */
	public function ajax_purge_activity(): void {
		$this->guard_admin_action();

		require_once LOGIN_ARMOR_DIR . 'includes/ActivityLog/ActivityLog.php';
		$deleted = \LoginArmor\ActivityLog\ActivityLog::purge();

		wp_send_json_success( [ 'deleted' => $deleted ] );
	}

	/**
	 * AJAX: save notification settings.
	 */
	public function ajax_save_notifications(): void {
		$this->guard_admin_action();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified in guard_admin_action().
		$channel      = isset( $_POST['notif_channel'] ) ? sanitize_key( wp_unslash( $_POST['notif_channel'] ) ) : 'disabled';
		$webhook_url  = isset( $_POST['notif_webhook_url'] ) ? esc_url_raw( wp_unslash( $_POST['notif_webhook_url'] ) ) : '';
		$min_severity = isset( $_POST['notif_min_severity'] ) ? absint( wp_unslash( $_POST['notif_min_severity'] ) ) : 2;
		$rate_limit   = isset( $_POST['notif_rate_limit'] ) ? absint( wp_unslash( $_POST['notif_rate_limit'] ) ) : 10;
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		// Validate channel.
		$allowed_channels = [ 'disabled', 'email', 'slack', 'discord', 'generic' ];
		if ( ! in_array( $channel, $allowed_channels, true ) ) {
			$channel = 'disabled';
		}

		// For email: sanitize as email (esc_url_raw may have mangled it).
		if ( 'email' === $channel ) {
			$raw_email  = isset( $_POST['notif_webhook_url'] ) ? sanitize_email( wp_unslash( $_POST['notif_webhook_url'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$webhook_url = $raw_email; // Empty = admin_email fallback.
		}

		// Validate URL (must be https, must not resolve to a private/internal IP — SSRF prevention).
		if ( ! in_array( $channel, [ 'disabled', 'email' ], true ) ) {
			if ( '' === $webhook_url || ! str_starts_with( $webhook_url, 'https://' ) ) {
				wp_send_json_error( [ 'message' => __( 'Webhook URL must start with https://.', 'login-armor' ) ] );
			}

			$host = wp_parse_url( $webhook_url, PHP_URL_HOST );
			if ( $host ) {
				$resolved = gethostbyname( $host );
				if ( $resolved && false === filter_var( $resolved, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
					wp_send_json_error( [ 'message' => __( 'Webhook URL must not point to a private or reserved IP address.', 'login-armor' ) ] );
				}
			}
		}

		// Validate severity (1-4).
		$min_severity = max( 1, min( 4, $min_severity ) );

		// Validate rate limit (0-100).
		$rate_limit = max( 0, min( 100, $rate_limit ) );

		update_option( 'login_armor_notif_channel', $channel );
		update_option( 'login_armor_notif_webhook_url', $webhook_url );
		update_option( 'login_armor_notif_min_severity', $min_severity );
		update_option( 'login_armor_notif_rate_limit', $rate_limit );

		wp_send_json_success( array( 'saved' => true ) );
	}

	/**
	 * AJAX: send a test notification.
	 */
	public function ajax_test_notification(): void {
		$this->guard_admin_action();

		require_once LOGIN_ARMOR_DIR . 'includes/Notifications/ChannelInterface.php';
		require_once LOGIN_ARMOR_DIR . 'includes/Notifications/Dispatcher.php';

		$result = \LoginArmor\Notifications\Dispatcher::send_test();

		if ( $result['success'] ) {
			wp_send_json_success( [ 'message' => $result['message'] ] );
		} else {
			wp_send_json_error( [ 'message' => $result['message'] ] );
		}
	}

	/**
	 * Render the activation modal on wp-admin pages until the user acknowledges.
	 *
	 * The modal is injected into `admin_footer` so it lives on every admin
	 * page, not just LoginArmor's own. Rendered only for users with
	 * `manage_options` and only while the ack option is absent or falsy.
	 */
	public function maybe_render_activation_modal(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! HideLogin::is_enabled() ) {
			return;
		}
		if ( (int) get_option( HideLogin::OPTION_ACK, 0 ) === 1 ) {
			return;
		}

		$la_login_url = HideLogin::get_login_url();
		$la_admin_url = admin_url( 'admin-ajax.php' );
		$la_nonce     = wp_create_nonce( 'login_armor_admin_action' );

		$this->enqueue_activation_modal_assets();

		include LOGIN_ARMOR_DIR . 'admin/views/partials/activation-modal.php';
	}

	/**
	 * Enqueue the activation modal CSS and JS assets.
	 *
	 * Separate from the main admin.css/js because the modal can appear
	 * on any wp-admin page, not just the LoginArmor settings page.
	 */
	private function enqueue_activation_modal_assets(): void {
		$css_path = LOGIN_ARMOR_DIR . 'admin/assets/css/activation-modal.css';
		$js_path  = LOGIN_ARMOR_DIR . 'admin/assets/js/activation-modal.js';

		wp_enqueue_style(
			'login-armor-activation-modal',
			LOGIN_ARMOR_URL . 'admin/assets/css/activation-modal.css',
			[],
			file_exists( $css_path ) ? substr( md5_file( $css_path ), 0, 8 ) : LOGIN_ARMOR_VERSION
		);

		wp_enqueue_script(
			'login-armor-activation-modal',
			LOGIN_ARMOR_URL . 'admin/assets/js/activation-modal.js',
			[],
			file_exists( $js_path ) ? substr( md5_file( $js_path ), 0, 8 ) : LOGIN_ARMOR_VERSION,
			true
		);
	}

	/**
	 * Handle settings form submissions.
	 */
	public function handle_form_submission(): void {
		if ( ! isset( $_POST['login_armor_nonce'] ) ) {
			return;
		}

		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['login_armor_nonce'] ) ), 'login_armor_settings' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'login-armor' ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized access.', 'login-armor' ) );
		}

		$tab = isset( $_POST['login_armor_tab'] )
			? sanitize_key( $_POST['login_armor_tab'] )
			: 'hide';

		switch ( $tab ) {
			case 'limit':
				$this->save_limit_settings();
				break;

			case 'logs':
				$this->save_logs_settings();
				break;
		}

		wp_safe_redirect(
			add_query_arg(
				[
					'page'             => 'login-armor',
					'tab'              => $tab,
					'settings-updated' => 'true',
				],
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Save Limit Login settings.
	 *
	 * Nonce and capability have already been verified in handle_form_submission().
	 */
	private function save_limit_settings(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verified upstream in handle_form_submission().
		$fields = [
			'login_armor_allowed_retries'  => [ 'min' => 1, 'max' => 100 ],
			'login_armor_lockout_duration' => [ 'min' => 1, 'max' => 1440 ],
			'login_armor_max_lockouts'     => [ 'min' => 1, 'max' => 100 ],
			'login_armor_long_duration'    => [ 'min' => 1, 'max' => 720 ],
			'login_armor_notify_threshold' => [ 'min' => 0, 'max' => 100 ],
		];

		foreach ( $fields as $key => $rules ) {
			if ( isset( $_POST[ $key ] ) ) {
				$value = absint( wp_unslash( $_POST[ $key ] ) );
				$value = max( $rules['min'], min( $rules['max'], $value ) );
				update_option( $key, $value );
			}
		}

		// Whitelist IPs: one per line, validate each.
		$whitelist_raw = isset( $_POST['login_armor_whitelist_ips'] )
			? sanitize_textarea_field( wp_unslash( $_POST['login_armor_whitelist_ips'] ) )
			: '';

		$lines     = array_filter( array_map( 'trim', explode( "\n", $whitelist_raw ) ) );
		$valid_ips = [];
		foreach ( $lines as $line ) {
			if ( filter_var( $line, FILTER_VALIDATE_IP ) ) {
				$valid_ips[] = $line;
			}
		}
		update_option( 'login_armor_whitelist_ips', implode( "\n", $valid_ips ) );

		// Notification email.
		$notify_email = isset( $_POST['login_armor_notify_email'] )
			? sanitize_email( wp_unslash( $_POST['login_armor_notify_email'] ) )
			: '';
		update_option( 'login_armor_notify_email', $notify_email );
		// phpcs:enable WordPress.Security.NonceVerification.Missing
	}

	/**
	 * Save Logs settings (auto-purge configuration).
	 *
	 * Nonce and capability have already been verified in handle_form_submission().
	 */
	private function save_logs_settings(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verified upstream in handle_form_submission().
		if ( isset( $_POST['login_armor_logs_auto_purge'] ) ) {
			$days = absint( wp_unslash( $_POST['login_armor_logs_auto_purge'] ) );
			update_option( 'login_armor_logs_auto_purge', $days );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing
	}

	/**
	 * AJAX handler: unblock an IP address.
	 */
	public function ajax_unblock_ip(): void {
		check_ajax_referer( 'login_armor_ajax', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Unauthorized.', 'login-armor' ) ] );
		}

		$ip = isset( $_POST['ip'] )
			? sanitize_text_field( wp_unslash( $_POST['ip'] ) )
			: '';

		if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			wp_send_json_error( [ 'message' => __( 'Invalid IP address.', 'login-armor' ) ] );
		}

		$deleted = LimitLogin::unblock_ip( $ip );

		wp_send_json_success( [
			'message' => sprintf(
				/* translators: %s: IP address that was unblocked. */
				__( 'IP %s has been unblocked.', 'login-armor' ),
				$ip
			),
			'deleted' => $deleted,
		] );
	}

	/**
	 * AJAX handler: purge old logs.
	 */
	public function ajax_purge_logs(): void {
		check_ajax_referer( 'login_armor_ajax', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Unauthorized.', 'login-armor' ) ] );
		}

		$days = isset( $_POST['days'] ) ? absint( $_POST['days'] ) : 0;

		if ( $days > 0 ) {
			$deleted = LoginLogs::purge_logs( $days );
		} else {
			$deleted = LoginLogs::purge_all_logs();
		}

		wp_send_json_success( [
			'message' => sprintf(
				/* translators: %d: Number of log entries deleted. */
				__( '%d log entries deleted.', 'login-armor' ),
				$deleted
			),
			'deleted' => $deleted,
		] );
	}

	/**
	 * Get the currently active tab.
	 */
	public static function get_current_tab(): string {
		$tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'hide'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! in_array( $tab, [ 'hide', 'limit', 'logs' ], true ) ) {
			$tab = 'hide';
		}
		return $tab;
	}
}
