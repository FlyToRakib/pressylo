<?php
/**
 * Changes an article.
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
 * A published one changes at once for the readers.
 */
final class UpdateArticle extends Action {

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
			'articles.update_article',
			__( 'Change an article', 'pressylo' ),
			__( 'Changes text and details. What is not sent stays as it is.', 'pressylo' ),
			ActionEffect::Write,
			'access_newsroom',
			InputFields::describe( ArticleFields::get_reference_fields() + array( 'is_public_update' => InputFields::flag() ) + ArticleFields::get_input_fields(), array( 'article_id', 'version' ) ),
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
		$fields             = array_diff_key( $input, array_flip( array( 'article_id', 'version', 'is_public_update' ) ) );
		list( $post, $row ) = $this->articles->find_changeable( $input['article_id'], $fields, $context->actor );
		// Readers see "updated" only when the editor says so, not for a comma.
		$state  = $input['is_public_update'] && 'publish' === $post->post_status ? array( 'updated_public_at' => gmdate( 'Y-m-d H:i:s' ) ) : array();
		$change = $this->writer->save( $post, $row, $input['version'], $fields, $context->actor, state: $state );
		if ( $change->changes ) {
			$context->record_change( $change );
		}
		return $this->articles->describe( $post->ID, $context->actor );
	}
}
