# SportsPress League Manager — Technical Reference (LLM Context)

> This document is optimized for LLM consumption. It gives the technical context needed to understand, modify, or extend this plugin without reading every source file. `ARCHITECTURE.md` keeps the original design record; where the two disagree, this file and the code win.

## Identity

- **Plugin:** sportspress-league-manager
- **Type:** Child plugin of sportspress-admin-tools
- **Prefix:** SPLM_ (classes), splm_ (options, meta, hooks, CSS, JS)
- **Capability:** `manage_sportspress` (the live gate; not `manage_options`). `SPLM_Capabilities::can_manage()` checks `manage_sportspress`; `can_read()` also allows `edit_others_sp_events` / `edit_others_sp_players` / `edit_sp_events`. A custom `manage_league` cap was planned but is NOT implemented.
- **Text Domain:** sportspress-league-manager

## Purpose

Front-end dashboard for league managers (non-technical users) to run schedules, scores, rosters, payments, waitlists, discipline and seasons, and to diagnose SportsPress configuration issues, without requiring full WordPress admin access.

## Architecture in one paragraph

A React SPA (`src/dashboard/`, built with `@wordpress/scripts` into `build/`) is rendered on a front-end page that uses `templates/template-league-dashboard.php`. The League Manager admin menu item (`SPLM_Admin`) redirects to that page and creates it on first use (`SPLM_Dashboard_Frontend::ensure_page()`). The SPA talks to the `splm/v1` REST namespace (shared with Events Manager and Player Tools, so route paths must not overlap). The dashboard is configured by the `window.splmDashboard` object that `SPLM_Dashboard_Frontend` localizes (seasons, capabilities, enabled modules, dependency flags, preferred season). The page and navigation are hash-routed (`#/<page>`).

## Parent Plugin Integration

Registers 6 modules with `SPAT_Plugin_Manager::register_plugin()` (toggled in `spat_enabled_modules`):

- `league_manager_dashboard` — Dashboard, REST API, health check
- `league_roster_management` — Roster viewing and CSV upload
- `league_fee_tracking` — Payments page and export
- `league_player_notes` — Player notes meta box, AJAX CRUD, frontend display
- `league_discipline` — Penalty Watch, acknowledgements, weekly digest, warning and suspension notices
- `league_waitlist` — Waitlist queue, timed offers, purchase gate

The plugin requires parent contract version `SPLM_REQUIRED_CONTRACT` and the SportsPress plugin; otherwise it shows an admin notice and does not load.

Admin-only settings live in the SPAT settings page via hooks:

- `spat_admin_page_tabs` — adds the "League Manager" tab
- `spat_admin_page_content` — renders the settings form
- `spat_admin_init_settings` — registers settings with sanitize callbacks

## Class Map (includes/)

| Class / file | Responsibility |
|-------|---------------|
| `SportsPress_League_Manager` (main file) | Bootstrap, SPAT registration, module loading |
| `SPLM_Autoloader` | Autoloader for SPLM_ classes |
| `SPLM_Capabilities` | `manage_sportspress` checks (`can_read` / `can_manage` / notes access) |
| `SPLM_Admin` | Menu redirect to the dashboard, SPAT settings tab |
| `SPLM_Dashboard_Frontend` | Page template registration, page creation, asset enqueue, `splmDashboard` config |
| `SPLM_REST_API` | Main `splm/v1` routes: stats, activity, teams, games (incl. import), scores/batch, standings, rosters, payments, seasons/rollover, divisions, skills, notes, health, user preferences, reports |
| `SPLM_Leaders_REST`, `SPLM_Leaders`, `SPLM_Player_Stats_Aggregator`, `SPLM_Team_Ages`, `SPLM_Player_Birthdates` | Leaders boards (points, goals, assists, PIM, PPG), Average Team Age, Penalty Watch routes |
| `SPLM_Standings`, `SPLM_League_Table_Rows` | Standings computation |
| `SPLM_Audit_REST`, `SPLM_Season_Audit` | Season audit and fixes |
| `SPLM_Health_Checker` | SportsPress config validation, issue detection |
| `SPLM_SportsPress_Data` | Read-only SportsPress data facade (static methods) |
| `SPLM_Player_Notes`, `SPLM_Player_Notes_Database` | Player notes |
| `SPLM_Penalty_Watch`, `SPLM_Discipline_*` | Penalty discipline: acknowledgements, notices, infractions, manual suspensions, digest |
| `SPLM_Waitlist*` | Waitlist: database, REST, matcher, offers, claim, expiry, gate, notifications, order completion, FreeScout integration (`SPLM_FreeScout_Waitlist`) |
| `SPLM_Error_Handler` | Error formatting |

## Data Access Pattern

`SPLM_SportsPress_Data` uses WordPress core queries (`get_posts`, `get_terms`, `get_post_meta`) against SportsPress custom post types and taxonomies. It does NOT call SportsPress internal PHP functions.

### SportsPress Post Types Used
- `sp_team` — Teams (meta: sp_venue, sp_list, sp_primary_color)
- `sp_player` — Players (meta: sp_current_team, sp_number, sp_user, spt_email, sp_leagues)
- `sp_event` — Games (meta: sp_team [multiple], sp_venue; taxonomy: sp_league, sp_season)
- `sp_list` — Rosters (meta: sp_player [multiple]; taxonomy: sp_season)
- `sp_table` — Standings (taxonomy: sp_league, sp_season)

### SportsPress Taxonomies Used
- `sp_league` — Leagues/divisions (hierarchical)
- `sp_season` — Seasons (hierarchical)
- `sp_venue` — Venues
- `sp_position` — Player positions

### Key Relationship: Why Teams Don't Appear in Event Dropdowns
SportsPress filters event team dropdowns by `sp_league` AND `sp_season` taxonomy. If a team is missing either assignment, it's invisible when creating events. The health checker detects this.

## REST API (`splm/v1`)

All routes require a logged-in user with the League Manager capability unless noted (waitlist claim and customer-status are public by design). Route groups:

| Group | Routes (relative to `/wp-json/splm/v1`) |
|-------|--------|
| Dashboard | `/stats`, `/activity`, `/health`, `/user/preferences`, `/players/search` |
| Schedule and scores | `/games`, `/games/import-preview`, `/games/import`, `/scores/batch` |
| Teams and standings | `/teams`, `/teams/with-divisions`, `/teams/compare`, `/standings`, `/standings/generate` |
| Rosters | `/rosters`, `/rosters/details`, `/rosters/import`, `/rosters/move`, `/rosters/remove-player`, `/rosters/set-captain`, `/rosters/update-metadata`, `/rosters/update-player`, `/rosters/bulk-upload`, `/rosters/bulk-process` (the details/import/captain/metadata/move/update routes delegate to Player Tools' `SPPT_REST_API` and exist only when it is active) |
| Payments | `/payments`, `/payments/export` |
| Seasons | `/seasons`, `/season/create`, `/season/preview`, `/season/rollover-preview`, `/season/rollover-execute`, `/divisions/create`, `/divisions/balance` |
| Reports | `/reports/season-summary`, `/skills/calculate` (needs Player Tools' Skill Level module) |
| Notes | `/notes`, `/notes/counts` |
| Leaders and discipline | `/leaders`, `/discipline/watch`, `/discipline/acknowledge`, `/discipline/notices`, `/discipline/notices/<id>/…`, `/discipline/infractions`, `/discipline/suspensions`, `/discipline/suspensions/preview`, `/discipline/suspensions/<id>/…`, `/discipline/history`, `/discipline/player-games` |
| Waitlist | `/waitlist`, `/waitlist/<id>/offer`, `/waitlist/<id>/cancel`, `/waitlist/<id>/target`, `/waitlist/<id>/restrictions`, `/waitlist/gate`, `/waitlist/claim/<token>` (public), `/waitlist/customer-status` (public) |
| Audit | `/audit`, `/audit/fix` |

Module toggles are enforced server-side (`SPLM_REST_API::module_enabled()`), so a disabled module's routes return an error.

## AJAX (admin-ajax)

Only these remain; each checks a nonce and capability:

| Action | Purpose |
|--------|---------|
| `splm_get_player_notes`, `splm_add_player_note`, `splm_update_player_note`, `splm_delete_player_note` | Player Notes CRUD (meta box and frontend panel) |
| `splm_reveal_freescout_secret` | Reveal the waitlist's FreeScout shared secret in the settings screen (admin) |

## Options

| Key | Type | Default | Purpose |
|-----|------|---------|---------|
| `splm_default_season` | int (term_id) | 0 | Season override |
| `splm_fee_source` | string | `none` | `woocommerce` / `manual` / `none` |
| `splm_roster_max_upload_kb` | int | 512 | Roster CSV size cap |
| `splm_debug_logging` | '0'/'1' | '0' | Verbose logging |
| `splm_admin_bar_link_enabled` | '0'/'1' | | Admin bar entry |
| `splm_comparison_stat_keys`, `splm_report_stat_keys`, `splm_report_leader_count` | | | Compare and Season Report stats |
| `splm_discipline_window_weeks`, `splm_discipline_tiers` | | 4 weeks | Penalty Watch window and thresholds |
| `splm_discipline_digest_enabled`, `_recipients`, `_day` | | | Weekly digest |
| `splm_discipline_notice_cc`, `splm_discipline_rulebook_url`, `splm_discipline_rulebook_rev` | | | Notice delivery and rulebook citation (plus the warning/suspension notice mode options on `SPLM_Discipline_Notice`) |
| `splm_waitlist_keyword` | string | `waitlist` | Keyword marking waitlist products (see `SPLM_Waitlist_Matcher`) |
| `splm_notes_db_version` | | | Player notes schema version |

Settings screens need `manage_options` (SPAT tab).

## Database Tables

`{prefix}splm_player_notes`, `{prefix}splm_discipline_ack`, `{prefix}splm_discipline_notice`, `{prefix}splm_discipline_infraction`, `{prefix}splm_waitlist`.

## Scheduled events

- `splm_discipline_digest` (weekly) — penalty digest
- `splm_discipline_notices` (daily) — discipline notice pass
- `splm_waitlist_expire_offer` (single event per offer) — expires a lapsed waitlist offer

## User Meta

| Key | Type | Purpose |
|-----|------|---------|
| `splm_preferred_season` | int | Last-selected season filter (saved via `POST /user/preferences`, read back on load) |

## Frontend structure

- `src/dashboard/App.jsx` maps hash routes to `pages/*.jsx`; `components/Layout.jsx` builds the navigation from `splmDashboard` capabilities, modules and dependency flags and fails open for unknown keys.
- `lib/api.js` is the REST client.
- The Help page (`pages/Help.jsx`) is the user-facing guide; each page has a `HelpLink` (`?`) that opens it at a topic.
- `build/` is committed; rebuild it from the lockfile (`npm ci && npm run build`) whenever `src/` changes.

## Security Model

1. REST: every route has a `permission_callback` (`SPLM_Capabilities`); mutating routes validate and sanitize args. Waitlist claim and customer-status are the intentional public exceptions.
2. AJAX: `check_ajax_referer` + capability check.
3. Uploads: roster import accepts CSV only (size limit from option); game import accepts CSV or XLSX.
4. Output: escaped (`esc_html`, `esc_attr`, `esc_url`); input sanitized.
5. Admin settings require `manage_options` (SPAT tab).
6. The gate is the SportsPress-core `manage_sportspress` cap; the plugin neither registers nor grants a custom capability.

## Extension Points

| Hook | Type | Purpose |
|------|------|---------|
| `splm_comparison_stat_keys` | filter | Stats shown on the Compare page |
| `splm_report_leader_count` | filter | Leaders per category in the Season Report |
| `splm_waitlist_auto_complete_orders` | filter | Whether waitlist orders auto-complete |
| `splm_waitlist_transition` | action | Fired on waitlist status transitions |

## Modification Guide

**To add a dashboard page:** add `pages/<Name>.jsx`, register it in `PAGES` (`App.jsx`) and `NAV_ITEMS` (`Layout.jsx`), add a Help section, and gate it with a capability/module flag in `SPLM_Dashboard_Frontend`.

**To add a REST endpoint:** register it in `SPLM_REST_API` (or a feature `class-*-rest.php`) with a `permission_callback`, args validation, and a `module_enabled()` guard if it belongs to a module; add the client call to `lib/api.js`.

**To add a health check:** add it in `SPLM_Health_Checker::run()` and push to the `$issues` array with severity/message/action.

**To add a settings field:** register in `SPLM_Admin` (settings registration), render the field, add a sanitize callback.
