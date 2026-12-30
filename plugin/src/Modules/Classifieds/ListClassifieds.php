<?php
/**
 * Lists notices.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Classifieds;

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
 * With their texts.
 */
final class ListClassifieds extends Action {

	/**
	 * What is needed.
	 *
	 * @param Classifieds          $classifieds Their rules.
	 * @param ClassifiedRepository $rows        The notices.
	 */
	public function __construct(
		private readonly Classifieds $classifieds,
		private readonly ClassifiedRepository $rows,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'classifieds.list_classifieds',
			__( 'Show classifieds', 'pressylo' ),
			__( 'Lists notices: waiting, public and ended.', 'pressylo' ),
			ActionEffect::Read,
			'manage_classifieds',
			InputFields::describe(
				ListQuery::get_schema_fields(
					array(
						'status'   => InputFields::choice( ClassifiedRepository::STATES ),
						'category' => ClassifiedCategory::get_schema(),
						'search'   => InputFields::text( 100 ),
					)
				),
				array()
			),
			InputFields::describe_page( Classifieds::get_fields() )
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
		return $this->rows->list( $context->scope, ListQuery::from_input( $input ) )->to_output( $this->classifieds->describe( ... ) );
	}
}
