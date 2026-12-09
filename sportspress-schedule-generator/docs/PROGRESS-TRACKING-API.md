# Progress Tracking API Documentation

## Overview

The schedule generation engine now includes comprehensive progress tracking, cancellation support, and enhanced error handling. This document describes the API for integrating with the progress tracking system.

## Public Methods

### SPSG_Schedule_Engine

#### `get_progress()`

Retrieves the current generation progress.

**Returns:** `array|false`

- Returns progress data array if generation is in progress (or just finished successfully; see Transient Management)
- Returns `false` if there is no progress record

**Progress Data Structure:**

```php
array(
    'phase' => string,              // Current phase: 'starting', 'validation', 'matchups', 'allocation', 'complete'
    'percentage' => int,            // Completion percentage (0-100)
    'message' => string,            // User-friendly status message
    'games_scheduled' => int,       // Number of games scheduled so far
    'total_games' => int,           // Total games to schedule
    'start_time' => float,          // Microtime when generation started
    'estimated_time_remaining' => float|null,  // Estimated seconds remaining
    'cancelled' => bool             // Whether generation has been cancelled
)
```

When `request_cancel()` flags a run that already has progress, the stored array also gets `'status' => 'cancelled'` and a "Cancelling generation..." message.

**Example:**

```php
$engine = new SPSG_Schedule_Engine();
$progress = $engine->get_progress();

if ($progress !== false) {
    echo "Phase: {$progress['phase']}\n";
    echo "Progress: {$progress['percentage']}%\n";
    echo "Status: {$progress['message']}\n";

    if ($progress['estimated_time_remaining'] !== null) {
        echo "ETA: " . round($progress['estimated_time_remaining']) . " seconds\n";
    }
}
```

#### `SPSG_Schedule_Engine::request_cancel($user_id)`

Requests cancellation of that user's in-progress generation.

**Returns:** `void`

**Example:**

```php
SPSG_Schedule_Engine::request_cancel(get_current_user_id());
```

**Notes:**

- Sets a cancellation transient (`spsg_cancel_generation_{user_id}`, 5 minutes) and marks the progress record as cancelled
- The generation will stop at the next cancellation check point
- A cancelled run returns a `WP_Error` (`allocation_cancelled` if the cancel is seen during slot allocation, `generation_cancelled` otherwise); nothing is saved

#### `generate_schedule($config)`

Generates a complete schedule with progress tracking.

**Parameters:**

- `$config` (SPSG_Schedule_Configuration): Schedule configuration

**Returns:** `array|WP_Error`

- On success: `array('schedule' => array, 'stats' => array)`
- On failure: `WP_Error` with error code and data

**Error Codes:**

- `configuration_error`: Feasibility check failed (data has `issues` and `suggestions`)
- `generation_cancelled`: User cancelled generation. Cancelled before allocation, it has no data; cancelled after allocation finishes, data has `games_scheduled`, `total_games` and `partial_schedule`
- `generation_timeout`: Generation exceeded `spsg_max_generation_time` (data has `elapsed_time`, `max_time`, `games_scheduled`, `failed_games`, `partial_schedule`)
- `postseason_matchup_error`: A postseason bracket's matchups could not be built
- `allocation_cancelled`: Slot allocator aborted because the user cancelled (HTTP 409)
- `allocation_timed_out`: Slot allocator aborted because the engine timeout fired (HTTP 408)
- `allocation_failed`: Could not allocate all games

**Example:**

```php
$engine = new SPSG_Schedule_Engine();
$result = $engine->generate_schedule($config);

if (is_wp_error($result)) {
    $code = $result->get_error_code();
    $message = $result->get_error_message();
    $data = $result->get_error_data();

    if ($code === 'configuration_error') {
        // Show configuration issues and suggestions
        $issues = $data['issues'];
        $suggestions = $data['suggestions'];
    } elseif ($code === 'generation_cancelled') {
        // Nothing was saved
    }
} else {
    $schedule = $result['schedule'];
    $stats = $result['stats'];
}
```

## Progress Phases

The generation process goes through the following phases:

1. **starting** (0%): Initializing generation
2. **validation** (0%): Validating configuration (feasibility check)
3. **matchups** (5%): Generating team matchups
4. **allocation** (10-90%): Allocating games to time slots (the percentage tracks games placed)
5. **complete** (100%): Generation complete

## AJAX Integration

The admin screen drives generation with three `wp_ajax_` actions. All require `manage_options` and send the nonce as `spsg_nonce`:

| Action | Nonce action | Purpose |
|--------|--------------|---------|
| `spsg_generate_schedule` | `spsg_generate_schedule` | Runs generation for the saved configuration named by the `config_id` POST field (an unsaved configuration is rejected with "Save the configuration before generating a schedule."). Validates, runs the feasibility check, generates, saves the result as the configuration's draft and responds with `schedule_id`, `schedule` and `stats`. On failure it responds with `message` and either `errors` (validation), `issues` (feasibility) or `error` (engine). |
| `spsg_get_generation_progress` | `spsg_get_generation_progress` | Returns the current user's progress record, shaped for the UI (see below). |
| `spsg_cancel_generation` | `spsg_cancel_generation` | Calls `SPSG_Schedule_Engine::request_cancel( get_current_user_id() )`. |

The REST API exposes the same operations under the `spsg/v1` namespace (`includes/class-rest-api.php`).

### Progress response

`spsg_get_generation_progress` replies with `wp_send_json_success()` of:

```php
array(
    'percentage'          => int,     // 0-100
    'phase'               => string,  // engine phase
    'phase_text'          => string,  // e.g. "Allocating slots"
    'games_scheduled'     => int,
    'total_games'         => int,
    'estimated_remaining' => string,  // "Calculating...", "N min N sec", or "Complete"
    'status'              => string,  // 'in_progress', 'complete' or 'cancelled'
)
```

When there is no progress record it replies with an error whose data is `array( 'message' => 'No generation in progress', 'status' => 'not_found' )`.

### JavaScript

`assets/js/schedule-generator.js` starts generation, then polls `spsg_get_generation_progress` every 2 seconds, stopping on `status` of `complete` or `cancelled`. A `not_found` reply is ignored (generation may not have started yet).

```javascript
jQuery.post(ajaxurl, {
    action: 'spsg_get_generation_progress',
    spsg_nonce: spsgData.nonces.get_generation_progress
}, function(response) {
    if (response.success) {
        updateProgressBar(response.data.percentage);
    }
});
```

## Error Handling

### Configuration Errors

Configuration errors include actionable suggestions:

```php
if (is_wp_error($result) && $result->get_error_code() === 'configuration_error') {
    $data = $result->get_error_data();

    echo '<h3>Configuration Issues:</h3>';
    echo '<ul>';
    foreach ($data['issues'] as $issue) {
        echo '<li>' . esc_html($issue) . '</li>';
    }
    echo '</ul>';

    echo '<h3>Suggestions:</h3>';
    echo '<ul>';
    foreach ($data['suggestions'] as $suggestion) {
        echo '<li>' . esc_html($suggestion) . '</li>';
    }
    echo '</ul>';
}
```

### Cancellation

When generation is cancelled the engine returns a `WP_Error` and discards the run (nothing is saved). The code depends on when the cancel is seen: `allocation_cancelled` during slot allocation (HTTP 409; data has `total_matchups` and `available_slots`), `generation_cancelled` with no data before allocation starts, and `generation_cancelled` with `games_scheduled`, `total_games` and `partial_schedule` if it arrives after allocation completes:

```php
if (is_wp_error($result) && in_array($result->get_error_code(), array('generation_cancelled', 'allocation_cancelled'), true)) {
    echo $result->get_error_message(); // "Schedule generation was cancelled."
}
```

### Timeout

When generation times out, nothing is saved; the partial schedule is only attached to the error for the caller to inspect:

```php
if (is_wp_error($result) && $result->get_error_code() === 'generation_timeout') {
    $data = $result->get_error_data();

    echo 'Generation timed out after ' . round($data['elapsed_time']) . ' seconds.';
    echo 'Scheduled ' . $data['games_scheduled'] . ' games.';

    $partial_schedule = $data['partial_schedule'];
}
```

## Transient Management

Progress is stored in a user-specific transient:

- **Key format:** `spsg_generation_progress_{user_id}`
- **Expiration:** 1 hour (HOUR_IN_SECONDS)
- **Auto-cleanup:** Transient is deleted on cancellation, timeout or error. After a successful run it is left at the `complete` phase (100%) until it expires.
- **Cache:** The engine also writes each update to the object cache (group `spsg_progress`); the transient is rewritten only on a phase change or a move of 5 or more percentage points.
- **Cancel flag:** `spsg_cancel_generation_{user_id}` transient, 5 minutes

## Performance Considerations

- The slot allocator reports progress every 10 games placed; the transient is only rewritten on a phase change or a 5-point move
- Cancellation checks are lightweight (simple boolean check)
- Timeout checks use microtime comparison (very fast)
- Estimated time remaining is calculated only when progress > 0%

## Thread Safety

The progress tracking system is designed for single-user generation:

- Each user has their own progress transient
- Multiple users can generate schedules simultaneously
- Concurrent generations by the same user will overwrite progress

## Best Practices

1. **Poll frequency:** Poll for progress every 2-3 seconds
2. **Timeout handling:** Set a reasonable max generation time (`spsg_max_generation_time`, 300 seconds default, 60-3600)
3. **User feedback:** Always show progress percentage and status message
4. **Error display:** Show both error message and suggestions
5. **Cancellation:** Provide a cancel button during generation
6. **Cleanup:** Clear progress transient after displaying results

## Debugging

Enable debug logging to see detailed progress information:

```php
update_option('spsg_enable_debug_logging', '1');  // the stored value is the string '1' or '0'
```

Log messages will appear in the WordPress debug log with the prefix `[SPSG Engine]`.
