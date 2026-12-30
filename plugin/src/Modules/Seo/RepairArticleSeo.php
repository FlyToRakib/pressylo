<?php
/**
 * Repair an article for search engines.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Modules\Articles\Articles;
use Pressylo\Modules\Articles\ArticleWriter;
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
 * Part of the search module.
 */
final class RepairArticleSeo extends Action {

	/**
	 * What is needed.
	 *
	 * @param Articles          $articles Finds the article.
	 * @param ArticleWriter     $writer   Saves the article.
	 * @param ArticleSearchView $view     What is answered.
	 */
	public function __construct(
		private readonly Articles $articles,
		private readonly ArticleWriter $writer,
		private readonly ArticleSearchView $view,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'seo.repair_article_seo',
			__( 'Repair an article for search engines', 'pressylo' ),
			__( 'Repairs by fixed rules, for example headings in the wrong order. Words stay as they are.', 'pressylo' ),
			ActionEffect::Write,
			'access_newsroom',
			InputFields::describe(
				array(
					'article_id' => InputFields::id(),
					'version'    => InputFields::id(),
				)
			),
			ArticleSearchView::get_schema(),
			AuditGroup::Editorial
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When there is no such article, or it was changed by somebody else.
	 */
	public function run( array $input, ActionContext $context ): array {
		list( $post, $row ) = $this->articles->find_editable( $input['article_id'], $context->actor );
		$changed            = 0;
		$content            = HeadingOrder::repair( $post->post_content, $changed );
		if ( $changed ) {
			$change = $this->writer->save( $post, $row, $input['version'], array( 'content' => $content ), $context->actor );
			$context->record_change( $change );
			list( $post, $row ) = $this->articles->find( $post->ID, $context->actor );
		}
		return $this->view->describe( $post, $row['lock_version'] );
	}
}
