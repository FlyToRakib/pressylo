<?php
/**
 * A poll. Without a choice it is the newest one that is open.
 *
 * @var array<string, mixed> $args What the editor chose.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** This action is documented in the developer guide. */
do_action( 'pressylo_poll', (int) ( $args['pollId'] ?? 0 ) );
