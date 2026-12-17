<?php
/**
 * Game-night calendar for prorated late-registration pricing
 *
 * The league knows a season's game nights (first night, last regular-season
 * night, skipped holiday weeks) before the SportsPress schedule is uploaded.
 * An admin stores them per season code; until the real schedule covers the
 * last night, SPPR_Prorated_Pricing counts down from this calendar instead of
 * leaving the late-registration product at full price.
 *
 * Calendar dates are every 7 days from `first` through `last` inclusive,
 * minus the `skip` dates. A skip date that is not on that weekly grid has no
 * effect.
 *
 * Stored shape (option sppr_proration_calendars):
 * season code => array( 'first' => 'Y-m-d', 'last' => 'Y-m-d', 'skip' => array( 'Y-m-d', ... ) )
 *
 * @author Cody (lusky3)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SPPR_Proration_Calendar {

	const OPTION = 'sppr_proration_calendars';

	/** Season codes look like W2026-27 or S2027. */
	const CODE_PATTERN = '/^[WS]\d{4}(-\d{2})?$/';

	/** Longest first-to-last span accepted, in days (guards a typo'd year). */
	const MAX_SPAN_DAYS = 730;

	/**
	 * Sanitize callback for the option: validates a form submission and reports
	 * problems (see SPPR_Proration_Calendar_Form), or just normalizes input that
	 * is already in the stored shape.
	 *
	 * @param mixed $value Submitted or stored value.
	 * @return array Clean calendars keyed by season code, sorted by code.
	 */
	public static function sanitize( $value ) {
		return SPPR_Proration_Calendar_Form::validate( $value );
	}

	/**
	 * Pure cleaning, no side effects. Accepts the form's list-of-rows shape
	 * (each row carrying a 'season') and the stored code-keyed shape, so it is
	 * idempotent on its own output.
	 *
	 * @param mixed $value Raw value.
	 * @return array Clean calendars keyed by season code, sorted by code.
	 */
	public static function normalize( $value ) {
		$clean = array();
		foreach ( is_array( $value ) ? $value : array() as $key => $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$code = trim( (string) ( $row['season'] ?? $key ) );
			$cal  = self::clean_row( $row );
			if ( null !== $cal && ! isset( $clean[ $code ] ) && 1 === preg_match( self::CODE_PATTERN, $code ) ) {
				$clean[ $code ] = $cal;
			}
		}
		ksort( $clean );
		return $clean;
	}

	/**
	 * @param array $row Raw row.
	 * @return array|null Clean first/last/skip, or null when the row is unusable.
	 */
	public static function clean_row( array $row ) {
		$first = self::valid_date( $row['first'] ?? '' );
		$last  = self::valid_date( $row['last'] ?? '' );
		if ( null === $first || null === $last || $last < $first ) {
			return null;
		}
		if ( ( strtotime( $last . ' UTC' ) - strtotime( $first . ' UTC' ) ) > self::MAX_SPAN_DAYS * DAY_IN_SECONDS ) {
			return null;
		}
		return array(
			'first' => $first,
			'last'  => $last,
			'skip'  => self::clean_skip( $row['skip'] ?? array() ),
		);
	}

	/**
	 * @param mixed $skip Array of dates, or text with one per line / comma separated.
	 * @return string[] Valid dates, deduped and sorted.
	 */
	private static function clean_skip( $skip ) {
		$dates = array();
		foreach ( self::skip_tokens( $skip ) as $token ) {
			$date = self::valid_date( $token );
			if ( null !== $date ) {
				$dates[ $date ] = true;
			}
		}
		$dates = array_keys( $dates );
		sort( $dates );
		return $dates;
	}

	/**
	 * @param mixed $skip Array of dates, or text with one per line / comma separated.
	 * @return string[] Non-empty trimmed tokens, valid or not.
	 */
	public static function skip_tokens( $skip ) {
		$tokens = is_array( $skip ) ? $skip : preg_split( '/[\s,]+/', (string) $skip );
		return array_values( array_filter( array_map( 'trim', array_map( 'strval', (array) $tokens ) ), 'strlen' ) );
	}

	/**
	 * @param mixed $value Candidate date.
	 * @return string|null The trimmed Y-m-d when it is a real calendar date.
	 */
	public static function valid_date( $value ) {
		$value = trim( (string) $value );
		if ( 1 !== preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m ) ) {
			return null;
		}
		return checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ? $value : null;
	}

	/**
	 * @param string $season_code Season code.
	 * @return array|null The stored, valid calendar for the season, or null.
	 */
	public static function get( $season_code ) {
		$all = self::normalize( get_option( self::OPTION, array() ) );
		return $all[ $season_code ] ?? null;
	}

	/**
	 * Stable token for the season's calendar, for cache keys: changes whenever
	 * the calendar does, empty when none is configured.
	 *
	 * @param string $season_code Season code.
	 * @return string
	 */
	public static function cache_token( $season_code ) {
		$cal = self::get( $season_code );
		if ( null === $cal ) {
			return '';
		}
		return hash( 'sha256', $cal['first'] . '|' . $cal['last'] . '|' . implode( ',', $cal['skip'] ) );
	}

	/**
	 * Pick the date set a season is priced from.
	 *
	 * A configured calendar wins while the schedule is empty or does not yet
	 * reach the calendar's last night (so a half-uploaded schedule cannot
	 * shrink the total). Otherwise the schedule is used, or nothing.
	 *
	 * @param string   $season_code Season code.
	 * @param string[] $schedule    Distinct Y-m-d dates of the season's SportsPress events.
	 * @return array{source:string,dates:string[]} source is 'calendar', 'schedule' or 'none'.
	 */
	public static function select( $season_code, array $schedule ) {
		$cal   = self::get( $season_code );
		$dates = null === $cal ? array() : self::dates( $cal );
		if ( array() !== $dates && ( array() === $schedule || max( $schedule ) < end( $dates ) ) ) {
			return array(
				'source' => 'calendar',
				'dates' => $dates,
			);
		}
		if ( array() !== $schedule ) {
			return array(
				'source' => 'schedule',
				'dates' => $schedule,
			);
		}
		return array(
			'source' => 'none',
			'dates' => array(),
		);
	}

	/**
	 * @param array $cal Clean calendar.
	 * @return string[] Weekly Y-m-d nights from first through last, minus skips.
	 */
	public static function dates( array $cal ) {
		$dates = array();
		$end   = strtotime( $cal['last'] . ' UTC' );
		for ( $ts = strtotime( $cal['first'] . ' UTC' ); $ts <= $end; $ts += 7 * DAY_IN_SECONDS ) {
			$date = gmdate( 'Y-m-d', $ts );
			if ( ! in_array( $date, $cal['skip'], true ) ) {
				$dates[] = $date;
			}
		}
		return $dates;
	}
}

require_once __DIR__ . '/class-proration-calendar-form.php';
