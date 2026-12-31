<?php
/**
 * Finds records with an action that lists them.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Newsroom;

use Closure;
use Pressylo\Core\Container;
use Pressylo\Extension\SearchProvider;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\ActionRunner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The action checks the permission and shows only what the person may see, so
 * no rule is written twice.
 */
final class ListSearch implements SearchProvider {

	/**
	 * What is needed.
	 *
	 * @param Container                                                                                             $container  Services.
	 * @param string                                                                                                $key        Type of the records.
	 * @param string                                                                                                $label      Name of the group of results.
	 * @param string                                                                                                $permission Who can open the screen.
	 * @param string                                                                                                $action     It lists the records and has the filter "search".
	 * @param Closure(array<string, mixed>): array{record_id: int, title: string, subtitle: string, route: string} $describe   A record as a result.
	 */
	public function __construct(
		private readonly Container $container,
		private readonly string $key,
		private readonly string $label,
		private readonly string $permission,
		private readonly string $action,
		private readonly Closure $describe,
	) {
	}

	/**
	 * Type of the records.
	 */
	public function get_key(): string {
		return $this->key;
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return $this->label;
	}

	/**
	 * Finds records.
	 *
	 * @param string $text  What was typed.
	 * @param Actor  $actor Who is searching.
	 * @param int    $limit Most results.
	 * @return list<array{record_id: int, title: string, subtitle: string, route: string}>
	 */
	public function find( string $text, Actor $actor, int $limit ): array {
		if ( ! $this->container->get( Policy::class )->can( $actor, $this->permission ) ) {
			return array();
		}
		try {
			$answer = $this->container->get( ActionRunner::class )->run( $this->action, array( 'filter' => array( 'search' => $text ) ), $actor );
		} catch ( ActionException ) {
			return array();
		}
		return array_values( array_map( $this->describe, array_slice( $answer['items'], 0, $limit ) ) );
	}
}
