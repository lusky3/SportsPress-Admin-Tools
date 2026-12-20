<?php
/**
 * Input parsing and entry preconditions for the FreeScout waitlist actions.
 *
 * Split out of SPLM_FreeScout_Waitlist, which keeps the provider, the four
 * actions and the presentation helpers. Everything here is validation that
 * runs before an action changes anything, and each method returns the value it
 * parsed or a WP_Error describing the refusal.
 *
 * @author Cody (lusky3)
 * @package SportsPress_League_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @SuppressWarnings(PHPMD.StaticAccess)
 */
class SPLM_FreeScout_Waitlist_Entries {

	/**
	 * Parse the offer input and load the entry it names, refusing anything that
	 * cannot be offered (or re-offered) before any state changes.
	 *
	 * @param array $params  Action params { entry_id, hours?, message? }.
	 * @param bool  $reoffer True for re-offer (entry must be offered).
	 * @return array|WP_Error { input: { id, hours, message }, row: object }
	 */
	public static function for_offer( array $params, bool $reoffer ) {
		$input = self::read_offer_input( $params );
		if ( is_wp_error( $input ) ) {
			return $input;
		}
		$row = self::entry_for_offer( $input['id'], $reoffer );
		return is_wp_error( $row ) ? $row : array(
			'input' => $input,
			'row'   => $row,
		);
	}

	/**
	 * Entry that must be in exactly one status (withdraw: offered, remove: queued).
	 *
	 * @param array  $params  Action params.
	 * @param string $status  Required status.
	 * @param string $message Refusal sentence.
	 * @return object|WP_Error
	 */
	public static function entry_with_status( array $params, string $status, string $message ) {
		$id = self::entry_id( $params );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$row = self::find_entry( $id );
		if ( is_wp_error( $row ) ) {
			return $row;
		}
		return $status === $row->status ? $row : new WP_Error( 'splm_waitlist_bad_status', $message, array( 'status' => 409 ) );
	}

	/**
	 * Parse and validate entry_id, hours and message.
	 *
	 * @param array $params Action params.
	 * @return array|WP_Error { id:int, hours:int, message:string }
	 */
	private static function read_offer_input( array $params ) {
		$id      = self::entry_id( $params );
		$hours   = self::read_hours( $params );
		$message = self::read_message( $params );

		foreach ( array( $id, $hours, $message ) as $part ) {
			if ( is_wp_error( $part ) ) {
				return $part;
			}
		}

		return array(
			'id'      => $id,
			'hours'   => $hours,
			'message' => $message,
		);
	}

	/**
	 * @param array $params Action params.
	 * @return int|WP_Error
	 */
	private static function read_hours( array $params ) {
		$hours = SPLM_Waitlist_Offer::validate_hours( $params['hours'] ?? null );
		if ( ! is_wp_error( $hours ) ) {
			return $hours;
		}
		return new WP_Error(
			'bad_hours',
			sprintf( 'The claim window must be a whole number of hours between %1$d and %2$d.', SPLM_Waitlist_Offer::MIN_HOURS, SPLM_Waitlist_Offer::MAX_HOURS ),
			array( 'status' => 400 )
		);
	}

	/**
	 * @param array $params Action params.
	 * @return string|WP_Error
	 */
	private static function read_message( array $params ) {
		$raw = $params['message'] ?? null;
		if ( null !== $raw && ! is_scalar( $raw ) ) {
			return new WP_Error( 'bad_message', 'The offer message must be plain text.', array( 'status' => 400 ) );
		}
		$message = SPLM_Waitlist_Offer::validate_offer_message( $raw );
		if ( ! is_wp_error( $message ) ) {
			return $message;
		}
		return new WP_Error(
			'bad_message',
			sprintf( 'The offer message must be %d characters or fewer.', SPLM_Waitlist_Offer::MAX_OFFER_MESSAGE_LENGTH ),
			array( 'status' => 400 )
		);
	}

	/**
	 * @param array $params Action params.
	 * @return int|WP_Error
	 */
	private static function entry_id( array $params ) {
		$id = isset( $params['entry_id'] ) && is_numeric( $params['entry_id'] ) ? (int) $params['entry_id'] : 0;
		if ( $id <= 0 ) {
			return new WP_Error( 'bad_params', 'An entry_id is required.', array( 'status' => 400 ) );
		}
		return $id;
	}

	/**
	 * The entry the agent is acting on, or the reason it cannot be.
	 *
	 * @param int $id Entry id.
	 * @return object|WP_Error
	 */
	private static function find_entry( int $id ) {
		$row = SPLM_Waitlist_Database::get( $id );
		if ( ! $row ) {
			return new WP_Error( 'splm_waitlist_not_found', 'Waitlist entry not found.', array( 'status' => 404 ) );
		}
		return $row;
	}

	/**
	 * Preconditions for offer (queued or expired) and re-offer (offered).
	 *
	 * The offer rules mirror SPLM_Waitlist_Offer::offerable_row(), which is
	 * private: status via can_offer(), and a registration product to send the
	 * player to. A re-offer needs the product too, so that the old offer is
	 * not withdrawn only for the new one to be refused.
	 *
	 * @param int  $id      Entry id.
	 * @param bool $reoffer True for re-offer (status offered).
	 * @return object|WP_Error
	 */
	private static function entry_for_offer( int $id, bool $reoffer ) {
		$row = self::find_entry( $id );
		if ( is_wp_error( $row ) ) {
			return $row;
		}
		$refusal = self::offer_refusal( $row, $reoffer );
		return $refusal ?? $row;
	}

	/**
	 * Why an entry cannot be offered, or null when it can.
	 *
	 * @param object $row     The entry.
	 * @param bool   $reoffer True for re-offer (status offered).
	 * @return WP_Error|null
	 */
	private static function offer_refusal( $row, bool $reoffer ): ?WP_Error {
		$bad_status = $reoffer ? SPLM_Waitlist_Database::STATUS_OFFERED !== $row->status : ! SPLM_Waitlist_Offer::can_offer( $row->status );
		if ( $bad_status ) {
			return new WP_Error(
				'splm_waitlist_bad_status',
				$reoffer ? 'Only an offered entry can be re-offered.' : 'Only a queued or expired entry can be offered a spot.',
				array( 'status' => 409 )
			);
		}
		if ( (int) $row->target_product_id <= 0 ) {
			return new WP_Error(
				'splm_waitlist_no_target',
				'This entry has no registration product set. Choose one before offering the spot.',
				array( 'status' => 409 )
			);
		}
		return null;
	}
}
