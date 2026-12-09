<?php
/**
 * Raw date-of-birth candidates for a batch of players.
 *
 * Source order (decision D1): the linked account's arl_dob, then the newest
 * order's arl_dob for that account, then the SportsPress birthday (the
 * sp_player post_date). Values are returned raw and unparsed; SPLM_Team_Ages
 * validates them. The only player-to-account link is the sp_user post meta.
 *
 * @author Cody (lusky3)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SPLM_Player_Birthdates {

	/**
	 * Candidate DOB strings per player.
	 *
	 * @param array $player_ids Player (sp_player) post ids.
	 * @return array player_id => list( user_dob?, order_dob?, post_date? ); empties omitted.
	 */
	public static function candidates( array $player_ids ): array {
		$ids = array_values( array_unique( array_filter( array_map( 'intval', $player_ids ), fn( $id ) => $id > 0 ) ) );
		if ( ! $ids ) {
			return array();
		}

		update_meta_cache( 'post', $ids );
		_prime_post_caches( $ids, false, false );
		$users = self::linked_users( $ids );
		$uids  = array_values( array_unique( $users ) );
		if ( $uids ) {
			update_meta_cache( 'user', $uids );
		}
		$orders = self::newest_order_dobs( $uids );

		$out = array();
		foreach ( $ids as $id ) {
			$uid         = $users[ $id ] ?? 0;
			$out[ $id ] = array_values(
				array_filter(
					array(
						$uid ? (string) get_user_meta( $uid, 'arl_dob', true ) : '',
						$orders[ $uid ] ?? '',
						(string) get_post_field( 'post_date', $id ),
					),
					fn( $value ) => '' !== trim( $value )
				)
			);
		}

		return $out;
	}

	/**
	 * Player id => account id, for players with a valid sp_user.
	 *
	 * @param array $ids Player ids.
	 * @return array
	 */
	private static function linked_users( array $ids ): array {
		$users = array();
		foreach ( $ids as $id ) {
			$raw = get_post_meta( $id, 'sp_user', true );
			$uid = is_scalar( $raw ) && ctype_digit( (string) $raw ) ? (int) $raw : 0;
			if ( $uid > 0 ) {
				$users[ $id ] = $uid;
			}
		}

		return $users;
	}

	/**
	 * Account id => arl_dob of that customer's newest order that has one.
	 *
	 * @param array $user_ids Account ids.
	 * @return array
	 */
	private static function newest_order_dobs( array $user_ids ): array {
		if ( ! $user_ids || ! function_exists( 'wc_get_order' ) ) {
			return array();
		}

		$rows = self::order_rows( $user_ids );
		$dobs = array();
		foreach ( $rows as $row ) {
			$uid = (int) $row->user_id;
			if ( ! isset( $dobs[ $uid ] ) ) {
				$dobs[ $uid ] = (string) $row->dob;
			}
		}

		return $dobs;
	}

	/**
	 * One query, newest order first: rows of (user_id, dob).
	 *
	 * @param array $user_ids Account ids.
	 * @return array
	 */
	private static function order_rows( array $user_ids ): array {
		global $wpdb;

		// One bound string of ints keeps the SQL a pure literal (no interpolated placeholder list).
		$id_list = implode( ',', array_map( 'intval', $user_ids ) );

		if ( self::uses_hpos() ) {
			return (array) $wpdb->get_results(
				$wpdb->prepare(
					"SELECT o.customer_id AS user_id, m.meta_value AS dob FROM {$wpdb->prefix}wc_orders o INNER JOIN {$wpdb->prefix}wc_orders_meta m ON m.order_id = o.id AND m.meta_key = 'arl_dob' AND m.meta_value <> '' WHERE o.type IN ( 'shop_order', 'shop_subscription' ) AND o.status NOT IN ( 'trash', 'auto-draft', 'draft' ) AND FIND_IN_SET( o.customer_id, %s ) ORDER BY o.id DESC",
					$id_list
				)
			);
		}

		return (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT c.meta_value AS user_id, d.meta_value AS dob FROM {$wpdb->postmeta} c INNER JOIN {$wpdb->posts} p ON p.ID = c.post_id AND p.post_type IN ( 'shop_order', 'shop_subscription' ) AND p.post_status NOT IN ( 'trash', 'auto-draft', 'draft' ) INNER JOIN {$wpdb->postmeta} d ON d.post_id = c.post_id AND d.meta_key = 'arl_dob' AND d.meta_value <> '' WHERE c.meta_key = '_customer_user' AND FIND_IN_SET( c.meta_value, %s ) ORDER BY c.post_id DESC",
				$id_list
			)
		);
	}

	/**
	 * Whether WooCommerce stores orders in the HPOS tables.
	 *
	 * @return bool
	 */
	private static function uses_hpos(): bool {
		$util = '\Automattic\WooCommerce\Utilities\OrderUtil';

		return class_exists( $util ) && $util::custom_orders_table_usage_is_enabled();
	}
}
