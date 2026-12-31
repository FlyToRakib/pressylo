<?php
/**
 * Lists the topics.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Taxonomy;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * In pages, because an old newspaper has many thousands.
 */
final class ListTopics extends Action {

	private const PAGE_SIZE = 50;

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'taxonomy.list_topics',
			__( 'Show topics', 'pressylo' ),
			__( 'Lists topics by name or by number of articles, and finds them by name.', 'pressylo' ),
			ActionEffect::Read,
			'access_newsroom',
			InputFields::describe(
				array(
					'filter' => array( 'default' => array() ) + InputFields::describe(
						array(
							'search' => InputFields::text( 100 ),
							'ids'    => InputFields::ids( 100 ),
						),
						array()
					),
					'sort'   => array( 'default' => 'name' ) + InputFields::choice( array( 'name', 'article_count', '-article_count' ) ),
					'cursor' => InputFields::text( 10 ),
				),
				array()
			),
			InputFields::describe_page( Terms::get_fields() )
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Everybody in the Newsroom may see them.
		$page  = max( 1, (int) $input['cursor'] );
		$terms = get_terms(
			array(
				'taxonomy'   => Terms::TOPIC,
				'hide_empty' => false,
				'orderby'    => 'name' === $input['sort'] ? 'name' : 'count',
				'order'      => '-article_count' === $input['sort'] ? 'DESC' : 'ASC',
				'search'     => trim( $input['filter']['search'] ?? '' ),
				'include'    => $input['filter']['ids'] ?? array(),
				// One more tells whether there is a next page.
				'number'     => self::PAGE_SIZE + 1,
				'offset'     => ( $page - 1 ) * self::PAGE_SIZE,
			)
		);
		$terms = array_values( array_filter( (array) $terms, static fn( mixed $term ): bool => $term instanceof WP_Term ) );
		return array(
			'items'       => array_map( Terms::describe( ... ), array_slice( $terms, 0, self::PAGE_SIZE ) ),
			'next_cursor' => count( $terms ) > self::PAGE_SIZE ? (string) ( $page + 1 ) : null,
		);
	}
}
