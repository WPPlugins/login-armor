# LoginArmor — Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

---

## [1.0.2] — 2026-04-27

First WordPress.org SVN release. Plugin approved on 2026-04-23; this
release adds the seven screenshots required for the public plugin page
and refreshes two screenshot captions to match the live admin UI.

### Changed

- **Screenshots and readme captions.** Added `screenshot-7.png`
  (dashboard widget) to the WordPress.org assets pipeline. Updated the
  `== Screenshots ==` section of `readme.txt` so captions for the
  Settings and Hardening screenshots reflect what is actually on those
  pages: the live security score, and the toggle groups (surface
  reduction, credential hardening, request filtering).

### Notes

- No PHP, JS, CSS, or asset files inside the plugin bundle change in
  this release. The only behavioural file touched is `readme.txt`, plus
  the version bumps in `login-armor.php` and the `LOGIN_ARMOR_VERSION`
  constant.

---

## [1.0.1] — 2026-04-23

Fixes applied in response to the WordPress.org plugin review team's
pre-review feedback received 2026-04-23 (Review ID
`AUTOPREREVIEW COM login-armor/wpformation/23Apr26/T1`). Four concrete
technical issues addressed; no functional behaviour change beyond the
broken Discord channel that now loads cleanly.

### Fixed

- **Discord notification channel could not be loaded (fatal parse error).**
  `includes/Notifications/Channels/DiscordChannel.php` declared
  `namespace Login Armor\Notifications\Channels;` and
  `use Login Armor\Notifications\ChannelInterface;` — a literal space
  in both the namespace and use statement. PHP rejected the file as a
  parse error, meaning any admin that picked Discord as the
  notification channel would fatal on the next dispatch. The other
  three channels (Email, Slack, GenericWebhook) were correct. Fixed by
  collapsing to `LoginArmor` (no space), matching the rest of the
  plugin.
- **`admin/views/sections/hardening.php` output escaping.** The
  bento-card toggle icons used a raw `echo $la_icon;` with a
  `phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped`
  comment claiming "Static SVG". The icons are static in this
  template, but WP.org correctly pointed out that raw echo with a
  disable-lint comment is not a real escape boundary. Replaced with
  `wp_kses( $la_icon, $la_svg_allowed_html )` and an inline SVG
  allowlist (svg/path/rect/circle/line plus the specific attributes
  those icons use). No visual change.
- **Direct load of a core file.** `HideLogin::serve_404_template()`
  did `require_once ABSPATH . WPINC . '/template-loader.php';` after
  manually calling `wp()`. The manual bootstrap was redundant with
  the `wp-blog-header.php` request lifecycle that invoked us via the
  `wp_loaded` hook: after we set `$pagenow = 'index.php'` and return,
  core calls `wp()` and `template-loader.php` itself, and the
  rewritten garbage `REQUEST_URI` naturally produces a 404. Removed
  the `require_once`, `wp()`, and `exit` calls.

### Build

- **`assets/` excluded from the release ZIP.** `build-zip.py`'s
  `EXCLUDE_DIRS` set now includes `assets`. The banner and icon PNGs
  (`banner-1544x500.png`, `banner-772x250.png`,
  `icon-256x256.png`, `icon-128x128.png`) are WordPress.org directory
  assets that ship via the plugin's SVN `assets/` folder, not inside
  the plugin ZIP. Previous 1.0.0 ZIP had them bundled, which WP.org
  flagged.

### Notes

- The WP.org AI pre-review also raised two items we are not changing in
  code: (1) the `login_armor_` prefix flagged as starting with the
  "common word" login — in practice `login_armor_` is the plugin's
  full slug (11 characters, unique, underscore-separated), and
  renaming now would break every existing installation's options and
  user meta; (2) the "crowded category" positioning — Login Armor
  bundles nine independent modules (hide login is one of nine) and
  the differentiators are already documented in the readme
  description. Both points addressed in the email reply rather than in
  code.
- No DB schema change. No breaking option/user-meta rename.
- The four technical fixes above have been cherry-picked into the V2
  line (`v2-dev` branch) to keep the two tracks aligned.

---

## [Unreleased] — 2.0.0 rewrite (in progress)

LoginArmor v2.0.0 is a full product rewrite. v1.0.0 was a technically clean
prototype but its value proposition was unclear next to WPS Hide Login + WPS
Limit Login. v2.0.0 changes the angle: **passive intelligence** — LoginArmor
watches login traffic, classifies attack patterns with deterministic rules
(no ML), and gives the admin a real monitoring console. 8 lots planned,
4 delivered so far.

> Spec : `docs/superpowers/specs/2026-04-11-loginarmor-v2-design.md`
> Lot plans : `docs/superpowers/plans/2026-04-11-loginarmor-v2-lot{1,2,3,4}-*.md`

### Lot 1 — Design system — `v2.0.0-lot1` · 2026-04-11

- Light theme (Apple Security / High-End Light Mode) — originally shipped as
  dual theme (console + native) but dark mode was removed in Lot 5bis+
- Top-level admin menu entry with custom shield SVG icon (brand orange `#E84A2E`)
- Tagline "Hide. Block. Watch." in the topbar
- 5 tabs placeholder structure (Overview, Incidents, Events, Protection, Settings)
- Full-bleed container with WP admin notices suppression on plugin pages
- CSS prefix `la-` with scoped CSS variables, no WP native style leakage

### Lot 2 — Detection engine backend — `v2.0.0-lot2` · 2026-04-11

- New namespace `LoginArmor\Detection` with `Incident` (data model + CRUD) and
  `Classifier` (6 deterministic rules)
- New table `{prefix}login_armor_incidents` (12 columns, 3 indexes, dbDelta)
- `Classifier` subscribes to the existing `login_armor_log_recorded` hook —
  incremental synchronous classification, ~2 queries per failed login
- 6 patterns classified : `brute_force`, `credential_stuffing`, `enumeration`,
  `distributed`, `post_compromise`, `targeted` (severity +1 modifier on editor+ accounts)
- New action hook `login_armor_incident_created` fires after insert/update for
  downstream consumption (Lot 7 notifications)
- All 6 patterns validated end-to-end via `wp eval` simulation

### Lot 3 — Overview tab UI — `v2.0.0-lot3` · 2026-04-11

- New `LoginArmor\Overview` read-only aggregator class centralizing dashboard
  reads (threat level, 24h stats, hourly sparkline, active incidents, recent
  events, last-event-ago)
- AJAX endpoint `login_armor_overview_data` with dedicated nonce
  `login_armor_overview`, polled every 10s by vanilla JS with pause/resume
  toggle and 3-failure backoff
- Theme toggle switched from segmented dual-button to a single icon button
  (moon/sun) in the topbar
- Dashboard reworked into cards after first pass : threat bar dominant with
  `color-mix()` tinted background, `.la-summary` card merging 4 counters +
  compact sparkline, incidents as `.la-alert` cards with border-left severity
  color + header + metrics row + details grid + 3 action buttons, live events
  with colored badges `.la-badge--ok/fail/lock` and `ago` column

### Lot 4 — Incidents + Events tabs — `v2.0.0-lot4` · 2026-04-11

- **Incidents tab** : filtered list (status/pattern/severity/period) with
  25-per-page pagination, conditional drill-down via `?incident=<id>` showing
  enriched header + correlated events timeline + observed user-agents list +
  inline actions (Resolve / Ignore / Block subnet / Unblock IP)
- **Events tab** : 50-per-page paginated log tail with filters
  (status/IP/username/period) and CSV export
- **CSV export** streamed via `fputcsv` → `php://output` in 500-row batches,
  no temp file, `nocache_headers` + `Content-Disposition: attachment` + `exit`
- **Blocked subnets** : new `login_armor_blocked_subnets` array option with
  `LimitLogin::subnet_of()` (/24 IPv4 or /64 IPv6), `add/remove/get/is_blocked`
  helpers ; enforcement wired in `check_lockout()` filter returns
  `WP_Error login_armor_subnet_blocked`
- **5 new AJAX endpoints** sharing a dedicated nonce `login_armor_admin_action` :
  `login_armor_incident_resolve`, `login_armor_incident_ignore`,
  `login_armor_subnet_block`, `login_armor_ip_unblock_v2`,
  `login_armor_events_export`
- **JS handlers** with fixed top-right toast notifications, action delegation
  via `[data-la-action]` attribute, native `confirm()` for destructive ops,
  CSV export via dynamic form POST (fetch cannot trigger download prompt)
- **Overview alert cards** : `Block subnet` and `Resolve` buttons now active

### Lot 5 — Hide Login rewrite — `v2.0.0-lot5` · 2026-04-12

- **Core interception** rewritten from scratch using WPS Hide Login's
  battle-tested `plugins_loaded` prio 9999 `REQUEST_URI` rewrite pattern,
  combined with Defender-style `rawurldecode()+strtolower()` path
  normalization to defeat percent-encoding bypasses (`wp-%61dmin`)
- **4 interception hooks** : `intercept_request()` at `plugins_loaded` 9999,
  `handle_loaded()` at `wp_loaded`, `block_customize()` at `setup_theme` 1,
  `block_signup_activate()` at `init`
- **14 attack surfaces** covered: `wp-login.php`, `/wp-admin/*` non-auth,
  `/wp-signup.php`, `/wp-activate.php`, `/wp-register.php`, `customize.php`,
  `/login`, `/admin`, `/dashboard`, `/wp-signin`, `/wp-register`,
  percent-encoded variants ; passthrough for `admin-ajax.php`, `wp-cron.php`,
  `postpass`, `confirmaction`, `enter_recovery_mode`
- **12 URL rewrite filters** : `site_url`, `network_site_url`, `wp_redirect`,
  `login_url` (conditional on `$force_reauth`), `register_url`,
  `lostpassword_url`, `logout_url`, `signup_location`,
  `site_option_welcome_email`, `user_request_action_email_content`,
  `site_status_tests` (loopback removal), `wp_redirect_admin_locations` removal
- **Multisite** : admin bar My Sites links rewrite, network admin Sites list
  rewrite, per-site slug via `wp_initialize_site`
- **Conflict detection** : admin_notice if Rename wp-login.php is active
- **Slug generation** : 8-char CSPRNG (confusable-free 32-char alphabet),
  validation against reserved slugs + WP query vars + page/post collision
- **6 AJAX endpoints** : `enable_hide`, `disable_hide`, `regenerate_slug`,
  `save_hide_settings`, `email_slug`, `ack_activation` — all protected by
  centralized `guard_admin_action()` (nonce + capability)
- **Settings tab** : Hide Login section with disabled CTA / enabled form
  (slug input, copy, regenerate, redirect type radio, save, reset),
  collapsible "Forgot your URL?" recovery panel, email recovery button
- **Activation modal** : one-shot dialog on all wp-admin pages until
  acknowledged, with copy, email, recovery methods, inline CSS/JS
  (self-contained, works on pages where admin.css is not enqueued)
- **Recovery** : 3 methods documented inline (WP-CLI, SQL, FTP rename)

### Lot 5bis — Settings redesign + Hardening — 2026-04-12

- **Visual redesign** of the Settings tab to match professional plugin
  standards: card structure with headers/bodies/footers, 3-level button
  hierarchy (primary/secondary/ghost), info-box component with left accent
  border, toggle switch component, field label/input/help rhythm, centered
  disabled CTA, focus glow on inputs
- **Hardening module** (new class `LoginArmor\Hardening`): 5 opt-in
  security toggles stored in single option array — disable XML-RPC, disable
  file editor, hide WP version, mask login errors, disable application
  passwords. Zero overhead when all off. AJAX save endpoint + JS handler.

### Lot 5bis+ — Design portage + cleanup — 2026-04-12

- **Dark mode removed entirely**: console theme, toggle button (moon/sun),
  `ajax_set_theme` endpoint, `get_user_theme`/`set_user_theme` helpers,
  all `[data-la-theme="console"]` CSS blocks — the light theme is now the
  only theme, applied directly on `#la-root`
- **Hide Login disabled CTA redesigned**: structured warning card with
  amber alert banner ("Your login page is publicly accessible"), URL
  preview block, amber gradient CTA button with shield icon
- **Design light ported to all tabs**: Overview, Incidents, Events cards
  upgraded with refined borders (`#E2E8F0`), rounded corners (12px),
  subtle shadows, `#F8FAFC` card headers, polished filters and pagination
- **Protection tab**: replaced placeholder with real status dashboard
  showing Hide Login, Brute Force, Activity Logs, Threat Detection, and
  Hardening module statuses in a 2-column grid
- **Default slug changed to "loginarmor"** instead of random CSPRNG 8-char
  string — more memorable, user can change it anytime
- **Cleanup**: removed mock HTML, test setup script, conflicted CSS file

### Lot 5bis++ — Overview premium dashboard + Settings UX — 2026-04-12

- **Overview redesigned** as premium cyber-SaaS monitoring dashboard:
  - Health Bento grid: 4 module cards with pulse dots, glow icons, opacity
    dim on disabled modules
  - Security Pulse hero: "ATTACKS NEUTRALIZED" big counter (72px black),
    green pulse dot, "Your site is secure" status, "System checked" timestamp
  - SVG area chart: emerald gradient fill, 3 dashed gridlines, white/emerald
    endpoint circle with pulse animation
  - Live Events console: column headers (TIME/STATUS/SOURCE/USER/WHEN),
    globe icons before IPs, monospace typography, username badges, dense
    8px rows, colored FAIL/OK/LOCK badges with borders
  - Summary text with server-generated narrative
  - `Overview::get_total_blocked()` hero metric
  - Actions Required block only shown when active incidents exist
- **Settings tab UX polish**:
  - Slug input: real-time normalization (lowercase, no accents, no specials),
    description text above input ("Allowed: a-z, 0-9, hyphens")
  - URL result block (green) updates dynamically after save-all
  - Redirect note updates in real-time when switching 404/Custom URL
  - Sticky bar: hidden by default, shows on input change, hides after save
  - Save-all error toast shows backend validation details
  - Radio cards (404/Custom URL) compacted, fieldset replaced with div
- **Infrastructure fixes**:
  - Asset versioning: `md5_file()` replaces `filemtime()` (Windows symlink)
  - Force light mode: meta tag + CSS `color-scheme` to block browser dark mode
  - Button specificity fix for `<a>` elements (`#la-root a.la-btn`)

### Lot 6 — Brute Force Settings + Detection & Logs — 2026-04-12

- **Settings: Brute Force Protection** — new `la-card--section` exposing all
  lockout parameters: allowed retries, lockout duration, max lockouts before
  long ban, long ban duration, reset period (`login_armor_valid_duration` —
  new option). IP safelist textarea with "Add my current IP" button. Email
  notifications (threshold + custom email). "Apply recommended" / "Reset
  defaults" action buttons. Enable/disable toggle with CTA disabled state.
- **Settings: Detection & Logs** — log retention period (30/60/90/180/365
  days), auto-purge WP-Cron toggle, manual purge button with confirmation.
  Enable/disable toggle — when disabled, `LoginLogs` and `Classifier`
  constructors early-return (no hooks registered).
- **Protection tab** — added Detection & Logs as 4th module card. Brute
  Force card now shows live stats (locked IPs count, retries/lockout config).
  All Configure links use `#hash` anchors for scroll-to-section. Cache
  plugin warning (WP Rocket, LiteSpeed, W3TC) when Hide Login is active.
- **Save-all integration** — sticky bar now collects and saves all 4 Settings
  sections (Hide Login + Hardening + Brute Force + Detection). Dirty state
  tracking extended to new form containers.
- **Backend** — 8 new AJAX endpoints in Admin class. `LimitLogin` constructor
  guard on `login_armor_limit_enabled`. Purge refactored: `purge_old_data()`
  checks `auto_purge` toggle, new `do_purge()` static method returns deleted
  row count and includes incidents table cleanup.
- **CSS** — number field grid (`la-numbers-grid`, `la-number-field`), summary
  box, inner separator, textarea, inline fields, select, action buttons,
  scroll-highlight animation.
- **JS** — dynamic summary text (live-updates from input values), limit-login
  and detection action handlers, scroll-to-section from URL hash.
- **Design** — follows the Apple Security / High-End Light design established
  in Lot 5bis. Same card structure, separators, field rhythm, amber accents.

### Remaining lots (7–8)

- **Lot 7** — WP-CLI commands + Notifications dispatcher
  (email + Slack/Discord/Generic webhooks, opt-in, External Services doc)
- **Lot 8** — WordPress.org submission (i18n pass, readme.txt, screenshots,
  plugin header version bump, final Plugin Check)

---

## [1.0.0] — 2026-04-11

Prototype baseline, never submitted to WordPress.org. Code technically clean
(Plugin Check 0/0) but treated as a starting point for the v2.0.0 rewrite.

### Added

- **Hide Login** : custom login URL slug, configurable redirect on direct access to wp-login.php
- **Limit Login** : brute force protection with configurable retry limits, lockout durations, IP whitelist, and lockout escalation
- **Activity Logs** : visual dashboard with stats counters, 30-day CSS bar chart, paginated log table with filters
- Admin interface under Settings > LoginArmor with 3 tabs and custom design system
- Multisite support (network activation, per-site tables)
- Admin email notifications on lockout threshold
- Manual IP unblock via AJAX
- Log purge (manual and automatic via WP-Cron)
- Reverse proxy / Cloudflare IP detection
- Cache plugin detection with admin warning
- User Switching plugin compatibility
- Custom hooks for extensibility (`login_armor_ip_blocked`, `login_armor_before_lockout`, `login_armor_attempts_cleared`, `login_armor_log_recorded`)
- Compatible with PHP 8.1+, WordPress 6.8+
