<?php
/**
 * Autoloader for League Manager Classes
 *
 * @author Cody (lusky3)
 */

if ( ! defined( 'ABSPATH' ) ) {
	wp_die();
}

class SPLM_Autoloader {

	private static $class_map = array();

	public static function init() {
		spl_autoload_register( array( __CLASS__, 'autoload' ) );
		self::build_class_map();
	}

	public static function autoload( $class_name ) {
		if ( strpos( $class_name, 'SPLM_' ) !== 0 ) {
			return;
		}

		if ( isset( self::$class_map[ $class_name ] ) ) {
			require_once self::$class_map[ $class_name ];
		}
	}

	private static function build_class_map() {
		$base = SPLM_PLUGIN_PATH . 'includes/';

		// LOW: SPLM_Error_Handler, SPLM_Health_Checker and SPLM_SportsPress_Data
		// ship in includes/ and are referenced by the admin screens, the
		// integration tests and the documented architecture, but were missing
		// here — so every class_exists() probe for them was false at runtime and
		// the files were only ever loaded by tests that require() them directly.
		self::$class_map = array(
			'SPLM_Admin'                 => $base . 'class-admin.php',
			'SPLM_Audit_REST'            => $base . 'class-audit-rest.php',
			'SPLM_Capabilities'          => $base . 'class-capabilities.php',
			'SPLM_Dashboard_Frontend'    => $base . 'class-dashboard-frontend.php',
			'SPLM_Discipline_Database'   => $base . 'class-discipline-database.php',
			'SPLM_Discipline_Digest'     => $base . 'class-discipline-digest.php',
			'SPLM_Discipline_Digest_Reminders' => $base . 'class-discipline-digest-reminders.php',
			'SPLM_Discipline_Eligibility' => $base . 'class-discipline-eligibility.php',
			'SPLM_Discipline_Incident_Games' => $base . 'class-discipline-incident-games.php',
			'SPLM_Discipline_Infraction' => $base . 'class-discipline-infraction.php',
			'SPLM_Discipline_Infraction_Admin' => $base . 'class-discipline-infraction-admin.php',
			'SPLM_Discipline_Player_Metabox' => $base . 'class-discipline-player-metabox.php',
			'SPLM_Discipline_Infraction_REST' => $base . 'class-discipline-infraction-rest.php',
			'SPLM_Discipline_Captain_Mail' => $base . 'class-discipline-captain-mail.php',
			'SPLM_Discipline_Suspension' => $base . 'class-discipline-suspension.php',
			'SPLM_Discipline_Suspension_Actions' => $base . 'class-discipline-suspension-actions.php',
			'SPLM_Discipline_Suspension_Body' => $base . 'class-discipline-suspension-body.php',
			'SPLM_Discipline_Suspension_Context' => $base . 'class-discipline-suspension-context.php',
			'SPLM_Discipline_Suspension_Release' => $base . 'class-discipline-suspension-release.php',
			'SPLM_Discipline_Suspension_REST' => $base . 'class-discipline-suspension-rest.php',
			'SPLM_Discipline_Notice'            => $base . 'class-discipline-notice.php',
			'SPLM_Discipline_Notice_Baseline'   => $base . 'class-discipline-notice-baseline.php',
			'SPLM_Discipline_Notice_Admin'      => $base . 'class-discipline-notice-admin.php',
			'SPLM_Discipline_Notice_Database'   => $base . 'class-discipline-notice-database.php',
			'SPLM_Discipline_Notice_Labels'     => $base . 'class-discipline-notice-labels.php',
			'SPLM_Discipline_Notice_Mail'       => $base . 'class-discipline-notice-mail.php',
			'SPLM_Discipline_Notice_Pass'       => $base . 'class-discipline-notice-pass.php',
			'SPLM_Discipline_Notice_Privacy'    => $base . 'class-discipline-notice-privacy.php',
			'SPLM_Discipline_Notice_Recipients' => $base . 'class-discipline-notice-recipients.php',
			'SPLM_Discipline_Notice_REST'       => $base . 'class-discipline-notice-rest.php',
			'SPLM_Error_Handler'         => $base . 'class-error-handler.php',
			'SPLM_Health_Checker'        => $base . 'class-health-checker.php',
			'SPLM_Leaders'               => $base . 'class-leaders.php',
			'SPLM_Leaders_REST'          => $base . 'class-leaders-rest.php',
			'SPLM_Team_Ages'             => $base . 'class-team-ages.php',
			'SPLM_Player_Birthdates'     => $base . 'class-player-birthdates.php',
			'SPLM_League_Table_Rows'     => $base . 'class-league-table-rows.php',
			'SPLM_Penalty_Watch'         => $base . 'class-penalty-watch.php',
			'SPLM_Player_Notes'          => $base . 'class-player-notes.php',
			'SPLM_Player_Notes_Database' => $base . 'class-player-notes-database.php',
			'SPLM_Player_Stats_Aggregator' => $base . 'class-player-stats-aggregator.php',
			'SPLM_REST_API'              => $base . 'class-rest-api.php',
			'SPLM_Season_Audit'          => $base . 'class-season-audit.php',
			'SPLM_SportsPress_Data'      => $base . 'class-sportspress-data.php',
			'SPLM_Standings'             => $base . 'class-standings.php',
			'SPLM_Waitlist'              => $base . 'class-waitlist.php',
			'SPLM_Waitlist_Claim'        => $base . 'class-waitlist-claim.php',
			'SPLM_Waitlist_Database'     => $base . 'class-waitlist-database.php',
			'SPLM_Waitlist_Expiry'       => $base . 'class-waitlist-expiry.php',
			'SPLM_FreeScout_Waitlist'    => $base . 'class-freescout-waitlist.php',
			'SPLM_FreeScout_Waitlist_Entries' => $base . 'class-freescout-waitlist-entries.php',
			'SPLM_Waitlist_Gate'         => $base . 'class-waitlist-gate.php',
			'SPLM_Waitlist_Matcher'      => $base . 'class-waitlist-matcher.php',
			'SPLM_Waitlist_Notify'       => $base . 'class-waitlist-notify.php',
			'SPLM_Waitlist_Offer'        => $base . 'class-waitlist-offer.php',
			'SPLM_Waitlist_Order_Completion' => $base . 'class-waitlist-order-completion.php',
			'SPLM_Waitlist_Orders_Admin' => $base . 'class-waitlist-orders-admin.php',
			'SPLM_Waitlist_REST'         => $base . 'class-waitlist-rest.php',
		);
	}
}
