<?php
/**
 * Standalone tests for SPFB_REST
 *
 * Usage: php test-rest.php
 */

define( 'ABSPATH', dirname( __FILE__ ) . '/' );
define( 'SPAT_VERSION', '9.9.9' );

$GLOBALS['spat_transients'] = array();
$GLOBALS['spat_options']    = array();
$GLOBALS['spat_filters']    = array();
$GLOBALS['spat_routes']     = array();
$GLOBALS['spat_logged']     = array();

function get_transient( $key ) {
	return $GLOBALS['spat_transients'][ $key ] ?? false;
}
function set_transient( $key, $value, $expiration = 0 ) {
	$GLOBALS['spat_transients'][ $key ] = $value;
	return true;
}
function get_option( $key, $default = false ) {
	return $GLOBALS['spat_options'][ $key ] ?? $default;
}
function sanitize_text_field( $s ) {
	return trim( (string) $s );
}
function wp_unslash( $s ) {
	return $s;
}
function __( $text, $domain = 'default' ) {
	return $text;
}
function sanitize_email( $email ) {
	// Like WordPress: drop characters an address cannot hold.
	return preg_replace( '/[^a-z0-9+_.@-]/i', '', (string) $email );
}
function is_email( $email ) {
	return false !== filter_var( $email, FILTER_VALIDATE_EMAIL ) ? $email : false;
}
function apply_filters( $tag, $value ) {
	foreach ( $GLOBALS['spat_filters'][ $tag ] ?? array() as $cb ) {
		$value = $cb( $value );
	}
	return $value;
}
function register_rest_route( $ns, $route, $args ) {
	$GLOBALS['spat_routes'][ $ns . $route ] = $args;
}

class WP_Error {
	private $code;
	private $message;
	private $data;
	public function __construct( $code = '', $message = '', $data = '' ) {
		$this->code    = $code;
		$this->message = $message;
		$this->data    = $data;
	}
	public function get_error_code() {
		return $this->code;
	}
	public function get_error_data() {
		return $this->data;
	}
	public function get_error_message() {
		return $this->message;
	}
}
function is_wp_error( $thing ) {
	return $thing instanceof WP_Error;
}

class WP_REST_Response {
	public $data;
	public $status;
	public function __construct( $data = null, $status = 200 ) {
		$this->data   = $data;
		$this->status = $status;
	}
	public function get_data() {
		return $this->data;
	}
	public function get_status() {
		return $this->status;
	}
}

class WP_REST_Request {
	private $headers;
	private $body;
	public function __construct( string $body, array $headers ) {
		$this->body    = $body;
		$this->headers = $headers;
	}
	public function get_header( $name ) {
		return $this->headers[ strtolower( str_replace( '_', '-', $name ) ) ] ?? null;
	}
	public function get_body() {
		return $this->body;
	}
}

class SPAT_Logger {
	public static function error( $tag, $message, $context = array() ) {
		$GLOBALS['spat_logged'][] = array( $tag, $message, $context );
	}
}

class SPAT_Player {
	/** @var array<string, int[]> Lower-cased email => player ids. */
	public static $fixture = array(
		'jordan.smith@example.com' => array( 109432 ),
		'jordan@work.example'      => array( 109432, 200 ),
		'parent@example.com'       => array( 150 ),
	);
	public static function ids_for_email( string $email, bool $live_only = false ): array {
		$GLOBALS['spat_ids_live_only'] = $live_only;
		$GLOBALS['spat_ids_asked'][]   = $email;
		return self::$fixture[ $email ] ?? array();
	}
}

require_once dirname( __DIR__ ) . '/includes/class-signed-request.php';
require_once dirname( __DIR__ ) . '/includes/class-rest.php';

$passed = 0;
$failed = 0;
function check( $label, $condition ) {
	global $passed, $failed;
	if ( $condition ) {
		++$passed;
		echo "  PASS: $label\n";
	} else {
		++$failed;
		echo "  FAIL: $label\n";
	}
}
function code_of( $result ) {
	return is_wp_error( $result ) ? $result->get_error_code() : null;
}
function status_of( $result ) {
	if ( is_wp_error( $result ) ) {
		$data = $result->get_error_data();
		return $data['status'] ?? null;
	}
	return $result->get_status();
}
function signed_request( string $body, string $secret, ?string $ts = null ): WP_REST_Request {
	$ts = $ts ?? (string) time();
	return new WP_REST_Request(
		$body,
		array(
			'x-spat-timestamp' => $ts,
			'x-spat-signature' => SPFB_Signed_Request::sign( $ts, $body, $secret ),
		)
	);
}

$secret = str_repeat( 's', 32 );
$rest   = new SPFB_REST();

echo "route registration\n";
$rest->register_routes();
foreach ( array( 'ping', 'customer' ) as $r ) {
	$args = $GLOBALS['spat_routes'][ 'spat/v1/freescout/' . $r ] ?? array();
	check( "$r is a POST route with open permission_callback", 'POST' === ( $args['methods'] ?? '' ) && '__return_true' === ( $args['permission_callback'] ?? '' ) );
}

echo "secret not configured\n";
foreach ( array( 'empty' => '', 'short' => str_repeat( 's', 31 ) ) as $label => $short ) {
	$GLOBALS['spat_options']['spat_freescout_secret'] = $short;
	$res = $rest->handle_ping( signed_request( '{}', $short ) );
	check( "$label secret gives 503 not_configured", 'spat_freescout_not_configured' === code_of( $res ) && 503 === status_of( $res ) );
}
unset( $GLOBALS['spat_options']['spat_freescout_secret'] );
check( 'absent secret gives 503', 503 === status_of( $rest->handle_customer( signed_request( '{}', $secret ) ) ) );

$GLOBALS['spat_options']['spat_freescout_secret'] = $secret;

echo "authentication\n";
$res = $rest->handle_ping( new WP_REST_Request( '{}', array() ) );
check( 'unsigned gives 403 missing_timestamp', 'spat_freescout_missing_timestamp' === code_of( $res ) && 403 === status_of( $res ) );
$res = $rest->handle_customer( signed_request( '{"emails":["a@b.co"]}', 'wrong-secret-wrong-secret-wrong-secret' ) );
check( 'wrong secret gives 403 invalid_signature', 'spat_freescout_invalid_signature' === code_of( $res ) );
$res = $rest->handle_ping( signed_request( '{}', $secret, (string) ( time() - 1000 ) ) );
check( 'stale timestamp gives 403 request_expired', 'spat_freescout_request_expired' === code_of( $res ) );

echo "body validation\n";
$bad_bodies = array(
	'not JSON'                               => 'nope',
	'no emails'                              => '{}',
	'the old single email field'             => '{"email":"a@b.co"}',
	'emails is a string'                     => '{"emails":"a@b.co"}',
	'emails is an object'                    => '{"emails":{"main":"a@b.co"}}',
	'empty list'                             => '{"emails":[]}',
	'six distinct addresses'                 => '{"emails":["a1@b.co","a2@b.co","a3@b.co","a4@b.co","a5@b.co","a6@b.co"]}',
	'six distinct valid among invalid ones'  => '{"emails":["a1@b.co","x","a2@b.co","a3@b.co",7,"a4@b.co","a5@b.co","a6@b.co"]}',
	'more than 50 entries'                   => '{"emails":[' . implode( ',', array_fill( 0, 51, '"a@b.co"' ) ) . ']}',
	'an invalid primary'                     => '{"emails":["not-an-email","a@b.co"]}',
	'a non-string primary'                   => '{"emails":[42,"a@b.co"]}',
	'a null primary'                         => '{"emails":[null]}',
	'a nested list as primary'               => '{"emails":[["a@b.co"]]}',
	'a blank primary'                        => '{"emails":["  ","a@b.co"]}',
	'a primary sanitize_email would change'  => '{"emails":["a b@c.co"]}',
	'every entry invalid'                    => '{"emails":["x","y",false]}',
);
$GLOBALS['spat_ids_asked'] = array();
foreach ( $bad_bodies as $label => $body ) {
	$res = $rest->handle_customer( signed_request( $body, $secret ) );
	check( "$label gives 400 bad_request", 'spat_freescout_bad_request' === code_of( $res ) && 400 === status_of( $res ) );
}
check( 'a refused request looks nobody up', array() === $GLOBALS['spat_ids_asked'] );
$res = $rest->handle_customer( signed_request( '{"emails":["not-an-email"]}', $secret ) );
check( 'a bad primary names index 0 only, never the value', is_wp_error( $res ) && false !== strpos( $res->get_error_message(), 'emails[0]' ) && false === strpos( $res->get_error_message(), 'not-an-email' ) );
$res = $rest->handle_customer( signed_request( '{"emails":["a1@b.co","a2@b.co","a3@b.co","a4@b.co","a5@b.co","A1@B.co"," a2@b.co "]}', $secret ) );
check( 'five distinct addresses after de-duplication are accepted', ! is_wp_error( $res ) && 200 === $res->get_status() );
check( 'duplicates (any case, padded) are dropped, order kept', array( 'a1@b.co', 'a2@b.co', 'a3@b.co', 'a4@b.co', 'a5@b.co' ) === ( is_wp_error( $res ) ? null : ( $res->get_data()['emails'] ?? null ) ) );
check( 'duplicates are not reported as ignored; ignored is an empty list', array() === ( is_wp_error( $res ) ? null : ( $res->get_data()['ignored'] ?? null ) ) );
$res = $rest->handle_customer( signed_request( '{"emails":["Main@B.co","not-an-email",42,"  ",null,"Other@B.co","main@b.co","a b@c.co"]}', $secret ) );
$got = is_wp_error( $res ) ? array() : $res->get_data();
check( 'invalid secondary entries do not refuse the request', ! is_wp_error( $res ) && 200 === $res->get_status() );
check( 'invalid secondary entries are skipped', array( 'main@b.co', 'other@b.co' ) === ( $got['emails'] ?? null ) );
check( 'ignored lists the skipped entries by request index (not duplicates)', array( 1, 2, 3, 4, 7 ) === ( $got['ignored'] ?? null ) );
$res = $rest->handle_customer( signed_request( '{"emails":["a1@b.co","x","a2@b.co","a3@b.co",7,"a4@b.co","a5@b.co"]}', $secret ) );
check( 'the cap counts valid addresses only: five valid among invalid ones is accepted', ! is_wp_error( $res ) && array( 1, 4 ) === ( $res->get_data()['ignored'] ?? null ) );
$GLOBALS['spat_ids_asked'] = array();
$rest->handle_customer( signed_request( '{"emails":["solo@b.co","bad"]}', $secret ) );
check( 'an ignored entry is never looked up', array( 'solo@b.co' ) === $GLOBALS['spat_ids_asked'] );

echo "customer\n";
$GLOBALS['spat_filters']['spat_freescout_providers'][] = function ( $providers ) {
	$providers['player']       = function ( array $ids, array $emails ) {
		return array(
			'x'      => 1,
			'emails' => $emails,
			'ids'    => $ids,
		);
	};
	$providers['registration'] = function () {
		throw new RuntimeException( 'boom' );
	};
	return $providers;
};
$res  = $rest->handle_customer( signed_request( '{"emails":["Jordan.Smith@Example.com"]}', $secret ) );
$data = is_wp_error( $res ) ? array() : $res->get_data();
check( '200 on valid request', ! is_wp_error( $res ) && 200 === $res->get_status() );
check( 'emails lower-cased', array( 'jordan.smith@example.com' ) === ( $data['emails'] ?? null ) );
check( 'the old single email response field is gone', ! array_key_exists( 'email', $data ) );
check( 'player_ids come from the resolver', array( 109432 ) === ( $data['player_ids'] ?? null ) );
check( 'the resolver is asked for live sp_player ids only', true === ( $GLOBALS['spat_ids_live_only'] ?? null ) );
check(
	'provider data under sections, given ids and the lower-cased emails',
	array(
		'x'      => 1,
		'emails' => array( 'jordan.smith@example.com' ),
		'ids'    => array( 109432 ),
	) === ( $data['sections']['player'] ?? null )
);
check( 'throwing provider is missing=error and absent from sections', 'error' === ( $data['missing']['registration'] ?? '' ) && ! isset( $data['sections']['registration'] ) );
check( 'unregistered known keys are missing=not_registered', 'not_registered' === ( $data['missing']['etransfers'] ?? '' ) && 'not_registered' === ( $data['missing']['waitlist'] ?? '' ) );
check( 'missing holds exactly the three problem keys', 3 === count( $data['missing'] ?? array() ) );
check( 'throw is logged', 1 === count( $GLOBALS['spat_logged'] ) );
check( 'the provider exception text is in the log context, not the message', 'Provider "registration" failed' === ( $GLOBALS['spat_logged'][0][1] ?? '' ) && array( 'error' => 'boom' ) === ( $GLOBALS['spat_logged'][0][2] ?? null ) );

echo "customer: several addresses\n";
$GLOBALS['spat_ids_asked']     = array();
$GLOBALS['spat_ids_live_only'] = null;
$res  = $rest->handle_customer( signed_request( '{"emails":["Parent@Example.com","jordan@work.example","JORDAN.SMITH@example.com","nobody@example.com","parent@example.com"]}', $secret ) );
$data = is_wp_error( $res ) ? array() : $res->get_data();
$four = array( 'parent@example.com', 'jordan@work.example', 'jordan.smith@example.com', 'nobody@example.com' );
check( 'every distinct address is looked up once, in order', $four === $GLOBALS['spat_ids_asked'] );
check( 'live sp_player ids only for every address', true === $GLOBALS['spat_ids_live_only'] );
check( 'player_ids are the union across addresses, de-duplicated, ascending', array( 150, 200, 109432 ) === ( $data['player_ids'] ?? null ) );
check( 'emails echo the normalized list, primary first', $four === ( $data['emails'] ?? null ) );
check(
	'providers get the union ids and every address',
	array(
		'x'      => 1,
		'emails' => $four,
		'ids'    => array( 150, 200, 109432 ),
	) === ( $data['sections']['player'] ?? null )
);
$res  = $rest->handle_customer( signed_request( '{"emails":["nobody@example.com","else@example.com"]}', $secret ) );
$data = is_wp_error( $res ) ? array() : $res->get_data();
check( 'addresses with no players give no ids', array() === ( $data['player_ids'] ?? null ) );

echo "ping\n";
$GLOBALS['spat_options']['spat_enabled_modules'] = array( 'player_registration', 'player_modifications' );
$res  = $rest->handle_ping( signed_request( '{}', $secret ) );
$data = is_wp_error( $res ) ? array() : $res->get_data();
check( 'ping returns the version', '9.9.9' === ( $data['spat_version'] ?? '' ) );
check( 'ping lists the provider keys', array( 'player', 'registration' ) === ( $data['providers'] ?? null ) );
check( 'ping lists the enabled modules', array( 'player_registration', 'player_modifications' ) === ( $data['modules'] ?? null ) );

echo "rate limiting\n";
$GLOBALS['spat_transients'] = array();
$limited                    = null;
for ( $i = 0; $i < 61; $i++ ) {
	$limited = $rest->handle_ping( signed_request( '{}', $secret ) );
}
check( '61st call in a minute gives 429 rate_limited', 'spat_freescout_rate_limited' === code_of( $limited ) && 429 === status_of( $limited ) );

echo "\nPassed: $passed\nFailed: $failed\n";
exit( $failed > 0 ? 1 : 0 );
