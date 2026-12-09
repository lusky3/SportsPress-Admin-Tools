=== SportsPress Admin Tools ===
Contributors: lusky3
Tags: sportspress, automation, sports
Requires at least: 5.0
Tested up to: 6.8
Requires PHP: 8.1
Stable tag: 1.3.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Extended tools for SportsPress

== Description ==

SportsPress Admin Tools is the parent framework plugin for a suite of SportsPress extensions. It provides a centralized settings interface, shared database utilities, and a plugin manager that coordinates child plugins.

**Child Plugins (installed separately):**

* **Player Registration** — Automatically create player records from WooCommerce orders.
* **e-Transfer Automation** — Webhook-based Interac e-Transfer payment matching.
* **Player Tools** — Email sync, captain selection, profile pictures, skill levels, batch roster upload.
* **Events Manager** — Bulk event import, auto-calendars, season rollover, dynamic standings.
* **Schedule Generator** — Multi-division round-robin schedule generation with constraints.
* **League Manager** — Task-oriented admin dashboard for non-technical league managers.
* **Score Sheets** — Read hand-filled score sheets into SportsPress events.
* **Player App** — Installable player and game-night app ("My ARL").
* **FreeScout Bridge** — Signed REST API and event outbox for a FreeScout helpdesk.

Each child plugin registers with this parent and loads only when its module is enabled in Settings → SportsPress Admin Tools.

== Installation ==

1. Upload the plugin files to `/wp-content/plugins/sportspress-admin-tools/`
2. Activate the plugin through the 'Plugins' screen in WordPress

== Changelog ==

= 1.3.1 =
* Documentation: README and readme corrected against the current code (the child-plugin list now includes Score Sheets, Player App and FreeScout Bridge).

= 1.3.0 =
* Change: the FreeScout bridge moved into its own plugin, SportsPress FreeScout Bridge. Install and activate it BEFORE updating to this version: it stays dormant until then, so the bridge keeps working with no gap. The REST routes, options, outbox table, cron jobs and filters are unchanged; nothing needs to be reconfigured.
* Change: the FreeScout settings moved from the General tab to a FreeScout Bridge tab provided by that plugin.
* Change: uninstalling no longer removes the FreeScout secret, outbox table and cron jobs; the new plugin's uninstall does.
* Change: any child plugin's "remove data" uninstall now works whichever order the plugins are uninstalled in: this plugin keeps the opt-in while another installed plugin still requires it.
* Change: on a site without the FreeScout Bridge plugin, the old FreeScout cron entries are cleared on the next admin or cron request.

= 1.2.1 =
* Change: the Health dashboard lists the Player App among the child plugins.

= 1.2.0 =
* New: FreeScout bridge. A signed REST API (`spat/v1/freescout`) lets the FreeScout "ARL League" module show a customer's league details on a helpdesk ticket and act on them. Every action is previewed before it runs, runs as the agent's own WordPress account with that account's permissions, and is safe to retry.
* New: league events (payments, registrations, waitlist offers) are sent to FreeScout in the background, retried for about 14 hours if FreeScout is down, and rescued hourly if a send is lost. Old sent and failed rows are purged after 30 and 90 days.
* New: SPAT settings → FreeScout: shared secret, events URL and a "Send events" switch.
* Change: the privacy data exporter and eraser match a customer's email regardless of letter case.
* Uninstall with "remove data" also deletes the FreeScout secret and its temporary data. Deactivating the plugin stops the FreeScout background jobs.

= 1.1.3 =
* Add: placeholder plugin icons for all eight plugins. The updater now returns them for the Plugins and Updates screens, served from the installed copy, so the generic placeholder icon is gone.

= 1.1.2 =
* Fix: the admin bar link sat in the toolbar's left-hand group (with the WordPress logo and site name), which on a front-end page with few other toolbar items still reads as "stuck in the far left corner" even after the 1.1.1 fix. It now sits in the right-hand group instead (the same one "Howdy, {user}" and the search icon live in), clearly separated from the logo by the toolbar's empty middle. Also added a hockey stick-and-puck glyph in front of the "Admin Tools" label.

= 1.1.1 =
* Fix: the admin bar link no longer pushes the WordPress logo/home link over. It registered on the same hook priority WordPress uses for its own default toolbar items but ran first, inserting itself ahead of them; it now runs after all of them, appearing to their right (matching where the League Manager plugin's admin bar link already sits).

= 1.1.0 =
* New: an opt-in "Admin Bar Link" setting adds a link to this settings page in the WordPress admin bar (the top toolbar), visible on the front-end as well as admin screens. Off by default.

= 1.0.5 =
* New: these plugins now update themselves. WordPress shows an update on the Plugins screen when a release adds one, with the usual "View details" and one-click install, sourced from the project's GitHub releases rather than the plugin directory.
* Fix e-transfer log table creation on stock MySQL — `longtext DEFAULT ''` is rejected there, so the table was never created (MariaDB accepted it). Schema version bumped so affected installs re-run the migration.
* Schema verifier now checks all four tables, so a failed CREATE is no longer stamped as a successful migration.
* System Status: a child registering several modules against one plugin file no longer overwrites its own row.
* GDPR eraser deletes registration-log entries per batch, before the meta that makes them discoverable is removed.
* Schema migration and backfills no longer run on front-end/REST requests, and the dbDelta pass is lock-guarded.
* Saving settings from a child tab returns to that tab instead of "General".
* Correct timezone on "Last Webhook Received"; log failed notification emails; uninstall now clears logger throttle and migration transients.

= 1.0.4 =
* Database schema updates: links_to_order column and supporting indexes on registration logs, unique key on temp data.
* Hardened settings UI accessibility (ARIA tab roles, labelled module toggles, visible unsaved-changes indicator).

= 1.0.0 =
* Initial release