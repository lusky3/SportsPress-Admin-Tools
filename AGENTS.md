# AGENTS.md

This file provides guidance to coding agents (Claude Code, etc.) when working with code in this repository.

## Repository Layout

A monorepo of ten independent WordPress plugins targeting SportsPress. One is the parent framework; the others register with it as child plugins.

| Directory | Prefix | Role |
|-----------|--------|------|
| `sportspress-admin-tools/` | `SPAT_` | Parent framework: settings UI, `SPAT_Plugin_Manager`, shared DB/text helpers, bundled `SimpleXLSX` |
| `sportspress-events-manager/` | `SPEM_` | Calendars, XLSX event import, dynamic standings |
| `sportspress-etransfer-automation/` | `SPET_` | Interac e-Transfer webhook → WooCommerce order matching |
| `sportspress-player-registration/` | `SPPR_` | WooCommerce order → SportsPress player record |
| `sportspress-player-tools/` | `SPPT_` | Player metadata (email, captain, squad #), batch list CSV |
| `sportspress-schedule-generator/` | `SPSG_` | Round-robin scheduling with constraints, XLSX/CSV export |
| `sportspress-league-manager/` | `SPLM_` | React/`@wordpress/scripts` admin SPA gated by `manage_sportspress` (see Capability Model) |
| `sportspress-score-sheets/` | `SPSS_` | Photos of hand-filled score sheets → pluggable recognition → review → results applied to SportsPress events; `spss/v1` ingest endpoints |
| `sportspress-player-app/` | `SPPA_` | Installable player/game-night PWA, "My ARL" by default, at `/my-arl/` (Vite + React in `app/`, committed `build/`): schedule, availability, spare calls, calendar feed; `sppa/v1` REST API. See `sportspress-player-app/README.md` |
| `sportspress-freescout-bridge/` | `SPFB_` | The FreeScout bridge: signed `spat/v1/freescout` REST routes (customer sidebar data and previewed actions) and the event outbox sent to FreeScout through WP-Cron. Settings are their own SPAT tab. Dormant while `sportspress-admin-tools` is older than 1.3.0, which still shipped the bridge. See `sportspress-freescout-bridge/README.md` |

Each plugin has its own `readme.txt`, `uninstall.php`, and `tests/` directory.

## Parent–Child Plugin Pattern

The Admin Tools parent is mandatory. Child plugins:

1. On `plugins_loaded`, bail with an admin notice if `SPAT_Plugin_Manager` is missing.
2. Call `SPAT_Plugin_Manager::register_plugin($module_id, [...])` to declare each module.
3. Read `get_option('spat_enabled_modules', [])` and instantiate classes **only** for enabled modules — child code is silent until the admin toggles its module in **Settings → SportsPress Admin Tools**.
4. Module-specific settings are registered via the `spat_admin_init_settings` hook and rendered inside SPAT tabs.

When adding a new child module, follow the bootstrap pattern in `sportspress-schedule-generator/sportspress-schedule-generator.php` or the worked example in `sportspress-league-manager/ARCHITECTURE.md`.

## Capability Model

| Capability | Used by | Notes |
|------------|---------|-------|
| `manage_options` | All admin/settings pages | Default WP admin gate |
| `manage_woocommerce` | e-Transfer Automation | Payment matching |
| `manage_sportspress` (League Manager gate) | League Manager | The live gate. `SPLM_Capabilities::can_manage()` checks `manage_sportspress`; `can_read()` also allows `edit_others_sp_events`/`edit_others_sp_players`/`edit_sp_events`. A custom `manage_league` cap was planned (see ARCHITECTURE.md) but is **not** implemented — there is no CAP const, activation grant, or `grant_to_user()`. |
| `manage_sportspress` | SportsPress core | Provided by SP, not us |

Every AJAX/REST handler must call both `check_ajax_referer()` and `current_user_can()` before doing work. See `phpcs.xml` — the WordPress security sniffs are excluded due to false-positive noise, so capability/nonce checks are enforced by review and `AUDIT-REPORT.md`, not by phpcs.

Exception: the server-to-server `spat/v1/freescout/*` REST routes have no cookie session, so they use `permission_callback => '__return_true'` and authenticate in `SPFB_REST::guard()` (`sportspress-freescout-bridge`; the `spat/v1` namespace is kept for compatibility) (HMAC signature + timestamp window + rate limit); actions then check the mapped WordPress user's capability.

The `customer` route takes `{"emails": ["main@example.com", ...]}` (primary first, at most 50 entries), lower-cased and de-duplicated. A bad list shape, an invalid primary or more than 5 distinct valid addresses is a 400; any later invalid entry is skipped and its index returned in `ignored`. Each `spat_freescout_providers` callable is called as `provider( int[] $player_ids, string[] $emails )`, where `$player_ids` is the union of the live players found under every address; a provider must cover every address and list each record once.

### Security checklist (every form submission / AJAX / REST handler)

1. **Nonce** — `check_ajax_referer()` / `wp_verify_nonce()`. The nonce *field name* sent by JS must match the PHP check (a mismatch is a real bug — see `specs/spsg-qa-audit/`).
2. **Capability** — `current_user_can()` (see the table above).
3. **Sanitize input** — `sanitize_text_field()`, `absint()`, `sanitize_email()`, and `wp_unslash()` before sanitizing `$_POST`/`$_GET`.
4. **Escape output** — `esc_html()`, `esc_attr()`, `esc_url()`.
5. **Direct-access guard** — `if ( ! defined( 'ABSPATH' ) ) exit;` at the top of every file.

```php
public function handle_ajax_action() {
    check_ajax_referer( 'spat_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( 'Unauthorized' );
    }
    $id = absint( $_POST['id'] );
    // ... process ...
    wp_send_json_success( $result );
}
```

DB: always `$wpdb->prepare()` for values (table names can't be placeholders). Create custom tables on activation with `dbDelta()`; drop only in `uninstall.php`. All user-facing strings use `__()`/`esc_html_e()` with the plugin's text-domain (= directory name).

## Build & Test Commands

The repo expects a sibling `../sportspress-sandbox` checkout (WordPress 6.x + SportsPress in Docker). The `Makefile` targets all assume that path.

```bash
# Full test environment
make test-up           # Start Docker sandbox (requires ../sportspress-sandbox)
make test-down         # Stop and wipe volumes
make test-reset        # Reload baseline DB

# Tests
make test-all          # smoke + unit + integration (orchestrated by tests/run-agent-tests.sh)
make test-unit         # Standalone PHP — runs run-all-tests.sh, no Docker
make test-integration  # WP-CLI eval-file against running container
make test-smoke        # REST API health checks
make test-logs         # tail wp-content/debug.log inside the container
```

### Running a single unit test

`run-all-tests.sh` is a hardcoded list — to run one suite, invoke PHP directly:

```bash
php sportspress-etransfer-automation/tests/test-name-matcher.php
php sportspress-league-manager/tests/test-league-manager.php
```

To add a new standalone suite, append its path to `run-all-tests.sh`.

### Lint

```bash
# Syntax check (CI does this)
find . -name '*.php' -not -path './vendor/*' -not -path './node_modules/*' | xargs -n1 php -l

# WordPress coding standards (phpcs.xml is the source of truth)
phpcs --standard=phpcs.xml <path>
```

### Frontend builds

Two plugins have a JS build step; all others ship vanilla JS. In both, the compiled `build/` is committed and CI fails if a rebuild differs from what is committed.

`sportspress-league-manager` (React via `@wordpress/scripts`):

```bash
cd sportspress-league-manager
npm install
npm run build     # outputs to build/
npm run start     # watch mode
```

Source lives in `src/dashboard/` (App.jsx, pages/, components/, lib/api.js). Page routes are keyed in `App.jsx`'s `PAGES` map.

`sportspress-player-app` (Vite + React + TypeScript, Node 20.19+; source in `app/`, output in `build/`):

```bash
cd sportspress-player-app/app
npm ci
npm test          # Vitest
npm run build     # tsc -b && vite build → ../build/ (commit the result)
```

## Testing Architecture

Three tiers, all driven from `tests/`:

- **Unit** — `run-all-tests.sh` runs the hardcoded list of `tests/test-*.php` suites per plugin. They mock WP globals and run under any PHP 8.1+. No DB.
- **Integration** — `tests/integration/*.php` files run via `wp eval-file` inside the sandbox container. They assert plugin activation, table creation, hook registration, cross-plugin wiring.
- **Smoke** — `tests/api-smoke-test.sh` curls the REST API and SP endpoints to confirm the stack is up.

Sandbox services when running: WordPress :8082, Playwright MCP :3002, Mailpit :8025, Adminer :8088.

## Conventions Specific to This Repo

- **Class file naming**: `includes/class-{name}.php`, one class per file. The `WordPress.Files.FileName.InvalidClassFileName` sniff is excluded — do not "fix" filenames to match.
- **DB table interpolation**: `WordPress.DB.PreparedSQL.InterpolatedNotPrepared` is excluded because table names cannot use `prepare()` placeholders. Parameterized values still must use `$wpdb->prepare()`.
- **Debug logging**: gated by two flags — write `if ( get_option('spat_debug_verbose_logging', '0') === '1' ) { error_log(...); }` (and a plugin-local flag like `splm_debug_logging` where present). Do not unconditionally `error_log`.
- **No build for most plugins**: PHP changes take effect on file save. The League Manager dashboard and the Player App require `npm run build` before changes are visible.
- **Uninstall semantics**: each plugin's `uninstall.php` is gated by the parent `spat_remove_data_on_uninstall` option. Capabilities are dropped on deactivation; data only on uninstall when opted in.
- **`SPLM_SportsPress_Data` rule**: query SportsPress data via WP core (`get_posts`, `get_terms`, `get_post_meta`) against SP CPTs/taxonomies. Do not call SportsPress's internal PHP functions — they are not a stable API.

## Working Principles

Condensed here; `skills/karpathy-guidelines/SKILL.md` has the full version.

- **Think before coding.** State assumptions; if multiple interpretations exist, surface them rather than picking silently. If a simpler approach exists, say so.
- **Simplicity first.** Minimum code that solves the problem — no speculative features, single-use abstractions, or error handling for impossible states. If 200 lines could be 50, rewrite.
- **Surgical changes.** Touch only what the request requires. Don't "improve" adjacent code, refactor what isn't broken, or reformat unrelated lines. Match existing style. Remove only the orphans *your* change created; flag pre-existing dead code, don't delete it.
- **Goal-driven.** Turn tasks into verifiable goals ("add validation" → "write tests for invalid inputs, then make them pass").

## Systematic Debugging

**Root cause before fixes — symptom fixes are failure.** No fix without investigation first.

1. **Investigate** — read the full error/stack trace; reproduce consistently; check recent changes (`git diff`); trace the bad value to its source. WP-specific: `wp-content/debug.log`, `$wpdb->last_error`/`last_query`, hook order via `did_action()`.
2. **Pattern-match** — find working examples in the same codebase; diff working vs broken.
3. **Hypothesize** — one hypothesis, smallest possible change, one variable at a time.
4. **Implement** — failing test that reproduces → single root-cause fix → test passes → no other tests broke.

If 3+ fixes fail, stop and question the architecture.

## Verification Before Completion

**Evidence before claims, always.** Before claiming any status: identify the command that proves it, run it fresh, read the full output + exit code, then claim.

| Claim | Requires | Not sufficient |
|-------|----------|----------------|
| Tests pass | Test output showing 0 failures | "should pass", a previous run |
| Linter clean | Linter output, 0 errors | Partial check |
| Build succeeds | Build exit 0 | Linter passing |
| Bug fixed | Original symptom reproduced → now passes | Code changed, assumed fixed |
| Plugin activates | WP-CLI activation check | "should work" |

Always verify before committing/pushing, moving on, or reporting a fix. "Linter passed" ≠ "tests pass".

## Browser QA (Playwright MCP)

For hands-on QA of admin pages; full methodology in the centrally managed `web-quality-audit` skill (gitignored `.agents/skills/`, not in `skills/`). After each page load: no PHP fatal/parse error or white screen; no unexpected `.notice-error`; no console JS errors (ignore `wp-emoji` noise); plugin scripts present; correct page title. After each AJAX/submit: `response.success === true`, success notice shown, data persisted on reload, no unrelated data changed. Watch `browser_network_requests` for 500s, 404s, `admin-ajax.php` errors, >5s requests.

| Symptom | Root cause |
|---------|-----------|
| Plugin section empty | Plugin inactive or module disabled |
| `[object Object]` in UI | JS passed an object to `.text()` instead of the message |
| Button does nothing | JS not enqueued, or element `display:none` |
| AJAX returns `0` | Missing `wp_ajax_` hook / wrong action name |
| AJAX returns `-1` | Nonce verification failed |
| 500 on AJAX | PHP fatal in handler — check `debug.log` |
| Form submits but data lost | Missing input `name`, or nonce field absent |

## SportsPress Data Model (for reference)

Post types: `sp_team`, `sp_player`, `sp_event`, `sp_table`, `sp_list`.
Taxonomies: `sp_league` (hierarchical — leagues and divisions), `sp_season`, `sp_venue`, `sp_position`.
Player→team link: `sp_current_team` post meta on `sp_player`.

## Sandbox / Staging Notes

- Local sandbox lives at `../sportspress-sandbox` (separate repo). The Makefile fails fast if absent.
- A staging environment exists with full production data; production is **read-only**. Hostnames, access routes and credentials are kept out of version control in the local, gitignored `.agents/ops/staging-environment.md` — do not commit infrastructure details (hosts, IPs, ports, tailnet names) to tracked files.
- Outgoing email is disabled on staging via mu-plugin.

## Specs

Active feature specs live in `specs/` (one directory per feature). Currently active:

- **`specs/spsg-qa-audit/`** — schedule-generator security/QA audit record. All actionable findings (including the H-1 nonce field-name mismatch, now standardized on `spsg_nonce`) were fixed in PR #23; only the won't-fix/optional items remain. See its Remediation Status table.

When a spec is fully shipped, delete it and add a line to **Shipped Features** below rather than leaving a stale checklist.

## Skills

Project-specific agent skills are in `skills/` (tracked): `anti-slop-ui`, `karpathy-guidelines`, `sportspress-internals`, `wordpress-plugin-dev`, `wp-performance-review`. General/shared skills (accessibility, best-practices, php-pro, ui-ux-pro-max, web-quality-audit, wordpress-pro, wp-plugin-directory-guidelines) are managed centrally in the gitignored `.agents/skills/` store, not committed here.

## Shipped Features

Delivered work whose specs have been removed (kept here as a short record):

- **League Manager dashboard** (PR #11) — React SPA: Dashboard, Schedule, Score Entry, Standings, Season Setup pages; `splm/v1` REST API. *Known gap:* the reschedule/cancel `notify` flag is accepted end-to-end but no email is sent yet (no `SPLM_Notification` / `wp_mail()` in the plugin) — track as a standalone issue if pursued.
- **Season Setup page + division-assignment wizard** — 4-step drag-and-drop (`@dnd-kit`) team/division assignment; `POST /season/create`, `GET /teams/with-divisions`.
- **Schedule Generator** phases 2 (configuration manager, presets, change history) & 3 (matchup generation, slot allocator, statistics, SportsPress import, progress/cancel) — fully shipped. Deliberately descoped: PDF report export, drag-and-drop post-generation editing, interactive conflict-resolution chooser.
- **Schedule Generator UI enhancements** — config clone, import preview modal, export filters, statistics panel, format detection. Outstanding items were QA/accessibility/docs process only (see `specs/spsg-qa-audit/`), not missing features.
- **Player App** (`sportspress-player-app/`, module id `player_app`) — installable player and game-night app, shown to players as "My ARL" at `/my-arl/` by default (the `sppa_app_name` option and `sppa_base_path` filter change the name and URL base); supersedes the never-built `dashboard-gaps-player-portal` spec (a `sportspress-player-portal` plugin with WooCommerce My-Account tabs), whose spec directory is removed. The player-facing schedule lives in the Player App, and the My Account pages stay in the Blueline theme.

- **FreeScout bridge** (`sportspress-freescout-bridge/`, module id `freescout_bridge`) — moved out of `sportspress-admin-tools` in 1.3.0 (admin-tools 1.2.x shipped it as `SPAT_FreeScout_*`). Every public identifier is unchanged: the `spat_freescout_*` options and `spat_freescout_outbox` table, the cron hooks, the `spat/v1/freescout` routes, the `spat_freescout_providers` / `_actions` / `_queries` filters and the `X-SPAT-Signature` header; only the classes are renamed (`SPFB_REST`, `SPFB_Actions`, `SPFB_Events`, `SPFB_Signed_Request`, `SPFB_Admin`). Child plugins keep contributing through the filters; none of them depends on the bridge's classes. Activating the plugin adds its module to `spat_enabled_modules`. It boots on `plugins_loaded` priority 20 and does nothing (notice only) while `SPAT_FreeScout_REST` exists, so on production it can be installed before admin-tools 1.3.0 arrives. League Manager's own waitlist secret is separate and stays in League Manager.

## Codebase Discovery (codebase-memory-mcp)

This project uses `codebase-memory-mcp` to maintain a knowledge graph of the codebase.
**Prefer MCP graph tools over grep/glob/file-search for code discovery, except where the fallbacks below apply.**

### Priority Order
1. `search_graph` — find functions, classes, routes, variables by pattern.
2. `trace_path` — trace who calls a function or what it calls.
3. `get_code_snippet` — read specific function/class source code without reading the whole file.
4. `check_index_coverage` — validate candidate paths and missed ranges before claiming a feature doesn't exist.
5. `query_graph` — run Cypher queries for complex structural patterns.
6. `get_architecture` — get a high-level project summary.

### When to Fall Back to grep/glob
- Searching for string literals, error messages, UI text, or config values.
- Searching non-code files (Dockerfiles, shell scripts, configs, markdown).
- When the MCP coverage check reports that a file/range was excluded or skipped.

### Subagent Protocol
Do not assume subagents inherit MCP tool access. 
Before spawning a subagent, query the graph in the parent agent. Pass the exact qualified symbols, paths, and call-chain findings in the delegated task context so the subagent can immediately start working rather than re-discovering the codebase.

### Examples
- Find a handler: `search_graph(name_pattern=".*OrderHandler.*")`
- Who calls it: `trace_path(function_name="OrderHandler", direction="inbound")`
- Read source: `get_code_snippet(qualified_name="pkg/orders.OrderHandler")`
