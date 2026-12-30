<?php
/**
 * Show articles with a problem.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\ListQuery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Part of the search module.
 */
final class ListSearchProblems extends Action {

	/**
	 * What is needed.
	 *
	 * @param SearchProblemRepository $problems What was found.
	 */
	public function __construct( private readonly SearchProblemRepository $problems ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'seo.list_search_problems',
			__( 'Show articles with a problem', 'pressylo' ),
			__( 'Lists public articles that one of the checks for search engines has found.', 'pressylo' ),
			ActionEffect::Read,
			'edit_seo',
			InputFields::describe( ListQuery::get_schema_fields( array( 'check' => InputFields::text( 60 ) ), array( '-article' ) ), array() ),
			InputFields::describe_page(
				array(
					'id'         => array( 'type' => 'integer' ),
					'article_id' => array( 'type' => 'integer' ),
					'headline'   => array( 'type' => 'string' ),
					'check'      => array( 'type' => 'string' ),
					'found_at'   => array( 'type' => 'string' ),
				)
			)
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Everybody with the permission sees all of them.
		$page = $this->problems->list( AccessScope::everything(), ListQuery::from_input( $input ) );
		_prime_post_caches( array_column( $page->rows, 'article_id' ), false, false );
		return $page->to_output(
			static fn( array $row ): array => array(
				'id'         => $row['id'],
				'article_id' => $row['article_id'],
				'headline'   => PageDescriber::read_text( (string) get_post_field( 'post_title', $row['article_id'] ) ),
				'check'      => $row['check_key'],
				'found_at'   => $row['found_at'],
			)
		);
	}
}
