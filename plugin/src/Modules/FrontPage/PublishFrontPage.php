<?php
/**
 * Shows a prepared page to readers.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

use Pressylo\Modules\Articles\ArticleFields;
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
 * All changes go live together, now or at a chosen time.
 */
final class PublishFrontPage extends Action {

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
			'front_page.publish_front_page',
			__( 'Publish the front page', 'pressylo' ),
			__( 'Shows the prepared front page or section page to readers, now or later.', 'pressylo' ),
			ActionEffect::Write,
			'manage_front_page',
			InputFields::describe(
				array(
					'page_key'     => PagePlanDescription::get_key_field(),
					'version'      => InputFields::id(),
					'goes_live_at' => ArticleFields::moment(),
				),
				array( 'version' )
			),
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
	 * @throws ActionException When nothing is being prepared, or the time is over.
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
		$moment = $input['goes_live_at'] ?? null;
		if ( $moment ) {
			$time = (int) strtotime( $moment );
			if ( $time <= time() ) {
				throw ActionException::invalid_input( array( 'goes_live_at' => esc_html__( 'Please choose a time in the future.', 'pressylo' ) ) );
			}
			$this->plans->schedule( $row, gmdate( 'Y-m-d H:i:s', $time ) );
		} else {
			$this->plans->publish( $row, $context->actor->user_id );
			$context->raise_event( 'front_page_published', array( 'page_key' => $page->key ) );
		}
		$context->record_change( RecordChange::create( 'front_page', $row['id'], $page->get_label(), array( 'status' => $row['status'] ), array( 'status' => $moment ? FrontPageStatus::Scheduled->value : FrontPageStatus::Live->value ) ) );
		return $this->description->describe( $page, $context->actor );
	}
}
