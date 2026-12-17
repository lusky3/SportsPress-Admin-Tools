<?php
/**
 * Standalone tests for SPPR_Prorated_Pricing_Admin (tab, settings, rendering).
 *
 * Usage: php test-prorated-pricing-admin.php
 */

define( 'ABSPATH', dirname( __FILE__ ) . '/' );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'DAY_IN_SECONDS', 86400 );

$GLOBALS['pa_actions']  = array();
$GLOBALS['pa_settings'] = array();
$GLOBALS['pa_can']      = true;
$GLOBALS['pa_option']   = array();

function add_action( $hook, $cb ) { $GLOBALS['pa_actions'][ $hook ] = $cb; }
function add_filter( ...$args ) {}
function __( $t, $d = '' ) { return $t; }
function esc_html__( $t ) { return htmlspecialchars( $t ); }
function esc_html_e( $t ) { echo htmlspecialchars( $t ); }
function esc_html( $t ) { return htmlspecialchars( (string) $t ); }
function esc_attr( $t ) { return htmlspecialchars( (string) $t ); }
function esc_textarea( $t ) { return htmlspecialchars( (string) $t ); }
function current_user_can( $cap ) { return $GLOBALS['pa_can'] && 'manage_options' === $cap; }
function register_setting( $group, $name, $args ) { $GLOBALS['pa_settings'][ $name ] = array( $group, $args ); }
function settings_fields( $group ) { echo '<!--fields:' . $group . '-->'; }
function submit_button() { echo '<!--submit-->'; }
function get_option( $name, $default = false ) { return 'sppr_proration_calendars' === $name ? $GLOBALS['pa_option'] : $default; }
function add_settings_error() {}
function current_time( $type ) { return '2026-11-15'; }
function get_term_by() { return false; }
function is_wp_error() { return false; }
function get_transient() { return false; }
function set_transient() { return true; }

require_once dirname( __FILE__ ) . '/../includes/class-proration-calendar.php';
require_once dirname( __FILE__ ) . '/../includes/class-proration-cache.php';
require_once dirname( __FILE__ ) . '/../includes/class-proration-cache.php';
require_once dirname( __FILE__ ) . '/../includes/class-prorated-pricing.php';
require_once dirname( __FILE__ ) . '/../includes/class-prorated-pricing-admin.php';

$passed = 0;
$failed = 0;
function pa_assert( $cond, $msg ) {
	global $passed, $failed;
	if ( $cond ) { echo "✓ PASS: $msg\n"; $passed++; return; }
	echo "✗ FAIL: $msg\n"; $failed++;
}

class PA_Pricing extends SPPR_Prorated_Pricing {
	public function __construct() {}
}

$admin = new SPPR_Prorated_Pricing_Admin( new PA_Pricing() );
foreach ( array( 'spat_admin_init_settings', 'spat_admin_page_tabs', 'spat_admin_page_content' ) as $hook ) {
	pa_assert( isset( $GLOBALS['pa_actions'][ $hook ] ), "hooks $hook" );
}

$admin->register_settings();
pa_assert(
	isset( $GLOBALS['pa_settings']['sppr_proration_calendars'] )
	&& array( 'SPPR_Proration_Calendar', 'sanitize' ) === $GLOBALS['pa_settings']['sppr_proration_calendars'][1]['sanitize_callback'],
	'option registered with the calendar sanitize callback'
);

ob_start();
$admin->add_admin_tab();
pa_assert( false !== strpos( ob_get_clean(), 'Late Registration Pricing' ), 'tab label' );

$GLOBALS['pa_can'] = false;
ob_start();
$admin->add_admin_tab();
pa_assert( '' === ob_get_clean(), 'tab hidden without manage_options' );
ob_start();
$admin->add_admin_content();
pa_assert( '' === ob_get_clean(), 'content hidden without manage_options' );

$GLOBALS['pa_can']    = true;
$GLOBALS['pa_option'] = array(
	'W2026-27' => array( 'first' => '2026-09-13', 'last' => '2027-03-14', 'skip' => array( '2026-12-27', '2027-01-03' ) ),
);
ob_start();
$admin->add_admin_content();
$html = ob_get_clean();
pa_assert( false !== strpos( $html, 'fields:sppr_proration_settings' ), 'form uses settings_fields for the option group' );
pa_assert( false !== strpos( $html, 'name="sppr_proration_calendars[0][season]" value="W2026-27"' ), 'existing row prefilled' );
pa_assert( false !== strpos( $html, 'sppr_proration_calendars[2][season]" value=""' ), 'two blank rows follow the saved row' );
pa_assert( false !== strpos( $html, 'type="date"' ), 'date inputs' );
pa_assert( false !== strpos( $html, "2026-12-27\n2027-01-03" ), 'skip dates one per line' );
pa_assert( false !== strpos( $html, 'Price today (% of regular)' ), 'price column header says it is a percentage' );
pa_assert( false !== strpos( $html, 'name="sppr_proration_calendars[0][original]" value="W2026-27"' ), 'saved row carries a hidden original code' );
pa_assert( false !== strpos( $html, 'Current pricing source' ) && false !== strpos( $html, '<td>calendar</td>' ), 'preview row rendered from describe_season' );

pa_assert( 1 === preg_match( '/<label[^>]*screen-reader-text[^>]*for="sppr_cal_0_season"/', $html ) && false !== strpos( $html, 'id="sppr_cal_0_season"' ), 'season input has an associated label' );
foreach ( array( 'first', 'last', 'skip' ) as $f ) {
	pa_assert( false !== strpos( $html, 'for="sppr_cal_0_' . $f . '"' ) && false !== strpos( $html, 'id="sppr_cal_0_' . $f . '"' ), "$f field has id + label" );
}

$GLOBALS['pa_option'] = array( 'W2026-27' => array( 'first' => '"><script>', 'last' => '', 'skip' => array() ) );
ob_start();
$admin->add_admin_content();
$out = ob_get_clean();
pa_assert( false === strpos( $out, '"><script>' ), 'values are escaped' );
pa_assert( 1 === preg_match( '/<input[^>]*name="sppr_proration_calendars\[0\]\[first\]"[^>]*value="&quot;&gt;&lt;script&gt;"/', $out ), 'the first-night input is rendered with the escaped payload' );

echo "\n=== Results ===\nPassed: $passed\nFailed: $failed\n";
exit( $failed === 0 ? 0 : 1 );
