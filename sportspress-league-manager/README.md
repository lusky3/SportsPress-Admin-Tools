# SportsPress League Manager

A child plugin for SportsPress Admin Tools (the parent plugin in this repository) that provides a clean, task-oriented admin interface for league managers who find the WordPress admin intimidating.

## Why This Plugin Exists

League managers need to perform specific tasks — check outstanding fees, upload rosters, see upcoming games — but SportsPress buries these functions across dozens of WordPress admin screens. This plugin surfaces the most common tasks in a single, guided interface that doesn't require `manage_options` access.

## Features

The dashboard is a React app on a front-end page that uses the plugin's page template. The League Manager menu item creates that page the first time a manager clicks it, then opens it. Each page has a `?` link to its section of the in-app Help page, which is the detailed per-page guide.

- **Dashboard** - team and player counts, upcoming games, recent scores and activity, season filter and player search.
- **Schedule** - browse, reschedule, cancel and import games (CSV or XLSX).
- **Score Entry** - one game at a time or a whole game night, with player stats.
- **Score Sheets** - read photos of hand-filled score sheets into event scores and stats (requires the Score Sheets plugin).
- **Standings** - per division, regular season and playoffs.
- **Rosters** - view rosters, move players, set captains, edit skill levels, per-player notes, per-team CSV roster import, and Calculate Skills (requires Player Tools with its Skill Level module).
- **Payments** - per-player fee status from WooCommerce orders, paged, with CSV export.
- **Waitlist** - registration waitlist queue, timed spot offers and season access gating.
- **Balance, Compare, Report** - division skill balance, head-to-head team comparison, and a season report.
- **Leaders** - points, goals, assists, PIM and Points Per Game boards, Average Team Age, and the Penalty Watch.
- **Notices** - discipline notice queue, manual suspensions, and the weekly penalty digest.
- **Seasons** - create a season with its divisions, and roll players over.
- **Health** - flags data problems (missing scores, venues, emails, empty teams) plus basic SportsPress setup issues (no leagues, seasons or teams; teams without a league or season; no current season; WooCommerce fee source without WooCommerce).
- **Generate** - the schedule generator (see [docs/schedule-generator-ssd.md](docs/schedule-generator-ssd.md)).
- **Player Notes** - private, timestamped notes on player records: a meta box on the player edit screen (AJAX add/edit/delete) and a frontend notes panel on player pages for managers. Stored in a dedicated database table.

A first-run onboarding wizard is not implemented; the Help page documents each feature and the Health page surfaces setup problems.

Features are gated by the League Manager modules in the parent plugin (Dashboard, Roster Management, Fee Tracking, Player Notes, Penalty Discipline, Registration Waitlist) and by the presence of sibling plugins.

## Requirements

- WordPress 5.0+
- PHP 8.1+
- [SportsPress](https://wordpress.org/plugins/sportspress/)
- [SportsPress Admin Tools](../sportspress-admin-tools) (parent plugin)
- WooCommerce (optional, for fee tracking)

## Installation

1. Install and activate **SportsPress Admin Tools** (parent plugin)
2. Install and activate **SportsPress League Manager**
3. Go to **Settings → SportsPress Admin Tools → Modules** and enable the League Manager modules
4. The "League Manager" menu appears in the WordPress admin sidebar

## Granting Access to League Managers

The plugin uses SportsPress's built-in `manage_sportspress` capability — it does NOT require `manage_options` (full admin access).

**To give a user access:**
1. Assign a SportsPress manager-level role, or
2. Use a role editor plugin to add the `manage_sportspress` capability to a custom role
3. The user will see the "League Manager" menu on their next login

Administrators automatically have access.

## Configuration (Admin Only)

In **Settings → SportsPress Admin Tools → League Manager** tab (the main options):

| Setting | Description |
|---------|-------------|
| Season Override | Overrides the current season used by the dashboard |
| Fee Integration Source | WooCommerce, Manual or None (default None) |
| Debug Logging | Enable verbose logging for troubleshooting |
| Admin Bar Link | Show the League Manager entry in the admin bar |
| Roster Upload Max Size (KB) | Maximum CSV size for roster uploads (default 512) |
| Team Comparison Stats | Stat columns on the Compare page |
| Season Report Leader Categories / Leaders Per Category | Stats and row count in the Season Report |
| Penalty Window, Penalty Thresholds | Rolling window and tiers for the Penalty Watch |
| Penalty Digest Email, Recipients, Day | The weekly penalty digest |
| Warning / Suspension Notices, Notice Copies To | How discipline notices are delivered |
| Rulebook Link, Rulebook Revision | Quoted in discipline emails |

A **Discipline Rules** tab manages the infraction list, and the waitlist's FreeScout shared secret has its own section.

## CSV Roster Format

Upload rosters as CSV files with a header row. Columns are matched by header
name (case-insensitive), so order doesn't matter:

```
name,number,position,email
John Smith,12,Forward,john@example.com
Jane Doe,7,Defense,jane@example.com
```

- **name** (required): Player's full name
- **number** (optional): Jersey number — header aliases: `no`, `#`, `jersey`
- **position** (optional): Player position — alias: `pos`
- **email** (optional): Player email address — alias: `e-mail`

Fields containing a comma may be wrapped in double quotes. If the file has no
recognizable header row, columns are read positionally in the order above
(name, number, position, email).

## Architecture

See [ARCHITECTURE.md](ARCHITECTURE.md) for the full technical architecture document.

**Key design decisions:**
- `SPLM_` class prefix, `splm_` option/meta prefix
- `manage_sportspress` capability gate (not `manage_options`)
- Read-only SportsPress data access via `SPLM_SportsPress_Data` facade
- Parent plugin controls module enable/disable and admin-only settings
- All output escaped, all input sanitized, all AJAX handlers verify nonce + capability

## File Structure

```
sportspress-league-manager/
├── sportspress-league-manager.php    # Plugin bootstrap
├── uninstall.php                     # Clean removal
├── README.md                         # This file
├── ARCHITECTURE.md                   # Technical architecture document
├── docs/
│   ├── sdd-player-notes.md          # Player Notes design document
│   ├── technical.md                  # Technical reference
│   └── schedule-generator-ssd.md    # Schedule Generator integration spec
├── includes/                         # PHP classes (SPLM_ prefix): REST API (class-rest-api.php,
│                                     #   class-leaders-rest.php, waitlist/discipline/audit REST),
│                                     #   admin settings, player notes, discipline, waitlist,
│                                     #   standings, leaders, season audit, health checker
├── assets/                           # Player Notes CSS/JS, plugin icons, manifest
├── src/dashboard/                    # React SPA source
│   ├── index.js, App.jsx             # Entry point + routing
│   ├── components/                   # Layout, dialogs, discipline panels, pickers
│   ├── lib/                          # api.js, discipline.js, time.js
│   ├── pages/                        # One component per dashboard page (incl. Help.jsx)
│   ├── assets/help/                  # Help page screenshots
│   └── styles.css
├── build/                            # Compiled React app (generated; committed)
└── templates/
    └── template-league-dashboard.php # WordPress page template
```

## License

GPL v2 or later — see [LICENSE](../LICENSE).
