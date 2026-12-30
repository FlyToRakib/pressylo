<?php
/**
 * Action: list polls.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Polls;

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
 * The newest first.
 */
final class ListPolls extends Action {

	/**
	 * What is needed.
	 *
	 * @param PollRepository $table All polls.
	 * @param Polls          $polls Their rules.
	 */
	public function __construct(
		private readonly PollRepository $table,
		private readonly Polls $polls,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		$filters = array(
			'status' => InputFields::choice( Polls::STATES ),
			'search' => InputFields::text( 100 ),
		);
		return new ActionDefinition(
			'polls.list_polls',
			__( 'Show polls', 'pressylo' ),
			__( 'Lists the polls with their results, the newest first.', 'pressylo' ),
			ActionEffect::Read,
			'manage_polls',
			InputFields::describe( ListQuery::get_schema_fields( $filters ), array() ),
			InputFields::describe_page( Polls::get_fields() )
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- They are the same for everybody who may see them.
		$page    = $this->table->list( AccessScope::everything(), ListQuery::from_input( $input ) );
		$options = $this->table->find_options( array_column( $page->rows, 'id' ) );
		return $page->to_output( fn( array $row ): array => $this->polls->describe( $row, $options[ $row['id'] ] ) );
	}
}
