<?php
/**
 * Average team age from raw date-of-birth candidates.
 *
 * Pure: takes the aggregator's player set plus candidate DOB strings and
 * returns team and league averages (the league average only counts teams whose own average is shown). It never outputs a DOB or an individual
 * age; averages are withheld until enough players on a team have a known age.
 *
 * @author Cody (lusky3)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SPLM_Team_Ages {

	/**
	 * Fewest players with a known age before an average is shown.
	 */
	const MIN_KNOWN = 5;

	/**
	 * Plausible playing-age window, in whole years (inclusive).
	 *
	 * SportsPress post_date is usually the record-creation date on this site
	 * (records from 2016 on); those start passing the 16-year floor around the
	 * 2032 season, so revisit this then.
	 */
	const MIN_AGE = 16;
	const MAX_AGE = 90;

	/**
	 * Parse a raw DOB string into Y-m-d.
	 *
	 * Accepts dd/mm/yyyy, yyyy-mm-dd and yyyy-mm-dd hh:mm:ss (time ignored).
	 *
	 * @param string $raw Raw candidate.
	 * @return string|null Y-m-d, or null when unparseable or not a real date.
	 */
	public static function parse_dob( string $raw ): ?string {
		$raw = trim( $raw );
		if ( preg_match( '#^(\d{2})/(\d{2})/(\d{4})$#', $raw, $m ) ) {
			list( , $day, $month, $year ) = $m;
		} elseif ( preg_match( '#^(\d{4})-(\d{2})-(\d{2})(?: \d{2}:\d{2}:\d{2})?$#', $raw, $m ) ) {
			list( , $year, $month, $day ) = $m;
		} else {
			return null;
		}
		if ( ! checkdate( (int) $month, (int) $day, (int) $year ) ) {
			return null;
		}
		return $year . '-' . $month . '-' . $day;
	}

	/**
	 * Whole completed years between a DOB and a reference date.
	 *
	 * @param string $dob Raw DOB candidate (any accepted format).
	 * @param string $ref Reference date, Y-m-d.
	 * @return int|null Age, or null when unparseable or outside 16..90.
	 */
	public static function age_on( string $dob, string $ref ): ?int {
		$parsed = self::parse_dob( $dob );
		$ref_ts = self::parse_dob( $ref );
		if ( null === $parsed || null === $ref_ts ) {
			return null;
		}
		$age = (int) substr( $ref_ts, 0, 4 ) - (int) substr( $parsed, 0, 4 );
		if ( substr( $ref_ts, 5 ) < substr( $parsed, 5 ) ) {
			--$age;
		}
		return ( $age >= self::MIN_AGE && $age <= self::MAX_AGE ) ? $age : null;
	}

	/**
	 * First candidate that parses and yields a plausible age.
	 *
	 * @param array  $candidates Raw strings in priority order.
	 * @param string $ref        Reference date, Y-m-d.
	 * @return string|null Y-m-d of the chosen DOB, or null.
	 */
	public static function pick( array $candidates, string $ref ): ?string {
		foreach ( $candidates as $raw ) {
			$parsed = self::parse_dob( (string) $raw );
			if ( null !== $parsed && null !== self::age_on( $parsed, $ref ) ) {
				return $parsed;
			}
		}
		return null;
	}

	/**
	 * Team and league average ages for a player set.
	 *
	 * @param array  $players player_id => array( team, team_id, div_id, div_name, ... ).
	 * @param array  $dobs    player_id => list of raw DOB candidates, priority order.
	 * @param string $ref     Reference date, Y-m-d.
	 * @return array array( teams => rows, league => row, as_of => ref ).
	 */
	public static function summarise( array $players, array $dobs, string $ref ): array {
		$teams  = array();
		foreach ( $players as $player_id => $player ) {
			$team_id = (int) ( $player['team_id'] ?? 0 );
			if ( $team_id <= 0 ) {
				continue;
			}
			$dob = self::pick( (array) ( $dobs[ $player_id ] ?? array() ), $ref );
			$age = null === $dob ? null : self::age_on( $dob, $ref );
			if ( ! isset( $teams[ $team_id ] ) ) {
				$teams[ $team_id ] = array(
					'team_id'     => $team_id,
					'team'        => (string) ( $player['team'] ?? '' ),
					'division_id' => (int) ( $player['div_id'] ?? 0 ),
					'division'    => (string) ( $player['div_name'] ?? '' ),
					'sum'         => 0,
					'known'       => 0,
					'players'     => 0,
				);
			}
			self::tally( $teams[ $team_id ], $age );
		}
		$league = self::league_tally( $teams );
		$rows   = array_map( array( __CLASS__, 'finish' ), array_values( $teams ) );
		usort( $rows, array( __CLASS__, 'compare' ) );
		return array(
			'teams'  => $rows,
			'league' => self::finish( $league ),
			'as_of'  => $ref,
		);
	}

	/**
	 * League tally: ages only from teams whose own average is published.
	 *
	 * Counting a hidden team's ages would let a reader recover them by
	 * subtracting the published teams from the league figure. Players still
	 * counts everyone on a team.
	 *
	 * @param array $teams Team tallies keyed by team id.
	 * @return array Tally with sum/known/players.
	 */
	private static function league_tally( array $teams ): array {
		$league = array(
			'sum'     => 0,
			'known'   => 0,
			'players' => 0,
		);
		foreach ( $teams as $team ) {
			$league['players'] += $team['players'];
			if ( $team['known'] >= self::MIN_KNOWN ) {
				$league['known'] += $team['known'];
				$league['sum']   += $team['sum'];
			}
		}
		return $league;
	}

	/**
	 * Add one player to a running tally.
	 *
	 * @param array    $tally Tally with sum/known/players (by reference).
	 * @param int|null $age   Player age, or null when unknown.
	 */
	private static function tally( array &$tally, ?int $age ): void {
		++$tally['players'];
		if ( null !== $age ) {
			++$tally['known'];
			$tally['sum'] += $age;
		}
	}

	/**
	 * Turn a tally into an output row (drops the running sum).
	 *
	 * @param array $tally Tally with sum/known/players plus any team fields.
	 * @return array Row with average_age (float, or null below MIN_KNOWN).
	 */
	private static function finish( array $tally ): array {
		$enough = $tally['known'] >= self::MIN_KNOWN;
		$avg    = $enough ? round( $tally['sum'] / (float) $tally['known'], 1 ) : null;
		unset( $tally['sum'] );
		$row = array();
		foreach ( $tally as $key => $value ) {
			if ( 'known' === $key ) {
				$row['average_age'] = $avg;
			}
			$row[ $key ] = $value;
		}
		return $row;
	}

	/**
	 * Oldest first; null averages last; ties by team name.
	 *
	 * @param array $a Row.
	 * @param array $b Row.
	 * @return int
	 */
	public static function compare( array $a, array $b ): int {
		if ( $a['average_age'] !== $b['average_age'] ) {
			if ( null === $a['average_age'] ) {
				return 1;
			}
			return ( null === $b['average_age'] || $a['average_age'] > $b['average_age'] ) ? -1 : 1;
		}
		return strcasecmp( $a['team'] ?? '', $b['team'] ?? '' );
	}
}
