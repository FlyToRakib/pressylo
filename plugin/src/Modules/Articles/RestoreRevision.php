<?php
/**
 * Brings back an older text.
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
 * The present text stays as a version.
 */
final class RestoreRevision extends Action {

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
			'articles.restore_revision',
			__( 'Bring back a version', 'pressylo' ),
			__( 'Replaces the text by that of an older version.', 'pressylo' ),
			ActionEffect::Write,
			'access_newsroom',
			InputFields::describe( ArticleFields::get_reference_fields() + array( 'revision_id' => InputFields::id() ) ),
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
	 * @throws ActionException When there is no such version.
	 */
	public function run( array $input, ActionContext $context ): array {
		list( $post, $row ) = $this->articles->find_editable( $input['article_id'], $context->actor );
		$version            = Revisions::find( $post, $input['revision_id'], $context->actor );
		$fields             = array(
			'headline'   => $version->post_title,
			'content'    => $version->post_content,
			'standfirst' => $version->post_excerpt,
		);
		$context->record_change( $this->writer->save( $post, $row, $input['version'], $fields, $context->actor ) );
		return $this->articles->describe( $post->ID, $context->actor );
	}
}
