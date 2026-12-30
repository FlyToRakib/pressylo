<?php
/**
 * Pages that show something old.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\PageCache;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Marks for caches that know them, addresses for the others.
 */
final readonly class ChangedPages {

	/**
	 * What has changed.
	 *
	 * @param list<string> $marks     Marks of pages.
	 * @param list<string> $addresses The same pages by address.
	 * @param bool         $is_all    Every page has changed, e.g. a menu.
	 */
	public function __construct(
		public array $marks = array(),
		public array $addresses = array(),
		public bool $is_all = false,
	) {
	}

	/**
	 * Both together.
	 *
	 * @param self $other More pages.
	 */
	public function add( self $other ): self {
		return new self(
			array_values( array_unique( array_merge( $this->marks, $other->marks ) ) ),
			array_values( array_unique( array_merge( $this->addresses, $other->addresses ) ) ),
			$this->is_all || $other->is_all
		);
	}
}
