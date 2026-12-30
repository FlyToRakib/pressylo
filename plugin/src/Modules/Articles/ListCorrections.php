<?php
/**
 * Lists corrections.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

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
 * The newest first.
 */
final class ListCorrections extends Action {

	/**
	 * What is needed.
	 *
	 * @param Corrections          $corrections Adds them.
	 * @param CorrectionRepository $rows        All corrections.
	 * @param ArticleAccess        $access      Who may do what.
	 */
	public function __construct(
		private readonly Corrections $corrections,
		private readonly CorrectionRepository $rows,
		private readonly ArticleAccess $access,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'articles.list_corrections',
			__( 'Show corrections', 'pressylo' ),
			__( 'Lists corrections, clarifications, updates and retractions of articles.', 'pressylo' ),
			ActionEffect::Read,
			'access_newsroom',
			InputFields::describe(
				array_diff_key(
					ListQuery::get_schema_fields(
						array(
							'article_id'      => InputFields::id(),
							'correction_type' => InputFields::choice( array_column( CorrectionKind::cases(), 'value' ) ),
						),
						array( '-published' )
					),
					array( 'fields' => true )
				),
				array()
			),
			InputFields::describe_page( Corrections::get_fields() )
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
		$page = $this->rows->list( $this->access->get_visible_scope( $context->actor ), ListQuery::from_input( $input ) );
		_prime_post_caches( array_column( $page->rows, 'article_id' ), true, false );
		return $page->to_output( $this->corrections->describe( ... ) );
	}
}
