<?php
/**
 * Standalone tests for SPLM_Team_Ages.
 *
 * Pure age maths over raw DOB candidates — no WordPress needed.
 */

define( 'ABSPATH', __DIR__ );

require_once __DIR__ . '/../includes/class-team-ages.php';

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

$ref = '2025-09-08';

// parse_dob.
assert_test( '1990-05-23' === SPLM_Team_Ages::parse_dob( '23/05/1990' ), 'parses dd/mm/yyyy' );
assert_test( '1990-05-23' === SPLM_Team_Ages::parse_dob( '1990-05-23' ), 'parses yyyy-mm-dd' );
assert_test( '1990-05-23' === SPLM_Team_Ages::parse_dob( ' 1990-05-23 14:03:59 ' ), 'parses post_date form, ignoring time, trimming' );
assert_test( null === SPLM_Team_Ages::parse_dob( '31/02/1990' ), 'rejects 31/02/1990' );
assert_test( null === SPLM_Team_Ages::parse_dob( 'May 23, 2974' ), 'rejects prose date' );
assert_test( null === SPLM_Team_Ages::parse_dob( '197512-12-12' ), 'rejects malformed year' );
assert_test( null === SPLM_Team_Ages::age_on( '0001-09-25', $ref ), '0001-09-25 has no plausible age' );
assert_test( null === SPLM_Team_Ages::parse_dob( '' ), 'rejects empty string' );
assert_test( null === SPLM_Team_Ages::parse_dob( '1990-02-30' ), 'rejects 1990-02-30' );

// age_on.
assert_test( 35 === SPLM_Team_Ages::age_on( '1990-09-08', $ref ), 'birthday today counts' );
assert_test( 34 === SPLM_Team_Ages::age_on( '1990-09-09', $ref ), 'birthday tomorrow -> one less' );
assert_test( 32 === SPLM_Team_Ages::age_on( '1992-02-29', '2025-02-28' ), 'leap-day DOB: day before the non-leap birthday' );
assert_test( 33 === SPLM_Team_Ages::age_on( '1992-02-29', '2025-03-01' ), 'leap-day DOB: counts a year on 1 March' );
assert_test( 35 === SPLM_Team_Ages::age_on( '1990-05-23', $ref ), 'birthday earlier in year' );
assert_test( null === SPLM_Team_Ages::age_on( '2019-03-01', $ref ), 'a 2019 post_date is under 16' );
assert_test( 16 === SPLM_Team_Ages::age_on( '2009-09-08', $ref ), '16 is accepted' );
assert_test( null === SPLM_Team_Ages::age_on( '2009-09-09', $ref ), '15 is rejected' );
assert_test( 90 === SPLM_Team_Ages::age_on( '1935-09-08', $ref ), '90 is accepted' );
assert_test( 90 === SPLM_Team_Ages::age_on( '1935-09-07', $ref ), 'a day past the 90th birthday is still 90' );
assert_test( null === SPLM_Team_Ages::age_on( '1934-09-08', $ref ), '91 is rejected' );
assert_test( null === SPLM_Team_Ages::age_on( 'garbage', $ref ), 'unparseable dob -> null' );

// pick.
assert_test( '1990-05-23' === SPLM_Team_Ages::pick( array( '', '23/05/1990', '1980-01-01' ), $ref ), 'pick takes first plausible candidate' );
assert_test( '1985-01-01' === SPLM_Team_Ages::pick( array( '2019-03-01 10:00:00', '1985-01-01' ), $ref ), 'pick skips implausible creation-date style candidate' );
assert_test( null === SPLM_Team_Ages::pick( array( '2019-03-01 10:00:00' ), $ref ), 'pick returns null when none plausible' );
assert_test( null === SPLM_Team_Ages::pick( array(), $ref ), 'pick on empty list is null' );

// summarise.
function tp( $name, $team_id, $team, $div_id, $div ) {
	return array(
		'name'     => $name,
		'team'     => $team,
		'team_id'  => $team_id,
		'div_id'   => $div_id,
		'div_name' => $div,
		'weeks'    => array(),
		'totals'   => array( 'gp' => 1 ),
	);
}

$players = array();
$dobs    = array();
$pid     = 1;
// Team 1 "Beta" div 5: 5 known aged 30 (1995-01-01), 1 unknown.
for ( $i = 0; $i < 5; $i++ ) {
	$players[ $pid ] = tp( 'B' . $i, 1, 'Beta', 5, 'Division 1' );
	$dobs[ $pid ]    = array( '1995-01-01' );
	$pid++;
}
$players[ $pid ] = tp( 'Bx', 1, 'Beta', 5, 'Division 1' );
$pid++;
// Team 2 "Alpha" div 5: 5 known aged 40 (1985-01-01).
for ( $i = 0; $i < 5; $i++ ) {
	$players[ $pid ] = tp( 'A' . $i, 2, 'Alpha', 5, 'Division 1' );
	$dobs[ $pid ]    = array( '01/01/1985' );
	$pid++;
}
// Team 3 "Gamma" div 7: only 4 known.
for ( $i = 0; $i < 4; $i++ ) {
	$players[ $pid ] = tp( 'G' . $i, 3, 'Gamma', 7, 'Division 2' );
	$dobs[ $pid ]    = array( '1980-01-01' );
	$pid++;
}
// Team 4 "Delta" div 7: 5 known, ages 30 and 41 mix -> mean 35.5? use 3x1995 (30) + 2x1984 (41) => 34.4.
for ( $i = 0; $i < 3; $i++ ) {
	$players[ $pid ] = tp( 'D' . $i, 4, 'Delta', 7, 'Division 2' );
	$dobs[ $pid ]    = array( '', '1995-01-01' );
	$pid++;
}
for ( $i = 0; $i < 2; $i++ ) {
	$players[ $pid ] = tp( 'E' . $i, 4, 'Delta', 7, 'Division 2' );
	$dobs[ $pid ]    = array( '1984-01-01 09:00:00' );
	$pid++;
}
// Team 0 players are skipped.
$players[ $pid ] = tp( 'Free', 0, '', 0, '' );
$dobs[ $pid ]    = array( '1990-01-01' );
$pid++;
// Team -1 (SportsPress "no team") is skipped too.
$players[ $pid ] = tp( 'NoTeam', -1, '', 0, '' );
$dobs[ $pid ]    = array( '1991-01-01' );

$out = SPLM_Team_Ages::summarise( $players, $dobs, $ref );
assert_test( array( 'teams', 'league', 'as_of' ) === array_keys( $out ), 'summarise returns teams/league/as_of' );
assert_test( $ref === $out['as_of'], 'as_of echoes the reference date' );
assert_test( array( 'Alpha', 'Delta', 'Beta', 'Gamma' ) === array_column( $out['teams'], 'team' ), 'sorted oldest first, null average last' );
$by = array_column( $out['teams'], null, 'team' );
assert_test( 40.0 === $by['Alpha']['average_age'] && is_float( $by['Alpha']['average_age'] ), 'Alpha average is float 40.0' );
assert_test( 34.4 === $by['Delta']['average_age'], 'Delta average rounded to one decimal (34.4)' );
assert_test( 30.0 === $by['Beta']['average_age'] && 5 === $by['Beta']['known'] && 6 === $by['Beta']['players'], 'Beta counts 5 known of 6' );
assert_test( null === $by['Gamma']['average_age'] && 4 === $by['Gamma']['known'] && 4 === $by['Gamma']['players'], 'team with 4 known -> null average' );
assert_test(
	array( 'team_id', 'team', 'division_id', 'division', 'average_age', 'known', 'players' ) === array_keys( $by['Alpha'] ),
	'team entry has the contract keys'
);
assert_test( 2 === $by['Alpha']['team_id'] && 5 === $by['Alpha']['division_id'] && 'Division 1' === $by['Alpha']['division'], 'ids and names carried over' );
assert_test( 4 === count( $out['teams'] ), 'team 0 and team -1 skipped (no team_id <= 0 row)' );
$league_exp = round( ( 5 * 30 + 5 * 40 + 3 * 30 + 2 * 41 ) / 15, 1 );
assert_test( 15 === $out['league']['known'] && 20 === $out['league']['players'], 'league known counts published teams only; players excludes team 0 and team -1' );
assert_test( $league_exp === $out['league']['average_age'], 'league average over published teams only (' . $league_exp . ')' );

// Division filter input respected.
$subset = array_filter( $players, fn( $p ) => 7 === $p['div_id'] );
$sub    = SPLM_Team_Ages::summarise( $subset, $dobs, $ref );
assert_test( array( 'Delta', 'Gamma' ) === array_column( $sub['teams'], 'team' ), 'subset yields only that division teams' );
assert_test( 5 === $sub['league']['known'] && 9 === $sub['league']['players'], 'league row computed from the subset only (Gamma hidden)' );

// Privacy: the league row must not include players on teams whose own average is hidden.
$priv_p = array();
$priv_d = array();
for ( $i = 0; $i < 5; $i++ ) {
	$priv_p[ 100 + $i ] = tp( 'A' . $i, 41, 'PubA', 1, 'D' );
	$priv_d[ 100 + $i ] = array( '1995-01-01' ); // 30.
}
$priv_p[200] = tp( 'Lone', 42, 'HiddenB', 1, 'D' );
$priv_d[200] = array( '1980-01-01' ); // 45.
$priv = SPLM_Team_Ages::summarise( $priv_p, $priv_d, $ref );
assert_test( 30.0 === $priv['league']['average_age'] && 5 === $priv['league']['known'], 'league excludes a hidden team (30.0 over 5 known, not 32.5 over 6)' );
assert_test( 6 === $priv['league']['players'], 'league players still counts every player with a team' );

// Two published teams plus one hidden team.
$priv_p2 = $priv_p;
$priv_d2 = $priv_d;
for ( $i = 0; $i < 5; $i++ ) {
	$priv_p2[ 300 + $i ] = tp( 'C' . $i, 43, 'PubC', 1, 'D' );
	$priv_d2[ 300 + $i ] = array( '1985-01-01' ); // 40.
}
$priv2 = SPLM_Team_Ages::summarise( $priv_p2, $priv_d2, $ref );
assert_test( 35.0 === $priv2['league']['average_age'] && 10 === $priv2['league']['known'] && 11 === $priv2['league']['players'], 'league averages only the two published teams (35.0, 10 known, 11 players)' );

// Only hidden teams -> null league average, known 0.
$priv3 = SPLM_Team_Ages::summarise( array_slice( $priv_p, 0, 3, true ), $priv_d, $ref );
assert_test( null === $priv3['league']['average_age'] && 0 === $priv3['league']['known'], 'no published team -> null league average and 0 known' );

// Small league -> null league average.
$few = SPLM_Team_Ages::summarise( array_slice( $players, 0, 3, true ), $dobs, $ref );
assert_test( null === $few['league']['average_age'] && 0 === $few['league']['known'], 'league with no published team -> null' );

// Tie ordering by name; nulls by name.
$tie = array();
$td  = array();
$n   = 1;
foreach ( array( 'zed' => 8, 'Amy' => 9 ) as $nm => $tid ) {
	for ( $i = 0; $i < 5; $i++ ) {
		$tie[ $n ] = tp( 'p' . $n, $tid, $nm, 1, 'D' );
		$td[ $n ]  = array( '1990-01-01' );
		$n++;
	}
}
$tr = SPLM_Team_Ages::summarise( $tie, $td, $ref );
assert_test( array( 'Amy', 'zed' ) === array_column( $tr['teams'], 'team' ), 'ties sorted by name case-insensitively' );

// Privacy: no DOB or individual age anywhere in output.
$json = json_encode( $out );
assert_test( false === strpos( $json, '1995' ) && false === strpos( $json, '1985' ), 'output contains no DOB' );
assert_test( 0 === count( array_filter( $out['teams'], fn( $t ) => isset( $t['age'] ) || isset( $t['dob'] ) ) ), 'no individual age keys' );

echo "\n=== Results ===\n\n";
echo "Passed: {$passed}\nFailed: {$failed}\n";
exit( $failed > 0 ? 1 : 0 );
