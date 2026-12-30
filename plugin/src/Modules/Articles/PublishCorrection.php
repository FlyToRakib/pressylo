<?php
/**
 * Tells readers what was wrong.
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
 * The text itself is corrected as usual, in the article.
 */
final class PublishCorrection extends Action {

	/**
	 * What is needed.
	 *
	 * @param Articles    $articles    Finds articles.
	 * @param Corrections $corrections Adds them.
	 */
	public function __construct(
		private readonly Articles $articles,
		private readonly Corrections $corrections,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'articles.publish_correction',
			__( 'Publish a correction', 'pressylo' ),
			__( 'Adds a public correction, clarification or update to a published article.', 'pressylo' ),
			ActionEffect::Write,
			'manage_corrections',
			InputFields::describe(
				array(
					'article_id'      => InputFields::id(),
					'correction_type' => InputFields::choice( array( CorrectionKind::Correction->value, CorrectionKind::Clarification->value, CorrectionKind::Update->value ) ),
					'body'            => InputFields::text( 5000, 1 ),
				)
			),
			InputFields::describe( Corrections::get_fields() ),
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
	 * @throws ActionException When the article is not published.
	 */
	public function run( array $input, ActionContext $context ): array {
		$post = $this->articles->find_with( $input['article_id'], 'manage_corrections', $context->actor )[0];
		if ( 'publish' !== $post->post_status ) {
			throw new ActionException( 'wrong_state', esc_html__( 'This article is not published.', 'pressylo' ), 409 );
		}
		return $this->corrections->add( $post, CorrectionKind::from( $input['correction_type'] ), $input['body'], $context, 'correction_published' );
	}
}
