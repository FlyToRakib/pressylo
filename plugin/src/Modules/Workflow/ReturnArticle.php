<?php
/**
 * Sends an article back.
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
 * With a reason, so the writer knows what to do.
 */
final class ReturnArticle extends Action {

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
			'workflow.return_article',
			__( 'Send an article back', 'pressylo' ),
			__( 'Sends an article back to the writer or an earlier stage, with a reason. A writer can take back an own article without one.', 'pressylo' ),
			ActionEffect::Write,
			'access_newsroom',
			InputFields::describe(
				ArticleFields::get_reference_fields() + array(
					'reason'   => InputFields::text( 500 ),
					'to_stage' => array( 'default' => '' ) + InputFields::choice( array( '', ...array_column( ArticleStage::cases(), 'value' ) ) ),
				),
				array( 'article_id', 'version' )
			),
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
	 * @throws ActionException When it is not allowed or the reason is missing.
	 */
	public function run( array $input, ActionContext $context ): array {
		list( $post, $row ) = $this->articles->find( $input['article_id'], $context->actor );
		$ways               = $this->progress->get_ways_back( $row, $context->actor );
		$to                 = '' === $input['to_stage'] ? ( $ways[0] ?? null ) : ArticleStage::from( $input['to_stage'] );
		if ( ! $ways || ! $to || ! in_array( $to, $ways, true ) ) {
			throw ActionException::permission_denied();
		}
		$reason = trim( sanitize_textarea_field( $input['reason'] ) );
		if ( '' === $reason && ArticleStage::Writing !== $to ) {
			throw ActionException::invalid_input( array( 'reason' => esc_html__( 'Please write what is missing.', 'pressylo' ) ) );
		}
		$this->mover->move( $post, $row, $input['version'], $to, $context, $reason );
		return $this->description->describe( $post->ID, $context->actor );
	}
}
