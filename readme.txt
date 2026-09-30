=== Login Armor ===
Contributors: wpformation
Donate link: https://wpformation.com
Tags: login security, hide login, brute force, limit login, activity log
Requires at least: 6.8
Tested up to: 7.1
Stable tag: 2.7.7
Requires PHP: 8.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Thirteen security modules + AI briefing: hide login, request firewall, brute force, 2FA, password policy, sessions, hardening, audit log. No upsells.

== Description ==

🇫🇷 **Fully translated into French. Interface et documentation intégralement disponibles en français.**

**Thirteen security modules. One lightweight plugin. No premium tier.**

Login Armor protects WordPress login, accounts and administration with thirteen independent modules. It is built for agencies, freelancers and site owners who want practical security, clear evidence and safe defaults without a remote dashboard, bundled telemetry or upsells.

= Why Login Armor =

* **Complete and free:** every module is included under the GPL.
* **Lightweight:** modules load only when needed and normal login checks add less than 2 ms on a typical setup.
* **Private by default:** data stays on your site. Optional external calls are disabled until you enable the related feature.
* **Ready for real sites:** multisite support, reverse-proxy controls, WP-CLI commands and production-safe defaults.

= Thirteen security modules =

1. **Hide Login:** replace `wp-login.php` with a private slug and return a 404 or redirect blocked visitors to a chosen URL.
2. **Brute Force Protection:** escalating lockouts, subnet blocking, trusted proxy headers and coverage for login, password recovery, registration, XML-RPC and REST users.
3. **Hardening:** sixteen controls for XML-RPC, pingbacks, file editing, version exposure, application passwords, author enumeration, reserved usernames, honeypots, new-admin alerts and forcing HTTPS.
4. **Two-Factor Authentication:** TOTP, email codes, backup codes, trusted devices, per-role enforcement, grace periods and recovery.
5. **Detection and Incidents:** group raw events into attack patterns with severity, timelines, source IPs, targeted users and one-click actions.
6. **Activity Log:** tamper-evident admin audit trail with filters, CSV export, retention controls and optional signed SIEM forwarding.
7. **Security Headers:** CSP, X-Frame-Options, Permissions-Policy, Referrer-Policy and X-Content-Type-Options for login and lockout pages, with optional site-wide baseline headers.
8. **Breach Check:** privacy-preserving Have I Been Pwned password checks and an optional XposedOrNot email check.
9. **Password Policy:** length and character rules, username exclusion, breached-password rejection and optional non-locking expiration reminders.
10. **Session Management:** idle timeout, maximum lifetime, optional single-device access and one-click revocation of other sessions.
11. **IP Geolocation:** cached country lookup for IPs shown in Incidents and Events, with private ranges excluded.
12. **Request Firewall:** optional, monitor-first filtering of malicious paths, query strings and HTTP methods, with administrator exclusions and IP/path allowlists.
13. **Bot Challenge:** an invisible proof-of-work the browser solves before the login form is accepted, an alternative to CAPTCHAs with no external service; monitor-first, then enforce.

= Additional tools =

Login Armor also includes guided onboarding, a 0-100 security score, conflict detection, email/Slack/Discord/webhook notifications, an optional weekly or monthly security digest, eight Tools > Site Health tests with a support panel, a dashboard widget and a complete WP-CLI suite. A safe mode constant in wp-config.php stands down every protection that could lock an administrator out, without changing a single setting.

The guided safe baseline turns on brute-force protection, attack detection, login-page security headers, the activity log, the seven safest hardening toggles, and the request firewall and bot challenge in monitor mode, where they record without blocking anything. Hide Login and two-factor stay off so you enable them deliberately. After seven days of monitoring, Login Armor reads your own traffic and tells you whether the firewall and the bot challenge can safely start blocking.

The optional AI Security Briefing uses your own WordPress AI connector to explain a thirty-day security snapshot or a single incident. It always starts with deterministic facts, works without AI and sends nothing until an administrator explicitly requests an analysis.

GPL forever. PHP 8.1+. WordPress 6.8+. Zero dependencies.

---

**Treize modules de sécurité. Une seule extension légère. Aucune version premium.**

Login Armor protège la connexion, les comptes et l'administration de WordPress grâce à treize modules indépendants. L'extension s'adresse aux agences, freelances et propriétaires de sites qui veulent une sécurité concrète, des preuves lisibles et des réglages sûrs, sans tableau de bord distant, télémétrie imposée ni upsell.

= Pourquoi Login Armor =

* **Complet et gratuit :** tous les modules sont inclus sous licence GPL.
* **Léger :** les modules se chargent uniquement lorsque nécessaire et les contrôles ajoutent moins de 2 ms sur une connexion normale.
* **Privé par défaut :** les données restent sur votre site. Les appels externes optionnels sont désactivés tant que vous n'activez pas la fonction concernée.
* **Prêt pour la production :** multisite, reverse proxies, commandes WP-CLI et réglages par défaut sécurisés.

= Treize modules de sécurité =

1. **Masquer la connexion :** remplace `wp-login.php` par un slug privé et renvoie une 404 ou redirige les visiteurs bloqués vers l'URL choisie.
2. **Protection contre la force brute :** verrouillages progressifs, blocage de sous-réseaux, proxies de confiance et protection de la connexion, récupération, inscription, XML-RPC et REST users.
3. **Renforcement :** quinze contrôles pour XML-RPC, les pingbacks, l'éditeur de fichiers, la version, les mots de passe applicatifs, l'énumération d'auteurs, les identifiants réservés, le pot de miel et les alertes nouvel administrateur.
4. **Authentification à deux facteurs :** TOTP, codes par e-mail, codes de secours, appareils de confiance, application par rôle, période de grâce et récupération.
5. **Détection et incidents :** regroupe les événements en scénarios d'attaque avec sévérité, chronologie, IP sources, comptes ciblés et actions immédiates.
6. **Journal d'activité :** piste d'audit admin infalsifiable avec filtres, export CSV, rétention et transfert SIEM signé optionnel.
7. **En-têtes de sécurité :** CSP, X-Frame-Options, Permissions-Policy, Referrer-Policy et X-Content-Type-Options pour les pages de connexion et de verrouillage, avec en-têtes de base optionnels sur tout le site.
8. **Détection de fuites :** vérification confidentielle des mots de passe via Have I Been Pwned et contrôle optionnel des e-mails via XposedOrNot.
9. **Politique de mot de passe :** longueur, classes de caractères, exclusion de l'identifiant, rejet des mots de passe compromis et rappels d'expiration non bloquants.
10. **Gestion des sessions :** délai d'inactivité, durée maximale, accès limité à un appareil et révocation des autres sessions.
11. **Géolocalisation IP :** pays des IP affichées dans Incidents et Événements, avec cache et exclusion des plages privées.
12. **Pare-feu de requêtes :** filtrage optionnel, d'abord en surveillance, des chemins, requêtes et méthodes HTTP malveillants, avec exclusion des administrateurs et listes d'autorisation IP/chemins.
13. **Défi anti-bot :** une preuve de calcul invisible résolue par le navigateur avant validation du formulaire de connexion, alternative aux CAPTCHA sans service externe ; d'abord en surveillance, puis en blocage.

= Outils complémentaires =

Login Armor inclut aussi un assistant de configuration, un score de sécurité de 0 à 100, la détection de conflits, les notifications par e-mail, Slack, Discord ou webhook, un widget de tableau de bord et une suite WP-CLI complète.

La base sûre guidée active la protection contre la force brute, la détection d'attaques, les en-têtes de sécurité de la page de connexion, le journal d'activité, les sept réglages de renforcement les plus sûrs, ainsi que le pare-feu de requêtes et le défi anti-bot en mode surveillance, où ils enregistrent sans rien bloquer. Hide Login et la double authentification restent désactivés pour que vous les activiez délibérément. Au bout de sept jours de surveillance, Login Armor lit votre trafic réel et vous dit si le pare-feu et le défi anti-bot peuvent passer au blocage sans risque.

Le briefing de sécurité IA optionnel utilise votre propre connecteur IA WordPress pour expliquer les trente derniers jours ou un incident précis. Il commence toujours par des faits déterministes, fonctionne sans IA et n'envoie rien tant qu'un administrateur ne demande pas explicitement une analyse.

= Conçu par =

Login Armor est conçu et maintenu par Fabrice Ducarme de [WPFormation](https://wpformation.com/login-armor/). Nous l'utilisons sur chaque site que nous livrons.

* [Présentation et fonctionnement de Login Armor](https://wpformation.com/login-armor/)
* [Guides de sécurité WordPress](https://wpformation.com/securite-wordpress/) sur WPFormation
* [Veille des vulnérabilités WordPress](https://wpformation.com/outils/veille-securite/) sur WPFormation

GPL pour toujours. PHP 8.1+. WordPress 6.8+. Zéro dépendance.

== Installation ==

1. Upload the `login-armor` directory to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to LoginArmor in the admin menu to configure

For multisite: Network Activate the plugin to apply it across all sites.

= Setting up Hide Login =

1. Go to LoginArmor > Settings > Hide Login section
2. Enter your desired login slug (e.g., `my-login`)
3. Save settings
4. **Bookmark your new login URL**: you will need it to access your admin

= Recovering access =

If you forget your custom login URL:

* Use the recovery email feature (configurable in settings)
* Connect to your database and delete the `login_armor_hide_slug` row from the `wp_options` table
* Use WP-CLI: `wp option delete login_armor_hide_slug`
* Run `wp login-armor rescue` from your server shell: it lists every way back in, and changes nothing until you add `--yes`
* Last resort, safe mode: add `define( 'LOGIN_ARMOR_SAFE_MODE', true );` to `wp-config.php`. `wp-login.php` is served again, two-factor is not required, the request firewall and the bot challenge only log, single-session enforcement pauses, and Force HTTPS enforces nothing. Your settings are untouched, brute-force lockouts stay active, and everything comes back the moment you delete the line.

If Force HTTPS was switched on by mistake and the site cannot answer over TLS:

* Use WP-CLI: `wp option patch update login_armor_hardening force_https false` (write `false` or `0`, nothing else: WordPress reads `off` and `no` as ON)
* Or, if you cannot reach a shell, stand it down without changing the setting: add `define( 'LOGIN_ARMOR_SAFE_MODE', true );` to `wp-config.php`. All four effects stop at once, the toggle keeps saying what you chose, and enforcement comes back on the first request after you delete the line.

= Turning Force HTTPS off: what changes =

If the proxy in front of your site starts reporting HTTPS from an address that is not in your Trusted proxy IPs, Force HTTPS **stands down entirely**: no redirect, no admin over SSL, no Secure cookies, nothing enforced at all, until you declare that proxy. That is deliberate. On a site whose proxy cannot be verified, each one of those three is a way to lock you out: the redirect loops, WordPress's own admin redirect loops, and the authentication cookie gets written under a name WordPress will not read back, so nobody can stay signed in. The plugin says so in the admin while it lasts, and everything comes back by itself on the first request after you declare the proxy.

That notice shows you the address it saw, and it is an observation, not an instruction. Any visitor can make it appear by sending one header, so never add an address to Trusted proxy IPs because it appeared there: ask your host or your CDN which address their terminator uses, and add only that one. An address on that list is believed when it tells Login Armor who your visitors are, which is what every lockout and ban depends on. If the notice says several different addresses have sent that header, that is forgery rather than a proxy you forgot to declare.

Switching Force HTTPS on or off changes whether WordPress reads your session from its secure cookie or its ordinary one, so you may be asked to sign in again right after the change. That is normal, and it is the same thing WordPress does on its own when you move your site address to https.

Turning the toggle off removes exactly what Login Armor added: its HTTP to HTTPS redirect, its call to `force_ssl_admin()`, the Secure flag it put on the two authentication cookies, and the fact that a request forwarded by one of your declared proxies counted as HTTPS for the length of that request. It changes nothing else.

Two things it cannot take back, because they were never a setting of this plugin. If your site sends a `Strict-Transport-Security` header, this option is what made that header effective behind a proxy, and every browser that already received it keeps the pin for the header's own duration, with the option on or off. And the redirect itself is sent with no-cache headers so that a CDN or a page cache does not keep serving it, but a cache that ignores those headers may still need to be purged. Your site address, your `.htaccess`, the `FORCE_SSL_ADMIN` constant in `wp-config.php` and any `Strict-Transport-Security` header stay exactly as they were. So if WordPress still sends the admin to https after you switch the toggle off, it is because the site address is already an `https://` one or because `FORCE_SSL_ADMIN` is defined in `wp-config.php`, and neither of those belongs to this plugin.

== Frequently Asked Questions ==

= Will it lock me out of my own site? =

Hide Login cannot: it always sends a one-time recovery URL to the admin email, so if you lose the slug, check your inbox. The plugin also honors `wp-cli` so you can reset any of it from SSH, and `wp login-armor rescue` prints every way back in without changing anything.

One option can, and it says so on its own row: Force HTTPS. It is off by default, it is never switched on by the safe baseline, and the plugin refuses to switch it on from a connection that is not already HTTPS. It also stands down by itself, and tells you so in the admin, if the proxy in front of your site starts reporting HTTPS from an address you have not listed in Trusted proxy IPs, which is what happens when a CDN or a load balancer changes address. If you still end up locked out, one command puts it back: `wp option patch update login_armor_hardening force_https false`.

If you cannot reach a shell either, there is a break-glass switch: add `define( 'LOGIN_ARMOR_SAFE_MODE', true );` to `wp-config.php`. `wp-login.php` answers again, the second factor is not demanded, the request firewall and the bot challenge drop back to logging only, and Force HTTPS stops enforcing all four of its effects, without any setting being rewritten. It is a constant and not an option, so it cannot be flipped from the database, and it is read once, while the plugin file loads: only code that runs before that can arm it, which means `wp-config.php`, a must-use plugin, or a plugin that loads earlier. A theme, or anything running on a WordPress hook, cannot, because by then the answer is already fixed. Brute-force lockouts are deliberately left running: clear your own address from the admin notice, or with `wp login-armor rescue --ip=<your ip> --yes`. Delete the line to restore full protection.

= Does it slow my site down? =

No. Everything is lazy-loaded and indexed. On a normal login flow the extra SQL cost is under 2 ms.

= Is it compatible with Cloudflare / reverse proxies? =

Yes. Choose the proxy header in Settings and list the exact IP addresses or CIDR ranges of the proxies that are allowed to supply it. Forwarding headers are ignored when the immediate network peer is not explicitly trusted.

= Does it work with multisite? =

Yes, subdomain and subfolder. Each site has its own modules, logs, and thresholds.

= Can I use LoginArmor alongside Wordfence / iThemes Security / Solid Security? =

Yes, but disable overlapping modules on one side to avoid double lockouts.

= Where is the data stored? =

Three custom tables in your own database: events, incidents, activity. Nothing leaves your server.

= How do I copy my configuration to another site? =

Settings > Export downloads every setting as a JSON file (webhook URLs only if you tick the box; the SIEM signing secret and users' two-factor enrolments never leave the site). On the other site, Settings > Import shows you every change first and applies nothing until you confirm. From the command line: `wp login-armor settings export --file=model.json`, then `wp login-armor settings import model.json --dry-run` and `--yes`. One invalid value refuses the whole file, and a firewall or bot challenge switched on by import always starts in monitor mode.

= What are the .htaccess.login-armor.bak and .htaccess.login-armor.lock files? =

They sit next to a `.htaccess` file that Login Armor writes into, in `wp-content/uploads` or at the root of the site. The `.bak` file is your restore point: a copy of the file as it was, taken once before the very first change and never overwritten afterwards. The `.lock` file is empty; it exists only to stop two requests writing the same file at the same moment. Both names start with `.ht`, so a web server configured for WordPress never serves them to a visitor. Both are deliberately left in place when you uninstall the plugin: a backup that disappears with the plugin is not a backup.

= Is there a pro version? =

Not currently. LoginArmor is fully free and open source. GPL forever.

= Where can I report bugs or request features? =

Support forum: [wordpress.org/support/plugin/login-armor/](https://wordpress.org/support/plugin/login-armor/).

== Screenshots ==

1. Quick tour of all eight modules - Hide Login, Hardening, 2FA setup with QR code, Incidents drill-down, Activity Log, Events, and Overview dashboard.
2. Overview dashboard - health cards, security pulse, live event tail, threat banner that surfaces active attacks.
3. Incidents - real-time pattern detection grouped by attack class with severity and one-click resolution.
4. Incident drill-down - full timeline, user-agent fingerprint, suggested actions, escalation flag.
5. Events - complete login attempts log with filters and CSV export.
6. Activity Log - admin action audit trail across seven domains, filterable and exportable.
7. Settings - modular configuration with live security score and a sticky save bar.
8. Hide Login pre-activation modal - pick or generate the secret URL and email it to yourself before flipping the switch.
9. Hardening - thirteen one-click toggles grouped by surface reduction, credential hardening, and request filtering.
10. Two-factor authentication setup - QR code for any authenticator app, copy-paste fallback, and live verification.
11. Breach Check - fully transparent k-anonymity lookups, separate password and email toggles, opt-in email check disabled by default.

== External Services ==

Login Armor has no telemetry and requires no Login Armor account. The following services are contacted only when WordPress itself or an administrator enables the related feature.

= WordPress AI connector (optional) =

The AI Security Briefing sends a security prompt through the administrator's own WordPress AI connector only after they click an analysis button. Minimised mode sends counts, categories, severities and role buckets without clear IP addresses or usernames. Explicit deep mode also sends IP addresses and event details. Login Armor stores no provider API key. The selected AI provider's terms and privacy policy apply.

= Slack, Discord or custom webhook (optional) =

When an administrator enables an incident notification channel, Login Armor sends the incident type, severity, IP address, target username, event count and site URL to the configured endpoint. The separate signed Activity Log forwarding option sends the event, object, user ID/login/role, IP address, description, integrity hashes, site URL and plugin version to the administrator's SIEM or custom webhook.

* **Slack:** [Terms](https://slack.com/terms-of-service) | [Privacy](https://slack.com/privacy-policy)
* **Discord:** [Terms](https://discord.com/terms) | [Privacy](https://discord.com/privacy)
* **Custom webhook:** terms and privacy are controlled by the administrator's chosen endpoint.

= Gravatar =

The Activity Log uses WordPress core's `get_avatar()`. If avatars are enabled in WordPress, a hashed email address may be sent to Gravatar to retrieve the image.

* **Gravatar:** [Terms](https://automattic.com/tos/) | [Privacy](https://automattic.com/privacy/)

= Have I Been Pwned (optional) =

Breach Check and the optional compromised-password policy send only the first 5 characters of a password's SHA-1 hash to the Pwned Passwords API. The password and full hash never leave the site. Checks fail soft if the service is unavailable. Public registration and password-reset validation do not call the service; authenticated checks remain active.

* **Have I Been Pwned:** [Privacy](https://haveibeenpwned.com/Privacy) | [Acceptable Use](https://haveibeenpwned.com/AcceptableUse)

= XposedOrNot (optional) =

The separate Email check, disabled by default, sends the user's email address and a plugin-identifying User-Agent to XposedOrNot when a user is created or changes email.

* **XposedOrNot:** [Service](https://xposedornot.com/) | [Privacy](https://xposedornot.com/privacy.html)

= ipwho.is (optional) =

IP Geolocation sends public IP addresses recorded in the login log or in an incident to ipwho.is, in a background task: at most 20 addresses every five minutes, and no request is made while an admin page is being rendered. There is no request at all for five minutes after an API failure, and the free tier of the API allows 1000 requests a day per site, after which it asks for a pause that the plugin honours. Results are cached for 30 days, and so is an answer that carries no country. Private and reserved ranges are never sent, and developers can replace the lookup through the `login_armor_geoip_lookup` filter. The compromise: the background task is a WordPress scheduled event, so on a site where WP-Cron is disabled and no system cron calls wp-cron.php, the country badges stay empty.

* **ipwho.is:** [Service](https://ipwho.is/) | [Documentation](https://ipwhois.io/documentation)

== Changelog ==

The three most recent releases are summarised here, because wordpress.org shows at most 5000 characters and silently truncates the rest. The complete history, with the reasoning behind each fix, is in CHANGELOG.md in the plugin's repository.

= 2.7.7 =
After 2.7.6, every screen was measured again, down to each line of text: a box that clips what is too wide for it hides the defect from a test that only asks whether the page scrolls sideways. Stylesheets only, no setting and no behaviour changes.

* Fixed - Events and Activity: the two log tables now follow their own width instead of the window's. On a phone the Events table cut off everything after the address, the account included. From 1101 to 1220 pixels of window the account, the browser and the age were printed over one another and the headings stood over the wrong columns. The Activity table lost its address column on most widths between 783 and 1220 pixels. Both now go down to fewer columns, then to one block per entry, and hide nothing a wide screen shows. The timeline of an incident gets the same treatment.
* Fixed - A long account name (an e-mail address), file name or IPv6 address now wraps inside its cell instead of running over the next one. In the Activity table that happened at every window width.
* Fixed - Incidents, Events, Activity: the guide panel no longer stays behind while the sponsored block slides over it; it scrolls with the page. The sponsored "Crash-Test" card no longer cuts its own text.
* Fixed - Firewall: the "Recent blocks" list printed stray indentation and blank lines between its entries, at every width.
* Fixed - Activity: the sentence of the log integrity bar now wraps; between 601 and 783 pixels its ellipsis hid when the log was last verified.
* Fixed - Keyboard: a switch reached with Tab is now brought fully clear of the save bar.
* Fixed - On a phone: the Overview status card, the facts panel, the Settings score card and the breach list no longer cut their text; a module's name in Settings is no longer squeezed beside its button (48 pixels wide at 320); the incident detail, the import preview, the Hide Login activation dialog and the guided start no longer scroll sideways; the dashboard box no longer truncates "Last event".

= 2.7.6 =
A user reported that the Settings tab could not be scrolled to its end. Measuring that report in a real browser found the same family of defect in several other places: something fixed to the window sitting on the page. Stylesheet only, nothing else changes.

* Fixed - The end of the Settings tab no longer stays under the "Unsaved changes" bar. The bar is fixed to the bottom of the window and 72 pixels high; the page only left it 60. With the bar up, the last 12 pixels could never be scrolled into view, and because the bar is translucent it looked as if the page went on. It only showed with panels open: folded, the page fits the window.
* Fixed - That bar now starts where the WordPress menu ends, at every width. It only knew the menu folded by hand. Under 960 pixels, where WordPress folds the menu itself, it kept a 160-pixel offset, and on a phone its label and buttons spilled out of it.
* Fixed - A notification raised while the bar is up no longer lands on it.
* Fixed - Keyboard: a field reached with Tab is no longer scrolled under the save bar (15 controls out of 80 were), nor under the top bar with Shift+Tab (13 out of 80). A link to a module no longer leaves its row hidden behind the top bar.
* Fixed - On a phone, none of the five tabs scrolls sideways any more: one grid column could not shrink below its content, which made the Settings column 630 pixels wide in a 390-pixel window. Under 720 pixels the live events of the Overview sat one column to the left of their headings. At 600 pixels and under, the top bar no longer hangs 46 pixels below the top of the window.

= 2.7.5 =
Removes the dashed segment 2.7.3 added to the activity chart, along with the mistaken reasoning behind it.

* Fixed - The activity chart no longer breaks off near its right-hand edge. 2.7.3 drew the final segment dashed and detached, on the belief that the last bucket was the clock hour in progress and therefore incomplete. That belief was wrong: the chart groups events into rolling sixty-minute windows counted back from the present moment, so every bucket is a whole hour, the last one included. There was nothing to mark, and marking it produced a gap and a floating stub with no legend anywhere to explain either. Readers took it for missing data, which is exactly what it looked like. The curve is now one continuous line across all twenty-four points, and the shaded area is derived from that same line so the two can never disagree again.

== Upgrade Notice ==

= 2.7.7 =
Fixes text cut off or printed over its neighbour in the Events and Activity tables (on phones and in windows around 1100 to 1220 pixels), the guide panel hidden behind the sponsored block, and several cards cut on phones. Stylesheets only.

= 2.7.6 =
Fixes the end of the Settings tab staying hidden under the "Unsaved changes" bar, that bar's placement on narrow windows, keyboard focus landing under the bars, and sideways scrolling on phones. Stylesheet only.

= 2.7.5 =
Removes the dashed break near the right-hand edge of the activity chart. It was added in 2.7.3 to flag a partial final hour that does not in fact exist, and it read as a gap in the data. The curve is one continuous line again.

= 2.7.4 =
Fixes two things: the activity chart on the Overview showed what looked like a gap in the data while it loaded, and the Activity Log's nightly purge was never re-scheduled if it went missing, so a site could stop deleting old rows for good.

= 2.7.3 =
Fixes a false TAMPERED alarm on the Activity Log: the nightly retention purge broke the integrity chain it was verified against, on every site that kept the module on longer than its retention window. Also corrects the activity chart, which was stretched 1.63 times too tall.

= 2.7.2 =
Fixes three defects an independent review of 2.7.1 found. An AI analysis could be generated, billed and then silently lost on a site with an incomplete table; a malformed bulk request could resolve every incident; and the test guarding that endpoint's access check proved nothing.

= 2.7.1 =
First release to carry the 2.7.0 work. Fixes fourteen defects, three of them serious: an export could call a module off while it was running, a cache could freeze your login decoys so a changed setting did nothing, and saving a hardening rule could report success while the file went unwritten.

= 2.7.0 =
New safe mode: one line in wp-config.php gets you back in when a setting locks you out. Plus a scheduled security digest, eight Site Health tests, a search box in Settings and a Force HTTPS control. Two fixes reach every site: password reset links on apex+www, and a hardening toggle read as ON.

= 2.6.1 =
Reliability release. Your rules in the uploads .htaccess are preserved instead of erased. On multisite, every site is set up and gets its scheduled tasks. Two alerts in the same second no longer cancel one another; critical alerts keep a reserve. Country lookups moved off the admin screen.

= 2.6.0 =
Export your settings as JSON and replay them on your other sites, from the Settings tab or with wp login-armor settings import. Two-factor entries in authenticator apps now carry the site domain, so a long list stays searchable.

= 2.5.3 =
Fixes the "trust this device" checkbox, which could not be ticked because the code field submitted itself on the sixth digit. Incident timelines now show every event that raised the incident, instead of the last ten minutes only.

= 2.5.2 =
Fixes password reset links failing with "this key is no longer valid" when Hide Login is enabled and usernames are e-mail addresses. Recommended for every site using Hide Login.

= 2.5.1 =
Compatibility release. The firewall no longer blocks the requests your site makes to itself, which could break plugins such as SEOPress. Restrict REST API now has an exceptions field, so a plugin needing public REST access no longer requires custom PHP.

= 2.5.0 =
New optional Bot Challenge module: an invisible proof-of-work on the login form, a CAPTCHA alternative with no external service. Off by default; enabling starts in monitor mode. Existing sites unchanged.

= 2.4.8 =
Security follow-up: prevents a misconfigured trusted proxy from becoming a shared lockout identity and completes reliable webhook delivery for audit rows retained under contention.

= 2.4.7 =
Security update: closes proxy-header rate-limit bypass, unauthenticated 2FA recovery email amplification, and unauthenticated HIBP request amplification. Recommended for all installations.

= 2.4.6 =
Fixes the Hide Login custom redirect and restores FSE block styles on protected 404 responses.

= 2.4.5 =
The plugin's own blocks (2FA lockout, honeypot, reserved username) no longer count as failed passwords, so a legitimate user is not locked out while using the correct one. Failed logins now show their real reason. Also fixes the incidents table failing to create on MariaDB 11.7+/MySQL 9.

= 2.4.4 =
Hardening: accurate dashboard threat level, canonical wp_login cycle after 2FA, atomic lockout escalation, SSRF validation before every webhook delivery, and CSV formula-injection neutralisation. Recommended for all installations.

= 2.4.3 =
Security: mandatory 2FA is enforced after grace expiry, with an administrator recovery path. Also blocks TOTP replay, tightens webhook SSRF validation, and neutralises attacker input before AI incident analysis. Recommended for all installations.

= 2.4.2 =
Coherence release: cleaner deactivation and uninstall, a confirmation before disabling Two-Factor, faster brute-force lookups, and a heads-up when a front-end login plugin (e.g. Ultimate Member) is active. No behaviour change on standard installs. Recommended for all.

= 2.4.1 =
Fixes a "critical error" during password recovery when another plugin re-fires a WordPress hook with an off-contract argument type. Strict parameter hints relaxed, with internal guards, on every core-hook callback plugin-wide. Neutral on standard calls. Recommended for all installs.

= 2.4.0 =
New: an optional Request Firewall (8G-inspired PHP filter) that blocks malicious requests - off by default, starts in monitor mode (logs without blocking), admins never filtered. Plus a first-run onboarding wizard with a one-click safe baseline. All opt-in; existing sites unchanged.

= 2.3.0 =
Account-security release: Password Policy (length/complexity + reject breached passwords via privacy-preserving HIBP), Session Management (idle timeout, max lifetime, single session), and opt-in IP Geolocation. All off by default; nothing changes until you enable it.

= 2.2.0 =
New: the AI Security Briefing turns your last 30 days of activity into a plain-language verdict, an IP picture and prioritised actions, on top of a deterministic facts snapshot. Built on the WordPress 7 native AI Client - uses your own connector, no API key stored, runs on click.

= 2.1.26 =
Fixes email/backup 2FA bouncing to "session expired" on browsers that don't return the verification cookie on submit (some Chrome setups; Firefox worked). The form now also carries the session token, so login works regardless. Recommended if Email 2FA is enabled. Security unchanged.

= 2.1.25 =
Fixes email/backup two-factor verification being rejected ("session expired") in some browsers, notably Chrome, while Firefox worked. The form is now uncached and authenticated by the signed same-site cookie. Recommended if Email 2FA is enabled.

= 2.1.24 =
Fixes a fatal error (HTTP 500 / "network error") during authenticator-app (TOTP) setup on hosts whose wp-config.php does not define AUTH_KEY, such as some Infomaniak installs. Recommended if Two-Factor is enabled. Existing setups are unaffected.

= 2.1.23 =
Fixes the two-factor login screen: the "use a different method" links now work (and email a fresh code when switching to Email), expired/locked sessions explain themselves, and the authenticator-setup button reports errors. Recommended for 2FA users.

= 2.1.22 =
Fixes a Security Score that under-counted active modules: Brute Force and Detection (on by default) are now scored correctly, so the header, the score number and the module list agree. Display and scoring only: recommended for all installs.

= 2.1.21 =
Cosmetic patch: cleaner user-agent labels in the Events table: Jetpack/WordPress.com clients are recognised, and long agents are trimmed at a word boundary with an ellipsis instead of a chopped-off string with a dangling parenthesis.

= 2.1.20 =
Migration-friendly integrity: a security-key change now shows an amber "Keys changed" advisory with one-click chain re-baseline instead of a false "TAMPERED" alarm. Adds an XML-RPC blind-spot warning when Hide Login is on but XML-RPC stays open. Completes the French translation.

= 2.1.19 =
Clearer attack-type labels + descriptions on incidents, French translation of the visible admin tabs, translatable toast notifications, and a fix for the Activity Log integrity badge staying "UNVERIFIED" after a successful verify. Recommended for all installs.

= 2.1.18 =
Patch. Fixes "Select all" / bulk actions when incidents are all resolved (checkboxes now on every card) and only labels the attack vector for XML-RPC/REST (no more misleading "via login form"). Recommended for 2.1.17 users.

= 2.1.17 =
Feature release. Incidents now show the attack vector (XML-RPC / REST / login form), so you can spot which attempts bypass your hidden login URL, plus bulk mark-resolved/ignore. Adds a vector column to the incidents table (auto migration). Recommended for all installs.

= 2.1.16 =
Bug fix release from an external audit. Fixes plain-permalinks compat (Hide Login URL, REST API allowlist), restores activity-log coverage for 2FA, frontend registration and password reset, and extends Honeypot to WooCommerce + frontend login forms. Recommended for all installs.

= 2.1.15 =
Fixes a fatal TypeError when third-party plugins (e.g. WP Fastest Cache) call WordPress URL builders with off-contract argument types. Strict parameter hints relaxed on seven callbacks; return types unchanged. Neutral on canonical WP calls.

= 2.1.14 =
Bug fix. The prevent_author_enum hardening toggle no longer blocks the legitimate ?author=N filter in wp-admin Posts/Pages lists ("All / Mine / <author>" links). Public enumeration block unchanged. Three-line fix.

= 2.1.13 =
Bug fix. Silent 2FA failure on installs with permalink_structure without trailing slash (e.g. /%postname%): the verify cookie path mismatched the request path after handle_loaded's normalisation. Fixed cookie path to omit trailing slash. Neutral on trailing-slash installs.

= 2.1.12 =
Bug fix. Hide Login rendered without CSS when both apex and www routed to the same WP (shared hosting). Two fixes: canonical-host 301 in Hide Login + host-aware CSP in Login Page Security Headers. Neutral on single-host installs. New filter login_armor_canonical_host_redirect for opt-out.

= 2.1.11 =
Bug fix for multisite + domain mapping: the Hide Login URL is now host-aware (picks home_url or site_url from HTTP_HOST), fixing a 2.1.9 regression where mapped subsites redirected to /wp-admin/ (404). Standard and headless installs keep working.

= 2.1.10 =
Cosmetic fix. The 404 page served when an anonymous visitor hits `/wp-admin/` with Hide Login enabled now renders as a proper WordPress 404 (body class `error404`, SEO `noindex` meta, theme 404 template) instead of a half-bootstrapped page. No security or functional change.

= 2.1.9 =
Bug fix. Hide Login now builds the rewritten login URL from `site_url()` (matching `wp_login_url()` in WP core) instead of `home_url()`. Fixes silent breakage on multisite headless, WordPress in subdirectory, and reverse-proxy installs. Neutral on standard installs.

= 2.1.8 =
Hygiene release after a full 2.1.7 audit. Three LOW fixes: the webhook stats query no longer warns on fresh installs, the lockout_window option is cleaned on uninstall, and five missing French translations were added. No end-user-visible change.

= 2.1.7 =
Preventive: hardens the Email 2FA enrollment flow. Failed `wp_mail()` no longer leaves a half-committed 2FA state, and a new pre-activation modal forces a real test email + a safety-net check before the user can lock themselves out. Recommended for every install where Email-based 2FA is enabled.

= 2.1.6 =
Preventive release. Eliminates a latent V2.1.3-style fatal risk in the TwoFactor module. Finishes the uninstall.php cleanup (zero residual data). Surfaces Activity Log integrity coverage scope in admin UI. No new features, no DB migration.

= 2.1.4 =
Critical hotfix: 2.1.3 fatal-errored on every fresh install (Class "LoginArmor\ActivityLog\ActivityLog" not found). Sites with Activity Log already enabled were unaffected. Recommended for every install, urgent for new installs.

= 2.1.3 =
Critical hotfix: Hardening "Hide WP version" was stripping cache-buster from our own assets, so updates past 2.1.0 were invisible behind hosting CDNs (LiteSpeed LSADC, Cloudflare). Recommended for every install.

= 2.1.2 =
Critical hotfix: the Settings tab fatal-errored on every fresh install that had not yet enabled the Activity Log module (Class WebhookDispatcher not found). Recommended for every install.

= 2.1.1 =
Activity Log integrity: every row is HMAC-signed and chained, detects any tampering. Optional signed webhook forwarding (SIEM / Slack / Datadog / any HTTPS). New WP-CLI verify-chain. Bundles 6 hardening fixes. Migration automatic. Recommended for every install.

= 2.1.0 =
Security: 2FA pending token moved from URL query string to a signed HttpOnly + SameSite=Strict cookie. Closes URL-leak (browser history / Referer / access logs) and DB-leak (clear token no longer in wp_options). Recommended for every install with 2FA enabled.

= 2.0.5 =
Security audit pass: REST author-enum scope, optional HSTS, IPv6 subnet fix, 0.0.0.0 placeholder DoS skip, .htaccess admin-rules preservation. No regression. Recommended.

= 2.0.4 =
Real fix for the lockout 429 page on hosts with a public page cache (LiteSpeed Cache, WP Rocket, Cloudflare). Recommended after the 2.0.1-2.0.3 sequence.

= 2.0.3 =
Hotfix: HTTP/2 stream termination on LiteSpeed/LSAPI for the branded lockout page. Recommended.

= 2.0.2 =
Critical fix: 429 branded lockout page now reaches the browser. Recommended.

= 2.0.1 =
Branded 429 lockout page on the triggering attempt + Reset Stats UI + correct WP.org banner/icon. Recommended.

= 2.0.0 =
First WordPress.org release of the V2 line. Eight independent security modules. Recommended.
