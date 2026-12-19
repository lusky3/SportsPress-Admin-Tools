# Changelog

## [Unreleased]

## [1.14.0] - 2026-12-17

### Added
- **[player-registration]** Late-registration pricing can now count down from a game-night calendar you enter (first night, last night, skipped holiday weeks) under a new "Late Registration Pricing" tab, so the price drops before the SportsPress schedule is uploaded; the real schedule takes over once it reaches the last game night.

## [1.13.0] - 2026-12-09

### Fixed
- **[league-manager]** Players with no season team in SportsPress (it stores -1 for them) showed no team on the Leaders boards; they now show the team they played for. SportsPress's league-0 placeholder row (a flag, not a team) is ignored too. Penalty Watch and discipline notices now show that team too, and copy its captain.

### Changed
- **[docs]** Plugin READMEs, readme.txt files and design docs corrected against the current code; patch releases for admin-tools (1.3.1), etransfer-automation (1.2.1), events-manager (1.1.6), player-registration (1.4.1), player-tools (1.6.2), schedule-generator (1.3.12) and score-sheets (1.0.2) carry only these documentation fixes.

### Added
- **[league-manager]** Leaders page: a Points Per Game board (points divided by games played, two decimals). A player needs at least half as many games as a typical player on that board (the median) to qualify, worked out separately overall and per division, and the minimum is shown under the board.
- **[league-manager]** Leaders page: an Average Team Age card, one row per team (oldest first) plus a league row (its average only counts teams whose average is shown), with how many players' ages are known. Age is taken in the week of the season's first game from the date of birth given at registration (the player's linked account or that account's orders) or, failing that, the birthday on the player's SportsPress record; players with neither, or an implausible one, are not counted. A team with fewer than 5 known ages shows a dash. It uses regular-season players only and is not affected by the Range or playoff filters.

## [1.12.0] - 2026-11-08

### Release notes
- **[admin-tools, freescout-bridge]** The FreeScout bridge moves to a new plugin, `sportspress-freescout-bridge` (1.0.0), and admin-tools goes to 1.3.0. On production, install the new plugin BEFORE updating admin-tools: `wp plugin install <freescout-bridge zip URL> --activate`. While admin-tools is older than 1.3.0 the new plugin stays dormant (it only shows a notice), so the bridge keeps working with no gap; it takes over when admin-tools is updated. Nothing needs to be migrated or reconfigured: the options, outbox table, cron hooks, REST routes and filters are unchanged. Updating admin-tools first would switch the bridge off until the new plugin is activated.

### Changed
- **[freescout-bridge]** With verbose logging off, the bridge's error logs no longer include exception text or other detail (event ids, types, remote responses, database errors): the message is a fixed description and the detail is passed as log context, which SPAT's logger writes only when verbose logging is on.
- **[admin-tools]** Uninstalling admin-tools keeps the `spat_remove_data_on_uninstall` option while another installed plugin still declares `Requires Plugins: sportspress-admin-tools`, so any child plugin's "remove data" uninstall now works whichever order the plugins are uninstalled in.
- **[admin-tools]** The FreeScout bridge is no longer part of admin-tools (1.3.0): its REST routes, event outbox and cron jobs now come from `sportspress-freescout-bridge`, with the same options, table, hooks and routes. The FreeScout settings moved from a section of the General tab to a FreeScout Bridge tab (same fields, same saved values). Uninstalling admin-tools no longer removes the FreeScout secret, outbox table or cron events; the new plugin's uninstall does. The Health dashboard lists the new plugin.

### Added
- **[freescout-bridge]** New child plugin `sportspress-freescout-bridge` (`SPFB_`, module id `freescout_bridge`, 1.0.0), the FreeScout bridge moved out of admin-tools: the signed `spat/v1/freescout` API, the event outbox, and a settings tab. Activating it switches its module on. It stays dormant, with an admin notice, while admin-tools is older than 1.3.0, so it can be installed first. It is wired into the plugin-check workflow, the live-env installer and the activation smoke test.

## [1.11.0] - 2026-11-07

### Fixed
- **[player-tools]** A team's captain is lost every season: the captain lives on the season's player list and nothing copied it to the next one (season rollover creates the list empty; the batch list creator, the League Manager roster tools and SportsPress fill it). `SPT_Captain_Carryover` now copies it when last season's captain is added to a list with no captain, once per list (`_spt_captain_carried`); a captain set or cleared by hand, in the Captain Selection box or through `/rosters/set-captain`, is final. Saving a list without touching the Captain Selection box no longer clears the captain.
- **[player-tools]** The captain "C" badge was added through `sportspress_list_player_name`, which SportsPress Pro 2.7.31 does not fire (it builds the name cell with `get_the_title()`), so no list showed it. It is now also added through `sportspress_player_list_data`, which the core player list template does filter. A theme that prints its own roster (and strips tags from the name, as Blueline does) can ask for the badge with the new `spt_roster_captain_indicator` filter. The original hook is kept, and a name never gets the badge twice.

### Changed
- **[admin-tools]** The Health dashboard lists the Player App among the child plugins (added with the Player App, now released as admin-tools 1.2.1).

## [1.10.0] - 2026-10-29

### Fixed
- **[player-registration]** A name match is a candidate, not an identity: two different people with the same name could have one's order attached to the other's record, which then took on the wrong email and user link. A name-only match is now checked against the record's linked user (sp_user; post_author is not treated as identity), its stored email and the orders already linked to it (`wp_spat_registration_logs`). A contradiction is the terminal `player_found_by_name_identity_conflict` (nothing written, order left open for re-run). A match with nothing to confirm or contradict still registers, but is logged as `player_found_by_name_unverified` / `player_found_by_normalized_name_unverified`. Guests are judged by billing email.
- **[player-registration]** Registration never overwrites identity data: a stored `spt_email` is only filled in when empty, and `link_user_to_player()` refuses a player that already belongs to another account (logged as `user_link_refused_identity_conflict`).

### Added
- **[player-registration]** `wp spr audit-name-matches`: a read-only report that re-checks every logged `player_found_by_name` / `player_found_by_normalized_name` match against the current identity policy and lists those whose order contradicts the record's linked user, stored email or other linked orders (`[<player-id>...]` to narrow it, `--format=table|csv|json`).

## [1.9.0] - 2026-10-28

### Fixed
- **[league-manager]** The Waitlist page showed only the first 50 entries. It is now paged (Previous / Next with a "Showing x-y of N" count), and a filter change returns to page one. The Pager is now a shared dashboard component (Payments uses it too).
- **[player-registration]** A waitlist product is never a registration item: it sits in the Registration category, so a completed waitlist order would have registered the person as a player.

### Changed
- **[league-manager]** The order that puts someone on the waitlist is completed automatically once their entry is recorded (no customer email). Only orders made up entirely of waitlist products with a recorded entry are touched. Disable with the `splm_waitlist_auto_complete_orders` filter.
- **[admin-tools]** The FreeScout `customer` lookup takes every address FreeScout has for the customer (main email, the other emails on the customer record, the address the conversation came from), so data recorded under a secondary address is no longer missed. The body is now `{"emails": ["main@example.com", "other@example.com"]}`: primary first, trimmed, lower-cased and de-duplicated in order. A bad list shape (missing, not a list, empty, more than 50 entries), an invalid primary address or more than 5 distinct valid addresses is refused (400 `spat_freescout_bad_request`, naming an index, never an address); the old `{"email": "..."}` body is refused too. A later entry WordPress does not accept as an address is skipped rather than failing the lookup, and its request index is returned in `ignored`. Players are the union of those found under each address, and the response echoes `emails` in place of `email`. Providers on `spat_freescout_providers` are now called with `( int[] $player_ids, string[] $emails )`. The FreeScout bridge must send `emails`; the rate limit is still one count per request.
- **[player-tools, player-registration, etransfer, league-manager]** The FreeScout sections cover every address and list each record once: the Player card shows every player found under any address; registration history and attention cover orders billed to any address (one order query per address, merged, newest 20) plus the players' logs; e-Transfers lists transfers sent from any address and on-hold orders billed to any of them; Waitlist lists entries under any address. `SPET_Database::get_customer_etransfer_logs()` now takes a list of emails, and `SPLM_Waitlist_Database::find_for_email_with_statuses()` is replaced by `find_for_emails_with_statuses()`.

### Added
- **[player-tools]** Each player in the FreeScout Player card section carries `email`, the customer's address it was found under: its `spt_email` (any row, trimmed) if that is one of the requested addresses, else its login's email if that is; null otherwise. Change email can then name the right address. The section's own `email` is the primary address.
- **[league-manager]** FreeScout waitlist entries carry the `email` and `name` they were recorded under, since one customer's addresses can hold entries for different people.
- **[player-registration]** `wp spr audit-name-matches`: a read-only report that re-checks every logged `player_found_by_name` / `player_found_by_normalized_name` match against the current identity policy and lists those whose order contradicts the record's linked user, stored email or other linked orders (`[<player-id>...]` to narrow it, `--format=table|csv|json`).
- **[league-manager]** The League Manager entry in the WordPress sidebar and the admin bar both open out into the React dashboard's pages, limited to the ones the user can open (the same rules as the dashboard navigation). The admin bar entry is renamed from League Dashboard to League Manager to match. `SPLM_Dashboard_Frontend::nav_items()` / `visible_nav_labels()` build the list; sidebar sub-items use the slug `splm-dashboard-<page>` and are resolved to the dashboard URL plus `#/<page>` by `redirect_target()`; `test-dashboard-nav.php` fails if the list drifts from `Layout.jsx` / `App.jsx`.
- **[league-manager]** A "Complete Waitlist Orders" section in the League Manager tab of the SPAT settings page (Settings > SportsPress Admin Tools; nonce-protected form, `manage_sportspress`) completes the waitlist orders already in Processing without emailing customers, within a 20-second budget per click, and shows how many are still waiting and how many it will leave alone. The result is handed over by a two-minute per-user transient, so nothing about it is in the URL.

## [1.8.0] - 2026-10-28

### Release notes
- **[admin-tools, etransfer, league-manager, player-tools, player-registration]** Bump each plugin for this release (header, version constant, readme Stable tag and a readme changelog entry). Suggested: admin-tools 1.2.0, etransfer 1.2.0, league-manager 1.7.0, player-tools 1.6.0, player-registration 1.3.0 (must be above 1.2.1, already on main from #237).
- **[admin-tools]** FreeScout bridge: set a shared secret (32+ characters) under SPAT settings → FreeScout, and the same secret in the FreeScout "ARL League" module. Events to FreeScout are off until an events URL is set and "Send events" is on.

### Added
- **[admin-tools]** FreeScout bridge REST API under `spat/v1/freescout`: `ping`, `customer`, `action` and `query`. Requests are signed with HMAC-SHA256 over `timestamp.body` (±300 s, constant-time compare) and rate-limited per IP (IPs stored hashed). The routes authenticate through this signature instead of a nonce or capability (see AGENTS.md).
- **[admin-tools]** `customer` resolves an email to its players and asks each module's provider for its section of the FreeScout sidebar; a provider that fails is reported as unavailable instead of failing the whole response.
- **[admin-tools]** FreeScout actions: every action runs as a dry run first, and the run must match what was previewed. The FreeScout agent's email must belong to a WordPress user with the action's capability. Results are stored per idempotency key and bound to the request (a key reused for a different request is refused with 409). Concurrent runs with the same key are refused.
- **[admin-tools]** FreeScout events: league events are queued in a new `spat_freescout_outbox` table and sent to FreeScout in the background through WP-Cron, signed the same way. A failed send retries after 1 min, 5 min, 30 min, 2 h and 12 h (6 attempts in all). An hourly rescue picks up sends whose cron event was lost or that got stuck, and a daily sweep purges sent rows after 30 days and failed rows after 90. Cron events are cleared on deactivation and uninstall.
- **[admin-tools]** Settings: FreeScout shared secret (never shown back; a blank save keeps the current one), events URL (must start with `http://` or `https://`) and a "Send events" switch.
- **[admin-tools]** `SPAT_Player::ids_for_email()`: case-insensitive lookup of a customer's players by `spt_email` and linked WordPress user, returning only `sp_player` posts. Its `$live_only` argument leaves out trashed and auto-draft players.
- **[etransfer]** FreeScout e-Transfers section: unmatched transfers for the customer, their possible orders (same amount, −2/+14 days around the order, nearest first) and recent matches. Adds an `etransfers.match` action (the same manual match as the admin screen, with an explicit confirmation for an amount mismatch) and `etransfers.search` / `etransfers.order` queries to find any unmatched transfer or order.
- **[etransfer]** `spat_payment_unmatched` now passes a 4th `$context` argument, and FreeScout gets an event for each unmatched or matched payment.
- **[league-manager]** FreeScout Waitlist section: the customer's waitlist entries (queued, offered and expired) with season, position and offer deadline. Adds `waitlist.offer` (1–720 hours, optional message), `waitlist.reoffer`, `waitlist.withdraw` and `waitlist.remove` actions.
- **[league-manager]** New `splm_waitlist_transition` hook. FreeScout gets an event when an offer is sent, expires or is claimed. `SPLM_Waitlist_Offer::cancel()` takes an optional expected status and refuses with 409 when the entry has changed since it was checked.
- **[player-tools]** FreeScout Player card section: team, division, number, position, skill level, captain, the next game across the player's current-season teams, and the WordPress account link.
- **[player-tools]** A `player.change_email` action updates `spt_email` on every matched player, the WordPress login email and the billing email on the player's orders. It refuses when another login or player already has the new address, and refuses staff accounts: anyone who can edit others' posts, events or players, publish posts, edit pages, or manage WooCommerce, SportsPress, users, options or plugins. WordPress's "email changed" notice is not sent.
- **[player-registration]** FreeScout registration section: the customer's registration history, and completed registration orders that need attention (never processed, or whose latest outcome is a failure, including `no_match`). Adds a `player.rerun` action that previews the current state and re-runs registration for an order.
- **[player-registration]** New `spr_registration_outcome` and `spr_registration_reversed` hooks, and FreeScout gets an event for an incomplete or reversed registration. `SPPR_Player_Registration::get_registration_items()` is now public static.

### Changed
- **[etransfer]** A manual match (admin screen or FreeScout) now fires `spat_payment_matched`, with `'manual' => true` in its new 4th `$context` argument. Before, only automatic matches fired it, so site-level listeners will start seeing manual matches; check `$context['manual']` to skip them. The built-in admin notification still skips manual matches.
- **[admin-tools]** The privacy data exporter and eraser find a customer's players by email case-insensitively.

### Fixed
- **[etransfer]** Manual match: when completing the order fails or throws, including a PHP `Error` such as a `TypeError`, the result now follows the order itself. If a fresh read shows the order completed, the match is kept and the error is logged; otherwise the transfer goes back to review with `completion_failed`. Before, an `Error` could leave the transfer recorded as "Manually matched and processed successfully" against an order that never completed.
- **[league-manager]** The dashboard Scores page listed no unscored games: unplayed games carry blank result placeholders, which were read as finished 0-0 games. Blank results now mean "no score entered". Team Comparison's head-to-head no longer counts unplayed games as 0-0 draws, and Health Checks lists past games with blank results under "events without results" (1.6.6).

## [1.1.0-rc3] - 2026-04-17

### Changed
- **[all plugins]** Apply WordPress coding standards across all plugin source files (phpcs/phpcbf pass).
- **[ci]** Use `phpcs.xml` config and standalone test runner in CI workflows.
- **[ci]** Add `phpcs.xml` to PHP lint workflow trigger paths.
- **[ci]** Exclude `NonSingularStringLiteralDomain` sniff in `phpcs.xml`.
- **[ci]** Remove blank line before file comment to pass linting.

### Added
- **[testing]** Add Makefile for test orchestration via sportspress-sandbox.
- **[testing]** Add smoke, integration, and agent test scripts.
- **[docs]** Document local testing setup, commands, and services in README.
- **[docs]** Add missing README.md for etransfer-automation, events-manager, and player-registration plugins.
- **[docs]** Add missing readme.txt for etransfer-automation, events-manager, and league-manager plugins.
- **[docs]** Update all readme.txt files to Tested up to: 6.9.
- **[docs]** Update SECURITY.md supported versions for 1.1.x.
- **[docs]** Update CONTRIBUTING.md with sandbox development setup.

## [1.1.0-rc2] - 2026-04-16

### Security — HIGH
- **[admin-tools]** Fix broken table DROP in `uninstall.php` — `$wpdb->prepare()` with `%s` wraps table names in quotes, producing invalid SQL. Tables were never actually dropped on uninstall. Switched to safe direct interpolation from static allowlist.
- **[admin-tools]** Fix table name typo in uninstall: `spet_etransfer_logs` → `spat_etransfer_logs`. Sensitive e-transfer data was left behind after uninstall.
- **[schedule-generator]** Fix DOM-based XSS in `admin-ui.js` — venue names, team names, and CSV data were concatenated directly into HTML strings. Added `escHtml()` helper and escaped all user-controlled data in 8 locations.
- **[schedule-generator]** Fix stored XSS in `schedule-generator.js` — `showMessage()` rendered server responses as raw HTML via `.html()`. Switched to `.text()` for safe rendering. Fixed league name injection in import dialog.
- **[schedule-generator]** Add `current_user_can('manage_options')` check to form submission handler.
- **[etransfer]** Add `current_user_can('manage_woocommerce')` checks to manual match and hide log POST handlers.
- **[player-tools]** Add server-side image type validation after profile picture upload (`wp_check_filetype` against jpg/jpeg/png/gif/webp allowlist).
- **[events-manager]** Add MIME type validation and explicit extension whitelist (xlsx/csv only) to file import. Unknown extensions no longer fall through to CSV parsing.

### Security — MEDIUM
- **[admin-tools]** Add `sanitize_callback` to all 5 `register_setting()` calls.
- **[admin-tools]** Sanitize webhook data fields before DB insertion (`sanitize_email`, `sanitize_text_field`, `floatval`).
- **[schedule-generator]** Protect export directory with `index.php` and `.htaccess` (`deny from all`).
- **[schedule-generator]** Add path traversal prevention in venue schedule importer (`realpath` validation against uploads/temp dirs).
- **[schedule-generator]** Sanitize imported division/team names and venue mapping data in AJAX handlers.
- **[schedule-generator]** Add MIME type validation to CSV venue upload.
- **[schedule-generator]** Move CSV exports to protected `spsg-exports` directory.
- **[etransfer]** Fix `isFromSafeDomain()` in Cloudflare worker — was using `includes()` which matched substrings like `mxroute.com.evil.com`. Now checks domain part only.
- **[etransfer]** Wrap PII debug logging in `DEBUG` check in Cloudflare worker.
- **[etransfer]** Replace `wp_die()` with `exit` after file download to prevent binary corruption.

### WordPress Standards
- Replace all `echo __()` with `echo esc_html__()` across all 6 plugins (~100 instances).
- Replace all `_e()` with `esc_html_e()` in HTML text contexts across all plugins.
- Replace `rand()` with `wp_rand()` in matchup generator (3 instances).
- Replace `wp_redirect()` with `wp_safe_redirect()` in admin tools.
- Replace `unlink()` with `wp_delete_file()` in schedule generator uninstall.
- Wrap raw SQL LIKE with `$wpdb->prepare()` + `esc_like()` in uninstall.
- Add `wp_unslash()` before `sanitize_text_field()` on `$_POST` values in etransfer admin.
- Sanitize `$_GET['page']` with `sanitize_text_field()` in admin tools and schedule generator.
- Add strict mode (`true`) to `in_array()` for module checks.
- Add `ABSPATH` guard to `SimpleXLSX.php`.

### Performance
- **[schedule-generator]** Reuse game objects in slot allocator — eliminate duplicate `create_game()` per slot evaluation.
- **[schedule-generator]** Batch cancellation/timeout checks every 25 matchups (96% fewer DB hits during generation).
- **[schedule-generator]** Add matchup count hash map for O(1) lookups (was O(N) linear scan per check).
- **[schedule-generator]** Batch `track_changes()` into single `update_option()` call.
- **[schedule-generator]** Batch importer progress transient updates every 25 games.
- **[schedule-generator]** Cache team/venue name lookups in SportsPress importer.
- **[schedule-generator]** Lazy-initialize config manager and renderer (only on schedule generator page).
- **[schedule-generator]** Remove duplicate nonces between `spsgData` and `spsgAdminData`.
- **[schedule-generator]** Lazy-load configuration (remove `init` hook, load on first access).
- **[events-manager]** Batch calendar lookup in `create_missing_calendars()` (eliminate N+1 queries).
- **[events-manager]** Prime meta/term caches in `reset_calendars_to_current_season()`.
- **[events-manager]** Add instance caches for `find_or_create_team/venue/league` during import.
- **[events-manager]** Cache `performance_keys` and `result_keys` during import.
- **[etransfer]** Cache pending webhook count per request (was queried twice).
- **[etransfer]** Single log fetch shared between display methods (was fetched twice).
- **[etransfer]** Pre-fetch WooCommerce orders before unmatched webhooks loop (eliminate N+1).
- **[etransfer]** Add summary mode to `get_etransfer_logs()` (exclude longtext columns for display).
- **[player-tools]** Replace `admin_init` cleanup with daily cron event.
- **[player-tools]** Replace `similar_text()` O(N³) with `levenshtein()` O(N²) in fuzzy matching.
- **[player-tools]** Pre-fetch team/player titles in single query (eliminate N+1).
- **[player-tools]** Cache player posts per user in profile picture handler.
- **[player-tools]** Batch `bulk_enable_stats()` with 100-player pages.

### Dead Code Removed
- **[admin-tools]** Remove empty `init_modules()` and `deactivate()` methods.
- **[admin-tools]** Remove redundant `check_permissions()` method.
- **[schedule-generator]** Remove unused `format_error_email()`, `is_warning()`, `get_error_log()`, `clear_error_log()` methods.
- **[schedule-generator]** Remove unused `DATE_REGEX`, `LABEL_IMPORT_SCHEDULE` constants.
- **[schedule-generator]** Remove unused `apply_preset()` method.
- **[schedule-generator]** Remove unused `$team_distributions` property and `reset_tracking()` method.
- **[schedule-generator]** Remove redundant `validate_all()`/`validate_single_constraint()` from registry.
- **[schedule-generator]** Remove dead JS functions: `displaySchedulePreview`, `showExportOptions`, `showProgressBar`/`hideProgressBar`.
- **[schedule-generator]** Fix duplicate `cancelImport()` that broke cancel functionality.
- **[schedule-generator]** Remove ~168 lines of unused/duplicate CSS rules.
- **[schedule-generator]** Remove unused `$sp_integration` property from importer.
- **[events-manager]** Remove unused instance properties and `SPEM_PLUGIN_URL` constant.
- **[etransfer]** Remove unused instance properties, empty `register_settings()`, unreachable code.
- **[player-registration]** Remove unused `SPR_Database::create_tables()`. Use `SPR_Database` wrapper consistently.
- **[player-tools]** Remove unused `register_settings()` method.

### Stats
- 47 files changed, 2988 insertions, 3113 deletions (net -125 lines)
- 8 commits across security, standards, performance, and dead code categories
