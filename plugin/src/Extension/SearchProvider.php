<?php
/**
 * One kind of thing that the search of the Newsroom finds.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Extension;

use Pressylo\Platform\Access\Actor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A module makes its records findable. Its key is the record type.
 */
interface SearchProvider extends Registrable {

	/**
	 * Name of the group of results, e.g. "People".
	 */
	public function get_label(): string;

	/**
	 * Finds records that the person may see.
	 *
	 * @param string $text  At least two letters.
	 * @param Actor  $actor Who is searching.
	 * @param int    $limit Most results.
	 * @return list<array{record_id: int, title: string, subtitle: string, route: string}>
	 */
	public function find( string $text, Actor $actor, int $limit ): array;
}
