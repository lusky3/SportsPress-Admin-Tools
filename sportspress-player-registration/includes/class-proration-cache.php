<?php
/**
 * Schedule-state version for the proration cache
 *
 * A season's proration is cached per day. That cache must not outlive a
 * schedule change, or customers can pay a different price than the admin
 * preview shows. Any change to an sp_event, or to which season it belongs to,
 * bumps a version that is part of the cache key.
 *
 * @author Cody (lusky3)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SPPR_Proration_Cache {

	const OPTION = 'sppr_proration_schedule_version';

	public static function register() {
		add_action( 'save_post_sp_event', array( __CLASS__, 'bump' ) );
		add_action( 'before_delete_post', array( __CLASS__, 'bump_for_post' ) );
		add_action( 'trashed_post', array( __CLASS__, 'bump_for_post' ) );
		add_action( 'untrashed_post', array( __CLASS__, 'bump_for_post' ) );
		add_action( 'set_object_terms', array( __CLASS__, 'bump_for_terms' ), 10, 4 );
		add_action( 'deleted_term_relationships', array( __CLASS__, 'bump_for_removed' ), 10, 3 );
		add_action( 'delete_sp_season', array( __CLASS__, 'bump' ) );
		add_action( 'edited_sp_season', array( __CLASS__, 'bump' ) );
		add_action( 'created_sp_season', array( __CLASS__, 'bump' ) );
	}

	/** @return string Current schedule version ('0' before any change). */
	public static function version() {
		return (string) get_option( self::OPTION, '0' );
	}

	public static function bump() {
		update_option( self::OPTION, time() . '-' . wp_rand(), false );
	}

	/**
	 * @param int $post_id Post that was deleted, trashed or restored.
	 */
	public static function bump_for_post( $post_id ) {
		if ( 'sp_event' === get_post_type( $post_id ) ) {
			self::bump();
		}
	}

	/**
	 * set_object_terms callback: (object_id, terms, tt_ids, taxonomy, ...).
	 * Only the object and the taxonomy matter, so the taxonomy is read with
	 * func_get_arg() rather than declaring parameters this method ignores.
	 *
	 * @param int $object_id Object whose terms changed.
	 */
	public static function bump_for_terms( $object_id ) {
		if ( 'sp_season' === func_get_arg( 3 ) && 'sp_event' === get_post_type( $object_id ) ) {
			self::bump();
		}
	}

	/**
	 * deleted_term_relationships callback: (object_id, tt_ids, taxonomy).
	 * The taxonomy is read with func_get_arg() for the same reason as above.
	 *
	 * @param int $object_id Object that lost terms.
	 */
	public static function bump_for_removed( $object_id ) {
		if ( 'sp_season' === func_get_arg( 2 ) && 'sp_event' === get_post_type( $object_id ) ) {
			self::bump();
		}
	}
}
