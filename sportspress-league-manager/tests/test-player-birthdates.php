<?php
/**
 * Standalone tests for SPLM_Player_Birthdates.
 *
 * WordPress and WooCommerce are stubbed; $wpdb is a fake that records queries.
 */

define( 'ABSPATH', __DIR__ );

$GLOBALS['t_post_meta']  = array();
$GLOBALS['t_user_meta']  = array();
$GLOBALS['t_post_date']  = array();
$GLOBALS['t_rows']       = array();
$GLOBALS['t_hpos']       = false;
$GLOBALS['t_primed']     = array();

function get_post_meta( $id, $key, $single = false ) {
	return $GLOBALS['t_post_meta'][ $id ][ $key ] ?? '';
}
function get_user_meta( $id, $key, $single = false ) {
	return $GLOBALS['t_user_meta'][ $id ][ $key ] ?? '';
}
function get_post_field( $field, $id ) {
	return $GLOBALS['t_post_date'][ $id ] ?? '';
}
function _prime_post_caches( $ids ) {
	$GLOBALS['t_primed'][] = array( 'posts', $ids );
}
function update_meta_cache( $type, $ids ) {
	$GLOBALS['t_primed'][] = array( $type, $ids );
}

class Fake_Wpdb {
	public $prefix   = 'wp_';
	public $postmeta = 'wp_postmeta';
	public $posts    = 'wp_posts';
	public $prepared = array();
	public $ran      = array();
	public function prepare( $sql, ...$args ) {
		$args             = is_array( $args[0] ?? null ) ? $args[0] : $args;
		$this->prepared[] = array( $sql, $args );
		return $sql;
	}
	public function get_results( $query ) {
		$this->ran[] = $query;
		return $GLOBALS['t_rows'];
	}
}

require_once __DIR__ . '/../includes/class-player-birthdates.php';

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

function reset_wpdb() {
	$GLOBALS['wpdb'] = new Fake_Wpdb();
	$GLOBALS['t_rows']   = array();
	$GLOBALS['t_primed'] = array();
}
function row( $user, $dob ) {
	return (object) array( 'user_id' => $user, 'dob' => $dob );
}

$GLOBALS['t_post_meta'] = array(
	1 => array( 'sp_user' => '10' ),
	2 => array( 'sp_user' => '20' ),
	3 => array(),
	4 => array( 'sp_user' => 'abc' ),
);
$GLOBALS['t_post_date'] = array(
	1 => '1990-01-01 00:00:00',
	2 => '1991-02-02 00:00:00',
	3 => '1992-03-03 00:00:00',
	4 => '1993-04-04 00:00:00',
);
$GLOBALS['t_user_meta'] = array( 10 => array( 'arl_dob' => '05/05/1985' ) );

// Empty input and non-positive ids: no queries.
reset_wpdb();
assert_test( array() === SPLM_Player_Birthdates::candidates( array() ), 'empty input -> array()' );
assert_test( array() === SPLM_Player_Birthdates::candidates( array( 0, -3 ) ), 'non-positive ids ignored' );
assert_test( array() === $GLOBALS['wpdb']->ran && array() === $GLOBALS['t_primed'], 'empty input runs no queries or priming' );

// WooCommerce absent: no order query.
reset_wpdb();
$out = SPLM_Player_Birthdates::candidates( array( 1, 2, 3, 4 ) );
assert_test( array() === $GLOBALS['wpdb']->ran, 'WooCommerce absent -> no order query' );
assert_test( array( '05/05/1985', '1990-01-01 00:00:00' ) === $out[1], 'user dob then post_date' );
assert_test( array( '1991-02-02 00:00:00' ) === $out[2], 'user without dob -> post_date only' );
assert_test( array( '1992-03-03 00:00:00' ) === $out[3], 'player without sp_user -> only post_date' );
assert_test( array( '1993-04-04 00:00:00' ) === $out[4], 'non-numeric sp_user -> no account' );

// WooCommerce present, postmeta storage.
if ( true ) {
	function wc_get_order() {}
}
reset_wpdb();
$GLOBALS['t_rows'] = array( row( '10', '07/07/1986' ), row( '20', '09/09/1989' ), row( '20', '08/08/1988' ) );
$out = SPLM_Player_Birthdates::candidates( array( 1, 2, 3 ) );
assert_test( array( '05/05/1985', '07/07/1986', '1990-01-01 00:00:00' ) === $out[1], 'user dob AND order dob both present, in D1 order' );
assert_test( array( '09/09/1989', '1991-02-02 00:00:00' ) === $out[2], 'first (newest) order row wins per user' );
assert_test( array( '1992-03-03 00:00:00' ) === $out[3], 'player with no account gets no order dob' );
assert_test( 1 === count( $GLOBALS['wpdb']->ran ), 'exactly one order query' );
assert_test( false !== strpos( $GLOBALS['wpdb']->prepared[0][0], 'wp_postmeta' ) && false !== stripos( $GLOBALS['wpdb']->prepared[0][0], 'ORDER BY' ), 'postmeta path queries postmeta, ordered' );
assert_test( array( '10,20' ) === $GLOBALS['wpdb']->prepared[0][1], 'user ids bound as one value, not interpolated' );
assert_test( 1 === substr_count( $GLOBALS['wpdb']->prepared[0][0], '%s' ) && false === strpos( $GLOBALS['wpdb']->prepared[0][0], '10' ), 'SQL holds a placeholder, never the ids' );

assert_test( in_array( array( 'posts', array( 1, 2, 3 ) ), $GLOBALS['t_primed'], true ), 'posts primed for the whole batch' );
$q = $GLOBALS['wpdb']->prepared[0][0];
assert_test( false !== strpos( $q, "p.post_type IN ( 'shop_order', 'shop_subscription' )" ) && false !== strpos( $q, "p.post_status NOT IN ( 'trash', 'auto-draft', 'draft' )" ), 'postmeta path filters order type and excludes trashed/draft' );

// Query count is independent of player count.
reset_wpdb();
$many = array();
for ( $i = 100; $i < 160; $i++ ) {
	$GLOBALS['t_post_meta'][ $i ] = array( 'sp_user' => (string) $i );
	$many[]                       = $i;
}
SPLM_Player_Birthdates::candidates( $many );
assert_test( 1 === count( $GLOBALS['wpdb']->ran ), 'one order query regardless of player count' );

// No accounts -> no order query at all.
reset_wpdb();
SPLM_Player_Birthdates::candidates( array( 3 ) );
assert_test( array() === $GLOBALS['wpdb']->ran, 'no linked accounts -> no order query' );

// HPOS path.
// Namespaced stub via eval: a namespace block cannot share this file with global code.
eval( 'namespace Automattic\\WooCommerce\\Utilities; class OrderUtil { public static function custom_orders_table_usage_is_enabled() { return true; } }' );
reset_wpdb();
$GLOBALS['t_rows'] = array( row( '20', '09/09/1989' ) );
$out               = SPLM_Player_Birthdates::candidates( array( 1, 2 ) );
$sql               = $GLOBALS['wpdb']->prepared[0][0] ?? '';
assert_test( false !== strpos( $sql, 'wp_wc_orders' ) && false !== strpos( $sql, 'wp_wc_orders_meta' ), 'HPOS path queries wc_orders / wc_orders_meta' );
assert_test( false === strpos( $sql, 'wp_postmeta' ) && 1 === count( $GLOBALS['wpdb']->ran ), 'HPOS path does not also query postmeta' );
assert_test( false !== strpos( $sql, "o.type IN ( 'shop_order', 'shop_subscription' )" ) && false !== strpos( $sql, "o.status NOT IN ( 'trash', 'auto-draft', 'draft' )" ), 'HPOS path filters order type and excludes trashed/draft' );
assert_test( array( '09/09/1989', '1991-02-02 00:00:00' ) === $out[2], 'HPOS order dob in D1 order' );

echo "\n=== Results ===\n\n";
echo "Passed: {$passed}\nFailed: {$failed}\n";
exit( $failed > 0 ? 1 : 0 );
