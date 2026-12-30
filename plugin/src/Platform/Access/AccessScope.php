<?php
/**
 * What a person may see.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Access;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Everything, nothing, or records of certain sections, students and so on.
 */
final readonly class AccessScope {

	/**
	 * A scope.
	 *
	 * @param bool                 $is_everything No limit.
	 * @param array<string, int[]> $allowed       Ids by type. One match is enough.
	 */
	private function __construct( public bool $is_everything, private array $allowed ) {
	}

	/**
	 * No limit.
	 */
	public static function everything(): self {
		return new self( true, array() );
	}

	/**
	 * Nothing at all.
	 */
	public static function nothing(): self {
		return new self( false, array() );
	}

	/**
	 * Only these.
	 *
	 * @param array<string, int[]> $allowed Ids by type, e.g. "section" => 4, 7.
	 */
	public static function limited_to( array $allowed ): self {
		return new self( false, $allowed );
	}

	/**
	 * Whether nothing at all may be seen.
	 */
	public function is_empty(): bool {
		return ! $this->is_everything && array() === array_filter( $this->allowed );
	}

	/**
	 * Allowed ids of one type.
	 *
	 * @param string $type For example "section".
	 * @return list<int>
	 */
	public function get_ids( string $type ): array {
		return array_values( $this->allowed[ $type ] ?? array() );
	}

	/**
	 * Whether a record is inside.
	 *
	 * @param array<string, int> $record_scope Where the record belongs, e.g. "section" => 4.
	 */
	public function contains( array $record_scope ): bool {
		if ( $this->is_everything ) {
			return true;
		}
		foreach ( $record_scope as $type => $id ) {
			if ( in_array( $id, $this->get_ids( $type ), true ) ) {
				return true;
			}
		}
		return false;
	}
}
