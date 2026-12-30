<?php
/**
 * Action: list news tips.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\NewsTips;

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
 * Few people may see them.
 */
final class ListNewsTips extends Action {

	/**
	 * What is needed.
	 *
	 * @param NewsTipRepository $table All tips.
	 * @param NewsTips          $tips  Their rules.
	 */
	public function __construct(
		private readonly NewsTipRepository $table,
		private readonly NewsTips $tips,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'news_tips.list_news_tips',
			__( 'Show news tips', 'pressylo' ),
			__( 'Lists news tips of readers, the newest first.', 'pressylo' ),
			ActionEffect::Read,
			'view_news_tips',
			InputFields::describe( ListQuery::get_schema_fields( array( 'status' => InputFields::choice( NewsTipRepository::STATES ) ) ), array() ),
			InputFields::describe_page( NewsTips::get_list_fields() ),
			is_interactive_only: true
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
		return $this->table->list( AccessScope::everything(), ListQuery::from_input( $input ) )->to_output( $this->tips->describe_for_list( ... ) );
	}
}
