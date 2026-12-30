<?php
/**
 * Who gets a push message.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\WebPush;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A group of readers.
 */
final readonly class PushAudience {

	public const BREAKING  = 'breaking';
	public const FOLLOWERS = 'followers';
	public const EVERYONE  = 'everyone';
	public const KINDS     = array( self::BREAKING, self::FOLLOWERS, self::EVERYONE );

	/**
	 * Describes the group.
	 *
	 * @param string                                                            $kind                One of KINDS.
	 * @param int                                                               $most_a_day          Whoever had so many today gets no more. 0 for no limit.
	 * @param array{section?: list<int>, topic?: list<int>, author?: list<int>} $topics              For FOLLOWERS.
	 * @param bool                                                              $is_without_breaking Leaves out those who got it as breaking news.
	 */
	public function __construct(
		public string $kind,
		public int $most_a_day = 0,
		public array $topics = array(),
		public bool $is_without_breaking = false,
	) {
	}

	/**
	 * Name that people see.
	 *
	 * @param string $kind One of KINDS.
	 */
	public static function get_label( string $kind ): string {
		return match ( $kind ) {
			self::BREAKING  => __( 'Who wants breaking news', 'pressylo' ),
			self::FOLLOWERS => __( 'Who follows its section, topics or author', 'pressylo' ),
			default         => __( 'Everybody', 'pressylo' ),
		};
	}
}
