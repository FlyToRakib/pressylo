<?php
/**
 * Withdraws an article for good.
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
 * The address stays. Readers see the explanation instead of the text. Unpublishing ends it.
 */
final class RetractArticle extends Action {

	/**
	 * What is needed.
	 *
	 * @param Articles      $articles    Finds articles.
	 * @param ArticleWriter $writer      Saves articles.
	 * @param Corrections   $corrections Adds them.
	 */
	public function __construct(
		private readonly Articles $articles,
		private readonly ArticleWriter $writer,
		private readonly Corrections $corrections,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'articles.retract_article',
			__( 'Retract an article', 'pressylo' ),
			__( 'Shows an explanation instead of the text of a published article, and takes it out of all lists.', 'pressylo' ),
			ActionEffect::Destructive,
			'manage_corrections',
			InputFields::describe( ArticleFields::get_reference_fields() + array( 'body' => InputFields::text( 5000, 1 ) ) ),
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
	 * @throws ActionException When the article is not published or already retracted.
	 */
	public function run( array $input, ActionContext $context ): array {
		list( $post, $row ) = $this->articles->find_with( $input['article_id'], 'manage_corrections', $context->actor );
		if ( 'publish' !== $post->post_status || null !== $row['retracted_at'] ) {
			throw new ActionException( 'wrong_state', esc_html__( 'This article is not published or was already retracted.', 'pressylo' ), 409 );
		}
		$this->writer->save( $post, $row, $input['version'], array(), $context->actor, state: array( 'retracted_at' => gmdate( 'Y-m-d H:i:s' ) ) );
		$this->corrections->add( $post, CorrectionKind::Retraction, $input['body'], $context, 'article_retracted' );
		return $this->articles->describe( $post->ID, $context->actor );
	}
}
