=== SportsPress Player Tools ===
Contributors: lusky3
Tags: sportspress, player, roster, csv, captain
Requires at least: 5.0
Tested up to: 6.9
Requires PHP: 8.1
Requires Plugins: sportspress-admin-tools
Stable tag: 1.6.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Advanced player management tools for SportsPress. Requires SportsPress Admin Tools parent plugin.

== Description ==

SportsPress Player Tools adds enhanced player management features to SportsPress:

* **Batch Player List Creator** - Upload CSV files to create or update player lists for multiple teams at once with smart name matching.
* **Player Statistics Enabler** - Bulk enable statistics display for players, automatically configuring data structures.
* **Captain Role Selection** - Designate team captains with a visual "C" indicator on the frontend.
* **Sync Player Emails** - Bulk-populate missing player emails from WooCommerce registration orders and linked user accounts with preview and CSV export.
* **Player Skill Level** - Admin-only skill ratings (1-10) with manual input and auto-calculation from SportsPress statistics.
* **Email Meta Box** - Add email addresses to player records for communication and user linking.
* **Player Profile Picture** - Allow players to upload profile pictures via WooCommerce My Account (requires WooCommerce).

== Installation ==

1. Install and activate SportsPress Admin Tools (parent plugin).
2. Install and activate this plugin.
3. Go to Settings → SportsPress Admin Tools.
4. Enable desired modules (Player Modifications, Stats Enabler, Batch List Creator, Player Skill Level).
5. Save settings.

== Frequently Asked Questions ==

= What CSV format is required for batch upload? =

CSV files must have "Team" and "Name" columns. Player names are automatically cleaned (jersey numbers and position prefixes removed).

= Can I update existing rosters? =

Yes. The batch list creator supports both "Create new" and "Update existing" modes. Update mode finds lists matching team and season, then replaces players.

== Changelog ==

= 1.6.2 =
* Documentation: README and readme corrected against the current code (the captain badge, captain carry-over and player-matching notes match the current behaviour).

= 1.6.1 =
* Fix: the captain "C" badge was added through a hook that current SportsPress does not fire, so no list showed it. It is now also added through the player list's table data, and a theme that prints its own roster can ask for the badge with the new `spt_roster_captain_indicator` filter: `apply_filters( 'spt_roster_captain_indicator', '', $player_id, $list_id )`. The original hook still works on older SportsPress.
* Fix: a team's captain is carried onto its next season's player list. When a player is added to a list that has no captain and was the captain on the team's previous list, they become captain again. It happens once per list; a captain chosen or cleared by hand is never put back.
* Change: saving a player list without touching the Captain Selection box no longer clears the captain.

= 1.6.0 =
* New: the FreeScout ticket sidebar shows the customer's player card: team, division, number, position, skill level, captain, next game and WordPress account.
* New: from FreeScout, change a player's email in one step: the player record, the WordPress login and the billing email on their orders. It is refused when the new address already belongs to someone else, and for staff and admin accounts.

= 1.5.0 =
* New: the Add New Player screen warns, without blocking, when the name you type already belongs to a published player, and links to that player. Renaming a player to their own current name is never flagged.

= 1.4.2 =
* Add: placeholder plugin icon, shown in the Plugins and Updates screens in place of the generic one.

= 1.4.1 =
* Fix: the parent-plugin requirement now uses WordPress's own `Requires Plugins` header instead of a made-up `Depends:` header that WordPress never actually read -- this plugin now shows up correctly in the parent's "Required by" list and gets native activation-order enforcement, not just this plugin's own runtime check.

= 1.4.0 =
* New: the email sync preview now flags when two different players are about to be given the same address, right in the table -- a shared household address is sometimes real (siblings), sometimes a matching mistake, and this makes the coincidence visible before Apply instead of after. Never blocks Apply or changes what's checked; it's a heads-up, and it updates live if you pick a different candidate address from a row's dropdown.
* New: a "Duplicate Player Emails" report lists every address currently held by more than one player, independent of the sync tool -- catches existing data problems (an old staff address left on several records, an accidental merge) as well as fresh matching mistakes. Read-only; each player links to its edit screen so you can fix it by hand.

= 1.3.1 =
* Fix: applying the email sync preview on a large roster could silently drop rows. The form posted one field pair per matched player, and PHP's max_input_vars (1000 by default) has no error path -- it just stops parsing past the limit, so a big "Select All" wrote some players and dropped the rest with no indication anything was lost. Caught live on staging: a 546-row selection wrote 487 and silently dropped 59. Apply now posts one JSON field regardless of how many rows are selected, so this can't recur no matter how the host is configured.

= 1.3.0 =
* The email sync tool's order-billing-name matches (the "verify" bucket) are now explicitly sorted newest-order-first rather than relying on WooCommerce's default, and each option's Source column now names its own order's date -- when two orders share a name under different addresses, you can now tell at a glance which is more recent instead of checking the database by hand.

= 1.2.0 =
* New: the email sync tool now also matches players to a WooCommerce order by billing full name, not only via the registration-order log -- on rookiehockey.ca that log covers 300 of 2000+ players, so most real orders were previously invisible to it. These matches are never auto-selected (a name isn't an identity), but they close a large real gap: roughly two-thirds of previously "no match" players now have a real order offered to check.
* Fix: Select All on the email sync preview now reaches every row, including "record creator" (weak) matches. It previously could only ever reach the pre-checked high-confidence rows, so there was no way to bulk-select the rest without clicking each one by hand.

= 1.1.0 =
* New: this plugin now updates itself through the normal WordPress Plugins screen, sourced from the project's GitHub releases.
* Fixed a bug that wrote to the wrong player. The profile-picture page worked out "your player record" from the post author, which records who created a record rather than who it's about, so an account that had once created someone else's player saw that player as its own profile. Uploading put the photo there. Resolution now goes by the `sp_user` link and nothing else. Worth knowing: a player with no `sp_user` set sees no upload form at all. That's deliberate, and better than writing onto a stranger's record.
* New: skill ratings computed from box scores, scoped by season. Goals count for more than assists, an assist being worth 0.5, and goaltenders rank apart from skaters. Goalie detection was wrong before, and a rating the plugin set automatically would flip itself back to manual.
* New: REST endpoints for roster management and schedule generation.
* Email sync works out on the server which address may go on which player, rather than trusting whatever the form posted.
* Roster lookups read `sp_leagues` meta, so they answer for the right season, and roster details read `sp_team`. Player number, position and email all show on roster pages now.
* The `links_to_order` column identifies registration-created players. The old allowlist of actions is gone.
* "Sync Player Emails" stays on its own settings tab instead of turning up on every one, and child tabs no longer come up blank.
* Batch runs: check-all works, a run takes a lock, and queries have a cap. Closed both the batch wipe and the registered-flag bug, and dropped some dead REST methods.
* Sample data in the admin is synthetic, imports validate harder, and email addresses sit under the PII retention tier.

= 1.0.1 =
* Security: Sanitize columns array in batch processing
* Security: Add esc_url/esc_attr output escaping throughout
* Security: Add file size validation for profile picture uploads
* Security: Add nonce verification to settings form
* Fix: Settings form now posts correctly instead of to options.php
* Fix: Batch list creator respects module enable/disable setting
* Fix: Use parent plugin bundled Slim Select instead of CDN
* Add: Sync Player Emails bulk tool (populate missing emails from WooCommerce orders and user accounts)
* Add: Player Skill Level tracking (1-10 ratings with auto-calculation from statistics)
* Add: Captain indicator text filter (spt_captain_indicator_text)
* Add: uninstall.php for proper cleanup
* Remove: Dead code (class-batch-list-preview.php)
* Remove: Debug logging from production code
* Remove: Duplicate admin_post hook registrations

= 1.0.0 =
* Initial release
* Batch list creator with CSV upload
* Player statistics enabler
* Captain role selection
* Email meta box
* Player profile picture upload
