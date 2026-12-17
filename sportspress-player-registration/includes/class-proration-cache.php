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
	 * @param int    $object_id Object whose terms changed (unused).
	 * @param array  $terms     Terms (unused).
	 * @param array  $tt_ids    Term taxonomy ids (unused).
	 * @param string $taxonomy  Taxonomy that changed.
	 */
	public static function bump_for_terms( $object_id, $terms, $tt_ids, $taxonomy ) {
		if ( 'sp_season' === $taxonomy ) {
			self::bump();
		}
	}
}
