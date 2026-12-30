<?php
/**
 * Suggests a change of a published article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Modules\Articles\ArticleFields;
use Pressylo\Modules\Articles\Articles;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For people who may not change it themselves. The readers see the old text until somebody agrees.
 */
final class SubmitPendingEdit extends Action {

	/**
	 * What is needed.
	 *
	 * @param Articles              $articles      Finds articles.
	 * @param PendingEdits          $pending_edits Finds suggestions.
	 * @param PendingEditRepository $edits         All suggestions.
	 */
	public function __construct(
		private readonly Articles $articles,
		private readonly PendingEdits $pending_edits,
		private readonly PendingEditRepository $edits,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'workflow.submit_pending_edit',
			__( 'Suggest a change', 'pressylo' ),
			__( 'Suggests a new headline, introduction or text for a published article. Somebody with the right decides.', 'pressylo' ),
			ActionEffect::Write,
			'create_articles',
			InputFields::describe(
				ArticleFields::get_reference_fields() + array( 'note' => InputFields::text( 500 ) ) + array_intersect_key( ArticleFields::get_input_fields(), array_flip( PendingEdits::FIELDS ) ),
				array( 'article_id', 'version' )
			),
			PendingEdits::get_schema(),
			AuditGroup::Editorial
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the article is not published or nothing is new.
	 */
	public function run( array $input, ActionContext $context ): array {
		list( $post, $row ) = $this->articles->find( $input['article_id'], $context->actor );
		if ( 'publish' !== $post->post_status ) {
			throw new ActionException( 'wrong_state', esc_html__( 'This article is not published. Please change it directly.', 'pressylo' ), 409 );
		}
		$changes = self::read_changes( $input, $post, $context->actor );
		if ( ! $changes ) {
			throw ActionException::invalid_input( array( 'content' => esc_html__( 'Nothing is different from the published text.', 'pressylo' ) ) );
		}
		$values = array(
			'changes'      => $changes,
			'note'         => sanitize_textarea_field( $input['note'] ),
			'base_version' => $input['version'],
		);
		$own    = array_values( array_filter( $this->edits->get_waiting_for( $post->ID ), static fn( array $edit ): bool => $edit['created_by'] === $context->actor->user_id ) )[0] ?? null;
		if ( $own ) {
			// A second thought replaces the first one.
			$this->edits->update( $own['id'], $values, $own['lock_version'] );
			$id = $own['id'];
		} else {
			$id = $this->edits->insert(
				$values + array(
					'article_id'      => $post->ID,
					'status'          => PendingEditRepository::WAITING,
					'decided_by'      => 0,
					'decision_reason' => '',
				),
				$context->actor->user_id
			);
		}
		$context->record_change( RecordChange::create( 'post', $post->ID, $post->post_title, array(), array( 'suggested_change' => array_keys( $changes ) ), $values['note'] ) );
		$context->raise_event(
			'pending_edit_submitted',
			array(
				'article_id'      => $post->ID,
				'section_id'      => $row['main_section_id'],
				'pending_edit_id' => $id,
			)
		);
		return $this->pending_edits->describe( $id, $context->actor );
	}

	/**
	 * Fields that are really different. Code that the person may not write is
	 * taken out here, because somebody with more rights saves it later.
	 *
	 * @param array<string, mixed> $input What was sent.
	 * @param WP_Post              $post  The article.
	 * @param Actor                $actor Who suggests it.
	 * @return array<string, string>
	 */
	private static function read_changes( array $input, WP_Post $post, Actor $actor ): array {
		$changes = array();
		if ( isset( $input['headline'] ) && '' !== trim( $input['headline'] ) ) {
			$changes['headline'] = sanitize_text_field( $input['headline'] );
		}
		if ( isset( $input['standfirst'] ) ) {
			$changes['standfirst'] = sanitize_textarea_field( $input['standfirst'] );
		}
		if ( isset( $input['content'] ) ) {
			$changes['content'] = user_can( $actor->user_id, 'unfiltered_html' ) ? $input['content'] : wp_kses_post( $input['content'] );
		}
		return array_diff_assoc(
			$changes,
			array(
				'headline'   => $post->post_title,
				'standfirst' => $post->post_excerpt,
				'content'    => $post->post_content,
			)
		);
	}
}
