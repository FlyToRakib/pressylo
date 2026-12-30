<?php
/**
 * Creates an article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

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
 * As a draft of the person who does it.
 */
final class CreateArticle extends Action {

	/**
	 * What is needed.
	 *
	 * @param Articles      $articles Finds and describes articles.
	 * @param ArticleWriter $writer   Saves articles.
	 */
	public function __construct(
		private readonly Articles $articles,
		private readonly ArticleWriter $writer,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'articles.create_article',
			__( 'Create an article', 'pressylo' ),
			__( 'Creates a draft.', 'pressylo' ),
			ActionEffect::Write,
			'create_articles',
			InputFields::describe( ArticleFields::get_input_fields(), array() ),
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
	 * @throws ActionException When something is wrong.
	 */
	public function run( array $input, ActionContext $context ): array {
		$post = $this->writer->create( $context->actor, $input['headline'] ?? '' );
		$row  = $this->articles->find( $post->ID, $context->actor )[1];
		$context->record_change( $this->writer->save( $post, $row, $row['lock_version'], $input, $context->actor ) );
		$context->raise_event( 'article_created', array( 'article_id' => $post->ID ) );
		return $this->articles->describe( $post->ID, $context->actor );
	}
}
