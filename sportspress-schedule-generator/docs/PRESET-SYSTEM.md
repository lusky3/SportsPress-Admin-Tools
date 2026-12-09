# Configuration Preset System

The preset system provides quick-start templates for common league configurations. Presets are defined in `SPSG_Configuration_Manager::get_preset_definitions()` (`includes/class-configuration-manager.php`).

## Overview

A preset definition holds starting values for:

- Games per team
- Match length
- Playing days and time slots
- Distribution rules (day balance, time-slot balance, home/away balance)
- Team restrictions (empty lists)
- Division grouping

The admin **Load Preset** button applies only games per team, match length, playing days and time slots, and resets matchup style to double round-robin. The distribution rules, team restrictions and division grouping are part of the definition (and are used when a preset is applied from code) but are not applied by the form, so set those yourself.

A preset does not set the configuration name, season dates, divisions, teams, venues or matchup style.

## Using Presets in the Admin

On the **Basic Configuration** tab, pick a template from the preset dropdown and click **Load Preset**. The preset's description is shown, and the form is filled with the games per team, match length, playing days and time slots (matchup style is reset to double round-robin). Distribution rules, team restrictions and division grouping are not changed, so set them manually. You can customize any value afterwards, then save.

## Available Presets

| Key | Name | Description | Games/Team | Match Length | Playing Days | Time Slots | Day Balance* | Time-Slot / Home-Away Balance* | Division Grouping* |
|-----|------|-------------|-----------|--------------|--------------|------------|-------------|-------------------------------|-------------------|
| `summer_league` | Summer League | Summer season with Friday night games | 18 | 60 min | Friday | 18:00-23:00 hourly (6) | Friday 1.0 | Yes / Yes | Enabled, priority 5 |
| `winter_league` | Winter League | Winter season with Friday and Sunday night games | 24 | 60 min | Friday, Sunday | Fri 18:00-23:00 hourly (6); Sun 17:00-21:00 hourly (5) | Friday 0.75, Sunday 0.25 | Yes / Yes | Enabled, priority 7 |
| `tournament` | Tournament | Weekend tournament format | 4 | 60 min | Saturday, Sunday | Sat 09:00, 11:00, 13:00, 15:00, 17:00; Sun 09:00, 11:00, 13:00, 15:00 | Saturday 0.55, Sunday 0.45 | No / No | Disabled, priority 3 |

\* Defined in the preset but not applied by the admin Load Preset button.

### Summer League

```php
array(
    'games_per_team' => 18,
    'match_length' => 60,
    'playing_days' => array( 'friday' ),
    'time_slots' => array(
        'friday' => array( '18:00', '19:00', '20:00', '21:00', '22:00', '23:00' ),
    ),
    'distribution_rules' => array(
        'day_balance' => array( 'friday' => 1.0 ),
        'time_slot_balance' => true,
        'home_away_balance' => true,
    ),
    'team_restrictions' => array(
        'back_to_back_avoid' => array(),
        'overlap_avoid' => array(),
    ),
    'division_grouping' => array(
        'enabled' => true,
        'priority' => 5,
    ),
)
```

### Winter League

Same shape as Summer League, with `games_per_team` 24, `playing_days` Friday and Sunday, a Sunday slot list of `17:00`-`21:00`, `day_balance` of Friday 0.75 / Sunday 0.25 and a division grouping priority of 7.

### Tournament

Same shape, with `games_per_team` 4, Saturday and Sunday play, `day_balance` of Saturday 0.55 / Sunday 0.45, both `time_slot_balance` and `home_away_balance` false, and division grouping disabled (priority 3).

## Using Presets from Code

```php
$config_manager = new SPSG_Configuration_Manager();

// Metadata for every preset: key => array( name, description, icon )
$presets = $config_manager->list_presets();

// The preset's configuration array, or a WP_Error ('preset_not_found')
$config = $config_manager->get_preset( 'summer_league' );
if ( is_wp_error( $config ) ) {
    return;
}

// Add what a preset does not supply, then save (save() sanitizes and validates).
$config['name']         = 'Summer 2026';
$config['season_start'] = '2026-06-01';
$config['season_end']   = '2026-09-15';
$config['divisions']    = array( /* ... */ );
$config['venues']       = array( /* ... */ );

$result = $config_manager->save( $config );
```

`save()` returns a `WP_Error` if the configuration fails validation. `validate( $config )` can be called on its own to check a configuration without saving it.

The same preset data is returned by the `spsg_load_preset` AJAX action (`preset_name` in the POST body) that the Load Preset button uses.

## Choosing a Preset

- **Summer League**: a single playing night per week, 18 games per team.
- **Winter League**: two playing nights (Friday-heavy), 24 games per team.
- **Tournament**: a compact weekend event, 3-5 games per team, no balancing constraints.
- Start from the defaults (`get_defaults()`) if none of these fit.

## Custom Presets

There is no API for registering custom presets. To reuse a configuration you built, save it, use **Export Configuration (JSON)**, and **Import Configuration** it for later seasons, or use **Clone Configuration**.

## See Also

- [Configuration Properties](CONFIGURATION-PROPERTIES.md)
- [User Guide](PHASE3-USER-GUIDE.md)
