<?php
/**
 * Puts suggestions of AI into an article.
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
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The old values are kept, so one click brings them back.
 */
final class AcceptSuggestions extends Action {

	/**
	 * What is needed.
	 *
	 * @param Articles         $articles Finds and describes articles.
	 * @param SuggestionWriter $writer   Saves suggestions.
	 */
	public function __construct(
		private readonly Articles $articles,
		private readonly SuggestionWriter $writer,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'ai.accept_suggestions',
			__( 'Accept suggestions of AI', 'pressylo' ),
			__( 'Saves suggestions in an article. What is not sent stays as it is.', 'pressylo' ),
			ActionEffect::Write,
			'use_ai',
			InputFields::describe(
				array(
					'article_id' => InputFields::id(),
					'version'    => InputFields::id(),
					'task'       => InputFields::choice( array( 'preparation', 'seo_repair' ) ),
					'values'     => InputFields::describe( SuggestionWriter::get_fields(), array() ),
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
	 */
	public function run( array $input, ActionContext $context ): array {
		list( $post, $row ) = $this->articles->find_editable( $input['article_id'], $context->actor );
		foreach ( $this->writer->save( $post, $row, $input['version'], $input['values'], $context->actor, AiTask::from( $input['task'] ), $context->actor->is_system ) as $change ) {
			$context->record_change( $change );
		}
		return $this->articles->describe( $post->ID, $context->actor );
	}
}
