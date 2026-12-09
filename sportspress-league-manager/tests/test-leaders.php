<?php
/**
 * Standalone tests for SPLM_Leaders.
 *
 * Pure ranking over already-aggregated totals — no WordPress needed.
 */

define( 'ABSPATH', __DIR__ );

require_once __DIR__ . '/../includes/class-leaders.php';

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

function player( $name, $div_id, $div_name, $gp, $g, $a, $pim ) {
	return array(
		'name'     => $name,
		'team'     => 'Team ' . $name,
		'team_id'  => 1,
		'div_id'   => $div_id,
		'div_name' => $div_name,
		'totals'   => array( 'gp' => $gp, 'g' => $g, 'a' => $a, 'pim' => $pim ),
	);
}

$players = array(
	10 => player( 'Alice', 5, 'Division 1', 18, 12, 9, 4 ),   // p = 21
	11 => player( 'Bob', 5, 'Division 1', 18, 15, 2, 20 ),    // p = 17
	12 => player( 'Cara', 7, 'Division 2', 16, 3, 20, 0 ),    // p = 23
	13 => player( 'Dan', 7, 'Division 2', 4, 0, 0, 0 ),       // nothing
);

echo "\n=== rank() ===\n\n";

$ranked = SPLM_Leaders::rank( $players, SPLM_Leaders::STAT_KEYS, 10 );

assert_test(
	array( 'Cara', 'Alice', 'Bob' ) === array_column( $ranked['p'], 'player' ),
	'points rank descending and are derived as g + a'
);
assert_test( 23 === $ranked['p'][0]['value'], 'top points value is g + a, not a stored field' );
assert_test(
	array( 'Bob', 'Alice', 'Cara' ) === array_column( $ranked['g'], 'player' ),
	'goals rank independently of points'
);
assert_test( 'Bob' === $ranked['pim'][0]['player'] && 20 === $ranked['pim'][0]['value'], 'PIM leader is the most-penalised player' );
assert_test( 2 === count( $ranked['pim'] ), 'players with zero in a category are excluded from that board (Cara and Dan have no PIM)' );
assert_test(
	! in_array( 'Dan', array_column( $ranked['p'], 'player' ), true ),
	'a player with no production appears on no board'
);
assert_test( 18 === $ranked['p'][1]['gp'], 'games played travels with each row' );
assert_test( 'Division 1' === $ranked['p'][1]['division'], 'row carries the division name' );
assert_test( 10 === $ranked['p'][1]['player_id'], 'row carries the player id' );

echo "\n--- ties and limits ---\n\n";

$tied = array(
	20 => player( 'Zoe', 5, 'Division 1', 10, 5, 0, 0 ),
	21 => player( 'Adam', 5, 'Division 1', 10, 5, 0, 0 ),
);
$tie_ranked = SPLM_Leaders::rank( $tied, array( 'g' ), 10 );
assert_test(
	array( 'Adam', 'Zoe' ) === array_column( $tie_ranked['g'], 'player' ),
	'ties break alphabetically so the order is deterministic between requests'
);

$limited = SPLM_Leaders::rank( $players, array( 'p' ), 2 );
assert_test( 2 === count( $limited['p'] ), 'limit slices the board' );
assert_test( 'Cara' === $limited['p'][0]['player'], 'limit keeps the top of the board, not the bottom' );

$zero_limit = SPLM_Leaders::rank( $players, array( 'p' ), 0 );
assert_test( 1 === count( $zero_limit['p'] ), 'a zero limit is coerced to 1 rather than emptying the board' );

$empty = SPLM_Leaders::rank( array(), SPLM_Leaders::STAT_KEYS, 10 );
assert_test(
	array( 'p', 'g', 'a', 'pim' ) === array_keys( $empty ),
	'every requested key is present even with no players, so the client never branches on missing keys'
);
assert_test( array() === $empty['g'], 'empty input yields empty boards' );

echo "\n=== by_division() ===\n\n";

$divs = SPLM_Leaders::by_division( $players, SPLM_Leaders::STAT_KEYS, 10 );

assert_test( 2 === count( $divs ), 'one entry per division that has players' );
assert_test( 'Division 1' === $divs[0]['name'], 'divisions sort by the number in their name' );
assert_test( 5 === $divs[0]['id'], 'division id is carried' );
assert_test(
	array( 'Alice', 'Bob' ) === array_column( $divs[0]['leaders']['p'], 'player' ),
	'a division board contains only that division\'s players'
);
assert_test(
	array( 'Cara' ) === array_column( $divs[1]['leaders']['p'], 'player' ),
	'the second division board is independent'
);

$unassigned = SPLM_Leaders::by_division( array( 30 => player( 'Eve', 0, '', 5, 2, 2, 0 ) ), array( 'p' ), 10 );
assert_test( array() === $unassigned, 'players with no division produce no division board' );

echo "\n=== rank_ppg() ===\n\n";

$ppg_players = array(
	40 => player( 'Hank', 5, 'Division 1', 14, 10, 10, 0 ),  // 20 / 14 = 1.43
	41 => player( 'Ivy', 5, 'Division 1', 7, 5, 5, 0 ),      // 10 / 7 = 1.43, fewer GP
	42 => player( 'Jo', 5, 'Division 1', 1, 2, 1, 0 ),       // 3 / 1 = 3.00 but a 1 GP spare
	43 => player( 'Kim', 5, 'Division 1', 14, 0, 0, 4 ),     // no points
	44 => player( 'Lee', 5, 'Division 1', 13, 7, 7, 0 ),     // 14 / 13 = 1.08
);
$ppg = SPLM_Leaders::rank_ppg( $ppg_players, 10 );

assert_test( 7 === $ppg['min_gp'], 'min_gp is ceil(50% of the median GP): median 13 -> 7' );
assert_test(
	array( 'Hank', 'Ivy', 'Lee' ) === array_column( $ppg['rows'], 'player' ),
	'a 1-GP spare with 3 points and a zero-point player are excluded; equal PPG ties break to higher GP'
);
assert_test( 1.43 === $ppg['rows'][0]['value'] && is_float( $ppg['rows'][0]['value'] ), 'value is a float rounded to 2 dp' );
assert_test( 20 === $ppg['rows'][0]['points'] && 14 === $ppg['rows'][0]['gp'], 'row carries points and gp as ints' );
assert_test( 'Division 1' === $ppg['rows'][0]['division'] && 40 === $ppg['rows'][0]['player_id'], 'row carries division and player id' );

$odd = SPLM_Leaders::rank_ppg( array( 1 => player( 'Odd', 5, 'Division 1', 9, 3, 3, 0 ) ), 10 );
assert_test( 5 === $odd['min_gp'], 'a lone player is the median; the threshold rounds up: 9 -> 5' );

$edge = SPLM_Leaders::rank_ppg(
	array(
		1 => player( 'Full', 5, 'Division 1', 10, 5, 5, 0 ),
		2 => player( 'Full2', 5, 'Division 1', 10, 4, 4, 0 ),
		3 => player( 'Full3', 5, 'Division 1', 10, 3, 3, 0 ),
		4 => player( 'Half', 5, 'Division 1', 5, 5, 5, 0 ),
		5 => player( 'Under', 5, 'Division 1', 4, 5, 5, 0 ),
	),
	10
);
assert_test( 5 === $edge['min_gp'], 'median 10 -> min_gp 5' );
assert_test( array( 'Half', 'Full', 'Full2', 'Full3' ) === array_column( $edge['rows'], 'player' ), 'a player exactly at the threshold qualifies, one below does not' );

$even = SPLM_Leaders::rank_ppg(
	array(
		1 => player( 'A', 5, 'Division 1', 4, 1, 1, 0 ),
		2 => player( 'B', 5, 'Division 1', 5, 1, 1, 0 ),
		3 => player( 'C', 5, 'Division 1', 10, 1, 1, 0 ),
		4 => player( 'D', 5, 'Division 1', 11, 1, 1, 0 ),
	),
	10
);
assert_test( 4 === $even['min_gp'], 'even count: median is the mean of the middle two (7.5), halved and rounded up: 4' );

$outlier_players = array();
for ( $i = 1; $i <= 10; $i++ ) {
	$outlier_players[ $i ] = player( 'Reg' . $i, 5, 'Division 1', 20, 10, 10, 0 );
}
$outlier_players[11] = player( 'Spare', 5, 'Division 1', 57, 10, 10, 0 );
$outlier             = SPLM_Leaders::rank_ppg( $outlier_players, 20 );
assert_test( 10 === $outlier['min_gp'], 'a 57-GP multi-team spare does not drag the qualifier up: median 20 -> 10' );
assert_test( 11 === count( $outlier['rows'] ), 'the 20-GP players all qualify alongside the outlier' );

$zero_ignored = SPLM_Leaders::rank_ppg(
	array(
		1 => player( 'Rebased', 5, 'Division 1', 0, 0, 0, 0 ),
		2 => player( 'Real', 5, 'Division 1', 8, 4, 4, 0 ),
	),
	10
);
assert_test( 4 === $zero_ignored['min_gp'], 'players with 0 GP are left out of the median' );

$name_tie = SPLM_Leaders::rank_ppg(
	array(
		1 => player( 'Zed', 5, 'Division 1', 10, 5, 5, 0 ),
		2 => player( 'Amy', 5, 'Division 1', 10, 5, 5, 0 ),
	),
	10
);
assert_test( array( 'Amy', 'Zed' ) === array_column( $name_tie['rows'], 'player' ), 'equal value and GP fall back to name' );

$ppg_limited = SPLM_Leaders::rank_ppg( $ppg_players, 1 );
assert_test( 1 === count( $ppg_limited['rows'] ), 'limit slices the PPG board' );

$ppg_empty = SPLM_Leaders::rank_ppg( array(), 10 );
assert_test( array() === $ppg_empty['rows'] && 0 === $ppg_empty['min_gp'], 'empty input yields no rows and min_gp 0' );

$ppg_zero_gp = SPLM_Leaders::rank_ppg( array( 1 => player( 'Rebased', 5, 'Division 1', 0, 3, 2, 0 ) ), 10 );
assert_test( array() === $ppg_zero_gp['rows'] && 0 === $ppg_zero_gp['min_gp'], 'window-rebased totals with gp 0 never divide by zero' );

echo "\n--- PPG per division ---\n\n";

$ppg_divs = SPLM_Leaders::by_division(
	array(
		50 => player( 'Ann', 5, 'Division 1', 20, 10, 10, 0 ),
		51 => player( 'Bea', 7, 'Division 2', 6, 3, 3, 0 ),
		52 => player( 'Cat', 7, 'Division 2', 1, 3, 3, 0 ),
	),
	SPLM_Leaders::STAT_KEYS,
	10
);
assert_test( 10 === $ppg_divs[0]['ppg_min_gp'] && 2 === $ppg_divs[1]['ppg_min_gp'], 'each division computes its own min_gp' );
assert_test( array( 'Bea' ) === array_column( $ppg_divs[1]['leaders']['ppg'], 'player' ), 'division PPG board applies the division qualifier' );
assert_test( array( 'p', 'g', 'a', 'pim', 'ppg' ) === array_keys( $ppg_divs[0]['leaders'] ), 'division leaders gain a ppg board after the stat boards' );
assert_test( array( 'p', 'g', 'a', 'pim' ) === SPLM_Leaders::STAT_KEYS, 'STAT_KEYS is unchanged' );

echo "\n=== Results ===\n\n";
echo "Passed: {$passed}\nFailed: {$failed}\n";
exit( $failed > 0 ? 1 : 0 );
