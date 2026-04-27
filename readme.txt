=== Login Armor ===
Contributors: wpformation
Donate link: https://wpformation.com
Tags: login security, hide login, brute force, limit login, activity log
Requires at least: 6.8
Tested up to: 6.9
Stable tag: 1.0.2
Requires PHP: 8.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Hide your login URL, block brute force attacks, harden WordPress, and monitor all admin activity — in one lightweight plugin.

== Description ==

LoginArmor protects your WordPress site with five security modules in a single, lightweight plugin. No external dependencies, no bloat, no upsells.

= Hide Login =

Replace the default `wp-login.php` URL with a custom slug. Anyone trying to access the old URL gets a 404 or a configurable redirect.

* Custom login slug (e.g., `yoursite.com/my-secret-login`)
* Configurable redirect for blocked access attempts
* Recovery email with the secret URL
* Compatible with password-protected posts
* Works with multisite (subdomain and subfolder)

= Brute Force Protection =

Automatically lock out IP addresses after repeated failed login attempts. Escalates to extended bans for persistent attackers.

* Configurable retry limit, lockout duration, and ban threshold
* IP safelist (localhost always safelisted)
* Remaining attempts shown on the login form
* Subnet blocking for distributed attacks
* Compatible with reverse proxies and Cloudflare

= Hardening =

One-click security toggles that harden common attack surfaces. Apply all 7 recommended defaults with a single button.

* Disable XML-RPC
* Disable file editor
* Hide WordPress version
* Mask login errors
* Block PHP execution in uploads
* Prevent author enumeration
* Restrict REST API access
* Protect system files
* Disable directory listing
* Disable application passwords

= Detection & Incidents =

Automatic pattern detection engine that identifies and classifies attacks in real time.

* Five attack patterns: brute force, credential stuffing, enumeration, distributed, post-compromise
* Incident severity levels: low, medium, high, critical
* Incident dashboard with drill-down investigation
* Resolve or ignore incidents from the dashboard

= Activity Log =

Track admin actions across six domains to detect compromised admin accounts.

* Users: creation, deletion, role changes, email/password changes
* Posts & Pages: create, edit, trash, restore, delete, status changes
* Media: uploads, edits, deletions
* Plugins: install, activate, deactivate, update, delete
* Themes: install, activate, update, delete
* Critical options: site URL, admin email, registration, roles, permalinks

= Notifications =

Get alerted when attacks reach a threshold via your preferred channel.

* Email notifications
* Slack webhooks
* Discord webhooks
* Custom generic webhooks
* Configurable severity threshold and rate limiting

= WP-CLI =

Full command-line interface for administrators.

* `wp login-armor status` — overall plugin status
* `wp login-armor activity list` — recent admin actions
* `wp login-armor incidents list` — security incidents
* `wp login-armor unblock <ip>` — unblock a locked IP
* `wp login-armor whitelist add|remove|list` — manage IP safelist
* `wp login-armor reset-slug` — change the hidden login URL
* `wp login-armor purge-logs` — clean old data

= Why LoginArmor? =

* **Zero dependencies** — no Composer, no external libraries, no CDN resources
* **Lightweight** — focused security plugin, no feature bloat
* **Modern code** — PHP 8.1+ with strict typing, OOP architecture
* **Privacy-first** — no external requests unless you configure notifications
* **Custom admin UI** — clean, professional dashboard with no WordPress admin clutter
* **Multisite ready** — full network activation support
* **WP-CLI support** — manage everything from the command line

== Installation ==

1. Upload the `login-armor` directory to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to LoginArmor in the admin menu to configure

For multisite: Network Activate the plugin to apply it across all sites.

= Setting up Hide Login =

1. Go to LoginArmor > Settings > Hide Login section
2. Enter your desired login slug (e.g., `my-login`)
3. Save settings
4. **Bookmark your new login URL** — you will need it to access your admin

= Recovering access =

If you forget your custom login URL:

* Use the recovery email feature (configurable in settings)
* Connect to your database and delete the `login_armor_hide_slug` row from the `wp_options` table
* Use WP-CLI: `wp option delete login_armor_hide_slug`

== Frequently Asked Questions ==

= Will this break my site if I forget my custom login URL? =

No. Your site will continue to work normally. Only the login page URL changes. See the Installation section for recovery instructions.

= Does it work with WooCommerce? =

Yes. LoginArmor is compatible with WooCommerce, BuddyPress, and bbPress login flows.

= Does it work with caching plugins? =

Yes, but you should exclude your custom login URL from the cache. LoginArmor will display a warning if it detects an active caching plugin.

= Does it work behind Cloudflare or a reverse proxy? =

Yes. LoginArmor reads the `CF-Connecting-IP` and `X-Forwarded-For` headers to detect the real client IP.

= Does the plugin make external requests? =

Only if you explicitly configure webhook notifications (Slack, Discord, or custom URL). Without notifications enabled, LoginArmor makes zero external HTTP requests.

= What is the Activity Log? =

The Activity Log records admin actions (post edits, plugin changes, user modifications, etc.) to help detect compromised admin accounts. It is opt-in and disabled by default.

= Is there a pro version? =

Not currently. LoginArmor is fully free and open source.

== Screenshots ==

1. Overview dashboard — health cards, security pulse, live events
2. Incidents — attack pattern detection with drill-down investigation
3. Events — login attempts log with filters and CSV export
4. Activity Log — admin action tracking across six domains
5. Settings — modular configuration with live security score
6. Hardening — toggle groups across surface reduction, credential hardening, request filtering
7. Dashboard widget — at-a-glance protection status from any admin page

== External Services ==

= Webhook Notifications (optional) =

When explicitly enabled and configured by the administrator in LoginArmor > Settings > Notifications, the plugin sends incident data to third-party services via webhooks.

Data sent: incident type, severity level, IP address, target username, event count, and site URL.

No data is sent unless the administrator actively enables and configures a notification channel.

* **Slack** — [Terms of Service](https://slack.com/terms-of-service) | [Privacy Policy](https://slack.com/privacy-policy)
* **Discord** — [Terms of Service](https://discord.com/terms) | [Privacy Policy](https://discord.com/privacy)
* **Custom Webhook URL** — User-configured endpoint (administrator's responsibility)

= Gravatar (Automattic) =

The Activity Log tab uses WordPress core's `get_avatar()` function to display user avatars. WordPress may send a hashed email address to [Gravatar](https://gravatar.com/) servers to retrieve avatar images. This is controlled by Settings > Discussion > Avatars.

* **Gravatar** — [Automattic Terms of Service](https://automattic.com/tos/) | [Privacy Policy](https://automattic.com/privacy/)

== Changelog ==

= 1.0.2 =
* Docs — Added the seventh screenshot covering the dashboard widget and refreshed the Settings and Hardening descriptions to match the live admin pages.
* Docs — No code changes in this release.

= 1.0.1 =
* Fix — Syntax error in `includes/Notifications/Channels/DiscordChannel.php`: the `namespace` and `use` declarations contained a literal space (`Login Armor` instead of `LoginArmor`), which caused a PHP parse error whenever the Discord channel file was autoloaded. Corrected to `LoginArmor\Notifications\Channels` to match the rest of the plugin.
* Fix — Output escaping in `admin/views/sections/hardening.php`: the static SVG icon output was using a raw `echo $la_icon` with a `phpcs:ignore` comment. Replaced with `wp_kses()` and an inline SVG allowlist (svg/path/rect/circle/line + their known attributes) so the escape boundary is explicit and linter-detectable.
* Fix — Removed a direct `require_once` of `wp-includes/template-loader.php` in `HideLogin::serve_404_template()`. The manual bootstrap was redundant with WordPress's normal `wp-blog-header.php` request lifecycle: setting `$pagenow = 'index.php'` and returning is sufficient — `wp()` and `template-loader.php` are called by core immediately afterwards and the theme's 404 template is included through the standard template hierarchy.
* Build — The `assets/` directory (WordPress.org banner/icon PNGs) is now excluded from the release ZIP via `build-zip.py`. Directory assets ship through the plugin's SVN `assets/` folder, not inside the plugin ZIP, per WP.org guidelines.

= 1.0.0 =
* Initial release
* Hide Login: custom login URL slug with configurable redirect and recovery email
* Brute Force Protection: lockout escalation, subnet blocking, IP safelist
* Hardening: 10 security toggles with recommended defaults button
* Detection Engine: 5 attack patterns with automatic classification
* Incidents Dashboard: severity levels, drill-down investigation, resolve/ignore
* Events Log: paginated login attempts with filters and CSV export
* Activity Log: 30 events across 6 domains (Users, Posts, Media, Plugins, Themes, Options)
* Notifications: Email, Slack, Discord, and custom webhook channels
* WP-CLI: 7 commands for full command-line management
* Dashboard Widget: security status overview on the WP Dashboard
* Multisite support with network activation

== Upgrade Notice ==

= 1.0.0 =
Initial release of LoginArmor.
