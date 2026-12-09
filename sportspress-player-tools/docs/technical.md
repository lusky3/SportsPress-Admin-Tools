# Technical Documentation

## Architecture

### Parent-Child Plugin System

SportsPress Player Tools is a child plugin that registers with SportsPress Admin Tools (parent):

```php
SPAT_Plugin_Manager::register_plugin('player_modifications', array(
    'name' => 'Player Modifications',
    'description' => 'Advanced player management tools',
    'parent_module' => 'player_modifications',
    'version' => SPT_VERSION,
    'file' => __FILE__
));
```

**Benefits:**

- Conditional loading based on parent module status
- Shared resources (database, text helper, admin interface)
- Centralized settings management
- Dependency handling by parent

### Module Structure

```
sportspress-player-tools/
├── includes/
│   ├── class-admin.php                 # Admin interface integration
│   ├── class-batch-list-creator.php    # CSV upload and list creation
│   ├── class-captain-carryover.php     # Carries a captain to the next season's list
│   ├── class-email-sync.php            # Bulk email population tool
│   ├── class-freescout-player-actions.php # FreeScout player actions
│   ├── class-freescout-provider.php    # FreeScout ticket-sidebar player card
│   ├── class-player-modifications.php  # Player data tools
│   ├── class-player-profile-picture.php # Profile picture upload
│   ├── class-player-skill-level.php    # Skill level tracking (1-10)
│   ├── class-player-stats-enabler.php  # Statistics configuration
│   └── class-rest-api.php              # REST endpoints (rosters, schedule generation)
├── docs/
│   ├── batch-list-creator.md           # User documentation
│   ├── sdd-player-skill-level.md       # Skill level design doc
│   ├── technical.md                    # This file
│   └── sample-roster.csv              # Example CSV
├── sportspress-player-tools.php        # Main plugin file
├── uninstall.php                       # Cleanup on uninstall
└── readme.txt                          # WordPress.org format
```

## Data Structures

### Player Lists (sp_list)

**Post Type:** `sp_list`

**Taxonomies:**

- `sp_team` - Team assignment (single term)
- `sp_season` - Season assignment (parent + children)

**Meta Fields:**

- `sp_player` - Player IDs (multiple entries, one per player)
- `sp_columns` - Display columns array
- `sp_format` - Display format ('list', 'calendar', 'blocks')
- `sp_orderby` - Sort field ('number', 'name', 'position')
- `sp_order` - Sort direction ('ASC', 'DESC')

**Example:**

```php
// List meta structure
array(
    'sp_columns' => array('number', 'position', 'g', 'a', 'pim', 'p', 'gp'),
    'sp_format' => 'list',
    'sp_orderby' => 'number',
    'sp_order' => 'ASC'
)

// Player entries (multiple meta rows)
sp_player => 103396
sp_player => 107651
sp_player => 16084
```

### Team Attachment

**Team Meta:** `sp_list`

Teams carry one `sp_list` meta row per attached roster (multi-value):

```php
// Team 2575 meta
sp_list => 111518
sp_list => 111602
```

When a new list is created for a team, its ID is appended (only if not already present) under a per-team lock (`sppt_team_list_<team id>`); existing `sp_list` rows are left in place. If the lock stays contended, the team is reported in the skipped notice.

### Player Statistics

**Meta Fields:**

- `sp_columns` - Enabled statistic columns
- `sp_assignments` - League-season-team assignments (string format)
- `sp_statistics` - Nested array of stat values
- `sp_leagues` - League-season-team mapping (controls display)

**Critical:** `sp_leagues` must be updated with actual team IDs (not -1) for statistics to display properly.

### Captain Selection

**List Meta:** `spt_captain`

Stores player ID of designated captain:

```php
spt_captain => 103396
```

**Frontend Display:**

- Filter: `sportspress_list_player_name` (only fired by older SportsPress versions)
- Adds `<span class="spt-captain-indicator">C</span>` after captain's name
- Customizable via `spt_captain_indicator_text` filter
- SportsPress Pro 2.7.31 does not fire `sportspress_list_player_name`; the badge is also added through `sportspress_player_list_data` (core player list template)
- Themes with their own roster markup: `apply_filters( 'spt_roster_captain_indicator', '', $player_id, $list_id )` returns the badge for the list's captain and `''` for everyone else
- Carried to the next season's list by `SPT_Captain_Carryover` (`added_post_meta` on `sp_player`): when last season's captain is added to a list with no captain. Once per list (`_spt_captain_carried`); a captain set or cleared by hand (meta box or `/rosters/set-captain`) is final
- The meta box saves only when its value is changed (`spt_captain_shown` holds what it showed)

### Player Email

**Player Meta:** `spt_email`

Stores player email address:

```php
spt_email => '[email]'
```

Used by Player Registration module for automatic user-player linking.

> **Note:** Legacy records may use `spat_email`. The REST API falls back to `spat_email` if `spt_email` is empty.

## Batch List Creator

### Upload Process

1. **File Upload** (`handle_upload`)
   - Validates CSV file
   - Parses with case-insensitive headers
   - Cleans player names (removes prefixes/suffixes)
   - Stores data (rows, matches, reviewed pages, overrides) as JSON in the `spat_temp_data` table, one row per user

2. **Preview** (`show_preview`)
   - Retrieves data from option
   - Performs fuzzy matching for teams and players
   - Displays 4-column table with Slim Select dropdowns
   - Collects configuration (name template, season, display options, action)

3. **Processing** (`process_batch`)
   - Groups players by team
   - Creates or updates lists based on action
   - Applies season (parent + children)
   - Configures display options
   - Attaches lists to teams

### Name Cleaning

```php
// Remove single-letter prefixes
$name = preg_replace('/^\([A-Z]\)\s*/i', '', $name);

// Remove numeric suffixes
$name = preg_replace('/\s*\(\d+\)\s*$/', '', $name);
```

Examples:

- `(C) Christian Meyer (68)` → `Christian Meyer`
- `Richard Doweck (4)` → `Richard Doweck`

### Fuzzy Matching

```php
private function find_closest($name, $posts) {
    $best = null;
    $best_dist = PHP_INT_MAX;
    foreach ($posts as $post) {
        // Calculate distance using levenshtein (O(N²) vs O(N³) for similar_text)
        $dist = levenshtein(strtolower($name), strtolower($post->post_title));
        if ($dist < $best_dist) {
            $best_dist = $dist;
            $best = $post->ID;
        }
    }
    return $best;
}
```

Uses PHP's `levenshtein()` for string distance comparison.

### Create vs Update

**Create Mode:**

```php
$list_id = wp_insert_post(array(
    'post_type' => 'sp_list',
    'post_title' => $title,
    'post_status' => 'publish'
));
```

**Update Mode:**

```php
// Find existing list
$existing = get_posts(array(
    'post_type' => 'sp_list',
    'tax_query' => array(
        'relation' => 'AND',
        array('taxonomy' => 'sp_team', 'terms' => $team_id),
        array('taxonomy' => 'sp_season', 'terms' => $season_id)
    )
));

if (!empty($existing)) {
    $list_id = $existing[0]->ID;
    delete_post_meta($list_id, 'sp_player'); // Remove all players
}
```

### Season Management

```php
// Get parent season
$season_ids = array($season_id);

// Add child seasons
$child_seasons = get_terms(array(
    'taxonomy' => 'sp_season',
    'parent' => $season_id,
    'hide_empty' => false
));

foreach ($child_seasons as $child) {
    $season_ids[] = $child->term_id;
}

// Apply to list
wp_set_object_terms($list_id, $season_ids, 'sp_season');
```

### Display Options

Options are dynamically loaded from SportsPress:

```php
// Metrics (sp_metric post type)
$metrics = get_posts(array(
    'post_type' => 'sp_metric',
    'posts_per_page' => -1,
    'orderby' => 'menu_order'
));

// Performance (sp_performance post type)
$performances = get_posts(array(
    'post_type' => 'sp_performance',
    'posts_per_page' => -1,
    'orderby' => 'menu_order'
));

// Statistics (sp_statistic post type)
$statistics = get_posts(array(
    'post_type' => 'sp_statistic',
    'posts_per_page' => -1,
    'orderby' => 'menu_order'
));
```

## Hooks and Filters

### Actions

**admin_menu**

- Adds Tools → Upload Player Lists page
- Hook: `add_management_page()`

**admin_enqueue_scripts**

- Loads Slim Select on tools page and sp_list edit page
- Conditional based on `spat_use_select2` option

**admin_post_spt_upload_list_csv**

- Handles CSV file upload
- Stores data in options table

**admin_post_spt_process_list_batch**

- Processes batch list creation/update
- Redirects to sp_list page with success notice

**all_admin_notices**

- Injects "Upload Player Lists" button on sp_list page
- Uses JavaScript to add button after page title

**sportspress_list_player_name** (filter)

- Adds captain indicator to player names on SportsPress versions that fire it
- SportsPress Pro 2.7.31 does not, so the badge is also added via `sportspress_player_list_data`
- Applied in `class-player-modifications.php`

### Filters

**spt_captain_indicator_text**

- Customize captain indicator text
- Default: "C"
- Example: `add_filter('spt_captain_indicator_text', function() { return '★'; });`

## Database Operations

### Efficient Queries

```php
// Get teams with specific fields only
$teams = get_posts(array(
    'post_type' => 'sp_team',
    'posts_per_page' => -1,
    'orderby' => 'title',
    'order' => 'ASC',
    'fields' => 'ids' // Only get IDs when possible
));
```

### Batch Meta Operations

```php
// Add multiple player entries
foreach ($player_ids as $player_id) {
    add_post_meta($list_id, 'sp_player', $player_id);
}

// Remove all players at once
delete_post_meta($list_id, 'sp_player');
```

### Taxonomy Operations

```php
// Set team (single term)
wp_set_object_terms($list_id, array($team_id), 'sp_team');

// Set seasons (multiple terms)
wp_set_object_terms($list_id, $season_ids, 'sp_season');
```

## Security

### Capability Checks

```php
if (!current_user_can('manage_options')) {
    wp_die(__('Insufficient permissions', 'sportspress-player-tools'));
}
```

### Nonce Verification

```php
if (!wp_verify_nonce($_POST['spt_batch_list_nonce'], 'spt_batch_list_upload')) {
    wp_die(__('Invalid request', 'sportspress-player-tools'));
}
```

### Input Sanitization

```php
$list_name = sanitize_text_field($_POST['list_name']);
$season_id = intval($_POST['season']);
$columns = isset($_POST['columns']) ? $_POST['columns'] : array();
```

### File Upload Validation

```php
if ($_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
    wp_die(__('File upload failed', 'sportspress-player-tools'));
}
```

## Performance Considerations

### Data Storage

- Preview data lives in the `spat_temp_data` table (keyed by user and data type), not in options or transients
- Rows are cleaned up after processing; the daily `spt_cleanup_old_temp_data` cron removes stale ones

### Slim Select Integration

```php
// Conditional loading
if (get_option('spat_use_select2', '0') === '1') {
    wp_enqueue_script('slimselect', '...', array(), '3.4.3', true);
    wp_enqueue_style('slimselect', '...', array(), '3.4.3');
}

// Initialize on specific selects
document.querySelectorAll('select[name^="team["], select[name^="player["]').forEach(function(el) {
    new SlimSelect({ select: el });
});
```

### Column Width Fix

```css
.wp-list-table th, .wp-list-table td { width: 25%; }
.wp-list-table select { width: 100%; max-width: 100%; }
```

Prevents Slim Select from causing uneven column widths.

## Extending

### Custom Captain Indicator

Change captain display:

```php
add_filter('spt_captain_indicator_text', function($text) {
    return '★'; // Use star instead of C
});
```

## Troubleshooting

### Debug Logging

Enable WordPress debug logging:

```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);
```

Check logs at `/wp-content/debug.log`

### Common Issues

**CSV not parsing:**

- Check file encoding (UTF-8)
- Verify column headers (case-insensitive)
- Look for empty rows

**Players not matching:**

- Review fuzzy matching scores
- Check for special characters
- Verify player records exist

**Update not finding list:**

- Confirm team taxonomy is set
- Confirm season taxonomy is set
- Check both must match exactly

**Statistics not displaying:**

- Verify `sp_leagues` has actual team IDs (not -1)
- Check `sp_columns` includes stat keys
- Ensure `sp_assignments` are created

## Version History

### 1.0.1

- Security: Sanitize columns array, output escaping, file size validation, nonce verification
- Add: Sync Player Emails bulk tool
- Add: Player Skill Level tracking (1-10 ratings with auto-calculation)
- Add: Captain indicator text filter
- Fix: Settings form, batch list creator module toggle, bundled Slim Select
- Remove: Dead code, debug logging, duplicate hooks

### 1.0.0

- Initial release
- Batch list creator with CSV upload
- Player statistics enabler
- Captain role selection
- Email meta box
