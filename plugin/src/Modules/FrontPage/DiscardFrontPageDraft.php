<?php
/**
 * Throws away what is being prepared.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Data\EditConflictException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What readers see stays.
 */
final class DiscardFrontPageDraft extends Action {

	/**
	 * What is needed.
	 *
	 * @param FrontPageVersionRepository $versions    Versions of pages.
	 * @param PagePlanDescription        $description What the planner shows.
	 */
	public function __construct(
		private readonly FrontPageVersionRepository $versions,
		private readonly PagePlanDescription $description,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'front_page.discard_front_page_draft',
			__( 'Discard the prepared page', 'pressylo' ),
			__( 'Throws away the draft of the front page or of a section page. What readers see stays.', 'pressylo' ),
			ActionEffect::Destructive,
			'manage_front_page',
			InputFields::describe(
				array(
					'page_key' => PagePlanDescription::get_key_field(),
					'version'  => InputFields::id(),
				),
				array( 'version' )
			),
			PagePlanDescription::get_schema(),
			AuditGroup::Editorial
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When nothing is being prepared.
	 * @throws EditConflictException When somebody changed it in the meantime.
	 */
	public function run( array $input, ActionContext $context ): array {
		$page = PlannedPage::from_key( $input['page_key'] );
		$page->check_access( $context->scope );
		$row = $this->versions->find_prepared( $page->key );
		if ( ! $row ) {
			throw new ActionException( 'wrong_state', esc_html__( 'Nothing is being prepared for this page.', 'pressylo' ), 409 );
		}
		if ( $row['lock_version'] !== $input['version'] ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Values of the record, encoded by REST.
			throw new EditConflictException( $row );
		}
		$this->versions->delete( $row['id'] );
		$context->record_change( RecordChange::create( 'front_page', $row['id'], $page->get_label(), array( 'status' => $row['status'] ), array() ) );
		return $this->description->describe( $page, $context->actor );
	}
}
