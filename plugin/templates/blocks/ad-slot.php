<?php
/**
 * A place for ads that the ad team made.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Key of an own place for ads.
 *
 * @since 1.0.0
 *
 * @param string $key Empty when it does not exist.
 * @param int    $id  Its number.
 */
$pressylo_slot = (string) apply_filters( 'pressylo_ad_slot_key', '', (int) ( $args['slotId'] ?? 0 ) );
if ( '' !== $pressylo_slot ) {
	/** This action is documented in the developer guide. */
	do_action( 'pressylo_ad_slot', $pressylo_slot );
}
