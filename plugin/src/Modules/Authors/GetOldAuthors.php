<?php
/**
 * Shows whether another plugin has left authors.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Authors;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * So the list of authors can offer to take them over.
 */
final class GetOldAuthors extends Action {

	/**
	 * What is needed.
	 *
	 * @param OldAuthors $old_authors Finds them.
	 */
	public function __construct( private readonly OldAuthors $old_authors ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'authors.get_old_authors',
			__( 'Look for authors of another plugin', 'pressylo' ),
			__( 'Tells how many authors and articles Co-Authors Plus or PublishPress Authors has left, and whether they were taken over.', 'pressylo' ),
			ActionEffect::Read,
			'manage_authors',
			InputFields::describe( array() ),
			self::get_output_schema()
		);
	}

	/**
	 * Schema of the answer.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_output_schema(): array {
		return InputFields::describe(
			array(
				'state'         => InputFields::choice( array( 'none', 'running', 'done' ) ),
				'author_count'  => array( 'type' => 'integer' ),
				'article_count' => array( 'type' => 'integer' ),
			)
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Empty.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed, Generic.CodeAnalysis.UnusedFunctionParameter.Found -- There is nothing to send.
		return $this->old_authors->describe();
	}
}
