<?php
/**
 * Form validation for the proration calendar option
 *
 * Unlike SPPR_Proration_Calendar::normalize(), which silently drops what it
 * cannot read, this tells the admin what was wrong and never lets an invalid
 * edit erase a calendar that was already saved.
 *
 * @author Cody (lusky3)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SPPR_Proration_Calendar_Form {

	/** @var int Counter for settings-error codes within one submission. */
	private static $count = 0;

	/**
	 * @param mixed $value Submitted value.
	 * @return array Clean calendars keyed by season code, sorted by code.
	 */
	public static function validate( $value ) {
		if ( ! self::is_form( $value ) ) {
			return SPPR_Proration_Calendar::normalize( $value );
		}
		$stored      = SPPR_Proration_Calendar::normalize( get_option( SPPR_Proration_Calendar::OPTION, array() ) );
		$clean       = array();
		$seen        = array();
		self::$count = 0;
		foreach ( $value as $row ) {
			$code = is_array( $row ) ? trim( (string) ( $row['season'] ?? '' ) ) : '';
			if ( '' === $code ) {
				continue; // A blank season code is the explicit way to delete a row.
			}
			if ( isset( $seen[ $code ] ) ) {
				self::report( "Season $code appears more than once; the first row was kept." );
				continue;
			}
			$seen[ $code ] = true;
			$cal           = self::resolve( $code, $row, $stored );
			if ( null !== $cal ) {
				$clean[ $code ] = $cal;
			}
		}
		ksort( $clean );
		return $clean;
	}

	/**
	 * @param mixed $value Raw value.
	 * @return bool Whether it is the form's list of rows (each with a 'season' key).
	 */
	private static function is_form( $value ) {
		foreach ( is_array( $value ) ? $value : array() as $row ) {
			if ( is_array( $row ) && array_key_exists( 'season', $row ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * @param string $code   Season code.
	 * @param array  $row    Submitted row.
	 * @param array  $stored Normalized stored calendars.
	 * @return array|null Calendar to store for the code, or null for none.
	 */
	private static function resolve( $code, array $row, array $stored ) {
		if ( 1 !== preg_match( SPPR_Proration_Calendar::CODE_PATTERN, $code ) ) {
			self::report( "Season code $code is not valid (expected like W2026-27 or S2027); the row was not saved." );
			return null;
		}
		$problem = self::row_problem( $row );
		if ( '' !== $problem ) {
			$outcome = isset( $stored[ $code ] ) ? 'The saved calendar was kept.' : 'The row was not saved.';
			self::report( "Season $code: $problem $outcome" );
			return $stored[ $code ] ?? null;
		}
		return self::checked_skip( $code, $row );
	}

	/**
	 * @param array $row Submitted row.
	 * @return string What is wrong with the first/last nights, or ''.
	 */
	private static function row_problem( array $row ) {
		$first = SPPR_Proration_Calendar::valid_date( $row['first'] ?? '' );
		$last  = SPPR_Proration_Calendar::valid_date( $row['last'] ?? '' );
		if ( null === $first || null === $last ) {
			return 'the first and last game nights must both be valid dates.';
		}
		if ( $last < $first ) {
			return 'the last game night is before the first.';
		}
		if ( null === SPPR_Proration_Calendar::clean_row( $row ) ) {
			return 'the season spans more than two years.';
		}
		return '';
	}

	/**
	 * Cleans a valid row's skipped nights, reporting each one that is dropped.
	 *
	 * @param string $code Season code.
	 * @param array  $row  Row with valid first/last.
	 * @return array Clean calendar.
	 */
	private static function checked_skip( $code, array $row ) {
		$cal      = SPPR_Proration_Calendar::clean_row( $row );
		$tokens   = SPPR_Proration_Calendar::skip_tokens( $row['skip'] ?? array() );
		$grid     = SPPR_Proration_Calendar::dates( array_merge( $cal, array( 'skip' => array() ) ) );
		$bad      = array_diff( $tokens, $cal['skip'] );
		$off_grid = array_diff( $cal['skip'], $grid );
		if ( array() !== $bad ) {
			self::report( "Season $code: skipped nights ignored because they are not valid YYYY-MM-DD dates: " . implode( ', ', $bad ) . '.' );
		}
		if ( array() !== $off_grid ) {
			self::report( "Season $code: skipped nights ignored because they are not on a game night (weekly from the first night): " . implode( ', ', $off_grid ) . '.' );
		}
		$cal['skip'] = array_values( array_intersect( $cal['skip'], $grid ) );
		return $cal;
	}

	/**
	 * @param string $message Plain-text message for the admin.
	 */
	private static function report( $message ) {
		if ( function_exists( 'add_settings_error' ) ) {
			add_settings_error( SPPR_Proration_Calendar::OPTION, 'sppr_cal_' . ( ++self::$count ), $message, 'error' );
		}
	}
}
