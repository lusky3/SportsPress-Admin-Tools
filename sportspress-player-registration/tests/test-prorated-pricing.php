<?php
/**
 * Standalone tests for SPPR_Prorated_Pricing.
 *
 * The worked example from the request this feature was built for: 18 total
 * game-dates at $180 regular price, 3 remaining -> $30. Also covers: not
 * tagged, no season match, no schedule yet (never discount blind), season
 * fully elapsed (floor at one game's worth), and the sale-price slot only
 * activating when there's an actual discount.
 *
 * Usage: php test-prorated-pricing.php
 */

define( 'ABSPATH', dirname( __FILE__ ) . '/' );
if ( ! defined( 'DAY_IN_SECONDS' ) ) {
	define( 'DAY_IN_SECONDS', 86400 );
}
if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
	define( 'HOUR_IN_SECONDS', 3600 );
}

// ---------------------------------------------------------------------------
// Mock state
// ---------------------------------------------------------------------------

$GLOBALS['pp_test_today']        = '2026-11-15';
$GLOBALS['pp_test_product_tags'] = array(); // product_id => array( tag names )
$GLOBALS['pp_test_product_cats'] = array(); // product_id => array( cat names )
$GLOBALS['pp_test_titles']       = array(); // product_id => title
$GLOBALS['pp_test_season_terms'] = array(); // season code => term_id
$GLOBALS['pp_test_event_dates']  = array(); // term_id => array( 'Y-m-d', ... )
$GLOBALS['pp_test_transients']   = array();
$GLOBALS['pp_test_calendars']    = array(); // option value for sppr_proration_calendars

if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( ...$args ) {}
}

$GLOBALS['pp_test_options']  = array();
$GLOBALS['pp_test_actions']  = array();
$GLOBALS['pp_test_errors']   = array();
$GLOBALS['pp_test_post_type'] = array();
if ( ! function_exists( 'get_option' ) ) {
	function get_option( $name, $default = false ) {
		if ( 'sppr_proration_calendars' === $name ) {
			return $GLOBALS['pp_test_calendars'];
		}
		return $GLOBALS['pp_test_options'][ $name ] ?? $default;
	}
}
if ( ! function_exists( 'update_option' ) ) {
	function update_option( $name, $value ) {
		$GLOBALS['pp_test_options'][ $name ] = $value;
		return true;
	}
}
if ( ! function_exists( 'add_action' ) ) {
	function add_action( $hook, $cb, $prio = 10, $args = 1 ) {
		$GLOBALS['pp_test_actions'][ $hook ][] = $cb;
	}
}
if ( ! function_exists( 'wp_rand' ) ) {
	function wp_rand() {
		return mt_rand();
	}
}
if ( ! function_exists( 'get_post_type' ) ) {
	function get_post_type( $id ) {
		return $GLOBALS['pp_test_post_type'][ $id ] ?? false;
	}
}
if ( ! function_exists( '__' ) ) {
	function __( $t, $d = '' ) {
		return $t;
	}
}
if ( ! function_exists( 'add_settings_error' ) ) {
	function add_settings_error( $setting, $code, $message, $type = 'error' ) {
		$GLOBALS['pp_test_errors'][] = array( $code, $message, $type );
	}
}

if ( ! function_exists( 'current_time' ) ) {
	function current_time( $type = 'mysql' ) {
		return $GLOBALS['pp_test_today'];
	}
}

if ( ! function_exists( 'get_the_title' ) ) {
	function get_the_title( $id ) {
		return $GLOBALS['pp_test_titles'][ $id ] ?? '';
	}
}

if ( ! function_exists( 'wp_get_post_terms' ) ) {
	function wp_get_post_terms( $id, $taxonomy, $args = array() ) {
		if ( 'product_tag' === $taxonomy ) {
			$names = $GLOBALS['pp_test_product_tags'][ $id ] ?? array();
			return ( 'names' === ( $args['fields'] ?? '' ) )
				? $names
				: array_map( function ( $n ) { return (object) array( 'name' => $n ); }, $names );
		}
		if ( 'product_cat' === $taxonomy ) {
			$names = $GLOBALS['pp_test_product_cats'][ $id ] ?? array();
			return array_map( function ( $n ) { return (object) array( 'name' => $n ); }, $names );
		}
		return array();
	}
}

if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		public function __construct( $code = '', $message = '' ) {}
	}
}
if ( ! function_exists( 'is_wp_error' ) ) {
	function is_wp_error( $thing ) { return $thing instanceof WP_Error; }
}

if ( ! function_exists( 'get_term_by' ) ) {
	function get_term_by( $field, $value, $taxonomy ) {
		if ( 'name' === $field && 'sp_season' === $taxonomy && isset( $GLOBALS['pp_test_season_terms'][ $value ] ) ) {
			return (object) array( 'term_id' => $GLOBALS['pp_test_season_terms'][ $value ], 'name' => $value );
		}
		return false;
	}
}

$GLOBALS['pp_test_get_posts_calls'] = array();

if ( ! function_exists( 'get_posts' ) ) {
	// Models the ONE piece of real WordPress behaviour this class depends
	// on getting right: a post inserted with post_date in the future is
	// silently downgraded to post_status 'future' (confirmed live on
	// staging), not 'publish', until its own date arrives. Each fixture
	// date's status is derived the same way real WP would produce it, and
	// only returned when the caller's post_status arg actually includes
	// that status -- so a regression back to 'post_status' => 'publish'
	// alone would silently drop every not-yet-elapsed date again, exactly
	// as it did for real.
	function get_posts( $args ) {
		$GLOBALS['pp_test_get_posts_calls'][] = $args;

		$term_id = null;
		foreach ( (array) ( $args['tax_query'] ?? array() ) as $clause ) {
			if ( ( $clause['taxonomy'] ?? '' ) === 'sp_season' ) {
				$term_id = $clause['terms'];
			}
		}
		if ( null === $term_id || empty( $GLOBALS['pp_test_event_dates'][ $term_id ] ) ) {
			return array();
		}

		$wanted_statuses = (array) ( $args['post_status'] ?? array( 'publish' ) );
		$today           = $GLOBALS['pp_test_today'];
		$ids             = array();
		foreach ( $GLOBALS['pp_test_event_dates'][ $term_id ] as $id => $date ) {
			$status = ( $date >= $today ) ? 'future' : 'publish';
			if ( in_array( $status, $wanted_statuses, true ) ) {
				$ids[] = $id;
			}
		}
		return $ids;
	}
}

if ( ! function_exists( 'get_post_field' ) ) {
	function get_post_field( $field, $id ) {
		foreach ( $GLOBALS['pp_test_event_dates'] as $dates_by_fake_id ) {
			if ( isset( $dates_by_fake_id[ $id ] ) ) {
				return $dates_by_fake_id[ $id ] . ' 19:00:00';
			}
		}
		return '';
	}
}

if ( ! function_exists( 'get_transient' ) ) {
	function get_transient( $key ) {
		return $GLOBALS['pp_test_transients'][ $key ] ?? false;
	}
}
if ( ! function_exists( 'set_transient' ) ) {
	function set_transient( $key, $value, $ttl = 0 ) {
		$GLOBALS['pp_test_transients'][ $key ] = $value;
		return true;
	}
}

/** Minimal WC_Product stand-in: only get_id()/get_regular_price() are read. */
class PP_Fake_Product {
	private $id;
	private $regular_price;
	public function __construct( $id, $regular_price ) {
		$this->id            = $id;
		$this->regular_price = $regular_price;
	}
	public function get_id() { return $this->id; }
	public function get_regular_price() { return $this->regular_price; }
}

/**
 * Seed one season's worth of fake sp_event dates under a fake term_id, and
 * register the season code -> term_id mapping get_term_by() reads.
 */
function pp_seed_season( $season_code, $term_id, array $dates ) {
	$GLOBALS['pp_test_season_terms'][ $season_code ] = $term_id;
	$by_fake_id = array();
	foreach ( $dates as $i => $date ) {
		$by_fake_id[ 900000 + $term_id * 100 + $i ] = $date;
	}
	$GLOBALS['pp_test_event_dates'][ $term_id ] = $by_fake_id;
}

require_once dirname( __FILE__ ) . '/../../sportspress-admin-tools/includes/class-season.php';
require_once dirname( __FILE__ ) . '/../includes/class-proration-calendar.php';
require_once dirname( __FILE__ ) . '/../includes/class-proration-cache.php';
require_once dirname( __FILE__ ) . '/../includes/class-prorated-pricing.php';

$passed = 0;
$failed = 0;
function pp_assert( $cond, $msg ) {
	global $passed, $failed;
	if ( $cond ) { echo "✓ PASS: $msg\n"; $passed++; return true; }
	echo "✗ FAIL: $msg\n"; $failed++; return false;
}

$pricing = new SPPR_Prorated_Pricing();

// Build an 18-date season, 3 of them today-or-later (today counts as
// remaining -- a game dated today hasn't been played yet at the moment this
// price is computed), matching the request's own worked example
// (18 games/$180, 3 left/$30).
$eighteen_dates = array_merge(
	array( '2026-01-01', '2026-02-01', '2026-03-01', '2026-04-01', '2026-05-01', '2026-06-01', '2026-07-01', '2026-08-01', '2026-09-01', '2026-09-15', '2026-10-01', '2026-10-15', '2026-10-22', '2026-10-29', '2026-11-08' ), // 15 already-elapsed (strictly before today, 2026-11-15)
	array( '2026-11-15', '2026-11-22', '2026-11-29' ) // 3 remaining (today or later)
);
pp_seed_season( 'W2026-27', 1001, $eighteen_dates );

echo "=== The worked example: 18 games / \$180, 3 remaining -> \$30 ===\n\n";
$GLOBALS['pp_test_product_tags'][501] = array( 'Late Registration' );
$GLOBALS['pp_test_titles'][501]       = 'W2026-27 Player Registration - Late';
$product = new PP_Fake_Product( 501, '180.00' );

$price = $pricing->filter_price( '180.00', $product );
pp_assert( '30' === $price || '30.00' === $price || 30.0 === (float) $price, "price is \$30 (got $price)" );

$sale = $pricing->filter_sale_price( '', $product );
pp_assert( 30.0 === (float) $sale, 'sale price slot is also populated, so is_on_sale() would be true' );

echo "\n=== Not tagged -> untouched ===\n\n";
$GLOBALS['pp_test_product_tags'][502] = array(); // no tag
$GLOBALS['pp_test_titles'][502]       = 'W2026-27 Player Registration - Late';
$untagged = new PP_Fake_Product( 502, '180.00' );
pp_assert( '180.00' === $pricing->filter_price( '180.00', $untagged ), 'an untagged product\'s price is returned unchanged' );
pp_assert( '' === $pricing->filter_sale_price( '', $untagged ), 'an untagged product never gets a sale price' );

echo "\n=== Tagged but no resolvable season -> untouched ===\n\n";
$GLOBALS['pp_test_product_tags'][503] = array( 'Late Registration' );
$GLOBALS['pp_test_titles'][503]       = 'Random Merchandise';
$GLOBALS['pp_test_product_cats'][503] = array();
$no_season = new PP_Fake_Product( 503, '180.00' );
pp_assert( '180.00' === $pricing->filter_price( '180.00', $no_season ), 'a product with no season in its title/category is left alone' );

echo "\n=== Season exists but has no schedule yet -> never discount blind ===\n\n";
$GLOBALS['pp_test_product_tags'][504] = array( 'Late Registration' );
$GLOBALS['pp_test_titles'][504]       = 'S2027 Player Registration - Late';
pp_seed_season( 'S2027', 1002, array() ); // registers the term but zero events
$no_schedule = new PP_Fake_Product( 504, '150.00' );
$full_price  = $pricing->filter_price( '150.00', $no_schedule );
pp_assert( 150.0 === (float) $full_price, "full price when the season has no events yet (got $full_price)" );
pp_assert( '' === $pricing->filter_sale_price( '', $no_schedule ), 'not marked on sale when there is nothing to discount' );

echo "\n=== Season fully elapsed -> floor at one game's worth, never \$0 ===\n\n";
$GLOBALS['pp_test_product_tags'][505] = array( 'Late Registration' );
$GLOBALS['pp_test_titles'][505]       = 'S2026 Player Registration - Late';
pp_seed_season( 'S2026', 1003, array( '2026-01-01', '2026-01-08', '2026-01-15', '2026-01-22' ) ); // all in the past relative to 2026-11-15
$elapsed = new PP_Fake_Product( 505, '200.00' );
$floor_price = $pricing->filter_price( '200.00', $elapsed );
pp_assert( 50.0 === (float) $floor_price, "floors at 200/4 = \$50 (one game's worth), got $floor_price" );

echo "\n=== A different tag name doesn't opt a product in ===\n\n";
$GLOBALS['pp_test_product_tags'][506] = array( 'Waitlist' );
$GLOBALS['pp_test_titles'][506]       = 'W2026-27 Player Registration';
$waitlist = new PP_Fake_Product( 506, '180.00' );
pp_assert( '180.00' === $pricing->filter_price( '180.00', $waitlist ), 'the Waitlist tag alone does not trigger prorated pricing' );

echo "\n=== Regression guard: not-yet-elapsed games must not be silently dropped ===\n\n";
// Confirmed live on staging: WordPress downgrades a future-dated post from
// 'publish' to 'future' at insert time. A query for post_status 'publish'
// only would find the 15 elapsed dates from the worked example above but
// none of the 3 still ahead, undercounting both total and remaining and
// making the discount far too aggressive. Assert the class actually asks
// for both statuses, not just the one that happens to work once a season
// is already fully in the past. A fresh, never-queried season/product pair,
// so the per-day proration cache can't mask the get_posts() call.
$GLOBALS['pp_test_product_tags'][507] = array( 'Late Registration' );
$GLOBALS['pp_test_titles'][507]       = 'S2028 Player Registration - Late';
pp_seed_season( 'S2028', 1004, array( '2026-11-01', '2026-11-22' ) ); // one elapsed, one remaining
$fresh_product = new PP_Fake_Product( 507, '100.00' );

$GLOBALS['pp_test_get_posts_calls'] = array();
$pricing->filter_price( '100.00', $fresh_product );
$call = end( $GLOBALS['pp_test_get_posts_calls'] );
pp_assert( false !== $call, 'get_posts() was actually called for a never-before-seen season (not served from cache)' );
$statuses = (array) ( $call['post_status'] ?? array() );
sort( $statuses );
pp_assert(
	array( 'future', 'publish' ) === $statuses,
	"queries for both 'publish' and 'future' post_status, not 'publish' alone (got " . implode( ',', $statuses ) . ')'
);

echo "\n=== Edge branches ===\n\n";
pp_assert( 'x' === $pricing->filter_price( 'x', null ), 'a non-object product is passed through unchanged' );
pp_assert( 'y' === $pricing->filter_sale_price( 'y', 'not-a-product' ), 'a non-object product never gets a sale price' );

$GLOBALS['pp_test_product_tags'][508] = array( 'Late Registration' );
$GLOBALS['pp_test_titles'][508]       = 'W2026-27 Player Registration - Late';
$no_regular = new PP_Fake_Product( 508, '' );
pp_assert( '' === $pricing->filter_price( '', $no_regular ), 'no regular price set: price returned as stored, nothing invented' );
pp_assert( '9' === $pricing->filter_sale_price( '9', $no_regular ), 'no regular price set: sale slot left as stored' );

$GLOBALS['pp_test_product_tags'][509] = array( 'Late Registration' );
$GLOBALS['pp_test_titles'][509]       = 'S2099 Player Registration - Late'; // season code resolves, but no sp_season term exists
$no_term = new PP_Fake_Product( 509, '120.00' );
pp_assert( 120.0 === (float) $pricing->filter_price( '120.00', $no_term ), 'season code with no matching sp_season term: never discount blind' );

$GLOBALS['pp_test_get_posts_calls'] = array();
$pricing->filter_price( '180.00', $product );
pp_assert( array() === $GLOBALS['pp_test_get_posts_calls'], 'a season already computed today is served from the transient, not re-queried' );

echo "\n=== Game-night calendar fallback ===\n\n";
// Today is 2026-11-15. Weekly nights Sun 2026-11-01 .. 2026-12-13 = 7 nights
// (11-01, 11-08, 11-15, 11-22, 11-29, 12-06, 12-13); remaining = 11-15 on = 5.
$GLOBALS['pp_test_calendars'] = array(
	'S3001' => array( 'first' => '2026-11-01', 'last' => '2026-12-13', 'skip' => array() ),
);
function pp_cal_product( $id, $code, $price = '70.00' ) {
	$GLOBALS['pp_test_product_tags'][ $id ] = array( 'Late Registration' );
	$GLOBALS['pp_test_titles'][ $id ]       = $code . ' Player Registration - Late';
	return new PP_Fake_Product( $id, $price );
}

$p = pp_cal_product( 601, 'S3001' ); // season term missing, calendar present
pp_assert( 50.0 === (float) $pricing->filter_price( '70.00', $p ), 'no schedule + calendar: 5/7 of 70 = 50 (term missing is fine)' );
pp_assert( 50.0 === (float) $pricing->filter_sale_price( '', $p ), 'calendar discount also fills the sale slot' );

pp_seed_season( 'S3001', 1301, array() ); // term exists, zero events
$GLOBALS['pp_test_transients'] = array();
pp_assert( 50.0 === (float) $pricing->filter_price( '70.00', $p ), 'term exists but empty schedule: calendar used' );

$d = $pricing->describe_season( 'S3001' );
pp_assert( 'calendar' === $d['source'] && 7 === $d['total'] && 5 === $d['remaining'] && abs( $d['proration'] - 5 / 7 ) < 1e-9, 'describe_season reports calendar source/total/remaining/proration' );
$d = $pricing->describe_season( 'S9999' );
pp_assert( 'none' === $d['source'] && 0 === $d['total'] && 1.0 === (float) $d['proration'], 'describe_season: nothing configured, nothing scheduled -> none, 1.0' );

// Holiday skip reduces total (and remaining when the skipped night is ahead).
$GLOBALS['pp_test_calendars']['S3002'] = array( 'first' => '2026-11-01', 'last' => '2026-12-13', 'skip' => array( '2026-11-29', '2026-12-06' ) );
$p2 = pp_cal_product( 602, 'S3002', '60.00' );
$d  = $pricing->describe_season( 'S3002' );
pp_assert( 5 === $d['total'] && 3 === $d['remaining'], 'two skipped nights: total 5, remaining 3' );
pp_assert( 36.0 === (float) $pricing->filter_price( '60.00', $p2 ), 'skip reduces the count: 3/5 of 60 = 36' );

// A skip date off the weekly grid is ignored.
$GLOBALS['pp_test_calendars']['S3003'] = array( 'first' => '2026-11-01', 'last' => '2026-12-13', 'skip' => array( '2026-11-30' ) );
pp_assert( 7 === $pricing->describe_season( 'S3003' )['total'], 'off-grid skip date has no effect' );

// Partial schedule (max date < calendar last): calendar still wins.
$GLOBALS['pp_test_calendars']['S3004'] = array( 'first' => '2026-11-01', 'last' => '2026-12-13', 'skip' => array() );
pp_seed_season( 'S3004', 1304, array( '2026-11-01', '2026-11-08', '2026-11-15' ) );
$d = $pricing->describe_season( 'S3004' );
pp_assert( 'calendar' === $d['source'] && 7 === $d['total'], 'partially uploaded schedule does not shrink the total' );

// Full schedule (covers last night): schedule takes over.
$GLOBALS['pp_test_calendars']['S3005'] = array( 'first' => '2026-11-01', 'last' => '2026-12-13', 'skip' => array() );
pp_seed_season( 'S3005', 1305, array( '2026-11-01', '2026-11-08', '2026-11-15', '2026-12-13' ) );
$d = $pricing->describe_season( 'S3005' );
pp_assert( 'schedule' === $d['source'] && 4 === $d['total'] && 2 === $d['remaining'], 'schedule reaching the last night takes over from the calendar' );

// Calendar absent: current behaviour (schedule only).
pp_seed_season( 'S3006', 1306, array( '2026-11-01', '2026-11-22' ) );
$d = $pricing->describe_season( 'S3006' );
pp_assert( 'schedule' === $d['source'] && 2 === $d['total'] && 1 === $d['remaining'], 'no calendar: schedule behaviour unchanged' );

// Finished season floor on the calendar.
$GLOBALS['pp_test_calendars']['S3007'] = array( 'first' => '2026-01-04', 'last' => '2026-01-25', 'skip' => array() );
$p7 = pp_cal_product( 607, 'S3007', '80.00' );
pp_assert( 20.0 === (float) $pricing->filter_price( '80.00', $p7 ), 'finished calendar season floors at one night: 80/4 = 20' );

// Invalid stored calendar is treated as not configured.
$GLOBALS['pp_test_calendars']['S3008'] = array( 'first' => '2026-12-13', 'last' => '2026-11-01', 'skip' => array() );
$p8 = pp_cal_product( 608, 'S3008', '90.00' );
pp_assert( 90.0 === (float) $pricing->filter_price( '90.00', $p8 ), 'last < first: calendar ignored, full price' );

echo "\n=== Cache key follows the calendar ===\n\n";
$GLOBALS['pp_test_calendars']['S3009'] = array( 'first' => '2026-11-01', 'last' => '2026-12-13', 'skip' => array() );
$p9 = pp_cal_product( 609, 'S3009', '70.00' );
$a  = (float) $pricing->filter_price( '70.00', $p9 );
$GLOBALS['pp_test_calendars']['S3009']['last'] = '2026-12-20'; // 8 nights, 6 remaining
$b  = (float) $pricing->filter_price( '70.00', $p9 );
pp_assert( 50.0 === $a && 52.5 === $b, "editing the calendar is not masked by the transient ($a then $b)" );

echo "\n=== Calendar sanitize ===\n\n";
$san = SPPR_Proration_Calendar::sanitize(
	array(
		0 => array( 'season' => 'W2026-27', 'first' => '2026-09-13', 'last' => '2027-03-14', 'skip' => "2026-12-27\n2026-12-20, 2026-12-27" ),
		1 => array( 'season' => 'bogus', 'first' => '2026-09-13', 'last' => '2027-03-14', 'skip' => '' ),
		2 => array( 'season' => 'S2027', 'first' => '2027-02-30', 'last' => '2027-06-01', 'skip' => '' ),
		3 => array( 'season' => 'S2028', 'first' => '2028-06-10', 'last' => '2028-06-01', 'skip' => '' ),
		4 => array( 'season' => '', 'first' => '', 'last' => '', 'skip' => '' ),
		5 => array( 'season' => 'S2029', 'first' => '2029-01-01', 'last' => '2029-02-01', 'skip' => 'junk, 2029-13-01, 2029-01-15' ),
		6 => 'not-an-array',
	)
);
pp_assert( array( 'S2029', 'W2026-27' ) === array_keys( $san ), 'bad code, bad date, last<first, blank, non-array rows dropped; rest kept' );
pp_assert( array( '2026-12-20', '2026-12-27' ) === $san['W2026-27']['skip'], 'skip parsed from lines/commas, deduped and sorted' );
pp_assert( array( '2029-01-15' ) === $san['S2029']['skip'], 'invalid skip tokens dropped' );
pp_assert( $san === SPPR_Proration_Calendar::sanitize( $san ), 'sanitize is idempotent on its own output' );
pp_assert( array() === SPPR_Proration_Calendar::sanitize( 'nonsense' ), 'non-array input sanitizes to empty' );
pp_assert( array() === SPPR_Proration_Calendar::sanitize( array( 'S2030' => array( 'first' => '2030-01-01', 'last' => '2035-01-01', 'skip' => array() ) ) ), 'absurd span (> 2 years) dropped' );

echo "\n=== PR review round ===\n\n";
// normalize is pure: no errors, reads both shapes.
$GLOBALS['pp_test_errors'] = array();
$n = SPPR_Proration_Calendar::normalize( array( array( 'season' => 'S4001', 'first' => '2026-11-01', 'last' => '2026-11-29', 'skip' => '' ), array( 'season' => 'bad', 'first' => 'x', 'last' => 'y' ) ) );
pp_assert( array( 'S4001' ) === array_keys( $n ) && array() === $GLOBALS['pp_test_errors'], 'normalize reads list-of-rows, drops junk, raises no errors' );

// get() reads a raw list-of-rows option (CLI/script write, no sanitize ran).
$GLOBALS['pp_test_calendars'] = array( array( 'season' => 'S4002', 'first' => '2026-11-01', 'last' => '2026-11-29', 'skip' => "2026-11-08" ) );
$g = SPPR_Proration_Calendar::get( 'S4002' );
pp_assert( null !== $g && array( '2026-11-08' ) === $g['skip'], 'get() reads a raw list-of-rows option' );

// Invalid edit keeps the stored calendar and reports why.
$GLOBALS['pp_test_calendars'] = array( 'S4003' => array( 'first' => '2026-11-01', 'last' => '2026-11-29', 'skip' => array() ) );
$GLOBALS['pp_test_errors']    = array();
$out = SPPR_Proration_Calendar::sanitize( array( array( 'season' => 'S4003', 'first' => '2026-12-01', 'last' => '2026-11-01', 'skip' => '' ) ) );
pp_assert( '2026-11-29' === ( $out['S4003']['last'] ?? '' ), 'invalid edit of an existing season keeps the stored calendar' );
pp_assert( 1 === count( $GLOBALS['pp_test_errors'] ) && 'error' === $GLOBALS['pp_test_errors'][0][2] && false !== strpos( $GLOBALS['pp_test_errors'][0][1], 'S4003' ), 'error names the season' );

$GLOBALS['pp_test_errors'] = array();
$out = SPPR_Proration_Calendar::sanitize( array( array( 'season' => 'S4004', 'first' => '2027-02-30', 'last' => '2027-03-01', 'skip' => '' ) ) );
pp_assert( array() === $out && 1 === count( $GLOBALS['pp_test_errors'] ), 'invalid new row is dropped with an error' );

$GLOBALS['pp_test_errors'] = array();
$out = SPPR_Proration_Calendar::sanitize( array(
	array( 'season' => 'S4005', 'first' => '2026-11-01', 'last' => '2026-11-29', 'skip' => '' ),
	array( 'season' => 'S4005', 'first' => '2026-12-01', 'last' => '2026-12-29', 'skip' => '' ),
) );
pp_assert( '2026-11-29' === $out['S4005']['last'] && 1 === count( $GLOBALS['pp_test_errors'] ), 'duplicate season: first kept, error on the later' );

$GLOBALS['pp_test_errors'] = array();
$out = SPPR_Proration_Calendar::sanitize( array( array( 'season' => 'S4006', 'first' => '2026-11-01', 'last' => '2026-11-29', 'skip' => "2026-11-08, junk, 2026-11-10" ) ) );
$msgs = implode( ' ', array_column( $GLOBALS['pp_test_errors'], 1 ) );
pp_assert( array( '2026-11-08' ) === $out['S4006']['skip'], 'bad-format and off-grid skip dates dropped' );
pp_assert( false !== strpos( $msgs, 'junk' ) && false !== strpos( $msgs, '2026-11-10' ), 'errors name the bad token and the off-grid date' );

$GLOBALS['pp_test_errors'] = array();
$out = SPPR_Proration_Calendar::sanitize( array( array( 'season' => '', 'first' => '', 'last' => '', 'skip' => '' ) ) );
pp_assert( array() === $out && array() === $GLOBALS['pp_test_errors'], 'empty season code deletes the row with no error' );

$GLOBALS['pp_test_errors'] = array();
SPPR_Proration_Calendar::sanitize( array( 'S4007' => array( 'first' => '2026-11-01', 'last' => '2026-11-29', 'skip' => array() ) ) );
pp_assert( array() === $GLOBALS['pp_test_errors'], 'already-normalised input raises no errors' );

// Hand-off compares with the final PRICED night, not the raw last.
$GLOBALS['pp_test_calendars'] = array( 'S4008' => array( 'first' => '2026-11-01', 'last' => '2026-12-14', 'skip' => array() ) ); // priced nights end 12-13
pp_seed_season( 'S4008', 1408, array( '2026-11-01', '2026-12-13' ) );
pp_assert( 'schedule' === $pricing->describe_season( 'S4008' )['source'], 'schedule reaching the final priced night takes over even if raw last is off-grid' );
$GLOBALS['pp_test_calendars'] = array( 'S4009' => array( 'first' => '2026-11-01', 'last' => '2026-12-13', 'skip' => array( '2026-12-13' ) ) ); // final priced 12-06
pp_seed_season( 'S4009', 1409, array( '2026-11-01', '2026-12-06' ) );
pp_assert( 'schedule' === $pricing->describe_season( 'S4009' )['source'], 'a skipped last night does not keep the calendar winning' );

// Schedule-version cache bust.
$GLOBALS['pp_test_calendars'] = array();
pp_seed_season( 'S4010', 1410, array( '2026-11-01', '2026-11-22' ) );
$p10 = pp_cal_product( 610, 'S4010', '100.00' );
$before = (float) $pricing->filter_price( '100.00', $p10 );
pp_seed_season( 'S4010', 1410, array( '2026-11-01', '2026-11-22', '2026-11-29', '2026-12-06' ) );
$stale = (float) $pricing->filter_price( '100.00', $p10 );
SPPR_Proration_Cache::bump();
$fresh = (float) $pricing->filter_price( '100.00', $p10 );
pp_assert( $before === $stale && 50.0 === $before && 75.0 === $fresh, "bump changes the cache key ($before, $stale, $fresh)" );
$v1 = SPPR_Proration_Cache::version();
SPPR_Proration_Cache::bump();
pp_assert( $v1 !== SPPR_Proration_Cache::version(), 'each bump yields a new version' );

SPPR_Proration_Cache::register();
foreach ( array( 'save_post_sp_event', 'before_delete_post', 'trashed_post', 'untrashed_post', 'set_object_terms' ) as $hook ) {
	pp_assert( ! empty( $GLOBALS['pp_test_actions'][ $hook ] ), "bump hook registered: $hook" );
}
$v = SPPR_Proration_Cache::version();
SPPR_Proration_Cache::bump_for_post( 77 );
pp_assert( $v === SPPR_Proration_Cache::version(), 'non-sp_event post does not bump' );
$GLOBALS['pp_test_post_type'][77] = 'sp_event';
SPPR_Proration_Cache::bump_for_post( 77 );
pp_assert( $v !== SPPR_Proration_Cache::version(), 'sp_event post bumps' );
$v = SPPR_Proration_Cache::version();
SPPR_Proration_Cache::bump_for_terms( 1, array(), array(), 'category' );
pp_assert( $v === SPPR_Proration_Cache::version(), 'other taxonomy does not bump' );
$GLOBALS['pp_test_post_type'][88] = 'sp_player';
SPPR_Proration_Cache::bump_for_terms( 88, array(), array(), 'sp_season' );
pp_assert( $v === SPPR_Proration_Cache::version(), 'sp_season terms on a non-event object do not bump' );
SPPR_Proration_Cache::bump_for_terms( 77, array(), array(), 'sp_season' );
pp_assert( $v !== SPPR_Proration_Cache::version(), 'sp_season terms on an sp_event bump' );
pp_assert( ! empty( $GLOBALS['pp_test_actions']['delete_sp_season'] ), 'bump hook registered: delete_sp_season' );
$v = SPPR_Proration_Cache::version();
call_user_func( $GLOBALS['pp_test_actions']['delete_sp_season'][0] );
pp_assert( $v !== SPPR_Proration_Cache::version(), 'deleting a season term bumps' );

echo "\n=== PR review round 2 ===\n\n";
// Rename to an invalid code keeps the calendar stored under the original.
$GLOBALS['pp_test_calendars'] = array( 'S5001' => array( 'first' => '2026-11-01', 'last' => '2026-11-29', 'skip' => array() ) );
$GLOBALS['pp_test_errors']    = array();
$out = SPPR_Proration_Calendar::sanitize( array( array( 'season' => 'oops', 'original' => 'S5001', 'first' => '2026-11-01', 'last' => '2026-11-29', 'skip' => '' ) ) );
pp_assert( isset( $out['S5001'] ) && ! isset( $out['oops'] ), 'invalid renamed code keeps the saved calendar under its original code' );
pp_assert( 1 === count( $GLOBALS['pp_test_errors'] ) && false !== strpos( $GLOBALS['pp_test_errors'][0][1], 'The saved calendar for S5001 was kept.' ), 'error says which saved calendar was kept' );

// Cleared code still deletes, no error.
$GLOBALS['pp_test_errors'] = array();
$out = SPPR_Proration_Calendar::sanitize( array( array( 'season' => '', 'original' => 'S5001', 'first' => '2026-11-01', 'last' => '2026-11-29', 'skip' => '' ) ) );
pp_assert( array() === $out && array() === $GLOBALS['pp_test_errors'], 'cleared code deletes with no error even with an original' );

// Original claimed by another valid row is not resurrected.
$GLOBALS['pp_test_errors'] = array();
$out = SPPR_Proration_Calendar::sanitize( array(
	array( 'season' => 'oops', 'original' => 'S5001', 'first' => 'x', 'last' => 'y', 'skip' => '' ),
	array( 'season' => 'S5001', 'original' => '', 'first' => '2026-12-01', 'last' => '2026-12-29', 'skip' => '' ),
) );
pp_assert( '2026-12-29' === $out['S5001']['last'] && ! isset( $out['oops'] ), 'an original claimed by a valid row takes the valid row' );

// A rejected first row does not make the later duplicate "a duplicate".
$GLOBALS['pp_test_calendars'] = array();
$GLOBALS['pp_test_errors']    = array();
$out = SPPR_Proration_Calendar::sanitize( array(
	array( 'season' => 'S5002', 'first' => '2026-12-01', 'last' => '2026-11-01', 'skip' => '' ),
	array( 'season' => 'S5002', 'first' => '2026-11-01', 'last' => '2026-11-29', 'skip' => '' ),
) );
$msgs = implode( ' ', array_column( $GLOBALS['pp_test_errors'], 1 ) );
pp_assert( isset( $out['S5002'] ) && '2026-11-29' === $out['S5002']['last'] && false === strpos( $msgs, 'more than once' ), 'later valid row accepted after a rejected first row, no duplicate error' );

echo "\n=== PR review round 3 ===\n\n";
$GLOBALS['pp_test_calendars'] = array(
	'S6001' => array( 'first' => '2026-11-01', 'last' => '2026-11-29', 'skip' => array() ),
	'S6002' => array( 'first' => '2026-12-01', 'last' => '2026-12-29', 'skip' => array() ),
);
$GLOBALS['pp_test_errors'] = array();
$out = SPPR_Proration_Calendar::sanitize( array(
	array( 'season' => 'S6002', 'original' => 'S6002', 'first' => '2026-12-01', 'last' => '2026-12-29', 'skip' => '' ),
	array( 'season' => 'S6002', 'original' => 'S6001', 'first' => '2026-11-01', 'last' => '2026-11-29', 'skip' => '' ),
) );
pp_assert( isset( $out['S6001'] ) && isset( $out['S6002'] ) && '2026-12-29' === $out['S6002']['last'], 'row renamed onto another row\'s code keeps its own saved calendar' );
pp_assert( 1 === count( $GLOBALS['pp_test_errors'] ), 'and reports the duplicate once' );

$n = SPPR_Proration_Calendar::normalize( array(
	array( 'season' => 'S7001', 'first' => '2026-11-01', 'last' => '2026-11-29', 'skip' => '' ),
	array( 'season' => 'S7001', 'first' => '2026-12-01', 'last' => '2026-12-29', 'skip' => '' ),
) );
pp_assert( '2026-11-29' === $n['S7001']['last'], 'normalize: first row wins for a duplicate season code' );

echo "\n=== PR review round 4 ===\n\n";
$GLOBALS['pp_test_calendars'] = array( 'S8001' => array( 'first' => '2026-11-01', 'last' => '2026-12-13', 'skip' => array() ) );
$p = pp_cal_product( 801, 'S8001', '70.00' );
$GLOBALS['pp_test_transients'] = array();
$pricing->filter_price( '70.00', $p );
$keys = array_keys( $GLOBALS['pp_test_transients'] );
pp_assert( 1 === count( $keys ) && strlen( $keys[0] ) <= 172, 'transient key fits WordPress\'s 172-char limit with a calendar configured (' . strlen( $keys[0] ?? '' ) . ')' );
$k1 = $keys[0];
$GLOBALS['pp_test_today'] = '2026-11-16';
$GLOBALS['pp_test_transients'] = array();
$pricing->filter_price( '70.00', $p );
$k2 = array_keys( $GLOBALS['pp_test_transients'] )[0];
$GLOBALS['pp_test_today'] = '2026-11-15';
$GLOBALS['pp_test_calendars']['S8001']['last'] = '2026-12-20';
$GLOBALS['pp_test_transients'] = array();
$pricing->filter_price( '70.00', $p );
$k3 = array_keys( $GLOBALS['pp_test_transients'] )[0];
SPPR_Proration_Cache::bump();
$GLOBALS['pp_test_transients'] = array();
$pricing->filter_price( '70.00', $p );
$k4 = array_keys( $GLOBALS['pp_test_transients'] )[0];
pp_assert( 4 === count( array_unique( array( $k1, $k2, $k3, $k4 ) ) ), 'key changes with date, calendar and version' );

// Fresh compute returns a float even when the ratio divides evenly.
$GLOBALS['pp_test_calendars'] = array( 'S8002' => array( 'first' => '2026-11-15', 'last' => '2026-11-15', 'skip' => array() ) );
pp_assert( 1.0 === $pricing->describe_season( 'S8002' )['proration'], 'single remaining night: proration is float 1.0' );
$GLOBALS['pp_test_calendars'] = array( 'S8003' => array( 'first' => '2026-01-04', 'last' => '2026-01-04', 'skip' => array() ) );
pp_assert( 1.0 === $pricing->describe_season( 'S8003' )['proration'], 'finished single-night season: float 1.0' );
$GLOBALS['pp_test_calendars'] = array( 'S8004' => array( 'first' => '2026-11-15', 'last' => '2026-11-22', 'skip' => array() ) );
pp_assert( 1.0 === $pricing->describe_season( 'S8004' )['proration'], 'all nights remaining: float 1.0' );

// More cache gaps.
foreach ( array( 'deleted_term_relationships', 'edited_sp_season', 'created_sp_season' ) as $hook ) {
	pp_assert( ! empty( $GLOBALS['pp_test_actions'][ $hook ] ), "bump hook registered: $hook" );
}
$v = SPPR_Proration_Cache::version();
SPPR_Proration_Cache::bump_for_removed( 77, array(), 'category' );
pp_assert( $v === SPPR_Proration_Cache::version(), 'removing another taxonomy does not bump' );
SPPR_Proration_Cache::bump_for_removed( 88, array(), 'sp_season' );
pp_assert( $v === SPPR_Proration_Cache::version(), 'removing sp_season from a non-event does not bump' );
SPPR_Proration_Cache::bump_for_removed( 77, array(), 'sp_season' );
pp_assert( $v !== SPPR_Proration_Cache::version(), 'removing sp_season from an sp_event bumps' );
$v = SPPR_Proration_Cache::version();
call_user_func( $GLOBALS['pp_test_actions']['edited_sp_season'][0] );
pp_assert( $v !== SPPR_Proration_Cache::version(), 'editing a season term bumps' );

echo "\n=== Results ===\nPassed: $passed\nFailed: $failed\n";
exit( $failed === 0 ? 0 : 1 );
