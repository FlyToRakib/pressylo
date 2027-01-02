<?php
/**
 * Sends an article on.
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
 * To the next stage, or past stages that the person may approve too.
 */
final class SendToStage extends Action {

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
			'workflow.send_to_stage',
			__( 'Send an article on', 'pressylo' ),
			__( 'Approves the present stage and sends an article to the next one. Or to a later one, when the person may approve everything between.', 'pressylo' ),
			ActionEffect::Write,
			'access_newsroom',
			InputFields::describe( ArticleFields::get_reference_fields() + array( 'to_stage' => array( 'default' => '' ) + InputFields::choice( array( '', ...array_column( ArticleStage::cases(), 'value' ) ) ) ), array( 'article_id', 'version' ) ),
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
	 * @throws ActionException When something is missing.
	 */
	public function run( array $input, ActionContext $context ): array {
		list( $post, $row ) = $this->articles->find( $input['article_id'], $context->actor );
		if ( ! $this->progress->may_send( $row, $context->actor ) ) {
			throw ActionException::permission_denied();
		}
		if ( 'trash' === $post->post_status ) {
			throw new ActionException( 'wrong_state', esc_html__( 'This article is in the trash.', 'pressylo' ), 409 );
		}
		if ( ArticleStage::Spiked->value === $row['stage'] ) {
			$this->mover->move( $post, $row, $input['version'], ArticleStage::Writing, $context );
			return $this->description->describe( $post->ID, $context->actor );
		}
		$later = array_column( $this->progress->describe( $row )[0]->get_stages_from( ArticleStage::from( $row['stage'] ) ), 'stage' );
		$to    = '' === $input['to_stage'] ? $this->progress->find_next( $row ) : ArticleStage::from( $input['to_stage'] );
		if ( ! $to || $to->value === $row['stage'] || ! in_array( $to, $later, true ) ) {
			throw new ActionException( 'wrong_state', esc_html__( 'The article cannot go to this stage.', 'pressylo' ), 409 );
		}
		$problems = $this->progress->find_problems( $row, $context->actor, $to );
		if ( $problems ) {
			throw new ActionException( 'not_approved', esc_html( implode( ' ', $problems ) ), 409 );
		}
		$this->mover->move( $post, $row, $input['version'], $to, $context );
		return $this->description->describe( $post->ID, $context->actor );
	}
}
