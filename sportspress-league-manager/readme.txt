=== SportsPress League Manager ===
Contributors: lusky3
Tags: sportspress, league, manager, roster, fees
Requires at least: 5.0
Tested up to: 6.9
Requires PHP: 8.1
Requires Plugins: sportspress-admin-tools
Stable tag: 1.10.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A clean, task-oriented admin interface for league managers who find the WordPress admin intimidating. Requires SportsPress Admin Tools parent plugin.

== Description ==

SportsPress League Manager surfaces common league management tasks in a single, guided interface that doesn't require full admin access:

* **Dashboard** - At-a-glance overview: team and player counts, upcoming games, recent scores and activity.
* **Schedule, Scores and Standings** - Browse, reschedule, cancel and import games; enter scores one at a time or a whole game night; per-division standings. Includes a schedule generator and, with the Score Sheets plugin, reading photos of hand-filled score sheets.
* **Roster Manager** - View team rosters, move players, set captains, edit skill levels, and upload a team's roster via CSV with preview step and drag-and-drop upload.
* **Payments** - See which players have paid league fees. Integrates with WooCommerce orders for automatic tracking. Search and CSV export.
* **Waitlist** - Registration waitlist queue with timed spot offers.
* **Leaders and Notices** - Points, goals, assists, PIM and Points Per Game boards, Average Team Age, Penalty Watch, and a queue for discipline notices and manual suspensions.
* **Seasons** - Create a season with its divisions and roll players over; division balance, team comparison and a season report.
* **Health Check** - Diagnoses common SportsPress issues: missing league/season assignments, inactive plugins, missing default season, plus data problems such as past games without scores.
* **Help** - An in-app Help page with a section for each dashboard page; the `?` icons jump straight to the matching section.
* **Player Notes** - Add private, timestamped notes to player records. Meta box on player edit screen, AJAX-powered, and frontend display for admins.

Gated by the `manage_sportspress` capability — does NOT require `manage_options`. Any SportsPress manager (and administrators, who have `manage_sportspress`) can use it.

== Installation ==

1. Install and activate SportsPress and SportsPress Admin Tools (parent plugin).
2. Upload the plugin folder to `/wp-content/plugins/`.
3. Activate the plugin through the WordPress admin.
4. Go to Settings → SportsPress Admin Tools → Modules and enable the League Manager modules.
5. The "League Manager" menu appears in the WordPress admin sidebar.

== Frequently Asked Questions ==

= How do I give league managers access without full admin? =

Grant the user (or their role) the `manage_sportspress` capability — for example via a role editor plugin such as User Role Editor, or by assigning a SportsPress manager-level role. No `manage_options` access is required.

= Does the fee tracker require WooCommerce? =

WooCommerce is optional. Without it, fee tracking can be configured for manual entry or disabled entirely.

= What CSV format is required for roster uploads? =

Roster upload is per team: pick a team, then upload a CSV with a header row. `name` is required; `number`, `position` and `email` are optional (header aliases such as `no`, `#`, `jersey`, `pos` and `e-mail` work, and the order doesn't matter). Rows without a name are skipped.

= How do manual suspensions work? =

Conveners can issue a suspension from the Notices page (Issue suspension) or from a player's Discipline panel on Rosters. Pick an infraction, the incident and the game count; the modal previews the player and captain emails before anything is sent.

* The infraction list and the rulebook link and revision cited in emails are managed under Settings → League Manager (Discipline Rules tab). On a new infraction, a Sort order of 0 means "place it at the end".
* A player's Edit screen shows a read-only "Discipline record (conveners only)" box with every notice, outcome and eligible date, plus the private incident note.
* Retiring an infraction stops it being offered for new suspensions; notices already issued keep the wording they were sent with.
* Revoking a suspension sends a correction email unless you choose to skip it.
* The captain copy includes a forfeit line; the player copy does not.
* The incident note is private to conveners. It is never emailed and never appears in the weekly digest.
* The weekly penalty digest also reminds you of suspensions whose eligible date has passed but are not yet marked served, and of indefinite suspensions still awaiting a decision (25 rows per list, then a pointer to the Notices page). No extra schedule is involved.
* Discipline history starts empty. Suspensions issued before this feature are not backfilled.

== Changelog ==

= 1.10.0 =
* Fix: players with no season team in SportsPress showed no team on the Leaders boards; they now show the team they played for. SportsPress's league-0 placeholder row (a flag, not a team) is ignored too. Penalty Watch and discipline notices now show that team too, and copy its captain.
* New: the Leaders page has a Points Per Game board. A player needs at least half as many games as a typical player on that board (the median) to appear, and the minimum is shown under the board.
* New: the Leaders page has an Average Team Age card, with a row for each team and one for the whole league (the league average only counts teams whose average is shown). Age is worked out from the date of birth given at registration (or, failing that, the birthday on the player's SportsPress record), as of the week of the season's first game, for regular-season players only; a team with fewer than 5 known ages shows a dash.

= 1.9.0 =
* New: the League Manager menu in the WordPress sidebar now opens out into the dashboard's pages (Schedule, Scores, Standings, Rosters, Payments, Waitlist and the rest), each taking you straight to that page.
* New: the same list drops down from the admin bar entry, which is now labelled League Manager to match the sidebar (it was League Dashboard). Both list only the pages you can open and the modules that are switched on, the same as the dashboard's own navigation.

= 1.8.0 =
* Fix: the Waitlist page showed only the first 50 entries, hiding the rest of a longer queue. It is now paged, with Previous and Next buttons and a "Showing x-y of N" count; changing a filter starts again from page one.
* New: the order that puts someone on the waitlist is now completed automatically once their entry is recorded, instead of sitting in Processing. The customer is not sent an "order completed" email. Turn this off with the `splm_waitlist_auto_complete_orders` filter.
* New: a "Complete Waitlist Orders" section in the League Manager tab of Settings > SportsPress Admin Tools does the same for orders already sitting in Processing, without emailing anyone and without registering anyone as a player. It shows how many are waiting, and orders that mix a waitlist product with anything else are left alone.

= 1.7.0 =
* New: the FreeScout ticket sidebar shows a customer's waitlist entries (queued, offered, expired), and conveners can offer a spot (1–720 hours, optional message), re-offer, withdraw an offer or remove an entry from the ticket.
* New: FreeScout gets an event when an offer is sent, expires or is claimed (new `splm_waitlist_transition` hook).
* Change: offer deadlines in FreeScout previews are shown in the site's time zone. Withdrawing or removing an entry that changed in the meantime is refused instead of being applied twice.

= 1.6.6 =
* Fix: the dashboard's Scores page listed no unscored games. Games that had not been played carry blank result placeholders, and those were read as finished 0-0 games, so nothing counted as needing a score. Blank results are now treated as "no score entered".
* Fix: Team Comparison no longer counts unplayed games as 0-0 draws in the head-to-head record, and Health Checks now lists past games with blank results under "events without results".

= 1.6.5 =
* Maintenance: dashboard bundle rebuilt with the current build tooling. No change to how the dashboard looks or behaves; the version bump makes the browser fetch the refreshed script.

= 1.6.4 =
* Add: placeholder plugin icon, shown in the Plugins and Updates screens in place of the generic one.

= 1.6.3 =
* Accessibility: every League Manager settings field is now programmatically labelled (row labels point at their controls; radio and checkbox groups have legends; threshold table inputs name their tier).
* Fix: the issue-suspension modal now says where to add or re-activate infractions when none are active.

= 1.6.2 =
* Docs: the in-dashboard Help page now covers the Discipline Rules tab, the rulebook fields, the player-screen discipline box and the digest reminders; the readme and architecture notes describe the player-screen box and retired infractions.

= 1.6.1 =
* New: the weekly penalty digest now lists suspensions past their eligible date that are not yet marked served, and indefinite suspensions still awaiting a decision. A week with only reminders still sends; a fully quiet week still does not.
* Docs: manual suspensions are described in this readme.

= 1.6.0 =
* New: settings for the rulebook link and revision cited in suspension emails.
* New: an editable Discipline Rules tab for the infraction list -- add, edit and retire. Edits never rewrite notices already sent.
* New: a read-only discipline record box on the player edit screen for conveners.
* New: infraction create and update REST routes.

= 1.5.0 =
* New: issue-suspension modal with a live preview of the player and captain emails.
* New: per-player Discipline panel on Rosters -- history, release, discard, mark served, decide, amend, revoke and recalculate.
* New: the Notices page labels and handles manual and withdrawn notices, and has an Issue suspension button. Replaced notices can no longer be acted on, and in-page confirmations replace native dialogs.
* New: the WP-admin queue labels manual notices, and Release all shown no longer includes manual drafts.
* New: incident-match picker route.
* Fixed: the server flags replaced notices and the serve route refuses them.

= 1.4.1 =
* New (REST only -- no admin UI yet): manual suspension routes to issue, preview, release, decide, amend, revoke, recalculate and read the history of a suspension.
* Fixed: manual notices no longer affect the automatic penalty queue.
* New: the privacy export and eraser cover the new manual-suspension fields.

= 1.4.0 =
* New (foundation only -- no UI or routes ship in this version): an editable infraction list, seeded from the ARL rulebook section 5.10 chart.
* New: the discipline notice table gains manual-suspension columns and a `revoked` status (schema 1.1.0, runs automatically on update).
* New: next-eligible-game projection across all of a player's teams, skipping postponed and cancelled fixtures.
* New: suspension email wording for the player and for captains.

= 1.3.7 =
* Fix: the offer message textarea added in 1.3.6 was never covered by the modal's form-control styling, so it rendered at its tiny browser-default size and sat inline next to its own label instead of below it. It now matches the claim-window field: full modal width, same padding, label stacked above.

= 1.3.6 =
* New: waitlist notifications can now be turned off entirely (a master switch) or narrowed to only the categories you want (offer sent, claimed, expired, withdrawn, removed) -- both default to "everything on" so upgrading changes nothing until you visit Settings.
* New: an offer can carry an optional message, included in both the entrant's claim email and the internal notification, and shown as an "Offer Message" column (hidden by default, like Dispatched By and Restrictions) in the Waitlist table.

= 1.3.5 =
* Fix: loading a real, already-in-use schedule configuration that predated the "Advanced" restrictions section (back-to-back/overlap pairs, inter-division limits, venue preferences) crashed the entire Schedule Generator wizard blank as soon as its Rinks & Times step rendered -- cfg.advanced was simply undefined for such a config, and the very first read of it threw. Every config loaded from the server is now normalized against the current defaults, so an older config gets today's shape for whatever it's missing without losing any of its own data.

= 1.3.4 =
* New: the Schedule Generator's Detailed Statistics panel now shows four more balance tables alongside Home/Away Balance and Venue Utilization -- Day Balance Per Team, Time of Night Per Team, Division Grouping, and Restricted Team Pairs. Reads the new fields the schedule-generator plugin's statistics calculator (1.3.8+) reports; older schedule-generator versions simply don't populate them, so the new cards are absent rather than empty.

= 1.3.2 =
* Fix: the Waitlist page's Offer/Re-offer, Cancel/Remove and Gate/Un-gate actions used the browser's native prompt()/confirm() dialogs. Some browsers silently suppress a native dialog after a page has shown a few of them in a row -- the call then returns as if the person had clicked Cancel, with no error and no request ever sent, which is exactly what "the Re-offer button doesn't do anything" looks like from the outside. All three now use an in-page dialog instead, so the action can no longer be silently dropped and a real failure always shows an error.

= 1.3.3 =
* Fix: the in-page dialogs added in 1.3.2 used a plain `<div role="dialog">` for the panel and a click-outside-to-dismiss handler on the backdrop, both of which are accessibility anti-patterns (a non-interactive element wired up as if it were interactive). The panel is now a real `<dialog>` element, and dismissing is via the explicit Cancel button only.

= 1.3.1 =
* Fix: the "Create Postseason Configuration" panel on the Schedule Generator dashboard no longer asks for a separate Postseason start date. It's the tail end of the same season the source configuration already describes, so the start date is now always derived automatically from the source's own Season End, with the resulting date range shown instead of asking for one.

= 1.3.0 =
* New: waitlist status changes (offer sent, claimed, expired, withdrawn, entry removed) can notify a shared address -- point it at a FreeScout mailbox to turn each change into a ticket the whole team sees, or any other inbox your team watches. Off by default.
* New: the waitlist dashboard's columns are now adjustable via a "Columns" control; the current columns stay the default view. Four new opt-in columns: Dispatched By (which convener sent the offer), Waitlist Order and Paid Order (each linking straight to the WooCommerce order edit screen), and Restrictions (a free-text note for a team or play-with-a-friend preference, editable in place).
* New: an opt-in "Admin Bar Link" setting adds a League Dashboard link to the WordPress admin bar, visible on the front-end as well as admin screens. Off by default.
* New: the FreeScout customer-status endpoint now also reports each waitlist entry's position (player/goalie) and join date.
* Fix: a waitlist row with neither an Offer nor a Cancel button (a claimed or cancelled entry) no longer breaks the table's divider-line alignment.
* Fix: the discipline queue, its evaluation pass, weekly digest, and notice recipients now fall back to SportsPress's own current-season setting when no League Manager season override is configured. Previously they silently treated that override's own labelled default ("Use SportsPress current season") as "unconfigured" and did nothing -- warnings and suspensions never evaluated, and the discipline queue wrongly reported no season set at all.

= 1.2.0 =
* New: the dashboard's Help page now shows a real screenshot of each section alongside its written instructions, so a league manager can see what a control looks like before hunting for it on the page.
* Fix: Discipline Notices had no Help section and no "?" link -- the page existed with a working queue (waiting/sent/served/discarded) but nothing explained it. Added a Notices section to Help and wired up its "?" link.

= 1.1.1 =
* Fix: the parent-plugin requirement now uses WordPress's own `Requires Plugins` header instead of a made-up `Depends:` header that WordPress never actually read -- this plugin now shows up correctly in the parent's "Required by" list and gets native activation-order enforcement, not just this plugin's own runtime check.

= 1.1.0 =
* New: this plugin now updates itself through the normal WordPress Plugins screen, sourced from the project's GitHub releases.
**Registration and payments**

* New: a waitlist with timed claim offers. A spot stays reserved for whoever holds the offer until they take it or it runs out. Withdraw an offer and that person keeps their place in the queue; remove them and they come off it.
* Payments search, and a CSV export covering the whole set rather than just the page you're looking at.

**Discipline and player records**

* New: warning and suspension notices that go to players, with the delivery mode set per severity.
* New: a stat leaders page, and penalty tracking for discipline.
* Click a skill level to see who's in it.
* Delete a player note from the dashboard, and drop a roster file onto the page to upload it.

**Season management**

* New: a season audit for conveners. It surfaces configuration problems and offers to fix them in one click.
* New: Season Setup rebuilt around divisions, with a box per division for its teams.
* New: a league table generator, shared with Events Manager.
* Season Report rebuilt with standings, a per-division breakdown, and registration figures.

**Dashboard**

* New: at-a-glance stat tiles, a Help page pulling everything together with "?" links per section, and Score Sheets help without leaving the dashboard.
* Schedule view gains filters, pagination, view and edit actions, and import help.
* Dropped the SportsPress Pro chrome. Added links back to the site and to wp-admin.

**Score sheets**

* Reprocess a sheet that failed, and duplicate audit rows stick around rather than vanishing.
* Provider errors surface with a "Test connection" check rather than failing quietly.

**Fixes**

* Standings no longer count SportsPress's reserved totals row as a team.
* "Calculate Skills" returned 503 because it called a Player Tools class and method that Player Tools had since renamed.
* Leaders come from box scores. The report standings were unreliable, so they're gone.
* Player and team names containing entities render properly in the React dashboard instead of showing raw HTML.
* Delegated game routes check that the events_management module is on.
* CSV column mapping corrected, roster handling degrades gracefully on malformed input, and batch score submission has a cap.
* Code chips in Help are legible in dark mode. They were dark on dark.

= 1.0.0 =
* Initial release
* Dashboard with league overview and health check
* Roster manager with CSV upload and preview
* Fee tracker with WooCommerce integration and CSV export
* Health check for common SportsPress configuration issues
* First-run wizard for new league managers
* Contextual help tooltips and WordPress help tabs
* Gated by the manage_sportspress capability (no manage_options required)

== AI Usage Disclaimer ==

Portions of this codebase were generated with the assistance of Large Language Models (LLMs). All AI-generated code has been reviewed and tested to ensure quality and correctness.
