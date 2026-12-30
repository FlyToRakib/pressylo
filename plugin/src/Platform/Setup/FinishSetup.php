<?php
/**
 * Ends the setup.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Setup;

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
 * Makes the pages that are missing. Doing it again makes nothing twice.
 */
final class FinishSetup extends Action {

	/**
	 * What is needed.
	 *
	 * @param SetupProgress $progress Where the state is kept.
	 * @param StartPages    $pages    Makes the pages.
	 * @param SetupView     $view     Describes the new state.
	 */
	public function __construct(
		private readonly SetupProgress $progress,
		private readonly StartPages $pages,
		private readonly SetupView $view,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.finish_setup',
			__( 'Finish the setup', 'pressylo' ),
			__( 'Ends the setup. If wanted, makes the pages About us, Contact, Our team, Editorial rules, How we correct mistakes and Privacy, as far as they are missing.', 'pressylo' ),
			ActionEffect::Write,
			'manage_settings',
			InputFields::describe( array( 'has_pages' => InputFields::flag() ), array() ),
			SetupView::get_schema(),
			AuditGroup::Administration,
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
		$pages = empty( $input['has_pages'] ) ? array() : $this->pages->create_missing( $context->actor->user_id );
		$this->progress->finish( $pages );
		$context->record_change( RecordChange::create( 'settings', 0, __( 'Setup', 'pressylo' ), array(), array( 'pages' => array_map( get_the_title( ... ), array_values( $pages ) ) ) ) );
		return $this->view->describe( $context->actor );
	}
}
