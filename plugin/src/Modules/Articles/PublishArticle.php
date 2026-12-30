<?php
/**
 * Publishes an article.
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
 * After this, readers see it.
 */
final class PublishArticle extends Action {

	/**
	 * What is needed.
	 *
	 * @param Articles         $articles  Finds and describes articles.
	 * @param ArticlePublisher $publisher Checks and publishes.
	 */
	public function __construct(
		private readonly Articles $articles,
		private readonly ArticlePublisher $publisher,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'articles.publish_article',
			__( 'Publish an article', 'pressylo' ),
			__( 'Publishes an article now.', 'pressylo' ),
			ActionEffect::Write,
			'publish_articles',
			InputFields::describe(
				ArticleFields::get_reference_fields() + array(
					// Only for articles that were published somewhere before.
					'first_published_at' => array(
						'type'   => 'string',
						'format' => 'date-time',
					),
				),
				array( 'article_id', 'version' )
			),
			InputFields::describe( Articles::get_fields() ),
			AuditGroup::Editorial,
			needs_confirmation: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When something is missing.
	 */
	public function run( array $input, ActionContext $context ): array {
		list( $post, $row ) = $this->articles->find_with( $input['article_id'], 'publish_articles', $context->actor );
		if ( in_array( $post->post_status, array( 'publish', 'trash' ), true ) ) {
			throw new ActionException( 'wrong_state', esc_html__( 'This article is already published or in the trash.', 'pressylo' ), 409 );
		}
		$time = isset( $input['first_published_at'] ) ? (int) strtotime( $input['first_published_at'] ) : 0;
		if ( $time < 0 || $time > time() ) {
			throw ActionException::invalid_input( array( 'first_published_at' => esc_html__( 'Please choose a time in the past.', 'pressylo' ) ) );
		}
		$context->record_change( $this->publisher->publish( $post, $row, $input['version'], $context->actor, $time ) );
		return $this->articles->describe( $post->ID, $context->actor );
	}
}
