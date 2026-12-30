<?php
/**
 * Puts an article aside.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Modules\Articles\ArticleFields;
use Pressylo\Modules\Articles\Articles;
use Pressylo\Modules\Articles\ArticleStage;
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
 * It is not deleted. It only leaves the normal lists.
 */
final class SpikeArticle extends Action {

	/**
	 * What is needed.
	 *
	 * @param Articles            $articles    Finds articles.
	 * @param ArticleProgress     $progress    The rules.
	 * @param StageMover          $mover       Moves it.
	 * @param ProgressDescription $description What the app gets.
	 */
	public function __construct(
		private readonly Articles $articles,
		private readonly ArticleProgress $progress,
		private readonly StageMover $mover,
		private readonly ProgressDescription $description,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'workflow.spike_article',
			__( 'Put an article aside', 'pressylo' ),
			__( 'The article will not be used. It stays, and can come back.', 'pressylo' ),
			ActionEffect::Write,
			'spike_articles',
			InputFields::describe( ArticleFields::get_reference_fields() + array( 'reason' => InputFields::text( 500, 1 ) ) ),
			ProgressDescription::get_schema(),
			AuditGroup::Editorial
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it is published or already aside.
	 */
	public function run( array $input, ActionContext $context ): array {
		list( $post, $row ) = $this->articles->find_with( $input['article_id'], 'spike_articles', $context->actor );
		if ( ! $this->progress->may_spike( $row, $context->actor ) ) {
			throw new ActionException( 'wrong_state', esc_html__( 'This article is published or already put aside.', 'pressylo' ), 409 );
		}
		$this->mover->move( $post, $row, $input['version'], ArticleStage::Spiked, $context, trim( sanitize_textarea_field( $input['reason'] ) ) );
		return $this->description->describe( $post->ID, $context->actor );
	}
}
