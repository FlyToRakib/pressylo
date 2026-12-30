<?php
/**
 * Action: list comments of readers.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Comments;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use WP_Comment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only of articles that the person may see.
 */
final class ListComments extends Action {

	private const PAGE_SIZE = 50;

	/**
	 * What is needed.
	 *
	 * @param CommentRepository $comments Finds them.
	 */
	public function __construct( private readonly CommentRepository $comments ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'comments.list_comments',
			__( 'Show comments of readers', 'pressylo' ),
			__( 'Lists comments of readers, all or by state: waiting, approved, spam or trash.', 'pressylo' ),
			ActionEffect::Read,
			'moderate_comments',
			InputFields::describe(
				array(
					'filter' => array(
						'type'       => 'object',
						'properties' => array(
							'state'      => InputFields::choice( array_keys( CommentRepository::STATES ) ),
							'article_id' => InputFields::id(),
							'search'     => InputFields::text( 100, 1 ),
						),
						'default'    => array(),
					),
					'cursor' => InputFields::text( 20 ),
				),
				array()
			),
			InputFields::describe_page( Comments::get_fields() )
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array {
		$filter = $input['filter'];
		$ids    = $this->comments->find_page( $context->scope, $filter['state'] ?? '', $filter['article_id'] ?? 0, trim( $filter['search'] ?? '' ), (int) $input['cursor'], self::PAGE_SIZE + 1 );
		$shown  = array_slice( $ids, 0, self::PAGE_SIZE );
		_prime_comment_caches( $shown );
		$found = array_values( array_filter( array_map( get_comment( ... ), $shown ), static fn( mixed $comment ): bool => $comment instanceof WP_Comment ) );
		_prime_post_caches( array_map( intval( ... ), array_column( $found, 'comment_post_ID' ) ), true, false );
		return array(
			'items'       => array_map( Comments::describe( ... ), $found ),
			'next_cursor' => count( $ids ) > self::PAGE_SIZE ? (string) end( $shown ) : null,
		);
	}
}
