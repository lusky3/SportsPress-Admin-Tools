# SportsPress Player Registration

Automatically creates SportsPress player records from WooCommerce registration
orders. Requires SportsPress Admin Tools parent plugin and WooCommerce.

## Features

### Automatic Player Creation

When a WooCommerce order is completed, the plugin checks for registration
products (products in a category containing "registration") and creates a
SportsPress player record for the customer.

- Creates new player posts with billing name as title
- Stores customer email as `spt_email` meta for future matching
- Sets post author to the ordering user when available
- Configurable via Settings → SportsPress Admin Tools → Player Registration

### Duplicate Detection

Before creating a new player, the plugin searches for existing matches:

1. **Email** — The customer's email against `spt_email` meta (`player_found_by_email`); several hits is a conflict
2. **Exact name match** — Finds players with the same title; when several share a name, `spt_email` disambiguates
3. **Suffix-tolerant name match** — A title with a trailing suffix (e.g. a division in parentheses) still matches (`player_found_by_normalized_name`)

A name match is a candidate, not an identity: before it is accepted it is checked against the record's linked user,
stored email and linked orders, and a contradiction stops registration (`player_found_by_name_identity_conflict`).
A stored email is only filled in when empty, and a player already linked to another account is never re-linked.
`wp spr audit-name-matches` re-checks past name-only matches.

If duplicates cannot be resolved, the activity is logged for manual review and the order stays open for a re-run.

### User-Player Linking

- Links WordPress user accounts to SportsPress player records via `sp_user` meta
- Automatically assigns a configurable player role (default: `sp_player`) to the user
- Role assignment is logged separately for audit purposes

### Season Assignment

Seasons are extracted from registration products using two strategies:

1. **Product title** — Matches patterns like `W2024-25`, `S2025`
2. **Product categories** — Matches category names that are exactly a season code (e.g. `W2024-25`)

The matched season term is appended to the player record. If the season term
doesn't exist, it is created automatically.

### Position Detection

Product tags determine player position:

- Tag `goalie` → position set to "goalie"
- All other registration products → position set to "player"

### Activity Logging

All registration activity is logged with:

- Timestamp, order ID, customer name, player ID, season, and action taken
- Actions include: player_created, player_found_by_email, player_found_by_name, player_found_by_name_and_email, multiple_players_found_email_conflict, multiple_players_found_name_match_requires_email, player_found_by_name_identity_conflict, no_match (auto-create off and nobody matched), season_not_detected, player_creation_failed
- An order is marked registered only when every registration item linked a player; failed items are retried when the order is completed again or re-run, and items that already linked are skipped
- Role assignments are logged separately

Logs are viewable in Settings → SportsPress Admin Tools → Player Registration.

### Prorated Late-Registration Pricing

An opt-in module (off by default). A simple product tagged `Late Registration` is priced at its regular price x (remaining game dates / total game dates) for its season; playoffs are excluded and a finished season floors at one game's worth.

Game dates come from the **Late Registration Pricing** tab: enter a season code (e.g. `W2026-27`), its first and last regular-season game nights and any skipped (holiday) nights. Nights repeat weekly from first to last, minus the skipped ones. The price counts down from that calendar until the SportsPress schedule covers the last game night, then the schedule takes over (a partly uploaded schedule never shrinks the total). With neither a calendar nor a schedule the product stays at full price. The tab previews what each season is currently priced from.

### Configuration

| Setting | Description | Default |
|---------|-------------|---------|
| Automatic Player Creation | Create player records from orders | Enabled |
| Update Player Records | Find and update existing players | Enabled |
| Automatic Role Assignment | Assign player role to users | Enabled |
| Player Role | WordPress role to assign | sp_player |
| Automatic Season Assignment | Assign season taxonomy to players | Enabled |
| Players Can Edit Their Own Record | Players with the player role get a wp-admin edit screen for their own record | Disabled |
| Registration Category Keyword | Product categories whose name contains this (case-insensitive) are registration products | registration |

## Installation

1. Install and activate SportsPress Admin Tools (parent plugin)
2. Install and activate WooCommerce and SportsPress
3. Install and activate this plugin
4. Go to Settings → SportsPress Admin Tools
5. Enable "Player Registration" module
6. Configure options in the Player Registration tab

## Quick Start

### Set Up Registration Products

1. Create a WooCommerce product for player registration
2. Add it to a category containing "registration" (e.g., "Player Registration")
3. Add a season category (e.g., `W2024-25`, `S2025`)
4. Optionally add a `goalie` tag for goalie registrations

### Process Orders

1. Customer places an order for a registration product
2. When the order status changes to "completed":
   - Player record is created or matched
   - Season is assigned
   - User account is linked
   - Player role is assigned
3. Review activity in the Player Registration tab

## Requirements

- WordPress 5.0+
- PHP 8.1+
- WooCommerce
- SportsPress
- SportsPress Admin Tools (parent plugin)

## License

GPL v2 or later

## Author

Cody (lusky3)

## AI Usage Disclaimer

Portions of this codebase were generated with the assistance of Large Language Models (LLMs). All AI-generated code has been reviewed and tested to ensure quality and correctness.
