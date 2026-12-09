<?php
/**
 * Standalone tests for SPLM_Leaders_REST::build_payload().
 *
 * WordPress functions and the birthdate lookup are stubbed.
 */

define( 'ABSPATH', __DIR__ );
define( 'WEEK_IN_SECONDS', 604800 );
define( 'DAY_IN_SECONDS', 86400 );

function wp_json_encode( $data ) {
	return json_encode( $data );
}
function current_time( $type ) {
	return '2025-10-20';
}
function absint( $value ) {
	return abs( (int) $value );
}

class SPLM_Player_Birthdates {
	public static function candidates( array $player_ids ): array {
		$dobs = array(
			1 => array( '31/08/1990' ),
			2 => array( '01/01/1985' ),
			3 => array( '15/06/1995' ),
			4 => array( '02/02/1980' ),
			5 => array( '09/09/1992' ),
			9 => array( '01/01/1960' ),
		);
		return array_intersect_key( $dobs, array_flip( $player_ids ) );
	}
}

require_once __DIR__ . '/../includes/class-leaders.php';
require_once __DIR__ . '/../includes/class-team-ages.php';
require_once __DIR__ . '/../includes/class-player-stats-aggregator.php';
require_once __DIR__ . '/../includes/class-leaders-rest.php';

$passed = 0;
$failed = 0;

function assert_test( $condition, $message ) {
	global $passed, $failed;
	if ( $condition ) {
		echo "✓ PASS: {$message}\n";
		$passed++;
	} else {
		echo "✗ FAIL: {$message}\n";
		$failed++;
	}
}

function fixture_player( $name, $team_id, $div_id, $gp, $g, $a ) {
	$totals = array( 'gp' => $gp, 'g' => $g, 'a' => $a, 'pim' => 0 );
	return array(
		'name'     => $name,
		'team'     => 'Team ' . $team_id,
		'team_id'  => $team_id,
		'div_id'   => $div_id,
		'div_name' => 'Division ' . $div_id,
		'totals'   => $totals,
		'weeks'    => array( '2025-09-08' => $totals ),
	);
}

$players = array(
	1 => fixture_player( 'Alice', 10, 5, 10, 5, 5 ),
	2 => fixture_player( 'Bob', 10, 5, 8, 4, 3 ),
	3 => fixture_player( 'Cara', 10, 5, 10, 2, 2 ),
	4 => fixture_player( 'Dan', 10, 5, 6, 1, 1 ),
	5 => fixture_player( 'Eve', 10, 5, 10, 3, 3 ),
	6 => fixture_player( 'Fay', 20, 7, 4, 2, 2 ),
);

$season  = (object) array( 'term_id' => 3, 'name' => '2025-26' );
$scope   = array( 'window_weeks' => 0, 'include_playoffs' => false, 'division' => 0 );
$payload = SPLM_Leaders_REST::build_payload( $season, $players, 10, $scope );

echo "\n=== build_payload() ===\n\n";

assert_test( isset( $payload['overall']['ppg'] ), 'overall has a ppg board' );
assert_test( 'Alice' === $payload['overall']['ppg'][0]['player'], 'overall ppg is ranked (Alice 1.0 PPG first)' );
assert_test( 2 === count( $payload['divisions'] ) && isset( $payload['divisions'][0]['leaders']['ppg'], $payload['divisions'][1]['leaders']['ppg'] ), 'each division has a ppg board' );
assert_test( 5 === $payload['scope']['ppg_min_gp']['overall'], 'overall ppg qualifier is ceil(50% of median GP)' );
assert_test( 5 === $payload['scope']['ppg_min_gp']['divisions']->{5}, 'division 5 qualifier' );
assert_test( 2 === $payload['scope']['ppg_min_gp']['divisions']->{7}, 'division 7 qualifier' );
assert_test( isset( $payload['team_ages']['teams'], $payload['team_ages']['league'], $payload['team_ages']['as_of'] ), 'team_ages has teams, league and as_of' );
assert_test( '2025-09-08' === $payload['team_ages']['as_of'], 'age reference is the season start' );
assert_test( null !== $payload['team_ages']['teams'][0]['average_age'], 'team of 5 with known DOBs has an average' );
assert_test( ! preg_match( '/dob|birth/i', wp_json_encode( $payload ) ), 'privacy guard: no dob/birth keys in the payload' );
assert_test( false === strpos( wp_json_encode( $payload ), '31/08/1990' ), 'no raw DOB string leaks into the payload' );

echo "\n--- window and division scope ---\n\n";

$windowed = SPLM_Leaders_REST::build_payload( $season, $players, 10, array_merge( $scope, array( 'window_weeks' => 1 ) ) );
assert_test( $payload['team_ages'] === $windowed['team_ages'], 'team ages ignore window_weeks' );

$only_7 = SPLM_Leaders_REST::build_payload( $season, $players, 10, array_merge( $scope, array( 'division' => 7 ) ) );
assert_test( 1 === count( $only_7['team_ages']['teams'] ) && 20 === $only_7['team_ages']['teams'][0]['team_id'], 'team ages honour the division filter' );
assert_test( '2025-09-08' === $only_7['team_ages']['as_of'], 'reference date comes from the full set, not the division' );

echo "\n--- team ages ignore the playoff toggle ---\n\n";

$with_spare = $players + array( 7 => fixture_player( 'Gus', 20, 7, 1, 0, 0 ) );
$po_scope   = array_merge( $scope, array( 'include_playoffs' => true ) );
$po_payload = SPLM_Leaders_REST::build_payload( $season, $with_spare, 10, $po_scope, $players );
assert_test( $payload['team_ages'] === $po_payload['team_ages'], 'team ages identical with include_playoffs on, given the regular-season set' );
$po_default = SPLM_Leaders_REST::build_payload( $season, $with_spare, 10, $po_scope );
assert_test( $po_default['team_ages'] !== $po_payload['team_ages'], 'without a regular-season set the board set is used (control)' );

echo "\n--- team ages ignore a playoff-only earlier week ---\n\n";

$early         = $players;
$early[1]['weeks'] = array( '2025-08-25' => $early[1]['totals'] ) + $early[1]['weeks'];
$early_off     = SPLM_Leaders_REST::build_payload( $season, $players, 10, $scope, $players );
$early_on      = SPLM_Leaders_REST::build_payload( $season, $early, 10, $po_scope, $players );
assert_test( '2025-09-08' === $early_on['team_ages']['as_of'], 'age reference is the regular-season start, not the earlier playoff week' );
assert_test( $early_off['team_ages'] === $early_on['team_ages'], 'team ages identical with include_playoffs on/off when a playoff week is earlier' );

echo "\n--- division-scoped league row hides hidden teams ---\n\n";

$div_players = $players + array( 9 => fixture_player( 'Ian', 30, 5, 2, 0, 0 ) );
$div_only_5  = SPLM_Leaders_REST::build_payload( $season, $div_players, 10, array_merge( $scope, array( 'division' => 5 ) ) );
$div_league  = $div_only_5['team_ages']['league'];
$team_10     = array_column( $div_only_5['team_ages']['teams'], null, 'team_id' )[10];
assert_test( $team_10['average_age'] === $div_league['average_age'] && 5 === $div_league['known'] && 6 === $div_league['players'], 'division league row excludes a hidden team ages' );

$empty = SPLM_Leaders_REST::build_payload( $season, array(), 10, $scope );
assert_test( '{}' === json_encode( $empty['scope']['ppg_min_gp']['divisions'] ), 'empty divisions encode as a JSON object' );

echo "\nPassed: {$passed}, Failed: {$failed}\n";
exit( $failed > 0 ? 1 : 0 );
