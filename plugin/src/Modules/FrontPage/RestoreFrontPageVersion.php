<?php
/**
 * Shows an earlier version of a page again.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * At once. It is the way back after a mistake.
 */
final class RestoreFrontPageVersion extends Action {

	/**
	 * What is needed.
	 *
	 * @param PagePlans                  $plans       Publishes it.
	 * @param FrontPageVersionRepository $versions    Versions of pages.
	 * @param PagePlanDescription        $description What the planner shows.
	 */
	public function __construct(
		private readonly PagePlans $plans,
		private readonly FrontPageVersionRepository $versions,
		private readonly PagePlanDescription $description,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'front_page.restore_front_page_version',
			__( 'Show an earlier front page again', 'pressylo' ),
			__( 'Shows an earlier version of the front page or of a section page to readers again, at once.', 'pressylo' ),
			ActionEffect::Write,
			'manage_front_page',
			InputFields::describe( array( 'version_id' => InputFields::id() ) ),
			PagePlanDescription::get_schema(),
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
	 * @throws ActionException When it does not exist or is live.
	 */
	public function run( array $input, ActionContext $context ): array {
		$row = $this->versions->find( $input['version_id'], AccessScope::everything() ) ?? throw ActionException::not_found();
		if ( FrontPageStatus::Old->value !== $row['status'] ) {
			throw new ActionException( 'wrong_state', esc_html__( 'Only an earlier version can be shown again.', 'pressylo' ), 409 );
		}
		$page = PlannedPage::from_key( $row['page_key'] );
		$page->check_access( $context->scope );
		$this->plans->restore( $row, $context->actor->user_id );
		$context->raise_event( 'front_page_published', array( 'page_key' => $page->key ) );
		$context->record_change( RecordChange::create( 'front_page', $row['id'], $page->get_label(), array(), array( 'restored_from' => $row['published_at'] ) ) );
		return $this->description->describe( $page, $context->actor );
	}
}
