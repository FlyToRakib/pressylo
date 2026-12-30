<?php
/**
 * Brings back what was there before AI.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Modules\Articles\Articles;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What a person has changed since then stays.
 */
final class UndoAiChange extends Action {

	/**
	 * What is needed.
	 *
	 * @param Articles           $articles Finds and describes articles.
	 * @param AiChangeRepository $changes  What AI has filled in.
	 * @param SuggestionWriter   $writer   Brings values back.
	 */
	public function __construct(
		private readonly Articles $articles,
		private readonly AiChangeRepository $changes,
		private readonly SuggestionWriter $writer,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'ai.undo_ai_change',
			__( 'Undo what AI has filled in', 'pressylo' ),
			__( 'Brings back the values from before a suggestion was accepted.', 'pressylo' ),
			ActionEffect::Write,
			'access_newsroom',
			InputFields::describe(
				array(
					'article_id' => InputFields::id(),
					'version'    => InputFields::id(),
					'change_id'  => InputFields::id(),
				)
			),
			InputFields::describe( Articles::get_fields() ),
			AuditGroup::Editorial
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When there is no such change.
	 */
	public function run( array $input, ActionContext $context ): array {
		list( $post, $row ) = $this->articles->find_editable( $input['article_id'], $context->actor );
		$saved              = array_column( $this->changes->get_for( $post->ID ), null, 'id' )[ $input['change_id'] ] ?? throw ActionException::not_found();
		foreach ( $this->writer->undo( $post, $row, $input['version'], $saved, $context->actor ) as $change ) {
			$context->record_change( $change );
		}
		return $this->articles->describe( $post->ID, $context->actor );
	}
}
