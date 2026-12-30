<?php
/**
 * Stops the repair of old articles.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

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
 * What is done stays.
 */
final class StopArchiveRepair extends Action {

	/**
	 * What is needed.
	 *
	 * @param ArchiveRepair $archive Counts.
	 */
	public function __construct( private readonly ArchiveRepair $archive ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'ai.stop_archive_repair',
			__( 'Stop the repair of old articles', 'pressylo' ),
			__( 'Stops after the article that is worked on now.', 'pressylo' ),
			ActionEffect::Write,
			'manage_ai',
			InputFields::describe( array() ),
			InputFields::describe( ArchiveRepair::get_fields() ),
			AuditGroup::Editorial
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- There is nothing to choose.
		$this->archive->set_left( 0 );
		$context->record_change( RecordChange::create( 'setting', 0, __( 'Repair old articles with AI', 'pressylo' ), array( 'is_running' => true ), array( 'is_running' => false ) ) );
		return $this->archive->describe();
	}
}
