<?php
/**
 * Action: delete a newsletter.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Newsletters;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Its issues and sign-ups go, too. People stay when they get another one.
 */
final class DeleteNewsletter extends Action {

	/**
	 * What is needed.
	 *
	 * @param Newsletters               $newsletters Their rules.
	 * @param NewsletterRepository      $rows        All newsletters.
	 * @param NewsletterIssueRepository $issues      Their issues.
	 * @param SubscriberRepository      $people      Who gets them.
	 */
	public function __construct(
		private readonly Newsletters $newsletters,
		private readonly NewsletterRepository $rows,
		private readonly NewsletterIssueRepository $issues,
		private readonly SubscriberRepository $people,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'newsletters.delete_newsletter',
			__( 'Delete a newsletter', 'pressylo' ),
			__( 'Deletes a newsletter with its issues and sign-ups for ever.', 'pressylo' ),
			ActionEffect::Destructive,
			'manage_newsletters',
			InputFields::describe( array( 'newsletter_id' => InputFields::id() ) ),
			InputFields::describe( array( 'is_done' => InputFields::flag() ) ),
			AuditGroup::Administration,
			needs_confirmation: true,
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array {
		$old = $this->newsletters->find( $input['newsletter_id'] );
		$this->issues->forget( 'newsletter_id', $old['id'] );
		$this->people->forget_newsletter( $old['id'] );
		$this->rows->forget( $old['id'] );
		$context->record_change( RecordChange::create( 'newsletter', $old['id'], $old['name'], array( 'is_active' => $old['is_active'] ), array() ) );
		return array( 'is_done' => true );
	}
}
