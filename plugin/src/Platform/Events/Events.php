<?php
/**
 * Tells listeners what happened.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Events;

use Pressylo\Platform\Access\Actor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Everything is saved before, so a listener that fails cannot undo it.
 */
final class Events {

	/**
	 * Hook that gets every event.
	 */
	public const ALL = 'pressylo_event';

	/**
	 * Tells about one event.
	 *
	 * @param string               $name    Its name, without "pressylo_".
	 * @param array<string, mixed> $payload What happened. Ids, no personal data.
	 * @param Actor                $actor   Who did it.
	 */
	public static function send( string $name, array $payload, Actor $actor ): void {
		/**
		 * A fact, e.g. pressylo_article_published.
		 *
		 * @since 0.1.0
		 *
		 * @param array<string, mixed> $payload What happened.
		 * @param Actor                $actor   Who did it.
		 */
		do_action( "pressylo_{$name}", $payload, $actor );

		/**
		 * Every event, for those who listen to many.
		 *
		 * @since 0.1.0
		 *
		 * @param string               $name    Name of the event.
		 * @param array<string, mixed> $payload What happened.
		 * @param Actor                $actor   Who did it.
		 */
		do_action( 'pressylo_event', $name, $payload, $actor );
	}
}
